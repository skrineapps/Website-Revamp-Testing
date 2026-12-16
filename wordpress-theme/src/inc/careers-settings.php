<?php
/**
 * Careers: edited in Appearance → Customize → Careers, with a live preview.
 *
 * The page's layout comes from the theme (content/careers.html, written by build.js from careers.html via
 * tools/careers-editable.js). Every heading, paragraph, button and photo is editable:
 *   [skrine_cr_text k="…"]          a heading or line
 *   [skrine_cr_buttons k="hero|panel"]  the two buttons at the top / in the panel at the foot
 *   [skrine_cr_fan]                 the four photos at the top, with captions
 *   [skrine_cr_values]              How we look after our people: the list
 *   [skrine_cr_marquee]             the carousel of photos, with captions
 *   [skrine_cr_life]                the five Life at Skrine chapters (bar, photos, write-ups, recent moments)
 *   [skrine_cr_routes]              Join us: Lawyer, Pupil, Attachment, Office Support
 *
 * Each chapter's "Recent moments" are the three newest Life at Skrine stories of its section (wp-admin →
 * Life at Skrine, inc/life.php). The "Open roles" are the Jobs (wp-admin → Jobs, inc/jobs.php): a new job
 * shows at the top of its list; tick "Hide from the website" on a job to take it down without deleting it.
 *
 * Headings keep the design's red italic word or brush stroke: put *stars* round the word(s). In paragraphs
 * and lists, **two stars** make words bold. Starting values are the design's own (content/careers-defaults.json).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_cr_defaults() {
	static $d = null;
	if ( null === $d ) {
		$file = get_template_directory() . '/content/careers-defaults.json';
		$d    = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$d    = is_array( $d ) ? $d : array();
	}
	return $d;
}

/* the chapters: number, layout (fixed by the design) and the Life at Skrine section their moments come from */
function skrine_cr_chapters() {
	return array(
		// 'development' => array( 'num' => '01', 'flip' => false, 'grey' => false, 'extra' => 'lead', 'name' => 'Professional Development' ),
		// 2.30.0: the committee head's card gave way to three small photos, as in the other chapters
		'development' => array( 'num' => '01', 'flip' => false, 'grey' => false, 'extra' => 'stack', 'name' => 'Professional Development' ),
		'dragons'     => array( 'num' => '02', 'flip' => true, 'grey' => false, 'extra' => 'stack', 'name' => 'Skrine Dragons' ),
		'socials'     => array( 'num' => '03', 'flip' => false, 'grey' => true, 'extra' => 'stack', 'name' => 'Sports & Social' ),
		'responsibility' => array( 'num' => '04', 'flip' => true, 'grey' => false, 'extra' => 'stack', 'name' => 'Social Responsibility' ),
		// 'awards'      => array( 'num' => '05', 'flip' => false, 'grey' => true, 'extra' => 'service', 'name' => 'Skrine Awards' ),
		// 2.30.0: three small photos, then the long-service years
		'awards'      => array( 'num' => '05', 'flip' => false, 'grey' => true, 'extra' => 'service', 'stack' => true, 'name' => 'Skrine Awards' ),
	);
}

/* the four ways in under "Join us": what their list on the right is */
function skrine_cr_routes() {
	return array(
		'lawyer'     => array( 'list' => 'jobs', 'group' => 'Lawyer', 'class' => '' ),
		'pupil'      => array( 'list' => 'dash', 'group' => '', 'class' => ' cr-route--pupil' ),
		'attachment' => array( 'list' => 'plain', 'group' => '', 'class' => '' ),
		'support'    => array( 'list' => 'jobs', 'group' => 'Office Support', 'class' => '' ),
	);
}

/* ---------- what can be edited ---------- */
function skrine_cr_sections() {
	$jobs = admin_url( 'edit.php?post_type=skrine_job' );
	$out  = array(
		'skrine_cr_top'     => array( 'Top of the page', 'The heading, the write-up about Life at Skrine, the button(s) and the four photos beside them. Leave the second button\'s text empty to leave it out.' ),
		'skrine_cr_values'  => array( 'How we look after our people', '' ),
		'skrine_cr_marquee' => array( 'Photo carousel', 'The strip of photos that slides across the page.' ),
	);
	foreach ( skrine_cr_chapters() as $k => $c ) {
		$stories = admin_url( 'edit.php?post_type=skrine_life&skrine_section=' . $k );
		$new     = admin_url( 'post-new.php?post_type=skrine_life&section=' . $k );
		$out[ 'skrine_cr_ch_' . $k ] = array( $c['num'] . ' ' . $c['name'],
			'The chapter\'s photos and write-up. Its recent moments are the three newest stories in <a href="' . esc_url( $stories ) . '" target="_blank">Life at Skrine</a> (section "' . esc_html( $c['name'] ) . '"): <a href="' . esc_url( $new ) . '" target="_blank">add one</a>, or tick "Hide from the list" on a story to leave it out.' );
	}
	$out['skrine_cr_join']  = array( 'Join us', 'The heading and the four ways in. The "Open roles" under Lawyer and Office Support are the <a href="' . esc_url( $jobs ) . '" target="_blank">Jobs</a>: a new job shows at the top of its list. Each job has two switches (also in the Jobs list): Applications Open / Closed (closed roles stay listed, marked "Applications closed"), and On the website Shown / Hidden.' );
	$out['skrine_cr_panel'] = array( 'Join us panel', 'The panel at the foot of the page.' );
	return $out;
}

