=== WP Plugin Filter ===
Contributors: mikekipruto
Tags: filter, hide, admin, management, agency
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hide selected plugins from the WordPress admin plugins list, organize plugins into custom tabs, and harden agency/client handoffs.

== Description ==

WP Plugin Filter is a lightweight, zero-bloat WordPress plugin that lets you hide specific plugins from the Plugins list, organize large plugin lists into custom tabs, and configure role- and user-based visibility rules for clean client handoffs.

Hidden plugins remain fully active and functional—they are simply tucked away from visual clutter or restricted users.

== Features ==

* **Hide Selected Plugins:** Hide internal or utility plugins from the main Plugins list while keeping them active.
* **Custom Plugin Tabs / Groups:** Organize plugins into your own custom tabs on the Plugins screen (e.g., SEO, Security, WooCommerce).
* **Role- & User-Based Visibility:** Hide selected plugins globally, only for specific user roles, or for all non-whitelisted users (including other Administrators on client sites).
* **Opt-In Stealth Mode:** Optionally hide WP Plugin Filter itself, its admin menu, and the Hidden tab from restricted users (with an automatic anti-lockout guard).
* **Opt-In Plugin Locking:** Prevent restricted users from deactivating, deleting, or editing protected plugins—including bulk actions and direct URL requests.
* **Opt-In Update Badge Filtering:** Visually hide update nags for hidden plugins from restricted users without disabling real WordPress update checks, while showing an update count indicator on the Hidden tab for authorized admins.
* **Plugin Activity & Revision Log:** Lightweight, non-autoloaded audit trail of the last 100 plugin installs, updates, activations, deactivations, deletions, and hide/unhide actions with user attribution (also available via `wp plugin-filter log`).
* **Tabbed Command Center UI:** Clean sidebar navigation (Hidden Plugins, Custom Tabs, Display & Menu, Access & Security, Activity Log) with assets loaded exclusively on the plugin settings page.
* **Multisite Network Admin & WP-CLI Support:** Full Network Admin support plus `wp plugin-filter list`, `hide`, `unhide`, `reset`, and `log` commands.
* **Developer Friendly:** Clean extension hooks (`wppfilter_hidden_plugins`, `wppfilter_user_has_access`, `wppfilter_user_is_restricted`, `wppfilter_protected_plugins`) and clean uninstall.

== Installation ==

1. Upload the `wp-plugin-filter` folder to the `/wp-content/plugins/` directory, or install directly from **Plugins → Add New**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Plugin Filter** in the admin dashboard sidebar (or **Plugins → Plugin Filter** if submenu placement is enabled) to select plugins to hide, create custom plugin groups, and configure visibility or agency handoff rules.

== Support & Documentation ==

