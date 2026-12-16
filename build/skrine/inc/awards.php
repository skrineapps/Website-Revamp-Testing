<?php
/**
 * The Awards page (2.28.0), wp-admin → Awards.
 *
 * - Awards → Directories: the directories on the Awards page (Chambers Asia-Pacific, Legal 500 Asia Pacific …),
 *   each with its write-up, badge, latest accolade and position. A directory with no honours is still shown
 *   (e.g. Global Arbitration Review (GAR) 100).
 * - Awards → All Awards: the honours, one post each, with its own page award.html?d=<directory>&e=<honour>:
 *   the title, the write-up, the "Published on" date and the year, ticked into one directory.
 *
 * The pages are drawn by the design's script (js/awards.js), which reads window.SKRINE_AWARDS (the "awards"
 * data set, inc/data.php): [ { slug, name, about, badge, accolade, year, entries: [ { slug, title, year, date, body } ] } ].
 * Until the awards are imported (Skrine → Import → Awards), the design's own js/awards-data.js is used.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- an honour's fields (skrine_fields in inc/content-types.php) ---------- */
function skrine_award_fields() {
	return array(
		'year' => array( 'Year', 'text', 'The year it is for, e.g. "2027" for Chambers Asia-Pacific 2027 (published in December 2026). Shown large beside it in the directory\'s list. Leave empty to use the year in the title, else the year of its date.' ),
	);
}

/* ---------- Directories ---------- */
add_action( 'init', function () {
	register_taxonomy( 'skrine_award_dir', array( 'skrine_award' ), array(
		'labels'            => array( 'name' => 'Directories', 'singular_name' => 'Directory', 'add_new_item' => 'Add Directory', 'edit_item' => 'Edit Directory', 'search_items' => 'Search Directories', 'menu_name' => 'Directories', 'back_to_items' => '← Back to Directories' ),
		'description'       => 'The directories on the Awards page. Each honour (Awards → All Awards) is ticked into one.',
		'hierarchical'      => true,   // ticked from a list on the honour, not typed
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => false,
	) );
}, 11 );

// a directory's details: [ meta key, label, help, kind ]
function skrine_award_dir_meta() {
	return array(
		array( 'skrine_about', 'About the directory', 'Shown under its name when it is chosen on the Awards page, e.g. "The Chambers Asia-Pacific Guide ranks the best lawyers and law firms …".', 'textarea' ),
		array( 'skrine_badge', 'Badge', 'The directory\'s badge or logo (PNG or JPG, about 400 px wide). Shown beside its name and at the top of each honour\'s page.', 'image' ),
		array( 'skrine_accolade', 'Latest accolade', 'Under its name in the list, e.g. "Leading Firm" or "Top Tier Firm".', 'text' ),
		array( 'skrine_ayear', 'Year of the accolade', 'Shown after the accolade, e.g. "2027". Optional.', 'text' ),
		array( 'skrine_order', 'Position', 'Optional number: lower comes first on the Awards page. Without one, directories follow in the order they were added.', 'text' ),
	);
}

function skrine_award_badge_url( $v ) {
	$v = (string) $v;
	if ( ctype_digit( $v ) ) {
		$url = wp_get_attachment_url( (int) $v );
		return $url ? $url : '';
	}
	return $v;   // a design image in the theme ("images/awards/…"), as the design's script reads it
}

