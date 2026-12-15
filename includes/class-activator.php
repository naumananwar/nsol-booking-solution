<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Activator {

    public static function activate() {
        self::check_dependencies();
        self::create_tables();
        self::create_pages();
        self::set_default_options();
        self::flush_rewrite_rules();
    }

    private static function check_dependencies() {
        if ( version_compare( PHP_VERSION, NSOL_BOOKING_MINIMUM_PHP_VERSION, '<' ) ) {
            deactivate_plugins( NSOL_BOOKING_PLUGIN_BASENAME );
            wp_die(
                esc_html__( 'NSOL Booking Solution requires PHP 7.4 or higher.', 'nsol-booking' )
            );
        }
    }

    public static function create_tables() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $tables = array();

        $tables[ NSOL_BOOKING_TABLE_BOOKINGS ] = "CREATE TABLE {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKINGS . " (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_type varchar(50) NOT NULL DEFAULT 'appointment',
            service_id bigint(20) UNSIGNED NOT NULL,
            staff_id bigint(20) UNSIGNED DEFAULT NULL,
            location_id bigint(20) UNSIGNED DEFAULT NULL,
            customer_id bigint(20) UNSIGNED NOT NULL,
            customer_email varchar(255) NOT NULL,
            customer_name varchar(255) NOT NULL,
            customer_phone varchar(50) DEFAULT NULL,
            start_date datetime NOT NULL,
            end_date datetime NOT NULL,
            duration int(11) NOT NULL DEFAULT 0,
            status varchar(50) NOT NULL DEFAULT 'pending',
            total_amount decimal(13,2) DEFAULT 0.00,
            paid_amount decimal(13,2) DEFAULT 0.00,
            deposit_amount decimal(13,2) DEFAULT 0.00,
            currency varchar(10) DEFAULT 'USD',
            notes text DEFAULT NULL,
            order_id bigint(20) UNSIGNED DEFAULT NULL,
            order_item_id bigint(20) UNSIGNED DEFAULT NULL,
            coupon_code varchar(100) DEFAULT NULL,
            coupon_discount decimal(13,2) DEFAULT 0.00,
            capacity int(11) NOT NULL DEFAULT 1,
            recurrence_id varchar(100) DEFAULT NULL,
            google_event_id varchar(255) DEFAULT NULL,
            zoom_meeting_id varchar(255) DEFAULT NULL,
            source varchar(50) DEFAULT 'frontend',
            remind_sent tinyint(1) DEFAULT 0,
            followup_sent tinyint(1) DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY service_id (service_id),
            KEY staff_id (staff_id),
            KEY customer_email (customer_email),
            KEY start_date (start_date),
            KEY status (status),
            KEY order_id (order_id)
        ) $charset_collate;";

        $tables[ NSOL_BOOKING_TABLE_AVAILABILITY ] = "CREATE TABLE {$wpdb->prefix}" . NSOL_BOOKING_TABLE_AVAILABILITY . " (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            staff_id bigint(20) UNSIGNED DEFAULT NULL,
            service_id bigint(20) UNSIGNED DEFAULT NULL,
            location_id bigint(20) UNSIGNED DEFAULT NULL,
            day_of_week tinyint(1) NOT NULL,
            start_time time NOT NULL,
            end_time time NOT NULL,
            slot_duration int(11) DEFAULT 30,
            max_bookings int(11) DEFAULT 1,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY staff_id (staff_id),
            KEY day_of_week (day_of_week)
        ) $charset_collate;";

        $tables[ NSOL_BOOKING_TABLE_BREAKS ] = "CREATE TABLE {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BREAKS . " (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            staff_id bigint(20) UNSIGNED DEFAULT NULL,
            day_of_week tinyint(1) NOT NULL,
            start_time time NOT NULL,
            end_time time NOT NULL,
            specific_date date DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY staff_id (staff_id),
            KEY specific_date (specific_date)
        ) $charset_collate;";

        $tables[ NSOL_BOOKING_TABLE_DAYS_OFF ] = "CREATE TABLE {$wpdb->prefix}" . NSOL_BOOKING_TABLE_DAYS_OFF . " (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            staff_id bigint(20) UNSIGNED DEFAULT NULL,
            title varchar(255) NOT NULL,
            date_from date NOT NULL,
            date_to date NOT NULL,
            is_recurring_yearly tinyint(1) DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY staff_id (staff_id),
            KEY date_from (date_from)
        ) $charset_collate;";

        $tables[ NSOL_BOOKING_TABLE_CUSTOM_FIELDS ] = "CREATE TABLE {$wpdb->prefix}" . NSOL_BOOKING_TABLE_CUSTOM_FIELDS . " (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            label varchar(255) NOT NULL,
            type varchar(50) NOT NULL DEFAULT 'text',
            is_required tinyint(1) DEFAULT 0,
            options text DEFAULT NULL,
            position int(11) DEFAULT 0,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        $tables[ NSOL_BOOKING_TABLE_BOOKING_META ] = "CREATE TABLE {$wpdb->prefix}" . NSOL_BOOKING_TABLE_BOOKING_META . " (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_id bigint(20) UNSIGNED NOT NULL,
            meta_key varchar(255) NOT NULL,
            meta_value longtext NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY booking_id (booking_id),
            KEY meta_key (meta_key)
        ) $charset_collate;";

        foreach ( $tables as $table_sql ) {
            dbDelta( $table_sql );
        }
    }

    private static function create_pages() {
        $pages = array(
            'nsol_booking_dashboard' => array(
                'title'   => __( 'Booking Dashboard', 'nsol-booking' ),
                'content' => '[nsol_booking_dashboard]',
            ),
            'nsol_booking_form'      => array(
                'title'   => __( 'Book Now', 'nsol-booking' ),
                'content' => '[nsol_booking_form]',
            ),
        );

        foreach ( $pages as $key => $page ) {
            $existing = get_option( $key );
            if ( $existing && get_post( $existing ) ) {
                continue;
            }

            $page_id = wp_insert_post(
                array(
                    'post_title'   => $page['title'],
                    'post_content' => $page['content'],
                    'post_status'  => 'publish',
                    'post_type'    => 'page',
                )
            );

            if ( $page_id && ! is_wp_error( $page_id ) ) {
                update_option( $key, $page_id );
            }
        }
    }

    private static function set_default_options() {
        $defaults = array(
            'nsol_booking_auto_approve'     => 'yes',
            'nsol_booking_allow_cancel'     => 'yes',
            'nsol_booking_cancel_before'    => 24,
            'nsol_booking_currency'         => 'USD',
            'nsol_booking_price_format'     => '{symbol}{price}',
            'nsol_booking_time_format'      => '12',
            'nsol_booking_date_format'      => 'Y-m-d',
            'nsol_booking_week_starts_on'   => 'monday',
            'nsol_booking_max_future_days'  => 90,
            'nsol_booking_min_time_before'  => 60,
            'nsol_booking_notify_admin'     => 'yes',
            'nsol_booking_notify_customer'  => 'yes',
            'nsol_booking_from_email'       => get_option( 'admin_email' ),
            'nsol_booking_from_name'        => get_bloginfo( 'name' ),
            'nsol_booking_color_primary'    => '#2563eb',
            'nsol_booking_color_secondary'  => '#1e40af',
            'nsol_booking_color_accent'     => '#f59e0b',
            'nsol_booking_color_background' => '#ffffff',
            'nsol_booking_color_text'       => '#1f2937',
            'nsol_booking_color_light_bg'   => '#f8fafc',
            'nsol_booking_db_version'       => NSOL_BOOKING_VERSION,
        );

        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( $key ) ) {
                update_option( $key, $value );
            }
        }
    }

    private static function flush_rewrite_rules() {
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/cpt/class-cpt-service.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/cpt/class-cpt-staff.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/cpt/class-cpt-booking.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/cpt/class-cpt-location.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/cpt/class-cpt-coupon.php';

        new NSOL_Booking_CPT_Service();
        new NSOL_Booking_CPT_Staff();
        new NSOL_Booking_CPT_Booking();
        new NSOL_Booking_CPT_Location();
        new NSOL_Booking_CPT_Coupon();

        flush_rewrite_rules();
    }
}
