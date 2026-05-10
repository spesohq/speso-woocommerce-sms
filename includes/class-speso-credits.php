<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_Credits {

    const TABLE_NAME    = 'speso_credit_transactions';
    const CACHE_KEY     = 'speso_sms_balance';
    const CACHE_EXPIRY  = 300; // 5 minutes

    private $api;

    public function __construct() {
        $this->api = new Speso_API();
    }

    public static function create_table() {
        global $wpdb;
        $table   = $wpdb->prefix . self::TABLE_NAME;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            type        VARCHAR(20) NOT NULL DEFAULT 'debit',
            amount      DECIMAL(10,3) NOT NULL DEFAULT 0,
            balance     DECIMAL(10,3) NOT NULL DEFAULT 0,
            description VARCHAR(255) DEFAULT '',
            reference   VARCHAR(100) DEFAULT '',
            created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY type (type),
            KEY created_at (created_at)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Fetch live balance from Speso API.
     * Delegates to Speso_API::get_balance() which calls GET /wallet.
     *
     * Expected Speso wallet response:
     * { success: true, data: { balance: 12.34, currency: "GHS", ... } }
     *
     * @param bool $force Skip transient cache.
     * @return float|WP_Error
     */
    public function get_balance( $force = false ) {
        $balance = $this->api->get_balance( $force );

        if ( is_wp_error( $balance ) ) return $balance;

        // Check for low balance alert
        $threshold = floatval( get_option( 'speso_sms_low_credit_threshold', 50 ) );
        if ( $balance <= $threshold ) {
            $this->trigger_low_balance_alert( $balance );
        }

        return $balance;
    }

    /**
     * Log a credit transaction locally.
     *
     * @param string $type    credit|debit
     * @param float  $amount
     * @param float  $balance Running balance after transaction.
     * @param string $description
     * @param string $reference
     */
    public static function log_transaction( $type, $amount, $balance, $description = '', $reference = '' ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $wpdb->insert(
            $table,
            array(
                'type'        => sanitize_text_field( $type ),
                'amount'      => floatval( $amount ),
                'balance'     => floatval( $balance ),
                'description' => sanitize_text_field( $description ),
                'reference'   => sanitize_text_field( $reference ),
                'created_at'  => current_time( 'mysql' ),
            ),
            array( '%s', '%f', '%f', '%s', '%s', '%s' )
        );
    }

    /**
     * Get local transaction history.
     *
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public static function get_transactions( $limit = 20, $offset = 0 ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
                $limit, $offset
            )
        );
    }

    /**
     * Get transaction count.
     *
     * @return int
     */
    public static function get_count() {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
    }

    /**
     * Trigger a low balance admin email alert.
     *
     * @param float $balance
     */
    private function trigger_low_balance_alert( $balance ) {
        $option_key = 'speso_low_balance_alerted_' . floor( $balance );
        if ( get_transient( $option_key ) ) return; // Don't spam

        set_transient( $option_key, 1, HOUR_IN_SECONDS * 6 );

        $admin_email = get_option( 'admin_email' );
        $subject     = sprintf( __( '[%s] Speso SMS Credits Low', 'speso-sms' ), get_bloginfo( 'name' ) );
        $message     = sprintf(
            __( "Your Speso SMS credit balance is low.\n\nCurrent balance: %s credits\nThreshold: %s credits\n\nPlease top up your Speso account to continue sending SMS notifications.\n\nLogin to Speso: https://business.speso.co", 'speso-sms' ),
            number_format( $balance, 3 ),
            get_option( 'speso_sms_low_credit_threshold', 50 )
        );

        wp_mail( $admin_email, $subject, $message );
    }

    /**
     * Get credit usage summary.
     *
     * @return array
     */
    public static function get_usage_summary() {
        global $wpdb;
        $log_table  = $wpdb->prefix . Speso_SMS_Log::TABLE_NAME;
        $month_start = current_time( 'Y-m' ) . '-01';

        return array(
            'total_credits_used'   => (float) $wpdb->get_var( "SELECT SUM(credits_used) FROM {$log_table} WHERE status='sent'" ),
            'credits_used_month'   => (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(credits_used) FROM {$log_table} WHERE sent_at >= %s AND status='sent'", $month_start ) ),
            'sms_sent_total'       => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$log_table} WHERE status='sent'" ),
            'sms_sent_month'       => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$log_table} WHERE sent_at >= %s AND status='sent'", $month_start ) ),
        );
    }
}
