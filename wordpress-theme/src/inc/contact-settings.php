<?php
/**
 * Contact Us: edited in Appearance → Customize → Contact Us, with a live preview.
 *
 * The page's layout comes from the theme (content/contact.html, written by build.js from
 * contact.html). Everything inside the page is editable except the form's boxes (their names are
 * what inc/forms.php reads) and the Google map, which stays exactly as designed:
 *   [skrine_contact_text k="…"]    a line, heading or paragraph
 *   [skrine_contact_quick]         the quick-contact row under the title
 *   [skrine_contact_consent]       the sentence beside the tick box (with the link to the PDPA notice)
 *   [skrine_contact_done]          the thank-you message after sending (read by js/contact.js)
 *   [skrine_contact_directory]     "Who to contact": the departments
 *   [skrine_contact_pay]           the payment line and its PDF
 *   [skrine_contact_address]       the address beside the map
 *   [skrine_contact_directions]    the "Get directions" button
 *
 * Starting values are the design's own (content/contact-defaults.json, written by build.js).
 * Where enquiries are emailed is set elsewhere (inc/forms.php, option skrine_enquiry_to).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_contact_defaults() {
	static $d = null;
	if ( null === $d ) {
		$file = get_template_directory() . '/content/contact-defaults.json';
		$d    = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$d    = is_array( $d ) ? $d : array();
	}
	return $d;
}

/* ---------- what can be edited ---------- */
function skrine_contact_sections() {
	return array(
		'skrine_contact_top'   => array( 'Top of the page', 'The title, the paragraph under it and the row of quick contacts.' ),
		'skrine_contact_form'  => array( 'Enquiry form', 'The words around the form. The boxes people fill in stay as designed. Enquiries are emailed to the address set in Skrine → Email & forms.' ),
		'skrine_contact_dir'   => array( 'Who to contact', 'The departments beside the form, and the payment line under them.' ),
		'skrine_contact_visit' => array( 'Visit our office', 'The heading and the address beside the map. The map itself is fixed and cannot be changed here.' ),
	);
}

/* single fields: [ key, section, label, type, help ]  (type: text, textarea, url, file) */
function skrine_contact_fields() {
	return array(
		array( 'eyebrow', 'skrine_contact_top', 'Small label', 'text', '' ),
		array( 'title', 'skrine_contact_top', 'Page title', 'text', '' ),
		array( 'intro', 'skrine_contact_top', 'Paragraph under the title', 'textarea', '' ),
		array( 'form_eyebrow', 'skrine_contact_form', 'Small label', 'text', '' ),
		array( 'form_title', 'skrine_contact_form', 'Heading', 'text', '' ),
		array( 'form_note', 'skrine_contact_form', 'Note under the heading', 'textarea', '' ),
		array( 'consent', 'skrine_contact_form', 'Sentence beside the tick box', 'textarea', 'The words "Personal Data Protection Notice" become a link to that notice.' ),
		array( 'submit', 'skrine_contact_form', 'Button label', 'text', '' ),
		array( 'done', 'skrine_contact_form', 'Message after sending', 'textarea', 'Shown under the button once the enquiry has been sent.' ),
		array( 'dir_eyebrow', 'skrine_contact_dir', 'Small label', 'text', '' ),
		array( 'pay_text', 'skrine_contact_dir', 'Payment line: text', 'text', 'The words before the link.' ),
		array( 'pay_label', 'skrine_contact_dir', 'Payment line: link label', 'text', '' ),
		array( 'pay_aria', 'skrine_contact_dir', 'Payment line: link description', 'text', 'Read out by screen readers instead of the link label. Say what the link opens.' ),
		array( 'pay_file', 'skrine_contact_dir', 'Payment line: PDF', 'file', 'Choose the PDF from the Media Library (or upload it). Leave empty to use the link below.' ),
		array( 'pay_link', 'skrine_contact_dir', 'Payment line: or a link', 'url', 'Used when no PDF is chosen above. A file or page of this site, or a full address.' ),
		array( 'visit_eyebrow', 'skrine_contact_visit', 'Small label', 'text', '' ),
		array( 'visit_title', 'skrine_contact_visit', 'Heading', 'text', '' ),
		array( 'address_name', 'skrine_contact_visit', 'Address: small label', 'text', 'e.g. "Skrine".' ),
		array( 'address', 'skrine_contact_visit', 'Address', 'textarea', 'One line per line, as it should show. The first line is shown in bold.' ),
		array( 'directions_label', 'skrine_contact_visit', 'Directions button: label', 'text', '' ),
		array( 'directions_link', 'skrine_contact_visit', 'Directions button: link', 'url', 'Opens in a new tab, e.g. a Google Maps address.' ),
	);
}

