<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * shopre_ThankYou
 * - Sends thank-you email automatically when reward present on order
 * - Shows WhatsApp button on thank-you page to start chat with customer (using customer's phone)
 */
class shopre_ThankYou {

    public static function shopre_init() {
        // Send email / prepare WA link after order processed (order exists)
        add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'shopre_maybe_send_thankyou' ), 20, 3 );

        // Show WhatsApp link / message on thank-you page
        add_action( 'woocommerce_thankyou', array( __CLASS__, 'shopre_maybe_show_whatsapp_link' ), 20 );
    }

    /**
     * Check order for reward and send email if configured.
     *
     * @param int   $order_id
     * @param array $posted_data
     * @param WC_Order|int|null $order
     */
    public static function shopre_maybe_send_thankyou( $order_id, $posted_data = null, $order = null ) {
        if ( ! $order ) {
            $order = wc_get_order( $order_id );
            if ( ! $order ) return;
        }

        $opts = get_option( 'shopre_settings', array() );
        if ( empty( $opts ) ) return;

        // Determine whether this order had a reward
        $reward_meta = $order->get_meta( '_shopre_reward' ); // saved earlier by shopre_Rewards
        $has_reward  = ! empty( $reward_meta );

        // fallback: if no meta, check order subtotal vs threshold (best-effort)
        if ( ! $has_reward ) {
            $threshold = floatval( $opts['threshold_amount'] ?? 0 );
            $subtotal  = floatval( $order->get_subtotal() );
            if ( $threshold > 0 && $subtotal >= $threshold ) {
                $has_reward = true;
                // build minimal reward_meta
                $reward_meta = array( 'type' => $opts['reward_type'] ?? '' );
            }
        }

        if ( ! $has_reward ) return;

        // Get thank-you method
        $method = $opts['thankyou_method'] ?? 'site'; // site|email|whatsapp|all

        // Build placeholders
        $placeholders = self::build_placeholders( $order, $reward_meta );

        // Email: send automatically
        if ( in_array( $method, array( 'email', 'all' ), true ) ) {
            $subject = ! empty( $opts['thankyou_email_subject'] ) ? $opts['thankyou_email_subject'] : __( 'Thank you for your order', 'shopper-rewards' );
            $body    = ! empty( $opts['thankyou_email_body'] ) ? $opts['thankyou_email_body'] : __( 'Hi {customer_name}, thank you for your order #{order_number}.', 'shopper-rewards' );

            $subject = self::shopre_replace_placeholders( $subject, $placeholders );
            $body    = self::shopre_replace_placeholders( $body, $placeholders );

            // Send HTML email
            $to = $order->get_billing_email();
            if ( is_email( $to ) ) {
                $headers = array( 'Content-Type: text/html; charset=UTF-8' );
                // From header optional: site name
                $from_name  = get_option( 'blogname' );
                $from_email = get_option( 'admin_email' );
                if ( $from_name && $from_email ) {
                    $headers[] = 'From: ' . wp_specialchars_decode( $from_name ) . ' <' . $from_email . '>';
                }

                // Use wp_mail
                wp_mail( $to, wp_strip_all_tags( $subject ), nl2br( esc_html( $body ) ), $headers );
            }
        }

        // WhatsApp: we cannot "server send" to WhatsApp without third-party API.
        // We'll optionally create a transient flag so THANK-YOU page can display a clickable wa.me link.
        if ( in_array( $method, array( 'whatsapp', 'all' ), true ) ) {
            // store placeholders/wa link in transient for short time keyed by order id
            $wa_number = isset( $opts['thankyou_whatsapp_number'] ) ? preg_replace( '/\D+/', '', $opts['thankyou_whatsapp_number'] ) : '';
            // If shop owner provided a number, we'll use that as default "from" number in messages shown to admin; but for customer chat we need customer's phone
            $customer_phone = preg_replace( '/\D+/', '', $order->get_billing_phone() );
            $wa_message = ! empty( $opts['thankyou_whatsapp_message'] ) ? $opts['thankyou_whatsapp_message'] : __( 'Hi {customer_name}, thank you for your order #{order_number}.', 'shopper-rewards' );
            $wa_text = self::shopre_replace_placeholders( $wa_message, $placeholders );
            $wa_text_encoded = rawurlencode( $wa_text );

            // If customer phone exists, build wa.me link to customer phone (so customer can open chat)
            $wa_link = '';
            if ( $customer_phone ) {
                // Note: wa.me expects country code without +, e.g. 923001234567
                $wa_link = 'https://wa.me/' . $customer_phone . '?text=' . $wa_text_encoded;
            } elseif ( $wa_number ) {
                // fallback: open chat to shop owner's number (useful for admin)
                $wa_link = 'https://wa.me/' . $wa_number . '?text=' . $wa_text_encoded;
            }

            if ( $wa_link ) {
                // store short transient for this order id (expires 5 minutes)
                set_transient( 'shopre_wa_link_' . $order->get_id(), $wa_link, MINUTE_IN_SECONDS * 10 );
            }
        }
    }

    /**
     * On the thank-you page, show WhatsApp button (if transient exists or customer phone present)
     *
     * @param int $order_id
     */
    public static function shopre_maybe_show_whatsapp_link( $order_id ) {
        if ( ! $order_id ) return;
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $opts = get_option( 'shopre_settings', array() );
        $method = $opts['thankyou_method'] ?? 'site';
        if ( ! in_array( $method, array( 'whatsapp', 'all' ), true ) ) {
            return;
        }

        // First try transient
        $transient_key = 'shopre_wa_link_' . $order_id;
        $wa_link = get_transient( $transient_key );
        if ( ! $wa_link ) {
            // Build live link using saved settings and order data (if customer's phone present)
            $customer_phone = preg_replace( '/\D+/', '', $order->get_billing_phone() );
            $wa_message = ! empty( $opts['thankyou_whatsapp_message'] ) ? $opts['thankyou_whatsapp_message'] : __( 'Hi {customer_name}, thank you for your order #{order_number}.', 'shopper-rewards' );
            $placeholders = self::build_placeholders( $order, $order->get_meta('_shopre_reward') );
            $wa_text = self::shopre_replace_placeholders( $wa_message, $placeholders );
            $wa_text_encoded = rawurlencode( $wa_text );

            if ( $customer_phone ) {
                $wa_link = 'https://wa.me/' . $customer_phone . '?text=' . $wa_text_encoded;
            } else {
                // fallback to shop number if provided
                $wa_number = isset( $opts['thankyou_whatsapp_number'] ) ? preg_replace( '/\D+/', '', $opts['thankyou_whatsapp_number'] ) : '';
                if ( $wa_number ) {
                    $wa_link = 'https://wa.me/' . $wa_number . '?text=' . $wa_text_encoded;
                }
            }
        }

        if ( $wa_link ) {
            // render a small notice/button on thank-you page
            echo '<div class="shopre-thankyou-wa">';
            echo '<a href="' . esc_url( $wa_link ) . '" target="_blank" rel="noopener" class="button">' . esc_html__( 'Open WhatsApp Chat', 'shopper-rewards' ) . '</a>';
            echo '<p class="description">' . esc_html__( 'Click to open WhatsApp chat (customer device will open WhatsApp).', 'shopper-rewards' ) . '</p>';
            echo '</div>';
        }
    }

    /**
     * Replace placeholders in text
     */
    private static function shopre_replace_placeholders( $text, $placeholders = array() ) {
        if ( empty( $text ) ) return $text;
        foreach ( $placeholders as $k => $v ) {
            $text = str_replace( '{' . $k . '}', $v, $text );
        }
        return $text;
    }

    /**
     * Build placeholders array from order + reward meta
     */
    private static function build_placeholders( $order, $reward_meta = array() ) {
        $first_name = $order->get_billing_first_name();
        $order_number = $order->get_order_number();
        $order_total = wc_price( $order->get_total() );

        $reward_type = is_array( $reward_meta ) && ! empty( $reward_meta['type'] ) ? $reward_meta['type'] : ( get_option( 'shopre_settings' )['reward_type'] ?? '' );

        $gift_product = '';
        if ( is_array( $reward_meta ) && ! empty( $reward_meta['gift_id'] ) ) {
            $pid = intval( $reward_meta['gift_id'] );
            $p = wc_get_product( $pid );
            if ( $p ) $gift_product = $p->get_name();
        } else {
            // try from settings
            $pid = intval( get_option( 'shopre_settings' )['gift_product_id'] ?? 0 );
            if ( $pid ) {
                $p = wc_get_product( $pid );
                if ( $p ) $gift_product = $p->get_name();
            }
        }

        return array(
            'customer_name' => $first_name ?: $order->get_billing_last_name() ?: '',
            'order_number'  => $order_number,
            'order_total'   => $order_total,
            'reward_type'   => $reward_type,
            'gift_product'  => $gift_product,
        );
    }
}
