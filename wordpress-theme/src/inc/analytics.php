<?php
/**
 * Google Analytics 4: Skrine → Settings → "Google Analytics".
 *
 * - The Measurement ID (G-…) from analytics.google.com (Admin → Data streams → the web stream). Empty = off.
 *   Or define SKRINE_GA_ID in wp-config.php (takes priority).
 * - Cookie consent (Google Consent Mode v2): by default Analytics keeps no cookies until the visitor accepts
 *   "Analytics" cookies in the CookieYes banner. Until then Google only gets cookieless pings, which it uses to
 *   estimate the visitors it cannot count. The choice is read from CookieYes (getCkyConsent(), and its
 *   "cookieyes_banner_load" / "cookieyes_consent_update" events), so it works whether or not CookieYes's own
 *   "Google Consent Mode" switch is on. The other choice, "Count every visitor", grants consent from the start
 *   (for a site with no consent banner, or an opt-out one).
 * - Logged-in editors are not counted (unless unticked), so the firm's own checking doesn't show in the reports.
 * - Moving the site to another domain needs no change: the ID counts visitors on whatever address the site has.
 *   At go-live, replace the staging property's ID with the main property's ("Skrine - GA4").
 * WordPress only: the static design (new design/) sends nothing to Google.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* the Measurement ID, or '' (off, or not a valid G-… ID) */
function skrine_ga_id() {
	$id = defined( 'SKRINE_GA_ID' ) ? SKRINE_GA_ID : get_option( 'skrine_ga_id', '' );
	$id = strtoupper( trim( (string) $id ) );
	return preg_match( '/^G-[A-Z0-9]{4,20}$/', $id ) ? $id : '';
}

/* pages not counted: wp-admin, the Customizer's and the editor's previews, and (by default) logged-in editors */
function skrine_ga_skip() {
	if ( is_admin() || is_customize_preview() || is_preview() ) {
		return true;
	}
	return '1' === get_option( 'skrine_ga_staff', '1' ) && is_user_logged_in() && current_user_can( 'edit_posts' );
}

/* ---------- the Google tag, early in <head> ---------- */
add_action( 'wp_head', function () {
	$id = skrine_ga_id();
	if ( ! $id || skrine_ga_skip() ) {
		return;
	}
	$wait = 'all' !== get_option( 'skrine_ga_consent', 'wait' );
	?>
<script>
window.dataLayer = window.dataLayer || [];
function gtag() { dataLayer.push(arguments); }
<?php if ( $wait ) : ?>
/* Consent Mode v2: nothing stored until the visitor accepts in the cookie banner (CookieYes) */
gtag("consent", "default", { analytics_storage: "denied", ad_storage: "denied", ad_user_data: "denied", ad_personalization: "denied", wait_for_update: 500 });
gtag("set", "ads_data_redaction", true);
// (function () {
// 	function apply() {
// 		if (typeof window.getCkyConsent !== "function") return;
// 		var c = (window.getCkyConsent() || {}).categories || {};
// 		var ads = c.advertisement ? "granted" : "denied";
// 		gtag("consent", "update", { analytics_storage: c.analytics ? "granted" : "denied", ad_storage: ads, ad_user_data: ads, ad_personalization: ads });
// 	}
// 	apply();
// 	document.addEventListener("cookieyes_banner_load", apply);
// 	document.addEventListener("cookieyes_consent_update", apply);
// 	document.addEventListener("DOMContentLoaded", apply);
// })();
/* 2.26.0: the choice is read from whichever banner is installed: Complianz (its cmplz_statistics /
   cmplz_marketing cookies and events) or CookieYes (getCkyConsent() and its events) */
(function () {
	function cookie(n) { var m = document.cookie.match(new RegExp("(?:^|; )" + n + "=([^;]*)")); return m ? decodeURIComponent(m[1]) : ""; }
	function apply() {
		var stats = null, ads = null;
		if (typeof window.cmplz_has_consent === "function") {
			stats = !!window.cmplz_has_consent("statistics"); ads = !!window.cmplz_has_consent("marketing");
		} else if (cookie("cmplz_statistics") || cookie("cmplz_marketing")) {
			stats = cookie("cmplz_statistics") === "allow"; ads = cookie("cmplz_marketing") === "allow";
		} else if (typeof window.getCkyConsent === "function") {
			var c = (window.getCkyConsent() || {}).categories || {};
			stats = !!c.analytics; ads = !!c.advertisement;
		}
		if (stats === null) return;
		var a = ads ? "granted" : "denied";
		gtag("consent", "update", { analytics_storage: stats ? "granted" : "denied", ad_storage: a, ad_user_data: a, ad_personalization: a });
	}
	apply();
	["cookieyes_banner_load", "cookieyes_consent_update", "cmplz_fire_categories", "cmplz_status_change", "cmplz_enable_category", "cmplz_revoke", "DOMContentLoaded"].forEach(function (e) {
		document.addEventListener(e, function () { setTimeout(apply, 0); });
	});
})();
<?php else : ?>
/* every visitor counted (Skrine → Settings → Google Analytics: "Count every visitor") */
gtag("consent", "default", { analytics_storage: "granted", ad_storage: "denied", ad_user_data: "denied", ad_personalization: "denied" });
<?php endif; ?>
gtag("js", new Date());
gtag("config", "<?php echo esc_js( $id ); ?>");
</script>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo rawurlencode( $id ); ?>"></script>
	<?php
}, 2 );

