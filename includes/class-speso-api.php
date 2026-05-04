<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_API {

    private $api_key;
    private $sender_id;
    private $base_url;

    public function __construct() {
        $this->api_key   = get_option( 'speso_sms_api_key', '' );
        $this->sender_id = get_option( 'speso_sms_sender_id', '' );
        $this->base_url  = SPESO_SMS_API_BASE;
    }

    private function headers() {
        return [
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
        ];
    }

    /**
     * Send a single SMS
     */
    public function send_sms( $phone, $message, $name = '' ) {
        if ( empty( $this->api_key ) || empty( $this->sender_id ) ) {
            return new WP_Error( 'config', 'Speso API key or Sender ID not configured.' );
        }

        $body = [
            'sender_id' => $this->sender_id,
            'phone'     => $phone,
            'message'   => $message,
        ];
        if ( ! empty( $name ) ) {
            $body['name'] = $name;
        }

        $response = wp_remote_post( $this->base_url . '/messages/send', [
            'headers' => $this->headers(),
            'body'    => wp_json_encode( $body ),
            'timeout' => 20,
        ]);

        return $this->handle_response( $response );
    }

    /**
     * Send bulk SMS to multiple recipients
     */
    public function send_bulk_sms( $recipients, $message ) {
        if ( empty( $this->api_key ) || empty( $this->sender_id ) ) {
            return new WP_Error( 'config', 'Speso API key or Sender ID not configured.' );
        }

        // Speso max 500 per request
        $chunks = array_chunk( $recipients, 500 );
        $results = [];

        foreach ( $chunks as $chunk ) {
            $body = [
                'sender_id'  => $this->sender_id,
                'recipients' => $chunk,
                'message'    => $message,
            ];

            $response = wp_remote_post( $this->base_url . '/messages/send', [
                'headers' => $this->headers(),
                'body'    => wp_json_encode( $body ),
                'timeout' => 30,
            ]);

            $results[] = $this->handle_response( $response );
        }

        return $results;
    }

    /**
     * Send OTP via Speso OTP endpoint
     */
    public function send_otp( $phone ) {
        $body = [
            'sender_id' => $this->sender_id,
            'phone'     => $phone,
        ];

        $response = wp_remote_post( $this->base_url . '/otp/send', [
            'headers' => $this->headers(),
            'body'    => wp_json_encode( $body ),
            'timeout' => 20,
        ]);

        return $this->handle_response( $response );
    }

    /**
     * Verify OTP
     */
    public function verify_otp( $phone, $code ) {
        $body = [
            'phone' => $phone,
            'code'  => $code,
        ];

        $response = wp_remote_post( $this->base_url . '/otp/verify', [
            'headers' => $this->headers(),
            'body'    => wp_json_encode( $body ),
            'timeout' => 20,
        ]);

        return $this->handle_response( $response );
    }

    /**
     * Get wallet / credit balance
     */
    public function get_balance() {
        $response = wp_remote_get( $this->base_url . '/wallet', [
            'headers' => $this->headers(),
            'timeout' => 15,
        ]);

        return $this->handle_response( $response );
    }

    /**
     * Get message history
     */
    public function get_messages( $params = [] ) {
        $url = add_query_arg( $params, $this->base_url . '/messages' );

        $response = wp_remote_get( $url, [
            'headers' => $this->headers(),
            'timeout' => 15,
        ]);

        return $this->handle_response( $response );
    }

    private function handle_response( $response ) {
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code >= 400 ) {
            $msg = isset( $body['message'] ) ? $body['message'] : 'API error ' . $code;
            return new WP_Error( 'api_error', $msg );
        }

        return $body;
    }
}
