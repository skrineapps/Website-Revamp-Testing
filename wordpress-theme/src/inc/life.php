<?php
/**
 * Life at Skrine stories (wp-admin → Life at Skrine): the talks on Professional Development, and the
 * stories on Skrine Dragons, Sports & Social, Social Responsibility and Skrine Awards.
 *
 * Each story has its own page, life-story.html?n=<address>, drawn by the design's js/life-story.js
 * (title, date, featured image at the top, write-up, video, photo gallery, "more stories").
 * 2.30.0: except the talks: Professional Development lists them as they are, with no page of their own
 * (an old talk address opens Professional Development). And any story can be ticked "Archive": like an
 * archived alert or news story, it leaves its section page, Careers and search and is listed in the Archive
 * (inc/archive.php), where it still opens its own page (a talk: listed, nothing to open).
 * Each section page lists its stories with js/life.js: the newest first and featured at the top,
 * unless a story is ticked "Feature at the top of its page".
 * WordPress hands both scripts the stories in the same shape as js/life-data.js and js/life-full-data.js.
 *
 * The content type itself is in inc/content-types.php (skrine_life); its fields are here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* section key (as in js/life-data.js) => its name; the page each lists on is in js/life-story.js */
function skrine_life_sections() {
	return array(
		'development'    => 'Professional Development (Recent talks)',
		'dragons'        => 'Skrine Dragons',
		'socials'        => 'Sports & Social',
		'responsibility' => 'Social Responsibility',
		'awards'         => 'Skrine Awards',
	);
}

function skrine_life_fields() {
	return array(
		'section'     => array( 'Section', 'select', '', skrine_life_sections() ),
		'featured'    => array( 'Featured', 'checkbox', 'Feature at the top of its page (as "Latest"). Leave unticked to feature the newest story, which is the usual way; if several are ticked, the newest of them is featured' ),
		'unlisted'    => array( 'Hide from the list', 'checkbox', 'Not listed on its section page (its own page still opens, e.g. when linked from elsewhere)' ),
		// 2.30.0
		'archived'    => array( 'Archive', 'checkbox', 'Move to the Archive: no longer on its section page, Careers or search, kept in the Archive\'s list under "Life at Skrine"; its page still opens (a talk is listed only). Untick to bring it back. Also: "Archive" / "Restore" under its title in the list.' ),
		'image_focus' => array( 'Photo position', 'focus', 'Click the part of the featured image that must stay in view on the cards; the previews show how they crop it. Set the photo itself under "Featured image" (on the right).' ),
		// (the same guidance as News' gallery)
		'gallery'     => array( 'Photo gallery', 'gallery', 'Shown under the write-up, with a full-screen viewer, when there are two or more photos. Recommended: 4 to 12 photos (up to 20 is fine). Each at least 1600 px on the long side (2000 px is ideal), JPG under 500 KB; portrait and landscape can be mixed. Leave out near-duplicates and blurred shots. Drag to change the order.' ),
		'videos'      => array( 'Videos', 'lines', 'Optional, shown under the write-up. One video per line: paste its YouTube or Vimeo link as it is (e.g. https://www.youtube.com/watch?v=abc123, https://youtu.be/abc123, a Shorts link, or YouTube → Share → Embed code).' ),
	);
}

/* a video as pasted (a YouTube watch / youtu.be / Shorts / embed link, an embed code, or a Vimeo link) → the address
   the story page plays in its frame; anything else is left out */
function skrine_life_video( $line ) {
	$line = html_entity_decode( trim( (string) $line ), ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '#src=["\']([^"\']+)["\']#i', $line, $m ) ) { // a pasted <iframe …> embed code
		$line = $m[1];
	}
	if ( preg_match( '#^(?:https?:)?//(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtube-nocookie\.com/embed/|youtu\.be/)([A-Za-z0-9_-]{11})#i', $line, $m ) ) {
		return 'https://www.youtube.com/embed/' . $m[1];
	}
	if ( preg_match( '#^(?:https?:)?//(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)#i', $line, $m ) ) {
		return 'https://player.vimeo.com/video/' . $m[1];
	}
	return '';
}

