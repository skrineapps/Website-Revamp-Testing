<?php
/**
 * Legal Updates → New pictures (2.41.0)
 *
 * Pictures from "Purchased Images" for the places visitors see first:
 * - the 12 sectors' header photo (the picture on the Sectors page when hovering a sector, and at the top of the
 *   sector's own page: one setting, "Header image");
 * - the Legal Updates shown in a practice area's (and disputes page's) Insights and in the 4 latest cards on the
 *   Legal Updates page (Dec 2026: 107 updates). An update gets its own picture as its Featured image, so it shows
 *   the same picture wherever it appears (home page, profiles too). No picture is used twice.
 * The publications in those Insights keep their own covers. An update that already has a Featured image of its
 * own (chosen by an editor) is left as it is.
 *
 * Data: seed/new-pictures.json (which picture for which sector / update); the pictures: new-pictures/*.jpg in the
 * theme. "Apply" adds them to the Media Library (once) and sets them, a few at a time (the page carries on by
 * itself). Before anything changes, the old values are saved: "Put back" restores them (the pictures stay in the
 * Media Library, so Apply again is quick).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SKRINE_NP_BACKUP', 'skrine_np_backup' );   // old values: array( 'time', 'user', 'alerts' => [ id => [ thumb, focus ] ], 'sectors' => [ id => img ] )
define( 'SKRINE_NP_MEDIA', 'skrine_np_media' );     // pictures already in the Media Library: file => attachment ID
define( 'SKRINE_NP_STEP', 8 );                      // pictures set per request (adding one to the Media Library takes a moment)

function skrine_np_data() {
	$d = skrine_seed( 'new-pictures' );
	return is_array( $d ) ? $d + array( 'sectors' => array(), 'alerts' => array() ) : array( 'sectors' => array(), 'alerts' => array() );
}

/* a title as plain text, for matching ("’" and "'" the same, spaces collapsed) */
function skrine_np_key( $t ) {
	$t = html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' );
	$t = str_replace( array( '’', '‘', '“', '”', '–', '—' ), array( "'", "'", '"', '"', '-', '-' ), $t );
	return mb_strtolower( trim( preg_replace( '/\s+/u', ' ', $t ) ) );
}