Visit the [Documentation](https://mike.co.ke/wordpress-category/wp-plugin-filter/) for setup guides and developer hooks. If you encounter any issues or need help, post in the [Support Forum](https://wordpress.org/support/plugin/wp-plugin-filter/#new-topic-0).

== Frequently Asked Questions ==

= Can I still use the hidden plugins after hiding them? =

Yes. Hiding plugins from the plugins list does not deactivate or uninstall them. They continue running normally.

= How can I unhide a plugin that I previously hid? =

There are four ways to unhide a plugin:
1. Click the **Hidden** tab on the Plugins list page and click the **Unhide** row action link.
2. Select plugins under the **Hidden** tab and apply the **Unhide** bulk action.
3. Open **Plugin Filter** settings, uncheck the plugin(s), and click **Save Settings**.
4. Run `wp plugin-filter unhide <plugin-slug>` via WP-CLI.

= What if I lock myself out when using Stealth Mode? =

WP Plugin Filter includes a built-in anti-lockout guard that automatically keeps your account in **Whitelisted Primary Administrators** when enabling Stealth Mode or user-based restrictions. As an additional emergency override, you can add the following line to `wp-config.php` to immediately suspend all hiding, stealth, and lock rules:

`define( 'WPPF_DISABLE_HIDE', true );`

= Does "Hide Update Badges" disable WordPress updates? =

No. It only filters the visual update badge for restricted users. Real WordPress update checks and automatic updates continue to run normally, and authorized administrators still see an update count badge on the **Hidden** tab.

= Who has access to configure WP Plugin Filter settings? =

Administrators (`manage_options`) have access by default. You can delegate plugin-hiding access to additional roles under **Access & Role Control** while keeping security and hardening settings restricted to Administrators (or your Whitelisted Primary Administrators).

== Screenshots ==

1. WP Plugin Filter settings page with live search, status filter pills, custom plugin groups, and agency handoff controls.
2. Plugins list displaying the Visible tab, Hidden tab with update indicator, and custom plugin group tabs.

== Changelog ==

= 1.4.0 =
* New Feature: Role- and user-based visibility rules (hide globally, for specific roles, or for all non-whitelisted users including other Administrators).
* New Feature: Opt-in Stealth Mode with automatic anti-lockout guard and `WPPF_DISABLE_HIDE` emergency `wp-config.php` bypass.
* New Feature: Opt-in Lock / Protect Hidden Plugins (blocks deactivation, deletion, and plugin editing for restricted users across row links, bulk actions, and direct URLs).
* New Feature: Opt-in Hide Update Badges for restricted users, plus an update count indicator on the Hidden tab for authorized admins.
* New Feature: Custom Plugin Tabs / Groups on the Plugins screen.
* New Feature: Full Multisite Network Admin support and WP-CLI commands (`wp plugin-filter list|hide|unhide|reset`).
* New Feature: Plugin Activity & Revision Log tracking who installed, updated, activated, deactivated, deleted, hid, or unhid plugins (non-autoloaded ring buffer + `wp plugin-filter log` WP-CLI command).
* New Feature: Tabbed Command Center sidebar layout (Hidden Plugins, Custom Tabs, Display & Menu, Access & Security, Activity Log) with assets scoped strictly to the plugin settings page.
* Security: Filtered Access & Role Control and visibility role selectors to only show roles with real plugin management capabilities (`activate_plugins`, `install_plugins`, `edit_plugins`, `update_plugins`, or `delete_plugins`).
* New Feature: Developer filter hooks (`wppfilter_hidden_plugins`, `wppfilter_user_has_access`, `wppfilter_user_is_restricted`, `wppfilter_protected_plugins`) and clean `uninstall.php`.
* Bug Fix: Intersect hidden plugins with installed plugins so deleted plugins never skew Visible/Hidden tab counts.
* Bug Fix: Fixed `option_page_capability` and row/bulk action authorization so delegated roles in Access & Role Control can save settings and hide/unhide plugins without permission errors.
* Bug Fix: Use `network_admin_url()` in Network Admin redirects and action links.
* Bug Fix: Fixed changelog heading formatting and removed placeholder screenshot URL in `readme.txt`.

= 1.3.1 - 2026-06-20 =
* New Feature: Added Access & Role Control settings to restrict plugin filter configuration to specific user roles.
* Improvement: Moved settings page to a dedicated top-level admin menu positioned after Plugins.
* Security: Added capability and role checks to hide/unhide and bulk action endpoints.
* Bug Fix: Fixed undefined variable causing the "Visible" tab to show incorrectly.
* Bug Fix: Fixed enqueued assets versioning and removed discouraged translation load.
* Bug Fix: Cleaned up duplicate admin settings files and removed hidden OS files.

= 1.3.0 - 2025-01-30 =
* Improved hide logic in plugins.
* Improved how All and Visible are displayed.

= 1.2.9 - 2025-01-27 =
* Fixed some styling issues.
* Improvement: Fixed typos in plugin status labels.

= 1.2.8 - 2025-01-27 =
* Improvement: Fixed text from "Hidden Tab Position" to "Hidden Group Position."
* Improvement: Adjusted line spacing for consistency in plugin status lists.
* Improvement: Made the "Hide Plugin Status Group" list non-scrollable for better usability.
* Bug Fix: Resolved issue where the "Recently Active" group disappears when clicking the "Hidden" group.
* Bug Fix: Corrected "All" group count and behavior when switching between groups.

= 1.2.7 - 2025-01-27 =
* Added the option to toggle select all.

= 1.2.6 - 2025-01-26 =
* Improved the Plugins Status Select and added the option to hide Auto-updates Enabled.

= 1.2.5 - 2025-01-25 =
* Bug Fix: Ensured that the "Hidden" tab position setting is respected on the plugins page.

= 1.2.4 - 2025-01-26 =
* New Feature: Introduced the ability to choose the position of the "Hidden" tab in the plugin status links on the plugins page.
* New Feature: Added the "Hide Unused Plugin Status" setting to hide specific plugin status links from the plugins list.

= 1.2.3 - 2025-01-25 =
* Fixed some typos.
* Improved code formatting.

= 1.2.0 - 2025-01-25 =
* Added functionality to hide selected plugins from the plugins list.
* Added settings page to manage hidden plugins.
* Included options to toggle the selection of all plugins.
* Added support for multisite environments with appropriate settings link.
* Implemented translation support with text domain wp-plugin-filter.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.4.0 =
Major update adding role/user visibility rules, opt-in Stealth Mode, plugin locking, custom plugin groups, Multisite Network Admin support, WP-CLI commands, and bug fixes for delegated role saving and hidden counts.

= 1.0.0 =
Initial release of WP Plugin Filter.

== License ==

WP Plugin Filter is licensed under the GPLv2 or later.

License URI: https://www.gnu.org/licenses/gpl-2.0.html
