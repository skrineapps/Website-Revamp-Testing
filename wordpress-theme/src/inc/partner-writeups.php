<?php
/**
 * Skrine → Partners' write-ups (2.33.0)
 *
 * One click puts the partners' December 2026 write-ups (seed/partner-writeups.json, made from
 * "Practice Area Selected Experience Quotes - 15122026" with the quotes and matters of
 * "Practice areas quotes and selected matters") into the Practice Areas and Sectors.
 *
 * - Only the boxes named in the file change; everything else on the page stays.
 * - Before anything changes, the old wording is kept, so "Put back" undoes it all.
 * - Pages are found by their address (slug); a page that is not there is skipped and listed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SKRINE_WU_BACKUP', 'skrine_wu_backup' );

function skrine_wu_data() {
	$d = skrine_seed( 'partner-writeups' );
	return is_array( $d ) && ! empty( $d['entries'] ) ? $d : array( 'entries' => array(), 'drList' => array() );
}

function skrine_wu_post( $e ) {
	$p = get_page_by_path( $e['slug'], OBJECT, $e['type'] );
	return ( $p && 'trash' !== $p->post_status ) ? $p : null;
}

function skrine_wu_hub() {
	$p = get_page_by_path( 'dispute-resolution', OBJECT, 'skrine_practice' );
	return ( $p && 'trash' !== $p->post_status ) ? $p : null;
}

/* only boxes the edit screen has (anything else in the file is ignored) */
function skrine_wu_allowed( $type, $key ) {
	$f = skrine_fields( $type );
	return isset( $f[ $key ] ) && 'heading' !== $f[ $key ][1];
}

function skrine_wu_same( $a, $b ) {
	$n = function ( $s ) {
		return trim( str_replace( "\r", '', (string) $s ) );
	};
	return $n( $a ) === $n( $b );
}

/* the Areas of Dispute list after the changes in the file */
function skrine_wu_dr_rows( $rows, $spec ) {
	$rows = is_array( $rows ) ? $rows : array();
	$re   = isset( $spec['retarget'] ) ? (array) $spec['retarget'] : array();
	foreach ( $rows as $i => $r ) {
		if ( is_array( $r ) && isset( $r['target'], $re[ $r['target'] ] ) ) {
			$rows[ $i ]['target'] = $re[ $r['target'] ];
		}
	}
	foreach ( isset( $spec['add'] ) ? (array) $spec['add'] : array() as $a ) {
		$have = false;
		foreach ( $rows as $r ) {
			$have = $have || ( is_array( $r ) && isset( $r['target'] ) && $r['target'] === $a['target'] );
		}
		if ( $have ) {
			continue;
		}
		$new = array( 'label' => $a['label'], 'target' => $a['target'], 'preview' => '', 'tags' => '' );
		$at  = count( $rows );
		foreach ( $rows as $i => $r ) {
			if ( is_array( $r ) && isset( $r['target'] ) && ! empty( $a['after'] ) && $r['target'] === $a['after'] ) {
				$at = $i + 1;
			}
		}
		array_splice( $rows, $at, 0, array( $new ) );
	}
	return array_values( $rows );
}

/* what would change: [ [entry, post|null, [key => [old, new]], new title|null, skipped keys], … ] */
function skrine_wu_plan() {
	$out = array();
	foreach ( skrine_wu_data()['entries'] as $e ) {
		$p       = skrine_wu_post( $e );
		$changes = array();
		$skipped = array();
		$title   = null;
		if ( $p ) {
			foreach ( (array) $e['set'] as $k => $v ) {
				if ( ! skrine_wu_allowed( $e['type'], $k ) ) {
					$skipped[] = $k;
					continue;
				}
				$old = (string) get_post_meta( $p->ID, '_sk_' . $k, true );
				if ( ! skrine_wu_same( $old, $v ) ) {
					$changes[ $k ] = array( $old, (string) $v );
				}
			}
			if ( ! empty( $e['title'] ) && $e['title'] !== $p->post_title ) {
				$title = $e['title'];
			}
		}
		$out[] = array( $e, $p, $changes, $title, $skipped );
	}
	return $out;
}

