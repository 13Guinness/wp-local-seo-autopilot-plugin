<?php
/**
 * GBP Post Generator Class
 * Generates Google Business Profile posts using AI
 */

if (!defined('ABSPATH')) {
    exit;
}

class LSA_GBP_Generator {
    
    private $api_handler;
    
    public function __construct() {
        $this->api_handler = new LSA_API_Handler();
    }
    
    /**
     * Generate GBP posts
     * 
     * @param array $params Parameters for post generation
     * @return array Generated posts
     */
    public function generate_posts($params) {
        $business_name = $params['business_name'] ?? get_option('lsa_business_name', get_bloginfo('name'));
        $city = $params['city'] ?? get_option('lsa_business_city', '');
        $service = $params['service'] ?? '';
        $num_posts = $params['num_posts'] ?? 10;
        $tone = $params['tone'] ?? 'professional';
        $include_cta = $params['include_cta'] ?? true;
        $local_landmarks = $params['local_landmarks'] ?? array();
        
        // Analyze competitor GBP posts if URLs provided
        $competitor_analysis = '';
        if (!empty($params['competitor_gbp_urls'])) {
            $competitor_analysis = $this->analyze_competitor_posts($params['competitor_gbp_urls']);
        }
        
        // Generate posts using Claude
        $prompt = $this->build_generation_prompt(
            $business_name,
            $city,
            $service,
            $num_posts,
            $tone,
            $include_cta,
            $local_landmarks,
            $competitor_analysis
        );
        
        try {
            $response = $this->api_handler->call_claude($prompt, 3000);
            
            // Parse the response into structured posts
            $posts = $this->parse_posts($response);
            
            return array(
                'success' => true,
                'posts' => $posts,
                'total' => count($posts),
                'timestamp' => current_time('mysql')
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Analyze competitor GBP posts
     */
    private function analyze_competitor_posts($gbp_urls) {
        $analysis = "Competitor GBP Post Analysis:\n\n";
        
        foreach ($gbp_urls as $url) {
            try {
                $html = $this->api_handler->fetch_website($url);
                $text = $this->api_handler->extract_text_from_html($html);
                
                // Limit text
                $text = substr($text, 0, 3000);
                
                $prompt = "Analyze these Google Business Profile posts and identify:
1. Common keywords used
2. Post formats (updates, offers, events, etc.)
3. CTA patterns
4. Topics covered

Content: $text

Provide a brief analysis (3-4 sentences).";
                
                $comp_analysis = $this->api_handler->call_claude($prompt, 500);
                $analysis .= "URL: $url\n$comp_analysis\n\n";
                
            } catch (Exception $e) {
                continue;
            }
        }
        
        return $analysis;
    }
    
    /**
     * Build generation prompt
     */
    private function build_generation_prompt($business_name, $city, $service, $num_posts, $tone, $include_cta, $landmarks, $competitor_analysis) {
        $landmark_text = '';
        if (!empty($landmarks)) {
            $landmark_text = "\nLocal landmarks to reference: " . implode(', ', $landmarks);
        }
        
        $competitor_text = '';
        if (!empty($competitor_analysis)) {
            $competitor_text = "\n\nCompetitor Analysis:\n$competitor_analysis\n\nCreate posts that fill keyword gaps and cover topics competitors miss.";
        }
        
        $prompt = "You are a local SEO expert writing Google Business Profile posts.

Business: $business_name
Service: $service
City: $city
Tone: $tone
$landmark_text

Generate $num_posts high-impact Google Business Profile posts that:
1. Are 100-300 words each
2. Include local keywords naturally
3. Reference local landmarks when relevant
4. Have a strong call-to-action" . ($include_cta ? " (use 'Call Now', 'Book Today', 'Learn More')" : "") . "
5. Cover different topics (services, tips, local events, customer stories, special offers)
6. Are engaging and authentic
7. Include relevant emojis where appropriate
$competitor_text

Format each post as:

---
POST [NUMBER]
Title: [Catchy title]
Content:
[Post content here]
CTA: [Call to action]
---

Make each post unique and valuable. Focus on topics that convert local customers.";

        return $prompt;
    }
    
    /**
     * Parse posts from Claude response
     */
    private function parse_posts($response) {
        $posts = array();
        
        // Split by post separators
        $sections = preg_split('/---+/', $response);
        
        foreach ($sections as $section) {
            $section = trim($section);
            if (empty($section)) continue;
            
            // Extract title
            if (preg_match('/Title:\s*(.+?)$/m', $section, $title_match)) {
                $title = trim($title_match[1]);
            } else {
                $title = '';
            }
            
            // Extract content
            if (preg_match('/Content:\s*(.+?)(?=CTA:|$)/s', $section, $content_match)) {
                $content = trim($content_match[1]);
            } else {
                // Fallback: use entire section
                $content = $section;
            }
            
            // Extract CTA
            if (preg_match('/CTA:\s*(.+?)$/m', $section, $cta_match)) {
                $cta = trim($cta_match[1]);
            } else {
                $cta = '';
            }
            
            if (!empty($content)) {
                $posts[] = array(
                    'title' => $title,
                    'content' => $content,
                    'cta' => $cta,
                    'word_count' => str_word_count($content),
                    'character_count' => strlen($content)
                );
            }
        }
        
        return $posts;
    }
    
    /**
     * Export posts to CSV
     */
    public function export_to_csv($posts, $filename = null) {
        if (empty($posts)) {
            return false;
        }
        
        if (!$filename) {
            $filename = 'gbp-posts-' . date('Y-m-d') . '.csv';
        }
        
        $filepath = LSA_PLUGIN_DIR . 'exports/' . $filename;
        
        // Create exports directory if it doesn't exist
        if (!file_exists(LSA_PLUGIN_DIR . 'exports/')) {
            mkdir(LSA_PLUGIN_DIR . 'exports/', 0755, true);
        }
        
        $fp = fopen($filepath, 'w');
        
        // Add CSV headers
        fputcsv($fp, array('Post Number', 'Title', 'Content', 'CTA', 'Word Count'));
        
        // Add posts
        $i = 1;
        foreach ($posts as $post) {
            fputcsv($fp, array(
                $i++,
                $post['title'],
                $post['content'],
                $post['cta'],
                $post['word_count']
            ));
        }
        
        fclose($fp);
        
        return $filepath;
    }
    
    /**
     * Get post ideas based on business type
     */
    public function get_post_ideas($business_type, $city) {
        $prompt = "Generate 15 Google Business Profile post ideas for a $business_type in $city.

Include a mix of:
- Service highlights
- Customer tips
- Local events tie-ins
- Special offers
- Behind-the-scenes
- Customer success stories
- Seasonal content

Format as a numbered list. Be specific and actionable.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 1000);
            return $response;
        } catch (Exception $e) {
            return "Unable to generate ideas: " . $e->getMessage();
        }
    }
}
