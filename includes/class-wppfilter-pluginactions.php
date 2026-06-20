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
            add_action( 'admin_notices', array( $this, 'display_admin_notices' ) );
            add_filter( 'plugin_action_links', array( $this, 'add_hide_unhide_plugin_link' ), 10, 4 );
            add_filter( 'bulk_actions-plugins', array( $this, 'register_bulk_actions' ) );
            add_filter( 'handle_bulk_actions-plugins', array( $this, 'handle_bulk_actions' ), 10, 3 );
            add_action( 'admin_init', array( $this, 'handle_individual_action' ) );
        }
        
        /**
         * Add the hidden plugins tab to the plugin status links.
         *
         * @param array $views The existing links.
         * @return array The modified links.
         */
        public function add_hidden_plugins_tab( $views ) {
            $plugins_to_hide      = get_option( 'wpf_plugins_to_hide', array() );
            $hidden_plugins_count = count( $plugins_to_hide );

            if ( ! empty( $plugins_to_hide ) ) {
                $total_plugins_count = count( get_plugins() ) - $hidden_plugins_count;
                
                // phpcs:disable WordPress.Security.NonceVerification.Recommended
                $is_plugins_page = isset( $_GET['plugin_status'] ) ? $_GET['plugin_status'] === 'all' : true;
                
                // phpcs:disable WordPress.Security.NonceVerification.Recommended
                $views['all'] = sprintf(
                    '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
                    esc_url( 'plugins.php' ),
                    $is_plugins_page ? 'current' : '',
                    esc_html__( 'Visible', 'wp-plugin-filter' ),
                    $total_plugins_count
                );
            }            
        
            if ( $hidden_plugins_count > 0 ) {
                $hidden_plugins_url = add_query_arg(
                    array(
                        'plugin_status' => 'hidden',
                    ),
                    'plugins.php'
                );
        
                // phpcs:disable WordPress.Security.NonceVerification.Recommended
                $current_class = ( isset( $_REQUEST['plugin_status'] ) && 
                // phpcs:disable WordPress.Security.NonceVerification.Recommended
                'hidden' === $_REQUEST['plugin_status'] ) ? ' class="current"' : ''; 
        
                $hidden_view = sprintf(
                    '<a href="%s"%s>%s <span class="count">(%d)</span></a>',
                    esc_url( $hidden_plugins_url ),
                    $current_class,
                    esc_html__( 'Hidden', 'wp-plugin-filter' ),
                    $hidden_plugins_count
                );
        
                $hidden_tab_position = get_option( 'wpf_hidden_tab_position', 'after_active' );
        
                if ( $hidden_tab_position === 'after_active' && isset( $views['active'] ) ) {
                    $views = $this->insert_after_key( $views, 'active', array( 'hidden' => $hidden_view ) );
                } else {
                    $views['hidden'] = $hidden_view;
                }
            }
        
            $hide_unused_folders = (array) get_option( 'wpf_hide_unused_plugin_status', array() );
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
        public function filter_plugins_list($plugins) {
            $plugins_to_hide = get_option('wpf_plugins_to_hide', array());
        
            // phpcs:disable WordPress.Security.NonceVerification.Recommended
            if (isset($_REQUEST['plugin_status']) && 'hidden' === $_REQUEST['plugin_status']) {
                // phpcs:enable WordPress.Security.NonceVerification.Recommended
                // On the 'hidden' status page, show only the hidden plugins
                $filtered_plugins = array();
        
                foreach ($plugins_to_hide as $plugin_file) {
                    if (isset($plugins[$plugin_file])) {
                        $filtered_plugins[$plugin_file] = $plugins[$plugin_file];
                    }
                }
        
                return $filtered_plugins;
            } else {
                global $pagenow;
                if ( 'plugins.php' === $pagenow ) {
                    foreach ($plugins_to_hide as $plugin_file) {
                        if (isset($plugins[$plugin_file])) {
                            unset($plugins[$plugin_file]);
                        }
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
                if ( ! current_user_can( 'activate_plugins' ) ) {
                    wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'wp-plugin-filter' ) );
                }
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
            if ( ! current_user_can( 'activate_plugins' ) ) {
                wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'wp-plugin-filter' ) );
            }
            
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'hide-plugin_' . $plugin_file ) ) {
                wp_die( esc_html__( 'Nonce verification failed', 'wp-plugin-filter' ) );
            }

            $hidden_plugins = get_option( 'wpf_plugins_to_hide', array() );

            if ( ! in_array( $plugin_file, $hidden_plugins, true ) ) {
                $hidden_plugins[] = $plugin_file;
                update_option( 'wpf_plugins_to_hide', $hidden_plugins );
            }

            wp_safe_redirect( add_query_arg( 'bulk_hide_plugins', 1, admin_url( 'plugins.php?plugin_status=hidden' ) ) );
            exit;
        }

        /**
         * Unhide a plugin.
         *
         * @param string $plugin_file The plugin file path.
         */
        public function unhide_plugin( $plugin_file ) {
            if ( ! current_user_can( 'activate_plugins' ) ) {
                wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'wp-plugin-filter' ) );
            }
            
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'unhide-plugin_' . $plugin_file ) ) {
                wp_die( esc_html__( 'Nonce verification failed', 'wp-plugin-filter' ) );
            }

            $hidden_plugins = get_option( 'wpf_plugins_to_hide', array() );

            if ( in_array( $plugin_file, $hidden_plugins, true ) ) {
                $hidden_plugins = array_diff( $hidden_plugins, array( $plugin_file ) );
                update_option( 'wpf_plugins_to_hide', $hidden_plugins );
            }

            wp_safe_redirect( add_query_arg( 'bulk_unhidden_plugins', 1, admin_url( 'plugins.php' ) ) );
            exit;
        }

        /**
         * Display admin notices for actions.
         */
        public function display_admin_notices() {
            global $pagenow;
            if ( 'plugins.php' !== $pagenow ) {
                return;
            }

            // phpcs:disable WordPress.Security.NonceVerification.Recommended
            if ( isset( $_GET['bulk_hide_plugins'] ) ) {
                $count = intval( $_GET['bulk_hide_plugins'] );
                printf(
                    '<div class="updated notice is-dismissible"><p>%s</p></div>',
                    esc_html( _n( 'Selected plugin has been hidden.', 'Selected plugins have been hidden.', $count, 'wp-plugin-filter' ) )
                );
            }

            if ( isset( $_GET['bulk_unhidden_plugins'] ) ) {
                $count = intval( $_GET['bulk_unhidden_plugins'] );
                printf(
                    '<div class="updated notice is-dismissible"><p>%s</p></div>',
                    esc_html( _n( 'Selected plugin has been unhidden.', 'Selected plugins have been unhidden.', $count, 'wp-plugin-filter' ) )
                );
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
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
            ob_start();

            if ( ! current_user_can( 'activate_plugins' ) ) {
                return $redirect_to;
            }

            if ( 'hide-selected' === $doaction ) {
                $hidden_plugins = get_option( 'wpf_plugins_to_hide', array() );

                if ( ! is_array( $hidden_plugins ) ) {
                    $hidden_plugins = array();
                }

                $hidden_plugins = array_unique( array_merge( $hidden_plugins, $plugin_ids ) );

                update_option( 'wpf_plugins_to_hide', $hidden_plugins );

                $redirect_to = add_query_arg( 'bulk_hide_plugins', count( $plugin_ids ), 'plugins.php?plugin_status=hidden' );
            } elseif ( 'unhide-selected' === $doaction ) {
                $hidden_plugins = get_option( 'wpf_plugins_to_hide', array() );

                if ( ! is_array( $hidden_plugins ) ) {
                    $hidden_plugins = array();
                }

                $hidden_plugins = array_diff( $hidden_plugins, $plugin_ids );

                update_option( 'wpf_plugins_to_hide', $hidden_plugins );

                $redirect_to = add_query_arg( 'bulk_unhidden_plugins', count( $plugin_ids ), 'plugins.php' );
            }

            ob_end_clean();

            return $redirect_to;
        }

    }
}