/* ---------- menu ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', "Partners' write-ups", "Partners' write-ups", 'manage_options', 'skrine-writeups', 'skrine_wu_page' );
}, 20 );

/* ---------- Apply / Put back ---------- */
add_action( 'admin_post_skrine_wu_apply', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_wu' ) ) {
		wp_die( 'Not allowed.' );
	}
	$backup = get_option( SKRINE_WU_BACKUP );
	if ( ! is_array( $backup ) ) {
		$backup = array( 'time' => current_time( 'mysql' ), 'user' => wp_get_current_user()->display_name, 'posts' => array(), 'dr' => null );
	}
	$n = 0;
	foreach ( skrine_wu_plan() as $row ) {
		list( $e, $p, $changes, $title ) = $row;
		if ( ! $p || ( ! $changes && ! $title ) ) {
			continue;
		}
		$id = (string) $p->ID;
		if ( ! isset( $backup['posts'][ $id ] ) ) {
			$backup['posts'][ $id ] = array( 'title' => $p->post_title, 'meta' => array() );
		}
		foreach ( $changes as $k => $ov ) {
			// keep the wording from before the first Apply (applying twice must not lose it)
			if ( ! array_key_exists( $k, $backup['posts'][ $id ]['meta'] ) ) {
				$backup['posts'][ $id ]['meta'][ $k ] = metadata_exists( 'post', $p->ID, '_sk_' . $k ) ? $ov[0] : null;
			}
		}
		update_option( SKRINE_WU_BACKUP, $backup, false );   // saved before each page changes
		foreach ( $changes as $k => $ov ) {
			update_post_meta( $p->ID, '_sk_' . $k, wp_slash( $ov[1] ) );
		}
		if ( $title ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_title' => wp_slash( $title ) ) );
		}
		$n++;
	}
	// the Areas of Dispute list on the Dispute Resolution page
	$hub = skrine_wu_hub();
	$spec = skrine_wu_data()['drList'];
	if ( $hub && $spec ) {
		$old  = (string) get_post_meta( $hub->ID, '_sk_dr_list', true );
		$rows = json_decode( $old, true );
		if ( is_array( $rows ) ) {
			$new = wp_json_encode( skrine_wu_dr_rows( $rows, $spec ) );
			if ( $new !== wp_json_encode( $rows ) ) {
				if ( null === $backup['dr'] ) {
					$backup['dr'] = array( 'id' => $hub->ID, 'value' => $old );
					update_option( SKRINE_WU_BACKUP, $backup, false );
				}
				update_post_meta( $hub->ID, '_sk_dr_list', wp_slash( $new ) );
				$n++;
			}
		}
	}
	skrine_bump_data();
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-writeups&done=' . $n ) );
	exit;
} );

add_action( 'admin_post_skrine_wu_undo', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_wu' ) ) {
		wp_die( 'Not allowed.' );
	}
	$backup = get_option( SKRINE_WU_BACKUP );
	if ( is_array( $backup ) ) {
		foreach ( (array) $backup['posts'] as $id => $b ) {
			$id = (int) $id;
			if ( ! get_post( $id ) ) {
				continue;
			}
			foreach ( (array) $b['meta'] as $k => $v ) {
				if ( null === $v ) {
					delete_post_meta( $id, '_sk_' . $k );
				} else {
					update_post_meta( $id, '_sk_' . $k, wp_slash( $v ) );
				}
			}
			if ( get_the_title( $id ) !== $b['title'] ) {
				wp_update_post( array( 'ID' => $id, 'post_title' => wp_slash( $b['title'] ) ) );
			}
		}
		if ( ! empty( $backup['dr'] ) && get_post( (int) $backup['dr']['id'] ) ) {
			update_post_meta( (int) $backup['dr']['id'], '_sk_dr_list', wp_slash( $backup['dr']['value'] ) );
		}
		delete_option( SKRINE_WU_BACKUP );
		skrine_bump_data();
	}
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-writeups&undone=1' ) );
	exit;
} );

