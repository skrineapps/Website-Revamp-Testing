<?php
/**
 * 2.48.0: the old China Desk's Chinese-language Legal Updates, and where they show.
 *
 *   1. The switch: Appearance → Customize → China Desk → Insights → "Chinese Legal Updates in the main lists".
 *      Yes (also when never saved, as before): they show everywhere, like any Legal Update. No: only on the China
 *      Desk; each still has its own page and the site search finds it. The pages read window.SKRINE_ZH_IN_LISTS
 *      (js/alerts.js, spotlight-options.js, capabilities-v2.js, profile.js, archive.js, alert-page.js).
 *   2. Legal Updates → Chinese alerts (old site): Import / Put back.
 *      Import: the Chinese-language Legal Updates in the theme's seed that are not in WordPress yet (23, from the old
 *      China Desk; the first fetch of the older alerts had skipped them) are added, ticked "Archive" as the other
 *      older alerts; their pictures go into the Media Library; nobody is emailed. The China Desk then lists every
 *      Chinese Legal Update by itself, plus the four Chinese COVID-19 articles of the Archive, and the switch is set
 *      to No. The settings as they were are kept first.
 *      Put back: the Legal Updates and pictures it added are deleted, and the China Desk settings are as before.
 *   3. Uploading this version changes nothing on the China Desk: if its Insights list was never saved in the
 *      Customizer (so it came from the theme), the list as it was is saved once (seed/china-desk-insights-before.json),
 *      because the theme's own list is now the new one.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- 1. the switch ---------- */
function skrine_zh_in_lists() {
	return 'no' !== skrine_get_mod( 'skrine_china_insights_main', '' );
}

