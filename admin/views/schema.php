<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap">
    <h1>Schema Audit</h1>
    <p class="description">Analyze your website's structured data markup</p>
    
    <p class="submit">
        <button type="button" id="run-schema-audit" class="button button-primary button-large">
            🔍 Run Schema Audit
        </button>
        <span class="spinner"></span>
    </p>
    
    <div id="status-area" class="lsa-status-area">
        <div>⏱️ <span class="lsa-timer">0:00</span></div>
        <div id="status-message"></div>
    </div>
    
    <div id="schema-results" class="lsa-results" style="display:none;">
        <div id="schema-details"></div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    var startTime;
    var timerInterval;
    
    // Load saved schema results
    function loadSavedResults() {
        var savedResults = localStorage.getItem('lsa_schema_results');
        var savedTimestamp = localStorage.getItem('lsa_schema_timestamp');
        
        if (savedResults && savedTimestamp) {
            try {
                var data = JSON.parse(savedResults);
                var age = Math.floor((Date.now() - parseInt(savedTimestamp)) / 1000 / 60);
                
                $('#schema-details').html(formatSchemaResults(data));
                $('#schema-results').show();
                
                // Update dashboard score
                updateDashboardScore(data.score);
                
                var timeAgo = age < 60 ? age + ' minutes ago' : Math.floor(age / 60) + ' hours ago';
                $('#schema-results').prepend(
                    '<div class="notice notice-info inline" style="margin: 0 0 20px 0;"><p>' +
                    '📊 <strong>Showing saved results</strong> from ' + timeAgo + '. ' +
                    '<a href="#" id="clear-saved-schema" style="text-decoration: underline;">Clear and run new audit</a>' +
                    '</p></div>'
                );
                
                $('#clear-saved-schema').on('click', function(e) {
                    e.preventDefault();
                    localStorage.removeItem('lsa_schema_results');
                    localStorage.removeItem('lsa_schema_timestamp');
                    $('#schema-results').hide();
                });
            } catch(e) {
                console.error('Failed to load saved schema results:', e);
            }
        }
    }
    
    function updateDashboardScore(score) {
        // Save score to localStorage for dashboard
        localStorage.setItem('lsa_seo_score', score);
        localStorage.setItem('lsa_score_timestamp', Date.now());
    }
    
    // Load on page load
    loadSavedResults();
    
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
    
    function getScoreColor(score) {
        if (score >= 8) return '#00a32a';
        if (score >= 6) return '#dba617';
        return '#d63638';
    }
    
    function getScoreGrade(score) {
        if (score >= 9) return 'A+';
        if (score >= 8) return 'A';
        if (score >= 7) return 'B+';
        if (score >= 6) return 'B';
        if (score >= 5) return 'C';
        return 'D';
    }
    
    function formatSchemaResults(data) {
        var html = '<div class="lsa-schema-results">';
        
        // Score Card
        var scoreColor = getScoreColor(data.score);
        var scoreGrade = getScoreGrade(data.score);
        
        html += '<div class="lsa-score-card" style="border-color: ' + scoreColor + ';">';
        html += '<div class="score-badge" style="background: ' + scoreColor + ';">';
        html += '<div class="score-number">' + data.score + '</div>';
        html += '<div class="score-max">/10</div>';
        html += '</div>';
        html += '<div class="score-info">';
        html += '<h3>Schema Score: ' + scoreGrade + '</h3>';
        html += '<p>Your website has ' + Object.keys(data.found_schemas).length + ' schema types implemented</p>';
        html += '</div>';
        html += '</div>';
        
        // Found Schemas
        html += '<div class="lsa-section">';
        html += '<h3>✅ Implemented Schemas (' + Object.keys(data.found_schemas).length + ')</h3>';
        html += '<div class="schema-badges">';
        for (var schemaType in data.found_schemas) {
            html += '<span class="schema-badge schema-found">' + schemaType + '</span>';
        }
        html += '</div>';
        html += '</div>';
        
        // Missing Schemas
        if (data.missing_schemas && data.missing_schemas.length > 0) {
            html += '<div class="lsa-section">';
            html += '<h3>⚠️ Missing Schemas</h3>';
            data.missing_schemas.forEach(function(missing) {
                var priorityClass = 'priority-' + missing.priority;
                html += '<div class="missing-schema-card ' + priorityClass + '">';
                html += '<h4>' + missing.type + ' <span class="priority-badge">' + missing.priority + '</span></h4>';
                html += '<p>' + missing.description + '</p>';
                html += '</div>';
            });
            html += '</div>';
        }
        
        // Improvements
        if (data.improvements && data.improvements.length > 0) {
            html += '<div class="lsa-section">';
            html += '<h3>💡 Suggested Improvements</h3>';
            data.improvements.forEach(function(improvement) {
                html += '<div class="improvement-card">';
                if (improvement.property) {
                    html += '<h4>Add: ' + improvement.property + '</h4>';
                } else if (improvement.schema) {
                    html += '<h4>' + improvement.schema + ': ' + improvement.issue + '</h4>';
                } else if (improvement.current) {
                    html += '<h4>Change: ' + improvement.current + ' → ' + improvement.recommended + '</h4>';
                }
                html += '<p>' + improvement.reason + '</p>';
                html += '</div>';
            });
            html += '</div>';
        }
        
        // AI Recommendations
        if (data.recommendations) {
            html += '<div class="lsa-section">';
            html += '<h3>🤖 AI Recommendations</h3>';
            html += '<div class="recommendations-text">' + markdownToHtml(data.recommendations) + '</div>';
            html += '</div>';
        }
        
        html += '</div>';
        
        return html;
    }
    
    function markdownToHtml(markdown) {
        // Convert markdown to HTML
        var html = markdown;
        
        // Headers (must be done in order from most specific to least)
        html = html.replace(/^#### (.*$)/gim, '<h5>$1</h5>');
        html = html.replace(/^### (.*$)/gim, '<h4>$1</h4>');
        html = html.replace(/^## (.*$)/gim, '<h3>$1</h3>');
        html = html.replace(/^# (.*$)/gim, '<h2>$1</h2>');
        
        // Bold
        html = html.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        
        // Inline code/backticks
        html = html.replace(/`([^`]+)`/g, '<code>$1</code>');
        
        // Lists - must handle multi-line properly
        var lines = html.split('\n');
        var inList = false;
        var result = [];
        
        for (var i = 0; i < lines.length; i++) {
            var line = lines[i];
            
            // Check if this is a list item
            if (/^[\-\*] /.test(line)) {
                if (!inList) {
                    result.push('<ul>');
                    inList = true;
                }
                result.push('<li>' + line.replace(/^[\-\*] /, '') + '</li>');
            } else if (/^\d+\. /.test(line)) {
                if (!inList) {
                    result.push('<ul>');
                    inList = true;
                }
                result.push('<li>' + line.replace(/^\d+\. /, '') + '</li>');
            } else {
                if (inList) {
                    result.push('</ul>');
                    inList = false;
                }
                result.push(line);
            }
        }
        
        if (inList) {
            result.push('</ul>');
        }
        
        html = result.join('\n');
        
        // Paragraphs (double line breaks)
        html = html.replace(/\n\n/g, '</p><p>');
        
        // Wrap in paragraph if not already wrapped
        if (html.indexOf('<p>') === -1 && html.indexOf('<h') === -1 && html.indexOf('<ul>') === -1) {
            html = '<p>' + html + '</p>';
        }
        
        // Single line breaks within paragraphs
        html = html.replace(/\n/g, '<br>');
        
        // Clean up
        html = html.replace(/<p><\/p>/g, '');
        html = html.replace(/<p>\s*<\/p>/g, '');
        html = html.replace(/<p>(<h[2-5]>)/g, '$1');
        html = html.replace(/(<\/h[2-5]>)<\/p>/g, '$1');
        html = html.replace(/<p>(<ul>)/g, '$1');
        html = html.replace(/(<\/ul>)<\/p>/g, '$1');
        
        return html;
    }
    
    $('#run-schema-audit').on('click', function() {
        var button = $(this);
        var spinner = button.next('.spinner');
        
        console.log('[LSA Debug] Starting schema audit');
        
        button.prop('disabled', true);
        spinner.addClass('is-active');
        $('#schema-results').hide();
        
        // Show status
        $('#status-area').show();
        updateStatus('Fetching website content...');
        startTimer();
        
        setTimeout(function() { updateStatus('Extracting schema markup...'); }, 1000);
        setTimeout(function() { updateStatus('Analyzing schemas...'); }, 3000);
        setTimeout(function() { updateStatus('Generating recommendations...'); }, 5000);
        
        $.ajax({
            url: lsaData.ajaxurl,
            type: 'POST',
            data: {
                action: 'lsa_run_schema_audit',
                nonce: lsaData.nonce,
                url: lsaData.siteUrl || ''
            },
            success: function(response) {
                console.log('[LSA Debug] Schema audit response:', response);
                stopTimer();
                
                if (response.success) {
                    updateStatus('Analysis complete! ✓');
                    var data = response.data;
                    
                    // Save results for persistence
                    localStorage.setItem('lsa_schema_results', JSON.stringify(data));
                    localStorage.setItem('lsa_schema_timestamp', Date.now());
                    updateDashboardScore(data.score);
                    
                    $('#schema-details').html(formatSchemaResults(data));
                    $('#schema-results').show();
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
                    console.error('[LSA Debug] Schema audit error:', response);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('[LSA Debug] AJAX Error:', textStatus, errorThrown);
                stopTimer();
                updateStatus('Connection error');
                
                var errorMsg = 'AJAX Error: ' + textStatus;
                if (jqXHR.responseText) {
                    errorMsg += '\n\nServer Response:\n' + jqXHR.responseText.substring(0, 500);
                }
                alert(errorMsg);
            },
            complete: function() {
                console.log('[LSA Debug] Schema audit complete');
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

.lsa-schema-results {
    margin-top: 20px;
}

.lsa-score-card {
    display: flex;
    align-items: center;
    background: white;
    border: 3px solid;
    border-radius: 12px;
    padding: 30px;
    margin: 20px 0;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.score-badge {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: white;
    margin-right: 30px;
    flex-shrink: 0;
}

.score-number {
    font-size: 48px;
    font-weight: bold;
    line-height: 1;
}

.score-max {
    font-size: 18px;
    opacity: 0.9;
}

.score-info h3 {
    margin: 0 0 10px 0;
    font-size: 24px;
}

.score-info p {
    margin: 0;
    color: #666;
    font-size: 16px;
}

.lsa-section {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 25px;
    margin: 20px 0;
}

.lsa-section h3 {
    margin-top: 0;
    color: #1d2327;
    border-bottom: 2px solid #f0f0f0;
    padding-bottom: 10px;
}

.schema-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 15px;
}

.schema-badge {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
}

.schema-found {
    background: #e7f5ec;
    color: #00a32a;
    border: 1px solid #00a32a;
}

.missing-schema-card, .improvement-card {
    background: #f9f9f9;
    border-left: 4px solid #dba617;
    padding: 15px;
    margin: 15px 0;
    border-radius: 4px;
}

.priority-critical {
    border-left-color: #d63638;
}

.priority-high {
    border-left-color: #d63638;
}

.priority-medium {
    border-left-color: #dba617;
}

.priority-low {
    border-left-color: #72aee6;
}

.priority-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    background: #dba617;
    color: white;
    margin-left: 10px;
}

.missing-schema-card h4, .improvement-card h4 {
    margin-top: 0;
    color: #1d2327;
}

.recommendations-text {
    line-height: 1.8;
    color: #555;
}

.recommendations-text h2 {
    color: #1d2327;
    font-size: 18px;
    margin: 20px 0 10px 0;
    padding-bottom: 8px;
    border-bottom: 2px solid #0073aa;
}

.recommendations-text h3 {
    color: #1d2327;
    font-size: 16px;
    margin: 15px 0 8px 0;
    font-weight: 600;
}

.recommendations-text h4 {
    color: #555;
    font-size: 15px;
    margin: 12px 0 6px 0;
    font-weight: 600;
}

.recommendations-text p {
    margin: 10px 0;
    line-height: 1.8;
}

.recommendations-text ul {
    margin: 10px 0;
    padding-left: 25px;
}

.recommendations-text li {
    margin: 8px 0;
    line-height: 1.6;
}

.recommendations-text strong {
    color: #1d2327;
    font-weight: 600;
}

.recommendations-text code {
    background: #f5f5f5;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: 'Courier New', monospace;
    font-size: 13px;
    color: #d63638;
}
</style>
