<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="speso-wrap wrap">
    <div class="speso-header">
        <span class="speso-logo">📱 SPESO</span>
        <h1>SMS Credits</h1>
    </div>

    <?php
    $balance_val      = '—';
    $balance_currency = '';
    if ( ! is_wp_error( $balance ) && isset( $balance['data'] ) ) {
        $balance_val      = number_format( (float) ( $balance['data']['balance'] ?? 0 ), 4 );
        $balance_currency = $balance['data']['currency'] ?? '';
    }
    $alert_threshold = (float) get_option( 'speso_sms_balance_alert', 5 );
    $balance_float   = (float) str_replace( ',', '', $balance_val );
    ?>

    <div class="speso-grid-3">
        <!-- Balance -->
        <div class="speso-panel">
            <div class="speso-panel-header">💳 Current Balance
                <button id="speso-refresh-balance" class="speso-btn speso-btn-secondary" style="font-size:11px; padding:3px 8px;">↻</button>
            </div>
            <div class="speso-balance-display" style="padding:16px;">
                <div class="speso-balance-amount" style="font-size:36px;" id="speso-balance-value">
                    <?php echo esc_html( $balance_val ); ?>
                </div>
                <div class="speso-balance-label"><?php echo esc_html( $balance_currency ); ?> credits</div>
                <?php if ( $balance_float < $alert_threshold && $balance_val !== '—' ) : ?>
                    <span class="speso-balance-alert">⚠️ Low Balance</span>
                <?php endif; ?>
            </div>
            <div style="padding:0 16px 16px; text-align:center;">
                <a href="https://business.speso.co/wallet" target="_blank" class="speso-btn speso-btn-primary">Top Up ↗</a>
            </div>
        </div>

        <!-- Usage this month -->
        <div class="speso-card" style="border-radius:8px; display:flex; flex-direction:column; justify-content:center;">
            <div class="card-value"><?php echo esc_html( number_format( $stats['this_month'] ) ); ?></div>
            <div class="card-label">SMS This Month</div>
        </div>

        <!-- Total spend -->
        <div class="speso-card" style="border-radius:8px; display:flex; flex-direction:column; justify-content:center;">
            <div class="card-value"><?php echo esc_html( number_format( (float) $stats['total_cost'], 3 ) ); ?></div>
            <div class="card-label">Total Spent (Credits)</div>
        </div>
    </div>

    <!-- Full transaction log -->
    <div class="speso-panel">
        <div class="speso-panel-header">📋 Usage History & Transaction Records</div>
        <div class="speso-panel-body" style="padding:0;">
            <?php if ( empty( $logs ) ) : ?>
                <p style="padding:20px; color:#777; text-align:center;">No transactions recorded yet.</p>
            <?php else : ?>
                <table class="speso-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Phone</th>
                            <th>Message</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Credit Cost</th>
                            <th>Order</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $logs as $log ) :
                            $type_label = str_replace( [ 'order_', '_' ], [ '', ' ' ], $log->type );
                        ?>
                            <tr>
                                <td style="color:#999;"><?php echo absint( $log->id ); ?></td>
                                <td><?php echo esc_html( $log->phone ); ?></td>
                                <td style="max-width:250px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?php echo esc_attr( $log->message ); ?>">
                                    <?php echo esc_html( $log->message ); ?>
                                </td>
                                <td>
                                    <span class="speso-badge badge-<?php echo esc_attr( $log->type === 'bulk' ? 'bulk' : ( $log->type === 'otp' ? 'otp' : 'sent' ) ); ?>">
                                        <?php echo esc_html( ucwords( $type_label ) ); ?>
                                    </span>
                                </td>
                                <td><span class="speso-badge badge-<?php echo esc_attr( $log->status ); ?>"><?php echo esc_html( ucfirst( $log->status ) ); ?></span></td>
                                <td><?php echo esc_html( number_format( (float) $log->cost, 4 ) ); ?></td>
                                <td>
                                    <?php if ( $log->order_id ) : ?>
                                        <a href="<?php echo esc_url( get_edit_post_link( $log->order_id ) ); ?>">#<?php echo absint( $log->order_id ); ?></a>
                                    <?php else : ?>
                                        <span style="color:#ccc;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap; color:#777;"><?php echo esc_html( gmdate( 'M j Y, H:i', strtotime( $log->created_at ) ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" style="padding:10px 12px; font-weight:600; color:#333;">Total</td>
                            <td style="padding:10px 12px; font-weight:700; color:#0073aa;"><?php echo esc_html( number_format( (float) $stats['total_cost'], 4 ) ); ?></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
