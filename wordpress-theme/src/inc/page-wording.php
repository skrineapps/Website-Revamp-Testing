<?php
/**
 * Page wording without HTML (2.17.0): Pages → Edit on a design page (Alerts, Publications, People, Disclaimer …).
 *
 * Before: each section of the page was a "Custom HTML" block, so one slip (a missing "</div>") could break the
 * layout. Now the edit screen shows only the wording:
 * - "Page wording": one box per piece of text (title, introduction, headings, button labels …), grouped by section,
 *   each saying what it is. A piece that is part of a sentence shows the whole sentence. The labels of buttons,
 *   filters and messages are in a folded group. Everything around the words (the layout, classes, links, the lists
 *   filled in from Alerts, People …) is kept exactly as it is: only the words change.
 * - Long legal text (Disclaimer, PDPA Notice in English and Bahasa Malaysia: the design's "legal-body" parts) has a
 *   simple text editor: paragraphs, headings, bold / italic / underline, lists and links; no HTML tab. What is saved
 *   is cleaned to those (wp_kses), and the page's own styling is applied to it.
 * - A box left empty keeps its words (a page can't lose its title by accident).
 * - Administrators can still open the old HTML blocks ("Advanced: edit the HTML" at the end of the box) for a change
 *   to the structure; the box then isn't shown.
 * What is saved is the page's content as before (the design's HTML with the new words), so the site draws it the
 * same way (inc/page-content.php), and WordPress keeps revisions of it.
 * The Customizer pages (Home, Our Story, Careers …: skrine_customizer_pages()) are not affected.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* is this page a design page whose wording is edited here? (its slug, or '') */
