<?php
/**
 * The announcement on the home page: Appearance → Customize → Home page announcement (shortcut: Skrine →
 * Announcement), with a live preview.
 *
 * Three designs to choose from (css/announcement.css, js/announcement.js):
 *   popup   a pop-up in the middle of the screen
 *   photo   the same pop-up with a photo beside the text (on a phone, above it)
 *   bar     a dark bar along the foot of the screen that doesn't block the page
 *
 * It shows only while it is switched on and between its start and end dates (both optional, in the site's
 * time zone). The dates are also checked in the visitor's browser, so a cached copy of the home page still
 * starts and stops it on time. A visitor who closes it doesn't see it again until it is changed, unless
 * "Every visit" is chosen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_notice_layouts() {
	return array(
		'popup' => 'Pop-up',
		'photo' => 'Pop-up with a photo',
		'bar'   => 'Bar along the bottom of the screen',
	);
}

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
		'layout'       => 'popup',
		'eyebrow'      => 'Important notice',
		'icon'         => 'fa-solid fa-bullhorn',
		'title'        => '',
		'text'         => '',
		'date'         => '',
		'button_label' => '',
		'button_url'   => '',
		'image'        => '',
		'focus'        => '',
		'start'        => '',
		'end'          => '',
		'every'        => 'once',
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
	return array( 'live', 'Showing on the home page now' . ( $until ? ', until the end of ' . wp_date( 'j F Y', $until ) : '' ) . '.' );
}

/* what js/announcement.js reads */
function skrine_notice_config( $preview = false ) {
	$layout = skrine_notice( 'layout' );
	$layout = isset( skrine_notice_layouts()[ $layout ] ) ? $layout : 'popup';
	$icon   = skrine_notice( 'icon' );
	$image  = 'photo' === $layout ? skrine_notice( 'image' ) : '';
	$cfg    = array(
		'layout'  => 'bar' === $layout ? 'bar' : 'popup',
		'eyebrow' => skrine_notice( 'eyebrow' ),
		'icon'    => isset( skrine_notice_icons()[ $icon ] ) ? $icon : 'fa-solid fa-bullhorn',
		'title'   => skrine_notice( 'title' ),
		'text'    => str_replace( "\r", '', skrine_notice( 'text' ) ),
		'date'    => skrine_notice( 'date' ),
	);
	if ( '' !== trim( skrine_notice( 'button_label' ) ) && '' !== trim( skrine_notice( 'button_url' ) ) ) {
		$cfg['button'] = array( 'label' => skrine_notice( 'button_label' ), 'url' => skrine_home_href( skrine_notice( 'button_url' ) ) );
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

add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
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

/* ---------- Appearance → Customize → Home page announcement ---------- */
function skrine_notice_clean_date( $v ) {
	$v = trim( (string) $v );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
}

add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/home-customizer-controls.php';
	$status = skrine_notice_status();
	$wp->add_section( 'skrine_notice', array(
		'title'       => 'Home page announcement',
		'priority'    => 21,
		'description' => 'A pop-up or bar on the home page for an important announcement, such as an office closure. '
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

	$add( 'on', array( 'label' => 'Show the announcement', 'type' => 'checkbox' ), function ( $v ) {
		return $v ? '1' : '';
	} );
	$add( 'layout', array( 'label' => 'Design', 'type' => 'radio', 'choices' => skrine_notice_layouts(),
		'description' => 'The pop-up asks for attention; the bar is quieter and leaves the page free to use.' ), $choice( skrine_notice_layouts() ) );
	$add( 'icon', array( 'label' => 'Small picture beside the label', 'type' => 'select', 'choices' => skrine_notice_icons() ), $choice( skrine_notice_icons() ) );
	$add( 'eyebrow', array( 'label' => 'Small red label', 'type' => 'text', 'description' => 'e.g. "Important notice". Not shown on the bar.' ), 'sanitize_text_field' );
	$add( 'title', array( 'label' => 'Heading', 'type' => 'text', 'description' => 'Required. Keep it short: one line on the bar.' ), 'sanitize_text_field' );
	$add( 'text', array( 'label' => 'Text', 'type' => 'textarea', 'description' => 'Each line is a paragraph. The bar shows only the first line.' ), 'sanitize_textarea_field' );
	$add( 'date', array( 'label' => 'Small line under the text', 'type' => 'text', 'description' => 'Optional, e.g. "Posted 3 December 2026". Not shown on the bar.' ), 'sanitize_text_field' );
	// $add( 'button_label', array( 'label' => 'Button: label', 'type' => 'text', 'description' => 'Leave empty for no button. The pop-up always has a "Close" button.' ), 'sanitize_text_field' );
	$add( 'button_label', array( 'label' => 'Button: label', 'type' => 'text', 'description' => 'Leave empty for no button: the pop-up then closes with its ✕ only. With a button, a "Close" button sits beside it.' ), 'sanitize_text_field' );
	$add( 'button_url', array( 'label' => 'Button: link', 'type' => 'text', 'description' => 'A page of this site (e.g. contact.html) or a full address; another site opens in a new tab.' ), 'skrine_home_clean_url' );
	$add( 'image', array( 'label' => 'Photo', 'description' => 'Only for "Pop-up with a photo". At least 900 × 1100 px, JPG under 300 KB.' ), 'esc_url_raw', function ( $id, $args ) use ( $wp ) {
		return new WP_Customize_Image_Control( $wp, $id, $args );
	} );
	$add( 'focus', array(
		'label'         => 'Photo: position',
		'description'   => 'Click the part of the photo that must stay in view; the small previews show how it is cropped.',
		'image_setting' => 'skrine_notice_image',
		'fallback'      => '',
		'shapes'        => array( array( 4, 5, 110, 'Laptop' ), array( 16, 9, 150, 'Phone' ) ),
	), 'skrine_lp_clean_focus', function ( $id, $args ) use ( $wp ) {
		return new Skrine_Customize_Focus_Control( $wp, $id, $args );
	} );
	$add( 'start', array( 'label' => 'Start date', 'type' => 'date', 'description' => 'Optional. Empty: from as soon as it is published.' ), 'skrine_notice_clean_date' );
	$add( 'end', array( 'label' => 'End date', 'type' => 'date', 'description' => 'Optional. It stops showing after this day. Empty: until it is switched off.' ), 'skrine_notice_clean_date' );
	$add( 'every', array( 'label' => 'How often', 'type' => 'radio', 'choices' => array(
		'once'  => 'Once: a visitor who closes it doesn\'t see it again (until it is changed)',
		'every' => 'Every visit to the home page',
	) ), $choice( array( 'once' => 1, 'every' => 1 ) ) );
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
