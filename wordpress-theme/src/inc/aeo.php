<?php
/**
 * AEO (answer engine optimisation): making the site easy for AI assistants (ChatGPT, Perplexity, Google's AI
 * Overviews, Claude …) to read, quote and cite.
 *
 * - Who Skrine is, as structured data on every page: a LegalService (a law firm) with its founding date, address,
 *   phone, LinkedIn, Lex Mundi membership and practice areas. With Rank Math it replaces Rank Math's own
 *   Organization/Person ("Local SEO" settings); its "@id" is the one the alerts and news already point to.
 * - Practice area and sector pages: a Service; partner and consultant profiles: a Person. Ordinary pages lose
 *   Rank Math's default Article (which named the WordPress user who posted the page as author).
 * - /llms.txt: a plain guide to the site for AI tools (practice areas, sectors, partners, the latest alerts, key
 *   pages), made from the content in WordPress.
 * - Rankings: each practice area's Recognition lines (Chambers, Legal 500 …) as "award" on its Service, the directories
 *   that rank the firm as "award" on the firm, and the firm's directory profiles (Skrine → Settings → AI crawlers) as
 *   "sameAs": AI tools trust what those directories say, and this ties the site to them.
 // (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
 // * - Common questions switched on for a practice area: an FAQPage (question-and-answer data), as printed on the page.
 * - China Desk and India Desk: a Service each.
 * - robots.txt: the AI crawlers by name. Answer bots (which fetch a page to answer a question and cite it) are
 *   always allowed; training bots follow Skrine → Settings → "AI crawlers" (allowed unless changed).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the firm ---------- */
function skrine_aeo_firm() {
	return array(
		'name'      => 'Skrine',
		'legalName' => 'Skrine',
		'founded'   => '1963-05-01',
		'street'    => 'Level 8, Wisma UOA Damansara, 50 Jalan Dungun, Damansara Heights',
		'city'      => 'Kuala Lumpur',
		'postcode'  => '50490',
		'country'   => 'MY',
		'phone'     => '+60320813999',
		'fax'       => '+60320943211',
	);
}

function skrine_aeo_id( $what = 'organization' ) {
	return home_url( '/#' . $what );
}

// a design page or item address → its clean address
function skrine_aeo_url( $path ) {
	$u = home_url( $path );
	return function_exists( 'skrine_pretty_url' ) ? skrine_pretty_url( $u ) : $u;
}

function skrine_aeo_firm_schema() {
	$f     = skrine_aeo_firm();
	$email = function_exists( 'skrine_mod' ) ? (string) skrine_mod( 'skrine_email' ) : '';
	$in    = function_exists( 'skrine_mod' ) ? (string) skrine_mod( 'skrine_linkedin' ) : '';
	$s     = array(
		'@type'         => array( 'LegalService', 'Organization' ),
		'@id'           => skrine_aeo_id(),
		'name'          => $f['name'],
		'legalName'     => $f['legalName'],
		'url'           => home_url( '/' ),
		'logo'          => array( '@type' => 'ImageObject', 'url' => get_template_directory_uri() . '/images/skrine-logo.png' ),
		'image'         => get_template_directory_uri() . '/images/skrine-logo.png',
		'description'   => 'Skrine is a full-service Malaysian law firm in Kuala Lumpur, founded in 1963, with advocates and solicitors advising on corporate and commercial matters, disputes, intellectual property, tax, employment and more.',
		'foundingDate'  => $f['founded'],
		'address'       => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $f['street'],
			'addressLocality' => $f['city'],
			'postalCode'      => $f['postcode'],
			'addressCountry'  => $f['country'],
		),
		'telephone'     => $f['phone'],
		'faxNumber'     => $f['fax'],
		'areaServed'    => array( '@type' => 'Country', 'name' => 'Malaysia' ),
		'knowsLanguage' => array( 'en', 'zh' ), // English; Chinese (the China Desk)
		'memberOf'      => array( '@type' => 'Organization', 'name' => 'Lex Mundi', 'url' => 'https://www.lexmundi.com/' ),
	);
	if ( 0 === stripos( $email, 'mailto:' ) ) {
		$s['email'] = substr( $email, 7 );
	}
	// if ( $in && '#' !== $in ) {
	// 	$s['sameAs'] = array( $in );
	// }
	// LinkedIn, and the firm's profiles on Chambers, Legal 500 … (Skrine → Settings → AI crawlers)
	$same = ( $in && '#' !== $in ) ? array( $in ) : array();
	foreach ( skrine_lines( get_option( 'skrine_aeo_profiles', '' ) ) as $u ) {
		if ( preg_match( '#^https?://#i', $u ) ) {
			$same[] = esc_url_raw( $u );
		}
	}
	if ( $same ) {
		$s['sameAs'] = array_values( array_unique( $same ) );
	}
	// the directories that rank the firm's practice areas
	$dirs = skrine_aeo_directories();
	if ( $dirs ) {
		$s['award'] = $dirs;
	}
	// the practice areas, each with its page
	$areas = array();
	foreach ( function_exists( 'skrine_area_refs' ) ? skrine_area_refs() : array() as $key => $r ) {
		if ( 0 === strpos( $key, 'area:' ) ) {
			$areas[] = array( '@type' => 'Thing', 'name' => $r[0], 'url' => skrine_aeo_url( $r[1] ) );
		}
	}
	if ( $areas ) {
		$s['knowsAbout'] = $areas;
	}
	return $s;
}

