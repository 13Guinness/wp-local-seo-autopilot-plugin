<?php
/**
 * AJAX Handlers for Google Business Profile Integration
 *
 * Add this to your main plugin class or create a separate handler file
 *
 * @package    Local_SEO_Autopilot
 * @subpackage Local_SEO_Autopilot/includes
 * @version    2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Local_SEO_GBP_Ajax_Handler {
    
    /**
     * Auth instance
     */
    private $auth;
    
    /**
     * Business instance
     */
    private $business;
    
    /**
     * Initialize the handler
     */
    public function __construct() {
        $this->auth = new Local_SEO_Google_Auth();
        $this->business = new Local_SEO_Google_Business($this->auth);
        
        // Register AJAX handlers
        add_action('wp_ajax_post_to_gbp', array($this, 'handle_post_to_gbp'));
    }
    
    /**
     * Handle AJAX request to post to Google Business Profile
     */
    public function handle_post_to_gbp() {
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
        
        // Check if connected
        if (!$this->auth->is_connected()) {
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
        $result = $this->business->create_post($post_data);
        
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
}

// Initialize the AJAX handler
new Local_SEO_GBP_Ajax_Handler();
