<?php
/**
 * News stories: the edit screen's Tag box and a live preview in the site's design.
 *
 * - Tag: one per story, chosen from the tags in News → Tags, or a new one typed in (it is added to
 *   News → Tags and becomes a filter on News & Events once the story is published).
 * - Preview on the site: the real story page (news.html?n=skrine-preview) drawing the unsaved story,
 *   as for Alerts (inc/alert-tools.php): the screen posts its current text, tag, people, photos and
 *   photo position to the page. WordPress's own Preview button opens the same page with the saved draft.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Tag: one per story ---------- */
function skrine_news_tag_box( $post ) {
	$terms = get_terms( array( 'taxonomy' => 'skrine_news_cat', 'hide_empty' => false, 'orderby' => 'name' ) );
	$on    = wp_get_object_terms( $post->ID, 'skrine_news_cat', array( 'fields' => 'ids' ) );
	$on    = is_array( $on ) && $on ? (int) $on[0] : 0;
	echo '<div class="skrine-tag-list" role="radiogroup" aria-label="Tag">';
	// tax_input: WordPress saves the choice itself (an empty value clears it)
	echo '<input type="hidden" name="tax_input[skrine_news_cat][]" value="0">';
	foreach ( is_array( $terms ) ? $terms : array() as $t ) {
		echo '<label><input type="radio" name="tax_input[skrine_news_cat][]" value="' . (int) $t->term_id . '"' . checked( $on, $t->term_id, false ) . '> '
			. esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) . '</label>';
	}
	echo '</div>';
	echo '<p><label for="skrine-news-tag-new"><strong>Or a new tag</strong></label><br>'
		. '<input type="text" class="skrine-tag-new" id="skrine-news-tag-new" name="skrine_news_tag_new" autocomplete="off" placeholder="e.g. Pro Bono"></p>';
	echo '<p class="description">Each story has one tag; it shows on the story and is a filter on News & Events. Rename, hide or order the tags in '
		. '<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=skrine_news_cat&post_type=skrine_news' ) ) . '">News → Tags</a>.</p>';
}

add_action( 'save_post_skrine_news', function ( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification -- the post form's own nonce was checked by WordPress
	$new = isset( $_POST['skrine_news_tag_new'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['skrine_news_tag_new'] ) ) ) : '';
	if ( '' === $new || ! current_user_can( 'manage_categories' ) && ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$found = term_exists( $new, 'skrine_news_cat' );
	if ( ! $found ) {
		$found = wp_insert_term( $new, 'skrine_news_cat' );
	}
	if ( ! is_wp_error( $found ) && $found ) {
		wp_set_object_terms( $post_id, array( (int) $found['term_id'] ), 'skrine_news_cat' );
		if ( function_exists( 'skrine_bump_data' ) ) {
			skrine_bump_data();
		}
	}
}, 20 );

/* ---------- the preview page ---------- */

/* the story to preview, in the shape of js/news-full-data.js; false when this isn't a preview */
function skrine_news_preview_data() {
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
	if ( ! $post || 'skrine_news' !== $post->post_type ) {
		return $data;
	}

	if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		// unsaved: what is on the edit screen right now
		$in      = wp_unslash( $_POST );
		$title   = isset( $in['sk_title'] ) ? sanitize_text_field( $in['sk_title'] ) : '';
		$content = isset( $in['sk_content'] ) ? (string) $in['sk_content'] : '';
		$date    = isset( $in['sk_date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in['sk_date'] ) ? $in['sk_date'] : current_time( 'Y-m-d' );
		$tag     = isset( $in['sk_tag'] ) ? sanitize_text_field( $in['sk_tag'] ) : '';
		$people  = isset( $in['sk_people'] ) ? skrine_lines( sanitize_textarea_field( $in['sk_people'] ) ) : array();
		$thumb   = isset( $in['sk_thumb'] ) ? absint( $in['sk_thumb'] ) : 0;
		$gallery = isset( $in['sk_gallery'] ) ? (string) $in['sk_gallery'] : '';
		$focus   = isset( $in['sk_focus'] ) ? (string) $in['sk_focus'] : '';
	} else {
		// WordPress's Preview button: the saved story, or the newer autosave of its text
		$title   = $post->post_title;
		$content = $post->post_content;
		$auto    = wp_get_post_autosave( $id, get_current_user_id() );
		if ( $auto && mysql2date( 'U', $auto->post_modified_gmt, false ) >= mysql2date( 'U', $post->post_modified_gmt, false ) ) {
			$title   = $auto->post_title;
			$content = $auto->post_content;
		}
		$date    = get_the_date( 'Y-m-d', $post );
		$tag     = skrine_term( $id, 'skrine_news_cat' );
		$people  = skrine_lines( skrine_meta( $id, 'people' ) );
		$thumb   = (int) get_post_thumbnail_id( $id );
		$gallery = (string) skrine_meta( $id, 'gallery' );
		$focus   = (string) skrine_meta( $id, 'image_focus' );
	}
	// phpcs:enable

	if ( ! current_user_can( 'unfiltered_html' ) ) {
		$content = wp_kses_post( $content );
	}
	$body   = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );
	$photos = array();
	foreach ( array_filter( array_map( 'absint', explode( ',', $gallery ) ) ) as $aid ) {
		$u = wp_get_attachment_image_url( $aid, '1536x1536' );
		if ( $u ) {
			$photos[] = $u;
		}
	}
	$hero = $thumb > 0 ? (string) wp_get_attachment_image_url( $thumb, '1536x1536' ) : '';

	$data = array(
		'slug'     => SKRINE_PREVIEW_SLUG,
		'title'    => '' !== $title ? $title : '(No title yet)',
		'date'     => $date,
		'category' => '' !== $tag ? $tag : '(No tag yet)',
		'image'    => $hero,
		'hero'     => $hero,
		'focus'    => preg_match( '/^\d{1,3}% \d{1,3}%$/', trim( $focus ) ) ? trim( $focus ) : '',
		'people'   => $people,
		'gallery'  => $photos,
		'body'     => array( do_shortcode( $body ) ),
		'preview'  => true,
	);
	return $data;
}

