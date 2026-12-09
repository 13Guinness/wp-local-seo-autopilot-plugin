<?php
/**
 * Admin Menu Class
 * Manages WordPress admin menu pages
 */

if (!defined('ABSPATH')) {
    exit;
}

class LSA_Admin_Menu {
    
    public static function init() {
        $instance = new self();
        $instance->add_menu_pages();
    }
    
    private function add_menu_pages() {
        // Main menu page
        add_menu_page(
            'Local SEO Autopilot',
            'Local SEO',
            'manage_options',
            'local-seo-autopilot',
            array($this, 'dashboard_page'),
            'dashicons-chart-line',
            30
        );
        
        // Dashboard submenu
        add_submenu_page(
            'local-seo-autopilot',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'local-seo-autopilot',
            array($this, 'dashboard_page')
        );
        
        // Competitor Analysis submenu
        add_submenu_page(
            'local-seo-autopilot',
            'Competitor Analysis',
            'Competitor Analysis',
            'manage_options',
            'local-seo-autopilot-competitors',
            array($this, 'competitors_page')
        );
        
        // Schema Audit submenu
        add_submenu_page(
            'local-seo-autopilot',
            'Schema Audit',
            'Schema Audit',
            'manage_options',
            'local-seo-autopilot-schema',
            array($this, 'schema_page')
        );
        
        // GBP Posts submenu
        add_submenu_page(
            'local-seo-autopilot',
            'GBP Post Generator',
            'GBP Posts',
            'manage_options',
            'local-seo-autopilot-gbp',
            array($this, 'gbp_page')
        );
        
        // Content Gaps submenu
        add_submenu_page(
            'local-seo-autopilot',
            'Content Gap Analysis',
            'Content Gaps',
            'manage_options',
            'local-seo-autopilot-content',
            array($this, 'content_page')
        );
        
        // Keywords submenu
        add_submenu_page(
            'local-seo-autopilot',
            'Keyword Research',
            'Keywords',
            'manage_options',
            'local-seo-autopilot-keywords',
            array($this, 'keywords_page')
        );
        
        // Google Settings submenu (NEW in v2.0.0)
        add_submenu_page(
            'local-seo-autopilot',
            'Google Business Profile Settings',
            'Google Settings',
            'manage_options',
            'lsa-google-settings',
            array($this, 'google_settings_page')
        );
        
        // Settings submenu
        add_submenu_page(
            'local-seo-autopilot',
            'Settings',
            'Settings',
            'manage_options',
            'local-seo-autopilot-settings',
            array($this, 'settings_page')
        );
    }
    
    public function dashboard_page() {
        include LSA_PLUGIN_DIR . 'admin/views/dashboard.php';
    }
    
    public function competitors_page() {
        include LSA_PLUGIN_DIR . 'admin/views/competitors.php';
    }
    
    public function schema_page() {
        include LSA_PLUGIN_DIR . 'admin/views/schema.php';
    }
    
    public function gbp_page() {
        include LSA_PLUGIN_DIR . 'admin/views/gbp.php';
    }
    
    public function content_page() {
        include LSA_PLUGIN_DIR . 'admin/views/content-gaps.php';
    }
    
    public function keywords_page() {
        include LSA_PLUGIN_DIR . 'admin/views/keywords.php';
    }
    
    public function google_settings_page() {
        include LSA_PLUGIN_DIR . 'admin/views/settings-google.php';
    }
    
    public function settings_page() {
        include LSA_PLUGIN_DIR . 'admin/views/settings.php';
    }
}
