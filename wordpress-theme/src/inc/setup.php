<?php
/**
 * Pages on activation, ".html" links, design files served from the theme, page templates.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- pages on activation ---------- */
// $update (2.40.10): true when called for a theme update rather than a first activation. An update only adds
// what is missing: it never publishes again a page someone set to Draft or put in the Bin, and never changes
// which page is the home page, so nothing edited in WordPress is undone by uploading a new version.
function skrine_activate( $old_theme = '', $update = false ) {
	$home = get_page_by_path( 'home' );
	$home_id = $home ? $home->ID : wp_insert_post(
		array( 'post_title' => 'Home', 'post_name' => 'home', 'post_type' => 'page', 'post_status' => 'publish' )
	);
	if ( ! $update || 'page' !== get_option( 'show_on_front' ) || ! get_post( (int) get_option( 'page_on_front' ) ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );
	}

	// foreach ( skrine_pages() as $slug => $title ) {
	// 	if ( ! get_page_by_path( $slug ) ) {
	// 		wp_insert_post( array( 'post_title' => $title, 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish' ) );
	// 	}
	// }
	// (a draft, private or binned page with the same address, e.g. left from the old site, used to block the
	// design page: it is published again instead)
	foreach ( skrine_pages() as $slug => $title ) {
		$found = get_posts( array( 'post_type' => 'page', 'name' => $slug, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ), 'post_parent' => 0, 'numberposts' => 1, 'suppress_filters' => true ) );
		if ( ! $found ) {
			// a binned page's address gets "__trashed" added
			$found = get_posts( array( 'post_type' => 'page', 'name' => $slug . '__trashed', 'post_status' => 'trash', 'post_parent' => 0, 'numberposts' => 1, 'suppress_filters' => true ) );
		}
		if ( ! $found ) {
			wp_insert_post( array( 'post_title' => $title, 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish' ) );
		} elseif ( ! $update && 'publish' !== $found[0]->post_status ) {
			if ( 'trash' === $found[0]->post_status ) {
				wp_untrash_post( $found[0]->ID );
			}
			wp_update_post( array( 'ID' => $found[0]->ID, 'post_name' => $slug, 'post_status' => 'publish' ) );
		}
	}

	skrine_register_content_types();
	skrine_setup_menus();
	skrine_rewrites();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', function ( $old_theme = '' ) { skrine_activate( $old_theme, false ); } );

// a theme update (new version) also needs fresh rewrite rules
add_action( 'admin_init', function () {
	if ( get_option( 'skrine_theme_version' ) !== SKRINE_VERSION ) {
		skrine_activate( '', true );
		// 2.40.10: every change below runs once only (listed in the option skrine_seed_refresh), so an edit made
		// in WordPress afterwards is never undone by uploading a newer version of the theme
		$done = (array) get_option( 'skrine_seed_refresh', array() );
		// the site's content is put together again by the new version (the saved copies may be in the old shape)
		if ( function_exists( 'skrine_bump_data' ) ) {
			skrine_bump_data();
		}
		if ( empty( $done['redirects-once'] ) ) {
			// 2.2: the old site's /search now opens the search page (saved redirect lists still had "/search → /")
			$rules = get_option( 'skrine_redirects' );
			$old = '#^/search\s*(→|->|=>)\s*/\s*$#mu';
			if ( is_string( $rules ) && preg_match( $old, $rules ) ) {
				update_option( 'skrine_redirects', preg_replace( $old, '/search* → search.html', $rules ) );
			}
			// 2.27.0: the old site's awards page now opens the new Awards page (saved lists still had "→ /#awards")
			$rules = get_option( 'skrine_redirects' );
			$old = '#^/profile/award\*?\s*(→|->|=>)\s*/\#awards\s*$#mu';
			if ( is_string( $rules ) && preg_match( $old, $rules ) ) {
				update_option( 'skrine_redirects', preg_replace( $old, '/profile/award* → awards.html', $rules ) );
			}
			$done['redirects-once'] = 1;
		}
		if ( empty( $done['story-awards-link-once'] ) ) {
			// 2.28.1: Our Story's "See our awards" link under "A reputation that grew", added to the page's saved wording
			// (the rest of the page, as edited in WordPress, is left as it is)
			$story = function_exists( 'skrine_page_post' ) ? skrine_page_post( 'our-story' ) : null;
			if ( $story && false === strpos( $story->post_content, 'st-step-link' ) ) {
				$new = preg_replace(
					'#(<h3>\s*A reputation that grew\s*</h3>\s*<p>.*?</p>)#s',
					"$1\n      <a class=\"st-step-link\" href=\"awards.html\">See our awards <i class=\"fa-solid fa-arrow-right\" aria-hidden=\"true\"></i></a>",
					$story->post_content,
					1
				);
				if ( $new && $new !== $story->post_content ) {
					wp_update_post( array( 'ID' => $story->ID, 'post_content' => wp_slash( $new ) ) );
				}
			}
			$done['story-awards-link-once'] = 1;
		}
		if ( empty( $done['alerts-rail-once'] ) ) {
			// 2.37.1: the Alerts page's saved wording without the "Archive" label above the months list (alerts.html)
			$al = function_exists( 'skrine_page_post' ) ? skrine_page_post( 'alerts' ) : null;
			if ( $al && false !== strpos( $al->post_content, 'month-rail-title' ) ) {
				$new = preg_replace( '#[ \t]*<p class="month-rail-title">[^<]*</p>[ \t]*\r?\n?#', '', $al->post_content );
				if ( null !== $new && $new !== $al->post_content ) {
					wp_update_post( array( 'ID' => $al->ID, 'post_content' => wp_slash( $new ) ) );
				}
			}
			$done['alerts-rail-once'] = 1;
		}
		if ( empty( $done['www-address-once'] ) && function_exists( 'skrine_fix_saved_addresses' ) ) {
			// 2.41.26: addresses saved during the move from the staging address to the real domain point to
			// https://www.skrine.com (some were saved as "skrine.com%20/…", with a stray space, and their photos broke)
			skrine_fix_saved_addresses();
			$done['www-address-once'] = 1;
		}
		if ( empty( $done['www-address-2'] ) && function_exists( 'skrine_fix_saved_addresses' ) ) {
			// 2.41.27: again, now also catching a real space after the domain (the first pass only knew "%20")
			skrine_fix_saved_addresses();
			$done['www-address-2'] = 1;
		}
		if ( empty( $done['people-tagline-once'] ) ) {
			// 2.41.24: the People page's small line above the title lists Senior Associates too (people.html)
			$pp = function_exists( 'skrine_page_post' ) ? skrine_page_post( 'people' ) : null;
			if ( $pp ) {
				// any order it was saved in ("… Associates · Senior Associates" was typed in on staging)
				$new = preg_replace( '#<p class="eyebrow">\s*Partners\b[^<]*Associates[^<]*</p>#u', '<p class="eyebrow">Partners · Consultants · Senior Associates · Associates</p>', $pp->post_content, 1 );
				if ( null !== $new && $new !== $pp->post_content ) {
					wp_update_post( array( 'ID' => $pp->ID, 'post_content' => wp_slash( $new ) ) );
				}
			}
			$done['people-tagline-once'] = 1;
		}
		if ( empty( $done['legal-updates-title-once'] ) ) {
			// 2.40.7: the Alerts page is called "Legal Updates" (heading and page title; its address stays the same)
			$al = function_exists( 'skrine_page_post' ) ? skrine_page_post( 'alerts' ) : null;
			if ( $al ) {
				$al  = get_post( $al->ID );
				$upd = array();
				$h1  = str_replace( '<h1 class="page-title">Alerts</h1>', '<h1 class="page-title">Legal Updates</h1>', $al->post_content );
				if ( $h1 !== $al->post_content ) {
					$upd['post_content'] = wp_slash( $h1 );
				}
				if ( 'Alerts' === trim( $al->post_title ) ) {
					$upd['post_title'] = 'Legal Updates';
				}
				if ( $upd ) {
					wp_update_post( array( 'ID' => $al->ID ) + $upd );
				}
			}
			$done['legal-updates-title-once'] = 1;
		}
		// 2.34.3: the "Prefer to start with your industry?  [Explore our sectors →]" band at the foot of
		// Practice Areas, added to the page's saved wording (saved before the band existed); the rest is left as it is
		if ( empty( $done['pa-sectors-band-once'] ) ) {
			$pa = function_exists( 'skrine_page_post' ) ? skrine_page_post( 'capabilities-v2' ) : null;
			if ( $pa && false === strpos( $pa->post_content, 'pa-next' ) ) {
				$band = "\n\n<!-- wp:html -->\n<section class=\"pa-next\" aria-label=\"Sectors\">\n  <h2>Prefer to start with your industry?</h2>\n  <div class=\"pa-next-actions\">\n    <a class=\"btn btn--solid\" href=\"sectors-v2.html\">Explore our sectors <i class=\"fa-solid fa-arrow-right\" aria-hidden=\"true\"></i></a>\n  </div>\n</section>\n<!-- /wp:html -->\n";
				wp_update_post( array( 'ID' => $pa->ID, 'post_content' => wp_slash( rtrim( $pa->post_content ) . $band ) ) );
			}
			$done['pa-sectors-band-once'] = 1;
		}
		// 2.34.4: Mergers and Acquisitions taken off the practice areas: its saved page is set to Draft (kept in
		// wp-admin → Practice Areas, so it can be published again). Once only, so a later re-publish stays.
		if ( ! get_option( 'skrine_ma_drafted' ) ) {
			foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'name' => 'mergers-and-acquisitions', 'post_status' => 'publish', 'numberposts' => 1 ) ) as $ma ) {
				wp_update_post( array( 'ID' => $ma->ID, 'post_status' => 'draft' ) );
			}
			update_option( 'skrine_ma_drafted', 1 );
		}
		// 2.34.5: the same for Professional Liability and Indemnity (inc/practices.php skrine_removed_practices)
		if ( ! get_option( 'skrine_pl_drafted' ) ) {
			foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'name' => 'professional-liability-and-indemnity', 'post_status' => 'publish', 'numberposts' => 1 ) ) as $pl ) {
				wp_update_post( array( 'ID' => $pl->ID, 'post_status' => 'draft' ) );
			}
			update_option( 'skrine_pl_drafted', 1 );
		}
		// 2.34.6: Restructuring and Insolvency now has an advisory page as well as its Disputes side (it was
		// disputes only). Its saved Practice Area takes the new write-up from the theme's seed, once; its photos stay.
		if ( ! get_option( 'skrine_ri_split' ) && function_exists( 'skrine_seed' ) ) {
			$seed = null;
			foreach ( (array) skrine_seed( 'practices' ) as $r ) {
				if ( isset( $r['slug'] ) && 'restructuring-and-insolvency' === $r['slug'] ) {
					$seed = $r;
				}
			}
			$ri = get_posts( array( 'post_type' => 'skrine_practice', 'name' => 'restructuring-and-insolvency', 'post_status' => 'any', 'numberposts' => 1 ) );
			if ( $seed && $ri ) {
				foreach ( (array) $seed['meta'] as $k => $v ) {
					if ( in_array( $k, array( 'img', 'd_img' ), true ) && '' !== (string) get_post_meta( $ri[0]->ID, '_sk_' . $k, true ) ) {
						continue;
					}
					update_post_meta( $ri[0]->ID, '_sk_' . $k, wp_slash( $v ) );
				}
			}
			// Dispute Resolution's Areas of Dispute: the Insolvency row opens the new Disputes side, not the advisory page
			foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_sk_kind', 'meta_value' => 'hub' ) ) as $hub ) {
				$rows = json_decode( (string) get_post_meta( $hub->ID, '_sk_dr_list', true ), true );
				if ( ! is_array( $rows ) ) {
					continue;
				}
				$changed = false;
				foreach ( $rows as $i => $row ) {
					if ( isset( $row['target'] ) && 'area:restructuring-and-insolvency' === $row['target'] ) {
						$rows[ $i ]['target'] = 'disputes:restructuring-and-insolvency-disputes';
						$changed = true;
					}
				}
				if ( $changed ) {
					update_post_meta( $hub->ID, '_sk_dr_list', wp_slash( wp_json_encode( $rows ) ) );
				}
			}
			if ( $seed ) {
				update_option( 'skrine_ri_split', 1 );
			}
		}
		// 2.34.8: each side keeps its own quotes (advisory / disputes never mixed), and Tax and Revenue's new
		// write-up. Once each (option skrine_seed_refresh lists what is done).
		// $done = (array) get_option( 'skrine_seed_refresh', array() );   (2.40.10: loaded once at the top)
		$jobs = array(
			'tax-and-revenue-2348'              => array( 'tax-and-revenue', null ),                                  // the whole write-up
			'restructuring-and-insolvency-2348' => array( 'restructuring-and-insolvency', array( 'quotes', 'd_quotes' ) ), // quotes only
		);
		foreach ( $jobs as $job => $what ) {
			if ( empty( $done[ $job ] ) && skrine_refresh_practice( $what[0], $what[1] ) ) {
				$done[ $job ] = 1;
			}
		}
		// 2.34.9: the new practice area, Wills, Probate and Estate Administration, made from the theme's seed (once,
		// and only if it isn't there yet), and the "Probate" row of Areas of Dispute opens it instead of "Coming soon"
		if ( empty( $done['wills-2349'] ) && function_exists( 'skrine_seed' ) && function_exists( 'skrine_import_item' ) ) {
			$wslug = 'wills-probate-and-estate-administration';
			foreach ( (array) skrine_seed( 'practices' ) as $r ) {
				if ( isset( $r['slug'] ) && $wslug === $r['slug'] ) {
					$have = get_posts( array( 'post_type' => 'skrine_practice', 'name' => $wslug, 'post_status' => 'any', 'numberposts' => 1 ) );
					if ( ! $have ) {
						skrine_import_item( 'skrine_practice', $r );
					}
					foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_sk_kind', 'meta_value' => 'hub' ) ) as $hub ) {
						$rows = json_decode( (string) get_post_meta( $hub->ID, '_sk_dr_list', true ), true );
						if ( ! is_array( $rows ) ) {
							continue;
						}
						$changed = false;
						foreach ( $rows as $i => $row ) {
							$lab = isset( $row['label'] ) ? strtolower( trim( $row['label'] ) ) : '';
							$tgt = isset( $row['target'] ) ? (string) $row['target'] : '';
							if ( 'probate' === $lab && ( '' === $tgt || 'pending' === $tgt ) ) {
								$rows[ $i ]['target'] = 'area:' . $wslug;
								$changed = true;
							}
						}
						if ( $changed ) {
							update_post_meta( $hub->ID, '_sk_dr_list', wp_slash( wp_json_encode( $rows ) ) );
						}
					}
					$done['wills-2349'] = 1;
				}
			}
		}
		// 2.34.10: Maritime and Shipping Disputes from the (11) write-up: its opening line, its selected matter and
		// its own quotes (the Maritime sector post's disputes side). Once.
		if ( empty( $done['maritime-disputes-23410'] ) && skrine_refresh_practice( 'maritime-and-shipping', array( 'd_intro', 'd_matters', 'd_matters_mode', 'd_quotes' ), 'skrine_sector' ) ) {
			$done['maritime-disputes-23410'] = 1;
		}
		if ( empty( $done['roll-label-once'] ) ) {
			// 2.34.10: the home page Firm awards label without the years, if it was saved with the old wording
			$rl = get_theme_mod( 'skrine_home_roll_label', null );
			if ( null !== $rl && false !== strpos( (string) $rl, '2025' ) ) {
				set_theme_mod( 'skrine_home_roll_label', trim( preg_replace( '/\s*[·\-–—|]\s*\d{4}\s*[–\-]\s*\d{4}\s*$/u', '', (string) $rl ) ) );
			}
			$done['roll-label-once'] = 1;
		}
		if ( empty( $done['deals-cta-once'] ) ) {
			// 2.40.3: the button under Cases & Transactions reads "All Cases and Transactions News", if it was saved with the old wording
			$dc = get_theme_mod( 'skrine_home_deals_cta', null );
			if ( is_array( $dc ) && isset( $dc['label'] ) && 'All Transaction News' === trim( (string) $dc['label'] ) ) {
				$dc['label'] = 'All Cases and Transactions News';
				set_theme_mod( 'skrine_home_deals_cta', $dc );
			}
			$done['deals-cta-once'] = 1;
		}
		if ( empty( $done['l500-names-once'] ) ) {
			// 2.40.6: the Legal 500 lead card gets its "lawyers individually ranked" dropdown, if it has none yet
			$lraw = get_theme_mod( 'skrine_home_award_leads', null );
			$ldef = skrine_home_defaults();
			if ( null !== $lraw && ! empty( $ldef['award_leads'] ) ) {
				$lv = json_decode( (string) $lraw, true );
				$lc = false;
				foreach ( $ldef['award_leads'] as $dc5 ) {
					if ( false === stripos( (string) ( isset( $dc5['source'] ) ? $dc5['source'] : '' ), 'Legal 500' ) || empty( $dc5['names'] ) ) {
						continue;
					}
					foreach ( (array) $lv as $li => $lcard ) {
						if ( is_array( $lcard ) && false !== stripos( (string) ( isset( $lcard['source'] ) ? $lcard['source'] : '' ), 'Legal 500' ) && empty( $lcard['names'] ) && empty( $lcard['note_text'] ) ) {
							$lv[ $li ]['note_number'] = $dc5['note_number'];
							$lv[ $li ]['note_text']   = $dc5['note_text'];
							$lv[ $li ]['names']       = $dc5['names'];
							$lc                        = true;
						}
					}
				}
				if ( $lc ) {
					set_theme_mod( 'skrine_home_award_leads', wp_json_encode( $lv ) );
				}
			}
			$done['l500-names-once'] = 1;
		}
		if ( empty( $done['footer-archive-once'] ) ) {
			// 2.40.6: no "Archive" link in the footer (the Legal Updates page has its own Archive button)
			$floc = (array) get_theme_mod( 'nav_menu_locations', array() );
			if ( ! empty( $floc['footer'] ) ) {
				foreach ( (array) wp_get_nav_menu_items( $floc['footer'] ) as $fi ) {
					if ( 'Archive' === trim( (string) $fi->title ) && false !== strpos( (string) $fi->url, 'archive' ) ) {
						wp_delete_post( $fi->ID, true );
					}
				}
			}
			$done['footer-archive-once'] = 1;
		}
		// 2.41.18: "Alert(s)" → "Legal Update(s)" in the saved wording of the pages that still use it (breadcrumb, buttons,
		// search box, empty-list text…). Once; only the theme's own original phrases are replaced, anything reworded stays.
		if ( empty( $done['legal-updates-words-24118'] ) && function_exists( 'skrine_page_post' ) ) {
			$pairs = array(
				'>Alerts</a>'                     => '>Legal Updates</a>',
				'> Alerts</a>'                    => '> Legal Updates</a>',
				'>Alerts</button>'                => '>Legal Updates</button>',
				'Go to Alerts'                    => 'Go to Legal Updates',
				'on the Alerts page'              => 'on the Legal Updates page',
				"find that alert."                => 'find that legal update.',
				'>Alert not found<'               => '>Legal update not found<',
				'>More alerts<'                   => '>More legal updates<',
				'>All alerts '                    => '>All legal updates ',
				'placeholder="Search alerts"'     => 'placeholder="Search legal updates"',
				'aria-label="Search alerts by'    => 'aria-label="Search legal updates by',
				'No alerts match your search.'    => 'No legal updates match your search.',
				'>Show all alerts<'               => '>Show all legal updates<',
				'to view the alerts.'             => 'to view the legal updates.',
				'Get our alerts in your inbox'    => 'Get our legal updates in your inbox',
				'Our earlier alerts,'             => 'Our earlier legal updates,',
				'sectors, alerts, publications'   => 'sectors, legal updates, publications',
				'Legal alerts on new laws'        => 'Legal updates on new laws',
				'any further alerts.'             => 'any further legal updates.',
			);
			foreach ( array( 'alert', 'alerts', 'archive', 'search', 'subscribe', 'unsubscribe' ) as $slug ) {
				$pg = skrine_page_post( $slug );
				if ( ! $pg ) {
					continue;
				}
				$pg  = get_post( $pg->ID );
				$new = strtr( $pg->post_content, $pairs );
				$upd = array();
				if ( $new !== $pg->post_content ) {
					$upd['post_content'] = wp_slash( $new );
				}
				if ( 'alert' === $slug && 'Alert' === trim( $pg->post_title ) ) {
					$upd['post_title'] = 'Legal Update';
				}
				if ( $upd ) {
					wp_update_post( array( 'ID' => $pg->ID ) + $upd );
				}
			}
			$done['legal-updates-words-24118'] = 1;
		}
		// 2.41.21: panel memberships get their own list on each person ("Panel memberships"). Once, for a person
		// whose list is still empty: the Credentials lines that mention a "panel" move into it (switch on), the
		// same lines the profile used to pick out; the Credentials as they were are kept in _sk_credentials_pre_panels
		if ( empty( $done['panels-24121'] ) ) {
			$ppl = get_posts( array( 'post_type' => 'skrine_person', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
			foreach ( $ppl as $pid ) {
				if ( '' !== trim( (string) get_post_meta( $pid, '_sk_panels', true ) ) && '[]' !== trim( (string) get_post_meta( $pid, '_sk_panels', true ) ) ) {
					continue;
				}
				$cv = (string) get_post_meta( $pid, '_sk_credentials', true );
				$sp = skrine_panels_split( $cv );
				if ( ! $sp['panels'] ) {
					continue;
				}
				update_post_meta( $pid, '_sk_credentials_pre_panels', wp_slash( $cv ) );
				update_post_meta( $pid, '_sk_credentials', wp_slash( $sp['credentials'] ) );
				update_post_meta( $pid, '_sk_panels', wp_slash( wp_json_encode( $sp['panels'] ) ) );
				update_post_meta( $pid, '_sk_panels_on', '1' );
			}
			$done['panels-24121'] = 1;
		}
		// 2.41.5: the India Desk's "Legal & regulatory alerts" heading is "Legal Updates", once, only if still the old wording
		if ( empty( $done['india-legal-updates-2415'] ) ) {
			if ( 'Legal & regulatory alerts' === trim( (string) get_theme_mod( 'skrine_india_alerts_title', '' ) ) ) {
				set_theme_mod( 'skrine_india_alerts_title', 'Legal Updates' );
			}
			$done['india-legal-updates-2415'] = 1;
		}
		// 2.40.8: on every profile, the Credentials group "Memberships" is called "Directorships". Once.
		if ( empty( $done['directorships-2408'] ) ) {
			$ppl = get_posts( array( 'post_type' => 'skrine_person', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
			foreach ( $ppl as $pid ) {
				$cv = (string) get_post_meta( $pid, '_sk_credentials', true );
				$nv = preg_replace( '/^(\s*##\s*)Memberships\s*$/mi', '$1Directorships', $cv );
				if ( $nv !== $cv ) { update_post_meta( $pid, '_sk_credentials', wp_slash( $nv ) ); }
			}
			$done['directorships-2408'] = 1;
		}
		// 2.40.6: Preetha Pillai: the new write-up, and no Publications section. Once.
		if ( empty( $done['preetha-2406'] ) ) {
			$pp = get_page_by_path( 'preetha-pillai', OBJECT, 'skrine_person' );
			if ( ! $pp ) {   // found by name if the address was changed
				$pq = get_posts( array( 'post_type' => 'skrine_person', 'post_status' => 'any', 'title' => 'Preetha Pillai', 'numberposts' => 1 ) );
				$pp = $pq ? $pq[0] : null;
			}
			if ( $pp ) {
				wp_update_post( array( 'ID' => $pp->ID, 'post_content' => 'Preetha co-heads the Dispute Resolution practice. Her practice spans both domestic and cross-border matters. She advises and represents clients in a broad range of contentious matters, with particular experience in complex commercial disputes, fraud-related claims and tax disputes. She has considerable experience obtaining and executing preservation of assets and evidence orders, forensic investigations, asset tracing and recovery strategies.' ) );
				update_post_meta( $pp->ID, '_sk_pubs_hide', '1' );
				$done['preetha-2406'] = 1;
			}
		}
		if ( empty( $done['spotlight-eyebrow-once'] ) ) {
			// 2.40.5: the small label above "In the Spotlight" reads "Insights", if it was saved with the old wording
			$se = get_theme_mod( 'skrine_home_spotlight_eyebrow', null );
			if ( null !== $se && in_array( trim( html_entity_decode( (string) $se ) ), array( 'Alerts & Publications', 'Alerts &amp; Publications' ), true ) ) {
				set_theme_mod( 'skrine_home_spotlight_eyebrow', 'Insights' );
			}
			$done['spotlight-eyebrow-once'] = 1;
		}
		if ( empty( $done['legal-updates-menu-once'] ) ) {
			// 2.40.4: the Insights menu item for the Alerts page reads "Legal Updates", if it still says "Alerts"
			$mi = get_posts( array( 'post_type' => 'nav_menu_item', 'post_status' => 'any', 'numberposts' => -1, 'title' => 'Alerts', 'fields' => 'ids' ) );
			foreach ( $mi as $mid ) {
				if ( 'Alerts' === get_the_title( $mid ) && false !== strpos( (string) get_post_meta( $mid, '_menu_item_url', true ), 'alerts' ) ) {
					wp_update_post( array( 'ID' => $mid, 'post_title' => 'Legal Updates' ) );
				}
			}
			$done['legal-updates-menu-once'] = 1;
		}
		// 2.36.1: every 2026 alert on the Alerts page: the Jan–Jun 2026 alerts the theme brought in as "Archive" are
		// current alerts now (seed/alerts.json). Only the theme's own posts are changed (found by their seed key), once.
		if ( empty( $done['alerts-2026-2361'] ) && function_exists( 'skrine_seed' ) && function_exists( 'skrine_seeded_post' ) ) {
			foreach ( (array) skrine_seed( 'alerts' ) as $r ) {
				if ( empty( $r['key'] ) || empty( $r['date'] ) || 0 !== strpos( (string) $r['date'], '2026-' ) || (string) $r['date'] >= '2026-07-01' ) {
					continue;
				}
				$pid = skrine_seeded_post( 'skrine_alert', 'skrine_alert:' . $r['key'] );
				if ( $pid ) {
					delete_post_meta( is_object( $pid ) ? $pid->ID : (int) $pid, '_sk_archived' );
				}
			}
			$done['alerts-2026-2361'] = 1;
		}
		// 2.37.6: the old combined "Construction, Engineering, Projects and Infrastructure" page, replaced by
		// Construction and Engineering Disputes and Projects, Infrastructure and Energy (Partners' write-ups, second
		// batch), was made again by an import (it was in the Bin, which the import did not look in). The copy that came
		// back goes to the Bin, once; its address still opens Construction and Engineering Disputes. The import now
		// looks in the Bin (inc/importer.php) and the page is no longer in the theme's data (js/practice-data-v2.js).
		if ( empty( $done['old-construction-2376'] ) ) {
			foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'name' => 'construction-engineering-projects-and-infrastructure', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => -1, 'suppress_filters' => true ) ) as $old ) {
				wp_trash_post( $old->ID );
			}
			$done['old-construction-2376'] = 1;
		}
		// 2.38.2: Privacy and Data Protection, Our Work: the line the main document marks "[To be added later]" came in
		// with the Partners' write-ups (first batch) and showed on the site, note and all. Taken out once, only that
		// exact line; everything else in the box stays as the editors left it.
		if ( empty( $done['privacy-hrd-2382'] ) ) {
			foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'name' => 'privacy-and-data-protection', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => -1, 'suppress_filters' => true ) ) as $pp ) {
				$g   = (string) get_post_meta( $pp->ID, '_sk_groups', true );
				$new = preg_replace( '/^[ \t]*(?:[-•*][ \t]*)?\[To be added later\][^\r\n]*HRD Corp[^\r\n]*(\r?\n|$)/mu', '', $g );
				if ( null !== $new && $new !== $g ) {
					update_post_meta( $pp->ID, '_sk_groups', wp_slash( $new ) );
				}
			}
			if ( function_exists( 'skrine_bump_data' ) ) {
				skrine_bump_data();
			}
			$done['privacy-hrd-2382'] = 1;
		}
		// 2.40.10: Memberships & Affiliations: INTA becomes one tab with AIPPI, APAA and LES. Only if the saved list
		// still has INTA with the theme's original wording (an edited INTA, or a list without it, is left as it is). Once.
		if ( empty( $done['memberships-ip-24010'] ) ) {
			$mraw = get_theme_mod( 'skrine_home_memberships', null );
			$mdef = skrine_home_defaults();
			$mv   = null !== $mraw ? json_decode( (string) $mraw, true ) : null;
			if ( is_array( $mv ) && ! empty( $mdef['memberships'] ) ) {
				$ip = array_values( array_filter( $mdef['memberships'], function ( $d ) {
					return isset( $d['group'] ) && 'INTA, AIPPI, APAA & LES' === $d['group'];
				} ) );
				foreach ( $mv as $mi => $mm ) {
					if ( $ip && is_array( $mm ) && isset( $mm['abbr'], $mm['what'] ) && 'INTA' === trim( (string) $mm['abbr'] ) && empty( $mm['group'] )
						&& 'A global association dedicated to supporting trademarks and intellectual property professionals worldwide.' === trim( (string) $mm['what'] ) ) {
						array_splice( $mv, $mi, 1, $ip );
						set_theme_mod( 'skrine_home_memberships', wp_json_encode( $mv ) );
						break;
					}
				}
			}
			$done['memberships-ip-24010'] = 1;
		}
		// 2.40.15: Contact: the full office address on the "Office" line, and "Get directions" to the full address.
		// Only where the saved value still has the theme's old wording (an edited one is left as it is). Once.
		if ( empty( $done['contact-address-24015'] ) ) {
			$qraw = get_theme_mod( 'skrine_contact_quick', null );
			$qv   = null !== $qraw ? json_decode( (string) $qraw, true ) : null;
			if ( is_array( $qv ) ) {
				$qc = false;
				foreach ( $qv as $qi => $qq ) {
					if ( is_array( $qq ) && isset( $qq['text'] ) && 'Wisma UOA Damansara, Kuala Lumpur' === trim( (string) $qq['text'] ) ) {
						$qv[ $qi ]['text'] = "Level 8, Wisma UOA Damansara,\n50 Jalan Dungun, Damansara Heights,\n50490 Kuala Lumpur, Malaysia";
						$qc                = true;
					}
				}
				if ( $qc ) {
					set_theme_mod( 'skrine_contact_quick', wp_json_encode( $qv ) );
				}
			}
			$dl = get_theme_mod( 'skrine_contact_directions_link', null );
			if ( null !== $dl && 'https://www.google.com/maps/search/?api=1&query=Wisma%20UOA%20Damansara%2C%2050%20Jalan%20Dungun%2C%20Kuala%20Lumpur' === trim( (string) $dl ) ) {
				set_theme_mod( 'skrine_contact_directions_link', 'https://www.google.com/maps/search/?api=1&query=Wisma%20UOA%20Damansara%2C%2050%20Jalan%20Dungun%2C%20Damansara%20Heights%2C%2050490%20Kuala%20Lumpur%2C%20Malaysia' );
			}
			$done['contact-address-24015'] = 1;
		}
		// 2.40.16: Memberships & Affiliations: EUROCHAM and AMCHAM in capitals, and EUROCHAM's write-up opens with
		// "We are the Exclusive Legal Strategic Partner for Malaysia." Only where the saved list still has the theme's
		// old wording (edited names or write-ups are left as they are). Once.
		if ( empty( $done['memberships-caps-24016'] ) ) {
			$mraw = get_theme_mod( 'skrine_home_memberships', null );
			$mv   = null !== $mraw ? json_decode( (string) $mraw, true ) : null;
			if ( is_array( $mv ) ) {
				$mc = false;
				foreach ( $mv as $mi => $mm ) {
					if ( ! is_array( $mm ) || ! isset( $mm['abbr'] ) ) {
						continue;
					}
					$ab = trim( (string) $mm['abbr'] );
					if ( 'EuroCham' === $ab || 'AmCham' === $ab ) {
						$mv[ $mi ]['abbr'] = strtoupper( $ab );
						$mc                = true;
					}
					$why = isset( $mm['why'] ) ? trim( (string) $mm['why'] ) : '';
					if ( 'EuroCham' === $ab && 0 === strpos( $why, 'Our membership strengthens our connections with the European business community in Malaysia' ) ) {
						$mv[ $mi ]['why'] = 'We are the Exclusive Legal Strategic Partner for Malaysia. ' . $why;
						$mc               = true;
					}
				}
				if ( $mc ) {
					set_theme_mod( 'skrine_home_memberships', wp_json_encode( $mv ) );
				}
			}
			$done['memberships-caps-24016'] = 1;
		}
		// 2.40.20: Claudia Cheah's six defamation actions (listed under "… including the following:-") become sub-points
		// of that matter ("-- " lines). Only lines still exactly as imported, and only where they still follow it. Once.
		if ( empty( $done['experience-subpoints-24020'] ) ) {
			$sp_intro = 'Acted for the largest media company in Malaysia in numerous defamation actions including the following:-';
			$sp_lines = array(
				'action brought by the Chief Minister of a State (Lim Guan Eng & Anor v The New Straits Times Press (M) Berhad & Anor [2015] 1 LNS 1140).',
				'action involving the press conference concerning allegations made against the former Prime Minister and his wife (Americk Sidhu v The New Straits Times Press (M) Bhd [2016] 1 LNS 1249)',
				'action brought by the Menteri Besar of Kelantan arising out a report involving the ‘Bersih 3.0’ rally',
				'action brought by the former chief of the Federal Commercial Crime Investigation Department',
				'several actions brought by Members of Parliament',
				'action brought by Perbadanan Kemajuan Negeri Selangor',
			);
			$sp_posts = get_posts( array( 'post_type' => 'skrine_person', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_sk_experience', 'meta_value' => '', 'meta_compare' => '!=' ) );
			foreach ( $sp_posts as $sp_id ) {
				$sp_text = (string) get_post_meta( $sp_id, '_sk_experience', true );
				if ( false === strpos( $sp_text, $sp_intro ) ) {
					continue;
				}
				$sp_rows = preg_split( '/\r\n|\r|\n/', $sp_text );
				$sp_at   = array_search( $sp_intro, array_map( 'trim', $sp_rows ), true );
				$sp_ok   = false !== $sp_at;
				foreach ( $sp_lines as $k => $line ) {
					if ( ! $sp_ok || ! isset( $sp_rows[ $sp_at + 1 + $k ] ) || trim( $sp_rows[ $sp_at + 1 + $k ] ) !== $line ) {
						$sp_ok = false;
						break;
					}
				}
				if ( $sp_ok ) {
					foreach ( $sp_lines as $k => $line ) {
						$sp_rows[ $sp_at + 1 + $k ] = '-- ' . $line;
					}
					update_post_meta( $sp_id, '_sk_experience', implode( "\n", $sp_rows ) );
				}
			}
			$done['experience-subpoints-24020'] = 1;
		}
		update_option( 'skrine_seed_refresh', $done );
		update_option( 'skrine_theme_version', SKRINE_VERSION );
	}
} );

