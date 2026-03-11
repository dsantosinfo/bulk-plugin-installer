<?php
/**
 * Installer class for Bulk Plugin Installer
 *
 * @package BulkPluginInstaller
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPI_Installer
 *
 * Handles the installation of plugins
 */
class BPI_Installer {

    /**
     * Logger instance
     *
     * @var BPI_Logger
     */
    private $logger;

    /**
     * Auto-activate plugins after installation
     *
     * @var bool
     */
    private $auto_activate = false;

    /**
     * Constructor
     *
     * @param BPI_Logger $logger Logger instance
     */
    public function __construct($logger) {
        $this->logger = $logger;
    }

    /**
     * Set auto-activate option
     *
     * @param bool $activate Whether to auto-activate
     */
    public function set_auto_activate($activate) {
        $this->auto_activate = (bool) $activate;
    }

    /**
     * Install a single plugin
     *
     * @param string $file_path Full path to the ZIP file
     * @return array Installation result
     */
    public function install($file_path) {
        $result = array(
            'success' => false,
            'plugin_name' => '',
            'message' => '',
            'status' => 'error',
        );

        // Validate file exists
        if (!file_exists($file_path)) {
            $result['message'] = __('Plugin file not found.', 'bulk-plugin-installer');
            return $result;
        }

        // Validate file type
        if (!$this->is_valid_zip($file_path)) {
            $result['message'] = __('Invalid file type. Only ZIP files are allowed.', 'bulk-plugin-installer');
            return $result;
        }

        // Get plugin info before installation
        $plugin_info = $this->get_plugin_info_from_zip($file_path);
        $plugin_name = $plugin_info['name'] ? $plugin_info['name'] : basename($file_path, '.zip');
        $result['plugin_name'] = $plugin_name;

        // Include required WordPress files
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

        // Initialize WP_Filesystem
        global $wp_filesystem;
        if (!WP_Filesystem()) {
            $result['message'] = __('Could not initialize filesystem access.', 'bulk-plugin-installer');
            return $result;
        }

        // Load the skin class after WordPress upgrader classes are loaded
        require_once BPI_PATH . 'includes/class-skin.php';

        // Check if plugin already exists
        if ($plugin_info['plugin_file']) {
            $existing_plugin = $this->check_plugin_exists($plugin_info['plugin_file']);
            if ($existing_plugin) {
                // Plugin exists - perform UPDATE instead of install
                return $this->update_existing_plugin(
                    $file_path,
                    $plugin_info['plugin_file'],
                    $plugin_name,
                    $result
                );
            }
        }

        // Create upgrader instance
        $upgrader = new Plugin_Upgrader(new BPI_Skin());

        // Install the plugin
        $install_result = $upgrader->install($file_path);

        // Get error messages from skin
        $errors = $upgrader->skin->get_errors();
        $feedback = $upgrader->skin->get_feedback();

        if (is_wp_error($install_result)) {
            $result['message'] = $install_result->get_error_message();
            return $result;
        }

        if (true === $install_result) {
            $result['success'] = true;
            $result['status'] = 'installed';
            $result['message'] = sprintf(
                /* translators: %s: plugin name */
                __('Plugin "%s" installed successfully.', 'bulk-plugin-installer'),
                $plugin_name
            );

            // Find the installed plugin file
            $plugin_file = $this->find_installed_plugin($plugin_info['plugin_file'], $plugin_info['folder_name']);

            // Auto-activate if requested
            if ($this->auto_activate && $plugin_file) {
                $activation = $this->activate_plugin($plugin_file);
                if ($activation['success']) {
                    $result['status'] = 'activated';
                    $result['message'] = sprintf(
                        /* translators: %s: plugin name */
                        __('Plugin "%s" installed and activated successfully.', 'bulk-plugin-installer'),
                        $plugin_name
                    );
                } else {
                    $result['message'] .= ' ' . $activation['message'];
                }
            }
        } else {
            $error_message = !empty($errors) ? implode(' ', $errors) : __('Installation failed.', 'bulk-plugin-installer');
            $result['message'] = $error_message;

            // Log detailed feedback for debugging
            if (!empty($feedback)) {
                error_log('BPI Install Feedback: ' . implode(' | ', $feedback));
            }
        }

        return $result;
    }

