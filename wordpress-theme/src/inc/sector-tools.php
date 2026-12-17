<?php
/**
 * Sectors: an easier edit screen (2.23.0), the same as Practice Areas (inc/practice-tools.php).
 *
 * - Boxes instead of text formats, each with "See an example" (admin/person-fields.js): Overview (a box per
 *   paragraph), Our Work (a group heading and its points), and on the disputes side also Accolades, Recognition,
 *   Matters you add and the hide / also-show lists. What is saved is the same text as before.
 * - Tabs (admin/sector-tools.js): "Sector page" and, once "Disputes side" is ticked, "Disputes". The Disputes tab
 *   starts with a note saying what shows where: its Our Work and Key Contacts go in the Disputes box on the sector
 *   page; the rest only on the separate disputes page, which visitors reach from Dispute Resolution → Areas of
 *   Dispute (the note says whether it is listed there, and when there is no such page). Fields needed rarely
 *   (page address, photo, profile-heading words, "note when empty" lines, how Insights are picked) are in
 *   "Advanced settings", folded.
 * - Preview on the site: the sector's page (or its disputes page) drawing what is on the screen (unsaved),
 *   desktop or phone (admin/news-tools.js, as Practice Areas).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* the boxes for each field: the practice areas' ones, worded for a sector */
function skrine_sector_field_ui() {
	$all  = skrine_practice_field_ui();
	$have = skrine_sector_fields();
	$out  = array();
	foreach ( $all as $k => $f ) {
		if ( isset( $have[ $k ] ) ) {
			$out[ $k ] = $f;
		}
	}
	$out['intro']['help']        = 'The text at the top of the sector\'s page. One box per paragraph (Enter starts the next one).';
	$out['intro']['placeholder'] = 'A paragraph about the sector…';
	// 2.25.0: the sector's directory testimonials
	if ( isset( $out['quotes'] ) ) {
		$out['quotes']['help'] = 'Directory testimonials, in the quotes band under the sector\'s photo (all of them show, one after another). Leave it empty for no band.';
	}
	$out['intro']['example'] = array(
		'Skrine advises airlines, lessors, financiers and airport operators on the full range of aviation matters.',
		'Our team works with our corporate, finance and regulatory practices so clients have one point of contact.',
	);
	$out['groups']['help']    = 'The kinds of work done for this sector. Each area of work is a heading on the page with its points under it. With a disputes side, this is the Advisory box. An area of work with no points shows as a label over the areas after it.';
	$out['groups']['headPh']  = 'Area of work, e.g. Aircraft Finance and Leasing (leave empty for points with no heading)';
	$out['groups']['itemPh']  = 'A point, e.g. Cross-border aircraft leasing and financing';
	$out['groups']['example'] = array(
		array( 'Aircraft Finance and Leasing', array( 'Cross-border aircraft leasing and financing', 'Registration and deregistration of aircraft' ) ),
		array( 'Aviation Regulatory', array( 'Air operator licences and approvals' ) ),
	);
	if ( isset( $out['d_intro'] ) ) {
		$out['d_intro']['help']        = 'The text at the top of the separate disputes page. One box per paragraph.';
		$out['d_intro']['placeholder'] = 'A paragraph about the disputes team…';
	}
	if ( isset( $out['d_groups'] ) ) {
		$out['d_groups']['help']    = 'The kinds of disputes the team handles. Shown in the Disputes box on the sector page, and on the separate disputes page.';
		$out['d_groups']['headPh']  = 'Kind of dispute, e.g. Aviation Litigation (leave empty for points with no heading)';
		$out['d_groups']['itemPh']  = 'A point, e.g. Claims arising from aircraft leases';
		$out['d_groups']['example'] = array(
			array( 'Aviation Litigation and Arbitration', array( 'Claims arising from aircraft leases and financing', 'Repossession of aircraft' ) ),
		);
	}
	if ( isset( $out['d_quotes'] ) ) {
		$out['d_quotes']['help'] = 'The quotes band at the top of the separate disputes page (up to two are shown). Leave it empty for no band.';
	}
	// 2.32.0: the sector's own Recognition and Selected Matters (after Our Work on the sector page)
	if ( isset( $out['recognition'] ) ) {
		$out['recognition']['help']    = 'One badge each in the Recognition section, after Our Work. Leave it empty and the sector page has no Recognition section. Only the directory is needed; add the year, what it is ranked for and the band or tier when known.';
		$out['recognition']['example'] = array(
			array( 'Chambers Asia-Pacific', '2026', 'Shipping', 'Band 2' ),
			array( 'Legal 500 Asia Pacific', '2026', 'Shipping', 'Tier 2' ),
		);
	}
	if ( isset( $out['matters'] ) ) {
		$out['matters']['help']    = 'The matters shown under Selected Matters on the sector page, in this order (only these show). Leave it empty and the page has no Selected Matters section. The title is optional (one is made from the text).';
		$out['matters']['titlePh'] = 'Card title (optional), e.g. Aircraft lease enforcement';
		$out['matters']['itemPh']  = 'The matter, e.g. Acted for a foreign aircraft lessor in enforcing English judgments against an international airline.';
		$out['matters']['example'] = array(
			array( 'Aircraft lease enforcement', 'Acted for a foreign aircraft lessor in registering and enforcing English judgments against an international airline.' ),
			array( '', 'Acted for an airport operator on a long-term maintenance services contract.' ),
		);
	}
	if ( isset( $out['d_recognition'] ) ) {
		// $out['d_recognition']['help'] = 'The disputes team\'s rankings: on the separate disputes page, and added to the Recognition section on the sector page.';
		$out['d_recognition']['help'] = 'The disputes team\'s rankings: only on the separate disputes page (2.34.0: no longer added to the sector page).';
	}
	if ( isset( $out['d_matters'] ) ) {
		// $out['d_matters']['help'] = 'The disputes team\'s matters: on the separate disputes page, and among the sector page\'s Selected Matters as red cards (only these show). The title is optional (one is made from the text).';
		$out['d_matters']['help'] = 'The disputes team\'s matters: only on the separate disputes page, in this order (only these show). The sector page shows only its own matters (Overview tab). The title is optional (one is made from the text).';
	}
	return $out;
}

