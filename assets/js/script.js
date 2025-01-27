class PluginFilter {

    constructor() {
        // Plugin-related elements
        this.toggleSelectAll = document.getElementById('toggle_select_all');
        this.checkboxes = document.querySelectorAll('input[name="wpf_plugins_to_hide[]"]');

        // Folder-related elements
        this.toggleSelectAllFolders = document.getElementById('toggle_select_all_folders');
        this.folderCheckboxes = document.querySelectorAll('input[name="wpf_hide_unused_plugin_status[]"]');

        // Initialize event listeners
        this.init();
    }

    init() {
        // Initialize for plugins
        if (this.toggleSelectAll) {
            this.updateToggleSelectAllState(this.checkboxes, this.toggleSelectAll);
            this.toggleSelectAll.addEventListener('change', () => this.toggleAllCheckboxes(this.checkboxes, this.toggleSelectAll));
            this.checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', () => this.updateToggleSelectAllState(this.checkboxes, this.toggleSelectAll));
            });
        }

        // Initialize for folders
        if (this.toggleSelectAllFolders) {
            this.updateToggleSelectAllState(this.folderCheckboxes, this.toggleSelectAllFolders);
            this.toggleSelectAllFolders.addEventListener('change', () => this.toggleAllCheckboxes(this.folderCheckboxes, this.toggleSelectAllFolders));
            this.folderCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', () => this.updateToggleSelectAllState(this.folderCheckboxes, this.toggleSelectAllFolders));
            });
        }
    }

    updateToggleSelectAllState(checkboxes, toggleSelectAll) {
        const allChecked = Array.from(checkboxes).every(checkbox => checkbox.checked);
        toggleSelectAll.checked = allChecked;
    }

    toggleAllCheckboxes(checkboxes, toggleSelectAll) {
        const isChecked = toggleSelectAll.checked;
        checkboxes.forEach(checkbox => checkbox.checked = isChecked);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    new PluginFilter();
});
