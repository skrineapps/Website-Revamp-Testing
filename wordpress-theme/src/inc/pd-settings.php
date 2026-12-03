<?php
/**
 * Professional Development: edited in Appearance → Customize → Professional Development, with a live preview.
 *
 * The page's layout comes from the theme (content/professional-development.html, written by build.js from
 * professional-development.html via tools/pd-editable.js). Everything inside the page is editable except the
 * breadcrumb and the "01 / 04" chapter mark:
 *   [skrine_pd_text k="…"]       a heading, line or paragraph
 *   [skrine_pd_paras k="…"]      paragraphs (a blank line between them)
 *   [skrine_pd_img k="…"]        a photo (banner, pin, photo), with its focal point
 *   [skrine_pd_lead]             the committee head beside the photo (person, photo, two lines)
 *   [skrine_pd_pillars]          Three pillars: the list
 *   [skrine_pd_more]             Explore more: the cards
 *   [skrine_pd_join_buttons]     the two buttons in the "Join us" panel
 *   [skrine_life_list section="development"]   Recent talks, as plain links (inc/life.php; js/life.js draws the list)
 *
 * The talks themselves are Life at Skrine stories (wp-admin → Life at Skrine, section Professional Development):
 * each has its own page, write-up and featured image (inc/life.php).
 *
 * Headings keep the design's red italic word or brush stroke: put *stars* round the word(s). In paragraphs,
 * **two stars** make words bold. Starting values are the design's own (content/professional-development-defaults.json).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_pd_defaults() {
	static $d = null;
	if ( null === $d ) {
		$file = get_template_directory() . '/content/professional-development-defaults.json';
		$d    = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$d    = is_array( $d ) ? $d : array();
	}
	return $d;
}

/* ---------- what can be edited ---------- */
function skrine_pd_sections() {
	$stories = admin_url( 'edit.php?post_type=skrine_life&skrine_section=development' );
	$new     = admin_url( 'post-new.php?post_type=skrine_life&section=development' );
	return array(
		'skrine_pd_top'       => array( 'Top of the page', 'The title, the line under it, the banner photo and the pinned photo. The breadcrumb and "01 / 04" are part of the design.' ),
		'skrine_pd_programme' => array( 'Our programme', 'The photo with the committee head beside it, and the write-up.' ),
		'skrine_pd_pillars'   => array( 'Three pillars', '' ),
		'skrine_pd_talks'     => array( 'Recent talks', 'The heading above the talks. The talks themselves are in <a href="' . esc_url( $stories ) . '" target="_blank">Life at Skrine</a> (section "Professional Development"): <a href="' . esc_url( $new ) . '" target="_blank">add a talk</a>, or open one to edit its write-up and featured image. They are listed newest first, and the newest is featured at the top, unless a talk is ticked "Featured".' ),
		'skrine_pd_more'      => array( 'Explore more', 'The cards linking to the other Life at Skrine pages.' ),
		'skrine_pd_join'      => array( 'Join us panel', 'The panel at the foot of the page.' ),
	);
}

/* single fields: [ key, section, label, type, help ]
   types: text, textarea, em / brush (a heading: *word* in red italics / in the brush stroke), paras (paragraphs),
   link (label + link), person (chosen from People), image (a photo, with its focal point: skrine_pd_images()) */
