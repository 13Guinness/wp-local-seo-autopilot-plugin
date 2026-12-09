<?php
/**
 * Competitor Analysis View
 */

if (!defined('ABSPATH')) exit;
?>

<div class="wrap">
    <h1>Competitor Analysis</h1>
    <p class="description">Compare your website against competitors to identify opportunities</p>
    
    <div class="lsa-analysis-form">
        <table class="form-table">
            <tr>
                <th scope="row"><label>Your Website</label></th>
                <td>
                    <input type="url" id="your-url" class="regular-text" value="<?php echo esc_attr(get_site_url()); ?>" readonly />
                </td>
            </tr>
            <tr>
                <th scope="row"><label>Competitor 1</label></th>
                <td>
                    <input type="url" id="comp-url-1" class="regular-text" placeholder="https://competitor1.com" required />
                </td>
            </tr>
            <tr>
                <th scope="row"><label>Competitor 2</label></th>
                <td>
                    <input type="url" id="comp-url-2" class="regular-text" placeholder="https://competitor2.com" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label>Competitor 3</label></th>
                <td>
                    <input type="url" id="comp-url-3" class="regular-text" placeholder="https://competitor3.com" />
                </td>
            </tr>
        </table>
        
        <p class="submit">
            <button type="button" id="run-competitor-analysis" class="button button-primary button-large">
                🔍 Analyze Competitors
            </button>
            <span class="spinner"></span>
        </p>
    </div>
    
    <div id="status-area" class="lsa-status-area">
        <div>⏱️ <span class="lsa-timer">0:00</span></div>
        <div id="status-message"></div>
    </div>
    
    <div id="analysis-results" class="lsa-results" style="display:none;">
        <h2>Analysis Results</h2>
        <div id="results-content"></div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    var startTime;
    var timerInterval;
    
    // Load saved results if available
    function loadSavedResults() {
        var savedResults = localStorage.getItem('lsa_competitor_results');
        var savedTimestamp = localStorage.getItem('lsa_competitor_timestamp');
        
        if (savedResults && savedTimestamp) {
            try {
                var data = JSON.parse(savedResults);
                var timestamp = new Date(parseInt(savedTimestamp));
                var age = Math.floor((Date.now() - parseInt(savedTimestamp)) / 1000 / 60); // minutes
                
                $('#results-content').html(formatCompetitorResults(data));
                $('#analysis-results').show();
                
                // Add timestamp notice
                var timeAgo = age < 60 ? age + ' minutes ago' : Math.floor(age / 60) + ' hours ago';
                $('#analysis-results').prepend(
                    '<div class="notice notice-info" style="margin: 0 0 20px 0;"><p>' +
                    '📊 <strong>Showing saved results</strong> from ' + timeAgo + '. ' +
                    '<a href="#" id="clear-saved-results" style="text-decoration: underline;">Clear and run new analysis</a>' +
                    '</p></div>'
                );
                
                $('#clear-saved-results').on('click', function(e) {
                    e.preventDefault();
                    localStorage.removeItem('lsa_competitor_results');
                    localStorage.removeItem('lsa_competitor_timestamp');
                    $('#analysis-results').hide();
                });
            } catch(e) {
                console.error('Failed to load saved results:', e);
            }
        }
    }
    
    // Load saved form fields
    function loadSavedFormFields() {
        var savedFields = localStorage.getItem('lsa_competitor_form');
        if (savedFields) {
            try {
                var fields = JSON.parse(savedFields);
                if (fields.comp1) $('#comp-url-1').val(fields.comp1);
                if (fields.comp2) $('#comp-url-2').val(fields.comp2);
                if (fields.comp3) $('#comp-url-3').val(fields.comp3);
            } catch(e) {
                console.error('Failed to load saved form fields:', e);
            }
        }
    }
    
    // Save form fields on change
    function saveFormFields() {
        var fields = {
            comp1: $('#comp-url-1').val(),
            comp2: $('#comp-url-2').val(),
            comp3: $('#comp-url-3').val()
        };
        localStorage.setItem('lsa_competitor_form', JSON.stringify(fields));
    }
    
    // Load saved results on page load
    loadSavedResults();
    loadSavedFormFields();
    
    // Auto-save form fields on change
    $('#comp-url-1, #comp-url-2, #comp-url-3').on('change blur', saveFormFields);
    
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
    
    function formatCompetitorResults(data) {
        var html = '<div class="lsa-competitor-results">';
        
        // Header with your site
        html += '<div class="lsa-result-card lsa-your-site">';
        html += '<h3>📍 Your Website</h3>';
        html += '<p class="url"><a href="' + data.your_site.url + '" target="_blank">' + data.your_site.url + '</a></p>';
        if (data.your_site.error) {
            html += '<div class="error">' + data.your_site.error + '</div>';
        } else if (data.your_site.business_name) {
            html += '<div class="site-info">';
            html += '<p><strong>Business:</strong> ' + data.your_site.business_name + '</p>';
            if (data.your_site.services && data.your_site.services.length > 0) {
                html += '<p><strong>Services:</strong> ' + data.your_site.services.join(', ') + '</p>';
            }
            if (data.your_site.locations && data.your_site.locations.length > 0) {
                html += '<p><strong>Locations:</strong> ' + data.your_site.locations.join(', ') + '</p>';
            }
            html += '</div>';
        }
        html += '</div>';
        
        // Competitors
        html += '<h3 style="margin-top: 30px;">🔍 Competitors</h3>';
        if (data.competitors && data.competitors.length > 0) {
            data.competitors.forEach(function(comp, index) {
                html += '<div class="lsa-result-card lsa-competitor">';
                html += '<h4>Competitor ' + (index + 1) + '</h4>';
                html += '<p class="url"><a href="' + comp.url + '" target="_blank">' + comp.url + '</a></p>';
                if (comp.error) {
                    html += '<div class="error">' + comp.error + '</div>';
                } else if (comp.business_name) {
                    html += '<div class="site-info">';
                    html += '<p><strong>Business:</strong> ' + comp.business_name + '</p>';
                    if (comp.services && comp.services.length > 0) {
                        html += '<p><strong>Services:</strong> ' + comp.services.join(', ') + '</p>';
                    }
                    if (comp.locations && comp.locations.length > 0) {
                        html += '<p><strong>Locations:</strong> ' + comp.locations.join(', ') + '</p>';
                    }
                    html += '</div>';
                }
                html += '</div>';
            });
        }
        
        // AI Comparison - Convert markdown to HTML
        if (data.comparison) {
            html += '<div class="lsa-result-card lsa-comparison">';
            html += '<h3>🎯 Competitive Analysis</h3>';
            html += '<div class="comparison-text">' + markdownToHtml(data.comparison) + '</div>';
            html += '</div>';
        }
        
        html += '</div>';
        
        return html;
    }
    
    function markdownToHtml(markdown) {
        // Convert markdown to HTML
        var html = markdown;
        
        // Headers
        html = html.replace(/^### (.*$)/gim, '<h4>$1</h4>');
        html = html.replace(/^## (.*$)/gim, '<h3>$1</h3>');
        html = html.replace(/^# (.*$)/gim, '<h2>$1</h2>');
        
        // Bold
        html = html.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        
        // Lists
        html = html.replace(/^\- (.*$)/gim, '<li>$1</li>');
        html = html.replace(/^\d+\. (.*$)/gim, '<li>$1</li>');
        
        // Wrap consecutive <li> in <ul>
        html = html.replace(/(<li>.*<\/li>)/s, function(match) {
            return '<ul>' + match + '</ul>';
        });
        
        // Paragraphs (double line breaks)
        html = html.replace(/\n\n/g, '</p><p>');
        html = '<p>' + html + '</p>';
        
        // Single line breaks
        html = html.replace(/\n/g, '<br>');
        
        // Clean up empty paragraphs
        html = html.replace(/<p><\/p>/g, '');
        html = html.replace(/<p>\s*<\/p>/g, '');
        
        return html;
    }
    
    $('#run-competitor-analysis').on('click', function() {
        var button = $(this);
        var spinner = button.next('.spinner');
        
        var competitors = [
            $('#comp-url-1').val(),
            $('#comp-url-2').val(),
            $('#comp-url-3').val()
        ].filter(function(url) { return url; });
        
        if (competitors.length === 0) {
            alert('Please enter at least one competitor URL');
            return;
        }
        
        console.log('[LSA Debug] Starting competitor analysis');
        
        button.prop('disabled', true);
        spinner.addClass('is-active');
        $('#results-content').html('');
        $('#analysis-results').hide();
        
        // Show status area
        $('#status-area').show();
        updateStatus('Initializing analysis...');
        startTimer();
        
        $.ajax({
            url: lsaData.ajaxurl,
            type: 'POST',
            timeout: 180000, // 3 minutes
            data: {
                action: 'lsa_run_competitor_analysis',
                nonce: lsaData.nonce,
                your_url: $('#your-url').val(),
                competitors: competitors
            },
            success: function(response) {
                console.log('[LSA Debug] AJAX Success:', response);
                stopTimer();
                
                if (response.success) {
                    updateStatus('Analysis complete! ✓');
                    
                    // Save results for persistence
                    localStorage.setItem('lsa_competitor_results', JSON.stringify(response.data));
                    localStorage.setItem('lsa_competitor_timestamp', Date.now());
                    
                    $('#results-content').html(formatCompetitorResults(response.data));
                    $('#analysis-results').show();
                } else {
                    var errorMsg = 'Error: ';
                    if (typeof response.data === 'string') {
                        errorMsg += response.data;
                    } else if (response.data && response.data.message) {
                        errorMsg += response.data.message;
                        if (response.data.debug) {
                            errorMsg += '\n\nDebug: ' + response.data.debug;
                        }
                    } else {
                        errorMsg += JSON.stringify(response.data);
                    }
                    updateStatus('Error occurred');
                    alert(errorMsg);
                    console.error('[LSA Debug] Error response:', response);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('[LSA Debug] AJAX Error');
                stopTimer();
                updateStatus('Connection error');
                
                var errorMsg = 'AJAX Error: ' + textStatus;
                if (errorThrown) {
                    errorMsg += '\nError: ' + errorThrown;
                }
                if (jqXHR.responseText) {
                    errorMsg += '\n\nServer Response:\n' + jqXHR.responseText.substring(0, 500);
                }
                
                alert(errorMsg);
            },
            complete: function() {
                console.log('[LSA Debug] AJAX Complete');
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

.lsa-competitor-results {
    margin-top: 20px;
}

.lsa-result-card {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    margin: 15px 0;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.lsa-your-site {
    border-left: 4px solid #00a32a;
}

.lsa-competitor {
    border-left: 4px solid #d63638;
}

.lsa-comparison {
    border-left: 4px solid #0073aa;
    background: #f0f6fc;
}

.lsa-result-card h3 {
    margin-top: 0;
    color: #1d2327;
}

.lsa-result-card h4 {
    margin-top: 0;
    color: #d63638;
}

.lsa-result-card .url {
    margin: 10px 0;
    font-size: 13px;
    color: #666;
}

.lsa-result-card .url a {
    color: #0073aa;
    text-decoration: none;
}

.lsa-result-card .url a:hover {
    text-decoration: underline;
}

.lsa-result-card .summary {
    line-height: 1.6;
    color: #555;
}

.lsa-result-card .error {
    background: #fcf0f1;
    border: 1px solid #d63638;
    color: #d63638;
    padding: 10px;
    border-radius: 4px;
}

.comparison-text {
    line-height: 1.8;
    font-size: 14px;
    color: #1d2327;
}

.comparison-text h2 {
    color: #1d2327;
    font-size: 20px;
    margin: 20px 0 10px 0;
    padding-bottom: 8px;
    border-bottom: 2px solid #0073aa;
}

.comparison-text h3 {
    color: #1d2327;
    font-size: 18px;
    margin: 18px 0 10px 0;
    font-weight: 600;
}

.comparison-text h4 {
    color: #555;
    font-size: 16px;
    margin: 15px 0 8px 0;
    font-weight: 600;
}

.comparison-text p {
    margin: 10px 0;
    line-height: 1.8;
}

.comparison-text ul {
    margin: 10px 0;
    padding-left: 25px;
}

.comparison-text li {
    margin: 8px 0;
    line-height: 1.6;
}

.comparison-text strong {
    color: #1d2327;
    font-weight: 600;
}

.site-info {
    margin-top: 15px;
}

.site-info p {
    margin: 8px 0;
    line-height: 1.6;
    color: #555;
}

.site-info strong {
    color: #1d2327;
}
</style>
