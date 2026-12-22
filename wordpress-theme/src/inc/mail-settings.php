<?php
/**
 * Skrine → Email & forms: where the website's emails go, and how they are sent.
 *
 * - Where form emails go: job applications (a role can override it), Contact enquiries, new subscribers.
 * - Sending (SMTP): the firm's mail server, so emails arrive reliably and come from a Skrine address.
 *   Microsoft 365 and Google Workspace can be filled in with one click. The password is kept encrypted
 *   (with this site's own secret keys from wp-config.php) and never shown again.
 *   Two other ways still work and take priority: SKRINE_SMTP_* settings in wp-config.php, or an SMTP
 *   plugin (WP Mail SMTP, FluentSMTP, Post SMTP); the page says which one is in use.
 * - Send a test email, and the last sending error, so a problem is noticed.
 *
 * Every email (forms, job applications, alert emails) is sent with wp_mail(), so all of them use this.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the connection ---------- */
function skrine_smtp_defaults() {
	return array(
		'on'        => '',
		'host'      => '',
		'port'      => '587',
		'secure'    => 'tls',
		'auth'      => '1',
		'user'      => '',
		'pass'      => '',
		'from'      => '',
		'from_name' => 'Skrine',
	);
}

/* an SMTP plugin that sends instead of the theme, if one is active */
function skrine_smtp_plugin() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	foreach ( array( 'wp-mail-smtp/wp_mail_smtp.php' => 'WP Mail SMTP', 'wp-mail-smtp-pro/wp_mail_smtp.php' => 'WP Mail SMTP Pro', 'fluent-smtp/fluent-smtp.php' => 'FluentSMTP', 'post-smtp/postman-smtp.php' => 'Post SMTP' ) as $file => $name ) {
		if ( is_plugin_active( $file ) ) {
			return $name;
		}
	}
	return '';
}

/* the settings in use: wp-config.php first, else Skrine → Email & forms; null when the theme doesn't send by SMTP */
function skrine_smtp_config() {
	if ( defined( 'SKRINE_SMTP_HOST' ) && SKRINE_SMTP_HOST ) {
		return array(
			'source'    => 'wp-config.php',
			'host'      => SKRINE_SMTP_HOST,
			'port'      => defined( 'SKRINE_SMTP_PORT' ) ? (int) SKRINE_SMTP_PORT : 587,
			'secure'    => defined( 'SKRINE_SMTP_SECURE' ) ? SKRINE_SMTP_SECURE : 'tls',
			'user'      => defined( 'SKRINE_SMTP_USER' ) ? SKRINE_SMTP_USER : '',
			'pass'      => defined( 'SKRINE_SMTP_PASS' ) ? SKRINE_SMTP_PASS : '',
			'from'      => defined( 'SKRINE_MAIL_FROM' ) ? SKRINE_MAIL_FROM : '',
			'from_name' => defined( 'SKRINE_MAIL_FROM_NAME' ) ? SKRINE_MAIL_FROM_NAME : '',
		);
	}
	$o = wp_parse_args( (array) get_option( 'skrine_smtp', array() ), skrine_smtp_defaults() );
	if ( ! $o['on'] || '' === $o['host'] ) {
		return null;
	}
	return array(
		'source'    => 'settings',
		'host'      => $o['host'],
		'port'      => (int) $o['port'],
		'secure'    => $o['secure'],
		'user'      => $o['auth'] ? $o['user'] : '',
		'pass'      => $o['auth'] ? skrine_secret_open( $o['pass'] ) : '',
		'from'      => $o['from'],
		'from_name' => $o['from_name'],
	);
}

