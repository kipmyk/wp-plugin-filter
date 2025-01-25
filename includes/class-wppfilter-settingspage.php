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
            // Cache the results of get_plugins() and get_option() to minimize function calls
            $plugins = get_plugins();
            $plugins_to_hide = get_option( 'wpf_plugins_to_hide', array() );
            $all_hidden = count( $plugins_to_hide ) === count( $plugins );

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
    }
}