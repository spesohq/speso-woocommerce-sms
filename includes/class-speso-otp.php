<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Lets customers log in with a code sent to their phone.
 */
class Speso_OTP {

    const TABLE_NAME       = 'speso_otp_codes';
    const OTP_EXPIRY       = 600;
    const MAX_ATTEMPTS     = 3;
    const RESEND_WAIT      = 60;
    const MAX_CODES_HOURLY = 5;

    public function __construct() {
        if ( get_option( 'speso_sms_enable_otp' ) !== 'yes' ) return;

        add_action( 'wp_ajax_nopriv_speso_send_otp',         array( $this, 'ajax_send_otp' ) );
        add_action( 'wp_ajax_nopriv_speso_verify_otp',       array( $this, 'ajax_verify_and_login' ) );
        add_action( 'wp_enqueue_scripts',                    array( $this, 'enqueue_scripts' ) );
        add_action( 'woocommerce_before_customer_login_form', array( $this, 'render_otp_login_form' ) );
    }

    public static function create_table() {
        global $wpdb;
        $table   = $wpdb->prefix . self::TABLE_NAME;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id         BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            phone      VARCHAR(20) NOT NULL,
            otp_code   VARCHAR(8) NOT NULL,
            attempts   TINYINT DEFAULT 0,
            expires_at DATETIME NOT NULL,
            used       TINYINT(1) DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY phone (phone),
            KEY expires_at (expires_at)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    public function ajax_send_otp() {
        check_ajax_referer( 'speso_otp_nonce', 'nonce' );

        $phone = $this->posted_phone();
        if ( $phone === '' ) {
            wp_send_json_error( array( 'message' => __( 'Phone number is required.', 'speso-sms' ) ) );
        }

        // The reply is the same for every number, so it never shows who has an account.
        $reply = array( 'message' => __( 'If this number has an account, we sent it a code. Check your phone.', 'speso-sms' ) );

        if ( ! $this->find_customer( $phone ) ) {
            wp_send_json_success( $reply );
        }

        $code = $this->generate_code( $phone );
        if ( $code === null ) {
            wp_send_json_success( $reply );
        }

        $result = ( new Speso_API() )->send_sms( $phone, sprintf(
            /* translators: 1: site name, 2: login code */
            __( 'Your %1$s login code is %2$s. Valid for 10 minutes. Do not share this code.', 'speso-sms' ),
            speso_sms_site_name(),
            $code
        ) );

        Speso_SMS_Log::insert( $phone, 'Login code', is_wp_error( $result ) ? 'failed' : 'sent', 'otp', '', Speso_API::price( $result ) );
        wp_send_json_success( $reply );
    }

    public function ajax_verify_and_login() {
        check_ajax_referer( 'speso_otp_nonce', 'nonce' );

        $phone = $this->posted_phone();
        $code  = isset( $_POST['otp'] ) ? sanitize_text_field( wp_unslash( $_POST['otp'] ) ) : '';
        $user  = $phone !== '' && $code !== '' && $this->use_code( $phone, $code ) ? $this->find_customer( $phone ) : null;

        if ( ! $user ) {
            wp_send_json_error( array( 'message' => __( 'That code is wrong or has expired. Please try again or request a new one.', 'speso-sms' ) ) );
        }

        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true );
        do_action( 'wp_login', $user->user_login, $user );

        wp_send_json_success( array( 'redirect' => wc_get_page_permalink( 'myaccount' ) ) );
    }

    public function render_otp_login_form() {
        ?>
        <div class="speso-otp-login-wrap">
            <h3><?php esc_html_e( 'Log in with your mobile number', 'speso-sms' ); ?></h3>
            <p><?php esc_html_e( 'Enter the mobile number on your account and we will send you a login code.', 'speso-sms' ); ?></p>
            <div id="speso-otp-message" aria-live="polite"></div>
            <p>
                <label for="speso_otp_phone"><?php esc_html_e( 'Mobile number', 'speso-sms' ); ?></label>
                <input type="tel" id="speso_otp_phone" class="input-text" placeholder="0241234567" autocomplete="tel" />
                <button type="button" id="speso_send_otp_btn" class="button"><?php esc_html_e( 'Send code', 'speso-sms' ); ?></button>
            </p>
            <p id="speso-otp-code-row" style="display:none;">
                <label for="speso_otp_code"><?php esc_html_e( 'Login code', 'speso-sms' ); ?></label>
                <input type="text" id="speso_otp_code" class="input-text" placeholder="123456" maxlength="6" inputmode="numeric" autocomplete="one-time-code" />
                <button type="button" id="speso_verify_otp_btn" class="button"><?php esc_html_e( 'Log in', 'speso-sms' ); ?></button>
            </p>
            <hr />
            <p><strong><?php esc_html_e( 'Or log in with your email below:', 'speso-sms' ); ?></strong></p>
        </div>
        <?php
    }

