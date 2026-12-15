<?php
defined( 'ABSPATH' ) || exit;

class NSOL_Booking_Deactivator {

    public static function deactivate() {
        flush_rewrite_rules();
    }
}
