<?php
/**
 * Alerts: Import from Word, a live preview in the site's design, and HTML editing.
 *
 * - The Add / Edit Alert screen (classic editor: Visual and HTML tabs) gets an "Import from Word" panel
 *   under the title (admin/alert-tools.js converts .docx / Word XML in the browser with mammoth.js)
 *   and a "Preview on the site" box, with an optional HTML code editor beside the preview.
 * - The preview is the real alert page (alert.html?a=skrine-preview) drawing the unsaved alert: the
 *   screen posts the current text and fields to it. WordPress's own Preview button opens the same page
 *   with the saved draft (or its latest autosave).
 * - Only logged-in people who can edit the alert see a preview; anyone else gets the normal page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SKRINE_PREVIEW_SLUG', 'skrine-preview' );

function skrine_preview_nonce_action( $id ) {
	return 'skrine_alert_preview_' . (int) $id;
}

/* ---------- the preview page ---------- */

/* the alert to preview, in the shape of js/alerts-full-data.js; false when this isn't a preview */
function skrine_alert_preview_data() {
	static $data = null;
	if ( $data !== null ) {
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
	if ( ! $post || $post->post_type !== 'skrine_alert' ) {
		return $data;
	}

	if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST' ) {
		// unsaved: what is on the edit screen right now (sk_ names: WordPress reads some plain names, such as title, as query settings)
		$in      = wp_unslash( $_POST );
		$title   = isset( $in['sk_title'] ) ? sanitize_text_field( $in['sk_title'] ) : '';
		$content = isset( $in['sk_content'] ) ? (string) $in['sk_content'] : '';
		$date    = isset( $in['sk_date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in['sk_date'] ) ? $in['sk_date'] : current_time( 'Y-m-d' );
		$label   = isset( $in['sk_label'] ) ? sanitize_text_field( $in['sk_label'] ) : '';
		$prac    = isset( $in['sk_practice'] ) ? sanitize_text_field( $in['sk_practice'] ) : '';
		$topic   = isset( $in['sk_topic'] ) ? sanitize_text_field( $in['sk_topic'] ) : '';
		$authors = isset( $in['sk_authors'] ) ? skrine_lines( sanitize_textarea_field( $in['sk_authors'] ) ) : array();
		$notes   = isset( $in['sk_notes'] ) ? skrine_lines( wp_kses_post( $in['sk_notes'] ) ) : array();
		$docs    = isset( $in['sk_docs'] ) ? skrine_docs_list( (string) $in['sk_docs'] ) : array(); // 2.22.0: Related documents
	} else {
		// WordPress's Preview button: the saved alert, or the newer autosave of its text
		$title   = $post->post_title;
		$content = $post->post_content;
		$auto    = wp_get_post_autosave( $id, get_current_user_id() );
		if ( $auto && mysql2date( 'U', $auto->post_modified_gmt, false ) >= mysql2date( 'U', $post->post_modified_gmt, false ) ) {
			$title   = $auto->post_title;
			$content = $auto->post_content;
		}
		$date    = get_the_date( 'Y-m-d', $post );
		$label   = skrine_meta( $id, 'label' );
		$prac    = skrine_meta( $id, 'practice' );
		$topic   = skrine_term( $id, 'skrine_topic' );
		$authors = skrine_lines( skrine_meta( $id, 'authors' ) );
		$notes   = skrine_lines( skrine_meta( $id, 'notes' ) );
		$docs    = skrine_alert_docs( $id ); // 2.22.0: Related documents
	}
	// phpcs:enable

	if ( ! current_user_can( 'unfiltered_html' ) ) {
		$content = wp_kses_post( $content );
	}
	$body = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );

	$data = array(
		'slug'     => SKRINE_PREVIEW_SLUG,
		'title'    => $title !== '' ? $title : '(No title yet)',
		'label'    => $label !== '' ? $label : null,
		'date'     => $date,
		'topic'    => $topic,
		'practice' => $prac,
		'authors'  => array_map( function ( $n ) { return array( 'name' => $n, 'role' => '' ); }, $authors ),
		'body'     => array( do_shortcode( $body ) ),
		'notes'    => array_map( function ( $html, $i ) { return array( 'n' => $i + 1, 'html' => $html ); }, $notes, array_keys( $notes ) ),
		'docs'     => $docs,
		'preview'  => true,
	);
	return $data;
}

// add the alert after the alert data has loaded, before js/alert-page.js draws the page
add_action( 'skrine_data_printed', function ( $set ) {
	if ( $set !== 'alerts' ) {
		return;
	}
	$d = skrine_alert_preview_data();
	if ( ! $d ) {
		return;
	}
	echo '<script>window.SKRINE_ALERTS_FULL = window.SKRINE_ALERTS_FULL || {}; window.SKRINE_ALERTS_FULL[' . wp_json_encode( SKRINE_PREVIEW_SLUG ) . '] = '
		. wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ";</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
} );

add_action( 'template_redirect', function () {
	if ( ! skrine_alert_preview_data() ) {
		return;
	}
	nocache_headers();
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'show_admin_bar', '__return_false' );
	// a small "Preview" tag, so a preview is never mistaken for the live page
	add_action( 'wp_footer', function () {
		echo '<div style="position:fixed;left:16px;bottom:16px;z-index:999;padding:6px 14px;border-radius:20px;background:#2a2a2a;color:#fff;font:700 12px/1.6 Karla,Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 4px 14px rgba(0,0,0,.2)">Preview · not published</div>';
	} );
}, 1 );

