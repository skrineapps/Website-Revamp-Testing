<?php
/**
 * Redirects from the old skrine.com addresses, and the Skrine → Settings page.
 *
 * Old addresses get a permanent (301) redirect, so search rankings and saved links carry over:
 *   1. Alerts, news stories, people, job openings, practice areas and sectors are matched to their
 *      new page automatically (old: /insights/alerts/may-2020/stamp-duty-exemption-on-qualifying-res).
 *   2. Everything else follows the list in Skrine → Settings ("old address → new page").
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_default_redirects() {
	return implode( "\n", array(
		'# One rule per line: old address → new page. A * at the end matches everything that starts that way.',
		'# The first rule that matches is used, so put specific rules above general ones.',
		'# Alerts, news stories, people, job openings, practice areas and sectors are matched automatically before these rules.',
		'/profile/our-story → our-story.html',
		'/profile/our-values → our-story.html',
		'/profile/global-network* → /#network',
		// '/profile/award* → /#awards',
		'/profile/award* → awards.html',
		'/profile* → our-story.html',
		'/experience/practice-areas* → capabilities.html',
		'/experience/industries* → sectors.html',
		'/experience/regional-desks* → /#network',
		'/experience* → capabilities.html',
		'/one-stop-centre* → capabilities.html',
		'/people* → people.html',
		'/news-events/upcoming → news-events.html#upcoming',
		'/news-events* → news-events.html',
		'/insights/publications* → publications.html',
		'/insights* → alerts.html',
		'/legal-insights → alerts.html',
		'/subscribe → alerts.html',
		'/more/career* → careers.html#join',
		'/more/life-at-skrine/skrine-dragons → skrine-dragons.html',
		'/more/life-at-skrine/socials-and-sports → sports-social.html',
		'/more/life-at-skrine/professional-development → professional-development.html',
		'/more/life-at-skrine/skrine-awards → skrine-awards.html',
		'/more/life-at-skrine* → careers.html#life',
		'/more/social-responsibility* → social-responsibility.html',
		'/more/contact → contact.html',
		'/more* → careers.html',
		'/search* → search.html',
		'/sitemap → /',
	) );
}

/* "old → new" lines → [ [ path, is_prefix, target ] ] */
function skrine_redirect_rules() {
	$rules = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) get_option( 'skrine_redirects', skrine_default_redirects() ) ) as $line ) {
		$line = trim( $line );
		if ( $line === '' || $line[0] === '#' ) {
			continue;
		}
		if ( ! preg_match( '/^(\S+)\s*(?:→|->|=>|\s)\s*(\S+)$/u', $line, $m ) ) {
			continue;
		}
		$from   = strtolower( rawurldecode( preg_replace( '#^https?://[^/]+#i', '', $m[1] ) ) );
		$prefix = substr( $from, -1 ) === '*';
		$from   = trim( rtrim( $from, '*' ), '/' );
		$rules[] = array( $from, $prefix, $m[2] );
	}
	return $rules;
}

function skrine_redirect_target( $to ) {
	if ( preg_match( '#^https?://#i', $to ) ) {
		return $to;
	}
	return home_url( '/' . ltrim( $to, '/' ) );
}

/* the closest item for an old address's last part (old addresses were cut at 50 characters) */
function skrine_match_slug( $old, $map ) {
	if ( isset( $map[ $old ] ) ) {
		return $map[ $old ];
	}
	foreach ( $map as $slug => $id ) {
		if ( strlen( $old ) >= 12 && ( strpos( $slug, $old ) === 0 || strpos( $old, $slug ) === 0 ) ) {
			return $id;
		}
	}
	// 2.48.0: then with the punctuation and dashes left out. The old site dropped some punctuation from an address and
	// kept other marks ("从授权到挑战应对…", "…申请人，其…减免。"), where this site puts a dash ("从授权到挑战-应对…"), so the
	// Chinese-language alerts' old addresses never matched (an English one with "malaysia-s" / "malaysias" neither)
	$loose = function ( $s ) {
		return preg_replace( '/[^a-z0-9\x{3400}-\x{9fff}]+/u', '', strtolower( (string) $s ) );
	};
	$o = $loose( $old );
	if ( strlen( $o ) >= 12 ) {
		foreach ( $map as $slug => $id ) {
			$k = $loose( $slug );
			if ( $k === $o || ( strlen( $k ) >= 12 && ( strpos( $k, $o ) === 0 || strpos( $o, $k ) === 0 ) ) ) {
				return $id;
			}
		}
	}
	return 0;
}

