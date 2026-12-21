<?php
/**
 * Hands Alerts, Publications, News, Events and Deals to the design's JavaScript, in the same
 * shape as the old js/*-data.js files (window.SKRINE_ALERTS, SKRINE_NEWS, …).
 * Until the import has run, the design's own data files are used instead.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* same rule as slugify() in js/article-common.js, so ?a=<slug> links line up */
function skrine_slugify( $s ) {
	$s = strtolower( remove_accents( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) );
	$s = str_replace( array( "\u{2019}", "'", '.' ), '', $s );
	// $s = preg_replace( '/[^a-z0-9]+/', '-', $s );
	// $s = trim( $s, '-' );
	// return rtrim( substr( $s, 0, 80 ), '-' );
	// Chinese characters are kept (Chinese-language alerts had an empty address), and the cut is at 140 characters,
	// not 80 bytes (some long alert titles were identical in their first 80 characters): same as the JS
	$s = preg_replace( '/[^a-z0-9\x{3400}-\x{9fff}]+/u', '-', $s );
	$s = trim( $s, '-' );
	return rtrim( function_exists( 'mb_substr' ) ? mb_substr( $s, 0, 140, 'UTF-8' ) : substr( $s, 0, 140 ), '-' );
}

/* an item key from the address (?a=…, ?n=…): like sanitize_title, but a Chinese-language item's key keeps its
   characters (sanitize_title would turn them into %xx and the item would not be found) */
function skrine_item_key( $s ) {
	$s = (string) $s;
	if ( preg_match( '/[\x{3400}-\x{9fff}]/u', $s ) ) {
		return preg_replace( '/[^a-z0-9\x{3400}-\x{9fff}-]+/u', '', strtolower( $s ) );
	}
	return sanitize_title( $s );
}

/* profile.html?p=<slug>: same rule as profileSlug() in js/article-common.js (no length limit) */
function skrine_person_slug( $name ) {
	$s = strtolower( remove_accents( html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' ) ) );
	$s = str_replace( array( "\u{2019}", "'", '.' ), '', $s );
	return trim( preg_replace( '/[^a-z0-9]+/', '-', $s ), '-' );
}

/* "## Heading" then one item per line → [ heading, items[] ]. A blank line starts a new group.
   $keep_dash: keep "- " at the start of a line (jobs use it for sub-points). */
/* A person's Selected experience: "## Practice area" starts a tab, one matter per line under it, and (2.40.17)
   "### Heading" is a sub-heading inside the tab that groups the matters below it (shown unnumbered, js/profile.js),
   and (2.40.20) "-- text" is a sub-point of the matter above it (a bullet under that matter).
   Blank lines are ignored here, so a gap before or after a sub-heading never starts an unnamed tab. */
function skrine_experience( $v ) {
	$lines = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $v ) as $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		// a sub-heading is kept as a matter line marked "\x01" (skrine_sections would read "###" as a new tab)
		// $lines[] = preg_match( '/^\s*#{3,}\s*(.+)$/u', $line, $m ) ? "\x01" . trim( $m[1] ) : $line;
		// (2.40.20) a sub-point ("-- text", under the matter above it) is kept marked "\x02"
		if ( preg_match( '/^\s*#{3,}\s*(.+)$/u', $line, $m ) ) {
			$lines[] = "\x01" . trim( $m[1] );
		} elseif ( preg_match( '/^\s*--\s*(.+)$/u', $line, $m ) ) {
			$lines[] = "\x02" . trim( $m[1] );
		} else {
			$lines[] = $line;
		}
	}
	return array_map( function ( $s ) {
		return array(
			'area'    => $s['heading'],
			// 'matters' => array_map( function ( $it ) { return 0 === strpos( $it, "\x01" ) ? '### ' . substr( $it, 1 ) : $it; }, $s['items'] ),
			'matters' => array_map( function ( $it ) {
				if ( 0 === strpos( $it, "\x01" ) ) {
					return '### ' . substr( $it, 1 );
				}
				return 0 === strpos( $it, "\x02" ) ? '-- ' . substr( $it, 1 ) : $it;
			}, $s['items'] ),
		);
	}, skrine_sections( implode( "\n", $lines ) ) );
}

function skrine_sections( $v, $keep_dash = false ) {
	$out   = array();
	$cur   = null;
	$blank = false;
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $v ) as $line ) {
		$line = trim( $line );
		if ( $line === '' ) {
			$blank = true;
			continue;
		}
		if ( $blank && $cur && strpos( $line, '##' ) !== 0 ) {
			$out[] = $cur;
			$cur   = array( 'heading' => '', 'items' => array() );
		}
		$blank = false;
		if ( strpos( $line, '##' ) === 0 ) {
			if ( $cur ) {
				$out[] = $cur;
			}
			$cur = array( 'heading' => trim( ltrim( $line, '#' ) ), 'items' => array() );
			continue;
		}
		if ( ! $cur ) {
			$cur = array( 'heading' => '', 'items' => array() );
		}
		$cur['items'][] = $keep_dash ? $line : preg_replace( '/^[-•*]\s+/u', '', $line );
	}
	if ( $cur ) {
		$out[] = $cur;
	}
	return $out;
}

/* quote text, then "— Source"; a blank line between quotes → [ quote, source ] */
function skrine_quotes( $v ) {
	$out = array();
	foreach ( preg_split( '/\n\s*\n/', str_replace( "\r", '', (string) $v ) ) as $block ) {
		$lines  = array_values( array_filter( array_map( 'trim', explode( "\n", $block ) ), 'strlen' ) );
		$source = '';
		if ( count( $lines ) > 1 && preg_match( '/^(—|–|--|-)\s*(.+)$/u', end( $lines ), $m ) ) {
			$source = $m[2];
			array_pop( $lines );
		}
		$quote = trim( implode( ' ', $lines ), " \t\"“”" );
		if ( $quote !== '' ) {
			$out[] = array( 'quote' => $quote, 'source' => $source );
		}
	}
	return $out;
}

