<?php
/**
 * China Desk: edited in Appearance → Customize → China Desk, with a live preview.
 *
 * The page's layout comes from the theme (content/china-desk.html, written by build.js from
 * china-desk.html). Each editable part is a shortcode filled from the settings here:
 *   [skrine_china_stats]      "4 team members · 12 practice areas · 82 insights in Chinese" (counted)
 *   [skrine_china_lead]       the lines under the title (English and Chinese)
 *   [skrine_china_overview]   Overview: opening line and parts, in both languages, and the four facts
 *   [skrine_china_onestop]    One-stop legal services
 *   [skrine_china_practices]  What we do
 *   [skrine_china_setup]      Setting up in Malaysia
 *   [skrine_china_team]       Team members
 *   [skrine_china_insights]   Insights: Alerts with a Chinese title, plus a list kept by hand
 *
 * Every text has an English and a Chinese version. Where the design shows both side by side
 * (the lines under the title, One-stop, the practice names, Setting up) both are shown. Elsewhere
 * the page's EN / 中文 switch (in Overview) chooses; a text filled in one language only is always shown.
 *
 * Starting values are the design's own (content/china-desk-defaults.json, written by build.js).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the design's own values ---------- */
function skrine_china_defaults() {
	static $d = null;
	if ( null === $d ) {
		$file = get_template_directory() . '/content/china-desk-defaults.json';
		$d    = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$d    = is_array( $d ) ? $d : array();
	}
	return $d;
}

/* ---------- what can be edited ---------- */
function skrine_china_sections() {
	return array(
		'skrine_china_intro'     => array( 'Introduction (under the title)', 'The lines under "China Desk" at the top of the page. The numbers line above them (team members, practice areas, insights) is counted automatically.' ),
		'skrine_china_overview'  => array( 'Overview', 'About the China Desk. The EN / 中文 switch on the page chooses which version shows.' ),
		'skrine_china_onestop'   => array( 'One-stop legal services', '' ),
		'skrine_china_practices' => array( 'What we do', 'The practice areas, each opening to its write-up. The first one is open when the page loads.' ),
		'skrine_china_setup'     => array( 'Setting up in Malaysia', '' ),
		'skrine_china_team'      => array( 'Team members', '' ),
		// 'skrine_china_insights'  => array( 'Insights', 'Every Alert with Chinese in its title is listed automatically (newest first), together with the entries below. An entry below with the same title as an Alert replaces it. The year buttons and counts update themselves.' ),
		'skrine_china_insights'  => array( 'Insights', 'Every Legal Update with Chinese in its title is listed automatically (newest first), together with the entries below. An entry below with the same title as a Legal Update replaces it. The year buttons and counts update themselves. Pictures: a Legal Update shows its own featured image; an entry below can have its own picture (it also replaces the Legal Update\'s); without either, a photo is picked from the title\'s topic.' ),
	);
}

/* single fields: [ key, section, label, type, help, choices ] */
function skrine_china_fields() {
	return array(
		array( 'lead_en', 'skrine_china_intro', 'English', 'textarea', '' ),
		array( 'lead_zh', 'skrine_china_intro', 'Chinese 中文', 'textarea', 'Shown under the English line.' ),
		array( 'overview_lede_en', 'skrine_china_overview', 'Opening line: English', 'textarea', 'The larger first paragraph.' ),
		array( 'overview_lede_zh', 'skrine_china_overview', 'Opening line: Chinese 中文', 'textarea', '' ),
		array( 'insights_mode', 'skrine_china_insights', 'What to list', 'select', '', array(
			'both'   => 'Chinese Alerts + the entries below',
			'auto'   => 'Only Chinese Alerts',
			'manual' => 'Only the entries below',
		) ),
		array( 'insights_heading', 'skrine_china_insights', 'Line above the list', 'text', 'e.g. "Legal updates in Chinese".' ),
		// 2.48.0: where else the Chinese-language Legal Updates show (inc/china-alerts.php). Empty (never saved) = Yes,
		// as before; "Legal Updates → Chinese alerts (old site)" → Import sets it to No, Put back returns it.
		array( 'insights_main', 'skrine_china_insights', 'Chinese Legal Updates in the main lists', 'select', 'Yes: they also show on the Legal Updates page, the home page, the Archive, practice area, sector and profile pages, and under other Legal Updates. No: only here on the China Desk (each still has its own page, and the site search finds it). Save, then LiteSpeed Cache → Purge All.', array(
			'yes' => 'Yes: also in the main lists',
			'no'  => 'No: only on the China Desk',
		) ),
	);
}