function skrine_smart_redirect( $path ) {
	$seg = explode( '/', $path );
	$n   = count( $seg );
	$a   = $seg[0];
	$b   = isset( $seg[1] ) ? $seg[1] : '';
	$id  = 0;

	if ( $a === 'insights' && in_array( $b, array( 'alerts', 'covid-19-updates' ), true ) && $n >= 3 && skrine_type_ready( 'skrine_alert' ) ) {
		$id = skrine_match_slug( end( $seg ), skrine_item_map( 'skrine_alert' ) );
	} elseif ( $a === 'news-events' && $b === 'data' && $n >= 3 && skrine_type_ready( 'skrine_news' ) ) {
		$id = skrine_match_slug( end( $seg ), skrine_item_map( 'skrine_news' ) );
	} elseif ( $a === 'more' && $b === 'career' && $n === 4 && skrine_type_ready( 'skrine_job' ) ) {
		$id = skrine_match_slug( $seg[3], skrine_item_map( 'skrine_job' ) );
	} elseif ( $a === 'people' && $n === 3 && skrine_type_ready( 'skrine_person' ) ) {
		// old: /people/partners/tee-wei-herng-calvin; match on the words of the name in any order
		$words = array_filter( explode( '-', $seg[2] ) );
		foreach ( skrine_query( 'skrine_person' ) as $p ) {
			$name = array_filter( explode( '-', skrine_person_slug( $p->post_title ) ) );
			if ( $name && ( ! array_diff( $name, $words ) || ! array_diff( $words, $name ) ) ) {
				$id = $p->ID;
				break;
			}
		}
	} elseif ( $a === 'profile' && $b === 'award' && $n >= 3 && skrine_type_ready( 'skrine_award' ) ) {
		// 2.28.0: a directory, or one of its honours (inc/awards.php)
		$to = skrine_award_old_url( $seg );
		if ( $to ) {
			return $to;
		}
	} elseif ( $a === 'experience' && $b === 'practice-areas' && $n >= 3 && in_array( $seg[2], skrine_practice_slugs(), true ) ) {
		return home_url( 'practice-area.html?area=' . rawurlencode( $seg[2] ) );
	} elseif ( $a === 'experience' && $b === 'industries' && $n >= 3 && in_array( $seg[2], skrine_sector_slugs(), true ) ) {
		return home_url( 'sector.html?sector=' . rawurlencode( $seg[2] ) );
	}
	return $id ? get_permalink( $id ) : '';
}

add_action( 'template_redirect', function () {
	// a clean address of the new site (inc/pretty-urls.php), e.g. /insights/alerts: not an old one
	if ( ! empty( $GLOBALS['skrine_pretty_hit'] ) ) {
		return;
	}
	$path = rawurldecode( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home && strpos( $path, $home ) === 0 ) {
		$path = substr( $path, strlen( $home ) );
	}
	$path = strtolower( trim( $path, '/' ) );
	// the new site's own addresses are left alone
	if ( $path === '' || preg_match( '#\.(html?|php|xml|xsl|txt|js|css|json|ico|png|jpe?g|gif|webp|svg|pdf)$#', $path ) || preg_match( '#^(wp-|skrine-data/|feed|comments)#', $path ) ) {
		return;
	}
	$to = skrine_smart_redirect( $path );
	if ( ! $to ) {
		foreach ( skrine_redirect_rules() as $r ) {
			if ( $r[0] === $path || ( $r[1] && ( $r[0] === '' || strpos( $path, $r[0] ) === 0 ) ) ) {
				$to = skrine_redirect_target( $r[2] );
				break;
			}
		}
	}
	if ( $to ) {
		// straight to the clean address (not via "x.html" and a second redirect)
		if ( function_exists( 'skrine_pretty_url' ) ) {
			$to = skrine_pretty_url( $to );
		}
		wp_redirect( $to, 301, 'Skrine' ); // phpcs:ignore WordPress.Security.SafeRedirect -- targets are set by admins in Skrine → Settings
		exit;
	}
}, 0 );

