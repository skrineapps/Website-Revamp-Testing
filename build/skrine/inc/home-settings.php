<?php
/**
 * Home page: everything edited in Appearance → Customize → Home page, with a live preview.
 *
 * The home page's layout comes from the theme (content/home.html, written by build.js from
 * index.html). Each editable spot in it is a shortcode that prints the value set here:
 *   [skrine_home_text k="…"]   a heading, intro line or paragraph
 *   [skrine_home_link k="…"]   a button (label + link)
 *   [skrine_home_rosettes]     the award badges in the hero (add / remove / reorder)
 *   [skrine_home_memberships]  Memberships & Affiliations (add / remove / reorder)
 *   [skrine_home_awards]       the whole Awards section: lead cards, firm awards, individually ranked
 *   [skrine_deals]             Cases & Transactions, from Deals in wp-admin (inc/home.php)
 * The hero photo and the three value lines go to the hero's script as window.SKRINE_HOME.
 * In the Spotlight fills itself with the latest Alerts and Publications (no editing).
 *
 * Starting values are the design's own (content/home-defaults.json, written by build.js), so a
 * new site looks exactly like index.html until something is changed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the design's own values ---------- */
function skrine_home_defaults() {
	static $d = null;
	if ( null === $d ) {
		$file = get_template_directory() . '/content/home-defaults.json';
		$d    = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$d    = is_array( $d ) ? $d : array();
	}
	return $d;
}

/* ---------- what can be edited: [ key, section, label, type, help ] ---------- */
function skrine_home_sections() {
	return array(
		'skrine_home_hero'      => array( 'Hero (top of the page)', 'The photo, the headline values and the award badges at the top of the home page.' ),
		'skrine_home_network'   => array( 'Global Network', 'The Lex Mundi write-up and the Memberships & Affiliations list. (The globe and Regional Desks are part of the design.)' ),
		'skrine_home_deals'     => array( 'Cases & Transactions', '' ),
		'skrine_home_spotlight' => array( 'In the Spotlight', 'This section fills itself with the latest Alerts and the latest Publications, newest first. Only its heading is edited here.' ),
		'skrine_home_awards'    => array( 'Awards', 'Everything in the Awards section: the heading, the lead cards, the firm awards and the individually ranked lawyers.' ),
	);
}

function skrine_home_fields() {
	return array(
		// hero
		array( 'hero_image', 'skrine_home_hero', 'Background photo', 'image', 'Leave empty to use the design\'s own painting (Design 1). Minimum requirements: at least 2400 × 1350 px, landscape (16:9 or wider); JPG, under 600 KB after compression; the main subject on the right half (the headline sits on the left); no words in the image. The photo zooms in slowly as visitors scroll, so leave a little room around the subject.' ),
		array( 'hero_focus', 'skrine_home_hero', 'Photo focus', 'select', 'Which part of the photo stays in view on narrow screens and as it zooms.', array( 'right' => 'Right (default)', 'center' => 'Centre', 'left' => 'Left' ) ),
		array( 'hero_eyebrow', 'skrine_home_hero', 'Small line above the headline', 'text', 'e.g. "Skrine · Since 1963".' ),
		array( 'value_1', 'skrine_home_hero', 'Tagline for "Wisdom."', 'text', 'Shown under the headline when this value is highlighted.' ),
		array( 'value_2', 'skrine_home_hero', 'Tagline for "Fortitude."', 'text', '' ),
		array( 'value_3', 'skrine_home_hero', 'Tagline for "Ingenuity."', 'text', '' ),
		array( 'hero_sub', 'skrine_home_hero', 'Line under the headline (after the values)', 'text', 'Shown once all three values have been seen, and on phones.' ),
		array( 'hero_btn1', 'skrine_home_hero', 'First button', 'link', 'Label and link, e.g. "Our Story" → our-story.html.' ),
		array( 'hero_btn2', 'skrine_home_hero', 'Second button', 'link', '' ),
		// global network
		array( 'network_eyebrow', 'skrine_home_network', 'Small label', 'text', '' ),
		array( 'network_title', 'skrine_home_network', 'Heading', 'text', '' ),
		// 2.24.0: the paragraph under the heading, above the Lex Mundi logo
		array( 'network_intro', 'skrine_home_network', 'Paragraph under the heading', 'html', 'You may use <strong>bold</strong> and links.' ),
		array( 'network_lead', 'skrine_home_network', 'Write-up beside the Lex Mundi logo', 'html', 'You may use <strong>bold</strong> and links.' ),
		// array( 'network_body', 'skrine_home_network', 'Paragraph under it', 'html', '' ),
		array( 'network_body', 'skrine_home_network', 'Paragraph under the Lex Mundi logo', 'html', '' ),
		array( 'assoc_eyebrow', 'skrine_home_network', 'Memberships: small label', 'text', '' ),
		// array( 'assoc_intro', 'skrine_home_network', 'Memberships: introduction', 'html', '' ),   (2.24.0: removed from the design)
		// cases & transactions
		array( 'deals_eyebrow', 'skrine_home_deals', 'Small label', 'text', '' ),
		array( 'deals_title', 'skrine_home_deals', 'Heading', 'text', '' ),
		// array( 'deals_deck', 'skrine_home_deals', 'Line under the heading', 'text', '' ),   (2.24.0: removed from the design)
		array( 'deals_cta', 'skrine_home_deals', 'Button under the list', 'link', '' ),
		// spotlight
		array( 'spotlight_eyebrow', 'skrine_home_spotlight', 'Small label', 'text', '' ),
		array( 'spotlight_title', 'skrine_home_spotlight', 'Heading', 'text', '' ),
		// awards (the rest are lists, below)
		array( 'awards_eyebrow', 'skrine_home_awards', 'Small label', 'text', '' ),
		array( 'awards_title', 'skrine_home_awards', 'Heading', 'text', '' ),
		array( 'awards_deck', 'skrine_home_awards', 'Line under the heading', 'text', '' ),
		// 2.30.0: the rolling firm awards were taken off the home page
		// 2.32.2: back on the home page
		array( 'roll_label', 'skrine_home_awards', 'Firm awards: label above the list', 'text', 'e.g. "Firm awards".' ),
		array( 'ranked_eyebrow', 'skrine_home_awards', 'Individually ranked: small label', 'text', '' ),
		array( 'ranked_title', 'skrine_home_awards', 'Individually ranked: heading', 'text', 'e.g. "Individually ranked".' ),
	);
}

