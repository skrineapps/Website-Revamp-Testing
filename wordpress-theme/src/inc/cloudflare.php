<?php
/**
 * Cloudflare in front of the site (2.21.0).
 *
 * With Cloudflare's proxy on (orange cloud), every visit reaches Hostinger from a Cloudflare server, so PHP's
 * REMOTE_ADDR is Cloudflare's address, not the visitor's. The forms' "5 an hour" limit, the job applications'
 * limit and reCAPTCHA would then count many visitors as one. Cloudflare sends the visitor's address in the
 * CF-Connecting-IP header; this file uses it, but only when the request really came from a Cloudflare address
 * (anyone can send that header to the server directly, so it is never trusted otherwise).
 *
 * - skrine_client_ip(): the visitor's address, for the theme's own code (forms, jobs, reCAPTCHA).
 * - REMOTE_ADDR is also set to the visitor's address as soon as the theme loads, so WordPress and plugins that
 *   read it later (comments, login limits) see the visitor too; the Cloudflare address is kept in
 *   $_SERVER['SKRINE_PROXY_ADDR']. Security plugins that read it earlier have their own setting (README → Cloudflare).
 * - Skrine → Settings → Security shows whether visits are coming through Cloudflare.
 *
 * Cloudflare's own scripts (Web Analytics, challenge pages) are allowed in the Content Security Policy in
 * inc/security.php. The firewall rules themselves (SQL injection, XSS, bots, rate limits) are set in the
 * Cloudflare dashboard, not here: see README → Cloudflare.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Cloudflare's addresses, from https://www.cloudflare.com/ips/ (they change rarely; Cloudflare announces changes).
 * Add to them with the skrine_cloudflare_ranges filter if the list is ever updated before the theme is.
 */
function skrine_cloudflare_ranges() {
	$ranges = array(
		// IPv4
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
		'108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
		'162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		// IPv6
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
		'2a06:98c0::/29', '2c0f:f248::/32',
	);
	return (array) apply_filters( 'skrine_cloudflare_ranges', $ranges );
}

/* is $ip inside $cidr (IPv4 or IPv6, e.g. "104.16.0.0/13")? */
function skrine_ip_in_range( $ip, $cidr ) {
	$parts = explode( '/', $cidr, 2 );
	$net   = @inet_pton( $parts[0] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$addr  = @inet_pton( $ip );       // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( false === $net || false === $addr || strlen( $net ) !== strlen( $addr ) ) {
		return false;
	}
	$bits = isset( $parts[1] ) ? (int) $parts[1] : strlen( $net ) * 8;
	$full = intdiv( $bits, 8 );
	if ( $full && substr( $net, 0, $full ) !== substr( $addr, 0, $full ) ) {
		return false;
	}
	$rest = $bits % 8;
	if ( ! $rest ) {
		return true;
	}
	$mask = chr( ( 0xff << ( 8 - $rest ) ) & 0xff );
	return ( $net[ $full ] & $mask ) === ( $addr[ $full ] & $mask );
}

function skrine_is_cloudflare_ip( $ip ) {
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		return false;
	}
	foreach ( skrine_cloudflare_ranges() as $cidr ) {
		if ( skrine_ip_in_range( $ip, $cidr ) ) {
			return true;
		}
	}
	return false;
}

/* the address the request came from: Cloudflare's, when Cloudflare is in front (read before any change below) */
function skrine_proxy_addr() {
	if ( isset( $_SERVER['SKRINE_PROXY_ADDR'] ) ) {
		return (string) $_SERVER['SKRINE_PROXY_ADDR']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	}
	return isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
}

/* the visitor's own address */
function skrine_client_ip() {
	$remote = skrine_proxy_addr();
	if ( isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && skrine_is_cloudflare_ip( $remote ) ) {
		$cf = trim( wp_unslash( (string) $_SERVER['HTTP_CF_CONNECTING_IP'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( filter_var( $cf, FILTER_VALIDATE_IP ) ) {
			return $cf;
		}
	}
	return filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '';
}

/* WordPress and the plugins that read REMOTE_ADDR from here on see the visitor, not Cloudflare */
if ( ! isset( $_SERVER['SKRINE_PROXY_ADDR'] ) && isset( $_SERVER['REMOTE_ADDR'] ) ) {
	$skrine_visitor = skrine_client_ip();
	if ( $skrine_visitor && $skrine_visitor !== $_SERVER['REMOTE_ADDR'] ) {
		$_SERVER['SKRINE_PROXY_ADDR'] = $_SERVER['REMOTE_ADDR']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$_SERVER['REMOTE_ADDR']       = $skrine_visitor;
	}
	unset( $skrine_visitor );
}

/* ---------- Skrine → Settings → Security: is Cloudflare in front? ---------- */
add_action( 'skrine_security_fields', function () {
	$proxy   = skrine_proxy_addr();
	$via_cf  = skrine_is_cloudflare_ip( $proxy );
	$ray     = isset( $_SERVER['HTTP_CF_RAY'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_RAY'] ) ) : '';
	$country = isset( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) : '';
	// 2.43.1: Hostinger's server (LiteSpeed) already swaps Cloudflare's address for the visitor's before WordPress runs,
	// so the address seen is the visitor's own, the same one Cloudflare passes on: that is Cloudflare working, not another proxy
	$cf_ip = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) ) : '';
	if ( ! $via_cf && $ray && '' !== $cf_ip && $cf_ip === $proxy ) {
		$via_cf = true;
	}
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">Cloudflare</th>
			<td>
				<?php if ( $via_cf ) : ?>
					<p><strong style="color:#1a7f37">✓ This page came through Cloudflare.</strong>
						Visitors' own addresses are used for the form limits and reCAPTCHA (yours: <?php echo esc_html( skrine_client_ip() ); ?><?php echo $country ? esc_html( ', ' . $country ) : ''; ?>).</p>
				<?php elseif ( $ray ) : ?>
					<p><strong style="color:#b32d2e">Cloudflare headers are here, but the request didn't come from a Cloudflare address</strong>
						(<?php echo esc_html( $proxy ); ?>). Another proxy may be in between (Hostinger's CDN?). Turn Hostinger's CDN off while
						Cloudflare is on, or send this message to the developer.</p>
				<?php else : ?>
					<p>Not in use: this page came straight to the server (<?php echo esc_html( $proxy ); ?>). That is expected before
						Cloudflare is set up, or when the proxy is off (grey cloud).</p>
				<?php endif; ?>
				<p class="description">Cloudflare's firewall (SQL injection, cross-site scripting, bad bots, login rate limits) is
					set in the Cloudflare dashboard; the steps are in the theme's README → Cloudflare.</p>
			</td>
		</tr>
	</table>
	<?php
} );
