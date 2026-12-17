<?php
/**
 * Skrine → Partners' write-ups, second batch (2.34.7)
 *
 * Items (1)–(13) of the partners' documents only (Arbitration … Insurance, and the Dispute Resolution
 * sub-practices); (14) Intellectual Property onwards and the sectors are not touched.
 * Data: seed/partner-writeups-2.json. Rules:
 * - the write-up (overview, Our Work, Key Contacts) from the main document ("Practice Area Selected
 *   Experience Quotes"); quotes and Selected Matters from "Practice areas quotes and selected matters",
 *   unless that says "From main practice area" / "See main practice area document";
 * - a practice area's disputes page shares its quotes and rankings (listed at the end, for both sides);
 * - Dispute Resolution sub-practices that are not practice areas of their own: no quotes or Recognition.
 *
 * Besides changing boxes it can make a new page ("create"), remove a page to the Bin ("trash"), copy the
 * Insights settings of a page it replaces, change the Areas of Dispute list and send old addresses to the
 * new page (301). "Put back" undoes all of it: new pages are deleted, removed ones come back as they were.
 * Shown on the same screen as the first batch (inc/partner-writeups.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SKRINE_WU2_BACKUP', 'skrine_wu2_backup' );
define( 'SKRINE_MOVED', 'skrine_practice_moved' );

function skrine_wu2_data() {
	$d = skrine_seed( 'partner-writeups-2' );
	return is_array( $d ) && ! empty( $d['entries'] ) ? $d : array( 'entries' => array(), 'drList' => array(), 'moved' => array() );
}

/* a page by its address, in any state but the Bin */
function skrine_wu2_post( $type, $slug ) {
	$found = get_posts( array(
		'post_type'        => $type,
		'name'             => $slug,
		'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'numberposts'      => 1,
		'suppress_filters' => true,
	) );
	return $found ? $found[0] : null;
}

/* the Insights settings a page takes over from the one it replaces (lines added, none twice) */
function skrine_wu2_insight_keys() {
	return array( 'insight_labels', 'insight_topics', 'insights_add', 'insights_hide' );
}

/* what would change, one row per entry:
   [ entry, post|null, [key => [old, new]], new title|null, 'new' | 'remove' | 'update' | 'missing' | 'done' ] */
function skrine_wu2_plan() {
	$out = array();
	foreach ( skrine_wu2_data()['entries'] as $e ) {
		$p       = skrine_wu2_post( $e['type'], $e['slug'] );
		$changes = array();
		$title   = null;
		if ( ! empty( $e['trash'] ) ) {
			$out[] = array( $e, $p, array(), null, $p ? 'remove' : 'done' );
			continue;
		}
		if ( ! $p && empty( $e['create'] ) ) {
			$out[] = array( $e, null, array(), null, 'missing' );
			continue;
		}
		$set = (array) $e['set'];
		// Insights settings of the page this one replaces
		if ( ! empty( $e['copyInsightsFrom'] ) ) {
			$src = skrine_wu2_post( $e['type'], $e['copyInsightsFrom'] );
			if ( $src ) {
				foreach ( skrine_wu2_insight_keys() as $k ) {
					$mine = $p ? skrine_lines( get_post_meta( $p->ID, '_sk_' . $k, true ) ) : array();
					$set[ $k ] = implode( "\n", array_values( array_unique( array_merge( $mine, skrine_lines( get_post_meta( $src->ID, '_sk_' . $k, true ) ) ) ) ) );
				}
			}
		}
		foreach ( $set as $k => $v ) {
			if ( ! skrine_wu_allowed( $e['type'], $k ) ) {
				continue;
			}
			$old = $p ? (string) get_post_meta( $p->ID, '_sk_' . $k, true ) : '';
			if ( ! $p || ! skrine_wu_same( $old, $v ) ) {
				if ( $p || '' !== trim( (string) $v ) ) {
					$changes[ $k ] = array( $old, (string) $v );
				}
			}
		}
		if ( ! empty( $e['title'] ) && ( ! $p || $e['title'] !== html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) ) ) {
			$title = $e['title'];
		}
		$state = ! $p ? 'new' : ( ( $changes || $title ) ? 'update' : 'done' );
		$out[] = array( $e, $p, $changes, $title, $state );
	}
	return $out;
}

