=== Digigyan SEO Toolkit ===
Contributors: vishaldmexpert
Tags: seo, schema, bulk-edit, meta, alt-text
Requires at least: 5.6
Tested up to: 7.3
Stable tag: 2.0.0
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bulk-edit meta titles, alt text, links, H1s, schema, and run find & replace via CSV. Optimize blog posts from DOCX suggestion docs. Works with Yoast, Rank Math, AIOSEO, SEOPress, and more.

== Description ==

**Digigyan SEO Toolkit** gives you eleven SEO and content tools under one tabbed admin page. No more editing posts one by one — upload a CSV or DOCX and let the plugin do the heavy lifting.

= SEO Meta Importer =
Bulk-update the SEO **meta title** and **meta description** for any public URL on your site: pages, posts, category and tag pages, custom taxonomies, custom post types, and the static front page.

Writes to whichever SEO plugin is active — **Yoast SEO, Rank Math, All in One SEO, SEOPress, SmartCrawl, The SEO Framework, and BeyondSEO** are all supported.

**CSV columns:** URL, Meta Title, Meta Description

= Image Alt Text Importer =
Bulk-set image ALT text across your entire site. Updates the **Media Library** alt field and the `alt` attribute on matching `<img>` tags in your page and post content.

* If an image already has alt text, it is **replaced**.
* Size variants like `-1024x768` or `-scaled` are automatically matched to the same image.

**CSV columns:** Image URL, Alt Text

= Link Replace =
Replace or remove links across your site from a CSV. Works on regular post/page content, **Elementor** templates, and **WordPress menus**.

* Replace a broken URL with a new one.
* Remove a link entirely (keep the visible text, or replace the href with `#`).
* Fix links on a single page or **site-wide** in one pass.

**CSV columns:** Page URL, Broken Link, New Link (or "Remove")

= Anchor Text Fixer =
Fix a specific link by matching **both** its anchor text and current URL, then update the anchor text, the URL, or both — changing only that exact link. Works across Gutenberg, the Classic Editor, and Elementor page data.

* Blank *New* columns are left unchanged.
* A *New Hyperlink* starting with "Remove" removes the link and keeps the visible text.
* Links matching more than once are flagged for manual review instead of being changed blindly.

**CSV columns:** Page URL, Current Anchor Text, Current Hyperlink, New Anchor Text, New Hyperlink

= H1 Fixer =
Fix the two most common H1 audit warnings (multiple H1s and missing H1s) across posts, pages, and Elementor content in one upload. Convert extra H1s to H2 or paragraph, add a missing H1, rename an H1, or promote an H2 to H1. Existing classes and inline styles are preserved.

**CSV columns:** Page URL, Action (fix-multiple / to-paragraph / add-h1 / rename-h1 / promote-to-h1), H1 Text, Find Text / Convert To

= Find & Replace =
Search for any text, HTML fragment, or anchor link in your content and replace it site-wide from one CSV, XLSX, or DOCX. Works in the Classic editor, Gutenberg, and Elementor, and can add, remove, or repoint links (including hyperlinks inside a Word document).

**CSV / XLSX / DOCX columns:** URL, Find Text, Replace With, Old URL, New URL, Anchor Text, Case Sensitive (last four optional)

= Canonical =
Bulk-set or clear the canonical URL for any post or page from a CSV. Writes to your active SEO plugin: **Yoast, Rank Math, All in One SEO, or SEOPress**.

**CSV columns:** URL, Canonical URL

= Schema =
Bulk-add JSON-LD schema markup by uploading a DOCX or CSV. The schema is stored per page and injected into the page `<head>` automatically, without affecting schema added by Yoast, Rank Math, or your theme.

**CSV columns:** URL, Schema JSON (or a DOCX with a Page URL line followed by a JSON-LD script block)

= Media Replace =
Swap one Media Library image for another across your **entire database** without re-uploading anything. Updates featured images, WooCommerce product galleries, Elementor image widgets, post content, all post meta, and wp_options — including dynamically generated srcset size variants, because it swaps the attachment ID reference, not just the URL string.

* **Replace image sources to clear up space** — swap the attachment ID everywhere it is referenced; the old file can then be safely deleted.
* **Preview mode (dry run)** — find all references and generate the report without saving any changes to the database.
* **Serialized data handled automatically** — post meta stored as serialized PHP (theme mods, widget data, builder settings) is updated safely.
* **Database-wide coverage** — post content, all post meta, Elementor templates (including header/footer), and wp_options are covered in one run.

**CSV columns:** Old Image URL, New Image URL

= Performance =
Reduce the CSS and JS warnings flagged by SE Ranking and Semrush. Generate **browser-caching** and **GZIP/Brotli** `.htaccess` rules you can copy or apply in one click, and defer non-critical JavaScript. Every optimization can be toggled off to restore the previous state.

= Blog Optimization =
Apply a full set of on-page SEO changes to any post directly from a **Blog Optimization Suggestion** `.docx` file prepared in the standard format. Upload one document or many at once; the plugin shows a per-document preview table of every planned change before anything is saved. Tick the actions you want and click **Apply Selected Documents**.

