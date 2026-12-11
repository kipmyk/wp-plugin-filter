<?php
/**
 * Standalone unit tests for WP Plugin Filter (runs under strict E_ALL on PHP 7.4–8.6).
 *
 * @package WPPluginFilter
 */

declare(strict_types=1);

error_reporting( E_ALL );

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WPPFILTER_VERSION', '1.4.0' );
define( 'WPPFILTER_MIN_PHP', '7.4' );
define( 'WPPFILTER_MIN_WP', '6.3' );
define( 'WPPFILTER_PLUGIN_FILE', dirname( __DIR__ ) . '/wp-plugin-filter.php' );
define( 'WPPFILTER_PLUGIN_BASENAME', 'wp-plugin-filter/wp-plugin-filter.php' );
define( 'WPPFILTER_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'WPPFILTER_PLUGIN_URL', 'https://example.com/wp-content/plugins/wp-plugin-filter/' );

if ( ! class_exists( 'WP_User' ) ) {
	class WP_User {
		public $ID         = 1;
		public $user_login = 'admin';
		public $roles      = array( 'administrator' );
		public $caps       = array();

		public function __construct( $id = 1, $roles = array( 'administrator' ), $login = 'admin', $caps = array() ) {
			$this->ID         = $id;
			$this->roles      = $roles;
			$this->user_login = $login;
			$this->caps       = $caps;
		}
	}
}

$GLOBALS['wp_test_options']          = array(
	'date_format' => 'Y-m-d',
	'time_format' => 'H:i',
);
$GLOBALS['wp_test_option_autoloads'] = array();
$GLOBALS['wp_test_site_options']     = array();
$GLOBALS['wp_test_actions']          = array();
$GLOBALS['wp_test_filters']          = array();
$GLOBALS['wp_test_settings_errors']  = array();
$GLOBALS['wp_test_is_multisite']     = false;
$GLOBALS['wp_test_is_network_admin'] = false;
$GLOBALS['wp_test_current_uid']      = 1;
$GLOBALS['wp_test_users']            = array(
	1 => new WP_User(
		1,
		array( 'administrator' ),
		'primaryadmin',
		array(
			'manage_options'         => true,
			'activate_plugins'       => true,
			'manage_network_options' => true,
			'manage_network_plugins' => true,
		)
	),
	2 => new WP_User(
		2,
		array( 'administrator' ),
		'secondaryadmin',
		array(
			'manage_options'   => true,
			'activate_plugins' => true,
		)
	),
	3 => new WP_User(
		3,
		array( 'editor' ),
		'editoruser',
		array(
			'edit_posts' => true,
		)
	),
	4 => new WP_User(
		4,
		array( 'shop_manager' ),
		'shopmgr',
		array(
			'activate_plugins' => true,
		)
	),
);
$GLOBALS['wp_test_plugins']          = array(
	'wp-plugin-filter/wp-plugin-filter.php' => array(
		'Name'    => 'WP Plugin Filter',
		'Version' => '1.4.0',
	),
	'akismet/akismet.php'                   => array(
		'Name'    => 'Akismet Anti-spam',
		'Version' => '5.3',
	),
	'hello-dolly/hello.php'                 => array(
		'Name'    => 'Hello Dolly',
		'Version' => '1.7.2',
	),
	'woocommerce/woocommerce.php'           => array(
		'Name'    => 'WooCommerce',
		'Version' => '9.0',
	),
);
$GLOBALS['wp_test_roles']            = array(
	'administrator' => array(
		'name'         => 'Administrator',
		'capabilities' => array(
			'manage_options'   => true,
			'activate_plugins' => true,
			'install_plugins'  => true,
			'delete_plugins'   => true,
			'edit_plugins'     => true,
		),
	),
	'shop_manager'  => array(
		'name'         => 'Shop Manager',
		'capabilities' => array(
			'activate_plugins' => true,
		),
	),
	'editor'        => array(
		'name'         => 'Editor',
		'capabilities' => array(
			'edit_posts' => true,
		),
	),
	'author'        => array(
		'name'         => 'Author',
		'capabilities' => array(
			'publish_posts' => true,
		),
	),
	'contributor'   => array(
		'name'         => 'Contributor',
		'capabilities' => array(
			'edit_posts' => true,
		),
	),
	'subscriber'    => array(
		'name'         => 'Subscriber',
		'capabilities' => array(
			'read' => true,
		),
	),
);

function get_plugins() {
	return $GLOBALS['wp_test_plugins'];
}
function get_editable_roles() {
	return $GLOBALS['wp_test_roles'];
}
function is_multisite() {
	return $GLOBALS['wp_test_is_multisite'];
}
function is_network_admin() {
	return $GLOBALS['wp_test_is_network_admin'];
}
function is_super_admin( $user_id = false ) {
	$uid = $user_id ? (int) $user_id : (int) $GLOBALS['wp_test_current_uid'];
	return 1 === $uid;
}
function get_current_user_id() {
	return (int) $GLOBALS['wp_test_current_uid'];
}
function get_userdata( $user_id ) {
	$uid = (int) $user_id;
	return isset( $GLOBALS['wp_test_users'][ $uid ] ) ? $GLOBALS['wp_test_users'][ $uid ] : false;
}
function user_can( $user_or_id, $cap ) {
	$uid  = is_object( $user_or_id ) ? (int) $user_or_id->ID : (int) $user_or_id;
	$user = get_userdata( $uid );
	if ( ! $user ) {
		return false;
	}
	return ! empty( $user->caps[ $cap ] );
}
function current_user_can( $cap ) {
	return user_can( get_current_user_id(), $cap );
}
function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wp_test_options'] ) ? $GLOBALS['wp_test_options'][ $name ] : $default;
}
function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['wp_test_options'][ $name ]          = $value;
	$GLOBALS['wp_test_option_autoloads'][ $name ] = $autoload;
	return true;
}
function delete_option( $name ) {
	unset( $GLOBALS['wp_test_options'][ $name ], $GLOBALS['wp_test_option_autoloads'][ $name ] );
	return true;
}
function get_site_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wp_test_site_options'] ) ? $GLOBALS['wp_test_site_options'][ $name ] : $default;
}
function update_site_option( $name, $value ) {
	$GLOBALS['wp_test_site_options'][ $name ] = $value;
	return true;
}
function delete_site_option( $name ) {
	unset( $GLOBALS['wp_test_site_options'][ $name ] );
	return true;
}
function add_action( $hook, $cb, $prio = 10, $args = 1 ) {
	$GLOBALS['wp_test_actions'][ $hook ][ $prio ][] = $cb;
}
function add_filter( $hook, $cb, $prio = 10, $args = 1 ) {
	$GLOBALS['wp_test_filters'][ $hook ][ $prio ][] = $cb;
}
function apply_filters( $hook, $value, ...$args ) {
	if ( empty( $GLOBALS['wp_test_filters'][ $hook ] ) ) {
		return $value;
	}
	ksort( $GLOBALS['wp_test_filters'][ $hook ] );
	foreach ( $GLOBALS['wp_test_filters'][ $hook ] as $callbacks ) {
		foreach ( $callbacks as $cb ) {
			$value = $cb( $value, ...$args );
		}
	}
	return $value;
}
function absint( $maybeint ) {
	return abs( (int) $maybeint );
}
function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}
function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function sanitize_text_field( $str ) {
	$filtered = wp_strip_all_tags( (string) $str );
	return trim( preg_replace( '/[\r\n\t ]+/', ' ', $filtered ) );
}
function sanitize_title( $title ) {
	$title = strtolower( trim( (string) $title ) );
	$title = preg_replace( '/[^a-z0-9\-]+/', '-', $title );
	return trim( (string) $title, '-' );
}
function wp_strip_all_tags( $text ) {
	$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text );
	return strip_tags( (string) $text );
}
function admin_url( $path = '' ) {
	return 'https://example.com/wp-admin/' . ltrim( (string) $path, '/' );
}
function network_admin_url( $path = '' ) {
	return 'https://example.com/wp-admin/network/' . ltrim( (string) $path, '/' );
}
function add_query_arg( ...$args ) {
	return 'https://example.com/wp-admin/plugins.php';
}
function __( $text, $domain = 'default' ) {
	return (string) $text;
}
function _n( $single, $plural, $number, $domain = 'default' ) {
	return ( 1 === (int) $number ) ? $single : $plural;
}
function esc_html__( $text, $domain = 'default' ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_url( $url ) {
	return (string) $url;
}
function add_settings_error( $setting, $code, $message, $type = 'error' ) {
	$GLOBALS['wp_test_settings_errors'][] = array(
		'setting' => $setting,
		'code'    => $code,
		'message' => $message,
		'type'    => $type,
	);
}
function number_format_i18n( $number ) {
	return number_format( (int) $number );
}
function wp_doing_ajax() {
	return false;
}
function register_setting( ...$args ) {}

require_once ABSPATH . 'includes/class-wppfilter-activitylog.php';
require_once ABSPATH . 'includes/class-wppfilter-adminsettings.php';
require_once ABSPATH . 'includes/class-wppfilter-pluginactions.php';

$passed = 0;
$failed = 0;

$assert = static function ( $condition, $label ) use ( &$passed, &$failed ) {
	if ( $condition ) {
		++$passed;
		echo "PASS: {$label}\n";
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
};

// 1. Filter mode sanitization (allow-list + non-scalar).
$assert( 'blacklist' === WPPFilter_AdminSettings::sanitize_filter_mode( 'blacklist' ), 'sanitize_filter_mode accepts blacklist' );
$assert( 'whitelist' === WPPFilter_AdminSettings::sanitize_filter_mode( 'whitelist' ), 'sanitize_filter_mode accepts whitelist' );
$assert( 'blacklist' === WPPFilter_AdminSettings::sanitize_filter_mode( 'invalid_mode' ), 'sanitize_filter_mode defaults invalid value to blacklist' );
$assert( 'blacklist' === WPPFilter_AdminSettings::sanitize_filter_mode( array( 'whitelist' ) ), 'sanitize_filter_mode safely handles non-scalar arrays' );

// 2. Installed plugin allow-list & deleted plugin pruning.
$sanitized_plugins = WPPFilter_AdminSettings::sanitize_plugins(
	array(
		'akismet/akismet.php',
		'deleted-plugin/deleted.php',
		array( 'nested/bad.php' ),
		'akismet/akismet.php',
	)
);
$assert( array( 'akismet/akismet.php' ) === $sanitized_plugins, 'sanitize_plugins strips deleted, duplicate, and non-scalar entries' );

// 3. Plugin notes sanitization (allow-list + 240 char cap + non-scalar).
$long_note       = str_repeat( 'a', 260 );
$sanitized_notes = WPPFilter_AdminSettings::sanitize_plugin_notes(
	array(
		'akismet/akismet.php'      => $long_note,
		'nonexistent/plugin.php'   => 'Should be stripped',
		'hello-dolly/hello.php'    => array( 'not-scalar' ),
		'woocommerce/woocommerce.php' => '   ',
	)
);
$assert(
	isset( $sanitized_notes['akismet/akismet.php'] )
	&& 240 === strlen( $sanitized_notes['akismet/akismet.php'] )
	&& 1 === count( $sanitized_notes ),
	'sanitize_plugin_notes caps length at 240 and drops invalid/empty notes'
);

// 4. Status, tab position, and menu position sanitizers.
$assert(
	array( 'active', 'inactive' ) === WPPFilter_AdminSettings::sanitize_status( array( 'active', 'bogus', array( 'hidden' ), 'inactive', 'active' ) ),
	'sanitize_status allow-lists valid statuses and drops non-scalar values'
);
$assert( 'default' === WPPFilter_AdminSettings::sanitize_tab_position( 'default' ), 'sanitize_tab_position accepts default' );
$assert( 'after_active' === WPPFilter_AdminSettings::sanitize_tab_position( array( 'default' ) ), 'sanitize_tab_position rejects non-scalar array' );
$assert( 'plugins_submenu' === WPPFilter_AdminSettings::sanitize_menu_position( 'plugins_submenu' ), 'sanitize_menu_position accepts plugins_submenu' );
$assert( 'top_level' === WPPFilter_AdminSettings::sanitize_menu_position( array( 'plugins_submenu' ) ), 'sanitize_menu_position rejects non-scalar array' );

// 5. Role filtering excludes non-plugin roles.
$capable_roles = array_keys( WPPFilter_AdminSettings::get_plugin_capable_roles() );
$assert(
	in_array( 'administrator', $capable_roles, true )
	&& in_array( 'shop_manager', $capable_roles, true )
	&& ! in_array( 'editor', $capable_roles, true )
	&& ! in_array( 'subscriber', $capable_roles, true ),
	'get_plugin_capable_roles exposes only roles with plugin capabilities'
);

// 6. Whitelisted user validation + anti-lockout guard + manage_options privilege boundary.
$_POST['wpf_stealth_mode']    = '1';
$_POST['wpf_visibility_mode'] = 'non_whitelisted';
$GLOBALS['wp_test_current_uid'] = 1;
$sanitized_whitelist = WPPFilter_AdminSettings::sanitize_whitelisted_users(
	array(
		2,
		3, // Editor lacks manage_options, must be excluded.
		4, // Shop manager lacks manage_options, must be excluded.
		array( 1 ),
	)
);
unset( $_POST['wpf_stealth_mode'], $_POST['wpf_visibility_mode'] );
$assert(
	array( 2, 1 ) === $sanitized_whitelist,
	'sanitize_whitelisted_users enforces manage_options and auto-preserves current admin (anti-lockout)'
);

// 7. Custom groups sanitization (reserved slugs + non-scalar elements).
$groups = WPPFilter_AdminSettings::sanitize_plugin_groups(
	array(
		array(
			'name'    => 'Active',
			'slug'    => 'active',
			'plugins' => array( 'akismet/akismet.php', 'ghost/ghost.php', array( 'bad' ) ),
		),
		array(
			'name'    => array( 'invalid' ),
			'plugins' => array( 'hello-dolly/hello.php' ),
		),
	)
);
$assert(
	1 === count( $groups )
	&& 'group-active' === $groups[0]['slug']
	&& array( 'akismet/akismet.php' ) === $groups[0]['plugins'],
	'sanitize_plugin_groups guards reserved slugs and invalid plugin entries'
);

// 8. Blacklist vs Whitelist vs Stealth Mode + Locking + Filter hook.
update_option( 'wpf_plugins_to_hide', array( 'akismet/akismet.php' ) );
update_option( 'wpf_filter_mode', 'blacklist' );
$assert( array( 'akismet/akismet.php' ) === WPPFilter_AdminSettings::get_hidden_plugins( 1 ), 'Blacklist mode hides only selected plugins' );

update_option( 'wpf_filter_mode', 'whitelist' );
$whitelist_hidden = WPPFilter_AdminSettings::get_hidden_plugins( 1 );
$assert(
	! in_array( 'akismet/akismet.php', $whitelist_hidden, true )
	&& in_array( 'hello-dolly/hello.php', $whitelist_hidden, true )
	&& in_array( 'woocommerce/woocommerce.php', $whitelist_hidden, true ),
	'Whitelist mode hides all non-whitelisted installed plugins'
);

update_option( 'wpf_filter_mode', 'blacklist' );
update_option( 'wpf_whitelisted_users', array( 1 ) );
update_option( 'wpf_visibility_mode', 'non_whitelisted' );
update_option( 'wpf_stealth_mode', true );
update_option( 'wpf_lock_protected_plugins', true );
$assert( false === WPPFilter_AdminSettings::is_user_restricted( 1 ), 'Primary whitelisted admin is never restricted' );
$assert( true === WPPFilter_AdminSettings::is_user_restricted( 2 ), 'Non-whitelisted secondary admin is restricted under agency policy' );
$assert(
	in_array( WPPFILTER_PLUGIN_BASENAME, WPPFilter_AdminSettings::get_hidden_plugins( 2 ), true )
	&& in_array( 'akismet/akismet.php', WPPFilter_AdminSettings::get_protected_plugins( 2 ), true ),
	'Stealth mode hides WP Plugin Filter and locks protected plugins for restricted users'
);

// 9. Activity log ring buffer + non-autoload + non-scalar protection.
WPPFilter_ActivityLog::clear( false );
WPPFilter_ActivityLog::record( 'invalid_action', 'akismet/akismet.php' );
WPPFilter_ActivityLog::record( array( 'hidden' ), 'akismet/akismet.php' );
$assert( empty( WPPFilter_ActivityLog::get_entries( 100, false ) ), 'Activity log rejects invalid and non-scalar actions' );

for ( $i = 1; $i <= 105; $i++ ) {
	WPPFilter_ActivityLog::record( 'hidden', 'akismet/akismet.php', 'Plugin ' . $i, false );
}
$log_entries = WPPFilter_ActivityLog::get_entries( 200, false );
$assert(
	100 === count( $log_entries )
	&& false === $GLOBALS['wp_test_option_autoloads'][ WPPFilter_ActivityLog::OPTION_NAME ],
	'Activity log caps at 100 entries and stores with autoload=false'
);

// 10. Multisite storage routing.
$GLOBALS['wp_test_is_multisite']     = true;
$GLOBALS['wp_test_is_network_admin'] = true;
WPPFilter_AdminSettings::update_option( 'wpf_filter_mode', 'whitelist' );
$assert(
	'whitelist' === get_site_option( 'wpf_filter_mode' )
	&& 'blacklist' === get_option( 'wpf_filter_mode' ),
	'Multisite Network Admin reads/writes site_option instead of single-site option'
);
$GLOBALS['wp_test_is_multisite']     = false;
$GLOBALS['wp_test_is_network_admin'] = false;

echo "\nTotal passed: {$passed}, failed: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
