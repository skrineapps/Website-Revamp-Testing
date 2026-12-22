<?php
/**
 * Website forms and email (SMTP) — the structure, ready to finish
 *
 * The design's forms are sent by its own js/forms.js to admin-ajax.php (as job applications are):
 *   contact.html    "How can we help?"  action skrine_enquiry    fields: name, email, phone, subject, message, pdpa
 *   subscribe.html  email updates       action skrine_subscribe  fields: first_name, last_name, company, email, pdpa
 * Every form also sends: nonce (from window.SKRINE_FORMS), elapsed (ms the form was open), website (hidden trap).
 *
 * What happens to a submission
 *   1. spam checks (security token, hidden trap, minimum time on the form, a limit per connection)
 *   2. the fields are checked and cleaned
 *   3. a copy is kept in wp-admin (Forms → Enquiries / Subscribers), so nothing is lost if an email fails
 *   4. the firm is emailed (addresses in Skrine → Settings → Website forms)
 *   5. do_action( 'skrine_form_received', $form, $data, $post_id ): the place to connect a newsletter
 *      service (Mailchimp, Brevo, …) or a CRM later
 *
 * Email delivery (SMTP): Skrine → Email & forms (inc/mail-settings.php). wp_mail() sends every email
 *   (forms, job applications, alert emails). Set the firm's mail server there, or use an SMTP plugin, or
 *   put the server details in wp-config.php (these take priority):
 *         define( 'SKRINE_SMTP_HOST',   'smtp.office365.com' );
 *         define( 'SKRINE_SMTP_PORT',   587 );
 *         define( 'SKRINE_SMTP_SECURE', 'tls' );            // 'tls', 'ssl' or ''
 *         define( 'SKRINE_SMTP_USER',   'website@skrine.com' );
 *         define( 'SKRINE_SMTP_PASS',   '…' );
 *         define( 'SKRINE_MAIL_FROM',      'website@skrine.com' );
 *         define( 'SKRINE_MAIL_FROM_NAME', 'Skrine' );
 *     With none of these, WordPress sends with the server's own mail.
 *
 * TODO before going live
 *   - confirm the recipient addresses (Skrine → Settings) and the sending mailbox / SMTP account
 *   - subscribers get a welcome email and each new alert by email (inc/subscribers.php)
 *   - if a page cache is used, exclude contact.html and subscribe.html (the security token is per visit)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the forms this theme receives ---------- */
function skrine_form_specs() {
	return array(
		'skrine_enquiry'   => array(
			'label'     => 'Enquiry',
			'post_type' => 'skrine_enquiry',
			'option'    => 'skrine_enquiry_to',
			'fields'    => array(
				// name => array( label, required, max length, type )
				'name'    => array( 'Name', true, 120, 'text' ),
				'email'   => array( 'Email', true, 190, 'email' ),
				'phone'   => array( 'Phone', true, 40, 'text' ),
				'subject' => array( 'Subject', true, 200, 'text' ),
				'message' => array( 'Message', false, 5000, 'textarea' ),
			),
		),
		'skrine_subscribe' => array(
			'label'     => 'Subscriber',
			'post_type' => 'skrine_subscriber',
			'option'    => 'skrine_subscribe_to',
			'fields'    => array(
				'first_name' => array( 'First name', true, 80, 'text' ),
				'last_name'  => array( 'Last name', true, 80, 'text' ),
				'company'    => array( 'Company', false, 160, 'text' ),
				'email'      => array( 'Email', true, 190, 'email' ),
			),
		),
	);
}

/* where each form's emails go (Skrine → Settings → Website forms); default: the site admin */
function skrine_form_recipients( $form ) {
	$specs = skrine_form_specs();
	$list  = isset( $specs[ $form ] ) ? skrine_emails( get_option( $specs[ $form ]['option'], '' ) ) : array();
	return $list ? $list : array( get_option( 'admin_email' ) );
}