/* lists: [ key, section, label, help, item fields [ key => [ label, type, choices? ] ], title field ] */
function skrine_china_lists() {
	$icons = array(
		'fa-briefcase'       => 'Briefcase',
		'fa-building'        => 'Building',
		'fa-file-signature'  => 'Signed document',
		'fa-scale-balanced'  => 'Scales',
		'fa-handshake'       => 'Handshake',
		'fa-landmark'        => 'Landmark',
		'fa-users'           => 'People',
		'fa-globe'           => 'Globe',
		'fa-list-check'      => 'Checklist',
	);
	return array(
		array( 'overview', 'skrine_china_overview', 'Parts', 'Each part is a small heading and its paragraph(s). Leave a blank line between paragraphs.', array(
			'heading_en' => array( 'Heading: English', 'text' ),
			'text_en'    => array( 'Text: English', 'textarea' ),
			'heading_zh' => array( 'Heading: Chinese 中文', 'text' ),
			'text_zh'    => array( 'Text: Chinese 中文', 'textarea' ),
		), 'heading_en' ),
		array( 'facts', 'skrine_china_overview', 'Facts (the four figures)', '', array(
			'number'  => array( 'Figure, e.g. 1963', 'text' ),
			'text_en' => array( 'Words: English', 'text' ),
			'text_zh' => array( 'Words: Chinese 中文', 'text' ),
		), 'number' ),
		array( 'onestop', 'skrine_china_onestop', 'Services', 'Numbered automatically (01, 02 …).', array(
			'en' => array( 'English', 'text' ),
			'zh' => array( 'Chinese 中文', 'text' ),
		), 'en' ),
		array( 'practices', 'skrine_china_practices', 'Practice areas', 'Numbered automatically. Leave a blank line between paragraphs. With both write-ups filled in, the EN / 中文 switch chooses; with one, that one always shows.', array(
			'name_zh'   => array( 'Name: Chinese 中文 (large)', 'text' ),
			'name_en'   => array( 'Name: English (small, under it)', 'text' ),
			'body_zh'   => array( 'Write-up: Chinese 中文', 'textarea' ),
			'body_en'   => array( 'Write-up: English (optional)', 'textarea' ),
			// 'people'    => array( 'Lawyers to show (optional)', 'textarea' ),
			'person'       => array( 'Lawyer to show (optional, from People)', 'person' ),
			'person_zh'    => array( 'Lawyer: Chinese name 中文名 (optional)', 'text' ),
			'person_shown' => array( 'Lawyer: shorter name to show (optional)', 'text' ),
			'checklist' => array( 'Link to "Setting up in Malaysia"', 'select', array( 'no' => 'No', 'yes' => 'Yes: "See the full checklist below"' ) ),
			'link'      => array( 'English practice page', 'url' ),
		), 'name_en' ),
		array( 'setup', 'skrine_china_setup', 'Cards', 'Each card: a heading and its list. List: one point per line, as "中文 | English".', array(
			'tag_en'        => array( 'Small tag: English', 'text' ),
			'tag_zh'        => array( 'Small tag: Chinese 中文 (optional)', 'text' ),
			'title_zh'      => array( 'Heading: Chinese 中文', 'text' ),
			'title_en'      => array( 'Heading: English (optional)', 'text' ),
			'icon'          => array( 'Icon', 'select', $icons ),
			'items'         => array( 'Points (one per line: 中文 | English)', 'textarea' ),
			'note_title_zh' => array( 'Note at the foot: Chinese heading (optional)', 'text' ),
			'note_zh'       => array( 'Note: Chinese 中文 (optional)', 'textarea' ),
			'note_en'       => array( 'Note: English (optional)', 'textarea' ),
		), 'tag_en' ),
		array( 'team', 'skrine_china_team', 'Team members', 'The name must match the person in People, so the card links to their profile and uses their photo.', array(
			// 'name'    => array( 'Name (as in People)', 'text' ),
			'name'    => array( 'Lawyer (from People)', 'person' ),
			'name_zh' => array( 'Chinese name 中文名 (optional)', 'text' ),
			'role_en' => array( 'Role: English', 'text' ),
			'role_zh' => array( 'Role: Chinese 中文 (optional)', 'text' ),
			'photo'   => array( 'Photo (leave empty to use the one in People)', 'image' ),
		), 'name' ),
		array( 'insights', 'skrine_china_insights', 'Entries kept by hand', 'Articles that are not in Alerts (e.g. on skrine.com), or to replace an Alert\'s entry. Date as YYYY-MM-DD. Order does not matter: the list is sorted newest first.', array(
			'title' => array( 'Title', 'text' ),
			'date'  => array( 'Date (YYYY-MM-DD)', 'text' ),
			'link'  => array( 'Link', 'url' ),
			'image' => array( 'Picture (optional; empty: the Legal Update\'s featured image, or a photo picked from the topic)', 'image' ),   // 2.41.5
		), 'title' ),
	);
}

