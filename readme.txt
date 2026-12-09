=== WP Plugin Filter ===
Contributors: mikekipruto
Tags: hide plugins, plugin manager, plugin organizer, white label, admin
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hide plugins from the WordPress admin list, organize plugins into custom tabs, lock critical plugins for clients, and track plugin activity.

== Description ==

Need to **hide plugins from the WordPress Plugins list**, organize a large plugin stack into custom tabs, or prevent clients from accidentally deactivating essential plugins?

**WP Plugin Filter** is a lightweight, zero-bloat WordPress plugin manager built for site administrators, agencies, and freelancers. Hidden plugins stay active and functional in the background—they are simply kept out of sight from visual clutter or restricted users.

= Built For =

* **Agencies & Freelancers:** Hand off clean WordPress dashboards to clients by hiding internal utility plugins (caching, security, SEO, ACF, or WP Plugin Filter itself) even from other Administrators.
* **Sites with Many Plugins:** Group 30–100+ installed plugins into custom tabs on the Plugins screen (e.g., *SEO*, *Security*, *WooCommerce*, *Custom*).
* **Multi-Admin & Multisite Teams:** Track who installed, updated, activated, deactivated, deleted, or hid any plugin with a built-in, zero-bloat Activity Log.

= Key Features =

* **Hide Selected Plugins:** Hide plugins individually via row actions, in bulk, or from the tabbed settings page without deactivating them.
* **Custom Plugin Tabs / Groups:** Create your own custom filter tabs right on `plugins.php` to organize large plugin lists.
* **Role- & User-Based Visibility:** Hide selected plugins globally, for specific plugin-capable roles, or for all non-whitelisted users (including other Administrators on client sites).
* **Opt-In Stealth Mode:** Optionally hide WP Plugin Filter itself, its sidebar menu, and the Hidden tab from restricted users—protected by an automatic anti-lockout guard and a `wp-config.php` emergency bypass constant (`WPPF_DISABLE_HIDE`).
* **Opt-In Plugin Locking:** Block deactivation, deletion, and plugin file editing of hidden plugins for restricted users across row links, bulk actions, and direct URLs.
* **Opt-In Update Badge Hiding:** Visually subtract hidden plugin update counts from the admin sidebar badge for restricted users without disabling real WordPress update checks or auto-updates, while showing an update indicator on the Hidden tab for authorized admins.
* **Plugin Activity & Revision Log:** Non-autoloaded audit trail of the last 100 plugin installs, updates, activations, deactivations, deletions, and hide/unhide actions with user attribution and instant AJAX Clear Log.
* **Fast, Clean Settings UI:** Tabbed sidebar layout with AJAX Save Settings (no page reload), live search, status filter pills, one-click Unhide All, optional submenu placement under **Plugins → Plugin Filter**, and assets loaded exclusively on the settings page.
* **Multisite Network Admin & WP-CLI:** Full Network Admin support plus `wp plugin-filter list`, `hide`, `unhide`, `reset`, and `log` commands.
* **Developer Hooks & Clean Uninstall:** Extend behavior via `wppfilter_hidden_plugins`, `wppfilter_user_has_access`, `wppfilter_user_is_restricted`, and `wppfilter_protected_plugins`, with full option cleanup on uninstall.

= WP-CLI Commands =

`wp plugin-filter list [--network] [--format=table|json|csv|yaml]`
`wp plugin-filter hide <plugin-slug> [--network]`
`wp plugin-filter unhide <plugin-slug> [--network]`
`wp plugin-filter reset [--network] [--yes]`
`wp plugin-filter log [--limit=25] [--network]`

= Support & Documentation =

