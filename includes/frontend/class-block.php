<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Block {

    public function __construct() {
        add_action( 'init', array( $this, 'register_block' ) );
    }

    public function register_block() {
        wp_register_script(
            'nsol-booking-block-editor',
            NSOL_BOOKING_PLUGIN_URL . 'assets/js/block.js',
            array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-editor', 'wp-i18n' ),
            NSOL_BOOKING_VERSION,
            true
        );

        wp_register_style(
            'nsol-booking-block-editor',
            NSOL_BOOKING_PLUGIN_URL . 'assets/css/admin.css',
            array( 'wp-edit-blocks' ),
            NSOL_BOOKING_VERSION
        );

        register_block_type( 'nsol-booking/booking-form', array(
            'editor_script'   => 'nsol-booking-block-editor',
            'editor_style'    => 'nsol-booking-block-editor',
            'render_callback' => array( $this, 'render_block' ),
            'attributes'      => array(
                'service_id'  => array( 'type' => 'number', 'default' => 0 ),
                'staff_id'    => array( 'type' => 'number', 'default' => 0 ),
                'location_id' => array( 'type' => 'number', 'default' => 0 ),
                'mode'        => array( 'type' => 'string', 'default' => 'wizard' ),
                'show_coupon' => array( 'type' => 'string', 'default' => 'yes' ),
            ),
        ) );
    }

    public function render_block( $attributes ) {
        $shortcode_attrs = '';
        foreach ( $attributes as $key => $value ) {
            if ( ! empty( $value ) ) {
                $shortcode_attrs .= sprintf( ' %s="%s"', $key, esc_attr( $value ) );
            }
        }
        return do_shortcode( '[nsol_booking_form' . $shortcode_attrs . ']' );
    }
}
