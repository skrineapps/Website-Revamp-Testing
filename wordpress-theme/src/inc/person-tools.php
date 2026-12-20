<?php
/**
 * People (wp-admin → People → Add / Edit): an easier edit screen, and a live preview of the profile page. (2.15.0)
 *
 * - Key practice areas, and Practice areas (search and filters): chosen from a list — the practice areas first, then
 *   the names already used on other profiles — or typed when new. A typed name close to one already used asks first
 *   (e.g. "Merger and Acquisitions" → "Mergers and Acquisitions"), so the same area isn't spelt three ways.
 *   The list isn't limited to the practice pages: many lawyers list specialisms of their own ("Medical Negligence").
 * - Experience, Credentials, Publications and talks, Rankings, Client quotes and the other lists: boxes with
 *   "+ Add" buttons instead of typing "## " and "— ", with an example for each. What is saved is the same text as
 *   before (inc/data.php reads it), so profiles filled in earlier need no change; "Edit as plain text" still shows it.
 *   admin/person-fields.js draws them; the field definitions stay in inc/content-types.php.
 * - Preview on the site (partners and consultants, who have a profile page): the real profile page
 *   (profile.html?p=skrine-preview) drawing the unsaved profile, as for News and Events (admin/news-tools.js).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- how each field is filled in (admin/person-fields.js) ---------- */