/* the Areas of Dispute list after this batch: rows re-pointed, renamed, added */
function skrine_wu2_dr_rows( $rows, $spec ) {
	$rows = skrine_wu_dr_rows( $rows, array( 'retarget' => isset( $spec['retarget'] ) ? $spec['retarget'] : array(), 'add' => isset( $spec['add'] ) ? $spec['add'] : array() ) );
	$re   = isset( $spec['relabel'] ) ? (array) $spec['relabel'] : array();
	foreach ( $rows as $i => $r ) {
		if ( is_array( $r ) && isset( $r['target'], $re[ $r['target'] ] ) ) {
			$rows[ $i ]['label'] = $re[ $r['target'] ];
		}
	}
	return $rows;
}

function skrine_wu2_moved_after() {
	return array_merge( (array) get_option( SKRINE_MOVED, array() ), (array) skrine_wu2_data()['moved'] );
}

/* ---------- Apply ---------- */
add_action( 'admin_post_skrine_wu2_apply', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_wu2' ) ) {
		wp_die( 'Not allowed.' );
	}
	$backup = get_option( SKRINE_WU2_BACKUP );
	if ( ! is_array( $backup ) ) {
		$backup = array( 'time' => current_time( 'mysql' ), 'user' => wp_get_current_user()->display_name, 'posts' => array(), 'created' => array(), 'trashed' => array(), 'dr' => null, 'moved' => null );
	}
	$save = function () use ( &$backup ) {
		update_option( SKRINE_WU2_BACKUP, $backup, false );
	};
	$n      = 0;
	$trash  = array();
	foreach ( skrine_wu2_plan() as $row ) {
		list( $e, $p, $changes, $title, $state ) = $row;
		if ( 'remove' === $state ) {
			$trash[] = $p;   // last, once every new page has taken what it needs from it
			continue;
		}
		if ( 'new' === $state ) {
			$id = wp_insert_post( wp_slash( array(
				'post_type'   => $e['type'],
				'post_status' => 'publish',
				'post_title'  => $title ? $title : $e['label'],
				'post_name'   => $e['slug'],
			) ), true );
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
			$backup['created'][] = (int) $id;
			$save();
			foreach ( $changes as $k => $ov ) {
				update_post_meta( $id, '_sk_' . $k, wp_slash( $ov[1] ) );
			}
			$n++;
			continue;
		}
		if ( 'update' !== $state ) {
			continue;
		}
		$id = (string) $p->ID;
		if ( ! isset( $backup['posts'][ $id ] ) ) {
			$backup['posts'][ $id ] = array( 'title' => $p->post_title, 'meta' => array() );
		}
		foreach ( $changes as $k => $ov ) {
			if ( ! array_key_exists( $k, $backup['posts'][ $id ]['meta'] ) ) {
				$backup['posts'][ $id ]['meta'][ $k ] = metadata_exists( 'post', $p->ID, '_sk_' . $k ) ? $ov[0] : null;
			}
		}
		$save();
		foreach ( $changes as $k => $ov ) {
			update_post_meta( $p->ID, '_sk_' . $k, wp_slash( $ov[1] ) );
		}
		if ( $title ) {
			wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_title' => $title ) ) );
		}
		$n++;
	}
	foreach ( $trash as $p ) {
		$backup['trashed'][ (string) $p->ID ] = $p->post_status;
		$save();
		wp_trash_post( $p->ID );
		$n++;
	}
	// the Areas of Dispute list
	$hub  = skrine_wu_hub();
	$spec = skrine_wu2_data()['drList'];
	if ( $hub && $spec ) {
		$old  = (string) get_post_meta( $hub->ID, '_sk_dr_list', true );
		$rows = json_decode( $old, true );
		if ( is_array( $rows ) ) {
			$new = wp_json_encode( skrine_wu2_dr_rows( $rows, $spec ) );
			if ( $new !== wp_json_encode( $rows ) ) {
				if ( null === $backup['dr'] ) {
					$backup['dr'] = array( 'id' => $hub->ID, 'value' => $old );
					$save();
				}
				update_post_meta( $hub->ID, '_sk_dr_list', wp_slash( $new ) );
				$n++;
			}
		}
	}
	// old addresses → their new page
	if ( null === $backup['moved'] ) {
		$backup['moved'] = array( 'value' => get_option( SKRINE_MOVED, null ) );
		$save();
	}
	update_option( SKRINE_MOVED, skrine_wu2_moved_after() );
	skrine_bump_data();
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-writeups&done2=' . $n ) );
	exit;
} );

