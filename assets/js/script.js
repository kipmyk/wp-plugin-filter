/**
 * WP Plugin Filter - Vanilla ES6+ Settings Controller (v1.4.0)
 * Zero jQuery, zero native browser popups (alert/confirm/prompt).
 */
class WPPluginFilterAdmin {

	constructor() {
		this.l10n = window.wppfilterL10n || {};

		// Sidebar Tabs & Dynamic Topbar Header
		this.tabButtons = Array.from(document.querySelectorAll('.wpf-nav-tab[data-tab]'));
		this.tabPanels = Array.from(document.querySelectorAll('.wpf-tab-panel[data-tab-panel]'));
		this.activeViewTitle = document.getElementById('wpf-active-view-title');
		this.activeViewSubtitle = document.getElementById('wpf-active-view-subtitle');
		this.submitBar = document.getElementById('wpf-submit-bar');
		this.settingsForm = document.getElementById('wpf-settings-form');
		this.saveButtons = Array.from(document.querySelectorAll('button[type="submit"][form="wpf-settings-form"], #wpf-submit-bar button[type="submit"]'));
		this.hardeningPill = document.getElementById('wpf-pill-hardening-meta');
		this.hardeningDot = document.getElementById('wpf-pill-hardening-dot');
		this.hardeningLabel = document.getElementById('wpf-pill-hardening-label');
		this.isSaving = false;

		// Plugin list & filters
		this.searchInput = document.getElementById('wpf-plugin-search');
		this.filterPills = Array.from(document.querySelectorAll('.wpf-pill'));
		this.pluginItems = Array.from(document.querySelectorAll('.wpf-plugin-item'));
		this.pluginCheckboxes = Array.from(document.querySelectorAll('input[name="wpf_plugins_to_hide[]"]'));
		this.toggleSelectAll = document.getElementById('toggle_select_all');
		this.emptySearchEl = document.getElementById('wpf-empty-search');
		this.hiddenCountEl = document.querySelector('[data-count-for="hidden"]');
		this.kpiHiddenEl = document.getElementById('wpf-kpi-hidden');
		this.kpiVisibleEl = document.getElementById('wpf-kpi-visible');
		this.kpiGroupsEl = document.getElementById('wpf-kpi-groups');
		this.pillHiddenMeta = document.getElementById('wpf-pill-hidden-meta');
		this.pillGroupsMeta = document.getElementById('wpf-pill-groups-meta');
		this.visibleFooterEl = document.getElementById('wpf-visible-footer');
		this.filterPillHidden = document.getElementById('wpf-filter-pill-hidden');
		this.activeFilter = 'all';

		// Filter mode & Plugin notes
		this.filterModeRadios = Array.from(document.querySelectorAll('input[name="wpf_filter_mode"]'));
		this.modeDescEl = document.getElementById('wpf-mode-desc');
		this.notesSearchInput = document.getElementById('wpf-notes-search');
		this.noteRows = Array.from(document.querySelectorAll('.wpf-note-row[data-note-plugin]'));
		this.emptyNotesSearchEl = document.getElementById('wpf-empty-notes-search');

		// Presets
		this.hideInactiveBtn = document.getElementById('wpf-preset-hide-inactive');
		this.resetHiddenBtn = document.getElementById('wpf-preset-reset-hidden');

		// Folder status toggles
		this.toggleSelectAllFolders = document.getElementById('toggle_select_all_folders');
		this.folderCheckboxes = Array.from(document.querySelectorAll('input[name="wpf_hide_unused_plugin_status[]"]'));

		// Visibility mode conditional UI
		this.visibilitySelect = document.getElementById('wpf_visibility_mode');
		this.hiddenRolesWrap = document.getElementById('wpf-hidden-roles-wrap');

		// Custom plugin groups
		this.newGroupInput = document.getElementById('wpf-new-group-name');
		this.addGroupBtn = document.getElementById('wpf-add-group-btn');
		this.groupsContainer = document.getElementById('wpf-groups-container');
		this.groupTemplate = document.getElementById('wpf-group-template');

		// Export / Import JSON
		this.exportBtn = document.getElementById('wpf-export-btn');
		this.importFileInput = document.getElementById('wpf-import-file');
		this.importBtn = document.getElementById('wpf-import-btn');

		// Activity log filters & clear button
		this.logFilterPills = Array.from(document.querySelectorAll('.wpf-log-pill[data-log-filter]'));
		this.logRows = Array.from(document.querySelectorAll('#wpf-activity-table tbody tr[data-log-action]'));
		this.emptyLogFilterEl = document.getElementById('wpf-empty-log-filter');
		this.clearLogBtn = document.getElementById('wpf-clear-log-btn');
		this.clearLogForm = document.getElementById('wpf-clear-log-form');

		// Inline toast & confirmation modal
		this.toastEl = document.getElementById('wpf-status-toast');
		this.toastTimer = null;
		this.dialog = document.getElementById('wpf-confirm-dialog');
		this.dialogTitle = document.getElementById('wpf-dialog-title');
		this.dialogMessage = document.getElementById('wpf-dialog-message');
		this.dialogCancel = document.getElementById('wpf-dialog-cancel');
		this.dialogConfirm = document.getElementById('wpf-dialog-confirm');
		this.pendingConfirmCallback = null;

		this.init();
	}

