<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap speso-wrap">
    <div class="speso-header">
        <div class="speso-logo">
            <span class="speso-logo-icon">✉</span>
            <h1>Speso SMS</h1>
        </div>
        <div class="speso-balance-badge" id="speso-balance-display">
            <span class="dashicons dashicons-chart-area"></span>
            <span id="speso-balance-value"><?php esc_html_e( 'Loading...', 'speso-sms' ); ?></span>
            <span><?php esc_html_e( 'Credits', 'speso-sms' ); ?></span>
            <button type="button" class="speso-refresh-balance" id="speso-refresh-balance" title="<?php esc_attr_e( 'Refresh Balance', 'speso-sms' ); ?>">↻</button>
        </div>
    </div>

    <nav class="nav-tab-wrapper speso-tabs">
        <?php
        $tabs = array(
            'dashboard' => array( 'label' => __( 'Dashboard', 'speso-sms' ), 'icon' => '📊' ),
            'bulk-sms'  => array( 'label' => __( 'Bulk SMS', 'speso-sms' ),  'icon' => '📨' ),
            'credits'   => array( 'label' => __( 'Credits', 'speso-sms' ),   'icon' => '💳' ),
            'settings'  => array( 'label' => __( 'Settings', 'speso-sms' ),  'icon' => '⚙️' ),
        );
        foreach ( $tabs as $slug => $info ) :
            $active = ( $tab === $slug ) ? ' nav-tab-active' : '';
            $url    = admin_url( 'admin.php?page=speso-sms&tab=' . $slug );
        ?>
        <a href="<?php echo esc_url( $url ); ?>" class="nav-tab<?php echo esc_attr( $active ); ?>">
            <?php echo esc_html( $info['icon'] . ' ' . $info['label'] ); ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="speso-tab-content">
        <?php include $view; ?>
    </div>
</div>
