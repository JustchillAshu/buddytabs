<?php
/**
 * Stores the tabs.
 *
 * @package buddytabs
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class BuddyTabs_Tabs {

    const OPTION = 'buddytabs_tabs';

    /**
     * Place => BuddyPress position. Activity is 10, Profile 20, Settings 100.
     */
    const PLACES = array(
        'last'     => 200,
        'first'    => 5,
        'activity' => 15,
        'profile'  => 25,
    );

    /**
     * A new tab.
     *
     * @return array
     */
    public static function defaults() {
        return array(
            'name'       => '',
            'enabled'    => true,
            'source'     => 'page',
            'page'       => 0,
            'url'        => '',
            'mode'       => 'embed',
            'visibility' => 'everyone',
            'place'      => 'last',
            'embeddable' => 'unknown',
        );
    }

    /**
     * All tabs, by id.
     *
     * @return array[]
     */
    public static function all() {
        $tabs = get_option( self::OPTION, null );

        if ( ! is_array( $tabs ) ) {
            $tabs = self::from_old_settings();
        }

        foreach ( $tabs as $id => $tab ) {
            $tabs[ $id ] = array_merge( self::defaults(), $tab );
        }

        return $tabs;
    }

    /**
     * The single tab saved by early builds, which used separate options.
     *
     * @return array[]
     */
    private static function from_old_settings() {
        $url = (string) get_option( 'buddy_tabs_embed_url', '' );

        if ( '' === $url ) {
            return array();
        }

        return array(
            'first' => array(
                'name'    => (string) get_option( 'buddy_tabs_singular_name', __( 'My Tab', 'buddytabs' ) ),
                'enabled' => 'on' === get_option( 'buddy_tabs_enabled', '' ),
                'source'  => 'link',
                'url'     => $url,
            ),
        );
    }

    /**
     * Add or replace a tab.
     *
     * @param string $id  Tab id.
     * @param array  $tab Sanitized tab.
     */
    public static function save( $id, $tab ) {
        $tabs        = self::all();
        $tabs[ $id ] = $tab;
        update_option( self::OPTION, $tabs );
    }

    /**
     * Remove a tab.
     *
     * @param string $id Tab id.
     */
    public static function delete( $id ) {
        $tabs = self::all();
        unset( $tabs[ $id ] );
        update_option( self::OPTION, $tabs );
    }

    /**
     * Clean submitted values. An address that can't be used keeps its previous one.
     *
     * @param array    $input    Unslashed input.
     * @param array    $previous Tab before the change.
     * @param string[] $errors   Filled with "url".
     * @return array
     */
    public static function sanitize( $input, $previous, &$errors ) {
        $text = static function ( $key ) use ( $input ) {
            return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
        };
        $pick = static function ( $key, $allowed ) use ( $text ) {
            return in_array( $text( $key ), $allowed, true ) ? $text( $key ) : $allowed[0];
        };

        $tab = array(
            'name'       => sanitize_text_field( $text( 'name' ) ),
            'enabled'    => '1' === $text( 'enabled' ),
            'source'     => $pick( 'source', array( 'page', 'link' ) ),
            'page'       => absint( $text( 'page' ) ),
            'url'        => esc_url_raw( $text( 'url' ), array( 'http', 'https' ) ),
            'mode'       => $pick( 'mode', array( 'embed', 'redirect' ) ),
            'visibility' => $pick( 'visibility', array( 'everyone', 'members', 'owner' ) ),
            'place'      => $pick( 'place', array_keys( self::PLACES ) ),
            'embeddable' => $previous['embeddable'],
        );

        if ( '' === $tab['name'] ) {
            $tab['name'] = 'page' === $tab['source'] && $tab['page'] ? wp_strip_all_tags( get_the_title( $tab['page'] ) ) : '';
            $tab['name'] = '' === $tab['name'] ? __( 'My Tab', 'buddytabs' ) : $tab['name'];
        }

        if ( '' !== $text( 'url' ) && ! wp_parse_url( $tab['url'], PHP_URL_HOST ) ) {
            $tab['url'] = $previous['url'];
            $errors[]   = 'url';
        }

        if ( 'link' === $tab['source'] && 'embed' === $tab['mode'] && '' !== $tab['url'] ) {
            $tab['embeddable'] = self::check_embedding( $tab['url'] );
        }

        return $tab;
    }

    /**
     * Published page of a tab.
     *
     * @param array $tab Tab.
     * @return WP_Post|null
     */
    public static function get_page( $tab ) {
        $page = $tab['page'] ? get_post( $tab['page'] ) : null;
        return $page && 'page' === $page->post_type && 'publish' === $page->post_status ? $page : null;
    }

    /**
     * Address a tab leads to.
     *
     * @param array $tab Tab.
     * @return string Empty when the tab isn't usable.
     */
    public static function get_address( $tab ) {
        if ( 'link' === $tab['source'] ) {
            return $tab['url'];
        }
        $page = self::get_page( $tab );
        return $page ? (string) get_permalink( $page ) : '';
    }

    /**
     * Whether members see the tab.
     *
     * @param array $tab Tab.
     * @return string live, off, empty or link.
     */
    public static function status( $tab ) {
        if ( ! $tab['enabled'] ) {
            return 'off';
        }
        if ( '' === self::get_address( $tab ) ) {
            return 'empty';
        }
        return 'link' === $tab['source'] && 'embed' === $tab['mode'] && 'no' === $tab['embeddable'] ? 'link' : 'live';
    }

    /**
     * Find out whether an address may be shown inside this site.
     *
     * @param string $url Address.
     * @return string yes, no or unknown.
     */
    private static function check_embedding( $url ) {
        // Browsers refuse insecure pages inside a secure one.
        if ( 0 === strpos( home_url(), 'https:' ) && 0 === strpos( $url, 'http:' ) ) {
            return 'no';
        }

        $response = wp_safe_remote_get( $url, array( 'timeout' => 8, 'limit_response_size' => 1024 ) );
        if ( is_wp_error( $response ) ) {
            return 'unknown';
        }

        $host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        $own    = wp_parse_url( $url, PHP_URL_HOST ) === $host;
        $frame  = strtolower( implode( ',', (array) wp_remote_retrieve_header( $response, 'x-frame-options' ) ) );
        $policy = strtolower( implode( ';', (array) wp_remote_retrieve_header( $response, 'content-security-policy' ) ) );

        // This rule replaces X-Frame-Options in current browsers.
        if ( preg_match( '/frame-ancestors([^;]*)/', $policy, $match ) ) {
            $sources = preg_split( '/\s+/', trim( $match[1] ) );
            $allowed = array( '*', $host, 'https://' . $host, 'http://' . $host );
            return array_intersect( $sources, $allowed ) || ( $own && in_array( "'self'", $sources, true ) ) ? 'yes' : 'no';
        }

        return false !== strpos( $frame, 'deny' ) || ( false !== strpos( $frame, 'sameorigin' ) && ! $own ) ? 'no' : 'yes';
    }
}
