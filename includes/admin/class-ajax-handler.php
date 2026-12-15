<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Admin_Ajax {

    public function __construct() {
        add_action( 'wp_ajax_nsol_save_availability', array( $this, 'save_availability' ) );
        add_action( 'wp_ajax_nsol_get_availability', array( $this, 'get_availability' ) );
        add_action( 'wp_ajax_nsol_delete_availability', array( $this, 'delete_availability' ) );
        add_action( 'wp_ajax_nsol_save_break', array( $this, 'save_break' ) );
        add_action( 'wp_ajax_nsol_get_breaks', array( $this, 'get_breaks' ) );
        add_action( 'wp_ajax_nsol_delete_break', array( $this, 'delete_break' ) );
        add_action( 'wp_ajax_nsol_save_day_off', array( $this, 'save_day_off' ) );
        add_action( 'wp_ajax_nsol_get_days_off', array( $this, 'get_days_off' ) );
        add_action( 'wp_ajax_nsol_delete_day_off', array( $this, 'delete_day_off' ) );
        add_action( 'wp_ajax_nsol_update_booking_status', array( $this, 'update_booking_status' ) );
        add_action( 'wp_ajax_nsol_export_bookings', array( $this, 'export_bookings' ) );
        add_action( 'wp_ajax_nsol_get_calendar_events', array( $this, 'get_calendar_events' ) );
        add_action( 'wp_ajax_nsol_save_custom_field', array( $this, 'save_custom_field' ) );
        add_action( 'wp_ajax_nsol_get_custom_fields', array( $this, 'get_custom_fields' ) );
        add_action( 'wp_ajax_nsol_delete_custom_field', array( $this, 'delete_custom_field' ) );
    }

    private function verify() {
        if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'nsol_booking_admin_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid nonce.', 'nsol-booking' ) ) );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'nsol-booking' ) ) );
        }
    }

    public function save_availability() {
        $this->verify();
        global $wpdb;
        $data = wp_unslash( $_POST['data'] ?? array() );
        $result = $wpdb->replace(
            $wpdb->prefix . NSOL_BOOKING_TABLE_AVAILABILITY,
            array(
                'id'           => intval( $data['id'] ?? 0 ),
                'staff_id'     => intval( $data['staff_id'] ?? 0 ),
                'service_id'   => intval( $data['service_id'] ?? 0 ),
                'day_of_week'  => intval( $data['day_of_week'] ?? 0 ),
                'start_time'   => sanitize_text_field( $data['start_time'] ?? '' ),
                'end_time'     => sanitize_text_field( $data['end_time'] ?? '' ),
                'slot_duration' => intval( $data['slot_duration'] ?? 30 ),
                'max_bookings' => intval( $data['max_bookings'] ?? 1 ),
            ),
            array( '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%d' )
        );

        if ( false !== $result ) {
            wp_send_json_success( array( 'message' => __( 'Availability saved.', 'nsol-booking' ) ) );
        }
        wp_send_json_error( array( 'message' => __( 'Could not save availability.', 'nsol-booking' ) ) );
    }

    public function get_availability() {
        $this->verify();
        global $wpdb;
        $staff_id = intval( $_GET['staff_id'] ?? 0 );
        $where = $staff_id ? $wpdb->prepare( 'WHERE staff_id = %d', $staff_id ) : '';
        $results = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_AVAILABILITY . " $where ORDER BY day_of_week, start_time" );
        wp_send_json_success( $results );
    }

    public function delete_availability() {
        $this->verify();
        global $wpdb;
        $id = intval( $_POST['id'] ?? 0 );
        $wpdb->delete( $wpdb->prefix . NSOL_BOOKING_TABLE_AVAILABILITY, array( 'id' => $id ), array( '%d' ) );
        wp_send_json_success( array( 'message' => __( 'Deleted.', 'nsol-booking' ) ) );
    }

    public function save_break() {
        $this->verify();
        global $wpdb;
        $data = wp_unslash( $_POST['data'] ?? array() );
        $wpdb->replace(
            $wpdb->prefix . NSOL_BOOKING_TABLE_BREAKS,
            array(
                'id'            => intval( $data['id'] ?? 0 ),
                'staff_id'      => intval( $data['staff_id'] ?? 0 ),
                'day_of_week'   => intval( $data['day_of_week'] ?? 0 ),
                'start_time'    => sanitize_text_field( $data['start_time'] ?? '' ),
                'end_time'      => sanitize_text_field( $data['end_time'] ?? '' ),
                'specific_date' => sanitize_text_field( $data['specific_date'] ?? '' ),
            ),
            array( '%d', '%d', '%d', '%s', '%s', '%s' )
        );
        wp_send_json_success( array( 'message' => __( 'Break saved.', 'nsol-booking' ) ) );
    }

    public function get_breaks() {
        $this->verify();
        global $wpdb;
        $staff_id = intval( $_GET['staff_id'] ?? 0 );
        $where = $staff_id ? $wpdb->prepare( 'WHERE staff_id = %d', $staff_id ) : '';
        $results = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BREAKS . " $where ORDER BY specific_date, day_of_week, start_time" );
        wp_send_json_success( $results );
    }

    public function delete_break() {
        $this->verify();
        global $wpdb;
        $id = intval( $_POST['id'] ?? 0 );
        $wpdb->delete( $wpdb->prefix . NSOL_BOOKING_TABLE_BREAKS, array( 'id' => $id ), array( '%d' ) );
        wp_send_json_success( array( 'message' => __( 'Deleted.', 'nsol-booking' ) ) );
    }

    public function save_day_off() {
        $this->verify();
        global $wpdb;
        $data = wp_unslash( $_POST['data'] ?? array() );
        $wpdb->replace(
            $wpdb->prefix . NSOL_BOOKING_TABLE_DAYS_OFF,
            array(
                'id'                 => intval( $data['id'] ?? 0 ),
                'staff_id'           => intval( $data['staff_id'] ?? 0 ),
                'title'              => sanitize_text_field( $data['title'] ?? '' ),
                'date_from'          => sanitize_text_field( $data['date_from'] ?? '' ),
                'date_to'            => sanitize_text_field( $data['date_to'] ?? '' ),
                'is_recurring_yearly' => intval( $data['is_recurring_yearly'] ?? 0 ),
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%d' )
        );
        wp_send_json_success( array( 'message' => __( 'Day off saved.', 'nsol-booking' ) ) );
    }

    public function get_days_off() {
        $this->verify();
        global $wpdb;
        $staff_id = intval( $_GET['staff_id'] ?? 0 );
        $where = $staff_id ? $wpdb->prepare( 'WHERE staff_id = %d', $staff_id ) : '';
        $results = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_DAYS_OFF . " $where ORDER BY date_from DESC" );
        wp_send_json_success( $results );
    }

    public function delete_day_off() {
        $this->verify();
        global $wpdb;
        $id = intval( $_POST['id'] ?? 0 );
        $wpdb->delete( $wpdb->prefix . NSOL_BOOKING_TABLE_DAYS_OFF, array( 'id' => $id ), array( '%d' ) );
        wp_send_json_success( array( 'message' => __( 'Deleted.', 'nsol-booking' ) ) );
    }

    public function update_booking_status() {
        $this->verify();
        $booking_id = intval( $_POST['booking_id'] ?? 0 );
        $status     = sanitize_text_field( $_POST['status'] ?? '' );
        global $wpdb;
        $updated = $wpdb->update(
            $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS,
            array( 'status' => $status ),
            array( 'id' => $booking_id ),
            array( '%s' ),
            array( '%d' )
        );

        if ( $updated ) {
            do_action( 'nsol_booking_status_changed', $booking_id, $status );
            wp_send_json_success( array( 'message' => __( 'Status updated.', 'nsol-booking' ) ) );
        }
        wp_send_json_error( array( 'message' => __( 'Could not update status.', 'nsol-booking' ) ) );
    }

    public function export_bookings() {
        $this->verify();
        global $wpdb;
        $status = sanitize_text_field( $_GET['status'] ?? '' );
        $where = $status ? $wpdb->prepare( 'WHERE status = %s', $status ) : '';
        $bookings = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " $where ORDER BY created_at DESC" );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=nsol-bookings-' . date( 'Y-m-d' ) . '.csv' );
        $output = fopen( 'php://output', 'w' );
        fputcsv( $output, array( 'ID', 'Type', 'Customer', 'Email', 'Phone', 'Service', 'Staff', 'Start', 'End', 'Status', 'Total', 'Paid', 'Created' ) );
        foreach ( $bookings as $b ) {
            fputcsv( $output, array(
                $b->id,
                $b->booking_type,
                $b->customer_name,
                $b->customer_email,
                $b->customer_phone,
                get_the_title( $b->service_id ),
                get_the_title( $b->staff_id ),
                $b->start_date,
                $b->end_date,
                $b->status,
                $b->total_amount,
                $b->paid_amount,
                $b->created_at,
            ) );
        }
        fclose( $output );
        exit;
    }

    public function get_calendar_events() {
        $this->verify();
        global $wpdb;
        $start = sanitize_text_field( $_GET['start'] ?? date( 'Y-m-d', strtotime( '-1 month' ) ) );
        $end   = sanitize_text_field( $_GET['end'] ?? date( 'Y-m-d', strtotime( '+3 months' ) ) );

        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, p.post_title as service_title, s.post_title as staff_title
            FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " b
            LEFT JOIN {$wpdb->posts} p ON b.service_id = p.ID
            LEFT JOIN {$wpdb->posts} s ON b.staff_id = s.ID
            WHERE b.start_date >= %s AND b.start_date <= %s
            ORDER BY b.start_date ASC",
            $start . ' 00:00:00',
            $end . ' 23:59:59'
        ) );

        $events = array();
        foreach ( $bookings as $b ) {
            $color = '#0073aa';
            switch ( $b->status ) {
                case 'approved': $color = '#46b450'; break;
                case 'completed': $color = '#0073aa'; break;
                case 'cancelled': $color = '#dc3232'; break;
                case 'pending': $color = '#ffb900'; break;
            }
            $events[] = array(
                'id'          => $b->id,
                'title'       => sprintf( '%s - %s', $b->customer_name, $b->service_title ),
                'start'       => $b->start_date,
                'end'         => $b->end_date,
                'color'       => $color,
                'url'         => admin_url( 'admin.php?page=nsol-booking-view&id=' . $b->id ),
                'description' => sprintf(
                    '%s: %s | %s: %s | %s: %s | %s: %s',
                    __( 'Customer', 'nsol-booking' ), $b->customer_name,
                    __( 'Email', 'nsol-booking' ), $b->customer_email,
                    __( 'Service', 'nsol-booking' ), $b->service_title,
                    __( 'Status', 'nsol-booking' ), $b->status
                ),
            );
        }
        wp_send_json( $events );
    }

    public function save_custom_field() {
        $this->verify();
        global $wpdb;
        $data = wp_unslash( $_POST['data'] ?? array() );
        $wpdb->replace(
            $wpdb->prefix . NSOL_BOOKING_TABLE_CUSTOM_FIELDS,
            array(
                'id'          => intval( $data['id'] ?? 0 ),
                'label'       => sanitize_text_field( $data['label'] ?? '' ),
                'type'        => sanitize_text_field( $data['type'] ?? 'text' ),
                'is_required' => intval( $data['is_required'] ?? 0 ),
                'options'     => sanitize_textarea_field( $data['options'] ?? '' ),
                'position'    => intval( $data['position'] ?? 0 ),
            ),
            array( '%d', '%s', '%s', '%d', '%s', '%d' )
        );
        wp_send_json_success( array( 'message' => __( 'Custom field saved.', 'nsol-booking' ) ) );
    }

    public function get_custom_fields() {
        $this->verify();
        global $wpdb;
        $results = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_CUSTOM_FIELDS . " ORDER BY position ASC" );
        wp_send_json_success( $results );
    }

    public function delete_custom_field() {
        $this->verify();
        global $wpdb;
        $id = intval( $_POST['id'] ?? 0 );
        $wpdb->delete( $wpdb->prefix . NSOL_BOOKING_TABLE_CUSTOM_FIELDS, array( 'id' => $id ), array( '%d' ) );
        wp_send_json_success( array( 'message' => __( 'Deleted.', 'nsol-booking' ) ) );
    }
}
