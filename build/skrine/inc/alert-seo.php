<?php
/**
 * Alerts for search engines.
 *
 * - alert.html?a=…: the alert's title and text are printed into the page ([skrine_alert_title], [skrine_alert_body]),
 *   so it can be read without JavaScript (search engines, AI tools, link previews). The design's alert-page.js
 *   replaces them with the same content, so the page looks exactly as before.
 * - alerts.html: every alert as a plain dated list ([skrine_alert_index]); alerts.js replaces it with the cards.
 * - Article structured data for each alert: headline, dates, its authors (only people still at Skrine, each
 *   linking to their profile), its practice areas, publisher Skrine. With Rank Math it replaces Rank Math's own
 *   Article (which would name the WordPress user who posted it); without an SEO plugin it is printed on its own.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* the alert this page shows: [ post, its entry in the alerts data ] or null */
function skrine_alert_current() {
	static $cur = false;
	if ( false !== $cur ) {
		return $cur;
	}
	$cur = null;
	if ( empty( $GLOBALS['skrine_item_page'] ) || 'alert' !== $GLOBALS['skrine_item_page'] || ! is_singular( 'skrine_alert' ) ) {
		return $cur;
	}
	$post = get_queried_object();
	$data = skrine_data_set( 'alerts' );
	$full = isset( $data['SKRINE_ALERTS_FULL'] ) ? (array) $data['SKRINE_ALERTS_FULL'] : array();
	$slug = skrine_slugify( $post->post_title );
	if ( isset( $full[ $slug ] ) ) {
		$cur = array( $post, (array) $full[ $slug ] );
	}
	return $cur;
}

/* ---------- the text, printed for reading without JavaScript ---------- */
add_shortcode( 'skrine_alert_title', function () {
	$a = skrine_alert_current();
	return $a ? esc_html( html_entity_decode( $a[1]['title'], ENT_QUOTES, 'UTF-8' ) ) : '';
} );

add_shortcode( 'skrine_alert_body', function () {
	$a = skrine_alert_current();
	if ( ! $a ) {
		return '';
	}
	$d   = $a[1];
	$out = '<p><time datetime="' . esc_attr( $d['date'] ) . '">' . esc_html( mysql2date( 'j F Y', $d['date'] ) ) . '</time>';
	$names = array();
	foreach ( (array) $d['authors'] as $au ) {
		$link    = skrine_person_link( $au['name'] );
		$names[] = $link ? '<a href="' . esc_url( home_url( $link ) ) . '">' . esc_html( $au['name'] ) . '</a>' : esc_html( $au['name'] );
	}
	if ( $names ) {
		$out .= ' · By ' . implode( ', ', $names );
	}
	foreach ( (array) $d['areas'] as $ar ) {
		$out .= ' · <a href="' . esc_url( home_url( $ar['href'] ) ) . '">' . esc_html( $ar['title'] ) . '</a>';
	}
	$out .= '</p>' . implode( '', (array) $d['body'] );
	if ( ! empty( $d['notes'] ) ) {
		$out .= '<h2>Notes</h2><ol>';
		foreach ( $d['notes'] as $n ) {
			$out .= '<li id="note-' . (int) $n['n'] . '">' . wp_kses_post( $n['html'] ) . '</li>';
		}
		$out .= '</ol>';
	}
	return $out;
} );

add_shortcode( 'skrine_alert_index', function () {
	if ( ! skrine_type_ready( 'skrine_alert' ) ) {
		return '';
	}
	$data = skrine_data_set( 'alerts' );
	$list = isset( $data['SKRINE_ALERTS'] ) ? (array) $data['SKRINE_ALERTS'] : array();
	$full = isset( $data['SKRINE_ALERTS_FULL'] ) ? (array) $data['SKRINE_ALERTS_FULL'] : array();
	usort( $list, function ( $a, $b ) {
		return strcmp( $b['date'], $a['date'] );
	} );
	$out = '<ul>';
	foreach ( $list as $a ) {
		$slug  = skrine_slugify( $a['title'] );
		$title = esc_html( html_entity_decode( $a['title'], ENT_QUOTES, 'UTF-8' ) );
		$out  .= '<li>' . ( isset( $full[ $slug ] ) ? '<a href="' . esc_url( home_url( 'alert.html?a=' . $slug ) ) . '">' . $title . '</a>' : $title )
			. ' <time datetime="' . esc_attr( $a['date'] ) . '">' . esc_html( mysql2date( 'j F Y', $a['date'] ) ) . '</time></li>';
	}
	return $out . '</ul>';
} );

