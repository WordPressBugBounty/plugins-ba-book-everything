<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * BABE_Settings_admin Class.
 * Create and manage general settings
 * @class 		BABE_Settings_admin
 * @version		1.4.8
 * @author 		Booking Algorithms
 */

class BABE_Settings_admin {
    
///////////////////////////////////////    
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'admin_menu_settings_page' ), 10 );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ), 10 );
        add_action( 'admin_init', array( __CLASS__, 'admin_footer_babe_text' ), 20 );

        add_action( 'babe_settings_standard_emails', array( __CLASS__, 'settings_standard_emails' ), 10, 2 );
        add_filter( 'babe_sanitize_'.BABE_Settings::$option_name, array( __CLASS__, 'sanitize_standard_emails' ), 10, 2);

        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_enqueue_scripts' ), 10 );
        
        add_action( 'wp_ajax_setup_demo_content', array( __CLASS__, 'ajax_setup_demo_content'));
     
	}
///////////////////////////////////////
    /**
	 * Enqueue assets.
	 */
    public static function admin_enqueue_scripts() {

        if (
                isset($_GET['page'])
                && (
                        $_GET['page'] == BABE_Settings::$option_menu_slug
                        || $_GET['page'] == 'babe-addons'
                        || $_GET['page'] == 'babe-demo-content'
                )
        ){
            wp_enqueue_style( 'wp-color-picker');
            wp_enqueue_script( 'wp-color-picker');

            if(function_exists( 'wp_enqueue_media' )){
                wp_enqueue_media();
            } else {
                wp_enqueue_style('thickbox');
                wp_enqueue_script('media-upload');
                wp_enqueue_script('thickbox');
            }
        }

        wp_enqueue_style( 'babe-admin-settings', plugins_url( "css/admin/babe-admin-settings.css", BABE_PLUGIN ), array(), BABE_VERSION);
     }
     
///////////////////////////////////////
    /**
	 * Change admin footer.
	 */
    public static function admin_footer_babe_text() {
        
     if ( (isset($_GET['page']) && $_GET['page'] == BABE_Settings::$option_menu_slug) || (isset($_GET['post_type']) && $_GET['post_type'] == BABE_Post_types::$booking_obj_post_type)){
     
        add_filter('admin_footer_text', array( __CLASS__, 'text_rate_babe' ), 99);
          
      }
     }
     
///////////////////////////////////////
    /**
	 * Change admin footer text.
	 */
    public static function text_rate_babe() {
    
      echo 'Please rate <strong>BA Book Everything</strong> <a href="https://wordpress.org/support/plugin/ba-book-everything/reviews/?filter=5#new-post" target="_blank" rel="noopener noreferrer">&#9733;&#9733;&#9733;&#9733;&#9733;</a> on <a href="https://wordpress.org/support/plugin/ba-book-everything/reviews/?filter=5#new-post" target="_blank">WordPress.org</a> to help us spread the word. Thank you!';
     
    }          
     
///////////////////////////////////////    
    /**
	 * Add Settings admin page to menu.
	 */
    public static function admin_menu_settings_page(){
        
        add_menu_page(
            __('BA Book Everything Settings', 'ba-book-everything'),
            __('BA Settings', 'ba-book-everything'),
            'manage_options',
            BABE_Settings::$option_menu_slug,
            array( __CLASS__, 'create_settings_page' ),
            '',
            26
        );
        
        add_submenu_page( 
          BABE_Settings::$option_menu_slug,
          __('Addons', 'ba-book-everything'),
          __('Addons', 'ba-book-everything'),
          'manage_options',
          'babe-addons',
          array( __CLASS__, 'create_addons_page' )
        );
        
        add_submenu_page( 
          BABE_Settings::$option_menu_slug,
          __('Demo content', 'ba-book-everything'),
          __('Demo content', 'ba-book-everything'),
          'manage_options',
          'babe-demo-content',
          array( __CLASS__, 'create_demo_content_page' )
        );
        
    }

///////////////////////////////////////    
    /**
     * Demo content page callback
     */
    public static function create_demo_content_page()
    {
        ?>
        <div class="wrap babe-demo-content-wrap">
            <h2><?php echo __('Demo content setup page', 'ba-book-everything'); ?></h2>
            
            <div class="babe-addons-browser wp-clearfix"><?php echo __('This tool will allow you to setup demo content to make it easy to get started with the BA Book Everything plugin. Demo content includes: booking rules, ages, features taxonomy, categories, service posts, places posts, FAQ posts and booking object posts. Please do not close this page during the installation of demo content.', 'ba-book-everything'); ?>
            </div>
            <p>
              <button id="babe_demo_setup_button" class="button button-primary button-hero"><?php echo __('Setup Demo Content', 'ba-book-everything'); ?></button>
            </p>
            <p>
               <div id="babe_demo_setup_result"></div>
               <span class="spin_f"><i class="fas fa-spinner fa-spin fa-2x"></i></span>
            </p>
        </div>

        <script>
(function($){
	"use strict";   

////////////////////////////////////

$(document).ready(function(){
    
    $('#babe_demo_setup_button').on('click', function(){
        
        $('.babe-demo-content-wrap .spin_f').addClass('active');
        
        setup_demo_content(1);
        
    });
    
});

function setup_demo_content(i){
              
        $.ajax({
		url : '<?php echo admin_url( 'admin-ajax.php' );?>',
		type : 'POST',
		data : {
			action : 'setup_demo_content',
            i: i,
            // check
	        nonce : '<?php echo wp_create_nonce('setup-demo'); ?>'
		},
		success : function( msg ) {
		  $('#babe_demo_setup_result').append('<p>'+msg+'</p>');
          
          if (i < 5){
            i++;
            setup_demo_content(i);
          } else {
            //$('#babe_demo_setup_button').remove();
            $('.babe-demo-content-wrap .spin_f').removeClass('active');
          }
            ///////////////    
		 },
         error : function( msg ){
            $('.babe-demo-content-wrap .spin_f').removeClass('active');
         }
        });
        
        return;
        
        }
    
})( jQuery );
       </script>

        <?php
    }
    
///////////////////////////////////////    
    /**
	 * Ajax setup demo content
	 */
    public static function ajax_setup_demo_content(){
        
        if (isset($_POST['nonce']) && wp_verify_nonce( $_POST['nonce'], 'setup-demo' ) && isset($_POST['i'])){  
            $i = absint($_POST['i']);
            $starttime = microtime(true);
            
            if (function_exists('ini_set')){
              ini_set('max_execution_time', '300');
              ini_set('memory_limit','256M');
            }
            
            if ($i == 1):
            
            echo __('Setup ages and taxonomies...', 'ba-book-everything');
            
            elseif ($i == 2): 
            
            BABE_Install::setup_ages();
            
            BABE_Install::setup_tax_features();
            
            echo __('Setup images...', 'ba-book-everything');
            
            elseif ($i == 3):
            
            BABE_Install::setup_images();
            
            echo __('Setup places, service and FAQ posts ...', 'ba-book-everything');
            
            elseif ($i == 4):
            
            BABE_Install::setup_posts_places();
            
            BABE_Install::setup_posts_services();
            
            BABE_Install::setup_posts_faq();
            
            echo __('Setup rules, categories, booking object posts...', 'ba-book-everything');
            
            elseif ($i == 5):
            
            BABE_Install::setup_rules();
            
            BABE_Install::setup_categories();
            
            $created_post_ids = BABE_Install::setup_posts_booking_objects();
            
            $page_all_items_id = BABE_Install::create_page_all_items();
            
            echo __('Done!', 'ba-book-everything');
            
            echo '<div class="setup_result">
             <div class="setup_result_title">'.__('Next steps:', 'ba-book-everything').'</div>
             <ul>
              <li>'.sprintf(__('Go to %1$sAll items%2$s page and check created items on front-end', 'ba-book-everything'), '<a href="' . esc_url( get_permalink($page_all_items_id) ) . '" target="_blank">', '</a>').'</li>
              <li>'.sprintf(__('Edit demo content or create your own (read setting details in %1$sDocumentation%2$s)', 'ba-book-everything'), '<a href="https://ba-booking.com/ba-book-everything/documentation/setup-environment/" target="_blank">', '</a>').'</li>
             </ul>
            </div>';
            
            endif;
            
            $endtime = microtime(true);

        }
                      
        wp_die();                   
    }    
        
