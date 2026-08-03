# AI Facebook Post Generator

A complete, responsive, modern web application to fetch metadata from any article URL, extract key body text, and automatically generate high-converting, natural Facebook captions, hashtags, and CTA variants in multiple sizes (Short, Medium, Long) and styles (Professional, News, Casual, Marketing, Promotional, Viral) using OpenAI, Gemini, or OpenRouter APIs.

## Features

- **Automated Article Scraping & Extraction:** Downloads webpage HTML, automatically parses Title, Description, and Featured Image metadata, purges clutter, and auto-detects language (English and Bangla).
- **Multiple AI Models & Local Fallback:** Supports OpenAI API, Gemini API, and OpenRouter API with dynamic admin panel selection. Includes a reliable, smart local backup text engine.
- **Tailwind & Glassmorphism Dashboard:** Responsive, beautiful statistics cards, quick metrics, system alerts, light and dark toggles, and live text count monitors.
- **Bulk Generator:** Generate multiple social captions in batches using multiple URLs line-by-line.
- **Facebook Direct Publishing & Scheduling:** Direct integration using Facebook Graph API with queue and cron-friendly scheduling capabilities.
- **Advanced Social Analytics & History:** Keeps complete archive records, filtering by tone/style, custom keyword search, live edit modals, duplicate actions, and multiple export outputs (TXT, CSV, and formatted PDF report).
- **Prompt & Tone Styling Management:** Fine-tune custom system commands, default call-to-actions, emoji density levels, and style patterns.
- **Operator Authentication Controls:** Secure operator login portals with password hashing, remember me cookies, simulated secure password OTP codes, and robust CSRF protection guards.

---

## Technical Specifications & Installation

### Requirements
* PHP 8.1 or higher
* MySQL 8.0+ (or SQLite fallback built-in)
* Apache / Nginx
* cURL extension enabled
* PDO database drivers enabled

### Quick Start Installation Guide

1. **Deploy Repository Files:** Clone or extract the project codebase into your target directory (e.g. `/var/www/html`).
2. **Access the Web Setup Wizard:** Open your browser and navigate to `http://localhost/install/index.php`.
3. **Database Configuration:**
   - Enter your database host, database name, username, and password credentials to configure the production MySQL storage.
   - Alternatively, tick the **"Use Local SQLite Sandbox"** checkbox for instant development testing.
4. **Define Administrator Credentials:** Fill out the admin account details (email, username, and secure password) inside the wizard setup screen.
5. **System Setup & Execution:** Click **"Install Now"**. The installer will dynamically compile database schemas, create keys, provision the administration prompt structures, insert base system configs, and direct you straight to the Admin operator dashboard!

---

## File Structure

```text
/
├── assets/         - CSS, JS, branding resources, and icons
├── admin/          - Admin management panels (dashboard, generate, history, prompts, facebook, users, API, settings, backup)
├── api/            - Core AJAX controllers for scraping metadata, AI generation, and FB direct posts
├── classes/        - OOP service class modules (Database, ArticleExtractor, AIService, Security Helper, Mail, Backup, FB)
├── config/         - Dynamic database connection and app profile configs
├── database/       - SQL schemas
├── install/        - Interactive UI installer wizard and setup compiler
├── uploads/        - Saved custom featured images and backup archives
├── index.php       - Clean public informational home front-page
└── auth.php        - Secure authorization portal (Login, Registration, OTP, Logout)
```

---

## Security Protocols

- **CSRF Defense:** All state-modifying requests require secure cryptographic validation tokens via `Classes\SecurityHelper`.
- **SQLi Prevention:** Secure parameterized PDO query execution throughout the codebase.
- **XSS Sanitization:** Native outputs are escaped using contextual `htmlspecialchars()` patterns.
- **Rate-Limiting Protection:** Built-in IP-based tracking logs to monitor and throttling rapid request loops.
- **Upload Inspection:** Enforces magic-byte checks and white-listed extensions (.jpg, .jpeg, .png, .webp) for custom posts images.
