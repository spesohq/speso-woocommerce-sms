<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_OTP {

    private $api;

    public function __construct() {
        $this->api = new Speso_API();
        $this->register_hooks();
    }

    private function register_hooks() {
        if ( ! get_option( 'speso_sms_otp_enabled', 0 ) ) return;

        // Add mobile login form to WooCommerce login page
        add_action( 'woocommerce_login_form_start', [ $this, 'render_otp_tab' ] );
        add_action( 'wp_footer', [ $this, 'otp_scripts' ] );

        // AJAX handlers
        add_action( 'wp_ajax_nopriv_speso_send_otp',   [ $this, 'ajax_send_otp' ] );
        add_action( 'wp_ajax_nopriv_speso_verify_otp', [ $this, 'ajax_verify_otp' ] );
        add_action( 'wp_ajax_speso_send_otp',          [ $this, 'ajax_send_otp' ] );
        add_action( 'wp_ajax_speso_verify_otp',        [ $this, 'ajax_verify_otp' ] );
    }

    public function render_otp_tab() {
        ?>
        <div class="speso-otp-login" style="margin-bottom:20px; padding:15px; border:1px solid #ddd; border-radius:6px; background:#f9f9f9;">
            <h3 style="margin-top:0; font-size:15px;">📱 Login with Mobile Number</h3>

            <div id="speso-otp-step1">
                <p style="font-size:13px; color:#555;">Enter your phone number to receive a one-time code.</p>
                <input type="tel" id="speso-otp-phone" placeholder="+233XXXXXXXXX"
                       style="width:100%; padding:8px; margin-bottom:8px; border:1px solid #ccc; border-radius:4px;" />
                <button type="button" id="speso-send-otp-btn"
                        style="background:#0073aa; color:#fff; border:none; padding:8px 16px; border-radius:4px; cursor:pointer; width:100%;">
                    Send OTP
                </button>
            </div>

            <div id="speso-otp-step2" style="display:none;">
                <p style="font-size:13px; color:#555;">Enter the 6-digit code sent to <strong id="speso-otp-phone-display"></strong></p>
                <input type="text" id="speso-otp-code" placeholder="123456" maxlength="6"
                       style="width:100%; padding:8px; margin-bottom:8px; border:1px solid #ccc; border-radius:4px; letter-spacing:6px; font-size:18px; text-align:center;" />
                <button type="button" id="speso-verify-otp-btn"
                        style="background:#28a745; color:#fff; border:none; padding:8px 16px; border-radius:4px; cursor:pointer; width:100%;">
                    Verify & Login
                </button>
                <p style="text-align:center; margin-top:8px;">
                    <a href="#" id="speso-resend-otp" style="font-size:12px;">Resend code</a>
                </p>
            </div>

            <div id="speso-otp-message" style="margin-top:8px; font-size:13px;"></div>
            <hr style="margin:20px 0;" />
        </div>
        <?php
    }

    public function otp_scripts() {
        if ( ! is_account_page() ) return;
        ?>
        <script>
        (function($){
            var phone = '';

            function showMsg(msg, color) {
                $('#speso-otp-message').html('<span style="color:'+color+'">'+msg+'</span>');
            }

            $('#speso-send-otp-btn, #speso-resend-otp').on('click', function(e){
                e.preventDefault();
                phone = $('#speso-otp-phone').val().trim();
                if (!phone) { showMsg('Please enter your phone number.', 'red'); return; }

                $(this).prop('disabled', true).text('Sending...');

                $.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                    action: 'speso_send_otp',
                    phone: phone,
                    nonce: '<?php echo esc_js( wp_create_nonce( 'speso_otp_nonce' ) ); ?>'
                }, function(res){
                    if (res.success) {
                        $('#speso-otp-step1').hide();
                        $('#speso-otp-step2').show();
                        $('#speso-otp-phone-display').text(phone);
                        showMsg('Code sent! Check your phone.', 'green');
                    } else {
                        showMsg(res.data || 'Failed to send code.', 'red');
                    }
                    $('#speso-send-otp-btn').prop('disabled', false).text('Send OTP');
                });
            });

            $('#speso-verify-otp-btn').on('click', function(){
                var code = $('#speso-otp-code').val().trim();
                if (!code) { showMsg('Please enter the code.', 'red'); return; }

                $(this).prop('disabled', true).text('Verifying...');

                $.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                    action: 'speso_verify_otp',
                    phone: phone,
                    code: code,
                    nonce: '<?php echo esc_js( wp_create_nonce( 'speso_otp_nonce' ) ); ?>'
                }, function(res){
                    if (res.success) {
                        showMsg('Login successful! Redirecting...', 'green');
                        setTimeout(function(){ window.location.href = res.data.redirect || '<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>'; }, 1000);
                    } else {
                        showMsg(res.data || 'Invalid or expired code.', 'red');
                        $('#speso-verify-otp-btn').prop('disabled', false).text('Verify & Login');
                    }
                });
            });
        })(jQuery);
        </script>
        <?php
    }

    /**
     * Validate an international phone number format.
     * Accepts E.164 style: optional +, then 7–15 digits.
     */
    private function validate_phone( $phone ) {
        return (bool) preg_match( '/^\+?[0-9]{7,15}$/', $phone );
    }

    /**
     * Rate-limit OTP sends per phone: max 3 per 10 minutes.
     */
    private function is_rate_limited( $phone ) {
        $key      = 'speso_otp_rate_' . md5( $phone );
        $attempts = (int) get_transient( $key );

        if ( $attempts >= 3 ) {
            return true;
        }

        set_transient( $key, $attempts + 1, 10 * MINUTE_IN_SECONDS );
        return false;
    }

    /**
     * Track failed OTP verify attempts per phone (max 5 before lockout).
     */
    private function record_failed_verify( $phone ) {
        $key      = 'speso_otp_fail_' . md5( $phone );
        $fails    = (int) get_transient( $key );
        set_transient( $key, $fails + 1, 15 * MINUTE_IN_SECONDS );
    }

    private function is_verify_locked( $phone ) {
        $key = 'speso_otp_fail_' . md5( $phone );
        return ( (int) get_transient( $key ) ) >= 5;
    }

    private function clear_verify_lock( $phone ) {
        delete_transient( 'speso_otp_fail_' . md5( $phone ) );
    }

    public function ajax_send_otp() {
        check_ajax_referer( 'speso_otp_nonce', 'nonce' );

        $phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';

        if ( empty( $phone ) ) {
            wp_send_json_error( 'Phone number required.' );
        }

        // SERVER-SIDE phone format validation (don't trust client-side only)
        if ( ! $this->validate_phone( $phone ) ) {
            wp_send_json_error( 'Invalid phone number format. Use international format e.g. +233XXXXXXXXX.' );
        }

        // Rate limiting: prevent SMS flooding / cost abuse
        if ( $this->is_rate_limited( $phone ) ) {
            wp_send_json_error( 'Too many requests. Please wait 10 minutes before requesting another code.' );
        }

        // Generate cryptographically random 6-digit code
        $code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
        Speso_DB::save_otp( $phone, $code );

        $site_name = get_bloginfo( 'name' );
        $message   = "Your {$site_name} login code is: {$code}. Valid for 10 minutes. Do not share this code.";

        $result = $this->api->send_sms( $phone, $message );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }

        Speso_DB::log_sms( $phone, $message, 'sent', 0, 'otp' );
        wp_send_json_success( 'OTP sent.' );
    }

    public function ajax_verify_otp() {
        check_ajax_referer( 'speso_otp_nonce', 'nonce' );

        $phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
        $code  = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';

        if ( empty( $phone ) || empty( $code ) ) {
            wp_send_json_error( 'Phone and code required.' );
        }

        if ( ! $this->validate_phone( $phone ) ) {
            wp_send_json_error( 'Invalid phone number.' );
        }

        // Brute-force lockout: 5 failed attempts = 15-minute lockout
        if ( $this->is_verify_locked( $phone ) ) {
            wp_send_json_error( 'Too many failed attempts. Please wait 15 minutes and request a new code.' );
        }

        $valid = Speso_DB::verify_otp( $phone, $code );

        if ( ! $valid ) {
            $this->record_failed_verify( $phone );
            // Use a generic message — don't distinguish "wrong code" from "expired" to prevent oracle attacks
            wp_send_json_error( 'Invalid or expired code.' );
        }

        // Success — clear lockout counter
        $this->clear_verify_lock( $phone );

        // Find user by phone (billing_phone meta)
        $users = get_users( [
            'meta_key'   => 'billing_phone',
            'meta_value' => $phone,
            'number'     => 1,
        ]);

        if ( empty( $users ) ) {
            // Create a new user with a proper site-domain email (not a fake TLD)
            $site_domain = wp_parse_url( get_site_url(), PHP_URL_HOST );
            $digits      = preg_replace( '/\D/', '', $phone );
            $username    = 'user_' . $digits;
            $email       = 'phone_' . $digits . '@' . $site_domain;

            // Ensure username is unique
            if ( username_exists( $username ) ) {
                $username .= '_' . substr( md5( $phone . time() ), 0, 4 );
            }

            $user_id = wp_create_user( $username, wp_generate_password( 24, true, true ), $email );

            if ( is_wp_error( $user_id ) ) {
                wp_send_json_error( 'Could not create account. Please register first.' );
            }

            update_user_meta( $user_id, 'billing_phone', $phone );

            // Assign customer role
            $user = new WP_User( $user_id );
            $user->set_role( 'customer' );
        } else {
            $user_id = $users[0]->ID;
        }

        wp_set_auth_cookie( $user_id, true );
        wp_send_json_success( [ 'redirect' => wc_get_page_permalink( 'myaccount' ) ] );
    }
}
