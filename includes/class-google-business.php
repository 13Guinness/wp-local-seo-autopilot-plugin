<?php
/**
 * Google Business Profile API Handler
 *
 * @package    Local_SEO_Autopilot
 * @subpackage Local_SEO_Autopilot/includes
 * @version    2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Local_SEO_Google_Business {
    
    /**
     * Google Business Profile API base URL
     */
    const API_BASE = 'https://mybusinessaccountmanagement.googleapis.com/v1';
    const API_BUSINESS_INFO = 'https://mybusinessbusinessinformation.googleapis.com/v1';
    const API_POSTS_BASE = 'https://mybusiness.googleapis.com/v4';
    
    /**
     * Auth handler instance
     */
    private $auth;
    
    /**
     * Initialize the class
     *
     * @param Local_SEO_Google_Auth $auth
     */
    public function __construct($auth) {
        $this->auth = $auth;
    }
    
    /**
     * Get list of Google Business Profile accounts
     *
     * @return array|WP_Error Array of accounts or error
     */
    public function get_accounts() {
        $access_token = $this->auth->get_access_token();
        
        if (is_wp_error($access_token)) {
            return $access_token;
        }
        
        $response = wp_remote_get(
            self::API_BASE . '/accounts',
            array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type' => 'application/json'
                )
            )
        );
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            return new WP_Error(
                'api_error',
                sprintf(
                    __('API Error: %s', 'local-seo-autopilot'),
                    $body['error']['message'] ?? 'Unknown error'
                )
            );
        }
        
        return $body['accounts'] ?? array();
    }
    
    /**
     * Get list of locations for an account
     *
     * @param string $account_name Account resource name (e.g., "accounts/12345")
     * @return array|WP_Error Array of locations or error
     */
    public function get_locations($account_name = null) {
        if (!$account_name) {
            $account_name = get_option('local_seo_gbp_account');
        }
        
        if (!$account_name) {
            return new WP_Error(
                'no_account',
                __('No account selected.', 'local-seo-autopilot')
            );
        }
        
        $access_token = $this->auth->get_access_token();
        
        if (is_wp_error($access_token)) {
            return $access_token;
        }
        
        $response = wp_remote_get(
            self::API_BUSINESS_INFO . '/' . $account_name . '/locations',
            array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type' => 'application/json'
                )
            )
        );
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            return new WP_Error(
                'api_error',
                sprintf(
                    __('API Error: %s', 'local-seo-autopilot'),
                    $body['error']['message'] ?? 'Unknown error'
                )
            );
        }
        
        return $body['locations'] ?? array();
    }
    
    /**
     * Create a post on Google Business Profile
     *
     * @param array $post_data Post data
     * @param string $location_name Location resource name (optional)
     * @return array|WP_Error Response or error
     */
    public function create_post($post_data, $location_name = null) {
        // Validate post data
        $validation = $this->validate_post_data($post_data);
        if (is_wp_error($validation)) {
            return $validation;
        }
        
        if (!$location_name) {
            $location_name = get_option('local_seo_gbp_location');
        }

        if (!$location_name) {
            return new WP_Error(
                'no_location',
                __('No location selected.', 'local-seo-autopilot')
            );
        }

        $account_name = get_option('local_seo_gbp_account');
        if (!$account_name) {
            return new WP_Error(
                'no_account',
                __('No account selected. Please select an account in Google Settings.', 'local-seo-autopilot')
            );
        }

        $access_token = $this->auth->get_access_token();

        if (is_wp_error($access_token)) {
            return $access_token;
        }

        // Format post data for API
        $api_post_data = $this->format_post_for_api($post_data);

        // Build endpoint: /v4/accounts/{id}/locations/{id}/localPosts
        $endpoint = self::API_POSTS_BASE . '/' . $account_name . '/' . $location_name . '/localPosts';
        
        $response = wp_remote_post(
            $endpoint,
            array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type' => 'application/json'
                ),
                'body' => wp_json_encode($api_post_data)
            )
        );
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if ($code >= 400 || isset($body['error'])) {
            return new WP_Error(
                'post_failed',
                sprintf(
                    __('Failed to create post: %s', 'local-seo-autopilot'),
                    $body['error']['message'] ?? 'Unknown error'
                )
            );
        }
        
        return $body;
    }
    
    /**
     * Validate post data before sending to API
     *
     * @param array $post_data
     * @return bool|WP_Error True if valid, error otherwise
     */
    private function validate_post_data($post_data) {
        // Check required fields
        if (empty($post_data['summary'])) {
            return new WP_Error(
                'missing_summary',
                __('Post summary is required.', 'local-seo-autopilot')
            );
        }
        
        // Check summary length (max 1500 characters for GBP)
        if (strlen($post_data['summary']) > 1500) {
            return new WP_Error(
                'summary_too_long',
                __('Post summary must be 1500 characters or less.', 'local-seo-autopilot')
            );
        }
        
        // Validate topic type if provided
        $valid_topics = array('STANDARD', 'EVENT', 'OFFER', 'PRODUCT');
        if (!empty($post_data['topicType']) && !in_array($post_data['topicType'], $valid_topics)) {
            return new WP_Error(
                'invalid_topic',
                __('Invalid post topic type.', 'local-seo-autopilot')
            );
        }
        
        return true;
    }
    
    /**
     * Format post data for Google Business Profile API
     *
     * @param array $post_data
     * @return array
     */
    private function format_post_for_api($post_data) {
        $formatted = array(
            'languageCode' => 'en',
            'summary' => $post_data['summary']
        );
        
        // Add topic type (default to STANDARD)
        $formatted['topicType'] = $post_data['topicType'] ?? 'STANDARD';
        
        // Add call to action if provided
        if (!empty($post_data['callToAction'])) {
            $formatted['callToAction'] = array(
                'actionType' => $post_data['callToAction']['actionType'] ?? 'LEARN_MORE',
                'url' => $post_data['callToAction']['url'] ?? ''
            );
        }
        
        // Add media if provided
        if (!empty($post_data['media'])) {
            $formatted['media'] = array();
            foreach ($post_data['media'] as $media_item) {
                $formatted['media'][] = array(
                    'mediaFormat' => 'PHOTO',
                    'sourceUrl' => $media_item['url']
                );
            }
        }
        
        // Add event data if topic is EVENT
        if ($formatted['topicType'] === 'EVENT' && !empty($post_data['event'])) {
            $formatted['event'] = array(
                'title' => $post_data['event']['title'] ?? '',
                'schedule' => array(
                    'startDate' => $post_data['event']['startDate'] ?? '',
                    'startTime' => $post_data['event']['startTime'] ?? '',
                    'endDate' => $post_data['event']['endDate'] ?? '',
                    'endTime' => $post_data['event']['endTime'] ?? ''
                )
            );
        }
        
        // Add offer data if topic is OFFER
        if ($formatted['topicType'] === 'OFFER' && !empty($post_data['offer'])) {
            $formatted['offer'] = array(
                'couponCode' => $post_data['offer']['couponCode'] ?? '',
                'redeemOnlineUrl' => $post_data['offer']['redeemOnlineUrl'] ?? '',
                'termsConditions' => $post_data['offer']['termsConditions'] ?? ''
            );
        }
        
        return $formatted;
    }
    
    /**
     * Get the currently selected location name
     *
     * @return string|null
     */
    public function get_selected_location() {
        return get_option('local_seo_gbp_location');
    }
    
    /**
     * Get the currently selected account name
     *
     * @return string|null
     */
    public function get_selected_account() {
        return get_option('local_seo_gbp_account');
    }
    
    /**
     * Store selected account
     *
     * @param string $account_name
     */
    public function set_selected_account($account_name) {
        update_option('local_seo_gbp_account', sanitize_text_field($account_name), false);
    }
    
    /**
     * Store selected location
     *
     * @param string $location_name
     */
    public function set_selected_location($location_name) {
        update_option('local_seo_gbp_location', sanitize_text_field($location_name), false);
    }
    
    /**
     * Test API connection
     *
     * @return bool|WP_Error True if connected, error otherwise
     */
    public function test_connection() {
        $accounts = $this->get_accounts();
        
        if (is_wp_error($accounts)) {
            return $accounts;
        }
        
        if (empty($accounts)) {
            return new WP_Error(
                'no_accounts',
                __('No Google Business Profile accounts found.', 'local-seo-autopilot')
            );
        }
        
        return true;
    }
}
