<?php
/**
 * Plugin Name: WP Plugin Filter
 * Plugin URI: https://mike.co.ke/wordpress-category/wp-plugin-filter/
 * Description: Hide selected plugins from the plugins list, organize plugins into custom tabs, and harden agency/client handoffs with role-based visibility, stealth mode, and plugin locking.
 * Version: 1.4.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: Mike Kipruto
 * Author URI: https://mike.co.ke/
 * Text Domain: wp-plugin-filter
 * Domain Path: /languages/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package WPPluginFilter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'WPPFILTER_VERSION', '1.4.0' );
define( 'WPPFILTER_MIN_PHP', '7.4' );
define( 'WPPFILTER_MIN_WP', '6.3' );
define( 'WPPFILTER_PLUGIN_FILE', __FILE__ );
define( 'WPPFILTER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'WPPFILTER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPPFILTER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Verify minimum PHP and WordPress runtime versions before booting the plugin.
 *
 * @return bool True when the environment meets minimum requirements.
 */
function wppfilter_meets_requirements() {
	$php_ok = version_compare( PHP_VERSION, WPPFILTER_MIN_PHP, '>=' );
	$wp_ok  = version_compare( get_bloginfo( 'version' ), WPPFILTER_MIN_WP, '>=' );

	if ( $php_ok && $wp_ok ) {
		return true;
	}

	$render_notice = static function () use ( $php_ok, $wp_ok ) {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$messages = array();
		if ( ! $php_ok ) {
			$messages[] = sprintf(
				/* translators: 1: required PHP version, 2: current PHP version. */
				__( 'WP Plugin Filter requires PHP %1$s or higher (your server is running PHP %2$s).', 'wp-plugin-filter' ),
				WPPFILTER_MIN_PHP,
				PHP_VERSION
			);
		}
		if ( ! $wp_ok ) {
			$messages[] = sprintf(
				/* translators: 1: required WordPress version, 2: current WordPress version. */
				__( 'WP Plugin Filter requires WordPress %1$s or higher (this site is running WordPress %2$s).', 'wp-plugin-filter' ),
				WPPFILTER_MIN_WP,
				get_bloginfo( 'version' )
			);
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( implode( ' ', $messages ) )
		);
	};

	add_action( 'admin_notices', $render_notice );
	add_action( 'network_admin_notices', $render_notice );

	return false;
}

if ( ! wppfilter_meets_requirements() ) {
	return;
}

// Include necessary files.
require_once WPPFILTER_PLUGIN_DIR . 'includes/class-wppfilter-activitylog.php';
require_once WPPFILTER_PLUGIN_DIR . 'includes/class-wppfilter-adminsettings.php';
require_once WPPFILTER_PLUGIN_DIR . 'includes/class-wppfilter-settingspage.php';
require_once WPPFILTER_PLUGIN_DIR . 'includes/class-wppfilter-pluginactions.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once WPPFILTER_PLUGIN_DIR . 'includes/class-wppfilter-cli.php';
}

// Initialize the plugin.
new WPPFilter_AdminSettings();

/**
 * Enqueue scripts and styles for the plugin settings page.
 *
 * @param string $hook_suffix The current admin page hook suffix.
 */
