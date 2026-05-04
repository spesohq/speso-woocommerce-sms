<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_Admin {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'admin_post_speso_save_settings', [ $this, 'save_settings' ] );
        add_action( 'admin_post_speso_send_bulk', [ $this, 'handle_bulk_send' ] );
        add_action( 'wp_ajax_speso_get_customers', [ $this, 'ajax_get_customers' ] );
        add_action( 'wp_ajax_speso_refresh_balance', [ $this, 'ajax_refresh_balance' ] );
    }

    public function register_menu() {
        add_menu_page(
            'Speso SMS',
            'Speso SMS',
            'manage_woocommerce',
            'speso-sms',
            [ $this, 'page_dashboard' ],
            'dashicons-smartphone',
            56
        );

        add_submenu_page( 'speso-sms', 'Dashboard',      'Dashboard',      'manage_woocommerce', 'speso-sms',           [ $this, 'page_dashboard' ] );
        add_submenu_page( 'speso-sms', 'Bulk SMS',       'Bulk SMS',       'manage_woocommerce', 'speso-sms-bulk',      [ $this, 'page_bulk' ] );
        add_submenu_page( 'speso-sms', 'SMS Credits',    'SMS Credits',    'manage_woocommerce', 'speso-sms-credits',   [ $this, 'page_credits' ] );
        add_submenu_page( 'speso-sms', 'Settings',       'Settings',       'manage_woocommerce', 'speso-sms-settings',  [ $this, 'page_settings' ] );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'speso-sms' ) === false ) return;

        wp_enqueue_script( 'chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js', [], '4.4.0', true );
        wp_enqueue_style(  'speso-admin', SPESO_SMS_PLUGIN_URL . 'admin/css/admin.css', [], SPESO_SMS_VERSION );
        wp_enqueue_script( 'speso-admin', SPESO_SMS_PLUGIN_URL . 'admin/js/admin.js', [ 'jquery', 'chart-js' ], SPESO_SMS_VERSION, true );

        wp_localize_script( 'speso-admin', 'spesoAdmin', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'speso_admin_nonce' ),
        ]);
    }

    // ── Dashboard ──────────────────────────────────────────────────────────
    public function page_dashboard() {
        $stats   = Speso_DB::get_stats();
        $api     = new Speso_API();
        $balance = $api->get_balance();
        $logs    = Speso_DB::get_logs( [ 'per_page' => 10 ] );

        $chart_labels = [];
        $chart_data   = [];
        if ( ! empty( $stats['by_day'] ) ) {
            foreach ( $stats['by_day'] as $row ) {
                $chart_labels[] = $row->day;
                $chart_data[]   = (int) $row->count;
            }
        }

        include SPESO_SMS_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    // ── Bulk SMS ───────────────────────────────────────────────────────────
    public function page_bulk() {
        $logs = Speso_DB::get_logs( [ 'type' => 'bulk', 'per_page' => 20 ] );
        include SPESO_SMS_PLUGIN_DIR . 'admin/views/bulk.php';
    }

    // ── Credits ────────────────────────────────────────────────────────────
    public function page_credits() {
        $api     = new Speso_API();
        $balance = $api->get_balance();
        $logs    = Speso_DB::get_logs( [ 'per_page' => 50 ] );
        $stats   = Speso_DB::get_stats();
        include SPESO_SMS_PLUGIN_DIR . 'admin/views/credits.php';
    }

    // ── Settings ──────────────────────────────────────────────────────────
    public function page_settings() {
        $notifications = new Speso_Notifications();
        include SPESO_SMS_PLUGIN_DIR . 'admin/views/settings.php';
    }

    // ── Save settings ─────────────────────────────────────────────────────
    public function save_settings() {
        check_admin_referer( 'speso_save_settings' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Unauthorized' );

        $text_fields = [
            'speso_sms_api_key',
            'speso_sms_sender_id',
        ];

        foreach ( $text_fields as $field ) {
            update_option( $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ?? '' ) ) );
        }

        // Checkbox toggles
        $toggles = [
            'speso_sms_enable_processing',
            'speso_sms_enable_completed',
            'speso_sms_enable_refunded',
            'speso_sms_enable_pending',
            'speso_sms_enable_on_hold',
            'speso_sms_enable_cancelled',
            'speso_sms_enable_registration',
            'speso_sms_otp_enabled',
        ];

        foreach ( $toggles as $toggle ) {
            update_option( $toggle, isset( $_POST[ $toggle ] ) ? 1 : 0 );
        }

        // Templates
        $templates = [
            'speso_sms_template_processing',
            'speso_sms_template_completed',
            'speso_sms_template_refunded',
            'speso_sms_template_pending',
            'speso_sms_template_on_hold',
            'speso_sms_template_cancelled',
            'speso_sms_template_registration',
        ];

        foreach ( $templates as $tpl ) {
            update_option( $tpl, sanitize_textarea_field( wp_unslash( $_POST[ $tpl ] ?? '' ) ) );
        }

        // Balance alert threshold
        update_option( 'speso_sms_balance_alert', floatval( wp_unslash( $_POST['speso_sms_balance_alert'] ?? 5 ) ) );

        wp_redirect( add_query_arg( [ 'page' => 'speso-sms-settings', 'saved' => '1' ], admin_url( 'admin.php' ) ) );
        exit;
    }

    // ── Bulk send handler ─────────────────────────────────────────────────
    public function handle_bulk_send() {
        check_admin_referer( 'speso_bulk_send' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( 'Unauthorized' );

        $phones  = array_filter( array_map( 'sanitize_text_field', explode( "\n", wp_unslash( $_POST['recipients'] ?? '' ) ) ) );
        $message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );

        if ( empty( $phones ) || empty( $message ) ) {
            wp_redirect( add_query_arg( [ 'page' => 'speso-sms-bulk', 'error' => 'empty' ], admin_url( 'admin.php' ) ) );
            exit;
        }

        $api     = new Speso_API();
        $results = $api->send_bulk_sms( $phones, $message );

        $sent = 0;
        foreach ( $results as $result ) {
            if ( ! is_wp_error( $result ) && ! empty( $result['data']['messages'] ) ) {
                foreach ( $result['data']['messages'] as $msg ) {
                    Speso_DB::log_sms( $msg['phone'], $message, $msg['status'], $msg['price'] ?? 0, 'bulk' );
                    $sent++;
                }
            }
        }

        wp_redirect( add_query_arg( [ 'page' => 'speso-sms-bulk', 'sent' => $sent ], admin_url( 'admin.php' ) ) );
        exit;
    }

    // ── AJAX: get customers list ──────────────────────────────────────────
    public function ajax_get_customers() {
        check_ajax_referer( 'speso_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Unauthorized.' );
        }

        $customers = get_users( [
            'role'   => 'customer',
            'fields' => [ 'ID', 'display_name' ],
            'number' => 500,
        ]);

        $data = [];
        foreach ( $customers as $c ) {
            $phone = get_user_meta( $c->ID, 'billing_phone', true );
            if ( $phone ) {
                $data[] = [ 'name' => $c->display_name, 'phone' => $phone ];
            }
        }

        wp_send_json_success( $data );
    }

    // ── AJAX: refresh balance ─────────────────────────────────────────────
    public function ajax_refresh_balance() {
        check_ajax_referer( 'speso_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Unauthorized.' );
        }

        $api     = new Speso_API();
        $balance = $api->get_balance();

        if ( is_wp_error( $balance ) ) {
            wp_send_json_error( $balance->get_error_message() );
        }

        wp_send_json_success( $balance );
    }
}
