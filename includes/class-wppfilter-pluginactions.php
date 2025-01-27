<?php
/**
 * Class WPPFilter_PluginActions
 *
 * Handles plugin actions such as hiding/unhiding plugins.
 *
 * @package WPPluginFilter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WPPFilter_PluginActions' ) ) {

    /**
     * Class WPPFilter_PluginActions
     */
    class WPPFilter_PluginActions {

        /**
         * Initialize plugin actions.
         */
        public function __construct() {
            add_filter( 'views_plugins', array( $this, 'add_hidden_plugins_tab' ) );
            add_filter( 'all_plugins', array( $this, 'filter_plugins_list' ) );
            add_action( 'admin_notices', array( $this, 'handle_unhide_plugins' ) );
            add_filter( 'plugin_action_links', array( $this, 'add_hide_unhide_plugin_link' ), 10, 4 );
            add_filter( 'bulk_actions-plugins', array( $this, 'register_bulk_actions' ) );
            add_filter( 'handle_bulk_actions-plugins', array( $this, 'handle_bulk_actions' ), 10, 3 );
            add_action( 'admin_init', array( $this, 'handle_individual_action' ) );
            add_action( 'admin_init', array( $this, 'register_settings' ) );
        }

        /**
         * Add the hidden plugins tab to the plugin status links.
         *
         * @param array $views The existing links.
         * @return array The modified links.
         */
        public function add_hidden_plugins_tab( $views ) {
            $hidden_plugins_count = count( get_option( 'wpf_plugins_to_hide', array() ) );
            $hidden_plugins_url   = add_query_arg(
                array(
                    'plugin_status' => 'hidden',
                ),
                'plugins.php'
            );

            $hidden_view = sprintf(
                '<li class="hidden"><a href="%s">%s <span class="count">(%d)</span></a></li>',
                esc_url( $hidden_plugins_url ),
                esc_html__( 'Hidden', 'wp-plugin-filter' ),
                $hidden_plugins_count
            );

            $hidden_tab_position = get_option( 'wpf_hidden_tab_position', 'after_active' );

            // Add the `hidden` tab after `active` if the position is set to `after_active`.
            if ( $hidden_tab_position === 'after_active' && isset( $views['active'] ) ) {
                $views = $this->insert_after_key( $views, 'active', array( 'hidden' => $hidden_view ) );
            } else {
                // If the condition fails, append `hidden` to the end of the array.
                $views['hidden'] = $hidden_view;
            }

            // Optionally hide unused folders
            $hide_unused_folders = get_option( 'wpf_hide_unused_plugin_status', array() );
            if ( ! empty( $hide_unused_folders ) ) {
                foreach ( $hide_unused_folders as $folder ) {
                    if ( isset( $views[ $folder ] ) ) {
                        unset( $views[ $folder ] );
                    }
                }
            }

            return $views;
        }


        /**
         * Insert an element after a specific key in an associative array.
         *
         * @param array $array The original array.
         * @param string $key The key to insert after.
         * @param array $new_element The new element to insert.
         * @return array The modified array.
         */
        private function insert_after_key( $array, $key, $new_element ) {
            $new_array = array();
            foreach ( $array as $k => $v ) {
                $new_array[ $k ] = $v;
                if ( $k === $key ) {
                    $new_array = array_merge( $new_array, $new_element );
                }
            }
            return $new_array;
        }

        /**
         * Filter the plugins displayed based on the 'Hidden' status.
         *
         * @param array $plugins The list of all plugins.
         * @return array The filtered list of plugins.
         */
        public function filter_plugins_list( $plugins ) {
            $plugins_to_hide = get_option( 'wpf_plugins_to_hide', array() );
            // phpcs:disable WordPress.Security.NonceVerification.Recommended
            if ( isset( $_REQUEST['plugin_status'] ) && 'hidden' === $_REQUEST['plugin_status'] ) { 
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
                $filtered_plugins = array();

                foreach ( $plugins_to_hide as $plugin_file ) {
                    if ( isset( $plugins[ $plugin_file ] ) ) {
                        $filtered_plugins[ $plugin_file ] = $plugins[ $plugin_file ];
                    }
                }

                return $filtered_plugins;
            } else {
                foreach ( $plugins_to_hide as $plugin_file ) {
                    if ( isset( $plugins[ $plugin_file ] ) ) {
                        unset( $plugins[ $plugin_file ] );
                    }
                }

                return $plugins;
            }
        }

        /**
         * Handle individual hide/unhide actions.
         */
        public function handle_individual_action() {
            if ( isset( $_GET['action'] ) && isset( $_GET['plugin'] ) ) {
                $plugin = sanitize_text_field( wp_unslash( $_GET['plugin'] ) );
                if ( 'hide' === $_GET['action'] ) {
                    check_admin_referer( 'hide-plugin_' . $plugin );
                    $this->hide_plugin( $plugin );
                } elseif ( 'unhide' === $_GET['action'] ) {
                    check_admin_referer( 'unhide-plugin_' . $plugin );
                    $this->unhide_plugin( $plugin );
                }
            }
        }

        /**
         * Hide a plugin.
         *
         * @param string $plugin_file The plugin file path.
         */
        public function hide_plugin( $plugin_file ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'hide-plugin_' . $plugin_file ) ) {
                wp_die( esc_html__( 'Nonce verification failed', 'wp-plugin-filter' ) );
            }

            $hidden_plugins = get_option( 'wpf_plugins_to_hide', array() );

            if ( ! in_array( $plugin_file, $hidden_plugins, true ) ) {
                $hidden_plugins[] = $plugin_file;
                update_option( 'wpf_plugins_to_hide', $hidden_plugins );
            }

            wp_safe_redirect( admin_url( 'plugins.php' ) );
            exit;
        }

        /**
         * Unhide a plugin.
         *
         * @param string $plugin_file The plugin file path.
         */
        public function unhide_plugin( $plugin_file ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'unhide-plugin_' . $plugin_file ) ) {
                wp_die( esc_html__( 'Nonce verification failed', 'wp-plugin-filter' ) );
            }

            $hidden_plugins = get_option( 'wpf_plugins_to_hide', array() );

            if ( in_array( $plugin_file, $hidden_plugins, true ) ) {
                $hidden_plugins = array_diff( $hidden_plugins, array( $plugin_file ) );
                update_option( 'wpf_plugins_to_hide', $hidden_plugins );
            }

            wp_safe_redirect( admin_url( 'plugins.php?plugin_status=hidden' ) );
            exit;
        }

        /**
         * Handle unhide plugins form submission.
         */
        public function handle_unhide_plugins() {
            if ( isset( $_REQUEST['plugin_status'] ) && 'hidden' === $_REQUEST['plugin_status'] ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                if ( isset( $_POST['wpf_unhide_plugins_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpf_unhide_plugins_nonce'] ) ), 'wpf_unhide_plugins_nonce' ) ) {
                    $plugins_to_unhide = isset( $_POST['wpf_plugins_to_unhide'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['wpf_plugins_to_unhide'] ) ) : array();
                    $hidden_plugins    = get_option( 'wpf_plugins_to_hide', array() );

                    $hidden_plugins = array_diff( $hidden_plugins, $plugins_to_unhide );
                    update_option( 'wpf_plugins_to_hide', $hidden_plugins );

                    echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'Selected plugins have been unhidden.', 'wp-plugin-filter' ) . '</p></div>';

                    wp_safe_redirect( admin_url( 'plugins.php?bulk_unhidden_plugins=1' ) );
                    exit;
                }

                add_filter( 'all_plugins', array( $this, 'filter_plugins_list' ) );
            }
        }

        /**
         * Add the hide/unhide plugin link to each plugin row.
         *
         * @param array  $actions The existing actions.
         * @param string $plugin_file The plugin file path.
         * @param array  $plugin_data The plugin data.
         * @param string $context The context.
         * @return array The modified actions.
         */
        public function add_hide_unhide_plugin_link( $actions, $plugin_file, $plugin_data, $context ) {
            $plugins_to_hide = get_option( 'wpf_plugins_to_hide', array() );
            // phpcs:disable WordPress.Security.NonceVerification.Recommended
            if ( isset( $_REQUEST['plugin_status'] ) && 'hidden' === $_REQUEST['plugin_status'] ) {
                // phpcs:enable WordPress.Security.NonceVerification.Recommended
                $unhide_link = sprintf(
                    '<a href="%s" class="unhide-plugin">%s</a>',
                    wp_nonce_url(
                        add_query_arg(
                            array(
                                'action' => 'unhide',
                                'plugin' => $plugin_file,
                            ),
                            'plugins.php?plugin_status=hidden'
                        ),
                        'unhide-plugin_' . $plugin_file
                    ),
                    esc_html__( 'Unhide', 'wp-plugin-filter' )
                );
                $actions['unhide'] = $unhide_link;
            } else {
                if ( ! in_array( $plugin_file, $plugins_to_hide, true ) ) {
                    $hide_link = sprintf(
                        '<a href="%s" class="hide-plugin">%s</a>',
                        wp_nonce_url(
                            add_query_arg(
                                array(
                                    'action' => 'hide',
                                    'plugin' => $plugin_file,
                                ),
                                'plugins.php'
                            ),
                            'hide-plugin_' . $plugin_file
                        ),
                        esc_html__( 'Hide', 'wp-plugin-filter' )
                    );
                    $actions['hide'] = $hide_link;
                }
            }

            return $actions;
        }

        /**
         * Register bulk actions.
         *
         * @param array $bulk_actions The existing bulk actions.
         * @return array The modified bulk actions.
         */
        public function register_bulk_actions( $bulk_actions ) {
            // phpcs:disable WordPress.Security.NonceVerification.Recommended
            if ( isset( $_REQUEST['plugin_status'] ) && 'hidden' === $_REQUEST['plugin_status'] ) { 
                // phpcs:enable WordPress.Security.NonceVerification.Recommended
                $bulk_actions['unhide-selected'] = esc_html__( 'Unhide', 'wp-plugin-filter' );
            } else {
                $bulk_actions['hide-selected'] = esc_html__( 'Hide', 'wp-plugin-filter' );
            }
            return $bulk_actions;
        }

        /**
         * Handle bulk actions.
         *
         * @param string $redirect_to The redirect URL.
         * @param string $doaction The action being performed.
         * @param array  $plugin_ids The selected plugin IDs.
         * @return string The modified redirect URL.
         */
        public function handle_bulk_actions( $redirect_to, $doaction, $plugin_ids ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'bulk-plugins' ) ) {
                return $redirect_to; // Nonce verification failed.
            }

            $hidden_plugins = get_option( 'wpf_plugins_to_hide', array() );

            if ( 'hide-selected' === $doaction ) {
                foreach ( $plugin_ids as $plugin_file ) {
                    $plugin_file = sanitize_text_field( wp_unslash( $plugin_file ) );
                    if ( ! in_array( $plugin_file, $hidden_plugins, true ) ) {
                        $hidden_plugins[] = $plugin_file;
                    }
                }
                update_option( 'wpf_plugins_to_hide', $hidden_plugins );
                $redirect_to = add_query_arg( 'bulk_hidden_plugins', count( $plugin_ids ), $redirect_to );
            }

            if ( 'unhide-selected' === $doaction ) {
                $plugin_ids = array_map( 'sanitize_text_field', wp_unslash( $plugin_ids ) );
                $hidden_plugins = array_diff( $hidden_plugins, $plugin_ids );
                update_option( 'wpf_plugins_to_hide', $hidden_plugins );

                $redirect_to = remove_query_arg( 'plugin_status', $redirect_to );
                $redirect_to = add_query_arg( 'bulk_unhidden_plugins', count( $plugin_ids ), $redirect_to );
            }

            return $redirect_to;
        }

        /**
         * Register settings.
         */
        public function register_settings() {
            register_setting( 'wpf_custom_plugin_filter_group', 'wpf_plugins_to_hide' );
            register_setting( 'wpf_custom_plugin_filter_group', 'wpf_hide_unused_plugin_status' );
            register_setting( 'wpf_custom_plugin_filter_group', 'wpf_hidden_tab_position' );
        }
    }
}

// Initialize the class
new WPPFilter_PluginActions();