function skrine_pw_slug( $post ) {
	if ( ! $post || 'page' !== $post->post_type || (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return '';
	}
	$slug = $post->post_name;
	if ( '' === $slug || in_array( $slug, skrine_customizer_pages(), true ) || ! file_exists( get_template_directory() . '/content/' . $slug . '.html' ) ) {
		return '';
	}
	return $slug;
}

/* the old HTML blocks, for administrators who ask for them (…&skrine_html=1) */
function skrine_pw_html_mode() {
	return isset( $_GET['skrine_html'] ) && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification
}

/* the HTML the wording is taken from and put back into: the page's content, or the design's wording when it has none
   (the same rule as skrine_page_content(): an old Elementor page's content is the old site's, not used) */
function skrine_pw_base( $post ) {
	$old = get_post_meta( $post->ID, '_elementor_edit_mode', true ) === 'builder';
	$html = $old ? '' : (string) $post->post_content;
	if ( '' === trim( $html ) ) {
		$file = get_template_directory() . '/content/' . skrine_pw_slug( $post ) . '.html';
		$html = file_exists( $file ) ? (string) file_get_contents( $file ) : '';
	}
	return $html;
}

/* ---------- reading the page: its tags and its words ---------- */

/* the HTML in pieces: odd = a tag or comment (scripts, styles and <noscript> whole), even = the text between */
function skrine_pw_tokens( $html ) {
	return preg_split( '#(<!--.*?-->|<script\b.*?</script>|<style\b.*?</style>|<noscript\b.*?</noscript>|<[^>]+>)#si', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE );
}

/**
 * The editable pieces, in order: [ 'i' => token index, 'kind' => text|rich, 'end' => (rich) the closing token,
 * 'label', 'section', 'ui' => a button / filter / message label, 'context' => the whole sentence when it is a part ].
 */
function skrine_pw_slots( $tokens ) {
	$void   = array( 'br', 'img', 'input', 'hr', 'meta', 'link', 'source', 'wbr', 'col', 'area', 'track', 'embed' );
	// the blocks a sentence lives in (a piece inside one shows the whole sentence; not a whole section)
	$blocks = array( 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'label', 'legend', 'button', 'option', 'dt', 'dd', 'figcaption', 'blockquote', 'summary', 'td', 'th' );
	$ui_tags = array( 'button', 'select', 'option', 'label', 'legend', 'form', 'nav', 'fieldset' );
	$ui_class = '/(toolbar|filter|topic-|tab|sr-only|rail|empty|error|step|drop|crumb|search|results|panel)/i';
	$stack  = array();   // frames: [ name, class, id, texts[], slots[] ]
	$slots  = array();
	$sec    = 0;
	$legal  = null;      // the rich slot being read (legal text)
	foreach ( $tokens as $i => $tok ) {
		if ( $i % 2 ) {
			if ( preg_match( '#^<!--\s*wp:html#', $tok ) ) {
				$sec++;
				continue;
			}
			if ( ! preg_match( '#^<(/?)([a-z][a-z0-9]*)\b([^>]*)>#i', $tok, $m ) ) {
				continue;
			}
			$name = strtolower( $m[2] );
			if ( in_array( $name, $void, true ) || '/' === substr( rtrim( $tok, '>' ), -1 ) ) {
				continue;
			}
			if ( $m[1] ) {
				// a closing tag: close up to its frame (forgiving of a missing </p>)
				while ( $stack ) {
					$f = array_pop( $stack );
					if ( $f['slots'] ) {
						$all = trim( preg_replace( '/\s+/u', ' ', implode( '', $f['texts'] ) ) );
						foreach ( $f['slots'] as $k ) {
							$part = $slots[ $k ]['text'];
							if ( '' !== $all && $all !== $part ) {
								$pos = mb_strpos( $all, $part );
								$slots[ $k ]['context'] = false === $pos ? $all : mb_substr( $all, 0, $pos ) . '[' . $part . ']' . mb_substr( $all, $pos + mb_strlen( $part ) );
							}
						}
					}
					if ( $f['name'] === $name ) {
						break;
					}
				}
				if ( null !== $legal && 'article' === $name && count( $stack ) === $slots[ $legal ]['depth'] ) {
					$slots[ $legal ]['end'] = $i;
					$legal = null;
				}
				continue;
			}
			preg_match( '#\bclass="([^"]*)"#i', $m[3], $c );
			preg_match( '#\bid="([^"]*)"#i', $m[3], $d );
			$stack[] = array( 'name' => $name, 'class' => isset( $c[1] ) ? $c[1] : '', 'id' => isset( $d[1] ) ? $d[1] : '', 'texts' => array(), 'slots' => array() );
			// the legal text (Disclaimer, PDPA Notice): one text editor for the whole part
			if ( null === $legal && 'article' === $name && preg_match( '/\blegal-body\b/', isset( $c[1] ) ? $c[1] : '' ) ) {
				preg_match( '#\blang="([^"]*)"#i', $m[3], $l );
				$names = array( 'en' => 'English', 'ms' => 'Bahasa Malaysia', 'zh' => 'Chinese' );
				$lang  = isset( $l[1] ) ? ( isset( $names[ $l[1] ] ) ? $names[ $l[1] ] : $l[1] ) : '';
				$slots[] = array( 'i' => $i, 'kind' => 'rich', 'end' => null, 'depth' => count( $stack ) - 1, 'section' => $sec, 'ui' => false, 'text' => '',
					'label' => 'The text' . ( $lang ? ' (' . $lang . ')' : '' ) );
				$legal = count( $slots ) - 1;
			}
			continue;
		}
		if ( null !== $legal ) {
			continue;
		}
		$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $tok, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		foreach ( $stack as $j => $f ) {
			$stack[ $j ]['texts'][] = ' ' . $text . ' ';
		}
		// words only: not blank, not just symbols, not a theme shortcode ([skrine_alert_index] draws a list)
		if ( '' === $text || ! preg_match( '/[\p{L}\p{N}]/u', $text ) || preg_match( '/^\[[a-z_]+[^\]]*\]$/', $text ) || ! $stack ) {
			continue;
		}
		$top = $stack[ count( $stack ) - 1 ];
		// the block it is part of (for its label and its sentence)
		$b = count( $stack ) - 1;
		while ( $b > 0 && ! in_array( $stack[ $b ]['name'], $blocks, true ) ) {
			$b--;
		}
		if ( ! in_array( $stack[ $b ]['name'], $blocks, true ) ) {
			$b = count( $stack ) - 1; // in no sentence block (e.g. a button link): on its own
		}
		$ui = false;
		foreach ( $stack as $f ) {
			if ( in_array( $f['name'], $ui_tags, true ) || preg_match( $ui_class, $f['class'] . ' ' . $f['id'] ) ) {
				$ui = true;
			}
		}
		$slots[] = array( 'i' => $i, 'kind' => 'text', 'section' => $sec, 'ui' => $ui, 'text' => $text, 'context' => '',
			'label' => skrine_pw_label( $top, $stack[ $b ] ) );
		$stack[ $b ]['slots'][] = count( $slots ) - 1;
	}
	return $slots;
}

/* what a piece of text is, in words */
function skrine_pw_label( $el, $block ) {
	$n = $el['name'];
	$c = ' ' . $el['class'] . ' ';
	if ( 'h1' === $n ) {
		return 'Page title';
	}
	if ( in_array( $n, array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ) {
		return 'Heading';
	}
	if ( false !== strpos( $c, 'eyebrow' ) ) {
		return 'Small label above the title';
	}
	if ( false !== strpos( $c, 'page-intro' ) ) {
		return 'Introduction';
	}
	if ( 'a' === $n ) {
		return false !== strpos( $c, ' btn' ) ? 'Button' : 'Link text';
	}
	if ( 'button' === $n ) {
		return 'Button';
	}
	if ( 'li' === $n ) {
		return 'List item';
	}
	if ( in_array( $n, array( 'label', 'legend' ), true ) || 'label' === $block['name'] ) {
		return 'Label';
	}
	if ( 'option' === $n ) {
		return 'Choice in a list';
	}
	return 'Text';
}

/* ---------- the edit screen ---------- */

// the design pages open in the classic screen with the box instead of the block editor's HTML blocks
add_filter( 'use_block_editor_for_post', function ( $use, $post ) {
	return ( skrine_pw_slug( $post ) && ! skrine_pw_html_mode() ) ? false : $use;
}, 20, 2 );

add_action( 'add_meta_boxes_page', function ( $post ) {
	if ( ! skrine_pw_slug( $post ) || skrine_pw_html_mode() ) {
		return;
	}
	// the text box of the classic editor would show the HTML: not for these pages
	remove_post_type_support( 'page', 'editor' );
	add_meta_box( 'skrine_page_wording', 'Page wording', 'skrine_pw_box', 'page', 'normal', 'high' );
} );

function skrine_pw_box( $post ) {
	$html   = skrine_pw_base( $post );
	$tokens = skrine_pw_tokens( $html );
	$slots  = skrine_pw_slots( $tokens );
	wp_nonce_field( 'skrine_pw', 'skrine_pw_nonce' );
	echo '<input type="hidden" name="skrine_pw_base" value="' . esc_attr( md5( $html ) ) . '">';
	echo '<p class="skpw-intro">Change the words of this page here. The layout, photos and lists (alerts, people, news …, which come from their own menus) stay as the design has them, so nothing here can break the page. '
		. 'A box left empty keeps its words. Press <strong>Update</strong> to save, then view the page.</p>';
	if ( ! $slots ) {
		echo '<p><em>This page has no wording of its own to change: everything on it comes from its menus.</em></p>';
	}

	// sections, with their main wording; the labels of buttons, filters and messages after them, folded
	$main = array();
	$ui   = array();
	$name = array();
	foreach ( $slots as $k => $s ) {
		if ( 'text' === $s['kind'] && ! isset( $name[ $s['section'] ] ) && in_array( $s['label'], array( 'Page title', 'Heading' ), true ) ) {
			$name[ $s['section'] ] = $s['text'];
		}
		if ( $s['ui'] ) {
			$ui[ $s['section'] ][] = $k;
		} else {
			$main[ $s['section'] ][] = $k;
		}
	}
	$n = 0;
	foreach ( $main as $sec => $keys ) {
		$n++;
		echo '<div class="skpw-section"><h3>' . esc_html( 'Section ' . $n . ( isset( $name[ $sec ] ) ? ': ' . $name[ $sec ] : '' ) ) . '</h3>';
		foreach ( $keys as $k ) {
			skrine_pw_field( $k, $slots[ $k ], $tokens );
		}
		echo '</div>';
	}
	if ( $ui ) {
		$count = array_sum( array_map( 'count', $ui ) );
		echo '<details class="skpw-ui"><summary>' . esc_html( 'Buttons, filters and messages (' . $count . ')' ) . '</summary>'
			. '<p class="description">The words on buttons, in filters and forms, and the messages shown when a search finds nothing. Change them with care: keep them short.</p>';
		foreach ( $ui as $sec => $keys ) {
			echo '<div class="skpw-section">';
			foreach ( $keys as $k ) {
				skrine_pw_field( $k, $slots[ $k ], $tokens );
			}
			echo '</div>';
		}
		echo '</details>';
	}
	if ( current_user_can( 'manage_options' ) ) {
		$url = add_query_arg( 'skrine_html', '1', get_edit_post_link( $post->ID, 'raw' ) );
		echo '<p class="skpw-advanced">Administrators only: <a href="' . esc_url( $url ) . '">Advanced: edit the HTML</a> (to change the structure; one mistake there can break the page).</p>';
	}
}

function skrine_pw_field( $k, $s, $tokens ) {
	$id = 'skpw_' . $k;
	echo '<div class="skpw-field">';
	if ( 'rich' === $s['kind'] ) {
		echo '<p class="skpw-label"><label for="' . esc_attr( $id ) . '">' . esc_html( $s['label'] ) . '</label></p>';
		$inner = implode( '', array_slice( $tokens, $s['i'] + 1, max( 0, (int) $s['end'] - $s['i'] - 1 ) ) );
		wp_editor( trim( $inner ), $id, array(
			'textarea_name' => 'skrine_pw[' . $k . ']',
			'media_buttons' => false,
			'quicktags'     => false,
			'wpautop'       => false,
			'teeny'         => false,
			'textarea_rows' => 18,
			// (plain words only in these settings: WordPress writes them into a script without escaping quotes)
			'tinymce'       => array(
				'toolbar1'      => 'formatselect,bold,italic,underline,bullist,numlist,link,unlink,undo,redo',
				'toolbar2'      => '',
				'block_formats' => 'Paragraph=p;Heading=h2;Sub-heading=h3',
			),
		) );
		echo '<p class="description">Paragraphs, headings, bold, italic, underline, lists and links. The page\'s own styling is applied when it is shown.</p></div>';
		return;
	}
	echo '<p class="skpw-label"><label for="' . esc_attr( $id ) . '">' . esc_html( $s['label'] ) . '</label></p>';
	if ( mb_strlen( $s['text'] ) > 70 ) {
		echo '<textarea class="large-text" rows="' . esc_attr( min( 6, 1 + (int) ceil( mb_strlen( $s['text'] ) / 110 ) ) ) . '" id="' . esc_attr( $id ) . '" name="skrine_pw[' . esc_attr( $k ) . ']">' . esc_textarea( $s['text'] ) . '</textarea>';
	} else {
		echo '<input type="text" class="large-text" id="' . esc_attr( $id ) . '" name="skrine_pw[' . esc_attr( $k ) . ']" value="' . esc_attr( $s['text'] ) . '">';
	}
	if ( ! empty( $s['context'] ) ) {
		echo '<p class="description">Part of: “' . esc_html( $s['context'] ) . '” (the part in [ ] is this box).</p>';
	}
	echo '</div>';
}

/* ---------- saving: the new words put back into the page's HTML ---------- */

/* the HTML with the new words; null when the page changed since the screen was opened */
function skrine_pw_apply( $html, $in, $hash = null ) {
	if ( null !== $hash && md5( $html ) !== $hash ) {
		return null;
	}
	$tokens = skrine_pw_tokens( $html );
	$allowed = array(
		'p' => array(), 'br' => array(), 'h2' => array(), 'h3' => array(), 'h4' => array(),
		'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 'sup' => array(), 'sub' => array(),
		'span' => array( 'style' => true ),
		'ul' => array(), 'ol' => array( 'start' => true, 'type' => true ), 'li' => array(),
		'a' => array( 'href' => true, 'target' => true, 'rel' => true, 'title' => true ),
		'blockquote' => array(),
	);
	foreach ( skrine_pw_slots( $tokens ) as $k => $s ) {
		if ( ! isset( $in[ $k ] ) ) {
			continue;
		}
		if ( 'rich' === $s['kind'] ) {
			if ( null === $s['end'] ) {
				continue;
			}
			$new = trim( wp_kses( (string) $in[ $k ], $allowed ) );
			if ( '' === trim( wp_strip_all_tags( $new ) ) ) {
				continue; // emptied: kept as it was
			}
			$old = trim( implode( '', array_slice( $tokens, $s['i'] + 1, $s['end'] - $s['i'] - 1 ) ) );
			if ( $new === $old ) {
				continue;
			}
			for ( $j = $s['i'] + 1; $j < $s['end']; $j++ ) {
				$tokens[ $j ] = '';
			}
			$tokens[ $s['i'] + 1 ] = "\n" . $new . "\n";
			continue;
		}
		$new = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $in[ $k ] ) ) );
		if ( '' === $new || $new === $s['text'] ) {
			continue; // empty: kept; unchanged: left exactly as it was
		}
		$tok = $tokens[ $s['i'] ];
		preg_match( '/^\s*/u', $tok, $lead );
		preg_match( '/\s*$/u', $tok, $trail );
		$tokens[ $s['i'] ] = $lead[0] . esc_html( $new ) . $trail[0];
	}
	return implode( '', $tokens );
}

