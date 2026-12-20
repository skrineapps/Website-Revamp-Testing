<?php
/**
 * The announcement on the home page: Appearance → Customize → Home page announcement (shortcut: Skrine →
 * Announcement), with a live preview.
 *
 * Three designs to choose from (css/announcement.css, js/announcement.js):
 *   popup   a pop-up in the middle of the screen
 *   photo   the same pop-up with a picture of any shape (measured in the browser: a wide one across the top,
 *           a tall or square one down the side, shown whole)
 *   bar     a dark bar along the foot of the screen that doesn't block the page
 *
 * It shows only while it is switched on and between its start and end dates (both optional, in the site's
 * time zone). The dates are also checked in the visitor's browser, so a cached copy of the home page still
 * starts and stops it on time.
 * Pop-up (2.40.18): the full pop-up opens on a visitor's first visit (and again whenever the announcement is
 * changed); after that it waits as a small card in the bottom-right corner, which opens it again when clicked.
 * "Every visit" opens the full pop-up each time. The bar, once closed, stays closed for that visitor.
 * 2.41.3: Memo (design A) is the chosen design, now without its red top edge. More choices: bold, italics and
 * links in the text; no small label; where the picture goes; the pop-up's width; red text links or red
 * buttons; off on phones; chosen pages only. The Customizer list is split into short headed groups.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// function skrine_notice_layouts() {
// 	return array(
// 		'popup' => 'Pop-up',
// 		'photo' => 'Pop-up with a picture',
// 		'bar'   => 'Bar along the bottom of the screen',
// 	);
// }
/* 2.40.19: three pop-up designs plus the bar; a picture can go with any pop-up design */
function skrine_notice_layouts() {
	return array(
		// 'memo'   => 'Memo: a white sheet with a red top edge',
		'memo'   => 'Memo: a clean white sheet (the chosen design)',
		'red'    => 'Red panel: the brand red, like the home page Awards band',
		'drawer' => 'Side drawer: slides in from the right edge',
		'bar'    => 'Bar along the bottom of the screen (quiet; no picture)',
	);
}
/* the design in use: the earlier "Pop-up" and "Pop-up with a picture" read as Memo (nothing saved is changed) */
function skrine_notice_layout() {
	$l = skrine_notice( 'layout' );
	if ( 'popup' === $l || 'photo' === $l ) {
		return 'memo';
	}
	return isset( skrine_notice_layouts()[ $l ] ) ? $l : 'memo';
}
add_filter( 'theme_mod_skrine_notice_layout', function ( $v ) {
	return ( 'popup' === $v || 'photo' === $v ) ? 'memo' : $v;
} );

function skrine_notice_icons() {
	return array(
		'fa-solid fa-bullhorn'              => 'Megaphone (announcement)',
		'fa-solid fa-circle-info'           => 'Letter i (information)',
		'fa-solid fa-triangle-exclamation'  => 'Warning sign (urgent)',
		'fa-solid fa-calendar-days'         => 'Calendar (dates, closures)',
		'fa-solid fa-building'              => 'Building (office news)',
	);
}

function skrine_notice_defaults() {
	return array(
		'on'           => '',
		// 'layout'       => 'popup',
		'layout'       => 'memo',
		'eyebrow'      => 'Important notice',
		'icon'         => 'fa-solid fa-bullhorn',
		'title'        => '',
		'text'         => '',
		'date'         => '',
		'button_label' => '',
		'button_url'   => '',
		'button2_label' => '',
		'button2_url'  => '',
		'image'        => '',
		'focus'        => '',
		'start'        => '',
		'end'          => '',
		'every'        => 'once',
		'corner'       => '1',
		'corner_side'  => 'right',
		'corner_text'  => '',
		'delay'        => '1',
		'where'        => 'home',
		// 2.41.3
		'place'        => '',
		'size'         => '',
		'buttons'      => 'links',
		'phones'       => '1',
		'pages'        => '',
	);
}

