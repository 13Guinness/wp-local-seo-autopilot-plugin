# Local SEO Autopilot - WordPress Plugin

**AI-Powered Local SEO Automation for WordPress**

**Version:** 1.0.1  
**Author:** Matt Sartori  

Leverage Claude AI to automate competitive analysis, schema optimization, content gap discovery, and local keyword research - all from your WordPress dashboard.

---

## 🚀 Features

### ✅ Currently Implemented (MVP)

1. **Competitive Intelligence**
   - Analyze your site vs. up to 3 competitors
   - Extract business info, services, locations
   - Get AI-powered strategic recommendations
   - See what you're doing better and where you're falling behind

2. **Schema Audit & Optimization**
   - Smart detection of existing schema (including @graph structures)
   - Works with Rank Math Pro, Yoast, Schema Pro, and custom implementations
   - Quality scoring (0-10) with detailed feedback
   - Generates ready-to-install JSON-LD for missing schemas
   - Provides improvement suggestions for existing schemas

### 🔮 Coming Soon (Roadmap)

3. **GBP Post Generator** - AI-generated Google Business Profile posts
4. **Content Gap Analyzer** - Find topics your competitors cover that you don't
5. **Local Keyword Hunter** - Discover high-intent local search keywords
6. **One-Click Schema Installation** - Install generated schema directly
7. **Automated Reporting** - Schedule weekly SEO health reports

---

## 📋 Requirements

