<?php
/**
 * India Desk: edited in Appearance → Customize → India Desk, with a live preview.
 *
 * The page's layout comes from the theme (content/india-desk.html, written by build.js from
 * india-desk.html). Everything inside the page is editable except the section bar and "Explore more":
 *   [skrine_india_text k="…"]        a line, heading or paragraph
 *   [skrine_india_stats]             "5 team members" (counted)
 *   [skrine_india_contact_button]    the "Contact us" button (desk email)
 *   [skrine_india_who]               Overview: the "who we help" cards
 *   [skrine_india_advice]            What we advise on: the cards and their lists
 *   [skrine_india_points]            Arbitration in Malaysia: the numbered points
 *   [skrine_india_team]              Team members
 *   [skrine_india_alerts]            Legal Updates (newest first), photo cards like the China Desk's Insights (2.41.5)
 *   [skrine_india_contact_email]     the email button in the "Speak with the India Desk" band
 *
 * Shares a few helpers with inc/china-desk-settings.php (loaded first).
 * Starting values are the design's own (content/india-desk-defaults.json, written by build.js).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_india_defaults() {
	static $d = null;
	if ( null === $d ) {
		$file = get_template_directory() . '/content/india-desk-defaults.json';
		$d    = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$d    = is_array( $d ) ? $d : array();
	}
	return $d;
}

/* ---------- what can be edited ---------- */
function skrine_india_sections() {
	return array(
		'skrine_india_intro'       => array( 'Introduction (under the title)', 'The line under "India Desk" and the desk\'s email. The number of team members above it is counted automatically.' ),
		'skrine_india_overview'    => array( 'Overview: Who we help', '' ),
		'skrine_india_advice'      => array( 'What we advise on', '' ),
		'skrine_india_arbitration' => array( 'Arbitration in Malaysia', '' ),
		'skrine_india_team'        => array( 'Team members', '' ),
		// 'skrine_india_alerts'      => array( 'Legal & regulatory alerts', 'Sorted newest first.' ),
		'skrine_india_alerts'      => array( 'Legal Updates', 'Shown as photo cards, newest first. Each can have its own picture; without one, a photo is picked from the title\'s topic.' ),
		'skrine_india_contact'     => array( 'Contact band', 'The "Speak with the India Desk" band near the foot of the page. Its button uses the desk email (Introduction).' ),
	);
}

/* single fields: [ key, section, label, type, help ] */
function skrine_india_fields() {
	return array(
		array( 'lead', 'skrine_india_intro', 'Line under the title', 'textarea', '' ),
		array( 'email', 'skrine_india_intro', 'Desk email', 'email', 'Used by the "Contact us" button and the contact band.' ),
		array( 'contact_label', 'skrine_india_intro', 'Contact button: label', 'text', '' ),
		array( 'overview_eyebrow', 'skrine_india_overview', 'Small label', 'text', '' ),
		array( 'overview_title', 'skrine_india_overview', 'Heading', 'text', '' ),
		array( 'overview_lede', 'skrine_india_overview', 'Opening paragraph', 'textarea', 'The larger first paragraph.' ),
		array( 'counsel_title', 'skrine_india_overview', 'Under the cards: small heading', 'text', 'e.g. "Working with Indian counsel".' ),
		array( 'counsel_text', 'skrine_india_overview', 'Under the cards: paragraph', 'textarea', '' ),
		array( 'advice_eyebrow', 'skrine_india_advice', 'Small label', 'text', '' ),
		array( 'advice_title', 'skrine_india_advice', 'Heading', 'text', '' ),
		array( 'arbitration_eyebrow', 'skrine_india_arbitration', 'Small label', 'text', '' ),
		array( 'arbitration_title', 'skrine_india_arbitration', 'Heading', 'text', '' ),
		array( 'arbitration_intro', 'skrine_india_arbitration', 'Paragraph above the points', 'textarea', '' ),
		array( 'arbitration_statement', 'skrine_india_arbitration', 'Statement under the points', 'textarea', 'Shown larger, as a closing statement.' ),
		array( 'arbitration_close', 'skrine_india_arbitration', 'Closing paragraph', 'textarea', '' ),
		array( 'team_eyebrow', 'skrine_india_team', 'Small label', 'text', '' ),
		array( 'team_title', 'skrine_india_team', 'Heading', 'text', '' ),
		array( 'alerts_eyebrow', 'skrine_india_alerts', 'Small label', 'text', '' ),
		array( 'alerts_title', 'skrine_india_alerts', 'Heading', 'text', '' ),
		array( 'contact_eyebrow', 'skrine_india_contact', 'Small label', 'text', '' ),
		array( 'contact_title', 'skrine_india_contact', 'Heading', 'text', '' ),
	);
}

