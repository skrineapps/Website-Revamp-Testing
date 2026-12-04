<?php
/**
 * News for search engines (the same as inc/alert-seo.php does for alerts).
 *
 * - news.html?n=…: the story's title, date, tag, the people it features and its text are printed into the page
 *   ([skrine_news_title], [skrine_news_body]), so it can be read without JavaScript (search engines, AI tools,
 *   link previews). The design's news-page.js replaces them with the same content: the page looks exactly as before.
 * - news-events.html: every story as a plain dated list ([skrine_news_index]); news-events.js replaces it with the cards.
 * - NewsArticle structured data for each story: headline, dates, photo, Skrine as author and publisher, and the
 *   people it features (only people still at Skrine). With Rank Math it replaces Rank Math's own Article.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* the story this page shows: [ post, its entry in the news data ] or null */
function skrine_news_current() {
	static $cur = false;
	if ( false !== $cur ) {
		return $cur;
	}
	$cur = null;
	if ( empty( $GLOBALS['skrine_item_page'] ) || 'news' !== $GLOBALS['skrine_item_page'] || ! is_singular( 'skrine_news' ) ) {
		return $cur;
	}
	$post = get_queried_object();
	$data = skrine_data_set( 'news' );
	$full = isset( $data['SKRINE_NEWS_FULL'] ) ? (array) $data['SKRINE_NEWS_FULL'] : array();
	$slug = skrine_slugify( $post->post_title );
	if ( isset( $full[ $slug ] ) ) {
		$cur = array( $post, (array) $full[ $slug ] );
	}
	return $cur;
}

/* the people a story features who are still at Skrine: [ [ name, link ], … ] */
function skrine_news_people( $names ) {
	$out = array();
	foreach ( (array) $names as $n ) {
		if ( '' !== skrine_person_known( $n ) ) {
			$out[] = array( $n, skrine_person_link( $n ) );
		}
	}
	return $out;
}

/* ---------- the text, printed for reading without JavaScript ---------- */
add_shortcode( 'skrine_news_title', function () {
	$a = skrine_news_current();
	return $a ? esc_html( html_entity_decode( $a[1]['title'], ENT_QUOTES, 'UTF-8' ) ) : '';
} );

add_shortcode( 'skrine_news_body', function () {
	$a = skrine_news_current();
	if ( ! $a ) {
		return '';
	}
	$d   = $a[1];
	$out = '<p><time datetime="' . esc_attr( $d['date'] ) . '">' . esc_html( mysql2date( 'j F Y', $d['date'] ) ) . '</time>';
	if ( ! empty( $d['category'] ) ) {
		$out .= ' · ' . esc_html( $d['category'] );
	}
	$names = array();
	foreach ( skrine_news_people( $d['people'] ) as $p ) {
		$names[] = $p[1] ? '<a href="' . esc_url( home_url( $p[1] ) ) . '">' . esc_html( $p[0] ) . '</a>' : esc_html( $p[0] );
	}
	if ( $names ) {
		$out .= ' · Featuring ' . implode( ', ', $names );
	}
	$out .= '</p>';
	if ( ! empty( $d['hero'] ) ) {
		$out .= '<p><img src="' . esc_url( $d['hero'] ) . '" alt="' . esc_attr( html_entity_decode( $d['title'], ENT_QUOTES, 'UTF-8' ) ) . '" loading="lazy"></p>';
	}
	return $out . implode( '', (array) $d['body'] );
} );

add_shortcode( 'skrine_news_index', function () {
	if ( ! skrine_type_ready( 'skrine_news' ) ) {
		return '';
	}
	$data = skrine_data_set( 'news' );
	$list = isset( $data['SKRINE_NEWS'] ) ? (array) $data['SKRINE_NEWS'] : array();
	$full = isset( $data['SKRINE_NEWS_FULL'] ) ? (array) $data['SKRINE_NEWS_FULL'] : array();
	usort( $list, function ( $a, $b ) {
		return strcmp( $b['date'], $a['date'] );
	} );
	$out = '<ul>';
	foreach ( $list as $n ) {
		$slug  = skrine_slugify( $n['title'] );
		$title = esc_html( html_entity_decode( $n['title'], ENT_QUOTES, 'UTF-8' ) );
		$out  .= '<li>' . ( isset( $full[ $slug ] ) ? '<a href="' . esc_url( home_url( 'news.html?n=' . $slug ) ) . '">' . $title . '</a>' : $title )
			. ' <time datetime="' . esc_attr( $n['date'] ) . '">' . esc_html( mysql2date( 'j F Y', $n['date'] ) ) . '</time></li>';
	}
	return $out . '</ul>';
} );

/* ---------- structured data ---------- */
function skrine_news_schema() {
	$a = skrine_news_current();
	if ( ! $a ) {
		return null;
	}
	list( $post, $d ) = $a;
	// $url   = home_url( 'news.html?n=' . $d['slug'] );
	$url   = skrine_pretty_url( home_url( 'news.html?n=' . $d['slug'] ) ); // the clean address (inc/pretty-urls.php)
	$skrine = defined( 'RANK_MATH_VERSION' ) ? array( '@id' => home_url( '/#organization' ) ) : array(
		'@type' => 'Organization',
		'name'  => 'Skrine',
		'url'   => home_url( '/' ),
		'logo'  => array( '@type' => 'ImageObject', 'url' => get_template_directory_uri() . '/images/skrine-logo.png' ),
	);
	$schema = array(
		'@type'            => 'NewsArticle',
		'@id'              => $url . '#article',
		'headline'         => mb_substr( html_entity_decode( $d['title'], ENT_QUOTES, 'UTF-8' ), 0, 110 ),
		'description'      => skrine_seo_trim( skrine_summary( $post, 30 ), 160 ),
		'datePublished'    => get_the_date( 'c', $post ),
		'dateModified'     => get_the_modified_date( 'c', $post ),
		'mainEntityOfPage' => $url,
		'url'              => $url,
		'inLanguage'       => 'en-MY',
		'author'           => $skrine,
		'publisher'        => $skrine,
	);
	if ( ! empty( $d['category'] ) ) {
		$schema['articleSection'] = $d['category'];
	}
	$img = skrine_thumb( $post->ID, 'full' );
	if ( $img ) {
		$schema['image'] = $img;
	}
	$people = array();
	foreach ( skrine_news_people( $d['people'] ) as $p ) {
		$person = array( '@type' => 'Person', 'name' => $p[0], 'worksFor' => array( '@type' => 'Organization', 'name' => 'Skrine' ) );
		// (a profile page only: associates have none)
		if ( $p[1] && 0 === strpos( $p[1], 'profile.html' ) ) {
			$person['url'] = home_url( $p[1] );
		}
		$people[] = $person;
	}
	if ( $people ) {
		$schema['mentions'] = $people;
	}
	return $schema;
}

// Rank Math: swap its Article for this one
add_filter( 'rank_math/json_ld', function ( $data ) {
	$s = skrine_news_schema();
	if ( ! $s ) {
		return $data;
	}
	foreach ( $data as $k => $entity ) {
		$type = is_array( $entity ) && isset( $entity['@type'] ) ? (array) $entity['@type'] : array();
		if ( array_intersect( $type, array( 'Article', 'NewsArticle', 'BlogPosting' ) ) ) {
			unset( $data[ $k ] );
		}
	}
	$data['skrineNews'] = $s;
	return $data;
}, 99 );

// no SEO plugin: print it
add_action( 'wp_head', function () {
	if ( skrine_seo_plugin() ) {
		return;
	}
	$s = skrine_news_schema();
	if ( $s ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org' ) + $s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}
} );