/* a Recognition line ("Chambers Asia-Pacific 2026: Banking & Finance (Malaysia); Band 1") → its directory's name */
function skrine_aeo_directory( $line ) {
	$dir = trim( (string) strtok( (string) $line, ':' ) );
	return trim( preg_replace( '/\s+\d{4}$/', '', $dir ) );
}

/* every directory named in the practice areas' Recognition lists (once each) */
function skrine_aeo_directories() {
	$d = function_exists( 'skrine_practice_lookup' ) ? skrine_practice_lookup() : null;
	if ( ! $d ) {
		return array();
	}
	$out = array();
	$add = function ( $item ) use ( &$out ) {
		foreach ( isset( $item['recognition'] ) ? (array) $item['recognition'] : array() as $line ) {
			$name = skrine_aeo_directory( $line );
			if ( '' !== $name && ! in_array( $name, $out, true ) ) {
				$out[] = $name;
			}
		}
	};
	foreach ( (array) $d['practices'] as $p ) {
		$add( $p );
	}
	foreach ( (array) $d['disputes'] as $p ) {
		$add( (array) $p );
	}
	return $out;
}

/* the practice area's rankings, one string each (its own and its disputes side's) */
function skrine_aeo_awards( $post_id ) {
	$out = array();
	foreach ( array( 'recognition', 'd_recognition' ) as $k ) {
		foreach ( skrine_lines( skrine_meta( $post_id, $k ) ) as $line ) {
			$line = trim( preg_replace( '/\s*;\s*/', ', ', $line ) );
			if ( '' !== $line && ! in_array( $line, $out, true ) ) {
				$out[] = $line;
			}
		}
	}
	return $out;
}

// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
// /* Common questions switched on for this practice area → an FAQPage (null if none) */
// function skrine_aeo_faq_schema() {
	// if ( ( isset( $GLOBALS['skrine_item_page'] ) ? $GLOBALS['skrine_item_page'] : '' ) !== 'practice-area-v2' || ! is_singular( 'skrine_practice' ) || ! function_exists( 'skrine_practice_faq' ) ) {
		// return null;
	// }
	// $post = get_queried_object();
	// $list = skrine_practice_faq( $post->ID );
	// if ( ! $list ) {
		// return null;
	// }
	// $url = skrine_aeo_url( 'practice-area-v2.html?area=' . $post->post_name );
	// return array(
		// '@type'      => 'FAQPage',
		// '@id'        => $url . '#faq',
		// 'url'        => $url,
		// 'about'      => array( '@id' => $url . '#service' ),
		// 'publisher'  => array( '@id' => skrine_aeo_id() ),
		// 'mainEntity' => array_map( function ( $x ) {
			// return array(
				// '@type'          => 'Question',
				// 'name'           => $x['q'],
				// 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => implode( ' ', skrine_lines( $x['a'] ) ) ),
			// );
		// }, $list ),
	// );
// }

