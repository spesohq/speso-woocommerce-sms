<?php if ( ! defined( 'ABSPATH' ) ) exit;
$bulk    = new Speso_Bulk_SMS();
$history = $bulk->get_history( 15 );

$result_msg = '';
if ( isset( $_GET['bulk_result'] ) ) {
    $count = absint( $_GET['bulk_count'] ?? 0 );
    $cost  = isset( $_GET['bulk_cost'] ) ? sanitize_text_field( wp_unslash( $_GET['bulk_cost'] ) ) : '';
    if ( 'success' === $_GET['bulk_result'] ) {
        $smsg = sprintf( esc_html__( 'SMS sent successfully to %d recipients.', 'speso-sms' ), $count );
        if ( $cost ) $smsg .= ' ' . sprintf( esc_html__( 'Total cost: GHS %s.', 'speso-sms' ), esc_html( $cost ) );
        $result_msg = '<div class="notice notice-success inline"><p>' . $smsg . '</p></div>';
    } elseif ( 'scheduled' === $_GET['bulk_result'] ) {
        $smsg = sprintf( esc_html__( 'SMS scheduled successfully for %d recipients.', 'speso-sms' ), $count );
        if ( $cost ) $smsg .= ' ' . sprintf( esc_html__( 'Estimated cost: GHS %s.', 'speso-sms' ), esc_html( $cost ) );
        $result_msg = '<div class="notice notice-info inline"><p>🕐 ' . $smsg . '</p></div>';
    } else {
        $result_msg = '<div class="notice notice-error inline"><p>' . esc_html__( 'Failed to send bulk SMS. Check your API settings and balance.', 'speso-sms' ) . '</p></div>';
    }
}
?>

<?php echo wp_kses_post( $result_msg ); ?>

<div class="speso-row">
    <div class="speso-card" style="flex:1.4">
        <h3><?php esc_html_e( 'Compose & Send', 'speso-sms' ); ?></h3>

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
                    <p class="speso-hint" style="padding:12px"><?php esc_html_e( 'Click "Load Customers" to see customers with phone numbers.', 'speso-sms' ); ?></p>
                </div>
            </div>

            <!-- Custom phones -->
            <div class="speso-field-group">
                <label for="speso_custom_phones"><strong><?php esc_html_e( 'Custom Phone Numbers', 'speso-sms' ); ?></strong> <small><?php esc_html_e( '(One per line, international format)', 'speso-sms' ); ?></small></label>
                <textarea name="speso_custom_phones" id="speso_custom_phones" rows="3" class="large-text" placeholder="+233241234567&#10;+233201234567"></textarea>
            </div>

            <!-- Message -->
            <div class="speso-field-group">
                <label for="speso_bulk_message"><strong><?php esc_html_e( 'Message', 'speso-sms' ); ?></strong></label>
                <textarea name="speso_bulk_message" id="speso_bulk_message" rows="5" class="large-text" maxlength="3200" placeholder="<?php esc_attr_e( 'Type your message here…', 'speso-sms' ); ?>"></textarea>
                <div class="speso-char-counter">
                    <span id="speso-char-count">0</span>/160 <?php esc_html_e( 'chars', 'speso-sms' ); ?> &nbsp;|&nbsp;
                    <?php esc_html_e( 'SMS count:', 'speso-sms' ); ?> <span id="speso-sms-count">1</span>
                </div>
                <p class="speso-hint"><?php esc_html_e( 'Placeholders: {customer_name}, {site_name}', 'speso-sms' ); ?></p>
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
                        <span class="dashicons dashicons-clock" style="color:#4f46e5;font-size:20px;margin-top:2px"></span>
                        <div>
                            <label for="speso_scheduled_at"><strong><?php esc_html_e( 'Send Date & Time', 'speso-sms' ); ?></strong></label>
                            <input
                                type="datetime-local"
                                name="speso_scheduled_at"
                                id="speso_scheduled_at"
                                class="speso-datetime-input"
                                min="<?php echo esc_attr( gmdate( 'Y-m-d\TH:i', time() + 300 ) ); ?>"
                            />
                            <p class="speso-hint">
                                <?php printf(
                                    esc_html__( 'Your site timezone: %s (UTC%s)', 'speso-sms' ),
                                    esc_html( wp_timezone_string() ),
                                    esc_html( wp_timezone()->getOffset( new DateTime() ) / 3600 >= 0
                                        ? '+' . wp_timezone()->getOffset( new DateTime() ) / 3600
                                        : wp_timezone()->getOffset( new DateTime() ) / 3600 )
                                ); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary -->
            <div id="speso-recipient-summary" class="speso-recipient-summary" style="display:none">
                <?php esc_html_e( 'Selected:', 'speso-sms' ); ?> <strong id="speso-selected-count">0</strong> <?php esc_html_e( 'recipients', 'speso-sms' ); ?>
            </div>

            <!-- Submit -->
            <p>
                <button type="submit" class="button button-primary button-large" id="speso-send-bulk-btn">
                    <span id="speso-btn-icon">📨</span>
                    <span id="speso-btn-label"><?php esc_html_e( 'Send Now', 'speso-sms' ); ?></span>
                </button>
            </p>
        </form>
    </div>

    <!-- History -->
    <div class="speso-card" style="flex:1">
        <h3><?php esc_html_e( 'Send History', 'speso-sms' ); ?></h3>
        <?php if ( empty( $history ) ) : ?>
            <p class="speso-empty"><?php esc_html_e( 'No bulk SMS sent yet.', 'speso-sms' ); ?></p>
        <?php else : ?>
        <table class="widefat striped speso-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Recipient', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Cost', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Date / Scheduled', 'speso-sms' ); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $history as $row ) :
                $is_sched = str_starts_with( $row->reference, 'scheduled:' );
                $sched_at = $is_sched ? substr( $row->reference, strlen( 'scheduled:' ) ) : '';
            ?>
                <tr>
                    <td><?php echo esc_html( $row->recipient ); ?></td>
                    <td>
                        <span class="speso-badge speso-status-<?php echo esc_attr( $row->status ); ?>">
                            <?php echo $row->status === 'scheduled' ? '🕐 ' : ''; ?><?php echo esc_html( $row->status ); ?>
                        </span>
                    </td>
                    <td>GHS <?php echo esc_html( number_format( $row->credits_used, 3 ) ); ?></td>
                    <td>
                        <?php if ( $is_sched && $sched_at ) : ?>
                            <span title="<?php echo esc_attr__( 'Scheduled for:', 'speso-sms' ) . ' ' . esc_attr( $sched_at ); ?>">
                                🕐 <?php echo esc_html( wp_date( 'd M Y H:i', strtotime( $sched_at ) ) ); ?>
                            </span>
                        <?php else : ?>
                            <?php echo esc_html( wp_date( 'd M Y H:i', strtotime( $row->sent_at ) ) ); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