/* ---------- Put back ---------- */
add_action( 'admin_post_skrine_wu2_undo', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_wu2' ) ) {
		wp_die( 'Not allowed.' );
	}
	$backup = get_option( SKRINE_WU2_BACKUP );
	if ( is_array( $backup ) ) {
		foreach ( (array) $backup['created'] as $id ) {
			if ( get_post( (int) $id ) ) {
				wp_delete_post( (int) $id, true );
			}
		}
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
			if ( get_post_field( 'post_title', $id, 'raw' ) !== $b['title'] ) {
				wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $b['title'] ) ) );
			}
		}
		// removed pages come back as they were (WordPress would bring them back as drafts)
		$status = function ( $new, $id, $previous ) {
			return $previous ? $previous : $new;
		};
		add_filter( 'wp_untrash_post_status', $status, 10, 3 );
		foreach ( (array) $backup['trashed'] as $id => $was ) {
			if ( get_post( (int) $id ) ) {
				wp_untrash_post( (int) $id );
			}
		}
		remove_filter( 'wp_untrash_post_status', $status, 10 );
		if ( ! empty( $backup['dr'] ) && get_post( (int) $backup['dr']['id'] ) ) {
			update_post_meta( (int) $backup['dr']['id'], '_sk_dr_list', wp_slash( $backup['dr']['value'] ) );
		}
		if ( is_array( $backup['moved'] ) ) {
			if ( null === $backup['moved']['value'] ) {
				delete_option( SKRINE_MOVED );
			} else {
				update_option( SKRINE_MOVED, $backup['moved']['value'] );
			}
		}
		delete_option( SKRINE_WU2_BACKUP );
		skrine_bump_data();
	}
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-writeups&undone2=1' ) );
	exit;
} );