/* the lists: [ key, section, label, help, item fields [ key => [ label, type, choices? ] ], title field ] */
function skrine_home_lists() {
	return array(
		array( 'rosettes', 'skrine_home_hero', 'Award badges', 'The badges beside the buttons. Use a PNG with a transparent background, about 320 px tall, under 150 KB.', array(
			'image' => array( 'Badge image', 'image' ),
			'alt'   => array( 'What it says (for screen readers)', 'text' ),
			'link'  => array( 'Link (optional)', 'url' ),
		), 'alt' ),
		array( 'memberships', 'skrine_home_network', 'Memberships & Affiliations', 'Each one is a name in the list and a panel with its write-up.', array(
			'abbr'     => array( 'Short name (in the list)', 'text' ),
			'category' => array( 'Area (under the short name)', 'text' ),
			'name'     => array( 'Full name', 'text' ),
			'what'     => array( 'What it is', 'textarea' ),
			'why'      => array( 'What it means for clients', 'textarea' ),
			// 2.40.10: several associations in one tab (e.g. INTA, AIPPI, APAA & LES)
			'group'    => array( 'Tab (optional): give associations next to each other the same tab name to show them together, e.g. "INTA, AIPPI, APAA & LES"', 'text' ),
		), 'abbr' ),
		array( 'award_leads', 'skrine_home_awards', 'Lead cards', 'The large cards at the top of the section (e.g. Chambers, Legal 500).', array(
			'image'       => array( 'Badge image', 'image' ),
			'shape'       => array( 'Badge shape', 'select', array( 'rosette' => 'Rosette (round, no frame)', 'badge' => 'Badge (square, with frame)' ) ),
			'alt'         => array( 'Badge: what it says (for screen readers)', 'text' ),
			'source'      => array( 'Directory and edition', 'text' ),
			'number'      => array( 'Big number', 'text' ),
			'label'       => array( 'Words beside the number', 'text' ),
			'list'        => array( 'List under it', 'textarea' ),
			// 'note_number' => array( 'Note: number (optional)', 'text' ),
			'note_number' => array( 'Note: number (optional; with people below, it is counted from them automatically)', 'text' ),
			'note_text'   => array( 'Note: words (optional)', 'text' ),
			// 'names'       => array( 'Names that open under the note (optional)', 'textarea' ),
			'names'       => array( 'People that open under the note (optional; each links to their profile)', 'people' ),
		), 'source' ),
		// 2.32.2: back on the home page
		array( 'awards_roll', 'skrine_home_awards', 'Firm awards', 'The awards that roll over on their own; the newest first.', array(
			'title'   => array( 'Award (large text)', 'text' ),
			'caption' => array( 'Full name of the award / ranking', 'text' ),
			'year'    => array( 'Year', 'text' ),
			'source'  => array( 'Who gave it (in the index)', 'text' ),
		), 'title' ),
		array( 'ranked', 'skrine_home_awards', 'Individually ranked lawyers', 'The portrait cards that drift past. Photo: a cut-out PNG (transparent background), at least 400 px tall.', array(
			// 'name'      => array( 'Name', 'text' ),
			'name'      => array( 'Lawyer (from People)', 'person' ),
			'tier'      => array( 'Ranking (large)', 'text' ),
			'directory' => array( 'Directory and year (tag on the photo)', 'text' ),
			'area'      => array( 'Practice area', 'text' ),
			'photo'     => array( 'Photo', 'image' ),
			'link'      => array( 'Link (leave empty for their profile)', 'url' ),
		), 'name' ),
	);
}

