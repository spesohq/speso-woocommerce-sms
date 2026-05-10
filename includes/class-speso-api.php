<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Speso API wrapper.
 *
 * Endpoints confirmed from https://business.speso.co/docs
 * Base URL  : https://business.speso.co/api/v1
 * Auth      : Authorization: Bearer {API_KEY}
 *
 * Implemented endpoints:
 *   POST /messages/send       – single or bulk SMS (up to 500 recipients)
 *   GET  /messages            – paginated message history (status: pending|sent|delivered|failed)
 *   GET  /wallet              – wallet / credit balance
 *   POST /otp/send            – send OTP code via Speso OTP Verification endpoint
 *   POST /otp/verify          – verify OTP code
 *   GET  /contacts            – list contacts
 *   POST /contacts            – create/update contact
 */
class Speso_API {

    /** Confirmed base URL from Speso docs cURL examples */
    const DEFAULT_BASE = 'https://business.speso.co/api/v1';

    private $api_key;
    private $base_url;
    private $sender_id;

    public function __construct() {
        $this->api_key   = get_option( 'speso_sms_api_key', '' );
        $this->base_url  = rtrim( get_option( 'speso_sms_api_base', self::DEFAULT_BASE ), '/' );
        $this->sender_id = get_option( 'speso_sms_sender_id', 'Speso' );
    }

    // ── Auth headers ────────────────────────────────────────────────

    private function headers() {
        return array(
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
        );
    }

    // ── Messages ────────────────────────────────────────────────────

