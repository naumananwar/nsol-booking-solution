<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_WooCommerce {

    public function __construct() {
        add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 3 );
        add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_item_data' ), 10, 2 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'checkout_create_order_line_item' ), 10, 4 );
        add_action( 'woocommerce_order_status_completed', array( $this, 'order_status_completed' ) );
        add_action( 'woocommerce_order_status_processing', array( $this, 'order_status_processing' ) );
        add_action( 'woocommerce_order_status_cancelled', array( $this, 'order_status_cancelled' ) );
        add_action( 'woocommerce_thankyou', array( $this, 'thankyou_page' ) );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'before_calculate_totals' ) );
        add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'my_account_orders_actions' ), 10, 2 );
    }

    public function add_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
        $booking_data = WC()->session->get( 'nsol_booking_data' );
        if ( $booking_data && isset( $booking_data['booking_data'] ) ) {
            $cart_item_data['nsol_booking_data'] = $booking_data['booking_data'];
            WC()->session->__unset( 'nsol_booking_data' );
        }
        return $cart_item_data;
    }

    public function display_cart_item_data( $item_data, $cart_item ) {
        if ( isset( $cart_item['nsol_booking_data'] ) ) {
            $booking = $cart_item['nsol_booking_data'];
            $item_data[] = array(
                'name'  => __( 'Service', 'nsol-booking' ),
                'value' => get_the_title( $booking['service_id'] ),
            );
            $item_data[] = array(
                'name'  => __( 'Date', 'nsol-booking' ),
                'value' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $booking['start_date'] ) ),
            );
            if ( ! empty( $booking['staff_id'] ) ) {
                $item_data[] = array(
                    'name'  => __( 'Staff', 'nsol-booking' ),
                    'value' => get_the_title( $booking['staff_id'] ),
                );
            }
        }
        return $item_data;
    }

    public function checkout_create_order_line_item( $item, $cart_item_key, $values, $order ) {
        if ( isset( $values['nsol_booking_data'] ) ) {
            $item->update_meta_data( '_nsol_booking_data', $values['nsol_booking_data'] );
        }
    }

    public function before_calculate_totals( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }
        foreach ( $cart->get_cart() as $cart_item ) {
            if ( isset( $cart_item['nsol_booking_data'] ) ) {
                $booking = $cart_item['nsol_booking_data'];
                $cart_item['data']->set_price( floatval( $booking['total_amount'] ) );
            }
        }
    }

    public function order_status_completed( $order_id ) {
        $this->sync_order_bookings( $order_id, 'completed' );
    }

    public function order_status_processing( $order_id ) {
        $this->sync_order_bookings( $order_id, 'approved' );
    }

    public function order_status_cancelled( $order_id ) {
        $this->sync_order_bookings( $order_id, 'cancelled' );
    }

    public function thankyou_page( $order_id ) {
        $order = wc_get_order( $order_id );
        $booking_created = false;
        foreach ( $order->get_items() as $item ) {
            $booking_data = $item->get_meta( '_nsol_booking_data' );
            if ( $booking_data && ! isset( $booking_data['booking_id'] ) ) {
                $booking_data['order_id'] = $order_id;
                $booking_data['paid_amount'] = $booking_data['deposit_amount'] > 0 ? $booking_data['deposit_amount'] : $booking_data['total_amount'];
                $booking_id = nsol_booking()->booking_manager->create_booking( $booking_data );
                if ( ! is_wp_error( $booking_id ) ) {
                    $item->update_meta_data( '_nsol_booking_id', $booking_id );
                    $item->save();
                    $booking_created = true;

                    global $wpdb;
                    $wpdb->update(
                        $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS,
                        array( 'order_id' => $order_id, 'paid_amount' => $booking_data['paid_amount'] ),
                        array( 'id' => $booking_id ),
                        array( '%d', '%f' ),
                        array( '%d' )
                    );
                }
            }
        }
        if ( $booking_created ) {
            echo '<p>' . esc_html__( 'Your booking has been confirmed. Thank you!', 'nsol-booking' ) . '</p>';
        }
    }

    private function sync_order_bookings( $order_id, $status ) {
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS,
            array( 'status' => $status ),
            array( 'order_id' => $order_id ),
            array( '%s' ),
            array( '%d' )
        );
    }

    public function my_account_orders_actions( $actions, $order ) {
        foreach ( $order->get_items() as $item ) {
            $booking_id = $item->get_meta( '_nsol_booking_id' );
            if ( $booking_id ) {
                $actions['view-booking'] = array(
                    'name' => __( 'View Booking', 'nsol-booking' ),
                    'url'  => home_url( '/my-account/view-booking/' . $booking_id ),
                );
            }
        }
        return $actions;
    }
}