/* 2.41.5: a picture's full address (an upload is already full; a design path is inside the theme) */
function skrine_desk_img_url( $u ) {
	$u = trim( (string) $u );
	if ( '' === $u || preg_match( '#^([a-z][a-z0-9+.-]*:|//|/)#i', $u ) ) {
		return $u;
	}
	return trailingslashit( get_template_directory_uri() ) . ltrim( $u, './' );
}

/* ---------- reading the values ---------- */
function skrine_china( $key ) {
	$d   = skrine_china_defaults();
	$def = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
	return (string) skrine_get_mod( 'skrine_china_' . $key, $def );
}

function skrine_china_list( $key ) {
	$d   = skrine_china_defaults();
	$raw = skrine_get_mod( 'skrine_china_' . $key, null );
	$v   = null === $raw ? ( isset( $d[ $key ] ) ? $d[ $key ] : array() ) : json_decode( (string) $raw, true );
	return is_array( $v ) ? array_values( array_filter( $v, 'is_array' ) ) : array();
}

/* ---------- small helpers for drawing ---------- */
function skrine_china_has_zh( $s ) {
	return (bool) preg_match( '/\p{Han}/u', (string) $s );
}

/* paragraphs: a blank line starts a new one */
function skrine_china_paras( $text, $class = '' ) {
	$out = '';
	foreach ( preg_split( '/\n\s*\n/', trim( str_replace( "\r", '', (string) $text ) ) ) as $p ) {
		$p = trim( $p );
		if ( '' !== $p ) {
			$out .= '<p' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . nl2br( esc_html( $p ), false ) . '</p>';
		}
	}
	return $out;
}

/* one text in two languages: both → the page's EN / 中文 switch chooses; one → always shown */
function skrine_china_pair( $en, $zh ) {
	$en = trim( (string) $en );
	$zh = trim( (string) $zh );
	if ( '' !== $en && '' !== $zh ) {
		return '<span data-lang="en">' . esc_html( $en ) . '</span><span data-lang="zh" lang="zh">' . esc_html( $zh ) . '</span>';
	}
	if ( '' !== $zh ) {
		return '<span lang="zh">' . esc_html( $zh ) . '</span>';
	}
	return esc_html( $en );
}

/* the same for blocks of paragraphs */
function skrine_china_pair_block( $en_html, $zh_html ) {
	if ( '' !== $en_html && '' !== $zh_html ) {
		return '<div data-lang="en">' . $en_html . '</div><div data-lang="zh" lang="zh">' . $zh_html . '</div>';
	}
	if ( '' !== $zh_html ) {
		return '<div lang="zh">' . $zh_html . '</div>';
	}
	return '' !== $en_html ? '<div>' . $en_html . '</div>' : '';
}

function skrine_china_num( $i ) {
	return str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT );
}

/* a person in People, by name → post id (0 if none) */
function skrine_china_person_id( $name ) {
	static $map = null;
	if ( null === $map ) {
		$map = array();
		if ( function_exists( 'skrine_type_ready' ) && skrine_type_ready( 'skrine_person' ) ) {
			foreach ( skrine_query( 'skrine_person' ) as $p ) {
				$map[ skrine_person_slug( $p->post_title ) ] = $p->ID;
			}
		}
	}
	$k = skrine_person_slug( $name );
	return isset( $map[ $k ] ) ? (int) $map[ $k ] : 0;
}

