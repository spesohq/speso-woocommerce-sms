<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_Notifications {

    private $api;

    public function __construct() {
        $this->api = new Speso_API();
        $this->register_hooks();
    }

    private function register_hooks() {
        // Order status transitions
        $statuses = [
            'processing' => 'woocommerce_order_status_processing',
            'completed'  => 'woocommerce_order_status_completed',
            'refunded'   => 'woocommerce_order_status_refunded',
            'pending'    => 'woocommerce_order_status_pending',
            'on-hold'    => 'woocommerce_order_status_on-hold',
            'cancelled'  => 'woocommerce_order_status_cancelled',
        ];

        foreach ( $statuses as $status => $hook ) {
            add_action( $hook, [ $this, 'handle_order_status_change' ], 10, 1 );
        }

        // Customer registration
        add_action( 'woocommerce_created_customer', [ $this, 'handle_registration' ], 10, 3 );
        add_action( 'user_register', [ $this, 'handle_wp_registration' ], 10, 1 );
    }

    public function handle_order_status_change( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $status = $order->get_status();
        $option_key = 'speso_sms_enable_' . str_replace( '-', '_', $status );

        if ( ! get_option( $option_key, 1 ) ) return;

        $phone = $order->get_billing_phone();
        if ( empty( $phone ) ) return;

        $message = $this->build_message( $status, $order );
        if ( empty( $message ) ) return;

        $result = $this->api->send_sms( $phone, $message, $order->get_billing_first_name() );

        $sms_status = is_wp_error( $result ) ? 'failed' : 'sent';
        $cost = 0;
        if ( ! is_wp_error( $result ) && isset( $result['data']['messages'][0]['price'] ) ) {
            $cost = $result['data']['messages'][0]['price'];
        }

        Speso_DB::log_sms( $phone, $message, $sms_status, $cost, 'order_' . $status, $order_id );
    }

    public function handle_registration( $customer_id, $new_customer_data, $password_generated ) {
        if ( ! get_option( 'speso_sms_enable_registration', 1 ) ) return;

        $phone = isset( $new_customer_data['user_login'] ) ? '' : '';
        // Try to get phone from user meta
        $phone = get_user_meta( $customer_id, 'billing_phone', true );
        if ( empty( $phone ) ) return;

        $user  = get_userdata( $customer_id );
        $message = $this->build_registration_message( $user );

        $result = $this->api->send_sms( $phone, $message, $user->display_name );
        $sms_status = is_wp_error( $result ) ? 'failed' : 'sent';
        Speso_DB::log_sms( $phone, $message, $sms_status, 0, 'registration' );
    }

    public function handle_wp_registration( $user_id ) {
        if ( ! get_option( 'speso_sms_enable_registration', 1 ) ) return;

        $phone = get_user_meta( $user_id, 'billing_phone', true );
        if ( empty( $phone ) ) return;

        $user    = get_userdata( $user_id );
        $message = $this->build_registration_message( $user );

        $result = $this->api->send_sms( $phone, $message, $user->display_name );
        $sms_status = is_wp_error( $result ) ? 'failed' : 'sent';
        Speso_DB::log_sms( $phone, $message, $sms_status, 0, 'registration' );
    }

    private function build_message( $status, $order ) {
        $template_key = 'speso_sms_template_' . str_replace( '-', '_', $status );
        $template     = get_option( $template_key, $this->default_template( $status ) );

        if ( empty( $template ) ) return '';

        return $this->replace_placeholders( $template, $order );
    }

    private function build_registration_message( $user ) {
        $template = get_option( 'speso_sms_template_registration', $this->default_template( 'registration' ) );
        return str_replace(
            [ '{name}', '{site_name}', '{site_url}' ],
            [ $user->display_name, get_bloginfo( 'name' ), get_site_url() ],
            $template
        );
    }

    public function replace_placeholders( $template, $order ) {
        $items = [];
        foreach ( $order->get_items() as $item ) {
            $items[] = $item->get_name() . ' x' . $item->get_quantity();
        }

        return str_replace(
            [
                '{order_id}',
                '{order_number}',
                '{customer_name}',
                '{first_name}',
                '{last_name}',
                '{total}',
                '{currency}',
                '{items}',
                '{site_name}',
                '{order_status}',
                '{order_date}',
            ],
            [
                $order->get_id(),
                $order->get_order_number(),
                $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                $order->get_billing_first_name(),
                $order->get_billing_last_name(),
                $order->get_formatted_order_total(),
                get_woocommerce_currency(),
                implode( ', ', $items ),
                get_bloginfo( 'name' ),
                wc_get_order_status_name( $order->get_status() ),
                wc_format_datetime( $order->get_date_created() ),
            ],
            $template
        );
    }

    public function default_template( $status ) {
        $templates = [
            'processing'   => 'Hi {first_name}, your order #{order_number} is being processed. Total: {total}. Thank you for shopping with {site_name}!',
            'completed'    => 'Hi {first_name}, your order #{order_number} has been completed. We hope you enjoy your purchase! - {site_name}',
            'refunded'     => 'Hi {first_name}, your order #{order_number} has been refunded. The amount {total} will be returned to you. - {site_name}',
            'pending'      => 'Hi {first_name}, your order #{order_number} is pending payment. Total: {total}. Please complete your payment. - {site_name}',
            'on-hold'      => 'Hi {first_name}, your order #{order_number} is on hold. We will notify you once it\'s confirmed. - {site_name}',
            'cancelled'    => 'Hi {first_name}, your order #{order_number} has been cancelled. Contact us if this was a mistake. - {site_name}',
            'registration' => 'Welcome to {site_name}, {name}! Your account has been created. Visit us at {site_url}',
        ];

        return $templates[ $status ] ?? '';
    }
}
