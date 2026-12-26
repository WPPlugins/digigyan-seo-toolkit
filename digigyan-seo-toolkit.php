<?php
/**
 * Plugin Name: Digigyan SEO Toolkit
 * Plugin URI:  https://wordpress.org/plugins/digigyan-seo-toolkit/
 * Description: Eleven SEO and content tools in one tabbed admin page: bulk-edit meta, alt text, links, anchor text, H1s, canonicals, schema, find & replace, media replace, performance (minify, browser caching, GZIP), and blog optimization via DOCX upload.
 * Version:     2.0.0
 * Author:      vishaldmexpert
 * Author URI:  https://profiles.wordpress.org/vishaldmexpert/
 * Text Domain: digigyan-seo-toolkit
 * Requires at least: 5.6
 * Tested up to: 7.1
 * Requires PHP: 7.2
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Keep in sync with the "Version:" header above — bump both together on every release.
define( 'SEOBULKKIT_VERSION', '2.0.0' );

/* ============================================================
 * ACTIVATION — record install time for review nudge
 * ============================================================ */
register_activation_hook( __FILE__, function () {
	if ( ! get_option( 'seobulkkit_activated_at' ) ) {
		update_option( 'seobulkkit_activated_at', time(), false );
	}
} );

/* ============================================================
 * REVIEW NUDGE — shown in WP admin after 1 day, dismissible
 * ============================================================ */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( get_option( 'seobulkkit_review_dismissed' ) ) {
		return;
	}
	$activated_at = (int) get_option( 'seobulkkit_activated_at' );
	if ( ! $activated_at || ( time() - $activated_at ) < DAY_IN_SECONDS ) {
		return;
	}
	$review_url = 'https://wordpress.org/support/plugin/digigyan-seo-toolkit/reviews/#new-post';
	$dismiss_url = wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_dismiss_review' ), 'seobulkkit_dismiss_review' );
	?>
	<div class="notice notice-info is-dismissible seobulkkit-review-notice" style="display:flex;align-items:center;gap:16px;padding:12px 16px;">
		<span style="font-size:28px;line-height:1;" aria-hidden="true">&#11088;</span>
		<div>
			<p style="margin:0 0 6px;font-size:14px;">
				<strong>Enjoying Digigyan SEO Toolkit?</strong> It would mean a lot if you took a moment to leave a review on WordPress.org.
			</p>
			<p style="margin:0;">
				<a href="<?php echo esc_url( $review_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary" style="margin-right:8px;">&#9733; Leave a Review</a>
				<a href="<?php echo esc_url( $dismiss_url ); ?>" style="color:#646970;font-size:13px;">I already did / don't ask again</a>
			</p>
		</div>
	</div>
	<?php
} );

add_action( 'admin_post_seobulkkit_dismiss_review', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_dismiss_review' );
	update_option( 'seobulkkit_review_dismissed', true, false );
	wp_safe_redirect( wp_get_referer() ?: admin_url() );
	exit;
} );

/* ============================================================
 * FRONT-END ALT TEXT ENFORCEMENT
 * Hooks on template_redirect to start an output buffer that patches
 * any <img alt=""> tags whose attachment has a non-empty alt meta.
 * Handles themes (e.g. GrandTour) that build img tags manually and
 * hardcode alt="" instead of reading _wp_attachment_image_alt.
 * ============================================================ */
add_action( 'template_redirect', 'seobulkkit_alt_frontend_buffer_start', 0 );

/* ============================================================
 * SINGLE TABBED ADMIN PAGE (top-level menu: Digigyan SEO Toolkit)
 * ============================================================ */
add_action( 'admin_menu', function () {
	add_menu_page(
		'Digigyan SEO Toolkit',
		'Digigyan SEO Toolkit',
		'manage_options',
		'bulkseokit-tools',
		'seobulkkit_render_page',
		'dashicons-admin-tools',
		58
	);
} );

function seobulkkit_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs   = array( 'meta' => 'SEO Meta', 'alt' => 'Alt Text', 'links' => 'Link Replace', 'anchor' => 'Anchor Text Fixer', 'h1' => 'H1 Fixer', 'fnr' => 'Find & Replace', 'canonical' => 'Canonical', 'schema' => 'Schema', 'media' => 'Media Replace', 'perf' => 'Performance', 'blog' => 'Blog Optimization' );
	$icons  = array( 'meta' => 'dashicons-edit-page', 'alt' => 'dashicons-format-image', 'links' => 'dashicons-admin-links', 'anchor' => 'dashicons-editor-insertmore', 'h1' => 'dashicons-heading', 'fnr' => 'dashicons-search', 'canonical' => 'dashicons-admin-site-alt3', 'schema' => 'dashicons-editor-code', 'media' => 'dashicons-images-alt2', 'perf' => 'dashicons-performance', 'blog' => 'dashicons-welcome-write-blog' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab switcher; value is allowlisted against $tabs array.
	$active = ( isset( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ) ? sanitize_key( $_GET['tab'] ) : 'meta';

	seobulkkit_print_dashboard_css();

	echo '<div class="wrap sbk-wrap">';
	echo '<div class="sbk-header">';
	echo '<span class="dashicons dashicons-admin-tools sbk-header-icon" aria-hidden="true"></span>';
	echo '<div><h1>Digigyan SEO Toolkit <span class="sbk-version">v' . esc_html( SEOBULKKIT_VERSION ) . '</span></h1><p class="sbk-header-sub">Bulk SEO utilities for meta data, links, headings, schema, and performance &mdash; all via CSV upload.</p></div>';
	echo '</div>';

	echo '<h2 class="nav-tab-wrapper sbk-tabs">';
	foreach ( $tabs as $k => $label ) {
		$url  = admin_url( 'admin.php?page=bulkseokit-tools&tab=' . $k );
		$cls  = 'nav-tab' . ( $active === $k ? ' nav-tab-active' : '' );
		$icon = isset( $icons[ $k ] ) ? $icons[ $k ] : 'dashicons-admin-generic';
		echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $cls ) . '"><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>' . esc_html( $label ) . '</a>';
	}
	echo '</h2>';
	echo '<div class="sbk-panel">';
	seobulkkit_tab_help( $active );
	if ( $active === 'alt' ) {
		seobulkkit_alt_render_admin_page();
	} elseif ( $active === 'links' ) {
		seobulkkit_lnk_render_admin_page();
	} elseif ( $active === 'anchor' ) {
		seobulkkit_anchor_render_admin_page();
	} elseif ( $active === 'h1' ) {
		seobulkkit_h1_render_admin_page();
	} elseif ( $active === 'fnr' ) {
		seobulkkit_fnr_render_admin_page();
	} elseif ( $active === 'canonical' ) {
		seobulkkit_canonical_render_admin_page();
	} elseif ( $active === 'schema' ) {
		seobulkkit_schema_render_admin_page();
	} elseif ( $active === 'media' ) {
		seobulkkit_media_render_admin_page();
	} elseif ( $active === 'perf' ) {
		seobulkkit_perf_render_admin_page();
	} elseif ( $active === 'blog' ) {
		seobulkkit_blog_render_admin_page();
	} else {
		seobulkkit_meta_render_admin_page();
	}
	echo '</div></div>';
}

/* ============================================================
 * DASHBOARD LAYOUT / VISUAL POLISH
 * CSS and shared console JS are registered via admin_enqueue_scripts
 * so they go through the WordPress enqueue system properly.
 * ============================================================ */

/**
 * Enqueue the dashboard CSS and shared console JS on the plugin admin page.
 * Hooked to admin_enqueue_scripts so both assets reach the page <head> via
 * the standard WordPress queue rather than being echo'd inline.
 */
add_action( 'admin_enqueue_scripts', 'seobulkkit_admin_enqueue_assets' );
function seobulkkit_admin_enqueue_assets( $hook ) {
	if ( 'toplevel_page_bulkseokit-tools' !== $hook ) {
		return;
	}
	// Dashboard layout CSS — registered with no source file; content added inline.
	wp_register_style( 'seobulkkit-admin', false, array(), SEOBULKKIT_VERSION );
	wp_enqueue_style( 'seobulkkit-admin' );
	wp_add_inline_style( 'seobulkkit-admin', seobulkkit_get_dashboard_css() );

	// Shared console JS — registered in <head> (in_footer: false) so every
	// tab's footer script can call seobulkkitConsole() and seobulkkitCopyConsole().
	wp_register_script( 'seobulkkit-console', false, array(), SEOBULKKIT_VERSION, false );
	wp_enqueue_script( 'seobulkkit-console' );
	wp_add_inline_script( 'seobulkkit-console', seobulkkit_get_console_js() );
}

/** Returns the dashboard layout CSS string (no <style> tags). */
function seobulkkit_get_dashboard_css() {
	return <<<'CSS'
	.sbk-wrap { width: 100%; box-sizing: border-box; padding-right: 20px; }
	.sbk-header { display: flex; align-items: center; gap: 14px; margin: 14px 0 18px; }
	.sbk-header-icon { font-size: 34px; width: 34px; height: 34px; color: #2271b1; }
	.sbk-header h1 { margin: 0; padding: 0; font-size: 23px; line-height: 1.3; }
	.sbk-header-sub { margin: 4px 0 0; color: #646970; font-size: 13px; }
	.sbk-version { font-size: 12px; font-weight: 500; color: #646970; background: #f0f0f1; border: 1px solid #dcdcde; border-radius: 10px; padding: 2px 9px; vertical-align: middle; margin-left: 6px; }

	#wpbody-content .sbk-wrap h2.sbk-tabs.nav-tab-wrapper,
	.sbk-tabs.nav-tab-wrapper {
		display: flex; flex-wrap: wrap; gap: 4px;
		background: #fff; border: 1px solid #e2e4e7 !important; border-radius: 10px;
		padding: 6px; margin: 0 0 24px !important; box-shadow: 0 1px 2px rgba(0,0,0,.04);
	}
	.sbk-tabs.nav-tab-wrapper a.nav-tab {
		display: inline-flex; align-items: center; gap: 6px;
		border: none !important; background: transparent !important; box-shadow: none !important;
		border-radius: 7px !important; margin: 0 !important; padding: 8px 14px !important;
		font-weight: 500; font-size: 13px; color: #3c434a; line-height: 1.4;
		transition: background .15s, color .15s;
	}
	.sbk-tabs.nav-tab-wrapper a.nav-tab .dashicons { font-size: 16px; width: 16px; height: 16px; }
	.sbk-tabs.nav-tab-wrapper a.nav-tab:hover { background: #f0f6fc !important; color: #2271b1; }
	.sbk-tabs.nav-tab-wrapper a.nav-tab-active,
	.sbk-tabs.nav-tab-wrapper a.nav-tab-active:hover {
		background: #2271b1 !important; color: #fff !important;
	}

	.sbk-panel {
		background: #fff; border: 1px solid #e2e4e7; border-radius: 10px;
		padding: 22px 26px 26px; box-shadow: 0 1px 3px rgba(0,0,0,.04);
	}
	.sbk-panel h2 { margin-top: 0; }
	.sbk-panel > h2:first-child { margin-top: 0; }
	.sbk-panel hr { border: none; border-top: 1px solid #eee; margin: 22px 0; }

	/* the recurring "info card" (background:#fff;border:1px solid #ccd0d4...") boxes */
	.sbk-panel div[style*="border:1px solid #ccd0d4"] {
		border-radius: 8px !important;
		border-color: #e2e4e7 !important;
		box-shadow: 0 1px 2px rgba(0,0,0,.03);
	}

	/* progress bar tracks + fills, shared id/style pattern across every tool */
	.sbk-panel div[style*="background:#e5e5e5"] { border-radius: 20px !important; }
	.sbk-panel div[id$="-bar"] {
		border-radius: 20px !important;
		background-image: linear-gradient(90deg, #2271b1, #3f9de0) !important;
	}

	.sbk-panel .button { border-radius: 6px; }
	.sbk-panel .button-primary { box-shadow: 0 1px 2px rgba(34,113,177,.35); }

	.sbk-panel .notice { border-radius: 6px; }
CSS;
}

/** Returns the shared live-progress console JS string (no <script> tags). */
function seobulkkit_get_console_js() {
	return <<<'JS'
	/* Shared live-progress console used by every batch tool (Meta, Alt Text,
	   Link Replace, Anchor Text Fixer, H1 Fixer, Find & Replace, Canonical,
	   Schema): each tool's own batch-processing JS calls these instead of
	   re-implementing console rendering, elapsed-time tracking, and copy. */
	(function () {
		var STORE = {}; // containerId -> { startedAt, timerId }

		function fmtElapsed( ms ) {
			var s = Math.floor( ms / 1000 );
			var m = Math.floor( s / 60 );
			s = s % 60;
			return m > 0 ? ( m + "m " + s + "s" ) : ( s + "s" );
		}

		function span( text, color ) {
			var s = document.createElement("span");
			if ( color ) { s.style.color = color; }
			s.textContent = text;
			return s;
		}

		function state( id ) {
			if ( !STORE[ id ] ) { STORE[ id ] = { startedAt: null, timerId: null }; }
			return STORE[ id ];
		}

		window.seobulkkitConsole = function ( containerId, elapsedId ) {
			var el      = document.getElementById( containerId );
			var elEl    = elapsedId ? document.getElementById( elapsedId ) : null;
			var st      = state( containerId );
			var COLORS  = { updated: "#4ec9b0", replaced: "#4ec9b0", removed: "#4ec9b0", skipped: "#dcdcaa", not_found: "#f48771" };

			function ensureStarted() {
				if ( !st.startedAt ) {
					st.startedAt = Date.now();
					if ( elEl && !st.timerId ) {
						st.timerId = setInterval( function () {
							elEl.textContent = "Elapsed: " + fmtElapsed( Date.now() - st.startedAt );
						}, 1000 );
					}
				}
			}

			return {
				log: function ( rows ) {
					if ( !el || !rows || !rows.length ) { return; }
					ensureStarted();
					rows.forEach( function ( row ) {
						var line  = document.createElement("div");
						var color = COLORS[ row.status ] || "#d4d4d4";
						line.appendChild( span( "[" + fmtElapsed( Date.now() - st.startedAt ) + "] ", "#858585" ) );
						line.appendChild( span( "[" + row.status + "] ", "#6a9955" ) );
						line.appendChild( span( row.url || "", color ) );
						if ( row.msg ) { line.appendChild( document.createTextNode( " — " + row.msg ) ); }
						el.appendChild( line );
					} );
					el.scrollTop = el.scrollHeight;
				},
				done: function ( msg ) {
					if ( st.timerId ) { clearInterval( st.timerId ); st.timerId = null; }
					var total = st.startedAt ? fmtElapsed( Date.now() - st.startedAt ) : "0s";
					if ( elEl ) { elEl.textContent = "Elapsed: " + total + " (done)"; }
					if ( el ) {
						var line = document.createElement("div");
						line.appendChild( span( ( msg || "Done." ) + " Total time: " + total, "#569cd6" ) );
						el.appendChild( line );
						el.scrollTop = el.scrollHeight;
					}
				}
			};
		};

		window.seobulkkitCopyConsole = function ( containerId, btnEl ) {
			var el = document.getElementById( containerId );
			if ( !el ) { return; }

			// Collect each child line separately so joining gives clean \n-separated text
			// regardless of how innerText handles block elements across browsers/OS.
			var lines = [];
			el.childNodes.forEach( function ( child ) {
				var t = ( child.innerText || child.textContent || "" ).replace( /[\r\n]+/g, " " ).trim();
				if ( t ) { lines.push( t ); }
			} );
			var text = lines.length ? lines.join( "\n" ) : ( el.innerText || el.textContent || "" );

			var label = btnEl.getAttribute( "data-orig-label" ) || btnEl.textContent;
			btnEl.setAttribute( "data-orig-label", label );

			function flash( msg ) {
				btnEl.textContent = msg;
				setTimeout( function () { btnEl.textContent = label; }, 2000 );
			}

			// textarea-based fallback: works in all browsers including WP admin
			// contexts where the Clipboard API may be blocked or unavailable.
			function legacyFallback() {
				var ta = document.createElement( "textarea" );
				ta.value = text;
				ta.setAttribute( "readonly", "" );
				ta.style.cssText = "position:fixed;top:0;left:0;width:2em;height:2em;" +
					"padding:0;border:none;outline:none;box-shadow:none;background:transparent;opacity:0;";
				document.body.appendChild( ta );
				ta.focus();
				ta.select();
				ta.setSelectionRange( 0, ta.value.length ); // iOS
				var ok = false;
				try { ok = document.execCommand( "copy" ); } catch ( e ) { ok = false; }
				document.body.removeChild( ta );
				if ( ok ) {
					flash( "Copied!" );
				} else {
					// Last resort: select the console text so the user can Ctrl+C manually.
					if ( window.getSelection && document.createRange ) {
						var range = document.createRange();
						range.selectNodeContents( el );
						var sel = window.getSelection();
						sel.removeAllRanges();
						sel.addRange( range );
					}
					flash( "Selected — Ctrl+C to copy" );
				}
			}

			// Use the modern Clipboard API only when the page is confirmed secure
			// (isSecureContext is a proper boolean true, not undefined/null).
			if ( window.isSecureContext === true && navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then(
					function () { flash( "Copied!" ); },
					legacyFallback
				);
			} else {
				legacyFallback();
			}
		};
	}());
JS;
}

/**
 * No-op stub kept for back-compat — CSS and JS are now enqueued via
 * seobulkkit_admin_enqueue_assets() hooked to admin_enqueue_scripts.
 */
function seobulkkit_print_dashboard_css() {
	// intentionally empty — see seobulkkit_admin_enqueue_assets()
}

/**
 * Shorten a value for a one-line console/log message: collapse whitespace,
 * truncate with an ellipsis so a long title/description/alt text doesn't
 * blow out a single console line.
 */
function seobulkkit_console_snip( $str, $len = 60 ) {
	$str = trim( preg_replace( '/\s+/', ' ', (string) $str ) );
	if ( function_exists( 'mb_strlen' ) ) {
		return ( mb_strlen( $str ) > $len ) ? ( mb_substr( $str, 0, $len ) . '…' ) : $str;
	}
	return ( strlen( $str ) > $len ) ? ( substr( $str, 0, $len ) . '…' ) : $str;
}

/**
 * Echoes the standard "Live progress" console block: a header row with a
 * Copy log button and an elapsed-time indicator, plus the console itself.
 * $id is the tool prefix, e.g. 'meta' -> #seobulkkit-meta-console.
 */
function seobulkkit_print_console_block( $id ) {
	$console_id  = 'seobulkkit-' . $id . '-console';
	$elapsed_id  = 'seobulkkit-' . $id . '-elapsed';
	echo '<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin:14px 0 4px;max-width:900px;">';
	echo '<p style="font-weight:600;margin:0;">Live progress <span id="' . esc_attr( $elapsed_id ) . '" style="font-weight:400;color:#666;margin-left:8px;"></span></p>';
	echo '<button type="button" class="button button-small" onclick="seobulkkitCopyConsole(' . esc_attr( wp_json_encode( $console_id ) ) . ', this)">Copy log</button>';
	echo '</div>';
	echo '<div id="' . esc_attr( $console_id ) . '" style="background:#1e1e1e;color:#d4d4d4;font-family:Consolas,Menlo,monospace;font-size:12px;line-height:1.6;padding:12px 14px;border-radius:6px;max-width:900px;height:260px;overflow-y:auto;white-space:pre-wrap;"></div>';
}

/* ============================================================
 * PER-TAB INSTRUCTIONS + SAMPLE CSV BUTTON
 * ============================================================ */
function seobulkkit_tab_help( $active ) {
	$sample = function ( $action ) {
		return esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . $action ), 'seobulkkit_sample' ) );
	};
	echo '<div style="background:#fff;border:1px solid #ccd0d4;border-left:4px solid #2271b1;padding:14px 20px;margin:0 0 32px;border-radius:4px;">';

	if ( $active === 'alt' ) {
		echo '<h2 style="margin-top:0;">Alt Text &ndash; how it works</h2>';
		echo '<p>Bulk-set image ALT text across the whole site. For each image it updates the <strong>Media Library</strong> alt field and the <code>alt</code> on matching <code>&lt;img&gt;</code> tags <strong>anywhere</strong> in your page and post content. If an image already has alt text it is <strong>replaced</strong>; if it has none, alt is <strong>added</strong>.</p>';
		echo '<p style="margin-bottom:4px;"><strong>CSV columns, in order:</strong></p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>Image URL</strong> &ndash; the full image URL. Size variants such as <code>-1024x768</code>, <code>-scaled</code> or edited copies are matched to the same image automatically.</li>';
		echo '<li><strong>Alt Text</strong> &ndash; the text to apply. A blank alt cell is skipped (the image is left as-is).</li>';
		echo '</ol>';
		echo '<p>A header row is detected automatically. After it finishes, download the report to see exactly where each image was updated and its previous value, then clear your Elementor and page caches so the front end refreshes.</p>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( $sample( 'seobulkkit_sample_alt' ) ) . '" class="button button-secondary">Download sample CSV</a></p>';

	} elseif ( $active === 'links' ) {
		echo '<h2 style="margin-top:0;">Link Replace &ndash; how it works</h2>';
		echo '<p>Replace or remove any URL from a CSV &mdash; works for <strong>anchor links</strong>, <strong>image src URLs</strong>, and <strong>media URLs</strong> wherever they appear: regular post/page content, Elementor templates, WordPress menus, and all post meta fields (Divi, Beaver Builder, WPBakery, ACF, featured images, and more). A header row is detected automatically.</p>';
		echo '<p style="margin-bottom:4px;"><strong>CSV columns (names auto-detected, order flexible):</strong></p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>Source URL</strong> &ndash; the page where the link appears (used when scope is set to a single page).</li>';
		echo '<li><strong>Current URL</strong> &ndash; the existing/old link or image URL to find.</li>';
		echo '<li><strong>Need to Replace With</strong> &ndash; what to do with it:';
		echo '<ul style="list-style:disc;margin:6px 0 6px 22px;">';
		echo '<li>A <strong>real URL</strong> &rarr; the link is replaced with that URL.</li>';
		echo '<li><strong>Remove</strong> or <strong>Remove This URL</strong> or <strong>#</strong> &rarr; the link is removed (see removal mode below).</li>';
		echo '<li><strong>Blank</strong> &rarr; nothing happens to that row, the link is left unchanged.</li>';
		echo '</ul></li>';
		echo '</ol>';
		echo '<p style="margin-bottom:4px;"><strong>The two options on this tab:</strong></p>';
		echo '<ul style="list-style:disc;margin:0 0 8px 22px;">';
		echo '<li><strong>Where to fix the links</strong> &ndash; <em>Only the page named in the CSV</em> (default) edits just that one page. <em>Entire site</em> also fixes the link in all content, Elementor header/footer and Mega Menu templates, and WordPress menus. Choose <em>Entire site</em> for menu, header or footer links.</li>';
		echo '<li><strong>When a row says Remove</strong> &ndash; <em>Replace the link with #</em> (default) keeps it clickable but harmless. <em>Remove the link, keep the visible text</em> deletes the hyperlink and leaves the words. Note: unwrap only applies inside normal content; inside Elementor and menus a removal always becomes <code>#</code>.</li>';
		echo '</ul>';
		echo '<p>The report logs every change on its own line: where it was (page, Elementor template, or which menu), the item title, an edit link, and the old &rarr; new URL. Clear caches afterwards.</p>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( $sample( 'seobulkkit_sample_links' ) ) . '" class="button button-secondary">Download sample CSV</a></p>';

	} elseif ( $active === 'anchor' ) {
		echo '<h2 style="margin-top:0;">Anchor Text Fixer &ndash; how it works</h2>';
		echo '<p>Finds a specific link by matching <strong>both</strong> the visible anchor text and the current URL. Only that one exact link is changed &mdash; other uses of the same URL or same text elsewhere on the page are left untouched.</p>';
		echo '<p style="margin-bottom:4px;"><strong>CSV columns (header names auto-detected, order flexible):</strong></p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>Page URL</strong> &ndash; the page where the link lives.</li>';
		echo '<li><strong>Current Anchor Text</strong> &ndash; the visible text of the specific link to find (case-insensitive).</li>';
		echo '<li><strong>Current Hyperlink</strong> &ndash; the current href of that link. Used together with anchor text to pinpoint the exact link.</li>';
		echo '<li><strong>New Anchor Text</strong> &ndash; replacement visible text. Leave blank to keep the existing text.</li>';
		echo '<li><strong>New Hyperlink</strong> &ndash; replacement URL. Leave blank to keep the existing URL. Enter <strong>Remove</strong> or <strong>Remove This URL</strong> to delete the hyperlink and leave only the text.</li>';
		echo '</ol>';
		echo '<p style="margin-bottom:4px;"><strong>What each combination does:</strong></p>';
		echo '<ul style="list-style:disc;margin:0 0 8px 22px;">';
		echo '<li>Only <strong>New Hyperlink</strong> &rarr; changes URL on that specific anchor text only.</li>';
		echo '<li>Only <strong>New Anchor Text</strong> &rarr; changes visible text, URL stays.</li>';
		echo '<li>Both filled &rarr; updates anchor text and URL together.</li>';
		echo '<li><strong>New Hyperlink = Remove</strong> &rarr; removes the link from that exact anchor text, leaves the text visible.</li>';
		echo '<li>Both blank &rarr; row is skipped.</li>';
		echo '</ul>';
		echo '<p style="color:#d63638;"><strong>Note:</strong> If the same anchor text + URL pair appears more than once on the page, that row is skipped and shown in a <em>Needs Manual Review</em> list at the end of the run.</p>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( $sample( 'seobulkkit_sample_anchor' ) ) . '" class="button button-secondary">Download sample CSV</a></p>';

	} elseif ( $active === 'h1' ) {
		echo '<h2 style="margin-top:0;">H1 Fixer &ndash; how it works</h2>';
		echo '<p>Fixes two common H1 audit warnings from SE Ranking and Semrush &mdash; <strong>multiple H1 tags</strong> and <strong>missing H1 headings</strong> &mdash; across posts, pages, and Elementor-built content, in one CSV upload.</p>';
		echo '<p style="margin-bottom:4px;"><strong>CSV columns, in order:</strong></p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>Page URL</strong> &ndash; the full URL of the page to fix.</li>';
		echo '<li><strong>Action</strong> &ndash; what to do:';
		echo '<ul style="list-style:disc;margin:6px 0 6px 22px;">';
		echo '<li><strong>fix-multiple</strong> &ndash; keeps the first H1 found on the page and converts every other H1 to the tag specified in column 4 (<strong>Convert To</strong>). All existing classes and inline styles are always preserved so the visual format stays the same. When converting to H2, the CSS class <code>sbk-h1-visual</code> is also added so you can override any theme H2 size rule site-wide if needed. In Elementor, the heading widget tag is updated to H2 (with the same class) or left as-is with a warning if the target is <code>p</code> (Elementor heading widgets cannot render as &lt;p&gt;).</li>';
		echo '<li><strong>to-paragraph</strong> &ndash; converts all H1 tags on the page to <code>&lt;p&gt;</code> tags. All existing inline styles and classes are preserved. <em>Note: Elementor heading widgets cannot output a &lt;p&gt; tag &mdash; those are skipped and flagged in the report for manual review in Elementor.</em></li>';
		echo '<li><strong>add-h1</strong> &ndash; wraps the text in column 3 in an H1 tag at the top of the page content. Use for pages that are missing an H1 entirely.</li>';
		echo '<li><strong>rename-h1</strong> &ndash; replaces the text of the existing H1 with the text in column 3. If column 4 (Find Text) is provided, only an H1 whose current text contains that value is updated; if blank, the first H1 found is renamed.</li>';
		echo '<li><strong>promote-to-h1</strong> &ndash; promotes an existing H2 to H1. Column 3 is the new H1 text. Column 4 (Find Text) is the existing H2 text to search for; if blank, column 3 is used to find the H2.</li>';
		echo '</ul></li>';
		echo '<li><strong>H1 Text</strong> &ndash; required for <em>add-h1</em>, <em>rename-h1</em>, and <em>promote-to-h1</em>; leave blank for <em>fix-multiple</em> and <em>to-paragraph</em>.</li>';
		echo '<li><strong>Find Text / Convert To</strong> <em>(optional)</em> &ndash; for <em>promote-to-h1</em>: the existing H2 text to search for (leave blank to search by H1 Text). For <em>rename-h1</em>: the current H1 text to match before renaming (leave blank to rename the first H1 found). For <em>fix-multiple</em>: enter <code>h2</code> (default) or <code>p</code>. Ignored for all other actions.</li>';
		echo '</ol>';
		echo '<p>All three actions work in <strong>Classic editor</strong>, <strong>Gutenberg</strong>, and <strong>Elementor</strong> page content. A downloadable report shows every change made with a before/after snapshot.</p>';
		echo '<p style="color:#d63638;"><strong>Important:</strong> Clear your page cache after the run completes so the front end reflects the updated headings.</p>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( $sample( 'seobulkkit_sample_h1' ) ) . '" class="button button-secondary">Download sample CSV</a></p>';

	} elseif ( $active === 'fnr' ) {
		echo '<h2 style="margin-top:0;">Find &amp; Replace &ndash; how it works</h2>';
		echo '<p>Search for any text, HTML fragment, or anchor link inside page and post content, and replace it across your whole site in one CSV upload. Works in <strong>Classic editor</strong>, <strong>Gutenberg</strong>, and <strong>Elementor</strong>.</p>';
		echo '<p style="margin-bottom:4px;"><strong>CSV / XLSX / DOCX columns, in order:</strong></p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>URL</strong> &ndash; the full URL of the page to update, or <code>*</code> to replace across <strong>all posts, pages, and Elementor Library templates</strong> site-wide.</li>';
		echo '<li><strong>Find Text</strong> &ndash; the text or HTML to search for. Can be plain text (<code>free delivery</code>), an HTML fragment, or a full anchor tag (<code>&lt;a href="http://old.com"&gt;Old&lt;/a&gt;</code>).</li>';
		echo '<li><strong>Replace With</strong> &ndash; the replacement text or HTML. Leave blank to delete the found text without a replacement.</li>';
		echo '<li><strong>Old URL</strong> <em>(optional, anchor-link mode)</em> &ndash; when provided, the row switches to link-replace mode: finds <code>&lt;a href="Old URL"&gt;</code> tags and replaces the href. Use together with <strong>New URL</strong> and optionally <strong>Anchor Text</strong>.</li>';
		echo '<li><strong>New URL</strong> <em>(optional, anchor-link mode)</em> &ndash; the replacement href.</li>';
		echo '<li><strong>Anchor Text</strong> <em>(optional, anchor-link mode)</em> &ndash; if provided, also replaces the visible link text. Leave blank to keep the existing anchor text.</li>';
		echo '<li><strong>Case Sensitive</strong> <em>(optional)</em> &ndash; enter <code>yes</code> for a case-sensitive match. Default is case-insensitive.</li>';
		echo '</ol>';
		echo '<p>Rows can mix both modes in the same CSV. A header row is auto-detected. The report shows occurrences changed per page.</p>';
		echo '<p style="margin-bottom:4px;"><strong>DOCX label words</strong> (case-insensitive) &ndash; one label per line, separator can be <code>:</code>, <code>-</code>, or <code>&ndash;</code> in any combination:</p>';
		echo '<ul style="list-style:disc;margin:0 0 8px 22px;">';
		echo '<li><code>Page URL</code> or <code>URL</code></li>';
		echo '<li><code>Find</code> or <code>Find With</code></li>';
		echo '<li><code>Replace With</code></li>';
		echo '<li>Optional: <code>Reviewer</code> / <code>Reviewer Note</code> / <code>Editor Note</code> to skip a line, or <code>Modification 1</code>, <code>Modification 2</code>&hellip; to start a new section.</li>';
		echo '</ul>';
		echo '<p>Word hyperlinks inside a Find or Replace line are preserved &mdash; wrap a phrase in a real hyperlink to add, remove, or repoint a link as part of the replacement. See the sample DOCX for worked examples of all three.</p>';
		echo '<p style="color:#d63638;"><strong>Important:</strong> Clear your page cache after the run so the front end reflects the updated content.</p>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( $sample( 'seobulkkit_sample_fnr' ) ) . '" class="button button-secondary">Download sample CSV</a> <a href="' . esc_url( $sample( 'seobulkkit_sample_fnr_docx' ) ) . '" class="button button-secondary">Download sample DOCX</a></p>';

	} elseif ( $active === 'canonical' ) {
		echo '<h2 style="margin-top:0;">Canonical &ndash; how it works</h2>';
		echo '<p>Bulk-set the canonical URL for any post or page. Upload a CSV where each row specifies a page and its canonical URL. The plugin writes to your active SEO plugin (Yoast, Rank Math, All in One SEO, SEOPress, or BeyondSEO).</p>';
		echo '<p style="margin-bottom:4px;"><strong>CSV columns, in order:</strong></p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>URL</strong> &ndash; the full URL of the page to update.</li>';
		echo '<li><strong>Canonical URL</strong> &ndash; the canonical URL to set. Leave blank to clear an existing canonical.</li>';
		echo '</ol>';
		echo '<p>A header row is auto-detected. The report shows the old and new canonical for each page.</p>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( $sample( 'seobulkkit_sample_canonical' ) ) . '" class="button button-secondary">Download sample CSV</a></p>';

	} elseif ( $active === 'schema' ) {
		echo '<h2 style="margin-top:0;">Schema &ndash; how it works</h2>';
		echo '<p>Bulk-add JSON-LD schema markup to pages by uploading a <strong>DOCX</strong> or <strong>CSV</strong>. The schema is stored per page and injected into <code>&lt;head&gt;</code> automatically.</p>';
		echo '<p style="margin-bottom:4px;"><strong>DOCX format</strong> (recommended) &ndash; one or more pages per file:</p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>Page URL line</strong> &ndash; any of these on its own line: <code>Page URL - https://example.com/page/</code> &nbsp;&bull;&nbsp; <code>URL: https://example.com/page/</code> &nbsp;&bull;&nbsp; <code>Page: https://example.com/page/</code> &nbsp;&bull;&nbsp; or a bare URL</li>';
		echo '<li><strong>Schema block</strong> &ndash; a <code>&lt;script type="application/ld+json"&gt;&hellip;&lt;/script&gt;</code> block immediately following the URL line.</li>';
		echo '</ol>';
		echo '<p style="margin-bottom:4px;"><strong>CSV columns</strong> (alternative):</p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>URL</strong> &ndash; the full URL of the page.</li>';
		echo '<li><strong>Schema JSON</strong> &ndash; the raw JSON-LD string (without the script tags).</li>';
		echo '</ol>';
		echo '<p><strong>Mode:</strong> each run <strong>replaces</strong> any schema previously stored by this plugin for that page. Schema added by Yoast, Rank Math, or your theme is not affected.</p>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( $sample( 'seobulkkit_sample_schema_docx' ) ) . '" class="button button-secondary">Download sample DOCX</a> <a href="' . esc_url( $sample( 'seobulkkit_sample_schema_csv' ) ) . '" class="button button-secondary">Download sample CSV</a></p>';

	} elseif ( $active === 'perf' ) {
		echo '<h2 style="margin-top:0;">Performance &ndash; how it works</h2>';
		echo '<p><strong>Enable one option at a time and test your site after each change before enabling the next.</strong></p>';
		echo '<p>Reduces CSS and JavaScript warnings flagged by SEO tools like SE Ranking and Semrush. Everything runs safely: the original files are never touched, and all optimizations can be toggled off in one click to restore the previous state.</p>';
		echo '<ul style="list-style:disc;margin:0 0 8px 22px;">';
		echo '<li><strong>Defer non-critical JS</strong> &ndash; Adds a <code>defer</code> attribute to <code>&lt;script&gt;</code> tags so JavaScript loads after HTML parsing. Scripts already marked <code>defer</code> or <code>async</code>, and any handles you exclude, are left unchanged.</li>';
		echo '<li><strong>Defer non-critical JS</strong> &ndash; Adds a <code>defer</code> attribute to script tags so JavaScript does not block page rendering. You can exclude critical scripts (e.g. jQuery, analytics) by handle or keyword.</li>';
		echo '<li><strong>Browser caching rules</strong> &ndash; Generates Apache <code>.htaccess</code> rules that tell browsers to cache CSS, JS, and image files locally for up to one year. You can copy the rules or let the plugin append them to your <code>.htaccess</code> automatically.</li>';
		echo '<li><strong>GZIP / Brotli compression rules</strong> &ndash; Generates <code>.htaccess</code> rules that enable server-side compression for CSS, JS, HTML, and fonts, fixing &ldquo;not compressed&rdquo; warnings without touching any plugin or theme file.</li>';
		echo '</ul>';
		echo '<p style="color:#d63638;"><strong>Note:</strong> Browser caching and GZIP rules only work on Apache servers with <code>mod_expires</code> and <code>mod_deflate</code> enabled. For Nginx, the equivalent server-block directives are shown as a reference snippet.</p>';

	} elseif ( $active === 'media' ) {
		echo '<h2 style="margin-top:0;">Media Replace &ndash; how it works</h2>';
		echo '<p>Swap one Media Library image for another across your <strong>entire database</strong> without re-uploading anything. It updates the attachment record references so WooCommerce galleries, featured images, Elementor widgets, post content, post meta, and wp_options all point to the new image &mdash; including the srcset size variants, because WordPress builds the srcset from the attachment record, not from stored HTML.</p>';
		echo '<ul style="list-style:disc;margin:0 0 10px 22px;">';
		echo '<li><strong>Replace image sources to clear up space</strong> &mdash; swap the old attachment ID everywhere it is referenced; the old file can then be safely deleted from the media library.</li>';
		echo '<li><strong>Preview changes before saving</strong> &mdash; tick &ldquo;Preview only&rdquo; to do a dry run that shows every location that would be updated, with nothing written to the database.</li>';
		echo '<li><strong>Serialized data handled automatically</strong> &mdash; post meta stored as serialized PHP arrays (theme mods, widget data, builder settings) is read and updated safely.</li>';
		echo '<li><strong>Database-wide coverage</strong> &mdash; post content, all post meta (WooCommerce, Divi, Beaver Builder, WPBakery, ACF), Elementor templates including header and footer, and wp_options are all covered in one run.</li>';
		echo '</ul>';
		echo '<p style="margin-bottom:4px;"><strong>CSV columns (header names auto-detected):</strong></p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>Old Image URL</strong> &mdash; the full URL of the image currently in use. Must exist in the Media Library.</li>';
		echo '<li><strong>New Image URL</strong> &mdash; the full URL of the replacement image. Must already be uploaded to the Media Library.</li>';
		echo '</ol>';
		echo '<p>Both images must be in your Media Library before running. The run updates every reference &mdash; featured images, WooCommerce product galleries, Elementor image widgets, page content &mdash; from the old attachment to the new one. Clear caches afterwards.</p>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( $sample( 'seobulkkit_sample_media' ) ) . '" class="button button-secondary">Download sample CSV</a></p>';

	} elseif ( $active === 'blog' ) {
		echo '<h2 style="margin-top:0;">Blog Optimization &ndash; how it works</h2>';
		echo '<p>Upload one or more <strong>Blog Optimization Suggestion</strong> <code>.docx</code> files prepared in the standard format. The plugin parses each document and shows a preview table of every planned change. You then tick the actions you want to run and click <strong>Apply Selected Documents</strong>.</p>';
		echo '<p style="margin-bottom:4px;"><strong>Supported actions (automated):</strong></p>';
		echo '<ul style="list-style:disc;margin:0 0 8px 22px;">';
		echo '<li>Set or create a post category and add tags</li>';
		echo '<li>Update SEO meta title and description (Yoast, RankMath, AIOSEO)</li>';
		echo '<li>Rename H1 (in content, Elementor, or post title)</li>';
		echo '<li>Insert internal links using tolerant text matching</li>';
		echo '<li>Update image alt text (featured and content images)</li>';
		echo '<li>Sideload a new image from URL or embedded DOCX file and place it in the post</li>';
		echo '<li>Insert a CTA button at the specified location</li>';
		echo '<li>Insert a contact form shortcode (auto-detected from the contact page, or add "Form Shortcode:" in the document)</li>';
		echo '<li>Add structured data (BlogPosting, FAQPage, etc.) via the Schema tab</li>';
		echo '</ul>';
		echo '<p style="margin-bottom:4px;"><strong>Format requirements for full automation:</strong></p>';
		echo '<ul style="list-style:disc;margin:0 0 8px 22px;">';
		echo '<li>Add a <code>Button Text:</code> line under "Suggested Call to Action Button" so the plugin knows the button label</li>';
		echo '<li>Use text for placement (e.g. "End of post", "After heading about lab testing", "After paragraph 2") instead of a screenshot</li>';
		echo '<li>Add a <code>Form Shortcode: [your-shortcode]</code> line under "Suggested Contact Us Form" if the contact page does not use a standard shortcode-based form plugin</li>';
		echo '<li>For posts not yet published: upload the content document alongside the suggestion document</li>';
		echo '</ul>';
		echo '<p style="margin-bottom:4px;"><strong>What is not automated:</strong></p>';
		echo '<ul style="list-style:disc;margin:0 0 8px 22px;">';
		echo '<li>Read More links (informational only)</li>';
		echo '<li>Featured Image suggestion when marked "Already Given!" or "Check after publishing."</li>';
		echo '<li>Insertions into posts built with Divi, WPBakery, Beaver Builder, Bricks, or Oxygen (button, form, image -- must be added manually in the builder)</li>';
		echo '<li>Elementor Pro / theme-native forms (not shortcode-based)</li>';
		echo '</ul>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_sample_blog_docx' ), 'seobulkkit_sample' ) ) . '" class="button button-secondary">Download sample suggestion document</a></p>';

	} else {
		echo '<h2 style="margin-top:0;">SEO Meta &ndash; how it works</h2>';
		echo '<p>Bulk-update the SEO <strong>meta title</strong>, <strong>meta description</strong>, and <strong>focus keyword</strong> for any public URL: pages, posts, category and tag pages, custom taxonomies, custom post types, and the static front page. It writes to whichever SEO plugins are active (Yoast, Rank Math, All in One SEO, SEOPress, SmartCrawl, The SEO Framework, SiteSEO, BeyondSEO), so output stays consistent.</p>';
		echo '<p style="margin-bottom:4px;"><strong>CSV columns, in order:</strong></p>';
		echo '<ol style="margin-top:0;">';
		echo '<li><strong>URL</strong> &ndash; the public URL of the page or term to update. http/https and www differences are handled.</li>';
		echo '<li><strong>Meta Title</strong> &ndash; leave blank to keep the current title.</li>';
		echo '<li><strong>Meta Description</strong> &ndash; leave blank to keep the current description.</li>';
		echo '<li><strong>Focus Keyword</strong> <em>(optional)</em> &ndash; the primary focus keyphrase. For Rank Math you can supply multiple keywords separated by commas; for Yoast and other plugins the first value is used. Leave blank to keep the existing keyword.</li>';
		echo '<li><strong>Need to Add Noindex?</strong> <em>(optional)</em> &ndash; enter <code>yes</code> to set the page as noindex across all active SEO plugins. Leave blank to leave the current setting unchanged.</li>';
		echo '<li><strong>Need to Remove from Sitemap?</strong> <em>(optional)</em> &ndash; enter <code>yes</code> to exclude the URL from XML sitemaps in all active SEO plugins. Leave blank to leave unchanged.</li>';
		echo '</ol>';
		echo '<p><strong>Blank cells are never overwritten</strong>, so you can update only the title, only the description, only the keyword, or any combination, per row. A header row is detected automatically &mdash; the column names <code>Focus Keyword</code>, <code>Keyword</code>, <code>Primary Keyword</code>, and <code>Focus KW</code> are all recognised. The report shows the <strong>old</strong> and <strong>new</strong> values side by side so you can confirm every change.</p>';
		echo '<p style="margin-bottom:0;"><a href="' . esc_url( $sample( 'seobulkkit_sample_meta' ) ) . '" class="button button-secondary">Download sample CSV</a></p>';
	}

	echo '</div>';
}

/* ============================================================
 * SAMPLE CSV DOWNLOADS (admin only)
 * ============================================================ */
add_action( 'admin_post_seobulkkit_sample_meta', function () { seobulkkit_send_sample( 'meta' ); } );
add_action( 'admin_post_seobulkkit_sample_alt', function () { seobulkkit_send_sample( 'alt' ); } );
add_action( 'admin_post_seobulkkit_sample_links', function () { seobulkkit_send_sample( 'links' ); } );
add_action( 'admin_post_seobulkkit_sample_anchor', function () { seobulkkit_send_sample( 'anchor' ); } );
add_action( 'admin_post_seobulkkit_sample_h1', function () { seobulkkit_send_sample( 'h1' ); } );
add_action( 'admin_post_seobulkkit_sample_fnr', function () { seobulkkit_send_sample( 'fnr' ); } );
add_action( 'admin_post_seobulkkit_sample_schema_csv', function () { seobulkkit_send_sample( 'schema' ); } );
add_action( 'admin_post_seobulkkit_sample_media', function () { seobulkkit_send_sample( 'media' ); } );
add_action( 'admin_post_seobulkkit_sample_canonical', function () { seobulkkit_send_sample( 'canonical' ); } );

/* ============================================================
 * SAMPLE DOCX DOWNLOADS (admin only)
 * Builds a minimal, valid .docx package (ZipArchive, no external
 * library) so the tools that accept DOCX (Find & Replace, Schema)
 * ship a worked example in the same format their parser expects —
 * including real Word hyperlinks for the FnR add/remove/repoint-link
 * examples, since that can't be represented in a CSV.
 * ============================================================ */

/**
 * Build a minimal valid .docx file from a list of paragraphs and return
 * its temp file path (caller must wp_delete_file() it once sent), or
 * false on failure. Each paragraph is an array of segments:
 *   array( 'text' => string, 'href' => string|null, 'bold' => bool )
 */
function seobulkkit_build_sample_docx( $paragraphs ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return false;
	}

	$rels        = array();
	$rid_counter = 1;
	$body        = '';

	foreach ( $paragraphs as $para ) {
		$body .= '<w:p>';
		foreach ( $para as $seg ) {
			$text = isset( $seg['text'] ) ? $seg['text'] : '';
			$esc  = htmlspecialchars( $text, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
			$rpr  = ! empty( $seg['bold'] ) ? '<w:rPr><w:b/></w:rPr>' : '';
			if ( ! empty( $seg['href'] ) ) {
				$rid          = 'rId' . ( $rid_counter++ );
				$rels[ $rid ] = $seg['href'];
				$link_rpr     = '<w:rPr><w:rStyle w:val="Hyperlink"/>' . ( ! empty( $seg['bold'] ) ? '<w:b/>' : '' ) . '</w:rPr>';
				$body        .= '<w:hyperlink r:id="' . esc_attr( $rid ) . '" w:history="1"><w:r>' . $link_rpr . '<w:t xml:space="preserve">' . $esc . '</w:t></w:r></w:hyperlink>';
			} else {
				$body .= '<w:r>' . $rpr . '<w:t xml:space="preserve">' . $esc . '</w:t></w:r>';
			}
		}
		$body .= '</w:p>';
	}

	$document_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
		. '<w:body>' . $body . '<w:sectPr/></w:body></w:document>';

	$rels_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
	foreach ( $rels as $rid => $target ) {
		$rels_xml .= '<Relationship Id="' . esc_attr( $rid ) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink" Target="' . esc_attr( $target ) . '" TargetMode="External"/>';
	}
	$rels_xml .= '</Relationships>';

	$content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
		. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
		. '<Default Extension="xml" ContentType="application/xml"/>'
		. '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
		. '</Types>';

	$root_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
		. '</Relationships>';

	$tmp = wp_tempnam( 'seobulkkit-sample.docx' );
	if ( ! $tmp ) {
		return false;
	}
	$zip = new ZipArchive();
	if ( $zip->open( $tmp, ZipArchive::OVERWRITE ) !== true ) {
		return false;
	}
	$zip->addFromString( '[Content_Types].xml', $content_types );
	$zip->addFromString( '_rels/.rels', $root_rels );
	$zip->addFromString( 'word/document.xml', $document_xml );
	$zip->addFromString( 'word/_rels/document.xml.rels', $rels_xml );
	$zip->close();

	return $tmp;
}

function seobulkkit_send_sample_docx( $paragraphs, $filename ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_sample' );

	$tmp = seobulkkit_build_sample_docx( $paragraphs );
	if ( ! $tmp || ! file_exists( $tmp ) ) {
		wp_die( 'Could not generate the sample DOCX on this server (the ZipArchive PHP extension may be missing). Please use the sample CSV instead.' );
	}

	nocache_headers();
	header( 'Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	wp_delete_file( $tmp );
	exit;
}

function seobulkkit_fnr_sample_docx_paragraphs() {
	return array(
		array( array( 'text' => 'Find & Replace - Sample Interlinking Suggestions', 'bold' => true ) ),
		array( array( 'text' => 'Note: labels (Page URL / Find With / Replace With) accept a colon, dash, or en dash after them - this note line itself is ignored since it matches none of them.' ) ),

		array( array( 'text' => 'Page URL: https://example.com/services/' ) ),
		array( array( 'text' => 'Find With: We offer 24/7 customer support.' ) ),
		array( array( 'text' => 'Replace With: We offer 24/7 customer support and live chat.' ) ),

		array( array( 'text' => 'Page URL: https://example.com/about/' ) ),
		array( array( 'text' => 'Find With: Our team has over 20 years of combined industry experience.' ) ),
		array(
			array( 'text' => 'Replace With: Our team has over 20 years of combined ' ),
			array( 'text' => 'industry experience', 'href' => 'https://example.com/services/' ),
			array( 'text' => '.' ),
		),

		array( array( 'text' => 'Page URL: https://example.com/contact/' ) ),
		array(
			array( 'text' => 'Find With: ' ),
			array( 'text' => 'reach out to us', 'href' => 'https://example.com/old-contact/' ),
		),
		array( array( 'text' => 'Replace With: reach out to us' ) ),

		array( array( 'text' => 'Page URL: https://example.com/blog/' ) ),
		array(
			array( 'text' => 'Find With: ' ),
			array( 'text' => 'read more here', 'href' => 'https://example.com/old-post/' ),
		),
		array(
			array( 'text' => 'Replace With: ' ),
			array( 'text' => 'read more here', 'href' => 'https://example.com/new-post/' ),
		),
	);
}

add_action( 'admin_post_seobulkkit_sample_fnr_docx', function () {
	seobulkkit_send_sample_docx( seobulkkit_fnr_sample_docx_paragraphs(), 'sample-find-replace.docx' );
} );

function seobulkkit_schema_sample_docx_paragraphs() {
	$json_lines_1 = array(
		'{',
		'  "@context": "https://schema.org",',
		'  "@type": "LocalBusiness",',
		'  "name": "Example Business",',
		'  "url": "https://example.com/contact/",',
		'  "telephone": "+1-555-0100",',
		'  "address": {',
		'    "@type": "PostalAddress",',
		'    "streetAddress": "123 Main St",',
		'    "addressLocality": "Anytown"',
		'  }',
		'}',
	);

	$paragraphs = array(
		array( array( 'text' => 'Schema - Sample JSON-LD Import', 'bold' => true ) ),
		array( array( 'text' => 'Note: a Page URL line, then a <script type="application/ld+json"> block immediately after it, one JSON line per paragraph.' ) ),

		array( array( 'text' => 'Page URL - https://example.com/contact/' ) ),
		array( array( 'text' => '<script type="application/ld+json">' ) ),
	);
	foreach ( $json_lines_1 as $line ) {
		$paragraphs[] = array( array( 'text' => $line ) );
	}
	$paragraphs[] = array( array( 'text' => '</script>' ) );

	$paragraphs[] = array( array( 'text' => 'URL: https://example.com/about/' ) );
	$paragraphs[] = array( array( 'text' => '<script type="application/ld+json">' ) );
	$paragraphs[] = array( array( 'text' => '{"@context":"https://schema.org","@type":"AboutPage","name":"About Example Business"}' ) );
	$paragraphs[] = array( array( 'text' => '</script>' ) );

	return $paragraphs;
}

add_action( 'admin_post_seobulkkit_sample_schema_docx', function () {
	seobulkkit_send_sample_docx( seobulkkit_schema_sample_docx_paragraphs(), 'sample-schema.docx' );
} );

/**
 * Decode a post/term title for plain-text CSV cells.
 * WordPress stores smart-quotes and special chars as HTML entities (&#8217; etc.);
 * this converts them to actual UTF-8 characters before writing to the spreadsheet.
 */
function seobulkkit_csv_title( $raw ) {
	return html_entity_decode( wp_strip_all_tags( (string) $raw ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

function seobulkkit_send_sample( $which ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_sample' );

	$names = array( 'meta' => 'sample-seo-meta.csv', 'alt' => 'sample-alt-text.csv', 'links' => 'sample-link-fixer.csv', 'anchor' => 'sample-anchor-text-fixer.csv', 'h1' => 'sample-h1-fixer.csv', 'fnr' => 'sample-find-replace.csv', 'schema' => 'sample-schema.csv', 'media' => 'sample-media-replace.csv', 'canonical' => 'sample-canonical.csv' );
	$name  = isset( $names[ $which ] ) ? $names[ $which ] : 'sample.csv';

	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	echo "\xEF\xBB\xBF"; // BOM so Excel reads UTF-8 cleanly

	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( $which === 'alt' ) {
		fputcsv( $out, array( 'Image URL', 'Alt Text' ) );
		fputcsv( $out, array( 'https://example.com/wp-content/uploads/2025/01/team-photo.jpg', 'Our team standing outside the main office' ) );
		fputcsv( $out, array( 'https://example.com/wp-content/uploads/2025/01/product-1024x768.jpg', 'Blue widget product on a white background' ) );
		fputcsv( $out, array( 'https://example.com/wp-content/uploads/2025/01/logo.png', 'Brand company logo' ) );
	} elseif ( $which === 'links' ) {
		fputcsv( $out, array( 'Source URL', 'Current URL', 'Need to Replace With' ) );
		fputcsv( $out, array( 'https://example.com/', 'https://example.com/old-page/', 'https://example.com/new-page/' ) );
		fputcsv( $out, array( 'https://example.com/', 'https://example.com/dead-link/', 'Remove This URL' ) );
		fputcsv( $out, array( 'https://example.com/', 'https://example.com/leave-this-one/', '' ) );
		fputcsv( $out, array( 'https://example.com/', 'https://example.com/wp-content/uploads/old-image.jpg', 'https://example.com/wp-content/uploads/new-image.jpg' ) );
	} elseif ( $which === 'anchor' ) {
		fputcsv( $out, array( 'Page URL', 'Current Anchor Text', 'Current Hyperlink', 'New Anchor Text', 'New Hyperlink' ) );
		fputcsv( $out, array( 'https://example.com/page/', 'buy now', 'https://example.com/contact/', '', 'https://example.com/shop/' ) );
		fputcsv( $out, array( 'https://example.com/page/', 'click here', 'https://example.com/old-page/', 'Shop All Products', '' ) );
		fputcsv( $out, array( 'https://example.com/page/', 'read more', 'https://example.com/wrong/', 'Read Our Blog', 'https://example.com/blog/' ) );
		fputcsv( $out, array( 'https://example.com/page/', 'customer service', 'https://example.com/contact/', '', 'Remove This URL' ) );
	} elseif ( $which === 'h1' ) {
		fputcsv( $out, array( 'Page URL', 'Action', 'H1 Text', 'Convert To' ) );
		fputcsv( $out, array( 'URL', 'Action', 'H1 Text', 'Find Text / Convert To' ) );
		fputcsv( $out, array( 'https://example.com/page-with-many-h1s/', 'fix-multiple', '', 'h2' ) );
		fputcsv( $out, array( 'https://example.com/page-intro-as-h1/', 'fix-multiple', '', 'p' ) );
		fputcsv( $out, array( 'https://example.com/page-h1-should-be-text/', 'to-paragraph', '', '' ) );
		fputcsv( $out, array( 'https://example.com/page-missing-h1/', 'add-h1', 'This Is The New H1 Heading', '' ) );
		fputcsv( $out, array( 'https://example.com/page-wrong-h1-text/', 'rename-h1', 'Correct H1 Text', 'Old H1 Text To Replace' ) );
		fputcsv( $out, array( 'https://example.com/page-with-h2-as-title/', 'promote-to-h1', 'New H1 Text', 'Existing H2 Text To Promote' ) );
	} elseif ( $which === 'fnr' ) {
		fputcsv( $out, array( 'URL', 'Find Text', 'Replace With', 'Old URL', 'New URL', 'Anchor Text', 'Case Sensitive' ) );
		fputcsv( $out, array( 'https://example.com/about/', 'free delivery on orders over $50', 'free delivery on orders over $45', '', '', '', '' ) );
		fputcsv( $out, array( 'https://example.com/services/', '<strong>old company name</strong>', '<strong>new company name</strong>', '', '', '', '' ) );
		fputcsv( $out, array( 'https://example.com/contact/', 'Summer sale ends Sunday', 'Summer sale ends Monday', '', '', '', 'yes' ) );
		fputcsv( $out, array( 'https://example.com/page/', '', '', 'http://old-domain.com/page', 'https://new-domain.com/page', 'Visit our new page', '' ) );
		fputcsv( $out, array( 'https://example.com/blog/', '', '', 'https://partner-site.com/old', 'https://partner-site.com/new', '', '' ) );
		fputcsv( $out, array( '*', 'CHAS and SSIP', 'IFC and Constructionline', '', '', '', '' ) );
	} elseif ( $which === 'media' ) {
		fputcsv( $out, array( 'Old Image URL', 'New Image URL' ) );
		fputcsv( $out, array( 'https://example.com/wp-content/uploads/2024/01/old-product-photo.jpg', 'https://example.com/wp-content/uploads/2025/01/new-product-photo.webp' ) );
		fputcsv( $out, array( 'https://example.com/wp-content/uploads/2024/01/old-hero-image.jpg', 'https://example.com/wp-content/uploads/2025/01/new-hero-image.webp' ) );
	} elseif ( $which === 'schema' ) {
		fputcsv( $out, array( 'URL', 'Schema JSON' ) );
		fputcsv( $out, array( 'https://example.com/contact/', '{"@context":"https://schema.org","@type":"LocalBusiness","name":"Example Business","url":"https://example.com/contact/","telephone":"+1-555-0100"}' ) );
		fputcsv( $out, array( 'https://example.com/about/', '{"@context":"https://schema.org","@type":"AboutPage","name":"About Example Business"}' ) );
	} elseif ( $which === 'canonical' ) {
		fputcsv( $out, array( 'URL', 'Canonical URL' ) );
		fputcsv( $out, array( 'https://example.com/page/', 'https://example.com/page/' ) );
		fputcsv( $out, array( 'https://example.com/duplicate-page/', 'https://example.com/page/' ) );
		fputcsv( $out, array( 'https://example.com/paginated/?page=2', 'https://example.com/paginated/' ) );
		fputcsv( $out, array( 'https://example.com/clear-this-canonical/', '' ) );
	} else {
		fputcsv( $out, array( 'URL', 'Meta Title', 'Meta Description', 'Focus Keyword', 'Need to Add Noindex?', 'Need to Remove from Sitemap?' ) );
		fputcsv( $out, array( 'https://example.com/', 'Home Page Title | Brand', 'Welcome to Brand, your trusted local experts. Get a free quote online today.', 'brand homepage', '', '' ) );
		fputcsv( $out, array( 'https://example.com/about/', 'About Us | Brand', 'Learn about our team, our story and what we stand for.', 'about brand', '', '' ) );
		fputcsv( $out, array( 'https://example.com/services/', '', 'Description only on this row; the blank title cell keeps the existing title.', '', '', '' ) );
		fputcsv( $out, array( 'https://example.com/orphaned-lesson/', '', '', '', 'yes', 'yes' ) );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}


/* ===================== TAB 1: SEO META ===================== */
define( 'SEOBULKKIT_META_OPTION_KEY', 'seobulkkit_seo_import_job' );
define( 'SEOBULKKIT_META_AJAX_ACTION', 'seobulkkit_meta_process_batch' );
define( 'SEOBULKKIT_META_DEFAULT_BATCH', 5 );

/* ============================================================
 * 1. ADMIN MENU
 * ============================================================ */
/* ============================================================
 * 2. DETECT ACTIVE SEO PLUGINS
 * ============================================================ */
function seobulkkit_meta_active_plugins() {
	$plugins = array();
	if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
		$plugins[] = 'Yoast SEO';
	}
	if ( class_exists( 'RankMath' ) ) {
		$plugins[] = 'Rank Math';
	}
	if ( function_exists( 'aioseo' ) || defined( 'AIOSEO_VERSION' ) ) {
		$plugins[] = 'All in One SEO';
	}
	if ( defined( 'SEOPRESS_VERSION' ) ) {
		$plugins[] = 'SEOPress';
	}
	if ( seobulkkit_meta_smartcrawl_active() ) {
		$plugins[] = 'SmartCrawl';
	}
	if ( seobulkkit_meta_tsf_active() ) {
		$plugins[] = 'The SEO Framework';
	}
	if ( seobulkkit_meta_siteseo_active() ) {
		$plugins[] = 'SiteSEO';
	}
	if ( seobulkkit_meta_beyondseo_active() ) {
		$plugins[] = 'BeyondSEO';
	}
	return $plugins;
}

function seobulkkit_meta_smartcrawl_active() {
	return (
		defined( 'SMARTCRAWL_VERSION' )
		|| defined( 'WDS_VERSION' )
		|| class_exists( '\\SmartCrawl\\Loader' )
		|| class_exists( 'Smartcrawl_Loader' )
	);
}

function seobulkkit_meta_tsf_active() {
	return (
		defined( 'THE_SEO_FRAMEWORK_VERSION' )
		|| function_exists( 'the_seo_framework' )
		|| function_exists( 'tsf' )
	);
}

function seobulkkit_meta_siteseo_active() {
	// SiteSEO defines SITESEO_VERSION in its init.php
	return defined( 'SITESEO_VERSION' );
}

function seobulkkit_meta_beyondseo_active() {
	// BeyondSEO (by rankingCoach) defines RANKINGCOACH_FILE in its main bootstrap file.
	return defined( 'RANKINGCOACH_FILE' ) || class_exists( 'RankingCoach\\Inc\\Core\\Base\\BaseConstants' );
}

/* ============================================================
 * 2b. READ EXISTING META (the "before" snapshot)
 * Returns array( 'title' => string, 'desc' => string ) using the
 * first active plugin that has a value for each field.
 * ============================================================ */
function seobulkkit_meta_get_existing_meta( $type, $id, $taxonomy = null ) {
	$title = '';
	$desc  = '';
	$kw    = '';

	$pick = function ( $current, $candidate ) {
		return ( $current === '' && $candidate !== '' && $candidate !== null ) ? $candidate : $current;
	};

	if ( $type === 'post' ) {
		// Yoast — only if active (prevents reading stale meta from a previously installed Yoast)
		if ( defined( 'WPSEO_VERSION' ) ) {
			$title = $pick( $title, get_post_meta( $id, '_yoast_wpseo_title', true ) );
			$desc  = $pick( $desc,  get_post_meta( $id, '_yoast_wpseo_metadesc', true ) );
			$kw    = $pick( $kw,    get_post_meta( $id, '_yoast_wpseo_focuskw', true ) );
		}
		// Rank Math — only if active
		if ( class_exists( 'RankMath' ) ) {
			$title = $pick( $title, get_post_meta( $id, 'rank_math_title', true ) );
			$desc  = $pick( $desc,  get_post_meta( $id, 'rank_math_description', true ) );
			$kw    = $pick( $kw,    get_post_meta( $id, 'rank_math_focus_keyword', true ) );
		}
		// SEOPress — only if active
		if ( defined( 'SEOPRESS_VERSION' ) || class_exists( 'SeoPress_Admin_Init' ) ) {
			$title = $pick( $title, get_post_meta( $id, '_seopress_titles_title', true ) );
			$desc  = $pick( $desc,  get_post_meta( $id, '_seopress_titles_desc', true ) );
			$kw    = $pick( $kw,    get_post_meta( $id, '_seopress_analysis_target_kw', true ) );
		}
		// SmartCrawl — only if active
		if ( defined( 'WDS_VERSION' ) || class_exists( 'Smartcrawl_Init' ) ) {
			$title = $pick( $title, get_post_meta( $id, '_wds_title', true ) );
			$desc  = $pick( $desc,  get_post_meta( $id, '_wds_metadesc', true ) );
		}
		// The SEO Framework — only if active
		if ( function_exists( 'the_seo_framework' ) ) {
			$title = $pick( $title, get_post_meta( $id, '_genesis_title', true ) );
			$desc  = $pick( $desc,  get_post_meta( $id, '_genesis_description', true ) );
		}
		// SiteSEO — only if active
		if ( seobulkkit_meta_siteseo_active() ) {
			$title = $pick( $title, get_post_meta( $id, '_siteseo_titles_title', true ) );
			$desc  = $pick( $desc,  get_post_meta( $id, '_siteseo_titles_desc', true ) );
			$kw    = $pick( $kw,    get_post_meta( $id, '_siteseo_analysis_target_kw', true ) );
		}
		// BeyondSEO — query the custom table directly; get_post_meta() cannot be used
		// here because BeyondSEO's filterPostMetadata hook (which bridges that meta key
		// to the custom table) only fires when BeyondSEO's module is fully initialized,
		// and that does not happen during the plugin's AJAX batch context.
		if ( seobulkkit_meta_beyondseo_active() ) {
			global $wpdb;
			$bseo_tbl     = $wpdb->prefix . 'rankingcoach_metatags';
			$bseo_tbl_esc = esc_sql( $bseo_tbl );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- BeyondSEO stores meta in its own table; direct read is required.
			$bseo_rows = $wpdb->get_results( $wpdb->prepare(
				"SELECT type, template FROM `{$bseo_tbl_esc}` WHERE post_id = %d AND type IN ('title','description','keywords')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $bseo_tbl_esc is esc_sql()-wrapped.
				$id
			) );
			if ( $bseo_rows ) {
				$bseo_map = array();
				foreach ( $bseo_rows as $bseo_row ) {
					$bseo_map[ $bseo_row->type ] = $bseo_row->template;
				}
				$title = $pick( $title, $bseo_map['title'] ?? '' );
				$desc  = $pick( $desc,  $bseo_map['description'] ?? '' );
				if ( isset( $bseo_map['keywords'] ) ) {
					$bseo_kw = json_decode( $bseo_map['keywords'], true );
					$kw      = $pick( $kw, is_array( $bseo_kw ) ? ( $bseo_kw['primaryKeyword'] ?? '' ) : '' );
				}
			}
		}
		// AIOSEO
		if ( ( $title === '' || $desc === '' ) && class_exists( '\\AIOSEO\\Plugin\\Common\\Models\\Post' ) ) {
			try {
				$ap = \AIOSEO\Plugin\Common\Models\Post::getPost( $id );
				if ( $ap ) {
					$title = $pick( $title, isset( $ap->title ) ? $ap->title : '' );
					$desc  = $pick( $desc,  isset( $ap->description ) ? $ap->description : '' );
				}
			} catch ( \Throwable $e ) {}
		}
	} else {
		// Rank Math terms
		if ( class_exists( 'RankMath' ) ) {
			$title = $pick( $title, get_term_meta( $id, 'rank_math_title', true ) );
			$desc  = $pick( $desc,  get_term_meta( $id, 'rank_math_description', true ) );
			$kw    = $pick( $kw,    get_term_meta( $id, 'rank_math_focus_keyword', true ) );
		}
		// SEOPress terms
		if ( defined( 'SEOPRESS_VERSION' ) || class_exists( 'SeoPress_Admin_Init' ) ) {
			$title = $pick( $title, get_term_meta( $id, '_seopress_titles_title', true ) );
			$desc  = $pick( $desc,  get_term_meta( $id, '_seopress_titles_desc', true ) );
			$kw    = $pick( $kw,    get_term_meta( $id, '_seopress_analysis_target_kw', true ) );
		}
		// SmartCrawl terms
		if ( defined( 'WDS_VERSION' ) || class_exists( 'Smartcrawl_Init' ) ) {
			$title = $pick( $title, get_term_meta( $id, '_wds_title', true ) );
			$desc  = $pick( $desc,  get_term_meta( $id, '_wds_metadesc', true ) );
		}
		// SiteSEO terms
		if ( seobulkkit_meta_siteseo_active() ) {
			$title = $pick( $title, get_term_meta( $id, '_siteseo_titles_title', true ) );
			$desc  = $pick( $desc,  get_term_meta( $id, '_siteseo_titles_desc', true ) );
			$kw    = $pick( $kw,    get_term_meta( $id, '_siteseo_analysis_target_kw', true ) );
		}
		// Yoast term meta (option array) — only if active
		if ( ( $title === '' || $desc === '' || $kw === '' ) && defined( 'WPSEO_VERSION' ) ) {
			$tax_meta = get_option( 'wpseo_taxonomy_meta', array() );
			if ( is_array( $tax_meta ) && isset( $tax_meta[ $taxonomy ][ $id ] ) ) {
				$title = $pick( $title, isset( $tax_meta[ $taxonomy ][ $id ]['wpseo_title'] )   ? $tax_meta[ $taxonomy ][ $id ]['wpseo_title']   : '' );
				$desc  = $pick( $desc,  isset( $tax_meta[ $taxonomy ][ $id ]['wpseo_desc'] )    ? $tax_meta[ $taxonomy ][ $id ]['wpseo_desc']    : '' );
				$kw    = $pick( $kw,    isset( $tax_meta[ $taxonomy ][ $id ]['wpseo_focuskw'] ) ? $tax_meta[ $taxonomy ][ $id ]['wpseo_focuskw'] : '' );
			}
		}
	}

	// Yoast indexable fallback: when no plugin-specific meta was found, read the
	// effective value Yoast actually serves (covers global-template defaults).
	if ( ( $title === '' || $desc === '' || $kw === '' ) && defined( 'WPSEO_VERSION' ) ) {
		global $wpdb;
		$tbl     = $wpdb->prefix . 'yoast_indexable';
		$tbl_esc = esc_sql( $tbl ); // safe to interpolate as an identifier.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- existence check on Yoast indexable table.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tbl ) ) === $tbl ) {
			$idx_type = ( $type === 'post' ) ? 'post' : 'term';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- per-object Yoast fallback read.
			$row = $wpdb->get_row( $wpdb->prepare(
				"SELECT title, description, primary_focus_keyword FROM `{$tbl_esc}` WHERE object_id = %d AND object_type = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $tbl_esc is esc_sql()-wrapped.
				(int) $id, $idx_type
			) );
			if ( $row ) {
				$title = $pick( $title, isset( $row->title )                 ? $row->title                 : '' );
				$desc  = $pick( $desc,  isset( $row->description )           ? $row->description           : '' );
				$kw    = $pick( $kw,    isset( $row->primary_focus_keyword ) ? $row->primary_focus_keyword : '' );
			}
		}
	}

	return array( 'title' => (string) $title, 'desc' => (string) $desc, 'kw' => (string) $kw );
}

/* ============================================================
 * 3. URL -> OBJECT RESOLVER
 * Returns: array( 'type' => 'post'|'term', 'id' => int,
 *                 'taxonomy' => string|null ) or false
 * ============================================================ */
function seobulkkit_meta_resolve_url( $raw_url ) {
	$raw_url = trim( $raw_url );
	// Strip stray sentence-ending punctuation some CSV/DOCX sources leave
	// attached to a URL (e.g. "...new-order/." when the URL was the last
	// word of a sentence) — never legitimately part of a WordPress permalink.
	$raw_url = rtrim( $raw_url, '.,;:!?' );
	if ( $raw_url === '' ) {
		return false;
	}

	// Normalise scheme + host to this site so http/https and
	// www/non-www mismatches in the CSV still match.
	$home      = home_url();
	$home_parts = wp_parse_url( $home );
	$url_parts  = wp_parse_url( $raw_url );

	if ( empty( $url_parts['path'] ) && ! empty( $url_parts['host'] ) ) {
		$url_parts['path'] = '/';
	}

	$path  = isset( $url_parts['path'] ) ? $url_parts['path'] : $raw_url;
	$rebuilt = trailingslashit( $home ) . ltrim( $path, '/' );
	$rebuilt = preg_replace( '#(?<!:)//+#', '/', $rebuilt );

	// (a) Static front page or home URL.
	$path_only = trim( $path, '/' );
	if ( $path_only === '' ) {
		$front = (int) get_option( 'page_on_front' );
		if ( $front ) {
			return array( 'type' => 'post', 'id' => $front, 'taxonomy' => null );
		}
		return false; // posts page / blog index has no editable post object
	}

	// (b) Posts, pages, custom post types via WordPress rewrite rules.
	$post_id = url_to_postid( $rebuilt );
	if ( ! $post_id ) {
		$post_id = url_to_postid( $raw_url );
	}
	if ( $post_id ) {
		return array( 'type' => 'post', 'id' => $post_id, 'taxonomy' => null );
	}

	// (b1) WordPress blog posts ('post' type) — url_to_postid() can return 0 for
	// individual blog posts when a "Posts page" is configured (Settings > Reading),
	// because WordPress registers conflicting rewrite rules for the /blog/ prefix.
	// get_page_by_path() uses WordPress's own slug lookup and is not affected by
	// rewrite-rule issues, so it reliably catches these cases.
	$path_slug = basename( untrailingslashit( $path_only ) );
	if ( $path_slug !== '' ) {
		$blog_post = get_page_by_path( $path_slug, OBJECT, 'post' );
		if ( $blog_post && 'publish' === $blog_post->post_status ) {
			$bp_link = get_permalink( $blog_post->ID );
			if ( $bp_link ) {
				$bp_path = trim( (string) wp_parse_url( $bp_link, PHP_URL_PATH ), '/' );
				if ( $bp_path === $path_only ) {
					return array( 'type' => 'post', 'id' => (int) $blog_post->ID, 'taxonomy' => null );
				}
			}
		}
	}

	// (b1b) Hierarchical path lookup — handles child pages (/parent/child/) and
	// hierarchical CPTs. Tries get_page_by_path() with the FULL path for every
	// registered post type so /area/atlantic-seaboard/ resolves whether it is a
	// child page or a CPT post with a parent-slug rewrite prefix.
	if ( strpos( $path_only, '/' ) !== false ) {
		$all_types = get_post_types( array(), 'names' );
		$skip_internal = array( 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset',
			'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part',
			'wp_global_styles', 'wp_navigation', 'attachment' );
		foreach ( $all_types as $pt ) {
			if ( in_array( $pt, $skip_internal, true ) ) {
				continue;
			}
			$hier_post = get_page_by_path( $path_only, OBJECT, $pt );
			if ( $hier_post && in_array( $hier_post->post_status, array( 'publish', 'private' ), true ) ) {
				return array( 'type' => 'post', 'id' => (int) $hier_post->ID, 'taxonomy' => null );
			}
		}
	}

	// (b2) Fallback: url_to_postid() misses many custom post types because their
	// rewrite rules are not registered at the time the resolver runs (e.g. CPTs
	// built by page builders, WPCode snippets, or plugins without flush).
	// Try matching the last path segment as a post_name across ALL publicly-queryable
	// post types. Use both 'public' and 'publicly_queryable' so CPTs registered with
	// publicly_queryable => true but public => false are included (common for CPTs
	// that are accessible on the frontend but hidden from admin menus/searches).
	$slug      = basename( untrailingslashit( $path_only ) );
	$cpt_names = array_unique( array_merge(
		array_values( get_post_types( array( 'public'              => true ), 'names' ) ),
		array_values( get_post_types( array( 'publicly_queryable'  => true ), 'names' ) )
	) );
	if ( ! empty( $slug ) && ! empty( $cpt_names ) ) {
		global $wpdb;
		// Build a fully prepared IN() clause: one %s placeholder per post type so
		// every value is passed through $wpdb->prepare() rather than interpolated.
		$cpt_list     = array_values( $cpt_names );
		$placeholders = implode( ', ', array_fill( 0, count( $cpt_list ), '%s' ) );

		$cache_key = 'seobulkkit_resolve_' . md5( $slug . '|' . implode( ',', $cpt_list ) );
		$found     = wp_cache_get( $cache_key, 'seo_bulk_kit' );
		if ( false === $found ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- no core API resolves an arbitrary slug across all public CPTs; result is cached below.
			$found = $wpdb->get_row(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- {$placeholders} holds only %s tokens (one per post type); every value is passed to prepare(). {$wpdb->posts} is a safe core property.
					"SELECT ID, post_name, post_type FROM {$wpdb->posts} WHERE post_name = %s AND post_type IN ( {$placeholders} ) AND post_status = 'publish' LIMIT 1",
					array_merge( array( $slug ), $cpt_list )
				)
			);
			wp_cache_set( $cache_key, $found, 'seo_bulk_kit', 300 );
		}
		if ( $found ) {
			// Verify the resolved permalink actually matches the requested path
			// to avoid a false positive when two CPTs share the same slug.
			$permalink = get_permalink( (int) $found->ID );
			if ( $permalink ) {
				$resolved_path = trim( (string) wp_parse_url( $permalink, PHP_URL_PATH ), '/' );
				if ( $resolved_path === $path_only ) {
					return array( 'type' => 'post', 'id' => (int) $found->ID, 'taxonomy' => null );
				}
			}
			// Permalink didn't match — hold this as a fallback but check taxonomies first.
			// A URL like /product-category/beer/ shares the slug "beer" with a product post,
			// so we must not return the post here without giving taxonomy terms a chance.
			$cpt_fallback = array( 'type' => 'post', 'id' => (int) $found->ID, 'taxonomy' => null );
		}

		// (b3) Some CPTs use a path prefix, e.g. /services/bridgestone-tyres/.
		// If the slug alone did not match, try the full path broken into segments.
		$segments = array_filter( explode( '/', $path_only ) );
		if ( count( $segments ) > 1 ) {
			$last_slug   = end( $segments );
			$cache_key2  = 'seobulkkit_resolve_' . md5( $last_slug . '|' . implode( ',', $cpt_list ) );
			$found2      = wp_cache_get( $cache_key2, 'seo_bulk_kit' );
			if ( false === $found2 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- no core API resolves an arbitrary slug across all public CPTs; result is cached below.
				$found2 = $wpdb->get_row(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- {$placeholders} holds only %s tokens (one per post type); every value is passed to prepare(). {$wpdb->posts} is a safe core property.
						"SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type IN ( {$placeholders} ) AND post_status = 'publish' LIMIT 1",
						array_merge( array( $last_slug ), $cpt_list )
					)
				);
				wp_cache_set( $cache_key2, $found2, 'seo_bulk_kit', 300 );
			}
			if ( $found2 ) {
				// Also hold as fallback; check taxonomies first.
				if ( ! isset( $cpt_fallback ) ) {
					$cpt_fallback = array( 'type' => 'post', 'id' => (int) $found2->ID, 'taxonomy' => null );
				}
			}
		}
	}
	// (b4) Last-resort DB query: search ALL non-internal post types regardless of
	// public/publicly_queryable registration. Catches CPTs with public => false AND
	// publicly_queryable => false that still have accessible front-end URLs (e.g.
	// registered by a theme or plugin that sets its own rewrite rules manually).
	if ( ! isset( $cpt_fallback ) && ! empty( $slug ) ) {
		global $wpdb;
		$skip_types   = array( 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset',
			'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part',
			'wp_global_styles', 'wp_navigation', 'attachment' );
		$skip_ph      = implode( ', ', array_fill( 0, count( $skip_types ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$any_post = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_status = 'publish' AND post_type NOT IN ( {$skip_ph} ) LIMIT 1",
				array_merge( array( $slug ), $skip_types )
			)
		);
		if ( $any_post ) {
			$cpt_fallback = array( 'type' => 'post', 'id' => (int) $any_post->ID, 'taxonomy' => null );
		}
	}

	// (c) Taxonomy terms (category, tag, product_cat, and any other public taxonomy).
	// Checked BEFORE the CPT fallback so /product-category/beer/ resolves to the
	// taxonomy term even when a product with slug "beer" also exists.
	$taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
	foreach ( $taxonomies as $tax ) {
		$term = get_term_by( 'slug', $slug, $tax );
		if ( $term && ! is_wp_error( $term ) ) {
			$link = get_term_link( $term, $tax );
			if ( ! is_wp_error( $link ) ) {
				$link_path = trim( (string) wp_parse_url( $link, PHP_URL_PATH ), '/' );
				if ( $link_path === $path_only ) {
					return array( 'type' => 'term', 'id' => (int) $term->term_id, 'taxonomy' => $tax );
				}
			}
		}
	}

	// (d) CPT fallback: slug matched a post but permalink path didn't match exactly
	// (e.g. a CPT with a base prefix like /services/detail/). Taxonomy check above
	// already ran and found nothing, so it is safe to return the CPT post now.
	if ( isset( $cpt_fallback ) ) {
		return $cpt_fallback;
	}

	return false;
}

/* ============================================================
 * 4. WRITE META TO EVERY ACTIVE SEO PLUGIN
 * ============================================================ */
 
 /**
 * Normalize Yoast variable placeholders before writing to the database.
 * Yoast stores variables as %%variable%% (double percent signs).
 * This converts single %variable% → %%variable%% so that CSVs using
 * either format always save in the correct Yoast database format.
 * Already-doubled %%variable%% values are left untouched.
 */

function seobulkkit_normalize_yoast_vars( $value ) {
    // Match %word% only when NOT already surrounded by extra % signs.
    return preg_replace( '/(?<!%)%([a-z][a-z0-9_]*)%(?!%)/', '%%$1%%', $value );
}

/**
 * Clear page caches from common caching plugins after bulk meta updates.
 * Called once when a batch job finishes (done: true).
 */
function seobulkkit_clear_page_caches() {
	// Buffer any output from cache plugins so it does not corrupt the AJAX JSON response.
	ob_start();
	try {
		// WP Rocket
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'rocket_clean_minify' ) ) {
			rocket_clean_minify();
		}
		// WP Fastest Cache
		if ( class_exists( 'WpFastestCache' ) ) {
			$wpfc = new WpFastestCache();
			$wpfc->deleteCache();
		}
		// W3 Total Cache
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		// WP Super Cache
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		// LiteSpeed Cache
		if ( class_exists( 'LiteSpeed_Cache_API' ) && method_exists( 'LiteSpeed_Cache_API', 'purge_all' ) ) {
			LiteSpeed_Cache_API::purge_all();
		}
		// Autoptimize
		if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
			autoptimizeCache::clearall();
		}
	} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- swallow cache-plugin exceptions
		// Cache clearing is best-effort; never let it break the AJAX response.
	}
	ob_end_clean();
}

/**
 * Sync updated title/description into Yoast's indexable table.
 * Yoast 14+ serves <title> and <meta description> from yoast_indexable, not
 * directly from post meta / wpseo_taxonomy_meta, so we must update it too —
 * exactly as Yoast's own admin save does.
 *
 * Strategy: UPDATE the existing row directly (immediate effect, no rebuild lag).
 * If no row exists yet, DELETE is a no-op and Yoast will create the indexable
 * from the updated meta on the next front-end request.
 *
 * @param int    $object_id   Post ID or term ID.
 * @param string $object_type 'post' or 'term'.
 * @param string $title       Raw Yoast title (with %%sep%% etc.), empty to skip.
 * @param string $desc        Raw Yoast description, empty to skip.
 */
function seobulkkit_yoast_clear_indexable( $object_id, $object_type, $title = '', $desc = '', $kw = '' ) {
	if ( ! defined( 'WPSEO_VERSION' ) ) {
		return;
	}
	global $wpdb;
	$table     = $wpdb->prefix . 'yoast_indexable';
	$table_esc = esc_sql( $table ); // safe to interpolate as an identifier.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check on Yoast table existence.
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
		return;
	}

	$data   = array();
	$format = array();
	if ( $title !== '' ) { $data['title'] = $title; $format[] = '%s'; }
	if ( $desc !== '' )  { $data['description'] = $desc; $format[] = '%s'; }
	if ( $kw !== '' )    { $data['primary_focus_keyword'] = $kw; $format[] = '%s'; }

	if ( ! empty( $data ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$updated = $wpdb->update(
			$table,
			$data,
			array( 'object_id' => (int) $object_id, 'object_type' => $object_type ),
			$format,
			array( '%d', '%s' )
		);
		if ( $updated !== false ) {
			// Clear the stale SEO score so the post list shows "not analysed" rather
			// than a cached score that no longer reflects the updated keyword/title.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( $wpdb->prepare(
				"UPDATE `{$table_esc}` SET `primary_focus_keyword_score` = NULL WHERE `object_id` = %d AND `object_type` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table_esc is esc_sql()-wrapped.
				(int) $object_id, $object_type
			) );
		}
		// If no row existed yet, delete (no-op) so Yoast builds it fresh from meta.
		if ( $updated === 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->delete( $table, array( 'object_id' => (int) $object_id, 'object_type' => $object_type ), array( '%d', '%s' ) );
		}
	} else {
		// No title or desc — just delete so Yoast rebuilds from meta.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( $table, array( 'object_id' => (int) $object_id, 'object_type' => $object_type ), array( '%d', '%s' ) );
	}
}

function seobulkkit_meta_write_post_meta( $post_id, $title, $desc, $kw = '' ) {
	$title = trim( (string) $title );
	$desc  = trim( (string) $desc );
	$kw    = trim( (string) $kw );

	// ----- Yoast SEO -----
	if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
		if ( $title !== '' ) {
			update_post_meta( $post_id, '_yoast_wpseo_title', seobulkkit_normalize_yoast_vars( $title ) );
		}
		if ( $desc !== '' ) {
			update_post_meta( $post_id, '_yoast_wpseo_metadesc', seobulkkit_normalize_yoast_vars( $desc ) );
		}
		if ( $kw !== '' ) {
			// Yoast stores one primary keyphrase; use the first value if comma-separated.
			$yoast_kw = trim( explode( ',', $kw )[0] );
			update_post_meta( $post_id, '_yoast_wpseo_focuskw', $yoast_kw );
		}
		// Sync Yoast's indexable table so the front-end picks up the new values immediately.
		seobulkkit_yoast_clear_indexable(
			$post_id, 'post',
			$title !== '' ? seobulkkit_normalize_yoast_vars( $title ) : '',
			$desc  !== '' ? seobulkkit_normalize_yoast_vars( $desc )  : '',
			$kw    !== '' ? trim( explode( ',', $kw )[0] )            : ''
		);
	}

	// ----- Rank Math -----
	if ( class_exists( 'RankMath' ) ) {
		$rm_touched = false;
		if ( $title !== '' ) {
			update_post_meta( $post_id, 'rank_math_title', $title );
			$rm_touched = true;
		}
		if ( $desc !== '' ) {
			update_post_meta( $post_id, 'rank_math_description', $desc );
			$rm_touched = true;
		}
		if ( $kw !== '' ) {
			// Rank Math natively stores comma-separated multiple focus keywords.
			update_post_meta( $post_id, 'rank_math_focus_keyword', $kw );
			$rm_touched = true;
		}
		// Clear stale cached score so the list doesn't show wrong data after meta changes.
		if ( $rm_touched ) {
			delete_post_meta( $post_id, 'rank_math_seo_score' );
		}
	}

	// ----- SEOPress -----
	if ( defined( 'SEOPRESS_VERSION' ) || class_exists( 'SeoPress_Admin_Init' ) ) {
		if ( $title !== '' ) {
			update_post_meta( $post_id, '_seopress_titles_title', $title );
		}
		if ( $desc !== '' ) {
			update_post_meta( $post_id, '_seopress_titles_desc', $desc );
		}
		if ( $kw !== '' ) {
			update_post_meta( $post_id, '_seopress_analysis_target_kw', trim( explode( ',', $kw )[0] ) );
		}
	}

	// ----- All in One SEO (v4, custom DB table via its own model) -----
	if ( class_exists( '\\AIOSEO\\Plugin\\Common\\Models\\Post' ) ) {
		try {
			$aioseo_post = \AIOSEO\Plugin\Common\Models\Post::getPost( $post_id );
			if ( $aioseo_post ) {
				$aioseo_post->post_id = $post_id;
				if ( $title !== '' ) {
					$aioseo_post->title = $title;
				}
				if ( $desc !== '' ) {
					$aioseo_post->description = $desc;
				}
				$aioseo_post->save();
			}
		} catch ( \Throwable $e ) {
			// Fallback to legacy AIOSEO post meta if the model fails.
			if ( $title !== '' ) {
				update_post_meta( $post_id, '_aioseo_title', $title );
			}
			if ( $desc !== '' ) {
				update_post_meta( $post_id, '_aioseo_description', $desc );
			}
		}
	}

	// ----- SmartCrawl -----
	if ( seobulkkit_meta_smartcrawl_active() ) {
		if ( $title !== '' ) {
			update_post_meta( $post_id, '_wds_title', $title );
		}
		if ( $desc !== '' ) {
			update_post_meta( $post_id, '_wds_metadesc', $desc );
		}
	}

	// ----- The SEO Framework (uses legacy Genesis keys) -----
	if ( seobulkkit_meta_tsf_active() ) {
		if ( $title !== '' ) {
			update_post_meta( $post_id, '_genesis_title', $title );
			// Tell TSF the title already excludes the site name, so it outputs it verbatim.
			update_post_meta( $post_id, '_tsf_title_no_blogname', 1 );
		}
		if ( $desc !== '' ) {
			update_post_meta( $post_id, '_genesis_description', $desc );
		}
	}

	// ----- SiteSEO (forked from SEOPress, same key naming with _siteseo_ prefix) -----
	if ( seobulkkit_meta_siteseo_active() ) {
		if ( $title !== '' ) {
			update_post_meta( $post_id, '_siteseo_titles_title', $title );
		}
		if ( $desc !== '' ) {
			update_post_meta( $post_id, '_siteseo_titles_desc', $desc );
		}
		if ( $kw !== '' ) {
			update_post_meta( $post_id, '_siteseo_analysis_target_kw', trim( explode( ',', $kw )[0] ) );
		}
	}

	// ----- BeyondSEO (custom table: {prefix}rankingcoach_metatags) -----
	// BeyondSEO stores title/description/keywords in its own DB table, not wp_postmeta.
	// Table schema: id, post_id, type ENUM('title','description','keywords',...), template TEXT
	// Canonical, noindex, and sitemap-exclude ARE stored in wp_postmeta (see canonical/visibility writes).
	if ( seobulkkit_meta_beyondseo_active() ) {
		global $wpdb;
		$bseo_table     = $wpdb->prefix . 'rankingcoach_metatags';
		$bseo_table_esc = esc_sql( $bseo_table );

		/**
		 * Upsert one row into rankingcoach_metatags.
		 * Uses SELECT + UPDATE/INSERT to avoid raw ON DUPLICATE KEY SQL
		 * (more portable and plays well with $wpdb's prepared-statement layer).
		 *
		 * @param int    $pid      Post ID.
		 * @param string $type     Row type ('title', 'description', 'keywords').
		 * @param string $template Value to store.
		 */
		$bseo_upsert = function( $pid, $type, $template ) use ( $wpdb, $bseo_table, $bseo_table_esc ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- BeyondSEO stores meta in its own table.
			$exists = $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM `{$bseo_table_esc}` WHERE post_id = %d AND type = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $bseo_table_esc is esc_sql()-wrapped.
				(int) $pid, $type
			) );
			if ( $exists ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- BeyondSEO stores meta in its own table.
				$wpdb->update(
					$bseo_table,
					array( 'template' => $template ),
					array( 'post_id' => (int) $pid, 'type' => $type ),
					array( '%s' ),
					array( '%d', '%s' )
				);
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- BeyondSEO stores meta in its own table.
				$wpdb->insert(
					$bseo_table,
					array( 'post_id' => (int) $pid, 'type' => $type, 'template' => $template ),
					array( '%d', '%s', '%s' )
				);
			}
		};

		if ( $title !== '' ) {
			$bseo_upsert( $post_id, 'title', $title );
		}
		if ( $desc !== '' ) {
			$bseo_upsert( $post_id, 'description', $desc );
		}
		if ( $kw !== '' ) {
			$kw_parts      = array_filter( array_map( 'trim', explode( ',', $kw ) ) );
			$kw_primary    = array_shift( $kw_parts );
			$kw_additional = array_values( $kw_parts );
			$kw_json       = (string) wp_json_encode( array( 'primaryKeyword' => $kw_primary, 'additionalKeywords' => $kw_additional ) );
			$bseo_upsert( $post_id, 'keywords', $kw_json );
		}
	}
}

function seobulkkit_meta_write_term_meta( $term_id, $taxonomy, $title, $desc, $kw = '' ) {
	$title = trim( (string) $title );
	$desc  = trim( (string) $desc );
	$kw    = trim( (string) $kw );

	// ----- Yoast SEO (term meta lives in one option array) -----
	// NOTE: 'wpseo_taxonomy_meta' is Yoast SEO's OWN option name, not ours. We read
	// and update it on purpose so the SEO title/description we set show up in Yoast.
	// It must keep Yoast's exact name; prefixing it would break the integration.
	if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
		$tax_meta = get_option( 'wpseo_taxonomy_meta', array() );
		if ( ! is_array( $tax_meta ) ) {
			$tax_meta = array();
		}
		if ( ! isset( $tax_meta[ $taxonomy ] ) ) {
			$tax_meta[ $taxonomy ] = array();
		}
		if ( ! isset( $tax_meta[ $taxonomy ][ $term_id ] ) ) {
			$tax_meta[ $taxonomy ][ $term_id ] = array();
		}
		if ( $title !== '' ) {
			$tax_meta[ $taxonomy ][ $term_id ]['wpseo_title'] = seobulkkit_normalize_yoast_vars( $title );
		}
		if ( $desc !== '' ) {
			$tax_meta[ $taxonomy ][ $term_id ]['wpseo_desc'] = seobulkkit_normalize_yoast_vars( $desc );
		}
		if ( $kw !== '' ) {
			$tax_meta[ $taxonomy ][ $term_id ]['wpseo_focuskw'] = trim( explode( ',', $kw )[0] );
		}
		update_option( 'wpseo_taxonomy_meta', $tax_meta );
		// Sync Yoast's indexable table so the front-end picks up the new values immediately.
		seobulkkit_yoast_clear_indexable(
			$term_id, 'term',
			$title !== '' ? seobulkkit_normalize_yoast_vars( $title ) : '',
			$desc  !== '' ? seobulkkit_normalize_yoast_vars( $desc )  : '',
			$kw    !== '' ? trim( explode( ',', $kw )[0] )            : ''
		);
	}

	// ----- Rank Math -----
	if ( class_exists( 'RankMath' ) ) {
		$rm_touched = false;
		if ( $title !== '' ) {
			update_term_meta( $term_id, 'rank_math_title', $title );
			$rm_touched = true;
		}
		if ( $desc !== '' ) {
			update_term_meta( $term_id, 'rank_math_description', $desc );
			$rm_touched = true;
		}
		if ( $kw !== '' ) {
			update_term_meta( $term_id, 'rank_math_focus_keyword', $kw );
			$rm_touched = true;
		}
		if ( $rm_touched ) {
			delete_term_meta( $term_id, 'rank_math_seo_score' );
		}
	}

	// ----- SEOPress -----
	if ( defined( 'SEOPRESS_VERSION' ) || class_exists( 'SeoPress_Admin_Init' ) ) {
		if ( $title !== '' ) {
			update_term_meta( $term_id, '_seopress_titles_title', $title );
		}
		if ( $desc !== '' ) {
			update_term_meta( $term_id, '_seopress_titles_desc', $desc );
		}
		if ( $kw !== '' ) {
			update_term_meta( $term_id, '_seopress_analysis_target_kw', trim( explode( ',', $kw )[0] ) );
		}
	}

	// ----- All in One SEO (terms) -----
	if ( class_exists( '\\AIOSEO\\Plugin\\Common\\Models\\Term' ) ) {
		try {
			$aioseo_term = \AIOSEO\Plugin\Common\Models\Term::getTerm( $term_id );
			if ( $aioseo_term ) {
				$aioseo_term->term_id = $term_id;
				if ( $title !== '' ) {
					$aioseo_term->title = $title;
				}
				if ( $desc !== '' ) {
					$aioseo_term->description = $desc;
				}
				$aioseo_term->save();
			}
		} catch ( \Throwable $e ) {
			if ( $title !== '' ) {
				update_term_meta( $term_id, '_aioseo_title', $title );
			}
			if ( $desc !== '' ) {
				update_term_meta( $term_id, '_aioseo_description', $desc );
			}
		}
	}

	// ----- SmartCrawl (write term meta and the legacy taxonomy option) -----
	// NOTE: 'wds_taxonomy_meta' is SmartCrawl's OWN option name, not ours. We read
	// and update it on purpose so our title/description appear in SmartCrawl. It must
	// keep SmartCrawl's exact name; prefixing it would break the integration.
	if ( seobulkkit_meta_smartcrawl_active() ) {
		if ( $title !== '' ) {
			update_term_meta( $term_id, '_wds_title', $title );
		}
		if ( $desc !== '' ) {
			update_term_meta( $term_id, '_wds_metadesc', $desc );
		}

		$wds_tax = get_option( 'wds_taxonomy_meta', array() );
		if ( ! is_array( $wds_tax ) ) {
			$wds_tax = array();
		}
		if ( ! isset( $wds_tax[ $taxonomy ] ) ) {
			$wds_tax[ $taxonomy ] = array();
		}
		if ( ! isset( $wds_tax[ $taxonomy ][ $term_id ] ) ) {
			$wds_tax[ $taxonomy ][ $term_id ] = array();
		}
		if ( $title !== '' ) {
			$wds_tax[ $taxonomy ][ $term_id ]['wds_title'] = $title;
		}
		if ( $desc !== '' ) {
			$wds_tax[ $taxonomy ][ $term_id ]['wds_desc'] = $desc;
		}
		update_option( 'wds_taxonomy_meta', $wds_tax );
	}

	// ----- SiteSEO term meta -----
	if ( seobulkkit_meta_siteseo_active() ) {
		if ( $title !== '' ) {
			update_term_meta( $term_id, '_siteseo_titles_title', $title );
		}
		if ( $desc !== '' ) {
			update_term_meta( $term_id, '_siteseo_titles_desc', $desc );
		}
		if ( $kw !== '' ) {
			update_term_meta( $term_id, '_siteseo_analysis_target_kw', trim( explode( ',', $kw )[0] ) );
		}
	}
}

/**
 * The dedicated uploads subfolder (inside wp-content/uploads) where this plugin
 * keeps its CSV imports and reports — never inside the plugin folder itself.
 */
function seobulkkit_upload_subdir() {
	return 'digigyan-seo-toolkit';
}

/**
 * Move an uploaded CSV through WordPress core's uploader.
 *
 * Uses wp_handle_upload() so the file passes core's built-in upload security
 * checks instead of being moved manually by the plugin. A scoped filter makes
 * sure a correctly named .csv is accepted even on servers that report the temp
 * file as text/plain, and a second scoped filter stores the file inside a
 * dedicated uploads/digigyan-seo-toolkit/ subfolder (not the default year/month path).
 *
 * @param string $file_key Key inside $_FILES, e.g. 'seobulkkit_meta_csv'.
 * @return array|WP_Error  The wp_handle_upload() result array, or WP_Error on failure.
 */
/* ============================================================
 * XLSX → rows (ZipArchive + SimpleXML, no extra library needed)
 * ============================================================ */
function seobulkkit_xlsx_to_rows( $path ) {
	// Build shared-strings table.
	$shared = array();
	$ss_xml = seobulkkit_docx_read_zip_entry( $path, 'xl/sharedStrings.xml' );
	if ( $ss_xml !== false ) {
		$ss_dom = simplexml_load_string( $ss_xml );
		if ( $ss_dom ) {
			foreach ( $ss_dom->si as $si ) {
				if ( isset( $si->t ) ) {
					$shared[] = (string) $si->t;
				} else {
					$text = '';
					foreach ( $si->r as $r ) {
						$text .= isset( $r->t ) ? (string) $r->t : '';
					}
					$shared[] = $text;
				}
			}
		}
	}

	// Resolve the first worksheet path via workbook relationships.
	$sheet_file = 'xl/worksheets/sheet1.xml';
	$wb_rels    = seobulkkit_docx_read_zip_entry( $path, 'xl/_rels/workbook.xml.rels' );
	if ( $wb_rels !== false ) {
		$rels = simplexml_load_string( $wb_rels );
		if ( $rels ) {
			foreach ( $rels->Relationship as $rel ) {
				if ( strpos( (string) $rel['Type'], '/worksheet' ) !== false ) {
					$t          = (string) $rel['Target'];
					$sheet_file = ( strpos( $t, 'xl/' ) === 0 ) ? $t : 'xl/' . $t;
					break;
				}
			}
		}
	}

	$sheet_xml = seobulkkit_docx_read_zip_entry( $path, $sheet_file );

	if ( $sheet_xml === false ) {
		return new WP_Error( 'no_sheet', 'Could not read sheet data from the XLSX file.' );
	}
	$sheet = simplexml_load_string( $sheet_xml );
	if ( ! $sheet ) {
		return new WP_Error( 'bad_sheet', 'Could not parse the XLSX sheet data.' );
	}

	$rows = array();
	foreach ( $sheet->sheetData->row as $row_el ) {
		$row_data = array();
		$last_col = 0;

		foreach ( $row_el->c as $cell ) {
			// Decode column index from the cell reference (A1→0, B1→1 …).
			preg_match( '/^([A-Z]+)/', (string) $cell['r'], $m );
			$col_index = 0;
			if ( ! empty( $m[1] ) ) {
				foreach ( str_split( $m[1] ) as $ch ) {
					$col_index = $col_index * 26 + ( ord( $ch ) - 64 );
				}
			}
			$col_index--;

			while ( $last_col < $col_index ) {
				$row_data[] = '';
				$last_col++;
			}

			$type  = isset( $cell['t'] ) ? (string) $cell['t'] : '';
			$value = '';
			if ( $type === 's' ) {
				$idx   = isset( $cell->v ) ? (int) (string) $cell->v : 0;
				$value = isset( $shared[ $idx ] ) ? $shared[ $idx ] : '';
			} elseif ( $type === 'inlineStr' ) {
				$value = isset( $cell->is->t ) ? (string) $cell->is->t : '';
			} elseif ( $type === 'b' ) {
				$value = ( (string) $cell->v === '1' ) ? 'TRUE' : 'FALSE';
			} else {
				$value = isset( $cell->v ) ? (string) $cell->v : '';
			}

			$row_data[] = $value;
			$last_col   = $col_index + 1;
		}

		if ( array_filter( $row_data, static function ( $v ) { return $v !== ''; } ) ) {
			$rows[] = $row_data;
		}
	}

	return $rows;
}

function seobulkkit_xlsx_to_csv( $xlsx_path, $csv_path ) {
	$rows = seobulkkit_xlsx_to_rows( $xlsx_path );
	if ( is_wp_error( $rows ) ) {
		return $rows;
	}
	$fh = fopen( $csv_path, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $fh ) {
		return new WP_Error( 'write_fail', 'Could not write the temporary CSV file.' );
	}
	fwrite( $fh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	foreach ( $rows as $row ) {
		fputcsv( $fh, $row );
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	return true;
}

function seobulkkit_handle_csv_upload( $file_key ) {
	if ( ! function_exists( 'wp_handle_upload' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the upload nonce is verified by the calling handler before this helper runs.
	if ( empty( $_FILES[ $file_key ] ) || ! isset( $_FILES[ $file_key ]['name'] ) ) {
		return new WP_Error( 'seobulkkit_no_file', 'No file was uploaded.' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified by all callers; filename used only for extension detection, not as a filesystem path.
	$is_xlsx = isset( $_FILES[ $file_key ]['name'] ) && preg_match( '/\.xlsx$/i', (string) $_FILES[ $file_key ]['name'] );

	$type_filter = static function ( $info, $file, $filename ) {
		if ( preg_match( '/\.csv$/i', (string) $filename ) ) {
			$info['ext']  = 'csv';
			$info['type'] = 'text/csv';
		} elseif ( preg_match( '/\.xlsx$/i', (string) $filename ) ) {
			$info['ext']  = 'xlsx';
			$info['type'] = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
		}
		return $info;
	};
	add_filter( 'wp_check_filetype_and_ext', $type_filter, 10, 3 );

	$sub           = seobulkkit_upload_subdir();
	$subdir_filter = static function ( $dirs ) use ( $sub ) {
		$dirs['subdir'] = '/' . $sub;
		$dirs['path']   = $dirs['basedir'] . '/' . $sub;
		$dirs['url']    = $dirs['baseurl'] . '/' . $sub;
		return $dirs;
	};
	add_filter( 'upload_dir', $subdir_filter );

	$overrides = array(
		'test_form' => false,
		'mimes'     => array(
			'csv'  => 'text/csv',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		),
	);
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.NonceVerification.Missing -- nonce is verified by the calling handler; the $_FILES entry is validated, sanitized and moved by wp_handle_upload().
	$result = wp_handle_upload( $_FILES[ $file_key ], $overrides );

	remove_filter( 'upload_dir', $subdir_filter );
	remove_filter( 'wp_check_filetype_and_ext', $type_filter, 10 );

	if ( ! is_array( $result ) || ! empty( $result['error'] ) || empty( $result['file'] ) ) {
		$msg = ( is_array( $result ) && ! empty( $result['error'] ) ) ? $result['error'] : 'Could not save the uploaded file. Check uploads folder permissions.';
		return new WP_Error( 'seobulkkit_upload_failed', $msg );
	}

	// Drop a silent index.php so the folder cannot be browsed directly.
	$index = trailingslashit( dirname( $result['file'] ) ) . 'index.php';
	if ( ! file_exists( $index ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $index, "<?php\n// Silence is golden.\n" );
	}

	// Convert XLSX to a temporary CSV so all downstream logic stays unchanged.
	if ( $is_xlsx ) {
		$csv_path = preg_replace( '/\.xlsx$/i', '.csv', $result['file'] );
		$conv     = seobulkkit_xlsx_to_csv( $result['file'], $csv_path );
		wp_delete_file( $result['file'] ); // remove the uploaded xlsx
		if ( is_wp_error( $conv ) ) {
			return $conv;
		}
		$result['file'] = $csv_path;
		$result['url']  = str_replace( '.xlsx', '.csv', $result['url'] );
		$result['type'] = 'text/csv';
	}

	return $result;
}

/* ============================================================
 * 5. HANDLE CSV UPLOAD (creates the job)
 * ============================================================ */
function seobulkkit_meta_handle_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'You do not have permission to do this.';
	}
	if ( ! isset( $_POST['seobulkkit_meta_upload_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_meta_upload_nonce'] ) ), 'seobulkkit_meta_upload' ) ) {
		return 'Security check failed. Please reload and try again.';
	}
	if ( empty( $_FILES['seobulkkit_meta_csv']['tmp_name'] ) ) {
		return 'No file was uploaded.';
	}

	$name = isset( $_FILES['seobulkkit_meta_csv']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_meta_csv']['name'] ) ) : 'import.csv';

	if ( ! preg_match( '/\.(csv|xlsx)$/i', $name ) ) {
		return 'Please upload a .csv or .xlsx file.';
	}

	$upload = seobulkkit_handle_csv_upload( 'seobulkkit_meta_csv' );
	if ( is_wp_error( $upload ) ) {
		return $upload->get_error_message();
	}
	$dest     = $upload['file'];
	$dest_dir = dirname( $dest );

	// Normalize line endings (handles Windows \r\n and classic Mac \r) and strip BOM,
	// so fgetcsv reads every row regardless of how the CSV was exported.
	$raw = file_get_contents( $dest );
	if ( $raw !== false ) {
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
		$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
		file_put_contents( $dest, $raw );
	}

	// Count data rows and detect a header. Also map "Suggested" columns when present.
	$total      = 0;
	$has_header = false;
	$col_title  = 1; // default positional — used only when no header row is present
	$col_desc   = 2;
	$col_kw     = -1; // focus keyword — optional, always header-detected (no positional default)
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( ( $fh = fopen( $dest, 'r' ) ) !== false ) {
		$first = fgetcsv( $fh );
		if ( $first !== false ) {
			// Strip UTF-8 BOM from the first cell.
			if ( isset( $first[0] ) ) {
				$first[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $first[0] );
			}
			$cell0 = isset( $first[0] ) ? strtolower( trim( $first[0] ) ) : '';
			// Header if the first cell is not a URL (no http and no leading slash).
			if ( strpos( $cell0, 'http' ) !== 0 && strpos( $cell0, '/' ) !== 0 ) {
				$has_header = true;
				// Reset to -1: columns must be found by keyword; positional defaults
				// do not apply when a header row is present, to prevent wrong-file uploads
				// (e.g. an H1 Fixer CSV) from silently writing garbage to meta fields.
				$col_title = -1;
				$col_desc  = -1;
				// Scan each header cell for keyword-based column mapping.
				foreach ( $first as $ci => $cell ) {
					$h = strtolower( $cell );
					// "current"/"existing"/"old" columns are excluded everywhere below: audit
					// sheets commonly pair a before/after column (e.g. "Current Focus
					// Keyphrase" + "Recommended Focus Keyphrase"), and only the new/target
					// value should ever be written — never the "before" snapshot.
					$is_before_col = ( strpos( $h, 'current' ) !== false || strpos( $h, 'existing' ) !== false || strpos( $h, 'old' ) !== false );
					if ( strpos( $h, 'title' ) !== false && ! $is_before_col ) {
						$col_title = $ci;
					} elseif ( strpos( $h, 'desc' ) !== false && ! $is_before_col ) {
						$col_desc = $ci;
					} elseif (
						! $is_before_col &&
						strpos( $h, 'title' ) === false &&
						strpos( $h, 'desc' ) === false &&
						(
							strpos( $h, 'focus keyword' ) !== false ||
							strpos( $h, 'focus kw' ) !== false ||
							strpos( $h, 'focuskw' ) !== false ||
							strpos( $h, 'primary keyword' ) !== false ||
							strpos( $h, 'primary keyphrase' ) !== false ||
							strpos( $h, 'focus keyphrase' ) !== false ||
							strpos( $h, 'keyphrase' ) !== false ||
							strpos( $h, 'keyword' ) !== false
						)
					) {
						$col_kw = $ci;
					}
				}
			} else {
				$total++; // first row was data
			}
		}
		while ( fgetcsv( $fh ) !== false ) {
			$total++;
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	if ( $total < 1 ) {
		wp_delete_file( $dest );
		return 'The CSV appears to be empty.';
	}

	if ( $has_header && $col_title === -1 && $col_desc === -1 && $col_kw === -1 ) {
		wp_delete_file( $dest );
		return 'There is nothing to update in Meta — this file has no column header containing "title", "desc", or "keyword". Expected headers like "Meta Title", "Meta Description", or "Focus Keyword". Please upload the correct file.';
	}

	$batch = isset( $_POST['seobulkkit_meta_batch'] ) ? max( 1, (int) $_POST['seobulkkit_meta_batch'] ) : SEOBULKKIT_META_DEFAULT_BATCH;

	// Create the per-URL report file with a UTF-8 BOM so Excel reads accents correctly.
	$report = trailingslashit( $dest_dir ) . 'report-' . time() . '.csv';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( ( $rh = fopen( $report, 'w' ) ) !== false ) {
		fwrite( $rh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $rh, array( 'URL', 'Item Title', 'Matched Type', 'Object ID', 'Old Meta Title', 'New Meta Title', 'Old Meta Description', 'New Meta Description', 'Old Focus Keyword', 'New Focus Keyword', 'Plugins Updated', 'Edit Link', 'Status' ) );
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	update_option( SEOBULKKIT_META_OPTION_KEY, array(
		'file'       => $dest,
		'report'     => $report,
		'has_header' => $has_header,
		'col_title'  => $col_title,
		'col_desc'   => $col_desc,
		'col_kw'     => $col_kw,
		'total'      => $total,
		'offset'     => 0,
		'updated'    => 0,
		'skipped'    => 0,
		'batch'      => $batch,
		'not_found'  => array(),
		'started'    => time(),
		'done'       => false,
	), false );

	return true;
}

/* ============================================================
 * 5b. HELPER: detect placeholder/audit-sheet sentinel values
 * ============================================================ */
function seobulkkit_meta_is_placeholder( $val ) {
	if ( $val === '' ) {
		return false;
	}
	$lower = strtolower( trim( $val ) );
	// "No Change Needed", "No Changes Needed", "No Change Needed!" etc.
	if ( strpos( $lower, 'no change' ) === 0 || strpos( $lower, 'no changes' ) === 0 ) {
		return true;
	}
	// "Description is Missing!", "Title is Missing!", "H1 Missing!" etc.
	if ( strpos( $lower, 'is missing' ) !== false || strpos( $lower, 'missing!' ) !== false ) {
		return true;
	}
	// "(unchanged)", "unchanged" — annotated in the sheet to mean leave as-is.
	if ( $lower === 'unchanged' || $lower === '(unchanged)' ) {
		return true;
	}
	return false;
}

/* ============================================================
 * 6. AJAX: PROCESS ONE BATCH
 * ============================================================ */
add_action( 'wp_ajax_' . SEOBULKKIT_META_AJAX_ACTION, function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'permission' );
	}
	check_ajax_referer( 'seobulkkit_meta_batch', 'nonce' );

	$job = get_option( SEOBULKKIT_META_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) ) {
		wp_send_json_error( 'no-job' );
	}
	if ( ! empty( $job['done'] ) ) {
		wp_send_json_success( seobulkkit_meta_progress_payload( $job ) );
	}

	$batch_size  = max( 1, (int) $job['batch'] );
	$start_index = (int) $job['offset'];
	$skip_header = ! empty( $job['has_header'] );

	$fh = fopen( $job['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( ! $fh ) {
		wp_send_json_error( 'open-fail' );
	}

	if ( $skip_header ) {
		fgetcsv( $fh ); // discard header line
	}

	$row_index = 0;
	// Skip already processed data rows.
	while ( $row_index < $start_index && fgetcsv( $fh ) !== false ) {
		$row_index++;
	}

	$processed_this_batch = 0;
	$active_plugins       = seobulkkit_meta_active_plugins();
	$wrote_to             = $active_plugins ? implode( ', ', $active_plugins ) : 'no active SEO plugin';

	// Open the report file in append mode for this batch.
	$rh = ! empty( $job['report'] ) ? fopen( $job['report'], 'a' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.

	$batch_log = array(); // per-row log for this batch, sent back to the browser for the live console.

	while ( $processed_this_batch < $batch_size && ( $row = fgetcsv( $fh ) ) !== false ) {
		$row_index++;
		$processed_this_batch++;

		$col_title = isset( $job['col_title'] ) ? (int) $job['col_title'] : 1;
		$col_desc  = isset( $job['col_desc'] )  ? (int) $job['col_desc']  : 2;
		$col_kw    = isset( $job['col_kw'] )    ? (int) $job['col_kw']    : -1;

		$url   = isset( $row[0] )               ? trim( $row[0] )               : '';
		$title = isset( $row[ $col_title ] )    ? trim( $row[ $col_title ] )    : '';
		$desc  = isset( $row[ $col_desc ] )     ? trim( $row[ $col_desc ] )     : '';
		$kw    = ( $col_kw >= 0 && isset( $row[ $col_kw ] ) ) ? trim( $row[ $col_kw ] ) : '';

		// Treat placeholder text from audit sheets as blank — never write it.
		if ( seobulkkit_meta_is_placeholder( $title ) ) {
			$title = '';
		}
		if ( seobulkkit_meta_is_placeholder( $desc ) ) {
			$desc = '';
		}
		if ( seobulkkit_meta_is_placeholder( $kw ) ) {
			$kw = '';
		}

		if ( $url === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $url, '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', 'Skipped: empty URL cell' ) );
			}
			$batch_log[] = array( 'url' => '(blank)', 'status' => 'skipped', 'msg' => 'Empty URL cell' );
			continue;
		}
		if ( $title === '' && $desc === '' && $kw === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $url, '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', 'Skipped: title, description and keyword all blank' ) );
			}
			$batch_log[] = array( 'url' => $url, 'status' => 'skipped', 'msg' => 'Title, description and keyword all blank' );
			continue;
		}

		$obj = seobulkkit_meta_resolve_url( $url );
		if ( ! $obj ) {
			$job['not_found'][] = $url;
			if ( $rh ) {
				fputcsv( $rh, array( $url, '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', '-', 'Not matched: URL could not be resolved' ) );
			}
			$batch_log[] = array( 'url' => $url, 'status' => 'not_found', 'msg' => 'URL could not be resolved' );
			continue;
		}

		// Snapshot the existing meta BEFORE writing.
		$before = seobulkkit_meta_get_existing_meta( $obj['type'], $obj['id'], $obj['taxonomy'] );

		if ( $obj['type'] === 'post' ) {
			seobulkkit_meta_write_post_meta( $obj['id'], $title, $desc, $kw );
			$type_label = get_post_type( $obj['id'] ) ? get_post_type( $obj['id'] ) : 'post';
			$item_title = seobulkkit_csv_title( get_the_title( $obj['id'] ) );
			$edit_link  = admin_url( 'post.php?post=' . $obj['id'] . '&action=edit' );
		} else {
			seobulkkit_meta_write_term_meta( $obj['id'], $obj['taxonomy'], $title, $desc, $kw );
			$type_label = $obj['taxonomy'];
			$term_obj   = get_term( $obj['id'] );
			$item_title = ( $term_obj && ! is_wp_error( $term_obj ) ) ? $term_obj->name : ( '#' . $obj['id'] );
			$edit_link  = admin_url( 'term.php?taxonomy=' . $obj['taxonomy'] . '&tag_ID=' . $obj['id'] );
		}
		$job['updated']++;

		// New values: a blank cell means we left the existing value as-is.
		$new_title = ( $title !== '' ) ? $title : $before['title'];
		$new_desc  = ( $desc !== '' )  ? $desc  : $before['desc'];
		$new_kw    = ( $kw !== '' )    ? $kw    : $before['kw'];

		if ( $rh ) {
			fputcsv( $rh, array(
				$url,
				( $item_title ? $item_title : ( '#' . $obj['id'] ) ),
				$type_label,
				$obj['id'],
				( $before['title'] !== '' ? $before['title'] : '(empty)' ),
				( $new_title !== '' ? $new_title : 'Unchanged' ),
				( $before['desc'] !== '' ? $before['desc'] : '(empty)' ),
				( $new_desc !== '' ? $new_desc : 'Unchanged' ),
				( $before['kw'] !== '' ? $before['kw'] : '(empty)' ),
				( $new_kw !== '' ? $new_kw : 'Unchanged' ),
				$wrote_to,
				$edit_link,
				'Updated',
			) );
		}

		$field_notes = array();
		if ( $title !== '' ) {
			$field_notes[] = 'Title → "' . seobulkkit_console_snip( $title ) . '"';
		}
		if ( $desc !== '' ) {
			$field_notes[] = 'Description → "' . seobulkkit_console_snip( $desc ) . '"';
		}
		if ( $kw !== '' ) {
			$field_notes[] = 'Keyword → "' . seobulkkit_console_snip( $kw, 40 ) . '"';
		}
		$batch_log[] = array(
			'url'    => $url,
			'title'  => $item_title ? $item_title : ( '#' . $obj['id'] ),
			'status' => 'updated',
			'msg'    => ( $field_notes ? implode( ' | ', $field_notes ) : 'No fields changed' ) . ' (wrote to: ' . $wrote_to . ')',
			'edit'   => $edit_link,
		);
	}

	if ( $rh ) {
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$job['offset'] = $row_index;
	if ( $row_index >= (int) $job['total'] ) {
		$job['done'] = true;
		seobulkkit_clear_page_caches();
	}

	update_option( SEOBULKKIT_META_OPTION_KEY, $job, false );

	$payload         = seobulkkit_meta_progress_payload( $job );
	$payload['rows'] = $batch_log;
	wp_send_json_success( $payload );
} );

function seobulkkit_meta_progress_payload( $job ) {
	$total   = max( 1, (int) $job['total'] );
	$payload = array(
		'total'      => (int) $job['total'],
		'offset'     => (int) $job['offset'],
		'updated'    => (int) $job['updated'],
		'skipped'    => (int) $job['skipped'],
		'not_found'  => array_values( $job['not_found'] ),
		'percent'    => min( 100, round( ( (int) $job['offset'] / $total ) * 100 ) ),
		'done'       => ! empty( $job['done'] ),
	);
	if ( ! empty( $job['done'] ) && (int) $job['updated'] > 0 ) {
		// Rank Math: tell the frontend where to trigger the bulk rescore tool.
		if ( class_exists( 'RankMath' ) ) {
			$payload['rm_rescore_url'] = admin_url( 'admin.php?page=rank-math-status&view=tools' );
		}
		// Yoast: stale primary_focus_keyword_score is already NULLed in the indexable table.
		// Scores recompute next time each post opens in the editor, OR the user can run
		// Yoast's own bulk "Recalculate SEO scores" tool (SEO > Tools) to refresh every
		// post's score server-side right now, without opening them one by one.
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
			$payload['yoast_scores_cleared'] = true;
			$payload['yoast_rescore_url']    = admin_url( 'admin.php?page=wpseo_tools' );
		}
	}
	return $payload;
}

/* ============================================================
 * 7. RESET / CLEAR JOB
 * ============================================================ */
function seobulkkit_meta_clear_job() {
	$job = get_option( SEOBULKKIT_META_OPTION_KEY );
	if ( $job && ! empty( $job['file'] ) && file_exists( $job['file'] ) ) {
		wp_delete_file( $job['file'] );
	}
	if ( $job && ! empty( $job['report'] ) && file_exists( $job['report'] ) ) {
		wp_delete_file( $job['report'] );
	}
	delete_option( SEOBULKKIT_META_OPTION_KEY );
}

/* ============================================================
 * 7b. DOWNLOAD REPORT (admin only, forced download)
 * ============================================================ */
add_action( 'admin_post_seobulkkit_meta_download_report', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_meta_download' );

	$job = get_option( SEOBULKKIT_META_OPTION_KEY );
	if ( ! $job || empty( $job['report'] ) || ! file_exists( $job['report'] ) ) {
		wp_die( 'No report is available yet. Load a CSV and run the import first.' );
	}

	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$_domain = wp_parse_url( home_url(), PHP_URL_HOST );
	header( 'Content-Disposition: attachment; filename="' . $_domain . '-SEO_Meta_Status-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$_csv_data = rtrim( file_get_contents( $job['report'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	header( 'Content-Length: ' . strlen( $_csv_data ) );
	echo $_csv_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

/* ============================================================
 * 8. ADMIN PAGE
 * ============================================================ */
function seobulkkit_meta_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';

	// Reset.
	if ( isset( $_POST['seobulkkit_meta_reset'] ) && check_admin_referer( 'seobulkkit_meta_reset', 'seobulkkit_meta_reset_nonce' ) ) {
		seobulkkit_meta_clear_job();
		$notice = '<div class="notice notice-info"><p>Previous job cleared.</p></div>';
	}

	// Upload.
	if ( isset( $_POST['seobulkkit_meta_do_upload'] ) ) {
		$result = seobulkkit_meta_handle_upload();
		if ( $result === true ) {
			$notice = '<div class="notice notice-success"><p>CSV loaded. Click Start or Auto-Run below.</p></div>';
		} else {
			$notice = '<div class="notice notice-error"><p>' . esc_html( $result ) . '</p></div>';
		}
	}

	$job             = get_option( SEOBULKKIT_META_OPTION_KEY );
	$active          = seobulkkit_meta_active_plugins();
	$ajax_url        = admin_url( 'admin-ajax.php' );
	$batch_nonce     = wp_create_nonce( 'seobulkkit_meta_batch' );
	$has_job         = $job && ! empty( $job['file'] ) && file_exists( $job['file'] );
	$plugins_label   = $active ? implode( ', ', $active ) : 'None detected';
	?>
		<?php echo wp_kses_post( $notice ); ?>

		<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;">
			<strong>Detected SEO plugin(s):</strong> <?php echo esc_html( $plugins_label ); ?>
			<?php if ( ! $active ) : ?>
				<p style="color:#b32d2e;margin:8px 0 0;">No supported SEO plugin is active. Activate Yoast, Rank Math, AIOSEO, SEOPress, SmartCrawl, The SEO Framework, or SiteSEO before importing.</p>
			<?php else : ?>
				<p style="color:#666;margin:8px 0 0;">Metadata will be written to all detected plugins above. Blank Title or Description cells are skipped.</p>
			<?php endif; ?>
		</div>

		<h2>Step 1: Upload CSV</h2>
		<p style="color:#666;">Column order: <strong>URL, Meta Title, Meta Description</strong>. A header row is auto-detected. Works for pages, posts, category/tag pages, custom taxonomies, custom post types, and the static front page.</p>
		<p style="color:#666;"><strong>Upload limit:</strong> max file size on this server is <strong><?php echo esc_html( size_format( wp_max_upload_size() ) ); ?></strong>. There is no row-count limit, the file is processed in batches, but it must be under that size. A metadata CSV with thousands of rows is only a few MB, so this is rarely a concern.</p>
		<form method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( 'seobulkkit_meta_upload', 'seobulkkit_meta_upload_nonce' ); ?>
			<input type="file" name="seobulkkit_meta_csv" accept=".csv,.xlsx" required>
			<label style="margin-left:14px;">Batch size:
				<input type="number" name="seobulkkit_meta_batch" value="<?php echo esc_attr( $has_job ? (int) $job['batch'] : SEOBULKKIT_META_DEFAULT_BATCH ); ?>" min="1" max="200" style="width:70px;">
			</label>
			<button type="submit" name="seobulkkit_meta_do_upload" value="1" class="button button-secondary">Load File</button>
			<p style="color:#888;font-size:12px;margin-top:6px;">Lower the batch size on slow or shared hosting to avoid timeouts.</p>
		</form>

		<?php if ( $has_job ) : ?>
			<hr>
			<h2>Step 2: Run Import</h2>
			<p>
				Total rows: <strong><?php echo (int) $job['total']; ?></strong> |
				Processed: <strong id="seobulkkit-meta-offset"><?php echo (int) $job['offset']; ?></strong> |
				Updated: <strong id="seobulkkit-meta-updated"><?php echo (int) $job['updated']; ?></strong> |
				Skipped: <strong id="seobulkkit-meta-skipped"><?php echo (int) $job['skipped']; ?></strong> |
				Not matched: <strong id="seobulkkit-meta-nf"><?php echo count( $job['not_found'] ); ?></strong>
			</p>

			<div style="background:#e5e5e5;border-radius:4px;height:22px;width:100%;max-width:640px;overflow:hidden;margin:10px 0;">
				<div id="seobulkkit-meta-bar" style="height:100%;width:<?php echo (int) ( $job['total'] ? round( ( $job['offset'] / max( 1, $job['total'] ) ) * 100 ) : 0 ); ?>%;background:#2271b1;transition:width .3s;"></div>
			</div>

			<p>
				<button id="seobulkkit-meta-step" class="button button-secondary">Process One Batch</button>
				<button id="seobulkkit-meta-auto" class="button button-primary">Auto-Run</button>
				<button id="seobulkkit-meta-pause" class="button" style="display:none;">Pause</button>
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_meta_download_report' ), 'seobulkkit_meta_download' ) ); ?>" class="button">Download full report (CSV)</a>
			</p>
			<p style="color:#888;font-size:12px;">The report shows each URL with the item title, matched type, the Old and New Meta Title, Old and New Meta Description, which plugins were updated, an Edit Link, and the status. Opens in Excel.</p>
			<p id="seobulkkit-meta-status" style="font-weight:600;color:#2271b1;"></p>
			<?php seobulkkit_print_console_block( 'meta' ); ?>

			<div id="seobulkkit-meta-complete" style="display:none;background:#edfaef;border:1px solid #46b450;padding:14px 18px;border-radius:4px;margin-top:14px;">
				<h3 style="margin-top:0;">Import complete</h3>
				<p id="seobulkkit-meta-summary"></p>
				<p><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_meta_download_report' ), 'seobulkkit_meta_download' ) ); ?>" class="button button-primary">Download full report (CSV)</a></p>
				<div id="seobulkkit-meta-nf-wrap" style="display:none;">
					<p><strong>URLs that could not be matched:</strong></p>
					<textarea id="seobulkkit-meta-nf-list" readonly style="width:100%;max-width:640px;height:160px;font-family:monospace;font-size:12px;"></textarea>
					<p><button id="seobulkkit-meta-nf-download" class="button button-secondary">Download not-matched only (CSV)</button></p>
				</div>
				<div id="seobulkkit-meta-rm-rescore" style="display:none;margin-top:12px;padding:10px 14px;background:#fff8e1;border:1px solid #f0ad00;border-radius:4px;">
					<strong>Rank Math SEO scores were cleared.</strong>
					<a id="seobulkkit-meta-rm-rescore-btn" href="#" target="_blank" class="button button-secondary" style="margin-left:10px;">Recalculate Scores in Rank Math</a>
				</div>
				<div id="seobulkkit-meta-yoast-notice" style="display:none;margin-top:12px;padding:10px 14px;background:#fff8e1;border:1px solid #f0ad00;border-radius:4px;">
					<strong>Yoast SEO scores were cleared.</strong> They'll recompute the next time each post is opened in the editor — or open Yoast's own Tools page below, find the &ldquo;SEO data&rdquo; section, and click <strong>&ldquo;Start SEO data optimization&rdquo;</strong> to recalculate every post's score at once, right now, without opening them individually.
					<a id="seobulkkit-meta-yoast-rescore-btn" href="#" target="_blank" class="button button-secondary" style="margin-left:10px;display:block;margin-top:8px;width:fit-content;">Open Yoast SEO &rarr; Tools</a>
				</div>
			</div>

			<hr>
			<form method="post" onsubmit="return confirm('Clear the current job and delete the uploaded CSV?');">
				<?php wp_nonce_field( 'seobulkkit_meta_reset', 'seobulkkit_meta_reset_nonce' ); ?>
				<button type="submit" name="seobulkkit_meta_reset" value="1" class="button">Reset / Clear Job</button>
			</form>
		<?php endif; ?>

	<?php if ( $has_job ) : ?>
	<?php
	$seobulkkit_meta_js_data = array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => $batch_nonce,
		'action'  => SEOBULKKIT_META_AJAX_ACTION,
	);
	wp_register_script( 'seobulkkit-meta-batch', false, array(), '1.0.0', true );
	wp_enqueue_script( 'seobulkkit-meta-batch' );
	wp_localize_script( 'seobulkkit-meta-batch', 'seobulkkitMetaData', $seobulkkit_meta_js_data );
	$seobulkkit_meta_inline_js = <<<'JS'
	(function () {
		var ajaxUrl = seobulkkitMetaData.ajaxUrl;
		var nonce   = seobulkkitMetaData.nonce;
		var action  = seobulkkitMetaData.action;
		var auto    = false;
		var DELAY   = 500; // ms between batches in Auto-Run

		var stepBtn  = document.getElementById('seobulkkit-meta-step');
		var autoBtn  = document.getElementById('seobulkkit-meta-auto');
		var pauseBtn = document.getElementById('seobulkkit-meta-pause');
		var status   = document.getElementById('seobulkkit-meta-status');
		var con      = seobulkkitConsole('seobulkkit-meta-console', 'seobulkkit-meta-elapsed');

		function setStatus(t){ status.textContent = t; }

		function runBatch() {
			setStatus('Processing...');
			var body = new URLSearchParams();
			body.append('action', action);
			body.append('nonce', nonce);

			fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: body })
			.then(function(r){ return r.json(); })
			.then(function(res){
				if (!res || !res.success) {
					setStatus('Error: ' + (res && res.data ? res.data : 'unknown') + '. Try Process One Batch again.');
					auto = false; pauseBtn.style.display='none';
					return;
				}
				var d = res.data;
				document.getElementById('seobulkkit-meta-offset').textContent  = d.offset;
				document.getElementById('seobulkkit-meta-updated').textContent = d.updated;
				document.getElementById('seobulkkit-meta-skipped').textContent = d.skipped;
				document.getElementById('seobulkkit-meta-nf').textContent      = d.not_found.length;
				document.getElementById('seobulkkit-meta-bar').style.width     = d.percent + '%';
				con.log(d.rows);

				if (d.done) {
					finish(d);
					return;
				}
				setStatus(d.offset + ' / ' + d.total + ' processed.');
				if (auto) { setTimeout(runBatch, DELAY); }
			})
			.catch(function(){
				setStatus('Network error. Click Process One Batch to resume.');
				auto = false; pauseBtn.style.display='none';
			});
		}

		function finish(d) {
			auto = false;
			pauseBtn.style.display = 'none';
			autoBtn.disabled = true;
			stepBtn.disabled = true;
			setStatus('Done.');
			con.done('Done.');
			document.getElementById('seobulkkit-meta-complete').style.display = 'block';
			document.getElementById('seobulkkit-meta-summary').textContent =
				'Updated ' + d.updated + ' object(s). Skipped ' + d.skipped +
				'. Could not match ' + d.not_found.length + ' URL(s).';
			if (d.not_found.length) {
				document.getElementById('seobulkkit-meta-nf-wrap').style.display = 'block';
				document.getElementById('seobulkkit-meta-nf-list').value = d.not_found.join('\n');
				document.getElementById('seobulkkit-meta-nf-download').onclick = function(){
					var csv = 'URL\n' + d.not_found.map(function(u){ return '"' + u.replace(/"/g,'""') + '"'; }).join('\n');
					var blob = new Blob([csv], {type:'text/csv'});
					var a = document.createElement('a');
					a.href = URL.createObjectURL(blob);
					a.download = 'seo-meta-not-matched.csv';
					a.click();
				};
			}
			if (d.rm_rescore_url) {
				var rmWrap = document.getElementById('seobulkkit-meta-rm-rescore');
				var rmBtn  = document.getElementById('seobulkkit-meta-rm-rescore-btn');
				if (rmWrap) { rmWrap.style.display = 'block'; }
				if (rmBtn)  { rmBtn.href = d.rm_rescore_url; }
			}
			if (d.yoast_scores_cleared) {
				var yoastWrap = document.getElementById('seobulkkit-meta-yoast-notice');
				var yoastBtn  = document.getElementById('seobulkkit-meta-yoast-rescore-btn');
				if (yoastWrap) { yoastWrap.style.display = 'block'; }
				if (yoastBtn && d.yoast_rescore_url) { yoastBtn.href = d.yoast_rescore_url; }
			}
		}

		stepBtn.addEventListener('click', function(e){ e.preventDefault(); auto=false; pauseBtn.style.display='none'; runBatch(); });
		autoBtn.addEventListener('click', function(e){ e.preventDefault(); auto=true; pauseBtn.style.display='inline-block'; runBatch(); });
		pauseBtn.addEventListener('click', function(e){ e.preventDefault(); auto=false; pauseBtn.style.display='none'; setStatus('Paused. Click Auto-Run or Process One Batch to continue.'); });

		// Start auto-running automatically as soon as the page loads.
		auto = true;
		pauseBtn.style.display = 'inline-block';
		setStatus('Auto-running. Keep this tab open. Click Pause to stop.');
		setTimeout(runBatch, 400);
	})();
JS;
	wp_add_inline_script( 'seobulkkit-meta-batch', $seobulkkit_meta_inline_js );
	endif;
}

/* ===================== TAB 2: ALT TEXT ===================== */
define( 'SEOBULKKIT_ALT_OPTION_KEY', 'seobulkkit_alt_import_job' );
define( 'SEOBULKKIT_ALT_AJAX_ACTION', 'seobulkkit_alt_process_batch' );
define( 'SEOBULKKIT_ALT_DEFAULT_BATCH', 5 );

/* ============================================================
 * 1. ADMIN MENU
 * ============================================================ */
/* ============================================================
 * 2. HELPER: Normalize any image URL variant to base filename
 * ============================================================ */
function seobulkkit_alt_normalize_image_filename( $image_url ) {
	$url = strtok( $image_url, '?' );
	$url = preg_replace( '/-scaled(\.[a-z]+)$/i', '$1', $url );
	$url = preg_replace( '/-e\d+(-scaled)?(\.[a-z]+)$/i', '$2', $url );
	$url = preg_replace( '/-\d+x\d+(\.[a-z]+)$/i', '$1', $url );
	return basename( $url );
}

/* ============================================================
 * 3. HELPER: Find attachment ID by URL (with WebP fallback)
 * ============================================================ */
function seobulkkit_alt_find_attachment_id_by_url( $image_url ) {
	global $wpdb;

	$filename = seobulkkit_alt_normalize_image_filename( $image_url );
	$stem     = pathinfo( $filename, PATHINFO_FILENAME );
	$ext      = pathinfo( $filename, PATHINFO_EXTENSION );

	// Match on stem + extension with a wildcard in between, not an exact tail
	// match: WordPress's own "big image" auto-scaling can make "-scaled" a
	// permanent part of the PRIMARY attached file's path (not just a resized
	// derivative), so the stored _wp_attached_file may or may not carry the
	// "-scaled"/"-WxH"/"-eNNN" suffix that seobulkkit_alt_normalize_image_filename()
	// strips off the search term. Wildcarding the middle matches either way.
	$id = seobulkkit_alt_query_attached_file( $stem, $ext );

	if ( ! $id && strtolower( $ext ) === 'webp' ) {
		foreach ( array( 'jpg', 'jpeg', 'png' ) as $fb_ext ) {
			$id = seobulkkit_alt_query_attached_file( $stem, $fb_ext );
			if ( $id ) {
				break;
			}
		}
	}

	return (int) $id;
}

function seobulkkit_alt_query_attached_file( $stem, $ext ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
	return $wpdb->get_var(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key = '_wp_attached_file'
			 AND meta_value LIKE %s LIMIT 1",
			'%' . $wpdb->esc_like( $stem ) . '%' . $wpdb->esc_like( '.' . $ext )
		)
	);
}

/* ============================================================
 * 3b. FRONT-END ALT ENFORCEMENT: buffer + callback + per-request cache
 * ============================================================ */

/**
 * Start an output buffer on every front-end request so we can patch
 * <img alt=""> tags before the page is sent to the browser.
 */
function seobulkkit_alt_frontend_buffer_start() {
	if ( is_admin() ) {
		return;
	}
	ob_start( 'seobulkkit_alt_frontend_fix_output' );
}

/**
 * Output-buffer callback: replace alt="" with the attachment's stored alt text.
 * Runs once on the complete HTML output of every front-end page.
 *
 * @param string $html Full page HTML.
 * @return string Modified HTML.
 */
function seobulkkit_alt_frontend_fix_output( $html ) {
	// Match <img> tags that carry an explicit, empty alt attribute.
	return preg_replace_callback(
		'/<img\b(?=[^>]*\balt="")[^>]+>/i',
		'seobulkkit_alt_frontend_fix_img_tag',
		$html
	);
}

/** Per-request cache: URL string -> alt text string (empty string = no alt found). */
$seobulkkit_alt_url_cache = array();

/**
 * Regex callback: given one <img> tag with alt="", look up the correct alt text
 * from the attachment meta and return the patched tag (or the original if none found).
 *
 * @param array $matches preg_replace_callback matches; $matches[0] is the full img tag.
 * @return string
 */
function seobulkkit_alt_frontend_fix_img_tag( $matches ) {
	global $seobulkkit_alt_url_cache;
	$tag = $matches[0];

	// Prefer data-src (lazy-load placeholder); fall back to src.
	if ( preg_match( '/\bdata-src=["\']([^"\']+)["\']/', $tag, $m ) ) {
		$url = $m[1];
	} elseif ( preg_match( '/\bsrc=["\']([^"\']+)["\']/', $tag, $m ) ) {
		$url = $m[1];
		// Skip SVG data-URI placeholders inserted by lazy-load scripts.
		if ( strncmp( $url, 'data:', 5 ) === 0 ) {
			return $tag;
		}
	} else {
		return $tag;
	}

	// Only process local /wp-content/uploads/ images.
	if ( strpos( $url, '/wp-content/uploads/' ) === false ) {
		return $tag;
	}

	// Cache lookup: one DB query per unique URL per request.
	if ( ! array_key_exists( $url, $seobulkkit_alt_url_cache ) ) {
		$attachment_id = seobulkkit_alt_find_attachment_id_by_url( $url );
		if ( $attachment_id ) {
			$alt = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		} else {
			$alt = '';
		}
		$seobulkkit_alt_url_cache[ $url ] = $alt;
	}

	$alt = $seobulkkit_alt_url_cache[ $url ];
	if ( '' === $alt ) {
		return $tag;
	}

	// Replace only the first occurrence of alt="" in this tag.
	return preg_replace( '/\balt=""/', 'alt="' . esc_attr( $alt ) . '"', $tag, 1 );
}

/* ============================================================
 * 4. HELPER: Replace/add alt on matching <img> tags in a string
 * $old_alts receives the previous alt value of each matched tag.
 * ============================================================ */
function seobulkkit_alt_replace_alt_in_img_tags( $content, $base_filename, $alt_text, &$tag_count = 0, &$old_alts = array() ) {
	$stem     = preg_quote( pathinfo( $base_filename, PATHINFO_FILENAME ), '/' );
	$ext      = preg_quote( '.' . pathinfo( $base_filename, PATHINFO_EXTENSION ), '/' );
	$safe_alt = esc_attr( $alt_text );

	return preg_replace_callback(
		'/(<img\b[^>]*\bsrc=["\'][^"\']*' . $stem . '(?:-e\d+)?(?:-scaled|-\d+x\d+)?' . $ext . '[^"\']*["\'][^>]*>)/is',
		function ( $m ) use ( $safe_alt, &$tag_count, &$old_alts ) {
			$tag = $m[1];
			if ( preg_match( '/\balt=["\']([^"\']*)["\']/', $tag, $am ) ) {
				$old_alts[] = $am[1] !== '' ? $am[1] : '(empty)';
				$tag = preg_replace( '/(\balt=)["\']([^"\']*)["\']/', '$1"' . $safe_alt . '"', $tag );
			} else {
				$old_alts[] = '(missing)';
				$tag = preg_replace( '/\s*\/?>$/', ' alt="' . $safe_alt . '" />', $tag );
			}
			$tag_count++;
			return $tag;
		},
		$content
	);
}

/* ============================================================
 * 4b. HELPER: Update alt text in Elementor _elementor_data JSON
 * Elementor stores all page content as JSON in postmeta, not in
 * post_content, so <img> tag scanning misses every Elementor page.
 * Returns number of elements updated; populates $old_alts.
 * ============================================================ */
function seobulkkit_alt_update_elementor_data( $base_filename, $alt_text, &$old_alts = array() ) {
	global $wpdb;

	$stem = pathinfo( $base_filename, PATHINFO_FILENAME );
	$ext  = '.' . pathinfo( $base_filename, PATHINFO_EXTENSION );
	$like = '%' . $wpdb->esc_like( $stem ) . '%' . $wpdb->esc_like( $ext ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk operation; caching would return stale results.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT post_id, meta_value FROM {$wpdb->postmeta}
			 WHERE meta_key = '_elementor_data'
			 AND meta_value LIKE %s",
			$like
		)
	);

	if ( empty( $rows ) ) {
		return 0;
	}

	$updated_posts = 0;

	foreach ( $rows as $row ) {
		$data = json_decode( $row->meta_value, true );
		if ( ! is_array( $data ) ) {
			continue;
		}

		$changed   = 0;
		$post_olds = array();

		seobulkkit_alt_walk_elementor( $data, $base_filename, $alt_text, $changed, $post_olds );

		if ( $changed > 0 ) {
			$json = wp_json_encode( $data );
			if ( ! $json ) {
				continue; // encoding failed — skip rather than corrupt the stored data
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk operation; deliberate direct write.
			$wpdb->update(
				$wpdb->postmeta,
				array( 'meta_value' => $json ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- keyed by post_id + meta_key (indexed pair).
				array( 'post_id' => $row->post_id, 'meta_key' => '_elementor_data' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				array( '%s' ),
				array( '%d', '%s' )
			);
			clean_post_cache( (int) $row->post_id );
			$old_alts = array_merge( $old_alts, $post_olds );

			seobulkkit_alt_log_change(
				'Elementor data',
				(int) $row->post_id,
				$changed,
				implode( ', ', $post_olds ),
				$alt_text
			);

			$updated_posts++;
		}
	}

	return $updated_posts;
}

/**
 * Recursively walks an Elementor element tree (decoded JSON array).
 * Updates any image `url` field matching $base_filename and sets the
 * sibling `alt` to $alt_text.
 */
function seobulkkit_alt_walk_elementor( &$node, $base_filename, $alt_text, &$changed, &$old_alts ) {
	if ( ! is_array( $node ) ) {
		return;
	}

	foreach ( $node as $key => &$value ) {
		if ( ! is_array( $value ) ) {
			continue;
		}
		// Elementor image object: { url, id, alt, source } — covers image widget,
		// image-carousel items, image-box, and Pro motion effects background images.
		if ( isset( $value['url'] ) && is_string( $value['url'] ) ) {
			$norm = seobulkkit_alt_normalize_image_filename( $value['url'] );
			if ( seobulkkit_alt_filenames_match( $norm, $base_filename ) ) {
				$old_alts[]   = isset( $value['alt'] ) && $value['alt'] !== '' ? $value['alt'] : '(empty)';
				$value['alt'] = $alt_text;
				$changed++;
			}
		}
		seobulkkit_alt_walk_elementor( $value, $base_filename, $alt_text, $changed, $old_alts );
	}
	unset( $value );
}

/* ============================================================
 * 4c. SHARED HELPER: loose filename match
 * Returns true when $a and $b refer to the same source image,
 * ignoring WordPress size suffixes (-800x600, -scaled, -e123).
 * ============================================================ */
function seobulkkit_alt_filenames_match( $a, $b ) {
	$a_stem = pathinfo( $a, PATHINFO_FILENAME );
	$b_stem = pathinfo( $b, PATHINFO_FILENAME );
	$a_ext  = strtolower( pathinfo( $a, PATHINFO_EXTENSION ) );
	$b_ext  = strtolower( pathinfo( $b, PATHINFO_EXTENSION ) );

	if ( $a_ext !== $b_ext ) {
		return false;
	}
	if ( $a_stem === $b_stem ) {
		return true;
	}
	$pattern = '/^' . preg_quote( $b_stem, '/' ) . '(-\d+x\d+|-scaled|-e\d+)+$/';
	return (bool) preg_match( $pattern, $a_stem );
}

/* ============================================================
 * 4d. HELPER: shortcode alt attributes in post_content
 * Covers Divi (et_pb_image alt=""), WPBakery (vc_single_image img_alt=""),
 * SiteOrigin, and any builder that embeds src+alt in shortcode tags.
 * Called from seobulkkit_alt_update_content_alt_text on the same rows.
 * ============================================================ */
function seobulkkit_alt_update_shortcode_alts( $content, $base_filename, $alt_text, &$sc_count, &$old_alts ) {
	$stem     = preg_quote( pathinfo( $base_filename, PATHINFO_FILENAME ), '/' );
	$ext      = preg_quote( '.' . pathinfo( $base_filename, PATHINFO_EXTENSION ), '/' );
	$safe_alt = esc_attr( $alt_text );

	return preg_replace_callback(
		'/(\[[\w-]+\b[^\]]*\b(?:src|url|image_url|photo)\s*=\s*["\'][^"\']*'
			. $stem . '(?:-e\d+)?(?:-scaled|-\d+x\d+)?' . $ext . '[^"\']*["\'][^\]]*\])/is',
		function ( $m ) use ( $safe_alt, &$sc_count, &$old_alts ) {
			$tag     = $m[1];
			$changed = false;

			if ( preg_match( '/(\balt\s*=\s*)(["\'])([^"\']*)\2/', $tag, $am ) ) {
				$old_alts[] = $am[3] !== '' ? $am[3] : '(empty)';
				$tag        = preg_replace( '/(\balt\s*=\s*["\'])[^"\']*(["\'])/', '$1' . $safe_alt . '$2', $tag, 1 );
				$changed    = true;
			}
			if ( preg_match( '/(\bimg_alt\s*=\s*)(["\'])([^"\']*)\2/', $tag, $am ) ) {
				if ( ! $changed ) {
					$old_alts[] = $am[3] !== '' ? $am[3] : '(empty)';
				}
				$tag     = preg_replace( '/(\bimg_alt\s*=\s*["\'])[^"\']*(["\'])/', '$1' . $safe_alt . '$2', $tag, 1 );
				$changed = true;
			}

			if ( $changed ) {
				$sc_count++;
			}
			return $tag;
		},
		$content
	);
}

/* ============================================================
 * 4e. HELPER: Beaver Builder — _fl_builder_data / _fl_builder_draft
 * BB serialises an array of node objects into postmeta. Both the
 * published copy and the draft copy are updated so saves don't revert.
 * ============================================================ */
function seobulkkit_alt_update_beaver_builder( $base_filename, $alt_text ) {
	global $wpdb;

	$like    = '%' . $wpdb->esc_like( pathinfo( $base_filename, PATHINFO_FILENAME ) )
	           . '%' . $wpdb->esc_like( '.' . pathinfo( $base_filename, PATHINFO_EXTENSION ) ) . '%';
	$updated = 0;

	foreach ( array( '_fl_builder_data', '_fl_builder_draft' ) as $meta_key ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
				$meta_key,
				$like
			)
		);

		foreach ( $rows as $row ) {
			$data = maybe_unserialize( $row->meta_value );
			if ( ! is_array( $data ) ) {
				continue;
			}

			$changed   = 0;
			$post_olds = array();
			seobulkkit_alt_walk_bb( $data, $base_filename, $alt_text, $changed, $post_olds );

			if ( $changed > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$wpdb->postmeta,
					array( 'meta_value' => serialize( $data ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- keyed by post_id + meta_key (indexed pair).
					array( 'post_id' => $row->post_id, 'meta_key' => $meta_key ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					array( '%s' ),
					array( '%d', '%s' )
				);

				if ( $meta_key === '_fl_builder_data' ) {
					clean_post_cache( (int) $row->post_id );
					seobulkkit_alt_log_change(
						'Beaver Builder',
						(int) $row->post_id,
						$changed,
						implode( ', ', $post_olds ),
						$alt_text
					);
					$updated++;
				}
			}
		}
	}

	return $updated;
}

function seobulkkit_alt_walk_bb( &$data, $base_filename, $alt_text, &$changed, &$old_alts ) {
	if ( is_array( $data ) ) {
		foreach ( $data as &$item ) {
			seobulkkit_alt_walk_bb( $item, $base_filename, $alt_text, $changed, $old_alts );
		}
		unset( $item );
	} elseif ( is_object( $data ) ) {
		if ( isset( $data->settings ) && is_object( $data->settings ) ) {
			foreach ( array( 'src', 'photo_src', 'image_src', 'url' ) as $src_key ) {
				if ( isset( $data->settings->$src_key ) && is_string( $data->settings->$src_key ) ) {
					$norm = seobulkkit_alt_normalize_image_filename( $data->settings->$src_key );
					if ( seobulkkit_alt_filenames_match( $norm, $base_filename ) ) {
						foreach ( array( 'alt', 'image_alt', 'photo_alt', 'caption_text' ) as $alt_key ) {
							if ( property_exists( $data->settings, $alt_key ) ) {
								$old_alts[]               = (string) $data->settings->$alt_key !== '' ? $data->settings->$alt_key : '(empty)';
								$data->settings->$alt_key = $alt_text;
								$changed++;
								break;
							}
						}
					}
				}
			}
			seobulkkit_alt_walk_bb( $data->settings, $base_filename, $alt_text, $changed, $old_alts );
		}
	}
}

/* ============================================================
 * 4f. HELPER: Oxygen Builder — ct_builder_shortcodes JSON
 * Oxygen stores a JSON tree where image components have
 * options.src.url and options.alt.text.
 * ============================================================ */
function seobulkkit_alt_update_oxygen( $base_filename, $alt_text ) {
	global $wpdb;

	$like = '%' . $wpdb->esc_like( pathinfo( $base_filename, PATHINFO_FILENAME ) )
	        . '%' . $wpdb->esc_like( '.' . pathinfo( $base_filename, PATHINFO_EXTENSION ) ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT post_id, meta_value FROM {$wpdb->postmeta}
			 WHERE meta_key = 'ct_builder_shortcodes' AND meta_value LIKE %s",
			$like
		)
	);

	$updated = 0;
	foreach ( $rows as $row ) {
		$data = json_decode( $row->meta_value, true );
		if ( ! is_array( $data ) ) {
			continue;
		}

		$changed   = 0;
		$post_olds = array();
		seobulkkit_alt_walk_oxygen( $data, $base_filename, $alt_text, $changed, $post_olds );

		if ( $changed > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$wpdb->postmeta,
				array( 'meta_value' => wp_json_encode( $data ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- keyed by post_id + meta_key (indexed pair).
				array( 'post_id' => $row->post_id, 'meta_key' => 'ct_builder_shortcodes' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				array( '%s' ),
				array( '%d', '%s' )
			);
			clean_post_cache( (int) $row->post_id );
			seobulkkit_alt_log_change(
				'Oxygen Builder',
				(int) $row->post_id,
				$changed,
				implode( ', ', $post_olds ),
				$alt_text
			);
			$updated++;
		}
	}

	return $updated;
}

function seobulkkit_alt_walk_oxygen( &$nodes, $base_filename, $alt_text, &$changed, &$old_alts ) {
	if ( ! is_array( $nodes ) ) {
		return;
	}
	foreach ( $nodes as &$node ) {
		if ( ! is_array( $node ) ) {
			continue;
		}
		if ( isset( $node['options']['src']['url'] ) && is_string( $node['options']['src']['url'] ) ) {
			$norm = seobulkkit_alt_normalize_image_filename( $node['options']['src']['url'] );
			if ( seobulkkit_alt_filenames_match( $norm, $base_filename ) ) {
				$old = isset( $node['options']['alt']['text'] ) ? (string) $node['options']['alt']['text'] : '';
				if ( ! isset( $node['options']['alt'] ) ) {
					$node['options']['alt'] = array();
				}
				$node['options']['alt']['text'] = $alt_text;
				$old_alts[]                     = $old !== '' ? $old : '(empty)';
				$changed++;
			}
		}
		if ( isset( $node['children'] ) && is_array( $node['children'] ) ) {
			seobulkkit_alt_walk_oxygen( $node['children'], $base_filename, $alt_text, $changed, $old_alts );
		}
	}
	unset( $node );
}

/* ============================================================
 * 4g. HELPER: Bricks Builder — _bricks_page_content_2 / _bricks_template_content JSON
 * Bricks stores a flat JSON array of elements; image elements have
 * settings.image.url and settings.altText (or settings.image.alt).
 * ============================================================ */
function seobulkkit_alt_update_bricks( $base_filename, $alt_text ) {
	global $wpdb;

	$like    = '%' . $wpdb->esc_like( pathinfo( $base_filename, PATHINFO_FILENAME ) )
	           . '%' . $wpdb->esc_like( '.' . pathinfo( $base_filename, PATHINFO_EXTENSION ) ) . '%';
	$updated = 0;

	foreach ( array( '_bricks_page_content_2', '_bricks_template_content' ) as $meta_key ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
				$meta_key,
				$like
			)
		);

		foreach ( $rows as $row ) {
			$data = json_decode( $row->meta_value, true );
			if ( ! is_array( $data ) ) {
				continue;
			}

			$changed   = 0;
			$post_olds = array();
			seobulkkit_alt_walk_bricks( $data, $base_filename, $alt_text, $changed, $post_olds );

			if ( $changed > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$wpdb->postmeta,
					array( 'meta_value' => wp_json_encode( $data ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- keyed by post_id + meta_key (indexed pair).
					array( 'post_id' => $row->post_id, 'meta_key' => $meta_key ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					array( '%s' ),
					array( '%d', '%s' )
				);
				clean_post_cache( (int) $row->post_id );
				seobulkkit_alt_log_change(
					'Bricks Builder',
					(int) $row->post_id,
					$changed,
					implode( ', ', $post_olds ),
					$alt_text
				);
				if ( $meta_key === '_bricks_page_content_2' ) {
					$updated++;
				}
			}
		}
	}

	return $updated;
}

function seobulkkit_alt_walk_bricks( &$nodes, $base_filename, $alt_text, &$changed, &$old_alts ) {
	if ( ! is_array( $nodes ) ) {
		return;
	}
	foreach ( $nodes as &$node ) {
		if ( ! is_array( $node ) ) {
			continue;
		}
		if ( isset( $node['settings']['image']['url'] ) && is_string( $node['settings']['image']['url'] ) ) {
			$norm = seobulkkit_alt_normalize_image_filename( $node['settings']['image']['url'] );
			if ( seobulkkit_alt_filenames_match( $norm, $base_filename ) ) {
				if ( array_key_exists( 'altText', $node['settings'] ) ) {
					$old_alts[]                = (string) $node['settings']['altText'] !== '' ? $node['settings']['altText'] : '(empty)';
					$node['settings']['altText'] = $alt_text;
					$changed++;
				} elseif ( isset( $node['settings']['image']['alt'] ) ) {
					$old_alts[]                       = (string) $node['settings']['image']['alt'] !== '' ? $node['settings']['image']['alt'] : '(empty)';
					$node['settings']['image']['alt'] = $alt_text;
					$changed++;
				}
			}
		}
		if ( isset( $node['children'] ) && is_array( $node['children'] ) ) {
			seobulkkit_alt_walk_bricks( $node['children'], $base_filename, $alt_text, $changed, $old_alts );
		}
	}
	unset( $node );
}

/* ============================================================
 * 4h. HELPER: WordPress widgets
 * Covers Media Image widget (url+alt), Text widget, Custom HTML
 * widget, and Block widget — all stored as serialised arrays in
 * wp_options. Widget post_id is 0 (no post); log uses title_override.
 * ============================================================ */
function seobulkkit_alt_update_widgets( $base_filename, $alt_text ) {
	$updated = 0;

	// Media Image widget.
	$opt     = get_option( 'widget_media_image', array() );
	$changed = false;
	if ( is_array( $opt ) ) {
		foreach ( $opt as $idx => &$instance ) {
			if ( ! is_array( $instance ) || empty( $instance['url'] ) ) {
				continue;
			}
			$norm = seobulkkit_alt_normalize_image_filename( $instance['url'] );
			if ( seobulkkit_alt_filenames_match( $norm, $base_filename ) ) {
				$old = isset( $instance['alt'] ) ? (string) $instance['alt'] : '';
				if ( $old !== $alt_text ) {
					$instance['alt'] = $alt_text;
					$changed         = true;
					$updated++;
					seobulkkit_alt_log_change(
						'Widget — Media Image',
						0,
						1,
						$old !== '' ? $old : '(empty)',
						$alt_text,
						'Widget #' . $idx,
						admin_url( 'widgets.php' ),
						''
					);
				}
			}
		}
		unset( $instance );
		if ( $changed ) {
			// widget_media_image, widget_text, widget_custom_html, widget_block are
			// WordPress core options that store widget instance data. Updating them
			// here is intentional — this is how image/link URLs inside widgets are
			// replaced. These are not custom plugin options requiring a prefix.
			update_option( 'widget_media_image', $opt );
		}
	}

	// Text / Custom HTML / Block widgets — scan for <img> tags.
	foreach ( array( 'widget_text', 'widget_custom_html', 'widget_block' ) as $option_key ) {
		$opt     = get_option( $option_key, array() );
		$changed = false;
		if ( ! is_array( $opt ) ) {
			continue;
		}
		foreach ( $opt as $idx => &$instance ) {
			if ( ! is_array( $instance ) ) {
				continue;
			}
			$field = '';
			if ( isset( $instance['content'] ) ) {
				$field = 'content';
			} elseif ( isset( $instance['text'] ) ) {
				$field = 'text';
			}
			if ( $field === '' ) {
				continue;
			}
			$tc       = 0;
			$oa       = array();
			$new_html = seobulkkit_alt_replace_alt_in_img_tags( $instance[ $field ], $base_filename, $alt_text, $tc, $oa );
			if ( $new_html !== $instance[ $field ] ) {
				$instance[ $field ] = $new_html;
				$changed            = true;
				$updated++;
				seobulkkit_alt_log_change(
					'Widget — ' . $option_key,
					0,
					$tc,
					implode( ', ', $oa ),
					$alt_text,
					'Widget #' . $idx,
					admin_url( 'widgets.php' ),
					''
				);
			}
		}
		unset( $instance );
		if ( $changed ) {
			update_option( $option_key, $opt );
		}
	}

	return $updated;
}

/* ============================================================
 * 5. HELPER: change logger
 * ============================================================ */
function seobulkkit_alt_log_change( $location, $post_id, $count, $old_val, $new_val, $title_override = '', $edit_override = '', $view_override = '' ) {
	if ( ! isset( $GLOBALS['seobulkkit_alt_change_log'] ) || ! is_array( $GLOBALS['seobulkkit_alt_change_log'] ) ) {
		$GLOBALS['seobulkkit_alt_change_log'] = array();
	}
	$t = seobulkkit_csv_title( ( $title_override !== '' ) ? $title_override : ( get_the_title( $post_id ) ? get_the_title( $post_id ) : ( '#' . $post_id ) ) );
	$e = ( $edit_override !== '' ) ? $edit_override : admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	$v = ( $view_override !== '' ) ? $view_override : ( get_permalink( $post_id ) ? get_permalink( $post_id ) : '' );
	$GLOBALS['seobulkkit_alt_change_log'][] = array(
		'location' => $location,
		'title'    => $t,
		'type'     => get_post_type( $post_id ) ? get_post_type( $post_id ) : '',
		'edit'     => $e,
		'view'     => $v,
		'old'      => $old_val,
		'new'      => $new_val,
		'count'    => (int) $count,
	);
}

/* ============================================================
 * 5b. HELPER: Update <img> alt anywhere in post_content
 * Returns number of posts changed; logs each post changed.
 * ============================================================ */
function seobulkkit_alt_update_content_alt_text( $base_filename, $alt_text ) {
	global $wpdb;

	$stem = pathinfo( $base_filename, PATHINFO_FILENAME );
	$ext  = '.' . pathinfo( $base_filename, PATHINFO_EXTENSION );
	$like = '%' . $wpdb->esc_like( $stem ) . '%' . $wpdb->esc_like( $ext ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
	$posts = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_content FROM {$wpdb->posts}
			 WHERE post_status NOT IN ('trash','auto-draft')
			 AND post_content LIKE %s",
			$like
		)
	);

	$updated = 0;
	foreach ( $posts as $post ) {
		$tag_count = 0;
		$old_alts  = array();

		// Pass 1: <img> tags (Classic editor, Gutenberg inline images, raw HTML).
		$new = seobulkkit_alt_replace_alt_in_img_tags( $post->post_content, $base_filename, $alt_text, $tag_count, $old_alts );

		// Pass 2: shortcode alt attributes (Divi et_pb_image alt="", WPBakery img_alt="", etc.).
		$sc_count = 0;
		$new      = seobulkkit_alt_update_shortcode_alts( $new, $base_filename, $alt_text, $sc_count, $old_alts );

		if ( $new !== $post->post_content ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
			$wpdb->update(
				$wpdb->posts,
				array( 'post_content' => $new ),
				array( 'ID' => $post->ID ),
				array( '%s' ),
				array( '%d' )
			);
			clean_post_cache( $post->ID );
			$updated++;
			$total_tags = $tag_count + $sc_count;
			$old_val    = ! empty( $old_alts ) ? implode( ' / ', array_unique( $old_alts ) ) : '(empty)';
			$location   = $sc_count > 0 ? 'Page content (shortcodes)' : 'Page content';
			seobulkkit_alt_log_change( $location, (int) $post->ID, max( 1, $total_tags ), $old_val, $alt_text );
		}
	}
	return $updated;
}

/* ============================================================
 * 6. HANDLE CSV UPLOAD (creates the job)
 * ============================================================ */
function seobulkkit_alt_handle_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'You do not have permission to do this.';
	}
	if ( ! isset( $_POST['seobulkkit_alt_upload_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_alt_upload_nonce'] ) ), 'seobulkkit_alt_upload' ) ) {
		return 'Security check failed. Please reload and try again.';
	}
	if ( empty( $_FILES['seobulkkit_alt_csv']['tmp_name'] ) ) {
		return 'No file was uploaded.';
	}

	$name = isset( $_FILES['seobulkkit_alt_csv']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_alt_csv']['name'] ) ) : 'alt-text.csv';

	if ( ! preg_match( '/\.(csv|xlsx)$/i', $name ) ) {
		return 'Please upload a .csv or .xlsx file.';
	}

	$upload = seobulkkit_handle_csv_upload( 'seobulkkit_alt_csv' );
	if ( is_wp_error( $upload ) ) {
		return $upload->get_error_message();
	}
	$dest     = $upload['file'];
	$dest_dir = dirname( $dest );

	// Normalize line endings (handles Windows \r\n and classic Mac \r) and strip BOM,
	// so fgetcsv reads every row regardless of how the CSV was exported.
	$raw = file_get_contents( $dest );
	if ( $raw !== false ) {
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
		$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
		file_put_contents( $dest, $raw );
	}

	// Count data rows and detect a header.
	$total      = 0;
	$has_header = false;
	$header_row = array();
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( ( $fh = fopen( $dest, 'r' ) ) !== false ) {
		$first = fgetcsv( $fh );
		if ( $first !== false ) {
			if ( isset( $first[0] ) ) {
				$first[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $first[0] );
			}
			$cell0 = isset( $first[0] ) ? strtolower( trim( $first[0] ) ) : '';
			if ( strpos( $cell0, 'http' ) !== 0 && strpos( $cell0, '/' ) !== 0 ) {
				$has_header = true;
				$header_row = $first;
			} else {
				$total++;
			}
		}
		while ( fgetcsv( $fh ) !== false ) {
			$total++;
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	if ( $total < 1 ) {
		wp_delete_file( $dest );
		return 'The CSV appears to be empty.';
	}

	if ( $has_header && $header_row ) {
		$found = false;
		foreach ( $header_row as $cell ) {
			if ( strpos( strtolower( trim( $cell ) ), 'alt' ) !== false ) {
				$found = true;
				break;
			}
		}
		if ( ! $found ) {
			wp_delete_file( $dest );
			return 'There is nothing to update in Alt Text — this file has no "Alt Text" column. Please add the correct file or check the sample file.';
		}
	}

	$batch = isset( $_POST['seobulkkit_alt_batch'] ) ? max( 1, (int) $_POST['seobulkkit_alt_batch'] ) : SEOBULKKIT_ALT_DEFAULT_BATCH;

	// Create the report file with a UTF-8 BOM so Excel reads it cleanly.
	$report = trailingslashit( $dest_dir ) . 'report-' . time() . '.csv';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( ( $rh = fopen( $report, 'w' ) ) !== false ) {
		fwrite( $rh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $rh, array( 'Image URL', 'New Alt Text', 'Where Updated', 'Item Title', 'Item Type', 'Old Value', 'Edit Link', 'View Link', 'Status' ) );
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	update_option( SEOBULKKIT_ALT_OPTION_KEY, array(
		'file'            => $dest,
		'report'          => $report,
		'has_header'      => $has_header,
		'total'           => $total,
		'offset'          => 0,
		'media_updated'   => 0,
		'content_updated' => 0,
		'skipped'         => 0,
		'not_found'       => array(),
		'batch'           => $batch,
		'started'         => time(),
		'done'            => false,
	), false );

	return true;
}

/* ============================================================
 * 7. AJAX: PROCESS ONE BATCH
 * ============================================================ */
add_action( 'wp_ajax_' . SEOBULKKIT_ALT_AJAX_ACTION, function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'permission' );
	}
	check_ajax_referer( 'seobulkkit_alt_batch', 'nonce' );

	$job = get_option( SEOBULKKIT_ALT_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) ) {
		wp_send_json_error( 'no-job' );
	}
	if ( ! empty( $job['done'] ) ) {
		wp_send_json_success( seobulkkit_alt_progress_payload( $job ) );
	}

	$batch_size  = max( 1, (int) $job['batch'] );
	$start_index = (int) $job['offset'];
	$skip_header = ! empty( $job['has_header'] );

	$fh = fopen( $job['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( ! $fh ) {
		wp_send_json_error( 'open-fail' );
	}

	if ( $skip_header ) {
		fgetcsv( $fh );
	}

	$row_index = 0;
	while ( $row_index < $start_index && fgetcsv( $fh ) !== false ) {
		$row_index++;
	}

	$rh = ! empty( $job['report'] ) ? fopen( $job['report'], 'a' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.

	$batch_log = array(); // per-row log for this batch, sent back to the browser for the live console.

	$processed_this_batch = 0;
	while ( $processed_this_batch < $batch_size && ( $row = fgetcsv( $fh ) ) !== false ) {
		$row_index++;
		$processed_this_batch++;

		$url = isset( $row[0] ) ? trim( $row[0] ) : '';
		$alt = isset( $row[1] ) ? trim( $row[1] ) : '';

		if ( $url === '' || $alt === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $url, $alt, 'Skipped', '-', '-', '-', '-', '-', 'Missing URL or alt text' ) );
			}
			$batch_log[] = array( 'url' => ( $url ? $url : '(blank)' ), 'status' => 'skipped', 'msg' => 'Missing URL or alt text' );
			continue;
		}

		$clean_alt = wp_strip_all_tags( $alt );
		$GLOBALS['seobulkkit_alt_change_log'] = array(); // reset detailed log for this row

		// Media Library — only count as updated when the value actually changes.
		$attachment_id = seobulkkit_alt_find_attachment_id_by_url( $url );
		if ( $attachment_id ) {
			$old_alt = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
			if ( $old_alt !== $clean_alt ) {
				update_post_meta( $attachment_id, '_wp_attachment_image_alt', $clean_alt );
				$job['media_updated']++;
				seobulkkit_alt_log_change(
					'Media Library',
					$attachment_id,
					1,
					( $old_alt !== '' ? $old_alt : '(empty)' ),
					$clean_alt,
					'',
					admin_url( 'post.php?post=' . $attachment_id . '&action=edit' ),
					wp_get_attachment_url( $attachment_id )
				);
			}
		}

		// Normalised filename used by all content scanners.
		$base = seobulkkit_alt_normalize_image_filename( $url );

		// post_content: <img> tags + shortcode alt attributes
		// (Classic, Gutenberg, Divi et_pb_image, WPBakery vc_single_image, etc.)
		$job['content_updated'] += seobulkkit_alt_update_content_alt_text( $base, $clean_alt );

		// Elementor _elementor_data JSON.
		$elementor_old_alts = array();
		$job['content_updated'] += seobulkkit_alt_update_elementor_data( $base, $clean_alt, $elementor_old_alts );

		// Beaver Builder _fl_builder_data / _fl_builder_draft.
		$job['content_updated'] += seobulkkit_alt_update_beaver_builder( $base, $clean_alt );

		// Oxygen Builder ct_builder_shortcodes JSON.
		$job['content_updated'] += seobulkkit_alt_update_oxygen( $base, $clean_alt );

		// Bricks Builder _bricks_page_content_2 / _bricks_template_content JSON.
		$job['content_updated'] += seobulkkit_alt_update_bricks( $base, $clean_alt );

		// WordPress widgets (Media Image widget, Text widget, Custom HTML widget).
		$job['content_updated'] += seobulkkit_alt_update_widgets( $base, $clean_alt );

		$changes = isset( $GLOBALS['seobulkkit_alt_change_log'] ) ? $GLOBALS['seobulkkit_alt_change_log'] : array();

		if ( empty( $changes ) ) {
			// Distinguish "the image genuinely isn't findable anywhere" from
			// "the attachment was found but its alt text already matches" —
			// the latter is a real, existing image with nothing left to do,
			// not a matching failure, and reporting it as "not found" is
			// misleading (the attachment ID above resolved successfully).
			if ( $attachment_id ) {
				$job['skipped']++;
				if ( $rh ) {
					fputcsv( $rh, array( $url, $clean_alt, 'Already up to date', '-', '-', '-', '-', '-', 'Media Library attachment found — alt text already matches, nothing to change' ) );
				}
				$batch_log[] = array( 'url' => $url, 'status' => 'skipped', 'msg' => 'Attachment #' . $attachment_id . ' found — alt text already matches, nothing to change' );
			} else {
				$job['not_found'][] = $url;
				if ( $rh ) {
					fputcsv( $rh, array( $url, $clean_alt, 'Not found', '-', '-', '-', '-', '-', 'No attachment or content match found' ) );
				}
				$batch_log[] = array( 'url' => $url, 'status' => 'not_found', 'msg' => 'No attachment or content match found' );
			}
			continue;
		}

		if ( $rh ) {
			foreach ( $changes as $chg ) {
				$where = $chg['location'];
				if ( (int) $chg['count'] > 1 ) {
					$where .= ' (' . (int) $chg['count'] . ' images)';
				}
				fputcsv( $rh, array(
					$url,
					$chg['new'],
					$where,
					$chg['title'],
					$chg['type'],
					$chg['old'],
					$chg['edit'],
					$chg['view'],
					'Updated',
				) );
			}
		}

		$batch_log[] = array(
			'url'    => $url,
			'status' => 'updated',
			'msg'    => 'Alt → "' . seobulkkit_console_snip( $clean_alt ) . '" (' . count( $changes ) . ' location(s))',
		);
	}

	if ( $rh ) {
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$job['offset'] = $row_index;
	if ( $row_index >= (int) $job['total'] ) {
		$job['done'] = true;
		seobulkkit_clear_page_caches();
	}

	update_option( SEOBULKKIT_ALT_OPTION_KEY, $job, false );

	$payload         = seobulkkit_alt_progress_payload( $job );
	$payload['rows'] = $batch_log;
	wp_send_json_success( $payload );
} );

function seobulkkit_alt_progress_payload( $job ) {
	$total = max( 1, (int) $job['total'] );
	return array(
		'total'           => (int) $job['total'],
		'offset'          => (int) $job['offset'],
		'media_updated'   => (int) $job['media_updated'],
		'content_updated' => (int) $job['content_updated'],
		'skipped'         => (int) $job['skipped'],
		'not_found'       => array_values( $job['not_found'] ),
		'percent'         => min( 100, round( ( (int) $job['offset'] / $total ) * 100 ) ),
		'done'            => ! empty( $job['done'] ),
	);
}

/* ============================================================
 * 8. RESET / CLEAR JOB
 * ============================================================ */
function seobulkkit_alt_clear_job() {
	$job = get_option( SEOBULKKIT_ALT_OPTION_KEY );
	if ( $job && ! empty( $job['file'] ) && file_exists( $job['file'] ) ) {
		wp_delete_file( $job['file'] );
	}
	if ( $job && ! empty( $job['report'] ) && file_exists( $job['report'] ) ) {
		wp_delete_file( $job['report'] );
	}
	delete_option( SEOBULKKIT_ALT_OPTION_KEY );
}

/* ============================================================
 * 8b. DOWNLOAD REPORT (admin only, forced download)
 * ============================================================ */
add_action( 'admin_post_seobulkkit_alt_download_report', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_alt_download' );

	$job = get_option( SEOBULKKIT_ALT_OPTION_KEY );
	if ( ! $job || empty( $job['report'] ) || ! file_exists( $job['report'] ) ) {
		wp_die( 'No report is available yet. Load a CSV and run the import first.' );
	}

	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$_domain = wp_parse_url( home_url(), PHP_URL_HOST );
	header( 'Content-Disposition: attachment; filename="' . $_domain . '-Alt_Text_Update_Status-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$_csv_data = rtrim( file_get_contents( $job['report'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	header( 'Content-Length: ' . strlen( $_csv_data ) );
	echo $_csv_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

/* ============================================================
 * 9. ADMIN PAGE
 * ============================================================ */
function seobulkkit_alt_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';

	if ( isset( $_POST['seobulkkit_alt_reset'] ) && check_admin_referer( 'seobulkkit_alt_reset', 'seobulkkit_alt_reset_nonce' ) ) {
		seobulkkit_alt_clear_job();
		$notice = '<div class="notice notice-info"><p>Previous job cleared.</p></div>';
	}

	if ( isset( $_POST['seobulkkit_alt_do_upload'] ) ) {
		$result = seobulkkit_alt_handle_upload();
		if ( $result === true ) {
			$notice = '<div class="notice notice-success"><p>CSV loaded. The import will start automatically below.</p></div>';
		} else {
			$notice = '<div class="notice notice-error"><p>' . esc_html( $result ) . '</p></div>';
		}
	}

	$job         = get_option( SEOBULKKIT_ALT_OPTION_KEY );
	$ajax_url    = admin_url( 'admin-ajax.php' );
	$batch_nonce = wp_create_nonce( 'seobulkkit_alt_batch' );
	$has_job     = $job && ! empty( $job['file'] ) && file_exists( $job['file'] );
	$report_url  = wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_alt_download_report' ), 'seobulkkit_alt_download' );
	?>
		<?php echo wp_kses_post( $notice ); ?>

		<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;">
			<p style="margin:0;color:#666;">Updates the Media Library alt text <strong>and</strong> every place the image appears across your site: Classic editor, Gutenberg, Elementor, Beaver Builder, Divi, WPBakery, Oxygen, Bricks, and WordPress widgets (Media Image, Text, Custom HTML). An existing alt is replaced; a missing alt is added. Blank rows are skipped.</p>
		</div>

		<h2>Step 1: Upload CSV</h2>
		<p style="color:#666;">Column order: <strong>Image URL, Alt Text</strong>. A header row is auto-detected. Size variants (scaled, -WxH, edited) are matched to the same image automatically.</p>
		<p style="color:#666;"><strong>Upload limit:</strong> max file size on this server is <strong><?php echo esc_html( size_format( wp_max_upload_size() ) ); ?></strong>. There is no row-count limit, the file is processed in batches, but it must be under that size. A CSV with tens of thousands of rows is still only a few MB, so this is rarely a concern.</p>
		<form method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( 'seobulkkit_alt_upload', 'seobulkkit_alt_upload_nonce' ); ?>
			<input type="file" name="seobulkkit_alt_csv" accept=".csv,.xlsx" required>
			<label style="margin-left:14px;">Batch size:
				<input type="number" name="seobulkkit_alt_batch" value="<?php echo esc_attr( $has_job ? (int) $job['batch'] : SEOBULKKIT_ALT_DEFAULT_BATCH ); ?>" min="1" max="200" style="width:70px;">
			</label>
			<button type="submit" name="seobulkkit_alt_do_upload" value="1" class="button button-secondary">Load File</button>
			<p style="color:#888;font-size:12px;margin-top:6px;">For a small file, raise the batch size so it finishes in fewer passes. Lower it on slow hosting.</p>
		</form>

		<?php if ( $has_job ) : ?>
			<hr>
			<h2>Step 2: Run Import</h2>
			<p>
				Total rows: <strong><?php echo (int) $job['total']; ?></strong> |
				Processed: <strong id="seobulkkit-alt-offset"><?php echo (int) $job['offset']; ?></strong> |
				Media Library: <strong id="seobulkkit-alt-media"><?php echo (int) $job['media_updated']; ?></strong> |
				Page content (incl. Elementor): <strong id="seobulkkit-alt-content"><?php echo (int) $job['content_updated']; ?></strong> |
				Skipped: <strong id="seobulkkit-alt-skipped"><?php echo (int) $job['skipped']; ?></strong> |
				Not found: <strong id="seobulkkit-alt-nf"><?php echo count( $job['not_found'] ); ?></strong>
			</p>

			<div style="background:#e5e5e5;border-radius:4px;height:22px;width:100%;max-width:640px;overflow:hidden;margin:10px 0;">
				<div id="seobulkkit-alt-bar" style="height:100%;width:<?php echo (int) ( $job['total'] ? round( ( $job['offset'] / max( 1, $job['total'] ) ) * 100 ) : 0 ); ?>%;background:#2271b1;transition:width .3s;"></div>
			</div>

			<p>
				<button id="seobulkkit-alt-step" class="button button-secondary">Process One Batch</button>
				<button id="seobulkkit-alt-auto" class="button button-primary">Auto-Run</button>
				<button id="seobulkkit-alt-pause" class="button" style="display:none;">Pause</button>
				<a href="<?php echo esc_url( $report_url ); ?>" class="button">Download report (CSV)</a>
			</p>
			<p style="color:#888;font-size:12px;">The report logs every change on its own line: Image URL, New Alt Text, Where Updated (Media Library or which page), Item Title, Item Type, the Old Value, an Edit Link, a View Link, and Status. So you can open each item and confirm. Opens in Excel.</p>
			<p id="seobulkkit-alt-status" style="font-weight:600;color:#2271b1;"></p>
			<?php seobulkkit_print_console_block( 'alt' ); ?>

			<div id="seobulkkit-alt-complete" style="display:none;background:#edfaef;border:1px solid #46b450;padding:14px 18px;border-radius:4px;margin-top:14px;">
				<h3 style="margin-top:0;">Import complete</h3>
				<p id="seobulkkit-alt-summary"></p>
				<p><a href="<?php echo esc_url( $report_url ); ?>" class="button button-primary">Download report (CSV)</a></p>
				<div id="seobulkkit-alt-nf-wrap" style="display:none;">
					<p><strong>Image URLs that could not be matched anywhere:</strong></p>
					<textarea id="seobulkkit-alt-nf-list" readonly style="width:100%;max-width:640px;height:150px;font-family:monospace;font-size:12px;"></textarea>
				</div>
			</div>

			<hr>
			<form method="post" onsubmit="return confirm('Clear the current job and delete the uploaded CSV and report?');">
				<?php wp_nonce_field( 'seobulkkit_alt_reset', 'seobulkkit_alt_reset_nonce' ); ?>
				<button type="submit" name="seobulkkit_alt_reset" value="1" class="button">Reset / Clear Job</button>
			</form>
		<?php endif; ?>

	<?php if ( $has_job ) : ?>
	<?php
	$seobulkkit_alt_js_data = array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => $batch_nonce,
		'action'  => SEOBULKKIT_ALT_AJAX_ACTION,
	);
	wp_register_script( 'seobulkkit-alt-batch', false, array(), '1.0.0', true );
	wp_enqueue_script( 'seobulkkit-alt-batch' );
	wp_localize_script( 'seobulkkit-alt-batch', 'seobulkkitAltData', $seobulkkit_alt_js_data );
	$seobulkkit_alt_inline_js = <<<'JS'
	(function () {
		var ajaxUrl = seobulkkitAltData.ajaxUrl;
		var nonce   = seobulkkitAltData.nonce;
		var action  = seobulkkitAltData.action;
		var auto    = false;
		var DELAY   = 500;

		var stepBtn  = document.getElementById('seobulkkit-alt-step');
		var autoBtn  = document.getElementById('seobulkkit-alt-auto');
		var pauseBtn = document.getElementById('seobulkkit-alt-pause');
		var status   = document.getElementById('seobulkkit-alt-status');
		var con      = seobulkkitConsole('seobulkkit-alt-console', 'seobulkkit-alt-elapsed');

		function setStatus(t){ status.textContent = t; }

		function runBatch() {
			setStatus('Processing...');
			var body = new URLSearchParams();
			body.append('action', action);
			body.append('nonce', nonce);

			fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: body })
			.then(function(r){ return r.json(); })
			.then(function(res){
				if (!res || !res.success) {
					setStatus('Error: ' + (res && res.data ? res.data : 'unknown') + '. Click Process One Batch to retry.');
					auto = false; pauseBtn.style.display='none';
					return;
				}
				var d = res.data;
				document.getElementById('seobulkkit-alt-offset').textContent  = d.offset;
				document.getElementById('seobulkkit-alt-media').textContent   = d.media_updated;
				document.getElementById('seobulkkit-alt-content').textContent = d.content_updated;
				document.getElementById('seobulkkit-alt-skipped').textContent = d.skipped;
				document.getElementById('seobulkkit-alt-nf').textContent      = d.not_found.length;
				document.getElementById('seobulkkit-alt-bar').style.width     = d.percent + '%';
				con.log(d.rows);

				if (d.done) { finish(d); return; }
				setStatus(d.offset + ' / ' + d.total + ' processed.');
				if (auto) { setTimeout(runBatch, DELAY); }
			})
			.catch(function(){
				setStatus('Network error. Click Process One Batch to resume.');
				auto = false; pauseBtn.style.display='none';
			});
		}

		function finish(d) {
			auto = false;
			pauseBtn.style.display = 'none';
			autoBtn.disabled = true;
			stepBtn.disabled = true;
			setStatus('Done.');
			con.done('Done.');
			document.getElementById('seobulkkit-alt-complete').style.display = 'block';
			document.getElementById('seobulkkit-alt-summary').textContent =
				'Media Library updated: ' + d.media_updated + '. Page content (incl. Elementor) updated: ' + d.content_updated +
				'. Skipped: ' + d.skipped + '. Not matched anywhere: ' + d.not_found.length + '.';
			if (d.not_found.length) {
				document.getElementById('seobulkkit-alt-nf-wrap').style.display = 'block';
				document.getElementById('seobulkkit-alt-nf-list').value = d.not_found.join('\n');
			}
		}

		stepBtn.addEventListener('click', function(e){ e.preventDefault(); auto=false; pauseBtn.style.display='none'; runBatch(); });
		autoBtn.addEventListener('click', function(e){ e.preventDefault(); auto=true; pauseBtn.style.display='inline-block'; runBatch(); });
		pauseBtn.addEventListener('click', function(e){ e.preventDefault(); auto=false; pauseBtn.style.display='none'; setStatus('Paused. Click Auto-Run or Process One Batch to continue.'); });

		// Start auto-running automatically on load.
		auto = true;
		pauseBtn.style.display = 'inline-block';
		setStatus('Auto-running. Keep this tab open. Click Pause to stop.');
		setTimeout(runBatch, 400);
	})();
JS;
	wp_add_inline_script( 'seobulkkit-alt-batch', $seobulkkit_alt_inline_js );
	endif;
}

/* ===================== TAB 3: LINK FIXER ===================== */
define( 'SEOBULKKIT_LNK_OPTION_KEY', 'seobulkkit_lnk_link_fix_job' );
define( 'SEOBULKKIT_LNK_AJAX_ACTION', 'seobulkkit_lnk_process_batch' );
define( 'SEOBULKKIT_LNK_DEFAULT_BATCH', 5 );

/* ============================================================
 * 1. ADMIN MENU
 * ============================================================ */
/* ============================================================
 * 2. HELPER: normalize a URL for tolerant matching
 * ============================================================ */
function seobulkkit_lnk_norm_url( $u ) {
	$u = trim( html_entity_decode( (string) $u ) );
	$u = urldecode( $u ); // normalize %20 → space, etc. so encoded and decoded forms compare equal
	$u = preg_replace( '#^https?://#i', '', $u ); // drop scheme
	$u = preg_replace( '#^www\.#i', '', $u );      // drop www.
	$u = preg_replace( '~/?#/?$~', '', $u );        // drop a trailing empty hash fragment ("#", "#/", "/#/") some themes/builders append
	$u = rtrim( $u, '/' );                          // drop trailing slash
	return strtolower( $u );
}

function seobulkkit_lnk_url_match( $href, $old ) {
	$href = seobulkkit_lnk_norm_url( $href );
	$old  = seobulkkit_lnk_norm_url( $old );
	if ( $href !== '' && $href === $old ) {
		return true;
	}
	// Root-relative href ("/path"): compare path-only vs the path portion of a full URL.
	if ( $href !== '' && isset( $href[0] ) && $href[0] === '/' ) {
		$href_path = ltrim( $href, '/' );
		$old_path  = ltrim( preg_replace( '#^[^/]+#', '', $old ), '/' );
		return $href_path !== '' && $href_path === $old_path;
	}
	return false;
}

/* ============================================================
 * 3. HELPER: resolve a page URL to a post ID
 * ============================================================ */
function seobulkkit_lnk_resolve_page( $raw_url ) {
	$raw_url = trim( $raw_url );
	// Strip stray sentence-ending punctuation some CSV/DOCX sources leave
	// attached to a URL (e.g. "...new-order/." when it was the last word
	// of a sentence) — never legitimately part of a WordPress permalink.
	$raw_url = rtrim( $raw_url, '.,;:!?' );
	if ( $raw_url === '' ) {
		return 0;
	}
	$home  = home_url();
	$path  = wp_parse_url( $raw_url, PHP_URL_PATH );
	$path  = $path ? $path : '/';
	$rebuilt = preg_replace( '#(?<!:)//+#', '/', trailingslashit( $home ) . ltrim( $path, '/' ) );

	if ( trim( $path, '/' ) === '' ) {
		$front = (int) get_option( 'page_on_front' );
		if ( $front ) {
			return $front;
		}
	}
	$id = url_to_postid( $rebuilt );
	if ( ! $id ) {
		$id = url_to_postid( $raw_url );
	}
	return (int) $id;
}

/* ============================================================
 * 4. HELPER: process <a> tags in an HTML string
 * action: 'replace' | 'unwrap' | 'hash'
 * Returns modified HTML; $count gets the number of links changed.
 * ============================================================ */
function seobulkkit_lnk_process_html( $html, $old_url, $action, $new_url, &$count ) {
	return preg_replace_callback(
		'/<a\b([^>]*)>(.*?)<\/a>/is',
		function ( $m ) use ( $old_url, $action, $new_url, &$count ) {
			$attrs = $m[1];
			$inner = $m[2];

			if ( ! preg_match( '/href\s*=\s*("|\')(.*?)\1/i', $attrs, $h ) ) {
				return $m[0];
			}
			if ( ! seobulkkit_lnk_url_match( $h[2], $old_url ) ) {
				return $m[0];
			}

			$count++;

			if ( $action === 'unwrap' ) {
				return $inner; // remove the link, keep the visible text
			}

			$target    = ( $action === 'hash' ) ? '#' : $new_url;
			$new_attrs = preg_replace(
				'/href\s*=\s*("|\')(.*?)\1/i',
				'href="' . esc_attr( $target ) . '"',
				$attrs
			);
			return '<a' . $new_attrs . '>' . $inner . '</a>';
		},
		$html
	);
}

/* ============================================================
 * 5. HELPER: LIKE seed (host + path, no scheme/www/trailing slash)
 * ============================================================ */
function seobulkkit_lnk_like_seed( $u ) {
	$u = trim( html_entity_decode( (string) $u ) );
	$u = preg_replace( '#^https?://#i', '', $u );
	$u = preg_replace( '#^www\.#i', '', $u );
	return rtrim( $u, '/' );
}

/* ============================================================
 * 5b. HELPER: boundary-anchored raw swap inside Elementor data
 * Swaps the URL wherever it appears as a quoted value, covering
 * link controls, container links, mega-menu items, and inline
 * <a href> HTML. Anchored on quote boundaries (real " or escaped
 * \") so it cannot corrupt a longer URL that shares the prefix.
 * Handles both escaped (\/) and plain (/) slash storage.
 * ============================================================ */
function seobulkkit_lnk_raw_swap( $raw, $old_url, $action, $new_url, &$count ) {
	$target   = ( $action === 'replace' ) ? $new_url : '#';
	$old_trim = rtrim( $old_url, '/' ); // strip trailing slash for matching only — matches both /url and /url/

	// Use $target as-is for replacement so trailing slashes the user specified are preserved.
	// Trail also swallows an optional trailing empty hash fragment ("#", "#/") that some
	// themes/page builders append to hrefs — without it, those links never exact-match.
	// When the user supplies a URL with two or more trailing slashes (a broken form like "//"),
	// use that exact needle so only the broken variant is matched, not already-correct "/"  links.
	// Otherwise use the stripped needle with an optional-slash trail so "/url" and "/url/" are
	// treated as equivalent (the standard case).
	$trailing_slashes = strlen( $old_url ) - strlen( rtrim( $old_url, '/' ) );
	if ( $trailing_slashes >= 2 ) {
		$one_slash = rtrim( $old_url, '/' ) . '/'; // needle = one slash; trail requires at least one more
		$variants  = array(
			array( str_replace( '/', '\\/', $one_slash ), str_replace( '/', '\\/', $target ), '(?:\\\\/)+(?:#(?:\\\\/)?)?' ),
			array( $one_slash, $target, '(?:/)+(?:#/?)?' ),
		);
	} else {
		$variants = array(
			// escaped-slash form (typical Elementor storage): https:\/\/...
			array( str_replace( '/', '\\/', $old_trim ), str_replace( '/', '\\/', $target ), '(?:\\\\/)?(?:#(?:\\\\/)?)?' ),
			// plain-slash form
			array( $old_trim, $target, '(?:/)?(?:#/?)?' ),
		);
	}

	// Also match root-relative form: Elementor sometimes stores "/path" instead of "https://domain/path".
	$rr_path = wp_parse_url( $old_url, PHP_URL_PATH );
	if ( $rr_path && strlen( $rr_path ) > 1 ) {
		$rr_trim    = rtrim( $rr_path, '/' );
		$variants[] = array( str_replace( '/', '\\/', $rr_trim ), str_replace( '/', '\\/', $target ), '(?:\\\\/)?(?:#(?:\\\\/)?)?' );
		$variants[] = array( $rr_trim, $target, '(?:/)?(?:#/?)?' );
	}

	// Percent-decoded fallback: Elementor may store a literal character (e.g. a space) where the
	// user typed a percent-encoded form (%20).  esc_url() then encodes it back to %20 at render
	// time, so the live page shows %20 but the DB value has a space.  Adding decoded variants here
	// ensures those links are caught and replaced regardless of how they were stored.
	$old_decoded = urldecode( $old_trim );
	if ( $old_decoded !== $old_trim && $trailing_slashes < 2 ) {
		$variants[] = array( str_replace( '/', '\\/', $old_decoded ), str_replace( '/', '\\/', $target ), '(?:\\\\/)?(?:#(?:\\\\/)?)?' );
		$variants[] = array( $old_decoded, $target, '(?:/)?(?:#/?)?' );
		$rr_dec_path = wp_parse_url( urldecode( $old_url ), PHP_URL_PATH );
		if ( $rr_dec_path && strlen( $rr_dec_path ) > 1 ) {
			$rr_dec_trim = rtrim( $rr_dec_path, '/' );
			$variants[]  = array( str_replace( '/', '\\/', $rr_dec_trim ), str_replace( '/', '\\/', $target ), '(?:\\\\/)?(?:#(?:\\\\/)?)?' );
			$variants[]  = array( $rr_dec_trim, $target, '(?:/)?(?:#/?)?' );
		}
	}

	foreach ( $variants as $v ) {
		list( $needle, $repl, $trail ) = $v;
		if ( $needle === '' ) {
			continue;
		}
		$pattern = '~(\\\\?")' . preg_quote( $needle, '~' ) . $trail . '(\\\\?")~';
		$raw = preg_replace_callback(
			$pattern,
			function ( $m ) use ( $repl, &$count ) {
				$count++;
				return $m[1] . $repl . $m[2];
			},
			$raw
		);
	}
	return $raw;
}

/* ============================================================
 * 5c. HELPER: process one post's Elementor data + page settings
 * ============================================================ */
function seobulkkit_lnk_elementor_one( $post_id, $old_url, $action, $new_url, &$count ) {
	global $wpdb;
	$changed = 0;

	foreach ( array( '_elementor_data', '_elementor_page_settings' ) as $key ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_id, meta_value FROM {$wpdb->postmeta}
				 WHERE post_id = %d AND meta_key = %s",
				$post_id,
				$key
			)
		);
		foreach ( $rows as $r ) {
			if ( ! is_string( $r->meta_value ) || $r->meta_value === '' ) {
				continue;
			}
			$c   = 0;
			$val = seobulkkit_lnk_raw_swap( $r->meta_value, $old_url, $action, $new_url, $c );

			// Elementor ignores the "url" field when rendering images — it looks up
			// the attachment by "id". Swap the ID regardless of whether the URL was
			// matched: the stored URL may be a size variant (-scaled, -300x200, etc.)
			// that raw_swap didn't match, but the ID in the JSON is always the original
			// attachment ID, so an ID swap alone is sufficient for Elementor to show
			// the new image.
			if ( $action === 'replace' && $new_url !== '' ) {
				$old_att_id = seobulkkit_lnk_attachment_id_from_url( $old_url );
				$new_att_id = seobulkkit_lnk_attachment_id_from_url( $new_url );
				if ( $old_att_id && $new_att_id && $old_att_id !== $new_att_id ) {
					$before_id = $val;
					$val = str_replace(
						array( '"id":' . $old_att_id, '"id": ' . $old_att_id ),
						array( '"id":' . $new_att_id, '"id": ' . $new_att_id ),
						$val
					);
					if ( $c === 0 && $val !== $before_id ) {
						$c++; // ID-only swap counts as a change when URL was not matched
					}
				}
			}

			if ( $c > 0 && $val !== $r->meta_value ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- bulk batch update of a single row by meta_id (primary key); not a meta_value lookup, and caching would return stale results.
				$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $val ), array( 'meta_id' => $r->meta_id ), array( '%s' ), array( '%d' ) );
				$changed += $c;
			}
		}
	}

	if ( $changed > 0 ) {
		delete_post_meta( $post_id, '_elementor_css' ); // bust Elementor's cached CSS for this template/page
		clean_post_cache( $post_id );
		$count += $changed;

		$ptype = get_post_type( $post_id );
		if ( $ptype === 'elementor_library' ) {
			$tt  = get_post_meta( $post_id, '_elementor_template_type', true );
			$loc = 'Elementor template' . ( $tt ? ' (' . $tt . ')' : '' );
		} else {
			$loc = 'Elementor (' . ( $ptype ? $ptype : 'item' ) . ')';
		}
		seobulkkit_lnk_log_change( $loc, $post_id, $changed );
	}
}

/* ============================================================
 * 5d. SITE-WIDE: content, Elementor (incl. header/footer
 *     templates), and navigation menus.
 * ============================================================ */
function seobulkkit_lnk_log_change( $location, $post_id, $count, $title_override = '', $edit_override = '', $view_override = '' ) {
	if ( ! isset( $GLOBALS['seobulkkit_lnk_change_log'] ) || ! is_array( $GLOBALS['seobulkkit_lnk_change_log'] ) ) {
		$GLOBALS['seobulkkit_lnk_change_log'] = array();
	}
	$t = seobulkkit_csv_title( ( $title_override !== '' ) ? $title_override : ( get_the_title( $post_id ) ? get_the_title( $post_id ) : ( '#' . $post_id ) ) );
	$e = ( $edit_override !== '' ) ? $edit_override : admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	$v = ( $view_override !== '' ) ? $view_override : ( get_permalink( $post_id ) ? get_permalink( $post_id ) : '' );
	$GLOBALS['seobulkkit_lnk_change_log'][] = array(
		'location' => $location,
		'title'    => $t,
		'type'     => get_post_type( $post_id ) ? get_post_type( $post_id ) : '',
		'edit'     => $e,
		'view'     => $v,
		'count'    => (int) $count,
	);
}

/* ============================================================
 * 5e. HELPERS: paginated sitewide post-ID query + single-post processor
 *     Used by Link Replace and Media Replace batch handlers.
 * ============================================================ */
function seobulkkit_lnk_sitewide_query_ids( $old_url, $old_id = 0 ) {
	global $wpdb;
	$seed = seobulkkit_lnk_like_seed( $old_url );
	if ( $seed === '' ) {
		return array();
	}
	$path    = wp_parse_url( $old_url, PHP_URL_PATH );
	$el_seed = ( $path && rtrim( $path, '/' ) !== '' ) ? rtrim( $path, '/' ) : $seed;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch; caching returns stale results.
	$content_ids = array_map( 'intval', (array) $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts}
			 WHERE post_status NOT IN ('trash','auto-draft')
			 AND post_content LIKE %s",
			'%' . $wpdb->esc_like( $seed ) . '%'
		)
	) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch; caching returns stale results.
	$el_ids = array_map( 'intval', (array) $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key IN ('_elementor_data','_elementor_page_settings')
			 AND meta_value LIKE %s",
			'%' . $wpdb->esc_like( $el_seed ) . '%'
		)
	) );

	// Widen the Elementor meta search to catch two additional storage forms:
	// 1. JSON-escaped slashes: Elementor may store "/path" as "\/path", so "\/irs-resolution"
	//    does not match a plain-slash LIKE for "/irs-resolution".
	// 2. Percent-decoded characters: a URL with %20 may be stored with a literal space instead,
	//    so the LIKE for "%20" misses those rows.
	$extra_el_seeds = array();
	$el_seed_jesc   = str_replace( '/', '\\/', $el_seed ); // JSON-escaped form
	if ( $el_seed_jesc !== $el_seed ) {
		$extra_el_seeds[] = $el_seed_jesc;
	}
	$el_seed_dec = urldecode( $el_seed );
	if ( $el_seed_dec !== $el_seed ) {
		$extra_el_seeds[] = $el_seed_dec;                           // decoded plain form
		$extra_el_seeds[] = str_replace( '/', '\\/', $el_seed_dec ); // decoded + JSON-escaped
	}
	foreach ( $extra_el_seeds as $xseed ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch; caching returns stale results.
		$xids   = array_map( 'intval', (array) $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
				 WHERE meta_key IN ('_elementor_data','_elementor_page_settings')
				 AND meta_value LIKE %s",
				'%' . $wpdb->esc_like( $xseed ) . '%'
			)
		) );
		$el_ids = array_unique( array_merge( $el_ids, $xids ) );
	}

	// Fallback: search by filename only — catches -scaled variants, thumbnail sizes, and
	// hosts where JSON-escaped LIKE fails. Runs in addition to path/escaped searches above.
	$filename = basename( $old_url );
	if ( $filename !== '' ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch; caching returns stale results.
		$fname_ids = array_map( 'intval', (array) $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
				 WHERE meta_key IN ('_elementor_data','_elementor_page_settings')
				 AND meta_value LIKE %s",
				'%' . $wpdb->esc_like( $filename ) . '%'
			)
		) );
		$el_ids = array_unique( array_merge( $el_ids, $fname_ids ) );
	}
	// Fallback: search by attachment ID pattern — finds the image even when the stored URL
	// is a size variant (e.g. P1577372-scaled.webp) that doesn't match the original filename.
	if ( $old_id > 0 ) {
		foreach ( array( '"id":' . $old_id, '"id": ' . $old_id ) as $id_pat ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch; caching returns stale results.
			$id_ids = array_map( 'intval', (array) $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
					 WHERE meta_key IN ('_elementor_data','_elementor_page_settings')
					 AND meta_value LIKE %s",
					'%' . $wpdb->esc_like( $id_pat ) . '%'
				)
			) );
			$el_ids = array_unique( array_merge( $el_ids, $id_ids ) );
		}
	}

	return array_unique( array_merge( $content_ids, $el_ids ) );
}

function seobulkkit_lnk_sitewide_process_one_post( $post_id, $old_url, $action, $new_url, &$count ) {
	global $wpdb;
	$post = get_post( $post_id );
	if ( $post && ! in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
		$c     = 0;
		$new   = seobulkkit_lnk_process_html( $post->post_content, $old_url, $action, $new_url, $c );
		$c_raw = 0;
		$new   = seobulkkit_lnk_raw_swap( $new, $old_url, $action, $new_url, $c_raw );
		$c    += $c_raw;
		if ( $c > 0 && $new !== $post->post_content ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch; caching returns stale results.
			$wpdb->update( $wpdb->posts, array( 'post_content' => $new ), array( 'ID' => $post_id ), array( '%s' ), array( '%d' ) );
			clean_post_cache( $post_id );
			$count += $c;
			seobulkkit_lnk_log_change( 'Page content', $post_id, $c );
		}
	}
	seobulkkit_lnk_elementor_one( $post_id, $old_url, $action, $new_url, $count );
}

function seobulkkit_lnk_sitewide_content( $old_url, $action, $new_url, &$count ) {
	global $wpdb;
	$seed = seobulkkit_lnk_like_seed( $old_url );
	if ( $seed === '' ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_content FROM {$wpdb->posts}
			 WHERE post_status NOT IN ('trash','auto-draft')
			 AND post_content LIKE %s",
			'%' . $wpdb->esc_like( $seed ) . '%'
		)
	);
	foreach ( $rows as $p ) {
		$c   = 0;
		$new = seobulkkit_lnk_process_html( $p->post_content, $old_url, $action, $new_url, $c );

		// Fallback: catch URLs in shortcode attributes (e.g. link="...url..."),
		// page-builder custom attributes, and any other quote-delimited occurrence
		// that seobulkkit_lnk_process_html (which only targets <a href>) misses.
		// seobulkkit_lnk_raw_swap is quote-boundary-anchored so it is safe on raw post_content.
		$c_raw = 0;
		$new   = seobulkkit_lnk_raw_swap( $new, $old_url, $action, $new_url, $c_raw );
		$c    += $c_raw;

		if ( $c > 0 && $new !== $p->post_content ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
			$wpdb->update( $wpdb->posts, array( 'post_content' => $new ), array( 'ID' => $p->ID ), array( '%s' ), array( '%d' ) );
			clean_post_cache( $p->ID );
			$count += $c;
			seobulkkit_lnk_log_change( 'Page content', (int) $p->ID, $c );
		}
	}
}

function seobulkkit_lnk_sitewide_elementor( $old_url, $action, $new_url, &$count ) {
	global $wpdb;
	$seed = seobulkkit_lnk_like_seed( $old_url );
	if ( $seed === '' ) {
		return;
	}

	// Elementor serialises its JSON with PHP's default forward-slash escaping, storing
	// every "/" as "\/". A seed like "tonmaisethong.com/body-massage" therefore never
	// matches the stored "tonmaisethong.com\/body-massage". Using just the URL path
	// ("/body-massage") works because the path appears after each "\/" boundary and the
	// LIKE pattern finds it as a plain substring. seobulkkit_lnk_raw_swap then uses the
	// full $old_url (which may be absolute) for precise quote-boundary replacement.
	$path      = wp_parse_url( $old_url, PHP_URL_PATH );
	$like_seed = ( $path && rtrim( $path, '/' ) !== '' ) ? rtrim( $path, '/' ) : $seed;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key IN ('_elementor_data','_elementor_page_settings')
			 AND meta_value LIKE %s",
			'%' . $wpdb->esc_like( $like_seed ) . '%'
		)
	);
	foreach ( $ids as $pid ) {
		seobulkkit_lnk_elementor_one( (int) $pid, $old_url, $action, $new_url, $count );
	}
}

function seobulkkit_lnk_sitewide_menus( $old_url, $action, $new_url, &$count ) {
	global $wpdb;
	$seed = seobulkkit_lnk_like_seed( $old_url );
	if ( $seed === '' ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT post_id, meta_value FROM {$wpdb->postmeta}
			 WHERE meta_key = '_menu_item_url' AND meta_value LIKE %s",
			'%' . $wpdb->esc_like( $seed ) . '%'
		)
	);
	$target = ( $action === 'replace' ) ? $new_url : '#';
	foreach ( $rows as $r ) {
		if ( seobulkkit_lnk_url_match( $r->meta_value, $old_url ) ) {
			update_post_meta( (int) $r->post_id, '_menu_item_url', $target );
			$count++;

			$menus     = wp_get_post_terms( (int) $r->post_id, 'nav_menu', array( 'fields' => 'names' ) );
			$menu_name = ( ! is_wp_error( $menus ) && ! empty( $menus ) ) ? $menus[0] : 'menu';
			$label     = seobulkkit_csv_title( get_the_title( (int) $r->post_id ) );
			seobulkkit_lnk_log_change(
				'Menu: ' . $menu_name,
				(int) $r->post_id,
				1,
				( $label ? $label : 'menu item' ),
				admin_url( 'nav-menus.php' ),
				''
			);
		}
	}
}

/* ============================================================
 * POST META URL REPLACE (any page builder / ACF / custom fields)
 * Handles plain text, serialized PHP, and raw JSON stored in meta.
 * Skips Elementor meta (covered by the dedicated Elementor handler).
 * ============================================================ */

/**
 * Recursively replaces $search with $replace inside any PHP value
 * (string, array, object). Preserves keys; handles nested structures
 * produced by Divi, Beaver Builder, WPBakery, ACF, etc.
 *
 * @param string $search  URL to find.
 * @param string $replace URL to substitute.
 * @param mixed  $data    Value to process (string|array|object|other).
 * @return mixed Updated value, same type as input.
 */
function seobulkkit_lnk_recursive_replace( $search, $replace, $data ) {
	if ( is_string( $data ) ) {
		return str_replace( $search, $replace, $data );
	}
	if ( is_array( $data ) ) {
		$out = array();
		foreach ( $data as $k => $v ) {
			$out[ seobulkkit_lnk_recursive_replace( $search, $replace, $k ) ] =
				seobulkkit_lnk_recursive_replace( $search, $replace, $v );
		}
		return $out;
	}
	if ( is_object( $data ) ) {
		foreach ( get_object_vars( $data ) as $k => $v ) {
			$data->$k = seobulkkit_lnk_recursive_replace( $search, $replace, $v );
		}
		return $data;
	}
	return $data; // int, bool, null — unchanged
}

/**
 * Replaces $old_url with $new_url in a single meta_value string.
 * Correctly handles:
 *   - Serialized PHP arrays/objects (re-serialized after replace so
 *     string-length prefixes stay accurate)
 *   - Plain strings and raw JSON (direct str_replace)
 *
 * @param string $value   Raw meta_value from the database.
 * @param string $old_url URL to find.
 * @param string $new_url URL to substitute.
 * @return string Updated meta value, or original if unchanged.
 */
function seobulkkit_lnk_replace_in_meta_value( $value, $old_url, $new_url ) {
	if ( strpos( $value, $old_url ) === false ) {
		return $value; // fast path
	}

	// Serialized PHP — unserialize → recursive replace → re-serialize
	// so string-length prefixes (s:XX:) remain correct after the swap.
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- required to safely update serialized page-builder data.
	$unserialized = @unserialize( $value );
	if ( false !== $unserialized || 'b:0;' === $value ) {
		$updated = seobulkkit_lnk_recursive_replace( $old_url, $new_url, $unserialized );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- re-serializing after safe in-memory replace.
		return serialize( $updated );
	}

	// Plain string / raw JSON — direct replace is safe.
	return str_replace( $old_url, $new_url, $value );
}

/**
 * Replaces $old_url with $new_url in all post meta rows for one post.
 * Skips Elementor-specific meta keys (handled separately).
 *
 * @param int    $post_id  Post to process.
 * @param string $old_url  URL to find.
 * @param string $new_url  URL to substitute.
 * @return int Number of meta rows updated.
 */
function seobulkkit_lnk_postmeta_replace_one( $post_id, $old_url, $new_url ) {
	global $wpdb;
	$seed = seobulkkit_lnk_like_seed( $old_url );
	if ( '' === $seed ) {
		return 0;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta}
			 WHERE post_id = %d
			   AND meta_key NOT IN ('_elementor_data','_elementor_page_settings')
			   AND meta_value LIKE %s",
			$post_id,
			'%' . $wpdb->esc_like( $seed ) . '%'
		)
	);
	$updated = 0;
	foreach ( $rows as $row ) {
		$new_value = seobulkkit_lnk_replace_in_meta_value( $row->meta_value, $old_url, $new_url );
		if ( $new_value !== $row->meta_value ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- bulk batch update by meta_id (primary key); meta_value here is the SET column, not a WHERE filter.
			$wpdb->update(
				$wpdb->postmeta,
				array( 'meta_value' => $new_value ),
				array( 'meta_id' => (int) $row->meta_id ),
				array( '%s' ),
				array( '%d' )
			);
			$updated++;
		}
	}
	if ( $updated > 0 ) {
		clean_post_cache( $post_id );
		seobulkkit_lnk_log_change( 'Post meta', $post_id, $updated );
	}
	return $updated;
}

/**
 * Site-wide version: finds every post that has $old_url in any meta value
 * (excluding Elementor meta) and replaces it with $new_url.
 *
 * @param string $old_url URL to find.
 * @param string $new_url URL to substitute.
 * @param int    $count   Passed by reference; incremented by rows updated.
 */
function seobulkkit_lnk_sitewide_postmeta( $old_url, $new_url, &$count ) {
	global $wpdb;
	$seed = seobulkkit_lnk_like_seed( $old_url );
	if ( '' === $seed ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
	$post_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key NOT IN ('_elementor_data','_elementor_page_settings')
			   AND meta_value LIKE %s",
			'%' . $wpdb->esc_like( $seed ) . '%'
		)
	);
	foreach ( $post_ids as $pid ) {
		$updated = seobulkkit_lnk_postmeta_replace_one( (int) $pid, $old_url, $new_url );
		$count  += $updated;
	}
}

/**
 * Search wp_options for option values containing $old_url and replace with $new_url.
 * Handles serialized data (theme mods, widget data, plugin settings).
 * Skips transients and site-transients to avoid bloat.
 *
 * @param string $old_url URL to find.
 * @param string $new_url URL to replace with.
 * @param int    &$count  Reference counter incremented per changed option row.
 */
function seobulkkit_lnk_sitewide_wp_options( $old_url, $new_url, &$count ) {
	global $wpdb;
	$seed = seobulkkit_lnk_like_seed( $old_url );
	if ( '' === $seed ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT option_name, option_value FROM {$wpdb->options}
			 WHERE option_name NOT LIKE %s
			   AND option_name NOT LIKE %s
			   AND option_name NOT LIKE %s
			   AND option_value LIKE %s
			 LIMIT 500",
			'_transient_%',
			'_site_transient_%',
			'seobulkkit_%',
			'%' . $wpdb->esc_like( $seed ) . '%'
		)
	);
	if ( ! $rows ) {
		return;
	}
	$changed = 0;
	foreach ( $rows as $row ) {
		$new_val = seobulkkit_lnk_replace_in_meta_value( $row->option_value, $old_url, $new_url );
		if ( $new_val === $row->option_value ) {
			continue;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
		$wpdb->update(
			$wpdb->options,
			array( 'option_value' => $new_val ),
			array( 'option_name' => $row->option_name ),
			array( '%s' ),
			array( '%s' )
		);
		wp_cache_delete( $row->option_name, 'options' );
		$changed++;
	}
	if ( $changed > 0 ) {
		$count += $changed;
		seobulkkit_lnk_log_change( 'wp_options (theme mods / widgets / settings)', 0, $changed, 'wp_options table', admin_url( 'options.php' ), '' );
	}
}

/**
 * Return the attachment post ID for a given image URL, or 0 if not found.
 * Tries attachment_url_to_postid() first, then falls back to a guid query.
 *
 * @param string $url Image URL.
 * @return int Attachment post ID, or 0.
 */
function seobulkkit_lnk_attachment_id_from_url( $url ) {
	$id = attachment_url_to_postid( $url );
	if ( $id ) {
		return (int) $id;
	}
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation.
	$id = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE guid = %s AND post_type = 'attachment' LIMIT 1",
			$url
		)
	);
	return $id;
}

/**
 * Swap _thumbnail_id (featured image) when replacing one image URL with another.
 * Only acts when both URLs resolve to real Media Library attachments and their IDs differ.
 * Works for any image — not just featured images, but any attachment-based thumbnail reference.
 *
 * @param string $old_url Old image URL.
 * @param string $new_url New image URL.
 * @param int    &$count  Reference counter incremented per updated post.
 */
function seobulkkit_lnk_thumbnail_id_replace( $old_url, $new_url, &$count ) {
	if ( '' === $new_url ) {
		return;
	}
	$old_id = seobulkkit_lnk_attachment_id_from_url( $old_url );
	$new_id = seobulkkit_lnk_attachment_id_from_url( $new_url );
	if ( ! $old_id || ! $new_id || $old_id === $new_id ) {
		return;
	}
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
	$post_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key = '_thumbnail_id' AND meta_value = %s",
			(string) $old_id
		)
	);
	foreach ( $post_ids as $pid ) {
		update_post_meta( (int) $pid, '_thumbnail_id', (string) $new_id );
		clean_post_cache( (int) $pid );
		seobulkkit_lnk_log_change( 'Featured image (_thumbnail_id)', (int) $pid, 1 );
		$count++;
	}
}

/* ============================================================
 * 6. HANDLE CSV UPLOAD (creates the job)
 * ============================================================ */
function seobulkkit_lnk_handle_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'You do not have permission to do this.';
	}
	if ( ! isset( $_POST['seobulkkit_lnk_upload_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_lnk_upload_nonce'] ) ), 'seobulkkit_lnk_upload' ) ) {
		return 'Security check failed. Please reload and try again.';
	}
	if ( empty( $_FILES['seobulkkit_lnk_csv']['tmp_name'] ) ) {
		return 'No file was uploaded.';
	}

	$name = isset( $_FILES['seobulkkit_lnk_csv']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_lnk_csv']['name'] ) ) : 'links.csv';
	if ( ! preg_match( '/\.(csv|xlsx)$/i', $name ) ) {
		return 'Please upload a .csv or .xlsx file.';
	}

	$upload = seobulkkit_handle_csv_upload( 'seobulkkit_lnk_csv' );
	if ( is_wp_error( $upload ) ) {
		return $upload->get_error_message();
	}
	$dest     = $upload['file'];
	$dest_dir = dirname( $dest );

	// Normalize line endings (Windows \r\n and classic Mac \r) and strip BOM.
	$raw = file_get_contents( $dest );
	if ( $raw !== false ) {
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
		$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
		file_put_contents( $dest, $raw );
	}

	// Detect header + column mapping.
	$idx_page = 0; // defaults match the sample data order: A=source/page, B=current/old, C=replacement
	$idx_old  = 1;
	$idx_new  = 2;
	$has_header = false;
	$total      = 0;

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( ( $fh = fopen( $dest, 'r' ) ) !== false ) {
		$first = fgetcsv( $fh );
		if ( $first !== false ) {
			$cell0 = isset( $first[0] ) ? strtolower( trim( $first[0] ) ) : '';
			$looks_url = ( strpos( $cell0, 'http' ) === 0 || strpos( $cell0, '/' ) === 0 );

			if ( ! $looks_url ) {
				$has_header     = true;
				$header_matched = false;
				foreach ( $first as $i => $head ) {
					$h = strtolower( trim( $head ) );
					if ( strpos( $h, 'page' ) !== false || strpos( $h, 'source' ) !== false ) {
						$idx_page       = $i;
						$header_matched = true;
					} elseif ( strpos( $h, 'suggest' ) !== false || strpos( $h, 'new' ) !== false || strpos( $h, 'replace' ) !== false || strpos( $h, 'need' ) !== false ) {
						$idx_new        = $i;
						$header_matched = true;
					} elseif ( strpos( $h, 'broken' ) !== false || strpos( $h, 'old' ) !== false || strpos( $h, 'existing' ) !== false || strpos( $h, 'current' ) !== false ) {
						$idx_old        = $i;
						$header_matched = true;
					}
				}
			} else {
				$total++; // first row was data
			}
		}
		while ( fgetcsv( $fh ) !== false ) {
			$total++;
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	if ( $total < 1 ) {
		wp_delete_file( $dest );
		return 'The CSV appears to be empty.';
	}

	if ( $has_header && empty( $header_matched ) ) {
		wp_delete_file( $dest );
		return 'There is nothing to update in Link Replace — this file has no recognised link columns (expected headers like "Current URL", "Source URL", "Need to Replace With"). Please check the sample file.';
	}

	$batch       = isset( $_POST['seobulkkit_lnk_batch'] ) ? max( 1, (int) $_POST['seobulkkit_lnk_batch'] ) : SEOBULKKIT_LNK_DEFAULT_BATCH;
	$remove_mode = ( isset( $_POST['seobulkkit_lnk_remove_mode'] ) && $_POST['seobulkkit_lnk_remove_mode'] === 'unwrap' ) ? 'unwrap' : 'hash';
	$scope       = ( isset( $_POST['seobulkkit_lnk_scope'] ) && $_POST['seobulkkit_lnk_scope'] === 'site' ) ? 'site' : 'page';

	$report = trailingslashit( $dest_dir ) . 'report-' . time() . '.csv';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( ( $rh = fopen( $report, 'w' ) ) !== false ) {
		fwrite( $rh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $rh, array( 'Broken Link', 'New Link', 'Action', 'Where Updated', 'Item Title', 'Item Type', 'Edit Link', 'View Link', 'Status' ) );
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	update_option( SEOBULKKIT_LNK_OPTION_KEY, array(
		'file'        => $dest,
		'report'      => $report,
		'has_header'  => $has_header,
		'idx_page'    => $idx_page,
		'idx_old'     => $idx_old,
		'idx_new'     => $idx_new,
		'remove_mode' => $remove_mode,
		'scope'       => $scope,
		'total'       => $total,
		'offset'      => 0,
		'replaced'    => 0,
		'removed'     => 0,
		'skipped'     => 0,
		'not_found'   => array(),
		'batch'       => $batch,
		'started'     => time(),
		'done'        => false,
	), false );

	$map = sprintf(
		'Detected columns -> Page: col %s, Broken link: col %s, Suggestion: col %s. Scope: %s. Removal mode: %s.',
		chr( 65 + $idx_page ),
		chr( 65 + $idx_old ),
		chr( 65 + $idx_new ),
		( $scope === 'page' ? 'only the page in the CSV' : 'entire site (content, Elementor, menus)' ),
		( $remove_mode === 'hash' ? 'replace with #' : 'remove link, keep text' )
	);
	return $map;
}

/* ============================================================
 * 7. AJAX: PROCESS ONE BATCH
 * ============================================================ */
add_action( 'wp_ajax_' . SEOBULKKIT_LNK_AJAX_ACTION, function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'permission' );
	}
	check_ajax_referer( 'seobulkkit_lnk_batch', 'nonce' );

	$job = get_option( SEOBULKKIT_LNK_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) ) {
		wp_send_json_error( 'no-job' );
	}
	if ( ! empty( $job['done'] ) ) {
		wp_send_json_success( seobulkkit_lnk_progress_payload( $job ) );
	}

	global $wpdb;
	$batch_size  = max( 1, (int) $job['batch'] );
	$start_index = (int) $job['offset'];
	$skip_header = ! empty( $job['has_header'] );
	$mode        = $job['remove_mode'];
	$ip = (int) $job['idx_page']; $io = (int) $job['idx_old']; $in = (int) $job['idx_new'];

	$fh = fopen( $job['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.
	if ( ! $fh ) {
		wp_send_json_error( 'open-fail' );
	}
	if ( $skip_header ) {
		fgetcsv( $fh );
	}
	$row_index = 0;
	while ( $row_index < $start_index && fgetcsv( $fh ) !== false ) {
		$row_index++;
	}

	$rh = ! empty( $job['report'] ) ? fopen( $job['report'], 'a' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV streaming; no WP_Filesystem equivalent.

	$batch_log = array(); // per-row log for this batch, sent back to the browser for the live console.

	// Sitewide-pagination resume: if a prior batch stored lnk_sw_state, process the next chunk.
	if ( ! empty( $job['lnk_sw_state'] ) ) {
		$sws       = &$job['lnk_sw_state'];
		$pagesz    = 50;
		$ids       = $sws['ids'];
		$off       = $sws['offset'];
		$total_ids = count( $ids );
		$end       = min( $off + $pagesz, $total_ids );

		$GLOBALS['seobulkkit_lnk_change_log'] = array();
		if ( isset( $sws['ops'] ) ) {
			// Multi-op path (v1.8.1+): apply every batched operation to each post in this chunk.
			for ( $i = $off; $i < $end; $i++ ) {
				foreach ( $sws['ops'] as &$op ) {
					$c = 0;
					seobulkkit_lnk_sitewide_process_one_post( $ids[ $i ], $op['eff_old'], $op['action'], $op['eff_new'], $c );
					if ( $c > 0 ) {
						$op['posts_done']++;
						$op['changes'] += $c;
					}
				}
				unset( $op );
			}
		} else {
			// Single-op path (jobs started before v1.8.1 / backward compat).
			for ( $i = $off; $i < $end; $i++ ) {
				$c = 0;
				seobulkkit_lnk_sitewide_process_one_post( $ids[ $i ], $sws['eff_old'], $sws['action'], $sws['eff_new'], $c );
				if ( $c > 0 ) {
					$sws['posts_done']++;
					$sws['changes'] += $c;
				}
			}
		}
		$sws['offset'] = $end;

		if ( $end >= $total_ids ) {
			// Final chunk: run fast sitewide ops (menus, postmeta, options, thumbnail ID).
			if ( isset( $sws['ops'] ) ) {
				foreach ( $sws['ops'] as &$op ) {
					$fast_c = 0;
					seobulkkit_lnk_sitewide_menus( $op['eff_old'], $op['action'], $op['eff_new'], $fast_c );
					if ( $op['action'] === 'replace' ) {
						seobulkkit_lnk_sitewide_postmeta( $op['eff_old'], $op['eff_new'], $fast_c );
						seobulkkit_lnk_sitewide_wp_options( $op['eff_old'], $op['eff_new'], $fast_c );
						seobulkkit_lnk_thumbnail_id_replace( $op['eff_old'], $op['eff_new'], $fast_c );
					}
					$op['changes'] += $fast_c;
				}
				unset( $op );
				foreach ( $sws['ops'] as $op ) {
					if ( $op['changes'] > 0 ) {
						if ( $op['action'] === 'replace' ) {
							$job['replaced']++;
						} else {
							$job['removed']++;
						}
						$sw_status = $op['action_lbl'] . ' → ' . seobulkkit_console_snip( $op['shown_new'], 50 ) . ' (' . $op['changes'] . ' location(s))';
					} else {
						$job['not_found'][] = $op['old_url'] . ' (not found anywhere)';
						$sw_status          = 'Link not found anywhere';
					}
					if ( $rh ) {
						fputcsv( $rh, array( $op['old_url'], $op['shown_new'], $op['action_lbl'], 'Site-wide', '-', '-', '-', '-', $op['changes'] > 0 ? 'Updated' : 'Not found' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
					}
					$batch_log[] = array(
						'url'    => $op['old_url'],
						'status' => $op['changes'] > 0 ? ( $op['action'] === 'replace' ? 'replaced' : 'removed' ) : 'not_found',
						'msg'    => $sw_status,
					);
				}
			} else {
				// Single-op final chunk (backward compat).
				$fast_c = 0;
				seobulkkit_lnk_sitewide_menus( $sws['eff_old'], $sws['action'], $sws['eff_new'], $fast_c );
				if ( $sws['action'] === 'replace' ) {
					seobulkkit_lnk_sitewide_postmeta( $sws['eff_old'], $sws['eff_new'], $fast_c );
					seobulkkit_lnk_sitewide_wp_options( $sws['eff_old'], $sws['eff_new'], $fast_c );
					seobulkkit_lnk_thumbnail_id_replace( $sws['eff_old'], $sws['eff_new'], $fast_c );
				}
				$sws['changes'] += $fast_c;

				if ( $sws['changes'] > 0 ) {
					if ( $sws['action'] === 'replace' ) {
						$job['replaced']++;
					} else {
						$job['removed']++;
					}
					$sw_status = $sws['action_lbl'] . ' → ' . seobulkkit_console_snip( $sws['shown_new'], 50 ) . ' (' . $sws['changes'] . ' location(s))';
				} else {
					$job['not_found'][] = $sws['old_url'] . ' (not found anywhere)';
					$sw_status          = 'Link not found anywhere';
				}
				if ( $rh ) {
					fputcsv( $rh, array( $sws['old_url'], $sws['shown_new'], $sws['action_lbl'], 'Site-wide', '-', '-', '-', '-', $sws['changes'] > 0 ? 'Updated' : 'Not found' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
				}
				$batch_log[] = array(
					'url'    => $sws['old_url'],
					'status' => $sws['changes'] > 0 ? ( $sws['action'] === 'replace' ? 'replaced' : 'removed' ) : 'not_found',
					'msg'    => $sw_status,
				);
			}
			unset( $job['lnk_sw_state'] );
			seobulkkit_clear_page_caches();
			if ( $job['offset'] >= (int) $job['total'] ) {
				$job['done'] = true;
			}
		} else {
			$sw_pct      = round( ( $sws['offset'] / $total_ids ) * 100 );
			$display_url = ( isset( $sws['ops'] ) && count( $sws['ops'] ) > 1 ) ? '(batch: ' . count( $sws['ops'] ) . ' links)' : $sws['old_url'];
			$batch_log[] = array( 'url' => $display_url, 'status' => 'processing', 'msg' => 'Site-wide: processed ' . $sws['offset'] . '/' . $total_ids . ' posts (' . $sw_pct . '%)...' );
		}

		if ( $rh ) {
			fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		update_option( SEOBULKKIT_LNK_OPTION_KEY, $job, false );
		$payload = seobulkkit_lnk_progress_payload( $job );
		if ( ! empty( $job['lnk_sw_state'] ) ) {
			$_sws            = $job['lnk_sw_state'];
			$n_rows_in_state = isset( $_sws['ops'] ) ? count( $_sws['ops'] ) : 1;
			$payload['percent'] = min( 99, $payload['percent'] + (int) round( ( $_sws['offset'] / max( 1, count( $_sws['ids'] ) ) ) * ( 100.0 * $n_rows_in_state / max( 1, (int) $job['total'] ) ) ) );
		}
		$payload['rows'] = $batch_log;
		wp_send_json_success( $payload );
	}

	$processed = 0;
	while ( $processed < $batch_size && ( $row = fgetcsv( $fh ) ) !== false ) {
		$row_index++;
		$processed++;

		$page_url = isset( $row[ $ip ] ) ? trim( $row[ $ip ] ) : '';
		$old_url  = isset( $row[ $io ] ) ? trim( $row[ $io ] ) : '';
		$new_raw  = isset( $row[ $in ] ) ? trim( $row[ $in ] ) : '';

		// Missing current URL — always skip.
		if ( $old_url === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( '(blank)', $new_raw, 'Skipped', '-', '-', '-', '-', '-', 'Missing current URL' ) );
			}
			$batch_log[] = array( 'url' => '(blank)', 'status' => 'skipped', 'msg' => 'Missing current URL' );
			continue;
		}
		// Missing page URL — only required when scope is page-specific.
		if ( $job['scope'] === 'page' && $page_url === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $old_url, $new_raw, 'Skipped', '-', '-', '-', '-', '-', 'Missing page URL or broken link' ) );
			}
			$batch_log[] = array( 'url' => $old_url, 'status' => 'skipped', 'msg' => 'Missing page URL or broken link' );
			continue;
		}

		// Blank suggestion = do nothing (skip this row).
		if ( $new_raw === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $old_url, '(blank)', 'Skipped', '-', '-', '-', '-', '-', 'Suggestion blank, left unchanged' ) );
			}
			$batch_log[] = array( 'url' => $old_url, 'status' => 'skipped', 'msg' => 'Suggestion blank, left unchanged' );
			continue;
		}

		// Decide action. Only an explicit remove instruction or "#" removes.
		$is_remove = ( $new_raw === '#' || preg_match( '/^\s*remove\b/i', $new_raw ) );
		if ( $is_remove ) {
			$action     = $mode; // 'unwrap' or 'hash'
			$new_url    = ( $mode === 'hash' ) ? '#' : '';
			$action_lbl = ( $mode === 'hash' ) ? 'Set to #' : 'Removed (unwrapped)';
			$shown_new  = ( $mode === 'hash' ) ? '#' : '(link removed)';
		} else {
			$action     = 'replace';
			$new_url    = $new_raw;
			$action_lbl = 'Replaced';
			$shown_new  = $new_url;
		}

		$GLOBALS['seobulkkit_lnk_change_log'] = array(); // reset detailed log for this row

		$content_changed   = 0;
		$elementor_changed = 0;
		$menu_changed      = 0;
		$meta_changed      = 0;

		// Page builders (Elementor, Divi, etc.) and WordPress store absolute URLs internally.
		// If the user supplies a root-relative path (e.g. /body-massage/), resolve it to an
		// absolute URL with home_url() so quote-boundary matching in seobulkkit_lnk_raw_swap
		// can find the stored value. The original $old_url / $new_url are kept for display.
		$eff_old = ( $old_url !== '' && $old_url[0] === '/' ) ? home_url( $old_url ) : $old_url;
		if ( $action === 'replace' && $new_url !== '' && $new_url[0] === '/' ) {
			$eff_new = home_url( $new_url );
		} else {
			$eff_new = $new_url;
		}

		if ( $job['scope'] === 'page' ) {
			$post_id = seobulkkit_lnk_resolve_page( $page_url );
			if ( ! $post_id ) {
				$job['not_found'][] = $page_url . ' (page not found)';
				if ( $rh ) {
					fputcsv( $rh, array( $old_url, $shown_new, $action_lbl, '-', '-', '-', '-', '-', 'Page URL could not be resolved' ) );
				}
				$batch_log[] = array( 'url' => $old_url, 'status' => 'not_found', 'msg' => 'Page URL could not be resolved' );
				continue;
			}
			$post = get_post( $post_id );
			if ( $post ) {
				$new_content = seobulkkit_lnk_process_html( $post->post_content, $eff_old, $action, $eff_new, $content_changed );

				// Fallback: catch URLs in shortcode attributes (e.g. link="...url...") that
				// seobulkkit_lnk_process_html (which only targets <a href>) misses.
				$c_raw       = 0;
				$new_content = seobulkkit_lnk_raw_swap( $new_content, $eff_old, $action, $eff_new, $c_raw );
				$content_changed += $c_raw;

				if ( $content_changed > 0 && $new_content !== $post->post_content ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation; caching would return stale results.
					$wpdb->update( $wpdb->posts, array( 'post_content' => $new_content ), array( 'ID' => $post_id ), array( '%s' ), array( '%d' ) );
					clean_post_cache( $post_id );
					seobulkkit_lnk_log_change( 'Page content', $post_id, $content_changed );
				}
			}
			seobulkkit_lnk_elementor_one( $post_id, $eff_old, $action, $eff_new, $elementor_changed );
			// Replace in all other post meta (Divi, Beaver Builder, WPBakery, ACF, etc.)
			if ( $action === 'replace' ) {
				$meta_changed += seobulkkit_lnk_postmeta_replace_one( $post_id, $eff_old, $eff_new );
				// Swap featured image (_thumbnail_id) when replacing one image URL with another.
				seobulkkit_lnk_thumbnail_id_replace( $eff_old, $eff_new, $meta_changed );
			}
		} else {
			// Site-wide (paginated): collect this row and all consecutive valid sitewide rows into one
			// batch so each post is visited only once regardless of how many link rules there are.
			// menus/postmeta/options run on the final chunk after all post content is processed.
			$ops = array(
				array(
					'old_url'    => $old_url,
					'shown_new'  => $shown_new,
					'eff_old'    => $eff_old,
					'eff_new'    => $eff_new,
					'action'     => $action,
					'action_lbl' => $action_lbl,
					'changes'    => 0,
					'posts_done' => 0,
				),
			);

			// Look ahead: read subsequent CSV rows into the same batch (cap at 20 ops total).
			while ( count( $ops ) < 20 && ( $ahead = fgetcsv( $fh ) ) !== false ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fgetcsv
				$row_index++;
				$a_old_raw = isset( $ahead[ $io ] ) ? trim( $ahead[ $io ] ) : '';
				$a_new_raw = isset( $ahead[ $in ] ) ? trim( $ahead[ $in ] ) : '';

				if ( $a_old_raw === '' ) {
					$job['skipped']++;
					if ( $rh ) {
						fputcsv( $rh, array( '(blank)', $a_new_raw, 'Skipped', '-', '-', '-', '-', '-', 'Missing current URL' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
					}
					continue;
				}
				if ( $a_new_raw === '' ) {
					$job['skipped']++;
					if ( $rh ) {
						fputcsv( $rh, array( $a_old_raw, '(blank)', 'Skipped', '-', '-', '-', '-', '-', 'Suggestion blank, left unchanged' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
					}
					continue;
				}

				$a_is_remove  = ( $a_new_raw === '#' || preg_match( '/^\s*remove\b/i', $a_new_raw ) );
				$a_action     = $a_is_remove ? $mode : 'replace';
				$a_new_url    = $a_is_remove ? ( $mode === 'hash' ? '#' : '' ) : $a_new_raw;
				$a_action_lbl = $a_is_remove ? ( $mode === 'hash' ? 'Set to #' : 'Removed (unwrapped)' ) : 'Replaced';
				$a_shown_new  = $a_is_remove ? ( $mode === 'hash' ? '#' : '(link removed)' ) : $a_new_raw;
				$a_eff_old    = ( $a_old_raw[0] === '/' ) ? home_url( $a_old_raw ) : $a_old_raw;
				$a_eff_new    = ( $a_action === 'replace' && $a_new_url !== '' && $a_new_url[0] === '/' ) ? home_url( $a_new_url ) : $a_new_url;

				$ops[] = array(
					'old_url'    => $a_old_raw,
					'shown_new'  => $a_shown_new,
					'eff_old'    => $a_eff_old,
					'eff_new'    => $a_eff_new,
					'action'     => $a_action,
					'action_lbl' => $a_action_lbl,
					'changes'    => 0,
					'posts_done' => 0,
				);
			}

			// Union of post IDs that contain any of the old URLs.
			$all_sw_ids = array();
			foreach ( $ops as $op_item ) {
				$op_ids     = seobulkkit_lnk_sitewide_query_ids( $op_item['eff_old'] );
				$all_sw_ids = array_unique( array_merge( $all_sw_ids, $op_ids ) );
			}

			$n_ops               = count( $ops );
			$job['lnk_sw_state'] = array(
				'ops'     => $ops,
				'old_url' => $n_ops > 1 ? '(batch: ' . $n_ops . ' links)' : $ops[0]['old_url'],
				'ids'     => $all_sw_ids,
				'offset'  => 0,
			);
			$batch_log[] = array(
				'url'    => $job['lnk_sw_state']['old_url'],
				'status' => 'processing',
				'msg'    => 'Site-wide: found ' . count( $all_sw_ids ) . ' post(s) to process...',
			);
			break;
		}

		$changes       = isset( $GLOBALS['seobulkkit_lnk_change_log'] ) ? $GLOBALS['seobulkkit_lnk_change_log'] : array();
		$total_changed = $content_changed + $elementor_changed + $menu_changed + $meta_changed;

		if ( $total_changed === 0 || empty( $changes ) ) {
			$job['not_found'][] = $old_url . ' (not found anywhere)';
			if ( $rh ) {
				fputcsv( $rh, array( $old_url, $shown_new, $action_lbl, '-', '-', '-', '-', '-', 'Link not found' ) );
			}
			$batch_log[] = array( 'url' => $old_url, 'status' => 'not_found', 'msg' => 'Link not found anywhere' );
			continue;
		}

		if ( $action === 'replace' ) {
			$job['replaced']++;
		} else {
			$job['removed']++;
		}

		// One detailed line per actual change: where, what item, and how many links.
		if ( $rh ) {
			foreach ( $changes as $chg ) {
				$where = $chg['location'];
				if ( (int) $chg['count'] > 1 ) {
					$where .= ' (' . (int) $chg['count'] . ' links)';
				}
				fputcsv( $rh, array(
					$old_url,
					$shown_new,
					$action_lbl,
					$where,
					$chg['title'],
					$chg['type'],
					$chg['edit'],
					$chg['view'],
					'Updated',
				) );
			}
		}

		$batch_log[] = array(
			'url'    => $old_url,
			'status' => ( $action === 'replace' ) ? 'replaced' : 'removed',
			'msg'    => $action_lbl . ' → ' . seobulkkit_console_snip( $shown_new, 50 ) . ' (' . count( $changes ) . ' location(s))',
		);
	}

	if ( $rh ) {
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$job['offset'] = $row_index;
	if ( $row_index >= (int) $job['total'] && empty( $job['lnk_sw_state'] ) ) {
		$job['done'] = true;
		seobulkkit_clear_page_caches();
	}

	update_option( SEOBULKKIT_LNK_OPTION_KEY, $job, false );

	$payload         = seobulkkit_lnk_progress_payload( $job );
	$payload['rows'] = $batch_log;
	wp_send_json_success( $payload );
} );

function seobulkkit_lnk_progress_payload( $job ) {
	$total = max( 1, (int) $job['total'] );
	return array(
		'total'     => (int) $job['total'],
		'offset'    => (int) $job['offset'],
		'replaced'  => (int) $job['replaced'],
		'removed'   => (int) $job['removed'],
		'skipped'   => (int) $job['skipped'],
		'not_found' => array_values( $job['not_found'] ),
		'percent'   => min( 100, round( ( (int) $job['offset'] / $total ) * 100 ) ),
		'done'      => ! empty( $job['done'] ),
	);
}

/* ============================================================
 * 8. RESET / CLEAR JOB
 * ============================================================ */
function seobulkkit_lnk_clear_job() {
	$job = get_option( SEOBULKKIT_LNK_OPTION_KEY );
	if ( $job && ! empty( $job['file'] ) && file_exists( $job['file'] ) ) {
		wp_delete_file( $job['file'] );
	}
	if ( $job && ! empty( $job['report'] ) && file_exists( $job['report'] ) ) {
		wp_delete_file( $job['report'] );
	}
	delete_option( SEOBULKKIT_LNK_OPTION_KEY );
}

/* ============================================================
 * 8b. DOWNLOAD REPORT
 * ============================================================ */
add_action( 'admin_post_seobulkkit_lnk_download_report', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_lnk_download' );

	$job = get_option( SEOBULKKIT_LNK_OPTION_KEY );
	if ( ! $job || empty( $job['report'] ) || ! file_exists( $job['report'] ) ) {
		wp_die( 'No report is available yet. Load a CSV and run first.' );
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$_domain = wp_parse_url( home_url(), PHP_URL_HOST );
	header( 'Content-Disposition: attachment; filename="' . $_domain . '-Link_Replace_Status-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$_csv_data = rtrim( file_get_contents( $job['report'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	header( 'Content-Length: ' . strlen( $_csv_data ) );
	echo $_csv_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

/* ============================================================
 * 9. ADMIN PAGE
 * ============================================================ */
function seobulkkit_lnk_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';

	if ( isset( $_POST['seobulkkit_lnk_reset'] ) && check_admin_referer( 'seobulkkit_lnk_reset', 'seobulkkit_lnk_reset_nonce' ) ) {
		seobulkkit_lnk_clear_job();
		$notice = '<div class="notice notice-info"><p>Previous job cleared.</p></div>';
	}

	if ( isset( $_POST['seobulkkit_lnk_do_upload'] ) ) {
		$result = seobulkkit_lnk_handle_upload();
		if ( is_string( $result ) && strpos( $result, 'Detected columns' ) === 0 ) {
			$notice = '<div class="notice notice-success"><p>CSV loaded. ' . esc_html( $result ) . ' The run starts automatically below.</p></div>';
		} else {
			$notice = '<div class="notice notice-error"><p>' . esc_html( $result ) . '</p></div>';
		}
	}

	$job         = get_option( SEOBULKKIT_LNK_OPTION_KEY );
	$ajax_url    = admin_url( 'admin-ajax.php' );
	$batch_nonce = wp_create_nonce( 'seobulkkit_lnk_batch' );
	$has_job     = $job && ! empty( $job['file'] ) && file_exists( $job['file'] );
	$report_url  = wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_lnk_download_report' ), 'seobulkkit_lnk_download' );
	?>
		<?php echo wp_kses_post( $notice ); ?>

		<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;">
			<p style="margin:0;color:#666;">Finds each old link and replaces or removes it. Site-wide scope covers all page/post content, all Elementor data (including header and footer templates), and your navigation menus, so links in menus and global templates are caught too. Multilingual (Polylang/WPML) duplicates are covered automatically. Clear your caches afterwards.</p>
		</div>

		<h2>Step 1: Upload CSV</h2>
		<p style="color:#666;">Header names are auto-detected: <strong>Source URL</strong> (the page containing the link), <strong>Current URL</strong> (the old/broken link or image URL to find), <strong>Need to Replace With</strong> (the replacement). A value of <strong>Remove This URL</strong> (or just <code>#</code>) removes the link. A real URL replaces it. A <strong>blank</strong> is left unchanged (nothing happens to that row).</p>
		<form method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( 'seobulkkit_lnk_upload', 'seobulkkit_lnk_upload_nonce' ); ?>
			<?php
			$cur_scope  = ( $has_job && isset( $job['scope'] ) ) ? $job['scope'] : 'page';
			$cur_remove = ( $has_job && isset( $job['remove_mode'] ) ) ? $job['remove_mode'] : 'hash';
			?>
			<p>
				<strong>Where to fix the links:</strong><br>
				<label style="margin-right:18px;"><input type="radio" name="seobulkkit_lnk_scope" value="site"<?php checked( $cur_scope, 'site' ); ?>> Entire site (content, Elementor header/footer, menus) &mdash; recommended for menu and template links</label><br>
				<label><input type="radio" name="seobulkkit_lnk_scope" value="page"<?php checked( $cur_scope, 'page' ); ?>> Only the page named in the CSV</label>
			</p>
			<p>
				<strong>When a row says Remove:</strong><br>
				<label style="margin-right:18px;"><input type="radio" name="seobulkkit_lnk_remove_mode" value="unwrap"<?php checked( $cur_remove, 'unwrap' ); ?>> Remove the link, keep the visible text</label>
				<label><input type="radio" name="seobulkkit_lnk_remove_mode" value="hash"<?php checked( $cur_remove, 'hash' ); ?>> Replace the link with <code>#</code></label>
			</p>
			<p>
				<input type="file" name="seobulkkit_lnk_csv" accept=".csv,.xlsx" required>
				<label style="margin-left:14px;">Batch size:
					<input type="number" name="seobulkkit_lnk_batch" value="<?php echo esc_attr( $has_job ? (int) $job['batch'] : SEOBULKKIT_LNK_DEFAULT_BATCH ); ?>" min="1" max="200" style="width:70px;">
				</label>
				<button type="submit" name="seobulkkit_lnk_do_upload" value="1" class="button button-secondary">Load File</button>
			</p>
		</form>

		<?php if ( $has_job ) : ?>
			<hr>
			<h2>Step 2: Run</h2>
			<p>
				Total rows: <strong><?php echo (int) $job['total']; ?></strong> |
				Processed: <strong id="seobulkkit-lnk-offset"><?php echo (int) $job['offset']; ?></strong> |
				Replaced: <strong id="seobulkkit-lnk-rep"><?php echo (int) $job['replaced']; ?></strong> |
				Removed: <strong id="seobulkkit-lnk-rem"><?php echo (int) $job['removed']; ?></strong> |
				Skipped: <strong id="seobulkkit-lnk-skip"><?php echo (int) $job['skipped']; ?></strong> |
				Not found: <strong id="seobulkkit-lnk-nf"><?php echo count( $job['not_found'] ); ?></strong>
			</p>

			<div style="background:#e5e5e5;border-radius:4px;height:22px;width:100%;max-width:640px;overflow:hidden;margin:10px 0;">
				<div id="seobulkkit-lnk-bar" style="height:100%;width:<?php echo (int) ( $job['total'] ? round( ( $job['offset'] / max( 1, $job['total'] ) ) * 100 ) : 0 ); ?>%;background:#2271b1;transition:width .3s;"></div>
			</div>

			<p>
				<button id="seobulkkit-lnk-step" class="button button-secondary">Process One Batch</button>
				<button id="seobulkkit-lnk-auto" class="button button-primary">Auto-Run</button>
				<button id="seobulkkit-lnk-pause" class="button" style="display:none;">Pause</button>
				<a href="<?php echo esc_url( $report_url ); ?>" class="button">Download report (CSV)</a>
			</p>
			<p style="color:#888;font-size:12px;">The report logs every individual change on its own line: Broken Link, New Link, Action, Where Updated (page, Elementor header/footer template, or which menu), Item Title, Item Type, Edit Link, View Link, Status. So you can open each item and confirm from-to. Opens in Excel.</p>
			<p id="seobulkkit-lnk-status" style="font-weight:600;color:#2271b1;"></p>
			<?php seobulkkit_print_console_block( 'lnk' ); ?>

			<div id="seobulkkit-lnk-complete" style="display:none;background:#edfaef;border:1px solid #46b450;padding:14px 18px;border-radius:4px;margin-top:14px;">
				<h3 style="margin-top:0;">Run complete</h3>
				<p id="seobulkkit-lnk-summary"></p>
				<p><a href="<?php echo esc_url( $report_url ); ?>" class="button button-primary">Download report (CSV)</a></p>
				<div id="seobulkkit-lnk-nf-wrap" style="display:none;">
					<p><strong>Rows where nothing was changed:</strong></p>
					<textarea id="seobulkkit-lnk-nf-list" readonly style="width:100%;max-width:640px;height:150px;font-family:monospace;font-size:12px;"></textarea>
				</div>
			</div>

			<hr>
			<form method="post" onsubmit="return confirm('Clear the current job and delete the uploaded CSV and report?');">
				<?php wp_nonce_field( 'seobulkkit_lnk_reset', 'seobulkkit_lnk_reset_nonce' ); ?>
				<button type="submit" name="seobulkkit_lnk_reset" value="1" class="button">Reset / Clear Job</button>
			</form>
		<?php endif; ?>

	<?php if ( $has_job ) : ?>
	<?php
	$seobulkkit_lnk_js_data = array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => $batch_nonce,
		'action'  => SEOBULKKIT_LNK_AJAX_ACTION,
	);
	wp_register_script( 'seobulkkit-lnk-batch', false, array(), '1.0.0', true );
	wp_enqueue_script( 'seobulkkit-lnk-batch' );
	wp_localize_script( 'seobulkkit-lnk-batch', 'seobulkkitLnkData', $seobulkkit_lnk_js_data );
	$seobulkkit_lnk_inline_js = <<<'JS'
	(function () {
		var ajaxUrl = seobulkkitLnkData.ajaxUrl;
		var nonce   = seobulkkitLnkData.nonce;
		var action  = seobulkkitLnkData.action;
		var auto    = false;
		var DELAY   = 500;

		var stepBtn  = document.getElementById('seobulkkit-lnk-step');
		var autoBtn  = document.getElementById('seobulkkit-lnk-auto');
		var pauseBtn = document.getElementById('seobulkkit-lnk-pause');
		var status   = document.getElementById('seobulkkit-lnk-status');
		var con      = seobulkkitConsole('seobulkkit-lnk-console', 'seobulkkit-lnk-elapsed');

		function setStatus(t){ status.textContent = t; }

		function runBatch() {
			setStatus('Processing...');
			var body = new URLSearchParams();
			body.append('action', action);
			body.append('nonce', nonce);

			fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: body })
			.then(function(r){ return r.json(); })
			.then(function(res){
				if (!res || !res.success) {
					setStatus('Error: ' + (res && res.data ? res.data : 'unknown') + '. Click Process One Batch to retry.');
					auto = false; pauseBtn.style.display='none';
					return;
				}
				var d = res.data;
				document.getElementById('seobulkkit-lnk-offset').textContent = d.offset;
				document.getElementById('seobulkkit-lnk-rep').textContent    = d.replaced;
				document.getElementById('seobulkkit-lnk-rem').textContent    = d.removed;
				document.getElementById('seobulkkit-lnk-skip').textContent   = d.skipped;
				document.getElementById('seobulkkit-lnk-nf').textContent     = d.not_found.length;
				document.getElementById('seobulkkit-lnk-bar').style.width    = d.percent + '%';
				con.log(d.rows);

				if (d.done) { finish(d); return; }
				setStatus(d.offset + ' / ' + d.total + ' processed.');
				if (auto) { setTimeout(runBatch, DELAY); }
			})
			.catch(function(){
				setStatus('Network error. Click Process One Batch to resume.');
				auto = false; pauseBtn.style.display='none';
			});
		}

		function finish(d) {
			auto = false;
			pauseBtn.style.display = 'none';
			autoBtn.disabled = true;
			stepBtn.disabled = true;
			setStatus('Done.');
			con.done('Done.');
			document.getElementById('seobulkkit-lnk-complete').style.display = 'block';
			document.getElementById('seobulkkit-lnk-summary').textContent =
				'Replaced: ' + d.replaced + '. Removed: ' + d.removed + '. Skipped: ' + d.skipped + '. Not found: ' + d.not_found.length + '.';
			if (d.not_found.length) {
				document.getElementById('seobulkkit-lnk-nf-wrap').style.display = 'block';
				document.getElementById('seobulkkit-lnk-nf-list').value = d.not_found.join('\n');
			}
		}

		stepBtn.addEventListener('click', function(e){ e.preventDefault(); auto=false; pauseBtn.style.display='none'; runBatch(); });
		autoBtn.addEventListener('click', function(e){ e.preventDefault(); auto=true; pauseBtn.style.display='inline-block'; runBatch(); });
		pauseBtn.addEventListener('click', function(e){ e.preventDefault(); auto=false; pauseBtn.style.display='none'; setStatus('Paused. Click Auto-Run or Process One Batch to continue.'); });

		auto = true;
		pauseBtn.style.display = 'inline-block';
		setStatus('Auto-running. Keep this tab open. Click Pause to stop.');
		setTimeout(runBatch, 400);
	})();
JS;
	wp_add_inline_script( 'seobulkkit-lnk-batch', $seobulkkit_lnk_inline_js );
	endif;
}
/* ============================================================
 * TAB 4: ANCHOR TEXT FIXER (v2)
 * ============================================================
 * Matches a link by BOTH visible anchor text AND current URL.
 * Only that exact link is changed - other uses of the same
 * URL or same text elsewhere on the page are untouched.
 *
 * CSV: Page URL | Current Anchor Text | Current Hyperlink
 *      | New Anchor Text | New Hyperlink
 *
 * Actions (from filled columns):
 *   New Hyperlink only           -> change URL on that anchor only
 *   New Anchor Text only         -> change visible text, URL stays
 *   Both filled                  -> change text + URL together
 *   New Hyperlink starts "Remove"-> remove link, keep visible text
 *   Both blank                   -> row skipped
 *
 * Multiple instances: if the same anchor+URL pair appears
 * more than once on the page the row is skipped and listed
 * in a Needs Manual Review section at end of run.
 *
 * Covers: Gutenberg / Classic post_content + Elementor data.
 * ============================================================ */

define( 'SEOBULKKIT_ANCHOR_OPTION_KEY',    'seobulkkit_anchor_fix_job' );
define( 'SEOBULKKIT_ANCHOR_AJAX_ACTION',   'seobulkkit_anchor_process_batch' );
define( 'SEOBULKKIT_ANCHOR_DEFAULT_BATCH', 5 );

/* ============================================================
 * HELPER: extract href from <a> attributes string.
 * Handles both plain and Elementor escaped-slash form (\/...).
 * ============================================================ */
function seobulkkit_anchor_extract_href( $attrs ) {
	if ( preg_match( '/href\s*=\s*("|\')(.*?)\1/i', $attrs, $m ) ) {
		return str_replace( '\/', '/', $m[2] ); // normalise \/
	}
	return '';
}

/* ============================================================
 * HELPER: count + optionally apply changes to matching <a> tags.
 * $mode  : 'count' (dry-run) | 'apply' (mutate)
 * Returns array( 'changed' => N, 'multiple' => bool, 'html' => string )
 * ============================================================ */
function seobulkkit_anchor_process_html( $html, $current_anchor, $current_url, $new_anchor, $new_url, $action, $mode = 'apply' ) {
	$matches = 0;

	// Count pass - always run first.
	preg_replace_callback(
		'/<a\b([^>]*)>(.*?)<\/a>/is',
		function ( $m ) use ( $current_anchor, $current_url, &$matches ) {
			$href    = seobulkkit_anchor_extract_href( $m[1] );
			$visible = trim( wp_strip_all_tags( $m[2] ) );
			if ( seobulkkit_lnk_url_match( $href, $current_url )
			  && strtolower( $visible ) === strtolower( trim( $current_anchor ) ) ) {
				$matches++;
			}
			return $m[0];
		},
		$html
	);

	if ( $matches === 0 ) {
		return array( 'changed' => 0, 'multiple' => false, 'html' => $html );
	}
	if ( $matches > 1 ) {
		return array( 'changed' => 0, 'multiple' => true, 'html' => $html );
	}

	if ( $mode === 'count' ) {
		return array( 'changed' => 1, 'multiple' => false, 'html' => $html );
	}

	// Apply pass.
	$changed  = 0;
	$new_html = preg_replace_callback(
		'/<a\b([^>]*)>(.*?)<\/a>/is',
		function ( $m ) use ( $current_anchor, $current_url, $new_anchor, $new_url, $action, &$changed ) {
			$attrs   = $m[1];
			$inner   = $m[2];
			$href    = seobulkkit_anchor_extract_href( $attrs );
			$visible = trim( wp_strip_all_tags( $inner ) );

			if ( ! seobulkkit_lnk_url_match( $href, $current_url )
			  || strtolower( $visible ) !== strtolower( trim( $current_anchor ) ) ) {
				return $m[0];
			}

			$changed++;

			// Remove: unwrap the link, keep visible text.
			if ( $action === 'remove' ) {
				return $inner;
			}

			$final_attrs = $attrs;
			$final_inner = $inner;

			// Replace URL.
			if ( in_array( $action, array( 'replace_url', 'update_both' ), true ) && $new_url !== '' ) {
				if ( preg_match( '/href\s*=\s*("|\')(.*?)\1/i', $attrs ) ) {
					$final_attrs = preg_replace(
						'/href\s*=\s*("|\')(.*?)\1/i',
						'href="' . esc_attr( $new_url ) . '"',
						$attrs
					);
				} else {
					$final_attrs = ' href="' . esc_attr( $new_url ) . '"' . $attrs;
				}
			}

			// Replace visible text.
			// Strategy: pad $inner with sentinel '>' and '<' so every text node
			// (including ones that start immediately after '>' or end immediately
			// before '<') is always framed by '>' ... '<' and matched uniformly.
			// This avoids the lookbehind/lookahead edge-case that left residue
			// characters when the anchor text was wrapped in <b> or <strong>.
			if ( in_array( $action, array( 'update_text', 'update_both' ), true ) && $new_anchor !== '' ) {
				$replaced    = false;
				$padded      = '>' . $inner . '<';
				$padded      = preg_replace_callback(
					'/>([^<]*)</s',
					function ( $tm ) use ( $new_anchor, &$replaced ) {
						if ( ! $replaced && trim( $tm[1] ) !== '' ) {
							$replaced = true;
							return '>' . esc_html( $new_anchor ) . '<';
						}
						return $tm[0];
					},
					$padded
				);
				$final_inner = substr( $padded, 1, -1 );
				if ( wp_strip_all_tags( $final_inner ) === '' ) {
					$final_inner = esc_html( $new_anchor );
				}
			}

			return '<a' . $final_attrs . '>' . $final_inner . '</a>';
		},
		$html
	);

	return array( 'changed' => $changed, 'multiple' => false, 'html' => $new_html );
}

/* ============================================================
 * HELPER: process one post's Elementor data for anchor fixer.
 * Elementor stores HTML in JSON (quotes are \" in the raw string),
 * so we JSON-decode, walk every string value that contains <a>,
 * apply seobulkkit_anchor_process_html() on the decoded HTML,
 * then re-encode. Falls back to raw-string replacement for any
 * meta value that is not valid JSON.
 * ============================================================ */
function seobulkkit_anchor_elementor_one( $post_id, $current_anchor, $current_url, $new_anchor, $new_url, $action, &$count ) {
	global $wpdb;
	$changed = 0;

	foreach ( array( '_elementor_data', '_elementor_page_settings' ) as $key ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_id, meta_value FROM {$wpdb->postmeta}
				 WHERE post_id = %d AND meta_key = %s",
				$post_id,
				$key
			)
		);
		foreach ( $rows as $r ) {
			if ( ! is_string( $r->meta_value ) || $r->meta_value === '' ) {
				continue;
			}

			// Try JSON-decode path first (Elementor stores HTML inside JSON
			// with \" for quotes and \/ for slashes, so the raw string regex
			// cannot match href attributes correctly).
			$decoded = json_decode( $r->meta_value, true );
			if ( is_array( $decoded ) ) {
				$el_changed = 0;
				seobulkkit_anchor_walk_el_data( $decoded, $current_anchor, $current_url, $new_anchor, $new_url, $action, $el_changed );
				if ( $el_changed > 0 ) {
					$new_meta = wp_json_encode( $decoded );
					if ( $new_meta !== false ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
						$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $new_meta ), array( 'meta_id' => $r->meta_id ), array( '%s' ), array( '%d' ) );
						$changed += $el_changed;
					}
				}
				continue;
			}

			// Fallback: raw string replacement (non-JSON postmeta).
			$result = seobulkkit_anchor_process_html( $r->meta_value, $current_anchor, $current_url, $new_anchor, $new_url, $action );
			if ( $result['changed'] > 0 && $result['html'] !== $r->meta_value ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $result['html'] ), array( 'meta_id' => $r->meta_id ), array( '%s' ), array( '%d' ) );
				$changed += $result['changed'];
			}
		}
	}

	if ( $changed > 0 ) {
		delete_post_meta( $post_id, '_elementor_css' );
		clean_post_cache( $post_id );
		$count += $changed;
		seobulkkit_anchor_log_change( 'Elementor', $post_id, $changed );
	}
}

/* ============================================================
 * HELPER: recursively walk decoded Elementor data, applying
 * seobulkkit_anchor_process_html() to any string value that
 * contains an <a> tag (decoded HTML, not raw JSON).
 * ============================================================ */
function seobulkkit_anchor_walk_el_data( &$node, $current_anchor, $current_url, $new_anchor, $new_url, $action, &$changed ) {
	if ( is_array( $node ) ) {
		foreach ( $node as &$value ) {
			if ( is_string( $value ) && stripos( $value, '<a ' ) !== false ) {
				$result = seobulkkit_anchor_process_html( $value, $current_anchor, $current_url, $new_anchor, $new_url, $action );
				if ( $result['changed'] > 0 ) {
					$value    = $result['html'];
					$changed += $result['changed'];
				}
			} elseif ( is_array( $value ) ) {
				seobulkkit_anchor_walk_el_data( $value, $current_anchor, $current_url, $new_anchor, $new_url, $action, $changed );
			}
		}
		unset( $value );
	}
}

/* ============================================================
 * HELPER: log one change
 * ============================================================ */
function seobulkkit_anchor_log_change( $location, $post_id, $count, $title_override = '', $edit_override = '', $view_override = '' ) {
	if ( ! isset( $GLOBALS['seobulkkit_anchor_change_log'] ) || ! is_array( $GLOBALS['seobulkkit_anchor_change_log'] ) ) {
		$GLOBALS['seobulkkit_anchor_change_log'] = array();
	}
	$t = seobulkkit_csv_title( ( $title_override !== '' ) ? $title_override : ( get_the_title( $post_id ) ? get_the_title( $post_id ) : ( '#' . $post_id ) ) );
	$e = ( $edit_override  !== '' ) ? $edit_override  : admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	$v = ( $view_override  !== '' ) ? $view_override  : ( get_permalink( $post_id ) ? get_permalink( $post_id ) : '' );
	$GLOBALS['seobulkkit_anchor_change_log'][] = array(
		'location' => $location,
		'title'    => $t,
		'type'     => get_post_type( $post_id ) ? get_post_type( $post_id ) : '',
		'edit'     => $e,
		'view'     => $v,
		'count'    => (int) $count,
	);
}

/* ============================================================
 * HANDLE CSV UPLOAD (creates the job)
 * ============================================================ */
function seobulkkit_anchor_handle_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'You do not have permission to do this.';
	}
	if ( ! isset( $_POST['seobulkkit_anchor_upload_nonce'] )
	  || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_anchor_upload_nonce'] ) ), 'seobulkkit_anchor_upload' ) ) {
		return 'Security check failed. Please reload and try again.';
	}
	if ( empty( $_FILES['seobulkkit_anchor_csv']['tmp_name'] ) ) {
		return 'No file was uploaded.';
	}

	$name = isset( $_FILES['seobulkkit_anchor_csv']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_anchor_csv']['name'] ) ) : 'anchors.csv';
	if ( ! preg_match( '/\.(csv|xlsx)$/i', $name ) ) {
		return 'Please upload a .csv or .xlsx file.';
	}

	$upload = seobulkkit_handle_csv_upload( 'seobulkkit_anchor_csv' );
	if ( is_wp_error( $upload ) ) {
		return $upload->get_error_message();
	}
	$dest     = $upload['file'];
	$dest_dir = dirname( $dest );

	$raw = file_get_contents( $dest );
	if ( $raw !== false ) {
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
		$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
		file_put_contents( $dest, $raw );
	}

	// Detect header + column mapping.
	// Default order: Page URL | Current Anchor Text | Current Hyperlink | New Anchor Text | New Hyperlink
	$idx_page        = 0;
	$idx_cur_anchor  = 1;
	$idx_cur_url     = 2;
	$idx_new_anchor  = 3;
	$idx_new_url     = 4;
	$has_header      = false;
	$total           = 0;

	if ( ( $fh = fopen( $dest, 'r' ) ) !== false ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$first = fgetcsv( $fh );
		if ( $first !== false ) {
			$cell0 = isset( $first[0] ) ? strtolower( trim( $first[0] ) ) : '';
			if ( strpos( $cell0, 'http' ) !== 0 && strpos( $cell0, '/' ) !== 0 ) {
				$has_header     = true;
				$header_matched = false;
				foreach ( $first as $i => $head ) {
					$h = strtolower( trim( $head ) );
					if ( strpos( $h, 'page' ) !== false ) {
						$idx_page       = $i;
						$header_matched = true;
					} elseif ( ( strpos( $h, 'current' ) !== false || strpos( $h, 'old' ) !== false )
					        && strpos( $h, 'anchor' ) !== false ) {
						$idx_cur_anchor = $i;
						$header_matched = true;
					} elseif ( ( strpos( $h, 'current' ) !== false || strpos( $h, 'old' ) !== false )
					        && ( strpos( $h, 'url' ) !== false || strpos( $h, 'link' ) !== false || strpos( $h, 'hyper' ) !== false ) ) {
						$idx_cur_url    = $i;
						$header_matched = true;
					} elseif ( ( strpos( $h, 'new' ) !== false )
					        && strpos( $h, 'anchor' ) !== false ) {
						$idx_new_anchor = $i;
						$header_matched = true;
					} elseif ( ( strpos( $h, 'new' ) !== false )
					        && ( strpos( $h, 'url' ) !== false || strpos( $h, 'link' ) !== false || strpos( $h, 'hyper' ) !== false ) ) {
						$idx_new_url    = $i;
						$header_matched = true;
					}
				}
			} else {
				$total++;
			}
		}
		while ( fgetcsv( $fh ) !== false ) { $total++; }
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	if ( $total < 1 ) {
		wp_delete_file( $dest );
		return 'The CSV appears to be empty.';
	}

	if ( $has_header && empty( $header_matched ) ) {
		wp_delete_file( $dest );
		return 'There is nothing to update in Anchor Fix — this file has no recognised anchor columns (expected headers like "Current Anchor Text", "New Anchor Text", "Current Hyperlink"). Please add the correct file or check the sample file.';
	}

	$batch  = isset( $_POST['seobulkkit_anchor_batch'] ) ? max( 1, (int) $_POST['seobulkkit_anchor_batch'] ) : SEOBULKKIT_ANCHOR_DEFAULT_BATCH;
	$report = trailingslashit( $dest_dir ) . 'report-' . time() . '.csv';
	if ( ( $rh = fopen( $report, 'w' ) ) !== false ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $rh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $rh, array( 'Page URL', 'Current Anchor', 'Current URL', 'New Anchor', 'New URL', 'Action', 'Where Updated', 'Item Title', 'Edit Link', 'View Link', 'Status' ) );
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	update_option( SEOBULKKIT_ANCHOR_OPTION_KEY, array(
		'file'           => $dest,
		'report'         => $report,
		'has_header'     => $has_header,
		'idx_page'       => $idx_page,
		'idx_cur_anchor' => $idx_cur_anchor,
		'idx_cur_url'    => $idx_cur_url,
		'idx_new_anchor' => $idx_new_anchor,
		'idx_new_url'    => $idx_new_url,
		'total'          => $total,
		'offset'         => 0,
		'updated'        => 0,
		'skipped'        => 0,
		'not_found'      => array(),
		'multiple'       => array(),
		'batch'          => $batch,
		'started'        => time(),
		'done'           => false,
	), false );

	return sprintf(
		'Detected columns -> Page: %s, Current anchor: %s, Current URL: %s, New anchor: %s, New URL: %s.',
		chr( 65 + $idx_page ),
		chr( 65 + $idx_cur_anchor ),
		chr( 65 + $idx_cur_url ),
		chr( 65 + $idx_new_anchor ),
		chr( 65 + $idx_new_url )
	);
}

/* ============================================================
 * AJAX: PROCESS ONE BATCH
 * ============================================================ */
add_action( 'wp_ajax_' . SEOBULKKIT_ANCHOR_AJAX_ACTION, function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'permission' );
	}
	check_ajax_referer( 'seobulkkit_anchor_batch', 'nonce' );

	$job = get_option( SEOBULKKIT_ANCHOR_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) ) {
		wp_send_json_error( 'no-job' );
	}
	if ( ! empty( $job['done'] ) ) {
		wp_send_json_success( seobulkkit_anchor_progress_payload( $job ) );
	}

	global $wpdb;
	$batch_size  = max( 1, (int) $job['batch'] );
	$start_index = (int) $job['offset'];
	$skip_header = ! empty( $job['has_header'] );
	$ipa = (int) $job['idx_page'];
	$ica = (int) $job['idx_cur_anchor'];
	$icu = (int) $job['idx_cur_url'];
	$ina = (int) $job['idx_new_anchor'];
	$inu = (int) $job['idx_new_url'];

	$fh = fopen( $job['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $fh ) { wp_send_json_error( 'open-fail' ); }
	if ( $skip_header ) { fgetcsv( $fh ); }

$row_index = 0;
	while ( $row_index < $start_index && fgetcsv( $fh ) !== false ) { $row_index++; }

	// Save offset NOW before processing so a mid-batch PHP crash still advances.
	$job['offset'] = min( $start_index + $batch_size, (int) $job['total'] );
	update_option( SEOBULKKIT_ANCHOR_OPTION_KEY, $job, false );

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV is streamed row by row; WP_Filesystem has no streaming equivalent.
	$rh = ! empty( $job['report'] ) ? fopen( $job['report'], 'a' ) : false;
	$batch_log = array(); // per-row log for this batch, sent back to the browser for the live console.
	$processed = 0;
	while ( $processed < $batch_size && ( $row = fgetcsv( $fh ) ) !== false ) {
		$row_index++;
		$processed++;

		$page_url        = isset( $row[ $ipa ] ) ? trim( $row[ $ipa ] ) : '';
		$current_anchor  = isset( $row[ $ica ] ) ? trim( $row[ $ica ] ) : '';
		$current_url_raw = isset( $row[ $icu ] ) ? trim( $row[ $icu ] ) : '';
		$new_anchor_txt  = isset( $row[ $ina ] ) ? trim( $row[ $ina ] ) : '';
		$new_url_raw     = isset( $row[ $inu ] ) ? trim( $row[ $inu ] ) : '';

		// Skip missing required fields.
		if ( $page_url === '' || $current_anchor === '' || $current_url_raw === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $page_url, $current_anchor, $current_url_raw, $new_anchor_txt, $new_url_raw, 'Skipped', '-', '-', '-', '-', 'Missing Page URL, Current Anchor Text, or Current Hyperlink' ) );
			}
			$batch_log[] = array( 'url' => ( $page_url ? $page_url : '(blank)' ), 'status' => 'skipped', 'msg' => 'Missing required fields' );
			continue;
		}

		// Determine action from what is filled.
		$is_remove = preg_match( '/^\s*remove\b/i', $new_url_raw );
		if ( $is_remove ) {
			$action     = 'remove';
			$action_lbl = 'Removed hyperlink';
			$new_url    = '';
		} elseif ( $new_url_raw !== '' && $new_anchor_txt !== '' ) {
			$action     = 'update_both';
			$action_lbl = 'Updated text + URL';
			$new_url    = $new_url_raw;
		} elseif ( $new_url_raw !== '' ) {
			$action     = 'replace_url';
			$action_lbl = 'Updated URL only';
			$new_url    = $new_url_raw;
		} elseif ( $new_anchor_txt !== '' ) {
			$action     = 'update_text';
			$action_lbl = 'Updated anchor text only';
			$new_url    = '';
		} else {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $page_url, $current_anchor, $current_url_raw, '', '', 'Skipped', '-', '-', '-', '-', 'Both New Anchor Text and New Hyperlink are blank' ) );
			}
			$batch_log[] = array( 'url' => $page_url, 'status' => 'skipped', 'msg' => 'New Anchor Text and New Hyperlink both blank' );
			continue;
		}

		// Resolve page to post ID.
		$post_id = seobulkkit_lnk_resolve_page( $page_url );
		if ( ! $post_id ) {
			$job['not_found'][] = $page_url . ' (page not found)';
			if ( $rh ) {
				fputcsv( $rh, array( $page_url, $current_anchor, $current_url_raw, $new_anchor_txt, $new_url_raw, $action_lbl, '-', '-', '-', '-', 'Page URL could not be resolved' ) );
			}
			$batch_log[] = array( 'url' => $page_url, 'status' => 'not_found', 'msg' => 'Page URL could not be resolved' );
			continue;
		}

		$GLOBALS['seobulkkit_anchor_change_log'] = array();
		$content_changed   = 0;
		$elementor_changed = 0;

		// --- post_content ---
		$post = get_post( $post_id );
		if ( $post ) {
			$result = seobulkkit_anchor_process_html( $post->post_content, $current_anchor, $current_url_raw, $new_anchor_txt, $new_url, $action );
			if ( $result['multiple'] ) {
				$job['multiple'][] = '"' . $current_anchor . '" + ' . $current_url_raw . ' (on ' . $page_url . ')';
				if ( $rh ) {
					fputcsv( $rh, array( $page_url, $current_anchor, $current_url_raw, $new_anchor_txt, $new_url_raw, $action_lbl, '-', '-', '-', '-', 'Skipped - same anchor+URL pair found multiple times on this page; needs manual review' ) );
				}
				$batch_log[] = array( 'url' => $page_url, 'status' => 'skipped', 'msg' => 'Same anchor+URL found multiple times — needs manual review' );
				// Do not process Elementor either - flag the whole row.
				continue;
			}
			if ( $result['changed'] > 0 && $result['html'] !== $post->post_content ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update( $wpdb->posts, array( 'post_content' => $result['html'] ), array( 'ID' => $post_id ), array( '%s' ), array( '%d' ) );
				clean_post_cache( $post_id );
				$content_changed += $result['changed'];
				seobulkkit_anchor_log_change( 'Page content', $post_id, $result['changed'] );
			}
		}

		// --- Elementor data ---
		seobulkkit_anchor_elementor_one( $post_id, $current_anchor, $current_url_raw, $new_anchor_txt, $new_url, $action, $elementor_changed );

		$changes       = isset( $GLOBALS['seobulkkit_anchor_change_log'] ) ? $GLOBALS['seobulkkit_anchor_change_log'] : array();
		$total_changed = $content_changed + $elementor_changed;

		if ( $total_changed === 0 || empty( $changes ) ) {
			$job['not_found'][] = '"' . $current_anchor . '" (' . $current_url_raw . ') not found on ' . $page_url;
			if ( $rh ) {
				fputcsv( $rh, array( $page_url, $current_anchor, $current_url_raw, $new_anchor_txt, $new_url_raw, $action_lbl, '-', '-', '-', '-', 'Anchor + URL pair not found on page' ) );
			}
			$batch_log[] = array( 'url' => $page_url, 'status' => 'not_found', 'msg' => 'Anchor + URL pair not found on page' );
			continue;
		}

		$job['updated']++;
		if ( $rh ) {
			foreach ( $changes as $chg ) {
				$where = $chg['location'];
				if ( (int) $chg['count'] > 1 ) { $where .= ' (' . (int) $chg['count'] . ' instances)'; }
				fputcsv( $rh, array(
					$page_url,
					$current_anchor,
					$current_url_raw,
					( $new_anchor_txt !== '' ? $new_anchor_txt : '(unchanged)' ),
					( $action === 'remove' ? '(link removed)' : ( $new_url !== '' ? $new_url : '(unchanged)' ) ),
					$action_lbl,
					$where,
					$chg['title'],
					$chg['edit'],
					$chg['view'],
					'Updated',
				) );
			}
		}

		$anchor_what = seobulkkit_console_snip( $current_anchor, 40 );
		if ( $new_anchor_txt !== '' ) {
			$anchor_what .= ' → "' . seobulkkit_console_snip( $new_anchor_txt, 40 ) . '"';
		}
		if ( $action === 'remove' ) {
			$anchor_what .= ' (link removed)';
		} elseif ( $new_url !== '' ) {
			$anchor_what .= ' | URL → ' . seobulkkit_console_snip( $new_url, 40 );
		}
		$batch_log[] = array( 'url' => $page_url, 'status' => 'updated', 'msg' => $action_lbl . ': ' . $anchor_what );
	}

	if ( $rh ) { fclose( $rh ); } // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$job['offset'] = $row_index;
	if ( $row_index >= (int) $job['total'] ) { $job['done'] = true; seobulkkit_clear_page_caches(); }
	update_option( SEOBULKKIT_ANCHOR_OPTION_KEY, $job, false );

	$payload         = seobulkkit_anchor_progress_payload( $job );
	$payload['rows'] = $batch_log;
	wp_send_json_success( $payload );
} );

function seobulkkit_anchor_progress_payload( $job ) {
	$total = max( 1, (int) $job['total'] );
	return array(
		'total'     => (int) $job['total'],
		'offset'    => (int) $job['offset'],
		'updated'   => (int) $job['updated'],
		'skipped'   => (int) $job['skipped'],
		'not_found' => array_values( $job['not_found'] ),
		'multiple'  => array_values( isset( $job['multiple'] ) ? $job['multiple'] : array() ),
		'percent'   => min( 100, round( ( (int) $job['offset'] / $total ) * 100 ) ),
		'done'      => ! empty( $job['done'] ),
	);
}

/* ============================================================
 * RESET / CLEAR JOB
 * ============================================================ */
function seobulkkit_anchor_clear_job() {
	$job = get_option( SEOBULKKIT_ANCHOR_OPTION_KEY );
	if ( $job && ! empty( $job['file'] )   && file_exists( $job['file'] ) )   { wp_delete_file( $job['file'] ); }
	if ( $job && ! empty( $job['report'] ) && file_exists( $job['report'] ) ) { wp_delete_file( $job['report'] ); }
	delete_option( SEOBULKKIT_ANCHOR_OPTION_KEY );
}

/* ============================================================
 * DOWNLOAD REPORT
 * ============================================================ */
add_action( 'admin_post_seobulkkit_anchor_download_report', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'seobulkkit_anchor_download' );
	$job = get_option( SEOBULKKIT_ANCHOR_OPTION_KEY );
	if ( ! $job || empty( $job['report'] ) || ! file_exists( $job['report'] ) ) {
		wp_die( 'No report available yet. Load a CSV and run first.' );
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$_domain = wp_parse_url( home_url(), PHP_URL_HOST );
	header( 'Content-Disposition: attachment; filename="' . $_domain . '-Anchor_Text_Fixer_Status-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$_csv_data = rtrim( file_get_contents( $job['report'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	header( 'Content-Length: ' . strlen( $_csv_data ) );
	echo $_csv_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

/* ============================================================
 * ADMIN PAGE RENDERER
 * ============================================================ */
function seobulkkit_anchor_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }

	$notice = '';
	if ( isset( $_POST['seobulkkit_anchor_reset'] ) && check_admin_referer( 'seobulkkit_anchor_reset', 'seobulkkit_anchor_reset_nonce' ) ) {
		seobulkkit_anchor_clear_job();
		$notice = '<div class="notice notice-info"><p>Previous job cleared.</p></div>';
	}
	if ( isset( $_POST['seobulkkit_anchor_do_upload'] ) ) {
		$result = seobulkkit_anchor_handle_upload();
		if ( is_string( $result ) && strpos( $result, 'Detected columns' ) === 0 ) {
			$notice = '<div class="notice notice-success"><p>CSV loaded. ' . esc_html( $result ) . ' The run starts automatically below.</p></div>';
		} else {
			$notice = '<div class="notice notice-error"><p>' . esc_html( $result ) . '</p></div>';
		}
	}

	$job         = get_option( SEOBULKKIT_ANCHOR_OPTION_KEY );
	$batch_nonce = wp_create_nonce( 'seobulkkit_anchor_batch' );
	$has_job     = $job && ! empty( $job['file'] ) && file_exists( $job['file'] );
	$report_url  = wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_anchor_download_report' ), 'seobulkkit_anchor_download' );
	$multiple_ct = $has_job && isset( $job['multiple'] ) ? count( $job['multiple'] ) : 0;
	?>
	<?php echo wp_kses_post( $notice ); ?>

	<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;">
		<p style="margin:0;color:#666;">Matches a link by <strong>both</strong> anchor text and current URL, then changes only that exact link. Covers Gutenberg, Classic Editor, and Elementor page data. Clear caches after the run.</p>
	</div>

	<h2>Step 1: Upload CSV</h2>
	<p style="color:#666;">Columns auto-detected: <strong>Page URL</strong>, <strong>Current Anchor Text</strong>, <strong>Current Hyperlink</strong>, <strong>New Anchor Text</strong>, <strong>New Hyperlink</strong>. Blank <em>New</em> columns are left unchanged. <em>New Hyperlink</em> starting with &ldquo;Remove&rdquo; removes the link and keeps the text.</p>
	<form method="post" enctype="multipart/form-data">
		<?php wp_nonce_field( 'seobulkkit_anchor_upload', 'seobulkkit_anchor_upload_nonce' ); ?>
		<p>
			<input type="file" name="seobulkkit_anchor_csv" accept=".csv,.xlsx" required>
			<label style="margin-left:14px;">Batch size:
				<input type="number" name="seobulkkit_anchor_batch" value="<?php echo esc_attr( $has_job ? (int) $job['batch'] : SEOBULKKIT_ANCHOR_DEFAULT_BATCH ); ?>" min="1" max="200" style="width:70px;">
			</label>
			<button type="submit" name="seobulkkit_anchor_do_upload" value="1" class="button button-secondary">Load File</button>
		</p>
	</form>

	<?php if ( $has_job ) : ?>
		<hr>
		<h2>Step 2: Run</h2>
		<p>
			Total rows: <strong><?php echo (int) $job['total']; ?></strong> |
			Processed: <strong id="seobulkkit-anchor-offset"><?php echo (int) $job['offset']; ?></strong> |
			Updated: <strong id="seobulkkit-anchor-upd"><?php echo (int) $job['updated']; ?></strong> |
			Skipped: <strong id="seobulkkit-anchor-skip"><?php echo (int) $job['skipped']; ?></strong> |
			Not found: <strong id="seobulkkit-anchor-nf"><?php echo count( (array) $job['not_found'] ); ?></strong> |
			<span style="color:#d63638;">Needs manual review: <strong id="seobulkkit-anchor-multi"><?php echo (int) $multiple_ct; ?></strong></span>
		</p>

		<div style="background:#e5e5e5;border-radius:4px;height:22px;width:100%;max-width:640px;overflow:hidden;margin:10px 0;">
			<div id="seobulkkit-anchor-bar" style="height:100%;width:<?php echo (int) ( $job['total'] ? round( ( $job['offset'] / max( 1, $job['total'] ) ) * 100 ) : 0 ); ?>%;background:#2271b1;transition:width .3s;"></div>
		</div>

		<p>
			<button id="seobulkkit-anchor-step"  class="button button-secondary">Process One Batch</button>
			<button id="seobulkkit-anchor-auto"  class="button button-primary">Auto-Run</button>
			<button id="seobulkkit-anchor-pause" class="button" style="display:none;">Pause</button>
			<a href="<?php echo esc_url( $report_url ); ?>" class="button">Download report (CSV)</a>
		</p>
		<p style="color:#888;font-size:12px;">Report columns: Page URL, Current Anchor, Current URL, New Anchor, New URL, Action, Where Updated, Item Title, Edit Link, View Link, Status.</p>
		<p id="seobulkkit-anchor-status" style="font-weight:600;color:#2271b1;"></p>
		<?php seobulkkit_print_console_block( 'anchor' ); ?>

		<div id="seobulkkit-anchor-complete" style="display:none;background:#edfaef;border:1px solid #46b450;padding:14px 18px;border-radius:4px;margin-top:14px;">
			<h3 style="margin-top:0;">Run complete</h3>
			<p id="seobulkkit-anchor-summary"></p>
			<p><a href="<?php echo esc_url( $report_url ); ?>" class="button button-primary">Download report (CSV)</a></p>

			<div id="seobulkkit-anchor-nf-wrap" style="display:none;margin-top:10px;">
				<p><strong>Not found on page (anchor + URL pair missing):</strong></p>
				<textarea id="seobulkkit-anchor-nf-list" readonly style="width:100%;max-width:700px;height:120px;font-family:monospace;font-size:12px;"></textarea>
			</div>

			<div id="seobulkkit-anchor-multi-wrap" style="display:none;margin-top:10px;background:#fff3cd;border:1px solid #ffc107;padding:12px 16px;border-radius:4px;">
				<p style="margin-top:0;"><strong style="color:#856404;">Needs Manual Review &mdash; same anchor + URL found multiple times on the page:</strong></p>
				<p style="color:#856404;font-size:13px;margin-bottom:6px;">These rows were skipped because the plugin cannot determine which instance to change. Open each page in the WordPress editor and make the change manually.</p>
				<textarea id="seobulkkit-anchor-multi-list" readonly style="width:100%;max-width:700px;height:120px;font-family:monospace;font-size:12px;"></textarea>
			</div>
		</div>

		<hr>
		<form method="post" onsubmit="return confirm('Clear the current job and delete the uploaded CSV and report?');">
			<?php wp_nonce_field( 'seobulkkit_anchor_reset', 'seobulkkit_anchor_reset_nonce' ); ?>
			<button type="submit" name="seobulkkit_anchor_reset" value="1" class="button">Reset / Clear Job</button>
		</form>
	<?php endif; ?>

	<?php if ( $has_job ) :
	$seobulkkit_anchor_js_data = array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => $batch_nonce,
		'action'  => SEOBULKKIT_ANCHOR_AJAX_ACTION,
	);
	wp_register_script( 'seobulkkit-anchor-batch', false, array(), '1.0.0', true );
	wp_enqueue_script( 'seobulkkit-anchor-batch' );
	wp_localize_script( 'seobulkkit-anchor-batch', 'seobulkkitAnchorData', $seobulkkit_anchor_js_data );
	$seobulkkit_anchor_inline_js = <<<'JS'
	(function () {
		var ajaxUrl = seobulkkitAnchorData.ajaxUrl;
		var nonce   = seobulkkitAnchorData.nonce;
		var action  = seobulkkitAnchorData.action;
		var auto     = false;
		var DELAY    = 500;
		var stepBtn  = document.getElementById('seobulkkit-anchor-step');
		var autoBtn  = document.getElementById('seobulkkit-anchor-auto');
		var pauseBtn = document.getElementById('seobulkkit-anchor-pause');
		var status   = document.getElementById('seobulkkit-anchor-status');
		var con      = seobulkkitConsole('seobulkkit-anchor-console', 'seobulkkit-anchor-elapsed');

		function setStatus(t) { status.textContent = t; }

		function runBatch() {
			setStatus('Processing...');
			var body = new URLSearchParams();
			body.append('action', action);
			body.append('nonce',  nonce);
			fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (!res || !res.success) {
						setStatus('Error: ' + (res && res.data ? res.data : 'unknown') + '. Click Process One Batch to retry.');
						auto = false; pauseBtn.style.display = 'none';
						return;
					}
					var d = res.data;
					document.getElementById('seobulkkit-anchor-offset').textContent = d.offset;
					document.getElementById('seobulkkit-anchor-upd').textContent    = d.updated;
					document.getElementById('seobulkkit-anchor-skip').textContent   = d.skipped;
					document.getElementById('seobulkkit-anchor-nf').textContent     = d.not_found.length;
					document.getElementById('seobulkkit-anchor-multi').textContent  = d.multiple.length;
					document.getElementById('seobulkkit-anchor-bar').style.width    = d.percent + '%';
					con.log(d.rows);
					if (d.done) { finish(d); return; }
					setStatus(d.offset + ' / ' + d.total + ' processed.');
					if (auto) { setTimeout(runBatch, DELAY); }
				})
				.catch(function () {
					setStatus('Network error. Click Process One Batch to resume.');
					auto = false; pauseBtn.style.display = 'none';
				});
		}

		function finish(d) {
			auto = false;
			pauseBtn.style.display = 'none';
			autoBtn.disabled       = true;
			stepBtn.disabled       = true;
			setStatus('Done.');
			con.done('Done.');
			document.getElementById('seobulkkit-anchor-complete').style.display = 'block';
			document.getElementById('seobulkkit-anchor-summary').textContent =
				'Updated: ' + d.updated +
				'. Skipped: ' + d.skipped +
				'. Not found: ' + d.not_found.length +
				'. Needs manual review: ' + d.multiple.length + '.';

			if (d.not_found.length) {
				document.getElementById('seobulkkit-anchor-nf-wrap').style.display  = 'block';
				document.getElementById('seobulkkit-anchor-nf-list').value = d.not_found.join('\n');
			}
			if (d.multiple.length) {
				document.getElementById('seobulkkit-anchor-multi-wrap').style.display = 'block';
				document.getElementById('seobulkkit-anchor-multi-list').value = d.multiple.join('\n');
			}
		}

		stepBtn.addEventListener('click',  function (e) { e.preventDefault(); auto = false; pauseBtn.style.display = 'none'; runBatch(); });
		autoBtn.addEventListener('click',  function (e) { e.preventDefault(); auto = true;  pauseBtn.style.display = 'inline-block'; runBatch(); });
		pauseBtn.addEventListener('click', function (e) { e.preventDefault(); auto = false; pauseBtn.style.display = 'none'; setStatus('Paused. Click Auto-Run or Process One Batch to continue.'); });

		auto = true;
		pauseBtn.style.display = 'inline-block';
		setStatus('Auto-running. Keep this tab open. Click Pause to stop.');
		setTimeout(runBatch, 400);
	})();
JS;
	wp_add_inline_script( 'seobulkkit-anchor-batch', $seobulkkit_anchor_inline_js );
	endif;
}

/* ===================== TAB 6: FIND & REPLACE ===================== */

define( 'SEOBULKKIT_FNR_OPTION_KEY',    'seobulkkit_fnr_job' );
define( 'SEOBULKKIT_FNR_AJAX_ACTION',   'seobulkkit_fnr_process_batch' );
define( 'SEOBULKKIT_FNR_DEFAULT_BATCH', 5 );

/* ============================================================
 * DOCX → rows (ZipArchive + SimpleXML — reads the first table)
 * ============================================================ */

/**
 * Read one file from a DOCX (ZIP) archive.
 * Uses ZipArchive when available, falls back to WordPress's bundled PclZip.
 * Returns the file contents as a string, or false on failure.
 */
function seobulkkit_docx_read_zip_entry( $zip_path, $entry_name ) {
	if ( class_exists( 'ZipArchive' ) ) {
		$zip = new ZipArchive();
		if ( $zip->open( $zip_path ) !== true ) {
			return false;
		}
		$content = $zip->getFromName( $entry_name );
		$zip->close();
		return $content;
	}
	// Fallback: WordPress's bundled PclZip (always present in wp-admin context).
	if ( ! class_exists( 'PclZip' ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
	}
	$pclzip = new PclZip( $zip_path );
	$result = $pclzip->extract( PCLZIP_OPT_BY_NAME, $entry_name, PCLZIP_OPT_EXTRACT_AS_STRING );
	if ( ! is_array( $result ) || empty( $result ) || empty( $result[0]['content'] ) ) {
		return false;
	}
	return $result[0]['content'];
}

/**
 * Load DOCX XML with whatever parser this server has. Returns SimpleXMLElement or false.
 * DOMDocument (ext-dom) is tried first because LIBXML_RECOVER salvages malformed XML
 * that simplexml_load_string() rejects outright.
 */
function seobulkkit_docx_load_xml( $xml ) {
	$prev = libxml_use_internal_errors( true );
	$doc  = false;

	try {
		if ( class_exists( 'DOMDocument' ) && function_exists( 'simplexml_import_dom' ) ) {
			$dom = new DOMDocument();
			$dom->loadXML( $xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_RECOVER );
			if ( $dom->documentElement ) {
				$doc = simplexml_import_dom( $dom );
			}
		}

		if ( ! $doc && function_exists( 'simplexml_load_string' ) ) {
			$doc = simplexml_load_string( $xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		}
	} catch ( \Throwable $e ) {
		$doc = false;
	}

	libxml_clear_errors();
	libxml_use_internal_errors( $prev );

	return $doc ? $doc : false;
}

/**
 * Read word/_rels/document.xml.rels from a DOCX file and return a
 * [ relationship-id => target URL ] map for external hyperlink relationships.
 */
function seobulkkit_docx_load_rels( $path ) {
	$map      = array();
	$rels_xml = seobulkkit_docx_read_zip_entry( $path, 'word/_rels/document.xml.rels' );
	if ( $rels_xml === false ) {
		return $map;
	}
	$rels_xml = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $rels_xml );
	$doc = seobulkkit_docx_load_xml( $rels_xml );
	if ( $doc ) {
		foreach ( $doc->children() as $rel ) {
			$attrs  = $rel->attributes();
			$id     = isset( $attrs['Id'] ) ? (string) $attrs['Id'] : '';
			$target = isset( $attrs['Target'] ) ? (string) $attrs['Target'] : '';
			$mode   = isset( $attrs['TargetMode'] ) ? (string) $attrs['TargetMode'] : '';
			if ( $id !== '' && $target !== '' && $mode === 'External' ) {
				$map[ $id ] = $target;
			}
		}
	}
	if ( empty( $map ) && preg_match_all( '/Id="([^"]+)"[^>]*Target="([^"]+)"[^>]*TargetMode="External"/', $rels_xml, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $row ) {
			$map[ $row[1] ] = html_entity_decode( $row[2], ENT_QUOTES | ENT_XML1, 'UTF-8' );
		}
	}
	return $map;
}

/**
 * Recursively render a DOCX XML node's visible text, converting any
 * <w:hyperlink> into an inline <a href="..."> using the resolved target
 * from $rels. An interlinking-suggestions doc's "Replace With" paragraph
 * typically differs from "Find With" ONLY by a hyperlink wrapped around
 * one phrase — without this, both sides collapse to identical plain text
 * and the Find & Replace tool has nothing real to swap in.
 */
function seobulkkit_docx_node_text( $node, $rels ) {
	$name = $node->getName();
	if ( $name === 't' ) {
		return (string) $node;
	}
	if ( $name === 'hyperlink' ) {
		$r_attrs = $node->attributes( 'http://schemas.openxmlformats.org/officeDocument/2006/relationships' );
		$rid     = isset( $r_attrs['id'] ) ? (string) $r_attrs['id'] : '';
		$inner   = '';
		foreach ( $node->children( 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' ) as $child ) {
			$inner .= seobulkkit_docx_node_text( $child, $rels );
		}
		$url = ( $rid !== '' && isset( $rels[ $rid ] ) ) ? $rels[ $rid ] : '';
		if ( $url !== '' && trim( $inner ) !== '' ) {
			return '<a href="' . esc_url( $url ) . '">' . $inner . '</a>';
		}
		return $inner;
	}
	if ( $name === 'r' ) {
		// A run: check its rPr for bold/italic and wrap the run's own text
		// accordingly. Word formatting is per-run, so this correctly captures
		// a bold/italic phrase in the middle of an otherwise plain sentence
		// (e.g. only "Hand-stitched details" bold, the rest plain) — the
		// Find & Replace engine uses these tags to decide whether a
		// suggestion is preserving or explicitly changing formatting; see
		// seobulkkit_fnr_build_find_pattern() / seobulkkit_fnr_replace().
		$is_bold = false;
		$is_ital = false;
		foreach ( $node->children( 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' ) as $child ) {
			if ( $child->getName() !== 'rPr' ) {
				continue;
			}
			foreach ( $child->children( 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' ) as $prop ) {
				$pname = $prop->getName();
				if ( $pname !== 'b' && $pname !== 'i' ) {
					continue;
				}
				$attrs = $prop->attributes( 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' );
				$val   = isset( $attrs['val'] ) ? (string) $attrs['val'] : '';
				$on    = ! in_array( $val, array( 'false', '0' ), true );
				if ( $pname === 'b' ) {
					$is_bold = $on;
				} else {
					$is_ital = $on;
				}
			}
		}
		$text = '';
		foreach ( $node->children( 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' ) as $child ) {
			if ( $child->getName() === 't' ) {
				$text .= (string) $child;
			}
		}
		if ( $text === '' ) {
			return '';
		}
		if ( $is_ital ) {
			$text = '<em>' . $text . '</em>';
		}
		if ( $is_bold ) {
			$text = '<strong>' . $text . '</strong>';
		}
		return $text;
	}
	// Transparent wrapper (w:p, w:tc, w:ins, w:smartTag, w:hyperlink's children, ...) — recurse.
	$text = '';
	foreach ( $node->children( 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' ) as $child ) {
		$text .= seobulkkit_docx_node_text( $child, $rels );
	}
	return $text;
}

/**
 * Extract paragraph text from raw DOCX XML using regex only.
 * Last-resort fallback for servers with no usable XML extension.
 * Collapses each <w:hyperlink r:id="X">...</w:hyperlink> into a single
 * pseudo <w:t> run containing an <a href="..."> so the plain w:t
 * extraction below still picks the link up inline (same reasoning as
 * seobulkkit_docx_node_text above, just done as string surgery here
 * since there's no DOM to walk).
 */
function seobulkkit_docx_paragraphs_via_regex( $xml, $rels = array() ) {
	$paragraphs = array();
	if ( ! preg_match_all( '/<w:p[\s>].*?<\/w:p>/s', $xml, $p_matches ) ) {
		return $paragraphs;
	}
	foreach ( $p_matches[0] as $p_xml ) {
		if ( ! empty( $rels ) ) {
			$p_xml = preg_replace_callback(
				'/<w:hyperlink\b[^>]*\br:id="([^\s"]+)"[^>]*>(.*?)<\/w:hyperlink>/s',
				static function ( $m ) use ( $rels ) {
					$rid       = $m[1];
					$inner_raw = '';
					if ( preg_match_all( '/<w:t(?:\s[^>]*)?>(.*?)<\/w:t>/s', $m[2], $t ) ) {
						$inner_raw = implode( '', $t[1] );
					}
					$url = isset( $rels[ $rid ] ) ? $rels[ $rid ] : '';
					if ( $url === '' || trim( $inner_raw ) === '' ) {
						return '<w:t>' . $inner_raw . '</w:t>';
					}
					// Entity-escaped so it survives untouched until the single
					// html_entity_decode() pass below, which un-escapes it back
					// into a real <a> tag alongside the rest of the run text.
					return '<w:t>&lt;a href="' . esc_url( $url ) . '"&gt;' . $inner_raw . '&lt;/a&gt;</w:t>';
				},
				$p_xml
			);
		}
		$text = '';
		if ( preg_match_all( '/<w:t(?:\s[^>]*)?>(.*?)<\/w:t>/s', $p_xml, $t_matches ) ) {
			foreach ( $t_matches[1] as $frag ) {
				$text .= html_entity_decode( $frag, ENT_QUOTES | ENT_XML1, 'UTF-8' );
			}
		}
		$text = trim( $text );
		if ( $text !== '' ) {
			$paragraphs[] = $text;
		}
	}
	return $paragraphs;
}

function seobulkkit_docx_to_rows( $path ) {
	$xml  = seobulkkit_docx_read_zip_entry( $path, 'word/document.xml' );
	$rels = seobulkkit_docx_load_rels( $path );
	if ( $xml === false ) {
		return new WP_Error( 'no_doc', 'Could not open the DOCX file. The server may be missing both ZipArchive and PclZip.' );
	}

	// Strip invalid XML 1.0 characters.
	$xml = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $xml );

	// Try XML-based extraction first, wrapped in try/catch so a broken DOM
	// object never takes down the site — we fall through to regex instead.
	$paragraphs = array();
	try {
		$doc = seobulkkit_docx_load_xml( $xml );

		if ( $doc ) {
			$doc->registerXPathNamespace( 'w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' );

			// Path 1: table-based extraction.
			$rows = array();
			$trs  = $doc->xpath( '//w:tbl/w:tr' );
			if ( is_array( $trs ) ) {
				foreach ( $trs as $tr ) {
					$row  = array();
					$tcs  = $tr->xpath( 'w:tc' );
					if ( ! is_array( $tcs ) ) { $tcs = array(); }
					foreach ( $tcs as $tc ) {
						$row[] = trim( seobulkkit_docx_node_text( $tc, $rels ) );
					}
					if ( array_filter( $row, static function ( $v ) { return $v !== ''; } ) ) {
						$rows[] = $row;
					}
				}
			}
			if ( ! empty( $rows ) ) {
				return $rows;
			}

			// Path 2: paragraph extraction via XPath.
			$ps = $doc->xpath( '//w:p' );
			if ( is_array( $ps ) ) {
				foreach ( $ps as $p ) {
					$text = trim( seobulkkit_docx_node_text( $p, $rels ) );
					if ( $text !== '' ) {
						$paragraphs[] = $text;
					}
				}
			}
		}
	} catch ( \Throwable $e ) {
		$paragraphs = array(); // XML path failed — fall through to regex.
	}

	// Fall back to regex if XPath returned nothing or crashed.
	if ( empty( $paragraphs ) ) {
		$paragraphs = seobulkkit_docx_paragraphs_via_regex( $xml, $rels );
	}

	if ( empty( $paragraphs ) ) {
		return new WP_Error( 'bad_xml', 'Could not read any text from the DOCX. Please save the file as .docx from Word or Google Docs and try again, or upload a CSV instead.' );
	}

	$data_rows = array();
	$cur_url   = '';
	$cur_find  = '';
	$cur_rep   = '';
	$mode      = ''; // 'find' | 'replace' | 'skip'

	$flush = static function () use ( &$data_rows, &$cur_url, &$cur_find, &$cur_rep, &$mode ) {
		if ( $cur_url !== '' && $cur_find !== '' && $cur_rep !== '' ) {
			$data_rows[] = array( $cur_url, trim( $cur_find ), trim( $cur_rep ) );
		}
		$cur_find = '';
		$cur_rep  = '';
		$mode     = '';
	};

	// Label/value separator, tolerant of every style seen in the wild:
	// "Label: value", "Label - value", "Label – value" (en dash), "Label: - value"
	// (colon AND a dash together), or an em dash. Requires at least one colon or
	// dash character so a label word appearing mid-sentence is never misread.
	$sep = '(?:\s*[:\x{2013}\x{2014}-])+\s*';

	foreach ( $paragraphs as $para ) {
		// URL line: "Page URL: https://..." inline, or "Page URL:" alone (URL on next paragraph).
		if ( preg_match( '/^(?:page\s+)?url' . $sep . '(.*)/iu', $para, $m ) ) {
			$flush();
			$url_inline = trim( $m[1] );
			if ( $url_inline !== '' ) {
				$cur_url = $url_inline;
				$mode    = '';
			} else {
				$mode = 'url'; // URL follows on the next paragraph
			}
			continue;
		}

		// Bare URL when awaiting the URL after a "Page URL:" label on its own line.
		if ( $mode === 'url' && preg_match( '/^https?:\/\//i', $para ) ) {
			$cur_url = trim( $para );
			$mode    = '';
			continue;
		}

		// Bare URL on its own line with no label — used by interlinking-suggestion
		// docs that list the target page URL as a plain heading before Find/Replace pairs.
		// strip_tags() handles the case where the URL is formatted as a Word hyperlink
		// (<a href="URL">URL</a>) — after stripping, a URL-only paragraph reduces to
		// the bare URL regardless of whether it was hyperlinked or plain text.
		$para_url_check = trim( strip_tags( $para ) );
		if ( preg_match( '/^https?:\/\/\S+$/i', $para_url_check ) ) {
			$flush();
			$cur_url = $para_url_check;
			$mode    = '';
			continue;
		}

		// "Find With:" or "Find:" label — text may start on same line or follow on next paragraph(s).
		if ( preg_match( '/^find(?:\s+with)?' . $sep . '(.*)/siu', $para, $m ) ) {
			// Flush a complete pair before starting a new Find block.
			if ( $cur_find !== '' && $cur_rep !== '' ) {
				$flush();
			} elseif ( $cur_find !== '' ) {
				$cur_find = ''; // discard orphaned Find with no Replace.
			}
			$mode     = 'find';
			$cur_find = trim( $m[1] );
			continue;
		}

		// "Replace With:" label.
		if ( preg_match( '/^replace\s+with' . $sep . '(.*)/siu', $para, $m ) ) {
			$mode    = 'replace';
			$cur_rep = trim( $m[1] );
			continue;
		}

		// Reviewer / editor note — flush and skip everything until next label.
		if ( preg_match( '/^(?:reviewer|editor)\s*(?:note)?' . $sep . '/iu', $para ) ) {
			$flush();
			$mode = 'skip';
			continue;
		}

		// "Modification N" line — flush the previous pair.
		if ( preg_match( '/^modification\s+\d/i', $para ) ) {
			$flush();
			continue;
		}

		// Continuation: append to whichever buffer is active.
		if ( $mode === 'find' ) {
			$cur_find .= ( $cur_find !== '' ? ' ' : '' ) . $para;
		} elseif ( $mode === 'replace' ) {
			$cur_rep  .= ( $cur_rep  !== '' ? ' ' : '' ) . $para;
		}
		// Lines in 'skip' mode or before any label (section headers, etc.) are ignored.
	}
	$flush(); // flush last item.

	return $data_rows;
}

/* ============================================================
 * UPLOAD HANDLER
 * ============================================================ */
add_action( 'admin_post_seobulkkit_fnr_upload', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	$result = seobulkkit_fnr_handle_upload();
	$url    = admin_url( 'admin.php?page=bulkseokit-tools&tab=fnr' );
	if ( $result !== true ) {
		wp_safe_redirect( $url . '&seobulkkit_error=' . rawurlencode( is_string( $result ) ? $result : 'Upload failed.' ) );
	} else {
		wp_safe_redirect( $url . '&seobulkkit_uploaded=1' );
	}
	exit;
} );

function seobulkkit_fnr_handle_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'You do not have permission to do this.';
	}
	if ( ! isset( $_POST['seobulkkit_fnr_upload_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_fnr_upload_nonce'] ) ), 'seobulkkit_fnr_upload' ) ) {
		return 'Security check failed. Please reload and try again.';
	}
	if ( empty( $_FILES['seobulkkit_fnr_file']['tmp_name'] ) ) {
		return 'No file was uploaded.';
	}

	$name = isset( $_FILES['seobulkkit_fnr_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_fnr_file']['name'] ) ) : 'import.csv';
	if ( ! preg_match( '/\.(csv|xlsx|docx)$/i', $name ) ) {
		return 'Please upload a .csv, .xlsx, or .docx file.';
	}

	$is_docx = preg_match( '/\.docx$/i', $name );
	$is_xlsx = preg_match( '/\.xlsx$/i', $name );

	// For DOCX: convert via docx_to_rows, write to CSV, then process as CSV.
	if ( $is_docx ) {
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$sub           = seobulkkit_upload_subdir();
		$subdir_filter = static function ( $dirs ) use ( $sub ) {
			$dirs['subdir'] = '/' . $sub;
			$dirs['path']   = $dirs['basedir'] . '/' . $sub;
			$dirs['url']    = $dirs['baseurl'] . '/' . $sub;
			return $dirs;
		};
		add_filter( 'upload_dir', $subdir_filter );
		$type_filter = static function ( $info, $file, $filename ) {
			if ( preg_match( '/\.docx$/i', (string) $filename ) ) {
				$info['ext']  = 'docx';
				$info['type'] = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
			}
			return $info;
		};
		add_filter( 'wp_check_filetype_and_ext', $type_filter, 10, 3 );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.NonceVerification.Missing
		$up = wp_handle_upload( $_FILES['seobulkkit_fnr_file'], array(
			'test_form' => false,
			'mimes'     => array( 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ),
		) );
		remove_filter( 'upload_dir', $subdir_filter );
		remove_filter( 'wp_check_filetype_and_ext', $type_filter, 10 );
		if ( ! is_array( $up ) || ! empty( $up['error'] ) || empty( $up['file'] ) ) {
			return isset( $up['error'] ) ? $up['error'] : 'Could not save the uploaded file.';
		}
		$csv_path = preg_replace( '/\.docx$/i', '.csv', $up['file'] );
		$rows     = seobulkkit_docx_to_rows( $up['file'] );
		wp_delete_file( $up['file'] );
		if ( is_wp_error( $rows ) ) {
			return $rows->get_error_message();
		}

		// Detect duplicate (URL, Find) pairs and tag each row with its
		// occurrence index so the batch processor replaces only the Nth
		// match when multiple rows share the same find text on the same page.
		$pair_total = array();
		foreach ( $rows as $r ) {
			$key = trim( $r[0] ) . '|||' . trim( $r[1] );
			$pair_total[ $key ] = isset( $pair_total[ $key ] ) ? $pair_total[ $key ] + 1 : 1;
		}
		$pair_seen = array();
		foreach ( $rows as &$r ) {
			$key = trim( $r[0] ) . '|||' . trim( $r[1] );
			if ( $pair_total[ $key ] <= 1 ) {
				$r[7] = 0; // unique — replace all occurrences
			} else {
				$pair_seen[ $key ] = isset( $pair_seen[ $key ] ) ? $pair_seen[ $key ] + 1 : 1;
				$r[7]              = $pair_seen[ $key ];
			}
		}
		unset( $r );

		// Reverse row order within each (URL, Find) group so the highest
		// occurrence is processed first. The batch processor reloads the post
		// from DB before each row, so processing occurrence 1 first removes one
		// match — subsequent rows then target the wrong slot. Going highest-first
		// keeps the remaining occurrence indices stable for each subsequent row.
		$group_order_d   = array();
		$group_indices_d = array();
		foreach ( $rows as $ri => $r ) {
			$key = trim( $r[0] ) . '|||' . trim( $r[1] );
			if ( ! isset( $group_indices_d[ $key ] ) ) {
				$group_order_d[]           = $key;
				$group_indices_d[ $key ]   = array();
			}
			$group_indices_d[ $key ][] = $ri;
		}
		$reordered_d = array();
		foreach ( $group_order_d as $key ) {
			$idxs = $group_indices_d[ $key ];
			if ( count( $idxs ) > 1 ) {
				$idxs = array_reverse( $idxs );
			}
			foreach ( $idxs as $ri ) {
				$reordered_d[] = $rows[ $ri ];
			}
		}
		$rows = $reordered_d;

		$fh = fopen( $csv_path, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $fh ) {
			return 'Could not write temporary CSV file.';
		}
		fwrite( $fh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		foreach ( $rows as $row ) {
			fputcsv( $fh, $row );
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		$dest     = $csv_path;
		$dest_dir = dirname( $dest );
	} else {
		$upload = seobulkkit_handle_csv_upload( 'seobulkkit_fnr_file' ); // handles both csv and xlsx
		if ( is_wp_error( $upload ) ) {
			return $upload->get_error_message();
		}
		$dest     = $upload['file'];
		$dest_dir = dirname( $dest );

		// Normalise line endings and strip BOM.
		$raw = file_get_contents( $dest ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( $raw !== false ) {
			$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
			$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
			file_put_contents( $dest, $raw ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}

	// Detect header row and map columns.
	$total      = 0;
	$has_header = false;
	$col_map    = array( 'url' => 0, 'find' => 1, 'replace' => 2, 'old_url' => 3, 'new_url' => 4, 'anchor' => 5, 'case' => 6 );

	$fh = fopen( $dest, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( $fh ) {
		$first = fgetcsv( $fh );
		if ( $first !== false ) {
			if ( isset( $first[0] ) ) {
				$first[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $first[0] );
			}
			$cell0 = strtolower( trim( isset( $first[0] ) ? $first[0] : '' ) );
			if ( strpos( $cell0, 'http' ) !== 0 && strpos( $cell0, '/' ) !== 0 ) {
				$has_header     = true;
				$header_matched = false;
				foreach ( $first as $ci => $cell ) {
					$h = strtolower( trim( $cell ) );
					if ( strpos( $h, 'url' ) !== false && strpos( $h, 'old' ) === false && strpos( $h, 'new' ) === false ) {
						$col_map['url'] = $ci;
					} elseif ( strpos( $h, 'find' ) !== false || strpos( $h, 'search' ) !== false ) {
						$col_map['find'] = $ci;
						$header_matched  = true;
					} elseif ( strpos( $h, 'replace' ) !== false || strpos( $h, 'new text' ) !== false ) {
						$col_map['replace'] = $ci;
						$header_matched     = true;
					} elseif ( strpos( $h, 'old' ) !== false && strpos( $h, 'url' ) !== false ) {
						$col_map['old_url'] = $ci;
						$header_matched     = true;
					} elseif ( strpos( $h, 'new' ) !== false && strpos( $h, 'url' ) !== false ) {
						$col_map['new_url'] = $ci;
						$header_matched     = true;
					} elseif ( strpos( $h, 'anchor' ) !== false || strpos( $h, 'link text' ) !== false ) {
						$col_map['anchor'] = $ci;
						$header_matched    = true;
					} elseif ( strpos( $h, 'case' ) !== false ) {
						$col_map['case'] = $ci;
					}
				}
			} else {
				$total++;
			}
		}
		while ( fgetcsv( $fh ) !== false ) {
			$total++;
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	if ( $total < 1 ) {
		wp_delete_file( $dest );
		return 'The file appears to be empty.';
	}

	if ( $has_header && empty( $header_matched ) ) {
		wp_delete_file( $dest );
		return 'There is nothing to update in Find & Replace — this file has no recognised columns (expected headers like "Find", "Replace With", "Old URL", "New URL"). Please add the correct file or check the sample file.';
	}

	// For CSV/XLSX uploads (DOCX already does this at parse time):
	// scan all rows, detect duplicate (URL, Find-text) pairs, and write an
	// occurrence-index column so the batch processor can replace the Nth
	// match instead of all matches when the same find text appears more
	// than once on the same page.
	if ( ! $is_docx ) {
		$all_rows   = array();
		$fh_scan    = fopen( $dest, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( $fh_scan ) {
			while ( ( $r = fgetcsv( $fh_scan ) ) !== false ) {
				$all_rows[] = $r;
			}
			fclose( $fh_scan ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		if ( ! empty( $all_rows ) ) {
			$pair_total = array();
			$data_start = $has_header ? 1 : 0;
			for ( $ri = $data_start; $ri < count( $all_rows ); $ri++ ) {
				$r   = $all_rows[ $ri ];
				$url_v  = trim( isset( $r[ $col_map['url'] ] )  ? $r[ $col_map['url'] ]  : '' );
				$find_v = isset( $r[ $col_map['find'] ] ) ? $r[ $col_map['find'] ] : '';
				$key    = $url_v . '|||' . $find_v;
				$pair_total[ $key ] = isset( $pair_total[ $key ] ) ? $pair_total[ $key ] + 1 : 1;
			}
			$pair_seen     = array();
			$needs_rewrite = false;
			for ( $ri = $data_start; $ri < count( $all_rows ); $ri++ ) {
				$r      = $all_rows[ $ri ];
				$url_v  = trim( isset( $r[ $col_map['url'] ] )  ? $r[ $col_map['url'] ]  : '' );
				$find_v = isset( $r[ $col_map['find'] ] ) ? $r[ $col_map['find'] ] : '';
				$key    = $url_v . '|||' . $find_v;
				if ( $pair_total[ $key ] > 1 ) {
					$pair_seen[ $key ] = isset( $pair_seen[ $key ] ) ? $pair_seen[ $key ] + 1 : 1;
					// Pad to 7 elements first so index 7 becomes the true 8th
					// column — without this, fputcsv writes a sparse array as
					// only 4 fields and fgetcsv reads the occurrence back at
					// index 3 instead of index 7.
					while ( count( $all_rows[ $ri ] ) < 7 ) {
						$all_rows[ $ri ][] = '';
					}
					$all_rows[ $ri ][7] = $pair_seen[ $key ];
					$needs_rewrite      = true;
				}
			}
			if ( $needs_rewrite ) {
				// Same highest-first reordering as the DOCX case above.
				$group_order_c   = array();
				$group_indices_c = array();
				for ( $ri = $data_start; $ri < count( $all_rows ); $ri++ ) {
					$r      = $all_rows[ $ri ];
					$url_v  = trim( isset( $r[ $col_map['url'] ] ) ? $r[ $col_map['url'] ] : '' );
					$find_v = isset( $r[ $col_map['find'] ] ) ? $r[ $col_map['find'] ] : '';
					$key    = $url_v . '|||' . $find_v;
					if ( ! isset( $group_indices_c[ $key ] ) ) {
						$group_order_c[]           = $key;
						$group_indices_c[ $key ]   = array();
					}
					$group_indices_c[ $key ][] = $ri;
				}
				$reordered_c = array_slice( $all_rows, 0, $data_start );
				foreach ( $group_order_c as $key ) {
					$idxs = $group_indices_c[ $key ];
					if ( count( $idxs ) > 1 ) {
						$idxs = array_reverse( $idxs );
					}
					foreach ( $idxs as $ri ) {
						$reordered_c[] = $all_rows[ $ri ];
					}
				}
				$all_rows = $reordered_c;

				$fh_write = fopen( $dest, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
				if ( $fh_write ) {
					foreach ( $all_rows as $r ) {
						fputcsv( $fh_write, $r );
					}
					fclose( $fh_write ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				}
			}
		}
	}

	$batch  = isset( $_POST['seobulkkit_fnr_batch'] ) ? max( 1, (int) $_POST['seobulkkit_fnr_batch'] ) : SEOBULKKIT_FNR_DEFAULT_BATCH;
	$report = trailingslashit( $dest_dir ) . 'fnr-report-' . time() . '.csv';
	$rh     = fopen( $report, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( $rh ) {
		fwrite( $rh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $rh, array( 'URL', 'Post Title', 'Post ID', 'Find / Old URL', 'Replace With / New URL', 'Content Changes', 'Elementor Changes', 'Edit Link', 'Status' ) );
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	update_option( SEOBULKKIT_FNR_OPTION_KEY, array(
		'file'       => $dest,
		'report'     => $report,
		'has_header' => $has_header,
		'col_map'    => $col_map,
		'total'      => $total,
		'offset'     => 0,
		'updated'    => 0,
		'skipped'    => 0,
		'not_found'  => array(),
		'batch'      => $batch,
		'started'    => time(),
		'done'       => false,
	), false );

	return true;
}

/* ============================================================
 * LINK-TOLERANT FIND MATCHING
 * A Find value may contain <a href="URL">text</a> fragments (from the
 * DOCX hyperlink importer, or hand-written). Matching that literally
 * against live markup is brittle — the real tag may carry extra
 * attributes (target, rel, class...) or a different attribute order,
 * or (inside Elementor's JSON blob) have its quotes/slashes escaped.
 * These helpers build a regex that matches by href + visible text only,
 * tolerant of both variations, while plain surrounding text still
 * matches literally.
 * ============================================================ */
function seobulkkit_fnr_tolerant_quote( $str ) {
	$q = preg_quote( $str, '#' );
	// Also tolerate a JSON-escaped form (Elementor's _elementor_data is a
	// JSON string: " becomes \" and / optionally becomes \/) by allowing
	// an optional literal backslash before every quote and slash.
	$q = str_replace( '"', '\?"', $q );
	$q = str_replace( '/', '\?/', $q );
	return $q;
}

function seobulkkit_fnr_build_find_pattern( $find ) {
	$pattern  = '';
	$has_link = false;
	$last     = 0;
	if ( preg_match_all( '/<a\b[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is', $find, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as $i => $whole ) {
			$start = $whole[1];
			$plain = substr( $find, $last, $start - $last );
			if ( $plain !== '' ) {
				$pattern .= seobulkkit_fnr_tolerant_quote( $plain );
			}
			$href = $m[2][ $i ][0];
			$text = $m[3][ $i ][0];
			$pattern .= '<a\b[^>]*href=' . seobulkkit_fnr_tolerant_quote( '"' ) . seobulkkit_fnr_tolerant_quote( $href ) . seobulkkit_fnr_tolerant_quote( '"' )
				. '[^>]*>' . seobulkkit_fnr_tolerant_quote( $text ) . seobulkkit_fnr_tolerant_quote( '</a>' );
			$has_link = true;
			$last      = $start + strlen( $whole[0] );
		}
	}
	$plain = substr( $find, $last );
	if ( $plain !== '' ) {
		$pattern .= seobulkkit_fnr_tolerant_quote( $plain );
	}

	// Bold/italic preservation: if Find carries NO explicit <strong>/<b>/<em>/<i>
	// markup (i.e. the suggestion doc didn't say anything about formatting —
	// the common case), tolerate the live content already wrapping the whole
	// match in a single such pair, WITHOUT requiring it, and capture which
	// tag (if any) was actually there. seobulkkit_fnr_replace() then re-wraps
	// the replacement in that same captured tag — so formatting the doc
	// never mentioned is left exactly as it was on the page. If Find DOES
	// carry explicit formatting (e.g. the doc shows the phrase bold) that's
	// instead matched literally like any other text, so a Replace value with
	// different (or no) formatting is a deliberate, honored instruction to
	// change it.
	$preserve_format = ! preg_match( '/<(strong|b|em|i)\b/i', $find );
	// Plain text (no HTML tags at all): skip the format-preservation regex entirely.
	// The backreference in (?:<\/\1>)? becomes unset when no strong/b/em/i matched,
	// causing preg_replace_callback to return NULL and silently drop all changes.
	if ( $preserve_format && ! preg_match( '/<[a-z]/i', $find ) ) {
		$preserve_format = false;
	}
	if ( $preserve_format ) {
		$pattern = '(?:<(strong|b|em|i)>)?' . $pattern . '(?:<\/\1>)?';
	}

	return array( $pattern, $has_link, $preserve_format );
}

/**
 * Replace $find with $replace inside $haystack. When $find contains an
 * <a href="..."> fragment, matches it tolerantly (see seobulkkit_fnr_build_find_pattern).
 * When $find carries no explicit bold/italic markup, an existing
 * <strong>/<b>/<em>/<i> wrapper on the live match (if any) is preserved
 * around $replace. Otherwise falls back to a plain str_replace/str_ireplace
 * using $plain_find (or $find itself if not given) — callers matching
 * against Elementor's JSON-encoded data pass a JSON-escaped $plain_find so
 * that path behaves exactly as it did before any of this tolerant matching
 * existed.
 */
function seobulkkit_fnr_replace( $find, $replace, $haystack, $case_sensitive, &$count, $plain_find = null, $occurrence_n = 0 ) {
	list( $pattern, $has_link, $preserve_format ) = seobulkkit_fnr_build_find_pattern( $find );
	if ( ! $has_link && ! $preserve_format ) {
		$needle = ( $plain_find === null ) ? $find : $plain_find;
		if ( $occurrence_n > 0 ) {
			// Replace only the Nth occurrence using a stateful callback.
			$flags   = 's' . ( $case_sensitive ? '' : 'i' );
			$escaped = preg_quote( $needle, '#' );
			$match_n = 0;
			$count   = 0;
			$result  = @preg_replace_callback(
				'#' . $escaped . '#' . $flags,
				function ( $m ) use ( $replace, &$match_n, &$count, $occurrence_n ) {
					$match_n++;
					if ( $match_n === $occurrence_n ) {
						$count++;
						return $replace;
					}
					return $m[0];
				},
				$haystack
			);
			return ( $result === null ) ? $haystack : $result;
		}
		// HTML content ($plain_find === null): replace only in text nodes, never inside tag attributes.
		if ( $plain_find === null ) {
			$count  = 0;
			$parts  = preg_split( '/(<[^>]*(?:>|$))/s', $haystack, -1, PREG_SPLIT_DELIM_CAPTURE );
			$result = '';
			foreach ( $parts as $i => $part ) {
				if ( $i % 2 === 1 ) {
					$result .= $part; // inside an HTML tag — leave href/src/etc. untouched
				} else {
					$c       = 0;
					$result .= $case_sensitive ? str_replace( $needle, $replace, $part, $c ) : str_ireplace( $needle, $replace, $part, $c );
					$count  += $c;
				}
			}
			return $result;
		}
		return $case_sensitive
			? str_replace( $needle, $replace, $haystack, $count )
			: str_ireplace( $needle, $replace, $haystack, $count );
	}
	$count              = 0;
	$flags              = 's' . ( $case_sensitive ? '' : 'i' );
	$replace_has_format = (bool) preg_match( '/<(strong|b|em|i)\b/i', $replace );
	$result             = @preg_replace_callback(
		'#' . $pattern . '#' . $flags,
		function ( $m ) use ( $replace, &$count, $preserve_format, $replace_has_format, $occurrence_n ) {
			$count++;
			if ( $occurrence_n > 0 && $count !== $occurrence_n ) {
				return $m[0]; // not the target occurrence — leave unchanged
			}
			if ( $preserve_format && ! $replace_has_format && ! empty( $m[1] ) ) {
				return '<' . $m[1] . '>' . $replace . '</' . $m[1] . '>';
			}
			return $replace;
		},
		$haystack
	);
	if ( $occurrence_n > 0 ) {
		// $count was used as a match counter above; normalize to replacements made.
		$count = ( $result !== null && $result !== $haystack ) ? 1 : 0;
	}
	return ( $result === null ) ? $haystack : $result;
}

/* ============================================================
 * ELEMENTOR: HEADING WIDGET TITLE WALK
 * Walks decoded _elementor_data, finds heading widgets, and applies
 * find/replace only to settings.title so body-text values are untouched.
 * ============================================================ */
function seobulkkit_fnr_walk_heading_titles( &$node, $find, $replace, $case_sensitive, &$changed ) {
	if ( ! is_array( $node ) ) {
		return;
	}
	if ( isset( $node['widgetType'] ) && 'heading' === $node['widgetType']
		 && isset( $node['settings']['title'] ) ) {
		// Only update H1 heading widgets — H2/H3 heading widgets are skipped
		// to prevent partial-word matches in longer subheading titles.
		$h = isset( $node['settings']['header_size'] ) ? $node['settings']['header_size'] : 'h2';
		if ( 'h1' !== $h ) {
			return;
		}
		$title = $node['settings']['title'];
		$c     = 0;
		if ( $case_sensitive ) {
			$new = str_replace( $find, $replace, $title, $c );
		} else {
			$new = str_ireplace( $find, $replace, $title );
			if ( $new !== $title ) {
				$c = substr_count( strtolower( $title ), strtolower( $find ) );
			}
		}
		if ( $c > 0 ) {
			$node['settings']['title'] = $new;
			$changed                  += $c;
		}
		return; // don't recurse further into this widget's children
	}
	foreach ( $node as &$value ) {
		if ( is_array( $value ) ) {
			seobulkkit_fnr_walk_heading_titles( $value, $find, $replace, $case_sensitive, $changed );
		}
	}
	unset( $value );
}

/* ============================================================
 * ELEMENTOR JSON: URL-FIELD PROTECTION
 * Masks URL-type JSON keys before text replacement so a text find
 * like "Essex" never accidentally overwrites stored permalink values.
 * ============================================================ */
function seobulkkit_fnr_mask_json_urls( $json ) {
	$masks  = array();
	$masked = preg_replace_callback(
		'/"(?:url|link|href|src|action|redirect|file_url|image_url|bg_url|custom_url|button_url|link_url|page_link|popup_link|selected_icon|icon_url|logo_url)"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/i',
		function ( $m ) use ( &$masks ) {
			$token         = '__SBKURLMASK' . count( $masks ) . '__';
			$masks[$token] = $m[0];
			return '"__sbkmasked__":"' . $token . '"';
		},
		$json
	);
	return array( ( $masked === null ? $json : $masked ), $masks );
}

function seobulkkit_fnr_unmask_json_urls( $json, $masks ) {
	foreach ( $masks as $token => $original ) {
		$json = str_replace( '"__sbkmasked__":"' . $token . '"', $original, $json );
	}
	return $json;
}

/* ============================================================
 * POST META TEXT REPLACE (ACF, custom fields, WYSIWYG meta)
 * Replaces text in all non-serialized string post meta rows for a post.
 * Skips Elementor data (handled separately) and internal WP meta.
 * ============================================================ */
function seobulkkit_fnr_process_post_meta( $post_id, $find, $replace, $case_sensitive, &$meta_changes ) {
	global $wpdb;
	$meta_changes = 0;

	static $skip_keys = array(
		'_elementor_data', '_elementor_css', '_elementor_template_type',
		'_elementor_edit_mode', '_elementor_controls_usage', '_elementor_page_settings',
		'_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date',
		'_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_page_template',
		'_thumbnail_id', '_wp_attachment_metadata', '_wp_attached_file',
	);

	$rows = $wpdb->get_results(
		$wpdb->prepare( "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d", $post_id ),
		ARRAY_A
	);

	foreach ( $rows as $row ) {
		$key = $row['meta_key'];
		$val = $row['meta_value'];

		if ( in_array( $key, $skip_keys, true ) ) { continue; }
		if ( ! is_string( $val ) || $val === '' ) { continue; }
		if ( is_serialized( $val ) ) { continue; }

		$contains = $case_sensitive ? ( strpos( $val, $find ) !== false ) : ( stripos( $val, $find ) !== false );
		if ( ! $contains ) { continue; }

		$c       = 0;
		$new_val = seobulkkit_fnr_replace( $find, $replace, $val, $case_sensitive, $c );
		if ( $c > 0 && $new_val !== $val ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $new_val ), array( 'meta_id' => (int) $row['meta_id'] ) );
			$meta_changes += $c;
		}
	}
}

/* ============================================================
 * SITE-WIDE TEXT REPLACE (URL = *)
 * Searches all post types (including elementor_library templates)
 * in both post_content and _elementor_data.
 * ============================================================ */

function seobulkkit_fnr_sitewide_query_ids( $find ) {
	global $wpdb;
	$find_json = substr( wp_json_encode( $find ), 1, -1 );
	$seed      = '%' . $wpdb->esc_like( $find ) . '%';
	$seed_json = '%' . $wpdb->esc_like( $find_json ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$content_ids = array_map( 'intval', (array) $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts}
			 WHERE post_status NOT IN ('trash','auto-draft')
			 AND post_content LIKE %s",
			$seed
		)
	) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$title_ids = array_map( 'intval', (array) $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts}
			 WHERE post_status NOT IN ('trash','auto-draft')
			 AND post_title LIKE %s",
			$seed
		)
	) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$el_ids = array_map( 'intval', (array) $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key = '_elementor_data'
			 AND meta_value LIKE %s",
			$seed_json
		)
	) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$meta_ids = array_map( 'intval', (array) $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key NOT IN ('_elementor_data','_elementor_css')
			 AND meta_value LIKE %s",
			$seed
		)
	) );

	return array_unique( array_merge( $content_ids, $title_ids, $el_ids, $meta_ids ) );
}

function seobulkkit_fnr_sitewide_process_one( $post_id, $find, $replace, $find_json, $replace_json, $case_sensitive ) {
	$post = get_post( $post_id );
	if ( ! $post || in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
		return 0;
	}
	$changed = 0;

	$c_title   = 0;
	$new_title = seobulkkit_fnr_replace( $find, $replace, $post->post_title, $case_sensitive, $c_title );
	$c         = 0;
	$new_content = seobulkkit_fnr_replace( $find, $replace, $post->post_content, $case_sensitive, $c );
	$update_args = array( 'ID' => $post_id );
	if ( $c_title > 0 && $new_title !== $post->post_title ) {
		$update_args['post_title'] = $new_title;
		$changed += $c_title;
	}
	if ( $c > 0 && $new_content !== $post->post_content ) {
		$update_args['post_content'] = $new_content;
		$changed += $c;
	}
	if ( count( $update_args ) > 1 ) {
		wp_update_post( $update_args );
	}

	$el_raw = get_post_meta( $post_id, '_elementor_data', true );
	if ( $el_raw ) {
		$el_c = 0;
		list( $el_masked, $el_url_masks ) = seobulkkit_fnr_mask_json_urls( $el_raw );
		$new_el = seobulkkit_fnr_replace( $find, $replace_json, $el_masked, $case_sensitive, $el_c, $find_json );
		$new_el = seobulkkit_fnr_unmask_json_urls( $new_el, $el_url_masks );
		if ( $el_c > 0 && $new_el !== $el_raw ) {
			update_post_meta( $post_id, '_elementor_data', wp_slash( $new_el ) );
			update_post_meta( $post_id, '_elementor_css', '' );
			$changed += $el_c;
		}
	}

	$meta_c = 0;
	seobulkkit_fnr_process_post_meta( $post_id, $find, $replace, $case_sensitive, $meta_c );
	$changed += $meta_c;

	return $changed;
}

/* ============================================================
 * AJAX: PROCESS ONE BATCH
 * ============================================================ */
add_action( 'wp_ajax_' . SEOBULKKIT_FNR_AJAX_ACTION, function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'permission' );
	}
	check_ajax_referer( 'seobulkkit_fnr_batch', 'nonce' );

	$job = get_option( SEOBULKKIT_FNR_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) ) {
		wp_send_json_error( 'no-job' );
	}
	if ( ! empty( $job['done'] ) ) {
		wp_send_json_success( seobulkkit_fnr_progress_payload( $job ) );
	}

	$batch_size  = max( 1, (int) $job['batch'] );
	$start_index = (int) $job['offset'];
	$col         = $job['col_map'];

	$fh = fopen( $job['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $fh ) {
		wp_send_json_error( 'open-fail' );
	}
	if ( ! empty( $job['has_header'] ) ) {
		fgetcsv( $fh );
	}
	$row_index = 0;
	while ( $row_index < $start_index && fgetcsv( $fh ) !== false ) {
		$row_index++;
	}

	$rh = ! empty( $job['report'] ) ? fopen( $job['report'], 'a' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen

	$batch_log = array(); // per-row log for this batch, sent back to the browser for the live console.

	// Sitewide-pagination resume: if a prior batch stored sw_state, process the next chunk.
	if ( ! empty( $job['sw_state'] ) ) {
		$sws       = &$job['sw_state'];
		$pagesz    = 50;
		$ids       = $sws['ids'];
		$off       = $sws['offset'];
		$total_ids = count( $ids );
		$end       = min( $off + $pagesz, $total_ids );

		for ( $i = $off; $i < $end; $i++ ) {
			$c = seobulkkit_fnr_sitewide_process_one(
				$ids[ $i ],
				$sws['find'],
				$sws['replace'],
				$sws['find_json'],
				$sws['replace_json'],
				$sws['case_sens']
			);
			if ( $c > 0 ) {
				$sws['posts_done']++;
				$sws['changes'] += $c;
			}
		}
		$sws['offset'] = $end;

		if ( $end >= $total_ids ) {
			if ( $sws['posts_done'] > 0 ) {
				$job['updated']++;
				$sw_status = 'Site-wide: ' . $sws['changes'] . ' replacement(s) in ' . $sws['posts_done'] . ' post(s)/template(s)';
			} else {
				$job['skipped']++;
				$sw_status = 'Site-wide: text not found in any post or Elementor data';
			}
			if ( $rh ) {
				fputcsv( $rh, array( '*', 'Site-wide', '-', $sws['find'], $sws['replace'], 0, 0, '-', $sw_status ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
			}
			$batch_log[] = array( 'url' => '*', 'status' => ( $sws['posts_done'] > 0 ? 'updated' : 'skipped' ), 'msg' => $sw_status );
			unset( $job['sw_state'] );
			seobulkkit_clear_page_caches();
			if ( $job['offset'] >= (int) $job['total'] ) {
				$job['done'] = true;
			}
		} else {
			$sw_pct      = round( ( $sws['offset'] / $total_ids ) * 100 );
			$batch_log[] = array( 'url' => '*', 'status' => 'processing', 'msg' => 'Site-wide: processed ' . $sws['offset'] . '/' . $total_ids . ' posts (' . $sw_pct . '%)...' );
		}

		if ( $rh ) {
			fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		update_option( SEOBULKKIT_FNR_OPTION_KEY, $job, false );
		$payload = seobulkkit_fnr_progress_payload( $job );
		if ( ! empty( $job['sw_state'] ) ) {
			$_sws = $job['sw_state'];
			$payload['percent'] = min( 99, $payload['percent'] + (int) round( ( $_sws['offset'] / max( 1, count( $_sws['ids'] ) ) ) * ( 100.0 / max( 1, (int) $job['total'] ) ) ) );
		}
		$payload['rows'] = $batch_log;
		wp_send_json_success( $payload );
	}

	// Link-mode sitewide-pagination resume: same pattern, separate state key.
	if ( ! empty( $job['lnk_sw_state'] ) ) {
		$sws       = &$job['lnk_sw_state'];
		$pagesz    = 50;
		$ids       = $sws['ids'];
		$off       = $sws['offset'];
		$total_ids = count( $ids );
		$end       = min( $off + $pagesz, $total_ids );

		for ( $i = $off; $i < $end; $i++ ) {
			$c = 0;
			seobulkkit_lnk_sitewide_process_one_post( $ids[ $i ], $sws['eff_old'], 'replace', $sws['eff_new'], $c );
			if ( $c > 0 ) {
				$sws['posts_done']++;
				$sws['changes'] += $c;
			}
		}
		$sws['offset'] = $end;

		if ( $end >= $total_ids ) {
			if ( $sws['changes'] > 0 ) {
				$job['updated']++;
				$sw_status = 'Site-wide link replace: ' . $sws['changes'] . ' replacement(s)';
			} else {
				$job['skipped']++;
				$sw_status = 'Site-wide link replace: URL not found in any post or Elementor data';
			}
			if ( $rh ) {
				fputcsv( $rh, array( '*', 'Site-wide', '-', $sws['old_url'], $sws['new_url'], 0, 0, '-', $sw_status ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
			}
			$batch_log[] = array( 'url' => '*', 'status' => $sws['changes'] > 0 ? 'updated' : 'skipped', 'msg' => $sw_status );
			unset( $job['lnk_sw_state'] );
			seobulkkit_clear_page_caches();
			if ( $job['offset'] >= (int) $job['total'] ) {
				$job['done'] = true;
			}
		} else {
			$sw_pct      = round( ( $sws['offset'] / $total_ids ) * 100 );
			$batch_log[] = array( 'url' => '*', 'status' => 'processing', 'msg' => 'Site-wide link replace: processed ' . $sws['offset'] . '/' . $total_ids . ' posts (' . $sw_pct . '%)...' );
		}

		if ( $rh ) {
			fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		update_option( SEOBULKKIT_FNR_OPTION_KEY, $job, false );
		$payload = seobulkkit_fnr_progress_payload( $job );
		if ( ! empty( $job['lnk_sw_state'] ) ) {
			$_sws               = $job['lnk_sw_state'];
			$payload['percent'] = min( 99, $payload['percent'] + (int) round( ( $_sws['offset'] / max( 1, count( $_sws['ids'] ) ) ) * ( 100.0 / max( 1, (int) $job['total'] ) ) ) );
		}
		$payload['rows'] = $batch_log;
		wp_send_json_success( $payload );
	}

	while ( $row_index < $start_index + $batch_size && ( $row = fgetcsv( $fh ) ) !== false ) {
		$row_index++;

		$url        = trim( isset( $row[ $col['url'] ] )     ? $row[ $col['url'] ]     : '' );
		$find       = isset( $row[ $col['find'] ] )          ? $row[ $col['find'] ]     : '';
		$replace    = isset( $row[ $col['replace'] ] )       ? $row[ $col['replace'] ]  : '';
		$old_url    = trim( isset( $row[ $col['old_url'] ] ) ? $row[ $col['old_url'] ]  : '' );
		$new_url    = trim( isset( $row[ $col['new_url'] ] ) ? $row[ $col['new_url'] ]  : '' );
		$anchor     = isset( $row[ $col['anchor'] ] )        ? trim( $row[ $col['anchor'] ] ) : '';
		$case_raw   = strtolower( trim( isset( $row[ $col['case'] ] ) ? $row[ $col['case'] ] : '' ) );
		$case_sens  = in_array( $case_raw, array( 'yes', '1', 'true' ), true );
		// Column 7: occurrence index set by DOCX parser when the same Find text
		// appears on the same page more than once. 0 = replace all (CSV default).
		$occurrence = isset( $row[7] ) ? (int) $row[7] : 0;

		$link_mode  = ( $old_url !== '' && $new_url !== '' );

		if ( $url === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $url, '-', '-', '-', '-', 0, 0, '-', 'Skipped: empty URL' ) );
			}
			$batch_log[] = array( 'url' => '(blank)', 'status' => 'skipped', 'msg' => 'Skipped: empty URL' );
			continue;
		}

		if ( ! $link_mode && $find === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $url, '-', '-', '-', '-', 0, 0, '-', 'Skipped: Find Text and Old URL both empty' ) );
			}
			$batch_log[] = array( 'url' => $url, 'status' => 'skipped', 'msg' => 'Find Text and Old URL both empty' );
			continue;
		}

		// Site-wide mode: URL = '*' searches all posts + Elementor Library templates.
		if ( $url === '*' ) {
			if ( $link_mode ) {
				// Paginated: query matching post IDs and defer content/Elementor to lnk_sw_state chunks.
				$sw_ids = seobulkkit_lnk_sitewide_query_ids( $old_url );
				if ( empty( $sw_ids ) ) {
					$job['skipped']++;
					$status = 'Site-wide link replace: URL not found in any post or Elementor data';
				} else {
					$job['lnk_sw_state'] = array(
						'old_url'    => $old_url,
						'new_url'    => $new_url,
						'eff_old'    => $old_url,
						'eff_new'    => $new_url,
						'ids'        => $sw_ids,
						'offset'     => 0,
						'posts_done' => 0,
						'changes'    => 0,
					);
					$batch_log[] = array( 'url' => '*', 'status' => 'processing', 'msg' => 'Site-wide link replace: found ' . count( $sw_ids ) . ' post(s) to process...' );
					break;
				}
			} else {
				// Paginated sitewide: query matching post IDs and defer processing to sw_state chunks.
				$sw_ids = seobulkkit_fnr_sitewide_query_ids( $find );
				if ( empty( $sw_ids ) ) {
					$job['skipped']++;
					$status = 'Site-wide: text not found in any post or Elementor data';
					if ( $rh ) {
						fputcsv( $rh, array( '*', 'Site-wide', '-', $find, $replace, 0, 0, '-', $status ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
					}
					$batch_log[] = array( 'url' => '*', 'status' => 'skipped', 'msg' => $status );
					continue;
				}
				$find_json_sw    = substr( wp_json_encode( $find ), 1, -1 );
				$replace_json_sw = substr( wp_json_encode( $replace ), 1, -1 );
				$job['sw_state'] = array(
					'find'         => $find,
					'replace'      => $replace,
					'find_json'    => $find_json_sw,
					'replace_json' => $replace_json_sw,
					'case_sens'    => $case_sens,
					'ids'          => $sw_ids,
					'offset'       => 0,
					'posts_done'   => 0,
					'changes'      => 0,
				);
				$batch_log[] = array( 'url' => '*', 'status' => 'processing', 'msg' => 'Site-wide: found ' . count( $sw_ids ) . ' post(s) to process...' );
				break;
			}
			if ( $link_mode ) {
				if ( $rh ) {
					fputcsv( $rh, array( '*', 'Site-wide', '-', $old_url, $new_url, 0, 0, '-', $status ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
				}
				$batch_log[] = array( 'url' => '*', 'status' => ( strpos( $status, 'not found' ) !== false ? 'skipped' : 'updated' ), 'msg' => $status );
			}
			continue;
		}

		$obj = seobulkkit_meta_resolve_url( $url );
		if ( ! $obj ) {
			$job['not_found'][] = $url;
			if ( $rh ) {
				fputcsv( $rh, array( $url, '-', '-', $link_mode ? $old_url : $find, $link_mode ? $new_url : $replace, 0, 0, '-', 'Not matched: URL could not be resolved to a post or taxonomy term' ) );
			}
			$batch_log[] = array( 'url' => $url, 'status' => 'not_found', 'msg' => 'URL could not be resolved to a post or taxonomy term' );
			continue;
		}

		// Taxonomy term archive — content lives in term_taxonomy.description.
		if ( $obj['type'] === 'term' ) {
			$term = get_term( $obj['id'], $obj['taxonomy'] );
			if ( ! $term || is_wp_error( $term ) ) {
				$job['not_found'][] = $url;
				if ( $rh ) {
					fputcsv( $rh, array( $url, '-', '-', $link_mode ? $old_url : $find, $link_mode ? $new_url : $replace, 0, 0, '-', 'Not matched: taxonomy term not found' ) );
				}
				$batch_log[] = array( 'url' => $url, 'status' => 'not_found', 'msg' => 'Taxonomy term not found' );
				continue;
			}
			$term_title = seobulkkit_csv_title( $term->name );
			$term_desc  = $term->description;
			$term_changes = 0;
			if ( $link_mode ) {
				$escaped_old  = preg_quote( $old_url, '/' );
				$new_term_desc = preg_replace_callback(
					'/href=["\']' . $escaped_old . '["\']/',
					function ( $m ) use ( $new_url ) {
						return 'href="' . esc_url( $new_url ) . '"';
					},
					$term_desc,
					-1,
					$term_changes
				);
			} else {
				$new_term_desc = seobulkkit_fnr_replace( $find, $replace, $term_desc, $case_sens, $term_changes );
				if ( $term_changes > 0 && $new_term_desc === $term_desc ) {
					$term_changes = 0;
				}
			}
			if ( $term_changes > 0 && $new_term_desc !== $term_desc ) {
				wp_update_term( $obj['id'], $obj['taxonomy'], array( 'description' => $new_term_desc ) );
				$job['updated']++;
				$term_status = 'Updated: ' . $term_changes . ' in term description';
			} else {
				$job['skipped']++;
				$term_status = 'No changes: text not found in term description';
			}
			$edit_link = admin_url( 'term.php?taxonomy=' . $obj['taxonomy'] . '&tag_ID=' . $obj['id'] );
			if ( $rh ) {
				fputcsv( $rh, array( $url, $term_title, $obj['id'], $link_mode ? $old_url : $find, $link_mode ? $new_url : $replace, $term_changes, 0, $edit_link, $term_status ) );
			}
			$batch_log[] = array( 'url' => $url, 'status' => ( $term_changes > 0 ? 'updated' : 'skipped' ), 'msg' => $term_status );
			continue;
		}

		$post_id    = $obj['id'];
		$post       = get_post( $post_id );
		$post_title = seobulkkit_csv_title( get_the_title( $post_id ) );
		$edit_link  = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
		$content    = $post ? $post->post_content : '';

		$content_changes   = 0;
		$elementor_changes = 0;

		if ( $link_mode ) {
			// Anchor-link mode: replace href="old_url" and optionally anchor text.
			$escaped_old = preg_quote( $old_url, '/' );
			$flags       = 'i'; // always case-insensitive for URLs

			// Replace href attribute.
			$new_content = preg_replace_callback(
				'/href=["\']' . $escaped_old . '["\']/',
				function ( $m ) use ( $new_url ) {
					return 'href="' . esc_url( $new_url ) . '"';
				},
				$content,
				-1,
				$content_changes
			);

			// If anchor text provided, also replace the visible text of matched links.
			if ( $anchor !== '' && $content_changes > 0 ) {
				$escaped_new_url = preg_quote( $new_url, '/' );
				$new_content     = preg_replace(
					'/(<a\b[^>]*href=["\']' . $escaped_new_url . '["\'][^>]*>)[\s\S]*?(<\/a>)/i',
					'$1' . $anchor . '$2',
					$new_content
				);
			}

			// Elementor: raw JSON string replacement for href.
			$el_raw = get_post_meta( $post_id, '_elementor_data', true );
			if ( $el_raw ) {
				$escaped_old_json  = addslashes( $old_url );
				$escaped_new_json  = addslashes( $new_url );
				$new_el            = str_replace( $escaped_old_json, $escaped_new_json, $el_raw, $elementor_changes );
				// Also handle forward-slash escaped variants in JSON.
				$slash_old = str_replace( '/', '\/', $old_url );
				$slash_new = str_replace( '/', '\/', $new_url );
				$extra     = 0;
				$new_el    = str_replace( $slash_old, $slash_new, $new_el, $extra );
				$elementor_changes += $extra;
				if ( $elementor_changes > 0 ) {
					update_post_meta( $post_id, '_elementor_data', wp_slash( $new_el ) );
					update_post_meta( $post_id, '_elementor_css', '' );
				}
			}
		} else {
			// Text find & replace mode. When $find contains an <a href="...">
			// fragment (from the DOCX hyperlink importer), this matches it
			// tolerantly by href + text instead of requiring an exact literal
			// HTML match — see seobulkkit_fnr_replace() above.
			//
			// str_replace()'s $count counts MATCHES, not actual changes — if
			// Find and Replace are identical text (a common no-op row in
			// interlinking docs whose only real difference was a hyperlink
			// that didn't survive import), every match still gets counted,
			// even though nothing was actually written anywhere. $found_any
			// remembers whether anything matched at all (for the status
			// message below) before the counts are corrected to only include
			// matches that actually changed the stored value.
			$new_content = seobulkkit_fnr_replace( $find, $replace, $content, $case_sens, $content_changes, null, $occurrence );
			$found_any   = ( $content_changes > 0 );
			if ( $content_changes > 0 && $new_content === $content ) {
				$content_changes = 0; // matched, but Find/Replace produced no real change
			}

			// Elementor: two-pass replacement.
			// Pass 1: structured heading-title walk (precise, no body-text spillover).
			// Pass 2: raw JSON string replacement, only when pass 1 found nothing.
			$el_raw = get_post_meta( $post_id, '_elementor_data', true );
			if ( $el_raw ) {
				$new_el          = $el_raw;
				$heading_changes = 0;
				$el_decoded      = json_decode( $el_raw, true );
				if ( is_array( $el_decoded ) ) {
					seobulkkit_fnr_walk_heading_titles( $el_decoded, $find, $replace, $case_sens, $heading_changes );
					if ( $heading_changes > 0 ) {
						$encoded = wp_json_encode( $el_decoded );
						if ( $encoded !== false ) {
							$new_el            = $encoded;
							$elementor_changes = $heading_changes;
						}
					}
				}

				if ( $heading_changes === 0 ) {
					// JSON-encode find/replace so the no-link fallback matches how
					// Elementor stores plain text (unchanged from before); the
					// tolerant pattern used for the has-link case matches either
					// raw or JSON-escaped quotes/slashes regardless.
					$find_json    = substr( wp_json_encode( $find ), 1, -1 );
					$replace_json = substr( wp_json_encode( $replace ), 1, -1 );
					list( $el_masked, $el_url_masks ) = seobulkkit_fnr_mask_json_urls( $el_raw );
					$new_el       = seobulkkit_fnr_replace( $find, $replace_json, $el_masked, $case_sens, $elementor_changes, $find_json, $occurrence );
					$new_el       = seobulkkit_fnr_unmask_json_urls( $new_el, $el_url_masks );
				}

				$found_any = $found_any || ( $elementor_changes > 0 );
				if ( $elementor_changes > 0 && $new_el !== $el_raw ) {
					update_post_meta( $post_id, '_elementor_data', wp_slash( $new_el ) );
					update_post_meta( $post_id, '_elementor_css', '' );
				} else {
					$elementor_changes = 0; // matched, but produced no real change
				}
			}
		}

		if ( $content_changes > 0 && $new_content !== $content ) {
			wp_update_post( array( 'ID' => $post_id, 'post_content' => $new_content ) );
		}

		$meta_changes = 0;
		if ( ! $link_mode ) {
			seobulkkit_fnr_process_post_meta( $post_id, $find, $replace, $case_sens, $meta_changes );
			$found_any = $found_any || ( $meta_changes > 0 );
		}

		$total_changes = $content_changes + $elementor_changes + $meta_changes;
		if ( $total_changes > 0 ) {
			$job['updated']++;
			$status = 'Updated: ' . $content_changes . ' in content, ' . $elementor_changes . ' in Elementor, ' . $meta_changes . ' in meta';
		} elseif ( ! $link_mode && ! empty( $found_any ) ) {
			$job['skipped']++;
			$status = 'No changes: Find and Replace produce identical text — nothing to update';
		} else {
			$job['skipped']++;
			$status = 'No changes: text not found in content or Elementor data';
		}

		if ( $rh ) {
			fputcsv( $rh, array(
				$url,
				$post_title,
				$post_id,
				$link_mode ? $old_url : $find,
				$link_mode ? $new_url : $replace,
				$content_changes,
				$elementor_changes,
				$edit_link,
				$status,
			) );
		}

		if ( $total_changes > 0 ) {
			$what = $link_mode
				? ( seobulkkit_console_snip( $old_url, 40 ) . ' → ' . seobulkkit_console_snip( $new_url, 40 ) )
				: ( seobulkkit_console_snip( $find, 40 ) . ' → ' . seobulkkit_console_snip( $replace, 40 ) );
			$status .= ' | ' . $what;
		}
		$batch_log[] = array(
			'url'    => $url,
			'title'  => $post_title ? $post_title : ( '#' . $post_id ),
			'status' => $total_changes > 0 ? 'updated' : 'skipped',
			'msg'    => $status,
			'edit'   => $edit_link,
		);
	}

	if ( $rh ) {
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$job['offset'] = $row_index;
	if ( $row_index >= (int) $job['total'] && empty( $job['sw_state'] ) && empty( $job['lnk_sw_state'] ) ) {
		$job['done'] = true;
		seobulkkit_clear_page_caches();
	}
	update_option( SEOBULKKIT_FNR_OPTION_KEY, $job, false );

	$payload         = seobulkkit_fnr_progress_payload( $job );
	$payload['rows'] = $batch_log;
	wp_send_json_success( $payload );
} );

/* ============================================================
 * DOWNLOAD REPORT
 * ============================================================ */
add_action( 'admin_post_seobulkkit_fnr_download_report', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_fnr_download' );
	$job = get_option( SEOBULKKIT_FNR_OPTION_KEY );
	if ( empty( $job['report'] ) || ! file_exists( $job['report'] ) ) {
		wp_die( 'Report not found.' );
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$_domain = wp_parse_url( home_url(), PHP_URL_HOST );
	header( 'Content-Disposition: attachment; filename="' . $_domain . '-Find_Replace_Status-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$_csv_data = rtrim( file_get_contents( $job['report'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	header( 'Content-Length: ' . strlen( $_csv_data ) );
	echo $_csv_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

function seobulkkit_fnr_progress_payload( $job ) {
	$total = max( 1, (int) $job['total'] );
	return array(
		'total'     => (int) $job['total'],
		'offset'    => (int) $job['offset'],
		'updated'   => (int) $job['updated'],
		'skipped'   => (int) $job['skipped'],
		'not_found' => count( (array) $job['not_found'] ),
		'percent'   => min( 100, round( ( (int) $job['offset'] / $total ) * 100 ) ),
		'done'      => ! empty( $job['done'] ),
	);
}

add_action( 'admin_post_seobulkkit_fnr_clear', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_fnr_clear' );
	seobulkkit_fnr_clear_job();
	wp_safe_redirect( admin_url( 'admin.php?page=bulkseokit-tools&tab=fnr' ) );
	exit;
} );

function seobulkkit_fnr_clear_job() {
	$job = get_option( SEOBULKKIT_FNR_OPTION_KEY );
	if ( ! empty( $job['file'] ) && file_exists( $job['file'] ) ) {
		wp_delete_file( $job['file'] );
	}
	if ( ! empty( $job['report'] ) && file_exists( $job['report'] ) ) {
		wp_delete_file( $job['report'] );
	}
	delete_option( SEOBULKKIT_FNR_OPTION_KEY );
}

/* ============================================================
 * RENDER FUNCTION
 * ============================================================ */
function seobulkkit_fnr_render_admin_page() {
	$job         = get_option( SEOBULKKIT_FNR_OPTION_KEY );
	$has_job     = ! empty( $job['file'] ) && file_exists( $job['file'] );
	$batch_nonce = wp_create_nonce( 'seobulkkit_fnr_batch' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- value is an error code set by our own redirect after nonce-verified form processing.
	$error       = isset( $_GET['seobulkkit_error'] ) ? sanitize_text_field( wp_unslash( $_GET['seobulkkit_error'] ) ) : '';
	?>
	<?php if ( $error ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $has_job ) : ?>
	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="seobulkkit_fnr_upload">
		<?php wp_nonce_field( 'seobulkkit_fnr_upload', 'seobulkkit_fnr_upload_nonce' ); ?>
		<table class="form-table" style="max-width:640px;">
			<tr>
				<th><label for="seobulkkit_fnr_file">CSV / XLSX / DOCX file</label></th>
				<td><input type="file" name="seobulkkit_fnr_file" id="seobulkkit_fnr_file" accept=".csv,.xlsx,.docx" required></td>
			</tr>
			<tr>
				<th><label for="seobulkkit_fnr_batch">Rows per batch</label></th>
				<td>
					<input type="number" name="seobulkkit_fnr_batch" id="seobulkkit_fnr_batch" value="<?php echo esc_attr( SEOBULKKIT_FNR_DEFAULT_BATCH ); ?>" min="1" max="50" style="width:70px;">
					<p class="description">Lower values reduce server load on large sites.</p>
				</td>
			</tr>
		</table>
		<p><input type="submit" class="button button-primary" value="Upload &amp; Prepare"></p>
		<p style="color:#666;font-size:13px;">
			Columns: <strong>URL, Find Text, Replace With</strong> (text mode) &mdash; or &mdash;
			<strong>URL, Old URL, New URL, Anchor Text</strong> (link mode).<br>
			Both modes can exist in the same file. A header row is auto-detected. Accepts CSV, XLSX, or DOCX (first table in the document).
		</p>
	</form>
	<?php else : ?>

	<div style="max-width:640px;">
		<?php if ( empty( $job['done'] ) ) : ?>
		<p>
			<strong><?php echo esc_html( (int) $job['total'] ); ?> rows</strong> ready.
			<?php echo esc_html( (int) $job['updated'] ); ?> updated &bull;
			<?php echo esc_html( (int) $job['skipped'] ); ?> skipped.
		</p>
		<p>
			<button id="seobulkkit-fnr-step"  class="button button-secondary">Process One Batch</button>
			<button id="seobulkkit-fnr-auto"  class="button button-primary">Auto-Run</button>
			<button id="seobulkkit-fnr-pause" class="button" style="display:none;">Pause</button>
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_fnr_download_report' ), 'seobulkkit_fnr_download' ) ); ?>" class="button">Download report (CSV)</a>
		</p>
		<p style="color:#888;font-size:12px;">The report shows each URL, what was found, what it was replaced with, how many occurrences changed in content vs Elementor, and the post edit link.</p>
		<div id="seobulkkit-fnr-bar-wrap" style="background:#e0e0e0;border-radius:4px;height:18px;max-width:460px;margin:8px 0;">
			<div id="seobulkkit-fnr-bar" style="background:#2271b1;height:18px;border-radius:4px;width:0%;transition:width .3s;"></div>
		</div>
		<p id="seobulkkit-fnr-status" style="font-weight:600;color:#2271b1;"></p>
		<?php seobulkkit_print_console_block( 'fnr' ); ?>
		<?php else : ?>
		<div style="background:#edfaef;border:1px solid #46b450;padding:14px 18px;border-radius:4px;">
			<h3 style="margin-top:0;">Complete</h3>
			<p><?php echo esc_html( (int) $job['updated'] ); ?> pages updated &bull; <?php echo esc_html( (int) $job['skipped'] ); ?> skipped &bull; <?php echo esc_html( count( (array) $job['not_found'] ) ); ?> not matched.</p>
			<p>
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_fnr_download_report' ), 'seobulkkit_fnr_download' ) ); ?>" class="button button-primary">Download report (CSV)</a>
			</p>
		</div>
		<?php endif; ?>

		<p style="margin-top:18px;">
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_fnr_clear' ), 'seobulkkit_fnr_clear' ) ); ?>"
			   class="button button-secondary"
			   onclick="return confirm('Clear the current job and start fresh?');">Clear &amp; start over</a>
		</p>
	</div>

	<?php
	wp_register_script( 'seobulkkit-fnr-batch', false, array(), SEOBULKKIT_VERSION, true );
	wp_enqueue_script( 'seobulkkit-fnr-batch' );
	wp_localize_script( 'seobulkkit-fnr-batch', 'seobulkkitFNRData', array(
		'nonce'   => $batch_nonce,
		'action'  => SEOBULKKIT_FNR_AJAX_ACTION,
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
	) );
	$seobulkkit_fnr_inline_js = <<<'JS'
	(function(){
		var nonce   = seobulkkitFNRData.nonce;
		var action  = seobulkkitFNRData.action;
		var ajaxurl = seobulkkitFNRData.ajaxUrl;
		var running = false;
		var con     = seobulkkitConsole( 'seobulkkit-fnr-console', 'seobulkkit-fnr-elapsed' );

		function update( data ) {
			document.getElementById('seobulkkit-fnr-bar').style.width = data.percent + '%';
			document.getElementById('seobulkkit-fnr-status').textContent =
				data.percent + '% — ' + data.updated + ' updated, ' + data.skipped + ' skipped, ' + data.not_found + ' not matched';
			con.log( data.rows );
			if ( data.done ) {
				running = false;
				con.done( 'Done.' );
				var st = document.getElementById('seobulkkit-fnr-status');
				st.style.color = '#46b450';
				document.getElementById('seobulkkit-fnr-step').style.display  = 'none';
				document.getElementById('seobulkkit-fnr-auto').style.display  = 'none';
				document.getElementById('seobulkkit-fnr-pause').style.display = 'none';
				var rl = document.createElement('a');
				rl.href = location.href;
				rl.className = 'button button-secondary';
				rl.style.marginLeft = '8px';
				rl.textContent = 'Reload page';
				st.parentNode.insertBefore( rl, st.nextSibling );
			}
		}

		function runBatch() {
			if ( running ) return;
			running = true;
			document.getElementById('seobulkkit-fnr-pause').style.display = '';
			document.getElementById('seobulkkit-fnr-auto').style.display  = 'none';
			var fd = new FormData();
			fd.append( 'action', action );
			fd.append( 'nonce',  nonce );
			fetch( ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' } )
				.then( function(r){ return r.json(); } )
				.then( function(r){
					running = false;
					if ( r.success ) {
						update( r.data );
						if ( !r.data.done && document.getElementById('seobulkkit-fnr-auto').style.display === 'none' ) {
							runBatch();
						}
					}
				} )
				.catch( function(){ running = false; } );
		}

		document.getElementById('seobulkkit-fnr-step').addEventListener('click', function(){
			running = false;
			document.getElementById('seobulkkit-fnr-auto').style.display  = '';
			document.getElementById('seobulkkit-fnr-pause').style.display = 'none';
			runBatch();
		});
		document.getElementById('seobulkkit-fnr-auto').addEventListener('click', runBatch);
		document.getElementById('seobulkkit-fnr-pause').addEventListener('click', function(){
			running = false;
			document.getElementById('seobulkkit-fnr-auto').style.display  = '';
			document.getElementById('seobulkkit-fnr-pause').style.display = 'none';
		});
	}());
JS;
	wp_add_inline_script( 'seobulkkit-fnr-batch', $seobulkkit_fnr_inline_js );
	?>
	<?php endif;
}

/* ===================== TAB: CANONICAL ===================== */

define( 'SEOBULKKIT_CANONICAL_OPTION_KEY',   'seobulkkit_canonical_job' );
define( 'SEOBULKKIT_CANONICAL_AJAX_ACTION',  'seobulkkit_canonical_process_batch' );
define( 'SEOBULKKIT_CANONICAL_DEFAULT_BATCH', 10 );

function seobulkkit_canonical_handle_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'You do not have permission to do this.';
	}
	if ( ! isset( $_POST['seobulkkit_canonical_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_canonical_nonce'] ) ), 'seobulkkit_canonical_upload' ) ) {
		return 'Security check failed. Please reload and try again.';
	}
	if ( empty( $_FILES['seobulkkit_canonical_csv']['tmp_name'] ) ) {
		return 'No file was uploaded.';
	}
	$name = isset( $_FILES['seobulkkit_canonical_csv']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_canonical_csv']['name'] ) ) : 'canonical.csv';
	if ( ! preg_match( '/\.(csv|xlsx)$/i', $name ) ) {
		return 'Please upload a .csv or .xlsx file.';
	}
	$upload = seobulkkit_handle_csv_upload( 'seobulkkit_canonical_csv' );
	if ( is_wp_error( $upload ) ) {
		return $upload->get_error_message();
	}
	$dest     = $upload['file'];
	$dest_dir = dirname( $dest );

	$raw = file_get_contents( $dest ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( $raw !== false ) {
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
		$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
		file_put_contents( $dest, $raw ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	$total      = 0;
	$has_header = false;
	$col_url    = 0;
	$col_canon  = 1;
	$header_row = array();

	if ( ( $fh = fopen( $dest, 'r' ) ) !== false ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$first = fgetcsv( $fh );
		if ( $first !== false ) {
			if ( isset( $first[0] ) ) {
				$first[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $first[0] );
			}
			$cell0 = strtolower( trim( isset( $first[0] ) ? $first[0] : '' ) );
			if ( strpos( $cell0, 'http' ) !== 0 && strpos( $cell0, '/' ) !== 0 ) {
				$has_header = true;
				$header_row = $first;
				foreach ( $first as $ci => $cell ) {
					$h = strtolower( trim( $cell ) );
					if ( strpos( $h, 'canonical' ) !== false || ( strpos( $h, 'canon' ) !== false ) ) {
						$col_canon = $ci;
					} elseif ( $ci > 0 && ( strpos( $h, 'url' ) !== false || strpos( $h, 'address' ) !== false ) ) {
						$col_url = $ci;
					}
				}
			} else {
				$total++;
			}
		}
		while ( fgetcsv( $fh ) !== false ) {
			$total++;
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	if ( $total < 1 ) {
		wp_delete_file( $dest );
		return 'The CSV appears to be empty.';
	}

	if ( $has_header && $header_row ) {
		$found = false;
		foreach ( $header_row as $cell ) {
			if ( strpos( strtolower( trim( $cell ) ), 'canon' ) !== false ) {
				$found = true;
				break;
			}
		}
		if ( ! $found ) {
			wp_delete_file( $dest );
			return 'There is nothing to update in Canonical — this file has no "Canonical URL" column. Please add the correct file or check the sample file.';
		}
	}

	$batch  = isset( $_POST['seobulkkit_canonical_batch'] ) ? max( 1, (int) $_POST['seobulkkit_canonical_batch'] ) : SEOBULKKIT_CANONICAL_DEFAULT_BATCH;
	$report = trailingslashit( $dest_dir ) . 'canonical-report-' . time() . '.csv';
	if ( ( $rh = fopen( $report, 'w' ) ) !== false ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $rh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $rh, array( 'URL', 'Post ID', 'Post Title', 'Old Canonical', 'New Canonical', 'Plugin Updated', 'Edit Link', 'Status' ) );
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	update_option( SEOBULKKIT_CANONICAL_OPTION_KEY, array(
		'file'       => $dest,
		'report'     => $report,
		'has_header' => $has_header,
		'col_url'    => $col_url,
		'col_canon'  => $col_canon,
		'total'      => $total,
		'offset'     => 0,
		'updated'    => 0,
		'skipped'    => 0,
		'batch'      => $batch,
		'not_found'  => array(),
		'started'    => time(),
		'done'       => false,
	), false );

	return true;
}

add_action( 'wp_ajax_' . SEOBULKKIT_CANONICAL_AJAX_ACTION, function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'permission' );
	}
	check_ajax_referer( 'seobulkkit_canonical_batch', 'nonce' );

	$job = get_option( SEOBULKKIT_CANONICAL_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) ) {
		wp_send_json_error( 'no-job' );
	}
	if ( ! empty( $job['done'] ) ) {
		wp_send_json_success( seobulkkit_canonical_progress_payload( $job ) );
	}

	$batch_size  = max( 1, (int) $job['batch'] );
	$start_index = (int) $job['offset'];
	$col_url     = isset( $job['col_url'] )   ? (int) $job['col_url']   : 0;
	$col_canon   = isset( $job['col_canon'] )  ? (int) $job['col_canon'] : 1;

	$fh = fopen( $job['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $fh ) { wp_send_json_error( 'open-fail' ); }
	if ( ! empty( $job['has_header'] ) ) { fgetcsv( $fh ); }

	$row_index = 0;
	while ( $row_index < $start_index && fgetcsv( $fh ) !== false ) { $row_index++; }

	$processed = 0;
	$rh        = ! empty( $job['report'] ) ? fopen( $job['report'], 'a' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	$batch_log = array(); // per-row log for this batch, sent back to the browser for the live console.

	// Detect which SEO plugin is active for canonical writing.
	$seo_plugin = '';
	if ( defined( 'WPSEO_VERSION' ) ) {
		$seo_plugin = 'yoast';
	} elseif ( defined( 'RANK_MATH_VERSION' ) ) {
		$seo_plugin = 'rankmath';
	} elseif ( defined( 'AIOSEO_VERSION' ) ) {
		$seo_plugin = 'aioseo';
	} elseif ( defined( 'SEOPRESS_VERSION' ) ) {
		$seo_plugin = 'seopress';
	} elseif ( seobulkkit_meta_beyondseo_active() ) {
		$seo_plugin = 'beyondseo';
	}

	while ( $processed < $batch_size && ( $row = fgetcsv( $fh ) ) !== false ) {
		$row_index++;
		$processed++;

		$url   = isset( $row[ $col_url ] )   ? trim( $row[ $col_url ] )   : '';
		$canon = isset( $row[ $col_canon ] )  ? trim( $row[ $col_canon ] ) : '';

		if ( $url === '' ) {
			$job['skipped']++;
			if ( $rh ) { fputcsv( $rh, array( $url, '-', '-', '-', $canon, '-', '-', 'Skipped: empty URL' ) ); }
			$batch_log[] = array( 'url' => '(blank)', 'status' => 'skipped', 'msg' => 'Empty URL' );
			continue;
		}

		$obj = seobulkkit_meta_resolve_url( $url );
		if ( ! $obj || $obj['type'] !== 'post' ) {
			$job['not_found'][] = $url;
			if ( $rh ) { fputcsv( $rh, array( $url, '-', '-', '-', $canon, '-', '-', 'Not matched: URL could not be resolved to a post' ) ); }
			$batch_log[] = array( 'url' => $url, 'status' => 'not_found', 'msg' => 'URL could not be resolved to a post' );
			continue;
		}

		$post_id    = $obj['id'];
		$post_title = seobulkkit_csv_title( get_the_title( $post_id ) );
		$edit_link  = admin_url( 'post.php?post=' . $post_id . '&action=edit' );

		// Read old canonical.
		$old_canon = '';
		if ( $seo_plugin === 'yoast' ) {
			$old_canon = (string) get_post_meta( $post_id, '_yoast_wpseo_canonical', true );
		} elseif ( $seo_plugin === 'rankmath' ) {
			$old_canon = (string) get_post_meta( $post_id, 'rank_math_canonical_url', true );
		} elseif ( $seo_plugin === 'aioseo' ) {
			$old_canon = (string) get_post_meta( $post_id, '_aioseo_canonical_url', true );
		} elseif ( $seo_plugin === 'seopress' ) {
			$old_canon = (string) get_post_meta( $post_id, '_seopress_robots_canonical', true );
		} elseif ( $seo_plugin === 'beyondseo' ) {
			$old_canon = (string) get_post_meta( $post_id, 'rankingcoach_canonical_url', true );
		}

		// Write new canonical.
		if ( $canon === '' ) {
			// Blank = clear existing canonical.
			if ( $seo_plugin === 'yoast' )       { delete_post_meta( $post_id, '_yoast_wpseo_canonical' ); }
			elseif ( $seo_plugin === 'rankmath' ) { delete_post_meta( $post_id, 'rank_math_canonical_url' ); }
			elseif ( $seo_plugin === 'aioseo' )   { delete_post_meta( $post_id, '_aioseo_canonical_url' ); }
			elseif ( $seo_plugin === 'seopress' ) { delete_post_meta( $post_id, '_seopress_robots_canonical' ); }
			elseif ( $seo_plugin === 'beyondseo' ) { delete_post_meta( $post_id, 'rankingcoach_canonical_url' ); }
			$status = $seo_plugin ? 'Cleared' : 'No SEO plugin detected — canonical not written';
		} else {
			if ( $seo_plugin === 'yoast' )       { update_post_meta( $post_id, '_yoast_wpseo_canonical', $canon ); }
			elseif ( $seo_plugin === 'rankmath' ) { update_post_meta( $post_id, 'rank_math_canonical_url', $canon ); }
			elseif ( $seo_plugin === 'aioseo' )   { update_post_meta( $post_id, '_aioseo_canonical_url', $canon ); }
			elseif ( $seo_plugin === 'seopress' ) { update_post_meta( $post_id, '_seopress_robots_canonical', $canon ); }
			elseif ( $seo_plugin === 'beyondseo' ) { update_post_meta( $post_id, 'rankingcoach_canonical_url', $canon ); }
			$status = $seo_plugin ? 'Updated' : 'No SEO plugin detected — canonical not written';
		}

		if ( $seo_plugin ) { $job['updated']++; } else { $job['skipped']++; }

		if ( $rh ) {
			fputcsv( $rh, array( $url, $post_id, $post_title, $old_canon, $canon, $seo_plugin ?: 'none', $edit_link, $status ) );
		}

		$canon_msg   = ( $canon !== '' ) ? ( $status . ' → "' . seobulkkit_console_snip( $canon ) . '"' ) : $status;
		$batch_log[] = array( 'url' => $url, 'status' => $seo_plugin ? 'updated' : 'skipped', 'msg' => $canon_msg );
	}

	if ( $rh ) { fclose( $rh ); } // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$job['offset'] = $row_index;
	if ( $row_index >= (int) $job['total'] ) { $job['done'] = true; seobulkkit_clear_page_caches(); }
	update_option( SEOBULKKIT_CANONICAL_OPTION_KEY, $job, false );

	$payload         = seobulkkit_canonical_progress_payload( $job );
	$payload['rows'] = $batch_log;
	wp_send_json_success( $payload );
} );

function seobulkkit_canonical_progress_payload( $job ) {
	$total = max( 1, (int) $job['total'] );
	return array(
		'total'     => (int) $job['total'],
		'offset'    => (int) $job['offset'],
		'pct'       => min( 100, round( ( (int) $job['offset'] / $total ) * 100 ) ),
		'updated'   => (int) $job['updated'],
		'skipped'   => (int) $job['skipped'],
		'not_found' => (array) $job['not_found'],
		'done'      => ! empty( $job['done'] ),
	);
}

add_action( 'admin_post_seobulkkit_canonical_download_report', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'seobulkkit_canonical_download' );
	$job = get_option( SEOBULKKIT_CANONICAL_OPTION_KEY );
	if ( ! $job || empty( $job['report'] ) || ! file_exists( $job['report'] ) ) {
		wp_die( 'No report available yet.' );
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$_domain = wp_parse_url( home_url(), PHP_URL_HOST );
	header( 'Content-Disposition: attachment; filename="' . $_domain . '-Canonical_Update_Status-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$_csv_data = rtrim( file_get_contents( $job['report'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	header( 'Content-Length: ' . strlen( $_csv_data ) );
	echo $_csv_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

function seobulkkit_canonical_render_admin_page() {
	$notice  = '';
	$job     = get_option( SEOBULKKIT_CANONICAL_OPTION_KEY );

	if ( isset( $_POST['seobulkkit_canonical_reset'] ) && check_admin_referer( 'seobulkkit_canonical_reset', 'seobulkkit_canonical_reset_nonce' ) ) {
		if ( $job && ! empty( $job['report'] ) ) { wp_delete_file( $job['report'] ); }
		if ( $job && ! empty( $job['file'] ) )   { wp_delete_file( $job['file'] ); }
		delete_option( SEOBULKKIT_CANONICAL_OPTION_KEY );
		$job    = false;
		$notice = '<div class="notice notice-info"><p>Previous job cleared.</p></div>';
	}

	if ( isset( $_POST['seobulkkit_canonical_do_upload'] ) ) {
		$result = seobulkkit_canonical_handle_upload();
		if ( $result === true ) {
			$notice = '<div class="notice notice-success"><p>CSV loaded. Click Start or Auto-Run below.</p></div>';
		} else {
			$notice = '<div class="notice notice-error"><p>' . esc_html( $result ) . '</p></div>';
		}
		$job = get_option( SEOBULKKIT_CANONICAL_OPTION_KEY );
	}

	$has_job     = $job && ! empty( $job['file'] ) && file_exists( $job['file'] );
	$batch_nonce = wp_create_nonce( 'seobulkkit_canonical_batch' );
	$ajax_url    = admin_url( 'admin-ajax.php' );
	?>
	<?php echo wp_kses_post( $notice ); ?>
	<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;max-width:900px;">
		<form method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( 'seobulkkit_canonical_upload', 'seobulkkit_canonical_nonce' ); ?>
			<strong>Upload Canonical CSV:</strong>
			<input type="file" name="seobulkkit_canonical_csv" accept=".csv,.xlsx" required>
			Batch size: <input type="number" name="seobulkkit_canonical_batch" value="<?php echo esc_attr( $has_job ? (int) $job['batch'] : SEOBULKKIT_CANONICAL_DEFAULT_BATCH ); ?>" min="1" max="100" style="width:70px;">
			<button type="submit" name="seobulkkit_canonical_do_upload" value="1" class="button button-secondary">Load File</button>
		</form>
	</div>

	<?php if ( $has_job ) : $payload = seobulkkit_canonical_progress_payload( $job ); ?>
	<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;max-width:900px;">
		<p><strong>Progress:</strong> <?php echo (int) $payload['offset']; ?> / <?php echo (int) $payload['total']; ?> rows (<?php echo (int) $payload['pct']; ?>%) &mdash;
		Updated: <?php echo (int) $payload['updated']; ?> &mdash; Skipped: <?php echo (int) $payload['skipped']; ?></p>
		<div style="background:#e0e0e0;border-radius:4px;height:12px;max-width:600px;">
			<div id="seobulkkit-canonical-bar" style="background:#2271b1;height:12px;border-radius:4px;width:<?php echo (int) $payload['pct']; ?>%;transition:width .3s;"></div>
		</div>
		<?php seobulkkit_print_console_block( 'canonical' ); ?>
		<p style="margin-top:10px;">
			<button id="seobulkkit-canonical-start" class="button button-primary" <?php echo $payload['done'] ? 'disabled' : ''; ?>>
				<?php echo $payload['done'] ? 'Done' : ( $payload['offset'] > 0 ? 'Resume' : 'Start' ); ?>
			</button>
			<button id="seobulkkit-canonical-auto" class="button" <?php echo $payload['done'] ? 'disabled' : ''; ?>>Auto-Run</button>
			<button id="seobulkkit-canonical-pause" class="button" disabled>Pause</button>
			<?php if ( $payload['done'] || $payload['offset'] > 0 ) : ?>
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_canonical_download_report' ), 'seobulkkit_canonical_download' ) ); ?>" class="button">Download Report</a>
			<?php endif; ?>
		</p>
		<?php if ( $payload['done'] ) : ?>
			<p><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_canonical_download_report' ), 'seobulkkit_canonical_download' ) ); ?>" class="button button-primary">Download Report (CSV)</a></p>
		<?php endif; ?>
		<form method="post" style="margin-top:8px;">
			<?php wp_nonce_field( 'seobulkkit_canonical_reset', 'seobulkkit_canonical_reset_nonce' ); ?>
			<button type="submit" name="seobulkkit_canonical_reset" value="1" class="button">Reset / Clear Job</button>
		</form>
	</div>
	<?php
	wp_register_script( 'seobulkkit-canonical-batch', false, array(), SEOBULKKIT_VERSION, true );
	wp_enqueue_script( 'seobulkkit-canonical-batch' );
	wp_localize_script( 'seobulkkit-canonical-batch', 'seobulkkitCanonicalData', array(
		'ajaxUrl' => $ajax_url,
		'action'  => SEOBULKKIT_CANONICAL_AJAX_ACTION,
		'nonce'   => $batch_nonce,
	) );
	$seobulkkit_canonical_inline_js = <<<'JS'
	(function(){
		var ajaxUrl   = seobulkkitCanonicalData.ajaxUrl;
		var action    = seobulkkitCanonicalData.action;
		var nonce     = seobulkkitCanonicalData.nonce;
		var running   = false, stop = false;
		var con       = seobulkkitConsole('seobulkkit-canonical-console', 'seobulkkit-canonical-elapsed');
		function updateUI(d){
			document.getElementById('seobulkkit-canonical-bar').style.width = d.pct + '%';
			con.log(d.rows);
		}
		function runBatch(cb){
			if(stop){running=false;return;}
			var fd=new FormData();
			fd.append('action',action);fd.append('nonce',nonce);
			fetch(ajaxUrl,{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(r){
				if(r.success){updateUI(r.data);if(r.data.done){running=false;con.done('Done.');document.getElementById('seobulkkit-canonical-start').disabled=true;document.getElementById('seobulkkit-canonical-auto').disabled=true;}else if(cb){runBatch(cb);}}
				else{running=false;}
			}).catch(function(){running=false;});
		}
		document.getElementById('seobulkkit-canonical-start').addEventListener('click',function(e){
			e.preventDefault();if(running)return;stop=false;running=true;
			document.getElementById('seobulkkit-canonical-pause').disabled=false;
			runBatch(false);
		});
		document.getElementById('seobulkkit-canonical-auto').addEventListener('click',function(e){
			e.preventDefault();if(running)return;stop=false;running=true;
			document.getElementById('seobulkkit-canonical-pause').disabled=false;
			runBatch(true);
		});
		document.getElementById('seobulkkit-canonical-pause').addEventListener('click',function(e){
			e.preventDefault();stop=true;this.disabled=true;
		});
	}());
JS;
	wp_add_inline_script( 'seobulkkit-canonical-batch', $seobulkkit_canonical_inline_js );
	?>
	<?php endif;
}

/* ===================== TAB: SCHEMA ===================== */

define( 'SEOBULKKIT_SCHEMA_OPTION_KEY',   'seobulkkit_schema_job' );
define( 'SEOBULKKIT_SCHEMA_AJAX_ACTION',  'seobulkkit_schema_process_batch' );
define( 'SEOBULKKIT_SCHEMA_DEFAULT_BATCH', 5 );
define( 'SEOBULKKIT_SCHEMA_META_KEY',     '_seobulkkit_schema_json' );

// Unified wp_head buffer — runs on every page.
// Priority 0: starts before Yoast (1), Rank Math (1), and all other SEO plugins.
// Handles two things in one pass:
//   1. Deduplicates <title> and <meta name="description"> from multiple SEO plugins.
//   2. Replaces any existing JSON-LD schema of the same @type with ours (in-place).
add_action( 'wp_head', function () {
	// Load schema data for this page if available (posts or taxonomy term archives).
	$stored = '';
	if ( is_singular() ) {
		$stored = get_post_meta( get_queried_object_id(), SEOBULKKIT_SCHEMA_META_KEY, true );
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$queried = get_queried_object();
		if ( $queried instanceof WP_Term ) {
			$stored = get_term_meta( $queried->term_id, SEOBULKKIT_SCHEMA_META_KEY, true );
		}
	}
	if ( $stored ) {
		$schemas = json_decode( $stored, true );
		if ( is_array( $schemas ) && ! empty( $schemas ) ) {
			$our_map = array();
			foreach ( $schemas as $json ) {
				$d = json_decode( $json, true );
				if ( isset( $d['@type'] ) && is_string( $d['@type'] ) ) {
					$our_map[ $d['@type'] ] = $json;
				}
			}
			if ( ! empty( $our_map ) ) {
				$GLOBALS['seobulkkit_schema_map']  = $our_map;
				$GLOBALS['seobulkkit_schema_data'] = $schemas;
			}
		}
	}
	$GLOBALS['seobulkkit_head_ob_level'] = ob_get_level();
	ob_start();
}, 0 );

add_action( 'wp_head', function () {
	if ( ! isset( $GLOBALS['seobulkkit_head_ob_level'] ) ) { return; }

	// Drain ALL nested output buffers opened above our baseline back to back, concatenating
	// in document order. A single ob_get_clean() only closes the innermost (top) level; if
	// another plugin (Autoptimize, caching plugin, etc.) opened its own ob_start() after ours
	// and hasn't closed it yet, ob_get_clean() captures only THEIR content and leaves our
	// buffer orphaned, causing it to be discarded at request end with all captured head content.
	$chunks = array();
	while ( ob_get_level() > $GLOBALS['seobulkkit_head_ob_level'] ) {
		array_unshift( $chunks, ob_get_clean() );
	}
	$buffered       = implode( '', $chunks );
	$replaced_types = array();

	if ( $buffered ) {
		// 1. Deduplicate <title> — keep only the first non-empty occurrence.
		$title_found = false;
		$buffered    = preg_replace_callback(
			'~<title>([\s\S]*?)</title>~i',
			function ( $m ) use ( &$title_found ) {
				if ( trim( $m[1] ) === '' ) { return ''; }
				if ( $title_found ) { return ''; }
				$title_found = true;
				return $m[0];
			},
			$buffered
		);

		// 2. Deduplicate <meta name="description"> — keep only the first with non-empty content.
		$desc_found = false;
		$buffered   = preg_replace_callback(
			'~<meta\s+name=["\']description["\'][^>]*/?>~i',
			function ( $m ) use ( &$desc_found ) {
				if ( ! preg_match( '/content=["\']([^"\']*)["\']/', $m[0], $c ) || trim( $c[1] ) === '' ) {
					return ''; // no content attribute or empty — drop it
				}
				if ( $desc_found ) { return ''; }
				$desc_found = true;
				return $m[0];
			},
			$buffered
		);

		// 3. Replace JSON-LD schema blocks of matching @type in-place with ours.
		$our_map = isset( $GLOBALS['seobulkkit_schema_map'] ) ? $GLOBALS['seobulkkit_schema_map'] : array();
		if ( ! empty( $our_map ) ) {
			$buffered = preg_replace_callback(
				'~<script\s+type=["\']application/ld\+json["\'][^>]*>([\s\S]*?)</script>~i',
				function ( $m ) use ( $our_map, &$replaced_types ) {
					$d = json_decode( trim( $m[1] ), true );
					if ( isset( $d['@type'] ) && is_string( $d['@type'] ) && isset( $our_map[ $d['@type'] ] ) ) {
						$replaced_types[] = $d['@type'];
						// Escape </script> (any case) inside JSON-LD to prevent HTML-parser tag breakout.
						$safe_json = preg_replace( '~</script>~i', '<\/script>', $our_map[ $d['@type'] ] );
						return '<script type="application/ld+json" data-cfasync="false">' . "\n" . $safe_json . "\n" . '</script>';
					}
					return $m[0];
				},
				$buffered
			);
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $buffered is WordPress-generated <head> HTML captured via ob_get_clean() and cannot be escaped without corrupting the markup. Any plugin-inserted schema JSON has </script> sequences (all letter-cases) replaced with <\/script> via preg_replace before insertion into the buffer.
		echo $buffered;
	}

	// Let the footer handler know which @types we already placed in the head,
	// so it doesn't output them again and create duplicate JSON-LD blocks.
	if ( ! empty( $replaced_types ) ) {
		$GLOBALS['seobulkkit_head_replaced_types'] = array_unique( $replaced_types );
	}
	unset( $GLOBALS['seobulkkit_head_ob_level'], $GLOBALS['seobulkkit_schema_map'] );
}, 99999 );

// Footer schema output — two-hook approach:
// Priority 1  : open an output buffer so other plugins' footer JSON-LD (e.g. WooCommerce
//               Product schema at priority 10) is captured before we output ours.
// Priority 99999: drain the buffer, scan it for @type values already present, echo it,
//               then append only our schema types that are not already in the footer output.
// This prevents duplicate JSON-LD blocks for the same @type when WooCommerce or another SEO
// plugin outputs its own schema in wp_footer.
add_action( 'wp_footer', function () {
	if ( ! is_singular() && ! is_tax() && ! is_category() && ! is_tag() ) { return; }
	$GLOBALS['seobulkkit_footer_ob_level'] = ob_get_level();
	ob_start();
}, 1 );

add_action( 'wp_footer', function () {
	if ( ! isset( $GLOBALS['seobulkkit_footer_ob_level'] ) ) { return; }

	// Drain all nested buffers opened above our baseline back to the level we saved.
	$chunks = array();
	while ( ob_get_level() > $GLOBALS['seobulkkit_footer_ob_level'] ) {
		array_unshift( $chunks, ob_get_clean() );
	}
	$buffered = implode( '', $chunks );

	// Find every @type already present in the footer output so we don't duplicate them.
	$footer_types = array();
	if ( $buffered ) {
		preg_match_all(
			'~<script\s+type=["\']application/ld\+json["\'][^>]*>([\s\S]*?)</script>~i',
			$buffered,
			$footer_matches
		);
		foreach ( $footer_matches[1] as $block ) {
			$d = json_decode( trim( $block ), true );
			if ( isset( $d['@type'] ) ) {
				$footer_types[] = $d['@type'];
			}
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- captured WordPress footer HTML; cannot be escaped without corrupting markup.
		echo $buffered;
	}

	// Read our schema from DB and output types not already present in the footer.
	if ( is_singular() ) {
		$stored = get_post_meta( get_queried_object_id(), SEOBULKKIT_SCHEMA_META_KEY, true );
	} else {
		$queried = get_queried_object();
		$stored  = ( $queried instanceof WP_Term ) ? get_term_meta( $queried->term_id, SEOBULKKIT_SCHEMA_META_KEY, true ) : '';
	}

	if ( $stored ) {
		$schemas      = json_decode( $stored, true );
		$head_replaced = isset( $GLOBALS['seobulkkit_head_replaced_types'] ) ? $GLOBALS['seobulkkit_head_replaced_types'] : array();
		if ( is_array( $schemas ) && ! empty( $schemas ) ) {
			foreach ( $schemas as $json ) {
				$d = json_decode( $json, true );
				if ( isset( $d['@type'] ) && (
					in_array( $d['@type'], $footer_types, true ) ||  // already in footer from another plugin
					in_array( $d['@type'], $head_replaced, true )    // already placed in <head> by us
				) ) {
					continue;
				}
				$safe_json = preg_replace( '~</script>~i', '<\/script>', $json );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD script block; $safe_json has all </script> variants neutralised above and is structurally fixed markup, not user-visible text.
				echo '<script type="application/ld+json" data-cfasync="false">' . "\n" . $safe_json . "\n" . '</script>' . "\n";
			}
		}
	}

	unset( $GLOBALS['seobulkkit_footer_ob_level'], $GLOBALS['seobulkkit_head_replaced_types'] );
}, 99999 );

// Meta box: inspect and remove stored schemas on the post edit screen.
add_action( 'add_meta_boxes', function () {
	$post_types = get_post_types( array( 'public' => true ), 'names' );
	foreach ( $post_types as $pt ) {
		add_meta_box(
			'seobulkkit_schema_meta_box',
			'Digigyan SEO Toolkit - Stored Schema',
			'seobulkkit_schema_meta_box_render',
			$pt,
			'normal',
			'default'
		);
	}
} );

function seobulkkit_schema_meta_box_render( $post ) {
	$stored  = get_post_meta( $post->ID, SEOBULKKIT_SCHEMA_META_KEY, true );
	$schemas = $stored ? json_decode( $stored, true ) : array();
	?>
	<style>
		.sbk-mb-row{display:flex;align-items:center;flex-wrap:wrap;gap:6px;padding:7px 0;border-bottom:1px solid #eee;}
		.sbk-mb-row:last-child{border-bottom:none;}
		.sbk-mb-type{font-weight:600;min-width:160px;}
		.sbk-mb-json{display:none;width:100%;background:#f8f8f8;border:1px solid #ddd;padding:8px;margin-top:4px;font-size:12px;font-family:monospace;white-space:pre-wrap;word-break:break-all;max-height:280px;overflow:auto;}
		.sbk-mb-status{font-size:12px;color:#888;}
	</style>
	<?php if ( ! is_array( $schemas ) || empty( $schemas ) ) : ?>
		<p style="color:#888;margin:6px 0;">No schema stored for this post.</p>
	<?php else : ?>
	<div id="sbk-mb-list">
		<?php foreach ( $schemas as $json ) :
			$d    = json_decode( $json, true );
			$type = isset( $d['@type'] ) ? $d['@type'] : 'Unknown';
			$pretty = wp_json_encode( $d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			?>
			<div class="sbk-mb-row">
				<span class="sbk-mb-type"><?php echo esc_html( $type ); ?></span>
				<button type="button" class="button button-small sbk-mb-view">View JSON</button>
				<button type="button" class="button button-small sbk-mb-remove"
					data-post-id="<?php echo esc_attr( $post->ID ); ?>"
					data-type="<?php echo esc_attr( $type ); ?>"
					data-nonce="<?php echo esc_attr( wp_create_nonce( 'seobulkkit_remove_schema' ) ); ?>">Remove</button>
				<span class="sbk-mb-status"></span>
				<pre class="sbk-mb-json"><?php echo esc_html( $pretty ); ?></pre>
			</div>
		<?php endforeach; ?>
	</div>
	<script>
	(function(){
		document.querySelectorAll('.sbk-mb-view').forEach(function(btn){
			btn.addEventListener('click',function(){
				var pre=this.closest('.sbk-mb-row').querySelector('.sbk-mb-json');
				var shown=pre.style.display==='block';
				pre.style.display=shown?'none':'block';
				this.textContent=shown?'View JSON':'Hide JSON';
			});
		});
		document.querySelectorAll('.sbk-mb-remove').forEach(function(btn){
			btn.addEventListener('click',function(){
				if(!confirm('Remove the '+this.dataset.type+' schema from this post?'))return;
				var row=this.closest('.sbk-mb-row'),st=row.querySelector('.sbk-mb-status'),self=this;
				self.disabled=true;st.textContent='Removing...';
				var fd=new FormData();
				fd.append('action','seobulkkit_remove_schema');
				fd.append('post_id',this.dataset.postId);
				fd.append('schema_type',this.dataset.type);
				fd.append('nonce',this.dataset.nonce);
				fetch(ajaxurl,{method:'POST',body:fd})
					.then(function(r){return r.json();})
					.then(function(resp){
						if(resp.success){
							row.remove();
							var list=document.getElementById('sbk-mb-list');
							if(list&&!list.querySelector('.sbk-mb-row')){
								list.innerHTML='<p style="color:#888;margin:6px 0;">No schema stored for this post.</p>';
							}
						}else{
							st.textContent='Error: '+(resp.data||'unknown');
							self.disabled=false;
						}
					})
					.catch(function(){st.textContent='Request failed.';self.disabled=false;});
			});
		});
	})();
	</script>
	<?php endif;
}

// AJAX: remove a single schema type from a post's stored meta.
add_action( 'wp_ajax_seobulkkit_remove_schema', function () {
	check_ajax_referer( 'seobulkkit_remove_schema', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( 'Permission denied.' );
	}
	$post_id     = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	$schema_type = isset( $_POST['schema_type'] ) ? sanitize_text_field( wp_unslash( $_POST['schema_type'] ) ) : '';
	if ( ! $post_id || ! $schema_type ) {
		wp_send_json_error( 'Invalid parameters.' );
	}
	$stored = get_post_meta( $post_id, SEOBULKKIT_SCHEMA_META_KEY, true );
	if ( ! $stored ) {
		wp_send_json_error( 'No schema found.' );
	}
	$schemas = json_decode( $stored, true );
	if ( ! is_array( $schemas ) ) {
		wp_send_json_error( 'Invalid schema data.' );
	}
	$new_schemas = array_values( array_filter( $schemas, function ( $json ) use ( $schema_type ) {
		$d = json_decode( $json, true );
		return ! ( isset( $d['@type'] ) && $d['@type'] === $schema_type );
	} ) );
	if ( empty( $new_schemas ) ) {
		delete_post_meta( $post_id, SEOBULKKIT_SCHEMA_META_KEY );
	} else {
		update_post_meta( $post_id, SEOBULKKIT_SCHEMA_META_KEY, wp_slash( wp_json_encode( $new_schemas ) ) );
	}
	wp_send_json_success();
} );

// Parse a DOCX file and return [ [url, json_ld], ... ]
function seobulkkit_schema_docx_to_rows( $path ) {
	$xml = seobulkkit_docx_read_zip_entry( $path, 'word/document.xml' );
	if ( $xml === false ) {
		return new WP_Error( 'xml_fail', 'Could not read word/document.xml from the DOCX.' );
	}

	$xml   = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $xml );
	$lines = array();

	try {
		$doc = seobulkkit_docx_load_xml( $xml );
		if ( $doc ) {
			$doc->registerXPathNamespace( 'w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' );
			$ps = $doc->xpath( '//w:p' );
			if ( is_array( $ps ) ) {
				foreach ( $ps as $p ) {
					$p->registerXPathNamespace( 'w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' );
					$text  = '';
					$texts = $p->xpath( './/w:t' );
					if ( ! is_array( $texts ) ) { $texts = array(); }
					foreach ( $texts as $t ) { $text .= (string) $t; }
					$lines[] = $text;
				}
			}
		}
	} catch ( \Throwable $e ) {
		$lines = array();
	}

	// Fall back to regex if XPath returned nothing or crashed.
	if ( empty( $lines ) ) {
		if ( preg_match_all( '/<w:p[\s>].*?<\/w:p>/s', $xml, $p_m ) ) {
			foreach ( $p_m[0] as $p_xml ) {
				$text = '';
				if ( preg_match_all( '/<w:t(?:\s[^>]*)?>(.*?)<\/w:t>/s', $p_xml, $t_m ) ) {
					foreach ( $t_m[1] as $frag ) { $text .= html_entity_decode( $frag, ENT_QUOTES | ENT_XML1, 'UTF-8' ); }
				}
				$lines[] = $text;
			}
		}
		if ( empty( $lines ) ) {
			return new WP_Error( 'parse_fail', 'Could not parse the DOCX document XML.' );
		}
	}

	$rows        = array();
	$current_url = '';
	$in_script   = false;
	$json_buf    = array();

	foreach ( $lines as $line ) {
		$trimmed = trim( $line );

		// ── URL detection ──────────────────────────────────────────────────────
		// Supported prefixes (case-insensitive):
		//   "Page URL - https://..."  /  "URL: https://..."  /  "Page: https://..."
		//   or a bare https:// URL on its own line
		$url_found = '';
		// Separator tolerant of colon, hyphen, en dash, or em dash in any
		// combination ("URL:", "URL -", "URL –", "URL: -", ...) — same
		// reasoning as the FnR label parser above.
		if ( preg_match( '/(?:page\s+)?url(?:\s*[:\x{2013}\x{2014}-])+\s*(https?:\/\/[^\s"\'<>]+)/iu', $trimmed, $m ) ) {
			$url_found = trim( $m[1] );
		} elseif ( preg_match( '/^page(?:\s*[:\x{2013}\x{2014}-])+\s*(https?:\/\/[^\s"\'<>]+)/iu', $trimmed, $m ) ) {
			$url_found = trim( $m[1] );
		} elseif ( preg_match( '/^(https?:\/\/[^\s"\'<>]+)$/', $trimmed, $m ) ) {
			$url_found = trim( $m[1] );
		}

		if ( $url_found !== '' ) {
			$in_script   = false;
			$json_buf    = array();
			$current_url = $url_found;
			continue;
		}

		// ── Opening <script type="application/ld+json"> ────────────────────────
		if ( stripos( $trimmed, '<script' ) !== false && stripos( $trimmed, 'ld+json' ) !== false ) {
			if ( $current_url !== '' ) {
				$in_script = true;
				$json_buf  = array();
				// Capture any JSON on the same line after the opening tag.
				$after = preg_replace( '/<script[^>]*>/i', '', $trimmed );
				if ( trim( $after ) !== '' && stripos( $after, '</script>' ) === false ) {
					$json_buf[] = trim( $after );
				}
			}
			continue;
		}

		// ── Closing </script> ──────────────────────────────────────────────────
		if ( $in_script && stripos( $trimmed, '</script>' ) !== false ) {
			$before = preg_replace( '/<\/script>/i', '', $trimmed );
			if ( trim( $before ) !== '' ) { $json_buf[] = trim( $before ); }
			$json_string = implode( "\n", $json_buf );
			if ( trim( $json_string ) !== '' ) {
				$rows[] = array( $current_url, $json_string );
			}
			$in_script = false;
			$json_buf  = array();
			continue;
		}

		// ── Accumulate JSON lines while inside script block ────────────────────
		if ( $in_script ) {
			$json_buf[] = $line; // preserve original indentation for pretty JSON
		}
	}

	return $rows;
}

function seobulkkit_schema_handle_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'You do not have permission to do this.';
	}
	if ( ! isset( $_POST['seobulkkit_schema_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_schema_nonce'] ) ), 'seobulkkit_schema_upload' ) ) {
		return 'Security check failed. Please reload and try again.';
	}
	if ( empty( $_FILES['seobulkkit_schema_file']['tmp_name'] ) ) {
		return 'No file was uploaded.';
	}
	$name = isset( $_FILES['seobulkkit_schema_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_schema_file']['name'] ) ) : 'schema.docx';
	if ( ! preg_match( '/\.(csv|xlsx|docx)$/i', $name ) ) {
		return 'Please upload a .csv, .xlsx, or .docx file.';
	}

	$is_docx = (bool) preg_match( '/\.docx$/i', $name );

	// Handle DOCX upload.
	if ( $is_docx ) {
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$sub           = seobulkkit_upload_subdir();
		$subdir_filter = static function ( $dirs ) use ( $sub ) {
			$dirs['subdir'] = '/' . $sub;
			$dirs['path']   = $dirs['basedir'] . '/' . $sub;
			$dirs['url']    = $dirs['baseurl'] . '/' . $sub;
			return $dirs;
		};
		$type_filter = static function ( $info, $file, $filename ) {
			if ( preg_match( '/\.docx$/i', (string) $filename ) ) {
				$info['ext']  = 'docx';
				$info['type'] = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
			}
			return $info;
		};
		add_filter( 'upload_dir', $subdir_filter );
		add_filter( 'wp_check_filetype_and_ext', $type_filter, 10, 3 );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.NonceVerification.Missing
		$up = wp_handle_upload( $_FILES['seobulkkit_schema_file'], array(
			'test_form' => false,
			'mimes'     => array( 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ),
		) );
		remove_filter( 'upload_dir', $subdir_filter );
		remove_filter( 'wp_check_filetype_and_ext', $type_filter, 10 );
		if ( ! is_array( $up ) || ! empty( $up['error'] ) || empty( $up['file'] ) ) {
			return isset( $up['error'] ) ? $up['error'] : 'Could not save the uploaded DOCX file.';
		}
		$rows = seobulkkit_schema_docx_to_rows( $up['file'] );
		wp_delete_file( $up['file'] );
		if ( is_wp_error( $rows ) ) { return $rows->get_error_message(); }
		if ( empty( $rows ) ) { return 'There is nothing to update in Schema — no URL + schema blocks were found in the DOCX. Check the document format.'; }

		// Write rows to a temp CSV for batch processing.
		$dest_dir = trailingslashit( dirname( $up['file'] ) );
		$dest     = $dest_dir . 'schema-' . time() . '.csv';
		$fh       = fopen( $dest, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $fh ) { return 'Could not write temporary file.'; }
		fwrite( $fh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $fh, array( 'URL', 'Schema JSON' ) );
		foreach ( $rows as $row ) { fputcsv( $fh, $row ); }
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		$total      = count( $rows );
		$has_header = true;
	} else {
		// CSV / XLSX.
		$upload = seobulkkit_handle_csv_upload( 'seobulkkit_schema_file' );
		if ( is_wp_error( $upload ) ) { return $upload->get_error_message(); }
		$dest     = $upload['file'];
		$dest_dir = dirname( $dest );

		$raw = file_get_contents( $dest ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( $raw !== false ) {
			$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
			$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
			file_put_contents( $dest, $raw ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		$total      = 0;
		$has_header = false;
		$header_row = array();
		if ( ( $fh = fopen( $dest, 'r' ) ) !== false ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			$first = fgetcsv( $fh );
			if ( $first !== false ) {
				if ( isset( $first[0] ) ) { $first[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $first[0] ); }
				$cell0 = strtolower( trim( isset( $first[0] ) ? $first[0] : '' ) );
				if ( strpos( $cell0, 'http' ) !== 0 && strpos( $cell0, '/' ) !== 0 ) {
					$has_header = true;
					$header_row = $first;
				} else {
					$total++;
				}
			}
			while ( fgetcsv( $fh ) !== false ) { $total++; }
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		if ( $total < 1 ) { wp_delete_file( $dest ); return 'The file appears to be empty.'; }
		if ( $has_header && $header_row ) {
			$found = false;
			foreach ( $header_row as $cell ) {
				$h = strtolower( trim( $cell ) );
				if ( strpos( $h, 'schema' ) !== false || strpos( $h, 'json' ) !== false ) { $found = true; break; }
			}
			if ( ! $found ) {
				wp_delete_file( $dest );
				return 'There is nothing to update in Schema — no "Schema JSON" column found. Please add the correct file or check the sample file.';
			}
		}
	}

	$batch  = isset( $_POST['seobulkkit_schema_batch'] ) ? max( 1, (int) $_POST['seobulkkit_schema_batch'] ) : SEOBULKKIT_SCHEMA_DEFAULT_BATCH;
	$report = trailingslashit( $dest_dir ) . 'schema-report-' . time() . '.csv';
	if ( ( $rh = fopen( $report, 'w' ) ) !== false ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $rh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $rh, array( 'URL', 'Post ID', 'Post Title', 'Schema Type Detected', 'Edit Link', 'Status' ) );
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	update_option( SEOBULKKIT_SCHEMA_OPTION_KEY, array(
		'file'       => $dest,
		'report'     => $report,
		'has_header' => $has_header,
		'total'      => $total,
		'offset'     => 0,
		'updated'    => 0,
		'skipped'    => 0,
		'batch'      => $batch,
		'not_found'  => array(),
		'started'    => time(),
		'done'       => false,
	), false );

	return true;
}

/**
 * Normalize invisible/non-standard Unicode whitespace to plain ASCII space
 * (or newline for line/paragraph separators) before json_decode(). Word
 * documents very commonly carry non-breaking spaces (U+00A0) — and
 * occasionally other Unicode space variants — anywhere a normal space
 * visually appears, including JSON indentation pasted into a DOCX. Per
 * RFC 8259 only space/tab/CR/LF are valid JSON whitespace, so a stray NBSP
 * sitting between tokens (e.g. right after "{" before the first key) makes
 * json_decode() report a syntax error even though the JSON reads as
 * correct to the eye.
 */
function seobulkkit_schema_normalize_json_whitespace( $str ) {
	$map = array(
		"\xC2\xA0"     => ' ',  // U+00A0 no-break space
		"\xE2\x80\x80" => ' ',  // U+2000 en quad
		"\xE2\x80\x81" => ' ',  // U+2001 em quad
		"\xE2\x80\x82" => ' ',  // U+2002 en space
		"\xE2\x80\x83" => ' ',  // U+2003 em space
		"\xE2\x80\x84" => ' ',  // U+2004 three-per-em space
		"\xE2\x80\x85" => ' ',  // U+2005 four-per-em space
		"\xE2\x80\x86" => ' ',  // U+2006 six-per-em space
		"\xE2\x80\x87" => ' ',  // U+2007 figure space
		"\xE2\x80\x88" => ' ',  // U+2008 punctuation space
		"\xE2\x80\x89" => ' ',  // U+2009 thin space
		"\xE2\x80\x8A" => ' ',  // U+200A hair space
		"\xE2\x80\x8B" => '',   // U+200B zero-width space
		"\xE2\x80\xA8" => "\n", // U+2028 line separator
		"\xE2\x80\xA9" => "\n", // U+2029 paragraph separator
		"\xE2\x80\xAF" => ' ',  // U+202F narrow no-break space
		"\xE2\x81\x9F" => ' ',  // U+205F medium mathematical space
		"\xE3\x80\x80" => ' ',  // U+3000 ideographic space
		"\xEF\xBB\xBF" => '',   // U+FEFF BOM / zero-width no-break space
	);
	return str_replace( array_keys( $map ), array_values( $map ), $str );
}

add_action( 'wp_ajax_' . SEOBULKKIT_SCHEMA_AJAX_ACTION, function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'permission' ); }
	check_ajax_referer( 'seobulkkit_schema_batch', 'nonce' );

	$job = get_option( SEOBULKKIT_SCHEMA_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) ) { wp_send_json_error( 'no-job' ); }
	if ( ! empty( $job['done'] ) ) { wp_send_json_success( seobulkkit_schema_progress_payload( $job ) ); }

	$batch_size  = max( 1, (int) $job['batch'] );
	$start_index = (int) $job['offset'];

	$fh = fopen( $job['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $fh ) { wp_send_json_error( 'open-fail' ); }
	if ( ! empty( $job['has_header'] ) ) { fgetcsv( $fh ); }

	$row_index = 0;
	while ( $row_index < $start_index && fgetcsv( $fh ) !== false ) { $row_index++; }

	$processed  = 0;
	$batch_log  = array();
	$rh         = ! empty( $job['report'] ) ? fopen( $job['report'], 'a' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen

	while ( $processed < $batch_size && ( $row = fgetcsv( $fh ) ) !== false ) {
		$row_index++;
		$processed++;

		$url        = isset( $row[0] ) ? trim( $row[0] ) : '';
		$schema_raw = isset( $row[1] ) ? trim( $row[1] ) : '';

		if ( $url === '' ) {
			$job['skipped']++;
			$batch_log[] = array( 'url' => '(empty)', 'status' => 'skip', 'label' => 'Skipped: empty URL' );
			if ( $rh ) { fputcsv( $rh, array( $url, '-', '-', '-', '-', 'Skipped: empty URL' ) ); }
			continue;
		}
		if ( $schema_raw === '' ) {
			$job['skipped']++;
			$batch_log[] = array( 'url' => $url, 'status' => 'skip', 'label' => 'Skipped: empty schema JSON' );
			if ( $rh ) { fputcsv( $rh, array( $url, '-', '-', '-', '-', 'Skipped: empty schema JSON' ) ); }
			continue;
		}

		// Validate JSON. DOCX/Word text commonly carries non-breaking spaces
		// (U+00A0) and other invisible Unicode whitespace where it looks like
		// a normal space or line indent — those are NOT valid JSON whitespace
		// (only plain space/tab/CR/LF are per RFC 8259), so json_decode()
		// rejects it as a syntax error even though the JSON reads as correct
		// to the eye. Normalize those to plain ASCII whitespace first.
		$schema_raw = seobulkkit_schema_normalize_json_whitespace( $schema_raw );
		$decoded    = json_decode( $schema_raw, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			$job['skipped']++;
			$batch_log[] = array( 'url' => $url, 'status' => 'skip', 'label' => 'Skipped: invalid JSON — ' . json_last_error_msg() );
			if ( $rh ) { fputcsv( $rh, array( $url, '-', '-', '-', '-', 'Skipped: invalid JSON — ' . json_last_error_msg() ) ); }
			continue;
		}

		$schema_type = isset( $decoded['@type'] ) ? (string) $decoded['@type'] : 'Unknown';

		$obj = seobulkkit_meta_resolve_url( $url );
		if ( ! $obj || ! in_array( $obj['type'], array( 'post', 'term' ), true ) ) {
			$job['not_found'][] = $url;
			$batch_log[] = array( 'url' => $url, 'status' => 'notfound', 'label' => 'Not found: URL could not be resolved to a page or term' );
			if ( $rh ) { fputcsv( $rh, array( $url, '-', '-', $schema_type, '-', 'Not matched: URL could not be resolved to a page or term' ) ); }
			continue;
		}

		// Resolve title, edit link, and meta storage depending on object type.
		$replaced = false;
		if ( $obj['type'] === 'post' ) {
			$post_id    = $obj['id'];
			$post_title = seobulkkit_csv_title( get_the_title( $post_id ) );
			$edit_link  = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
			$existing   = get_post_meta( $post_id, SEOBULKKIT_SCHEMA_META_KEY, true );
			$existing   = ( $existing && is_array( json_decode( $existing, true ) ) ) ? json_decode( $existing, true ) : array();
			foreach ( $existing as $i => $s ) {
				$d = json_decode( $s, true );
				if ( isset( $d['@type'] ) && $d['@type'] === $schema_type ) {
					$existing[ $i ] = wp_json_encode( $decoded );
					$replaced       = true;
					break;
				}
			}
			if ( ! $replaced ) { $existing[] = wp_json_encode( $decoded ); }
			// wp_slash() pre-escapes backslashes so update_metadata's internal wp_unslash() cancels
			// it out, leaving valid JSON in the DB. Without it, \u-sequences produced by
			// wp_json_encode() (for <, >, &, ", ') get their backslash stripped, corrupting the JSON.
			update_post_meta( $post_id, SEOBULKKIT_SCHEMA_META_KEY, wp_slash( wp_json_encode( $existing ) ) );
		} else {
			// Term (category, tag, product_cat, etc.)
			$term       = get_term( $obj['id'] );
			$post_id    = 'term:' . $obj['id'];
			$post_title = ( $term && ! is_wp_error( $term ) ) ? $term->name : 'Term #' . $obj['id'];
			$edit_link  = admin_url( 'term.php?taxonomy=' . $obj['taxonomy'] . '&tag_ID=' . $obj['id'] );
			$existing   = get_term_meta( $obj['id'], SEOBULKKIT_SCHEMA_META_KEY, true );
			$existing   = ( $existing && is_array( json_decode( $existing, true ) ) ) ? json_decode( $existing, true ) : array();
			foreach ( $existing as $i => $s ) {
				$d = json_decode( $s, true );
				if ( isset( $d['@type'] ) && $d['@type'] === $schema_type ) {
					$existing[ $i ] = wp_json_encode( $decoded );
					$replaced       = true;
					break;
				}
			}
			if ( ! $replaced ) { $existing[] = wp_json_encode( $decoded ); }
			update_term_meta( $obj['id'], SEOBULKKIT_SCHEMA_META_KEY, wp_slash( wp_json_encode( $existing ) ) );
		}

		$job['updated']++;
		$action_label = $replaced ? 'Replaced ' . $schema_type : 'Added ' . $schema_type;
		$batch_log[]  = array( 'url' => $url, 'title' => $post_title, 'status' => $replaced ? 'replaced' : 'added', 'label' => $action_label . ' — ' . $post_title );
		if ( $rh ) {
			fputcsv( $rh, array( $url, $post_id, $post_title, $schema_type, $edit_link, $replaced ? 'Replaced existing ' . $schema_type : 'Added ' . $schema_type ) );
		}
	}

	if ( $rh ) { fclose( $rh ); } // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$job['offset'] = $row_index;
	if ( $row_index >= (int) $job['total'] ) {
		$job['done'] = true;
		seobulkkit_clear_page_caches();
	}
	update_option( SEOBULKKIT_SCHEMA_OPTION_KEY, $job, false );
	$payload        = seobulkkit_schema_progress_payload( $job );
	$payload['log'] = $batch_log;
	wp_send_json_success( $payload );
} );

function seobulkkit_schema_progress_payload( $job ) {
	$total = max( 1, (int) $job['total'] );
	return array(
		'total'     => (int) $job['total'],
		'offset'    => (int) $job['offset'],
		'pct'       => min( 100, round( ( (int) $job['offset'] / $total ) * 100 ) ),
		'updated'   => (int) $job['updated'],
		'skipped'   => (int) $job['skipped'],
		'not_found' => (array) $job['not_found'],
		'done'      => ! empty( $job['done'] ),
	);
}

add_action( 'admin_post_seobulkkit_schema_download_report', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'seobulkkit_schema_download' );
	$job = get_option( SEOBULKKIT_SCHEMA_OPTION_KEY );
	if ( ! $job || empty( $job['report'] ) || ! file_exists( $job['report'] ) ) {
		wp_die( 'No report available yet.' );
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$_domain = wp_parse_url( home_url(), PHP_URL_HOST );
	header( 'Content-Disposition: attachment; filename="' . $_domain . '-Schema_Update_Status-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$_csv_data = rtrim( file_get_contents( $job['report'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	header( 'Content-Length: ' . strlen( $_csv_data ) );
	echo $_csv_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

function seobulkkit_schema_render_admin_page() {
	$notice = '';
	$job    = get_option( SEOBULKKIT_SCHEMA_OPTION_KEY );

	if ( isset( $_POST['seobulkkit_schema_reset'] ) && check_admin_referer( 'seobulkkit_schema_reset', 'seobulkkit_schema_reset_nonce' ) ) {
		if ( $job && ! empty( $job['report'] ) ) { wp_delete_file( $job['report'] ); }
		if ( $job && ! empty( $job['file'] ) )   { wp_delete_file( $job['file'] ); }
		delete_option( SEOBULKKIT_SCHEMA_OPTION_KEY );
		$job    = false;
		$notice = '<div class="notice notice-info"><p>Previous job cleared.</p></div>';
	}

	if ( isset( $_POST['seobulkkit_schema_do_upload'] ) ) {
		$result = seobulkkit_schema_handle_upload();
		if ( $result === true ) {
			$notice = '<div class="notice notice-success"><p>File loaded. Click Start or Auto-Run below.</p></div>';
		} else {
			$notice = '<div class="notice notice-error"><p>' . esc_html( $result ) . '</p></div>';
		}
		$job = get_option( SEOBULKKIT_SCHEMA_OPTION_KEY );
	}

	$has_job     = $job && ! empty( $job['file'] ) && file_exists( $job['file'] );
	$batch_nonce = wp_create_nonce( 'seobulkkit_schema_batch' );
	$ajax_url    = admin_url( 'admin-ajax.php' );
	?>
	<?php echo wp_kses_post( $notice ); ?>
	<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;max-width:900px;">
		<form method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( 'seobulkkit_schema_upload', 'seobulkkit_schema_nonce' ); ?>
			<strong>Upload Schema file (DOCX / CSV / XLSX):</strong>
			<input type="file" name="seobulkkit_schema_file" accept=".docx,.csv,.xlsx" required>
			Batch size: <input type="number" name="seobulkkit_schema_batch" value="<?php echo esc_attr( $has_job ? (int) $job['batch'] : SEOBULKKIT_SCHEMA_DEFAULT_BATCH ); ?>" min="1" max="50" style="width:70px;">
			<button type="submit" name="seobulkkit_schema_do_upload" value="1" class="button button-secondary">Load File</button>
		</form>
	</div>

	<?php if ( $has_job ) : $payload = seobulkkit_schema_progress_payload( $job ); ?>
	<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;max-width:900px;">
		<p id="seobulkkit-schema-ptext"><strong>Progress:</strong> <?php echo (int) $payload['offset']; ?> / <?php echo (int) $payload['total']; ?> rows (<?php echo (int) $payload['pct']; ?>%) &mdash;
		Updated: <?php echo (int) $payload['updated']; ?> &mdash; Skipped: <?php echo (int) $payload['skipped']; ?> &mdash; Not matched: <?php echo count( (array) $payload['not_found'] ); ?></p>
		<div style="background:#e0e0e0;border-radius:4px;height:12px;max-width:600px;">
			<div id="seobulkkit-schema-bar" style="background:#2271b1;height:12px;border-radius:4px;width:<?php echo (int) $payload['pct']; ?>%;transition:width .3s;"></div>
		</div>
		<p style="margin-top:10px;">
			<button id="seobulkkit-schema-start" class="button button-primary" <?php echo $payload['done'] ? 'disabled' : ''; ?>>
				<?php echo $payload['done'] ? 'Done' : ( $payload['offset'] > 0 ? 'Resume' : 'Start' ); ?>
			</button>
			<button id="seobulkkit-schema-auto" class="button" <?php echo $payload['done'] ? 'disabled' : ''; ?>>Auto-Run</button>
			<button id="seobulkkit-schema-pause" class="button" disabled>Pause</button>
			<?php if ( $payload['done'] || $payload['offset'] > 0 ) : ?>
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_schema_download_report' ), 'seobulkkit_schema_download' ) ); ?>" class="button">Download Report</a>
			<?php endif; ?>
		</p>
		<?php if ( $payload['done'] ) : ?>
			<p><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_schema_download_report' ), 'seobulkkit_schema_download' ) ); ?>" class="button button-primary">Download Report (CSV)</a></p>
			<?php if ( ! empty( $payload['not_found'] ) ) : ?>
			<details style="margin-top:10px;">
				<summary style="cursor:pointer;color:#b71c1c;font-weight:600;">&#x26A0; <?php echo count( $payload['not_found'] ); ?> URL(s) could not be matched to any page &mdash; click to view</summary>
				<textarea readonly style="width:100%;max-width:600px;height:120px;margin-top:6px;font-family:monospace;font-size:12px;"><?php echo esc_textarea( implode( "\n", $payload['not_found'] ) ); ?></textarea>
				<p style="color:#666;font-size:12px;margin:4px 0 0;">These URLs were not found on this site. Check that the domain matches and the pages exist. Full details in the downloaded report.</p>
			</details>
			<?php endif; ?>
		<?php endif; ?>
		<form method="post" style="margin-top:8px;">
			<?php wp_nonce_field( 'seobulkkit_schema_reset', 'seobulkkit_schema_reset_nonce' ); ?>
			<button type="submit" name="seobulkkit_schema_reset" value="1" class="button">Reset / Clear Job</button>
		</form>
	</div>
	<?php seobulkkit_print_console_block( 'schema' ); ?>
	<?php
	wp_register_script( 'seobulkkit-schema-batch', false, array(), SEOBULKKIT_VERSION, true );
	wp_enqueue_script( 'seobulkkit-schema-batch' );
	wp_localize_script( 'seobulkkit-schema-batch', 'seobulkkitSchemaData', array(
		'ajaxUrl' => $ajax_url,
		'action'  => SEOBULKKIT_SCHEMA_AJAX_ACTION,
		'nonce'   => $batch_nonce,
	) );
	$seobulkkit_schema_inline_js = <<<'JS'
	(function(){
		var ajaxUrl  = seobulkkitSchemaData.ajaxUrl;
		var action   = seobulkkitSchemaData.action;
		var nonce    = seobulkkitSchemaData.nonce;
		var running  = false, stop = false;
		var bar      = document.getElementById('seobulkkit-schema-bar');
		var pEl      = document.getElementById('seobulkkit-schema-ptext');
		var btnStart = document.getElementById('seobulkkit-schema-start');
		var btnAuto  = document.getElementById('seobulkkit-schema-auto');
		var con      = seobulkkitConsole('seobulkkit-schema-console', 'seobulkkit-schema-elapsed');

		var STATUS_MAP = { skip: 'skipped', notfound: 'not_found', added: 'updated', replaced: 'replaced', error: 'not_found' };

		function appendLog(entries){
			if(!entries||!entries.length) return;
			con.log(entries.map(function(e){
				return { url: e.url || '', status: STATUS_MAP[e.status] || e.status, msg: e.label || '' };
			}));
		}

		function updateUI(d){
			bar.style.width = d.pct + '%';
			var nf = d.not_found ? d.not_found.length : 0;
			pEl.innerHTML = '<strong>Progress:</strong> '+d.offset+' / '+d.total+' rows ('+d.pct+'%) &mdash; Updated: '+d.updated+' &mdash; Skipped: '+d.skipped+' &mdash; Not matched: '+nf;
			if(d.log) appendLog(d.log);
		}

		function setRunning(on){
			btnStart.disabled = on;
			btnAuto.disabled  = on;
			if(on){
				btnStart.textContent = 'Running…';
				btnAuto.textContent  = 'Running…';
			} else {
				btnStart.textContent = btnStart.getAttribute('data-label') || 'Start';
				btnAuto.textContent  = 'Auto-Run';
			}
		}
		btnStart.setAttribute('data-label', btnStart.textContent);

		function runBatch(loop){
			if(stop){running=false;setRunning(false);return;}
			var fd=new FormData();
			fd.append('action',action);fd.append('nonce',nonce);
			fetch(ajaxUrl,{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(r){
				if(r.success){
					updateUI(r.data);
					if(r.data.done){running=false;setRunning(false);con.done('Done.');}
					else if(loop){runBatch(true);}
					else{running=false;setRunning(false);}
				} else {
					appendLog([{status:'error',label:'Server error — check your error log.'}]);
					running=false;setRunning(false);
				}
			}).catch(function(err){
				appendLog([{status:'error',label:'Network error: '+err}]);
				running=false;setRunning(false);
			});
		}

		btnStart.addEventListener('click',function(e){
			e.preventDefault();if(running)return;stop=false;running=true;setRunning(true);
			document.getElementById('seobulkkit-schema-pause').disabled=false;
			runBatch(false);
		});
		btnAuto.addEventListener('click',function(e){
			e.preventDefault();if(running)return;stop=false;running=true;setRunning(true);
			document.getElementById('seobulkkit-schema-pause').disabled=false;
			runBatch(true);
		});
		document.getElementById('seobulkkit-schema-pause').addEventListener('click',function(e){
			e.preventDefault();stop=true;this.disabled=true;setRunning(false);
		});
	}());
JS;
	wp_add_inline_script( 'seobulkkit-schema-batch', $seobulkkit_schema_inline_js );
	?>
	<?php endif;
}

/* ===================== TAB 5 (renumbered): PERFORMANCE ===================== */

define( 'SEOBULKKIT_PERF_OPTION_KEY', 'seobulkkit_perf_settings' );

/* ============================================================
 * SETTINGS HELPER
 * ============================================================ */
function seobulkkit_perf_get_settings() {
	$defaults = array(
		'defer_js'       => false,
		'defer_exclude'  => 'jquery,jquery-core',
		'minify_css'     => false,
		'minify_js'      => false,
		'minify_exclude' => '',
	);
	return wp_parse_args( get_option( SEOBULKKIT_PERF_OPTION_KEY, array() ), $defaults );
}

/* ============================================================
 * FRONT-END FILTERS (activated only when settings are on)
 * ============================================================ */
add_action( 'wp', function () {
	if ( is_admin() ) {
		return;
	}
	$s = seobulkkit_perf_get_settings();

	if ( ! empty( $s['defer_js'] ) ) {
		$exclude_raw = isset( $s['defer_exclude'] ) ? $s['defer_exclude'] : '';
		$excludes    = array_filter( array_map( 'trim', explode( ',', $exclude_raw ) ) );

		add_filter( 'script_loader_tag', function ( $tag, $handle, $src ) use ( $excludes ) {
			// Skip if already deferred or async (match whole attribute word, not URL substrings).
			if ( preg_match( '/\bdefer\b/', $tag ) || preg_match( '/\basync\b/', $tag ) ) {
				return $tag;
			}
			foreach ( $excludes as $ex ) {
				if ( $ex !== '' && ( $handle === $ex || stripos( $src, $ex ) !== false ) ) {
					return $tag;
				}
			}
			return str_replace( '<script ', '<script defer ', $tag );
		}, 100, 3 );
	}

	if ( ! empty( $s['minify_css'] ) ) {
		add_filter( 'style_loader_src', 'seobulkkit_perf_minify_style_src', 100, 2 );
	}
	if ( ! empty( $s['minify_js'] ) ) {
		add_filter( 'script_loader_src', 'seobulkkit_perf_minify_script_src', 100, 2 );
	}
} );

/* ============================================================
 * .HTACCESS RULE GENERATORS
 * ============================================================ */
function seobulkkit_perf_htaccess_cache_rules() {
	return <<<'RULES'
# BEGIN Digigyan SEO Toolkit - Browser Caching
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css                    "access plus 1 year"
    ExpiresByType application/javascript      "access plus 1 year"
    ExpiresByType text/javascript             "access plus 1 year"
    ExpiresByType image/jpeg                  "access plus 1 year"
    ExpiresByType image/png                   "access plus 1 year"
    ExpiresByType image/gif                   "access plus 1 year"
    ExpiresByType image/webp                  "access plus 1 year"
    ExpiresByType image/svg+xml               "access plus 1 year"
    ExpiresByType image/x-icon                "access plus 1 year"
    ExpiresByType application/pdf             "access plus 1 month"
    ExpiresByType font/woff                   "access plus 1 year"
    ExpiresByType font/woff2                  "access plus 1 year"
    ExpiresByType application/font-woff       "access plus 1 year"
    ExpiresByType application/font-woff2      "access plus 1 year"
    ExpiresByType text/html                   "access plus 0 seconds"
</IfModule>
<IfModule mod_headers.c>
    <FilesMatch "\.(css|js)$">
        Header set Cache-Control "public, max-age=31536000, immutable"
    </FilesMatch>
    <FilesMatch "\.(jpg|jpeg|png|gif|webp|svg|ico|woff|woff2)$">
        Header set Cache-Control "public, max-age=31536000, immutable"
    </FilesMatch>
</IfModule>
# END Digigyan SEO Toolkit - Browser Caching
RULES;
}

function seobulkkit_perf_htaccess_gzip_rules() {
	return <<<'RULES'
# BEGIN Digigyan SEO Toolkit - GZIP Compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE text/javascript
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
    AddOutputFilterByType DEFLATE application/json
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE image/svg+xml
    AddOutputFilterByType DEFLATE font/woff
    AddOutputFilterByType DEFLATE font/woff2
    AddOutputFilterByType DEFLATE application/font-woff
    AddOutputFilterByType DEFLATE application/font-woff2
    # Compress HTML sent with a gzip-compatible user agent.
    BrowserMatch ^Mozilla/4 gzip-only-text/html
    BrowserMatch ^Mozilla/4\.0[678] no-gzip
    BrowserMatch \bMSIE !no-gzip !gzip-only-text/html
    <IfModule mod_headers.c>
        Header append Vary User-Agent env=!dont-vary
    </IfModule>
</IfModule>
# END Digigyan SEO Toolkit - GZIP Compression
RULES;
}

function seobulkkit_perf_nginx_reference() {
	return <<<'SNIPPET'
# Nginx reference (add inside your server {} block)
gzip on;
gzip_types text/css application/javascript application/json image/svg+xml text/plain font/woff font/woff2;
gzip_min_length 256;
gzip_comp_level 6;
gzip_vary on;

location ~* \.(css|js|jpg|jpeg|png|gif|webp|svg|ico|woff|woff2|pdf)$ {
    expires 1y;
    add_header Cache-Control "public, max-age=31536000, immutable";
    access_log off;
}
SNIPPET;
}

/* ============================================================
 * MINIFICATION HELPERS
 * ============================================================ */
function seobulkkit_perf_min_cache_dir() {
	return WP_CONTENT_DIR . '/cache/seobulkkit-min/';
}

function seobulkkit_perf_min_cache_url() {
	return content_url( '/cache/seobulkkit-min/' );
}

function seobulkkit_perf_url_to_path( $src ) {
	$src         = explode( '?', (string) $src, 2 )[0]; // strip query string
	$src         = explode( '#', $src, 2 )[0];           // strip fragment
	$content_url = rtrim( content_url(), '/' );
	$site_url    = rtrim( site_url(), '/' );
	$content_dir = rtrim( WP_CONTENT_DIR, '/\\' );
	$abspath     = rtrim( ABSPATH, '/\\' );
	if ( $content_url !== '' && strpos( $src, $content_url ) === 0 ) {
		return $content_dir . str_replace( '/', DIRECTORY_SEPARATOR, substr( $src, strlen( $content_url ) ) );
	}
	if ( $site_url !== '' && strpos( $src, $site_url ) === 0 ) {
		return $abspath . str_replace( '/', DIRECTORY_SEPARATOR, substr( $src, strlen( $site_url ) ) );
	}
	return false;
}

function seobulkkit_perf_minify_css( $css ) {
	// Remove block comments; preserve /*! license comments.
	$css = preg_replace( '!/\*(?!\!)(.*?)\*/!s', '', $css );
	// Normalize line endings and tabs.
	$css = str_replace( array( "\r\n", "\r", "\t" ), array( "\n", "\n", ' ' ), $css );
	// Remove whitespace around structural characters.
	$css = preg_replace( '/[ ]*\{\s*/', '{', $css );
	$css = preg_replace( '/\s*\}[ ]*/', '}', $css );
	$css = preg_replace( '/[ ]*;[ ]*/', ';', $css );
	$css = preg_replace( '/[ ]*,[ ]*/', ',', $css );
	// Compress multiple spaces to single.
	$css = preg_replace( '/ {2,}/', ' ', $css );
	// Remove all newlines.
	$css = preg_replace( "/\n+/", '', $css );
	// Remove trailing semicolons before closing brace.
	$css = str_replace( ';}', '}', $css );
	return trim( $css );
}

function seobulkkit_perf_minify_js( $js ) {
	// Remove block comments; preserve /*! license comments.
	$js = preg_replace( '!/\*(?!\!)(.*?)\*/!s', '', $js );
	// Normalize line endings.
	$js = str_replace( array( "\r\n", "\r" ), "\n", $js );
	// Collapse runs of blank lines (keep newlines -- never merge lines, for ASI safety).
	$js = preg_replace( '/\n{3,}/', "\n\n", $js );
	// Compress horizontal whitespace.
	$js = preg_replace( '/[ \t]+/', ' ', $js );
	// Remove leading and trailing whitespace per line.
	$js = preg_replace( '/\n[ \t]+/', "\n", $js );
	$js = preg_replace( '/[ \t]+\n/', "\n", $js );
	return trim( $js );
}

function seobulkkit_perf_get_minified_url( $file_path, $type ) {
	$cache_dir = seobulkkit_perf_min_cache_dir();
	$cache_url = seobulkkit_perf_min_cache_url();

	if ( ! is_dir( $cache_dir ) ) {
		wp_mkdir_p( $cache_dir );
		// Prevent directory listing.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		@file_put_contents( $cache_dir . 'index.php', '<?php // Silence is golden.' ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
	}
	if ( ! is_dir( $cache_dir ) || ! wp_is_writable( $cache_dir ) ) {
		return false;
	}

	$mtime = @filemtime( $file_path ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
	if ( false === $mtime ) {
		return false;
	}

	$hash       = md5( $file_path . $mtime );
	$cache_file = $cache_dir . $hash . '.min.' . $type;
	$cache_link = $cache_url . $hash . '.min.' . $type;

	if ( ! file_exists( $cache_file ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$content = @file_get_contents( $file_path ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
		if ( false === $content || '' === $content ) {
			return false;
		}
		try {
			$minified = ( 'css' === $type )
				? seobulkkit_perf_minify_css( $content )
				: seobulkkit_perf_minify_js( $content );
		} catch ( Exception $e ) {
			return false; // fall back to original on any error
		}
		if ( strlen( $minified ) >= strlen( $content ) ) {
			return false; // already optimal, serve original
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === @file_put_contents( $cache_file, $minified ) ) { // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
			return false;
		}
	}

	return $cache_link;
}

function seobulkkit_perf_minify_style_src( $src, $handle ) {
	$s           = seobulkkit_perf_get_settings();
	$content_url = rtrim( content_url(), '/' );
	$site_url    = rtrim( site_url(), '/' );

	// Skip excluded handles / URL keywords.
	if ( ! empty( $s['minify_exclude'] ) ) {
		foreach ( array_filter( array_map( 'trim', explode( ',', $s['minify_exclude'] ) ) ) as $ex ) {
			if ( $ex !== '' && ( $handle === $ex || stripos( $src, $ex ) !== false ) ) {
				return $src;
			}
		}
	}
	// Skip external URLs (not on this site).
	if ( strpos( $src, $content_url ) !== 0 && strpos( $src, $site_url ) !== 0 ) {
		return $src;
	}
	// Skip already-minified files.
	if ( substr( explode( '?', $src, 2 )[0], -8 ) === '.min.css' ) {
		return $src;
	}
	$file_path = seobulkkit_perf_url_to_path( $src );
	if ( ! $file_path || ! file_exists( $file_path ) ) {
		return $src;
	}
	return seobulkkit_perf_get_minified_url( $file_path, 'css' ) ?: $src;
}

function seobulkkit_perf_minify_script_src( $src, $handle ) {
	$s           = seobulkkit_perf_get_settings();
	$content_url = rtrim( content_url(), '/' );
	$site_url    = rtrim( site_url(), '/' );

	// Skip excluded handles / URL keywords.
	if ( ! empty( $s['minify_exclude'] ) ) {
		foreach ( array_filter( array_map( 'trim', explode( ',', $s['minify_exclude'] ) ) ) as $ex ) {
			if ( $ex !== '' && ( $handle === $ex || stripos( $src, $ex ) !== false ) ) {
				return $src;
			}
		}
	}
	// Skip external URLs (not on this site).
	if ( strpos( $src, $content_url ) !== 0 && strpos( $src, $site_url ) !== 0 ) {
		return $src;
	}
	// Skip already-minified files.
	if ( substr( explode( '?', $src, 2 )[0], -7 ) === '.min.js' ) {
		return $src;
	}
	$file_path = seobulkkit_perf_url_to_path( $src );
	if ( ! $file_path || ! file_exists( $file_path ) ) {
		return $src;
	}
	return seobulkkit_perf_get_minified_url( $file_path, 'js' ) ?: $src;
}

/* ============================================================
 * MINIFICATION: CACHE FLUSH (AJAX)
 * ============================================================ */
add_action( 'wp_ajax_seobulkkit_flush_min_cache', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Permission denied.' );
	}
	check_ajax_referer( 'seobulkkit_flush_min_cache', '_nonce' );

	$cache_dir = seobulkkit_perf_min_cache_dir();
	$count     = 0;
	if ( is_dir( $cache_dir ) ) {
		foreach ( (array) glob( $cache_dir . '*.min.*' ) as $f ) {
			if ( is_file( $f ) && @unlink( $f ) ) { // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
				$count++;
			}
		}
	}
	wp_send_json_success( array( 'deleted' => $count ) );
} );

/* ============================================================
 * .HTACCESS WRITE HELPER
 * ============================================================ */
function seobulkkit_perf_apply_htaccess( $block_id, $rules ) {
	if ( ! function_exists( 'insert_with_markers' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}

	$htaccess = ABSPATH . '.htaccess';

	// Only write to an existing .htaccess; never create one on servers that don't use it.
	if ( ! file_exists( $htaccess ) ) {
		return new WP_Error( 'no_htaccess', 'No .htaccess file was found in the site root. Browser caching and GZIP rules only apply on Apache/LiteSpeed servers that use .htaccess.' );
	}
	if ( ! wp_is_writable( $htaccess ) ) {
		return new WP_Error( 'not_writable', 'The .htaccess file is not writable. Please update its permissions and try again.' );
	}

	// The rule generators wrap the block in their own BEGIN/END markers (used for the
	// copy-paste view). insert_with_markers() adds its own, so pass only the inner
	// directives here to avoid doubled markers.
	$marker = 'Digigyan SEO Toolkit - ' . $block_id;
	$inner  = preg_replace( '/^\s*#\s*(?:BEGIN|END)\s+Digigyan SEO Toolkit.*$/m', '', $rules );
	$lines  = explode( "\n", trim( (string) $inner, "\r\n" ) );

	if ( ! insert_with_markers( $htaccess, $marker, $lines ) ) {
		return new WP_Error( 'write_failed', 'Could not write the rules to .htaccess.' );
	}
	return true;
}

function seobulkkit_perf_remove_htaccess( $block_id ) {
	$htaccess = ABSPATH . '.htaccess';
	if ( ! file_exists( $htaccess ) || ! wp_is_writable( $htaccess ) ) {
		return;
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$content = file_get_contents( $htaccess );
	$begin   = '# BEGIN Digigyan SEO Toolkit - ' . $block_id;
	$end     = '# END Digigyan SEO Toolkit - ' . $block_id;
	$pattern = '/' . preg_quote( $begin, '/' ) . '[\s\S]*?' . preg_quote( $end, '/' ) . '\n?/';
	$content = preg_replace( $pattern, '', $content );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, PluginCheck.CodeAnalysis.WriteFile.ABSPATHDetected -- writing to .htaccess at ABSPATH is intentional; wp_upload_dir() is not applicable here.
	file_put_contents( $htaccess, $content );
}

/* ============================================================
 * ADMIN SAVE HANDLER
 * ============================================================ */
add_action( 'admin_post_seobulkkit_perf_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_perf_save', 'seobulkkit_perf_nonce' );

	$new = array(
		'defer_js'       => ! empty( $_POST['defer_js'] ),
		'defer_exclude'  => isset( $_POST['defer_exclude'] ) ? sanitize_text_field( wp_unslash( $_POST['defer_exclude'] ) ) : 'jquery,jquery-core',
		'minify_css'     => ! empty( $_POST['minify_css'] ),
		'minify_js'      => ! empty( $_POST['minify_js'] ),
		'minify_exclude' => isset( $_POST['minify_exclude'] ) ? sanitize_text_field( wp_unslash( $_POST['minify_exclude'] ) ) : '',
	);
	update_option( SEOBULKKIT_PERF_OPTION_KEY, $new );

	// Handle .htaccess toggles, collecting any write errors to report back to the user.
	$errors      = array();
	$apply_cache = ! empty( $_POST['apply_cache_rules'] );
	$apply_gzip  = ! empty( $_POST['apply_gzip_rules'] );

	if ( $apply_cache ) {
		$r = seobulkkit_perf_apply_htaccess( 'Browser Caching', seobulkkit_perf_htaccess_cache_rules() );
		if ( is_wp_error( $r ) ) {
			$errors[] = 'Browser caching: ' . $r->get_error_message();
		}
	} else {
		seobulkkit_perf_remove_htaccess( 'Browser Caching' );
	}

	if ( $apply_gzip ) {
		$r = seobulkkit_perf_apply_htaccess( 'GZIP Compression', seobulkkit_perf_htaccess_gzip_rules() );
		if ( is_wp_error( $r ) ) {
			$errors[] = 'GZIP compression: ' . $r->get_error_message();
		}
	} else {
		seobulkkit_perf_remove_htaccess( 'GZIP Compression' );
	}

	if ( ! empty( $errors ) ) {
		set_transient( 'seobulkkit_perf_htaccess_errors', $errors, MINUTE_IN_SECONDS );
	}

	wp_safe_redirect( admin_url( 'admin.php?page=bulkseokit-tools&tab=perf&saved=1' . ( ! empty( $errors ) ? '&htaccess_error=1' : '' ) ) );
	exit;
} );

/* ============================================================
 * DETECT WHAT'S ALREADY IN .HTACCESS
 * ============================================================ */
function seobulkkit_perf_htaccess_has( $block_id ) {
	$htaccess = ABSPATH . '.htaccess';
	if ( ! file_exists( $htaccess ) ) {
		return false;
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$content = file_get_contents( $htaccess );
	return strpos( $content, '# BEGIN Digigyan SEO Toolkit - ' . $block_id ) !== false;
}

/* ============================================================
 * ADMIN PAGE RENDER
 * ============================================================ */
function seobulkkit_perf_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$s         = seobulkkit_perf_get_settings();
	$has_cache = seobulkkit_perf_htaccess_has( 'Browser Caching' );
	$has_gzip  = seobulkkit_perf_htaccess_has( 'GZIP Compression' );

	// Notices.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['saved'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>Performance settings saved.</p></div>';
	}
	$htaccess_errors = get_transient( 'seobulkkit_perf_htaccess_errors' );
	if ( ! empty( $htaccess_errors ) ) {
		delete_transient( 'seobulkkit_perf_htaccess_errors' );
		echo '<div class="notice notice-error"><p><strong>Some .htaccess rules could not be applied:</strong></p><ul style="list-style:disc;margin:6px 0 6px 22px;">';
		foreach ( (array) $htaccess_errors as $err ) {
			echo '<li>' . esc_html( $err ) . '</li>';
		}
		echo '</ul></div>';
	}
	$cache_rules = seobulkkit_perf_htaccess_cache_rules();
	$gzip_rules  = seobulkkit_perf_htaccess_gzip_rules();
	$nginx_ref   = seobulkkit_perf_nginx_reference();
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="seobulkkit_perf_save">
		<?php wp_nonce_field( 'seobulkkit_perf_save', 'seobulkkit_perf_nonce' ); ?>

		<!-- JS DEFER -->
		<div style="background:#fff;border:1px solid #ccd0d4;padding:18px 22px;margin:0 0 16px;border-radius:4px;max-width:900px;">
			<h2 style="margin-top:0;">Defer Non-Critical JavaScript</h2>
			<p style="color:#666;margin-top:0;">Adds a <code>defer</code> attribute to <code>&lt;script&gt;</code> tags so JavaScript loads after HTML parsing, improving page speed scores. Scripts that already have <code>defer</code> or <code>async</code> are left as-is.</p>

			<label style="display:block;margin-bottom:12px;">
				<input type="checkbox" name="defer_js" value="1" <?php checked( $s['defer_js'] ); ?>>
				<strong>Defer non-critical JS</strong>
			</label>

			<label style="display:block;">
				<strong>Exclude scripts</strong> (comma-separated handle names or URL keywords &mdash; these will NOT be deferred):
				<br>
				<input type="text" name="defer_exclude" value="<?php echo esc_attr( $s['defer_exclude'] ); ?>" style="width:100%;max-width:600px;margin-top:6px;" placeholder="jquery,jquery-core,wc-cart">
				<br><span style="color:#888;font-size:12px;">Common examples: <code>jquery</code>, <code>jquery-core</code>, <code>woocommerce</code>. Use the script handle (shown in page source as the <code>id</code> attribute minus the <code>-js</code> suffix) or any unique substring of the URL.</span>
			</label>
		</div>

		<!-- BROWSER CACHING -->
		<div style="background:#fff;border:1px solid #ccd0d4;padding:18px 22px;margin:0 0 16px;border-radius:4px;max-width:900px;">
			<h2 style="margin-top:0;">Browser Caching &mdash; Apache .htaccess Rules</h2>
			<p style="color:#666;margin-top:0;">These rules tell browsers to cache CSS, JS, images, and fonts locally for up to one year, eliminating <em>CSS not cached</em> and <em>JS not cached</em> audit warnings. They work on Apache with <code>mod_expires</code> and <code>mod_headers</code>.</p>

			<label style="display:block;margin-bottom:14px;">
				<input type="checkbox" name="apply_cache_rules" value="1" <?php checked( $has_cache ); ?>>
				<strong>Apply browser caching rules to <code>.htaccess</code></strong>
				<?php if ( $has_cache ) : ?>
					<span style="color:#46b450;margin-left:8px;">&#10003; Currently active</span>
				<?php endif; ?>
			</label>

			<p style="margin:0 0 6px;font-weight:600;">Preview / copy the rules:</p>
			<textarea readonly rows="22" style="width:100%;font-family:monospace;font-size:12px;background:#f6f7f7;"><?php echo esc_textarea( $cache_rules ); ?></textarea>
		</div>

		<!-- GZIP COMPRESSION -->
		<div style="background:#fff;border:1px solid #ccd0d4;padding:18px 22px;margin:0 0 16px;border-radius:4px;max-width:900px;">
			<h2 style="margin-top:0;">GZIP Compression &mdash; Apache .htaccess Rules</h2>
			<p style="color:#666;margin-top:0;">Enables server-side compression for HTML, CSS, JS, and fonts, fixing <em>JavaScript not compressed</em> and <em>CSS not compressed</em> audit warnings. Requires Apache <code>mod_deflate</code>.</p>

			<label style="display:block;margin-bottom:14px;">
				<input type="checkbox" name="apply_gzip_rules" value="1" <?php checked( $has_gzip ); ?>>
				<strong>Apply GZIP compression rules to <code>.htaccess</code></strong>
				<?php if ( $has_gzip ) : ?>
					<span style="color:#46b450;margin-left:8px;">&#10003; Currently active</span>
				<?php endif; ?>
			</label>

			<p style="margin:0 0 6px;font-weight:600;">Preview / copy the rules:</p>
			<textarea readonly rows="18" style="width:100%;font-family:monospace;font-size:12px;background:#f6f7f7;"><?php echo esc_textarea( $gzip_rules ); ?></textarea>
		</div>

		<!-- NGINX REFERENCE -->
		<div style="background:#fff;border:1px solid #ccd0d4;padding:18px 22px;margin:0 0 16px;border-radius:4px;max-width:900px;">
			<h2 style="margin-top:0;">Nginx Reference (read-only)</h2>
			<p style="color:#666;margin-top:0;">If your server uses Nginx, add the equivalent directives to your <code>server {}</code> block. This plugin cannot modify Nginx config directly &mdash; share this snippet with your host or system administrator.</p>
			<textarea readonly rows="14" style="width:100%;font-family:monospace;font-size:12px;background:#f6f7f7;"><?php echo esc_textarea( $nginx_ref ); ?></textarea>
		</div>

		<!-- CSS MINIFICATION -->
		<div style="background:#fff;border:1px solid #ccd0d4;padding:18px 22px;margin:0 0 16px;border-radius:4px;max-width:900px;">
			<h2 style="margin-top:0;">CSS Minification</h2>
			<p style="color:#666;margin-top:0;">Minifies CSS files from this site on first request and serves a cached minified copy. Fixes <em>CSS not minified</em> audit warnings. External stylesheets and already-minified <code>.min.css</code> files are skipped automatically. If a file cannot be minified (or minification would not reduce its size), the original is served.</p>

			<label style="display:block;margin-bottom:12px;">
				<input type="checkbox" name="minify_css" value="1" <?php checked( $s['minify_css'] ); ?>>
				<strong>Minify CSS files</strong>
			</label>
		</div>

		<!-- JS MINIFICATION -->
		<div style="background:#fff;border:1px solid #ccd0d4;padding:18px 22px;margin:0 0 16px;border-radius:4px;max-width:900px;">
			<h2 style="margin-top:0;">JavaScript Minification</h2>
			<p style="color:#666;margin-top:0;">Minifies JavaScript files from this site on first request and serves a cached minified copy. Fixes <em>JavaScript not minified</em> audit warnings. External scripts and already-minified <code>.min.js</code> files are skipped. Single-line <code>//</code> comments and variable names are left untouched so no JS logic is broken.</p>

			<label style="display:block;margin-bottom:12px;">
				<input type="checkbox" name="minify_js" value="1" <?php checked( $s['minify_js'] ); ?>>
				<strong>Minify JS files</strong>
			</label>
		</div>

		<!-- EXCLUSIONS + CACHE FLUSH -->
		<div style="background:#fff;border:1px solid #ccd0d4;padding:18px 22px;margin:0 0 16px;border-radius:4px;max-width:900px;">
			<h2 style="margin-top:0;">Minification Exclusions &amp; Cache</h2>
			<label style="display:block;margin-bottom:14px;">
				<strong>Exclude files from minification</strong> (comma-separated handle names or URL keywords &mdash; applies to both CSS and JS):
				<br>
				<input type="text" name="minify_exclude" value="<?php echo esc_attr( $s['minify_exclude'] ); ?>" style="width:100%;max-width:600px;margin-top:6px;" placeholder="elementor-frontend,woocommerce,my-script">
				<br><span style="color:#888;font-size:12px;">Use the script/style handle (e.g. <code>elementor-frontend</code>) or any unique URL substring. Files that match will always be served in their original form.</span>
			</label>

			<p style="margin:0 0 8px;">Minified copies are cached in <code>wp-content/cache/seobulkkit-min/</code>. Flush the cache after updating your theme or plugins to pick up new file contents.</p>
			<button type="button" id="seobulkkit-flush-min-cache" class="button"
				data-nonce="<?php echo esc_attr( wp_create_nonce( 'seobulkkit_flush_min_cache' ) ); ?>">
				Flush Minification Cache
			</button>
			<span id="seobulkkit-flush-min-status" style="margin-left:10px;color:#46b450;display:none;"></span>
		</div>

		<script>
		document.addEventListener( 'DOMContentLoaded', function () {
			var btn = document.getElementById( 'seobulkkit-flush-min-cache' );
			if ( ! btn ) { return; }
			btn.addEventListener( 'click', function () {
				btn.disabled    = true;
				btn.textContent = 'Flushing…';
				var status = document.getElementById( 'seobulkkit-flush-min-status' );
				var fd     = new FormData();
				fd.append( 'action', 'seobulkkit_flush_min_cache' );
				fd.append( '_nonce', btn.dataset.nonce );
				fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( data ) {
						btn.disabled    = false;
						btn.textContent = 'Flush Minification Cache';
						if ( data.success ) {
							status.textContent  = data.data.deleted + ' cached file(s) deleted.';
							status.style.display = 'inline';
							setTimeout( function () { status.style.display = 'none'; }, 4000 );
						}
					} )
					.catch( function () {
						btn.disabled    = false;
						btn.textContent = 'Flush Minification Cache';
					} );
			} );
		} );
		</script>

		<p>
			<button type="submit" class="button button-primary" style="font-size:14px;padding:6px 20px;">Save Performance Settings</button>
		</p>
	</form>
	<?php
}

/* ===================== TAB 6: H1 FIXER ===================== */

define( 'SEOBULKKIT_H1_OPTION_KEY',   'seobulkkit_h1_import_job' );
define( 'SEOBULKKIT_H1_AJAX_ACTION',  'seobulkkit_h1_process_batch' );
define( 'SEOBULKKIT_H1_DEFAULT_BATCH', 5 );

/* ============================================================
 * HEADING TAG HELPERS
 * ============================================================ */

/**
 * Convert every H1 except the first one to $target_tag ('h2' or 'p').
 * All existing attributes (class, style, id, data-*) are preserved so the
 * visual size and format stay identical.
 * For h2 conversion, the CSS class `sbk-h1-visual` is also added so any
 * theme rule that sets a smaller font-size on h2 can be overridden with one
 * site-wide CSS rule: h2.sbk-h1-visual { font-size: [your H1 size]; }
 * Returns array( 'content' => string, 'changed' => int ).
 */
function seobulkkit_h1_fix_multiple( $html, $target_tag = 'h2', $h1_text = '' ) {
	$target_tag = ( $target_tag === 'p' ) ? 'p' : 'h2';
	$found      = 0;
	$changed    = 0;
	$needle     = $h1_text !== '' ? strtolower( trim( html_entity_decode( $h1_text, ENT_QUOTES, 'UTF-8' ) ) ) : '';
	$result     = preg_replace_callback(
		'/<h1(\b[^>]*)>([\s\S]*?)<\/h1>/i',
		function ( $m ) use ( &$found, &$changed, $target_tag, $needle ) {
			$found++;
			// When a specific H1 text is given, convert only the matching H1.
			if ( $needle !== '' ) {
				$inner = strtolower( trim( html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES, 'UTF-8' ) ) );
				if ( $inner !== $needle ) {
					return $m[0]; // not the target heading — leave unchanged
				}
			} else {
				// No text given: keep the first H1, convert the rest.
				if ( $found === 1 ) {
					return $m[0];
				}
			}
			$changed++;
			$attrs = $m[1];
			if ( $target_tag === 'h2' ) {
				if ( preg_match( '/\bclass=["\']([^"\']*)["\']/', $attrs ) ) {
					$attrs = preg_replace( '/(\bclass=["\'])([^"\']*)(["\'])/', '$1$2 sbk-h1-visual$3', $attrs, 1 );
				} else {
					$attrs .= ' class="sbk-h1-visual"';
				}
			}
			return '<' . $target_tag . $attrs . '>' . $m[2] . '</' . $target_tag . '>';
		},
		$html
	);
	return array( 'content' => $result, 'changed' => $changed );
}

/**
 * Convert all H1 tags to <p> tags, preserving every existing attribute
 * (class, style, id, data-*) so the text looks identical on the front end.
 * Returns array( 'content' => string, 'changed' => int ).
 */
function seobulkkit_h1_convert_to_p( $html ) {
	$changed = 0;
	$result  = preg_replace_callback(
		'/<h1(\b[^>]*)>([\s\S]*?)<\/h1>/i',
		function ( $m ) use ( &$changed ) {
			$changed++;
			// Preserve every attribute so font, colour, class all stay the same.
			return '<p' . $m[1] . '>' . $m[2] . '</p>';
		},
		$html
	);
	return array( 'content' => $result, 'changed' => $changed );
}

/**
 * Prepend a new H1 tag at the very start of the content string.
 */
function seobulkkit_h1_add( $html, $h1_text ) {
	$h1_text = wp_kses( $h1_text, array() ); // strip tags, keep text only
	if ( $h1_text === '' ) {
		return array( 'content' => $html, 'changed' => 0 );
	}
	return array(
		'content' => '<h1>' . esc_html( $h1_text ) . '</h1>' . "\n" . $html,
		'changed' => 1,
	);
}

/**
 * Find the first occurrence of $find_text (falling back to $h1_text when
 * $find_text is empty) inside an H2–H6 or <p> and promote that element to
 * H1, replacing its inner text with $h1_text.
 */
function seobulkkit_h1_promote( $html, $h1_text, $find_text = '' ) {
	if ( $h1_text === '' ) {
		return array( 'content' => $html, 'changed' => 0 );
	}
	$search  = ( $find_text !== '' ) ? $find_text : $h1_text;
	$new_text = esc_html( $h1_text );
	$changed  = 0;
	$escaped  = preg_quote( $search, '/' );

	// Try H2–H6 first.
	$result = preg_replace_callback(
		'/<h[2-6](\b[^>]*)>(\s*' . $escaped . '\s*)<\/h[2-6]>/i',
		function ( $m ) use ( &$changed, $new_text ) {
			if ( $changed === 0 ) {
				$changed++;
				return '<h1' . $m[1] . '>' . $new_text . '</h1>';
			}
			return $m[0];
		},
		$html
	);
	if ( $changed ) {
		return array( 'content' => $result, 'changed' => $changed );
	}
	// Fallback: plain <p> node.
	$result2 = preg_replace_callback(
		'/<p(\b[^>]*)>(\s*' . $escaped . '\s*)<\/p>/i',
		function ( $m ) use ( &$changed, $new_text ) {
			if ( $changed === 0 ) {
				$changed++;
				return '<h1>' . $new_text . '</h1>';
			}
			return $m[0];
		},
		$html,
		1
	);
	return array( 'content' => $result2, 'changed' => $changed );
}

/**
 * Rename the existing H1 tag(s). If $find_text is provided, only the first
 * H1 whose inner text contains $find_text is updated; otherwise the first H1
 * found is updated regardless of its current content.
 */
function seobulkkit_h1_rename( $html, $h1_text, $find_text = '' ) {
	if ( $h1_text === '' ) {
		return array( 'content' => $html, 'changed' => 0 );
	}
	$new_text = esc_html( $h1_text );
	$changed  = 0;
	$result   = preg_replace_callback(
		'/<h1(\b[^>]*)>([\s\S]*?)<\/h1>/i',
		function ( $m ) use ( &$changed, $new_text, $find_text ) {
			if ( $changed > 0 ) {
				return $m[0];
			}
			if ( $find_text !== '' && stripos( wp_strip_all_tags( $m[2] ), $find_text ) === false ) {
				return $m[0];
			}
			$changed++;
			return '<h1' . $m[1] . '>' . $new_text . '</h1>';
		},
		$html
	);
	return array( 'content' => $result, 'changed' => $changed );
}

/* ============================================================
 * ELEMENTOR JSON WALKER — same pattern as Alt Text tab
 * ============================================================ */
function seobulkkit_h1_walk_elementor( &$elements, $action, $h1_text, &$changed ) {
	if ( ! is_array( $elements ) ) {
		return;
	}
	foreach ( $elements as &$el ) {
		// Elementor heading widget.
		if ( isset( $el['widgetType'] ) && $el['widgetType'] === 'heading' ) {
			$tag = isset( $el['settings']['header_size'] ) ? strtolower( $el['settings']['header_size'] ) : '';

			if ( $action === 'fix-multiple' ) {
				static $first_h1_seen = false;
				if ( $tag === 'h1' ) {
					if ( ! $first_h1_seen ) {
						$first_h1_seen = true;
					} else {
						$el['settings']['header_size'] = 'h2';
						$changed++;
					}
				}
			} elseif ( $action === 'promote-to-h1' && $h1_text !== '' ) {
				$widget_text = isset( $el['settings']['title'] ) ? wp_strip_all_tags( $el['settings']['title'] ) : '';
				if ( $tag !== 'h1' && stripos( $widget_text, $h1_text ) !== false ) {
					$el['settings']['header_size'] = 'h1';
					$changed++;
				}
			}
		}

		// Recurse into inner elements / columns / sections.
		if ( ! empty( $el['elements'] ) ) {
			seobulkkit_h1_walk_elementor( $el['elements'], $action, $h1_text, $changed );
		}
	}
	unset( $el );
}

/**
 * Apply an H1 action to a post's _elementor_data meta.
 * Returns number of changes made.
 */
function seobulkkit_h1_update_elementor( $post_id, $action, $h1_text, $target_tag = 'h2', $find_text = '' ) {
	$raw = get_post_meta( $post_id, '_elementor_data', true );
	if ( ! $raw ) {
		return 0;
	}
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		return 0;
	}

	$changed = 0;
	seobulkkit_h1_walk_elementor_stateless( $data, $action, $h1_text, $changed, false, $target_tag, $find_text );

	if ( $changed > 0 ) {
		$json = wp_json_encode( $data );
		update_post_meta( $post_id, '_elementor_data', wp_slash( $json ) );
		// Flush Elementor's own CSS cache for this post.
		if ( class_exists( '\Elementor\Plugin' ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		update_post_meta( $post_id, '_elementor_css', '' );
	}
	return $changed;
}

function seobulkkit_h1_walk_elementor_stateless( &$elements, $action, $h1_text, &$changed, &$first_h1_seen = false, $target_tag = 'h2', $find_text = '' ) {
	if ( ! is_array( $elements ) ) {
		return;
	}
	foreach ( $elements as &$el ) {
		if ( isset( $el['widgetType'] ) && $el['widgetType'] === 'heading' ) {
			$tag = isset( $el['settings']['header_size'] ) ? strtolower( $el['settings']['header_size'] ) : '';

			if ( $action === 'fix-multiple' ) {
				if ( $tag === 'h1' ) {
					if ( $h1_text !== '' ) {
						// Specific heading identified by text — match by stripped title.
						$widget_text = isset( $el['settings']['title'] ) ? wp_strip_all_tags( html_entity_decode( $el['settings']['title'], ENT_QUOTES, 'UTF-8' ) ) : '';
						$needle      = html_entity_decode( $h1_text, ENT_QUOTES, 'UTF-8' );
						if ( strtolower( trim( $widget_text ) ) === strtolower( trim( $needle ) ) ) {
							$el['settings']['header_size'] = $target_tag; // 'h2' or 'p'
							if ( $target_tag === 'h2' ) {
								$existing_classes = isset( $el['settings']['_css_classes'] ) ? trim( $el['settings']['_css_classes'] ) : '';
								if ( strpos( $existing_classes, 'sbk-h1-visual' ) === false ) {
									$el['settings']['_css_classes'] = trim( $existing_classes . ' sbk-h1-visual' );
								}
							}
							$changed++;
						}
					} else {
						// No specific text: skip the first H1, convert all subsequent ones.
						if ( ! $first_h1_seen ) {
							$first_h1_seen = true;
						} elseif ( $target_tag === 'h2' ) {
							$el['settings']['header_size'] = 'h2';
							$existing_classes              = isset( $el['settings']['_css_classes'] ) ? trim( $el['settings']['_css_classes'] ) : '';
							if ( strpos( $existing_classes, 'sbk-h1-visual' ) === false ) {
								$el['settings']['_css_classes'] = trim( $existing_classes . ' sbk-h1-visual' );
							}
							$changed++;
						}
						// target_tag === 'p' with no h1_text: caller flags for manual review.
					}
				}
			} elseif ( $action === 'to-paragraph' ) {
				// Elementor heading widgets cannot render as <p>. Skipped — handled by caller.
			} elseif ( $action === 'promote-to-h1' && $h1_text !== '' ) {
				$widget_text = isset( $el['settings']['title'] ) ? wp_strip_all_tags( $el['settings']['title'] ) : '';
				$search      = ( $find_text !== '' ) ? $find_text : $h1_text;
				if ( $tag !== 'h1' && $changed === 0 && stripos( $widget_text, $search ) !== false ) {
					$el['settings']['header_size'] = 'h1';
					$el['settings']['title']       = $h1_text;
					$changed++;
				}
			} elseif ( $action === 'rename-h1' && $h1_text !== '' ) {
				$widget_text = isset( $el['settings']['title'] ) ? wp_strip_all_tags( $el['settings']['title'] ) : '';
				$matches_find = ( $find_text === '' ) || ( stripos( $widget_text, $find_text ) !== false );
				if ( $tag === 'h1' && $changed === 0 && $matches_find ) {
					$el['settings']['title'] = $h1_text;
					$changed++;
				}
			}
		}
		if ( ! empty( $el['elements'] ) ) {
			seobulkkit_h1_walk_elementor_stateless( $el['elements'], $action, $h1_text, $changed, $first_h1_seen, $target_tag, $find_text );
		}
	}
	unset( $el );
}

/* ============================================================
 * APPLY H1 ACTION TO ONE POST (post_content + Elementor)
 * Returns array( 'content_changed' => int, 'elementor_changed' => int )
 * ============================================================ */
function seobulkkit_h1_apply_to_post( $post_id, $action, $h1_text, $target_tag = 'h2', $find_text = '' ) {
	$target_tag = ( $target_tag === 'p' ) ? 'p' : 'h2';

	$post = get_post( $post_id );
	if ( ! $post ) {
		return array( 'content_changed' => 0, 'elementor_changed' => 0, 'elementor_skipped' => false );
	}

	$content         = $post->post_content;
	$content_changed = 0;

	if ( $action === 'fix-multiple' ) {
		$r               = seobulkkit_h1_fix_multiple( $content, $target_tag, $h1_text );
		$content         = $r['content'];
		$content_changed = $r['changed'];
	} elseif ( $action === 'add-h1' ) {
		$r               = seobulkkit_h1_add( $content, $h1_text );
		$content         = $r['content'];
		$content_changed = $r['changed'];
	} elseif ( $action === 'promote-to-h1' ) {
		$r               = seobulkkit_h1_promote( $content, $h1_text, $find_text );
		$content         = $r['content'];
		$content_changed = $r['changed'];
	} elseif ( $action === 'rename-h1' ) {
		$r               = seobulkkit_h1_rename( $content, $h1_text, $find_text );
		$content         = $r['content'];
		$content_changed = $r['changed'];
	} elseif ( $action === 'to-paragraph' ) {
		$r               = seobulkkit_h1_convert_to_p( $content );
		$content         = $r['content'];
		$content_changed = $r['changed'];
	}

	if ( $content_changed > 0 ) {
		wp_update_post( array(
			'ID'           => $post_id,
			'post_content' => $content,
		) );
	}

	// Elementor heading widgets cannot render <p>, so:
	// - fix-multiple with target=p  → Elementor widgets skipped, flagged in report
	// - to-paragraph                → Elementor widgets skipped, flagged in report
	// - fix-multiple with target=h2 → Elementor widgets updated normally
	// - promote-to-h1               → Elementor widgets updated normally
	// - rename-h1                   → Elementor widgets updated normally
	$elementor_changed = 0;
	$elementor_skipped = false;

	$needs_elementor_p = ( $action === 'to-paragraph' ) ||
	                     ( $action === 'fix-multiple' && $target_tag === 'p' && $h1_text === '' );

	if ( $needs_elementor_p ) {
		// Cannot convert Elementor heading widget to <p>. Check if the page has
		// any Elementor H1 heading widgets so we can warn in the report.
		$el_raw = get_post_meta( $post_id, '_elementor_data', true );
		if ( $el_raw && strlen( $el_raw ) > 10 ) {
			// Quick check: does the data actually contain an H1 heading widget?
			if ( strpos( $el_raw, '"header_size":"h1"' ) !== false || strpos( $el_raw, '"header_size": "h1"' ) !== false ) {
				$elementor_skipped = true;
			}
		}
	} elseif ( in_array( $action, array( 'fix-multiple', 'promote-to-h1', 'rename-h1' ), true ) ) {
		$elementor_changed = seobulkkit_h1_update_elementor( $post_id, $action, $h1_text, $target_tag, $find_text );
	}

	return array(
		'content_changed'   => $content_changed,
		'elementor_changed' => $elementor_changed,
		'elementor_skipped' => $elementor_skipped,
	);
}

/* ============================================================
 * UPLOAD HANDLER
 * ============================================================ */
function seobulkkit_h1_handle_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'You do not have permission to do this.';
	}
	if ( ! isset( $_POST['seobulkkit_h1_upload_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_h1_upload_nonce'] ) ), 'seobulkkit_h1_upload' ) ) {
		return 'Security check failed. Please reload and try again.';
	}
	if ( empty( $_FILES['seobulkkit_h1_csv']['tmp_name'] ) ) {
		return 'No file was uploaded.';
	}

	$name = isset( $_FILES['seobulkkit_h1_csv']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_h1_csv']['name'] ) ) : 'import.csv';
	if ( ! preg_match( '/\.(csv|xlsx)$/i', $name ) ) {
		return 'Please upload a .csv or .xlsx file.';
	}

	$upload = seobulkkit_handle_csv_upload( 'seobulkkit_h1_csv' );
	if ( is_wp_error( $upload ) ) {
		return $upload->get_error_message();
	}
	$dest     = $upload['file'];
	$dest_dir = dirname( $dest );

	// Normalize line endings + strip BOM.
	$raw = file_get_contents( $dest ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( $raw !== false ) {
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
		$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
		file_put_contents( $dest, $raw ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	$total      = 0;
	$has_header = false;
	$header_row = array();
	$fh         = fopen( $dest, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( $fh ) {
		$first = fgetcsv( $fh );
		if ( $first !== false ) {
			if ( isset( $first[0] ) ) {
				$first[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $first[0] );
			}
			$cell0 = strtolower( trim( isset( $first[0] ) ? $first[0] : '' ) );
			if ( strpos( $cell0, 'http' ) !== 0 && strpos( $cell0, '/' ) !== 0 ) {
				$has_header = true;
				$header_row = $first;
			} else {
				$total++;
			}
		}
		while ( fgetcsv( $fh ) !== false ) {
			$total++;
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	if ( $total < 1 ) {
		wp_delete_file( $dest );
		return 'The CSV appears to be empty.';
	}

	if ( $has_header && $header_row ) {
		$found = false;
		foreach ( $header_row as $cell ) {
			if ( strpos( strtolower( trim( $cell ) ), 'action' ) !== false ) {
				$found = true;
				break;
			}
		}
		if ( ! $found ) {
			wp_delete_file( $dest );
			return 'There is nothing to update in H1 Fixer — this file has no "Action" column. Please add the correct file or check the sample file.';
		}
	}

	$batch = isset( $_POST['seobulkkit_h1_batch'] ) ? max( 1, (int) $_POST['seobulkkit_h1_batch'] ) : SEOBULKKIT_H1_DEFAULT_BATCH;

	$report = trailingslashit( $dest_dir ) . 'h1-report-' . time() . '.csv';
	$rh     = fopen( $report, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( $rh ) {
		fwrite( $rh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $rh, array( 'Page URL', 'Action', 'H1 Text', 'Post ID', 'Post Title', 'Content Changes', 'Elementor Changes', 'Edit Link', 'Status' ) );
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	update_option( SEOBULKKIT_H1_OPTION_KEY, array(
		'file'       => $dest,
		'report'     => $report,
		'has_header' => $has_header,
		'total'      => $total,
		'offset'     => 0,
		'updated'    => 0,
		'skipped'    => 0,
		'not_found'  => array(),
		'batch'      => $batch,
		'started'    => time(),
		'done'       => false,
	), false );

	return true;
}

/* ============================================================
 * AJAX: PROCESS ONE BATCH
 * ============================================================ */
add_action( 'wp_ajax_' . SEOBULKKIT_H1_AJAX_ACTION, function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'permission' );
	}
	check_ajax_referer( 'seobulkkit_h1_batch', 'nonce' );
	// Elementor JSON decode can be memory-intensive; give this handler extra headroom.
	$cur = (int) ini_get( 'memory_limit' );
	if ( $cur > 0 && $cur < 256 ) {
		@ini_set( 'memory_limit', '256M' ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed, WordPress.PHP.NoSilencedErrors.Discouraged
	}

	$job = get_option( SEOBULKKIT_H1_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) ) {
		wp_send_json_error( 'no-job' );
	}
	if ( ! empty( $job['done'] ) ) {
		wp_send_json_success( seobulkkit_h1_progress_payload( $job ) );
	}

	$batch_size  = max( 1, (int) $job['batch'] );
	$start_index = (int) $job['offset'];
	$skip_header = ! empty( $job['has_header'] );

	$fh = fopen( $job['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $fh ) {
		wp_send_json_error( 'open-fail' );
	}
	if ( $skip_header ) {
		fgetcsv( $fh );
	}

	$row_index = 0;
	while ( $row_index < $start_index && fgetcsv( $fh ) !== false ) {
		$row_index++;
	}

	$processed = 0;
	$rh        = ! empty( $job['report'] ) ? fopen( $job['report'], 'a' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	$batch_log = array(); // per-row log for this batch, sent back to the browser for the live console.

	$valid_actions = array( 'fix-multiple', 'add-h1', 'promote-to-h1', 'rename-h1', 'to-paragraph' );

	while ( $processed < $batch_size && ( $row = fgetcsv( $fh ) ) !== false ) {
		$row_index++;
		$processed++;

		$url        = isset( $row[0] ) ? trim( $row[0] ) : '';
		$action     = isset( $row[1] ) ? strtolower( trim( $row[1] ) ) : '';
		$h1_text    = isset( $row[2] ) ? trim( $row[2] ) : '';
		$col3       = isset( $row[3] ) ? trim( $row[3] ) : '';

		// Col 3 is "Find Text" for promote-to-h1 and rename-h1;
		// it stays as "Convert To" (h2/p) for fix-multiple.
		if ( $action === 'fix-multiple' ) {
			$convert_to = strtolower( $col3 );
			$convert_to = ( $convert_to === 'p' || $convert_to === 'paragraph' ) ? 'p' : 'h2';
			$find_text  = '';
		} else {
			$find_text  = $col3;
			$convert_to = 'h2';
		}

		if ( $url === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $url, $action, $h1_text, '-', '-', 0, 0, '-', 'Skipped: empty URL' ) );
			}
			$batch_log[] = array( 'url' => '(blank)', 'status' => 'skipped', 'msg' => 'Empty URL' );
			continue;
		}

		if ( ! in_array( $action, $valid_actions, true ) ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $url, $action, $h1_text, '-', '-', 0, 0, '-', 'Skipped: unknown action "' . $action . '"' ) );
			}
			$batch_log[] = array( 'url' => $url, 'status' => 'skipped', 'msg' => 'Unknown action "' . $action . '"' );
			continue;
		}

		if ( in_array( $action, array( 'add-h1', 'promote-to-h1', 'rename-h1' ), true ) && $h1_text === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $url, $action, $h1_text, '-', '-', 0, 0, '-', 'Skipped: H1 Text column is required for ' . $action ) );
			}
			$batch_log[] = array( 'url' => $url, 'status' => 'skipped', 'msg' => 'H1 Text column is required for ' . $action );
			continue;
		}

		$obj = seobulkkit_meta_resolve_url( $url );
		if ( ! $obj || $obj['type'] !== 'post' ) {
			$job['not_found'][] = $url;
			if ( $rh ) {
				fputcsv( $rh, array( $url, $action, $h1_text, '-', '-', 0, 0, '-', 'Not matched: URL could not be resolved to a post' ) );
			}
			$batch_log[] = array( 'url' => $url, 'status' => 'not_found', 'msg' => 'URL could not be resolved to a post' );
			continue;
		}

		$post_id    = $obj['id'];
		$post_title = seobulkkit_csv_title( get_the_title( $post_id ) );
		$edit_link  = admin_url( 'post.php?post=' . $post_id . '&action=edit' );

		$result = seobulkkit_h1_apply_to_post( $post_id, $action, $h1_text, $convert_to, $find_text );

		$total_changes = $result['content_changed'] + $result['elementor_changed'];

		if ( $total_changes > 0 ) {
			$job['updated']++;
			$status = 'Updated: ' . $result['content_changed'] . ' content change(s), ' . $result['elementor_changed'] . ' Elementor change(s)';
			if ( ! empty( $result['elementor_skipped'] ) ) {
				$status .= '. NOTE: Elementor heading widgets on this page were NOT converted to <p> — Elementor headings cannot render as paragraph tags. Edit those headings manually in Elementor and set tag to a text widget.';
			}
		} else {
			$job['skipped']++;
			$status = 'No changes: heading pattern not found in content or Elementor data';
			if ( ! empty( $result['elementor_skipped'] ) ) {
				$status .= '. NOTE: page has Elementor data — H1 headings inside Elementor widgets cannot be converted to <p> by this tool; update them manually in Elementor.';
			}
		}

		if ( $rh ) {
			fputcsv( $rh, array(
				$url,
				$action,
				$h1_text,
				$post_id,
				$post_title,
				$result['content_changed'],
				$result['elementor_changed'],
				$edit_link,
				$status,
			) );
		}

		$h1_status = $action . ( $h1_text !== '' ? ( ' → "' . seobulkkit_console_snip( $h1_text, 50 ) . '"' ) : '' ) . ' | ' . $status;
		$batch_log[] = array(
			'url'    => $url,
			'status' => ( $total_changes > 0 ) ? 'updated' : 'skipped',
			'msg'    => $h1_status,
		);
	}

	if ( $rh ) {
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$job['offset'] = $row_index;
	if ( $row_index >= (int) $job['total'] ) {
		$job['done'] = true;
		seobulkkit_clear_page_caches();
	}

	update_option( SEOBULKKIT_H1_OPTION_KEY, $job, false );

	$payload         = seobulkkit_h1_progress_payload( $job );
	$payload['rows'] = $batch_log;
	wp_send_json_success( $payload );
} );

function seobulkkit_h1_progress_payload( $job ) {
	$total = max( 1, (int) $job['total'] );
	return array(
		'total'     => (int) $job['total'],
		'offset'    => (int) $job['offset'],
		'updated'   => (int) $job['updated'],
		'skipped'   => (int) $job['skipped'],
		'not_found' => array_values( $job['not_found'] ),
		'percent'   => min( 100, round( ( (int) $job['offset'] / $total ) * 100 ) ),
		'done'      => ! empty( $job['done'] ),
	);
}

/* ============================================================
 * RESET / CLEAR JOB
 * ============================================================ */
function seobulkkit_h1_clear_job() {
	$job = get_option( SEOBULKKIT_H1_OPTION_KEY );
	if ( $job && ! empty( $job['file'] ) && file_exists( $job['file'] ) ) {
		wp_delete_file( $job['file'] );
	}
	if ( $job && ! empty( $job['report'] ) && file_exists( $job['report'] ) ) {
		wp_delete_file( $job['report'] );
	}
	delete_option( SEOBULKKIT_H1_OPTION_KEY );
}

/* ============================================================
 * DOWNLOAD REPORT
 * ============================================================ */
add_action( 'admin_post_seobulkkit_h1_download_report', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_h1_download' );

	$job = get_option( SEOBULKKIT_H1_OPTION_KEY );
	if ( ! $job || empty( $job['report'] ) || ! file_exists( $job['report'] ) ) {
		wp_die( 'No report available yet. Load a CSV and run the import first.' );
	}

	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$_domain = wp_parse_url( home_url(), PHP_URL_HOST );
	header( 'Content-Disposition: attachment; filename="' . $_domain . '-H1_Fix_Status-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$_csv_data = rtrim( file_get_contents( $job['report'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	header( 'Content-Length: ' . strlen( $_csv_data ) );
	echo $_csv_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

/* ============================================================
 * ADMIN PAGE
 * ============================================================ */
function seobulkkit_h1_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';

	if ( isset( $_POST['seobulkkit_h1_reset'] ) && check_admin_referer( 'seobulkkit_h1_reset', 'seobulkkit_h1_reset_nonce' ) ) {
		seobulkkit_h1_clear_job();
		$notice = '<div class="notice notice-info"><p>Previous job cleared.</p></div>';
	}

	if ( isset( $_POST['seobulkkit_h1_do_upload'] ) ) {
		$result = seobulkkit_h1_handle_upload();
		if ( $result === true ) {
			$notice = '<div class="notice notice-success"><p>CSV loaded. Click Start or Auto-Run below.</p></div>';
		} else {
			$notice = '<div class="notice notice-error"><p>' . esc_html( $result ) . '</p></div>';
		}
	}

	$job         = get_option( SEOBULKKIT_H1_OPTION_KEY );
	$has_job     = $job && ! empty( $job['file'] ) && file_exists( $job['file'] );
	$batch_nonce = wp_create_nonce( 'seobulkkit_h1_batch' );
	?>
	<?php echo wp_kses_post( $notice ); ?>

	<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;max-width:900px;">
		<strong>Supported editors:</strong> Classic Editor, Gutenberg (block editor), Elementor.
		<br><span style="color:#666;font-size:13px;">H1 changes are written directly to <code>post_content</code> (Classic / Gutenberg) and to Elementor&rsquo;s <code>_elementor_data</code> heading widgets simultaneously. Clear page caches after the run.</span>
	</div>

	<h2>Step 1: Upload CSV</h2>
	<p style="color:#666;">Column order: <strong>Page URL, Action, H1 Text, Find Text / Convert To</strong>. Valid actions: <code>fix-multiple</code> &bull; <code>to-paragraph</code> &bull; <code>add-h1</code> &bull; <code>rename-h1</code> &bull; <code>promote-to-h1</code>. A header row is auto-detected.<br>
	<strong>Col 4</strong> (optional): for <code>fix-multiple</code> enter <code>h2</code> or <code>p</code>; for <code>promote-to-h1</code> enter the existing H2 text to find; for <code>rename-h1</code> enter the current H1 text to match. Leave blank to apply to the first match found.</p>
	<form method="post" enctype="multipart/form-data">
		<?php wp_nonce_field( 'seobulkkit_h1_upload', 'seobulkkit_h1_upload_nonce' ); ?>
		<input type="file" name="seobulkkit_h1_csv" accept=".csv,.xlsx" required>
		<label style="margin-left:14px;">Batch size:
			<input type="number" name="seobulkkit_h1_batch" value="<?php echo esc_attr( $has_job ? (int) $job['batch'] : SEOBULKKIT_H1_DEFAULT_BATCH ); ?>" min="1" max="50" style="width:70px;">
		</label>
		<button type="submit" name="seobulkkit_h1_do_upload" value="1" class="button button-secondary">Load File</button>
		<p style="color:#888;font-size:12px;margin-top:6px;">Keep batch size small (3&ndash;5) on Elementor-heavy sites to avoid timeouts during JSON processing.</p>
	</form>

	<?php if ( $has_job ) : ?>
		<hr>
		<h2>Step 2: Run H1 Fixer</h2>
		<p>
			Total rows: <strong><?php echo (int) $job['total']; ?></strong> |
			Processed: <strong id="seobulkkit-h1-offset"><?php echo (int) $job['offset']; ?></strong> |
			Updated: <strong id="seobulkkit-h1-updated"><?php echo (int) $job['updated']; ?></strong> |
			Skipped: <strong id="seobulkkit-h1-skipped"><?php echo (int) $job['skipped']; ?></strong> |
			Not matched: <strong id="seobulkkit-h1-nf"><?php echo count( $job['not_found'] ); ?></strong>
		</p>

		<div style="background:#e5e5e5;border-radius:4px;height:22px;width:100%;max-width:640px;overflow:hidden;margin:10px 0;">
			<div id="seobulkkit-h1-bar" style="height:100%;width:<?php echo (int) ( $job['total'] ? round( ( $job['offset'] / max( 1, $job['total'] ) ) * 100 ) : 0 ); ?>%;background:#2271b1;transition:width .3s;"></div>
		</div>

		<p>
			<button id="seobulkkit-h1-step" class="button button-secondary">Process One Batch</button>
			<button id="seobulkkit-h1-auto" class="button button-primary">Auto-Run</button>
			<button id="seobulkkit-h1-pause" class="button" style="display:none;">Pause</button>
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_h1_download_report' ), 'seobulkkit_h1_download' ) ); ?>" class="button">Download Report (CSV)</a>
		</p>
		<p id="seobulkkit-h1-status" style="font-weight:600;color:#2271b1;"></p>
		<?php seobulkkit_print_console_block( 'h1' ); ?>

		<div id="seobulkkit-h1-complete" style="display:none;background:#edfaef;border:1px solid #46b450;padding:14px 18px;border-radius:4px;margin-top:14px;">
			<h3 style="margin-top:0;">H1 Fixer complete</h3>
			<p id="seobulkkit-h1-summary"></p>
			<p><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_h1_download_report' ), 'seobulkkit_h1_download' ) ); ?>" class="button button-primary">Download Report (CSV)</a></p>
			<div id="seobulkkit-h1-nf-wrap" style="display:none;">
				<p><strong>URLs that could not be matched:</strong></p>
				<textarea id="seobulkkit-h1-nf-list" readonly style="width:100%;max-width:640px;height:120px;font-family:monospace;font-size:12px;"></textarea>
			</div>
		</div>

		<hr>
		<form method="post" onsubmit="return confirm('Clear the current job and delete the uploaded CSV?');">
			<?php wp_nonce_field( 'seobulkkit_h1_reset', 'seobulkkit_h1_reset_nonce' ); ?>
			<button type="submit" name="seobulkkit_h1_reset" value="1" class="button">Reset / Clear Job</button>
		</form>
	<?php endif; ?>

	<?php if ( $has_job ) : ?>
	<?php
	wp_register_script( 'seobulkkit-h1-batch', false, array(), '1.0.0', true );
	wp_enqueue_script( 'seobulkkit-h1-batch' );
	wp_localize_script( 'seobulkkit-h1-batch', 'seobulkkitH1Data', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => $batch_nonce,
		'action'  => SEOBULKKIT_H1_AJAX_ACTION,
	) );
	$seobulkkit_h1_inline_js = <<<'JS'
	(function () {
		var d       = seobulkkitH1Data;
		var auto    = false;
		var DELAY   = 500;
		var stepBtn  = document.getElementById('seobulkkit-h1-step');
		var autoBtn  = document.getElementById('seobulkkit-h1-auto');
		var pauseBtn = document.getElementById('seobulkkit-h1-pause');
		var status   = document.getElementById('seobulkkit-h1-status');
		var con      = seobulkkitConsole('seobulkkit-h1-console', 'seobulkkit-h1-elapsed');

		function setStatus(t){ status.textContent = t; }

		function runBatch() {
			setStatus('Processing...');
			var body = new URLSearchParams();
			body.append('action', d.action);
			body.append('nonce',  d.nonce);
			fetch(d.ajaxUrl, { method:'POST', credentials:'same-origin', body: body })
			.then(function(r){ return r.json(); })
			.then(function(res){
				if (!res || !res.success) {
					setStatus('Error: ' + (res && res.data ? res.data : 'unknown') + '. Try again.');
					auto = false; pauseBtn.style.display = 'none';
					return;
				}
				var p = res.data;
				document.getElementById('seobulkkit-h1-offset').textContent  = p.offset;
				document.getElementById('seobulkkit-h1-updated').textContent = p.updated;
				document.getElementById('seobulkkit-h1-skipped').textContent = p.skipped;
				document.getElementById('seobulkkit-h1-nf').textContent      = p.not_found.length;
				document.getElementById('seobulkkit-h1-bar').style.width     = p.percent + '%';
				con.log(p.rows);
				if (p.done) { finish(p); return; }
				setStatus(p.offset + ' / ' + p.total + ' processed.');
				if (auto) { setTimeout(runBatch, DELAY); }
			})
			.catch(function(){
				setStatus('Network error. Click Process One Batch to resume.');
				auto = false; pauseBtn.style.display = 'none';
			});
		}

		function finish(p) {
			auto = false;
			pauseBtn.style.display = 'none';
			autoBtn.disabled = true;
			stepBtn.disabled = true;
			setStatus('Done.');
			con.done('Done.');
			document.getElementById('seobulkkit-h1-complete').style.display = 'block';
			document.getElementById('seobulkkit-h1-summary').textContent =
				'Updated ' + p.updated + ' page(s). Skipped ' + p.skipped + '. Could not match ' + p.not_found.length + ' URL(s).';
			if (p.not_found.length) {
				document.getElementById('seobulkkit-h1-nf-wrap').style.display = 'block';
				document.getElementById('seobulkkit-h1-nf-list').value = p.not_found.join('\n');
			}
		}

		stepBtn.addEventListener('click',  function(e){ e.preventDefault(); auto = false; pauseBtn.style.display = 'none'; runBatch(); });
		autoBtn.addEventListener('click',  function(e){ e.preventDefault(); auto = true;  pauseBtn.style.display = 'inline-block'; runBatch(); });
		pauseBtn.addEventListener('click', function(e){ e.preventDefault(); auto = false; pauseBtn.style.display = 'none'; setStatus('Paused.'); });

		auto = true;
		pauseBtn.style.display = 'inline-block';
		setStatus('Auto-running. Keep this tab open. Click Pause to stop.');
		setTimeout(runBatch, 400);
	})();
JS;
	wp_add_inline_script( 'seobulkkit-h1-batch', $seobulkkit_h1_inline_js );
	endif;
}

/* =====================================================================
 * SEO META TAB EXTENSION: Noindex + Sitemap Exclude columns
 * =====================================================================
 * The SEO Meta tab already resolves URLs and writes to every active SEO
 * plugin. This extension hooks into the SAME batch AJAX handler and
 * processes two additional optional columns in the CSV:
 *
 *   Col 4 (index 3): Noindex   — "yes" / "1" / "true" to set noindex
 *   Col 5 (index 4): Exclude from Sitemap — "yes" / "1" / "true"
 *
 * Because the meta tab reads columns by index, old 3-column CSVs keep
 * working unchanged. New 5-column CSVs get the extra fields processed
 * automatically inside the existing batch loop via the filter below.
 * ===================================================================== */

/**
 * Normalize a truthy string value from a CSV cell.
 */
function seobulkkit_meta_is_truthy( $val ) {
	$v = strtolower( trim( (string) $val ) );
	return in_array( $v, array( 'yes', '1', 'true', 'on', 'x' ), true );
}

/**
 * Write noindex and sitemap-exclude flags to every active SEO plugin.
 *
 * @param string $type     'post' or 'term'
 * @param int    $id       Post ID or Term ID
 * @param string $taxonomy Taxonomy name (term only)
 * @param bool   $noindex
 * @param bool   $exclude_sitemap
 */
function seobulkkit_meta_write_visibility( $type, $id, $taxonomy, $noindex, $exclude_sitemap ) {
	if ( ! $noindex && ! $exclude_sitemap ) {
		return;
	}

	if ( $type === 'post' ) {
		// ----- Yoast SEO -----
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
			if ( $noindex ) {
				update_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', '1' );
			}
			if ( $exclude_sitemap ) {
				update_post_meta( $id, '_yoast_wpseo_sitemap-include', 'never' );
			}
		}

		// ----- Rank Math -----
		if ( class_exists( 'RankMath' ) ) {
			if ( $noindex ) {
				$robots = get_post_meta( $id, 'rank_math_robots', true );
				if ( ! is_array( $robots ) ) {
					$robots = array();
				}
				if ( ! in_array( 'noindex', $robots, true ) ) {
					$robots[] = 'noindex';
				}
				update_post_meta( $id, 'rank_math_robots', $robots );
			}
			if ( $exclude_sitemap ) {
				update_post_meta( $id, 'rank_math_sitemap_exclude', 'on' );
			}
		}

		// ----- SEOPress -----
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			if ( $noindex ) {
				update_post_meta( $id, '_seopress_robots_index', 'yes' );
			}
			if ( $exclude_sitemap ) {
				update_post_meta( $id, '_seopress_xml_sitemap_exclude', 'yes' );
			}
		}

		// ----- All in One SEO -----
		if ( class_exists( '\\AIOSEO\\Plugin\\Common\\Models\\Post' ) ) {
			try {
				$ap = \AIOSEO\Plugin\Common\Models\Post::getPost( $id );
				if ( $ap ) {
					$ap->post_id = $id;
					if ( $noindex ) {
						$ap->robots_noindex = true;
					}
					if ( $exclude_sitemap ) {
						$ap->sitemap_exclude = true;
					}
					$ap->save();
				}
			} catch ( \Throwable $e ) {
				if ( $noindex ) {
					update_post_meta( $id, '_aioseo_robots_noindex', true );
				}
			}
		}

		// ----- SmartCrawl -----
		if ( seobulkkit_meta_smartcrawl_active() ) {
			if ( $noindex ) {
				update_post_meta( $id, '_wds_meta-robots-noindex', '1' );
			}
		}

		// ----- The SEO Framework -----
		if ( seobulkkit_meta_tsf_active() ) {
			if ( $noindex ) {
				update_post_meta( $id, '_genesis_noindex', '1' );
			}
		}

		// ----- SiteSEO -----
		if ( seobulkkit_meta_siteseo_active() ) {
			if ( $noindex ) {
				update_post_meta( $id, '_siteseo_robots_index', 'yes' );
			}
			if ( $exclude_sitemap ) {
				update_post_meta( $id, '_siteseo_xml_sitemap_exclude', 'yes' );
			}
		}

		// ----- BeyondSEO -----
		if ( seobulkkit_meta_beyondseo_active() ) {
			if ( $noindex ) {
				update_post_meta( $id, 'rankingcoach_noindex_for_page', '1' );
			}
			if ( $exclude_sitemap ) {
				update_post_meta( $id, 'rankingcoach_exclude_sitemap_for_page', '1' );
			}
		}

	} else {
		// Term-level visibility.

		// ----- Yoast SEO -----
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
			$tax_meta = get_option( 'wpseo_taxonomy_meta', array() );
			if ( ! is_array( $tax_meta ) ) {
				$tax_meta = array();
			}
			if ( ! isset( $tax_meta[ $taxonomy ][ $id ] ) ) {
				$tax_meta[ $taxonomy ][ $id ] = array();
			}
			if ( $noindex ) {
				$tax_meta[ $taxonomy ][ $id ]['wpseo_noindex'] = 'noindex';
			}
			update_option( 'wpseo_taxonomy_meta', $tax_meta );
		}

		// ----- Rank Math -----
		if ( class_exists( 'RankMath' ) ) {
			if ( $noindex ) {
				$robots = get_term_meta( $id, 'rank_math_robots', true );
				if ( ! is_array( $robots ) ) {
					$robots = array();
				}
				if ( ! in_array( 'noindex', $robots, true ) ) {
					$robots[] = 'noindex';
				}
				update_term_meta( $id, 'rank_math_robots', $robots );
			}
			if ( $exclude_sitemap ) {
				update_term_meta( $id, 'rank_math_sitemap_exclude', 'on' );
			}
		}

		// ----- SEOPress -----
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			if ( $noindex ) {
				update_term_meta( $id, '_seopress_robots_index', 'yes' );
			}
			if ( $exclude_sitemap ) {
				update_term_meta( $id, '_seopress_xml_sitemap_exclude', 'yes' );
			}
		}

		// ----- SiteSEO -----
		if ( seobulkkit_meta_siteseo_active() ) {
			if ( $noindex ) {
				update_term_meta( $id, '_siteseo_robots_index', 'yes' );
			}
			if ( $exclude_sitemap ) {
				update_term_meta( $id, '_siteseo_xml_sitemap_exclude', 'yes' );
			}
		}
	}
}

/* ============================================================
 * HOOK INTO THE EXISTING META BATCH AJAX
 * We use an action fired just before wp_send_json_success so we
 * can read the extra columns from the CSV row being processed.
 *
 * The cleanest way without forking the batch loop is to filter
 * the row data as it is processed. We store extra column values
 * in a transient keyed to the row offset and read them here.
 *
 * Simpler approach: patch the AJAX handler directly via the
 * existing wp_ajax action by adding a secondary action that
 * reads columns 3 and 4 from the current job's CSV alongside
 * the main loop. We do this by extending the option stored for
 * the job and re-reading the file in sync.
 *
 * Because modifying the main loop is fragile, we instead
 * expose a SECOND mini-ajax action that the same JS can call
 * after the main batch if the job has extra columns.
 * ============================================================ */

// Flag the job as having extra columns during upload.
add_filter( 'seobulkkit_meta_job_after_upload', function ( $job, $dest ) {
	// Peek at the first data row to detect extra columns.
	$fh = fopen( $dest, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( $fh ) {
		if ( ! empty( $job['has_header'] ) ) {
			fgetcsv( $fh );
		}
		$first = fgetcsv( $fh );
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		if ( $first && ( isset( $first[3] ) || isset( $first[4] ) ) ) {
			$job['has_visibility_cols'] = true;
		}
	}
	return $job;
}, 10, 2 );

/**
 * Separate AJAX action to apply noindex / sitemap-exclude from the
 * extended CSV columns. Called by JS after every main-batch response
 * when the job has visibility columns. Reads the same file offset
 * that the main batch just finished processing.
 */
add_action( 'wp_ajax_seobulkkit_meta_visibility_batch', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'permission' );
	}
	check_ajax_referer( 'seobulkkit_meta_batch', 'nonce' );

	$job = get_option( SEOBULKKIT_META_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) || empty( $job['has_visibility_cols'] ) ) {
		wp_send_json_success( array( 'processed' => 0 ) );
	}

	// The visibility batch mirrors the most recently completed main batch.
	// We read from (offset - batch) to offset.
	$end   = (int) $job['offset'];
	$start = max( 0, $end - (int) $job['batch'] );
	$skip  = ! empty( $job['has_header'] );

	$fh = fopen( $job['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $fh ) {
		wp_send_json_success( array( 'processed' => 0 ) );
	}
	if ( $skip ) {
		fgetcsv( $fh );
	}

	$idx = 0;
	while ( $idx < $start && fgetcsv( $fh ) !== false ) {
		$idx++;
	}

	$processed = 0;
	while ( $idx < $end && ( $row = fgetcsv( $fh ) ) !== false ) {
		$idx++;
		$url             = isset( $row[0] ) ? trim( $row[0] ) : '';
		$noindex_val     = isset( $row[3] ) ? $row[3] : '';
		$sitemap_val     = isset( $row[4] ) ? $row[4] : '';

		$noindex         = seobulkkit_meta_is_truthy( $noindex_val );
		$exclude_sitemap = seobulkkit_meta_is_truthy( $sitemap_val );

		// Skip rows with no visibility changes requested.
		if ( $url === '' || ( ! $noindex && ! $exclude_sitemap ) ) {
			continue;
		}

		$obj = seobulkkit_meta_resolve_url( $url );
		if ( ! $obj ) {
			continue;
		}

		seobulkkit_meta_write_visibility(
			$obj['type'],
			$obj['id'],
			isset( $obj['taxonomy'] ) ? $obj['taxonomy'] : null,
			$noindex,
			$exclude_sitemap
		);
		$processed++;
	}

	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	wp_send_json_success( array( 'processed' => $processed ) );
} );

/* ============================================================
 * TAB 10: MEDIA REPLACE
 * ============================================================ */
define( 'SEOBULKKIT_MEDIA_OPTION_KEY', 'seobulkkit_media_job' );
define( 'SEOBULKKIT_MEDIA_AJAX_ACTION', 'seobulkkit_media_process_batch' );
define( 'SEOBULKKIT_MEDIA_DEFAULT_BATCH', 3 );

/**
 * Swap old attachment ID for new in every _product_image_gallery postmeta row
 * that references the old ID. The value is a comma-separated list of IDs.
 *
 * @param int  $old_id Old attachment post ID.
 * @param int  $new_id New attachment post ID.
 * @param int  &$count Reference counter incremented per updated row.
 * @param bool $preview True = find only, do not write.
 * @return array List of post IDs that were (or would be) updated.
 */
function seobulkkit_media_gallery_id_replace( $old_id, $new_id, &$count, $preview = false ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT post_id, meta_id, meta_value FROM {$wpdb->postmeta}
			 WHERE meta_key = '_product_image_gallery'
			 AND meta_value LIKE %s",
			'%' . $wpdb->esc_like( (string) $old_id ) . '%'
		)
	);
	$updated = array();
	foreach ( $rows as $row ) {
		$ids     = array_map( 'intval', explode( ',', $row->meta_value ) );
		$new_ids = array_map( function ( $id ) use ( $old_id, $new_id ) {
			return ( $id === $old_id ) ? $new_id : $id;
		}, $ids );
		if ( $new_ids === $ids ) {
			continue;
		}
		$updated[] = (int) $row->post_id;
		if ( ! $preview ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation.
			$wpdb->update(
				$wpdb->postmeta,
				array( 'meta_value' => implode( ',', $new_ids ) ),
				array( 'meta_id' => $row->meta_id ),
				array( '%s' ),
				array( '%d' )
			);
			clean_post_cache( (int) $row->post_id );
		}
		$count++;
	}
	return $updated;
}

/**
 * Swap _thumbnail_id for a single post (preview-aware wrapper).
 * Returns the number of posts that would be / were updated.
 */
function seobulkkit_media_thumbnail_id_replace( $old_id, $new_id, &$count, $preview = false ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk batch operation.
	$post_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta}
			 WHERE meta_key = '_thumbnail_id' AND meta_value = %s",
			(string) $old_id
		)
	);
	if ( ! $preview ) {
		foreach ( $post_ids as $pid ) {
			update_post_meta( (int) $pid, '_thumbnail_id', (string) $new_id );
			clean_post_cache( (int) $pid );
		}
	}
	$count += count( $post_ids );
	return $post_ids;
}

/* ============================================================
 * MEDIA REPLACE: upload handler
 * ============================================================ */
function seobulkkit_media_handle_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return 'You do not have permission to do this.';
	}
	if ( ! isset( $_POST['seobulkkit_media_upload_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_media_upload_nonce'] ) ), 'seobulkkit_media_upload' ) ) {
		return 'Security check failed. Please reload and try again.';
	}
	if ( empty( $_FILES['seobulkkit_media_csv']['tmp_name'] ) ) {
		return 'No file was uploaded.';
	}
	$name = isset( $_FILES['seobulkkit_media_csv']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_media_csv']['name'] ) ) : 'media.csv';
	if ( ! preg_match( '/\.(csv)$/i', $name ) ) {
		return 'Please upload a .csv file.';
	}

	$upload = seobulkkit_handle_csv_upload( 'seobulkkit_media_csv' );
	if ( is_wp_error( $upload ) ) {
		return $upload->get_error_message();
	}
	$dest = $upload['file'];
	$dest_dir = dirname( $dest );

	// Normalize line endings and strip BOM.
	$raw = file_get_contents( $dest ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( $raw !== false ) {
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
		$raw = str_replace( array( "\r\n", "\r" ), "\n", $raw );
		file_put_contents( $dest, $raw ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	$idx_old    = 0;
	$idx_new    = 1;
	$has_header = false;
	$total      = 0;

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ( $fh = fopen( $dest, 'r' ) ) !== false ) {
		$first = fgetcsv( $fh );
		if ( $first !== false ) {
			$cell0     = isset( $first[0] ) ? strtolower( trim( $first[0] ) ) : '';
			$looks_url = ( strpos( $cell0, 'http' ) === 0 );
			if ( ! $looks_url ) {
				$has_header = true;
				foreach ( $first as $i => $head ) {
					$h = strtolower( trim( $head ) );
					if ( strpos( $h, 'new' ) !== false || strpos( $h, 'replace' ) !== false ) {
						$idx_new = $i;
					} elseif ( strpos( $h, 'old' ) !== false || strpos( $h, 'current' ) !== false || strpos( $h, 'existing' ) !== false ) {
						$idx_old = $i;
					}
				}
			} else {
				$total++;
			}
		}
		while ( fgetcsv( $fh ) !== false ) {
			$total++;
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	if ( $total < 1 ) {
		wp_delete_file( $dest );
		return 'The CSV appears to be empty.';
	}

	$batch   = isset( $_POST['seobulkkit_media_batch'] ) ? max( 1, (int) $_POST['seobulkkit_media_batch'] ) : SEOBULKKIT_MEDIA_DEFAULT_BATCH;
	$preview = isset( $_POST['seobulkkit_media_preview'] ) && $_POST['seobulkkit_media_preview'] === '1';

	$report = trailingslashit( $dest_dir ) . 'report-media-' . time() . '.csv';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ( $rh = fopen( $report, 'w' ) ) !== false ) {
		fwrite( $rh, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $rh, array( 'Old Image URL', 'New Image URL', 'Old Attachment ID', 'New Attachment ID', 'Thumbnail ID Swaps', 'Gallery ID Swaps', 'URL Replacements', 'Status', 'Notes' ) );
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	update_option( SEOBULKKIT_MEDIA_OPTION_KEY, array(
		'file'       => $dest,
		'report'     => $report,
		'has_header' => $has_header,
		'idx_old'    => $idx_old,
		'idx_new'    => $idx_new,
		'preview'    => $preview,
		'total'      => $total,
		'offset'     => 0,
		'replaced'   => 0,
		'skipped'    => 0,
		'not_found'  => array(),
		'batch'      => $batch,
		'started'    => time(),
		'done'       => false,
	), false );

	$mode = $preview ? 'PREVIEW (dry run, no changes saved)' : 'LIVE (changes will be saved)';
	return 'CSV loaded. ' . $total . ' row(s) detected. Mode: ' . $mode;
}

/* ============================================================
 * MEDIA REPLACE: AJAX batch processor
 * ============================================================ */
add_action( 'wp_ajax_' . SEOBULKKIT_MEDIA_AJAX_ACTION, function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'permission' );
	}
	check_ajax_referer( 'seobulkkit_media_batch', 'nonce' );

	$job = get_option( SEOBULKKIT_MEDIA_OPTION_KEY );
	if ( ! $job || empty( $job['file'] ) || ! file_exists( $job['file'] ) ) {
		wp_send_json_error( 'no-job' );
	}
	if ( ! empty( $job['done'] ) ) {
		wp_send_json_success( seobulkkit_media_progress_payload( $job ) );
	}

	$batch_size  = max( 1, (int) $job['batch'] );
	$start_index = (int) $job['offset'];
	$skip_header = ! empty( $job['has_header'] );
	$io          = (int) $job['idx_old'];
	$in          = (int) $job['idx_new'];
	$preview     = ! empty( $job['preview'] );

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	$fh = fopen( $job['file'], 'r' );
	if ( ! $fh ) {
		wp_send_json_error( 'open-fail' );
	}
	if ( $skip_header ) {
		fgetcsv( $fh );
	}
	$row_index = 0;
	while ( $row_index < $start_index && fgetcsv( $fh ) !== false ) {
		$row_index++;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	$rh = ! empty( $job['report'] ) ? fopen( $job['report'], 'a' ) : false;

	$batch_log = array();

	// Sitewide-pagination resume: if a prior batch stored media_sw_state, process the next chunk.
	if ( ! empty( $job['media_sw_state'] ) ) {
		$sws       = &$job['media_sw_state'];
		$pagesz    = 50;
		$ids       = $sws['ids'];
		$off       = $sws['offset'];
		$total_ids = count( $ids );
		$end       = min( $off + $pagesz, $total_ids );

		for ( $i = $off; $i < $end; $i++ ) {
			$c = 0;
			seobulkkit_lnk_sitewide_process_one_post( $ids[ $i ], $sws['old_url'], 'replace', $sws['new_url'], $c );
			if ( $c > 0 ) {
				$sws['posts_done']++;
				$sws['changes'] += $c;
			}
		}
		$sws['offset'] = $end;

		if ( $end >= $total_ids ) {
			// Final chunk: run postmeta + wp_options (fast, small tables).
			seobulkkit_lnk_sitewide_postmeta( $sws['old_url'], $sws['new_url'], $sws['changes'] );
			seobulkkit_lnk_sitewide_wp_options( $sws['old_url'], $sws['new_url'], $sws['changes'] );

			$total_c = $sws['thumb_count'] + $sws['gallery_count'] + $sws['changes'];
			if ( $total_c > 0 ) {
				$job['replaced']++;
				$sw_status = 'Updated: ' . $sws['thumb_count'] . ' featured image(s), ' . $sws['gallery_count'] . ' gallery(s), ' . $sws['changes'] . ' URL string(s)';
			} else {
				$job['not_found'][] = $sws['old_url'] . ' (no references found)';
				$sw_status          = 'No references found anywhere';
			}
			if ( $rh ) {
				fputcsv( $rh, array( $sws['old_url'], $sws['new_url'], $sws['old_id'], $sws['new_id'], $sws['thumb_count'], $sws['gallery_count'], $sws['changes'], 'Replaced', $sw_status ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
			}
			$batch_log[] = array(
				'url'    => $sws['old_url'],
				'status' => $total_c > 0 ? 'replaced' : 'not_found',
				'msg'    => $sw_status,
			);
			unset( $job['media_sw_state'] );
			seobulkkit_clear_page_caches();
			if ( $job['offset'] >= (int) $job['total'] ) {
				$job['done'] = true;
			}
		} else {
			$sw_pct      = round( ( $sws['offset'] / $total_ids ) * 100 );
			$batch_log[] = array( 'url' => $sws['old_url'], 'status' => 'processing', 'msg' => 'Site-wide: processed ' . $sws['offset'] . '/' . $total_ids . ' posts (' . $sw_pct . '%)...' );
		}

		if ( $rh ) {
			fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		update_option( SEOBULKKIT_MEDIA_OPTION_KEY, $job, false );
		$payload = seobulkkit_media_progress_payload( $job );
		if ( ! empty( $job['media_sw_state'] ) ) {
			$_sws               = $job['media_sw_state'];
			$payload['percent'] = min( 99, $payload['percent'] + (int) round( ( $_sws['offset'] / max( 1, count( $_sws['ids'] ) ) ) * ( 100.0 / max( 1, (int) $job['total'] ) ) ) );
		}
		$payload['rows'] = $batch_log;
		wp_send_json_success( $payload );
	}

	$processed = 0;

	while ( $processed < $batch_size && ( $row = fgetcsv( $fh ) ) !== false ) {
		$row_index++;
		$processed++;

		$old_url = isset( $row[ $io ] ) ? trim( $row[ $io ] ) : '';
		$new_url = isset( $row[ $in ] ) ? trim( $row[ $in ] ) : '';

		if ( $old_url === '' || $new_url === '' ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $old_url, $new_url, '', '', 0, 0, 0, 'Skipped', 'Missing URL in row' ) );
			}
			$batch_log[] = array( 'url' => $old_url ?: '(blank)', 'status' => 'skipped', 'msg' => 'Missing URL' );
			continue;
		}

		$old_id = seobulkkit_lnk_attachment_id_from_url( $old_url );
		$new_id = seobulkkit_lnk_attachment_id_from_url( $new_url );

		if ( ! $old_id ) {
			$job['not_found'][] = $old_url . ' (not in Media Library)';
			if ( $rh ) {
				fputcsv( $rh, array( $old_url, $new_url, 'not found', $new_id ?: 'not found', 0, 0, 0, 'Not found', 'Old image not found in Media Library' ) );
			}
			$batch_log[] = array( 'url' => $old_url, 'status' => 'not_found', 'msg' => 'Old image not found in Media Library' );
			continue;
		}
		if ( ! $new_id ) {
			$job['not_found'][] = $new_url . ' (not in Media Library)';
			if ( $rh ) {
				fputcsv( $rh, array( $old_url, $new_url, $old_id, 'not found', 0, 0, 0, 'Not found', 'New image not found in Media Library - upload it first' ) );
			}
			$batch_log[] = array( 'url' => $old_url, 'status' => 'not_found', 'msg' => 'New image not in Media Library' );
			continue;
		}
		if ( $old_id === $new_id ) {
			$job['skipped']++;
			if ( $rh ) {
				fputcsv( $rh, array( $old_url, $new_url, $old_id, $new_id, 0, 0, 0, 'Skipped', 'Same attachment ID' ) );
			}
			$batch_log[] = array( 'url' => $old_url, 'status' => 'skipped', 'msg' => 'Old and new resolve to same attachment' );
			continue;
		}

		// --- Attachment ID swaps ---
		$thumb_count   = 0;
		$gallery_count = 0;
		seobulkkit_media_thumbnail_id_replace( $old_id, $new_id, $thumb_count, $preview );
		seobulkkit_media_gallery_id_replace( $old_id, $new_id, $gallery_count, $preview );

		// --- URL string replacements (content, Elementor, postmeta, wp_options) ---
		// Reset the shared change log so we get a fresh count for this row.
		$GLOBALS['seobulkkit_lnk_change_log'] = array();
		$url_changed = 0;

		if ( ! $preview ) {
			// Paginated: query post IDs containing the URL and defer content/Elementor to chunks.
			$sw_ids = seobulkkit_lnk_sitewide_query_ids( $old_url, $old_id );
			if ( empty( $sw_ids ) ) {
				// No posts in content/Elementor; run postmeta + options immediately.
				seobulkkit_lnk_sitewide_postmeta( $old_url, $new_url, $url_changed );
				seobulkkit_lnk_sitewide_wp_options( $old_url, $new_url, $url_changed );
			} else {
				$job['media_sw_state'] = array(
					'old_url'       => $old_url,
					'new_url'       => $new_url,
					'old_id'        => $old_id,
					'new_id'        => $new_id,
					'thumb_count'   => $thumb_count,
					'gallery_count' => $gallery_count,
					'ids'           => $sw_ids,
					'offset'        => 0,
					'posts_done'    => 0,
					'changes'       => 0,
				);
				$batch_log[] = array(
					'url'    => $old_url,
					'status' => 'processing',
					'msg'    => 'Site-wide: found ' . count( $sw_ids ) . ' post(s) to process...',
				);
				break;
			}
		} else {
			// Preview: count occurrences without writing.
			global $wpdb;
			$seed = seobulkkit_lnk_like_seed( $old_url );
			if ( $seed !== '' ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$url_changed += (int) $wpdb->get_var( $wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_status NOT IN ('auto-draft','revision')",
					'%' . $wpdb->esc_like( $seed ) . '%'
				) );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$url_changed += (int) $wpdb->get_var( $wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_value LIKE %s",
					'%' . $wpdb->esc_like( $seed ) . '%'
				) );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$url_changed += (int) $wpdb->get_var( $wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_value LIKE %s AND option_name NOT LIKE %s AND option_name NOT LIKE %s",
					'%' . $wpdb->esc_like( $seed ) . '%',
					'_transient_%',
					'seobulkkit_%'
				) );
			}
		}

		$total_changes = $thumb_count + $gallery_count + $url_changed;

		if ( $total_changes === 0 ) {
			$job['not_found'][] = $old_url . ' (no references found)';
			if ( $rh ) {
				fputcsv( $rh, array( $old_url, $new_url, $old_id, $new_id, 0, 0, 0, 'Not found', 'No references to this image found anywhere' ) );
			}
			$batch_log[] = array( 'url' => $old_url, 'status' => 'not_found', 'msg' => 'No references found anywhere' );
			continue;
		}

		$status_label = $preview ? 'Preview' : 'Replaced';
		$job['replaced']++;
		if ( $rh ) {
			fputcsv( $rh, array( $old_url, $new_url, $old_id, $new_id, $thumb_count, $gallery_count, $url_changed, $status_label,
				$thumb_count . ' featured image(s), ' . $gallery_count . ' gallery(s), ' . $url_changed . ' URL string(s)' ) );
		}
		$batch_log[] = array(
			'url'    => $old_url,
			'status' => $preview ? 'preview' : 'replaced',
			'msg'    => ( $preview ? '[Preview] Would update: ' : 'Updated: ' ) .
				$thumb_count . ' featured image(s), ' . $gallery_count . ' gallery(s), ' . $url_changed . ' URL string(s)',
		);
	}

	if ( $rh ) {
		fclose( $rh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	$job['offset'] = $row_index;
	if ( $row_index >= (int) $job['total'] && empty( $job['media_sw_state'] ) ) {
		$job['done'] = true;
		if ( ! $preview ) {
			seobulkkit_clear_page_caches();
		}
	}

	update_option( SEOBULKKIT_MEDIA_OPTION_KEY, $job, false );

	$payload         = seobulkkit_media_progress_payload( $job );
	$payload['rows'] = $batch_log;
	wp_send_json_success( $payload );
} );

function seobulkkit_media_progress_payload( $job ) {
	$total = max( 1, (int) $job['total'] );
	return array(
		'total'     => (int) $job['total'],
		'offset'    => (int) $job['offset'],
		'replaced'  => (int) $job['replaced'],
		'skipped'   => (int) $job['skipped'],
		'not_found' => array_values( $job['not_found'] ),
		'percent'   => min( 100, round( ( (int) $job['offset'] / $total ) * 100 ) ),
		'done'      => ! empty( $job['done'] ),
		'preview'   => ! empty( $job['preview'] ),
	);
}

/* ============================================================
 * MEDIA REPLACE: reset / download report
 * ============================================================ */
function seobulkkit_media_clear_job() {
	$job = get_option( SEOBULKKIT_MEDIA_OPTION_KEY );
	if ( $job && ! empty( $job['file'] ) && file_exists( $job['file'] ) ) {
		wp_delete_file( $job['file'] );
	}
	if ( $job && ! empty( $job['report'] ) && file_exists( $job['report'] ) ) {
		wp_delete_file( $job['report'] );
	}
	delete_option( SEOBULKKIT_MEDIA_OPTION_KEY );
}

add_action( 'admin_post_seobulkkit_media_download_report', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'seobulkkit_media_download' );
	$job = get_option( SEOBULKKIT_MEDIA_OPTION_KEY );
	if ( ! $job || empty( $job['report'] ) || ! file_exists( $job['report'] ) ) {
		wp_die( 'No report available yet. Load a CSV and run first.' );
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$_domain = wp_parse_url( home_url(), PHP_URL_HOST );
	$_mode   = ! empty( $job['preview'] ) ? '-Preview' : '';
	header( 'Content-Disposition: attachment; filename="' . $_domain . '-Media_Replace' . $_mode . '_Status-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$_csv_data = rtrim( file_get_contents( $job['report'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	header( 'Content-Length: ' . strlen( $_csv_data ) );
	echo $_csv_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

/* ============================================================
 * MEDIA REPLACE: single-file replace handler
 * ============================================================ */

/**
 * Handle the "Replace a Single Media File" form submission.
 * Returns a string result message (success or error).
 */
function seobulkkit_media_single_replace() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return array( 'error', 'You do not have permission to do this.' );
	}
	if ( ! isset( $_POST['seobulkkit_media_single_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['seobulkkit_media_single_nonce'] ) ), 'seobulkkit_media_single' ) ) {
		return array( 'error', 'Security check failed. Please reload and try again.' );
	}
	if ( empty( $_FILES['seobulkkit_media_new_file']['tmp_name'] ) ) {
		return array( 'error', 'No file was uploaded.' );
	}

	$attachment_input = isset( $_POST['seobulkkit_media_attachment'] ) ? sanitize_text_field( wp_unslash( $_POST['seobulkkit_media_attachment'] ) ) : '';
	if ( $attachment_input === '' ) {
		return array( 'error', 'Please enter the URL or ID of the image to replace.' );
	}

	// Resolve attachment ID.
	if ( is_numeric( $attachment_input ) ) {
		$attachment_id = (int) $attachment_input;
	} else {
		$attachment_id = seobulkkit_lnk_attachment_id_from_url( $attachment_input );
	}
	if ( ! $attachment_id || get_post_type( $attachment_id ) !== 'attachment' ) {
		return array( 'error', 'Image not found in the Media Library. Check the URL or ID and try again.' );
	}

	$mode      = ( isset( $_POST['seobulkkit_media_replace_mode'] ) && $_POST['seobulkkit_media_replace_mode'] === 'new_name' ) ? 'new_name' : 'keep_name';
	$date_mode = isset( $_POST['seobulkkit_media_date_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['seobulkkit_media_date_mode'] ) ) : 'keep';
	$custom_date_raw = isset( $_POST['seobulkkit_media_custom_date'] ) ? sanitize_text_field( wp_unslash( $_POST['seobulkkit_media_custom_date'] ) ) : '';

	$old_path      = get_attached_file( $attachment_id );
	$old_url       = wp_get_attachment_url( $attachment_id );
	$old_post      = get_post( $attachment_id );
	$uploaded_name = isset( $_FILES['seobulkkit_media_new_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['seobulkkit_media_new_file']['name'] ) ) : '';
	$uploaded_tmp  = $_FILES['seobulkkit_media_new_file']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- used as file path only.

	if ( ! $old_path || ! file_exists( $old_path ) ) {
		return array( 'error', 'Could not find the original file on disk (' . esc_html( $old_path ) . '). The attachment record exists but the file is missing.' );
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';

	// Determine the date to use for the upload directory (for new_name mode).
	if ( $date_mode === 'now' ) {
		$time_for_dir = current_time( 'mysql' );
	} elseif ( $date_mode === 'custom' && $custom_date_raw !== '' ) {
		$time_for_dir = $custom_date_raw;
	} else {
		// Keep original date: derive from old file path (YYYY/MM folder).
		$time_for_dir = $old_post ? $old_post->post_date : current_time( 'mysql' );
	}

	if ( $mode === 'keep_name' ) {
		// Just overwrite the file on disk; keep same filename, same attachment ID, same URLs.
		if ( ! @copy( $uploaded_tmp, $old_path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return array( 'error', 'Could not write the new file to ' . esc_html( $old_path ) . '. Check server file permissions.' );
		}
		// Delete old thumbnail sizes so they get regenerated clean.
		$old_meta = wp_get_attachment_metadata( $attachment_id );
		if ( $old_meta && ! empty( $old_meta['sizes'] ) ) {
			$upload_dir = trailingslashit( dirname( $old_path ) );
			foreach ( $old_meta['sizes'] as $size_data ) {
				if ( ! empty( $size_data['file'] ) ) {
					$size_file = $upload_dir . $size_data['file'];
					if ( file_exists( $size_file ) ) {
						wp_delete_file( $size_file );
					}
				}
			}
		}
		// Regenerate metadata and thumbnails.
		$new_meta = wp_generate_attachment_metadata( $attachment_id, $old_path );
		wp_update_attachment_metadata( $attachment_id, $new_meta );

		// Update date if requested.
		if ( $date_mode !== 'keep' ) {
			$new_date = ( $date_mode === 'custom' && $custom_date_raw !== '' )
				? date_i18n( 'Y-m-d H:i:s', strtotime( $custom_date_raw ) )
				: current_time( 'mysql' );
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$wpdb->posts,
				array( 'post_date' => $new_date, 'post_date_gmt' => get_gmt_from_date( $new_date ) ),
				array( 'ID' => $attachment_id ),
				array( '%s', '%s' ),
				array( '%d' )
			);
			clean_post_cache( $attachment_id );
		}

		return array( 'success', 'File replaced successfully. The attachment URL and all existing links remain unchanged. Thumbnails have been regenerated.' );

	} else {
		// New name mode: upload file to the determined folder, update attachment record, update all links.
		$upload_dir_info = wp_upload_dir( $time_for_dir );
		if ( ! empty( $upload_dir_info['error'] ) ) {
			return array( 'error', 'Upload directory error: ' . $upload_dir_info['error'] );
		}

		// Ensure no filename collision.
		$new_filename = wp_unique_filename( $upload_dir_info['path'], $uploaded_name );
		$new_path     = trailingslashit( $upload_dir_info['path'] ) . $new_filename;
		$new_url      = trailingslashit( $upload_dir_info['url'] ) . $new_filename;

		if ( ! @copy( $uploaded_tmp, $new_path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return array( 'error', 'Could not write the new file to ' . esc_html( $new_path ) . '. Check server file permissions.' );
		}

		// Update attachment record: guid, post_mime_type, post_date.
		$mime = wp_check_filetype( $new_filename );
		$update_data = array(
			'guid'           => $new_url,
			'post_mime_type' => $mime['type'] ? $mime['type'] : $old_post->post_mime_type,
		);
		if ( $date_mode !== 'keep' ) {
			$new_date = ( $date_mode === 'custom' && $custom_date_raw !== '' )
				? date_i18n( 'Y-m-d H:i:s', strtotime( $custom_date_raw ) )
				: current_time( 'mysql' );
			$update_data['post_date']     = $new_date;
			$update_data['post_date_gmt'] = get_gmt_from_date( $new_date );
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update( $wpdb->posts, $update_data, array( 'ID' => $attachment_id ), null, array( '%d' ) );
		clean_post_cache( $attachment_id );

		// Update _wp_attached_file to the new relative path.
		$new_relative = _wp_relative_upload_path( $new_path );
		update_post_meta( $attachment_id, '_wp_attached_file', $new_relative );

		// Delete old thumbnail size files.
		$old_meta = wp_get_attachment_metadata( $attachment_id );
		if ( $old_meta && ! empty( $old_meta['sizes'] ) ) {
			$old_thumb_dir = trailingslashit( dirname( $old_path ) );
			foreach ( $old_meta['sizes'] as $size_data ) {
				if ( ! empty( $size_data['file'] ) ) {
					$size_file = $old_thumb_dir . $size_data['file'];
					if ( file_exists( $size_file ) ) {
						wp_delete_file( $size_file );
					}
				}
			}
		}

		// Regenerate thumbnails for the new file.
		$new_meta = wp_generate_attachment_metadata( $attachment_id, $new_path );
		wp_update_attachment_metadata( $attachment_id, $new_meta );

		// Update all URL references sitewide (old URL -> new URL).
		$GLOBALS['seobulkkit_lnk_change_log'] = array();
		$url_changed = 0;
		seobulkkit_lnk_sitewide_content( $old_url, 'replace', $new_url, $url_changed );
		seobulkkit_lnk_sitewide_elementor( $old_url, 'replace', $new_url, $url_changed );
		seobulkkit_lnk_sitewide_postmeta( $old_url, $new_url, $url_changed );
		seobulkkit_lnk_sitewide_wp_options( $old_url, $new_url, $url_changed );
		seobulkkit_clear_page_caches();

		return array( 'success', 'File replaced. New filename: <strong>' . esc_html( $new_filename ) . '</strong>. ' . $url_changed . ' URL reference(s) updated across the database. Old file path: ' . esc_html( basename( $old_path ) ) . ' &rarr; ' . esc_html( $new_filename ) . '.' );
	}
}

/* ============================================================
 * MEDIA REPLACE: admin page
 * ============================================================ */
function seobulkkit_media_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';

	if ( isset( $_POST['seobulkkit_media_reset'] ) && check_admin_referer( 'seobulkkit_media_reset', 'seobulkkit_media_reset_nonce' ) ) {
		seobulkkit_media_clear_job();
		$notice = '<div class="notice notice-info"><p>Previous job cleared.</p></div>';
	}

	if ( isset( $_POST['seobulkkit_media_do_upload'] ) ) {
		$result = seobulkkit_media_handle_upload();
		if ( is_string( $result ) && strpos( $result, 'CSV loaded' ) === 0 ) {
			$notice = '<div class="notice notice-success"><p>' . esc_html( $result ) . ' The run starts automatically below.</p></div>';
		} else {
			$notice = '<div class="notice notice-error"><p>' . esc_html( $result ) . '</p></div>';
		}
	}

	$single_notice = '';
	if ( isset( $_POST['seobulkkit_media_do_single'] ) ) {
		list( $single_type, $single_msg ) = seobulkkit_media_single_replace();
		$single_notice = '<div class="notice notice-' . ( $single_type === 'success' ? 'success' : 'error' ) . '"><p>' . wp_kses( $single_msg, array( 'strong' => array() ) ) . '</p></div>';
	}

	$job         = get_option( SEOBULKKIT_MEDIA_OPTION_KEY );
	$has_job     = $job && ! empty( $job['file'] ) && file_exists( $job['file'] );
	$batch_nonce = wp_create_nonce( 'seobulkkit_media_batch' );
	$report_url  = wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_media_download_report' ), 'seobulkkit_media_download' );
	$is_preview  = $has_job && ! empty( $job['preview'] );
	?>
	<?php echo wp_kses_post( $notice ); ?>

	<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;">
		<p style="margin:0;color:#666;">Swap one Media Library image for another across your entire database. Updates featured images, WooCommerce product galleries, Elementor widgets, post content, post meta, and wp_options &mdash; including all dynamically generated srcset size variants, because it swaps the attachment ID reference, not just the URL string. Both images must already be in your Media Library before running.</p>
	</div>

	<h2>Step 1: Upload CSV</h2>
	<p style="color:#666;">Two columns: <strong>Old Image URL</strong> (the image currently in use) and <strong>New Image URL</strong> (the replacement, already uploaded to the Media Library). Header names are auto-detected &mdash; "Old", "Old Image URL", "Current URL" all work for the first column; "New", "New Image URL", "Replace With" for the second.</p>
	<form method="post" enctype="multipart/form-data">
		<?php wp_nonce_field( 'seobulkkit_media_upload', 'seobulkkit_media_upload_nonce' ); ?>
		<p>
			<input type="file" name="seobulkkit_media_csv" accept=".csv" required>
			<label style="margin-left:14px;">Batch size:
				<input type="number" name="seobulkkit_media_batch" value="<?php echo esc_attr( $has_job ? (int) $job['batch'] : SEOBULKKIT_MEDIA_DEFAULT_BATCH ); ?>" min="1" max="50" style="width:70px;">
			</label>
		</p>
		<p>
			<label>
				<input type="checkbox" name="seobulkkit_media_preview" value="1"<?php echo ( $has_job && $is_preview ) ? ' checked' : ''; ?>>
				<strong>Preview only</strong> &mdash; dry run: find all references and show the report without saving any changes to the database.
			</label>
		</p>
		<button type="submit" name="seobulkkit_media_do_upload" value="1" class="button button-secondary">Load File</button>
	</form>

	<?php if ( $has_job ) : ?>
		<hr>
		<h2>Step 2: Run<?php echo $is_preview ? ' <span style="color:#d63638;">(Preview mode &mdash; no changes will be saved)</span>' : ''; ?></h2>
		<p>
			Total rows: <strong><?php echo (int) $job['total']; ?></strong> |
			Processed: <strong id="seobulkkit-media-offset"><?php echo (int) $job['offset']; ?></strong> |
			<?php echo $is_preview ? 'Would update' : 'Replaced'; ?>: <strong id="seobulkkit-media-rep"><?php echo (int) $job['replaced']; ?></strong> |
			Skipped: <strong id="seobulkkit-media-skip"><?php echo (int) $job['skipped']; ?></strong> |
			Not found: <strong id="seobulkkit-media-nf"><?php echo count( $job['not_found'] ); ?></strong>
		</p>

		<div style="background:#e5e5e5;border-radius:4px;height:22px;width:100%;max-width:640px;overflow:hidden;margin:10px 0;">
			<div id="seobulkkit-media-bar" style="height:100%;width:<?php echo (int) ( $job['total'] ? round( ( $job['offset'] / max( 1, $job['total'] ) ) * 100 ) : 0 ); ?>%;background:<?php echo $is_preview ? '#d63638' : '#2271b1'; ?>;transition:width .3s;"></div>
		</div>

		<p>
			<button id="seobulkkit-media-step" class="button button-secondary">Process One Batch</button>
			<button id="seobulkkit-media-auto" class="button button-primary">Auto-Run</button>
			<button id="seobulkkit-media-pause" class="button" style="display:none;">Pause</button>
			<a href="<?php echo esc_url( $report_url ); ?>" class="button">Download report (CSV)</a>
		</p>
		<p style="color:#888;font-size:12px;">Report columns: Old Image URL, New Image URL, Old Attachment ID, New Attachment ID, Thumbnail ID Swaps, Gallery ID Swaps, URL Replacements, Status, Notes.</p>
		<p id="seobulkkit-media-status" style="font-weight:600;color:<?php echo $is_preview ? '#d63638' : '#2271b1'; ?>;"></p>
		<?php seobulkkit_print_console_block( 'media' ); ?>

		<div id="seobulkkit-media-complete" style="display:none;background:<?php echo $is_preview ? '#fff8e1' : '#edfaef'; ?>;border:1px solid <?php echo $is_preview ? '#f0b429' : '#46b450'; ?>;padding:14px 18px;border-radius:4px;margin-top:14px;">
			<h3 style="margin-top:0;"><?php echo $is_preview ? 'Preview complete &mdash; no changes were saved' : 'Run complete'; ?></h3>
			<p id="seobulkkit-media-summary"></p>
			<p><a href="<?php echo esc_url( $report_url ); ?>" class="button button-primary">Download report (CSV)</a></p>
			<div id="seobulkkit-media-nf-wrap" style="display:none;">
				<p><strong>Rows where nothing was found:</strong></p>
				<textarea id="seobulkkit-media-nf-list" readonly style="width:100%;max-width:640px;height:120px;font-family:monospace;font-size:12px;"></textarea>
			</div>
		</div>

		<hr>
		<form method="post" onsubmit="return confirm('Clear the current job and delete the uploaded CSV and report?');">
			<?php wp_nonce_field( 'seobulkkit_media_reset', 'seobulkkit_media_reset_nonce' ); ?>
			<button type="submit" name="seobulkkit_media_reset" value="1" class="button">Reset / Clear Job</button>
		</form>
	<?php endif; ?>

	<?php if ( $has_job ) : ?>
	<?php
	$seobulkkit_media_js_data = array(
		'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
		'nonce'     => $batch_nonce,
		'action'    => SEOBULKKIT_MEDIA_AJAX_ACTION,
		'isPreview' => $is_preview,
	);
	wp_register_script( 'seobulkkit-media-batch', false, array(), '1.0.0', true );
	wp_enqueue_script( 'seobulkkit-media-batch' );
	wp_localize_script( 'seobulkkit-media-batch', 'seobulkkitMediaData', $seobulkkit_media_js_data );
	$seobulkkit_media_inline_js = <<<'JS'
	(function () {
		var ajaxUrl   = seobulkkitMediaData.ajaxUrl;
		var nonce     = seobulkkitMediaData.nonce;
		var action    = seobulkkitMediaData.action;
		var isPreview = seobulkkitMediaData.isPreview;
		var auto      = false;
		var DELAY     = 500;

		var stepBtn  = document.getElementById('seobulkkit-media-step');
		var autoBtn  = document.getElementById('seobulkkit-media-auto');
		var pauseBtn = document.getElementById('seobulkkit-media-pause');
		var status   = document.getElementById('seobulkkit-media-status');
		var con      = seobulkkitConsole('seobulkkit-media-console', 'seobulkkit-media-elapsed');

		function setStatus(t){ status.textContent = t; }

		function runBatch() {
			setStatus('Processing...');
			var body = new URLSearchParams();
			body.append('action', action);
			body.append('nonce', nonce);

			fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: body })
			.then(function(r){ return r.json(); })
			.then(function(res){
				if (!res || !res.success) {
					setStatus('Error: ' + (res && res.data ? res.data : 'unknown') + '. Click Process One Batch to retry.');
					auto = false; pauseBtn.style.display='none';
					return;
				}
				var d = res.data;
				document.getElementById('seobulkkit-media-offset').textContent = d.offset;
				document.getElementById('seobulkkit-media-rep').textContent    = d.replaced;
				document.getElementById('seobulkkit-media-skip').textContent   = d.skipped;
				document.getElementById('seobulkkit-media-nf').textContent     = d.not_found.length;
				document.getElementById('seobulkkit-media-bar').style.width    = d.percent + '%';

				if (d.rows) {
					con.log(d.rows);
				}

				if (d.done) {
					auto = false;
					stepBtn.disabled = true; autoBtn.disabled = true; pauseBtn.style.display='none';
					var label = isPreview ? 'Preview complete' : 'Run complete';
					setStatus(label + ' — ' + d.replaced + ' image(s) ' + (isPreview ? 'would be updated' : 'updated') + ', ' + d.skipped + ' skipped, ' + d.not_found.length + ' not found.');
					var box = document.getElementById('seobulkkit-media-complete');
					if (box) box.style.display='block';
					var sumEl = document.getElementById('seobulkkit-media-summary');
					if (sumEl) sumEl.textContent = d.replaced + ' image(s) ' + (isPreview ? 'would be updated' : 'updated') + '. ' + d.skipped + ' skipped. ' + d.not_found.length + ' not found.';
					if (d.not_found.length > 0) {
						var wrap = document.getElementById('seobulkkit-media-nf-wrap');
						var list = document.getElementById('seobulkkit-media-nf-list');
						if (wrap && list) { wrap.style.display='block'; list.value = d.not_found.join('\n'); }
					}
					return;
				}
				if (auto) setTimeout(runBatch, DELAY);
				else setStatus('Batch done. Click Auto-Run or Process One Batch.');
			})
			.catch(function(e){
				setStatus('Network error: ' + e.message + '. Click Process One Batch to resume.');
				auto = false; pauseBtn.style.display='none';
			});
		}

		stepBtn.addEventListener('click', function(e){ e.preventDefault(); auto=false; pauseBtn.style.display='none'; runBatch(); });
		autoBtn.addEventListener('click', function(e){ e.preventDefault(); auto=true; pauseBtn.style.display='inline-block'; runBatch(); });
		pauseBtn.addEventListener('click', function(e){ e.preventDefault(); auto=false; pauseBtn.style.display='none'; setStatus('Paused. Click Auto-Run or Process One Batch to continue.'); });

		auto = true;
		pauseBtn.style.display = 'inline-block';
		setStatus('Auto-running. Keep this tab open. Click Pause to stop.');
		setTimeout(runBatch, 400);
	}());
JS;
	wp_add_inline_script( 'seobulkkit-media-batch', $seobulkkit_media_inline_js );
	?>
	<?php endif; ?>

	<?php
	// ---- Single-file replace panel ----
	echo wp_kses_post( $single_notice );
	$cur_date_mode = 'keep';
	?>
	<hr>
	<h2>Replace a Single Media File</h2>
	<div style="background:#fff;border:1px solid #ccd0d4;padding:14px 18px;margin:14px 0;border-radius:4px;">
		<p style="margin:0;color:#666;">Upload a new file to replace one image in your Media Library. Choose whether to keep the old filename (silent swap, no links change) or use the new filename and have all links updated automatically.</p>
	</div>

	<form method="post" enctype="multipart/form-data">
		<?php wp_nonce_field( 'seobulkkit_media_single', 'seobulkkit_media_single_nonce' ); ?>

		<p>
			<label><strong>Current image (URL or attachment ID):</strong><br>
				<input type="text" name="seobulkkit_media_attachment" style="width:100%;max-width:640px;" placeholder="https://example.com/wp-content/uploads/2026/03/old-image.jpg  or  123">
			</label>
		</p>

		<p>
			<strong>New file to upload:</strong><br>
			<input type="file" name="seobulkkit_media_new_file" accept="image/*" required>
		</p>

		<p>
			<strong>Replacement options:</strong><br>
			<label style="display:block;margin:6px 0;">
				<input type="radio" name="seobulkkit_media_replace_mode" value="keep_name" checked>
				<strong>Just replace the file</strong> &mdash; overwrite the current file on disk with the new upload. The attachment URL stays the same; no links change. Use this when the new image is the same type and you want a silent swap.
			</label>
			<label style="display:block;margin:6px 0;">
				<input type="radio" name="seobulkkit_media_replace_mode" value="new_name">
				<strong>Replace the file, use the new filename, and update all links</strong> &mdash; the uploaded file keeps its own filename. The attachment record is updated and all links in your database (post content, Elementor data, post meta, wp_options) are rewritten to the new URL automatically.
			</label>
		</p>

		<p>
			<strong>Attachment date:</strong><br>
			<label style="display:block;margin:4px 0;"><input type="radio" name="seobulkkit_media_date_mode" value="keep" <?php checked( $cur_date_mode, 'keep' ); ?>> Keep the original date</label>
			<label style="display:block;margin:4px 0;"><input type="radio" name="seobulkkit_media_date_mode" value="now" <?php checked( $cur_date_mode, 'now' ); ?>> Replace with the current date (<?php echo esc_html( wp_date( 'd/M/Y H:i' ) ); ?>)</label>
			<label style="display:block;margin:4px 0;"><input type="radio" name="seobulkkit_media_date_mode" value="custom" <?php checked( $cur_date_mode, 'custom' ); ?>>
				Set a custom date: <input type="text" name="seobulkkit_media_custom_date" placeholder="2026-06-15 09:00:00" style="width:200px;margin-left:6px;">
			</label>
		</p>

		<button type="submit" name="seobulkkit_media_do_single" value="1" class="button button-primary">Replace File</button>
	</form>
	<?php
}


// ============================================================
// BLOG OPTIMIZATION MODULE - PART 1: DOCX READER + PARSER
// ============================================================

/* ===================== TAB: BLOG OPTIMIZATION ===================== */

define( 'SEOBULKKIT_BLOG_OPTION_KEY',  'seobulkkit_blog_job' );
define( 'SEOBULKKIT_BLOG_AJAX_ACTION', 'seobulkkit_blog_process_doc' );
define( 'SEOBULKKIT_BLOG_MAX_DOCS',    30 );

/* ============================================================
 * BLOG OPTIMIZATION: DOCX READER
 * Reads a DOCX into ordered blocks. Unlike the Find & Replace
 * reader it keeps paragraph styles (headings, lists), line breaks,
 * hyperlinks, and embedded images, because a Blog Optimization
 * suggestion document mixes all of them.
 * ============================================================ */

/**
 * Relationship map of a DOCX: external hyperlinks and embedded media.
 * Returns array( 'links' => [ rId => url ], 'media' => [ rId => zip entry ] ).
 */
function seobulkkit_blog_docx_rels( $path ) {
	$out = array( 'links' => array(), 'media' => array() );
	$xml = seobulkkit_docx_read_zip_entry( $path, 'word/_rels/document.xml.rels' );
	if ( ! is_string( $xml ) || $xml === '' ) {
		return $out;
	}
	if ( ! preg_match_all( '/<Relationship\b([^>]*)>/i', $xml, $m ) ) {
		return $out;
	}
	foreach ( $m[1] as $attrs ) {
		$id     = preg_match( '/\bId="([^"]*)"/', $attrs, $a ) ? $a[1] : '';
		$target = preg_match( '/\bTarget="([^"]*)"/', $attrs, $a ) ? html_entity_decode( $a[1], ENT_QUOTES | ENT_XML1, 'UTF-8' ) : '';
		if ( $id === '' || $target === '' ) {
			continue;
		}
		if ( preg_match( '/\bTargetMode="External"/i', $attrs ) ) {
			$out['links'][ $id ] = $target;
			continue;
		}
		if ( preg_match( '#(^|/)media/#i', $target ) ) {
			$target = ltrim( $target, '/' );
			$target = preg_replace( '#^(\.\./)+#', '', $target );
			$out['media'][ $id ] = ( strpos( $target, 'word/' ) === 0 ) ? $target : 'word/' . $target;
		}
	}
	return $out;
}

/** Map of style id => lower-case style name ("heading 1", "list bullet", ...). */
function seobulkkit_blog_docx_style_map( $path ) {
	$map = array();
	$xml = seobulkkit_docx_read_zip_entry( $path, 'word/styles.xml' );
	if ( ! is_string( $xml ) || $xml === '' ) {
		return $map;
	}
	if ( preg_match_all( '/<w:style\b[^>]*\bw:styleId="([^"]+)"[^>]*>(.*?)<\/w:style>/s', $xml, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $s ) {
			if ( preg_match( '/<w:name\b[^>]*\bw:val="([^"]+)"/', $s[2], $n ) ) {
				$map[ $s[1] ] = strtolower( $n[1] );
			}
		}
	}
	return $map;
}

/** Map of numId => [ ilvl => 'ul'|'ol' ] from word/numbering.xml. */
function seobulkkit_blog_docx_numbering( $path ) {
	$out = array();
	$xml = seobulkkit_docx_read_zip_entry( $path, 'word/numbering.xml' );
	if ( ! is_string( $xml ) || $xml === '' ) {
		return $out;
	}
	$abstract = array();
	if ( preg_match_all( '/<w:abstractNum\b[^>]*\bw:abstractNumId="(\d+)"[^>]*>(.*?)<\/w:abstractNum>/s', $xml, $am, PREG_SET_ORDER ) ) {
		foreach ( $am as $a ) {
			$abstract[ $a[1] ] = array();
			if ( preg_match_all( '/<w:lvl\b[^>]*\bw:ilvl="(\d+)"[^>]*>(.*?)<\/w:lvl>/s', $a[2], $lm, PREG_SET_ORDER ) ) {
				foreach ( $lm as $l ) {
					$fmt = preg_match( '/<w:numFmt\b[^>]*\bw:val="([^"]+)"/', $l[2], $f ) ? $f[1] : 'bullet';
					$abstract[ $a[1] ][ (int) $l[1] ] = ( $fmt === 'bullet' || $fmt === 'none' ) ? 'ul' : 'ol';
				}
			}
		}
	}
	if ( preg_match_all( '/<w:num\b[^>]*\bw:numId="(\d+)"[^>]*>(.*?)<\/w:num>/s', $xml, $nm, PREG_SET_ORDER ) ) {
		foreach ( $nm as $n ) {
			if ( preg_match( '/<w:abstractNumId\b[^>]*\bw:val="(\d+)"/', $n[2], $aid ) && isset( $abstract[ $aid[1] ] ) ) {
				$out[ $n[1] ] = $abstract[ $aid[1] ];
			}
		}
	}
	return $out;
}

/**
 * Walk the inline children of a paragraph-level node and collect text / image
 * segments. Handles runs, w:hyperlink, field-code hyperlinks, tracked
 * insertions, and content controls. Deleted text (w:del) is skipped.
 */
function seobulkkit_blog_docx_collect( $node, $rels, $href, &$segs, &$field ) {
	$w = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
	$r = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

	foreach ( $node->children( $w ) as $child ) {
		$name = $child->getName();

		if ( $name === 'r' ) {
			$bold = false;
			$ital = false;
			$kids = $child->children( $w );
			foreach ( $kids as $k ) {
				if ( $k->getName() !== 'rPr' ) {
					continue;
				}
				foreach ( $k->children( $w ) as $prop ) {
					$pn = $prop->getName();
					if ( $pn !== 'b' && $pn !== 'i' ) {
						continue;
					}
					$pa  = $prop->attributes( $w );
					$val = isset( $pa['val'] ) ? (string) $pa['val'] : '';
					$on  = ! in_array( $val, array( 'false', '0', 'off' ), true );
					if ( $pn === 'b' ) {
						$bold = $on;
					} else {
						$ital = $on;
					}
				}
			}
			foreach ( $kids as $k ) {
				$kn   = $k->getName();
				$link = ( $href !== '' ) ? $href : ( ( $field['stage'] === 2 ) ? $field['href'] : '' );
				$text = null;
				if ( $kn === 't' ) {
					$text = (string) $k;
				} elseif ( $kn === 'tab' ) {
					$text = ' ';
				} elseif ( $kn === 'br' || $kn === 'cr' ) {
					$ka   = $k->attributes( $w );
					$type = isset( $ka['type'] ) ? (string) $ka['type'] : '';
					$text = ( $type === 'page' || $type === 'column' ) ? '' : "\n";
				} elseif ( $kn === 'noBreakHyphen' ) {
					$text = '-';
				} elseif ( $kn === 'fldChar' ) {
					$ka   = $k->attributes( $w );
					$type = isset( $ka['fldCharType'] ) ? (string) $ka['fldCharType'] : '';
					if ( $type === 'begin' ) {
						$field = array( 'stage' => 1, 'instr' => '', 'href' => '' );
					} elseif ( $type === 'separate' ) {
						$field['stage'] = 2;
						$field['href']  = preg_match( '/HYPERLINK\s+"([^"]+)"/i', $field['instr'], $hm ) ? $hm[1] : '';
					} elseif ( $type === 'end' ) {
						$field = array( 'stage' => 0, 'instr' => '', 'href' => '' );
					}
				} elseif ( $kn === 'instrText' ) {
					if ( $field['stage'] === 1 ) {
						$field['instr'] .= (string) $k;
					}
				} elseif ( $kn === 'drawing' || $kn === 'pict' || $kn === 'object' ) {
					$raw = (string) $k->asXML();
					if ( preg_match_all( '/\br:(?:embed|id)="([^"]+)"/', $raw, $im ) ) {
						foreach ( $im[1] as $rid ) {
							if ( isset( $rels['media'][ $rid ] ) ) {
								$segs[] = array( 't' => '', 'b' => false, 'i' => false, 'href' => '', 'img' => $rels['media'][ $rid ] );
							}
						}
					}
				}
				if ( $text !== null && $text !== '' && $field['stage'] !== 1 ) {
					$segs[] = array( 't' => $text, 'b' => $bold, 'i' => $ital, 'href' => $link, 'img' => '' );
				}
			}
		} elseif ( $name === 'hyperlink' ) {
			$ra  = $child->attributes( $r );
			$rid = isset( $ra['id'] ) ? (string) $ra['id'] : '';
			$url = ( $rid !== '' && isset( $rels['links'][ $rid ] ) ) ? $rels['links'][ $rid ] : '';
			seobulkkit_blog_docx_collect( $child, $rels, ( $url !== '' ) ? $url : $href, $segs, $field );
		} elseif ( $name === 'fldSimple' ) {
			$fa    = $child->attributes( $w );
			$instr = isset( $fa['instr'] ) ? (string) $fa['instr'] : '';
			$url   = preg_match( '/HYPERLINK\s+"([^"]+)"/i', $instr, $hm ) ? $hm[1] : '';
			seobulkkit_blog_docx_collect( $child, $rels, ( $url !== '' ) ? $url : $href, $segs, $field );
		} elseif ( in_array( $name, array( 'ins', 'smartTag', 'sdt', 'sdtContent', 'customXml', 'moveTo' ), true ) ) {
			seobulkkit_blog_docx_collect( $child, $rels, $href, $segs, $field );
		}
	}
}

/** HTML-escape text for use inside post content (quotes left literal). */
function seobulkkit_blog_esc_text( $t ) {
	return htmlspecialchars( (string) $t, ENT_NOQUOTES, 'UTF-8' );
}

/**
 * Render one visual line (a list of segments) to:
 *   text   - plain text
 *   html   - text with <a> links only (bold/italic ignored)
 *   rich   - text with <a>, <strong>, <em>
 *   images - embedded image zip entries on this line
 */
function seobulkkit_blog_render_line( $segs ) {
	$images = array();
	$merged = array();
	foreach ( $segs as $s ) {
		if ( $s['img'] !== '' ) {
			$images[] = $s['img'];
			continue;
		}
		$n = count( $merged );
		if ( $n > 0 && $merged[ $n - 1 ]['b'] === $s['b'] && $merged[ $n - 1 ]['i'] === $s['i'] && $merged[ $n - 1 ]['href'] === $s['href'] ) {
			$merged[ $n - 1 ]['t'] .= $s['t'];
		} else {
			$merged[] = $s;
		}
	}

	$text  = '';
	$html  = '';
	$rich  = '';
	$count = count( $merged );
	for ( $i = 0; $i < $count; $i++ ) {
		$href       = $merged[ $i ]['href'];
		$group_text = '';
		$group_rich = '';
		for ( $j = $i; $j < $count && $merged[ $j ]['href'] === $href; $j++ ) {
			$piece       = seobulkkit_blog_esc_text( $merged[ $j ]['t'] );
			$group_text .= $piece;
			$text       .= $merged[ $j ]['t'];
			if ( trim( $merged[ $j ]['t'] ) !== '' ) {
				if ( $merged[ $j ]['i'] ) {
					$piece = '<em>' . $piece . '</em>';
				}
				if ( $merged[ $j ]['b'] ) {
					$piece = '<strong>' . $piece . '</strong>';
				}
			}
			$group_rich .= $piece;
		}
		$i = $j - 1;
		if ( $href !== '' && trim( $group_text ) !== '' ) {
			$open  = '<a href="' . esc_url( $href ) . '">';
			$html .= $open . $group_text . '</a>';
			$rich .= $open . $group_rich . '</a>';
		} else {
			$html .= $group_text;
			$rich .= $group_rich;
		}
	}
	// Collapse back-to-back identical inline tags ("</strong><strong>").
	$rich = str_replace( array( '</strong><strong>', '</em><em>' ), '', $rich );

	return array( 'text' => $text, 'html' => $html, 'rich' => $rich, 'images' => $images );
}

/** Split a paragraph's segments into visual lines at soft line breaks. */
function seobulkkit_blog_segs_to_lines( $segs ) {
	$lines = array( array() );
	foreach ( $segs as $s ) {
		if ( $s['img'] !== '' ) {
			$lines[ count( $lines ) - 1 ][] = $s;
			continue;
		}
		$parts = explode( "\n", $s['t'] );
		foreach ( $parts as $pi => $part ) {
			if ( $pi > 0 ) {
				$lines[] = array();
			}
			if ( $part !== '' ) {
				$c      = $s;
				$c['t'] = $part;
				$lines[ count( $lines ) - 1 ][] = $c;
			}
		}
	}
	$out = array();
	foreach ( $lines as $ls ) {
		$out[] = seobulkkit_blog_render_line( $ls );
	}
	return $out;
}

function seobulkkit_blog_docx_paragraph( $p, $ctx ) {
	$w     = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
	$style = '';
	$list  = '';

	foreach ( $p->children( $w ) as $k ) {
		if ( $k->getName() !== 'pPr' ) {
			continue;
		}
		$sid     = '';
		$outline = -1;
		$num_id  = '';
		$ilvl    = 0;
		foreach ( $k->children( $w ) as $pp ) {
			$pn = $pp->getName();
			$pa = $pp->attributes( $w );
			if ( $pn === 'pStyle' ) {
				$sid = isset( $pa['val'] ) ? (string) $pa['val'] : '';
			} elseif ( $pn === 'outlineLvl' ) {
				$outline = isset( $pa['val'] ) ? (int) $pa['val'] : -1;
			} elseif ( $pn === 'numPr' ) {
				foreach ( $pp->children( $w ) as $np ) {
					$na = $np->attributes( $w );
					if ( $np->getName() === 'numId' ) {
						$num_id = isset( $na['val'] ) ? (string) $na['val'] : '';
					} elseif ( $np->getName() === 'ilvl' ) {
						$ilvl = isset( $na['val'] ) ? (int) $na['val'] : 0;
					}
				}
			}
		}
		$sname = ( $sid !== '' && isset( $ctx['styles'][ $sid ] ) ) ? $ctx['styles'][ $sid ] : strtolower( $sid );
		if ( preg_match( '/^heading\s*([1-6])$/', $sname, $hm ) || preg_match( '/^heading\s*([1-6])$/i', $sid, $hm ) ) {
			$style = 'h' . $hm[1];
		} elseif ( $sname === 'title' ) {
			$style = 'h1';
		} elseif ( $outline >= 0 && $outline <= 5 ) {
			$style = 'h' . ( $outline + 1 );
		}
		if ( $style === '' ) {
			if ( $num_id !== '' && $num_id !== '0' ) {
				$list = ( isset( $ctx['num'][ $num_id ][ $ilvl ] ) ) ? $ctx['num'][ $num_id ][ $ilvl ] : 'ul';
			} elseif ( strpos( $sname, 'list bullet' ) !== false ) {
				$list = 'ul';
			} elseif ( strpos( $sname, 'list number' ) !== false ) {
				$list = 'ol';
			}
		}
	}

	$segs  = array();
	$field = array( 'stage' => 0, 'instr' => '', 'href' => '' );
	seobulkkit_blog_docx_collect( $p, $ctx['rels'], '', $segs, $field );

	return array(
		'type'  => 'p',
		'style' => $style,
		'list'  => $list,
		'lines' => seobulkkit_blog_segs_to_lines( $segs ),
	);
}

function seobulkkit_blog_docx_walk( $container, $ctx, &$blocks ) {
	$w = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
	foreach ( $container->children( $w ) as $el ) {
		$n = $el->getName();
		if ( $n === 'p' ) {
			$blocks[] = seobulkkit_blog_docx_paragraph( $el, $ctx );
		} elseif ( $n === 'tbl' ) {
			$rows = array();
			foreach ( $el->children( $w ) as $tr ) {
				if ( $tr->getName() !== 'tr' ) {
					continue;
				}
				$row = array();
				foreach ( $tr->children( $w ) as $tc ) {
					if ( $tc->getName() !== 'tc' ) {
						continue;
					}
					$cell = array();
					seobulkkit_blog_docx_walk( $tc, $ctx, $cell );
					$row[] = $cell;
				}
				if ( ! empty( $row ) ) {
					$rows[] = $row;
				}
			}
			$blocks[] = array( 'type' => 'table', 'rows' => $rows );
		} elseif ( in_array( $n, array( 'sdt', 'sdtContent', 'ins', 'customXml', 'smartTag' ), true ) ) {
			seobulkkit_blog_docx_walk( $el, $ctx, $blocks );
		}
	}
}

/**
 * Read a DOCX into an ordered list of blocks:
 *   array( 'type' => 'p', 'style' => ''|'h1'..'h6', 'list' => ''|'ul'|'ol', 'lines' => [...] )
 *   array( 'type' => 'table', 'rows' => [ [ cell-blocks, ... ], ... ] )
 */
function seobulkkit_blog_docx_blocks( $path ) {
	$xml = seobulkkit_docx_read_zip_entry( $path, 'word/document.xml' );
	if ( ! is_string( $xml ) || $xml === '' ) {
		return new WP_Error( 'no_doc', 'Could not open the DOCX file. Please re-save it as .docx from Word or Google Docs and try again.' );
	}
	$xml = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $xml );
	$doc = seobulkkit_docx_load_xml( $xml );
	if ( ! $doc ) {
		return new WP_Error( 'bad_xml', 'Could not read the DOCX. This tool needs the PHP DOM or SimpleXML extension on the server.' );
	}
	$w    = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
	$body = null;
	foreach ( $doc->children( $w ) as $c ) {
		if ( $c->getName() === 'body' ) {
			$body = $c;
			break;
		}
	}
	if ( ! $body ) {
		return new WP_Error( 'bad_xml', 'The DOCX has no readable document body.' );
	}
	$ctx = array(
		'rels'   => seobulkkit_blog_docx_rels( $path ),
		'styles' => seobulkkit_blog_docx_style_map( $path ),
		'num'    => seobulkkit_blog_docx_numbering( $path ),
	);
	$blocks = array();
	try {
		seobulkkit_blog_docx_walk( $body, $ctx, $blocks );
	} catch ( \Throwable $e ) {
		return new WP_Error( 'bad_xml', 'The DOCX could not be parsed.' );
	}
	return $blocks;
}

/** Flatten blocks (including table cells) to a plain list of lines. */
function seobulkkit_blog_flatten_lines( $blocks ) {
	$out = array();
	foreach ( $blocks as $b ) {
		if ( $b['type'] === 'table' ) {
			foreach ( $b['rows'] as $row ) {
				foreach ( $row as $cell ) {
					foreach ( seobulkkit_blog_flatten_lines( $cell ) as $ln ) {
						$out[] = $ln;
					}
				}
			}
			continue;
		}
		foreach ( $b['lines'] as $ln ) {
			$out[] = $ln;
		}
	}
	return $out;
}

/* ============================================================
 * BLOG OPTIMIZATION: SMALL TEXT HELPERS
 * ============================================================ */

/** Lower-case, tag-free, entity-decoded text with quotes/dashes/spaces unified, for comparisons. */
function seobulkkit_blog_norm_text( $s ) {
	$s = html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$s = str_replace(
		array( "\xC2\xA0", "\xE2\x80\x98", "\xE2\x80\x99", "\xE2\x80\x9C", "\xE2\x80\x9D", "\xE2\x80\x93", "\xE2\x80\x94", "\xE2\x80\x91", "\xE2\x80\x8B" ),
		array( ' ', "'", "'", '"', '"', '-', '-', '-', '' ),
		$s
	);
	$s = trim( preg_replace( '/\s+/', ' ', $s ) );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
}

/** First http(s) URL found in a string, with trailing sentence punctuation removed. */
function seobulkkit_blog_first_url( $s ) {
	if ( preg_match( '~https?://[^\s<>"\']+~i', (string) $s, $m ) ) {
		return rtrim( $m[0], '.,;:!?)' );
	}
	return '';
}

/**
 * True when a value is a status note rather than real content, e.g.
 * "Missing!", "Already!", "No Changes Require!", "Not published yet",
 * "Check after publishing." - these mean "nothing to apply here".
 */
function seobulkkit_blog_is_noop( $v ) {
	$v = seobulkkit_blog_norm_text( $v );
	$v = trim( $v, " \t\n\r.!-:" );
	if ( $v === '' ) {
		return true;
	}
	return (bool) preg_match( '/^(?:missing|already(?: given| added| present| exists?| there| done| optimi[sz]ed)?|no changes? (?:require|required|needed|need)|not published(?: yet)?|check after publish(?:ing)?|n\/?a|none|nil|same(?: as existing)?|ok|okay|good|fine|not required|not needed|not applicable|no change)$/', $v );
}

/**
 * Match a "Label: value" / "Label - value" / "Label-" line. $label_rx is a
 * regex alternation of accepted label spellings. The separator is required
 * so a label word at the start of an ordinary sentence is never misread.
 */
function seobulkkit_blog_label( $text, $label_rx, &$value ) {
	if ( preg_match( '/^\s*(?:' . $label_rx . ')\s*(?:[:\x{2013}\x{2014}-]+\s*|$)(.*)$/isu', $text, $m ) ) {
		$value = trim( $m[1] );
		return true;
	}
	return false;
}

/* ============================================================
 * BLOG OPTIMIZATION: SUGGESTION DOCUMENT PARSER
 * ============================================================ */

function seobulkkit_blog_empty_plan() {
	return array(
		'url'           => '',
		'category'      => '',
		'tags_raw'      => '',
		'tags'          => array(),
		'read_more'     => '',
		'meta_title'    => '',
		'meta_desc'     => '',
		'h1'            => '',
		'h1_existing'   => '',
		'has_h1_line'   => false,
		'cta'           => array( 'url' => '', 'text' => '', 'location' => '' ),
		'form'          => array( 'url' => '', 'shortcode' => '', 'location' => '' ),
		'links'         => array(),
		'new_image'     => array( 'url' => '', 'note' => '', 'file' => '', 'alt' => '', 'title' => '', 'btn_text' => '', 'btn_url' => '', 'location' => '' ),
		'featured_note' => '',
		'faq_note'      => '',
		'image_alts'    => array(),
		'schemas'       => array(),
	);
}

/**
 * Turn the lines of a Blog Optimization Suggestions document into a plan.
 * Screenshots are ignored: only text, hyperlinks, and the images that the
 * document explicitly offers as assets ("Image URL: Provided by team",
 * "Image: from the content document") are used.
 */
function seobulkkit_blog_parse_suggestions( $blocks ) {
	$plan        = seobulkkit_blog_empty_plan();
	$lines       = seobulkkit_blog_flatten_lines( $blocks );
	$section     = '';
	$sub         = 'new';
	$alt_idx     = -1;
	$link_idx    = -1;
	$pending     = null;
	$expect      = '';
	$schema_mode = '';
	$buf         = array();
	$val         = '';
	$t           = '';

	$set = function ( $path, $value, $append = false ) use ( &$plan ) {
		$ref = &$plan;
		foreach ( $path as $k ) {
			$ref = &$ref[ $k ];
		}
		$ref = ( $append && $ref !== '' ) ? $ref . ' ' . $value : $value;
	};
	$flush_schema = function () use ( &$plan, &$buf ) {
		$joined = implode( "\n", $buf );
		foreach ( preg_split( '~</script\s*>~i', $joined ) as $piece ) {
			$json = trim( preg_replace( '~<script\b[^>]*>~i', '', $piece ) );
			if ( $json !== '' && strpos( $json, '{' ) !== false ) {
				$plan['schemas'][] = $json;
			}
		}
		$buf = array();
	};
	$is = function ( $rx ) use ( &$t, &$val ) {
		return seobulkkit_blog_label( $t, $rx, $val );
	};
	$field = function ( $path, $kind = 'text' ) use ( &$val, &$pending, $set ) {
		if ( $kind === 'url' ) {
			$u = seobulkkit_blog_first_url( $val );
			if ( $u !== '' ) {
				$set( $path, $u );
				return;
			}
		} elseif ( $val !== '' ) {
			$set( $path, $val );
			return;
		}
		$pending = array( 'path' => $path, 'kind' => $kind, 'append' => false );
	};

	foreach ( $lines as $ln ) {
		$raw = str_replace( "\xC2\xA0", ' ', $ln['text'] );
		$t   = trim( $raw );

		// --- JSON-LD capture (between Start/End markers or <script> tags) ---
		if ( $schema_mode === 'marker' ) {
			if ( preg_match( '/^end\W*$/i', $t ) ) {
				$flush_schema();
				$schema_mode = '';
			} else {
				$buf[] = $raw;
			}
			continue;
		}
		if ( $schema_mode === 'script' ) {
			$buf[] = $raw;
			if ( stripos( $t, '</script' ) !== false ) {
				$flush_schema();
				$schema_mode = '';
			}
			continue;
		}
		if ( preg_match( '/^start\W*$/i', $t ) ) {
			$schema_mode = 'marker';
			$buf         = array();
			$pending     = null;
			$expect      = '';
			continue;
		}
		if ( stripos( $t, '<script' ) !== false && stripos( $t, 'ld+json' ) !== false ) {
			$buf     = array( $raw );
			$pending = null;
			$expect  = '';
			if ( stripos( $t, '</script' ) !== false ) {
				$flush_schema();
			} else {
				$schema_mode = 'script';
			}
			continue;
		}

		// --- Embedded images: only kept when the document offered one as an asset ---
		if ( ! empty( $ln['images'] ) ) {
			if ( $expect === 'new' && $plan['new_image']['file'] === '' ) {
				$plan['new_image']['file'] = $ln['images'][0];
			} elseif ( strpos( $expect, 'alt:' ) === 0 ) {
				$ai = (int) substr( $expect, 4 );
				if ( isset( $plan['image_alts'][ $ai ] ) && $plan['image_alts'][ $ai ]['file'] === '' ) {
					$plan['image_alts'][ $ai ]['file'] = $ln['images'][0];
				}
			}
		}
		if ( $t === '' ) {
			continue;
		}
		if ( preg_match( '/^[\*\-_=~#]{5,}$/', $t ) ) {
			$pending = null;
			$expect  = '';
			continue;
		}

		// Any recognised label ends a pending value; a non-label line continues it.
		$prev_pending = $pending;
		$prev_expect  = $expect;
		$pending      = null;
		$expect       = '';
		$img_path     = ( $sub === 'alt' && $alt_idx >= 0 ) ? array( 'image_alts', $alt_idx ) : array( 'new_image' );

		if ( $is( 'Blog URL|Blog Post URL|Post URL|Page URL' ) ) {
			$field( array( 'url' ), 'url' );
		} elseif ( $is( 'Additional Suggestions?' ) ) {
			$section = 'additional';
		} elseif ( $is( 'Existing Categor(?:y|ies)' ) ) {
			$section = 'additional';
		} elseif ( $is( 'Suggested Categor(?:y|ies)' ) ) {
			$field( array( 'category' ) );
		} elseif ( $is( 'Category' ) ) {
			$section = 'additional';
		} elseif ( $is( 'Tag Suggestions?(?:\s*\([^)]*\))?|Suggested Tags?' ) ) {
			$field( array( 'tags_raw' ) );
		} elseif ( $is( 'Read More Suggestions?' ) ) {
			$field( array( 'read_more' ) );
		} elseif ( $is( 'Meta Suggestions?' ) ) {
			$section = 'meta';
		} elseif ( $is( 'Existing (?:Meta )?Title' ) ) {
			$section = 'meta';
		} elseif ( $is( 'Suggested (?:Meta )?Title' ) ) {
			$field( array( 'meta_title' ) );
		} elseif ( $is( 'Existing (?:Meta )?Description' ) ) {
			$section = 'meta';
		} elseif ( $is( 'Suggested (?:Meta )?Description' ) ) {
			$field( array( 'meta_desc' ) );
		} elseif ( $is( 'Heading Tags?' ) ) {
			$section = 'meta';
		} elseif ( $is( 'H1 Existing|Existing H1' ) ) {
			$field( array( 'h1_existing' ) );
		} elseif ( $is( 'Suggested H1|H1 Suggested' ) ) {
			$plan['has_h1_line'] = true;
			$field( array( 'h1' ) );
		} elseif ( $is( 'Suggested Call to Action Button|Call to Action Button Suggestions?|Suggested CTA(?: Button)?' ) ) {
			$section = 'cta';
		} elseif ( $is( 'Suggested Contact(?: Us)? Form|Contact(?: Us)? Form Suggestions?' ) ) {
			$section = 'form';
		} elseif ( $is( 'Internal Linking Suggestions?|Interlinking Suggestions?|Internal Link Suggestions?' ) ) {
			$section = 'links';
		} elseif ( $is( 'Image Optimization Suggestions?' ) ) {
			$section = 'images';
			$sub     = 'new';
		} elseif ( $is( 'Structured Data|FAQ\W{0,3}s? Schema|(?:Article|Blog ?Posting|Blog) Schema|Schema(?: Markup)?' ) ) {
			$section = 'schema';
			// When the line carries a plain-text note (not JSON), store it as faq_note.
			if ( $val !== '' && strpos( $val, '{' ) === false ) {
				$plan['faq_note'] = $val;
			}
		} elseif ( $is( 'Screenshots?' ) ) {
			$section = $section; // screenshots carry no machine-readable instruction.
		} elseif ( $section === 'cta' && $is( 'Reference URL|Button URL|Button Link|CTA URL|CTA Link' ) ) {
			$field( array( 'cta', 'url' ), 'url' );
		} elseif ( $section === 'cta' && $is( '(?:Call to Action |CTA )?Button Text|CTA Text' ) ) {
			$field( array( 'cta', 'text' ) );
		} elseif ( $section === 'cta' && $is( '(?:Call to Action |CTA )?(?:Button )?(?:Location|Placement)(?: Suggestion)?' ) ) {
			$field( array( 'cta', 'location' ) );
		} elseif ( $section === 'form' && $is( '(?:Form )?Shortcode' ) ) {
			$field( array( 'form', 'shortcode' ) );
		} elseif ( $section === 'form' && $is( 'Contact(?: Us)?(?: Form)? Placement(?: Suggestion)?|(?:Form )?(?:Placement|Location)(?: Suggestion)?' ) ) {
			$field( array( 'form', 'location' ) );
		} elseif ( $section === 'form' && $is( 'URL|Contact(?: Us)?(?: Page)? URL|Form URL' ) ) {
			$field( array( 'form', 'url' ), 'url' );
		} elseif ( $section === 'links' && $is( 'Find(?: With)?' ) ) {
			$link_idx++;
			$plan['links'][ $link_idx ] = array( 'find' => $val, 'replace' => '' );
			$pending = array( 'path' => array( 'links', $link_idx, 'find' ), 'kind' => 'text', 'append' => true );
		} elseif ( $section === 'links' && $link_idx >= 0 && $is( 'Replace(?: With)?' ) ) {
			$plan['links'][ $link_idx ]['replace'] = trim( preg_replace( '/^\s*Replace(?:\s+With)?\s*[:\x{2013}\x{2014}-]+\s*/iu', '', $ln['html'] ) );
			$pending = array( 'path' => array( 'links', $link_idx, 'replace' ), 'kind' => 'html', 'append' => true );
		} elseif ( $section === 'images' && $is( 'Featured Image Suggestions?' ) ) {
			$plan['featured_note'] = $val;
		} elseif ( $section === 'images' && $is( 'Featured Image' ) ) {
			$alt_idx++;
			$plan['image_alts'][ $alt_idx ] = array( 'kind' => 'featured', 'n' => 0, 'url' => '', 'note' => '', 'file' => '', 'alt' => '', 'from_doc' => false );
			$sub = 'alt';
		} elseif ( $section === 'images' && preg_match( '/^Content Image\s*#?\s*(\d*)\s*[:\x{2013}\x{2014}-]*\s*$/iu', $t, $cm ) ) {
			$alt_idx++;
			$plan['image_alts'][ $alt_idx ] = array( 'kind' => 'content', 'n' => ( $cm[1] !== '' ) ? (int) $cm[1] : 0, 'url' => '', 'note' => '', 'file' => '', 'alt' => '', 'from_doc' => false );
			$sub = 'alt';
		} elseif ( $section === 'images' && $is( 'Image URL' ) ) {
			$u = ( preg_match( '~^https?://~i', $val ) ) ? seobulkkit_blog_first_url( $val ) : '';
			if ( $u !== '' ) {
				$set( array_merge( $img_path, array( 'url' ) ), $u );
			} else {
				if ( $val !== '' ) {
					$set( array_merge( $img_path, array( 'note' ) ), $val );
				} else {
					$pending = array( 'path' => $img_path, 'kind' => 'imgurl', 'append' => false );
				}
				$expect = ( $sub === 'alt' && $alt_idx >= 0 ) ? 'alt:' . $alt_idx : 'new';
			}
		} elseif ( $section === 'images' && $sub === 'alt' && $alt_idx >= 0 && $is( 'Image' ) ) {
			$plan['image_alts'][ $alt_idx ]['from_doc'] = true;
			$plan['image_alts'][ $alt_idx ]['note']     = $val;
			$expect = 'alt:' . $alt_idx;
		} elseif ( $section === 'images' && $is( 'Existing (?:Image )?Alt(?: Text)?' ) ) {
			$section = 'images';
		} elseif ( $section === 'images' && $is( 'Suggested (?:Image )?Alt(?: Text)?' ) ) {
			$field( array_merge( $img_path, array( 'alt' ) ) );
		} elseif ( $section === 'images' && $is( 'Suggested (?:Image )?Title(?: Attribute)?|Title Attribute' ) ) {
			$field( array( 'new_image', 'title' ) );
		} elseif ( $section === 'images' && $is( 'Clickable Button' ) ) {
			if ( preg_match( '/[\x{201C}"]([^\x{201D}"]{2,80})[\x{201D}"]/u', $val, $q ) || preg_match( '/\x{2018}([^\x{2019}]{2,80})\x{2019}/u', $val, $q ) ) {
				$plan['new_image']['btn_text'] = trim( $q[1] );
			}
			$u = seobulkkit_blog_first_url( $val );
			if ( $u !== '' ) {
				$plan['new_image']['btn_url'] = $u;
			}
		} elseif ( $section === 'images' && $is( 'Button Text' ) ) {
			$field( array( 'new_image', 'btn_text' ) );
		} elseif ( $section === 'images' && $is( 'Link|Button Link|Button URL' ) ) {
			$field( array( 'new_image', 'btn_url' ), 'url' );
		} elseif ( $section === 'images' && $is( '(?:Image )?Placement(?: Suggestion)?|Image Location' ) ) {
			$field( array( 'new_image', 'location' ) );
		} else {
			// Not a label: continue whichever value is still open.
			$pending = $prev_pending;
			$expect  = $prev_expect;
			if ( $pending ) {
				$kind = $pending['kind'];
				if ( $kind === 'url' ) {
					$u = seobulkkit_blog_first_url( $t );
					if ( $u !== '' ) {
						$set( $pending['path'], $u );
						$pending = null;
					}
				} elseif ( $kind === 'imgurl' ) {
					if ( preg_match( '~^https?://~i', $t ) ) {
						$set( array_merge( $pending['path'], array( 'url' ) ), seobulkkit_blog_first_url( $t ) );
						$expect = '';
					} else {
						$set( array_merge( $pending['path'], array( 'note' ) ), $t );
					}
					$pending = null;
				} elseif ( $kind === 'html' ) {
					$set( $pending['path'], trim( $ln['html'] ), true );
				} else {
					$set( $pending['path'], $t, $pending['append'] );
					if ( ! $pending['append'] ) {
						$pending = null;
					}
				}
			}
		}
	}
	if ( $schema_mode !== '' ) {
		$flush_schema();
	}

	// --- Clean up ---
	foreach ( array( 'category', 'meta_title', 'meta_desc', 'h1', 'h1_existing' ) as $k ) {
		if ( seobulkkit_blog_is_noop( $plan[ $k ] ) ) {
			$plan[ $k ] = '';
		}
	}
	if ( ! seobulkkit_blog_is_noop( $plan['tags_raw'] ) ) {
		foreach ( preg_split( '/\s*[,;]\s*/', $plan['tags_raw'] ) as $tag ) {
			$tag = trim( $tag, " \t." );
			if ( $tag !== '' ) {
				$plan['tags'][] = $tag;
			}
		}
	}
	$links = array();
	foreach ( $plan['links'] as $l ) {
		$l['find']    = trim( $l['find'] );
		$l['replace'] = trim( $l['replace'] );
		if ( $l['find'] !== '' && $l['replace'] !== '' ) {
			$links[] = $l;
		}
	}
	$plan['links'] = $links;

	$alts      = array();
	$content_n = 0;
	foreach ( $plan['image_alts'] as $a ) {
		if ( $a['kind'] === 'content' ) {
			$content_n++;
			if ( $a['n'] < 1 ) {
				$a['n'] = $content_n;
			}
		}
		if ( seobulkkit_blog_is_noop( $a['alt'] ) ) {
			continue;
		}
		$alts[] = $a;
	}
	$plan['image_alts'] = $alts;

	foreach ( array( 'location' ) as $k ) {
		foreach ( array( 'cta', 'form', 'new_image' ) as $grp ) {
			$plan[ $grp ][ $k ] = trim( $plan[ $grp ][ $k ] );
		}
	}
	if ( seobulkkit_blog_is_noop( $plan['new_image']['alt'] ) ) {
		$plan['new_image']['alt'] = '';
	}
	if ( seobulkkit_blog_is_noop( $plan['new_image']['title'] ) ) {
		$plan['new_image']['title'] = '';
	}
	if ( preg_match( '/(\[[a-z0-9_-]+[^\]]*\])/i', $plan['form']['shortcode'], $sm ) ) {
		$plan['form']['shortcode'] = $sm[1];
	} else {
		$plan['form']['shortcode'] = '';
	}

	return $plan;
}


// ============================================================
// BLOG OPTIMIZATION MODULE - PART 2: HELPERS + RUNNER
// ============================================================

/* ============================================================
 * BLOG OPTIMIZATION: MATCHING, PLACEMENT, BUILDERS, RUNNER
 * ============================================================ */

define( 'SEOBULKKIT_BLOG_SRC_URL_META', '_seobulkkit_blog_src_url' );

/** Build a tolerant regex from plain text; returns false when empty. */
function seobulkkit_blog_tolerant_rx( $text ) {
	$t = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$t = str_replace(
		array( "\xC2\xA0", "\xE2\x80\x98", "\xE2\x80\x99", "\xE2\x80\x9C", "\xE2\x80\x9D", "\xE2\x80\x93", "\xE2\x80\x94", "\xE2\x80\x91", "\xE2\x80\x8B" ),
		array( ' ', "'", "'", '"', '"', '-', '-', '-', '' ),
		$t
	);
	$t = trim( preg_replace( '/\s+/', ' ', $t ) );
	if ( $t === '' ) {
		return false;
	}
	$words = preg_split( '/\s+/', $t, -1, PREG_SPLIT_NO_EMPTY );
	$parts = array();
	foreach ( $words as $w ) {
		$chars = preg_split( '//u', $w, -1, PREG_SPLIT_NO_EMPTY );
		$p     = '';
		foreach ( $chars as $c ) {
			if ( $c === '"' || $c === "'" ) {
				$p .= '(?:\'|"|\xe2\x80\x98|\xe2\x80\x99|\xe2\x80\x9c|\xe2\x80\x9d)';
			} elseif ( $c === '-' ) {
				$p .= '(?:-|\xe2\x80\x93|\xe2\x80\x94)';
			} else {
				$p .= preg_quote( $c, '/' );
			}
		}
		$parts[] = $p;
	}
	$it  = '</?(?:strong|b|em|i|span|mark)[^>]{0,100}>';
	$gap = '(?:(?:' . $it . '|\xe2\x80\x8b)*)';
	return implode( $gap . '\s+' . $gap, $parts );
}

/** Extract href + anchor plain text from replace HTML (which contains one <a> tag). */
function seobulkkit_blog_link_extract( $html ) {
	if ( ! preg_match( '/<a\b[^>]*\bhref=["\']([^"\']{4,})["\'][^>]*>(.*?)<\/a>/is', $html, $m ) ) {
		return false;
	}
	return array(
		'href'   => html_entity_decode( $m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'anchor' => wp_strip_all_tags( $m[2] ),
	);
}

/**
 * Find a sentence in $content (tolerant match) and wrap the anchor phrase in <a>.
 * Returns 'applied'|'already'|'not_found'|'anchor_missing'.
 */
function seobulkkit_blog_apply_link( &$content, $find_text, $anchor_text, $href, $dry ) {
	$rx = seobulkkit_blog_tolerant_rx( $find_text );
	if ( ! $rx ) {
		return 'not_found';
	}
	if ( ! preg_match( '/' . $rx . '/ui', $content, $sm, PREG_OFFSET_CAPTURE ) ) {
		return 'not_found';
	}
	$matched = $sm[0][0];
	$offset  = $sm[0][1];

	// Already linked anywhere in the matched span?
	if ( preg_match( '/<a\b[^>]*href[^>]*>/i', $matched ) ) {
		return 'already';
	}
	// Find anchor phrase within match
	$arx = seobulkkit_blog_tolerant_rx( $anchor_text );
	if ( ! $arx || ! preg_match( '/' . $arx . '/ui', $matched ) ) {
		return 'anchor_missing';
	}
	if ( $dry ) {
		return 'applied';
	}
	$safe_href = esc_url( $href );
	$replaced  = preg_replace_callback(
		'/' . $arx . '/ui',
		function ( $am ) use ( $safe_href ) {
			return '<a href="' . $safe_href . '">' . $am[0] . '</a>';
		},
		$matched,
		1
	);
	$content = substr( $content, 0, $offset ) . $replaced . substr( $content, $offset + strlen( $matched ) );
	return 'applied';
}

/** Apply a link in Elementor data via the FNR JSON path. Returns same codes as seobulkkit_blog_apply_link. */
function seobulkkit_blog_link_via_elementor( $post_id, $find_text, $anchor_text, $href, $dry ) {
	$el_raw = get_post_meta( $post_id, '_elementor_data', true );
	if ( ! $el_raw ) {
		return 'not_found';
	}
	$find_norm  = seobulkkit_blog_norm_text( $find_text );
	$anchor_norm = seobulkkit_blog_norm_text( $anchor_text );
	// Search plain text in the full JSON
	if ( strpos( strtolower( $el_raw ), strtolower( $find_norm ) ) === false ) {
		return 'not_found';
	}
	if ( strpos( $el_raw, '<a href' ) !== false ) {
		// Rough check: does the anchor appear already linked?
		if ( preg_match( '/"' . preg_quote( $anchor_norm, '/' ) . '"/i', $el_raw ) ) {
			return 'already';
		}
	}
	if ( $dry ) {
		return 'applied';
	}
	// Build JSON-safe find/replace
	$find_json = substr( wp_json_encode( $find_text ), 1, -1 );
	$link_html = '<a href="' . esc_url( $href ) . '">' . esc_html( $anchor_text ) . '</a>';
	$rep_text  = str_replace( $anchor_text, $link_html, $find_text );
	$rep_json  = substr( wp_json_encode( $rep_text ), 1, -1 );
	$count     = 0;
	$new_el    = seobulkkit_fnr_replace( $find_json, $rep_json, $el_raw, false, $count );
	if ( $count > 0 ) {
		update_post_meta( $post_id, '_elementor_data', wp_slash( $new_el ) );
		update_post_meta( $post_id, '_elementor_css', '' );
		return 'applied';
	}
	return 'not_found';
}

/**
 * Extract positioning units from post content.
 * Each unit: array( 'type' => 'heading'|'paragraph'|'other', 'level' => int, 'text' => string, 'start' => int, 'end' => int )
 */
function seobulkkit_blog_content_units( $content ) {
	$units = array();
	if ( has_blocks( $content ) ) {
		// Collect paragraph and heading blocks
		preg_match_all( '/<!--\s*wp:paragraph\b[^>]*-->([\s\S]*?)<!--\s*\/wp:paragraph\s*-->/i', $content, $pm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $pm as $bm ) {
			$units[] = array(
				'type'  => 'paragraph',
				'level' => 0,
				'text'  => seobulkkit_blog_norm_text( $bm[1][0] ),
				'start' => $bm[0][1],
				'end'   => $bm[0][1] + strlen( $bm[0][0] ),
			);
		}
		preg_match_all( '/<!--\s*wp:heading([^-]|-(?!-))*-->([\s\S]*?)<!--\s*\/wp:heading\s*-->/i', $content, $hm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $hm as $bm ) {
			$lvl = 2;
			if ( preg_match( '/level["\s:]+(\d)/', $bm[0][0], $lm ) ) {
				$lvl = (int) $lm[1];
			} elseif ( preg_match( '/<h(\d)/i', $bm[0][0], $lm ) ) {
				$lvl = (int) $lm[1];
			}
			$units[] = array(
				'type'  => 'heading',
				'level' => $lvl,
				'text'  => seobulkkit_blog_norm_text( $bm[0][0] ),
				'start' => $bm[0][1],
				'end'   => $bm[0][1] + strlen( $bm[0][0] ),
			);
		}
	} else {
		preg_match_all( '/<(h[1-6]|p)\b[^>]*>([\s\S]*?)<\/\1\s*>/i', $content, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $m as $bm ) {
			$tag = strtolower( $bm[1][0] );
			$lvl = ( $tag[0] === 'h' ) ? (int) $tag[1] : 0;
			$units[] = array(
				'type'  => ( $tag[0] === 'h' ? 'heading' : 'paragraph' ),
				'level' => $lvl,
				'text'  => seobulkkit_blog_norm_text( $bm[2][0] ),
				'start' => $bm[0][1],
				'end'   => $bm[0][1] + strlen( $bm[0][0] ),
			);
		}
	}
	usort( $units, function ( $a, $b ) { return $a['start'] - $b['start']; } );
	return $units;
}

/**
 * Resolve a placement instruction to an insertion offset in $content.
 * Returns array( 'offset' => int, 'after' => bool, 'hint' => string ) or false.
 */
function seobulkkit_blog_resolve_placement( $content, $location ) {
	if ( empty( $location ) || seobulkkit_blog_is_noop( $location ) ) {
		return false;
	}
	$loc   = seobulkkit_blog_norm_text( $location );
	$units = seobulkkit_blog_content_units( $content );
	if ( empty( $units ) ) {
		return false;
	}
	$paras = array_values( array_filter( $units, function ( $u ) { return $u['type'] === 'paragraph'; } ) );
	$heads = array_values( array_filter( $units, function ( $u ) { return $u['type'] === 'heading'; } ) );
	$last  = $units[ count( $units ) - 1 ];

	// "end of post" / "bottom" / "after last paragraph"
	if ( preg_match( '/\b(?:end|bottom|after the last|after last)\b/', $loc ) ) {
		return array( 'offset' => $last['end'], 'after' => true, 'hint' => 'End of post' );
	}
	// "start of post" / "beginning" / "top"
	if ( preg_match( '/\b(?:start|beginning|top)\b/', $loc ) ) {
		return array( 'offset' => $units[0]['start'], 'after' => false, 'hint' => 'Start of post' );
	}
	// "near the end" / "close to the end" / "near the bottom"
	if ( preg_match( '/\bnear(?: the)? (?:end|bottom)\b/', $loc ) ) {
		$idx = max( 0, count( $units ) - 2 );
		return array( 'offset' => $units[ $idx ]['end'], 'after' => true, 'hint' => 'Near end of post' );
	}
	// "middle" / "center"
	if ( preg_match( '/\b(?:middle|center)\b/', $loc ) ) {
		$mid = (int) floor( count( $units ) / 2 );
		return array( 'offset' => $units[ $mid ]['end'], 'after' => true, 'hint' => 'Middle of post' );
	}

	// Extract quoted text: 'below/after the paragraph "some text"'
	if ( preg_match( '/(?:below|after|above|before)\s+(?:the\s+)?(?:paragraph\s+)?["\x{201c}](.+?)["\x{201d}]/iu', $location, $qm ) ) {
		$needle = seobulkkit_blog_norm_text( $qm[1] );
		$after  = ! preg_match( '/\b(?:above|before)\b/', $loc );
		foreach ( $units as $u ) {
			if ( strpos( $u['text'], $needle ) !== false ) {
				return array( 'offset' => $after ? $u['end'] : $u['start'], 'after' => $after, 'hint' => 'Quoted text match' );
			}
		}
	}

	// "below/after/above/before the heading about X" / "below heading X"
	$after_heading = preg_match( '/\b(?:below|after|under)\b/', $loc );
	$is_heading_ref = preg_match( '/\b(?:heading|section|h[1-6])\b/', $loc );
	if ( $is_heading_ref ) {
		// Extract keywords from location (strip leading instruction words)
		$keywords = preg_replace( '/^.*?\b(?:about|regarding|on|entitled?|titled?|called?|containing|with(?:\s+the\s+text)?)\s+/i', '', $location );
		$keywords = preg_replace( '/^.*?\bheading\b\s*/i', '', $keywords );
		$keywords = seobulkkit_blog_norm_text( $keywords );
		$kwords   = array_filter( preg_split( '/\s+/', $keywords ), function ( $w ) { return strlen( $w ) > 3; } );
		$best     = null;
		$best_sc  = 0;
		foreach ( $heads as $h ) {
			$sc = 0;
			foreach ( $kwords as $kw ) {
				if ( strpos( $h['text'], $kw ) !== false ) {
					$sc++;
				}
			}
			if ( $sc > $best_sc ) {
				$best_sc = $sc;
				$best    = $h;
			}
		}
		if ( $best && $best_sc > 0 ) {
			return array( 'offset' => $after_heading ? $best['end'] : $best['start'], 'after' => (bool) $after_heading, 'hint' => 'Heading keyword match' );
		}
	}

	// "after/below paragraph N" / "below the 2nd paragraph"
	if ( preg_match( '/\b(?:after|below)\b.*?\b(\d+)(?:st|nd|rd|th)?\s+paragraph\b/i', $location, $nm ) ) {
		$n = (int) $nm[1];
		if ( isset( $paras[ $n - 1 ] ) ) {
			return array( 'offset' => $paras[ $n - 1 ]['end'], 'after' => true, 'hint' => "After paragraph {$n}" );
		}
	}
	// "after the main content" / "below the main content"
	if ( preg_match( '/\b(?:main content|body content|article body)\b/', $loc ) ) {
		return array( 'offset' => $last['end'], 'after' => true, 'hint' => 'After main content' );
	}

	// Generic keyword scan over all units (fallback)
	$kwords = array_filter( preg_split( '/\s+/', $loc ), function ( $w ) { return strlen( $w ) > 4; } );
	$after  = ! preg_match( '/\b(?:above|before)\b/', $loc );
	$best   = null;
	$best_sc = 0;
	foreach ( $units as $u ) {
		$sc = 0;
		foreach ( $kwords as $kw ) {
			if ( strpos( $u['text'], $kw ) !== false ) {
				$sc++;
			}
		}
		if ( $sc > $best_sc ) {
			$best_sc = $sc;
			$best    = $u;
		}
	}
	if ( $best && $best_sc >= 2 ) {
		return array( 'offset' => $after ? $best['end'] : $best['start'], 'after' => $after, 'hint' => 'Fuzzy text match' );
	}

	return false;
}

/** Insert $html into $content at byte offset. */
function seobulkkit_blog_insert_at( $content, $offset, $html ) {
	return substr( $content, 0, $offset ) . "\n" . $html . "\n" . substr( $content, $offset );
}

/** Gutenberg button block HTML. */
function seobulkkit_blog_button_block( $text, $url, $is_gutenberg ) {
	$safe = esc_url( $url );
	$esc  = esc_html( $text );
	if ( $is_gutenberg ) {
		return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"{$safe}\">{$esc}</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";
	}
	return "<p><a href=\"{$safe}\" class=\"button\">{$esc}</a></p>";
}

/** Gutenberg shortcode block / classic shortcode. */
function seobulkkit_blog_form_block( $shortcode, $is_gutenberg ) {
	$esc = esc_html( $shortcode );
	if ( $is_gutenberg ) {
		return "<!-- wp:shortcode -->\n{$shortcode}\n<!-- /wp:shortcode -->";
	}
	return $shortcode;
}

/** Gutenberg image block / classic img for a sideloaded attachment. */
function seobulkkit_blog_image_block( $att_id, $alt, $title, $is_gutenberg ) {
	$src = wp_get_attachment_url( $att_id );
	if ( ! $src ) {
		return '';
	}
	$esc_alt   = esc_attr( $alt );
	$esc_title = esc_attr( $title );
	$esc_src   = esc_url( $src );
	if ( $is_gutenberg ) {
		$attrs = array( 'id' => $att_id, 'sizeSlug' => 'full', 'linkDestination' => 'none' );
		$json  = wp_json_encode( $attrs );
		$tc    = ( $title !== '' ) ? " title=\"{$esc_title}\"" : '';
		return "<!-- wp:image {$json} -->\n<figure class=\"wp-block-image size-full\"><img src=\"{$esc_src}\" alt=\"{$esc_alt}\"{$tc} class=\"wp-image-{$att_id}\"/></figure>\n<!-- /wp:image -->";
	}
	$tc = ( $title !== '' ) ? " title=\"{$esc_title}\"" : '';
	return "<img src=\"{$esc_src}\" alt=\"{$esc_alt}\"{$tc} />";
}

/**
 * Sideload an image from a URL or from an embedded DOCX ZIP entry.
 * Returns attachment ID (int) or WP_Error.
 */
function seobulkkit_blog_sideload( $url, $zip_path, $zip_entry, $post_id, $alt, $title ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$src_key = $url ? $url : ( $zip_path . '::' . $zip_entry );
	$hash    = md5( $src_key );

	// Deduplicate: has this source already been sideloaded?
	$existing = get_posts( array(
		'post_type'   => 'attachment',
		'numberposts' => 1,
		'meta_key'    => SEOBULKKIT_BLOG_SRC_URL_META,
		'meta_value'  => $hash,
		'fields'      => 'ids',
	) );
	if ( ! empty( $existing ) ) {
		$att_id = $existing[0];
		// Update alt + title if requested.
		if ( $alt !== '' ) {
			update_post_meta( $att_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
		}
		if ( $title !== '' ) {
			wp_update_post( array( 'ID' => $att_id, 'post_title' => sanitize_text_field( $title ) ) );
		}
		return $att_id;
	}

	$tmp = null;
	if ( $url ) {
		// Download from URL to a temp file.
		$tmp = download_url( $url );
		if ( is_wp_error( $tmp ) ) {
			return $tmp;
		}
		$basename = basename( wp_parse_url( $url, PHP_URL_PATH ) );
	} else {
		// Extract from DOCX ZIP.
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'no_zip', 'ZipArchive is not available on this server.' );
		}
		$z = new ZipArchive();
		if ( true !== $z->open( $zip_path ) ) {
			return new WP_Error( 'zip_open', 'Could not open the DOCX file to extract the image.' );
		}
		$img_data = $z->getFromName( $zip_entry );
		$z->close();
		if ( false === $img_data ) {
			return new WP_Error( 'zip_entry', 'Image entry not found in the DOCX.' );
		}
		$ext     = pathinfo( $zip_entry, PATHINFO_EXTENSION );
		$ext     = strtolower( $ext ? $ext : 'jpg' );
		$tmpfile = seobulkkit_upload_subdir() . '/tmp-' . uniqid() . '.' . $ext;
		$upload  = wp_upload_dir();
		$tmpfile = trailingslashit( $upload['basedir'] ) . $tmpfile;
		global $wp_filesystem;
		if ( empty( $wp_filesystem ) ) {
			WP_Filesystem();
		}
		$wp_filesystem->put_contents( $tmpfile, $img_data );
		$tmp      = $tmpfile;
		$basename = basename( $zip_entry );
	}

	$file_array = array(
		'name'     => sanitize_file_name( $basename ),
		'tmp_name' => $tmp,
	);
	$att_id = media_handle_sideload( $file_array, $post_id, $title ? $title : '' );
	if ( is_file( $tmp ) ) {
		@unlink( $tmp );
	}
	if ( is_wp_error( $att_id ) ) {
		return $att_id;
	}
	if ( $alt !== '' ) {
		update_post_meta( $att_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
	}
	update_post_meta( $att_id, SEOBULKKIT_BLOG_SRC_URL_META, $hash );
	return $att_id;
}

/** Detect which page builder (if any) owns this post. Returns 'none'|'elementor'|'divi'|'wpbakery'|'beaver'|'bricks'|'other'. */
function seobulkkit_blog_detect_builder( $post_id ) {
	$em = get_post_meta( $post_id, '_elementor_edit_mode', true );
	if ( $em === 'builder' ) {
		return 'elementor';
	}
	$c = get_post_field( 'post_content', $post_id );
	if ( strpos( $c, '[et_pb_' ) !== false ) {
		return 'divi';
	}
	if ( strpos( $c, '[vc_row' ) !== false ) {
		return 'wpbakery';
	}
	if ( strpos( $c, '[fl_builder_insert_layout' ) !== false ) {
		return 'beaver';
	}
	if ( preg_match( '/<div[^>]+bricks-/i', $c ) ) {
		return 'bricks';
	}
	return 'none';
}

/** Find a known form shortcode in the content of the contact page. Returns shortcode string or ''. */
function seobulkkit_blog_find_form_shortcode( $contact_url ) {
	$patterns = array(
		'contact-form-7' => '/\[contact-form-7[^\]]*\]/i',
		'wpforms'        => '/\[wpforms[^\]]*\]/i',
		'gravityforms'   => '/\[gravityform[^\]]*\]/i',
		'fluentform'     => '/\[fluentform[^\]]*\]/i',
		'ninja-forms'    => '/\[ninja_form[^\]]*\]/i',
		'formidable'     => '/\[formidable[^\]]*\]/i',
		'forminator'     => '/\[forminator_form[^\]]*\]/i',
	);
	$resolved = seobulkkit_meta_resolve_url( $contact_url );
	if ( ! $resolved ) {
		return '';
	}
	$post = get_post( $resolved['id'] );
	if ( ! $post ) {
		return '';
	}
	$haystack = $post->post_content;
	// Also check Elementor data
	$el = get_post_meta( $resolved['id'], '_elementor_data', true );
	if ( $el ) {
		$haystack .= ' ' . $el;
	}
	foreach ( $patterns as $pat ) {
		if ( preg_match( $pat, $haystack, $m ) ) {
			return $m[0];
		}
	}
	return '';
}

/** Save a JSON-LD schema string to the post's schema meta, replacing any existing entry of the same @type. */
function seobulkkit_blog_schema_save( $post_id, $json_string ) {
	$json_string = trim( $json_string );
	$decoded     = json_decode( $json_string, true );
	if ( ! is_array( $decoded ) ) {
		return false;
	}
	$type = isset( $decoded['@type'] ) ? $decoded['@type'] : '';
	$meta_key   = SEOBULKKIT_SCHEMA_META_KEY;
	$existing   = get_post_meta( $post_id, $meta_key, true );
	if ( ! is_array( $existing ) ) {
		$existing = array();
	}
	// Remove existing entry of this @type.
	foreach ( $existing as $k => $v ) {
		$d = json_decode( $v, true );
		if ( is_array( $d ) && isset( $d['@type'] ) && $d['@type'] === $type ) {
			unset( $existing[ $k ] );
		}
	}
	$existing   = array_values( $existing );
	$existing[] = seobulkkit_schema_normalize_json_whitespace( $json_string );
	return update_post_meta( $post_id, $meta_key, wp_slash( wp_json_encode( $existing ) ) );
}

/**
 * Convert content DOCX blocks to Gutenberg (or classic) HTML.
 * Content-doc images are sideloaded using the image_alts from $plan.
 */
function seobulkkit_blog_convert_content( $blocks, $plan, $post_id, $zip_path ) {
	$is_gutenberg = use_block_editor_for_post_type( 'post' );
	$html         = '';
	$img_idx      = 0; // counts embedded images encountered so far

	foreach ( $blocks as $b ) {
		if ( $b['type'] === 'table' ) {
			$html .= seobulkkit_blog_table_to_html( $b, $is_gutenberg );
			continue;
		}
		// paragraph block
		$lines = $b['lines'];
		if ( empty( $lines ) ) {
			continue;
		}
		// Collect all images in this paragraph block
		$imgs = array();
		foreach ( $lines as $ln ) {
			foreach ( $ln['images'] as $entry ) {
				$imgs[] = $entry;
			}
		}
		if ( ! empty( $imgs ) ) {
			foreach ( $imgs as $entry ) {
				// Find matching plan alt entry
				$alt   = '';
				$title = '';
				foreach ( $plan['image_alts'] as $ia ) {
					if ( $ia['kind'] === 'content' && $ia['from_doc'] && $ia['file'] === $entry ) {
						$alt   = $ia['alt'];
						$title = '';
						break;
					}
				}
				$img_idx++;
				// Try to match by sequential index
				if ( $alt === '' ) {
					foreach ( $plan['image_alts'] as $ia ) {
						if ( $ia['kind'] === 'content' && $ia['from_doc'] && $ia['n'] === $img_idx ) {
							$alt = $ia['alt'];
							break;
						}
					}
				}
				$att_id = seobulkkit_blog_sideload( '', $zip_path, $entry, $post_id, $alt, $title );
				if ( ! is_wp_error( $att_id ) ) {
					$html .= seobulkkit_blog_image_block( $att_id, $alt, $title, $is_gutenberg ) . "\n";
				}
			}
			continue;
		}

		$first_line = $lines[0];
		$style      = $b['style'];
		$list_type  = $b['list'];
		$line_texts = array();
		foreach ( $lines as $ln ) {
			$line_texts[] = $ln['rich'];
		}
		$inner_html = implode( '<br />', $line_texts );

		if ( $style !== '' && preg_match( '/^h([1-6])$/', $style, $hm ) ) {
			$lv = $hm[1];
			if ( $is_gutenberg ) {
				$attrs = array( 'level' => (int) $lv );
				$json  = wp_json_encode( $attrs );
				$html .= "<!-- wp:heading {$json} -->\n<h{$lv}>{$inner_html}</h{$lv}>\n<!-- /wp:heading -->\n";
			} else {
				$html .= "<h{$lv}>{$inner_html}</h{$lv}>\n";
			}
		} elseif ( $list_type !== '' ) {
			// Collect consecutive list items
			$items    = array();
			$items[]  = $first_line['rich'];
			$html    .= ''; // will add after collecting
			// (single-item list from one paragraph - fine for now)
			if ( $list_type === 'ol' ) {
				if ( $is_gutenberg ) {
					$html .= "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\"><li>{$first_line['rich']}</li></ol>\n<!-- /wp:list -->\n";
				} else {
					$html .= "<ol><li>{$first_line['rich']}</li></ol>\n";
				}
			} else {
				if ( $is_gutenberg ) {
					$html .= "<!-- wp:list -->\n<ul class=\"wp-block-list\"><li>{$first_line['rich']}</li></ul>\n<!-- /wp:list -->\n";
				} else {
					$html .= "<ul><li>{$first_line['rich']}</li></ul>\n";
				}
			}
		} else {
			// Plain paragraph
			$text = trim( $first_line['text'] );
			if ( $text === '' ) {
				continue;
			}
			if ( $is_gutenberg ) {
				$html .= "<!-- wp:paragraph -->\n<p>{$inner_html}</p>\n<!-- /wp:paragraph -->\n";
			} else {
				$html .= "<p>{$inner_html}</p>\n";
			}
		}
	}
	return $html;
}

/** Convert a table block to HTML. */
function seobulkkit_blog_table_to_html( $b, $is_gutenberg ) {
	$html = '';
	$rows = $b['rows'];
	if ( empty( $rows ) ) {
		return '';
	}
	$html .= "<table>\n";
	foreach ( $rows as $ri => $row ) {
		$html .= '<tr>';
		foreach ( $row as $cell ) {
			$td_html = '';
			foreach ( $cell as $cb ) {
				if ( $cb['type'] === 'p' && ! empty( $cb['lines'] ) ) {
					$td_html .= $cb['lines'][0]['rich'];
				}
			}
			$tag   = ( $ri === 0 ) ? 'th' : 'td';
			$html .= "<{$tag}>{$td_html}</{$tag}>";
		}
		$html .= "</tr>\n";
	}
	$html .= "</table>\n";
	if ( $is_gutenberg ) {
		return "<!-- wp:table -->\n<figure class=\"wp-block-table\">{$html}</figure>\n<!-- /wp:table -->\n";
	}
	return $html;
}

/**
 * Resolve a post from the plan: find published, draft/pending, or create a new Draft.
 * Returns array( 'post_id', 'post_title', 'created', 'fatal' ).
 */
function seobulkkit_blog_resolve_post( $plan, $content_blocks, $zip_path, $dry ) {
	$out = array( 'post_id' => 0, 'post_title' => '', 'created' => false, 'fatal' => '' );

	if ( empty( $plan['url'] ) ) {
		$out['fatal'] = 'No Blog URL found in this document.';
		return $out;
	}

	// Try published post first.
	$resolved = seobulkkit_meta_resolve_url( $plan['url'] );
	if ( $resolved ) {
		$post            = get_post( $resolved['id'] );
		$out['post_id']  = $resolved['id'];
		$out['post_title'] = $post ? $post->post_title : '';
		return $out;
	}

	// Try any post (including drafts) by slug.
	$slug = sanitize_title( basename( rtrim( wp_parse_url( $plan['url'], PHP_URL_PATH ), '/' ) ) );
	if ( $slug ) {
		$posts = get_posts( array(
			'name'           => $slug,
			'post_type'      => 'post',
			'post_status'    => array( 'draft', 'pending', 'future', 'private', 'publish' ),
			'numberposts'    => 1,
		) );
		if ( ! empty( $posts ) ) {
			$out['post_id']    = $posts[0]->ID;
			$out['post_title'] = $posts[0]->post_title;
			return $out;
		}
	}

	// Need content doc to create a draft.
	if ( empty( $content_blocks ) ) {
		$out['fatal'] = 'No published post or draft was found for ' . esc_html( $plan['url'] ) . '. Upload the content document alongside the suggestion document to allow a Draft to be created.';
		return $out;
	}

	// Determine title from content doc (first h1 or title-style paragraph).
	$title = '';
	foreach ( $content_blocks as $b ) {
		if ( $b['type'] === 'p' && $b['style'] === 'h1' && ! empty( $b['lines'][0]['text'] ) ) {
			$title = trim( $b['lines'][0]['text'] );
			break;
		}
	}
	if ( $title === '' && ! empty( $plan['meta_title'] ) ) {
		$title = $plan['meta_title'];
	}
	if ( $title === '' ) {
		$title = $slug ? str_replace( '-', ' ', $slug ) : 'New Post';
	}

	if ( $dry ) {
		$out['post_id']    = 0;
		$out['post_title'] = $title . ' (new draft)';
		$out['created']    = true;
		return $out;
	}

	// Convert content doc to post content.
	$post_content = seobulkkit_blog_convert_content( $content_blocks, $plan, 0, $zip_path );

	$post_arr = array(
		'post_title'   => wp_strip_all_tags( $title ),
		'post_name'    => $slug,
		'post_content' => $post_content,
		'post_status'  => 'draft',
		'post_type'    => 'post',
	);
	$post_id  = wp_insert_post( wp_slash( $post_arr ), true );
	if ( is_wp_error( $post_id ) ) {
		$out['fatal'] = 'Could not create a Draft: ' . $post_id->get_error_message();
		return $out;
	}
	$out['post_id']    = $post_id;
	$out['post_title'] = wp_strip_all_tags( $title );
	$out['created']    = true;
	return $out;
}

/** Shorthand to build a row array for the runner. */
function seobulkkit_blog_row( $key, $section, $detail, $status, $msg = '' ) {
	return array(
		'key'     => $key,
		'section' => $section,
		'detail'  => $detail,
		'status'  => $status,
		'msg'     => (string) $msg,
	);
}

/**
 * Run all Blog Optimization actions for one document.
 *
 * @param array  $doc_data  Entry from the job option (file, plan, content_file, ...).
 * @param array  $skip      List of action keys to skip.
 * @param bool   $dry       If true, do not save anything; return 'ready'/'noop'/'manual' rows.
 * @return array            {post_id, post_title, edit, view, created, fatal, rows[]}
 */
function seobulkkit_blog_run( $doc_data, $skip, $dry ) {
	$result = array(
		'post_id'    => 0,
		'post_title' => '',
		'edit'       => '',
		'view'       => '',
		'created'    => false,
		'fatal'      => '',
		'rows'       => array(),
	);

	$plan     = isset( $doc_data['plan'] ) ? $doc_data['plan'] : seobulkkit_blog_empty_plan();
	$zip_path = isset( $doc_data['file'] ) ? $doc_data['file'] : '';
	$rows     = &$result['rows'];

	// --- Resolve post ---
	$content_blocks = array();
	if ( ! empty( $doc_data['content_file'] ) && file_exists( $doc_data['content_file'] ) ) {
		$cb = seobulkkit_blog_docx_blocks( $doc_data['content_file'] );
		if ( ! is_wp_error( $cb ) ) {
			$content_blocks = $cb;
		}
	}
	$pr = seobulkkit_blog_resolve_post( $plan, $content_blocks, $zip_path, $dry );
	if ( $pr['fatal'] ) {
		$result['fatal'] = $pr['fatal'];
		$rows[] = seobulkkit_blog_row( 'draft', 'Post', '', 'error', $pr['fatal'] );
		return $result;
	}
	$post_id              = $pr['post_id'];
	$result['post_id']    = $post_id;
	$result['post_title'] = $pr['post_title'];
	$result['created']    = $pr['created'];
	if ( ! $dry && $post_id ) {
		$result['edit'] = get_edit_post_link( $post_id, 'raw' );
		$result['view'] = get_permalink( $post_id );
	}

	$draft_detail = $pr['created'] ? 'Create Draft post: ' . $pr['post_title'] : 'Post found: ' . $pr['post_title'];
	$draft_status = $dry ? 'ready' : 'applied';
	$rows[]       = seobulkkit_blog_row( 'draft', 'Post', $draft_detail, in_array( 'draft', $skip ) ? 'skipped' : $draft_status, '' );

	// Need a real post ID to continue for non-dry runs.
	if ( ! $post_id && ! $dry ) {
		return $result;
	}

	// Load post data (for dry run, use a stub).
	$post = $post_id ? get_post( $post_id ) : null;
	if ( ! $post && ! $dry ) {
		$result['fatal'] = 'Could not load the post.';
		return $result;
	}
	$content         = $post ? $post->post_content : '';
	$content_changed = false;
	$is_gutenberg    = has_blocks( $content );
	$builder         = $post_id ? seobulkkit_blog_detect_builder( $post_id ) : 'none';
	$builder_post    = ( $builder !== 'none' && $builder !== 'elementor' );

	// ---- CATEGORY ----
	$cat_key = 'category';
	if ( in_array( $cat_key, $skip ) ) {
		$rows[] = seobulkkit_blog_row( $cat_key, 'Category', '', 'skipped', '' );
	} elseif ( ! seobulkkit_blog_is_noop( $plan['category'] ) ) {
		$cat_name = trim( $plan['category'] );
		if ( $dry ) {
			$cat    = get_term_by( 'name', $cat_name, 'category' );
			$exists = $cat ? true : false;
			$terms  = $post_id ? wp_get_post_terms( $post_id, 'category', array( 'fields' => 'names' ) ) : array();
			$has    = in_array( strtolower( $cat_name ), array_map( 'strtolower', is_array( $terms ) ? $terms : array() ) );
			$detail = ( $exists ? 'Set category: ' : 'Create and set category: ' ) . $cat_name;
			$rows[] = seobulkkit_blog_row( $cat_key, 'Category', $detail, $has ? 'noop' : 'ready', $has ? 'Already assigned' : '' );
		} else {
			$cat = get_term_by( 'name', $cat_name, 'category' );
			if ( ! $cat ) {
				$ins = wp_insert_term( $cat_name, 'category' );
				$cat_id = ( ! is_wp_error( $ins ) ) ? $ins['term_id'] : 0;
			} else {
				$cat_id = $cat->term_id;
			}
			if ( $cat_id ) {
				$cur      = wp_get_post_terms( $post_id, 'category', array( 'fields' => 'ids' ) );
				$default  = (int) get_option( 'default_category', 1 );
				$new_list = array_values( array_unique( array_merge( array_diff( is_array( $cur ) ? $cur : array(), array( $default ) ), array( $cat_id ) ) ) );
				$r        = wp_set_post_terms( $post_id, $new_list, 'category' );
				$rows[]   = seobulkkit_blog_row( $cat_key, 'Category', "Set category: {$cat_name}", is_wp_error( $r ) ? 'error' : 'applied', is_wp_error( $r ) ? $r->get_error_message() : '' );
			} else {
				$rows[] = seobulkkit_blog_row( $cat_key, 'Category', "Set category: {$cat_name}", 'error', 'Failed to create or find the category.' );
			}
		}
	} else {
		$rows[] = seobulkkit_blog_row( $cat_key, 'Category', '', 'noop', 'No change suggested' );
	}

	// ---- TAGS ----
	$tag_key = 'tags';
	if ( in_array( $tag_key, $skip ) ) {
		$rows[] = seobulkkit_blog_row( $tag_key, 'Tags', '', 'skipped', '' );
	} elseif ( ! empty( $plan['tags'] ) ) {
		$tag_list = $plan['tags'];
		if ( $dry ) {
			$rows[] = seobulkkit_blog_row( $tag_key, 'Tags', 'Add tags: ' . implode( ', ', $tag_list ), 'ready', '' );
		} else {
			$r = wp_set_post_tags( $post_id, $tag_list, true ); // true = append
			$rows[] = seobulkkit_blog_row( $tag_key, 'Tags', 'Added tags: ' . implode( ', ', $tag_list ), is_wp_error( $r ) ? 'error' : 'applied', is_wp_error( $r ) ? $r->get_error_message() : '' );
		}
	} else {
		$rows[] = seobulkkit_blog_row( $tag_key, 'Tags', '', 'noop', 'No tags suggested' );
	}

	// ---- READ MORE (informational) ----
	if ( $plan['read_more'] !== '' ) {
		if ( seobulkkit_blog_is_noop( $plan['read_more'] ) ) {
			$rows[] = seobulkkit_blog_row( 'read_more', 'Read More', $plan['read_more'], 'noop', '' );
		} else {
			$rows[] = seobulkkit_blog_row( 'read_more', 'Read More', $plan['read_more'], 'manual', 'Add this manually in WordPress -- Read More links cannot be automated via this plugin.' );
		}
	}

	// ---- FEATURED IMAGE NOTE (informational) ----
	if ( $plan['featured_note'] !== '' ) {
		if ( seobulkkit_blog_is_noop( $plan['featured_note'] ) ) {
			$rows[] = seobulkkit_blog_row( 'featured_note', 'Featured Image', $plan['featured_note'], 'noop', '' );
		} else {
			$rows[] = seobulkkit_blog_row( 'featured_note', 'Featured Image', $plan['featured_note'], 'manual', 'Upload and set the featured image manually via the post editor.' );
		}
	}

	// ---- FAQ SCHEMA NOTE (informational) ----
	if ( $plan['faq_note'] !== '' ) {
		if ( seobulkkit_blog_is_noop( $plan['faq_note'] ) ) {
			$rows[] = seobulkkit_blog_row( 'faq_note', 'FAQ Schema', $plan['faq_note'], 'noop', '' );
		} else {
			$rows[] = seobulkkit_blog_row( 'faq_note', 'FAQ Schema', $plan['faq_note'], 'manual', 'No FAQ schema was added -- add it manually if needed.' );
		}
	}

	// ---- META ----
	$meta_key_action = 'meta';
	if ( in_array( $meta_key_action, $skip ) ) {
		$rows[] = seobulkkit_blog_row( $meta_key_action, 'Meta', '', 'skipped', '' );
	} elseif ( ! seobulkkit_blog_is_noop( $plan['meta_title'] ) || ! seobulkkit_blog_is_noop( $plan['meta_desc'] ) ) {
		$active_seo = seobulkkit_meta_active_plugins();
		if ( empty( $active_seo ) ) {
			$rows[] = seobulkkit_blog_row( $meta_key_action, 'Meta', 'Set meta title and description', 'manual', 'No supported SEO plugin active (Yoast, RankMath, AIOSEO). Set meta manually.' );
		} else {
			$new_t = seobulkkit_blog_is_noop( $plan['meta_title'] ) ? '' : $plan['meta_title'];
			$new_d = seobulkkit_blog_is_noop( $plan['meta_desc'] ) ? '' : $plan['meta_desc'];
			if ( $dry ) {
				$rows[] = seobulkkit_blog_row( $meta_key_action, 'Meta', 'Update meta title/description', 'ready', '' );
			} else {
				$existing = seobulkkit_meta_get_existing_meta( 'post', $post_id );
				$t        = ( $new_t !== '' ) ? $new_t : $existing['title'];
				$d        = ( $new_d !== '' ) ? $new_d : $existing['desc'];
				seobulkkit_meta_write_post_meta( $post_id, $t, $d );
				$rows[] = seobulkkit_blog_row( $meta_key_action, 'Meta', 'Updated meta title/description', 'applied', '' );
			}
		}
	} else {
		$rows[] = seobulkkit_blog_row( $meta_key_action, 'Meta', '', 'noop', 'No meta change suggested' );
	}

	// ---- H1 ----
	$h1_key = 'h1';
	if ( in_array( $h1_key, $skip ) ) {
		$rows[] = seobulkkit_blog_row( $h1_key, 'H1', '', 'skipped', '' );
	} elseif ( $plan['has_h1_line'] && ! seobulkkit_blog_is_noop( $plan['h1'] ) ) {
		$new_h1 = trim( $plan['h1'] );
		$old_h1 = trim( $plan['h1_existing'] );
		if ( $dry ) {
			$rows[] = seobulkkit_blog_row( $h1_key, 'Heading Tags', "Change H1 to: {$new_h1}", 'ready', '' );
		} else {
			$r   = seobulkkit_h1_apply_to_post( $post_id, $new_h1, $old_h1 );
			$msg = is_array( $r ) && $r['changed'] > 0 ? "Updated {$r['changed']} heading(s)" : '';
			$st  = ( is_array( $r ) && $r['changed'] === 0 ) ? 'noop' : 'applied';
			$rows[] = seobulkkit_blog_row( $h1_key, 'Heading Tags', "Changed H1 to: {$new_h1}", $st, $msg );
		}
	} else {
		$rows[] = seobulkkit_blog_row( $h1_key, 'Heading Tags', '', 'noop', 'No H1 change suggested' );
	}

	// ---- INTERNAL LINKS ----
	foreach ( $plan['links'] as $li => $link ) {
		$lkey = 'link_' . $li;
		if ( in_array( $lkey, $skip ) ) {
			$rows[] = seobulkkit_blog_row( $lkey, 'Internal Links', '', 'skipped', '' );
			continue;
		}
		$lext = seobulkkit_blog_link_extract( $link['replace'] );
		if ( ! $lext ) {
			$rows[] = seobulkkit_blog_row( $lkey, 'Internal Links', $link['find'], 'manual', 'Could not read the link target from the Replace field.' );
			continue;
		}
		$anchor = $lext['anchor'];
		$href   = $lext['href'];
		$detail = "Link \"{$anchor}\" to: {$href}";
		if ( $dry ) {
			$rows[] = seobulkkit_blog_row( $lkey, 'Internal Links', $detail, 'ready', '' );
			continue;
		}
		$r = seobulkkit_blog_apply_link( $content, $link['find'], $anchor, $href, false );
		if ( $r === 'applied' ) {
			$content_changed = true;
			$rows[] = seobulkkit_blog_row( $lkey, 'Internal Links', $detail, 'applied', '' );
		} elseif ( $r === 'already' ) {
			$rows[] = seobulkkit_blog_row( $lkey, 'Internal Links', $detail, 'noop', 'Already linked' );
		} elseif ( $builder === 'elementor' ) {
			$er = seobulkkit_blog_link_via_elementor( $post_id, $link['find'], $anchor, $href, false );
			if ( $er === 'applied' ) {
				$rows[] = seobulkkit_blog_row( $lkey, 'Internal Links', $detail, 'applied', 'Applied in Elementor data' );
			} elseif ( $er === 'already' ) {
				$rows[] = seobulkkit_blog_row( $lkey, 'Internal Links', $detail, 'noop', 'Already linked in Elementor' );
			} else {
				$rows[] = seobulkkit_blog_row( $lkey, 'Internal Links', $detail, 'manual', 'Text not found in post or Elementor data' );
			}
		} else {
			$rows[] = seobulkkit_blog_row( $lkey, 'Internal Links', $detail, 'manual', 'Text not found in post content' );
		}
	}

	// ---- IMAGE ALTS ----
	foreach ( $plan['image_alts'] as $ai => $ia ) {
		$akey = 'alt_' . $ai;
		if ( in_array( $akey, $skip ) ) {
			$rows[] = seobulkkit_blog_row( $akey, 'Image Alts', '', 'skipped', '' );
			continue;
		}
		$new_alt = trim( $ia['alt'] );
		if ( $new_alt === '' ) {
			continue;
		}
		if ( $ia['kind'] === 'featured' ) {
			$fid     = get_post_thumbnail_id( $post_id );
			$detail  = "Set featured image alt: {$new_alt}";
			if ( $dry ) {
				$rows[] = seobulkkit_blog_row( $akey, 'Image Alts', $detail, $fid ? 'ready' : 'manual', $fid ? '' : 'No featured image set' );
				continue;
			}
			if ( $fid ) {
				update_post_meta( $fid, '_wp_attachment_image_alt', sanitize_text_field( $new_alt ) );
				$rows[] = seobulkkit_blog_row( $akey, 'Image Alts', $detail, 'applied', '' );
			} else {
				$rows[] = seobulkkit_blog_row( $akey, 'Image Alts', $detail, 'manual', 'No featured image is set for this post' );
			}
		} else {
			// Content image: find by URL or nth-image in content.
			$img_url = seobulkkit_blog_first_url( $ia['url'] . ' ' . $ia['note'] );
			$detail  = "Set content image alt: {$new_alt}" . ( $img_url ? '' : ' (image #' . $ia['n'] . ')' );
			if ( $dry ) {
				$rows[] = seobulkkit_blog_row( $akey, 'Image Alts', $detail, 'ready', '' );
				continue;
			}
			$att_id = 0;
			if ( $img_url ) {
				$att_id = seobulkkit_alt_find_attachment_id_by_url( $img_url );
			}
			if ( ! $att_id ) {
				// Find nth image in content.
				preg_match_all( '/<img\b[^>]+>/i', $content, $imgs_found );
				$idx = $ia['n'] > 0 ? $ia['n'] - 1 : 0;
				if ( isset( $imgs_found[0][ $idx ] ) ) {
					$img_tag = $imgs_found[0][ $idx ];
					if ( preg_match( '/src=["\']([^"\']+)["\']/', $img_tag, $sm ) ) {
						$att_id = seobulkkit_alt_find_attachment_id_by_url( $sm[1] );
					}
				}
			}
			if ( $att_id ) {
				update_post_meta( $att_id, '_wp_attachment_image_alt', sanitize_text_field( $new_alt ) );
				// Also update <img alt> in content.
				if ( $img_url ) {
					$tag_count = 0;
					$old_alts  = array();
					$new_c     = seobulkkit_alt_replace_alt_in_img_tags( $content, seobulkkit_alt_normalize_image_filename( $img_url ), $new_alt, $tag_count, $old_alts );
					if ( $tag_count > 0 ) {
						$content         = $new_c;
						$content_changed = true;
					}
				}
				$rows[] = seobulkkit_blog_row( $akey, 'Image Alts', $detail, 'applied', '' );
			} else {
				$rows[] = seobulkkit_blog_row( $akey, 'Image Alts', $detail, 'manual', 'Could not find the image in the media library' );
			}
		}
	}

	// ---- NEW IMAGE ----
	$nim_key = 'newimg';
	if ( in_array( $nim_key, $skip ) ) {
		$rows[] = seobulkkit_blog_row( $nim_key, 'New Image', '', 'skipped', '' );
	} else {
		$ni = $plan['new_image'];
		if ( $ni['url'] !== '' || $ni['file'] !== '' ) {
			$detail = 'Insert new image' . ( $ni['alt'] ? ': ' . $ni['alt'] : '' );
			if ( $builder_post ) {
				$nim_manual_note = "Post uses {$builder} builder -- add image manually.";
				if ( $ni['url'] !== '' ) {
					$nim_manual_note .= " Image URL: {$ni['url']}.";
				} elseif ( $ni['file'] !== '' ) {
					$nim_manual_note .= " Image file embedded in DOCX: {$ni['file']}.";
				}
				if ( $ni['alt'] !== '' )      { $nim_manual_note .= " Alt: \"{$ni['alt']}\"."; }
				if ( $ni['title'] !== '' )     { $nim_manual_note .= " Title: \"{$ni['title']}\"."; }
				if ( $ni['location'] !== '' )  { $nim_manual_note .= " Location: {$ni['location']}."; }
				if ( $ni['btn_text'] !== '' )  { $nim_manual_note .= " Button below image: \"{$ni['btn_text']}\" -> {$ni['btn_url']}."; }
				$rows[] = seobulkkit_blog_row( $nim_key, 'New Image', $detail, 'manual', $nim_manual_note );
			} elseif ( $dry ) {
				$rows[] = seobulkkit_blog_row( $nim_key, 'New Image', $detail, 'ready', '' );
			} else {
				$att_id = seobulkkit_blog_sideload( $ni['url'] ? $ni['url'] : '', $zip_path, $ni['file'], $post_id, $ni['alt'], $ni['title'] );
				if ( is_wp_error( $att_id ) ) {
					$rows[] = seobulkkit_blog_row( $nim_key, 'New Image', $detail, 'error', $att_id->get_error_message() );
				} else {
					$img_html  = seobulkkit_blog_image_block( $att_id, $ni['alt'], $ni['title'], $is_gutenberg );
					$placement = seobulkkit_blog_resolve_placement( $content, $ni['location'] );
					if ( $img_html !== '' ) {
						$insert_html = $img_html;
						if ( $ni['btn_text'] !== '' && $ni['btn_url'] !== '' ) {
							$insert_html .= "\n" . seobulkkit_blog_button_block( $ni['btn_text'], $ni['btn_url'], $is_gutenberg );
						}
						if ( $placement ) {
							$content         = seobulkkit_blog_insert_at( $content, $placement['offset'], $insert_html );
							$content_changed = true;
							$rows[]          = seobulkkit_blog_row( $nim_key, 'New Image', $detail . ' (placed: ' . $placement['hint'] . ')', 'applied', '' );
						} else {
							// Upload succeeded; can't auto-place.
							$rows[] = seobulkkit_blog_row( $nim_key, 'New Image', $detail . ' - image uploaded (ID ' . $att_id . ') but placement not resolved', 'manual', 'Placement text not understood. Add image (ID ' . $att_id . ') to the post manually.' );
						}
					}
				}
			}
		} else {
			$rows[] = seobulkkit_blog_row( $nim_key, 'New Image', '', 'noop', 'No new image suggested' );
		}
	}

	// ---- CTA BUTTON ----
	$cta_key = 'cta';
	if ( in_array( $cta_key, $skip ) ) {
		$rows[] = seobulkkit_blog_row( $cta_key, 'CTA Button', '', 'skipped', '' );
	} else {
		$cta = $plan['cta'];
		if ( $cta['url'] !== '' && $cta['text'] !== '' ) {
			$detail = "Add button: \"{$cta['text']}\" -> {$cta['url']}";
			if ( $builder_post ) {
				$cta_manual_note = "Post uses {$builder} builder -- add button manually.";
				$cta_manual_note .= " Text: \"{$cta['text']}\".";
				$cta_manual_note .= " URL: {$cta['url']}.";
				if ( $cta['location'] !== '' ) { $cta_manual_note .= " Location: {$cta['location']}."; }
				$rows[] = seobulkkit_blog_row( $cta_key, 'CTA Button', $detail, 'manual', $cta_manual_note );
			} elseif ( $dry ) {
				$placement = seobulkkit_blog_resolve_placement( $content, $cta['location'] );
				$rows[] = seobulkkit_blog_row( $cta_key, 'CTA Button', $detail, 'ready', $placement ? '' : 'Placement not resolved - will append at end' );
			} else {
				$btn       = seobulkkit_blog_button_block( $cta['text'], $cta['url'], $is_gutenberg );
				$placement = seobulkkit_blog_resolve_placement( $content, $cta['location'] );
				$offset    = $placement ? $placement['offset'] : strlen( $content );
				$content   = seobulkkit_blog_insert_at( $content, $offset, $btn );
				$content_changed = true;
				$rows[] = seobulkkit_blog_row( $cta_key, 'CTA Button', $detail, 'applied', $placement ? '' : 'Appended at end (placement not resolved)' );
			}
		} elseif ( $cta['url'] !== '' && $cta['text'] === '' ) {
			$rows[] = seobulkkit_blog_row( $cta_key, 'CTA Button', "Button URL: {$cta['url']}", 'manual', 'Button text is missing. Add a "Button Text:" line to the suggestion document.' );
		} else {
			$rows[] = seobulkkit_blog_row( $cta_key, 'CTA Button', '', 'noop', 'No CTA button suggested' );
		}
	}

	// ---- CONTACT FORM ----
	$form_key = 'form';
	if ( in_array( $form_key, $skip ) ) {
		$rows[] = seobulkkit_blog_row( $form_key, 'Contact Form', '', 'skipped', '' );
	} else {
		$form = $plan['form'];
		$have_sc = ( $form['shortcode'] !== '' );
		if ( $form['url'] !== '' || $have_sc ) {
			$sc = $have_sc ? $form['shortcode'] : seobulkkit_blog_find_form_shortcode( $form['url'] );
			if ( $sc !== '' ) {
				$detail = "Insert form: {$sc}";
				if ( $builder_post ) {
					$form_manual_note = "Post uses {$builder} builder -- add form manually.";
					$form_manual_note .= " Shortcode: {$sc}.";
					if ( $form['location'] !== '' ) { $form_manual_note .= " Location: {$form['location']}."; }
					$rows[] = seobulkkit_blog_row( $form_key, 'Contact Form', $detail, 'manual', $form_manual_note );
				} elseif ( $dry ) {
					$placement = seobulkkit_blog_resolve_placement( $content, $form['location'] );
					$rows[] = seobulkkit_blog_row( $form_key, 'Contact Form', $detail, 'ready', $placement ? '' : 'Placement not resolved - will append at end' );
				} else {
					$form_html = seobulkkit_blog_form_block( $sc, $is_gutenberg );
					$placement = seobulkkit_blog_resolve_placement( $content, $form['location'] );
					$offset    = $placement ? $placement['offset'] : strlen( $content );
					$content   = seobulkkit_blog_insert_at( $content, $offset, $form_html );
					$content_changed = true;
					$rows[] = seobulkkit_blog_row( $form_key, 'Contact Form', $detail, 'applied', $placement ? '' : 'Appended at end (placement not resolved)' );
				}
			} else {
				$rows[] = seobulkkit_blog_row( $form_key, 'Contact Form', "Contact page: {$form['url']}", 'manual', 'Could not find a form shortcode on the contact page. Add "Form Shortcode: [your-shortcode]" to the suggestion document.' );
			}
		} else {
			$rows[] = seobulkkit_blog_row( $form_key, 'Contact Form', '', 'noop', 'No contact form suggested' );
		}
	}

	// ---- SCHEMAS ----
	foreach ( $plan['schemas'] as $si => $schema_json ) {
		$skey = 'schema_' . $si;
		if ( in_array( $skey, $skip ) ) {
			$rows[] = seobulkkit_blog_row( $skey, 'Structured Data', '', 'skipped', '' );
			continue;
		}
		$dec    = json_decode( $schema_json, true );
		$stype  = ( is_array( $dec ) && isset( $dec['@type'] ) ) ? $dec['@type'] : 'Unknown';
		$detail = "Add {$stype} schema";
		if ( ! is_array( $dec ) ) {
			$rows[] = seobulkkit_blog_row( $skey, 'Structured Data', $detail, 'error', 'Invalid JSON in schema block' );
			continue;
		}
		if ( $dry ) {
			$rows[] = seobulkkit_blog_row( $skey, 'Structured Data', $detail, 'ready', '' );
			continue;
		}
		$r = seobulkkit_blog_schema_save( $post_id, $schema_json );
		$rows[] = seobulkkit_blog_row( $skey, 'Structured Data', $detail, $r ? 'applied' : 'error', $r ? '' : 'Failed to save schema' );
	}

	// ---- Save content ----
	if ( $content_changed && ! $dry && $post_id ) {
		$upd = wp_update_post( wp_slash( array( 'ID' => $post_id, 'post_content' => $content ) ), true );
		if ( is_wp_error( $upd ) ) {
			foreach ( $rows as &$row ) {
				if ( in_array( $row['status'], array( 'applied' ), true ) && in_array( $row['section'], array( 'Internal Links', 'Image Alts', 'New Image', 'CTA Button', 'Contact Form' ) ) ) {
					$row['status'] = 'error';
					$row['msg']    = 'Post content could not be saved: ' . $upd->get_error_message();
				}
			}
			unset( $row );
		}
	}

	if ( ! $dry && $post_id ) {
		seobulkkit_clear_page_caches();
	}

	return $result;
}


// ============================================================
// BLOG OPTIMIZATION MODULE - PART 3: UI + AJAX + ADMIN PAGE
// ============================================================

/* ============================================================
 * BLOG OPTIMIZATION: UPLOAD, AJAX, REPORT, ADMIN PAGE
 * ============================================================ */

/** Save one uploaded file to the plugin's upload subdir; returns local path or WP_Error. */
function seobulkkit_blog_save_upload( $file ) {
	$upload  = wp_upload_dir();
	$subdir  = seobulkkit_upload_subdir();
	$dir     = trailingslashit( $upload['basedir'] ) . $subdir;
	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	$name  = sanitize_file_name( $file['name'] );
	$ext   = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	if ( $ext !== 'docx' ) {
		return new WP_Error( 'bad_type', 'Only .docx files are accepted.' );
	}
	$dest = $dir . '/' . wp_unique_filename( $dir, 'blog-' . uniqid() . '.docx' );
	if ( ! move_uploaded_file( $file['tmp_name'], $dest ) ) {
		return new WP_Error( 'move_fail', 'Could not save the uploaded file.' );
	}
	return $dest;
}

/**
 * Pair suggestion docs with content docs.
 * Pairing strategy (in order): slug match from Blog URL vs content filename;
 * h1_existing match vs content doc first heading; 1-to-1 if same count.
 */
function seobulkkit_blog_pair_docs( $suggestions, $contents ) {
	if ( empty( $contents ) ) {
		return $suggestions; // nothing to pair
	}
	$used   = array();
	$result = $suggestions;

	// Index content by slug of filename (without extension).
	$cont_index = array();
	foreach ( $contents as $ci => $c ) {
		$slug = sanitize_title( pathinfo( $c['name'], PATHINFO_FILENAME ) );
		$cont_index[ $slug ] = $ci;
	}

	foreach ( $result as $si => $s ) {
		if ( ! empty( $s['content_file'] ) ) {
			continue; // already paired
		}
		$plan = $s['plan'];

		// Try: slug from Blog URL.
		$url_slug = '';
		if ( ! empty( $plan['url'] ) ) {
			$url_slug = sanitize_title( basename( rtrim( wp_parse_url( $plan['url'], PHP_URL_PATH ), '/' ) ) );
		}
		if ( $url_slug !== '' ) {
			foreach ( $cont_index as $slug => $ci ) {
				if ( isset( $used[ $ci ] ) ) {
					continue;
				}
				if ( $slug === $url_slug || strpos( $slug, $url_slug ) !== false || strpos( $url_slug, $slug ) !== false ) {
					$result[ $si ]['content_name'] = $contents[ $ci ]['name'];
					$result[ $si ]['content_file'] = $contents[ $ci ]['file'];
					$used[ $ci ]                   = true;
					continue 2;
				}
			}
		}

		// Try: h1_existing match vs content doc's first heading.
		if ( ! empty( $plan['h1_existing'] ) ) {
			$h1_norm = seobulkkit_blog_norm_text( $plan['h1_existing'] );
			foreach ( $contents as $ci => $c ) {
				if ( isset( $used[ $ci ] ) ) {
					continue;
				}
				$cblocks = seobulkkit_blog_docx_blocks( $c['file'] );
				if ( is_wp_error( $cblocks ) ) {
					continue;
				}
				foreach ( $cblocks as $b ) {
					if ( $b['type'] === 'p' && $b['style'] === 'h1' && ! empty( $b['lines'][0]['text'] ) ) {
						$hn = seobulkkit_blog_norm_text( $b['lines'][0]['text'] );
						similar_text( $h1_norm, $hn, $pct );
						if ( $pct > 70 ) {
							$result[ $si ]['content_name'] = $c['name'];
							$result[ $si ]['content_file'] = $c['file'];
							$used[ $ci ]                   = true;
							continue 3;
						}
					}
				}
			}
		}
	}

	// Last resort: 1-to-1 if same count.
	if ( count( $contents ) === count( $suggestions ) ) {
		foreach ( $result as $si => $s ) {
			if ( empty( $s['content_file'] ) && ! isset( $used[ $si ] ) && isset( $contents[ $si ] ) ) {
				$result[ $si ]['content_name'] = $contents[ $si ]['name'];
				$result[ $si ]['content_file'] = $contents[ $si ]['file'];
			}
		}
	}
	return $result;
}

/** HTML badge for a row status. */
function seobulkkit_blog_status_badge( $status ) {
	$map = array(
		'ready'   => array( '#2271b1', 'Ready' ),
		'applied' => array( '#00a32a', 'Applied' ),
		'noop'    => array( '#72777c', 'No change' ),
		'manual'  => array( '#d63638', 'Manual' ),
		'error'   => array( '#d63638', 'Error' ),
		'skipped' => array( '#a0a5aa', 'Skipped' ),
	);
	$e = isset( $map[ $status ] ) ? $map[ $status ] : array( '#a0a5aa', esc_html( $status ) );
	return '<span class="seobulkkit-blog-badge" style="background:' . esc_attr( $e[0] ) . '">' . esc_html( $e[1] ) . '</span>';
}

/** Render the action table for one document. */
function seobulkkit_blog_render_action_table( $rows, $done ) {
	$html  = '<table class="widefat seobulkkit-blog-action-table"><thead><tr>';
	$html .= '<th style="width:28px"></th><th>Section</th><th>What will happen</th><th>Status</th><th>Notes</th>';
	$html .= '</tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$key     = esc_attr( $row['key'] );
		$status  = $row['status'];
		$checked = ( $status === 'ready' ) ? ' checked' : '';
		$dis     = $done ? ' disabled' : '';
		$html   .= '<tr class="seobulkkit-blog-row seobulkkit-blog-row-' . $status . '" data-key="' . $key . '">';
		$html   .= '<td><input type="checkbox" class="seobulkkit-blog-action-cb"' . $checked . $dis . ' data-key="' . $key . '" /></td>';
		$html   .= '<td>' . esc_html( $row['section'] ) . '</td>';
		$html   .= '<td>' . esc_html( $row['detail'] ) . '</td>';
		$html   .= '<td class="seobulkkit-blog-status-cell">' . seobulkkit_blog_status_badge( $status ) . '</td>';
		$html   .= '<td class="seobulkkit-blog-msg-cell">' . esc_html( $row['msg'] ) . '</td>';
		$html   .= '</tr>';
	}
	$html .= '</tbody></table>';
	return $html;
}

/** Render one document card. */
function seobulkkit_blog_render_doc_card( $idx, $doc, $preview ) {
	$fatal = ! empty( $preview['fatal'] );
	$done  = ! empty( $doc['done'] );

	$post_info = '';
	if ( $fatal ) {
		$post_info = '<span class="seobulkkit-blog-error">' . esc_html( $preview['fatal'] ) . '</span>';
	} elseif ( ! empty( $preview['post_title'] ) ) {
		$post_info = esc_html( $preview['post_title'] );
		if ( ! empty( $preview['created'] ) ) {
			$post_info .= ' <em>(new draft will be created)</em>';
		}
		if ( ! empty( $preview['edit'] ) ) {
			$post_info .= ' &mdash; <a href="' . esc_url( $preview['edit'] ) . '" target="_blank">Edit</a>';
		}
		if ( ! empty( $preview['view'] ) ) {
			$post_info .= ' | <a href="' . esc_url( $preview['view'] ) . '" target="_blank">View</a>';
		}
	}
	$url_disp   = esc_html( ! empty( $doc['plan']['url'] ) ? $doc['plan']['url'] : '' );
	$cont_disp  = ! empty( $doc['content_name'] ) ? ' &nbsp; <small>(content doc: ' . esc_html( $doc['content_name'] ) . ')</small>' : '';
	$check_dis  = ( $fatal || $done ) ? ' disabled' : '';
	$check_chk  = ( ! $fatal ) ? ' checked' : '';
	$card_class = 'seobulkkit-blog-doc-card' . ( $done ? ' is-done' : '' );

	$html  = '<div class="' . esc_attr( $card_class ) . '" data-idx="' . (int) $idx . '">';
	$html .= '<div class="seobulkkit-blog-card-header">';
	$html .= '<label><input type="checkbox" class="seobulkkit-blog-doc-cb"' . $check_chk . $check_dis . ' data-idx="' . (int) $idx . '" />';
	$html .= ' <strong>' . esc_html( $doc['name'] ) . '</strong></label>' . $cont_disp;
	if ( $url_disp ) {
		$html .= '<div class="seobulkkit-blog-card-url"><small>' . $url_disp . '</small></div>';
	}
	if ( $post_info ) {
		$html .= '<div class="seobulkkit-blog-card-post">' . $post_info . '</div>';
	}
	$html .= '</div>'; // card-header

	if ( ! $fatal && ! empty( $preview['rows'] ) ) {
		$rows = $done && ! empty( $doc['result']['rows'] ) ? $doc['result']['rows'] : $preview['rows'];
		$html .= seobulkkit_blog_render_action_table( $rows, $done );
	}
	$html .= '</div>'; // doc-card
	return $html;
}

/** AJAX: upload suggestion + content DOCX files, parse them, store job, return card HTML. */
function seobulkkit_blog_ajax_upload() {
	check_ajax_referer( 'seobulkkit_blog_upload', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Permission denied.' );
	}

	$sugg_files = isset( $_FILES['suggestion_docs'] ) ? $_FILES['suggestion_docs'] : array();
	$cont_files = isset( $_FILES['content_docs'] )    ? $_FILES['content_docs']    : array();

	if ( empty( $sugg_files['name'][0] ) ) {
		wp_send_json_error( 'Please select at least one suggestion document to upload.' );
	}

	$suggestions = array();
	$contents    = array();

	// Save suggestion docs.
	$scount = count( $sugg_files['name'] );
	if ( $scount > SEOBULKKIT_BLOG_MAX_DOCS ) {
		wp_send_json_error( 'You can upload at most ' . SEOBULKKIT_BLOG_MAX_DOCS . ' suggestion documents at once.' );
	}
	for ( $i = 0; $i < $scount; $i++ ) {
		if ( empty( $sugg_files['name'][ $i ] ) || $sugg_files['error'][ $i ] !== UPLOAD_ERR_OK ) {
			continue;
		}
		$file = array(
			'name'     => $sugg_files['name'][ $i ],
			'tmp_name' => $sugg_files['tmp_name'][ $i ],
		);
		$path = seobulkkit_blog_save_upload( $file );
		if ( is_wp_error( $path ) ) {
			wp_send_json_error( esc_html( $file['name'] ) . ': ' . $path->get_error_message() );
		}
		$blocks = seobulkkit_blog_docx_blocks( $path );
		if ( is_wp_error( $blocks ) ) {
			@unlink( $path );
			wp_send_json_error( esc_html( $file['name'] ) . ': ' . $blocks->get_error_message() );
		}
		$plan = seobulkkit_blog_parse_suggestions( $blocks );
		$suggestions[] = array(
			'name'         => $file['name'],
			'file'         => $path,
			'content_name' => '',
			'content_file' => '',
			'plan'         => $plan,
			'done'         => false,
			'result'       => null,
		);
	}
	if ( empty( $suggestions ) ) {
		wp_send_json_error( 'No valid suggestion documents were uploaded.' );
	}

	// Save content docs.
	if ( ! empty( $cont_files['name'][0] ) ) {
		$ccount = count( $cont_files['name'] );
		for ( $i = 0; $i < $ccount; $i++ ) {
			if ( empty( $cont_files['name'][ $i ] ) || $cont_files['error'][ $i ] !== UPLOAD_ERR_OK ) {
				continue;
			}
			$file = array(
				'name'     => $cont_files['name'][ $i ],
				'tmp_name' => $cont_files['tmp_name'][ $i ],
			);
			$path = seobulkkit_blog_save_upload( $file );
			if ( is_wp_error( $path ) ) {
				continue; // skip bad content docs
			}
			$contents[] = array(
				'name' => $file['name'],
				'file' => $path,
			);
		}
	}

	// Pair.
	$suggestions = seobulkkit_blog_pair_docs( $suggestions, $contents );

	// Build previews via dry run.
	foreach ( $suggestions as &$doc ) {
		$doc['preview'] = seobulkkit_blog_run( $doc, array(), true );
	}
	unset( $doc );

	// Store job.
	$job = array(
		'docs'   => $suggestions,
		'report' => array(),
		'at'     => time(),
	);
	update_option( SEOBULKKIT_BLOG_OPTION_KEY, $job, false );

	// Build HTML response.
	$html = '';
	foreach ( $suggestions as $idx => $doc ) {
		$html .= seobulkkit_blog_render_doc_card( $idx, $doc, $doc['preview'] );
	}
	wp_send_json_success( array( 'html' => $html, 'count' => count( $suggestions ) ) );
}

/** AJAX: process one document (live run). */
function seobulkkit_blog_ajax_process() {
	check_ajax_referer( 'seobulkkit_blog_process', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Permission denied.' );
	}

	$doc_idx = isset( $_POST['doc_idx'] ) ? (int) $_POST['doc_idx'] : -1;
	$skip    = isset( $_POST['skip'] ) && is_array( $_POST['skip'] ) ? array_map( 'sanitize_key', $_POST['skip'] ) : array();

	$job = get_option( SEOBULKKIT_BLOG_OPTION_KEY );
	if ( ! is_array( $job ) || ! isset( $job['docs'][ $doc_idx ] ) ) {
		wp_send_json_error( 'No active job or invalid document index.' );
	}

	$doc    = $job['docs'][ $doc_idx ];
	$result = seobulkkit_blog_run( $doc, $skip, false );

	$job['docs'][ $doc_idx ]['done']   = true;
	$job['docs'][ $doc_idx ]['result'] = $result;

	// Append to report.
	foreach ( $result['rows'] as $row ) {
		$job['report'][] = array(
			'doc'       => $doc['name'],
			'url'       => ! empty( $doc['plan']['url'] ) ? $doc['plan']['url'] : '',
			'post_id'   => $result['post_id'],
			'post_title'=> $result['post_title'],
			'section'   => $row['section'],
			'action'    => $row['detail'],
			'status'    => $row['status'],
			'notes'     => $row['msg'],
			'edit'      => ! empty( $result['edit'] ) ? $result['edit'] : '',
		);
	}
	update_option( SEOBULKKIT_BLOG_OPTION_KEY, $job, false );

	wp_send_json_success( array(
		'rows'       => $result['rows'],
		'post_id'    => $result['post_id'],
		'post_title' => $result['post_title'],
		'edit'       => $result['edit'],
		'view'       => $result['view'],
		'fatal'      => $result['fatal'],
	) );
}

/** Download the report CSV. */
function seobulkkit_blog_download_report() {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'seobulkkit_blog_report' ) ) {
		wp_die( 'Permission denied.' );
	}
	$job = get_option( SEOBULKKIT_BLOG_OPTION_KEY );
	if ( ! is_array( $job ) ) {
		wp_die( 'No report available.' );
	}
	$filename = 'blog-optimization-report-' . gmdate( 'Y-m-d-H-i' ) . '.csv';
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'Document', 'Blog URL', 'Post ID', 'Post Title', 'Section', 'Action', 'Status', 'Notes', 'Edit Link' ) );
	foreach ( $job['report'] as $r ) {
		fputcsv( $out, array(
			$r['doc'],
			$r['url'],
			$r['post_id'],
			$r['post_title'],
			$r['section'],
			$r['action'],
			$r['status'],
			$r['notes'],
			$r['edit'],
		) );
	}
	fclose( $out );
	exit;
}

/** Reset: delete job option and uploaded files. */
function seobulkkit_blog_reset() {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'seobulkkit_blog_reset' ) ) {
		wp_die( 'Permission denied.' );
	}
	$job = get_option( SEOBULKKIT_BLOG_OPTION_KEY );
	if ( is_array( $job ) && ! empty( $job['docs'] ) ) {
		foreach ( $job['docs'] as $doc ) {
			if ( ! empty( $doc['file'] ) && file_exists( $doc['file'] ) ) {
				@unlink( $doc['file'] );
			}
			if ( ! empty( $doc['content_file'] ) && file_exists( $doc['content_file'] ) ) {
				@unlink( $doc['content_file'] );
			}
		}
	}
	delete_option( SEOBULKKIT_BLOG_OPTION_KEY );
	wp_safe_redirect( admin_url( 'admin.php?page=bulkseokit-tools&tab=blog' ) );
	exit;
}

/** Download a sample Blog Optimization Suggestion DOCX in the recommended format. */
function seobulkkit_blog_sample_docx() {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'seobulkkit_sample' ) ) {
		wp_die( 'Permission denied.' );
	}
	$paragraphs = array(
		array( array( 't' => 'Blog Optimization Suggestions', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Blog URL: https://www.yoursite.com/your-post-slug/', 'b' => true, 'href' => '' ) ),
		array( array( 't' => '***********************************************', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Additional Suggestions-', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Category-', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Existing Category: Missing!', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested Category: Health & Wellness', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Tag Suggestions (Provide Keywords Based): natural health, herbal remedies, wellness tips', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Read More Suggestions: Add Previous / Next post links (or a related posts block) below the article.', 'b' => true, 'href' => '' ) ),
		array( array( 't' => '***********************************************', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Meta Suggestions-', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Existing Title: Old Title Here', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested Title: New Optimized Title | Your Site', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Existing Meta Description: Old description.', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested Meta Description: New compelling description under 160 characters.', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Heading Tags-H1 Existing: Current H1 Text', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested H1: Improved H1 Text Here', 'b' => true, 'href' => '' ) ),
		array( array( 't' => '***********************************************', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested Call to Action Button-', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Button Text: Shop Now', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Reference URL: https://www.yoursite.com/target-page/', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Screenshot:', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Call to Action Button Location: End of post, after the last paragraph.', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested Contact Us Form-', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Add this Contact Us form on the page. You will find the form on the Contact page from there you can get the code and add it.', 'b' => false, 'href' => '' ) ),
		array( array( 't' => 'Screenshot:', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'URL: https://www.yoursite.com/contact/', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Contact us placement suggestion: Near the end of the post, below the main content.', 'b' => true, 'href' => '' ) ),
		array( array( 't' => '********************************************', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Internal Linking Suggestion:', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Find With: Many people look for natural alternatives when seeking relief.', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Replace With: ', 'b' => true, 'href' => '' ),
		       array( 't' => 'Many people look for ', 'b' => true, 'href' => '' ),
		       array( 't' => 'natural alternatives', 'b' => true, 'href' => 'https://www.yoursite.com/natural-alternatives/' ),
		       array( 't' => ' when seeking relief.', 'b' => true, 'href' => '' ) ),
		array( array( 't' => '*******************************************', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Image Optimization Suggestions-', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Featured Image Suggestion: Already Given!', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Image URL:', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'https://www.yoursite.com/wp-content/uploads/new-body-image.jpg', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested Image Alt: descriptive alt text for the new image', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested Title Attribute: title attribute for the new image', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Clickable Button: Create a clickable button below the image with the text "Shop Now" and link it with this page-Link: https://www.yoursite.com/target-page/', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Placement Suggestion: Within the article body, after the second heading.', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Featured Image-', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Image URL:', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'https://www.yoursite.com/wp-content/uploads/featured.jpg', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Existing Alt Text: old alt text', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested Alt Text: descriptive alt text for featured image', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Content Image 1-', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Image URL:', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'https://www.yoursite.com/wp-content/uploads/content-image.jpg', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Existing Alt Text: Missing!', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Suggested Alt Text: descriptive alt for content image', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'No images found inside the post.', 'b' => false, 'href' => '' ) ),
		array( array( 't' => '********************************************', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Structured Data:', 'b' => true, 'href' => '' ) ),
		array( array( 't' => 'Start', 'b' => true, 'href' => '' ) ),
		array( array( 't' => '<script type="application/ld+json">', 'b' => false, 'href' => '' ) ),
		array( array( 't' => '{', 'b' => false, 'href' => '' ) ),
		array( array( 't' => '  "@context": "https://schema.org",', 'b' => false, 'href' => '' ) ),
		array( array( 't' => '  "@type": "BlogPosting",', 'b' => false, 'href' => '' ) ),
		array( array( 't' => '  "headline": "Your Post Title",', 'b' => false, 'href' => '' ) ),
		array( array( 't' => '  "url": "https://www.yoursite.com/your-post-slug/"', 'b' => false, 'href' => '' ) ),
		array( array( 't' => '}', 'b' => false, 'href' => '' ) ),
		array( array( 't' => '</script>', 'b' => false, 'href' => '' ) ),
		array( array( 't' => 'End', 'b' => true, 'href' => '' ) ),
		array( array( 't' => "FAQ's Schema: No FAQ section found on the page.", 'b' => true, 'href' => '' ) ),
	);
	seobulkkit_send_sample_docx( $paragraphs, 'blog-optimization-sample.docx' );
}

/** Render the Blog Optimization admin page. */
function seobulkkit_blog_render_admin_page() {
	$job          = get_option( SEOBULKKIT_BLOG_OPTION_KEY );
	$has_job      = is_array( $job ) && ! empty( $job['docs'] );
	$all_done     = $has_job && ! in_array( false, array_column( $job['docs'], 'done' ), true );
	$has_report   = $has_job && ! empty( $job['report'] );
	$upload_nonce = wp_create_nonce( 'seobulkkit_blog_upload' );
	$process_nonce = wp_create_nonce( 'seobulkkit_blog_process' );

	echo '<div class="wrap seobulkkit-blog-wrap">';
	echo '<h2>Blog Optimization</h2>';
	echo '<p>Upload Blog Optimization Suggestion <code>.docx</code> files and optionally paired content documents. The plugin will preview every change before you apply it.</p>';

	// Upload form (shown unless a job is in progress and not all done).
	if ( ! $has_job || $all_done ) {
		echo '<div id="seobulkkit-blog-upload-wrap">';
		echo '<form id="seobulkkit-blog-upload-form" method="post" enctype="multipart/form-data">';
		echo '<input type="hidden" name="nonce" value="' . esc_attr( $upload_nonce ) . '" />';
		echo '<table class="form-table"><tbody>';
		echo '<tr><th scope="row"><label for="seobulkkit-blog-sugg">Suggestion Documents <span class="description">(required)</span></label></th>';
		echo '<td><input type="file" id="seobulkkit-blog-sugg" name="suggestion_docs[]" multiple accept=".docx" required />';
		echo '<p class="description">Select one or more <code>.docx</code> files prepared from the Blog Optimization Suggestions format. <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_sample_blog_docx' ), 'seobulkkit_sample' ) ) . '">Download sample format</a>.</p></td></tr>';
		echo '<tr><th scope="row"><label for="seobulkkit-blog-cont">Content Documents <span class="description">(optional)</span></label></th>';
		echo '<td><input type="file" id="seobulkkit-blog-cont" name="content_docs[]" multiple accept=".docx" />';
		echo '<p class="description">For posts that are not yet published, upload the content <code>.docx</code> file(s). A new Draft will be created automatically.</p></td></tr>';
		echo '</tbody></table>';
		echo '<p><button type="submit" id="seobulkkit-blog-upload-btn" class="button button-primary">Upload &amp; Preview</button>';
		echo ' <span id="seobulkkit-blog-upload-spinner" class="spinner" style="visibility:hidden;float:none;vertical-align:middle"></span></p>';
		echo '</form>';
		echo '<div id="seobulkkit-blog-upload-error" class="notice notice-error" style="display:none"><p></p></div>';
		echo '</div>';
	}

	// Doc cards.
	echo '<div id="seobulkkit-blog-docs-wrap">';
	if ( $has_job ) {
		foreach ( $job['docs'] as $idx => $doc ) {
			$preview = $doc['preview'];
			echo seobulkkit_blog_render_doc_card( $idx, $doc, $preview );
		}
	}
	echo '</div>';

	// Action bar.
	echo '<div id="seobulkkit-blog-action-bar"' . ( $has_job && ! $all_done ? '' : ' style="display:none"' ) . '>';
	echo '<hr />';
	echo '<label style="margin-right:16px"><input type="checkbox" id="seobulkkit-blog-sel-all" checked /> Select all documents</label>';
	echo '<button id="seobulkkit-blog-apply-btn" class="button button-primary">Apply Selected Documents</button>';
	echo ' <span id="seobulkkit-blog-apply-spinner" class="spinner" style="visibility:hidden;float:none;vertical-align:middle"></span>';
	echo '</div>';

	// Post-run action bar.
	echo '<div id="seobulkkit-blog-done-bar"' . ( $all_done ? '' : ' style="display:none"' ) . '>';
	echo '<hr />';
	if ( $has_report ) {
		$rurl = wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_blog_report' ), 'seobulkkit_blog_report' );
		echo '<a href="' . esc_url( $rurl ) . '" class="button button-secondary">Download Report (CSV)</a> &nbsp; ';
	}
	$reset_url = wp_nonce_url( admin_url( 'admin-post.php?action=seobulkkit_blog_reset' ), 'seobulkkit_blog_reset' );
	echo '<a href="' . esc_url( $reset_url ) . '" class="button button-secondary" id="seobulkkit-blog-reset-btn" onclick="return confirm(\'Reset and start a new upload?\');">Reset / New Upload</a>';
	echo '</div>';

	echo '</div>'; // .wrap

	// Inline styles and JS.
	?>
	<style>
	.seobulkkit-blog-doc-card{background:#fff;border:1px solid #c3c4c7;border-radius:3px;margin:16px 0;padding:0;}
	.seobulkkit-blog-card-header{padding:12px 16px;border-bottom:1px solid #f0f0f1;}
	.seobulkkit-blog-card-url{color:#50575e;margin-top:4px;}
	.seobulkkit-blog-card-post{margin-top:4px;}
	.seobulkkit-blog-action-table{margin:0!important;border:none!important;}
	.seobulkkit-blog-action-table th,.seobulkkit-blog-action-table td{padding:7px 10px!important;}
	.seobulkkit-blog-row-noop td,.seobulkkit-blog-row-skipped td{opacity:.65;}
	.seobulkkit-blog-badge{display:inline-block;padding:2px 8px;border-radius:3px;color:#fff;font-size:11px;font-weight:600;}
	.seobulkkit-blog-error{color:#d63638;}
	.is-done .seobulkkit-blog-card-header{background:#f6f7f7;}
	#seobulkkit-blog-action-bar,#seobulkkit-blog-done-bar{padding:8px 0;}
	</style>
	<script>
	(function($){
		var UPLOAD_NONCE  = <?php echo wp_json_encode( $upload_nonce ); ?>;
		var PROCESS_NONCE = <?php echo wp_json_encode( $process_nonce ); ?>;
		var AJAXURL       = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;

		// Upload form.
		$('#seobulkkit-blog-upload-form').on('submit', function(e){
			e.preventDefault();
			var fd = new FormData(this);
			fd.set('action', 'seobulkkit_blog_upload');
			$('#seobulkkit-blog-upload-btn').prop('disabled', true);
			$('#seobulkkit-blog-upload-spinner').css('visibility','visible');
			$('#seobulkkit-blog-upload-error').hide();
			$.ajax({url: AJAXURL, type:'POST', data:fd, processData:false, contentType:false,
				success: function(res){
					if(!res.success){
						$('#seobulkkit-blog-upload-error p').text(res.data||'Upload failed.');
						$('#seobulkkit-blog-upload-error').show();
					} else {
						$('#seobulkkit-blog-docs-wrap').html(res.data.html);
						$('#seobulkkit-blog-action-bar').show();
						$('#seobulkkit-blog-upload-wrap').hide();
					}
				},
				error: function(){
					$('#seobulkkit-blog-upload-error p').text('Server error during upload.');
					$('#seobulkkit-blog-upload-error').show();
				},
				complete: function(){
					$('#seobulkkit-blog-upload-btn').prop('disabled',false);
					$('#seobulkkit-blog-upload-spinner').css('visibility','hidden');
				}
			});
		});

		// Select all toggle.
		$(document).on('change','#seobulkkit-blog-sel-all', function(){
			$('.seobulkkit-blog-doc-cb:not(:disabled)').prop('checked', this.checked);
		});

		// Apply selected.
		$('#seobulkkit-blog-apply-btn').on('click', function(){
			var btn = $(this);
			var docs = [];
			$('.seobulkkit-blog-doc-cb:checked:not(:disabled)').each(function(){
				docs.push(parseInt($(this).data('idx'), 10));
			});
			if(!docs.length){ alert('No documents selected.'); return; }
			btn.prop('disabled', true);
			$('#seobulkkit-blog-apply-spinner').css('visibility','visible');
			processNext(docs, 0);
		});

		function processNext(docs, i){
			if(i >= docs.length){
				$('#seobulkkit-blog-apply-btn').prop('disabled', false);
				$('#seobulkkit-blog-apply-spinner').css('visibility','hidden');
				$('#seobulkkit-blog-action-bar').hide();
				$('#seobulkkit-blog-done-bar').show();
				return;
			}
			var idx = docs[i];
			var card = $('.seobulkkit-blog-doc-card[data-idx="'+idx+'"]');
			// Collect skipped keys from unchecked checkboxes in this card.
			var skip = [];
			card.find('.seobulkkit-blog-action-cb:not(:checked)').each(function(){
				skip.push($(this).data('key'));
			});
			card.find('.seobulkkit-blog-action-cb,.seobulkkit-blog-doc-cb').prop('disabled', true);
			$.post(AJAXURL, {
				action: 'seobulkkit_blog_process',
				nonce: PROCESS_NONCE,
				doc_idx: idx,
				skip: skip
			}, function(res){
				if(res.success){
					updateCardRows(card, res.data.rows);
					if(res.data.edit){
						var ph = card.find('.seobulkkit-blog-card-post');
						if(!ph.find('a').length){
							ph.append(' &mdash; <a href="'+res.data.edit+'" target="_blank">Edit</a>');
						}
					}
					card.addClass('is-done');
				} else {
					card.find('.seobulkkit-blog-card-header').append(
						'<div class="notice notice-error inline" style="margin:8px 0"><p>'+
						$('<span/>').text(res.data||'Processing failed.').html()+'</p></div>'
					);
				}
			}).fail(function(){
				card.find('.seobulkkit-blog-card-header').append(
					'<div class="notice notice-error inline" style="margin:8px 0"><p>Server error.</p></div>'
				);
			}).always(function(){
				processNext(docs, i+1);
			});
		}

		function updateCardRows(card, rows){
			var statusColors = {
				ready:'#2271b1', applied:'#00a32a', noop:'#72777c',
				manual:'#d63638', error:'#d63638', skipped:'#a0a5aa'
			};
			var statusLabels = {
				ready:'Ready', applied:'Applied', noop:'No change',
				manual:'Manual', error:'Error', skipped:'Skipped'
			};
			$.each(rows, function(i, row){
				var tr = card.find('.seobulkkit-blog-row[data-key="'+row.key+'"]');
				if(!tr.length) return;
				var color = statusColors[row.status] || '#a0a5aa';
				var label = statusLabels[row.status] || row.status;
				tr.find('.seobulkkit-blog-status-cell').html(
					'<span class="seobulkkit-blog-badge" style="background:'+color+'">'+label+'</span>'
				);
				tr.find('.seobulkkit-blog-msg-cell').text(row.msg || '');
				tr.removeClass('seobulkkit-blog-row-ready seobulkkit-blog-row-noop seobulkkit-blog-row-manual seobulkkit-blog-row-error seobulkkit-blog-row-skipped seobulkkit-blog-row-applied')
				  .addClass('seobulkkit-blog-row-'+row.status);
			});
		}
	})(jQuery);
	</script>
	<?php
}

/** Register hooks for the Blog Optimization tool. */
function seobulkkit_blog_register_hooks() {
	add_action( 'wp_ajax_seobulkkit_blog_upload',  'seobulkkit_blog_ajax_upload' );
	add_action( 'wp_ajax_seobulkkit_blog_process', 'seobulkkit_blog_ajax_process' );
	add_action( 'admin_post_seobulkkit_blog_report', 'seobulkkit_blog_download_report' );
	add_action( 'admin_post_seobulkkit_blog_reset',  'seobulkkit_blog_reset' );
	add_action( 'admin_post_seobulkkit_sample_blog_docx', 'seobulkkit_blog_sample_docx' );
}
add_action( 'init', 'seobulkkit_blog_register_hooks' );