/* a saved Practice Area takes its fields from the theme's seed (seed/practices.json): all of them, or only
   the ones named; its photos stay when it has some. False when the seed or the saved page is missing. */
// (2.34.10) also for a Sector post: $type 'skrine_sector' reads seed/sectors.json
function skrine_refresh_practice( $slug, $keys = null, $type = 'skrine_practice' ) {
	if ( ! function_exists( 'skrine_seed' ) ) {
		return false;
	}
	$seed = null;
	foreach ( (array) skrine_seed( 'skrine_sector' === $type ? 'sectors' : 'practices' ) as $r ) {
		if ( isset( $r['slug'] ) && $slug === $r['slug'] ) {
			$seed = $r;
		}
	}
	$post = get_posts( array( 'post_type' => $type, 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1 ) );
	if ( ! $seed || ! $post ) {
		return false;
	}
	foreach ( (array) $seed['meta'] as $k => $v ) {
		if ( null !== $keys && ! in_array( $k, $keys, true ) ) {
			continue;
		}
		if ( in_array( $k, array( 'img', 'd_img' ), true ) && '' !== (string) get_post_meta( $post[0]->ID, '_sk_' . $k, true ) ) {
			continue;
		}
		update_post_meta( $post[0]->ID, '_sk_' . $k, wp_slash( $v ) );
	}
	return true;
}