// WordPress's Preview button on an alert opens the alert page with that alert
add_filter( 'preview_post_link', function ( $link, $post ) {
	if ( ! $post || $post->post_type !== 'skrine_alert' ) {
		return $link;
	}
	return skrine_alert_preview_url( $post->ID );
}, 10, 2 );

function skrine_alert_preview_url( $id ) {
	return add_query_arg(
		array(
			'a'              => SKRINE_PREVIEW_SLUG,
			'skrine_preview' => (int) $id,
			'_skn'           => wp_create_nonce( skrine_preview_nonce_action( $id ) ),
		),
		home_url( 'alert.html' )
	);
}

/* ---------- the edit screen ---------- */

add_action( 'edit_form_after_title', function ( $post ) {
	if ( $post->post_type !== 'skrine_alert' ) {
		return;
	}
	?>
	<div id="skrine-word" class="skrine-word">
		<div class="skrine-word-drop" id="skrine-word-drop">
			<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
			<div>
				<strong>Import from Word</strong>
				<p>Drop the alert's Word file here (.docx, or Word's "Save as XML" file), or
					<label class="button button-secondary skrine-word-choose">Choose file<input type="file" id="skrine-word-file" accept=".docx,.xml,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/xml,application/xml" hidden></label>
				</p>
				<p class="description">Headings, bold and italics, numbered and lettered lists, tables, links, images, alignment and footnotes come across. The site's design sets the fonts, colours and spacing. You can check everything before it goes into the alert.</p>
			</div>
		</div>
		<div class="skrine-word-status" id="skrine-word-status" role="status" aria-live="polite"></div>
		<div class="skrine-word-result" id="skrine-word-result" hidden>
			<div class="skrine-word-found">
				<h3>Found in <span id="skrine-word-name"></span></h3>
				<dl id="skrine-word-summary"></dl>
				<ul class="skrine-word-notes" id="skrine-word-warnings"></ul>
				<label class="skrine-word-opt"><input type="checkbox" id="skrine-word-fields" checked> Also fill in the title, date, authors, practice, topic and excerpt</label>
				<label class="skrine-word-opt"><input type="checkbox" id="skrine-word-bold" checked> Turn bold one-line paragraphs into subheadings</label>
				<div class="skrine-word-actions">
					<button type="button" class="button button-primary button-large" id="skrine-word-use">Use this content</button>
					<button type="button" class="button button-large" id="skrine-word-cancel">Cancel</button>
				</div>
			</div>
			<div class="skrine-word-preview">
				<p class="skrine-pv-label">How it will look on the site</p>
				<div class="skrine-pv-frame" data-device="desktop"><iframe name="skrine-word-frame" id="skrine-word-frame" title="Preview of the imported alert"></iframe></div>
			</div>
		</div>
	</div>
	<?php
} );

add_action( 'add_meta_boxes_skrine_alert', function () {
	add_meta_box( 'skrine_alert_preview', 'Preview on the site', 'skrine_alert_preview_box', 'skrine_alert', 'normal', 'high' );
} );

