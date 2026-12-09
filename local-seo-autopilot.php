<?php
/**
 * Plugin Name: Local SEO Autopilot
 * Description: Uses Claude AI to help with local SEO: compare your site to competitors, audit schema, find content gaps, research local keywords, and write and post Google Business Profile updates. Needs your own Anthropic API key.
 * Version: 2.1.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Matt Sartori
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: local-seo-autopilot
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('LSA_VERSION', '2.1.0');
define('LSA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('LSA_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LSA_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Plugin Class
 */
class Local_SEO_Autopilot {
    
    /**
     * Single instance of the class
     */
    private static $instance = null;
    
    /**
     * Get instance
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
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Load required files
     */
    private function load_dependencies() {
        // Security first
        require_once LSA_PLUGIN_DIR . 'includes/class-security.php';
        // Core files
        require_once LSA_PLUGIN_DIR . 'includes/class-api-handler.php';
        require_once LSA_PLUGIN_DIR . 'includes/class-schema-analyzer.php';
        require_once LSA_PLUGIN_DIR . 'includes/class-competitor-analyzer.php';
        require_once LSA_PLUGIN_DIR . 'includes/class-gbp-generator.php';
        require_once LSA_PLUGIN_DIR . 'includes/class-content-gap-analyzer.php';
        require_once LSA_PLUGIN_DIR . 'includes/class-keyword-hunter.php';
        
        // Google Business Profile Integration (v2.0.0)
        require_once LSA_PLUGIN_DIR . 'includes/class-google-auth.php';
        require_once LSA_PLUGIN_DIR . 'includes/class-google-business.php';
        require_once LSA_PLUGIN_DIR . 'includes/class-gbp-ajax-handler.php';
        
        // Admin files
        if (is_admin()) {
            require_once LSA_PLUGIN_DIR . 'admin/class-admin-menu.php';
            require_once LSA_PLUGIN_DIR . 'admin/class-settings.php';
            
            // Initialize settings
            LSA_Settings::init();
        }
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Activation/Deactivation
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // One-time cleanup of data left by the removed license check
        // (already inside plugins_loaded via lsa_init, so call directly)
        $this->maybe_cleanup();

        // Initialize admin
        if (is_admin()) {
            add_action('admin_menu', array('LSA_Admin_Menu', 'init'));
            add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        }
        
        // AJAX handlers
        add_action('wp_ajax_lsa_run_competitor_analysis', array($this, 'ajax_run_competitor_analysis'));
        add_action('wp_ajax_lsa_run_schema_audit', array($this, 'ajax_run_schema_audit'));
        add_action('wp_ajax_lsa_save_api_key', array($this, 'ajax_save_api_key'));
        add_action('wp_ajax_lsa_generate_gbp_posts', array($this, 'ajax_generate_gbp_posts'));
        add_action('wp_ajax_lsa_analyze_content_gaps', array($this, 'ajax_analyze_content_gaps'));
        add_action('wp_ajax_lsa_generate_keywords', array($this, 'ajax_generate_keywords'));
        add_action('wp_ajax_post_to_gbp', array($this, 'ajax_post_to_gbp'));
        
        // Admin notices
        add_action('admin_notices', array($this, 'google_setup_notice'));
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables if needed
        $this->create_tables();
        
        // Set default options
        if (!get_option('lsa_api_key')) {
            add_option('lsa_api_key', '');
        }
        if (!get_option('lsa_site_url')) {
            add_option('lsa_site_url', get_site_url());
        }
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up if needed
    }

    /**
     * One-time cleanup of options left by the removed license check.
     * Runs only when the stored plugin version differs from the current one.
     */
    public function maybe_cleanup() {
        if (get_option('lsa_plugin_version') === LSA_VERSION) {
            return;
        }

        global $wpdb;
        $names = $wpdb->get_col($wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
            $wpdb->esc_like('lsa_license_') . '%',
            $wpdb->esc_like('_transient_lsa_license_') . '%',
            $wpdb->esc_like('_transient_timeout_lsa_license_') . '%'
        ));
        foreach ((array) $names as $name) {
            delete_option($name);
        }
        delete_option('lsa_plugin_activated_at');