/* the China Desk and India Desk pages: a Service each (null on other pages) */
function skrine_aeo_desk_schema() {
	$desks = array(
		'china-desk' => array( 'China Desk (中国服务组)', "Skrine's China Desk advises Chinese companies and investors doing business in Malaysia, in English and Chinese: market entry and investment, corporate and commercial matters, projects, disputes and arbitration.", array( 'en', 'zh' ), 'Chinese companies and investors in Malaysia' ),
		'india-desk' => array( 'India Desk', "Skrine's India Desk advises Indian companies and investors doing business in Malaysia: market entry and investment, corporate and commercial matters, projects, disputes and arbitration.", array( 'en' ), 'Indian companies and investors in Malaysia' ),
	);
	foreach ( $desks as $slug => $d ) {
		if ( is_page( $slug ) ) {
			$url = skrine_aeo_url( $slug . '.html' );
			return array(
				'@type'             => 'Service',
				'@id'               => $url . '#service',
				'name'              => $d[0],
				'serviceType'       => 'Legal services for foreign investors',
				'url'               => $url,
				'description'       => $d[1],
				'provider'          => array( '@id' => skrine_aeo_id() ),
				'areaServed'        => array( '@type' => 'Country', 'name' => 'Malaysia' ),
				'availableLanguage' => $d[2],
				'audience'          => array( '@type' => 'BusinessAudience', 'name' => $d[3] ),
			);
		}
	}
	return null;
}

/* ---------- the page's own thing: a practice area or sector (Service), a profile (Person) ---------- */
function skrine_aeo_item_schema() {
	$page = isset( $GLOBALS['skrine_item_page'] ) ? $GLOBALS['skrine_item_page'] : '';
	// if ( ! $page || ! is_singular() ) {
	// (the China Desk and India Desk pages are ordinary pages, not items)
	$desk = skrine_aeo_desk_schema();
	if ( $desk ) {
		return $desk;
	}
	if ( ! $page || ! is_singular() ) {
		return null;
	}
	$post  = get_queried_object();
	$title = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
	if ( 'practice-area-v2' === $page || 'sector-v2' === $page ) {
		$param = 'practice-area-v2' === $page ? 'area' : 'sector';
		$url   = skrine_aeo_url( $page . '.html?' . $param . '=' . $post->post_name );
		$intro = skrine_lines( skrine_meta( $post->ID, 'intro' ) );
		$s     = array(
			'@type'       => 'Service',
			'@id'         => $url . '#service',
			'name'        => 'practice-area-v2' === $page ? $title : $title . ' sector',
			'serviceType' => $title,
			'url'         => $url,
			'provider'    => array( '@id' => skrine_aeo_id() ),
			'areaServed'  => array( '@type' => 'Country', 'name' => 'Malaysia' ),
		);
		if ( $intro ) {
			$s['description'] = skrine_seo_trim( $intro[0], 300 );
		}
		// its rankings (Chambers, Legal 500 …)
		$awards = skrine_aeo_awards( $post->ID );
		if ( $awards ) {
			$s['award'] = $awards;
		}
		return $s;
	}
	if ( 'profile' === $page && 'skrine_person' === $post->post_type ) {
		$roles = skrine_person_roles();
		$group = skrine_meta( $post->ID, 'group' );
		$div   = skrine_meta( $post->ID, 'division' );
		$url   = skrine_aeo_url( 'profile.html?p=' . skrine_person_slug( $post->post_title ) );
		$s     = array(
			'@type'    => 'Person',
			'@id'      => $url . '#person',
			'name'     => $title,
			'url'      => $url,
			'jobTitle' => ( isset( $roles[ $group ] ) ? $roles[ $group ] : 'Lawyer' ) . ( $div ? ', ' . $div : '' ),
			'worksFor' => array( '@id' => skrine_aeo_id() ),
		);
		$areas = skrine_lines( skrine_meta( $post->ID, 'key_areas' ) ) ?: skrine_lines( skrine_meta( $post->ID, 'areas' ) );
		if ( $areas ) {
			$s['knowsAbout'] = array_values( $areas );
		}
		$mail = trim( (string) skrine_meta( $post->ID, 'email' ) );
		if ( is_email( $mail ) ) {
			$s['email'] = $mail;
		}
		$img = skrine_thumb( $post->ID, 'large' );
		if ( $img ) {
			$s['image'] = $img;
		}
		$about = skrine_summary( $post, 40 );
		if ( $about ) {
			$s['description'] = skrine_seo_trim( $about, 300 );
		}
		return $s;
	}
	return null;
}

// an alert or news story: its own Article is kept (inc/alert-seo.php, inc/news-seo.php)
function skrine_aeo_is_article_page() {
	return ( function_exists( 'skrine_alert_current' ) && skrine_alert_current() ) || ( function_exists( 'skrine_news_current' ) && skrine_news_current() );
}

