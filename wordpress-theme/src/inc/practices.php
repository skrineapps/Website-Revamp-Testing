<?php
/**
 * Practice Areas (wp-admin → Practice Areas): one post per practice area.
 *
 * The pages are drawn by the design's own script (js/capabilities-v2.js), exactly as before;
 * WordPress hands it the content in the same shape as js/practice-data-v2.js
 * (window.SKRINE_CAPABILITIES_V2), plus each practice area's own:
 *   quotes        Accolades: the quotes band at the top of the page
 *   recognition   Recognition: one ranking per line
 *   matters       Selected matters added by hand ({ title, text }); mattersAuto: also the matching
 *                 ones from lawyer profiles; mattersHide; matterMatch: which profile headings match
 *                 (2.32.0: only the matters typed here show; mattersAuto, mattersHide and matterMatch are
 *                 no longer used or sent, and the page has no Selected Matters section when none are typed)
 *   insightKeys   Insights: [ alert practice labels, publication topics ]; insightsAdd; insightsHide
 * A practice area with a disputes side ("This practice area also has a disputes side") brings its
 * disputes page (practice-area-v2.html?disputes=…) with its own Our Work, contacts, recognition,
 * matters and insights. On the practice area's page these join the Our Work, Recognition, Selected
 * Matters and Insights sections, as now.
 *
 * Sectors, the disputes pages under sectors and under Dispute Resolution, and the Dispute Resolution
 * list come from content/practice-base.json for now (written by build.js).
 *
 * For search engines the practice area's text is also printed into the page ([skrine_practice_page],
 * [skrine_practice_index]); the design's script replaces it with the designed page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the fields (see skrine_fields() in inc/content-types.php) ---------- */