/* ---------- reading the values ---------- */
function skrine_home( $key ) {
	$d   = skrine_home_defaults();
	$def = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : ( isset( $d[ $key ] ) ? $d[ $key ] : '' );
	return skrine_get_mod( 'skrine_home_' . $key, $def );
}

function skrine_home_list( $key ) {
	$d   = skrine_home_defaults();
	$raw = skrine_get_mod( 'skrine_home_' . $key, null );
	$v   = null === $raw ? ( isset( $d[ $key ] ) ? $d[ $key ] : array() ) : json_decode( (string) $raw, true );
	return is_array( $v ) ? array_values( $v ) : array();
}

function skrine_home_link_value( $key ) {
	// the Customizer saves the label and the link separately: a part not yet changed keeps the design's value
	$d   = skrine_home_defaults();
	$def = isset( $d['texts'][ $key ] ) && is_array( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : array();
	$v   = skrine_get_mod( 'skrine_home_' . $key, array() );
	return ( is_array( $v ) ? $v : array() ) + $def + array( 'label' => '', 'url' => '' );
}

function skrine_home_kses( $html ) {
	return wp_kses( $html, array(
		'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'br' => array(),
		'a'      => array( 'href' => array(), 'target' => array(), 'rel' => array() ),
	) );
}

/* a site-relative design path ("images/x.png") or a full address from the Media Library */
function skrine_home_src( $src ) {
	$src = (string) $src;
	if ( '' === $src ) {
		return '';
	}
	return preg_match( '#^(https?:)?//#', $src ) ? $src : home_url( '/' . ltrim( $src, '/' ) );
}

/* a link: a page of this site ("people.html", "profile.html?p=…"), "#section", or a full address */
function skrine_home_href( $u ) {
	$u = trim( (string) $u );
	if ( '' === $u || preg_match( '#^([a-z][a-z0-9+.-]*:|//|/|\#|\?)#i', $u ) ) {
		return $u;
	}
	return home_url( '/' . $u );
}

/* what is saved for a link: design paths stay relative, full addresses are cleaned */
function skrine_home_clean_url( $u ) {
	$u = trim( (string) $u );
	return preg_match( '#^[a-z][a-z0-9+.-]*:#i', $u ) || 0 === strpos( $u, '//' ) ? esc_url_raw( $u ) : sanitize_text_field( $u );
}

/* ---------- the shortcodes the home page is built from ---------- */
add_shortcode( 'skrine_home_text', function ( $atts ) {
	$k = isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '';
	foreach ( skrine_home_fields() as $f ) {
		if ( $f[0] === $k ) {
			return 'html' === $f[3] ? skrine_home_kses( skrine_home( $k ) ) : esc_html( skrine_home( $k ) );
		}
	}
	return '';
} );

add_shortcode( 'skrine_home_link', function ( $atts ) {
	$atts = shortcode_atts( array( 'k' => '', 'class' => 'btn btn--solid' ), $atts );
	$l    = skrine_home_link_value( sanitize_key( $atts['k'] ) );
	if ( '' === trim( $l['label'] ) ) {
		return '';
	}
	return '<a href="' . esc_url( $l['url'] ? skrine_home_href( $l['url'] ) : '#' ) . '" class="' . esc_attr( $atts['class'] ) . '">' . esc_html( $l['label'] ) . ' <i class="fa-solid fa-arrow-right"></i></a>';
} );

add_shortcode( 'skrine_home_rosettes', function () {
	$out = '';
	foreach ( skrine_home_list( 'rosettes' ) as $r ) {
		if ( empty( $r['image'] ) ) {
			continue;
		}
		$img = '<img src="' . esc_url( skrine_home_src( $r['image'] ) ) . '" alt="' . esc_attr( isset( $r['alt'] ) ? $r['alt'] : '' ) . '"'
			. ( ! empty( $r['width'] ) ? ' width="' . (int) $r['width'] . '" height="' . (int) $r['height'] . '"' : '' ) . '>';
		$out .= '<li>' . ( ! empty( $r['link'] ) ? '<a href="' . esc_url( skrine_home_href( $r['link'] ) ) . '">' . $img . '</a>' : $img ) . '</li>';
	}
	return $out;
} );

// (2.40.10: the old version, one association per tab)
// add_shortcode( 'skrine_home_memberships', function () {
// 	$items = array_values( array_filter( skrine_home_list( 'memberships' ), function ( $m ) {
// 		return ! empty( $m['abbr'] ) || ! empty( $m['name'] );
// 	} ) );
// 	if ( ! $items ) {
// 		return '';
// 	}
// 	$tabs   = '';
// 	$panels = '';
// 	foreach ( $items as $i => $m ) {
// 		$id      = sanitize_title( ( ! empty( $m['abbr'] ) ? $m['abbr'] : $m['name'] ) . '-' . $i );
// 		$on      = 0 === $i;
// 		$tabs   .= '<button type="button" role="tab" class="nwa-tab' . ( $on ? ' is-on' : '' ) . '" id="nwa-t-' . esc_attr( $id ) . '" aria-controls="nwa-p-' . esc_attr( $id ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '"' . ( $on ? '' : ' tabindex="-1"' ) . '>'
// 			. '<span class="nwa-abbr">' . esc_html( $m['abbr'] ) . '</span><span class="nwa-cat">' . esc_html( isset( $m['category'] ) ? $m['category'] : '' ) . '</span></button>';
// 		$word    = strtok( (string) $m['abbr'], ' ' );
// 		$panels .= '<div class="nwa-panel' . ( $on ? ' is-on' : '' ) . '" role="tabpanel" id="nwa-p-' . esc_attr( $id ) . '" data-abbr="' . esc_attr( $word ) . '" aria-labelledby="nwa-t-' . esc_attr( $id ) . '"' . ( $on ? '' : ' hidden' ) . '>'
// 			. '<h3 class="nwa-name">' . esc_html( isset( $m['name'] ) ? $m['name'] : '' ) . '</h3>'
// 			. ( ! empty( $m['what'] ) ? '<p class="nwa-what">' . esc_html( $m['what'] ) . '</p>' : '' )
// 			. ( ! empty( $m['why'] ) ? '<p class="nwa-why">' . esc_html( $m['why'] ) . '</p>' : '' )
// 			. '</div>';
// 	}
// 	return '<div class="nwa-tabs" role="tablist" aria-label="Memberships and affiliations" aria-orientation="vertical"><span class="nwa-marker" aria-hidden="true"></span>' . $tabs . '</div>'
// 		. '<div class="nwa-panels"><div class="nwa-dots is-in" aria-hidden="true"></div>' . $panels . '</div>'
// 		. '<span class="nwa-bar" aria-hidden="true"></span>';
// } );

// one tab per association; associations next to each other with the same "group" share one tab, labelled with
// the group, with a row of their short names to switch between them (js/home.js steps through each)
add_shortcode( 'skrine_home_memberships', function () {
	$items = array_values( array_filter( skrine_home_list( 'memberships' ), function ( $m ) {
		return ! empty( $m['abbr'] ) || ! empty( $m['name'] );
	} ) );
	if ( ! $items ) {
		return '';
	}
	// put neighbours with the same group together
	$tabs_data = array();
	foreach ( $items as $m ) {
		$g    = isset( $m['group'] ) ? trim( (string) $m['group'] ) : '';
		$last = count( $tabs_data ) - 1;
		if ( '' !== $g && $last >= 0 && $tabs_data[ $last ]['group'] === $g ) {
			$tabs_data[ $last ]['items'][] = $m;
		} else {
			$tabs_data[] = array( 'group' => $g, 'items' => array( $m ) );
		}
	}
	$one = function ( $m ) {
		return '<h3 class="nwa-name">' . esc_html( isset( $m['name'] ) ? $m['name'] : '' ) . '</h3>'
			. ( ! empty( $m['what'] ) ? '<p class="nwa-what">' . esc_html( $m['what'] ) . '</p>' : '' )
			. ( ! empty( $m['why'] ) ? '<p class="nwa-why">' . esc_html( $m['why'] ) . '</p>' : '' );
	};
	$tabs   = '';
	$panels = '';
	foreach ( $tabs_data as $i => $t ) {
		$first   = $t['items'][0];
		$grouped = count( $t['items'] ) > 1;
		$label   = $grouped ? $t['group'] : ( ! empty( $first['abbr'] ) ? $first['abbr'] : $first['name'] );
		$id      = sanitize_title( $label . '-' . $i );
		$on      = 0 === $i;
		$tabs   .= '<button type="button" role="tab" class="nwa-tab' . ( $on ? ' is-on' : '' ) . '" id="nwa-t-' . esc_attr( $id ) . '" aria-controls="nwa-p-' . esc_attr( $id ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '"' . ( $on ? '' : ' tabindex="-1"' ) . '>'
			. '<span class="nwa-abbr">' . esc_html( $label ) . '</span><span class="nwa-cat">' . esc_html( isset( $first['category'] ) ? $first['category'] : '' ) . '</span></button>';
		$panels .= '<div class="nwa-panel' . ( $on ? ' is-on' : '' ) . '" role="tabpanel" id="nwa-p-' . esc_attr( $id ) . '" data-abbr="' . esc_attr( strtok( (string) $label, ' ,' ) ) . '" aria-labelledby="nwa-t-' . esc_attr( $id ) . '"' . ( $on ? '' : ' hidden' ) . '>';
		if ( ! $grouped ) {
			$panels .= $one( $first ) . '</div>';
			continue;
		}
		$btns = '';
		$subs = '';
		foreach ( $t['items'] as $k => $m ) {
			$sid   = 'nwa-s-' . sanitize_title( ( ! empty( $m['abbr'] ) ? $m['abbr'] : $m['name'] ) . '-' . $i . '-' . $k );
			$son   = 0 === $k;
			$btns .= '<button type="button" class="nwa-sub' . ( $son ? ' is-on' : '' ) . '" aria-pressed="' . ( $son ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $sid ) . '">' . esc_html( ! empty( $m['abbr'] ) ? $m['abbr'] : $m['name'] ) . '</button>';
			$subs .= '<div class="nwa-subpanel' . ( $son ? ' is-on' : '' ) . '" id="' . esc_attr( $sid ) . '"' . ( $son ? '' : ' hidden' ) . '>' . $one( $m ) . '</div>';
		}
		$panels .= '<div class="nwa-subs" role="group" aria-label="' . esc_attr( $label ) . '">' . $btns . '</div>'
			. '<div class="nwa-subpanels">' . $subs . '</div></div>';
	}
	return '<div class="nwa-tabs" role="tablist" aria-label="Memberships and affiliations" aria-orientation="vertical"><span class="nwa-marker" aria-hidden="true"></span>' . $tabs . '</div>'
		. '<div class="nwa-panels"><div class="nwa-dots is-in" aria-hidden="true"></div>' . $panels . '</div>'
		. '<span class="nwa-bar" aria-hidden="true"></span>';
} );

add_shortcode( 'skrine_home_awards', function () {
	$t   = function ( $k ) { return esc_html( skrine_home( $k ) ); };
	$out = '<header class="awards-head reveal"><p class="eyebrow eyebrow--foil">' . $t( 'awards_eyebrow' ) . '</p>'
		. '<h2 class="awards-title foil">' . $t( 'awards_title' ) . '</h2>'
		// . '<p class="awards-deck">' . $t( 'awards_deck' ) . '</p></header>';
		// 2.28.1: "View all awards" to the Awards page, as in the design
		// . '<p class="awards-deck">' . $t( 'awards_deck' ) . '</p>'
		// . '<a class="awards-more" href="' . esc_url( home_url( 'awards.html' ) ) . '">View all awards <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></header>';
		// 2.30.0: "View all awards" moved below the Chambers and Legal 500 cards
		. '<p class="awards-deck">' . $t( 'awards_deck' ) . '</p></header>';

	// lead cards
	$leads = skrine_home_list( 'award_leads' );
	if ( $leads ) {
		$out .= '<div class="awards-lead">';
		foreach ( $leads as $i => $c ) {
			$c    = $c + array( 'image' => '', 'shape' => 'rosette', 'alt' => '', 'source' => '', 'number' => '', 'label' => '', 'list' => '', 'note_number' => '', 'note_text' => '', 'names' => '' );
			$out .= '<article class="award-lead reveal">';
			if ( $c['image'] ) {
				$out .= '<span class="award-rosette' . ( 'badge' === $c['shape'] ? ' award-rosette--badge' : '' ) . '"><img src="' . esc_url( skrine_home_src( $c['image'] ) ) . '" alt="' . esc_attr( $c['alt'] ) . '" loading="lazy"></span>';
			}
			$out .= '<p class="award-src">' . esc_html( $c['source'] ) . '</p>';
			if ( '' !== $c['number'] ) {
				$num  = preg_replace( '/[^0-9]/', '', $c['number'] );
				$out .= '<p class="award-big"><span class="foil' . ( $num !== '' ? ' count-up" data-to="' . (int) $num : '' ) . '">' . esc_html( $c['number'] ) . '</span><span class="award-big-label">' . esc_html( $c['label'] ) . '</span></p>';
			}
			if ( $c['list'] ) {
				$out .= '<p class="award-list">' . esc_html( $c['list'] ) . '</p>';
			}
			// names: one per line, "Name | profile link" (the link is optional)
			$names = skrine_lines( $c['names'] );
			// 2.40.12: with people listed, the number is how many there are, so it follows the list as people are
			// added or removed in WordPress (the number typed in is used only when there is no list)
			if ( $names ) {
				$c['note_number'] = (string) count( $names );
			}
			if ( $c['note_text'] || $c['note_number'] ) {
				$note = ( '' !== $c['note_number'] ? '<span class="foil">' . esc_html( $c['note_number'] ) . '</span> ' : '' ) . esc_html( $c['note_text'] );
				if ( $names ) {
					$out .= '<p class="award-note"><button type="button" class="award-note-btn" aria-expanded="false" aria-controls="awardNames' . $i . '">' . $note . ' <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button></p>'
						. '<ul class="award-names" id="awardNames' . $i . '" hidden>';
					foreach ( $names as $n ) {
						$parts = array_map( 'trim', explode( '|', $n, 2 ) );
						// $out  .= '<li>' . ( ! empty( $parts[1] ) ? '<a href="' . esc_url( skrine_home_href( $parts[1] ) ) . '">' . esc_html( $parts[0] ) . '</a>' : esc_html( $parts[0] ) ) . '</li>';
						// a person chosen from People links to their profile (a link saved earlier is kept)
						$href  = ! empty( $parts[1] ) ? $parts[1] : skrine_person_link( $parts[0] );
						$out  .= '<li>' . ( $href ? '<a href="' . esc_url( skrine_home_href( $href ) ) . '">' . esc_html( $parts[0] ) . '</a>' : esc_html( $parts[0] ) ) . '</li>';
					}
					$out .= '</ul>';
				} else {
					$out .= '<p class="award-note">' . $note . '</p>';
				}
			}
			$out .= '</article>';
		}
		$out .= '</div>';
	}
	$out .= '<p class="awards-more-row"><a class="awards-more" href="' . esc_url( home_url( 'awards.html' ) ) . '">View all awards <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></p>';

	// firm awards: the rolodex (2.30.0: no longer on the home page; 2.32.2: back on)
	/* (2.32.2: switched on again) */
	$roll = array_values( array_filter( skrine_home_list( 'awards_roll' ), function ( $a ) { return ! empty( $a['title'] ); } ) );
	if ( $roll ) {
		$stage = '';
		$index = '';
		foreach ( $roll as $i => $a ) {
			$a      = $a + array( 'caption' => '', 'year' => '', 'source' => '' );
			$stage .= '<figure class="aw-item' . ( 0 === $i ? ' is-current' : '' ) . '" id="aw-' . $i . '" role="tabpanel" aria-labelledby="awt-' . $i . '">'
				. '<blockquote>' . esc_html( $a['title'] ) . '</blockquote><figcaption>' . esc_html( $a['caption'] ) . '</figcaption></figure>';
			$index .= '<li><button type="button" role="tab" id="awt-' . $i . '" aria-controls="aw-' . $i . '" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '">'
				. '<span class="aw-yr">' . esc_html( $a['year'] ) . '</span><span class="aw-src">' . esc_html( $a['source'] ) . '</span></button></li>';
		}
		$out .= '<section class="aw-roll reveal" id="awRoll" aria-label="' . esc_attr( skrine_home( 'roll_label' ) ) . '">'
			. '<div class="aw-stage">' . $stage . '</div>'
			. '<div class="aw-side"><p class="aw-side-label">' . $t( 'roll_label' ) . '</p><ol class="aw-index" role="tablist" aria-label="Choose an award">' . $index . '</ol></div></section>';
	}


	// individually ranked
	$ranked = array_values( array_filter( skrine_home_list( 'ranked' ), function ( $r ) { return ! empty( $r['name'] ); } ) );
	if ( $ranked ) {
		$cards = '';
		foreach ( $ranked as $r ) {
			$r      = $r + array( 'tier' => '', 'directory' => '', 'area' => '', 'photo' => '', 'link' => '' );
			// $cards .= '<li><a class="rs-card" href="' . esc_url( skrine_home_href( $r['link'] ? $r['link'] : 'people.html' ) ) . '">'
			$href   = $r['link'] ? $r['link'] : ( skrine_person_link( $r['name'] ) ?: 'people.html' );
			$cards .= '<li><a class="rs-card" href="' . esc_url( skrine_home_href( $href ) ) . '">'
				. '<span class="rs-photo">' . ( $r['photo'] ? '<img src="' . esc_url( skrine_home_src( $r['photo'] ) ) . '" alt="" loading="lazy">' : '' )
				. ( $r['directory'] ? '<span class="rs-dir">' . esc_html( $r['directory'] ) . '</span>' : '' ) . '</span>'
				. '<span class="rs-body"><span class="rs-tier">' . esc_html( $r['tier'] ) . '</span><span class="rs-name">' . esc_html( $r['name'] ) . '</span>'
				. '<span class="rs-meta">' . esc_html( $r['area'] ) . '</span></span></a></li>';
		}
		$out .= '<section class="ranked reveal" aria-labelledby="rankedHead"><header class="ranked-head"><div>'
			. '<p class="eyebrow eyebrow--foil">' . $t( 'ranked_eyebrow' ) . '</p><h3 class="ranked-title" id="rankedHead">' . $t( 'ranked_title' ) . '</h3></div>'
			. '<div class="rs-nav"><button type="button" class="rk-btn" data-rs="-1" aria-label="Previous lawyers"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></button>'
			. '<button type="button" class="rk-btn" data-rs="1" aria-label="More lawyers"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button></div></header>'
			. '<ul class="rs" id="rankedStrip">' . $cards . '</ul></section>';
	}
	return $out;
} );

/* ---------- the hero photo and the value lines, for js/hero-immersive.js ---------- */
add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$focus = array(
		'right'  => array( '70% 50%', '78% 50%' ),
		'center' => array( '50% 50%', '50% 50%' ),
		'left'   => array( '25% 50%', '22% 50%' ),
	);
	$f   = skrine_home( 'hero_focus' );
	$f   = isset( $focus[ $f ] ) ? $f : 'right';
	$img = skrine_home( 'hero_image' );
	$cfg = array(
		'values' => array( skrine_home( 'value_1' ), skrine_home( 'value_2' ), skrine_home( 'value_3' ) ),
	);
	if ( $img ) {
		$cfg['heroImage']  = skrine_home_src( $img );
		$cfg['heroPos']    = $focus[ $f ][0];
		$cfg['heroOrigin'] = $focus[ $f ][1];
	}
	echo '<script>window.SKRINE_HOME = ' . wp_json_encode( $cfg ) . ";</script>\n";
	if ( $img ) {
		// the photo under the hero before its script runs (and with scripts off)
		echo '<style>.hero{--t-art:url("' . esc_url( $cfg['heroImage'] ) . '");--t-hero-pos:' . esc_attr( $cfg['heroPos'] ) . "}</style>\n";
	}
}, 5 );

