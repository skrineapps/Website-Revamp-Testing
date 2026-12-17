<?php
/**
 * Sectors (wp-admin → Sectors): one post per sector.
 *
 * The Sectors page and each sector's page are drawn by the design's own script
 * (js/capabilities-v2.js), exactly as before; WordPress hands it the sectors in the same shape as
 * js/practice-data-v2.js (inc/practices.php adds them to window.SKRINE_CAPABILITIES_V2).
 *
 * A sector with "This sector also has a disputes side" ticked shows two boxes under Our Work,
 * Advisory and Disputes, each with its own work and Key Contacts (no separate Key Contacts box).
 * Without it, one Key Contacts box beside the overview. When the disputes side has its own
 * write-up (overview or Our Work) it is also a disputes page, practice-area-v2.html?disputes=…,
 * linked from Dispute Resolution, with the same fields as a practice area's disputes side.
 *
 * Related Practice Areas: the ones sharing the most Key Contacts (up to four), automatically;
 * editors can always show or never show particular practice areas.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the fields (see skrine_fields() in inc/content-types.php) ---------- */
function skrine_sector_fields() {
	// practice areas to choose from (Related Practice Areas)
	$areas = array();
	foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) ) as $p ) {
		$kind = skrine_meta( $p->ID, 'kind' ) ?: 'practice';
		if ( in_array( $kind, array( 'practice', 'disputes-only' ), true ) && $p->post_name ) {
			$areas[ $p->post_name ] = $p->post_title;
		}
	}
	// the disputes side: the same fields as a practice area's
	$disputes = array();
	foreach ( skrine_practice_fields() as $k => $def ) {
		if ( 0 === strpos( $k, 'd_' ) || in_array( $k, array( 'h_disputes', 'has_disputes' ), true ) ) {
			$disputes[ $k ] = $def;
		}
	}
	$disputes['has_disputes'] = array( 'Disputes side', 'checkbox', 'This sector also has a disputes side: Our Work then shows two boxes, Advisory and Disputes, each with its own work and Key Contacts' );
	// $disputes['d_title'][2]   = 'e.g. "Aviation Disputes". With an overview or Our Work below, the disputes side is also a page of its own, linked from Dispute Resolution.';
	// (2.23.0: the has_disputes and d_title help is reworded below)
	$disputes['d_slug'][2]    = 'The end of the address, practice-area-v2.html?disputes=…  Leave empty for "<this sector>-disputes".';
	// (2.23.0: what each one is for, in plain words; the Disputes tab also has a note, admin/sector-tools.js)
	$disputes['has_disputes'][2] = 'This sector also has a disputes team. Our Work on the sector page then shows two boxes, Advisory and Disputes, each with its own work and Key Contacts. Fill them in on the "Disputes" tab above.';
	$disputes['d_title'][2]      = 'e.g. "Aviation Disputes". The title of the separate disputes page (opened from Dispute Resolution).';
	$disputes['d_img'][2]        = 'Not shown at the moment: the disputes pages use the quotes band (Accolades) instead of a photo.';
	return array_merge(
		array(
			'h_page'       => array( 'This sector', 'heading', '' ),
			'img'          => array( 'Header image', 'file', 'The photo at the top of the sector\'s page (and on the Sectors page). Landscape, at least 2000 × 900 px, JPG under 500 KB.' ),
			'intro'        => array( 'Overview', 'lines', 'One paragraph per line.' ),
			// 2.25.0: the sector's directory testimonials, in the quotes band under the photo
			'quotes'       => array( 'Accolades', 'quotes', 'The quotes band under the photo. The quote, then the source on its own line starting with "—" (e.g. "— Chambers Asia-Pacific"). Leave a blank line between quotes. Leave empty for no band.' ),
			'contacts'     => array( 'Key Contacts', 'people', 'With a disputes side, these show in the Advisory box; the disputes contacts are set below.' ),
			'groups'       => array( 'Our Work', 'sections', 'With a heading: "## Heading" then one point per line (a heading with nothing under it is a label over the rows after it). Without one: one row per line. Leave a blank line between groups. With a disputes side, this is the Advisory box.' ),
			// 2.31.0: the sector's rankings and selected matters, after Our Work (as on a practice area's page);
			// each section shows only when something is typed in
			'h_recognition' => array( 'Recognition', 'heading', 'The sector\'s rankings, shown after Our Work. Leave it empty and the sector page has no Recognition section.' ),
			'recognition'   => array( 'Recognition', 'lines', 'One ranking per line: "Directory Year: Area; Band", e.g. "Chambers Asia-Pacific 2026: Shipping; Band 2". Each line is one badge.' ),
			'h_matters'     => array( 'Selected Matters', 'heading', 'Only the matters typed here show on the sector page, in this order. Leave it empty and the page has no Selected Matters section.' ),
			'matters'       => array( 'Matters', 'sections', 'One matter per line. To give a card its title, put "## Card title" on the line above (otherwise a title is made from the text).' ),
			'h_related'    => array( 'Related Practice Areas', 'heading', 'Up to four practice areas, picked automatically (the ones sharing the most Key Contacts). Choose any to always show (they come first) or never show.' ),
			'related_add'  => array( 'Always show', 'choices', '', $areas ),
			'related_hide' => array( 'Never show', 'choices', '', $areas ),
		),
		$disputes
	);
}

