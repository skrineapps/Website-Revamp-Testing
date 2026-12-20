<?php
/**
 * Practice Areas: an easier edit screen (2.19.0).
 *
 * - Boxes instead of text formats, each with "See an example" (admin/person-fields.js, the same as People):
 *   Overview (a box per paragraph), Our Work (a group heading and its points), Matters you add (a card: optional
 *   title and the matter), Recognition (Directory, Year, Ranked for, Band / tier), Accolades (quote and source),
 *   and the hide / also-show lists (one title per box, with the titles to pick from). What is saved is the same
 *   text as before, so the pages read it the same way.
 * - Tabs (admin/practice-tools.js): "Practice page" and, once "Disputes side" is ticked, "Disputes page"; the fields
 *   needed rarely (page address, profile-heading words, the "note when empty" lines, how Insights are picked) are in
 *   "Advanced settings", folded.
 * - Type: a short dropdown with an explanation under it that follows the choice.
 * - Preview on the site: the practice area's page (or its disputes page) drawing what is on the screen (unsaved),
 *   desktop or phone (admin/news-tools.js, as News and Events).
 * - "Before you publish" checks (admin/publish-checks.js).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* the boxes for each field (the disputes side "d_…" gets the same) */
function skrine_practice_field_ui() {
	$one = array(
		'intro'          => array(
			'kind'        => 'list',
			'help'        => 'The text at the top of the page. One box per paragraph (Enter starts the next one).',
			'add'         => 'Add paragraph',
			'placeholder' => 'A paragraph about the practice…',
			'example'     => array(
				'Skrine\'s Banking and Finance practice advises local and foreign banks, financial institutions and corporate borrowers on the full range of financing transactions.',
				'The team is regularly ranked among the leading banking practices in Malaysia.',
			),
		),
		'groups'         => array(
			'kind'     => 'sections',
			'help'     => 'The kinds of work the team does. Each group is a heading on the page with its points under it.',
			'add'      => 'Add area of work',
			'addItem'  => 'Add point',
			'headPh'   => 'Area of work, e.g. Islamic Finance and Sukuk (leave empty for points with no heading)',
			'itemPh'   => 'A point, e.g. Sukuk issuances and programmes',
			'example'  => array(
				array( 'Islamic Finance and Sukuk', array( 'Sukuk issuances and programmes', 'Shariah-compliant financing structures' ) ),
				array( 'Project Finance', array( 'Financing of power and infrastructure projects' ) ),
			),
		),
		'recognition'    => array(
			'kind'        => 'ranks',
			'help'        => 'One badge each in the Recognition section. Only the directory is needed; add the year, what it is ranked for and the band or tier when known.',
			'add'         => 'Add ranking',
			'directories' => array( 'Chambers Asia-Pacific', 'Chambers Global', 'Legal 500 Asia Pacific', 'IFLR1000', 'asialaw', 'Benchmark Litigation', 'Managing IP', 'IAM Patent 1000', 'WTR 1000', 'Who\'s Who Legal' ),
			'tiers'       => array( 'Band 1', 'Band 2', 'Band 3', 'Band 4', 'Band 5', 'Tier 1', 'Tier 2', 'Tier 3', 'Tier 4', 'Highly regarded', 'Recommended', 'Notable' ),
			'example'     => array(
				array( 'Chambers Asia-Pacific', '2026', 'Banking & Finance (Malaysia)', 'Band 1' ),
				array( 'Legal 500 Asia Pacific', '2026', 'Banking and finance (Malaysia)', 'Tier 1' ),
				array( 'IFLR1000', '', '', '' ),
			),
		),
		'matters'        => array(
			'kind'    => 'matters',
			// 'help'    => 'Your own matters, shown first under Selected Matters, in this order. The title is optional (one is made from the text).',
			// (2.32.0: only these show; none = no section)
			'help'    => 'The matters shown under Selected Matters, in this order (only these show). Leave it empty and the page has no Selected Matters section. The title is optional (one is made from the text).',
			'add'     => 'Add matter',
			'titlePh' => 'Card title (optional), e.g. RM2 billion sukuk programme',
			'itemPh'  => 'The matter, e.g. Acted for ABC Berhad on its RM2 billion Islamic medium-term notes programme.',
			'example' => array(
				array( 'RM2 billion sukuk programme', 'Acted for ABC Berhad on its RM2 billion Islamic medium-term notes programme.' ),
				array( '', 'Advised a consortium of banks on the refinancing of a toll highway concession.' ),
			),
		),
		'quotes'         => array(
			'kind'     => 'quotes',
			// 'help'     => 'The quotes band at the top of the page (up to two are shown). Leave it empty for no band.',
			'help'     => 'The quotes band at the top of the page (all of them show, one after another). Leave it empty for no band.',
			'add'      => 'Add quote',
			'quotePh'  => 'The quote, without quotation marks',
			'sourcePh' => 'Who said it, e.g. Chambers Asia-Pacific 2026',
			'example'  => array( array( 'A top-tier team with deep expertise in complex financing.', 'Chambers Asia-Pacific 2026' ) ),
		),
		// (2.32.0: "Matters to hide" taken out: only the typed matters show, so there is nothing to hide)
		// 'matters_hide'   => array(
		// 	'kind'        => 'list',
		// 	'help'        => 'Matters not to show (e.g. one taken from a lawyer\'s profile that doesn\'t fit): the card\'s title as shown on the page, or the first words of the matter.',
		// 	'add'         => 'Add a matter to hide',
		// 	'placeholder' => 'The card\'s title, or the first words of the matter',
		// ),
		'insights_add'   => array(
			'kind'        => 'list',
			'suggest'     => 'news',
			'warn'        => 'No alert or publication with exactly this title',
			'help'        => 'Alerts or publications to show here as well. Start typing a title and pick it from the list.',
			'add'         => 'Add an alert or publication',
			'placeholder' => 'Start typing the title…',
		),
		'insights_hide'  => array(
			'kind'        => 'list',
			'suggest'     => 'news',
			'warn'        => 'No alert or publication with exactly this title',
			'help'        => 'Alerts or publications not to show here. Start typing a title and pick it from the list.',
			'add'         => 'Add one to hide',
			'placeholder' => 'Start typing the title…',
		),
	);
	$out = array();
	foreach ( $one as $k => $f ) {
		$out[ $k ]        = $f;
		$out[ 'd_' . $k ] = $f;
	}
	$out['d_intro']['help']   = 'The text at the top of the disputes page. One box per paragraph.';
	$out['d_groups']['help']  = 'The kinds of disputes the team handles. Each group is a heading with its points under it.';
	$out['d_groups']['headPh'] = 'Kind of dispute, e.g. Banking Litigation (leave empty for points with no heading)';
	// $out['d_quotes']['help']  = 'The quotes band at the top of the disputes page (up to two are shown).';
	$out['d_quotes']['help']  = 'The quotes band at the top of the disputes page (all of them show, one after another).';
	// (2.32.0) only typed matters show
	// $out['d_matters']['help'] = 'The disputes team\'s matters: on the disputes page, and among the practice page\'s Selected Matters as red cards (only these show). The title is optional (one is made from the text).';
	$out['d_matters']['help'] = 'The disputes team\'s matters: only on the disputes page (opened from Dispute Resolution), in this order (only these show). The practice area page shows only its own matters. The title is optional (one is made from the text).';
	return $out;
}

