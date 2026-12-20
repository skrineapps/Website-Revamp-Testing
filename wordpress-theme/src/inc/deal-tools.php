<?php
/**
 * Deals (2.18.0): easier to fill in, with a live preview.
 *
 * - Practice area(s): chosen from a list (the site's practice areas, then names used on deals before) as chips,
 *   instead of typing names with " · " between them; a name not in the list can still be typed, and one that is
 *   the same as a listed name written differently ("Mergers and Acquisitions" / "Mergers & Acquisitions") becomes
 *   the listed one. Saved as before ("A · B"), so the home page reads it the same way (admin/deal-tools.js).
 * - Sector tag and Sector (list): suggestions from the values used before.
 * - "Date line (old)" is shown only on a deal that still has one.
 * - Preview on the site: the home page's Cases & Transactions box with this deal (unsaved) shown first and held
 *   still, at desktop or phone width (admin/news-tools.js, as News and Events).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the preview ---------- */

/* the deals for the home page with the unsaved deal first (and without its saved self); null when this isn't a preview */
function skrine_deal_preview_list() {
	static $list = null;
	if ( null !== $list ) {
		return $list ?: null;
	}
	$list = false;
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
	if ( ! wp_verify_nonce( $nonce, skrine_preview_nonce_action( $id ) ) || ! $post || 'skrine_deal' !== $post->post_type ) {
		return null;
	}
	$in   = wp_unslash( $_POST );
	$meta = isset( $in['sk_meta'] ) && is_array( $in['sk_meta'] ) ? $in['sk_meta'] : array();
	// phpcs:enable
	$m = function ( $k ) use ( $meta ) {
		return isset( $meta[ $k ] ) ? sanitize_text_field( (string) $meta[ $k ] ) : '';
	};
	$team = skrine_lines( isset( $meta['team'] ) ? sanitize_textarea_field( (string) $meta['team'] ) : '' );
	$date = $m( 'date' );
	$date = $date && strtotime( $date ) ? wp_date( 'd M Y', strtotime( $date ) ) : $m( 'date_text' );
	$thumb = isset( $in['sk_thumb'] ) ? absint( $in['sk_thumb'] ) : 0;
	$title = isset( $in['sk_title'] ) ? sanitize_text_field( $in['sk_title'] ) : '';
	$item  = array(
		'sector'     => $m( 'sector' ),
		'valueLabel' => $m( 'value_label' ) ?: 'Deal value',
		'num'        => $m( 'figure' ),
		'unit'       => $m( 'unit' ),
		'label'      => $m( 'figure_label' ),
		'headline'   => '' !== $title ? $title : '(No headline yet)',
		'summary'    => isset( $in['sk_excerpt'] ) ? sanitize_textarea_field( $in['sk_excerpt'] ) : '',
		'practice'   => $m( 'practice' ) ?: $m( 'sector' ),
		'team'       => implode( ' · ', array_filter( $team ) ),
		'date'       => $date,
		'img'        => $thumb ? skrine_abs_url( (string) wp_get_attachment_image_url( $thumb, 'full' ) ) : '',
		'client'     => $m( 'client' ),
		'short'      => $m( 'list_sector' ),
		'tags'       => skrine_deal_tags( isset( $meta['areas'] ) ? sanitize_textarea_field( (string) $meta['areas'] ) : '' ),
	);
	$list = array( $item );
	foreach ( skrine_query( 'skrine_deal' ) as $p ) {
		if ( (int) $p->ID !== $id ) {
			$list[] = skrine_deal_item( $p );
		}
	}
	return $list;
}

