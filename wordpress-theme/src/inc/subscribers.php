<?php
/**
 * Subscribers and alert emails.
 *
 * - Subscribe page (inc/forms.php keeps each sign-up under Forms → Subscribers): each subscriber gets a
 *   private link key, a welcome email, and from then on an email for each new alert.
 * - Alerts: "Email to subscribers" on the alert's edit screen (ticked for a new alert). When the alert is
 *   published, the email goes out in the background, a few dozen at a time, one email per subscriber
 *   (nobody sees anyone else's address). The box shows how far it got; a published alert that wasn't
 *   emailed can be sent from there, and the email can be previewed and sent as a test first.
 * - Every email has an unsubscribe link (unsubscribe.html?u=<key>, js/unsubscribe.js) and the
 *   List-Unsubscribe headers, so mail apps show their own one-click "Unsubscribe".
 * - Unsubscribe page without a link key: the person enters their address and is emailed a link to
 *   confirm, so nobody can take someone else off the list.
 * - Forms → Alert emails: switch alert emails and welcome emails on or off, the subject line, the
 *   footer; the latest sends; the number of subscribers; download the list (CSV).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- settings ---------- */
function skrine_alert_mail_options() {
	return wp_parse_args( (array) get_option( 'skrine_alert_mail', array() ), array(
		'on'      => '1',
		'welcome' => '1',
		'subject' => 'Skrine Legal Update: {title}',
		'footer'  => "Skrine, Level 8, Wisma UOA Damansara, 50 Jalan Dungun, Damansara Heights, 50490 Kuala Lumpur, Malaysia.\nThese updates are intended to provide general information and are not to be taken as legal advice.",
	) );
}

/* ---------- subscribers ---------- */
function skrine_sub_key( $id ) {
	$key = (string) get_post_meta( $id, '_skrine_token', true );
	if ( strlen( $key ) < 32 ) {
		$key = wp_generate_password( 40, false );
		update_post_meta( $id, '_skrine_token', $key );
	}
	return $key;
}

function skrine_sub_by_key( $key ) {
	$key = preg_replace( '/[^A-Za-z0-9]/', '', (string) $key );
	if ( strlen( $key ) < 32 ) {
		return 0;
	}
	$ids = get_posts( array(
		'post_type'   => 'skrine_subscriber',
		'post_status' => 'any',
		'meta_key'    => '_skrine_token',
		'meta_value'  => $key,
		'fields'      => 'ids',
		'numberposts' => 1,
	) );
	return $ids ? (int) $ids[0] : 0;
}

function skrine_sub_active( $id ) {
	return 'unsubscribed' !== get_post_meta( $id, '_skrine_status', true );
}

function skrine_sub_name( $id ) {
	$d = get_post_meta( $id, '_skrine_form', true );
	return is_array( $d ) && ! empty( $d['first_name'] ) ? $d['first_name'] : '';
}

function skrine_unsub_url( $id ) {
	return add_query_arg( 'u', skrine_sub_key( $id ), home_url( 'unsubscribe.html' ) );
}
function skrine_unsub_oneclick_url( $id ) {
	return add_query_arg( array( 'action' => 'skrine_unsub_oneclick', 'u' => skrine_sub_key( $id ) ), admin_url( 'admin-ajax.php' ) );
}

/* active subscribers after a given one, in order (for sending a few at a time) */
function skrine_sub_ids_after( $after, $limit ) {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON ( m.post_id = p.ID AND m.meta_key = '_skrine_status' )
		 WHERE p.post_type = 'skrine_subscriber' AND p.post_status IN ( 'private', 'publish' ) AND ( m.meta_value IS NULL OR m.meta_value <> 'unsubscribed' ) AND p.ID > %d
		 ORDER BY p.ID ASC LIMIT %d",
		$after,
		$limit
	) ) );
}
function skrine_sub_count() {
	global $wpdb;
	return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON ( m.post_id = p.ID AND m.meta_key = '_skrine_status' )
		 WHERE p.post_type = 'skrine_subscriber' AND p.post_status IN ( 'private', 'publish' ) AND ( m.meta_value IS NULL OR m.meta_value <> 'unsubscribed' )"
	);
}

// a new sign-up (inc/forms.php): active, with its link key, and welcomed
add_action( 'skrine_form_received', function ( $form, $data, $post_id ) {
	if ( 'skrine_subscribe' !== $form ) {
		return;
	}
	update_post_meta( $post_id, '_skrine_status', 'active' );
	update_post_meta( $post_id, '_skrine_since', current_time( 'mysql' ) );
	skrine_sub_key( $post_id );
	skrine_send_welcome( $post_id );
}, 10, 3 );

