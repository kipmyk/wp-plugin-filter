<?php
/**
 * Class WPPFilter_PluginActions
 *
 * Handles plugin list filtering, custom plugin group tabs, hide/unhide actions,
 * protected plugin locking, and visual update-badge filtering.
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
		 * Initialize plugin actions and filters.
		 */
		public function __construct() {
			add_filter( 'views_plugins', array( $this, 'add_custom_plugin_views' ) );
			add_filter( 'views_plugins-network', array( $this, 'add_custom_plugin_views' ) );
			add_filter( 'all_plugins', array( $this, 'filter_plugins_list' ) );
			add_action( 'admin_notices', array( $this, 'display_admin_notices' ) );
			add_action( 'network_admin_notices', array( $this, 'display_admin_notices' ) );
			add_filter( 'plugin_action_links', array( $this, 'filter_plugin_action_links' ), 20, 4 );
			add_filter( 'network_admin_plugin_action_links', array( $this, 'filter_plugin_action_links' ), 20, 4 );
			add_filter( 'plugin_row_meta', array( $this, 'render_plugin_note_meta' ), 20, 2 );
			add_filter( 'bulk_actions-plugins', array( $this, 'register_bulk_actions' ) );
			add_filter( 'bulk_actions-plugins-network', array( $this, 'register_bulk_actions' ) );
			add_filter( 'handle_bulk_actions-plugins', array( $this, 'handle_bulk_actions' ), 10, 3 );
			add_filter( 'handle_bulk_actions-plugins-network', array( $this, 'handle_bulk_actions' ), 10, 3 );
			add_action( 'admin_init', array( $this, 'handle_individual_action' ) );
			add_action( 'admin_init', array( $this, 'enforce_protected_plugin_locks' ), 1 );
			add_action( 'wp_ajax_delete-plugin', array( $this, 'block_ajax_delete_protected_plugin' ), 1 );
			add_action( 'admin_init', array( $this, 'redirect_restricted_plugins_page' ), 1 );
			add_action( 'admin_menu', array( $this, 'hide_plugins_menu_for_restricted' ), 999 );
			add_action( 'network_admin_menu', array( $this, 'hide_plugins_menu_for_restricted' ), 999 );
			add_action( 'admin_menu', array( $this, 'adjust_restricted_update_badges' ), 999 );
			add_action( 'network_admin_menu', array( $this, 'adjust_restricted_update_badges' ), 999 );
			add_action( 'load-plugins.php', array( $this, 'suppress_restricted_plugin_update_rows' ) );
		}

		/**
		 * Get the current plugin_status query parameter safely.
		 *
		 * @return string
		 */
		private function get_current_plugin_status() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_REQUEST['plugin_status'] ) && is_scalar( $_REQUEST['plugin_status'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return sanitize_key( wp_unslash( (string) $_REQUEST['plugin_status'] ) );
			}
			return '';
		}

		/**
		 * Count how many hidden plugins currently have updates available.
		 *
		 * @param array $hidden_plugins List of hidden plugin basenames.
		 * @return int
		 */
		private function count_hidden_plugin_updates( $hidden_plugins ) {
			if ( empty( $hidden_plugins ) ) {
				return 0;
			}

			$updates = get_site_transient( 'update_plugins' );
			if ( ! is_object( $updates ) || empty( $updates->response ) || ! is_array( $updates->response ) ) {
				return 0;
			}

			$count = 0;
			foreach ( $hidden_plugins as $plugin_file ) {
				if ( isset( $updates->response[ $plugin_file ] ) ) {
					++$count;
				}
			}

			return $count;
		}

		/**
		 * Add the Hidden tab, custom plugin group tabs, and hide unused status links.
		 *
		 * @param array $views The existing plugin status view links.
		 * @return array
		 */
		public function add_custom_plugin_views( $views ) {
			if ( WPPFilter_AdminSettings::is_bypass_active() ) {
				return $views;
			}

			$plugins_url    = WPPFilter_AdminSettings::get_plugins_page_url();
			$current_status = $this->get_current_plugin_status();
			$all_installed  = get_plugins();
			$should_hide    = WPPFilter_AdminSettings::should_hide_plugins_for_user();
			$is_stealth     = WPPFilter_AdminSettings::is_stealth_mode_enabled() && WPPFilter_AdminSettings::is_user_restricted();
			$hidden_plugins = $should_hide ? WPPFilter_AdminSettings::get_hidden_plugins() : array();
			$hidden_count   = count( $hidden_plugins );

			if ( $should_hide && $hidden_count > 0 ) {
				$visible_count = max( 0, count( $all_installed ) - $hidden_count );
				$is_all_view   = ( '' === $current_status || 'all' === $current_status );

				$views['all'] = sprintf(
					'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
					esc_url( $plugins_url ),
					$is_all_view ? ' class="current" aria-current="page"' : '',
					$is_stealth ? esc_html__( 'All', 'wp-plugin-filter' ) : esc_html__( 'Visible', 'wp-plugin-filter' ),
					$visible_count
				);

				if ( ! $is_stealth ) {
					$hidden_url    = add_query_arg( 'plugin_status', 'hidden', $plugins_url );
					$current_attr  = ( 'hidden' === $current_status ) ? ' class="current" aria-current="page"' : '';
					$updates_count = WPPFilter_AdminSettings::current_user_has_access()
						? $this->count_hidden_plugin_updates( $hidden_plugins )
						: 0;

					$update_badge = '';
					if ( $updates_count > 0 ) {
						$update_badge = sprintf(
							' <span class="wpf-hidden-update-badge" title="%s">%d</span>',
							esc_attr(
								sprintf(
									/* translators: %d: number of hidden plugins with available updates. */
									_n( '%d hidden plugin has an update available', '%d hidden plugins have updates available', $updates_count, 'wp-plugin-filter' ),
									$updates_count
								)
							),
							$updates_count
						);
					}

					$hidden_view = sprintf(
						'<a href="%s"%s>%s <span class="count">(%d)</span>%s</a>',
						esc_url( $hidden_url ),
						$current_attr,
						esc_html__( 'Hidden', 'wp-plugin-filter' ),
						$hidden_count,
						$update_badge
					);

					$hidden_tab_position = WPPFilter_AdminSettings::get_option( 'wpf_hidden_tab_position', 'after_active' );
					if ( 'after_active' === $hidden_tab_position && isset( $views['active'] ) ) {
						$views = $this->insert_after_key( $views, 'active', array( 'hidden' => $hidden_view ) );
					} else {
						$views['hidden'] = $hidden_view;
					}
				}
			}

			// Custom plugin groups / tabs.
			$groups = WPPFilter_AdminSettings::get_plugin_groups();
			if ( ! empty( $groups ) ) {
				$installed_keys = array_keys( $all_installed );
				foreach ( $groups as $group ) {
					if ( empty( $group['slug'] ) || empty( $group['name'] ) ) {
						continue;
					}

					$group_plugins = isset( $group['plugins'] ) && is_array( $group['plugins'] )
						? array_intersect( $group['plugins'], $installed_keys )
						: array();

					if ( $is_stealth && ! empty( $hidden_plugins ) ) {
						$group_plugins = array_diff( $group_plugins, $hidden_plugins );
					}

					$group_status_key = 'wpf_group_' . $group['slug'];
					$group_url        = add_query_arg( 'plugin_status', $group_status_key, $plugins_url );
					$group_current    = ( $group_status_key === $current_status ) ? ' class="current" aria-current="page"' : '';

					$views[ $group_status_key ] = sprintf(
						'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
						esc_url( $group_url ),
						$group_current,
						esc_html( $group['name'] ),
						count( $group_plugins )
					);
				}
			}

			// Hide selected unused default status groups (keep the active tab visible).
			$hide_unused_folders = (array) WPPFilter_AdminSettings::get_option( 'wpf_hide_unused_plugin_status', array() );
			if ( ! empty( $hide_unused_folders ) ) {
				foreach ( $hide_unused_folders as $folder ) {
					if ( $folder === $current_status ) {
						continue;
					}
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
		 * @param array  $items       The original array.
		 * @param string $key         The key to insert after.
		 * @param array  $new_element The new element to insert.
		 * @return array
		 */
		private function insert_after_key( $items, $key, $new_element ) {
			$new_array = array();
			foreach ( $items as $k => $v ) {
				$new_array[ $k ] = $v;
				if ( $k === $key ) {
					$new_array = array_merge( $new_array, $new_element );
				}
			}
			return $new_array;
		}

		/**
		 * Filter the plugins displayed on plugins.php based on hidden status or custom group.
		 *
		 * @param array $plugins The list of all plugins.
		 * @return array
		 */
		public function filter_plugins_list( $plugins ) {
			global $pagenow;

			if ( 'plugins.php' !== $pagenow || WPPFilter_AdminSettings::is_bypass_active() ) {
				return $plugins;
			}

			$current_status = $this->get_current_plugin_status();
			$should_hide    = WPPFilter_AdminSettings::should_hide_plugins_for_user();
			$is_stealth     = WPPFilter_AdminSettings::is_stealth_mode_enabled() && WPPFilter_AdminSettings::is_user_restricted();
			$hidden_plugins = $should_hide ? WPPFilter_AdminSettings::get_hidden_plugins() : array();

			// Handle custom plugin group view.
			if ( 0 === strpos( $current_status, 'wpf_group_' ) ) {
				$target_slug = substr( $current_status, strlen( 'wpf_group_' ) );
				$groups      = WPPFilter_AdminSettings::get_plugin_groups();

				foreach ( $groups as $group ) {
					if ( isset( $group['slug'] ) && $group['slug'] === $target_slug ) {
						$group_plugins = isset( $group['plugins'] ) && is_array( $group['plugins'] ) ? $group['plugins'] : array();
						$filtered      = array();

						foreach ( $group_plugins as $plugin_file ) {
							if ( $is_stealth && in_array( $plugin_file, $hidden_plugins, true ) ) {
								continue;
							}
							if ( isset( $plugins[ $plugin_file ] ) ) {
								$filtered[ $plugin_file ] = $plugins[ $plugin_file ];
							}
						}

						return $filtered;
					}
				}
			}

			// Handle Hidden tab view (blocked for restricted users in Stealth Mode).
			if ( 'hidden' === $current_status && $should_hide && ! $is_stealth ) {
				$filtered_plugins = array();
				foreach ( $hidden_plugins as $plugin_file ) {
					if ( isset( $plugins[ $plugin_file ] ) ) {
						$filtered_plugins[ $plugin_file ] = $plugins[ $plugin_file ];
					}
				}
				return $filtered_plugins;
			}

			// Default views: remove hidden plugins when hiding applies to this user.
			if ( $should_hide && ! empty( $hidden_plugins ) ) {
				foreach ( $hidden_plugins as $plugin_file ) {
					if ( isset( $plugins[ $plugin_file ] ) ) {
						unset( $plugins[ $plugin_file ] );
					}
				}
			}

			return $plugins;
		}

		/**
		 * Handle individual hide/unhide row actions.
		 */
		public function handle_individual_action() {
			global $pagenow;

			if ( 'plugins.php' !== $pagenow ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! isset( $_GET['action'], $_GET['plugin'] ) || ! is_scalar( $_GET['action'] ) || ! is_scalar( $_GET['plugin'] ) ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$action = sanitize_key( wp_unslash( (string) $_GET['action'] ) );
			if ( 'hide' !== $action && 'unhide' !== $action ) {
				return;
			}

			if ( ! WPPFilter_AdminSettings::current_user_has_access() ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'wp-plugin-filter' ), 403 );
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$plugin = sanitize_text_field( wp_unslash( (string) $_GET['plugin'] ) );

			if ( 'hide' === $action ) {
				check_admin_referer( 'hide-plugin_' . $plugin );
				$this->hide_plugin( $plugin );
			} elseif ( 'unhide' === $action ) {
				check_admin_referer( 'unhide-plugin_' . $plugin );
				$this->unhide_plugin( $plugin );
			}
		}

		/**
		 * Hide a single plugin.
		 *
		 * @param string $plugin_file The plugin basename.
		 */
		public function hide_plugin( $plugin_file ) {
			if ( ! WPPFilter_AdminSettings::current_user_has_access() ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'wp-plugin-filter' ), 403 );
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$installed    = array_keys( get_plugins() );
			$is_whitelist = ( 'whitelist' === WPPFilter_AdminSettings::get_filter_mode() );
			if ( in_array( $plugin_file, $installed, true ) ) {
				$stored = WPPFilter_AdminSettings::get_option( 'wpf_plugins_to_hide', array() );
				if ( ! is_array( $stored ) ) {
					$stored = array();
				}

				if ( $is_whitelist ) {
					// In whitelist mode, hiding means removing from the allowed list.
					if ( in_array( $plugin_file, $stored, true ) ) {
						$stored = array_values( array_diff( $stored, array( $plugin_file ) ) );
						WPPFilter_AdminSettings::update_option( 'wpf_plugins_to_hide', $stored );
						WPPFilter_ActivityLog::record( 'hidden', $plugin_file, '', WPPFilter_AdminSettings::is_network_mode() );
					}
				} elseif ( ! in_array( $plugin_file, $stored, true ) ) {
					$stored[] = $plugin_file;
					WPPFilter_AdminSettings::update_option( 'wpf_plugins_to_hide', array_values( $stored ) );
					WPPFilter_ActivityLog::record( 'hidden', $plugin_file, '', WPPFilter_AdminSettings::is_network_mode() );
				}
			}

			$valid_hidden = WPPFilter_AdminSettings::get_hidden_plugins();

			if ( ! empty( $installed ) && count( $valid_hidden ) >= count( $installed ) ) {
				$settings_redirect = add_query_arg(
					'wpf_all_hidden',
					1,
					WPPFilter_AdminSettings::get_settings_page_url()
				) . '#tab-plugins';
				wp_safe_redirect( $settings_redirect );
				exit;
			}

			$redirect = add_query_arg(
				'bulk_hide_plugins',
				1,
				WPPFilter_AdminSettings::get_plugins_page_url()
			);

			wp_safe_redirect( $redirect );
			exit;
		}

		/**
		 * Unhide a single plugin.
		 *
		 * @param string $plugin_file The plugin basename.
		 */
		public function unhide_plugin( $plugin_file ) {
			if ( ! WPPFilter_AdminSettings::current_user_has_access() ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'wp-plugin-filter' ), 403 );
			}

			$is_whitelist = ( 'whitelist' === WPPFilter_AdminSettings::get_filter_mode() );
			$stored       = WPPFilter_AdminSettings::get_option( 'wpf_plugins_to_hide', array() );
			if ( ! is_array( $stored ) ) {
				$stored = array();
			}

			if ( $is_whitelist ) {
				// In whitelist mode, unhiding means adding to the allowed list.
				if ( ! in_array( $plugin_file, $stored, true ) ) {
					$stored[] = $plugin_file;
					WPPFilter_AdminSettings::update_option( 'wpf_plugins_to_hide', array_values( $stored ) );
					WPPFilter_ActivityLog::record( 'unhidden', $plugin_file, '', WPPFilter_AdminSettings::is_network_mode() );
				}
			} elseif ( in_array( $plugin_file, $stored, true ) ) {
				$stored = array_values( array_diff( $stored, array( $plugin_file ) ) );
				WPPFilter_AdminSettings::update_option( 'wpf_plugins_to_hide', $stored );
				WPPFilter_ActivityLog::record( 'unhidden', $plugin_file, '', WPPFilter_AdminSettings::is_network_mode() );
			}

			$redirect = add_query_arg(
				'bulk_unhidden_plugins',
				1,
				WPPFilter_AdminSettings::get_plugins_page_url()
			);

			wp_safe_redirect( $redirect );
			exit;
		}

		/**
		 * Block deactivation, deletion, and plugin editing of protected plugins for restricted users.
		 */
		public function enforce_protected_plugin_locks() {
			global $pagenow;

			if ( WPPFilter_AdminSettings::is_bypass_active() || ! WPPFilter_AdminSettings::is_lock_protected_enabled() ) {
				return;
			}

			if ( ! WPPFilter_AdminSettings::is_user_restricted() ) {
				return;
			}

			$protected = WPPFilter_AdminSettings::get_protected_plugins();
			if ( empty( $protected ) ) {
				return;
			}

			// Block plugin file editor for protected plugins (including default first-plugin load).
			if ( 'plugin-editor.php' === $pagenow ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$requested_plugin = isset( $_REQUEST['plugin'] ) && is_scalar( $_REQUEST['plugin'] )
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended
					? sanitize_text_field( wp_unslash( (string) $_REQUEST['plugin'] ) )
					: '';
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$requested_file = isset( $_REQUEST['file'] ) && is_scalar( $_REQUEST['file'] )
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended
					? sanitize_text_field( wp_unslash( (string) $_REQUEST['file'] ) )
					: '';

				if ( '' === $requested_plugin && '' === $requested_file ) {
					if ( ! function_exists( 'get_plugins' ) ) {
						require_once ABSPATH . 'wp-admin/includes/plugin.php';
					}
					$installed_keys   = array_keys( get_plugins() );
					$requested_plugin = isset( $installed_keys[0] ) ? $installed_keys[0] : '';
				}

				foreach ( $protected as $protected_plugin ) {
					$plugin_dir = dirname( $protected_plugin );
					$matches    = ( $requested_plugin === $protected_plugin )
						|| ( $requested_file === $protected_plugin )
						|| ( '.' !== $plugin_dir && '' !== $requested_file && 0 === strpos( $requested_file, $plugin_dir . '/' ) );

					if ( $matches ) {
						wp_die(
							esc_html__( 'This plugin is protected and cannot be edited.', 'wp-plugin-filter' ),
							esc_html__( 'Plugin Protected', 'wp-plugin-filter' ),
							array( 'response' => 403 )
						);
					}
				}
				return;
			}

			if ( 'plugins.php' !== $pagenow ) {
				return;
			}

			// Determine requested action from GET or POST (single or bulk).
			$actions_to_check = array();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_REQUEST['action'] ) && is_scalar( $_REQUEST['action'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$req_action = sanitize_key( wp_unslash( (string) $_REQUEST['action'] ) );
				if ( '' !== $req_action && '-1' !== $req_action ) {
					$actions_to_check[] = $req_action;
				}
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_REQUEST['action2'] ) && is_scalar( $_REQUEST['action2'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$req_action2 = sanitize_key( wp_unslash( (string) $_REQUEST['action2'] ) );
				if ( '' !== $req_action2 && '-1' !== $req_action2 ) {
					$actions_to_check[] = $req_action2;
				}
			}

			$blocked_actions = array( 'deactivate', 'deactivate-selected', 'delete-selected' );
			if ( empty( array_intersect( $actions_to_check, $blocked_actions ) ) ) {
				return;
			}

			$target_plugins = array();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_REQUEST['plugin'] ) && is_scalar( $_REQUEST['plugin'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$target_plugins[] = sanitize_text_field( wp_unslash( (string) $_REQUEST['plugin'] ) );
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_REQUEST['checked'] ) && is_array( $_REQUEST['checked'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$raw_checked = wp_unslash( $_REQUEST['checked'] );
				foreach ( $raw_checked as $checked_item ) {
					if ( is_scalar( $checked_item ) ) {
						$target_plugins[] = sanitize_text_field( (string) $checked_item );
					}
				}
			}

			$overlap = array_intersect( $target_plugins, $protected );
			if ( ! empty( $overlap ) ) {
				wp_die(
					esc_html__( 'One or more selected plugins are protected and cannot be deactivated or deleted.', 'wp-plugin-filter' ),
					esc_html__( 'Plugin Protected', 'wp-plugin-filter' ),
					array( 'response' => 403 )
				);
			}
		}

		/**
		 * Intercept WordPress core AJAX plugin deletion (wp_ajax_delete-plugin)
		 * before core executes when a restricted user attempts to delete a protected plugin.
		 */
		public function block_ajax_delete_protected_plugin() {
			if ( WPPFilter_AdminSettings::is_bypass_active() || ! WPPFilter_AdminSettings::is_lock_protected_enabled() ) {
				return;
			}

			if ( ! WPPFilter_AdminSettings::is_user_restricted() ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$plugin = isset( $_POST['plugin'] ) && is_scalar( $_POST['plugin'] )
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				? sanitize_text_field( wp_unslash( (string) $_POST['plugin'] ) )
				: '';
			if ( '' === $plugin ) {
				return;
			}

			$protected = WPPFilter_AdminSettings::get_protected_plugins();
			if ( in_array( $plugin, $protected, true ) ) {
				wp_send_json_error(
					array(
						'errorMessage' => __( 'This plugin is protected and cannot be deleted.', 'wp-plugin-filter' ),
					),
					403
				);
			}
		}

		/**
		 * Remove the Plugins sidebar menu item for restricted users when enabled.
		 */
		public function hide_plugins_menu_for_restricted() {
			if ( ! WPPFilter_AdminSettings::is_hide_plugins_menu_enabled() || ! WPPFilter_AdminSettings::is_user_restricted() ) {
				return;
			}

			remove_menu_page( 'plugins.php' );
		}

		/**
		 * Redirect restricted users away from plugins.php to the Dashboard when enabled.
		 */
		public function redirect_restricted_plugins_page() {
			global $pagenow;

			if ( 'plugins.php' !== $pagenow || wp_doing_ajax() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
				return;
			}

			if ( ! WPPFilter_AdminSettings::is_hide_plugins_menu_enabled() || ! WPPFilter_AdminSettings::is_user_restricted() ) {
				return;
			}

			$destination = WPPFilter_AdminSettings::is_network_mode() ? network_admin_url() : admin_url();
			wp_safe_redirect( $destination );
			exit;
		}

		/**
		 * Visually subtract hidden plugin update counts from the admin sidebar badge
		 * for restricted users only (never hooks or alters WordPress update transients).
		 */
		public function adjust_restricted_update_badges() {
			global $menu;

			if ( ! is_array( $menu ) || ! WPPFilter_AdminSettings::is_hide_update_badges_enabled() ) {
				return;
			}

			if ( ! WPPFilter_AdminSettings::is_user_restricted() ) {
				return;
			}

			$hidden_plugins = WPPFilter_AdminSettings::get_hidden_plugins();
			$hidden_updates = $this->count_hidden_plugin_updates( $hidden_plugins );
			if ( $hidden_updates <= 0 ) {
				return;
			}

			$updates = get_site_transient( 'update_plugins' );
			if ( ! is_object( $updates ) || empty( $updates->response ) || ! is_array( $updates->response ) ) {
				return;
			}

			$remaining_updates = max( 0, count( $updates->response ) - $hidden_updates );

			foreach ( $menu as $index => $item ) {
				if ( isset( $item[2] ) && 'plugins.php' === $item[2] && isset( $item[0] ) ) {
					$stripped   = preg_replace( '/<span\b[^>]*>.*?<\/span>/is', '', (string) $item[0] );
					$base_label = wp_strip_all_tags( is_string( $stripped ) ? $stripped : (string) $item[0] );
					if ( $remaining_updates > 0 ) {
						$badge = sprintf(
							' <span class="update-plugins count-%1$d"><span class="plugin-count">%2$s</span></span>',
							$remaining_updates,
							number_format_i18n( $remaining_updates )
						);
						// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
						$menu[ $index ][0] = esc_html( trim( $base_label ) ) . $badge;
					} else {
						// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
						$menu[ $index ][0] = esc_html( trim( $base_label ) );
					}
					break;
				}
			}
		}

		/**
		 * Remove inline update-available rows for hidden plugins for restricted users.
		 */
		public function suppress_restricted_plugin_update_rows() {
			if ( ! WPPFilter_AdminSettings::is_hide_update_badges_enabled() || ! WPPFilter_AdminSettings::is_user_restricted() ) {
				return;
			}

			$hidden_plugins = WPPFilter_AdminSettings::get_hidden_plugins();
			foreach ( $hidden_plugins as $plugin_file ) {
				remove_action( 'after_plugin_row_' . $plugin_file, 'wp_plugin_update_row', 10 );
			}
		}

		/**
		 * Display admin notices for hide/unhide actions and emergency bypass mode.
		 */
		public function display_admin_notices() {
			global $pagenow;

			// Show bypass warning on plugins.php and the plugin settings page for authorized users.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$is_settings_page = isset( $_GET['page'] ) && is_scalar( $_GET['page'] ) && 'wp-plugin-filter' === sanitize_key( wp_unslash( (string) $_GET['page'] ) );
			if ( WPPFilter_AdminSettings::is_bypass_active() && ( 'plugins.php' === $pagenow || $is_settings_page ) && WPPFilter_AdminSettings::current_user_has_access() ) {
				printf(
					'<div class="notice notice-warning"><p>%s</p></div>',
					esc_html__( 'WP Plugin Filter emergency bypass is active (WPPF_DISABLE_HIDE is true in wp-config.php). All hiding, stealth, and lock rules are temporarily suspended.', 'wp-plugin-filter' )
				);
			}

			if ( 'plugins.php' !== $pagenow ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET['bulk_hide_plugins'] ) && is_scalar( $_GET['bulk_hide_plugins'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$count = absint( $_GET['bulk_hide_plugins'] );
				printf(
					'<div class="updated notice is-dismissible"><p>%s</p></div>',
					esc_html( _n( 'Selected plugin has been hidden.', 'Selected plugins have been hidden.', $count, 'wp-plugin-filter' ) )
				);
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET['bulk_unhidden_plugins'] ) && is_scalar( $_GET['bulk_unhidden_plugins'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$count = absint( $_GET['bulk_unhidden_plugins'] );
				printf(
					'<div class="updated notice is-dismissible"><p>%s</p></div>',
					esc_html( _n( 'Selected plugin has been unhidden.', 'Selected plugins have been unhidden.', $count, 'wp-plugin-filter' ) )
				);
			}
		}

		/**
		 * Display a saved private admin note inline in the plugin row meta on plugins.php.
		 *
		 * @param array  $plugin_meta Existing row meta items.
		 * @param string $plugin_file Plugin basename.
		 * @return array
		 */
		public function render_plugin_note_meta( $plugin_meta, $plugin_file ) {
			if ( WPPFilter_AdminSettings::is_bypass_active() ) {
				return $plugin_meta;
			}

			$notes = WPPFilter_AdminSettings::get_plugin_notes();
			if ( isset( $notes[ $plugin_file ] ) && '' !== $notes[ $plugin_file ] ) {
				$plugin_meta[] = sprintf(
					'<span class="wpf-inline-plugin-note"><strong>%s</strong> %s</span>',
					esc_html__( 'Note:', 'wp-plugin-filter' ),
					esc_html( $notes[ $plugin_file ] )
				);
			}

			return $plugin_meta;
		}

		/**
		 * Add Hide/Unhide row links and strip Deactivate/Delete/Edit links for locked plugins.
		 *
		 * @param array  $actions     Existing row actions.
		 * @param string $plugin_file The plugin basename.
		 * @param array  $plugin_data Plugin header data.
		 * @param string $context     Current plugin list context.
		 * @return array
		 */
		public function filter_plugin_action_links( $actions, $plugin_file, $plugin_data, $context ) {
			unset( $plugin_data, $context );

			// Strip dangerous row actions for protected plugins for restricted users.
			$protected = WPPFilter_AdminSettings::get_protected_plugins();
			if ( in_array( $plugin_file, $protected, true ) ) {
				unset( $actions['deactivate'], $actions['delete'], $actions['edit'] );
			}

			// Only show Hide/Unhide links to users with access (and not restricted under Stealth Mode).
			if ( ! WPPFilter_AdminSettings::current_user_has_access() ) {
				return $actions;
			}

			if ( WPPFilter_AdminSettings::is_stealth_mode_enabled() && WPPFilter_AdminSettings::is_user_restricted() ) {
				return $actions;
			}

			$plugins_url    = WPPFilter_AdminSettings::get_plugins_page_url();
			$current_status = $this->get_current_plugin_status();
			$hidden_plugins = WPPFilter_AdminSettings::get_hidden_plugins();

			if ( 'hidden' === $current_status ) {
				$unhide_url = wp_nonce_url(
					add_query_arg(
						array(
							'plugin_status' => 'hidden',
							'action'        => 'unhide',
							'plugin'        => $plugin_file,
						),
						$plugins_url
					),
					'unhide-plugin_' . $plugin_file
				);

				$actions['unhide'] = sprintf(
					'<a href="%s" class="unhide-plugin">%s</a>',
					esc_url( $unhide_url ),
					esc_html__( 'Unhide', 'wp-plugin-filter' )
				);
			} elseif ( ! in_array( $plugin_file, $hidden_plugins, true ) ) {
				$hide_url = wp_nonce_url(
					add_query_arg(
						array(
							'action' => 'hide',
							'plugin' => $plugin_file,
						),
						$plugins_url
					),
					'hide-plugin_' . $plugin_file
				);

				$actions['hide'] = sprintf(
					'<a href="%s" class="hide-plugin">%s</a>',
					esc_url( $hide_url ),
					esc_html__( 'Hide', 'wp-plugin-filter' )
				);
			}

			return $actions;
		}

		/**
		 * Register Hide/Unhide bulk actions for authorized users.
		 *
		 * @param array $bulk_actions Existing bulk actions.
		 * @return array
		 */
		public function register_bulk_actions( $bulk_actions ) {
			if ( ! WPPFilter_AdminSettings::current_user_has_access() ) {
				return $bulk_actions;
			}

			if ( WPPFilter_AdminSettings::is_stealth_mode_enabled() && WPPFilter_AdminSettings::is_user_restricted() ) {
				return $bulk_actions;
			}

			if ( 'hidden' === $this->get_current_plugin_status() ) {
				$bulk_actions['unhide-selected'] = esc_html__( 'Unhide', 'wp-plugin-filter' );
			} else {
				$bulk_actions['hide-selected'] = esc_html__( 'Hide', 'wp-plugin-filter' );
			}

			return $bulk_actions;
		}

		/**
		 * Handle Hide/Unhide bulk actions.
		 *
		 * @param string $redirect_to The redirect URL.
		 * @param string $doaction    The action being performed.
		 * @param array  $plugin_ids  The selected plugin basenames.
		 * @return string
		 */
		public function handle_bulk_actions( $redirect_to, $doaction, $plugin_ids ) {
			if ( 'hide-selected' !== $doaction && 'unhide-selected' !== $doaction ) {
				return $redirect_to;
			}

			if ( ! WPPFilter_AdminSettings::current_user_has_access() ) {
				return $redirect_to;
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$installed       = array_keys( get_plugins() );
			$valid_selection = array_values( array_intersect( (array) $plugin_ids, $installed ) );
			$plugins_url     = WPPFilter_AdminSettings::get_plugins_page_url();

			$stored       = WPPFilter_AdminSettings::get_option( 'wpf_plugins_to_hide', array() );
			$is_whitelist = ( 'whitelist' === WPPFilter_AdminSettings::get_filter_mode() );
			if ( ! is_array( $stored ) ) {
				$stored = array();
			}

			if ( 'hide-selected' === $doaction ) {
				if ( $is_whitelist ) {
					$newly_hidden = array_intersect( $valid_selection, $stored );
					$stored       = array_values( array_diff( $stored, $valid_selection ) );
				} else {
					$newly_hidden = array_diff( $valid_selection, $stored );
					$stored       = array_values( array_unique( array_merge( $stored, $valid_selection ) ) );
				}
				WPPFilter_AdminSettings::update_option( 'wpf_plugins_to_hide', $stored );

				foreach ( $newly_hidden as $plugin_file ) {
					WPPFilter_ActivityLog::record( 'hidden', $plugin_file, '', WPPFilter_AdminSettings::is_network_mode() );
				}

				$valid_hidden = WPPFilter_AdminSettings::get_hidden_plugins();
				if ( ! empty( $installed ) && count( $valid_hidden ) >= count( $installed ) ) {
					return add_query_arg(
						'wpf_all_hidden',
						1,
						WPPFilter_AdminSettings::get_settings_page_url()
					) . '#tab-plugins';
				}

				return add_query_arg(
					'bulk_hide_plugins',
					count( $valid_selection ),
					$plugins_url
				);
			}

			if ( 'unhide-selected' === $doaction ) {
				if ( $is_whitelist ) {
					$newly_unhidden = array_diff( $valid_selection, $stored );
					$stored         = array_values( array_unique( array_merge( $stored, $valid_selection ) ) );
				} else {
					$newly_unhidden = array_intersect( $valid_selection, $stored );
					$stored         = array_values( array_diff( $stored, $valid_selection ) );
				}
				WPPFilter_AdminSettings::update_option( 'wpf_plugins_to_hide', $stored );

				foreach ( $newly_unhidden as $plugin_file ) {
					WPPFilter_ActivityLog::record( 'unhidden', $plugin_file, '', WPPFilter_AdminSettings::is_network_mode() );
				}

				return add_query_arg(
					'bulk_unhidden_plugins',
					count( $valid_selection ),
					$plugins_url
				);
			}

			return $redirect_to;
		}
	}
}