/* editor text → plain paragraphs (the profile overview) */
function skrine_paragraphs( $content ) {
	$html = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );
	$out  = array();
	/* before 2.41.8 the pattern was  #</p>|<br\s*\/?>\s*<br\s*\/?>#i  (only spaces allowed between the two breaks) */
	// 2.41.8: two line breaks with a space or &nbsp; between them (as the visual editor saves an empty line) also start a new paragraph
	foreach ( preg_split( '#</p>|<br\s*/?>(?:\s|&nbsp;|&\#0*160;|\xC2\xA0)*<br\s*/?>#i', $html ) as $part ) {
		// $t = trim( html_entity_decode( wp_strip_all_tags( $part ), ENT_QUOTES, 'UTF-8' ) );
		// 2.41.8: a single line break inside a paragraph becomes a space, so the words either side don't run together
		$t = trim( preg_replace( '/[ \t]+/', ' ', html_entity_decode( wp_strip_all_tags( preg_replace( '#<br\s*/?\s*>#i', ' ', $part ) ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( $t !== '' ) {
			$out[] = $t;
		}
	}
	return $out;
}

function skrine_lines( $v ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $v ) ), 'strlen' ) );
}

function skrine_names_text( $names ) {
	if ( count( $names ) < 2 ) {
		return implode( '', $names );
	}
	$last = array_pop( $names );
	return implode( ', ', $names ) . ' and ' . $last;
}

function skrine_term( $post_id, $tax ) {
	$t = get_the_terms( $post_id, $tax );
	return ( $t && ! is_wp_error( $t ) ) ? html_entity_decode( $t[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
}

function skrine_thumb( $post_id, $size = 'large' ) {
	$id = get_post_thumbnail_id( $post_id );
	// return $id ? (string) wp_get_attachment_image_url( $id, $size ) : '';
	return $id ? skrine_abs_url( (string) wp_get_attachment_image_url( $id, $size ) ) : '';
}

/* Media Library addresses in full ("https://…/wp-content/uploads/x.png").
   Some hosts and plugins shorten them to "/wp-content/uploads/x.png"; the design's scripts take an address that is
   not a full one for a file name of their own (People looked in "current design/images/people/" and showed no photo). */
function skrine_abs_url( $url ) {
	$url = (string) $url;
	if ( '' !== $url && '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		$home = wp_parse_url( home_url( '/' ) );
		$url  = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $url;
	}
	return $url;
}
add_filter( 'wp_get_attachment_url', 'skrine_abs_url', PHP_INT_MAX );
add_filter( 'wp_get_attachment_image_src', function ( $img ) {
	if ( is_array( $img ) && ! empty( $img[0] ) ) {
		$img[0] = skrine_abs_url( $img[0] );
	}
	return $img;
}, PHP_INT_MAX );

function skrine_body( $post ) {
	$c = $post->post_content;
	$c = has_blocks( $c ) ? do_blocks( $c ) : wpautop( $c );
	return do_shortcode( $c );
}

function skrine_summary( $post, $words = 40 ) {
	if ( trim( $post->post_excerpt ) !== '' ) {
		return $post->post_excerpt;
	}
	return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), $words, '…' );
}

function skrine_query( $type ) {
	$args = array(
		'post_type'        => $type,
		'post_status'      => 'publish',
		'numberposts'      => -1,
		'suppress_filters' => true,
	);
	if ( $type === 'skrine_deal' || $type === 'skrine_job' ) {
		$args['orderby'] = array( 'menu_order' => 'ASC', 'date' => 'DESC' );
		if ( $type === 'skrine_job' ) {
			// a job ticked "Hide from the website" is left out of the Careers page, its own page and the sitemap
			$args['meta_query'] = array(
				'relation' => 'OR',
				array( 'key' => '_sk_hidden', 'compare' => 'NOT EXISTS' ),
				array( 'key' => '_sk_hidden', 'value' => '1', 'compare' => '!=' ),
			);
		}
	} elseif ( $type === 'skrine_person' ) {
		$args['orderby'] = array( 'menu_order' => 'ASC', 'title' => 'ASC' );
	} else {
		$args['orderby'] = 'date';
		$args['order']   = 'DESC';
	}
	return get_posts( $args );
}

/* has this content type been set up in WordPress yet? (imported, or posts added by hand)
 * Until then the design's own data files are used, so the site never shows empty lists. */
function skrine_type_ready( $type ) {
	if ( in_array( $type, (array) get_option( 'skrine_imported_types', array() ), true ) ) {
		return true;
	}
	$c = wp_count_posts( $type );
	return $c && ( (int) $c->publish + (int) $c->draft + (int) $c->future + (int) $c->private ) > 0;
}

/* an alert's "Related documents" (2.22.0): [ { title, url } ], web addresses only, in the order chosen */
function skrine_alert_docs( $id ) {
	return skrine_docs_list( (string) skrine_meta( $id, 'docs' ) );
}

/* the same, from the field's saved JSON (also the unsaved field, for the live preview: inc/alert-tools.php) */
/* 2.41.21: a person's "Panel memberships" list (JSON rows from wp-admin): [{ role, org, abbr, note }],
   empty when its switch is off or no row has an institution */
function skrine_person_panels( $json, $on ) {
	if ( ! $on ) {
		return array();
	}
	$rows = json_decode( (string) $json, true );
	$out  = array();
	foreach ( is_array( $rows ) ? $rows : array() as $r ) {
		$x = array();
		foreach ( array( 'role', 'org', 'abbr', 'note' ) as $k ) {
			$x[ $k ] = isset( $r[ $k ] ) ? trim( (string) $r[ $k ] ) : '';
		}
		if ( '' !== $x['org'] || '' !== $x['abbr'] ) {
			$out[] = $x;
		}
	}
	return $out;
}

