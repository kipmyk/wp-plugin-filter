![WP Plugin Filter Banner](.wordpress-org/banner-1544x500.png)

# WP Plugin Filter

[![WordPress.org](https://img.shields.io/wordpress/plugin/v/wp-plugin-filter)](https://wordpress.org/plugins/wp-plugin-filter/)
[![Tested up to WordPress 7.2](https://img.shields.io/badge/WordPress-6.3%20%E2%80%93%207.2-2563eb.svg)](https://wordpress.org/plugins/wp-plugin-filter/)
[![PHP 7.4 - 8.6](https://img.shields.io/badge/PHP-7.4%20%E2%80%93%208.6-0f172a.svg)](https://www.php.net/)
[![License: GPLv2 or later](https://img.shields.io/badge/License-GPLv2%2B-047857.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

**Hide plugins from the WordPress admin list, organize plugins into custom tabs, lock critical plugins for clients, and track plugin activity—with zero frontend overhead.**

Hidden plugins stay fully active and functional in the background; they are simply removed from visual clutter or restricted users on `plugins.php`.

---

## Key Features (v1.4.0)

* **Hide Selected Plugins:** Hide plugins individually via row actions, in bulk, or from the tabbed settings UI without deactivating them.
* **Custom Plugin Tabs / Groups:** Organize large plugin stacks into custom filter tabs right on `plugins.php` (e.g., *SEO*, *Security*, *WooCommerce*).
* **Role- & User-Based Visibility:** Hide plugins globally, for specific plugin-capable roles, or for all non-whitelisted users (including other Administrators on client sites).
* **Opt-In Stealth Mode:** Hide WP Plugin Filter itself, its sidebar menu, and the Hidden tab from restricted users—with a built-in anti-lockout guard and `wp-config.php` emergency bypass.
* **Opt-In Plugin Locking:** Block deactivation, deletion, and plugin file editing of hidden plugins for restricted users across row links, bulk actions, and direct URLs.
* **Opt-In Update Badge Hiding:** Visually subtract hidden plugin update counts from the admin sidebar badge for restricted users without disabling real WordPress update checks or auto-updates, while showing an update indicator on the Hidden tab for authorized admins.
* **Plugin Activity & Revision Log:** Lightweight, non-autoloaded audit trail (`wpf_activity_log`) of the latest 100 plugin installs, updates, activations, deactivations, deletions, and hide/unhide actions with user attribution and instant AJAX Clear Log.
* **Zero-Bloat Tabbed Settings UI:** Pure Vanilla CSS & ES6+ (no jQuery, no external CDNs) with AJAX Save Settings, live search, status filter pills, optional submenu placement under **Plugins → Plugin Filter**, and assets loaded exclusively on the settings page.
* **Multisite Network Admin & WP-CLI:** Full Network Admin support plus `wp plugin-filter` commands.

---

## Screenshots

### 1. Hidden Plugins
![Hidden Plugins](.wordpress-org/screenshot-1.png)

### 2. Custom Tabs
![Custom Tabs](.wordpress-org/screenshot-2.png)

### 3. Display & Menu
![Display and Menu](.wordpress-org/screenshot-3.png)

### 4. Access & Security
![Access and Security](.wordpress-org/screenshot-4.png)

### 5. Plugin Activity & Revision Log
![Activity Log](.wordpress-org/screenshot-5.png)

---

## Emergency Bypass

If you ever need to temporarily suspend all hiding, stealth, and plugin-locking rules, add this line to `wp-config.php`:

```php
define( 'WPPF_DISABLE_HIDE', true );
```

## WP-CLI Commands

```bash
wp plugin-filter list [--network] [--format=table|json|csv|yaml]
wp plugin-filter hide <plugin-slug> [--network]
wp plugin-filter unhide <plugin-slug> [--network]
wp plugin-filter reset [--network] [--yes]
wp plugin-filter log [--limit=25] [--network]
```

## Developer Hooks

* `wppfilter_hidden_plugins` — Filter the list of hidden plugin basenames for a user (`$plugins, $user_id`).
* `wppfilter_user_has_access` — Filter whether a user can manage plugin filter settings (`$has_access, $user_id`).
* `wppfilter_user_is_restricted` — Filter whether stealth, locking, and update-badge hiding apply to a user (`$restricted, $user_id`).
* `wppfilter_protected_plugins` — Filter the list of locked plugins for a restricted user (`$protected, $user_id`).

---

## Links

* [WordPress.org Plugin Page](https://wordpress.org/plugins/wp-plugin-filter/)
* [Documentation](https://mike.co.ke/wordpress-category/wp-plugin-filter/)
* [Support Forum](https://wordpress.org/support/plugin/wp-plugin-filter/)

## License

Licensed under the [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
