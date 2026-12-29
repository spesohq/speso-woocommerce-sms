<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Talks to the Speso API: https://docs.speso.co
 */
class Speso_API {

    const DEFAULT_BASE = 'https://business.speso.co/api/v1';

    private $api_key;
    private $base_url;
    private $sender_id;

    public function __construct() {
        $this->api_key   = get_option( 'speso_sms_api_key', '' );
        $this->base_url  = rtrim( get_option( 'speso_sms_api_base', '' ) ?: self::DEFAULT_BASE, '/' );
        $this->sender_id = get_option( 'speso_sms_sender_id', 'Speso' );
    }

    /**
     * Send an SMS to one phone number.
     *
     * @param string $phone
     * @param string $message
     * @param string $name Saved with the number in the shop's Speso contacts.
     * @return array|WP_Error
     */
    public function send_sms( $phone, $message, $name = '' ) {
        $payload = array(
            'sender_id' => $this->sender_id,
            'phone'     => $this->format_phone( $phone ),
            'message'   => $message,
        );

        if ( $name !== '' ) {
            $payload['name'] = sanitize_text_field( $name );
        }

        return $this->request( 'POST', '/messages/send', $payload );
    }

    /**
     * Send the same SMS to up to 500 phone numbers.
     *
     * @param string[] $phones Formatted phone numbers.
     * @param string   $message
     * @return array|WP_Error
     */
    public function send_bulk_sms( $phones, $message ) {
        return $this->request( 'POST', '/messages/send', array(
            'sender_id'  => $this->sender_id,
            'recipients' => array_values( $phones ),
            'message'    => $message,
        ), 30 );
    }

    /**
     * Get the SMS balance in GHS.
     *
     * @param bool $force_refresh Skip the 5 minute cache.
     * @return float|WP_Error
     */
    public function get_balance( $force_refresh = false ) {
        $cache_key = 'speso_wallet_balance_' . md5( $this->api_key );
        $cached    = $force_refresh ? false : get_transient( $cache_key );

        if ( $cached !== false ) {
            return (float) $cached;
        }

        $result = $this->request( 'GET', '/wallet' );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $balance = (float) ( $result['data']['sms_wallet']['balance'] ?? 0 );
        set_transient( $cache_key, $balance, 5 * MINUTE_IN_SECONDS );

        return $balance;
    }

    /**
     * Get the price of the first message in a send response, in GHS.
     *
     * @param array|WP_Error $result
     * @return float
     */
    public static function price( $result ) {
        return is_wp_error( $result ) ? 0.0 : (float) ( $result['data']['messages'][0]['price'] ?? 0 );
    }

    /**
     * Turn a phone number into international format, such as +233241234567.
     *
     * @param string $phone
     * @return string
     */
    public function format_phone( $phone ) {
        $phone = preg_replace( '/[^0-9+]/', '', trim( $phone ) );

        if ( strpos( $phone, '+' ) === 0 ) {
            return $phone;
        }

        if ( strlen( $phone ) === 10 && $phone[0] === '0' ) {
            return '+233' . substr( $phone, 1 );
        }

        if ( strlen( $phone ) === 9 ) {
            return '+233' . $phone;
        }

        return '+' . $phone;
    }

    private function request( $method, $path, $payload = null, $timeout = 20 ) {
        if ( empty( $this->api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Speso API key is not configured.', 'speso-sms' ) );
        }

        if ( ! $this->has_trusted_base_url() ) {
            return new WP_Error( 'bad_api_base', __( 'The API Base URL is not a Speso address, so nothing was sent.', 'speso-sms' ) );
        }

        $response = wp_remote_request( $this->base_url . $path, array(
            'method'      => $method,
            'headers'     => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ),
            'body'        => $payload === null ? null : wp_json_encode( $payload ),
            'timeout'     => $timeout,
            'redirection' => 0,
        ) );

        return $this->parse_response( $response );
    }

    /**
     * The API key goes with every request, so it may only be sent to Speso over HTTPS.
     */
    private function has_trusted_base_url() {
        $host = strtolower( (string) wp_parse_url( $this->base_url, PHP_URL_HOST ) );

        return wp_parse_url( $this->base_url, PHP_URL_SCHEME ) === 'https'
            && ( $host === 'speso.co' || substr( $host, -9 ) === '.speso.co' );
    }

    private function parse_response( $response ) {
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $http_code = (int) wp_remote_retrieve_response_code( $response );
        $body      = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $http_code >= 200 && $http_code < 300 && is_array( $body ) ) {
            return $body;
        }

        $error = $body['message'] ?? $body['error'] ?? null;

        if ( ! is_string( $error ) ) {
            /* translators: %d: HTTP status code */
            $error = sprintf( __( 'Speso API error (HTTP %d).', 'speso-sms' ), $http_code );
        }

        return new WP_Error( 'speso_api_' . $http_code, $error );
    }
}