// someone who had unsubscribed signs up again
add_action( 'skrine_subscriber_returned', function ( $id ) {
	update_post_meta( $id, '_skrine_status', 'active' );
	update_post_meta( $id, '_skrine_since', current_time( 'mysql' ) );
	delete_post_meta( $id, '_skrine_unsub_at' );
	skrine_send_welcome( $id );
} );

function skrine_unsubscribe( $id, $how ) {
	update_post_meta( $id, '_skrine_status', 'unsubscribed' );
	update_post_meta( $id, '_skrine_unsub_at', current_time( 'mysql' ) . ' (' . $how . ')' );
}

/* ---------- the email: one design for every email to subscribers ---------- */
/**
 * $a: preheader (the grey line mail apps show beside the subject), eyebrow, title, meta (date · authors),
 *     image (URL), body (HTML), button ( array( label, url ) ), unsub (URL), note (a line above the footer)
 */
function skrine_email_html( $a ) {
	$a    = wp_parse_args( $a, array( 'preheader' => '', 'eyebrow' => '', 'title' => '', 'meta' => '', 'image' => '', 'body' => '', 'button' => null, 'unsub' => '', 'note' => '' ) );
	$opt  = skrine_alert_mail_options();
	$red  = '#c32030';
	$ink  = '#1d1d1f';
	$soft = '#55585e';
	$serif = "Merriweather, Georgia, 'Times New Roman', serif";
	$sans  = "Karla, 'Helvetica Neue', Arial, sans-serif";
	$logo  = get_template_directory_uri() . '/images/skrine-logo.png';
	$body  = preg_replace( '#<p>#', '<p style="margin:0 0 16px;font:400 16px/1.65 ' . $sans . ';color:' . $soft . '">', (string) $a['body'] );
	$foot  = array_map( 'esc_html', array_filter( array_map( 'trim', explode( "\n", (string) $opt['footer'] ) ) ) );

	ob_start();
	?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title><?php echo esc_html( wp_strip_all_tags( $a['title'] ) ); ?></title>
</head>
<body style="margin:0;padding:0;background:#ecedf0;-webkit-text-size-adjust:100%">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#ecedf0"><?php echo esc_html( $a['preheader'] ); ?>&#8199;&#65279;&#847;&#8199;&#65279;&#847;</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#ecedf0">
<tr><td align="center" style="padding:28px 12px">
	<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px">
		<tr><td style="padding:0 4px 18px">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="text-decoration:none"><img src="<?php echo esc_url( $logo ); ?>" width="120" height="24" alt="SKRINE" style="display:block;border:0;width:120px;height:auto;font:700 22px/1 <?php echo esc_attr( $serif ); ?>;letter-spacing:3px;color:<?php echo esc_attr( $red ); ?>"></a>
		</td></tr>
		<tr><td style="background:#ffffff;border-radius:16px;overflow:hidden">
			<?php if ( $a['image'] ) : ?>
			<img src="<?php echo esc_url( $a['image'] ); ?>" width="600" alt="" style="display:block;width:100%;height:auto;border:0;border-radius:16px 16px 0 0">
			<?php endif; ?>
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
				<tr><td style="padding:36px 40px 12px">
					<?php if ( $a['eyebrow'] ) : ?>
					<p style="margin:0 0 14px;font:700 12px/1.4 <?php echo esc_attr( $sans ); ?>;letter-spacing:2.4px;text-transform:uppercase;color:<?php echo esc_attr( $red ); ?>"><?php echo esc_html( $a['eyebrow'] ); ?></p>
					<?php endif; ?>
					<h1 style="margin:0 0 14px;font:700 26px/1.3 <?php echo esc_attr( $serif ); ?>;color:<?php echo esc_attr( $ink ); ?>"><?php echo esc_html( $a['title'] ); ?></h1>
					<?php if ( $a['meta'] ) : ?>
					<p style="margin:0 0 22px;font:700 13px/1.5 <?php echo esc_attr( $sans ); ?>;color:#8a8d93"><?php echo esc_html( $a['meta'] ); ?></p>
					<?php endif; ?>
					<?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts ?>
				</td></tr>
				<?php if ( $a['button'] ) : ?>
				<tr><td style="padding:6px 40px 40px">
					<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
						<td style="border-radius:999px;background:<?php echo esc_attr( $red ); ?>">
							<a href="<?php echo esc_url( $a['button'][1] ); ?>" style="display:inline-block;padding:14px 28px;font:700 15px/1 <?php echo esc_attr( $sans ); ?>;color:#ffffff;text-decoration:none;border-radius:999px"><?php echo esc_html( $a['button'][0] ); ?> &rarr;</a>
						</td>
					</tr></table>
				</td></tr>
				<?php else : ?>
				<tr><td style="padding:0 0 24px"></td></tr>
				<?php endif; ?>
			</table>
		</td></tr>
		<tr><td style="padding:22px 16px 0;font:400 12.5px/1.65 <?php echo esc_attr( $sans ); ?>;color:#7a7d83;text-align:center">
			<?php if ( $a['note'] ) : ?>
			<p style="margin:0 0 10px"><?php echo esc_html( $a['note'] ); ?></p>
			<?php endif; ?>
			<?php foreach ( $foot as $line ) : ?>
			<p style="margin:0 0 6px"><?php echo $line; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></p>
			<?php endforeach; ?>
			<?php if ( $a['unsub'] ) : ?>
			<p style="margin:12px 0 0"><a href="<?php echo esc_url( $a['unsub'] ); ?>" style="color:#7a7d83;text-decoration:underline">Unsubscribe</a> &nbsp;·&nbsp; <a href="<?php echo esc_url( home_url( 'alerts.html' ) ); ?>" style="color:#7a7d83;text-decoration:underline">All alerts</a></p>
			<?php endif; ?>
		</td></tr>
	</table>
</td></tr>
</table>
</body>
</html>
	<?php
	return trim( ob_get_clean() );
}