**What is automated:**
* Set post category and add tags
* Update SEO meta title and description (Yoast, Rank Math, AIOSEO)
* Rename the H1 heading (in Gutenberg content, Elementor data, or post title)
* Insert internal links using tolerant text matching
* Update image alt text (featured image and content images)
* Sideload a new image from a URL or an embedded image in the DOCX and insert it at the specified location
* Insert a CTA button at a named location
* Insert a contact form shortcode (auto-detected from the contact page, or supply `Form Shortcode:` in the document)
* Add or replace JSON-LD structured data (BlogPosting, FAQPage, etc.)

A downloadable CSV report is generated after each run. For posts not yet published, upload a companion content `.docx` alongside the suggestion document.

= General Features =
* The CSV/DOCX tools run batched inside wp-admin with **pause/resume** support — safe for large sites and shared hosting.
* **Downloadable CSV reports** after each run.
* Sample CSV/DOCX download button on each tab.
* Works with Yoast, Rank Math, All in One SEO, SEOPress, SmartCrawl, and The SEO Framework where relevant.
* No external API calls; everything runs locally on your server.

== Installation ==

1. Upload the `digigyan-seo-toolkit` folder to the `/wp-content/plugins/` directory, or install directly through the WordPress plugin screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Digigyan SEO Toolkit** in the left admin menu.
4. Choose a tab (SEO Meta, Alt Text, Link Replace, Anchor Text, H1 Fixer, Find & Replace, Canonical, Schema, Media Replace, Performance, or Blog Optimization), download its sample file, fill it in, and upload. (Performance has no upload -- just toggles.)

== Frequently Asked Questions ==

= Which SEO plugins are supported by the SEO Meta tab? =
Yoast SEO, Rank Math, All in One SEO, SEOPress, SmartCrawl, and The SEO Framework. If none are active, the plugin writes to standard WordPress post meta as a fallback.

= Will it overwrite existing alt text or meta that I've already set? =
Yes — if a value exists it will be replaced. Filter out rows you want to skip before uploading.

= Is it safe to use on a large site? =
Yes. Processing is batched (5 rows per batch by default) with pause/resume support. Safe on shared hosting with restrictive PHP timeouts.

= Does it work with Elementor? =
Yes. The Alt Text and Link Replace tools handle Elementor page data, header/footer, and global widget templates.

= Does it add any output to the public site? =
The plugin uses a lightweight front-end output buffer to enforce alt text on themes that hardcode alt="" instead of reading the Media Library alt field. No markup or scripts are added — only existing alt="" attributes are patched with the correct value from the database.

= Does the Media Replace tab work with WooCommerce product galleries? =
Yes. It swaps the attachment ID in both _thumbnail_id (featured image) and _product_image_gallery (WooCommerce gallery), so all size variants and srcset values update automatically without re-uploading.

== Screenshots ==

1. SEO Meta tab — upload a CSV to bulk-update meta titles and descriptions.
2. Alt Text tab — bulk-set image alt attributes across the whole site.
3. Link Replace tab — replace or remove broken links via CSV, site-wide or per page.

== Changelog ==

= 2.0.0 =
* Fix: Find & Replace now correctly handles plain-text find strings (shortcodes, bare text) that contain no HTML. Previously, the format-preservation regex path used an unset backreference when no bold/italic wrapper was found in the content, causing `preg_replace_callback` to silently return NULL and skip every row.

= 1.9.9 =
* Fix: Removed Elementor text-editor widget scanning from the `fix-multiple` walker — scanning large widget content with a regex caused PHP timeouts (HTTP 500) on complex Elementor pages even when no H1 was present. Post-content and Elementor heading-widget matching are unaffected.

= 1.9.8 =
* Fix: H1 Fixer `fix-multiple` action now matches by specific H1 text (column 3) in `post_content` — previously a text-matched H1 that was the only/first heading on a page was left unchanged. Elementor heading widgets already supported text matching from v1.9.7.

= 1.9.7 =
* Fix: H1 Fixer `fix-multiple` action now supports Elementor heading widgets when a specific H1 Text is provided in column 3. The heading widget is matched by its stripped title text and its `header_size` is changed to `h2` or `p` as specified. Previously all Elementor rows skipped with "heading pattern not found".

= 1.9.6 =
* Fix: Find & Replace now correctly updates Elementor heading widget titles. Previously, the plugin searched for the full rendered `<h1 class="elementor-heading-title ...">` HTML which is never stored in `_elementor_data` — causing all heading rows to skip. The handler now does a structured two-pass search: first it walks the decoded JSON and replaces only within heading widgets' `settings.title` fields (preventing body-text spillover); if no heading match is found, it falls back to the existing raw JSON string replacement for other widget types.

= 1.9.5 =
* Fix: Anchor Text Fixer no longer duplicates the first character and leaves a trailing character when the anchor text is wrapped in HTML tags such as `<b>` or `<strong>` (e.g. `<a href="..."><b>Potholes</b></a>`). The previous regex excluded characters immediately adjacent to tag boundaries, so "othole" was replaced while 'P' and 's' remained, producing "Ppothole repairs". The replacement now pads the inner content to uniformly match every text node regardless of surrounding tags.

