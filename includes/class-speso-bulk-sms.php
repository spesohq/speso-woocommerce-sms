<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_Bulk_SMS {

    const SCHEDULED_HOOK = 'speso_sms_send_scheduled';
    const BATCH_SIZE     = 500;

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
            $args['search']         = '*' . $search . '*';
            $args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
        }

        $customers = array();
        foreach ( get_users( $args ) as $user ) {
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
     * Send a bulk SMS now, or save it to be sent later.
     *
     * @param int[]    $user_ids
     * @param string[] $raw_phones
     * @param string   $message
     * @param string   $scheduled_at Date and time in the site's timezone, or empty to send now.
     * @return array{success: bool, message: string}
     */
    public function send( $user_ids, $raw_phones, $message, $scheduled_at = '' ) {
        $phones = $this->collect_phones( $user_ids, $raw_phones );

        if ( empty( $phones ) ) {
            return $this->failure( __( 'No valid phone numbers found.', 'speso-sms' ) );
        }

        $message = str_replace( '{site_name}', speso_sms_site_name(), trim( $message ) );

        if ( $message === '' ) {
            return $this->failure( __( 'Write a message first.', 'speso-sms' ) );
        }

        if ( preg_match( '/\{\w+\}/', $message, $matches ) ) {
            /* translators: %s: placeholder such as {customer_name} */
            return $this->failure( sprintf( __( '%s does not work in bulk SMS, so nothing was sent. Everyone gets the same message.', 'speso-sms' ), $matches[0] ) );
        }

        if ( $scheduled_at !== '' ) {
            return $this->schedule( $phones, $message, $scheduled_at );
        }

        return $this->deliver( $phones, $message );
    }

    /**
     * Send a saved SMS when its time comes. It is removed first, so it can never be sent twice.
     *
     * @param string $id
     */
    public static function send_scheduled( $id ) {
        $option = 'speso_sms_scheduled_' . $id;
        $job    = get_option( $option );

        if ( ! is_array( $job ) || ! delete_option( $option ) ) return;

        Speso_SMS_Log::delete_by_reference( $job['reference'] );
        ( new self() )->deliver( $job['phones'], $job['message'] );
    }

    public function get_history( $limit = 20 ) {
        return Speso_SMS_Log::get_recent( $limit, 'bulk' );
    }

    private function collect_phones( $user_ids, $raw_phones ) {
        $phones = $raw_phones;
        foreach ( $user_ids as $user_id ) {
            $phones[] = get_user_meta( $user_id, 'billing_phone', true );
        }

        $phones = array_map( array( $this->api, 'format_phone' ), array_filter( array_map( 'trim', $phones ) ) );

        return array_values( array_unique( $phones ) );
    }

    private function schedule( $phones, $message, $scheduled_at ) {
        $time = date_create_immutable( $scheduled_at, wp_timezone() );

        if ( ! $time || $time->getTimestamp() <= time() ) {
            return $this->failure( __( 'Choose a time in the future. Nothing was sent.', 'speso-sms' ) );
        }

        $id        = strtolower( wp_generate_password( 20, false ) );
        $reference = 'scheduled:' . $time->getTimestamp() . ':' . $id;

        add_option( 'speso_sms_scheduled_' . $id, compact( 'phones', 'message', 'reference' ), '', false );

        if ( ! as_schedule_single_action( $time->getTimestamp(), self::SCHEDULED_HOOK, array( $id ), 'speso-sms' ) ) {
            delete_option( 'speso_sms_scheduled_' . $id );
            return $this->failure( __( 'The SMS could not be scheduled. Please try again.', 'speso-sms' ) );
        }

        foreach ( $phones as $phone ) {
            Speso_SMS_Log::insert( $phone, $message, 'scheduled', 'bulk', $reference );
        }

        return array(
            'success' => true,
            /* translators: 1: number of recipients, 2: date and time */
            'message' => sprintf( __( 'SMS scheduled for %1$d recipients on %2$s.', 'speso-sms' ), count( $phones ), wp_date( 'd M Y H:i', $time->getTimestamp() ) ),
        );
    }

    private function deliver( $phones, $message ) {
        $sent  = 0;
        $cost  = 0.0;
        $error = '';

        foreach ( array_chunk( $phones, self::BATCH_SIZE ) as $batch ) {
            // After a failure the rest would fail too, such as when the balance runs out.
            $result = $error === '' ? $this->api->send_bulk_sms( $batch, $message ) : null;
            $failed = $result === null || is_wp_error( $result );

            if ( is_wp_error( $result ) ) {
                $error = $result->get_error_message();
            }

            if ( ! $failed ) {
                $sent += count( $batch );
                $cost += (float) ( $result['data']['total_cost'] ?? 0 );
            }

            $price = Speso_API::price( $failed ? new WP_Error() : $result );
            foreach ( $batch as $phone ) {
                Speso_SMS_Log::insert( $phone, $message, $failed ? 'failed' : 'sent', 'bulk', 'bulk-send', $price );
            }
        }

        if ( $error !== '' ) {
            /* translators: 1: number sent, 2: number of recipients, 3: reason */
            return $this->failure( sprintf( __( 'Sent to %1$d of %2$d recipients. Speso said: %3$s', 'speso-sms' ), $sent, count( $phones ), $error ) );
        }

        return array(
            'success' => true,
            /* translators: 1: number of recipients, 2: cost */
            'message' => sprintf( __( 'SMS sent to %1$d recipients. Cost: GHS %2$s.', 'speso-sms' ), $sent, number_format( $cost, 2 ) ),
        );
    }

    private function failure( $message ) {
        return array( 'success' => false, 'message' => $message );
    }
}
