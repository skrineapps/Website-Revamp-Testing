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
	$matters_mode = array( 'auto' => 'Mine first, then matching ones from lawyer profiles', 'own' => 'Only mine' );
	// the same set of fields for the practice area and for its disputes side ("d_")
	$side = function ( $p, $what ) use ( $matters_mode ) {
		return array(
			$p . 'h_overview'      => array( 'Overview', 'heading', '' ),
			$p . 'intro'           => array( 'Overview', 'lines', 'One paragraph per line.' ),
			$p . 'intro_note'      => array( 'Note when there is no overview', 'text', 'Optional, e.g. "Write-up to follow." Shown only while the overview is empty.' ),
			$p . 'h_contacts'      => array( 'Key Contacts', 'heading', '' ),
			$p . 'contacts'        => array( 'Key Contacts', 'people', '' ),
			$p . 'contacts_note'   => array( 'Note when there are no contacts', 'text', 'Optional. Shown only while no contacts are named.' ),
			$p . 'h_work'          => array( 'Our Work', 'heading', '' ),
			$p . 'groups'          => array( 'Our Work', 'sections', 'Start each area of work with "## " (e.g. "## Islamic Finance and Sukuk"), then one point per line. Leave a blank line between areas. Points before any "## " show as plain rows.' ),
			$p . 'h_recognition'   => array( 'Recognition', 'heading', '' ),
			$p . 'recognition'     => array( 'Recognition', 'lines', 'One ranking per line: "Directory Year: Area; Band", e.g. "Chambers Asia-Pacific 2026: Banking & Finance (Malaysia); Band 1". Or just the directory\'s name, e.g. "Legal 500 Asia Pacific". Each line is one badge.' ),
			$p . 'h_matters'       => array( 'Selected Matters', 'heading', 'Matters are taken automatically from the lawyers\' profiles (their Experience headings that match this ' . $what . '). Add your own, hide ones that don\'t fit, or show only yours.' ),
			$p . 'matters'         => array( 'Matters you add', 'sections', 'Optional. One matter per line. To give a card its title, put "## Card title" on the line above (otherwise a title is made from the text). Yours show first, in this order.' ),
			$p . 'matters_mode'    => array( 'Show', 'select', '', $matters_mode ),
			$p . 'matters_hide'    => array( 'Matters to hide', 'lines', 'One per line: the card\'s title as shown on the page, or the first words of the matter.' ),
			$p . 'matter_match'    => array( 'Profile headings that count (advanced)', 'text', 'Words that a lawyer\'s Experience heading must contain to count for this ' . $what . ', separated by "|", e.g. "banking|finance". Leave empty to take none.' ),
			$p . 'h_insights'      => array( 'Insights', 'heading', 'Alerts and publications are picked by their practice label and topic, newest first (up to 10). Add any that were missed, or hide wrongly classified ones.' ),
			$p . 'insight_labels'  => array( 'Alerts with these practice labels', 'lines', 'One per line: an Alert\'s "Short practice label", e.g. "Banking and Finance".' ),
			$p . 'insight_topics'  => array( 'Publications with these topics', 'lines', 'One per line: a Publication\'s topic.' ),
			$p . 'insights_add'    => array( 'Also show', 'lines', 'One per line: the exact title of an alert or publication.' ),
			$p . 'insights_hide'   => array( 'Hide', 'lines', 'One per line: the exact title of an alert or publication.' ),
		);
	};
	return array_merge(
		array(
			'h_page' => array( 'This practice area', 'heading', '' ),
			'kind'   => array( 'Type', 'select', '', array(
				'practice'      => 'Practice area (advisory; may also have a disputes side)',
				'disputes-only' => 'Disputes practice (the whole practice is disputes)',
				'hub'           => 'Dispute Resolution (the page listing every area of dispute)',
			) ),
			'img'    => array( 'Photo', 'file', 'Optional. Used on the practice area\'s tile panel. Landscape, at least 1600 × 900 px.' ),
			'quotes' => array( 'Accolades', 'quotes', 'The quotes band at the top of the page. The quote, then the source on its own line starting with "—" (e.g. "— Chambers Asia-Pacific"). Leave a blank line between quotes. Up to two are shown. Leave empty for no band.' ),
		),
		$side( '', 'practice area' ),
		array(
			'h_disputes'   => array( 'Disputes', 'heading', '' ),
			'has_disputes' => array( 'Disputes side', 'checkbox', 'This practice area also has a disputes side (its own page, linked from Dispute Resolution; on this page its work, contacts and matters show beside the advisory ones)' ),
			'd_title'      => array( 'Disputes page title', 'text', 'e.g. "Banking and Finance Disputes".' ),
			'd_slug'       => array( 'Disputes page address (advanced)', 'text', 'The end of the address, practice-area-v2.html?disputes=…  Leave empty for "<this practice area>-disputes". Changing it breaks links others may have saved.' ),
			'd_img'        => array( 'Disputes photo', 'file', 'Optional.' ),
		),
		$side( 'd_', 'disputes side' )
	);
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

