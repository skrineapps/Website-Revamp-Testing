<?php
/**
 * Site security that belongs with the site (Skrine → Settings → Security).
 *
 * - Security headers on every page: HTTPS only (HSTS), no framing by other sites, no MIME sniffing, a referrer
 *   policy, a permissions policy, and a Content Security Policy (CSP). The CSP starts as "report only": the
 *   browser lists in its console what it would have blocked, without blocking. Switch to "Enforce" once a check
 *   of the main pages shows no reports.
 * - XML-RPC (xmlrpc.php) off: an old remote-publishing door used for password guessing. Nothing on this site
 *   uses it (define SKRINE_ALLOW_XMLRPC as true in wp-config.php if an app ever needs it).
 * - Usernames kept private: ?author=N and /author/… go to the home page; the REST API's user list is only for
 *   logged-in users; oEmbed answers carry no author; the login page says the same thing for a wrong username
 *   and a wrong password.
 * - Versions hidden: no WordPress generator tag, no ?ver= with WordPress's version, no X-Powered-By (PHP) header.
 *   The theme's own ?ver= (SKRINE_VERSION) stays: browsers need it to fetch new CSS and scripts after an update.
 * - The Theme and Plugin File Editors in wp-admin are switched off (DISALLOW_FILE_EDIT), so a stolen admin login
 *   can't be used to write PHP into the site.
 * Not here (WordPress, a security plugin, or the host): login attempt limits, two-factor login, a firewall,
 * malware scans, backups, updates, readme.html. See README → Security.
 * Cloudflare in front of the site (firewall, SQL injection rules, bots, rate limits): inc/cloudflare.php and
 * README → Cloudflare and SQL injection (2.21.0).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the file editors off ---------- */
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

/* ---------- Content Security Policy: off | report | enforce ---------- */
function skrine_csp_mode() {
	$m = get_option( 'skrine_csp', 'report' );
	return in_array( $m, array( 'off', 'report', 'enforce' ), true ) ? $m : 'report';
}

/*
 * What the pages may load, and from where. 'unsafe-inline' is needed by WordPress and the plugins (inline
 * scripts and styles); the rest is the list of outside services the site uses:
 * Google Fonts, Font Awesome (cdnjs), Google Analytics / Tag Manager, reCAPTCHA, CookieYes,
 * YouTube / Vimeo / Spotify / Google Maps embeds. Photos may come from any https address (older content).
 */
function skrine_csp() {
	$p = array(
		'default-src'     => "'self'",
		'script-src'      => "'self' 'unsafe-inline' https://www.googletagmanager.com https://www.google.com https://www.gstatic.com https://cdn-cookieyes.com https://cdnjs.cloudflare.com",
		'style-src'       => "'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com",
		'font-src'        => "'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com",
		'img-src'         => "'self' data: blob: https:",
		'media-src'       => "'self' https:",
		'connect-src'     => "'self' https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com https://www.google.com https://cdn-cookieyes.com https://*.cookieyes.com",
		'frame-src'       => "'self' https://www.google.com https://recaptcha.google.com https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://open.spotify.com https://maps.google.com",
		'object-src'      => "'none'",
		'base-uri'        => "'self'",
		'form-action'     => "'self'",
		'frame-ancestors' => "'self'",
	);
	/*
	 * 2.21.0: Cloudflare, when it is in front of the site: its Web Analytics beacon (static.cloudflareinsights.com,
	 * reporting to cloudflareinsights.com) and its challenge / Turnstile pages (challenges.cloudflare.com). Its other
	 * scripts load from this site's own /cdn-cgi/ address, which 'self' already allows. Rocket Loader stays off.
	 */
	$p['script-src']  .= ' https://static.cloudflareinsights.com https://challenges.cloudflare.com';
	$p['connect-src'] .= ' https://cloudflareinsights.com';
	$p['frame-src']   .= ' https://challenges.cloudflare.com';
	$p = apply_filters( 'skrine_csp', $p );
	$out = array();
	foreach ( $p as $k => $v ) {
		$out[] = trim( $k . ' ' . $v );
	}
	return implode( '; ', $out );
}

/* ---------- security headers (pages, not wp-admin: WordPress sends its own there) ---------- */
add_action( 'send_headers', function () {
	if ( headers_sent() ) {
		return;
	}
	header_remove( 'X-Powered-By' );
	if ( is_ssl() ) {
		// one year; no includeSubDomains, so other skrine.com addresses that are still http aren't affected
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), payment=(), usb=(), geolocation=(self "https://maps.google.com")' );
	$mode = skrine_csp_mode();
	if ( 'off' !== $mode && ! is_customize_preview() ) {
		header( ( 'enforce' === $mode ? 'Content-Security-Policy: ' : 'Content-Security-Policy-Report-Only: ' ) . skrine_csp() );
	}
} );
// the PHP header on wp-admin, wp-login.php and the REST API too
add_action( 'init', function () {
	if ( ! headers_sent() ) {
		header_remove( 'X-Powered-By' );
	}
} );

