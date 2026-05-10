<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_SMS_Log {

    const TABLE_NAME = 'speso_sms_log';

    public static function create_table() {
        global $wpdb;
        $table   = $wpdb->prefix . self::TABLE_NAME;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            recipient   VARCHAR(20) NOT NULL,
            message     TEXT NOT NULL,
            status      VARCHAR(20) NOT NULL DEFAULT 'sent',
            type        VARCHAR(40) NOT NULL DEFAULT 'notification',
            reference   VARCHAR(100) DEFAULT NULL,
            credits_used DECIMAL(10,3) DEFAULT 0,
            sent_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY recipient (recipient),
            KEY status (status),
            KEY sent_at (sent_at)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Insert a log entry.
     *
     * @param string $recipient
     * @param string $message
     * @param string $status    sent|failed|pending
     * @param string $type      notification|bulk|otp|registration
     * @param string $reference Order ID or other reference
     * @param float  $credits
     * @return int|false Inserted row ID or false on failure.
     */
    public static function insert( $recipient, $message, $status = 'sent', $type = 'notification', $reference = '', $credits = 1.0 ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $result = $wpdb->insert(
            $table,
            array(
                'recipient'    => sanitize_text_field( $recipient ),
                'message'      => sanitize_textarea_field( $message ),
                'status'       => sanitize_text_field( $status ),
                'type'         => sanitize_text_field( $type ),
                'reference'    => sanitize_text_field( $reference ),
                'credits_used' => floatval( $credits ),
                'sent_at'      => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%f', '%s' )
        );

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Get recent log entries.
     *
     * @param int    $limit
     * @param int    $offset
     * @param string $type   Optional filter by type.
     * @return array
     */
    public static function get_recent( $limit = 20, $offset = 0, $type = '' ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        if ( $type ) {
            return $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table} WHERE type = %s ORDER BY sent_at DESC LIMIT %d OFFSET %d",
                    $type, $limit, $offset
                )
            );
        }

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} ORDER BY sent_at DESC LIMIT %d OFFSET %d",
                $limit, $offset
            )
        );
    }

    /**
     * Get statistics for the dashboard.
     *
     * @return array
     */
    public static function get_stats() {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $today       = current_time( 'Y-m-d' );
        $month_start = current_time( 'Y-m' ) . '-01';

        return array(
            'total_sent'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'sent'" ),
            'total_failed'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'failed'" ),
            'sent_today'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE DATE(sent_at) = %s AND status = 'sent'", $today ) ),
            'sent_this_month'=> (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE sent_at >= %s AND status = 'sent'", $month_start ) ),
            'credits_used'   => (float) $wpdb->get_var( "SELECT SUM(credits_used) FROM {$table} WHERE status = 'sent'" ),
            'credits_month'  => (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(credits_used) FROM {$table} WHERE sent_at >= %s AND status = 'sent'", $month_start ) ),
        );
    }

    /**
     * Get daily counts for the past N days (for charting).
     *
     * @param int $days
     * @return array
     */
    public static function get_daily_counts( $days = 14 ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DATE(sent_at) AS day, COUNT(*) AS total, SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) AS failed
                 FROM {$table}
                 WHERE sent_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                 GROUP BY DATE(sent_at)
                 ORDER BY day ASC",
                $days
            )
        );

        return $results;
    }

    /**
     * Get total count.
     *
     * @return int
     */
    public static function get_count() {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
    }
}