= 1.9.4 =
* Fix: Anchor Text Fixer now correctly finds and updates links inside Elementor pages. Previously, the tool updated `post_content` (which Elementor ignores) but left `_elementor_data` unchanged, so the live page showed no change. The Elementor handler now JSON-decodes the meta value, walks the structure, applies the replacement on the actual HTML strings inside widget settings, and re-encodes. Links inside any Elementor widget (text editor, accordion, etc.) are now properly updated.

= 1.9.3 =
* Fix: "Network error" in all bulk tools when the job finishes on a site with an active cache plugin (WP Fastest Cache, WP Rocket, W3 Total Cache, LiteSpeed Cache, Autoptimize, WP Super Cache). Cache plugin code that printed debug output or PHP notices during cache-clearing caused the AJAX JSON response to be corrupted. The cache-clearing function now runs inside an output buffer and swallows any exception, so stray output is always discarded before the JSON is sent.

= 1.9.2 =
* Fix: Media Replace now finds and replaces images stored in Elementor sections even when the stored URL is a size variant (e.g. -scaled) or the image was inserted by ID. Added filename-stem search and attachment-ID search as fallbacks; ID swap now runs for all replace actions regardless of URL match.

= 1.9.1 =
* Updated: Tested up to WordPress 7.2.

= 1.9.0 =
* New: Blog Optimization tab -- upload one or more Blog Optimization Suggestion DOCX files; the plugin parses each document, shows a per-document preview of every planned change with per-action checkboxes, and applies the selected actions sequentially. Automates category/tag assignment, SEO meta title and description, H1 rename, internal link insertion, image alt text, new image sideload and placement, CTA button insertion, contact form shortcode insertion, and JSON-LD schema. A downloadable CSV report is generated after each run. Supports Yoast, Rank Math, AIOSEO, Elementor, and standard Gutenberg/classic post content.

= 1.8.6 =
* Fix: Link Fixer now correctly finds and replaces links stored in Elementor data with percent-encoded characters (e.g. %20 for a space) in the URL. Previously, Elementor's storage of such URLs as literal characters (a space instead of %20) caused the site-wide batch to skip those links even though the rendered page showed the encoded form. URL comparison, the Elementor meta LIKE query, and the raw-string replacement patterns now all normalize percent-encoded forms so they match their decoded equivalents.

= 1.8.5 =
* Fix: Find & Replace DOCX importer now correctly reads hyperlinks from DOCX files whose relationship IDs are alphanumeric (e.g. "rIdqvwoi9dy5q9foejkftc9j") instead of the numeric-only format (rId1, rId2). Previously these hyperlinks were silently dropped during import, causing the Find and Replace columns to appear as identical plain text and the row to be skipped with "Find and Replace produce identical text".

= 1.8.4 =
* Fix: Link Fixer now replaces URLs with multiple trailing slashes (e.g. "//") stored in Elementor data, by allowing the trailing-slash trail to match zero-or-more slashes instead of zero-or-one.
* Fix: Sample DOCX for Find & Replace now renders hyperlinks as visually blue and underlined in Word, matching how they will appear on the page.

= 1.8.3 =
* Fix: Link Fixer now correctly finds and replaces links stored as root-relative paths (e.g. "/tax-services/page") when the user supplies a full URL as the search target. Previously, root-relative hrefs in page content and Elementor data were silently skipped.

= 1.8.2 =
* Improvement: Performance tab now shows a bold warning at the top advising users to enable one option at a time and test the site after each change.

= 1.8.1 =
* Improvement: Link Fixer (site-wide mode) now batches all consecutive sitewide CSV rows into a single post scan instead of re-scanning all posts once per row. A CSV with 10 sitewide rules now requires 1 pass through all posts instead of 10, cutting processing time proportionally.

= 1.8.0 =
* New: Performance tab — CSS Minification. Minifies CSS files served from this site on first request and caches the result in `wp-content/cache/seobulkkit-min/`. Skips external stylesheets, already-minified `.min.css` files, and any handle or URL keyword listed in the exclusion field. Falls back to the original file if minification produces no size reduction or encounters an error.
* New: Performance tab — JavaScript Minification. Minifies JS files served from this site on first request using the same cache mechanism. Block comments are removed and horizontal whitespace is compressed; single-line `//` comments and variable names are intentionally left untouched so no JS logic can break. Falls back to the original on any error.
* New: Performance tab — Flush Minification Cache button. One click deletes all cached minified files so the next page load regenerates them from the latest source.
* New: Uninstall now removes the `wp-content/cache/seobulkkit-min/` cache directory automatically.