add_action( 'wp_head', function () {
	echo '<script>window.SKRINE_ZH_IN_LISTS = ' . ( skrine_zh_in_lists() ? 'true' : 'false' ) . ';</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 1 );

/* ---------- 3. the China Desk list as it was, kept on upload ---------- */
add_action( 'init', function () {
	if ( get_option( 'skrine_china_keep_2_48' ) ) {
		return;
	}
	if ( null === get_theme_mod( 'skrine_china_insights', null ) ) {
		$file = get_template_directory() . '/seed/china-desk-insights-before.json';
		$list = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
		if ( is_array( $list ) && $list ) {
			set_theme_mod( 'skrine_china_insights', wp_json_encode( $list ) );
		}
	}
	update_option( 'skrine_china_keep_2_48', 1 );
} );

/* ---------- 2. Import / Put back ---------- */

// the Chinese-language Legal Updates the theme carries (current and archived)
function skrine_zh_seed_rows() {
	$rows = array();
	foreach ( array( 'alerts', 'alerts_archive' ) as $set ) {
		foreach ( skrine_seed( $set ) as $r ) {
			if ( isset( $r['title'] ) && preg_match( '/[\x{3400}-\x{9fff}]/u', (string) $r['title'] ) ) {
				$rows[] = $r;
			}
		}
	}
	return $rows;
}

// a Legal Update already in WordPress: imported with this key, or with the same title (published, draft or binned)
function skrine_zh_existing( $r ) {
	global $wpdb;
	$id = skrine_seeded_post( 'skrine_alert', 'skrine_alert:' . $r['key'] );
	if ( $id ) {
		return $id;
	}
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'skrine_alert' AND post_title = %s AND post_status IN ('publish','draft','pending','private','future','trash') LIMIT 1", $r['title'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

// 2.48.1: Chinese Legal Updates already in WordPress whose Authors box is empty, while the theme has their authors
// (from the Chinese credit lines: writers, then translators): [ post id => authors ]
function skrine_zh_authors_todo() {
	$todo = array();
	foreach ( skrine_zh_seed_rows() as $r ) {
		$names = isset( $r['meta']['authors'] ) ? trim( (string) $r['meta']['authors'] ) : '';
		if ( '' === $names ) {
			continue;
		}
		$id = skrine_zh_existing( $r );
		if ( $id && 'trash' !== get_post_status( $id ) && '' === trim( (string) get_post_meta( $id, '_sk_authors', true ) ) ) {
			$todo[ $id ] = $names;
		}
	}
	return $todo;
}

/* 2.48.2: numbered lists as on the old site. The first copy of the old alerts kept every list's text but not how it
   was numbered (a. b. c., the number it started at, indented sub-lists), so all showed 1. 2. 3. The theme's text of the
   Chinese alerts and the Chinese COVID-19 articles has them again (start="…", value="…", sk-la / sk-ind-1 classes, as
   List settings writes them). Only list tags change: a tag still plain (<ol> or <li>) in WordPress takes the theme's
   one, and only when the article has exactly the same lists as the theme's text (an article whose lists were edited
   is left alone). */
function skrine_zh_list_fix( $content, $theme ) {
	$re = '/<(ol|li)\b[^>]*>/i';
	if ( ! preg_match_all( $re, (string) $content, $have, PREG_OFFSET_CAPTURE ) || ! preg_match_all( $re, (string) $theme, $want ) ) {
		return null;
	}
	if ( count( $have[0] ) !== count( $want[0] ) ) {
		return null;
	}
	$out = (string) $content;
	$n   = 0;
	for ( $i = count( $have[0] ) - 1; $i >= 0; $i-- ) {
		$tag = $have[0][ $i ][0];
		$new = $want[0][ $i ];
		if ( strtolower( $have[1][ $i ][0] ) !== strtolower( $want[1][ $i ] ) ) {
			return null; // the lists differ: left alone
		}
		if ( preg_match( '/^<(ol|li)>$/i', $tag ) && $tag !== $new ) {
			$out = substr_replace( $out, $new, $have[0][ $i ][1], strlen( $tag ) );
			$n++;
		}
	}
	return $n ? $out : null;
}

// [ post id => fixed text ] for the Chinese Legal Updates and Chinese Archive articles whose lists can be fixed
function skrine_zh_lists_todo() {
	$rows = array();
	foreach ( skrine_zh_seed_rows() as $r ) {
		$rows[] = array( skrine_zh_existing( $r ), $r );
	}
	foreach ( skrine_seed( 'archive' ) as $r ) {
		if ( isset( $r['title'], $r['key'] ) && preg_match( '/[\x{3400}-\x{9fff}]/u', (string) $r['title'] ) ) {
			$rows[] = array( skrine_seeded_post( 'skrine_archive', 'skrine_archive:' . $r['key'] ), $r );
		}
	}
	$todo = array();
	foreach ( $rows as $row ) {
		list( $id, $r ) = $row;
		if ( ! $id || empty( $r['body'] ) || 'trash' === get_post_status( $id ) || ! preg_match( '/<(ol|li)\s[^>]*(start|value|class)=/i', $r['body'] ) ) {
			continue;
		}
		$fixed = skrine_zh_list_fix( get_post_field( 'post_content', $id, 'raw' ), $r['body'] );
		if ( null !== $fixed ) {
			$todo[ $id ] = $fixed;
		}
	}
	return $todo;
}

function skrine_zh_state() {
	return (array) get_option( 'skrine_zh_import', array() );
}

// the China Desk entries kept by hand after the import: the Chinese COVID-19 articles of the Archive (not Legal Updates)
function skrine_zh_desk_extras() {
	$d = skrine_china_defaults();
	return array_values( array_filter( isset( $d['insights'] ) ? (array) $d['insights'] : array(), function ( $r ) {
		return is_array( $r ) && isset( $r['link'] ) && 0 === strpos( (string) $r['link'], 'archive-article.html' );
	} ) );
}

add_action( 'admin_post_skrine_zh_import', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_zh' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$state = skrine_zh_state();
	// the settings as they were (only the first time, so a second Import does not overwrite them)
	if ( ! isset( $state['before'] ) ) {
		$state['before'] = array(
			'mode' => get_theme_mod( 'skrine_china_insights_mode', null ),
			'list' => get_theme_mod( 'skrine_china_insights', null ),
			'main' => get_theme_mod( 'skrine_china_insights_main', null ),
		);
	}
	$state += array( 'posts' => array(), 'media' => array() );
	$added = 0;
	foreach ( skrine_zh_seed_rows() as $r ) {
		if ( skrine_zh_existing( $r ) ) {
			continue;
		}
		// its pictures (images/… in the theme) into the Media Library first, so the text points at them
		if ( ! empty( $r['body'] ) && preg_match_all( '#(?<![\w./-])images/[^"\'\s)&<>?]+#', $r['body'], $pics ) ) {
			foreach ( array_unique( $pics[0] ) as $pic ) {
				$rel = rawurldecode( $pic );
				$map = skrine_media_map();
				$had = isset( $map[ $rel ] ) && get_post( $map[ $rel ] );
				$aid = skrine_media_id( $rel );
				if ( $aid && ! $had ) {
					$state['media'][ $rel ] = $aid;
				}
			}
		}
		// (no "email to subscribers": the import never sets it, so nothing is sent)
		skrine_import_item( 'skrine_alert', $r );
		$id = skrine_seeded_post( 'skrine_alert', 'skrine_alert:' . $r['key'] );
		if ( $id ) {
			$state['posts'][] = $id;
			update_post_meta( $id, '_skrine_zh_import', 1 );
			$added++;
		}
	}
	// 2.48.1: authors for the Chinese Legal Updates already here (or imported before 2.48.1) with an empty Authors box;
	// a box someone has filled is left alone. Put back empties only the boxes filled here, if still unchanged.
	$state += array( 'authors' => array() );
	foreach ( skrine_zh_authors_todo() as $id => $names ) {
		update_post_meta( $id, '_sk_authors', wp_slash( $names ) );
		$state['authors'][ $id ] = $names;
	}
	// 2.48.2: numbered lists as on the old site (only list tags; text before and after kept for Put back)
	$state += array( 'lists' => array() );
	foreach ( skrine_zh_lists_todo() as $id => $fixed ) {
		$before = get_post_field( 'post_content', $id, 'raw' );
		wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $fixed ) ) );
		$after = get_post_field( 'post_content', $id, 'raw' );
		if ( ! isset( $state['lists'][ $id ] ) ) {
			$state['lists'][ $id ] = array( 'before' => $before, 'after' => $after );
		} else {
			$state['lists'][ $id ]['after'] = $after; // fixed again: Put back still returns the first text
		}
	}
	// the China Desk: every Chinese Legal Update by itself + the Archive's Chinese COVID-19 articles; China Desk only
	// set_theme_mod( 'skrine_china_insights_mode', 'both' );
	// set_theme_mod( 'skrine_china_insights', wp_json_encode( skrine_zh_desk_extras() ) );
	// set_theme_mod( 'skrine_china_insights_main', 'no' );
	// 2.48.1: only the first time, so "Import again" (e.g. for the authors) keeps the switch and list as they are now
	if ( empty( $state['done'] ) ) {
		set_theme_mod( 'skrine_china_insights_mode', 'both' );
		set_theme_mod( 'skrine_china_insights', wp_json_encode( skrine_zh_desk_extras() ) );
		set_theme_mod( 'skrine_china_insights_main', 'no' );
	}
	$state['done'] = time();
	update_option( 'skrine_zh_import', $state, false );
	skrine_bump_data();
	wp_safe_redirect( admin_url( 'edit.php?post_type=skrine_alert&page=skrine-zh-alerts&imported=' . $added . '&authors=' . count( $state['authors'] ) . '&lists=' . count( $state['lists'] ) ) );
	exit;
} );

