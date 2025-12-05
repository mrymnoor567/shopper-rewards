<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class shopre_Rewards {

    public static function shopre_init() {
        // Apply discount via fees when eligible
        add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'maybe_apply_discount' ), 20, 1 );

        // Free shipping: zero out shipping rates if eligible
        add_filter( 'woocommerce_package_rates', array( __CLASS__, 'maybe_free_shipping' ), 20, 2 );

        // Free gift handling (add/remove, ensure price = 0)
        add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'maybe_make_gift_free' ), 20 );
        add_action( 'woocommerce_cart_loaded_from_session', array( __CLASS__, 'sync_gift_state' ) );
        add_action( 'woocommerce_cart_updated', array( __CLASS__, 'sync_gift_state' ) );

        // Remove coupon if no longer eligible
        add_action( 'template_redirect', array( __CLASS__, 'maybe_remove_coupon_if_ineligible' ) );

        // Save reward meta to order when created
        add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'add_reward_order_meta' ), 20, 2 );
    }

    private static function get_opts() {
        return get_option( 'shopre_settings', array() );
    }

    private static function is_enabled() {
        $o = self::get_opts();
        return ( ! empty( $o['enabled'] ) );
    }

    private static function is_eligible() {
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) return false;
        $o = self::get_opts();
        $threshold = floatval( $o['threshold_amount'] ?? 0 );
        if ( $threshold <= 0 ) return false;

        $subtotal = floatval( WC()->cart->get_subtotal() );
        return ( $subtotal >= $threshold );
    }

    /**
     * MAIN: Apply discount (as fee or coupon) and ensure gift state synced.
     */
    public static function maybe_apply_discount( $cart ) {
        if ( ! self::is_enabled() || ! $cart ) return;

        $opts = self::get_opts();
        $type = $opts['reward_type'] ?? 'fixed';
        $label = $opts['discount_label'] ?? __( 'Surprise Discount', 'shopper-rewards' );

        // Track eligibility in session for other hooks
        $eligible = self::is_eligible();
        if ( function_exists( 'WC' ) && WC()->session ) {
            WC()->session->set( 'shopre_reward_active', $eligible ? 1 : 0 );
        }

        if ( ! $eligible ) {
            // Remove any negative fee applied previously (WooCommerce will recalc and not keep past fees).
            // Ensure coupon removed if it was applied
            if ( ! empty( $opts['use_coupon'] ) && ! empty( WC()->cart ) ) {
                self::maybe_remove_coupon();
            }
            // also ensure gift removed
            self::handle_gift_add_remove();
            return;
        }

        // If reward is discount type, either apply coupon or negative fee
        if ( in_array( $type, array( 'fixed', 'percent' ), true ) ) {
            if ( ! empty( $opts['use_coupon'] ) ) {
                // Create coupon if requested & apply
                $coupon_code = self::ensure_coupon( $opts );
                if ( $coupon_code ) {
                    if ( ! WC()->cart->has_discount( $coupon_code ) ) {
                        // Apply coupon (this triggers calculate again normally)
                        WC()->cart->apply_coupon( $coupon_code );
                    }
                }
            } else {
                // Use negative fee method (existing)
                $subtotal = floatval( $cart->get_subtotal() );
                if ( $type === 'fixed' ) {
                    $amount = max( 0, floatval( $opts['fixed_amount'] ?? 0 ) );
                    if ( $amount > 0 ) {
                        // Add negative fee for discount
                        $cart->add_fee( $label, -1 * $amount, false );
                    }
                } else { // percent
                    $p = max( 0, min( 100, floatval( $opts['percent_value'] ?? 0 ) ) );
                    if ( $p > 0 ) {
                        $discount = ( $subtotal * ( $p / 100 ) );
                        if ( $discount > 0 ) {
                            $cart->add_fee( $label . ' (' . $p . '%)', -1 * $discount, false );
                        }
                    }
                }
            }
        }

        // Handle gift add/remove
        self::handle_gift_add_remove();
    }

    /**
     * Ensure coupon exists if configured; returns coupon code or false.
     */
    private static function ensure_coupon( $opts ) {
        $code = trim( $opts['coupon_code'] ?? '' );

        // If no code provided, generate one
        if ( empty( $code ) ) {
            $code = 'shopre-' . strtoupper( wp_generate_password( 6, false, false ) );
        }

        // Check if coupon exists
        $coupon_id = wc_get_coupon_id_by_code( $code );
        if ( $coupon_id ) {
            // Ensure coupon settings match current reward settings (we update minimal fields)
            self::update_coupon_fields( $coupon_id, $opts );
            return $code;
        }

        // If not exists and create_if_missing allowed -> create coupon
        if ( ! empty( $opts['coupon_create_if_missing'] ) ) {
            $coupon_id = self::create_coupon( $code, $opts );
            if ( $coupon_id ) return $code;
        }

        return false;
    }

    /**
     * Create coupon post and set meta based on reward type.
     */
    private static function create_coupon( $code, $opts ) {
        // Prepare coupon post
        $coupon = array(
            'post_title'   => $code,
            'post_content' => '',
            'post_status'  => 'publish',
            'post_author'  => get_current_user_id(),
            'post_type'    => 'shop_coupon',
        );
        $coupon_id = wp_insert_post( $coupon );

        if ( ! $coupon_id || is_wp_error( $coupon_id ) ) return false;

        // Set common meta
        update_post_meta( $coupon_id, 'discount_type', ( $opts['reward_type'] === 'percent' ? 'percent' : 'fixed_cart' ) );
        if ( $opts['reward_type'] === 'percent' ) {
            update_post_meta( $coupon_id, 'coupon_amount', floatval( $opts['percent_value'] ?? 0 ) );
        } else {
            update_post_meta( $coupon_id, 'coupon_amount', floatval( $opts['fixed_amount'] ?? 0 ) );
        }

        // Restrict usage: single use per customer? leave default unlimited - store owner can change later
        update_post_meta( $coupon_id, 'individual_use', 'no' );
        update_post_meta( $coupon_id, 'usage_limit', '' );
        update_post_meta( $coupon_id, 'usage_limit_per_user', '' );
        // Auto-apply coupon: nothing built-in in WC — we apply programmatically during session

        return $coupon_id;
    }

    /**
     * Update coupon fields if exists (keeps amounts in sync).
     */
    private static function update_coupon_fields( $coupon_id, $opts ) {
        if ( ! $coupon_id ) return;
        if ( $opts['reward_type'] === 'percent' ) {
            update_post_meta( $coupon_id, 'discount_type', 'percent' );
            update_post_meta( $coupon_id, 'coupon_amount', floatval( $opts['percent_value'] ?? 0 ) );
        } elseif ( $opts['reward_type'] === 'fixed' ) {
            update_post_meta( $coupon_id, 'discount_type', 'fixed_cart' );
            update_post_meta( $coupon_id, 'coupon_amount', floatval( $opts['fixed_amount'] ?? 0 ) );
        }
    }

    /**
     * Remove coupon when ineligible
     */
    private static function maybe_remove_coupon() {
        $opts = self::get_opts();
        if ( empty( $opts['coupon_code'] ) && empty( $opts['coupon_create_if_missing'] ) ) {
            // nothing to do if coupon not configured and not auto-created
            return;
        }

        $code = trim( $opts['coupon_code'] ?? '' );
        // if code empty, we used generated code; we must check session stored code
        if ( empty( $code ) ) {
            $sess = ( function_exists( 'WC' ) && WC()->session ) ? WC()->session->get( 'shopre_coupon_code', '' ) : '';
            $code = $sess;
        }

        if ( empty( $code ) ) return;

        if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->has_discount( $code ) ) {
            WC()->cart->remove_coupon( $code );
            wc_print_notices(); // refresh notices if necessary
        }

        // remove saved session coupon code
        if ( function_exists( 'WC' ) && WC()->session ) {
            WC()->session->__unset( 'shopre_coupon_code' );
        }
    }

    /**
     * Remove coupon if ineligible on page load (prevents coupon stuck)
     */
    public static function maybe_remove_coupon_if_ineligible() {
        if ( ! self::is_enabled() || ! function_exists( 'WC' ) || ! WC()->cart ) return;

        $opts = self::get_opts();
        if ( empty( $opts['use_coupon'] ) ) return; // only relevant if using coupon

        $eligible = self::is_eligible();
        if ( ! $eligible ) {
            self::maybe_remove_coupon();
        } else {
            // Ensure coupon exists and applied
            $code = self::ensure_coupon( $opts );
            if ( $code && ! WC()->cart->has_discount( $code ) ) {
                WC()->cart->apply_coupon( $code );
                if ( function_exists( 'WC' ) && WC()->session ) {
                    WC()->session->set( 'shopre_coupon_code', $code );
                }
            }
        }
    }

    /**
     * Free shipping: set shipping rates to zero when eligible
     */
    public static function maybe_free_shipping( $rates, $package ) {
        if ( ! self::is_enabled() ) return $rates;

        $opts = self::get_opts();
        $type = $opts['reward_type'] ?? '';
        if ( $type !== 'free_shipping' ) return $rates;

        $active = ( function_exists( 'WC' ) && WC()->session ) ? intval( WC()->session->get( 'shopre_reward_active', 0 ) ) : 0;
        if ( ! $active ) return $rates;

        $label = $opts['free_shipping_label'] ?? __( 'Surprise: Free Shipping', 'shopper-rewards' );

        foreach ( $rates as $rate_id => $rate ) {
            $rates[ $rate_id ]->cost = 0;
            if ( ! empty( $rates[ $rate_id ]->label ) ) {
                $rates[ $rate_id ]->label = $label;
            }
            if ( isset( $rates[ $rate_id ]->taxes ) && is_array( $rates[ $rate_id ]->taxes ) ) {
                foreach ( $rates[ $rate_id ]->taxes as $i => $tax ) {
                    $rates[ $rate_id ]->taxes[ $i ] = 0;
                }
            }
        }
        return $rates;
    }

    /**
     * Free gift: add/remove product and force its price to 0.
     */
    private static function handle_gift_add_remove() {
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) return;

        $opts = self::get_opts();
        if ( ( $opts['reward_type'] ?? '' ) !== 'free_gift' ) {
            self::remove_gift_if_present();
            return;
        }

        $eligible = self::is_eligible();
        if ( function_exists( 'WC' ) && WC()->session ) {
            WC()->session->set( 'shopre_reward_active', $eligible ? 1 : 0 );
        }

        if ( ! $eligible ) {
            self::remove_gift_if_present();
            return;
        }

        $gift_id = intval( $opts['gift_product_id'] ?? 0 );
        if ( $gift_id <= 0 ) return;

        // Already in cart?
        $found_key = self::find_gift_cart_item_key( $gift_id );
        if ( $found_key ) {
            if ( function_exists( 'WC' ) && WC()->session ) {
                WC()->session->set( 'shopre_gift_added', 1 );
            }
            return;
        }

        $product = wc_get_product( $gift_id );
        if ( ! $product ) return;

        // Add gift (qty 1) with special cart item meta
        $cart_key = WC()->cart->add_to_cart( $gift_id, 1, 0, array(), array( '_shopre_free_gift' => 1 ) );
        if ( $cart_key && function_exists( 'WC' ) && WC()->session ) {
            WC()->session->set( 'shopre_gift_added', 1 );
        }
    }

    public static function find_gift_cart_item_key( $product_id ) {
        foreach ( WC()->cart->get_cart() as $key => $item ) {
            if ( intval( $item['product_id'] ) === intval( $product_id ) && ! empty( $item['_shopre_free_gift'] ) ) {
                return $key;
            }
        }
        return false;
    }

    private static function remove_gift_if_present() {
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) return;

        $opts    = self::get_opts();
        $gift_id = intval( $opts['gift_product_id'] ?? 0 );
        if ( $gift_id <= 0 ) return;

        $key = self::find_gift_cart_item_key( $gift_id );
        if ( $key ) {
            WC()->cart->remove_cart_item( $key );
        }

        if ( function_exists( 'WC' ) && WC()->session ) {
            WC()->session->__unset( 'shopre_gift_added' );
        }
    }

    public static function sync_gift_state() {
        // Ensure gift remains only when eligible
        self::handle_gift_add_remove();
    }

    public static function maybe_make_gift_free( $cart ) {
        if ( ! self::is_enabled() || ! $cart ) return;

        $opts = self::get_opts();
        if ( ( $opts['reward_type'] ?? '' ) !== 'free_gift' ) return;

        $gift_id = intval( $opts['gift_product_id'] ?? 0 );
        if ( $gift_id <= 0 ) return;

        foreach ( $cart->get_cart() as $key => $item ) {
            if ( intval( $item['product_id'] ) === $gift_id && ! empty( $item['_shopre_free_gift'] ) ) {
                if ( $item['data'] && method_exists( $item['data'], 'set_price' ) ) {
                    $item['data']->set_price( 0 );
                }
            }
        }
    }

    /**
     * When checkout order is created, save reward details into order meta
     */
    public static function add_reward_order_meta( $order, $data ) {
        if ( ! function_exists( 'WC' ) || ! WC()->session ) return;

        $opts = self::get_opts();
        if ( ! self::is_eligible() ) return;

        $reward = array(
            'type' => $opts['reward_type'] ?? '',
        );

        if ( $reward['type'] === 'fixed' ) {
            $reward['value'] = floatval( $opts['fixed_amount'] ?? 0 );
        } elseif ( $reward['type'] === 'percent' ) {
            $reward['value'] = floatval( $opts['percent_value'] ?? 0 );
        } elseif ( $reward['type'] === 'free_gift' ) {
            $reward['gift_id'] = intval( $opts['gift_product_id'] ?? 0 );
        }

        // If coupon applied, save coupon code
        $coupon_used = '';
        if ( ! empty( $opts['use_coupon'] ) ) {
            $coupon_used = ( WC()->session->get( 'shopre_coupon_code', '' ) ) ?: ( $opts['coupon_code'] ?? '' );
            if ( ! $coupon_used && ! empty( $opts['coupon_code'] ) ) {
                $coupon_used = $opts['coupon_code'];
            }
        }
        if ( $coupon_used ) {
            $reward['coupon'] = $coupon_used;
        }

        // Badge label if used
        if ( ! empty( $opts['badge_enabled'] ) && ! empty( $opts['badge_label'] ) ) {
            $reward['badge'] = $opts['badge_label'];
        }

        if ( ! empty( $reward ) ) {
            $order->update_meta_data( '_shopre_reward', $reward );
        }
    }
 
}

