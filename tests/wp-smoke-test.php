<?php
/**
 * WordPress core integration smoke test executed via `wp eval-file` in CI.
 *
 * @package WPPluginFilter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}

$wppfilter_assert = static function ( $condition, $label ) {
	if ( ! $condition ) {
		WP_CLI::error( "Smoke test failed: {$label}" );
	}
	WP_CLI::log( "PASS [{$label}]" );
};

$wppfilter_assert( class_exists( 'WPPFilter_AdminSettings' ), 'WPPFilter_AdminSettings loaded' );
$wppfilter_assert( class_exists( 'WPPFilter_SettingsPage' ), 'WPPFilter_SettingsPage loaded' );
$wppfilter_assert( class_exists( 'WPPFilter_PluginActions' ), 'WPPFilter_PluginActions loaded' );
$wppfilter_assert( class_exists( 'WPPFilter_ActivityLog' ), 'WPPFilter_ActivityLog loaded' );
$wppfilter_assert( class_exists( 'WPPFilter_CLI' ), 'WPPFilter_CLI loaded' );

wp_set_current_user( 1 );

if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

$wppfilter_installed = array_keys( get_plugins() );
$wppfilter_assert( in_array( WPPFILTER_PLUGIN_BASENAME, $wppfilter_installed, true ), 'Plugin basename present in get_plugins()' );

// 1. Verify sanitizers and non-autoloaded option storage against real WP DB.
update_option( 'wpf_plugins_to_hide', array( WPPFILTER_PLUGIN_BASENAME, 'deleted/fake-plugin.php' ) );
$wppfilter_hidden = WPPFilter_AdminSettings::get_hidden_plugins( 1 );
$wppfilter_assert( array( WPPFILTER_PLUGIN_BASENAME ) === $wppfilter_hidden, 'Stale deleted plugin pruned cleanly against live get_plugins()' );

update_option( 'wpf_filter_mode', 'blacklist', false );
update_option( 'wpf_plugin_notes', array( WPPFILTER_PLUGIN_BASENAME => 'Smoke test note' ), false );
WPPFilter_ActivityLog::record( 'hidden', WPPFILTER_PLUGIN_BASENAME, '', false );

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wppfilter_autoloads = $wpdb->get_results(
	"SELECT option_name, autoload FROM {$wpdb->options} WHERE option_name IN ('wpf_activity_log', 'wpf_plugin_notes', 'wpf_filter_mode')",
	OBJECT_K
);
foreach ( array( 'wpf_activity_log', 'wpf_plugin_notes', 'wpf_filter_mode' ) as $wppfilter_opt ) {
	$wppfilter_assert(
		isset( $wppfilter_autoloads[ $wppfilter_opt ] )
		&& in_array( $wppfilter_autoloads[ $wppfilter_opt ]->autoload, array( 'no', 'off' ), true ),
		"Option {$wppfilter_opt} stored with autoload disabled"
	);
}

// 2. Verify plugins list filter and view tabs.
global $pagenow;
$wppfilter_prev_pagenow = $pagenow;
$pagenow                = 'plugins.php';
$wppfilter_actions      = new WPPFilter_PluginActions();
$wppfilter_filtered     = $wppfilter_actions->filter_plugins_list( get_plugins() );
$wppfilter_assert( ! isset( $wppfilter_filtered[ WPPFILTER_PLUGIN_BASENAME ] ), 'Hidden plugin removed from plugins.php list' );

$wppfilter_views = $wppfilter_actions->add_custom_plugin_views(
	array(
		'all'    => '<a href="#">All</a>',
		'active' => '<a href="#">Active</a>',
	)
);
$wppfilter_assert( isset( $wppfilter_views['hidden'] ) && false !== strpos( $wppfilter_views['all'], 'Visible' ), 'Visible and Hidden tabs generated accurately' );
$pagenow = $wppfilter_prev_pagenow;

// 3. Verify settings page renders without fatals on active WP version.
if ( ! function_exists( 'settings_errors' ) ) {
	require_once ABSPATH . 'wp-admin/includes/template.php';
}
if ( ! function_exists( 'get_editable_roles' ) ) {
	require_once ABSPATH . 'wp-admin/includes/user.php';
}
ob_start();
WPPFilter_SettingsPage::render_settings_page();
$wppfilter_html = (string) ob_get_clean();
$wppfilter_assert( false !== strpos( $wppfilter_html, 'wpf-app-shell' ) && false !== strpos( $wppfilter_html, 'wpf-panel-plugins' ), 'Settings page renders cleanly on active WP version' );

// 4. Clean up test options.
delete_option( 'wpf_plugins_to_hide' );
delete_option( 'wpf_plugin_notes' );
delete_option( 'wpf_filter_mode' );
WPPFilter_ActivityLog::clear( false );