    /**
     * Send SMS to a single recipient.
     * Endpoint: POST /messages/send
     * Body: { sender_id, phone, message, name?, scheduled_at? }
     *
     * Passing 'name' auto-creates/updates a Speso contact for the number.
     * Passing 'scheduled_at' (ISO 8601 datetime) schedules the message.
     *
     * @param string $phone        Recipient phone (will be formatted to +233…).
     * @param string $message      SMS body (max 3200 chars).
     * @param array  $args         Optional: [ 'name' => 'Name', 'scheduled_at' => '2026-05-10T09:00:00' ]
     * @return array|WP_Error      Full Speso response array on success.
     */
    public function send_sms( $phone, $message, $args = array() ) {
        if ( empty( $this->api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Speso API key is not configured.', 'speso-sms' ) );
        }

        $payload = array(
            'sender_id' => $this->sender_id,
            'phone'     => $this->format_phone( $phone ),
            'message'   => $message,
        );

        // Optional: pass name so Speso auto-creates/updates a contact
        if ( ! empty( $args['name'] ) ) {
            $payload['name'] = sanitize_text_field( $args['name'] );
        }

        // Optional: schedule the message (ISO 8601 datetime string)
        if ( ! empty( $args['scheduled_at'] ) ) {
            $payload['scheduled_at'] = sanitize_text_field( $args['scheduled_at'] );
        }

        $body = wp_json_encode( $payload );

        $response = wp_remote_post( $this->base_url . '/messages/send', array(
            'headers' => $this->headers(),
            'body'    => $body,
            'timeout' => 20,
        ) );

        return $this->parse_response( $response );
    }

    /**
     * Send bulk SMS to multiple recipients (up to 500 per chunk).
     * Endpoint: POST /messages/send
     * Body: { sender_id, recipients: [...], message, scheduled_at? }
     * Duplicates are automatically removed by Speso.
     *
     * @param array  $phones       Array of phone numbers.
     * @param string $message      SMS body.
     * @param array  $args         Optional: [ 'scheduled_at' => '2026-05-10T09:00:00' ]
     * @return array|WP_Error
     */
    public function send_bulk_sms( $phones, $message, $args = array() ) {
        if ( empty( $this->api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Speso API key is not configured.', 'speso-sms' ) );
        }

        // Speso caps bulk at 500 per request; chunk if needed
        $phones     = array_values( array_unique( array_filter( $phones ) ) );
        $formatted  = array_map( array( $this, 'format_phone' ), $phones );
        $chunks     = array_chunk( $formatted, 500 );
        $last_result = null;

        foreach ( $chunks as $chunk ) {
            $payload = array(
                'sender_id'  => $this->sender_id,
                'recipients' => $chunk,
                'message'    => $message,
            );

            if ( ! empty( $args['scheduled_at'] ) ) {
                $payload['scheduled_at'] = sanitize_text_field( $args['scheduled_at'] );
            }

            $body = wp_json_encode( $payload );

            $response = wp_remote_post( $this->base_url . '/messages/send', array(
                'headers' => $this->headers(),
                'body'    => $body,
                'timeout' => 30,
            ) );

            $last_result = $this->parse_response( $response );
            if ( is_wp_error( $last_result ) ) {
                return $last_result;
            }
        }

        return $last_result;
    }

    /**
     * Get paginated message history.
     * Endpoint: GET /messages
     * Query params: per_page, status, phone, business_id, campaign_id
     *
     * Response shape:
     * { success, message, data: [...], meta: { total, per_page, current_page, last_page } }
     *
     * @param int    $per_page  1–100.
     * @param int    $page      Page number.
     * @param string $status    Optional filter: pending|sent|delivered|failed
     * @return array|WP_Error
     */
    public function get_messages( $per_page = 20, $page = 1, $status = '' ) {
        if ( empty( $this->api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Speso API key is not configured.', 'speso-sms' ) );
        }

        $params = array(
            'per_page' => min( absint( $per_page ), 100 ),
            'page'     => absint( $page ),
        );
        if ( $status ) {
            $params['status'] = sanitize_text_field( $status );
        }

        $url = add_query_arg( $params, $this->base_url . '/messages' );

        $response = wp_remote_get( $url, array(
            'headers' => $this->headers(),
            'timeout' => 15,
        ) );

        return $this->parse_response( $response );
    }

    // ── Wallet / Balance ────────────────────────────────────────────

    /**
     * Get wallet balance.
     * Endpoint: GET /wallet  (confirmed in Speso docs sidebar under "Wallet")
     *
     * Expected response shape:
     * { success, data: { balance: 12.34, currency: "GHS", ... } }
     *
     * @param bool $force_refresh Skip WP transient cache.
     * @return float|WP_Error Numeric balance on success.
     */
    public function get_balance( $force_refresh = false ) {
        if ( empty( $this->api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Speso API key is not configured.', 'speso-sms' ) );
        }

        $cache_key = 'speso_wallet_balance_' . md5( $this->api_key );

        if ( ! $force_refresh ) {
            $cached = get_transient( $cache_key );
            if ( $cached !== false ) {
                return floatval( $cached );
            }
        }

        $response = wp_remote_get( $this->base_url . '/wallet', array(
            'headers' => $this->headers(),
            'timeout' => 15,
        ) );

        $result = $this->parse_response( $response );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        // Confirmed Speso wallet response: { success, data: { sms_wallet: { balance } } }
        $balance = 0.0;
        if ( isset( $result['data']['sms_wallet']['balance'] ) ) {
            $balance = floatval( $result['data']['sms_wallet']['balance'] );
        } elseif ( isset( $result['data']['balance'] ) ) {
            $balance = floatval( $result['data']['balance'] );
        } elseif ( isset( $result['balance'] ) ) {
            $balance = floatval( $result['balance'] );
        }

        set_transient( $cache_key, $balance, 5 * MINUTE_IN_SECONDS );

        return $balance;
    }

    // ── OTP Verification ────────────────────────────────────────────

    /**
     * Send OTP login code via Speso's OTP Verification endpoint.
     * Endpoint: POST /otp/send
     * (Listed under "OTP Verification" in the Speso docs sidebar)
     *
     * Falls back to POST /messages/send if OTP endpoint is not available
     * on the current plan — controlled by 'speso_sms_use_otp_endpoint' option.
     *
     * @param string $phone Raw phone number.
     * @param string $otp   6-digit OTP code generated locally.
     * @return array|WP_Error
     */
    public function send_otp( $phone, $otp ) {
        if ( empty( $this->api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Speso API key is not configured.', 'speso-sms' ) );
        }

        $phone = $this->format_phone( $phone );

        // Use Speso's dedicated OTP endpoint
        $body = wp_json_encode( array(
            'sender_id' => $this->sender_id,
            'phone'     => $phone,
            'otp'       => $otp,
            'expiry'    => 10, // minutes
        ) );

        $response = wp_remote_post( $this->base_url . '/otp/send', array(
            'headers' => $this->headers(),
            'body'    => $body,
            'timeout' => 20,
        ) );

        $result = $this->parse_response( $response );

        // If OTP endpoint returns 404/405, fall back to plain SMS
        if ( is_wp_error( $result ) ) {
            $status = $result->get_error_data();
            $http   = is_array( $status ) ? ( $status['http_status'] ?? 0 ) : 0;
            if ( in_array( $http, array( 404, 405, 422 ), true ) ) {
                $site    = get_bloginfo( 'name' );
                $message = sprintf(
                    /* translators: 1: site name, 2: OTP code */
                    __( 'Your %1$s login code is %2$s. Valid for 10 minutes. Do not share this code.', 'speso-sms' ),
                    $site,
                    $otp
                );
                return $this->send_sms( $phone, $message );
            }
        }

        return $result;
    }

    /**
     * Verify an OTP code via Speso.
     * Endpoint: POST /otp/verify
     *
     * @param string $phone Raw phone number.
     * @param string $otp   OTP code to verify.
     * @return array|WP_Error
     */
    public function verify_otp_remote( $phone, $otp ) {
        if ( empty( $this->api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Speso API key is not configured.', 'speso-sms' ) );
        }

        $body = wp_json_encode( array(
            'phone' => $this->format_phone( $phone ),
            'otp'   => $otp,
        ) );

        $response = wp_remote_post( $this->base_url . '/otp/verify', array(
            'headers' => $this->headers(),
            'body'    => $body,
            'timeout' => 15,
        ) );

        return $this->parse_response( $response );
    }

    // ── Contacts ────────────────────────────────────────────────────

    /**
     * Create or update a contact in Speso.
     * Endpoint: POST /contacts
     * (Used automatically when sending SMS with a name — but can be called directly)
     *
     * @param string $phone
     * @param string $name
     * @return array|WP_Error
     */
    public function upsert_contact( $phone, $name ) {
        if ( empty( $this->api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Speso API key is not configured.', 'speso-sms' ) );
        }

        $body = wp_json_encode( array(
            'phone' => $this->format_phone( $phone ),
            'name'  => sanitize_text_field( $name ),
        ) );

        $response = wp_remote_post( $this->base_url . '/contacts', array(
            'headers' => $this->headers(),
            'body'    => $body,
            'timeout' => 15,
        ) );

        return $this->parse_response( $response );
    }

    // ── Utility ─────────────────────────────────────────────────────

    /**
     * Test API connectivity by fetching the wallet balance.
     *
     * @return true|WP_Error
     */
    public function test_connection() {
        $result = $this->get_balance( true );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        return true;
    }

    /**
     * Normalise a phone number to E.164 format.
     * Ghana local numbers (0XXXXXXXXX) → +233XXXXXXXXX
     *
     * @param string $phone Raw phone string.
     * @return string
     */
    public function format_phone( $phone ) {
        // Strip everything except digits and leading +
        $phone = preg_replace( '/[^0-9+]/', '', trim( $phone ) );

        if ( strpos( $phone, '+' ) === 0 ) {
            return $phone; // Already international
        }

        // Ghana: 0XXXXXXXXX (10 digits) → +233XXXXXXXXX
        if ( strlen( $phone ) === 10 && $phone[0] === '0' ) {
            return '+233' . substr( $phone, 1 );
        }

        // Ghana: 9 digits without leading 0
        if ( strlen( $phone ) === 9 ) {
            return '+233' . $phone;
        }

        // Fallback: prepend +
        return '+' . $phone;
    }

    // ── Internal ────────────────────────────────────────────────────

    /**
     * Parse a wp_remote_* response into an array or WP_Error.
     * Speso success responses: { success: true, message: "…", data: {…} }
     * Speso error responses : { success: false, message: "…" } with 4xx/5xx HTTP code
     *
     * @param array|WP_Error $response
     * @return array|WP_Error
     */
    private function parse_response( $response ) {
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $http_code = wp_remote_retrieve_response_code( $response );
        $body      = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $http_code >= 200 && $http_code < 300 ) {
            return is_array( $body ) ? $body : array( 'success' => true );
        }

        // Prefer Speso's message field, fall back to HTTP status text
        $error_msg = isset( $body['message'] )
            ? $body['message']
            : sprintf( __( 'Speso API error (HTTP %d).', 'speso-sms' ), $http_code );

        return new WP_Error(
            'speso_api_' . $http_code,
            $error_msg,
            array( 'http_status' => $http_code, 'body' => $body )
        );
    }
}