/* ---------- Appearance → Customize → Home page ---------- */
add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/home-customizer-controls.php';
	$wp->add_panel( 'skrine_home', array(
		'title'       => 'Home page',
		'priority'    => 20,
		'description' => 'Everything on the home page. Changes show in the preview on the right as you type; nothing is public until you press Publish.',
	) );
	$n = 0;
	foreach ( skrine_home_sections() as $id => $s ) {
		$wp->add_section( $id, array( 'title' => $s[0], 'description' => $s[1], 'panel' => 'skrine_home', 'priority' => 10 + $n++ ) );
	}
	// Cases & Transactions: the deals themselves are a list in wp-admin
	$wp->get_section( 'skrine_home_deals' )->description = 'The deals are kept in the <a href="' . esc_url( admin_url( 'edit.php?post_type=skrine_deal' ) ) . '" target="_blank">Deals</a> list (add, edit, delete, order, background photo, practice areas, lawyers and date). Only the section\'s heading and button are edited here.';

	$d = skrine_home_defaults();
	$p = 0;
	foreach ( skrine_home_fields() as $f ) {
		list( $key, $section, $label, $type, $help ) = $f;
		$id  = 'skrine_home_' . $key;
		$def = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
		if ( 'link' === $type ) {
			$def = is_array( $def ) ? $def : array( 'label' => '', 'url' => '' );
			foreach ( array( 'label' => 'text', 'url' => 'url' ) as $part => $ptype ) {
				$wp->add_setting( $id . '[' . $part . ']', array(
					'default'           => isset( $def[ $part ] ) ? $def[ $part ] : '',
					'sanitize_callback' => 'url' === $ptype ? 'skrine_home_clean_url' : 'sanitize_text_field',
				) );
				$wp->add_control( $id . '[' . $part . ']', array(
					'label'       => $label . ( 'url' === $ptype ? ': link' : ': label' ),
					'description' => 'url' === $ptype ? 'A page of this site (e.g. our-story.html) or a full address.' : $help,
					'section'     => $section,
					'type'        => 'text',
					'priority'    => $p++,
				) );
			}
			continue;
		}
		$wp->add_setting( $id, array(
			'default'           => $def,
			'sanitize_callback' => 'image' === $type ? 'esc_url_raw' : ( 'html' === $type ? 'skrine_home_kses' : ( 'select' === $type ? 'sanitize_key' : 'sanitize_text_field' ) ),
		) );
		if ( 'image' === $type ) {
			$wp->add_control( new WP_Customize_Image_Control( $wp, $id, array( 'label' => $label, 'description' => $help, 'section' => $section, 'priority' => $p++ ) ) );
		} else {
			$wp->add_control( $id, array(
				'label'       => $label,
				'description' => $help,
				'section'     => $section,
				'type'        => 'html' === $type ? 'textarea' : ( 'select' === $type ? 'select' : 'text' ),
				'choices'     => 'select' === $type ? $f[5] : array(),
				'priority'    => $p++,
			) );
		}
	}

	foreach ( skrine_home_lists() as $l ) {
		list( $key, $section, $label, $help, $schema, $title_field ) = $l;
		$id = 'skrine_home_' . $key;
		$wp->add_setting( $id, array(
			'default'           => wp_json_encode( isset( $d[ $key ] ) ? $d[ $key ] : array() ),
			'sanitize_callback' => function ( $v ) use ( $schema ) {
				return skrine_home_clean_list( $v, $schema );
			},
		) );
		$wp->add_control( new Skrine_Customize_List_Control( $wp, $id, array(
			'label'       => $label,
			'description' => $help,
			'section'     => $section,
			'priority'    => $p++,
			'schema'      => $schema,
			'title_field' => $title_field,
		) ) );
	}
} );

