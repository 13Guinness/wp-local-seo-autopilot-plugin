<?php
/**
 * Schema Analyzer Class
 * Analyzes website schema markup and provides recommendations
 */

if (!defined('ABSPATH')) {
    exit;
}

class LSA_Schema_Analyzer {
    
    private $api_handler;
    
    public function __construct() {
        $this->api_handler = new LSA_API_Handler();
    }
    
    /**
     * Analyze website schema
     * 
     * @param string $url Website URL
     * @return array Analysis results
     */
    public function analyze($url) {
        // Fetch website content
        $html = $this->api_handler->fetch_website($url);
        
        // Extract schema markup
        $schemas = $this->api_handler->extract_schema($html);
        
        // Parse and categorize schemas
        $parsed_schemas = $this->parse_schemas($schemas);
        
        // Generate analysis
        $analysis = array(
            'url' => $url,
            'timestamp' => current_time('mysql'),
            'found_schemas' => $parsed_schemas,
            'score' => $this->calculate_score($parsed_schemas),
            'recommendations' => $this->generate_recommendations($parsed_schemas),
            'missing_schemas' => $this->identify_missing_schemas($parsed_schemas),
            'improvements' => $this->suggest_improvements($parsed_schemas)
        );
        
        return $analysis;
    }
    
    /**
     * Parse schemas including @graph structures
     */
    private function parse_schemas($schemas) {
        $parsed = array();
        
        foreach ($schemas as $schema) {
            $flattened = $this->api_handler->parse_graph_schema($schema);
            $parsed = array_merge($parsed, $flattened);
        }
        
        return $parsed;
    }
    
    /**
     * Calculate overall schema score
     */
    private function calculate_score($schemas) {
        $score = 0;
        $max_score = 10;
        
        // Check for critical business schemas (award points for best match)
        $business_score = 0;
        if (isset($schemas['LocalBusiness'])) {
            $business_score = 3;
        } elseif (isset($schemas['ProfessionalService'])) {
            $business_score = 3;
        } elseif (isset($schemas['Organization'])) {
            $business_score = 2;
        } elseif (isset($schemas['Notary'])) {
            $business_score = 2;
        }
        
        $score += $business_score;
        
        // Add extra point if there's a Place schema with geo
        if (isset($schemas['Place'])) {
            $score += 1;
        }
        
        // Check for supporting schemas
        if (isset($schemas['FAQPage'])) $score += 1;
        if (isset($schemas['WebSite'])) $score += 0.5;
        if (isset($schemas['Article']) || isset($schemas['WebPage'])) $score += 0.5;
        if (isset($schemas['BreadcrumbList'])) $score += 0.5;
        if (isset($schemas['AggregateRating'])) $score += 1;
        
        // Check schema quality (business schema completeness)
        if ($this->has_business_schema($schemas)) {
            $business_schema = $this->get_business_schema($schemas);
            
            if (isset($business_schema['address'])) $score += 0.5;
            if (isset($business_schema['telephone'])) $score += 0.5;
            if (isset($business_schema['openingHours']) || isset($business_schema['openingHoursSpecification'])) $score += 0.5;
            if (isset($business_schema['geo']) || isset($schemas['Place']['geo'])) $score += 0.5;
            if (isset($business_schema['priceRange'])) $score += 0.25;
        }
        
        return round(min($score, $max_score), 1);
    }
    