/* titles of alerts and publications, for the Insights lists */
function skrine_practice_insight_titles() {
	global $wpdb;
	$rows = $wpdb->get_col( "SELECT post_title FROM {$wpdb->posts} WHERE post_type IN ( 'skrine_alert', 'skrine_publication' ) AND post_status = 'publish' ORDER BY post_date DESC LIMIT 800" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return array_values( array_unique( array_map( function ( $t ) {
		return html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' );
	}, (array) $rows ) ) );
}

/* what each Type means (shown under the dropdown, following the choice) */
function skrine_practice_kind_help() {
	return array(
		'practice'      => 'An advisory practice, with a tile on the Practice Areas page. If the team also handles court or arbitration work in it, tick "Disputes side" further down: that gives it a second page, listed under Dispute Resolution.',
		'disputes-only' => 'A practice that is all disputes, with its own tile on the Practice Areas page (e.g. Arbitration).',
		'dispute-area'  => 'A dispute topic with no advisory practice of its own: listed under Dispute Resolution only, with no tile on the Practice Areas page (e.g. Civil, Probate).',
		'hub'           => 'The Dispute Resolution page itself, which lists every area of dispute. There is only one.',
	);
}

/* ---------- the preview ---------- */

/* the practice area being previewed (its ID), with the screen's values; 0 when this isn't a preview */
function skrine_practice_preview_id() {
	static $id = null;
	if ( null !== $id ) {
		return $id;
	}
	$id = 0;
	// phpcs:disable WordPress.Security.NonceVerification -- checked below
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		return 0;
	}
	$pid = isset( $_POST['skrine_preview'] ) ? absint( $_POST['skrine_preview'] ) : 0;
	if ( ! $pid || ! is_user_logged_in() || ! current_user_can( 'edit_post', $pid ) ) {
		return 0;
	}
	$nonce = isset( $_POST['_skn'] ) ? sanitize_key( wp_unslash( $_POST['_skn'] ) ) : '';
	$post  = get_post( $pid );
	// phpcs:enable
	if ( ! wp_verify_nonce( $nonce, skrine_preview_nonce_action( $pid ) ) || ! $post || 'skrine_practice' !== $post->post_type ) {
		return 0;
	}
	$id = $pid;
	return $id;
}