/* ---------- insights: Chinese Alerts + the hand-kept entries, newest first ---------- */
function skrine_china_insight_items() {
	static $items = null;
	if ( null !== $items ) {
		return $items;
	}
	$mode  = skrine_china( 'insights_mode' );
	$items = array();
	$seen  = array();
	$key   = function ( $t ) {
		return preg_replace( '/[\s\p{P}]+/u', '', (string) $t );
	};
	if ( 'auto' !== $mode ) {
		foreach ( skrine_china_list( 'insights' ) as $r ) {
			$t = isset( $r['title'] ) ? trim( $r['title'] ) : '';
			if ( '' === $t ) {
				continue;
			}
			// $items[]            = array( 'title' => $t, 'date' => isset( $r['date'] ) ? trim( $r['date'] ) : '', 'link' => isset( $r['link'] ) ? trim( $r['link'] ) : '' );
			$items[]            = array( 'title' => $t, 'date' => isset( $r['date'] ) ? trim( $r['date'] ) : '', 'link' => isset( $r['link'] ) ? trim( $r['link'] ) : '', 'image' => isset( $r['image'] ) ? trim( $r['image'] ) : '' );
			$seen[ $key( $t ) ] = true;
		}
	}
	if ( 'manual' !== $mode && function_exists( 'skrine_type_ready' ) && skrine_type_ready( 'skrine_alert' ) ) {
		foreach ( skrine_query( 'skrine_alert' ) as $p ) {
			if ( ! skrine_china_has_zh( $p->post_title ) || isset( $seen[ $key( $p->post_title ) ] ) ) {
				continue;
			}
			// an alert's own page address is made from the Latin letters of its title (alert.html?a=…), so an
			// all-Chinese title has none yet: those go to the Alerts list instead of a broken link
			$own     = '' !== skrine_slugify( $p->post_title ) && '' !== trim( $p->post_content );
			// $items[] = array( 'title' => $p->post_title, 'date' => get_the_date( 'Y-m-d', $p ), 'link' => $own ? get_permalink( $p ) : home_url( '/alerts.html' ) );
			// 2.41.5: with the Legal Update's own featured image, when it has one
			$items[] = array( 'title' => $p->post_title, 'date' => get_the_date( 'Y-m-d', $p ), 'link' => $own ? get_permalink( $p ) : home_url( '/alerts.html' ), 'image' => skrine_thumb( $p->ID ) );
		}
	}
	usort( $items, function ( $a, $b ) {
		return strcmp( $b['date'], $a['date'] );
	} );
	return $items;
}

/* ---------- the shortcodes ---------- */
add_shortcode( 'skrine_china_stats', function () {
	$n = array(
		count( array_filter( skrine_china_list( 'team' ), function ( $m ) { return ! empty( $m['name'] ); } ) ),
		count( array_filter( skrine_china_list( 'practices' ), function ( $p ) { return ! empty( $p['name_zh'] ) || ! empty( $p['name_en'] ); } ) ),
		count( skrine_china_insight_items() ),
	);
	$words = array( array( 'team member', 'team members' ), array( 'practice area', 'practice areas' ), array( 'insight in Chinese', 'insights in Chinese' ) );
	$parts = array();
	foreach ( $n as $i => $c ) {
		if ( $c ) {
			$parts[] = $c . ' ' . $words[ $i ][ 1 === $c ? 0 : 1 ];
		}
	}
	return esc_html( implode( '  ·  ', $parts ) );
} );

add_shortcode( 'skrine_china_lead', function () {
	$en = trim( skrine_china( 'lead_en' ) );
	$zh = trim( skrine_china( 'lead_zh' ) );
	return ( '' !== $en ? '<p class="dk-lead">' . esc_html( $en ) . '</p>' : '' )
		. ( '' !== $zh ? "\n        " . '<p class="dk-lead-zh" lang="zh">' . esc_html( $zh ) . '</p>' : '' );
} );

