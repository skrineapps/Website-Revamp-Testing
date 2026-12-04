<?php
/**
 * The Life at Skrine pages (Professional Development, Skrine Dragons, …): each edited in its own panel of
 * Appearance → Customize, with a live preview: Professional Development, Skrine Dragons, Sports & Social, Social Responsibility, Skrine Awards. They share one layout, so one set of code serves them all;
 * skrine_life_pages() lists them.
 *
 * Each page's layout comes from the theme (content/<slug>.html, written by build.js from the design page via
 * tools/life-page-editable.js). Everything inside the page is editable except the breadcrumb, the "01 / 05"
 * chapter mark and a band that is a route of places (Skrine Dragons' "On the water"):
 *   [skrine_lp_text p="…" k="…"]   a heading, line or paragraph
 *   [skrine_lp_img p="…" k="…"]    a photo (banner, pin, photo), with its focal point
 *   [skrine_lp_lead p="…"]         the person beside the photo (Professional Development's committee head)
 *   [skrine_lp_stack p="…"]        the small photos under the photo, with captions (Skrine Dragons)
 *   [skrine_lp_body p="…"]         the write-up: an optional quote, then paragraphs
 *   [skrine_lp_pillars p="…"]      the band's list of points
 *   [skrine_lp_more p="…"]         Explore more: the cards
 *   [skrine_lp_join_buttons p="…"] the two buttons in the "Join us" panel
 *   [skrine_life_list section="…"] the stories, as plain links (inc/life.php; js/life.js draws the list)
 *
 * The stories (talks, race diary, …) are Life at Skrine stories (wp-admin → Life at Skrine): each has its own
 * page, write-up, featured image and gallery (inc/life.php).
 *
 * Headings keep the design's red italic word or brush stroke: put *stars* round the word(s). In paragraphs,
 * **two stars** make words bold. Starting values are the design's own (content/<slug>-defaults.json).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* the pages: short id => slug, the Life at Skrine section of its stories, Customizer panel, wording.
   'mod' is the start of its saved settings' names (Professional Development's are kept from before: skrine_pd_…) */
function skrine_life_pages() {
	return array(
		'pd' => array(
			'slug'     => 'professional-development',
			'section'  => 'development',
			'title'    => 'Professional Development',
			'mod'      => 'skrine_pd_',
			'panel'    => 'skrine_pd',
			'menu'     => 'skrine-pd',
			'priority' => 24,
			'stories'  => 'Recent talks',
			'story'    => 'talk',
			'feature'  => 'Our programme',
			'person'   => 'Committee head',
			'band'     => 'Three pillars',
		),
		'dr' => array(
			'slug'     => 'skrine-dragons',
			'section'  => 'dragons',
			'title'    => 'Skrine Dragons',
			'mod'      => 'skrine_dr_',
			'panel'    => 'skrine_dr',
			'menu'     => 'skrine-dr',
			'priority' => 26,
			'stories'  => 'Race diary',
			'story'    => 'story',
			'feature'  => 'Our crew',
			'person'   => '',
			'band'     => '',
		),
		'ss' => array(
			'slug'     => 'sports-social',
			'section'  => 'socials',
			'title'    => 'Sports & Social',
			'mod'      => 'skrine_ss_',
			'panel'    => 'skrine_ss',
			'menu'     => 'skrine-ss',
			'priority' => 27,
			'stories'  => 'Moments',
			'story'    => 'story',
			'feature'  => 'Work hard, play together',
			'person'   => '',
			'band'     => 'On the calendar',
		),
		'sr' => array(
			'slug'     => 'social-responsibility',
			'section'  => 'responsibility',
			'title'    => 'Social Responsibility',
			'mod'      => 'skrine_sr_',
			'panel'    => 'skrine_sr',
			'menu'     => 'skrine-sr',
			'priority' => 28,
			'stories'  => 'Giving back',
			'story'    => 'story',
			'feature'  => 'Skrine for the Greater Good',
			'person'   => '',
			'band'     => 'Our initiatives',
		),
		'aw' => array(
			'slug'     => 'skrine-awards',
			'section'  => 'awards',
			'title'    => 'Skrine Awards',
			'mod'      => 'skrine_aw_',
			'panel'    => 'skrine_aw',
			'menu'     => 'skrine-aw',
			'priority' => 29,
			'stories'  => 'Award days',
			'story'    => 'story',
			'feature'  => 'Recognition',
			'person'   => '',
			'band'     => 'How we say thank you',
		),
	);
}

