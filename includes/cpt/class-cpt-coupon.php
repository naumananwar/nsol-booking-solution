<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_CPT_Coupon {

    public function __construct() {
        add_action( 'init', array( $this, 'register' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_meta' ) );
    }

    public function register() {
        $labels = array(
            'name'               => __( 'Coupons', 'nsol-booking' ),
            'singular_name'      => __( 'Coupon', 'nsol-booking' ),
            'add_new'            => __( 'Add Coupon', 'nsol-booking' ),
            'add_new_item'       => __( 'Add New Coupon', 'nsol-booking' ),
            'edit_item'          => __( 'Edit Coupon', 'nsol-booking' ),
            'view_item'          => __( 'View Coupon', 'nsol-booking' ),
            'search_items'       => __( 'Search Coupons', 'nsol-booking' ),
            'not_found'          => __( 'No coupons found', 'nsol-booking' ),
            'all_items'          => __( 'Coupons', 'nsol-booking' ),
            'menu_name'          => __( 'Coupons', 'nsol-booking' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'nsol-booking',
            'supports'           => array( 'title' ),
            'capability_type'    => 'post',
            'capabilities'       => array(
                'create_posts' => 'manage_options',
            ),
            'map_meta_cap'       => true,
            'show_in_rest'       => true,
        );

        register_post_type( 'nsol_coupon', $args );
    }

    public function add_meta_boxes() {
        add_meta_box(
            'nsol_coupon_details',
            __( 'Coupon Details', 'nsol-booking' ),
            array( $this, 'render_meta_box' ),
            'nsol_coupon',
            'normal',
            'high'
        );
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'nsol_coupon_meta', '_nsol_coupon_nonce' );

        $code          = get_post_meta( $post->ID, '_nsol_coupon_code', true );
        $discount_type = get_post_meta( $post->ID, '_nsol_coupon_discount_type', true );
        $discount_val  = get_post_meta( $post->ID, '_nsol_coupon_discount_value', true );
        $min_total     = get_post_meta( $post->ID, '_nsol_coupon_min_total', true );
        $max_discount  = get_post_meta( $post->ID, '_nsol_coupon_max_discount', true );
        $usage_limit   = get_post_meta( $post->ID, '_nsol_coupon_usage_limit', true );
        $expiry        = get_post_meta( $post->ID, '_nsol_coupon_expiry', true );
        $services      = get_post_meta( $post->ID, '_nsol_coupon_services', true ) ?: array();
        ?>
        <table class="form-table">
            <tr>
                <th><label for="nsol_coupon_code"><?php esc_html_e( 'Coupon Code', 'nsol-booking' ); ?></label></th>
                <td><input type="text" id="nsol_coupon_code" name="nsol_coupon_code" value="<?php echo esc_attr( $code ?: $post->post_title ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_coupon_discount_type"><?php esc_html_e( 'Discount Type', 'nsol-booking' ); ?></label></th>
                <td>
                    <select id="nsol_coupon_discount_type" name="nsol_coupon_discount_type">
                        <option value="percentage" <?php selected( $discount_type, 'percentage' ); ?>><?php esc_html_e( 'Percentage', 'nsol-booking' ); ?></option>
                        <option value="fixed" <?php selected( $discount_type, 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'nsol-booking' ); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="nsol_coupon_discount_value"><?php esc_html_e( 'Discount Value', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_coupon_discount_value" name="nsol_coupon_discount_value" value="<?php echo esc_attr( $discount_val ?: '' ); ?>" min="0" step="0.01" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_coupon_min_total"><?php esc_html_e( 'Minimum Total', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_coupon_min_total" name="nsol_coupon_min_total" value="<?php echo esc_attr( $min_total ?: '' ); ?>" min="0" step="0.01" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_coupon_max_discount"><?php esc_html_e( 'Maximum Discount', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_coupon_max_discount" name="nsol_coupon_max_discount" value="<?php echo esc_attr( $max_discount ?: '' ); ?>" min="0" step="0.01" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="nsol_coupon_usage_limit"><?php esc_html_e( 'Usage Limit', 'nsol-booking' ); ?></label></th>
                <td><input type="number" id="nsol_coupon_usage_limit" name="nsol_coupon_usage_limit" value="<?php echo esc_attr( $usage_limit ?: '' ); ?>" min="0" class="regular-text" placeholder="<?php esc_attr_e( 'Unlimited', 'nsol-booking' ); ?>" /></td>
            </tr>
            <tr>
                <th><label for="nsol_coupon_expiry"><?php esc_html_e( 'Expiry Date', 'nsol-booking' ); ?></label></th>
                <td><input type="date" id="nsol_coupon_expiry" name="nsol_coupon_expiry" value="<?php echo esc_attr( $expiry ?: '' ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label><?php esc_html_e( 'Apply to Services', 'nsol-booking' ); ?></label></th>
                <td>
                    <select name="nsol_coupon_services[]" multiple style="min-height:100px;width:300px;">
                        <option value="all" <?php echo in_array( 'all', $services, true ) ? 'selected' : ''; ?>><?php esc_html_e( 'All Services', 'nsol-booking' ); ?></option>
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
                </td>
            </tr>
        </table>
        <?php
    }

    public function save_meta( $post_id ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! isset( $_POST['_nsol_coupon_nonce'] ) || ! wp_verify_nonce( $_POST['_nsol_coupon_nonce'], 'nsol_coupon_meta' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $fields = array(
            '_nsol_coupon_code'          => 'sanitize_text_field',
            '_nsol_coupon_discount_type'  => 'sanitize_text_field',
            '_nsol_coupon_discount_value' => 'floatval',
            '_nsol_coupon_min_total'      => 'floatval',
            '_nsol_coupon_max_discount'   => 'floatval',
            '_nsol_coupon_usage_limit'    => 'intval',
            '_nsol_coupon_expiry'         => 'sanitize_text_field',
        );

        foreach ( $fields as $key => $sanitize ) {
            if ( isset( $_POST[ $key ] ) ) {
                update_post_meta( $post_id, $key, call_user_func( $sanitize, $_POST[ $key ] ) );
            }
        }

        if ( isset( $_POST['nsol_coupon_services'] ) ) {
            $services = array_map( 'sanitize_text_field', (array) $_POST['nsol_coupon_services'] );
            update_post_meta( $post_id, '_nsol_coupon_services', $services );
        }
    }
}