/* the story's page address (?n=…): its slug, kept clean of emoji and accents */
function skrine_life_slug( $p ) {
	return preg_match( '/^[a-z0-9-]+$/', (string) $p->post_name ) ? $p->post_name : skrine_slugify( $p->post_title );
}

/* a new story gets a clean address from its title (WordPress would keep an emoji as %f0%9f…) */
add_filter( 'wp_insert_post_data', function ( $data, $postarr ) {
	if ( 'skrine_life' !== $data['post_type'] || '' === trim( (string) $data['post_title'] ) ) {
		return $data;
	}
	$name = (string) $data['post_name'];
	if ( '' === $name || false !== strpos( $name, '%' ) ) {
		$slug = skrine_slugify( wp_unslash( $data['post_title'] ) );
		if ( '' !== $slug ) {
			$data['post_name'] = wp_unique_post_slug( $slug, isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0, 'publish', 'skrine_life', 0 );
		}
	}
	return $data;
}, 10, 2 );

/* ---------- the data: same shape as js/life-data.js (SKRINE_LIFE) and js/life-full-data.js (SKRINE_LIFE_FULL) ---------- */
function skrine_life_data() {
	$lists = array_fill_keys( array_keys( skrine_life_sections() ), array() );
	$full  = array();
	foreach ( skrine_query( 'skrine_life' ) as $p ) {
		$section = skrine_meta( $p->ID, 'section' );
		if ( ! isset( $lists[ $section ] ) ) {
			$section = 'development';
		}
		$slug = skrine_life_slug( $p );
		$item = array(
			'title' => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
			'date'  => get_the_date( 'Y-m-d', $p ),
			'image' => skrine_thumb( $p->ID ),
			'slug'  => $slug,
		);
		$focus = (string) skrine_meta( $p->ID, 'image_focus' );
		if ( preg_match( '/^\d{1,3}% \d{1,3}%$/', $focus ) ) {
			$item['focus'] = $focus;
		}
		if ( skrine_meta( $p->ID, 'featured' ) ) {
			$item['featured'] = true;
		}
		// 2.31.0: an archived story leaves its section's list (it is in the Archive, inc/archive.php); its page still opens
		// if ( ! skrine_meta( $p->ID, 'unlisted' ) ) {
		if ( ! skrine_meta( $p->ID, 'unlisted' ) && ! skrine_meta( $p->ID, 'archived' ) ) {
			$lists[ $section ][] = $item;
		}
		$gallery = array();
		foreach ( array_filter( array_map( 'absint', explode( ',', (string) skrine_meta( $p->ID, 'gallery' ) ) ) ) as $aid ) {
			$u = wp_get_attachment_image_url( $aid, '1536x1536' ); // sharp in the full-screen viewer, still light for the grid
			if ( $u ) {
				$gallery[] = $u;
			}
		}
		$videos = array_values( array_filter( array_map( 'skrine_life_video', skrine_lines( skrine_meta( $p->ID, 'videos' ) ) ) ) );
		$full[ $slug ] = array(
			'slug'    => $slug,
			'section' => $section,
			'title'   => $item['title'],
			'date'    => $item['date'],
			'image'   => $item['image'],
			'hero'    => skrine_thumb( $p->ID, '1536x1536' ), // the featured image, at the top of the story
			'gallery' => $gallery,
			'videos'  => $videos,
			'body'    => trim( $p->post_content ) !== '' ? array( skrine_body( $p ) ) : array(),
		);
	}
	return array( 'SKRINE_LIFE' => $lists, 'SKRINE_LIFE_FULL' => (object) $full );
}

/* a section's stories as plain links inside the list's box, for search engines and visitors without
   JavaScript; js/life.js replaces it with the designed list */
