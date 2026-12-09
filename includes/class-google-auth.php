<?php
/**
 * Google OAuth 2.0 Authentication Handler
 *
 * @package    Local_SEO_Autopilot
 * @subpackage Local_SEO_Autopilot/includes
 * @version    2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Local_SEO_Google_Auth {
    
    /**
     * OAuth 2.0 endpoints
     */
    const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';
    
    /**
     * Required OAuth scopes
     */
    const SCOPES = [
        'https://www.googleapis.com/auth/business.manage'
    ];
    
    /**
     * Option keys for storing data
     */
    private $option_tokens = 'local_seo_gbp_tokens';
    private $option_client_id = 'local_seo_gbp_client_id';
    private $option_client_secret = 'local_seo_gbp_client_secret';
    
    /**
     * Initialize the class
     */
    public function __construct() {
        add_action('admin_init', array($this, 'handle_oauth_callback'));
    }
    
    /**
     * Get the OAuth authorization URL
     *
     * @return string|WP_Error Authorization URL or error
     */
    public function get_auth_url() {
        $client_id = $this->get_client_id();
        
        if (!$client_id) {
            return new WP_Error(
                'missing_client_id',
                __('Google Client ID not configured. Please add it in settings.', 'local-seo-autopilot')
            );
        }
        
        $redirect_uri = $this->get_redirect_uri();
        $state = $this->generate_state_token();
        
        // Store state for verification
        set_transient('local_seo_oauth_state', $state, 600); // 10 minutes
        
        $params = array(
            'client_id' => $client_id,
            'redirect_uri' => $redirect_uri,
            'response_type' => 'code',
            'scope' => implode(' ', self::SCOPES),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state
        );
        
        return self::AUTH_URL . '?' . http_build_query($params);
    }
    
    /**
     * Handle OAuth callback from Google
     */
    public function handle_oauth_callback() {
        // Check if this is an OAuth callback
        if (!isset($_GET['code']) || !isset($_GET['state'])) {
            return;
        }
        
        // Verify this is our settings page
        if (!isset($_GET['page']) || $_GET['page'] !== 'lsa-google-settings') {
            return;
        }
        
        // Verify nonce and state
        $stored_state = get_transient('local_seo_oauth_state');
        if (!$stored_state || $_GET['state'] !== $stored_state) {
            wp_die(__('Invalid OAuth state. Please try again.', 'local-seo-autopilot'));
        }
        
        // Delete the state token
        delete_transient('local_seo_oauth_state');
        
        // Exchange code for tokens
        $code = sanitize_text_field($_GET['code']);
        $tokens = $this->exchange_code_for_tokens($code);
        
        if (is_wp_error($tokens)) {
            add_settings_error(
                'local_seo_google_auth',
                'oauth_error',
                $tokens->get_error_message(),
                'error'
            );
        } else {
            // Store tokens
            $this->store_tokens($tokens);
            
            add_settings_error(
                'local_seo_google_auth',
                'oauth_success',
                __('Successfully connected to Google Business Profile!', 'local-seo-autopilot'),
                'success'
            );
        }
        
        // Redirect to clean URL
        wp_redirect(admin_url('admin.php?page=lsa-google-settings'));
        exit;
    }
    
    /**
     * Exchange authorization code for access and refresh tokens
     *
     * @param string $code Authorization code
     * @return array|WP_Error Token data or error
     */
    private function exchange_code_for_tokens($code) {
        $client_id = $this->get_client_id();
        $client_secret = $this->get_client_secret();
        
        if (!$client_id || !$client_secret) {
            return new WP_Error(
                'missing_credentials',
                __('OAuth credentials not configured.', 'local-seo-autopilot')
            );
        }
        
        $response = wp_remote_post(self::TOKEN_URL, array(
            'body' => array(
                'code' => $code,
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'redirect_uri' => $this->get_redirect_uri(),
                'grant_type' => 'authorization_code'
            )
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            return new WP_Error(
                'oauth_error',
                sprintf(
                    __('OAuth error: %s', 'local-seo-autopilot'),
                    $body['error_description'] ?? $body['error']
                )
            );
        }
        
        return $body;
    }
    
    /**
     * Get a valid access token (refreshes if needed)
     *
     * @return string|WP_Error Access token or error
     */
    public function get_access_token() {
        $tokens = $this->get_tokens();
        
        if (!$tokens) {
            return new WP_Error(
                'not_connected',
                __('Not connected to Google. Please connect your account first.', 'local-seo-autopilot')
            );
        }
        
        // Check if token is still valid (with 5 minute buffer)
        $expires_at = $tokens['expires_at'] ?? 0;
        if ($expires_at > (time() + 300)) {
            return $tokens['access_token'];
        }
        
        // Token expired, refresh it
        $new_tokens = $this->refresh_access_token($tokens['refresh_token']);
        
        if (is_wp_error($new_tokens)) {
            return $new_tokens;
        }
        
        return $new_tokens['access_token'];
    }
    
    /**
     * Refresh the access token using refresh token
     *
     * @param string $refresh_token Refresh token
     * @return array|WP_Error New token data or error
     */
    private function refresh_access_token($refresh_token) {
        $client_id = $this->get_client_id();
        $client_secret = $this->get_client_secret();
        
        $response = wp_remote_post(self::TOKEN_URL, array(
            'body' => array(
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => $refresh_token,
                'grant_type' => 'refresh_token'
            )
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            return new WP_Error(
                'refresh_error',
                sprintf(
                    __('Token refresh error: %s', 'local-seo-autopilot'),
                    $body['error_description'] ?? $body['error']
                )
            );
        }
        
        // Add refresh token back (not always returned)
        if (!isset($body['refresh_token'])) {
            $body['refresh_token'] = $refresh_token;
        }
        
        // Store updated tokens
        $this->store_tokens($body);
        
        return $body;
    }
    
    /**
     * Store tokens securely
     *
     * @param array $tokens Token data from Google
     */
    private function store_tokens($tokens) {
        // Add expiration timestamp
        $tokens['expires_at'] = time() + ($tokens['expires_in'] ?? 3600);
        
        // Encrypt and store
        $encrypted = $this->encrypt_data($tokens);
        update_option($this->option_tokens, $encrypted, false);
    }
    
    /**
     * Get stored tokens
     *
     * @return array|null Token data or null
     */
    private function get_tokens() {
        $encrypted = get_option($this->option_tokens);
        
        if (!$encrypted) {
            return null;
        }
        
        return $this->decrypt_data($encrypted);
    }
    
    /**
     * Check if user is connected to Google
     *
     * @return bool
     */
    public function is_connected() {
        $tokens = $this->get_tokens();
        return !empty($tokens['refresh_token']);
    }
    
    /**
     * Revoke access and delete tokens
     *
     * @return bool|WP_Error
     */
    public function revoke_access() {
        $tokens = $this->get_tokens();
        
        if (!$tokens) {
            return true; // Already disconnected
        }
        
        // Revoke the token with Google
        if (!empty($tokens['access_token'])) {
            wp_remote_post(self::REVOKE_URL, array(
                'body' => array(
                    'token' => $tokens['access_token']
                )
            ));
        }
        
        // Delete stored tokens
        delete_option($this->option_tokens);
        
        // Clear selected account/location
        delete_option('local_seo_gbp_account');
        delete_option('local_seo_gbp_location');
        
        return true;
    }
    
    /**
     * Get OAuth redirect URI
     *
     * @return string
     */
    private function get_redirect_uri() {
        return admin_url('admin.php?page=lsa-google-settings');
    }
    
    /**
     * Generate a secure state token
     *
     * @return string
     */
    private function generate_state_token() {
        return wp_generate_password(32, false);
    }
    
    /**
     * Get client ID
     *
     * @return string|null
     */
    private function get_client_id() {
        return get_option($this->option_client_id);
    }
    
    /**
     * Get client secret
     *
     * @return string|null
     */
    private function get_client_secret() {
        $encrypted = get_option($this->option_client_secret);
        
        if (!$encrypted) {
            return null;
        }
        
        return $this->decrypt_data($encrypted);
    }
    
    /**
     * Store client credentials
     *
     * @param string $client_id
     * @param string $client_secret
     */
    public function store_credentials($client_id, $client_secret) {
        update_option($this->option_client_id, sanitize_text_field($client_id), false);
        
        $encrypted_secret = $this->encrypt_data($client_secret);
        update_option($this->option_client_secret, $encrypted_secret, false);
    }
    
    /**
     * Encrypt sensitive data
     *
     * @param mixed $data Data to encrypt
     * @return string
     */
    private function encrypt_data($data) {
        $data = maybe_serialize($data);
        
        // Use WordPress salts for encryption key
        $key = wp_salt('auth');
        $iv = substr(wp_salt('secure_auth'), 0, 16);
        
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($encrypted);
    }
    
    /**
     * Decrypt sensitive data
     *
     * @param string $encrypted Encrypted data
     * @return mixed
     */
    private function decrypt_data($encrypted) {
        $encrypted = base64_decode($encrypted);
        
        $key = wp_salt('auth');
        $iv = substr(wp_salt('secure_auth'), 0, 16);
        
        $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
        return maybe_unserialize($decrypted);
    }
}