function skrine_award_dir_input( $m, $v ) {
	$id   = esc_attr( $m[0] );
	$name = esc_attr( $m[0] );
	if ( 'textarea' === $m[3] ) {
		return '<textarea id="' . $id . '" name="' . $name . '" rows="4">' . esc_textarea( $v ) . '</textarea>';
	}
	if ( 'image' === $m[3] ) {
		$url = skrine_award_badge_url( $v );
		if ( $url && ! preg_match( '#^(https?:)?//#', $url ) ) {
			$url = trailingslashit( get_template_directory_uri() ) . $url;
		}
		return '<div class="skrine-badge-pick">'
			. '<img src="' . esc_url( $url ) . '" alt="" style="display:' . ( $url ? 'block' : 'none' ) . ';max-width:140px;max-height:110px;margin:0 0 8px;padding:8px;background:#fff;border:1px solid #dcdcde;border-radius:8px">'
			. '<input type="hidden" id="' . $id . '" name="' . $name . '" value="' . esc_attr( $v ) . '">'
			. '<button type="button" class="button skrine-badge-choose">' . ( $url ? 'Change badge' : 'Choose badge' ) . '</button> '
			. '<button type="button" class="button-link skrine-badge-clear" style="display:' . ( $url ? 'inline' : 'none' ) . '">Remove</button>'
			. '</div>';
	}
	return '<input type="text" id="' . $id . '" name="' . $name . '" value="' . esc_attr( $v ) . '">';
}

add_action( 'skrine_award_dir_add_form_fields', function () {
	wp_nonce_field( 'skrine_award_dir', 'skrine_award_dir_nonce' );
	foreach ( skrine_award_dir_meta() as $m ) {
		echo '<div class="form-field"><label for="' . esc_attr( $m[0] ) . '">' . esc_html( $m[1] ) . '</label>'
			. skrine_award_dir_input( $m, '' ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
			. '<p>' . esc_html( $m[2] ) . '</p></div>';
	}
} );
add_action( 'skrine_award_dir_edit_form_fields', function ( $term ) {
	wp_nonce_field( 'skrine_award_dir', 'skrine_award_dir_nonce' );
	foreach ( skrine_award_dir_meta() as $m ) {
		$v = (string) get_term_meta( $term->term_id, $m[0], true );
		echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( $m[0] ) . '">' . esc_html( $m[1] ) . '</label></th><td>'
			. skrine_award_dir_input( $m, $v ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
			. '<p class="description">' . esc_html( $m[2] ) . '</p></td></tr>';
	}
} );
function skrine_award_dir_save( $term_id ) {
	if ( ! isset( $_POST['skrine_award_dir_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['skrine_award_dir_nonce'] ), 'skrine_award_dir' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	foreach ( skrine_award_dir_meta() as $m ) {
		$v = isset( $_POST[ $m[0] ] ) ? wp_unslash( $_POST[ $m[0] ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$v = 'textarea' === $m[3] ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		if ( 'skrine_order' === $m[0] ) {
			$v = ctype_digit( $v ) ? (string) (int) $v : '';
		}
		update_term_meta( $term_id, $m[0], $v );
	}
	skrine_bump_data();
}
add_action( 'created_skrine_award_dir', 'skrine_award_dir_save' );
add_action( 'edited_skrine_award_dir', 'skrine_award_dir_save' );

// the badge's "Choose badge" button: the Media Library
add_action( 'admin_enqueue_scripts', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'skrine_award_dir' !== $screen->taxonomy ) {
		return;
	}
	wp_enqueue_media();
	wp_add_inline_script( 'media-editor', '(function ($) {
		$(document).on("click", ".skrine-badge-choose", function (e) {
			e.preventDefault();
			var box = $(this).closest(".skrine-badge-pick");
			var frame = wp.media({ title: "Choose the badge", button: { text: "Use this badge" }, library: { type: "image" }, multiple: false });
			frame.on("select", function () {
				var a = frame.state().get("selection").first().toJSON();
				box.find("input[type=hidden]").val(a.id);
				box.find("img").attr("src", (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url)).show();
				box.find(".skrine-badge-choose").text("Change badge");
				box.find(".skrine-badge-clear").show();
			});
			frame.open();
		});
		$(document).on("click", ".skrine-badge-clear", function (e) {
			e.preventDefault();
			var box = $(this).closest(".skrine-badge-pick");
			box.find("input[type=hidden]").val("");
			box.find("img").attr("src", "").hide();
			box.find(".skrine-badge-choose").text("Choose badge");
			$(this).hide();
		});
		/* the Add form is sent without reloading: clear the badge with the other boxes */
		$(document).ajaxComplete(function (ev, xhr, o) {
			if (o && o.data && String(o.data).indexOf("action=add-tag") !== -1) $(".skrine-badge-clear:visible").trigger("click");
		});
	})(jQuery);' );
} );

// the list of directories: the badge beside the name
add_filter( 'manage_edit-skrine_award_dir_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		if ( 'name' === $k ) {
			$out['skrine_badge'] = 'Badge';
		}
		$out[ $k ] = $v;
	}
	unset( $out['description'] );
	$out['posts'] = 'Honours';
	return $out;
} );
add_filter( 'manage_skrine_award_dir_custom_column', function ( $html, $col, $term_id ) {
	if ( 'skrine_badge' !== $col ) {
		return $html;
	}
	$url = skrine_award_badge_url( get_term_meta( $term_id, 'skrine_badge', true ) );
	if ( $url && ! preg_match( '#^(https?:)?//#', $url ) ) {
		$url = trailingslashit( get_template_directory_uri() ) . $url;
	}
	return $url ? '<img src="' . esc_url( $url ) . '" alt="" style="max-width:56px;max-height:44px">' : '';
}, 10, 3 );

