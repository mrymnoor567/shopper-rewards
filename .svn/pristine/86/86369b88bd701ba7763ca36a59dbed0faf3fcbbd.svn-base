<?php
if ( ! defined ( 'ABSPATH' ) ) {
    exit;
}
/**
 * Plugin Name:       Shopper Rewards
 * Description:       Shopper Rewards is a lightweight and secure plugin that motivates your customers to add more items to their cart by showing them how close they are to unlocking a *surprise reward*— such as a discount, free shipping, or free products.
 * Version:           1.0.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Maryam Noor
 * Author URI:        https://mrymnoor567.github.io/the-mrym/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       shopper-rewards
 * Requires Plugins:  woocommerce
 */


/* Constants **/
define( 'SHOPRE_VERSION', '1.0.1' );
define( 'SHOPRE_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHOPRE_URL',  plugin_dir_url( __FILE__ ) );
define( 'SHOPRE_BASENAME', plugin_basename( __FILE__ ) ); 


function shopre_assets() {
    wp_enqueue_style( 
        'shopper-rewards', 
        SHOPRE_URL . 'assets/css/shopper-rewards.css', 
        array(), 
        SHOPRE_VERSION 
    );

    wp_enqueue_script( 
        'shopper-rewards', 
        SHOPRE_URL . 'assets/js/shopper-rewards.js', 
        array( 'jquery' ), 
        SHOPRE_VERSION, 
        true 
    );
}
add_action( 'wp_enqueue_scripts', 'shopre_assets' );

/**
 * Activation
 */
function shopre_activate() {
    // WooCommerce must be active
    if ( ! class_exists( 'WooCommerce' ) ) {
        deactivate_plugins( SHOPRE_BASENAME );
        wp_die(
            esc_html__( 'WooCart Surprises requires WooCommerce to be installed and active.', 'shopper-rewards' ),
            esc_html__( 'Plugin dependency check', 'shopper-rewards' ),
            array( 'back_link' => true )
        );
    }

    // Set default settings if not present
    $defaults = array(
        'enabled'               => 1,
        'progress_bar'          => 1,
        'bar_hook'              => 'woocommerce_before_cart',
        'threshold_amount'      => 500, // your currency
        'reward_type'           => 'fixed', // fixed|percent|free_shipping|free_gift
        'fixed_amount'          => 50,
        'percent_value'         => 10,
        'gift_product_id'       => 0,
        'message_before'        => __( 'Add {remaining} to unlock a surprise reward!', 'shopper-rewards' ),
        'message_after'         => __( '🎉 Congratulations! You unlocked a surprise reward.', 'shopper-rewards' ),
        'free_shipping_label'   => __( 'Surprise: Free Shipping', 'shopper-rewards' ),
        'discount_label'        => __( 'Surprise Discount', 'shopper-rewards' ),
    );

      if ( ! get_option( 'shopre_settings' ) ) {
        update_option( 'shopre_settings', $defaults );
    }
}
register_activation_hook( __FILE__, 'shopre_activate' );

/**
 * Deactivation
 */
function shopre_deactivate() {
    // Clean transient/session flags gracefully (do not delete settings on deactivation)
    if ( function_exists( 'WC' ) && WC()->session ) {
        WC()->session->__unset( 'shopre_reward_active' );
        WC()->session->__unset( 'shopre_gift_added' );
    }
}
register_deactivation_hook( __FILE__, 'shopre_deactivate' );

/**
 * Init after all plugins loaded
 */
function shopre_plugins_loaded() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }


    // Core loader
    require_once SHOPRE_PATH . 'includes/class-shopre-loader.php';
    SHOPRE_Loader::shopre_init();
}
add_action( 'plugins_loaded', 'shopre_plugins_loaded' );
