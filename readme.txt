=== Consently - Cookie Consent & Compliance ===
Contributors: consently, r_mizan
Tags: gdpr, cookie consent, ccpa, privacy, consent management
Requires at least: 5.9
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.14
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

GDPR, CCPA, POPIA & IAB TCF v2.3 compliant cookie consent banner for WordPress. Manage privacy compliance from the Consently dashboard.

== Description ==

Consently is a powerful Consent Management Platform (CMP) that helps you comply with GDPR, CCPA and other US state privacy laws, South Africa's POPIA, ePrivacy, and IAB TCF v2.3 regulations. This plugin connects your WordPress site to your Consently account to display a fully customizable cookie consent banner.

= Key Features =

* **Account Connection** - Link your WordPress site to a Consently account with a single API key
* **Banner Injection** - Injects the Consently consent banner before all other scripts for proper compliance
* **Google Consent Mode v2** - Sets defaults before any Google tag that follow your banner's privacy laws (denied until consent where the law requires it), then updates on consent
* **Cache Plugin Compatibility** - Auto-configures WP Rocket, LiteSpeed, W3 Total Cache, Autoptimize, SG Optimizer, and WP Super Cache
* **WP Consent API Bridge** - Broadcasts consent signals to compatible WordPress plugins
* **Cookie Scanner** - Combines remote browser scan with local WordPress analysis for comprehensive cookie detection
* **Settings** - Local settings plus read-only view of your Consently configuration
* **Diagnostics** - Full system status view for troubleshooting
* **WP Site Health Integration** - Adds Consently checks to WordPress's built-in health tool
* **Multisite Support** - Network activation with per-subsite configuration

= How It Works =

