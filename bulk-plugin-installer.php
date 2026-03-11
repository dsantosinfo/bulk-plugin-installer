<?php
/**
 * Plugin Name: Bulk Plugin Installer
 * Plugin URI: https://dsantosinfo.com.br
 * Description: Install multiple WordPress plugins at once using drag & drop. Perfect for developers and agencies.
 * Version: 1.0.3
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: DSantos Info
 * Author URI: https://dsantosinfo.com.br
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bulk-plugin-installer
 * Domain Path: /languages
 *
 * @package BulkPluginInstaller
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main plugin class
 */
final class BPI_Plugin {

    /**
     * Plugin version
     */
    const VERSION = '1.0.3';

    /**
     * Minimum PHP version
     */
    const MIN_PHP = '7.4';

    /**
     * Minimum WordPress version
     */
    const MIN_WP = '6.0';

    /**
     * Singleton instance
     *
     * @var BPI_Plugin|null
     */
    private static $instance = null;

    /**
     * Plugin path
     *
     * @var string
     */
    private $plugin_path;

    /**
     * Plugin URL
     *
     * @var string
     */
    private $plugin_url;

    /**
     * Get singleton instance
     *
     * @return BPI_Plugin
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->plugin_path = plugin_dir_path(__FILE__);
        $this->plugin_url = plugin_dir_url(__FILE__);

        $this->define_constants();
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Define plugin constants
     */
    private function define_constants() {
        define('BPI_VERSION', self::VERSION);
        define('BPI_PATH', $this->plugin_path);
        define('BPI_URL', $this->plugin_url);
        define('BPI_BASENAME', plugin_basename(__FILE__));
        define('BPI_TEXT_DOMAIN', 'bulk-plugin-installer');
    }

    /**
     * Load dependencies
     */
    private function load_dependencies() {
        require_once BPI_PATH . 'includes/class-logger.php';
        require_once BPI_PATH . 'includes/class-installer.php';
        require_once BPI_PATH . 'includes/class-ajax.php';
        require_once BPI_PATH . 'includes/class-admin-page.php';
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_ajax_bpi_upload_plugins', array($this, 'handle_upload'));
        add_action('wp_ajax_bpi_install_next_plugin', array($this, 'handle_install'));
        add_action('wp_ajax_bpi_clear_temp', array($this, 'clear_temp_files'));
        add_action('admin_notices', array($this, 'add_plugins_page_button'));
    }

    /**
     * Plugin activation
     */
    public function activate() {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        // Create temp directory
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/bpi-temp';

        if (!file_exists($temp_dir)) {
            wp_mkdir_p($temp_dir);

            // Add .htaccess to prevent direct access
            $htaccess = $temp_dir . '/.htaccess';
            if (!file_exists($htaccess)) {
                $htaccess_content = 'deny from all';
                if (false === file_put_contents($htaccess, $htaccess_content)) {
                    error_log('BPI: Failed to create .htaccess file in ' . $temp_dir);
                }
            }

            // Add index.php for security
            $index = $temp_dir . '/index.php';
            if (!file_exists($index)) {
                $index_content = '<?php // Silence is golden';
                if (false === file_put_contents($index, $index_content)) {
                    error_log('BPI: Failed to create index.php file in ' . $temp_dir);
                }
            }
        }
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up temp files
        $this->clear_temp_files();
    }