function skrine_pd_fields() {
	$em    = 'Put *stars* round the word(s) shown in red italics, e.g. "Recent *talks*".';
	$brush = 'Put *stars* round the word(s) on the red brush stroke, e.g. "How we keep *growing*".';
	return array(
		array( 'title', 'skrine_pd_top', 'Title', 'text', '' ),
		array( 'intro', 'skrine_pd_top', 'Line under the title', 'textarea', '' ),
		array( 'banner', 'skrine_pd_top', 'Banner photo', 'image', 'The wide photo under the title (it has no text over it). Landscape, at least 2000 × 800 px, JPG under 500 KB. Empty: the design\'s photo.' ),
		array( 'pin', 'skrine_pd_top', 'Pinned photo', 'image', 'The small tilted photo on the banner\'s corner. At least 600 × 450 px (it is cropped to 4:3).' ),
		array( 'pin_caption', 'skrine_pd_top', 'Pinned photo: caption', 'text', 'The handwritten line under it.' ),
		array( 'photo', 'skrine_pd_programme', 'Photo', 'image', 'Beside the write-up (cropped to 4:3). At least 1200 × 900 px, JPG under 400 KB.' ),
		array( 'lead_name', 'skrine_pd_programme', 'Committee head', 'person', 'Chosen from People.' ),
		array( 'lead_label', 'skrine_pd_programme', 'Committee head: small label', 'text', 'e.g. "Heads the committee".' ),
		array( 'lead_line', 'skrine_pd_programme', 'Committee head: line under the name', 'text', '' ),
		array( 'lead', 'skrine_pd_programme', 'Committee head: photo', 'image', 'Leave empty to use their photo in People. Shown in a small circle.' ),
		array( 'programme_eyebrow', 'skrine_pd_programme', 'Small label', 'text', '' ),
		array( 'programme_title', 'skrine_pd_programme', 'Heading', 'em', $em ),
		array( 'programme_text', 'skrine_pd_programme', 'Write-up', 'paras', 'A blank line between paragraphs. Put **two stars** round words to make them bold.' ),
		array( 'pillars_eyebrow', 'skrine_pd_pillars', 'Small label', 'text', '' ),
		array( 'pillars_title', 'skrine_pd_pillars', 'Heading', 'brush', $brush ),
		array( 'talks_eyebrow', 'skrine_pd_talks', 'Small label', 'text', '' ),
		array( 'talks_title', 'skrine_pd_talks', 'Heading', 'em', $em ),
		array( 'more_eyebrow', 'skrine_pd_more', 'Small label', 'text', '' ),
		array( 'more_title', 'skrine_pd_more', 'Heading', 'em', $em ),
		array( 'join_eyebrow', 'skrine_pd_join', 'Small label', 'text', '' ),
		array( 'join_title', 'skrine_pd_join', 'Heading', 'brush', $brush ),
		array( 'join_text', 'skrine_pd_join', 'Text', 'textarea', '' ),
		array( 'join_btn1', 'skrine_pd_join', 'Red button', 'link', '' ),
		array( 'join_btn2', 'skrine_pd_join', 'Second button', 'link', '' ),
	);
}

/* the photos: how each is shown, and the shapes it is cropped to (for the focal-point previews) */
function skrine_pd_images() {
	return array(
		'banner' => array( 'class' => 'pa-banner-img', 'decorative' => true, 'lazy' => false, 'alt' => false,
			'shapes' => array( array( 1300, 360, 190, 'Banner, laptop' ), array( 358, 220, 80, 'Banner, phone' ) ) ),
		'pin'    => array( 'class' => '', 'decorative' => false, 'lazy' => false, 'alt' => false,
			'shapes' => array( array( 4, 3, 110, 'Pinned photo' ) ) ),
		'photo'  => array( 'class' => '', 'decorative' => false, 'lazy' => true, 'alt' => true,
			'shapes' => array( array( 4, 3, 150, 'Beside the write-up' ) ) ),
		'lead'   => array( 'class' => '', 'decorative' => false, 'lazy' => true, 'alt' => false,
			'shapes' => array( array( 1, 1, 60, 'In the circle' ) ) ),
	);
}

/* lists: [ key, section, label, help, item fields, title field ] */
function skrine_pd_lists() {
	return array(
		array( 'pillars', 'skrine_pd_pillars', 'Pillars', 'Three read best; up to four sit in one row on a laptop. Put **two stars** round words to make them bold.', array(
			'title' => array( 'Heading', 'text' ),
			'text'  => array( 'Text', 'textarea' ),
		), 'title' ),
		array( 'more', 'skrine_pd_more', 'Cards', 'Each card: a photo (cropped to 4:3, at least 800 × 600 px), the page name, the red line under it, and the page it opens. The cards tilt left and right by themselves.', array(
			'name'    => array( 'Page name', 'text' ),
			'caption' => array( 'Red line under it', 'text' ),
			'link'    => array( 'Link', 'url' ),
			'image'   => array( 'Photo', 'image' ),
			'focus'   => array( 'Photo position (click the part to keep in view)', 'focus', 'image', array( array( 4, 3, 120, 'On the card' ) ) ),
		), 'name' ),
	);
}