/* 2.41.21: the same rules as SkrineProfile.parsePanel / splitPanels (new design/js/profile-helpers.js):
   a Credentials line that mentions a "panel" → { role, org, abbr, note } */
function skrine_panel_parse( $item ) {
	$orgs = array(
		'AIAC'   => 'Asian International Arbitration Centre',
		'SIAC'   => 'Singapore International Arbitration Centre',
		'HKIAC'  => 'Hong Kong International Arbitration Centre',
		'ICC'    => 'International Chamber of Commerce',
		'ICSID'  => 'International Centre for Settlement of Investment Disputes',
		'THAC'   => 'Thailand Arbitration Center',
		'SIDREC' => 'Securities Industry Dispute Resolution Center',
		'KCAB'   => 'Korean Commercial Arbitration Board',
		'LCIA'   => 'London Court of International Arbitration',
	);
	$txt  = preg_replace( '/\.\s*$/', '', trim( (string) $item ) );
	$note = '';
	$abbr = '';
	if ( preg_match( '/^(.+?)\s*\(([^()]*(?:\d|[a-z])[^()]*)\)\s*$/', $txt, $m ) ) {
		$txt  = $m[1];
		$note = $m[2];
	}
	if ( preg_match( '/^(Panel\s+[A-Z][a-z]+)(?:\s*,\s*|\s+of\s+|\s+)(.+)$/', $txt, $m ) ) {
		$role = $m[1];
		$org  = $m[2];
	} elseif ( preg_match( '/^[^,]+,\s*([^,]*\bPanel\b[^,]*),\s*(.+)$/i', $txt, $m ) ) {
		$role = $m[1];
		$org  = $m[2];
	} else {
		$role = 'Panel Member';
		$org  = $txt;
	}
	$role = ucfirst( $role );
	if ( isset( $orgs[ $org ] ) ) {
		$abbr = $org;
		$org  = $orgs[ $org ];
	} elseif ( preg_match( '/^(.+?)\s*\(([A-Z]{2,})\)\s*$/', $org, $m ) ) {
		$org  = $m[1];
		$abbr = $m[2];
	}
	return array( 'org' => $org, 'role' => $role, 'abbr' => $abbr, 'note' => $note );
}

/* the Credentials text without its panel lines (a "-- " sub-point goes with its item; a group left empty goes),
   and the panels from those lines, without repeats */
function skrine_panels_split( $text ) {
	$lines  = preg_split( '/\r\n|\r|\n/', (string) $text );
	$keep   = array();
	$panels = array();
	$seen   = array();
	$moved  = false;
	foreach ( $lines as $l ) {
		$t = trim( $l );
		if ( '' === $t || 0 === strpos( $t, '#' ) ) {
			$moved  = false;
			$keep[] = $l;
			continue;
		}
		if ( 0 === strpos( $t, '--' ) ) {
			if ( ! $moved ) {
				$keep[] = $l;
			}
			continue;
		}
		$moved = (bool) preg_match( '/\bpanel\b/i', $t );
		if ( $moved ) {
			$p = skrine_panel_parse( $t );
			$k = implode( '|', $p );
			if ( empty( $seen[ $k ] ) ) {
				$seen[ $k ] = 1;
				$panels[]   = $p;
			}
			continue;
		}
		$keep[] = $l;
	}
	// drop a "## Group" with nothing left under it
	$out = array();
	$n   = count( $keep );
	for ( $i = 0; $i < $n; $i++ ) {
		if ( preg_match( '/^\s*##\s/', $keep[ $i ] ) ) {
			$has = false;
			for ( $j = $i + 1; $j < $n && ! preg_match( '/^\s*##\s/', $keep[ $j ] ); $j++ ) {
				if ( '' !== trim( $keep[ $j ] ) ) {
					$has = true;
					break;
				}
			}
			if ( ! $has ) {
				continue;
			}
		}
		$out[] = $keep[ $i ];
	}
	$credentials = trim( preg_replace( "/\n{3,}/", "\n\n", implode( "\n", $out ) ) );
	return array( 'credentials' => $credentials, 'panels' => $panels );
}

function skrine_docs_list( $json ) {
	$rows = json_decode( (string) $json, true );
	$out  = array();
	foreach ( is_array( $rows ) ? $rows : array() as $r ) {
		$url = isset( $r['url'] ) ? esc_url_raw( trim( (string) $r['url'] ), array( 'http', 'https' ) ) : '';
		if ( '' === $url ) {
			continue;
		}
		$title = isset( $r['title'] ) ? trim( (string) $r['title'] ) : '';
		$out[] = array( 'title' => '' !== $title ? $title : rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ), 'url' => $url );
	}
	return $out;
}

/* ---------- one alert: [ its row in the lists, its full entry (null without text), ticked "Archive" ] ----------
   $with_body false: the full entry without its text (cheaper, for lists) */