add_filter( 'wp_insert_post_data', function ( $data, $postarr ) {
	// phpcs:disable WordPress.Security.NonceVerification -- checked here
	if ( empty( $postarr['ID'] ) || 'page' !== $data['post_type'] || ! isset( $_POST['skrine_pw_nonce'], $_POST['skrine_pw'] ) ) {
		return $data;
	}
	if ( ! wp_verify_nonce( sanitize_key( $_POST['skrine_pw_nonce'] ), 'skrine_pw' ) || ! current_user_can( 'edit_post', (int) $postarr['ID'] ) ) {
		return $data;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( (int) $postarr['ID'] ) ) {
		return $data;
	}
	$post = get_post( (int) $postarr['ID'] );
	if ( ! skrine_pw_slug( $post ) ) {
		return $data;
	}
	$in   = (array) wp_unslash( $_POST['skrine_pw'] );
	$hash = isset( $_POST['skrine_pw_base'] ) ? sanitize_key( wp_unslash( $_POST['skrine_pw_base'] ) ) : '';
	// phpcs:enable
	$base = skrine_pw_base( $post );
	$new  = skrine_pw_apply( $base, $in, $hash );
	if ( null === $new ) {
		set_transient( 'skrine_pw_stale_' . get_current_user_id(), 1, 120 );
		return $data;
	}
	if ( $new !== $base ) {
		$data['post_content'] = wp_slash( $new );
		// (an old Elementor page now has the design's wording: not the old site's any more)
		delete_post_meta( $post->ID, '_elementor_edit_mode' );
	}
	return $data;
}, 10, 2 );

