<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_REST_Controller {

    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    public function register_routes() {
        register_rest_route( 'nsol-booking/v1', '/services', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_services' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'nsol-booking/v1', '/staff', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_staff' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'nsol-booking/v1', '/locations', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_locations' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'nsol-booking/v1', '/slots', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_slots' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'nsol-booking/v1', '/bookings', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'create_booking' ),
            'permission_callback' => array( $this, 'check_create_permission' ),
        ) );

        register_rest_route( 'nsol-booking/v1', '/bookings/(?P<id>\d+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_booking' ),
            'permission_callback' => array( $this, 'check_read_permission' ),
        ) );

        register_rest_route( 'nsol-booking/v1', '/bookings/(?P<id>\d+)', array(
            'methods'             => 'PUT',
            'callback'            => array( $this, 'update_booking' ),
            'permission_callback' => array( $this, 'check_update_permission' ),
        ) );

        register_rest_route( 'nsol-booking/v1', '/bookings/(?P<id>\d+)', array(
            'methods'             => 'DELETE',
            'callback'            => array( $this, 'delete_booking' ),
            'permission_callback' => array( $this, 'check_delete_permission' ),
        ) );

        register_rest_route( 'nsol-booking/v1', '/coupon/validate', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'validate_coupon' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'nsol-booking/v1', '/settings', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_settings' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( 'nsol-booking/v1', '/settings', array(
            'methods'             => 'PUT',
            'callback'            => array( $this, 'update_settings' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( 'nsol-booking/v1', '/availability', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_availability' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( 'nsol-booking/v1', '/availability', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'save_availability' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( 'nsol-booking/v1', '/stats', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_stats' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );
    }

    public function get_services() {
        $services = get_posts( array(
            'post_type'      => 'nsol_service',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
        ) );
        $data = array();
        foreach ( $services as $s ) {
            $data[] = $this->format_service( $s );
        }
        return rest_ensure_response( $data );
    }

    public function get_staff( $request ) {
        $service_id = intval( $request->get_param( 'service_id' ) );
        $args = array(
            'post_type'      => 'nsol_staff',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
        );
        if ( $service_id ) {
            $args['meta_query'] = array(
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
            );
        }
        $staff = get_posts( $args );
        $data = array();
        foreach ( $staff as $s ) {
            $data[] = array(
                'id'       => $s->ID,
                'name'     => $s->post_title,
                'email'    => get_post_meta( $s->ID, '_nsol_staff_email', true ),
                'phone'    => get_post_meta( $s->ID, '_nsol_staff_phone', true ),
                'color'    => get_post_meta( $s->ID, '_nsol_staff_color', true ),
                'services' => get_post_meta( $s->ID, '_nsol_staff_services', true ) ?: array(),
            );
        }
        return rest_ensure_response( $data );
    }

    public function get_locations() {
        $locations = get_posts( array(
            'post_type'      => 'nsol_location',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
        ) );
        $data = array();
        foreach ( $locations as $l ) {
            $data[] = array(
                'id'      => $l->ID,
                'name'    => $l->post_title,
                'address' => get_post_meta( $l->ID, '_nsol_location_address', true ),
                'city'    => get_post_meta( $l->ID, '_nsol_location_city', true ),
                'lat'     => get_post_meta( $l->ID, '_nsol_location_lat', true ),
                'lng'     => get_post_meta( $l->ID, '_nsol_location_lng', true ),
            );
        }
        return rest_ensure_response( $data );
    }

    public function get_slots( $request ) {
        $service_id  = intval( $request->get_param( 'service_id' ) );
        $staff_id    = intval( $request->get_param( 'staff_id' ) );
        $date        = sanitize_text_field( $request->get_param( 'date' ) );
        $location_id = intval( $request->get_param( 'location_id' ) );

        if ( ! $service_id || ! $date ) {
            return new WP_Error( 'missing_params', __( 'Service ID and date are required.', 'nsol-booking' ), array( 'status' => 400 ) );
        }

        $availability = new NSOL_Booking_Availability();
        $slots = $availability->get_available_slots( $service_id, $staff_id, $date, $location_id );
        return rest_ensure_response( $slots );
    }

    public function create_booking( $request ) {
        $params = $request->get_params();
        $manager = nsol_booking()->booking_manager;
        $booking_id = $manager->create_booking( $params );

        if ( is_wp_error( $booking_id ) ) {
            return $booking_id;
        }

        return rest_ensure_response( array(
            'id'         => $booking_id,
            'message'    => __( 'Booking created.', 'nsol-booking' ),
        ) );
    }

    public function get_booking( $request ) {
        $booking_id = intval( $request->get_param( 'id' ) );
        $booking = nsol_booking()->booking_manager->get_booking( $booking_id );
        if ( ! $booking ) {
            return new WP_Error( 'not_found', __( 'Booking not found.', 'nsol-booking' ), array( 'status' => 404 ) );
        }
        return rest_ensure_response( $booking );
    }

    public function update_booking( $request ) {
        $booking_id = intval( $request->get_param( 'id' ) );
        $params = $request->get_params();
        unset( $params['id'] );
        $result = nsol_booking()->booking_manager->update_booking( $booking_id, $params );
        return rest_ensure_response( array(
            'success' => false !== $result,
            'message' => false !== $result ? __( 'Booking updated.', 'nsol-booking' ) : __( 'No changes made.', 'nsol-booking' ),
        ) );
    }

    public function delete_booking( $request ) {
        $booking_id = intval( $request->get_param( 'id' ) );
        nsol_booking()->booking_manager->delete_booking( $booking_id );
        return rest_ensure_response( array(
            'message' => __( 'Booking deleted.', 'nsol-booking' ),
        ) );
    }

    public function validate_coupon( $request ) {
        $code       = sanitize_text_field( $request->get_param( 'code' ) );
        $service_id = intval( $request->get_param( 'service_id' ) );
        $amount     = floatval( $request->get_param( 'amount' ) );

        if ( ! $code ) {
            return new WP_Error( 'missing_code', __( 'Coupon code required.', 'nsol-booking' ), array( 'status' => 400 ) );
        }

        $coupons = get_posts( array(
            'post_type'      => 'nsol_coupon',
            'posts_per_page' => 1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array( 'key' => '_nsol_coupon_code', 'value' => $code ),
            ),
        ) );

        if ( empty( $coupons ) ) {
            return new WP_Error( 'invalid', __( 'Invalid coupon.', 'nsol-booking' ), array( 'status' => 400 ) );
        }

        $coupon   = $coupons[0];
        $expiry   = get_post_meta( $coupon->ID, '_nsol_coupon_expiry', true );
        if ( $expiry && strtotime( $expiry ) < time() ) {
            return new WP_Error( 'expired', __( 'Coupon expired.', 'nsol-booking' ), array( 'status' => 400 ) );
        }

        $discount_type  = get_post_meta( $coupon->ID, '_nsol_coupon_discount_type', true );
        $discount_value = floatval( get_post_meta( $coupon->ID, '_nsol_coupon_discount_value', true ) );
        $max_discount   = floatval( get_post_meta( $coupon->ID, '_nsol_coupon_max_discount', true ) );
        $discount = 'percentage' === $discount_type ? $amount * ( $discount_value / 100 ) : $discount_value;
        if ( $max_discount && $discount > $max_discount ) {
            $discount = $max_discount;
        }
        $discount = min( $discount, $amount );

        return rest_ensure_response( array(
            'valid'    => true,
            'code'     => $code,
            'discount' => round( $discount, 2 ),
            'total'    => round( $amount - $discount, 2 ),
        ) );
    }

    public function get_settings() {
        $keys = array(
            'auto_approve', 'allow_cancel', 'cancel_before', 'currency',
            'time_format', 'date_format', 'week_starts_on', 'max_future_days',
            'min_time_before', 'notify_admin', 'notify_customer',
        );
        $settings = array();
        foreach ( $keys as $key ) {
            $settings[ $key ] = get_option( 'nsol_booking_' . $key );
        }
        return rest_ensure_response( $settings );
    }

    public function update_settings( $request ) {
        $params = $request->get_params();
        foreach ( $params as $key => $value ) {
            $opt_key = 'nsol_booking_' . $key;
            if ( false !== get_option( $opt_key ) ) {
                update_option( $opt_key, sanitize_text_field( $value ) );
            }
        }
        return rest_ensure_response( array( 'message' => __( 'Settings updated.', 'nsol-booking' ) ) );
    }

    public function get_availability( $request ) {
        global $wpdb;
        $staff_id = intval( $request->get_param( 'staff_id' ) );
        $where = $staff_id ? $wpdb->prepare( 'WHERE staff_id = %d', $staff_id ) : '';
        $rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_AVAILABILITY . " $where ORDER BY day_of_week, start_time" );
        return rest_ensure_response( $rows );
    }

    public function save_availability( $request ) {
        global $wpdb;
        $data = $request->get_params();
        $result = $wpdb->replace(
            $wpdb->prefix . NSOL_BOOKING_TABLE_AVAILABILITY,
            array(
                'id'            => intval( $data['id'] ?? 0 ),
                'staff_id'      => intval( $data['staff_id'] ?? 0 ),
                'service_id'    => intval( $data['service_id'] ?? 0 ),
                'day_of_week'   => intval( $data['day_of_week'] ?? 0 ),
                'start_time'    => sanitize_text_field( $data['start_time'] ?? '' ),
                'end_time'      => sanitize_text_field( $data['end_time'] ?? '' ),
                'slot_duration' => intval( $data['slot_duration'] ?? 30 ),
                'max_bookings'  => intval( $data['max_bookings'] ?? 1 ),
            ),
            array( '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%d' )
        );
        if ( false !== $result ) {
            return rest_ensure_response( array( 'message' => __( 'Availability saved.', 'nsol-booking' ) ) );
        }
        return new WP_Error( 'save_failed', __( 'Could not save.', 'nsol-booking' ), array( 'status' => 500 ) );
    }

    public function get_stats() {
        global $wpdb;
        $table = $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS;
        return rest_ensure_response( array(
            'total'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ),
            'pending'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'pending'" ),
            'approved' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'approved'" ),
            'revenue'  => (float) $wpdb->get_var( "SELECT SUM(total_amount) FROM $table WHERE status IN ('approved','completed')" ),
        ) );
    }

    public function check_create_permission() {
        return is_user_logged_in() || true;
    }

    public function check_read_permission() {
        return true;
    }

    public function check_update_permission() {
        return current_user_can( 'manage_options' );
    }

    public function check_delete_permission() {
        return current_user_can( 'manage_options' );
    }

    public function check_admin_permission() {
        return current_user_can( 'manage_options' );
    }

    private function format_service( $s ) {
        return array(
            'id'             => $s->ID,
            'name'           => $s->post_title,
            'description'    => $s->post_excerpt,
            'duration'       => intval( get_post_meta( $s->ID, '_nsol_service_duration', true ) ?: 60 ),
            'price'          => floatval( get_post_meta( $s->ID, '_nsol_service_price', true ) ?: 0 ),
            'capacity'       => intval( get_post_meta( $s->ID, '_nsol_service_capacity', true ) ?: 1 ),
            'buffer_before'  => intval( get_post_meta( $s->ID, '_nsol_service_buffer_before', true ) ),
            'buffer_after'   => intval( get_post_meta( $s->ID, '_nsol_service_buffer_after', true ) ),
            'color'          => get_post_meta( $s->ID, '_nsol_service_color', true ) ?: '#0073aa',
            'deposit_type'   => get_post_meta( $s->ID, '_nsol_service_deposit_type', true ),
            'deposit_amount' => floatval( get_post_meta( $s->ID, '_nsol_service_deposit_amount', true ) ?: 0 ),
        );
    }
}