function skrine_alert_parts( $p, $refs, $with_body = true ) {
	// only people still at Skrine (in People): someone who has left is no longer named, anywhere
	$authors = array_values( array_filter( skrine_lines( skrine_meta( $p->ID, 'authors' ) ), function ( $n ) {
		return '' !== skrine_person_known( $n );
	} ) );
	// the practice area(s) it belongs to: "area:<slug>" … (the practice pages list it in their Insights)
	$areas = array_values( array_filter( skrine_lines( skrine_meta( $p->ID, 'areas' ) ), function ( $k ) use ( $refs ) {
		return isset( $refs[ $k ] );
	} ) );
	$item = array(
		'title'    => $p->post_title,
		'label'    => skrine_meta( $p->ID, 'label' ) ?: null,
		'date'     => get_the_date( 'Y-m-d', $p ),
		'topic'    => skrine_term( $p->ID, 'skrine_topic' ),
		// 'practice' => skrine_meta( $p->ID, 'practice' ),
		// (2.18.0: left empty, the first practice area chosen on the alert)
		'practice' => skrine_meta( $p->ID, 'practice' ) ?: ( $areas ? $refs[ $areas[0] ][0] : '' ),
		'authors'  => skrine_names_text( $authors ),
		'excerpt'  => skrine_summary( $p ),
		'areas'    => $areas,
	);
	$img = skrine_thumb( $p->ID );
	if ( $img ) {
		$item['image'] = $img;
		// the part of the photo to keep in view ("Photo position")
		$focus = (string) skrine_meta( $p->ID, 'image_focus' );
		if ( preg_match( '/^\d{1,3}% \d{1,3}%$/', $focus ) ) {
			$item['focus'] = $focus;
		}
	}
	$archived = (bool) skrine_meta( $p->ID, 'archived' );
	$entry    = null;
	if ( trim( $p->post_content ) !== '' ) {
		$slug  = skrine_slugify( $p->post_title );
		$notes = array();
		foreach ( skrine_lines( skrine_meta( $p->ID, 'notes' ) ) as $i => $n ) {
			$notes[] = array( 'n' => $i + 1, 'html' => $n );
		}
		$entry = array(
			'slug'     => $slug,
			'title'    => $item['title'],
			'label'    => $item['label'],
			'date'     => $item['date'],
			'topic'    => $item['topic'],
			'practice' => $item['practice'],
			'authors'  => array_map( function ( $n ) { return array( 'name' => $n, 'role' => '' ); }, $authors ),
			'body'     => $with_body ? array( skrine_body( $p ) ) : array(),
			'notes'    => $notes,
			// PDFs to download, under the text (2.22.0, "Related documents" on the alert)
			'docs'     => skrine_alert_docs( $p->ID ),
			'archived' => $archived,
			// under the title, each linking to its page
			'areas'    => array_map( function ( $k ) use ( $refs ) {
				return array( 'title' => $refs[ $k ][0], 'href' => $refs[ $k ][1] );
			}, $areas ),
		);
	}
	return array( $item, $entry, $archived );
}

/* 2.42.2: every published alert, the most recently edited first (so, of two with the same title, the copy
   someone last worked on is the one shown) */
function skrine_alerts_latest_first() {
	return get_posts( array(
		'post_type'        => 'skrine_alert',
		'post_status'      => 'publish',
		'numberposts'      => -1,
		'suppress_filters' => true,
		'orderby'          => array( 'modified' => 'DESC', 'ID' => 'DESC' ),
	) );
}

