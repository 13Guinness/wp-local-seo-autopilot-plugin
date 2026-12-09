<?php
/**
 * Google Business Profile Settings Page
 *
 * @package    Local_SEO_Autopilot
 * @subpackage Local_SEO_Autopilot/admin/views
 * @version    2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get instances
$auth = new Local_SEO_Google_Auth();
$business = new Local_SEO_Google_Business($auth);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_referer('local_seo_google_settings');
    
    // Handle credentials update
    if (isset($_POST['client_id'])) {
        $client_id = sanitize_text_field($_POST['client_id']);
        $client_secret = isset($_POST['client_secret']) ? sanitize_text_field($_POST['client_secret']) : '';
        
        // Only save if we have values (or if updating client_id when secret exists)
        if (!empty($client_id)) {
            // If client_secret is empty, check if one is already stored
            if (empty($client_secret)) {
                $existing_secret = get_option('local_seo_gbp_client_secret');
                if ($existing_secret) {
                    // Just update the client_id, keep existing secret
                    update_option('local_seo_gbp_client_id', $client_id, false);
                    
                    add_settings_error(
                        'local_seo_google_settings',
                        'credentials_saved',
                        __('Client ID saved successfully! (Client Secret unchanged)', 'local-seo-autopilot'),
                        'success'
                    );
                } else {
                    add_settings_error(
                        'local_seo_google_settings',
                        'secret_missing',
                        __('Please enter a Client Secret.', 'local-seo-autopilot'),
                        'error'
                    );
                }
            } else {
                // Save both
                $auth->store_credentials($client_id, $client_secret);
                
                add_settings_error(
                    'local_seo_google_settings',
                    'credentials_saved',
                    __('OAuth credentials saved successfully!', 'local-seo-autopilot'),
                    'success'
                );
            }
        }
    }
    
    // Handle account/location selection
    if (isset($_POST['gbp_account'])) {
        $business->set_selected_account(sanitize_text_field($_POST['gbp_account']));
        
        add_settings_error(
            'local_seo_google_settings',
            'account_saved',
            __('Account saved successfully!', 'local-seo-autopilot'),
            'success'
        );
    }
    
    if (isset($_POST['gbp_location'])) {
        $business->set_selected_location(sanitize_text_field($_POST['gbp_location']));
        
        add_settings_error(
            'local_seo_google_settings',
            'location_saved',
            __('Location saved successfully!', 'local-seo-autopilot'),
            'success'
        );
    }
    
    // Handle disconnect
    if (isset($_POST['disconnect_google'])) {
        $auth->revoke_access();
        
        add_settings_error(
            'local_seo_google_settings',
            'disconnected',
            __('Disconnected from Google Business Profile.', 'local-seo-autopilot'),
            'success'
        );
    }
}

$is_connected = $auth->is_connected();
$accounts = array();
$locations = array();

// Only fetch accounts when explicitly requested via "Load Accounts" button
if ($is_connected) {
    $should_fetch = false;

    // Fetch ONLY if "Load Accounts" button was clicked
    if (isset($_POST['load_accounts'])) {
        $should_fetch = true;
        delete_transient('lsa_gbp_accounts_cache');
        delete_transient('lsa_gbp_accounts_error');
    }

    // Also fetch if account was just selected (to load locations)
    if (isset($_POST['gbp_account'])) {
        $should_fetch = true;
    }

    // Check for cached error (prevents retry loop)
    $cached_error = get_transient('lsa_gbp_accounts_error');
    if ($cached_error && !$should_fetch) {
        $accounts = new WP_Error('api_error', $cached_error);
    } else {
        // Check cache first
        $cached_accounts = get_transient('lsa_gbp_accounts_cache');

        if ($should_fetch) {
            // Actually fetch from API
            $accounts = $business->get_accounts();

            if (!is_wp_error($accounts)) {
                set_transient('lsa_gbp_accounts_cache', $accounts, HOUR_IN_SECONDS);
                delete_transient('lsa_gbp_accounts_error');
            } else {
                // Cache the error for 5 minutes to prevent retry loop
                set_transient('lsa_gbp_accounts_error', $accounts->get_error_message(), 5 * MINUTE_IN_SECONDS);
            }
        } elseif ($cached_accounts !== false) {
            $accounts = $cached_accounts;
        }
        // If no cache and no fetch requested, $accounts stays empty — user must click "Load Accounts"
    }

    // Fetch locations if we have an account selected and accounts loaded
    if (!is_wp_error($accounts) && !empty($accounts) && $business->get_selected_account()) {
        $cached_locations = get_transient('lsa_gbp_locations_cache');

        if ($should_fetch || $cached_locations === false) {
            $locations = $business->get_locations();

            if (!is_wp_error($locations)) {
                set_transient('lsa_gbp_locations_cache', $locations, HOUR_IN_SECONDS);
            }
        } else {
            $locations = $cached_locations;
        }
    }
}


?>

<div class="wrap local-seo-google-settings">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <?php settings_errors('local_seo_google_settings'); ?>
    <?php settings_errors('local_seo_google_auth'); ?>
    
    <div class="local-seo-settings-container">
        
        <!-- Connection Status Card -->
        <div class="card">
            <h2><?php _e('Connection Status', 'local-seo-autopilot'); ?></h2>
            
            <?php if ($is_connected): ?>
                <div class="local-seo-status-connected">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <strong><?php _e('Connected to Google Business Profile', 'local-seo-autopilot'); ?></strong>
                </div>
                
                <form method="post" style="margin-top: 15px;">
                    <?php wp_nonce_field('local_seo_google_settings'); ?>
                    <input type="hidden" name="disconnect_google" value="1">
                    <button type="submit" class="button button-secondary">
                        <?php _e('Disconnect Google Account', 'local-seo-autopilot'); ?>
                    </button>
                </form>
            <?php else: ?>
                <div class="local-seo-status-disconnected">
                    <span class="dashicons dashicons-warning"></span>
                    <strong><?php _e('Not Connected', 'local-seo-autopilot'); ?></strong>
                </div>
                
                <p><?php _e('Connect your Google Business Profile to start posting directly from WordPress.', 'local-seo-autopilot'); ?></p>
            <?php endif; ?>
        </div>
        
        <!-- OAuth Credentials -->
        <div class="card">
            <h2><?php _e('OAuth Credentials', 'local-seo-autopilot'); ?></h2>
            <p><?php _e('Enter your Google OAuth 2.0 credentials. You can get these from the Google Cloud Console.', 'local-seo-autopilot'); ?></p>
            
            <form method="post" class="local-seo-credentials-form">
                <?php wp_nonce_field('local_seo_google_settings'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="client_id"><?php _e('Client ID', 'local-seo-autopilot'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="client_id" 
                                   name="client_id" 
                                   class="regular-text"
                                   value="<?php echo esc_attr(get_option('local_seo_gbp_client_id')); ?>"
                                   placeholder="123456789-xxxxx.apps.googleusercontent.com">
                            <p class="description">
                                <?php _e('Your OAuth 2.0 Client ID from Google Cloud Console', 'local-seo-autopilot'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="client_secret"><?php _e('Client Secret', 'local-seo-autopilot'); ?></label>
                        </th>
                        <td>
                            <input type="password" 
                                   id="client_secret" 
                                   name="client_secret" 
                                   class="regular-text"
                                   placeholder="<?php echo get_option('local_seo_gbp_client_secret') ? 'Enter new secret to update' : 'Paste your Client Secret'; ?>">
                            <p class="description">
                                <?php 
                                if (get_option('local_seo_gbp_client_secret')) {
                                    _e('Client Secret is set (stored encrypted). Leave blank to keep existing, or enter new secret to update.', 'local-seo-autopilot');
                                } else {
                                    _e('Your OAuth 2.0 Client Secret from Google Cloud Console (stored encrypted)', 'local-seo-autopilot');
                                }
                                ?>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">
                        <?php _e('Save Credentials', 'local-seo-autopilot'); ?>
                    </button>
                </p>
            </form>
            
            <hr>
            
            <h3><?php _e('Setup Instructions', 'local-seo-autopilot'); ?></h3>
            <ol class="local-seo-instructions">
                <li><?php _e('Go to the Google Cloud Console', 'local-seo-autopilot'); ?></li>
                <li><?php _e('Create a new project or select an existing one', 'local-seo-autopilot'); ?></li>
                <li><?php _e('Enable these APIs:', 'local-seo-autopilot'); ?>
                    <ul style="margin-left: 20px; margin-top: 5px;">
                        <li><?php _e('Google My Business API (required for posting)', 'local-seo-autopilot'); ?></li>
                        <li><?php _e('My Business Business Information API', 'local-seo-autopilot'); ?></li>
                        <li><?php _e('My Business Account Management API', 'local-seo-autopilot'); ?></li>
                    </ul>
                </li>
                <li><?php _e('Create OAuth 2.0 credentials (Web application)', 'local-seo-autopilot'); ?></li>
                <li>
                    <?php _e('Add this as an authorized redirect URI:', 'local-seo-autopilot'); ?>
                    <br>
                    <code class="local-seo-redirect-uri"><?php echo esc_html(admin_url('admin.php?page=lsa-google-settings')); ?></code>
                    <button type="button" class="button button-small local-seo-copy-uri" data-clipboard-text="<?php echo esc_attr(admin_url('admin.php?page=lsa-google-settings')); ?>">
                        <?php _e('Copy', 'local-seo-autopilot'); ?>
                    </button>
                </li>
                <li><?php _e('Copy your Client ID and Client Secret to the form above', 'local-seo-autopilot'); ?></li>
            </ol>
            
            <p>
                <a href="https://console.cloud.google.com/" target="_blank" class="button">
                    <?php _e('Open Google Cloud Console', 'local-seo-autopilot'); ?>
                    <span class="dashicons dashicons-external"></span>
                </a>
            </p>
        </div>
        
        <!-- Connect to Google -->
        <?php if (!$is_connected && get_option('local_seo_gbp_client_id')): ?>
        <div class="card">
            <h2><?php _e('Connect to Google', 'local-seo-autopilot'); ?></h2>
            <p><?php _e('Click the button below to authorize access to your Google Business Profile.', 'local-seo-autopilot'); ?></p>
            
            <?php 
            $auth_url = $auth->get_auth_url();
            if (!is_wp_error($auth_url)): 
            ?>
                <a href="<?php echo esc_url($auth_url); ?>" class="button button-primary button-hero local-seo-google-connect">
                    <svg width="18" height="18" viewBox="0 0 18 18" style="margin-right: 8px; vertical-align: middle;">
                        <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.615z"/>
                        <path fill="#34A853" d="M9.003 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.96v2.332C2.438 15.983 5.482 18 9.003 18z"/>
                        <path fill="#FBBC05" d="M3.964 10.71c-.18-.54-.282-1.117-.282-1.71s.102-1.17.282-1.71V4.958H.957C.347 6.173 0 7.548 0 9.001c0 1.452.348 2.827.957 4.041l3.007-2.332z"/>
                        <path fill="#EA4335" d="M9.003 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.464.891 11.428 0 9.002 0 5.481 0 2.438 2.017.96 4.958L3.967 7.29c.708-2.127 2.692-3.71 5.036-3.71z"/>
                    </svg>
                    <?php _e('Connect with Google', 'local-seo-autopilot'); ?>
                </a>
            <?php else: ?>
                <div class="notice notice-error inline">
                    <p><?php echo esc_html($auth_url->get_error_message()); ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Account & Location Selection -->
        <?php if ($is_connected): ?>
        <div class="card">
            <h2><?php _e('Account & Location Selection', 'local-seo-autopilot'); ?></h2>
            
            <?php if (is_wp_error($accounts)): ?>
                <div class="notice notice-error inline">
                    <p><?php echo esc_html($accounts->get_error_message()); ?></p>
                    <p>
                        <em><?php _e('If you see a quota error, wait a few minutes and click "Load Accounts" below.', 'local-seo-autopilot'); ?></em>
                    </p>
                </div>
                <form method="post" style="margin-top: 15px;">
                    <?php wp_nonce_field('local_seo_google_settings'); ?>
                    <input type="hidden" name="load_accounts" value="1">
                    <button type="submit" class="button button-secondary">
                        🔄 <?php _e('Load Accounts', 'local-seo-autopilot'); ?>
                    </button>
                </form>
            <?php elseif (empty($accounts)): ?>
                <p><?php _e('Click the button below to load your Google Business Profile accounts.', 'local-seo-autopilot'); ?></p>
                <form method="post">
                    <?php wp_nonce_field('local_seo_google_settings'); ?>
                    <input type="hidden" name="load_accounts" value="1">
                    <button type="submit" class="button button-primary">
                        🔄 <?php _e('Load Accounts', 'local-seo-autopilot'); ?>
                    </button>
                </form>
            <?php else: ?>
                <form method="post">
                    <?php wp_nonce_field('local_seo_google_settings'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="gbp_account"><?php _e('Select Account', 'local-seo-autopilot'); ?></label>
                            </th>
                            <td>
                                <select id="gbp_account" name="gbp_account" class="regular-text">
                                    <option value=""><?php _e('-- Select an account --', 'local-seo-autopilot'); ?></option>
                                    <?php foreach ($accounts as $account): ?>
                                        <option value="<?php echo esc_attr($account['name']); ?>"
                                                <?php selected($business->get_selected_account(), $account['name']); ?>>
                                            <?php echo esc_html($account['accountName'] ?? $account['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        
                        <?php if (!empty($locations) && !is_wp_error($locations)): ?>
                        <tr>
                            <th scope="row">
                                <label for="gbp_location"><?php _e('Select Location', 'local-seo-autopilot'); ?></label>
                            </th>
                            <td>
                                <select id="gbp_location" name="gbp_location" class="regular-text">
                                    <option value=""><?php _e('-- Select a location --', 'local-seo-autopilot'); ?></option>
                                    <?php foreach ($locations as $location): ?>
                                        <option value="<?php echo esc_attr($location['name']); ?>"
                                                <?php selected($business->get_selected_location(), $location['name']); ?>>
                                            <?php echo esc_html($location['title'] ?? $location['locationName'] ?? $location['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">
                            <?php _e('Save Selection', 'local-seo-autopilot'); ?>
                        </button>
                    </p>
                </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
    </div>
</div>

<style>
.local-seo-settings-container {
    max-width: 800px;
}

.local-seo-status-connected,
.local-seo-status-disconnected {
    padding: 15px;
    border-radius: 4px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.local-seo-status-connected {
    background: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
}

.local-seo-status-disconnected {
    background: #fff3cd;
    border: 1px solid #ffeeba;
    color: #856404;
}

.local-seo-status-connected .dashicons {
    color: #28a745;
    font-size: 24px;
    width: 24px;
    height: 24px;
}

.local-seo-status-disconnected .dashicons {
    color: #ffc107;
    font-size: 24px;
    width: 24px;
    height: 24px;
}

.local-seo-google-connect {
    display: inline-flex;
    align-items: center;
}

.local-seo-redirect-uri {
    display: inline-block;
    padding: 8px 12px;
    background: #f0f0f1;
    border: 1px solid #dcdcde;
    border-radius: 4px;
    margin: 5px 0;
    user-select: all;
}

.local-seo-instructions {
    padding-left: 20px;
}

.local-seo-instructions li {
    margin-bottom: 10px;
}

.local-seo-copy-uri {
    vertical-align: middle;
    margin-left: 8px;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Copy redirect URI to clipboard
    $('.local-seo-copy-uri').on('click', function() {
        var text = $(this).data('clipboard-text');
        var $temp = $('<input>');
        $('body').append($temp);
        $temp.val(text).select();
        document.execCommand('copy');
        $temp.remove();
        
        $(this).text('<?php _e('Copied!', 'local-seo-autopilot'); ?>');
        setTimeout(() => {
            $(this).text('<?php _e('Copy', 'local-seo-autopilot'); ?>');
        }, 2000);
    });
    
    // Auto-submit account selection to load locations
    $('#gbp_account').on('change', function() {
        if ($(this).val()) {
            $(this).closest('form').submit();
        }
    });
});
</script>