/* the plain-text version that goes with each HTML email */
function skrine_email_text( $a ) {
	$lines = array_filter( array(
		isset( $a['eyebrow'] ) ? strtoupper( $a['eyebrow'] ) : '',
		isset( $a['title'] ) ? $a['title'] : '',
		isset( $a['meta'] ) ? $a['meta'] : '',
	) );
	$text  = implode( "\n", $lines ) . "\n\n";
	$text .= trim( html_entity_decode( wp_strip_all_tags( str_replace( '</p>', "</p>\n\n", isset( $a['body'] ) ? $a['body'] : '' ) ), ENT_QUOTES, 'UTF-8' ) ) . "\n\n";
	if ( ! empty( $a['button'] ) ) {
		$text .= $a['button'][0] . ': ' . $a['button'][1] . "\n\n";
	}
	$text .= "--\n" . skrine_alert_mail_options()['footer'] . "\n";
	if ( ! empty( $a['unsub'] ) ) {
		$text .= 'Unsubscribe: ' . $a['unsub'] . "\n";
	}
	return $text;
}

/* send one designed email (HTML with a plain-text version) */
function skrine_send_designed( $to, $subject, $a, $headers = array() ) {
	$GLOBALS['skrine_mail_alt'] = skrine_email_text( $a );
	$ok = wp_mail( $to, $subject, skrine_email_html( $a ), array_merge( array( 'Content-Type: text/html; charset=UTF-8' ), $headers ) );
	unset( $GLOBALS['skrine_mail_alt'] );
	return $ok;
}
add_action( 'phpmailer_init', function ( $phpmailer ) {
	if ( ! empty( $GLOBALS['skrine_mail_alt'] ) ) {
		$phpmailer->AltBody = $GLOBALS['skrine_mail_alt'];
	}
}, 20 );

/* the headers that let mail apps offer their own "Unsubscribe" (one click) */
function skrine_unsub_headers( $id ) {
	return array(
		'List-Unsubscribe: <' . skrine_unsub_oneclick_url( $id ) . '>',
		'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
	);
}

/* ---------- welcome email ---------- */
function skrine_send_welcome( $id ) {
	if ( ! skrine_alert_mail_options()['welcome'] ) {
		return;
	}
	$email = (string) get_post_meta( $id, '_skrine_email', true );
	if ( ! is_email( $email ) ) {
		return;
	}
	$name = skrine_sub_name( $id );
	skrine_send_designed( $email, 'Welcome to Skrine\'s legal updates', array(
		'preheader' => 'You will receive our legal alerts by email.',
		'eyebrow'   => 'Subscription confirmed',
		'title'     => 'Thank you for subscribing' . ( $name ? ', ' . $name : '' ),
		'body'      => '<p>You will now receive Skrine\'s legal alerts by email: new laws, regulations and decisions across our practice areas, as soon as they are published.</p>'
			. '<p>If you did not sign up, or change your mind, you can unsubscribe at any time with the link at the foot of every email.</p>',
		'button'    => array( 'Read the latest alerts', home_url( 'alerts.html' ) ),
		'unsub'     => skrine_unsub_url( $id ),
		'note'      => 'You are receiving this because ' . $email . ' was subscribed on our website.',
	), skrine_unsub_headers( $id ) );
}