function skrine_practice_fields() {
	// $matters_mode = array( 'auto' => 'Mine first, then matching ones from lawyer profiles', 'own' => 'Only mine' );
	// (2.32.0: no "Show" choice any more: only the matters typed in show)
	// $quotes_help  = 'The quotes band at the top of the page. The quote, then the source on its own line starting with "—" (e.g. "— Chambers Asia-Pacific"). Leave a blank line between quotes. Up to two are shown. Leave empty for no band.';
	// (2.25.0: every quote shows; the band steps through them)
	$quotes_help  = 'The quotes band at the top of the page. The quote, then the source on its own line starting with "—" (e.g. "— Chambers Asia-Pacific"). Leave a blank line between quotes. All of them show, one after another. Leave empty for no band.';
	// the types each field applies to (6th entry; the edit screen shows a field only for its types)
	$all   = array( 'practice', 'disputes-only', 'hub', 'dispute-area' );
	$pages = array( 'practice', 'disputes-only', 'dispute-area' );   // not the Dispute Resolution hub
	// the same set of fields for the practice area and for its disputes side ("d_")
	// $side = function ( $p, $what ) use ( $matters_mode, $all, $pages ) {
	$side = function ( $p, $what ) use ( $all, $pages ) {
		$k = $p ? null : $pages;
		return array(
			$p . 'h_overview'      => array( 'Overview', 'heading', '', null, null, $p ? null : $all ),
			$p . 'intro'           => array( 'Overview', 'lines', 'One paragraph per line.', null, null, $p ? null : $all ),
			$p . 'intro_note'      => array( 'Note when there is no overview', 'text', 'Optional, e.g. "Write-up to follow." Shown only while the overview is empty.', null, null, $p ? null : $all ),
			$p . 'h_contacts'      => array( 'Key Contacts', 'heading', '', null, null, $p ? null : $all ),
			$p . 'contacts'        => array( 'Key Contacts', 'people', '', null, null, $p ? null : $all ),
			$p . 'contacts_note'   => array( 'Note when there are no contacts', 'text', 'Optional. Shown only while no contacts are named.', null, null, $p ? null : $all ),
			$p . 'h_work'          => array( 'Our Work', 'heading', '', null, null, $k ),
			$p . 'groups'          => array( 'Our Work', 'sections', 'Start each area of work with "## " (e.g. "## Islamic Finance and Sukuk"), then one point per line. Leave a blank line between areas. Points before any "## " show as plain rows.', null, null, $k ),
			$p . 'h_recognition'   => array( 'Recognition', 'heading', '', null, null, $p ? null : $all ),
			$p . 'recognition'     => array( 'Recognition', 'lines', 'One ranking per line: "Directory Year: Area; Band", e.g. "Chambers Asia-Pacific 2026: Banking & Finance (Malaysia); Band 1". Or just the directory\'s name, e.g. "Legal 500 Asia Pacific". Each line is one badge.', null, null, $p ? null : $all ),
			// $p . 'h_matters'       => array( 'Selected Matters', 'heading', 'Matters are taken automatically from the lawyers\' profiles (their Experience headings that match this ' . $what . '). Add your own, hide ones that don\'t fit, or show only yours.', null, null, $k ),
			// $p . 'matters'         => array( 'Matters you add', 'sections', 'Optional. One matter per line. To give a card its title, put "## Card title" on the line above (otherwise a title is made from the text). Yours show first, in this order.', null, null, $k ),
			// $p . 'matters_mode'    => array( 'Show', 'select', '', $matters_mode, null, $k ),
			// $p . 'matters_hide'    => array( 'Matters to hide', 'lines', 'One per line: the card\'s title as shown on the page, or the first words of the matter.', null, null, $k ),
			// $p . 'matter_match'    => array( 'Profile headings that count (advanced)', 'text', 'Words that a lawyer\'s Experience heading must contain to count for this ' . $what . ', separated by "|", e.g. "banking|finance". Leave empty to take none.', null, null, $k ),
			// (2.32.0) only the matters typed here show, in this order; nothing from lawyers' profiles. None: no section.
			$p . 'h_matters'       => array( 'Selected Matters', 'heading', 'Only the matters typed here show on the page, in this order. Leave it empty and the page has no Selected Matters section.', null, null, $k ),
			$p . 'matters'         => array( 'Matters', 'sections', 'One matter per line. To give a card its title, put "## Card title" on the line above (otherwise a title is made from the text).', null, null, $k ),
			$p . 'h_insights'      => array( 'Insights', 'heading', 'Alerts and publications are picked by their practice label and topic, newest first (up to 10). Add any that were missed, or hide wrongly classified ones.', null, null, $k ),
			$p . 'insight_labels'  => array( 'Alerts with these practice labels', 'lines', 'One per line: an Alert\'s "Short practice label", e.g. "Banking and Finance".', null, null, $k ),
			$p . 'insight_topics'  => array( 'Publications with these topics', 'lines', 'One per line: a Publication\'s topic.', null, null, $k ),
			$p . 'insights_add'    => array( 'Also show', 'lines', 'One per line: the exact title of an alert or publication.', null, null, $k ),
			$p . 'insights_hide'   => array( 'Hide', 'lines', 'One per line: the exact title of an alert or publication.', null, null, $k ),
		);
	};
	// Areas of an area of dispute's home: Dispute Resolution, or a sector
	$homes = array( 'dispute-resolution' => 'Dispute Resolution' );
	// (a sector's disputes are now its own disputes side, in wp-admin → Sectors)
	// foreach ( skrine_practice_base()['sectors'] as $s ) {
	// 	$homes[ 'sector:' . $s['slug'] ] = 'Sector: ' . $s['title'];
	// }
	return array_merge(
		array(
			'h_page'     => array( 'This page', 'heading', '' ),
			// 'kind'       => array( 'Type', 'select', '', array(
			// 	'practice'      => 'Practice area (advisory; may also have a disputes side)',
			// 	'disputes-only' => 'Disputes practice (the whole practice is disputes)',
			// 	'dispute-area'  => 'Area of dispute (listed under Dispute Resolution only, e.g. Civil Disputes; no tile on the Practice Areas page)',
			// 	'hub'           => 'Dispute Resolution (the page listing every area of dispute)',
			// ) ),
			// (2.19.0: the types in plain words; "Dispute Resolution" only on the entry that is it, so a second one
			// can't be made by mistake, skrine_practice_kinds())
			'kind'       => array( 'Type', 'select', '', skrine_practice_kinds() ),
			'belongs_to' => array( 'Part of', 'select', 'Shown as "Part of …" in the Dispute Resolution list and in the page\'s breadcrumb. (A sector\'s disputes are set on the sector, in Sectors.)', $homes, null, array( 'dispute-area' ) ),
			'img'        => array( 'Photo', 'file', 'Optional. Used on the practice area\'s tile panel. Landscape, at least 1600 × 900 px.' ),
			'quotes'     => array( 'Accolades', 'quotes', $quotes_help ),
			'h_drlist'   => array( 'Areas of Dispute', 'heading', 'The list on the Dispute Resolution page, in this order. Each row opens a page; pointing at it shows a preview (made from that page unless you write your own).', null, null, array( 'hub' ) ),
			'dr_list'    => array( 'Areas of Dispute', 'rows', '', skrine_dr_list_schema(), null, array( 'hub' ) ),
		),
		$side( '', 'practice area' ),
		// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
		// // Common questions: for visitors, and for AI assistants and search engines, which quote pages that answer
		// // the exact question asked ("Which KL firm handles …?"); shown only once switched on (drafts are imported off)
		// array(
			// 'h_faq'    => array( 'Common Questions', 'heading', 'Questions a client would type into Google or an AI assistant, each with a direct answer (start it with "Yes." where it fits, and name the court, body or law, e.g. "the Industrial Court", "MyIPO", "CIPAA"). Shown near the end of the page and given to search engines as question-and-answer data.', null, null, $pages ),
			// 'faq'      => array( 'Questions and answers', 'sections', 'Start each question with "## " (e.g. "## Does Skrine handle trade mark oppositions at MyIPO?"), then the answer on the lines below. Leave a blank line between questions. 3 to 5 is plenty.', null, null, $pages ),
			// 'faq_show' => array( 'Show on the page', 'checkbox', 'Show these questions on the page (tick once a lawyer has checked the answers)', null, null, $pages ),
		// ),
		array(
			'h_disputes'   => array( 'Disputes', 'heading', '' ),
			'has_disputes' => array( 'Disputes side', 'checkbox', 'This practice area also has a disputes side (its own page, linked from Dispute Resolution; on this page its work, contacts and matters show beside the advisory ones)' ),
			'd_title'      => array( 'Disputes page title', 'text', 'e.g. "Banking and Finance Disputes".' ),
			'd_slug'       => array( 'Disputes page address (advanced)', 'text', 'The end of the address, practice-area-v2.html?disputes=…  Leave empty for "<this practice area>-disputes". Changing it breaks links others may have saved.' ),
			'd_img'        => array( 'Disputes photo', 'file', 'Optional.' ),
			'd_quotes'     => array( 'Disputes page: Accolades', 'quotes', $quotes_help ),
		),
		$side( 'd_', 'disputes side' )
	);
}

