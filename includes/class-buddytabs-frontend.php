<?php
/**
 * buddytabs Frontend
 *
 * @package buddytabs
 * @version 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class BuddyTabs_Frontend {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'bp_setup_nav', array( $this, 'add_profile_tab' ) );
    }

    /**
     * Add the profile tab.
     */
    public function add_profile_tab() {
        $is_enabled = get_option( 'buddy_tabs_enabled', '' );

        if ( 'on' !== $is_enabled ) {
            return;
        }

        $tab_name = get_option( 'buddy_tabs_singular_name', __( 'My Tab', 'buddytabs' ) );
        $embed_url = get_option( 'buddy_tabs_embed_url', '' );

        if ( empty( $embed_url ) ) {
            return;
        }

        bp_core_new_nav_item( array(
            'name'            => $tab_name,
            'slug'            => sanitize_title( $tab_name ),
            'screen_function' => array( $this, 'embed_screen' ),
            'position'        => 100,
            'parent_slug'     => bp_get_profile_slug(),
        ) );
    }

    /**
     * The screen function for the embed tab.
     */
    public function embed_screen() {
        add_action( 'bp_template_content', array( $this, 'render_embed_content' ) );
        bp_core_load_template( 'members/single/plugins' );
    }

    /**
     * Render the embed content.
     */
    public function render_embed_content() {
        $embed_url = get_option( 'buddy_tabs_embed_url', '' );
        echo '<iframe src="' . esc_url( $embed_url ) . '" style="width: 100%; height: 80vh; border: 0;"></iframe>';
    }
}

new BuddyTabs_Frontend();
