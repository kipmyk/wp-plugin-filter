=== WP Plugin Filter ===
Contributors: mikekipruto
Tags: filter, hide, admin, management
Requires at least: 6.3
Tested up to: 6.9.4
Requires PHP: 7.0
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WP Plugin Filter lets you easily hide unnecessary plugins from the WordPress admin dashboard, streamlining plugin management.

== Description ==

WP Plugin Filter is a simple and lightweight WordPress plugin that allows you to hide specific plugins from the plugin list in the WordPress admin dashboard. This can be useful if you have plugins that are intended for internal use only or plugins that don't require user interaction.

Once activated, WP Plugin Filter provides an easy-to-use interface where you can select which plugins you want to hide. The selected plugins will no longer appear in the plugin list, making it easier to manage your installed plugins.

== Features ==

- Hide selected plugins from the WordPress plugin list.
- Easy-to-use interface for managing hidden plugins.
- Lightweight and optimized for performance.
- Does not affect the functionality of the hidden plugins, they remain active and functional.

== Installation ==

1. Upload the `wp-plugin-filter` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Once you are logged in, go to Settings > WP PluginFilter. From there, you can select individual plugins to hide or use the "Toggle All" option to select all plugins and then save the changes.

== Support & Documentation: == 

You can check out our [Documentation](https://mike.co.ke/wordpress-category/wp-plugin-filter/) to get started with WP Plugin Filter and explore how to use it effectively. If you encounter any issues or need help, visit the [Support Forum](https://wordpress.org/support/plugin/wp-plugin-filter/#new-topic-0) to post your query or read through existing topics for solutions.

== Frequently Asked Questions ==

= Can I still use the hidden plugins after hiding them? =

Yes, hiding the plugins from the plugin list does not deactivate or uninstall them. The hidden plugins will continue to function as usual; they are just not visible in the plugins list.

= How can I unhide a plugin that I previously hidden? =

To unhide a plugin, go to 'WP Plugin Filter' in the 'Settings' menu, uncheck the corresponding plugin, and click the "Save Changes" button.

= Will this plugin affect the performance of my website? =

No, this plugin is lightweight and designed to have minimal impact on your website's performance. It only hides plugins from the plugin list without interfering with their functionality.

== Screenshots ==

1. Screenshot of WP Plugin Filter in action.
   ![Screenshot](https://example.com/wp-content/plugins/wp-plugin-filter/assets/screenshot.png)

== Changelog ==

== 1.3.0 - 2025-01-30 ==

* Improved hide logic in plugins
* Improved How All and Visible is displayed


= 1.2.9 - 2025-01-27 =
* Fixed some styling issues
* Improvement: Fixed typos in plugin status labels

= 1.2.8 - 2025-01-27 =

* Improvement: Fixed text from "Hidden Tab Position" to "Hidden Group Position."
* Improvement: Adjusted line spacing for consistency in plugin status lists.
* Improvement: Made the "Hide Plugin Status Group" list non-scrollable for better usability.
* Bug Fix: Resolved issue where the "Recently Active" group disappears when clicking the "Hidden" group.
* Bug Fix: Corrected "All" group count and behavior when switching between groups.

= 1.2.7 - 2025-01-27 =
* Added the option to toggle select all

= 1.2.6 - 2025-01-26 =
* Improve the Plugins Status Select, and added the option hide autocomplete Enabled

= 1.2.5 - 2025-01-25 =
* Bug Fix: Ensured that the "Hidden" tab position setting is respected on the plugins page. The "Hidden" tab is now correctly inserted after the "Active" tab or the "Auto-Update Disabled" tab based on the user's selection.

= 1.2.4 - 2025-01-26 =
* New Feature: Introduced the ability to choose the position of the "Hidden" tab in the plugin status links on the plugins page. The position can be set to "After Active" or "Default Position" through the settings page.
* New Feature: Added the "Hide Unused Plugin Status" setting to hide specific plugin status links from the plugins list.
* Enhanced the settings page to include the new options for managing the "Hidden" tab position and hiding unused plugin status links.

= 1.2.3 - 2025-01-25 =
* Fixed some typos
* Improved code formatting

= 1.2.0 - 2025-01-25 =
* Added functionality to hide selected plugins from the plugins list.
* Added settings page to manage hidden plugins.
* Included options to toggle the selection of all plugins.
* Ensured that only the user who hides the plugins can see them.
* Added support for multisite environments with appropriate settings link.
* Implemented translation support with text domain wp-plugin-filter.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release of WP Plugin Filter.

== License ==

WP Plugin Filter is licensed under the GPLv2 or later.

License URI: https://www.gnu.org/licenses/gpl-2.0.html
