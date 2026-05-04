<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="speso-wrap wrap">
    <div class="speso-header">
        <span class="speso-logo">📱 SPESO</span>
        <h1>Bulk SMS</h1>
    </div>

    <?php if ( isset( $_GET['sent'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flash message set by our own redirect. ?>
        <div class="speso-notice speso-notice-success">
            ✅ <strong><?php echo absint( wp_unslash( $_GET['sent'] ) ); ?> messages</strong> sent successfully.
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['error'] ) && 'empty' === wp_unslash( $_GET['error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
        <div class="speso-notice speso-notice-error">
            ❌ Please select recipients and enter a message before sending.
        </div>
    <?php endif; ?>

    <div class="speso-grid-2">
        <!-- Compose Form -->
        <div class="speso-panel">
            <div class="speso-panel-header">✉️ Compose Bulk SMS</div>
            <div class="speso-panel-body">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <?php wp_nonce_field( 'speso_bulk_send' ); ?>
                    <input type="hidden" name="action" value="speso_send_bulk">
                    <input type="hidden" id="speso-recipients-hidden" name="recipients" value="">

                    <!-- Tab switcher -->
                    <div class="speso-tabs" style="margin-bottom:14px;">
                        <a href="#" class="speso-tab active" data-tab="customers">👥 From Customers</a>
                        <a href="#" class="speso-tab" data-tab="manual">✏️ Manual Entry</a>
                    </div>

                    <!-- Customers tab -->
                    <div id="speso-tab-customers">
                        <div class="speso-form-row">
                            <label>
                                <input type="checkbox" id="speso-select-all"> Select All Customers
                                &nbsp; <span id="speso-selected-count" style="color:#777; font-size:12px;">0 selected</span>
                            </label>
                        </div>
                        <div class="speso-recipient-list" id="speso-customer-list">
                            <p style="color:#777; font-size:13px; padding:8px;">Loading customers...</p>
                        </div>
                    </div>

                    <!-- Manual entry tab -->
                    <div id="speso-tab-manual" style="display:none;">
                        <div class="speso-form-row">
                            <label for="speso-manual-phones">Phone Numbers <span style="font-weight:400; color:#777">(one per line)</span></label>
                            <textarea id="speso-manual-phones" placeholder="+233544909090&#10;+233201234567&#10;+233209876543" style="min-height:120px; max-width:100%;"></textarea>
                            <div class="description">Enter each phone number on a new line in international format.</div>
                        </div>
                    </div>

                    <!-- Message -->
                    <div class="speso-form-row" style="margin-top:16px;">
                        <label for="speso-bulk-message">Message</label>
                        <textarea id="speso-bulk-message" name="message" required placeholder="Type your message here..."></textarea>
                        <div class="speso-char-counter">0 chars / 1 SMS</div>
                        <div class="description">Supports placeholders below. 160 chars = 1 SMS credit.</div>
                    </div>

                    <!-- Placeholder chips -->
                    <div class="speso-form-row">
                        <label>Insert Placeholder</label>
                        <div class="speso-placeholders">
                            <?php
                            $chips = [ '{name}', '{site_name}', '{site_url}' ];
                            foreach ( $chips as $chip ) :
                            ?>
                                <span class="speso-placeholder-chip" data-placeholder="<?php echo esc_attr( $chip ); ?>"><?php echo esc_html( $chip ); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="submit" class="speso-btn speso-btn-success">📤 Send Bulk SMS</button>
                </form>
            </div>
        </div>

        <!-- Send History -->
        <div class="speso-panel">
            <div class="speso-panel-header">📜 Bulk Send History</div>
            <div class="speso-panel-body" style="padding:0;">
                <?php if ( empty( $logs ) ) : ?>
                    <p style="padding:20px; color:#777; text-align:center;">No bulk SMS sent yet.</p>
                <?php else : ?>
                    <table class="speso-table">
                        <thead>
                            <tr>
                                <th>Phone</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Cost</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $logs as $log ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $log->phone ); ?></td>
                                    <td style="max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?php echo esc_attr( $log->message ); ?>">
                                        <?php echo esc_html( $log->message ); ?>
                                    </td>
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching
    document.querySelectorAll('.speso-tab[data-tab]').forEach(function(tab) {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            var target = this.dataset.tab;
            document.querySelectorAll('.speso-tab[data-tab]').forEach(function(t) { t.classList.remove('active'); });
            this.classList.add('active');
            document.getElementById('speso-tab-customers').style.display = (target === 'customers') ? '' : 'none';
            document.getElementById('speso-tab-manual').style.display     = (target === 'manual')    ? '' : 'none';
        });
    });
});
</script>
