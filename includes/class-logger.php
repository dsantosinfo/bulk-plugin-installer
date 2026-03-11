<?php
/**
 * Logger class for Bulk Plugin Installer
 *
 * @package BulkPluginInstaller
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPI_Logger
 *
 * Handles logging of installation activities
 */
class BPI_Logger {

    /**
     * Session ID for this installation batch
     *
     * @var string
     */
    private $session_id;

    /**
     * Transient key prefix
     */
    const TRANSIENT_PREFIX = 'bpi_logs_';

    /**
     * Constructor
     */
    public function __construct() {
        // Generate a unique session ID using WordPress functions (no PHP sessions)
        $this->session_id = $this->generate_session_id();
    }

    /**
     * Generate a unique session ID
     *
     * @return string
     */
    private function generate_session_id() {
        // Use wp_generate_uuid4() if available (WordPress 4.7+)
        if (function_exists('wp_generate_uuid4')) {
            return wp_generate_uuid4();
        }

        // Fallback for older WordPress versions
        return uniqid('bpi_', true) . '_' . wp_rand(10000, 99999);
    }

    /**
     * Log a success message
     *
     * @param string $filename Plugin filename
     * @param string $message Success message
     * @param string $plugin_name Plugin name if available
     */
    public function log_success($filename, $message, $plugin_name = '') {
        $this->add_log_entry(array(
            'filename' => sanitize_file_name($filename),
            'plugin_name' => sanitize_text_field($plugin_name),
            'status' => 'installed',
            'message' => sanitize_text_field($message),
            'timestamp' => current_time('mysql'),
        ));
    }

    /**
     * Log an activation message
     *
     * @param string $filename Plugin filename
     * @param string $message Success message
     * @param string $plugin_name Plugin name
     */
    public function log_activation($filename, $message, $plugin_name = '') {
        $this->add_log_entry(array(
            'filename' => sanitize_file_name($filename),
            'plugin_name' => sanitize_text_field($plugin_name),
            'status' => 'activated',
            'message' => sanitize_text_field($message),
            'timestamp' => current_time('mysql'),
        ));
    }

    /**
     * Log an error message
     *
     * @param string $filename Plugin filename
     * @param string $message Error message
     * @param string $plugin_name Plugin name if available
     */
    public function log_error($filename, $message, $plugin_name = '') {
        $this->add_log_entry(array(
            'filename' => sanitize_file_name($filename),
            'plugin_name' => sanitize_text_field($plugin_name),
            'status' => 'error',
            'message' => sanitize_text_field($message),
            'timestamp' => current_time('mysql'),
        ));
    }

    /**
     * Log a waiting status
     *
     * @param string $filename Plugin filename
     * @param string $plugin_name Plugin name if available
     */
    public function log_waiting($filename, $plugin_name = '') {
        $this->add_log_entry(array(
            'filename' => sanitize_file_name($filename),
            'plugin_name' => sanitize_text_field($plugin_name),
            'status' => 'waiting',
            'message' => '',
            'timestamp' => current_time('mysql'),
        ));
    }

    /**
     * Log an installing status
     *
     * @param string $filename Plugin filename
     * @param string $plugin_name Plugin name if available
     */
    public function log_installing($filename, $plugin_name = '') {
        $this->add_log_entry(array(
            'filename' => sanitize_file_name($filename),
            'plugin_name' => sanitize_text_field($plugin_name),
            'status' => 'installing',
            'message' => '',
            'timestamp' => current_time('mysql'),
        ));
    }

    /**
     * Add a log entry
     *
     * @param array $entry Log entry data
     */
    private function add_log_entry($entry) {
        $logs = $this->get_logs();
        $logs[] = $entry;
        $this->save_logs($logs);
    }

    /**
     * Get all logs for current session
     *
     * @return array
     */
    public function get_logs() {
        $transient_key = self::TRANSIENT_PREFIX . $this->session_id;
        $logs = get_transient($transient_key);

        if (false === $logs) {
            return array();
        }

        return $logs;
    }

    /**
     * Save logs
     *
     * @param array $logs Logs to save
     */
    private function save_logs($logs) {
        $transient_key = self::TRANSIENT_PREFIX . $this->session_id;
        set_transient($transient_key, $logs, HOUR_IN_SECONDS);
    }

    /**
     * Clear logs for current session
     */
    public function clear_logs() {
        $transient_key = self::TRANSIENT_PREFIX . $this->session_id;
        delete_transient($transient_key);
    }

    /**
     * Update status of a specific log entry
     *
     * @param string $filename Plugin filename
     * @param string $status New status
     * @param string $message Optional message
     */
    public function update_status($filename, $status, $message = '') {
        $logs = $this->get_logs();

        foreach ($logs as &$log) {
            if ($log['filename'] === sanitize_file_name($filename)) {
                $log['status'] = sanitize_text_field($status);
                $log['message'] = sanitize_text_field($message);
                $log['timestamp'] = current_time('mysql');
                break;
            }
        }

        $this->save_logs($logs);
    }

    /**
     * Get log entry by filename
     *
     * @param string $filename Plugin filename
     * @return array|null
     */
    public function get_log_by_filename($filename) {
        $logs = $this->get_logs();
        $sanitized_filename = sanitize_file_name($filename);

        foreach ($logs as $log) {
            if ($log['filename'] === $sanitized_filename) {
                return $log;
            }
        }

        return null;
    }

    /**
     * Get summary of installation results
     *
     * @return array
     */
    public function get_summary() {
        $logs = $this->get_logs();
        $summary = array(
            'total' => count($logs),
            'installed' => 0,
            'activated' => 0,
            'errors' => 0,
            'waiting' => 0,
            'installing' => 0,
        );

        foreach ($logs as $log) {
            switch ($log['status']) {
                case 'installed':
                    $summary['installed']++;
                    break;
                case 'activated':
                    $summary['activated']++;
                    break;
                case 'error':
                    $summary['errors']++;
                    break;
                case 'waiting':
                    $summary['waiting']++;
                    break;
                case 'installing':
                    $summary['installing']++;
                    break;
            }
        }

        return $summary;
    }
}
