<?php
/**
 * Skrine → Partners' write-ups, third batch (2.37.4)
 *
 * The disputes pages of (14) Intellectual Property onwards and of the sectors, made to work the same way as
 * items (1)–(13): a disputes page shares its practice area's / sector's rankings (Recognition), and its quotes
 * follow "Practice areas quotes and selected matters"; where that says "From main practice area", the main
 * document: the Disputes part's own quotes if it gives any (Real Estate, Tax: unchanged), else the practice
 * area's own quotes (Intellectual Property, Oil, Gas & Energy, TMT). Aviation's disputes page loses the general
 * Dispute Resolution quotes (the document: none yet).
 * (2.37.6) Consumer Products and Industrials & Manufacturing: the document gives one contact list (not split into
 * Advisory and Disputes), so their Disputes box shows the same people; Consumer Products' disputes page also gets the
 * sector's quote. Added to this batch: the screen offers Apply again for these two pages only.
 * (2.40.9) New write-ups added to this batch: Intellectual Property's Overview, Intellectual Property Disputes' Overview and
 * its "IP Litigation and Enforcement" list (the other groups unchanged), and TMT Disputes' Overview.
 * Data: seed/partner-writeups-3.json. Only boxes change (no pages are made or removed). "Put back" restores them.
 * Shown on the same screen as the first two batches (inc/partner-writeups.php), after the second.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SKRINE_WU3_BACKUP', 'skrine_wu3_backup' );

function skrine_wu3_data() {
	$d = skrine_seed( 'partner-writeups-3' );
	return is_array( $d ) && ! empty( $d['entries'] ) ? $d : array( 'entries' => array() );
}

/* what would change, one row per entry: [ entry, post|null, [key => [old, new]], 'update' | 'missing' | 'done' ] */
function skrine_wu3_plan() {
	$out = array();
	foreach ( skrine_wu3_data()['entries'] as $e ) {
		$p = skrine_wu2_post( $e['type'], $e['slug'] );
		if ( ! $p ) {
			$out[] = array( $e, null, array(), 'missing' );
			continue;
		}
		$changes = array();
		foreach ( (array) $e['set'] as $k => $v ) {
			if ( ! skrine_wu_allowed( $e['type'], $k ) ) {
				continue;
			}
			$old = (string) get_post_meta( $p->ID, '_sk_' . $k, true );
			if ( ! skrine_wu_same( $old, $v ) ) {
				$changes[ $k ] = array( $old, (string) $v );
			}
		}
		$out[] = array( $e, $p, $changes, $changes ? 'update' : 'done' );
	}
	return $out;
}

/* ---------- Apply ---------- */
add_action( 'admin_post_skrine_wu3_apply', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_wu3' ) ) {
		wp_die( 'Not allowed.' );
	}
	$backup = get_option( SKRINE_WU3_BACKUP );
	if ( ! is_array( $backup ) ) {
		$backup = array( 'time' => current_time( 'mysql' ), 'user' => wp_get_current_user()->display_name, 'posts' => array() );
	}
	$n = 0;
	foreach ( skrine_wu3_plan() as $row ) {
		list( $e, $p, $changes, $state ) = $row;
		if ( 'update' !== $state ) {
			continue;
		}
		$id = (string) $p->ID;
		if ( ! isset( $backup['posts'][ $id ] ) ) {
			$backup['posts'][ $id ] = array( 'meta' => array() );
		}
		foreach ( $changes as $k => $ov ) {
			if ( ! array_key_exists( $k, $backup['posts'][ $id ]['meta'] ) ) {
				$backup['posts'][ $id ]['meta'][ $k ] = metadata_exists( 'post', $p->ID, '_sk_' . $k ) ? $ov[0] : null;
			}
		}
		update_option( SKRINE_WU3_BACKUP, $backup, false );   // saved before anything changes
		foreach ( $changes as $k => $ov ) {
			update_post_meta( $p->ID, '_sk_' . $k, wp_slash( $ov[1] ) );
		}
		$n++;
	}
	skrine_bump_data();
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-writeups&done3=' . $n ) );
	exit;
} );

/* ---------- Put back ---------- */
add_action( 'admin_post_skrine_wu3_undo', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_wu3' ) ) {
		wp_die( 'Not allowed.' );
	}
	$backup = get_option( SKRINE_WU3_BACKUP );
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
		}
		delete_option( SKRINE_WU3_BACKUP );
		skrine_bump_data();
	}
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-writeups&undone3=1' ) );
	exit;
} );

