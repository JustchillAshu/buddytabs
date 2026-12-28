<?php
/**
 * Plugin Name: BuddyTabs
 * Description: Adds your own tabs to BuddyPress profiles. Each tab shows a page of your site or links to any other.
 * Version: 2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: justchill
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: buddytabs
 * Domain Path: /languages
 * Requires Plugins: buddypress
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

final class buddytabs {

    /**
     * The single instance of the class.
     *
     * @var buddytabs
     */
    private static $instance = null;

    /**
     * Main buddytabs Instance.
     *
     * Ensures only one instance of buddytabs is loaded or can be loaded.
     *
     * @static
     * @return buddytabs - Main instance.
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        $this->define_constants();
        add_action( 'bp_include', array( $this, 'init' ) );
        add_action( 'admin_notices', array( $this, 'buddypress_not_active_notice' ) );
    }

    /**
     * Define constants.
     */
    private function define_constants() {
        define( 'BUDDYTABS_VERSION', '2.0.0' );
        define( 'BUDDYTABS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
        define( 'BUDDYTABS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
        define( 'BUDDYTABS_BASENAME', plugin_basename( __FILE__ ) );
    }

    /**
     * Initialize the plugin. Runs only when BuddyPress is active.
     */
    public function init() {
        $this->includes();
    }

    /**
     * BuddyPress not active notice.
     */
    public function buddypress_not_active_notice() {
        if ( ! function_exists( 'buddypress' ) && current_user_can( 'activate_plugins' ) ) {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'BuddyTabs requires BuddyPress to be installed and activated.', 'buddytabs' ) . '</p></div>';
        }
    }

    /**
     * Include required files.
     */
    private function includes() {
        require_once BUDDYTABS_PLUGIN_DIR . 'includes/class-buddytabs-tabs.php';

        if ( is_admin() ) {
            require_once BUDDYTABS_PLUGIN_DIR . 'includes/class-buddytabs-admin.php';
        }

        require_once BUDDYTABS_PLUGIN_DIR . 'includes/class-buddytabs-frontend.php';
    }
}

/**
 * Main instance of buddytabs.
 *
 * Returns the main instance of buddytabs.
 *
 * @return buddytabs
 */
function buddytabs() {
    return buddytabs::instance();
}

// Global for backwards compatibility.
$GLOBALS['buddytabs'] = buddytabs();
