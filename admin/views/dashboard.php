<?php
/**
 * Dashboard View
 */

if (!defined('ABSPATH')) exit;

$api_key = get_option('lsa_api_key', '');
$has_api_key = !empty($api_key);
?>

<div class="wrap lsa-dashboard">
    <h1>Local SEO Autopilot</h1>
    <p class="description">AI-powered local SEO automation for your WordPress site</p>
    
    <?php if (!$has_api_key): ?>
    <div class="notice notice-warning">
        <p><strong>⚠️ API Key Required:</strong> Please add your <a href="?page=local-seo-autopilot-settings">Anthropic Claude API key</a> to get started.</p>
    </div>
    <?php endif; ?>
    
    <div class="lsa-cards">
        <!-- SEO Score Card -->
        <div class="lsa-card">
            <div class="lsa-card-header">
                <h2>Your SEO Score</h2>
            </div>
            <div class="lsa-card-body">
                <div class="lsa-score-circle">
                    <span class="lsa-score" id="seo-score">--</span>
                    <span class="lsa-score-label">/10</span>
                </div>
                <p class="lsa-score-description" id="score-description">Run audits to calculate your score</p>
            </div>
        </div>
        
        <!-- Quick Actions Card -->
        <div class="lsa-card">
            <div class="lsa-card-header">
                <h2>Quick Actions</h2>
            </div>
            <div class="lsa-card-body">
                <ul class="lsa-action-list">
                    <li>
                        <a href="?page=local-seo-autopilot-schema" class="button button-primary">
                            🔍 Run Schema Audit
                        </a>
                    </li>
                    <li>
                        <a href="?page=local-seo-autopilot-competitors" class="button button-primary">
                            📊 Analyze Competitors
                        </a>
                    </li>
                    <li>
                        <a href="?page=local-seo-autopilot-settings" class="button">
                            ⚙️ Configure Settings
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Recent Activity Card -->
        <div class="lsa-card lsa-card-wide">
            <div class="lsa-card-header">
                <h2>Recent Analyses</h2>
            </div>
            <div class="lsa-card-body">
                <?php
                global $wpdb;
                $table = $wpdb->prefix . 'lsa_analyses';
                $recent = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC LIMIT 5");
                
                if (!empty($recent)):
                ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $analysis): ?>
                        <tr>
                            <td><strong><?php echo esc_html(ucwords($analysis->analysis_type)); ?></strong></td>
                            <td><?php echo esc_html(date('M j, Y g:i a', strtotime($analysis->created_at))); ?></td>
                            <td>
                                <button class="button button-small lsa-view-analysis" data-id="<?php echo esc_attr($analysis->id); ?>">
                                    View Report
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="description">No analyses yet. Run your first audit to get started!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Features Overview -->
    <div class="lsa-features">
        <h2>What Local SEO Autopilot Can Do</h2>
        <div class="lsa-features-grid">
            <div class="lsa-feature">
                <span class="dashicons dashicons-chart-bar"></span>
                <h3>Competitive Intelligence</h3>
                <p>Analyze your competitors' websites and identify opportunities to outrank them.</p>
            </div>
            <div class="lsa-feature">
                <span class="dashicons dashicons-admin-site"></span>
                <h3>Schema Optimization</h3>
                <p>Audit and optimize your structured data markup for better search visibility.</p>
            </div>
            <div class="lsa-feature">
                <span class="dashicons dashicons-editor-ol"></span>
                <h3>Content Gap Analysis</h3>
                <p>Discover what content your competitors have that you're missing.</p>
            </div>
            <div class="lsa-feature">
                <span class="dashicons dashicons-search"></span>
                <h3>Keyword Research</h3>
                <p>Find high-intent local keywords that drive actual customers to your business.</p>
            </div>
        </div>
    </div>
</div>

<style>
.lsa-dashboard {
    max-width: 1200px;
}

.lsa-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin: 30px 0;
}

.lsa-card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    box-shadow: 0 1px 1px rgba(0,0,0,0.04);
}

.lsa-card-wide {
    grid-column: 1 / -1;
}

.lsa-card-header {
    padding: 15px 20px;
    border-bottom: 1px solid #ccd0d4;
}

.lsa-card-header h2 {
    margin: 0;
    font-size: 16px;
}

.lsa-card-body {
    padding: 20px;
}

.lsa-score-circle {
    text-align: center;
    padding: 30px;
}

.lsa-score {
    font-size: 48px;
    font-weight: bold;
    color: #2271b1;
}

.lsa-score-label {
    font-size: 24px;
    color: #646970;
}

.lsa-score-description {
    text-align: center;
    color: #646970;
    margin-top: 15px;
}

.lsa-action-list {
    list-style: none;
    margin: 0;
    padding: 0;
}

.lsa-action-list li {
    margin-bottom: 15px;
}

.lsa-action-list .button {
    width: 100%;
}

.lsa-features {
    margin-top: 40px;
}

.lsa-features h2 {
    margin-bottom: 20px;
}

.lsa-features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.lsa-feature {
    background: #fff;
    padding: 30px;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    text-align: center;
}

.lsa-feature .dashicons {
    font-size: 48px;
    width: 48px;
    height: 48px;
    color: #2271b1;
}

.lsa-feature h3 {
    margin: 15px 0 10px;
}

.lsa-feature p {
    color: #646970;
    margin: 0;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Load SEO score from localStorage
    var score = localStorage.getItem('lsa_seo_score');
    var scoreTimestamp = localStorage.getItem('lsa_score_timestamp');
    
    if (score && scoreTimestamp) {
        var age = Math.floor((Date.now() - parseInt(scoreTimestamp)) / 1000 / 60);
        var timeAgo = age < 60 ? age + ' min ago' : Math.floor(age / 60) + ' hr ago';
        
        $('#seo-score').text(parseFloat(score).toFixed(1));
        
        var grade = score >= 9 ? 'A+' : score >= 8 ? 'A' : score >= 7 ? 'B+' : score >= 6 ? 'B' : score >= 5 ? 'C' : 'D';
        var color = score >= 8 ? '#00a32a' : score >= 6 ? '#dba617' : '#d63638';
        
        $('#seo-score').css('color', color);
        $('#score-description').html('Grade: <strong>' + grade + '</strong> <span style="color: #666;">(updated ' + timeAgo + ')</span>');
    } else {
        $('#seo-score').text('--');
        $('#score-description').text('Run a schema audit to calculate your score');
    }
});
</script>