/* the Areas of Dispute list (Dispute Resolution): each row's fields [ label, type, choices, help ] */
function skrine_dr_list_schema() {
	return array(
		'label'   => array( 'Name in the list', 'text', null, 'e.g. "Banking and Finance".' ),
		'target'  => array( 'Opens', 'select', skrine_dr_targets(), 'The page it opens. "Coming soon" lists it without a page.' ),
		'preview' => array( 'Preview text (optional)', 'textarea', null, 'Shown when pointing at the row. Leave empty to use the first sentence of the page\'s overview.' ),
		'tags'    => array( 'Preview: matters we handle (optional)', 'textarea', null, 'One per line, up to 4. Leave empty to use the first headings of the page\'s Our Work.' ),
	);
}

/* every page the Areas of Dispute list can open: "disputes:<address>", "area:<address>", or "pending" */
function skrine_dr_targets() {
	static $t = null;
	if ( null !== $t ) {
		return $t;
	}
	$t = array( 'pending' => 'Coming soon (no page yet)' );
	$posts = get_posts( array( 'post_type' => 'skrine_practice', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) );
	foreach ( $posts as $p ) {
		$kind = skrine_meta( $p->ID, 'kind' ) ?: 'practice';
		$slug = $p->post_name ?: sanitize_title( $p->post_title );
		if ( 'dispute-area' === $kind ) {
			$t[ 'disputes:' . $slug ] = 'Area of dispute: ' . $p->post_title;
		} elseif ( 'hub' !== $kind ) {
			if ( skrine_meta( $p->ID, 'has_disputes' ) ) {
				$dslug = sanitize_title( skrine_meta( $p->ID, 'd_slug' ) ?: $slug . '-disputes' );
				$t[ 'disputes:' . $dslug ] = 'Disputes side: ' . ( skrine_meta( $p->ID, 'd_title' ) ?: $p->post_title . ' Disputes' );
			}
			$t[ 'area:' . $slug ] = 'Practice area page: ' . $p->post_title;
		}
	}
	// sectors' disputes sides
	$sectors = get_posts( array( 'post_type' => 'skrine_sector', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) );
	foreach ( $sectors as $p ) {
		if ( skrine_meta( $p->ID, 'has_disputes' ) ) {
			$slug  = $p->post_name ?: sanitize_title( $p->post_title );
			$dslug = sanitize_title( skrine_meta( $p->ID, 'd_slug' ) ?: $slug . '-disputes' );
			$t[ 'disputes:' . $dslug ] = 'Sector disputes side: ' . ( skrine_meta( $p->ID, 'd_title' ) ?: $p->post_title . ' Disputes' );
		}
	}
	return $t;
}

/* ---------- the data for the design's script ---------- */
function skrine_practice_matters( $text ) {
	$out = array();
	foreach ( skrine_sections( $text ) as $s ) {
		foreach ( $s['items'] as $t ) {
			$out[] = array( 'title' => $s['heading'], 'text' => $t );
		}
	}
	return $out;
}

function skrine_practice_groups( $text ) {
	return array_map( function ( $s ) {
		return array( 'title' => $s['heading'], 'items' => $s['items'] );
	}, skrine_sections( $text ) );
}

// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
// /* Common questions: [ { q, a } ], only when "Show on the page" is ticked (otherwise none) */
// function skrine_practice_faq( $id ) {
	// if ( '1' !== (string) skrine_meta( $id, 'faq_show' ) ) {
		// return array();
	// }
	// $out = array();
	// foreach ( skrine_sections( (string) skrine_meta( $id, 'faq' ) ) as $s ) {
		// $q = trim( (string) $s['heading'] );
		// $a = trim( implode( "\n", $s['items'] ) );
		// if ( '' !== $q && '' !== $a ) {
			// $out[] = array( 'q' => $q, 'a' => $a );
		// }
	// }
	// return $out;
// }

// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
// /* once (2.14.0): practice areas imported before then get the draft questions (switched off); questions
   // already typed in are kept */