    public function enqueue_scripts() {
        if ( ! is_account_page() ) return;

        wp_enqueue_script( 'speso-otp', SPESO_SMS_URL . 'assets/js/speso-otp.js', array( 'jquery' ), SPESO_SMS_VERSION, true );

        wp_localize_script( 'speso-otp', 'spesoOTP', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'speso_otp_nonce' ),
            'i18n'    => array(
                'sending'    => __( 'Sending...', 'speso-sms' ),
                'verifying'  => __( 'Checking...', 'speso-sms' ),
                'sendOtp'    => __( 'Send code', 'speso-sms' ),
                'login'      => __( 'Log in', 'speso-sms' ),
                'needPhone'  => __( 'Please enter your mobile number.', 'speso-sms' ),
                'needCode'   => __( 'Please enter the login code.', 'speso-sms' ),
                'success'    => __( 'You are logged in. Opening your account...', 'speso-sms' ),
                'failed'     => __( 'Something went wrong. Please try again.', 'speso-sms' ),
            ),
        ) );
    }

    private function posted_phone() {
        $phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';

        return $phone === '' ? '' : ( new Speso_API() )->format_phone( $phone );
    }

    /**
     * Find the one customer with this phone number.
     *
     * Staff must use their password, and a number shared by several accounts is
     * refused, because anyone can type any phone number into their own account.
     *
     * @param string $phone Formatted phone number.
     * @return WP_User|null
     */
    private function find_customer( $phone ) {
        $digits  = ltrim( $phone, '+' );
        $formats = array( $phone, $digits, '00' . $digits );

        if ( strpos( $digits, '233' ) === 0 ) {
            $formats[] = '0' . substr( $digits, 3 );
            $formats[] = substr( $digits, 3 );
        }

        $users = get_users( array(
            'number'     => 2,
            'meta_query' => array( array( 'key' => 'billing_phone', 'value' => $formats, 'compare' => 'IN' ) ),
        ) );

        if ( count( $users ) !== 1 ) return null;

        $user     = $users[0];
        $is_staff = is_super_admin( $user->ID ) || user_can( $user, 'edit_posts' ) || user_can( $user, 'manage_woocommerce' ) || user_can( $user, 'list_users' );

        return $is_staff ? null : $user;
    }

    /**
     * Create a login code, or return null if this number has had too many.
     */
    private function generate_code( $phone ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;
        $lock  = 'speso_otp_' . md5( DB_NAME . $wpdb->prefix . $phone );

        if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) ) ) return null;

        try {
            $recent = $wpdb->get_row( $wpdb->prepare(
                "SELECT COUNT(*) AS total, MAX(expires_at) AS newest FROM {$table} WHERE phone = %s AND expires_at > %s",
                $phone,
                gmdate( 'Y-m-d H:i:s', time() + self::OTP_EXPIRY - HOUR_IN_SECONDS )
            ) );

            $sent_at = $recent->newest ? strtotime( $recent->newest . ' UTC' ) - self::OTP_EXPIRY : 0;
            if ( $recent->total >= self::MAX_CODES_HOURLY || time() - $sent_at < self::RESEND_WAIT ) return null;

            $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE expires_at < %s", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
            $wpdb->update( $table, array( 'used' => 1 ), array( 'phone' => $phone ) );

            $code     = (string) random_int( 100000, 999999 );
            $inserted = $wpdb->insert( $table, array(
                'phone'      => $phone,
                'otp_code'   => $code,
                'expires_at' => gmdate( 'Y-m-d H:i:s', time() + self::OTP_EXPIRY ),
                'created_at' => gmdate( 'Y-m-d H:i:s' ),
            ) );

            return $inserted ? $code : null;
        } finally {
            $wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
        }
    }

    /**
     * Check a login code. Each try is counted before the code is compared, so
     * many guesses at the same moment cannot get past the limit.
     */
    private function use_code( $phone, $code ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT id, otp_code FROM {$table} WHERE phone = %s AND used = 0 AND expires_at > %s ORDER BY id DESC LIMIT 1",
            $phone,
            gmdate( 'Y-m-d H:i:s' )
        ) );

        if ( ! $row ) return false;

        $counted = $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET attempts = attempts + 1 WHERE id = %d AND used = 0 AND attempts < %d", $row->id, self::MAX_ATTEMPTS ) );

        if ( ! $counted || ! hash_equals( $row->otp_code, $code ) ) return false;

        return (bool) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET used = 1 WHERE id = %d AND used = 0", $row->id ) );
    }
}
