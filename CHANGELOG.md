# CHANGELOG
## Local SEO Autopilot

All notable changes to this project will be documented in this file.

---

## [2.1.0] - 2026-11-20

### Removed
- Removed license check and license server calls

---

## [1.0.2] - 2026-01-31

### Fixed
- **CRITICAL BUG FIX:** API key encryption now works properly via settings page
- API key validation added (must start with "sk-ant-")
- Settings form now properly encrypts API key on save
- Added visual confirmation when API key is configured
- API key display now masked with bullets (••••) for security

### Changed
- Settings page shows masked API key when configured
- Added sanitization callback for API key with encryption
- Improved error messages for invalid API keys

### Technical Details
- Added `sanitize_api_key()` method to LSA_Settings class
- API key format validation using regex
- Proper handling of encrypted vs plain-text keys
- Prevents re-encryption of already encrypted keys

**Upgrade Priority:** HIGH - If you entered an API key in v1.0.0 or v1.0.1, it was NOT encrypted. Please update to v1.0.2 and re-enter your API key.

---

## [1.0.1] - 2026-01-31

### Changed
- Updated author information to Matt Sartori
- Updated author URI to 

### Security
- No security changes in this release (all security features from 1.0.0 maintained)

---

## [1.0.0] - 2026-01-31

### Added - Core Features
- **Competitive Intelligence Module** - Analyze your site vs. 3 competitors
- **Schema Audit & Optimization** - Detect, grade, and generate schema markup
- **GBP Post Generator** - AI-powered Google Business Profile posts
- **Content Gap Analyzer** - Find missing topics and content opportunities
- **Local Keyword Hunter** - Discover high-intent local keywords

### Added - Security Features
- API key encryption (AES-256-CBC)
- Comprehensive input validation and sanitization
- Rate limiting on all API operations
- Nonce verification on all AJAX requests
- Capability checks (`manage_options`)
- SQL injection prevention (prepared statements)
- XSS prevention (output escaping)
- CSRF protection
- Security event logging
- Secure API communication (SSL verification)

### Added - Admin Features
- WordPress admin dashboard integration
- Settings page for API key and business info
- 7 admin pages (Dashboard + 5 modules + Settings)
- Professional UI with WordPress design standards
- Real-time AJAX analysis
- Results storage in database

### Technical Details
- WordPress 5.8+ compatible
- PHP 7.4+ required
- Uses Anthropic Claude Sonnet 4 API
- Database table for storing analysis results
- Transient-based rate limiting
- Encrypted options storage

### Security
- OWASP Top 10 protection implemented
- WordPress security standards exceeded
- Enterprise-grade security hardening
- Production-ready security audit complete

---

## Version History

- **1.0.2** - Fixed API key encryption bug (CRITICAL UPDATE)
- **1.0.1** - Author information updated
- **1.0.0** - Initial release with full feature set and security hardening

---

**For detailed security information, see:**
- SECURITY_AUDIT.md
- SECURITY_CHECKLIST.md