///////////////////////////////////////    
    /**
     * Settings page callback
     */
    public static function create_addons_page()
    {
        ?>
        <div class="wrap">
            <h2><?php echo __('Addons for BA Book Everything plugin', 'ba-book-everything'); ?></h2>
            <hr class="wp-header-end">
            <div class="babe-addons-browser">
            
            <div class="wp-clearfix babe-addons-inner">

                <?php

                echo self::get_addon_html(
                    'https://ba-booking.com/shop/downloads/ba-book-everything-payment_pack/',
                    'ba_payments_banners.png',
                    __('BABE Payment pack', 'ba-book-everything'),
                    __('Integrates PayPal and Credit Cards (Stripe) payments. Stripe integration supports 3D Secure card payments, Apple Pay, Google Pay, Microsoft Pay and the Payment Request API.', 'ba-book-everything')
                );

                echo self::get_addon_html(
                    'https://ba-booking.com/shop/downloads/babe-backoffice/',
                    'ba_backoffice_banner.png',
                    __('BABE Backoffice', 'ba-book-everything'),
                    __('Management tools: PDF invoices, backend bookings, editing/cancellation orders, extra charge, full and partial refund, iCal synchronization, export orders to xlsx, emails and order status router customizer.', 'ba-book-everything')
                );

                echo self::get_addon_html(
                    'https://ba-booking.com/shop/downloads/babe-currency-switcher/',
                    'ba_currency_switcher_banner.png',
                    __('BABE Currency switcher', 'ba-book-everything'),
                    __('Currency switcher widget. Options: force booking and checkout in the base currency, turn on payment gateways on the checkout depending on currency.', 'ba-book-everything')
                );

                echo self::get_addon_html(
                        'https://ba-booking.com/shop/downloads/babe-marketplace/',
                        'babe_marketplace_banner.png',
                        __('BABE Marketplace', 'ba-book-everything'),
                        __('Multi Vendor Marketplace extension for BA Book Everything plugin transforms your booking site into a marketplace.', 'ba-book-everything')
                );

                echo self::get_addon_html(
                        'https://ba-booking.com/shop/downloads/babe-payment-bank-transfer/',
                        'ba_payment_bank_transfer_banner.png',
                        __('BABE Payment Bank transfer', 'ba-book-everything'),
                        __('Added a Bank transfer payment option: show bank transfer details on checkout, order confirmation and in the customer email.', 'ba-book-everything')
                );

                echo self::get_addon_html(
                    'https://ba-booking.com/shop/',
                    'babe_all_payment_gateways_banner.png',
                    __('20+ Payment Gateways', 'ba-book-everything'),
                    __('Check our ready-made integrations with over 20 payment gateways.', 'ba-book-everything') . '<br/><br/>'
                );
                ?>
            </div>
          </div>  
        </div>
        <?php
    }

    public static function get_addon_html(
            string $url,
            string $banner_img_name,
            string $title,
            string $description
    ): string
    {
        return '<div class="babe-addon">
	
		    <div class="babe-addon-screenshot">
             <a target="_blank" href="'.esc_url($url).'">
			   <img src="'.plugins_url( "css/img/". $banner_img_name, BABE_PLUGIN ).'" alt="">
             </a>  
		    </div>
            <div class="babe-addon-container">
              <a target="_blank" href="'.esc_url($url).'">
			   <h2 class="babe-addon-name">'.$title.'</h2>
              </a> 
               <div class="babe-addon-description">
               '.$description.'
               </div>
               <div class="babe-addon-actions">
				   <a target="_blank" class="button button-primary" href="'.esc_url($url).'">'.__('Learn more', 'ba-book-everything').'</a>
               </div>
            </div>
          </div>';
    }
    
///////////////////////////////////////    
    /**
     * Settings page callback
     */
    public static function create_settings_page()
    {
        ?>
        <div class="wrap babe-settings-wrap">
            <h2><?php
                echo __('BA Book Everything Settings', 'ba-book-everything');
                echo '<div class="unlock_with_addon_buttons_in_header">
               <a class="babe-ext-button" target="_blank" href="' . esc_url(BABE_Features::BA_ADDON_DOC_PAGE_DEFAULT) . '">' . __('BA Documentation', 'ba-book-everything') . '
               <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true" class="babe-ext-button-arrow"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
               </a>
            </div>';
                ?></h2>
            <form method="post" action="options.php" enctype="multipart/form-data">
            <?php
                // This prints out all hidden setting fields
                settings_fields( BABE_Settings::$option_menu_slug );
                self::do_settings_sections( BABE_Settings::$option_menu_slug );
                submit_button();
            ?>
            </form>
        </div>

        <script>
(function( $ ) {
	// Add Color Picker to all inputs that have 'color-field' class
	$(function() {
	$('.color-field').wpColorPicker();
	});
})( jQuery );
       </script>

        <?php
    }

    /**
     * Custom do settings with tabs support
     * 
     * @param string $page
     */
    public static function do_settings_sections( $page ) {
        
      global $wp_settings_sections, $wp_settings_fields;
 
      if ( ! isset( $wp_settings_sections[$page] ) ){
        return;
      }
      
      $tabs = '<h2 class="nav-tab-wrapper babe-nav-tab-wrapper">';
      $content = '';
      
      $i=0;
      
      $selected_tab = isset($_GET['setting_tab']) && $_GET['setting_tab'] ? sanitize_key($_GET['setting_tab']) : '' ;  
 
      foreach ( (array) $wp_settings_sections[$page] as $section ) {
        
        //print_r($section);
        
        $class_active = '';
        
        if ( $section['title'] ){
            
            $class_active = (($selected_tab && $section['id'] == $selected_tab) || (!$selected_tab && !$i)) ? 'nav-tab-active' : '';
            
            $tabs .= '<a class="nav-tab '.$class_active.'" href="#'.$section['id'].'" data-target="'.$section['id'].'">'.$section['title'].'</a>
            ';
            
            $i++;
        }    
            
        if ( ! isset( $wp_settings_fields ) || !isset( $wp_settings_fields[$page] ) || !isset( $wp_settings_fields[$page][$section['id']] ) ){
            continue;
        }
        
        $class_content_active = $class_active ? 'tab-target-active' : '';
        
        ob_start();
        
        echo '<div id="'.$section['id'].'" class="tab-target '.$class_content_active.'">';
        
        if ( $section['callback'] ){
            call_user_func( $section['callback'], $section );
        }
            
        echo '<table class="form-table">';
        do_settings_fields( $page, $section['id'] );
        echo '</table>';
        echo '</div>';
        
        $content .= ob_get_clean();
        
     }
     
     $tabs .= '</h2>';
     
     echo $tabs.$content;
   }

