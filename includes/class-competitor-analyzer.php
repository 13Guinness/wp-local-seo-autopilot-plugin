<?php
/**
 * Competitor Analyzer Class
 * Analyzes competitor websites and generates comparison reports
 */

if (!defined('ABSPATH')) {
    exit;
}

class LSA_Competitor_Analyzer {
    
    private $api_handler;
    
    public function __construct() {
        $this->api_handler = new LSA_API_Handler();
    }
    
    /**
     * Analyze your site vs competitors
     * 
     * @param string $your_url Your website URL
     * @param array $competitor_urls Array of competitor URLs
     * @return array Analysis results
     */
    public function analyze($your_url, $competitor_urls) {
        // Analyze your site
        $your_data = $this->analyze_single_site($your_url, 'Your Business');
        
        // Analyze competitors
        $competitor_data = array();
        foreach ($competitor_urls as $index => $url) {
            $competitor_data[] = $this->analyze_single_site($url, 'Competitor ' . ($index + 1));
        }
        
        // Generate comparison using Claude AI
        $comparison = $this->generate_comparison($your_data, $competitor_data);
        
        return array(
            'your_site' => $your_data,
            'competitors' => $competitor_data,
            'comparison' => $comparison,
            'timestamp' => current_time('mysql')
        );
    }
    
    /**
     * Analyze a single website
     */
    private function analyze_single_site($url, $label) {
        try {
            $html = $this->api_handler->fetch_website($url);
            $text = $this->api_handler->extract_text_from_html($html);
            
            // Limit text to avoid token limits
            $text = substr($text, 0, 5000);
            
            // Extract basic info using Claude
            $prompt = "Analyze this website content and extract key business information in JSON format:

URL: $url

Content: $text

Extract and return ONLY a JSON object (no other text) with these fields:
{
  \"business_name\": \"name\",
  \"services\": [\"service1\", \"service2\"],
  \"locations\": [\"city1\", \"city2\"],
  \"unique_selling_points\": [\"point1\", \"point2\"],
  \"contact_phone\": \"phone or null\",
  \"has_pricing\": true/false,
  \"has_booking\": true/false,
  \"has_reviews\": true/false
}";
            
            $response = $this->api_handler->call_claude($prompt, 1500);
            
            // Try to parse JSON from response
            $data = json_decode($response, true);
            
            if ($data === null) {
                // Try to extract JSON from markdown code block
                if (preg_match('/```json\s*(.*?)\s*```/s', $response, $matches)) {
                    $data = json_decode($matches[1], true);
                }
            }
            
            if ($data === null) {
                throw new Exception('Failed to parse AI response');
            }
            
            $data['url'] = $url;
            $data['label'] = $label;
            
            return $data;
            
        } catch (Exception $e) {
            return array(
                'url' => $url,
                'label' => $label,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Generate comparison report using Claude
     */
    private function generate_comparison($your_data, $competitor_data) {
        $prompt = "Compare this local business against its competitors and provide a strategic analysis.

YOUR BUSINESS:
" . json_encode($your_data, JSON_PRETTY_PRINT) . "

COMPETITORS:
" . json_encode($competitor_data, JSON_PRETTY_PRINT) . "

Provide a concise competitive analysis covering:
1. Your key advantages (what you do better)
2. Your gaps (what competitors have that you don't)
3. Top 3 immediate action items to improve competitive position

Format as markdown. Be specific and actionable.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 2000);
            return $response;
        } catch (Exception $e) {
            return "Unable to generate comparison: " . $e->getMessage();
        }
    }
    
    /**
     * Get comparison matrix
     */
    public function get_comparison_matrix($your_data, $competitor_data) {
        $matrix = array();
        
        $features = array(
            'services' => 'Number of Services',
            'locations' => 'Service Areas',
            'has_pricing' => 'Pricing Transparency',
            'has_booking' => 'Online Booking',
            'has_reviews' => 'Customer Reviews',
            'contact_phone' => 'Phone Number'
        );
        
        foreach ($features as $key => $label) {
            $row = array(
                'feature' => $label,
                'your_business' => $this->format_value($your_data[$key] ?? null),
                'competitors' => array()
            );
            
            foreach ($competitor_data as $comp) {
                $row['competitors'][] = $this->format_value($comp[$key] ?? null);
            }
            
            $matrix[] = $row;
        }
        
        return $matrix;
    }
    
    /**
     * Format value for display
     */
    private function format_value($value) {
        if (is_array($value)) {
            return count($value) . ' items';
        } elseif (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        } elseif ($value === null) {
            return 'Not found';
        }
        return $value;
    }
}