// add_action( 'admin_init', function () {
	// if ( get_option( 'skrine_faq_seeded' ) || ! function_exists( 'skrine_seed' ) || ! function_exists( 'skrine_seeded_post' ) ) {
		// return;
	// }
	// $n = 0;
	// foreach ( (array) skrine_seed( 'practices' ) as $r ) {
		// $faq = isset( $r['meta']['faq'] ) ? (string) $r['meta']['faq'] : '';
		// $id  = '' !== $faq && ! empty( $r['key'] ) ? skrine_seeded_post( 'skrine_practice', $r['key'] ) : 0;
		// if ( $id && '' === trim( (string) skrine_meta( $id, 'faq' ) ) ) {
			// update_post_meta( $id, '_sk_faq', wp_slash( $faq ) );
			// $n++;
		// }
	// }
	// update_option( 'skrine_faq_seeded', 1 );
	// if ( $n && function_exists( 'skrine_bump_data' ) ) {
		// skrine_bump_data();
	// }
// } );

/* one side of a practice area ("" or "d_"), in the shape the script reads */
function skrine_practice_side( $id, $p ) {
	$m    = function ( $k ) use ( $id, $p ) { return (string) skrine_meta( $id, $p . $k ); };
	$item = array(
		'intro'        => skrine_lines( $m( 'intro' ) ),
		'groups'       => skrine_practice_groups( $m( 'groups' ) ),
		'contacts'     => skrine_lines( $m( 'contacts' ) ),
		'recognition'  => skrine_lines( $m( 'recognition' ) ),
		'matters'      => skrine_practice_matters( $m( 'matters' ) ),
		// 'mattersAuto'  => 'own' !== $m( 'matters_mode' ),
		// 'mattersHide'  => skrine_lines( $m( 'matters_hide' ) ),
		// 'matterMatch'  => trim( $m( 'matter_match' ) ),
		// (2.32.0: only the typed matters show; the old "Show", "Matters to hide" and profile-heading settings are not used)
		'insightKeys'  => array( skrine_lines( $m( 'insight_labels' ) ), skrine_lines( $m( 'insight_topics' ) ) ),
		'insightsAdd'  => skrine_lines( $m( 'insights_add' ) ),
		'insightsHide' => skrine_lines( $m( 'insights_hide' ) ),
	);
	if ( '' !== trim( $m( 'intro_note' ) ) ) {
		$item['introNote'] = trim( $m( 'intro_note' ) );
	}
	if ( '' !== trim( $m( 'contacts_note' ) ) ) {
		$item['contactsNote'] = trim( $m( 'contacts_note' ) );
	}
	return $item;
}

function skrine_practice_base() {
	static $b = null;
	if ( null === $b ) {
		$file = get_template_directory() . '/content/practice-base.json';
		$b    = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$b    = ( is_array( $b ) ? $b : array() ) + array( 'sectors' => array(), 'disputes' => array(), 'drList' => array() );
	}
	return $b;
}