    /**
     * Update an existing plugin
     *
     * @param string $file_path Path to ZIP file
     * @param string $plugin_file Plugin file path
     * @param string $plugin_name Plugin name
     * @param array $result Result array to populate
     * @return array Installation result
     */
    private function update_existing_plugin($file_path, $plugin_file, $plugin_name, $result) {
        // Load the skin class after WordPress upgrader classes are loaded
        require_once BPI_PATH . 'includes/class-skin.php';

        // Get plugin data to compare versions
        $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin_file, false, true);
        $installed_version = isset($plugin_data['Version']) ? $plugin_data['Version'] : '';

        // Get version from ZIP
        $zip_version = $this->get_version_from_zip($file_path);

        // Create upgrader instance
        $upgrader = new Plugin_Upgrader(new BPI_Skin());

        // For local file updates, we need to use a different approach
        // The upgrade() method is designed for remote packages from WordPress.org
        // We'll use run() with a custom upgrader skin for local file updates
        
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';
        
        // Use the upgrade_plugin_from_upload() method which handles local files
        $upgrade_result = $upgrader->upgrade(
            $plugin_file,
            array(
                'package' => $file_path,
                'clear_update_cache' => true,
                'is_overwrite' => true,
            )
        );

        // Get error messages from skin
        $errors = $upgrader->skin->get_errors();
        $feedback = $upgrader->skin->get_feedback();

        // Check for specific "package not available" error
        if (is_wp_error($upgrade_result)) {
            $error_code = $upgrade_result->get_error_code();
            $error_message = $upgrade_result->get_error_message();
            
            // If it's a package error, try alternative update method
            if ($error_code === 'no_package' || strpos($error_message, 'não está disponível') !== false || strpos($error_message, 'not available') !== false) {
                // Try to update by copying files manually
                return $this->update_plugin_manually($file_path, $plugin_file, $plugin_name, $installed_version, $zip_version, $result);
            }
            
            $result['message'] = $error_message;
            error_log('BPI Update Error: ' . $result['message']);
            return $result;
        }

        if (true === $upgrade_result) {
            $result['success'] = true;
            $result['status'] = 'updated';

            $version_msg = '';
            if ($installed_version && $zip_version) {
                $version_msg = sprintf(
                    /* translators: 1: old version, 2: new version */
                    __('(%1$s → %2$s)', 'bulk-plugin-installer'),
                    $installed_version,
                    $zip_version
                );
            }

            $result['message'] = sprintf(
                /* translators: %s: plugin name */
                __('Plugin "%s" updated successfully %s.', 'bulk-plugin-installer'),
                $plugin_name,
                $version_msg
            );

            // Auto-activate if requested (plugin should already be active)
            if ($this->auto_activate) {
                if (is_plugin_active($plugin_file)) {
                    $result['status'] = 'activated';
                    $result['message'] = sprintf(
                        /* translators: %s: plugin name */
                        __('Plugin "%s" updated and is still active.', 'bulk-plugin-installer'),
                        $plugin_name
                    );
                } else {
                    $activation = $this->activate_plugin($plugin_file);
                    if ($activation['success']) {
                        $result['status'] = 'activated';
                        $result['message'] = sprintf(
                            /* translators: %s: plugin name */
                            __('Plugin "%s" updated and activated successfully.', 'bulk-plugin-installer'),
                            $plugin_name
                        );
                    }
                }
            }
        } else {
            $error_message = !empty($errors) ? implode(' ', $errors) : __('Update failed.', 'bulk-plugin-installer');
            $result['message'] = $error_message;
            error_log('BPI Update Failed: ' . $error_message);

            if (!empty($feedback)) {
                error_log('BPI Update Feedback: ' . implode(' | ', $feedback));
            }
        }

