<?php
/**
 * Custom Upgrader Skin for Bulk Plugin Installer
 *
 * @package BulkPluginInstaller
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPI_Skin
 *
 * Custom upgrader skin for silent installation
 */
class BPI_Skin extends WP_Upgrader_Skin {

    /**
     * Error messages
     *
     * @var array
     */
    private $errors = array();

    /**
     * Feedback messages
     *
     * @var array
     */
    private $feedback_messages = array();

    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
    }

    /**
     * Set upgrader
     *
     * @param WP_Upgrader $upgrader Upgrader instance
     */
    public function set_upgrader(&$upgrader) {
        parent::set_upgrader($upgrader);
    }

    /**
     * Header - not needed
     */
    public function header() {}

    /**
     * Footer - not needed
     */
    public function footer() {}

    /**
     * Error handler
     *
     * @param WP_Error|string $errors Errors
     */
    public function error($errors) {
        if (is_wp_error($errors)) {
            $this->errors[] = $errors->get_error_message();
        } elseif (is_string($errors)) {
            $this->errors[] = $errors;
        }
    }

    /**
     * Feedback handler
     *
     * @param string $string Feedback message
     * @param mixed  ...$args Additional arguments
     */
    public function feedback($string, ...$args) {
        if (isset($this->upgrader->strings[$string])) {
            $string = $this->upgrader->strings[$string];
        }

        if (strpos($string, '%') !== false) {
            $string = vsprintf($string, $args);
        }

        $this->feedback_messages[] = $string;
    }

    /**
     * Get collected errors
     *
     * @return array
     */
    public function get_errors() {
        return $this->errors;
    }

    /**
     * Get collected feedback
     *
     * @return array
     */
    public function get_feedback() {
        return $this->feedback_messages;
    }
}