function skrine_alert_preview_box( $post ) {
	?>
	<div class="skrine-pv-bar">
		<div class="skrine-pv-seg" role="group" aria-label="Screen size">
			<button type="button" class="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span> Desktop</button>
			<button type="button" class="button" data-device="phone" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> Phone</button>
		</div>
		<button type="button" class="button" id="skrine-pv-html" aria-pressed="false"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span> Edit HTML beside the preview</button>
		<button type="button" class="button" id="skrine-pv-refresh"><span class="dashicons dashicons-update" aria-hidden="true"></span> Refresh</button>
		<span class="skrine-pv-state" id="skrine-pv-state" aria-live="polite"></span>
		<a class="button" id="skrine-pv-open" href="#">Open full preview <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
	</div>
	<div class="skrine-pv-split" id="skrine-pv-split">
		<div class="skrine-pv-code" id="skrine-pv-code" hidden>
			<label for="skrine-html" class="screen-reader-text">Alert HTML</label>
			<textarea id="skrine-html" rows="30"></textarea>
			<?php /* <p class="description">Changes here go straight into the alert text and the preview. Footnotes are in the Footnotes field below; link to them with <code>&lt;sup&gt;&lt;a href="#note-1" id="ref-1"&gt;1&lt;/a&gt;&lt;/sup&gt;</code>.</p> */ ?>
			<?php /* (2.18.0: footnotes are added with the "Footnote" button, admin/alert-footnotes.js) */ ?>
			<p class="description">Changes here go straight into the alert text and the preview. To add a footnote, use the "Footnote" button in the text editor's toolbar.</p>
		</div>
		<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this alert"></iframe></div>
	</div>
	<p class="description">Updates as you type. The preview shows the unsaved alert; nothing is published until you press Publish or Update.</p>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || $screen->post_type !== 'skrine_alert' || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	$code = wp_enqueue_code_editor( array( 'type' => 'text/html', 'codemirror' => array( 'lineWrapping' => true ) ) );
	$topics = get_terms( array( 'taxonomy' => 'skrine_topic', 'hide_empty' => false ) );
	wp_enqueue_script( 'wp-api-fetch' );
	wp_enqueue_script( 'skrine-alert-tools', get_template_directory_uri() . '/admin/alert-tools.js', array( 'jquery', 'wp-api-fetch', 'skrine-admin-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-alert-tools', 'SKRINE_ALERT_TOOLS', array(
		'postId'     => $post ? (int) $post->ID : 0,
		'previewUrl' => home_url( 'alert.html?a=' . SKRINE_PREVIEW_SLUG ),
		'openUrl'    => $post ? skrine_alert_preview_url( $post->ID ) : '',
		'nonce'      => $post ? wp_create_nonce( skrine_preview_nonce_action( $post->ID ) ) : '',
		'mammoth'    => get_template_directory_uri() . '/admin/vendor/mammoth.min.js?v=1.8.0',
		'code'       => $code ? $code : null,
		'topics'     => is_array( $topics ) ? array_map( function ( $t ) { return array( 'id' => $t->term_id, 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ); }, $topics ) : array(),
		'labels'     => array_values( array_filter( array_keys( skrine_fields( 'skrine_alert' )['label'][3] ) ) ),
		'home'       => home_url( '/' ),
	) );
} );

/* ---------- 2.18.0: the "Footnote" button (admin/alert-footnotes.js) ----------
   In the alert's text editor (Visual and Text tabs): put the cursor where the number goes, press "Footnote", type
   the footnote. The number is put in the text and the footnote in the Footnotes field, and all footnotes are
   numbered again 1, 2, 3… in the order they appear in the text. The text and the Footnotes field keep exactly the
   format Import from Word writes (<sup><a href="#note-1" id="ref-1">1</a></sup>; one footnote per line). */

function skrine_is_alert_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'skrine_alert' === $screen->post_type && 'post' === $screen->base;
}

add_filter( 'mce_external_plugins', function ( $plugins ) {
	if ( skrine_is_alert_screen() ) {
		$plugins['skrine_footnote'] = get_template_directory_uri() . '/admin/alert-footnotes-mce.js?v=' . SKRINE_VERSION;
		$plugins['skrine_lists']    = get_template_directory_uri() . '/admin/alert-lists-mce.js?v=' . SKRINE_VERSION; // (2.35.0) List settings
	}
	return $plugins;
} );

add_filter( 'mce_buttons', function ( $buttons, $editor_id ) {
	if ( 'content' === $editor_id && skrine_is_alert_screen() ) {
		$buttons[] = 'skrine_footnote';
		$buttons[] = 'skrine_lists'; // (2.35.0)
	}
	return $buttons;
}, 10, 2 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! skrine_is_alert_screen() ) {
		return;
	}
	wp_enqueue_script( 'skrine-alert-footnotes', get_template_directory_uri() . '/admin/alert-footnotes.js', array( 'jquery', 'quicktags' ), SKRINE_VERSION, true );
} );