function skrine_lp_page( $p ) {
	$pages = skrine_life_pages();
	return isset( $pages[ $p ] ) ? $pages[ $p ] + array( 'id' => $p ) : null;
}

function skrine_lp_defaults( $p ) {
	static $cache = array();
	if ( ! isset( $cache[ $p ] ) ) {
		$pg   = skrine_lp_page( $p );
		$file = $pg ? get_template_directory() . '/content/' . $pg['slug'] . '-defaults.json' : '';
		$d    = $file && file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$cache[ $p ] = is_array( $d ) ? $d : array();
	}
	return $cache[ $p ];
}

/* ---------- what can be edited ---------- */
function skrine_lp_sections( $p ) {
	$pg      = skrine_lp_page( $p );
	$d       = skrine_lp_defaults( $p );
	$m       = $pg['mod'];
	$stories = admin_url( 'edit.php?post_type=skrine_life&skrine_section=' . $pg['section'] );
	$new     = admin_url( 'post-new.php?post_type=skrine_life&section=' . $pg['section'] );
	$out     = array(
		$m . 'top'       => array( 'Top of the page', 'The title, the line under it, the banner photo and the pinned photo. The breadcrumb and the chapter number are part of the design.' ),
		$m . 'programme' => array( $pg['feature'], 'The photo' . ( $pg['person'] ? ' with the ' . strtolower( $pg['person'] ) . ' beside it' : ( ! empty( $d['stack'] ) ? ' and the small photos under it' : '' ) ) . ', and the write-up.' ),
	);
	if ( isset( $d['band'] ) && 'pillars' === $d['band'] ) {
		$out[ $m . 'pillars' ] = array( $pg['band'] ? $pg['band'] : 'The list', '' );
	}
	$out[ $m . 'talks' ] = array( $pg['stories'], 'The heading above the list. The list itself is in <a href="' . esc_url( $stories ) . '" target="_blank">Life at Skrine</a> (section "' . esc_html( $pg['title'] ) . '"): <a href="' . esc_url( $new ) . '" target="_blank">add a ' . $pg['story'] . '</a> (it is filed under ' . esc_html( $pg['title'] ) . ' already), or open one to edit its title, date, write-up, main photo and gallery. They are listed newest first, and the newest is featured at the top, unless one is ticked "Featured".' );
	$out[ $m . 'more' ]  = array( 'Explore more', 'The cards linking to the other Life at Skrine pages.' );
	$out[ $m . 'join' ]  = array( 'Join us panel', 'The panel at the foot of the page.' );
	return $out;
}

/* single fields: [ key, section, label, type, help ]
   types: text, textarea, em / brush (a heading: *word* in red italics / in the brush stroke), paras (paragraphs),
   link (label + link), person (chosen from People), image (a photo, with its focal point: skrine_lp_images()) */