/* the directories, in order */
function skrine_award_dirs() {
	$terms = get_terms( array( 'taxonomy' => 'skrine_award_dir', 'hide_empty' => false ) );
	$terms = is_array( $terms ) ? $terms : array();
	usort( $terms, function ( $a, $b ) {
		$oa = get_term_meta( $a->term_id, 'skrine_order', true );
		$ob = get_term_meta( $b->term_id, 'skrine_order', true );
		$oa = '' === (string) $oa ? PHP_INT_MAX : (int) $oa;
		$ob = '' === (string) $ob ? PHP_INT_MAX : (int) $ob;
		return $oa === $ob ? $a->term_id - $b->term_id : ( $oa < $ob ? -1 : 1 );
	} );
	return $terms;
}

/* an honour's year: its Year box, else a year at the start of the title, else the year of its date */
function skrine_award_year( $p ) {
	$y = trim( (string) skrine_meta( $p->ID, 'year' ) );
	if ( '' === $y && preg_match( '/^((?:19|20)\d\d)\b/', $p->post_title, $m ) ) {
		$y = $m[1];
	}
	return '' !== $y ? $y : get_the_date( 'Y', $p );
}

/* ---------- the data for the design's script (the "awards" data set, inc/data.php) ---------- */
function skrine_awards_data() {
	$dirs = array();
	$at   = array();
	foreach ( skrine_award_dirs() as $t ) {
		$m       = function ( $k ) use ( $t ) { return (string) get_term_meta( $t->term_id, $k, true ); };
		$at[ $t->term_id ] = count( $dirs );
		$dirs[]  = array(
			'slug'     => $t->slug,
			'name'     => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'about'    => $m( 'skrine_about' ),
			'badge'    => skrine_award_badge_url( $m( 'skrine_badge' ) ),
			'accolade' => $m( 'skrine_accolade' ),
			'year'     => $m( 'skrine_ayear' ),
			'entries'  => array(),
		);
	}
	$posts = get_posts( array( 'post_type' => 'skrine_award', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => array( 'date' => 'DESC', 'menu_order' => 'ASC' ), 'suppress_filters' => true ) );
	$rows  = array();
	foreach ( $posts as $i => $p ) {
		$dir = get_the_terms( $p->ID, 'skrine_award_dir' );
		if ( ! $dir || is_wp_error( $dir ) || ! isset( $at[ $dir[0]->term_id ] ) ) {
			continue;   // not in a directory yet: not shown
		}
		$rows[] = array( $at[ $dir[0]->term_id ], $i, array(
			'slug'  => $p->post_name ? $p->post_name : (string) $p->ID,
			'title' => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
			'year'  => skrine_award_year( $p ),
			'date'  => get_the_date( 'j F Y', $p ),
			'body'  => skrine_body( $p ),
		) );
	}
	// newest year first; within a year, newest date first (then their order in the list)
	usort( $rows, function ( $a, $b ) {
		$ya = (int) $a[2]['year'];
		$yb = (int) $b[2]['year'];
		return $ya === $yb ? $a[1] - $b[1] : ( $yb < $ya ? -1 : 1 );
	} );
	$used = array();
	foreach ( $rows as $r ) {
		// a name repeated within a directory: "-2", "-3" …
		$base = $r[2]['slug'];
		for ( $n = 2; isset( $used[ $r[0] ][ $r[2]['slug'] ] ); $n++ ) {
			$r[2]['slug'] = $base . '-' . $n;
		}
		$used[ $r[0] ][ $r[2]['slug'] ] = true;
		$dirs[ $r[0] ]['entries'][] = $r[2];
	}
	return array( 'SKRINE_AWARDS' => $dirs );
}

