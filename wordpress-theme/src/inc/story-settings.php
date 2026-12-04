<?php
/**
 * Our Story: the "Our values" section, edited in Appearance → Customize → Our Story, with a live preview.
 *
 * The rest of the page is the design's (content/our-story.html, written by build.js from
 * our-story.html) and is not edited. Each editable spot in the values section is a shortcode:
 *   [skrine_story_text k="…"]   the section heading, and each value's name, opening line,
 *                               write-up and "What it means for you" line
 *
 * Starting values are the design's own (content/our-story-defaults.json, written by build.js),
 * so a new site looks exactly like our-story.html until something is changed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the design's own values ---------- */
function skrine_story_defaults() {
	static $d = null;
	if ( null === $d ) {
		$file = get_template_directory() . '/content/our-story-defaults.json';
		$d    = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$d    = is_array( $d ) ? $d : array();
	}
	return $d;
}

/* ---------- what can be edited: [ key, section, label, type, help ] ---------- */
function skrine_story_sections() {
	$s = array(
		'skrine_story_values' => array( 'Our values: heading', 'The heading above the three value boxes.' ),
	);
	$names = array( 1 => 'Wisdom', 2 => 'Fortitude', 3 => 'Ingenuity' );
	foreach ( $names as $n => $name ) {
		$s[ 'skrine_story_value_' . $n ] = array( 'Value ' . $n . ' (' . $name . ')', 'The ' . ( 1 === $n ? 'first' : ( 2 === $n ? 'second' : 'third' ) ) . ' box. Its number (0' . $n . ') is part of the design.' );
	}
	return $s;
}

function skrine_story_fields() {
	$f = array(
		array( 'values_eyebrow', 'skrine_story_values', 'Small label', 'text', 'e.g. "Our values".' ),
		array( 'values_title', 'skrine_story_values', 'Heading', 'text', '' ),
		array( 'values_line', 'skrine_story_values', 'Line under the heading', 'textarea', '' ),
	);
	for ( $n = 1; $n <= 3; $n++ ) {
		$sec = 'skrine_story_value_' . $n;
		$f[] = array( 'v' . $n . '_word', $sec, 'Value', 'text', 'The large word, e.g. "Wisdom".' );
		$f[] = array( 'v' . $n . '_lead', $sec, 'Opening line', 'text', 'The line in bold under the word.' );
		$f[] = array( 'v' . $n . '_body', $sec, 'Write-up', 'textarea', 'The paragraph. Keep it to about 60 words so the three boxes stay even.' );
		$f[] = array( 'v' . $n . '_promise', $sec, '"What it means for you"', 'text', 'The line at the foot of the box. The small "What it means for you" label above it is part of the design.' );
	}
	return $f;
}

/* ---------- reading the values ---------- */
function skrine_story( $key ) {
	$d   = skrine_story_defaults();
	$def = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
	return skrine_get_mod( 'skrine_story_' . $key, $def );
}

/* the Our Story page's address (the Customizer preview opens it) */
function skrine_story_url() {
	$page = get_page_by_path( 'our-story' );
	return $page ? get_permalink( $page ) : home_url( '/our-story/' );
}

/* ---------- the shortcode the values section is built from ---------- */
add_shortcode( 'skrine_story_text', function ( $atts ) {
	$k = isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '';
	foreach ( skrine_story_fields() as $f ) {
		if ( $f[0] === $k ) {
			return esc_html( skrine_story( $k ) );
		}
	}
	return '';
} );

/* ---------- Appearance → Customize → Our Story ---------- */
add_action( 'customize_register', function ( $wp ) {
	$wp->add_panel( 'skrine_story', array(
		'title'       => 'Our Story',
		'priority'    => 21,
		'description' => 'The "Our values" section of the Our Story page. The rest of the page is part of the design. Changes show in the preview on the right; nothing is public until you press Publish.',
	) );
	$n = 0;
	foreach ( skrine_story_sections() as $id => $s ) {
		$wp->add_section( $id, array( 'title' => $s[0], 'description' => $s[1], 'panel' => 'skrine_story', 'priority' => 10 + $n++ ) );
	}
	$d = skrine_story_defaults();
	$p = 0;
	foreach ( skrine_story_fields() as $f ) {
		list( $key, $section, $label, $type, $help ) = $f;
		$id = 'skrine_story_' . $key;
		$wp->add_setting( $id, array(
			'default'           => isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '',
			'sanitize_callback' => 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field',
		) );
		$wp->add_control( $id, array(
			'label'       => $label,
			'description' => $help,
			'section'     => $section,
			'type'        => $type,
			'priority'    => $p++,
		) );
	}
} );

/* the Customizer shows the Our Story page while the Our Story panel is open */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_add_inline_script( 'customize-controls', '(function (api) {
  api.bind("ready", function () {
    api.panel("skrine_story", function (panel) {
      panel.expanded.bind(function (open) {
        var url = ' . wp_json_encode( skrine_story_url() ) . ';
        if (open && api.previewer.previewUrl() !== url) api.previewer.previewUrl.set(url);
      });
    });
  });
})(wp.customize);' );
}, 20 );

/* a direct way in: Skrine → Our Story, and a note on the Our Story page's edit screen */
function skrine_story_customize_link() {
	return admin_url( 'customize.php?autofocus[panel]=skrine_story&url=' . rawurlencode( skrine_story_url() ) );
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Edit Our Story', 'Our Story', 'edit_theme_options', 'skrine-story', '__return_null' );
}, 16 );
add_action( 'admin_init', function () {
	// the redirect has to run before any output
	if ( isset( $_GET['page'] ) && 'skrine-story' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( skrine_story_customize_link() );
		exit;
	}
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	global $post;
	if ( ! $screen || 'post' !== $screen->base || ! $post || 'page' !== $post->post_type || 'our-story' !== $post->post_name ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Our Story\'s values are edited in the Customizer, with a live preview:</strong> '
		. '<a class="button button-primary" href="' . esc_url( skrine_story_customize_link() ) . '">Edit Our values</a>. '
		. 'The rest of the page is part of the design.</p></div>';
} );
