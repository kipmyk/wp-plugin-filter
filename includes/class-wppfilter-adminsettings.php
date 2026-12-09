<?php
/**
 * Class WPPFilter_AdminSettings
 *
 * Handles admin settings, role/user visibility rules, stealth mode,
 * multisite network settings, and option sanitization.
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
		 * Reserved WordPress plugin status slugs that custom groups cannot reuse.
		 *
		 * @var array
		 */
		const RESERVED_GROUP_SLUGS = array(
			'all',
			'active',
			'inactive',
			'recently_activated',
			'upgrade',
			'mustuse',
			'dropins',
			'auto-update-enabled',
			'auto-update-disabled',
			'hidden',
			'search',
			'paused',
		);

		/**
		 * Initialize the plugin settings and hooks.
		 */
		public function __construct() {
			add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
			add_action( 'network_admin_menu', array( $this, 'add_network_settings_page' ) );
			add_action( 'admin_init', array( $this, 'register_settings' ) );
			add_action( 'network_admin_edit_wpf_save_network_settings', array( $this, 'handle_network_settings_save' ) );
			add_action( 'wp_ajax_wpf_save_settings', array( $this, 'ajax_save_settings' ) );
			add_action( 'wp_ajax_wpf_export_settings', array( $this, 'ajax_export_settings' ) );
			add_action( 'wp_ajax_wpf_import_settings', array( $this, 'ajax_import_settings' ) );
			add_filter( 'option_page_capability_wpf_custom_plugin_filter_group', array( $this, 'filter_option_page_capability' ) );

			new WPPFilter_ActivityLog();
			new WPPFilter_PluginActions();

			add_filter(
				'plugin_action_links_' . WPPFILTER_PLUGIN_BASENAME,
				array( $this, 'plugin_action_links' )
			);

			if ( is_multisite() ) {
				add_filter(
					'network_admin_plugin_action_links_' . WPPFILTER_PLUGIN_BASENAME,
					array( $this, 'plugin_action_links' )
				);
			}
		}

		/**
		 * Check whether the emergency bypass constant is active.
		 *
		 * @return bool True if WPPF_DISABLE_HIDE is defined and truthy.
		 */
		public static function is_bypass_active() {
			return defined( 'WPPF_DISABLE_HIDE' ) && WPPF_DISABLE_HIDE;
		}

		/**
		 * Check whether we are currently operating in Multisite Network Admin context.
		 *
		 * @return bool
		 */
		public static function is_network_mode() {
			return is_multisite() && is_network_admin();
		}

		/**
		 * Read a plugin option from network or site storage depending on context.
		 *
		 * @param string $name          Option name.
		 * @param mixed  $default_value Default value.
		 * @return mixed
		 */
		public static function get_option( $name, $default_value = false ) {
			if ( self::is_network_mode() ) {
				return get_site_option( $name, $default_value );
			}
			return get_option( $name, $default_value );
		}

		/**
		 * Update a plugin option in network or site storage depending on context.
		 *
		 * @param string $name  Option name.
		 * @param mixed  $value Option value.
		 * @return bool
		 */
		public static function update_option( $name, $value ) {
			if ( self::is_network_mode() ) {
				return update_site_option( $name, $value );
			}
			return update_option( $name, $value );
		}

		/**
		 * Get the settings page URL for the current admin context and menu placement.
		 *
		 * @return string
		 */
		public static function get_settings_page_url() {
			$menu_position = self::get_option( 'wpf_menu_position', 'top_level' );
			$path          = ( 'plugins_submenu' === $menu_position )
				? 'plugins.php?page=wp-plugin-filter'
				: 'admin.php?page=wp-plugin-filter';

			return self::is_network_mode() ? network_admin_url( $path ) : admin_url( $path );
		}

		/**
		 * Get the plugins.php URL for the current admin context.
		 *
		 * @return string
		 */
		public static function get_plugins_page_url() {
			return self::is_network_mode() ? network_admin_url( 'plugins.php' ) : admin_url( 'plugins.php' );
		}

		/**
		 * Return a clean inline SVG data URI for the admin menu icon (viewBox="2 2 20 20").
		 *
		 * @return string
		 */
		public static function get_menu_icon_data_uri() {
			$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="2 2 20 20" aria-hidden="true"><path fill="#a7aaad" d="M3 4.5A1.5 1.5 0 0 1 4.5 3h15a1.5 1.5 0 0 1 1.15 2.46L14.5 12.84V19a1 1 0 0 1-1.45.89l-3-1.5A1 1 0 0 1 9.5 17.5v-4.66L3.35 5.46A1.5 1.5 0 0 1 3 4.5z"/></svg>';
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			return 'data:image/svg+xml;base64,' . base64_encode( $svg );
		}

		/**
		 * Get sanitized whitelisted user IDs.
		 *
		 * @return int[]
		 */
		public static function get_whitelisted_users() {
			$users = self::get_option( 'wpf_whitelisted_users', array() );
			if ( ! is_array( $users ) ) {
				return array();
			}
			return array_values( array_unique( array_filter( array_map( 'absint', $users ) ) ) );
		}

		/**
		 * Check whether a user is explicitly whitelisted (or Super Admin on Multisite).
		 *
		 * @param int $user_id Optional user ID. Defaults to current user.
		 * @return bool
		 */
		public static function is_user_whitelisted( $user_id = 0 ) {
			$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
			if ( ! $user_id ) {
				return false;
			}

			if ( is_multisite() && is_super_admin( $user_id ) ) {
				return true;
			}

			$whitelisted = self::get_whitelisted_users();
			return ! empty( $whitelisted ) && in_array( $user_id, $whitelisted, true );
		}

		/**
		 * Check whether the user can edit security-sensitive settings
		 * (Access & Role Control, Whitelisted Users, Stealth Mode, Plugin Locking).
		 *
		 * @param int $user_id Optional user ID. Defaults to current user.
		 * @return bool
		 */
		public static function can_manage_security_settings( $user_id = 0 ) {
			$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
			if ( ! $user_id ) {
				return false;
			}

			if ( self::is_network_mode() ) {
				return user_can( $user_id, 'manage_network_options' );
			}

			if ( self::is_bypass_active() ) {
				return user_can( $user_id, 'manage_options' );
			}

			if ( ! user_can( $user_id, 'manage_options' ) ) {
				return false;
			}

			$whitelisted = self::get_whitelisted_users();
			if ( ! empty( $whitelisted ) ) {
				return self::is_user_whitelisted( $user_id );
			}

			return true;
		}

		/**
		 * Check if the user has access to manage plugin filters.
		 *
		 * @param int $user_id Optional user ID. Defaults to current user.
		 * @return bool
		 */
		public static function current_user_has_access( $user_id = 0 ) {
			$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
			if ( ! $user_id ) {
				return false;
			}

			if ( self::is_network_mode() ) {
				$has_access = user_can( $user_id, 'manage_network_plugins' );
				return (bool) apply_filters( 'wppfilter_user_has_access', $has_access, $user_id );
			}

			if ( self::is_bypass_active() ) {
				$has_access = user_can( $user_id, 'manage_options' ) || user_can( $user_id, 'activate_plugins' );
				return (bool) apply_filters( 'wppfilter_user_has_access', $has_access, $user_id );
			}

			if ( self::is_user_whitelisted( $user_id ) ) {
				return (bool) apply_filters( 'wppfilter_user_has_access', true, $user_id );
			}

			$whitelisted   = self::get_whitelisted_users();
			$allowed_roles = self::get_option( 'wpf_allowed_roles', array() );
			if ( ! is_array( $allowed_roles ) ) {
				$allowed_roles = array();
			}

			// If Stealth Mode is active and explicit whitelisted users exist, non-whitelisted admins lose access unless their role is explicitly allowed.
			$has_access = false;
			if ( self::is_stealth_mode_enabled() && ! empty( $whitelisted ) ) {
				$user = get_userdata( $user_id );
				if ( $user && is_array( $user->roles ) ) {
					foreach ( $user->roles as $role ) {
						if ( in_array( $role, $allowed_roles, true ) ) {
							$has_access = true;
							break;
						}
					}
				}
			} elseif ( user_can( $user_id, 'manage_options' ) ) {
				$has_access = true;
			} elseif ( empty( $allowed_roles ) ) {
				$has_access = user_can( $user_id, 'activate_plugins' );
			} else {
				$user = get_userdata( $user_id );
				if ( $user && is_array( $user->roles ) ) {
					foreach ( $user->roles as $role ) {
						if ( in_array( $role, $allowed_roles, true ) ) {
							$has_access = true;
							break;
						}
					}
				}
			}

			/**
			 * Filter whether a user has access to WP Plugin Filter settings and actions.
			 *
			 * @param bool $has_access Whether the user has access.
			 * @param int  $user_id    The user ID being checked.
			 */
			return (bool) apply_filters( 'wppfilter_user_has_access', $has_access, $user_id );
		}

		/**
		 * Whether Stealth Mode is enabled (and not bypassed).
		 *
		 * @return bool
		 */
		public static function is_stealth_mode_enabled() {
			return ! self::is_bypass_active() && (bool) self::get_option( 'wpf_stealth_mode', false );
		}

		/**
		 * Whether Lock Protected Plugins is enabled (and not bypassed).
		 *
		 * @return bool
		 */
		public static function is_lock_protected_enabled() {
			return ! self::is_bypass_active() && (bool) self::get_option( 'wpf_lock_protected_plugins', false );
		}

		/**
		 * Whether Hide Update Badges for restricted users is enabled (and not bypassed).
		 *
		 * @return bool
		 */
		public static function is_hide_update_badges_enabled() {
			return ! self::is_bypass_active() && (bool) self::get_option( 'wpf_hide_update_badges', false );
		}

		/**
		 * Whether Hide Plugins Menu & Redirect plugins.php is enabled for restricted users.
		 *
		 * @return bool
		 */
		public static function is_hide_plugins_menu_enabled() {
			return ! self::is_bypass_active() && (bool) self::get_option( 'wpf_hide_plugins_menu', false );
		}

		/**
		 * Determine whether plugins should be hidden on plugins.php for the given user.
		 *
		 * @param int $user_id Optional user ID. Defaults to current user.
		 * @return bool
		 */
		public static function should_hide_plugins_for_user( $user_id = 0 ) {
			if ( self::is_bypass_active() ) {
				return false;
			}

			$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
			$mode    = self::get_option( 'wpf_visibility_mode', 'all' );

			if ( 'all' === $mode ) {
				return true;
			}

			if ( self::is_user_whitelisted( $user_id ) ) {
				return false;
			}

			if ( 'non_whitelisted' === $mode ) {
				return true;
			}

			if ( 'specific_roles' === $mode ) {
				$hidden_for_roles = self::get_option( 'wpf_hidden_for_roles', array() );
				if ( ! is_array( $hidden_for_roles ) || empty( $hidden_for_roles ) ) {
					return false;
				}
				$user = get_userdata( $user_id );
				if ( $user && is_array( $user->roles ) ) {
					foreach ( $user->roles as $role ) {
						if ( in_array( $role, $hidden_for_roles, true ) ) {
							return true;
						}
					}
				}
				return false;
			}

			return true;
		}

		/**
		 * Determine whether a user is restricted under agency hardening rules
		 * (Stealth Mode, Lock Protected Plugins, Hide Update Badges).
		 *
		 * @param int $user_id Optional user ID. Defaults to current user.
		 * @return bool
		 */
		public static function is_user_restricted( $user_id = 0 ) {
			if ( self::is_bypass_active() ) {
				return false;
			}

			$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
			if ( ! $user_id ) {
				return false;
			}

			if ( self::is_user_whitelisted( $user_id ) ) {
				return (bool) apply_filters( 'wppfilter_user_is_restricted', false, $user_id );
			}

			$whitelisted = self::get_whitelisted_users();
			$mode        = self::get_option( 'wpf_visibility_mode', 'all' );

			if ( 'specific_roles' === $mode ) {
				$restricted = self::should_hide_plugins_for_user( $user_id );
			} elseif ( ! empty( $whitelisted ) ) {
				// Whitelist is populated and this user is not on it.
				$restricted = true;
			} else {
				// No explicit whitelist: restrict non-administrators.
				$restricted = ! user_can( $user_id, 'manage_options' );
			}

			/**
			 * Filter whether a user is considered restricted for stealth, locking, and update-badge hiding.
			 *
			 * @param bool $restricted Whether the user is restricted.
			 * @param int  $user_id    The user ID.
			 */
			return (bool) apply_filters( 'wppfilter_user_is_restricted', $restricted, $user_id );
		}

		/**
		 * Get the active filter mode ('blacklist' or 'whitelist').
		 *
		 * @return string
		 */
		public static function get_filter_mode() {
			$mode = (string) self::get_option( 'wpf_filter_mode', 'blacklist' );
			return in_array( $mode, array( 'blacklist', 'whitelist' ), true ) ? $mode : 'blacklist';
		}

		/**
		 * Get stored private plugin notes (non-autoloaded option).
		 *
		 * @return array<string, string>
		 */
		public static function get_plugin_notes() {
			$notes = self::get_option( 'wpf_plugin_notes', array() );
			return is_array( $notes ) ? $notes : array();
		}

		/**
		 * Get the list of valid, currently installed hidden plugins for a user.
		 *
		 * @param int $user_id Optional user ID. Defaults to current user.
		 * @return array
		 */
		public static function get_hidden_plugins( $user_id = 0 ) {
			$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
			$stored  = self::get_option( 'wpf_plugins_to_hide', array() );

			if ( ! is_array( $stored ) ) {
				$stored = array();
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$installed = array_keys( get_plugins() );
			$selected  = array_values( array_intersect( $stored, $installed ) );

			if ( 'whitelist' === self::get_filter_mode() ) {
				// Whitelist mode: only selected plugins stay visible; all others are hidden.
				$valid = array_values( array_diff( $installed, $selected ) );
			} else {
				// Blacklist mode (default): selected plugins are hidden.
				$valid = $selected;
			}

			// In Stealth Mode, also hide WP Plugin Filter itself from restricted users.
			if ( self::is_stealth_mode_enabled() && self::is_user_restricted( $user_id ) ) {
				if ( ! in_array( WPPFILTER_PLUGIN_BASENAME, $valid, true ) ) {
					$valid[] = WPPFILTER_PLUGIN_BASENAME;
				}
			}

			/**
			 * Filter the list of hidden plugins for a given user.
			 *
			 * @param array $valid   List of plugin basenames to hide.
			 * @param int   $user_id The user ID being evaluated.
			 */
			$filtered = apply_filters( 'wppfilter_hidden_plugins', $valid, $user_id );

			return is_array( $filtered ) ? array_values( array_unique( $filtered ) ) : array();
		}

		/**
		 * Get the list of plugins protected from deactivation/deletion/editing for a user.
		 *
		 * @param int $user_id Optional user ID. Defaults to current user.
		 * @return array
		 */
		public static function get_protected_plugins( $user_id = 0 ) {
			$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

			if ( ! self::is_lock_protected_enabled() || ! self::is_user_restricted( $user_id ) ) {
				return array();
			}

			$protected = self::get_hidden_plugins( $user_id );

			/**
			 * Filter the list of protected (locked) plugins for a restricted user.
			 *
			 * @param array $protected List of plugin basenames.
			 * @param int   $user_id   The user ID being evaluated.
			 */
			$filtered = apply_filters( 'wppfilter_protected_plugins', $protected, $user_id );

			return is_array( $filtered ) ? array_values( array_unique( $filtered ) ) : array();
		}

		/**
		 * Get sanitized custom plugin groups.
		 *
		 * @return array
		 */
		public static function get_plugin_groups() {
			$groups = self::get_option( 'wpf_plugin_groups', array() );
			return is_array( $groups ) ? $groups : array();
		}

		/**
		 * Allow delegated roles to save plugin filter settings via options.php.
		 *
		 * @param string $capability Default required capability.
		 * @return string
		 */
		public function filter_option_page_capability( $capability ) {
			if ( self::current_user_has_access() ) {
				return 'read';
			}
			return $capability;
		}

		/**
		 * Add the settings page to the site admin menu.
		 */
		public function add_settings_page() {
			if ( ! self::current_user_has_access() ) {
				return;
			}

			if ( self::is_stealth_mode_enabled() && self::is_user_restricted() ) {
				return;
			}

			$menu_position = self::get_option( 'wpf_menu_position', 'top_level' );

			if ( 'plugins_submenu' === $menu_position ) {
				add_submenu_page(
					'plugins.php',
					esc_html__( 'WP Plugin Filter Settings', 'wp-plugin-filter' ),
					esc_html__( 'Plugin Filter', 'wp-plugin-filter' ),
					'read',
					'wp-plugin-filter',
					array( 'WPPFilter_SettingsPage', 'render_settings_page' )
				);
			} else {
				add_menu_page(
					esc_html__( 'WP Plugin Filter Settings', 'wp-plugin-filter' ),
					esc_html__( 'Plugin Filter', 'wp-plugin-filter' ),
					'read',
					'wp-plugin-filter',
					array( 'WPPFilter_SettingsPage', 'render_settings_page' ),
					self::get_menu_icon_data_uri(),
					66
				);
			}
		}

		/**
		 * Add the settings page to the Multisite Network Admin menu.
		 */
		public function add_network_settings_page() {
			if ( ! current_user_can( 'manage_network_options' ) ) {
				return;
			}

			$menu_position = self::get_option( 'wpf_menu_position', 'top_level' );

			if ( 'plugins_submenu' === $menu_position ) {
				add_submenu_page(
					'plugins.php',
					esc_html__( 'WP Plugin Filter Settings', 'wp-plugin-filter' ),
					esc_html__( 'Plugin Filter', 'wp-plugin-filter' ),
					'manage_network_options',
					'wp-plugin-filter',
					array( 'WPPFilter_SettingsPage', 'render_settings_page' )
				);
			} else {
				add_menu_page(
					esc_html__( 'WP Plugin Filter Settings', 'wp-plugin-filter' ),
					esc_html__( 'Plugin Filter', 'wp-plugin-filter' ),
					'manage_network_options',
					'wp-plugin-filter',
					array( 'WPPFilter_SettingsPage', 'render_settings_page' ),
					self::get_menu_icon_data_uri(),
					66
				);
			}
		}

		/**
		 * Register plugin settings for single-site options.php.
		 */
		public function register_settings() {
			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_plugins_to_hide',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( __CLASS__, 'sanitize_plugins' ),
					'default'           => array(),
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_filter_mode',
				array(
					'type'              => 'string',
					'sanitize_callback' => array( __CLASS__, 'sanitize_filter_mode' ),
					'default'           => 'blacklist',
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_plugin_notes',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( __CLASS__, 'sanitize_plugin_notes' ),
					'default'           => array(),
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_hide_unused_plugin_status',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( __CLASS__, 'sanitize_status' ),
					'default'           => array(),
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_hidden_tab_position',
				array(
					'type'              => 'string',
					'sanitize_callback' => array( __CLASS__, 'sanitize_tab_position' ),
					'default'           => 'after_active',
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_plugin_groups',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( __CLASS__, 'sanitize_plugin_groups' ),
					'default'           => array(),
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_allowed_roles',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( __CLASS__, 'sanitize_roles' ),
					'default'           => array(),
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_whitelisted_users',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( __CLASS__, 'sanitize_whitelisted_users' ),
					'default'           => array(),
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_visibility_mode',
				array(
					'type'              => 'string',
					'sanitize_callback' => array( __CLASS__, 'sanitize_visibility_mode' ),
					'default'           => 'all',
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_hidden_for_roles',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( __CLASS__, 'sanitize_hidden_for_roles' ),
					'default'           => array(),
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_stealth_mode',
				array(
					'type'              => 'boolean',
					'sanitize_callback' => array( __CLASS__, 'sanitize_stealth_mode' ),
					'default'           => false,
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_lock_protected_plugins',
				array(
					'type'              => 'boolean',
					'sanitize_callback' => array( __CLASS__, 'sanitize_lock_protected' ),
					'default'           => false,
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_hide_update_badges',
				array(
					'type'              => 'boolean',
					'sanitize_callback' => array( __CLASS__, 'sanitize_hide_update_badges' ),
					'default'           => false,
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_hide_plugins_menu',
				array(
					'type'              => 'boolean',
					'sanitize_callback' => array( __CLASS__, 'sanitize_hide_plugins_menu' ),
					'default'           => false,
				)
			);

			register_setting(
				'wpf_custom_plugin_filter_group',
				'wpf_menu_position',
				array(
					'type'              => 'string',
					'sanitize_callback' => array( __CLASS__, 'sanitize_menu_position' ),
					'default'           => 'top_level',
				)
			);
		}

		/**
		 * Handle saving settings in Multisite Network Admin.
		 */
		public function handle_network_settings_save() {
			if ( ! current_user_can( 'manage_network_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to manage network settings.', 'wp-plugin-filter' ) );
			}

			check_admin_referer( 'wpf_network_settings_save', 'wpf_network_nonce' );

			$raw_plugins = isset( $_POST['wpf_plugins_to_hide'] ) && is_array( $_POST['wpf_plugins_to_hide'] )
				? array_map( 'sanitize_text_field', wp_unslash( $_POST['wpf_plugins_to_hide'] ) )
				: array();
			update_site_option( 'wpf_plugins_to_hide', self::sanitize_plugins( $raw_plugins ) );

			$raw_filter_mode = isset( $_POST['wpf_filter_mode'] )
				? sanitize_key( wp_unslash( $_POST['wpf_filter_mode'] ) )
				: 'blacklist';
			update_site_option( 'wpf_filter_mode', self::sanitize_filter_mode( $raw_filter_mode ) );

			$raw_notes = isset( $_POST['wpf_plugin_notes'] ) && is_array( $_POST['wpf_plugin_notes'] )
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				? wp_unslash( $_POST['wpf_plugin_notes'] )
				: array();
			update_site_option( 'wpf_plugin_notes', self::sanitize_plugin_notes( $raw_notes ) );

			$raw_status = isset( $_POST['wpf_hide_unused_plugin_status'] ) && is_array( $_POST['wpf_hide_unused_plugin_status'] )
				? array_map( 'sanitize_text_field', wp_unslash( $_POST['wpf_hide_unused_plugin_status'] ) )
				: array();
			update_site_option( 'wpf_hide_unused_plugin_status', self::sanitize_status( $raw_status ) );

			$raw_tab_pos = isset( $_POST['wpf_hidden_tab_position'] )
				? sanitize_text_field( wp_unslash( $_POST['wpf_hidden_tab_position'] ) )
				: 'after_active';
			update_site_option( 'wpf_hidden_tab_position', self::sanitize_tab_position( $raw_tab_pos ) );

			$raw_groups = isset( $_POST['wpf_plugin_groups'] ) && is_array( $_POST['wpf_plugin_groups'] )
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				? wp_unslash( $_POST['wpf_plugin_groups'] )
				: array();
			update_site_option( 'wpf_plugin_groups', self::sanitize_plugin_groups( $raw_groups ) );

			$raw_menu_pos = isset( $_POST['wpf_menu_position'] )
				? sanitize_text_field( wp_unslash( $_POST['wpf_menu_position'] ) )
				: 'top_level';
			update_site_option( 'wpf_menu_position', self::sanitize_menu_position( $raw_menu_pos ) );

			$raw_stealth = ! empty( $_POST['wpf_stealth_mode'] );
			update_site_option( 'wpf_stealth_mode', $raw_stealth );

			$raw_lock = ! empty( $_POST['wpf_lock_protected_plugins'] );
			update_site_option( 'wpf_lock_protected_plugins', $raw_lock );

			$raw_hide_updates = ! empty( $_POST['wpf_hide_update_badges'] );
			update_site_option( 'wpf_hide_update_badges', $raw_hide_updates );

			$raw_hide_menu = ! empty( $_POST['wpf_hide_plugins_menu'] );
			update_site_option( 'wpf_hide_plugins_menu', $raw_hide_menu );

			$redirect_url = add_query_arg( 'wpf_updated', '1', self::get_settings_page_url() );
			wp_safe_redirect( $redirect_url );
			exit;
		}

		/**
		 * Handle AJAX saving of settings without page reload.
		 */
		public function ajax_save_settings() {
			check_ajax_referer( 'wpf_ajax_save_settings', 'wpf_ajax_nonce' );

			$is_network = ! empty( $_POST['wpf_is_network'] ) && is_multisite();

			if ( $is_network ) {
				if ( ! current_user_can( 'manage_network_options' ) ) {
					wp_send_json_error( array( 'message' => __( 'You do not have sufficient permissions to manage network settings.', 'wp-plugin-filter' ) ), 403 );
				}
			} elseif ( ! self::current_user_has_access() ) {
				wp_send_json_error( array( 'message' => __( 'You do not have sufficient permissions to save settings.', 'wp-plugin-filter' ) ), 403 );
			}

			$can_manage_security = $is_network ? current_user_can( 'manage_network_options' ) : self::can_manage_security_settings();

			$get_opt = function ( $name, $default_val = false ) use ( $is_network ) {
				return $is_network ? get_site_option( $name, $default_val ) : get_option( $name, $default_val );
			};
			$set_opt = function ( $name, $val, $autoload = null ) use ( $is_network ) {
				if ( $is_network ) {
					return update_site_option( $name, $val );
				}
				return null === $autoload ? update_option( $name, $val ) : update_option( $name, $val, $autoload );
			};

			// Filter mode (blacklist vs whitelist).
			$raw_filter_mode = isset( $_POST['wpf_filter_mode'] )
				? sanitize_key( wp_unslash( $_POST['wpf_filter_mode'] ) )
				: 'blacklist';
			$new_filter_mode = self::sanitize_filter_mode( $raw_filter_mode );
			$set_opt( 'wpf_filter_mode', $new_filter_mode, false );

			// Plugin notes (stored non-autoloaded to avoid frontend DB overhead).
			$raw_notes = isset( $_POST['wpf_plugin_notes'] ) && is_array( $_POST['wpf_plugin_notes'] )
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				? wp_unslash( $_POST['wpf_plugin_notes'] )
				: array();
			$new_notes = self::sanitize_plugin_notes( $raw_notes );
			$set_opt( 'wpf_plugin_notes', $new_notes, false );

			// Hidden plugins + activity log diff (respecting $is_network inside admin-ajax.php).
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$installed_list  = array_keys( get_plugins() );
			$prev_mode       = (string) $get_opt( 'wpf_filter_mode', 'blacklist' );
			$prev_selected   = array_values( array_intersect( (array) $get_opt( 'wpf_plugins_to_hide', array() ), $installed_list ) );
			$prev_hidden     = ( 'whitelist' === $prev_mode ) ? array_values( array_diff( $installed_list, $prev_selected ) ) : $prev_selected;

			$raw_plugins = isset( $_POST['wpf_plugins_to_hide'] ) && is_array( $_POST['wpf_plugins_to_hide'] )
				? array_map( 'sanitize_text_field', wp_unslash( $_POST['wpf_plugins_to_hide'] ) )
				: array();
			$new_select  = self::sanitize_plugins( $raw_plugins );
			$set_opt( 'wpf_plugins_to_hide', $new_select );
			$new_hidden  = ( 'whitelist' === $new_filter_mode ) ? array_values( array_diff( $installed_list, $new_select ) ) : $new_select;

			foreach ( array_diff( $new_hidden, $prev_hidden ) as $plugin_file ) {
				WPPFilter_ActivityLog::record( 'hidden', $plugin_file, '', $is_network );
			}
			foreach ( array_diff( $prev_hidden, $new_hidden ) as $plugin_file ) {
				WPPFilter_ActivityLog::record( 'unhidden', $plugin_file, '', $is_network );
			}

			// Unused status links.
			$raw_status = isset( $_POST['wpf_hide_unused_plugin_status'] ) && is_array( $_POST['wpf_hide_unused_plugin_status'] )
				? array_map( 'sanitize_text_field', wp_unslash( $_POST['wpf_hide_unused_plugin_status'] ) )
				: array();
			$set_opt( 'wpf_hide_unused_plugin_status', self::sanitize_status( $raw_status ) );

			// Hidden tab position.
			$raw_tab_pos = isset( $_POST['wpf_hidden_tab_position'] )
				? sanitize_text_field( wp_unslash( $_POST['wpf_hidden_tab_position'] ) )
				: 'after_active';
			$set_opt( 'wpf_hidden_tab_position', self::sanitize_tab_position( $raw_tab_pos ) );

			// Custom plugin groups.
			$raw_groups = isset( $_POST['wpf_plugin_groups'] ) && is_array( $_POST['wpf_plugin_groups'] )
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				? wp_unslash( $_POST['wpf_plugin_groups'] )
				: array();
			$new_groups = self::sanitize_plugin_groups( $raw_groups );
			$set_opt( 'wpf_plugin_groups', $new_groups );

			$anti_lockout_notice = '';
			$menu_changed        = false;
			$new_whitelisted     = self::get_whitelisted_users();

			if ( $can_manage_security ) {
				$prev_menu_pos = (string) $get_opt( 'wpf_menu_position', 'top_level' );
				$raw_menu_pos  = isset( $_POST['wpf_menu_position'] )
					? sanitize_text_field( wp_unslash( $_POST['wpf_menu_position'] ) )
					: $prev_menu_pos;
				$new_menu_pos  = self::sanitize_menu_position( $raw_menu_pos );
				$set_opt( 'wpf_menu_position', $new_menu_pos );
				$menu_changed = ( $prev_menu_pos !== $new_menu_pos );

				$new_stealth   = ! empty( $_POST['wpf_stealth_mode'] );
				$new_lock      = ! empty( $_POST['wpf_lock_protected_plugins'] );
				$new_updates   = ! empty( $_POST['wpf_hide_update_badges'] );
				$new_hide_menu = ! empty( $_POST['wpf_hide_plugins_menu'] );

				$set_opt( 'wpf_stealth_mode', $new_stealth );
				$set_opt( 'wpf_lock_protected_plugins', $new_lock );
				$set_opt( 'wpf_hide_update_badges', $new_updates );
				$set_opt( 'wpf_hide_plugins_menu', $new_hide_menu );

				if ( ! $is_network ) {
					$raw_vis_mode = isset( $_POST['wpf_visibility_mode'] )
						? sanitize_text_field( wp_unslash( $_POST['wpf_visibility_mode'] ) )
						: 'all';
					$set_opt( 'wpf_visibility_mode', self::sanitize_visibility_mode( $raw_vis_mode ) );

					$raw_hidden_roles = isset( $_POST['wpf_hidden_for_roles'] ) && is_array( $_POST['wpf_hidden_for_roles'] )
						? array_map( 'sanitize_text_field', wp_unslash( $_POST['wpf_hidden_for_roles'] ) )
						: array();
					$set_opt( 'wpf_hidden_for_roles', self::sanitize_hidden_for_roles( $raw_hidden_roles ) );

					$raw_allowed_roles = isset( $_POST['wpf_allowed_roles'] ) && is_array( $_POST['wpf_allowed_roles'] )
						? array_map( 'sanitize_text_field', wp_unslash( $_POST['wpf_allowed_roles'] ) )
						: array();
					$set_opt( 'wpf_allowed_roles', self::sanitize_roles( $raw_allowed_roles ) );

					$raw_whitelisted = isset( $_POST['wpf_whitelisted_users'] ) && is_array( $_POST['wpf_whitelisted_users'] )
						? array_map( 'absint', wp_unslash( $_POST['wpf_whitelisted_users'] ) )
						: array();

					$current_uid     = get_current_user_id();
					$had_self_before = in_array( $current_uid, $raw_whitelisted, true );
					$new_whitelisted = self::sanitize_whitelisted_users( $raw_whitelisted );
					$set_opt( 'wpf_whitelisted_users', $new_whitelisted );

					if ( ! $had_self_before && in_array( $current_uid, $new_whitelisted, true ) ) {
						$anti_lockout_notice = __( 'Your account was automatically whitelisted to prevent lockout.', 'wp-plugin-filter' );
					}
				}
			}

			$stealth_now   = (bool) $get_opt( 'wpf_stealth_mode', false );
			$lock_now      = (bool) $get_opt( 'wpf_lock_protected_plugins', false );
			$updates_now   = (bool) $get_opt( 'wpf_hide_update_badges', false );
			$hide_menu_now = (bool) $get_opt( 'wpf_hide_plugins_menu', false );
			$hardening_arr = array();
			if ( $stealth_now ) {
				$hardening_arr[] = __( 'Stealth', 'wp-plugin-filter' );
			}
			if ( $lock_now ) {
				$hardening_arr[] = __( 'Locked', 'wp-plugin-filter' );
			}
			if ( $hide_menu_now ) {
				$hardening_arr[] = __( 'Menu Hidden', 'wp-plugin-filter' );
			}
			if ( $updates_now ) {
				$hardening_arr[] = __( 'Quiet Updates', 'wp-plugin-filter' );
			}

			$response = array(
				'message'           => __( 'Settings saved', 'wp-plugin-filter' ),
				'notice'            => $anti_lockout_notice,
				'filter_mode'       => $new_filter_mode,
				'hidden_count'      => count( $new_hidden ),
				'notes_count'       => count( $new_notes ),
				'groups_count'      => count( $new_groups ),
				'hardening_label'   => ! empty( $hardening_arr ) ? implode( ' · ', $hardening_arr ) : __( 'Standard', 'wp-plugin-filter' ),
				'is_hardened'       => ! empty( $hardening_arr ),
				'whitelisted_users' => $new_whitelisted,
				'menu_changed'      => $menu_changed,
				'redirect_url'      => $menu_changed ? ( $is_network ? network_admin_url( ( 'plugins_submenu' === $get_opt( 'wpf_menu_position', 'top_level' ) ? 'plugins.php' : 'admin.php' ) . '?page=wp-plugin-filter' ) : self::get_settings_page_url() ) : '',
			);

			wp_send_json_success( $response );
		}

		/**
		 * Handle AJAX export of plugin filter settings as portable JSON.
		 */
		public function ajax_export_settings() {
			check_ajax_referer( 'wpf_export_import', 'wpf_ei_nonce' );

			$is_network = ! empty( $_POST['wpf_is_network'] ) && is_multisite();
			$allowed    = $is_network
				? current_user_can( 'manage_network_options' )
				: self::can_manage_security_settings();

			if ( ! $allowed ) {
				wp_send_json_error(
					array( 'message' => __( 'You do not have sufficient permissions to export settings.', 'wp-plugin-filter' ) ),
					403
				);
			}

			$get_opt = function ( $name, $default_val = false ) use ( $is_network ) {
				return $is_network ? get_site_option( $name, $default_val ) : get_option( $name, $default_val );
			};

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$installed       = array_keys( get_plugins() );
			$stored_selected = array_values( array_intersect( (array) $get_opt( 'wpf_plugins_to_hide', array() ), $installed ) );

			$payload = array(
				'plugin'         => 'wp-plugin-filter',
				'schema_version' => 1,
				'plugin_version' => WPPFILTER_VERSION,
				'exported_at'    => gmdate( 'c' ),
				'settings'       => array(
					'wpf_filter_mode'               => self::sanitize_filter_mode( $get_opt( 'wpf_filter_mode', 'blacklist' ) ),
					'wpf_plugins_to_hide'           => $stored_selected,
					'wpf_plugin_notes'              => self::sanitize_plugin_notes( $get_opt( 'wpf_plugin_notes', array() ) ),
					'wpf_plugin_groups'             => self::sanitize_plugin_groups( $get_opt( 'wpf_plugin_groups', array() ) ),
					'wpf_hide_unused_plugin_status' => self::sanitize_status( $get_opt( 'wpf_hide_unused_plugin_status', array() ) ),
					'wpf_hidden_tab_position'       => self::sanitize_tab_position( $get_opt( 'wpf_hidden_tab_position', 'after_active' ) ),
					'wpf_menu_position'             => self::sanitize_menu_position( $get_opt( 'wpf_menu_position', 'top_level' ) ),
					'wpf_visibility_mode'           => self::sanitize_visibility_mode( $get_opt( 'wpf_visibility_mode', 'all' ) ),
					'wpf_hidden_for_roles'          => self::sanitize_hidden_for_roles( $get_opt( 'wpf_hidden_for_roles', array() ) ),
					'wpf_allowed_roles'             => self::sanitize_roles( $get_opt( 'wpf_allowed_roles', array() ) ),
					'wpf_stealth_mode'              => (bool) $get_opt( 'wpf_stealth_mode', false ),
					'wpf_lock_protected_plugins'    => (bool) $get_opt( 'wpf_lock_protected_plugins', false ),
					'wpf_hide_update_badges'        => (bool) $get_opt( 'wpf_hide_update_badges', false ),
					'wpf_hide_plugins_menu'         => (bool) $get_opt( 'wpf_hide_plugins_menu', false ),
				),
			);

			wp_send_json_success(
				array(
					'filename' => 'wp-plugin-filter-settings-' . gmdate( 'Y-m-d' ) . '.json',
					'payload'  => $payload,
				)
			);
		}

		/**
		 * Handle AJAX import of validated JSON settings (skips uninstalled plugins cleanly).
		 */
		public function ajax_import_settings() {
			check_ajax_referer( 'wpf_export_import', 'wpf_ei_nonce' );

			$is_network = ! empty( $_POST['wpf_is_network'] ) && is_multisite();
			$allowed    = $is_network
				? current_user_can( 'manage_network_options' )
				: self::can_manage_security_settings();

			if ( ! $allowed ) {
				wp_send_json_error(
					array( 'message' => __( 'You do not have sufficient permissions to import settings.', 'wp-plugin-filter' ) ),
					403
				);
			}

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_json = isset( $_POST['wpf_import_json'] ) ? wp_unslash( (string) $_POST['wpf_import_json'] ) : '';
			if ( '' === trim( $raw_json ) || strlen( $raw_json ) > 262144 ) {
				wp_send_json_error(
					array( 'message' => __( 'Invalid or oversized JSON payload (maximum 256 KB).', 'wp-plugin-filter' ) ),
					400
				);
			}

			$decoded = json_decode( $raw_json, true );
			if ( ! is_array( $decoded ) || ! isset( $decoded['settings'] ) || ! is_array( $decoded['settings'] ) ) {
				wp_send_json_error(
					array( 'message' => __( 'The uploaded file is not a valid WP Plugin Filter export.', 'wp-plugin-filter' ) ),
					400
				);
			}

			if ( isset( $decoded['plugin'] ) && 'wp-plugin-filter' !== $decoded['plugin'] ) {
				wp_send_json_error(
					array( 'message' => __( 'This JSON file does not belong to WP Plugin Filter.', 'wp-plugin-filter' ) ),
					400
				);
			}

			$settings = $decoded['settings'];

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$installed = array_keys( get_plugins() );

			$set_opt = function ( $name, $val, $autoload = null ) use ( $is_network ) {
				if ( $is_network ) {
					return update_site_option( $name, $val );
				}
				return null === $autoload ? update_option( $name, $val ) : update_option( $name, $val, $autoload );
			};

			// Count matched vs skipped plugins (uninstalled plugins never touch the DB; filter non-scalars safely).
			$raw_selected     = isset( $settings['wpf_plugins_to_hide'] ) && is_array( $settings['wpf_plugins_to_hide'] )
				? array_values( array_filter( $settings['wpf_plugins_to_hide'], 'is_scalar' ) )
				: array();
			$clean_selected   = self::sanitize_plugins( $raw_selected );
			$skipped_selected = max( 0, count( array_unique( array_map( 'strval', $raw_selected ) ) ) - count( $clean_selected ) );

			$raw_notes     = isset( $settings['wpf_plugin_notes'] ) && is_array( $settings['wpf_plugin_notes'] ) ? $settings['wpf_plugin_notes'] : array();
			$clean_notes   = self::sanitize_plugin_notes( $raw_notes );
			$skipped_notes = max( 0, count( $raw_notes ) - count( $clean_notes ) );

			$raw_groups   = isset( $settings['wpf_plugin_groups'] ) && is_array( $settings['wpf_plugin_groups'] ) ? $settings['wpf_plugin_groups'] : array();
			$clean_groups = array_values(
				array_filter(
					self::sanitize_plugin_groups( $raw_groups ),
					static function ( $group ) {
						return ! empty( $group['plugins'] );
					}
				)
			);

			$set_opt( 'wpf_filter_mode', self::sanitize_filter_mode( $settings['wpf_filter_mode'] ?? 'blacklist' ), false );
			$set_opt( 'wpf_plugins_to_hide', $clean_selected );
			$set_opt( 'wpf_plugin_notes', $clean_notes, false );
			$set_opt( 'wpf_plugin_groups', $clean_groups );
			$set_opt( 'wpf_hide_unused_plugin_status', self::sanitize_status( $settings['wpf_hide_unused_plugin_status'] ?? array() ) );
			$set_opt( 'wpf_hidden_tab_position', self::sanitize_tab_position( $settings['wpf_hidden_tab_position'] ?? 'after_active' ) );
			$set_opt( 'wpf_menu_position', self::sanitize_menu_position( $settings['wpf_menu_position'] ?? 'top_level' ) );

			$new_stealth   = ! empty( $settings['wpf_stealth_mode'] );
			$new_lock      = ! empty( $settings['wpf_lock_protected_plugins'] );
			$new_updates   = ! empty( $settings['wpf_hide_update_badges'] );
			$new_hide_menu = ! empty( $settings['wpf_hide_plugins_menu'] );

			$set_opt( 'wpf_stealth_mode', $new_stealth );
			$set_opt( 'wpf_lock_protected_plugins', $new_lock );
			$set_opt( 'wpf_hide_update_badges', $new_updates );
			$set_opt( 'wpf_hide_plugins_menu', $new_hide_menu );

			if ( ! $is_network ) {
				$new_vis_mode = self::sanitize_visibility_mode( $settings['wpf_visibility_mode'] ?? 'all' );
				$set_opt( 'wpf_visibility_mode', $new_vis_mode );
				$set_opt( 'wpf_hidden_for_roles', self::sanitize_hidden_for_roles( $settings['wpf_hidden_for_roles'] ?? array() ) );
				$set_opt( 'wpf_allowed_roles', self::sanitize_roles( $settings['wpf_allowed_roles'] ?? array() ) );

				// Anti-lockout guard on import: never import foreign user IDs; always keep current admin whitelisted if hardening is enabled.
				if ( $new_stealth || $new_lock || $new_hide_menu || 'non_whitelisted' === $new_vis_mode ) {
					$current_uid = get_current_user_id();
					$whitelisted = self::get_whitelisted_users();
					if ( $current_uid > 0 && ! in_array( $current_uid, $whitelisted, true ) ) {
						$whitelisted[] = $current_uid;
						$set_opt( 'wpf_whitelisted_users', array_values( array_unique( $whitelisted ) ) );
					}
				}
			}

			$total_skipped = $skipped_selected + $skipped_notes;
			if ( $total_skipped > 0 ) {
				$message = sprintf(
					/* translators: 1: number of matched plugins, 2: number of skipped uninstalled entries. */
					__( 'Settings imported (%1$d installed plugins matched; %2$d entries for plugins not installed on this site were skipped).', 'wp-plugin-filter' ),
					count( $clean_selected ),
					$total_skipped
				);
			} else {
				$message = __( 'Settings imported successfully.', 'wp-plugin-filter' );
			}

			$import_redirect = $is_network
				? network_admin_url( ( 'plugins_submenu' === self::sanitize_menu_position( $settings['wpf_menu_position'] ?? 'top_level' ) ? 'plugins.php' : 'admin.php' ) . '?page=wp-plugin-filter' )
				: self::get_settings_page_url();

			wp_send_json_success(
				array(
					'message'      => $message,
					'redirect_url' => $import_redirect,
				)
			);
		}

		/**
		 * Sanitize the filter mode setting ('blacklist' or 'whitelist').
		 *
		 * @param mixed $mode Submitted filter mode.
		 * @return string
		 */
		public static function sanitize_filter_mode( $mode ) {
			if ( ! is_scalar( $mode ) ) {
				return 'blacklist';
			}
			$mode = sanitize_key( (string) $mode );
			return in_array( $mode, array( 'blacklist', 'whitelist' ), true ) ? $mode : 'blacklist';
		}

		/**
		 * Sanitize private per-plugin notes (allow-listed to installed plugins, capped at 240 chars).
		 *
		 * @param mixed $notes Submitted associative array of plugin basename => note text.
		 * @return array<string, string>
		 */
		public static function sanitize_plugin_notes( $notes ) {
			if ( ! is_array( $notes ) ) {
				return array();
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$installed = array_keys( get_plugins() );
			$sanitized = array();

			foreach ( $notes as $plugin_file => $note_text ) {
				if ( ! is_scalar( $plugin_file ) || ! is_scalar( $note_text ) ) {
					continue;
				}
				$plugin_file = sanitize_text_field( (string) $plugin_file );
				if ( ! in_array( $plugin_file, $installed, true ) ) {
					continue;
				}

				$clean_note = trim( sanitize_text_field( (string) $note_text ) );
				if ( '' === $clean_note ) {
					continue;
				}

				if ( function_exists( 'mb_substr' ) ) {
					$clean_note = mb_substr( $clean_note, 0, 240 );
				} else {
					$clean_note = substr( $clean_note, 0, 240 );
				}

				$sanitized[ $plugin_file ] = $clean_note;
			}

			return $sanitized;
		}

		/**
		 * Sanitize the selected plugins against installed plugins.
		 *
		 * @param mixed $plugins The selected plugins.
		 * @return array
		 */
		public static function sanitize_plugins( $plugins ) {
			if ( ! is_array( $plugins ) ) {
				return array();
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$allowed_plugins  = array_keys( get_plugins() );
			$selected_plugins = array();

			foreach ( $plugins as $plugin_file ) {
				if ( ! is_scalar( $plugin_file ) ) {
					continue;
				}
				$plugin_file = sanitize_text_field( (string) $plugin_file );
				if ( in_array( $plugin_file, $allowed_plugins, true ) ) {
					$selected_plugins[] = $plugin_file;
				}
			}

			return array_values( array_unique( $selected_plugins ) );
		}

		/**
		 * Sanitize the plugin status values to hide.
		 *
		 * @param mixed $status The selected status values.
		 * @return array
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
				'auto-update-disabled',
			);

			$selected_statuses = array();
			foreach ( $status as $value ) {
				if ( ! is_scalar( $value ) ) {
					continue;
				}
				$value = sanitize_text_field( (string) $value );
				if ( in_array( $value, $allowed_statuses, true ) ) {
					$selected_statuses[] = $value;
				}
			}

			return array_values( array_unique( $selected_statuses ) );
		}

		/**
		 * Sanitize the Hidden tab position setting.
		 *
		 * @param mixed $position The submitted position.
		 * @return string
		 */
		public static function sanitize_tab_position( $position ) {
			if ( ! is_scalar( $position ) ) {
				return 'after_active';
			}
			$position = sanitize_text_field( (string) $position );
			return in_array( $position, array( 'after_active', 'default' ), true ) ? $position : 'after_active';
		}

		/**
		 * Sanitize the menu placement setting.
		 *
		 * @param mixed $position The submitted menu position.
		 * @return string
		 */
		public static function sanitize_menu_position( $position ) {
			if ( ! self::can_manage_security_settings() ) {
				return self::get_option( 'wpf_menu_position', 'top_level' );
			}
			if ( ! is_scalar( $position ) ) {
				return 'top_level';
			}
			$position = sanitize_text_field( (string) $position );
			return in_array( $position, array( 'top_level', 'plugins_submenu' ), true ) ? $position : 'top_level';
		}

		/**
		 * Return only editable roles that have at least one plugin-management capability.
		 *
		 * Excludes Author, Contributor, Subscriber, and default Editor unless
		 * explicitly granted plugin install/activate/edit/update/delete capabilities.
		 *
		 * @return array
		 */
		public static function get_plugin_capable_roles() {
			$editable_roles = get_editable_roles();
			$plugin_caps    = array(
				'activate_plugins',
				'install_plugins',
				'edit_plugins',
				'update_plugins',
				'delete_plugins',
			);

			$capable_roles = array();
			foreach ( $editable_roles as $role_key => $role_data ) {
				$caps = isset( $role_data['capabilities'] ) && is_array( $role_data['capabilities'] )
					? $role_data['capabilities']
					: array();

				foreach ( $plugin_caps as $cap ) {
					if ( ! empty( $caps[ $cap ] ) ) {
						$capable_roles[ $role_key ] = $role_data;
						break;
					}
				}
			}

			return $capable_roles;
		}

		/**
		 * Sanitize the allowed roles for managing plugin filters.
		 *
		 * @param mixed $roles The selected roles.
		 * @return array
		 */
		public static function sanitize_roles( $roles ) {
			if ( ! self::can_manage_security_settings() ) {
				return (array) self::get_option( 'wpf_allowed_roles', array() );
			}

			if ( ! is_array( $roles ) ) {
				return array();
			}

			$allowed_roles  = array_keys( self::get_plugin_capable_roles() );
			$selected_roles = array();

			foreach ( $roles as $role ) {
				if ( ! is_scalar( $role ) ) {
					continue;
				}
				$role = sanitize_text_field( (string) $role );
				if ( in_array( $role, $allowed_roles, true ) ) {
					$selected_roles[] = $role;
				}
			}

			return array_values( array_unique( $selected_roles ) );
		}

		/**
		 * Sanitize whitelisted user IDs with an anti-lockout guard.
		 *
		 * @param mixed $user_ids Submitted user IDs.
		 * @return int[]
		 */
		public static function sanitize_whitelisted_users( $user_ids ) {
			if ( ! self::can_manage_security_settings() ) {
				return self::get_whitelisted_users();
			}

			$valid_ids = array();
			if ( is_array( $user_ids ) ) {
				foreach ( $user_ids as $id ) {
					if ( ! is_scalar( $id ) ) {
						continue;
					}
					$id = absint( $id );
					if ( $id > 0 && get_userdata( $id ) && user_can( $id, 'manage_options' ) ) {
						$valid_ids[] = $id;
					}
				}
			}

			$valid_ids = array_values( array_unique( $valid_ids ) );

			// Anti-lockout guard: if stealth mode, locking, or non_whitelisted mode is being enabled,
			// or if any whitelist is set, guarantee the current user stays whitelisted.
			$current_user_id = get_current_user_id();
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$enabling_stealth = ! empty( $_POST['wpf_stealth_mode'] );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$enabling_lock = ! empty( $_POST['wpf_lock_protected_plugins'] );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$enabling_hide_menu = ! empty( $_POST['wpf_hide_plugins_menu'] );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$visibility_mode = isset( $_POST['wpf_visibility_mode'] ) && is_scalar( $_POST['wpf_visibility_mode'] )
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				? sanitize_text_field( wp_unslash( (string) $_POST['wpf_visibility_mode'] ) )
				: '';

			$needs_self_guard = ( ! empty( $valid_ids ) || $enabling_stealth || $enabling_lock || $enabling_hide_menu || 'non_whitelisted' === $visibility_mode );

			if ( $needs_self_guard && $current_user_id > 0 && ! in_array( $current_user_id, $valid_ids, true ) ) {
				$valid_ids[] = $current_user_id;
				if ( function_exists( 'add_settings_error' ) ) {
					add_settings_error(
						'wpf_custom_plugin_filter_group',
						'wpf_anti_lockout_guard',
						__( 'Anti-lockout guard: your account was automatically included in Whitelisted Primary Administrators so you cannot lock yourself out.', 'wp-plugin-filter' ),
						'info'
					);
				}
			}

			return $valid_ids;
		}

		/**
		 * Sanitize visibility scope mode.
		 *
		 * @param mixed $mode Submitted visibility mode.
		 * @return string
		 */
		public static function sanitize_visibility_mode( $mode ) {
			if ( ! self::can_manage_security_settings() ) {
				return (string) self::get_option( 'wpf_visibility_mode', 'all' );
			}

			if ( ! is_scalar( $mode ) ) {
				return 'all';
			}

			$mode = sanitize_text_field( (string) $mode );
			return in_array( $mode, array( 'all', 'non_whitelisted', 'specific_roles' ), true ) ? $mode : 'all';
		}

		/**
		 * Sanitize roles for which plugins should be hidden in specific_roles mode.
		 *
		 * @param mixed $roles Submitted roles.
		 * @return array
		 */
		public static function sanitize_hidden_for_roles( $roles ) {
			if ( ! self::can_manage_security_settings() ) {
				return (array) self::get_option( 'wpf_hidden_for_roles', array() );
			}

			if ( ! is_array( $roles ) ) {
				return array();
			}

			$allowed_roles = array_keys( self::get_plugin_capable_roles() );
			$selected      = array();

			foreach ( $roles as $role ) {
				if ( ! is_scalar( $role ) ) {
					continue;
				}
				$role = sanitize_text_field( (string) $role );
				if ( in_array( $role, $allowed_roles, true ) ) {
					$selected[] = $role;
				}
			}

			return array_values( array_unique( $selected ) );
		}

		/**
		 * Sanitize stealth mode checkbox.
		 *
		 * @param mixed $value Submitted value.
		 * @return bool
		 */
		public static function sanitize_stealth_mode( $value ) {
			if ( ! self::can_manage_security_settings() ) {
				return (bool) self::get_option( 'wpf_stealth_mode', false );
			}
			return ! empty( $value );
		}

		/**
		 * Sanitize lock protected plugins checkbox.
		 *
		 * @param mixed $value Submitted value.
		 * @return bool
		 */
		public static function sanitize_lock_protected( $value ) {
			if ( ! self::can_manage_security_settings() ) {
				return (bool) self::get_option( 'wpf_lock_protected_plugins', false );
			}
			return ! empty( $value );
		}

		/**
		 * Sanitize hide update badges checkbox.
		 *
		 * @param mixed $value Submitted value.
		 * @return bool
		 */
		public static function sanitize_hide_update_badges( $value ) {
			if ( ! self::can_manage_security_settings() ) {
				return (bool) self::get_option( 'wpf_hide_update_badges', false );
			}
			return ! empty( $value );
		}

		/**
		 * Sanitize hide plugins menu checkbox.
		 *
		 * @param mixed $value Submitted value.
		 * @return bool
		 */
		public static function sanitize_hide_plugins_menu( $value ) {
			if ( ! self::can_manage_security_settings() ) {
				return (bool) self::get_option( 'wpf_hide_plugins_menu', false );
			}
			return ! empty( $value );
		}

		/**
		 * Sanitize custom plugin groups.
		 *
		 * @param mixed $groups Raw groups array.
		 * @return array
		 */
		public static function sanitize_plugin_groups( $groups ) {
			if ( ! is_array( $groups ) ) {
				return array();
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$installed_plugins = array_keys( get_plugins() );
			$sanitized_groups  = array();
			$seen_slugs        = array();

			foreach ( $groups as $group ) {
				if ( ! is_array( $group ) ) {
					continue;
				}

				$name = isset( $group['name'] ) && is_scalar( $group['name'] )
					? sanitize_text_field( (string) $group['name'] )
					: '';
				if ( '' === $name ) {
					continue;
				}

				$raw_slug = isset( $group['slug'] ) && is_scalar( $group['slug'] ) && '' !== trim( (string) $group['slug'] )
					? (string) $group['slug']
					: $name;
				$slug     = sanitize_title( $raw_slug );

				if ( '' === $slug || in_array( $slug, self::RESERVED_GROUP_SLUGS, true ) ) {
					$slug = 'group-' . $slug;
				}

				if ( in_array( $slug, $seen_slugs, true ) ) {
					continue;
				}

				$group_plugins = array();
				if ( isset( $group['plugins'] ) && is_array( $group['plugins'] ) ) {
					foreach ( $group['plugins'] as $plugin_file ) {
						if ( ! is_scalar( $plugin_file ) ) {
							continue;
						}
						$plugin_file = sanitize_text_field( (string) $plugin_file );
						if ( in_array( $plugin_file, $installed_plugins, true ) ) {
							$group_plugins[] = $plugin_file;
						}
					}
				}

				$seen_slugs[]       = $slug;
				$sanitized_groups[] = array(
					'slug'    => $slug,
					'name'    => $name,
					'plugins' => array_values( array_unique( $group_plugins ) ),
				);
			}

			return $sanitized_groups;
		}

		/**
		 * Add quick action links on the Plugins list page.
		 *
		 * @param array $links Existing links.
		 * @return array
		 */
		public function plugin_action_links( $links ) {
			if ( self::is_stealth_mode_enabled() && self::is_user_restricted() ) {
				return $links;
			}

			$extra_links = array();

			if ( self::current_user_has_access() ) {
				$extra_links[] = '<a href="' . esc_url( self::get_settings_page_url() ) . '">' . esc_html__( 'Settings', 'wp-plugin-filter' ) . '</a>';
			}

			$extra_links[] = '<a href="https://mike.co.ke/wordpress-category/wp-plugin-filter/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Docs', 'wp-plugin-filter' ) . '</a>';
			$extra_links[] = '<a href="https://wordpress.org/support/plugin/wp-plugin-filter/#new-topic-0" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support', 'wp-plugin-filter' ) . '</a>';

			return array_merge( $extra_links, $links );
		}
	}
}
