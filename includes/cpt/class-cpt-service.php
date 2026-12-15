<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_CPT_Service {

    public function __construct() {
        add_action( 'init', array( $this, 'register' ) );
        add_filter( 'manage_nsol_service_posts_columns', array( $this, 'columns' ) );
        add_action( 'manage_nsol_service_posts_custom_column', array( $this, 'column_data' ), 10, 2 );
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_meta' ) );
    }

    public function register() {
        $labels = array(
            'name'               => __( 'Services', 'nsol-booking' ),
            'singular_name'      => __( 'Service', 'nsol-booking' ),
            'add_new'            => __( 'Add Service', 'nsol-booking' ),
            'add_new_item'       => __( 'Add New Service', 'nsol-booking' ),
            'edit_item'          => __( 'Edit Service', 'nsol-booking' ),
            'view_item'          => __( 'View Service', 'nsol-booking' ),
            'search_items'       => __( 'Search Services', 'nsol-booking' ),
            'not_found'          => __( 'No services found', 'nsol-booking' ),
            'all_items'          => __( 'Services', 'nsol-booking' ),
            'menu_name'          => __( 'Services', 'nsol-booking' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'nsol-booking',
            'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
            'capability_type'    => 'post',
            'capabilities'       => array(
                'create_posts' => 'manage_options',
            ),
            'map_meta_cap'       => true,
            'show_in_rest'       => true,
            'menu_icon'          => 'dashicons-cart',
        );

        register_post_type( 'nsol_service', $args );
    }

    public function columns( $columns ) {
        unset( $columns['date'] );
        $columns['duration']    = __( 'Duration', 'nsol-booking' );
        $columns['price']       = __( 'Price', 'nsol-booking' );
        $columns['capacity']    = __( 'Capacity', 'nsol-booking' );
        $columns['bookings']    = __( 'Bookings', 'nsol-booking' );
        return $columns;
    }

    public function column_data( $column, $post_id ) {
        switch ( $column ) {
            case 'duration':
                $duration = get_post_meta( $post_id, '_nsol_service_duration', true );
                echo esc_html( $duration ? $duration . ' ' . __( 'min', 'nsol-booking' ) : '--' );
                break;
            case 'price':
                $price = get_post_meta( $post_id, '_nsol_service_price', true );
                $currency = get_option( 'nsol_booking_currency', 'USD' );
                $symbols = array( 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'INR' => '₹', 'AUD' => 'A$', 'CAD' => 'C$', 'JPY' => '¥' );
                $symbol = isset( $symbols[ $currency ] ) ? $symbols[ $currency ] : $currency . ' ';
                echo esc_html( $price ? $symbol . number_format( (float) $price, 2 ) : '--' );
                break;
            case 'capacity':
                $capacity = get_post_meta( $post_id, '_nsol_service_capacity', true );
                echo esc_html( $capacity ? $capacity : '1' );
                break;
            case 'bookings':
                $count = $this->get_booking_count( $post_id );
                echo esc_html( $count );
                break;
        }
    }

    private function get_booking_count( $service_id ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " WHERE service_id = %d",
            $service_id
        ) );
    }

    public function add_meta_boxes() {
        add_meta_box(
            'nsol_service_details',
            __( 'Service Details', 'nsol-booking' ),
            array( $this, 'render_meta_box' ),
            'nsol_service',
            'normal',
            'high'
        );
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'nsol_service_meta', '_nsol_service_nonce' );

        $duration = get_post_meta( $post->ID, '_nsol_service_duration', true );
        $price    = get_post_meta( $post->ID, '_nsol_service_price', true );
        $capacity = get_post_meta( $post->ID, '_nsol_service_capacity', true );
        $buffer_before = get_post_meta( $post->ID, '_nsol_service_buffer_before', true );
        $buffer_after  = get_post_meta( $post->ID, '_nsol_service_buffer_after', true );
        $color     = get_post_meta( $post->ID, '_nsol_service_color', true );
        $category  = get_post_meta( $post->ID, '_nsol_service_category', true );
        $deposit_type  = get_post_meta( $post->ID, '_nsol_service_deposit_type', true );
        $deposit_amount = get_post_meta( $post->ID, '_nsol_service_deposit_amount', true );
        ?>
        <table class="form-table">
            <tr>
                <th><label for="nsol_service_duration"><?php esc_html_e( 'Duration (minutes)', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_service_duration" name="nsol_service_duration" value="<?php echo esc_attr( $duration ?: 60 ); ?>" min="1" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_service_price"><?php esc_html_e( 'Price', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_service_price" name="nsol_service_price" value="<?php echo esc_attr( $price ?: '0' ); ?>" min="0" step="0.01" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_service_capacity"><?php esc_html_e( 'Capacity (max people per slot)', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_service_capacity" name="nsol_service_capacity" value="<?php echo esc_attr( $capacity ?: 1 ); ?>" min="1" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_service_buffer_before"><?php esc_html_e( 'Buffer Before (minutes)', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_service_buffer_before" name="nsol_service_buffer_before" value="<?php echo esc_attr( $buffer_before ?: 0 ); ?>" min="0" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_service_buffer_after"><?php esc_html_e( 'Buffer After (minutes)', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_service_buffer_after" name="nsol_service_buffer_after" value="<?php echo esc_attr( $buffer_after ?: 0 ); ?>" min="0" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_service_color"><?php esc_html_e( 'Color', 'nsol-booking' ); ?></label></th>
                <td><input type="color" id="nsol_service_color" name="nsol_service_color" value="<?php echo esc_attr( $color ?: '#0073aa' ); ?>" /></td>
            </tr>
            <tr>
                <th><label for="nsol_service_category"><?php esc_html_e( 'Category', 'nsol-booking' ); ?></label></th>
                <td>
                    <select id="nsol_service_category" name="nsol_service_category">
                        <option value=""><?php esc_html_e( 'None', 'nsol-booking' ); ?></option>
                        <?php
                        $terms = get_terms( array( 'taxonomy' => 'nsol_service_category', 'hide_empty' => false ) );
                        foreach ( $terms as $term ) {
                            printf(
                                '<option value="%s" %s>%s</option>',
                                esc_attr( $term->term_id ),
                                selected( $category, $term->term_id, false ),
                                esc_html( $term->name )
                            );
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="nsol_service_deposit_type"><?php esc_html_e( 'Deposit Type', 'nsol-booking' ); ?></label></th>
                <td>
                    <select id="nsol_service_deposit_type" name="nsol_service_deposit_type">
                        <option value=""><?php esc_html_e( 'No deposit', 'nsol-booking' ); ?></option>
                        <option value="fixed" <?php selected( $deposit_type, 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'nsol-booking' ); ?></option>
                        <option value="percentage" <?php selected( $deposit_type, 'percentage' ); ?>><?php esc_html_e( 'Percentage', 'nsol-booking' ); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="nsol_service_deposit_amount"><?php esc_html_e( 'Deposit Amount', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_service_deposit_amount" name="nsol_service_deposit_amount" value="<?php echo esc_attr( $deposit_amount ?: '' ); ?>" min="0" step="0.01" class="regular-text" /></td>
            </tr>
        </table>
        <?php
    }

    public function save_meta( $post_id ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! isset( $_POST['_nsol_service_nonce'] ) || ! wp_verify_nonce( $_POST['_nsol_service_nonce'], 'nsol_service_meta' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $fields = array(
            '_nsol_service_duration'       => 'intval',
            '_nsol_service_price'          => 'floatval',
            '_nsol_service_capacity'       => 'intval',
            '_nsol_service_buffer_before'  => 'intval',
            '_nsol_service_buffer_after'   => 'intval',
            '_nsol_service_color'          => 'sanitize_text_field',
            '_nsol_service_category'       => 'intval',
            '_nsol_service_deposit_type'   => 'sanitize_text_field',
            '_nsol_service_deposit_amount' => 'floatval',
        );

        foreach ( $fields as $meta_key => $sanitize_cb ) {
            if ( isset( $_POST[ $meta_key ] ) ) {
                $value = call_user_func( $sanitize_cb, $_POST[ $meta_key ] );
                update_post_meta( $post_id, $meta_key, $value );
            }
        }
    }
}
