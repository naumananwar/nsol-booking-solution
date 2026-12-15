=== NSOL Booking Solution ===
Contributors: naumananwar
Tags: booking, appointment, reservation, scheduling, calendar, woocommerce, staff, services, events
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

All-in-one booking solution for appointments, services, rentals, events, classes, tours, and resources. WooCommerce integration, staff management, calendar sync. 100% free.

== Description ==

NSOL Booking Solution is a complete, all-in-one booking and appointment scheduling plugin for WordPress. It handles appointments, services, rentals, events, classes, tours, and resource booking with full staff management, availability control, and WooCommerce payment integration.

= Key Features =

* **Multiple Booking Types** - Appointments, services, rentals, events, classes, tours, resources
* **Staff Management** - Add staff with schedules, breaks, days off, service assignments
* **Availability Calendar** - Set working hours, breaks, holidays for each staff member
* **Smart Scheduling** - No double bookings, buffer times, capacity management
* **WooCommerce Integration** - Full payment processing via WooCommerce (Stripe, PayPal, etc.)
* **Coupon System** - Fixed and percentage discounts with usage limits
* **Email Notifications** - Customizable templates for booking confirmations, reminders, follow-ups
* **Customer Dashboard** - My Account integration for managing bookings
* **Gutenberg Block** - Easy embedding via block editor
* **REST API** - Full API for external integrations
* **Shortcodes** - [nsol_booking_form] and [nsol_booking_dashboard]
* **Multi-language** - WPML and Polylang compatible
* **Multi-location** - Manage bookings across multiple locations
* **Reports & Analytics** - Track bookings, revenue, and performance
* **CSV Export** - Export booking data

= Shortcodes =

* `[nsol_booking_form]` - Display the booking form
* `[nsol_booking_dashboard]` - Display customer booking dashboard

= Block =

* `nsol-booking/booking-form` - Gutenberg block for the booking form

= REST API =

* `/wp-json/nsol-booking/v1/services` - Get all services
* `/wp-json/nsol-booking/v1/staff` - Get staff members
* `/wp-json/nsol-booking/v1/slots` - Get available time slots
* `/wp-json/nsol-booking/v1/bookings` - Create/manage bookings
* `/wp-json/nsol-booking/v1/coupon/validate` - Validate coupons
* `/wp-json/nsol-booking/v1/settings` - Get/update settings
* `/wp-json/nsol-booking/v1/availability` - Manage availability
* `/wp-json/nsol-booking/v1/stats` - Get statistics

== Installation ==

1. Upload the `nsol-booking-solution` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to NSOL Booking menu in the admin panel
4. Add Services, Staff, and configure Availability
5. Use the `[nsol_booking_form]` shortcode or Gutenberg block to display the booking form

= Requirements =

* WordPress 5.8 or higher
* PHP 7.4 or higher
* MySQL 5.6 or higher

= Optional =

* WooCommerce 6.0+ for payment processing

== Frequently Asked Questions ==

= Can I use this with any theme? =

Yes, it works with any WordPress theme. The booking form is fully responsive.

= Does this support WooCommerce payments? =

Yes, when WooCommerce is installed, bookings can be processed through the WooCommerce checkout with support for Stripe, PayPal, bank transfer, and other payment gateways.

= Can I manage multiple staff members? =

Yes. You can create unlimited staff members, each with their own schedule, services, and availability.

= Is this plugin GDPR compliant? =

Yes. All customer data is stored securely and can be exported or deleted on request.

== Screenshots ==

1. Booking form frontend
2. Admin dashboard
3. Calendar view
4. Settings page
5. WooCommerce integration

== Changelog ==

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.0 =
Initial release.

== License ==

GPL v2 or later - https://www.gnu.org/licenses/gpl-2.0.html
