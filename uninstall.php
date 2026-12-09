<?php
/**
 * Uninstall handler for WP Plugin Filter.
 *
 * Cleans up all plugin options across single-site and Multisite installations.
 *
 * @package WPPluginFilter
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$wppfilter_options = array(
	'wpf_plugins_to_hide',
	'wpf_filter_mode',
	'wpf_plugin_notes',
	'wpf_hide_unused_plugin_status',
	'wpf_hidden_tab_position',
	'wpf_allowed_roles',
	'wpf_whitelisted_users',
	'wpf_visibility_mode',
	'wpf_hidden_for_roles',
	'wpf_stealth_mode',
	'wpf_lock_protected_plugins',
	'wpf_hide_update_badges',
	'wpf_hide_plugins_menu',
	'wpf_menu_position',
	'wpf_plugin_groups',
	'wpf_activity_log',
);

foreach ( $wppfilter_options as $wppfilter_option ) {
	delete_option( $wppfilter_option );
}

if ( is_multisite() ) {
	foreach ( $wppfilter_options as $wppfilter_option ) {
		delete_site_option( $wppfilter_option );
	}

	$wppfilter_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $wppfilter_site_ids as $wppfilter_site_id ) {
		switch_to_blog( (int) $wppfilter_site_id );
		foreach ( $wppfilter_options as $wppfilter_option ) {
			delete_option( $wppfilter_option );
		}
		restore_current_blog();
	}
}
