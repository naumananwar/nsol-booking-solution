<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Availability {

    public function get_available_slots( $service_id, $staff_id = 0, $date = '', $location_id = 0 ) {
        global $wpdb;

        if ( ! $date ) {
            $date = current_time( 'Y-m-d' );
        }

        $service = get_post( $service_id );
        if ( ! $service || 'nsol_service' !== $service->post_type ) {
            return array();
        }

        $duration     = intval( get_post_meta( $service_id, '_nsol_service_duration', true ) ) ?: 60;
        $capacity     = intval( get_post_meta( $service_id, '_nsol_service_capacity', true ) ) ?: 1;
        $buffer_before = intval( get_post_meta( $service_id, '_nsol_service_buffer_before', true ) );
        $buffer_after  = intval( get_post_meta( $service_id, '_nsol_service_buffer_after', true ) );
        $max_future   = intval( get_option( 'nsol_booking_max_future_days', 90 ) );
        $min_before   = intval( get_option( 'nsol_booking_min_time_before', 60 ) );

        $date_ts = strtotime( $date );
        if ( $date_ts < strtotime( current_time( 'Y-m-d' ) ) ) {
            return array();
        }
        if ( $date_ts > strtotime( '+' . $max_future . ' days' ) ) {
            return array();
        }

        $day_of_week = intval( date( 'w', $date_ts ) );
        $staff_ids   = $staff_id ? array( $staff_id ) : $this->get_service_staff( $service_id );

        if ( empty( $staff_ids ) ) {
            return array();
        }

        $slots = array();

        foreach ( $staff_ids as $sid ) {
            $avail_rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_AVAILABILITY . "
                WHERE (staff_id = %d OR staff_id = 0) AND day_of_week = %d AND is_active = 1
                ORDER BY start_time ASC",
                $sid,
                $day_of_week
            ) );

            if ( empty( $avail_rows ) ) {
                continue;
            }

            $breaks       = $this->get_breaks_for_date( $sid, $date, $day_of_week );
            $days_off     = $this->is_day_off( $sid, $date );
            $bookings     = $this->get_existing_bookings( $sid, $date );
            $min_time_ts  = strtotime( '+' . $min_before . ' minutes' );

            if ( $days_off ) {
                continue;
            }

            foreach ( $avail_rows as $row ) {
                $start_ts      = strtotime( $date . ' ' . $row->start_time );
                $end_ts        = strtotime( $date . ' ' . $row->end_time );
                $slot_dur      = intval( $row->slot_duration ) ?: $duration;
                $max_per_slot  = intval( $row->max_bookings ) ?: $capacity;

                $current_ts = $start_ts;

                while ( $current_ts + ( $duration * 60 ) <= $end_ts ) {
                    $slot_start_str = date( 'Y-m-d H:i:s', $current_ts );
                    $slot_end_str   = date( 'Y-m-d H:i:s', $current_ts + ( $duration * 60 ) );

                    if ( $current_ts < $min_time_ts ) {
                        $current_ts += $slot_dur * 60;
                        continue;
                    }

                    if ( $this->is_slot_blocked_by_breaks( $current_ts, $duration, $breaks ) ) {
                        $current_ts += $slot_dur * 60;
                        continue;
                    }

                    $booked_count = $this->count_bookings_in_slot( $bookings, $slot_start_str, $slot_end_str );

                    if ( $booked_count < $max_per_slot ) {
                        $slots[] = array(
                            'staff_id'    => $sid,
                            'start'       => $slot_start_str,
                            'end'         => $slot_end_str,
                            'date'        => $date,
                            'time'        => date( get_option( 'time_format' ), $current_ts ),
                            'capacity'    => $max_per_slot,
                            'available'   => $max_per_slot - $booked_count,
                            'duration'    => $duration,
                            'price'       => $this->get_service_price( $service_id, $sid ),
                        );
                    }

                    $current_ts += $slot_dur * 60;
                }
            }
        }

        return $slots;
    }

    private function get_service_staff( $service_id ) {
        $staff_members = get_posts( array(
            'post_type'      => 'nsol_staff',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                'relation' => 'OR',
                array(
                    'key'     => '_nsol_staff_services',
                    'value'   => 'i:' . $service_id . ';',
                    'compare' => 'LIKE',
                ),
                array(
                    'key'     => '_nsol_staff_services',
                    'value'   => '"' . $service_id . '"',
                    'compare' => 'LIKE',
                ),
            ),
            'fields'         => 'ids',
        ) );

        if ( empty( $staff_members ) ) {
            return array( 0 );
        }

        return $staff_members;
    }

    private function get_breaks_for_date( $staff_id, $date, $day_of_week ) {
        global $wpdb;
        $sql = $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BREAKS . "
            WHERE (staff_id = %d OR staff_id = 0)
            AND (specific_date = %s OR (specific_date IS NULL OR specific_date = '') AND day_of_week = %d)
            ORDER BY start_time ASC",
            $staff_id,
            $date,
            $day_of_week
        );
        return $wpdb->get_results( $sql );
    }

    private function is_day_off( $staff_id, $date ) {
        global $wpdb;
        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_DAYS_OFF . "
            WHERE (staff_id = %d OR staff_id = 0)
            AND %s BETWEEN date_from AND date_to",
            $staff_id,
            $date
        ) );
        return $exists > 0;
    }

    private function get_existing_bookings( $staff_id, $date ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT start_date, end_date, capacity FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . "
            WHERE staff_id = %d AND DATE(start_date) = %s AND status NOT IN ('cancelled')",
            $staff_id,
            $date
        ) );
    }

    private function is_slot_blocked_by_breaks( $slot_start_ts, $duration, $breaks ) {
        $slot_end_ts = $slot_start_ts + ( $duration * 60 );
        foreach ( $breaks as $break ) {
            $break_start = strtotime( date( 'Y-m-d', $slot_start_ts ) . ' ' . $break->start_time );
            $break_end   = strtotime( date( 'Y-m-d', $slot_start_ts ) . ' ' . $break->end_time );
            if ( $slot_start_ts < $break_end && $slot_end_ts > $break_start ) {
                return true;
            }
        }
        return false;
    }

    private function count_bookings_in_slot( $bookings, $start, $end ) {
        $count = 0;
        foreach ( $bookings as $b ) {
            if ( $b->start_date < $end && $b->end_date > $start ) {
                $count += intval( $b->capacity );
            }
        }
        return $count;
    }

    private function get_service_price( $service_id, $staff_id = 0 ) {
        $price = get_post_meta( $service_id, '_nsol_service_price', true );
        return floatval( $price ?: 0 );
    }

    public function validate_booking_time( $service_id, $staff_id, $start_date, $end_date, $exclude_booking_id = 0 ) {
        global $wpdb;
        $capacity = intval( get_post_meta( $service_id, '_nsol_service_capacity', true ) ) ?: 1;

        $booked = $wpdb->get_var( $wpdb->prepare(
            "SELECT SUM(capacity) FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . "
            WHERE service_id = %d AND staff_id = %d
            AND start_date < %s AND end_date > %s
            AND status NOT IN ('cancelled')
            AND id != %d",
            $service_id,
            $staff_id,
            $end_date,
            $start_date,
            $exclude_booking_id
        ) );

        return intval( $booked ) < $capacity;
    }
}