/* ---------- reading the values ---------- */
function skrine_pd( $key ) {
	$d   = skrine_pd_defaults();
	$def = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
	return get_theme_mod( 'skrine_pd_' . $key, $def );
}

function skrine_pd_list( $key ) {
	$d   = skrine_pd_defaults();
	$raw = get_theme_mod( 'skrine_pd_' . $key, null );
	$v   = null === $raw ? ( isset( $d[ $key ] ) ? $d[ $key ] : array() ) : json_decode( (string) $raw, true );
	return is_array( $v ) ? array_values( array_filter( $v, 'is_array' ) ) : array();
}

/* a button: the label and the link are saved separately; a part not yet changed keeps the design's value */
function skrine_pd_link( $key ) {
	$d   = skrine_pd_defaults();
	$def = isset( $d['texts'][ $key ] ) && is_array( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : array();
	$v   = get_theme_mod( 'skrine_pd_' . $key, array() );
	return ( is_array( $v ) ? $v : array() ) + $def + array( 'label' => '', 'url' => '' );
}

/* the design's photo for a spot (a theme path such as "images/careers/pd-ai.jpg") */
function skrine_pd_design_image( $k ) {
	$d = skrine_pd_defaults();
	return isset( $d['images'][ $k ] ) ? $d['images'][ $k ] + array( 'src' => '', 'alt' => '', 'focus' => '' ) : array( 'src' => '', 'alt' => '', 'focus' => '' );
}

/* a photo: [ address, alt text, focal point ] (an empty choice keeps the design's photo) */
function skrine_pd_image( $k ) {
	$d     = skrine_pd_design_image( $k );
	$src   = (string) get_theme_mod( 'skrine_pd_img_' . $k, '' );
	$alt   = (string) get_theme_mod( 'skrine_pd_alt_' . $k, $d['alt'] );
	$focus = (string) get_theme_mod( 'skrine_pd_focus_' . $k, $d['focus'] );
	return array( skrine_home_src( '' !== $src ? $src : $d['src'] ), $alt, preg_match( '/^\d{1,3}% \d{1,3}%$/', $focus ) ? $focus : '' );
}

/* the committee head's photo: the one chosen here, else their photo in People, else the design's */
function skrine_pd_lead_photo() {
	$chosen = (string) get_theme_mod( 'skrine_pd_img_lead', '' );
	if ( '' !== $chosen ) {
		return skrine_home_src( $chosen );
	}
	$name = (string) skrine_pd( 'lead_name' );
	$pid  = function_exists( 'skrine_china_person_id' ) ? skrine_china_person_id( $name ) : 0;
	$pic  = $pid ? skrine_thumb( $pid, 'medium' ) : '';
	if ( $pic ) {
		return $pic;
	}
	$d    = skrine_pd_defaults();
	$same = isset( $d['texts']['lead_name'] ) && skrine_person_slug( $d['texts']['lead_name'] ) === skrine_person_slug( $name );
	return $same ? skrine_home_src( skrine_pd_design_image( 'lead' )['src'] ) : '';
}

/* *word* → red italics (<em>) or the brush stroke; **words** → bold */
function skrine_pd_marks( $text, $style = 'em' ) {
	$h = esc_html( trim( (string) $text ) );
	$h = preg_replace( '/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $h );
	return preg_replace( '/\*(.+?)\*/su', 'brush' === $style ? '<span class="brush">$1</span>' : '<em>$1</em>', $h );
}

function skrine_pd_paras( $text ) {
	$out = '';
	foreach ( preg_split( '/\n\s*\n/', trim( str_replace( "\r", '', (string) $text ) ) ) as $p ) {
		if ( '' !== trim( $p ) ) {
			$out .= '<p>' . nl2br( skrine_pd_marks( $p ), false ) . '</p>' . "\n";
		}
	}
	return $out;
}

function skrine_pd_pos( $focus ) {
	return preg_match( '/^\d{1,3}% \d{1,3}%$/', (string) $focus ) ? ' style="object-position: ' . esc_attr( $focus ) . '"' : '';
}

/* ---------- the shortcodes ---------- */
add_shortcode( 'skrine_pd_text', function ( $atts ) {
	$k = isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '';
	foreach ( skrine_pd_fields() as $f ) {
		if ( $f[0] !== $k ) {
			continue;
		}
		switch ( $f[3] ) {
			case 'em':
			case 'brush':
				return skrine_pd_marks( skrine_pd( $k ), $f[3] );
			case 'textarea':
				return nl2br( esc_html( trim( (string) skrine_pd( $k ) ) ), false );
			default:
				return esc_html( (string) skrine_pd( $k ) );
		}
	}
	return '';
} );

add_shortcode( 'skrine_pd_paras', function ( $atts ) {
	return skrine_pd_paras( skrine_pd( isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '' ) );
} );

add_shortcode( 'skrine_pd_img', function ( $atts ) {
	$k    = isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '';
	$conf = skrine_pd_images();
	if ( ! isset( $conf[ $k ] ) ) {
		return '';
	}
	$c = $conf[ $k ];
	list( $src, $alt, $focus ) = skrine_pd_image( $k );
	if ( '' === $src ) {
		return '';
	}
	return '<img' . ( $c['class'] ? ' class="' . esc_attr( $c['class'] ) . '"' : '' )
		. ' src="' . esc_url( $src ) . '" alt="' . ( $c['decorative'] ? '' : esc_attr( $alt ) ) . '"'
		. ( $c['decorative'] ? ' aria-hidden="true"' : '' ) . ( $c['lazy'] ? ' loading="lazy"' : '' ) . skrine_pd_pos( $focus ) . '>';
} );

add_shortcode( 'skrine_pd_lead', function () {
	$name  = trim( (string) skrine_pd( 'lead_name' ) );
	$photo = skrine_pd_lead_photo();
	$focus = (string) get_theme_mod( 'skrine_pd_focus_lead', '' );
	return ( $photo ? '<img src="' . esc_url( $photo ) . '" alt="" loading="lazy"' . skrine_pd_pos( $focus ) . '>' : '' )
		. '<figcaption>'
		. ( '' !== trim( (string) skrine_pd( 'lead_label' ) ) ? '<small>' . esc_html( skrine_pd( 'lead_label' ) ) . '</small>' : '' )
		. ( '' !== $name ? '<strong>' . esc_html( $name ) . '</strong>' : '' )
		. esc_html( skrine_pd( 'lead_line' ) )
		. '</figcaption>';
} );

add_shortcode( 'skrine_pd_pillars', function () {
	$items = array_values( array_filter( skrine_pd_list( 'pillars' ), function ( $p ) {
		return '' !== trim( ( isset( $p['title'] ) ? $p['title'] : '' ) . ( isset( $p['text'] ) ? $p['text'] : '' ) );
	} ) );
	$n    = count( $items );
	$cols = $n >= 4 ? 4 : ( 3 === $n ? 3 : 0 ); // the design's column counts (two is its default)
	$out  = '<ol class="kit-list"' . ( $cols ? ' data-cols="' . $cols . '"' : '' ) . '>';
	foreach ( $items as $p ) {
		$p    = $p + array( 'title' => '', 'text' => '' );
		$out .= '<li class="reveal"><h3>' . esc_html( $p['title'] ) . '</h3>' . ( '' !== trim( $p['text'] ) ? '<p>' . skrine_pd_marks( $p['text'] ) . '</p>' : '' ) . '</li>';
	}
	return $out . '</ol>';
} );

add_shortcode( 'skrine_pd_more', function () {
	$tilt = array( '-4deg', '3deg', '4deg', '-3deg' ); // the design's tilts, in turn
	$out  = '';
	$i    = 0;
	foreach ( skrine_pd_list( 'more' ) as $c ) {
		$c = $c + array( 'name' => '', 'caption' => '', 'link' => '', 'image' => '', 'focus' => '' );
		if ( '' === trim( $c['name'] ) ) {
			continue;
		}
		$out .= '<a class="kit-polaroid life-more-card" href="' . esc_url( $c['link'] ? skrine_home_href( $c['link'] ) : '#' ) . '" style="--r:' . $tilt[ $i++ % count( $tilt ) ] . '">'
			. ( $c['image'] ? '<img src="' . esc_url( skrine_home_src( $c['image'] ) ) . '" alt="" loading="lazy"' . skrine_pd_pos( $c['focus'] ) . '>' : '' )
			. '<span class="life-more-name">' . esc_html( $c['name'] ) . '</span><figcaption>' . esc_html( $c['caption'] ) . '</figcaption></a>' . "\n";
	}
	return $out;
} );

add_shortcode( 'skrine_pd_join_buttons', function () {
	$out = '';
	foreach ( array( 'join_btn1' => 'btn btn--solid', 'join_btn2' => 'btn btn--ghost' ) as $k => $class ) {
		$l = skrine_pd_link( $k );
		if ( '' === trim( $l['label'] ) ) {
			continue;
		}
		$out .= '<a href="' . esc_url( $l['url'] ? skrine_home_href( $l['url'] ) : '#' ) . '" class="' . $class . '">' . esc_html( $l['label'] )
			. ( 'join_btn1' === $k ? ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>' : '' ) . '</a>' . "\n";
	}
	return $out;
} );

/* ---------- Appearance → Customize → Professional Development ---------- */
function skrine_pd_url() {
	$page = get_page_by_path( 'professional-development' );
	return $page ? get_permalink( $page ) : home_url( '/professional-development.html' );
}

function skrine_pd_clean_focus( $v ) {
	$v = trim( (string) $v );
	return preg_match( '/^\d{1,3}% \d{1,3}%$/', $v ) ? $v : '';
}

add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/home-customizer-controls.php';
	$wp->add_panel( 'skrine_pd', array(
		'title'       => 'Professional Development',
		'priority'    => 24,
		'description' => 'The Professional Development page. Changes show in the preview on the right; nothing is public until you press Publish. The talks are in wp-admin → Life at Skrine.',
	) );
	$n = 0;
	foreach ( skrine_pd_sections() as $id => $s ) {
		$wp->add_section( $id, array( 'title' => $s[0], 'description' => $s[1], 'panel' => 'skrine_pd', 'priority' => 10 + $n++ ) );
	}
	$d      = skrine_pd_defaults();
	$images = skrine_pd_images();
	$p      = 0;
	foreach ( skrine_pd_fields() as $f ) {
		list( $key, $section, $label, $type, $help ) = $f;
		$id = 'skrine_pd_' . $key;

		if ( 'image' === $type ) {
			// the photo (empty = the design's), its alt text where it has one, and its focal point
			$design = skrine_pd_design_image( $key );
			$wp->add_setting( 'skrine_pd_img_' . $key, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
			$wp->add_control( new WP_Customize_Image_Control( $wp, 'skrine_pd_img_' . $key, array( 'label' => $label, 'description' => $help, 'section' => $section, 'priority' => $p++ ) ) );
			if ( ! empty( $images[ $key ]['alt'] ) ) {
				$wp->add_setting( 'skrine_pd_alt_' . $key, array( 'default' => $design['alt'], 'sanitize_callback' => 'sanitize_text_field' ) );
				$wp->add_control( 'skrine_pd_alt_' . $key, array( 'label' => $label . ': description', 'description' => 'What the photo shows, for visitors who can\'t see it (screen readers) and for search engines.', 'section' => $section, 'type' => 'text', 'priority' => $p++ ) );
			}
			$fallback = 'lead' === $key ? skrine_pd_lead_photo() : skrine_home_src( $design['src'] );
			$wp->add_setting( 'skrine_pd_focus_' . $key, array( 'default' => $design['focus'], 'sanitize_callback' => 'skrine_pd_clean_focus' ) );
			$wp->add_control( new Skrine_Customize_Focus_Control( $wp, 'skrine_pd_focus_' . $key, array(
				'label'         => $label . ': position',
				'description'   => 'Click the part of the photo that must stay in view; the small previews show how it is cropped on the page.',
				'section'       => $section,
				'priority'      => $p++,
				'image_setting' => 'skrine_pd_img_' . $key,
				'fallback'      => $fallback,
				'shapes'        => isset( $images[ $key ]['shapes'] ) ? $images[ $key ]['shapes'] : array(),
			) ) );
			continue;
		}

		if ( 'link' === $type ) {
			$def = isset( $d['texts'][ $key ] ) && is_array( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : array();
			foreach ( array( 'label' => 'text', 'url' => 'url' ) as $part => $ptype ) {
				$wp->add_setting( $id . '[' . $part . ']', array(
					'default'           => isset( $def[ $part ] ) ? $def[ $part ] : '',
					'sanitize_callback' => 'url' === $ptype ? 'skrine_home_clean_url' : 'sanitize_text_field',
				) );
				$wp->add_control( $id . '[' . $part . ']', array(
					'label'       => $label . ( 'url' === $ptype ? ': link' : ': label' ),
					'description' => 'url' === $ptype ? 'A page of this site (e.g. careers.html#join) or a full address.' : 'Leave empty to hide the button.',
					'section'     => $section,
					'type'        => 'text',
					'priority'    => $p++,
				) );
			}
			continue;
		}

		$default = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
		if ( 'person' === $type ) {
			// a dropdown of everyone in People (no typing); a name saved before that isn't in People stays selectable
			$choices = array( '' => '(none)' );
			foreach ( skrine_people_list() as $person ) {
				$choices[ $person[0] ] = $person[0] . ( $person[1] ? ' (' . $person[1] . ')' : '' );
			}
			$cur = (string) skrine_pd( $key );
			if ( '' !== $cur && ! isset( $choices[ $cur ] ) ) {
				$choices[ $cur ] = $cur . ' (as saved)';
			}
			$wp->add_setting( $id, array(
				'default'           => $default,
				'sanitize_callback' => function ( $v ) use ( $choices ) {
					return isset( $choices[ $v ] ) ? sanitize_text_field( $v ) : '';
				},
			) );
			$wp->add_control( $id, array( 'label' => $label, 'description' => $help, 'section' => $section, 'type' => 'select', 'choices' => $choices, 'priority' => $p++ ) );
			continue;
		}

		$long = in_array( $type, array( 'textarea', 'paras' ), true );
		$wp->add_setting( $id, array(
			'default'           => $default,
			'sanitize_callback' => $long ? 'sanitize_textarea_field' : 'sanitize_text_field',
		) );
		$wp->add_control( $id, array(
			'label'       => $label,
			'description' => $help,
			'section'     => $section,
			'type'        => $long ? 'textarea' : 'text',
			'priority'    => $p++,
		) );
	}
	foreach ( skrine_pd_lists() as $l ) {
		list( $key, $section, $label, $help, $schema, $title_field ) = $l;
		$id = 'skrine_pd_' . $key;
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

/* the Customizer shows the Professional Development page while its panel is open */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_add_inline_script( 'customize-controls', '(function (api) {
  api.bind("ready", function () {
    api.panel("skrine_pd", function (panel) {
      panel.expanded.bind(function (open) {
        var url = ' . wp_json_encode( skrine_pd_url() ) . ';
        if (open && api.previewer.previewUrl() !== url) api.previewer.previewUrl.set(url);
      });
    });
  });
})(wp.customize);' );
}, 20 );

/* a direct way in: Skrine → Professional Development, and a note on the page's edit screen */
function skrine_pd_customize_link() {
	return admin_url( 'customize.php?autofocus[panel]=skrine_pd&url=' . rawurlencode( skrine_pd_url() ) );
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Edit Professional Development', 'Professional Development', 'edit_theme_options', 'skrine-pd', '__return_null' );
}, 19 );
add_action( 'admin_init', function () {
	// the redirect has to run before any output
	if ( isset( $_GET['page'] ) && 'skrine-pd' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( skrine_pd_customize_link() );
		exit;
	}
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	global $post;
	if ( ! $screen || 'post' !== $screen->base || ! $post || 'page' !== $post->post_type || 'professional-development' !== $post->post_name ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Professional Development is edited in the Customizer, with a live preview:</strong> '
		. '<a class="button button-primary" href="' . esc_url( skrine_pd_customize_link() ) . '">Edit Professional Development</a> '
		. 'The talks are in <a href="' . esc_url( admin_url( 'edit.php?post_type=skrine_life&skrine_section=development' ) ) . '">Life at Skrine</a>.</p></div>';
} );
