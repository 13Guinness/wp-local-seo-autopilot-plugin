<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap">
    <h1>🔍 Local Keyword Hunter</h1>
    <p class="description">Discover high-intent local keywords for your business</p>
    
    <div class="lsa-analysis-form">
        <table class="form-table">
            <tr><th>Service</th><td><input type="text" id="service" class="regular-text" placeholder="e.g., Mobile Notary" required /></td></tr>
            <tr><th>City</th><td><input type="text" id="city" class="regular-text" value="<?php echo esc_attr(get_option('lsa_business_city')); ?>" required /></td></tr>
            <tr><th>State</th><td><input type="text" id="state" class="regular-text" value="<?php echo esc_attr(get_option('lsa_business_state')); ?>" /></td></tr>
            <tr><th>Number of Keywords</th><td><input type="number" id="num-keywords" value="20" min="5" max="50" /></td></tr>
            <tr><th>Intent Level</th><td><select id="intent"><option value="high">High Intent Only</option><option value="medium">Medium Intent</option><option value="all">All Intents</option></select></td></tr>
        </table>
        <p class="submit">
            <button id="generate-keywords" class="button button-primary button-large">✨ Generate Keywords</button>
            <span class="spinner"></span>
        </p>
    </div>
    
    <div id="status-area" class="lsa-status-area">
        <div>⏱️ <span class="lsa-timer">0:00</span></div>
        <div id="status-message"></div>
    </div>
    
    <div id="keywords-results" style="display:none;">
        <div class="keywords-header">
            <h2>Generated Keywords (<span id="keyword-count">0</span>)</h2>
            <div class="keywords-filters">
                <label>Filter by Intent:</label>
                <select id="filter-intent">
                    <option value="all">All Intents</option>
                    <option value="High">High Only</option>
                    <option value="Medium">Medium Only</option>
                    <option value="Low">Low Only</option>
                </select>
                <button id="copy-all-keywords" class="button">📋 Copy All Keywords</button>
                <button id="export-keywords-csv" class="button">📥 Export CSV</button>
            </div>
        </div>
        <div id="keywords-content"></div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    var startTime, timerInterval;
    var allKeywords = [];
    
    // Load saved keyword results
    function loadSavedResults() {
        var savedResults = localStorage.getItem('lsa_keywords_results');
        var savedTimestamp = localStorage.getItem('lsa_keywords_timestamp');
        
        if (savedResults && savedTimestamp) {
            try {
                var data = JSON.parse(savedResults);
                var age = Math.floor((Date.now() - parseInt(savedTimestamp)) / 1000 / 60);
                
                allKeywords = data.keywords;
                $('#keywords-content').html(renderKeywordsTable(allKeywords));
                $('#keyword-count').text(allKeywords.length);
                $('#keywords-results').show();
                
                // Setup handlers
                setupKeywordHandlers();
                
                var timeAgo = age < 60 ? age + ' minutes ago' : Math.floor(age / 60) + ' hours ago';
                $('#keywords-results').prepend(
                    '<div class="notice notice-info inline" style="margin: 0 0 20px 0;"><p>' +
                    '📊 <strong>Showing saved keywords</strong> from ' + timeAgo + '. ' +
                    '<a href="#" id="clear-saved-keywords" style="text-decoration: underline;">Clear and generate new keywords</a>' +
                    '</p></div>'
                );
                
                $('#clear-saved-keywords').on('click', function(e) {
                    e.preventDefault();
                    localStorage.removeItem('lsa_keywords_results');
                    localStorage.removeItem('lsa_keywords_timestamp');
                    $('#keywords-results').hide();
                    allKeywords = [];
                });
            } catch(e) {
                console.error('Failed to load saved keywords:', e);
            }
        }
    }
    
    // Load on page load
    loadSavedResults();
    
    // Load saved form fields
    function loadSavedFormFields() {
        var savedFields = localStorage.getItem('lsa_keywords_form');
        if (savedFields) {
            try {
                var fields = JSON.parse(savedFields);
                if (fields.service) $('#service').val(fields.service);
                if (fields.city) $('#city').val(fields.city);
                if (fields.state) $('#state').val(fields.state);
                if (fields.num_keywords) $('#num-keywords').val(fields.num_keywords);
                if (fields.intent) $('#intent').val(fields.intent);
            } catch(e) {
                console.error('Failed to load saved form fields:', e);
            }
        }
    }
    
    // Save form fields on change
    function saveFormFields() {
        var fields = {
            service: $('#service').val(),
            city: $('#city').val(),
            state: $('#state').val(),
            num_keywords: $('#num-keywords').val(),
            intent: $('#intent').val()
        };
        localStorage.setItem('lsa_keywords_form', JSON.stringify(fields));
    }
    
    loadSavedFormFields();
    $('#service, #city, #state, #num-keywords, #intent').on('change blur', saveFormFields);
    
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
    
    function getIntentColor(intent) {
        return intent === 'High' ? '#00a32a' : intent === 'Medium' ? '#dba617' : '#72aee6';
    }
    
    function getVolumeIcon(volume) {
        return volume === 'High' ? '📈' : volume === 'Medium' ? '📊' : '📉';
    }
    
    function getCompetitionIcon(competition) {
        return competition === 'High' ? '🔴' : competition === 'Medium' ? '🟡' : '🟢';
    }
    
    function renderKeywordsTable(keywords) {
        if (!keywords || keywords.length === 0) {
            return '<p>No keywords found.</p>';
        }
        
        var html = '<table class="lsa-keywords-table">';
        html += '<thead><tr>';
        html += '<th class="sortable" data-sort="keyword">Keyword <span class="sort-arrow">↕</span></th>';
        html += '<th class="sortable" data-sort="intent">Intent <span class="sort-arrow">↕</span></th>';
        html += '<th class="sortable" data-sort="volume">Volume <span class="sort-arrow">↕</span></th>';
        html += '<th class="sortable" data-sort="competition">Competition <span class="sort-arrow">↕</span></th>';
        html += '<th>Why It Converts</th>';
        html += '<th>Actions</th>';
        html += '</tr></thead><tbody>';
        
        keywords.forEach(function(kw, index) {
            var intentColor = getIntentColor(kw.intent);
            var volumeIcon = getVolumeIcon(kw.volume);
            var compIcon = getCompetitionIcon(kw.competition);
            
            html += '<tr data-intent="' + kw.intent + '">';
            html += '<td><strong>' + kw.keyword + '</strong>' + (kw.has_location ? ' 📍' : '') + '</td>';
            html += '<td><span class="intent-badge" style="background: ' + intentColor + ';">' + kw.intent + '</span></td>';
            html += '<td>' + volumeIcon + ' ' + kw.volume + '</td>';
            html += '<td>' + compIcon + ' ' + kw.competition + '</td>';
            html += '<td class="conversion-reason">' + kw.conversion_reason + '</td>';
            html += '<td><button class="button button-small copy-keyword" data-keyword="' + kw.keyword + '">📋</button></td>';
            html += '</tr>';
        });
        
        html += '</tbody></table>';
        return html;
    }
    
    function filterKeywords() {
        var intentFilter = $('#filter-intent').val();
        var visibleCount = 0;
        
        $('.lsa-keywords-table tbody tr').each(function() {
            var intent = $(this).data('intent');
            if (intentFilter === 'all' || intent === intentFilter) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });
        
        $('#keyword-count').text(visibleCount);
    }
    
    function sortTable(column, direction) {
        var rows = $('.lsa-keywords-table tbody tr').get();
        
        rows.sort(function(a, b) {
            var aVal = $(a).find('td').eq(getColumnIndex(column)).text();
            var bVal = $(b).find('td').eq(getColumnIndex(column)).text();
            
            if (column === 'keyword') {
                return direction === 'asc' ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
            }
            
            // For intent, volume, competition - use predefined order
            var order = {
                'High': 3, 'Medium': 2, 'Low': 1,
                '📈 High': 3, '📊 Medium': 2, '📉 Low': 1,
                '🔴 High': 3, '🟡 Medium': 2, '🟢 Low': 1
            };
            
            var aScore = order[aVal] || 0;
            var bScore = order[bVal] || 0;
            
            return direction === 'asc' ? aScore - bScore : bScore - aScore;
        });
        
        $.each(rows, function(index, row) {
            $('.lsa-keywords-table tbody').append(row);
        });
    }
    
    function getColumnIndex(column) {
        var map = {'keyword': 0, 'intent': 1, 'volume': 2, 'competition': 3};
        return map[column] || 0;
    }
    
    function setupKeywordHandlers() {
        // Add event handlers for keywords
        $('.copy-keyword').on('click', function() {
            var keyword = $(this).data('keyword');
            navigator.clipboard.writeText(keyword);
            $(this).text('✓');
            setTimeout(function() { $('.copy-keyword').text('📋'); }, 2000);
        });
        
        $('.sortable').on('click', function() {
            var column = $(this).data('sort');
            var currentDir = $(this).data('direction') || 'asc';
            var newDir = currentDir === 'asc' ? 'desc' : 'asc';
            
            $('.sortable').data('direction', 'asc').find('.sort-arrow').text('↕');
            $(this).data('direction', newDir);
            $(this).find('.sort-arrow').text(newDir === 'asc' ? '↑' : '↓');
            
            sortTable(column, newDir);
        });
    }
    
    $('#generate-keywords').on('click', function() {
        var btn = $(this), spin = btn.next();
        btn.prop('disabled', true);
        spin.addClass('is-active');
        $('#keywords-results').hide();
        
        $('#status-area').show();
        updateStatus('Analyzing your business...');
        startTimer();
        
        setTimeout(function() { updateStatus('Researching local keywords...'); }, 2000);
        setTimeout(function() { updateStatus('Analyzing search intent...'); }, 5000);
        setTimeout(function() { updateStatus('Evaluating conversion potential...'); }, 8000);
        
        $.post(lsaData.ajaxurl, {
            action: 'lsa_generate_keywords',
            nonce: lsaData.nonce,
            service: $('#service').val(),
            city: $('#city').val(),
            state: $('#state').val(),
            num_keywords: $('#num-keywords').val(),
            intent_level: $('#intent').val(),
            include_questions: true
        }, function(r) {
            stopTimer();
            
            if (r.success) {
                updateStatus('Keywords generated! ✓');
                
                // Save results for persistence
                localStorage.setItem('lsa_keywords_results', JSON.stringify(r.data));
                localStorage.setItem('lsa_keywords_timestamp', Date.now());
                
                allKeywords = r.data.keywords;
                $('#keywords-content').html(renderKeywordsTable(allKeywords));
                $('#keyword-count').text(allKeywords.length);
                $('#keywords-results').show();
                
                // Setup event handlers
                setupKeywordHandlers();
            } else {
                updateStatus('Error occurred');
                alert('Error: ' + r.data);
            }
        }).fail(function() {
            stopTimer();
            updateStatus('Connection error');
        }).always(function() {
            btn.prop('disabled', false);
            spin.removeClass('is-active');
        });
    });
    
    $('#filter-intent').on('change', filterKeywords);
    
    $('#copy-all-keywords').on('click', function() {
        var keywords = allKeywords.map(function(kw) { return kw.keyword; }).join('\n');
        navigator.clipboard.writeText(keywords);
        var btn = $(this);
        btn.text('✓ Copied!');
        setTimeout(function() { btn.text('📋 Copy All Keywords'); }, 2000);
    });
    
    $('#export-keywords-csv').on('click', function() {
        var csv = 'Keyword,Intent,Volume,Competition,Conversion Reason\n';
        allKeywords.forEach(function(kw) {
            csv += '"' + kw.keyword + '","' + kw.intent + '","' + kw.volume + '","' + kw.competition + '","' + kw.conversion_reason + '"\n';
        });
        
        var blob = new Blob([csv], {type: 'text/csv'});
        var url = window.URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'keywords-' + Date.now() + '.csv';
        a.click();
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

.keywords-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 20px 0;
    padding: 15px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.keywords-filters {
    display: flex;
    align-items: center;
    gap: 10px;
}

.keywords-filters label {
    font-weight: 600;
}

.lsa-keywords-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.lsa-keywords-table thead {
    background: #f9f9f9;
}

.lsa-keywords-table th {
    padding: 15px 12px;
    text-align: left;
    font-weight: 600;
    color: #1d2327;
    border-bottom: 2px solid #ddd;
}

.lsa-keywords-table th.sortable {
    cursor: pointer;
    user-select: none;
}

.lsa-keywords-table th.sortable:hover {
    background: #f0f0f0;
}

.sort-arrow {
    margin-left: 5px;
    color: #999;
    font-size: 12px;
}

.lsa-keywords-table td {
    padding: 12px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: top;
}

.lsa-keywords-table tr:hover {
    background: #f9f9f9;
}

.intent-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    color: white;
}

.conversion-reason {
    max-width: 300px;
    font-size: 13px;
    line-height: 1.5;
    color: #555;
}

#keyword-count {
    color: #0073aa;
    font-weight: bold;
}
</style>
