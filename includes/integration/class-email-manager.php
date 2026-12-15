<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Email_Manager {

    public function __construct() {
        add_action( 'nsol_booking_created', array( $this, 'send_new_booking_emails' ), 10, 2 );
        add_action( 'nsol_booking_status_changed', array( $this, 'send_status_change_email' ), 10, 2 );
        add_action( 'nsol_booking_frontend_created', array( $this, 'send_frontend_booking_emails' ) );
        add_action( 'init', array( $this, 'schedule_cron' ) );
        add_action( 'nsol_booking_daily_maintenance', array( $this, 'send_reminders' ) );
        add_action( 'nsol_booking_daily_maintenance', array( $this, 'send_followups' ) );
    }

    public function schedule_cron() {
        if ( ! wp_next_scheduled( 'nsol_booking_daily_maintenance' ) ) {
            wp_schedule_event( time(), 'hourly', 'nsol_booking_daily_maintenance' );
        }
    }

    public function send_new_booking_emails( $booking_id, $data ) {
        if ( 'yes' === get_option( 'nsol_booking_notify_admin', 'yes' ) ) {
            $this->send_email( 'new_booking_admin', $booking_id );
        }
        if ( 'yes' === get_option( 'nsol_booking_notify_customer', 'yes' ) ) {
            $this->send_email( 'new_booking_customer', $booking_id );
        }
    }

    public function send_frontend_booking_emails( $booking_id ) {
        $booking = nsol_booking()->booking_manager->get_booking( $booking_id );
        if ( ! $booking ) {
            return;
        }
        $this->send_new_booking_emails( $booking_id, (array) $booking );
    }

    public function send_status_change_email( $booking_id, $new_status ) {
        $map = array(
            'approved'  => 'booking_approved',
            'cancelled' => 'booking_cancelled',
        );
        if ( isset( $map[ $new_status ] ) ) {
            $this->send_email( $map[ $new_status ], $booking_id );
        }
    }

    public function send_reminders() {
        global $wpdb;
        $bookings = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . "
            WHERE status IN ('approved','pending')
            AND remind_sent = 0
            AND start_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)"
        );
        foreach ( $bookings as $booking ) {
            $this->send_email( 'booking_reminder', $booking->id );
            $wpdb->update(
                $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS,
                array( 'remind_sent' => 1 ),
                array( 'id' => $booking->id ),
                array( '%d' ),
                array( '%d' )
            );
        }
    }

    public function send_followups() {
        global $wpdb;
        $bookings = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . "
            WHERE status = 'completed'
            AND followup_sent = 0
            AND end_date BETWEEN DATE_SUB(NOW(), INTERVAL 24 HOUR) AND NOW()"
        );
        foreach ( $bookings as $booking ) {
            $this->send_email( 'booking_followup', $booking->id );
            $wpdb->update(
                $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS,
                array( 'followup_sent' => 1 ),
                array( 'id' => $booking->id ),
                array( '%d' ),
                array( '%d' )
            );
        }
    }

    public function send_email( $type, $booking_id ) {
        $enabled = get_option( 'nsol_email_enabled_' . $type, 'yes' );
        if ( 'no' === $enabled ) {
            return;
        }

        $booking = nsol_booking()->booking_manager->get_booking( $booking_id );
        if ( ! $booking ) {
            return;
        }

        $subject = get_option( 'nsol_email_subject_' . $type, $this->get_default_subject( $type ) );
        $template = get_option( 'nsol_email_template_' . $type, $this->get_default_template( $type ) );

        $placeholders = $this->get_placeholders( $booking );
        $subject = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $subject );
        $message = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $template );
        $message = wpautop( $message );

        $from_email = get_option( 'nsol_booking_from_email', get_option( 'admin_email' ) );
        $from_name  = get_option( 'nsol_booking_from_name', get_bloginfo( 'name' ) );

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $from_name . ' <' . $from_email . '>',
        );

        if ( 'new_booking_admin' === $type ) {
            $to = get_option( 'admin_email' );
        } else {
            $to = $booking->customer_email;
        }

        if ( $to ) {
            wp_mail( $to, $subject, $message, $headers );
        }
    }

    private function get_placeholders( $booking ) {
        return array(
            '{customer_name}'  => $booking->customer_name,
            '{customer_email}' => $booking->customer_email,
            '{customer_phone}' => $booking->customer_phone,
            '{service_name}'   => get_the_title( $booking->service_id ),
            '{staff_name}'     => get_the_title( $booking->staff_id ),
            '{date}'           => wp_date( get_option( 'date_format' ), strtotime( $booking->start_date ) ),
            '{time}'           => wp_date( get_option( 'time_format' ), strtotime( $booking->start_date ) ),
            '{price}'          => number_format( $booking->total_amount, 2 ),
            '{status}'         => $booking->status,
            '{booking_id}'     => $booking->id,
            '{site_name}'      => get_bloginfo( 'name' ),
            '{cancel_url}'     => wp_nonce_url(
                add_query_arg( array( 'nsol_action' => 'cancel', 'nsol_id' => $booking->id ), home_url() ),
                'nsol_cancel_' . $booking->id
            ),
        );
    }

    private function get_default_subject( $type ) {
        $subjects = array(
            'new_booking_admin'   => __( 'New Booking #{booking_id} - {customer_name}', 'nsol-booking' ),
            'new_booking_customer' => __( 'Booking Confirmation #{booking_id}', 'nsol-booking' ),
            'booking_approved'    => __( 'Booking #{booking_id} Approved', 'nsol-booking' ),
            'booking_cancelled'   => __( 'Booking #{booking_id} Cancelled', 'nsol-booking' ),
            'booking_reminder'    => __( 'Reminder: Booking #{booking_id} Tomorrow', 'nsol-booking' ),
            'booking_followup'    => __( 'How was your {service_name}?', 'nsol-booking' ),
        );
        return isset( $subjects[ $type ] ) ? $subjects[ $type ] : __( 'Booking Update', 'nsol-booking' );
    }

    private function get_default_template( $type ) {
        $templates = array(
            'new_booking_admin' => '<h2>' . __( 'New Booking', 'nsol-booking' ) . '</h2>
                <p>' . __( 'A new booking has been made.', 'nsol-booking' ) . '</p>
                <p><strong>' . __( 'Customer:', 'nsol-booking' ) . '</strong> {customer_name} ({customer_email})</p>
                <p><strong>' . __( 'Service:', 'nsol-booking' ) . '</strong> {service_name}</p>
                <p><strong>' . __( 'Staff:', 'nsol-booking' ) . '</strong> {staff_name}</p>
                <p><strong>' . __( 'Date:', 'nsol-booking' ) . '</strong> {date} at {time}</p>
                <p><strong>' . __( 'Price:', 'nsol-booking' ) . '</strong> {price}</p>',

            'new_booking_customer' => '<h2>' . __( 'Booking Confirmed!', 'nsol-booking' ) . '</h2>
                <p>' . __( 'Hi {customer_name},', 'nsol-booking' ) . '</p>
                <p>' . __( 'Your booking has been received.', 'nsol-booking' ) . '</p>
                <p><strong>' . __( 'Service:', 'nsol-booking' ) . '</strong> {service_name}</p>
                <p><strong>' . __( 'Staff:', 'nsol-booking' ) . '</strong> {staff_name}</p>
                <p><strong>' . __( 'Date:', 'nsol-booking' ) . '</strong> {date} at {time}</p>
                <p><strong>' . __( 'Price:', 'nsol-booking' ) . '</strong> {price}</p>
                <p>' . __( 'To cancel, visit:', 'nsol-booking' ) . ' <a href="{cancel_url}">{cancel_url}</a></p>',

            'booking_approved' => '<h2>' . __( 'Booking Approved!', 'nsol-booking' ) . '</h2>
                <p>' . __( 'Hi {customer_name},', 'nsol-booking' ) . '</p>
                <p>' . __( 'Your booking has been approved.', 'nsol-booking' ) . '</p>
                <p><strong>' . __( 'Service:', 'nsol-booking' ) . '</strong> {service_name}</p>
                <p><strong>' . __( 'Date:', 'nsol-booking' ) . '</strong> {date} at {time}</p>',

            'booking_cancelled' => '<h2>' . __( 'Booking Cancelled', 'nsol-booking' ) . '</h2>
                <p>' . __( 'Hi {customer_name},', 'nsol-booking' ) . '</p>
                <p>' . __( 'Your booking #{booking_id} has been cancelled.', 'nsol-booking' ) . '</p>',

            'booking_reminder' => '<h2>' . __( 'Reminder', 'nsol-booking' ) . '</h2>
                <p>' . __( 'Hi {customer_name},', 'nsol-booking' ) . '</p>
                <p>' . __( 'This is a reminder for your booking tomorrow:', 'nsol-booking' ) . '</p>
                <p><strong>' . __( 'Service:', 'nsol-booking' ) . '</strong> {service_name}</p>
                <p><strong>' . __( 'Date:', 'nsol-booking' ) . '</strong> {date} at {time}</p>',

            'booking_followup' => '<h2>' . __( 'Thank You!', 'nsol-booking' ) . '</h2>
                <p>' . __( 'Hi {customer_name},', 'nsol-booking' ) . '</p>
                <p>' . __( 'We hope you enjoyed your {service_name}. Let us know if you need anything else.', 'nsol-booking' ) . '</p>',
        );
        return isset( $templates[ $type ] ) ? $templates[ $type ] : '<p>' . __( 'Booking update.', 'nsol-booking' ) . '</p>';
    }
}