        $crons = _get_cron_array();
        if (is_array($crons)) {
            foreach ($crons as $events) {
                foreach (array_keys((array) $events) as $hook) {
                    if (0 === strpos($hook, 'lsa_') && false !== strpos($hook, 'license')) {
                        wp_clear_scheduled_hook($hook);
                    }
                }
            }
        }

        update_option('lsa_plugin_version', LSA_VERSION);
    }
    
    /**
     * Create database tables
     */
    private function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        // Table for storing analysis results
        $table_name = $wpdb->prefix . 'lsa_analyses';
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            analysis_type varchar(50) NOT NULL,
            result_data longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'local-seo-autopilot') === false) {
            return;
        }
        
        // CSS
        wp_enqueue_style(
            'lsa-admin-css',
            LSA_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            LSA_VERSION
        );
        
        // JavaScript
        wp_enqueue_script(
            'lsa-admin-js',
            LSA_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            LSA_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('lsa-admin-js', 'lsaData', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('lsa_nonce'),
            'siteUrl' => get_option('lsa_site_url', get_site_url())
        ));
    }
    
    /**
     * AJAX: Run competitor analysis
     */
    public function ajax_run_competitor_analysis() {
        // Enable error output for debugging
        error_log('[LSA Debug] Starting competitor analysis AJAX handler');
        
        // Security check
        $security_check = LSA_Security::verify_admin_request('lsa_nonce');
        if (is_wp_error($security_check)) {
            error_log('[LSA Debug] Security check failed: ' . $security_check->get_error_message());
            wp_send_json_error(array(
                'message' => $security_check->get_error_message(),
                'debug' => 'Security verification failed'
            ));
        }
        
        error_log('[LSA Debug] Security check passed');
        
        // Rate limiting (10 requests per hour)
        $rate_check = LSA_Security::check_rate_limit('competitor_analysis', 10, 3600);
        if (is_wp_error($rate_check)) {
            error_log('[LSA Debug] Rate limit exceeded');
            wp_send_json_error(array(
                'message' => $rate_check->get_error_message(),
                'debug' => 'Rate limit exceeded'
            ));
        }
        
        error_log('[LSA Debug] Rate limit check passed');
        
        // Sanitize and validate URLs
        $your_url = isset($_POST['your_url']) ? $_POST['your_url'] : '';
        error_log('[LSA Debug] Your URL (raw): ' . $your_url);
        
        $your_url = LSA_Security::sanitize_url($your_url, true);
        if (is_wp_error($your_url)) {
            error_log('[LSA Debug] Your URL validation failed: ' . $your_url->get_error_message());
            wp_send_json_error(array(
                'message' => $your_url->get_error_message(),
                'debug' => 'Your URL validation failed'
            ));
        }
        
        error_log('[LSA Debug] Your URL sanitized: ' . $your_url);
        
        $competitors_raw = isset($_POST['competitors']) ? $_POST['competitors'] : array();
        error_log('[LSA Debug] Competitors (raw): ' . print_r($competitors_raw, true));
        
        $competitors = LSA_Security::sanitize_url_array($competitors_raw, 3);
        if (is_wp_error($competitors)) {
            error_log('[LSA Debug] Competitors validation failed: ' . $competitors->get_error_message());
            wp_send_json_error(array(
                'message' => $competitors->get_error_message(),
                'debug' => 'Competitor URLs validation failed'
            ));
        }
        
        if (empty($competitors)) {
            error_log('[LSA Debug] No competitors provided');
            wp_send_json_error(array(
                'message' => 'At least one competitor URL is required.',
                'debug' => 'Empty competitors array'
            ));
        }
        
        error_log('[LSA Debug] Competitors sanitized: ' . print_r($competitors, true));
        
        try {
            error_log('[LSA Debug] Creating analyzer instance');
            $analyzer = new LSA_Competitor_Analyzer();
            
            error_log('[LSA Debug] Calling analyze method');
            $result = $analyzer->analyze($your_url, $competitors);
            
            error_log('[LSA Debug] Analysis complete, result: ' . print_r($result, true));
            
            // Save to database with proper escaping (optional)
            global $wpdb;
            $table_name = $wpdb->prefix . 'lsa_analyses';
            if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
                $inserted = $wpdb->insert(
                    $table_name,
                    array(
                        'analysis_type' => 'competitor',
                        'result_data' => wp_json_encode($result)
                    ),
                    array('%s', '%s')
                );
                
                if ($inserted === false) {
                    error_log('[LSA Debug] Database insert failed: ' . $wpdb->last_error);
                } else {
                    error_log('[LSA Debug] Database insert successful, ID: ' . $wpdb->insert_id);
                }
            }
            
            error_log('[LSA Debug] Sending success response');
            wp_send_json_success($result);
        } catch (Exception $e) {
            error_log('[LSA Debug] Exception caught: ' . $e->getMessage());
            error_log('[LSA Debug] Exception trace: ' . $e->getTraceAsString());
            
            wp_send_json_error(array(
                'message' => 'Analysis failed: ' . $e->getMessage(),
                'debug' => 'Exception in analyzer',
                'trace' => $e->getTraceAsString()
            ));
        }
    }
    
    /**
     * AJAX: Run schema audit
     */
    public function ajax_run_schema_audit() {
        // Security check
        $security_check = LSA_Security::verify_admin_request('lsa_nonce');
        if (is_wp_error($security_check)) {
            error_log('[LSA Debug] Schema audit security check failed');
            wp_send_json_error(array(
                'message' => $security_check->get_error_message(),
                'debug' => 'Security verification failed'
            ));
        }
        
        // Rate limiting (20 requests per hour - schema audits are lighter)
        $rate_check = LSA_Security::check_rate_limit('schema_audit', 20, 3600);
        if (is_wp_error($rate_check)) {
            wp_send_json_error(array(
                'message' => $rate_check->get_error_message(),
                'debug' => 'Rate limit exceeded'
            ));
        }
        
        // Get URL - use site_url as default if not provided
        $url = isset($_POST['url']) && !empty($_POST['url']) ? $_POST['url'] : get_site_url();
        
        error_log('[LSA Debug] Schema audit URL (raw): ' . $url);
        
        $url = LSA_Security::sanitize_url($url, false);
        if (is_wp_error($url)) {
            error_log('[LSA Debug] URL validation failed: ' . $url->get_error_message());
            wp_send_json_error(array(
                'message' => $url->get_error_message(),
                'debug' => 'URL validation failed'
            ));
        }
        
        // If still empty after sanitization, use site_url
        if (empty($url)) {
            $url = get_site_url();
        }
        
        error_log('[LSA Debug] Schema audit URL (final): ' . $url);
        
        try {
            $analyzer = new LSA_Schema_Analyzer();
            $result = $analyzer->analyze($url);
            
            error_log('[LSA Debug] Schema audit complete');
            
            // Save to database (optional - don't fail if table doesn't exist)
            global $wpdb;
            $table_name = $wpdb->prefix . 'lsa_analyses';
            if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
                $wpdb->insert(
                    $table_name,
                    array(
                        'analysis_type' => 'schema',
                        'result_data' => wp_json_encode($result)
                    ),
                    array('%s', '%s')
                );
            }
            
            wp_send_json_success($result);
        } catch (Exception $e) {
            error_log('[LSA Debug] Schema audit exception: ' . $e->getMessage());
            wp_send_json_error(array(
                'message' => 'Analysis failed: ' . $e->getMessage(),
                'debug' => 'Exception in analyzer'
            ));
        }
    }
    
    /**
     * AJAX: Save API key
     */
    public function ajax_save_api_key() {
        // Security check
        $security_check = LSA_Security::verify_admin_request('lsa_nonce');
        if (is_wp_error($security_check)) {
            LSA_Security::log_event('Unauthorized API key save attempt', 'warning');
            wp_send_json_error($security_check->get_error_message());
        }
        
        $api_key = LSA_Security::sanitize_api_key($_POST['api_key'] ?? '');
        if (is_wp_error($api_key)) {
            wp_send_json_error($api_key->get_error_message());
        }
        
        // Encrypt API key before storing
        $encrypted_key = LSA_Security::encrypt($api_key);
        
        update_option('lsa_api_key', $encrypted_key, false); // Don't autoload sensitive data
        
        LSA_Security::log_event('API key updated', 'info');
        wp_send_json_success('API key saved securely.');
    }
    
    /**
     * AJAX: Generate GBP posts
     */
    public function ajax_generate_gbp_posts() {
        check_ajax_referer('lsa_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $params = array(
            'business_name' => sanitize_text_field($_POST['business_name'] ?? ''),
            'city' => sanitize_text_field($_POST['city'] ?? ''),
            'service' => sanitize_text_field($_POST['service'] ?? ''),
            'num_posts' => intval($_POST['num_posts'] ?? 10),
            'tone' => sanitize_text_field($_POST['tone'] ?? 'professional'),
            'include_cta' => (bool)($_POST['include_cta'] ?? true),
            'local_landmarks' => array_map('sanitize_text_field', $_POST['local_landmarks'] ?? array()),
            'competitor_gbp_urls' => array_map('sanitize_url', $_POST['competitor_gbp_urls'] ?? array())
        );
        
        try {
            $generator = new LSA_GBP_Generator();
            $result = $generator->generate_posts($params);
            
            if ($result['success']) {
                // Save to database (optional)
                global $wpdb;
                $table_name = $wpdb->prefix . 'lsa_analyses';
                if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
                    $wpdb->insert(
                        $table_name,
                        array(
                            'analysis_type' => 'gbp_posts',
                            'result_data' => json_encode($result)
                        )
                    );
                }
                
                wp_send_json_success($result);
            } else {
                wp_send_json_error($result['error']);
            }
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * AJAX: Analyze content gaps
     */
    public function ajax_analyze_content_gaps() {
        check_ajax_referer('lsa_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        // Extend execution time for complex analysis
        set_time_limit(180); // 3 minutes
        
        $your_url = sanitize_url($_POST['your_url'] ?? get_site_url());
        $competitors = array_map('sanitize_url', $_POST['competitors'] ?? array());
        $focus_topic = sanitize_text_field($_POST['focus_topic'] ?? '');
        
        if (empty($competitors)) {
            wp_send_json_error('Please provide at least one competitor URL');
        }
        
        try {
            error_log('[LSA] Starting content gap analysis for ' . count($competitors) . ' competitors');
            
            $analyzer = new LSA_Content_Gap_Analyzer();
            $result = $analyzer->analyze($your_url, $competitors, $focus_topic);
            
            error_log('[LSA] Content gap analysis complete');
            
            // Save to database (optional - don't fail if table doesn't exist)
            global $wpdb;
            $table_name = $wpdb->prefix . 'lsa_analyses';
            
            // Check if table exists
            if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
                $wpdb->insert(
                    $table_name,
                    array(
                        'analysis_type' => 'content_gaps',
                        'result_data' => json_encode($result)
                    )
                );
            }
            
            wp_send_json_success($result);
        } catch (Exception $e) {
            error_log('[LSA] Content gap analysis failed: ' . $e->getMessage());
            wp_send_json_error(array(
                'message' => $e->getMessage(),
                'debug' => 'Exception in content gap analyzer'
            ));
        }
    }
    
    /**
     * AJAX: Generate keywords
     */
    public function ajax_generate_keywords() {
        check_ajax_referer('lsa_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $params = array(
            'service' => sanitize_text_field($_POST['service'] ?? ''),
            'city' => sanitize_text_field($_POST['city'] ?? ''),
            'state' => sanitize_text_field($_POST['state'] ?? ''),
            'num_keywords' => intval($_POST['num_keywords'] ?? 20),
            'intent_level' => sanitize_text_field($_POST['intent_level'] ?? 'high'),
            'include_questions' => (bool)($_POST['include_questions'] ?? true)
        );
        
        try {
            $hunter = new LSA_Keyword_Hunter();
            $result = $hunter->generate_keywords($params);
            
            if ($result['success']) {
                // Save to database (optional)
                global $wpdb;
                $table_name = $wpdb->prefix . 'lsa_analyses';
                if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
                    $wpdb->insert(
                        $table_name,
                        array(
                            'analysis_type' => 'keywords',
                            'result_data' => json_encode($result)
                        )
                    );
                }
                
                wp_send_json_success($result);
            } else {
                wp_send_json_error($result['error']);
            }
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * AJAX: Post to Google Business Profile
     */
    public function ajax_post_to_gbp() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'post_to_gbp')) {
            wp_send_json_error(array(
                'message' => __('Security check failed.', 'local-seo-autopilot')
            ));
        }
        
        // Check user permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to perform this action.', 'local-seo-autopilot')
            ));
        }
        
        // Initialize Google integration
        $auth = new Local_SEO_Google_Auth();
        $business = new Local_SEO_Google_Business($auth);
        
        // Check if connected
        if (!$auth->is_connected()) {
            wp_send_json_error(array(
                'message' => __('Not connected to Google. Please connect your account first.', 'local-seo-autopilot')
            ));
        }
        
        // Get post data
        if (!isset($_POST['post_data'])) {
            wp_send_json_error(array(
                'message' => __('Missing post data.', 'local-seo-autopilot')
            ));
        }
        
        $post_data = $_POST['post_data'];
        
        // Sanitize post data
        $post_data = array(
            'summary' => sanitize_textarea_field($post_data['summary']),
            'topicType' => sanitize_text_field($post_data['topicType'] ?? 'STANDARD')
        );
        
        // Validate summary
        if (empty($post_data['summary'])) {
            wp_send_json_error(array(
                'message' => __('Post content is required.', 'local-seo-autopilot')
            ));
        }
        
        // Post to Google
        $result = $business->create_post($post_data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array(
                'message' => $result->get_error_message()
            ));
        }
        
        // Success!
        wp_send_json_success(array(
            'message' => __('Successfully posted to Google Business Profile!', 'local-seo-autopilot'),
            'data' => $result
        ));
    }
    
    /**
     * Show admin notice for Google setup
     */
    public function google_setup_notice() {
        $screen = get_current_screen();
        
        // Only show on plugin pages
        if (!$screen || strpos($screen->id, 'local-seo-autopilot') === false) {
            return;
        }
        
        // Don't show on settings page itself
        if ($screen->id === 'local-seo-autopilot_page_lsa-google-settings') {
            return;
        }
        
        $auth = new Local_SEO_Google_Auth();
        
        // Already connected
        if ($auth->is_connected()) {
            return;
        }
        
        // Not configured yet
        if (!get_option('local_seo_gbp_client_id')) {
            ?>
            <div class="notice notice-info is-dismissible">
                <p>
                    <strong><?php _e('Local SEO Autopilot v2.0.0:', 'local-seo-autopilot'); ?></strong>
                    <?php _e('New! Connect your Google Business Profile to post directly from WordPress.', 'local-seo-autopilot'); ?>
                    <a href="<?php echo admin_url('admin.php?page=lsa-google-settings'); ?>" class="button button-primary" style="margin-left: 10px;">
                        <?php _e('Set Up Google Integration', 'local-seo-autopilot'); ?>
                    </a>
                </p>
            </div>
            <?php
        }
    }
}

// Initialize the plugin
function lsa_init() {
    return Local_SEO_Autopilot::get_instance();
}

// Start the plugin
add_action('plugins_loaded', 'lsa_init');