add_action( 'admin_notices', function () {
	$key = 'skrine_pw_stale_' . get_current_user_id();
	if ( get_transient( $key ) ) {
		delete_transient( $key );
		echo '<div class="notice notice-error"><p><strong>The wording was not saved:</strong> the page was changed by someone else (or in another tab) while you were editing, so your changes were not kept. Below is the page as it is now: please make your changes again and press Update.</p></div>';
	}
} );

/* the box's look (admin/admin.css, .skpw-…) */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && 'page' === $screen->post_type ) {
		wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
	}
} );

/* ---------- live preview (2.17.1) ----------
   A "Preview" box under the wording: the real page, drawing the words on the screen now (unsaved), at desktop or
   phone width, updated as you type; the text you are in is scrolled to and outlined (admin/page-wording.js).
   The words are posted to the page itself; only someone who can edit the page, with the screen's nonce, gets them. */

function skrine_pw_preview_nonce_action( $id ) {
	return 'skrine_pw_preview_' . (int) $id;
}

/* the page's HTML with the posted words, when this request is a preview of $post; null otherwise */
function skrine_pw_preview_html( $post ) {
	static $done = array();
	if ( ! $post ) {
		return null;
	}
	if ( array_key_exists( $post->ID, $done ) ) {
		return $done[ $post->ID ];
	}
	$done[ $post->ID ] = null;
	// phpcs:disable WordPress.Security.NonceVerification -- checked below
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || ! isset( $_POST['skrine_pw_preview'], $_POST['_skn'] ) ) {
		return null;
	}
	if ( (int) $_POST['skrine_pw_preview'] !== (int) $post->ID || ! is_user_logged_in() || ! current_user_can( 'edit_post', $post->ID ) ) {
		return null;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_skn'] ) ), skrine_pw_preview_nonce_action( $post->ID ) ) || ! skrine_pw_slug( $post ) ) {
		return null;
	}
	$in   = isset( $_POST['skrine_pw'] ) ? (array) wp_unslash( $_POST['skrine_pw'] ) : array();
	$hash = isset( $_POST['skrine_pw_base'] ) ? sanitize_key( wp_unslash( $_POST['skrine_pw_base'] ) ) : null;
	// phpcs:enable
	$base = skrine_pw_base( $post );
	$new  = skrine_pw_apply( $base, $in, $hash );
	// (changed elsewhere since the screen opened: the page as it is saved)
	$done[ $post->ID ] = null === $new ? $base : $new;
	return $done[ $post->ID ];
}