/* ---------- the data for the design's script ---------- */
/* the sectors from wp-admin, and their disputes pages added to $disputes */
function skrine_sectors_data( $disputes ) {
	// the design's own disputes pages for sectors are replaced by the sectors' disputes sides
	foreach ( $disputes as $k => $x ) {
		if ( isset( $x['parentType'] ) && 'sector' === $x['parentType'] ) {
			unset( $disputes[ $k ] );
		}
	}
	$sectors = array();
	// foreach ( skrine_query( 'skrine_sector' ) as $p ) {
	// (2.23.0: the published ones, and in a preview also the one being edited, even as a draft: inc/sector-tools.php)
	foreach ( apply_filters( 'skrine_sector_posts', skrine_query( 'skrine_sector' ) ) as $p ) {
		$slug = $p->post_name;
		if ( '' === $slug ) {
			continue;
		}
		$s = array(
			'slug'        => $slug,
			'title'       => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
			'intro'       => skrine_lines( skrine_meta( $p->ID, 'intro' ) ),
			'quotes'      => skrine_quotes( skrine_meta( $p->ID, 'quotes' ) ),
			'groups'      => skrine_practice_groups( skrine_meta( $p->ID, 'groups' ) ),
			'contacts'    => skrine_lines( skrine_meta( $p->ID, 'contacts' ) ),
			'img'         => (string) skrine_meta( $p->ID, 'img' ),
			'related'     => skrine_lines( skrine_meta( $p->ID, 'related_add' ) ),
			'relatedHide' => skrine_lines( skrine_meta( $p->ID, 'related_hide' ) ),
			// 2.31.0: Recognition and Selected Matters on the sector page (only what is typed in)
			'recognition' => skrine_lines( skrine_meta( $p->ID, 'recognition' ) ),
			'matters'     => skrine_practice_matters( skrine_meta( $p->ID, 'matters' ) ),
		);
		if ( skrine_meta( $p->ID, 'has_disputes' ) ) {
			$side = skrine_practice_side( $p->ID, 'd_' );
			if ( $side['intro'] || $side['groups'] ) {
				// a disputes write-up: its own page too
				$dslug = sanitize_title( skrine_meta( $p->ID, 'd_slug' ) ?: $slug . '-disputes' );
				$title = trim( (string) skrine_meta( $p->ID, 'd_title' ) );
				$disputes[ $dslug ] = array_merge(
					array(
						'slug'       => $dslug,
						'title'      => '' !== $title ? $title : $s['title'] . ' Disputes',
						'img'        => (string) skrine_meta( $p->ID, 'd_img' ),
						'quotes'     => skrine_quotes( skrine_meta( $p->ID, 'd_quotes' ) ),
						'parent'     => $slug,
						'parentType' => 'sector',
					),
					$side
				);
				$s['disputes'] = $dslug;
			} else {
				// only disputes lawyers: the Disputes box with its Key Contacts
				$s['disputesContacts'] = $side['contacts'];
			}
		}
		$sectors[] = $s;
	}
	return array( $sectors, $disputes );
}