function skrine_practices_data() {
	$base      = skrine_practice_base();
	$practices = array();
	$disputes  = (array) $base['disputes'];
	$dr_rows   = null;
	// foreach ( skrine_query( 'skrine_practice' ) as $p ) {
	// (2.19.1: the published ones, and in a preview also the one being edited, even as a draft: inc/practice-tools.php)
	foreach ( apply_filters( 'skrine_practice_posts', skrine_query( 'skrine_practice' ) ) as $p ) {
		$slug = $p->post_name;
		if ( '' === $slug ) {
			continue;
		}
		$kind   = skrine_meta( $p->ID, 'kind' ) ?: 'practice';
		// an area of dispute (e.g. Civil Disputes): a disputes page under Dispute Resolution or a sector, no tile
		if ( 'dispute-area' === $kind ) {
			$home = (string) skrine_meta( $p->ID, 'belongs_to' );
			$sec  = 0 === strpos( $home, 'sector:' );
			$disputes[ $slug ] = array_merge(
				array(
					'slug'       => $slug,
					'title'      => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
					'img'        => (string) skrine_meta( $p->ID, 'img' ),
					'quotes'     => skrine_quotes( skrine_meta( $p->ID, 'quotes' ) ),
					'parent'     => $sec ? substr( $home, 7 ) : 'dispute-resolution',
					'parentType' => $sec ? 'sector' : 'practice',
					// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
					// 'faq'        => skrine_practice_faq( $p->ID ),
				),
				skrine_practice_side( $p->ID, '' )
			);
			continue;
		}
		// Dispute Resolution: its Areas of Dispute list
		if ( 'hub' === $kind ) {
			$rows = json_decode( (string) skrine_meta( $p->ID, 'dr_list' ), true );
			if ( is_array( $rows ) && $rows ) {
				$dr_rows = $rows;
			}
		}
		$item   = array_merge(
			array(
				'slug'   => $slug,
				'title'  => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
				'kind'   => $kind,
				'img'    => (string) skrine_meta( $p->ID, 'img' ),
				'quotes' => skrine_quotes( skrine_meta( $p->ID, 'quotes' ) ),
				// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
				// 'faq'    => 'hub' === $kind ? array() : skrine_practice_faq( $p->ID ),
			),
			skrine_practice_side( $p->ID, '' )
		);
		if ( 'practice' === $kind && skrine_meta( $p->ID, 'has_disputes' ) ) {
			$dslug = sanitize_title( skrine_meta( $p->ID, 'd_slug' ) ?: $slug . '-disputes' );
			$title = trim( (string) skrine_meta( $p->ID, 'd_title' ) );
			$item['disputes']   = $dslug;
			$disputes[ $dslug ] = array_merge(
				array(
					'slug'       => $dslug,
					'title'      => '' !== $title ? $title : $item['title'] . ' Disputes',
					'img'        => (string) skrine_meta( $p->ID, 'd_img' ),
					'quotes'     => skrine_quotes( skrine_meta( $p->ID, 'd_quotes' ) ),
					'parent'     => $slug,
					'parentType' => 'practice',
					// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
					// 'faq'        => array(), // (the practice area's own questions are on its page)
				),
				skrine_practice_side( $p->ID, 'd_' )
			);
		}
		$practices[] = $item;
	}
	// the sectors: from wp-admin → Sectors once they are there (with their disputes pages), else the design's
	$sectors = $base['sectors'];
	if ( skrine_type_ready( 'skrine_sector' ) ) {
		list( $sectors, $disputes ) = skrine_sectors_data( $disputes );
	}
	// the Dispute Resolution list: from the Dispute Resolution entry (Areas of Dispute), else the design's
	$list = (array) $base['drList'];
	if ( null !== $dr_rows ) {
		$list = array();
		foreach ( $dr_rows as $r ) {
			$label  = isset( $r['label'] ) ? trim( $r['label'] ) : '';
			$target = isset( $r['target'] ) ? (string) $r['target'] : '';
			if ( '' === $label ) {
				continue;
			}
			$row = array( 'label' => $label );
			if ( 0 === strpos( $target, 'disputes:' ) ) {
				$row['disputes'] = substr( $target, 9 );
			} elseif ( 0 === strpos( $target, 'area:' ) ) {
				$row['area'] = substr( $target, 5 );
			} else {
				$row['pending'] = true;
			}
			// the preview's own text and "matters we handle" (empty: made from the page, as before)
			if ( ! empty( $r['preview'] ) && '' !== trim( $r['preview'] ) ) {
				$row['preview'] = trim( $r['preview'] );
			}
			$tags = skrine_lines( isset( $r['tags'] ) ? $r['tags'] : '' );
			if ( $tags ) {
				$row['tags'] = array_slice( $tags, 0, 4 );
			}
			$list[] = $row;
		}
	}
	// the Dispute Resolution list only links to pages that exist
	$slugs  = wp_list_pluck( $practices, 'slug' );
	// $drlist = array_values( array_filter( (array) $base['drList'], function ( $r ) use ( $disputes, $slugs ) {
	$drlist = array_values( array_filter( $list, function ( $r ) use ( $disputes, $slugs ) {
		if ( ! empty( $r['disputes'] ) ) {
			return isset( $disputes[ $r['disputes'] ] );
		}
		if ( ! empty( $r['area'] ) ) {
			return in_array( $r['area'], $slugs, true );
		}
		return true;
	} ) );
	return array(
		'practices' => $practices,
		// 'sectors'   => $base['sectors'],
		'sectors'   => $sectors,
		'disputes'  => (object) $disputes,
		'drList'    => $drlist,
		// (2.34.7) pages that replaced others: old address → new one ("area:…" / "disputes:…"), so the page
		// also lists the Insights tagged with the page it replaced (inc/partner-writeups-2.php)
		'moved'     => (object) (array) get_option( 'skrine_practice_moved', array() ),
	);
}

/* ---------- the text for search engines (the design's script replaces it) ---------- */
function skrine_practice_lookup() {
	if ( ! skrine_type_ready( 'skrine_practice' ) ) {
		return null;
	}
	$data = skrine_data_set( 'practices' );
	return isset( $data['SKRINE_CAPABILITIES_V2'] ) ? $data['SKRINE_CAPABILITIES_V2'] : null;
}