- WordPress 5.8+
- PHP 7.4+
- Anthropic Claude API key ([Get one here](https://console.anthropic.com/))

---

## 🔧 Installation

### Method 1: Manual Installation

1. Download the plugin folder
2. Upload to `/wp-content/plugins/local-seo-autopilot/`
3. Activate through WordPress admin
4. Go to **Local SEO → Settings**
5. Enter your Anthropic Claude API key

### Method 2: WordPress Admin Upload

1. Go to **Plugins → Add New → Upload Plugin**
2. Upload the plugin ZIP file
3. Activate the plugin
4. Configure your API key in settings

---

## ⚙️ Configuration

### 1. Get Your Claude API Key

1. Sign up at [Anthropic Console](https://console.anthropic.com/)
2. Create a new API key
3. Copy the key (starts with `sk-ant-...`)

### 2. Configure the Plugin

1. Go to **Local SEO → Settings** in WordPress admin
2. Paste your API key
3. Verify your business information
4. Save settings

---

## 📖 Usage Guide

### Competitive Analysis

1. Go to **Local SEO → Competitor Analysis**
2. Your site URL is pre-filled
3. Add 1-3 competitor URLs
4. Click **Analyze Competitors**
5. Wait for AI analysis (typically 30-60 seconds)
6. Review results:
   - What you do better
   - What competitors have that you don't
   - Top 3 immediate action items

### Schema Audit

1. Go to **Local SEO → Schema Audit**
2. Click **Run Audit**
3. Review your schema score (0-10)
4. See what schemas you have
5. Identify missing schemas
6. Get improvement suggestions
7. Copy generated JSON-LD to install missing schemas

### Installing Generated Schema

**Option 1: Using Rank Math Pro**
1. Go to **Rank Math → Titles & Meta → Local SEO**
2. Paste generated JSON-LD in the schema field
3. Save

**Option 2: Using Code**
1. Go to **Appearance → Theme File Editor**
2. Edit `functions.php`
3. Add this code:
```php
function add_custom_schema() {
    echo '<script type="application/ld+json">';
    echo 'PASTE_GENERATED_JSON_HERE';
    echo '</script>';
}
add_action('wp_head', 'add_custom_schema');
```

**Option 3: Using a Plugin**
- Install "Schema & Structured Data for WP"
- Add custom schema through their interface

---

## 🎯 How It Works

### Architecture

```
WordPress Plugin
     ↓
Anthropic Claude API (Sonnet 4)
     ↓
AI Analysis & Generation
     ↓
Results Displayed in WP Admin
```

### Data Flow

1. **User Action** → Button click in WordPress admin
2. **AJAX Request** → Sent to WordPress backend
3. **Fetch Websites** → Plugin retrieves competitor websites
4. **Claude AI Analysis** → Sends content to Claude API
5. **Parse Response** → Extracts structured data
6. **Save Results** → Stores in WordPress database
7. **Display** → Shows formatted results to user

### Key Classes

- `LSA_API_Handler` - Handles Claude API communication
- `LSA_Schema_Analyzer` - Analyzes and generates schema
- `LSA_Competitor_Analyzer` - Performs competitive analysis
- `LSA_Admin_Menu` - Manages WordPress admin interface

---

## 🐛 Troubleshooting

### "API key not configured" Error

**Solution:** Go to Local SEO → Settings and add your Claude API key

### "Failed to fetch website" Error

**Possible causes:**
1. Competitor URL is incorrect
2. Website blocks bots/scrapers
3. Server timeout

**Solutions:**
- Verify URLs are correct (include http/https)
- Try a different competitor
- Increase PHP timeout limit

### Schema Not Detected

**Possible causes:**
1. Schema is in JavaScript (not server-side rendered)
2. Schema uses non-standard format

**Solutions:**
- View page source and search for "application/ld+json"
- Use Google's Rich Results Test
- Check if schema is dynamically loaded

### API Rate Limits

Claude API has rate limits. If you hit them:
- Wait a few minutes
- Upgrade your Anthropic plan
- Contact Anthropic support

---

## 💰 Cost Information

### Claude API Pricing (as of 2026)

**Sonnet 4:**
- Input: $3.00 per million tokens
- Output: $15.00 per million tokens

**Estimated Costs Per Analysis:**
- Competitor Analysis: ~$0.05-0.15 per analysis
- Schema Audit: ~$0.02-0.05 per audit

**Monthly Estimate:**
- Light use (5 analyses/week): ~$2-4/month
- Regular use (20 analyses/week): ~$8-15/month
- Heavy use (daily analyses): ~$25-40/month

---

## 🔒 Privacy & Security

- API keys are stored encrypted in WordPress database
- No data is sent to third parties except Anthropic
- Website content is only sent to Claude API for analysis
- Analysis results are stored locally in your WordPress database
- You can delete all data by deactivating the plugin

---

## 🛠️ Development

### File Structure

```
local-seo-autopilot/
├── local-seo-autopilot.php      # Main plugin file
├── includes/
│   ├── class-api-handler.php     # Claude API integration
│   ├── class-schema-analyzer.php # Schema analysis logic
│   └── class-competitor-analyzer.php # Competitor analysis
├── admin/
│   ├── class-admin-menu.php      # WordPress admin menus
│   ├── class-settings.php        # Settings management
│   └── views/
│       ├── dashboard.php         # Dashboard page
│       ├── competitors.php       # Competitor analysis page
│       ├── schema.php            # Schema audit page
│       └── settings.php          # Settings page
├── assets/
│   ├── css/
│   │   └── admin.css            # Admin styles
│   └── js/
│       └── admin.js             # Admin JavaScript
└── README.md                     # This file
```

### Extending the Plugin

**Add a New Module:**

1. Create class in `includes/class-your-module.php`
2. Extend functionality:
```php
class LSA_Your_Module {
    private $api_handler;
    
    public function __construct() {
        $this->api_handler = new LSA_API_Handler();
    }
    
    public function analyze($data) {
        // Your logic here
        $prompt = "Your AI prompt";
        $response = $this->api_handler->call_claude($prompt);
        return $response;
    }
}
```

3. Add admin page in `admin/views/your-module.php`
4. Register in main plugin file

---

## 🤝 Contributing

This is currently a proof-of-concept MVP. Contributions welcome!

**Planned Improvements:**
- [ ] Better error handling
- [ ] Result caching
- [ ] Export to PDF/CSV
- [ ] Scheduled automated audits
- [ ] White-label reporting
- [ ] Multi-site support

---

## 📄 License

GPL v2 or later

---

## 📞 Support

For issues, questions, or feature requests:
- GitHub Issues: [Link to repo]
- Documentation: [Link to docs]

---

## 🎉 Acknowledgments

- Powered by [Anthropic Claude](https://anthropic.com)
- Inspired by the local SEO community
- Built for WordPress business owners who want to rank higher

---

## 🚀 Next Steps

1. **Install the plugin**
2. **Add your API key**
3. **Run your first analysis**
4. **Implement recommendations**
5. **Watch your rankings improve!**

---

**Built with ❤️ for local businesses crushing it with AI-powered SEO**
