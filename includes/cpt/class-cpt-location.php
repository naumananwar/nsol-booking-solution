<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_CPT_Location {

    public function __construct() {
        add_action( 'init', array( $this, 'register' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_meta' ) );
    }

    public function register() {
        $labels = array(
            'name'               => __( 'Locations', 'nsol-booking' ),
            'singular_name'      => __( 'Location', 'nsol-booking' ),
            'add_new'            => __( 'Add Location', 'nsol-booking' ),
            'add_new_item'       => __( 'Add New Location', 'nsol-booking' ),
            'edit_item'          => __( 'Edit Location', 'nsol-booking' ),
            'view_item'          => __( 'View Location', 'nsol-booking' ),
            'search_items'       => __( 'Search Locations', 'nsol-booking' ),
            'not_found'          => __( 'No locations found', 'nsol-booking' ),
            'all_items'          => __( 'Locations', 'nsol-booking' ),
            'menu_name'          => __( 'Locations', 'nsol-booking' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'nsol-booking',
            'supports'           => array( 'title', 'editor' ),
            'capability_type'    => 'post',
            'capabilities'       => array(
                'create_posts' => 'manage_options',
            ),
            'map_meta_cap'       => true,
            'show_in_rest'       => true,
        );

        register_post_type( 'nsol_location', $args );
    }

    public function add_meta_boxes() {
        add_meta_box(
            'nsol_location_details',
            __( 'Location Details', 'nsol-booking' ),
            array( $this, 'render_meta_box' ),
            'nsol_location',
            'normal',
            'high'
        );
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'nsol_location_meta', '_nsol_location_nonce' );

        $address   = get_post_meta( $post->ID, '_nsol_location_address', true );
        $city      = get_post_meta( $post->ID, '_nsol_location_city', true );
        $state     = get_post_meta( $post->ID, '_nsol_location_state', true );
        $zip       = get_post_meta( $post->ID, '_nsol_location_zip', true );
        $country   = get_post_meta( $post->ID, '_nsol_location_country', true );
        $lat       = get_post_meta( $post->ID, '_nsol_location_lat', true );
        $lng       = get_post_meta( $post->ID, '_nsol_location_lng', true );
        $phone     = get_post_meta( $post->ID, '_nsol_location_phone', true );
        ?>
        <table class="form-table">
            <tr>
                <th><label for="nsol_location_address"><?php esc_html_e( 'Address', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_location_address" name="nsol_location_address" value="<?php echo esc_attr( $address ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_location_city"><?php esc_html_e( 'City', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_location_city" name="nsol_location_city" value="<?php echo esc_attr( $city ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_location_state"><?php esc_html_e( 'State', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_location_state" name="nsol_location_state" value="<?php echo esc_attr( $state ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_location_zip"><?php esc_html_e( 'ZIP Code', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_location_zip" name="nsol_location_zip" value="<?php echo esc_attr( $zip ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_location_country"><?php esc_html_e( 'Country', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_location_country" name="nsol_location_country" value="<?php echo esc_attr( $country ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_location_lat"><?php esc_html_e( 'Latitude', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_location_lat" name="nsol_location_lat" value="<?php echo esc_attr( $lat ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_location_lng"><?php esc_html_e( 'Longitude', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_location_lng" name="nsol_location_lng" value="<?php echo esc_attr( $lng ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_location_phone"><?php esc_html_e( 'Phone', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_location_phone" name="nsol_location_phone" value="<?php echo esc_attr( $phone ?: '' ); ?>" class="regular-text" /></td>
            </tr>
        </table>
        <?php
    }

    public function save_meta( $post_id ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! isset( $_POST['_nsol_location_nonce'] ) || ! wp_verify_nonce( $_POST['_nsol_location_nonce'], 'nsol_location_meta' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $fields = array(
            '_nsol_location_address' => 'sanitize_text_field',
            '_nsol_location_city'    => 'sanitize_text_field',
            '_nsol_location_state'   => 'sanitize_text_field',
            '_nsol_location_zip'     => 'sanitize_text_field',
            '_nsol_location_country' => 'sanitize_text_field',
            '_nsol_location_lat'     => 'sanitize_text_field',
            '_nsol_location_lng'     => 'sanitize_text_field',
            '_nsol_location_phone'   => 'sanitize_text_field',
        );

        foreach ( $fields as $key => $sanitize ) {
            if ( isset( $_POST[ $key ] ) ) {
                update_post_meta( $post_id, $key, call_user_func( $sanitize, $_POST[ $key ] ) );
            }
        }
    }
}