/* ---------- 2.20.0: section headings for "On this page", and the tidy-up when saving (admin/alert-sections.js) ----------
   The alert page lists the section headings (<h2>) under "On this page" when there are 2 or more. The Paragraph menu
   names only what the alert page uses (Heading 1 is the page title; 4-6 were never meant for alerts: text already
   using them is kept as it is), a "Section heading" button sits in the toolbar, and the "On this page" box lists the
   sections as you type. Saving turns "Heading 1" into section headings, drops empty headings and numbers the
   footnotes again. Import from Word is unchanged (Word's Heading 1 already becomes a section heading). */

add_filter( 'mce_buttons', function ( $buttons, $editor_id ) {
	if ( 'content' !== $editor_id || ! skrine_is_alert_screen() ) {
		return $buttons;
	}
	$at = array_search( 'formatselect', $buttons, true );
	if ( false === $at ) {
		$buttons[] = 'skrine_section';
	} else {
		array_splice( $buttons, $at + 1, 0, array( 'skrine_section' ) );
	}
	return $buttons;
}, 11, 2 );

add_filter( 'tiny_mce_before_init', function ( $init, $editor_id ) {
	if ( 'content' !== $editor_id || ! skrine_is_alert_screen() ) {
		return $init;
	}
	$init['block_formats'] = 'Paragraph=p;Section heading (listed in On this page)=h2;Sub-heading=h3';
	// drawn as on the alert page (css/article.css .ar-body h2): a short red line above (single quotes: see inc/news-tools.php, 2.14.2)
	$init['content_style'] = ( isset( $init['content_style'] ) ? $init['content_style'] . ' ' : '' )
		. 'h2{position:relative;padding-top:18px;margin-top:1.6em;font:700 24px/1.3 Merriweather,Georgia,serif;color:#1d1d1f}'
		. "h2::before{content:'';position:absolute;left:0;top:0;width:36px;height:3px;background:#c32030}"
		. 'h3{font:700 18px/1.4 Merriweather,Georgia,serif}'
		. 'h1{outline:2px dashed #dba617;outline-offset:3px}'
		// (2.35.0) numbered lists as List settings leaves them (admin/alert-lists-mce.js; the alert page: css/article.css)
		. "@counter-style skp-dec{system:extends decimal;prefix:'(';suffix:') '}@counter-style skc-dec{system:extends decimal;suffix:') '}@counter-style skp-la{system:extends lower-alpha;prefix:'(';suffix:') '}@counter-style skc-la{system:extends lower-alpha;suffix:') '}@counter-style skp-ua{system:extends upper-alpha;prefix:'(';suffix:') '}@counter-style skc-ua{system:extends upper-alpha;suffix:') '}@counter-style skp-lr{system:extends lower-roman;prefix:'(';suffix:') '}@counter-style skc-lr{system:extends lower-roman;suffix:') '}@counter-style skp-ur{system:extends upper-roman;prefix:'(';suffix:') '}@counter-style skc-ur{system:extends upper-roman;suffix:') '}ol.sk-la{list-style-type:lower-alpha}ol.sk-ua{list-style-type:upper-alpha}ol.sk-lr{list-style-type:lower-roman}ol.sk-ur{list-style-type:upper-roman}ol.sk-paren{list-style-type:skp-dec}ol.sk-close{list-style-type:skc-dec}ol.sk-paren.sk-la{list-style-type:skp-la}ol.sk-close.sk-la{list-style-type:skc-la}ol.sk-paren.sk-ua{list-style-type:skp-ua}ol.sk-close.sk-ua{list-style-type:skc-ua}ol.sk-paren.sk-lr{list-style-type:skp-lr}ol.sk-close.sk-lr{list-style-type:skc-lr}ol.sk-paren.sk-ur{list-style-type:skp-ur}ol.sk-close.sk-ur{list-style-type:skc-ur}ol.sk-none{list-style-type:none}ol.sk-ind-1{margin-left:30px}ol.sk-ind-2{margin-left:60px}ol.sk-ind-3{margin-left:90px}ol.sk-narrow>li{padding-left:0}ol.sk-wide>li{padding-left:22px}ol.sk-tight>li{margin-bottom:.15em}ol.sk-roomy>li{margin-bottom:1.2em}ol>li{text-align:justify}ol.sk-left>li{text-align:left}";
	return $init;
}, 10, 2 );

