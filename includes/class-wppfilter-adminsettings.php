<?php
/**
 * Class WPPFilter_AdminSettings
 *
 * Handles the admin settings for the plugin.
 *
 * @package WPPluginFilter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WPPFilter_AdminSettings' ) ) {
    /**
     * Class WPPFilter_AdminSettings
     */
    class WPPFilter_AdminSettings {

        /**
         * Initialize the plugin.
         */
        public function __construct() {
            add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
            add_action( 'admin_init', array( $this, 'register_settings' ) );
            add_action( 'init', array( $this, 'load_plugin_text_domain' ) );

            new WPPFilter_PluginActions();

            add_filter(
                is_multisite()
                    ? 'network_admin_plugin_action_links_wp-plugin-filter/wp-plugin-filter.php'
                    : 'plugin_action_links_wp-plugin-filter/wp-plugin-filter.php',
                array( $this, 'plugin_action_links' )
            );
        }

        /**
         * Load the plugin's text domain for translation.
         */
        public function load_plugin_text_domain() {
            load_plugin_textdomain( 'wp-plugin-filter', false, dirname( plugin_basename( __FILE__ ) ) . '/../languages' );
        }

        /**
         * Add the settings page to the admin menu.
         */
        public function add_settings_page() {
            add_options_page(
                esc_html__( 'WP Plugin Filter Settings', 'wp-plugin-filter' ),
                esc_html__( 'WP Plugin Filter', 'wp-plugin-filter' ),
                'manage_options',
                'wp-plugin-filter',
                array( 'WPPFilter_SettingsPage', 'render_settings_page' )
            );
        }

        const PLUGINS_SETTING_ARGS_HIDE = array(
            'type' => 'array',
            'sanitize_callback' => array( 'WPPFilter_AdminSettings', 'sanitize_plugins' ),
            'default' => array()
        );
        /**
         * Register the plugin settings.
         */
        public function register_settings() {
            register_setting(
                'wpf_custom_plugin_filter_group',
                'wpf_plugins_to_hide',
                self::PLUGINS_SETTING_ARGS_HIDE
            );
        }
        /**
         * Sanitize the selected plugins.
         *
         * @param array $plugins The selected plugins.
         * @return array The sanitized plugins.
         */
        public static function sanitize_plugins( $plugins ) {
            if ( ! is_array( $plugins ) ) {
                return array();
            }

            $all_plugins     = get_plugins();
            $allowed_plugins = array_keys( $all_plugins );

            $selected_plugins = array();
            foreach ( $plugins as $plugin_file ) {
                if ( in_array( $plugin_file, $allowed_plugins, true ) ) {
                    $selected_plugins[] = sanitize_text_field( $plugin_file );
                }
            }

            return $selected_plugins;
        }

        /**
         * Add the settings link on the plugin page.
         *
         * @param array $links The existing links.
         * @return array The modified links.
         */
        public function plugin_action_links( $links ) {
            $settings_page = is_multisite() ? 'settings.php' : 'options-general.php';
            $settings_link = '<a href="' . esc_url( network_admin_url( $settings_page ) . '?page=wp-plugin-filter' ) . '">' . esc_html( 'Settings', 'wp-plugin-filter' ) . '</a>';
            $docs_link     = '<a href="https://mike.co.ke/wordpress-category/wp-plugin-filter/" target="_blank">' . esc_html( 'Docs', 'wp-plugin-filter' ) . '</a>';
            $support_link  = '<a href="https://wordpress.org/support/plugin/wp-plugin-filter/#new-topic-0" target="_blank">' . esc_html( 'Support', 'wp-plugin-filter' ) . '</a>';

            return array_merge( array( $settings_link, $docs_link, $support_link ), $links );
        }
        
    }
}