/* one side of a practice area ("" or "d_"), in the shape the script reads */
function skrine_practice_side( $id, $p ) {
	$m    = function ( $k ) use ( $id, $p ) { return (string) skrine_meta( $id, $p . $k ); };
	$item = array(
		'intro'        => skrine_lines( $m( 'intro' ) ),
		'groups'       => skrine_practice_groups( $m( 'groups' ) ),
		'contacts'     => skrine_lines( $m( 'contacts' ) ),
		'recognition'  => skrine_lines( $m( 'recognition' ) ),
		'matters'      => skrine_practice_matters( $m( 'matters' ) ),
		'mattersAuto'  => 'own' !== $m( 'matters_mode' ),
		'mattersHide'  => skrine_lines( $m( 'matters_hide' ) ),
		'matterMatch'  => trim( $m( 'matter_match' ) ),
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
	foreach ( skrine_query( 'skrine_practice' ) as $p ) {
		$slug = $p->post_name;
		if ( '' === $slug ) {
			continue;
		}
		$kind   = skrine_meta( $p->ID, 'kind' ) ?: 'practice';
		$item   = array_merge(
			array(
				'slug'   => $slug,
				'title'  => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
				'kind'   => $kind,
				'img'    => (string) skrine_meta( $p->ID, 'img' ),
				'quotes' => skrine_quotes( skrine_meta( $p->ID, 'quotes' ) ),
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
					'parent'     => $slug,
					'parentType' => 'practice',
				),
				skrine_practice_side( $p->ID, 'd_' )
			);
		}
		$practices[] = $item;
	}
	// the Dispute Resolution list only links to pages that exist
	$slugs  = wp_list_pluck( $practices, 'slug' );
	$drlist = array_values( array_filter( (array) $base['drList'], function ( $r ) use ( $disputes, $slugs ) {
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
		'sectors'   => $base['sectors'],
		'disputes'  => (object) $disputes,
		'drList'    => $drlist,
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
	if ( ! $screen || 'skrine_practice' !== $screen->post_type ) {
		return;
	}
	?>
	<script>
	(function () {
		var box = document.getElementById("skrine_f_has_disputes"), kind = document.getElementById("skrine_f_kind");
		if (!box) return;
		var rows = document.querySelectorAll("tr[data-sk-disputes]");
		var main = box.closest("tr"), head = main && main.previousElementSibling;
		function sync() {
			var isPractice = !kind || kind.value === "practice" || kind.value === "";
			if (main) main.hidden = !isPractice;
			if (head) head.hidden = !isPractice;
			rows.forEach(function (r) { r.hidden = !(isPractice && box.checked); });
		}
		box.addEventListener("change", sync);
		if (kind) kind.addEventListener("change", sync);
		sync();
	})();
	</script>
	<?php
}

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
		echo esc_html( array( 'practice' => 'Practice area', 'disputes-only' => 'Disputes practice', 'hub' => 'Dispute Resolution' )[ $k ] ?? $k );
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
