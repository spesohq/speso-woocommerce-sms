<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap speso-wrap">
    <div class="speso-header">
        <div class="speso-logo">
            <span class="speso-logo-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" fill="white" fill-opacity="0.9"/>
                </svg>
            </span>
            <h1>Speso SMS</h1>
        </div>
        <div class="speso-balance-badge" id="speso-balance-display">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            <span id="speso-balance-value"><?php esc_html_e( 'Loading...', 'speso-sms' ); ?></span>
            <span><?php esc_html_e( 'Credits', 'speso-sms' ); ?></span>
            <button type="button" class="speso-refresh-balance" id="speso-refresh-balance" title="<?php esc_attr_e( 'Refresh Balance', 'speso-sms' ); ?>">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            </button>
        </div>
    </div>

    <nav class="nav-tab-wrapper speso-tabs">
        <?php
        $tabs = array(
            'dashboard' => array( 'label' => __( 'Dashboard', 'speso-sms' ),  'icon' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>' ),
            'bulk-sms'  => array( 'label' => __( 'Bulk SMS', 'speso-sms' ),   'icon' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>' ),
            'credits'   => array( 'label' => __( 'Credits', 'speso-sms' ),    'icon' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>' ),
            'settings'  => array( 'label' => __( 'Settings', 'speso-sms' ),   'icon' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>' ),
        );
        foreach ( $tabs as $slug => $info ) :
            $active = ( $tab === $slug ) ? ' nav-tab-active' : '';
            $url    = admin_url( 'admin.php?page=speso-sms&tab=' . $slug );
        ?>
        <a href="<?php echo esc_url( $url ); ?>" class="nav-tab<?php echo esc_attr( $active ); ?>">
            <?php echo $info['icon']; ?>
            <?php echo esc_html( $info['label'] ); ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="speso-tab-content">
        <?php include $view; ?>
    </div>
</div>
