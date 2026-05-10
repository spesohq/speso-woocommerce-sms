<?php if ( ! defined( 'ABSPATH' ) ) exit;
$stats = Speso_SMS_Log::get_stats();
$recent = Speso_SMS_Log::get_recent( 10 );
?>

<div class="speso-stat-cards">
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#4f46e5">📨</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['total_sent'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Total SMS Sent', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#0ea5e9">📅</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['sent_today'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Sent Today', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#10b981">📆</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['sent_this_month'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Sent This Month', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#f59e0b">⚠️</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['total_failed'] ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Failed SMS', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#8b5cf6">💳</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['credits_used'], 3 ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Credits Used (Total)', 'speso-sms' ); ?></div>
        </div>
    </div>
    <div class="speso-card speso-stat">
        <div class="speso-stat-icon" style="background:#ec4899">📊</div>
        <div class="speso-stat-body">
            <div class="speso-stat-value"><?php echo esc_html( number_format( $stats['credits_month'], 3 ) ); ?></div>
            <div class="speso-stat-label"><?php esc_html_e( 'Credits This Month', 'speso-sms' ); ?></div>
        </div>
    </div>
</div>

<div class="speso-row">
    <div class="speso-card speso-chart-wrap" style="flex:2">
        <h3><?php esc_html_e( 'SMS Activity (Last 14 Days)', 'speso-sms' ); ?></h3>
        <canvas id="speso-activity-chart" height="100"></canvas>
    </div>
    <div class="speso-card" style="flex:1">
        <h3><?php esc_html_e( 'Quick Actions', 'speso-sms' ); ?></h3>
        <ul class="speso-quick-links">
            <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=speso-sms&tab=bulk-sms' ) ); ?>" class="button button-primary">📨 <?php esc_html_e( 'Send Bulk SMS', 'speso-sms' ); ?></a></li>
            <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=speso-sms&tab=settings' ) ); ?>" class="button">⚙️ <?php esc_html_e( 'Configure Settings', 'speso-sms' ); ?></a></li>
            <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=speso-sms&tab=credits' ) ); ?>" class="button">💳 <?php esc_html_e( 'View Credits', 'speso-sms' ); ?></a></li>
            <li><a href="https://business.speso.co" target="_blank" class="button">🌐 <?php esc_html_e( 'Speso Dashboard', 'speso-sms' ); ?></a></li>
        </ul>
    </div>
</div>

<div class="speso-card">
    <h3><?php esc_html_e( 'Recent SMS Activity', 'speso-sms' ); ?></h3>
    <?php if ( empty( $recent ) ) : ?>
        <p class="speso-empty"><?php esc_html_e( 'No SMS have been sent yet.', 'speso-sms' ); ?></p>
    <?php else : ?>
    <table class="widefat striped speso-table">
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
                <td><?php echo esc_html( $row->reference ?: '—' ); ?></td>
                <td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row->sent_at ) ) ); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=speso-sms&tab=credits' ) ); ?>"><?php esc_html_e( 'View full history →', 'speso-sms' ); ?></a></p>
    <?php endif; ?>
</div>