/* single fields: [ key, section, label, type, help ]
   types: text, textarea, em / brush (a heading with *marks*), paras (paragraphs), lines (one per line),
   link (label + link), person (chosen from People), image (a photo with its focal point: skrine_cr_images()) */
function skrine_cr_fields() {
	$em    = 'Put *stars* round the word(s) shown in red italics, e.g. "Skrine *Dragons*".';
	$brush = 'Put *stars* round the word(s) on the red brush stroke, e.g. "Life at *Skrine*".';
	$bold  = ' Put **two stars** round words to make them bold.';
	$f     = array(
		array( 'hero_eyebrow', 'skrine_cr_top', 'Small label', 'text', '' ),
		array( 'hero_title', 'skrine_cr_top', 'Heading', 'brush', $brush ),
		array( 'hero_lead', 'skrine_cr_top', 'Write-up', 'textarea', 'The description of Life at Skrine under the heading.' ),
		array( 'hero_motto', 'skrine_cr_top', 'Line in italics', 'text', 'Leave empty to leave it out.' ),
		array( 'hero_btn1', 'skrine_cr_top', 'Red button', 'link', '' ),
		array( 'hero_btn2', 'skrine_cr_top', 'Second button', 'link', '' ),
		array( 'values_eyebrow', 'skrine_cr_values', 'Small label', 'text', '' ),
		array( 'values_title', 'skrine_cr_values', 'Heading', 'brush', $brush ),
	);
	foreach ( skrine_cr_chapters() as $k => $c ) {
		$s   = 'skrine_cr_ch_' . $k;
		$f[] = array( $k . '_nav', $s, 'Name in the chapter bar', 'text', 'The bar that stays at the top while scrolling through the chapters.' );
		$f[] = array( $k . '_photo', $s, 'Large photo', 'image', 'Cropped to 4:3 on a laptop. At least 1200 × 900 px, JPG under 400 KB. Empty: the design\'s photo.' );
		if ( 'lead' === $c['extra'] ) {
			$f[] = array( $k . '_lead_name', $s, 'Person beside the photo', 'person', 'Chosen from People.' );
			$f[] = array( $k . '_lead_line', $s, 'Person: line under the name', 'text', '' );
			$f[] = array( $k . '_lead', $s, 'Person: photo', 'image', 'Leave empty to use their photo in People. Shown in a small circle.' );
		}
		if ( 'service' === $c['extra'] ) {
			$f[] = array( $k . '_service', $s, 'Long-service years', 'lines', 'One per line, e.g. "5" or "30+"; each shows as a badge with "yrs".' );
		}
		$f[] = array( $k . '_wm', $s, 'Large faint word behind', 'text', 'The watermark word behind the chapter. Leave empty to leave it out.' );
		$f[] = array( $k . '_num', $s, 'Small label after the number', 'text', '' );
		$f[] = array( $k . '_title', $s, 'Heading', 'em', $em );
		$f[] = array( $k . '_quote', $s, 'Quote', 'text', 'Optional, in large type above the write-up. Include the quotation marks.' );
		$f[] = array( $k . '_text', $s, 'Write-up', 'paras', 'A blank line between paragraphs.' . $bold );
		$f[] = array( $k . '_tags', $s, 'Row of tags', 'lines', 'Optional. One per line.' );
		$f[] = array( $k . '_bullets', $s, 'List', 'lines', 'Optional. One point per line.' . $bold );
		$f[] = array( $k . '_after', $s, 'Write-up after the list', 'paras', 'Optional.' . $bold );
		$f[] = array( $k . '_moments', $s, 'Heading above the recent moments', 'text', '' );
		$f[] = array( $k . '_cta', $s, 'Button', 'link', 'Leave the link empty to open the newest story of this chapter.' );
	}
	$f[] = array( 'join_eyebrow', 'skrine_cr_join', 'Small label', 'text', '' );
	$f[] = array( 'join_title', 'skrine_cr_join', 'Heading', 'brush', $brush );
	$f[] = array( 'join_lead', 'skrine_cr_join', 'Write-up', 'textarea', '' );
	foreach ( skrine_cr_routes() as $k => $r ) {
		$d    = skrine_cr_defaults();
		$name = isset( $d['texts'][ $k . '_name' ] ) ? $d['texts'][ $k . '_name' ] : $k;
		$f[]  = array( $k . '_name', 'skrine_cr_join', $name . ': name', 'text', '' );
		$f[]  = array( $k . '_tag', 'skrine_cr_join', $name . ': tag above the name', 'text', 'Optional, on a red brush stroke.' );
		$f[]  = array( $k . '_text', 'skrine_cr_join', $name . ': text', 'textarea', '' );
		$f[]  = array( $k . '_note', 'skrine_cr_join', $name . ': small note', 'textarea', 'Optional, in small grey type.' );
		$f[]  = array( $k . '_btn', 'skrine_cr_join', $name . ': button', 'link', '' );
		$f[]  = array( $k . '_label', 'skrine_cr_join', $name . ': label above the list', 'text', '' );
		if ( 'jobs' !== $r['list'] ) {
			$f[] = array( $k . '_items', 'skrine_cr_join', $name . ': list', 'lines', 'One per line.' );
		}
	}
	$f[] = array( 'panel_eyebrow', 'skrine_cr_panel', 'Small label', 'text', '' );
	$f[] = array( 'panel_title', 'skrine_cr_panel', 'Heading', 'brush', $brush );
	$f[] = array( 'panel_text', 'skrine_cr_panel', 'Text', 'textarea', '' );
	$f[] = array( 'panel_btn1', 'skrine_cr_panel', 'Red button', 'link', '' );
	$f[] = array( 'panel_btn2', 'skrine_cr_panel', 'Second button', 'link', 'A LinkedIn address gets the LinkedIn logo; an address on another site opens in a new tab.' );
	return $f;
}