/* ---------- "people.html" -> the People page ---------- */
function skrine_rewrites() {
	add_rewrite_rule( '^index\.html$', 'index.php', 'top' );
	add_rewrite_rule( '^([a-z0-9-]+)\.html$', 'index.php?pagename=$matches[1]', 'top' );
}
add_action( 'init', 'skrine_rewrites' );

// keep the .html address (and its ?query) instead of redirecting to /slug/
add_filter( 'redirect_canonical', function ( $redirect, $requested ) {
	return preg_match( '#\.html(\?|$)#', $requested ) ? false : $redirect;
}, 10, 2 );

/* ---------- design files requested from the site root ----------
 * JavaScript builds paths like "images/news/x.jpg" or "../current design/images/people/x.png";
 * with <base> at the site root these arrive here and are served from the theme folder. */
function skrine_serve_assets() {
	$path = rawurldecode( (string) wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) );
	$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home && strpos( $path, $home ) === 0 ) {
		$path = substr( $path, strlen( $home ) );
	}
	$path = ltrim( $path, '/' );
	$map  = array(
		'current design/images/people/' => 'people/',
		'new design/'                   => '',
		'css/'                          => 'css/',
		'js/'                           => 'js/',
		'images/'                       => 'images/',
	);
	foreach ( $map as $from => $to ) {
		if ( strpos( $path, $from ) !== 0 ) {
			continue;
		}
		$rel  = $to . substr( $path, strlen( $from ) );
		$base = realpath( get_template_directory() );
		$file = realpath( $base . '/' . $rel );
		if ( ! $file || strpos( $file, $base ) !== 0 || ! is_file( $file ) || preg_match( '/\.php$/i', $file ) ) {
			return;
		}
		$types = array( 'css' => 'text/css', 'js' => 'application/javascript', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'pdf' => 'application/pdf' );
		$ext   = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
		if ( ! isset( $types[ $ext ] ) ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: ' . $types[ $ext ] );
		header( 'Content-Length: ' . filesize( $file ) );
		header( 'Cache-Control: public, max-age=604800' );
		readfile( $file );
		exit;
	}
}
add_action( 'init', 'skrine_serve_assets', 0 );

