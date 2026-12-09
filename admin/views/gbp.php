<?php if (!defined('ABSPATH')) exit;

// Initialize Google integration
$auth = new Local_SEO_Google_Auth();
$is_connected = $auth->is_connected();
?>
<div class="wrap">
    <h1>🚀 GBP Post Generator</h1>
    <p class="description">Generate AI-powered Google Business Profile posts</p>
    
    <?php if (!$is_connected): ?>
    <!-- Connection Notice -->
    <div class="notice notice-warning inline" style="margin: 20px 0;">
        <p>
            <strong><?php _e('Not connected to Google Business Profile', 'local-seo-autopilot'); ?></strong><br>
            <a href="<?php echo admin_url('admin.php?page=lsa-google-settings'); ?>">
                <?php _e('Connect your Google account to start posting directly to Google', 'local-seo-autopilot'); ?>
            </a>
        </p>
    </div>
    <?php endif; ?>
    
    <div class="lsa-analysis-form">
        <table class="form-table">
            <tr>
                <th><label>Business Name</label></th>
                <td><input type="text" id="business-name" class="regular-text" value="<?php echo esc_attr(get_option('lsa_business_name', get_bloginfo('name'))); ?>" /></td>
            </tr>
            <tr>
                <th><label>City</label></th>
                <td><input type="text" id="city" class="regular-text" value="<?php echo esc_attr(get_option('lsa_business_city')); ?>" /></td>
            </tr>
            <tr>
                <th><label>Service/Industry</label></th>
                <td><input type="text" id="service" class="regular-text" placeholder="e.g., Mobile Notary" /></td>
            </tr>
            <tr>
                <th><label>Number of Posts</label></th>
                <td><input type="number" id="num-posts" class="small-text" value="10" min="1" max="20" /></td>
            </tr>
            <tr>
                <th><label>Tone</label></th>
                <td>
                    <select id="tone">
                        <option value="professional">Professional</option>
                        <option value="friendly">Friendly</option>
                        <option value="casual">Casual</option>
                        <option value="authoritative">Authoritative</option>
                    </select>
                </td>
            </tr>
        </table>
        
        <p class="submit">
            <button type="button" id="generate-posts" class="button button-primary button-large">
                ✨ Generate Posts
            </button>
            <span class="spinner"></span>
        </p>
    </div>
    
    <div id="status-area" class="lsa-status-area">
        <div>⏱️ <span class="lsa-timer">0:00</span></div>
        <div id="status-message"></div>
    </div>
    
    <div id="posts-results" style="display:none;">
        <h2>Generated Posts</h2>
        <div id="posts-content"></div>
        <p><button id="download-posts" class="button">📥 Download CSV</button></p>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    var startTime;
    var timerInterval;
    
    // Load saved GBP posts
    function loadSavedResults() {
        var savedResults = localStorage.getItem('lsa_gbp_results');
        var savedTimestamp = localStorage.getItem('lsa_gbp_timestamp');
        
        if (savedResults && savedTimestamp) {
            try {
                var data = JSON.parse(savedResults);
                var age = Math.floor((Date.now() - parseInt(savedTimestamp)) / 1000 / 60);
                
                renderPosts(data);
                $('#posts-results').show();
                
                var timeAgo = age < 60 ? age + ' minutes ago' : Math.floor(age / 60) + ' hours ago';
                $('#posts-results').prepend(
                    '<div class="notice notice-info inline" style="margin: 0 0 20px 0;"><p>' +
                    '📊 <strong>Showing saved posts</strong> from ' + timeAgo + '. ' +
                    '<a href="#" id="clear-saved-gbp" style="text-decoration: underline;">Clear and generate new posts</a>' +
                    '</p></div>'
                );
                
                $('#clear-saved-gbp').on('click', function(e) {
                    e.preventDefault();
                    localStorage.removeItem('lsa_gbp_results');
                    localStorage.removeItem('lsa_gbp_timestamp');
                    $('#posts-results').hide();
                });
            } catch(e) {
                console.error('Failed to load saved GBP posts:', e);
            }
        }
    }
    
    function renderPosts(data) {
        var html = '<div class="lsa-posts-grid">';
        data.posts.forEach(function(post, i) {
            var postText = (post.title ? post.title + '\n\n' : '') + post.content + (post.cta ? '\n\n' + post.cta : '');
            
            html += '<div class="lsa-post-card" data-post-index="' + i + '">';
            html += '<div class="post-header">';
            html += '<h3>📝 Post ' + (i+1) + (post.title ? ': ' + post.title : '') + '</h3>';
            html += '<div class="post-actions">';
            html += '<button class="button button-small copy-post-btn" data-post="' + i + '">📋 Copy</button>';
            <?php if ($is_connected): ?>
            html += '<button class="button button-primary button-small post-to-google-btn" data-post="' + i + '" data-content="' + post.content.replace(/"/g, '&quot;') + '">📤 Post to Google</button>';
            <?php endif; ?>
            html += '</div>';
            html += '</div>';
            html += '<div class="post-content">' + post.content.replace(/\n/g, '<br>') + '</div>';
            if (post.cta) html += '<p class="post-cta"><strong>📢 CTA:</strong> ' + post.cta + '</p>';
            html += '<p class="post-meta">💬 ' + post.word_count + ' words · ' + post.character_count + ' characters</p>';
            html += '<div class="post-status-area" style="margin-top: 15px; display: none;"><div class="post-status"></div></div>';
            html += '<textarea class="post-text-hidden" style="display:none;">' + postText + '</textarea>';
            html += '</div>';
        });
        html += '</div>';
        
        $('#posts-content').html(html);
        
        // Add copy button handlers
        $('.copy-post-btn').on('click', function() {
            var postIndex = $(this).data('post');
            var postText = $('.lsa-post-card').eq(postIndex).find('.post-text-hidden').val();
            copyToClipboard(postText, $(this));
        });
        
        // Add post to Google handlers
        $('.post-to-google-btn').on('click', function() {
            var $button = $(this);
            var $card = $button.closest('.lsa-post-card');
            var $statusArea = $card.find('.post-status-area');
            var $status = $card.find('.post-status');
            var content = $button.data('content');
            
            $button.prop('disabled', true).text('Posting...');
            $statusArea.show();
            $status.removeClass('success error').addClass('posting')
                   .html('<span class="spinner is-active" style="float: none; margin: 0 5px 0 0;"></span>Posting to Google...');
            
            $.ajax({
                url: lsaData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'post_to_gbp',
                    nonce: '<?php echo wp_create_nonce('post_to_gbp'); ?>',
                    post_data: {
                        summary: content,
                        topicType: 'STANDARD'
                    }
                },
                success: function(response) {
                    if (response.success) {
                        $status.removeClass('posting').addClass('success')
                               .html('✓ ' + response.data.message);
                        $button.text('Posted!');
                    } else {
                        $status.removeClass('posting').addClass('error')
                               .html('✗ ' + response.data.message);
                        $button.prop('disabled', false).text('📤 Post to Google');
                    }
                },
                error: function() {
                    $status.removeClass('posting').addClass('error')
                           .html('✗ Network error. Please try again.');
                    $button.prop('disabled', false).text('📤 Post to Google');
                }
            });
        });
    }
    
    // Load on page load
    loadSavedResults();
    
    // Load saved form fields
    function loadSavedFormFields() {
        var savedFields = localStorage.getItem('lsa_gbp_form');
        if (savedFields) {
            try {
                var fields = JSON.parse(savedFields);
                if (fields.business_name) $('#business-name').val(fields.business_name);
                if (fields.city) $('#city').val(fields.city);
                if (fields.service) $('#service').val(fields.service);
                if (fields.num_posts) $('#num-posts').val(fields.num_posts);
                if (fields.tone) $('#tone').val(fields.tone);
            } catch(e) {
                console.error('Failed to load saved form fields:', e);
            }
        }
    }
    
    // Save form fields on change
    function saveFormFields() {
        var fields = {
            business_name: $('#business-name').val(),
            city: $('#city').val(),
            service: $('#service').val(),
            num_posts: $('#num-posts').val(),
            tone: $('#tone').val()
        };
        localStorage.setItem('lsa_gbp_form', JSON.stringify(fields));
    }
    
    loadSavedFormFields();
    $('#business-name, #city, #service, #num-posts, #tone').on('change blur', saveFormFields);
    
    function startTimer() {
        startTime = Date.now();
        timerInterval = setInterval(function() {
            var elapsed = Math.floor((Date.now() - startTime) / 1000);
            var minutes = Math.floor(elapsed / 60);
            var seconds = elapsed % 60;
            var timeStr = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
            $('.lsa-timer').text(timeStr);
        }, 100);
    }
    
    function stopTimer() {
        if (timerInterval) {
            clearInterval(timerInterval);
        }
    }
    
    function updateStatus(message) {
        $('#status-message').html('<strong>Status:</strong> ' + message);
    }
    
    function copyToClipboard(text, button) {
        navigator.clipboard.writeText(text).then(function() {
            var originalText = button.text();
            button.text('✓ Copied!');
            setTimeout(function() {
                button.text(originalText);
            }, 2000);
        });
    }
    
    $('#generate-posts').on('click', function() {
        var button = $(this);
        var spinner = button.next('.spinner');
        
        button.prop('disabled', true);
        spinner.addClass('is-active');
        $('#posts-results').hide();
        
        // Show status
        $('#status-area').show();
        updateStatus('Analyzing your business...');
        startTimer();
        
        setTimeout(function() { updateStatus('Researching post ideas...'); }, 2000);
        setTimeout(function() { updateStatus('Generating posts...'); }, 4000);
        setTimeout(function() { updateStatus('Adding CTAs and formatting...'); }, 8000);
        
        $.ajax({
            url: lsaData.ajaxurl,
            type: 'POST',
            data: {
                action: 'lsa_generate_gbp_posts',
                nonce: lsaData.nonce,
                business_name: $('#business-name').val(),
                city: $('#city').val(),
                service: $('#service').val(),
                num_posts: $('#num-posts').val(),
                tone: $('#tone').val(),
                include_cta: true
            },
            success: function(response) {
                stopTimer();
                
                if (response.success) {
                    updateStatus('Posts generated! ✓');
                    
                    // Save results for persistence
                    localStorage.setItem('lsa_gbp_results', JSON.stringify(response.data));
                    localStorage.setItem('lsa_gbp_timestamp', Date.now());
                    
                    renderPosts(response.data);
                    $('#posts-results').show();
                } else {
                    updateStatus('Error occurred');
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                stopTimer();
                updateStatus('Connection error');
                alert('An error occurred. Please try again.');
            },
            complete: function() {
                button.prop('disabled', false);
                spinner.removeClass('is-active');
            }
        });
    });
});
</script>