/* the photos: alt text or not, and the shapes they are cropped to (for the focal-point previews) */
function skrine_cr_images() {
	$out = array();
	foreach ( array_keys( skrine_cr_chapters() ) as $k ) {
		$out[ $k . '_photo' ] = array( 'alt' => true, 'shapes' => array( array( 4, 3, 150, 'Laptop' ), array( 16, 10, 150, 'Phone' ) ) );
		$out[ $k . '_lead' ]  = array( 'alt' => false, 'shapes' => array( array( 1, 1, 60, 'In the circle' ) ) );
	}
	return $out;
}

/* lists: [ key, section, label, help, item fields, title field ] */
function skrine_cr_lists() {
	$photo = function ( $what, $shape ) {
		return array(
			'image'   => array( 'Photo', 'image' ),
			'caption' => array( 'Caption', 'text' ),
			'focus'   => array( 'Photo position (click the part to keep in view)', 'focus', 'image', array( $shape ) ),
		);
	};
	$out = array(
		array( 'fan', 'skrine_cr_top', 'The four photos', 'The tilted photos beside the heading, each with its handwritten caption. Only the first four are shown. Each at least 800 × 600 px (cropped to 4:3).', $photo( 'fan', array( 4, 3, 120, 'In the frame' ) ), 'caption' ),
		array( 'values', 'skrine_cr_values', 'The list', 'Six fit the design (two rows of three).', array(
			'title' => array( 'Heading', 'text' ),
			'text'  => array( 'Text', 'textarea' ),
		), 'title' ),
		array( 'marquee', 'skrine_cr_marquee', 'Photos', 'As many as you like; the strip loops by itself, so it never runs out. Each at least 600 × 450 px (cropped to 4:3).', $photo( 'marquee', array( 4, 3, 120, 'In the strip' ) ), 'caption' ),
	);
	foreach ( skrine_cr_chapters() as $k => $c ) {
		// if ( 'stack' === $c['extra'] ) {
		if ( 'stack' === $c['extra'] || ! empty( $c['stack'] ) ) {
			$out[] = array( $k . '_stack', 'skrine_cr_ch_' . $k, 'Small photos under the large one', 'Three fit the design. Each at least 600 × 450 px (cropped to 4:3).', $photo( 'stack', array( 4, 3, 120, 'Small photo' ) ), 'caption' );
		}
	}
	return $out;
}

/* ---------- reading the values ---------- */
function skrine_cr( $key ) {
	$d   = skrine_cr_defaults();
	$def = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
	return skrine_get_mod( 'skrine_cr_' . $key, $def );
}

function skrine_cr_list( $key ) {
	$d   = skrine_cr_defaults();
	$raw = skrine_get_mod( 'skrine_cr_' . $key, null );
	$v   = null === $raw ? ( isset( $d['lists'][ $key ] ) ? $d['lists'][ $key ] : array() ) : json_decode( (string) $raw, true );
	return is_array( $v ) ? array_values( array_filter( $v, 'is_array' ) ) : array();
}