function skrine_notice( $k ) {
	$d = skrine_notice_defaults();
	return (string) skrine_get_mod( 'skrine_notice_' . $k, isset( $d[ $k ] ) ? $d[ $k ] : '' );
}

/* a date's start or end, as a time stamp in the site's time zone (0: no date) */
function skrine_notice_time( $ymd, $end = false ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) ) {
		return 0;
	}
	try {
		$dt = new DateTime( $ymd . ( $end ? ' 23:59:59' : ' 00:00:00' ), wp_timezone() );
		return $dt->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

/* where it stands: [ state, words ] — state: off, empty, waiting, live, over */
function skrine_notice_status() {
	if ( '1' !== skrine_notice( 'on' ) ) {
		return array( 'off', 'Switched off: not shown.' );
	}
	if ( '' === trim( skrine_notice( 'title' ) ) ) {
		return array( 'empty', 'Switched on, but it has no heading yet, so it isn\'t shown.' );
	}
	$now   = time();
	$from  = skrine_notice_time( skrine_notice( 'start' ) );
	$until = skrine_notice_time( skrine_notice( 'end' ), true );
	if ( $until && $now > $until ) {
		return array( 'over', 'Its end date has passed, so it is no longer shown.' );
	}
	if ( $from && $now < $from ) {
		return array( 'waiting', 'Scheduled: it starts on ' . wp_date( 'j F Y', $from ) . '.' );
	}
	return array( 'live', 'Showing now' . ( $until ? ', until the end of ' . wp_date( 'j F Y', $until ) : '' ) . '.' );
}

/* the text may carry bold, italics and links; nothing else (2.41.3) */
function skrine_notice_text_tags() {
	return array(
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
		'a'      => array( 'href' => true ),
	);
}
function skrine_notice_clean_text( $v ) {
	return trim( wp_kses( str_replace( "\r", '', (string) $v ), skrine_notice_text_tags() ) );
}

/* what js/announcement.js reads */
function skrine_notice_config( $preview = false ) {
	// $layout = skrine_notice( 'layout' );
	// $layout = isset( skrine_notice_layouts()[ $layout ] ) ? $layout : 'popup';
	// $image  = 'photo' === $layout ? skrine_notice( 'image' ) : '';
	$layout = skrine_notice_layout();
	$icon   = skrine_notice( 'icon' );
	$image  = 'bar' === $layout ? '' : skrine_notice( 'image' );
	// a site still saved on the earlier plain "Pop-up" design showed no picture: it still doesn't, until a design is picked again
	$saved = get_theme_mods();
	if ( is_array( $saved ) && isset( $saved['skrine_notice_layout'] ) && 'popup' === $saved['skrine_notice_layout'] ) {
		$image = '';
	}
	$cfg    = array(
		'layout'  => 'bar' === $layout ? 'bar' : 'popup',
		'style'   => 'bar' === $layout ? '' : $layout,
		'eyebrow' => skrine_notice( 'eyebrow' ),
		'icon'    => isset( skrine_notice_icons()[ $icon ] ) ? $icon : 'fa-solid fa-bullhorn',
		'title'   => skrine_notice( 'title' ),
		// 'text'    => str_replace( "\r", '', skrine_notice( 'text' ) ),
		'text'    => skrine_notice_clean_text( skrine_notice( 'text' ) ),
		'rich'    => true,
		'date'    => skrine_notice( 'date' ),
	);
	if ( '' !== trim( skrine_notice( 'button_label' ) ) && '' !== trim( skrine_notice( 'button_url' ) ) ) {
		$cfg['button'] = array( 'label' => skrine_notice( 'button_label' ), 'url' => skrine_home_href( skrine_notice( 'button_url' ) ) );
		if ( '' !== trim( skrine_notice( 'button2_label' ) ) && '' !== trim( skrine_notice( 'button2_url' ) ) ) {
			$cfg['button2'] = array( 'label' => skrine_notice( 'button2_label' ), 'url' => skrine_home_href( skrine_notice( 'button2_url' ) ) );
		}
	}
	if ( '1' !== skrine_notice( 'corner' ) ) {
		$cfg['corner'] = false;
	}
	// 2.41.3: picture place, width, button look, phones
	if ( in_array( skrine_notice( 'place' ), array( 'top', 'side' ), true ) ) {
		$cfg['place'] = skrine_notice( 'place' );
	}
	if ( in_array( skrine_notice( 'size' ), array( 'compact', 'wide' ), true ) ) {
		$cfg['size'] = skrine_notice( 'size' );
	}
	if ( 'solid' === skrine_notice( 'buttons' ) ) {
		$cfg['buttons'] = 'solid';
	}
	if ( '1' !== skrine_notice( 'phones' ) ) {
		$cfg['phones'] = false;
	}
	if ( 'left' === skrine_notice( 'corner_side' ) ) {
		$cfg['cornerSide'] = 'left';
	}
	if ( '' !== trim( skrine_notice( 'corner_text' ) ) ) {
		$cfg['cornerText'] = skrine_notice( 'corner_text' );
	}
	if ( '' !== $image ) {
		$cfg['image'] = esc_url_raw( $image );
		$focus        = skrine_lp_clean_focus( skrine_notice( 'focus' ) );
		if ( '' !== $focus ) {
			$cfg['imageFocus'] = $focus;
		}
	}
	// a new id whenever the wording or design changes, so visitors who closed the last one see this one
	$cfg['id'] = substr( md5( wp_json_encode( $cfg ) ), 0, 12 );
	if ( $preview ) {
		$cfg['every'] = true;
		$cfg['delay'] = 300;
	} else {
		$cfg['delay'] = max( 0, min( 10, (int) skrine_notice( 'delay' ) ) ) * 1000;
		$cfg['every'] = 'every' === skrine_notice( 'every' );
		$from         = skrine_notice_time( skrine_notice( 'start' ) );
		$until        = skrine_notice_time( skrine_notice( 'end' ), true );
		if ( $from ) {
			$cfg['from'] = $from * 1000;
		}
		if ( $until ) {
			$cfg['until'] = $until * 1000;
		}
	}
	return $cfg;
}

/* where it shows: the home page only, or every page of the site (2.40.19) */
// function skrine_notice_here() {
// 	return is_front_page() || ( 'all' === skrine_notice( 'where' ) && ! is_admin() );
// }
/* 2.41.3: or only on chosen pages (one address per line; "home" or "/" for the home page) */
function skrine_notice_page_list() {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', skrine_notice( 'pages' ) ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$path = wp_parse_url( $line, PHP_URL_PATH );
		$path = trim( (string) ( null === $path ? $line : $path ), '/' );
		$out[] = ( 'home' === strtolower( $path ) ) ? '' : strtolower( $path );
	}
	return $out;
}
function skrine_notice_on_chosen_page() {
	$here = strtolower( trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $base && 0 === strpos( $here, $base ) ) {
		$here = trim( substr( $here, strlen( $base ) ), '/' );
	}
	foreach ( skrine_notice_page_list() as $p ) {
		// "careers" also matches "careers.html", and a page's address with or without the ending
		if ( $here === $p || preg_replace( '/\.html?$/', '', $here ) === preg_replace( '/\.html?$/', '', $p ) || ( '' === $p && is_front_page() ) ) {
			return true;
		}
	}
	return false;
}
function skrine_notice_here() {
	if ( is_admin() ) {
		return false;
	}
	$where = skrine_notice( 'where' );
	if ( 'pages' === $where ) {
		return skrine_notice_on_chosen_page();
	}
	return is_front_page() || 'all' === $where;
}
add_action( 'wp_head', function () {
	// if ( ! is_front_page() ) {
	if ( ! skrine_notice_here() ) {
		return;
	}
	$preview = is_customize_preview();
	$state   = skrine_notice_status()[0];
	// printed while live, and also while scheduled (the browser waits for the start date, for cached pages);
	// in the Customizer's preview it shows whenever it is switched on, whatever the dates
	if ( ! in_array( $state, $preview ? array( 'live', 'waiting', 'over' ) : array( 'live', 'waiting' ), true ) ) {
		return;
	}
	echo '<script>window.SKRINE_ANNOUNCEMENT = ' . wp_json_encode( skrine_notice_config( $preview ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ";</script>\n";
}, 6 );

/* on pages other than the home page (whose template links them already), its look and script */
add_action( 'wp_enqueue_scripts', function () {
	// if ( is_front_page() || 'all' !== skrine_notice( 'where' ) ) {
	if ( is_front_page() || ! skrine_notice_here() ) {
		return;
	}
	$state = skrine_notice_status()[0];
	if ( ! in_array( $state, is_customize_preview() ? array( 'live', 'waiting', 'over' ) : array( 'live', 'waiting' ), true ) ) {
		return;
	}
	wp_enqueue_style( 'skrine-announcement', get_template_directory_uri() . '/css/announcement.css', array(), SKRINE_VERSION );
	wp_enqueue_script( 'skrine-announcement', get_template_directory_uri() . '/js/announcement.js', array(), SKRINE_VERSION, true );
} );

/* ---------- Appearance → Customize → Home page announcement ---------- */
function skrine_notice_clean_date( $v ) {
	$v = trim( (string) $v );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
}

add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/home-customizer-controls.php';
	// (2.41.3) a small heading between groups of settings
	if ( ! class_exists( 'Skrine_Customize_Notice_Heading' ) ) {
		class Skrine_Customize_Notice_Heading extends WP_Customize_Control {
			public $type = 'skrine_notice_heading';
			public function render_content() {
				echo '<h3 style="margin:18px 0 4px;padding-top:14px;border-top:1px solid #dcdcde;font-size:14px;">' . esc_html( $this->label ) . '</h3>';
				if ( $this->description ) {
					echo '<p class="description customize-control-description">' . esc_html( $this->description ) . '</p>';
				}
			}
		}
	}
	$status = skrine_notice_status();
	$wp->add_section( 'skrine_notice', array(
		'title'       => 'Home page announcement',
		'priority'    => 21,
		'description' => 'A pop-up or bar for an important announcement, such as an office closure: on the home page, or on every page if you choose. '
			. 'The preview on the right shows it whenever it is switched on, whatever the dates. Nothing is public until you press Publish.'
			. '<br><br><strong>Now:</strong> ' . esc_html( $status[1] ),
	) );
	$d = skrine_notice_defaults();
	$p = 0;
	$add = function ( $k, $args, $sanitize, $control = null ) use ( $wp, $d, &$p ) {
		$wp->add_setting( 'skrine_notice_' . $k, array( 'default' => $d[ $k ], 'sanitize_callback' => $sanitize ) );
		$args = $args + array( 'section' => 'skrine_notice', 'priority' => $p++ );
		if ( $control ) {
			$wp->add_control( $control( 'skrine_notice_' . $k, $args ) );
		} else {
			$wp->add_control( 'skrine_notice_' . $k, $args );
		}
	};
	$choice = function ( $list ) {
		return function ( $v ) use ( $list ) {
			return isset( $list[ $v ] ) ? $v : key( $list );
		};
	};

	/* (2.41.3) the earlier list, kept for reference:
	$add( 'on', array( 'label' => 'Show the announcement', 'type' => 'checkbox' ), function ( $v ) {
		return $v ? '1' : '';
	} );
	// $add( 'layout', array( 'label' => 'Design', 'type' => 'radio', 'choices' => skrine_notice_layouts(),
	// 	'description' => 'The pop-up asks for attention; the bar is quieter and leaves the page free to use.' ), $choice( skrine_notice_layouts() ) );
	$add( 'layout', array( 'label' => 'Design', 'type' => 'radio', 'choices' => skrine_notice_layouts(),
		'description' => 'The three pop-up designs ask for attention and can carry a picture; the bar is quieter and leaves the page free to use. Watch the preview on the right as you switch.' ), $choice( skrine_notice_layouts() ) );
	// $add( 'icon', array( 'label' => 'Small picture beside the label', 'type' => 'select', 'choices' => skrine_notice_icons() ), $choice( skrine_notice_icons() ) );
	$add( 'icon', array( 'label' => 'Small picture on the bar', 'type' => 'select', 'choices' => skrine_notice_icons(), 'description' => 'Only for the bar; the pop-up has a thin red line before its label instead.' ), $choice( skrine_notice_icons() ) );
	$add( 'eyebrow', array( 'label' => 'Small label', 'type' => 'text', 'description' => 'e.g. "Important notice". On the pop-up and its corner card; not on the bar.' ), 'sanitize_text_field' );
	$add( 'title', array( 'label' => 'Heading', 'type' => 'text', 'description' => 'Required. Keep it short: one line on the bar.' ), 'sanitize_text_field' );
	$add( 'text', array( 'label' => 'Text', 'type' => 'textarea', 'description' => 'Each line is a paragraph. The bar shows only the first line.' ), 'sanitize_textarea_field' );
	$add( 'date', array( 'label' => 'Small line under the text', 'type' => 'text', 'description' => 'Optional, e.g. "Posted 3 December 2026". Not shown on the bar.' ), 'sanitize_text_field' );
	// $add( 'button_label', array( 'label' => 'Button: label', 'type' => 'text', 'description' => 'Leave empty for no button. The pop-up always has a "Close" button.' ), 'sanitize_text_field' );
	$add( 'button_label', array( 'label' => 'Button: label', 'type' => 'text', 'description' => 'Leave empty for no button: the pop-up then closes with its ✕ only. With a button, a "Close" button sits beside it.' ), 'sanitize_text_field' );
	$add( 'button_url', array( 'label' => 'Button: link', 'type' => 'text', 'description' => 'A page of this site (e.g. contact.html) or a full address; another site opens in a new tab.' ), 'skrine_home_clean_url' );
	$add( 'button2_label', array( 'label' => 'Second button: label', 'type' => 'text', 'description' => 'Optional, e.g. "Read the notice". Only with a first button; with two buttons there is no "Close" button (the ✕ stays). Not on the bar.' ), 'sanitize_text_field' );
	$add( 'button2_url', array( 'label' => 'Second button: link', 'type' => 'text' ), 'skrine_home_clean_url' );
	// $add( 'image', array( 'label' => 'Photo', 'description' => 'Only for "Pop-up with a photo". At least 900 × 1100 px, JPG under 300 KB.' ), 'esc_url_raw', function ( $id, $args ) use ( $wp ) {
	$add( 'image', array( 'label' => 'Picture', 'description' => 'Optional, for the pop-up designs (not the bar). Any shape: a wide picture sits across the top of the pop-up, a tall one (e.g. a poster) or a square one down its side, shown whole. About 1200 px on its longest side, JPG under 300 KB.' ), 'esc_url_raw', function ( $id, $args ) use ( $wp ) {
		return new WP_Customize_Image_Control( $wp, $id, $args );
	} );
	$add( 'focus', array(
		// 'label'         => 'Photo: position',
		// 'description'   => 'Click the part of the photo that must stay in view; the small previews show how it is cropped.',
		// 'shapes'        => array( array( 4, 5, 110, 'Laptop' ), array( 16, 9, 150, 'Phone' ) ),
		'label'         => 'Picture: part to keep',
		'description'   => 'Only matters for a very wide picture, which may be trimmed top and bottom to fit, and for the small corner card. Click the part that must stay in view.',
		'image_setting' => 'skrine_notice_image',
		'fallback'      => '',
		'shapes'        => array( array( 16, 7, 150, 'Pop-up' ), array( 1, 1, 70, 'Corner card' ) ),
	), 'skrine_lp_clean_focus', function ( $id, $args ) use ( $wp ) {
		return new Skrine_Customize_Focus_Control( $wp, $id, $args );
	} );
	$add( 'start', array( 'label' => 'Start date', 'type' => 'date', 'description' => 'Optional. Empty: from as soon as it is published.' ), 'skrine_notice_clean_date' );
	$add( 'end', array( 'label' => 'End date', 'type' => 'date', 'description' => 'Optional. It stops showing after this day. Empty: until it is switched off.' ), 'skrine_notice_clean_date' );
	// $add( 'every', array( 'label' => 'How often', 'type' => 'radio', 'choices' => array(
	// 	'once'  => 'Once: a visitor who closes it doesn\'t see it again (until it is changed)',
	// 	'every' => 'Every visit to the home page',
	// ) ), $choice( array( 'once' => 1, 'every' => 1 ) ) );
	$add( 'every', array( 'label' => 'How often the full pop-up opens', 'type' => 'radio', 'choices' => array(
		'once'  => 'First visit only: afterwards it waits as a small card in the bottom-right corner, which opens it again when clicked (a changed announcement opens in full once more)',
		'every' => 'Every visit to the home page',
	), 'description' => 'For the bar: "First visit only" means a visitor who closes it doesn\'t see it again until it is changed.' ), $choice( array( 'once' => 1, 'every' => 1 ) ) );
	$add( 'corner', array( 'label' => 'After the first visit, keep a small card in the corner', 'type' => 'checkbox', 'description' => 'Untick to show the pop-up once only, with nothing left behind.' ), function ( $v ) {
		return $v ? '1' : '';
	} );
	$add( 'corner_side', array( 'label' => 'Corner', 'type' => 'radio', 'choices' => array( 'right' => 'Bottom right', 'left' => 'Bottom left' ), 'description' => 'The Side drawer always keeps its tab on the right edge.' ), $choice( array( 'right' => 1, 'left' => 1 ) ) );
	$add( 'corner_text', array( 'label' => 'Corner card wording', 'type' => 'text', 'description' => 'Optional, a shorter line for the corner card, e.g. "Office closed 24–26 December". Empty: the heading.' ), 'sanitize_text_field' );
	$add( 'delay', array( 'label' => 'Seconds before it opens', 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 10, 'step' => 1 ), 'description' => '0 to 10. A second or two lets the page appear first.' ), function ( $v ) {
		return (string) max( 0, min( 10, (int) $v ) );
	} );
	$add( 'where', array( 'label' => 'Where it shows', 'type' => 'radio', 'choices' => array( 'home' => 'The home page only', 'all' => 'Every page of the site' ) ), $choice( array( 'home' => 1, 'all' => 1 ) ) );
	*/

	// (2.41.3) the list in short headed groups
	$head = function ( $title, $text = '' ) use ( $wp, &$p ) {
		$wp->add_control( new Skrine_Customize_Notice_Heading( $wp, 'skrine_notice_head_' . $p, array(
			'section'     => 'skrine_notice',
			'settings'    => array(),
			'priority'    => $p++,
			'label'       => $title,
			'description' => $text,
		) ) );
	};
	$check = function ( $v ) {
		return $v ? '1' : '';
	};

	$add( 'on', array( 'label' => 'Show the announcement', 'type' => 'checkbox' ), $check );
	$add( 'layout', array( 'label' => 'Design', 'type' => 'radio', 'choices' => skrine_notice_layouts(),
		'description' => 'Memo is the chosen design. The bar is quieter and leaves the page free to use. Watch the preview on the right as you switch.' ), $choice( skrine_notice_layouts() ) );

	$head( 'Wording' );
	$add( 'eyebrow', array( 'label' => 'Small label', 'type' => 'text', 'description' => 'e.g. "Important notice", in red above the heading. Leave empty for no label. Not on the bar.' ), 'sanitize_text_field' );
	$add( 'title', array( 'label' => 'Heading', 'type' => 'text', 'description' => 'Required. Keep it short: one line on the bar.' ), 'sanitize_text_field' );
	$add( 'text', array( 'label' => 'Text', 'type' => 'textarea', 'input_attrs' => array( 'rows' => 7 ),
		'description' => 'Each line is a paragraph; the bar shows only the first line. You can use <strong>bold</strong> as &lt;strong&gt;…&lt;/strong&gt;, <em>italics</em> as &lt;em&gt;…&lt;/em&gt;, and a link as &lt;a href="contact.html"&gt;…&lt;/a&gt;. Other code is removed.' ), 'skrine_notice_clean_text' );
	$add( 'date', array( 'label' => 'Small line under the text', 'type' => 'text', 'description' => 'Optional, e.g. "Posted 3 December 2026". Not shown on the bar.' ), 'sanitize_text_field' );

	$head( 'Buttons', 'Leave the first label empty for no button: the pop-up then closes with its ✕ only. With one button, a "Close" button sits beside it; with two, the ✕ is enough.' );
	$add( 'button_label', array( 'label' => 'Button: label', 'type' => 'text' ), 'sanitize_text_field' );
	$add( 'button_url', array( 'label' => 'Button: link', 'type' => 'text', 'description' => 'A page of this site (e.g. contact.html) or a full address; another site opens in a new tab.' ), 'skrine_home_clean_url' );
	$add( 'button2_label', array( 'label' => 'Second button: label', 'type' => 'text', 'description' => 'Optional, e.g. "Read the notice". Only with a first button. Not on the bar.' ), 'sanitize_text_field' );
	$add( 'button2_url', array( 'label' => 'Second button: link', 'type' => 'text' ), 'skrine_home_clean_url' );
	$add( 'buttons', array( 'label' => 'Button look (Memo)', 'type' => 'radio', 'choices' => array(
		'links' => 'Red text links in capitals',
		'solid' => 'Red buttons, like the rest of the site',
	) ), $choice( array( 'links' => 1, 'solid' => 1 ) ) );

	$head( 'Picture' );
	$add( 'image', array( 'label' => 'Picture', 'description' => 'Optional, for the pop-up designs (not the bar). Any shape works: it is never cut off, except a very wide one trimmed top and bottom. About 1200 px on its longest side, JPG under 300 KB.' ), 'esc_url_raw', function ( $id, $args ) use ( $wp ) {
		return new WP_Customize_Image_Control( $wp, $id, $args );
	} );
	$add( 'place', array( 'label' => 'Where the picture goes', 'type' => 'radio', 'choices' => array(
		''     => 'By its shape: a wide one across the top, a tall or square one down the side',
		'top'  => 'Always across the top',
		'side' => 'Always down the left side',
	), 'description' => 'On phones the picture is always on top.' ), $choice( array( '' => 1, 'top' => 1, 'side' => 1 ) ) );
	$add( 'focus', array(
		'label'         => 'Picture: part to keep',
		'description'   => 'Only matters for a very wide picture, which may be trimmed top and bottom to fit, and for the small corner card. Click the part that must stay in view.',
		'image_setting' => 'skrine_notice_image',
		'fallback'      => '',
		'shapes'        => array( array( 16, 7, 150, 'Pop-up' ), array( 1, 1, 70, 'Corner card' ) ),
	), 'skrine_lp_clean_focus', function ( $id, $args ) use ( $wp ) {
		return new Skrine_Customize_Focus_Control( $wp, $id, $args );
	} );

	$head( 'Size and look' );
	$add( 'size', array( 'label' => 'Width of the pop-up', 'type' => 'radio', 'choices' => array(
		'compact' => 'Compact',
		''        => 'Standard',
		'wide'    => 'Wide (for a long text or a big picture)',
	) ), $choice( array( '' => 1, 'compact' => 1, 'wide' => 1 ) ) );
	$add( 'icon', array( 'label' => 'Small picture on the bar', 'type' => 'select', 'choices' => skrine_notice_icons(), 'description' => 'Only for the bar design.' ), $choice( skrine_notice_icons() ) );

	$head( 'When and how often' );
	$add( 'start', array( 'label' => 'Start date', 'type' => 'date', 'description' => 'Optional. Empty: from as soon as it is published.' ), 'skrine_notice_clean_date' );
	$add( 'end', array( 'label' => 'End date', 'type' => 'date', 'description' => 'Optional. It stops showing after this day. Empty: until it is switched off.' ), 'skrine_notice_clean_date' );
	$add( 'delay', array( 'label' => 'Seconds before it opens', 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 10, 'step' => 1 ), 'description' => '0 to 10. A second or two lets the page appear first.' ), function ( $v ) {
		return (string) max( 0, min( 10, (int) $v ) );
	} );
	$add( 'every', array( 'label' => 'How often the full pop-up opens', 'type' => 'radio', 'choices' => array(
		'once'  => 'First visit only: afterwards it waits as a small card in the corner, which opens it again when clicked (a changed announcement opens in full once more)',
		'every' => 'Every visit',
	), 'description' => 'For the bar: "First visit only" means a visitor who closes it doesn\'t see it again until it is changed.' ), $choice( array( 'once' => 1, 'every' => 1 ) ) );
	$add( 'corner', array( 'label' => 'After the first visit, keep a small card in the corner', 'type' => 'checkbox', 'description' => 'Untick to show the pop-up once only, with nothing left behind.' ), $check );
	$add( 'corner_side', array( 'label' => 'Corner', 'type' => 'radio', 'choices' => array( 'right' => 'Bottom right', 'left' => 'Bottom left' ), 'description' => 'The Side drawer always keeps its tab on the right edge.' ), $choice( array( 'right' => 1, 'left' => 1 ) ) );
	$add( 'corner_text', array( 'label' => 'Corner card wording', 'type' => 'text', 'description' => 'Optional, a shorter line for the corner card, e.g. "Office closed 24–26 December". Empty: the heading.' ), 'sanitize_text_field' );

	$head( 'Where it shows' );
	$add( 'where', array( 'label' => 'Pages', 'type' => 'radio', 'choices' => array(
		'home'  => 'The home page only',
		'all'   => 'Every page of the site',
		'pages' => 'Only the pages listed below',
	) ), $choice( array( 'home' => 1, 'all' => 1, 'pages' => 1 ) ) );
	$add( 'pages', array( 'label' => 'Pages to show it on', 'type' => 'textarea', 'input_attrs' => array( 'rows' => 4, 'placeholder' => "home\ncareers.html\ncontact.html" ),
		'description' => 'For "Only the pages listed below": one page address per line, as in the browser\'s address bar (the part after the site name is enough). "home" is the home page.' ), 'sanitize_textarea_field' );
	$add( 'phones', array( 'label' => 'Show it on phones too', 'type' => 'checkbox', 'description' => 'Untick to show it on computers and tablets only.' ), $check );
} );

