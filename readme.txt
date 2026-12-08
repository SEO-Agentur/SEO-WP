=== Cyrus SEO Toolkit ===
Contributors: seooptimierung
Donate link: https://buymeacoffee.com/cyrusbadde
Tags: seo, wpml, polylang, sitemap, schema
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.15.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A slim SEO plugin with full WPML and Polylang support: meta tags, JSON-LD schema, XML sitemaps and crawl control.

== Description ==

Cyrus SEO Toolkit covers the essentials of on-page and technical SEO without a scoring UI, nag screens or external tracking. It works out of the box with sensible defaults, and stays out of the way for any public post type or taxonomy your site adds — nothing here is hardcoded to "post" or "page".

**What it adds beyond meta tags and sitemaps:** 42 structured-data content blocks, a link audit that finds orphan pages, broken links and redirect chains, a bulk editor that shows the title and description each page really outputs, automatic redirects when an address changes, critical CSS generated per theme template, and a Coexistence Mode that runs next to Yoast SEO or Rank Math without duplicate tags.

Built and maintained by [Cyrus Badde](https://seooptimierung.de/seotoolkit/). If it saves you time, you can [buy me a coffee](https://buymeacoffee.com/cyrusbadde) — entirely optional, the plugin stays fully free either way.

**Meta & social:** title/description templates with Yoast/Rank Math/AIOSEO token syntax, robots meta, canonicals, Open Graph, Twitter Cards, live previews.

**Structured data:** one deduplicated JSON-LD graph (WebSite, Organization/Person/LocalBusiness with a type dropdown, WebPage, Article, BreadcrumbList, FAQPage, Product), plus 42 content blocks (FAQ, How-to, Recipe, Event, Job posting, Product, Review, Local business, Holiday rental, Quiz, Q&A page, Paywall and more) to place structured data inside any page.

**Links & images:** breadcrumbs (block, shortcode, template function), internal link suggestions in the editor, automatic 301 redirects and link updates when a page's address changes, and an Image SEO screen that finds images without alt text.

**Sitemaps:** an index plus one readable, renamable sitemap per content type and taxonomy (`sitemap_page.xml`, `sitemap_posts.xml`, `sitemap_products.xml` …), dedicated image, video and news sitemaps, each switchable.

**Crawl control:** robots.txt, llms.txt / llms-full.txt, redirects with a 404 monitor, IndexNow, Google Indexing API (for job and live-stream pages), staging protection.

**Performance & security:** a WordPress Cleanup page for unused core features, critical CSS generated per theme template in your own browser (no outside service), optional combining, minifying and deferring of your own files, a resource-hint scanner, and a Security Headers page (HSTS, CSP, X-Frame-Options, Referrer-Policy, Permissions-Policy, X-Content-Type-Options) with a live check.

**Multilingual:** hreflang for WPML and Polylang, x-default control, optional companion plugin for separate installations.

**Import & admin:** a one-click recommended setup for the settings that are safe on practically every site (with undo), non-destructive import from Yoast SEO, Rank Math and All in One SEO, bulk editor for titles, descriptions and slugs with optional AI suggestions through the AI client built into WordPress, link audit, duplicate checker, role manager, public filters for developers.

== Installation ==

1. Upload the plugin to the `/wp-content/plugins/` directory, or install it through the WordPress plugins screen.
2. Activate the plugin.
3. Open Cyrus SEO Toolkit > Settings. The box at the top of the General tab switches on the recommended settings in one click, or lets you choose them one by one; you can undo it. No configuration is required to start.

== Frequently Asked Questions ==

= Does this replace Yoast SEO, Rank Math or All in One SEO? =

Normally, yes — use the Import screen to bring over your existing titles, descriptions, robots settings, social meta and (Yoast/Rank Math) global settings, then use the "Deactivate now" button that appears after a real import to turn off the previous plugin (it's never deactivated automatically). If you need to keep Yoast or Rank Math active anyway, Settings > General has a Coexistence Mode: Cyrus SEO Toolkit stops printing its own title/meta description/canonical/Open Graph/Twitter Card/schema output entirely (so you never get duplicate tags), and the Bulk Editor reads and writes that plugin's own fields instead of Cyrus SEO Toolkit's. Everything else Cyrus SEO Toolkit does — sitemaps, hreflang, redirects, the 404 monitor, IndexNow, Link Audit, Duplicate Checker, Content Freshness, Role Manager, Performance — keeps working either way, since none of it duplicates what Yoast/Rank Math already do.

= What does the recommended setup change? =

Only settings that are safe on practically every site: this plugin's sitemaps instead of WordPress' own, redirects when a page's address changes, removing unneeded output from the page head (WordPress version, RSD, shortlink and similar), the emoji script, username lookups, and the basic security headers X-Content-Type-Options, Referrer-Policy and X-Frame-Options. Nothing changes until you click, and the previous values are kept for a one-click undo. Settings that can break a layout or a function — combining or deferring files, critical CSS, HSTS, Content-Security-Policy, .htaccess rules, indexing pings — are never part of it.

= How is the critical CSS generated? =

Under Cyrus SEO Toolkit > Critical CSS, one click loads sample pages of your site in a hidden frame in your own browser, at a desktop, tablet and phone width. The plugin finds out which theme template each page uses and keeps the CSS rules the first screen of that template needs. Nothing is sent to an outside service. After a theme update the stored CSS is no longer used until you generate it again. The other stylesheets are only loaded non-blocking on pages that have critical CSS, and only if you switch that on.

= Are redirects imported? =

No. Existing redirect *rules* from another plugin aren't migrated automatically — the import wizard tells you when it found some so you can recreate them by hand. Cyrus SEO Toolkit does have its own Redirects screen (exact-path source → target URL, 301/302/307/410/451) and a 404 monitor for creating new ones going forward.

= Does this work without WPML or Polylang? =

Yes. Every WPML/Polylang-specific feature (hreflang, per-language templates) is a no-op when neither is active — nothing here is a hard dependency.

= Do I need slim-hreflang if I'm already using WPML or Polylang? =

No. slim-hreflang exists for cross-*domain* hreflang (separate WordPress installs, e.g. one per market) — a scenario WPML and Polylang don't cover since they translate within a single install. If you're using WPML or Polylang, Cyrus SEO Toolkit's built-in hreflang support already covers your site; there's nothing more to install.

== External services ==

Cyrus SEO Toolkit integrates with several third-party services. Every one is optional, off by default, and only ever contacted when you explicitly enable and use that specific feature — nothing below runs on its own without your action, with the sole exception of the two "on publish" pings noted, which only fire automatically once you've explicitly turned that toggle on.

**Google Indexing API** — notifies Google when you publish, update or delete content, if enabled under Cyrus SEO Toolkit > Google Indexing API with your own Google Cloud service-account key. Sends the affected page's URL to Google on publish/update/delete. You provide and own the Google Cloud service account; Cyrus SEO Toolkit never proxies this call or adds a markup. [Google APIs Terms of Service](https://developers.google.com/terms), [Google Privacy Policy](https://policies.google.com/privacy).

**IndexNow** (Bing, Yandex, Seznam, Naver) — pings the shared IndexNow endpoint (api.indexnow.org) on publish/update/delete if enabled under Cyrus SEO Toolkit > Instant Indexing, or when you manually submit URLs there. Sends the affected page URL(s) and your site's IndexNow key (auto-generated, or one you choose). [IndexNow protocol & privacy](https://www.indexnow.org/privacy).

**WordPress AI** — the AI actions (title/description suggestions and translations in the Bulk Editor, alt-text suggestions on the Image SEO screen) use only the AI client built into WordPress 7.0 and later, with the provider you connected in WordPress itself (Settings → Connectors). Cyrus SEO Toolkit stores no API key and makes no request to an AI service of its own. A request is made only when you click an AI action; it contains the page URL, your focus keyword and up to roughly 1200 characters of the page's rendered content (for a suggestion), the text to translate, or — for alt text — the image with its title, caption and the title of the page it is used on. Which service receives it is whatever you connected in WordPress, and its terms and privacy policy apply.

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

= 1.15.1 =
* Changed: all critical CSS settings are on the Critical CSS screen, with one save button. The Performance tab only links there.
* Changed: the "AI" menu entry is gone. AI controls in the Bulk Editor appear only when WordPress has an AI provider connected.
* Changed: "Diagnostics" appears in the menu only while something is logged.

= 1.15.0 =
* New: **Routes that stay open** (Cyrus SEO Toolkit > WordPress Cleanup). While "Restrict the REST API to logged-in users" is on, the routes listed here still answer anonymous requests. One route per line; everything below a listed route is covered, matched on whole path segments. Needed for server-to-server callbacks that sign in with a secret of their own rather than a WordPress session — connecting Stripe through WopCart (wopcart/v1/connect) and hreflang sync between sites (slim-hreflang/v1/manifest) both failed silently before, with nothing on the screen to let them through.
* Changed: the help text under "Restrict the REST API to logged-in users" no longer tells you to exempt a route yourself without offering any way to do it.

= 1.14.3 =
* Fixed: the import screen now lists Rank Math whenever it is active or has stored settings, titles, descriptions or term meta. Before, it appeared only if a post had its own Rank Math title.

= 1.14.2 =
* Changed: the staging-site notice appears only on this plugin's own screens.
* Changed: the structured data (JSON-LD) is printed with WordPress' own wp_print_inline_script_tag().

= 1.14.1 =
* Changed: the recommended setup is now one box at the top of Settings > General, with the one-click button, the list to choose from and the undo in the same place. It no longer has its own menu entry or a link in the plugin list.

= 1.14.0 =
* New: **Critical CSS per template** (Cyrus SEO Toolkit > Critical CSS). One click loads sample pages of your site in your own browser, finds out which theme template each one uses, and keeps the CSS rules the first screen needs at desktop and phone width. Nothing is sent to another service. The CSS is placed in the page for every page that uses that template; after a theme update it counts as outdated and is no longer used until you generate it again. Each template can be switched off or deleted, and selectors for menus or sliders can be added to always be included.
* Changed: "Load all other stylesheets non-blocking" now applies only to pages that have critical CSS, so pages without it no longer show unstyled for a moment. The manual critical CSS field became the fallback for templates without generated CSS.
* New: **Recommended setup**: one button switches on the settings that are safe on practically every site (sitemaps, redirects on address changes, removing unneeded WordPress output, basic security headers), or you choose them one by one. Nothing changes until you click; the previous values are kept and can be restored with one click. Settings that can break a site (combining or deferring files, HSTS, CSP, .htaccess rules and others) are deliberately not on the list.

= 1.13.1 =
* Changed: the AI actions now use only the AI client built into WordPress 7.0 and later. The direct connections to outside AI and translation providers, their API-key fields and the code behind them are removed; the plugin no longer stores AI keys and no longer contacts any AI service itself. Keys saved by an earlier version are deleted automatically. The "AI" screen is now a status page.
* Changed: the Bulk Editor's "Translate" action (WPML sites) translates through the same WordPress AI client instead of DeepL.

= 1.13.0 =
* Changed: the plugin is now called **Cyrus SEO Toolkit** (slug `cyrus-seo-toolkit`, text domain, folder and main file match). Settings, content blocks, filters (`seooptimierung/*`) and stored data are unchanged. If the former "Seooptimierung Toolkit" is installed, deactivate it before you activate this one; your settings stay. Do not use "Delete" in the plugins list for the old copy — its uninstaller would remove those settings. Remove the old folder by FTP or in your host's file manager instead.

= 1.12.1 =
* Changed: the combined stylesheet is now written by changing the `<link>` tag WordPress itself builds for the first stylesheet of a group, instead of printing a tag of our own.
* Changed: file locations are worked out from the folders WordPress reports (uploads, content, plugins, themes, the WordPress folder and the folder of the home address) rather than assuming every address maps onto `ABSPATH`; the `.htaccess` is found with `get_home_path()`. This affects the file optimizer, the image sitemap check and the uninstall clean-up.
* Changed: the import wizard never switches off a plugin that is active for a whole multisite network; it points to the Network Admin instead.
* Changed: AJAX handlers verify their nonce before any output buffer is opened, and the buffer is always closed in the same function.
* Changed: the Diagnostics notice appears only on this plugin's own screens, and "Dismiss" is remembered per user until a newer entry is recorded.
* Changed: the plugin package for WordPress.org no longer contains translation files (translate.wordpress.org provides them); the GitHub package still does.

= 1.12.0 =
* New: **/humans.txt** (Settings > Crawl, off by default). You write the text yourself (team, thanks, site notes, in the humanstxt.org format); while the field is empty only a few facts about the site are listed (name, address, language, date of the last update). Names of people are never filled in for you. A real humans.txt file in the web root takes precedence.

Earlier versions are listed in the changelog on GitHub: https://github.com/SEO-Agentur/SEO-WP/blob/main/docs/CHANGELOG-ARCHIVE.md
