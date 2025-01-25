<?php
/**
 * Plugin Name: WP Plugin Filter
 * Description: This plugin allows you to hide selected plugins from the plugins list.
 * Version: 1.2.2
 * Author: Mike Kipruto
 * Author URI: https://kipmyk.co.ke/
 * Text Domain: wp-plugin-filter
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Domain Path: /languages/
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Include necessary files.
require_once plugin_dir_path( __FILE__ ) . 'includes/class-wppfilter-adminsettings.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-wppfilter-settingspage.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-wppfilter-pluginactions.php';

// Initialize the plugin.
new WPPFilter_AdminSettings();

/**
 * Enqueue scripts and styles.
 */
function wppfilter_enqueue_scripts($hook_suffix) {
    // Check if we are on the plugin settings page
    if ( 'settings_page_wp-plugin-filter' !== $hook_suffix ) {
        return;
    }

    wp_enqueue_style( 'wppfilter-style', plugin_dir_url( __FILE__ ) . 'assets/css/style.css' );
    wp_enqueue_script( 'wppfilter-script', plugin_dir_url( __FILE__ ) . 'assets/js/script.js', array( 'jquery' ), false, true );
}
add_action( 'admin_enqueue_scripts', 'wppfilter_enqueue_scripts' );