<?php
/**
 * Local Keyword Hunter Class
 * Discovers high-intent local keywords
 */

if (!defined('ABSPATH')) {
    exit;
}

class LSA_Keyword_Hunter {
    
    private $api_handler;
    
    public function __construct() {
        $this->api_handler = new LSA_API_Handler();
    }
    
    /**
     * Generate local keywords
     * 
     * @param array $params Keyword generation parameters
     * @return array Generated keywords
     */
    public function generate_keywords($params) {
        $service = $params['service'] ?? '';
        $city = $params['city'] ?? get_option('lsa_business_city', '');
        $state = $params['state'] ?? get_option('lsa_business_state', '');
        $num_keywords = $params['num_keywords'] ?? 20;
        $intent_level = $params['intent_level'] ?? 'high'; // high, medium, all
        $include_questions = $params['include_questions'] ?? true;
        
        if (empty($service) || empty($city)) {
            return array(
                'success' => false,
                'error' => 'Service and city are required'
            );
        }
        
        // Generate keywords using Claude
        $keywords = $this->generate_high_intent_keywords(
            $service,
            $city,
            $state,
            $num_keywords,
            $intent_level,
            $include_questions
        );
        
        return array(
            'success' => true,
            'keywords' => $keywords,
            'total' => count($keywords),
            'service' => $service,
            'city' => $city,
            'timestamp' => current_time('mysql')
        );
    }
    
    /**
     * Generate high-intent local keywords
     */
    private function generate_high_intent_keywords($service, $city, $state, $num, $intent_level, $include_questions) {
        $intent_description = '';
        switch ($intent_level) {
            case 'high':
                $intent_description = "HIGH-INTENT keywords that indicate the customer is ready to buy NOW (e.g., 'emergency', 'same day', 'near me', 'open now', 'cheap', 'best', 'hire')";
                break;
            case 'medium':
                $intent_description = "MEDIUM-INTENT keywords for customers researching options (e.g., 'how much', 'reviews', 'vs', 'comparison', 'guide')";
                break;
            case 'all':
                $intent_description = "Mix of HIGH, MEDIUM, and informational keywords";
                break;
        }
        
        $question_text = $include_questions ? "\n- Include 5 question-based keywords (who, what, where, when, why, how)" : "";
        
        $prompt = "Generate $num local SEO keywords for a $service business in $city, $state.

Focus on $intent_description.

Requirements:
- Include city name variations ($city, $city $state, near $city)
- Include neighborhood/area modifiers when relevant
- Include service variations and related terms
- Include commercial intent modifiers
- Include mobile-search patterns
$question_text

For EACH keyword, provide:
1. The keyword phrase
2. Intent level (High/Medium/Low)
3. Expected search volume (High/Medium/Low)
4. Competition (High/Medium/Low)
5. Why this keyword converts

Format as JSON array:
[
  {
    \"keyword\": \"emergency $service in $city\",
    \"intent\": \"High\",
    \"volume\": \"Medium\",
    \"competition\": \"Medium\",
    \"conversion_reason\": \"Indicates immediate need with urgency\"
  }
]

Be specific and realistic. Only suggest keywords that local businesses can actually rank for.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 2500);
            
            // Parse JSON
            $keywords = json_decode($response, true);
            
            if ($keywords === null) {
                // Try to extract from markdown
                if (preg_match('/```json\s*(.*?)\s*```/s', $response, $matches)) {
                    $keywords = json_decode($matches[1], true);
                }
            }
            
            if ($keywords === null || !is_array($keywords)) {
                // Fallback: simple text parsing
                $keywords = $this->parse_keywords_from_text($response, $service, $city);
            }
            
            // Add additional metadata
            foreach ($keywords as &$kw) {
                $kw['character_count'] = strlen($kw['keyword']);
                $kw['word_count'] = str_word_count($kw['keyword']);
                $kw['has_location'] = (stripos($kw['keyword'], $city) !== false);
            }
            