<style>
.lsa-status-area {
    background: #f0f6fc;
    border: 1px solid #0073aa;
    border-radius: 4px;
    padding: 15px;
    margin: 20px 0;
    display: none;
}

.lsa-timer {
    font-size: 24px;
    font-weight: bold;
    color: #0073aa;
    display: inline-block;
    min-width: 60px;
    font-family: monospace;
}

#status-message {
    margin-top: 10px;
    color: #555;
}

.lsa-posts-grid { 
    display: grid; 
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
    gap: 20px; 
    margin: 20px 0; 
}

.lsa-post-card { 
    background: #fff; 
    border: 1px solid #ddd;
    border-left: 4px solid #00a32a;
    padding: 20px; 
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s, box-shadow 0.2s;
}

.lsa-post-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.post-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 15px;
}

.post-actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
    margin-left: 10px;
}

.lsa-post-card h3 { 
    margin: 0;
    color: #1d2327;
    font-size: 16px;
    flex: 1;
}

.copy-post-btn {
    flex-shrink: 0;
}

.post-to-google-btn {
    flex-shrink: 0;
}

.post-status-area {
    margin-top: 15px;
}

.post-status {
    padding: 10px 15px;
    border-radius: 4px;
    font-size: 14px;
}

.post-status.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.post-status.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.post-status.posting {
    background: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.post-content { 
    margin: 15px 0; 
    line-height: 1.8;
    color: #555;
    font-size: 14px;
}

.post-cta { 
    background: #f0f6fc; 
    padding: 12px; 
    border-left: 3px solid #0073aa;
    border-radius: 4px;
    margin: 15px 0;
}

.post-meta { 
    color: #646970; 
    font-size: 12px; 
    margin: 10px 0 0;
    padding-top: 10px;
    border-top: 1px solid #f0f0f0;
}
</style>
