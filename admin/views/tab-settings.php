<?php if ( ! defined( 'ABSPATH' ) ) exit;
if ( isset( $_GET['saved'] ) && '1' === $_GET['saved'] ) :
?>
<div class="notice notice-success inline"><p><?php esc_html_e( 'Settings saved successfully.', 'speso-sms' ); ?></p></div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <?php wp_nonce_field( 'speso_save_settings' ); ?>
    <input type="hidden" name="action" value="speso_save_settings" />

    <!-- API Configuration -->
    <div class="speso-card">
        <h3>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <?php esc_html_e( 'API Configuration', 'speso-sms' ); ?>
        </h3>
        <table class="form-table speso-settings-table">
            <tr>
                <th><label for="speso_sms_api_key"><?php esc_html_e( 'Speso API Key', 'speso-sms' ); ?></label></th>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                        <input type="password" name="speso_sms_api_key" id="speso_sms_api_key" value="<?php echo esc_attr( get_option( 'speso_sms_api_key' ) ); ?>" class="regular-text" autocomplete="new-password" />
                        <button type="button" id="speso-test-api" class="button">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                            <?php esc_html_e( 'Test Connection', 'speso-sms' ); ?>
                        </button>
                        <span id="speso-test-result"></span>
                    </div>
                    <p class="description"><?php printf( esc_html__( 'Get your API key from %s.', 'speso-sms' ), '<a href="https://business.speso.co/developers" target="_blank">business.speso.co/developers</a>' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="speso_sms_sender_id"><?php esc_html_e( 'Sender ID', 'speso-sms' ); ?></label></th>
                <td>
                    <input type="text" name="speso_sms_sender_id" id="speso_sms_sender_id" value="<?php echo esc_attr( get_option( 'speso_sms_sender_id', 'Speso' ) ); ?>" class="regular-text" maxlength="11" />
                    <p class="description"><?php esc_html_e( 'Max 11 characters. Must be pre-approved by Speso.', 'speso-sms' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="speso_sms_api_base"><?php esc_html_e( 'API Base URL', 'speso-sms' ); ?></label></th>
                <td>
                    <input type="url" name="speso_sms_api_base" id="speso_sms_api_base" value="<?php echo esc_attr( get_option( 'speso_sms_api_base', 'https://business.speso.co/api/v1' ) ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'Only change this if Speso support asks you to. It must be a speso.co address.', 'speso-sms' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="speso_sms_low_credit_threshold"><?php esc_html_e( 'Low Balance Alert (GHS)', 'speso-sms' ); ?></label></th>
                <td>
                    <input type="number" name="speso_sms_low_credit_threshold" id="speso_sms_low_credit_threshold" value="<?php echo esc_attr( get_option( 'speso_sms_low_credit_threshold', 50 ) ); ?>" min="0" class="small-text" />
                    <p class="description"><?php esc_html_e( 'Email the site admin when the SMS balance reaches this amount or less.', 'speso-sms' ); ?></p>
                </td>
            </tr>
        </table>
    </div>

    <!-- Features -->
    <div class="speso-card">
        <h3>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            <?php esc_html_e( 'Features', 'speso-sms' ); ?>
        </h3>
        <table class="form-table speso-settings-table">
            <tr>
                <th><?php esc_html_e( 'Customer Registration SMS', 'speso-sms' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="speso_sms_enable_registration" value="yes" <?php checked( get_option( 'speso_sms_enable_registration' ), 'yes' ); ?> />
                        <?php esc_html_e( 'Send welcome SMS on new customer registration', 'speso-sms' ); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Mobile OTP Login', 'speso-sms' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="speso_sms_enable_otp" value="yes" <?php checked( get_option( 'speso_sms_enable_otp' ), 'yes' ); ?> />
                        <?php esc_html_e( 'Let customers log in with a code sent to their phone', 'speso-sms' ); ?>
                    </label>
                    <p class="description"><?php esc_html_e( 'Shown above the login form on the My Account page. Staff accounts must still use their password.', 'speso-sms' ); ?></p>
                </td>
            </tr>
        </table>
    </div>

    <!-- Order Status Triggers -->
    <div class="speso-card">
        <h3>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            <?php esc_html_e( 'Order Status Triggers', 'speso-sms' ); ?>
        </h3>
        <p class="description" style="margin: -6px 0 16px"><?php esc_html_e( 'Select which order status changes trigger an SMS notification to the customer.', 'speso-sms' ); ?></p>
        <table class="form-table speso-settings-table">
            <?php
            $order_statuses = array(
                'processing' => __( 'Processing', 'speso-sms' ),
                'completed'  => __( 'Completed', 'speso-sms' ),
                'refunded'   => __( 'Refunded', 'speso-sms' ),
                'pending'    => __( 'Pending Payment', 'speso-sms' ),
                'on-hold'    => __( 'On Hold', 'speso-sms' ),
                'cancelled'  => __( 'Cancelled', 'speso-sms' ),
            );
            foreach ( $order_statuses as $status => $label ) :
                $option_key = 'speso_sms_trigger_' . $status;
            ?>
            <tr>
                <th><?php echo esc_html( $label ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>" value="yes" <?php checked( get_option( $option_key ), 'yes' ); ?> />
                        <?php printf( esc_html__( 'Send SMS when order is marked "%s"', 'speso-sms' ), esc_html( $label ) ); ?>
                    </label>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- Message Templates -->
    <div class="speso-card">
        <h3>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
            <?php esc_html_e( 'Message Templates', 'speso-sms' ); ?>
        </h3>
        <p class="description" style="margin-bottom:16px">
            <?php esc_html_e( 'Available placeholders:', 'speso-sms' ); ?>
            <code>{customer_name}</code> <code>{first_name}</code> <code>{last_name}</code>
            <code>{order_id}</code> <code>{order_total}</code> <code>{order_status}</code>
            <code>{site_name}</code> <code>{billing_phone}</code> <code>{payment_method}</code>
        </p>

        <?php
        $templates = array(
            'processing'   => __( 'Order Processing', 'speso-sms' ),
            'completed'    => __( 'Order Completed', 'speso-sms' ),
            'refunded'     => __( 'Order Refunded', 'speso-sms' ),
            'pending'      => __( 'Order Pending', 'speso-sms' ),
            'on-hold'      => __( 'Order On Hold', 'speso-sms' ),
            'cancelled'    => __( 'Order Cancelled', 'speso-sms' ),
            'registration' => __( 'Customer Registration', 'speso-sms' ),
        );
        foreach ( $templates as $key => $label ) :
            $option_key = 'speso_sms_tpl_' . $key;
        ?>
        <div class="speso-template-row">
            <label for="<?php echo esc_attr( $option_key ); ?>"><?php echo esc_html( $label ); ?></label>
            <textarea name="<?php echo esc_attr( $option_key ); ?>" id="<?php echo esc_attr( $option_key ); ?>" rows="3" class="large-text speso-tpl-textarea"><?php echo esc_textarea( get_option( $option_key ) ); ?></textarea>
            <div class="speso-tpl-counter"><span class="speso-tpl-count">0</span>/160</div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php submit_button( __( 'Save Settings', 'speso-sms' ), 'primary large' ); ?>
</form>