/* ---------- an old address of a page that was replaced: 301 to the new page ---------- */
add_action( 'template_redirect', function () {
	$moved = (array) get_option( SKRINE_MOVED, array() );
	if ( ! $moved || is_admin() ) {
		return;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( false === strpos( $uri, 'practice-area' ) ) {
		return;
	}
	foreach ( array( 'area', 'disputes' ) as $k ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- a page address, nothing is changed
		$v = isset( $_GET[ $k ] ) ? sanitize_title( wp_unslash( $_GET[ $k ] ) ) : '';
		if ( '' !== $v && isset( $moved[ $k . ':' . $v ] ) ) {
			list( $to_k, $to_v ) = array_pad( explode( ':', $moved[ $k . ':' . $v ], 2 ), 2, '' );
			$to = home_url( 'practice-area-v2.html?' . ( 'disputes' === $to_k ? 'disputes' : 'area' ) . '=' . rawurlencode( $to_v ) );
			if ( function_exists( 'skrine_pretty_url' ) ) {
				$to = skrine_pretty_url( $to );
			}
			wp_redirect( $to, 301, 'Skrine' );
			exit;
		}
	}
}, 1 );

/* ---------- its part of the screen (Skrine → Partners' write-ups) ---------- */
add_action( 'skrine_wu_after', function () {
	$names = array(
		'intro' => 'Overview', 'groups' => 'Our Work', 'contacts' => 'Key Contacts', 'matters' => 'Selected Matters',
		'quotes' => 'Accolades (quotes)', 'recognition' => 'Recognition', 'has_disputes' => 'Has a Disputes side',
		'kind' => 'Type', 'belongs_to' => 'Part of', 'insight_labels' => 'Insights: practice labels',
		'insight_topics' => 'Insights: topics', 'insights_add' => 'Insights: also show', 'insights_hide' => 'Insights: hide',
	);
	$label = function ( $k ) use ( $names ) {
		if ( 0 === strpos( $k, 'd_' ) && isset( $names[ substr( $k, 2 ) ] ) ) {
			return 'Disputes page: ' . $names[ substr( $k, 2 ) ];
		}
		return isset( $names[ $k ] ) ? $names[ $k ] : $k;
	};
	$show = function ( $k, $v ) {
		if ( 'has_disputes' === $k ) {
			return $v ? 'Ticked' : 'Not ticked';
		}
		if ( 'kind' === $k ) {
			$kinds = array( 'practice' => 'Advisory practice', 'disputes-only' => 'Disputes-only practice (Practice Areas and Dispute Resolution)', 'dispute-area' => 'Dispute topic (under Dispute Resolution only)' );
			return isset( $kinds[ $v ] ) ? $kinds[ $v ] : $v;
		}
		return '' === trim( $v ) ? '(empty: the section is hidden)' : $v;
	};
	$plan   = skrine_wu2_plan();
	$backup = get_option( SKRINE_WU2_BACKUP );
	$todo   = 0;
	foreach ( $plan as $row ) {
		$todo += in_array( $row[4], array( 'new', 'update', 'remove' ), true ) ? 1 : 0;
	}
	$hub     = skrine_wu_hub();
	$spec    = skrine_wu2_data()['drList'];
	$dr_old  = $hub ? json_decode( (string) get_post_meta( $hub->ID, '_sk_dr_list', true ), true ) : null;
	$dr_todo = is_array( $dr_old ) && $spec && wp_json_encode( skrine_wu2_dr_rows( $dr_old, $spec ) ) !== wp_json_encode( $dr_old );
	$moved_todo = skrine_wu2_moved_after() != (array) get_option( SKRINE_MOVED, array() );
	?>
	<hr style="margin:40px 0 24px">
	<h2 style="font-size:1.5em">Second batch: corrections for (1) Arbitration to (13) Insurance</h2>
	<?php if ( isset( $_GET['done2'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		<div class="notice notice-success inline"><p>Done: <?php echo (int) $_GET['done2']; // phpcs:ignore ?> change(s). Purge the cache (LiteSpeed Cache → Toolbox → Purge All) to see them on the site.</p></div>
	<?php elseif ( isset( $_GET['undone2'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		<div class="notice notice-success inline"><p>Put back: the second batch is undone. Purge the cache to see it on the site.</p></div>
	<?php endif; ?>
	<p style="max-width:780px">Only items (1) to (13) of the documents and the Dispute Resolution sub-practices; (14) Intellectual Property onwards and the sectors are not touched. The write-up follows the main document; quotes and Selected Matters follow "Practice areas quotes and selected matters" unless it says to use the main one. A practice area's disputes page shares its quotes and rankings. New pages are made, pages that are no longer used go to the Bin, and their old addresses open the new page. <strong>Put back</strong> undoes all of it.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:16px 0;display:inline-block">
		<?php wp_nonce_field( 'skrine_wu2' ); ?>
		<input type="hidden" name="action" value="skrine_wu2_apply">
		<?php if ( $todo || $dr_todo || $moved_todo ) : ?>
			<button class="button button-primary button-hero" onclick="return confirm('Apply the second batch to <?php echo (int) $todo; ?> page(s)? You can undo it with Put back.')">Apply the second batch (<?php echo (int) $todo; ?> page(s)<?php echo $dr_todo ? ' and the Areas of Dispute list' : ''; ?>)</button>
		<?php else : ?>
			<p><strong>Everything in the second batch is already in.</strong></p>
		<?php endif; ?>
	</form>
	<?php if ( is_array( $backup ) ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:16px 0 16px 12px;display:inline-block">
			<?php wp_nonce_field( 'skrine_wu2' ); ?>
			<input type="hidden" name="action" value="skrine_wu2_undo">
			<button class="button button-hero" onclick="return confirm('Undo the second batch? New pages are deleted, removed pages come back, and edits made to these boxes since <?php echo esc_attr( $backup['time'] ); ?> are lost.')">Put back the second batch</button>
			<span class="description">Applied <?php echo esc_html( $backup['time'] . ' by ' . $backup['user'] ); ?>.</span>
		</form>
	<?php endif; ?>
	<table class="widefat striped" style="max-width:1100px">
		<thead><tr><th style="width:28%">Page</th><th>What changes (click to see the wording)</th></tr></thead>
		<tbody>
		<?php foreach ( $plan as $row ) :
			list( $e, $p, $changes, $title, $state ) = $row; ?>
			<tr>
				<td><strong><?php echo esc_html( $e['label'] ); ?></strong><br>
					<span class="description"><?php echo esc_html( array( 'new' => 'New page', 'remove' => 'To be removed (to the Bin)', 'update' => 'Practice area', 'missing' => 'Not found', 'done' => 'Done' )[ $state ] ); ?></span>
					<?php if ( $p ) : ?> · <a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>">Edit</a><?php endif; ?></td>
				<td>
				<?php if ( 'remove' === $state ) : ?>
					<em>No longer used: goes to the Bin. Its address opens the page that replaces it.</em>
				<?php elseif ( 'missing' === $state ) : ?>
					<em>Page not found (address "<?php echo esc_html( $e['slug'] ); ?>"): skipped.</em>
				<?php elseif ( 'done' === $state ) : ?>
					<em><?php echo ! empty( $e['trash'] ) ? 'Removed.' : 'Nothing to change.'; ?></em>
				<?php else : ?>
					<?php if ( $title ) : ?><p>Title: <?php echo $p ? esc_html( html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) ) . ' → ' : ''; ?><strong><?php echo esc_html( $title ); ?></strong> <span class="description">("and" shows as "&amp;" on the site)</span></p><?php endif; ?>
					<?php foreach ( $changes as $k => $ov ) : ?>
						<details style="margin:2px 0"><summary><?php echo esc_html( $label( $k ) ); ?></summary>
							<div style="display:flex;gap:12px;margin:6px 0 10px">
								<?php if ( $p ) : ?><div style="flex:1"><div class="description">Now</div><pre style="white-space:pre-wrap;background:#f6f7f7;padding:8px;margin:0;max-height:260px;overflow:auto"><?php echo esc_html( $show( $k, $ov[0] ) ); ?></pre></div><?php endif; ?>
								<div style="flex:1"><div class="description">After</div><pre style="white-space:pre-wrap;background:#edfaef;padding:8px;margin:0;max-height:260px;overflow:auto"><?php echo esc_html( $show( $k, $ov[1] ) ); ?></pre></div>
							</div>
						</details>
					<?php endforeach; ?>
				<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
			<tr>
				<td><strong>Dispute Resolution: Areas of Dispute list</strong></td>
				<td>
				<?php if ( ! $dr_todo ) : ?>
					<em>Nothing to change.</em>
				<?php else : ?>
					<ul style="margin:0">
					<?php foreach ( (array) $spec['retarget'] as $from => $to ) : ?>
						<li><?php echo esc_html( $from ); ?> → opens <strong><?php echo esc_html( $to ); ?></strong><?php echo isset( $spec['relabel'][ $to ] ) ? ', shown as <strong>' . esc_html( $spec['relabel'][ $to ] ) . '</strong>' : ''; ?></li>
					<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				</td>
			</tr>
			<tr>
				<td><strong>Old addresses</strong></td>
				<td>
					<ul style="margin:0">
					<?php foreach ( (array) skrine_wu2_data()['moved'] as $from => $to ) : ?>
						<li><?php echo esc_html( $from ); ?> → <?php echo esc_html( $to ); ?></li>
					<?php endforeach; ?>
					</ul>
				</td>
			</tr>
		</tbody>
	</table>
	<?php
} );