            return $keywords;
            
        } catch (Exception $e) {
            return array(array(
                'keyword' => "Error: " . $e->getMessage(),
                'intent' => 'N/A',
                'volume' => 'N/A',
                'competition' => 'N/A',
                'conversion_reason' => 'Analysis failed'
            ));
        }
    }
    
    /**
     * Parse keywords from text response (fallback)
     */
    private function parse_keywords_from_text($text, $service, $city) {
        $keywords = array();
        $lines = explode("\n", $text);
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            // Look for lines that seem like keywords
            if (preg_match('/^[\d\-\.\)]*\s*["\'"]?([^"\'"\n]+)["\'"]?/i', $line, $match)) {
                $keyword = trim($match[1]);
                
                // Skip if too short or too long
                if (strlen($keyword) < 10 || strlen($keyword) > 100) {
                    continue;
                }
                
                // Skip if it's just the service or city alone
                if ($keyword === $service || $keyword === $city) {
                    continue;
                }
                
                $keywords[] = array(
                    'keyword' => $keyword,
                    'intent' => 'Unknown',
                    'volume' => 'Unknown',
                    'competition' => 'Unknown',
                    'conversion_reason' => 'Parsed from text'
                );
                
                if (count($keywords) >= 20) break;
            }
        }
        
        return $keywords;
    }
    
    /**
     * Analyze keyword difficulty
     */
    public function analyze_keyword_difficulty($keyword, $city) {
        $prompt = "Analyze the SEO difficulty for this local keyword: \"$keyword\" in $city.

Consider:
1. Competition level (how many businesses rank for it)
2. Search intent (what does the searcher want)
3. Content required to rank (what type of page)
4. Estimated time to rank (for a local business)
5. Recommended content strategy

Provide a realistic assessment for a small local business.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 800);
            return $response;
        } catch (Exception $e) {
            return "Unable to analyze: " . $e->getMessage();
        }
    }
    
    /**
     * Generate long-tail variations
     */
    public function generate_long_tail_variations($base_keyword, $num_variations = 10) {
        $prompt = "Generate $num_variations long-tail keyword variations of: \"$base_keyword\"

Make them:
- More specific than the base keyword
- Include natural modifiers
- Have clear search intent
- Be phrases real people would search

Format as a simple numbered list.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 600);
            return $response;
        } catch (Exception $e) {
            return "Unable to generate variations: " . $e->getMessage();
        }
    }
    
    /**
     * Get seasonal keyword ideas
     */
    public function get_seasonal_keywords($service, $city, $month = null) {
        if (!$month) {
            $month = date('F'); // Current month
        }
        
        $prompt = "Generate 10 seasonal local keywords for a $service business in $city for the month of $month.

Consider:
- Seasonal needs and events
- Weather-related searches
- Holiday tie-ins
- Month-specific trends

Format as a numbered list with brief explanation of why it's relevant.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 800);
            return $response;
        } catch (Exception $e) {
            return "Unable to generate seasonal keywords: " . $e->getMessage();
        }
    }
    
    /**
     * Generate question keywords
     */
    public function generate_question_keywords($service, $city, $num = 15) {
        $prompt = "Generate $num question-based keywords for a $service business in $city.

Use question words: who, what, where, when, why, how, can, should, will, do, does

Make them:
- Specific to the service
- Locally relevant when appropriate
- Commonly asked by potential customers
- Rankable for local businesses

Format as a numbered list.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 1000);
            return $response;
        } catch (Exception $e) {
            return "Unable to generate questions: " . $e->getMessage();
        }
    }
    
    /**
     * Export keywords to CSV
     */
    public function export_to_csv($keywords, $filename = null) {
        if (empty($keywords)) {
            return false;
        }
        
        if (!$filename) {
            $filename = 'keywords-' . date('Y-m-d') . '.csv';
        }
        
        $filepath = LSA_PLUGIN_DIR . 'exports/' . $filename;
        
        // Create exports directory if needed
        if (!file_exists(LSA_PLUGIN_DIR . 'exports/')) {
            mkdir(LSA_PLUGIN_DIR . 'exports/', 0755, true);
        }
        
        $fp = fopen($filepath, 'w');
        
        // Add headers
        fputcsv($fp, array('Keyword', 'Intent', 'Volume', 'Competition', 'Conversion Reason', 'Has Location'));
        
        // Add keywords
        foreach ($keywords as $kw) {
            fputcsv($fp, array(
                $kw['keyword'],
                $kw['intent'] ?? 'Unknown',
                $kw['volume'] ?? 'Unknown',
                $kw['competition'] ?? 'Unknown',
                $kw['conversion_reason'] ?? '',
                $kw['has_location'] ?? false ? 'Yes' : 'No'
            ));
        }
        
        fclose($fp);
        
        return $filepath;
    }
}
