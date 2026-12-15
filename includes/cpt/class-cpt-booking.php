<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_CPT_Booking {

    public function __construct() {
        add_action( 'init', array( $this, 'register' ) );
        add_filter( 'manage_nsol_booking_posts_columns', array( $this, 'columns' ) );
        add_action( 'manage_nsol_booking_posts_custom_column', array( $this, 'column_data' ), 10, 2 );
        add_filter( 'post_row_actions', array( $this, 'row_actions' ), 10, 2 );
        add_action( 'restrict_manage_posts', array( $this, 'filter_dropdowns' ) );
        add_filter( 'parse_query', array( $this, 'filter_query' ) );
    }

    public function register() {
        $labels = array(
            'name'               => __( 'Bookings', 'nsol-booking' ),
            'singular_name'      => __( 'Booking', 'nsol-booking' ),
            'add_new'            => __( 'Add Booking', 'nsol-booking' ),
            'add_new_item'       => __( 'Add New Booking', 'nsol-booking' ),
            'edit_item'          => __( 'Edit Booking', 'nsol-booking' ),
            'view_item'          => __( 'View Booking', 'nsol-booking' ),
            'search_items'       => __( 'Search Bookings', 'nsol-booking' ),
            'not_found'          => __( 'No bookings found', 'nsol-booking' ),
            'all_items'          => __( 'Bookings', 'nsol-booking' ),
            'menu_name'          => __( 'Bookings', 'nsol-booking' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'nsol-booking',
            'supports'           => false,
            'capability_type'    => 'post',
            'capabilities'       => array(
                'create_posts' => 'manage_options',
            ),
            'map_meta_cap'       => true,
            'show_in_rest'       => true,
        );

        register_post_type( 'nsol_booking', $args );
    }

    public function columns( $columns ) {
        $new_columns = array();
        $new_columns['cb']          = $columns['cb'];
        $new_columns['id']          = __( 'ID', 'nsol-booking' );
        $new_columns['customer']    = __( 'Customer', 'nsol-booking' );
        $new_columns['service']     = __( 'Service', 'nsol-booking' );
        $new_columns['staff']       = __( 'Staff', 'nsol-booking' );
        $new_columns['date_time']   = __( 'Date & Time', 'nsol-booking' );
        $new_columns['status']      = __( 'Status', 'nsol-booking' );
        $new_columns['total']       = __( 'Total', 'nsol-booking' );
        $new_columns['paid']        = __( 'Paid', 'nsol-booking' );
        return $new_columns;
    }

    public function column_data( $column, $post_id ) {
        $data = $this->get_booking_data( $post_id );

        switch ( $column ) {
            case 'id':
                echo '#' . intval( $post_id );
                break;
            case 'customer':
                echo esc_html( $data->customer_name ?: '--' );
                echo '<br><small>' . esc_html( $data->customer_email ?: '' ) . '</small>';
                break;
            case 'service':
                $service = get_post( $data->service_id );
                echo $service ? esc_html( $service->post_title ) : '--';
                break;
            case 'staff':
                $staff = get_post( $data->staff_id );
                echo $staff ? esc_html( $staff->post_title ) : '--';
                break;
            case 'date_time':
                echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $data->start_date ) ) );
                break;
            case 'status':
                $statuses = $this->get_statuses();
                $status_label = isset( $statuses[ $data->status ] ) ? $statuses[ $data->status ] : $data->status;
                printf( '<span class="nsol-status nsol-status--%s">%s</span>', esc_attr( $data->status ), esc_html( $status_label ) );
                break;
            case 'total':
                echo esc_html( number_format( $data->total_amount, 2 ) );
                break;
            case 'paid':
                echo esc_html( number_format( $data->paid_amount, 2 ) );
                break;
        }
    }

    public function row_actions( $actions, $post ) {
        if ( 'nsol_booking' !== $post->post_type ) {
            return $actions;
        }

        $actions['view']   = sprintf(
            '<a href="%s">%s</a>',
            admin_url( 'admin.php?page=nsol-booking-view&id=' . $post->ID ),
            __( 'View', 'nsol-booking' )
        );
        $actions['edit']   = sprintf(
            '<a href="%s">%s</a>',
            admin_url( 'admin.php?page=nsol-booking-edit&id=' . $post->ID ),
            __( 'Edit', 'nsol-booking' )
        );
        $actions['delete'] = sprintf(
            '<a href="%s" onclick="return confirm(\'%s\');">%s</a>',
            wp_nonce_url( admin_url( 'admin-post.php?action=nsol_delete_booking&id=' . $post->ID ), 'nsol_delete_booking' ),
            esc_js( __( 'Are you sure?', 'nsol-booking' ) ),
            __( 'Delete', 'nsol-booking' )
        );

        return $actions;
    }

    public function get_booking_data( $post_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " WHERE id = %d",
            $post_id
        ) );
    }

    public function get_statuses() {
        return array(
            'pending'    => __( 'Pending', 'nsol-booking' ),
            'approved'   => __( 'Approved', 'nsol-booking' ),
            'completed'  => __( 'Completed', 'nsol-booking' ),
            'cancelled'  => __( 'Cancelled', 'nsol-booking' ),
            'no_show'    => __( 'No Show', 'nsol-booking' ),
            'waiting'    => __( 'Waiting List', 'nsol-booking' ),
        );
    }

    public function filter_dropdowns() {
        global $typenow;
        if ( 'nsol_booking' !== $typenow ) {
            return;
        }

        $status = isset( $_GET['booking_status'] ) ? sanitize_text_field( $_GET['booking_status'] ) : '';
        ?>
        <select name="booking_status">
            <option value=""><?php esc_html_e( 'All statuses', 'nsol-booking' ); ?></option>
            <?php foreach ( $this->get_statuses() as $key => $label ) : ?>
                <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
            <?php endforeach; ?>
        </select>
        <?php
    }

    public function filter_query( $query ) {
        global $pagenow, $typenow;
        if ( 'edit.php' !== $pagenow || 'nsol_booking' !== $typenow || ! $query->is_main_query() ) {
            return;
        }

        if ( ! empty( $_GET['booking_status'] ) ) {
            $meta_query = $query->get( 'meta_query' ) ?: array();
            $meta_query[] = array(
                'key'   => '_nsol_booking_status',
                'value' => sanitize_text_field( $_GET['booking_status'] ),
            );
            $query->set( 'meta_query', $meta_query );
        }
    }
}
