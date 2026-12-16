<?php
/**
 * Spam protection for the website's forms: Google reCAPTCHA v3 (invisible)
 * (was: "… (invisible; a small badge shows on form pages)"
 *  2.12.5: no floating badge; Google's notice "This site is protected by reCAPTCHA…" shows under each form's send
 *  button instead, which Google allows in place of the badge: js/forms.js notice(), css/style.css)
 *
 * Forms covered: Contact Us (skrine_enquiry), Subscribe (skrine_subscribe), job applications (skrine_apply).
 * Keys: Skrine → Email & forms → Spam protection, or in wp-config.php (these take priority):
 *         define( 'SKRINE_RECAPTCHA_SITE_KEY', '…' );
 *         define( 'SKRINE_RECAPTCHA_SECRET',   '…' );
 * No keys: off, and the forms work as before (security token, hidden trap, time on the form, limit per connection).
 *
 * With keys, js/forms.js loads Google's script on the pages with a form and sends a token with each form; here the
 * token is checked with Google: it must be valid, for the same form (action), from this site (hostname), and score
 * at least the minimum (0.0 = surely a bot … 1.0 = surely a person; Google suggests 0.5). A sending that fails is
 * refused with a message asking the person to try again or email the firm. If Google can't be reached, the form is
 * let through (the other checks still apply) and the entry says it was not checked. The result is kept with each
 * enquiry, subscriber and application ("Spam check").
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_recaptcha_defaults() {
	return array( 'site' => '', 'secret' => '', 'score' => '0.5' );
}

/* the keys in use: wp-config.php first, else the settings */
function skrine_recaptcha() {
	$o = wp_parse_args( (array) get_option( 'skrine_recaptcha', array() ), skrine_recaptcha_defaults() );
	$site   = defined( 'SKRINE_RECAPTCHA_SITE_KEY' ) && SKRINE_RECAPTCHA_SITE_KEY ? (string) SKRINE_RECAPTCHA_SITE_KEY : (string) $o['site'];
	$secret = defined( 'SKRINE_RECAPTCHA_SECRET' ) && SKRINE_RECAPTCHA_SECRET ? (string) SKRINE_RECAPTCHA_SECRET : skrine_secret_open( $o['secret'] );
	$score  = min( 0.9, max( 0.1, (float) $o['score'] ) );
	return array( 'site' => $site, 'secret' => $secret, 'score' => $score, 'on' => '' !== $site && '' !== $secret );
}