add_shortcode( 'skrine_practice_page', function () {
	$d = skrine_practice_lookup();
	if ( ! $d ) {
		return '';
	}
	$area = isset( $_GET['area'] ) ? sanitize_title( wp_unslash( $_GET['area'] ) ) : '';         // phpcs:ignore WordPress.Security.NonceVerification
	$dis  = isset( $_GET['disputes'] ) ? sanitize_title( wp_unslash( $_GET['disputes'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$page = null;
	if ( $dis ) {
		$all  = (array) $d['disputes'];
		$page = isset( $all[ $dis ] ) ? $all[ $dis ] : null;
	} else {
		foreach ( $d['practices'] as $p ) {
			if ( $p['slug'] === $area ) {
				$page = $p;
			}
		}
	}
	if ( ! $page ) {
		return '';
	}
	$out = '<header class="page-head"><h1 class="page-title">' . esc_html( $page['title'] ) . '</h1></header>';
	if ( $page['intro'] ) {
		$out .= '<section><h2>Overview</h2>';
		foreach ( $page['intro'] as $t ) {
			$out .= '<p>' . esc_html( $t ) . '</p>';
		}
		$out .= '</section>';
	}
	$sides = array( array( $page, '' ) );
	if ( ! $dis && ! empty( $page['disputes'] ) ) {
		$all = (array) $d['disputes'];
		if ( isset( $all[ $page['disputes'] ] ) ) {
			$sides[] = array( $all[ $page['disputes'] ], 'Disputes' );
		}
	}
	foreach ( $sides as $s ) {
		list( $x, $label ) = $s;
		if ( $x['groups'] ) {
			$out .= '<section><h2>' . esc_html( $label ? 'Our Work: ' . $label : 'Our Work' ) . '</h2>';
			foreach ( $x['groups'] as $g ) {
				$out .= ( '' !== $g['title'] ? '<h3>' . esc_html( $g['title'] ) . '</h3>' : '' ) . '<ul>';
				foreach ( $g['items'] as $t ) {
					$out .= '<li>' . esc_html( $t ) . '</li>';
				}
				$out .= '</ul>';
			}
			$out .= '</section>';
		}
		if ( $x['contacts'] ) {
			$out .= '<section><h2>' . esc_html( $label ? 'Key Contacts: ' . $label : 'Key Contacts' ) . '</h2><ul>';
			foreach ( $x['contacts'] as $n ) {
				$out .= '<li><a href="' . esc_url( home_url( 'profile.html?p=' . skrine_person_slug( $n ) ) ) . '">' . esc_html( $n ) . '</a></li>';
			}
			$out .= '</ul></section>';
		}
	}
	// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
	// // Common questions (only those switched on)
	// if ( ! empty( $page['faq'] ) ) {
		// $out .= '<section><h2>Common Questions</h2>';
		// foreach ( $page['faq'] as $x ) {
			// $out .= '<h3>' . esc_html( $x['q'] ) . '</h3>';
			// foreach ( skrine_lines( $x['a'] ) as $t ) {
				// $out .= '<p>' . esc_html( $t ) . '</p>';
			// }
		// }
		// $out .= '</section>';
	// }
	return $out;
} );

add_shortcode( 'skrine_practice_index', function () {
	$d = skrine_practice_lookup();
	if ( ! $d ) {
		return '';
	}
	$list = $d['practices'];
	usort( $list, function ( $a, $b ) {
		return strcasecmp( $a['title'], $b['title'] );
	} );
	$out = '';
	foreach ( $list as $p ) {
		$out .= '<div role="listitem"><a href="' . esc_url( home_url( 'practice-area-v2.html?area=' . rawurlencode( $p['slug'] ) ) ) . '">' . esc_html( $p['title'] ) . '</a></div>';
	}
	return $out;
} );

/* ---------- the edit screen ---------- */
add_filter( 'enter_title_here', function ( $text, $post ) {
	return 'skrine_practice' === $post->post_type ? 'Practice area name' : $text;
}, 10, 2 );

// the disputes fields show only while "has a disputes side" is ticked (and only for a practice area)
add_action( 'admin_footer-post.php', 'skrine_practice_admin_js' );
add_action( 'admin_footer-post-new.php', 'skrine_practice_admin_js' );
function skrine_practice_admin_js() {
	$screen = get_current_screen();
	// if ( ! $screen || 'skrine_practice' !== $screen->post_type ) {
	if ( ! $screen || ! in_array( $screen->post_type, array( 'skrine_practice', 'skrine_sector' ), true ) ) {
		return;
	}
	?>
	<script>
	(function () {
		var box = document.getElementById("skrine_f_has_disputes"), kind = document.getElementById("skrine_f_kind");
		if (!box) return;
		var rows = document.querySelectorAll("tr[data-sk-disputes]");
		var main = box.closest("tr"), head = main && main.previousElementSibling;
		var typed = document.querySelectorAll("tr[data-sk-kinds]");
		function sync() {
			var k = (kind && kind.value) || "practice";
			var isPractice = k === "practice";
			if (main) main.hidden = !isPractice;
			if (head) head.hidden = !isPractice;
			rows.forEach(function (r) { r.hidden = !(isPractice && box.checked); });
			// fields that apply to some types only (e.g. Areas of Dispute: Dispute Resolution)
			typed.forEach(function (r) { r.hidden = r.getAttribute("data-sk-kinds").split(" ").indexOf(k) < 0; });
		}
		box.addEventListener("change", sync);
		if (kind) kind.addEventListener("change", sync);
		sync();
	})();
	</script>
	<?php
}

/* (2.34.0) a practice area's name with "&" instead of "and" in the browser tab, on Google and when shared
   ("Banking & Finance | Skrine"), as on the page itself (js/capabilities-v2.js). Only the name part of the
   title changes, never other words typed in Rank Math; wp-admin keeps the title as typed. */
function skrine_amp_title( $title ) {
	if ( is_admin() || ! is_singular( 'skrine_practice' ) || ! is_string( $title ) ) {
		return $title;
	}
	$name = html_entity_decode( (string) get_queried_object()->post_title, ENT_QUOTES, 'UTF-8' );
	if ( false === strpos( $name, ' and ' ) ) {
		return $title;
	}
	return str_replace( $name, str_replace( ' and ', ' & ', $name ), $title );
}
add_filter( 'document_title_parts', function ( $parts ) {
	if ( isset( $parts['title'] ) ) {
		$parts['title'] = skrine_amp_title( $parts['title'] );
	}
	return $parts;
} );
add_filter( 'rank_math/frontend/title', 'skrine_amp_title' );
add_filter( 'rank_math/opengraph/facebook/og_title', 'skrine_amp_title' );
add_filter( 'rank_math/opengraph/twitter/title', 'skrine_amp_title' );

// a slug is needed for the page address: make one from the title when it is first saved
add_filter( 'wp_insert_post_data', function ( $data ) {
	if ( 'skrine_practice' === $data['post_type'] && '' === $data['post_name'] && '' !== $data['post_title'] && 'auto-draft' !== $data['post_status'] ) {
		$data['post_name'] = sanitize_title( $data['post_title'] );
	}
	return $data;
} );

// the list: A–Z, with the type and whether there is a disputes side
add_filter( 'manage_skrine_practice_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'title' === $k ) {
			$out['skrine_kind']     = 'Type';
			$out['skrine_disputes'] = 'Disputes side';
		}
	}
	unset( $out['date'] );
	return $out;
} );
add_action( 'manage_skrine_practice_posts_custom_column', function ( $col, $id ) {
	if ( 'skrine_kind' === $col ) {
		$k = skrine_meta( $id, 'kind' ) ?: 'practice';
		echo esc_html( array( 'practice' => 'Practice area', 'disputes-only' => 'Disputes practice', 'hub' => 'Dispute Resolution', 'dispute-area' => 'Area of dispute' )[ $k ] ?? $k );
	} elseif ( 'skrine_disputes' === $col ) {
		echo skrine_meta( $id, 'has_disputes' ) ? esc_html( skrine_meta( $id, 'd_title' ) ?: 'Yes' ) : '—';
	}
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'skrine_practice' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'title' );
		$q->set( 'order', 'ASC' );
	}
} );

