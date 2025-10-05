<?php
/**
 * buddytabs Admin
 *
 * @package buddytabs
 * @version 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class BuddyTabs_Admin {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Add the admin menu item.
     */
    public function add_admin_menu() {
        add_options_page(
            __( 'buddytabs Settings', 'buddytabs' ),
            __( 'buddytabs', 'buddytabs' ),
            'manage_options',
            'buddytabs',
            array( $this, 'settings_page_content' )
        );
    }

    /**
     * Register the settings.
     */
    public function register_settings() {
        register_setting( 'buddytabs_settings_group', 'buddy_tabs_singular_name', array( 'sanitize_callback' => 'sanitize_text_field' ) );
        register_setting( 'buddytabs_settings_group', 'buddy_tabs_plural_name', array( 'sanitize_callback' => 'sanitize_text_field' ) );
        register_setting( 'buddytabs_settings_group', 'buddy_tabs_embed_url', array( 'sanitize_callback' => 'esc_url_raw' ) );
        register_setting( 'buddytabs_settings_group', 'buddy_tabs_enabled', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
    }

    /**
     * Sanitize the checkbox.
     *
     * @param string $input The input.
     * @return string
     */
    public function sanitize_checkbox( $input ) {
        return 'on' === $input ? 'on' : '';
    }

    /**
     * Render the settings page.
     */
    public function settings_page_content() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'buddytabs Settings', 'buddytabs' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                    settings_fields( 'buddytabs_settings_group' );
                    do_settings_sections( 'buddytabs' );
                    submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}

new BuddyTabs_Admin();

add_action( 'admin_init', function() {
    add_settings_section(
        'buddytabs_section',
        __( 'Tab Settings', 'buddytabs' ),
        null,
        'buddytabs'
    );

    add_settings_field(
        'buddy_tabs_singular_name',
        __( 'Singular Name', 'buddytabs' ),
        function() {
            $value = get_option( 'buddy_tabs_singular_name', __( 'My Tab', 'buddytabs' ) );
            echo '<input type="text" name="buddy_tabs_singular_name" value="' . esc_attr( $value ) . '" />';
        },
        'buddytabs',
        'buddytabs_section'
    );

    add_settings_field(
        'buddy_tabs_plural_name',
        __( 'Plural Name', 'buddytabs' ),
        function() {
            $value = get_option( 'buddy_tabs_plural_name', __( 'My Tabs', 'buddytabs' ) );
            echo '<input type="text" name="buddy_tabs_plural_name" value="' . esc_attr( $value ) . '" />';
        },
        'buddytabs',
        'buddytabs_section'
    );

    add_settings_field(
        'buddy_tabs_embed_url',
        __( 'Embed URL', 'buddytabs' ),
        function() {
            $value = get_option( 'buddy_tabs_embed_url', '' );
            echo '<input type="text" name="buddy_tabs_embed_url" value="' . esc_attr( $value ) . '" class="widefat" />';
        },
        'buddytabs',
        'buddytabs_section'
    );

    add_settings_field(
        'buddy_tabs_enabled',
        __( 'Enable Tab', 'buddytabs' ),
        function() {
            $value = get_option( 'buddy_tabs_enabled', '' );
            echo '<input type="checkbox" name="buddy_tabs_enabled" ' . checked( $value, 'on', false ) . ' />';
        },
        'buddytabs',
        'buddytabs_section'
    );
});
