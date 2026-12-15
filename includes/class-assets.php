<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Assets {

    public function __construct() {
        add_action( 'init', array( $this, 'register_assets' ) );
    }

    public function register_assets() {
        wp_register_style(
            'nsol-booking-admin',
            NSOL_BOOKING_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            NSOL_BOOKING_VERSION
        );

        wp_register_script(
            'nsol-booking-admin',
            NSOL_BOOKING_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery', 'jquery-ui-datepicker', 'jquery-ui-sortable' ),
            NSOL_BOOKING_VERSION,
            true
        );

        wp_register_style(
            'nsol-booking-frontend',
            NSOL_BOOKING_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            NSOL_BOOKING_VERSION
        );

        wp_register_script(
            'nsol-booking-frontend',
            NSOL_BOOKING_PLUGIN_URL . 'assets/js/frontend.js',
            array( 'jquery', 'jquery-ui-datepicker' ),
            NSOL_BOOKING_VERSION,
            true
        );
    }
}