/* the Legal Updates by title: key => post ID (the published one first) */
function skrine_np_alerts() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = array();
	$posts = get_posts( array( 'post_type' => 'skrine_alert', 'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ), 'numberposts' => -1, 'suppress_filters' => true, 'orderby' => 'ID', 'order' => 'ASC' ) );
	foreach ( $posts as $p ) {
		$k = skrine_np_key( $p->post_title );
		if ( ! isset( $map[ $k ] ) || 'publish' === $p->post_status ) {
			$map[ $k ] = $p->ID;
		}
	}
	return $map;
}

function skrine_np_sector( $slug ) {
	$p = get_posts( array( 'post_type' => 'skrine_sector', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1, 'suppress_filters' => true ) );
	return $p ? $p[0] : null;
}

function skrine_np_media_id( $file ) {
	$media = get_option( SKRINE_NP_MEDIA, array() );
	$id    = is_array( $media ) && isset( $media[ $file ] ) ? (int) $media[ $file ] : 0;
	return $id && get_post( $id ) ? $id : 0;
}

/* one row per sector / update: [ kind, label, file, post ID|0, state ]
   state: 'update' (to do), 'done' (has its new picture), 'own' (an update with its own picture: kept), 'missing' */
function skrine_np_plan() {
	$d      = skrine_np_data();
	$backup = get_option( SKRINE_NP_BACKUP );
	$out    = array();
	foreach ( $d['sectors'] as $s ) {
		$p = skrine_np_sector( $s['slug'] );
		if ( ! $p ) {
			$out[] = array( 'sector', $s['slug'], $s['file'], 0, 'missing' );
			continue;
		}
		$att   = skrine_np_media_id( $s['file'] );
		$done  = $att && (string) get_post_meta( $p->ID, '_sk_img', true ) === (string) wp_get_attachment_url( $att );
		$out[] = array( 'sector', $p->post_title, $s['file'], $p->ID, $done ? 'done' : 'update' );
	}
	$alerts = skrine_np_alerts();
	foreach ( $d['alerts'] as $a ) {
		$k = skrine_np_key( $a['title'] );
		if ( empty( $alerts[ $k ] ) ) {
			$out[] = array( 'alert', $a['title'], $a['file'], 0, 'missing' );
			continue;
		}
		$id    = $alerts[ $k ];
		$att   = skrine_np_media_id( $a['file'] );
		$thumb = (int) get_post_thumbnail_id( $id );
		if ( $att && $thumb === $att ) {
			$state = 'done';
		} elseif ( $thumb && ! ( is_array( $backup ) && isset( $backup['alerts'][ (string) $id ] ) ) ) {
			$state = 'own';
		} else {
			$state = 'update';
		}
		$out[] = array( 'alert', $a['title'], $a['file'], $id, $state );
	}
	return $out;
}

/* adds a theme picture to the Media Library (once): attachment ID, or 0 */
function skrine_np_add_media( $file, $title ) {
	$id = skrine_np_media_id( $file );
	if ( $id ) {
		return $id;
	}
	$src = get_template_directory() . '/new-pictures/' . $file;
	if ( ! is_readable( $src ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $file );
	if ( ! $tmp || ! copy( $src, $tmp ) ) {
		return 0;
	}
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return 0;
	}
	$media          = get_option( SKRINE_NP_MEDIA, array() );
	$media          = is_array( $media ) ? $media : array();
	$media[ $file ] = (int) $id;
	update_option( SKRINE_NP_MEDIA, $media, false );
	return (int) $id;
}

/* ---------- Apply (a few at a time; the screen carries on until all are in) ---------- */
add_action( 'admin_post_skrine_np_apply', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_np' ) ) {
		wp_die( 'Not allowed.' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$backup = get_option( SKRINE_NP_BACKUP );
	if ( ! is_array( $backup ) ) {
		$backup = array( 'time' => current_time( 'mysql' ), 'user' => wp_get_current_user()->display_name, 'alerts' => array(), 'sectors' => array() );
	}
	$n = 0;
	$failed = 0;
	foreach ( skrine_np_plan() as $row ) {
		list( $kind, $label, $file, $id, $state ) = $row;
		if ( 'update' !== $state ) {
			continue;
		}
		if ( $n >= SKRINE_NP_STEP ) {
			break;
		}
		$n++;
		$att = skrine_np_add_media( $file, $label );
		if ( ! $att ) {
			$failed++;
			continue;
		}
		$key = (string) $id;
		if ( 'sector' === $kind ) {
			if ( ! array_key_exists( $key, $backup['sectors'] ) ) {
				$backup['sectors'][ $key ] = metadata_exists( 'post', $id, '_sk_img' ) ? (string) get_post_meta( $id, '_sk_img', true ) : null;
			}
			update_option( SKRINE_NP_BACKUP, $backup, false );   // saved before anything changes
			update_post_meta( $id, '_sk_img', esc_url_raw( wp_get_attachment_url( $att ) ) );
		} else {
			if ( ! isset( $backup['alerts'][ $key ] ) ) {
				$backup['alerts'][ $key ] = array(
					'thumb' => (int) get_post_thumbnail_id( $id ),
					'focus' => metadata_exists( 'post', $id, '_sk_image_focus' ) ? (string) get_post_meta( $id, '_sk_image_focus', true ) : null,
				);
			}
			update_option( SKRINE_NP_BACKUP, $backup, false );
			set_post_thumbnail( $id, $att );
			delete_post_meta( $id, '_sk_image_focus' );   // the old "Photo position" belonged to the old picture
		}
	}
	skrine_bump_data();
	$left = 0;
	foreach ( skrine_np_plan() as $row ) {
		$left += 'update' === $row[4] ? 1 : 0;
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=skrine_alert&page=skrine-new-pictures&left=' . $left . ( $failed ? '&failed=' . $failed : '' ) ) );
	exit;
} );

/* ---------- Put back ---------- */
add_action( 'admin_post_skrine_np_undo', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_np' ) ) {
		wp_die( 'Not allowed.' );
	}
	$backup = get_option( SKRINE_NP_BACKUP );
	if ( is_array( $backup ) ) {
		foreach ( (array) $backup['sectors'] as $id => $img ) {
			$id = (int) $id;
			if ( ! get_post( $id ) ) {
				continue;
			}
			if ( null === $img ) {
				delete_post_meta( $id, '_sk_img' );
			} else {
				update_post_meta( $id, '_sk_img', wp_slash( $img ) );
			}
		}
		foreach ( (array) $backup['alerts'] as $id => $b ) {
			$id = (int) $id;
			if ( ! get_post( $id ) ) {
				continue;
			}
			if ( ! empty( $b['thumb'] ) && get_post( (int) $b['thumb'] ) ) {
				set_post_thumbnail( $id, (int) $b['thumb'] );
			} else {
				delete_post_thumbnail( $id );
			}
			if ( null === $b['focus'] ) {
				delete_post_meta( $id, '_sk_image_focus' );
			} else {
				update_post_meta( $id, '_sk_image_focus', wp_slash( $b['focus'] ) );
			}
		}
		delete_option( SKRINE_NP_BACKUP );
		skrine_bump_data();
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=skrine_alert&page=skrine-new-pictures&undone=1' ) );
	exit;
} );

/* ---------- the screen: Legal Updates → New pictures ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=skrine_alert', 'New pictures', 'New pictures', 'manage_options', 'skrine-new-pictures', 'skrine_np_page' );
}, 30 );

function skrine_np_page() {
	$plan   = skrine_np_plan();
	$backup = get_option( SKRINE_NP_BACKUP );
	$count  = array( 'update' => 0, 'done' => 0, 'own' => 0, 'missing' => 0 );
	foreach ( $plan as $row ) {
		$count[ $row[4] ]++;
	}
	$going = isset( $_GET['left'] ) && $count['update'] > 0 && empty( $_GET['failed'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$base  = get_template_directory_uri() . '/new-pictures/';
	$names = array( 'update' => 'To change', 'done' => 'New picture in', 'own' => 'Has its own picture: kept', 'missing' => 'Not found: skipped' );
	?>
	<div class="wrap">
		<h1>New pictures (Purchased Images)</h1>
		<?php if ( $going ) : ?>
			<div class="notice notice-info inline"><p><strong>Working… <?php echo (int) $count['update']; ?> picture(s) left.</strong> Please keep this page open; it carries on by itself.</p></div>
		<?php elseif ( isset( $_GET['left'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<?php if ( ! empty( $_GET['failed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-error inline"><p><?php echo (int) $_GET['failed']; // phpcs:ignore ?> picture(s) could not be added to the Media Library. Press Apply again to retry.</p></div>
			<?php else : ?>
				<div class="notice notice-success inline"><p>Done: the new pictures are in. Purge the cache (LiteSpeed Cache → Toolbox → Purge All) to see them on the site.</p></div>
			<?php endif; ?>
		<?php elseif ( isset( $_GET['undone'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success inline"><p>Put back: the old pictures are back. Purge the cache to see them on the site.</p></div>
		<?php endif; ?>
		<p style="max-width:820px">Pictures from "Purchased Images" for the places visitors see first: the <strong>sectors</strong> (the picture when you hover a sector on the Sectors page, which is also the photo at the top of the sector's page) and the <strong>Legal Updates</strong> shown in the practice areas' Insights and in the 4 latest on the Legal Updates page. Each picture is used once, and an update shows its picture wherever it appears. The old pictures are saved first: <strong>Put back</strong> restores them.</p>
		<p>
			<?php echo (int) $count['update']; ?> to change ·
			<?php echo (int) $count['done']; ?> done ·
			<?php echo (int) $count['own']; ?> kept (own picture) ·
			<?php echo (int) $count['missing']; ?> not found
		</p>
		<form id="skrine-np-apply" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:16px 0;display:inline-block">
			<?php wp_nonce_field( 'skrine_np' ); ?>
			<input type="hidden" name="action" value="skrine_np_apply">
			<?php if ( $count['update'] ) : ?>
				<button class="button button-primary button-hero" <?php echo $going ? 'disabled' : ''; ?> onclick="return confirm('Put in the new pictures (<?php echo (int) $count['update']; ?>)? It takes a few minutes; keep the page open. You can undo it with Put back.')">Apply the new pictures (<?php echo (int) $count['update']; ?>)</button>
			<?php else : ?>
				<p><strong>All the new pictures are in.</strong></p>
			<?php endif; ?>
		</form>
		<?php if ( is_array( $backup ) && ! $going ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:16px 0 16px 12px;display:inline-block">
				<?php wp_nonce_field( 'skrine_np' ); ?>
				<input type="hidden" name="action" value="skrine_np_undo">
				<button class="button button-hero" onclick="return confirm('Put back the old pictures? Pictures changed on these sectors / updates since <?php echo esc_attr( $backup['time'] ); ?> are replaced by the old ones too.')">Put back the old pictures</button>
				<span class="description">Applied <?php echo esc_html( $backup['time'] . ' by ' . $backup['user'] ); ?>.</span>
			</form>
		<?php endif; ?>
		<?php if ( $going ) : ?>
			<script>setTimeout(function () { document.getElementById("skrine-np-apply").submit(); }, 400);</script>
		<?php endif; ?>
		<table class="widefat striped" style="max-width:1100px">
			<thead><tr><th style="width:190px">New picture</th><th>Sector / Legal Update</th><th style="width:190px">Status</th></tr></thead>
			<tbody>
			<?php foreach ( $plan as $row ) :
				list( $kind, $label, $file, $id, $state ) = $row; ?>
				<tr>
					<td><img src="<?php echo esc_url( $base . $file ); ?>" alt="" loading="lazy" style="width:170px;height:96px;object-fit:cover;display:block"></td>
					<td><span class="description"><?php echo 'sector' === $kind ? 'Sector' : 'Legal Update'; ?></span><br><strong><?php echo esc_html( $label ); ?></strong>
						<?php if ( $id ) : ?><br><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>">Edit</a><?php endif; ?></td>
					<td><?php echo esc_html( $names[ $state ] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