/* lists: [ key, section, label, help, item fields, title field ] */
function skrine_india_lists() {
	$icons = array(
		'fa-plane-departure' => 'Plane taking off',
		'fa-plane-arrival'   => 'Plane landing',
		'fa-briefcase'       => 'Briefcase',
		'fa-scale-balanced'  => 'Scales',
		'fa-building'        => 'Building',
		'fa-handshake'       => 'Handshake',
		'fa-landmark'        => 'Landmark',
		'fa-file-signature'  => 'Signed document',
		'fa-globe'           => 'Globe',
		'fa-users'           => 'People',
	);
	return array(
		array( 'who', 'skrine_india_overview', 'Cards', 'The cards under the opening paragraph.', array(
			'tag'   => array( 'Small tag, e.g. "Malaysia → India"', 'text' ),
			'icon'  => array( 'Icon', 'select', $icons ),
			'title' => array( 'Heading', 'text' ),
			'text'  => array( 'Text', 'textarea' ),
		), 'title' ),
		array( 'advice', 'skrine_india_advice', 'Cards', 'Each card: a heading and its list, one point per line.', array(
			'icon'  => array( 'Icon', 'select', $icons ),
			'title' => array( 'Heading', 'text' ),
			'items' => array( 'Points (one per line)', 'textarea' ),
		), 'title' ),
		array( 'points', 'skrine_india_arbitration', 'Points', 'Numbered automatically (01, 02 …).', array(
			'title' => array( 'Point', 'text' ),
		), 'title' ),
		array( 'team', 'skrine_india_team', 'Team members', 'The name must match the person in People, so the card links to their profile and uses their photo.', array(
			// 'name'  => array( 'Name (as in People)', 'text' ),
			'name'  => array( 'Lawyer (from People)', 'person' ),
			'role'  => array( 'Role', 'text' ),
			'photo' => array( 'Photo (leave empty to use the one in People)', 'image' ),
		), 'name' ),
		// array( 'alerts', 'skrine_india_alerts', 'Alerts', 'Date as YYYY-MM-DD. Order does not matter: the list is sorted newest first.', array(
		array( 'alerts', 'skrine_india_alerts', 'Legal Updates', 'Date as YYYY-MM-DD. Order does not matter: the list is sorted newest first.', array(
			'title' => array( 'Title', 'text' ),
			'date'  => array( 'Date (YYYY-MM-DD)', 'text' ),
			'link'  => array( 'Link', 'url' ),
			'image' => array( 'Picture (optional; empty: a photo picked from the topic)', 'image' ),   // 2.41.5
		), 'title' ),
	);
}

/* ---------- reading the values ---------- */
function skrine_india( $key ) {
	$d   = skrine_india_defaults();
	$def = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
	return (string) skrine_get_mod( 'skrine_india_' . $key, $def );
}

function skrine_india_list( $key ) {
	$d   = skrine_india_defaults();
	$raw = skrine_get_mod( 'skrine_india_' . $key, null );
	$v   = null === $raw ? ( isset( $d[ $key ] ) ? $d[ $key ] : array() ) : json_decode( (string) $raw, true );
	return is_array( $v ) ? array_values( array_filter( $v, 'is_array' ) ) : array();
}

function skrine_india_email_href() {
	$e = sanitize_email( skrine_india( 'email' ) );
	return $e ? 'mailto:' . $e : '#';
}

/* ---------- the shortcodes ---------- */
add_shortcode( 'skrine_india_text', function ( $atts ) {
	$k = isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '';
	foreach ( skrine_india_fields() as $f ) {
		if ( $f[0] === $k ) {
			// a paragraph keeps its line breaks
			return 'textarea' === $f[3] ? nl2br( esc_html( trim( skrine_india( $k ) ) ), false ) : esc_html( skrine_india( $k ) );
		}
	}
	return '';
} );