/* a list from the Customizer (JSON) → only the known fields, each cleaned for its type */
function skrine_home_clean_list( $json, $schema ) {
	$items = json_decode( (string) $json, true );
	$out   = array();
	foreach ( is_array( $items ) ? $items : array() as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$row = array();
		foreach ( $schema as $k => $f ) {
			$v = isset( $item[ $k ] ) ? (string) $item[ $k ] : '';
			switch ( $f[1] ) {
				case 'image':
				case 'url':
					$row[ $k ] = skrine_home_clean_url( $v ); // design paths stay relative
					break;
				case 'textarea':
					$row[ $k ] = sanitize_textarea_field( $v );
					break;
				case 'person':
					// only someone in People (a short form of their name, saved earlier, is kept)
					$row[ $k ] = '' !== skrine_person_known( $v ) ? sanitize_text_field( $v ) : '';
					break;
				case 'people':
					$row[ $k ] = implode( "\n", array_filter( array_map( function ( $l ) {
						$n = trim( explode( '|', $l )[0] );
						return '' !== skrine_person_known( $n ) ? $n : '';
					}, skrine_lines( sanitize_textarea_field( $v ) ) ) ) );
					break;
				case 'select':
					$row[ $k ] = isset( $f[2][ $v ] ) ? $v : key( $f[2] );
					break;
				case 'focus':
					// a photo's focal point, "x% y%" (empty = the middle)
					$row[ $k ] = preg_match( '/^\d{1,3}% \d{1,3}%$/', trim( $v ) ) ? trim( $v ) : '';
					break;
				default:
					$row[ $k ] = sanitize_text_field( $v );
			}
		}
		// keep the design's image sizes on rosettes (they stop the page jumping while it loads)
		foreach ( array( 'width', 'height' ) as $k ) {
			if ( isset( $item[ $k ] ) ) {
				$row[ $k ] = (int) $item[ $k ];
			}
		}
		$out[] = $row;
	}
	return wp_json_encode( $out );
}