= 1.7.11 =
* Fix: Schema injection — `wp_unslash()` was incorrectly called on already-clean JSON from `get_post_meta()` in the `wp_head` replacement path. This stripped backslashes from the JSON, corrupting schema values that contained quoted strings (e.g. `"name": "O\"Brien"`). The footer path was unaffected; now both paths are consistent.
* Fix: Schema injection — when our plugin replaced another plugin's JSON-LD block in `<head>`, the same schema type was also output in `<footer>` by our footer handler, creating a duplicate `<script type="application/ld+json">` block. The footer handler now skips `@type` values that were already placed in `<head>`.
* Fix: Schema injection — `$our_map[ $d['@type'] ]` now guards with `is_string( $d['@type'] )` to match the existing guard on the matching side, preventing a PHP warning when a stored schema carries an array `@type`.
* Fix: Defer JS — changed the already-deferred check from `strpos( $tag, 'defer' )` to `preg_match( '/\bdefer\b/', $tag )` so a script whose URL contains the substring "defer" (e.g. `/defer-load.js`) is not incorrectly skipped.

= 1.7.10 =
* Fix: GZIP compression `.htaccess` block now wraps the `Header append Vary User-Agent` directive inside `<IfModule mod_headers.c>`. Previously that line was guarded only by `<IfModule mod_deflate.c>`, causing an `Invalid command 'Header'` Apache 500 error on servers where `mod_deflate` is loaded but `mod_headers` is not.

= 1.7.9 =
* Fix: Schema injection no longer crashes on pages whose JSON-LD already contains an array `@type` (e.g. `["FAQPage","WebPage"]`). PHP 8 threw a TypeError when the array was used as an array key in `isset()`; a type guard now skips array `@type` values gracefully.

= 1.7.8 =
* Fix: Progress bar now advances smoothly during multi-batch sitewide operations (Link Replace, Media Replace, Find & Replace link-mode and text-mode). Each AJAX call blends the current chunk offset into the overall percent so the bar moves continuously instead of jumping at the end of each CSV row.
* Fix: Find & Replace sitewide text mode now also replaces matches in post titles. Previously post titles were silently skipped; they are now queried and updated in the same batched pass as post content and Elementor data.

= 1.7.7 =
* Fix: Link Replace site-wide scope now processes post content and Elementor data in batches of 50 posts per AJAX call instead of all matching posts in a single call. Progress is shown live in the console; menus, post meta, and wp_options run on the final batch where they complete quickly.
* Fix: Media Replace now processes post content and Elementor data in batches of 50 posts per AJAX call for the same reason. Post meta and wp_options still run on the final batch. Both fixes prevent timeout on large sites (100+ matching posts).

= 1.7.6 =
* Fix: Find & Replace site-wide (`*`) text mode now processes posts in batches of 50 per AJAX call instead of all posts in a single call. Large sites with hundreds of matching posts (such as a site-wide word substitution across 388+ posts) no longer time out mid-run; the live console shows progress as each chunk completes.

= 1.7.5 =
* New: Find & Replace now searches and replaces text in post meta fields (ACF text, textarea, WYSIWYG, and other custom fields) in addition to post content and Elementor data. Serialized values are skipped automatically. Works for both per-URL and site-wide (`*`) runs.

= 1.7.4 =
* Fix: H1 Fixer AJAX handler now requests 256MB memory headroom before processing Elementor JSON, preventing HTTP 500 errors on servers with low default memory limits.
* Fix: Schema tab now detects missing ZipArchive extension and hides the DOCX upload option, showing a clear inline message to use CSV or XLSX instead.

= 1.7.3 =
* Fix: Find & Replace now skips URL fields in Elementor JSON (`url`, `link`, `href`, `src`, etc.) so text replacement never overwrites stored permalink values. Use Link Replace for URL changes.
* Fix: Find & Replace in post_content now operates only on text nodes, never inside HTML tag attributes (href, src, data-*, etc.), preventing accidental URL corruption in regular page content.

= 1.7.2 =
* New: Find & Replace now supports URL = `*` for site-wide replacement across all posts, pages, and Elementor Library templates (global headers, footers, section templates) in one CSV row.

= 1.7.1 =
* Fix: Canonical tab now includes a "Download sample CSV" button in the how-it-works panel.

= 1.7.0 =
* New: Media Replace tab — swap one Media Library image for another across the entire database via CSV. Swaps attachment ID references in featured images (_thumbnail_id) and WooCommerce product galleries (_product_image_gallery), replaces URL strings in post content, Elementor data, all post meta, and wp_options. Includes preview/dry-run mode and a downloadable per-image report.

= 1.6.34 =
* Fix: Link Replace now correctly matches and replaces Elementor links. The PCRE pattern used `#` as its delimiter, but the optional URL-fragment trail `(?:#...)` also contained a literal `#` which PCRE misread as the end of the pattern, causing a PREG_INTERNAL_ERROR on every call and silently skipping all replacements. Changed the delimiter to `~`, which never appears in this context.

= 1.6.33 =
* Fix: Link Replace site-wide Elementor search now finds links stored as absolute URLs even when the source URL entered is a relative path. Elementor encodes all forward slashes as \/ in its stored JSON, so a LIKE seed of "domain.com/path" never matched "domain.com\/path". The fix uses just the URL path (/path) as the LIKE seed so the query finds the post, then passes the full absolute URL to the replacement step which correctly matches the quote-boundary pattern "https:\/\/domain.com\/path\/".