        return $result;
    }

    /**
     * Update plugin manually by extracting and copying files
     *
     * @param string $zip_file Path to ZIP file
     * @param string $plugin_file Plugin file path
     * @param string $plugin_name Plugin name
     * @param string $installed_version Current installed version
     * @param string $zip_version New version from ZIP
     * @param array $result Result array to populate
     * @return array Installation result
     */
    private function update_plugin_manually($zip_file, $plugin_file, $plugin_name, $installed_version, $zip_version, $result) {
        global $wp_filesystem;

        // Check if ZipArchive is available
        if (!class_exists('ZipArchive')) {
            $result['message'] = __('ZipArchive extension is not available.', 'bulk-plugin-installer');
            error_log('BPI Manual Update Failed: ZipArchive not available');
            return $result;
        }

        $zip = new ZipArchive();
        if ($zip->open($zip_file) !== true) {
            $result['message'] = __('Failed to open ZIP file.', 'bulk-plugin-installer');
            error_log('BPI Manual Update Failed: Cannot open ZIP');
            return $result;
        }

        // Get plugin folder name
        $plugin_folder = dirname($plugin_file);
        $destination = WP_PLUGIN_DIR . '/' . $plugin_folder;

        // Backup current plugin (optional safety measure)
        $backup_dir = dirname($destination) . '/_backup_' . time();
        
        // Extract ZIP to temporary location
        $temp_dir = wp_tempnam();
        @unlink($temp_dir); // Remove temp file
        wp_mkdir_p($temp_dir);

        $extracted = $zip->extractTo($temp_dir);
        $zip->close();

        if (!$extracted) {
            $result['message'] = __('Failed to extract ZIP file.', 'bulk-plugin-installer');
            error_log('BPI Manual Update Failed: Cannot extract ZIP');
            return $result;
        }

        // Find the actual plugin folder in extracted files
        $extracted_files = glob($temp_dir . '/*', GLOB_ONLYDIR);
        if (empty($extracted_files)) {
            $result['message'] = __('Invalid plugin structure in ZIP file.', 'bulk-plugin-installer');
            error_log('BPI Manual Update Failed: No plugin folder found');
            return $result;
        }

        $source_folder = $extracted_files[0];

        // Remove old plugin files
        $this->delete_directory($destination);

        // Copy new files
        $this->copy_directory($source_folder, $destination);

        // Clean up temp files
        $this->delete_directory($temp_dir);

        // Verify installation
        if (!file_exists($destination)) {
            $result['message'] = __('Failed to copy plugin files.', 'bulk-plugin-installer');
            error_log('BPI Manual Update Failed: Destination not created');
            return $result;
        }

        // Clear opcode cache if available
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }

        // Success!
        $result['success'] = true;
        $result['status'] = 'updated';

        $version_msg = '';
        if ($installed_version && $zip_version) {
            $version_msg = sprintf(
                /* translators: 1: old version, 2: new version */
                __('(%1$s → %2$s)', 'bulk-plugin-installer'),
                $installed_version,
                $zip_version
            );
        }

        $result['message'] = sprintf(
            /* translators: %s: plugin name */
            __('Plugin "%s" updated successfully %s.', 'bulk-plugin-installer'),
            $plugin_name,
            $version_msg
        );

        // Auto-activate if requested
        if ($this->auto_activate) {
            if (is_plugin_active($plugin_file)) {
                $result['status'] = 'activated';
                $result['message'] = sprintf(
                    /* translators: %s: plugin name */
                    __('Plugin "%s" updated and is still active.', 'bulk-plugin-installer'),
                    $plugin_name
                );
            } else {
                $activation = $this->activate_plugin($plugin_file);
                if ($activation['success']) {
                    $result['status'] = 'activated';
                    $result['message'] = sprintf(
                        /* translators: %s: plugin name */
                        __('Plugin "%s" updated and activated successfully.', 'bulk-plugin-installer'),
                        $plugin_name
                    );
                }
            }
        }

        return $result;
    }

    /**
     * Recursively delete a directory
     *
     * @param string $dir Directory path
     * @return bool
     */
    private function delete_directory($dir) {
        if (!file_exists($dir)) {
            return true;
        }

        if (!is_dir($dir)) {
            return unlink($dir);
        }

        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }

            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->delete_directory($path);
            } else {
                unlink($path);
            }
        }

        return rmdir($dir);
    }

    /**
     * Recursively copy a directory
     *
     * @param string $source Source directory
     * @param string $destination Destination directory
     * @return bool
     */
    private function copy_directory($source, $destination) {
        if (!is_dir($source)) {
            return false;
        }

        wp_mkdir_p($destination);

        $dir = dir($source);
        while (false !== ($entry = $dir->read())) {
            if ($entry == '.' || $entry == '..') {
                continue;
            }

            $source_path = $source . DIRECTORY_SEPARATOR . $entry;
            $dest_path = $destination . DIRECTORY_SEPARATOR . $entry;

            if (is_dir($source_path)) {
                $this->copy_directory($source_path, $dest_path);
            } else {
                copy($source_path, $dest_path);
            }
        }

        $dir->close();
        return true;
    }

    /**
     * Get plugin version from ZIP file
     *
     * @param string $zip_file Path to ZIP file
     * @return string Version string or empty
     */
    private function get_version_from_zip($zip_file) {
        $version = '';

        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($zip_file) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $filename = $zip->getNameIndex($i);
                    if (preg_match('/\.php$/', $filename)) {
                        $content = $zip->getFromIndex($i);
                        if ($content && preg_match('/Version:\s*(.+)/i', $content, $matches)) {
                            $version = trim($matches[1]);
                            break;
                        }
                    }
                }
                $zip->close();
            }
        }

        return $version;
    }

    /**
     * Check if file is a valid ZIP
     *
     * @param string $file_path File path
     * @return bool
     */
    private function is_valid_zip($file_path) {
        $file_type = wp_check_filetype($file_path);
        return 'zip' === $file_type['ext'];
    }

    /**
     * Get plugin info from ZIP file
     *
     * @param string $zip_file Path to ZIP file
     * @return array Plugin info
     */
    private function get_plugin_info_from_zip($zip_file) {
        $info = array(
            'name' => '',
            'plugin_file' => '',
            'folder_name' => '',
        );

        // Use ZipArchive if available
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($zip_file) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $filename = $zip->getNameIndex($i);

                    // Find main plugin file
                    if (preg_match('/^([^\/]+)\/([^\/]+)\.php$/', $filename, $matches)) {
                        $folder = $matches[1];
                        $php_file = $matches[2] . '.php';

                        // Read file content to check for plugin header
                        $content = $zip->getFromIndex($i);
                        if ($content && preg_match('/Plugin Name:\s*(.+)/i', $content, $name_match)) {
                            $info['name'] = trim($name_match[1]);
                            $info['plugin_file'] = $folder . '/' . $php_file;
                            $info['folder_name'] = $folder;
                            break;
                        }
                    }
                }
                $zip->close();
            }
        }

        return $info;
    }

    /**
     * Check if plugin already exists
     *
     * @param string $plugin_file Plugin file path
     * @return bool
     */
    private function check_plugin_exists($plugin_file) {
        if (empty($plugin_file)) {
            return false;
        }

        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        $plugins = get_plugins();
        return isset($plugins[$plugin_file]);
    }

    /**
     * Find installed plugin file
     *
     * @param string $expected_file Expected plugin file
     * @param string $folder_name Plugin folder name
     * @return string|false
     */
    private function find_installed_plugin($expected_file, $folder_name) {
        $plugins = get_plugins();

        // Try exact match first
        if (!empty($expected_file) && isset($plugins[$expected_file])) {
            return $expected_file;
        }

        // Try matching by folder name
        if (!empty($folder_name)) {
            foreach ($plugins as $plugin_file => $plugin_data) {
                if (strpos($plugin_file, $folder_name . '/') === 0) {
                    return $plugin_file;
                }
            }
        }

        // Return the most recently added plugin
        if (!empty($plugins)) {
            end($plugins);
            return key($plugins);
        }

        return false;
    }

    /**
     * Activate a plugin
     *
     * @param string $plugin_file Plugin file path
     * @return array Activation result
     */
    private function activate_plugin($plugin_file) {
        $result = array(
            'success' => false,
            'message' => '',
        );

        if (empty($plugin_file)) {
            $result['message'] = __('Could not determine plugin file for activation.', 'bulk-plugin-installer');
            return $result;
        }

        // Check if already active
        if (is_plugin_active($plugin_file)) {
            $result['success'] = true;
            return $result;
        }

        // Try to activate
        $activation = activate_plugin($plugin_file);

        if (is_wp_error($activation)) {
            $result['message'] = $activation->get_error_message();
            return $result;
        }

        $result['success'] = true;
        return $result;
    }
}
