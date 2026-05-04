<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="speso-wrap wrap">
    <div class="speso-header">
        <span class="speso-logo">📱 SPESO</span>
        <h1>Settings</h1>
    </div>

    <?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flash message set by our own redirect. ?>
        <div class="speso-notice speso-notice-success">✅ Settings saved successfully.</div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'speso_save_settings' ); ?>
        <input type="hidden" name="action" value="speso_save_settings">

        <!-- API Configuration -->
        <div class="speso-panel">
            <div class="speso-panel-header">🔑 API Configuration</div>
            <div class="speso-panel-body">
                <div class="speso-form-row">
                    <label for="speso_sms_api_key">Speso API Key</label>
                    <input type="password" id="speso_sms_api_key" name="speso_sms_api_key"
                           value="<?php echo esc_attr( get_option( 'speso_sms_api_key', '' ) ); ?>"
                           placeholder="Your Speso Bearer token" autocomplete="off">
                    <div class="description">Get your API key from <a href="https://developer.speso.co/login" target="_blank">developer.speso.co</a></div>
                </div>

                <div class="speso-form-row">
                    <label for="speso_sms_sender_id">Sender ID</label>
                    <input type="text" id="speso_sms_sender_id" name="speso_sms_sender_id"
                           value="<?php echo esc_attr( get_option( 'speso_sms_sender_id', '' ) ); ?>"
                           placeholder="e.g. MyShop" maxlength="11">
                    <div class="description">Your approved sender ID (max 11 characters). Must be pre-approved by Speso.</div>
                </div>

                <div class="speso-form-row">
                    <label for="speso_sms_balance_alert">Low Balance Alert Threshold</label>
                    <input type="number" id="speso_sms_balance_alert" name="speso_sms_balance_alert"
                           value="<?php echo esc_attr( get_option( 'speso_sms_balance_alert', 5 ) ); ?>"
                           min="0" step="0.01" style="max-width:120px;">
                    <div class="description">Show a warning on the dashboard when balance falls below this amount.</div>
                </div>
            </div>
        </div>

        <!-- Order Status Triggers -->
        <div class="speso-panel">
            <div class="speso-panel-header">⚡ Order Status Triggers</div>
            <div class="speso-panel-body">
                <p style="color:#555; font-size:13px; margin-top:0;">Choose which order status changes send an SMS to the customer.</p>

                <?php
                $statuses = [
                    'processing'   => [ 'label' => 'Order Processing',   'icon' => '⚙️' ],
                    'completed'    => [ 'label' => 'Order Completed',     'icon' => '✅' ],
                    'refunded'     => [ 'label' => 'Order Refunded',      'icon' => '↩️' ],
                    'pending'      => [ 'label' => 'Order Pending',       'icon' => '⏳' ],
                    'on_hold'      => [ 'label' => 'Order On Hold',       'icon' => '⏸️' ],
                    'cancelled'    => [ 'label' => 'Order Cancelled',     'icon' => '❌' ],
                    'registration' => [ 'label' => 'Customer Registration', 'icon' => '👋' ],
                ];

                foreach ( $statuses as $key => $status ) :
                    $option_key = 'speso_sms_enable_' . $key;
                    $enabled    = get_option( $option_key, 1 );
                ?>
                <div class="speso-toggle-row">
                    <input type="checkbox" id="<?php echo esc_attr( $option_key ); ?>"
                           name="<?php echo esc_attr( $option_key ); ?>"
                           class="speso-status-toggle"
                           data-status="<?php echo esc_attr( $key ); ?>"
                           <?php checked( $enabled, 1 ); ?>>
                    <label for="<?php echo esc_attr( $option_key ); ?>">
                        <?php echo esc_html( $status['icon'] . ' ' . $status['label'] ); ?>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Message Templates -->
        <div class="speso-panel">
            <div class="speso-panel-header">✏️ Message Templates</div>
            <div class="speso-panel-body">

                <?php
                $available_placeholders = [
                    'order' => [ '{order_id}', '{order_number}', '{first_name}', '{last_name}', '{customer_name}', '{total}', '{currency}', '{items}', '{site_name}', '{order_status}', '{order_date}' ],
                    'reg'   => [ '{name}', '{site_name}', '{site_url}' ],
                ];

                $templates = [
                    'processing'   => [ 'label' => '⚙️ Order Processing',    'ph' => 'order' ],
                    'completed'    => [ 'label' => '✅ Order Completed',      'ph' => 'order' ],
                    'refunded'     => [ 'label' => '↩️ Order Refunded',       'ph' => 'order' ],
                    'pending'      => [ 'label' => '⏳ Order Pending',        'ph' => 'order' ],
                    'on_hold'      => [ 'label' => '⏸️ Order On Hold',        'ph' => 'order' ],
                    'cancelled'    => [ 'label' => '❌ Order Cancelled',      'ph' => 'order' ],
                    'registration' => [ 'label' => '👋 Customer Registration','ph' => 'reg' ],
                ];

                foreach ( $templates as $key => $tpl ) :
                    $option_key     = 'speso_sms_template_' . $key;
                    $default        = $notifications->default_template( str_replace( '_', '-', $key ) );
                    $current        = get_option( $option_key, $default );
                    $enabled        = get_option( 'speso_sms_enable_' . $key, 1 );
                    $ph_group       = $tpl['ph'];
                ?>
                <div id="template-<?php echo esc_attr( $key ); ?>" style="<?php echo $enabled ? '' : 'display:none;'; ?> margin-bottom:24px; padding-bottom:24px; border-bottom:1px solid #f0f0f0;">
                    <h4 style="margin:0 0 10px; font-size:13px;"><?php echo esc_html( $tpl['label'] ); ?></h4>
                    <div class="speso-form-row">
                        <label for="<?php echo esc_attr( $option_key ); ?>">Message Template</label>
                        <textarea id="<?php echo esc_attr( $option_key ); ?>"
                                  name="<?php echo esc_attr( $option_key ); ?>"
                                  rows="3"><?php echo esc_textarea( $current ); ?></textarea>
                        <div class="speso-placeholders">
                            <?php foreach ( $available_placeholders[ $ph_group ] as $chip ) : ?>
                                <span class="speso-placeholder-chip" data-placeholder="<?php echo esc_attr( $chip ); ?>"><?php echo esc_html( $chip ); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="description">Click a placeholder to insert it at the cursor position.</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- OTP / Mobile Login -->
        <div class="speso-panel">
            <div class="speso-panel-header">📲 Mobile Login & OTP</div>
            <div class="speso-panel-body">
                <div class="speso-toggle-row">
                    <input type="checkbox" id="speso_sms_otp_enabled" name="speso_sms_otp_enabled"
                           <?php checked( get_option( 'speso_sms_otp_enabled', 0 ), 1 ); ?>>
                    <label for="speso_sms_otp_enabled">
                        <strong>Enable Mobile OTP Login</strong> — adds a phone number login option to the WooCommerce My Account page
                    </label>
                </div>
                <div style="margin-top:10px; padding:10px; background:#f0f7ff; border-radius:6px; font-size:13px; color:#0073aa;">
                    ℹ️ When enabled, customers can enter their phone number on the login page, receive a 6-digit OTP via SMS, and log in without a password. If they don't have an account, one is automatically created.
                </div>
            </div>
        </div>

        <div style="margin-top:20px;">
            <button type="submit" class="speso-btn speso-btn-primary" style="font-size:15px; padding:10px 24px;">
                💾 Save Settings
            </button>
        </div>
    </form>
</div>
