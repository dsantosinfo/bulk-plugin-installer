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

        // Check if plugin already exists
        if ($plugin_info['plugin_file']) {
            $existing_plugin = $this->check_plugin_exists($plugin_info['plugin_file']);
            if ($existing_plugin) {
                $result['message'] = sprintf(
                    /* translators: %s: plugin name */
                    __('Plugin "%s" is already installed.', 'bulk-plugin-installer'),
                    $plugin_name
                );
                $result['status'] = 'installed';

                // Try to activate if requested
                if ($this->auto_activate) {
                    $activation = $this->activate_plugin($plugin_info['plugin_file']);
                    if ($activation['success']) {
                        $result['status'] = 'activated';
                        $result['message'] = sprintf(
                            /* translators: %s: plugin name */
                            __('Plugin "%s" was already installed and has been activated.', 'bulk-plugin-installer'),
                            $plugin_name
                        );
                    }
                }

                $result['success'] = true;
                return $result;
            }
        }

        // Include required WordPress files
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

        // Initialize WP_Filesystem
        WP_Filesystem();

        // Load the skin class after WordPress upgrader classes are loaded
        require_once BPI_PATH . 'includes/class-skin.php';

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
        }

        return $result;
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