/* ---------- the alert email ---------- */
function skrine_alert_email( $alert_id, $sub_id = 0 ) {
	$p       = get_post( $alert_id );
	$opt     = skrine_alert_mail_options();
	$topic   = skrine_term( $alert_id, 'skrine_topic' );
	$label   = skrine_meta( $alert_id, 'label' );
	$authors = skrine_lines( skrine_meta( $alert_id, 'authors' ) );
	$summary = trim( $p->post_excerpt ) !== '' ? $p->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $p->post_content ) ), 60, '…' );
	$image   = get_post_thumbnail_id( $alert_id ) ? (string) wp_get_attachment_image_url( get_post_thumbnail_id( $alert_id ), 'large' ) : '';
	$a       = array(
		'preheader' => wp_trim_words( $summary, 22, '…' ),
		'eyebrow'   => $label ? $label : ( $topic ? $topic : 'Legal update' ),
		'title'     => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
		'meta'      => implode( ' · ', array_filter( array( get_the_date( 'j F Y', $p ), $authors ? 'By ' . implode( ', ', $authors ) : '' ) ) ),
		'image'     => $image,
		'body'      => '<p>' . esc_html( $summary ) . '</p>',
		'button'    => array( 'Read the alert', get_permalink( $p ) ),
		'unsub'     => $sub_id ? skrine_unsub_url( $sub_id ) : home_url( 'unsubscribe.html' ),
		'note'      => 'You are receiving this because you subscribed to Skrine\'s legal updates.',
	);
	$subject = str_replace( '{title}', $a['title'], $opt['subject'] );
	return array( $subject, $a );
}

/* ---------- sending to everyone, a few at a time in the background ---------- */
function skrine_alert_mail_queue( $alert_id ) {
	update_post_meta( $alert_id, '_skrine_mail_state', 'sending' );
	update_post_meta( $alert_id, '_skrine_mail_cursor', 0 );
	update_post_meta( $alert_id, '_skrine_mail_sent', 0 );
	update_post_meta( $alert_id, '_skrine_mail_failed', 0 );
	update_post_meta( $alert_id, '_skrine_mail_started', current_time( 'mysql' ) );
	wp_schedule_single_event( time(), 'skrine_alert_mail_batch', array( (int) $alert_id ) );
	spawn_cron();
}

add_action( 'skrine_alert_mail_batch', function ( $alert_id ) {
	$alert_id = (int) $alert_id;
	if ( 'sending' !== get_post_meta( $alert_id, '_skrine_mail_state', true ) || get_transient( 'skrine_mail_lock_' . $alert_id ) ) {
		return;
	}
	set_transient( 'skrine_mail_lock_' . $alert_id, 1, 5 * MINUTE_IN_SECONDS );
	list( $subject, $a ) = skrine_alert_email( $alert_id );
	$cursor = (int) get_post_meta( $alert_id, '_skrine_mail_cursor', true );
	$sent   = (int) get_post_meta( $alert_id, '_skrine_mail_sent', true );
	$failed = (int) get_post_meta( $alert_id, '_skrine_mail_failed', true );
	$ids    = skrine_sub_ids_after( $cursor, 40 );
	foreach ( $ids as $sid ) {
		$email = (string) get_post_meta( $sid, '_skrine_email', true );
		if ( is_email( $email ) ) {
			$a['unsub'] = skrine_unsub_url( $sid );
			if ( skrine_send_designed( $email, $subject, $a, skrine_unsub_headers( $sid ) ) ) {
				$sent++;
			} else {
				$failed++;
			}
		}
		$cursor = $sid;
		update_post_meta( $alert_id, '_skrine_mail_cursor', $cursor );
	}
	update_post_meta( $alert_id, '_skrine_mail_sent', $sent );
	update_post_meta( $alert_id, '_skrine_mail_failed', $failed );
	delete_transient( 'skrine_mail_lock_' . $alert_id );
	if ( count( $ids ) === 40 ) {
		wp_schedule_single_event( time() + 30, 'skrine_alert_mail_batch', array( $alert_id ) );
	} else {
		update_post_meta( $alert_id, '_skrine_mail_state', 'done' );
		update_post_meta( $alert_id, '_skrine_mail_done', current_time( 'mysql' ) );
	}
} );

