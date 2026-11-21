<?php
/**
 * Uninstall script for Digigyan SEO Toolkit.
 *
 * Runs automatically when the user deletes the plugin from the WordPress admin.
 * Removes all options and post meta stored by the plugin.
 *
 * @package DigigyanSeoToolkit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// ── Job / state options ──────────────────────────────────────────────────────
delete_option( 'seobulkkit_seo_import_job' );
delete_option( 'seobulkkit_alt_import_job' );
delete_option( 'seobulkkit_lnk_link_fix_job' );
delete_option( 'seobulkkit_anchor_fix_job' );
delete_option( 'seobulkkit_h1_fix_job' );
delete_option( 'seobulkkit_fnr_job' );
delete_option( 'seobulkkit_canonical_job' );
delete_option( 'seobulkkit_schema_job' );
delete_option( 'seobulkkit_perf_settings' );
delete_option( 'seobulkkit_blog_job' );

// ── Remove the Performance .htaccess rule blocks (browser caching + GZIP) ─────
$seobulkkit_htaccess = ABSPATH . '.htaccess';
if ( file_exists( $seobulkkit_htaccess ) && wp_is_writable( $seobulkkit_htaccess ) ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$seobulkkit_ht = file_get_contents( $seobulkkit_htaccess );
	if ( false !== $seobulkkit_ht ) {
		$seobulkkit_ht = preg_replace( '/#\s*BEGIN Digigyan SEO Toolkit - [\s\S]*?#\s*END Digigyan SEO Toolkit - [^\n]*\n?/', '', $seobulkkit_ht );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, PluginCheck.CodeAnalysis.WriteFile.ABSPATHDetected -- cleaning .htaccess at ABSPATH on uninstall; WP_Filesystem is not available in uninstall context.
		file_put_contents( $seobulkkit_htaccess, $seobulkkit_ht );
	}
}

// ── Remove blog optimization uploaded DOCX files ─────────────────────────────
$seobulkkit_blog_dir = WP_CONTENT_DIR . '/uploads/digigyan-seo-toolkit/';
if ( is_dir( $seobulkkit_blog_dir ) ) {
	foreach ( (array) glob( $seobulkkit_blog_dir . '*.docx' ) as $seobulkkit_blog_f ) {
		if ( is_file( $seobulkkit_blog_f ) ) {
			@unlink( $seobulkkit_blog_f ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
		}
	}
}

// ── Remove minification cache directory ──────────────────────────────────────
$seobulkkit_min_cache = WP_CONTENT_DIR . '/cache/seobulkkit-min/';
if ( is_dir( $seobulkkit_min_cache ) ) {
	foreach ( (array) glob( $seobulkkit_min_cache . '*' ) as $seobulkkit_cache_f ) {
		if ( is_file( $seobulkkit_cache_f ) ) {
			@unlink( $seobulkkit_cache_f ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
		}
	}
	@rmdir( $seobulkkit_min_cache ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
}

// NOTE: Post meta (_seobulkkit_schema_json), meta titles, descriptions, alt texts,
// canonical URLs, and all content edits made by the plugin are intentionally kept.
// Uninstalling the plugin should not undo the changes it applied to the site.