/* the screen's value of a field (sanitised as when saved), or null when it wasn't sent */
function skrine_practice_preview_value( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- the preview was checked (skrine_practice_preview_id)
	$meta = isset( $_POST['sk_meta'] ) && is_array( $_POST['sk_meta'] ) ? wp_unslash( $_POST['sk_meta'] ) : array();
	if ( ! array_key_exists( $key, $meta ) ) {
		return null;
	}
	// (by name, not through skrine_fields(): that reads other practice areas' fields, which come back here)
	$v    = (string) $meta[ $key ];
	$base = preg_replace( '/^d_/', '', $key );
	if ( in_array( $base, array( 'intro', 'contacts', 'groups', 'recognition', 'matters', 'matters_hide', 'insight_labels', 'insight_topics', 'insights_add', 'insights_hide', 'quotes', 'dr_list' ), true ) ) {
		return sanitize_textarea_field( $v );
	}
	if ( 'img' === $base ) {
		return preg_match( '#^([a-z][a-z0-9+.-]*:|//)#i', trim( $v ) ) ? esc_url_raw( trim( $v ) ) : sanitize_text_field( $v );
	}
	if ( 'has_disputes' === $base ) {
		return $v ? '1' : '';
	}
	return sanitize_text_field( $v );
}

// while previewing, this practice area's fields are the screen's (the page's data is built from them)
add_filter( 'get_post_metadata', function ( $value, $object_id, $meta_key, $single ) {
	$id = skrine_practice_preview_id();
	if ( ! $id || (int) $object_id !== $id || 0 !== strpos( (string) $meta_key, '_sk_' ) ) {
		return $value;
	}
	$v = skrine_practice_preview_value( substr( $meta_key, 4 ) );
	if ( null === $v ) {
		return $value;
	}
	return array( $v );
}, 10, 4 );

// (2.19.1) a practice area not published yet (a draft) is still drawn in its preview: it is added to the list
// the page is built from (otherwise the page says "Practice area not found")
add_filter( 'skrine_practice_posts', function ( $posts ) {
	$id = skrine_practice_preview_id();
	if ( ! $id ) {
		return $posts;
	}
	foreach ( $posts as $p ) {
		if ( (int) $p->ID === $id ) {
			return $posts;
		}
	}
	$post = get_post( $id );
	if ( $post && '' !== $post->post_name ) {
		$posts[] = $post;
	}
	return $posts;
} );

// the page's data, built again with the screen's values (not the saved copy)
add_action( 'skrine_data_printed', function ( $set ) {
	if ( 'practices' !== $set || ! skrine_practice_preview_id() ) {
		return;
	}
	$id    = skrine_practice_preview_id();
	$post  = get_post( $id );
	$data  = skrine_practices_data();
	// phpcs:ignore WordPress.Security.NonceVerification -- checked (skrine_practice_preview_id)
	$title = isset( $_POST['sk_title'] ) ? sanitize_text_field( wp_unslash( $_POST['sk_title'] ) ) : '';
	if ( '' !== $title && $post ) {
		$old = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
		if ( isset( $data['practices'] ) && is_array( $data['practices'] ) ) {
			foreach ( $data['practices'] as $i => $p ) {
				if ( isset( $p['slug'] ) && $p['slug'] === $post->post_name ) {
					$data['practices'][ $i ]['title'] = $title;
				}
			}
		}
		// (the disputes pages are an object in the data: keyed by address)
		$disputes = isset( $data['disputes'] ) ? (array) $data['disputes'] : array();
		foreach ( $disputes as $k => $d ) {
			if ( (string) $k === $post->post_name ) {
				$disputes[ $k ]['title'] = $title;
			} elseif ( isset( $d['parent'] ) && $d['parent'] === $post->post_name && isset( $d['title'] ) && $d['title'] === $old . ' Disputes' ) {
				$disputes[ $k ]['title'] = $title . ' Disputes';
			}
		}
		$data['disputes'] = (object) $disputes;
	}
	echo '<script>window.SKRINE_CAPABILITIES_V2 = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ";</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
} );