// every "@id" that pointed at Rank Math's own organization or person → the firm
function skrine_aeo_relink( $v ) {
	if ( is_array( $v ) ) {
		foreach ( $v as $k => $x ) {
			$v[ $k ] = skrine_aeo_relink( $x );
		}
		return $v;
	}
	return ( is_string( $v ) && ( home_url( '/#person' ) === $v || home_url( '/#organization' ) === $v ) ) ? skrine_aeo_id() : $v;
}

/* ---------- with Rank Math ---------- */
add_filter( 'rank_math/json_ld', function ( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	$article = skrine_aeo_is_article_page();
	foreach ( $data as $k => $e ) {
		if ( ! is_array( $e ) ) {
			continue;
		}
		$types = isset( $e['@type'] ) ? (array) $e['@type'] : array();
		$id    = isset( $e['@id'] ) ? (string) $e['@id'] : '';
		// Rank Math's own organization / site person: replaced by the firm below
		if ( home_url( '/#organization' ) === $id || home_url( '/#person' ) === $id ) {
			unset( $data[ $k ] );
			continue;
		}
		// not an article: no Article, and no WordPress user as its author
		if ( ! $article && ( array_intersect( $types, array( 'Article', 'BlogPosting', 'NewsArticle' ) ) || ( in_array( 'Person', $types, true ) && ( false !== strpos( $id, '/author/' ) || false !== strpos( $id, '#author' ) ) ) ) ) {
			unset( $data[ $k ] );
			continue;
		}
		if ( ! $article && isset( $e['author'] ) && in_array( 'WebPage', $types, true ) ) {
			unset( $data[ $k ]['author'] );
		}
	}
	$data              = skrine_aeo_relink( $data );
	$data['publisher'] = skrine_aeo_firm_schema();
	$item              = skrine_aeo_item_schema();
	if ( $item ) {
		$data['skrineItem'] = $item;
	}
	// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
	// $faq = skrine_aeo_faq_schema();
	// if ( $faq ) {
		// $data['skrineFaq'] = $faq;
	// }
	return $data;
}, 100 );

