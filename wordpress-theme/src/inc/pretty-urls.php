<?php
/**
 * Clean addresses: /insights/alerts instead of alerts.html, /practice-areas/banking-and-finance instead of
 * practice-area-v2.html?area=banking-and-finance.
 *
 * - The design (and its scripts) still link to "x.html?…". Here those links are turned into the clean address:
 *   in the page as WordPress sends it (for search engines), and in the browser for links the scripts draw
 *   (js: skrine_pretty_head()). An old ".html" address that is still opened gets a permanent (301) redirect.
 * - A clean item address (/insights/alerts/<alert>) opens the design page with its ?a=<alert>, and the design's
 *   scripts read it from window.SKRINE_QS (build.js patches "location.search" in the theme's copies).
 * - The map below is the one place to change an address. After a change, save Settings → Permalinks once.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* design page => clean address ('' = the home page) */
function skrine_pretty_pages() {
	return array(
		'home'                     => '',
		'our-story'                => 'our-story',
		'awards'                   => 'our-story/awards',
		'capabilities-v2'          => 'practice-areas',
		'sectors-v2'               => 'sectors',
		'people'                   => 'people',
		'china-desk'               => 'china-desk',
		'india-desk'               => 'india-desk',
		// 'alerts'                   => 'insights/alerts',
		'alerts'                   => 'insights/legal-updates', // 2.41.9: Alerts are called Legal Updates
		'publications'             => 'insights/publications',
		'archive'                  => 'insights/archive',
		'news-events'              => 'news-events',
		'careers'                  => 'careers',
		'professional-development' => 'careers/life-at-skrine/professional-development',
		'skrine-dragons'           => 'careers/life-at-skrine/skrine-dragons',
		'sports-social'            => 'careers/life-at-skrine/sports-and-social',
		'social-responsibility'    => 'careers/life-at-skrine/social-responsibility',
		'skrine-awards'            => 'careers/life-at-skrine/skrine-awards',
		'contact'                  => 'contact',
		'disclaimer'               => 'disclaimer',
		'pdpa-notice'              => 'pdpa-notice',
		'search'                   => 'search',
		'subscribe'                => 'subscribe',
		'unsubscribe'              => 'unsubscribe',
	);
}

/* the design's earlier versions of a page: their links go to the latest one's address */
function skrine_pretty_aliases() {
	return array(
		'index'                  => 'home',
		'capabilities'           => 'capabilities-v2',
		'capabilities-classic'   => 'capabilities-v2',
		'capabilities-directory' => 'capabilities-v2',
		'capabilities-tiles'     => 'capabilities-v2',
		'sectors'                => 'sectors-v2',
		'people-fade'            => 'people',
		'practice-area'          => 'practice-area-v2',
		'sector'                 => 'sector-v2',
	);
}

/* item pages: [ design page, its ?parameters, clean address before them ] (more specific first) */
function skrine_pretty_items() {
	return array(
		// array( 'alert', array( 'a' ), 'insights/alerts' ),
		array( 'alert', array( 'a' ), 'insights/legal-updates' ),
		array( 'archive-article', array( 'c', 'a' ), 'insights/archive' ),
		array( 'archive-collection', array( 'c' ), 'insights/archive' ),
		array( 'news', array( 'n' ), 'news-events/news' ),
		array( 'event', array( 'e' ), 'news-events/events' ),
		array( 'profile', array( 'p' ), 'people' ),
		array( 'job', array( 'j' ), 'careers/jobs' ),
		array( 'life-story', array( 'n' ), 'careers/life-at-skrine/stories' ),
		array( 'practice-area-v2', array( 'disputes' ), 'practice-areas/dispute-resolution' ),
		array( 'practice-area-v2', array( 'area' ), 'practice-areas' ),
		array( 'sector-v2', array( 'sector' ), 'sectors' ),
		// 2.28.0: an honour's page, under the Awards page (our-story/awards/chambers-asia-pacific/2027)
		array( 'award', array( 'd', 'e' ), 'our-story/awards' ),
	);
}