1. Sign up at [consently.net](https://consently.net) and get your API key
2. Install this plugin on your WordPress site
3. Enter your API key and click Connect
4. Your site is automatically registered and the consent banner goes live immediately

== External services ==

This plugin connects to the **Consently** consent management platform ([consently.net](https://consently.net)) to provide its functionality. It is required for the plugin to work, since the consent banner, cookie database, and compliance configuration are managed in your Consently account.

**1. Consently API - api.consently.net**

All API calls are made from the WordPress admin only, and all but the list of privacy laws authenticate with the API key you enter. Almost all are triggered by an explicit action of yours; the one exception is the site address registration described below, which runs automatically when your site address changes. No API calls are made on plugin activation or on front-end page loads.

* `POST /api/wp/connect` - Triggered when you click "Connect". Sends your site URL, site name, WordPress version, and the plugin version to register the site.
* `GET /api/wp/site-config/{site_id}` - Triggered when you connect or refresh configuration, and automatically twice a day (via WP-Cron) while the site is connected, so changes made in your Consently dashboard reach your site. Sends the site ID; retrieves your banner ID, privacy laws, Google Consent Mode defaults and script-blocking configuration. The Consent Mode defaults are saved in your WordPress database so front-end pages can use them without calling the API.
* `GET /api/v1/jurisdictions` - Triggered when the settings page shows your configuration, at most once a day. Sends nothing; retrieves the names of the privacy laws and regions Consently supports.
* `POST /api/wp/domains` - Sends the site ID and your current site address so consent can be recorded from it. Triggered when you click "Sync Now", and automatically (once per change) when your site address differs from the one already registered — for example when you point a custom domain at a site first created on a hosting provider's subdomain.
* `POST /api/v1/scans` - Triggered when you start a cookie scan. Sends the website ID and the page URLs to scan.
* `GET /api/v1/scans/{id}` - Triggered while a scan is running, to poll its status. Sends the scan ID.
* `POST` and `GET /api/v1/websites/{id}/cookies` - Triggered when you sync scan results. Sends and retrieves cookie records (name, domain, category, etc.).

**2. Consently CDN - app.consently.net**

The consent banner JavaScript (`app.consently.net/consently.js`) is loaded on your site's front-end pages so visitors can see and interact with the consent banner. Only your banner ID is passed, via a data attribute on the script tag.

By using this plugin, you agree to Consently's [Terms of Service](https://consently.net/policy/terms) and [Privacy Policy](https://consently.net/policy/privacy).

**Local scanner reference data (not an external service):** The cookie scanner ships a bundled, local data file (`includes/data/tracker-domains.json`) listing known tracker domain names. It is used only to classify scripts and cookies *already present* on your own site, by string matching against those names. The plugin does not contact, load files from, or send data to any of those domains — they are reference data only. `api.consently.net` and `app.consently.net` above are the only external services the plugin actually connects to.

== Installation ==

= From your WordPress dashboard =

1. Go to **Plugins > Add New** and search for "Consently"
2. Click **Install Now**, then **Activate**
3. Go to **Consently** in the admin menu
4. Enter your API key and click **Connect**

Your site is registered automatically and the consent banner goes live immediately - no theme edits or template changes needed.

= Manual installation =

1. Download the plugin ZIP from this page
2. Go to **Plugins > Add New > Upload Plugin**, choose the ZIP, and click **Install Now** (or extract the `consently` folder into `/wp-content/plugins/`)
3. Activate the plugin through the **Plugins** menu
4. Follow steps 3-4 above

= Where do I get an API key? =

Sign up at [consently.net](https://consently.net), then copy the API key from your [Consently Dashboard](https://app.consently.net). Connecting your site starts a 14-day free trial, which includes the consent banner, cookie scanning, and consent recording.

== Frequently Asked Questions ==

= Do I need a Consently account? =

Yes. This plugin connects to the Consently platform where you configure your consent banner, manage cookies, and view consent analytics. Sign up at [consently.net](https://consently.net).

= Is this plugin free? =

Yes. The WordPress plugin is free to install and use. When you connect it to Consently, you'll receive a 14-day free trial with access to features such as the consent banner, cookie scanning, and consent recording. After the trial ends, the plugin remains active, and you can still manage WordPress-related settings, but features like consent recording and requesting new cookie scans require a paid Consently plan. See [consently.net/pricing](https://consently.net/pricing) for details.

= Does it work with caching plugins? =

Yes. The plugin automatically detects and configures exclusion rules for WP Rocket, W3 Total Cache, LiteSpeed Cache, WP Super Cache, Autoptimize, and SG Optimizer. For Kinsta and Cloudflare, manual instructions are provided.

= Is it compatible with Google Consent Mode v2? =

Yes. The plugin injects Google Consent Mode v2 defaults before any other script on the page, then updates consent state when visitors make their choice. The defaults follow the privacy laws and Consent Mode settings of your banner: for example, denied in the EU and South Africa until the visitor agrees, and granted in the US, where the opt-out banner shows. Until the plugin has read your configuration, everything starts denied.

= Does it support WordPress multisite? =

Yes. Network activation makes the plugin available across all sites. Each subsite connects with its own API key and has its own banner, scan results, and consent logs. A network-wide default API key can be set by the super admin.

== Screenshots ==

1. Dashboard - connected state with account details and quick links
2. Cookie Scanner - scan results with plugin findings
3. Settings - local settings and remote configuration view
4. Diagnostics - full system status for troubleshooting

== Changelog ==


= 1.0.14 =
* New: Google Consent Mode defaults now follow your banner's privacy laws and Consent Mode settings, instead of being denied everywhere.
* New: your Consently configuration refreshes automatically twice a day, so dashboard changes reach your site without clicking Sync Now.
* New: the settings page shows your selected privacy laws and geo-targeting regions by name.


= 1.0.13 =
* Fixed: Google Site Kit and other WP Consent API plugins now receive a returning visitor's saved consent on every page load, not only right after they accept.
* Fixed: accepting only some categories in a group (for example Analytics but not Performance) no longer reports the whole group as denied to WP Consent API.


= 1.0.12 =
* "Sync Now" now pulls the latest banner configuration from Consently instead of showing a cached copy
* Compliance Framework is now shown with the same wording as your Consently dashboard


= 1.0.11 =
* Consent now works on custom domains added after you connect. Visitors could previously see the banner but hit an error when accepting or rejecting. The settings page now lists every domain where consent can be recorded, and warns if the address you are viewing is not registered. "Sync Now" now registers your current site address, not just refreshes your configuration.


= 1.0.10 =
* Fixed the consent banner failing to load on sites with Google Consent Mode enabled.

= 1.0.9 =
* Moved the local cookie-scanner tracker-domain reference list from a PHP file into a plain JSON data file, to make clear it is local reference data and not a set of external services.
* Removed Consently's own domains from that scanner reference list.

= 1.0.8 =
* Corrected the Terms of Service and Privacy Policy links in the External Services section.
* Updated plugin contributor metadata.

= 1.0.7 =
* Enqueued the admin bar icon style instead of printing it inline.
* The CDN reachability check now runs only after the site is connected, so no external request is made before setup.

= 1.0.6 =
* Removed the duplicate Plugin URI header (it matched the Author URI).
* Removed an unused languages folder and Domain Path header.

= 1.0.5 =
* Updated plugin header and listing details for the WordPress.org directory.

= 1.0.4 =
* Updated for compatibility with WordPress 7.0.
* Improved code to fully comply with WordPress.org Plugin Directory standards (standard script enqueuing, output escaping, input sanitization, and translator comments).
* Added a GPLv2 license file.

= 1.0.3 =
* Removed the built-in auto-updater; the plugin now receives updates through WordPress.
* The consent banner script is now loaded using WordPress's standard script enqueue system.
* Hardened security: consent cookie data is sanitized field-by-field, and the settings page enforces a proper capability check.
* Scan-related admin notices now appear only on Consently screens instead of on every admin page.
* Improved performance of the network admin page on large multisite networks.
* Tested up to WordPress 6.9.

= 1.0.2 =
* Added the Consently logo to the admin menu and settings header.

= 1.0.1 =
* Fixed an issue with the display of cookie scan results.

= 1.0.0 =
* Initial release.
* Account connection with API key authentication.
* Banner injection with Google Consent Mode v2 defaults.
* Cache plugin compatibility (WP Rocket, LiteSpeed, W3 Total Cache, Autoptimize, SG Optimizer, WP Super Cache).
* WP Consent API bridge with PHP-side and JS-side consent propagation.
* Cookie scanner with local WordPress analysis and remote browser scan.
* Tabbed settings page with local and remote configuration.
* Diagnostics tab with copy-to-clipboard.
* WordPress Site Health integration with six checks.
* Multisite support with a network admin page.

== Upgrade Notice ==


= 1.0.14 =
New: Google Consent Mode defaults now follow your banner's privacy laws and Consent Mode settings, instead of being denied everywhere.


= 1.0.13 =
Fixed: Google Site Kit and other WP Consent API plugins now receive a returning visitor's saved consent on every page load, not only right after they accept.


= 1.0.12 =
"Sync Now" now pulls the latest banner configuration from Consently instead of showing a cached copy


= 1.0.11 =
Consent now works on custom domains added after you connect. Visitors could previously see the banner but hit an error when accepting or rejecting. The settings page now lists every domain where consent can be recorded, and warns if the address you are viewing is not registered. "Sync Now" now registers your current site address, not just refreshes your configuration.


= 1.0.10 =
Fixed the consent banner failing to load on sites with Google Consent Mode enabled.

= 1.0.9 =
Stores the local scanner's tracker-domain reference list as a plain JSON data file.

= 1.0.8 =
Corrects the Terms/Privacy links and contributor metadata flagged in the WordPress.org review.

= 1.0.7 =
Standards fixes from the WordPress.org review: enqueued admin styles and no external request before setup.

= 1.0.6 =
Fixes plugin header issues flagged during WordPress.org review.

= 1.0.5 =
Minor metadata update for the WordPress.org Plugin Directory listing.

= 1.0.4 =
Compatibility and standards-compliance update ahead of the WordPress.org Plugin Directory listing.

= 1.0.3 =
Prepares Consently for the WordPress.org Plugin Directory: removes the built-in updater, switches to standard script enqueuing, and adds security and performance improvements.

= 1.0.2 =
Adds the Consently logo to the admin interface.

= 1.0.1 =
Fixes the display of cookie scan results.

= 1.0.0 =
Initial release of the Consently WordPress plugin.