/* ---------- without an SEO plugin ---------- */
add_action( 'wp_head', function () {
	if ( skrine_seo_plugin() ) {
		return;
	}
	$graph = array( skrine_aeo_firm_schema() );
	$item  = skrine_aeo_item_schema();
	if ( $item ) {
		$graph[] = $item;
	}
	// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
	// $faq = skrine_aeo_faq_schema();
	// if ( $faq ) {
		// $graph[] = $faq;
	// }
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 5 );

/* ---------- /llms.txt ---------- */
function skrine_aeo_llms() {
	$key = 'skrine_llms_' . (int) get_option( 'skrine_data_ver', 1 );
	$txt = get_transient( $key );
	if ( is_string( $txt ) && '' !== $txt ) {
		return $txt;
	}
	$f   = skrine_aeo_firm();
	$out = array();
	$out[] = '# Skrine';
	$out[] = '';
	$out[] = '> Skrine is a full-service Malaysian law firm in Kuala Lumpur, founded on 1 May 1963. Its advocates and solicitors advise on corporate and commercial matters, disputes and arbitration, intellectual property, tax, employment, competition, data protection and more. Skrine is a member of Lex Mundi.';
	$out[] = '';
	$out[] = 'Office: ' . $f['street'] . ', ' . $f['postcode'] . ' ' . $f['city'] . ', Malaysia. Tel +603 2081 3999.';
	$out[] = 'Alerts on this site are general information on Malaysian law, not legal advice.';
	$out[] = '';
	$out[] = '## Key pages';
	$pages = array(
		'our-story.html' => 'Our Story: history and values', 'capabilities-v2.html' => 'Practice Areas', 'sectors-v2.html' => 'Sectors',
		'people.html' => 'People: partners, consultants and associates', 'alerts.html' => 'Alerts: legal updates on Malaysian law',
		'publications.html' => 'Publications', 'news-events.html' => 'News & Events', 'china-desk.html' => 'China Desk (中国服务组)',
		'india-desk.html' => 'India Desk', 'careers.html' => 'Careers', 'contact.html' => 'Contact',
	);
	foreach ( $pages as $file => $label ) {
		$out[] = '- [' . $label . '](' . skrine_aeo_url( $file ) . ')';
	}
	$list = function ( $type, $page, $param, $heading ) use ( &$out ) {
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) );
		$rows  = array();
		foreach ( $posts as $p ) {
			if ( 'skrine_practice' === $type && 'practice' !== ( skrine_meta( $p->ID, 'kind' ) ?: 'practice' ) ) {
				continue;
			}
			$intro  = skrine_lines( skrine_meta( $p->ID, 'intro' ) );
			// $rows[] = '- [' . html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) . '](' . skrine_aeo_url( $page . '.html?' . $param . '=' . $p->post_name ) . ')'
			// 	. ( $intro ? ': ' . skrine_seo_trim( $intro[0], 200 ) : '' );
			// (with the directories that rank it)
			$dirs = array();
			foreach ( skrine_aeo_awards( $p->ID ) as $a ) {
				$dirs[] = skrine_aeo_directory( $a );
			}
			$dirs   = array_values( array_unique( array_filter( $dirs ) ) );
			$rows[] = '- [' . html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) . '](' . skrine_aeo_url( $page . '.html?' . $param . '=' . $p->post_name ) . ')'
				. ( $intro ? ': ' . skrine_seo_trim( $intro[0], 200 ) : '' )
				. ( $dirs ? ' Ranked by ' . implode( ', ', $dirs ) . '.' : '' );
		}
		if ( $rows ) {
			$out[] = '';
			$out[] = '## ' . $heading;
			$out   = array_merge( $out, $rows );
		}
	};
	$list( 'skrine_practice', 'practice-area-v2', 'area', 'Practice areas' );
	$list( 'skrine_sector', 'sector-v2', 'sector', 'Sectors' );

	// (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
	// // the practice areas' common questions (those switched on), each with its answer and page
	// $qa = array();
	// foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) ) as $p ) {
		// foreach ( function_exists( 'skrine_practice_faq' ) ? skrine_practice_faq( $p->ID ) : array() as $x ) {
			// $qa[] = '- ' . $x['q'] . ' ' . implode( ' ', skrine_lines( $x['a'] ) ) . ' ([' . html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) . '](' . skrine_aeo_url( 'practice-area-v2.html?area=' . $p->post_name ) . '))';
		// }
	// }
	// if ( $qa ) {
		// $out[] = '';
		// $out[] = '## Common questions';
		// $out   = array_merge( $out, $qa );
	// }

	// partners and consultants (they have profile pages)
	$roles  = skrine_person_roles();
	$people = array();
	foreach ( get_posts( array( 'post_type' => 'skrine_person', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) ) as $p ) {
		$group = skrine_meta( $p->ID, 'group' );
		if ( ! in_array( $group, array( 'partners', 'consultants' ), true ) ) {
			continue;
		}
		$areas    = skrine_lines( skrine_meta( $p->ID, 'key_areas' ) ) ?: skrine_lines( skrine_meta( $p->ID, 'areas' ) );
		$people[] = '- [' . html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) . '](' . skrine_aeo_url( 'profile.html?p=' . skrine_person_slug( $p->post_title ) ) . '), '
			. $roles[ $group ] . ( $areas ? ': ' . implode( ', ', array_slice( $areas, 0, 5 ) ) : '' );
	}
	if ( $people ) {
		$out[] = '';
		$out[] = '## Partners and consultants';
		$out   = array_merge( $out, $people );
	}

	// the latest alerts with a page of their own
	$map    = skrine_item_map( 'skrine_alert' );
	$alerts = array();
	foreach ( get_posts( array( 'post_type' => 'skrine_alert', 'post_status' => 'publish', 'numberposts' => 120, 'orderby' => 'date', 'order' => 'DESC', 'suppress_filters' => true ) ) as $p ) {
		$slug = skrine_slugify( $p->post_title );
		if ( empty( $map[ $slug ] ) ) {
			continue;
		}
		$alerts[] = '- [' . html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) . '](' . skrine_aeo_url( 'alert.html?a=' . rawurlencode( $slug ) ) . ') (' . get_the_date( 'j F Y', $p ) . ')';
		if ( count( $alerts ) >= 60 ) {
			break;
		}
	}
	if ( $alerts ) {
		$out[] = '';
		$out[] = '## Latest alerts';
		$out   = array_merge( $out, $alerts );
		$out[] = '- [All alerts](' . skrine_aeo_url( 'alerts.html' ) . ')';
	}
	$txt = implode( "\n", $out ) . "\n";
	set_transient( $key, $txt, DAY_IN_SECONDS );
	return $txt;
}

