<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Manager {

    public function create_booking( $data ) {
        global $wpdb;

        $defaults = array(
            'booking_type'    => 'appointment',
            'service_id'      => 0,
            'staff_id'        => 0,
            'location_id'     => 0,
            'customer_id'     => 0,
            'customer_email'  => '',
            'customer_name'   => '',
            'customer_phone'  => '',
            'start_date'      => '',
            'end_date'        => '',
            'duration'        => 0,
            'status'          => $this->get_default_status(),
            'total_amount'    => 0,
            'paid_amount'     => 0,
            'deposit_amount'  => 0,
            'currency'        => get_option( 'nsol_booking_currency', 'USD' ),
            'notes'           => '',
            'order_id'        => 0,
            'coupon_code'     => '',
            'coupon_discount' => 0,
            'capacity'        => 1,
            'source'          => 'frontend',
            'meta'            => array(),
        );

        $data = wp_parse_args( $data, $defaults );

        $data['start_date'] = $this->sanitize_datetime( $data['start_date'] );
        $data['end_date']   = $this->sanitize_datetime( $data['end_date'] );

        $result = $wpdb->insert(
            $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS,
            array(
                'booking_type'    => sanitize_text_field( $data['booking_type'] ),
                'service_id'      => intval( $data['service_id'] ),
                'staff_id'        => intval( $data['staff_id'] ),
                'location_id'     => intval( $data['location_id'] ),
                'customer_id'     => intval( $data['customer_id'] ),
                'customer_email'  => sanitize_email( $data['customer_email'] ),
                'customer_name'   => sanitize_text_field( $data['customer_name'] ),
                'customer_phone'  => sanitize_text_field( $data['customer_phone'] ),
                'start_date'      => $data['start_date'],
                'end_date'        => $data['end_date'],
                'duration'        => intval( $data['duration'] ),
                'status'          => sanitize_text_field( $data['status'] ),
                'total_amount'    => floatval( $data['total_amount'] ),
                'paid_amount'     => floatval( $data['paid_amount'] ),
                'deposit_amount'  => floatval( $data['deposit_amount'] ),
                'currency'        => sanitize_text_field( $data['currency'] ),
                'notes'           => sanitize_textarea_field( $data['notes'] ),
                'order_id'        => intval( $data['order_id'] ),
                'coupon_code'     => sanitize_text_field( $data['coupon_code'] ),
                'coupon_discount' => floatval( $data['coupon_discount'] ),
                'capacity'        => intval( $data['capacity'] ),
                'source'          => sanitize_text_field( $data['source'] ),
            ),
            array( '%s', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%f', '%f', '%f', '%s', '%s', '%d', '%s', '%f', '%d', '%s' )
        );

        if ( false === $result ) {
            return new WP_Error( 'insert_failed', __( 'Could not create booking.', 'nsol-booking' ) );
        }

        $booking_id = $wpdb->insert_id;

        $post_id = wp_insert_post( array(
            'post_title'  => sprintf( __( 'Booking #%d', 'nsol-booking' ), $booking_id ),
            'post_status' => 'publish',
            'post_type'   => 'nsol_booking',
        ), true );

        if ( ! is_wp_error( $post_id ) ) {
            update_post_meta( $post_id, '_nsol_booking_status', $data['status'] );
            update_post_meta( $post_id, '_nsol_booking_table_id', $booking_id );
        }

        if ( ! empty( $data['meta'] ) && is_array( $data['meta'] ) ) {
            foreach ( $data['meta'] as $key => $value ) {
                $wpdb->insert(
                    $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKING_META,
                    array(
                        'booking_id' => $booking_id,
                        'meta_key'   => sanitize_text_field( $key ),
                        'meta_value' => maybe_serialize( $value ),
                    ),
                    array( '%d', '%s', '%s' )
                );
            }
        }

        do_action( 'nsol_booking_created', $booking_id, $data );

        return $booking_id;
    }

    public function update_booking( $booking_id, $data ) {
        global $wpdb;
        $allowed_fields = array(
            'booking_type', 'service_id', 'staff_id', 'location_id',
            'customer_email', 'customer_name', 'customer_phone',
            'start_date', 'end_date', 'duration', 'status',
            'total_amount', 'paid_amount', 'deposit_amount',
            'notes', 'order_id', 'coupon_code', 'coupon_discount',
            'capacity', 'google_event_id', 'zoom_meeting_id',
        );

        $update_data = array();
        $update_formats = array();

        foreach ( $allowed_fields as $field ) {
            if ( isset( $data[ $field ] ) ) {
                $update_data[ $field ] = $data[ $field ];
                $update_formats[] = $this->get_field_format( $field );
            }
        }

        if ( empty( $update_data ) ) {
            return false;
        }

        $result = $wpdb->update(
            $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS,
            $update_data,
            array( 'id' => $booking_id ),
            $update_formats,
            array( '%d' )
        );

        if ( $result ) {
            do_action( 'nsol_booking_updated', $booking_id, $update_data );
        }

        return $result;
    }

    public function get_booking( $booking_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " WHERE id = %d",
            $booking_id
        ) );
    }

    public function get_bookings( $args = array() ) {
        global $wpdb;
        $table = $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS;
        $where = array( '1=1' );
        $params = array();

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $params[] = $args['status'];
        }
        if ( ! empty( $args['service_id'] ) ) {
            $where[] = 'service_id = %d';
            $params[] = intval( $args['service_id'] );
        }
        if ( ! empty( $args['staff_id'] ) ) {
            $where[] = 'staff_id = %d';
            $params[] = intval( $args['staff_id'] );
        }
        if ( ! empty( $args['customer_email'] ) ) {
            $where[] = 'customer_email = %s';
            $params[] = sanitize_email( $args['customer_email'] );
        }
        if ( ! empty( $args['customer_id'] ) ) {
            $where[] = 'customer_id = %d';
            $params[] = intval( $args['customer_id'] );
        }
        if ( ! empty( $args['start_date_from'] ) ) {
            $where[] = 'start_date >= %s';
            $params[] = $args['start_date_from'];
        }
        if ( ! empty( $args['start_date_to'] ) ) {
            $where[] = 'start_date <= %s';
            $params[] = $args['start_date_to'];
        }
        if ( ! empty( $args['order_id'] ) ) {
            $where[] = 'order_id = %d';
            $params[] = intval( $args['order_id'] );
        }

        $limit = '';
        if ( ! empty( $args['limit'] ) ) {
            $limit = 'LIMIT ' . intval( $args['limit'] );
        }

        $order = ! empty( $args['order'] ) ? sanitize_text_field( $args['order'] ) : 'DESC';
        $orderby = ! empty( $args['orderby'] ) ? sanitize_text_field( $args['orderby'] ) : 'start_date';

        $sql = "SELECT * FROM $table WHERE " . implode( ' AND ', $where ) . " ORDER BY $orderby $order $limit";

        if ( ! empty( $params ) ) {
            return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        }
        return $wpdb->get_results( $sql );
    }

    public function delete_booking( $booking_id ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS, array( 'id' => $booking_id ), array( '%d' ) );
        $wpdb->delete( $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKING_META, array( 'booking_id' => $booking_id ), array( '%d' ) );
        do_action( 'nsol_booking_deleted', $booking_id );
        return true;
    }

    public function get_booking_meta( $booking_id, $key = '' ) {
        global $wpdb;
        if ( $key ) {
            $row = $wpdb->get_row( $wpdb->prepare(
                "SELECT meta_value FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKING_META . " WHERE booking_id = %d AND meta_key = %s",
                $booking_id,
                $key
            ) );
            return $row ? maybe_unserialize( $row->meta_value ) : '';
        }
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT meta_key, meta_value FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKING_META . " WHERE booking_id = %d",
            $booking_id
        ) );
        $meta = array();
        foreach ( $rows as $row ) {
            $meta[ $row->meta_key ] = maybe_unserialize( $row->meta_value );
        }
        return $meta;
    }

    private function get_default_status() {
        $auto_approve = get_option( 'nsol_booking_auto_approve', 'yes' );
        return 'yes' === $auto_approve ? 'approved' : 'pending';
    }

    private function sanitize_datetime( $datetime ) {
        $ts = strtotime( $datetime );
        return $ts ? date( 'Y-m-d H:i:s', $ts ) : '';
    }

    private function get_field_format( $field ) {
        $string_fields = array(
            'booking_type', 'customer_email', 'customer_name', 'customer_phone',
            'start_date', 'end_date', 'status', 'currency', 'notes',
            'coupon_code', 'google_event_id', 'zoom_meeting_id',
        );
        $float_fields = array( 'total_amount', 'paid_amount', 'deposit_amount', 'coupon_discount' );

        if ( in_array( $field, $string_fields, true ) ) {
            return '%s';
        }
        if ( in_array( $field, $float_fields, true ) ) {
            return '%f';
        }
        return '%d';
    }
}
