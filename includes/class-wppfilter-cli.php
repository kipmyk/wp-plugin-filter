<?php
/**
 * Class WPPFilter_CLI
 *
 * WP-CLI commands for managing WP Plugin Filter.
 *
 * @package WPPluginFilter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

if ( ! class_exists( 'WPPFilter_CLI' ) ) {
	/**
	 * Manage hidden plugins via WP-CLI.
	 */
	class WPPFilter_CLI {

		/**
		 * Resolve a plugin basename or folder slug against installed plugins.
		 *
		 * @param string $input Plugin basename (e.g. akismet/akismet.php) or slug (e.g. akismet).
		 * @return string|false Matching plugin basename or false if not found.
		 */
		private function resolve_plugin_basename( $input ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$input     = sanitize_text_field( (string) $input );
			$installed = array_keys( get_plugins() );

			if ( in_array( $input, $installed, true ) ) {
				return $input;
			}

			foreach ( $installed as $basename ) {
				$folder = dirname( $basename );
				$file   = basename( $basename, '.php' );
				if ( $folder === $input || ( '.' === $folder && $file === $input ) ) {
					return $basename;
				}
			}

			return false;
		}

		/**
		 * Read the stored hidden plugins list for site or network scope.
		 *
		 * @param bool $network Whether to use network site_option.
		 * @return array
		 */
		private function get_stored_hidden( $network ) {
			$stored = $network
				? get_site_option( 'wpf_plugins_to_hide', array() )
				: get_option( 'wpf_plugins_to_hide', array() );

			return is_array( $stored ) ? $stored : array();
		}

		/**
		 * Persist the hidden plugins list for site or network scope.
		 *
		 * @param array $plugins List of plugin basenames.
		 * @param bool  $network Whether to use network site_option.
		 */
		private function save_stored_hidden( $plugins, $network ) {
			$plugins = array_values( array_unique( $plugins ) );
			if ( $network ) {
				update_site_option( 'wpf_plugins_to_hide', $plugins );
			} else {
				update_option( 'wpf_plugins_to_hide', $plugins );
			}
		}

		/**
		 * List all currently hidden plugins.
		 *
		 * ## OPTIONS
		 *
		 * [--network]
		 * : List network-level hidden plugins on Multisite.
		 *
		 * [--format=<format>]
		 * : Render output in a particular format.
		 * ---
		 * default: table
		 * options:
		 *   - table
		 *   - json
		 *   - csv
		 *   - yaml
		 * ---
		 *
		 * ## EXAMPLES
		 *
		 *     wp plugin-filter list
		 *     wp plugin-filter list --format=json
		 *
		 * @subcommand list
		 *
		 * @param array $args       Positional arguments.
		 * @param array $assoc_args Associative arguments.
		 */
		public function list_hidden( $args, $assoc_args ) {
			unset( $args );

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$network   = ! empty( $assoc_args['network'] );
			$format    = isset( $assoc_args['format'] ) ? sanitize_key( $assoc_args['format'] ) : 'table';
			$installed = get_plugins();
			$stored    = $this->get_stored_hidden( $network );
			$valid     = array_values( array_intersect( $stored, array_keys( $installed ) ) );

			if ( empty( $valid ) ) {
				WP_CLI::log( __( 'No plugins are currently hidden.', 'wp-plugin-filter' ) );
				return;
			}

			$rows = array();
			foreach ( $valid as $basename ) {
				$rows[] = array(
					'plugin'  => $basename,
					'name'    => isset( $installed[ $basename ]['Name'] ) ? $installed[ $basename ]['Name'] : $basename,
					'version' => isset( $installed[ $basename ]['Version'] ) ? $installed[ $basename ]['Version'] : '',
				);
			}

			WP_CLI\Utils\format_items( $format, $rows, array( 'plugin', 'name', 'version' ) );
		}

		/**
		 * Hide a plugin by slug or basename.
		 *
		 * ## OPTIONS
		 *
		 * <slug>
		 * : Plugin slug (e.g. akismet) or basename (e.g. akismet/akismet.php).
		 *
		 * [--network]
		 * : Update network-level hidden plugins on Multisite.
		 *
		 * ## EXAMPLES
		 *
		 *     wp plugin-filter hide akismet
		 *     wp plugin-filter hide akismet/akismet.php --network
		 *
		 * @param array $args       Positional arguments.
		 * @param array $assoc_args Associative arguments.
		 */
		public function hide( $args, $assoc_args ) {
			$network  = ! empty( $assoc_args['network'] );
			$basename = $this->resolve_plugin_basename( $args[0] );

			if ( false === $basename ) {
				/* translators: %s: plugin slug or basename. */
				WP_CLI::error( sprintf( __( 'Plugin not found: %s', 'wp-plugin-filter' ), $args[0] ) );
			}

			$hidden = $this->get_stored_hidden( $network );
			if ( in_array( $basename, $hidden, true ) ) {
				/* translators: %s: plugin basename. */
				WP_CLI::log( sprintf( __( 'Plugin is already hidden: %s', 'wp-plugin-filter' ), $basename ) );
				return;
			}

			$hidden[] = $basename;
			$this->save_stored_hidden( $hidden, $network );
			WPPFilter_ActivityLog::record( 'hidden', $basename, '', $network );

			/* translators: %s: plugin basename. */
			WP_CLI::success( sprintf( __( 'Hidden plugin: %s', 'wp-plugin-filter' ), $basename ) );
		}

		/**
		 * Unhide a plugin by slug or basename.
		 *
		 * ## OPTIONS
		 *
		 * <slug>
		 * : Plugin slug (e.g. akismet) or basename (e.g. akismet/akismet.php).
		 *
		 * [--network]
		 * : Update network-level hidden plugins on Multisite.
		 *
		 * ## EXAMPLES
		 *
		 *     wp plugin-filter unhide akismet
		 *
		 * @param array $args       Positional arguments.
		 * @param array $assoc_args Associative arguments.
		 */
		public function unhide( $args, $assoc_args ) {
			$network  = ! empty( $assoc_args['network'] );
			$input    = sanitize_text_field( (string) $args[0] );
			$basename = $this->resolve_plugin_basename( $input );
			$target   = ( false !== $basename ) ? $basename : $input;

			$hidden = $this->get_stored_hidden( $network );
			if ( ! in_array( $target, $hidden, true ) ) {
				/* translators: %s: plugin basename or slug. */
				WP_CLI::warning( sprintf( __( 'Plugin is not currently hidden: %s', 'wp-plugin-filter' ), $target ) );
				return;
			}

			$hidden = array_values( array_diff( $hidden, array( $target ) ) );
			$this->save_stored_hidden( $hidden, $network );
			WPPFilter_ActivityLog::record( 'unhidden', $target, '', $network );

			/* translators: %s: plugin basename. */
			WP_CLI::success( sprintf( __( 'Unhidden plugin: %s', 'wp-plugin-filter' ), $target ) );
		}

		/**
		 * Reset all hidden plugins (makes every plugin visible again).
		 *
		 * ## OPTIONS
		 *
		 * [--network]
		 * : Reset network-level hidden plugins on Multisite.
		 *
		 * [--yes]
		 * : Answer yes to the confirmation prompt.
		 *
		 * ## EXAMPLES
		 *
		 *     wp plugin-filter reset --yes
		 *
		 * @param array $args       Positional arguments.
		 * @param array $assoc_args Associative arguments.
		 */
		public function reset( $args, $assoc_args ) {
			unset( $args );

			$network = ! empty( $assoc_args['network'] );
			WP_CLI::confirm( __( 'Are you sure you want to unhide all plugins?', 'wp-plugin-filter' ), $assoc_args );

			$this->save_stored_hidden( array(), $network );
			WP_CLI::success( __( 'All hidden plugins have been reset.', 'wp-plugin-filter' ) );
		}

		/**
		 * Show the plugin activity and revision log.
		 *
		 * ## OPTIONS
		 *
		 * [--limit=<number>]
		 * : Maximum number of entries to display.
		 * ---
		 * default: 25
		 * ---
		 *
		 * [--network]
		 * : Show network-level activity log on Multisite.
		 *
		 * [--format=<format>]
		 * : Render output in a particular format.
		 * ---
		 * default: table
		 * options:
		 *   - table
		 *   - json
		 *   - csv
		 *   - yaml
		 * ---
		 *
		 * ## EXAMPLES
		 *
		 *     wp plugin-filter log
		 *     wp plugin-filter log --limit=50 --format=json
		 *
		 * @param array $args       Positional arguments.
		 * @param array $assoc_args Associative arguments.
		 */
		public function log( $args, $assoc_args ) {
			unset( $args );

			$network = ! empty( $assoc_args['network'] );
			$limit   = isset( $assoc_args['limit'] ) ? absint( $assoc_args['limit'] ) : 25;
			$format  = isset( $assoc_args['format'] ) ? sanitize_key( $assoc_args['format'] ) : 'table';
			$entries = WPPFilter_ActivityLog::get_entries( $limit, $network );

			if ( empty( $entries ) ) {
				WP_CLI::log( __( 'No plugin activity events recorded yet.', 'wp-plugin-filter' ) );
				return;
			}

			$rows = array();
			foreach ( $entries as $entry ) {
				$rows[] = array(
					'date'   => gmdate( 'Y-m-d H:i:s', (int) $entry['timestamp'] ) . ' UTC',
					'user'   => isset( $entry['user_login'] ) ? $entry['user_login'] : '',
					'action' => isset( $entry['action'] ) ? $entry['action'] : '',
					'plugin' => isset( $entry['plugin_name'] ) ? $entry['plugin_name'] : $entry['plugin'],
					'slug'   => isset( $entry['plugin'] ) ? $entry['plugin'] : '',
				);
			}

			WP_CLI\Utils\format_items( $format, $rows, array( 'date', 'user', 'action', 'plugin', 'slug' ) );
		}
	}

	WP_CLI::add_command( 'plugin-filter', 'WPPFilter_CLI' );
}
