<?php
/**
 * BuddyTabs Frontend
 *
 * @package buddytabs
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class BuddyTabs_Frontend {

    /**
     * Constructor.
     */
    public function __construct() {
        // Late, so every BuddyPress tab exists and name clashes can be seen.
        add_action( 'bp_setup_nav', array( $this, 'add_profile_tabs' ), 100 );
    }

    /**
     * Add the profile tabs.
     */
    public function add_profile_tabs() {
        foreach ( BuddyTabs_Tabs::all() as $tab ) {
            if ( in_array( BuddyTabs_Tabs::status( $tab ), array( 'off', 'empty' ), true ) || ( 'members' === $tab['visibility'] && ! is_user_logged_in() ) ) {
                continue;
            }

            bp_core_new_nav_item( array(
                'name'                    => esc_html( $tab['name'] ),
                'slug'                    => $this->get_slug( $tab['name'] ),
                'screen_function'         => function () use ( $tab ) {
                    $this->show_screen( $tab );
                },
                'position'                => BuddyTabs_Tabs::PLACES[ $tab['place'] ],
                'show_for_displayed_user' => 'owner' !== $tab['visibility'],
            ) );
        }
    }

    /**
     * Address of the tab, based on its name.
     *
     * A tab called "Activity" would otherwise compete with the BuddyPress tab at
     * the same address, and one of the two would disappear.
     *
     * @param string $name Tab name.
     * @return string
     */
    private function get_slug( $name ) {
        $slug = sanitize_title( $name );
        $slug = '' === $slug ? 'custom-tab' : $slug;

        while ( buddypress()->members->nav->get_primary( array( 'slug' => $slug ), false ) ) {
            $slug .= '-tab';
        }

        return $slug;
    }

    /**
     * Open the page, or show it inside the profile.
     *
     * @param array $tab Tab.
     */
    private function show_screen( $tab ) {
        if ( 'redirect' === $tab['mode'] ) {
            // The address is set by an administrator and may be on another site.
            wp_redirect( BuddyTabs_Tabs::get_address( $tab ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
            exit;
        }

        wp_enqueue_style( 'buddytabs', BUDDYTABS_PLUGIN_URL . 'assets/buddytabs.css', array(), BUDDYTABS_VERSION );
        add_action( 'bp_template_content', function () use ( $tab ) {
            if ( 'page' === $tab['source'] ) {
                $this->render_page( $tab );
            } else {
                $this->render_link( $tab );
            }
        } );
        bp_core_load_template( 'members/single/plugins' );
    }

    /**
     * Render the content of a page of this site.
     *
     * The_content filters can't be used: BuddyPress replaces the content of the
     * page with the profile through them, which would never end.
     *
     * @param array $tab Tab.
     */
    private function render_page( $tab ) {
        global $post, $wp_embed;

        $page = BuddyTabs_Tabs::get_page( $tab );
        if ( ! $page ) {
            return;
        }

        if ( post_password_required( $page ) ) {
            echo get_the_password_form( $page ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            return;
        }

        $previous = $post;
        $post     = $page; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back below.
        $content  = $wp_embed->autoembed( $wp_embed->run_shortcode( $page->post_content ) );

        if ( has_blocks( $content ) ) {
            $content = implode( '', array_map( 'render_block', parse_blocks( $content ) ) );
        } else {
            $content = shortcode_unautop( wpautop( wptexturize( $content ) ) );
        }

        $content = wp_filter_content_tags( do_shortcode( $content ) );
        $post    = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

        echo '<div class="buddytabs-page entry-content">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the page's own content.
    }

    /**
     * Render another site, or a link when it forbids being shown here.
     *
     * @param array $tab Tab.
     */
    private function render_link( $tab ) {
        $link = sprintf(
            '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>',
            esc_url( $tab['url'] ),
            /* translators: %s: tab name. */
            esc_html( sprintf( __( 'Open %s in a new window', 'buddytabs' ), $tab['name'] ) )
        );

        if ( 'no' === $tab['embeddable'] ) {
            echo '<div class="buddytabs-notice"><p>' . esc_html__( 'This page opens on its own site.', 'buddytabs' ) . '</p><p>' . $link . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            return;
        }

        echo '<iframe class="buddytabs-frame" src="' . esc_url( $tab['url'] ) . '" title="' . esc_attr( $tab['name'] ) . '" loading="lazy"></iframe>';
        echo '<p class="buddytabs-link">' . $link . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}

new BuddyTabs_Frontend();
