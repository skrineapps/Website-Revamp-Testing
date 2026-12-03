<?php
/**
 * Jobs in wp-admin: the edit screen and the list.
 *
 * - Role details: each part of the write-up (Role, Requirements, …) with its own name and points, added,
 *   renamed, moved and removed with buttons (admin/job-tools.js). Saved as "## Name" then one point per
 *   line, which inc/data.php turns into the role page's sections.
 * - Two switches per role, on the edit screen and in the Jobs list: Applications Open / Closed, and
 *   On the website Shown / Hidden. In the list they change at a click, without opening the role.
 * - Preview on the site: the real role page (job.html?j=skrine-preview) drawing the unsaved role,
 *   as for News and Upcoming Events (admin/news-tools.js).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Jobs list: where each role is listed, how it is applied for, and the two switches ---------- */
add_filter( 'manage_skrine_job_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'title' === $k ) {
			$out['skrine_group']    = 'Listed under';
			$out['skrine_apply_by'] = 'Apply by';
			$out['skrine_closed']   = 'Applications';
			$out['skrine_hidden']   = 'On the website';
		}
	}
	return $out;
} );

add_action( 'manage_skrine_job_posts_custom_column', function ( $col, $id ) {
	if ( 'skrine_group' === $col ) {
		echo esc_html( skrine_meta( $id, 'group' ) ?: 'Lawyer' );
	} elseif ( 'skrine_apply_by' === $col ) {
		$item = skrine_job_item( get_post( $id ) );
		echo 'email' === $item['applyBy'] ? 'Email <span class="description">(' . esc_html( $item['applyEmail'] ) . ')</span>' : 'Online form'; // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( 'skrine_closed' === $col || 'skrine_hidden' === $col ) {
		$key   = 'skrine_closed' === $col ? 'closed' : 'hidden';
		$words = 'closed' === $key ? array( 'Open', 'Closed' ) : array( 'Shown', 'Hidden' );
		$on    = '1' === (string) skrine_meta( $id, $key );
		echo '<label class="skrine-toggle skrine-toggle--list"><input type="checkbox" role="switch" class="skrine-job-switch" data-id="' . (int) $id . '" data-key="' . esc_attr( $key ) . '"'
			. checked( $on, true, false ) . ( current_user_can( 'edit_post', $id ) ? '' : ' disabled' ) . '>'
			. '<span class="skrine-toggle-track" aria-hidden="true"></span>'
			. '<span class="skrine-toggle-off">' . esc_html( $words[0] ) . '</span><span class="skrine-toggle-on">' . esc_html( $words[1] ) . '</span></label>';
	}
}, 10, 2 );

// "Closed" beside a role in the list (as "Hidden from the website" is, in inc/jobs.php)
add_filter( 'display_post_states', function ( $states, $post ) {
	if ( 'skrine_job' === $post->post_type && '1' === (string) skrine_meta( $post->ID, 'closed' ) ) {
		$states['skrine_closed'] = 'Applications closed';
	}
	return $states;
}, 10, 2 );

// a switch in the list, saved at once
add_action( 'wp_ajax_skrine_job_switch', function () {
	check_ajax_referer( 'skrine_job_switch', 'nonce' );
	$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$key = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
	if ( ! $id || 'skrine_job' !== get_post_type( $id ) || ! in_array( $key, array( 'closed', 'hidden' ), true ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_send_json_error( array( 'message' => 'Not allowed.' ), 403 );
	}
	$on = ! empty( $_POST['on'] );
	if ( $on ) {
		update_post_meta( $id, '_sk_' . $key, '1' );
	} else {
		delete_post_meta( $id, '_sk_' . $key );
	}
	if ( function_exists( 'skrine_bump_data' ) ) {
		skrine_bump_data();
	}
	wp_send_json_success( array( 'on' => $on ) );
} );

/* ---------- the preview page ---------- */

/* the role to preview, in the shape of js/jobs-data.js; false when this isn't a preview */
function skrine_job_preview_data() {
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
	if ( ! $post || 'skrine_job' !== $post->post_type ) {
		return $data;
	}
	$over = array( 'slug' => SKRINE_PREVIEW_SLUG );
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		// unsaved: what is on the edit screen right now
		$in            = wp_unslash( $_POST );
		$over['title'] = isset( $in['sk_title'] ) ? sanitize_text_field( $in['sk_title'] ) : '';
		$meta          = isset( $in['sk_meta'] ) && is_array( $in['sk_meta'] ) ? $in['sk_meta'] : array();
		foreach ( skrine_fields( 'skrine_job' ) as $k => $def ) {
			if ( 'heading' === $def[1] ) {
				continue;
			}
			$v          = isset( $meta[ $k ] ) ? (string) $meta[ $k ] : '';
			$over[ $k ] = in_array( $def[1], array( 'lines', 'jobsections' ), true ) ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		}
	}
	// phpcs:enable
	$data          = skrine_job_item( $post, $over );
	$data['title'] = '' !== $data['title'] ? $data['title'] : '(No title yet)';
	return $data;
}