    /**
     * Load textdomain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            BPI_TEXT_DOMAIN,
            false,
            dirname(BPI_BASENAME) . '/languages'
        );
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'tools.php',
            __('Bulk Plugin Installer', 'bulk-plugin-installer'),
            __('Bulk Plugin Installer', 'bulk-plugin-installer'),
            'install_plugins',
            'bulk-plugin-installer',
            array($this, 'render_admin_page')
        );
    }

    /**
     * Enqueue admin assets
     *
     * @param string $hook Current admin page hook
     */
    public function enqueue_admin_assets($hook) {
        // Load CSS on both plugin page and bulk installer page
        if ('tools_page_bulk-plugin-installer' !== $hook && 'plugins.php' !== $hook) {
            return;
        }

        // Always load CSS for the button on plugins page
        wp_enqueue_style(
            'bpi-admin-css',
            BPI_URL . 'assets/css/admin.css',
            array(),
            BPI_VERSION
        );

        if ('plugins.php' === $hook) {
            return;
        }

        wp_enqueue_script(
            'bpi-admin-js',
            BPI_URL . 'assets/js/admin.js',
            array(),
            BPI_VERSION,
            true
        );

        wp_localize_script(
            'bpi-admin-js',
            'bpiData',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('bpi_nonce'),
                'maxFiles' => 50,
                'maxFileSize' => wp_max_upload_size(),
                'i18n' => array(
                    'waiting' => __('Waiting', 'bulk-plugin-installer'),
                    'installing' => __('Installing', 'bulk-plugin-installer'),
                    'installed' => __('Installed', 'bulk-plugin-installer'),
                    'updated' => __('Updated', 'bulk-plugin-installer'),
                    'activated' => __('Activated', 'bulk-plugin-installer'),
                    'error' => __('Error', 'bulk-plugin-installer'),
                    'dropFiles' => __('Drop plugin ZIP files here', 'bulk-plugin-installer'),
                    'orClick' => __('or click to select files', 'bulk-plugin-installer'),
                    'installPlugins' => __('Install Plugins', 'bulk-plugin-installer'),
                    'installingPlugins' => __('Installing...', 'bulk-plugin-installer'),
                    'installComplete' => __('Installation Complete!', 'bulk-plugin-installer'),
                    'noFiles' => __('Please add at least one plugin file.', 'bulk-plugin-installer'),
                    'invalidFile' => __('Invalid file type. Only ZIP files are allowed.', 'bulk-plugin-installer'),
                    'tooManyFiles' => __('Maximum {max} files allowed.', 'bulk-plugin-installer'),
                    'fileTooBig' => __('File {name} exceeds the maximum upload size.', 'bulk-plugin-installer'),
                    'autoActivate' => __('Activate plugins after installation', 'bulk-plugin-installer'),
                    'removeFile' => __('Remove', 'bulk-plugin-installer'),
                    'clearQueue' => __('Clear Queue', 'bulk-plugin-installer'),
                    'startNew' => __('Start New Installation', 'bulk-plugin-installer'),
                    'uploading' => __('Uploading', 'bulk-plugin-installer'),
                    'files' => __('files', 'bulk-plugin-installer'),
                ),
            )
        );
    }

    /**
     * Add button to plugins page
     */
    public function add_plugins_page_button() {
        $screen = get_current_screen();

        if (!$screen || 'plugins' !== $screen->id) {
            return;
        }

        if (!current_user_can('install_plugins')) {
            return;
        }

        $url = admin_url('tools.php?page=bulk-plugin-installer');
        ?>
        <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function() {
            var addNewBtn = document.querySelector('.page-title-action');
            if (addNewBtn) {
                var bulkBtn = document.createElement('a');
                bulkBtn.href = '<?php echo esc_url($url); ?>';
                bulkBtn.className = 'page-title-action bpi-plugins-page-btn';
                bulkBtn.innerHTML = '<span class="dashicons dashicons-upload"></span><?php echo esc_js(__('Bulk Install', 'bulk-plugin-installer')); ?>';
                addNewBtn.after(bulkBtn);
            }
        });
        </script>
        <?php
    }

    /**
     * Render admin page
     */
    public function render_admin_page() {
        $admin_page = new BPI_Admin_Page();
        $admin_page->render();
    }

    /**
     * Handle file upload AJAX
     */
    public function handle_upload() {
        $ajax = new BPI_Ajax_Handler();
        $ajax->handle_upload();
    }

    /**
     * Handle plugin installation AJAX
     */
    public function handle_install() {
        $ajax = new BPI_Ajax_Handler();
        $ajax->handle_install();
    }

    /**
     * Clear temporary files
     */
    public function clear_temp_files() {
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/bpi-temp';

        if (file_exists($temp_dir)) {
            $files = glob($temp_dir . '/*');
            foreach ($files as $file) {
                if (is_file($file) && basename($file) !== '.htaccess' && basename($file) !== 'index.php') {
                    @unlink($file);
                }
            }
        }
    }
}

/**
 * Initialize the plugin
 */
function bpi_init() {
    return BPI_Plugin::get_instance();
}

// Start the plugin
bpi_init();