/* lists: [ key, section, label, help, item fields, title field ] */
function skrine_contact_lists() {
	return array(
		array( 'quick', 'skrine_contact_top', 'Quick contacts', 'Each: a small label, the text shown and where it goes. Phone: tel:+60320813999. Email: mailto:name@skrine.com. "#visit" jumps to the address further down.', array(
			'label' => array( 'Small label', 'text' ),
			'text'  => array( 'Text shown', 'text' ),
			'link'  => array( 'Link', 'url' ),
		), 'label' ),
		array( 'depts', 'skrine_contact_dir', 'Departments', 'Details: one per line, as: Label | value | small note (optional), e.g. Tel | +603 2081 3999. Email addresses and phone numbers become links (fax numbers do not). Words in (brackets) are shown lighter.', array(
			'title'   => array( 'Heading', 'text' ),
			'sub'     => array( 'Line under the heading', 'text' ),
			'details' => array( 'Details (one per line: Label | value | note)', 'textarea' ),
		), 'title' ),
	);
}

/* ---------- reading the values ---------- */
function skrine_contact( $key ) {
	$d   = skrine_contact_defaults();
	$def = isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '';
	return (string) skrine_get_mod( 'skrine_contact_' . $key, $def );
}

function skrine_contact_list( $key ) {
	$d   = skrine_contact_defaults();
	$raw = skrine_get_mod( 'skrine_contact_' . $key, null );
	$v   = null === $raw ? ( isset( $d[ $key ] ) ? $d[ $key ] : array() ) : json_decode( (string) $raw, true );
	return is_array( $v ) ? array_values( array_filter( $v, 'is_array' ) ) : array();
}

/* the payment PDF: the file chosen, else the link; the design's own PDF ("files/…") is in the theme */
function skrine_contact_pay_href() {
	$u = trim( skrine_contact( 'pay_file' ) );
	if ( '' === $u ) {
		$u = trim( skrine_contact( 'pay_link' ) );
	}
	if ( '' === $u ) {
		return '';
	}
	if ( ! preg_match( '#^([a-z][a-z0-9+.-]*:|//|/|\#|\?)#i', $u ) && false === strpos( $u, '..' ) && is_file( get_template_directory() . '/' . $u ) ) {
		return get_template_directory_uri() . '/' . $u;
	}
	return skrine_home_href( $u );
}

/* one detail of a department: "Label | value | note" → <div><dt>…</dt><dd>…</dd></div> */
function skrine_contact_detail( $line ) {
	$p     = array_map( 'trim', explode( '|', $line, 3 ) );
	$label = count( $p ) > 1 ? $p[0] : '';
	$value = count( $p ) > 1 ? $p[1] : $p[0];
	$note  = isset( $p[2] ) ? $p[2] : '';
	if ( is_email( $value ) ) {
		$dd = '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>';
	} elseif ( preg_match( '/^\+?[\d\s-]{7,}$/', $value ) && ! preg_match( '/fax/i', $label ) ) {
		$dd = '<a href="' . esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $value ) ) . '">' . esc_html( $value ) . '</a>';
	} else {
		// "(extension)" is shown lighter
		$dd = preg_replace( '/\([^()]*\)/', '<em>$0</em>', esc_html( $value ) );
	}
	if ( '' !== $note ) {
		$dd .= ' <small>' . esc_html( $note ) . '</small>';
	}
	return '<div><dt>' . esc_html( $label ) . '</dt><dd>' . $dd . '</dd></div>';
}