function skrine_person_field_ui() {
	return array(
		'key_areas'     => array(
			'kind'        => 'areas',
			'help'        => 'Choose from the list (start typing to search it), or type a new one and press Enter. Shown on the profile in this order: drag to reorder.',
			'placeholder' => 'Start typing, e.g. Mergers…',
			'example'     => array( 'Mergers and Acquisitions', 'Corporate Advisory and Transactions', 'Capital Markets' ),
		),
		'areas'         => array(
			'kind'        => 'areas',
			'help'        => 'Choose from the list, or type a new one and press Enter. Used by the People page search and its Practice Area filter (and shown on the card of a lawyer without key practice areas).',
			'placeholder' => 'Start typing, e.g. Employment…',
			'example'     => array( 'Employment Advisory and Compliance', 'Employment Disputes' ),
		),
		'experience'    => array(
			'kind'     => 'sections',
			// 'help'     => 'One group per practice area, with the matters under it. Each group is a tab under "Experience" on the profile.',
			// 'help'     => 'One group per practice area, with the matters under it. Each group is a tab under "Experience" on the profile. "+ Add heading" puts a heading (e.g. Compliance) over the matters below it; move it with ↑ ↓, or remove it with ×.',
			'help'     => 'One group per practice area, with the matters under it. Each group is a tab under "Experience" on the profile. "+ Add heading" puts a heading (e.g. Compliance) over the matters below it. "+ Sub-point" adds a bullet under a matter (e.g. the cases in "… including the following:"); → turns a matter into a sub-point of the matter above, ← turns it back. Move anything with ↑ ↓, or remove it with ×.',
			'subheads' => true,   // 2.40.17: "### Heading" sub-headings
			'add'      => 'Add practice area',
			'addItem'  => 'Add matter',
			'headPh'   => 'Practice area, e.g. Mergers and Acquisitions',
			'itemPh'   => 'A matter, e.g. Acted for ABC Berhad in its RM1.2 billion acquisition of XYZ Sdn Bhd.',
			'headList' => 'areas',
			'example'  => array(
				array( 'Mergers and Acquisitions', array( 'Acted for ABC Berhad in its RM1.2 billion acquisition of XYZ Sdn Bhd.', 'Advised DEF Holdings on the disposal of its plantation business.' ) ),
				array( 'Capital Markets', array( 'Advised on the listing of GHI Berhad on the Main Market of Bursa Malaysia.' ) ),
			),
		),
		'credentials'   => array(
			'kind'     => 'sections',
			// 'help'     => 'Groups such as Qualifications and Directorships, each with its items (newest first reads best).',
			'help'     => 'Groups such as Qualifications and Directorships, each with its items (newest first reads best). "+ Sub-point" adds a bullet under an item (e.g. the details under a degree); → turns an item into a sub-point of the item above, ← turns it back.',
			'subpoints' => true,   // 2.40.21: "-- text" sub-points under an item
			'subPh'    => 'Sub-point, e.g. First Class Honours',
			'add'      => 'Add group',
			'addItem'  => 'Add item',
			'headPh'   => 'Group, e.g. Qualifications',
			'itemPh'   => 'e.g. Advocate and Solicitor, High Court of Malaya (2005)',
			// 'headings' => array( 'Qualifications', 'Memberships', 'Professional Affiliations', 'Directorships' ),
			'headings' => array( 'Qualifications', 'Directorships', 'Professional Affiliations' ),
			'example'  => array(
				array( 'Qualifications', array( 'Advocate and Solicitor, High Court of Malaya (2005)', 'LL.B. (Hons), University of Malaya (2004)' ) ),
				array( 'Directorships', array( 'Chartered Institute of Arbitrators (UK)', 'Malaysian Bar' ) ),
			),
		),
		'talks'         => array(
			'kind'     => 'sections',
			'help'     => 'Groups such as Publications and Talks, each with its items. The heading is optional.',
			'add'      => 'Add group',
			'addItem'  => 'Add item',
			'headPh'   => 'Group (optional), e.g. Publications',
			'itemPh'   => 'e.g. Co-author, Malaysia chapter, International Comparative Legal Guide: Mergers & Acquisitions 2026',
			'headings' => array( 'Publications', 'Talks', 'Selected Publications', 'Selected Talks', 'Articles' ),
			'example'  => array(
				array( 'Publications', array( 'Co-author, Malaysia chapter, International Comparative Legal Guide: Mergers & Acquisitions 2026' ) ),
				array( 'Talks', array( 'Speaker, "Takeovers in Malaysia: What\'s New", Malaysian Bar seminar, March 2026' ) ),
			),
		),
		'rankings'      => array(
			'kind'        => 'list',
			'help'        => 'One ranking or award per box, in the order to show them.',
			'add'         => 'Add ranking',
			'placeholder' => 'e.g. Chambers Asia-Pacific 2026: Corporate/M&A (Band 1)',
			'example'     => array( 'Chambers Asia-Pacific 2026: Corporate/M&A (Band 1)', 'IFLR1000 2026: Highly Regarded, M&A', 'The Legal 500 Asia Pacific 2026: Leading Individual' ),
		),
		'quotes'        => array(
			'kind'     => 'quotes',
			'help'     => 'What clients or guides say, each with who said it. Shown in the Recognition carousel.',
			'add'      => 'Add quote',
			'quotePh'  => 'The quote, e.g. She is very responsive and commercially minded.',
			'sourcePh' => 'Who said it, e.g. Chambers Asia-Pacific 2026 · Corporate/M&A',
			'example'  => array(
				array( 'She is very responsive and commercially minded.', 'Chambers Asia-Pacific 2026 · Corporate/M&A' ),
				array( 'A go-to lawyer for complex cross-border deals.', 'The Legal 500 Asia Pacific 2026' ),
			),
		),
		'quals'         => array(
			'kind'        => 'list',
			'help'        => 'One qualification per box.',
			'add'         => 'Add qualification',
			'placeholder' => 'e.g. LL.B. (Hons), University of Malaya (2018)',
			'example'     => array( 'Advocate and Solicitor, High Court of Malaya (2019)', 'LL.B. (Hons), University of Malaya (2018)' ),
		),
		'affiliations'  => array(
			'kind'        => 'list',
			'help'        => 'One membership or affiliation per box.',
			'add'         => 'Add affiliation',
			'placeholder' => 'e.g. Malaysian Bar',
			'example'     => array( 'Malaysian Bar', 'Chartered Institute of Arbitrators (UK)' ),
		),
		'insights_add'  => array(
			'kind'        => 'list',
			'suggest'     => 'news',
			'help'        => 'Stories to add to "Insights from …" (it already lists the News & Events stories that name this person). Start typing a title and choose it from the list.',
			'add'         => 'Add a story',
			'placeholder' => 'Start typing a story\'s title…',
		),
		'insights_hide' => array(
			'kind'        => 'list',
			'suggest'     => 'news',
			'help'        => 'Stories to leave out of "Insights from …". Start typing a title and choose it from the list.',
			'add'         => 'Add a story',
			'placeholder' => 'Start typing a story\'s title…',
		),
	);
}

