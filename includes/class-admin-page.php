<?php
/**
 * Admin Page class for Bulk Plugin Installer
 *
 * @package BulkPluginInstaller
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPI_Admin_Page
 *
 * Renders the admin interface
 */
class BPI_Admin_Page {

    /**
     * Render the admin page
     */
    public function render() {
        $this->render_header();
        $this->render_upload_area();
        $this->render_file_list();
        $this->render_options();
        $this->render_actions();
        $this->render_log_area();
    }

    /**
     * Render page header
     */
    private function render_header() {
        ?>
        <div class="wrap bpi-wrap">
            <h1 class="bpi-title">
                <span class="dashicons dashicons-admin-plugins"></span>
                <?php echo esc_html__('Bulk Plugin Installer', 'bulk-plugin-installer'); ?>
            </h1>
            <p class="bpi-description">
                <?php echo esc_html__('Upload and install multiple WordPress plugins at once using drag & drop.', 'bulk-plugin-installer'); ?>
            </p>
        <?php
    }

    /**
     * Render upload area
     */
    private function render_upload_area() {
        ?>
        <div class="bpi-upload-area" id="bpi-upload-area">
            <div class="bpi-upload-content">
                <span class="dashicons dashicons-upload bpi-upload-icon"></span>
                <p class="bpi-upload-text" id="bpi-upload-text">
                    <?php echo esc_html__('Drop plugin ZIP files here', 'bulk-plugin-installer'); ?>
                </p>
                <p class="bpi-upload-subtext">
                    <?php echo esc_html__('or click to select files', 'bulk-plugin-installer'); ?>
                </p>
                <input type="file"
                       id="bpi-file-input"
                       name="bpi_files[]"
                       accept=".zip"
                       multiple
                       class="bpi-file-input">
            </div>
        </div>
        <?php
    }

    /**
     * Render file list area
     */
    private function render_file_list() {
        ?>
        <div class="bpi-file-list-container">
            <h3 class="bpi-section-title">
                <?php echo esc_html__('Plugin Queue', 'bulk-plugin-installer'); ?>
                <span class="bpi-file-count" id="bpi-file-count">(0)</span>
            </h3>
            <div class="bpi-file-list" id="bpi-file-list">
                <p class="bpi-empty-message" id="bpi-empty-message">
                    <?php echo esc_html__('No plugins added yet. Drag and drop ZIP files above.', 'bulk-plugin-installer'); ?>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Render options area
     */
    private function render_options() {
        ?>
        <div class="bpi-options">
            <label class="bpi-checkbox-label">
                <input type="checkbox" id="bpi-auto-activate" name="auto_activate" value="1">
                <span class="bpi-checkbox-text">
                    <?php echo esc_html__('Activate plugins after installation', 'bulk-plugin-installer'); ?>
                </span>
            </label>
        </div>
        <?php
    }

    /**
     * Render action buttons
     */
    private function render_actions() {
        ?>
        <div class="bpi-actions">
            <button type="button" id="bpi-install-btn" class="button button-primary button-large bpi-install-btn" disabled>
                <span class="dashicons dashicons-update bpi-spinner"></span>
                <span class="bpi-btn-text"><?php echo esc_html__('Install Plugins', 'bulk-plugin-installer'); ?></span>
            </button>
            <button type="button" id="bpi-clear-btn" class="button button-secondary bpi-clear-btn">
                <?php echo esc_html__('Clear Queue', 'bulk-plugin-installer'); ?>
            </button>
        </div>
        <?php
    }

    /**
     * Render log area
     */
    private function render_log_area() {
        ?>
        <div class="bpi-log-container" id="bpi-log-container" style="display: none;">
            <h3 class="bpi-section-title">
                <?php echo esc_html__('Installation Log', 'bulk-plugin-installer'); ?>
            </h3>
            <div class="bpi-progress-bar">
                <div class="bpi-progress-fill" id="bpi-progress-fill"></div>
                <span class="bpi-progress-text" id="bpi-progress-text">0%</span>
            </div>
            <div class="bpi-log-list" id="bpi-log-list">
                <!-- Log entries will be inserted here -->
            </div>
            <div class="bpi-summary" id="bpi-summary" style="display: none;">
                <!-- Summary will be inserted here -->
            </div>
            <div class="bpi-complete-actions" id="bpi-complete-actions" style="display: none;">
                <a href="<?php echo esc_url(admin_url('plugins.php')); ?>" class="button button-secondary">
                    <?php echo esc_html__('Go to Plugins', 'bulk-plugin-installer'); ?>
                </a>
                <button type="button" id="bpi-new-install-btn" class="button button-primary">
                    <?php echo esc_html__('Start New Installation', 'bulk-plugin-installer'); ?>
                </button>
            </div>
        </div>
        <?php
    }
}