/* ---------- always use the design template for the design's own pages ----------
 * Other pages stay free to use Elementor or any page template. */
add_filter( 'template_include', function ( $template ) {
	if ( is_front_page() ) {
		return get_template_directory() . '/front-page.php';
	}
	// alert.html?a=…, job.html?j=… etc.: the item itself (inc/seo.php), drawn by its design page
	if ( ! empty( $GLOBALS['skrine_item_page'] ) && is_singular() ) {
		$file = get_template_directory() . '/page-' . $GLOBALS['skrine_item_page'] . '.php';
		if ( file_exists( $file ) ) {
			return $file;
		}
	}
	if ( is_page() ) {
		$slug = get_post_field( 'post_name', get_queried_object_id() );
		$file = get_template_directory() . '/page-' . $slug . '.php';
		if ( $slug && file_exists( $file ) ) {
			return $file;
		}
	}
	return $template;
}, 99 );

/* ---------- tidy up ---------- */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'post-thumbnails' );
} );

/**
 * 2.41.26: one-time repair of addresses saved while the site moved from the staging address to skrine.com.
 * The search-replace in wp-admin left some as "https://skrine.com%20/wp-content/…" (a space after the domain),
 * so those photos would not load; the rest are moved from https://skrine.com to https://www.skrine.com (the
 * office network cannot open the bare domain). Saved settings stay readable: lists and settings stored as
 * PHP data are opened, changed and stored again, never edited as raw text.
 */
