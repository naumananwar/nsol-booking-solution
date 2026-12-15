<div class="wrap nsol-booking-dashboard">
    <h1><?php esc_html_e( 'NSOL Booking Dashboard', 'nsol-booking' ); ?></h1>

    <div class="nsol-stats-grid">
        <div class="nsol-stat-card">
            <span class="nsol-stat-number"><?php echo esc_html( $stats['total_bookings'] ); ?></span>
            <span class="nsol-stat-label"><?php esc_html_e( 'Total Bookings', 'nsol-booking' ); ?></span>
        </div>
        <div class="nsol-stat-card nsol-stat-pending">
            <span class="nsol-stat-number"><?php echo esc_html( $stats['pending'] ); ?></span>
            <span class="nsol-stat-label"><?php esc_html_e( 'Pending', 'nsol-booking' ); ?></span>
        </div>
        <div class="nsol-stat-card nsol-stat-approved">
            <span class="nsol-stat-number"><?php echo esc_html( $stats['approved'] ); ?></span>
            <span class="nsol-stat-label"><?php esc_html_e( 'Approved', 'nsol-booking' ); ?></span>
        </div>
        <div class="nsol-stat-card nsol-stat-completed">
            <span class="nsol-stat-number"><?php echo esc_html( $stats['completed'] ); ?></span>
            <span class="nsol-stat-label"><?php esc_html_e( 'Completed', 'nsol-booking' ); ?></span>
        </div>
        <div class="nsol-stat-card nsol-stat-cancelled">
            <span class="nsol-stat-number"><?php echo esc_html( $stats['cancelled'] ); ?></span>
            <span class="nsol-stat-label"><?php esc_html_e( 'Cancelled', 'nsol-booking' ); ?></span>
        </div>
        <div class="nsol-stat-card nsol-stat-today">
            <span class="nsol-stat-number"><?php echo esc_html( $stats['today_bookings'] ); ?></span>
            <span class="nsol-stat-label"><?php esc_html_e( 'Today\'s Bookings', 'nsol-booking' ); ?></span>
        </div>
        <div class="nsol-stat-card nsol-stat-revenue">
            <span class="nsol-stat-number"><?php echo esc_html( number_format( $stats['total_revenue'], 2 ) ); ?></span>
            <span class="nsol-stat-label"><?php esc_html_e( 'Total Revenue', 'nsol-booking' ); ?></span>
        </div>
        <div class="nsol-stat-card nsol-stat-paid">
            <span class="nsol-stat-number"><?php echo esc_html( number_format( $stats['total_paid'], 2 ) ); ?></span>
            <span class="nsol-stat-label"><?php esc_html_e( 'Total Paid', 'nsol-booking' ); ?></span>
        </div>
    </div>

    <div class="nsol-dashboard-sections">
        <div class="nsol-dashboard-section">
            <h2><?php esc_html_e( 'Recent Bookings', 'nsol-booking' ); ?></h2>
            <?php
            global $wpdb;
            $recent = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " ORDER BY created_at DESC LIMIT 10" );
            if ( $recent ) : ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'ID', 'nsol-booking' ); ?></th>
                            <th><?php esc_html_e( 'Customer', 'nsol-booking' ); ?></th>
                            <th><?php esc_html_e( 'Service', 'nsol-booking' ); ?></th>
                            <th><?php esc_html_e( 'Date', 'nsol-booking' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'nsol-booking' ); ?></th>
                            <th><?php esc_html_e( 'Amount', 'nsol-booking' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $recent as $booking ) : ?>
                            <tr>
                                <td>#<?php echo intval( $booking->id ); ?></td>
                                <td><?php echo esc_html( $booking->customer_name ); ?></td>
                                <td><?php echo esc_html( get_the_title( $booking->service_id ) ?: '--' ); ?></td>
                                <td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $booking->start_date ) ) ); ?></td>
                                <td><span class="nsol-status nsol-status--<?php echo esc_attr( $booking->status ); ?>"><?php echo esc_html( $booking->status ); ?></span></td>
                                <td><?php echo esc_html( number_format( $booking->total_amount, 2 ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p><?php esc_html_e( 'No bookings yet.', 'nsol-booking' ); ?></p>
            <?php endif; ?>
        </div>

        <div class="nsol-dashboard-section">
            <h2><?php esc_html_e( 'Quick Links', 'nsol-booking' ); ?></h2>
            <ul class="nsol-quick-links">
                <li><a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=nsol_service' ) ); ?>" class="button"><?php esc_html_e( 'Add Service', 'nsol-booking' ); ?></a></li>
                <li><a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=nsol_staff' ) ); ?>" class="button"><?php esc_html_e( 'Add Staff', 'nsol-booking' ); ?></a></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-booking-calendar' ) ); ?>" class="button"><?php esc_html_e( 'View Calendar', 'nsol-booking' ); ?></a></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-booking-availability' ) ); ?>" class="button"><?php esc_html_e( 'Manage Availability', 'nsol-booking' ); ?></a></li>
                <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-booking-settings' ) ); ?>" class="button"><?php esc_html_e( 'Settings', 'nsol-booking' ); ?></a></li>
            </ul>
        </div>
    </div>
</div>
