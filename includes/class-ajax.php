<?php
/**
 * AJAX Handler class for Bulk Plugin Installer
 *
 * @package BulkPluginInstaller
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPI_Ajax_Handler
 *
 * Handles AJAX requests for plugin uploads and installations
 */
class BPI_Ajax_Handler {

    /**
     * Logger instance
     *
     * @var BPI_Logger
     */
    private $logger;

    /**
     * Installer instance
     *
     * @var BPI_Installer
     */
    private $installer;

    /**
     * Maximum number of files allowed
     */
    const MAX_FILES = 50;

    /**
     * Constructor
     */
    public function __construct() {
        $this->logger = new BPI_Logger();
        $this->installer = new BPI_Installer($this->logger);
    }

    /**
     * Handle file upload AJAX request
     */
    public function handle_upload() {
        // Verify nonce
        check_ajax_referer('bpi_nonce', 'nonce');

        // Check permissions
        if (!current_user_can('install_plugins')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to install plugins.', 'bulk-plugin-installer'),
            ));
        }

        // Check if files were uploaded
        if (empty($_FILES['files'])) {
            wp_send_json_error(array(
                'message' => __('No files were uploaded.', 'bulk-plugin-installer'),
            ));
        }

        $uploaded_files = $this->normalize_files_array($_FILES['files']);
        $results = array(
            'success' => array(),
            'errors' => array(),
        );

        // Check max files limit
        if (count($uploaded_files) > self::MAX_FILES) {
            wp_send_json_error(array(
                'message' => sprintf(
                    /* translators: %d: maximum number of files */
                    __('Maximum %d files allowed.', 'bulk-plugin-installer'),
                    self::MAX_FILES
                ),
            ));
        }

        // Process each file
        foreach ($uploaded_files as $file) {
            $result = $this->process_upload($file);
            if ($result['success']) {
                $results['success'][] = $result['data'];
            } else {
                $results['errors'][] = $result;
            }
        }

        wp_send_json_success(array(
            'files' => $results['success'],
            'errors' => $results['errors'],
        ));
    }

    /**
     * Handle plugin installation AJAX request
     */
    public function handle_install() {
        // Verify nonce
        check_ajax_referer('bpi_nonce', 'nonce');

        // Check permissions
        if (!current_user_can('install_plugins')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to install plugins.', 'bulk-plugin-installer'),
            ));
        }

        // Get parameters
        $filename = isset($_POST['filename']) ? sanitize_file_name($_POST['filename']) : '';
        $auto_activate = isset($_POST['auto_activate']) && $_POST['auto_activate'] === 'true';

        if (empty($filename)) {
            wp_send_json_error(array(
                'message' => __('No plugin file specified.', 'bulk-plugin-installer'),
            ));
        }

        // Get temp file path
        $temp_path = $this->get_temp_path($filename);

        if (!$temp_path || !file_exists($temp_path)) {
            wp_send_json_error(array(
                'message' => __('Plugin file not found. Please try uploading again.', 'bulk-plugin-installer'),
            ));
        }

        // Set auto-activate option
        $this->installer->set_auto_activate($auto_activate);

        // Install the plugin
        $result = $this->installer->install($temp_path);

        // Log the result
        if ($result['success']) {
            if ($result['status'] === 'activated') {
                $this->logger->log_activation($filename, $result['message'], $result['plugin_name']);
            } elseif ($result['status'] === 'updated') {
                $this->logger->log_success($filename, $result['message'], $result['plugin_name']);
            } else {
                $this->logger->log_success($filename, $result['message'], $result['plugin_name']);
            }
        } else {
            $this->logger->log_error($filename, $result['message'], $result['plugin_name']);
        }

        // Clean up temp file
        @unlink($temp_path);

        wp_send_json_success(array(
            'filename' => $filename,
            'plugin_name' => $result['plugin_name'],
            'status' => $result['status'],
            'message' => $result['message'],
            'success' => $result['success'],
            'summary' => $this->logger->get_summary(),
        ));
    }

    /**
     * Normalize the $_FILES array
     *
     * @param array $files Files array from $_FILES
     * @return array Normalized array
     */
    private function normalize_files_array($files) {
        $normalized = array();

        if (!is_array($files['name'])) {
            return array($files);
        }

        $count = count($files['name']);

        for ($i = 0; $i < $count; $i++) {
            $normalized[] = array(
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i],
            );
        }

        return $normalized;
    }

    /**
     * Process a single file upload
     *
     * @param array $file File data
     * @return array Process result
     */
    private function process_upload($file) {
        $result = array(
            'success' => false,
            'data' => null,
            'message' => '',
        );

        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $result['message'] = $this->get_upload_error_message($file['error']);
            return $result;
        }

        // Validate file type
        $file_type = wp_check_filetype($file['name']);
        if ('zip' !== $file_type['ext']) {
            $result['message'] = __('Invalid file type. Only ZIP files are allowed.', 'bulk-plugin-installer');
            return $result;
        }

        // Validate MIME type using WordPress secure function
        $wp_filetype = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
        if ('zip' !== $wp_filetype['ext']) {
            $result['message'] = __('Invalid file type. Only ZIP files are allowed.', 'bulk-plugin-installer');
            return $result;
        }

        // Validate file size
        $max_size = wp_max_upload_size();
        if ($file['size'] > $max_size) {
            $result['message'] = sprintf(
                /* translators: %s: maximum file size */
                __('File exceeds the maximum upload size of %s.', 'bulk-plugin-installer'),
                size_format($max_size)
            );
            return $result;
        }

        // Sanitize filename
        $sanitized_name = sanitize_file_name($file['name']);

        // Move to temp directory
        $temp_dir = $this->get_temp_dir();
        $temp_path = $temp_dir . '/' . wp_unique_filename($temp_dir, $sanitized_name);

        if (!move_uploaded_file($file['tmp_name'], $temp_path)) {
            $result['message'] = __('Failed to move uploaded file.', 'bulk-plugin-installer');
            return $result;
        }

        // Get plugin name from ZIP
        $plugin_name = $this->get_plugin_name_from_zip($temp_path);

        $result['success'] = true;
        $result['data'] = array(
            'filename' => basename($temp_path),
            'original_name' => $sanitized_name,
            'plugin_name' => $plugin_name,
            'size' => $file['size'],
            'size_formatted' => size_format($file['size']),
        );

        return $result;
    }

    /**
     * Get temp directory path
     *
     * @return string
     */
    private function get_temp_dir() {
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/bpi-temp';

        if (!file_exists($temp_dir)) {
            wp_mkdir_p($temp_dir);
        }

        return $temp_dir;
    }

    /**
     * Get temp file path by filename
     *
     * @param string $filename Filename
     * @return string|false
     */
    private function get_temp_path($filename) {
        $temp_dir = $this->get_temp_dir();
        $path = $temp_dir . '/' . $filename;

        if (file_exists($path)) {
            return $path;
        }

        return false;
    }

    /**
     * Get plugin name from ZIP file
     *
     * @param string $zip_path Path to ZIP file
     * @return string
     */
    private function get_plugin_name_from_zip($zip_path) {
        $name = '';

        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($zip_path) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $filename = $zip->getNameIndex($i);
                    if (preg_match('/\.php$/', $filename)) {
                        $content = $zip->getFromIndex($i);
                        if ($content && preg_match('/Plugin Name:\s*(.+)/i', $content, $matches)) {
                            $name = trim($matches[1]);
                            break;
                        }
                    }
                }
                $zip->close();
            }
        }

        return $name;
    }

    /**
     * Get upload error message
     *
     * @param int $error_code PHP upload error code
     * @return string
     */
    private function get_upload_error_message($error_code) {
        $messages = array(
            UPLOAD_ERR_INI_SIZE => __('The uploaded file exceeds the upload_max_filesize directive in php.ini.', 'bulk-plugin-installer'),
            UPLOAD_ERR_FORM_SIZE => __('The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form.', 'bulk-plugin-installer'),
            UPLOAD_ERR_PARTIAL => __('The uploaded file was only partially uploaded.', 'bulk-plugin-installer'),
            UPLOAD_ERR_NO_FILE => __('No file was uploaded.', 'bulk-plugin-installer'),
            UPLOAD_ERR_NO_TMP_DIR => __('Missing a temporary folder.', 'bulk-plugin-installer'),
            UPLOAD_ERR_CANT_WRITE => __('Failed to write file to disk.', 'bulk-plugin-installer'),
            UPLOAD_ERR_EXTENSION => __('A PHP extension stopped the file upload.', 'bulk-plugin-installer'),
        );

        return isset($messages[$error_code]) ? $messages[$error_code] : __('Unknown upload error.', 'bulk-plugin-installer');
    }
}
