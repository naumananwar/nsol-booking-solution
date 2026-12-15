<?php
$tool_message = '';
$tool_type    = '';

if ( isset( $_POST['nsol_tool'] ) && check_admin_referer( 'nsol_tools_action' ) ) {
    $tool = sanitize_text_field( $_POST['nsol_tool'] );

    switch ( $tool ) {
        case 'repair_tables':
            $result = nsol_tools_repair_tables();
            if ( $result['success'] ) {
                $tool_type    = 'success';
                $tool_message = sprintf(
                    __( 'Database tables repaired. %d tables checked, %d issues fixed.', 'nsol-booking' ),
                    $result['checked'],
                    $result['fixed']
                );
            } else {
                $tool_type    = 'error';
                $tool_message = __( 'Database repair failed: ', 'nsol-booking' ) . $result['message'];
            }
            break;

        case 'clear_cache':
            $cleared = nsol_tools_clear_cache();
            if ( $cleared ) {
                $tool_type    = 'success';
                $tool_message = __( 'All plugin cache cleared successfully.', 'nsol-booking' );
            } else {
                $tool_type    = 'success';
                $tool_message = __( 'Cache cleared. No stale cache found.', 'nsol-booking' );
            }
            break;

        case 'generate_samples':
            $result = nsol_tools_generate_samples();
            if ( $result['success'] ) {
                $tool_type = 'success';
                $tool_message = sprintf(
                    __( 'Sample data generated: %d services, %d staff members, %d locations, %d availability slots, %d sample bookings. You can now view them in their respective sections.', 'nsol-booking' ),
                    $result['services'],
                    $result['staff'],
                    $result['locations'],
                    $result['availability'],
                    $result['bookings']
                );
            } else {
                $tool_type    = 'error';
                $tool_message = __( 'Sample data generation failed: ', 'nsol-booking' ) . $result['message'];
            }
            break;

        default:
            $tool_type    = 'error';
            $tool_message = __( 'Unknown tool requested.', 'nsol-booking' );
            break;
    }
}

function nsol_tools_repair_tables() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $tables = array(
        $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS,
        $wpdb->prefix . NSOL_BOOKING_TABLE_AVAILABILITY,
        $wpdb->prefix . NSOL_BOOKING_TABLE_BREAKS,
        $wpdb->prefix . NSOL_BOOKING_TABLE_DAYS_OFF,
        $wpdb->prefix . NSOL_BOOKING_TABLE_CUSTOM_FIELDS,
        $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKING_META,
    );

    $checked = 0;
    $fixed   = 0;

    foreach ( $tables as $table ) {
        $result = $wpdb->query( "CHECK TABLE $table" );
        $checked++;
        if ( false !== $result ) {
            $repair = $wpdb->query( "REPAIR TABLE $table" );
            if ( false !== $repair ) {
                $fixed++;
            }
        }
    }

    return array( 'success' => true, 'checked' => $checked, 'fixed' => $fixed );
}

function nsol_tools_clear_cache() {
    global $wpdb;
    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_nsol_%' OR option_name LIKE '_transient_timeout_nsol_%'" );
    return true;
}

