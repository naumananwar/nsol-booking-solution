<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Admin {

    public function __construct() {
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    public function enqueue_scripts( $hook ) {
        $screen = get_current_screen();
        if ( ! $screen || strpos( $screen->id, 'nsol' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'nsol-booking-admin',
            NSOL_BOOKING_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            NSOL_BOOKING_VERSION
        );

        wp_enqueue_script(
            'nsol-booking-admin',
            NSOL_BOOKING_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery', 'jquery-ui-datepicker' ),
            NSOL_BOOKING_VERSION,
            true
        );

        wp_localize_script( 'nsol-booking-admin', 'nsolBookingAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'nsol_booking_admin_nonce' ),
            'i18n'    => array(
                'confirmDelete' => __( 'Are you sure you want to delete this item?', 'nsol-booking' ),
                'saved'         => __( 'Settings saved successfully.', 'nsol-booking' ),
                'error'         => __( 'An error occurred.', 'nsol-booking' ),
            ),
        ) );

        wp_enqueue_style( 'jquery-ui-style', '//code.jquery.com/ui/1.13.2/themes/smoothness/jquery-ui.css', array(), '1.13.2' );
    }

    public function register_settings() {
        $settings = array(
            'nsol_booking_auto_approve',
            'nsol_booking_allow_cancel',
            'nsol_booking_cancel_before',
            'nsol_booking_currency',
            'nsol_booking_price_format',
            'nsol_booking_time_format',
            'nsol_booking_date_format',
            'nsol_booking_week_starts_on',
            'nsol_booking_max_future_days',
            'nsol_booking_min_time_before',
            'nsol_booking_notify_admin',
            'nsol_booking_notify_customer',
            'nsol_booking_from_email',
            'nsol_booking_from_name',
        );

        foreach ( $settings as $setting ) {
            register_setting( 'nsol_booking_settings', $setting );
        }
    }
}
