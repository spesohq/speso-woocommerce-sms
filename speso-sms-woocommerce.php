<?php
/**
 * Plugin Name: Speso SMS for WooCommerce
 * Plugin URI:  https://speso.co
 * Description: Send automated SMS notifications to customers via Speso for order updates, registration, bulk SMS, OTP mobile login, and credit management.
 * Version:     1.1.1
 * Author:      Speso
 * Author URI:  https://speso.co
 * License:     GPL-2.0+
 * Text Domain: speso-sms
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 6.0
 * WC tested up to: 10.7
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'SPESO_SMS_VERSION', '1.1.1' );
define( 'SPESO_SMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPESO_SMS_URL', plugin_dir_url( __FILE__ ) );

require_once SPESO_SMS_DIR . 'includes/class-speso-api.php';
require_once SPESO_SMS_DIR . 'includes/class-speso-sms-log.php';
require_once SPESO_SMS_DIR . 'includes/class-speso-notifications.php';
require_once SPESO_SMS_DIR . 'includes/class-speso-bulk-sms.php';
require_once SPESO_SMS_DIR . 'includes/class-speso-otp.php';
require_once SPESO_SMS_DIR . 'includes/class-speso-credits.php';
require_once SPESO_SMS_DIR . 'admin/class-speso-admin.php';

register_activation_hook( __FILE__, 'speso_sms_activate' );

function speso_sms_activate() {
    Speso_SMS_Log::create_table();
    Speso_OTP::create_table();
    speso_sms_set_defaults();
}

function speso_sms_set_defaults() {
    $defaults = array(
        'speso_sms_api_key'        => '',
        'speso_sms_sender_id'      => 'Speso',
        'speso_sms_api_base'       => 'https://business.speso.co/api/v1',
        'speso_sms_low_credit_threshold' => 50,
        'speso_sms_enable_registration'  => 'yes',
        'speso_sms_enable_otp'           => 'no',

        // Order status triggers
        'speso_sms_trigger_processing' => 'yes',
        'speso_sms_trigger_completed'  => 'yes',
        'speso_sms_trigger_refunded'   => 'yes',
        'speso_sms_trigger_pending'    => 'no',
        'speso_sms_trigger_on-hold'    => 'no',
        'speso_sms_trigger_cancelled'  => 'yes',

        // Templates
        'speso_sms_tpl_processing'   => 'Hi {customer_name}, your order #{order_id} is now being processed. Total: {order_total}. Thank you!',
        'speso_sms_tpl_completed'    => 'Hi {customer_name}, your order #{order_id} has been completed. Thank you for shopping with us!',
        'speso_sms_tpl_refunded'     => 'Hi {customer_name}, your order #{order_id} has been refunded. The amount will reflect shortly.',
        'speso_sms_tpl_pending'      => 'Hi {customer_name}, your order #{order_id} is pending payment. Please complete payment to proceed.',
        'speso_sms_tpl_on-hold'      => 'Hi {customer_name}, your order #{order_id} is on hold. We will update you shortly.',
        'speso_sms_tpl_cancelled'    => 'Hi {customer_name}, your order #{order_id} has been cancelled. Contact us if this was a mistake.',
        'speso_sms_tpl_registration' => 'Welcome to {site_name}, {customer_name}! Your account has been created successfully.',
    );

    foreach ( $defaults as $key => $value ) {
        if ( get_option( $key ) === false ) {
            add_option( $key, $value );
        }
    }
}

function speso_sms_site_name() {
    return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
}

function speso_sms_init() {
    if ( ! class_exists( 'WooCommerce' ) ) return;

    new Speso_Admin();
    new Speso_Notifications();
    new Speso_OTP();
    add_action( Speso_Bulk_SMS::SCHEDULED_HOOK, array( 'Speso_Bulk_SMS', 'send_scheduled' ) );
}
add_action( 'plugins_loaded', 'speso_sms_init' );

// Declare WooCommerce HPOS compatibility
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
});
