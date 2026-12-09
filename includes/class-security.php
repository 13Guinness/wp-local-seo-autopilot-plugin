<?php
/**
 * Security Utilities Class
 * Handles security validation, sanitization, and rate limiting
 */

if (!defined('ABSPATH')) {
    exit;
}

class LSA_Security {
    
    /**
     * Verify admin capability and nonce
     * 
     * @param string $nonce_key Nonce key to verify
     * @return bool|WP_Error True if valid, WP_Error if not
     */
    public static function verify_admin_request($nonce_key = 'lsa_nonce') {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            return new WP_Error('unauthorized', 'You must be logged in to perform this action.');
        }
        
        // Check user capability
        if (!current_user_can('manage_options')) {
            return new WP_Error('forbidden', 'You do not have permission to perform this action.');
        }
        
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], $nonce_key)) {
            return new WP_Error('invalid_nonce', 'Security check failed. Please refresh the page and try again.');
        }
        
        return true;
    }
    
    /**
     * Sanitize URL with validation
     * 
     * @param string $url URL to sanitize
     * @param bool $required Whether URL is required
     * @return string|WP_Error Sanitized URL or error
     */
    public static function sanitize_url($url, $required = true) {
        $url = trim($url);
        
        if (empty($url)) {
            if ($required) {
                return new WP_Error('invalid_url', 'URL is required.');
            }
            return '';
        }
        
        // Add protocol if missing
        if (!preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://' . $url;
        }
        
        // Sanitize
        $sanitized = esc_url_raw($url);
        
        // Validate
        if (!filter_var($sanitized, FILTER_VALIDATE_URL)) {
            return new WP_Error('invalid_url', 'Invalid URL format: ' . esc_html($url));
        }
        
        // Check for suspicious patterns
        if (self::is_suspicious_url($sanitized)) {
            return new WP_Error('suspicious_url', 'URL appears to be malicious.');
        }
        
        return $sanitized;
    }
    
    /**
     * Check for suspicious URL patterns
     */
    private static function is_suspicious_url($url) {
        $suspicious_patterns = array(
            'javascript:',
            'data:',
            'vbscript:',
            '<script',
            'onclick=',
            'onerror=',
        );
        
        $url_lower = strtolower($url);
        foreach ($suspicious_patterns as $pattern) {
            if (strpos($url_lower, $pattern) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Sanitize array of URLs
     * 
     * @param array $urls Array of URLs
     * @param int $max_count Maximum number of URLs allowed
     * @return array|WP_Error Sanitized URLs or error
     */
    public static function sanitize_url_array($urls, $max_count = 10) {
        if (!is_array($urls)) {
            return new WP_Error('invalid_input', 'URLs must be provided as an array.');
        }
        
        if (count($urls) > $max_count) {
            return new WP_Error('too_many_urls', "Maximum $max_count URLs allowed.");
        }
        
        $sanitized = array();
        foreach ($urls as $url) {
            if (empty($url)) {
                continue; // Skip empty URLs
            }
            
            $result = self::sanitize_url($url, false);
            
            if (is_wp_error($result)) {
                return $result;
            }
            
            $sanitized[] = $result;
        }
        
        return $sanitized;
    }
    
    /**
     * Validate and sanitize integer
     * 
     * @param mixed $value Value to validate
     * @param int $min Minimum value
     * @param int $max Maximum value
     * @param int $default Default value if invalid
     * @return int Validated integer
     */
    public static function sanitize_int($value, $min = 0, $max = PHP_INT_MAX, $default = 0) {
        $value = intval($value);
        
        if ($value < $min || $value > $max) {
            return $default;
        }
        
        return $value;
    }
    
    /**
     * Sanitize text with length limit
     * 
     * @param string $text Text to sanitize
     * @param int $max_length Maximum length
     * @return string Sanitized text
     */
    public static function sanitize_text($text, $max_length = 255) {
        $text = sanitize_text_field($text);
        
        if (strlen($text) > $max_length) {
            $text = substr($text, 0, $max_length);
        }
        
        return $text;
    }
    
    /**
     * Sanitize API key
     * 
     * @param string $api_key API key to sanitize
     * @return string|WP_Error Sanitized key or error
     */
    public static function sanitize_api_key($api_key) {
        $api_key = trim($api_key);
        
        if (empty($api_key)) {
            return new WP_Error('empty_api_key', 'API key cannot be empty.');
        }
        
        // Remove any whitespace
        $api_key = preg_replace('/\s+/', '', $api_key);
        
        // Validate format (basic check for Anthropic keys)
        if (!preg_match('/^sk-ant-[a-zA-Z0-9_-]+$/', $api_key)) {
            return new WP_Error('invalid_api_key', 'API key format is invalid. Should start with "sk-ant-".');
        }
        
        return $api_key;
    }
    
    /**
     * Validate and sanitize integer
     * 
     * @param mixed $value Value to validate
     * @param int $min Minimum value
     * @param int $max Maximum value
     * @param int $default Default value if invalid
     * @return int Validated integer
     */
    public static function validate_integer($value, $min = 0, $max = PHP_INT_MAX, $default = 0) {
        $value = intval($value);
        
        if ($value < $min || $value > $max) {
            return $default;
        }
        
        return $value;
    }
    
    /**
     * Rate limiting for API calls
     * 
     * @param string $action Action identifier
     * @param int $max_requests Maximum requests allowed
     * @param int $time_window Time window in seconds
     * @return bool|WP_Error True if allowed, error if rate limited
     */
    public static function check_rate_limit($action, $max_requests = 10, $time_window = 3600) {
        $user_id = get_current_user_id();
        $transient_key = 'lsa_rate_' . $action . '_' . $user_id;
        
        $requests = get_transient($transient_key);
        
        if ($requests === false) {
            // First request in this time window
            set_transient($transient_key, 1, $time_window);
            return true;
        }
        
        if ($requests >= $max_requests) {
            $time_remaining = self::get_transient_expiration($transient_key);
            return new WP_Error(
                'rate_limit_exceeded',
                sprintf(
                    'Rate limit exceeded. Please try again in %d minutes.',
                    ceil($time_remaining / 60)
                )
            );
        }
        
        // Increment counter
        set_transient($transient_key, $requests + 1, $time_window);
        return true;
    }
    
    /**
     * Get remaining time for transient
     */
    private static function get_transient_expiration($transient_key) {
        global $wpdb;
        
        $timeout = $wpdb->get_var($wpdb->prepare(
            "SELECT option_value FROM $wpdb->options WHERE option_name = %s",
            '_transient_timeout_' . $transient_key
        ));
        
        if ($timeout) {
            return max(0, $timeout - time());
        }
        
        return 0;
    }
    
    /**
     * Sanitize HTML output for display
     * 
     * @param string $html HTML to sanitize
     * @return string Sanitized HTML
     */
    public static function sanitize_html_output($html) {
        // Allow only safe HTML tags
        $allowed_tags = array(
            'p' => array(),
            'br' => array(),
            'strong' => array(),
            'em' => array(),
            'ul' => array(),
            'ol' => array(),
            'li' => array(),
            'h1' => array(),
            'h2' => array(),
            'h3' => array(),
            'h4' => array(),
            'a' => array(
                'href' => array(),
                'title' => array(),
                'target' => array(),
            ),
            'code' => array(),
            'pre' => array(),
        );
        
        return wp_kses($html, $allowed_tags);
    }
    
    /**
     * Encrypt sensitive data
     * 
     * @param string $data Data to encrypt
     * @return string Encrypted data
     */
    public static function encrypt($data) {
        if (!function_exists('openssl_encrypt')) {
            // Fallback to base64 encoding (not secure, but better than nothing)
            return base64_encode($data);
        }
        
        $key = self::get_encryption_key();
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
        
        // Combine IV and encrypted data
        return base64_encode($iv . '::' . $encrypted);
    }
    
    /**
     * Decrypt sensitive data
     * 
     * @param string $data Encrypted data
     * @return string Decrypted data
     */
    public static function decrypt($data) {
        if (!function_exists('openssl_decrypt')) {
            // Fallback
            return base64_decode($data);
        }
        
        $key = self::get_encryption_key();
        $data = base64_decode($data);
        
        if (strpos($data, '::') === false) {
            // Old format or invalid
            return '';
        }
        
        list($iv, $encrypted) = explode('::', $data, 2);
        
        return openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
    }
    
    /**
     * Get or create encryption key
     */
    private static function get_encryption_key() {
        $key = get_option('lsa_encryption_key');
        
        if (empty($key)) {
            // Generate new key
            if (function_exists('openssl_random_pseudo_bytes')) {
                $key = openssl_random_pseudo_bytes(32);
            } else {
                $key = wp_generate_password(32, true, true);
            }
            
            $key = base64_encode($key);
            update_option('lsa_encryption_key', $key, false); // Don't autoload
        }
        
        return base64_decode($key);
    }
    
    /**
     * Log security event
     * 
     * @param string $event Event description
     * @param string $severity Severity level (info, warning, error)
     */
    public static function log_event($event, $severity = 'info') {
        if (!WP_DEBUG_LOG) {
            return;
        }
        
        $user_id = get_current_user_id();
        $user_ip = self::get_user_ip();
        
        $log_message = sprintf(
            '[Local SEO Autopilot] [%s] User: %d, IP: %s, Event: %s',
            strtoupper($severity),
            $user_id,
            $user_ip,
            $event
        );
        
        error_log($log_message);
    }
    
    /**
     * Get user IP address (safely)
     */
    private static function get_user_ip() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        }
        
        // Validate IP
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'Unknown';
    }
    
    /**
     * Validate JSON data
     * 
     * @param string $json JSON string
     * @param int $max_depth Maximum depth
     * @return array|WP_Error Decoded data or error
     */
    public static function validate_json($json, $max_depth = 10) {
        if (empty($json)) {
            return new WP_Error('empty_json', 'JSON data is empty.');
        }
        
        $data = json_decode($json, true, $max_depth);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('invalid_json', 'Invalid JSON: ' . json_last_error_msg());
        }
        
        return $data;
    }
}