add_shortcode( 'skrine_china_overview', function () {
	$parts = skrine_china_list( 'overview' );
	$side  = function ( $lang ) use ( $parts ) {
		$lede = trim( skrine_china( 'overview_lede_' . $lang ) );
		$html = '' !== $lede ? '<p class="pf-lede">' . esc_html( $lede ) . '</p>' : '';
		foreach ( $parts as $p ) {
			$h = isset( $p[ 'heading_' . $lang ] ) ? trim( $p[ 'heading_' . $lang ] ) : '';
			$t = isset( $p[ 'text_' . $lang ] ) ? $p[ 'text_' . $lang ] : '';
			$html .= ( '' !== $h ? '<p class="pf-sub">' . esc_html( $h ) . '</p>' : '' ) . skrine_china_paras( $t );
		}
		return $html;
	};
	$out   = skrine_china_pair_block( $side( 'en' ), $side( 'zh' ) );
	$facts = '';
	foreach ( skrine_china_list( 'facts' ) as $f ) {
		$num = isset( $f['number'] ) ? trim( $f['number'] ) : '';
		if ( '' === $num ) {
			continue;
		}
		$facts .= '<div class="dk-fact"><b' . ( skrine_china_has_zh( $num ) ? ' lang="zh"' : '' ) . '>' . esc_html( $num ) . '</b><span>'
			. skrine_china_pair( isset( $f['text_en'] ) ? $f['text_en'] : '', isset( $f['text_zh'] ) ? $f['text_zh'] : '' ) . '</span></div>';
	}
	return $out . ( $facts ? '<div class="dk-facts">' . $facts . '</div>' : '' );
} );

add_shortcode( 'skrine_china_onestop', function () {
	$out = '';
	$i   = 0;
	foreach ( skrine_china_list( 'onestop' ) as $r ) {
		$en = isset( $r['en'] ) ? trim( $r['en'] ) : '';
		$zh = isset( $r['zh'] ) ? trim( $r['zh'] ) : '';
		if ( '' === $en && '' === $zh ) {
			continue;
		}
		$out .= '<li class="pf-matter"><span class="pf-matter-no">' . skrine_china_num( $i++ ) . '</span><p>'
			. ( '' !== $en ? '<strong>' . esc_html( $en ) . '</strong>' : '' )
			. ( '' !== $zh ? '<span lang="zh">' . esc_html( $zh ) . '</span>' : '' ) . '</p></li>';
	}
	return $out;
} );

add_shortcode( 'skrine_china_practices', function () {
	$out = '';
	$i   = 0;
	foreach ( skrine_china_list( 'practices' ) as $p ) {
		$p = $p + array( 'name_zh' => '', 'name_en' => '', 'body_zh' => '', 'body_en' => '', 'people' => '', 'person' => '', 'person_zh' => '', 'person_shown' => '', 'checklist' => 'no', 'link' => '' );
		// the lawyer chip: chosen from People (an older "Name | 中文名 | name to show" list still works)
		if ( '' !== trim( $p['person'] ) ) {
			$p['people'] = $p['person'] . ' | ' . $p['person_zh'] . ' | ' . $p['person_shown'];
		}
		if ( '' === trim( $p['name_zh'] ) && '' === trim( $p['name_en'] ) ) {
			continue;
		}
		$name = ( '' !== trim( $p['name_zh'] ) ? '<span lang="zh">' . esc_html( $p['name_zh'] ) . '</span>' : '' )
			. ( '' !== trim( $p['name_en'] ) ? '<span class="dk-rel-en">' . esc_html( $p['name_en'] ) . '</span>' : '' );
		$zh   = skrine_china_paras( $p['body_zh'] );
		$en   = skrine_china_paras( $p['body_en'] );
		// with one write-up (the usual case: Chinese) the body is that language, as designed
		$body = ( '' !== $zh && '' !== $en ) ? skrine_china_pair_block( $en, $zh ) : ( '' !== $zh ? $zh : $en );
		$lang = ( '' !== $zh && '' === $en ) ? ' lang="zh"' : '';
		// lawyers: "Name as in People | 中文名 | name to show"
		$foot = '';
		foreach ( skrine_lines( $p['people'] ) as $line ) {
			$bits  = array_map( 'trim', explode( '|', $line ) ) + array( '', '', '' );
			$shown = '' !== $bits[2] ? $bits[2] : $bits[0];
			$foot .= '<a class="dk-chip" data-person="' . esc_attr( $bits[0] ) . '">' . esc_html( $shown ) . ( '' !== $bits[1] ? ' <span lang="zh">' . esc_html( $bits[1] ) . '</span>' : '' ) . '</a>';
		}
		if ( 'yes' === $p['checklist'] ) {
			$foot .= '<a class="dk-chip" href="#setting-up"><i class="fa-solid fa-list-check" aria-hidden="true"></i> See the full checklist below</a>';
		}
		if ( '' !== trim( $p['link'] ) ) {
			$foot .= '<a class="dk-rel-link" href="' . esc_url( skrine_home_href( $p['link'] ) ) . '">English practice page <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>';
		}
		$out .= '<details class="pa-rel reveal"' . ( 0 === $i ? ' open' : '' ) . '>'
			. '<summary class="pa-rel-summary"><span class="pa-rel-num">' . skrine_china_num( $i ) . '</span><span class="pa-rel-name">' . $name . '</span><i class="fa-solid fa-plus pa-rel-icon" aria-hidden="true"></i></summary>'
			. '<div class="pa-rel-body"' . $lang . '>' . $body . ( $foot ? '<div class="dk-rel-foot" lang="en">' . $foot . '</div>' : '' ) . '</div>'
			. '</details>' . "\n";
		$i++;
	}
	return $out;
} );

