<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Admin_Menu {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
    }

    public function add_menu_pages() {
        add_menu_page(
            __( 'NSOL Booking', 'nsol-booking' ),
            __( 'NSOL Booking', 'nsol-booking' ),
            'manage_options',
            'nsol-booking',
            array( $this, 'render_dashboard' ),
            'dashicons-calendar-alt',
            30
        );

        add_submenu_page(
            'nsol-booking',
            __( 'Dashboard', 'nsol-booking' ),
            __( 'Dashboard', 'nsol-booking' ),
            'manage_options',
            'nsol-booking',
            array( $this, 'render_dashboard' )
        );

        add_submenu_page(
            'nsol-booking',
            __( 'Calendar', 'nsol-booking' ),
            __( 'Calendar', 'nsol-booking' ),
            'manage_options',
            'nsol-booking-calendar',
            array( $this, 'render_calendar' )
        );

        add_submenu_page(
            'nsol-booking',
            __( 'Availability', 'nsol-booking' ),
            __( 'Availability', 'nsol-booking' ),
            'manage_options',
            'nsol-booking-availability',
            array( $this, 'render_availability' )
        );

        add_submenu_page(
            'nsol-booking',
            __( 'Settings', 'nsol-booking' ),
            __( 'Settings', 'nsol-booking' ),
            'manage_options',
            'nsol-booking-settings',
            array( $this, 'render_settings' )
        );

        add_submenu_page(
            'nsol-booking',
            __( 'Reports', 'nsol-booking' ),
            __( 'Reports', 'nsol-booking' ),
            'manage_options',
            'nsol-booking-reports',
            array( $this, 'render_reports' )
        );

        add_submenu_page(
            'nsol-booking',
            __( 'Email Templates', 'nsol-booking' ),
            __( 'Emails', 'nsol-booking' ),
            'manage_options',
            'nsol-booking-emails',
            array( $this, 'render_emails' )
        );

        add_submenu_page(
            'nsol-booking',
            __( 'Custom Fields', 'nsol-booking' ),
            __( 'Custom Fields', 'nsol-booking' ),
            'manage_options',
            'nsol-booking-fields',
            array( $this, 'render_custom_fields' )
        );

        add_submenu_page(
            'nsol-booking',
            __( 'Tools', 'nsol-booking' ),
            __( 'Tools', 'nsol-booking' ),
            'manage_options',
            'nsol-booking-tools',
            array( $this, 'render_tools' )
        );
    }

    public function render_dashboard() {
        $stats = $this->get_dashboard_stats();
        include NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/views/dashboard.php';
    }

    public function render_calendar() {
        include NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/views/calendar.php';
    }

    public function render_availability() {
        include NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/views/availability.php';
    }

    public function render_settings() {
        if ( isset( $_POST['submit'] ) ) {
            check_admin_referer( 'nsol_booking_settings' );
            $this->save_settings();
        }
        include NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/views/settings.php';
    }

    public function render_reports() {
        include NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/views/reports.php';
    }

    public function render_emails() {
        include NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/views/emails.php';
    }

    public function render_custom_fields() {
        include NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/views/custom-fields.php';
    }

    public function render_tools() {
        include NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/views/tools.php';
    }

    private function get_dashboard_stats() {
        global $wpdb;
        $table = $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS;

        return array(
            'total_bookings'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ),
            'pending'            => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'pending'" ),
            'approved'           => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'approved'" ),
            'completed'          => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'completed'" ),
            'cancelled'          => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'cancelled'" ),
            'today_bookings'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE DATE(start_date) = %s", current_time( 'Y-m-d' ) ) ),
            'total_revenue'      => (float) $wpdb->get_var( "SELECT SUM(total_amount) FROM $table WHERE status IN ('approved','completed')" ),
            'total_paid'         => (float) $wpdb->get_var( "SELECT SUM(paid_amount) FROM $table" ),
        );
    }

    private function save_settings() {
        $fields = array(
            'nsol_booking_auto_approve'     => 'sanitize_text_field',
            'nsol_booking_allow_cancel'     => 'sanitize_text_field',
            'nsol_booking_cancel_before'    => 'intval',
            'nsol_booking_currency'         => 'sanitize_text_field',
            'nsol_booking_price_format'     => 'sanitize_text_field',
            'nsol_booking_time_format'      => 'sanitize_text_field',
            'nsol_booking_date_format'      => 'sanitize_text_field',
            'nsol_booking_week_starts_on'   => 'sanitize_text_field',
            'nsol_booking_max_future_days'  => 'intval',
            'nsol_booking_min_time_before'  => 'intval',
            'nsol_booking_notify_admin'     => 'sanitize_text_field',
            'nsol_booking_notify_customer'  => 'sanitize_text_field',
            'nsol_booking_from_email'       => 'sanitize_email',
            'nsol_booking_from_name'        => 'sanitize_text_field',
            'nsol_booking_color_primary'    => 'sanitize_text_field',
            'nsol_booking_color_secondary'  => 'sanitize_text_field',
            'nsol_booking_color_accent'     => 'sanitize_text_field',
            'nsol_booking_color_background' => 'sanitize_text_field',
            'nsol_booking_color_text'       => 'sanitize_text_field',
            'nsol_booking_color_light_bg'   => 'sanitize_text_field',
        );

        foreach ( $fields as $key => $sanitize ) {
            if ( isset( $_POST[ $key ] ) ) {
                update_option( $key, call_user_func( $sanitize, $_POST[ $key ] ) );
            }
        }

        add_settings_error(
            'nsol_booking_messages',
            'nsol_booking_saved',
            __( 'Settings saved.', 'nsol-booking' ),
            'updated'
        );
    }
}
