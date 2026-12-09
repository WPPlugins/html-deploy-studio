=== HTML Deploy Studio ===
Contributors: matbao
Tags: html import, landing page, one-click deploy, no-code, page builder alternative
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One-Click HTML to WordPress Deployment — import an .html/.zip file and turn it into a real, live Landing Page inside WordPress, no coding required.

== Description ==

HTML Deploy Studio lets you import static HTML content (including pages exported as an HTML/.zip package), place images, fonts, and media into WordPress, and publish a brand-new WordPress Page with a single click — no coding required.

= Key features =

* **Deploy Center** — a simple Upload → Analyze & Import Assets → Create New Page → Publish flow, just a few steps.
* **Dashboard** — deploy count, success rate, asset storage usage, and recent activity at a glance.
* **Projects** — manage the list of landing pages/websites you have deployed, organized by project.
* **Deploy History** — keeps a full deployment history with status, timestamps, and detailed logs; supports reviewing/restoring previous versions.
* **Asset Manager** — view the images and fonts that belong to each deployed page.
* **Content Editor** — edit content block by block right on the Live Canvas, no code required.
* Vietnamese admin interface by default, ready to be translated into other languages via translate.wordpress.org.

= Import safety =

The plugin only accepts static HTML markup, images, fonts, and video. HTML and SVG are validated and sanitized in memory before the first write to the plugin's uploads storage, including each entry inside a ZIP. PHP content is rejected before saving; JavaScript, unsafe SVG constructs and script-bearing markup are removed. Individual HTML/SVG files are limited to 5 MB. It restricts which file types can be imported (blocking `.php`/`.htaccess`, etc.), never extracts JavaScript (`.js`, `.mjs`, `.cjs`, `.map`) or `.css` files from a zip (they are skipped and reported), removes `<script>` tags, `<style>` blocks, `<link>` stylesheet tags, inline event handlers, `javascript:` links, and `<iframe>`/`<object>`/`<embed>` elements from imported HTML, sanitizes SVG files, checks the actual extracted size to prevent zip-bomb attacks, scans and blocks hidden PHP code inside HTML files before saving, and only allows users with the `manage_options` capability to use the import/deploy feature. Custom CSS can be added through WordPress's built-in Customizer (**Appearance → Customize → Additional CSS**) or Site Editor. The Import step shows exactly what was removed.

= How pages are stored and displayed =

The plugin never generates or runs PHP code from an uploaded file, and it never writes to your theme, plugin or WordPress core folders. Each deploy stores the page as plain data (a JSON file plus images, fonts and video) in `wp-content/uploads/html-deploy-studio/`. When a visitor opens the page, fixed code that ships with the plugin reads that data, filters the HTML with WordPress core `wp_kses()` using a strict allowlist (no `<script>`, `<style>`, `<iframe>`, `<object>`, `on*` attributes or `javascript:` URLs; inline styles are filtered by core `safecss_filter_attr()`), and escapes every editable value. The plugin does not provide any box for pasting custom CSS, JavaScript or PHP.

== Installation ==

1. Upload the plugin to the `/wp-content/plugins/html-deploy-studio` folder, or install it directly through the WordPress Plugins screen.
2. Activate the plugin through the Plugins menu.
3. Go to the **HTML Deploy Studio → Deploy Center** menu to import your first HTML/zip file.

PHP DOM/XML is needed to safely parse HTML/SVG. PHP ZipArchive is only needed for ZIP import/export; without it the plugin still activates and can import standalone .html/.htm files. Missing optional extensions are explained in an administrator notice and at the affected action, without a fatal error.

== Frequently Asked Questions ==

= Does the plugin modify or affect my existing website? =

No. Every deploy creates a brand-new WordPress Page, completely separate from your site's existing content/design.

= Do I need coding knowledge to use this plugin? =

No. You just need an HTML file (.zip), upload it, and follow the steps in the Deploy Center.

= Will my HTML file be modified? =

The plugin preserves the static HTML content and places images and media into the plugin's own storage folder. For security, JavaScript files, custom CSS files, and embedded style or script tags are stripped on import; use your active WordPress theme or WordPress's built-in Additional CSS (Customizer / Site Editor) for custom styling.

= If I remove the plugin, will my deployed data be lost? =

No. Removing the plugin (Delete) only deletes the plugin's own data (deploy history table, settings, temporary files in the uploads/html-deploy-studio folder) — Pages/Posts that were already deployed remain normal WordPress content and are kept intact.

== External services ==

This plugin can display a Google Maps embed on a deployed page's footer or "Map" content block, but only when the site owner explicitly adds a map block and enters an address during import/editing — it is never loaded automatically.

When that block is displayed to a website visitor, the address text configured by the site owner is sent to Google Maps as a URL query parameter (`https://www.google.com/maps?q=<address>&output=embed`) so Google can render the map iframe. No other data is sent, and nothing is sent if the site owner never adds a map block.

This service is provided by Google LLC: [Terms of Service](https://policies.google.com/terms), [Privacy Policy](https://policies.google.com/privacy).

== Screenshots ==

1. Dashboard — deploy stats, daily chart, recent activity.
2. Deploy Center — Step 1: name your project.
3. Deploy Center — Step 2: upload the HTML/ZIP file.
4. Deploy Center — live preview before deploying.
5. Deploy completed in just a few seconds.
6. Content Editor — edit content visually right on the real live preview, no code required.
7. Asset Manager — view each page's images, fonts, and media files.
8. Deploy History — filter, export to Excel, and track deployment history.

== Changelog ==

= 1.0.1 =
* Fix internal navigation in multi-page HTML/ZIP imports by resolving original HTML filenames to the correct WordPress permalinks, including existing deployed pages without reimporting content.
* Preserve relative URL fields, query strings and fragments without changing external or download links; prevent encoded page_id parameters from overriding plain-permalink destinations.
* Respect password protection when displaying post excerpts.
* Preserve draft/private status when restoring pages and protect active render versions of trashed pages from history deletion.
* Keep intentionally cleared content fields empty and protect active imports inside wrapper directories during temporary-file cleanup.

= 1.0 =
* First public release.

== Upgrade Notice ==

= 1.0.1 =
Important maintenance update: fixes multi-page navigation and verified privacy/data-handling defects. Existing imported content and edits are preserved; no reimport or permalink reset is required when original project records remain available.

= 1.0 =
First public release.