	init() {
		this.bindTabs();
		this.bindAjaxSave();
		this.bindFilterMode();
		this.bindPluginNotesSearch();
		this.bindPluginFiltering();
		this.bindPresets();
		this.bindFolderToggles();
		this.bindVisibilityMode();
		this.bindCustomGroups();
		this.bindExportImport();
		this.bindActivityLog();
		this.bindDialog();
		this.updateHiddenCount();
		this.updateSelectAllState();
	}

	bindTabs() {
		if (this.tabButtons.length === 0) {
			return;
		}

		this.tabButtons.forEach((btn, idx) => {
			btn.addEventListener('click', () => {
				this.activateTab(btn.dataset.tab, true);
			});

			btn.addEventListener('keydown', (event) => {
				if (event.key === 'ArrowDown' || event.key === 'ArrowRight') {
					event.preventDefault();
					const next = this.tabButtons[(idx + 1) % this.tabButtons.length];
					next.focus();
					this.activateTab(next.dataset.tab, true);
				} else if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') {
					event.preventDefault();
					const prev = this.tabButtons[(idx - 1 + this.tabButtons.length) % this.tabButtons.length];
					prev.focus();
					this.activateTab(prev.dataset.tab, true);
				}
			});
		});

		// Resolve initial tab from query param or URL hash, then clean one-shot notice params.
		const params = new URLSearchParams(window.location.search);
		let initialTab = 'plugins';
		if (params.get('wpf_log_cleared') === '1') {
			initialTab = 'activity';
		} else if (window.location.hash && window.location.hash.startsWith('#tab-')) {
			initialTab = window.location.hash.replace('#tab-', '');
		}

		let urlCleaned = false;
		['wpf_log_cleared', 'wpf_all_hidden', 'wpf_updated'].forEach((key) => {
			if (params.has(key)) {
				params.delete(key);
				urlCleaned = true;
			}
		});

		this.activateTab(initialTab, false);

