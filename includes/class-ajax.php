<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Ajax {

    public function __construct() {
        add_action( 'wp_ajax_nsol_search_services', array( $this, 'search_services' ) );
        add_action( 'wp_ajax_nopriv_nsol_search_services', array( $this, 'search_services' ) );
    }

    public function search_services() {
        $nonce = $_REQUEST['nonce'] ?? '';
        if ( ! wp_verify_nonce( $nonce, 'nsol_booking_frontend_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid nonce.', 'nsol-booking' ) ) );
        }

        $search = sanitize_text_field( $_GET['q'] ?? '' );
        $services = get_posts( array(
            'post_type'      => 'nsol_service',
            'posts_per_page' => 10,
            'post_status'    => 'publish',
            's'              => $search,
        ) );

        $results = array();
        foreach ( $services as $s ) {
            $results[] = array(
                'id'    => $s->ID,
                'text'  => $s->post_title,
                'price' => get_post_meta( $s->ID, '_nsol_service_price', true ),
            );
        }

        wp_send_json_success( $results );
    }
}
