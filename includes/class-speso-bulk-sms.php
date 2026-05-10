<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_Bulk_SMS {

    private $api;

    public function __construct() {
        $this->api = new Speso_API();
    }

    public function get_customers( $search = '' ) {
        $args = array(
            'role'    => 'customer',
            'number'  => 200,
            'orderby' => 'display_name',
            'order'   => 'ASC',
        );
        if ( $search ) {
            $args['search']         = '*' . esc_attr( $search ) . '*';
            $args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
        }
        $users = get_users( $args );
        $customers = array();
        foreach ( $users as $user ) {
            $phone = get_user_meta( $user->ID, 'billing_phone', true );
            if ( empty( $phone ) ) continue;
            $customers[] = array(
                'id'    => $user->ID,
                'name'  => trim( get_user_meta( $user->ID, 'billing_first_name', true ) . ' ' . get_user_meta( $user->ID, 'billing_last_name', true ) ) ?: $user->display_name,
                'email' => $user->user_email,
                'phone' => $phone,
            );
        }
        return $customers;
    }

    /**
     * Send (or schedule) bulk SMS.
     *
     * @param array  $user_ids     WP user IDs.
     * @param array  $raw_phones   Raw phone numbers.
     * @param string $message      Message body.
     * @param string $scheduled_at ISO 8601 datetime, or empty for immediate.
     * @return array
     */
    public function send( $user_ids, $raw_phones, $message, $scheduled_at = '' ) {
        $phones = array_filter( $raw_phones );
        foreach ( $user_ids as $uid ) {
            $phone = get_user_meta( $uid, 'billing_phone', true );
            if ( $phone ) $phones[] = $phone;
        }
        $phones = array_values( array_unique( array_filter( $phones ) ) );

        if ( empty( $phones ) ) {
            return array( 'success' => false, 'message' => __( 'No valid phone numbers found.', 'speso-sms' ), 'count' => 0 );
        }

        $api_args = array();
        if ( $scheduled_at ) {
            $api_args['scheduled_at'] = $scheduled_at;
        }

        $result       = $this->api->send_bulk_sms( $phones, $message, $api_args );
        $is_scheduled = ! empty( $scheduled_at );
        $status       = is_wp_error( $result ) ? 'failed' : ( $is_scheduled ? 'scheduled' : 'sent' );

        // Build price map from response — round to 3dp
        $price_map = array();
        if ( ! is_wp_error( $result ) && isset( $result['data']['messages'] ) ) {
            foreach ( $result['data']['messages'] as $msg ) {
                if ( isset( $msg['phone'], $msg['price'] ) ) {
                    $price_map[ $msg['phone'] ] = round( floatval( $msg['price'] ), 3 );
                }
            }
        }

        foreach ( $phones as $phone ) {
            $fmt  = $this->api->format_phone( $phone );
            $cost = $price_map[ $fmt ] ?? 0.0;
            $ref  = $is_scheduled ? 'scheduled:' . $scheduled_at : 'bulk-send';
            Speso_SMS_Log::insert( $phone, $message, $status, 'bulk', $ref, $cost );
        }

        if ( is_wp_error( $result ) ) {
            return array( 'success' => false, 'message' => $result->get_error_message(), 'count' => count( $phones ) );
        }

        $total_cost = isset( $result['data']['total_cost'] )
            ? round( floatval( $result['data']['total_cost'] ), 3 )
            : null;
        $sent_count = isset( $result['data']['messages'] ) ? count( $result['data']['messages'] ) : count( $phones );

        if ( $is_scheduled ) {
            $notice = sprintf( __( 'SMS scheduled for %d recipients at %s.', 'speso-sms' ), $sent_count, $scheduled_at );
        } else {
            $notice = sprintf( __( 'SMS sent to %d recipients.', 'speso-sms' ), $sent_count );
        }
        if ( $total_cost !== null ) {
            $notice .= sprintf( __( ' Total cost: GHS %s.', 'speso-sms' ), number_format( $total_cost, 3 ) );
        }

        return array(
            'success'    => true,
            'scheduled'  => $is_scheduled,
            'message'    => $notice,
            'count'      => $sent_count,
            'total_cost' => $total_cost,
            'data'       => $result,
        );
    }

    public function get_history( $limit = 20 ) {
        return Speso_SMS_Log::get_recent( $limit, 0, 'bulk' );
    }
}