/* ---------- the old site's addresses ----------
   /profile/award/<directory> → the Awards page with it chosen; /profile/award/<directory>/<…>/<honour> → its page.
   The honours kept their old address's last part (made web-safe: "–" and the like become "-"). */
function skrine_award_old_url( $seg ) {
	$dir = isset( $seg[2] ) ? sanitize_title( $seg[2] ) : '';
	$t   = $dir ? get_term_by( 'slug', $dir, 'skrine_award_dir' ) : false;
	if ( ! $t ) {
		return '';
	}
	if ( count( $seg ) < 4 ) {
		return home_url( 'awards.html?d=' . rawurlencode( $t->slug ) );
	}
	$old = strtolower( remove_accents( (string) end( $seg ) ) );
	$old = trim( preg_replace( '/[^a-z0-9]+/', '-', str_replace( array( "\u{2019}", "'", '.' ), '', $old ) ), '-' );
	$map = array();
	foreach ( get_posts( array( 'post_type' => 'skrine_award', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true, 'tax_query' => array( array( 'taxonomy' => 'skrine_award_dir', 'field' => 'term_id', 'terms' => $t->term_id ) ) ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		$map[ $p->post_name ] = $p->post_name;
	}
	$hit = $old ? skrine_match_slug( $old, $map ) : '';
	return $hit
		? home_url( 'award.html?d=' . rawurlencode( $t->slug ) . '&e=' . rawurlencode( $hit ) )
		: home_url( 'awards.html?d=' . rawurlencode( $t->slug ) );
}

/* ---------- the list in wp-admin: newest first ---------- */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'skrine_award' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', array( 'date' => 'DESC', 'menu_order' => 'ASC' ) );
	}
} );

// "Year" in the list of honours
add_filter( 'manage_skrine_award_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'title' === $k ) {
			$out['skrine_year'] = 'Year';
		}
	}
	return $out;
} );
add_action( 'manage_skrine_award_posts_custom_column', function ( $col, $id ) {
	if ( 'skrine_year' === $col ) {
		echo esc_html( skrine_award_year( get_post( $id ) ) );
	}
}, 10, 2 );

/* An honour's address is its directory and its own name (/our-story/awards/chambers-asia-pacific/2027), so two
   directories can each have a "2027": WordPress would otherwise rename the second to "2027-2". Within one
   directory, a repeated name gets "-2", "-3" … on the page (skrine_awards_data). */
add_filter( 'wp_unique_post_slug', function ( $slug, $post_id, $status, $type, $parent, $original ) {
	return 'skrine_award' === $type && '' !== (string) $original ? $original : $slug;
}, 10, 6 );

/* the Directories screens: no "Parent" or "Description" boxes (a directory has neither; "About the directory" is
   its text on the page) */
function skrine_award_dir_tidy() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'skrine_award_dir' !== $screen->taxonomy ) {
		return;
	}
	echo '<style>.term-parent-wrap, .term-description-wrap { display: none !important; }</style>' . "\n";
}
add_action( 'admin_head-edit-tags.php', 'skrine_award_dir_tidy' );
add_action( 'admin_head-term.php', 'skrine_award_dir_tidy' );