add_shortcode( 'skrine_life_list', function ( $atts ) {
	$atts = shortcode_atts( array( 'section' => 'development' ), $atts );
	if ( ! skrine_type_ready( 'skrine_life' ) ) {
		return '<p>Loading stories…</p>';
	}
	$data  = skrine_data_set( 'life' );
	$items = isset( $data['SKRINE_LIFE'][ $atts['section'] ] ) ? $data['SKRINE_LIFE'][ $atts['section'] ] : array();
	if ( ! $items ) {
		return '';
	}
	$out = '<ul class="life-plain">';
	foreach ( $items as $it ) {
		// 2.30.0: the talks have no page of their own
		if ( 'development' === $atts['section'] ) {
			$out .= '<li>' . esc_html( $it['title'] ) . ' <time datetime="' . esc_attr( $it['date'] ) . '">' . esc_html( mysql2date( 'j M Y', $it['date'] ) ) . '</time></li>';
			continue;
		}
		$out .= '<li><a href="' . esc_url( home_url( 'life-story.html?n=' . rawurlencode( $it['slug'] ) ) ) . '">' . esc_html( $it['title'] ) . '</a> <time datetime="' . esc_attr( $it['date'] ) . '">' . esc_html( mysql2date( 'j M Y', $it['date'] ) ) . '</time></li>';
	}
	return $out . '</ul>';
} );

