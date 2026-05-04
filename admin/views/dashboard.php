<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="speso-wrap wrap">
    <div class="speso-header">
        <span class="speso-logo">📱 SPESO</span>
        <h1>SMS Dashboard</h1>
    </div>

    <?php
    $balance_val = '—';
    $balance_currency = '';
    if ( ! is_wp_error( $balance ) && isset( $balance['data'] ) ) {
        $balance_val      = number_format( (float) ( $balance['data']['balance'] ?? 0 ), 4 );
        $balance_currency = $balance['data']['currency'] ?? '';
    }

    $alert_threshold = (float) get_option( 'speso_sms_balance_alert', 5 );
    $balance_float   = (float) str_replace( ',', '', $balance_val );
    ?>

    <!-- Stat Cards -->
    <div class="speso-cards">
        <div class="speso-card">
            <div class="card-value"><?php echo esc_html( number_format( $stats['total'] ) ); ?></div>
            <div class="card-label">Total SMS Sent</div>
        </div>
        <div class="speso-card success">
            <div class="card-value"><?php echo esc_html( number_format( $stats['today'] ) ); ?></div>
            <div class="card-label">Sent Today</div>
        </div>
        <div class="speso-card">
            <div class="card-value"><?php echo esc_html( number_format( $stats['this_month'] ) ); ?></div>
            <div class="card-label">This Month</div>
        </div>
        <div class="speso-card <?php echo ( $balance_float > 0 && $balance_float < $alert_threshold ) ? 'warning' : ''; ?>">
            <div class="card-value" id="speso-balance-value"><?php echo esc_html( $balance_val ); ?></div>
            <div class="card-label">Credit Balance <?php echo esc_html( $balance_currency ); ?></div>
        </div>
        <div class="speso-card">
            <div class="card-value"><?php echo esc_html( number_format( (float) $stats['total_cost'], 3 ) ); ?></div>
            <div class="card-label">Total Spent</div>
        </div>
    </div>

    <?php if ( $balance_float > 0 && $balance_float < $alert_threshold && $balance_val !== '—' ) : ?>
        <div class="speso-notice speso-notice-error">
            ⚠️ <strong>Low balance warning:</strong> Your SMS credit balance is below <?php echo esc_html( $alert_threshold ); ?>. Top up at <a href="https://business.speso.co" target="_blank">business.speso.co</a>
        </div>
    <?php endif; ?>

    <div class="speso-grid-2">
        <!-- Activity Chart -->
        <div class="speso-panel">
            <div class="speso-panel-header">
                📊 SMS Activity (Last 30 Days)
            </div>
            <div class="speso-panel-body">
                <div class="speso-chart-wrap">
                    <canvas id="speso-activity-chart"></canvas>
                </div>
            </div>
        </div>

        <!-- Type Breakdown -->
        <div class="speso-panel">
            <div class="speso-panel-header">🥧 SMS by Type</div>
            <div class="speso-panel-body">
                <div class="speso-chart-wrap">
                    <canvas id="speso-type-chart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Balance Card -->
    <div class="speso-panel">
        <div class="speso-panel-header">
            💳 Credit Balance
            <button id="speso-refresh-balance" class="speso-btn speso-btn-secondary" style="font-size:12px; padding:4px 10px;">↻ Refresh</button>
        </div>
        <div class="speso-panel-body">
            <div class="speso-balance-display">
                <div class="speso-balance-amount" id="speso-balance-value-large"><?php echo esc_html( $balance_val ); ?> <span style="font-size:18px; color:#777;"><?php echo esc_html( $balance_currency ); ?></span></div>
                <div class="speso-balance-label">Available credits in your Speso wallet</div>
                <?php if ( $balance_float < $alert_threshold && $balance_val !== '—' ) : ?>
                    <span class="speso-balance-alert">⚠️ Low Balance</span>
                <?php endif; ?>
                <br>
                <a href="https://business.speso.co/wallet" target="_blank" class="speso-btn speso-btn-primary" style="margin-top:16px; display:inline-flex;">Top Up Credits ↗</a>
            </div>
        </div>
    </div>

    <!-- Recent Activity Log -->
    <div class="speso-panel">
        <div class="speso-panel-header">
            📋 Recent SMS Activity
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=speso-sms-credits' ) ); ?>" class="speso-btn speso-btn-secondary" style="font-size:12px; padding:4px 10px;">View All</a>
        </div>
        <div class="speso-panel-body" style="padding:0;">
            <?php if ( empty( $logs ) ) : ?>
                <p style="padding:20px; color:#777; text-align:center;">No SMS sent yet. Configure your settings and start notifying customers!</p>
            <?php else : ?>
                <table class="speso-table">
                    <thead>
                        <tr>
                            <th>Phone</th>
                            <th>Message</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Cost</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $logs as $log ) : ?>
                            <tr>
                                <td><?php echo esc_html( $log->phone ); ?></td>
                                <td style="max-width:280px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?php echo esc_attr( $log->message ); ?>">
                                    <?php echo esc_html( $log->message ); ?>
                                </td>
                                <td><span class="speso-badge badge-<?php echo esc_attr( strpos( $log->type, 'order_' ) === 0 ? 'sent' : $log->type ); ?>"><?php echo esc_html( str_replace( '_', ' ', $log->type ) ); ?></span></td>
                                <td><span class="speso-badge badge-<?php echo esc_attr( $log->status ); ?>"><?php echo esc_html( ucfirst( $log->status ) ); ?></span></td>
                                <td><?php echo esc_html( number_format( (float) $log->cost, 4 ) ); ?></td>
                                <td style="white-space:nowrap; color:#777;"><?php echo esc_html( gmdate( 'M j, H:i', strtotime( $log->created_at ) ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var labels = <?php echo wp_json_encode( $chart_labels ); ?>;
    var data   = <?php echo wp_json_encode( $chart_data ); ?>;
    spesoInitChart(labels, data);

    var typeLabels = [];
    var typeData   = [];
    <?php if ( ! empty( $stats['by_type'] ) ) : ?>
        <?php foreach ( $stats['by_type'] as $row ) : ?>
            typeLabels.push('<?php echo esc_js( str_replace( '_', ' ', ucfirst( $row->type ) ) ); ?>');
            typeData.push(<?php echo (int) $row->count; ?>);
        <?php endforeach; ?>
    <?php endif; ?>
    spesoInitDonut(typeLabels, typeData);
});
</script>
