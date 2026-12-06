<?php
/**
 * Home page: Cases & Transactions, built from Deals in wp-admin ([skrine_deals], in their "Order").
 * Until there are deals in WordPress it shows the design's original markup.
 * In the Spotlight needs nothing here: js/spotlight-options.js draws it from the latest Alerts and
 * Publications. Everything else on the home page is in inc/home-settings.php (the Customizer).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_part( $name ) {
	$file = get_template_directory() . '/content/parts/' . $name . '.html';
	return file_exists( $file ) ? file_get_contents( $file ) : '';
}

function skrine_short_date( $post ) {
	return get_the_date( 'd M Y', $post );
}

/* a photo for an alert: its featured image, else one picked from the title / topic (as js/topic-images.js) */
function skrine_alert_image( $post ) {
	$img = skrine_thumb( $post->ID );
	if ( $img ) {
		return $img;
	}
	$title = $post->post_title;
	foreach ( skrine_topic_keywords() as $rule ) {
		if ( preg_match( $rule[0], $title ) ) {
			return get_template_directory_uri() . '/' . $rule[1];
		}
	}
	$topics = skrine_topic_images();
	foreach ( array( skrine_term( $post->ID, 'skrine_topic' ), skrine_meta( $post->ID, 'practice' ) ) as $k ) {
		$k = strtolower( $k );
		if ( isset( $topics[ $k ] ) ) {
			return get_template_directory_uri() . '/' . $topics[ $k ];
		}
	}
	return get_template_directory_uri() . '/images/practice/corporate.jpg';
}

function skrine_alert_href( $post ) {
	return trim( $post->post_content ) !== '' ? 'alert.html?a=' . rawurlencode( skrine_slugify( $post->post_title ) ) : 'alerts.html';
}

/* ---------- Cases & Transactions ---------- */
add_shortcode( 'skrine_deals', function () {
	if ( ! skrine_type_ready( 'skrine_deal' ) ) {
		return skrine_part( 'deals' );
	}
	$deals = array_map( 'skrine_deal_item', skrine_query( 'skrine_deal' ) );
	// (2.18.0: the Deals preview shows the unsaved deal first, inc/deal-tools.php)
	$pv = function_exists( 'skrine_deal_preview_list' ) ? skrine_deal_preview_list() : null;
	if ( $pv ) {
		$deals = $pv;
	}
	if ( ! $deals ) {
		return '';
	}
	// the first deal, as the design draws it (home.js then cycles through the rest from SKRINE_DEALS)
	$d   = $deals[0];
	$out = '<article class="deal-feature" id="dealFeature" aria-live="polite">'
		. '<div class="deal-feature-art" aria-hidden="true" style="background-image: url(&quot;' . esc_url( $d['img'] ) . '&quot;)"></div>'
		. '<div class="deal-feature-content">'
		. '<div class="deal-top"><p class="deal-sector">' . esc_html( $d['sector'] ) . '</p><time' . ( $d['date'] ? '' : ' hidden' ) . '>' . esc_html( $d['date'] ) . '</time></div>'
		. '<p class="deal-value-label">' . esc_html( $d['valueLabel'] ) . '</p>'
		. '<p class="deal-figure"><span class="deal-figure-num">' . esc_html( $d['num'] ) . '</span> <span class="deal-figure-unit">' . esc_html( $d['unit'] ) . '</span></p>'
		. '<p class="deal-figure-label">' . esc_html( $d['label'] ) . '</p>'
		. '<h3 class="deal-headline">' . esc_html( $d['headline'] ) . '</h3>'
		. '<p class="deal-summary">' . esc_html( $d['summary'] ) . '</p>'
		. '<dl class="deal-facts">'
		. '<div><dt>Practice area</dt><dd class="deal-practice">' . esc_html( $d['practice'] ) . '</dd></div>'
		. '<div><dt>Lawyers</dt><dd class="deal-team">' . esc_html( $d['team'] ) . '</dd></div>'
		. '</dl>'
		. '</div></article>'
		. '<ol class="deal-list" role="tablist" aria-label="Choose a transaction">';
	foreach ( $deals as $i => $x ) {
		$fig  = $x['num'] . ( strlen( $x['unit'] ) > 2 ? ' ' : '' ) . $x['unit'];
		$out .= '<li><button type="button" role="tab" aria-selected="' . ( $i ? 'false' : 'true' ) . '" data-deal="' . $i . '">'
			. '<span class="dl-figure">' . esc_html( $fig ) . '</span>'
			. '<span class="dl-client">' . esc_html( $x['client'] ?: $x['headline'] ) . '</span>'
			. '<span class="dl-sector">' . esc_html( $x['short'] ?: $x['sector'] ) . '</span>'
			. '</button></li>';
	}
	return $out . '</ol>';
} );
