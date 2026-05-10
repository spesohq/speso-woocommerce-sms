<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_OTP {

    const TABLE_NAME = 'speso_otp_codes';
    const OTP_EXPIRY = 600; // 10 minutes

    private $api;

    public function __construct() {
        $this->api = new Speso_API();

        if ( get_option( 'speso_sms_enable_otp' ) !== 'yes' ) return;

        // Login page modifications
        add_action( 'login_form',             array( $this, 'add_phone_login_field' ) );
        add_action( 'woocommerce_login_form', array( $this, 'add_phone_login_field' ) );

        // AJAX handlers
        add_action( 'wp_ajax_nopriv_speso_send_otp',   array( $this, 'ajax_send_otp' ) );
        add_action( 'wp_ajax_nopriv_speso_verify_otp', array( $this, 'ajax_verify_and_login' ) );

        // Enqueue scripts on login / account pages
        add_action( 'login_enqueue_scripts',      array( $this, 'enqueue_scripts' ) );
        add_action( 'wp_enqueue_scripts',         array( $this, 'enqueue_scripts' ) );

        // WooCommerce account shortcode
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

    /**
     * Generate and store a new OTP code for a phone number.
     *
     * @param string $phone
     * @return string The OTP code.
     */
    private function generate_otp( $phone ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        // Invalidate old codes for this phone
        $wpdb->update( $table, array( 'used' => 1 ), array( 'phone' => $phone ), array( '%d' ), array( '%s' ) );

        $otp = (string) random_int( 100000, 999999 );

        $wpdb->insert(
            $table,
            array(
                'phone'      => sanitize_text_field( $phone ),
                'otp_code'   => $otp,
                'expires_at' => gmdate( 'Y-m-d H:i:s', time() + self::OTP_EXPIRY ),
                'used'       => 0,
                'attempts'   => 0,
                'created_at' => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%d', '%d', '%s' )
        );

        return $otp;
    }

    /**
     * Verify OTP code and log in the user.
     *
     * @param string $phone
     * @param string $code
     * @return WP_User|WP_Error
     */
    private function verify_otp( $phone, $code ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE phone = %s AND used = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1",
            sanitize_text_field( $phone )
        ) );

        if ( ! $row ) {
            return new WP_Error( 'otp_expired', __( 'OTP has expired or is invalid. Please request a new one.', 'speso-sms' ) );
        }

        if ( $row->attempts >= 3 ) {
            return new WP_Error( 'otp_attempts', __( 'Too many failed attempts. Please request a new OTP.', 'speso-sms' ) );
        }

        if ( ! hash_equals( $row->otp_code, $code ) ) {
            $wpdb->update( $table, array( 'attempts' => $row->attempts + 1 ), array( 'id' => $row->id ), array( '%d' ), array( '%d' ) );
            return new WP_Error( 'otp_invalid', __( 'Invalid OTP code. Please try again.', 'speso-sms' ) );
        }

        // Mark as used
        $wpdb->update( $table, array( 'used' => 1 ), array( 'id' => $row->id ), array( '%d' ), array( '%d' ) );

        // Find or create WP user by billing phone
        $users = get_users( array(
            'meta_key'   => 'billing_phone',
            'meta_value' => $phone,
            'number'     => 1,
        ) );

        if ( empty( $users ) ) {
            return new WP_Error( 'otp_no_user', __( 'No account found with this phone number. Please register first.', 'speso-sms' ) );
        }

        return $users[0];
    }

    /**
     * AJAX: Send OTP to phone.
     */
    public function ajax_send_otp() {
        check_ajax_referer( 'speso_otp_nonce', 'nonce' );

        $phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
        if ( empty( $phone ) ) {
            wp_send_json_error( array( 'message' => __( 'Phone number is required.', 'speso-sms' ) ) );
        }

        $api   = new Speso_API();
        $phone = $api->format_phone( $phone );
        $otp   = $this->generate_otp( $phone );

        $result = $this->api->send_otp( $phone, $otp );

        if ( is_wp_error( $result ) ) {
            Speso_SMS_Log::insert( $phone, 'OTP request', 'failed', 'otp' );
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        Speso_SMS_Log::insert( $phone, 'OTP sent', 'sent', 'otp' );
        wp_send_json_success( array( 'message' => __( 'OTP sent! Check your phone.', 'speso-sms' ) ) );
    }

    /**
     * AJAX: Verify OTP and log in.
     */
    public function ajax_verify_and_login() {
        check_ajax_referer( 'speso_otp_nonce', 'nonce' );

        $phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
        $code  = isset( $_POST['otp'] )   ? sanitize_text_field( wp_unslash( $_POST['otp'] ) )   : '';

        if ( empty( $phone ) || empty( $code ) ) {
            wp_send_json_error( array( 'message' => __( 'Phone and OTP are required.', 'speso-sms' ) ) );
        }

        $api   = new Speso_API();
        $phone = $api->format_phone( $phone );

        $user = $this->verify_otp( $phone, $code );

        if ( is_wp_error( $user ) ) {
            wp_send_json_error( array( 'message' => $user->get_error_message() ) );
        }

        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true );
        do_action( 'wp_login', $user->user_login, $user );

        $redirect = wc_get_page_permalink( 'myaccount' );
        wp_send_json_success( array( 'redirect' => $redirect ) );
    }

    /**
     * Render the OTP login form before the standard WooCommerce login form.
     */
    public function render_otp_login_form() {
        if ( get_option( 'speso_sms_enable_otp' ) !== 'yes' ) return;
        ?>
        <div class="speso-otp-login-wrap">
            <h3><?php esc_html_e( 'Login with Mobile Number', 'speso-sms' ); ?></h3>
            <p><?php esc_html_e( 'Enter your registered mobile number to receive a one-time login code.', 'speso-sms' ); ?></p>
            <div id="speso-otp-message"></div>
            <p>
                <label for="speso_otp_phone"><?php esc_html_e( 'Mobile Number', 'speso-sms' ); ?></label>
                <input type="tel" id="speso_otp_phone" name="speso_otp_phone" class="input-text" placeholder="+233XXXXXXXXX" />
                <button type="button" id="speso_send_otp_btn" class="button"><?php esc_html_e( 'Send OTP', 'speso-sms' ); ?></button>
            </p>
            <p id="speso-otp-code-row" style="display:none;">
                <label for="speso_otp_code"><?php esc_html_e( 'Enter OTP Code', 'speso-sms' ); ?></label>
                <input type="text" id="speso_otp_code" name="speso_otp_code" class="input-text" placeholder="123456" maxlength="6" />
                <button type="button" id="speso_verify_otp_btn" class="button"><?php esc_html_e( 'Login', 'speso-sms' ); ?></button>
            </p>
            <hr />
            <p><strong><?php esc_html_e( 'Or login with email below:', 'speso-sms' ); ?></strong></p>
        </div>
        <?php
    }

    public function add_phone_login_field() {}

    public function enqueue_scripts() {
        if ( ! is_account_page() && ! $GLOBALS['pagenow'] === 'wp-login.php' ) return;
        if ( get_option( 'speso_sms_enable_otp' ) !== 'yes' ) return;

        wp_enqueue_script(
            'speso-otp',
            SPESO_SMS_URL . 'assets/js/speso-otp.js',
            array( 'jquery' ),
            SPESO_SMS_VERSION,
            true
        );

        wp_localize_script( 'speso-otp', 'spesoOTP', array(
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'speso_otp_nonce' ),
            'i18n'     => array(
                'sending'   => __( 'Sending...', 'speso-sms' ),
                'verifying' => __( 'Verifying...', 'speso-sms' ),
                'sendOtp'   => __( 'Send OTP', 'speso-sms' ),
                'login'     => __( 'Login', 'speso-sms' ),
            ),
        ) );
    }
}