add_action( 'template_redirect', function () {
	if ( ! skrine_practice_preview_id() ) {
		return;
	}
	nocache_headers();
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'show_admin_bar', '__return_false' );
	add_action( 'wp_footer', function () {
		echo '<div style="position:fixed;left:16px;bottom:16px;z-index:999;padding:6px 14px;border-radius:20px;background:#2a2a2a;color:#fff;font:700 12px/1.6 Karla,Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 4px 14px rgba(0,0,0,.2)">Preview · not published</div>';
		echo '<script>window.addEventListener("load", function () { Array.prototype.forEach.call(document.querySelectorAll(".reveal"), function (n) { n.classList.add("is-visible"); }); });</script>';
	} );
}, 1 );

/* ---------- the edit screen ---------- */
add_action( 'add_meta_boxes_skrine_practice', function ( $post ) {
	add_meta_box( 'skrine_practice_preview', 'Preview on the site', 'skrine_practice_preview_box', 'skrine_practice', 'normal', 'high' );
} );

function skrine_practice_preview_box( $post ) {
	if ( '' === $post->post_name ) {
		echo '<p class="description">Save a draft first (with the practice area\'s name as the title): the preview needs the page\'s address.</p>';
		return;
	}
	?>
	<div class="skrine-pv-bar">
		<div class="skrine-pv-seg" role="group" aria-label="Screen size">
			<button type="button" class="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span> Desktop</button>
			<button type="button" class="button" data-device="phone" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> Phone</button>
		</div>
		<div class="skrine-pv-seg skrine-pv-view skpa-pv-page" role="group" aria-label="Page">
			<button type="button" class="button" data-view="practice" aria-pressed="true">Practice page</button>
			<button type="button" class="button" data-view="disputes" aria-pressed="false">Disputes page</button>
		</div>
		<button type="button" class="button" id="skrine-pv-refresh"><span class="dashicons dashicons-update" aria-hidden="true"></span> Refresh</button>
		<span class="skrine-pv-state" id="skrine-pv-state" aria-live="polite"></span>
	</div>
	<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this practice area"></iframe></div>
	<p class="description">The practice area's page with what is on this screen now (unsaved). It updates as you type; nothing is published until you press Publish or Update.</p>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'skrine_practice' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
	// the boxes (the same script as People, with this screen's fields)
	wp_enqueue_script( 'skrine-practice-fields', get_template_directory_uri() . '/admin/person-fields.js', array( 'jquery', 'skrine-admin-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-practice-fields', 'SKRINE_PERSON_FIELDS', array(
		'fields'   => skrine_practice_field_ui(),
		'practice' => array(),
		'used'     => array(),
		'news'     => skrine_practice_insight_titles(),
	) );
	// tabs, Advanced settings, the Type explanation
	$slug  = $post ? $post->post_name : '';
	$dslug = $post ? sanitize_title( skrine_meta( $post->ID, 'd_slug' ) ?: $slug . '-disputes' ) : '';
	wp_enqueue_script( 'skrine-practice-tools', get_template_directory_uri() . '/admin/practice-tools.js', array( 'jquery', 'skrine-practice-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-practice-tools', 'SKRINE_PRACTICE_SCREEN', array(
		'kindHelp' => skrine_practice_kind_help(),
		'urls'     => array(
			'practice' => $slug ? home_url( 'practice-area-v2.html?area=' . rawurlencode( $slug ) ) : '',
			'topic'    => $slug ? home_url( 'practice-area-v2.html?disputes=' . rawurlencode( $slug ) ) : '',
			'disputes' => $dslug ? home_url( 'practice-area-v2.html?disputes=' . rawurlencode( $dslug ) ) : '',
		),
	) );
	// the preview (as News and Events)
	if ( $post && '' !== $post->post_name ) {
		wp_enqueue_script( 'skrine-practice-preview', get_template_directory_uri() . '/admin/news-tools.js', array( 'jquery', 'skrine-admin-fields', 'skrine-practice-tools' ), SKRINE_VERSION, true );
		wp_localize_script( 'skrine-practice-preview', 'SKRINE_PRACTICE_TOOLS', array(
			'postId'     => (int) $post->ID,
			'box'        => 'skrine_practice_preview',
			'meta'       => array_keys( array_filter( skrine_fields( 'skrine_practice' ), function ( $d ) { return 'heading' !== $d[1]; } ) ),
			'previewUrl' => home_url( 'practice-area-v2.html?area=' . rawurlencode( $post->post_name ) ),
			'actionFor'  => 'skrinePracticePreviewUrl',
			'openUrl'    => '',
			'nonce'      => wp_create_nonce( skrine_preview_nonce_action( $post->ID ) ),
		) );
	}
} );
