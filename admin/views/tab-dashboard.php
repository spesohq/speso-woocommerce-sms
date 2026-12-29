<?php if ( ! defined( 'ABSPATH' ) ) exit;
$stats  = Speso_SMS_Log::get_stats();
$recent = Speso_SMS_Log::get_recent( 10 );
$daily  = Speso_SMS_Log::get_daily_counts( 14 );
$peak   = max( 1, max( $daily ) );
?>

<div class="speso-stat-cards">
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#6366f1">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['total_sent'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Total SMS Sent', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#0ea5e9">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['sent_today'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Sent Today', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#10b981">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['sent_this_month'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Sent This Month', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#f59e0b">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['total_failed'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Failed SMS', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#8b5cf6">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( 'GHS ' . number_format( $stats['credits_used'], 2 ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'SMS Cost (Total)', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#ec4899">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        </div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( 'GHS ' . number_format( $stats['credits_month'], 2 ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'SMS Cost This Month', 'speso-sms' ); ?></div>
        </div>
    </div>
</div>

<div class="speso-row">
    <div class="speso-card speso-chart-wrap" style="flex:2">
        <h3>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            <?php esc_html_e( 'SMS Activity (Last 14 Days)', 'speso-sms' ); ?>
        </h3>
        <div class="speso-bars">
            <?php foreach ( $daily as $day => $count ) : ?>
            <div class="speso-bar-col">
                <span class="speso-bar-count"><?php echo esc_html( number_format( $count ) ); ?></span>
                <span class="speso-bar" style="height:<?php echo esc_attr( round( $count / $peak * 100 ) ); ?>px"></span>
                <span class="speso-bar-day"><?php echo esc_html( mysql2date( 'j M', $day ) ); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="speso-card" style="flex:1">
        <h3>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            <?php esc_html_e( 'Quick Actions', 'speso-sms' ); ?>
        </h3>
        <ul class="speso-quick-links">
            <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=speso-sms&tab=bulk-sms' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Send Bulk SMS', 'speso-sms' ); ?></a></li>
            <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=speso-sms&tab=settings' ) ); ?>" class="button"><?php esc_html_e( 'Configure Settings', 'speso-sms' ); ?></a></li>
            <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=speso-sms&tab=credits' ) ); ?>" class="button"><?php esc_html_e( 'View Balance', 'speso-sms' ); ?></a></li>
            <li><a href="https://business.speso.co" target="_blank" class="button"><?php esc_html_e( 'Speso Dashboard', 'speso-sms' ); ?></a></li>
        </ul>
    </div>
</div>

<div class="speso-card">
    <h3>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        <?php esc_html_e( 'Recent SMS Activity', 'speso-sms' ); ?>
    </h3>
    <?php if ( empty( $recent ) ) : ?>
        <p class="speso-empty"><?php esc_html_e( 'No SMS have been sent yet.', 'speso-sms' ); ?></p>
    <?php else : ?>
    <table class="widefat speso-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Recipient', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Message Preview', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Type', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Status', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Reference', 'speso-sms' ); ?></th>
                <th><?php esc_html_e( 'Date', 'speso-sms' ); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ( $recent as $row ) : ?>
            <tr>
                <td><?php echo esc_html( $row->recipient ); ?></td>
                <td><?php echo esc_html( wp_trim_words( $row->message, 10 ) ); ?></td>
                <td><span class="speso-badge speso-badge-<?php echo esc_attr( $row->type ); ?>"><?php echo esc_html( $row->type ); ?></span></td>
                <td><span class="speso-badge speso-status-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( $row->status ); ?></span></td>
                <td><?php echo esc_html( strpos( (string) $row->reference, 'scheduled:' ) === 0 ? '—' : ( $row->reference ?: '—' ) ); ?></td>
                <td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row->sent_at ) ); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=speso-sms&tab=credits' ) ); ?>"><?php esc_html_e( 'View full history →', 'speso-sms' ); ?></a></p>
    <?php endif; ?>
</div>