// published with "Email to subscribers" ticked: send (once)
add_action( 'wp_after_insert_post', function ( $post_id, $post, $update, $before ) {
	if ( 'skrine_alert' !== $post->post_type || 'publish' !== $post->post_status || ( $before && 'publish' === $before->post_status ) ) {
		return;
	}
	if ( '1' !== (string) get_post_meta( $post_id, '_sk_notify', true ) || get_post_meta( $post_id, '_skrine_mail_state', true ) || ! skrine_alert_mail_options()['on'] ) {
		return;
	}
	skrine_alert_mail_queue( $post_id );
}, 10, 4 );

/* ---------- the alert's edit screen: Email to subscribers ---------- */
add_action( 'add_meta_boxes_skrine_alert', function () {
	add_meta_box( 'skrine_alert_mail', 'Email to subscribers', 'skrine_alert_mail_box', 'skrine_alert', 'side', 'high' );
} );

function skrine_alert_mail_box( $post ) {
	wp_nonce_field( 'skrine_alert_mail', 'skrine_alert_mail_nonce' );
	$state = get_post_meta( $post->ID, '_skrine_mail_state', true );
	$count = skrine_sub_count();
	$opt   = skrine_alert_mail_options();
	$link  = function ( $do, $label, $class = 'button' ) use ( $post ) {
		return '<a class="' . $class . '" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=skrine_alert_mail&do=' . $do . '&id=' . $post->ID ), 'skrine_alert_mail_' . $post->ID ) ) . '"' . ( 'preview' === $do ? ' target="_blank"' : '' ) . '>' . esc_html( $label ) . '</a>';
	};
	if ( ! $opt['on'] ) {
		echo '<p>Legal Update emails are switched off in <a href="' . esc_url( admin_url( 'admin.php?page=skrine-alert-emails' ) ) . '">Forms → Alert emails</a>.</p>';
	} elseif ( 'sending' === $state ) {
		echo '<p><strong>Sending…</strong> ' . (int) get_post_meta( $post->ID, '_skrine_mail_sent', true ) . ' of about ' . (int) $count . ' sent so far.</p>';
	} elseif ( 'done' === $state ) {
		$failed = (int) get_post_meta( $post->ID, '_skrine_mail_failed', true );
		echo '<p><span class="dashicons dashicons-yes-alt" style="color:#00a32a" aria-hidden="true"></span> Sent to ' . (int) get_post_meta( $post->ID, '_skrine_mail_sent', true ) . ' subscribers on '
			. esc_html( mysql2date( 'j M Y, g:i a', get_post_meta( $post->ID, '_skrine_mail_done', true ) ) ) . '.'
			. ( $failed ? ' <span style="color:#b32d2e">' . $failed . ' could not be sent.</span>' : '' ) . '</p>';
	} elseif ( 'publish' === $post->post_status ) {
		echo '<p>This alert has not been emailed.</p>';
		echo '<p>' . $link( 'send', 'Send to ' . $count . ' subscribers now', 'button button-primary' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		$on = get_post_meta( $post->ID, '_sk_notify', true );
		$on = '' === $on ? '1' : $on; // ticked for a new alert
		echo '<p><label><input type="checkbox" name="skrine_notify" value="1"' . checked( $on, '1', false ) . '> Email this alert to the ' . (int) $count . ' subscribers when it is published</label></p>';
		echo '<input type="hidden" name="skrine_notify_box" value="1">';
		echo '<p class="description">They get the title, summary (the Excerpt), photo and a "Read the alert" button. Sent once, in the background.</p>';
	}
	echo '<p style="display:flex;gap:6px;flex-wrap:wrap">' . $link( 'preview', 'Preview the email' ) . $link( 'test', 'Send a test to me' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	$msg = isset( $_GET['skrine_mail'] ) ? sanitize_key( $_GET['skrine_mail'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'test-sent' === $msg ) {
		echo '<p class="description" style="color:#00a32a">Test sent to ' . esc_html( wp_get_current_user()->user_email ) . '.</p>';
	} elseif ( 'test-failed' === $msg ) {
		echo '<p class="description" style="color:#b32d2e">The test could not be sent. See <a href="' . esc_url( admin_url( 'admin.php?page=skrine-email' ) ) . '">Skrine → Email &amp; forms</a>.</p>';
	}
}

add_action( 'save_post_skrine_alert', function ( $post_id ) {
	if ( ! isset( $_POST['skrine_alert_mail_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['skrine_alert_mail_nonce'] ), 'skrine_alert_mail' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! empty( $_POST['skrine_notify_box'] ) ) {
		update_post_meta( $post_id, '_sk_notify', empty( $_POST['skrine_notify'] ) ? '0' : '1' );
	}
}, 5 );

// Preview, Send a test to me, Send now
add_action( 'admin_post_skrine_alert_mail', function () {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'skrine_alert_mail_' . $id );
	if ( ! $id || 'skrine_alert' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$do = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
	list( $subject, $a ) = skrine_alert_email( $id );
	if ( 'preview' === $do ) {
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<div style="font:13px/1.5 Arial,sans-serif;background:#1d2327;color:#fff;padding:10px 16px">Subject: <strong>' . esc_html( $subject ) . '</strong></div>';
		echo skrine_email_html( $a ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
	$back = admin_url( 'post.php?post=' . $id . '&action=edit' );
	if ( 'test' === $do ) {
		$ok = skrine_send_designed( wp_get_current_user()->user_email, '[Test] ' . $subject, $a );
		wp_safe_redirect( add_query_arg( 'skrine_mail', $ok ? 'test-sent' : 'test-failed', $back ) );
		exit;
	}
	if ( 'send' === $do && 'publish' === get_post_status( $id ) && ! get_post_meta( $id, '_skrine_mail_state', true ) ) {
		update_post_meta( $id, '_sk_notify', '1' );
		skrine_alert_mail_queue( $id );
	}
	wp_safe_redirect( $back );
	exit;
} );

/* ---------- Forms → Alert emails ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine-forms', 'Legal Update emails', 'Legal Update emails', 'manage_options', 'skrine-alert-emails', 'skrine_alert_emails_page' );
}, 30 );

add_action( 'admin_init', function () {
	register_setting( 'skrine_alert_mail', 'skrine_alert_mail', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $v ) {
			$v = is_array( $v ) ? $v : array();
			$s = isset( $v['subject'] ) ? sanitize_text_field( wp_unslash( $v['subject'] ) ) : '';
			return array(
				'on'      => empty( $v['on'] ) ? '' : '1',
				'welcome' => empty( $v['welcome'] ) ? '' : '1',
				'subject' => '' !== $s ? $s : 'Skrine Legal Update: {title}',
				'footer'  => isset( $v['footer'] ) ? sanitize_textarea_field( wp_unslash( $v['footer'] ) ) : '',
			);
		},
	) );
} );

function skrine_alert_emails_page() {
	$o      = skrine_alert_mail_options();
	$recent = get_posts( array(
		'post_type'   => 'skrine_alert',
		'post_status' => 'publish',
		'meta_key'    => '_skrine_mail_state',
		'meta_compare' => 'EXISTS',
		'numberposts' => 10,
		'orderby'     => 'date',
		'order'       => 'DESC',
	) );
	$total  = (int) wp_count_posts( 'skrine_subscriber' )->private;
	?>
	<div class="wrap">
		<h1>Alert emails</h1>
		<?php settings_errors(); ?>
		<p><strong><?php echo (int) skrine_sub_count(); ?></strong> subscribers receive alert emails<?php echo $total > skrine_sub_count() ? ' (' . (int) ( $total - skrine_sub_count() ) . ' more have unsubscribed)' : ''; ?>.
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=skrine_subscriber' ) ); ?>">See the list</a> ·
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=skrine_subscribers_csv' ), 'skrine_subscribers_csv' ) ); ?>">Download it (CSV)</a></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'skrine_alert_mail' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Alert emails</th>
					<td><label class="skrine-toggle"><input type="checkbox" role="switch" name="skrine_alert_mail[on]" value="1" <?php checked( $o['on'], '1' ); ?>><span class="skrine-toggle-track" aria-hidden="true"></span><span class="skrine-toggle-off">Off</span><span class="skrine-toggle-on">On</span></label>
						<p class="description">On: a new alert is emailed to subscribers when it is published (unless "Email to subscribers" is unticked on the alert).</p></td>
				</tr>
				<tr>
					<th scope="row">Welcome email</th>
					<td><label class="skrine-toggle"><input type="checkbox" role="switch" name="skrine_alert_mail[welcome]" value="1" <?php checked( $o['welcome'], '1' ); ?>><span class="skrine-toggle-track" aria-hidden="true"></span><span class="skrine-toggle-off">Off</span><span class="skrine-toggle-on">On</span></label>
						<p class="description">A short "Thank you for subscribing" email to each new subscriber, with the unsubscribe link.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_mail_subject">Subject line</label></th>
					<td><input type="text" class="large-text" id="skrine_mail_subject" name="skrine_alert_mail[subject]" value="<?php echo esc_attr( $o['subject'] ); ?>">
						<p class="description"><code>{title}</code> becomes the alert's title.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="skrine_mail_footer">Footer</label></th>
					<td><textarea class="large-text" rows="3" id="skrine_mail_footer" name="skrine_alert_mail[footer]"><?php echo esc_textarea( $o['footer'] ); ?></textarea>
						<p class="description">Small grey lines at the foot of every email, above the Unsubscribe link. One per line.</p></td>
				</tr>
			</table>
			<?php submit_button( 'Save' ); ?>
		</form>

		<h2>Latest sends</h2>
		<?php if ( ! $recent ) : ?>
			<p>No alert has been emailed yet. To see the email, open an alert and choose "Preview the email".</p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr><th>Alert</th><th>Status</th><th>Sent</th></tr></thead>
				<tbody>
				<?php foreach ( $recent as $p ) : ?>
					<?php $st = get_post_meta( $p->ID, '_skrine_mail_state', true ); ?>
					<tr>
						<td><a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></td>
						<td><?php echo 'done' === $st ? 'Sent ' . esc_html( mysql2date( 'j M Y, g:i a', get_post_meta( $p->ID, '_skrine_mail_done', true ) ) ) : 'Sending…'; ?></td>
						<td><?php echo (int) get_post_meta( $p->ID, '_skrine_mail_sent', true ); ?><?php $f = (int) get_post_meta( $p->ID, '_skrine_mail_failed', true ); echo $f ? ' <span style="color:#b32d2e">(' . $f . ' failed)</span>' : ''; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<p class="description" style="margin-top:16px">Emails go out a few dozen at a time in the background. On a quiet site, ask the host to run WordPress's scheduled tasks every minute (a "real cron job") so large lists are sent promptly.
			How emails are sent: <a href="<?php echo esc_url( admin_url( 'admin.php?page=skrine-email' ) ); ?>">Skrine → Email &amp; forms</a>.</p>
	</div>
	<?php
}

/* ---------- Forms → Subscribers: the list ---------- */
add_filter( 'manage_skrine_subscriber_posts_columns', function ( $cols ) {
	return array(
		'cb'            => $cols['cb'],
		'title'         => 'Subscriber',
		'skrine_email'  => 'Email',
		'skrine_company' => 'Company',
		'skrine_status' => 'Status',
		'date'          => 'Signed up',
	);
} );
add_action( 'manage_skrine_subscriber_posts_custom_column', function ( $col, $id ) {
	$d = get_post_meta( $id, '_skrine_form', true );
	if ( 'skrine_email' === $col ) {
		echo esc_html( get_post_meta( $id, '_skrine_email', true ) );
	} elseif ( 'skrine_company' === $col ) {
		echo esc_html( is_array( $d ) && isset( $d['company'] ) ? $d['company'] : '' );
	} elseif ( 'skrine_status' === $col ) {
		if ( skrine_sub_active( $id ) ) {
			echo '<span style="color:#00a32a">Subscribed</span>';
		} else {
			echo '<span style="color:#8c8f94">Unsubscribed</span> <span class="description">' . esc_html( (string) get_post_meta( $id, '_skrine_unsub_at', true ) ) . '</span>';
		}
	}
}, 10, 2 );

add_action( 'admin_post_skrine_subscribers_csv', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'skrine_subscribers_csv' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="skrine-subscribers-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- so Excel reads accents
	fputcsv( $out, array( 'First name', 'Last name', 'Company', 'Email', 'Status', 'Signed up', 'Unsubscribed' ) );
	foreach ( get_posts( array( 'post_type' => 'skrine_subscriber', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'ASC' ) ) as $p ) {
		$d = (array) get_post_meta( $p->ID, '_skrine_form', true );
		$cell = function ( $v ) {
			$v = (string) $v;
			return preg_match( '/^[=+\-@]/', $v ) ? "'" . $v : $v; // not read as a formula by spreadsheets
		};
		fputcsv( $out, array_map( $cell, array(
			isset( $d['first_name'] ) ? $d['first_name'] : '',
			isset( $d['last_name'] ) ? $d['last_name'] : '',
			isset( $d['company'] ) ? $d['company'] : '',
			get_post_meta( $p->ID, '_skrine_email', true ),
			skrine_sub_active( $p->ID ) ? 'Subscribed' : 'Unsubscribed',
			get_the_date( 'Y-m-d H:i', $p ),
			(string) get_post_meta( $p->ID, '_skrine_unsub_at', true ),
		) ) );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
} );

/* ---------- unsubscribing ---------- */

// the Unsubscribe page knows whose link it is: window.SKRINE_UNSUB = { key, email (partly hidden), done }
add_action( 'wp_head', function () {
	if ( is_admin() || 'unsubscribe' !== skrine_template_slug() ) {
		return;
	}
	$key = isset( $_GET['u'] ) ? sanitize_text_field( wp_unslash( $_GET['u'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$id  = $key ? skrine_sub_by_key( $key ) : 0;
	if ( ! $id ) {
		return;
	}
	$email = (string) get_post_meta( $id, '_skrine_email', true );
	$parts = explode( '@', $email );
	$mask  = mb_substr( $parts[0], 0, 2 ) . str_repeat( '•', max( 2, min( 6, mb_strlen( $parts[0] ) - 2 ) ) ) . '@' . ( isset( $parts[1] ) ? $parts[1] : '' );
	echo '<script>window.SKRINE_UNSUB = ' . wp_json_encode( array( 'key' => $key, 'email' => $mask, 'done' => ! skrine_sub_active( $id ) ) ) . ";</script>\n";
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
}, 6 );

// the page's form (js/unsubscribe.js via js/forms.js): with the link key, at once; with only an address, a confirmation link is emailed
function skrine_unsubscribe_handler() {
	if ( ! check_ajax_referer( 'skrine_form', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'This page has been open a long time. Please refresh it and try again.' ), 403 );
	}
	if ( ! empty( $_POST['website'] ) ) {
		wp_send_json_success( array( 'done' => 'emailed' ) );
	}
	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$id  = $key ? skrine_sub_by_key( $key ) : 0;
	if ( $id ) {
		skrine_unsubscribe( $id, 'unsubscribe page' );
		wp_send_json_success( array( 'done' => 'unsubscribed' ) );
	}
	// 2.42.0: email not set up yet (Skrine → Email & forms): no confirmation link can be emailed, so the visitor is
	// told where to email instead (the link from an email, above, still unsubscribes at once)
	if ( function_exists( 'skrine_forms_paused' ) && skrine_forms_paused() ) {
		wp_send_json_error( array( 'message' => skrine_paused_message( 'skrine_unsubscribe' ) ), 503 );
	}
	$email = isset( $_POST['email'] ) ? strtolower( sanitize_email( wp_unslash( $_POST['email'] ) ) ) : '';
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => 'Please enter a valid email address.' ), 400 );
	}
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$rate = 'skrine_unsub_' . md5( $ip );
	if ( (int) get_transient( $rate ) >= 5 ) {
		wp_send_json_error( array( 'message' => 'Please try again in an hour.' ), 429 );
	}
	set_transient( $rate, (int) get_transient( $rate ) + 1, HOUR_IN_SECONDS );
	$ids = get_posts( array( 'post_type' => 'skrine_subscriber', 'post_status' => 'any', 'meta_key' => '_skrine_email', 'meta_value' => $email, 'fields' => 'ids', 'numberposts' => 1 ) );
	if ( $ids && skrine_sub_active( $ids[0] ) ) {
		skrine_send_designed( $email, 'Confirm: unsubscribe from Skrine\'s legal updates', array(
			'preheader' => 'One click to stop receiving our alerts.',
			'eyebrow'   => 'Unsubscribe',
			'title'     => 'Stop receiving Skrine\'s legal updates?',
			'body'      => '<p>We received a request to unsubscribe ' . esc_html( $email ) . ' from Skrine\'s legal updates. To confirm, use the button below.</p><p>If you did not ask for this, ignore this email: nothing will change.</p>',
			'button'    => array( 'Unsubscribe', skrine_unsub_url( $ids[0] ) ),
		) );
	}
	// the same answer either way, so the page doesn't reveal who is on the list
	wp_send_json_success( array( 'done' => 'emailed' ) );
}
add_action( 'wp_ajax_skrine_unsubscribe', 'skrine_unsubscribe_handler' );
add_action( 'wp_ajax_nopriv_skrine_unsubscribe', 'skrine_unsubscribe_handler' );

// a mail app's own "Unsubscribe" button (List-Unsubscribe-Post); opened in a browser, it goes to the page
function skrine_unsub_oneclick() {
	$key = isset( $_REQUEST['u'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['u'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- the private link key is the check
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		$id = skrine_sub_by_key( $key );
		if ( $id ) {
			skrine_unsubscribe( $id, 'one-click in mail app' );
		}
		status_header( 200 );
		echo 'Unsubscribed.';
		exit;
	}
	wp_safe_redirect( add_query_arg( 'u', rawurlencode( $key ), home_url( 'unsubscribe.html' ) ) );
	exit;
}
add_action( 'wp_ajax_skrine_unsub_oneclick', 'skrine_unsub_oneclick' );
add_action( 'wp_ajax_nopriv_skrine_unsub_oneclick', 'skrine_unsub_oneclick' );
