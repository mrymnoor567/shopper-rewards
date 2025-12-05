<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class shopre_Admin {

    public static function shopre_init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
    }

    public static function enqueue_assets($hook) {
    if ($hook !== 'toplevel_page_shopper-rewards') {
        return; 
    }
    // CSS load 
    wp_enqueue_style(
        'shopper-rewards-admin',
        SHOPRE_URL . 'assets/css/shopper-rewards.css',
        array(),
        SHOPRE_VERSION
    );
    // JS load 
    wp_enqueue_script(
        'shopper-rewards-admin',
        SHOPRE_URL . 'assets/js/shopper-rewards.js',
        array('jquery'),
        SHOPRE_VERSION,
        true
    );
}

    public static function menu() {
        add_menu_page(
            __( 'Shopper Rewards', 'shopper-rewards' ),
            __( 'Shopper Rewards', 'shopper-rewards' ),
            'manage_options',
            'shopper-rewards',
            array( __CLASS__, 'render_settings' ),
            'dashicons-awards',
            56
        );
    }

    public static function register_settings() {
        // Register the main option group and option name
         register_setting(
        'shopre_settings_group',
        'shopre_settings',
        array(
            'sanitize_callback' => array( __CLASS__, 'sanitize' ),
        )
    );

        // Create distinct page slugs per tab (these will be used with do_settings_sections)
        $page_general = 'shopper-rewards-general';
        $page_reward  = 'shopper-rewards-reward';
        $page_text    = 'shopper-rewards-text';
        $page_badge   = 'shopper-rewards-badge';
        $page_notices = 'shopper-rewards-notices';

        // Sections for each tab (attached to their page slugs)
        add_settings_section( 'shopre_main',   __( 'General Settings', 'shopper-rewards' ), '__return_false', $page_general );
        add_settings_section( 'shopre_reward', __( 'Reward Settings', 'shopper-rewards' ), '__return_false', $page_reward );
        add_settings_section( 'shopre_text',   __( 'Messages & Labels', 'shopper-rewards' ), '__return_false', $page_text );
        add_settings_section( 'shopre_badge',  __( 'Badge & Thank-you', 'shopper-rewards' ), '__return_false', $page_badge );

        // General tab fields
        self::add_field( 'enabled', 'checkbox', __( 'Enable plugin', 'shopper-rewards' ), 'shopre_main', $page_general );
        self::add_field( 'progress_bar', 'checkbox', __( 'Show progress bar on cart', 'shopper-rewards' ), 'shopre_main', $page_general );
        self::add_field( 'bar_hook', 'select', __( 'Progress bar position (hook)', 'shopper-rewards' ), 'shopre_main', $page_general, array(
            'woocommerce_before_cart' => 'woocommerce_before_cart',
            'woocommerce_cart_totals_before_shipping' => 'woocommerce_cart_totals_before_shipping',
            'woocommerce_after_cart_totals' => 'woocommerce_after_cart_totals',
            'woocommerce_before_shop_loop'          => 'Before Product Loop (Shop Page)',
        ) );
        self::add_field( 'threshold_amount', 'number', __( 'Threshold amount', 'shopper-rewards' ), 'shopre_main', $page_general, array( 'min' => 0, 'step' => '0.01' ) );

        // Add currency dropdown for threshold
       self::add_field( 'threshold_currency', 'select', __( 'Threshold currency', 'shopper-rewards' ), 'shopre_main', $page_general, array(
           'USD' => 'US Dollar ($)',
           'EUR' => 'Euro (€)',
           'GBP' => 'British Pound (£)',
           'AED' => 'UAE Dirham (د.إ)',
           'PKR' => 'Pakistani Rupee (₨)',
           'INR' => 'Indian Rupee (₹)',
           'AUD' => 'Australian Dollar (A$)',
           'CAD' => 'Canadian Dollar (C$)',
        ) );


        // Reward tab fields
        self::add_field( 'reward_type', 'select', __( 'Reward type', 'shopper-rewards'), 'shopre_reward', $page_reward, array(
            'fixed'         => __( 'Fixed Discount', 'shopper-rewards' ),
            'percent'       => __( 'Percentage Discount', 'shopper-rewards' ),
            'free_shipping' => __( 'Free Shipping', 'shopper-rewards' ),
            'free_gift'     => __( 'Free Gift Product', 'shopper-rewards'),
            'notices' => __( 'Notices & Alerts', 'shopper-rewards' ),

        ) );
        self::add_field( 'use_coupon', 'checkbox', __( 'Apply discount using WooCommerce Coupon', 'shopper-rewards' ), 'shopre_reward', $page_reward );
        self::add_field( 'coupon_code', 'text', __( 'Coupon code (optional; auto-create if empty)', 'shopper-rewards' ), 'shopre_reward', $page_reward );
        self::add_field( 'coupon_create_if_missing', 'checkbox', __( 'Auto-create coupon if missing', 'shopper-rewards' ), 'shopre_reward', $page_reward );
        self::add_field( 'fixed_amount', 'number', __( 'Fixed discount amount', 'shopper-rewards' ), 'shopre_reward', $page_reward, array( 'min' => 0, 'step' => '0.01' ) );
        self::add_field( 'percent_value', 'number', __( 'Percent discount (%)', 'shopper-rewards' ), 'shopre_reward', $page_reward, array( 'min' => 0, 'max' => 100, 'step' => '0.01' ) );
        self::add_field( 'gift_product_id', 'number', __( 'Free gift product ID', 'shopper-rewards' ), 'shopre_reward', $page_reward, array( 'min' => 0, 'step' => '1' ) );

        // Messages tab fields
        self::add_field( 'message_before', 'text', __( 'Message before unlock', 'shopper-rewards' ), 'shopre_text', $page_text );
        self::add_field( 'message_after', 'text', __( 'Message after unlock', 'shopper-rewards' ), 'shopre_text', $page_text );
        self::add_field( 'free_shipping_label', 'text', __( 'Free shipping label', 'shopper-rewards' ), 'shopre_text', $page_text );
        self::add_field( 'discount_label', 'text', __( 'Discount label', 'shopper-rewards' ), 'shopre_text', $page_text );

        // Badge tab fields
        self::add_field( 'badge_enabled', 'checkbox', __( 'Show badge / thank-you message', 'shopper-rewards' ), 'shopre_badge', $page_badge );
        self::add_field( 'badge_label', 'text', __( 'Badge / Thank-you label', 'shopper-rewards' ), 'shopre_badge', $page_badge );
        // Badge tab fields
self::add_field( 'badge_enabled', 'checkbox', __( 'Show badge / thank-you message', 'shopper-rewards' ), 'shopre_badge', $page_badge );
self::add_field( 'badge_label', 'text', __( 'Badge / Thank-you label', 'shopper-rewards' ), 'shopre_badge', $page_badge );

// New Thank-you delivery settings
self::add_field( 'thankyou_method', 'select', __( 'Send Thank-you via', 'shopper-rewards' ), 'shopre_badge', $page_badge, array(
    'site'     => __( 'Show on website (default)', 'shopper-rewards' ),
    'email'    => __( 'Email', 'shopper-rewards' ),
    'whatsapp' => __( 'WhatsApp', 'shopper-rewards' ),
    'all'      => __( 'All (Site + Email + WhatsApp)', 'shopper-rewards' ),
) );

self::add_field( 'thankyou_email_subject', 'text', __( 'Email Subject', 'shopper-rewards' ), 'shopre_badge', $page_badge );
self::add_field( 'thankyou_email_body', 'textarea', __( 'Email Message Template', 'shopper-rewards' ), 'shopre_badge', $page_badge );
self::add_field( 'thankyou_whatsapp_number', 'text', __( 'WhatsApp Number (with country code)', 'shopper-rewards'), 'shopre_badge', $page_badge );
self::add_field( 'thankyou_whatsapp_message', 'textarea', __( 'WhatsApp Message Template', 'shopper-rewards' ), 'shopre_badge', $page_badge );


        // Notices tab section
      add_settings_section(
         'shopre_notices',
        __( 'Notices & Alerts Settings', 'shopper-rewards' ),
          '__return_false',
           'shopper-rewards-notices'
);

        self::add_field( 'notice_before', 'text', __( 'Before unlock message', 'shopper-rewards' ), 'shopre_notices', 'shopper-rewards-notices' );
        self::add_field( 'notice_after_fixed', 'text', __( 'After unlock (Fixed discount)', 'shopper-rewards'), 'shopre_notices', 'shopper-rewards-notices' );
        self::add_field( 'notice_after_percent', 'text', __( 'After unlock (Percent discount)', 'shopper-rewards' ), 'shopre_notices', 'shopper-rewards-notices' );
        self::add_field( 'notice_after_free_shipping', 'text', __( 'After unlock (Free Shipping)', 'shopper-rewards' ), 'shopre_notices', 'shopper-rewards-notices' );
        self::add_field( 'notice_after_free_gift', 'text', __( 'After unlock (Free Gift)', 'shopper-rewards'), 'shopre_notices', 'shopper-rewards-notices' );


    }

    /**
     * Helper to register a field
     */
    private static function add_field( $id, $type, $label, $section, $page, $extra = array() ) {
        add_settings_field(
            $id,
            esc_html( $label ),
            array( __CLASS__, 'field_callback' ),
            $page,
            $section,
            array( 'id' => $id, 'type' => $type, 'extra' => $extra )
        );
    }

    /**
     * Renders the field HTML. All fields use the single option array 'shopre_settings'
     */
    public static function field_callback( $args ) {
        $opts  = get_option( 'shopre_settings', array() );
        $id    = $args['id'];
        $type  = $args['type'];
        $extra = $args['extra'];
        $val   = isset( $opts[ $id ] ) ? $opts[ $id ] : '';

        switch ( $type ) {
            case 'checkbox':
                printf(
                    '<label><input type="checkbox" name="shopre_settings[%1$s]" value="1" %2$s /> %3$s</label>',
                    esc_attr( $id ),
                    checked( $val, 1, false ),
                    '' // you can add inline label text here
                );
                break;

            case 'select':
                echo '<select name="shopre_settings[' . esc_attr( $id ) . ']">';
                foreach ( (array) $extra as $k => $label ) {
                    printf( '<option value="%s" %s>%s</option>',
                        esc_attr( $k ),
                        selected( $val, $k, false ),
                        esc_html( $label )
                    );
                }
                echo '</select>';
                break;

           case 'number':
    printf(
        '<input type="number" name="shopre_settings[%1$s]" value="%2$s" %3$s />',
        esc_attr( $id ),
        esc_attr( $val ),
        wp_kses_post( self::number_attrs( (array) $extra ) )
    );
    break;


                case 'textarea': 
        printf('<textarea name="shopre_settings[%1$s]" rows="4" cols="50">%2$s</textarea>',
            esc_attr( $id ),
            esc_textarea( $val )
        );
        break;

            default: // text
                printf(
                    '<input type="text" class="regular-text" name="shopre_settings[%1$s]" value="%2$s" />',
                    esc_attr( $id ),
                    esc_attr( $val )
                );
                
        }

        // field-specific helper text
        if ( $id === 'message_before' ) {
            echo '<p class="description">' . esc_html__( 'Use {remaining} placeholder to show remaining amount.', 'shopper-rewards' ) . '</p>';
        }
        if ( $id === 'coupon_code' ) {
            echo '<p class="description">' . esc_html__( 'If left empty and auto-create is enabled, plugin will generate a code.', 'shopper-rewards' ) . '</p>';
        }
        if ( $id === 'gift_product_id' ) {
            echo '<p class="description">' . esc_html__( 'Enter product ID to be added as free gift.', 'shopper-rewards' ) . '</p>';
        }
    }

    /**
     * Properly render number attributes (min, max, step)
     */
    private static function number_attrs( $extra ) {
    $out = '';
    foreach ( array( 'min','max','step' ) as $k ) {
        if ( isset( $extra[ $k ] ) ) {
            $out .= $k . '="' . esc_attr( $extra[$k] ) . '" ';
        }
    }
    return trim( $out );
}


    /**
     * Sanitize all incoming values (single option array)
     */
   public static function sanitize( $input ) {
    // old saved values 
    $saved = get_option( 'shopre_settings', array() );
    $out   = is_array( $saved ) ? $saved : array();


    // General
    if ( isset( $input['enabled'] ) || array_key_exists('enabled', $input) ) {
        $out['enabled'] = empty( $input['enabled'] ) ? 0 : 1;
    }
    if ( isset( $input['progress_bar'] ) || array_key_exists('progress_bar', $input) ) {
        $out['progress_bar'] = empty( $input['progress_bar'] ) ? 0 : 1;
    }
    if ( isset( $input['bar_hook'] ) ) {
        $allowed_hooks = array(
            'woocommerce_before_cart',
            'woocommerce_cart_totals_before_shipping',
            'woocommerce_after_cart_totals',
            'woocommerce_before_shop_loop',
            'woocommerce_before_cart_table',
            'woocommerce_before_cart_totals',
        );
        $out['bar_hook'] = in_array( $input['bar_hook'], $allowed_hooks, true ) ? $input['bar_hook'] : 'woocommerce_before_cart';
    }
    if ( isset( $input['threshold_amount'] ) ) {
        $out['threshold_amount'] = max( 0, floatval( $input['threshold_amount'] ) );
    }

    // Rewards
    if ( isset( $input['reward_type'] ) ) {
        $allowed_types = array( 'fixed','percent','free_shipping','free_gift' );
        $out['reward_type'] = in_array( $input['reward_type'], $allowed_types, true ) ? $input['reward_type'] : 'fixed';
    }
    if ( isset( $input['use_coupon'] ) || array_key_exists('use_coupon', $input) ) {
        $out['use_coupon'] = empty( $input['use_coupon'] ) ? 0 : 1;
    }
    if ( isset( $input['coupon_code'] ) ) {
        $out['coupon_code'] = sanitize_text_field( $input['coupon_code'] );
    }
    if ( isset( $input['coupon_create_if_missing'] ) || array_key_exists('coupon_create_if_missing', $input) ) {
        $out['coupon_create_if_missing'] = empty( $input['coupon_create_if_missing'] ) ? 0 : 1;
    }
    if ( isset( $input['fixed_amount'] ) ) {
        $out['fixed_amount'] = max( 0, floatval( $input['fixed_amount'] ) );
    }
    if ( isset( $input['percent_value'] ) ) {
        $out['percent_value'] = min( 100, max( 0, floatval( $input['percent_value'] ) ) );
    }
    if ( isset( $input['gift_product_id'] ) ) {
        $out['gift_product_id'] = max( 0, intval( $input['gift_product_id'] ) );
    }

    // Messages
    if ( isset( $input['message_before'] ) ) {
        $out['message_before'] = sanitize_text_field( $input['message_before'] );
    }
    if ( isset( $input['message_after'] ) ) {
        $out['message_after'] = sanitize_text_field( $input['message_after'] );
    }
    if ( isset( $input['free_shipping_label'] ) ) {
        $out['free_shipping_label'] = sanitize_text_field( $input['free_shipping_label'] );
    }
    if ( isset( $input['discount_label'] ) ) {
        $out['discount_label'] = sanitize_text_field( $input['discount_label'] );
    }

    // Badge
    if ( isset( $input['badge_enabled'] ) || array_key_exists('badge_enabled', $input) ) {
        $out['badge_enabled'] = empty( $input['badge_enabled'] ) ? 0 : 1;
    }
    if ( isset( $input['badge_label'] ) ) {
        $out['badge_label'] = sanitize_text_field( $input['badge_label'] );
    }
    // Badge (existing)
if ( isset( $input['badge_enabled'] ) || array_key_exists('badge_enabled', $input) ) {
    $out['badge_enabled'] = empty( $input['badge_enabled'] ) ? 0 : 1;
}
if ( isset( $input['badge_label'] ) ) {
    $out['badge_label'] = sanitize_text_field( $input['badge_label'] );
}

// New Thank-you delivery settings
$allowed_methods = array( 'site', 'email', 'whatsapp', 'all' );
$thankyou_method = isset( $input['thankyou_method'] ) ? $input['thankyou_method'] : 'site';
$out['thankyou_method'] = in_array( $thankyou_method, $allowed_methods, true ) ? $thankyou_method : 'site';

if ( isset( $input['thankyou_method'] ) && in_array( $input['thankyou_method'], $allowed_methods, true ) ) {
    $out['thankyou_method'] = $input['thankyou_method'];
} else {
    $out['thankyou_method'] = 'site'; // default
}

if ( isset( $input['thankyou_email_subject'] ) ) {
    $out['thankyou_email_subject'] = sanitize_text_field( $input['thankyou_email_subject'] );
}
if ( isset( $input['thankyou_email_body'] ) ) {
    $out['thankyou_email_body'] = sanitize_textarea_field( $input['thankyou_email_body'] );
}
if ( isset( $input['thankyou_whatsapp_number'] ) ) {
    $out['thankyou_whatsapp_number'] = sanitize_text_field( $input['thankyou_whatsapp_number'] );
}
if ( isset( $input['thankyou_whatsapp_message'] ) ) {
    $out['thankyou_whatsapp_message'] = sanitize_textarea_field( $input['thankyou_whatsapp_message'] );
}


    // Notices
    if ( isset( $input['notice_before'] ) ) {
        $out['notice_before'] = sanitize_text_field( $input['notice_before'] );
}
    if ( isset( $input['notice_after_fixed'] ) ) {
       $out['notice_after_fixed'] = sanitize_text_field( $input['notice_after_fixed'] );
}
    if ( isset( $input['notice_after_percent'] ) ) {
       $out['notice_after_percent'] = sanitize_text_field( $input['notice_after_percent'] );
}
    if ( isset( $input['notice_after_free_shipping'] ) ) {
        $out['notice_after_free_shipping'] = sanitize_text_field( $input['notice_after_free_shipping'] );
}
    if ( isset( $input['notice_after_free_gift'] ) ) {
        $out['notice_after_free_gift'] = sanitize_text_field( $input['notice_after_free_gift'] );
}

    return $out;
}

    /**
     * Render the tabbed settings page. Each tab calls the matching page slug for do_settings_sections()
     */
    public static function render_settings() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    
    if ( isset( $_GET['_shopre_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_shopre_nonce'] ) ), 'shopre_tab_nonce' ) ) {
    $active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
} else {
    $active_tab = 'general';
}

    $tabs = array(
        'general' => __( 'General', 'shopper-rewards' ),
        'reward'  => __( 'Rewards', 'shopper-rewards' ),
        'text'    => __( 'Messages & Labels', 'shopper-rewards' ),
        'badge'   => __( 'Badge & Thank-you', 'shopper-rewards' ),
        'notices' => __( 'Notices & Alerts', 'shopper-rewards' ),
    );

    $page_map = array(
        'general' => 'shopper-rewards-general',
        'reward'  => 'shopper-rewards-reward',
        'text'    => 'shopper-rewards-text',
        'badge'   => 'shopper-rewards-badge',
        'notices' => 'shopper-rewards-notices',
        
    );

    echo '<div class="wrap">
        <h1 class="shopper-reward-title">' . esc_html__( 'Shopper Rewards Settings', 'shopper-rewards' ) . '</h1>';

    echo '<h2 class="nav-tab-wrapper">';
    foreach ( $tabs as $tab => $label ) {
        $class = ( $active_tab === $tab ) ? ' nav-tab-active' : '';
       $nonce = wp_create_nonce( 'shopre_tab_nonce' );

echo '<a href="' . esc_url( add_query_arg( array(
    'page' => 'shopper-rewards',
    'tab'  => $tab,
    '_shopre_nonce' => $nonce,
), admin_url( 'admin.php' ) ) ) . '" class="nav-tab' . esc_attr( $class ) . '">' . esc_html( $label ) . '</a>';

    }
    echo '</h2>';

    // show settings errors
    settings_errors();

    echo '<form action="options.php" method="post">';
    settings_fields( 'shopre_settings_group' );

    $page_slug = isset( $page_map[ $active_tab ] ) ? $page_map[ $active_tab ] : $page_map['general'];
    do_settings_sections( $page_slug );

    submit_button();
    echo '</form></div>';
}
}