/* ---------- the screen ---------- */
function skrine_wu_page() {
	$names  = array(
		'intro' => 'Overview', 'groups' => 'Our Work', 'contacts' => 'Key Contacts', 'matters' => 'Selected Matters',
		'quotes' => 'Accolades (quotes)', 'recognition' => 'Recognition', 'has_disputes' => 'Has a Disputes side',
	);
	$label  = function ( $k ) use ( $names ) {
		if ( 0 === strpos( $k, 'd_' ) && isset( $names[ substr( $k, 2 ) ] ) ) {
			return 'Disputes: ' . $names[ substr( $k, 2 ) ];
		}
		return isset( $names[ $k ] ) ? $names[ $k ] : $k;
	};
	$show   = function ( $k, $v ) {
		if ( 'has_disputes' === $k ) {
			return $v ? 'Ticked' : 'Not ticked';
		}
		return '' === trim( $v ) ? '(empty: the section is hidden)' : $v;
	};
	$plan   = skrine_wu_plan();
	$backup = get_option( SKRINE_WU_BACKUP );
	$todo   = 0;
	$miss   = array();
	foreach ( $plan as $row ) {
		if ( ! $row[1] ) {
			$miss[] = $row[0]['label'];
		} elseif ( $row[2] || $row[3] ) {
			$todo++;
		}
	}
	$hub     = skrine_wu_hub();
	$spec    = skrine_wu_data()['drList'];
	$dr_old  = $hub ? json_decode( (string) get_post_meta( $hub->ID, '_sk_dr_list', true ), true ) : null;
	$dr_new  = is_array( $dr_old ) && $spec ? skrine_wu_dr_rows( $dr_old, $spec ) : null;
	$dr_todo = is_array( $dr_old ) && wp_json_encode( $dr_new ) !== wp_json_encode( $dr_old );
	?>
	<div class="wrap">
		<h1>Partners' write-ups</h1>
		<?php if ( isset( $_GET['done'] ) ) : ?>
			<div class="notice notice-success"><p>Done: <?php echo (int) $_GET['done']; ?> page(s) changed. Purge the cache (LiteSpeed Cache → Toolbox → Purge All) to see them on the site.</p></div>
		<?php elseif ( isset( $_GET['undone'] ) ) : ?>
			<div class="notice notice-success"><p>Put back: the pages have their old wording again. Purge the cache to see it on the site.</p></div>
		<?php endif; ?>

		<p style="max-width:780px">This puts the partners' write-ups (Practice Area Selected Experience Quotes, 15 December 2026, with the quotes and matters of "Practice areas quotes and selected matters") into the Practice Areas and Sectors below. Only the boxes listed change. The old wording is kept, so <strong>Put back</strong> undoes everything.</p>

		<?php if ( $miss ) : ?>
			<div class="notice notice-warning inline"><p>Not found, so skipped: <?php echo esc_html( implode( ', ', $miss ) ); ?>.</p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:16px 0;display:inline-block">
			<?php wp_nonce_field( 'skrine_wu' ); ?>
			<input type="hidden" name="action" value="skrine_wu_apply">
			<?php // if ( $todo || $dr_todo ) : ?>
			<?php // (2.34.7) once applied, no second Apply: it would undo the second batch's corrections (below) ?>
			<?php if ( ( $todo || $dr_todo ) && ! is_array( $backup ) ) : ?>
				<button class="button button-primary button-hero" onclick="return confirm('Put the write-ups into <?php echo (int) $todo; ?> page(s)? You can undo it with Put back.')">Apply to <?php echo (int) $todo; ?> page(s)<?php echo $dr_todo ? ' and the Areas of Dispute list' : ''; ?></button>
			<?php else : ?>
				<?php // <p><strong>Everything is already in.</strong></p> ?>
				<p><strong><?php echo is_array( $backup ) ? 'The first batch is in.' : 'Everything is already in.'; ?></strong></p>
			<?php endif; ?>
		</form>
		<?php // if ( is_array( $backup ) ) : ?>
		<?php // (2.34.7) the second batch is put back first (it was applied on top of this one) ?>
		<?php if ( is_array( $backup ) && ! get_option( 'skrine_wu2_backup' ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:16px 0 16px 12px;display:inline-block">
				<?php wp_nonce_field( 'skrine_wu' ); ?>
				<input type="hidden" name="action" value="skrine_wu_undo">
				<button class="button button-hero" onclick="return confirm('Put back the wording from before <?php echo esc_attr( $backup['time'] ); ?>? Edits made to these boxes since then are lost.')">Put back (undo)</button>
				<span class="description">Applied <?php echo esc_html( $backup['time'] . ' by ' . $backup['user'] ); ?>.</span>
			</form>
		<?php endif; ?>

		<?php // (2.34.7) once applied, the first batch's list folds away: it now differs where the second batch corrected it ?>
		<?php if ( is_array( $backup ) ) : ?><details><summary style="cursor:pointer;margin:0 0 10px">Show the first batch's list</summary><?php endif; ?>
		<table class="widefat striped" style="max-width:1100px">
			<thead><tr><th style="width:28%">Page</th><th>What changes (click to see the wording)</th></tr></thead>
			<tbody>
			<?php foreach ( $plan as $row ) :
				list( $e, $p, $changes, $title, $skipped ) = $row; ?>
				<tr>
					<td><strong><?php echo esc_html( $p ? $p->post_title : $e['label'] ); ?></strong><br>
						<span class="description"><?php echo 'skrine_sector' === $e['type'] ? 'Sector' : 'Practice area'; ?></span>
						<?php if ( $p ) : ?> · <a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>">Edit</a><?php endif; ?></td>
					<td>
					<?php if ( ! $p ) : ?>
						<em>Page not found (address "<?php echo esc_html( $e['slug'] ); ?>"): skipped.</em>
					<?php elseif ( ! $changes && ! $title ) : ?>
						<em>Nothing to change.</em>
					<?php else : ?>
						<?php if ( $title ) : ?><p>Title: <?php echo esc_html( $p->post_title ); ?> → <strong><?php echo esc_html( $title ); ?></strong></p><?php endif; ?>
						<?php foreach ( $changes as $k => $ov ) : ?>
							<details style="margin:2px 0"><summary><?php echo esc_html( $label( $k ) ); ?></summary>
								<div style="display:flex;gap:12px;margin:6px 0 10px">
									<div style="flex:1"><div class="description">Now</div><pre style="white-space:pre-wrap;background:#f6f7f7;padding:8px;margin:0;max-height:260px;overflow:auto"><?php echo esc_html( $show( $k, $ov[0] ) ); ?></pre></div>
									<div style="flex:1"><div class="description">After</div><pre style="white-space:pre-wrap;background:#edfaef;padding:8px;margin:0;max-height:260px;overflow:auto"><?php echo esc_html( $show( $k, $ov[1] ) ); ?></pre></div>
								</div>
							</details>
						<?php endforeach; ?>
					<?php endif; ?>
					<?php if ( $skipped ) : ?><p class="description">Ignored (no such box): <?php echo esc_html( implode( ', ', $skipped ) ); ?></p><?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
				<tr>
					<td><strong>Dispute Resolution: Areas of Dispute list</strong></td>
					<td>
					<?php if ( ! is_array( $dr_old ) ) : ?>
						<em>List not found: skipped.</em>
					<?php elseif ( ! $dr_todo ) : ?>
						<em>Nothing to change.</em>
					<?php else : ?>
						<ul style="margin:0">
						<?php foreach ( (array) $spec['retarget'] as $from => $to ) : ?>
							<li><?php echo esc_html( $from ); ?> → opens <strong><?php echo esc_html( $to ); ?></strong> (one page, no separate Disputes side)</li>
						<?php endforeach; ?>
						<?php foreach ( (array) $spec['add'] as $a ) : ?>
							<li>New row: <strong><?php echo esc_html( $a['label'] ); ?></strong> (opens <?php echo esc_html( $a['target'] ); ?>)</li>
						<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					</td>
				</tr>
			</tbody>
		</table>
		<?php if ( is_array( $backup ) ) : ?></details><?php endif; ?>
		<?php do_action( 'skrine_wu_after' ); // (2.34.7) the second batch (inc/partner-writeups-2.php) ?>
	</div>
	<?php
}
