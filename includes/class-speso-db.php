<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_DB {

    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql_log = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}speso_sms_log (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            phone varchar(20) NOT NULL,
            message text NOT NULL,
            status varchar(20) DEFAULT 'pending',
            cost float DEFAULT 0,
            type varchar(50) DEFAULT 'notification',
            order_id bigint(20) DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY status (status),
            KEY type (type),
            KEY created_at (created_at)
        ) $charset_collate;";

        $sql_otp = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}speso_otp (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            phone varchar(20) NOT NULL,
            code varchar(10) NOT NULL,
            expires_at datetime NOT NULL,
            used tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY phone (phone)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql_log );
        dbDelta( $sql_otp );
    }

    public static function log_sms( $phone, $message, $status = 'pending', $cost = 0, $type = 'notification', $order_id = null ) {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'speso_sms_log',
            [
                'phone'    => sanitize_text_field( $phone ),
                'message'  => sanitize_textarea_field( $message ),
                'status'   => sanitize_key( $status ),
                'cost'     => floatval( $cost ),
                'type'     => sanitize_key( $type ),
                'order_id' => $order_id ? absint( $order_id ) : null,
            ],
            [ '%s', '%s', '%s', '%f', '%s', '%d' ]
        );
        return $wpdb->insert_id;
    }

    public static function get_logs( $args = [] ) {
        global $wpdb;
        $defaults = [
            'per_page'   => 20,
            'page'       => 1,
            'type'       => '',
            'status'     => '',
        ];
        $args   = wp_parse_args( $args, $defaults );
        $offset = ( $args['page'] - 1 ) * $args['per_page'];

        $where = '1=1';
        $vals  = [];

        if ( ! empty( $args['type'] ) ) {
            $where .= ' AND type = %s';
            $vals[] = $args['type'];
        }
        if ( ! empty( $args['status'] ) ) {
            $where .= ' AND status = %s';
            $vals[] = $args['status'];
        }

        $vals[] = $args['per_page'];
        $vals[] = $offset;

        $query = "SELECT * FROM {$wpdb->prefix}speso_sms_log WHERE $where ORDER BY created_at DESC LIMIT %d OFFSET %d";

        if ( ! empty( $vals ) ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            return $wpdb->get_results( $wpdb->prepare( $query, $vals ) );
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return $wpdb->get_results( $query );
    }

    public static function get_stats() {
        global $wpdb;
        // $wpdb->prefix is set by WordPress core and is not user-supplied; esc_sql is a belt-and-suspenders safeguard.
        $table = esc_sql( $wpdb->prefix . 'speso_sms_log' );

        return [
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name comes from $wpdb->prefix, not user input.
            'total'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" ),
            'today'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}` WHERE DATE(created_at) = CURDATE()" ),
            'this_month' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}` WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())" ),
            'total_cost' => (float) $wpdb->get_var( "SELECT SUM(cost) FROM `{$table}`" ),
            'by_day'     => $wpdb->get_results(
                "SELECT DATE(created_at) as day, COUNT(*) as count, SUM(cost) as cost
                 FROM `{$table}`
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                 GROUP BY DATE(created_at)
                 ORDER BY day ASC"
            ),
            'by_type'    => $wpdb->get_results(
                "SELECT type, COUNT(*) as count FROM `{$table}` GROUP BY type"
            ),
            // phpcs:enable
        ];
    }

    public static function save_otp( $phone, $code ) {
        global $wpdb;
        // Delete old OTPs for this phone
        $wpdb->delete( $wpdb->prefix . 'speso_otp', [ 'phone' => $phone ], [ '%s' ] );

        $wpdb->insert(
            $wpdb->prefix . 'speso_otp',
            [
                'phone'      => sanitize_text_field( $phone ),
                'code'       => sanitize_text_field( $code ),
                'expires_at' => gmdate( 'Y-m-d H:i:s', time() + 600 ), // 10 mins
            ],
            [ '%s', '%s', '%s' ]
        );
    }

    public static function verify_otp( $phone, $code ) {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}speso_otp WHERE phone = %s AND code = %s AND used = 0 AND expires_at > NOW()",
            $phone,
            $code
        ));

        if ( $row ) {
            $wpdb->update(
                $wpdb->prefix . 'speso_otp',
                [ 'used' => 1 ],
                [ 'id' => $row->id ],
                [ '%d' ],
                [ '%d' ]
            );
            return true;
        }

        return false;
    }
}
