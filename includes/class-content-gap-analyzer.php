<?php
/**
 * Content Gap Analyzer Class
 * Identifies content topics competitors have that you don't
 */

if (!defined('ABSPATH')) {
    exit;
}

class LSA_Content_Gap_Analyzer {
    
    private $api_handler;
    
    public function __construct() {
        $this->api_handler = new LSA_API_Handler();
    }
    
    /**
     * Analyze content gaps
     * 
     * @param string $your_url Your website URL
     * @param array $competitor_urls Array of competitor URLs
     * @param string $focus_topic Optional topic focus
     * @return array Analysis results
     */
    public function analyze($your_url, $competitor_urls, $focus_topic = '') {
        // Analyze your content
        $your_content = $this->analyze_site_content($your_url, 'Your Site');
        
        // Analyze competitor content
        $competitor_content = array();
        foreach ($competitor_urls as $index => $url) {
            $competitor_content[] = $this->analyze_site_content($url, 'Competitor ' . ($index + 1));
        }
        
        // Identify gaps using AI
        $gaps = $this->identify_gaps($your_content, $competitor_content, $focus_topic);
        
        // Generate content recommendations
        $recommendations = $this->generate_content_recommendations($gaps, $your_url);
        
        return array(
            'your_content' => $your_content,
            'competitor_content' => $competitor_content,
            'gaps' => $gaps,
            'recommendations' => $recommendations,
            'timestamp' => current_time('mysql')
        );
    }
    
    /**
     * Analyze content from a single site
     */
    private function analyze_site_content($url, $label) {
        try {
            $html = $this->api_handler->fetch_website($url);
            $text = $this->api_handler->extract_text_from_html($html);
            
            // Limit to avoid token overload
            $text = substr($text, 0, 8000);
            
            // Extract topics using Claude
            $prompt = "Analyze this website content and extract:
1. Main topics covered (list 5-10 topics)
2. Types of content (blog, services, resources, FAQ, etc.)
3. Key services or products mentioned
4. Unique angles or approaches

Website: $url
Content: $text

Provide analysis in this JSON format:
{
  \"topics\": [\"topic1\", \"topic2\", ...],
  \"content_types\": [\"type1\", \"type2\", ...],
  \"services\": [\"service1\", \"service2\", ...],
  \"unique_angles\": [\"angle1\", \"angle2\", ...]
}";
            
            $response = $this->api_handler->call_claude($prompt, 1500);
            
            // Parse JSON response
            $data = json_decode($response, true);
            
            if ($data === null) {
                // Try to extract JSON from markdown
                if (preg_match('/```json\s*(.*?)\s*```/s', $response, $matches)) {
                    $data = json_decode($matches[1], true);
                }
            }
            
            if ($data === null) {
                throw new Exception('Failed to parse content analysis');
            }
            
            return array(
                'url' => $url,
                'label' => $label,
                'topics' => $data['topics'] ?? array(),
                'content_types' => $data['content_types'] ?? array(),
                'services' => $data['services'] ?? array(),
                'unique_angles' => $data['unique_angles'] ?? array()
            );
            
        } catch (Exception $e) {
            return array(
                'url' => $url,
                'label' => $label,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Identify content gaps
     */
    private function identify_gaps($your_content, $competitor_content, $focus_topic) {
        $prompt = "Analyze the content from this website vs. its competitors and identify content gaps.

YOUR WEBSITE:
" . json_encode($your_content, JSON_PRETTY_PRINT) . "

COMPETITORS:
" . json_encode($competitor_content, JSON_PRETTY_PRINT) . "

" . (!empty($focus_topic) ? "Focus area: $focus_topic\n\n" : "") . "

Identify:
1. Topics competitors cover that you don't
2. Content types competitors have that you're missing
3. Unique angles competitors use that you could adopt
4. Opportunities to provide MORE comprehensive content than competitors

Provide analysis as a JSON array of gap objects:
[
  {
    \"gap_type\": \"missing_topic\" or \"missing_content_type\" or \"shallow_coverage\",
    \"title\": \"Brief title of the gap\",
    \"description\": \"What's missing and why it matters\",
    \"priority\": \"high\", \"medium\", or \"low\",
    \"competitor_has_it\": \"Which competitor(s) have this\"
  }
]";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 2000);
            
            // Parse JSON
            $gaps = json_decode($response, true);
            
            if ($gaps === null) {
                // Try to extract from markdown
                if (preg_match('/```json\s*(.*?)\s*```/s', $response, $matches)) {
                    $gaps = json_decode($matches[1], true);
                }
            }
            
            if ($gaps === null) {
                // Fallback: return raw response
                return array(array(
                    'gap_type' => 'analysis',
                    'title' => 'Content Gap Analysis',
                    'description' => $response,
                    'priority' => 'high',
                    'competitor_has_it' => 'Multiple'
                ));
            }
            
            return $gaps;
            
        } catch (Exception $e) {
            return array(array(
                'gap_type' => 'error',
                'title' => 'Analysis Error',
                'description' => $e->getMessage(),
                'priority' => 'high',
                'competitor_has_it' => 'N/A'
            ));
        }
    }
    
    /**
     * Generate content recommendations
     */
    private function generate_content_recommendations($gaps, $your_url) {
        // Get business context
        $business_name = get_option('lsa_business_name', get_bloginfo('name'));
        $city = get_option('lsa_business_city', '');
        
        $prompt = "Based on these content gaps, generate 5 specific blog post/content recommendations.

Business: $business_name
Location: $city
Website: $your_url

Content Gaps:
" . json_encode($gaps, JSON_PRETTY_PRINT) . "

For each recommendation, provide:
1. Working title (SEO-optimized)
2. Target keyword(s)
3. Brief outline (3-5 main points to cover)
4. Why this content will help with local SEO
5. Estimated word count

Format as markdown with clear sections for each recommendation.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 2500);
            return $response;
        } catch (Exception $e) {
            return "Unable to generate recommendations: " . $e->getMessage();
        }
    }
    
    /**
     * Get quick content ideas
     */
    public function get_quick_ideas($business_type, $city, $num_ideas = 10) {
        $prompt = "Generate $num_ideas blog post ideas for a $business_type in $city.

Make them:
- Locally relevant
- SEO-friendly
- Helpful to potential customers
- Easy to write (not overly technical)

Format as a numbered list with brief descriptions.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 1000);
            return $response;
        } catch (Exception $e) {
            return "Unable to generate ideas: " . $e->getMessage();
        }
    }
    
    /**
     * Analyze single blog post for gaps
     */
    public function analyze_blog_post($your_post_url, $competitor_post_urls) {
        $prompt = "Compare this blog post against competitor posts on similar topics.

Your Post: $your_post_url
Competitor Posts: " . implode(', ', $competitor_post_urls) . "

Identify what competitors include that you don't:
- Sections/subtopics
- Examples or case studies
- Statistics or data
- Images/media
- Internal/external links
- CTAs

Provide actionable suggestions to improve your post.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 1500);
            return $response;
        } catch (Exception $e) {
            return "Unable to analyze: " . $e->getMessage();
        }
    }
}
