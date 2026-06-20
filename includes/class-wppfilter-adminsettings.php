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

            new WPPFilter_PluginActions();

            add_filter(
                is_multisite()
                    ? 'network_admin_plugin_action_links_wp-plugin-filter/wp-plugin-filter.php'
                    : 'plugin_action_links_wp-plugin-filter/wp-plugin-filter.php',
                array( $this, 'plugin_action_links' )
            );
        }

        /**
         * Check if the current user has access to manage plugin filters.
         *
         * @return bool True if the user has access, false otherwise.
         */
        public static function current_user_has_access() {
            if ( ! is_user_logged_in() ) {
                return false;
            }

            // Users with manage_options capability (Administrators) always have access.
            if ( current_user_can( 'manage_options' ) ) {
                return true;
            }

            $allowed_roles = get_option( 'wpf_allowed_roles', array() );
            if ( ! is_array( $allowed_roles ) ) {
                $allowed_roles = array();
            }

            // If no roles are configured, default access to users who can manage plugins.
            if ( empty( $allowed_roles ) ) {
                return current_user_can( 'activate_plugins' );
            }

            $user = wp_get_current_user();
            foreach ( (array) $user->roles as $role ) {
                if ( in_array( $role, $allowed_roles, true ) ) {
                    return true;
                }
            }

            return false;
        }

        /**
         * Add the settings page to the admin menu.
         */
        public function add_settings_page() {
            if ( self::current_user_has_access() ) {
                add_menu_page(
                    esc_html__( 'WP Plugin Filter Settings', 'wp-plugin-filter' ),
                    esc_html__( 'Plugin Filter', 'wp-plugin-filter' ),
                    'read', // Generic capability, dynamic visibility is verified inside current_user_has_access()
                    'wp-plugin-filter',
                    array( 'WPPFilter_SettingsPage', 'render_settings_page' ),
                    'dashicons-filter', // Nice filter dashicon
                    66                  // Positioned after Plugins (65)
                );
            }
        }

        const PLUGINS_SETTING_ARGS_HIDE = array(
            'type' => 'array',
            'sanitize_callback' => array( 'WPPFilter_AdminSettings', 'sanitize_plugins' ),
            'default' => array()
        );

        const PLUGIN_STATUS_ARGS = array(
            'type' => 'array',
            'sanitize_callback' => array( 'WPPFilter_AdminSettings', 'sanitize_status' ),
            'default' => array()
        );

        const TAB_POSITION_ARGS = array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'after_active'
        );

        const ALLOWED_ROLES_ARGS = array(
            'type' => 'array',
            'sanitize_callback' => array( 'WPPFilter_AdminSettings', 'sanitize_roles' ),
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
            register_setting(
                'wpf_custom_plugin_filter_group',
                'wpf_hide_unused_plugin_status',
                self::PLUGIN_STATUS_ARGS
            );
            register_setting(
                'wpf_custom_plugin_filter_group',
                'wpf_hidden_tab_position',
                self::TAB_POSITION_ARGS
            );
            register_setting(
                'wpf_custom_plugin_filter_group',
                'wpf_allowed_roles',
                self::ALLOWED_ROLES_ARGS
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
         * Sanitize the plugin status values.
         *
         * @param array $status The selected status values.
         * @return array The sanitized status values.
         */
        public static function sanitize_status( $status ) {
            if ( ! is_array( $status ) ) {
                return array();
            }

            $allowed_statuses = array(
                'active',
                'hidden',
                'inactive',
                'recently_activated',
                'upgrade',
                'mustuse',
                'dropins',
                'auto-update-enabled',
                'auto-update-disabled'
            );

            $selected_statuses = array();
            foreach ( $status as $value ) {
                if ( in_array( $value, $allowed_statuses, true ) ) {
                    $selected_statuses[] = sanitize_text_field( $value );
                }
            }

            return $selected_statuses;
        }

        /**
         * Sanitize the allowed roles.
         *
         * @param array $roles The selected roles.
         * @return array The sanitized roles.
         */
        public static function sanitize_roles( $roles ) {
            if ( ! is_array( $roles ) ) {
                return array();
            }

            $editable_roles = get_editable_roles();
            $allowed_roles  = array_keys( $editable_roles );

            $selected_roles = array();
            foreach ( $roles as $role ) {
                if ( in_array( $role, $allowed_roles, true ) ) {
                    $selected_roles[] = sanitize_text_field( $role );
                }
            }

            return $selected_roles;
        }

        /**
         * Add the settings link on the plugin page.
         *
         * @param array $links The existing links.
         * @return array The modified links.
         */
        public function plugin_action_links( $links ) {
            $settings_url  = is_multisite() 
                ? network_admin_url( 'admin.php?page=wp-plugin-filter' ) 
                : admin_url( 'admin.php?page=wp-plugin-filter' );
            $settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'wp-plugin-filter' ) . '</a>';
            $docs_link     = '<a href="https://mike.co.ke/wordpress-category/wp-plugin-filter/" target="_blank">' . esc_html__( 'Docs', 'wp-plugin-filter' ) . '</a>';
            $support_link  = '<a href="https://wordpress.org/support/plugin/wp-plugin-filter/#new-topic-0" target="_blank">' . esc_html__( 'Support', 'wp-plugin-filter' ) . '</a>';

            return array_merge( array( $settings_link, $docs_link, $support_link ), $links );
        }
        
    }
}