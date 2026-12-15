<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Shortcode {

    public function __construct() {
        add_shortcode( 'nsol_booking_form', array( $this, 'render_form' ) );
        add_shortcode( 'nsol_booking_dashboard', array( $this, 'render_dashboard' ) );
    }

    public function render_form( $atts ) {
        $atts = shortcode_atts( array(
            'service_id'   => 0,
            'staff_id'     => 0,
            'location_id'  => 0,
            'mode'         => 'wizard',
            'show_coupon'  => 'yes',
            'title'        => '',
        ), $atts );

        wp_enqueue_style( 'nsol-booking-frontend' );
        wp_enqueue_script( 'nsol-booking-frontend' );

        $steps = array(
            __( 'Service', 'nsol-booking' ),
            __( 'Staff', 'nsol-booking' ),
            __( 'Date & Time', 'nsol-booking' ),
            __( 'Details', 'nsol-booking' ),
            __( 'Confirm', 'nsol-booking' ),
        );

        ob_start();
        ?>
        <div class="nsol-booking-wrap" data-mode="<?php echo esc_attr( $atts['mode'] ); ?>" data-service-id="<?php echo intval( $atts['service_id'] ); ?>" data-staff-id="<?php echo intval( $atts['staff_id'] ); ?>" data-location-id="<?php echo intval( $atts['location_id'] ); ?>">
            <?php if ( $atts['title'] ) : ?>
                <h2 class="nsol-booking-title"><?php echo esc_html( $atts['title'] ); ?></h2>
            <?php endif; ?>

            <ul class="nsol-progress-steps">
                <?php foreach ( $steps as $i => $label ) : ?>
                    <li class="nsol-progress-step <?php echo 0 === $i ? 'active' : ''; ?>" data-step="<?php echo intval( $i ); ?>">
                        <span class="nsol-step-icon"><?php echo intval( $i + 1 ); ?></span>
                        <span class="nsol-step-label"><?php echo esc_html( $label ); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="nsol-booking-form">
                <div class="nsol-form-step nsol-step-service">
                    <h3><?php esc_html_e( 'Choose a Service', 'nsol-booking' ); ?></h3>
                    <p class="nsol-step-desc"><?php esc_html_e( 'Select the service you would like to book.', 'nsol-booking' ); ?></p>
                    <div class="nsol-service-grid"></div>
                </div>

                <div class="nsol-form-step nsol-step-staff">
                    <h3><?php esc_html_e( 'Choose Staff', 'nsol-booking' ); ?></h3>
                    <p class="nsol-step-desc"><?php esc_html_e( 'Select a preferred staff member or leave as "Any" for auto-assignment.', 'nsol-booking' ); ?></p>
                    <select name="nsol_staff" class="nsol-select nsol-staff-select">
                        <option value=""><?php esc_html_e( '-- Any available staff --', 'nsol-booking' ); ?></option>
                    </select>
                </div>

                <div class="nsol-form-step nsol-step-location">
                    <h3><?php esc_html_e( 'Choose Location', 'nsol-booking' ); ?></h3>
                    <p class="nsol-step-desc"><?php esc_html_e( 'Select a location for your appointment.', 'nsol-booking' ); ?></p>
                    <select name="nsol_location" class="nsol-select nsol-location-select">
                        <option value=""><?php esc_html_e( '-- Select location --', 'nsol-booking' ); ?></option>
                    </select>
                </div>

                <div class="nsol-form-step nsol-step-datetime">
                    <h3><?php esc_html_e( 'Pick Date & Time', 'nsol-booking' ); ?></h3>
                    <p class="nsol-step-desc"><?php esc_html_e( 'Choose a date and available time slot.', 'nsol-booking' ); ?></p>
                    <div class="nsol-date-time-section">
                        <div class="nsol-date-col">
                            <h4><?php esc_html_e( 'Select Date', 'nsol-booking' ); ?></h4>
                            <div class="nsol-datepicker-wrap">
                                <div class="nsol-datepicker"></div>
                            </div>
                        </div>
                        <div class="nsol-time-col">
                            <h4><?php esc_html_e( 'Available Times', 'nsol-booking' ); ?></h4>
                            <div class="nsol-time-slots"></div>
                        </div>
                    </div>
                </div>

                <div class="nsol-form-step nsol-step-details">
                    <h3><?php esc_html_e( 'Your Information', 'nsol-booking' ); ?></h3>
                    <p class="nsol-step-desc"><?php esc_html_e( 'Fill in your details to complete the booking.', 'nsol-booking' ); ?></p>
                    <div class="nsol-form-fields">
                        <p>
                            <label><?php esc_html_e( 'Full Name', 'nsol-booking' ); ?> <span class="nsol-required">*</span></label>
                            <input type="text" name="nsol_customer_name" class="nsol-input" required placeholder="<?php esc_attr_e( 'Enter your name', 'nsol-booking' ); ?>" />
                        </p>
                        <p>
                            <label><?php esc_html_e( 'Email Address', 'nsol-booking' ); ?> <span class="nsol-required">*</span></label>
                            <input type="email" name="nsol_customer_email" class="nsol-input" required placeholder="<?php esc_attr_e( 'Enter your email', 'nsol-booking' ); ?>" />
                        </p>
                        <p>
                            <label><?php esc_html_e( 'Phone Number', 'nsol-booking' ); ?></label>
                            <input type="tel" name="nsol_customer_phone" class="nsol-input" placeholder="<?php esc_attr_e( 'Enter your phone number', 'nsol-booking' ); ?>" />
                        </p>
                        <div class="nsol-custom-fields"></div>
                        <?php if ( 'yes' === $atts['show_coupon'] ) : ?>
                            <p class="nsol-coupon-field">
                                <label><?php esc_html_e( 'Coupon Code', 'nsol-booking' ); ?></label>
                                <span class="nsol-coupon-input-group">
                                    <input type="text" name="nsol_coupon" class="nsol-input nsol-coupon-input" placeholder="<?php esc_attr_e( 'Enter coupon code', 'nsol-booking' ); ?>" />
                                    <button type="button" class="nsol-coupon-apply"><?php esc_html_e( 'Apply', 'nsol-booking' ); ?></button>
                                </span>
                                <span class="nsol-coupon-message"></span>
                            </p>
                        <?php endif; ?>
                        <p>
                            <label><?php esc_html_e( 'Special Notes', 'nsol-booking' ); ?></label>
                            <textarea name="nsol_notes" class="nsol-input" rows="3" placeholder="<?php esc_attr_e( 'Any special requests or notes...', 'nsol-booking' ); ?>"></textarea>
                        </p>
                    </div>
                </div>

                <div class="nsol-form-step nsol-step-summary">
                    <h3><?php esc_html_e( 'Review & Confirm', 'nsol-booking' ); ?></h3>
                    <p class="nsol-step-desc"><?php esc_html_e( 'Please review your booking details before confirming.', 'nsol-booking' ); ?></p>
                    <div class="nsol-booking-summary"></div>
                    <button type="button" class="nsol-btn nsol-btn-success nsol-submit-btn">
                        <?php esc_html_e( 'Confirm Booking', 'nsol-booking' ); ?>
                    </button>
                </div>

                <div class="nsol-form-navigation">
                    <button type="button" class="nsol-btn nsol-btn-secondary nsol-prev-btn"><?php esc_html_e( '&larr; Back', 'nsol-booking' ); ?></button>
                    <button type="button" class="nsol-btn nsol-btn-primary nsol-next-btn"><?php esc_html_e( 'Continue &rarr;', 'nsol-booking' ); ?></button>
                </div>

                <div class="nsol-loading" style="display:none;">
                    <div class="nsol-spinner"></div>
                    <p><?php esc_html_e( 'Processing...', 'nsol-booking' ); ?></p>
                </div>
                <div class="nsol-message"></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_dashboard( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '<p>' . esc_html__( 'Please log in to view your bookings.', 'nsol-booking' ) . '</p>';
        }

        $current_user = wp_get_current_user();
        global $wpdb;
        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " WHERE customer_email = %s ORDER BY start_date DESC",
            $current_user->user_email
        ) );

        wp_enqueue_style( 'nsol-booking-frontend' );

        $status_labels = array(
            'pending'   => __( 'Pending', 'nsol-booking' ),
            'approved'  => __( 'Approved', 'nsol-booking' ),
            'completed' => __( 'Completed', 'nsol-booking' ),
            'cancelled' => __( 'Cancelled', 'nsol-booking' ),
            'no-show'   => __( 'No Show', 'nsol-booking' ),
        );

        ob_start();
        ?>
        <div class="nsol-dashboard-wrap">
            <div class="nsol-dashboard-header">
                <h2><?php esc_html_e( 'My Bookings', 'nsol-booking' ); ?></h2>
                <a href="<?php echo esc_url( get_permalink( get_option( 'nsol_booking_form' ) ) ); ?>" class="nsol-btn nsol-btn-primary nsol-dashboard-btn-new">
                    <?php esc_html_e( '+ New Booking', 'nsol-booking' ); ?>
                </a>
            </div>
            <?php if ( $bookings ) : ?>
                <div class="nsol-bookings-cards">
                    <?php foreach ( $bookings as $b ) : ?>
                        <div class="nsol-booking-card nsol-booking-card--<?php echo esc_attr( $b->status ); ?>">
                            <div class="nsol-booking-card-head">
                                <span class="nsol-booking-id">#<?php echo intval( $b->id ); ?></span>
                                <span class="nsol-badge nsol-badge--<?php echo esc_attr( $b->status ); ?>">
                                    <?php echo esc_html( isset( $status_labels[ $b->status ] ) ? $status_labels[ $b->status ] : $b->status ); ?>
                                </span>
                            </div>
                            <div class="nsol-booking-card-body">
                                <div class="nsol-booking-card-row">
                                    <span class="nsol-booking-card-label"><?php esc_html_e( 'Service', 'nsol-booking' ); ?></span>
                                    <span class="nsol-booking-card-value"><?php echo esc_html( get_the_title( $b->service_id ) ?: '--' ); ?></span>
                                </div>
                                <?php if ( ! empty( $b->staff_id ) ) : ?>
                                <div class="nsol-booking-card-row">
                                    <span class="nsol-booking-card-label"><?php esc_html_e( 'Staff', 'nsol-booking' ); ?></span>
                                    <span class="nsol-booking-card-value"><?php echo esc_html( get_the_title( $b->staff_id ) ?: '--' ); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="nsol-booking-card-row">
                                    <span class="nsol-booking-card-label"><?php esc_html_e( 'Date', 'nsol-booking' ); ?></span>
                                    <span class="nsol-booking-card-value"><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $b->start_date ) ) ); ?></span>
                                </div>
                                <div class="nsol-booking-card-row">
                                    <span class="nsol-booking-card-label"><?php esc_html_e( 'Time', 'nsol-booking' ); ?></span>
                                    <span class="nsol-booking-card-value"><?php echo esc_html( wp_date( get_option( 'time_format' ), strtotime( $b->start_date ) ) . ' - ' . wp_date( get_option( 'time_format' ), strtotime( $b->end_date ) ) ); ?></span>
                                </div>
                                <?php if ( $b->total_amount > 0 ) : ?>
                                <div class="nsol-booking-card-row">
                                    <span class="nsol-booking-card-label"><?php esc_html_e( 'Amount', 'nsol-booking' ); ?></span>
                                    <span class="nsol-booking-card-value nsol-amount"><?php echo esc_html( number_format( $b->total_amount, 2 ) ); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="nsol-booking-card-footer">
                                <?php if ( 'approved' === $b->status || 'pending' === $b->status ) : ?>
                                    <button class="nsol-btn nsol-btn-danger nsol-btn-sm nsol-cancel-booking" data-id="<?php echo intval( $b->id ); ?>">
                                        <?php esc_html_e( 'Cancel Booking', 'nsol-booking' ); ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <div class="nsol-empty-state">
                    <div class="nsol-empty-icon">&#128197;</div>
                    <p><?php esc_html_e( 'You don\'t have any bookings yet.', 'nsol-booking' ); ?></p>
                    <a href="<?php echo esc_url( get_permalink( get_option( 'nsol_booking_form' ) ) ); ?>" class="nsol-btn nsol-btn-primary">
                        <?php esc_html_e( 'Book an Appointment', 'nsol-booking' ); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