/* ---------- design link → clean address ---------- */

// "alerts.html?q=x#y" (or the full address) → "https://…/insights/alerts?q=x#y"; anything else is returned as it is
function skrine_pretty_url( $url ) {
	$url = (string) $url;
	if ( '' === $url || '#' === $url[0] || false === stripos( $url, '.html' ) ) {
		return $url;
	}
	$home = home_url( '/' );
	$base = (string) wp_parse_url( $home, PHP_URL_PATH );
	if ( 0 === stripos( $url, $home ) ) {
		$rel = substr( $url, strlen( $home ) );
	} elseif ( preg_match( '#^[a-z][a-z0-9+.-]*:|^//#i', $url ) ) {
		return $url;   // another site, mailto: …
	} elseif ( '/' === $url[0] ) {
		if ( 0 !== strpos( $url, $base ) ) {
			return $url;
		}
		$rel = substr( $url, strlen( $base ) );
	} else {
		$rel = $url;
	}
	if ( ! preg_match( '#^([a-z0-9-]+)\.html(\?[^\#]*)?(\#.*)?$#i', ltrim( $rel, '/' ), $m ) ) {
		return $url;
	}
	$q = array();
	if ( ! empty( $m[2] ) ) {
		parse_str( html_entity_decode( substr( $m[2], 1 ), ENT_QUOTES, 'UTF-8' ), $q );
	}
	$path = skrine_pretty_path( strtolower( $m[1] ), $q );
	if ( null === $path ) {
		return $url;
	}
	$out = home_url( '' === $path ? '/' : '/' . $path );
	if ( $q ) {
		$out .= '?' . http_build_query( $q, '', '&', PHP_QUERY_RFC3986 );
	}
	return $out . ( isset( $m[3] ) ? $m[3] : '' );
}

// design page + its query (the item parameters are taken out of $q) → clean path, or null
function skrine_pretty_path( $slug, &$q ) {
	$alias = skrine_pretty_aliases();
	if ( isset( $alias[ $slug ] ) ) {
		$slug = $alias[ $slug ];
	}
	foreach ( skrine_pretty_items() as $it ) {
		if ( $it[0] !== $slug ) {
			continue;
		}
		$parts = array();
		foreach ( $it[1] as $param ) {
			if ( ! isset( $q[ $param ] ) || ! is_string( $q[ $param ] ) || '' === $q[ $param ] ) {
				continue 2;
			}
			$parts[] = rawurlencode( $q[ $param ] );
		}
		foreach ( $it[1] as $param ) {
			unset( $q[ $param ] );
		}
		return $it[2] . '/' . implode( '/', $parts );
	}
	$pages = skrine_pretty_pages();
	return isset( $pages[ $slug ] ) ? $pages[ $slug ] : null;
}

// a clean path ("insights/alerts") → its design page ("alerts"), for the menu's "you are here"
function skrine_pretty_slug_for_path( $path ) {
	$path = trim( strtolower( $path ), '/' );
	$hit  = array_search( $path, skrine_pretty_pages(), true );
	return false === $hit ? '' : $hit;
}

/* ---------- clean address → design page ---------- */
add_filter( 'query_vars', function ( $vars ) {
	return array_merge( $vars, array( 'sk_k', 'sk_v', 'sk_k2', 'sk_v2' ) );
} );