/* ---------- its part of the screen (Skrine → Partners' write-ups), after the second batch ---------- */
add_action( 'skrine_wu_after', function () {
	// $names = array( 'd_quotes' => 'Disputes page: Accolades (quotes)', 'd_recognition' => 'Disputes page: Recognition' );
	// $names = array( 'd_quotes' => 'Disputes page: Accolades (quotes)', 'd_recognition' => 'Disputes page: Recognition', 'd_contacts' => 'Disputes: Key Contacts' );   // (2.37.6) contacts too
	// (2.40.9) new write-ups: the overviews and the disputes page's Our Work too
	$names = array( 'd_quotes' => 'Disputes page: Accolades (quotes)', 'd_recognition' => 'Disputes page: Recognition', 'd_contacts' => 'Disputes: Key Contacts',
		'intro' => 'Practice area page: Overview', 'd_intro' => 'Disputes page: Overview', 'd_groups' => 'Disputes page: Our Work' );
	$plan   = skrine_wu3_plan();
	$backup = get_option( SKRINE_WU3_BACKUP );
	$todo   = 0;
	foreach ( $plan as $row ) {
		$todo += 'update' === $row[3] ? 1 : 0;
	}
	?>
	<hr style="margin:40px 0 24px">
	<h2 style="font-size:1.5em">Third batch: disputes pages from (14) Intellectual Property onwards, and sectors</h2>
	<?php if ( isset( $_GET['done3'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		<div class="notice notice-success inline"><p>Done: <?php echo (int) $_GET['done3']; // phpcs:ignore ?> page(s) changed. Purge the cache (LiteSpeed Cache → Toolbox → Purge All) to see them on the site.</p></div>
	<?php elseif ( isset( $_GET['undone3'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		<div class="notice notice-success inline"><p>Put back: the third batch is undone. Purge the cache to see it on the site.</p></div>
	<?php endif; ?>
	<p style="max-width:780px">The same way as items (1) to (13): a disputes page shares its practice area's (or sector's) Recognition. Its quotes follow "Practice areas quotes and selected matters"; where that says "From main practice area", the main document: the Disputes part's own quotes if it has any (Real Estate and Tax keep theirs), otherwise the practice area's quotes. Aviation's disputes page loses the general Dispute Resolution quotes (the document has none for Aviation yet). Consumer Products and Industrials &amp; Manufacturing: the document gives one contact list, so the Disputes box shows the same people (and Consumer Products' disputes page gets the sector's quote). New write-ups: Intellectual Property (Overview), Intellectual Property Disputes (Overview and the IP Litigation and Enforcement list) and TMT Disputes (Overview). Only these boxes change; <strong>Put back</strong> restores them.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:16px 0;display:inline-block">
		<?php wp_nonce_field( 'skrine_wu3' ); ?>
		<input type="hidden" name="action" value="skrine_wu3_apply">
		<?php if ( $todo ) : ?>
			<button class="button button-primary button-hero" onclick="return confirm('Apply the third batch to <?php echo (int) $todo; ?> page(s)? You can undo it with Put back.')">Apply the third batch (<?php echo (int) $todo; ?> page(s))</button>
		<?php else : ?>
			<p><strong>Everything in the third batch is already in.</strong></p>
		<?php endif; ?>
	</form>
	<?php if ( is_array( $backup ) ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:16px 0 16px 12px;display:inline-block">
			<?php wp_nonce_field( 'skrine_wu3' ); ?>
			<input type="hidden" name="action" value="skrine_wu3_undo">
			<button class="button button-hero" onclick="return confirm('Undo the third batch? Edits made to these boxes since <?php echo esc_attr( $backup['time'] ); ?> are lost.')">Put back the third batch</button>
			<span class="description">Applied <?php echo esc_html( $backup['time'] . ' by ' . $backup['user'] ); ?>.</span>
		</form>
	<?php endif; ?>
	<table class="widefat striped" style="max-width:1100px">
		<thead><tr><th style="width:28%">Page</th><th>What changes (click to see the wording)</th></tr></thead>
		<tbody>
		<?php foreach ( $plan as $row ) :
			list( $e, $p, $changes, $state ) = $row; ?>
			<tr>
				<td><strong><?php echo esc_html( $e['label'] ); ?></strong><br>
					<span class="description"><?php echo esc_html( array( 'update' => 'Disputes page', 'missing' => 'Not found', 'done' => 'Done' )[ $state ] ); ?></span>
					<?php if ( $p ) : ?> · <a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>">Edit</a><?php endif; ?></td>
				<td>
				<?php if ( 'missing' === $state ) : ?>
					<em>Page not found (address "<?php echo esc_html( $e['slug'] ); ?>"): skipped.</em>
				<?php elseif ( 'done' === $state ) : ?>
					<em>Nothing to change.</em>
				<?php else : ?>
					<?php foreach ( $changes as $k => $ov ) : ?>
						<details style="margin:2px 0"><summary><?php echo esc_html( isset( $names[ $k ] ) ? $names[ $k ] : $k ); ?></summary>
							<div style="display:flex;gap:12px;margin:6px 0 10px">
								<div style="flex:1"><div class="description">Now</div><pre style="white-space:pre-wrap;background:#f6f7f7;padding:8px;margin:0;max-height:260px;overflow:auto"><?php echo esc_html( '' === trim( $ov[0] ) ? '(empty: the section is hidden)' : $ov[0] ); ?></pre></div>
								<div style="flex:1"><div class="description">After</div><pre style="white-space:pre-wrap;background:#edfaef;padding:8px;margin:0;max-height:260px;overflow:auto"><?php echo esc_html( '' === trim( $ov[1] ) ? '(empty: the section is hidden)' : $ov[1] ); ?></pre></div>
							</div>
						</details>
					<?php endforeach; ?>
				<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}, 20 );
