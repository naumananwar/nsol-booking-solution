<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_CPT_Staff {

    public function __construct() {
        add_action( 'init', array( $this, 'register' ) );
        add_filter( 'manage_nsol_staff_posts_columns', array( $this, 'columns' ) );
        add_action( 'manage_nsol_staff_posts_custom_column', array( $this, 'column_data' ), 10, 2 );
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_meta' ) );
    }

    public function register() {
        $labels = array(
            'name'               => __( 'Staff', 'nsol-booking' ),
            'singular_name'      => __( 'Staff Member', 'nsol-booking' ),
            'add_new'            => __( 'Add Staff', 'nsol-booking' ),
            'add_new_item'       => __( 'Add New Staff Member', 'nsol-booking' ),
            'edit_item'          => __( 'Edit Staff Member', 'nsol-booking' ),
            'view_item'          => __( 'View Staff Member', 'nsol-booking' ),
            'search_items'       => __( 'Search Staff', 'nsol-booking' ),
            'not_found'          => __( 'No staff found', 'nsol-booking' ),
            'all_items'          => __( 'Staff', 'nsol-booking' ),
            'menu_name'          => __( 'Staff', 'nsol-booking' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'nsol-booking',
            'supports'           => array( 'title', 'editor', 'thumbnail' ),
            'capability_type'    => 'post',
            'capabilities'       => array(
                'create_posts' => 'manage_options',
            ),
            'map_meta_cap'       => true,
            'show_in_rest'       => true,
        );

        register_post_type( 'nsol_staff', $args );
    }

    public function columns( $columns ) {
        unset( $columns['date'] );
        $columns['email']       = __( 'Email', 'nsol-booking' );
        $columns['phone']       = __( 'Phone', 'nsol-booking' );
        $columns['services']    = __( 'Services', 'nsol-booking' );
        $columns['bookings']    = __( 'Bookings', 'nsol-booking' );
        return $columns;
    }

    public function column_data( $column, $post_id ) {
        switch ( $column ) {
            case 'email':
                echo esc_html( get_post_meta( $post_id, '_nsol_staff_email', true ) ?: '--' );
                break;
            case 'phone':
                echo esc_html( get_post_meta( $post_id, '_nsol_staff_phone', true ) ?: '--' );
                break;
            case 'services':
                $services = get_post_meta( $post_id, '_nsol_staff_services', true ) ?: array();
                echo esc_html( implode( ', ', array_map( 'get_the_title', $services ) ) ?: '--' );
                break;
            case 'bookings':
                $count = $this->get_booking_count( $post_id );
                echo esc_html( $count );
                break;
        }
    }

    private function get_booking_count( $staff_id ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " WHERE staff_id = %d",
            $staff_id
        ) );
    }

    public function add_meta_boxes() {
        add_meta_box(
            'nsol_staff_details',
            __( 'Staff Details', 'nsol-booking' ),
            array( $this, 'render_meta_box' ),
            'nsol_staff',
            'normal',
            'high'
        );
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'nsol_staff_meta', '_nsol_staff_nonce' );

        $email    = get_post_meta( $post->ID, '_nsol_staff_email', true );
        $phone    = get_post_meta( $post->ID, '_nsol_staff_phone', true );
        $color    = get_post_meta( $post->ID, '_nsol_staff_color', true );
        $services = get_post_meta( $post->ID, '_nsol_staff_services', true ) ?: array();
        ?>
        <table class="form-table">
            <tr>
                <th><label for="nsol_staff_email"><?php esc_html_e( 'Email', 'nsol-booking' ); ?></label></th>
                <td><input type="email" id="nsol_staff_email" name="nsol_staff_email" value="<?php echo esc_attr( $email ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_staff_phone"><?php esc_html_e( 'Phone', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_staff_phone" name="nsol_staff_phone" value="<?php echo esc_attr( $phone ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_staff_color"><?php esc_html_e( 'Color', 'nsol-booking' ); ?></label></th>
                <td><input type="color" id="nsol_staff_color" name="nsol_staff_color" value="<?php echo esc_attr( $color ?: '#46b450' ); ?>" /></td>
            </tr>
            <tr>
                <th><label><?php esc_html_e( 'Assigned Services', 'nsol-booking' ); ?></label></th>
                <td>
                    <select name="nsol_staff_services[]" multiple style="min-height:150px;width:300px;">
                        <?php
                        $all_services = get_posts( array(
                            'post_type'      => 'nsol_service',
                            'posts_per_page' => -1,
                            'post_status'    => 'publish',
                            'orderby'        => 'title',
                            'order'          => 'ASC',
                        ) );
                        foreach ( $all_services as $service ) {
                            printf(
                                '<option value="%d" %s>%s</option>',
                                intval( $service->ID ),
                                in_array( $service->ID, $services, true ) ? 'selected' : '',
                                esc_html( $service->post_title )
                            );
                        }
                        ?>
                    </select>
                    <p class="description"><?php esc_html_e( 'Hold Ctrl/Cmd to select multiple services.', 'nsol-booking' ); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    public function save_meta( $post_id ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! isset( $_POST['_nsol_staff_nonce'] ) || ! wp_verify_nonce( $_POST['_nsol_staff_nonce'], 'nsol_staff_meta' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( isset( $_POST['nsol_staff_email'] ) ) {
            update_post_meta( $post_id, '_nsol_staff_email', sanitize_email( $_POST['nsol_staff_email'] ) );
        }
        if ( isset( $_POST['nsol_staff_phone'] ) ) {
            update_post_meta( $post_id, '_nsol_staff_phone', sanitize_text_field( $_POST['nsol_staff_phone'] ) );
        }
        if ( isset( $_POST['nsol_staff_color'] ) ) {
            update_post_meta( $post_id, '_nsol_staff_color', sanitize_text_field( $_POST['nsol_staff_color'] ) );
        }
        if ( isset( $_POST['nsol_staff_services'] ) ) {
            $services = array_map( 'intval', (array) $_POST['nsol_staff_services'] );
            update_post_meta( $post_id, '_nsol_staff_services', $services );
        } else {
            delete_post_meta( $post_id, '_nsol_staff_services' );
        }
    }
}