// add the role after the jobs data has loaded, before js/job.js draws the page
add_action( 'skrine_data_printed', function ( $set ) {
	if ( 'jobs' !== $set ) {
		return;
	}
	$d = skrine_job_preview_data();
	if ( ! $d ) {
		return;
	}
	echo '<script>window.SKRINE_JOBS = (window.SKRINE_JOBS || []).concat(['
		. wp_json_encode( $d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . "]);</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
} );

add_action( 'template_redirect', function () {
	if ( ! skrine_job_preview_data() ) {
		return;
	}
	nocache_headers();
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'show_admin_bar', '__return_false' );
	add_action( 'wp_footer', function () {
		echo '<div style="position:fixed;left:16px;bottom:16px;z-index:999;padding:6px 14px;border-radius:20px;background:#2a2a2a;color:#fff;font:700 12px/1.6 Karla,Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 4px 14px rgba(0,0,0,.2)">Preview · not published</div>';
	} );
}, 1 );

function skrine_job_preview_url( $id ) {
	return add_query_arg(
		array(
			'j'              => SKRINE_PREVIEW_SLUG,
			'skrine_preview' => (int) $id,
			'_skn'           => wp_create_nonce( skrine_preview_nonce_action( $id ) ),
		),
		home_url( 'job.html' )
	);
}

add_filter( 'preview_post_link', function ( $link, $post ) {
	return ( $post && 'skrine_job' === $post->post_type ) ? skrine_job_preview_url( $post->ID ) : $link;
}, 10, 2 );

/* ---------- the edit screen ---------- */
add_action( 'add_meta_boxes_skrine_job', function () {
	add_meta_box( 'skrine_job_preview', 'Preview on the site', 'skrine_job_preview_box', 'skrine_job', 'normal', 'default' );
} );

function skrine_job_preview_box() {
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
	<div class="skrine-pv-frame" id="skrine-pv-frame" data-device="desktop"><iframe name="skrine-pv-iframe" id="skrine-pv-iframe" title="Preview of this role"></iframe></div>
	<p class="description">Updates as you type, and when the switches or how to apply change. It shows the unsaved role; nothing is published until you press Publish or Update.</p>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'skrine_job' !== $screen->post_type ) {
		return;
	}
	if ( 'edit.php' === $hook ) {
		// the switches in the Jobs list
		wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
		wp_enqueue_script( 'skrine-job-tools', get_template_directory_uri() . '/admin/job-tools.js', array( 'jquery' ), SKRINE_VERSION, true );
		wp_localize_script( 'skrine-job-tools', 'SKRINE_JOB_LIST', array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'skrine_job_switch' ),
		) );
		return;
	}
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	global $post;
	wp_enqueue_script( 'skrine-job-tools', get_template_directory_uri() . '/admin/job-tools.js', array( 'jquery' ), SKRINE_VERSION, true );
	$meta = array();
	foreach ( skrine_fields( 'skrine_job' ) as $k => $def ) {
		if ( 'heading' !== $def[1] ) {
			$meta[] = $k;
		}
	}
	wp_enqueue_script( 'skrine-job-preview', get_template_directory_uri() . '/admin/news-tools.js', array( 'jquery', 'skrine-admin-fields', 'skrine-job-tools' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-job-preview', 'SKRINE_JOB_TOOLS', array(
		'postId'     => $post ? (int) $post->ID : 0,
		'box'        => 'skrine_job_preview',
		'meta'       => $meta,
		'previewUrl' => home_url( 'job.html?j=' . SKRINE_PREVIEW_SLUG ),
		'openUrl'    => $post ? skrine_job_preview_url( $post->ID ) : '',
		'nonce'      => $post ? wp_create_nonce( skrine_preview_nonce_action( $post->ID ) ) : '',
	) );
} );