add_shortcode( 'skrine_china_setup', function () {
	$out = '';
	foreach ( skrine_china_list( 'setup' ) as $c ) {
		$c = $c + array( 'tag_en' => '', 'tag_zh' => '', 'title_zh' => '', 'title_en' => '', 'icon' => 'fa-briefcase', 'items' => '', 'note_title_zh' => '', 'note_zh' => '', 'note_en' => '' );
		$tag  = skrine_china_pair( $c['tag_en'], $c['tag_zh'] );
		$list = '';
		foreach ( skrine_lines( $c['items'] ) as $line ) {
			$bits = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( count( $bits ) === 2 ) {
				$list .= '<li><span lang="zh">' . esc_html( $bits[0] ) . '</span><small>' . esc_html( $bits[1] ) . '</small></li>';
			} else {
				$list .= '<li><span' . ( skrine_china_has_zh( $bits[0] ) ? ' lang="zh"' : '' ) . '>' . esc_html( $bits[0] ) . '</span></li>';
			}
		}
		$note = '';
		if ( '' !== trim( $c['note_title_zh'] . $c['note_zh'] . $c['note_en'] ) ) {
			$note = '<p class="dk-note">'
				. ( '' !== trim( $c['note_title_zh'] ) ? '<strong lang="zh">' . esc_html( $c['note_title_zh'] ) . '</strong> ' : '' )
				. ( '' !== trim( $c['note_zh'] ) ? '<span lang="zh">' . esc_html( $c['note_zh'] ) . '</span>' : '' )
				. ( '' !== trim( $c['note_zh'] ) && '' !== trim( $c['note_en'] ) ? '<br>' : '' )
				. esc_html( $c['note_en'] ) . '</p>';
		}
		$out .= '<article class="pf-cred">'
			. ( '' !== $tag ? '<span class="pf-cred-tag">' . $tag . '</span>' : '' )
			. '<h3 class="pf-cred-title"><i class="fa-solid ' . esc_attr( sanitize_html_class( $c['icon'] ) ) . '" aria-hidden="true"></i>' . skrine_china_pair( $c['title_en'], $c['title_zh'] ) . '</h3>'
			. ( $list ? '<ul>' . $list . '</ul>' : '' ) . $note
			. '</article>' . "\n";
	}
	return $out;
} );

/* a team card (China and India Desk): links to the profile; the photo set here, else the one in People, else initials.
   $extra: HTML after the name (e.g. the Chinese name); $role: the role line, as HTML */
function skrine_desk_person_card( $name, $extra, $role, $photo ) {
	$pid   = skrine_china_person_id( $name );
	$photo = $photo ? skrine_home_src( $photo ) : ( $pid ? skrine_thumb( $pid, 'medium' ) : '' );
	if ( $photo ) {
		$pic = '<img src="' . esc_url( $photo ) . '" alt="" data-name="' . esc_attr( $name ) . '" loading="lazy">';
	} else {
		$words = preg_split( '/\s+/', trim( preg_replace( '/[’\'.]/u', '', $name ) ) );
		$pic   = '<span class="pf-monogram">' . esc_html( strtoupper( substr( $words[0], 0, 1 ) . ( isset( $words[1] ) ? substr( $words[1], 0, 1 ) : '' ) ) ) . '</span>';
	}
	return '<a class="pf-other" href="' . esc_url( skrine_home_href( 'profile.html?p=' . skrine_person_slug( $name ) ) ) . '">'
		. '<span class="pf-other-photo">' . $pic . '</span>'
		. '<span class="pf-other-text"><span class="pf-other-name">' . esc_html( $name ) . $extra . '</span>'
		. '<span class="pf-other-role">' . $role . '</span></span>'
		. '<i class="fa-solid fa-arrow-right pf-other-arrow" aria-hidden="true"></i></a>' . "\n";
}

