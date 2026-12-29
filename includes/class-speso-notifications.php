<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_Notifications {

    /** Automatic texts one phone number can get in an hour. */
    const MAX_HOURLY = 6;

    const MAX_NAME_LENGTH = 30;

    public function __construct() {
        // Order status hooks
        $statuses = array( 'processing', 'completed', 'refunded', 'pending', 'on-hold', 'cancelled' );
        foreach ( $statuses as $status ) {
            add_action( 'woocommerce_order_status_' . $status, array( $this, 'handle_order_status' ), 10, 2 );
        }

        // New customer registration
        add_action( 'user_register', array( $this, 'handle_registration' ), 10, 1 );
    }

    /**
     * Handle order status change and send SMS if trigger is enabled.
     */
    public function handle_order_status( $order_id, $order = null ) {
        if ( ! $order instanceof WC_Order ) {
            $order = wc_get_order( $order_id );
        }
        if ( ! $order ) return;

        $status = $order->get_status();
        $trigger_key = 'speso_sms_trigger_' . $status;

        if ( get_option( $trigger_key ) !== 'yes' ) return;

        $phone = $order->get_billing_phone();
        if ( empty( $phone ) ) return;

        $template_key = 'speso_sms_tpl_' . $status;
        $template     = get_option( $template_key, '' );
        if ( empty( $template ) ) return;

        if ( ! $this->may_text( $phone ) ) {
            $order->add_order_note( __( 'Speso SMS not sent: this phone number has had too many texts in the last hour.', 'speso-sms' ) );
            return;
        }

        $message = $this->parse_order_placeholders( $template, $order );

        $customer_name = self::clean_name( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
        $result = ( new Speso_API() )->send_sms( $phone, $message, $customer_name );

        $log_status = is_wp_error( $result ) ? 'failed' : 'sent';
        Speso_SMS_Log::insert(
            $phone,
            $message,
            $log_status,
            'notification',
            (string) $order_id,
            Speso_API::price( $result )
        );

        if ( is_wp_error( $result ) ) {
            $order->add_order_note( sprintf(
                __( 'Speso SMS failed to send for status "%s": %s', 'speso-sms' ),
                $status,
                $result->get_error_message()
            ) );
        } else {
            $order->add_order_note( sprintf(
                __( 'Speso SMS sent to %s for order status: %s', 'speso-sms' ),
                $phone,
                $status
            ) );
        }
    }

    /**
     * Handle new customer registration SMS.
     */
    public function handle_registration( $user_id ) {
        if ( get_option( 'speso_sms_enable_registration' ) !== 'yes' ) return;

        $user = get_userdata( $user_id );
        if ( ! $user ) return;

        // Try billing phone from user meta (set by WooCommerce)
        $phone = get_user_meta( $user_id, 'billing_phone', true );
        if ( empty( $phone ) ) {
            $this->wait_for_checkout_phone( $user_id );
            return;
        }

        $template = get_option( 'speso_sms_tpl_registration', '' );
        if ( empty( $template ) ) return;

        if ( ! $this->may_text( $phone ) ) return;

        $message = $this->parse_user_placeholders( $template, $user );

        $result = ( new Speso_API() )->send_sms( $phone, $message );

        $log_status = is_wp_error( $result ) ? 'failed' : 'sent';
        Speso_SMS_Log::insert( $phone, $message, $log_status, 'registration', (string) $user_id, Speso_API::price( $result ) );
    }

    /**
     * An account made at checkout gets its phone number a moment after it is created.
     */
    private function wait_for_checkout_phone( $user_id ) {
        add_action( 'woocommerce_checkout_update_user_meta', function ( $customer_id ) use ( $user_id ) {
            if ( (int) $customer_id === (int) $user_id && get_user_meta( $user_id, 'billing_phone', true ) ) {
                $this->handle_registration( $user_id );
            }
        } );
    }

    /**
     * Anyone can place an order with someone else's number, so limit how many
     * texts a number gets. Changes made by shop staff are not limited.
     */
    private function may_text( $phone ) {
        if ( current_user_can( 'edit_shop_orders' ) ) return true;

        return self::count_text( ( new Speso_API() )->format_phone( $phone ) ) <= self::MAX_HOURLY;
    }

    /**
     * Count a text to this number and return the total for the current hour.
     * One query does both, so orders placed at the same moment are all counted.
     */
    private static function count_text( $phone ) {
        global $wpdb;

        $prefix  = 'speso_sms_limit_';
        $expires = ( intdiv( time(), HOUR_IN_SECONDS ) + 1 ) * HOUR_IN_SECONDS;

        $changed = $wpdb->query( $wpdb->prepare(
            "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '1', 'no')
             ON DUPLICATE KEY UPDATE option_value = LAST_INSERT_ID(option_value + 1)",
            $prefix . $expires . '_' . md5( $phone )
        ) );

        if ( $changed !== 1 ) return $changed ? (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' ) : 1;

        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name < %s",
            $wpdb->esc_like( $prefix ) . '%',
            $prefix . time()
        ) );

        return 1;
    }

    /**
     * Shoppers type their own name, so keep only what a name needs. Without
     * dots, slashes and digits it cannot carry a link or a phone number.
     */
    private static function clean_name( $name ) {
        $name = preg_replace( "/[^\p{L}\p{M}'’-]+/u", ' ', (string) $name );

        return trim( mb_substr( trim( (string) $name ), 0, self::MAX_NAME_LENGTH ) );
    }

    /**
     * Replace order-specific placeholders in a template.
     *
     * @param string   $template
     * @param WC_Order $order
     * @return string
     */
    public function parse_order_placeholders( $template, $order ) {
        $first = self::clean_name( $order->get_billing_first_name() );
        $last  = self::clean_name( $order->get_billing_last_name() );

        $placeholders = array(
            '{customer_name}'   => self::clean_name( $first . ' ' . $last ) ?: __( 'Customer', 'speso-sms' ),
            '{first_name}'      => $first ?: __( 'Customer', 'speso-sms' ),
            '{last_name}'       => $last,
            '{order_id}'        => $order->get_id(),
            '{order_total}'     => $order->get_currency() . ' ' . number_format( (float) $order->get_total(), wc_get_price_decimals() ),
            '{order_status}'    => wc_get_order_status_name( $order->get_status() ),
            '{site_name}'       => speso_sms_site_name(),
            '{billing_phone}'   => preg_replace( '/[^\d+() -]/', '', $order->get_billing_phone() ),
            '{payment_method}'  => $order->get_payment_method_title(),
        );

        return str_replace( array_keys( $placeholders ), array_values( $placeholders ), $template );
    }

    /**
     * Replace user-specific placeholders in a template.
     *
     * @param string  $template
     * @param WP_User $user
     * @return string
     */
    private function parse_user_placeholders( $template, $user ) {
        $placeholders = array(
            '{customer_name}' => self::clean_name( $user->first_name . ' ' . $user->last_name ) ?: ( self::clean_name( $user->display_name ) ?: __( 'Customer', 'speso-sms' ) ),
            '{first_name}'    => self::clean_name( $user->first_name ) ?: __( 'Customer', 'speso-sms' ),
            '{last_name}'     => self::clean_name( $user->last_name ),
            '{username}'      => mb_substr( preg_replace( '/[^\p{L}\p{N}_-]+/u', ' ', $user->user_login ), 0, self::MAX_NAME_LENGTH ),
            '{site_name}'     => speso_sms_site_name(),
        );

        return str_replace( array_keys( $placeholders ), array_values( $placeholders ), $template );
    }
}