/* ---------- structured data ---------- */
function skrine_alert_schema() {
	$a = skrine_alert_current();
	if ( ! $a ) {
		return null;
	}
	list( $post, $d ) = $a;
	// $url    = home_url( 'alert.html?a=' . $d['slug'] );
	$url    = skrine_pretty_url( home_url( 'alert.html?a=' . $d['slug'] ) ); // the clean address (inc/pretty-urls.php)
	$schema = array(
		'@type'            => 'Article',
		'@id'              => $url . '#article',
		'headline'         => mb_substr( html_entity_decode( $d['title'], ENT_QUOTES, 'UTF-8' ), 0, 110 ),
		'description'      => skrine_seo_trim( skrine_summary( $post, 30 ), 160 ),
		'datePublished'    => get_the_date( 'c', $post ),
		'dateModified'     => get_the_modified_date( 'c', $post ),
		'mainEntityOfPage' => $url,
		'url'              => $url,
		'inLanguage'       => 'en-MY',
		'isAccessibleForFree' => true,
		'publisher'        => defined( 'RANK_MATH_VERSION' ) ? array( '@id' => home_url( '/#organization' ) ) : array(
			'@type' => 'Organization',
			'name'  => 'Skrine',
			'url'   => home_url( '/' ),
			'logo'  => array( '@type' => 'ImageObject', 'url' => get_template_directory_uri() . '/images/skrine-logo.png' ),
		),
	);
	$authors = array();
	foreach ( (array) $d['authors'] as $au ) {
		$p    = array( '@type' => 'Person', 'name' => $au['name'], 'worksFor' => array( '@type' => 'Organization', 'name' => 'Skrine' ) );
		$link = skrine_person_link( $au['name'] );
		// (a profile page only: associates have none)
		if ( $link && 0 === strpos( $link, 'profile.html' ) ) {
			$p['url'] = home_url( $link );
		}
		$authors[] = $p;
	}
	// no current author: the firm is the author
	$schema['author'] = $authors ? $authors : array( '@type' => 'Organization', 'name' => 'Skrine', 'url' => home_url( '/' ) );
	$about = array();
	foreach ( (array) $d['areas'] as $ar ) {
		$about[] = array( '@type' => 'Thing', 'name' => $ar['title'], 'url' => home_url( $ar['href'] ) );
	}
	if ( $about ) {
		$schema['about'] = $about;
	}
	if ( ! empty( $d['topic'] ) ) {
		$schema['articleSection'] = $d['topic'];
	}
	$img = skrine_thumb( $post->ID, 'full' );
	if ( $img ) {
		$schema['image'] = $img;
	}
	return $schema;
}

// Rank Math: swap its Article for this one
add_filter( 'rank_math/json_ld', function ( $data ) {
	$s = skrine_alert_schema();
	if ( ! $s ) {
		return $data;
	}
	foreach ( $data as $k => $entity ) {
		$type = is_array( $entity ) && isset( $entity['@type'] ) ? (array) $entity['@type'] : array();
		if ( array_intersect( $type, array( 'Article', 'NewsArticle', 'BlogPosting' ) ) ) {
			unset( $data[ $k ] );
		}
	}
	$data['skrineAlert'] = $s;
	return $data;
}, 99 );

// no SEO plugin: print it
add_action( 'wp_head', function () {
	if ( skrine_seo_plugin() ) {
		return;
	}
	$s = skrine_alert_schema();
	if ( $s ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org' ) + $s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}
} );
