<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class shopre_Frontend {

   public static function shopre_init() {

    add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
    $opts = get_option( 'shopre_settings', array() );
    if ( empty( $opts['enabled'] ) || empty( $opts['progress_bar'] ) ) {
        return;
    }

    // Try primary hook (theme-defined or default)
    $hook  = ! empty( $opts['bar_hook'] ) ? $opts['bar_hook'] : 'woocommerce_before_cart';
    // Sanitize user-saved hook
    $hook = sanitize_key( $hook );
    add_action( $hook, array( __CLASS__, 'progress_bar' ), 15 );

    //  Fallback 1: if theme doesn’t use that hook on cart page
    add_action( 'template_redirect', function() use ( $hook ) {
        if ( is_cart() && ! did_action( $hook ) ) {
            add_action( 'woocommerce_before_cart_table', array(  __CLASS__, 'progress_bar' ), 15 );
        }
    });

    //  Fallback 2: if all else fails, inject via content filter
    add_filter( 'the_content', function( $content ) {
        if ( is_cart() && strpos( $content, 'shopre-bar-wrap' ) === false ) {
            ob_start();
            shopre_Frontend::progress_bar();
            $bar = ob_get_clean();
            return $bar . $content;
        }
        return $content;
    }, 5 );

    

    //  Badge display (independent)
    add_action( 'woocommerce_before_cart', array( __CLASS__, 'maybe_show_badge' ), 5 );
    add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'maybe_show_badge' ), 5 );
}


    public static function assets() {
        wp_enqueue_style( 'shopper-rewards', SHOPRE_URL . 'assets/css/shopper-rewards.css', array(), SHOPRE_VERSION );
        wp_enqueue_script( 'shopper-rewards', SHOPRE_URL . 'assets/js/shopper-rewards.js', array( 'jquery' ), SHOPRE_VERSION, true );
    }


    public static function progress_bar() {

    // === GLOBAL SINGLE INSTANCE LOCK (CORRECT PLACE) ===
    if ( isset( $GLOBALS['shopre_bar_shown'] ) && $GLOBALS['shopre_bar_shown'] === true ) {
        return; // block duplicated rendering
    }
    $GLOBALS['shopre_bar_shown'] = true; // mark as rendered

    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return;
    }


        $opts       = get_option( 'shopre_settings', array() );
        $threshold  = floatval( $opts['threshold_amount'] ?? 0 );
        if ( empty( $opts['enabled'] ) || $threshold <= 0 ) return;

        // Use cart subtotal (excluding taxes/shipping)
        $subtotal   = floatval( WC()->cart->get_subtotal() );
        $remaining  = max( 0, $threshold - $subtotal );
        $progress   = $threshold > 0 ? min( 100, round( ( $subtotal / $threshold ) * 100 ) ) : 0;

        $before_msg = $opts['message_before'] ?? '';
        $after_msg  = $opts['message_after']  ?? '';

        echo '<div class="shopre-bar-wrap">';
        echo '<div class="shopre-bar-track">';
        echo '<span class="shopre-bar-fill" data-progress="' . esc_attr( $progress ) . '"></span>';
        echo '</div>';

        if ( $remaining > 0 ) {
            $msg = str_replace( '{remaining}', wc_price( $remaining ), $before_msg );
            echo '<p class="shopre-bar-msg">' . wp_kses_post( $msg ) . '</p>';
        } else {
            echo '<p class="shopre-bar-msg shopre-success">' . wp_kses_post( $after_msg ) . '</p>';
        }
        echo '</div>';
    }


    public static function maybe_show_badge() {
        if ( ! function_exists( 'WC' ) || ! WC()->session ) return;

        $opts = get_option( 'shopre_settings', array() );
        if ( empty( $opts['badge_enabled'] ) ) return;

        $active = intval( WC()->session->get( 'shopre_reward_active', 0 ) );
        if ( ! $active ) return;

        $label = ! empty( $opts['badge_label'] ) ? $opts['badge_label'] : __( 'You unlocked a surprise reward!', 'shopper-rewards' );

        // Show as a notice on cart/checkout pages
        if ( function_exists( 'wc_print_notice' ) ) {
            wc_print_notice( wp_kses_post( $label ), 'notice' );
        } else {
            echo '<div class="shopre-badge-notice">' . esc_html( $label ) . '</div>';
        }
    }
}
