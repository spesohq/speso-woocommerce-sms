<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Speso_Credits {

    /**
     * Get the SMS balance in GHS, and email the shop when it is low.
     *
     * @param bool $force Skip the cache.
     * @return float|WP_Error
     */
    public function get_balance( $force = false ) {
        $balance = ( new Speso_API() )->get_balance( $force );

        if ( ! is_wp_error( $balance ) && $balance <= (float) get_option( 'speso_sms_low_credit_threshold', 50 ) ) {
            $this->send_low_balance_email( $balance );
        }

        return $balance;
    }

    private function send_low_balance_email( $balance ) {
        if ( get_transient( 'speso_low_balance_alerted' ) ) return;

        set_transient( 'speso_low_balance_alerted', 1, 6 * HOUR_IN_SECONDS );

        /* translators: %s: site name */
        $subject = sprintf( __( '[%s] Your Speso SMS balance is low', 'speso-sms' ), speso_sms_site_name() );
        $message = sprintf(
            /* translators: %s: balance */
            __( "Your Speso SMS balance is GHS %s.\n\nTop up to keep sending SMS: https://business.speso.co", 'speso-sms' ),
            number_format( $balance, 2 )
        );

        wp_mail( get_option( 'admin_email' ), $subject, $message );
    }
}
