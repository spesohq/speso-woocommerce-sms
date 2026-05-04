<?php
/**
 * Plugin Name: Speso SMS Notifications for WooCommerce
 * Plugin URI:  https://speso.co
 * Description: Send automated SMS notifications to customers via Speso API. Includes bulk SMS, OTP login, credit management, and full order lifecycle notifications.
 * Version:     1.0.0
 * Author:      Speso
 * Author URI:  https://speso.co
 * License:     GPL-2.0+
 * Text Domain: speso-sms
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SPESO_SMS_VERSION', '1.0.0' );
define( 'SPESO_SMS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPESO_SMS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SPESO_SMS_API_BASE', 'https://business.speso.co/api/v1' );

// Check WooCommerce is active
function speso_sms_check_woocommerce() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="error"><p><strong>Speso SMS</strong> requires WooCommerce to be installed and active.</p></div>';
        });
        return false;
    }
    return true;
}

// Load plugin files
function speso_sms_init() {
    if ( ! speso_sms_check_woocommerce() ) return;

    require_once SPESO_SMS_PLUGIN_DIR . 'includes/class-speso-api.php';
    require_once SPESO_SMS_PLUGIN_DIR . 'includes/class-speso-db.php';
    require_once SPESO_SMS_PLUGIN_DIR . 'includes/class-speso-notifications.php';
    require_once SPESO_SMS_PLUGIN_DIR . 'includes/class-speso-otp.php';
    require_once SPESO_SMS_PLUGIN_DIR . 'admin/class-speso-admin.php';

    new Speso_Notifications();
    new Speso_OTP();

    if ( is_admin() ) {
        new Speso_Admin();
    }
}
add_action( 'plugins_loaded', 'speso_sms_init' );

// Activation hook
register_activation_hook( __FILE__, function() {
    require_once SPESO_SMS_PLUGIN_DIR . 'includes/class-speso-db.php';
    Speso_DB::create_tables();
});