/* ---------- the shortcodes ---------- */
add_shortcode( 'skrine_contact_text', function ( $atts ) {
	$k = isset( $atts['k'] ) ? sanitize_key( $atts['k'] ) : '';
	foreach ( skrine_contact_fields() as $f ) {
		if ( $f[0] === $k ) {
			// a paragraph keeps its line breaks
			return 'textarea' === $f[3] ? nl2br( esc_html( trim( skrine_contact( $k ) ) ), false ) : esc_html( skrine_contact( $k ) );
		}
	}
	return '';
} );

add_shortcode( 'skrine_contact_quick', function () {
	$out = '';
	foreach ( skrine_contact_list( 'quick' ) as $q ) {
		$q = $q + array( 'label' => '', 'text' => '', 'link' => '' );
		if ( '' === trim( $q['label'] . $q['text'] ) ) {
			continue;
		}
		$href = skrine_home_href( $q['link'] );
		$out .= '<li><span>' . esc_html( $q['label'] ) . '</span>'
			. ( '' !== $href ? '<a href="' . esc_url( $href ) . '">' . esc_html( $q['text'] ) . '</a>' : esc_html( $q['text'] ) )
			. '</li>' . "\n";
	}
	return $out;
} );

add_shortcode( 'skrine_contact_consent', function () {
	$link = '<a href="' . esc_url( skrine_home_href( 'pdpa-notice.html' ) ) . '">Personal Data Protection Notice</a>';
	return preg_replace( '/Personal Data Protection Notice/', $link, esc_html( trim( skrine_contact( 'consent' ) ) ), 1 );
} );

add_shortcode( 'skrine_contact_done', function () {
	// printed inside the form's data-done="…"
	return esc_attr( trim( preg_replace( '/\s+/', ' ', skrine_contact( 'done' ) ) ) );
} );

add_shortcode( 'skrine_contact_directory', function () {
	$out = '';
	foreach ( skrine_contact_list( 'depts' ) as $c ) {
		$c = $c + array( 'title' => '', 'sub' => '', 'details' => '' );
		if ( '' === trim( $c['title'] . $c['details'] ) ) {
			continue;
		}
		$rows = '';
		foreach ( skrine_lines( $c['details'] ) as $line ) {
			$rows .= skrine_contact_detail( $line );
		}
		$out .= '<section class="ct-dept">'
			. '<h3>' . esc_html( $c['title'] ) . '</h3>'
			. ( '' !== trim( $c['sub'] ) ? '<p class="ct-dept-sub">' . esc_html( $c['sub'] ) . '</p>' : '' )
			. ( $rows ? '<dl>' . $rows . '</dl>' : '' )
			. '</section>' . "\n";
	}
	return $out;
} );

add_shortcode( 'skrine_contact_pay', function () {
	$text = esc_html( trim( skrine_contact( 'pay_text' ) ) );
	$href = skrine_contact_pay_href();
	if ( '' === $href ) {
		return $text;
	}
	$aria = trim( skrine_contact( 'pay_aria' ) );
	return ( '' !== $text ? $text . ' ' : '' )
		. '<a href="' . esc_url( $href ) . '" target="_blank" rel="noopener"' . ( '' !== $aria ? ' aria-label="' . esc_attr( $aria ) . '"' : '' ) . '>'
		. esc_html( skrine_contact( 'pay_label' ) ) . ' <i class="fa-solid fa-file-pdf" aria-hidden="true"></i></a>';
} );

add_shortcode( 'skrine_contact_address', function () {
	$lines = skrine_lines( skrine_contact( 'address' ) );
	if ( ! $lines ) {
		return '';
	}
	return '<strong>' . esc_html( array_shift( $lines ) ) . '</strong>' . "\n" . implode( "<br>\n", array_map( 'esc_html', $lines ) );
} );

