=== Qora Accessibility & Cookie – Usability Widget, Site Scanner, GDPR Consent ===
Contributors: IceDesign
Donate link: https://qoracrm.com/donate
Tags: accessibility, cookie consent, gdpr, wcag, eaa
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

100% local, zero-SaaS WCAG/EAA Accessibility Widget & GDPR Cookie Consent with local site scanner, consent logs, script blocker, and 14+ languages.

== Description ==

**Qora Accessibility & Cookie** combines a full-featured **WCAG 2.1 / EAA / ADA Accessibility Widget** and a **GDPR / ePrivacy Cookie Consent Banner** in one ultra-lightweight WordPress plugin — with **zero SaaS accounts, zero monthly pageview limits, and all Pro features included for free**.

Unlike cloud-based widgets that inject heavy external scripts and lock essential tools behind $49–$490/year paywalls, Qora runs **locally on your own WordPress site** using pure Vanilla JavaScript and CSS (no jQuery, no external accounts, and no visitor data sent to third-party servers).

=== Why Choose Qora? ===

* **No Account Required:** Install, activate, and go live immediately — no external registration or API keys.
* **All Pro Features Free:** Local Site Scanner, Consent Logs with CSV export, Dyslexia & Text-to-Speech support, Oversized Widget, YouTube/Vimeo Embed Blocker, and 14+ EU/global languages are included out of the box.
* **Zero PageSpeed Bloat:** Lightweight frontend assets keep your Core Web Vitals fast.
* **100% Privacy-First:** Visitor consent logs (SHA-256 anonymized IP + timestamp + categories) stay in your own WordPress database — no third-party sub-processor needed.

== Key Features ==

= Accessibility Widget (WCAG / EAA / ADA) =

* **1-Click Accessibility Profiles:** Vision Impaired, Dyslexia Friendly, ADHD Focus, and Seizure Safe presets.
* **14 Usability Controls:**
  * Bigger Text (100%–140%, works even on pixel-sized themes)
  * Contrast+ & Grayscale modes
  * Highlight Links
  * Text Spacing, Line Height (1.0x–2.2x), and Text Alignment (Auto / Left / Center / Right)
  * Dyslexia Friendly font & spacing
  * Hide Images & Pause Animations
  * Big Cursor & Hover Tooltips
  * Reading Guide (horizontal focus bar)
  * Read Aloud (local browser Text-to-Speech via `speechSynthesis`)
* **Oversized (Large) Widget Toggle:** Visitors can expand the panel for easier reading.
* **Theme WCAG Fixes:** Automatically adds a Skip to Content link, enforces visible `:focus-visible` keyboard outlines, and removes mobile viewport zoom locks (`user-scalable=no`).
* **Multi-Language & RTL:** Auto-detects visitor browser/site language across 14+ languages (English, Deutsch, Français, Español, Italiano, Nederlands, Polski, Português, Română, Čeština, Svenska, Українська, Русский, עברית RTL).

= Cookie Consent (GDPR / ePrivacy / Google Consent Mode v2) =

* **Equal-Prominence Banner:** Accept All, Reject All, and Customize Preferences modal with Necessary, Analytics, and Marketing categories.
* **Flexible Layouts:** Bottom Bar, Floating Box Left, or Floating Box Right, plus a floating revisit-consent button.
* **Google Consent Mode v2 & WP Consent API:** Automatically updates `gtag('consent', 'update', ...)` and `wp_set_consent()`.
* **Automatic Script & Embed Blocker:** Hold third-party scripts matching URL patterns (e.g. `googletagmanager.com`, `connect.facebook.net`, `clarity.ms`) and replace YouTube/Vimeo embeds with a 1-click consent placeholder.
* **Local Consent Logs & Analytics:** View Accept/Reject/Custom percentages in WP Admin and export audit-ready CSV logs anytime.

= Local Site Scanner =

* **On-Demand Homepage Audit:** Detects unblocked third-party trackers/embeds (`GTM`, `GA4`, `Meta Pixel`, `Clarity`, `YouTube`, `Vimeo`, `Google Maps`) and checks basic WCAG health (`<html lang>`, `<h1>` count, images missing `alt` attributes).

= Legal Disclaimer =

* Installing an accessibility or cookie consent plugin helps improve usability and supports compliance workflows, but does not by itself guarantee full legal compliance. Achieving full WCAG or GDPR compliance depends on your site's overall content, third-party services, and configuration.

== External services ==

This plugin connects to an external service only if an administrator voluntarily submits optional deactivation feedback.