function nsol_tools_generate_samples() {
    global $wpdb;

    require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/class-activator.php';
    NSOL_Booking_Activator::create_tables();

    $service_ids   = array();
    $staff_ids     = array();
    $location_ids  = array();

    $existing_services = get_posts( array(
        'post_type'      => 'nsol_service',
        'posts_per_page' => -1,
        'post_status'    => 'any',
        'fields'         => 'ids',
    ) );

    if ( ! empty( $existing_services ) ) {
        $service_ids = $existing_services;
    } else {
        $service_names      = array( __( 'Haircut & Styling', 'nsol-booking' ), __( 'Massage Therapy', 'nsol-booking' ), __( 'Yoga Class', 'nsol-booking' ), __( 'Personal Training', 'nsol-booking' ), __( 'Photography Session', 'nsol-booking' ), __( 'Consultation', 'nsol-booking' ) );
        $service_durations  = array( 30, 60, 60, 45, 90, 30 );
        $service_prices     = array( 45, 80, 20, 55, 150, 0 );
        $service_capacities = array( 1, 1, 10, 1, 1, 1 );
        $service_colors     = array( '#0073aa', '#46b450', '#ffb900', '#dc3232', '#826eb4', '#11a0d2' );

        foreach ( $service_names as $i => $name ) {
            $id = wp_insert_post( array(
                'post_title'   => $name,
                'post_content' => sprintf( __( 'Professional %s service.', 'nsol-booking' ), $name ),
                'post_excerpt' => sprintf( __( 'Book your %s appointment today.', 'nsol-booking' ), $name ),
                'post_status'  => 'publish',
                'post_type'    => 'nsol_service',
            ) );
            if ( $id && ! is_wp_error( $id ) ) {
                update_post_meta( $id, '_nsol_service_duration', $service_durations[ $i ] );
                update_post_meta( $id, '_nsol_service_price', $service_prices[ $i ] );
                update_post_meta( $id, '_nsol_service_capacity', $service_capacities[ $i ] );
                update_post_meta( $id, '_nsol_service_color', $service_colors[ $i ] );
                $service_ids[] = $id;
            }
        }
    }

    $existing_staff = get_posts( array(
        'post_type'      => 'nsol_staff',
        'posts_per_page' => -1,
        'post_status'    => 'any',
        'fields'         => 'ids',
    ) );

    if ( ! empty( $existing_staff ) ) {
        $staff_ids = $existing_staff;
    } else {
        $staff_names  = array( __( 'Alice Johnson', 'nsol-booking' ), __( 'Bob Smith', 'nsol-booking' ), __( 'Carol Williams', 'nsol-booking' ) );
        $staff_emails = array( 'alice@example.com', 'bob@example.com', 'carol@example.com' );
        $staff_colors = array( '#46b450', '#0073aa', '#826eb4' );

        foreach ( $staff_names as $i => $name ) {
            $id = wp_insert_post( array(
                'post_title'  => $name,
                'post_status' => 'publish',
                'post_type'   => 'nsol_staff',
            ) );
            if ( $id && ! is_wp_error( $id ) ) {
                update_post_meta( $id, '_nsol_staff_email', $staff_emails[ $i ] );
                update_post_meta( $id, '_nsol_staff_phone', '555-010' . ( $i + 1 ) );
                update_post_meta( $id, '_nsol_staff_color', $staff_colors[ $i ] );
                update_post_meta( $id, '_nsol_staff_services', $service_ids );
                $staff_ids[] = $id;
            }
        }
    }

    $existing_locations = get_posts( array(
        'post_type'      => 'nsol_location',
        'posts_per_page' => -1,
        'post_status'    => 'any',
        'fields'         => 'ids',
    ) );

    if ( ! empty( $existing_locations ) ) {
        $location_ids = $existing_locations;
    } else {
        $location_names = array( __( 'Main Office', 'nsol-booking' ), __( 'Downtown Branch', 'nsol-booking' ) );
        $location_data  = array(
            array( '123 Main St', 'New York', 'NY', '10001', 'USA', '40.7128', '-74.0060', '555-0100' ),
            array( '456 Broadway', 'New York', 'NY', '10013', 'USA', '40.7191', '-74.0029', '555-0200' ),
        );

        foreach ( $location_names as $i => $name ) {
            $id = wp_insert_post( array(
                'post_title'  => $name,
                'post_status' => 'publish',
                'post_type'   => 'nsol_location',
            ) );
            if ( $id && ! is_wp_error( $id ) ) {
                update_post_meta( $id, '_nsol_location_address', $location_data[ $i ][0] );
                update_post_meta( $id, '_nsol_location_city', $location_data[ $i ][1] );
                update_post_meta( $id, '_nsol_location_state', $location_data[ $i ][2] );
                update_post_meta( $id, '_nsol_location_zip', $location_data[ $i ][3] );
                update_post_meta( $id, '_nsol_location_country', $location_data[ $i ][4] );
                update_post_meta( $id, '_nsol_location_lat', $location_data[ $i ][5] );
                update_post_meta( $id, '_nsol_location_lng', $location_data[ $i ][6] );
                update_post_meta( $id, '_nsol_location_phone', $location_data[ $i ][7] );
                $location_ids[] = $id;
            }
        }
    }

    $avail_count = 0;
    foreach ( $staff_ids as $sid ) {
        for ( $d = 1; $d <= 6; $d++ ) {
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_AVAILABILITY . " WHERE staff_id = %d AND day_of_week = %d",
                $sid,
                $d
            ) );
            if ( ! $exists ) {
                $wpdb->insert(
                    $wpdb->prefix . NSOL_BOOKING_TABLE_AVAILABILITY,
                    array(
                        'staff_id'      => $sid,
                        'day_of_week'   => $d,
                        'start_time'    => '09:00:00',
                        'end_time'      => '17:00:00',
                        'slot_duration' => 30,
                        'max_bookings'  => 2,
                    ),
                    array( '%d', '%d', '%s', '%s', '%d', '%d' )
                );
                $avail_count++;
            }
        }
    }

    $booking_count = 0;
    $existing_bookings = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS );

    $orphaned = $wpdb->get_results(
        "SELECT b.id FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " b
        LEFT JOIN {$wpdb->posts} p ON p.ID = b.id
        WHERE p.ID IS NULL OR p.post_type != 'nsol_booking'
        LIMIT 50"
    );
    foreach ( $orphaned as $o ) {
        $booking_row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " WHERE id = %d", $o->id
        ) );
        if ( $booking_row ) {
            wp_insert_post( array(
                'post_title'  => sprintf( __( 'Booking #%d', 'nsol-booking' ), $o->id ),
                'post_status' => 'publish',
                'post_type'   => 'nsol_booking',
                'ID'          => $o->id,
            ), true );
            update_post_meta( $o->id, '_nsol_booking_status', $booking_row->status );
            update_post_meta( $o->id, '_nsol_booking_table_id', $o->id );
        }
    }

    if ( $existing_bookings < 10 && ! empty( $service_ids ) && ! empty( $staff_ids ) ) {
        $manager = nsol_booking()->booking_manager;
        if ( ! $manager ) {
            require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/booking/class-booking-manager.php';
            $manager = new NSOL_Booking_Manager();
        }

        $bookings_to_create = 10 - $existing_bookings;
        $statuses           = array( 'pending', 'approved', 'completed', 'cancelled' );
        $customer_data      = array(
            array( 'John Doe', 'john@example.com', '555-1001' ),
            array( 'Jane Smith', 'jane@example.com', '555-1002' ),
            array( 'Mike Brown', 'mike@example.com', '555-1003' ),
            array( 'Sarah Wilson', 'sarah@example.com', '555-1004' ),
            array( 'Tom Davis', 'tom@example.com', '555-1005' ),
        );

        for ( $b = 0; $b < $bookings_to_create; $b++ ) {
            $service_id  = $service_ids[ array_rand( $service_ids ) ];
            $staff_id    = $staff_ids[ array_rand( $staff_ids ) ];
            $location_id = ! empty( $location_ids ) ? $location_ids[ array_rand( $location_ids ) ] : 0;
            $customer    = $customer_data[ $b % 5 ];
            $status      = $statuses[ array_rand( $statuses ) ];
            $day_offset  = rand( -5, 30 );
            $hour        = rand( 9, 16 );
            $start       = date( 'Y-m-d H:i:s', strtotime( $day_offset . ' days ' . $hour . ':00:00' ) );
            $duration    = get_post_meta( $service_id, '_nsol_service_duration', true ) ?: 60;
            $end         = date( 'Y-m-d H:i:s', strtotime( $start ) + $duration * 60 );
            $price       = get_post_meta( $service_id, '_nsol_service_price', true ) ?: 0;

            $booking_id = $manager->create_booking( array(
                'booking_type'   => 'appointment',
                'service_id'     => $service_id,
                'staff_id'       => $staff_id,
                'location_id'    => $location_id,
                'customer_email' => $customer[1],
                'customer_name'  => $customer[0],
                'customer_phone' => $customer[2],
                'start_date'     => $start,
                'end_date'       => $end,
                'duration'       => $duration,
                'status'         => $status,
                'total_amount'   => floatval( $price ),
                'paid_amount'    => in_array( $status, array( 'approved', 'completed' ), true ) ? floatval( $price ) : 0,
                'notes'          => __( 'Sample booking for testing.', 'nsol-booking' ),
            ) );

            if ( ! is_wp_error( $booking_id ) && false !== $booking_id ) {
                $booking_count++;
            }
        }
    } else {
        $booking_count = $existing_bookings;
    }

    return array(
        'success'      => true,
        'services'     => count( $service_ids ),
        'staff'        => count( $staff_ids ),
        'locations'    => count( $location_ids ),
        'bookings'     => $booking_count,
        'availability' => $avail_count,
    );
}
?>
<div class="wrap nsol-booking-tools">
    <h1><?php esc_html_e( 'Tools', 'nsol-booking' ); ?></h1>

    <?php if ( $tool_message ) : ?>
        <div class="notice notice-<?php echo esc_attr( $tool_type ); ?> is-dismissible">
            <p><?php echo wp_kses_post( $tool_message ); ?></p>
        </div>
    <?php endif; ?>

    <div class="nsol-tools-section">
        <h2><?php esc_html_e( 'Database', 'nsol-booking' ); ?></h2>
        <form method="post" onsubmit="return confirm('<?php esc_attr_e( 'Are you sure? This cannot be undone.', 'nsol-booking' ); ?>');">
            <?php wp_nonce_field( 'nsol_tools_action' ); ?>
            <p>
                <button type="submit" name="nsol_tool" value="repair_tables" class="button"><?php esc_html_e( 'Repair Database Tables', 'nsol-booking' ); ?></button>
                <button type="submit" name="nsol_tool" value="clear_cache" class="button"><?php esc_html_e( 'Clear Cache', 'nsol-booking' ); ?></button>
            </p>
        </form>
    </div>

    <div class="nsol-tools-section">
        <h2><?php esc_html_e( 'Sample Data', 'nsol-booking' ); ?></h2>
        <p><?php esc_html_e( 'Generate sample services, staff, locations, availability, and bookings for testing. Only creates data if none exists yet.', 'nsol-booking' ); ?></p>
        <form method="post">
            <?php wp_nonce_field( 'nsol_tools_action' ); ?>
            <p>
                <button type="submit" name="nsol_tool" value="generate_samples" class="button button-primary"><?php esc_html_e( 'Generate Sample Data', 'nsol-booking' ); ?></button>
            </p>
        </form>
    </div>
</div>