/* ---------- Skrine → Settings ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Skrine settings', 'Settings', 'manage_options', 'skrine-settings', 'skrine_settings_page' );
}, 20 );

add_action( 'admin_init', function () {
	// (job applications, form emails and sending: Skrine → Email & forms, inc/mail-settings.php)
	register_setting( 'skrine_settings', 'skrine_redirects', array(
		'type'              => 'string',
		'default'           => skrine_default_redirects(),
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
} );

function skrine_settings_page() {
	?>
	<div class="wrap">
		<h1>Skrine settings</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'skrine_settings' ); ?>
			<p>Where form emails and job applications go, and how the website sends email: <a href="<?php echo esc_url( admin_url( 'admin.php?page=skrine-email' ) ); ?>">Skrine → Email &amp; forms</a>.</p>

			<h2>Redirects from the old website</h2>
			<p>Old skrine.com addresses are sent to the matching new page with a permanent redirect, so search rankings and saved links carry over.
				Alerts, news stories, people, job openings, practice areas and sectors are matched automatically; everything else follows these rules.</p>
			<textarea name="skrine_redirects" class="large-text code" rows="22"><?php echo esc_textarea( get_option( 'skrine_redirects', skrine_default_redirects() ) ); ?></textarea>
			<p class="description">Example: <code>/more/contact → contact.html</code>. Old pages with no rule and no match show the "not found" page.</p>
			<?php do_action( 'skrine_settings_fields' ); // more settings (e.g. AI crawlers, inc/aeo.php) ?>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/* ---------- 2.47.0: the one-time setup tools, hidden from the menu ----------
   Skrine → Import, Skrine → Partners' write-ups, Skrine → Legal Update tags and Legal Updates → New pictures
   brought the content into the new website once. They are taken off the menu so nobody clicks them (or their
   "Put back") by accident; their code stays. Skrine → Settings → "Show the one-time setup tools" brings them back.
   (Removing Skrine → Import also makes the "Skrine" menu open its next page instead.) */
function skrine_setup_tools_shown() {
	return '1' === (string) get_option( 'skrine_show_setup_tools', '' );
}
add_action( 'admin_menu', function () {
	if ( skrine_setup_tools_shown() ) {
		return;
	}
	remove_submenu_page( 'skrine', 'skrine' );                // Import
	remove_submenu_page( 'skrine', 'skrine-writeups' );       // Partners' write-ups
	remove_submenu_page( 'skrine', 'skrine-update-tags' );    // Legal Update tags
	remove_submenu_page( 'edit.php?post_type=skrine_alert', 'skrine-new-pictures' ); // New pictures
}, 999 );
add_action( 'admin_init', function () {
	register_setting( 'skrine_settings', 'skrine_show_setup_tools', array(
		'type'              => 'string',
		'default'           => '',
		'sanitize_callback' => function ( $v ) {
			return $v ? '1' : '';
		},
	) );
} );
add_action( 'skrine_settings_fields', function () {
	?>
	<h2>One-time setup tools</h2>
	<p>Import, Partners' write-ups, Legal Update tags and New pictures were used once to bring the content into the new website.
		They are hidden from the menu so they are not run (or "Put back") by accident, which could undo edits made since.</p>
	<p><label><input type="checkbox" name="skrine_show_setup_tools" value="1" <?php checked( skrine_setup_tools_shown() ); ?>>
		Show the one-time setup tools in the menu</label></p>
	<p class="description">Only tick this if you have been asked to use one of them. Untick it again afterwards.</p>
	<?php
} );