function skrine_lp_fields( $p ) {
	$pg    = skrine_lp_page( $p );
	$d     = skrine_lp_defaults( $p );
	$m     = $pg['mod'];
	$em    = 'Put *stars* round the word(s) shown in red italics, e.g. "Recent *talks*".';
	$brush = 'Put *stars* round the word(s) on the red brush stroke, e.g. "How we keep *growing*".';
	$f     = array(
		array( 'title', $m . 'top', 'Title', 'text', '' ),
		array( 'intro', $m . 'top', 'Line under the title', 'textarea', '' ),
		array( 'banner', $m . 'top', 'Banner photo', 'image', 'The wide photo under the title (it has no text over it). Landscape, at least 2000 × 800 px, JPG under 500 KB. Empty: the design\'s photo.' ),
		array( 'pin', $m . 'top', 'Pinned photo', 'image', 'The small tilted photo on the banner\'s corner. At least 600 × 450 px (it is cropped to 4:3).' ),
		array( 'pin_caption', $m . 'top', 'Pinned photo: caption', 'text', 'The handwritten line under it.' ),
		array( 'photo', $m . 'programme', 'Photo', 'image', 'Beside the write-up (cropped to 4:3). At least 1200 × 900 px, JPG under 400 KB.' ),
	);
	if ( isset( $d['texts']['lead_name'] ) ) {
		$f[] = array( 'lead_name', $m . 'programme', $pg['person'], 'person', 'Chosen from People.' );
		$f[] = array( 'lead_label', $m . 'programme', $pg['person'] . ': small label', 'text', 'e.g. "Heads the committee".' );
		$f[] = array( 'lead_line', $m . 'programme', $pg['person'] . ': line under the name', 'text', '' );
		$f[] = array( 'lead', $m . 'programme', $pg['person'] . ': photo', 'image', 'Leave empty to use their photo in People. Shown in a small circle.' );
	}
	$f[] = array( 'programme_eyebrow', $m . 'programme', 'Small label', 'text', '' );
	$f[] = array( 'programme_title', $m . 'programme', 'Heading', 'em', $em );
	$f[] = array( 'programme_quote', $m . 'programme', 'Quote', 'text', 'Optional, in large type above the write-up. Include the quotation marks.' );
	$f[] = array( 'programme_text', $m . 'programme', 'Write-up', 'paras', 'A blank line between paragraphs. Put **two stars** round words to make them bold.' );
	if ( isset( $d['band'] ) && 'pillars' === $d['band'] ) {
		$f[] = array( 'pillars_eyebrow', $m . 'pillars', 'Small label', 'text', '' );
		$f[] = array( 'pillars_title', $m . 'pillars', 'Heading', 'brush', $brush );
	}
	$f[] = array( 'talks_eyebrow', $m . 'talks', 'Small label', 'text', '' );
	$f[] = array( 'talks_title', $m . 'talks', 'Heading', 'em', $em );
	$f[] = array( 'more_eyebrow', $m . 'more', 'Small label', 'text', '' );
	$f[] = array( 'more_title', $m . 'more', 'Heading', 'em', $em );
	$f[] = array( 'join_eyebrow', $m . 'join', 'Small label', 'text', '' );
	$f[] = array( 'join_title', $m . 'join', 'Heading', 'brush', $brush );
	$f[] = array( 'join_text', $m . 'join', 'Text', 'textarea', '' );
	$f[] = array( 'join_btn1', $m . 'join', 'Red button', 'link', '' );
	$f[] = array( 'join_btn2', $m . 'join', 'Second button', 'link', '' );
	return $f;
}