* **Service:** QoraCRM Deactivation Feedback API (`https://services.qoracrm.com/api/v1/deactivate`), provided by QoraCRM.
* **Purpose:** Collects optional feedback to help improve the plugin when an administrator deactivates it.
* **What data is sent and when:** Data is sent **only** when an administrator selects a deactivation reason and clicks **Submit & Deactivate** in the Plugins screen (as disclosed in the dialog). The request sends the plugin identifier (`qora-accessibility-cookie`), selected reason, optional comments, site URL (`home_url()`), and plugin version. Clicking **Skip & Deactivate** sends no data. No frontend or visitor data is ever sent to this service.
* **Legal:** [Terms of Service](https://qoracrm.com/terms/) | [Privacy Policy](https://qoracrm.com/privacy-policy/)

== Related Plugins ==

* [QoraCRM – WordPress CRM, Form Builder & Automations](https://qoracrm.com): Build high-converting forms, capture leads into a Kanban CRM, automate follow-ups with a visual workflow builder, and chat with customers across Live Chat, Telegram, WhatsApp, Viber, and Meta Messenger — all inside WordPress.

== Installation ==

**Automatic Installation**

1. Go to **Plugins → Add New** in your WordPress dashboard.
2. Search for **Qora Accessibility & Cookie**, install, and activate.
3. Open **Qora Compliance** in the WordPress admin menu to configure the plugin.

**Manual Installation**

1. Upload the `qora-accessibility-cookie` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open **Qora Compliance** in the WordPress admin menu to configure the plugin.

**Configuration & Usage**

1. **Settings tab:** Enable or disable the Accessibility Widget and Cookie Consent Banner, choose your brand colors, theme mode, language, and banner layout, and add your Accessibility Statement and Privacy/Cookie Policy URLs (or use the one-click **Create Accessibility Statement Page** button).
2. **Script & Embed Blocking:** Under **Auto-Block Script URLs**, list domain patterns (one per line, such as `googletagmanager.com` or `connect.facebook.net`) to hold third-party scripts until visitors grant consent, and enable **Block YouTube/Vimeo Embeds** if needed.
3. **Site Scanner tab:** Select a page and run an on-demand local scan to detect unblocked trackers, embeds, and basic WCAG issues.
4. **Consent Logs tab:** Review anonymized consent statistics and export records as CSV, or clear logs anytime.
5. **Shortcodes & Guide tab:** Copy `[qora_cookie_settings]`, `[qora_cookie_list]`, or `[qora_accessibility_button]` into your pages, widgets, or footer.

== Frequently Asked Questions ==

= Do I need a Qora account or API key to use this plugin? =

No. Qora Accessibility & Cookie runs 100% locally on your WordPress server and in your visitors' browsers. There are no external accounts, no cloud dependencies, and no traffic or pageview limits.

= Are consent logs, site scanning, and multiple languages really free? =

Yes. All features — including the Local Site Scanner, Consent Logs with CSV export, Embed Blocker, Text-to-Speech, Dyslexia support, and 14+ languages — are included in the free plugin.

= Is Qora GDPR and EAA / WCAG compliant? =

Qora is built to support GDPR/ePrivacy requirements (equal-prominence Accept/Reject buttons, granular categories, script/embed blocking before consent, Google Consent Mode v2, anonymized SHA-256 IP consent logs) and WCAG/EAA usability standards. However, full legal compliance depends on your entire website's content and configuration.

= Does this plugin slow down my website or hurt PageSpeed? =

No. The frontend uses lightweight Vanilla JavaScript and CSS with zero jQuery and zero external network requests.

= How do I block third-party scripts until consent? =

Add domain patterns (such as `googletagmanager.com` or `connect.facebook.net`) under **Qora Compliance → Settings → Auto-Block Script URLs**, or add `type="text/plain" data-qora-category="analytics"` (or `marketing`) directly to custom `<script>` tags.

= Does it support RTL languages and European Union languages? =

Yes. It automatically detects visitor language or lets you choose from 14+ languages including English, German, French, Spanish, Italian, Dutch, Polish, Portuguese, Romanian, Czech, Swedish, Ukrainian, Russian, and Hebrew (with full RTL layout support).

= What shortcodes are included? =

* `[qora_cookie_settings]` — Renders a button to reopen cookie preferences (recommended in your footer).
* `[qora_cookie_list]` — Displays a summary table of cookie categories and blocked service patterns.
* `[qora_accessibility_button]` — Renders an inline button to open the Accessibility menu.

== Screenshots ==

1. Accessibility Widget: 14 usability tools, 4 one-click profiles, Large Widget toggle, and Qora styling.
2. GDPR Cookie Consent Banner: Clean bar or floating box layout with equal-prominence Accept, Reject, and Customize controls.
3. Admin Settings: Configure Accessibility, Cookie Consent, blocked script URLs, and brand colors.
4. Local Site Scanner: Detect third-party trackers, embeds, and common WCAG issues on your homepage.
5. Consent Logs & Analytics: Track Accept/Reject rates and export anonymized consent records as CSV.

== Changelog ==

= 1.0.0 =
* Initial release with 14 Accessibility tools, 4 one-click profiles, Oversized Widget, Text-to-Speech, WCAG theme fixes, GDPR Cookie Consent, Script & Embed Blocker, Google Consent Mode v2, WP Consent API, Local Site Scanner, Consent Logs CSV export, and 14+ languages (including RTL and admin translations for ru_RU/uk).