/* the Customizer shows the home page while this section is open */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_add_inline_script( 'customize-controls', '(function (api) {
  api.bind("ready", function () {
    api.section("skrine_notice", function (section) {
      section.expanded.bind(function (open) {
        var url = ' . wp_json_encode( home_url( '/' ) ) . ';
        if (open && api.previewer.previewUrl() !== url) api.previewer.previewUrl.set(url);
      });
    });
  });
})(wp.customize);' );
}, 20 );

/* a direct way in: Skrine → Announcement */
function skrine_notice_customize_link() {
	return admin_url( 'customize.php?autofocus[section]=skrine_notice&url=' . rawurlencode( home_url( '/' ) ) );
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Home page announcement', 'Announcement', 'edit_theme_options', 'skrine-notice', '__return_null' );
}, 16 );
add_action( 'admin_init', function () {
	if ( isset( $_GET['page'] ) && 'skrine-notice' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( skrine_notice_customize_link() );
		exit;
	}
} );

/* while one is showing or scheduled, a reminder on the Dashboard, so it isn't left up by mistake */
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'dashboard' !== $screen->base || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$status = skrine_notice_status();
	if ( ! in_array( $status[0], array( 'live', 'waiting' ), true ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p><strong>Home page announcement:</strong> "' . esc_html( skrine_notice( 'title' ) ) . '". '
		. esc_html( $status[1] ) . ' <a href="' . esc_url( skrine_notice_customize_link() ) . '">Edit or switch off</a></p></div>';
} );
