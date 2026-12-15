<?php
/**
 * Uninstall NSOL Booking Solution
 *
 * @package NSOL_Booking
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$keep_data = get_option( 'nsol_booking_keep_data_on_uninstall', 'no' );

if ( 'yes' !== $keep_data ) {
    global $wpdb;

    $tables = array(
        $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS,
        $wpdb->prefix . NSOL_BOOKING_TABLE_AVAILABILITY,
        $wpdb->prefix . NSOL_BOOKING_TABLE_BREAKS,
        $wpdb->prefix . NSOL_BOOKING_TABLE_DAYS_OFF,
        $wpdb->prefix . NSOL_BOOKING_TABLE_CUSTOM_FIELDS,
        $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKING_META,
    );

    foreach ( $tables as $table ) {
        $wpdb->query( "DROP TABLE IF EXISTS $table" );
    }

    $post_types = array( 'nsol_service', 'nsol_staff', 'nsol_booking', 'nsol_location', 'nsol_coupon' );
    foreach ( $post_types as $post_type ) {
        $posts = get_posts( array(
            'post_type'      => $post_type,
            'posts_per_page' => -1,
            'post_status'    => 'any',
            'fields'         => 'ids',
        ) );
        foreach ( $posts as $post_id ) {
            wp_delete_post( $post_id, true );
        }
    }

    $options = array(
        'nsol_booking_auto_approve',
        'nsol_booking_allow_cancel',
        'nsol_booking_cancel_before',
        'nsol_booking_currency',
        'nsol_booking_price_format',
        'nsol_booking_time_format',
        'nsol_booking_date_format',
        'nsol_booking_week_starts_on',
        'nsol_booking_max_future_days',
        'nsol_booking_min_time_before',
        'nsol_booking_notify_admin',
        'nsol_booking_notify_customer',
        'nsol_booking_from_email',
        'nsol_booking_from_name',
        'nsol_booking_db_version',
        'nsol_booking_product_id',
        'nsol_booking_dashboard',
        'nsol_booking_form',
        'nsol_booking_keep_data_on_uninstall',
    );

    foreach ( $options as $option ) {
        delete_option( $option );
    }

    foreach ( $post_types as $post_type ) {
        $term_ids = get_terms( array(
            'taxonomy'   => $post_type . '_category',
            'hide_empty' => false,
            'fields'     => 'ids',
        ) );
        foreach ( $term_ids as $term_id ) {
            wp_delete_term( $term_id, $post_type . '_category' );
        }
    }

    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'nsol\_email\_%'" );

    wp_clear_scheduled_hook( 'nsol_booking_daily_maintenance' );
    flush_rewrite_rules();
}
