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
        <h3>🔑 <?php esc_html_e( 'API Configuration', 'speso-sms' ); ?></h3>
        <table class="form-table speso-settings-table">
            <tr>
                <th><label for="speso_sms_api_key"><?php esc_html_e( 'Speso API Key', 'speso-sms' ); ?></label></th>
                <td>
                    <input type="password" name="speso_sms_api_key" id="speso_sms_api_key" value="<?php echo esc_attr( get_option( 'speso_sms_api_key' ) ); ?>" class="regular-text" autocomplete="new-password" />
                    <button type="button" id="speso-test-api" class="button" style="margin-left:8px">🔗 <?php esc_html_e( 'Test Connection', 'speso-sms' ); ?></button>
                    <span id="speso-test-result"></span>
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
                    <p class="description"><?php esc_html_e( 'Default: https://business.speso.co/api/v1', 'speso-sms' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="speso_sms_low_credit_threshold"><?php esc_html_e( 'Low Credit Alert Threshold', 'speso-sms' ); ?></label></th>
                <td>
                    <input type="number" name="speso_sms_low_credit_threshold" id="speso_sms_low_credit_threshold" value="<?php echo esc_attr( get_option( 'speso_sms_low_credit_threshold', 50 ) ); ?>" min="0" class="small-text" />
                    <p class="description"><?php esc_html_e( 'Send admin email alert when balance falls below this value.', 'speso-sms' ); ?></p>
                </td>
            </tr>
        </table>
    </div>

    <!-- Features -->
    <div class="speso-card">
        <h3>⚙️ <?php esc_html_e( 'Features', 'speso-sms' ); ?></h3>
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
                        <?php esc_html_e( 'Allow customers to log in with mobile number + OTP code', 'speso-sms' ); ?>
                    </label>
                    <p class="description"><?php esc_html_e( 'Adds an OTP login section above the WooCommerce login form.', 'speso-sms' ); ?></p>
                </td>
            </tr>
        </table>
    </div>

    <!-- Order Status Triggers -->
    <div class="speso-card">
        <h3>🛒 <?php esc_html_e( 'Order Status Triggers', 'speso-sms' ); ?></h3>
        <p class="description"><?php esc_html_e( 'Select which order status changes trigger an SMS notification to the customer.', 'speso-sms' ); ?></p>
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
                        <?php printf( esc_html__( 'Send SMS when order is marked "%s"', 'speso-sms' ), $label ); ?>
                    </label>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- Message Templates -->
    <div class="speso-card">
        <h3>✍️ <?php esc_html_e( 'Message Templates', 'speso-sms' ); ?></h3>
        <p class="description">
            <?php esc_html_e( 'Available placeholders:', 'speso-sms' ); ?>
            <code>{customer_name}</code>, <code>{first_name}</code>, <code>{last_name}</code>,
            <code>{order_id}</code>, <code>{order_total}</code>, <code>{order_status}</code>,
            <code>{site_name}</code>, <code>{billing_phone}</code>, <code>{payment_method}</code>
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
            <label for="<?php echo esc_attr( $option_key ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label>
            <textarea name="<?php echo esc_attr( $option_key ); ?>" id="<?php echo esc_attr( $option_key ); ?>" rows="3" class="large-text speso-tpl-textarea"><?php echo esc_textarea( get_option( $option_key ) ); ?></textarea>
            <div class="speso-tpl-counter"><span class="speso-tpl-count">0</span>/160</div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php submit_button( __( 'Save Settings', 'speso-sms' ), 'primary large' ); ?>
</form>