/* the password, kept encrypted with this site's secret keys (wp-config.php), so a copy of the database alone doesn't reveal it */
function skrine_secret_key() {
	return hash( 'sha256', wp_salt( 'auth' ) . 'skrine-smtp', true );
}
function skrine_secret_seal( $plain ) {
	if ( '' === $plain ) {
		return '';
	}
	if ( function_exists( 'openssl_encrypt' ) ) {
		$iv = random_bytes( 16 );
		return 'enc:' . base64_encode( $iv . openssl_encrypt( $plain, 'aes-256-cbc', skrine_secret_key(), OPENSSL_RAW_DATA, $iv ) );
	}
	return 'b64:' . base64_encode( $plain );
}
function skrine_secret_open( $sealed ) {
	$sealed = (string) $sealed;
	if ( 0 === strpos( $sealed, 'enc:' ) && function_exists( 'openssl_decrypt' ) ) {
		$raw = base64_decode( substr( $sealed, 4 ) );
		$out = openssl_decrypt( substr( $raw, 16 ), 'aes-256-cbc', skrine_secret_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 16 ) );
		return false === $out ? '' : $out;
	}
	if ( 0 === strpos( $sealed, 'b64:' ) ) {
		return (string) base64_decode( substr( $sealed, 4 ) );
	}
	return '';
}

/* ---------- sending ---------- */
add_action( 'phpmailer_init', function ( $phpmailer ) {
	if ( skrine_smtp_plugin() ) {
		return; // the plugin sends
	}
	$c = skrine_smtp_config();
	if ( ! $c ) {
		return;
	}
	$phpmailer->isSMTP();
	$phpmailer->Host       = $c['host'];
	$phpmailer->Port       = $c['port'] ? $c['port'] : 587;
	$phpmailer->SMTPSecure = in_array( $c['secure'], array( 'tls', 'ssl' ), true ) ? $c['secure'] : '';
	$phpmailer->SMTPAutoTLS = '' !== $phpmailer->SMTPSecure;
	$phpmailer->SMTPAuth   = '' !== $c['user'];
	$phpmailer->Timeout    = 20;
	if ( $phpmailer->SMTPAuth ) {
		$phpmailer->Username = $c['user'];
		$phpmailer->Password = $c['pass'];
	}
} );
add_filter( 'wp_mail_from', function ( $from ) {
	$c = skrine_smtp_plugin() ? null : skrine_smtp_config();
	if ( $c && is_email( $c['from'] ) ) {
		return $c['from'];
	}
	// Microsoft 365 and Google send only from the signed-in mailbox
	return $c && is_email( $c['user'] ) ? $c['user'] : $from;
} );
add_filter( 'wp_mail_from_name', function ( $name ) {
	$c = skrine_smtp_plugin() ? null : skrine_smtp_config();
	return $c && '' !== $c['from_name'] ? $c['from_name'] : ( 'WordPress' === $name ? 'Skrine' : $name );
} );

// the last sending error, shown on the page so problems are noticed
add_action( 'wp_mail_failed', function ( $error ) {
	update_option( 'skrine_mail_last_error', current_time( 'mysql' ) . ' — ' . $error->get_error_message(), false );
} );

/* one line: how email is sent now */
function skrine_mail_status() {
	$plugin = skrine_smtp_plugin();
	if ( $plugin ) {
		return array( 'ok', 'Sent by the ' . $plugin . ' plugin (set up in its own settings). The SMTP settings below are not used.' );
	}
	$c = skrine_smtp_config();
	if ( $c && 'wp-config.php' === $c['source'] ) {
		return array( 'ok', 'Sent through ' . $c['host'] . ', set in wp-config.php (it takes priority over the settings below).' );
	}
	if ( $c ) {
		return array( 'ok', 'Sent through ' . $c['host'] . ( $c['user'] ? ' as ' . $c['user'] : '' ) . '.' );
	}
	return array( 'warn', 'Not connected: the web server\'s own mail is used, which many mail systems treat as spam. Connect the firm\'s mail server below.' );
}

/* ---------- 2.42.0: "Email isn't set up yet": the forms ask visitors to email instead ----------
   The tick box below. While on, the form handlers (inc/forms.php, inc/jobs.php, inc/subscribers.php) save and
   send nothing, and the pages get SKRINE_FORMS.paused (the address per form) so js/forms.js and js/job.js
   can say where to email on Submit. */