// the home page's data: the same list, so its script cycles through the deals as drawn
add_action( 'skrine_data_printed', function ( $set ) {
	if ( 'deals' !== $set ) {
		return;
	}
	$list = skrine_deal_preview_list();
	if ( ! $list ) {
		return;
	}
	echo '<script>window.SKRINE_DEALS = ' . wp_json_encode( $list, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ";</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
} );

add_action( 'template_redirect', function () {
	if ( ! skrine_deal_preview_list() ) {
		return;
	}
	nocache_headers();
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'show_admin_bar', '__return_false' );
	add_action( 'wp_footer', function () {
		echo '<div style="position:fixed;left:16px;bottom:16px;z-index:999;padding:6px 14px;border-radius:20px;background:#2a2a2a;color:#fff;font:700 12px/1.6 Karla,Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 4px 14px rgba(0,0,0,.2)">Preview · not published</div>';
		// go to the Cases & Transactions box and hold it on this deal (as when the mouse is over it)
		// echo '<script>window.addEventListener("load", function () { var b = document.getElementById("dealsBoard"); if (!b) return;'
		// 2.24.0: the redesigned showcase (#dealsX)
		echo '<script>window.addEventListener("load", function () { var b = document.getElementById("dealsX") || document.getElementById("dealsBoard"); if (!b) return;'
			. ' b.dispatchEvent(new Event("mouseenter")); b.dispatchEvent(new Event("focusin"));'
			. ' window.scrollTo(0, Math.max(0, b.getBoundingClientRect().top + window.pageYOffset - 90));'
			. ' Array.prototype.forEach.call(document.querySelectorAll(".reveal"), function (n) { n.classList.add("is-visible", "in"); }); });</script>';
	} );
}, 1 );

/* ---------- the edit screen ---------- */
add_action( 'add_meta_boxes_skrine_deal', function () {
	add_meta_box( 'skrine_deal_preview', 'Preview on the site', 'skrine_deal_preview_box', 'skrine_deal', 'normal', 'high' );
} );

function skrine_deal_preview_box() {
	?>
	<div class="skrine-pv-bar">
		<div class="skrine-pv-seg" role="group" aria-label="Screen size">
			<button type="button" class="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span> Desktop</button>
			<button type="button" class="button" data-device="phone" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> Phone</button>
		</div>
		<button type="button" class="button" id="skrine-pv-refresh"><span class="dashicons dashicons-update" aria-hidden="true"></span> Refresh</button>
		<span class="skrine-pv-state" id="skrine-pv-state" aria-live="polite"></span>
	</div>
	<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this deal"></iframe></div>
	<p class="description">The home page's Cases &amp; Transactions box with this deal (unsaved) shown first. It updates as you type; nothing is published until you press Publish or Update. On the site the deals take turns in their "Order".</p>
	<?php
}

/* the practice areas to choose from: the site's practice areas, then names used on deals before */
function skrine_deal_practice_names() {
	$names = function_exists( 'skrine_person_practice_names' ) ? skrine_person_practice_names() : array();
	global $wpdb;
	$rows = $wpdb->get_col( $wpdb->prepare( "SELECT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_sk_practice' AND p.post_type = %s AND p.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )", 'skrine_deal' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$used = array();
	foreach ( (array) $rows as $v ) {
		foreach ( preg_split( '/\s*·\s*/u', (string) $v ) as $a ) {
			$a = trim( $a );
			if ( '' !== $a && ! in_array( $a, $names, true ) ) {
				$used[] = $a;
			}
		}
	}
	$used = array_values( array_unique( $used ) );
	natcasesort( $used );
	return array( 'practice' => $names, 'used' => array_values( $used ) );
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'skrine_deal' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
	wp_enqueue_script( 'skrine-deal-tools', get_template_directory_uri() . '/admin/deal-tools.js', array( 'jquery' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-deal-tools', 'SKRINE_DEAL_FIELDS', skrine_deal_practice_names() );
	wp_enqueue_script( 'skrine-deal-preview', get_template_directory_uri() . '/admin/news-tools.js', array( 'jquery', 'skrine-admin-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-deal-preview', 'SKRINE_DEAL_TOOLS', array(
		'postId'     => $post ? (int) $post->ID : 0,
		'box'        => 'skrine_deal_preview',
		'meta'       => array_keys( skrine_fields( 'skrine_deal' ) ),
		'previewUrl' => home_url( '/' ),
		'openUrl'    => '',
		'nonce'      => $post ? wp_create_nonce( skrine_preview_nonce_action( $post->ID ) ) : '',
	) );
} );

/* ---------- 2.41.14: drag to reorder in the Deals list ----------
   wp-admin → Deals: every deal on one page, in its Order, with a ⠿ handle; drag a row up or down and the new
   order is saved straight away (each deal's Order becomes 10, 20, 30…). The home page's Cases & Transactions
   follows it (inc/home.php, skrine_query()). */

function skrine_deal_list_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'edit-skrine_deal' === $screen->id;
}

// the list: in Order, all on one page (only when no other sort or search is chosen)
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'skrine_deal' !== $q->get( 'post_type' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_GET['orderby'] ) || ! empty( $_GET['s'] ) ) {
		return;
	}
	$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
	$q->set( 'posts_per_page', 500 );
} );