/* ---------- the pages need to know where to send: window.SKRINE_FORMS (merged with the jobs one) ---------- */
add_action( 'wp_head', function () {
	if ( is_admin() ) {
		return;
	}
	$cfg = array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'skrine_form' ),
	);
	echo '<script>window.SKRINE_FORMS = Object.assign(window.SKRINE_FORMS || {}, ' . wp_json_encode( $cfg ) . ");</script>\n";
}, 5 );

/* ---------- Forms → Enquiries, Forms → Subscribers (kept privately in wp-admin) ---------- */
add_action( 'init', function () {
	$common = array(
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => 'skrine-forms',
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),   // arrive only from the website
		'map_meta_cap'    => true,
	);
	register_post_type( 'skrine_enquiry', array_merge( $common, array( 'labels' => array( 'name' => 'Enquiries', 'singular_name' => 'Enquiry' ) ) ) );
	register_post_type( 'skrine_subscriber', array_merge( $common, array( 'labels' => array( 'name' => 'Subscribers', 'singular_name' => 'Subscriber' ) ) ) );
} );

add_action( 'admin_menu', function () {
	add_menu_page( 'Website forms', 'Forms', 'edit_posts', 'skrine-forms', '', 'dashicons-email-alt', 26 );
} );

// each entry's details on its edit screen
add_action( 'add_meta_boxes', function () {
	foreach ( array( 'skrine_enquiry', 'skrine_subscriber' ) as $pt ) {
		add_meta_box( 'skrine_form_entry', 'Details', function ( $post ) {
			$data = get_post_meta( $post->ID, '_skrine_form', true );
			if ( ! is_array( $data ) ) {
				echo '<p>No details.</p>';
				return;
			}
			echo '<table class="widefat striped"><tbody>';
			foreach ( $data as $k => $v ) {
				echo '<tr><th style="width:160px">' . esc_html( ucwords( str_replace( '_', ' ', $k ) ) ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}, $pt, 'normal', 'high' );
	}
} );

/* ---------- receiving a form ---------- */
function skrine_form_fail( $message, $code = 400 ) {
	wp_send_json_error( array( 'message' => $message ), $code );
}

/* 2.45.0: the Contact Us enquiry email: a short line and the details in a table (the same look as the
   Pupil application email, inc/jobs.php). PDPA consent, page, spam check and the wp-admin link are left out
   of the email; they are still kept with the enquiry under Forms → Enquiries. */
function skrine_enquiry_mail( $data, $received ) {
	$cell = 'border:1px solid #000;padding:4px 8px;vertical-align:middle;';
	$get  = function ( $k ) use ( $data ) {
		return isset( $data[ $k ] ) ? (string) $data[ $k ] : '';
	};
	$rows = array(
		'Name'         => esc_html( $get( 'name' ) ),
		'Email'        => '<a href="mailto:' . esc_attr( $get( 'email' ) ) . '">' . esc_html( $get( 'email' ) ) . '</a>',
		'Phone Number' => esc_html( $get( 'phone' ) ),
		'Subject'      => esc_html( $get( 'subject' ) ),
		'Message'      => nl2br( esc_html( $get( 'message' ) ) ),
		'Received'     => esc_html( $received ),
	);
	$table = '';
	foreach ( $rows as $label => $value ) {
		$table .= '<tr><td style="' . $cell . 'width:110px;">' . esc_html( $label ) . '</td><td style="' . $cell . 'width:440px;">' . ( '' !== $value ? $value : '—' ) . '</td></tr>';
	}
	$html = '<div style="font-family:Calibri,Aptos,Arial,sans-serif;font-size:15px;line-height:1.45;color:#000;">'
		. '<p>A new enquiry has been received through the Skrine website.</p>'
		. '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-family:inherit;font-size:15px;">' . $table . '</table>'
		. '<p style="color:#666;font-size:13px;">(This email was sent automatically by the Skrine website.)</p>'
		. '</div>';
	return array(
		'subject' => 'Website Enquiry – ' . $get( 'subject' ),
		'html'    => $html,
	);
}

/* 2.46.0: the email to BDC about a sign-up on the Subscribe page: one line and the details in a table, with the
   number of subscribers (the same look as the enquiry email). $returning: someone who had unsubscribed and
   signed up again. PDPA consent, page, spam check and the wp-admin link are left out (kept under Forms → Subscribers). */
function skrine_subscriber_mail( $data, $received, $returning = false ) {
	$cell = 'border:1px solid #000;padding:4px 8px;vertical-align:middle;';
	$get  = function ( $k ) use ( $data ) {
		return isset( $data[ $k ] ) ? (string) $data[ $k ] : '';
	};
	$rows = array(
		'First Name' => esc_html( $get( 'first_name' ) ),
		'Last Name'  => esc_html( $get( 'last_name' ) ),
		'Company'    => esc_html( $get( 'company' ) ),
		'Email'      => '<a href="mailto:' . esc_attr( $get( 'email' ) ) . '">' . esc_html( $get( 'email' ) ) . '</a>',
		'Signed up'  => esc_html( $received ),
	);
	$table = '';
	foreach ( $rows as $label => $value ) {
		$table .= '<tr><td style="' . $cell . 'width:110px;">' . esc_html( $label ) . '</td><td style="' . $cell . 'width:440px;">' . ( '' !== $value ? $value : '—' ) . '</td></tr>';
	}
	$lead  = $returning
		? 'A previous subscriber has signed up again for Skrine' . "'" . 's legal updates through the website.'
		: 'A new subscriber has signed up for Skrine' . "'" . 's legal updates through the website.';
	$total = function_exists( 'skrine_sub_count' ) ? skrine_sub_count() : 0;
	$html  = '<div style="font-family:Calibri,Aptos,Arial,sans-serif;font-size:15px;line-height:1.45;color:#000;">'
		. '<p>' . esc_html( $lead ) . '</p>'
		. '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-family:inherit;font-size:15px;">' . $table . '</table>'
		. ( $total ? '<p>Total subscribers: <strong>' . (int) $total . '</strong></p>' : '' )
		. '<p style="color:#666;font-size:13px;">(This email was sent automatically by the Skrine website.)</p>'
		. '</div>';
	$name = trim( $get( 'first_name' ) . ' ' . $get( 'last_name' ) );
	return array(
		'subject' => ( $returning ? 'Returning Subscriber – ' : 'New Subscriber – ' ) . $name,
		'html'    => $html,
	);
}
function skrine_subscriber_notify( $data, $returning = false ) {
	$sm      = skrine_subscriber_mail( $data, current_time( 'j M Y, g:i a' ), $returning );
	$name    = trim( ( isset( $data['first_name'] ) ? $data['first_name'] : '' ) . ' ' . ( isset( $data['last_name'] ) ? $data['last_name'] : '' ) );
	$headers = array( 'Reply-To: ' . str_replace( array( "\r", "\n", '"' ), '', $name ) . ' <' . $data['email'] . '>', 'Content-Type: text/html; charset=UTF-8' );
	return wp_mail( skrine_form_recipients( 'skrine_subscribe' ), $sm['subject'], $sm['html'], $headers );
}

function skrine_form_handler() {
	$form  = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$specs = skrine_form_specs();
	if ( ! isset( $specs[ $form ] ) ) {
		skrine_form_fail( 'Unknown form.' );
	}
	$spec = $specs[ $form ];
	// 2.42.0: email not set up yet (Skrine → Email & forms): nothing is saved or sent, the visitor is told where to email
	if ( function_exists( 'skrine_forms_paused' ) && skrine_forms_paused() ) {
		skrine_form_fail( skrine_paused_message( $form ), 503 );
	}

	// 1. spam checks
	if ( ! check_ajax_referer( 'skrine_form', 'nonce', false ) ) {
		skrine_form_fail( 'This page has been open a long time. Please refresh it and try again.', 403 );
	}
	if ( ! empty( $_POST['website'] ) ) { // the hidden trap: pretend it worked
		wp_send_json_success();
	}
	if ( (int) ( isset( $_POST['elapsed'] ) ? $_POST['elapsed'] : 0 ) < 2500 ) {
		skrine_form_fail( 'Please take a moment to check your details, then send again.' );
	}
	// $ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip   = skrine_client_ip(); // 2.21.0: the visitor's own address, also behind Cloudflare (inc/cloudflare.php)
	$rate = 'skrine_form_' . $form . '_' . md5( $ip );
	if ( (int) get_transient( $rate ) >= 5 ) {
		skrine_form_fail( 'We have received several submissions from this connection. Please try again in an hour.', 429 );
	}
	// reCAPTCHA, when the site has keys (inc/recaptcha.php); its result is kept with the entry
	$spam = function_exists( 'skrine_recaptcha_verify' ) ? skrine_recaptcha_verify( $form ) : array( 'ok' => true, 'note' => '' );
	if ( ! $spam['ok'] ) {
		skrine_form_fail( $spam['message'], 403 );
	}

	// 2. the fields
	$in   = wp_unslash( $_POST );
	$data = array();
	foreach ( $spec['fields'] as $key => $f ) {
		list( $label, $required, $max, $type ) = $f;
		$raw = isset( $in[ $key ] ) ? (string) $in[ $key ] : '';
		$val = 'textarea' === $type ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		$val = mb_substr( $val, 0, $max );
		if ( 'email' === $type && '' !== $val && ! is_email( $val ) ) {
			skrine_form_fail( 'Please enter a valid email address.' );
		}
		if ( $required && '' === $val ) {
			skrine_form_fail( 'Please fill in ' . strtolower( $label ) . '.' );
		}
		$data[ $key ] = $val;
	}
	if ( empty( $in['pdpa'] ) ) {
		skrine_form_fail( 'Please agree to the Personal Data Protection Notice.' );
	}
	$data['pdpa_consent'] = 'Yes, ' . current_time( 'mysql' );
	$data['page']         = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
	if ( '' !== $spam['note'] ) {
		$data['spam_check'] = 'reCAPTCHA ' . $spam['note'];
	}

	// a subscriber who is already on the list: thank them, keep one entry
	if ( 'skrine_subscribe' === $form ) {
		$existing = get_posts( array(
			'post_type'   => 'skrine_subscriber',
			'post_status' => 'any',
			'meta_key'    => '_skrine_email',
			'meta_value'  => strtolower( $data['email'] ),
			'fields'      => 'ids',
			'numberposts' => 1,
		) );
		if ( $existing ) {
			// someone who unsubscribed and signs up again is welcomed back (inc/subscribers.php)
			if ( 'unsubscribed' === get_post_meta( $existing[0], '_skrine_status', true ) ) {
				update_post_meta( $existing[0], '_skrine_form', $data );
				do_action( 'skrine_subscriber_returned', $existing[0], $data );
				// 2.46.0: BDC is told as well ("Returning Subscriber")
				skrine_subscriber_notify( $data, true );
				wp_send_json_success();
			}
			wp_send_json_success( array( 'already' => true ) );
		}
	}

	// 3. keep a copy
	$title = 'skrine_subscribe' === $form ? trim( $data['first_name'] . ' ' . $data['last_name'] ) . ' — ' . $data['email'] : $data['name'] . ' — ' . $data['subject'];
	$post_id = wp_insert_post( array(
		'post_type'   => $spec['post_type'],
		'post_status' => 'private',
		'post_title'  => $title,
	), true );
	if ( is_wp_error( $post_id ) ) {
		skrine_form_fail( 'Sorry, this could not be saved. Please try again.', 500 );
	}
	update_post_meta( $post_id, '_skrine_form', $data );
	update_post_meta( $post_id, '_skrine_email', strtolower( $data['email'] ) );

	// 4. email the firm (replies go straight to the person)
	$lines = array();
	foreach ( $data as $k => $v ) {
		$lines[] = ucwords( str_replace( '_', ' ', $k ) ) . ': ' . $v;
	}
	$lines[] = '';
	$lines[] = 'Kept in wp-admin: ' . admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	$name    = 'skrine_subscribe' === $form ? trim( $data['first_name'] . ' ' . $data['last_name'] ) : $data['name'];
	$headers = array( 'Reply-To: ' . $name . ' <' . $data['email'] . '>' );
	$subject = 'skrine_subscribe' === $form ? 'New subscriber: ' . $name : 'Website enquiry: ' . $data['subject'];
	// $sent    = wp_mail( skrine_form_recipients( $form ), $subject, implode( "\n", $lines ), $headers );
	// 2.45.0: the enquiry email as a table (skrine_enquiry_mail); the subscriber email as before (2.46.0: also a table)
	if ( 'skrine_enquiry' === $form ) {
		$em        = skrine_enquiry_mail( $data, current_time( 'j M Y, g:i a' ) );
		$headers[] = 'Content-Type: text/html; charset=UTF-8';
		$sent      = wp_mail( skrine_form_recipients( $form ), $em['subject'], $em['html'], $headers );
	} else {
		// $sent = wp_mail( skrine_form_recipients( $form ), $subject, implode( "\n", $lines ), $headers );
		// 2.46.0: the subscriber email as a table, with the number of subscribers (skrine_subscriber_mail)
		$sent = skrine_subscriber_notify( $data );
	}
	update_post_meta( $post_id, '_skrine_mailed', $sent ? 'yes' : 'no' );

	set_transient( $rate, (int) get_transient( $rate ) + 1, HOUR_IN_SECONDS );

	// 5. the place to connect a newsletter service or CRM later
	do_action( 'skrine_form_received', $form, $data, $post_id );

	wp_send_json_success();
}
foreach ( array_keys( skrine_form_specs() ) as $skrine_form_action ) {
	add_action( 'wp_ajax_' . $skrine_form_action, 'skrine_form_handler' );
	add_action( 'wp_ajax_nopriv_' . $skrine_form_action, 'skrine_form_handler' );
}

/* email delivery (SMTP) and where form emails go: Skrine → Email & forms (inc/mail-settings.php) */

/* 2.45.0: a test of the enquiry email (Skrine → Email & forms → "Send a test enquiry email"): made-up details,
   sent only to the address typed in; nothing is saved and the real recipients are not touched */
add_action( 'admin_post_skrine_enquiry_test', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'skrine_enquiry_test' );
	$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
	$ok = false;
	if ( is_email( $to ) ) {
		$em = skrine_enquiry_mail( array(
			'name'    => 'TEST – Sample Visitor',
			'email'   => 'sample.visitor@example.com',
			'phone'   => '+60 12-345 6789',
			'subject' => 'Test enquiry',
			'message' => "This is a test of the enquiry email. No real visitor sent it.\n\nThe message appears here, with its line breaks kept.",
		), current_time( 'j M Y, g:i a' ) );
		$ok = wp_mail( $to, '[TEST] ' . $em['subject'], $em['html'], array( 'Content-Type: text/html; charset=UTF-8' ) );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-email&skrine_test=' . ( $ok ? 'enquiry_sent' : 'failed' ) ) );
	exit;
} );

/* 2.46.0: a test of the subscriber email (Skrine → Email & forms → "Send a test subscriber email"): made-up details,
   sent only to the address typed in; nothing is saved and BDC is not emailed */
add_action( 'admin_post_skrine_subscriber_test', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'skrine_subscriber_test' );
	$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
	$ok = false;
	if ( is_email( $to ) ) {
		$sm = skrine_subscriber_mail( array(
			'first_name' => 'TEST',
			'last_name'  => 'Sample Subscriber',
			'company'    => 'Sample Company Sdn Bhd',
			'email'      => 'sample.subscriber@example.com',
		), current_time( 'j M Y, g:i a' ) );
		$ok = wp_mail( $to, '[TEST] ' . $sm['subject'], $sm['html'], array( 'Content-Type: text/html; charset=UTF-8' ) );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=skrine-email&skrine_test=' . ( $ok ? 'subscriber_sent' : 'failed' ) ) );
	exit;
} );