// Show "Message Before Unlock" on Shop and Cart pages only once
add_action( 'woocommerce_before_shop_loop', 'shopre_display_before_unlock_notice' );
add_action( 'woocommerce_before_cart', 'shopre_display_before_unlock_notice' );

function shopre_display_before_unlock_notice() {
    static $shown = false;
    if ( $shown ) return; // Prevent multiple display
    $shown = true;

    if ( ! function_exists( 'WC' ) || ! WC()->cart ) return;

    $opts = get_option( 'shopre_settings', array() );
    if ( empty( $opts['enabled'] ) ) return;

    $threshold = isset( $opts['threshold_amount'] ) ? floatval( $opts['threshold_amount'] ) : 0;
    if ( $threshold <= 0 ) return;

    $cart_total = floatval( WC()->cart->get_subtotal() );
    $remaining  = max( 0, $threshold - $cart_total );

    // Get the message from your plugin settings
    $msg_before = isset( $opts['message_before'] ) ? trim( $opts['message_before'] ) : '';

    //  Only show message if it's defined in settings and user hasn't unlocked reward yet
    if ( $remaining > 0 && ! empty( $msg_before ) ) {
        $message = str_replace( '{remaining}', wc_price( $remaining ), $msg_before );
        wc_print_notice( wp_kses_post( $message ), 'notice' );
    }
}