////////////////////////////////////////////////
    /**
     * Register and add settings
     */
    public static function register_settings()
    {
        register_setting(
            BABE_Settings::$option_menu_slug,
            BABE_Settings::$option_name,
            array( __CLASS__, 'sanitize_settings' )
        );

        ///////// General

        add_settings_section(
            'setting_section_general',
            __('General','ba-book-everything'),
                '__return_false',
            BABE_Settings::$option_menu_slug
        );
        
         add_settings_field(
            'date_format',
            __('Date format','ba-book-everything'),
            array( __CLASS__, 'setting_date_format' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general'
        );
        
        add_settings_field(
            'booking_obj_post_slug',
            __('Booking object post slug','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'booking_obj_post_slug', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'booking_obj_post_name',
            __('Booking object singular name','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'booking_obj_post_name', 'settings_name' => BABE_Settings::$option_name, 'translate' => 1)
        );
        
        add_settings_field(
            'booking_obj_post_name_general',
            __('Booking object general (plural) name','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'booking_obj_post_name_general', 'settings_name' => BABE_Settings::$option_name, 'translate' => 1)
        );
        
        add_settings_field(
            'booking_obj_menu_name',
            __('Booking object menu name','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'booking_obj_menu_name', 'settings_name' => BABE_Settings::$option_name, 'translate' => 1)
        );

        add_settings_field(
            'attr_tax_prefix',
            __('Prefix for custom taxonomies (*before changing this option it is required to remove all custom taxonomies)','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'attr_tax_prefix', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'search_result_page',
            __('Select search result page','ba-book-everything'),
            array( __CLASS__, 'setting_page_select' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'search_result_page', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'services_page',
            __('Services page','ba-book-everything'),
            array( __CLASS__, 'setting_page_select' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'services_page', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'checkout_page',
            __('Checkout page','ba-book-everything'),
            array( __CLASS__, 'setting_page_select' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'checkout_page', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'confirmation_page',
            __('Confirmation page','ba-book-everything'),
            array( __CLASS__, 'setting_page_select' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'confirmation_page', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'terms_page',
            __('Terms & Conditions page','ba-book-everything'),
            array( __CLASS__, 'setting_page_select' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'terms_page', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'admin_confirmation_page',
            __('Admin page for order confirmation (for manually availability confirmation)','ba-book-everything'),
            array( __CLASS__, 'setting_page_select' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'admin_confirmation_page', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'customer_confirmation_page',
            __('Customer page for order confirmation (for manually availability confirmation)','ba-book-everything'),
            array( __CLASS__, 'setting_page_select' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'customer_confirmation_page', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'my_account_page',
            __('My Account page','ba-book-everything'),
            array( __CLASS__, 'setting_page_select' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'my_account_page', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'my_account_disable',
            __('Disable My Account page and new user mail?','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'my_account_disable', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'my_account_remove_login_form',
            __('Remove default login/register form from "My account" page (this allows to use a third party login form shortcode into the "My account" page content)','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'my_account_remove_login_form', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'results_per_page',
            __('Search result: items per page','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'results_per_page', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'posts_per_taxonomy_page',
            __('Taxonomy archive page: items per page','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'posts_per_taxonomy_page', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'results_without_av_check',
            __('Return search results without checking availability if no dates are specified','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'results_without_av_check', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'results_without_av_cal',
            __('Do not include availability calendar data in search results','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'results_without_av_cal', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'search_terms_by_logic_or',
            __('Use "OR" logic when searching among taxonomy terms','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'search_terms_by_logic_or', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'search_result_item_links_without_query_args',
            __('Remove search query arguments from booking item links on the search result page','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'search_result_item_links_without_query_args', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'results_view',
            __('Search result view','ba-book-everything'),
            array( __CLASS__, 'setting_results_view' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general'
        );

        add_settings_field(
            'use_minimized_css',
            __('Use minimized version of the main CSS file', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'use_minimized_css', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'use_minimized_js',
            __('Use minimized version of the main JS file', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('option' => 'use_minimized_js', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'reset_settings',
            __('Reset settings', 'ba-book-everything'),
            array( __CLASS__, 'setting_reset_settings' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_general',
            array('class' => 'babe_settings_subtitle', 'option' => 'reset_settings', 'settings_name' => BABE_Settings::$option_name)
        );

        ////////////////

        do_action('babe_settings_after_general_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);

        ////////////////

        add_settings_section(
            'setting_section_booking_object',
            __('Booking object','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );

        add_settings_field(
            'booking_obj_gutenberg',
            __('Use Gutenberg for booking object posts','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'booking_obj_gutenberg', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'zero_price_display_value',
            __('When service price is 0 display','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'zero_price_display_value', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'av_calendar_max_months',
            __('Maximum number of months in availability calendar','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'av_calendar_max_months', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'content_in_tabs',
            __('Show booking object post content in tabs?','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'content_in_tabs', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'mpoints_active',
            __('Add meeting points functionality?','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'mpoints_active', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'view_only_uploaded_images',
            __('Media library filter: show only current user attachments and unattached madia in the Media library', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'view_only_uploaded_images', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'unitegallery_remove',
            __('Remove unitegallery from booking object pages', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'unitegallery_remove', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'av_calendar_remove',
            __('Remove availability calendar from booking object pages', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'av_calendar_remove', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'av_calendar_remove_all_prices',
            __('Remove all prices from availability calendar', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'av_calendar_remove_all_prices', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'av_calendar_remove_hover_prices',
            __('Remove price details on hover from availability calendar', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'av_calendar_remove_hover_prices', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'av_calendar_show_all_rates',
            __('Show all rates in the price details on hover on the availability calendar', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'av_calendar_show_all_rates', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'google_map_remove',
            __('Remove google map from booking object pages', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_object',
            array('option' => 'google_map_remove', 'settings_name' => BABE_Settings::$option_name)
        );

        ////////////////

        do_action('babe_settings_after_booking_object_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);

        ////////////////

        add_settings_section(
            'setting_section_review',
            __('Reviews','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );

        add_settings_field(
            'add_product_schema_markup',
            __('Add schema.org Product markup to the booking object page','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_review',
            array('option' => 'add_product_schema_markup', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'generate_schema_review_if_no_comments',
            __('Generate 5 star review in schema.org Product markup if no comments found','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_review',
            array('option' => 'generate_schema_review_if_no_comments', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'reviews_allow_to_clients_only',
            __('Allow only customers who have a successful booking to post a review (one review per booking)','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_review',
            array('option' => 'reviews_allow_to_clients_only', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'reviews_in_tabs',
            __('Show reviews in tab on booking object page?','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_review',
            array('option' => 'reviews_in_tabs', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'reviews_comment_template',
            __('Reviews comment template (leave empty to use the default "/comments.php")','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_review',
            array('option' => 'reviews_comment_template', 'settings_name' => BABE_Settings::$option_name)
        );

        ////////////////

        do_action('babe_settings_after_review_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);

        ////////////////

        add_settings_section(
            'setting_section_booking_form',
            __('Booking form','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );

        add_settings_field(
            'max_guests_select',
            __('Booking form: maximum number of guests available to choose','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_form',
            array('option' => 'max_guests_select', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'services_to_booking_form',
            __('Add services to booking form', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_form',
            array('option' => 'services_to_booking_form', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'prefill_date_in_booking_form',
            __('Prepopulates the date field on the booking form, starting with the nearest available date', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_form',
            array('option' => 'prefill_date_in_booking_form', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'hide_guest_prices_in_booking_form',
            __('Hide prices in guest selection fields on the booking form', 'ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_form',
            array('option' => 'hide_guest_prices_in_booking_form', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'booking_form_optional_services_title',
            __('Title for optional services section','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_form',
            array('option' => 'booking_form_optional_services_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'booking_form_mandatory_services_title',
            __('Title for mandatory services section','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_booking_form',
            array('option' => 'booking_form_mandatory_services_title', 'settings_name' => BABE_Settings::$option_name)
        );

        ////////////////

        do_action('babe_settings_after_booking_form_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);
        
        ///////// Currency

        add_settings_section(
            'setting_section_currency',
            __('Currency','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );
        
        add_settings_field(
            'currency',
            __('Select base currency','ba-book-everything'),
            array( __CLASS__, 'setting_currency' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_currency'
        );
        
        add_settings_field(
            'currency_place',
            __('Place of currency symbol in displayed prices','ba-book-everything'),
            array( __CLASS__, 'setting_currency_place' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_currency'
        );
        
        add_settings_field(
            'price_thousand_separator',
            __('Thousand Separator of displayed prices','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_currency',
            array('option' => 'price_thousand_separator', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'price_decimal_separator',
            __('Decimal Separator of displayed prices','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_currency',
            array('option' => 'price_decimal_separator', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'price_decimals',
            __('Number of decimal points shown in displayed prices','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_currency',
            array('option' => 'price_decimals', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'price_from_label',
            __('Label before "price from" amount on the booking item page. Use "%s" to add currency three-letter code ISO 4217','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_currency',
            array('option' => 'price_from_label', 'settings_name' => BABE_Settings::$option_name)
        );
        
        ////////////////
        
        do_action('babe_settings_after_currency_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);
        
        ///////// Payments

        add_settings_section(
            'setting_section_payment',
            __('Payments','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );

        add_settings_field(
            'only_payment_gateway_from_deposit',
            __('For all subsequent payments only allow the payment gateway that was used for the deposit','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_payment',
            array('option' => 'only_payment_gateway_from_deposit', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'payment_methods',
            __('Activate payment methods','ba-book-everything'),
            array( __CLASS__, 'setting_payment_methods' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_payment'
        );
        
        if (empty(BABE_Payments::$payment_methods)){
            BABE_Payments::$payment_methods['cash'] = __('Pay later','ba-book-everything');
        }
        
        foreach(BABE_Payments::$payment_methods as $method => $method_title){
            
            $section_id = 'setting_section_payment';
            $settings_page = BABE_Settings::$option_menu_slug;
            $option_name = BABE_Settings::$option_name;
            
            add_settings_field(
              'title_payment_method_'.$method,
              __('Gateway: ','ba-book-everything').$method_title,
              '__return_false',
              BABE_Settings::$option_menu_slug,
              'setting_section_payment',
              ['class' => 'babe_setting_subtitle']
            );
            
            do_action('babe_settings_payment_method_'.$method, $section_id, $settings_page, $option_name);
        }
        
        ////////////////
        
        do_action('babe_settings_after_payment_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);
        
        ///////// Order

        add_settings_section(
            'setting_section_order',
            __('Order','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );

        add_settings_field(
            'checkout_add_billing_address',
            __('Add billing address fields to the checkout form','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_order',
            array('option' => 'checkout_add_billing_address', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'order_availability_confirm',
            __('Confirm item availability','ba-book-everything'),
            array( __CLASS__, 'setting_order_availability_confirm' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_order'
        );

        add_settings_field(
            'disable_guest_bookings',
            __('Disable guest bookings?','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_order',
            array('option' => 'disable_guest_bookings', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'order_payment_processing_waiting',
            __('Waiting before delete orders with "payment processing" status, minutes','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_order',
            array('option' => 'order_payment_processing_waiting', 'settings_name' => BABE_Settings::$option_name)
        );
        
        ////////////////
        
        do_action('babe_settings_after_order_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);
        
        ///////// Confirmation

        add_settings_section(
            'setting_section_confirm',
            __('Confirmation', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );

        add_settings_field(
            'show_pay_button_on_confirmation_page',
            __('Show "Pay now" button on the confirmation page if the order has "payment expected" or "draft" status','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_confirm',
            array('option' => 'show_pay_button_on_confirmation_page', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'show_reload_page_button_on_confirmation_page',
            __('Show a reload page button on the confirmation page if the order has "payment processing" or "payment expected" status','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_confirm',
            array('option' => 'show_reload_page_button_on_confirmation_page', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'message_av_confirmation',
            __('Message for status "availability confirmation"', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_confirm',
            array('option' => 'message_av_confirmation', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'message_not_available',
            __('Message for status "not available"', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_confirm',
            array('option' => 'message_not_available', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'message_payment_deferred',
            __('Message for status "payment deferred"', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_confirm',
            array('option' => 'message_payment_deferred', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'message_payment_expected',
            __('Message for status "payment expected"', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_confirm',
            array('option' => 'message_payment_expected', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'message_payment_processing',
            __('Message for status "payment processing"', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_confirm',
            array('option' => 'message_payment_processing', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'message_payment_received',
            __('Message for status "payment received"', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_confirm',
            array('option' => 'message_payment_received', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'message_draft',
            __('Message for status "draft"', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_confirm',
            array('option' => 'message_draft', 'settings_name' => BABE_Settings::$option_name)
        );
        
        ////////////////
        
        do_action('babe_settings_after_confirm_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);
        
        ///////// Emails

        add_settings_section(
            'setting_section_emails',
            __('Emails','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );

        do_action('babe_settings_before_email_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);

        //
        add_settings_field(
            'shop_email',
            __('Shop admin email (site admin email by default)'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'shop_email', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_template_separator',
            __('Emails template settings', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );
        
        add_settings_field(
            'email_logo',
            __('Logo image','ba-book-everything'),
            array( __CLASS__, 'img_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_logo', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_header_image',
            __('Header image','ba-book-everything'),
            array( __CLASS__, 'img_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_header_image', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_footer_message',
            __('Footer text (contacts, etc.)','ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_footer_message', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_footer_credit',
            __('Credits text (copyright, etc.)','ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_footer_credit', 'settings_name' => BABE_Settings::$option_name)
        );
        
        //-----------------------//

        do_action('babe_settings_standard_emails', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);
        
        //-----------------------//
        
        add_settings_field(
            'email_new_customer_created_separator',
            __('Customer account created email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );
        
        add_settings_field(
            'email_new_customer_created_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_customer_created_subject', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_new_customer_created_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_customer_created_title', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_new_customer_created_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_customer_created_message', 'settings_name' => BABE_Settings::$option_name)
        );
        
        //-----------------------//
        
        add_settings_field(
            'email_password_reseted_separator',
            __('Customer password reseted email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );
        
        add_settings_field(
            'email_password_reseted_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_password_reseted_subject', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_password_reseted_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_password_reseted_title', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_password_reseted_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_password_reseted_message', 'settings_name' => BABE_Settings::$option_name)
        );
        
        //-----------------------//
        
        add_settings_field(
            'email_template_color_separator',
            __('Emails color scheme', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );
        
        add_settings_field(
            'email_color_font',
            __('Font color','ba-book-everything'),
            array( __CLASS__, 'color_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_color_font', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_color_background',
            __('Background color','ba-book-everything'),
            array( __CLASS__, 'color_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_color_background', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_color_title',
            __('Titles color','ba-book-everything'),
            array( __CLASS__, 'color_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_color_title', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_color_link',
            __('Links color','ba-book-everything'),
            array( __CLASS__, 'color_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_color_link', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_color_button',
            __('Button default color','ba-book-everything'),
            array( __CLASS__, 'color_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_color_button', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_color_button_yes',
            __('Confirm button color','ba-book-everything'),
            array( __CLASS__, 'color_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_color_button_yes', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'email_color_button_no',
            __('Cancel button color','ba-book-everything'),
            array( __CLASS__, 'color_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_color_button_no', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_color_button_change',
            __('Change button color','ba-book-everything'),
            array( __CLASS__, 'color_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_color_button_change', 'settings_name' => BABE_Settings::$option_name)
        );

        ////////////////
        
        do_action('babe_settings_after_email_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);
        
        ///////// Google

        add_settings_section(
            'setting_section_google',
            __('Google map','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );

        add_settings_field(
            'google_map_active',
            __('Add google map functionality?','ba-book-everything'),
            array( __CLASS__, 'is_active_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_google',
            array('option' => 'google_map_active', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'google_api',
            sprintf(__('Google API key (see %1$sGoogle Maps API docs%2$s for details). You need to activate the following libraries in your Google map API: places, marker, routes','ba-book-everything'), '<a href="https://developers.google.com/maps/documentation/embed/get-api-key" target="blank">', '</a>'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_google',
            array('option' => 'google_api', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'google_map_zoom',
            __('Map zoom','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_google',
            array('option' => 'google_map_zoom', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'google_map_start_lat',
            __('Map start latitude','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_google',
            array('option' => 'google_map_start_lat', 'settings_name' => BABE_Settings::$option_name)
        );
        
        add_settings_field(
            'google_map_start_lng',
            __('Map start Longitude','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_google',
            array('option' => 'google_map_start_lng', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'google_map_marker',
            __('Select map marker','ba-book-everything'),
            array( __CLASS__, 'setting_map_marker' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_google'
        );
        
        ////////////////
        
        do_action('babe_settings_after_google_fields', BABE_Settings::$option_menu_slug, BABE_Settings::$option_name);
        
         ///////// BABE Captcha

        add_settings_section(
            'setting_section_captcha',
            __('Login form Captcha','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug
        );

        add_settings_field(
            'captcha_type',
            __('Captcha provider','ba-book-everything'),
            array( __CLASS__, 'setting_captcha_type' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_captcha'
        );

        add_settings_field(
            'captcha_title_google',
            __('Google reCAPTCHA v3','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_captcha',
            array('class' => 'babe_setting_subtitle')
        );

        add_settings_field(
            'recaptcha_site_key',
            '<a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener noreferrer">' . __('Site Key','ba-book-everything') . '</a>',
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_captcha',
            array('option' => 'recaptcha_site_key', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'recaptcha_secret_key',
            '<a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener noreferrer">' . __('Secret Key','ba-book-everything') . '</a>',
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_captcha',
            array('option' => 'recaptcha_secret_key', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'recaptcha_score',
            __('Minimum score (0.0–1.0)','ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_captcha',
            array('option' => 'recaptcha_score', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'captcha_title_turnstile',
            __('Cloudflare Turnstile','ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_captcha',
            array('class' => 'babe_setting_subtitle')
        );

        add_settings_field(
            'turnstile_site_key',
            '<a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer">' . __('Site Key','ba-book-everything') . '</a>',
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_captcha',
            array('option' => 'turnstile_site_key', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'turnstile_secret_key',
            '<a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer">' . __('Secret Key','ba-book-everything') . '</a>',
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_captcha',
            array('option' => 'turnstile_secret_key', 'settings_name' => BABE_Settings::$option_name)
        );

    }

    public static function settings_email_tips() {

        $output = '<div>'. wpautop(__('<strong>There are some useful shortcodes to add order details into emails:</strong>
[babe-order-number] - order number
[babe-order-customer-name] - customer name
[babe-order-admin-notes] - order clarification/notes from the administrator to the client
<i>The following is automatically added to every message:</i>
[babe-order-items] - order items (table view, with property name, price, total amount, paid amount, etc.)
[babe-order-customer-details] - order customer details (table view)
', 'ba-book-everything')).'</div>';

        $output .= '<div>'. wpautop(__('<strong>Notes:</strong>
Typically, the order number and customer name are automatically added to the email templates below in place of placeholders such as %s, %1$s, %2$s
', 'ba-book-everything')).'</div>';

        echo $output;
    }

    ////////////////////////////////////////////////
    /**
     * Add standard email settings
     */
    public static function settings_standard_emails()
    {
        add_settings_field(
            'email_new_order_separator',
            __('Customer New order email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
                '_email_shortcode_tips',
                '',
                array( __CLASS__, 'settings_email_tips' ),
                BABE_Settings::$option_menu_slug,
                'setting_section_emails',
                array('option' => '_email_shortcode_tips', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_new_order_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_order_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_new_order_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_order_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_new_order_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_order_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_order_updated_separator',
            __('Customer order updated email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_order_updated_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_updated_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_order_updated_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_updated_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_order_updated_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_updated_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_new_order_av_confirm_separator',
            __('Customer is waiting for availability confirmation on admin side', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_new_order_av_confirm_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_order_av_confirm_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_new_order_av_confirm_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_order_av_confirm_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_new_order_av_confirm_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_order_av_confirm_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_order_customer_confirmation_separator',
            __('Customer needs to confirm or reject changes to the booking', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_order_customer_confirmation_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_customer_confirmation_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_order_customer_confirmation_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_customer_confirmation_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_order_customer_confirmation_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_customer_confirmation_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_new_order_to_pay_separator',
            __('Customer order to pay email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_new_order_to_pay_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_order_to_pay_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_new_order_to_pay_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_order_to_pay_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_new_order_to_pay_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_new_order_to_pay_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_order_rejected_separator',
            __('Customer order rejected email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_order_rejected_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_rejected_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_order_rejected_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_rejected_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_order_rejected_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_rejected_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_order_canceled_separator',
            __('Customer canceled the order email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_order_canceled_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_canceled_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_order_canceled_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_canceled_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_order_canceled_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_order_canceled_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_admin_new_order_separator',
            __('Admin New order email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_admin_new_order_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_new_order_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_admin_new_order_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_new_order_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_admin_new_order_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_new_order_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_admin_order_updated_separator',
            __('Admin order updated email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_admin_order_updated_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_order_updated_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_admin_order_updated_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_order_updated_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_admin_order_updated_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_order_updated_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_admin_new_order_av_confirm_separator',
            __('Admin availability confirmation email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_admin_new_order_av_confirm_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_new_order_av_confirm_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_admin_new_order_av_confirm_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_new_order_av_confirm_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_admin_new_order_av_confirm_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_new_order_av_confirm_message', 'settings_name' => BABE_Settings::$option_name)
        );

        //-----------------------//

        add_settings_field(
            'email_admin_order_canceled_separator',
            __('Admin order canceled email', 'ba-book-everything'),
            '__return_false',
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('class' => 'babe_settings_subtitle')
        );

        add_settings_field(
            'email_admin_order_canceled_subject',
            __('Subject', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_order_canceled_subject', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_admin_order_canceled_title',
            __('Body title', 'ba-book-everything'),
            array( __CLASS__, 'text_field_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_order_canceled_title', 'settings_name' => BABE_Settings::$option_name)
        );

        add_settings_field(
            'email_admin_order_canceled_message',
            __('Body message', 'ba-book-everything'),
            array( __CLASS__, 'textarea_callback' ),
            BABE_Settings::$option_menu_slug,
            'setting_section_emails',
            array('option' => 'email_admin_order_canceled_message', 'settings_name' => BABE_Settings::$option_name)
        );

    }

    //////////////////////////////

    /**
     * Sanitize standard emails
     *
     * @param array $new_input
     * @param array $input Contains all settings fields as array keys
     * @return array
     */
    static function sanitize_standard_emails( $new_input, $input ){

        $new_input['email_admin_new_order_subject'] = sanitize_text_field($input['email_admin_new_order_subject']);
        $new_input['email_admin_new_order_title'] = sanitize_text_field($input['email_admin_new_order_title']);
        $new_input['email_admin_new_order_message'] = wp_kses_post($input['email_admin_new_order_message']);

        $new_input['email_admin_order_updated_subject'] = sanitize_text_field($input['email_admin_order_updated_subject']);
        $new_input['email_admin_order_updated_title'] = sanitize_text_field($input['email_admin_order_updated_title']);
        $new_input['email_admin_order_updated_message'] = wp_kses_post($input['email_admin_order_updated_message']);

        $new_input['email_admin_new_order_av_confirm_subject'] = sanitize_text_field($input['email_admin_new_order_av_confirm_subject']);
        $new_input['email_admin_new_order_av_confirm_title'] = sanitize_text_field($input['email_admin_new_order_av_confirm_title']);
        $new_input['email_admin_new_order_av_confirm_message'] = wp_kses_post($input['email_admin_new_order_av_confirm_message']);

        $new_input['email_order_customer_confirmation_subject'] = sanitize_text_field($input['email_order_customer_confirmation_subject']);
        $new_input['email_order_customer_confirmation_title'] = sanitize_text_field($input['email_order_customer_confirmation_title']);
        $new_input['email_order_customer_confirmation_message'] = wp_kses_post($input['email_order_customer_confirmation_message']);

        $new_input['email_new_order_av_confirm_subject'] = sanitize_text_field($input['email_new_order_av_confirm_subject']);
        $new_input['email_new_order_av_confirm_title'] = sanitize_text_field($input['email_new_order_av_confirm_title']);
        $new_input['email_new_order_av_confirm_message'] = wp_kses_post($input['email_new_order_av_confirm_message']);

        $new_input['email_new_order_subject'] = sanitize_text_field($input['email_new_order_subject']);
        $new_input['email_new_order_title'] = sanitize_text_field($input['email_new_order_title']);
        $new_input['email_new_order_message'] = wp_kses_post($input['email_new_order_message']);

        $new_input['email_order_updated_subject'] = sanitize_text_field($input['email_order_updated_subject']);
        $new_input['email_order_updated_title'] = sanitize_text_field($input['email_order_updated_title']);
        $new_input['email_order_updated_message'] = wp_kses_post($input['email_order_updated_message']);

        $new_input['email_new_order_to_pay_subject'] = sanitize_text_field($input['email_new_order_to_pay_subject']);
        $new_input['email_new_order_to_pay_title'] = sanitize_text_field($input['email_new_order_to_pay_title']);
        $new_input['email_new_order_to_pay_message'] = wp_kses_post($input['email_new_order_to_pay_message']);

        $new_input['email_order_rejected_subject'] = sanitize_text_field($input['email_order_rejected_subject']);
        $new_input['email_order_rejected_title'] = sanitize_text_field($input['email_order_rejected_title']);
        $new_input['email_order_rejected_message'] = wp_kses_post($input['email_order_rejected_message']);

        $new_input['email_admin_order_canceled_subject'] = sanitize_text_field($input['email_admin_order_canceled_subject']);
        $new_input['email_admin_order_canceled_title'] = sanitize_text_field($input['email_admin_order_canceled_title']);
        $new_input['email_admin_order_canceled_message'] = wp_kses_post($input['email_admin_order_canceled_message']);

        $new_input['email_order_canceled_subject'] = sanitize_text_field($input['email_order_canceled_subject']);
        $new_input['email_order_canceled_title'] = sanitize_text_field($input['email_order_canceled_title']);
        $new_input['email_order_canceled_message'] = wp_kses_post($input['email_order_canceled_message']);

        return $new_input;
    }

////////////////////////////////

     /**
      * Sanitize each setting field as needed
      *
      * @param array $input Contains all settings fields as array keys
      */
      public static function sanitize_settings( $input ){

          $new_input = array();

          $new_input['date_format'] = $input['date_format'] === 'd/m/Y' || $input['date_format'] === 'm/d/Y' ? $input['date_format'] : 'd/m/Y';

          $new_input['attr_tax_prefix'] = sanitize_text_field($input['attr_tax_prefix']);
          $new_input['booking_obj_post_slug'] = sanitize_text_field($input['booking_obj_post_slug']);
          $new_input['zero_price_display_value'] = sanitize_text_field($input['zero_price_display_value']);

          $new_input['booking_obj_post_name'] = sanitize_text_field($input['booking_obj_post_name']);
          $new_input['booking_obj_post_name_general'] = sanitize_text_field($input['booking_obj_post_name_general']);
          $new_input['booking_obj_menu_name'] = sanitize_text_field($input['booking_obj_menu_name']);

          $new_input['mpoints_active'] = absint($input['mpoints_active']);
          $new_input['content_in_tabs'] = absint($input['content_in_tabs']);
          $new_input['reviews_in_tabs'] = absint($input['reviews_in_tabs']);
          $new_input['reviews_allow_to_clients_only'] = absint($input['reviews_allow_to_clients_only']);
          $new_input['add_product_schema_markup'] = absint($input['add_product_schema_markup']);
          $new_input['generate_schema_review_if_no_comments'] = absint($input['generate_schema_review_if_no_comments']);
          $new_input['reviews_comment_template'] = sanitize_text_field($input['reviews_comment_template']);
          $new_input['view_only_uploaded_images'] = absint($input['view_only_uploaded_images']);

          $new_input['results_per_page'] = (int)$input['results_per_page'];
          $new_input['posts_per_taxonomy_page'] = (int)$input['posts_per_taxonomy_page'];
          $new_input['max_guests_select'] = absint($input['max_guests_select']);
          $new_input['av_calendar_max_months'] = absint($input['av_calendar_max_months']);
          $new_input['booking_form_optional_services_title'] = sanitize_text_field($input['booking_form_optional_services_title']);
          $new_input['booking_form_mandatory_services_title'] = sanitize_text_field($input['booking_form_mandatory_services_title']);

          $new_input['results_without_av_check'] = !$input['results_without_av_check'] ? 0 : 1;
          $new_input['results_without_av_cal'] = !$input['results_without_av_cal'] ? 0 : 1;
          $new_input['search_terms_by_logic_or'] = !$input['search_terms_by_logic_or'] ? 0 : 1;
          $new_input['search_result_item_links_without_query_args'] = !$input['search_result_item_links_without_query_args'] ? 0 : 1;
          $new_input['booking_obj_gutenberg'] = $input['booking_obj_gutenberg'] ? 1 : 0;
          $new_input['my_account_disable'] = $input['my_account_disable'] ? 1 : 0;
          $new_input['my_account_remove_login_form'] = $input['my_account_remove_login_form'] ? 1 : 0;

          $new_input['results_view'] = $input['results_view'] === 'full' ? 'full' : 'grid';

          $new_input['google_api'] = $input['google_api'];
          $new_input['google_map_start_lat'] = $input['google_map_start_lat'];
          $new_input['google_map_start_lng'] = $input['google_map_start_lng'];

          $new_input['google_map_zoom'] = absint($input['google_map_zoom']);
          $new_input['google_map_active'] = absint($input['google_map_active']);
          $new_input['google_map_marker'] = absint($input['google_map_marker']);

          $new_input['search_result_page'] = absint($input['search_result_page']);
          $new_input['checkout_page'] = absint($input['checkout_page']);
          $new_input['services_page'] = absint($input['services_page']);
          $new_input['confirmation_page'] = absint($input['confirmation_page']);
          $new_input['my_account_page'] = absint($input['my_account_page']);
          $new_input['terms_page'] = absint($input['terms_page']);
          $new_input['admin_confirmation_page'] = absint($input['admin_confirmation_page']);
          $new_input['customer_confirmation_page'] = absint($input['customer_confirmation_page']);

          $currency_code_options = BABE_Currency::get_currencies();
          $currency = sanitize_text_field($input['currency']);
          $new_input['currency'] = isset($currency_code_options[$currency]) ? $currency : 'USD';

          $new_input['currency_place'] = sanitize_text_field($input['currency_place']);
          $new_input['price_thousand_separator'] = sanitize_text_field($input['price_thousand_separator']);
          $new_input['price_decimal_separator'] = sanitize_text_field($input['price_decimal_separator']);
          $new_input['price_decimals'] = absint($input['price_decimals']);
          $new_input['price_from_label'] = sanitize_text_field($input['price_from_label']);

          $new_input['checkout_add_billing_address'] = $input['checkout_add_billing_address'] ? 1 : 0;
          $new_input['disable_guest_bookings'] = $input['disable_guest_bookings'] ? 1 : 0;
          //order_availability_confirm
          $new_input['order_availability_confirm'] = $input['order_availability_confirm'] === 'manually' ? 'manually' : 'auto';

          $new_input['order_payment_processing_waiting'] = absint($input['order_payment_processing_waiting']);

          $new_input['unitegallery_remove'] = !$input['unitegallery_remove'] ? 0 : 1;
          $new_input['av_calendar_remove'] = !$input['av_calendar_remove'] ? 0 : 1;
          $new_input['av_calendar_remove_hover_prices'] = !$input['av_calendar_remove_hover_prices'] ? 0 : 1;
          $new_input['av_calendar_remove_all_prices'] = !$input['av_calendar_remove_all_prices'] ? 0 : 1;
          $new_input['av_calendar_show_all_rates'] = !$input['av_calendar_show_all_rates'] ? 0 : 1;
          $new_input['google_map_remove'] = !$input['google_map_remove'] ? 0 : 1;

          $new_input['services_to_booking_form'] = !$input['services_to_booking_form'] ? 0 : 1;
          $new_input['prefill_date_in_booking_form'] = empty($input['prefill_date_in_booking_form']) ? 0 : 1;
          $new_input['hide_guest_prices_in_booking_form'] = empty($input['hide_guest_prices_in_booking_form']) ? 0 : 1;
          $new_input['use_minimized_css'] = empty($input['use_minimized_css']) ? 0 : 1;
          $new_input['use_minimized_js'] = empty($input['use_minimized_js']) ? 0 : 1;

          $new_input['show_pay_button_on_confirmation_page'] = absint($input['show_pay_button_on_confirmation_page']);
          $new_input['show_reload_page_button_on_confirmation_page'] = absint($input['show_reload_page_button_on_confirmation_page']);
          $new_input['message_av_confirmation'] = wp_kses_post($input['message_av_confirmation']);
          $new_input['message_not_available'] = wp_kses_post($input['message_not_available']);
          $new_input['message_payment_deferred'] = wp_kses_post($input['message_payment_deferred']);
          $new_input['message_payment_expected'] = wp_kses_post($input['message_payment_expected']);
          $new_input['message_payment_processing'] = wp_kses_post($input['message_payment_processing']);
          $new_input['message_payment_received'] = wp_kses_post($input['message_payment_received']);
          $new_input['message_draft'] = wp_kses_post($input['message_draft']);

          $new_input['shop_email'] = isset($input['shop_email']) ? sanitize_text_field($input['shop_email']) : '';

          $new_input['email_new_customer_created_subject'] = sanitize_text_field($input['email_new_customer_created_subject']);
          $new_input['email_new_customer_created_title'] = sanitize_text_field($input['email_new_customer_created_title']);
          $new_input['email_new_customer_created_message'] = wp_kses_post($input['email_new_customer_created_message']);

          $new_input['email_password_reseted_subject'] = sanitize_text_field($input['email_password_reseted_subject']);
          $new_input['email_password_reseted_title'] = sanitize_text_field($input['email_password_reseted_title']);
          $new_input['email_password_reseted_message'] = wp_kses_post($input['email_password_reseted_message']);

          $new_input['email_logo'] = $input['email_logo'];
          $new_input['email_header_image'] = $input['email_header_image'];
          $new_input['email_footer_message'] = $input['email_footer_message'];
          $new_input['email_footer_credit'] = $input['email_footer_credit'];
          $new_input['email_color_font'] = $input['email_color_font'];
          $new_input['email_color_background'] = $input['email_color_background'];
          $new_input['email_color_title'] = $input['email_color_title'];
          $new_input['email_color_link'] = $input['email_color_link'];
          $new_input['email_color_button'] = $input['email_color_button'];
          $new_input['email_color_button_yes'] = $input['email_color_button_yes'];
          $new_input['email_color_button_no'] = $input['email_color_button_no'];
          $new_input['email_color_button_change'] = $input['email_color_button_change'];

          ///////////////////

          $new_input['only_payment_gateway_from_deposit'] = absint($input['only_payment_gateway_from_deposit']);

          $payment_methods_arr = isset($input['payment_methods']) ? (array)$input['payment_methods'] : array();
          $payment_methods_arr = empty($payment_methods_arr) ? array( 0 => 'cash') : $payment_methods_arr;

          foreach ($payment_methods_arr as $ind => $method){
              $method = sanitize_key($method);
              if (isset(BABE_Payments::$payment_methods[$method])){
                  $new_input['payment_methods'][] = $method;
              }
          }
          ///////////////////

          
          $allowed_captcha_types = array( 'disabled', 'google', 'turnstile' );
          $new_input['captcha_type']       = isset( $input['captcha_type'] ) && in_array( $input['captcha_type'], $allowed_captcha_types, true ) ? $input['captcha_type'] : 'disabled';
          $new_input['recaptcha_site_key']   = $input['recaptcha_site_key']   ?? '';
          $new_input['recaptcha_secret_key'] = $input['recaptcha_secret_key'] ?? '';
          $new_input['recaptcha_score']      = isset( $input['recaptcha_score'] ) ? min( 1.0, max( 0.0, (float) $input['recaptcha_score'] ) ) : 0.5;
          $new_input['turnstile_site_key']   = $input['turnstile_site_key']   ?? '';
          $new_input['turnstile_secret_key'] = $input['turnstile_secret_key'] ?? '';

          ///////////////////

          $new_input = apply_filters('babe_sanitize_'.BABE_Settings::$option_name, $new_input, $input);

          if ( !empty($input['reset_settings']) ){
              $new_input = BABE_Settings::get_default_settings();
          }

          return $new_input;
      }

//////////////////////////////////////    

    public static function color_field_callback($args){
        printf(
            '<input type="text" id="'.$args['option'].'" class="color-field" name="'.$args['settings_name'].'['.$args['option'].']" value="%s" />',
            isset( BABE_Settings::$settings[$args['option']] ) ? esc_attr( BABE_Settings::$settings[$args['option']]) : $args['color']
        );
}
    
////////////////////////////////////


    
    public static function text_field_callback($args){
        $add_class = isset($args['translate']) ? ' class="q_translatable"' : '';
        
        printf(
            '<input type="text"'.$add_class.' id="'.$args['option'].'" name="'.$args['settings_name'].'['.$args['option'].']" value="%s" />',
            isset( BABE_Settings::$settings[$args['option']] ) ? esc_attr( BABE_Settings::$settings[$args['option']]) : ''
        );
    }

    public static function text_field_with_label_callback( array $args ){

        $label = isset($args['label']) ? '<label for="'.$args['option'].'">'
            . $args['label']
            .'</label>' : '';

        echo '<p>'
            .' <input id="'.$args['option'].'" 
        name="'.$args['settings_name'].'['.$args['option'].']" 
        type="text" 
        value="'
            .(isset( BABE_Settings::$settings[$args['option']] ) ? esc_attr( BABE_Settings::$settings[$args['option']]) : '')
            .'" /> '. $label.'
        </p>'
        ;
    }

/////////////////////////////////////////
    
    public static function textarea_callback($args){
        printf(
            '<textarea id="'.$args['option'].'" class="q_translatable" name="'.$args['settings_name'].'['.$args['option'].']" rows=5>%s</textarea>',
            isset( BABE_Settings::$settings[$args['option']] ) ? esc_attr( BABE_Settings::$settings[$args['option']]) : ''
        );
}    

/////////////////////////////////////

    public static function img_field_callback($args){
       $img_src = isset( BABE_Settings::$settings[$args['option']] ) ? BABE_Settings::$settings[$args['option']] : '';

        echo '<div id="'.$args['option'].'_upload_block"><img id="'.$args['option'].'_preview" src="'.$img_src.'" class="_img_field_preview"/>';
        echo '<input type="text" id="'.$args['option'].'" name="'.$args['settings_name'].'['.$args['option'].']" value="'.$img_src.'" /><input type="button" class="'.$args['option'].'_upload" value="'.__('Upload', 'ba-book-everything').'"></div>';

        echo '<script>
    jQuery(document).ready(function($) {
        $(\'.'.$args['option'].'_upload\').click(function(e) {
            e.preventDefault();

            var custom_uploader = wp.media({
                title: \''.__('Custom Image', 'ba-book-everything').'\',
                button: {
                    text: \''.__('Upload Image', 'ba-book-everything').'\'
                },
                multiple: false  // Set this to true to allow multiple files to be selected
            })
            .on(\'select\', function() {
                var attachment = custom_uploader.state().get(\'selection\').first().toJSON();
                $(\'#'.$args['option'].'_preview\').attr(\'src\', attachment.url);
                $(\'#'.$args['option'].'\').val(attachment.url);

            })
            .open();
        });
    });
</script>';
}

////////////// map_marker

    public static function setting_map_marker(){

        $check = isset(BABE_Settings::$settings['google_map_marker']) ?  BABE_Settings::$settings['google_map_marker'] : 1;

        foreach (BABE_Settings::$markers_urls as $key => $url){
           $checked = $key == $check ? ' checked' : '';

           echo '<div class="map_marker_block"><label class="map_marker_img" id="google_map_marker'.$key.'" for="'.BABE_Settings::$option_name.'[google_map_marker]'.$key.'"><img src="'.plugins_url( $url, BABE_PLUGIN ).'"></label><input id="'.BABE_Settings::$option_name.'[google_map_marker]'.$key.'" name="'.BABE_Settings::$option_name.'[google_map_marker]" type="radio" value="'.$key.'"'.$checked.'/></div>';
        }
    }
    
////////////search_result_page 

   public static function setting_page_select($args){
    
    //$args['settings_name']

        $selected_page = isset(BABE_Settings::$settings[$args['option']]) ?  BABE_Settings::$settings[$args['option']] : 0;
        
        $args2 = array(
        'post_type'   => 'page',
        'numberposts' => -1,
        'post_status' => 'publish',
        'orderby' => 'menu_order',
        'order' => 'ASC',
        'suppress_filters' => false,
        );
        
        $posts = get_posts( $args2 );

        // with WPML the selected page can be missing in the list, in another language or not published,
        // and the browser would select and save the first page of the list
        $selected_post = BABE_Functions::is_wpml_active() && $selected_page ? get_post( (int) $selected_page ) : null;

        if ( $selected_post && ! in_array( $selected_post->ID, wp_list_pluck( $posts, 'ID' ), true ) ) {
            $posts[] = $selected_post;
        }
        
        $post_options = '';
        if ( $posts ) {
          foreach ( $posts as $post ) {
             $post_options .= '<option value="'. $post->ID .'" '. selected( $selected_page, $post->ID, false ) .'>'. $post->post_title .'</option>';
          }
        }
        
        $post_options = $post_options ? '<select id="'.$args['option'].'" name="'.$args['settings_name'].'['.$args['option'].']">
        '.$post_options.'
        </select>' : '';

           echo $post_options;

    }
    
/////////////////////////////////////////

    public static function setting_currency_place(){
        
        $selected_place = isset(BABE_Settings::$settings['currency_place']) ?  BABE_Settings::$settings['currency_place'] : 'left';
        
        $place_select = '';
        
		$options  = array(
			'left'        => __( 'Left', 'ba-book-everything' ) . ' (' . BABE_Currency::get_currency_symbol() . '99.99)',
			'right'       => __( 'Right', 'ba-book-everything' ) . ' (99.99' . BABE_Currency::get_currency_symbol() . ')',
			'left_space'  => __( 'Left with space', 'ba-book-everything' ) . ' (' . BABE_Currency::get_currency_symbol() . ' 99.99)',
			'right_space' => __( 'Right with space', 'ba-book-everything' ) . ' (99.99 ' . BABE_Currency::get_currency_symbol() . ')'
		);
        
        foreach ( $options as $code => $name ) {
			$place_select .= '<option value="'. $code .'" '. selected( $selected_place, $code, false ) .'>'. $name . '</option>';
		}
        
        $place_select = $place_select ? '<select id="currency_place" name="'.BABE_Settings::$option_name.'[currency_place]">
        '.$place_select.'
        </select>' : '';
        
        echo $place_select;
        
    }    
    
///////////////////////////////////////

    public static function setting_currency(){
        $currency_code_options = BABE_Currency::get_currencies();
        
        $selected_currency = isset(BABE_Settings::$settings['currency']) ?  BABE_Settings::$settings['currency'] : 'USD';
        
        $currency_select = '';

		foreach ( $currency_code_options as $code => $name ) {
			$currency_select .= '<option value="'. $code .'" '. selected( $selected_currency, $code, false ) .'>'. $name . ' (' . BABE_Currency::get_currency_symbol( $code ) . ')</option>';
		}
        
        $currency_select = $currency_select ? '<select id="currency" name="'.BABE_Settings::$option_name.'[currency]">
        '.$currency_select.'
        </select>' : '';
        
        echo $currency_select;
    }
    
///////////////////////////////////////

    public static function setting_payment_methods(){
        
        $selected_methods_arr = isset(BABE_Settings::$settings['payment_methods']) ?  BABE_Settings::$settings['payment_methods'] : array( 0 => 'cash' );
        
        $output = '';
        
        $i = 1;

		foreach ( BABE_Payments::$payment_methods as $method => $method_title ) {
		  
          $checked = in_array($method, $selected_methods_arr) ? ' checked="checked"' : '';
		  
		  $output .= '<span><input id="'.BABE_Settings::$option_name.'[payment_methods]'.$i.'" name="'.BABE_Settings::$option_name.'[payment_methods][]" type="checkbox" value="'.$method.'" '.$checked.'/><label for="'.BABE_Settings::$option_name.'[payment_methods]'.$i.'">'.$method_title.'</label></span>';
		  $i++;
        }
        
        echo $output;
    }

    ///////////////////////////////////////

    public static function setting_reset_settings($args){

        $output = '<span><input id="'.$args['settings_name'].'['.$args['option'].']" name="'.$args['settings_name'].'['.$args['option'].']" type="checkbox" value="1"/><label for="'.$args['settings_name'].'['.$args['option'].']">'.__('Check this box and click "Save Changes" button to reset all settings to their defaults. <strong>All custom settings will be lost!</strong>', 'ba-book-everything').'</label></span>';

        echo $output;
    }

///////////////////////////////////////////////
    
    public static function is_active_callback($args){

          $default = isset($args['default']) && $args['default'] ? 1 : 0;
        
        $check = BABE_Settings::$settings[$args['option']] ?? $default;

        $checked1 = $check ? 'checked' : '';
        $checked2 = !$check ? 'checked' : '';

        echo '<p><input id="'.$args['settings_name'].'['.$args['option'].']1" name="'.$args['settings_name'].'['.$args['option'].']" type="radio" value="1" '.$checked1.'/><label for="'.$args['settings_name'].'['.$args['option'].']1">'.__('Yes', 'ba-book-everything').'</label></p>';
       echo '<p><input id="'.$args['settings_name'].'['.$args['option'].']2" name="'.$args['settings_name'].'['.$args['option'].']" type="radio" value="0" '.$checked2.'/><label for="'.$args['settings_name'].'['.$args['option'].']2">'.__('No', 'ba-book-everything').'</label></p>';
       
    }
   
/////////////results_view///////////////////////

     public static function setting_results_view(){

        $check = isset(BABE_Settings::$settings['results_view']) ?  BABE_Settings::$settings['results_view'] : 'grid';

        echo '<p><input id="'.BABE_Settings::$option_name.'[results_view]1" name="'.BABE_Settings::$option_name.'[results_view]" type="radio" value="full" '. checked( 'full', $check, 0 ) .'/><label for="'.BABE_Settings::$option_name.'[results_view]1">'.__('Full', 'ba-book-everything').'</label></p>';
       echo '<p><input id="'.BABE_Settings::$option_name.'[results_view]2" name="'.BABE_Settings::$option_name.'[results_view]" type="radio" value="grid" '. checked( 'grid', $check, 0 ) .'/><label for="'.BABE_Settings::$option_name.'[results_view]2">'.__('Grid', 'ba-book-everything').'</label></p>';

   }      

////////setting_order_availability_confirm

    public static function setting_order_availability_confirm(){

        $check = isset(BABE_Settings::$settings['order_availability_confirm']) ?  BABE_Settings::$settings['order_availability_confirm'] : 'auto';

        $checked1 = $check === 'auto' ? 'checked' : '';
        $checked2 = $check === 'manually' ? 'checked' : '';

        echo '<p><input id="'.BABE_Settings::$option_name.'[order_availability_confirm]1" name="'.BABE_Settings::$option_name.'[order_availability_confirm]" type="radio" value="auto" '.$checked1.'/><label id="'.BABE_Settings::$option_name.'_order_availability_confirm1" for="'.BABE_Settings::$option_name.'[order_availability_confirm]1">'.__('Automatically', 'ba-book-everything').'</label></p>';
        echo '<p><input id="'.BABE_Settings::$option_name.'[order_availability_confirm]2" name="'.BABE_Settings::$option_name.'[order_availability_confirm]" type="radio" value="manually" '.$checked2.'/><label id="'.BABE_Settings::$option_name.'_order_availability_confirm2" for="'.BABE_Settings::$option_name.'[order_availability_confirm]2">'.__('Manually (by dashboard or e-mail)', 'ba-book-everything').'</label></p>';

    }

///////////////setting_captcha_type/////////////

    public static function setting_captcha_type() {

        $check = BABE_Settings::get_option( 'captcha_type', 'disabled' );

        $checked1 = checked( 'disabled',  $check, false );
        $checked2 = checked( 'google',    $check, false );
        $checked3 = checked( 'turnstile', $check, false );

        echo '<p><input id="'.BABE_Settings::$option_name.'[captcha_type]disabled" name="'.BABE_Settings::$option_name.'[captcha_type]" type="radio" value="disabled" '.$checked1.'/><label for="'.BABE_Settings::$option_name.'[captcha_type]disabled">'.__('Disabled','ba-book-everything').'</label></p>';
        echo '<p><input id="'.BABE_Settings::$option_name.'[captcha_type]google" name="'.BABE_Settings::$option_name.'[captcha_type]" type="radio" value="google" '.$checked2.'/><label for="'.BABE_Settings::$option_name.'[captcha_type]google">'.__('Google reCAPTCHA v3','ba-book-everything').'</label></p>';
        echo '<p><input id="'.BABE_Settings::$option_name.'[captcha_type]turnstile" name="'.BABE_Settings::$option_name.'[captcha_type]" type="radio" value="turnstile" '.$checked3.'/><label for="'.BABE_Settings::$option_name.'[captcha_type]turnstile">'.__('Cloudflare Turnstile','ba-book-everything').'</label></p>';

    }

/////////////////////

    public static function setting_date_format(){

        $check = isset(BABE_Settings::$settings['date_format']) ?  BABE_Settings::$settings['date_format'] : 'd/m/Y';

        $checked1 = $check == 'd/m/Y' ? 'checked' : '';
        $checked2 = $check == 'm/d/Y' ? 'checked' : '';

        echo '<p><input id="'.BABE_Settings::$option_name.'[date_format]1" name="'.BABE_Settings::$option_name.'[date_format]" type="radio" value="d/m/Y" '.$checked1.'/><label id="'.BABE_Settings::$option_name.'_date_format1" for="'.BABE_Settings::$option_name.'[date_format]1">'.__('d/m/Y', 'ba-book-everything').'</label></p>';
        echo '<p><input id="'.BABE_Settings::$option_name.'[date_format]2" name="'.BABE_Settings::$option_name.'[date_format]" type="radio" value="m/d/Y" '.$checked2.'/><label id="'.BABE_Settings::$option_name.'_date_format2" for="'.BABE_Settings::$option_name.'[date_format]2">'.__('m/d/Y', 'ba-book-everything').'</label></p>';

    }

///////////////////////////
  
}

BABE_Settings_admin::init();