/* the pages: the site key, for js/forms.js (merged into window.SKRINE_FORMS, after inc/forms.php's) */
add_action( 'wp_head', function () {
	if ( is_admin() ) {
		return;
	}
	$rc = skrine_recaptcha();
	if ( ! $rc['on'] ) {
		return;
	}
	echo '<script>window.SKRINE_FORMS = Object.assign(window.SKRINE_FORMS || {}, ' . wp_json_encode( array( 'recaptcha' => $rc['site'] ) ) . ");</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 6 );

/**
 * Check the token sent with a form.
 * Returns array( 'ok' => bool, 'note' => text kept with the entry, 'message' => for the person when not ok ).
 */
function skrine_recaptcha_verify( $action ) {
	$rc = skrine_recaptcha();
	if ( ! $rc['on'] ) {
		return array( 'ok' => true, 'note' => '', 'message' => '' );
	}
	$refuse = 'We could not confirm this was sent by a person. Please refresh the page and try again, or email us at skrine@skrine.com.';
	$token  = isset( $_POST['recaptcha'] ) ? sanitize_text_field( wp_unslash( $_POST['recaptcha'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $token ) {
		// no token: Google's script was blocked or didn't load in the browser
		// return array( 'ok' => false, 'note' => 'no token', 'message' => $refuse );
		return skrine_recaptcha_refused( 'no token (Google\'s script did not run in the browser)', $refuse );
	}
	$res = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', array(
		'timeout' => 10,
		'body'    => array(
			'secret'   => $rc['secret'],
			'response' => $token,
			// 'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
			'remoteip' => skrine_client_ip(), // 2.21.0: the visitor's own address, also behind Cloudflare (inc/cloudflare.php)
		),
	) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		// Google unreachable: let it through (the other checks still apply), and say so on the entry
		return array( 'ok' => true, 'note' => 'not checked (Google could not be reached)', 'message' => '' );
	}
	$r = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( ! is_array( $r ) || empty( $r['success'] ) ) {
		$codes = is_array( $r ) && ! empty( $r['error-codes'] ) ? implode( ', ', (array) $r['error-codes'] ) : 'invalid';
		if ( false !== strpos( $codes, 'secret' ) ) {
			// the secret key is wrong: a setup problem, not the visitor's fault; let it through and record it
			update_option( 'skrine_recaptcha_last_error', current_time( 'mysql' ) . ' — ' . $codes, false );
			return array( 'ok' => true, 'note' => 'not checked (the secret key was refused: ' . $codes . ')', 'message' => '' );
		}
		// return array( 'ok' => false, 'note' => 'refused (' . $codes . ')', 'message' => $refuse );
		return skrine_recaptcha_refused( 'refused by Google (' . $codes . ')', $refuse );
	}
	$score = isset( $r['score'] ) ? (float) $r['score'] : 0.0;
	$note  = 'score ' . number_format( $score, 1 );
	$want  = preg_replace( '/[^A-Za-z_\/]/', '_', $action );
	if ( isset( $r['action'] ) && $r['action'] !== $want ) {
		// return array( 'ok' => false, 'note' => $note . ', other form (' . $r['action'] . ')', 'message' => $refuse );
		return skrine_recaptcha_refused( $note . ', other form (' . $r['action'] . ')', $refuse );
	}
	// // from this site ("www." either way)
	// $host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	// if ( ! empty( $r['hostname'] ) && preg_replace( '/^www\./', '', $r['hostname'] ) !== $host ) {
	// 	return array( 'ok' => false, 'note' => $note . ', other site (' . $r['hostname'] . ')', 'message' => $refuse );
	// }
	// from this site ("www." either way): WordPress's address, or the address the visitor used (a host's temporary
	// address, e.g. Hostinger's *.hostingersite.com, serves a site whose WordPress address is still the real domain;
	// Google only gives tokens on the domains listed with the keys anyway)
	$bare  = function ( $h ) {
		return preg_replace( '/^www\./', '', strtolower( preg_replace( '/:\d+$/', '', (string) $h ) ) );
	};
	$hosts = array_filter( array(
		$bare( wp_parse_url( home_url(), PHP_URL_HOST ) ),
		isset( $_SERVER['HTTP_HOST'] ) ? $bare( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : '',
	) );
	if ( ! empty( $r['hostname'] ) && ! in_array( $bare( $r['hostname'] ), $hosts, true ) ) {
		return skrine_recaptcha_refused( $note . ', other site (' . $r['hostname'] . ')', $refuse );
	}
	if ( $score < $rc['score'] ) {
		// return array( 'ok' => false, 'note' => $note . ', below ' . number_format( $rc['score'], 1 ), 'message' => $refuse );
		return skrine_recaptcha_refused( $note . ', below ' . number_format( $rc['score'], 1 ), $refuse );
	}
	delete_option( 'skrine_recaptcha_last_error' );
	return array( 'ok' => true, 'note' => $note . ' (passed)', 'message' => '' );
}

/* a refused sending is not saved: the last refusal's reason is kept for the settings page */
function skrine_recaptcha_refused( $note, $message ) {
	update_option( 'skrine_recaptcha_last_refused', current_time( 'j M Y, g:i a' ) . ' — ' . $note, false );
	return array( 'ok' => false, 'note' => $note, 'message' => $message );
}

/* ---------- Skrine → Email & forms → Spam protection ---------- */
add_action( 'admin_init', function () {
	register_setting( 'skrine_email', 'skrine_recaptcha', array(
		'type'              => 'array',
		'default'           => skrine_recaptcha_defaults(),
		'sanitize_callback' => function ( $v ) {
			$v   = is_array( $v ) ? $v : array();
			$old = wp_parse_args( (array) get_option( 'skrine_recaptcha', array() ), skrine_recaptcha_defaults() );
			$out = array(
				'site'   => isset( $v['site'] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $v['site'] ) : '',
				'secret' => $old['secret'],
				'score'  => isset( $v['score'] ) ? (string) min( 0.9, max( 0.1, round( (float) $v['score'], 1 ) ) ) : '0.5',
			);
			// a new secret key replaces the saved one; empty keeps it; "forget" clears it
			if ( ! empty( $v['secret_clear'] ) ) {
				$out['secret'] = '';
			} elseif ( isset( $v['secret'] ) && '' !== trim( (string) $v['secret'] ) ) {
				$out['secret'] = skrine_secret_seal( preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $v['secret'] ) );
			}
			if ( ( '' === $out['site'] ) !== ( '' === $out['secret'] ) ) {
				add_settings_error( 'skrine_recaptcha', 'skrine_recaptcha_half', 'Spam protection needs both keys (site key and secret key); it stays off until both are saved.', 'warning' );
			}
			return $out;
		},
	) );
} );

/* the fields, in the Email & forms page's form (called from skrine_email_page(), inc/mail-settings.php) */
function skrine_recaptcha_fields() {
	$o      = wp_parse_args( (array) get_option( 'skrine_recaptcha', array() ), skrine_recaptcha_defaults() );
	$rc     = skrine_recaptcha();
	$config = defined( 'SKRINE_RECAPTCHA_SITE_KEY' ) && SKRINE_RECAPTCHA_SITE_KEY;
	$err    = get_option( 'skrine_recaptcha_last_error', '' );
	?>
	<h2 id="spam-protection">Spam protection (reCAPTCHA)</h2>
	<p>Google reCAPTCHA v3 checks, invisibly, that the Contact Us, Subscribe and job application forms are sent by people.
		Get the two keys at <a href="https://www.google.com/recaptcha/admin" target="_blank" rel="noopener">google.com/recaptcha/admin</a>
		(type: score based, v3; domains: the website's address). Leave both empty to switch it off.</p>
	<?php /* (before 2.12.5)
	<p><strong>Now:</strong> <?php echo $rc['on'] ? 'On' . ( $config ? ' (keys set in wp-config.php)' : '' ) . ' — a small reCAPTCHA badge shows on the form pages.' : 'Off — the forms use the usual checks only.'; ?></p>
	*/ ?>
	<p><strong>Now:</strong> <?php echo $rc['on'] ? 'On' . ( $config ? ' (keys set in wp-config.php)' : '' ) . ' — Google\'s notice ("This site is protected by reCAPTCHA…") shows under each form\'s send button, in place of its floating badge.' : 'Off — the forms use the usual checks only.'; ?></p>
	<?php
	// the last refused sending and why (refused sendings are not saved anywhere else)
	$last = get_option( 'skrine_recaptcha_last_refused', '' );
	if ( $last && $rc['on'] ) :
		?>
		<p class="description">Last refused sending: <?php echo esc_html( $last ); ?>. A "score" below the minimum is Google judging it a bot;
			if that was a real person, lower the minimum score.</p>
	<?php endif; ?>
	<?php if ( $err ) : ?>
		<p class="description" style="color:#b32d2e">Google refused the secret key (<?php echo esc_html( $err ); ?>). Forms are let through unchecked until it is corrected.</p>
	<?php endif; ?>
	<table class="form-table" role="presentation"<?php echo $config ? ' style="opacity:.6"' : ''; ?>>
		<tr>
			<th scope="row"><label for="skrine_recaptcha_site">Site key</label></th>
			<td><input type="text" class="regular-text code" id="skrine_recaptcha_site" name="skrine_recaptcha[site]" value="<?php echo esc_attr( $o['site'] ); ?>" autocomplete="off" spellcheck="false">
				<p class="description">Shown in the page by design (Google's word for it: public).</p></td>
		</tr>
		<tr>
			<th scope="row"><label for="skrine_recaptcha_secret">Secret key</label></th>
			<td>
				<input type="password" class="regular-text code" id="skrine_recaptcha_secret" name="skrine_recaptcha[secret]" value="" autocomplete="new-password" spellcheck="false" placeholder="<?php echo $o['secret'] ? esc_attr( '•••••••• (saved; paste a new one to change it)' ) : ''; ?>">
				<?php if ( $o['secret'] ) : ?>
					<label style="margin-left:8px"><input type="checkbox" name="skrine_recaptcha[secret_clear]" value="1"> Forget the saved secret key</label>
				<?php endif; ?>
				<p class="description">Kept encrypted and never shown again.</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="skrine_recaptcha_score">Minimum score</label></th>
			<td>
				<select id="skrine_recaptcha_score" name="skrine_recaptcha[score]">
					<?php foreach ( array( '0.3' => '0.3 — lenient', '0.5' => '0.5 — recommended', '0.7' => '0.7 — strict' ) as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( (string) $o['score'], $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description">Google scores each sending from 0.0 (a bot) to 1.0 (a person). Below this, the form is refused with a message
					asking to try again or email the firm. Each entry shows its score ("Spam check"); if real people are refused, lower it.</p>
			</td>
		</tr>
	</table>
	<?php
}