/* ---------- 2.48.2: "List settings" for Archive items too (COVID-19, Legal Insights …) ----------
   The same button as in Legal Updates (admin/alert-lists-mce.js): numbering 1. a. A. i. I. (a) …, the number a list
   starts at, a number for one point, indent. The Archive article page already draws them (css/article.css). */
function skrine_is_archive_item_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'skrine_archive' === $screen->post_type && 'post' === $screen->base;
}

add_filter( 'mce_external_plugins', function ( $plugins ) {
	if ( skrine_is_archive_item_screen() ) {
		$plugins['skrine_lists'] = get_template_directory_uri() . '/admin/alert-lists-mce.js?v=' . SKRINE_VERSION;
	}
	return $plugins;
} );

add_filter( 'mce_buttons', function ( $buttons, $editor_id ) {
	if ( 'content' === $editor_id && skrine_is_archive_item_screen() ) {
		$buttons[] = 'skrine_lists';
	}
	return $buttons;
}, 10, 2 );

add_filter( 'tiny_mce_before_init', function ( $init, $editor_id ) {
	if ( 'content' !== $editor_id || ! skrine_is_archive_item_screen() ) {
		return $init;
	}
	// the numbered lists as List settings leaves them (the same rules as for Legal Updates, above)
	$init['content_style'] = ( isset( $init['content_style'] ) ? $init['content_style'] . ' ' : '' )
		. "@counter-style skp-dec{system:extends decimal;prefix:'(';suffix:') '}@counter-style skc-dec{system:extends decimal;suffix:') '}@counter-style skp-la{system:extends lower-alpha;prefix:'(';suffix:') '}@counter-style skc-la{system:extends lower-alpha;suffix:') '}@counter-style skp-ua{system:extends upper-alpha;prefix:'(';suffix:') '}@counter-style skc-ua{system:extends upper-alpha;suffix:') '}@counter-style skp-lr{system:extends lower-roman;prefix:'(';suffix:') '}@counter-style skc-lr{system:extends lower-roman;suffix:') '}@counter-style skp-ur{system:extends upper-roman;prefix:'(';suffix:') '}@counter-style skc-ur{system:extends upper-roman;suffix:') '}ol.sk-la{list-style-type:lower-alpha}ol.sk-ua{list-style-type:upper-alpha}ol.sk-lr{list-style-type:lower-roman}ol.sk-ur{list-style-type:upper-roman}ol.sk-paren{list-style-type:skp-dec}ol.sk-close{list-style-type:skc-dec}ol.sk-paren.sk-la{list-style-type:skp-la}ol.sk-close.sk-la{list-style-type:skc-la}ol.sk-paren.sk-ua{list-style-type:skp-ua}ol.sk-close.sk-ua{list-style-type:skc-ua}ol.sk-paren.sk-lr{list-style-type:skp-lr}ol.sk-close.sk-lr{list-style-type:skc-lr}ol.sk-paren.sk-ur{list-style-type:skp-ur}ol.sk-close.sk-ur{list-style-type:skc-ur}ol.sk-none{list-style-type:none}ol.sk-ind-1{margin-left:30px}ol.sk-ind-2{margin-left:60px}ol.sk-ind-3{margin-left:90px}ol.sk-narrow>li{padding-left:0}ol.sk-wide>li{padding-left:22px}ol.sk-tight>li{margin-bottom:.15em}ol.sk-roomy>li{margin-bottom:1.2em}ol>li{text-align:justify}ol.sk-left>li{text-align:left}";
	return $init;
}, 10, 2 );

add_action( 'add_meta_boxes_skrine_alert', function () {
	add_meta_box( 'skrine_alert_outline', 'On this page', function () {
		echo '<div class="ska-outline" aria-live="polite"></div>';
		echo '<p class="description">Section headings become the “On this page” list beside the alert. To add one, put the cursor on a line and press <strong>Section heading</strong> in the toolbar (or choose it in the Paragraph menu).</p>';
	}, 'skrine_alert', 'side', 'high' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! skrine_is_alert_screen() ) {
		return;
	}
	wp_enqueue_script( 'skrine-alert-sections', get_template_directory_uri() . '/admin/alert-sections.js', array( 'jquery', 'quicktags', 'skrine-alert-footnotes' ), SKRINE_VERSION, true );
} );
