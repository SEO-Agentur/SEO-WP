=== Cyrus SEO Toolkit ===
Contributors: seooptimierung
Donate link: https://buymeacoffee.com/cyrusbadde
Tags: seo, wpml, polylang, sitemap, schema
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.18.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Slim SEO plugin: meta tags, JSON-LD schema, XML sitemaps, redirects and technical SEO, with full WPML and Polylang support.

== Description ==

Cyrus SEO Toolkit covers on-page and technical SEO without a scoring UI, nag screens or external tracking. It works out of the box with sensible defaults and covers any public post type or taxonomy your site adds — nothing here is hardcoded to "post" or "page".

**Highlights:** 42 structured-data content blocks, redirects with a 404 monitor and link updates, a link audit that finds orphan pages and broken links, a bulk editor that shows the title and description each page really outputs, critical CSS generated per theme template, and a Coexistence Mode that runs next to Yoast SEO or Rank Math without duplicate tags.

Built and maintained by [Cyrus Badde](https://seooptimierung.de/seotoolkit/). If it saves you time, you can [buy me a coffee](https://buymeacoffee.com/cyrusbadde) — entirely optional, the plugin stays fully free either way.

**Meta & social**

* Title and description templates with Yoast/Rank Math/AIOSEO token syntax
* Robots meta and canonicals, with noindex per content type and taxonomy
* Open Graph and Twitter Cards with live previews
* A warning while the home page has no title or description of its own

**Structured data**

* One deduplicated JSON-LD graph: WebSite, Organization, Person or LocalBusiness, WebPage, Article, BreadcrumbList, FAQPage, Product
* Profile addresses, founder and public contact details for your organization or business
* 42 content blocks, among them FAQ, How-to, Recipe, Event, Job posting, Product, Review, Local business, Holiday rental, Quiz, Q&A page and Paywall

**Redirects and links**

* 301, 302, 307, 410 and 451 redirects, with regular expressions and CSV import and export
* 404 monitor
* Automatic 301 redirects and link updates when a page's address changes
* Links in pages and menus that still point at a redirected address can be pointed at the final one
* Link audit for orphan pages, broken links and redirect chains, on demand or on a schedule
* Internal link suggestions in the editor, breadcrumbs as block, shortcode or template function

**Sitemaps and crawling**

* A sitemap index plus one readable, renamable sitemap per content type and taxonomy, with image, video and news sitemaps
* robots.txt rules, blocking of known AI training crawlers, llms.txt, llms-full.txt and humans.txt
* IndexNow and the Google Indexing API (for job and live-stream pages)
* Verification codes for Google, Bing, Pinterest, Yandex, Ahrefs and others
* Staging protection

**Performance, server and security**

* WordPress Cleanup: switch off unused core features, generator tags and load on the database and admin
* Critical CSS generated per theme template in your own browser, without an outside service
* Optional combining, minifying and deferring of your own files, and a resource-hint scanner
* HTTPS, www and trailing-slash rules, plus compression, browser caching and hotlink protection through .htaccess
* Security headers (HSTS, CSP, X-Frame-Options, Referrer-Policy, Permissions-Policy, X-Content-Type-Options) with a live check

**Multilingual:** hreflang for WPML and Polylang, in the page and in the XML sitemaps, with x-default control.

**Editing, import and admin**

* One-click recommended setup for settings that are safe on practically every site, with undo
* Non-destructive import from Yoast SEO, Rank Math and All in One SEO
* Bulk editor for titles, descriptions and slugs, with optional AI suggestions through the AI client built into WordPress
* Image SEO screen for images without alt text
* Duplicate title and description checker, list of content that has not been updated for a long time
* Role manager and public filters for developers
* Optional access for AI assistants through the WordPress Abilities API, off by default

== Installation ==

1. Upload the plugin to the `/wp-content/plugins/` directory, or install it through the WordPress plugins screen.
2. Activate the plugin.
3. Open Cyrus SEO Toolkit > Settings. The box at the top of the General tab switches on the recommended settings in one click, or lets you choose them one by one; you can undo it. No configuration is required to start.

== Frequently Asked Questions ==

= Does this replace Yoast SEO, Rank Math or All in One SEO? =

You choose. The Import screen brings over titles, descriptions, focus keywords, robots settings, social meta and (Yoast/Rank Math) global settings; redirects are not imported. After the import you decide: replace the other plugin (it is switched off, never automatically) or run alongside it. Alongside, Cyrus SEO Toolkit prints no title, meta description, canonical, Open Graph, Twitter Card or schema tags of its own, and the Bulk Editor edits the other plugin's fields. The choice can be changed later under Settings > General. Everything else Cyrus SEO Toolkit does — sitemaps, hreflang, redirects, the 404 monitor, IndexNow, Link Audit, Duplicate Checker, Content Freshness, Role Manager, Performance — keeps working either way, since none of it duplicates what Yoast/Rank Math already do.

= What does the recommended setup change? =

Only settings that are safe on practically every site: this plugin's sitemaps instead of WordPress' own, redirects when a page's address changes, removing unneeded output from the page head (WordPress version, RSD, shortlink and similar), the emoji script, username lookups, and the basic security headers X-Content-Type-Options, Referrer-Policy and X-Frame-Options. Nothing changes until you click, and the previous values are kept for a one-click undo. Settings that can break a layout or a function — combining or deferring files, critical CSS, HSTS, Content-Security-Policy, .htaccess rules, indexing pings — are never part of it.

= How is the critical CSS generated? =

Under Cyrus SEO Toolkit > Critical CSS, one click loads sample pages of your site in a hidden frame in your own browser, at a desktop, tablet and phone width. The plugin finds out which theme template each page uses and keeps the CSS rules the first screen of that template needs. Nothing is sent to an outside service. After a theme update the stored CSS is no longer used until you generate it again. The other stylesheets are only loaded non-blocking on pages that have critical CSS, and only if you switch that on.

= Are redirects imported? =

No. Existing redirect *rules* from another plugin aren't migrated automatically — the import wizard tells you when it found some so you can recreate them by hand. Cyrus SEO Toolkit does have its own Redirects screen (exact-path source → target URL, 301/302/307/410/451) and a 404 monitor for creating new ones going forward.

= Can an AI assistant work with Cyrus SEO Toolkit? =

Yes, if you allow it. Under Settings > Crawl two switches, both off by default, let an AI assistant connected to WordPress (for example through the MCP Adapter plugin) read titles, descriptions, redirects, 404 pages, the link audit and images without alt text, and, with the second switch, change titles, descriptions, noindex, redirects and alt text. Each action checks the permissions of the signed-in user. Settings, .htaccess, headers, roles and the import cannot be reached this way. It needs WordPress 6.9 or later.

= Does this work without WPML or Polylang? =

Yes. Every WPML/Polylang-specific feature (hreflang, per-language templates) is a no-op when neither is active — nothing here is a hard dependency.

== External services ==

Cyrus SEO Toolkit integrates with several third-party services. Every one is optional, off by default, and only ever contacted when you explicitly enable and use that specific feature — nothing below runs on its own without your action, with the sole exception of the two "on publish" pings noted, which only fire automatically once you've explicitly turned that toggle on.

**Google Indexing API** — notifies Google when you publish, update or delete content, if enabled under Cyrus SEO Toolkit > Google Indexing API with your own Google Cloud service-account key. Sends the affected page's URL to Google on publish/update/delete. You provide and own the Google Cloud service account; Cyrus SEO Toolkit never proxies this call or adds a markup. [Google APIs Terms of Service](https://developers.google.com/terms), [Google Privacy Policy](https://policies.google.com/privacy).

**IndexNow** (Bing, Yandex, Seznam, Naver) — pings the shared IndexNow endpoint (api.indexnow.org) on publish/update/delete if enabled under Cyrus SEO Toolkit > Instant Indexing, or when you manually submit URLs there. Sends the affected page URL(s) and your site's IndexNow key (auto-generated, or one you choose). [IndexNow protocol & privacy](https://www.indexnow.org/privacy).

**WordPress AI** — the AI actions (title/description suggestions and translations in the Bulk Editor, alt-text suggestions on the Image SEO screen) use only the AI client built into WordPress 7.0 and later, with the provider you connected in WordPress itself (Settings → Connectors). Cyrus SEO Toolkit stores no API key and makes no request to an AI service of its own. A request is made only when you click an AI action; it contains the page URL, your focus keyword and up to roughly 1200 characters of the page's rendered content (for a suggestion), the text to translate, or — for alt text — the image with its title, caption and the title of the page it is used on. Which service receives it is whatever you connected in WordPress, and its terms and privacy policy apply.

**AI assistants (Abilities API)** — off by default, switched on under Cyrus SEO Toolkit > Settings > Crawl. The plugin itself contacts no outside service. When you connect an assistant to WordPress (for example with the MCP Adapter plugin), what it reads or asks for is sent to the AI service you chose there, and that service's terms and privacy policy apply.

**Resource Hint Scanner** — contacted only when you click "Scan site for suggestions" under Settings > Performance. Fetches your *own* site's pages (the home page and the newest post of a few content types) and your *own* stylesheets — never a third-party URL — to detect which external origins they load scripts, styles, fonts, images and media from. The result is a list of suggested lines you may choose to add to your own settings — nothing is applied automatically and nothing is sent anywhere else.

== Screenshots ==

1. Settings with the recommended setup box on the General tab.
2. Bulk Editor: slug, title, description, canonical and robots of many pages in one table.
3. Critical CSS, generated per theme template in your own browser.
4. XML sitemaps: switch each one on or off and choose its file name.
5. Redirects, with CSV import and export.
6. Image SEO: find images without alt text and fix them.
7. Instant Indexing with IndexNow.
8. Crawl settings: indexing status, robots.txt rules and llms.txt.
9. Security headers, each one switched on individually.

== Changelog ==

= 1.18.0 =
* New: AI assistants can read SEO data of the site and, with a second switch, change titles, descriptions, noindex, redirects and alt text (Settings > Crawl, WordPress 6.9+). Both switches are off by default. It uses the WordPress Abilities API, so it works with the MCP Adapter plugin.

= 1.17.0 =
* New: noindex per content type and taxonomy (Content Types tab).
* New: profile addresses, founder and public contact details for the site's structured data.
* New: a warning while the home page has no title or meta description of its own.
* New: a switch that removes the generator tags of plugins and themes (WordPress 6.9+).
* New: the recommended setup no longer ticks security headers that are already sent, and names an active performance plugin.
* Changed: the Security Headers screen no longer has its own "Apply to .htaccess" button; the rules for static files are written from the Server tab together with the other .htaccess rules.
* New: the Redirects screen lists links in pages and menus that still point at a redirected address and points them at the final one (permanent redirects to pages on the same site only).
* New: translation files for Albanian, Belarusian, Bengali, Bosnian, Bulgarian, Chinese (simplified and traditional), Czech, Estonian, Filipino, Finnish, Greek, Hebrew, Hungarian, Indonesian, Japanese, Korean, Latvian, Lithuanian, Malay, Punjabi, Portuguese (Portugal), Romanian, Thai, Turkish, Urdu and Vietnamese, machine-made and not yet reviewed by native speakers.
* Changed: new installations start without the Google News, tag and post format sitemaps; existing sites keep theirs and see them as suggestions.

= 1.16.2 =
* Fixed: the block editor sidebar showed the old name and stayed in English; it now says Cyrus SEO Toolkit and is translated.
* Changed: Dutch (Belgium) follows the locale glossary.

= 1.16.1 =
* New: translation files for Arabic, Danish, Dutch, French, Hindi, Italian, Norwegian (Bokmål), Polish, Portuguese (Brazil), Russian, Serbian, Spanish, Swedish and Ukrainian, next to German. They are machine-made and not yet reviewed by native speakers; the WordPress.org package gets its languages from translate.wordpress.org.

= 1.16.0 =
* New: after an import you choose whether this plugin replaces Yoast SEO or Rank Math or runs alongside it.
* Changed: invoices, quotes, orders and similar content types start switched off in sitemaps, llms.txt and IndexNow.
* Fixed: placeholders from Rank Math and Yoast (current year, focus keyword, primary category and more) are filled in instead of being printed; unknown ones are removed. The focus keyword and primary category are imported.
* Fixed: %category% works on posts, and placeholders work in Open Graph and Twitter titles.
* Changed: checkbox labels appear once.

= 1.15.2 =
* Changed: the menu has a fixed order: Settings, the entries that open a settings tab in the same order as the tabs, then the tools grouped by task.

= 1.15.1 =
* Changed: all critical CSS settings are on the Critical CSS screen, with one save button. The Performance tab only links there.
* Changed: the "AI" menu entry is gone. AI controls in the Bulk Editor appear only when WordPress has an AI provider connected.
* Changed: "Diagnostics" appears in the menu only while something is logged.

= 1.15.0 =
* New: **Routes that stay open** (Cyrus SEO Toolkit > WordPress Cleanup). While "Restrict the REST API to logged-in users" is on, the routes listed here still answer anonymous requests. One route per line; everything below a listed route is covered, matched on whole path segments. Needed for server-to-server callbacks that sign in with a secret of their own rather than a WordPress session — connecting Stripe through WopCart (wopcart/v1/connect), for example, failed silently before, with nothing on the screen to let it through.
* Changed: the help text under "Restrict the REST API to logged-in users" no longer tells you to exempt a route yourself without offering any way to do it.

= 1.14.3 =
* Fixed: the import screen now lists Rank Math whenever it is active or has stored settings, titles, descriptions or term meta. Before, it appeared only if a post had its own Rank Math title.

= 1.14.2 =
* Changed: the staging-site notice appears only on this plugin's own screens.
* Changed: the structured data (JSON-LD) is printed with WordPress' own wp_print_inline_script_tag().

= 1.14.1 =
* Changed: the recommended setup is now one box at the top of Settings > General, with the one-click button, the list to choose from and the undo in the same place. It no longer has its own menu entry or a link in the plugin list.

Earlier versions are listed in the changelog on GitHub: https://github.com/SEO-Agentur/SEO-WP/blob/main/docs/CHANGELOG-ARCHIVE.md
