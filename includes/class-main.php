<?php
defined( 'ABSPATH' ) || exit;

final class NSOL_Booking_Main {

    private static $instance = null;

    public $activator;
    public $deactivator;
    public $admin;
    public $frontend;
    public $booking_manager;
    public $woocommerce;
    public $email_manager;
    public $rest_api;
    public $assets;
    public $i18n;
    public $ajax;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->define_hooks();
        $this->init_hooks();
    }

    private function define_hooks() {
        register_activation_hook( NSOL_BOOKING_PLUGIN_BASENAME, array( $this, 'activate' ) );
        register_deactivation_hook( NSOL_BOOKING_PLUGIN_BASENAME, array( $this, 'deactivate' ) );
    }

    private function init_hooks() {
        add_action( 'plugins_loaded', array( $this, 'load_plugin_textdomain' ) );
        add_action( 'plugins_loaded', array( $this, 'init_components' ), 20 );
    }

    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'nsol-booking',
            false,
            dirname( NSOL_BOOKING_PLUGIN_BASENAME ) . '/languages'
        );
    }

    public function activate() {
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/class-activator.php';
        NSOL_Booking_Activator::activate();
    }

    public function deactivate() {
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/class-deactivator.php';
        NSOL_Booking_Deactivator::deactivate();
    }

    public function init_components() {
        $this->check_requirements();

        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/class-assets.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/class-ajax.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/class-i18n.php';

        $this->assets = new NSOL_Booking_Assets();
        $this->ajax   = new NSOL_Booking_Ajax();
        $this->i18n   = new NSOL_Booking_i18n();

        $this->init_cpts();
        $this->init_booking_engine();
        $this->init_admin();
        $this->init_frontend();
        $this->init_integrations();
        $this->init_api();
    }

    private function check_requirements() {
        if ( version_compare( PHP_VERSION, NSOL_BOOKING_MINIMUM_PHP_VERSION, '<' ) ) {
            add_action( 'admin_notices', array( $this, 'php_version_notice' ) );
            return;
        }
        global $wp_version;
        if ( version_compare( $wp_version, NSOL_BOOKING_MINIMUM_WP_VERSION, '<' ) ) {
            add_action( 'admin_notices', array( $this, 'wp_version_notice' ) );
            return;
        }
    }

    public function php_version_notice() {
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__( 'NSOL Booking Solution requires PHP 7.4 or higher.', 'nsol-booking' )
        );
    }

    public function wp_version_notice() {
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__( 'NSOL Booking Solution requires WordPress 5.8 or higher.', 'nsol-booking' )
        );
    }

    private function init_cpts() {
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
    }

    private function init_booking_engine() {
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/booking/class-booking-manager.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/booking/class-availability.php';

        $this->booking_manager = new NSOL_Booking_Manager();
    }

    private function init_admin() {
        if ( ! is_admin() ) {
            return;
        }
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/class-admin.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/class-menu.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/admin/class-ajax-handler.php';

        $this->admin = new NSOL_Booking_Admin();
        new NSOL_Booking_Admin_Menu();
        new NSOL_Booking_Admin_Ajax();
    }

    private function init_frontend() {
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/frontend/class-frontend.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/frontend/class-shortcode.php';
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/frontend/class-block.php';

        $this->frontend = new NSOL_Booking_Frontend();
        new NSOL_Booking_Shortcode();
        new NSOL_Booking_Block();
    }

    private function init_integrations() {
        if ( $this->is_woocommerce_active() ) {
            require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/integration/class-woocommerce.php';
            $this->woocommerce = new NSOL_Booking_WooCommerce();
        }

        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/integration/class-email-manager.php';
        $this->email_manager = new NSOL_Booking_Email_Manager();
    }

    private function init_api() {
        require_once NSOL_BOOKING_PLUGIN_DIR . 'includes/api/class-rest-controller.php';
        $this->rest_api = new NSOL_Booking_REST_Controller();
    }

    private function is_woocommerce_active() {
        return in_array(
            'woocommerce/woocommerce.php',
            apply_filters( 'active_plugins', get_option( 'active_plugins' ) ),
            true
        );
    }
}