add_action( 'admin_post_skrine_zh_undo', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'skrine_zh' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$state = skrine_zh_state();
	$gone  = 0;
	foreach ( isset( $state['posts'] ) ? (array) $state['posts'] : array() as $id ) {
		if ( get_post( $id ) && 'skrine_alert' === get_post_type( $id ) && get_post_meta( $id, '_skrine_zh_import', true ) ) {
			wp_delete_post( (int) $id, true );
			$gone++;
		}
	}
	// 2.48.1: the Authors boxes Import filled on Legal Updates that were already here, back to empty (if unchanged since)
	foreach ( isset( $state['authors'] ) ? (array) $state['authors'] : array() as $id => $names ) {
		if ( get_post( $id ) && (string) get_post_meta( $id, '_sk_authors', true ) === (string) $names ) {
			delete_post_meta( (int) $id, '_sk_authors' );
		}
	}
	// 2.48.2: the numbered lists back as they were before Import (only if the article is unchanged since)
	foreach ( isset( $state['lists'] ) ? (array) $state['lists'] : array() as $id => $t ) {
		if ( get_post( $id ) && get_post_field( 'post_content', $id, 'raw' ) === $t['after'] ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_content' => wp_slash( $t['before'] ) ) );
		}
	}
	$map = skrine_media_map();
	foreach ( isset( $state['media'] ) ? (array) $state['media'] : array() as $rel => $aid ) {
		wp_delete_attachment( (int) $aid, true );
		unset( $map[ $rel ] );
	}
	update_option( 'skrine_media_map', $map, false );
	if ( isset( $state['before'] ) ) {
		foreach ( array( 'mode' => 'skrine_china_insights_mode', 'list' => 'skrine_china_insights', 'main' => 'skrine_china_insights_main' ) as $k => $mod ) {
			if ( null === $state['before'][ $k ] ) {
				remove_theme_mod( $mod );
			} else {
				set_theme_mod( $mod, $state['before'][ $k ] );
			}
		}
	}
	delete_option( 'skrine_zh_import' );
	skrine_bump_data();
	wp_safe_redirect( admin_url( 'edit.php?post_type=skrine_alert&page=skrine-zh-alerts&undone=' . $gone ) );
	exit;
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=skrine_alert', 'Chinese alerts (old site)', 'Chinese alerts (old site)', 'manage_options', 'skrine-zh-alerts', 'skrine_zh_page' );
}, 30 );

