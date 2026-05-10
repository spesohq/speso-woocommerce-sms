<?php if ( ! defined( 'ABSPATH' ) ) exit;
$credits_obj = new Speso_Credits();
$balance     = $credits_obj->get_balance();
$summary     = Speso_Credits::get_usage_summary();
$transactions = Speso_Credits::get_transactions( 20 );
$log          = Speso_SMS_Log::get_recent( 20 );
$threshold    = get_option( 'speso_sms_low_credit_threshold', 50 );
$is_low       = ! is_wp_error( $balance ) && $balance <= $threshold;
?>

<div class="speso-stat-cards">
    <div class="speso-card speso-stat <?php echo $is_low ? 'speso-stat-warning' : ''; ?>">
        <div class="speso-stat-icon" style="background:<?php echo $is_low ? '#ef4444' : '#10b981'; ?>">💳</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value">
                <?php if ( is_wp_error( $balance ) ) : ?>
                    <span title="<?php echo esc_attr( $balance->get_error_message() ); ?>">—</span>
                <?php else : ?>
                    <?php echo esc_html( number_format( $balance, 3 ) ); ?>
                <?php endif; ?>
            </div>
            <div class="speso-stat-label">
                <?php esc_html_e( 'Current Balance', 'speso-sms' ); ?>
                <?php if ( $is_low ) : ?>
                    <span class="speso-low-badge">⚠️ <?php esc_html_e( 'Low', 'speso-sms' ); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#4f46e5">📊</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $summary['credits_used_month'], 3 ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Credits Used This Month', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#f59e0b">📨</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $summary['sms_sent_month'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'SMS Sent This Month', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#8b5cf6">∑</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $summary['total_credits_used'], 3 ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Total Credits Used', 'speso-sms' ); ?></div>
        </div>
    </div>
</div>

<?php if ( $is_low ) : ?>
<div class="notice notice-warning inline speso-notice-full">
    <p>
        <strong><?php esc_html_e( 'Low SMS Credit Balance!', 'speso-sms' ); ?></strong>
        <?php printf( esc_html__( 'Your balance (%s credits) is at or below your threshold (%s credits). Please top up your Speso account.', 'speso-sms' ), number_format( $balance, 3 ), number_format( $threshold ) ); ?>
        <a href="https://business.speso.co/wallet" target="_blank" class="button button-primary" style="margin-left:10px"><?php esc_html_e( 'Top Up Now', 'speso-sms' ); ?></a>
    </p>
</div>
<?php endif; ?>

<div class="speso-row">
    <div class="speso-card" style="flex:1">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <h3><?php esc_html_e( 'SMS Send Log', 'speso-sms' ); ?></h3>
            <button id="speso-refresh-balance" class="button">🔄 <?php esc_html_e( 'Refresh Balance', 'speso-sms' ); ?></button>
        </div>
        <?php if ( empty( $log ) ) : ?>
            <p class="speso-empty"><?php esc_html_e( 'No SMS log entries yet.', 'speso-sms' ); ?></p>
        <?php else : ?>
        <table class="widefat striped speso-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Recipient', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Type', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Credits', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Ref.', 'speso-sms' ); ?></th>
                    <th><?php esc_html_e( 'Date', 'speso-sms' ); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $log as $row ) : ?>
                <tr>
                    <td><?php echo esc_html( $row->recipient ); ?></td>
                    <td><span class="speso-badge speso-badge-<?php echo esc_attr( $row->type ); ?>"><?php echo esc_html( $row->type ); ?></span></td>
                    <td><span class="speso-badge speso-status-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( $row->status ); ?></span></td>
                    <td><?php echo esc_html( number_format( $row->credits_used, 3 ) ); ?></td>
                    <td><?php echo esc_html( $row->reference ?: '—' ); ?></td>
                    <td><?php echo esc_html( wp_date( 'd M Y H:i', strtotime( $row->sent_at ) ) ); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