/* ---------- what an alert can belong to (Alerts → "Practice area(s)"): practice areas, disputes pages, sectors ----------
 * key "area:<slug>" / "disputes:<slug>" / "sector:<slug>" → [ title, address ] */
function skrine_area_refs() {
	static $refs = null;
	if ( null !== $refs ) {
		return $refs;
	}
	$refs  = array();
	$posts = get_posts( array( 'post_type' => 'skrine_practice', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) );
	foreach ( $posts as $p ) {
		if ( ! $p->post_name ) {
			continue;
		}
		$kind  = skrine_meta( $p->ID, 'kind' ) ?: 'practice';
		$title = html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' );
		if ( 'dispute-area' === $kind ) {
			$refs[ 'disputes:' . $p->post_name ] = array( $title, 'practice-area-v2.html?disputes=' . $p->post_name );
			continue;
		}
		$refs[ 'area:' . $p->post_name ] = array( $title, 'practice-area-v2.html?area=' . $p->post_name );
		if ( 'practice' === $kind && skrine_meta( $p->ID, 'has_disputes' ) ) {
			$d = sanitize_title( skrine_meta( $p->ID, 'd_slug' ) ?: $p->post_name . '-disputes' );
			$refs[ 'disputes:' . $d ] = array( skrine_meta( $p->ID, 'd_title' ) ?: $title . ' Disputes', 'practice-area-v2.html?disputes=' . $d );
		}
	}
	$sectors = get_posts( array( 'post_type' => 'skrine_sector', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) );
	if ( $sectors ) {
		foreach ( $sectors as $p ) {
			if ( $p->post_name ) {
				$refs[ 'sector:' . $p->post_name ] = array( html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ), 'sector-v2.html?sector=' . $p->post_name );
			}
		}
	} else {
		// sectors not imported yet: the design's
		foreach ( skrine_practice_base()['sectors'] as $s ) {
			$refs[ 'sector:' . $s['slug'] ] = array( $s['title'], 'sector-v2.html?sector=' . $s['slug'] );
		}
	}
	// 2.41.9: every other disputes page too: the Dispute Resolution sub-pages that aren't an entry of their own
	// (e.g. Civil Disputes, Commercial Disputes) and the sectors' disputes sides (e.g. Aviation Disputes)
	if ( function_exists( 'skrine_practices_data' ) ) {
		$more = array();
		foreach ( (array) skrine_practices_data()['disputes'] as $slug => $d ) {
			$d = (array) $d;
			if ( ! isset( $refs[ 'disputes:' . $slug ] ) && ! empty( $d['title'] ) ) {
				$more[ 'disputes:' . $slug ] = array( html_entity_decode( $d['title'], ENT_QUOTES, 'UTF-8' ), 'practice-area-v2.html?disputes=' . $slug );
			}
		}
		uasort( $more, function ( $a, $b ) { return strcasecmp( $a[0], $b[0] ); } );
		$refs += $more;
	}
	return $refs;
}