function skrine_zh_page() {
	$state   = skrine_zh_state();
	$rows    = skrine_zh_seed_rows();
	$missing = array();
	foreach ( $rows as $r ) {
		if ( ! skrine_zh_existing( $r ) ) {
			$missing[] = $r;
		}
	}
	$done = ! empty( $state['done'] );
	$todo = skrine_zh_authors_todo();
	$lists = skrine_zh_lists_todo();
	?>
	<div class="wrap">
		<h1>Chinese alerts from the old website</h1>
		<?php if ( isset( $_GET['imported'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p>Imported: <?php echo (int) $_GET['imported']; // phpcs:ignore WordPress.Security.NonceVerification ?> Legal Update(s)<?php echo isset( $_GET['authors'] ) ? '; authors filled in on ' . (int) $_GET['authors'] . ' in all' : ''; ?><?php echo isset( $_GET['lists'] ) ? '; numbered lists as on the old site in ' . (int) $_GET['lists'] . ' article(s)' : ''; // phpcs:ignore WordPress.Security.NonceVerification ?>. The China Desk lists every Chinese Legal Update. Purge the cache (LiteSpeed Cache → Purge All) to see it on the site.</p></div>
		<?php elseif ( isset( $_GET['undone'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p>Put back: <?php echo (int) $_GET['undone']; // phpcs:ignore WordPress.Security.NonceVerification ?> Legal Update(s) removed and the China Desk settings are as they were. Purge the cache (LiteSpeed Cache → Purge All) to see it on the site.</p></div>
		<?php endif; ?>
		<p style="max-width:780px">The old China Desk listed Chinese-language alerts that were never brought into this website. <strong>Import</strong> adds them as Legal Updates (dated as on the old site, kept in the Archive like the other older alerts, with their pictures in the Media Library). <strong>Nobody is emailed.</strong> The China Desk then lists every Chinese Legal Update with a link to its own page, and they are shown <strong>only on the China Desk</strong>.</p>
		<p style="max-width:780px">To show them in the main lists too (Legal Updates page, home page, Archive …): <a href="<?php echo esc_url( function_exists( 'skrine_china_customize_link' ) ? skrine_china_customize_link() : admin_url( 'customize.php' ) ); ?>">Appearance → Customize → China Desk → Insights</a> → "Chinese Legal Updates in the main lists" → Yes.</p>
		<table class="widefat striped" style="max-width:780px;margin:16px 0">
			<tbody>
				<tr><td>Chinese Legal Updates the theme carries</td><td><strong><?php echo (int) count( $rows ); ?></strong></td></tr>
				<tr><td>… not in WordPress yet</td><td><strong><?php echo (int) count( $missing ); ?></strong></td></tr>
				<tr><td>… already here, with the Authors box empty (Import fills it in)</td><td><strong><?php echo (int) count( $todo ); ?></strong></td></tr>
				<tr><td>… with numbered lists to show as on the old site (a. b. c., starting numbers, indents; Import fixes them)</td><td><strong><?php echo (int) count( $lists ); ?></strong></td></tr>
				<tr><td>Added by Import (removed by Put back)</td><td><strong><?php echo (int) count( isset( $state['posts'] ) ? (array) $state['posts'] : array() ); ?></strong></td></tr>
				<tr><td>Chinese Legal Updates in the main lists</td><td><strong><?php echo skrine_zh_in_lists() ? 'Yes' : 'No (China Desk only)'; ?></strong></td></tr>
			</tbody>
		</table>
		<?php if ( $missing ) : ?>
			<details style="max-width:780px;margin-bottom:16px"><summary>The <?php echo (int) count( $missing ); ?> to import</summary>
				<ul style="list-style:disc;padding-left:20px">
					<?php foreach ( $missing as $r ) : ?>
						<li lang="zh"><?php echo esc_html( $r['date'] . '  ' . $r['title'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			</details>
		<?php endif; ?>
		<div style="display:flex;gap:10px;flex-wrap:wrap">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'skrine_zh' ); ?>
				<input type="hidden" name="action" value="skrine_zh_import">
				<button class="button button-primary" <?php disabled( ! $missing && ! $todo && ! $lists && $done ); ?>><?php echo $done ? 'Import again' : 'Import'; ?></button>
			</form>
			<?php if ( $done ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Remove the Legal Updates added by Import (and any changes made to them since), and put the China Desk settings back as they were?');">
					<?php wp_nonce_field( 'skrine_zh' ); ?>
					<input type="hidden" name="action" value="skrine_zh_undo">
					<button class="button">Put back</button>
				</form>
			<?php endif; ?>
		</div>
		<p class="description" style="max-width:780px;margin-top:12px">Take a backup first (Hostinger → Backups). Put back removes exactly what Import added, including any edits made to those Legal Updates since.</p>
	</div>
	<?php
}