add_action( 'wp_loaded', function () {
	if ( is_admin() ) {
		return;
	}
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' ) . '/llms.txt' !== $path ) {
		return;
	}
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' ); // for AI tools, not a search result of its own
	echo skrine_aeo_llms(); // phpcs:ignore WordPress.Security.EscapeOutput -- plain text
	exit;
} );

/* ---------- robots.txt: the AI crawlers ---------- */
function skrine_aeo_bots() {
	return array(
		// fetch a page to answer someone's question, and cite it with a link
		'answer'   => array( 'OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'Perplexity-User', 'Claude-SearchBot', 'Claude-User' ),
		// copy pages to train future AI models
		'training' => array( 'GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'meta-externalagent' ),
	);
}

add_filter( 'robots_txt', function ( $output, $public ) {
	if ( ! $public ) {
		return $output; // "Discourage search engines" (e.g. staging): left as WordPress has it
	}
	$bots  = skrine_aeo_bots();
	$train = 'block' === get_option( 'skrine_ai_training', 'allow' ) ? 'Disallow: /' : "Allow: /\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php";
	$out   = rtrim( (string) $output ) . "\n\n# AI assistants (Skrine → Settings → AI crawlers)\n";
	$out  .= '# Answer bots: fetch pages to answer questions and cite Skrine' . "\n";
	foreach ( $bots['answer'] as $b ) {
		$out .= 'User-agent: ' . $b . "\n";
	}
	$out .= "Allow: /\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\n";
	$out .= '# Training bots: ' . ( 'Disallow: /' === $train ? 'blocked' : 'allowed' ) . "\n";
	foreach ( $bots['training'] as $b ) {
		$out .= 'User-agent: ' . $b . "\n";
	}
	$out .= $train . "\n\n";
	$out .= '# A guide to this site for AI tools: ' . home_url( '/llms.txt' ) . "\n";
	return $out;
}, 99, 2 );

/* ---------- Skrine → Settings → AI crawlers ---------- */
add_action( 'admin_init', function () {
	register_setting( 'skrine_settings', 'skrine_aeo_profiles', array(
		'type'              => 'string',
		'default'           => '',
		'sanitize_callback' => function ( $v ) {
			$keep = array();
			foreach ( skrine_lines( $v ) as $u ) {
				if ( preg_match( '#^https?://#i', $u ) ) {
					$keep[] = esc_url_raw( $u );
				}
			}
			return implode( "\n", $keep );
		},
	) );
	register_setting( 'skrine_settings', 'skrine_ai_training', array(
		'type'              => 'string',
		'default'           => 'allow',
		'sanitize_callback' => function ( $v ) {
			return 'block' === $v ? 'block' : 'allow';
		},
	) );
} );

add_action( 'skrine_settings_fields', function () {
	$v = get_option( 'skrine_ai_training', 'allow' );
	?>
	<h2>AI crawlers</h2>
	<p>AI assistants that fetch a page to answer someone's question and cite Skrine with a link (ChatGPT search, Perplexity, Claude) are always allowed.
		Other AI crawlers copy pages to train future AI models (OpenAI's GPTBot, Anthropic's ClaudeBot, Google-Extended, Common Crawl …). Google Search is not affected either way.</p>
	<p>
		<label><input type="radio" name="skrine_ai_training" value="allow" <?php checked( 'allow', $v ); ?>> Allow training crawlers too</label><br>
		<label><input type="radio" name="skrine_ai_training" value="block" <?php checked( 'block', $v ); ?>> Block training crawlers (answers still allowed)</label>
	</p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="skrine_aeo_profiles">The firm's directory profiles</label></th>
			<td><textarea class="large-text code" rows="5" id="skrine_aeo_profiles" name="skrine_aeo_profiles" placeholder="https://chambers.com/law-firm/skrine-asia-pacific-…"><?php echo esc_textarea( get_option( 'skrine_aeo_profiles', '' ) ); ?></textarea>
				<p class="description">One address per line: Skrine's pages on Chambers, Legal 500, IFLR1000, asialaw, law.asia … (the sites AI assistants quote most).
					They are added to the firm's structured data ("sameAs"), so AI tools know those rankings are about this firm. LinkedIn is added from Appearance → Customize.</p></td>
		</tr>
	</table>
	<p class="description">Written into <a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank">robots.txt</a>. Crawlers that follow robots.txt obey it; it is a request, not a lock.
		The site also has a guide for AI tools at <a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank">/llms.txt</a>.</p>
	<?php
} );