= 1.6.32 =
* Fix: Link Replace now works when the Source URL in the CSV is a root-relative path (e.g. /body-massage/). Previously, page builders and WordPress store links as absolute URLs internally, so the quote-boundary match inside raw_swap never found the URL. Root-relative paths are now resolved to absolute using home_url() before searching, matching how the data is actually stored.

= 1.6.31 =
* Fix: Link Replace site-wide Elementor and menu search now works for relative URLs (e.g. /body-massage/). Previously the domain-extraction step produced an empty string for relative URLs, causing both searches to exit immediately without querying the database.
* Fix: After loading a CSV, the scope radio (Entire site / Only the page) and remove-mode radio now restore to the values that were selected when the file was loaded, instead of always defaulting to "Only the page".

= 1.6.30 =
* New: Schema meta box on post/page/product edit screens — lists all stored schema types for the post with View JSON (expands pretty-printed JSON inline) and Remove (deletes that type via AJAX, no page reload). Useful for inspecting and correcting schema per-post without running the batch.

= 1.6.29 =
* Fix: Schema JSON-LD is now always output via wp_footer instead of wp_head to guarantee it reaches the page. Previously the wp_footer fallback exited early if the wp_head hook had already set an internal flag, but that flag was set even when the wp_head echo was swallowed by an outer output buffer (page builder, caching plugin, or theme). Moving output to footer removes that dependency entirely.

= 1.6.28 =
* Fix: Schema output buffer drain now closes all nested ob levels back to the baseline instead of only the top one — if a caching or optimization plugin (Autoptimize, WP Rocket HTML optimizer, etc.) opens its own ob_start() inside wp_head after ours, the single ob_get_clean() closed only their buffer and left ours orphaned, causing all captured head content including schema to be discarded.
* Fix: Added data-cfasync="false" to schema JSON-LD script tags so Cloudflare Rocket Loader does not defer or transform them.
* Fix: Added wp_footer fallback — if the wp_head buffer mechanism still fails for any reason, schema is read fresh from the database and output in the footer (Google reads JSON-LD from any position in the document).

= 1.6.27 =
* Fix: Added wp_footer fallback for schema JSON-LD output — if the wp_head output buffer is disrupted by another plugin, schema is read fresh from the database and output in the footer, which Google reads equally well.

= 1.6.26 =
* Fix: Schema JSON-LD now outputs on sites where another plugin ends the WordPress output buffer between wp_head priority 0 and 99999 — the JSON-LD append step is now independent of the ob_start capture so it always fires.

= 1.6.25 =
* Fix: Schema JSON-LD now outputs correctly on WooCommerce and Elementor sites where the WordPress loop has not started when wp_head fires — replaced get_the_ID() with get_queried_object_id() so the schema post meta is always read from the correct post.
* Improvement: Live console log (Find & Replace, Canonical, Schema tabs) stays visible after a batch run completes instead of auto-reloading the page, so you can read per-row results without downloading the report CSV. A Reload page button is shown when the run is done.

= 1.6.24 =
* Fix: Multi-occurrence replacements now process highest occurrence first so each sequential DB save does not shift the remaining occurrence indices, causing later rows to target the wrong slot.

= 1.6.23 =
* Fix: Positional replacement for CSV/XLSX now correctly writes the occurrence index to column 8 — a sparse-array bug caused fputcsv to write it as column 4 instead, making the batch processor read 0 (replace all) and ignore the intended per-occurrence targeting.

= 1.6.22 =
* Fix: Positional (per-occurrence) replacement now works for CSV and XLSX uploads too, not only DOCX. When the same Find text appears in multiple rows for the same page URL, each row replaces its own occurrence in order instead of all occurrences at once.

= 1.6.21 =
* Fix: Find & Replace DOCX files where the same Find text appears multiple times on one page (e.g. carousel slides with identical placeholder text) — each repeated row now replaces only its own occurrence instead of all occurrences at once, so each slide gets its unique replacement text.

= 1.6.20 =
* Fix: URL resolver now also tries get_page_by_path() with the full hierarchical path across all post types (handles child pages and CPTs with parent-slug rewrite prefixes), plus a last-resort slug search across all non-internal post types regardless of public registration.
* Fix: Find & Replace now works on taxonomy term archive pages — when a URL resolves to a taxonomy term, the tool reads and updates the term description instead of reporting not found.

= 1.6.19 =
* Fix: URL resolver now includes custom post types registered with publicly_queryable => true (not just public => true) — CPTs that are accessible on the frontend but hidden from admin menus/searches are now resolved correctly in all tools (Find & Replace, Link Replace, SEO Meta, etc.).

= 1.6.18 =
* Fix: Find & Replace DOCX parser now correctly reads page URL section headers that are formatted as Word hyperlinks (URL text wrapped in a clickable link) — previously these were converted to HTML anchor tags by the XML reader and the bare-URL detection never matched them, causing "file appears to be empty" on interlinking-suggestion documents.

