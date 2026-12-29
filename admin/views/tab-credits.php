<?php if ( ! defined( 'ABSPATH' ) ) exit;
$balance   = ( new Speso_Credits() )->get_balance();
$stats     = Speso_SMS_Log::get_stats();
$log       = Speso_SMS_Log::get_recent( 20 );
$threshold = (float) get_option( 'speso_sms_low_credit_threshold', 50 );
$is_low    = ! is_wp_error( $balance ) && $balance <= $threshold;
?>

<div class="speso-stat-cards">
    <div class="speso-card speso-stat <?php echo $is_low ? 'speso-stat-warning' : ''; ?>">
        <div class="speso-stat-icon" style="background:<?php echo $is_low ? '#ef4444' : '#10b981'; ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value">
                <?php if ( is_wp_error( $balance ) ) : ?>
                    <span title="<?php echo esc_attr( $balance->get_error_message() ); ?>">—</span>
                <?php else : ?>
                    GHS <?php echo esc_html( number_format( $balance, 2 ) ); ?>
                <?php endif; ?>
            </div>
            <div class="speso-stat-label">
                <?php esc_html_e( 'Current Balance', 'speso-sms' ); ?>
                <?php if ( $is_low ) : ?>
                    <span class="speso-low-badge"><?php esc_html_e( 'Low', 'speso-sms' ); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#6366f1">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( 'GHS ' . number_format( $stats['credits_month'], 2 ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'SMS Cost This Month', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#f59e0b">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['sent_this_month'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'SMS Sent This Month', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#8b5cf6">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( 'GHS ' . number_format( $stats['credits_used'], 2 ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Total SMS Cost', 'speso-sms' ); ?></div>
        </div>
    </div>
</div>

<?php if ( $is_low ) : ?>
<div class="notice notice-warning inline speso-notice-full">
    <p>
        <strong><?php esc_html_e( 'Low SMS Balance', 'speso-sms' ); ?></strong>
        <?php printf( esc_html__( 'Your balance (GHS %1$s) is at or below your alert level (GHS %2$s). Please top up your account.', 'speso-sms' ), esc_html( number_format( $balance, 2 ) ), esc_html( number_format( $threshold, 2 ) ) ); ?>
        <a href="https://business.speso.co/wallet" target="_blank" class="button button-primary"><?php esc_html_e( 'Top Up Now', 'speso-sms' ); ?></a>
    </p>
</div>
<?php endif; ?>

<div class="speso-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--border)">
        <h3 style="margin:0;padding:0;border:none;font-size:14px;font-weight:600;display:flex;align-items:center;gap:8px">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <?php esc_html_e( 'SMS Send Log', 'speso-sms' ); ?>
        </h3>
        <button type="button" class="button speso-refresh-balance-page">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            <?php esc_html_e( 'Refresh Balance', 'speso-sms' ); ?>
        </button>
    </div>
    <?php if ( empty( $log ) ) : ?>
        <p class="speso-empty"><?php esc_html_e( 'No SMS log entries yet.', 'speso-sms' ); ?></p>
    <?php else : ?>
    <table class="widefat speso-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Recipient', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Type', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Status', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Cost', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Reference', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Date', 'speso-sms' ); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ( $log as $row ) : ?>
            <tr>
                <td><?php echo esc_html( $row->recipient ); ?></td>
                <td><span class="speso-badge speso-badge-<?php echo esc_attr( $row->type ); ?>"><?php echo esc_html( $row->type ); ?></span></td>
                <td><span class="speso-badge speso-status-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( $row->status ); ?></span></td>
                <td>GHS <?php echo esc_html( number_format( $row->credits_used, 3 ) ); ?></td>
                <td><?php echo esc_html( strpos( (string) $row->reference, 'scheduled:' ) === 0 ? '—' : ( $row->reference ?: '—' ) ); ?></td>
                <td><?php echo esc_html( mysql2date( 'd M Y H:i', $row->sent_at ) ); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
