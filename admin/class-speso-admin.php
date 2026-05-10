<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_Admin {

    public function __construct() {
        add_action( 'admin_menu',            array( $this, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_post_speso_save_settings',  array( $this, 'save_settings' ) );
        add_action( 'admin_post_speso_send_bulk',      array( $this, 'handle_bulk_send' ) );
        add_action( 'wp_ajax_speso_get_balance',       array( $this, 'ajax_get_balance' ) );
        add_action( 'wp_ajax_speso_test_connection',   array( $this, 'ajax_test_connection' ) );
        add_action( 'wp_ajax_speso_get_customers',     array( $this, 'ajax_get_customers' ) );
    }

    public function register_menu() {
        add_menu_page(
            __( 'Speso SMS', 'speso-sms' ),
            __( 'Speso SMS', 'speso-sms' ),
            'manage_woocommerce',
            'speso-sms',
            array( $this, 'render_page' ),
            'dashicons-phone',
            56
        );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'speso-sms' ) === false ) return;

        wp_enqueue_style(
            'speso-sms-admin',
            SPESO_SMS_URL . 'assets/css/admin.css',
            array(),
            SPESO_SMS_VERSION
        );

        wp_enqueue_script(
            'chart-js',
            'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
            array(),
            '4.4.0',
            true
        );

        wp_enqueue_script(
            'speso-sms-admin',
            SPESO_SMS_URL . 'assets/js/admin.js',
            array( 'jquery', 'chart-js' ),
            SPESO_SMS_VERSION,
            true
        );

        $stats     = Speso_SMS_Log::get_stats();
        $daily     = Speso_SMS_Log::get_daily_counts( 14 );
        $days      = array();
        $counts    = array();

        foreach ( $daily as $row ) {
            $days[]   = $row->day;
            $counts[] = (int) $row->total;
        }

        wp_localize_script( 'speso-sms-admin', 'spesoAdmin', array(
            'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'speso_admin_nonce' ),
            'chartDays'   => $days,
            'chartCounts' => $counts,
            'stats'       => $stats,
            'i18n'        => array(
                'refreshing'  => __( 'Refreshing...', 'speso-sms' ),
                'noCustomers' => __( 'No customers with phone numbers found.', 'speso-sms' ),
                'selectAll'   => __( 'Select All', 'speso-sms' ),
                'deselectAll' => __( 'Deselect All', 'speso-sms' ),
            ),
        ) );
    }

    public function render_page() {
        $tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'dashboard';
        $allowed_tabs = array( 'dashboard', 'bulk-sms', 'credits', 'settings' );
        if ( ! in_array( $tab, $allowed_tabs, true ) ) $tab = 'dashboard';

        $view = SPESO_SMS_DIR . 'admin/views/tab-' . $tab . '.php';
        if ( ! file_exists( $view ) ) $view = SPESO_SMS_DIR . 'admin/views/tab-dashboard.php';

        include SPESO_SMS_DIR . 'admin/views/page-wrap.php';
    }

    public function save_settings() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Unauthorized.', 'speso-sms' ) );
        check_admin_referer( 'speso_save_settings' );

        $text_fields = array(
            'speso_sms_api_key', 'speso_sms_sender_id', 'speso_sms_api_base',
            'speso_sms_tpl_processing', 'speso_sms_tpl_completed', 'speso_sms_tpl_refunded',
            'speso_sms_tpl_pending', 'speso_sms_tpl_on-hold', 'speso_sms_tpl_cancelled',
            'speso_sms_tpl_registration',
        );

        foreach ( $text_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_option( $field, sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) );
            }
        }

        $number_fields = array( 'speso_sms_low_credit_threshold' );
        foreach ( $number_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_option( $field, absint( $_POST[ $field ] ) );
            }
        }

        $toggle_fields = array(
            'speso_sms_enable_registration', 'speso_sms_enable_otp',
            'speso_sms_trigger_processing', 'speso_sms_trigger_completed',
            'speso_sms_trigger_refunded', 'speso_sms_trigger_pending',
            'speso_sms_trigger_on-hold', 'speso_sms_trigger_cancelled',
        );

        foreach ( $toggle_fields as $field ) {
            update_option( $field, isset( $_POST[ $field ] ) ? 'yes' : 'no' );
        }

        wp_safe_redirect( add_query_arg( array( 'page' => 'speso-sms', 'tab' => 'settings', 'saved' => '1' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public function handle_bulk_send() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_die( esc_html__( 'Unauthorized.', 'speso-sms' ) );
        check_admin_referer( 'speso_bulk_send' );

        $user_ids     = isset( $_POST['speso_recipients'] ) ? array_map( 'absint', (array) $_POST['speso_recipients'] ) : array();
        $raw_phones   = isset( $_POST['speso_custom_phones'] ) ? array_filter( array_map( 'sanitize_text_field', explode( "\n", wp_unslash( $_POST['speso_custom_phones'] ) ) ) ) : array();
        $message      = isset( $_POST['speso_bulk_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['speso_bulk_message'] ) ) : '';
        $scheduled_at = isset( $_POST['speso_scheduled_at'] ) ? sanitize_text_field( wp_unslash( $_POST['speso_scheduled_at'] ) ) : '';

        // Convert local datetime-local input (YYYY-MM-DDTHH:MM) to ISO 8601
        if ( $scheduled_at ) {
            // Ensure seconds are included
            if ( strlen( $scheduled_at ) === 16 ) {
                $scheduled_at .= ':00';
            }
        }

        $bulk   = new Speso_Bulk_SMS();
        $result = $bulk->send( $user_ids, $raw_phones, $message, $scheduled_at );

        $query = array( 'page' => 'speso-sms', 'tab' => 'bulk-sms' );
        $query['bulk_result']    = $result['success'] ? ( ! empty( $result['scheduled'] ) ? 'scheduled' : 'success' ) : 'error';
        $query['bulk_count']     = $result['count'] ?? 0;
        if ( ! empty( $result['total_cost'] ) ) {
            $query['bulk_cost']  = number_format( $result['total_cost'], 3 );
        }

        wp_safe_redirect( add_query_arg( $query, admin_url( 'admin.php' ) ) );
        exit;
    }

    public function ajax_get_balance() {
        check_ajax_referer( 'speso_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        $credits = new Speso_Credits();
        $balance = $credits->get_balance( true );

        if ( is_wp_error( $balance ) ) {
            wp_send_json_error( array( 'message' => $balance->get_error_message() ) );
        }

        wp_send_json_success( array( 'balance' => $balance ) );
    }

    public function ajax_test_connection() {
        check_ajax_referer( 'speso_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        $api    = new Speso_API();
        $result = $api->test_connection();

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'message' => __( 'Connection successful! API is working.', 'speso-sms' ) ) );
    }

    public function ajax_get_customers() {
        check_ajax_referer( 'speso_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) wp_send_json_error();

        $search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
        $bulk   = new Speso_Bulk_SMS();
        wp_send_json_success( $bulk->get_customers( $search ) );
    }
}
