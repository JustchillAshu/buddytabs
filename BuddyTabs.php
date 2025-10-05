<?php
/**
 * Plugin Name: BuddyTabs
 * Description: A plugin to create a redirect tab in BuddyPress user profiles.
 * Version: 1.0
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
    }

    /**
     * Define constants.
     */
    private function define_constants() {
        define( 'BUDDYTABS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
    }

    /**
     * Initialize the plugin.
     */
    public function init() {
        if ( ! $this->check_dependencies() ) {
            return;
        }

        $this->includes();
    }

    /**
     * Check dependencies.
     *
     * @return bool
     */
    private function check_dependencies() {
        if ( ! function_exists( 'buddypress' ) ) {
            add_action( 'admin_notices', array( $this, 'buddypress_not_active_notice' ) );
            return false;
        }

        if ( ! bp_is_active( 'xprofile' ) ) {
            add_action( 'admin_notices', array( $this, 'xprofile_not_active_notice' ) );
            return false;
        }

        return true;
    }

    /**
     * BuddyPress not active notice.
     */
    public function buddypress_not_active_notice() {
        echo '<div class="error"><p>' . esc_html__( 'buddytabs requires BuddyPress to be installed and activated.', 'buddytabs' ) . '</p></div>';
    }

    /**
     * Extended Profile component not active notice.
     */
    public function xprofile_not_active_notice() {
        echo '<div class="error"><p>' . esc_html__( 'buddytabs requires the BuddyPress Extended Profile component to be active.', 'buddytabs' ) . '</p></div>';
    }

    /**
     * Include required files.
     */
    private function includes() {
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