/* ---------- the data sets ---------- */
function skrine_build_set( $set ) {
	switch ( $set ) {
		case 'alerts':
			$list = array();
			$full = array();
			$seen = array();
			$refs = skrine_area_refs();
			// (the loop below, before each alert's parts moved to skrine_alert_parts(), shared with the archived alerts)
			// foreach ( skrine_query( 'skrine_alert' ) as $p ) {
			// // $authors = skrine_lines( skrine_meta( $p->ID, 'authors' ) );
			// // only people still at Skrine (in People): someone who has left is no longer named, anywhere
			// $authors = array_values( array_filter( skrine_lines( skrine_meta( $p->ID, 'authors' ) ), function ( $n ) {
			// return '' !== skrine_person_known( $n );
			// } ) );
			// // the practice area(s) it belongs to: "area:<slug>" … (the practice pages list it in their Insights)
			// $areas = array_values( array_filter( skrine_lines( skrine_meta( $p->ID, 'areas' ) ), function ( $k ) use ( $refs ) {
			// return isset( $refs[ $k ] );
			// } ) );
			// $item    = array(
			// 'title'    => $p->post_title,
			// 'label'    => skrine_meta( $p->ID, 'label' ) ?: null,
			// 'date'     => get_the_date( 'Y-m-d', $p ),
			// 'topic'    => skrine_term( $p->ID, 'skrine_topic' ),
			// 'practice' => skrine_meta( $p->ID, 'practice' ),
			// 'authors'  => skrine_names_text( $authors ),
			// 'excerpt'  => skrine_summary( $p ),
			// 'areas'    => $areas,
			// );
			// $img = skrine_thumb( $p->ID );
			// if ( $img ) {
			// $item['image'] = $img;
			// // the part of the photo to keep in view ("Photo position")
			// $focus = (string) skrine_meta( $p->ID, 'image_focus' );
			// if ( preg_match( '/^\d{1,3}% \d{1,3}%$/', $focus ) ) {
			// $item['focus'] = $focus;
			// }
			// }
			// // $list[] = $item;
			// // ticked "Archive": kept in the Archive (inc/archive.php), not on the Alerts page or elsewhere; its page still opens
			// $archived = (bool) skrine_meta( $p->ID, 'archived' );
			// if ( ! $archived ) {
			// $list[] = $item;
			// }
			// if ( trim( $p->post_content ) !== '' ) {
			// $slug          = skrine_slugify( $p->post_title );
			// $notes         = array();
			// foreach ( skrine_lines( skrine_meta( $p->ID, 'notes' ) ) as $i => $n ) {
			// $notes[] = array( 'n' => $i + 1, 'html' => $n );
			// }
			// $full[ $slug ] = array(
			// 'slug'     => $slug,
			// 'title'    => $item['title'],
			// 'label'    => $item['label'],
			// 'date'     => $item['date'],
			// 'topic'    => $item['topic'],
			// 'practice' => $item['practice'],
			// 'authors'  => array_map( function ( $n ) { return array( 'name' => $n, 'role' => '' ); }, $authors ),
			// 'body'     => array( skrine_body( $p ) ),
			// 'notes'    => $notes,
			// 'archived' => $archived,
			// // under the title, each linking to its page
			// 'areas'    => array_map( function ( $k ) use ( $refs ) {
			// return array( 'title' => $refs[ $k ][0], 'href' => $refs[ $k ][1] );
			// }, $areas ),
			// );
			// }
			// }
			// foreach ( skrine_query( 'skrine_alert' ) as $p ) {
			// 2.42.2: two published alerts with the same title share one address; the most recently edited one wins
			// (before, the older copy overwrote the newer one, so edits didn't show, and the title was listed twice)
			foreach ( skrine_alerts_latest_first() as $p ) {
				list( $item, $entry, $archived ) = skrine_alert_parts( $p, $refs );
				// ticked "Archive": kept in the Archive (inc/archive.php), not on the Alerts page or elsewhere; its page still
				// opens, with its text served by year (/skrine-data/alert-archive-text.js), not with every page's alerts
				if ( $archived ) {
					continue;
				}
				$key = skrine_slugify( $p->post_title );
				if ( isset( $seen[ $key ] ) ) {
					continue;
				}
				$seen[ $key ] = 1;
				$list[] = $item;
				if ( $entry ) {
					$full[ $entry['slug'] ] = $entry;
				}
			}
			// back in date order for the list
			usort( $list, function ( $a, $b ) { return strcmp( $b['date'], $a['date'] ); } );
			// return array( 'SKRINE_ALERTS' => $list, 'SKRINE_ALERTS_FULL' => (object) $full );
			// the Alerts filter's settings per topic (Alerts → Topics)
			$topics = array();
			foreach ( (array) get_terms( array( 'taxonomy' => 'skrine_topic', 'hide_empty' => false ) ) as $t ) {
				if ( ! is_object( $t ) ) {
					continue;
				}
				$order = get_term_meta( $t->term_id, 'skrine_filter_order', true );
				$topics[ html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ] = array(
					'hide'  => (bool) get_term_meta( $t->term_id, 'skrine_filter_hide', true ),
					'order' => '' !== (string) $order ? (int) $order : null,
				);
			}
			return array( 'SKRINE_ALERTS' => $list, 'SKRINE_ALERTS_FULL' => (object) $full, 'SKRINE_ALERT_TOPICS' => (object) $topics );

		case 'alertarchive':
			// the archived alerts that have a page (the older alerts from skrine.com, and any ticked "Archive"):
			// their list details, for their pages, the Archive and the site search; the text is served by year
			$list = array();
			$refs = skrine_area_refs();
			$seen = array();
			// foreach ( skrine_query( 'skrine_alert' ) as $p ) {
			foreach ( skrine_alerts_latest_first() as $p ) {
				if ( ! skrine_meta( $p->ID, 'archived' ) || trim( $p->post_content ) === '' ) {
					continue;
				}
				// 2.42.2: same title twice → only the most recently edited copy
				$key = skrine_slugify( $p->post_title );
				if ( isset( $seen[ $key ] ) ) {
					continue;
				}
				$seen[ $key ] = 1;
				list( $item ) = skrine_alert_parts( $p, $refs, false );
				unset( $item['image'], $item['focus'], $item['areas'] );
				$list[] = array( 'slug' => skrine_slugify( $p->post_title ) ) + $item;
			}
			usort( $list, function ( $a, $b ) { return strcmp( $b['date'], $a['date'] ); } );
			return array( 'SKRINE_ALERTS_ARCHIVE' => $list );

		case 'publications':
			$list = array();
			foreach ( skrine_query( 'skrine_publication' ) as $p ) {
				$item = array(
					'title'     => $p->post_title,
					'date'      => get_the_date( 'Y-m-d', $p ),
					'cover'     => skrine_thumb( $p->ID ),
					'publisher' => skrine_meta( $p->ID, 'publisher' ),
					'topic'     => skrine_term( $p->ID, 'skrine_topic' ),
					'authors'   => skrine_lines( skrine_meta( $p->ID, 'authors' ) ),
					'summary'   => skrine_summary( $p, 80 ),
					// 'pdf'       => skrine_meta( $p->ID, 'pdf' ),
					// the link or PDF, only while "Full publication" is ticked
					'pdf'       => skrine_publication_full( $p->ID ),
				);
				// the write-up, shown in full in the pop-up (one paragraph each)
				if ( trim( $p->post_content ) !== '' ) {
					$item['body'] = skrine_paragraphs( $p->post_content );
				}
				// $list[] = $item;
				// ticked "Archive": in the Archive only (inc/archive.php)
				if ( ! skrine_meta( $p->ID, 'archived' ) ) {
					$list[] = $item;
				}
			}
			return array( 'SKRINE_PUBLICATIONS' => $list );

		case 'news':
			$list = array();
			$full = array();
			foreach ( skrine_query( 'skrine_news' ) as $p ) {
				$item   = array(
					'title'    => $p->post_title,
					'date'     => get_the_date( 'Y-m-d', $p ),
					'category' => skrine_term( $p->ID, 'skrine_news_cat' ),
					'image'    => skrine_thumb( $p->ID ),
					'people'   => skrine_lines( skrine_meta( $p->ID, 'people' ) ),
					'summary'  => skrine_summary( $p ),
				);
				// the point of the photo to keep in view where it is cropped ("More news" cards)
				$focus = skrine_meta( $p->ID, 'image_focus' );
				if ( $focus ) {
					$item['focus'] = $focus;
				}
				// $list[] = $item;
				// ticked "Archive": in the Archive only (inc/archive.php); its story page still opens, marked "Archived"
				$archived = (bool) skrine_meta( $p->ID, 'archived' );
				if ( ! $archived ) {
					$list[] = $item;
				}
				$item['archived'] = $archived;
				if ( trim( $p->post_content ) !== '' ) {
					$slug    = skrine_slugify( $p->post_title );
					$gallery = array();
					foreach ( array_filter( array_map( 'absint', explode( ',', (string) skrine_meta( $p->ID, 'gallery' ) ) ) ) as $aid ) {
						// 1536 px: sharp in the full-screen viewer, still light for the grid
						$u = wp_get_attachment_image_url( $aid, '1536x1536' );
						if ( $u ) {
							$gallery[] = $u;
						}
					}
					$full[ $slug ] = array_merge( $item, array(
						'slug'    => $slug,
						'hero'    => skrine_thumb( $p->ID, '1536x1536' ), // the main image at the top of the story
						'gallery' => $gallery,
						'body'    => array( skrine_body( $p ) ),
					) );
				}
			}
			// the News & Events filter's settings per tag (News → Categories)
			$cats = array();
			foreach ( (array) get_terms( array( 'taxonomy' => 'skrine_news_cat', 'hide_empty' => false ) ) as $t ) {
				if ( ! is_object( $t ) ) {
					continue;
				}
				$order = get_term_meta( $t->term_id, 'skrine_filter_order', true );
				$cats[ html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ] = array(
					'hide'  => (bool) get_term_meta( $t->term_id, 'skrine_filter_hide', true ),
					'order' => '' !== (string) $order ? (int) $order : null,
				);
			}
			$events = array();
			foreach ( skrine_query( 'skrine_event' ) as $p ) {
				$date = skrine_meta( $p->ID, 'date' );
				if ( ! $date ) {
					continue;
				}
				$events[] = skrine_event_item( $p );
			}
			// past events drop off by themselves
			$today  = current_time( 'Y-m-d' );
			$events = array_values( array_filter( $events, function ( $e ) use ( $today ) {
				return ( isset( $e['endDate'] ) ? $e['endDate'] : $e['date'] ) >= $today;
			} ) );
			// (+ the Archive's date rule, for the "Archived" note on a story's page, js/news-page.js)
			return array( 'SKRINE_NEWS' => $list, 'SKRINE_NEWS_FULL' => (object) $full, 'SKRINE_UPCOMING' => $events, 'SKRINE_NEWS_CATS' => (object) $cats, 'SKRINE_ARCHIVE_BEFORE' => skrine_archive_before() );

		case 'archive':
			// the Archive's sections, their articles, its list and filter types (inc/archive.php)
			return skrine_archive_data();

		case 'deals':
			$list = array();
			foreach ( skrine_query( 'skrine_deal' ) as $p ) {
				$list[] = skrine_deal_item( $p );
			}
			return array( 'SKRINE_DEALS' => $list );

		case 'jobs':
			// same shape as js/jobs-data.js
			$list = array();
			foreach ( skrine_query( 'skrine_job' ) as $p ) {
				$list[] = skrine_job_item( $p );
			}
			return array( 'SKRINE_JOBS' => $list );

		case 'people':
			// same shape as js/people-data.js
			$groups = array_fill_keys( array_keys( skrine_person_roles() ), array() );
			foreach ( skrine_query( 'skrine_person' ) as $p ) {
				$g = skrine_meta( $p->ID, 'group' );
				if ( ! isset( $groups[ $g ] ) ) {
					continue;
				}
				$item  = array( 'name' => $p->post_title );
				$photo = skrine_thumb( $p->ID, 'full' );
				if ( $photo ) {
					$item['photo'] = $photo;
				}
				$extra = array(
					'division'     => skrine_meta( $p->ID, 'division' ),
					'areas'        => skrine_lines( skrine_meta( $p->ID, 'areas' ) ),
					'keyAreas'     => $g === 'seniorAssociates' ? skrine_lines( skrine_meta( $p->ID, 'key_areas' ) ) : array(),
					'quals'        => skrine_lines( skrine_meta( $p->ID, 'quals' ) ),
					'affiliations' => skrine_lines( skrine_meta( $p->ID, 'affiliations' ) ),
				);
				$groups[ $g ][] = array_merge( $item, array_filter( $extra ) );
			}
			return array( 'SKRINE_PEOPLE' => $groups );

		case 'profiles':
			// same shape as js/profiles-data.js: partners and consultants
			$roles    = skrine_person_roles();
			$profiles = array();
			foreach ( skrine_query( 'skrine_person' ) as $p ) {
				$g = skrine_meta( $p->ID, 'group' );
				if ( $g !== 'partners' && $g !== 'consultants' ) {
					continue;
				}
				$slug              = skrine_person_slug( $p->post_title );
				$profiles[ $slug ] = array(
					'slug'        => $slug,
					'name'        => $p->post_title,
					'role'        => $roles[ $g ],
					'phone'       => skrine_meta( $p->ID, 'phone' ),
					'email'       => skrine_meta( $p->ID, 'email' ),
					'overview'    => skrine_paragraphs( $p->post_content ),
					'keyAreas'    => skrine_lines( skrine_meta( $p->ID, 'key_areas' ) ),
					// 'experience'  => array_map( function ( $s ) { return array( 'area' => $s['heading'], 'matters' => $s['items'] ); }, skrine_sections( skrine_meta( $p->ID, 'experience' ) ) ),
					'experience'  => skrine_experience( skrine_meta( $p->ID, 'experience' ) ),   // 2.40.17: ### sub-headings
					'credentials' => skrine_sections( skrine_meta( $p->ID, 'credentials' ) ),
					'panels'      => skrine_person_panels( skrine_meta( $p->ID, 'panels' ), skrine_meta( $p->ID, 'panels_on' ) ),   // 2.41.21
					'talks'       => skrine_sections( skrine_meta( $p->ID, 'talks' ) ),
					'rankings'    => skrine_lines( skrine_meta( $p->ID, 'rankings' ) ),
					'quotes'      => skrine_quotes( skrine_meta( $p->ID, 'quotes' ) ),
					'source'      => '',
					// "Download profile" (empty: no button), and the editors' additions to the automatic lists
					'cv'           => (string) skrine_meta( $p->ID, 'pdf' ),
					'insightsAdd'  => skrine_lines( skrine_meta( $p->ID, 'insights_add' ) ),
					'pubsHide'     => (bool) skrine_meta( $p->ID, 'pubs_hide' ),
					'insightsHide' => skrine_lines( skrine_meta( $p->ID, 'insights_hide' ) ),
					'related'      => array_map( 'skrine_person_slug', array_map( 'skrine_person_known', skrine_lines( skrine_meta( $p->ID, 'related_add' ) ) ) ),
					'relatedHide'  => array_map( 'skrine_person_slug', array_map( 'skrine_person_known', skrine_lines( skrine_meta( $p->ID, 'related_hide' ) ) ) ),
				);
			}
			return array( 'SKRINE_PROFILES' => (object) $profiles );

		case 'practices':
			// same shape as js/practice-data-v2.js (inc/practices.php)
			return array( 'SKRINE_CAPABILITIES_V2' => skrine_practices_data() );

		case 'awards':
			// 2.28.0: the Awards page, same shape as js/awards-data.js (inc/awards.php)
			return skrine_awards_data();

		case 'life':
			// same shape as js/life-data.js and js/life-full-data.js (inc/life.php)
			return skrine_life_data();
	}
	return array();
}

