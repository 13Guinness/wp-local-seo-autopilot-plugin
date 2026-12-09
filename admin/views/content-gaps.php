<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap">
    <h1>📝 Content Gap Analysis</h1>
    <p class="description">Find content topics your competitors have that you don't</p>
    
    <div class="lsa-analysis-form">
        <table class="form-table">
            <tr><th>Your Website</th><td><input type="url" id="your-url" class="regular-text" value="<?php echo esc_attr(get_site_url()); ?>" readonly /></td></tr>
            <tr><th>Competitor 1</th><td><input type="url" id="comp1" class="regular-text" required /></td></tr>
            <tr><th>Competitor 2</th><td><input type="url" id="comp2" class="regular-text" /></td></tr>
            <tr><th>Competitor 3</th><td><input type="url" id="comp3" class="regular-text" /></td></tr>
        </table>
        <p class="submit">
            <button id="analyze-gaps" class="button button-primary button-large">🔍 Find Content Gaps</button>
            <span class="spinner"></span>
        </p>
    </div>
    
    <div id="status-area" class="lsa-status-area">
        <div>⏱️ <span class="lsa-timer">0:00</span></div>
        <div id="status-message"></div>
    </div>
    
    <div id="gaps-results" style="display:none;">
        <h2>Analysis Results</h2>
        <div id="gaps-content"></div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    var startTime, timerInterval;
    
    // Load saved content gap results
    function loadSavedResults() {
        var savedResults = localStorage.getItem('lsa_gaps_results');
        var savedTimestamp = localStorage.getItem('lsa_gaps_timestamp');
        
        if (savedResults && savedTimestamp) {
            try {
                var data = JSON.parse(savedResults);
                var age = Math.floor((Date.now() - parseInt(savedTimestamp)) / 1000 / 60);
                
                $('#gaps-content').html(formatGapsResults(data));
                $('#gaps-results').show();
                
                var timeAgo = age < 60 ? age + ' minutes ago' : Math.floor(age / 60) + ' hours ago';
                $('#gaps-results').prepend(
                    '<div class="notice notice-info inline" style="margin: 0 0 20px 0;"><p>' +
                    '📊 <strong>Showing saved results</strong> from ' + timeAgo + '. ' +
                    '<a href="#" id="clear-saved-gaps" style="text-decoration: underline;">Clear and run new analysis</a>' +
                    '</p></div>'
                );
                
                $('#clear-saved-gaps').on('click', function(e) {
                    e.preventDefault();
                    localStorage.removeItem('lsa_gaps_results');
                    localStorage.removeItem('lsa_gaps_timestamp');
                    $('#gaps-results').hide();
                });
            } catch(e) {
                console.error('Failed to load saved gaps:', e);
            }
        }
    }
    
    // Load saved form fields
    function loadSavedFormFields() {
        var savedFields = localStorage.getItem('lsa_gaps_form');
        if (savedFields) {
            try {
                var fields = JSON.parse(savedFields);
                if (fields.comp1) $('#comp1').val(fields.comp1);
                if (fields.comp2) $('#comp2').val(fields.comp2);
                if (fields.comp3) $('#comp3').val(fields.comp3);
            } catch(e) {
                console.error('Failed to load saved form fields:', e);
            }
        }
    }
    
    // Save form fields on change
    function saveFormFields() {
        var fields = {
            comp1: $('#comp1').val(),
            comp2: $('#comp2').val(),
            comp3: $('#comp3').val()
        };
        localStorage.setItem('lsa_gaps_form', JSON.stringify(fields));
    }
    
    // Load on page load
    loadSavedResults();
    loadSavedFormFields();
    
    // Auto-save form fields
    $('#comp1, #comp2, #comp3').on('change blur', saveFormFields);
    
    function startTimer() {
        startTime = Date.now();
        timerInterval = setInterval(function() {
            var elapsed = Math.floor((Date.now() - startTime) / 1000);
            var minutes = Math.floor(elapsed / 60);
            var seconds = elapsed % 60;
            $('.lsa-timer').text(minutes + ':' + (seconds < 10 ? '0' : '') + seconds);
        }, 100);
    }
    
    function stopTimer() {
        if (timerInterval) clearInterval(timerInterval);
    }
    
    function updateStatus(msg) {
        $('#status-message').html('<strong>Status:</strong> ' + msg);
    }
    
    function getPriorityColor(priority) {
        return priority === 'high' ? '#d63638' : priority === 'medium' ? '#dba617' : '#72aee6';
    }
    
    function formatGapsResults(data) {
        var html = '<div class="lsa-gaps-results">';
        
        // Gaps Found
        if (data.gaps && data.gaps.length > 0) {
            html += '<div class="gaps-section">';
            html += '<h3>⚠️ Content Gaps Found (' + data.gaps.length + ')</h3>';
            
            data.gaps.forEach(function(gap) {
                var color = getPriorityColor(gap.priority);
                html += '<div class="gap-card" style="border-left-color: ' + color + ';">';
                html += '<div class="gap-header">';
                html += '<h4>' + gap.title + '</h4>';
                html += '<span class="priority-badge" style="background: ' + color + ';">' + gap.priority.toUpperCase() + '</span>';
                html += '</div>';
                html += '<p class="gap-description">' + gap.description + '</p>';
                if (gap.competitor_has_it) {
                    html += '<p class="gap-meta">📍 Found on: ' + gap.competitor_has_it + '</p>';
                }
                html += '</div>';
            });
            
            html += '</div>';
        }
        
        // Blog Post Recommendations
        if (data.blog_recommendations && data.blog_recommendations.length > 0) {
            html += '<div class="gaps-section">';
            html += '<h3>💡 Recommended Blog Posts (' + data.blog_recommendations.length + ')</h3>';
            
            data.blog_recommendations.forEach(function(rec, i) {
                html += '<div class="blog-rec-card">';
                html += '<div class="blog-rec-header">';
                html += '<span class="blog-number">' + (i+1) + '</span>';
                html += '<h4>' + rec.title + '</h4>';
                html += '</div>';
                
                if (rec.target_keywords && rec.target_keywords.length > 0) {
                    html += '<div class="blog-keywords">';
                    html += '<strong>🎯 Keywords:</strong> ';
                    rec.target_keywords.forEach(function(kw) {
                        html += '<span class="keyword-tag">' + kw + '</span>';
                    });
                    html += '</div>';
                }
                
                if (rec.outline && rec.outline.length > 0) {
                    html += '<div class="blog-outline">';
                    html += '<strong>📋 Outline:</strong>';
                    html += '<ul>';
                    rec.outline.forEach(function(point) {
                        html += '<li>' + point + '</li>';
                    });
                    html += '</ul>';
                    html += '</div>';
                }
                
                if (rec.local_seo_benefit) {
                    html += '<div class="blog-benefit">';
                    html += '<strong>🚀 Local SEO Benefit:</strong> ' + rec.local_seo_benefit;
                    html += '</div>';
                }
                
                if (rec.estimated_words) {
                    html += '<p class="blog-meta">📝 Estimated: ' + rec.estimated_words + ' words</p>';
                }
                
                html += '</div>';
            });
            
            html += '</div>';
        }
        
        html += '</div>';
        return html;
    }
    
    $('#analyze-gaps').on('click', function() {
        var btn = $(this), spin = btn.next();
        btn.prop('disabled', true);
        spin.addClass('is-active');
        $('#gaps-results').hide();
        
        $('#status-area').show();
        updateStatus('Analyzing your content...');
        startTimer();
        
        setTimeout(function() { updateStatus('Scanning competitor sites...'); }, 2000);
        setTimeout(function() { updateStatus('Identifying content gaps...'); }, 5000);
        setTimeout(function() { updateStatus('Generating recommendations...'); }, 8000);
        
        $.ajax({
            url: lsaData.ajaxurl,
            type: 'POST',
            timeout: 180000, // 3 minutes
            data: {
                action: 'lsa_analyze_content_gaps',
                nonce: lsaData.nonce,
                your_url: $('#your-url').val(),
                competitors: [$('#comp1').val(), $('#comp2').val(), $('#comp3').val()].filter(Boolean)
            },
            success: function(r) {
                stopTimer();
                
                if (r.success) {
                    updateStatus('Analysis complete! ✓');
                    
                    // Save results for persistence
                    localStorage.setItem('lsa_gaps_results', JSON.stringify(r.data));
                    localStorage.setItem('lsa_gaps_timestamp', Date.now());
                    
                    $('#gaps-content').html(formatGapsResults(r.data));
                    $('#gaps-results').show();
                } else {
                    updateStatus('Error occurred');
                    alert('Error: ' + (r.data.message || r.data));
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                stopTimer();
                updateStatus('Connection error');
                
                var errorMsg = 'Connection Error\n\n';
                
                if (textStatus === 'timeout') {
                    errorMsg += 'The analysis took too long (over 3 minutes). This can happen when:\n';
                    errorMsg += '• Analyzing many competitor sites\n';
                    errorMsg += '• Competitors have large websites\n';
                    errorMsg += '• API is responding slowly\n\n';
                    errorMsg += 'Try again with fewer competitors or simpler sites.';
                } else {
                    errorMsg += 'Status: ' + textStatus + '\n';
                    if (errorThrown) {
                        errorMsg += 'Error: ' + errorThrown + '\n';
                    }
                    if (jqXHR.responseText) {
                        errorMsg += '\nServer said: ' + jqXHR.responseText.substring(0, 200);
                    }
                }
                
                alert(errorMsg);
            }
        }).always(function() {
            btn.prop('disabled', false);
            spin.removeClass('is-active');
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

.lsa-gaps-results {
    margin-top: 20px;
}

.gaps-section {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 25px;
    margin: 20px 0;
}

.gaps-section h3 {
    margin-top: 0;
    color: #1d2327;
    border-bottom: 2px solid #f0f0f0;
    padding-bottom: 10px;
}

.gap-card {
    background: #f9f9f9;
    border-left: 4px solid;
    padding: 20px;
    margin: 15px 0;
    border-radius: 4px;
}

.gap-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 10px;
}

.gap-card h4 {
    margin: 0;
    color: #1d2327;
    flex: 1;
}

.priority-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    color: white;
}

.gap-description {
    margin: 10px 0;
    line-height: 1.6;
    color: #555;
}

.gap-meta {
    margin: 10px 0 0;
    font-size: 13px;
    color: #666;
}

.blog-rec-card {
    background: white;
    border: 1px solid #ddd;
    border-left: 4px solid #00a32a;
    padding: 20px;
    margin: 15px 0;
    border-radius: 4px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.blog-rec-header {
    display: flex;
    align-items: center;
    margin-bottom: 15px;
}

.blog-number {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    background: #00a32a;
    color: white;
    border-radius: 50%;
    font-weight: bold;
    margin-right: 12px;
    flex-shrink: 0;
}

.blog-rec-card h4 {
    margin: 0;
    color: #1d2327;
    font-size: 16px;
}

.blog-keywords {
    margin: 12px 0;
    padding: 10px;
    background: #f0f6fc;
    border-radius: 4px;
}

.keyword-tag {
    display: inline-block;
    padding: 4px 10px;
    background: white;
    border: 1px solid #0073aa;
    border-radius: 12px;
    font-size: 12px;
    margin: 3px;
    color: #0073aa;
}

.blog-outline {
    margin: 12px 0;
}

.blog-outline ul {
    margin: 8px 0;
    padding-left: 20px;
}

.blog-outline li {
    margin: 5px 0;
    line-height: 1.6;
}

.blog-benefit {
    margin: 12px 0;
    padding: 12px;
    background: #e7f5ec;
    border-left: 3px solid #00a32a;
    border-radius: 4px;
}

.blog-meta {
    margin: 10px 0 0;
    padding-top: 10px;
    border-top: 1px solid #f0f0f0;
    font-size: 13px;
    color: #666;
}
</style>