/* the practice areas and disputes pages, A–Z (the list's first part) */
function skrine_person_practice_names() {
	$out = array();
	foreach ( skrine_area_refs() as $k => $r ) {
		if ( 0 === strpos( $k, 'area:' ) || 0 === strpos( $k, 'disputes:' ) ) {
			$out[] = $r[0];
		}
	}
	$out = array_values( array_unique( $out ) );
	natcasesort( $out );
	return array_values( $out );
}

/* the names already used for key practice areas / practice areas on People, with how often: [ name, count ] */
function skrine_person_used_areas() {
	global $wpdb;
	$rows  = $wpdb->get_col( $wpdb->prepare( "SELECT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key IN ( '_sk_key_areas', '_sk_areas' ) AND p.post_type = %s AND p.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )", 'skrine_person' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$count = array();
	foreach ( (array) $rows as $v ) {
		foreach ( skrine_lines( $v ) as $a ) {
			// hidden characters copied from the old site's pages don't count
			$a = trim( preg_replace( '/\s+/u', ' ', preg_replace( '/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $a ) ) );
			if ( '' !== $a ) {
				$count[ $a ] = isset( $count[ $a ] ) ? $count[ $a ] + 1 : 1;
			}
		}
	}
	$out = array();
	foreach ( $count as $a => $n ) {
		$out[] = array( (string) $a, $n );
	}
	return $out;
}

/* News & Events titles, for "Insights: also show / hide" */
function skrine_person_news_titles() {
	if ( ! skrine_type_ready( 'skrine_news' ) ) {
		return array();
	}
	$out = array();
	foreach ( skrine_query( 'skrine_news' ) as $p ) {
		$out[] = html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' );
	}
	return array_values( array_unique( $out ) );
}

/* ---------- the preview page ---------- */

/* the profile to preview: [ group, name (as saved), profile (shape of js/profiles-data.js), entry (js/people-data.js) ]; false when this isn't a preview */
function skrine_person_preview_data() {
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
	if ( ! $post || 'skrine_person' !== $post->post_type ) {
		return $data;
	}

	$title   = $post->post_title;
	$content = $post->post_content;
	$thumb   = (int) get_post_thumbnail_id( $id );
	$meta    = null;
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		// unsaved: what is on the edit screen right now
		$in      = wp_unslash( $_POST );
		$title   = isset( $in['sk_title'] ) ? sanitize_text_field( $in['sk_title'] ) : '';
		$content = isset( $in['sk_content'] ) ? (string) $in['sk_content'] : '';
		$thumb   = isset( $in['sk_thumb'] ) ? absint( $in['sk_thumb'] ) : 0;
		$meta    = isset( $in['sk_meta'] ) && is_array( $in['sk_meta'] ) ? array_map( 'sanitize_textarea_field', array_map( 'strval', $in['sk_meta'] ) ) : array();
	} else {
		// WordPress's Preview button: the saved profile, or the newer autosave of its text
		$auto = wp_get_post_autosave( $id, get_current_user_id() );
		if ( $auto && mysql2date( 'U', $auto->post_modified_gmt, false ) >= mysql2date( 'U', $post->post_modified_gmt, false ) ) {
			$title   = $auto->post_title;
			$content = $auto->post_content;
		}
	}
	// phpcs:enable
	$get = function ( $k ) use ( $meta, $id ) {
		return null === $meta ? (string) skrine_meta( $id, $k ) : ( isset( $meta[ $k ] ) ? $meta[ $k ] : '' );
	};
	if ( ! current_user_can( 'unfiltered_html' ) ) {
		$content = wp_kses_post( $content );
	}

	$roles = skrine_person_roles();
	$g     = $get( 'group' );
	if ( ! isset( $roles[ $g ] ) ) {
		$g = 'partners';
	}
	$known = function ( $v ) {
		return array_values( array_filter( array_map( 'skrine_person_slug', array_map( 'skrine_person_known', skrine_lines( $v ) ) ) ) );
	};
	// the same shape as the 'profiles' data set (inc/data.php)
	$profile = array(
		'slug'         => SKRINE_PREVIEW_SLUG,
		'name'         => '' !== $title ? $title : '(Name)',
		'role'         => $roles[ $g ],
		'phone'        => $get( 'phone' ),
		'email'        => $get( 'email' ),
		'overview'     => skrine_paragraphs( $content ),
		'keyAreas'     => skrine_lines( $get( 'key_areas' ) ),
		// 'experience'   => array_map( function ( $s ) { return array( 'area' => $s['heading'], 'matters' => $s['items'] ); }, skrine_sections( $get( 'experience' ) ) ),
		'experience'   => skrine_experience( $get( 'experience' ) ),   // 2.40.17: ### sub-headings
		'credentials'  => skrine_sections( $get( 'credentials' ) ),
		'panels'       => skrine_person_panels( $get( 'panels' ), $get( 'panels_on' ) ),   // 2.41.21
		'talks'        => skrine_sections( $get( 'talks' ) ),
		'rankings'     => skrine_lines( $get( 'rankings' ) ),
		'quotes'       => skrine_quotes( $get( 'quotes' ) ),
		'source'       => '',
		'cv'           => $get( 'pdf' ),
		'insightsAdd'  => skrine_lines( $get( 'insights_add' ) ),
		'insightsHide' => skrine_lines( $get( 'insights_hide' ) ),
		'related'      => $known( $get( 'related_add' ) ),
		'relatedHide'  => $known( $get( 'related_hide' ) ),
	);
	// its People entry (photo, division): named so that it pairs with the preview's address (js/profile.js)
	$entry = array_filter( array(
		'name'     => 'Skrine Preview',
		'photo'    => $thumb ? (string) wp_get_attachment_image_url( $thumb, 'full' ) : '',
		'division' => $get( 'division' ),
		'areas'    => skrine_lines( $get( 'areas' ) ),
	) );
	$data = array(
		'group'   => $g,
		'name'    => html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ),
		'self'    => 'publish' === $post->post_status ? skrine_person_slug( $post->post_title ) : '',
		'profile' => $profile,
		'entry'   => $entry,
	);
	return $data;
}

// add the profile after the profiles data has loaded, before js/profile.js draws the page; the saved version of the
// same person is taken out, so they don't show among their own related profiles
add_action( 'skrine_data_printed', function ( $set ) {
	if ( 'profiles' !== $set ) {
		return;
	}
	$d = skrine_person_preview_data();
	if ( ! $d ) {
		return;
	}
	echo '<script>(function (d) {'
		. 'var P = window.SKRINE_PROFILES = window.SKRINE_PROFILES || {}, L = window.SKRINE_PEOPLE = window.SKRINE_PEOPLE || {};'
		. 'if (d.self) { delete P[d.self]; Object.keys(L).forEach(function (g) { L[g] = (L[g] || []).filter(function (p) { return p.name !== d.name; }); }); }'
		. 'P[d.profile.slug] = d.profile; (L[d.group] = L[d.group] || []).push(d.entry);'
		. '})(' . wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ");</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
} );

add_action( 'template_redirect', function () {
	if ( ! skrine_person_preview_data() ) {
		return;
	}
	nocache_headers();
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'show_admin_bar', '__return_false' );
	add_action( 'wp_footer', function () {
		echo '<div style="position:fixed;left:16px;bottom:16px;z-index:999;padding:6px 14px;border-radius:20px;background:#2a2a2a;color:#fff;font:700 12px/1.6 Karla,Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 4px 14px rgba(0,0,0,.2)">Preview · not published</div>';
	} );
}, 1 );

function skrine_person_preview_url( $id ) {
	return add_query_arg(
		array(
			'p'              => SKRINE_PREVIEW_SLUG,
			'skrine_preview' => (int) $id,
			'_skn'           => wp_create_nonce( skrine_preview_nonce_action( $id ) ),
		),
		home_url( 'profile.html' )
	);
}

// WordPress's Preview button on a partner or consultant opens their profile page
add_filter( 'preview_post_link', function ( $link, $post ) {
	if ( ! $post || 'skrine_person' !== $post->post_type || ! in_array( skrine_meta( $post->ID, 'group' ), array( 'partners', 'consultants' ), true ) ) {
		return $link;
	}
	return skrine_person_preview_url( $post->ID );
}, 10, 2 );

/* ---------- the edit screen ---------- */
add_action( 'add_meta_boxes_skrine_person', function () {
	// under "Person details", so it sits next to the fields being filled in
	add_meta_box( 'skrine_person_preview', 'Preview on the site', 'skrine_person_preview_box', 'skrine_person', 'normal', 'default' );
} );

function skrine_person_preview_box() {
	?>
	<p class="skp-pv-none" hidden>Senior associates and associates have no profile page: they are shown on the People page (their card), so there is no preview here. Choose Partner or Consultant under Role to see one.</p>
	<div class="skp-pv-wrap">
		<div class="skrine-pv-bar">
			<div class="skrine-pv-seg" role="group" aria-label="Screen size">
				<button type="button" class="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span> Desktop</button>
				<button type="button" class="button" data-device="phone" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span> Phone</button>
			</div>
			<button type="button" class="button" id="skrine-pv-refresh"><span class="dashicons dashicons-update" aria-hidden="true"></span> Refresh</button>
			<span class="skrine-pv-state" id="skrine-pv-state" aria-live="polite"></span>
			<a class="button" id="skrine-pv-open" href="#">Open full preview <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
		</div>
		<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this profile"></iframe></div>
		<p class="description">The real profile page, drawing what is on this screen now (unsaved): it updates as you type. Nothing is published until you press Publish or Update.</p>
	</div>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'skrine_person' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	// the friendlier fields
	wp_enqueue_script( 'skrine-person-fields', get_template_directory_uri() . '/admin/person-fields.js', array( 'jquery', 'skrine-admin-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-person-fields', 'SKRINE_PERSON_FIELDS', array(
		'fields'   => skrine_person_field_ui(),
		'practice' => skrine_person_practice_names(),
		'used'     => skrine_person_used_areas(),
		'news'     => skrine_person_news_titles(),
	) );
	// the preview (the same script as News, Events and Jobs)
	wp_enqueue_script( 'skrine-person-preview', get_template_directory_uri() . '/admin/news-tools.js', array( 'jquery', 'skrine-admin-fields', 'skrine-person-fields' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-person-preview', 'SKRINE_PERSON_TOOLS', array(
		'postId'     => $post ? (int) $post->ID : 0,
		'box'        => 'skrine_person_preview',
		'meta'       => array_keys( skrine_fields( 'skrine_person' ) ),
		'previewUrl' => home_url( 'profile.html?p=' . SKRINE_PREVIEW_SLUG ),
		'openUrl'    => $post ? skrine_person_preview_url( $post->ID ) : '',
		'nonce'      => $post ? wp_create_nonce( skrine_preview_nonce_action( $post->ID ) ) : '',
	) );
} );