/* an upcoming event, in the shape js/event-page.js, js/news-events.js and js/home.js read */
function skrine_event_item( $p, $over = array() ) {
	$m = function ( $k ) use ( $p, $over ) {
		return array_key_exists( $k, $over ) ? $over[ $k ] : skrine_meta( $p->ID, $k );
	};
	$title   = isset( $over['title'] ) ? $over['title'] : $p->post_title;
	$content = isset( $over['content'] ) ? $over['content'] : $p->post_content;
	$reg     = trim( (string) $m( 'register' ) );
	if ( '' !== $reg && ! preg_match( '#^([a-z][a-z0-9+.-]*:|//|/|\#)#i', $reg ) ) {
		$reg = home_url( '/' . $reg ); // a page of this site, e.g. contact.html
	}
	$thumb = isset( $over['thumb'] ) ? (int) $over['thumb'] : (int) get_post_thumbnail_id( $p->ID );
	$body  = '';
	if ( '' !== trim( wp_strip_all_tags( $content ) ) ) {
		$body = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );
		$body = do_shortcode( $body );
	}
	return array_filter( array(
		'slug'          => skrine_slugify( $title ),
		'title'         => $title,
		'date'          => $m( 'date' ),
		'endDate'       => $m( 'end_date' ),
		'type'          => $m( 'type' ),
		'format'        => $m( 'format' ),
		'time'          => $m( 'time' ),
		'location'      => $m( 'location' ),
		'cpd'           => $m( 'cpd' ),
		'summary'       => isset( $over['summary'] ) ? $over['summary'] : $p->post_excerpt,
		'takeaways'     => skrine_lines( $m( 'takeaways' ) ),
		'people'        => skrine_lines( $m( 'people' ) ),
		'register'      => $reg,
		'registerLabel' => $m( 'register_label' ),
		'image'         => $thumb > 0 ? (string) wp_get_attachment_image_url( $thumb, '1536x1536' ) : '',
		'body'          => '' !== $body ? array( $body ) : array(),
	) );
}