add_shortcode( 'skrine_china_team', function () {
	$out = '';
	foreach ( skrine_china_list( 'team' ) as $m ) {
		$m = $m + array( 'name' => '', 'name_zh' => '', 'role_en' => '', 'role_zh' => '', 'photo' => '' );
		if ( '' === trim( $m['name'] ) ) {
			continue;
		}
		$out .= skrine_desk_person_card( $m['name'], '' !== trim( $m['name_zh'] ) ? ' <span lang="zh">' . esc_html( $m['name_zh'] ) . '</span>' : '',
			skrine_china_pair( $m['role_en'], $m['role_zh'] ), $m['photo'] );
	}
	return $out;
} );

add_shortcode( 'skrine_china_insights', function () {
	$items = skrine_china_insight_items();
	$years = array();
	foreach ( $items as $r ) {
		$y           = substr( $r['date'], 0, 4 );
		$years[ $y ] = isset( $years[ $y ] ) ? $years[ $y ] + 1 : 1;
	}
	krsort( $years );
	$tabs = '<button type="button" class="pf-tab" data-year="all" aria-pressed="true">All <span class="pf-tab-count">' . count( $items ) . '</span></button>';
	foreach ( $years as $y => $c ) {
		if ( preg_match( '/^\d{4}$/', (string) $y ) ) {
			$tabs .= '<button type="button" class="pf-tab" data-year="' . esc_attr( $y ) . '" aria-pressed="false">' . esc_html( $y ) . ' <span class="pf-tab-count">' . (int) $c . '</span></button>';
		}
	}
	$home = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$list = '';
	foreach ( $items as $r ) {
		$url      = $r['link'] ? skrine_home_href( $r['link'] ) : home_url( '/alerts.html' );
		$host     = wp_parse_url( $url, PHP_URL_HOST );
		$external = $host && $host !== $home;
		$time     = strtotime( $r['date'] );
		// $list    .= '<li data-year="' . esc_attr( substr( $r['date'], 0, 4 ) ) . '"><a href="' . esc_url( $url ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . '>'
		// 2.41.5: a chosen picture goes on the card (js/desk.js reads data-img; without one it picks a topic photo)
		$img      = isset( $r['image'] ) ? skrine_desk_img_url( $r['image'] ) : '';
		$list    .= '<li data-year="' . esc_attr( substr( $r['date'], 0, 4 ) ) . '"' . ( '' !== $img ? ' data-img="' . esc_url( $img ) . '"' : '' ) . '><a href="' . esc_url( $url ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . '>'
			. '<span class="dk-talk-date">' . esc_html( $time ? gmdate( 'd M Y', $time ) : $r['date'] ) . '</span>'
			. '<span class="dk-talk-title"' . ( skrine_china_has_zh( $r['title'] ) ? ' lang="zh"' : '' ) . '>' . esc_html( $r['title'] ) . '</span>'
			. ( $external ? '<i class="fa-solid fa-arrow-up-right-from-square" aria-label="opens in a new tab"></i>' : '<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>' )
			. '</a></li>' . "\n";
	}
	return '<div class="pf-tabs dk-years" role="group" aria-label="Filter by year">' . $tabs . '</div>'
		. '<p class="pf-sub">' . esc_html( skrine_china( 'insights_heading' ) ) . ' <span class="dk-count"></span></p>'
		. '<ul class="pf-talks dk-talks">' . $list . '</ul>'
		. '<button type="button" class="pf-more" data-more><span>Show more</span> <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>';
} );

/* ---------- Appearance → Customize → China Desk ---------- */
function skrine_china_url() {
	$page = get_page_by_path( 'china-desk' );
	return $page ? get_permalink( $page ) : home_url( '/china-desk.html' );
}

add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/home-customizer-controls.php';
	$wp->add_panel( 'skrine_china', array(
		'title'       => 'China Desk',
		'priority'    => 22,
		'description' => 'The China Desk page. Every text has an English and a Chinese 中文 version. Changes show in the preview on the right; nothing is public until you press Publish.',
	) );
	$n = 0;
	foreach ( skrine_china_sections() as $id => $s ) {
		$wp->add_section( $id, array( 'title' => $s[0], 'description' => $s[1], 'panel' => 'skrine_china', 'priority' => 10 + $n++ ) );
	}
	$d = skrine_china_defaults();
	$p = 0;
	foreach ( skrine_china_fields() as $f ) {
		list( $key, $section, $label, $type, $help ) = $f;
		$id = 'skrine_china_' . $key;
		$wp->add_setting( $id, array(
			'default'           => isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '',
			'sanitize_callback' => 'textarea' === $type ? 'sanitize_textarea_field' : ( 'select' === $type ? 'sanitize_key' : 'sanitize_text_field' ),
		) );
		$wp->add_control( $id, array(
			'label'       => $label,
			'description' => $help,
			'section'     => $section,
			'type'        => $type,
			'choices'     => 'select' === $type ? $f[5] : array(),
			'priority'    => $p++,
		) );
	}
	foreach ( skrine_china_lists() as $l ) {
		list( $key, $section, $label, $help, $schema, $title_field ) = $l;
		$id = 'skrine_china_' . $key;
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

/* the Customizer shows the China Desk page while the China Desk panel is open */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_add_inline_script( 'customize-controls', '(function (api) {
  api.bind("ready", function () {
    api.panel("skrine_china", function (panel) {
      panel.expanded.bind(function (open) {
        var url = ' . wp_json_encode( skrine_china_url() ) . ';
        if (open && api.previewer.previewUrl() !== url) api.previewer.previewUrl.set(url);
      });
    });
  });
})(wp.customize);' );
}, 20 );