/* the sector's disputes page address, and whether Dispute Resolution → Areas of Dispute lists it */
function skrine_sector_disputes_slug( $post ) {
	return $post && '' !== $post->post_name ? sanitize_title( skrine_meta( $post->ID, 'd_slug' ) ?: $post->post_name . '-disputes' ) : '';
}
function skrine_sector_disputes_listed( $dslug ) {
	if ( '' === $dslug ) {
		return false;
	}
	foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) ) as $p ) {
		if ( 'hub' !== skrine_meta( $p->ID, 'kind' ) ) {
			continue;
		}
		$rows = json_decode( (string) skrine_meta( $p->ID, 'dr_list' ), true );
		foreach ( (array) $rows as $r ) {
			if ( isset( $r['target'] ) && 'disputes:' . $dslug === $r['target'] ) {
				return true;
			}
		}
	}
	return false;
}

/* ---------- the preview ---------- */

/* the sector being previewed (its ID), with the screen's values; 0 when this isn't a preview */
function skrine_sector_preview_id() {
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
	if ( ! wp_verify_nonce( $nonce, skrine_preview_nonce_action( $pid ) ) || ! $post || 'skrine_sector' !== $post->post_type ) {
		return 0;
	}
	$id = $pid;
	return $id;
}

// while previewing, this sector's fields are the screen's (the values are cleaned as Practice Areas' are)
add_filter( 'get_post_metadata', function ( $value, $object_id, $meta_key, $single ) {
	$id = skrine_sector_preview_id();
	if ( ! $id || (int) $object_id !== $id || 0 !== strpos( (string) $meta_key, '_sk_' ) ) {
		return $value;
	}
	$key = substr( $meta_key, 4 );
	if ( in_array( $key, array( 'related_add', 'related_hide' ), true ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- checked (skrine_sector_preview_id)
		$meta = isset( $_POST['sk_meta'] ) && is_array( $_POST['sk_meta'] ) ? wp_unslash( $_POST['sk_meta'] ) : array();
		return array_key_exists( $key, $meta ) ? array( sanitize_textarea_field( (string) $meta[ $key ] ) ) : $value;
	}
	$v = skrine_practice_preview_value( $key );
	return null === $v ? $value : array( $v );
}, 10, 4 );

// a sector not published yet (a draft) is still drawn in its preview
add_filter( 'skrine_sector_posts', function ( $posts ) {
	$id = skrine_sector_preview_id();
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
	if ( 'practices' !== $set || ! skrine_sector_preview_id() ) {
		return;
	}
	$post = get_post( skrine_sector_preview_id() );
	$data = skrine_practices_data();
	// phpcs:ignore WordPress.Security.NonceVerification -- checked (skrine_sector_preview_id)
	$title = isset( $_POST['sk_title'] ) ? sanitize_text_field( wp_unslash( $_POST['sk_title'] ) ) : '';
	if ( '' !== $title && $post ) {
		$old = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
		if ( isset( $data['sectors'] ) && is_array( $data['sectors'] ) ) {
			foreach ( $data['sectors'] as $i => $s ) {
				if ( isset( $s['slug'] ) && $s['slug'] === $post->post_name ) {
					$data['sectors'][ $i ]['title'] = $title;
				}
			}
		}
		$disputes = isset( $data['disputes'] ) ? (array) $data['disputes'] : array();
		foreach ( $disputes as $k => $d ) {
			if ( isset( $d['parent'], $d['title'] ) && $d['parent'] === $post->post_name && $d['title'] === $old . ' Disputes' ) {
				$disputes[ $k ]['title'] = $title . ' Disputes';
			}
		}
		$data['disputes'] = (object) $disputes;
	}
	echo '<script>window.SKRINE_CAPABILITIES_V2 = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ";</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
} );

add_action( 'template_redirect', function () {
	if ( ! skrine_sector_preview_id() ) {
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
add_action( 'add_meta_boxes_skrine_sector', function ( $post ) {
	add_meta_box( 'skrine_sector_preview', 'Preview on the site', 'skrine_sector_preview_box', 'skrine_sector', 'normal', 'high' );
} );

function skrine_sector_preview_box( $post ) {
	if ( '' === $post->post_name ) {
		echo '<p class="description">Save a draft first (with the sector\'s name as the title): the preview needs the page\'s address.</p>';
		return;
	}
	?>
	<div class="skrine-pv-bar">
		<div class="skrine-pv-seg" role="group" aria-label="Screen size">
			<button type="button" class="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span> Desktop</button>
			<button type="button" class="button" data-device="phone" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> Phone</button>
		</div>
		<div class="skrine-pv-seg skrine-pv-view skpa-pv-page" role="group" aria-label="Page">
			<button type="button" class="button" data-view="practice" aria-pressed="true">Sector page</button>
			<button type="button" class="button" data-view="disputes" aria-pressed="false">Disputes page</button>
		</div>
		<button type="button" class="button" id="skrine-pv-refresh"><span class="dashicons dashicons-update" aria-hidden="true"></span> Refresh</button>
		<span class="skrine-pv-state" id="skrine-pv-state" aria-live="polite"></span>
	</div>
	<p class="description sksc-pv-note" hidden></p>
	<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this sector"></iframe></div>
	<p class="description">The sector's page with what is on this screen now (unsaved). It updates as you type; nothing is published until you press Publish or Update.</p>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'skrine_sector' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
	// the boxes (the same script as People and Practice Areas, with this screen's fields)
	wp_enqueue_script( 'skrine-sector-fields', get_template_directory_uri() . '/admin/person-fields.js', array( 'jquery', 'skrine-admin-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-sector-fields', 'SKRINE_PERSON_FIELDS', array(
		'fields'   => skrine_sector_field_ui(),
		'practice' => array(),
		'used'     => array(),
		'news'     => skrine_practice_insight_titles(),
	) );
	// tabs, Advanced settings, the note on the Disputes tab
	$slug  = $post ? $post->post_name : '';
	$dslug = skrine_sector_disputes_slug( $post );
	wp_enqueue_script( 'skrine-sector-tools', get_template_directory_uri() . '/admin/sector-tools.js', array( 'jquery', 'skrine-sector-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-sector-tools', 'SKRINE_SECTOR_SCREEN', array(
		'listed' => skrine_sector_disputes_listed( $dslug ),
		'drEdit' => admin_url( 'edit.php?post_type=skrine_practice' ),
		'urls'   => array(
			'sector'   => $slug ? home_url( 'sector-v2.html?sector=' . rawurlencode( $slug ) ) : '',
			'disputes' => $dslug ? home_url( 'practice-area-v2.html?disputes=' . rawurlencode( $dslug ) ) : '',
		),
	) );
	// the preview (as Practice Areas)
	if ( $post && '' !== $post->post_name ) {
		wp_enqueue_script( 'skrine-sector-preview', get_template_directory_uri() . '/admin/news-tools.js', array( 'jquery', 'skrine-admin-fields', 'skrine-sector-tools' ), SKRINE_VERSION, true );
		wp_localize_script( 'skrine-sector-preview', 'SKRINE_SECTOR_TOOLS', array(
			'postId'     => (int) $post->ID,
			'box'        => 'skrine_sector_preview',
			'meta'       => array_keys( array_filter( skrine_fields( 'skrine_sector' ), function ( $d ) { return 'heading' !== $d[1]; } ) ),
			'previewUrl' => home_url( 'sector-v2.html?sector=' . rawurlencode( $post->post_name ) ),
			'actionFor'  => 'skrineSectorPreviewUrl',
			'openUrl'    => '',
			'nonce'      => wp_create_nonce( skrine_preview_nonce_action( $post->ID ) ),
		) );
	}
} );