add_shortcode( 'skrine_contact_directions', function () {
	$url = trim( skrine_contact( 'directions_link' ) );
	if ( '' === $url ) {
		return '';
	}
	return '<a class="btn btn--solid" href="' . esc_url( skrine_home_href( $url ) ) . '" target="_blank" rel="noopener">'
		. esc_html( skrine_contact( 'directions_label' ) ) . ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>';
} );

/* ---------- Appearance → Customize → Contact Us ---------- */
function skrine_contact_url() {
	$page = get_page_by_path( 'contact' );
	return $page ? get_permalink( $page ) : home_url( '/contact.html' );
}

add_action( 'customize_register', function ( $wp ) {
	require_once get_template_directory() . '/inc/home-customizer-controls.php';
	$wp->add_panel( 'skrine_contact', array(
		'title'       => 'Contact Us',
		'priority'    => 24,
		'description' => 'The Contact Us page. Changes show in the preview on the right; nothing is public until you press Publish. The map is fixed.',
	) );
	$n = 0;
	foreach ( skrine_contact_sections() as $id => $s ) {
		$wp->add_section( $id, array( 'title' => $s[0], 'description' => $s[1], 'panel' => 'skrine_contact', 'priority' => 10 + $n++ ) );
	}
	$d        = skrine_contact_defaults();
	$p        = 0;
	$sanitize = array(
		'text'     => 'sanitize_text_field',
		'textarea' => 'sanitize_textarea_field',
		'url'      => 'skrine_home_clean_url',
		'file'     => 'esc_url_raw',
	);
	foreach ( skrine_contact_fields() as $f ) {
		list( $key, $section, $label, $type, $help ) = $f;
		$id = 'skrine_contact_' . $key;
		$wp->add_setting( $id, array(
			'default'           => isset( $d['texts'][ $key ] ) ? $d['texts'][ $key ] : '',
			'sanitize_callback' => $sanitize[ $type ],
		) );
		$args = array(
			'label'       => $label,
			'description' => $help,
			'section'     => $section,
			'priority'    => 10 * $p++,
		);
		if ( 'file' === $type ) {
			$wp->add_control( new WP_Customize_Upload_Control( $wp, $id, $args ) );
		} else {
			$wp->add_control( $id, $args + array( 'type' => 'textarea' === $type ? 'textarea' : 'text' ) );
		}
	}
	foreach ( skrine_contact_lists() as $l ) {
		list( $key, $section, $label, $help, $schema, $title_field ) = $l;
		$id = 'skrine_contact_' . $key;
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
			// after the section's first fields: the quick contacts under the paragraph, the departments under the small label
			'priority'    => 'quick' === $key ? 25 : 95,
			'schema'      => $schema,
			'title_field' => $title_field,
		) ) );
	}
} );

/* the Customizer shows the Contact Us page while the Contact Us panel is open */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_add_inline_script( 'customize-controls', '(function (api) {
  api.bind("ready", function () {
    api.panel("skrine_contact", function (panel) {
      panel.expanded.bind(function (open) {
        var url = ' . wp_json_encode( skrine_contact_url() ) . ';
        if (open && api.previewer.previewUrl() !== url) api.previewer.previewUrl.set(url);
      });
    });
  });
})(wp.customize);' );
}, 20 );

/* a direct way in: Skrine → Contact Us, and a note on the Contact Us page's edit screen */
function skrine_contact_customize_link() {
	return admin_url( 'customize.php?autofocus[panel]=skrine_contact&url=' . rawurlencode( skrine_contact_url() ) );
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Edit Contact Us', 'Contact Us', 'edit_theme_options', 'skrine-contact', '__return_null' );
}, 18 );
add_action( 'admin_init', function () {
	// the redirect has to run before any output
	if ( isset( $_GET['page'] ) && 'skrine-contact' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( skrine_contact_customize_link() );
		exit;
	}
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	global $post;
	if ( ! $screen || 'post' !== $screen->base || ! $post || 'page' !== $post->post_type || 'contact' !== $post->post_name ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Contact Us is edited in the Customizer, with a live preview:</strong> '
		. '<a class="button button-primary" href="' . esc_url( skrine_contact_customize_link() ) . '">Edit Contact Us</a>.</p></div>';
} );