function skrine_pretty_rules() {
	foreach ( skrine_pretty_pages() as $slug => $path ) {
		if ( '' !== $path ) {
			add_rewrite_rule( '^' . preg_quote( $path, '#' ) . '/?$', 'index.php?pagename=' . $slug . '&sk_k=_', 'top' );
		}
	}
	foreach ( skrine_pretty_items() as $it ) {
		$re = '^' . preg_quote( $it[2], '#' );
		$to = 'index.php?pagename=' . $it[0];
		foreach ( $it[1] as $i => $param ) {
			$re .= '/([^/]+)';
			$to .= '&' . ( $i ? 'sk_k2=' : 'sk_k=' ) . $param . '&' . ( $i ? 'sk_v2=' : 'sk_v=' ) . '$matches[' . ( $i + 1 ) . ']';
		}
		add_rewrite_rule( $re . '/?$', $to, 'top' );
	}
}
add_action( 'init', 'skrine_pretty_rules', 9 );

// the item's ?parameter goes where the design pages and inc/seo.php look for it ($_GET)
add_filter( 'request', function ( $qv ) {
	if ( empty( $qv['sk_k'] ) ) {
		return $qv;
	}
	$GLOBALS['skrine_pretty_hit'] = true;
	foreach ( array( array( 'sk_k', 'sk_v' ), array( 'sk_k2', 'sk_v2' ) ) as $kv ) {
		if ( ! empty( $qv[ $kv[0] ] ) && '_' !== $qv[ $kv[0] ] && isset( $qv[ $kv[1] ] ) ) {
			// $_GET[ $qv[ $kv[0] ] ] = $_REQUEST[ $qv[ $kv[0] ] ] = sanitize_title( rawurldecode( $qv[ $kv[1] ] ) );
			$_GET[ $qv[ $kv[0] ] ] = $_REQUEST[ $qv[ $kv[0] ] ] = skrine_item_key( rawurldecode( $qv[ $kv[1] ] ) );
		}
		unset( $qv[ $kv[0] ], $qv[ $kv[1] ] );
	}
	return $qv;
}, 1 );

// WordPress must not "correct" a clean address
add_filter( 'redirect_canonical', function ( $redirect ) {
	return empty( $GLOBALS['skrine_pretty_hit'] ) ? $redirect : false;
}, 20 );

/* ---------- an old ".html" address: 301 to the clean one ---------- */
add_action( 'template_redirect', function () {
	if ( is_admin() || is_customize_preview() || 'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET' ) ) {
		return;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! preg_match( '#\.html(\?|$)#i', $uri ) ) {
		return;
	}
	$to = skrine_pretty_url( $uri );
	if ( $to !== $uri && 0 === strpos( $to, home_url() ) ) {
		wp_redirect( $to, 301, 'Skrine' );
		exit;
	}
}, -1 );

/* ---------- 2.41.9: the earlier clean addresses of Legal Updates (/insights/alerts, /insights/alerts/<update>): 301 to the new ones ----------
   (the old site's longer addresses, /insights/alerts/<month>/<alert>, are still matched by inc/redirects.php) */
add_action( 'template_redirect', function () {
	if ( is_admin() || is_customize_preview() || 'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET' ) ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( ! preg_match( '#^' . preg_quote( $home, '#' ) . '/insights/alerts(/[^/]+)?/?$#i', $path, $m ) ) {
		return;
	}
	$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
	wp_redirect( home_url( 'insights/legal-updates' . ( isset( $m[1] ) ? $m[1] : '' ) ) . ( '' !== $query ? '?' . $query : '' ), 301, 'Skrine' );
	exit;
}, -2 );

/* ---------- WordPress's own links (menus, canonical, sitemaps, Rank Math) ---------- */
foreach ( array( 'page_link', 'post_type_link', 'get_canonical_url', 'wpseo_canonical', 'wpseo_opengraph_url', 'rank_math/frontend/canonical', 'rank_math/opengraph/url' ) as $hook ) {
	add_filter( $hook, 'skrine_pretty_url', 20 );
}

