<?php
/**
 * buddytabs Uninstall
 *
 * Uninstalling buddytabs deletes options.
 *
 * @package buddytabs
 * @version 1.0.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

delete_option( 'buddy_tabs_singular_name' );
delete_option( 'buddy_tabs_plural_name' );
delete_option( 'buddy_tabs_embed_url' );
delete_option( 'buddy_tabs_enabled' );
delete_option( 'buddytabs_tabs' );
