<?php
/**
 * Class WPPFilter_ActivityLog
 *
 * Tracks plugin lifecycle revisions (install, update, activate, deactivate,
 * delete, hide, unhide) with user attribution in a capped non-autoloaded option.
 *
 * @package WPPluginFilter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WPPFilter_ActivityLog' ) ) {
	/**
	 * Class WPPFilter_ActivityLog
	 */
	class WPPFilter_ActivityLog {

		/**
		 * Option key storing the capped activity ring buffer.
		 *
		 * @var string
		 */
		const OPTION_NAME = 'wpf_activity_log';

		/**
		 * Maximum number of revision entries retained.
		 *
		 * @var int
		 */
		const MAX_ENTRIES = 100;

		/**
		 * Strict allow-list of tracked plugin actions.
		 *
		 * @var array
		 */
		const ALLOWED_ACTIONS = array(
			'installed',
			'updated',
			'activated',
			'deactivated',
			'deleted',
			'hidden',
			'unhidden',
		);

		/**
		 * Temporary cache of plugin names captured immediately prior to deletion.
		 *
		 * @var array
		 */
		private static $pending_deleted_names = array();

		/**
		 * Register WordPress plugin lifecycle hooks and clear-log handlers.
		 */
		public function __construct() {
			add_action( 'activated_plugin', array( $this, 'on_activated_plugin' ), 10, 2 );
			add_action( 'deactivated_plugin', array( $this, 'on_deactivated_plugin' ), 10, 2 );
			add_action( 'upgrader_process_complete', array( $this, 'on_upgrader_process_complete' ), 10, 2 );
			add_action( 'delete_plugin', array( $this, 'on_before_delete_plugin' ), 10, 1 );
			add_action( 'deleted_plugin', array( $this, 'on_deleted_plugin' ), 10, 2 );
			add_action( 'admin_post_wpf_clear_activity_log', array( $this, 'handle_clear_log_request' ) );
			add_action( 'network_admin_edit_wpf_clear_activity_log', array( $this, 'handle_clear_log_request' ) );
			add_action( 'wp_ajax_wpf_clear_activity_log', array( $this, 'ajax_clear_log' ) );
		}

		/**
		 * Record a plugin lifecycle event.
		 *
		 * @param string $action       Action key from ALLOWED_ACTIONS.
		 * @param string $plugin_file  Plugin basename (e.g. akismet/akismet.php).
		 * @param string $plugin_name  Optional human-readable plugin name.
		 * @param bool   $network_wide Whether the action was network-wide on Multisite.
		 */
		public static function record( $action, $plugin_file, $plugin_name = '', $network_wide = false ) {
			if ( ! is_scalar( $action ) || ! is_scalar( $plugin_file ) ) {
				return;
			}

			$action      = sanitize_key( (string) $action );
			$plugin_file = sanitize_text_field( (string) $plugin_file );
			$plugin_name = is_scalar( $plugin_name ) ? (string) $plugin_name : '';

			if ( '' === $plugin_file || ! in_array( $action, self::ALLOWED_ACTIONS, true ) ) {
				return;
			}

			if ( '' === $plugin_name ) {
				$plugin_name = self::resolve_plugin_name( $plugin_file );
			}

			$user_id    = get_current_user_id();
			$user_login = __( 'System', 'wp-plugin-filter' );

			if ( $user_id > 0 ) {
				$user = get_userdata( $user_id );
				if ( $user && ! empty( $user->user_login ) ) {
					$user_login = $user->user_login;
				}
			} elseif ( defined( 'WP_CLI' ) && WP_CLI ) {
				$user_login = 'WP-CLI';
			}

			$entry = array(
				'timestamp'   => time(),
				'user_id'     => $user_id,
				'user_login'  => sanitize_text_field( $user_login ),
				'action'      => $action,
				'plugin'      => $plugin_file,
				'plugin_name' => sanitize_text_field( $plugin_name ),
				'network'     => (bool) $network_wide,
			);

			$use_network = ( (bool) $network_wide && is_multisite() ) || WPPFilter_AdminSettings::is_network_mode();
			$entries     = self::get_raw_entries( $use_network );

			array_unshift( $entries, $entry );
			if ( count( $entries ) > self::MAX_ENTRIES ) {
				$entries = array_slice( $entries, 0, self::MAX_ENTRIES );
			}

			if ( $use_network ) {
				update_site_option( self::OPTION_NAME, $entries );
			} else {
				update_option( self::OPTION_NAME, $entries, false );
			}
		}

		/**
		 * Retrieve stored activity log entries for the current context.
		 *
		 * @param int       $limit       Maximum number of entries to return.
		 * @param bool|null $use_network Optional explicit network flag.
		 * @return array
		 */
		public static function get_entries( $limit = 100, $use_network = null ) {
			if ( null === $use_network ) {
				$use_network = WPPFilter_AdminSettings::is_network_mode();
			}

			$entries = self::get_raw_entries( (bool) $use_network );
			$limit   = absint( $limit );

			if ( $limit > 0 && count( $entries ) > $limit ) {
				return array_slice( $entries, 0, $limit );
			}

			return $entries;
		}

		/**
		 * Clear all stored activity log entries for the current context.
		 *
		 * @param bool|null $use_network Optional explicit network flag.
		 */
		public static function clear( $use_network = null ) {
			if ( null === $use_network ) {
				$use_network = WPPFilter_AdminSettings::is_network_mode();
			}

			if ( $use_network ) {
				delete_site_option( self::OPTION_NAME );
			} else {
				delete_option( self::OPTION_NAME );
			}
		}

		/**
		 * Read raw entries array from storage.
		 *
		 * @param bool $use_network Whether to read from site_option.
		 * @return array
		 */
		private static function get_raw_entries( $use_network ) {
			$entries = $use_network
				? get_site_option( self::OPTION_NAME, array() )
				: get_option( self::OPTION_NAME, array() );

			return is_array( $entries ) ? $entries : array();
		}

		/**
		 * Resolve a human-readable plugin name from installed plugin metadata.
		 *
		 * @param string $plugin_file Plugin basename.
		 * @return string
		 */
		private static function resolve_plugin_name( $plugin_file ) {
			if ( isset( self::$pending_deleted_names[ $plugin_file ] ) ) {
				return self::$pending_deleted_names[ $plugin_file ];
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$plugins = get_plugins();
			if ( isset( $plugins[ $plugin_file ]['Name'] ) && '' !== $plugins[ $plugin_file ]['Name'] ) {
				return $plugins[ $plugin_file ]['Name'];
			}

			return $plugin_file;
		}

		/**
		 * Hook: activated_plugin.
		 *
		 * @param string $plugin       Plugin basename.
		 * @param bool   $network_wide Whether network-activated.
		 */
		public function on_activated_plugin( $plugin, $network_wide ) {
			self::record( 'activated', $plugin, '', (bool) $network_wide );
		}

		/**
		 * Hook: deactivated_plugin.
		 *
		 * @param string $plugin       Plugin basename.
		 * @param bool   $network_wide Whether network-deactivated.
		 */
		public function on_deactivated_plugin( $plugin, $network_wide ) {
			self::record( 'deactivated', $plugin, '', (bool) $network_wide );
		}

		/**
		 * Hook: upgrader_process_complete for plugin installs and updates.
		 *
		 * @param WP_Upgrader $upgrader   Upgrader instance.
		 * @param array       $hook_extra Extra context about the upgrade.
		 */
		public function on_upgrader_process_complete( $upgrader, $hook_extra ) {
			if ( ! is_array( $hook_extra ) || ! isset( $hook_extra['type'] ) || 'plugin' !== $hook_extra['type'] ) {
				return;
			}

			$action = isset( $hook_extra['action'] ) ? sanitize_key( $hook_extra['action'] ) : '';

			if ( 'install' === $action && is_object( $upgrader ) && method_exists( $upgrader, 'plugin_info' ) ) {
				$plugin_file = $upgrader->plugin_info();
				if ( is_string( $plugin_file ) && '' !== $plugin_file ) {
					self::record( 'installed', $plugin_file );
				}
				return;
			}

			if ( 'update' === $action ) {
				$updated_plugins = array();
				if ( ! empty( $hook_extra['plugins'] ) && is_array( $hook_extra['plugins'] ) ) {
					$updated_plugins = $hook_extra['plugins'];
				} elseif ( ! empty( $hook_extra['plugin'] ) && is_string( $hook_extra['plugin'] ) ) {
					$updated_plugins = array( $hook_extra['plugin'] );
				}

				foreach ( $updated_plugins as $plugin_file ) {
					self::record( 'updated', $plugin_file );
				}
			}
		}

		/**
		 * Hook: delete_plugin (capture plugin name before files are removed).
		 *
		 * @param string $plugin_file Plugin basename.
		 */
		public function on_before_delete_plugin( $plugin_file ) {
			if ( ! is_scalar( $plugin_file ) ) {
				return;
			}
			$plugin_file = sanitize_text_field( (string) $plugin_file );
			if ( '' !== $plugin_file ) {
				self::$pending_deleted_names[ $plugin_file ] = self::resolve_plugin_name( $plugin_file );
			}
		}

		/**
		 * Hook: deleted_plugin.
		 *
		 * @param string $plugin_file Plugin basename.
		 * @param bool   $deleted     Whether deletion succeeded.
		 */
		public function on_deleted_plugin( $plugin_file, $deleted ) {
			if ( ! $deleted ) {
				return;
			}

			$name = isset( self::$pending_deleted_names[ $plugin_file ] )
				? self::$pending_deleted_names[ $plugin_file ]
				: $plugin_file;

			self::record( 'deleted', $plugin_file, $name );
			unset( self::$pending_deleted_names[ $plugin_file ] );
		}

		/**
		 * Handle POST request to clear the plugin activity log.
		 */
		public function handle_clear_log_request() {
			if ( ! WPPFilter_AdminSettings::can_manage_security_settings() ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to clear the activity log.', 'wp-plugin-filter' ), 403 );
			}

			check_admin_referer( 'wpf_clear_activity_log', 'wpf_log_nonce' );

			self::clear();

			$redirect = add_query_arg( 'wpf_log_cleared', '1', WPPFilter_AdminSettings::get_settings_page_url() );
			wp_safe_redirect( $redirect );
			exit;
		}

		/**
		 * Handle AJAX request to clear the plugin activity log without page reload.
		 */
		public function ajax_clear_log() {
			check_ajax_referer( 'wpf_clear_activity_log', 'wpf_log_nonce' );

			$is_network = ! empty( $_POST['wpf_is_network'] ) && is_multisite();
			$allowed    = $is_network
				? current_user_can( 'manage_network_options' )
				: WPPFilter_AdminSettings::can_manage_security_settings();

			if ( ! $allowed ) {
				wp_send_json_error(
					array( 'message' => __( 'You do not have sufficient permissions to clear the activity log.', 'wp-plugin-filter' ) ),
					403
				);
			}

			self::clear( $is_network );

			wp_send_json_success(
				array(
					'message' => __( 'Plugin activity log cleared.', 'wp-plugin-filter' ),
					'empty'   => __( 'No plugin activity recorded yet. Future installs, activations, deactivations, deletions, and visibility changes will appear here.', 'wp-plugin-filter' ),
				)
			);
		}
	}
}