/* ---------- links in the page as it is sent ---------- */
add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() ) {
		return;
	}
	ob_start( function ( $html ) {
		return preg_replace_callback( '#\b(href|action)=(["\'])([^"\'<>]*?\.html[^"\'<>]*)\2#i', function ( $m ) {
			$new = skrine_pretty_url( html_entity_decode( $m[3], ENT_QUOTES, 'UTF-8' ) );
			return $new === html_entity_decode( $m[3], ENT_QUOTES, 'UTF-8' ) ? $m[0] : $m[1] . '=' . $m[2] . esc_attr( $new ) . $m[2];
		}, $html );
	} );
}, 99 );

/* ---------- in the browser: the page's own design file and query, and the same link rules ----------
   Printed first in <head> (build.js), before the design's scripts run. */
function skrine_pretty_head() {
	$slug = skrine_template_slug();
	$qs   = http_build_query( wp_unslash( $_GET ), '', '&', PHP_QUERY_RFC3986 ); // phpcs:ignore WordPress.Security.NonceVerification
	$cfg  = array(
		'home'  => home_url( '/' ),
		'pages' => skrine_pretty_pages(),
		'alias' => skrine_pretty_aliases(),
		'items' => skrine_pretty_items(),
	);
	?>
  <script>
  window.SKRINE_FILE = <?php echo wp_json_encode( ( 'home' === $slug || '' === $slug ? 'index' : $slug ) . '.html' ); ?>;
  window.SKRINE_QS = <?php echo wp_json_encode( $qs ? '?' . $qs : '' ); ?>;
  /* the theme folder (2.21.1): scripts find images and their helper scripts here, not from their own address,
     which a cache plugin's Combine/Minify (LiteSpeed: /wp-content/litespeed/…) changes */
  window.SKRINE_THEME = <?php echo wp_json_encode( trailingslashit( get_template_directory_uri() ) ); ?>;
  (function (P) {
    /* "alerts.html?q=x" → "/insights/alerts?q=x" (the same rules as skrine_pretty_url() in inc/pretty-urls.php) */
    function pretty(h) {
      if (!h || h.indexOf(".html") < 0 || h.charAt(0) === "#") return h;
      var u;
      try { u = new URL(h, P.home); } catch (e) { return h; }
      if (u.origin !== new URL(P.home).origin || u.pathname.indexOf(new URL(P.home).pathname) !== 0) return h;
      var m = u.pathname.slice(new URL(P.home).pathname.length).match(/^([a-z0-9-]+)\.html$/i);
      if (!m) return h;
      var slug = m[1].toLowerCase();
      if (P.alias[slug]) slug = P.alias[slug];
      var q = u.searchParams, path = null;
      for (var i = 0; i < P.items.length && path === null; i++) {
        var it = P.items[i];
        if (it[0] !== slug || !it[1].every(function (k) { return q.get(k); })) continue;
        path = it[2] + "/" + it[1].map(function (k) { return encodeURIComponent(q.get(k)); }).join("/");
        it[1].forEach(function (k) { q.delete(k); });
      }
      if (path === null && Object.prototype.hasOwnProperty.call(P.pages, slug)) path = P.pages[slug];
      if (path === null) return h;
      var s = q.toString();
      return P.home + path + (s ? "?" + s : "") + u.hash;
    }
    function fix(a) {
      var h = a.getAttribute("href");
      if (h && h.indexOf(".html") > -1) { var n = pretty(h); if (n !== h) a.setAttribute("href", n); }
    }
    function scan(n) {
      if (n.nodeType !== 1) return;
      if (n.tagName === "A") fix(n);
      if (n.querySelectorAll) Array.prototype.forEach.call(n.querySelectorAll('a[href*=".html"]'), fix);
    }
    new MutationObserver(function (list) {
      list.forEach(function (m) {
        if (m.type === "attributes") fix(m.target);
        else Array.prototype.forEach.call(m.addedNodes, scan);
      });
    }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ["href"] });
    window.SkrinePretty = pretty;
  })(<?php echo wp_json_encode( $cfg, JSON_UNESCAPED_SLASHES ); ?>);
  </script>
	<?php
}