function skrine_cr_lines( $key ) {
	return array_values( array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", '', (string) skrine_cr( $key ) ) ) ), 'strlen' ) );
}

function skrine_cr_link( $key ) {
	$d   = skrine_cr_defaults();
	$def = isset( $d['texts'][ $key ] ) && is_array( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : array();
	$v   = skrine_get_mod( 'skrine_cr_' . $key, array() );
	return ( is_array( $v ) ? $v : array() ) + $def + array( 'label' => '', 'url' => '' );
}

function skrine_cr_design_image( $k ) {
	$d = skrine_cr_defaults();
	$e = array( 'src' => '', 'alt' => '', 'focus' => '' );
	return isset( $d['images'][ $k ] ) ? $d['images'][ $k ] + $e : $e;
}

/* a photo: [ address, alt text, focal point ] (an empty choice keeps the design's photo) */
function skrine_cr_image( $k ) {
	$d     = skrine_cr_design_image( $k );
	$src   = (string) skrine_get_mod( 'skrine_cr_img_' . $k, '' );
	$alt   = (string) skrine_get_mod( 'skrine_cr_alt_' . $k, $d['alt'] );
	$focus = (string) skrine_get_mod( 'skrine_cr_focus_' . $k, $d['focus'] );
	return array( skrine_home_src( '' !== $src ? $src : $d['src'] ), $alt, $focus );
}

/* the person beside a chapter's photo: the photo chosen here, else theirs in People, else the design's */
function skrine_cr_lead_photo( $k ) {
	$chosen = (string) skrine_get_mod( 'skrine_cr_img_' . $k . '_lead', '' );
	if ( '' !== $chosen ) {
		return skrine_home_src( $chosen );
	}
	$name = (string) skrine_cr( $k . '_lead_name' );
	$pid  = function_exists( 'skrine_china_person_id' ) ? skrine_china_person_id( $name ) : 0;
	$pic  = $pid ? skrine_thumb( $pid, 'medium' ) : '';
	if ( $pic ) {
		return $pic;
	}
	$d    = skrine_cr_defaults();
	$same = isset( $d['texts'][ $k . '_lead_name' ] ) && skrine_person_slug( $d['texts'][ $k . '_lead_name' ] ) === skrine_person_slug( $name );
	return $same ? skrine_home_src( skrine_cr_design_image( $k . '_lead' )['src'] ) : '';
}

/* a polaroid: photo and caption ($extra: classes / attributes on the figure) */
function skrine_cr_polaroid( $p, $class = '', $attrs = '', $lazy = true ) {
	$p = $p + array( 'image' => '', 'caption' => '', 'focus' => '' );
	return '<figure class="kit-polaroid' . $class . '"' . $attrs . '>'
		. ( $p['image'] ? '<img src="' . esc_url( skrine_home_src( $p['image'] ) ) . '" alt=""' . ( $lazy ? ' loading="lazy"' : '' ) . skrine_lp_pos( $p['focus'] ) . '>' : '' )
		. '<figcaption>' . esc_html( $p['caption'] ) . '</figcaption></figure>';
}

function skrine_cr_has_photo( $p ) {
	return is_array( $p ) && '' !== trim( (string) ( isset( $p['image'] ) ? $p['image'] : '' ) );
}

/* the three newest stories of a Life at Skrine section: [ link, Y-m-d, "d M Y", title ] (before the stories are
   imported: the design's list) */
function skrine_cr_moments( $section, $n = 3 ) {
	$out = array();
	if ( skrine_type_ready( 'skrine_life' ) ) {
		$data = skrine_data_set( 'life' );
		$list = isset( $data['SKRINE_LIFE'][ $section ] ) ? $data['SKRINE_LIFE'][ $section ] : array();
		usort( $list, function ( $a, $b ) {
			return strcmp( $b['date'], $a['date'] );
		} );
		foreach ( array_slice( $list, 0, $n ) as $it ) {
			// a leading emoji in a story's title is left off in this short list
			$title = trim( preg_replace( '/^[^\p{L}\p{N}"“‘\'(]+/u', '', $it['title'] ) );
			// $out[] = array( 'life-story.html?n=' . rawurlencode( $it['slug'] ), $it['date'], mysql2date( 'd M Y', $it['date'] ), '' !== $title ? $title : $it['title'] );
			// 2.30.0: the talks have no page of their own, so they aren't links
			$out[] = array( 'development' === $section ? '' : 'life-story.html?n=' . rawurlencode( $it['slug'] ), $it['date'], mysql2date( 'd M Y', $it['date'] ), '' !== $title ? $title : $it['title'] );
		}
		return $out;
	}
	$d = skrine_cr_defaults();
	foreach ( isset( $d['moments'][ $section ] ) ? $d['moments'][ $section ] : array() as $m ) {
		$out[] = array( $m['link'], $m['date'], $m['when'], $m['title'] );
	}
	return $out;
}

/* ---------- the shortcodes ---------- */
add_shortcode( 'skrine_cr_text', function ( $atts ) {
	$k = isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '';
	foreach ( skrine_cr_fields() as $f ) {
		if ( $f[0] !== $k ) {
			continue;
		}
		switch ( $f[3] ) {
			case 'em':
			case 'brush':
				return skrine_lp_marks( skrine_cr( $k ), $f[3] );
			case 'textarea':
				return nl2br( esc_html( trim( (string) skrine_cr( $k ) ) ), false );
			default:
				return esc_html( (string) skrine_cr( $k ) );
		}
	}
	return '';
} );

add_shortcode( 'skrine_cr_buttons', function ( $atts ) {
	$which = isset( $atts['k'] ) && 'panel' === $atts['k'] ? 'panel' : 'hero';
	$out   = '';
	foreach ( array( 1, 2 ) as $i ) {
		$l = skrine_cr_link( $which . '_btn' . $i );
		if ( '' === trim( $l['label'] ) ) {
			continue;
		}
		$url   = $l['url'] ? skrine_home_href( $l['url'] ) : '#';
		$away  = (bool) preg_match( '#^(https?:)?//#i', $url ) && 0 !== strpos( $url, home_url( '/' ) );
		$label = esc_html( $l['label'] );
		if ( 1 === $i ) {
			// the design's arrows: down to the chapters / up to the roles
			$here  = 0 === strpos( $l['url'], '#' );
			$arrow = ! $here || ( '#join' === $l['url'] && 'hero' === $which ) ? 'arrow-right' : ( 'hero' === $which ? 'arrow-down' : 'arrow-up' );
			$label .= ' <i class="fa-solid fa-' . $arrow . '" aria-hidden="true"></i>';
			$class  = 'btn btn--solid';
		} elseif ( 'hero' === $which ) {
			$label .= ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>';
			$class  = 'btn btn--outline';
		} else {
			$label = ( false !== stripos( $url, 'linkedin.com' ) ? '<i class="fa-brands fa-linkedin" aria-hidden="true"></i> ' : '' ) . $label;
			$class = 'btn btn--ghost';
		}
		$out .= '<a href="' . esc_url( $url ) . '" class="' . $class . '"' . ( $away ? ' target="_blank" rel="noopener"' : '' ) . '>' . $label . '</a>' . "\n";
	}
	return $out;
} );

add_shortcode( 'skrine_cr_fan', function () {
	$out = '';
	$i   = 0;
	foreach ( array_filter( skrine_cr_list( 'fan' ), 'skrine_cr_has_photo' ) as $p ) {
		if ( ++$i > 4 ) {
			break;
		}
		$out .= skrine_cr_polaroid( $p, ' cr-fan-' . $i, '', false ) . "\n";
	}
	return $out;
} );

add_shortcode( 'skrine_cr_values', function () {
	$out = '';
	foreach ( skrine_cr_list( 'values' ) as $v ) {
		$v = $v + array( 'title' => '', 'text' => '' );
		if ( '' === trim( $v['title'] . $v['text'] ) ) {
			continue;
		}
		$out .= '<li class="reveal"><h3>' . esc_html( $v['title'] ) . '</h3>' . ( '' !== trim( $v['text'] ) ? '<p>' . skrine_lp_marks( $v['text'] ) . '</p>' : '' ) . '</li>' . "\n";
	}
	return $out;
} );

add_shortcode( 'skrine_cr_marquee', function () {
	$items = array_values( array_filter( skrine_cr_list( 'marquee' ), 'skrine_cr_has_photo' ) );
	$out   = '';
	foreach ( $items as $p ) {
		$out .= skrine_cr_polaroid( $p ) . "\n";
	}
	// repeated once so the strip loops seamlessly (the copy is hidden from screen readers)
	foreach ( $items as $p ) {
		$out .= skrine_cr_polaroid( $p, '', ' aria-hidden="true"' ) . "\n";
	}
	return $out;
} );

function skrine_cr_chapter( $k, $c ) {
	$t     = function ( $f ) use ( $k ) {
		return (string) skrine_cr( $k . '_' . $f );
	};
	$right = $c['flip'] ? 'left' : 'right';
	list( $src, $alt, $focus ) = skrine_cr_image( $k . '_photo' );

	$media = '<figure class="kit-frame' . ( $c['grey'] ? ' kit-frame--grey' : '' ) . '">' . ( $src ? '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '"' . skrine_lp_pos( $focus ) . '>' : '' ) . '</figure>' . "\n";
	if ( 'lead' === $c['extra'] ) {
		$name  = trim( $t( 'lead_name' ) );
		$photo = skrine_cr_lead_photo( $k );
		if ( '' !== $name || '' !== trim( $t( 'lead_line' ) ) ) {
			$media .= '<figure class="cr-lead">'
				. ( $photo ? '<img src="' . esc_url( $photo ) . '" alt="" loading="lazy"' . skrine_lp_pos( skrine_get_mod( 'skrine_cr_focus_' . $k . '_lead', skrine_cr_design_image( $k . '_lead' )['focus'] ) ) . '>' : '' )
				. '<figcaption>' . ( '' !== $name ? '<strong>' . esc_html( $name ) . '</strong>' : '' ) . esc_html( $t( 'lead_line' ) ) . '</figcaption></figure>' . "\n";
		}
	}
	// } elseif ( 'stack' === $c['extra'] ) {
	// 2.30.0: a chapter can have the small photos as well as its long-service years (Skrine Awards)
	if ( 'stack' === $c['extra'] || ! empty( $c['stack'] ) ) {
		$stack = array_filter( skrine_cr_list( $k . '_stack' ), 'skrine_cr_has_photo' );
		if ( $stack ) {
			$media .= '<div class="kit-stack">' . "\n";
			foreach ( $stack as $p ) {
				$media .= skrine_cr_polaroid( $p ) . "\n";
			}
			$media .= '</div>' . "\n";
		}
	}
	// } elseif ( 'service' === $c['extra'] ) {
	if ( 'service' === $c['extra'] ) {
		$years = skrine_cr_lines( $k . '_service' );
		if ( $years ) {
			$media .= '<ol class="cr-service" aria-label="Long-service award milestones">';
			foreach ( $years as $y ) {
				$media .= '<li><b>' . esc_html( $y ) . '</b>yrs</li>';
			}
			$media .= '</ol>' . "\n";
		}
	}

	$copy = '<p class="cr-num"><b>' . $c['num'] . '</b> ' . esc_html( $t( 'num' ) ) . '</p>' . "\n"
		. '<h2 class="kit-title">' . skrine_lp_marks( $t( 'title' ) ) . '</h2>' . "\n";
	if ( '' !== trim( $t( 'quote' ) ) ) {
		$copy .= '<blockquote class="cr-quote">' . esc_html( trim( $t( 'quote' ) ) ) . '</blockquote>' . "\n";
	}
	$copy .= skrine_lp_paras( $t( 'text' ) );
	$tags  = skrine_cr_lines( $k . '_tags' );
	if ( $tags ) {
		$copy .= '<ul class="kit-inline">' . "\n";
		foreach ( $tags as $x ) {
			$copy .= '<li>' . esc_html( $x ) . '</li>';
		}
		$copy .= "\n" . '</ul>' . "\n";
	}
	$bullets = skrine_cr_lines( $k . '_bullets' );
	if ( $bullets ) {
		$copy .= '<ul class="kit-dash">' . "\n";
		foreach ( $bullets as $x ) {
			$copy .= '<li>' . skrine_lp_marks( $x ) . '</li>' . "\n";
		}
		$copy .= '</ul>' . "\n";
	}
	$copy   .= skrine_lp_paras( $t( 'after' ) );
	$moments = skrine_cr_moments( $k );
	if ( $moments ) {
		$copy .= '<h3 class="kit-moments-head">' . esc_html( $t( 'moments' ) ) . '</h3>' . "\n" . '<ul class="kit-moments">' . "\n";
		foreach ( $moments as $m ) {
			$inner = '<time datetime="' . esc_attr( $m[1] ) . '">' . esc_html( $m[2] ) . '</time>' . esc_html( $m[3] );
			$copy .= '<li>' . ( $m[0] ? '<a href="' . esc_url( skrine_home_href( $m[0] ) ) . '">' . $inner . '</a>' : $inner ) . '</li>' . "\n";
		}
		$copy .= '</ul>' . "\n";
	}
	$cta = skrine_cr_link( $k . '_cta' );
	if ( '' !== trim( $cta['label'] ) ) {
		$url = '' !== trim( $cta['url'] ) ? $cta['url'] : ( $moments && $moments[0][0] ? $moments[0][0] : '#' );
		$copy .= '<a class="btn btn--solid cr-chapter-cta" href="' . esc_url( skrine_home_href( $url ) ) . '">' . esc_html( $cta['label'] ) . ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>' . "\n";
	}

	return '<section class="cr-chapter' . ( $c['flip'] ? ' cr-chapter--flip' : '' ) . ' kit-art" id="' . $k . '">' . "\n"
		. ( '' !== trim( $t( 'wm' ) ) ? '<span class="kit-wm kit-wm--' . $right . '" aria-hidden="true">' . esc_html( $t( 'wm' ) ) . '</span>' . "\n" : '' )
		. '<div class="cr-chapter-media reveal">' . "\n" . $media . '</div>' . "\n"
		. '<div class="cr-chapter-copy reveal">' . "\n" . $copy . '</div>' . "\n"
		. '</section>' . "\n";
}

add_shortcode( 'skrine_cr_life', function () {
	$nav = '<nav class="cr-chapters" id="life" aria-label="Life at Skrine">' . "\n";
	$out = '';
	$on  = ' class="is-active"';
	foreach ( skrine_cr_chapters() as $k => $c ) {
		$nav .= '<a href="#' . $k . '"' . $on . '><span>' . $c['num'] . '</span>' . esc_html( skrine_cr( $k . '_nav' ) ) . '</a>' . "\n";
		$on   = '';
		$out .= skrine_cr_chapter( $k, $c );
	}
	$nav .= '<a href="#join" class="cr-chapters-join">Join us <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>' . "\n" . '</nav>' . "\n";
	return $nav . $out;
} );

add_shortcode( 'skrine_cr_routes', function () {
	$out = '';
	foreach ( skrine_cr_routes() as $k => $r ) {
		$t    = function ( $f ) use ( $k ) {
			return trim( (string) skrine_cr( $k . '_' . $f ) );
		};
		$btn  = skrine_cr_link( $k . '_btn' );
		$main = ( '' !== $t( 'tag' ) ? '<span class="brush-tag">' . esc_html( $t( 'tag' ) ) . '</span>' . "\n" : '' )
			. '<h3>' . esc_html( $t( 'name' ) ) . '</h3>' . "\n"
			. ( '' !== $t( 'text' ) ? '<p>' . esc_html( $t( 'text' ) ) . '</p>' . "\n" : '' )
			. ( '' !== $t( 'note' ) ? '<p class="cr-route-note">' . esc_html( $t( 'note' ) ) . '</p>' . "\n" : '' )
			. ( '' !== trim( $btn['label'] ) ? '<a class="btn btn--solid" href="' . esc_url( $btn['url'] ? skrine_home_href( $btn['url'] ) : '#' ) . '">' . esc_html( $btn['label'] ) . ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>' . "\n" : '' );
		if ( 'jobs' === $r['list'] ) {
			$list = '<ul>' . "\n" . do_shortcode( '[skrine_jobs group="' . $r['group'] . '"]' ) . '</ul>';
		} else {
			$list = '<ul' . ( 'dash' === $r['list'] ? ' class="kit-dash"' : '' ) . '>' . "\n";
			foreach ( skrine_cr_lines( $k . '_items' ) as $x ) {
				$list .= '<li>' . ( 'dash' === $r['list'] ? esc_html( $x ) : '<span>' . esc_html( $x ) . '</span>' ) . '</li>' . "\n";
			}
			$list .= '</ul>';
		}
		$out .= '<li class="cr-route' . $r['class'] . ' reveal">' . "\n"
			. '<div class="cr-route-main">' . "\n" . $main . '</div>' . "\n"
			. '<div class="cr-route-roles">' . "\n" . '<p class="cr-route-label">' . esc_html( $t( 'label' ) ) . '</p>' . "\n" . $list . "\n" . '</div>' . "\n"
			. '</li>' . "\n";
	}
	return $out;
} );

/* ---------- Appearance → Customize → Careers ---------- */
function skrine_cr_url() {
	$page = get_page_by_path( 'careers' );
	return $page ? get_permalink( $page ) : home_url( '/careers.html' );
}

add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/home-customizer-controls.php';
	$wp->add_panel( 'skrine_cr', array(
		'title'       => 'Careers',
		'priority'    => 25,
		'description' => 'The Careers page. Changes show in the preview on the right; nothing is public until you press Publish. The recent moments are in wp-admin → Life at Skrine, the open roles in wp-admin → Jobs.',
	) );
	$n = 0;
	foreach ( skrine_cr_sections() as $id => $s ) {
		$wp->add_section( $id, array( 'title' => $s[0], 'description' => $s[1], 'panel' => 'skrine_cr', 'priority' => 10 + $n++ ) );
	}
	$d      = skrine_cr_defaults();
	$images = skrine_cr_images();
	$p      = 0;
	$lists = array();
	foreach ( skrine_cr_lists() as $l ) {
		$lists[ $l[1] ][] = $l;
	}
	$add_list = function ( $l ) use ( $wp, $d, &$p ) {
		list( $key, $section, $label, $help, $schema, $title_field ) = $l;
		$wp->add_setting( 'skrine_cr_' . $key, array(
			'default'           => wp_json_encode( isset( $d['lists'][ $key ] ) ? $d['lists'][ $key ] : array() ),
			'sanitize_callback' => function ( $v ) use ( $schema ) {
				return skrine_home_clean_list( $v, $schema );
			},
		) );
		$wp->add_control( new Skrine_Customize_List_Control( $wp, 'skrine_cr_' . $key, array(
			'label'       => $label,
			'description' => $help,
			'section'     => $section,
			'priority'    => $p++,
			'schema'      => $schema,
			'title_field' => $title_field,
		) ) );
	};

	foreach ( skrine_cr_fields() as $f ) {
		list( $key, $section, $label, $type, $help ) = $f;
		$id = 'skrine_cr_' . $key;
		// a chapter's small photos go just after its large photo; other lists at the end of their section
		if ( isset( $lists[ $section ] ) && preg_match( '/_wm$/', $key ) ) {
			foreach ( $lists[ $section ] as $l ) {
				$add_list( $l );
			}
			unset( $lists[ $section ] );
		}

		if ( 'image' === $type ) {
			$design = skrine_cr_design_image( $key );
			$wp->add_setting( 'skrine_cr_img_' . $key, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
			$wp->add_control( new WP_Customize_Image_Control( $wp, 'skrine_cr_img_' . $key, array( 'label' => $label, 'description' => $help, 'section' => $section, 'priority' => $p++ ) ) );
			if ( ! empty( $images[ $key ]['alt'] ) ) {
				$wp->add_setting( 'skrine_cr_alt_' . $key, array( 'default' => $design['alt'], 'sanitize_callback' => 'sanitize_text_field' ) );
				$wp->add_control( 'skrine_cr_alt_' . $key, array( 'label' => $label . ': description', 'description' => 'What the photo shows, for visitors who can\'t see it (screen readers) and for search engines.', 'section' => $section, 'type' => 'text', 'priority' => $p++ ) );
			}
			$fallback = preg_match( '/^(\w+)_lead$/', $key, $m ) ? skrine_cr_lead_photo( $m[1] ) : skrine_home_src( $design['src'] );
			$wp->add_setting( 'skrine_cr_focus_' . $key, array( 'default' => $design['focus'], 'sanitize_callback' => 'skrine_lp_clean_focus' ) );
			$wp->add_control( new Skrine_Customize_Focus_Control( $wp, 'skrine_cr_focus_' . $key, array(
				'label'         => $label . ': position',
				'description'   => 'Click the part of the photo that must stay in view; the small previews show how it is cropped on the page.',
				'section'       => $section,
				'priority'      => $p++,
				'image_setting' => 'skrine_cr_img_' . $key,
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
					'description' => 'url' === $ptype ? ( '' !== $help ? $help : 'A page of this site (e.g. professional-development.html, or #join for a part of this page) or a full address.' ) : 'Leave empty to hide the button.',
					'section'     => $section,
					'type'        => 'text',
					'priority'    => $p++,
				) );
			}
			continue;
		}

		$default = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
		if ( 'person' === $type ) {
			$choices = array( '' => '(none)' );
			foreach ( skrine_people_list() as $person ) {
				$choices[ $person[0] ] = $person[0] . ( $person[1] ? ' (' . $person[1] . ')' : '' );
			}
			$cur = (string) skrine_cr( $key );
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

		$long = in_array( $type, array( 'textarea', 'paras', 'lines' ), true );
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
	foreach ( $lists as $rest ) {
		foreach ( $rest as $l ) {
			$add_list( $l );
		}
	}
} );

/* the Customizer shows the Careers page while its panel is open */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_add_inline_script( 'customize-controls', '(function (api) {
  api.bind("ready", function () {
    api.panel("skrine_cr", function (panel) {
      panel.expanded.bind(function (open) {
        var url = ' . wp_json_encode( skrine_cr_url() ) . ';
        if (open && api.previewer.previewUrl() !== url) api.previewer.previewUrl.set(url);
      });
    });
  });
})(wp.customize);' );
}, 20 );

/* a direct way in: Skrine → Careers, and a note on the page's edit screen */
function skrine_cr_customize_link() {
	return admin_url( 'customize.php?autofocus[panel]=skrine_cr&url=' . rawurlencode( skrine_cr_url() ) );
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Edit Careers', 'Careers', 'edit_theme_options', 'skrine-cr', '__return_null' );
}, 19 );
add_action( 'admin_init', function () {
	if ( isset( $_GET['page'] ) && 'skrine-cr' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( skrine_cr_customize_link() );
		exit;
	}
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	global $post;
	if ( ! $screen || 'post' !== $screen->base || ! $post || 'page' !== $post->post_type || 'careers' !== $post->post_name ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Careers is edited in the Customizer, with a live preview:</strong> '
		. '<a class="button button-primary" href="' . esc_url( skrine_cr_customize_link() ) . '">Edit Careers</a> '
		. 'The open roles are in <a href="' . esc_url( admin_url( 'edit.php?post_type=skrine_job' ) ) . '">Jobs</a>, the recent moments in <a href="' . esc_url( admin_url( 'edit.php?post_type=skrine_life' ) ) . '">Life at Skrine</a>.</p></div>';
} );
