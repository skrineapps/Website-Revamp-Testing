<?php
/**
 * The Archive (wp-admin → Archive).
 *
 * - Archive items: the articles of the Archive's sections (COVID-19 Legal Updates & Guidance, Legal Insights
 *   newsletter, and any section added), one post each, with its own page archive-article.html?c=<section>&a=<item>.
 *   An item in no section has a Type instead and is listed in the Archive's main list.
 *   Delete an item (Trash, then Delete Permanently) to remove it from the Archive for good.
 * - Archive → Sections: the section cards on the Archive page (title, line under it, introduction, label, position).
 * - Archive → Types: extra filter buttons for the Archive's list (Alerts, Publications and News & Events come by themselves).
 * - Alerts, Publications and News each have "Archive": ticked, the item leaves its own page's list and is kept
 *   in the Archive. So do Life at Skrine stories (2.31.0), under "Life at Skrine". Archive → Settings: the date before which publications and news are also listed in the
 *   Archive (while staying on their pages, as the design did); empty for none.
 *
 * The pages are drawn by the design's scripts (js/archive.js, archive-collection.js, archive-article.js), which
 * read window.SKRINE_ARCHIVE_COLLECTIONS, _INDEX, _LIST, _TYPES and _BEFORE (the "archive" data set, inc/data.php)
 * and fetch an article's text from /skrine-data/archive-text.js?c=<section>&y=<year>.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the fields of an archive item (skrine_fields in inc/content-types.php) ---------- */
function skrine_archive_fields() {
	return array(
		'issue'   => array( 'Newsletter issue', 'text', 'Optional, e.g. "March 2015" (shown as "March 2015 issue").' ),
		'authors' => array( 'Authors', 'people', '' ),
		'link'    => array( 'Link or PDF (optional)', 'file', 'For an item with a Type and no text: what its row in the Archive opens. Items with text open their own page.' ),
	);
}

/* ---------- Sections and Types ---------- */
add_action( 'init', function () {
	register_taxonomy( 'skrine_collection', array( 'skrine_archive' ), array(
		'labels'            => array( 'name' => 'Sections', 'singular_name' => 'Section', 'add_new_item' => 'Add Section', 'edit_item' => 'Edit Section', 'menu_name' => 'Sections' ),
		'hierarchical'      => true,   // ticked from a list on the item, not typed
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => false,
	) );
	register_taxonomy( 'skrine_archive_type', array( 'skrine_archive' ), array(
		'labels'            => array( 'name' => 'Types', 'singular_name' => 'Type', 'add_new_item' => 'Add Type', 'edit_item' => 'Edit Type', 'menu_name' => 'Types' ),
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => false,
	) );
}, 11 );