/* the choices on an alert, grouped by what they are */
function skrine_area_choices() {
	$out = array();
	// $tag = array( 'area' => '', 'disputes' => 'Disputes: ', 'sector' => 'Sector: ' );
	// 2.41.13: a disputes page reads "… Disputes" (e.g. "Civil Disputes"), not "Disputes: …"
	$tag = array( 'area' => '', 'disputes' => '', 'sector' => 'Sector: ' );
	foreach ( skrine_area_refs() as $k => $r ) {
		// $out[ $k ] = $tag[ strtok( $k, ':' ) ] . $r[0];
		$name = $r[0];
		if ( 0 === strpos( $k, 'disputes:' ) && ! preg_match( '/\bdisputes?\b/i', $name ) ) {
			$name .= ' Disputes';
		}
		$out[ $k ] = $tag[ strtok( $k, ':' ) ] . $name;
	}
	return $out;
}

/* ---------- 2.19.0: the Type list ----------
   In plain words. "Dispute Resolution" (the one page that lists every area of dispute) is offered only on the entry
   that already is it, or while there is none: on any other practice area it can't be chosen (and if it were sent
   anyway, saving keeps only a type from the list, so it can't become a second one). */
function skrine_practice_hub_id() {
	static $id = null;
	if ( null === $id ) {
		$ids = get_posts( array(
			'post_type'      => 'skrine_practice',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'meta_key'       => '_sk_kind', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => 'hub', // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		) );
		$id = $ids ? (int) $ids[0] : 0;
	}
	return $id;
}

function skrine_practice_kinds() {
	$kinds = array(
		// 'practice'      => 'Advisory practice: a tile on the Practice Areas page (tick "Disputes side" below if it also has court work)',
		// 'disputes-only' => 'Disputes-only practice: a tile on the Practice Areas page, all of its work is disputes',
		// 'dispute-area'  => 'Dispute topic: listed under Dispute Resolution only, no tile (e.g. Civil, Probate)',
		// (2.19.0: short; what each means is shown under the dropdown, skrine_practice_kind_help())
		'practice'      => 'Advisory practice',
		'disputes-only' => 'Disputes-only practice',
		'dispute-area'  => 'Dispute topic',
	);
	// the entry being shown or saved
	global $post;
	// phpcs:ignore WordPress.Security.NonceVerification -- only to know which entry is being saved (checked by the save)
	$current = isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : ( ( $post instanceof WP_Post ) ? (int) $post->ID : 0 );
	$hub     = is_admin() ? skrine_practice_hub_id() : 0;
	if ( ! is_admin() || ! $hub || $hub === $current ) {
		// $kinds['hub'] = 'Dispute Resolution: the one page listing every area of dispute (there is only one)';
		$kinds['hub'] = 'Dispute Resolution';
	}
	return $kinds;
}

// (2.34.5: replaced by the list version below)
// /* ---------- 2.34.4: Mergers and Acquisitions is no longer a practice area page ----------
//    Its address (old links, bookmarks, search results) opens Corporate & Commercial instead of
//    "Practice area not found". If the page is published again in wp-admin, this steps aside. */
// add_action( 'template_redirect', function () {
// 	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
// 	$area = isset( $_GET['area'] ) ? sanitize_title( wp_unslash( $_GET['area'] ) ) : '';
// 	$hit  = $path === 'practice-areas/mergers-and-acquisitions'
// 		|| ( $area === 'mergers-and-acquisitions' && preg_match( '#(^|/)practice-area(-v2)?(\.html)?$#', $path ) );
// 	if ( ! $hit ) {
// 		return;
// 	}
// 	$live = get_posts( array( 'post_type' => 'skrine_practice', 'name' => 'mergers-and-acquisitions', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
// 	if ( $live ) {
// 		return;
// 	}
// 	wp_safe_redirect( home_url( '/practice-areas/corporate-and-commercial' ), 301 );
// 	exit;
// } );


/* ---------- removed practice areas (2.34.4 Mergers and Acquisitions, 2.34.5 Professional Liability and Indemnity) ----------
   Their saved pages are set to Draft once (inc/setup.php), and their addresses (old links, bookmarks,
   search results) open the page below instead of "Practice area not found". If a page is published
   again in wp-admin, its redirect steps aside. */
function skrine_removed_practices() {
	return array(
		'mergers-and-acquisitions'             => 'practice-areas/corporate-and-commercial',
		'professional-liability-and-indemnity' => 'practice-areas/dispute-resolution',
	);
}
add_action( 'template_redirect', function () {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	$area = isset( $_GET['area'] ) ? sanitize_title( wp_unslash( $_GET['area'] ) ) : '';
	foreach ( skrine_removed_practices() as $slug => $to ) {
		$hit = $path === 'practice-areas/' . $slug
			|| ( $area === $slug && preg_match( '#(^|/)practice-area(-v2)?(\.html)?$#', $path ) );
		if ( ! $hit ) {
			continue;
		}
		$live = get_posts( array( 'post_type' => 'skrine_practice', 'name' => $slug, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( $live ) {
			return;
		}
		wp_safe_redirect( home_url( '/' . $to ), 301 );
		exit;
	}
} );
