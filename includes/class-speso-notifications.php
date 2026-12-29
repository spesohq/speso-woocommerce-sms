<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_Notifications {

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

        $message = $this->parse_order_placeholders( $template, $order );

        $customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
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
     * Replace order-specific placeholders in a template.
     *
     * @param string   $template
     * @param WC_Order $order
     * @return string
     */
    public function parse_order_placeholders( $template, $order ) {
        $first = $order->get_billing_first_name();
        $last  = $order->get_billing_last_name();

        $placeholders = array(
            '{customer_name}'   => trim( $first . ' ' . $last ) ?: __( 'Customer', 'speso-sms' ),
            '{first_name}'      => $first,
            '{last_name}'       => $last,
            '{order_id}'        => $order->get_id(),
            '{order_total}'     => $order->get_currency() . ' ' . number_format( (float) $order->get_total(), wc_get_price_decimals() ),
            '{order_status}'    => wc_get_order_status_name( $order->get_status() ),
            '{site_name}'       => speso_sms_site_name(),
            '{billing_phone}'   => $order->get_billing_phone(),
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
            '{customer_name}' => trim( $user->first_name . ' ' . $user->last_name ) ?: $user->display_name,
            '{first_name}'    => $user->first_name,
            '{last_name}'     => $user->last_name,
            '{username}'      => $user->user_login,
            '{site_name}'     => speso_sms_site_name(),
        );

        return str_replace( array_keys( $placeholders ), array_values( $placeholders ), $template );
    }
}
