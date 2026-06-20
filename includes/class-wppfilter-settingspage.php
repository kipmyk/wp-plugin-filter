<?php
/**
 * Class WPPFilter_SettingsPage
 *
 * Handles the settings page rendering.
 *
 * @package WPPluginFilter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WPPFilter_SettingsPage' ) ) {
    /**
     * Class WPPFilter_SettingsPage
     */
    class WPPFilter_SettingsPage {

        /**
         * Render the settings page.
         */
        public static function render_settings_page() {
            if ( ! WPPFilter_AdminSettings::current_user_has_access() ) {
                wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wp-plugin-filter' ) );
            }

            $plugins = get_plugins();
            $plugins_to_hide = (array) get_option( 'wpf_plugins_to_hide', array() );
            $all_hidden = count( $plugins_to_hide ) === count( $plugins );
            $hide_unused_folders = get_option( 'wpf_hide_unused_plugin_status', array() );
            $hidden_tab_position = get_option( 'wpf_hidden_tab_position', 'after_active' );

            if ( ! is_array( $hide_unused_folders ) ) {
                $hide_unused_folders = array();
            }

            ?>
            <div class="wrap">
                <h1><?php echo esc_html__( 'WP Plugin Filter Settings', 'wp-plugin-filter' ); ?></h1>
                <div class="wpf-settings-container">
                    <form method="post" action="options.php">
                        <?php settings_fields( 'wpf_custom_plugin_filter_group' ); ?>
                        
                        <div class="card">
                            <h2 class="title"><?php echo esc_html__( 'Manage Hidden Plugins', 'wp-plugin-filter' ); ?></h2>
                            <p><?php echo esc_html__( 'Select the plugins you want to hide from the plugins list. Hidden plugins will still remain active if activated.', 'wp-plugin-filter' ); ?></p>

                            <label for="toggle_select_all" class="inline-label">
                                <input type="checkbox" id="toggle_select_all" <?php checked( $all_hidden ); ?>>
                                <strong><?php echo esc_html__( 'Toggle Select All', 'wp-plugin-filter' ); ?></strong>
                            </label>

                            <div class="plugin-list">
                                <hr>
                                <div class="plugin-checkboxes">
                                    <?php self::render_plugin_checkboxes( $plugins, $plugins_to_hide ); ?>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <h2 class="title"><?php echo esc_html__( 'Hide Plugin Status Groups', 'wp-plugin-filter' ); ?></h2>
                            <p><?php echo esc_html__( 'Select the plugin Status you want to hide from the plugins list to reduce visual clutter.', 'wp-plugin-filter' ); ?></p>
                            
                            <label for="toggle_select_all_folders" class="inline-label">
                                <input type="checkbox" id="toggle_select_all_folders">
                                <strong><?php echo esc_html__( 'Toggle Select All', 'wp-plugin-filter' ); ?></strong>
                            </label>

                            <div class="folder-list">
                                <?php self::render_folder_checkboxes( $hide_unused_folders ); ?>
                            </div>
                        </div>

                        <div class="card">
                            <h2 class="title"><?php echo esc_html__( 'Hidden Plugins Status Position', 'wp-plugin-filter' ); ?></h2>
                            <p><?php echo esc_html__( 'Choose the position of the "Hidden" status link in the plugin status links.', 'wp-plugin-filter' ); ?></p>
                            <select name="wpf_hidden_tab_position">
                                <option value="after_active" <?php echo ( isset( $hidden_tab_position ) && $hidden_tab_position === 'after_active' ) ? 'selected' : ''; ?>>
                                    <?php echo esc_html__( 'After Active', 'wp-plugin-filter' ); ?>
                                </option>
                                <option value="default" <?php echo ( isset( $hidden_tab_position ) && $hidden_tab_position === 'default' ) ? 'selected' : ''; ?>>
                                    <?php echo esc_html__( 'Default Position', 'wp-plugin-filter' ); ?>
                                </option>
                            </select>
                        </div>

                        <div class="card">
                            <h2 class="title"><?php echo esc_html__( 'Access & Role Control', 'wp-plugin-filter' ); ?></h2>
                            <p><?php echo esc_html__( 'Select the roles that are allowed to access the settings page and hide/unhide plugins. Administrators always have access.', 'wp-plugin-filter' ); ?></p>
                            <div class="folder-list">
                                <?php self::render_role_checkboxes(); ?>
                            </div>
                        </div>
                        
                        <?php submit_button( esc_html__( 'Save Settings', 'wp-plugin-filter' ) ); ?>
                    </form>
                </div>
            </div>
            <?php
        }

        /**
         * Render the plugin checkboxes.
         *
         * @param array $plugins The list of plugins.
         * @param array $plugins_to_hide The list of plugins to hide.
         */
        private static function render_plugin_checkboxes( $plugins, $plugins_to_hide ) {
            foreach ( $plugins as $plugin_file => $plugin_data ) {
                ?>
                <label class="plugin-item">
                    <input type="checkbox" name="wpf_plugins_to_hide[]" value="<?php echo esc_attr( $plugin_file ); ?>" <?php checked( in_array( $plugin_file, $plugins_to_hide, true ) ); ?>>
                    <span><?php echo esc_html( $plugin_data['Name'] ); ?></span>
                </label>
                <?php
            }
        }

        /**
         * Render the folder checkboxes.
         *
         * @param array $hide_unused_folders The list of folders to hide.
         */
        private static function render_folder_checkboxes( $hide_unused_folders ) {
            $folders = array(
                'active' => esc_html__( 'Active Plugins', 'wp-plugin-filter' ),
                'hidden' => esc_html__( 'Hidden Plugins', 'wp-plugin-filter' ),
                'inactive' => esc_html__( 'Inactive', 'wp-plugin-filter' ),
                'recently_activated' => esc_html__( 'Recently Active', 'wp-plugin-filter' ),
                'upgrade' => esc_html__( 'Update Available', 'wp-plugin-filter' ),
                'mustuse' => esc_html__( 'mu-plugins', 'wp-plugin-filter' ),
                'dropins' => esc_html__( 'Drop-ins', 'wp-plugin-filter' ),
                'auto-update-enabled' => esc_html__( 'Auto-updates Enabled', 'wp-plugin-filter' ),
                'auto-update-disabled' => esc_html__( 'Auto-updates Disabled', 'wp-plugin-filter' ),
            );
            foreach ( $folders as $key => $label ) {
                ?>
                <label class="folder-item">
                    <input type="checkbox" name="wpf_hide_unused_plugin_status[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $hide_unused_folders, true ) ); ?>>
                    <?php echo esc_html( $label ); ?>
                </label>
                <?php
            }
        }

        /**
         * Render the role checkboxes.
         */
        private static function render_role_checkboxes() {
            $editable_roles = get_editable_roles();
            $allowed_roles  = (array) get_option( 'wpf_allowed_roles', array() );

            foreach ( $editable_roles as $role_key => $role_data ) {
                if ( 'administrator' === $role_key ) {
                    // Administrator is always allowed
                    ?>
                    <label class="folder-item">
                        <input type="checkbox" checked disabled>
                        <span><strong><?php echo esc_html( $role_data['name'] ); ?></strong> (<?php echo esc_html__( 'Always Allowed', 'wp-plugin-filter' ); ?>)</span>
                    </label>
                    <?php
                    continue;
                }
                ?>
                <label class="folder-item">
                    <input type="checkbox" name="wpf_allowed_roles[]" value="<?php echo esc_attr( $role_key ); ?>" <?php checked( in_array( $role_key, $allowed_roles, true ) ); ?>>
                    <span><?php echo esc_html( $role_data['name'] ); ?></span>
                </label>
                <?php
            }
        }
    }
}