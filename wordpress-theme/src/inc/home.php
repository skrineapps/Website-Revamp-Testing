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
			// return get_template_directory_uri() . '/' . $rule[1];
			return skrine_topic_pick( $rule[1], $title ); // 2.38.0: Alerts > Card pictures
		}
	}
	$topics = skrine_topic_images();
	foreach ( array( skrine_term( $post->ID, 'skrine_topic' ), skrine_meta( $post->ID, 'practice' ) ) as $k ) {
		$k = strtolower( $k );
		if ( isset( $topics[ $k ] ) ) {
			// return get_template_directory_uri() . '/' . $topics[ $k ];
			return skrine_topic_pick( $topics[ $k ], $title );
		}
	}
	// return get_template_directory_uri() . '/images/practice/corporate.jpg';
	return skrine_topic_pick( 'images/practice/corporate.jpg', $title );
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
	// 2.24.0: the redesigned showcase (index.html #dealsX): the first deal written out, js/deals-showcase.js
	// cycles through the rest from SKRINE_DEALS and adds the pills and the phone list
	return skrine_deals_showcase( $deals );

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

/* 2.24.0: Cases & Transactions as the redesigned showcase: one card (the story; the photo a faint texture) and the
   list of deals beside it; on tablets and phones js/deals-showcase.js turns it into a list to tap open */
function skrine_deals_showcase( $deals ) {
	$d    = $deals[0];
	$tags = '';
	foreach ( (array) ( isset( $d['tags'] ) ? $d['tags'] : array() ) as $t ) {
		$href  = 'sector' === $t['type'] ? 'sector-v2.html?sector=' : ( 'disputes' === $t['type'] ? 'practice-area-v2.html?disputes=' : 'practice-area-v2.html?area=' );
		$kind  = 'sector' === $t['type'] ? 'sector' : 'practice';
		$tags .= '<a class="dx-tag dx-tag--' . $kind . '" href="' . esc_attr( $href . rawurlencode( $t['slug'] ) ) . '"><span class="dx-tag-name">' . esc_html( $t['title'] ) . '</span></a>';
	}
	$pad = function ( $n ) {
		return str_pad( (string) $n, 2, '0', STR_PAD_LEFT );
	};
	$out = '<article class="dx-card" aria-live="polite">'
		. '<div class="dx-media">'
		. '<div class="dx-photo" aria-hidden="true" style="background-image: url(&quot;' . esc_url( $d['img'] ) . '&quot;)"></div>'
		. '<div class="dx-media-foot">'
		. '<p class="dx-count"><b class="dx-count-now">01</b><span class="dx-count-all"> / ' . $pad( count( $deals ) ) . '</span></p>'
		. '<div class="dx-nav">'
		. '<button type="button" class="dx-prev" aria-label="Previous transaction"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></button>'
		. '<button type="button" class="dx-next" aria-label="Next transaction"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>'
		. '</div></div></div>'
		. '<div class="dx-body">'
		. '<div class="dx-tags">' . $tags . '</div>'
		. '<p class="dx-meta"><span class="dx-sector">' . esc_html( $d['sector'] ) . '</span><time class="dx-date"' . ( $d['date'] ? '' : ' hidden' ) . '>' . esc_html( $d['date'] ) . '</time></p>'
		. '<p class="dx-value-label">' . esc_html( $d['valueLabel'] ) . '</p>'
		. '<p class="dx-figure"><span class="dx-num">' . esc_html( $d['num'] ) . '</span><span class="dx-unit">' . esc_html( $d['unit'] ) . '</span></p>'
		. '<p class="dx-figure-label">' . esc_html( $d['label'] ) . '</p>'
		. '<h3 class="dx-headline">' . esc_html( $d['headline'] ) . '</h3>'
		. '<p class="dx-summary">' . esc_html( $d['summary'] ) . '</p>'
		. '<dl class="dx-facts">'
		. '<div class="dx-fact-practice"><dt>Practice area</dt><dd class="dx-practice">' . esc_html( $d['practice'] ) . '</dd></div>'
		. '<div><dt>Lawyers</dt><dd class="dx-team">' . esc_html( $d['team'] ) . '</dd></div>'
		. '</dl></div></article>'
		. '<ol class="dx-tabs" role="tablist" aria-label="Choose a transaction">';
	foreach ( $deals as $i => $x ) {
		$out .= '<li><button type="button" role="tab" aria-selected="' . ( $i ? 'false' : 'true' ) . '">'
			. '<span class="dx-tab-num">' . $pad( $i + 1 ) . '</span>'
			. '<span class="dx-tab-fig">' . esc_html( $x['num'] . $x['unit'] ) . '</span>'
			. '<span class="dx-tab-client">' . esc_html( $x['client'] ?: $x['headline'] ) . '</span>'
			. '</button></li>';
	}
	return $out . '</ol>';
}
