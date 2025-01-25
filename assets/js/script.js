/**
 * Class representing the Plugin Filter functionality.
 */
class PluginFilter {

    /**
     * Constructor to initialize the PluginFilter class.
     */
    constructor() {
        // Get the "Toggle Select All" checkbox element.
        this.toggleSelectAll = document.getElementById('toggle_select_all');
        // Get all plugin checkboxes.
        this.checkboxes = document.querySelectorAll('input[name="wpf_plugins_to_hide[]"]');
        // Initialize event listeners.
        this.init();
    }

    /**
     * Initialize event listeners.
     */
    init() {
        // Set the initial state of the "Toggle Select All" checkbox.
        this.updateToggleSelectAllState();

        // Add event listener to the "Toggle Select All" checkbox.
        this.toggleSelectAll.addEventListener('change', () => this.toggleAllCheckboxes());

        // Add event listeners to individual plugin checkboxes.
        this.checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', () => this.updateToggleSelectAllState());
        });
    }

    /**
     * Update the state of the "Toggle Select All" checkbox.
     */
    updateToggleSelectAllState() {
        // Check if all plugin checkboxes are checked.
        const allChecked = Array.from(this.checkboxes).every(checkbox => checkbox.checked);
        // Set the state of the "Toggle Select All" checkbox.
        this.toggleSelectAll.checked = allChecked;
    }

    /**
     * Toggle all plugin checkboxes based on the "Toggle Select All" checkbox state.
     */
    toggleAllCheckboxes() {
        // Get the state of the "Toggle Select All" checkbox.
        const isChecked = this.toggleSelectAll.checked;
        // Set the state of all plugin checkboxes.
        this.checkboxes.forEach(checkbox => checkbox.checked = isChecked);
    }
}

// Initialize the PluginFilter class once the DOM content is fully loaded.
document.addEventListener('DOMContentLoaded', () => {
    new PluginFilter();
});