/* one job, in the shape of js/jobs-data.js; $over: unsaved values for the edit screen's preview (inc/job-tools.php) */
function skrine_job_item( $p, $over = array() ) {
	$m     = function ( $k ) use ( $p, $over ) {
		return array_key_exists( $k, $over ) ? $over[ $k ] : skrine_meta( $p->ID, $k );
	};
	$group = $m( 'group' ) ?: 'Lawyer';
	$by    = $m( 'apply_by' );
	if ( 'form' !== $by && 'email' !== $by ) {
		$by = 'Lawyer' === $group ? 'email' : 'form'; // the usual way for the group
	}
	// candidates are shown one address to write to: the job's first, else the firm's
	$to = skrine_emails( $m( 'apply_to' ) );
	if ( ! $to ) {
		$to = skrine_emails( get_option( 'skrine_apply_to', skrine_default_apply_to() ) );
	}
	return array(
		'slug'       => isset( $over['slug'] ) ? $over['slug'] : $p->post_name,
		'group'      => $group,
		'title'      => isset( $over['title'] ) ? $over['title'] : $p->post_title,
		'intro'      => skrine_lines( $m( 'intro' ) ),
		'sections'   => skrine_sections( $m( 'sections' ), true ),
		'location'   => $m( 'location' ),
		'applyBy'    => $by,
		'applyEmail' => $to ? $to[0] : skrine_default_apply_to(),
		'closed'     => '1' === (string) $m( 'closed' ),
		'closedNote' => (string) $m( 'closed_note' ),
	);
}

function skrine_deal_item( $p ) {
	// lawyers: picked from People (one per line); deals entered earlier may hold "A · B · C"
	$team = skrine_lines( skrine_meta( $p->ID, 'team' ) );
	if ( count( $team ) === 1 && strpos( $team[0], '·' ) !== false ) {
		$team = array_map( 'trim', explode( '·', $team[0] ) );
	}
	$date = skrine_meta( $p->ID, 'date' );
	$date = $date && strtotime( $date ) ? wp_date( 'd M Y', strtotime( $date ) ) : skrine_meta( $p->ID, 'date_text' );
	$sector = skrine_meta( $p->ID, 'sector' );
	return array(
		'sector'     => $sector,
		'valueLabel' => skrine_meta( $p->ID, 'value_label' ) ?: 'Deal value',
		'num'        => skrine_meta( $p->ID, 'figure' ),
		'unit'       => skrine_meta( $p->ID, 'unit' ),
		'label'      => skrine_meta( $p->ID, 'figure_label' ),
		'headline'   => $p->post_title,
		'summary'    => $p->post_excerpt,
		'practice'   => skrine_meta( $p->ID, 'practice' ) ?: $sector,
		'team'       => implode( ' · ', array_filter( $team ) ),
		'date'       => $date,
		'img'        => skrine_thumb( $p->ID, 'full' ),
		'client'     => skrine_meta( $p->ID, 'client' ),
		'short'      => skrine_meta( $p->ID, 'list_sector' ),
		'tags'       => skrine_deal_tags( skrine_meta( $p->ID, 'areas' ) ),
	);
}

