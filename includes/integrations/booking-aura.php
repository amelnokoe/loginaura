<?php
defined( 'ABSPATH' ) || exit;

/**
 * Bridge to Booking Aura: a link to the booking page under the login form, for people who came to book and do not
 * need an account. (Sending a signed-in customer to their bookings is Booking Aura's own bridge.)
 */
add_action( 'login_footer', static function () {
    if ( ! is_callable( [ '\BookingAura\Aura\Api', 'booking_page_url' ] ) ) {
        return;
    }
    $url = (string) \BookingAura\Aura\Api::booking_page_url();
    if ( '' === $url ) {
        return;
    }
    echo '<p class="loginaura-footer-custom loginaura-book-link"><a href="' . esc_url( $url ) . '">'
        . esc_html__( 'Make a booking without signing in', 'loginaura' ) . '</a></p>';
} );
