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
 * Email delivery (SMTP)
 *   wp_mail() sends every email (forms and job applications). For reliable delivery, either
 *   - install an SMTP plugin (WP Mail SMTP, FluentSMTP, Post SMTP …) and set it up there, or
 *   - put the server details in wp-config.php (never in the theme or the database):
 *         define( 'SKRINE_SMTP_HOST',   'smtp.office365.com' );
 *         define( 'SKRINE_SMTP_PORT',   587 );
 *         define( 'SKRINE_SMTP_SECURE', 'tls' );            // 'tls', 'ssl' or ''
 *         define( 'SKRINE_SMTP_USER',   'website@skrine.com' );
 *         define( 'SKRINE_SMTP_PASS',   '…' );
 *         define( 'SKRINE_MAIL_FROM',      'website@skrine.com' );
 *         define( 'SKRINE_MAIL_FROM_NAME', 'Skrine' );
 *     and the hook below uses them. With neither, WordPress sends with the server's own mail.
 *
 * TODO before going live
 *   - confirm the recipient addresses (Skrine → Settings) and the sending mailbox / SMTP account
 *   - decide where subscribers go (a newsletter service via skrine_form_received, or export from wp-admin)
 *   - add a confirmation email to the subscriber (double opt-in) if the newsletter service does not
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

function skrine_form_handler() {
	$form  = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$specs = skrine_form_specs();
	if ( ! isset( $specs[ $form ] ) ) {
		skrine_form_fail( 'Unknown form.' );
	}
	$spec = $specs[ $form ];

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
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$rate = 'skrine_form_' . $form . '_' . md5( $ip );
	if ( (int) get_transient( $rate ) >= 5 ) {
		skrine_form_fail( 'We have received several submissions from this connection. Please try again in an hour.', 429 );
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
	$sent    = wp_mail( skrine_form_recipients( $form ), $subject, implode( "\n", $lines ), $headers );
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

/* ---------- email delivery: SMTP from wp-config.php (skipped when an SMTP plugin is used) ---------- */
add_action( 'phpmailer_init', function ( $phpmailer ) {
	if ( ! defined( 'SKRINE_SMTP_HOST' ) || ! SKRINE_SMTP_HOST ) {
		return;
	}
	$phpmailer->isSMTP();
	$phpmailer->Host       = SKRINE_SMTP_HOST;
	$phpmailer->Port       = defined( 'SKRINE_SMTP_PORT' ) ? (int) SKRINE_SMTP_PORT : 587;
	$phpmailer->SMTPSecure = defined( 'SKRINE_SMTP_SECURE' ) ? SKRINE_SMTP_SECURE : 'tls';
	$phpmailer->SMTPAuth   = defined( 'SKRINE_SMTP_USER' ) && SKRINE_SMTP_USER;
	if ( $phpmailer->SMTPAuth ) {
		$phpmailer->Username = SKRINE_SMTP_USER;
		$phpmailer->Password = defined( 'SKRINE_SMTP_PASS' ) ? SKRINE_SMTP_PASS : '';
	}
} );
add_filter( 'wp_mail_from', function ( $from ) {
	return defined( 'SKRINE_MAIL_FROM' ) && is_email( SKRINE_MAIL_FROM ) ? SKRINE_MAIL_FROM : $from;
} );
add_filter( 'wp_mail_from_name', function ( $name ) {
	return defined( 'SKRINE_MAIL_FROM_NAME' ) ? SKRINE_MAIL_FROM_NAME : $name;
} );

// the last sending error, shown in Skrine → Settings so problems are noticed
add_action( 'wp_mail_failed', function ( $error ) {
	update_option( 'skrine_mail_last_error', current_time( 'mysql' ) . ' — ' . $error->get_error_message(), false );
} );

/* a one-line status for Skrine → Settings */
function skrine_mail_status() {
	if ( defined( 'SKRINE_SMTP_HOST' ) && SKRINE_SMTP_HOST ) {
		return 'SMTP from wp-config.php: ' . SKRINE_SMTP_HOST;
	}
	foreach ( array( 'wp-mail-smtp/wp_mail_smtp.php', 'fluent-smtp/fluent-smtp.php', 'post-smtp/postman-smtp.php' ) as $plugin ) {
		if ( function_exists( 'is_plugin_active' ) && is_plugin_active( $plugin ) ) {
			return 'SMTP plugin: ' . dirname( $plugin );
		}
	}
	return 'Not set up yet: the server\'s own mail is used. Add an SMTP plugin or the SKRINE_SMTP_* settings in wp-config.php.';
}

/* ---------- Skrine → Settings: where form emails go ---------- */
add_action( 'admin_init', function () {
	foreach ( array( 'skrine_enquiry_to', 'skrine_subscribe_to' ) as $opt ) {
		register_setting( 'skrine_settings', $opt, array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => function ( $v ) {
				return implode( ', ', skrine_emails( $v ) );
			},
		) );
	}
} );
