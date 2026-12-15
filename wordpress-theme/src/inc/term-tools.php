<?php
/**
 * Tags, Topics and the Archive's lists: no "Slug" box (2.20.0).
 *
 * The slug is the web-safe name WordPress makes from the Name ("Speaking Events" → speaking-events). On this site
 * these lists have no pages of their own, so visitors only ever see the Name; the slug is an internal ID (the
 * Archive groups its items by it). WordPress fills it in by itself when a new one is added, so the box is hidden
 * on the Add form, the Edit screen, Quick Edit and the list's columns. Renaming changes only the Name; the slug
 * stays as it was, so nothing that relies on it breaks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_slugless_taxonomies() {
	return array( 'skrine_topic', 'skrine_news_cat', 'skrine_collection', 'skrine_archive_type', 'skrine_award_dir' );
}

function skrine_hide_term_slug() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->taxonomy, skrine_slugless_taxonomies(), true ) ) {
		return;
	}
	// the Add form and Edit screen (.term-slug-wrap), and Quick Edit's Slug box (still sent, unchanged)
	echo '<style>.term-slug-wrap, .inline-edit-row label:has(input[name="slug"]) { display: none !important; }</style>' . "\n";
}
add_action( 'admin_head-edit-tags.php', 'skrine_hide_term_slug' );
add_action( 'admin_head-term.php', 'skrine_hide_term_slug' );

// the list's "Slug" column
add_action( 'admin_init', function () {
	foreach ( skrine_slugless_taxonomies() as $tax ) {
		add_filter( "manage_edit-{$tax}_columns", function ( $cols ) {
			unset( $cols['slug'] );
			return $cols;
		} );
	}
} );
