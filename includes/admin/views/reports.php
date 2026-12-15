<div class="wrap nsol-booking-reports">
    <h1><?php esc_html_e( 'Reports & Analytics', 'nsol-booking' ); ?></h1>
    
    <div class="nsol-reports-grid">
        <div class="nsol-report-card">
            <h3><?php esc_html_e( 'Bookings by Status', 'nsol-booking' ); ?></h3>
            <?php
            global $wpdb;
            $table = $wpdb->prefix . NSOL_BOOKING_TABLE_BOOKINGS;
            $status_counts = $wpdb->get_results( "SELECT status, COUNT(*) as count FROM $table GROUP BY status" );
            if ( $status_counts ) : ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead><tr><th><?php esc_html_e( 'Status', 'nsol-booking' ); ?></th><th><?php esc_html_e( 'Count', 'nsol-booking' ); ?></th></tr></thead>
                    <tbody>
                        <?php foreach ( $status_counts as $row ) : ?>
                            <tr><td><?php echo esc_html( $row->status ); ?></td><td><?php echo intval( $row->count ); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p><?php esc_html_e( 'No data yet.', 'nsol-booking' ); ?></p>
            <?php endif; ?>
        </div>

        <div class="nsol-report-card">
            <h3><?php esc_html_e( 'Revenue by Service', 'nsol-booking' ); ?></h3>
            <?php
            $revenue = $wpdb->get_results( "SELECT service_id, SUM(total_amount) as revenue, COUNT(*) as bookings FROM $table WHERE status IN ('approved','completed') GROUP BY service_id ORDER BY revenue DESC" );
            if ( $revenue ) : ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead><tr><th><?php esc_html_e( 'Service', 'nsol-booking' ); ?></th><th><?php esc_html_e( 'Revenue', 'nsol-booking' ); ?></th><th><?php esc_html_e( 'Bookings', 'nsol-booking' ); ?></th></tr></thead>
                    <tbody>
                        <?php foreach ( $revenue as $row ) : ?>
                            <tr>
                                <td><?php echo esc_html( get_the_title( $row->service_id ) ?: '--' ); ?></td>
                                <td><?php echo esc_html( number_format( $row->revenue, 2 ) ); ?></td>
                                <td><?php echo intval( $row->bookings ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p><?php esc_html_e( 'No data yet.', 'nsol-booking' ); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="nsol-reports-tools" style="margin-top:20px;">
        <h3><?php esc_html_e( 'Export', 'nsol-booking' ); ?></h3>
        <form method="get" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
            <input type="hidden" name="action" value="nsol_export_bookings" />
            <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'nsol_booking_admin_nonce' ) ); ?>" />
            <select name="status">
                <option value=""><?php esc_html_e( 'All Statuses', 'nsol-booking' ); ?></option>
                <option value="pending"><?php esc_html_e( 'Pending', 'nsol-booking' ); ?></option>
                <option value="approved"><?php esc_html_e( 'Approved', 'nsol-booking' ); ?></option>
                <option value="completed"><?php esc_html_e( 'Completed', 'nsol-booking' ); ?></option>
                <option value="cancelled"><?php esc_html_e( 'Cancelled', 'nsol-booking' ); ?></option>
            </select>
            <button type="submit" class="button"><?php esc_html_e( 'Export CSV', 'nsol-booking' ); ?></button>
        </form>
    </div>
</div>