/* 2.24.0: a deal's pills ("area:<slug>" lines, Deals → "Practice areas and sectors") for js/deals-showcase.js:
   [ { type: practice | disputes | sector, slug, title } ]; only ones that still have a page */
function skrine_deal_tags( $raw ) {
	$refs = function_exists( 'skrine_area_refs' ) ? skrine_area_refs() : array();
	$out  = array();
	foreach ( skrine_lines( (string) $raw ) as $k ) {
		if ( ! isset( $refs[ $k ] ) ) {
			continue;
		}
		$type  = strtok( $k, ':' );
		$out[] = array(
			'type'  => 'area' === $type ? 'practice' : $type,
			'slug'  => substr( $k, strlen( $type ) + 1 ),
			'title' => $refs[ $k ][0],
		);
	}
	return $out;
}

/* built once per content version (cleared when anything is edited) */
function skrine_data_set( $set ) {
	$ver   = (int) get_option( 'skrine_data_ver', 1 );
	$key   = 'skrine_data_' . $set . '_' . $ver;
	$cache = get_transient( $key );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$data = skrine_build_set( $set );
	set_transient( $key, $data, DAY_IN_SECONDS );
	return $data;
}

function skrine_bump_data() {
	update_option( 'skrine_data_ver', (int) get_option( 'skrine_data_ver', 1 ) + 1, false );
}
add_action( 'save_post', function ( $id, $post ) {
	if ( isset( skrine_content_types()[ $post->post_type ] ) || $post->post_type === 'attachment' ) {
		skrine_bump_data();
	}
}, 20, 2 );
add_action( 'deleted_post', 'skrine_bump_data' );
add_action( 'trashed_post', 'skrine_bump_data' );
add_action( 'untrashed_post', 'skrine_bump_data' );
add_action( 'edited_term', 'skrine_bump_data' );
add_action( 'set_object_terms', 'skrine_bump_data' );
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( $new !== $old && isset( skrine_content_types()[ $post->post_type ] ) ) {
		skrine_bump_data();
	}
}, 10, 3 );

function skrine_set_types() {
	return array(
		'alerts'       => 'skrine_alert',
		// the archived alerts' list details (their text: inc/archive.php, by year)
		'alertarchive' => 'skrine_alert',
		'publications' => 'skrine_publication',
		'news'         => 'skrine_news',
		'deals'        => 'skrine_deal',
		'people'       => 'skrine_person',
		'profiles'     => 'skrine_person',
		'jobs'         => 'skrine_job',
		'practices'    => 'skrine_practice',
		'archive'      => 'skrine_archive',
		'life'         => 'skrine_life',
		'awards'       => 'skrine_award',
	);
}

/* the script address for a data set: /skrine-data/<set>.js?v=<version> (browsers cache it until something changes) */
function skrine_data_url( $set, $fallback_file = '' ) {
	$types = skrine_set_types();
	if ( ! skrine_type_ready( $types[ $set ] ) ) {
		return $fallback_file ? get_template_directory_uri() . '/js/' . $fallback_file : '';
	}
	return add_query_arg( 'v', (int) get_option( 'skrine_data_ver', 1 ), home_url( 'skrine-data/' . $set . '.js' ) );
}

/**
 * Print a data set for the design's JavaScript.
 * $files: the design's own data file(s), used until the content is in WordPress.
 */
function skrine_data( $set, $files = array() ) {
	$types = skrine_set_types();
	if ( ! skrine_type_ready( $types[ $set ] ) ) {
		foreach ( (array) $files as $f ) {
			echo '<script src="' . esc_url( get_template_directory_uri() . '/js/' . $f ) . '"></script>' . "\n";
		}
	} else {
		echo '<script src="' . esc_url( skrine_data_url( $set ) ) . '"></script>' . "\n";
	}
	// e.g. the alert preview adds the unsaved alert here (inc/alert-tools.php)
	do_action( 'skrine_data_printed', $set );
}

/* 2.30.0: how many script files skrine_data() prints for these sets (set => its design files), for the
 * home page's loading screen (data-assets on #skLoader, js/loader.js): one per set once imported, else its files */
function skrine_data_count( $sets ) {
	$types = skrine_set_types();
	$n     = 0;
	foreach ( $sets as $set => $files ) {
		$n += skrine_type_ready( $types[ $set ] ) ? 1 : (int) $files;
	}
	return $n;
}

/* serve /skrine-data/<set>.js */
add_action( 'init', function () {
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( ! preg_match( '#^' . preg_quote( $home, '#' ) . '/skrine-data/([a-z]+)\.js$#', $path, $m ) || ! isset( skrine_set_types()[ $m[1] ] ) ) {
		return;
	}
	$out = '';
	foreach ( skrine_data_set( $m[1] ) as $var => $value ) {
		$out .= 'window.' . $var . ' = ' . wp_json_encode( $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ";\n";
	}
	status_header( 200 );
	header( 'Content-Type: application/javascript; charset=utf-8' );
	// the address carries the content version, so it can be cached for long
	header( isset( $_GET['v'] ) ? 'Cache-Control: public, max-age=31536000, immutable' : 'Cache-Control: no-cache' ); // phpcs:ignore WordPress.Security.NonceVerification
	echo $out; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped
	exit;
}, 20 ); // after the content types and topics are registered