// a section's details: [ meta key, label, help ]
function skrine_collection_meta() {
	return array(
		array( 'skrine_short', 'Short name', 'Used in breadcrumbs and "All …" links, e.g. "COVID-19 Updates".' ),
		array( 'skrine_range', 'Line under the title', 'On its card on the Archive page, e.g. "2020 – 2025 · ended when the Covid-19 Order was revoked on 1 May 2025".' ),
		array( 'skrine_intro', 'Introduction', 'At the top of the section\'s page.' ),
		array( 'skrine_label', 'Label on its articles', 'The tag on each article, e.g. "COVID-19 Update".' ),
		array( 'skrine_order', 'Position', 'Optional number: lower comes first on the Archive page. Without one, sections follow in the order they were added.' ),
	);
}
add_action( 'skrine_collection_add_form_fields', function () {
	wp_nonce_field( 'skrine_collection', 'skrine_collection_nonce' );
	foreach ( skrine_collection_meta() as $m ) {
		echo '<div class="form-field"><label for="' . esc_attr( $m[0] ) . '">' . esc_html( $m[1] ) . '</label>'
			. ( 'skrine_intro' === $m[0] ? '<textarea id="' . esc_attr( $m[0] ) . '" name="' . esc_attr( $m[0] ) . '" rows="3"></textarea>' : '<input type="text" id="' . esc_attr( $m[0] ) . '" name="' . esc_attr( $m[0] ) . '">' )
			. '<p>' . esc_html( $m[2] ) . '</p></div>';
	}
} );
add_action( 'skrine_collection_edit_form_fields', function ( $term ) {
	wp_nonce_field( 'skrine_collection', 'skrine_collection_nonce' );
	foreach ( skrine_collection_meta() as $m ) {
		$v = get_term_meta( $term->term_id, $m[0], true );
		echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( $m[0] ) . '">' . esc_html( $m[1] ) . '</label></th><td>'
			. ( 'skrine_intro' === $m[0] ? '<textarea id="' . esc_attr( $m[0] ) . '" name="' . esc_attr( $m[0] ) . '" rows="3">' . esc_textarea( $v ) . '</textarea>' : '<input type="text" id="' . esc_attr( $m[0] ) . '" name="' . esc_attr( $m[0] ) . '" value="' . esc_attr( $v ) . '">' )
			. '<p class="description">' . esc_html( $m[2] ) . '</p></td></tr>';
	}
} );
function skrine_collection_save( $term_id ) {
	if ( ! isset( $_POST['skrine_collection_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['skrine_collection_nonce'] ), 'skrine_collection' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	foreach ( skrine_collection_meta() as $m ) {
		$v = isset( $_POST[ $m[0] ] ) ? wp_unslash( $_POST[ $m[0] ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$v = 'skrine_intro' === $m[0] ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		if ( 'skrine_order' === $m[0] ) {
			$v = ctype_digit( $v ) ? (string) (int) $v : '';
		}
		update_term_meta( $term_id, $m[0], $v );
	}
	skrine_bump_data();
}
add_action( 'created_skrine_collection', 'skrine_collection_save' );
add_action( 'edited_skrine_collection', 'skrine_collection_save' );
add_action( 'created_skrine_archive_type', 'skrine_bump_data' );
add_action( 'edited_skrine_archive_type', 'skrine_bump_data' );
add_action( 'delete_term', 'skrine_bump_data' );

/* ---------- Archive → Settings: the date rule ---------- */
function skrine_archive_before() {
	$v = get_option( 'skrine_archive_before', '2025-01-01' );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? $v : '';
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=skrine_archive', 'Archive settings', 'Settings', 'manage_options', 'skrine-archive-settings', function () {
		if ( isset( $_POST['skrine_archive_before_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['skrine_archive_before_nonce'] ), 'skrine_archive_before' ) ) {
			$v = isset( $_POST['skrine_archive_before'] ) ? sanitize_text_field( wp_unslash( $_POST['skrine_archive_before'] ) ) : '';
			update_option( 'skrine_archive_before', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '' );
			skrine_bump_data();
			echo '<div class="notice notice-success"><p>Saved.</p></div>';
		}
		echo '<div class="wrap"><h1>Archive settings</h1><form method="post">';
		wp_nonce_field( 'skrine_archive_before', 'skrine_archive_before_nonce' );
		echo '<table class="form-table" role="presentation"><tr><th scope="row"><label for="skrine_archive_before">Also list in the Archive everything published before</label></th><td>'
			. '<input type="date" id="skrine_archive_before" name="skrine_archive_before" value="' . esc_attr( skrine_archive_before() ) . '">'
			. '<p class="description">Publications and News & Events stories published before this date are listed in the Archive as well, while staying on their own pages (as the site does now). Clear the date to list only what is ticked "Archive". To take one item off its own page, tick "Archive" on it.</p></td></tr></table>';
		submit_button();
		echo '</form></div>';
	} );
} );

/* ---------- the data for the design's scripts ---------- */
function skrine_archive_data() {
	// sections, in order
	$terms = get_terms( array( 'taxonomy' => 'skrine_collection', 'hide_empty' => false ) );
	$terms = is_array( $terms ) ? $terms : array();
	usort( $terms, function ( $a, $b ) {
		$oa = get_term_meta( $a->term_id, 'skrine_order', true );
		$ob = get_term_meta( $b->term_id, 'skrine_order', true );
		$oa = '' === (string) $oa ? PHP_INT_MAX : (int) $oa;
		$ob = '' === (string) $ob ? PHP_INT_MAX : (int) $ob;
		return $oa === $ob ? $a->term_id - $b->term_id : ( $oa < $ob ? -1 : 1 );
	} );
	$cols = array();
	foreach ( $terms as $t ) {
		$m                   = function ( $k ) use ( $t ) { return (string) get_term_meta( $t->term_id, $k, true ); };
		$cols[ $t->slug ]    = array(
			'title' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'short' => $m( 'skrine_short' ) ?: html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'range' => $m( 'skrine_range' ),
			'intro' => $m( 'skrine_intro' ),
			'label' => $m( 'skrine_label' ) ?: html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
		);
	}
	// items outside the sections ("_items", not shown as a card), by Type
	$cols['_items'] = array( 'title' => 'Archive', 'short' => 'Archive', 'range' => '', 'intro' => '', 'label' => 'Archive', 'hidden' => true );

	$index = array();
	$list  = array();
	$types = array();
	$type_terms = get_terms( array( 'taxonomy' => 'skrine_archive_type', 'hide_empty' => false ) );
	foreach ( is_array( $type_terms ) ? $type_terms : array() as $t ) {
		$types[ 't-' . $t->slug ] = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
	}
	$posts = get_posts( array( 'post_type' => 'skrine_archive', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => array( 'date' => 'DESC', 'menu_order' => 'ASC' ), 'suppress_filters' => true ) );
	foreach ( $posts as $p ) {
		$slug    = $p->post_name ?: (string) $p->ID;
		$col     = get_the_terms( $p->ID, 'skrine_collection' );
		$key     = ( $col && ! is_wp_error( $col ) ) ? $col[0]->slug : '_items';
		$item    = array(
			'slug'    => $slug,
			'title'   => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
			'date'    => get_the_date( 'Y-m-d', $p ),
			'issue'   => (string) skrine_meta( $p->ID, 'issue' ),
			'authors' => skrine_lines( skrine_meta( $p->ID, 'authors' ) ),
		);
		$index[ $key ][] = $item;
		if ( '_items' === $key ) {
			// listed in the Archive's main list, under its Type
			$type = get_the_terms( $p->ID, 'skrine_archive_type' );
			$tkey = ( $type && ! is_wp_error( $type ) ) ? 't-' . $type[0]->slug : 't-other';
			if ( ! isset( $types[ $tkey ] ) ) {
				$types[ $tkey ] = 'Other';
			}
			$link   = (string) skrine_meta( $p->ID, 'link' );
			$list[] = array(
				'type'  => $tkey,
				'label' => $types[ $tkey ],
				'date'  => $item['date'],
				'title' => $item['title'],
				'meta'  => '',
				'href'  => trim( $p->post_content ) !== '' ? 'archive-article.html?c=_items&a=' . rawurlencode( $slug ) : $link,
				'ext'   => trim( $p->post_content ) === '' && '' !== $link,
			);
		}
	}

	// alerts, publications and news ticked "Archive", and (as before) publications and news before the date
	$before = skrine_archive_before();
	$in     = function ( $p ) use ( $before ) {
		return skrine_meta( $p->ID, 'archived' ) || ( $before && get_the_date( 'Y-m-d', $p ) < $before );
	};
	foreach ( skrine_query( 'skrine_publication' ) as $p ) {
		if ( $in( $p ) ) {
			$pdf    = skrine_publication_full( $p->ID );
			$list[] = array( 'type' => 'pub', 'label' => 'Publication', 'date' => get_the_date( 'Y-m-d', $p ), 'title' => $p->post_title,
				'meta' => (string) skrine_meta( $p->ID, 'publisher' ),
				// on its page while not ticked; ticked, only its PDF / link (it has no page of its own)
				'href' => $pdf ? $pdf : ( skrine_meta( $p->ID, 'archived' ) ? '' : 'publications.html' ), 'ext' => (bool) $pdf );
		}
	}
	foreach ( skrine_query( 'skrine_news' ) as $p ) {
		if ( $in( $p ) ) {
			$has    = trim( $p->post_content ) !== '';
			$list[] = array( 'type' => 'news', 'label' => 'News & Events', 'date' => get_the_date( 'Y-m-d', $p ), 'title' => $p->post_title,
				'meta' => skrine_term( $p->ID, 'skrine_news_cat' ), 'href' => $has ? 'news.html?n=' . rawurlencode( skrine_slugify( $p->post_title ) ) : '', 'ext' => false );
		}
	}
	foreach ( skrine_query( 'skrine_alert' ) as $p ) {
		if ( skrine_meta( $p->ID, 'archived' ) ) {
			$slug   = skrine_slugify( $p->post_title );
			$list[] = array( 'type' => 'alert', 'label' => 'Alert', 'date' => get_the_date( 'Y-m-d', $p ), 'title' => $p->post_title,
				'meta' => skrine_term( $p->ID, 'skrine_topic' ), 'href' => ( trim( $p->post_content ) !== '' && '' !== $slug ) ? 'alert.html?a=' . rawurlencode( $slug ) : '', 'ext' => false );
		}
	}

	// 2.31.0: Life at Skrine stories ticked "Archive" (inc/life.php); each opens its own page, except the
	// Professional Development talks, which have no page of their own
	$life_names = skrine_life_sections();
	foreach ( skrine_query( 'skrine_life' ) as $p ) {
		if ( skrine_meta( $p->ID, 'archived' ) ) {
			$sec    = (string) skrine_meta( $p->ID, 'section' );
			$list[] = array( 'type' => 'life', 'label' => 'Life at Skrine', 'date' => get_the_date( 'Y-m-d', $p ), 'title' => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
				'meta' => isset( $life_names[ $sec ] ) ? preg_replace( '/\s*\(.*\)$/', '', $life_names[ $sec ] ) : '',
				'href' => 'development' === $sec ? '' : 'life-story.html?n=' . rawurlencode( skrine_life_slug( $p ) ), 'ext' => false );
		}
	}

	// the filter buttons, in this order; only those with items are shown (js/archive.js)
	$type_list = array(
		array( 'key' => 'alert', 'label' => 'Alerts' ),
		array( 'key' => 'pub', 'label' => 'Publications' ),
		array( 'key' => 'news', 'label' => 'News & Events' ),
		array( 'key' => 'life', 'label' => 'Life at Skrine' ),
	);
	foreach ( $types as $k => $label ) {
		$type_list[] = array( 'key' => $k, 'label' => $label );
	}
	return array(
		'SKRINE_ARCHIVE_COLLECTIONS' => (object) $cols,
		'SKRINE_ARCHIVE_INDEX'       => (object) $index,
		'SKRINE_ARCHIVE_LIST'        => $list,
		'SKRINE_ARCHIVE_TYPES'       => $type_list,
		'SKRINE_ARCHIVE_BEFORE'      => $before,
	);
}

/* ---------- an article's text: /skrine-data/archive-text.js?c=<section>&y=<year> ---------- */
add_action( 'init', function () {
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $path !== $home . '/skrine-data/archive-text.js' ) {
		return;
	}
	$key  = isset( $_GET['c'] ) ? sanitize_title( wp_unslash( $_GET['c'] ) ) : '';   // phpcs:ignore WordPress.Security.NonceVerification
	$year = isset( $_GET['y'] ) ? absint( $_GET['y'] ) : 0;                           // phpcs:ignore WordPress.Security.NonceVerification
	$args = array( 'post_type' => 'skrine_archive', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true,
		'date_query' => array( array( 'year' => $year ) ) );
	if ( '_items' === $key ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'skrine_collection', 'operator' => 'NOT EXISTS' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	} else {
		$args['tax_query'] = array( array( 'taxonomy' => 'skrine_collection', 'field' => 'slug', 'terms' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$text = array();
	foreach ( get_posts( $args ) as $p ) {
		$text[ $p->post_name ?: (string) $p->ID ] = array( skrine_body( $p ) );
	}
	status_header( 200 );
	header( 'Content-Type: application/javascript; charset=utf-8' );
	header( isset( $_GET['v'] ) ? 'Cache-Control: public, max-age=31536000, immutable' : 'Cache-Control: no-cache' ); // phpcs:ignore WordPress.Security.NonceVerification
	echo 'window.SKRINE_ARCHIVE_TEXT = window.SKRINE_ARCHIVE_TEXT || {};' . "\n"
		. 'window.SKRINE_ARCHIVE_TEXT[' . wp_json_encode( $key . '-' . $year ) . '] = ' . wp_json_encode( (object) $text, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ";\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}, 21 );

/* where an article's text comes from (js/archive-article.js) */
add_action( 'wp_head', function () {
	if ( ! skrine_type_ready( 'skrine_archive' ) ) {
		return;
	}
	$base = home_url( 'skrine-data/archive-text.js' );
	echo '<script>window.SKRINE_ARCHIVE_TEXT_URL = function (c, y) { return ' . wp_json_encode( $base ) . ' + "?c=" + encodeURIComponent(c) + "&y=" + y + "&v=' . (int) get_option( 'skrine_data_ver', 1 ) . '"; };</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 1 );

/* ---------- an archived alert's text: /skrine-data/alert-archive-text.js?y=<year> ----------
   The archived alerts (the older alerts from skrine.com, and any ticked "Archive") are many: their text is
   served a year at a time, for the alert being read (js/alert-page.js), not with every page's alerts. */
add_action( 'init', function () {
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $path !== $home . '/skrine-data/alert-archive-text.js' ) {
		return;
	}
	$year  = isset( $_GET['y'] ) ? absint( $_GET['y'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$cache = 'skrine_alert_arc_' . $year . '_' . (int) get_option( 'skrine_data_ver', 1 );
	$text  = get_transient( $cache );
	if ( ! is_array( $text ) ) {
		$text = array();
		$refs = skrine_area_refs();
		$args = array( 'post_type' => 'skrine_alert', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true,
			'orderby' => 'modified', 'order' => 'ASC', // 2.42.2: same title twice → the last-edited copy is written last, so it wins
			'meta_key' => '_sk_archived', 'meta_value' => '1', 'date_query' => array( array( 'year' => $year ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( get_posts( $args ) as $p ) {
			list( , $entry ) = skrine_alert_parts( $p, $refs );
			if ( $entry ) {
				$text[ $entry['slug'] ] = $entry;
			}
		}
		set_transient( $cache, $text, DAY_IN_SECONDS );
	}
	status_header( 200 );
	header( 'Content-Type: application/javascript; charset=utf-8' );
	header( isset( $_GET['v'] ) ? 'Cache-Control: public, max-age=31536000, immutable' : 'Cache-Control: no-cache' ); // phpcs:ignore WordPress.Security.NonceVerification
	echo 'window.SKRINE_ALERTS_ARCHIVE_TEXT = window.SKRINE_ALERTS_ARCHIVE_TEXT || {};' . "\n"
		. 'window.SKRINE_ALERTS_ARCHIVE_TEXT[' . wp_json_encode( (string) $year ) . '] = ' . wp_json_encode( (object) $text, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ";\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}, 21 );

/* where an archived alert's text comes from (js/alert-page.js): WordPress once the alerts are imported,
   else the design's own files (js/alerts-archive/<year>.js, in the theme) */
add_action( 'wp_head', function () {
	if ( skrine_type_ready( 'skrine_alert' ) ) {
		$base = home_url( 'skrine-data/alert-archive-text.js' );
		echo '<script>window.SKRINE_ALERTS_ARCHIVE_TEXT_URL = function (y) { return ' . wp_json_encode( $base ) . ' + "?y=" + y + "&v=' . (int) get_option( 'skrine_data_ver', 1 ) . '"; };</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		$base = get_template_directory_uri() . '/js/alerts-archive/';
		echo '<script>window.SKRINE_ALERTS_ARCHIVE_TEXT_URL = function (y) { return ' . wp_json_encode( $base ) . ' + y + ".js"; };</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}, 1 );

/* ---------- the list in wp-admin: newest first, with the section ---------- */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'skrine_archive' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', array( 'date' => 'DESC', 'menu_order' => 'ASC' ) );
	}
} );

/* ---------- 2.37.0: "Archive" / "Restore from the Archive" under an alert's or a publication's title ----------
   As Life at Skrine (inc/life.php): one click ticks or unticks the item's "Archive" box, so it leaves the Alerts or
   Publications page and is listed in the Archive (or comes back). Also as bulk actions, and archived items show
   "Archived" beside their title in the list. */
function skrine_archivable_types() {
	return array(
		'skrine_alert'       => array( 'alert', 'alerts', 'Alerts' ),
		'skrine_publication' => array( 'publication', 'publications', 'Publications' ),
	);
}
function skrine_item_set_archived( $id, $on ) {
	if ( ! isset( skrine_archivable_types()[ get_post_type( $id ) ] ) || ! current_user_can( 'edit_post', $id ) ) {
		return false;
	}
	if ( $on ) {
		update_post_meta( $id, '_sk_archived', '1' );
	} else {
		delete_post_meta( $id, '_sk_archived' );
	}
	clean_post_cache( $id );
	// the site's copy of the lists is refreshed, as when an item is saved (inc/data.php)
	if ( function_exists( 'skrine_bump_data' ) ) {
		skrine_bump_data();
	}
	return true;
}
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( ! isset( skrine_archivable_types()[ $post->post_type ] ) || ! current_user_can( 'edit_post', $post->ID ) ) {
		return $actions;
	}
	$on  = (bool) skrine_meta( $post->ID, 'archived' );
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=skrine_item_archive&post=' . $post->ID . '&to=' . ( $on ? '0' : '1' ) ), 'skrine_item_archive_' . $post->ID );
	$tip = $on ? 'Put it back on its page' : 'Take it off its page and keep it in the Archive';
	$actions['skrine_archive'] = '<a href="' . esc_url( $url ) . '" title="' . esc_attr( $tip ) . '">' . ( $on ? 'Restore from the Archive' : 'Archive' ) . '</a>';
	return $actions;
}, 10, 2 );
add_action( 'admin_post_skrine_item_archive', function () {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	check_admin_referer( 'skrine_item_archive_' . $id );
	$on   = ! empty( $_GET['to'] );
	$type = get_post_type( $id );
	skrine_item_set_archived( $id, $on );
	$back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . $type );
	wp_safe_redirect( add_query_arg( 'skrine_archived_msg', $on ? 'archived' : 'restored', remove_query_arg( array( 'skrine_archived_msg', 'skrine_archived_n' ), $back ) ) );
	exit;
} );
foreach ( array_keys( skrine_archivable_types() ) as $skrine_atype ) {
	add_filter( 'bulk_actions-edit-' . $skrine_atype, function ( $a ) {
		$a['skrine_archive'] = 'Archive';
		$a['skrine_restore'] = 'Restore from the Archive';
		return $a;
	} );
	add_filter( 'handle_bulk_actions-edit-' . $skrine_atype, function ( $back, $action, $ids ) {
		if ( 'skrine_archive' !== $action && 'skrine_restore' !== $action ) {
			return $back;
		}
		$n = 0;
		foreach ( $ids as $id ) {
			$n += skrine_item_set_archived( (int) $id, 'skrine_archive' === $action ) ? 1 : 0;
		}
		return add_query_arg( array( 'skrine_archived_msg' => 'skrine_archive' === $action ? 'archived' : 'restored', 'skrine_archived_n' => $n ), remove_query_arg( array( 'skrine_archived_msg', 'skrine_archived_n' ), $back ) );
	}, 10, 3 );
}
unset( $skrine_atype );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'edit' !== $screen->base || ! isset( skrine_archivable_types()[ $screen->post_type ] ) || empty( $_GET['skrine_archived_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$t   = skrine_archivable_types()[ $screen->post_type ];
	$n   = isset( $_GET['skrine_archived_n'] ) ? absint( $_GET['skrine_archived_n'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$msg = 'archived' === $_GET['skrine_archived_msg'] // phpcs:ignore WordPress.Security.NonceVerification
		? sprintf( '%d %s moved to the Archive.', $n, 1 === $n ? $t[0] : $t[1] )
		: sprintf( '%d %s back on the %s page.', $n, 1 === $n ? $t[0] : $t[1], $t[2] );
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
} );
add_filter( 'display_post_states', function ( $states, $post ) {
	if ( isset( skrine_archivable_types()[ $post->post_type ] ) && skrine_meta( $post->ID, 'archived' ) ) {
		$states['skrine_archived'] = 'Archived';
	}
	return $states;
}, 10, 2 );
