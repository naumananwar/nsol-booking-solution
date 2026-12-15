<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_i18n {

    public function __construct() {
        add_action( 'init', array( $this, 'register_service_category_taxonomy' ) );
    }

    public function register_service_category_taxonomy() {
        $labels = array(
            'name'              => __( 'Service Categories', 'nsol-booking' ),
            'singular_name'     => __( 'Category', 'nsol-booking' ),
            'search_items'      => __( 'Search Categories', 'nsol-booking' ),
            'all_items'         => __( 'All Categories', 'nsol-booking' ),
            'parent_item'       => __( 'Parent Category', 'nsol-booking' ),
            'parent_item_colon' => __( 'Parent Category:', 'nsol-booking' ),
            'edit_item'         => __( 'Edit Category', 'nsol-booking' ),
            'update_item'       => __( 'Update Category', 'nsol-booking' ),
            'add_new_item'      => __( 'Add New Category', 'nsol-booking' ),
            'new_item_name'     => __( 'New Category Name', 'nsol-booking' ),
            'menu_name'         => __( 'Categories', 'nsol-booking' ),
        );

        register_taxonomy( 'nsol_service_category', 'nsol_service', array(
            'labels'            => $labels,
            'hierarchical'      => true,
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_menu'      => true,
            'show_in_rest'      => true,
            'capabilities'      => array(
                'manage_terms' => 'manage_options',
                'edit_terms'   => 'manage_options',
                'delete_terms' => 'manage_options',
                'assign_terms' => 'manage_options',
            ),
        ) );
    }
}
