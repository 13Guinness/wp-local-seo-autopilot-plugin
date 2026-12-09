<?php
/**
 * API Handler Class
 * Handles all communication with Anthropic Claude API
 */

if (!defined('ABSPATH')) {
    exit;
}

class LSA_API_Handler {
    
    private $api_key;
    private $api_url = 'https://api.anthropic.com/v1/messages';
    private $model = 'claude-sonnet-4-20250514';
    
    public function __construct() {
        $api_key = get_option('lsa_api_key', '');
        
        error_log('[LSA API] Loading API key from database...');
        
        if (empty($api_key)) {
            error_log('[LSA API] ERROR: No API key found in database');
            $this->api_key = '';
            return;
        }
        
        // Log key prefix for debugging (first 10 chars only)
        error_log('[LSA API] API key found: ' . substr($api_key, 0, 10) . '...');
        
        // TEMPORARILY: Use key directly without decryption
        $this->api_key = $api_key;
        
        // Validate key format
        if (!preg_match('/^sk-ant-/', $this->api_key)) {
            error_log('[LSA API] WARNING: API key does not start with sk-ant-');
        }
        
        error_log('[LSA API] API key loaded successfully');
    }
    
    /**
     * Make API call to Claude
     * 
     * @param string $prompt The prompt to send
     * @param int $max_tokens Maximum tokens for response
     * @return array API response
     */
    public function call_claude($prompt, $max_tokens = 4000) {
        if (empty($this->api_key)) {
            error_log('[LSA API] ERROR: API key is empty');
            throw new Exception('Claude API key not configured. Please add your API key in Settings.');
        }
        
        error_log('[LSA API] Making API call with key: ' . substr($this->api_key, 0, 10) . '...');
        
        // Sanitize prompt
        $prompt = wp_kses_post($prompt);
        
        // Validate max_tokens (simple validation)
        $max_tokens = intval($max_tokens);
        if ($max_tokens < 100) {
            $max_tokens = 100;
        }
        if ($max_tokens > 10000) {
            $max_tokens = 10000;
        }
        
        $body = array(
            'model' => $this->model,
            'max_tokens' => $max_tokens,
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            )
        );
        
        error_log('[LSA API] Sending request to: ' . $this->api_url);
        
        $response = wp_remote_post($this->api_url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
                'x-api-key' => $this->api_key,
                'anthropic-version' => '2023-06-01'
            ),
            'body' => wp_json_encode($body),
            'timeout' => 120,
            'sslverify' => true,
            'httpversion' => '1.1'
        ));
        
        if (is_wp_error($response)) {
            $error_msg = $response->get_error_message();
            error_log('[LSA API] WordPress HTTP Error: ' . $error_msg);
            throw new Exception('API Error: ' . esc_html($error_msg));
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        error_log('[LSA API] Response status code: ' . $status_code);
        
        if ($status_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            error_log('[LSA API] Error response body: ' . $response_body);
            
            if ($status_code === 401) {
                throw new Exception('API authentication failed (401). Your API key may be invalid or expired. Please check your API key in Settings.');
            }
            
            throw new Exception('API returned status code: ' . $status_code);
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            error_log('[LSA API] API Error: ' . $body['error']['message']);
            throw new Exception('Claude API Error: ' . esc_html($body['error']['message']));
        }
        
        if (!isset($body['content'][0]['text'])) {
            error_log('[LSA API] Unexpected response format: ' . print_r($body, true));
            throw new Exception('Unexpected API response format');
        }
        
        error_log('[LSA API] Success! Response received');
        return $body['content'][0]['text'];
    }
    
    /**
     * Fetch website content
     * 
     * @param string $url URL to fetch
     * @return string HTML content
     */
    public function fetch_website($url) {
        $response = wp_remote_get($url, array(
            'timeout' => 30,
            'sslverify' => true
        ));
        
        if (is_wp_error($response)) {
            throw new Exception('Failed to fetch website: ' . $response->get_error_message());
        }
        
        return wp_remote_retrieve_body($response);
    }
    
    /**
     * Extract text content from HTML
     * 
     * @param string $html HTML content
     * @return string Plain text
     */
    public function extract_text_from_html($html) {
        // Remove script and style tags
        $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);
        
        // Strip all HTML tags
        $text = strip_tags($html);
        
        // Clean up whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        return $text;
    }
    
    /**
     * Extract schema markup from HTML
     * 
     * @param string $html HTML content
     * @return array Array of schema objects
     */
    public function extract_schema($html) {
        $schemas = array();
        
        // Find all JSON-LD script tags
        preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches);
        
        if (!empty($matches[1])) {
            foreach ($matches[1] as $json) {
                $decoded = json_decode($json, true);
                if ($decoded !== null) {
                    $schemas[] = $decoded;
                }
            }
        }
        
        return $schemas;
    }
    
    /**
     * Parse @graph structure schemas
     * 
     * @param array $schema Schema object
     * @return array Flattened array of schemas
     */
    public function parse_graph_schema($schema) {
        $parsed = array();
        
        if (isset($schema['@graph']) && is_array($schema['@graph'])) {
            foreach ($schema['@graph'] as $item) {
                if (isset($item['@type'])) {
                    $types = is_array($item['@type']) ? $item['@type'] : array($item['@type']);
                    foreach ($types as $type) {
                        $parsed[$type] = $item;
                    }
                }
            }
        } elseif (isset($schema['@type'])) {
            $types = is_array($schema['@type']) ? $schema['@type'] : array($schema['@type']);
            foreach ($types as $type) {
                $parsed[$type] = $schema;
            }
        }
        
        return $parsed;
    }
    
    /**
     * Validate API key
     * 
     * @return bool True if valid
     */
    public function validate_api_key() {
        try {
            $this->call_claude('Test', 10);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
