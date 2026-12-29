<?php if ( ! defined( 'ABSPATH' ) ) exit;
$bulk    = new Speso_Bulk_SMS();
$history = $bulk->get_history( 15 );

$result_key = 'speso_bulk_result_' . get_current_user_id();
$result     = get_transient( $result_key );
delete_transient( $result_key );
?>

<?php if ( is_array( $result ) ) : ?>
<div class="notice <?php echo $result['success'] ? 'notice-success' : 'notice-error'; ?> inline"><p><?php echo esc_html( $result['message'] ); ?></p></div>
<?php endif; ?>

<div class="speso-row">
    <div class="speso-card" style="flex:1.4">
        <h3>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <?php esc_html_e( 'Compose & Send', 'speso-sms' ); ?>
        </h3>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="speso-bulk-form">
            <?php wp_nonce_field( 'speso_bulk_send' ); ?>
            <input type="hidden" name="action" value="speso_send_bulk" />

            <!-- Recipients -->
            <div class="speso-field-group">
                <label><strong><?php esc_html_e( 'Select Recipients', 'speso-sms' ); ?></strong></label>
                <div class="speso-customer-search-wrap">
                    <input type="text" id="speso-customer-search" placeholder="<?php esc_attr_e( 'Search customers…', 'speso-sms' ); ?>" class="regular-text" />
                    <button type="button" id="speso-load-customers" class="button"><?php esc_html_e( 'Load Customers', 'speso-sms' ); ?></button>
                    <button type="button" id="speso-select-all" class="button"><?php esc_html_e( 'Select All', 'speso-sms' ); ?></button>
                </div>
                <div id="speso-customer-list" class="speso-customer-list">
                    <p class="speso-hint" style="padding:14px 16px"><?php esc_html_e( 'Click "Load Customers" to see customers with phone numbers.', 'speso-sms' ); ?></p>
                </div>
            </div>

            <!-- Custom phones -->
            <div class="speso-field-group">
                <label for="speso_custom_phones">
                    <strong><?php esc_html_e( 'Custom Phone Numbers', 'speso-sms' ); ?></strong>
                    <small><?php esc_html_e( '(One per line, international format)', 'speso-sms' ); ?></small>
                </label>
                <textarea name="speso_custom_phones" id="speso_custom_phones" rows="3" class="large-text" placeholder="+233241234567&#10;+233201234567"></textarea>
            </div>

            <!-- Message -->
            <div class="speso-field-group">
                <label for="speso_bulk_message"><strong><?php esc_html_e( 'Message', 'speso-sms' ); ?></strong></label>
                <textarea name="speso_bulk_message" id="speso_bulk_message" rows="5" class="large-text" maxlength="3200" placeholder="<?php esc_attr_e( 'Type your message here…', 'speso-sms' ); ?>"></textarea>
                <div class="speso-char-counter">
                    <span id="speso-char-count">0</span>/160 <?php esc_html_e( 'chars', 'speso-sms' ); ?> &nbsp;·&nbsp;
                    <?php esc_html_e( 'SMS count:', 'speso-sms' ); ?> <span id="speso-sms-count">1</span>
                </div>
                <p class="speso-hint"><?php esc_html_e( 'You can use {site_name}. Everyone gets the same message.', 'speso-sms' ); ?></p>
            </div>

            <!-- Schedule Toggle -->
            <div class="speso-field-group speso-schedule-group">
                <label class="speso-toggle-label">
                    <input type="checkbox" id="speso-schedule-toggle" />
                    <span class="speso-toggle-track"></span>
                    <strong><?php esc_html_e( 'Schedule for Later', 'speso-sms' ); ?></strong>
                </label>

                <div id="speso-schedule-fields" class="speso-schedule-fields" style="display:none">
                    <div class="speso-schedule-inner">
                        <span class="dashicons dashicons-clock" style="color:#6366f1;font-size:20px;margin-top:2px"></span>
                        <div>
                            <label for="speso_scheduled_at"><strong><?php esc_html_e( 'Send Date & Time', 'speso-sms' ); ?></strong></label>
                            <input
                                type="datetime-local"
                                name="speso_scheduled_at"
                                id="speso_scheduled_at"
                                class="speso-datetime-input"
                                min="<?php echo esc_attr( wp_date( 'Y-m-d\TH:i', time() + 300 ) ); ?>"
                            />
                            <p class="speso-hint">
                                <?php
                                /* translators: %s: timezone */
                                printf( esc_html__( 'Uses your site timezone: %s', 'speso-sms' ), esc_html( wp_timezone_string() ) );
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary -->
            <div id="speso-recipient-summary" class="speso-recipient-summary" style="display:none">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <?php esc_html_e( 'Selected:', 'speso-sms' ); ?> <strong id="speso-selected-count">0</strong> <?php esc_html_e( 'recipients', 'speso-sms' ); ?>
            </div>

            <!-- Submit -->
            <p style="margin-top:6px">
                <button type="submit" class="button button-primary button-large" id="speso-send-bulk-btn">
                    <svg id="speso-btn-svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <span id="speso-btn-label"><?php esc_html_e( 'Send Now', 'speso-sms' ); ?></span>
                </button>
            </p>
        </form>
    </div>

    <!-- History -->
    <div class="speso-card" style="flex:1">
        <h3>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="12 8 12 12 14 14"/><path d="M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5"/></svg>
            <?php esc_html_e( 'Send History', 'speso-sms' ); ?>
        </h3>
        <?php if ( empty( $history ) ) : ?>
            <p class="speso-empty"><?php esc_html_e( 'No bulk SMS sent yet.', 'speso-sms' ); ?></p>
        <?php else : ?>
        <table class="widefat speso-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Recipient', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Cost', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Date', 'speso-sms' ); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $history as $row ) :
                $scheduled_for = preg_match( '/^scheduled:(\d+):/', (string) $row->reference, $matches ) ? (int) $matches[1] : 0;
            ?>
                <tr>
                    <td><?php echo esc_html( $row->recipient ); ?></td>
                    <td>
                        <span class="speso-badge speso-status-<?php echo esc_attr( $row->status ); ?>">
                            <?php echo esc_html( $row->status ); ?>
                        </span>
                    </td>
                    <td>GHS <?php echo esc_html( number_format( $row->credits_used, 3 ) ); ?></td>
                    <td>
                        <?php if ( $scheduled_for ) : ?>
                            <?php echo esc_html( wp_date( 'd M Y H:i', $scheduled_for ) ); ?>
                        <?php else : ?>
                            <?php echo esc_html( mysql2date( 'd M Y H:i', $row->sent_at ) ); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