/* ---------- wp-admin: the section in the list, and a filter by section ---------- */
add_filter( 'manage_skrine_life_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'title' === $k ) {
			$out['skrine_section'] = 'Section';
		}
	}
	return $out;
} );
add_action( 'manage_skrine_life_posts_custom_column', function ( $col, $id ) {
	if ( 'skrine_section' !== $col ) {
		return;
	}
	$s = skrine_life_sections();
	$k = skrine_meta( $id, 'section' );
	echo esc_html( isset( $s[ $k ] ) ? $s[ $k ] : '—' );
	echo skrine_meta( $id, 'featured' ) ? ' · <strong>Featured</strong>' : '';
	echo skrine_meta( $id, 'unlisted' ) ? ' · Hidden from the list' : '';
	echo skrine_meta( $id, 'archived' ) ? ' · <strong>Archived</strong> (in the Archive)' : '';
}, 10, 2 );
add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'skrine_life' !== $type ) {
		return;
	}
	$cur = isset( $_GET['skrine_section'] ) ? sanitize_key( $_GET['skrine_section'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<select name="skrine_section"><option value="">All sections</option>';
	foreach ( skrine_life_sections() as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select>';
	// 2.30.0: on the website / archived
	$st = isset( $_GET['skrine_archived'] ) ? sanitize_key( $_GET['skrine_archived'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<select name="skrine_archived"><option value="">On their pages and archived</option>'
		. '<option value="live"' . selected( $st, 'live', false ) . '>On their pages</option>'
		. '<option value="archived"' . selected( $st, 'archived', false ) . '>Archived</option></select>';
} );
add_action( 'pre_get_posts', function ( $q ) {
	// if ( ! is_admin() || ! $q->is_main_query() || 'skrine_life' !== $q->get( 'post_type' ) || empty( $_GET['skrine_section'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! is_admin() || ! $q->is_main_query() || 'skrine_life' !== $q->get( 'post_type' ) ) {
		return;
	}
	$mq = array();
	if ( ! empty( $_GET['skrine_section'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$mq[] = array( 'key' => '_sk_section', 'value' => sanitize_key( $_GET['skrine_section'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	$st = isset( $_GET['skrine_archived'] ) ? sanitize_key( $_GET['skrine_archived'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'archived' === $st ) {
		$mq[] = array( 'key' => '_sk_archived', 'value' => '1' );
	} elseif ( 'live' === $st ) {
		$mq[] = array( 'relation' => 'OR', array( 'key' => '_sk_archived', 'compare' => 'NOT EXISTS' ), array( 'key' => '_sk_archived', 'value' => '1', 'compare' => '!=' ) );
	}
	if ( $mq ) {
		$q->set( 'meta_query', $mq );
	}
} );

/* 2.30.0: "Archive" / "Restore to the website" under a story's title, and as bulk actions on the list */
function skrine_life_set_archived( $id, $on ) {
	if ( 'skrine_life' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return false;
	}
	if ( $on ) {
		update_post_meta( $id, '_sk_archived', '1' );
	} else {
		delete_post_meta( $id, '_sk_archived' );
	}
	clean_post_cache( $id );
	// the site's copy of the stories is refreshed, as when a story is saved (inc/data.php)
	skrine_bump_data();
	return true;
}
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'skrine_life' !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
		return $actions;
	}
	$on  = (bool) skrine_meta( $post->ID, 'archived' );
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=skrine_life_archive&post=' . $post->ID . '&to=' . ( $on ? '0' : '1' ) ), 'skrine_life_archive_' . $post->ID );
	$actions['skrine_archive'] = '<a href="' . esc_url( $url ) . '">' . ( $on ? 'Restore from the Archive' : 'Archive' ) . '</a>';
	return $actions;
}, 10, 2 );
add_action( 'admin_post_skrine_life_archive', function () {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	check_admin_referer( 'skrine_life_archive_' . $id );
	$on = ! empty( $_GET['to'] );
	skrine_life_set_archived( $id, $on );
	$back = wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=skrine_life' );
	wp_safe_redirect( add_query_arg( 'skrine_archived_msg', $on ? 'archived' : 'restored', remove_query_arg( array( 'skrine_archived_msg', 'skrine_archived_n' ), $back ) ) );
	exit;
} );
add_filter( 'bulk_actions-edit-skrine_life', function ( $a ) {
	$a['skrine_archive'] = 'Archive';
	$a['skrine_restore'] = 'Restore from the Archive';
	return $a;
} );
add_filter( 'handle_bulk_actions-edit-skrine_life', function ( $back, $action, $ids ) {
	if ( 'skrine_archive' !== $action && 'skrine_restore' !== $action ) {
		return $back;
	}
	$n = 0;
	foreach ( $ids as $id ) {
		$n += skrine_life_set_archived( (int) $id, 'skrine_archive' === $action ) ? 1 : 0;
	}
	return add_query_arg( array( 'skrine_archived_msg' => 'skrine_archive' === $action ? 'archived' : 'restored', 'skrine_archived_n' => $n ), remove_query_arg( array( 'skrine_archived_msg', 'skrine_archived_n' ), $back ) );
}, 10, 3 );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-skrine_life' !== $screen->id || empty( $_GET['skrine_archived_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$n   = isset( $_GET['skrine_archived_n'] ) ? absint( $_GET['skrine_archived_n'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$msg = 'archived' === $_GET['skrine_archived_msg'] // phpcs:ignore WordPress.Security.NonceVerification
		? sprintf( _n( '%d story moved to the Archive.', '%d stories moved to the Archive.', $n ), $n )
		: sprintf( _n( '%d story back on its page.', '%d stories back on their pages.', $n ), $n );
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
} );

/* "Add New" on a list filtered by section (e.g. Skrine Dragons) files the new story under that section too */
add_action( 'admin_footer-edit.php', function () {
	$screen = get_current_screen();
	$sec    = isset( $_GET['skrine_section'] ) ? sanitize_key( $_GET['skrine_section'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $screen || 'skrine_life' !== $screen->post_type || ! isset( skrine_life_sections()[ $sec ] ) ) {
		return;
	}
	$url   = admin_url( 'post-new.php?post_type=skrine_life&section=' . $sec );
	$label = 'Add New ' . preg_replace( '/\s*\(.*\)$/', '', skrine_life_sections()[ $sec ] ) . ' story';
	echo '<script>document.querySelectorAll(".page-title-action").forEach(function (a) { a.href = ' . wp_json_encode( $url ) . '; a.textContent = ' . wp_json_encode( $label ) . '; });</script>';
} );

/* a new story from an "add" link (a Customizer panel, or the filtered list above) starts in that section,
   so it is tagged and listed there, e.g. "Skrine Dragons", without choosing */
add_action( 'add_meta_boxes_skrine_life', function ( $post ) {
	if ( 'auto-draft' === $post->post_status && ! empty( $_GET['section'] ) && isset( skrine_life_sections()[ sanitize_key( $_GET['section'] ) ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		update_post_meta( $post->ID, '_sk_section', sanitize_key( $_GET['section'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
} );