/* the Customizer opens on the home page when the Home page panel is used */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_enqueue_media();
	wp_enqueue_script( 'skrine-home-customizer', get_template_directory_uri() . '/admin/home-customizer.js', array( 'customize-controls', 'jquery', 'jquery-ui-sortable' ), SKRINE_VERSION, true );
	// wp_localize_script( 'skrine-home-customizer', 'SKRINE_HOME_CUSTOMIZER', array( 'home' => home_url( '/' ) ) );
	// people: [ name, role ] for the person pickers (only people in People can be chosen)
	wp_localize_script( 'skrine-home-customizer', 'SKRINE_HOME_CUSTOMIZER', array( 'home' => home_url( '/' ), 'people' => skrine_people_list() ) );
	wp_enqueue_style( 'skrine-home-customizer', get_template_directory_uri() . '/admin/home-customizer.css', array(), SKRINE_VERSION );
} );

/* (Dec 2026) the home page's "Individually ranked" lawyers are edited in the Customizer (Home page → Awards); a way in
 * from wp-admin → Awards too, where people look for them, plus a note on the Awards list */
function skrine_home_ranked_url() {
	return admin_url( 'customize.php?autofocus[control]=skrine_home_ranked&url=' . rawurlencode( home_url( '/' ) ) );
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=skrine_award', 'Individually ranked (home page)', 'Individually ranked (home page)', 'edit_theme_options', 'skrine-home-ranked', '__return_null' );
}, 20 );
add_action( 'admin_init', function () {
	if ( isset( $_GET['page'] ) && 'skrine-home-ranked' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( skrine_home_ranked_url() );
		exit;
	}
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-skrine_award' !== $screen->id || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p>The lawyers in <strong>Individually ranked</strong> on the home page (name, ranking, directory, practice area, photo) are edited in the Customizer: <a href="' . esc_url( skrine_home_ranked_url() ) . '">Edit Individually ranked</a>.</p></div>';
} );

/* a direct way in: Skrine → Home page, and a note on the Home page's edit screen */
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Edit the home page', 'Home page', 'edit_theme_options', 'skrine-home', function () {
		wp_safe_redirect( admin_url( 'customize.php?autofocus[panel]=skrine_home&url=' . rawurlencode( home_url( '/' ) ) ) );
		exit;
	} );
}, 15 );
add_action( 'admin_init', function () {
	// the redirect has to run before any output
	if ( isset( $_GET['page'] ) && 'skrine-home' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( admin_url( 'customize.php?autofocus[panel]=skrine_home&url=' . rawurlencode( home_url( '/' ) ) ) );
		exit;
	}
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	global $post;
	if ( ! $screen || 'post' !== $screen->base || ! $post || (int) get_option( 'page_on_front' ) !== $post->ID ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>The home page is edited in the Customizer, with a live preview:</strong> '
		. '<a class="button button-primary" href="' . esc_url( admin_url( 'customize.php?autofocus[panel]=skrine_home&url=' . rawurlencode( home_url( '/' ) ) ) ) . '">Edit the home page</a>. '
		. 'Its deals are in <a href="' . esc_url( admin_url( 'edit.php?post_type=skrine_deal' ) ) . '">Deals</a>.</p></div>';
} );
