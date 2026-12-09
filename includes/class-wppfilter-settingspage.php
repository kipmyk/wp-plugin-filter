<?php
/**
 * Class WPPFilter_SettingsPage
 *
 * Renders the tabbed, responsive WP Plugin Filter Command Center settings page.
 *
 * @package WPPluginFilter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WPPFilter_SettingsPage' ) ) {
	/**
	 * Class WPPFilter_SettingsPage
	 */
	class WPPFilter_SettingsPage {

		/**
		 * Render the settings page.
		 */
		public static function render_settings_page() {
			if ( ! WPPFilter_AdminSettings::current_user_has_access() ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wp-plugin-filter' ), 403 );
			}

			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$is_network          = WPPFilter_AdminSettings::is_network_mode();
			$can_manage_security = WPPFilter_AdminSettings::can_manage_security_settings();
			$plugins             = get_plugins();
			$active_plugins      = $is_network
				? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) )
				: (array) get_option( 'active_plugins', array() );

			$plugins_to_hide     = (array) WPPFilter_AdminSettings::get_option( 'wpf_plugins_to_hide', array() );
			$plugins_to_hide     = array_values( array_intersect( $plugins_to_hide, array_keys( $plugins ) ) );
			$filter_mode         = WPPFilter_AdminSettings::get_filter_mode();
			$plugin_notes        = WPPFilter_AdminSettings::get_plugin_notes();
			$effective_hidden    = ( 'whitelist' === $filter_mode )
				? array_values( array_diff( array_keys( $plugins ), $plugins_to_hide ) )
				: $plugins_to_hide;
			$all_selected        = ! empty( $plugins ) && count( $plugins_to_hide ) === count( $plugins );
			$hide_unused_folders = (array) WPPFilter_AdminSettings::get_option( 'wpf_hide_unused_plugin_status', array() );
			$hidden_tab_position = (string) WPPFilter_AdminSettings::get_option( 'wpf_hidden_tab_position', 'after_active' );
			$menu_position       = (string) WPPFilter_AdminSettings::get_option( 'wpf_menu_position', 'top_level' );
			$plugin_groups       = WPPFilter_AdminSettings::get_plugin_groups();

			$visibility_mode    = (string) WPPFilter_AdminSettings::get_option( 'wpf_visibility_mode', 'all' );
			$hidden_for_roles   = (array) WPPFilter_AdminSettings::get_option( 'wpf_hidden_for_roles', array() );
			$whitelisted_users  = WPPFilter_AdminSettings::get_whitelisted_users();
			$stealth_mode       = (bool) WPPFilter_AdminSettings::get_option( 'wpf_stealth_mode', false );
			$lock_protected     = (bool) WPPFilter_AdminSettings::get_option( 'wpf_lock_protected_plugins', false );
			$hide_update_badges = (bool) WPPFilter_AdminSettings::get_option( 'wpf_hide_update_badges', false );
			$hide_plugins_menu  = (bool) WPPFilter_AdminSettings::get_option( 'wpf_hide_plugins_menu', false );
			$activity_entries   = $can_manage_security ? WPPFilter_ActivityLog::get_entries( 100 ) : array();

			$active_count   = 0;
			$inactive_count = 0;
			foreach ( array_keys( $plugins ) as $plugin_file ) {
				if ( in_array( $plugin_file, $active_plugins, true ) ) {
					++$active_count;
				} else {
					++$inactive_count;
				}
			}

			$form_action = $is_network
				? network_admin_url( 'edit.php?action=wpf_save_network_settings' )
				: admin_url( 'options.php' );

			$clear_log_action = $is_network
				? network_admin_url( 'edit.php?action=wpf_clear_activity_log' )
				: admin_url( 'admin-post.php' );

			$total_plugins  = count( $plugins );
			$hidden_count   = count( $effective_hidden );
			$visible_count  = max( 0, $total_plugins - $hidden_count );
			$groups_count   = count( $plugin_groups );
			$notes_count    = count( $plugin_notes );
			$hardening_tags = array();
			if ( $stealth_mode ) {
				$hardening_tags[] = __( 'Stealth', 'wp-plugin-filter' );
			}
			if ( $lock_protected ) {
				$hardening_tags[] = __( 'Locked', 'wp-plugin-filter' );
			}
			if ( $hide_plugins_menu ) {
				$hardening_tags[] = __( 'Menu Hidden', 'wp-plugin-filter' );
			}
			if ( $hide_update_badges ) {
				$hardening_tags[] = __( 'Quiet Updates', 'wp-plugin-filter' );
			}
			$hardening_label = ! empty( $hardening_tags )
				? implode( ' · ', $hardening_tags )
				: __( 'Standard', 'wp-plugin-filter' );
			?>
			<div class="wrap wpf-settings-wrap">
				<header class="wpf-topbar">
					<div class="wpf-topbar-title">
						<h1 id="wpf-active-view-title">
							<?php echo esc_html__( 'Hidden Plugins', 'wp-plugin-filter' ); ?>
						</h1>
						<p id="wpf-active-view-subtitle" class="wpf-subtitle">
							<?php echo esc_html__( 'Select plugins to hide from the Plugins list while keeping them active and functional.', 'wp-plugin-filter' ); ?>
						</p>
					</div>
					<div class="wpf-topbar-meta">
						<?php if ( $total_plugins > 0 ) : ?>
							<span class="wpf-meta-pill">
								<span class="wpf-dot is-green" aria-hidden="true"></span>
								<span><?php echo esc_html__( 'Installed:', 'wp-plugin-filter' ); ?></span>
								<strong class="wpf-mono"><?php echo esc_html( (string) $total_plugins ); ?></strong>
							</span>
						<?php endif; ?>
						<span class="wpf-meta-pill" id="wpf-pill-hidden-meta" <?php echo ( 0 === $hidden_count ) ? 'hidden' : ''; ?>>
							<span class="wpf-dot is-slate" aria-hidden="true"></span>
							<span><?php echo esc_html__( 'Hidden:', 'wp-plugin-filter' ); ?></span>
							<strong class="wpf-mono" id="wpf-kpi-hidden"><?php echo esc_html( (string) $hidden_count ); ?></strong>
						</span>
						<span class="wpf-meta-pill" id="wpf-pill-groups-meta" <?php echo ( 0 === $groups_count ) ? 'hidden' : ''; ?>>
							<span><?php echo esc_html__( 'Tabs:', 'wp-plugin-filter' ); ?></span>
							<strong class="wpf-mono" id="wpf-kpi-groups"><?php echo esc_html( (string) $groups_count ); ?></strong>
						</span>
						<span class="wpf-meta-pill <?php echo ! empty( $hardening_tags ) ? 'is-hardened' : ''; ?>" id="wpf-pill-hardening-meta">
							<span class="wpf-dot <?php echo ! empty( $hardening_tags ) ? 'is-green' : 'is-slate'; ?>" id="wpf-pill-hardening-dot" aria-hidden="true"></span>
							<strong id="wpf-pill-hardening-label"><?php echo esc_html( $hardening_label ); ?></strong>
						</span>
						<a class="wpf-btn wpf-btn-secondary wpf-touch-btn" href="<?php echo esc_url( WPPFilter_AdminSettings::get_plugins_page_url() ); ?>">
							<?php echo esc_html__( 'Plugins List', 'wp-plugin-filter' ); ?>
						</a>
						<button type="submit" form="wpf-settings-form" class="wpf-btn wpf-btn-primary wpf-touch-btn">
							<svg aria-hidden="true" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
							<span><?php echo esc_html__( 'Save Settings', 'wp-plugin-filter' ); ?></span>
						</button>
					</div>
				</header>

				<?php
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( isset( $_GET['wpf_all_hidden'] ) && '1' === sanitize_key( wp_unslash( $_GET['wpf_all_hidden'] ) ) ) {
					echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'All installed plugins are now hidden. You can manage or unhide them here.', 'wp-plugin-filter' ) . '</p></div>';
				}

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( isset( $_GET['wpf_log_cleared'] ) && '1' === sanitize_key( wp_unslash( $_GET['wpf_log_cleared'] ) ) ) {
					echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Plugin activity log cleared.', 'wp-plugin-filter' ) . '</p></div>';
				}

				if ( $is_network ) {
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended
					if ( isset( $_GET['wpf_updated'] ) && '1' === sanitize_key( wp_unslash( $_GET['wpf_updated'] ) ) ) {
						echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Network plugin filter settings saved.', 'wp-plugin-filter' ) . '</p></div>';
					}
				} else {
					settings_errors( 'wpf_custom_plugin_filter_group' );
				}
				?>

				<div id="wpf-status-toast" class="wpf-status-toast" role="status" aria-live="polite" hidden></div>

				<!-- Two-Column Command Center Shell (Sidebar + Main Panel) -->
				<div class="wpf-app-shell">
					<aside class="wpf-sidebar" aria-label="<?php echo esc_attr__( 'WP Plugin Filter navigation', 'wp-plugin-filter' ); ?>">
						<div class="wpf-nav-tabs" role="tablist" aria-orientation="vertical">
							<div class="wpf-nav-group-label"><?php echo esc_html__( 'Plugins & Tabs', 'wp-plugin-filter' ); ?></div>
							<button
								type="button"
								role="tab"
								id="wpf-tab-btn-plugins"
								class="wpf-nav-tab is-active"
								aria-selected="true"
								aria-controls="wpf-panel-plugins"
								data-tab="plugins"
								data-title="<?php echo esc_attr__( 'Hidden Plugins', 'wp-plugin-filter' ); ?>"
								data-subtitle="<?php echo esc_attr__( 'Select plugins to hide from the Plugins list while keeping them active and functional.', 'wp-plugin-filter' ); ?>"
							>
								<svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
								<span><?php echo esc_html__( 'Hidden Plugins', 'wp-plugin-filter' ); ?></span>
							</button>
							<button
								type="button"
								role="tab"
								id="wpf-tab-btn-groups"
								class="wpf-nav-tab"
								aria-selected="false"
								aria-controls="wpf-panel-groups"
								data-tab="groups"
								data-title="<?php echo esc_attr__( 'Custom Tabs', 'wp-plugin-filter' ); ?>"
								data-subtitle="<?php echo esc_attr__( 'Organize large plugin lists into custom tabs on the Plugins screen.', 'wp-plugin-filter' ); ?>"
							>
								<svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
								<span><?php echo esc_html__( 'Custom Tabs', 'wp-plugin-filter' ); ?></span>
							</button>
							<button
								type="button"
								role="tab"
								id="wpf-tab-btn-notes"
								class="wpf-nav-tab"
								aria-selected="false"
								aria-controls="wpf-panel-notes"
								data-tab="notes"
								data-title="<?php echo esc_attr__( 'Plugin Notes', 'wp-plugin-filter' ); ?>"
								data-subtitle="<?php echo esc_attr__( 'Attach private admin reminders to plugins (displayed inline on the Plugins screen).', 'wp-plugin-filter' ); ?>"
							>
								<svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
								<span><?php echo esc_html__( 'Plugin Notes', 'wp-plugin-filter' ); ?></span>
								<?php if ( $notes_count > 0 ) : ?>
									<span class="wpf-tab-count" id="wpf-notes-tab-count"><?php echo esc_html( (string) $notes_count ); ?></span>
								<?php endif; ?>
							</button>

							<div class="wpf-nav-group-label"><?php echo esc_html__( 'Configuration', 'wp-plugin-filter' ); ?></div>
							<button
								type="button"
								role="tab"
								id="wpf-tab-btn-display"
								class="wpf-nav-tab"
								aria-selected="false"
								aria-controls="wpf-panel-display"
								data-tab="display"
								data-title="<?php echo esc_attr__( 'Display & Menu', 'wp-plugin-filter' ); ?>"
								data-subtitle="<?php echo esc_attr__( 'Configure Hidden tab position, admin menu placement, and unused status links.', 'wp-plugin-filter' ); ?>"
							>
								<svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
								<span><?php echo esc_html__( 'Display & Menu', 'wp-plugin-filter' ); ?></span>
							</button>
							<?php if ( $can_manage_security ) : ?>
								<button
									type="button"
									role="tab"
									id="wpf-tab-btn-security"
									class="wpf-nav-tab"
									aria-selected="false"
									aria-controls="wpf-panel-security"
									data-tab="security"
									data-title="<?php echo esc_attr__( 'Access & Security', 'wp-plugin-filter' ); ?>"
									data-subtitle="<?php echo esc_attr__( 'Manage role-based visibility, whitelisted primary admins, stealth mode, and plugin locking.', 'wp-plugin-filter' ); ?>"
								>
									<svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
									<span><?php echo esc_html__( 'Access & Security', 'wp-plugin-filter' ); ?></span>
								</button>

								<div class="wpf-nav-group-label"><?php echo esc_html__( 'Monitoring', 'wp-plugin-filter' ); ?></div>
								<button
									type="button"
									role="tab"
									id="wpf-tab-btn-activity"
									class="wpf-nav-tab"
									aria-selected="false"
									aria-controls="wpf-panel-activity"
									data-tab="activity"
									data-title="<?php echo esc_attr__( 'Activity Log', 'wp-plugin-filter' ); ?>"
									data-subtitle="<?php echo esc_attr__( 'Track who installed, updated, activated, deactivated, deleted, or hid plugins.', 'wp-plugin-filter' ); ?>"
								>
									<svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
									<span><?php echo esc_html__( 'Activity Log', 'wp-plugin-filter' ); ?></span>
									<?php if ( ! empty( $activity_entries ) ) : ?>
										<span class="wpf-tab-count"><?php echo esc_html( (string) count( $activity_entries ) ); ?></span>
									<?php endif; ?>
								</button>
							<?php endif; ?>

							<div class="wpf-nav-group-label"><?php echo esc_html__( 'Resources', 'wp-plugin-filter' ); ?></div>
							<button
								type="button"
								role="tab"
								id="wpf-tab-btn-about"
								class="wpf-nav-tab"
								aria-selected="false"
								aria-controls="wpf-panel-about"
								data-tab="about"
								data-title="<?php echo esc_attr__( 'About & Support', 'wp-plugin-filter' ); ?>"
								data-subtitle="<?php echo esc_attr__( 'Plugin information, documentation, WordPress.org links, and issue reporting.', 'wp-plugin-filter' ); ?>"
							>
								<svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
								<span><?php echo esc_html__( 'About & Support', 'wp-plugin-filter' ); ?></span>
							</button>
						</div>
						<div class="wpf-sidebar-footer">
							<span class="wpf-version-badge">v<?php echo esc_html( WPPFILTER_VERSION ); ?></span>
							<span class="wpf-muted" id="wpf-visible-footer" <?php echo ( 0 === $visible_count ) ? 'hidden' : ''; ?>>
								<span id="wpf-kpi-visible"><?php echo esc_html( (string) $visible_count ); ?></span>
								<?php echo esc_html__( 'visible', 'wp-plugin-filter' ); ?>
							</span>
						</div>
					</aside>

					<main class="wpf-main-content">
					<form id="wpf-settings-form" method="post" action="<?php echo esc_url( $form_action ); ?>">
						<?php
						if ( $is_network ) {
							wp_nonce_field( 'wpf_network_settings_save', 'wpf_network_nonce' );
						} else {
							settings_fields( 'wpf_custom_plugin_filter_group' );
						}
						?>

						<!-- Tab 1: Manage Hidden Plugins -->
						<section id="wpf-panel-plugins" class="wpf-card wpf-tab-panel" role="tabpanel" aria-labelledby="wpf-tab-btn-plugins" data-tab-panel="plugins">
							<div class="wpf-card-header-row">
								<div>
									<h2 class="wpf-card-title"><?php echo esc_html__( 'Manage Hidden Plugins', 'wp-plugin-filter' ); ?></h2>
									<p class="wpf-card-desc" id="wpf-mode-desc">
										<?php
										if ( 'whitelist' === $filter_mode ) {
											echo esc_html__( 'Whitelist mode: ONLY checked plugins remain visible on the Plugins list; all unchecked plugins are hidden.', 'wp-plugin-filter' );
										} else {
											echo esc_html__( 'Blacklist mode: Checked plugins are hidden from the Plugins list while staying active and functional.', 'wp-plugin-filter' );
										}
										?>
									</p>
								</div>
								<div class="wpf-mode-switch" role="radiogroup" aria-label="<?php echo esc_attr__( 'Filter Mode', 'wp-plugin-filter' ); ?>">
									<label class="wpf-mode-option <?php echo ( 'blacklist' === $filter_mode ) ? 'is-active' : ''; ?>">
										<input type="radio" name="wpf_filter_mode" value="blacklist" <?php checked( $filter_mode, 'blacklist' ); ?>>
										<span><?php echo esc_html__( 'Blacklist (Hide Checked)', 'wp-plugin-filter' ); ?></span>
									</label>
									<label class="wpf-mode-option <?php echo ( 'whitelist' === $filter_mode ) ? 'is-active' : ''; ?>">
										<input type="radio" name="wpf_filter_mode" value="whitelist" <?php checked( $filter_mode, 'whitelist' ); ?>>
										<span><?php echo esc_html__( 'Whitelist (Show Only Checked)', 'wp-plugin-filter' ); ?></span>
									</label>
								</div>
							</div>

							<div class="wpf-toolbar">
								<div class="wpf-search-wrap">
									<label for="wpf-plugin-search" class="screen-reader-text"><?php echo esc_html__( 'Search plugins', 'wp-plugin-filter' ); ?></label>
									<input
										type="search"
										id="wpf-plugin-search"
										class="wpf-input"
										placeholder="<?php echo esc_attr__( 'Search plugins by name...', 'wp-plugin-filter' ); ?>"
										autocomplete="off"
									>
								</div>

								<div class="wpf-filter-pills" role="group" aria-label="<?php echo esc_attr__( 'Filter plugins by status', 'wp-plugin-filter' ); ?>">
									<button type="button" class="wpf-pill is-active" data-filter="all">
										<?php echo esc_html__( 'All', 'wp-plugin-filter' ); ?>
										<span class="wpf-pill-count" data-count-for="all"><?php echo esc_html( (string) count( $plugins ) ); ?></span>
									</button>
									<?php if ( $active_count > 0 ) : ?>
										<button type="button" class="wpf-pill" data-filter="active">
											<?php echo esc_html__( 'Active', 'wp-plugin-filter' ); ?>
											<span class="wpf-pill-count" data-count-for="active"><?php echo esc_html( (string) $active_count ); ?></span>
										</button>
									<?php endif; ?>
									<?php if ( $inactive_count > 0 ) : ?>
										<button type="button" class="wpf-pill" data-filter="inactive">
											<?php echo esc_html__( 'Inactive', 'wp-plugin-filter' ); ?>
											<span class="wpf-pill-count" data-count-for="inactive"><?php echo esc_html( (string) $inactive_count ); ?></span>
										</button>
									<?php endif; ?>
									<button type="button" class="wpf-pill" id="wpf-filter-pill-hidden" data-filter="hidden" <?php echo ( 0 === $hidden_count ) ? 'hidden' : ''; ?>>
										<?php echo esc_html__( 'Hidden', 'wp-plugin-filter' ); ?>
										<span class="wpf-pill-count" data-count-for="hidden"><?php echo esc_html( (string) $hidden_count ); ?></span>
									</button>
								</div>
							</div>

							<div class="wpf-presets-bar">
								<label for="toggle_select_all" class="wpf-inline-label">
									<input type="checkbox" id="toggle_select_all" <?php checked( $all_selected ); ?>>
									<span><?php echo esc_html__( 'Select All Visible', 'wp-plugin-filter' ); ?></span>
								</label>

								<div class="wpf-preset-buttons">
									<?php if ( $inactive_count > 0 ) : ?>
										<button type="button" id="wpf-preset-hide-inactive" class="button button-secondary wpf-touch-btn">
											<?php
											printf(
												/* translators: %d: number of inactive plugins. */
												esc_html__( 'Select Inactive (%d)', 'wp-plugin-filter' ),
												(int) $inactive_count
											);
											?>
										</button>
									<?php endif; ?>
									<button type="button" id="wpf-preset-reset-hidden" class="button button-secondary wpf-touch-btn" <?php echo empty( $plugins_to_hide ) ? 'hidden' : ''; ?>>
										<?php echo esc_html__( 'Unhide All', 'wp-plugin-filter' ); ?>
									</button>
								</div>
							</div>

							<div class="wpf-plugin-list">
								<div class="wpf-plugin-checkboxes" id="wpf-plugin-checkboxes">
									<?php self::render_plugin_checkboxes( $plugins, $plugins_to_hide, $active_plugins ); ?>
								</div>
								<p id="wpf-empty-search" class="wpf-empty-state" hidden>
									<?php echo esc_html__( 'No plugins match the current search or filter.', 'wp-plugin-filter' ); ?>
								</p>
							</div>
						</section>

						<!-- Tab 2: Custom Plugin Tabs / Groups -->
						<section id="wpf-panel-groups" class="wpf-card wpf-tab-panel" role="tabpanel" aria-labelledby="wpf-tab-btn-groups" data-tab-panel="groups" hidden>
							<h2 class="wpf-card-title"><?php echo esc_html__( 'Custom Plugin Tabs / Groups', 'wp-plugin-filter' ); ?></h2>
							<p class="wpf-card-desc"><?php echo esc_html__( 'Create custom tabs on the Plugins screen (e.g. SEO, Security, WooCommerce) to organize large plugin lists.', 'wp-plugin-filter' ); ?></p>

							<div class="wpf-add-group-row">
								<label for="wpf-new-group-name" class="screen-reader-text"><?php echo esc_html__( 'New group name', 'wp-plugin-filter' ); ?></label>
								<input
									type="text"
									id="wpf-new-group-name"
									class="wpf-input"
									placeholder="<?php echo esc_attr__( 'Group name (e.g. SEO, Security, WooCommerce)', 'wp-plugin-filter' ); ?>"
									maxlength="40"
								>
								<button type="button" id="wpf-add-group-btn" class="button button-secondary wpf-touch-btn">
									<?php echo esc_html__( 'Add Group', 'wp-plugin-filter' ); ?>
								</button>
							</div>

							<div id="wpf-groups-container" class="wpf-groups-container">
								<?php self::render_plugin_groups( $plugin_groups, $plugins ); ?>
							</div>

							<template id="wpf-group-template">
								<div class="wpf-group-item" data-group-index="__INDEX__">
									<div class="wpf-group-item-header">
										<input
											type="text"
											class="wpf-input wpf-group-name-input"
											name="wpf_plugin_groups[__INDEX__][name]"
											value="__NAME__"
											aria-label="<?php echo esc_attr__( 'Group name', 'wp-plugin-filter' ); ?>"
											required
										>
										<input type="hidden" name="wpf_plugin_groups[__INDEX__][slug]" value="__SLUG__">
										<button type="button" class="button button-link-delete wpf-remove-group-btn wpf-touch-btn">
											<?php echo esc_html__( 'Remove', 'wp-plugin-filter' ); ?>
										</button>
									</div>
									<div class="wpf-group-plugins-grid">
										<?php foreach ( $plugins as $plugin_file => $plugin_data ) : ?>
											<label class="wpf-compact-check">
												<input type="checkbox" name="wpf_plugin_groups[__INDEX__][plugins][]" value="<?php echo esc_attr( $plugin_file ); ?>">
												<span><?php echo esc_html( $plugin_data['Name'] ); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								</div>
							</template>
						</section>

						<!-- Tab 2b: Private Plugin Notes -->
						<section id="wpf-panel-notes" class="wpf-card wpf-tab-panel" role="tabpanel" aria-labelledby="wpf-tab-btn-notes" data-tab-panel="notes" hidden>
							<h2 class="wpf-card-title"><?php echo esc_html__( 'Private Plugin Notes', 'wp-plugin-filter' ); ?></h2>
							<p class="wpf-card-desc"><?php echo esc_html__( 'Add short reminders for yourself or team members (max 240 characters). Notes appear inline under each plugin on the Plugins screen and are stored in a single non-autoloaded option with zero frontend overhead.', 'wp-plugin-filter' ); ?></p>

							<div class="wpf-toolbar">
								<div class="wpf-search-wrap">
									<label for="wpf-notes-search" class="screen-reader-text"><?php echo esc_html__( 'Search plugin notes', 'wp-plugin-filter' ); ?></label>
									<input
										type="search"
										id="wpf-notes-search"
										class="wpf-input"
										placeholder="<?php echo esc_attr__( 'Search plugins to add or edit a note...', 'wp-plugin-filter' ); ?>"
										autocomplete="off"
									>
								</div>
							</div>

							<div class="wpf-notes-list" id="wpf-notes-list">
								<?php self::render_plugin_note_inputs( $plugins, $plugin_notes ); ?>
							</div>
							<p id="wpf-empty-notes-search" class="wpf-empty-state" hidden>
								<?php echo esc_html__( 'No plugins match the current search.', 'wp-plugin-filter' ); ?>
							</p>
						</section>

						<!-- Tab 3: Display & Menu Options -->
						<section id="wpf-panel-display" class="wpf-card wpf-tab-panel" role="tabpanel" aria-labelledby="wpf-tab-btn-display" data-tab-panel="display" hidden>
							<h2 class="wpf-card-title"><?php echo esc_html__( 'Plugin List Display & Menu Placement', 'wp-plugin-filter' ); ?></h2>

							<div class="wpf-field-grid">
								<div class="wpf-field-block">
									<label for="wpf_hidden_tab_position" class="wpf-field-label"><?php echo esc_html__( 'Hidden Tab Position', 'wp-plugin-filter' ); ?></label>
									<p class="wpf-field-help"><?php echo esc_html__( 'Choose where the "Hidden" tab appears in the plugin status links.', 'wp-plugin-filter' ); ?></p>
									<select id="wpf_hidden_tab_position" name="wpf_hidden_tab_position" class="wpf-select">
										<option value="after_active" <?php selected( $hidden_tab_position, 'after_active' ); ?>>
											<?php echo esc_html__( 'After Active', 'wp-plugin-filter' ); ?>
										</option>
										<option value="default" <?php selected( $hidden_tab_position, 'default' ); ?>>
											<?php echo esc_html__( 'Default Position (End)', 'wp-plugin-filter' ); ?>
										</option>
									</select>
								</div>

								<?php if ( $can_manage_security ) : ?>
									<div class="wpf-field-block">
										<label for="wpf_menu_position" class="wpf-field-label"><?php echo esc_html__( 'Admin Menu Placement', 'wp-plugin-filter' ); ?></label>
										<p class="wpf-field-help"><?php echo esc_html__( 'Show Plugin Filter as a top-level menu or nested under Plugins.', 'wp-plugin-filter' ); ?></p>
										<select id="wpf_menu_position" name="wpf_menu_position" class="wpf-select">
											<option value="top_level" <?php selected( $menu_position, 'top_level' ); ?>>
												<?php echo esc_html__( 'Top-Level Sidebar Menu', 'wp-plugin-filter' ); ?>
											</option>
											<option value="plugins_submenu" <?php selected( $menu_position, 'plugins_submenu' ); ?>>
												<?php echo esc_html__( 'Submenu under Plugins → Plugin Filter', 'wp-plugin-filter' ); ?>
											</option>
										</select>
									</div>
								<?php endif; ?>
							</div>

							<div class="wpf-subsection">
								<h3 class="wpf-subsection-title"><?php echo esc_html__( 'Hide Unused Plugin Status Links', 'wp-plugin-filter' ); ?></h3>
								<p class="wpf-card-desc"><?php echo esc_html__( 'Select default status links to hide from the top of the Plugins screen.', 'wp-plugin-filter' ); ?></p>
								<label for="toggle_select_all_folders" class="wpf-inline-label">
									<input type="checkbox" id="toggle_select_all_folders">
									<span><?php echo esc_html__( 'Toggle Select All Status Links', 'wp-plugin-filter' ); ?></span>
								</label>
								<div class="wpf-folder-list">
									<?php self::render_folder_checkboxes( $hide_unused_folders ); ?>
								</div>
							</div>

							<?php if ( $can_manage_security ) : ?>
								<div class="wpf-subsection">
									<h3 class="wpf-subsection-title"><?php echo esc_html__( 'Export & Import Settings (JSON)', 'wp-plugin-filter' ); ?></h3>
									<p class="wpf-card-desc">
										<?php echo esc_html__( 'Export your plugin filter rules, custom tabs, and notes as JSON to reuse across client sites. On import, plugins not installed on the target site are skipped automatically and your admin account stays whitelisted.', 'wp-plugin-filter' ); ?>
									</p>
									<div class="wpf-export-import-bar">
										<button type="button" id="wpf-export-btn" class="wpf-btn wpf-btn-secondary wpf-touch-btn">
											<svg aria-hidden="true" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
											<span><?php echo esc_html__( 'Export JSON', 'wp-plugin-filter' ); ?></span>
										</button>
										<div class="wpf-import-controls">
											<label for="wpf-import-file" class="screen-reader-text"><?php echo esc_html__( 'Select JSON settings file to import', 'wp-plugin-filter' ); ?></label>
											<input type="file" id="wpf-import-file" class="wpf-file-input" accept=".json,application/json">
											<button type="button" id="wpf-import-btn" class="wpf-btn wpf-btn-secondary wpf-touch-btn" disabled>
												<svg aria-hidden="true" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
												<span><?php echo esc_html__( 'Import JSON', 'wp-plugin-filter' ); ?></span>
											</button>
										</div>
									</div>
								</div>
							<?php endif; ?>
						</section>

						<!-- Tab 4: Agency Handoff, Visibility & Security -->
						<?php if ( $can_manage_security ) : ?>
							<section id="wpf-panel-security" class="wpf-card wpf-tab-panel" role="tabpanel" aria-labelledby="wpf-tab-btn-security" data-tab-panel="security" hidden>
								<h2 class="wpf-card-title"><?php echo esc_html__( 'Agency Handoff, Visibility & Protection', 'wp-plugin-filter' ); ?></h2>
								<p class="wpf-card-desc"><?php echo esc_html__( 'Control who sees hidden plugins, who can manage settings, and opt-in hardening rules for client handoffs.', 'wp-plugin-filter' ); ?></p>

								<?php if ( ! $is_network ) : ?>
									<div class="wpf-subsection">
										<label for="wpf_visibility_mode" class="wpf-field-label"><?php echo esc_html__( 'Who Should Hidden Plugins Be Hidden From?', 'wp-plugin-filter' ); ?></label>
										<select id="wpf_visibility_mode" name="wpf_visibility_mode" class="wpf-select">
											<option value="all" <?php selected( $visibility_mode, 'all' ); ?>>
												<?php echo esc_html__( 'Everyone (authorized users still see the Hidden tab)', 'wp-plugin-filter' ); ?>
											</option>
											<option value="non_whitelisted" <?php selected( $visibility_mode, 'non_whitelisted' ); ?>>
												<?php echo esc_html__( 'Non-Whitelisted Users Only (hides even from other Administrators)', 'wp-plugin-filter' ); ?>
											</option>
											<option value="specific_roles" <?php selected( $visibility_mode, 'specific_roles' ); ?>>
												<?php echo esc_html__( 'Specific Plugin-Capable Roles Only', 'wp-plugin-filter' ); ?>
											</option>
										</select>

										<div id="wpf-hidden-roles-wrap" class="wpf-conditional-box" <?php echo ( 'specific_roles' !== $visibility_mode ) ? 'hidden' : ''; ?>>
											<p class="wpf-field-help"><?php echo esc_html__( 'Select roles with plugin permissions that should not see hidden plugins:', 'wp-plugin-filter' ); ?></p>
											<div class="wpf-folder-list">
												<?php self::render_hidden_for_role_checkboxes( $hidden_for_roles ); ?>
											</div>
										</div>
									</div>

									<div class="wpf-subsection">
										<h3 class="wpf-subsection-title"><?php echo esc_html__( 'Whitelisted Primary Administrators', 'wp-plugin-filter' ); ?></h3>
										<p class="wpf-card-desc"><?php echo esc_html__( 'Whitelisted administrators always bypass visibility hiding, stealth mode, and plugin locking. Leave empty to treat all Administrators equally.', 'wp-plugin-filter' ); ?></p>
										<div class="wpf-folder-list">
											<?php self::render_whitelisted_user_checkboxes( $whitelisted_users ); ?>
										</div>
									</div>

									<div class="wpf-subsection">
										<h3 class="wpf-subsection-title"><?php echo esc_html__( 'Access & Role Control', 'wp-plugin-filter' ); ?></h3>
										<p class="wpf-card-desc"><?php echo esc_html__( 'Only roles with plugin management capabilities (install, activate, edit, or delete plugins) are eligible here. Security settings remain restricted to Administrators.', 'wp-plugin-filter' ); ?></p>
										<?php self::render_role_checkboxes(); ?>
									</div>
								<?php endif; ?>

								<div class="wpf-subsection">
									<h3 class="wpf-subsection-title"><?php echo esc_html__( 'Opt-In Hardening Rules', 'wp-plugin-filter' ); ?></h3>
									<div class="wpf-toggle-list">
										<label class="wpf-toggle-item">
											<input type="checkbox" name="wpf_stealth_mode" value="1" <?php checked( $stealth_mode ); ?>>
											<div>
												<strong><?php echo esc_html__( 'Stealth Mode', 'wp-plugin-filter' ); ?></strong>
												<p class="wpf-field-help">
													<?php echo esc_html__( 'Hide WP Plugin Filter itself, its admin menu, and the Hidden tab from restricted users. Your account is automatically kept whitelisted to prevent lockout.', 'wp-plugin-filter' ); ?>
												</p>
											</div>
										</label>

										<label class="wpf-toggle-item">
											<input type="checkbox" name="wpf_lock_protected_plugins" value="1" <?php checked( $lock_protected ); ?>>
											<div>
												<strong><?php echo esc_html__( 'Lock / Protect Hidden Plugins', 'wp-plugin-filter' ); ?></strong>
												<p class="wpf-field-help">
													<?php echo esc_html__( 'Block deactivation, deletion, and plugin file editing of hidden plugins for restricted users (including bulk actions and direct URLs).', 'wp-plugin-filter' ); ?>
												</p>
											</div>
										</label>

										<label class="wpf-toggle-item">
											<input type="checkbox" name="wpf_hide_plugins_menu" value="1" <?php checked( $hide_plugins_menu ); ?>>
											<div>
												<strong><?php echo esc_html__( 'Hide Plugins Menu & Redirect plugins.php', 'wp-plugin-filter' ); ?></strong>
												<p class="wpf-field-help">
													<?php echo esc_html__( 'Remove the Plugins menu item from the sidebar and redirect direct visits to plugins.php back to the Dashboard for restricted users. Whitelisted administrators and WPPF_DISABLE_HIDE always bypass this rule.', 'wp-plugin-filter' ); ?>
												</p>
											</div>
										</label>

										<label class="wpf-toggle-item">
											<input type="checkbox" name="wpf_hide_update_badges" value="1" <?php checked( $hide_update_badges ); ?>>
											<div>
												<strong><?php echo esc_html__( 'Hide Update Badges for Restricted Users', 'wp-plugin-filter' ); ?></strong>
												<p class="wpf-field-help">
													<?php echo esc_html__( 'Visually hide update nags for hidden plugins from restricted users without disabling real WordPress update checks or auto-updates. Authorized admins still see an update count badge on the Hidden tab.', 'wp-plugin-filter' ); ?>
												</p>
											</div>
										</label>
									</div>

									<p class="wpf-emergency-note">
										<?php
										printf(
											/* translators: %s: PHP constant definition code snippet. */
											esc_html__( 'Emergency bypass: add %s to wp-config.php at any time to suspend all hiding, stealth, and lock rules.', 'wp-plugin-filter' ),
											'<code class="wpf-tech-pill">define( \'WPPF_DISABLE_HIDE\', true );</code>'
										);
										?>
									</p>
								</div>
							</section>
						<?php endif; ?>

						<div class="wpf-submit-bar" id="wpf-submit-bar">
							<button type="submit" class="wpf-btn wpf-btn-primary wpf-touch-btn">
								<svg aria-hidden="true" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
								<span><?php echo esc_html__( 'Save Settings', 'wp-plugin-filter' ); ?></span>
							</button>
						</div>
					</form>

					<!-- Tab 5: Plugin Activity & Revision Log (separate from options form) -->
					<?php if ( $can_manage_security ) : ?>
						<section id="wpf-panel-activity" class="wpf-card wpf-tab-panel" role="tabpanel" aria-labelledby="wpf-tab-btn-activity" data-tab-panel="activity" hidden>
							<div class="wpf-card-header-row">
								<div>
									<h2 class="wpf-card-title"><?php echo esc_html__( 'Plugin Activity & Revision Log', 'wp-plugin-filter' ); ?></h2>
									<p class="wpf-card-desc"><?php echo esc_html__( 'Audit trail of the latest 100 plugin installs, updates, activations, deactivations, deletions, and hide/unhide actions.', 'wp-plugin-filter' ); ?></p>
								</div>
								<?php if ( ! empty( $activity_entries ) ) : ?>
									<form id="wpf-clear-log-form" method="post" action="<?php echo esc_url( $clear_log_action ); ?>">
										<?php if ( ! $is_network ) : ?>
											<input type="hidden" name="action" value="wpf_clear_activity_log">
										<?php endif; ?>
										<?php wp_nonce_field( 'wpf_clear_activity_log', 'wpf_log_nonce' ); ?>
										<button type="button" id="wpf-clear-log-btn" class="wpf-btn wpf-btn-secondary wpf-touch-btn">
											<?php echo esc_html__( 'Clear Log', 'wp-plugin-filter' ); ?>
										</button>
									</form>
								<?php endif; ?>
							</div>

							<?php if ( empty( $activity_entries ) ) : ?>
								<p class="wpf-empty-state">
									<?php echo esc_html__( 'No plugin activity recorded yet. Future installs, activations, deactivations, deletions, and visibility changes will appear here.', 'wp-plugin-filter' ); ?>
								</p>
							<?php else : ?>
								<div class="wpf-filter-pills wpf-log-filters" role="group" aria-label="<?php echo esc_attr__( 'Filter activity log by action', 'wp-plugin-filter' ); ?>">
									<button type="button" class="wpf-log-pill is-active" data-log-filter="all"><?php echo esc_html__( 'All', 'wp-plugin-filter' ); ?></button>
									<button type="button" class="wpf-log-pill" data-log-filter="installed"><?php echo esc_html__( 'Installed', 'wp-plugin-filter' ); ?></button>
									<button type="button" class="wpf-log-pill" data-log-filter="activated"><?php echo esc_html__( 'Activated', 'wp-plugin-filter' ); ?></button>
									<button type="button" class="wpf-log-pill" data-log-filter="deactivated"><?php echo esc_html__( 'Deactivated', 'wp-plugin-filter' ); ?></button>
									<button type="button" class="wpf-log-pill" data-log-filter="deleted"><?php echo esc_html__( 'Deleted', 'wp-plugin-filter' ); ?></button>
									<button type="button" class="wpf-log-pill" data-log-filter="hidden"><?php echo esc_html__( 'Hidden', 'wp-plugin-filter' ); ?></button>
									<button type="button" class="wpf-log-pill" data-log-filter="unhidden"><?php echo esc_html__( 'Unhidden', 'wp-plugin-filter' ); ?></button>
								</div>

								<div class="wpf-table-container">
									<table class="wpf-data-table" id="wpf-activity-table">
										<thead>
											<tr>
												<th><?php echo esc_html__( 'Timestamp', 'wp-plugin-filter' ); ?></th>
												<th><?php echo esc_html__( 'Action', 'wp-plugin-filter' ); ?></th>
												<th><?php echo esc_html__( 'Plugin', 'wp-plugin-filter' ); ?></th>
												<th><?php echo esc_html__( 'User', 'wp-plugin-filter' ); ?></th>
											</tr>
										</thead>
										<tbody>
											<?php self::render_activity_rows( $activity_entries ); ?>
										</tbody>
									</table>
								</div>
								<p id="wpf-empty-log-filter" class="wpf-empty-state" hidden>
									<?php echo esc_html__( 'No matching activity records found for this filter.', 'wp-plugin-filter' ); ?>
								</p>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<!-- Tab 6: About & Support -->
					<section id="wpf-panel-about" class="wpf-card wpf-tab-panel" role="tabpanel" aria-labelledby="wpf-tab-btn-about" data-tab-panel="about" hidden>
						<h2 class="wpf-card-title"><?php echo esc_html__( 'About WP Plugin Filter', 'wp-plugin-filter' ); ?></h2>
						<p class="wpf-card-desc">
							<?php echo esc_html__( 'WP Plugin Filter is a lightweight, zero-bloat plugin manager built for WordPress administrators, agencies, and freelancers. Hidden plugins stay active while keeping client dashboards clean and protected.', 'wp-plugin-filter' ); ?>
						</p>

						<div class="wpf-about-meta-grid">
							<div class="wpf-about-meta-card">
								<span class="wpf-subsection-title"><?php echo esc_html__( 'Plugin Version', 'wp-plugin-filter' ); ?></span>
								<strong class="wpf-mono">v<?php echo esc_html( WPPFILTER_VERSION ); ?></strong>
							</div>
							<div class="wpf-about-meta-card">
								<span class="wpf-subsection-title"><?php echo esc_html__( 'WordPress Runtime', 'wp-plugin-filter' ); ?></span>
								<strong class="wpf-mono"><?php echo esc_html( get_bloginfo( 'version' ) ); ?></strong>
							</div>
							<div class="wpf-about-meta-card">
								<span class="wpf-subsection-title"><?php echo esc_html__( 'PHP Runtime', 'wp-plugin-filter' ); ?></span>
								<strong class="wpf-mono"><?php echo esc_html( PHP_VERSION ); ?></strong>
							</div>
							<div class="wpf-about-meta-card">
								<span class="wpf-subsection-title"><?php echo esc_html__( 'Author', 'wp-plugin-filter' ); ?></span>
								<a href="https://mike.co.ke/" target="_blank" rel="noopener noreferrer" class="wpf-about-inline-link">Mike Kipruto</a>
							</div>
						</div>

						<div class="wpf-subsection">
							<h3 class="wpf-subsection-title"><?php echo esc_html__( 'Documentation, Support & Feedback', 'wp-plugin-filter' ); ?></h3>
							<div class="wpf-resource-grid">
								<a class="wpf-resource-card" href="https://mike.co.ke/wordpress/getting-started-with-wp-plugin-filter/" target="_blank" rel="noopener noreferrer">
									<strong><?php echo esc_html__( 'Getting Started Guide', 'wp-plugin-filter' ); ?></strong>
									<span><?php echo esc_html__( 'Step-by-step instructions for hiding plugins, custom tabs, and menu placement.', 'wp-plugin-filter' ); ?></span>
								</a>
								<a class="wpf-resource-card" href="https://mike.co.ke/wordpress/how-to-use-wp-plugin-filter/" target="_blank" rel="noopener noreferrer">
									<strong><?php echo esc_html__( 'Agency Handoff Playbook', 'wp-plugin-filter' ); ?></strong>
									<span><?php echo esc_html__( 'Configure whitelisted admins, Stealth Mode, plugin locking, and Activity Log monitoring.', 'wp-plugin-filter' ); ?></span>
								</a>
								<a class="wpf-resource-card" href="https://wordpress.org/plugins/wp-plugin-filter/" target="_blank" rel="noopener noreferrer">
									<strong><?php echo esc_html__( 'WordPress.org Plugin Page', 'wp-plugin-filter' ); ?></strong>
									<span><?php echo esc_html__( 'View releases, changelog, and leave a review on WordPress.org.', 'wp-plugin-filter' ); ?></span>
								</a>
								<a class="wpf-resource-card" href="https://wordpress.org/support/plugin/wp-plugin-filter/#new-topic-0" target="_blank" rel="noopener noreferrer">
									<strong><?php echo esc_html__( 'WordPress.org Support Forum', 'wp-plugin-filter' ); ?></strong>
									<span><?php echo esc_html__( 'Browse support discussions or post a question to the community.', 'wp-plugin-filter' ); ?></span>
								</a>
								<a class="wpf-resource-card" href="https://github.com/kipmyk/wp-plugin-filter/issues/new" target="_blank" rel="noopener noreferrer">
									<strong><?php echo esc_html__( 'Report a Bug or Request a Feature', 'wp-plugin-filter' ); ?></strong>
									<span><?php echo esc_html__( 'Submit bug reports or feature suggestions directly on GitHub.', 'wp-plugin-filter' ); ?></span>
								</a>
								<a class="wpf-resource-card" href="https://github.com/kipmyk/wp-plugin-filter" target="_blank" rel="noopener noreferrer">
									<strong><?php echo esc_html__( 'GitHub Repository', 'wp-plugin-filter' ); ?></strong>
									<span><?php echo esc_html__( 'Inspect source code, open issues, and upcoming releases.', 'wp-plugin-filter' ); ?></span>
								</a>
							</div>
						</div>
					</section>
					</main>
				</div>

				<!-- Accessible In-App Confirmation Modal -->
				<dialog id="wpf-confirm-dialog" class="wpf-dialog" role="dialog" aria-modal="true" aria-labelledby="wpf-dialog-title" aria-describedby="wpf-dialog-message">
					<div class="wpf-dialog-content">
						<h3 id="wpf-dialog-title" class="wpf-dialog-title"></h3>
						<p id="wpf-dialog-message" class="wpf-dialog-message"></p>
						<div class="wpf-dialog-actions">
							<button type="button" id="wpf-dialog-cancel" class="wpf-btn wpf-btn-secondary wpf-touch-btn">
								<?php echo esc_html__( 'Cancel', 'wp-plugin-filter' ); ?>
							</button>
							<button type="button" id="wpf-dialog-confirm" class="wpf-btn wpf-btn-primary wpf-touch-btn">
								<?php echo esc_html__( 'Confirm', 'wp-plugin-filter' ); ?>
							</button>
						</div>
					</div>
				</dialog>
			</div>
			<?php
		}

		/**
		 * Render plugin checkboxes with active/inactive badge and version.
		 *
		 * @param array $plugins         Installed plugins from get_plugins().
		 * @param array $plugins_to_hide Currently hidden plugin basenames.
		 * @param array $active_plugins  Currently active plugin basenames.
		 */
		private static function render_plugin_checkboxes( $plugins, $plugins_to_hide, $active_plugins ) {
			foreach ( $plugins as $plugin_file => $plugin_data ) {
				$is_active   = in_array( $plugin_file, $active_plugins, true );
				$is_hidden   = in_array( $plugin_file, $plugins_to_hide, true );
				$plugin_name = isset( $plugin_data['Name'] ) && '' !== (string) $plugin_data['Name'] ? (string) $plugin_data['Name'] : (string) $plugin_file;
				$version     = isset( $plugin_data['Version'] ) ? (string) $plugin_data['Version'] : '';
				?>
				<label
					class="wpf-plugin-item"
					data-plugin-name="<?php echo esc_attr( strtolower( $plugin_name ) ); ?>"
					data-status="<?php echo $is_active ? 'active' : 'inactive'; ?>"
				>
					<input
						type="checkbox"
						name="wpf_plugins_to_hide[]"
						value="<?php echo esc_attr( $plugin_file ); ?>"
						<?php checked( $is_hidden ); ?>
					>
					<span class="wpf-plugin-meta">
						<span class="wpf-plugin-name"><?php echo esc_html( $plugin_name ); ?></span>
						<?php if ( '' !== $version ) : ?>
							<span class="wpf-plugin-version">v<?php echo esc_html( $version ); ?></span>
						<?php endif; ?>
					</span>
					<span class="wpf-status-badge <?php echo $is_active ? 'is-active' : 'is-inactive'; ?>">
						<?php echo $is_active ? esc_html__( 'Active', 'wp-plugin-filter' ) : esc_html__( 'Inactive', 'wp-plugin-filter' ); ?>
					</span>
				</label>
				<?php
			}
		}

		/**
		 * Render private note inputs for installed plugins.
		 *
		 * @param array $plugins      Installed plugins from get_plugins().
		 * @param array $plugin_notes Saved plugin notes associative array.
		 */
		private static function render_plugin_note_inputs( $plugins, $plugin_notes ) {
			foreach ( $plugins as $plugin_file => $plugin_data ) {
				$plugin_name = isset( $plugin_data['Name'] ) && '' !== (string) $plugin_data['Name'] ? (string) $plugin_data['Name'] : (string) $plugin_file;
				$note_val    = isset( $plugin_notes[ $plugin_file ] ) ? (string) $plugin_notes[ $plugin_file ] : '';
				$input_id    = 'wpf-note-' . md5( (string) $plugin_file );
				?>
				<div class="wpf-note-row" data-note-plugin="<?php echo esc_attr( strtolower( $plugin_name ) ); ?>">
					<label for="<?php echo esc_attr( $input_id ); ?>" class="wpf-note-label">
						<span class="wpf-plugin-name"><?php echo esc_html( $plugin_name ); ?></span>
						<?php if ( ! empty( $plugin_data['Version'] ) ) : ?>
							<span class="wpf-plugin-version">v<?php echo esc_html( $plugin_data['Version'] ); ?></span>
						<?php endif; ?>
					</label>
					<input
						type="text"
						id="<?php echo esc_attr( $input_id ); ?>"
						class="wpf-input"
						name="wpf_plugin_notes[<?php echo esc_attr( $plugin_file ); ?>]"
						value="<?php echo esc_attr( $note_val ); ?>"
						maxlength="240"
						placeholder="<?php echo esc_attr__( 'e.g. Do not deactivate — required for caching or checkout', 'wp-plugin-filter' ); ?>"
					>
				</div>
				<?php
			}
		}

		/**
		 * Render existing custom plugin groups.
		 *
		 * @param array $groups  Saved custom plugin groups.
		 * @param array $plugins Installed plugins.
		 */
		private static function render_plugin_groups( $groups, $plugins ) {
			if ( empty( $groups ) ) {
				return;
			}

			foreach ( array_values( $groups ) as $index => $group ) {
				$name          = isset( $group['name'] ) ? $group['name'] : '';
				$slug          = isset( $group['slug'] ) ? $group['slug'] : '';
				$group_plugins = isset( $group['plugins'] ) && is_array( $group['plugins'] ) ? $group['plugins'] : array();
				?>
				<div class="wpf-group-item" data-group-index="<?php echo esc_attr( (string) $index ); ?>">
					<div class="wpf-group-item-header">
						<input
							type="text"
							class="wpf-input wpf-group-name-input"
							name="wpf_plugin_groups[<?php echo esc_attr( (string) $index ); ?>][name]"
							value="<?php echo esc_attr( $name ); ?>"
							aria-label="<?php echo esc_attr__( 'Group name', 'wp-plugin-filter' ); ?>"
							required
						>
						<input
							type="hidden"
							name="wpf_plugin_groups[<?php echo esc_attr( (string) $index ); ?>][slug]"
							value="<?php echo esc_attr( $slug ); ?>"
						>
						<button type="button" class="button button-link-delete wpf-remove-group-btn wpf-touch-btn">
							<?php echo esc_html__( 'Remove', 'wp-plugin-filter' ); ?>
						</button>
					</div>
					<div class="wpf-group-plugins-grid">
						<?php foreach ( $plugins as $plugin_file => $plugin_data ) : ?>
							<label class="wpf-compact-check">
								<input
									type="checkbox"
									name="wpf_plugin_groups[<?php echo esc_attr( (string) $index ); ?>][plugins][]"
									value="<?php echo esc_attr( $plugin_file ); ?>"
									<?php checked( in_array( $plugin_file, $group_plugins, true ) ); ?>
								>
								<span><?php echo esc_html( $plugin_data['Name'] ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
				<?php
			}
		}

		/**
		 * Render unused status group checkboxes.
		 *
		 * @param array $hide_unused_folders Saved hidden status keys.
		 */
		private static function render_folder_checkboxes( $hide_unused_folders ) {
			$folders = array(
				'active'               => __( 'Active Plugins', 'wp-plugin-filter' ),
				'hidden'               => __( 'Hidden Plugins', 'wp-plugin-filter' ),
				'inactive'             => __( 'Inactive', 'wp-plugin-filter' ),
				'recently_activated'   => __( 'Recently Active', 'wp-plugin-filter' ),
				'upgrade'              => __( 'Update Available', 'wp-plugin-filter' ),
				'mustuse'              => __( 'Must-Use (mu-plugins)', 'wp-plugin-filter' ),
				'dropins'              => __( 'Drop-ins', 'wp-plugin-filter' ),
				'auto-update-enabled'  => __( 'Auto-updates Enabled', 'wp-plugin-filter' ),
				'auto-update-disabled' => __( 'Auto-updates Disabled', 'wp-plugin-filter' ),
			);

			foreach ( $folders as $key => $label ) {
				?>
				<label class="wpf-folder-item">
					<input
						type="checkbox"
						name="wpf_hide_unused_plugin_status[]"
						value="<?php echo esc_attr( $key ); ?>"
						<?php checked( in_array( $key, $hide_unused_folders, true ) ); ?>
					>
					<span><?php echo esc_html( $label ); ?></span>
				</label>
				<?php
			}
		}

		/**
		 * Render plugin-capable role checkboxes for "Hidden For Roles" visibility mode.
		 *
		 * @param array $hidden_for_roles Saved roles.
		 */
		private static function render_hidden_for_role_checkboxes( $hidden_for_roles ) {
			$capable_roles = WPPFilter_AdminSettings::get_plugin_capable_roles();
			foreach ( $capable_roles as $role_key => $role_data ) {
				?>
				<label class="wpf-folder-item">
					<input
						type="checkbox"
						name="wpf_hidden_for_roles[]"
						value="<?php echo esc_attr( $role_key ); ?>"
						<?php checked( in_array( $role_key, $hidden_for_roles, true ) ); ?>
					>
					<span><?php echo esc_html( $role_data['name'] ); ?></span>
				</label>
				<?php
			}
		}

		/**
		 * Render administrator user checkboxes for whitelisting.
		 *
		 * @param int[] $whitelisted_users Saved whitelisted user IDs.
		 */
		private static function render_whitelisted_user_checkboxes( $whitelisted_users ) {
			$admins          = get_users(
				array(
					'role'    => 'administrator',
					'orderby' => 'display_name',
					'order'   => 'ASC',
					'fields'  => array( 'ID', 'display_name', 'user_login', 'user_email' ),
				)
			);
			$current_user_id = get_current_user_id();

			foreach ( $admins as $admin_user ) {
				$uid     = absint( $admin_user->ID );
				$is_self = ( $uid === $current_user_id );
				?>
				<label class="wpf-folder-item">
					<input
						type="checkbox"
						name="wpf_whitelisted_users[]"
						value="<?php echo esc_attr( (string) $uid ); ?>"
						<?php checked( in_array( $uid, $whitelisted_users, true ) ); ?>
					>
					<span>
						<strong><?php echo esc_html( $admin_user->display_name ); ?></strong>
						<span class="wpf-muted">(<?php echo esc_html( $admin_user->user_login ); ?>)</span>
						<?php if ( $is_self ) : ?>
							<span class="wpf-status-badge is-active"><?php echo esc_html__( 'You', 'wp-plugin-filter' ); ?></span>
						<?php endif; ?>
					</span>
				</label>
				<?php
			}
		}

		/**
		 * Render plugin-capable role checkboxes for Access & Role Control.
		 * Excludes Author, Contributor, Subscriber, and default Editor unless granted plugin caps.
		 */
		private static function render_role_checkboxes() {
			$capable_roles   = WPPFilter_AdminSettings::get_plugin_capable_roles();
			$allowed_roles   = (array) WPPFilter_AdminSettings::get_option( 'wpf_allowed_roles', array() );
			$delegable_count = 0;

			echo '<div class="wpf-folder-list">';
			foreach ( $capable_roles as $role_key => $role_data ) {
				if ( 'administrator' === $role_key ) {
					?>
					<label class="wpf-folder-item">
						<input type="checkbox" checked disabled>
						<span>
							<strong><?php echo esc_html( $role_data['name'] ); ?></strong>
							<span class="wpf-muted">(<?php echo esc_html__( 'Allowed by default', 'wp-plugin-filter' ); ?>)</span>
						</span>
					</label>
					<?php
					continue;
				}
				++$delegable_count;
				?>
				<label class="wpf-folder-item">
					<input
						type="checkbox"
						name="wpf_allowed_roles[]"
						value="<?php echo esc_attr( $role_key ); ?>"
						<?php checked( in_array( $role_key, $allowed_roles, true ) ); ?>
					>
					<span><?php echo esc_html( $role_data['name'] ); ?></span>
				</label>
				<?php
			}
			echo '</div>';

			if ( 0 === $delegable_count ) {
				echo '<p class="wpf-field-help wpf-role-note">' . esc_html__( 'No other roles currently have plugin management capabilities (install, activate, edit, or delete plugins). Custom or elevated roles will appear here automatically.', 'wp-plugin-filter' ) . '</p>';
			}
		}

		/**
		 * Render rows for the Plugin Activity & Revision Log table.
		 *
		 * @param array $entries Stored activity log entries.
		 */
		private static function render_activity_rows( $entries ) {
			$action_labels = array(
				'installed'   => __( 'Installed', 'wp-plugin-filter' ),
				'updated'     => __( 'Updated', 'wp-plugin-filter' ),
				'activated'   => __( 'Activated', 'wp-plugin-filter' ),
				'deactivated' => __( 'Deactivated', 'wp-plugin-filter' ),
				'deleted'     => __( 'Deleted', 'wp-plugin-filter' ),
				'hidden'      => __( 'Hidden', 'wp-plugin-filter' ),
				'unhidden'    => __( 'Unhidden', 'wp-plugin-filter' ),
			);

			$date_fmt    = trim( (string) get_option( 'date_format', '' ) );
			$time_fmt    = trim( (string) get_option( 'time_format', '' ) );
			$date_format = ( '' !== $date_fmt ? $date_fmt : 'Y-m-d' ) . ' ' . ( '' !== $time_fmt ? $time_fmt : 'H:i' );

			foreach ( $entries as $entry ) {
				$action    = isset( $entry['action'] ) ? sanitize_key( $entry['action'] ) : '';
				$label     = isset( $action_labels[ $action ] ) ? $action_labels[ $action ] : ucfirst( $action );
				$timestamp = isset( $entry['timestamp'] ) ? absint( $entry['timestamp'] ) : 0;
				$formatted = $timestamp > 0 ? wp_date( $date_format, $timestamp ) : '—';
				if ( empty( $formatted ) && $timestamp > 0 ) {
					$formatted = gmdate( 'Y-m-d H:i', $timestamp );
				}
				$plugin_name = isset( $entry['plugin_name'] ) && '' !== $entry['plugin_name'] ? $entry['plugin_name'] : $entry['plugin'];
				$user_login  = isset( $entry['user_login'] ) ? $entry['user_login'] : __( 'System', 'wp-plugin-filter' );
				?>
				<tr data-log-action="<?php echo esc_attr( $action ); ?>">
					<td class="wpf-mono-cell"><?php echo esc_html( $formatted ); ?></td>
					<td>
						<span class="wpf-action-badge is-<?php echo esc_attr( $action ); ?>">
							<?php echo esc_html( $label ); ?>
						</span>
					</td>
					<td>
						<span class="wpf-log-plugin-name"><?php echo esc_html( $plugin_name ); ?></span>
					</td>
					<td class="wpf-mono-cell"><?php echo esc_html( $user_login ); ?></td>
				</tr>
				<?php
			}
		}
	}
}
