<?php
/**
 * Plugin Name:       NSOL Booking Solution
 * Plugin URI:        https://profiles.wordpress.org/naumananwar/
 * Description:       Complete all-in-one booking solution for appointments, services, rentals, events, classes, tours, and resources. Includes WooCommerce integration, staff management, calendar sync, and more.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Nauman Anwar
 * Author URI:        https://profiles.wordpress.org/naumananwar/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nsol-booking
 * Domain Path:       /languages
 *
 * @package NSOL_Booking
 */

defined( 'ABSPATH' ) || exit;

define( 'NSOL_BOOKING_VERSION', '1.0.0' );
define( 'NSOL_BOOKING_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NSOL_BOOKING_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'NSOL_BOOKING_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'NSOL_BOOKING_MINIMUM_PHP_VERSION', '7.4' );
define( 'NSOL_BOOKING_MINIMUM_WP_VERSION', '5.8' );
define( 'NSOL_BOOKING_TABLE_BOOKINGS', 'nsol_bookings' );
define( 'NSOL_BOOKING_TABLE_AVAILABILITY', 'nsol_availability' );
define( 'NSOL_BOOKING_TABLE_BREAKS', 'nsol_breaks' );
define( 'NSOL_BOOKING_TABLE_DAYS_OFF', 'nsol_days_off' );
define( 'NSOL_BOOKING_TABLE_CUSTOM_FIELDS', 'nsol_custom_fields' );
define( 'NSOL_BOOKING_TABLE_BOOKING_META', 'nsol_booking_meta' );

require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/class-main.php';

function nsol_booking() {
    return NSOL_Booking_Main::instance();
}

nsol_booking();