/* ---------- Skrine → Settings → Google Analytics ---------- */
add_action( 'admin_init', function () {
	register_setting( 'skrine_settings', 'skrine_ga_id', array(
		'type'              => 'string',
		'default'           => '',
		'sanitize_callback' => function ( $v ) {
			$v = strtoupper( trim( (string) $v ) );
			if ( '' !== $v && ! preg_match( '/^G-[A-Z0-9]{4,20}$/', $v ) ) {
				add_settings_error( 'skrine_ga_id', 'skrine_ga_id', 'The Google Analytics Measurement ID should look like G-ABC123XYZ (from Admin → Data streams in Google Analytics). It was not changed.' );
				return get_option( 'skrine_ga_id', '' );
			}
			return $v;
		},
	) );
	register_setting( 'skrine_settings', 'skrine_ga_consent', array(
		'type'              => 'string',
		'default'           => 'wait',
		'sanitize_callback' => function ( $v ) {
			return 'all' === $v ? 'all' : 'wait';
		},
	) );
	register_setting( 'skrine_settings', 'skrine_ga_staff', array(
		'type'              => 'string',
		'default'           => '1',
		'sanitize_callback' => function ( $v ) {
			return $v ? '1' : '0';
		},
	) );
} );

add_action( 'skrine_settings_fields', function () {
	$id      = get_option( 'skrine_ga_id', '' );
	$consent = get_option( 'skrine_ga_consent', 'wait' );
	$config  = defined( 'SKRINE_GA_ID' );
	$now     = skrine_ga_id();
	?>
	<h2 id="analytics">Google Analytics</h2>
	<p>Visitor statistics in Google Analytics 4. Paste the <strong>Measurement ID</strong> from
		<a href="https://analytics.google.com" target="_blank" rel="noopener">analytics.google.com</a> (Admin → Data streams → the web stream, top right: <code>G-…</code>). Leave empty to switch it off.
		Moving the site to another address needs no change here.</p>
	<p><strong>Now:</strong> <?php echo $now ? 'On — ' . esc_html( $now ) . ( $config ? ' (set in wp-config.php)' : '' ) : 'Off'; ?></p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="skrine_ga_id">Measurement ID</label></th>
			<td><input type="text" class="regular-text code" id="skrine_ga_id" name="skrine_ga_id" value="<?php echo esc_attr( $id ); ?>" placeholder="G-XXXXXXXXXX" <?php disabled( $config ); ?>>
				<p class="description">For testing on the temporary address, use a separate "staging" property; at go-live, replace it with the main property's ID ("Skrine - GA4") so the old site's history continues.</p></td>
		</tr>
		<tr>
			<th scope="row">Cookie consent</th>
			<td>
				<label><input type="radio" name="skrine_ga_consent" value="wait" <?php checked( 'wait', $consent ); ?>> Wait for "Accept" in the cookie banner (recommended)</label><br>
				<label><input type="radio" name="skrine_ga_consent" value="all" <?php checked( 'all', $consent ); ?>> Count every visitor (only for a site without a consent banner, or with an opt-out one)</label>
				<!-- <p class="description">Waiting uses Google Consent Mode: no Analytics cookies until the visitor accepts "Analytics" in the CookieYes banner; Google then estimates the visitors who did not accept.</p> -->
				<p class="description">Waiting uses Google Consent Mode: no Analytics cookies until the visitor accepts "Statistics" (Complianz) or "Analytics" (CookieYes) in the cookie banner; Google then estimates the visitors who did not accept.</p>
			</td>
		</tr>
		<tr>
			<th scope="row">Your own visits</th>
			<td><input type="hidden" name="skrine_ga_staff" value="0">
				<label><input type="checkbox" name="skrine_ga_staff" value="1" <?php checked( '1', get_option( 'skrine_ga_staff', '1' ) ); ?>> Don't count logged-in editors and administrators</label>
				<p class="description">To check it works: open the site in a private window (not logged in), accept cookies, then see Reports → Realtime in Google Analytics.</p></td>
		</tr>
	</table>
	<?php
} );
