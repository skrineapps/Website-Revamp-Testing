<?php
/**
 * "Before you publish" (2.16.0): a checklist on the edit screens, and length guides.
 *
 * - A box at the top of the right-hand column lists what would make the item not show, or look wrong, on the site
 *   (an event with no Date, a publication with no cover, a news story with no photo or Tag …), updated as you type.
 *   Publish / Update stops only for what would certainly fail (no title, an event with no Date or ending before it
 *   starts, "Full publication" ticked with no PDF or link); for the rest it asks once, with "Publish anyway".
 *   Save Draft is never stopped, and nothing here changes how a field is filled in (Import from Word on Alerts works
 *   as before).
 * - Length guides: a character count under the title (Alerts, News, Publications) and the summary (News,
 *   Publications), with where the design cuts text short. The numbers were measured on the site's own cards
 *   (laptop 1280 px and phone 390 px wide, 2.16.0): an alert title fits the "latest" cards in full up to 110
 *   characters on a phone and 167 on a laptop; a news title the News & Events cards up to 100; a publication title
 *   its cards up to 95. Summaries are meant to be trimmed with "…" on the cards, so theirs only says how much shows.
 * The rules are in admin/publish-checks.js; they follow how inc/data.php and the design's scripts use each field.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_check_types() {
	// return array( 'skrine_alert', 'skrine_publication', 'skrine_news', 'skrine_event', 'skrine_person', 'skrine_deal', 'skrine_life', 'skrine_job' );
	// (2.19.0: + Practice Areas)
	return array( 'skrine_alert', 'skrine_publication', 'skrine_news', 'skrine_event', 'skrine_person', 'skrine_deal', 'skrine_life', 'skrine_job', 'skrine_practice' );
}

/* the measured limits (see above): [ field, ok up to, then, cut on every screen above, what it is ] */
function skrine_check_lengths( $type ) {
	$set = array(
		'skrine_alert'       => array(
			'title' => array( 'ok' => 110, 'max' => 167, 'where' => 'the "latest" cards on the Alerts page' ),
		),
		'skrine_news'        => array(
			'title'   => array( 'ok' => 100, 'max' => 100, 'where' => 'the News & Events cards' ),
			'excerpt' => array( 'info' => 75, 'where' => 'The News & Events cards show about the first 75 characters (the headline story about 115 on a phone); the rest ends with "…". The whole summary is used where there is room.' ),
		),
		'skrine_publication' => array(
			'title'   => array( 'ok' => 95, 'max' => 95, 'where' => 'the Publications page cards' ),
			'excerpt' => array( 'info' => 190, 'where' => 'The "latest publication" at the top of the Publications page shows about the first 190 characters on a phone (300 on a laptop); the rest ends with "…".' ),
		),
	);
	return isset( $set[ $type ] ) ? $set[ $type ] : array();
}

add_action( 'add_meta_boxes', function ( $type ) {
	if ( in_array( $type, skrine_check_types(), true ) ) {
		add_meta_box( 'skrine_checks', 'Before you publish', function () {
			echo '<div class="skc-list" aria-live="polite"><p class="skc-wait">Checking…</p></div>';
		}, $type, 'side', 'high' );
	}
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, skrine_check_types(), true ) || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
	wp_enqueue_script( 'skrine-publish-checks', get_template_directory_uri() . '/admin/publish-checks.js', array( 'jquery' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-publish-checks', 'SKRINE_CHECKS', array(
		'type'    => $screen->post_type,
		'lengths' => (object) skrine_check_lengths( $screen->post_type ),
		// the site's own date and time (the Publish box's date is in it too)
		'today'   => current_time( 'Y-m-d' ),
		'now'     => current_time( 'Y-m-d H:i' ),
	) );
} );
