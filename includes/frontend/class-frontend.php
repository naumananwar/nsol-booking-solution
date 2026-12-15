<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Frontend {

    public function __construct() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
        add_action( 'wp_ajax_nsol_get_slots', array( $this, 'ajax_get_slots' ) );
        add_action( 'wp_ajax_nopriv_nsol_get_slots', array( $this, 'ajax_get_slots' ) );
        add_action( 'wp_ajax_nsol_submit_booking', array( $this, 'ajax_submit_booking' ) );
        add_action( 'wp_ajax_nopriv_nsol_submit_booking', array( $this, 'ajax_submit_booking' ) );
        add_action( 'wp_ajax_nsol_get_services', array( $this, 'ajax_get_services' ) );
        add_action( 'wp_ajax_nopriv_nsol_get_services', array( $this, 'ajax_get_services' ) );
        add_action( 'wp_ajax_nsol_get_staff', array( $this, 'ajax_get_staff' ) );
        add_action( 'wp_ajax_nopriv_nsol_get_staff', array( $this, 'ajax_get_staff' ) );
        add_action( 'wp_ajax_nsol_validate_coupon', array( $this, 'ajax_validate_coupon' ) );
        add_action( 'wp_ajax_nopriv_nsol_validate_coupon', array( $this, 'ajax_validate_coupon' ) );
        add_action( 'wp_ajax_nsol_get_locations', array( $this, 'ajax_get_locations' ) );
        add_action( 'wp_ajax_nopriv_nsol_get_locations', array( $this, 'ajax_get_locations' ) );
    }

    public function enqueue_scripts() {
        if ( ! $this->is_booking_page() ) {
            return;
        }

        wp_enqueue_style(
            'nsol-booking-frontend',
            NSOL_BOOKING_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            NSOL_BOOKING_VERSION
        );

        wp_enqueue_script(
            'nsol-booking-frontend',
            NSOL_BOOKING_PLUGIN_URL . 'assets/js/frontend.js',
            array( 'jquery', 'jquery-ui-datepicker' ),
            NSOL_BOOKING_VERSION,
            true
        );

        wp_localize_script( 'nsol-booking-frontend', 'nsolBooking', array(
            'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
            'nonce'       => wp_create_nonce( 'nsol_booking_frontend_nonce' ),
            'timeFormat'  => get_option( 'nsol_booking_time_format', '12' ),
            'dateFormat'  => get_option( 'nsol_booking_date_format', 'Y-m-d' ),
            'currency'    => get_option( 'nsol_booking_currency', 'USD' ),
            'weekStart'   => get_option( 'nsol_booking_week_starts_on', 'monday' ),
            'maxFuture'   => get_option( 'nsol_booking_max_future_days', 90 ),
            'i18n'        => array(
                'selectService'  => __( 'Select a service', 'nsol-booking' ),
                'selectStaff'    => __( 'Select staff', 'nsol-booking' ),
                'selectDate'     => __( 'Select date', 'nsol-booking' ),
                'selectTime'     => __( 'Select time', 'nsol-booking' ),
                'noSlots'        => __( 'No available slots', 'nsol-booking' ),
                'noServices'     => __( 'No services found. Please add services in the admin panel.', 'nsol-booking' ),
                'bookingSuccess' => __( 'Booking created successfully!', 'nsol-booking' ),
                'bookingError'   => __( 'Could not create booking.', 'nsol-booking' ),
                'loading'        => __( 'Loading...', 'nsol-booking' ),
                'loadingError'   => __( 'Failed to load data. Please try again.', 'nsol-booking' ),
                'confirmDelete'  => __( 'Are you sure?', 'nsol-booking' ),
                'confirmBooking' => __( 'Confirm Booking', 'nsol-booking' ),
                'service'        => __( 'Service', 'nsol-booking' ),
                'staff'          => __( 'Staff', 'nsol-booking' ),
                'date'           => __( 'Date', 'nsol-booking' ),
                'time'           => __( 'Time', 'nsol-booking' ),
                'amount'         => __( 'Amount', 'nsol-booking' ),
                'discount'       => __( 'Discount', 'nsol-booking' ),
                'total'          => __( 'Total', 'nsol-booking' ),
            ),
        ) );

        wp_enqueue_style( 'jquery-ui-style', '//code.jquery.com/ui/1.13.2/themes/smoothness/jquery-ui.css', array(), '1.13.2' );
    }

    public function add_query_vars( $vars ) {
        $vars[] = 'nsol_action';
        $vars[] = 'nsol_id';
        return $vars;
    }

    public function ajax_get_services() {
        $this->verify_nonce();
        $services = get_posts( array(
            'post_type'      => 'nsol_service',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );
        $data = array();
        foreach ( $services as $s ) {
            $data[] = array(
                'id'            => $s->ID,
                'title'         => $s->post_title,
                'description'   => $s->post_excerpt,
                'duration'      => intval( get_post_meta( $s->ID, '_nsol_service_duration', true ) ?: 60 ),
                'price'         => floatval( get_post_meta( $s->ID, '_nsol_service_price', true ) ?: 0 ),
                'capacity'      => intval( get_post_meta( $s->ID, '_nsol_service_capacity', true ) ?: 1 ),
                'color'         => get_post_meta( $s->ID, '_nsol_service_color', true ) ?: '#0073aa',
                'category'      => get_post_meta( $s->ID, '_nsol_service_category', true ),
                'deposit_type'  => get_post_meta( $s->ID, '_nsol_service_deposit_type', true ),
                'deposit_amount' => floatval( get_post_meta( $s->ID, '_nsol_service_deposit_amount', true ) ?: 0 ),
            );
        }
        wp_send_json_success( $data );
    }

    public function ajax_get_staff() {
        $this->verify_nonce();
        $service_id = intval( $_GET['service_id'] ?? 0 );
        $args = array(
            'post_type'      => 'nsol_staff',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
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
                'title'    => $s->post_title,
                'email'    => get_post_meta( $s->ID, '_nsol_staff_email', true ),
                'phone'    => get_post_meta( $s->ID, '_nsol_staff_phone', true ),
                'color'    => get_post_meta( $s->ID, '_nsol_staff_color', true ) ?: '#46b450',
                'services' => get_post_meta( $s->ID, '_nsol_staff_services', true ) ?: array(),
            );
        }
        wp_send_json_success( $data );
    }

    public function ajax_get_locations() {
        $this->verify_nonce();
        $locations = get_posts( array(
            'post_type'      => 'nsol_location',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );
        $data = array();
        foreach ( $locations as $l ) {
            $data[] = array(
                'id'      => $l->ID,
                'title'   => $l->post_title,
                'address' => get_post_meta( $l->ID, '_nsol_location_address', true ),
                'city'    => get_post_meta( $l->ID, '_nsol_location_city', true ),
            );
        }
        wp_send_json_success( $data );
    }

    public function ajax_get_slots() {
        $this->verify_nonce();
        $service_id = intval( $_GET['service_id'] ?? 0 );
        $staff_id   = intval( $_GET['staff_id'] ?? 0 );
        $date       = sanitize_text_field( $_GET['date'] ?? '' );
        $location_id = intval( $_GET['location_id'] ?? 0 );

        $availability = new NSOL_Booking_Availability();
        $slots = $availability->get_available_slots( $service_id, $staff_id, $date, $location_id );
        wp_send_json_success( $slots );
    }

    public function ajax_submit_booking() {
        $this->verify_nonce();
        $data = wp_unslash( $_POST['data'] ?? array() );

        $required = array( 'service_id', 'customer_email', 'customer_name', 'start_date' );
        foreach ( $required as $field ) {
            if ( empty( $data[ $field ] ) ) {
                wp_send_json_error( array( 'message' => __( 'Please fill in all required fields.', 'nsol-booking' ) ) );
            }
        }

        $availability = new NSOL_Booking_Availability();
        $start_date = sanitize_text_field( $data['start_date'] );
        $duration   = intval( get_post_meta( intval( $data['service_id'] ), '_nsol_service_duration', true ) ) ?: 60;
        $end_date   = date( 'Y-m-d H:i:s', strtotime( $start_date ) + ( $duration * 60 ) );

        if ( ! $availability->validate_booking_time(
            intval( $data['service_id'] ),
            intval( $data['staff_id'] ?? 0 ),
            $start_date,
            $end_date
        ) ) {
            wp_send_json_error( array( 'message' => __( 'This time slot is no longer available.', 'nsol-booking' ) ) );
        }

        $customer = $this->get_or_create_customer( sanitize_email( $data['customer_email'] ), sanitize_text_field( $data['customer_name'] ) );

        $price = floatval( get_post_meta( intval( $data['service_id'] ), '_nsol_service_price', true ) ?: 0 );
        $deposit_type = get_post_meta( intval( $data['service_id'] ), '_nsol_service_deposit_type', true );
        $deposit_amount = floatval( get_post_meta( intval( $data['service_id'] ), '_nsol_service_deposit_amount', true ) ?: 0 );

        $coupon_discount = 0;
        if ( ! empty( $data['coupon_code'] ) ) {
            $coupon_discount = $this->calculate_coupon_discount( sanitize_text_field( $data['coupon_code'] ), $price );
            $price = max( 0, $price - $coupon_discount );
        }

        $paid_amount = 0;
        if ( 'fixed' === $deposit_type && $deposit_amount > 0 ) {
            $paid_amount = min( $deposit_amount, $price );
        } elseif ( 'percentage' === $deposit_type && $deposit_amount > 0 ) {
            $paid_amount = $price * ( $deposit_amount / 100 );
        }

        $woo_enabled = in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true );

        $booking_data = array(
            'booking_type'    => sanitize_text_field( $data['booking_type'] ?? 'appointment' ),
            'service_id'      => intval( $data['service_id'] ),
            'staff_id'        => intval( $data['staff_id'] ?? 0 ),
            'location_id'     => intval( $data['location_id'] ?? 0 ),
            'customer_id'     => $customer ? $customer->ID : 0,
            'customer_email'  => sanitize_email( $data['customer_email'] ),
            'customer_name'   => sanitize_text_field( $data['customer_name'] ),
            'customer_phone'  => sanitize_text_field( $data['customer_phone'] ?? '' ),
            'start_date'      => $start_date,
            'end_date'        => $end_date,
            'duration'        => $duration,
            'total_amount'    => $price,
            'paid_amount'     => 0,
            'deposit_amount'  => $paid_amount,
            'notes'           => sanitize_textarea_field( $data['notes'] ?? '' ),
            'capacity'        => intval( $data['capacity'] ?? 1 ),
            'coupon_code'     => sanitize_text_field( $data['coupon_code'] ?? '' ),
            'coupon_discount' => $coupon_discount,
            'source'          => 'frontend',
        );

        if ( $woo_enabled && $price > 0 ) {
            $product_id = $this->get_or_create_booking_product();
            $cart_data = array(
                'booking_data' => $booking_data,
                'product_id'   => $product_id,
            );
            WC()->session->set( 'nsol_booking_data', $cart_data );

            $checkout_url = wc_get_checkout_url();
            wp_send_json_success( array(
                'requires_payment' => true,
                'checkout_url'     => $checkout_url,
                'message'          => __( 'Redirecting to checkout...', 'nsol-booking' ),
            ) );
        } else {
            $booking_id = nsol_booking()->booking_manager->create_booking( $booking_data );

            if ( is_wp_error( $booking_id ) ) {
                wp_send_json_error( array( 'message' => $booking_id->get_error_message() ) );
            }

            if ( ! empty( $data['custom_fields'] ) ) {
                $meta = json_decode( $data['custom_fields'], true );
                if ( is_array( $meta ) ) {
                    foreach ( $meta as $key => $value ) {
                        nsol_booking()->booking_manager->update_booking( $booking_id, array() );
                        global $wpdb;
                        $wpdb->insert(
                            $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKING_META,
                            array(
                                'booking_id' => $booking_id,
                                'meta_key'   => 'cf_' . sanitize_text_field( $key ),
                                'meta_value' => sanitize_text_field( $value ),
                            ),
                            array( '%d', '%s', '%s' )
                        );
                    }
                }
            }

            do_action( 'nsol_booking_frontend_created', $booking_id );

            wp_send_json_success( array(
                'booking_id'      => $booking_id,
                'message'         => __( 'Booking created successfully!', 'nsol-booking' ),
                'requires_payment' => false,
            ) );
        }
    }

    public function ajax_validate_coupon() {
        $this->verify_nonce();
        $code       = sanitize_text_field( $_GET['code'] ?? '' );
        $service_id = intval( $_GET['service_id'] ?? 0 );
        $amount     = floatval( $_GET['amount'] ?? 0 );

        if ( ! $code ) {
            wp_send_json_error( array( 'message' => __( 'No coupon code provided.', 'nsol-booking' ) ) );
        }

        $coupons = get_posts( array(
            'post_type'      => 'nsol_coupon',
            'posts_per_page' => 1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'   => '_nsol_coupon_code',
                    'value' => $code,
                ),
            ),
        ) );

        if ( empty( $coupons ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid coupon code.', 'nsol-booking' ) ) );
        }

        $coupon   = $coupons[0];
        $expiry   = get_post_meta( $coupon->ID, '_nsol_coupon_expiry', true );
        $limit    = get_post_meta( $coupon->ID, '_nsol_coupon_usage_limit', true );
        $min_total = get_post_meta( $coupon->ID, '_nsol_coupon_min_total', true );
        $services  = get_post_meta( $coupon->ID, '_nsol_coupon_services', true ) ?: array();

        if ( $expiry && strtotime( $expiry ) < current_time( 'timestamp' ) ) {
            wp_send_json_error( array( 'message' => __( 'This coupon has expired.', 'nsol-booking' ) ) );
        }

        if ( $limit && $this->get_coupon_usage( $coupon->ID ) >= $limit ) {
            wp_send_json_error( array( 'message' => __( 'Coupon usage limit reached.', 'nsol-booking' ) ) );
        }

        if ( $min_total && $amount < $min_total ) {
            wp_send_json_error( array( 'message' => __( 'Minimum total not met for this coupon.', 'nsol-booking' ) ) );
        }

        if ( ! empty( $services ) && ! in_array( 'all', $services, true ) && ! in_array( (string) $service_id, $services, true ) ) {
            wp_send_json_error( array( 'message' => __( 'This coupon does not apply to this service.', 'nsol-booking' ) ) );
        }

        $discount_type  = get_post_meta( $coupon->ID, '_nsol_coupon_discount_type', true );
        $discount_value = floatval( get_post_meta( $coupon->ID, '_nsol_coupon_discount_value', true ) );
        $max_discount   = floatval( get_post_meta( $coupon->ID, '_nsol_coupon_max_discount', true ) );

        $discount = 'percentage' === $discount_type ? $amount * ( $discount_value / 100 ) : $discount_value;
        if ( $max_discount && $discount > $max_discount ) {
            $discount = $max_discount;
        }
        $discount = min( $discount, $amount );

        wp_send_json_success( array(
            'code'     => $code,
            'discount' => round( $discount, 2 ),
            'total'    => round( $amount - $discount, 2 ),
            'message'  => sprintf( __( 'Coupon applied! You save %s.', 'nsol-booking' ), number_format( $discount, 2 ) ),
        ) );
    }

    private function get_coupon_usage( $coupon_id ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " WHERE coupon_code = (SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_nsol_coupon_code' LIMIT 1)",
            $coupon_id
        ) );
    }

    private function calculate_coupon_discount( $code, $amount ) {
        $coupons = get_posts( array(
            'post_type'      => 'nsol_coupon',
            'posts_per_page' => 1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array( 'key' => '_nsol_coupon_code', 'value' => $code ),
            ),
        ) );
        if ( empty( $coupons ) ) {
            return 0;
        }
        $type  = get_post_meta( $coupons[0]->ID, '_nsol_coupon_discount_type', true );
        $value = floatval( get_post_meta( $coupons[0]->ID, '_nsol_coupon_discount_value', true ) );
        $max   = floatval( get_post_meta( $coupons[0]->ID, '_nsol_coupon_max_discount', true ) );
        $discount = 'percentage' === $type ? $amount * ( $value / 100 ) : $value;
        if ( $max && $discount > $max ) {
            $discount = $max;
        }
        return min( $discount, $amount );
    }

    private function get_or_create_customer( $email, $name ) {
        if ( email_exists( $email ) ) {
            return get_user_by( 'email', $email );
        }
        if ( is_user_logged_in() ) {
            return wp_get_current_user();
        }
        return null;
    }

    private function get_or_create_booking_product() {
        $product_id = get_option( 'nsol_booking_product_id' );
        if ( $product_id && 'product' === get_post_type( $product_id ) ) {
            return $product_id;
        }

        $product = array(
            'post_title'   => __( 'Booking Service', 'nsol-booking' ),
            'post_content' => __( 'Booking service product for NSOL Booking.', 'nsol-booking' ),
            'post_status'  => 'publish',
            'post_type'    => 'product',
        );
        $product_id = wp_insert_post( $product );
        if ( $product_id ) {
            wp_set_object_terms( $product_id, 'simple', 'product_type' );
            update_post_meta( $product_id, '_virtual', 'yes' );
            update_post_meta( $product_id, '_sold_individually', 'yes' );
            update_post_meta( $product_id, '_price', 0 );
            update_post_meta( $product_id, '_regular_price', 0 );
            update_option( 'nsol_booking_product_id', $product_id );
        }
        return $product_id;
    }

    private function is_booking_page() {
        $form_page_id    = (int) get_option( 'nsol_booking_form' );
        $dashboard_page_id = (int) get_option( 'nsol_booking_dashboard' );

        if ( is_page() ) {
            $current_page_id = get_queried_object_id();
            if ( $current_page_id === $form_page_id || $current_page_id === $dashboard_page_id ) {
                return true;
            }
        }

        global $post;
        if ( $post ) {
            if ( has_shortcode( $post->post_content, 'nsol_booking_form' ) ) {
                return true;
            }
            if ( has_shortcode( $post->post_content, 'nsol_booking_dashboard' ) ) {
                return true;
            }
            if ( has_block( 'nsol-booking/booking-form', $post ) ) {
                return true;
            }
        }

        $widget_text = get_option( 'widget_text' );
        if ( is_array( $widget_text ) ) {
            foreach ( $widget_text as $widget ) {
                if ( is_array( $widget ) && isset( $widget['text'] ) && strpos( $widget['text'], '[nsol_booking_form' ) !== false ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function verify_nonce() {
        $nonce = $_REQUEST['nonce'] ?? '';
        if ( ! wp_verify_nonce( $nonce, 'nsol_booking_frontend_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'nsol-booking' ) ) );
        }
    }
}
