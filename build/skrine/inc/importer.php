<?php
/**
 * Skrine → Import: puts the design's content into WordPress.
 *   1. images      → Media Library (seed/media.json)
 *   2. alerts, publications, news, deals → posts (seed/*.json), with their images
 *   3. page wording → each page's content (content/*.html), image links pointing at the Media Library
 * Runs in small batches from the browser, so it never times out. Safe to run again: anything
 * already imported is skipped, and page wording is only filled in where a page is still empty.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_seed( $name ) {
	$file = get_template_directory() . '/seed/' . $name . '.json';
	return file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
}

function skrine_media_map() {
	return (array) get_option( 'skrine_media_map', array() );
}

/* attachment id for a design image path such as "images/news/x.jpg" (imports it if needed) */
function skrine_media_id( $rel ) {
	$map = skrine_media_map();
	if ( isset( $map[ $rel ] ) && get_post( $map[ $rel ] ) ) {
		return (int) $map[ $rel ];
	}
	$src = get_template_directory() . '/' . $rel;
	if ( ! $rel || ! file_exists( $src ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = wp_tempnam( basename( $rel ) );
	copy( $src, $tmp );
	$name  = basename( $rel );
	$title = ucwords( trim( preg_replace( '/[-_]+/', ' ', pathinfo( $name, PATHINFO_FILENAME ) ) ) );
	$id    = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return 0;
	}
	update_post_meta( $id, '_skrine_source', $rel );
	$map         = skrine_media_map();
	$map[ $rel ] = $id;
	update_option( 'skrine_media_map', $map, false );
	return (int) $id;
}

/* point design image links ("images/…") at the Media Library copies */
function skrine_media_links( $html ) {
	// (2.22.0: and old skrine.com files already copied, "Old site files")
	$html = skrine_old_file_links( $html );
	$map  = skrine_media_map();
	return preg_replace_callback( '#(?<![\w./-])images/[^"\'\s)&<>?]+#', function ( $m ) use ( $map ) {
		$rel = rawurldecode( $m[0] );
		if ( isset( $map[ $rel ] ) ) {
			$url = wp_get_attachment_url( $map[ $rel ] );
			if ( $url ) {
				return $url;
			}
		}
		return $m[0];
	}, $html );
}

/* ---------- the old site's files (2.22.0) ----------
   PDFs and pictures that alerts, publications and news still linked to on www.skrine.com (seed/old_files.json,
   build.js). Each is downloaded from skrine.com into the Media Library, then every link to it (the text and the
   fields) is pointed at the copy, so nothing breaks when the old site is switched off. Run again: only files
   not yet copied are downloaded (a list of those that failed is shown on Skrine → Import). */
function skrine_file_map() {
	return (array) get_option( 'skrine_file_map', array() );
}

/* a pattern for the old address in any spelling: http or https, with or without www, any case, "&" or "&amp;" */
function skrine_old_file_pattern( $url ) {
	$path = preg_replace( '#^https?://(?:www\.)?skrine\.com#i', '', (string) $url );
	// return '#https?://(?:www\.)?skrine\.com' . str_replace( '&', '(?:&|&amp;)', preg_quote( $path, '#' ) ) . '(?![\w%/-])#i';
	// (a character written as an HTML code in the old address, e.g. "&ndash;": the code, the character, or %E2%80%93)
	$re = '';
	foreach ( preg_split( '/(&#?\w+;)/', $path, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $bit ) {
		if ( preg_match( '/^&#?\w+;$/', $bit ) && '&amp;' !== $bit && $bit !== ( $ch = html_entity_decode( $bit, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) {
			$alts = array_unique( array( preg_quote( $bit, '#' ), preg_quote( $ch, '#' ), preg_quote( rawurlencode( $ch ), '#' ), '&\#' . mb_ord( $ch, 'UTF-8' ) . ';' ) );
			$re  .= '(?:' . implode( '|', $alts ) . ')';
		} else {
			$re .= str_replace( '&', '(?:&|&amp;)', preg_quote( $bit, '#' ) );
		}
	}
	return '#https?://(?:www\.)?skrine\.com' . $re . '(?![\w%/-])#iu';
}

/* the address to download: HTML codes turned back into characters ("&ndash;" → "–", sent as %E2%80%93) */
function skrine_old_file_fetch_url( $url ) {
	$url = html_entity_decode( (string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return preg_replace_callback( '/[^\x21-\x7E]+/', function ( $m ) {
		return rawurlencode( $m[0] );
	}, $url );
}

/* old file addresses in a piece of text → the Media Library copies (for content imported after the files) */
function skrine_old_file_links( $html ) {
	$map = skrine_file_map();
	if ( ! $map || false === stripos( (string) $html, 'skrine.com' ) ) {
		return $html;
	}
	foreach ( $map as $url => $id ) {
		$new = wp_get_attachment_url( $id );
		if ( $new ) {
			$html = preg_replace_callback( skrine_old_file_pattern( $url ), function () use ( $new ) {
				return $new;
			}, $html );
		}
	}
	return $html;
}

/* every saved link to an old file → its copy (the text of any post, and the theme's own fields) */
function skrine_old_file_relink( $url, $new ) {
	global $wpdb;
	if ( ! $new ) {
		return;
	}
	$re   = skrine_old_file_pattern( $url );
	$path = preg_replace( '#^https?://(?:www\.)?skrine\.com#i', '', $url );
	$like = '%' . $wpdb->esc_like( 'skrine.com' . strtok( $path, '?&' ) ) . '%'; // LIKE ignores case
	$swap = function () use ( $new ) {
		return $new;
	};
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_content LIKE %s", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $ids as $id ) {
		$old = (string) get_post_field( 'post_content', $id, 'raw' );
		$out = preg_replace_callback( $re, $swap, $old );
		if ( null !== $out && $out !== $old ) {
			// straight to the database: saving the post would run the save hooks (footnote numbers, checks)
			$wpdb->update( $wpdb->posts, array( 'post_content' => $out ), array( 'ID' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( (int) $id );
		}
	}
	$metas = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key LIKE %s AND meta_value LIKE %s", $wpdb->esc_like( '_sk_' ) . '%', $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $metas as $m ) {
		$out = preg_replace_callback( $re, $swap, (string) $m->meta_value );
		if ( null !== $out && $out !== $m->meta_value ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $out ), array( 'meta_id' => (int) $m->meta_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_cache_delete( (int) $m->post_id, 'post_meta' );
		}
	}
}

/* one old file: copied into the Media Library (once), then its links pointed at the copy */
function skrine_old_file_copy( $url ) {
	$map = skrine_file_map();
	$id  = isset( $map[ $url ] ) && get_post( $map[ $url ] ) ? (int) $map[ $url ] : 0;
	if ( ! $id ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$failed = (array) get_option( 'skrine_file_failed', array() );
		// $tmp    = download_url( $url, 90 );
		$tmp    = download_url( skrine_old_file_fetch_url( $url ), 90 );
		if ( is_wp_error( $tmp ) ) {
			$failed[ $url ] = $tmp->get_error_message();
			update_option( 'skrine_file_failed', $failed, false );
			return 0;
		}
		// skrine.com answers a wrong address with a web page, not an error: a ".pdf" must really be a PDF
		if ( preg_match( '/\.pdf$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) && '%PDF' !== (string) file_get_contents( $tmp, false, null, 0, 4 ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$failed[ $url ] = 'www.skrine.com sent a web page instead of the PDF (the address may be wrong)';
			update_option( 'skrine_file_failed', $failed, false );
			return 0;
		}
		$name = sanitize_file_name( rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) );
		if ( '' === $name || false === strpos( $name, '.' ) ) {
			$name = 'skrine-file-' . substr( md5( $url ), 0, 8 ) . ( $name ? '-' . $name : '' );
		}
		$title = ucwords( trim( preg_replace( '/[-_]+/', ' ', pathinfo( $name, PATHINFO_FILENAME ) ) ) );
		$id    = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, $title );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$failed[ $url ] = $id->get_error_message();
			update_option( 'skrine_file_failed', $failed, false );
			return 0;
		}
		update_post_meta( $id, '_skrine_source', $url );
		$map         = skrine_file_map();
		$map[ $url ] = (int) $id;
		update_option( 'skrine_file_map', $map, false );
		unset( $failed[ $url ] );
		update_option( 'skrine_file_failed', $failed, false );
	}
	skrine_old_file_relink( $url, wp_get_attachment_url( $id ) );
	return (int) $id;
}

function skrine_seeded_post( $type, $key ) {
	$found = get_posts( array(
		'post_type'   => $type,
		// 'post_status' => 'any',
		// (2.37.6) the Bin too: "any" leaves out binned items, so a page moved to the Bin was made again by the next
		// import (the old Construction, Engineering, Projects and Infrastructure page came back that way). Now
		// something in the Bin counts as there and stays deleted.
		'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
		'numberposts' => 1,
		'meta_key'    => '_skrine_seed',
		'meta_value'  => $key,
		'fields'      => 'ids',
	) );
	return $found ? (int) $found[0] : 0;
}

/* an item imported earlier without its full text (e.g. an alert that only had its title and summary) gets the
   text now. Only empty parts are filled: wording edited in WordPress is never replaced. */
function skrine_import_fill_blanks( $id, $r ) {
	if ( empty( $r['body'] ) || '' !== trim( (string) get_post_field( 'post_content', $id ) ) ) {
		return;
	}
	wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( skrine_media_links( $r['body'] ) ) ) );
	foreach ( (array) ( isset( $r['meta'] ) ? $r['meta'] : array() ) as $k => $v ) {
		if ( '' !== (string) $v && '' === (string) get_post_meta( $id, '_sk_' . $k, true ) ) {
			update_post_meta( $id, '_sk_' . $k, wp_slash( $v ) );
		}
	}
}

function skrine_set_term( $post_id, $name, $tax ) {
	if ( ! $name ) {
		return;
	}
	$t = term_exists( $name, $tax );
	if ( ! $t ) {
		$t = wp_insert_term( $name, $tax );
	}
	if ( ! is_wp_error( $t ) ) {
		wp_set_object_terms( $post_id, array( (int) $t['term_id'] ), $tax );
	}
}

function skrine_import_item( $type, $r ) {
	$key = $type . ':' . $r['key'];
	// if ( skrine_seeded_post( $type, $key ) ) {
	// 	return;
	// }
	$old = skrine_seeded_post( $type, $key );
	if ( $old ) {
		skrine_import_fill_blanks( $old, $r );
		return;
	}
	$id = wp_insert_post( array(
		'post_type'    => $type,
		'post_status'  => 'publish',
		'post_title'   => $r['title'],
		'post_content' => isset( $r['body'] ) ? wp_slash( skrine_media_links( $r['body'] ) ) : '',
		'post_excerpt' => isset( $r['excerpt'] ) ? $r['excerpt'] : '',
		'post_date'    => isset( $r['date'] ) ? $r['date'] . ' 09:00:00' : current_time( 'mysql' ),
		'menu_order'   => isset( $r['order'] ) ? (int) $r['order'] : 0,
		'post_name'    => isset( $r['slug'] ) ? $r['slug'] : '',
	), true );
	if ( is_wp_error( $id ) ) {
		return;
	}
	update_post_meta( $id, '_skrine_seed', $key );
	foreach ( (array) ( isset( $r['meta'] ) ? $r['meta'] : array() ) as $k => $v ) {
		// update_post_meta( $id, '_sk_' . $k, $v );
		update_post_meta( $id, '_sk_' . $k, wp_slash( $v ) ); // keeps backslashes (e.g. "\b" in a pattern)
	}
	if ( ! empty( $r['topic'] ) ) {
		skrine_set_term( $id, $r['topic'], 'skrine_topic' );
	}
	if ( ! empty( $r['category'] ) ) {
		skrine_set_term( $id, $r['category'], 'skrine_news_cat' );
	}
	// an archive article: its section, by its key (created first, skrine_import_collections)
	if ( ! empty( $r['collection'] ) ) {
		$t = get_term_by( 'slug', $r['collection'], 'skrine_collection' );
		if ( $t ) {
			wp_set_object_terms( $id, array( (int) $t->term_id ), 'skrine_collection' );
		}
	}
	// an honour: its directory, by its key (created first, skrine_import_award_dirs)
	if ( ! empty( $r['award_dir'] ) ) {
		$t = get_term_by( 'slug', $r['award_dir'], 'skrine_award_dir' );
		if ( $t ) {
			wp_set_object_terms( $id, array( (int) $t->term_id ), 'skrine_award_dir' );
		}
	}
	if ( ! empty( $r['image'] ) ) {
		$aid = skrine_media_id( $r['image'] );
		if ( $aid ) {
			set_post_thumbnail( $id, $aid );
		}
	}
	if ( ! empty( $r['gallery'] ) ) {
		$ids = array_filter( array_map( 'skrine_media_id', $r['gallery'] ) );
		update_post_meta( $id, '_sk_gallery', implode( ',', $ids ) );
	}
}

/* ---------- the steps ---------- */
function skrine_import_steps() {
	return array(
		'media'        => array( 'Images → Media Library', 4 ),
		'people'       => array( 'People', 20 ),
		'alerts'       => array( 'Alerts', 25 ),
		// the older alerts from skrine.com, kept in the Archive (ticked "Archive"); a smaller batch, as each has its full text
		'alerts_archive' => array( 'Older alerts (Archive)', 20 ),
		'publications' => array( 'Publications', 10 ),
		'news'         => array( 'News', 10 ),
		'deals'        => array( 'Deals', 10 ),
		'jobs'         => array( 'Jobs', 20 ),
		'practices'    => array( 'Practice Areas', 10 ),
		'sectors'      => array( 'Sectors', 10 ),
		// 2.25.0: the Dec 2026 directory testimonials into lawyers, practice areas and sectors imported before (once)
		'testimonials' => array( 'Testimonials (Dec 2026)', 25 ),
		'archive'      => array( 'Archive', 25 ),
		'life'         => array( 'Life at Skrine stories', 10 ),
		// 2.28.0: the Awards page: its directories (with their badges), then every honour's write-up
		'awards'       => array( 'Awards', 10 ),
		// 2.22.0: PDFs and pictures still on www.skrine.com → Media Library, links pointed at the copies
		// (after the content, so the links to change are there; 2 a batch, as some PDFs are large)
		'old_files'    => array( 'Old site files (PDFs) → Media Library', 2 ),
		'pages'        => array( 'Page wording', 6 ),
	);
}

/* 2.28.0: the Awards page's directories with their details and badges, before their honours */
function skrine_import_award_dirs() {
	foreach ( skrine_seed( 'award-dirs' ) as $i => $c ) {
		if ( get_term_by( 'slug', $c['key'], 'skrine_award_dir' ) ) {
			continue;
		}
		$new = wp_insert_term( $c['name'], 'skrine_award_dir', array( 'slug' => $c['key'] ) );
		if ( is_wp_error( $new ) ) {
			continue;
		}
		update_term_meta( $new['term_id'], 'skrine_about', isset( $c['about'] ) ? $c['about'] : '' );
		update_term_meta( $new['term_id'], 'skrine_accolade', isset( $c['accolade'] ) ? $c['accolade'] : '' );
		update_term_meta( $new['term_id'], 'skrine_ayear', isset( $c['year'] ) ? $c['year'] : '' );
		update_term_meta( $new['term_id'], 'skrine_order', (string) ( $i + 1 ) );
		// the badge into the Media Library (else the design's file in the theme)
		$aid = ! empty( $c['badge'] ) ? skrine_media_id( $c['badge'] ) : 0;
		update_term_meta( $new['term_id'], 'skrine_badge', $aid ? (string) $aid : ( isset( $c['badge'] ) ? $c['badge'] : '' ) );
	}
}

/* the Archive's sections (COVID-19, Legal Insights) with their details, before their articles */
function skrine_import_collections() {
	foreach ( skrine_seed( 'archive-collections' ) as $i => $c ) {
		$t = get_term_by( 'slug', $c['key'], 'skrine_collection' );
		if ( $t ) {
			continue;
		}
		$new = wp_insert_term( $c['title'], 'skrine_collection', array( 'slug' => $c['key'] ) );
		if ( is_wp_error( $new ) ) {
			continue;
		}
		foreach ( array( 'short', 'range', 'intro', 'label' ) as $k ) {
			update_term_meta( $new['term_id'], 'skrine_' . $k, isset( $c[ $k ] ) ? $c[ $k ] : '' );
		}
		update_term_meta( $new['term_id'], 'skrine_order', (string) ( $i + 1 ) );
	}
}

function skrine_import_types() {
	// return array( 'people' => 'skrine_person', 'alerts' => 'skrine_alert', 'publications' => 'skrine_publication', 'news' => 'skrine_news', 'deals' => 'skrine_deal', 'jobs' => 'skrine_job' );
	// return array( 'people' => 'skrine_person', 'alerts' => 'skrine_alert', 'publications' => 'skrine_publication', 'news' => 'skrine_news', 'deals' => 'skrine_deal', 'jobs' => 'skrine_job', 'practices' => 'skrine_practice' );
	// return array( 'people' => 'skrine_person', 'alerts' => 'skrine_alert', 'publications' => 'skrine_publication', 'news' => 'skrine_news', 'deals' => 'skrine_deal', 'jobs' => 'skrine_job', 'practices' => 'skrine_practice', 'sectors' => 'skrine_sector' );
	// return array( 'people' => 'skrine_person', 'alerts' => 'skrine_alert', 'publications' => 'skrine_publication', 'news' => 'skrine_news', 'deals' => 'skrine_deal', 'jobs' => 'skrine_job', 'practices' => 'skrine_practice', 'sectors' => 'skrine_sector', 'archive' => 'skrine_archive' );
	// (+ Life at Skrine stories: the Professional Development talks and the other sections' stories)
	// return array( 'people' => 'skrine_person', 'alerts' => 'skrine_alert', 'publications' => 'skrine_publication', 'news' => 'skrine_news', 'deals' => 'skrine_deal', 'jobs' => 'skrine_job', 'practices' => 'skrine_practice', 'sectors' => 'skrine_sector', 'archive' => 'skrine_archive', 'life' => 'skrine_life' );
	// (+ the older alerts kept in the Archive: alerts too)
	return array( 'people' => 'skrine_person', 'alerts' => 'skrine_alert', 'alerts_archive' => 'skrine_alert', 'publications' => 'skrine_publication', 'news' => 'skrine_news', 'deals' => 'skrine_deal', 'jobs' => 'skrine_job', 'practices' => 'skrine_practice', 'sectors' => 'skrine_sector', 'archive' => 'skrine_archive', 'life' => 'skrine_life', 'awards' => 'skrine_award' );
}

function skrine_import_total( $step ) {
	if ( $step === 'pages' ) {
		return count( skrine_pages() ) + 1;
	}
	return count( skrine_seed( $step ) );
}

function skrine_import_run( $step, $offset, $overwrite_pages = false ) {
	$batch = skrine_import_steps()[ $step ][1];
	$total = skrine_import_total( $step );
	$end   = min( $total, $offset + $batch );

	if ( $step === 'archive' && 0 === (int) $offset ) {
		skrine_import_collections();
	}
	if ( $step === 'awards' && 0 === (int) $offset ) {
		skrine_import_award_dirs();
	}
	if ( $step === 'media' ) {
		$list = skrine_seed( 'media' );
		for ( $i = $offset; $i < $end; $i++ ) {
			skrine_media_id( $list[ $i ] );
		}
	} elseif ( $step === 'testimonials' ) {
		// once only: after that the Client quotes / Accolades fields are the editors' own
		if ( ! get_option( 'skrine_testimonials_2026_12' ) ) {
			$list = skrine_seed( 'testimonials' );
			for ( $i = $offset; $i < $end; $i++ ) {
				$r  = $list[ $i ];
				$id = skrine_seeded_post( $r['type'], $r['type'] . ':' . $r['key'] );
				if ( ! $id ) {
					continue;   // not imported yet: the People / Practice Areas / Sectors step brings it in with these quotes
				}
				foreach ( (array) $r['meta'] as $k => $v ) {
					update_post_meta( $id, '_sk_' . $k, wp_slash( $v ) );
				}
			}
			if ( $end >= $total ) {
				update_option( 'skrine_testimonials_2026_12', 1 );
			}
		}
	} elseif ( $step === 'old_files' ) {
		$list = skrine_seed( 'old_files' );
		for ( $i = $offset; $i < $end; $i++ ) {
			skrine_old_file_copy( $list[ $i ] );
		}
	} elseif ( $step === 'pages' ) {
		$slugs = array_merge( array( 'home' ), array_keys( skrine_pages() ) );
		for ( $i = $offset; $i < $end; $i++ ) {
			$slug = $slugs[ $i ];
			$post = skrine_page_post( $slug );
			$file = get_template_directory() . '/content/' . $slug . '.html';
			if ( ! $post || ! file_exists( $file ) ) {
				continue;
			}
			// a page left from the old site (built with Elementor) always gets the design's wording
			$old_elementor = get_post_meta( $post->ID, '_elementor_edit_mode', true ) === 'builder';
			// if ( trim( $post->post_content ) !== '' && ! $overwrite_pages ) {
			if ( trim( $post->post_content ) !== '' && ! $overwrite_pages && ! $old_elementor ) {
				continue;
			}
			if ( $old_elementor ) {
				// no longer an Elementor page (its old layout, _elementor_data, is kept, not deleted)
				delete_post_meta( $post->ID, '_elementor_edit_mode' );
				// the old site's Elementor page template (canvas, full width) would replace the design's
				if ( 0 === strpos( (string) get_post_meta( $post->ID, '_wp_page_template', true ), 'elementor' ) ) {
					delete_post_meta( $post->ID, '_wp_page_template' );
				}
			}
			wp_update_post( array(
				'ID'           => $post->ID,
				'post_content' => wp_slash( skrine_media_links( file_get_contents( $file ) ) ),
			) );
		}
	} else {
		$rows = skrine_seed( $step );
		$type = skrine_import_types()[ $step ];
		for ( $i = $offset; $i < $end; $i++ ) {
			// 2.28.0: an honour's pictures (the rankings graphics) into the Media Library first, so its text points at them
			if ( 'awards' === $step && ! empty( $rows[ $i ]['body'] ) && preg_match_all( '#(?<![\w./-])images/[^"\'\s)&<>?]+#', $rows[ $i ]['body'], $pics ) ) {
				foreach ( array_unique( $pics[0] ) as $pic ) {
					skrine_media_id( rawurldecode( $pic ) );
				}
			}
			skrine_import_item( $type, $rows[ $i ] );
		}
	}

	if ( $end >= $total ) {
		// from now on the site reads this content type from WordPress (even if it is later emptied)
		$types = skrine_import_types();
		if ( isset( $types[ $step ] ) ) {
			$done   = (array) get_option( 'skrine_imported_types', array() );
			$done[] = $types[ $step ];
			update_option( 'skrine_imported_types', array_values( array_unique( $done ) ) );
		}
		if ( $step === 'pages' ) {
			update_option( 'skrine_import_done', 1 );
			// everything is in: fill the empty Rank Math boxes with the keyword plan (inc/seo-keywords.php)
			if ( function_exists( 'skrine_seo_fill_all' ) ) {
				skrine_seo_fill_all( false );
			}
		}
		skrine_bump_data();
	}
	return array( 'done' => $end, 'total' => $total );
}

/* ---------- admin page ---------- */
add_action( 'admin_menu', function () {
	add_menu_page( 'Skrine', 'Skrine', 'manage_options', 'skrine', 'skrine_import_page', 'dashicons-admin-site-alt3', 3 );
	add_submenu_page( 'skrine', 'Import design content', 'Import', 'manage_options', 'skrine', 'skrine_import_page' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( $hook !== 'toplevel_page_skrine' ) {
		return;
	}
	wp_enqueue_script( 'skrine-import', get_template_directory_uri() . '/admin/import.js', array(), SKRINE_VERSION, true );
	$steps = array();
	foreach ( skrine_import_steps() as $k => $s ) {
		$steps[] = array( 'key' => $k, 'label' => $s[0], 'total' => skrine_import_total( $k ) );
	}
	wp_localize_script( 'skrine-import', 'SKRINE_IMPORT', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'skrine_import' ),
		'steps' => $steps,
	) );
	wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
} );

function skrine_import_page() {
	$done   = get_option( 'skrine_import_done' );
	$counts = array();
	foreach ( skrine_import_types() as $k => $type ) {
		$c            = wp_count_posts( $type );
		$counts[ $k ] = $c ? (int) $c->publish : 0;
	}
	?>
	<div class="wrap skrine-import">
		<h1>Skrine: import the design's content</h1>
		<p>This copies the website's content into WordPress so it can be edited here:</p>
		<ul class="ul-disc">
			<li><strong>Images</strong> go into the <a href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>">Media Library</a>.</li>
			<li><strong>People, Alerts, Publications, News, Deals, Jobs, Practice Areas, Sectors, the Archive and Life at Skrine stories</strong> (the Professional Development talks and the other sections' stories) become posts in their own menus on the left (Upcoming Events starts empty).</li>
			<li><strong>Old site files</strong>: the PDFs and pictures that the content still links to on www.skrine.com are copied into the Media Library, and those links are pointed at the copies.</li>
			<li><strong>Page wording</strong> goes into each page under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>">Pages</a>.</li>
		</ul>
		<p>It runs in small steps and takes a few minutes. Keep this tab open until it says it's finished. Running it again is safe: anything already imported is skipped.</p>

		<?php if ( $done ) : ?>
			<div class="notice notice-success inline"><p>The import has been run. People: <?php echo (int) $counts['people']; ?>, Alerts: <?php echo (int) $counts['alerts']; ?>, Publications: <?php echo (int) $counts['publications']; ?>, News: <?php echo (int) $counts['news']; ?>, Deals: <?php echo (int) $counts['deals']; ?>, Jobs: <?php echo (int) $counts['jobs']; ?>, Practice Areas: <?php echo (int) $counts['practices']; ?>, Sectors: <?php echo (int) $counts['sectors']; ?>, Life at Skrine stories: <?php echo (int) $counts['life']; ?>.</p></div>
		<?php endif; ?>

		<p><label><input type="checkbox" id="skrineOverwrite"> Also replace page wording that has already been edited, with the design's original wording</label></p>
		<p><button type="button" class="button button-primary button-hero" id="skrineRun"><?php echo $done ? 'Run the import again' : 'Start the import'; ?></button></p>

		<div id="skrineProgress" class="skrine-progress" hidden>
			<ol id="skrineSteps"></ol>
			<p id="skrineStatus" aria-live="polite"></p>
		</div>

		<?php
		// 2.22.0: old site files that could not be copied yet (run the import again while www.skrine.com is up)
		$copied = count( skrine_file_map() );
		$failed = (array) get_option( 'skrine_file_failed', array() );
		if ( $copied || $failed ) :
			?>
			<h2>Old site files (PDFs)</h2>
			<p><?php echo (int) $copied; ?> of <?php echo (int) count( skrine_seed( 'old_files' ) ); ?> files from www.skrine.com are in the Media Library, and the links to them point there.</p>
			<?php if ( $failed ) : ?>
				<div class="notice notice-warning inline"><p><strong><?php echo (int) count( $failed ); ?> could not be copied.</strong> Run the import again while www.skrine.com is still up; if one keeps failing, upload it to the Media Library by hand (a copy is in skrine-old-files.zip) and change its link in the alert.</p>
					<ul class="ul-disc">
						<?php foreach ( array_slice( $failed, 0, 30, true ) as $u => $why ) : ?>
							<li><code><?php echo esc_html( $u ); ?></code>: <?php echo esc_html( $why ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'wp_ajax_skrine_import', function () {
	check_ajax_referer( 'skrine_import', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Not allowed', 403 );
	}
	$step = isset( $_POST['step'] ) ? sanitize_key( $_POST['step'] ) : '';
	if ( ! isset( skrine_import_steps()[ $step ] ) ) {
		wp_send_json_error( 'Unknown step', 400 );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$offset    = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
	$overwrite = ! empty( $_POST['overwrite'] );
	wp_send_json_success( skrine_import_run( $step, $offset, $overwrite ) );
} );

/* a nudge until the import has run */
add_action( 'admin_notices', function () {
	if ( get_option( 'skrine_import_done' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && $screen->id === 'toplevel_page_skrine' ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Skrine theme:</strong> the site content is not in WordPress yet. '
		. '<a href="' . esc_url( admin_url( 'admin.php?page=skrine' ) ) . '">Run the import</a> to make it editable.</p></div>';
} );

/* WP-CLI: wp skrine import [--overwrite-pages] */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'skrine import', function ( $args, $assoc ) {
		foreach ( array_keys( skrine_import_steps() ) as $step ) {
			$offset = 0;
			$total  = skrine_import_total( $step );
			while ( $offset < $total ) {
				$r      = skrine_import_run( $step, $offset, ! empty( $assoc['overwrite-pages'] ) );
				$offset = $r['done'];
				WP_CLI::log( sprintf( '%s: %d / %d', $step, $offset, $total ) );
			}
		}
		WP_CLI::success( 'Imported.' );
	} );
}