// add the story after the news data has loaded, before js/news-page.js draws the page
add_action( 'skrine_data_printed', function ( $set ) {
	if ( 'news' !== $set ) {
		return;
	}
	$d = skrine_news_preview_data();
	if ( ! $d ) {
		return;
	}
	echo '<script>window.SKRINE_NEWS_FULL = window.SKRINE_NEWS_FULL || {}; window.SKRINE_NEWS_FULL[' . wp_json_encode( SKRINE_PREVIEW_SLUG ) . '] = '
		. wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ";</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
} );

add_action( 'template_redirect', function () {
	if ( ! skrine_news_preview_data() ) {
		return;
	}
	nocache_headers();
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'show_admin_bar', '__return_false' );
	add_action( 'wp_footer', function () {
		echo '<div style="position:fixed;left:16px;bottom:16px;z-index:999;padding:6px 14px;border-radius:20px;background:#2a2a2a;color:#fff;font:700 12px/1.6 Karla,Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 4px 14px rgba(0,0,0,.2)">Preview · not published</div>';
	} );
}, 1 );

function skrine_news_preview_url( $id ) {
	return add_query_arg(
		array(
			'n'              => SKRINE_PREVIEW_SLUG,
			'skrine_preview' => (int) $id,
			'_skn'           => wp_create_nonce( skrine_preview_nonce_action( $id ) ),
		),
		home_url( 'news.html' )
	);
}

// WordPress's Preview button on a story opens the story page with that story
add_filter( 'preview_post_link', function ( $link, $post ) {
	return ( $post && 'skrine_news' === $post->post_type ) ? skrine_news_preview_url( $post->ID ) : $link;
}, 10, 2 );

/* ---------- the edit screen ---------- */
add_action( 'add_meta_boxes_skrine_news', function () {
	add_meta_box( 'skrine_news_preview', 'Preview on the site', 'skrine_news_preview_box', 'skrine_news', 'normal', 'high' );
} );

function skrine_news_preview_box() {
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
	<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this story"></iframe></div>
	<p class="description">Updates as you type, and when the tag, people, photos or photo position change. It shows the unsaved story; nothing is published until you press Publish or Update.</p>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'skrine_news' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	wp_enqueue_script( 'skrine-news-tools', get_template_directory_uri() . '/admin/news-tools.js', array( 'jquery', 'skrine-admin-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-news-tools', 'SKRINE_NEWS_TOOLS', array(
		'postId'     => $post ? (int) $post->ID : 0,
		'previewUrl' => home_url( 'news.html?n=' . SKRINE_PREVIEW_SLUG ),
		'openUrl'    => $post ? skrine_news_preview_url( $post->ID ) : '',
		'nonce'      => $post ? wp_create_nonce( skrine_preview_nonce_action( $post->ID ) ) : '',
	) );
} );

/* ---------- the text editor: a "Section heading (red line)" style, drawn as on the site ---------- */
add_filter( 'tiny_mce_before_init', function ( $init, $editor_id ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	// news stories and upcoming events
	if ( 'content' !== $editor_id || ! $screen || ! in_array( $screen->post_type, array( 'skrine_news', 'skrine_event' ), true ) ) {
		return $init;
	}
	// the Paragraph menu: names that say what each does on the site
	$init['block_formats'] = 'Paragraph=p;Section heading (red line)=h2;Sub-heading=h3';
	// as on the story page (css/article.css .ar-body h2): a short red line above the heading
	$init['content_style'] = ( isset( $init['content_style'] ) ? $init['content_style'] . ' ' : '' )
		. 'h2{position:relative;padding-top:18px;margin-top:1.6em;font:700 24px/1.3 Merriweather,Georgia,serif;color:#1d1d1f}'
		// . 'h2::before{content:"";position:absolute;left:0;top:0;width:36px;height:3px;background:#c32030}'
		// (2.14.2: single quotes. WordPress writes this style into a script inside double quotes without escaping them,
		//  so content:"" broke that script: the Visual tab never loaded, showed the HTML, and left "mce_SELRES" markers)
		. "h2::before{content:'';position:absolute;left:0;top:0;width:36px;height:3px;background:#c32030}"
		. 'h3{font:700 18px/1.4 Merriweather,Georgia,serif}';
	return $init;
}, 10, 2 );

/* 2.14.2: the empty markers the broken Visual tab left in stories (<span data-mce-type="bookmark" … class="mce_SELRES_start">)
   are taken out when a story is saved. They are only the editor's own cursor markers, never real content. */
add_filter( 'content_save_pre', function ( $content ) {
	if ( ! is_string( $content ) || false === strpos( $content, 'mce_SELRES_' ) ) {
		return $content;
	}
	return preg_replace( '#<span\b[^>]*\bmce_SELRES_(?:start|end)\b[^>]*>[^<]*</span>#i', '', $content );
} );