/* ---------- the text for search engines (the design's script replaces it) ---------- */
add_shortcode( 'skrine_sector_page', function () {
	$d = skrine_practice_lookup();
	if ( ! $d ) {
		return '';
	}
	$want = isset( $_GET['sector'] ) ? sanitize_title( wp_unslash( $_GET['sector'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	foreach ( $d['sectors'] as $s ) {
		if ( $s['slug'] !== $want ) {
			continue;
		}
		$out = '<header class="page-head"><h1 class="page-title">' . esc_html( $s['title'] ) . '</h1></header>';
		foreach ( $s['intro'] as $t ) {
			$out .= '<p>' . esc_html( $t ) . '</p>';
		}
		if ( $s['groups'] ) {
			$out .= '<section><h2>Our Work</h2>';
			foreach ( $s['groups'] as $g ) {
				$out .= ( '' !== $g['title'] ? '<h3>' . esc_html( $g['title'] ) . '</h3>' : '' ) . '<ul>';
				foreach ( $g['items'] as $t ) {
					$out .= '<li>' . esc_html( $t ) . '</li>';
				}
				$out .= '</ul>';
			}
			$out .= '</section>';
		}
		if ( $s['contacts'] ) {
			$out .= '<section><h2>Key Contacts</h2><ul>';
			foreach ( $s['contacts'] as $n ) {
				$href  = skrine_person_link( $n );
				$out  .= '<li>' . ( $href ? '<a href="' . esc_url( home_url( $href ) ) . '">' . esc_html( $n ) . '</a>' : esc_html( $n ) ) . '</li>';
			}
			$out .= '</ul></section>';
		}
		return $out;
	}
	return '';
} );

add_shortcode( 'skrine_sector_index', function () {
	$d = skrine_practice_lookup();
	if ( ! $d ) {
		return '';
	}
	$out = '';
	foreach ( $d['sectors'] as $s ) {
		$out .= '<li><a href="' . esc_url( home_url( 'sector-v2.html?sector=' . rawurlencode( $s['slug'] ) ) ) . '">' . esc_html( $s['title'] ) . '</a></li>';
	}
	return $out;
} );

/* ---------- the edit screen and the list ---------- */
add_filter( 'enter_title_here', function ( $text, $post ) {
	return 'skrine_sector' === $post->post_type ? 'Sector name' : $text;
}, 10, 2 );

// a slug is needed for the page address: make one from the title when it is first saved
add_filter( 'wp_insert_post_data', function ( $data ) {
	if ( 'skrine_sector' === $data['post_type'] && '' === $data['post_name'] && '' !== $data['post_title'] && 'auto-draft' !== $data['post_status'] ) {
		$data['post_name'] = sanitize_title( $data['post_title'] );
	}
	return $data;
} );

add_filter( 'manage_skrine_sector_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'title' === $k ) {
			$out['skrine_disputes'] = 'Disputes side';
		}
	}
	unset( $out['date'] );
	return $out;
} );
add_action( 'manage_skrine_sector_posts_custom_column', function ( $col, $id ) {
	if ( 'skrine_disputes' === $col ) {
		echo skrine_meta( $id, 'has_disputes' ) ? esc_html( skrine_meta( $id, 'd_title' ) ?: 'Yes' ) : '—';
	}
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'skrine_sector' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'title' );
		$q->set( 'order', 'ASC' );
	}
} );
