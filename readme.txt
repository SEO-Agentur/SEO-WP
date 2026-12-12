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

Cyrus SEO Toolkit covers on-page and technical SEO without a scoring UI, nag screens or external tracking. It works out of the box with sensible defaults and covers any public post type or taxonomy your site adds — nothing here is hardcoded to "post" or "page". It is free, GPL-licensed, needs no account, and every feature that could change how your site looks or behaves is off until you switch it on.

Built and maintained by [Cyrus Badde](https://seooptimierung.de/seotoolkit/). If it saves you time, you can [buy me a coffee](https://buymeacoffee.com/cyrusbadde) — entirely optional, the plugin stays fully free either way.

= Meta tags and social =

* Title and meta description templates for every content type, every taxonomy and the home page, with the placeholder syntax of Yoast SEO, Rank Math and All in One SEO (`%title%`, `%sitename%`, `%sep%`, `%excerpt%`, `%category%`, `%date%`, `%page%`, `%year%` and more).
* A box under every post, page and custom post type, and on every term, with three tabs: General (title, description, focus keyword, canonical, robots), Social (Open Graph and Twitter Card title, description and image) and Schema (structured-data type, FAQ questions, product details). The same title and description fields are in the block editor sidebar.
* Live previews of the search result and the social share card, and a length indicator that turns red when a title or description gets too long or too short.
* Robots meta per page (noindex, nofollow, noarchive, nosnippet, noimageindex), noindex per content type and taxonomy, and noindex per author.
* Self-referencing canonical addresses that are correct on paginated pages and with WPML or Polylang, and an optional canonical override per page.
* Open Graph and Twitter Cards with one shared image fallback: the image of the page, then the featured image, the site logo and the site icon.
* A warning in the admin while the home page has no title or description of its own.

= Structured data =

* One deduplicated JSON-LD graph per page: WebSite, Organization, Person or LocalBusiness, WebPage, Article, BreadcrumbList, FAQPage and Product (with WooCommerce).
* Your identity: name, profile addresses (sameAs), founder, public email and telephone. For a local business also the business type (every Schema.org subtype), address, coordinates, telephone, price range and opening hours.
* The schema type of a page or term can be overridden; any Schema.org type name is accepted.
* Product details WooCommerce has no field for (brand, GTIN, MPN, price valid until), and star ratings taken from WooCommerce reviews.
* 42 content blocks for the block editor, each with visible content and matching markup: FAQ, How-to, Recipe, Event, Job posting, Course, Software, Video, Product, Review, Book, Movie, Person, Organization, Local business, Service, Place, Podcast episode, Dataset, Q&A page, Fact check, Property listing, Vehicle, Learning resource, Music album, Item list, Licensable image, Forum post, Holiday rental, Quiz, Math solver, Profile page, Estimated salary, Product with variants, Subscription content (paywall), Menu, TV series, Trip, Sports event, Certificate and award, Scientific article, and Law. Several blocks can sit on one page. A shortcode, `[seooptimierung_schema]`, is the fallback.
* Breadcrumbs as a block, as the shortcode `[seooptimierung_breadcrumbs]` or as the template function `seooptimierung_breadcrumbs()`, with the same trail in the BreadcrumbList markup.

= XML sitemaps =

* A sitemap index (`index_sitemap.xml`, also reachable as `sitemap.xml`) and one readable sitemap per content type and taxonomy (`sitemap_page.xml`, `sitemap_posts.xml`, `sitemap_category.xml`, `sitemap_products.xml` …), generated on the fly and cached, no files in your web folder.
* Dedicated image, video and Google News sitemaps. Images and videos are read from the rendered page, so pages built with page builders are covered. A video is only listed with a real thumbnail.
* Every sitemap can be switched off and renamed. Pages, content types and terms set to noindex are left out. hreflang alternates in the sitemap entries for WPML and Polylang, optional. WordPress' own sitemap can be switched off.

= Redirects, 404s and links =

* Redirects with the status codes 301, 302, 307, 410 and 451, for an exact path or a regular expression with `$1`, `$2` in the target. CSV import and export. Unsafe patterns are refused, and a pattern that keeps failing is switched off by itself.
* A 404 monitor that records addresses that were not found, with hits, last visit and referrer, and turns one into a redirect with one click.
* When the address of a published page changes, the old address is redirected with a 301 and links in content and menus are updated, without redirect chains. Both can be switched off.
* The Redirects screen finds links in pages and menus that still point at a redirected address, and links with or without the trailing slash that WordPress redirects, and points them at the final address.
* A link audit that finds pages nothing links to, broken links and redirect chains in content, templates, menus and widgets. It runs in the background, can be started by hand or run daily, weekly or monthly, and keeps going after you close the tab.
* Internal link suggestions in the block editor.
* An Image SEO screen that lists images without alt text, lets you fix or mark them as decorative in place, and can fill the alt text when an image is uploaded.

= Crawling and indexing =

* An editable robots.txt, with a switch that blocks known AI training crawlers.
* `llms.txt` and `llms-full.txt` (links with descriptions, optionally with the page text), each with your own extra text, and an optional `humans.txt`.
* IndexNow (Bing, Yandex, Seznam, Naver) when you publish, change or delete content, the required key file served by the plugin itself, a history of submissions and a "submit everything" button.
* The Google Indexing API, with your own Google Cloud service account, for the pages Google supports it for (job postings and live streams).
* Verification codes for Google Search Console, Bing, Pinterest, Yandex, Baidu, Facebook, Ahrefs, Naver and Seznam, plus a field for other meta tags.
* Staging protection: the site is recognised as a test site and can be set to noindex with one click.
* Options for author archives, date archives and attachment pages.

= Speed =

* Critical CSS, generated for each theme template in your own browser from sample pages of your site, at desktop, tablet and phone width. Nothing goes to an outside service. The other stylesheets can then load without blocking.
* Optional combining, minifying and deferring of your own CSS and JavaScript files, with exclusion lists, and a scanner that suggests preconnect, dns-prefetch and preload lines (resource hints).
* WordPress Cleanup: switches for things most sites never use, each with a note on when it is still needed — generator tags (also those of plugins and themes), RSD, wlwmanifest, shortlink, feed and REST discovery links, emojis, embeds, Dashicons for visitors, block-library and global styles, jQuery Migrate, `?ver=` on assets, XML-RPC, application passwords, username lookups, a neutral login error, comments, feeds, self-pingbacks, post revisions, autosave, Heartbeat, dashboard boxes, Google Maps scripts and WooCommerce scripts outside the shop pages, and a limit for the REST API with a list of routes that stay open.

= Server and security =

* Redirect HTTP to HTTPS, with or without www, force or remove the trailing slash, collapse double slashes, send CORS and allow WebP, AVIF, WOFF and JSON uploads, all in PHP and on any server.
* For Apache and LiteSpeed, a reviewable block for `.htaccess` with gzip, Brotli, browser caching, hotlink protection and no directory listing, written with one click and removable again.
* Security headers, each on its own switch: X-Content-Type-Options, Referrer-Policy, X-Frame-Options, Permissions-Policy, HSTS (with includeSubDomains and preload) and Content-Security-Policy, also as report-only. A live check shows which headers really arrive, also for static files.

= Multilingual =

* hreflang for WPML and Polylang, in the page and in the sitemaps, with x-default control and only for translations that really exist. Title and description templates can be translated per language with WPML String Translation.

= Import and coexistence =

* A guided, non-destructive import from Yoast SEO, Rank Math and All in One SEO (titles, descriptions, focus keywords, robots, social data, terms and, for Yoast and Rank Math, global settings), with a dry run and live progress. You can import again at any time; fields you have set are never overwritten.
* After the import you choose: replace the other plugin, or run alongside it. In coexistence mode the other plugin keeps printing title, description, canonical, Open Graph and schema, and this plugin does everything else without duplicates.
* One-click recommended setup for the settings that are safe on practically every site, with undo.

= Editing and teamwork =

* A bulk editor for titles, descriptions, slugs, canonical and robots of many pages in one table, showing what each page really outputs. Optional AI suggestions and translations through the AI client built into WordPress 7.0 and later, only when you click.
* A duplicate checker (same title or description on several pages) and a content freshness report (nothing updated for 3 to 36 months).
* A role manager that decides which roles may use which part of the plugin.
* A diagnostics page that appears when something went wrong during an import or a check.

= For AI assistants =

* Optional and off by default: through the WordPress Abilities API (WordPress 6.9 and later) an assistant that you connect to WordPress, for example with the MCP Adapter plugin, can read titles, descriptions, redirects, 404 pages, the link audit and images without alt text. With a second switch it can change titles, descriptions, noindex, redirects and alt text. Every action checks the permissions of the signed-in user.

= For developers =

* Filters for the final title, description, canonical, Open Graph tags, the JSON-LD graph, excluded sitemap entries and hreflang alternates, none of them attached by default. Details are in the plugin's source repository.

== Installation ==

= Install and first steps =

1. Upload the plugin to `/wp-content/plugins/`, or install it from the Plugins screen, and activate it. It needs WordPress 6.4 and PHP 8.1.
2. Open Cyrus SEO Toolkit > Settings. The box at the top of the General tab switches on the recommended settings in one click, or lets you pick them one by one, and you can undo it. No configuration is required to start.
3. Coming from Yoast SEO, Rank Math or All in One SEO? Open Cyrus SEO Toolkit > Import, run a dry run, then import. Afterwards choose whether this plugin replaces the other one or runs alongside it. Redirects of the other plugin are not imported: export them there and add them under Redirects.
4. Submit the sitemap index (`/index_sitemap.xml`) in Google Search Console and Bing Webmaster Tools.

All settings below can be changed at any time. Nothing is switched on that changes how your site looks, apart from titles, meta tags and sitemaps. Fields left empty fall back to the default named here.

= Settings > General =

* **Leave title/meta output to** — "Cyrus SEO Toolkit itself" (default), or Yoast SEO or Rank Math to run alongside one of them (coexistence mode).
* **Separator** — the character for `%sep%` (default "-").
* **Home title template** and **Home description template** — for the front page. Default title: `%sitename%`.
* **Site represents** — an organization (default), a person or a local business. This sets the main entity of the structured data.
* **Organization/person/business name** — defaults to the site title.
* **Profile addresses** — one address per line (LinkedIn, Google Business Profile, Wikipedia …), written as `sameAs`.
* **Founder**, **Public contact email**, **Public contact telephone** — written into the structured data. Only fill in what is public anyway.
* **Twitter/X @handle** for the site and the default handle for authors.
* **Breadcrumbs** — label of the first crumb (default: the site name), separator, whether posts and products show their category, and whether the current page is a link.
* **Local business details** — business type, street address, city, state/region, postal code, country (two-letter code such as DE, CH, US), telephone, price range, latitude, longitude and opening hours. Used only when "Site represents" is a local business.

= Settings > Content Types =

* An overview table lists every title and description template.
* For each public content type and each taxonomy: **title template**, **description template**, and **Keep out of search results (noindex) and out of the sitemap**. The default for pages is the page title, the separator and the site name, with the excerpt as the description; terms get the term name and the site name, and the home page the site name. Invoices, orders and similar content types start switched off in the sitemaps.
* Templates accept the placeholders `%title%`, `%sitename%`, `%sep%`, `%excerpt%`, `%category%`, `%date%`, `%modified%`, `%page%`, `%year%`, `%author%`, `%tags%`, `%focuskw%`, `%primary_category%`, `%sitedesc%` and more. Unknown ones are removed.

= Settings > Sitemaps =

* **Disable WordPress core's own sitemap** — recommended, so there is one sitemap.
* **Include hreflang alternates in sitemaps** — with WPML or Polylang.
* **Image sitemap**, **video sitemap** and **Google News sitemap** — switch each one on or off.
* A list with every sitemap: an on/off switch and an editable file name. A sitemap of a content type that is set to noindex is not listed.

= Settings > Crawl =

* **Noindex this entire site** — the staging override. It beats every other robots setting on every page. Switch it off before you go live.
* **Custom robots.txt rules** — added to the generated file.
* **Block known AI training crawlers** — adds rules for crawlers such as GPTBot, CCBot, Google-Extended and PerplexityBot. robots.txt is a request; crawlers can ignore it.
* **Enable /llms.txt** (default on), **Enable /llms-full.txt** (default off) and the extra text for each. **Enable /humans.txt** with its text.
* **When a published page's address changes, redirect the old address (301)** and **change links to the old address** — both on by default.
* **Disable author archives**, **Disable date archives**, **Attachment pages** (redirect to the parent post by default, keep with noindex, or leave to WordPress).
* **AI assistants** — two switches, both off by default (see "For AI assistants" above).
* **x-default hreflang** — which address is the fallback for visitors whose language is not offered (WPML or Polylang needed).
* IndexNow and the Google Indexing API have their own screens, see below.

= Settings > Webmaster Verification =

One field per service (Google Search Console, Bing, Pinterest, Yandex, Baidu, Facebook/Meta, Ahrefs, Naver, Seznam). Paste the code or the whole meta tag the service shows you. A further field takes other meta tags, for example for affiliate networks. Only plain meta tags are kept.

= Settings > Performance =

* **Combine and minify stylesheets and scripts** — combine CSS, minify CSS, combine JavaScript, minify JavaScript, load with `defer`, load independent scripts with `async`. All off by default. Each of the two lists, **Never touch these stylesheets** and **Never touch these scripts**, takes one entry per line: a handle or a part of a file address. Switch one option on at a time and check the site. A button clears the cache.
* **Resource hints** — one per line, for example `preconnect https://fonts.googleapis.com`. The button **Scan site for suggestions** reads your home page and a few sample pages and lists the outside addresses they load; you pick what to add. Nothing is added automatically.
* Critical CSS has its own screen.

= Settings > WordPress Cleanup =

Every switch is off by default and has a note on when the feature is still needed. Groups: page source (generator, RSD, wlwmanifest, shortlink, neighbouring posts, feed and REST discovery links, X-Pingback), scripts and styles (emojis, embeds, Dashicons, block-library CSS, global styles, jQuery Migrate, `?ver=`, Google Maps), features (XML-RPC, self-pingbacks, feeds, REST API for logged-in users only with a list of routes that stay open, application passwords, username lookups, a neutral login error), comments (switch off, show author names as plain text), database and admin load (post revisions to keep, autosave interval, Heartbeat, dashboard boxes) and WooCommerce (cart fragments, scripts only on shop pages). Leave a number field empty to keep the WordPress default.

= Settings > Security Headers =

Each header has a switch and, where it makes sense, a value: X-Content-Type-Options (nosniff), Referrer-Policy (default strict-origin-when-cross-origin), X-Frame-Options (SAMEORIGIN or DENY), Permissions-Policy (default switches off geolocation, camera and microphone), Strict-Transport-Security (max-age, includeSubDomains, preload — only over HTTPS) and Content-Security-Policy (public pages only; starts in report-only mode, which blocks nothing). **Also send the headers with static files** writes the headers for CSS, JavaScript, images and fonts through `.htaccess` (a block for nginx is shown). **Check headers now** requests your home page and shows what really arrives. Test HSTS and Content-Security-Policy before you rely on them.

= Settings > Server =

* **Redirect HTTP to HTTPS**, **WWW ↔ non-WWW** (leave, add www or remove it), **Trailing slash** (leave, force or remove), **Collapse duplicate slashes** — all in PHP, off by default.
* **Send Access-Control-Allow-Origin (CORS)** with the **Allowed origin**; with the field empty no header is sent.
* **Allow uploading WebP, AVIF, WOFF/WOFF2 and JSON files.**
* **Gzip**, **Brotli**, **Browser caching**, **Hotlink protection**, **Disable directory browsing** — these need web-server configuration. Tick them, save, check the preview and press **Apply to .htaccess** (Apache and LiteSpeed). The block sits between its own markers, and applying with all of these unticked removes it again. On nginx the rules are shown for you to copy into the server configuration.

= Other screens =

* **Critical CSS** — **Generate critical CSS for all templates** loads sample pages in a hidden frame in your browser. Per template you can switch it off or on, generate it again or delete it. **Load all other stylesheets non-blocking** applies only to pages that have critical CSS; check menus and sliders afterwards. **Always include** takes one CSS selector per line (for example `.site-header`) for elements a script shows late. **Hand-written fallback** is used for templates without generated CSS. After a theme change the stored CSS is not used until you generate it again.
* **Redirects** — source path (or a regular expression), target URL, status code (301, 302, 307, 410, 451) and active. CSV import and export. **Check links now** finds links that still go through a redirect; **Update links** rewrites them (make a backup first).
* **404 Monitor** — **Create redirect** or **Dismiss** per address; **Clear log**.
* **Instant Indexing** — **Automatically ping IndexNow on publish, update and delete**, an optional API key (16 to 64 hexadecimal characters; empty means one is generated), a box for single addresses, **Index everything** for chosen content types and taxonomies, and the history.
* **Google Indexing API** — enable, paste the JSON key of your service account (it is never shown again), choose the content types, and keep **Only submit pages that contain a job posting or a live stream** ticked unless you know better.
* **Image SEO** — filters for images that miss alt text, are decorative or all. Options: fill the alt text on upload from the file name, and show the image title as alt text on the site for images with no alt attribute.
* **Link Audit** — **Automatic background check**: only when started by hand (default), daily, weekly or monthly.
* **Bulk Editor** — slug, title, description, canonical and noindex of many pages, with the value each page really outputs next to the field. AI buttons appear when WordPress has an AI provider connected.
* **Duplicate Checker**, **Content Freshness** (threshold 3, 6, 12, 24 or 36 months), **Diagnostics**.
* **Role Manager** — a table of roles and areas (settings, SEO fields, bulk editor, import, diagnostics, redirects, 404 monitor, duplicates, link audit, freshness). Administrators always keep access. Until you save changes, nothing about your roles changes.
* **Import** — **Dry run (preview only)**, then **Import now**.

= In the editor =

The box under the content has three tabs. **General**: SEO title, meta description, optional focus keyword (a hint for AI suggestions, not a score), canonical URL, and robots (noindex, nofollow, noarchive, nosnippet, noimageindex). **Social**: Open Graph and Twitter title, description and image address. **Schema**: the schema type (empty means Article or WebPage), questions and answers for a FAQ, and, on products, brand, GTIN, MPN and price valid until. Empty fields use the templates from Content Types. Terms have the same fields, and author profiles have a noindex option.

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
