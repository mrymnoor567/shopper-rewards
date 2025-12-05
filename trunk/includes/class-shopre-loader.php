<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class shopre_Loader {

    public static function shopre_init() {
        // Admin
        if ( is_admin() ) {
            require_once SHOPRE_PATH . 'includes/class-shopre-admin.php';
            shopre_Admin::shopre_init();
        }

        // Rewards (shared logic)
        require_once SHOPRE_PATH . 'includes/class-shopre-rewards.php';
        shopre_Rewards::shopre_init();

// Frontend
if ( ! is_admin() || defined( 'DOING_AJAX' ) ) {
    require_once SHOPRE_PATH . 'includes/class-shopre-frontend.php';
    shopre_Frontend::shopre_init();
}


        // Thank-you / delivery (email + whatsapp)
         require_once SHOPRE_PATH . 'includes/class-shopre-thankyou.php';
          shopre_ThankYou::shopre_init();

    }
}