function wppfilter_enqueue_scripts( $hook_suffix ) {
	$allowed_hooks = array(
		'toplevel_page_wp-plugin-filter',
		'plugins_page_wp-plugin-filter',
	);

	if ( in_array( $hook_suffix, $allowed_hooks, true ) ) {
		wp_enqueue_style(
			'wppfilter-style',
			WPPFILTER_PLUGIN_URL . 'assets/css/style.css',
			array(),
			WPPFILTER_VERSION
		);

		wp_enqueue_script(
			'wppfilter-script',
			WPPFILTER_PLUGIN_URL . 'assets/js/script.js',
			array(),
			WPPFILTER_VERSION,
			true
		);

		wp_localize_script(
			'wppfilter-script',
			'wppfilterL10n',
			array(
				'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
				'ajaxNonce'              => wp_create_nonce( 'wpf_ajax_save_settings' ),
				'exportImportNonce'      => wp_create_nonce( 'wpf_export_import' ),
				'isNetwork'              => is_multisite() && is_network_admin(),
				'saving'                 => __( 'Saving...', 'wp-plugin-filter' ),
				'saveLabel'              => __( 'Save Settings', 'wp-plugin-filter' ),
				'saved'                  => __( 'Settings saved', 'wp-plugin-filter' ),
				'saveError'              => __( 'Could not save settings. Please try again.', 'wp-plugin-filter' ),
				'exportSuccess'          => __( 'Settings exported as JSON.', 'wp-plugin-filter' ),
				'exportError'            => __( 'Could not export settings. Please try again.', 'wp-plugin-filter' ),
				'importSelectFile'       => __( 'Please select a JSON settings file first.', 'wp-plugin-filter' ),
				'importInvalidJson'      => __( 'The selected file is not valid WP Plugin Filter JSON.', 'wp-plugin-filter' ),
				'confirmImportTitle'     => __( 'Import Plugin Filter Settings?', 'wp-plugin-filter' ),
				'confirmImportMessage'   => __( 'This will overwrite your current settings with the values in the selected JSON file. Plugins not installed on this site will be safely skipped, and your admin account will remain whitelisted.', 'wp-plugin-filter' ),
				'confirmImportAction'    => __( 'Import Settings', 'wp-plugin-filter' ),
				'confirmResetTitle'      => __( 'Unhide All Plugins?', 'wp-plugin-filter' ),
				'confirmResetMessage'    => __( 'This will unhide all plugins on the Plugins list and save your settings immediately.', 'wp-plugin-filter' ),
				'confirmResetAction'     => __( 'Unhide All', 'wp-plugin-filter' ),
				'confirmDeleteGroup'     => __( 'Remove this custom plugin group?', 'wp-plugin-filter' ),
				'confirmDeleteMessage'   => __( 'The plugins in this group will not be deactivated or deleted—only the custom tab will be removed.', 'wp-plugin-filter' ),
				'confirmDeleteAction'    => __( 'Remove Group', 'wp-plugin-filter' ),
				'confirmClearLogTitle'   => __( 'Clear Activity Log?', 'wp-plugin-filter' ),
				'confirmClearLogMessage' => __( 'This will permanently delete all recorded plugin install, activation, deactivation, deletion, and visibility events.', 'wp-plugin-filter' ),
				'confirmClearLogAction'  => __( 'Clear Log', 'wp-plugin-filter' ),
				'cancel'                 => __( 'Cancel', 'wp-plugin-filter' ),
				'inactiveSelected'       => __( 'All inactive plugins have been selected. Click Save Settings to apply.', 'wp-plugin-filter' ),
				'noInactiveFound'        => __( 'No inactive plugins found.', 'wp-plugin-filter' ),
				'hiddenReset'            => __( 'All hidden plugins have been unchecked. Click Save Settings to apply.', 'wp-plugin-filter' ),
				'groupAdded'             => __( 'Custom group added. Select its plugins and click Save Settings.', 'wp-plugin-filter' ),
				'groupRemoved'           => __( 'Custom group removed. Click Save Settings to apply.', 'wp-plugin-filter' ),
				'groupNameRequired'      => __( 'Please enter a group name first.', 'wp-plugin-filter' ),
				'groupExists'            => __( 'A group with that name already exists.', 'wp-plugin-filter' ),
				'noPluginsMatch'         => __( 'No plugins match the current search or filter.', 'wp-plugin-filter' ),
				'removeGroupLabel'       => __( 'Remove', 'wp-plugin-filter' ),
			)
		);
		return;
	}

	if ( 'plugins.php' === $hook_suffix ) {
		wp_register_style( 'wppfilter-plugins-list', false, array(), WPPFILTER_VERSION );
		wp_enqueue_style( 'wppfilter-plugins-list' );
		wp_add_inline_style(
			'wppfilter-plugins-list',
			'.wpf-hidden-update-badge{display:inline-block;margin-left:4px;padding:0 6px;border-radius:10px;background:#d63638;color:#fff;font-size:11px;line-height:17px;font-weight:600;vertical-align:text-bottom;}.wpf-inline-plugin-note{display:inline-block;margin-top:4px;padding:2px 8px;border:1px solid #e2e8f0;border-left:3px solid #2563eb;border-radius:4px;background:#f8fafc;color:#334155;font-size:12px;}'
		);
	}
}
add_action( 'admin_enqueue_scripts', 'wppfilter_enqueue_scripts' );