/* the photos: how each is shown, and the shapes it is cropped to (for the focal-point previews) */
function skrine_lp_images() {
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
function skrine_lp_lists( $p ) {
	$pg  = skrine_lp_page( $p );
	$d   = skrine_lp_defaults( $p );
	$m   = $pg['mod'];
	$out = array();
	if ( isset( $d['stack'] ) ) {
		$out[] = array( 'stack', $m . 'programme', 'Small photos under the photo', 'Each with its handwritten caption; three fit the design. Each at least 600 × 450 px (cropped to 4:3). They tilt by themselves.', array(
			'image'   => array( 'Photo', 'image' ),
			'caption' => array( 'Caption', 'text' ),
			'focus'   => array( 'Photo position (click the part to keep in view)', 'focus', 'image', array( array( 4, 3, 120, 'Small photo' ) ) ),
		), 'caption' );
	}
	if ( isset( $d['band'] ) && 'pillars' === $d['band'] ) {
		$out[] = array( 'pillars', $m . 'pillars', 'The list', 'Each: a heading and a short text (add, remove, reorder). Up to four sit in one row on a laptop; three read best as one row. Put **two stars** round words to make them bold.', array(
			'title' => array( 'Heading', 'text' ),
			'text'  => array( 'Text', 'textarea' ),
		), 'title' );
	}
	$out[] = array( 'more', $m . 'more', 'Cards', 'Each card: a photo (cropped to 4:3, at least 800 × 600 px), the page name, the red line under it, and the page it opens. The cards tilt left and right by themselves.', array(
		'name'    => array( 'Page name', 'text' ),
		'caption' => array( 'Red line under it', 'text' ),
		'link'    => array( 'Link', 'url' ),
		'image'   => array( 'Photo', 'image' ),
		'focus'   => array( 'Photo position (click the part to keep in view)', 'focus', 'image', array( array( 4, 3, 120, 'On the card' ) ) ),
	), 'name' );
	return $out;
}

/* ---------- reading the values ---------- */
function skrine_lp( $p, $key ) {
	$pg  = skrine_lp_page( $p );
	$d   = skrine_lp_defaults( $p );
	$def = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
	return $pg ? skrine_get_mod( $pg['mod'] . $key, $def ) : '';
}

function skrine_lp_list( $p, $key ) {
	$pg  = skrine_lp_page( $p );
	$d   = skrine_lp_defaults( $p );
	$raw = $pg ? skrine_get_mod( $pg['mod'] . $key, null ) : null;
	$v   = null === $raw ? ( isset( $d[ $key ] ) ? $d[ $key ] : array() ) : json_decode( (string) $raw, true );
	return is_array( $v ) ? array_values( array_filter( $v, 'is_array' ) ) : array();
}

/* a button: the label and the link are saved separately; a part not yet changed keeps the design's value */
function skrine_lp_link( $p, $key ) {
	$pg  = skrine_lp_page( $p );
	$d   = skrine_lp_defaults( $p );
	$def = isset( $d['texts'][ $key ] ) && is_array( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : array();
	$v   = $pg ? skrine_get_mod( $pg['mod'] . $key, array() ) : array();
	return ( is_array( $v ) ? $v : array() ) + $def + array( 'label' => '', 'url' => '' );
}

/* the design's photo for a spot (a theme path such as "images/careers/pd-ai.jpg") */
function skrine_lp_design_image( $p, $k ) {
	$d = skrine_lp_defaults( $p );
	$e = array( 'src' => '', 'alt' => '', 'focus' => '' );
	return isset( $d['images'][ $k ] ) ? $d['images'][ $k ] + $e : $e;
}

/* a photo: [ address, alt text, focal point ] (an empty choice keeps the design's photo) */
function skrine_lp_image( $p, $k ) {
	$m     = skrine_lp_page( $p )['mod'];
	$d     = skrine_lp_design_image( $p, $k );
	$src   = (string) skrine_get_mod( $m . 'img_' . $k, '' );
	$alt   = (string) skrine_get_mod( $m . 'alt_' . $k, $d['alt'] );
	$focus = (string) skrine_get_mod( $m . 'focus_' . $k, $d['focus'] );
	return array( skrine_home_src( '' !== $src ? $src : $d['src'] ), $alt, preg_match( '/^\d{1,3}% \d{1,3}%$/', $focus ) ? $focus : '' );
}

/* the person beside the photo: the photo chosen here, else theirs in People, else the design's */
function skrine_lp_lead_photo( $p ) {
	$m      = skrine_lp_page( $p )['mod'];
	$chosen = (string) skrine_get_mod( $m . 'img_lead', '' );
	if ( '' !== $chosen ) {
		return skrine_home_src( $chosen );
	}
	$name = (string) skrine_lp( $p, 'lead_name' );
	$pid  = function_exists( 'skrine_china_person_id' ) ? skrine_china_person_id( $name ) : 0;
	$pic  = $pid ? skrine_thumb( $pid, 'medium' ) : '';
	if ( $pic ) {
		return $pic;
	}
	$d    = skrine_lp_defaults( $p );
	$same = isset( $d['texts']['lead_name'] ) && skrine_person_slug( $d['texts']['lead_name'] ) === skrine_person_slug( $name );
	return $same ? skrine_home_src( skrine_lp_design_image( $p, 'lead' )['src'] ) : '';
}

/* *word* → red italics (<em>) or the brush stroke; **words** → bold (also used by inc/careers-settings.php) */
function skrine_lp_marks( $text, $style = 'em' ) {
	$h = esc_html( trim( (string) $text ) );
	$h = preg_replace( '/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $h );
	return preg_replace( '/\*(.+?)\*/su', 'brush' === $style ? '<span class="brush">$1</span>' : '<em>$1</em>', $h );
}

function skrine_lp_paras( $text ) {
	$out = '';
	foreach ( preg_split( '/\n\s*\n/', trim( str_replace( "\r", '', (string) $text ) ) ) as $para ) {
		if ( '' !== trim( $para ) ) {
			$out .= '<p>' . nl2br( skrine_lp_marks( $para ), false ) . '</p>' . "\n";
		}
	}
	return $out;
}

function skrine_lp_pos( $focus ) {
	return preg_match( '/^\d{1,3}% \d{1,3}%$/', (string) $focus ) ? ' style="object-position: ' . esc_attr( $focus ) . '"' : '';
}

function skrine_lp_clean_focus( $v ) {
	$v = trim( (string) $v );
	return preg_match( '/^\d{1,3}% \d{1,3}%$/', $v ) ? $v : '';
}

/* the page id from a shortcode's p="…" */
function skrine_lp_att( $atts ) {
	$p = isset( $atts['p'] ) ? sanitize_key( $atts['p'] ) : '';
	return skrine_lp_page( $p ) ? $p : '';
}

/* ---------- the shortcodes ---------- */
add_shortcode( 'skrine_lp_text', function ( $atts ) {
	$p = skrine_lp_att( $atts );
	$k = isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '';
	if ( ! $p ) {
		return '';
	}
	foreach ( skrine_lp_fields( $p ) as $f ) {
		if ( $f[0] !== $k ) {
			continue;
		}
		switch ( $f[3] ) {
			case 'em':
			case 'brush':
				return skrine_lp_marks( skrine_lp( $p, $k ), $f[3] );
			case 'textarea':
				return nl2br( esc_html( trim( (string) skrine_lp( $p, $k ) ) ), false );
			default:
				return esc_html( (string) skrine_lp( $p, $k ) );
		}
	}
	return '';
} );

add_shortcode( 'skrine_lp_body', function ( $atts ) {
	$p = skrine_lp_att( $atts );
	if ( ! $p ) {
		return '';
	}
	$quote = trim( (string) skrine_lp( $p, 'programme_quote' ) );
	return ( '' !== $quote ? '<blockquote class="life-quote">' . esc_html( $quote ) . '</blockquote>' . "\n" : '' )
		. skrine_lp_paras( skrine_lp( $p, 'programme_text' ) );
} );

add_shortcode( 'skrine_lp_img', function ( $atts ) {
	$p    = skrine_lp_att( $atts );
	$k    = isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '';
	$conf = skrine_lp_images();
	if ( ! $p || ! isset( $conf[ $k ] ) ) {
		return '';
	}
	$c = $conf[ $k ];
	list( $src, $alt, $focus ) = skrine_lp_image( $p, $k );
	if ( '' === $src ) {
		return '';
	}
	return '<img' . ( $c['class'] ? ' class="' . esc_attr( $c['class'] ) . '"' : '' )
		. ' src="' . esc_url( $src ) . '" alt="' . ( $c['decorative'] ? '' : esc_attr( $alt ) ) . '"'
		. ( $c['decorative'] ? ' aria-hidden="true"' : '' ) . ( $c['lazy'] ? ' loading="lazy"' : '' ) . skrine_lp_pos( $focus ) . '>';
} );

add_shortcode( 'skrine_lp_lead', function ( $atts ) {
	$p = skrine_lp_att( $atts );
	if ( ! $p ) {
		return '';
	}
	$name  = trim( (string) skrine_lp( $p, 'lead_name' ) );
	$photo = skrine_lp_lead_photo( $p );
	$focus = (string) skrine_get_mod( skrine_lp_page( $p )['mod'] . 'focus_lead', '' );
	return ( $photo ? '<img src="' . esc_url( $photo ) . '" alt="" loading="lazy"' . skrine_lp_pos( $focus ) . '>' : '' )
		. '<figcaption>'
		. ( '' !== trim( (string) skrine_lp( $p, 'lead_label' ) ) ? '<small>' . esc_html( skrine_lp( $p, 'lead_label' ) ) . '</small>' : '' )
		. ( '' !== $name ? '<strong>' . esc_html( $name ) . '</strong>' : '' )
		. esc_html( skrine_lp( $p, 'lead_line' ) )
		. '</figcaption>';
} );

add_shortcode( 'skrine_lp_stack', function ( $atts ) {
	$p   = skrine_lp_att( $atts );
	$out = '';
	foreach ( $p ? skrine_lp_list( $p, 'stack' ) : array() as $c ) {
		$c = $c + array( 'image' => '', 'caption' => '', 'focus' => '' );
		if ( '' === trim( $c['image'] ) ) {
			continue;
		}
		$out .= '<figure class="kit-polaroid"><img src="' . esc_url( skrine_home_src( $c['image'] ) ) . '" alt="" loading="lazy"' . skrine_lp_pos( $c['focus'] ) . '><figcaption>' . esc_html( $c['caption'] ) . '</figcaption></figure>';
	}
	return $out;
} );

add_shortcode( 'skrine_lp_pillars', function ( $atts ) {
	$p     = skrine_lp_att( $atts );
	$items = array_values( array_filter( $p ? skrine_lp_list( $p, 'pillars' ) : array(), function ( $x ) {
		return '' !== trim( ( isset( $x['title'] ) ? $x['title'] : '' ) . ( isset( $x['text'] ) ? $x['text'] : '' ) );
	} ) );
	$n    = count( $items );
	$cols = $n >= 4 ? 4 : ( 3 === $n ? 3 : 0 ); // the design's column counts (two is its default)
	$out  = '<ol class="kit-list"' . ( $cols ? ' data-cols="' . $cols . '"' : '' ) . '>';
	foreach ( $items as $x ) {
		$x    = $x + array( 'title' => '', 'text' => '' );
		$out .= '<li class="reveal"><h3>' . esc_html( $x['title'] ) . '</h3>' . ( '' !== trim( $x['text'] ) ? '<p>' . skrine_lp_marks( $x['text'] ) . '</p>' : '' ) . '</li>';
	}
	return $out . '</ol>';
} );

add_shortcode( 'skrine_lp_more', function ( $atts ) {
	$p = skrine_lp_att( $atts );
	if ( ! $p ) {
		return '';
	}
	$d    = skrine_lp_defaults( $p );
	$tilt = ! empty( $d['tilts'] ) ? $d['tilts'] : array( '-4deg', '3deg', '4deg', '-3deg' ); // the design's tilts, in turn
	$out  = '';
	$i    = 0;
	foreach ( skrine_lp_list( $p, 'more' ) as $c ) {
		$c = $c + array( 'name' => '', 'caption' => '', 'link' => '', 'image' => '', 'focus' => '' );
		if ( '' === trim( $c['name'] ) ) {
			continue;
		}
		$out .= '<a class="kit-polaroid life-more-card" href="' . esc_url( $c['link'] ? skrine_home_href( $c['link'] ) : '#' ) . '" style="--r:' . esc_attr( $tilt[ $i++ % count( $tilt ) ] ) . '">'
			. ( $c['image'] ? '<img src="' . esc_url( skrine_home_src( $c['image'] ) ) . '" alt="" loading="lazy"' . skrine_lp_pos( $c['focus'] ) . '>' : '' )
			. '<span class="life-more-name">' . esc_html( $c['name'] ) . '</span><figcaption>' . esc_html( $c['caption'] ) . '</figcaption></a>' . "\n";
	}
	return $out;
} );

add_shortcode( 'skrine_lp_join_buttons', function ( $atts ) {
	$p   = skrine_lp_att( $atts );
	$out = '';
	foreach ( $p ? array( 'join_btn1' => 'btn btn--solid', 'join_btn2' => 'btn btn--ghost' ) : array() as $k => $class ) {
		$l = skrine_lp_link( $p, $k );
		if ( '' === trim( $l['label'] ) ) {
			continue;
		}
		$out .= '<a href="' . esc_url( $l['url'] ? skrine_home_href( $l['url'] ) : '#' ) . '" class="' . $class . '">' . esc_html( $l['label'] )
			. ( 'join_btn1' === $k ? ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>' : '' ) . '</a>' . "\n";
	}
	return $out;
} );

/* ---------- Appearance → Customize → (each page) ---------- */
function skrine_lp_url( $p ) {
	$slug = skrine_lp_page( $p )['slug'];
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/' . $slug . '.html' );
}

function skrine_lp_customize_link( $p ) {
	return admin_url( 'customize.php?autofocus[panel]=' . skrine_lp_page( $p )['panel'] . '&url=' . rawurlencode( skrine_lp_url( $p ) ) );
}

function skrine_lp_customize( $wp, $p ) {
	$pg = skrine_lp_page( $p );
	$m  = $pg['mod'];
	$wp->add_panel( $pg['panel'], array(
		'title'       => $pg['title'],
		'priority'    => $pg['priority'],
		'description' => 'The ' . $pg['title'] . ' page. Changes show in the preview on the right; nothing is public until you press Publish. The ' . strtolower( $pg['stories'] ) . ' are in wp-admin → Life at Skrine.',
	) );
	$n = 0;
	foreach ( skrine_lp_sections( $p ) as $id => $s ) {
		$wp->add_section( $id, array( 'title' => $s[0], 'description' => $s[1], 'panel' => $pg['panel'], 'priority' => 10 + $n++ ) );
	}
	$d      = skrine_lp_defaults( $p );
	$images = skrine_lp_images();
	$lists  = array();
	foreach ( skrine_lp_lists( $p ) as $l ) {
		$lists[ $l[1] ][] = $l;
	}
	$prio     = 0;
	$add_list = function ( $l ) use ( $wp, $d, $m, &$prio ) {
		list( $key, $section, $label, $help, $schema, $title_field ) = $l;
		$wp->add_setting( $m . $key, array(
			'default'           => wp_json_encode( isset( $d[ $key ] ) ? $d[ $key ] : array() ),
			'sanitize_callback' => function ( $v ) use ( $schema ) {
				return skrine_home_clean_list( $v, $schema );
			},
		) );
		$wp->add_control( new Skrine_Customize_List_Control( $wp, $m . $key, array(
			'label'       => $label,
			'description' => $help,
			'section'     => $section,
			'priority'    => $prio++,
			'schema'      => $schema,
			'title_field' => $title_field,
		) ) );
	};

	foreach ( skrine_lp_fields( $p ) as $f ) {
		list( $key, $section, $label, $type, $help ) = $f;
		$id = $m . $key;
		// the small photos sit just under the photo's controls; other lists at the end of their section
		if ( 'programme_eyebrow' === $key && isset( $lists[ $section ] ) ) {
			foreach ( $lists[ $section ] as $l ) {
				$add_list( $l );
			}
			unset( $lists[ $section ] );
		}

		if ( 'image' === $type ) {
			// the photo (empty = the design's), its alt text where it has one, and its focal point
			$design = skrine_lp_design_image( $p, $key );
			$wp->add_setting( $m . 'img_' . $key, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
			$wp->add_control( new WP_Customize_Image_Control( $wp, $m . 'img_' . $key, array( 'label' => $label, 'description' => $help, 'section' => $section, 'priority' => $prio++ ) ) );
			if ( ! empty( $images[ $key ]['alt'] ) ) {
				$wp->add_setting( $m . 'alt_' . $key, array( 'default' => $design['alt'], 'sanitize_callback' => 'sanitize_text_field' ) );
				$wp->add_control( $m . 'alt_' . $key, array( 'label' => $label . ': description', 'description' => 'What the photo shows, for visitors who can\'t see it (screen readers) and for search engines.', 'section' => $section, 'type' => 'text', 'priority' => $prio++ ) );
			}
			$fallback = 'lead' === $key ? skrine_lp_lead_photo( $p ) : skrine_home_src( $design['src'] );
			$wp->add_setting( $m . 'focus_' . $key, array( 'default' => $design['focus'], 'sanitize_callback' => 'skrine_lp_clean_focus' ) );
			$wp->add_control( new Skrine_Customize_Focus_Control( $wp, $m . 'focus_' . $key, array(
				'label'         => $label . ': position',
				'description'   => 'Click the part of the photo that must stay in view; the small previews show how it is cropped on the page.',
				'section'       => $section,
				'priority'      => $prio++,
				'image_setting' => $m . 'img_' . $key,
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
					'priority'    => $prio++,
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
			$cur = (string) skrine_lp( $p, $key );
			if ( '' !== $cur && ! isset( $choices[ $cur ] ) ) {
				$choices[ $cur ] = $cur . ' (as saved)';
			}
			$wp->add_setting( $id, array(
				'default'           => $default,
				'sanitize_callback' => function ( $v ) use ( $choices ) {
					return isset( $choices[ $v ] ) ? sanitize_text_field( $v ) : '';
				},
			) );
			$wp->add_control( $id, array( 'label' => $label, 'description' => $help, 'section' => $section, 'type' => 'select', 'choices' => $choices, 'priority' => $prio++ ) );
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
			'priority'    => $prio++,
		) );
	}
	foreach ( $lists as $rest ) {
		foreach ( $rest as $l ) {
			$add_list( $l );
		}
	}
}

add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/home-customizer-controls.php';
	foreach ( array_keys( skrine_life_pages() ) as $p ) {
		skrine_lp_customize( $wp, $p );
	}
} );

/* the Customizer shows the page while its panel is open */
add_action( 'customize_controls_enqueue_scripts', function () {
	$urls = array();
	foreach ( array_keys( skrine_life_pages() ) as $p ) {
		$urls[ skrine_lp_page( $p )['panel'] ] = skrine_lp_url( $p );
	}
	wp_add_inline_script( 'customize-controls', '(function (api, urls) {
  api.bind("ready", function () {
    Object.keys(urls).forEach(function (id) {
      api.panel(id, function (panel) {
        panel.expanded.bind(function (open) {
          if (open && api.previewer.previewUrl() !== urls[id]) api.previewer.previewUrl.set(urls[id]);
        });
      });
    });
  });
})(wp.customize, ' . wp_json_encode( $urls ) . ');' );
}, 20 );

/* a direct way in: Skrine → (page), and a note on the page's edit screen */
add_action( 'admin_menu', function () {
	foreach ( skrine_life_pages() as $pg ) {
		add_submenu_page( 'skrine', 'Edit ' . $pg['title'], $pg['title'], 'edit_theme_options', $pg['menu'], '__return_null' );
	}
}, 19 );
add_action( 'admin_init', function () {
	// the redirect has to run before any output
	if ( ! isset( $_GET['page'] ) || ! current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	foreach ( skrine_life_pages() as $p => $pg ) {
		if ( $pg['menu'] === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( skrine_lp_customize_link( $p ) );
			exit;
		}
	}
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	global $post;
	if ( ! $screen || 'post' !== $screen->base || ! $post || 'page' !== $post->post_type ) {
		return;
	}
	foreach ( skrine_life_pages() as $p => $pg ) {
		if ( $pg['slug'] !== $post->post_name ) {
			continue;
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html( $pg['title'] ) . ' is edited in the Customizer, with a live preview:</strong> '
			. '<a class="button button-primary" href="' . esc_url( skrine_lp_customize_link( $p ) ) . '">Edit ' . esc_html( $pg['title'] ) . '</a> '
			. 'The ' . esc_html( strtolower( $pg['stories'] ) ) . ' are in <a href="' . esc_url( admin_url( 'edit.php?post_type=skrine_life&skrine_section=' . $pg['section'] ) ) . '">Life at Skrine</a>.</p></div>';
	}
} );