add_filter( 'manage_skrine_deal_posts_columns', function ( $cols ) {
	return array_merge( array( 'cb' => $cols['cb'], 'sk_drag' => '<span class="screen-reader-text">Drag to reorder</span>' ), $cols );
}, 5 );
add_action( 'manage_skrine_deal_posts_custom_column', function ( $col, $id ) {
	if ( 'sk_drag' === $col ) {
		echo '<span class="sk-drag" title="Drag up or down to change the order" aria-hidden="true">⠿</span>';
	}
}, 10, 2 );

add_action( 'admin_notices', function () {
	if ( ! skrine_deal_list_screen() ) {
		return;
	}
	echo '<div class="notice notice-info"><p><strong>Order:</strong> drag a deal by its ⠿ handle to move it up or down. The new order is saved straight away and the home page\'s Cases &amp; Transactions shows the deals in this order (the first one opens first).</p></div>';
} );

add_action( 'admin_enqueue_scripts', function () {
	if ( ! skrine_deal_list_screen() ) {
		return;
	}
	wp_enqueue_script( 'jquery-ui-sortable' );
	wp_add_inline_style( 'common', '.column-sk_drag{width:28px}.sk-drag{cursor:grab;font-size:18px;color:#787c82;line-height:1}.sk-drag:hover{color:#c32030}#the-list tr.ui-sortable-helper{background:#fff;box-shadow:0 2px 8px rgba(0,0,0,.15)}#the-list tr.sk-placeholder{height:52px;background:#fbeaec}.sk-saved{color:#008a20;margin-left:8px}' );
	wp_add_inline_script( 'jquery-ui-sortable', '(function($){$(function(){'
		. 'var $l=$("#the-list");if(!$l.length||$("body").hasClass("search-results")||/[?&](post_status=(?!all)|orderby=|s=.)/.test(location.search)){$(".sk-drag").hide();return;}'
		. '$l.sortable({handle:".sk-drag",items:"> tr",axis:"y",placeholder:"sk-placeholder",helper:function(e,tr){tr.children().each(function(){$(this).width($(this).width())});return tr;},'
		. 'update:function(){var ids=$l.children("tr").map(function(){return (this.id||"").replace("post-","")}).get();'
		. 'var $n=$(".wrap h1").first();$(".sk-saved").remove();var $s=$("<span class=\\"sk-saved\\">Saving the order…</span>").insertAfter($n);'
		. '$.post(ajaxurl,{action:"skrine_deal_order",ids:ids,_ajax_nonce:' . wp_json_encode( wp_create_nonce( 'skrine_deal_order' ) ) . '})'
		. '.done(function(r){$s.text(r&&r.success?"Order saved ✓":"Could not save the order. Reload the page and try again.").css("color",r&&r.success?"#008a20":"#d63638")})'
		. '.fail(function(){$s.text("Could not save the order. Reload the page and try again.").css("color","#d63638")});}});'
		. '});})(jQuery);' );
} );

add_action( 'wp_ajax_skrine_deal_order', function () {
	check_ajax_referer( 'skrine_deal_order' );
	$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
	global $wpdb;
	$n = 0;
	foreach ( array_filter( $ids ) as $id ) {
		$p = get_post( $id );
		if ( ! $p || 'skrine_deal' !== $p->post_type || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$n += 10;
		if ( (int) $p->menu_order !== $n ) {
			$wpdb->update( $wpdb->posts, array( 'menu_order' => $n ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( $id );
		}
	}
	// the site's data and cached pages are refreshed once, not once per deal
	if ( function_exists( 'skrine_bump_data' ) ) {
		skrine_bump_data();
	}
	do_action( 'litespeed_purge_all' );
	wp_send_json_success( array( 'count' => $n / 10 ) );
} );