    /**
     * Check if any business-related schema exists
     */
    private function has_business_schema($schemas) {
        $business_types = array('LocalBusiness', 'ProfessionalService', 'Organization', 'Notary');
        
        foreach ($business_types as $type) {
            if (isset($schemas[$type])) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get business schema
     */
    private function get_business_schema($schemas) {
        $business_types = array('LocalBusiness', 'ProfessionalService', 'Organization', 'Notary');
        
        foreach ($business_types as $type) {
            if (isset($schemas[$type])) {
                return $schemas[$type];
            }
        }
        
        return null;
    }
    
    /**
     * Identify missing schemas
     */
    private function identify_missing_schemas($schemas) {
        $missing = array();
        
        // Check for business schema
        if (!$this->has_business_schema($schemas)) {
            $missing[] = array(
                'type' => 'LocalBusiness',
                'priority' => 'critical',
                'impact' => 'severe',
                'description' => 'LocalBusiness schema is essential for local search visibility'
            );
        }
        
        // Check for FAQPage
        if (!isset($schemas['FAQPage'])) {
            $missing[] = array(
                'type' => 'FAQPage',
                'priority' => 'high',
                'impact' => 'moderate',
                'description' => 'FAQPage schema can generate rich snippets in search results'
            );
        }
        
        // Check for reviews/ratings
        if (!isset($schemas['AggregateRating'])) {
            $missing[] = array(
                'type' => 'AggregateRating',
                'priority' => 'medium',
                'impact' => 'moderate',
                'description' => 'Star ratings can significantly improve click-through rates'
            );
        }
        
        return $missing;
    }
    
    /**
     * Suggest improvements to existing schemas
     */
    private function suggest_improvements($schemas) {
        $improvements = array();
        
        if ($this->has_business_schema($schemas)) {
            $business = $this->get_business_schema($schemas);
            
            // Check for non-standard types
            if (isset($business['@type'])) {
                $types = is_array($business['@type']) ? $business['@type'] : array($business['@type']);
                
                if (in_array('Notary', $types)) {
                    $improvements[] = array(
                        'current' => '@type: Notary',
                        'recommended' => '@type: ProfessionalService',
                        'reason' => '"Notary" is not a standard Schema.org type. Use "ProfessionalService" instead.',
                        'priority' => 'medium'
                    );
                }
            }
            
            // Check for missing properties
            if (!isset($business['founder']) && !isset($business['employee'])) {
                $improvements[] = array(
                    'property' => 'founder or employee',
                    'reason' => 'Adding a Person schema for the business owner/founder helps with brand identity',
                    'priority' => 'low'
                );
            }
            
            if (!isset($business['areaServed'])) {
                $improvements[] = array(
                    'property' => 'areaServed',
                    'reason' => 'Specify which cities/areas you serve for better local search targeting',
                    'priority' => 'medium'
                );
            }
            
            if (!isset($business['hasOfferCatalog'])) {
                $improvements[] = array(
                    'property' => 'hasOfferCatalog',
                    'reason' => 'List your specific services with Service schema for better service-based searches',
                    'priority' => 'low'
                );
            }
        }
        
        // Check FAQPage quality
        if (isset($schemas['FAQPage'])) {
            $faq = $schemas['FAQPage'];
            
            if (isset($faq['mainEntity'])) {
                $questions = is_array($faq['mainEntity']) ? $faq['mainEntity'] : array($faq['mainEntity']);
                
                // Check for HTML in answers
                foreach ($questions as $q) {
                    if (isset($q['acceptedAnswer']['text']) && strip_tags($q['acceptedAnswer']['text']) !== $q['acceptedAnswer']['text']) {
                        $improvements[] = array(
                            'schema' => 'FAQPage',
                            'issue' => 'HTML tags in answer text',
                            'reason' => 'FAQ answers should be plain text, not HTML',
                            'priority' => 'low'
                        );
                        break;
                    }
                }
                
                // Check number of questions
                if (count($questions) < 5) {
                    $improvements[] = array(
                        'schema' => 'FAQPage',
                        'suggestion' => 'Add more questions (currently ' . count($questions) . ', ideal: 10-15)',
                        'reason' => 'More comprehensive FAQs provide more opportunities for rich snippets',
                        'priority' => 'low'
                    );
                }
            }
        }
        
        return $improvements;
    }
    
    /**
     * Generate recommendations using Claude AI
     */
    private function generate_recommendations($schemas) {
        $prompt = "Based on this schema analysis for a local business website, provide specific, actionable SEO recommendations:

Existing schemas: " . json_encode(array_keys($schemas)) . "

Provide 3-5 specific recommendations to improve local SEO through schema markup. Be concise and actionable.";
        
        try {
            $response = $this->api_handler->call_claude($prompt, 1000);
            return $response;
        } catch (Exception $e) {
            // Return helpful message instead of technical error
            return "Schema analysis complete! You have " . count($schemas) . " schema types implemented. To get personalized AI recommendations, please verify your API key in Settings (Error: API authentication failed).";
        }
    }
    
    /**
     * Generate JSON-LD for missing schemas
     */
    public function generate_schema($type, $business_data = array()) {
        $schema = array();
        
        switch ($type) {
            case 'LocalBusiness':
                $schema = $this->generate_local_business_schema($business_data);
                break;
            case 'FAQPage':
                $schema = $this->generate_faq_schema($business_data);
                break;
            case 'Organization':
                $schema = $this->generate_organization_schema($business_data);
                break;
        }
        
        return json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
    
    /**
     * Generate LocalBusiness schema template
     */
    private function generate_local_business_schema($data) {
        $site_name = get_bloginfo('name');
        $site_url = get_site_url();
        
        return array(
            '@context' => 'https://schema.org',
            '@type' => 'ProfessionalService',
            'name' => $data['name'] ?? $site_name,
            'url' => $site_url,
            'telephone' => $data['phone'] ?? '[PHONE_NUMBER]',
            'email' => $data['email'] ?? get_bloginfo('admin_email'),
            'address' => array(
                '@type' => 'PostalAddress',
                'streetAddress' => $data['street'] ?? '[STREET_ADDRESS]',
                'addressLocality' => $data['city'] ?? '[CITY]',
                'addressRegion' => $data['state'] ?? '[STATE]',
                'postalCode' => $data['zip'] ?? '[ZIP_CODE]',
                'addressCountry' => 'US'
            ),
            'geo' => array(
                '@type' => 'GeoCoordinates',
                'latitude' => $data['lat'] ?? '[LATITUDE]',
                'longitude' => $data['lng'] ?? '[LONGITUDE]'
            ),
            'openingHoursSpecification' => array(
                array(
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'),
                    'opens' => '09:00',
                    'closes' => '17:00'
                )
            ),
            'priceRange' => '$$'
        );
    }
    
    /**
     * Generate Organization schema template
     */
    private function generate_organization_schema($data) {
        return array(
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => get_bloginfo('name'),
            'url' => get_site_url(),
            'logo' => $data['logo'] ?? '[LOGO_URL]',
            'sameAs' => $data['social_profiles'] ?? array()
        );
    }
    
    /**
     * Generate FAQPage schema template
     */
    private function generate_faq_schema($data) {
        return array(
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array(
                array(
                    '@type' => 'Question',
                    'name' => 'Question 1',
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text' => 'Answer 1'
                    )
                )
            )
        );
    }
}