add_filter( 'skrine_page_html', function ( $html, $post ) {
	$pv = skrine_pw_preview_html( $post );
	return null === $pv ? $html : $pv;
}, 10, 2 );

add_action( 'template_redirect', function () {
	$q = get_queried_object();
	if ( ! ( $q instanceof WP_Post ) || null === skrine_pw_preview_html( $q ) ) {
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

add_action( 'add_meta_boxes_page', function ( $post ) {
	if ( ! skrine_pw_slug( $post ) || skrine_pw_html_mode() ) {
		return;
	}
	// above the wording (added first), and kept in view while the boxes below scroll (admin.css)
	add_meta_box( 'skrine_pw_preview', 'Preview', 'skrine_pw_preview_box', 'page', 'normal', 'high' );
}, 9 );

function skrine_pw_preview_box() {
	?>
	<div class="skrine-pv-bar">
		<div class="skrine-pv-seg" role="group" aria-label="Screen size">
			<button type="button" class="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span> Desktop</button>
			<button type="button" class="button" data-device="phone" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> Phone</button>
		</div>
		<button type="button" class="button" id="skrine-pv-refresh"><span class="dashicons dashicons-update" aria-hidden="true"></span> Refresh</button>
		<span class="skrine-pv-state" id="skrine-pv-state" aria-live="polite"></span>
	</div>
	<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this page"></iframe></div>
	<p class="description">The real page with the words on this screen now (unsaved). It updates as you type, and the text you are in is outlined in red. Nothing changes on the site until you press Update.</p>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	if ( ! $post || ! skrine_pw_slug( $post ) || skrine_pw_html_mode() ) {
		return;
	}
	wp_enqueue_script( 'skrine-page-wording', get_template_directory_uri() . '/admin/page-wording.js', array( 'jquery' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-page-wording', 'SKRINE_PAGE_WORDING', array(
		'postId'     => (int) $post->ID,
		'previewUrl' => get_permalink( $post ),
		'nonce'      => wp_create_nonce( skrine_pw_preview_nonce_action( $post->ID ) ),
	) );
} );
