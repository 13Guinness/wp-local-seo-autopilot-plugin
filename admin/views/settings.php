<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap">
    <h1>Local SEO Autopilot - Settings</h1>
    
    <form method="post" action="options.php">
        <?php settings_fields('lsa_settings'); ?>
        
        <h2>API Configuration</h2>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="lsa_api_key">Anthropic Claude API Key</label></th>
                <td>
                    <?php
                    $api_key = get_option('lsa_api_key');
                    $has_key = !empty($api_key);
                    ?>
                    <input type="password" id="lsa_api_key" name="lsa_api_key" value="<?php echo $has_key ? str_repeat('•', 50) : ''; ?>" class="regular-text" placeholder="sk-ant-..." />
                    <p class="description">
                        Get your API key from <a href="https://console.anthropic.com/" target="_blank">Anthropic Console</a>
                        <?php if ($has_key): ?>
                        <br><strong style="color: #46b450;">✓ API key is configured</strong>
                        <?php endif; ?>
                    </p>
                </td>
            </tr>
        </table>
        
        <h2>Business Information</h2>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="lsa_business_name">Business Name</label></th>
                <td>
                    <input type="text" id="lsa_business_name" name="lsa_business_name" value="<?php echo esc_attr(get_option('lsa_business_name', get_bloginfo('name'))); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="lsa_business_phone">Phone Number</label></th>
                <td>
                    <input type="tel" id="lsa_business_phone" name="lsa_business_phone" value="<?php echo esc_attr(get_option('lsa_business_phone')); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="lsa_business_address">Street Address</label></th>
                <td>
                    <input type="text" id="lsa_business_address" name="lsa_business_address" value="<?php echo esc_attr(get_option('lsa_business_address')); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="lsa_business_city">City</label></th>
                <td>
                    <input type="text" id="lsa_business_city" name="lsa_business_city" value="<?php echo esc_attr(get_option('lsa_business_city')); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="lsa_business_state">State</label></th>
                <td>
                    <input type="text" id="lsa_business_state" name="lsa_business_state" value="<?php echo esc_attr(get_option('lsa_business_state')); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="lsa_business_zip">ZIP Code</label></th>
                <td>
                    <input type="text" id="lsa_business_zip" name="lsa_business_zip" value="<?php echo esc_attr(get_option('lsa_business_zip')); ?>" class="regular-text" />
                </td>
            </tr>
        </table>
        
        <?php submit_button(); ?>
    </form>
</div>