Read the [Documentation](https://mike.co.ke/wordpress-category/wp-plugin-filter/) for setup guides and developer hooks, or open a thread in the [WordPress.org Support Forum](https://wordpress.org/support/plugin/wp-plugin-filter/#new-topic-0).

== Installation ==

1. Upload the `wp-plugin-filter` folder to `/wp-content/plugins/`, or install **WP Plugin Filter** directly from **Plugins → Add New**.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Open **Plugin Filter** in the admin sidebar (or **Plugins → Plugin Filter** if submenu placement is enabled) to hide plugins, create custom plugin tabs, configure client handoff rules, or inspect the Activity Log.

== Frequently Asked Questions ==

= Can I still use hidden plugins after hiding them? =

Yes. Hiding a plugin only removes it from the Plugins list view—it stays active and continues running normally.

= How can I hide plugins from other Administrators on a client site? =

Open **Plugin Filter → Access & Security**, select your account under **Whitelisted Primary Administrators**, and set **Who Should Hidden Plugins Be Hidden From?** to **Non-Whitelisted Users Only**. You can also enable **Stealth Mode** and **Lock / Protect Hidden Plugins** for full client handoff protection.

= How can I unhide a plugin that I previously hid? =

There are four ways to unhide a plugin:
1. Click the **Hidden** tab on the Plugins screen and click **Unhide** on the plugin row.
2. Select plugins under the **Hidden** tab and apply the **Unhide** bulk action.
3. Open **Plugin Filter → Hidden Plugins**, uncheck the plugin(s), and click **Save Settings** (or click **Unhide All**).
4. Run `wp plugin-filter unhide <plugin-slug>` via WP-CLI.

= What if I lock myself out when using Stealth Mode? =

WP Plugin Filter automatically keeps your account in **Whitelisted Primary Administrators** when enabling Stealth Mode or user-based restrictions. As an emergency override, add this line to `wp-config.php` to immediately suspend all hiding, stealth, and lock rules:

`define( 'WPPF_DISABLE_HIDE', true );`

= Does "Hide Update Badges" disable WordPress updates? =

No. It only hides the visual sidebar update badge and inline update row for restricted users. Real WordPress update checks and automatic updates continue normally, and authorized administrators still see an update count badge on the **Hidden** tab.

= Who can configure WP Plugin Filter settings? =

Administrators (`manage_options`) have access by default. Under **Access & Security**, you can delegate plugin-hiding access to other roles that hold real plugin management capabilities (`activate_plugins`, `install_plugins`, `edit_plugins`, `update_plugins`, or `delete_plugins`), while security settings remain restricted to Administrators.

= Will this plugin slow down my website? =

No. WP Plugin Filter has zero frontend overhead—its CSS and JS load exclusively on the Plugin Filter admin settings page, and the Activity Log option is stored with `autoload = false`.

== Screenshots ==

1. Hidden Plugins tab with live search, status filter pills, version badges, and one-click Unhide All.
2. Custom Tabs tab for organizing large plugin lists into custom groups on the Plugins screen.
3. Display & Menu tab to configure Hidden tab position, admin menu placement, and unused status links.
4. Access & Security tab with role/user visibility, whitelisted primary admins, Stealth Mode, and plugin locking.
5. Plugin Activity & Revision Log tracking plugin installs, activations, deactivations, deletions, and visibility changes.

== Changelog ==

= 1.4.0 - 2026-12-09 =
* New Feature: Role- and user-based visibility rules (hide globally, for specific plugin-capable roles, or for all non-whitelisted users including other Administrators).
* New Feature: Opt-in Stealth Mode with automatic anti-lockout guard and `WPPF_DISABLE_HIDE` emergency `wp-config.php` bypass.
* New Feature: Opt-in Lock / Protect Hidden Plugins (blocks deactivation, deletion, and plugin editing for restricted users across row links, bulk actions, and direct URLs).
* New Feature: Opt-in Hide Update Badges for restricted users (WordPress.org Plugin Check compliant), plus an update count indicator on the Hidden tab for authorized admins.
* New Feature: Custom Plugin Tabs / Groups on the Plugins screen.
* New Feature: Plugin Activity & Revision Log tracking who installed, updated, activated, deactivated, deleted, hid, or unhid plugins (capped non-autoloaded option + AJAX Clear Log + `wp plugin-filter log` WP-CLI command).
* New Feature: Tabbed sidebar settings UI with AJAX Save Settings, live search, status filter pills, Unhide All, accessible in-app confirmation modals, and optional submenu placement under Plugins.
* New Feature: Full Multisite Network Admin support and WP-CLI commands (`wp plugin-filter list|hide|unhide|reset|log`).
* New Feature: Developer filter hooks (`wppfilter_hidden_plugins`, `wppfilter_user_has_access`, `wppfilter_user_is_restricted`, `wppfilter_protected_plugins`) and clean `uninstall.php`.
* Security: Filtered Access & Role Control to only list roles with real plugin management capabilities.
* Bug Fix: Intersect hidden plugins with installed plugins so deleted plugins never skew Visible/Hidden tab counts.
* Bug Fix: Fixed `option_page_capability` and row/bulk action authorization so delegated roles can save settings and hide/unhide plugins without permission errors.
* Bug Fix: Stay on the Visible plugins list after hiding a plugin, and redirect to Plugin Filter settings when all installed plugins are hidden.
* Bug Fix: Fixed `readme.txt` section and changelog heading formatting so WordPress.org renders the Description and Changelog tabs cleanly.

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
Major update adding role/user visibility rules, opt-in Stealth Mode, plugin locking, custom plugin groups, Plugin Activity Log, AJAX Save Settings, Multisite Network Admin support, WP-CLI commands, and WordPress 7.2 / PHP 8.6 compatibility.

= 1.0.0 =
Initial release of WP Plugin Filter.