function skrine_forms_paused() {
	return '1' === get_option( 'skrine_forms_paused', '' );
}
// the address a visitor is asked to email for a form: the first of that form's recipients
function skrine_paused_email( $form, $job_id = 0 ) {
	if ( 'skrine_apply' === $form ) {
		$to = function_exists( 'skrine_apply_recipients' ) ? skrine_apply_recipients( $job_id ) : array();
	} else {
		$key = 'skrine_unsubscribe' === $form ? 'skrine_subscribe' : $form;
		$to  = function_exists( 'skrine_form_recipients' ) ? skrine_form_recipients( $key ) : array();
	}
	return $to ? (string) $to[0] : (string) get_option( 'admin_email' );
}
// the message the form handlers answer with while paused (for a page still showing an older copy)
function skrine_paused_message( $form, $job_id = 0 ) {
	$to = skrine_paused_email( $form, $job_id );
	$lead = array(
		'skrine_apply'       => 'Online applications are temporarily unavailable. Please email your application, with your CV attached, to ',
		'skrine_subscribe'   => 'Online sign-up is temporarily unavailable. To subscribe to our legal updates, please email ',
		'skrine_unsubscribe' => 'Unsubscribing by typing your address is temporarily unavailable. To unsubscribe, please email ',
	);
	return ( isset( $lead[ $form ] ) ? $lead[ $form ] : 'Our online form is temporarily unavailable. Please email us at ' ) . $to . '.';
}
// the pages: SKRINE_FORMS.paused, merged with the other form settings (after inc/forms.php's, priority 5)
add_action( 'wp_head', function () {
	if ( is_admin() || ! skrine_forms_paused() ) {
		return;
	}
	$paused = array();
	foreach ( array( 'skrine_enquiry', 'skrine_subscribe', 'skrine_unsubscribe', 'skrine_apply' ) as $f ) {
		$paused[ $f ] = skrine_paused_email( $f );
	}
	echo '<script>window.SKRINE_FORMS = Object.assign(window.SKRINE_FORMS || {}, ' . wp_json_encode( array( 'paused' => $paused ) ) . ");</script>\n";
}, 6 );