add_shortcode( 'skrine_india_stats', function () {
	$n = count( array_filter( skrine_india_list( 'team' ), function ( $m ) { return ! empty( $m['name'] ); } ) );
	return $n ? esc_html( $n . ' team ' . ( 1 === $n ? 'member' : 'members' ) ) : '';
} );

add_shortcode( 'skrine_india_contact_button', function () {
	return '<a class="btn btn--solid" href="' . esc_url( skrine_india_email_href() ) . '"><i class="fa-regular fa-envelope" aria-hidden="true"></i> ' . esc_html( skrine_india( 'contact_label' ) ) . '</a>';
} );

add_shortcode( 'skrine_india_contact_email', function () {
	$e = sanitize_email( skrine_india( 'email' ) );
	return $e ? '<a class="btn btn--light" href="' . esc_url( 'mailto:' . $e ) . '"><i class="fa-regular fa-envelope" aria-hidden="true"></i> ' . esc_html( $e ) . '</a>' : '';
} );

add_shortcode( 'skrine_india_who', function () {
	$out = '';
	foreach ( skrine_india_list( 'who' ) as $c ) {
		$c = $c + array( 'tag' => '', 'icon' => 'fa-briefcase', 'title' => '', 'text' => '' );
		if ( '' === trim( $c['title'] . $c['text'] ) ) {
			continue;
		}
		$out .= '<article class="pf-cred">'
			. ( '' !== trim( $c['tag'] ) ? '<span class="pf-cred-tag">' . esc_html( $c['tag'] ) . '</span>' : '' )
			. '<h3 class="pf-cred-title"><i class="fa-solid ' . esc_attr( sanitize_html_class( $c['icon'] ) ) . '" aria-hidden="true"></i>' . esc_html( $c['title'] ) . '</h3>'
			. skrine_china_paras( $c['text'] )
			. '</article>' . "\n";
	}
	return $out;
} );

add_shortcode( 'skrine_india_advice', function () {
	$out = '';
	foreach ( skrine_india_list( 'advice' ) as $c ) {
		$c = $c + array( 'icon' => 'fa-briefcase', 'title' => '', 'items' => '' );
		if ( '' === trim( $c['title'] . $c['items'] ) ) {
			continue;
		}
		$list = '';
		foreach ( skrine_lines( $c['items'] ) as $line ) {
			$list .= '<li>' . esc_html( $line ) . '</li>';
		}
		$out .= '<article class="pf-cred">'
			. '<h3 class="pf-cred-title"><i class="fa-solid ' . esc_attr( sanitize_html_class( $c['icon'] ) ) . '" aria-hidden="true"></i>' . esc_html( $c['title'] ) . '</h3>'
			. ( $list ? '<ul>' . $list . '</ul>' : '' )
			. '</article>' . "\n";
	}
	return $out;
} );

add_shortcode( 'skrine_india_points', function () {
	$out = '';
	$i   = 0;
	foreach ( skrine_india_list( 'points' ) as $p ) {
		if ( empty( $p['title'] ) || '' === trim( $p['title'] ) ) {
			continue;
		}
		$out .= '<li class="pf-matter"><span class="pf-matter-no">' . skrine_china_num( $i++ ) . '</span><p><strong>' . esc_html( $p['title'] ) . '</strong></p></li>';
	}
	return $out;
} );

add_shortcode( 'skrine_india_team', function () {
	$out = '';
	foreach ( skrine_india_list( 'team' ) as $m ) {
		$m = $m + array( 'name' => '', 'role' => '', 'photo' => '' );
		if ( '' !== trim( $m['name'] ) ) {
			$out .= skrine_desk_person_card( $m['name'], '', esc_html( $m['role'] ), $m['photo'] );
		}
	}
	return $out;
} );

