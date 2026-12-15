<div class="wrap nsol-booking-settings">
    <h1><?php esc_html_e( 'NSOL Booking Settings', 'nsol-booking' ); ?></h1>
    
    <?php settings_errors( 'nsol_booking_messages' ); ?>
    
    <form method="post" action="">
        <?php wp_nonce_field( 'nsol_booking_settings' ); ?>
        
        <table class="form-table">
            <tbody>
                <tr>
                    <th scope="row"><label for="nsol_booking_auto_approve"><?php esc_html_e( 'Auto Approve Bookings', 'nsol-booking' ); ?></label></th>
                    <td>
                        <select id="nsol_booking_auto_approve" name="nsol_booking_auto_approve">
                            <option value="yes" <?php selected( get_option( 'nsol_booking_auto_approve' ), 'yes' ); ?>><?php esc_html_e( 'Yes', 'nsol-booking' ); ?></option>
                            <option value="no" <?php selected( get_option( 'nsol_booking_auto_approve' ), 'no' ); ?>><?php esc_html_e( 'No (Manual Approval)', 'nsol-booking' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_allow_cancel"><?php esc_html_e( 'Allow Cancellation', 'nsol-booking' ); ?></label></th>
                    <td>
                        <select id="nsol_booking_allow_cancel" name="nsol_booking_allow_cancel">
                            <option value="yes" <?php selected( get_option( 'nsol_booking_allow_cancel' ), 'yes' ); ?>><?php esc_html_e( 'Yes', 'nsol-booking' ); ?></option>
                            <option value="no" <?php selected( get_option( 'nsol_booking_allow_cancel' ), 'no' ); ?>><?php esc_html_e( 'No', 'nsol-booking' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_cancel_before"><?php esc_html_e( 'Cancel Before (hours)', 'nsol-booking' ); ?></label></th>
                    <td><input type="number" id="nsol_booking_cancel_before" name="nsol_booking_cancel_before" value="<?php echo esc_attr( get_option( 'nsol_booking_cancel_before', 24 ) ); ?>" min="0" class="regular-text" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_currency"><?php esc_html_e( 'Currency', 'nsol-booking' ); ?></label></th>
                    <td><input type="text" id="nsol_booking_currency" name="nsol_booking_currency" value="<?php echo esc_attr( get_option( 'nsol_booking_currency', 'USD' ) ); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_time_format"><?php esc_html_e( 'Time Format', 'nsol-booking' ); ?></label></th>
                    <td>
                        <select id="nsol_booking_time_format" name="nsol_booking_time_format">
                            <option value="12" <?php selected( get_option( 'nsol_booking_time_format' ), '12' ); ?>><?php esc_html_e( '12-hour', 'nsol-booking' ); ?></option>
                            <option value="24" <?php selected( get_option( 'nsol_booking_time_format' ), '24' ); ?>><?php esc_html_e( '24-hour', 'nsol-booking' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_week_starts_on"><?php esc_html_e( 'Week Starts On', 'nsol-booking' ); ?></label></th>
                    <td>
                        <select id="nsol_booking_week_starts_on" name="nsol_booking_week_starts_on">
                            <?php
                            $days = array( 'monday' => __( 'Monday', 'nsol-booking' ), 'tuesday' => __( 'Tuesday', 'nsol-booking' ), 'wednesday' => __( 'Wednesday', 'nsol-booking' ), 'thursday' => __( 'Thursday', 'nsol-booking' ), 'friday' => __( 'Friday', 'nsol-booking' ), 'saturday' => __( 'Saturday', 'nsol-booking' ), 'sunday' => __( 'Sunday', 'nsol-booking' ) );
                            foreach ( $days as $value => $label ) {
                                printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( get_option( 'nsol_booking_week_starts_on' ), $value, false ), esc_html( $label ) );
                            }
                            ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_max_future_days"><?php esc_html_e( 'Max Future Booking Days', 'nsol-booking' ); ?></label></th>
                    <td><input type="number" id="nsol_booking_max_future_days" name="nsol_booking_max_future_days" value="<?php echo esc_attr( get_option( 'nsol_booking_max_future_days', 90 ) ); ?>" min="1" class="regular-text" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_min_time_before"><?php esc_html_e( 'Minimum Time Before Booking (minutes)', 'nsol-booking' ); ?></label></th>
                    <td><input type="number" id="nsol_booking_min_time_before" name="nsol_booking_min_time_before" value="<?php echo esc_attr( get_option( 'nsol_booking_min_time_before', 60 ) ); ?>" min="0" class="regular-text" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_notify_admin"><?php esc_html_e( 'Notify Admin on Booking', 'nsol-booking' ); ?></label></th>
                    <td>
                        <select id="nsol_booking_notify_admin" name="nsol_booking_notify_admin">
                            <option value="yes" <?php selected( get_option( 'nsol_booking_notify_admin' ), 'yes' ); ?>><?php esc_html_e( 'Yes', 'nsol-booking' ); ?></option>
                            <option value="no" <?php selected( get_option( 'nsol_booking_notify_admin' ), 'no' ); ?>><?php esc_html_e( 'No', 'nsol-booking' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_notify_customer"><?php esc_html_e( 'Notify Customer on Booking', 'nsol-booking' ); ?></label></th>
                    <td>
                        <select id="nsol_booking_notify_customer" name="nsol_booking_notify_customer">
                            <option value="yes" <?php selected( get_option( 'nsol_booking_notify_customer' ), 'yes' ); ?>><?php esc_html_e( 'Yes', 'nsol-booking' ); ?></option>
                            <option value="no" <?php selected( get_option( 'nsol_booking_notify_customer' ), 'no' ); ?>><?php esc_html_e( 'No', 'nsol-booking' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_from_email"><?php esc_html_e( 'From Email', 'nsol-booking' ); ?></label></th>
                    <td><input type="email" id="nsol_booking_from_email" name="nsol_booking_from_email" value="<?php echo esc_attr( get_option( 'nsol_booking_from_email', get_option( 'admin_email' ) ) ); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_from_name"><?php esc_html_e( 'From Name', 'nsol-booking' ); ?></label></th>
                    <td><input type="text" id="nsol_booking_from_name" name="nsol_booking_from_name" value="<?php echo esc_attr( get_option( 'nsol_booking_from_name', get_bloginfo( 'name' ) ) ); ?>" class="regular-text" /></td>
                </tr>
            </tbody>
        </table>

        <h2 class="nsol-settings-section-title"><?php esc_html_e( 'Frontend Color Scheme', 'nsol-booking' ); ?></h2>
        <p class="description"><?php esc_html_e( 'Customize the colors of the booking form and customer dashboard on the frontend.', 'nsol-booking' ); ?></p>
        <table class="form-table">
            <tbody>
                <tr>
                    <th scope="row"><label for="nsol_booking_color_primary"><?php esc_html_e( 'Primary Color', 'nsol-booking' ); ?></label></th>
                    <td>
                        <input type="color" id="nsol_booking_color_primary" name="nsol_booking_color_primary" value="<?php echo esc_attr( get_option( 'nsol_booking_color_primary', '#2563eb' ) ); ?>" />
                        <input type="text" class="small-text nsol-color-hex" value="<?php echo esc_attr( get_option( 'nsol_booking_color_primary', '#2563eb' ) ); ?>" />
                        <p class="description"><?php esc_html_e( 'Main color for buttons, active steps, selected dates.', 'nsol-booking' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_color_secondary"><?php esc_html_e( 'Secondary Color', 'nsol-booking' ); ?></label></th>
                    <td>
                        <input type="color" id="nsol_booking_color_secondary" name="nsol_booking_color_secondary" value="<?php echo esc_attr( get_option( 'nsol_booking_color_secondary', '#1e40af' ) ); ?>" />
                        <input type="text" class="small-text nsol-color-hex" value="<?php echo esc_attr( get_option( 'nsol_booking_color_secondary', '#1e40af' ) ); ?>" />
                        <p class="description"><?php esc_html_e( 'Hover/dark accent for buttons and interactive elements.', 'nsol-booking' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_color_accent"><?php esc_html_e( 'Accent Color', 'nsol-booking' ); ?></label></th>
                    <td>
                        <input type="color" id="nsol_booking_color_accent" name="nsol_booking_color_accent" value="<?php echo esc_attr( get_option( 'nsol_booking_color_accent', '#f59e0b' ) ); ?>" />
                        <input type="text" class="small-text nsol-color-hex" value="<?php echo esc_attr( get_option( 'nsol_booking_color_accent', '#f59e0b' ) ); ?>" />
                        <p class="description"><?php esc_html_e( 'Highlights, badges, special indicators.', 'nsol-booking' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_color_background"><?php esc_html_e( 'Background Color', 'nsol-booking' ); ?></label></th>
                    <td>
                        <input type="color" id="nsol_booking_color_background" name="nsol_booking_color_background" value="<?php echo esc_attr( get_option( 'nsol_booking_color_background', '#ffffff' ) ); ?>" />
                        <input type="text" class="small-text nsol-color-hex" value="<?php echo esc_attr( get_option( 'nsol_booking_color_background', '#ffffff' ) ); ?>" />
                        <p class="description"><?php esc_html_e( 'Form container and card backgrounds.', 'nsol-booking' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_color_text"><?php esc_html_e( 'Text Color', 'nsol-booking' ); ?></label></th>
                    <td>
                        <input type="color" id="nsol_booking_color_text" name="nsol_booking_color_text" value="<?php echo esc_attr( get_option( 'nsol_booking_color_text', '#1f2937' ) ); ?>" />
                        <input type="text" class="small-text nsol-color-hex" value="<?php echo esc_attr( get_option( 'nsol_booking_color_text', '#1f2937' ) ); ?>" />
                        <p class="description"><?php esc_html_e( 'Primary text color on light backgrounds.', 'nsol-booking' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="nsol_booking_color_light_bg"><?php esc_html_e( 'Light Background', 'nsol-booking' ); ?></label></th>
                    <td>
                        <input type="color" id="nsol_booking_color_light_bg" name="nsol_booking_color_light_bg" value="<?php echo esc_attr( get_option( 'nsol_booking_color_light_bg', '#f8fafc' ) ); ?>" />
                        <input type="text" class="small-text nsol-color-hex" value="<?php echo esc_attr( get_option( 'nsol_booking_color_light_bg', '#f8fafc' ) ); ?>" />
                        <p class="description"><?php esc_html_e( 'Subtituted background for cards, tooltips, summaries.', 'nsol-booking' ); ?></p>
                    </td>
                </tr>
            </tbody>
        </table>

        <p class="submit">
            <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Settings', 'nsol-booking' ); ?>" />
        </p>
    </form>
</div>