		if (urlCleaned && window.history && typeof window.history.replaceState === 'function') {
			const cleanQuery = params.toString();
			const cleanUrl = `${window.location.pathname}${cleanQuery ? `?${cleanQuery}` : ''}#tab-${initialTab}`;
			window.history.replaceState(null, '', cleanUrl);
		}
	}

	activateTab(tabKey, updateHash) {
		const targetBtn = this.tabButtons.find((btn) => btn.dataset.tab === tabKey) || this.tabButtons[0];
		if (!targetBtn) {
			return;
		}

		const activeKey = targetBtn.dataset.tab;

		this.tabButtons.forEach((btn) => {
			const isActive = btn.dataset.tab === activeKey;
			btn.classList.toggle('is-active', isActive);
			btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
		});

		this.tabPanels.forEach((panel) => {
			panel.hidden = panel.dataset.tabPanel !== activeKey;
		});

		if (this.activeViewTitle && targetBtn.dataset.title) {
			this.activeViewTitle.textContent = targetBtn.dataset.title;
		}
		if (this.activeViewSubtitle && targetBtn.dataset.subtitle) {
			this.activeViewSubtitle.textContent = targetBtn.dataset.subtitle;
		}
		if (this.submitBar) {
			this.submitBar.hidden = activeKey === 'activity' || activeKey === 'about';
		}

		if (updateHash && window.history && typeof window.history.replaceState === 'function') {
			window.history.replaceState(null, '', `#tab-${activeKey}`);
		}
	}

	bindAjaxSave() {
		if (!this.settingsForm || !this.l10n.ajaxUrl || !this.l10n.ajaxNonce) {
			return;
		}

		this.settingsForm.addEventListener('submit', (event) => {
			event.preventDefault();
			this.saveSettingsAjax();
		});
	}

	async saveSettingsAjax() {
		if (this.isSaving || !this.settingsForm) {
			return;
		}

		this.isSaving = true;

		this.saveButtons.forEach((btn) => {
			btn.disabled = true;
			const labelSpan = btn.querySelector('span');
			if (labelSpan) {
				labelSpan.textContent = this.l10n.saving || 'Saving...';
			}
		});

		const formData = new FormData(this.settingsForm);
		formData.set('action', 'wpf_save_settings');
		formData.set('wpf_ajax_nonce', this.l10n.ajaxNonce);
		if (this.l10n.isNetwork) {
			formData.set('wpf_is_network', '1');
		}

		const controller = new AbortController();
		const timeoutId = window.setTimeout(() => controller.abort(), 15000);

		try {
			const response = await window.fetch(this.l10n.ajaxUrl, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin',
				signal: controller.signal,
			});

			const result = await response.json();

			if (!response.ok || !result || !result.success) {
				const errMsg = (result && result.data && result.data.message)
					? result.data.message
					: (this.l10n.saveError || 'Could not save settings.');
				this.showToast(errMsg, 'warning');
				return;
			}

			const data = result.data || {};
			this.updateHiddenCount();
			this.updateGroupsCount();

			if (this.hardeningPill && this.hardeningLabel && typeof data.hardening_label === 'string') {
				this.hardeningLabel.textContent = data.hardening_label;
				this.hardeningPill.classList.toggle('is-hardened', Boolean(data.is_hardened));
				if (this.hardeningDot) {
					this.hardeningDot.classList.toggle('is-green', Boolean(data.is_hardened));
					this.hardeningDot.classList.toggle('is-slate', !data.is_hardened);
				}
			}

			if (Array.isArray(data.whitelisted_users)) {
				const allowedIds = data.whitelisted_users.map(String);
				document.querySelectorAll('input[name="wpf_whitelisted_users[]"]').forEach((cb) => {
					cb.checked = allowedIds.includes(cb.value);
				});
			}

			const baseMsg = data.message || this.l10n.saved || 'Settings saved.';
			const fullMsg = data.notice ? `${baseMsg} — ${data.notice}` : baseMsg;
			this.showToast(fullMsg, 'success');

			if (data.menu_changed && data.redirect_url) {
				window.setTimeout(() => {
					window.location.href = data.redirect_url + window.location.hash;
				}, 600);
			}
		} catch (error) {
			this.showToast(this.l10n.saveError || 'Could not save settings. Please try again.', 'warning');
		} finally {
			window.clearTimeout(timeoutId);
			this.isSaving = false;
			this.saveButtons.forEach((btn) => {
				btn.disabled = false;
				const labelSpan = btn.querySelector('span');
				if (labelSpan) {
					labelSpan.textContent = this.l10n.saveLabel || 'Save Settings';
				}
			});
		}
	}

	showToast(message, variant = 'info') {
		if (!this.toastEl || !message) {
			return;
		}

		this.toastEl.textContent = message;
		this.toastEl.classList.remove('is-warning', 'is-success');
		if (variant === 'warning' || variant === 'success') {
			this.toastEl.classList.add(`is-${variant}`);
		}
		this.toastEl.hidden = false;

		if (this.toastTimer) {
			window.clearTimeout(this.toastTimer);
		}
		this.toastTimer = window.setTimeout(() => {
			this.toastEl.hidden = true;
		}, 5000);
	}

	openConfirmDialog({ title, message, confirmLabel, onConfirm }) {
		if (!this.dialog || typeof this.dialog.showModal !== 'function') {
			onConfirm();
			return;
		}

		this.dialogTitle.textContent = title;
		this.dialogMessage.textContent = message;
		this.dialogConfirm.textContent = confirmLabel;
		this.pendingConfirmCallback = onConfirm;
		this.dialog.showModal();
		this.dialogCancel.focus();
	}

	bindDialog() {
		if (!this.dialog) {
			return;
		}

		this.dialogCancel.addEventListener('click', () => {
			this.pendingConfirmCallback = null;
			this.dialog.close();
		});

		this.dialogConfirm.addEventListener('click', () => {
			const cb = this.pendingConfirmCallback;
			this.pendingConfirmCallback = null;
			this.dialog.close();
			if (typeof cb === 'function') {
				cb();
			}
		});

		this.dialog.addEventListener('click', (event) => {
			if (event.target === this.dialog) {
				this.pendingConfirmCallback = null;
				this.dialog.close();
			}
		});
	}

	getFilterMode() {
		const checked = this.filterModeRadios.find((r) => r.checked);
		return checked ? checked.value : 'blacklist';
	}

	bindFilterMode() {
		if (this.filterModeRadios.length === 0) {
			return;
		}

		const syncModeUI = () => {
			const mode = this.getFilterMode();
			this.filterModeRadios.forEach((radio) => {
				const label = radio.closest('.wpf-mode-option');
				if (label) {
					label.classList.toggle('is-active', radio.checked);
				}
			});
			if (this.modeDescEl) {
				this.modeDescEl.textContent = mode === 'whitelist'
					? 'Whitelist mode: ONLY checked plugins remain visible on the Plugins list; all unchecked plugins are hidden.'
					: 'Blacklist mode: Checked plugins are hidden from the Plugins list while staying active and functional.';
			}
			this.updateHiddenCount();
			this.applyFilters();
		};

		this.filterModeRadios.forEach((radio) => {
			radio.addEventListener('change', syncModeUI);
		});
	}

	bindPluginNotesSearch() {
		if (!this.notesSearchInput || this.noteRows.length === 0) {
			return;
		}

		this.notesSearchInput.addEventListener('input', () => {
			const query = this.notesSearchInput.value.trim().toLowerCase();
			let visible = 0;
			this.noteRows.forEach((row) => {
				const name = row.dataset.notePlugin || '';
				const match = query === '' || name.includes(query);
				row.hidden = !match;
				if (match) {
					visible += 1;
				}
			});
			if (this.emptyNotesSearchEl) {
				this.emptyNotesSearchEl.hidden = visible > 0;
			}
		});
	}

	bindPluginFiltering() {
		if (this.searchInput) {
			this.searchInput.addEventListener('input', () => this.applyFilters());
		}

		this.filterPills.forEach((pill) => {
			pill.addEventListener('click', () => {
				this.activeFilter = pill.dataset.filter || 'all';
				this.filterPills.forEach((btn) => btn.classList.toggle('is-active', btn === pill));
				this.applyFilters();
			});
		});

		if (this.toggleSelectAll) {
			this.toggleSelectAll.addEventListener('change', () => {
				const shouldCheck = this.toggleSelectAll.checked;
				this.getVisibleCheckboxes().forEach((cb) => {
					cb.checked = shouldCheck;
				});
				this.updateHiddenCount();
				if (this.activeFilter === 'hidden') {
					this.applyFilters();
				}
			});
		}

		this.pluginCheckboxes.forEach((cb) => {
			cb.addEventListener('change', () => {
				this.updateHiddenCount();
				this.updateSelectAllState();
				if (this.activeFilter === 'hidden') {
					this.applyFilters();
				}
			});
		});
	}

	getVisibleCheckboxes() {
		return this.pluginItems
			.filter((item) => !item.hidden)
			.map((item) => item.querySelector('input[type="checkbox"]'))
			.filter(Boolean);
	}

	applyFilters() {
		const query = this.searchInput ? this.searchInput.value.trim().toLowerCase() : '';
		let visibleCount = 0;

		this.pluginItems.forEach((item) => {
			const name = item.dataset.pluginName || '';
			const status = item.dataset.status || 'inactive';
			const checkbox = item.querySelector('input[type="checkbox"]');
			const isChecked = checkbox ? checkbox.checked : false;

			const matchesQuery = query === '' || name.includes(query);
			let matchesFilter = true;

			if (this.activeFilter === 'active') {
				matchesFilter = status === 'active';
			} else if (this.activeFilter === 'inactive') {
				matchesFilter = status === 'inactive';
			} else if (this.activeFilter === 'hidden') {
				const mode = this.getFilterMode();
				matchesFilter = mode === 'whitelist' ? !isChecked : isChecked;
			}

			const visible = matchesQuery && matchesFilter;
			item.hidden = !visible;
			if (visible) {
				visibleCount += 1;
			}
		});

		if (this.emptySearchEl) {
			this.emptySearchEl.hidden = visibleCount > 0;
		}

		this.updateSelectAllState();
	}

	updateHiddenCount() {
		const checkedCount = this.pluginCheckboxes.filter((cb) => cb.checked).length;
		const total = this.pluginCheckboxes.length;
		const isWhitelist = this.getFilterMode() === 'whitelist';
		const count = isWhitelist ? Math.max(0, total - checkedCount) : checkedCount;
		const visibleCount = Math.max(0, total - count);

		if (this.hiddenCountEl) {
			this.hiddenCountEl.textContent = String(count);
		}
		if (this.kpiHiddenEl) {
			this.kpiHiddenEl.textContent = String(count);
		}
		if (this.pillHiddenMeta) {
			this.pillHiddenMeta.hidden = count === 0;
		}
		if (this.filterPillHidden) {
			this.filterPillHidden.hidden = count === 0;
			if (count === 0 && this.activeFilter === 'hidden') {
				this.activeFilter = 'all';
				this.filterPills.forEach((btn) => btn.classList.toggle('is-active', btn.dataset.filter === 'all'));
				this.applyFilters();
			}
		}
		if (this.kpiVisibleEl) {
			this.kpiVisibleEl.textContent = String(visibleCount);
		}
		if (this.visibleFooterEl) {
			this.visibleFooterEl.hidden = visibleCount === 0;
		}
		if (this.resetHiddenBtn) {
			this.resetHiddenBtn.hidden = count === 0;
		}
	}

	updateGroupsCount() {
		if (!this.groupsContainer) {
			return;
		}
		const count = this.groupsContainer.querySelectorAll('.wpf-group-item').length;
		if (this.kpiGroupsEl) {
			this.kpiGroupsEl.textContent = String(count);
		}
		if (this.pillGroupsMeta) {
			this.pillGroupsMeta.hidden = count === 0;
		}
	}

	updateSelectAllState() {
		if (!this.toggleSelectAll) {
			return;
		}
		const visible = this.getVisibleCheckboxes();
		this.toggleSelectAll.checked = visible.length > 0 && visible.every((cb) => cb.checked);
	}

	bindPresets() {
		if (this.hideInactiveBtn) {
			this.hideInactiveBtn.addEventListener('click', () => {
				let changed = 0;
				this.pluginItems.forEach((item) => {
					if (item.dataset.status === 'inactive') {
						const cb = item.querySelector('input[type="checkbox"]');
						if (cb) {
							cb.checked = true;
							changed += 1;
						}
					}
				});

				this.updateHiddenCount();
				this.updateSelectAllState();
				if (this.activeFilter === 'hidden') {
					this.applyFilters();
				}

				if (changed > 0) {
					this.showToast(this.l10n.inactiveSelected || 'Inactive plugins selected.', 'success');
				} else {
					this.showToast(this.l10n.noInactiveFound || 'No inactive plugins found.', 'warning');
				}
			});
		}

		if (this.resetHiddenBtn) {
			this.resetHiddenBtn.addEventListener('click', () => {
				this.openConfirmDialog({
					title: this.l10n.confirmResetTitle || 'Unhide All Plugins?',
					message: this.l10n.confirmResetMessage || 'This will unhide all plugins and save your settings immediately.',
					confirmLabel: this.l10n.confirmResetAction || 'Unhide All',
					onConfirm: () => {
						const isWhitelist = this.getFilterMode() === 'whitelist';
						this.pluginCheckboxes.forEach((cb) => {
							cb.checked = isWhitelist;
						});
						this.updateHiddenCount();
						this.updateSelectAllState();
						this.saveSettingsAjax();
					},
				});
			});
		}
	}

	bindFolderToggles() {
		if (!this.toggleSelectAllFolders || this.folderCheckboxes.length === 0) {
			return;
		}

		const syncState = () => {
			this.toggleSelectAllFolders.checked = this.folderCheckboxes.every((cb) => cb.checked);
		};

		syncState();
		this.toggleSelectAllFolders.addEventListener('change', () => {
			const checked = this.toggleSelectAllFolders.checked;
			this.folderCheckboxes.forEach((cb) => {
				cb.checked = checked;
			});
		});

		this.folderCheckboxes.forEach((cb) => {
			cb.addEventListener('change', syncState);
		});
	}

	bindVisibilityMode() {
		if (!this.visibilitySelect || !this.hiddenRolesWrap) {
			return;
		}

		const updateVisibility = () => {
			this.hiddenRolesWrap.hidden = this.visibilitySelect.value !== 'specific_roles';
		};

		updateVisibility();
		this.visibilitySelect.addEventListener('change', updateVisibility);
	}

	slugify(text) {
		return text
			.toLowerCase()
			.trim()
			.replace(/[^a-z0-9]+/g, '-')
			.replace(/^-+|-+$/g, '');
	}

	bindCustomGroups() {
		if (!this.groupsContainer) {
			return;
		}

		this.groupsContainer.addEventListener('click', (event) => {
			const removeBtn = event.target.closest('.wpf-remove-group-btn');
			if (!removeBtn) {
				return;
			}
			const groupCard = removeBtn.closest('.wpf-group-item');
			if (!groupCard) {
				return;
			}

			this.openConfirmDialog({
				title: this.l10n.confirmDeleteGroup || 'Remove this custom plugin group?',
				message: this.l10n.confirmDeleteMessage || 'Only the custom tab will be removed.',
				confirmLabel: this.l10n.confirmDeleteAction || 'Remove Group',
				onConfirm: () => {
					groupCard.remove();
					this.updateGroupsCount();
					this.showToast(this.l10n.groupRemoved || 'Group removed.', 'success');
				},
			});
		});

		if (!this.addGroupBtn || !this.newGroupInput || !this.groupTemplate) {
			return;
		}

		const handleAddGroup = () => {
			const rawName = this.newGroupInput.value.trim();
			if (!rawName) {
				this.showToast(this.l10n.groupNameRequired || 'Please enter a group name.', 'warning');
				this.newGroupInput.focus();
				return;
			}

			const slug = this.slugify(rawName);
			const existingSlugs = Array.from(
				this.groupsContainer.querySelectorAll('input[name$="[slug]"]')
			).map((input) => input.value);

			if (existingSlugs.includes(slug)) {
				this.showToast(this.l10n.groupExists || 'A group with that name already exists.', 'warning');
				this.newGroupInput.focus();
				return;
			}

			const nextIndex = Date.now();
			const fragment = this.groupTemplate.content.cloneNode(true);
			const card = fragment.querySelector('.wpf-group-item');

			card.dataset.groupIndex = String(nextIndex);

			const nameInput = card.querySelector('.wpf-group-name-input');
			nameInput.name = `wpf_plugin_groups[${nextIndex}][name]`;
			nameInput.value = rawName;

			const slugInput = card.querySelector('input[type="hidden"]');
			slugInput.name = `wpf_plugin_groups[${nextIndex}][slug]`;
			slugInput.value = slug;

			card.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
				cb.name = `wpf_plugin_groups[${nextIndex}][plugins][]`;
			});

			this.groupsContainer.appendChild(fragment);
			this.newGroupInput.value = '';
			this.updateGroupsCount();
			this.showToast(this.l10n.groupAdded || 'Custom group added.', 'success');
		};

		this.addGroupBtn.addEventListener('click', handleAddGroup);
		this.newGroupInput.addEventListener('keydown', (event) => {
			if (event.key === 'Enter') {
				event.preventDefault();
				handleAddGroup();
			}
		});
	}

	bindExportImport() {
		if (this.exportBtn && this.l10n.ajaxUrl && this.l10n.exportImportNonce) {
			this.exportBtn.addEventListener('click', () => this.exportSettingsAjax());
		}

		if (this.importFileInput && this.importBtn) {
			this.importFileInput.addEventListener('change', () => {
				this.importBtn.disabled = !(this.importFileInput.files && this.importFileInput.files.length > 0);
			});

			this.importBtn.addEventListener('click', () => {
				const file = this.importFileInput.files && this.importFileInput.files[0];
				if (!file) {
					this.showToast(this.l10n.importSelectFile || 'Please select a JSON file first.', 'warning');
					return;
				}

				const reader = new FileReader();
				reader.onload = () => {
					const rawText = String(reader.result || '');
					try {
						const parsed = JSON.parse(rawText);
						if (!parsed || typeof parsed !== 'object' || !parsed.settings) {
							this.showToast(this.l10n.importInvalidJson || 'Invalid WP Plugin Filter JSON file.', 'warning');
							return;
						}
					} catch (err) {
						this.showToast(this.l10n.importInvalidJson || 'Invalid JSON file.', 'warning');
						return;
					}

					this.openConfirmDialog({
						title: this.l10n.confirmImportTitle || 'Import Plugin Filter Settings?',
						message: this.l10n.confirmImportMessage || 'This will overwrite your current settings.',
						confirmLabel: this.l10n.confirmImportAction || 'Import Settings',
						onConfirm: () => this.importSettingsAjax(rawText),
					});
				};
				reader.readAsText(file);
			});
		}
	}

	async exportSettingsAjax() {
		if (!this.exportBtn) {
			return;
		}
		this.exportBtn.disabled = true;

		const formData = new FormData();
		formData.set('action', 'wpf_export_settings');
		formData.set('wpf_ei_nonce', this.l10n.exportImportNonce);
		if (this.l10n.isNetwork) {
			formData.set('wpf_is_network', '1');
		}

		const controller = new AbortController();
		const timeoutId = window.setTimeout(() => controller.abort(), 15000);

		try {
			const response = await window.fetch(this.l10n.ajaxUrl, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin',
				signal: controller.signal,
			});
			const result = await response.json();
			if (!response.ok || !result || !result.success || !result.data) {
				this.showToast(this.l10n.exportError || 'Could not export settings.', 'warning');
				return;
			}

			const blob = new Blob([JSON.stringify(result.data.payload, null, 2)], { type: 'application/json' });
			const url = window.URL.createObjectURL(blob);
			const link = document.createElement('a');
			link.href = url;
			link.download = result.data.filename || 'wp-plugin-filter-settings.json';
			document.body.appendChild(link);
			link.click();
			link.remove();
			window.URL.revokeObjectURL(url);

			this.showToast(this.l10n.exportSuccess || 'Settings exported as JSON.', 'success');
		} catch (error) {
			this.showToast(this.l10n.exportError || 'Could not export settings.', 'warning');
		} finally {
			window.clearTimeout(timeoutId);
			this.exportBtn.disabled = false;
		}
	}

	async importSettingsAjax(rawJson) {
		if (!this.importBtn) {
			return;
		}
		this.importBtn.disabled = true;

		const formData = new FormData();
		formData.set('action', 'wpf_import_settings');
		formData.set('wpf_ei_nonce', this.l10n.exportImportNonce);
		formData.set('wpf_import_json', rawJson);
		if (this.l10n.isNetwork) {
			formData.set('wpf_is_network', '1');
		}

		const controller = new AbortController();
		const timeoutId = window.setTimeout(() => controller.abort(), 15000);

		try {
			const response = await window.fetch(this.l10n.ajaxUrl, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin',
				signal: controller.signal,
			});
			const result = await response.json();
			if (!response.ok || !result || !result.success) {
				const errMsg = (result && result.data && result.data.message)
					? result.data.message
					: (this.l10n.importInvalidJson || 'Could not import settings.');
				this.showToast(errMsg, 'warning');
				this.importBtn.disabled = false;
				return;
			}

			this.showToast((result.data && result.data.message) || 'Settings imported.', 'success');
			window.setTimeout(() => {
				const targetUrl = (result.data && result.data.redirect_url) ? result.data.redirect_url : window.location.pathname + window.location.search;
				window.location.href = targetUrl + '#tab-plugins';
			}, 900);
		} catch (error) {
			this.showToast(this.l10n.saveError || 'Could not import settings.', 'warning');
			this.importBtn.disabled = false;
		} finally {
			window.clearTimeout(timeoutId);
		}
	}

	bindActivityLog() {
		if (this.logFilterPills.length > 0) {
			this.logFilterPills.forEach((pill) => {
				pill.addEventListener('click', () => {
					const filter = pill.dataset.logFilter || 'all';
					this.logFilterPills.forEach((btn) => btn.classList.toggle('is-active', btn === pill));

					let visibleRows = 0;
					this.logRows.forEach((row) => {
						const match = filter === 'all' || row.dataset.logAction === filter;
						row.hidden = !match;
						if (match) {
							visibleRows += 1;
						}
					});

					if (this.emptyLogFilterEl) {
						this.emptyLogFilterEl.hidden = visibleRows > 0;
					}
				});
			});
		}

		if (this.clearLogBtn && this.clearLogForm) {
			this.clearLogBtn.addEventListener('click', () => {
				this.openConfirmDialog({
					title: this.l10n.confirmClearLogTitle || 'Clear Activity Log?',
					message: this.l10n.confirmClearLogMessage || 'This will permanently delete all recorded plugin events.',
					confirmLabel: this.l10n.confirmClearLogAction || 'Clear Log',
					onConfirm: () => {
						this.clearActivityLogAjax();
					},
				});
			});
		}
	}

	async clearActivityLogAjax() {
		if (!this.clearLogForm || !this.l10n.ajaxUrl) {
			if (this.clearLogForm) {
				this.clearLogForm.submit();
			}
			return;
		}

		if (this.clearLogBtn) {
			this.clearLogBtn.disabled = true;
		}

		const formData = new FormData(this.clearLogForm);
		formData.set('action', 'wpf_clear_activity_log');
		if (this.l10n.isNetwork) {
			formData.set('wpf_is_network', '1');
		}

		const controller = new AbortController();
		const timeoutId = window.setTimeout(() => controller.abort(), 15000);

		try {
			const response = await window.fetch(this.l10n.ajaxUrl, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin',
				signal: controller.signal,
			});

			const result = await response.json();
			if (!response.ok || !result || !result.success) {
				const errMsg = (result && result.data && result.data.message)
					? result.data.message
					: (this.l10n.saveError || 'Could not clear activity log.');
				this.showToast(errMsg, 'warning');
				if (this.clearLogBtn) {
					this.clearLogBtn.disabled = false;
				}
				return;
			}

			const panel = document.getElementById('wpf-panel-activity');
			if (panel) {
				const filters = panel.querySelector('.wpf-log-filters');
				const tableWrap = panel.querySelector('.wpf-table-container');
				if (filters) {
					filters.remove();
				}
				if (tableWrap) {
					tableWrap.remove();
				}
				if (this.emptyLogFilterEl) {
					this.emptyLogFilterEl.remove();
				}
				this.clearLogForm.remove();

				const emptyMsg = document.createElement('p');
				emptyMsg.className = 'wpf-empty-state';
				emptyMsg.textContent = (result.data && result.data.empty)
					? result.data.empty
					: 'No plugin activity recorded yet.';
				panel.appendChild(emptyMsg);
			}

			const tabCount = document.querySelector('#wpf-tab-btn-activity .wpf-tab-count');
			if (tabCount) {
				tabCount.remove();
			}

			this.showToast(
				(result.data && result.data.message) ? result.data.message : 'Plugin activity log cleared.',
				'success'
			);
		} catch (error) {
			this.showToast(this.l10n.saveError || 'Could not clear activity log.', 'warning');
			if (this.clearLogBtn) {
				this.clearLogBtn.disabled = false;
			}
		} finally {
			window.clearTimeout(timeoutId);
		}
	}
}

document.addEventListener('DOMContentLoaded', () => {
	new WPPluginFilterAdmin();
});