/* a direct way in: Skrine → China Desk, and a note on the China Desk page's edit screen */
function skrine_china_customize_link() {
	return admin_url( 'customize.php?autofocus[panel]=skrine_china&url=' . rawurlencode( skrine_china_url() ) );
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Edit the China Desk', 'China Desk', 'edit_theme_options', 'skrine-china', '__return_null' );
}, 17 );
add_action( 'admin_init', function () {
	// the redirect has to run before any output
	if ( isset( $_GET['page'] ) && 'skrine-china' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( skrine_china_customize_link() );
		exit;
	}
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	global $post;
	if ( ! $screen || 'post' !== $screen->base || ! $post || 'page' !== $post->post_type || 'china-desk' !== $post->post_name ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>The China Desk is edited in the Customizer, with a live preview:</strong> '
		. '<a class="button button-primary" href="' . esc_url( skrine_china_customize_link() ) . '">Edit the China Desk</a>. '
		. 'Its Insights also list every Alert with a Chinese title automatically.</p></div>';
} );

/* ---------- 2.41.25: the photo behind the title, China Desk and India Desk ----------
   Appearance → Customize → China Desk / India Desk → Introduction → "Background photo".
   Empty: the design's own photo (Shanghai / Mumbai). */
function skrine_desk_hero_slugs() {
	return array(
		'china-desk' => array( 'skrine_china_hero_image', 'skrine_china_intro', 'Shanghai skyline' ),
		'india-desk' => array( 'skrine_india_hero_image', 'skrine_india_intro', 'Mumbai sea link' ),
	);
}

add_action( 'customize_register', function ( $wp ) {
	foreach ( skrine_desk_hero_slugs() as $slug => $h ) {
		list( $id, $section, $now ) = $h;
		if ( ! $wp->get_section( $section ) ) {
			continue;
		}
		$wp->add_setting( $id, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
		$wp->add_control( new WP_Customize_Image_Control( $wp, $id, array(
			'label'       => 'Background photo',
			'description' => 'The wide photo behind the title at the top of the page. A landscape photo works best (at least 2000 px wide); the title sits on its left. Remove it to go back to the design\'s photo (' . $now . ').',
			'section'     => $section,
			'priority'    => 1,
		) ) );
	}
}, 30 );

add_filter( 'skrine_page_html', function ( $html, $post, $slug ) {
	$all = skrine_desk_hero_slugs();
	if ( ! isset( $all[ $slug ] ) ) {
		return $html;
	}
	$url = trim( (string) skrine_get_mod( $all[ $slug ][0], '' ) );
	if ( '' === $url ) {
		return $html;
	}
	// the first <img class="dk-hero-img" …> gets the chosen photo (commented-out copies in the page are left alone)
	return preg_replace_callback( '#(<img\b[^>]*\bclass="dk-hero-img"[^>]*\bsrc=")[^"]*(")#i', function ( $m ) use ( $url ) {
		return $m[1] . esc_url( $url ) . $m[2];
	}, $html, 1 );
}, 20, 3 );
