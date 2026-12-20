<?php
/**
 * Skrine → Legal Update tags (2.41.15)
 *
 * Suggested "Practice area(s)" for every Legal Update, now that the list also has the disputes pages
 * (e.g. Civil Disputes, IP Disputes) and the sectors' disputes pages (seed/legal-update-tags.json).
 *
 * - Each row shows the tags now and the suggested ones; untick a row to leave that update as it is.
 * - An update whose tags were changed in wp-admin after the suggestions were made is left alone (listed).
 * - Before anything changes the old tags are kept, so "Put back" undoes it all.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SKRINE_LUT_BACKUP', 'skrine_lut_backup' );

function skrine_lut_data() {
	$d = skrine_seed( 'legal-update-tags' );
	return is_array( $d ) && ! empty( $d['entries'] ) ? $d['entries'] : array();
}

/* an update's tags as saved, without any that no longer name a page */
function skrine_lut_current( $id ) {
	$refs = skrine_area_refs();
	return array_values( array_filter( skrine_lines( skrine_meta( $id, 'areas' ) ), function ( $k ) use ( $refs ) {
		return isset( $refs[ $k ] );
	} ) );
}

/* each entry: [ entry, post or null, current tags, status ]  status: change | same | edited | missing */
function skrine_lut_plan() {
	$out  = array();
	$refs = skrine_area_refs();
	foreach ( skrine_lut_data() as $e ) {
		$p = get_page_by_path( $e['slug'], OBJECT, 'skrine_alert' );
		if ( ! $p || 'trash' === $p->post_status ) {
			$out[] = array( $e, null, array(), 'missing' );
			continue;
		}
		// suggested tags that still name a page
		$e['tags'] = array_values( array_filter( (array) $e['tags'], function ( $k ) use ( $refs ) {
			return isset( $refs[ $k ] );
		} ) );
		$now = skrine_lut_current( $p->ID );
		if ( ! $e['tags'] || $now === $e['tags'] ) {
			$status = 'same';
		} elseif ( $now === array_values( (array) $e['from'] ) ) {
			$status = 'change';
		} else {
			$status = 'edited';
		}
		$out[] = array( $e, $p, $now, $status );
	}
	return $out;
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Legal Update tags', 'Legal Update tags', 'manage_options', 'skrine-update-tags', 'skrine_lut_page' );
}, 21 );

add_action( 'admin_post_skrine_lut_apply', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_lut' ) ) {
		wp_die( 'Not allowed.' );
	}
	$picked = isset( $_POST['pick'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_POST['pick'] ) ) : array();
	$backup = get_option( SKRINE_LUT_BACKUP );
	if ( ! is_array( $backup ) ) {
		$backup = array( 'time' => current_time( 'mysql' ), 'user' => wp_get_current_user()->display_name, 'posts' => array(), 'labels' => array() );
	}
	$n = 0;
	foreach ( skrine_lut_plan() as $row ) {
		list( $e, $p, $now, $status ) = $row;
		if ( 'change' !== $status || ! in_array( $e['slug'], $picked, true ) ) {
			continue;
		}
		$id = (string) $p->ID;
		if ( ! isset( $backup['posts'][ $id ] ) ) {
			$backup['posts'][ $id ] = metadata_exists( 'post', $p->ID, '_sk_areas' ) ? (string) get_post_meta( $p->ID, '_sk_areas', true ) : null;
			update_option( SKRINE_LUT_BACKUP, $backup, false );   // kept before the update changes
		}
		update_post_meta( $p->ID, '_sk_areas', wp_slash( implode( "\n", $e['tags'] ) ) );
		// 2.41.17: a short practice label that only repeated the old first tag (e.g. "Dispute Resolution") is cleared,
		// so the label follows the new first tag; one typed differently is kept
		$label = trim( (string) get_post_meta( $p->ID, '_sk_practice', true ) );
		$old   = array_filter( array( 'Dispute Resolution', $now ? skrine_area_refs()[ $now[0] ][0] : '' ) );
		if ( '' !== $label && in_array( $label, $old, true ) ) {
			if ( ! isset( $backup['labels'][ $id ] ) ) {
				$backup['labels'][ $id ] = $label;
				update_option( SKRINE_LUT_BACKUP, $backup, false );
			}
			delete_post_meta( $p->ID, '_sk_practice' );
		}
		$n++;
	}
	skrine_bump_data();
	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-update-tags&done=' . $n ) );
	exit;
} );

add_action( 'admin_post_skrine_lut_undo', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_lut' ) ) {
		wp_die( 'Not allowed.' );
	}
	$backup = get_option( SKRINE_LUT_BACKUP );
	if ( is_array( $backup ) ) {
		foreach ( (array) $backup['posts'] as $id => $v ) {
			$id = (int) $id;
			if ( ! get_post( $id ) ) {
				continue;
			}
			if ( null === $v ) {
				delete_post_meta( $id, '_sk_areas' );
			} else {
				update_post_meta( $id, '_sk_areas', wp_slash( $v ) );
			}
		}
		foreach ( isset( $backup['labels'] ) ? (array) $backup['labels'] : array() as $id => $v ) {
			if ( get_post( (int) $id ) ) {
				update_post_meta( (int) $id, '_sk_practice', wp_slash( $v ) );
			}
		}
		delete_option( SKRINE_LUT_BACKUP );
		skrine_bump_data();
		do_action( 'litespeed_purge_all' );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-update-tags&undone=1' ) );
	exit;
} );

