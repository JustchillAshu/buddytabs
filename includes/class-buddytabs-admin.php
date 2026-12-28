<?php
/**
 * BuddyTabs Admin: list of tabs, and the form of one tab.
 *
 * @package buddytabs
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
        add_action( 'admin_post_buddytabs_save', array( $this, 'handle_save' ) );
        add_action( 'admin_post_buddytabs_action', array( $this, 'handle_action' ) );
        add_filter( 'plugin_action_links_' . BUDDYTABS_BASENAME, array( $this, 'add_settings_link' ) );
    }

    /**
     * Add the admin menu item.
     */
    public function add_admin_menu() {
        $hook = add_options_page(
            __( 'BuddyTabs', 'buddytabs' ),
            __( 'BuddyTabs', 'buddytabs' ),
            'manage_options',
            'buddytabs',
            array( $this, 'render' )
        );
        add_action( 'load-' . $hook, array( $this, 'enqueue_assets' ) );
    }

    /**
     * Styles and script of the settings screens.
     */
    public function enqueue_assets() {
        wp_enqueue_style( 'buddytabs-admin', BUDDYTABS_PLUGIN_URL . 'assets/admin.css', array(), BUDDYTABS_VERSION );
        wp_enqueue_script( 'buddytabs-admin', BUDDYTABS_PLUGIN_URL . 'assets/admin.js', array(), BUDDYTABS_VERSION, true );
    }

    /**
     * Link from the plugins list to the settings.
     *
     * @param string[] $links Existing links.
     * @return string[]
     */
    public function add_settings_link( $links ) {
        array_unshift( $links, '<a href="' . esc_url( $this->url() ) . '">' . esc_html__( 'Settings', 'buddytabs' ) . '</a>' );
        return $links;
    }

    /**
     * Address of a screen.
     *
     * @param array $args Query arguments.
     * @return string
     */
    private function url( $args = array() ) {
        return add_query_arg( $args + array( 'page' => 'buddytabs' ), admin_url( 'options-general.php' ) );
    }

    /**
     * Save the form.
     */
    public function handle_save() {
        check_admin_referer( 'buddytabs_save' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'buddytabs' ), 403 );
        }

        $id     = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';
        $input  = isset( $_POST['tab'] ) && is_array( $_POST['tab'] ) ? wp_unslash( $_POST['tab'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in sanitize().
        $tabs   = BuddyTabs_Tabs::all();
        $errors = array();

        if ( ! isset( $tabs[ $id ] ) ) {
            $id = strtolower( wp_generate_password( 8, false ) );
        }

        $tab = BuddyTabs_Tabs::sanitize( $input, $tabs[ $id ] ?? BuddyTabs_Tabs::defaults(), $errors );
        BuddyTabs_Tabs::save( $id, $tab );

        wp_safe_redirect( $this->url( array( 'edit' => $id, 'notice' => $errors ? 'url' : 'saved' ) ) );
        exit;
    }

    /**
     * Switch or delete a tab from the list.
     */
    public function handle_action() {
        check_admin_referer( 'buddytabs_action' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'buddytabs' ), 403 );
        }

        $id   = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';
        $do   = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
        $tabs = BuddyTabs_Tabs::all();
        $args = array();

        if ( isset( $tabs[ $id ] ) && 'toggle' === $do ) {
            $tabs[ $id ]['enabled'] = ! $tabs[ $id ]['enabled'];
            BuddyTabs_Tabs::save( $id, $tabs[ $id ] );
        } elseif ( isset( $tabs[ $id ] ) && 'delete' === $do ) {
            BuddyTabs_Tabs::delete( $id );
            $args['notice'] = 'deleted';
        }

        wp_safe_redirect( $this->url( $args ) );
        exit;
    }

    /**
     * Result of the last action.
     */
    private function render_notice() {
        $texts = array(
            'saved'   => __( 'Tab saved.', 'buddytabs' ),
            'deleted' => __( 'Tab deleted.', 'buddytabs' ),
            'url'     => __( 'Enter a full address starting with https://. The previous address was kept.', 'buddytabs' ),
        );
        $code  = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        if ( isset( $texts[ $code ] ) ) {
            echo '<div class="notice notice-' . ( 'url' === $code ? 'error' : 'success' ) . ' inline"><p>' . esc_html( $texts[ $code ] );
            if ( 'saved' === $code ) {
                $profile = function_exists( 'bp_members_get_user_url' ) ? bp_members_get_user_url( get_current_user_id() ) : bp_core_get_user_domain( get_current_user_id() );
                echo ' <a href="' . esc_url( $profile ) . '">' . esc_html__( 'View my profile', 'buddytabs' ) . '</a>';
            }
            echo '</p></div>';
        }
    }

    /**
     * Label of the status of a tab.
     *
     * @param array $tab Tab.
     */
    private function render_status( $tab ) {
        $labels = array(
            'live'  => __( 'Live', 'buddytabs' ),
            'off'   => __( 'Off', 'buddytabs' ),
            'empty' => __( 'Needs a page', 'buddytabs' ),
            'link'  => __( 'Shown as a link', 'buddytabs' ),
        );
        $status = BuddyTabs_Tabs::status( $tab );
        echo '<span class="buddytabs-status is-' . esc_attr( $status ) . '">' . esc_html( $labels[ $status ] ) . '</span>';
    }

    /**
     * Texts of the choices, shared by the list and the form.
     *
     * @param string $field Field name.
     * @return array
     */
    private function choices( $field ) {
        $choices = array(
            'visibility' => array(
                'everyone' => __( 'Everyone', 'buddytabs' ),
                'members'  => __( 'Only logged-in members', 'buddytabs' ),
                'owner'    => __( 'Only the profile owner', 'buddytabs' ),
            ),
            'place'      => array(
                'first'    => __( 'First', 'buddytabs' ),
                'activity' => __( 'After Activity', 'buddytabs' ),
                'profile'  => __( 'After Profile', 'buddytabs' ),
                'last'     => __( 'Last', 'buddytabs' ),
            ),
        );
        return $choices[ $field ];
    }

    /**
     * Render the current screen.
     */
    public function render() {
        $id   = isset( $_GET['edit'] ) ? sanitize_key( $_GET['edit'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $tabs = BuddyTabs_Tabs::all();

        echo '<div class="wrap buddytabs-admin">';
        if ( null !== $id && ( 'new' === $id || isset( $tabs[ $id ] ) ) ) {
            $this->render_form( $id, $tabs );
        } else {
            $this->render_list( $tabs );
        }
        echo '</div>';
    }

    /**
     * List of tabs.
     *
     * @param array[] $tabs Tabs.
     */
    private function render_list( $tabs ) {
        $new = $this->url( array( 'edit' => 'new' ) );
        ?>
        <header class="buddytabs-header">
            <div>
                <h1><?php esc_html_e( 'Profile tabs', 'buddytabs' ); ?></h1>
                <p><?php esc_html_e( 'Your own tabs on every BuddyPress profile.', 'buddytabs' ); ?></p>
            </div>
            <?php if ( $tabs ) : ?>
                <a class="button button-primary button-hero" href="<?php echo esc_url( $new ); ?>"><?php esc_html_e( 'Add tab', 'buddytabs' ); ?></a>
            <?php endif; ?>
        </header>
        <?php
        $this->render_notice();

        if ( ! $tabs ) {
            ?>
            <div class="buddytabs-card buddytabs-empty">
                <span class="dashicons dashicons-index-card" aria-hidden="true"></span>
                <h2><?php esc_html_e( 'Add something to every profile', 'buddytabs' ); ?></h2>
                <p><?php esc_html_e( 'Show one of your pages in a profile tab, or link to any other site: a guide, a shop, a booking page.', 'buddytabs' ); ?></p>
                <a class="button button-primary button-hero" href="<?php echo esc_url( $new ); ?>"><?php esc_html_e( 'Create your first tab', 'buddytabs' ); ?></a>
            </div>
            <?php
            return;
        }

        $people = $this->choices( 'visibility' );
        $places = $this->choices( 'place' );

        echo '<ul class="buddytabs-list">';
        foreach ( $tabs as $id => $tab ) {
            $page   = BuddyTabs_Tabs::get_page( $tab );
            $target = 'link' === $tab['source'] ? $tab['url'] : ( $page ? get_the_title( $page ) : __( 'No page chosen', 'buddytabs' ) );
            ?>
            <li class="buddytabs-card buddytabs-item">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <?php wp_nonce_field( 'buddytabs_action', '_wpnonce', false ); ?>
                    <input type="hidden" name="action" value="buddytabs_action">
                    <input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">
                    <?php /* translators: %s: tab name. */ ?>
                    <button class="buddytabs-toggle" name="do" value="toggle" role="switch" aria-checked="<?php echo $tab['enabled'] ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Show “%s”', 'buddytabs' ), $tab['name'] ) ); ?>"></button>
                    <div class="buddytabs-item__text">
                        <a class="buddytabs-item__title" href="<?php echo esc_url( $this->url( array( 'edit' => $id ) ) ); ?>"><?php echo esc_html( $tab['name'] ); ?></a>
                        <?php $this->render_status( $tab ); ?>
                        <p><?php echo esc_html( wp_strip_all_tags( $target ) . '  ·  ' . $places[ $tab['place'] ] . '  ·  ' . $people[ $tab['visibility'] ] ); ?></p>
                    </div>
                    <div class="buddytabs-item__actions">
                        <a class="button" href="<?php echo esc_url( $this->url( array( 'edit' => $id ) ) ); ?>"><?php esc_html_e( 'Edit', 'buddytabs' ); ?></a>
                        <?php /* translators: %s: tab name. */ ?>
                        <button class="button buddytabs-delete" name="do" value="delete" data-confirm="<?php echo esc_attr( sprintf( __( 'Delete “%s”? This can’t be undone.', 'buddytabs' ), $tab['name'] ) ); ?>"><?php esc_html_e( 'Delete', 'buddytabs' ); ?></button>
                    </div>
                </form>
            </li>
            <?php
        }
        echo '</ul>';
    }

    /**
     * A drop-down field.
     *
     * @param string $field   Field name.
     * @param string $label   Label.
     * @param string $current Current value.
     */
    private function render_select( $field, $label, $current ) {
        echo '<div class="buddytabs-field"><label for="buddytabs-' . esc_attr( $field ) . '">' . esc_html( $label ) . '</label><select id="buddytabs-' . esc_attr( $field ) . '" name="tab[' . esc_attr( $field ) . ']">';
        foreach ( $this->choices( $field ) as $value => $text ) {
            printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $text ) );
        }
        echo '</select></div>';
    }

    /**
     * A choice with an icon.
     *
     * @param string $field   Field name.
     * @param string $value   Value.
     * @param string $current Current value.
     * @param string $icon    Dashicon.
     * @param string $label   Label.
     * @param string $help    Short explanation.
     */
    private function render_tile( $field, $value, $current, $icon, $label, $help ) {
        printf(
            '<label class="buddytabs-tile"><input type="radio" name="tab[%1$s]" value="%2$s" %3$s><span class="dashicons dashicons-%4$s" aria-hidden="true"></span><span>%5$s<br><small>%6$s</small></span></label>',
            esc_attr( $field ),
            esc_attr( $value ),
            checked( $current, $value, false ),
            esc_attr( $icon ),
            esc_html( $label ),
            esc_html( $help )
        );
    }

    /**
     * Form of one tab.
     *
     * @param string  $id   Tab id, or "new".
     * @param array[] $tabs All tabs.
     */
    private function render_form( $id, $tabs ) {
        $tab    = $tabs[ $id ] ?? BuddyTabs_Tabs::defaults();
        $status = BuddyTabs_Tabs::status( $tab );
        ?>
        <header class="buddytabs-header">
            <div>
                <a class="buddytabs-back" href="<?php echo esc_url( $this->url() ); ?>">&larr; <?php esc_html_e( 'All tabs', 'buddytabs' ); ?></a>
                <h1><?php echo 'new' === $id ? esc_html__( 'New tab', 'buddytabs' ) : esc_html( $tab['name'] ); ?></h1>
                <?php
                if ( 'new' !== $id ) {
                    $this->render_status( $tab );
                }
                ?>
            </div>
        </header>
        <?php
        $this->render_notice();
        if ( 'link' === $status ) {
            echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This site doesn’t allow being shown inside other sites, so members see a link to it. Choose “Go to it” to send them straight there.', 'buddytabs' ) . '</p></div>';
        }
        ?>

        <form class="buddytabs-layout" id="buddytabs-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'buddytabs_save' ); ?>
            <input type="hidden" name="action" value="buddytabs_save">
            <input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>">

            <div class="buddytabs-main">
                <section class="buddytabs-card">
                    <h2 id="buddytabs-what"><?php esc_html_e( 'What the tab shows', 'buddytabs' ); ?></h2>
                    <div class="buddytabs-tiles" role="radiogroup" aria-labelledby="buddytabs-what">
                        <?php
                        $this->render_tile( 'source', 'page', $tab['source'], 'admin-page', __( 'A page of this site', 'buddytabs' ), __( 'Fits right into the profile', 'buddytabs' ) );
                        $this->render_tile( 'source', 'link', $tab['source'], 'admin-links', __( 'Another address', 'buddytabs' ), __( 'Any link', 'buddytabs' ) );
                        ?>
                    </div>
                    <div class="buddytabs-field" data-buddytabs-when="source=page">
                        <label for="buddytabs-page"><?php esc_html_e( 'Page', 'buddytabs' ); ?></label>
                        <?php
                        $dropdown = wp_dropdown_pages( array(
                            'name'              => 'tab[page]',
                            'id'                => 'buddytabs-page',
                            'selected'          => (int) $tab['page'],
                            'show_option_none'  => esc_html__( 'Choose a page', 'buddytabs' ),
                            'option_none_value' => 0,
                            'echo'              => false,
                        ) );
                        echo $dropdown ? $dropdown : '<p>' . esc_html__( 'This site has no published pages yet.', 'buddytabs' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by wp_dropdown_pages().
                        ?>
                    </div>
                    <div class="buddytabs-field" data-buddytabs-when="source=link">
                        <label for="buddytabs-url"><?php esc_html_e( 'Address', 'buddytabs' ); ?></label>
                        <input type="url" id="buddytabs-url" name="tab[url]" placeholder="https://" value="<?php echo esc_attr( $tab['url'] ); ?>">
                    </div>
                    <div class="buddytabs-field">
                        <label for="buddytabs-name"><?php esc_html_e( 'Tab name', 'buddytabs' ); ?></label>
                        <input type="text" id="buddytabs-name" name="tab[name]" maxlength="40" value="<?php echo esc_attr( $tab['name'] ); ?>">
                        <p class="description"><?php esc_html_e( 'Leave it empty to use the title of the page.', 'buddytabs' ); ?></p>
                    </div>
                </section>

                <section class="buddytabs-card">
                    <h2 id="buddytabs-click"><?php esc_html_e( 'When someone clicks it', 'buddytabs' ); ?></h2>
                    <div class="buddytabs-tiles" role="radiogroup" aria-labelledby="buddytabs-click">
                        <?php
                        $this->render_tile( 'mode', 'embed', $tab['mode'], 'id-alt', __( 'Show it in the profile', 'buddytabs' ), __( 'Members stay where they are', 'buddytabs' ) );
                        $this->render_tile( 'mode', 'redirect', $tab['mode'], 'external', __( 'Go to it', 'buddytabs' ), __( 'Leaves the profile', 'buddytabs' ) );
                        ?>
                    </div>
                </section>

                <section class="buddytabs-card">
                    <h2><?php esc_html_e( 'Who and where', 'buddytabs' ); ?></h2>
                    <div class="buddytabs-columns">
                        <?php
                        $this->render_select( 'visibility', __( 'Who sees it', 'buddytabs' ), $tab['visibility'] );
                        $this->render_select( 'place', __( 'Place in the menu', 'buddytabs' ), $tab['place'] );
                        ?>
                    </div>
                    <p class="description"><?php esc_html_e( 'Administrators always see tabs that are only for the profile owner.', 'buddytabs' ); ?></p>
                </section>
            </div>

            <aside class="buddytabs-side">
                <div class="buddytabs-card">
                    <label class="buddytabs-switch"><input type="checkbox" name="tab[enabled]" value="1" <?php checked( $tab['enabled'] ); ?>> <?php esc_html_e( 'Show on profiles', 'buddytabs' ); ?></label>
                    <button class="button button-primary button-hero"><?php esc_html_e( 'Save tab', 'buddytabs' ); ?></button>
                </div>
                <div class="buddytabs-card" aria-hidden="true">
                    <h2><?php esc_html_e( 'Preview', 'buddytabs' ); ?></h2>
                    <div class="buddytabs-preview" data-places="<?php echo esc_attr( wp_json_encode( BuddyTabs_Tabs::PLACES ) ); ?>">
                        <div class="buddytabs-preview__member"><b></b><i></i></div>
                        <ul>
                            <li data-position="10"><?php esc_html_e( 'Activity', 'buddytabs' ); ?></li>
                            <li data-position="20"><?php esc_html_e( 'Profile', 'buddytabs' ); ?></li>
                            <?php
                            foreach ( $tabs as $other => $item ) {
                                if ( (string) $other !== $id && $item['enabled'] ) {
                                    echo '<li data-position="' . esc_attr( BuddyTabs_Tabs::PLACES[ $item['place'] ] ) . '">' . esc_html( $item['name'] ) . '</li>';
                                }
                            }
                            ?>
                            <li class="is-own"></li>
                        </ul>
                        <div class="buddytabs-preview__content">
                            <p data-mode="embed"><i></i><i></i><i></i></p>
                            <p data-mode="redirect"><span class="dashicons dashicons-external"></span></p>
                        </div>
                    </div>
                </div>
            </aside>
        </form>
        <?php
    }
}

new BuddyTabs_Admin();
