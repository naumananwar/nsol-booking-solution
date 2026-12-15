<div class="wrap nsol-booking-emails">
    <h1><?php esc_html_e( 'Email Templates', 'nsol-booking' ); ?></h1>
    
    <?php
    $email_types = array(
        'new_booking_admin'  => __( 'New Booking (Admin)', 'nsol-booking' ),
        'new_booking_customer' => __( 'New Booking (Customer)', 'nsol-booking' ),
        'booking_approved'   => __( 'Booking Approved', 'nsol-booking' ),
        'booking_cancelled'  => __( 'Booking Cancelled', 'nsol-booking' ),
        'booking_reminder'   => __( 'Booking Reminder', 'nsol-booking' ),
        'booking_followup'   => __( 'Follow-up', 'nsol-booking' ),
    );

    $active_tab = isset( $_GET['email_type'] ) ? sanitize_text_field( $_GET['email_type'] ) : 'new_booking_admin';
    ?>

    <nav class="nav-tab-wrapper">
        <?php foreach ( $email_types as $key => $label ) : ?>
            <a href="<?php echo esc_url( add_query_arg( 'email_type', $key ) ); ?>" class="nav-tab <?php echo $active_tab === $key ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
        <?php endforeach; ?>
    </nav>

    <?php
    $template = get_option( 'nsol_email_template_' . $active_tab, '' );
    $subject  = get_option( 'nsol_email_subject_' . $active_tab, '' );
    $enabled  = get_option( 'nsol_email_enabled_' . $active_tab, 'yes' );

    if ( isset( $_POST['save_email_template'] ) ) {
        check_admin_referer( 'nsol_email_template' );
        update_option( 'nsol_email_enabled_' . $active_tab, sanitize_text_field( $_POST['enabled'] ?? 'yes' ) );
        update_option( 'nsol_email_subject_' . $active_tab, sanitize_text_field( $_POST['subject'] ?? '' ) );
        update_option( 'nsol_email_template_' . $active_tab, wp_kses_post( $_POST['template'] ?? '' ) );
        echo '<div class="notice notice-success"><p>' . esc_html__( 'Email template saved.', 'nsol-booking' ) . '</p></div>';
        $template = get_option( 'nsol_email_template_' . $active_tab, '' );
        $subject  = get_option( 'nsol_email_subject_' . $active_tab, '' );
    }
    ?>

    <form method="post" style="margin-top:20px;">
        <?php wp_nonce_field( 'nsol_email_template' ); ?>
        <table class="form-table">
            <tr>
                <th><label><?php esc_html_e( 'Enable', 'nsol-booking' ); ?></label></th>
                <td>
                    <select name="enabled">
                        <option value="yes" <?php selected( $enabled, 'yes' ); ?>><?php esc_html_e( 'Yes', 'nsol-booking' ); ?></option>
                        <option value="no" <?php selected( $enabled, 'no' ); ?>><?php esc_html_e( 'No', 'nsol-booking' ); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="subject"><?php esc_html_e( 'Subject', 'nsol-booking' ); ?></label></th>
                <td><input type="text" name="subject" id="subject" value="<?php echo esc_attr( $subject ); ?>" class="large-text" /></td>
            </tr>
            <tr>
                <th><label for="template"><?php esc_html_e( 'Template', 'nsol-booking' ); ?></label></th>
                <td>
                    <p class="description"><?php esc_html_e( 'Available placeholders:', 'nsol-booking' ); ?> {customer_name}, {customer_email}, {service_name}, {staff_name}, {date}, {time}, {price}, {status}, {booking_id}, {site_name}, {cancel_url}</p>
                    <?php
                    wp_editor( $template, 'emailtemplate', array(
                        'textarea_name' => 'template',
                        'editor_height' => 300,
                        'media_buttons' => false,
                        'teeny'         => true,
                    ) );
                    ?>
                </td>
            </tr>
        </table>
        <p class="submit">
            <button type="submit" name="save_email_template" class="button button-primary"><?php esc_html_e( 'Save Template', 'nsol-booking' ); ?></button>
        </p>
    </form>
</div>