/* ---------- Skrine → Email & forms ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'Email & forms', 'Email & forms', 'manage_options', 'skrine-email', 'skrine_email_page' );
}, 21 );

add_action( 'admin_init', function () {
	$list = function ( $v ) {
		return implode( ', ', skrine_emails( $v ) );
	};
	register_setting( 'skrine_email', 'skrine_apply_to', array(
		'type'              => 'string',
		'default'           => skrine_default_apply_to(),
		'sanitize_callback' => function ( $v ) {
			$ok = skrine_emails( $v );
			if ( ! $ok ) {
				add_settings_error( 'skrine_apply_to', 'skrine_apply_to', 'Please enter at least one valid email address for job applications.' );
				return get_option( 'skrine_apply_to', skrine_default_apply_to() );
			}
			return implode( ', ', $ok );
		},
	) );
	register_setting( 'skrine_email', 'skrine_enquiry_to', array( 'type' => 'string', 'default' => '', 'sanitize_callback' => $list ) );
	register_setting( 'skrine_email', 'skrine_subscribe_to', array( 'type' => 'string', 'default' => '', 'sanitize_callback' => $list ) );
	// 2.42.0: "Email isn't set up yet": the forms ask visitors to email instead (skrine_forms_paused())
	register_setting( 'skrine_email', 'skrine_forms_paused', array(
		'type'              => 'string',
		'default'           => '',
		'sanitize_callback' => function ( $v ) {
			return empty( $v ) ? '' : '1';
		},
	) );
	register_setting( 'skrine_email', 'skrine_smtp', array(
		'type'              => 'array',
		'default'           => skrine_smtp_defaults(),
		'sanitize_callback' => function ( $v ) {
			$v   = is_array( $v ) ? $v : array();
			$old = wp_parse_args( (array) get_option( 'skrine_smtp', array() ), skrine_smtp_defaults() );
			$out = array(
				'on'        => empty( $v['on'] ) ? '' : '1',
				'host'      => isset( $v['host'] ) ? preg_replace( '/[^a-z0-9.\-]/i', '', $v['host'] ) : '',
				'port'      => isset( $v['port'] ) ? (string) min( 65535, max( 1, absint( $v['port'] ) ) ) : '587',
				'secure'    => isset( $v['secure'] ) && in_array( $v['secure'], array( 'tls', 'ssl', 'none' ), true ) ? $v['secure'] : 'tls',
				'auth'      => empty( $v['auth'] ) ? '' : '1',
				'user'      => isset( $v['user'] ) ? sanitize_text_field( wp_unslash( $v['user'] ) ) : '',
				'from'      => isset( $v['from'] ) && is_email( trim( $v['from'] ) ) ? trim( $v['from'] ) : '',
				'from_name' => isset( $v['from_name'] ) ? sanitize_text_field( wp_unslash( $v['from_name'] ) ) : '',
				'pass'      => $old['pass'],
			);
			// a new password replaces the saved one; empty keeps it; "forget" clears it
			if ( ! empty( $v['pass_clear'] ) ) {
				$out['pass'] = '';
			} elseif ( isset( $v['pass'] ) && '' !== $v['pass'] ) {
				$out['pass'] = skrine_secret_seal( (string) wp_unslash( $v['pass'] ) );
			}
			if ( $out['on'] && '' === $out['host'] ) {
				add_settings_error( 'skrine_smtp', 'skrine_smtp_host', 'Please enter the mail server (SMTP host), or switch sending through the mail server off.' );
			}
			return $out;
		},
	) );
} );

function skrine_email_page() {
	$o      = wp_parse_args( (array) get_option( 'skrine_smtp', array() ), skrine_smtp_defaults() );
	$status = skrine_mail_status();
	$locked = ( defined( 'SKRINE_SMTP_HOST' ) && SKRINE_SMTP_HOST ) || skrine_smtp_plugin();
	$err    = get_option( 'skrine_mail_last_error', '' );
	$test   = isset( $_GET['skrine_test'] ) ? sanitize_key( $_GET['skrine_test'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$me     = wp_get_current_user();
	?>
	<div class="wrap skrine-email-page">
		<h1>Email &amp; forms</h1>
		<?php settings_errors(); ?>
		<?php if ( 'sent' === $test ) : ?>
			<div class="notice notice-success is-dismissible"><p>Test email sent. Check the inbox (and the junk folder) of the address you entered.</p></div>
		<?php elseif ( 'enquiry_sent' === $test ) : ?>
			<div class="notice notice-success"><p>The test enquiry email was sent. Check the inbox (and Junk) of the address you typed.</p></div>
		<?php elseif ( 'subscriber_sent' === $test ) : ?>
			<div class="notice notice-success"><p>The test subscriber email was sent. Check the inbox (and Junk) of the address you typed.</p></div>
		<?php elseif ( 'pupil_sent' === $test ) : ?>
			<div class="notice notice-success"><p>The test Pupil application email was sent. Check the inbox (and Junk) of the address you typed.</p></div>
		<?php elseif ( 'failed' === $test ) : ?>
			<div class="notice notice-error"><p>The test email could not be sent. <?php echo esc_html( $err ? 'The mail server said: ' . preg_replace( '/^[^—]*— /', '', $err ) : '' ); ?></p></div>
		<?php endif; ?>

		<div class="skrine-mail-status is-<?php echo esc_attr( $status[0] ); ?>">
			<span class="dashicons dashicons-<?php echo 'ok' === $status[0] ? 'yes-alt' : 'warning'; ?>" aria-hidden="true"></span>
			<p><strong>Sending:</strong> <?php echo esc_html( $status[1] ); ?></p>
		</div>
		<?php if ( $err && 'failed' !== $test ) : ?>
			<p class="description" style="color:#b32d2e">Last sending error: <?php echo esc_html( $err ); ?></p>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'skrine_email' ); ?>

			<h2>Where form emails go</h2>
			<p>Each submission is also kept in wp-admin, so nothing is lost if an email doesn't arrive. Several addresses: separate them with commas.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Email isn't set up yet</th>
					<td>
						<label><input type="checkbox" name="skrine_forms_paused" value="1" <?php checked( '1', get_option( 'skrine_forms_paused', '' ) ); ?>>
							Ask visitors to email us instead of sending the forms</label>
						<p class="description">While ticked, the Contact form, job applications, the Subscribe form and the Unsubscribe page send nothing and save nothing.
							When a visitor presses Submit, the form says the online form is temporarily unavailable and shows the address to email,
							already filled in with what they typed: Contact enquiries and New subscribers use the addresses below
							(the first one, if several), job applications use the role's own address (or Job applications below).
							The unsubscribe link inside an email still works. Untick this once the test email below arrives, then purge the cache.</p>
						<?php if ( '1' === get_option( 'skrine_forms_paused', '' ) ) : ?>
							<p style="color:#b32d2e"><strong>On:</strong> the website's forms are asking visitors to email
								<?php echo esc_html( implode( ', ', array_unique( array_filter( array( skrine_paused_email( 'skrine_enquiry' ), skrine_paused_email( 'skrine_subscribe' ), skrine_paused_email( 'skrine_apply' ) ) ) ) ) ); ?>.</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_apply_to">Job applications</label></th>
					<td>
						<input type="text" class="regular-text" id="skrine_apply_to" name="skrine_apply_to" value="<?php echo esc_attr( get_option( 'skrine_apply_to', skrine_default_apply_to() ) ); ?>">
						<p class="description">Applications sent with the online form arrive here with the CV attached, and are kept under
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=skrine_application' ) ); ?>">Jobs → Applications</a>.
							Roles applied for by email show the first address here to candidates. A role can use a different address (on the role's edit screen).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_enquiry_to">Contact Us enquiries</label></th>
					<td>
						<input type="text" class="regular-text" id="skrine_enquiry_to" name="skrine_enquiry_to" value="<?php echo esc_attr( get_option( 'skrine_enquiry_to', '' ) ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
						<p class="description">The "How can we help?" form. Empty: the site admin's address. Kept under
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=skrine_enquiry' ) ); ?>">Forms → Enquiries</a>; reply straight from the email.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_subscribe_to">New subscribers</label></th>
					<td>
						<input type="text" class="regular-text" id="skrine_subscribe_to" name="skrine_subscribe_to" value="<?php echo esc_attr( get_option( 'skrine_subscribe_to', '' ) ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
						<p class="description">Told about each new sign-up on the Subscribe page. The list: <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=skrine_subscriber' ) ); ?>">Forms → Subscribers</a>.
							Alert emails to subscribers: <a href="<?php echo esc_url( admin_url( 'admin.php?page=skrine-alert-emails' ) ); ?>">Forms → Alert emails</a>.</p>
					</td>
				</tr>
			</table>

			<h2>Sending (SMTP)</h2>
			<p>Connect the firm's mail server so the website's emails arrive reliably and come from a Skrine address. Your IT team can give you these details.</p>
			<?php if ( $locked ) : ?>
				<p class="notice notice-info inline" style="padding:8px 12px"><?php echo esc_html( $status[1] ); ?></p>
			<?php endif; ?>
			<table class="form-table skrine-smtp" role="presentation"<?php echo $locked ? ' style="opacity:.6"' : ''; ?>>
				<tr>
					<th scope="row">Send through the mail server</th>
					<td><label class="skrine-toggle"><input type="checkbox" role="switch" name="skrine_smtp[on]" value="1" <?php checked( $o['on'], '1' ); ?>><span class="skrine-toggle-track" aria-hidden="true"></span><span class="skrine-toggle-off">Off</span><span class="skrine-toggle-on">On</span></label></td>
				</tr>
				<tr>
					<th scope="row">Fill in for</th>
					<td>
						<button type="button" class="button" data-smtp-preset="smtp.office365.com|587|tls">Microsoft 365 / Outlook</button>
						<button type="button" class="button" data-smtp-preset="smtp.gmail.com|587|tls">Google Workspace</button>
						<p class="description">Fills in the server, port and encryption. Then enter the mailbox and its password below.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_smtp_host">Mail server (SMTP host)</label></th>
					<td><input type="text" class="regular-text" id="skrine_smtp_host" name="skrine_smtp[host]" value="<?php echo esc_attr( $o['host'] ); ?>" placeholder="smtp.office365.com" autocomplete="off"></td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_smtp_port">Port</label></th>
					<td><input type="number" class="small-text" id="skrine_smtp_port" name="skrine_smtp[port]" value="<?php echo esc_attr( $o['port'] ); ?>" min="1" max="65535">
						<p class="description">Usually 587 with TLS, or 465 with SSL.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_smtp_secure">Encryption</label></th>
					<td><select id="skrine_smtp_secure" name="skrine_smtp[secure]">
						<option value="tls" <?php selected( $o['secure'], 'tls' ); ?>>TLS (recommended)</option>
						<option value="ssl" <?php selected( $o['secure'], 'ssl' ); ?>>SSL</option>
						<option value="none" <?php selected( $o['secure'], 'none' ); ?>>None</option>
					</select></td>
				</tr>
				<tr>
					<th scope="row">Sign in</th>
					<td><label><input type="checkbox" name="skrine_smtp[auth]" value="1" <?php checked( $o['auth'], '1' ); ?>> The server needs a username and password (almost always)</label></td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_smtp_user">Username</label></th>
					<td><input type="text" class="regular-text" id="skrine_smtp_user" name="skrine_smtp[user]" value="<?php echo esc_attr( $o['user'] ); ?>" placeholder="website@skrine.com" autocomplete="off">
						<p class="description">Usually the mailbox's full email address.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_smtp_pass">Password</label></th>
					<td>
						<input type="password" class="regular-text" id="skrine_smtp_pass" name="skrine_smtp[pass]" value="" autocomplete="new-password" placeholder="<?php echo $o['pass'] ? esc_attr( '•••••••• (saved; type a new one to change it)' ) : ''; ?>">
						<?php if ( $o['pass'] ) : ?>
							<label style="margin-left:8px"><input type="checkbox" name="skrine_smtp[pass_clear]" value="1"> Forget the saved password</label>
						<?php endif; ?>
						<p class="description">Kept encrypted and never shown again. With Microsoft 365 or Google and two-step sign-in, use an app password, or ask IT to allow SMTP sign-in for this mailbox.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_smtp_from">Send from (email)</label></th>
					<td><input type="email" class="regular-text" id="skrine_smtp_from" name="skrine_smtp[from]" value="<?php echo esc_attr( $o['from'] ); ?>" placeholder="<?php echo esc_attr( $o['user'] ? $o['user'] : 'website@skrine.com' ); ?>">
						<p class="description">Empty: the username above. Microsoft 365 and Google only send from the signed-in mailbox (or one it may send as).</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_smtp_from_name">Send from (name)</label></th>
					<td><input type="text" class="regular-text" id="skrine_smtp_from_name" name="skrine_smtp[from_name]" value="<?php echo esc_attr( $o['from_name'] ); ?>" placeholder="Skrine"></td>
				</tr>
			</table>
			<?php
			// spam protection: reCAPTCHA keys (inc/recaptcha.php)
			if ( function_exists( 'skrine_recaptcha_fields' ) ) {
				skrine_recaptcha_fields();
			}
			?>
			<?php submit_button( 'Save' ); ?>
		</form>

		<h2>Send a test email</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="skrine_mail_test">
			<?php wp_nonce_field( 'skrine_mail_test' ); ?>
			<p><label for="skrine_test_to">Send to</label>
				<input type="email" class="regular-text" id="skrine_test_to" name="to" value="<?php echo esc_attr( $me->user_email ); ?>" required>
				<?php submit_button( 'Send test email', 'secondary', 'submit', false ); ?></p>
			<p class="description">Save the settings above first. The test is sent the way every website email is sent.</p>
		</form>

		<?php /* 2.45.0: the Contact Us enquiry email, with made-up details (inc/forms.php) */ ?>
		<h2>Send a test enquiry email</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="skrine_enquiry_test">
			<?php wp_nonce_field( 'skrine_enquiry_test' ); ?>
			<p><label for="skrine_enquiry_test_to">Send to</label>
				<input type="email" class="regular-text" id="skrine_enquiry_test_to" name="to" value="<?php echo esc_attr( $me->user_email ); ?>" required>
				<?php submit_button( 'Send test enquiry email', 'secondary', 'submit', false ); ?></p>
			<p class="description">Shows how a Contact Us enquiry arrives, using made-up details. It goes only to the address above:
				real enquiries still go to the addresses under "Where form emails go", and nothing is saved.</p>
		</form>

		<?php /* 2.46.0: the email to BDC about a new subscriber, with made-up details (inc/forms.php) */ ?>
		<h2>Send a test subscriber email</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="skrine_subscriber_test">
			<?php wp_nonce_field( 'skrine_subscriber_test' ); ?>
			<p><label for="skrine_subscriber_test_to">Send to</label>
				<input type="email" class="regular-text" id="skrine_subscriber_test_to" name="to" value="<?php echo esc_attr( $me->user_email ); ?>" required>
				<?php submit_button( 'Send test subscriber email', 'secondary', 'submit', false ); ?></p>
			<p class="description">Shows how the "New Subscriber" email arrives, using made-up details. It goes only to the address above:
				nothing is saved, the list is not changed and the "New subscribers" addresses get nothing.</p>
		</form>

		<?php /* 2.44.0: the Pupil application email, with made-up details (inc/jobs.php) */ ?>
		<h2>Send a test Pupil application email</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="skrine_pupil_test">
			<?php wp_nonce_field( 'skrine_pupil_test' ); ?>
			<p><label for="skrine_pupil_test_to">Send to</label>
				<input type="email" class="regular-text" id="skrine_pupil_test_to" name="to" value="<?php echo esc_attr( $me->user_email ); ?>" required>
				<?php submit_button( 'Send test Pupil email', 'secondary', 'submit', false ); ?></p>
			<p class="description">Shows how HR receives a Pupil application, using made-up details and a sample file. It goes only to the address above:
				real applications still go to the address under Jobs → Pupil → "Applications go to", so nothing is missed while you test.</p>
		</form>
	</div>
	<script>
	document.querySelectorAll("[data-smtp-preset]").forEach(function (b) {
		b.addEventListener("click", function () {
			var p = b.getAttribute("data-smtp-preset").split("|");
			document.getElementById("skrine_smtp_host").value = p[0];
			document.getElementById("skrine_smtp_port").value = p[1];
			document.getElementById("skrine_smtp_secure").value = p[2];
			var on = document.querySelector('input[name="skrine_smtp[on]"]');
			if (on) on.checked = true;
			document.getElementById("skrine_smtp_user").focus();
		});
	});
	</script>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false !== strpos( $hook, 'skrine-email' ) || false !== strpos( $hook, 'skrine-alert-emails' ) ) {
		wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
	}
} );

/* the test email */
add_action( 'admin_post_skrine_mail_test', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'skrine_mail_test' );
	$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
	$ok = false;
	if ( is_email( $to ) ) {
		$body = function_exists( 'skrine_email_html' ) ? skrine_email_html( array(
			'preheader' => 'The website can send email.',
			'eyebrow'   => 'Test email',
			'title'     => 'The website can send email',
			'body'      => '<p>This test was sent from ' . esc_html( home_url( '/' ) ) . ' on ' . esc_html( current_time( 'j F Y, g:i a' ) ) . '. Form emails, job applications and alert emails will be sent the same way.</p>',
		) ) : 'This test was sent from ' . home_url( '/' ) . '.';
		$ok = wp_mail( $to, 'Skrine website: test email', $body, function_exists( 'skrine_email_html' ) ? array( 'Content-Type: text/html; charset=UTF-8' ) : array() );
		if ( $ok ) {
			delete_option( 'skrine_mail_last_error' );
		}
	}
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-email&skrine_test=' . ( $ok ? 'sent' : 'failed' ) ) );
	exit;
} );
