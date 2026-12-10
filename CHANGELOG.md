# Changelog

All notable changes to **WP Plugin Filter** are documented in this file.

## Unreleased (since 1.4.0)

### Features

- **settings:** add validated JSON export and import with installed-plugin filtering (`3674a2a`)
- **filter:** add Whitelist/Blacklist mode and non-autoloaded Plugin Notes (`46bcdac`)
- **ui:** add About & Support tab and Hide Plugins Menu toggle (Refs: #18, #19) (`ea5465e`)
- **security:** add opt-in Hide Plugins Menu and plugins.php redirect (Refs: #18) (`c6bdc14`)
- **core:** add runtime PHP and WordPress version guard (Refs: #16) (`e03199a`)

### Bug Fixes

- **compat:** harden null-safe string handling for PHP 7.4 through 8.6 (`5cedd9e`)
- **security:** enforce scalar input guards and Multisite menu hooks across sanitizers and handlers (`59f882d`)
- **security:** block AJAX plugin deletion, guard default plugin-editor load, and harden Multisite/JSON sanitizers (`599c018`)

### UX & Code Quality

- **wpcs:** resolve strict WordPress Coding Standards sniffs across all files (`2c64ae6`)

### Documentation

- **readme:** update GitHub README.md for v1.4.0 and remove legacy root screenshots (`86e931e`)
- **assets:** enhance all 5 WordPress.org screenshots with instructional framing and feature callouts (`e167822`)
- **assets:** update all 5 WordPress.org screenshots and captions for v1.4.0 (`08fd301`)

### CI & Maintenance

- upgrade actions/checkout to v5 for Node.js 24 compatibility (`a120cee`)
- **release:** automatically create GitHub Release on version tag push (`dc3c345`)
- **deploy:** pass explicit VERSION input on manual workflow_dispatch runs (`8a13ff1`)

## 1.4.0 (2026-12-09)

### Features

- **settings:** save settings via AJAX without reload and fix empty date_format fallback (`baaddf1`)
- **actions:** redirect to Plugin Filter settings when all plugins are hidden (`71579c1`)
- **ui:** switch settings page to newsletter-style tabbed sidebar layout (`96b9d0f`)
- **audit:** add plugin activity log and filter roles by plugin capabilities (`d485299`)
- **ui:** build responsive settings UI with live search, filter pills, and accessible modals (`f9c58fb`)
- **core:** add visibility rules, stealth mode, plugin locking, groups, and WP-CLI (`7cf80f7`)
- add role-based access control, migrate to dedicated top-level menu, and implement security hardening for plugin actions. (`3c70466`)

### Bug Fixes

- **pcp:** remove site_transient_update_plugins filter for WordPress.org Plugin Check compliance (`a34a577`)
- **activity:** clear activity log via AJAX and strip one-shot notice query params (`9da7b81`)
- **actions:** stay on visible plugins list after hiding and keep active status tab visible (`4a10466`)
- **ui:** rename Clear Selection to Unhide All and save immediately on confirm (`3ea79d5`)
- **ui:** hide inactive preset when no inactive plugins exist and clarify selection labels (`5a1da6c`)

### UX & Code Quality

- **ui:** remove latency timing from Settings saved toast (`1c8baf4`)
- **ui:** remove plugin file slugs from activity log rows (`8d17141`)
- **ui:** hide zero-count pills/badges and match soft-blue primary button style (`d23d050`)
- **ui:** apply Command Center design system with KPI strip and accessible focus rings (`6df92c5`)

### Documentation

- **readme:** optimize WordPress.org listing copy, tags, and FAQs for search SEO (`8b6e415`)
- **readme:** use official WordPress.org section headings only for v1.4.0 (`81d4ad3`)

### CI & Maintenance

- **release:** add WordPress.org assets, .distignore, and GitHub Actions deploy workflow (`79a5feb`)
- **release:** add clean uninstall handler and update readme.txt for v1.4.0 (`07966f7`)

### Other Changes

- Add WPPFilter_AdminSettings class to handle admin settings and plugin actions (`975ed1d`)
- Tested up to: 6.9.4 (`79beee7`)
- 1.3.0 update (`d2f703d`)
- Fixed #27 (`d8744e7`)

## 1.2.7 (2025-01-27)

### Other Changes

- Fixed #24 (`05a0b45`)
- Fixed #24 (`d4b5bd3`)
- Fixed #24 (`04164f2`)
- fixed bug (`f7ae378`)
- fixed bug (`71034cf`)
- fixed bug (`5870a7b`)
- Phase 3: Additional Visual and Functional Enhancements #21 (`c745463`)
- prevent direct access (`0615f00`)
- prevent direct access (`deb354f`)
- prefix on class (`637ab31`)
- Update wp-plugin-filter.php (`4e67ebb`)
- Update wp-plugin-filter.php (`ebfa231`)
- Update wp-plugin-filter.php (`38de9c4`)
- Fixed issue with plugin_action_links method #13 (`3bbbc01`)
- Fixed issue with plugin_action_links method #13 (`8fd2312`)
- Fixed issue #11 (`9322bd3`)
- Tested up to: 6.3.1 (`e001d96`)
- Incorrect Syntax #9 (`d792f30`)
- fixed issue #7 (`286289e`)
- fixed issue #7 (`7b2f702`)
- tested issue #2 & #5 (`e3d504b`)
- added the translation text_domain (`27dfcd5`)
- Added License (`e4f1234`)
- fixed typo (`2d86f33`)
- Updated readmex.txt (`8197f5f`)
- added readmex.text (`80f4fdd`)
- updated the settings screencapture (`e909561`)
- fixed issue #3 (`22b436c`)
- Updated README.md (`538941d`)
- added screenshoots (`a53cb0c`)
- MVP for WP Plugin Filter (`0d96adf`)
- WP Plugin Filter init (`9165bfd`)