function skrine_lut_page() {
	$names = skrine_area_choices();
	$list  = function ( $keys ) use ( $names ) {
		if ( ! $keys ) {
			return '<em>(none)</em>';
		}
		return implode( '', array_map( function ( $k ) use ( $names ) {
			$cls = 0 === strpos( $k, 'disputes:' ) ? 'd' : ( 0 === strpos( $k, 'sector:' ) ? 's' : 'a' );
			return '<span class="sk-tag sk-tag-' . $cls . '">' . esc_html( isset( $names[ $k ] ) ? $names[ $k ] : $k ) . '</span>';
		}, $keys ) );
	};
	$plan   = skrine_lut_plan();
	$backup = get_option( SKRINE_LUT_BACKUP );
	$count  = array( 'change' => 0, 'same' => 0, 'edited' => 0, 'missing' => 0 );
	foreach ( $plan as $row ) {
		$count[ $row[3] ]++;
	}
	?>
	<div class="wrap">
		<h1>Legal Update tags</h1>
		<style>
			.sk-tag{display:inline-block;margin:2px 4px 2px 0;padding:2px 8px;border-radius:3px;font-size:12px;background:#f0f0f1}
			.sk-tag-a{background:#fbeaec;color:#8a1621}.sk-tag-d{background:#fff4e5;color:#7a4b00}.sk-tag-s{background:#e8f0fb;color:#1d3f73}
			.sk-lut td{vertical-align:top}.sk-lut .why{color:#646970;font-size:12px;margin-top:4px}
		</style>
		<?php if ( isset( $_GET['done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p>Done: <?php echo (int) $_GET['done']; // phpcs:ignore ?> Legal Update(s) re-tagged.</p></div>
		<?php elseif ( isset( $_GET['undone'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p>Put back: the Legal Updates have their old tags again.</p></div>
		<?php endif; ?>

		<p style="max-width:820px">Suggested <strong>Practice area(s)</strong> for every Legal Update, using the main practice areas, their disputes pages (e.g. <em>Intellectual Property Disputes</em>), the Dispute Resolution sub-pages (e.g. <em>Civil Disputes</em>) and sectors. The first tag is the short label on the cards. Untick any row to leave that update as it is. The old tags are kept, so <strong>Put back</strong> undoes everything.</p>
		<p><span class="sk-tag sk-tag-a">Practice area</span><span class="sk-tag sk-tag-d">Disputes page</span><span class="sk-tag sk-tag-s">Sector</span></p>
		<p><?php echo (int) $count['change']; ?> to change · <?php echo (int) $count['same']; ?> already right
			<?php if ( $count['edited'] ) : ?> · <?php echo (int) $count['edited']; ?> changed in wp-admin since the suggestions were made (left alone)<?php endif; ?>
			<?php if ( $count['missing'] ) : ?> · <?php echo (int) $count['missing']; ?> not found<?php endif; ?></p>

		<?php if ( is_array( $backup ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:12px 0">
				<?php wp_nonce_field( 'skrine_lut' ); ?>
				<input type="hidden" name="action" value="skrine_lut_undo">
				<button class="button" onclick="return confirm('Put back the tags from before <?php echo esc_attr( $backup['time'] ); ?>? Tag changes made to these updates since then are lost.')">Put back (undo)</button>
				<span class="description">Applied <?php echo esc_html( $backup['time'] . ' by ' . $backup['user'] ); ?>.</span>
			</form>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'skrine_lut' ); ?>
			<input type="hidden" name="action" value="skrine_lut_apply">
			<?php if ( $count['change'] ) : ?>
				<p><button class="button button-primary button-hero" onclick="return confirm('Re-tag the ticked Legal Updates? You can undo it with Put back.')">Apply to the ticked updates</button>
				<label style="margin-left:12px"><input type="checkbox" checked onclick="document.querySelectorAll('.sk-pick').forEach(function(c){c.checked=this.checked}.bind(this))"> Tick / untick all</label></p>
			<?php else : ?>
				<p><strong>Nothing left to change.</strong></p>
			<?php endif; ?>
			<table class="widefat striped sk-lut" style="max-width:1200px">
				<thead><tr><th style="width:30px"></th><th style="width:34%">Legal Update</th><th>Now</th><th>Suggested</th></tr></thead>
				<tbody>
				<?php foreach ( $plan as $row ) :
					list( $e, $p, $now, $status ) = $row; ?>
					<tr>
						<td><?php if ( 'change' === $status ) : ?><input type="checkbox" class="sk-pick" name="pick[]" value="<?php echo esc_attr( $e['slug'] ); ?>" checked><?php endif; ?></td>
						<td><strong><?php echo esc_html( $p ? get_the_title( $p ) : $e['title'] ); ?></strong>
							<div class="description"><?php echo esc_html( $e['date'] ); ?><?php if ( $p ) : ?> · <a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>">Edit</a><?php endif; ?></div></td>
						<td><?php echo wp_kses_post( $list( $now ) ); ?></td>
						<td>
						<?php if ( 'missing' === $status ) : ?>
							<em>Not found: skipped.</em>
						<?php elseif ( 'same' === $status ) : ?>
							<em>Already right.</em>
						<?php else : ?>
							<?php echo wp_kses_post( $list( $e['tags'] ) ); ?>
							<?php if ( 'edited' === $status ) : ?><div class="why"><strong>Left alone:</strong> its tags were changed in wp-admin after these suggestions were made.</div><?php endif; ?>
						<?php endif; ?>
						<?php if ( ! empty( $e['why'] ) && 'missing' !== $status && 'same' !== $status ) : ?><div class="why"><?php echo esc_html( $e['why'] ); ?></div><?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</form>
	</div>
	<?php
}
