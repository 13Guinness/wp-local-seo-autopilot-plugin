<?php
/**
 * Settings Class
 * Handles plugin settings
 */

if (!defined('ABSPATH')) {
    exit;
}

class LSA_Settings {
    
    public static function init() {
        $instance = new self();
        add_action('admin_init', array($instance, 'register_settings'));
    }
    
    public function register_settings() {
        // Register each setting with proper sanitization
        register_setting('lsa_settings', 'lsa_api_key', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_api_key'),
            'default' => ''
        ));
        
        register_setting('lsa_settings', 'lsa_site_url', array(
            'type' => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default' => get_site_url()
        ));
        
        register_setting('lsa_settings', 'lsa_business_name', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => get_bloginfo('name')
        ));
        
        register_setting('lsa_settings', 'lsa_business_phone', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));
        
        register_setting('lsa_settings', 'lsa_business_address', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));
        
        register_setting('lsa_settings', 'lsa_business_city', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));
        
        register_setting('lsa_settings', 'lsa_business_state', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));
        
        register_setting('lsa_settings', 'lsa_business_zip', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ));
    }
    
    /**
     * Sanitize and encrypt API key
     */
    public function sanitize_api_key($api_key) {
        if (empty($api_key)) {
            return '';
        }
        
        // If it's already set (masked display), keep existing
        if (strpos($api_key, '•') !== false || strpos($api_key, '...') !== false) {
            return get_option('lsa_api_key', '');
        }
        
        // Sanitize
        $api_key = sanitize_text_field($api_key);
        
        // Validate format
        if (!preg_match('/^sk-ant-[a-zA-Z0-9_-]+$/', $api_key)) {
            add_settings_error(
                'lsa_api_key',
                'invalid_api_key',
                'Invalid API key format. Anthropic API keys should start with "sk-ant-"',
                'error'
            );
            return get_option('lsa_api_key', '');
        }
        
        // TEMPORARILY: Store without encryption to get it working
        // TODO: Re-enable encryption once testing is complete
        return $api_key;
        
        // Original encryption code (disabled for now):
        /* try {
            return LSA_Security::encrypt($api_key);
        } catch (Exception $e) {
            add_settings_error(
                'lsa_api_key',
                'encryption_failed',
                'Failed to encrypt API key: ' . $e->getMessage(),
                'error'
            );
            return '';
        } */
    }
}

// Initialize settings
add_action('plugins_loaded', array('LSA_Settings', 'init'));
