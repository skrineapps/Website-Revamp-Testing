<?php
/**
 * Publications (2.18.0): a live preview, and "Full publication" ticked by itself.
 *
 * - Preview on the site: the real Publications page with this publication (unsaved) among the others, in date
 *   order; it is scrolled to and outlined. "Pop-up" shows the window that opens when a visitor clicks it
 *   (admin/news-tools.js, as News and Events).
 * - Choosing a PDF or pasting a link ticks "Full publication"; emptying it unticks it (admin/publication-tools.js).
 *   It can still be unticked by hand, to keep a PDF on file without offering it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* [ the publication to preview, in the shape of SKRINE_PUBLICATIONS items, the saved one's title and date ];
   null when this isn't a preview */
function skrine_pub_preview_data() {
	static $data = null;
	if ( null !== $data ) {
		return $data ?: null;
	}
	$data = false;
	// phpcs:disable WordPress.Security.NonceVerification -- checked below
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		return null;
	}
	$id = isset( $_POST['skrine_preview'] ) ? absint( $_POST['skrine_preview'] ) : 0;
	if ( ! $id || ! is_user_logged_in() || ! current_user_can( 'edit_post', $id ) ) {
		return null;
	}
	$nonce = isset( $_POST['_skn'] ) ? sanitize_key( wp_unslash( $_POST['_skn'] ) ) : '';
	$post  = get_post( $id );
	if ( ! wp_verify_nonce( $nonce, skrine_preview_nonce_action( $id ) ) || ! $post || 'skrine_publication' !== $post->post_type ) {
		return null;
	}
	$in   = wp_unslash( $_POST );
	$meta = isset( $in['sk_meta'] ) && is_array( $in['sk_meta'] ) ? $in['sk_meta'] : array();
	// phpcs:enable
	$m = function ( $k ) use ( $meta ) {
		return isset( $meta[ $k ] ) ? trim( (string) $meta[ $k ] ) : '';
	};
	// a copy of the post with the words on the screen, for the site's own helpers (summary, paragraphs)
	$p               = clone $post;
	$p->post_title   = isset( $in['sk_title'] ) ? sanitize_text_field( $in['sk_title'] ) : '';
	$p->post_excerpt = isset( $in['sk_excerpt'] ) ? sanitize_textarea_field( $in['sk_excerpt'] ) : '';
	$p->post_content = isset( $in['sk_content'] ) ? wp_kses_post( (string) $in['sk_content'] ) : '';
	$date            = isset( $in['sk_date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in['sk_date'] ) ? $in['sk_date'] : current_time( 'Y-m-d' );
	$thumb           = isset( $in['sk_thumb'] ) ? absint( $in['sk_thumb'] ) : 0;
	$pdf             = esc_url_raw( $m( 'pdf' ) );
	$item            = array(
		'title'     => '' !== $p->post_title ? $p->post_title : '(No title yet)',
		'date'      => $date,
		'cover'     => $thumb ? skrine_abs_url( (string) wp_get_attachment_image_url( $thumb, 'large' ) ) : '',
		'publisher' => sanitize_text_field( $m( 'publisher' ) ),
		'topic'     => isset( $in['sk_topic'] ) ? sanitize_text_field( $in['sk_topic'] ) : '',
		'authors'   => skrine_lines( sanitize_textarea_field( $m( 'authors' ) ) ),
		'summary'   => skrine_summary( $p, 80 ),
		'pdf'       => $m( 'has_full' ) ? $pdf : '',
	);
	if ( trim( $p->post_content ) !== '' ) {
		$item['body'] = skrine_paragraphs( $p->post_content );
	}
	$view = isset( $in['sk_view'] ) && 'popup' === $in['sk_view'] ? 'popup' : 'card';
	$data = array( $item, $post->post_title, get_the_date( 'Y-m-d', $post ), $view );
	return $data;
}

// the Publications page's data: without the saved copy, with the unsaved one
add_action( 'skrine_data_printed', function ( $set ) {
	if ( 'publications' !== $set ) {
		return;
	}
	$d = skrine_pub_preview_data();
	if ( ! $d ) {
		return;
	}
	echo '<script>(function (d, t, dt) { window.SKRINE_PUBLICATIONS = (window.SKRINE_PUBLICATIONS || []).filter(function (p) { return !(p.title === t && p.date === dt); }).concat([d]); })('
		. wp_json_encode( $d[0], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ', '
		. wp_json_encode( $d[1], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ', '
		. wp_json_encode( $d[2] ) . ");</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
} );

add_action( 'template_redirect', function () {
	$d = skrine_pub_preview_data();
	if ( ! $d ) {
		return;
	}
	nocache_headers();
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'show_admin_bar', '__return_false' );
	add_action( 'wp_footer', function () use ( $d ) {
		echo '<div style="position:fixed;left:16px;bottom:16px;z-index:999;padding:6px 14px;border-radius:20px;background:#2a2a2a;color:#fff;font:700 12px/1.6 Karla,Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 4px 14px rgba(0,0,0,.2)">Preview · not published</div>';
		// find this publication (the "Latest publication" at the top, or its card), outline it, open the pop-up if asked
		echo '<script>window.addEventListener("load", function () { var t = ' . wp_json_encode( $d[0]['title'], JSON_HEX_TAG | JSON_HEX_AMP ) . ', pop = ' . ( 'popup' === $d[3] ? 'true' : 'false' ) . ';'
			. ' Array.prototype.forEach.call(document.querySelectorAll(".reveal"), function (n) { n.classList.add("is-visible"); });'
			. ' var hit = null; Array.prototype.some.call(document.querySelectorAll(".pub-spot-title, .pub-card-title"), function (n) { if (n.textContent === t) { hit = n.closest(".pub-card") || document.getElementById("pubSpotlight"); return true; } return false; });'
			. ' if (!hit) return; hit.style.outline = "3px solid #c32030"; hit.style.outlineOffset = "6px";'
			. ' window.scrollTo(0, Math.max(0, hit.getBoundingClientRect().top + window.pageYOffset - 120));'
			. ' if (pop) { var b = hit.classList.contains("pub-card") ? hit : hit.querySelector(".pub-spot-media"); if (b) b.click(); } });</script>';
	} );
}, 1 );

/* ---------- the edit screen ---------- */
add_action( 'add_meta_boxes_skrine_publication', function () {
	add_meta_box( 'skrine_pub_preview', 'Preview on the site', 'skrine_pub_preview_box', 'skrine_publication', 'normal', 'high' );
} );

function skrine_pub_preview_box() {
	?>
	<div class="skrine-pv-bar">
		<div class="skrine-pv-seg" role="group" aria-label="Screen size">
			<button type="button" class="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span> Desktop</button>
			<button type="button" class="button" data-device="phone" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> Phone</button>
		</div>
		<div class="skrine-pv-seg skrine-pv-view" role="group" aria-label="Show">
			<button type="button" class="button" data-view="card" aria-pressed="true">Card</button>
			<button type="button" class="button" data-view="popup" aria-pressed="false">Pop-up</button>
		</div>
		<button type="button" class="button" id="skrine-pv-refresh"><span class="dashicons dashicons-update" aria-hidden="true"></span> Refresh</button>
		<span class="skrine-pv-state" id="skrine-pv-state" aria-live="polite"></span>
	</div>
	<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this publication"></iframe></div>
	<p class="description">The Publications page with this publication (unsaved), outlined in red; "Pop-up" shows the window visitors see when they click it. The newest publication is the "Latest publication" at the top. Nothing is published until you press Publish or Update.</p>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'skrine_publication' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
	wp_enqueue_script( 'skrine-publication-tools', get_template_directory_uri() . '/admin/publication-tools.js', array( 'jquery' ), SKRINE_VERSION, true );
	wp_enqueue_script( 'skrine-pub-preview', get_template_directory_uri() . '/admin/news-tools.js', array( 'jquery', 'skrine-admin-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-pub-preview', 'SKRINE_PUB_TOOLS', array(
		'postId'     => $post ? (int) $post->ID : 0,
		'box'        => 'skrine_pub_preview',
		'meta'       => array_keys( skrine_fields( 'skrine_publication' ) ),
		'previewUrl' => home_url( 'publications.html' ),
		'openUrl'    => '',
		'nonce'      => $post ? wp_create_nonce( skrine_preview_nonce_action( $post->ID ) ) : '',
	) );
} );
