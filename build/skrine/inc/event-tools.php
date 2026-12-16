<?php
/**
 * Upcoming Events: a live preview in the site's design on the edit screen.
 *
 * - Preview on the site: the real event page (event.html?e=skrine-preview) drawing the unsaved event,
 *   as for News (inc/news-tools.php): the screen posts its current title, write-up, summary, photo and
 *   fields to the page. WordPress's own Preview button opens the same page with the saved draft.
 * - The text editor gets the same "Section heading (red line)" style as News (inc/news-tools.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* the event to preview, in the shape of window.SKRINE_UPCOMING items; false when this isn't a preview */
function skrine_event_preview_data() {
	static $data = null;
	if ( null !== $data ) {
		return $data;
	}
	$data = false;
	// phpcs:disable WordPress.Security.NonceVerification -- checked below
	$id = isset( $_REQUEST['skrine_preview'] ) ? absint( $_REQUEST['skrine_preview'] ) : 0;
	if ( ! $id || ! is_user_logged_in() || ! current_user_can( 'edit_post', $id ) ) {
		return $data;
	}
	$nonce = isset( $_REQUEST['_skn'] ) ? sanitize_key( wp_unslash( $_REQUEST['_skn'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, skrine_preview_nonce_action( $id ) ) ) {
		return $data;
	}
	$post = get_post( $id );
	if ( ! $post || 'skrine_event' !== $post->post_type ) {
		return $data;
	}

	$over = array();
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		// unsaved: what is on the edit screen right now
		$in              = wp_unslash( $_POST );
		$over['title']   = isset( $in['sk_title'] ) ? sanitize_text_field( $in['sk_title'] ) : '';
		$over['content'] = isset( $in['sk_content'] ) ? (string) $in['sk_content'] : '';
		$over['summary'] = isset( $in['sk_excerpt'] ) ? sanitize_textarea_field( $in['sk_excerpt'] ) : '';
		$over['thumb']   = isset( $in['sk_thumb'] ) ? absint( $in['sk_thumb'] ) : 0;
		$fields          = skrine_fields( 'skrine_event' );
		$meta            = isset( $in['sk_meta'] ) && is_array( $in['sk_meta'] ) ? $in['sk_meta'] : array();
		foreach ( array_keys( $fields ) as $k ) {
			$v          = isset( $meta[ $k ] ) ? (string) $meta[ $k ] : '';
			$over[ $k ] = in_array( $k, array( 'takeaways', 'people' ), true ) ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		}
		foreach ( array( 'date', 'end_date' ) as $k ) {
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $over[ $k ] ) ) {
				$over[ $k ] = 'date' === $k ? current_time( 'Y-m-d' ) : '';
			}
		}
	} else {
		// WordPress's Preview button: the saved event, or the newer autosave of its text
		$auto = wp_get_post_autosave( $id, get_current_user_id() );
		if ( $auto && mysql2date( 'U', $auto->post_modified_gmt, false ) >= mysql2date( 'U', $post->post_modified_gmt, false ) ) {
			$over['title']   = $auto->post_title;
			$over['content'] = $auto->post_content;
			$over['summary'] = $auto->post_excerpt;
		}
		if ( ! skrine_meta( $id, 'date' ) ) {
			$over['date'] = current_time( 'Y-m-d' );
		}
	}
	// phpcs:enable

	if ( isset( $over['content'] ) && ! current_user_can( 'unfiltered_html' ) ) {
		$over['content'] = wp_kses_post( $over['content'] );
	}
	$data          = skrine_event_item( $post, $over );
	$data['slug']  = SKRINE_PREVIEW_SLUG;
	$data['title'] = isset( $data['title'] ) && '' !== $data['title'] ? $data['title'] : '(No title yet)';
	$data['date']  = isset( $data['date'] ) ? $data['date'] : current_time( 'Y-m-d' );
	return $data;
}

// add the event after the events data has loaded, before js/event-page.js draws the page
add_action( 'skrine_data_printed', function ( $set ) {
	if ( 'news' !== $set ) {
		return;
	}
	$d = skrine_event_preview_data();
	if ( ! $d ) {
		return;
	}
	echo '<script>window.SKRINE_UPCOMING = (window.SKRINE_UPCOMING || []).concat(['
		. wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . "]);</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
} );

add_action( 'template_redirect', function () {
	if ( ! skrine_event_preview_data() ) {
		return;
	}
	nocache_headers();
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'show_admin_bar', '__return_false' );
	add_action( 'wp_footer', function () {
		echo '<div style="position:fixed;left:16px;bottom:16px;z-index:999;padding:6px 14px;border-radius:20px;background:#2a2a2a;color:#fff;font:700 12px/1.6 Karla,Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 4px 14px rgba(0,0,0,.2)">Preview · not published</div>';
	} );
}, 1 );

function skrine_event_preview_url( $id ) {
	return add_query_arg(
		array(
			'e'              => SKRINE_PREVIEW_SLUG,
			'skrine_preview' => (int) $id,
			'_skn'           => wp_create_nonce( skrine_preview_nonce_action( $id ) ),
		),
		home_url( 'event.html' )
	);
}

// WordPress's Preview button on an event opens the event page with that event
add_filter( 'preview_post_link', function ( $link, $post ) {
	return ( $post && 'skrine_event' === $post->post_type ) ? skrine_event_preview_url( $post->ID ) : $link;
}, 10, 2 );

/* ---------- the edit screen ---------- */
add_action( 'add_meta_boxes_skrine_event', function () {
	add_meta_box( 'skrine_event_preview', 'Preview on the site', 'skrine_event_preview_box', 'skrine_event', 'normal', 'high' );
} );

function skrine_event_preview_box() {
	?>
	<div class="skrine-pv-bar">
		<div class="skrine-pv-seg" role="group" aria-label="Screen size">
			<button type="button" class="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span> Desktop</button>
			<button type="button" class="button" data-device="phone" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> Phone</button>
		</div>
		<button type="button" class="button" id="skrine-pv-refresh"><span class="dashicons dashicons-update" aria-hidden="true"></span> Refresh</button>
		<span class="skrine-pv-state" id="skrine-pv-state" aria-live="polite"></span>
		<a class="button" id="skrine-pv-open" href="#">Open full preview <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
	</div>
	<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this event"></iframe></div>
	<p class="description">Updates as you type and when the date, speakers or photo change. It shows the unsaved event; nothing is published until you press Publish or Update. Events drop off the site by themselves the day after they end.</p>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'skrine_event' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	// (2.18.0: Time from a start and an end picker)
	wp_enqueue_script( 'skrine-event-time', get_template_directory_uri() . '/admin/event-time.js', array( 'jquery' ), SKRINE_VERSION, true );
	wp_enqueue_script( 'skrine-event-tools', get_template_directory_uri() . '/admin/news-tools.js', array( 'jquery', 'skrine-admin-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-event-tools', 'SKRINE_EVENT_TOOLS', array(
		'postId'     => $post ? (int) $post->ID : 0,
		'box'        => 'skrine_event_preview',
		'meta'       => array_keys( skrine_fields( 'skrine_event' ) ),
		'previewUrl' => home_url( 'event.html?e=' . SKRINE_PREVIEW_SLUG ),
		'openUrl'    => $post ? skrine_event_preview_url( $post->ID ) : '',
		'nonce'      => $post ? wp_create_nonce( skrine_preview_nonce_action( $post->ID ) ) : '',
	) );
} );
