<div class="wrap nsol-booking-availability">
    <h1><?php esc_html_e( 'Availability Management', 'nsol-booking' ); ?></h1>
    
    <div class="nsol-availability-tabs">
        <nav class="nav-tab-wrapper">
            <a href="#tab-working-hours" class="nav-tab nav-tab-active" data-tab="working-hours"><?php esc_html_e( 'Working Hours', 'nsol-booking' ); ?></a>
            <a href="#tab-breaks" class="nav-tab" data-tab="breaks"><?php esc_html_e( 'Breaks', 'nsol-booking' ); ?></a>
            <a href="#tab-days-off" class="nav-tab" data-tab="days-off"><?php esc_html_e( 'Days Off', 'nsol-booking' ); ?></a>
        </nav>

        <div class="nsol-tab-content" id="tab-working-hours">
            <p>
                <label><?php esc_html_e( 'Staff Member:', 'nsol-booking' ); ?></label>
                <select id="nsol-av-staff-filter">
                    <option value=""><?php esc_html_e( 'All Staff', 'nsol-booking' ); ?></option>
                    <?php
                    $staff_members = get_posts( array( 'post_type' => 'nsol_staff', 'posts_per_page' => -1, 'post_status' => 'publish' ) );
                    foreach ( $staff_members as $staff ) {
                        printf( '<option value="%d">%s</option>', intval( $staff->ID ), esc_html( $staff->post_title ) );
                    }
                    ?>
                </select>
            </p>
            <table class="wp-list-table widefat fixed striped" id="nsol-availability-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Day', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Staff', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Start Time', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'End Time', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Slot Duration', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Max Bookings', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'nsol-booking' ); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
            <button class="button button-primary" id="nsol-add-availability"><?php esc_html_e( 'Add Availability', 'nsol-booking' ); ?></button>
        </div>

        <div class="nsol-tab-content" id="tab-breaks" style="display:none;">
            <p>
                <label><?php esc_html_e( 'Staff Member:', 'nsol-booking' ); ?></label>
                <select id="nsol-breaks-staff-filter">
                    <option value=""><?php esc_html_e( 'All Staff', 'nsol-booking' ); ?></option>
                    <?php foreach ( $staff_members as $staff ) : ?>
                        <option value="<?php echo intval( $staff->ID ); ?>"><?php echo esc_html( $staff->post_title ); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <table class="wp-list-table widefat fixed striped" id="nsol-breaks-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Staff', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Day/Specific Date', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Start', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'End', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'nsol-booking' ); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
            <button class="button button-primary" id="nsol-add-break"><?php esc_html_e( 'Add Break', 'nsol-booking' ); ?></button>
        </div>

        <div class="nsol-tab-content" id="tab-days-off" style="display:none;">
            <p>
                <label><?php esc_html_e( 'Staff Member:', 'nsol-booking' ); ?></label>
                <select id="nsol-days-off-staff-filter">
                    <option value=""><?php esc_html_e( 'All Staff', 'nsol-booking' ); ?></option>
                    <?php foreach ( $staff_members as $staff ) : ?>
                        <option value="<?php echo intval( $staff->ID ); ?>"><?php echo esc_html( $staff->post_title ); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <table class="wp-list-table widefat fixed striped" id="nsol-days-off-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Staff', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Title', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'From', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'To', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Recurring', 'nsol-booking' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'nsol-booking' ); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
            <button class="button button-primary" id="nsol-add-day-off"><?php esc_html_e( 'Add Day Off', 'nsol-booking' ); ?></button>
        </div>
    </div>
</div>