/* ---------- XML-RPC off ---------- */
if ( ! ( defined( 'SKRINE_ALLOW_XMLRPC' ) && SKRINE_ALLOW_XMLRPC ) ) {
	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter( 'xmlrpc_methods', '__return_empty_array' );
	add_action( 'init', function () {
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			status_header( 403 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 'XML-RPC is not available on this site.';
			exit;
		}
	}, 0 );
	add_filter( 'wp_headers', function ( $h ) {
		unset( $h['X-Pingback'] );
		return $h;
	} );
	remove_action( 'wp_head', 'rsd_link' );
}

/* ---------- usernames kept private ---------- */
// ?author=N and author pages (the design has none) → the home page
add_action( 'template_redirect', function () {
	if ( is_admin() ) {
		return;
	}
	if ( isset( $_GET['author'] ) || is_author() ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );
// the REST API's user list: only for logged-in users (the block editor uses it)
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
	}
	return $endpoints;
} );
// oEmbed answers (/wp-json/oembed/…) without the author's name and author page
add_filter( 'oembed_response_data', function ( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
} );
// the login page: one message for a wrong username, e-mail or password
add_filter( 'wp_login_errors', function ( $errors ) {
	if ( ! is_wp_error( $errors ) ) {
		return $errors;
	}
	$hit = false;
	foreach ( array( 'invalid_username', 'invalid_email', 'incorrect_password' ) as $code ) {
		if ( $errors->get_error_message( $code ) ) {
			$errors->remove( $code );
			$hit = true;
		}
	}
	if ( $hit ) {
		$errors->add( 'skrine_login', '<strong>Error:</strong> The username or password is not right. <a href="' . esc_url( wp_lostpassword_url() ) . '">Forgotten your password?</a>' );
	}
	return $errors;
} );

/* ---------- versions hidden ---------- */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
// ?ver= that is WordPress's own version (the theme's SKRINE_VERSION stays)
function skrine_strip_wp_ver( $src ) {
	if ( $src && false !== strpos( $src, 'ver=' . get_bloginfo( 'version' ) ) ) {
		$src = remove_query_arg( 'ver', $src );
	}
	return $src;
}
add_filter( 'style_loader_src', 'skrine_strip_wp_ver', 9999 );
add_filter( 'script_loader_src', 'skrine_strip_wp_ver', 9999 );

/* ---------- Skrine → Settings → Security ---------- */
add_action( 'admin_init', function () {
	register_setting( 'skrine_settings', 'skrine_csp', array(
		'type'              => 'string',
		'default'           => 'report',
		'sanitize_callback' => function ( $v ) {
			return in_array( $v, array( 'off', 'report', 'enforce' ), true ) ? $v : 'report';
		},
	) );
} );

add_action( 'skrine_settings_fields', function () {
	$mode = skrine_csp_mode();
	?>
	<h2 id="security">Security</h2>
	<p>Always on: security headers, XML-RPC off, usernames kept private, WordPress and PHP versions hidden, the Theme and
		Plugin File Editors off. Login limits, two-factor login, the firewall, malware scans and backups are set in the
		security plugin and in Hostinger (see the theme's README → Security).</p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">Content Security Policy</th>
			<td>
				<label><input type="radio" name="skrine_csp" value="report" <?php checked( 'report', $mode ); ?>> Report only (start here): nothing is blocked; the browser console lists what would be</label><br>
				<label><input type="radio" name="skrine_csp" value="enforce" <?php checked( 'enforce', $mode ); ?>> Enforce: anything not on the list is blocked</label><br>
				<label><input type="radio" name="skrine_csp" value="off" <?php checked( 'off', $mode ); ?>> Off</label>
				<p class="description">A list of the places the pages may load scripts, fonts, photos and embeds from. Before choosing
					Enforce: open the main pages (home, a practice area, a profile, an alert, Contact with its form, a page with a
					video) in Chrome, press F12 → Console, and look for messages starting "[Report Only] Refused to …". If a page
					shows one, send the message to the developer to add that address. If something stops working after
					Enforce, switch back to Report only.</p>
			</td>
		</tr>
	</table>
	<?php
	do_action( 'skrine_security_fields' ); // 2.21.0: the Cloudflare status line (inc/cloudflare.php)
} );