add_shortcode( 'skrine_india_alerts', function () {
	$items = array_values( array_filter( skrine_india_list( 'alerts' ), function ( $r ) { return ! empty( $r['title'] ); } ) );
	usort( $items, function ( $a, $b ) {
		return strcmp( isset( $b['date'] ) ? $b['date'] : '', isset( $a['date'] ) ? $a['date'] : '' );
	} );
	$home = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$out  = '';
	foreach ( $items as $r ) {
		$r        = $r + array( 'date' => '', 'link' => '' );
		$url      = $r['link'] ? skrine_home_href( $r['link'] ) : home_url( '/alerts.html' );
		$host     = wp_parse_url( $url, PHP_URL_HOST );
		$external = $host && $host !== $home;
		$time     = strtotime( $r['date'] );
		// $out     .= '<li><a href="' . esc_url( $url ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . '>'
		$img      = isset( $r['image'] ) ? skrine_desk_img_url( $r['image'] ) : '';   // 2.41.5
		$out     .= '<li' . ( '' !== $img ? ' data-img="' . esc_url( $img ) . '"' : '' ) . '><a href="' . esc_url( $url ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . '>'
			. '<span class="dk-talk-date">' . esc_html( $time ? gmdate( 'd M Y', $time ) : $r['date'] ) . '</span>'
			. '<span class="dk-talk-title">' . esc_html( $r['title'] ) . '</span>'
			. ( $external ? '<i class="fa-solid fa-arrow-up-right-from-square" aria-label="opens in a new tab"></i>' : '<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>' )
			. '</a></li>' . "\n";
	}
	return $out;
} );

/* ---------- Appearance → Customize → India Desk ---------- */
function skrine_india_url() {
	$page = get_page_by_path( 'india-desk' );
	return $page ? get_permalink( $page ) : home_url( '/india-desk.html' );
}

add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/home-customizer-controls.php';
	$wp->add_panel( 'skrine_india', array(
		'title'       => 'India Desk',
		'priority'    => 23,
		'description' => 'The India Desk page. Changes show in the preview on the right; nothing is public until you press Publish.',
	) );
	$n = 0;
	foreach ( skrine_india_sections() as $id => $s ) {
		$wp->add_section( $id, array( 'title' => $s[0], 'description' => $s[1], 'panel' => 'skrine_india', 'priority' => 10 + $n++ ) );
	}
	$d = skrine_india_defaults();
	$p = 0;
	foreach ( skrine_india_fields() as $f ) {
		list( $key, $section, $label, $type, $help ) = $f;
		$id = 'skrine_india_' . $key;
		$wp->add_setting( $id, array(
			'default'           => isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '',
			'sanitize_callback' => 'textarea' === $type ? 'sanitize_textarea_field' : ( 'email' === $type ? 'sanitize_email' : 'sanitize_text_field' ),
		) );
		$wp->add_control( $id, array(
			'label'       => $label,
			'description' => $help,
			'section'     => $section,
			'type'        => $type,
			'priority'    => $p++,
		) );
	}
	foreach ( skrine_india_lists() as $l ) {
		list( $key, $section, $label, $help, $schema, $title_field ) = $l;
		$id = 'skrine_india_' . $key;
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

/* the Customizer shows the India Desk page while the India Desk panel is open */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_add_inline_script( 'customize-controls', '(function (api) {
  api.bind("ready", function () {
    api.panel("skrine_india", function (panel) {
      panel.expanded.bind(function (open) {
        var url = ' . wp_json_encode( skrine_india_url() ) . ';
        if (open && api.previewer.previewUrl() !== url) api.previewer.previewUrl.set(url);
      });
    });
  });
})(wp.customize);' );
}, 20 );

/* a direct way in: Skrine → India Desk, and a note on the India Desk page's edit screen */
function skrine_india_customize_link() {
	return admin_url( 'customize.php?autofocus[panel]=skrine_india&url=' . rawurlencode( skrine_india_url() ) );
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Edit the India Desk', 'India Desk', 'edit_theme_options', 'skrine-india', '__return_null' );
}, 18 );
add_action( 'admin_init', function () {
	// the redirect has to run before any output
	if ( isset( $_GET['page'] ) && 'skrine-india' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( skrine_india_customize_link() );
		exit;
	}
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	global $post;
	if ( ! $screen || 'post' !== $screen->base || ! $post || 'page' !== $post->post_type || 'india-desk' !== $post->post_name ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>The India Desk is edited in the Customizer, with a live preview:</strong> '
		. '<a class="button button-primary" href="' . esc_url( skrine_india_customize_link() ) . '">Edit the India Desk</a>.</p></div>';
} );