= 1.6.17 =
* Fix: Find & Replace DOCX parser now correctly advances to each new page URL section — previously the URL was not updated between sections when the last mode was "Replace With", causing all rows to be processed against only the first page URL.

= 1.6.16 =
* Fix: Find & Replace DOCX parser now recognises a bare URL on its own line (no "URL:" label) as the page URL — interlinking-suggestion documents that list the target page URL as a plain heading before each Find/Replace block now import correctly.

= 1.6.15 =
* Fix: BeyondSEO SEO title and description now read correctly from the rankingcoach_metatags custom table — old values no longer show as empty in the report (BeyondSEO's hook does not fire in AJAX context, so now read via direct DB query).
* Fix: BeyondSEO SEO title, description, and keywords now save correctly — replaced raw INSERT...ON DUPLICATE KEY UPDATE SQL with reliable SELECT + wpdb::update/insert calls.

= 1.6.14 =
* New: BeyondSEO (by rankingCoach) support added to SEO Meta, Canonical URL, and Noindex/Sitemap tools — title and description are written to BeyondSEO's custom database table (rankingcoach_metatags), canonical URL and noindex/sitemap-exclude flags are written to the matching BeyondSEO post meta keys. Custom post types (commercial, services, etc.) are supported automatically.

= 1.6.13 =
* Fix: Link Replace sitewide mode now works correctly when the Source URL column is left blank in the CSV — previously a blank Source URL caused every row to be silently skipped with "Missing page URL or broken link" before the search ran, so no URLs were ever replaced in sitewide runs with a blank Source URL column.

= 1.6.12 =
* Fix: Link Replace now also replaces URLs stored in shortcode attributes (e.g. link="...url...") and other non-HTML quote-delimited occurrences in post content — previously only standard HTML <a href> anchors were matched, so URLs inside third-party booking or catalog shortcodes were silently skipped and reported as "not found".

= 1.6.11 =
* Fix: Alt text now appears correctly on the front-end even when a theme (such as GrandTour) builds img tags manually and hardcodes alt="" instead of reading the Media Library alt field. A lightweight output buffer patches alt="" to the correct value from _wp_attachment_image_alt at render time.

= 1.6.10 =
* Fix: Copy log button now works correctly on all tabs — the console ID was being placed inside a double-quoted HTML attribute without escaping, causing an "Unexpected end of input" JavaScript error on click.
* Fix: Alt text Elementor update now skips saving if JSON re-encoding fails, preventing accidental data corruption on large pages.

= 1.6.9 =
* Fix: Report download filenames now match the tab names exactly: Alt_Text_Update_Status, Canonical_Update_Status, Schema_Update_Status, H1_Fix_Status.
* Fix: Suppressed a false-positive PHPCS SlowDBQuery warning on the Link Replace batch update query (meta_value is the SET column, not a WHERE filter).
* Fix: Link Replace site-wide search now excludes the plugin's own stored options (seobulkkit_%) so it can never overwrite its own job data.

= 1.6.8 =
* Fix: Link Replace now also swaps the Elementor attachment ID (`"id"` field) when replacing an image URL — Elementor uses the ID (not the URL) to render images, so without this fix the old image kept showing even though the URL was updated in the database.

= 1.6.7 =
* Improved: Link Replace now also searches and replaces URLs in `wp_options` (theme mods, widget data, and plugin settings) when running site-wide.
* Improved: Link Replace now swaps the featured image (`_thumbnail_id`) when both the old and new URLs resolve to Media Library attachments — covers any image, not just featured images.
* Updated: Link Replace sample CSV now uses clearer column names: Source URL, Current URL, Need to Replace With — with an image URL example row included.
* Fixed: Performance tab description no longer mentions CSS/JS minification (removed in v1.6.5).

= 1.6.6 =
* Added: Review nudge notice shown to admins after 1 day — links to the WordPress.org review page and is permanently dismissible.
* Improved: Link Replace tab (formerly Link Fixer) now also searches and replaces URLs stored in post meta, covering Divi, Beaver Builder, WPBakery, ACF, featured images, and any other builder or custom field.
* Renamed: "Link Fixer" tab renamed to "Link Replace" to better reflect what it does.

= 1.6.5 =
* Removed: CSS/JS file-based minification feature (wrote .css/.js files to uploads, which is not permitted by the WordPress Plugin Directory guidelines). Browser caching and GZIP .htaccess rules and JS defer are unaffected.

= 1.6.4 =
* Fix: JSON-LD `</script>` escaping is now case-insensitive (`preg_replace` with the `i` flag) so mixed-case variants such as `</SCRIPT>` can no longer break out of the JSON-LD block; the previous `str_replace` chain was also double-escaping already-escaped sequences.

= 1.6.3 =
* Renamed: Plugin is now **Digigyan SEO Toolkit** (previously Bulk SEO Toolkit) — all internal slugs, upload paths, and text domains updated accordingly.
* Improvement: Admin CSS and JavaScript are now properly enqueued via the `admin_enqueue_scripts` hook using `wp_register_style` / `wp_add_inline_style` and `wp_register_script` / `wp_add_inline_script`, replacing the previous inline `<style>` / `<script>` output.
* Improvement: Find & Replace, Canonical, and Schema batch scripts now pass their nonce and AJAX URL through `wp_localize_script` instead of inline JS variables.
* Fix: Removed the `upgrader_package_options` filter that was no longer needed.
* Fix: JSON-LD output now escapes `</script>` sequences inside the schema JSON to prevent HTML parser breakout.
* Fix: Admin path resolution now uses `WP_CONTENT_DIR` + `content_url()` for reliable URL-to-filesystem mapping instead of `ABSPATH`.
* Fix: Copy Log button now checks `window.isSecureContext === true` (strict boolean) before attempting the Clipboard API — previously `!== false` passed `undefined` as truthy on some environments, causing a silent failure on non-HTTPS admin URLs.

= 1.6.2 =
* Fix: Schema JSON validation was rejecting otherwise-correct JSON-LD pasted from a DOCX because Word commonly stores indentation/spacing as non-breaking spaces (U+00A0) rather than plain spaces — valid to the eye, but not valid JSON whitespace per RFC 8259, so json_decode() reported "Syntax error" even on visually-correct JSON. The extracted JSON is now normalized (NBSP and several other invisible Unicode space variants converted to plain ASCII space/newline) before validation.

= 1.6.1 =
* Fix: Find & Replace reported "Updated" for a row even when Find and Replace were identical text (a common no-op row, or one whose only real difference was a hyperlink that didn't survive DOCX import) — str_replace()'s match count was being treated as a real-change count. The report/console now correctly show "No changes: Find and Replace produce identical text — nothing to update" instead of a false "Updated", and the Elementor path no longer writes to the database when nothing actually changed.
* Added: DOCX import now preserves bold/italic per Word run (not just hyperlinks), and Find & Replace uses it to decide formatting intent — if a suggestion doesn't mention formatting, any existing <strong>/<em> wrapping the matched live text is preserved around the replacement; if the doc explicitly shows Find as bold and Replace as not (or vice versa), that explicit change is applied instead.

= 1.6.0 =
* Added: real "Download sample DOCX" buttons for Find & Replace and Schema (the two tools that accept DOCX), generated on the fly in the exact format their parsers expect — including worked examples of adding, removing, and repointing a Word hyperlink for Find & Replace, since that can't be shown in a CSV. Schema also gained a "Download sample CSV" button it was previously missing entirely.
* Fix: Schema's DOCX "Page URL"/"URL"/"Page" line detection had the same single-character-separator limitation as Find & Replace — hardened to accept colon, hyphen, en dash, or em dash in any combination.

= 1.5.9 =
* Fix: the DOCX "Page URL:"/"Find With:"/"Replace With:" label parser required an exact colon separator, so real-world docs broke it two different ways — "Page URL: - https://..." (colon plus a dash before the value corrupted the captured URL/text with a leading "- ") and "URL – https://..." (an en dash instead of a colon meant the label was never recognized at all, so nothing parsed). The separator is now tolerant of a colon, hyphen, en dash, or em dash in any combination, so both styles parse correctly.

= 1.5.8 =
* Improved: the "Yoast SEO scores cleared" notice after a SEO Meta run previously only said scores would update "the next time each post is opened in the editor" — requiring opening every post individually. It now links directly to Yoast's own SEO → Tools page, where the "SEO data" section's "Start SEO data optimization" button recalculates every post's score server-side in one click, without opening them one by one. (Rank Math already had this same direct link; Yoast was missing it.)

= 1.5.7 =
* Fix: the "Copy log" button previously showed "Copied!" even when the copy silently failed (e.g. non-HTTPS admin, an unfocused document, or an older browser blocking the Clipboard API), since the fallback path didn't check whether document.execCommand("copy") actually succeeded. It now verifies success, and if programmatic copy truly isn't possible, highlights the console text and shows "Selected — press Ctrl+C" so you can still copy it manually instead of the button doing nothing.

= 1.5.6 =
* Fix: SEO Meta's column auto-detection now recognizes "keyphrase" as a synonym for "keyword" (Yoast's own UI calls this field "Focus keyphrase," not "Focus keyword") — files using that header were previously rejected with "no column header containing title/desc/keyword." Also, when a file has both a "before" column (Current/Existing/Old Focus Keyphrase) and a "target" column (Recommended/New/Suggested), the target column is now always the one written — the before column is explicitly excluded, matching the same rule already used for Title/Description columns.

= 1.5.5 =
* Fix: SEO Meta, Alt Text, Link Replace, Anchor Text Fixer, and H1 Fixer all accept .xlsx server-side (in addition to .csv) but their file picker only allowed selecting .csv and the button said "Load CSV". The file input now allows .xlsx too, and the button reads "Load File" on every tab (matching Schema, which already accepted CSV/XLSX/DOCX).

= 1.5.4 =
* Fix: Alt Text previously reported "Not found" for any row where nothing changed, even when the Media Library attachment was found successfully but its alt text already matched the CSV's target value (e.g. set correctly by a prior run). It now distinguishes that case — reported as "Already up to date" / skipped — from a genuine no-match, so an existing, correctly-tagged image no longer looks like a matching failure.

= 1.5.3 =
* Fix: Alt Text's Media Library lookup (seobulkkit_alt_find_attachment_id_by_url) previously stripped "-scaled" from the search filename and required an exact tail match, so it missed images where WordPress's own big-image auto-scaling made "-scaled" a permanent part of the primary attached file's path (not just a resized derivative). The lookup now matches on filename stem + extension with the suffix optional either way, so these rows are found correctly instead of reporting "could not be matched anywhere."

= 1.5.2 =
* Improved: the live console now shows what was actually written, not just that a row succeeded — SEO Meta shows which of Title/Description/Keyword changed and their new text; Alt Text shows the new alt text; Canonical shows the new canonical URL; Link Replace/Anchor Text Fixer/Find & Replace show the old → new value; H1 Fixer shows the new heading text.

= 1.5.1 =
* Fix: URL resolution (used by SEO Meta, Find & Replace, Canonical, Schema, H1 Fixer, Link Replace, and Anchor Text Fixer) now strips a stray trailing period/comma/semicolon/colon/exclamation/question-mark from a URL before resolving it — a common artifact when a URL was the last word of a sentence in a source document (e.g. "...page-slug/." instead of "...page-slug/"), which previously made the row fail with "URL could not be resolved to a post."

= 1.5.0 =
* Added: every batch tool (SEO Meta, Alt Text, Link Replace, Anchor Text Fixer, H1 Fixer, Find & Replace, Canonical, Schema) now shows a live scrolling "Live progress" console while a batch job runs — each page/URL as it's processed, with its outcome (updated/skipped/not-found) and a timestamp. Includes a running elapsed-time indicator and a "Copy log" button to copy the full session log to the clipboard.

= 1.4.2 =
* Improved: when a Find & Replace "Find" value contains an <a href="..."> fragment (e.g. from a DOCX interlinking doc, for removing or repointing an existing link), it's now matched by href + visible text using a tolerant regex instead of requiring an exact literal HTML match. Extra attributes (target, rel, class), different attribute order, and Elementor's JSON-escaped quotes/slashes are all tolerated. Plain text-only Find/Replace rows are unaffected — same exact behavior as before.

= 1.4.1 =
* Fix: the CSV/XLSX/DOCX importer for Find & Replace previously read only plain visible text out of uploaded DOCX files, silently discarding any Word hyperlinks. For "interlinking suggestion" documents where the "Replace With" paragraph differs from "Find With" only by a hyperlink wrapped around one phrase, this meant Find and Replace came out byte-identical — the tool reported "Updated" for every row but never actually inserted a link anywhere. The DOCX parser now resolves each <w:hyperlink> against the document's relationships and embeds it as a real <a href="..."> in the extracted text, so these interlinks are now actually inserted.

= 1.4.0 =
* Added: Find & Replace now shows a live scrolling console during Process One Batch / Auto-Run, listing each page URL as it's processed with its outcome (updated / skipped / not matched) — previously the UI only showed an aggregate percentage with no per-page detail.

= 1.3.9 =
* Fix: seobulkkit_clear_page_caches() now also purges WP Rocket (rocket_clean_domain / rocket_clean_minify), which was missing from the supported cache-plugin list. This is the specific cache plugin running on sites where the report said "Replaced"/"Fixed" but the live page kept showing the old broken link — the database write was correct, WP Rocket's cached HTML just was never invalidated.

= 1.3.8 =
* Fix: Link Replace (and Anchor Text Fixer's URL matching) now tolerates a trailing empty hash fragment ("#" or "#/") on the live href when matching against the "Broken Link" URL from the CSV. Some themes/page builders append "#/" to links; previously that made the match exact-fail and the row was reported "not found" even though the link was really there.

= 1.3.7 =
* Fix: Link Replace, Alt Text, Anchor Text, Find & Replace, Canonical URL, and H1 Fixer jobs now purge known page-cache plugins (WP Fastest Cache, W3 Total Cache, WP Super Cache, LiteSpeed Cache, Autoptimize) when a batch finishes, matching what the SEO Meta and Schema tools already did. Previously the database was updated correctly (and the report showed "Updated"/"Fixed"), but a caching plugin could keep serving the old cached page, making it look like nothing changed on the live site.
* Improved: redesigned the admin dashboard — icon header, pill-style tab navigation with per-tool icons, card-based panels, and polished progress bars/info boxes across all tools.

= 1.0.0 =
* Initial release.
* SEO Meta Importer: supports Yoast, Rank Math, All in One SEO, SEOPress, SmartCrawl, The SEO Framework.
* Image Alt Text Importer: updates Media Library alt field and inline img tags.
* Link Replace: replace or remove links in post content, Elementor templates, and WordPress menus.
* Anchor Text Fixer: match a link by anchor text and URL, then update its anchor text and/or destination.
* Batched processing with pause/resume and downloadable CSV reports.

== Upgrade Notice ==

= 1.0.0 =
Initial release — no upgrade steps required.