function skrine_fix_saved_addresses() {
	global $wpdb;
	// in this order: the broken "%20" ones first, so none ends up as "www.www."
	$from = array( 'www.skrine.com%20', 'skrine.com%20', 'https://skrine.com', 'https:\/\/skrine.com', 'http://skrine.com', 'http:\/\/skrine.com' );
	$to   = array( 'www.skrine.com', 'www.skrine.com', 'https://www.skrine.com', 'https:\/\/www.skrine.com', 'https://www.skrine.com', 'https:\/\/www.skrine.com' );

	$swap = function ( $value ) use ( &$swap, $from, $to ) {
		if ( is_string( $value ) ) {
			// 2.41.27: also a real space (or a non-breaking one) after the domain, as saved in the Customizer's
			// lists (Careers polaroids, China Desk insights): "skrine.com /wp-content" or "skrine.com \/wp-content"
			$value = skrine_unspace_domain( $value );
			return str_replace( $from, $to, $value );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $k => $v ) {
				$value[ $k ] = $swap( $v );
			}
			return $value;
		}
		if ( is_object( $value ) && ! ( $value instanceof __PHP_Incomplete_Class ) ) {
			foreach ( get_object_vars( $value ) as $k => $v ) {
				$value->$k = $swap( $v );
			}
		}
		return $value;
	};
	// a stored value: PHP data is opened and stored again, plain text is changed as it is
	$fix = function ( $raw ) use ( $swap ) {
		if ( is_serialized( $raw ) ) {
			$data = @unserialize( $raw ); // phpcs:ignore
			if ( false === $data && 'b:0;' !== $raw ) {
				return $raw; // unreadable: left alone
			}
			return serialize( $swap( $data ) ); // phpcs:ignore
		}
		return $swap( $raw );
	};
	$like = '%' . $wpdb->esc_like( 'skrine.com' ) . '%';

	// pages, posts and every content type: wording and summary
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content, post_excerpt FROM {$wpdb->posts} WHERE post_content LIKE %s OR post_excerpt LIKE %s", $like, $like ) );
	foreach ( $rows as $r ) {
		$c = $swap( $r->post_content );
		$e = $swap( $r->post_excerpt );
		if ( $c !== $r->post_content || $e !== $r->post_excerpt ) {
			$wpdb->update( $wpdb->posts, array( 'post_content' => $c, 'post_excerpt' => $e ), array( 'ID' => $r->ID ) );
			clean_post_cache( (int) $r->ID );
		}
	}
	// extra fields of posts (menu links, photos, lists), terms and users
	foreach ( array( array( $wpdb->postmeta, 'meta_id' ), array( $wpdb->termmeta, 'meta_id' ), array( $wpdb->usermeta, 'umeta_id' ) ) as $t ) {
		list( $table, $key ) = $t;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$key} AS id, meta_value FROM {$table} WHERE meta_value LIKE %s", $like ) );
		foreach ( $rows as $r ) {
			$v = $fix( $r->meta_value );
			if ( $v !== $r->meta_value ) {
				$wpdb->update( $table, array( 'meta_value' => $v ), array( $key => $r->id ) );
			}
		}
	}
	// settings (Customizer photos, plugin settings); the site's own address is left to wp-config.php
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_value LIKE %s AND option_name NOT IN ('home','siteurl') AND option_name NOT LIKE %s", $like, $wpdb->esc_like( '_transient' ) . '%' ) );
	foreach ( $rows as $r ) {
		$v = $fix( $r->option_value );
		if ( $v !== $r->option_value ) {
			$wpdb->update( $wpdb->options, array( 'option_value' => $v ), array( 'option_name' => $r->option_name ) );
		}
	}
	wp_cache_flush();
	// the saved copies of pages in LiteSpeed Cache, if it is there
	do_action( 'litespeed_purge_all' );
}

/**
 * 2.41.27: "skrine.com" followed by a space before the path ("https://skrine.com /wp-content/…", a non-breaking
 * space, "%20" or the escaped forms saved inside lists) loses the space. Used by the one-time repair above and,
 * as a safety net, on every address the theme prints (see the clean_url filter below).
 */
function skrine_unspace_domain( $s ) {
	if ( ! is_string( $s ) || false === stripos( $s, 'skrine.com' ) ) {
		return $s;
	}
	$out = preg_replace( '#(skrine\.com)(?:[ \t]|\xC2\xA0|&nbsp;|&\#160;|%20|%C2%A0|\\\\u00a0|\\\\u0020)+(?=\\\\?/)#i', '$1', $s );
	return null === $out ? $s : $out;
}
// every address passed through esc_url() (photos, links and lists the theme prints)
add_filter( 'clean_url', function ( $url ) {
	return skrine_unspace_domain( $url );
}, 1 );
