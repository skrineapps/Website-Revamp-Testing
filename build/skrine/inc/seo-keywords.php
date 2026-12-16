<?php
/**
 * SEO keywords: fills the Rank Math boxes (focus keywords, SEO title, description) so they don't have to be typed one by one.
 *
 * - Pages, practice areas and sectors get the keyword plan below.
 * - New practice areas, sectors, partner/consultant profiles, alerts and jobs get keywords made from their title
 *   (or the alert's practice areas) when they are published.
 * - Only EMPTY boxes are filled: anything typed in Rank Math is kept. Skrine → SEO keywords can fill them again,
 *   or replace them with the plan.
 * - The disputes pages (practice-area-v2.html?disputes=…) have no Rank Math box of their own: their title and
 *   description come from the practice area's disputes side.
 *
 * Wording note: no "leading", "best", "top" etc. (the Legal Profession (Publicity) Rules 2001 limit self-praise).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the plan: slug => [ focus keywords (first = main one), SEO title, description ] ----------
   An empty title or description keeps the design's own. */
function skrine_seo_pages() {
	return array(
		'home'                     => array( 'law firm Malaysia, Malaysian law firm, lawyers in Kuala Lumpur, full-service law firm, advocates and solicitors Malaysia', 'Skrine | Advocates & Solicitors', 'Skrine is a full-service Malaysian law firm in Kuala Lumpur, founded in 1963. Advocates and solicitors advising on corporate, disputes, IP and more.' ),
		'our-story'                => array( 'Skrine history, Malaysian law firm since 1963, Skrine values', 'Our Story | Skrine', 'Founded on 1 May 1963, Skrine is a Malaysian law firm guided by one belief: integrity is the cornerstone of the practice of law. Read our story and values.' ),
		'awards'                   => array( 'Skrine awards, law firm rankings Malaysia, Chambers Asia-Pacific Malaysia, Legal 500 Malaysia', 'Awards & Rankings | Skrine', 'Skrine\'s awards and rankings: Chambers Asia-Pacific Leading Firm, Legal 500 Top Tier Firm, IFLR1000, asialaw, Benchmark Litigation, Who\'s Who Legal and GAR 100.' ),
		'capabilities-v2'          => array( 'legal services Malaysia, practice areas, corporate lawyers Malaysia, litigation lawyers Malaysia', 'Practice Areas | Skrine', 'Skrine\'s practice areas, from corporate and M&A to arbitration, intellectual property, tax and employment, each with its own advisory and disputes teams.' ),
		'sectors-v2'               => array( 'industry sectors Malaysia, sector legal advice Malaysia, industry lawyers Malaysia', 'Sectors | Skrine', 'The industries Skrine advises in Malaysia, from aviation, automotive and fintech to data centres, healthcare, the halal industry and maritime and shipping.' ),
		'people'                   => array( 'Skrine lawyers, Malaysian lawyers, Skrine partners, lawyers Kuala Lumpur', 'People | Skrine', 'Meet Skrine\'s partners, consultants and associates: Malaysian lawyers in Kuala Lumpur advising on corporate, disputes and regulatory matters.' ),
		'china-desk'               => array( 'China Desk Malaysia, Chinese speaking lawyers Malaysia, Chinese investment in Malaysia, 马来西亚律师事务所, 中国企业投资马来西亚', 'China Desk 中国服务组 | Skrine', '' ),
		'india-desk'               => array( 'India Desk Malaysia, Indian investment in Malaysia, Malaysia India cross-border legal advice', 'India Desk | Skrine', 'Skrine\'s India Desk supports cross-border trade, investment and disputes between Malaysia and India, from our office in Kuala Lumpur.' ),
		'alerts'                   => array( 'Malaysian legal updates, legal alerts Malaysia, Malaysia law changes', 'Alerts | Skrine', 'Legal alerts from Skrine\'s lawyers on new developments in Malaysian law and regulation, from employment and tax to data protection and competition.' ),
		'publications'             => array( 'Malaysian law publications, Malaysia legal guides, Skrine publications', 'Publications | Skrine', 'Chapters and guides on Malaysian law by Skrine lawyers in international legal publications, by topic and year.' ),
		'news-events'              => array( 'Skrine news, law firm news Malaysia, legal events Malaysia', 'News & Events | Skrine', 'The latest news from Skrine, a Malaysian law firm in Kuala Lumpur, and the upcoming events and seminars our lawyers are speaking at.' ),
		'careers'                  => array( 'law firm careers Malaysia, legal jobs Kuala Lumpur, chambering Malaysia, pupillage Kuala Lumpur, legal internship Malaysia', 'Careers | Skrine', 'Join Skrine in Kuala Lumpur: open roles for lawyers, pupils in chambers, attachment students and our office team, and a look at life at the firm.' ),
		'professional-development' => array( 'CPD Malaysia, legal training Malaysia, Bar Council CPD', 'Professional Development | Skrine', '' ),
		'skrine-dragons'           => array( 'Skrine Dragons, dragon boat team Malaysia', 'Skrine Dragons | Skrine', '' ),
		'sports-social'            => array( 'life at Skrine, law firm culture Malaysia', 'Sports & Social | Skrine', '' ),
		'social-responsibility'    => array( 'law firm CSR Malaysia, Skrine for the Greater Good, community initiatives Malaysia', 'Social Responsibility | Skrine', '' ),
		'skrine-awards'            => array( 'Skrine Awards, long service awards, staff recognition', 'Skrine Awards | Skrine', '' ),
		'contact'                  => array( 'contact Skrine, law firm Kuala Lumpur, Wisma UOA Damansara', 'Contact | Skrine', '' ),
		'archive'                  => array( 'Skrine archive, Legal Insights newsletter, COVID-19 legal updates Malaysia', 'Archive | Skrine', '' ),
		'subscribe'                => array( 'Malaysian legal updates by email, subscribe to legal alerts', 'Subscribe | Skrine', '' ),
	);
}

/* practice areas (incl. Dispute Resolution and its areas): slug => [ focus keywords, SEO title, topic for its alerts ]
   (the description is the first paragraph of the Overview) */
function skrine_seo_practices() {
	return array(
		'arbitration-and-alternative-dispute-resolution'       => array( 'arbitration lawyers Malaysia, international arbitration Malaysia, AIAC arbitration, alternative dispute resolution Malaysia, mediation Malaysia', 'Arbitration and ADR Lawyers in Malaysia | Skrine', 'arbitration Malaysia' ),
		'banking-and-finance'                                  => array( 'banking and finance lawyers Malaysia, banking lawyers Malaysia, Islamic finance Malaysia, financing and security documentation', 'Banking and Finance Lawyers in Malaysia | Skrine', 'banking and finance law Malaysia' ),
		'competition-and-antitrust'                            => array( 'competition law Malaysia, Competition Act 2010, MyCC, antitrust lawyers Malaysia', 'Competition and Antitrust Lawyers in Malaysia | Skrine', 'competition law Malaysia' ),
		'constitutional-and-administrative-law'                => array( 'judicial review Malaysia, constitutional law Malaysia, administrative law Malaysia', 'Constitutional and Administrative Law, Malaysia | Skrine', 'constitutional law Malaysia' ),
		'construction-engineering-projects-and-infrastructure' => array( 'construction lawyers Malaysia, CIPAA adjudication, construction disputes Malaysia, infrastructure projects Malaysia', 'Construction and Infrastructure Lawyers, Malaysia | Skrine', 'construction law Malaysia' ),
		'corporate-and-commercial'                             => array( 'corporate lawyers Malaysia, corporate and commercial law Malaysia, company law Malaysia, commercial contracts Malaysia', 'Corporate and Commercial Lawyers in Malaysia | Skrine', 'company law Malaysia' ),
		'employment'                                           => array( 'employment lawyers Malaysia, Employment Act 1955, industrial relations Malaysia, Industrial Court Malaysia', 'Employment Lawyers in Malaysia | Skrine', 'employment law Malaysia' ),
		'environmental-social-and-governance-esg'              => array( 'ESG legal advice Malaysia, ESG compliance Malaysia, sustainability reporting Malaysia', 'ESG Lawyers in Malaysia | Skrine', 'ESG Malaysia' ),
		'family-law'                                           => array( 'family lawyers Malaysia, divorce lawyers Kuala Lumpur, child custody Malaysia', 'Family Lawyers in Malaysia | Skrine', 'family law Malaysia' ),
		'foreign-direct-investment-and-business-establishment' => array( 'foreign investment Malaysia, set up a company in Malaysia, business establishment Malaysia, foreign direct investment Malaysia', 'Foreign Investment and Business Set-Up in Malaysia | Skrine', 'foreign investment Malaysia' ),
		'fraud-and-asset-recovery'                             => array( 'fraud lawyers Malaysia, asset recovery Malaysia, asset tracing Malaysia, Mareva injunction Malaysia', 'Fraud and Asset Recovery Lawyers, Malaysia | Skrine', 'fraud and asset recovery Malaysia' ),
		'insurance-and-reinsurance'                            => array( 'insurance lawyers Malaysia, reinsurance Malaysia, insurance disputes Malaysia', 'Insurance and Reinsurance Lawyers, Malaysia | Skrine', 'insurance law Malaysia' ),
		'international-trade'                                  => array( 'international trade law Malaysia, trade remedies Malaysia, anti-dumping Malaysia, customs law Malaysia', 'International Trade Lawyers in Malaysia | Skrine', 'international trade Malaysia' ),
		'intellectual-property'                                => array( 'intellectual property lawyers Malaysia, trademark registration Malaysia, patent agent Malaysia, IP litigation Malaysia', 'Intellectual Property Lawyers in Malaysia | Skrine', 'intellectual property Malaysia' ),
		'investigations'                                       => array( 'corporate investigations Malaysia, internal investigations Malaysia, MACC investigations', 'Investigations Lawyers in Malaysia | Skrine', 'investigations Malaysia' ),
		'mergers-and-acquisitions'                             => array( 'mergers and acquisitions lawyers Malaysia, M&A Malaysia, corporate acquisitions Malaysia', 'Mergers and Acquisitions Lawyers in Malaysia | Skrine', 'M&A Malaysia' ),
		'oil-gas-and-energy'                                   => array( 'oil and gas lawyers Malaysia, energy law Malaysia, renewable energy Malaysia, power projects Malaysia', 'Oil, Gas and Energy Lawyers in Malaysia | Skrine', 'energy law Malaysia' ),
		'privacy-and-data-protection'                          => array( 'PDPA Malaysia, data protection lawyers Malaysia, Personal Data Protection Act 2010, privacy law Malaysia', 'Privacy and Data Protection Lawyers, Malaysia | Skrine', 'PDPA Malaysia' ),
		'professional-liability-and-indemnity'                 => array( 'professional negligence Malaysia, professional indemnity Malaysia, professional liability claims Malaysia', 'Professional Liability and Indemnity, Malaysia | Skrine', 'professional liability Malaysia' ),
		'real-estate'                                          => array( 'real estate lawyers Malaysia, property lawyers Kuala Lumpur, property law Malaysia', 'Real Estate Lawyers in Malaysia | Skrine', 'property law Malaysia' ),
		'regulatory-compliance-and-white-collar-defence'       => array( 'white collar crime lawyers Malaysia, regulatory compliance Malaysia, anti-corruption Malaysia, Section 17A MACC Act', 'White-Collar Defence and Regulatory Compliance | Skrine', 'regulatory compliance Malaysia' ),
		'restructuring-and-insolvency'                         => array( 'insolvency lawyers Malaysia, corporate restructuring Malaysia, winding up Malaysia, corporate rescue Malaysia', 'Restructuring and Insolvency Lawyers, Malaysia | Skrine', 'insolvency Malaysia' ),
		'tax-and-revenue'                                      => array( 'tax lawyers Malaysia, tax disputes Malaysia, tax appeals Malaysia, Special Commissioners of Income Tax', 'Tax Lawyers in Malaysia | Skrine', 'tax law Malaysia' ),
		'technology-media-and-telecommunications-tmt'          => array( 'technology lawyers Malaysia, TMT Malaysia, telecommunications law Malaysia, media law Malaysia', 'Technology, Media and Telecoms Lawyers, Malaysia | Skrine', 'technology law Malaysia' ),
		'dispute-resolution'                                   => array( 'dispute resolution Malaysia, litigation lawyers Malaysia, litigation law firm Kuala Lumpur, arbitration Malaysia', 'Dispute Resolution and Litigation Lawyers, Malaysia | Skrine', 'litigation Malaysia' ),
		'civil-disputes'                                       => array( 'civil litigation Malaysia, civil disputes lawyers Malaysia', 'Civil Litigation Lawyers in Malaysia | Skrine', 'civil litigation Malaysia' ),
		'commercial-disputes'                                  => array( 'commercial litigation Malaysia, commercial disputes lawyers Malaysia, contract disputes Malaysia', 'Commercial Litigation Lawyers in Malaysia | Skrine', 'commercial litigation Malaysia' ),
	);
}

/* sectors: slug => [ focus keywords, SEO title ] (the description is the first paragraph of the Overview) */
function skrine_seo_sectors() {
	return array(
		'automotive'                                                 => array( 'automotive industry lawyers Malaysia, automotive legal advice Malaysia, electric vehicles Malaysia', 'Automotive Sector Lawyers in Malaysia | Skrine' ),
		'aviation'                                                   => array( 'aviation lawyers Malaysia, aviation law Malaysia, aircraft financing Malaysia', 'Aviation Lawyers in Malaysia | Skrine' ),
		'consumer-products'                                          => array( 'consumer products lawyers Malaysia, consumer protection Malaysia, retail legal advice Malaysia', 'Consumer Products Lawyers in Malaysia | Skrine' ),
		'data-centres-and-digital-infrastructure'                    => array( 'data centre lawyers Malaysia, digital infrastructure Malaysia, data centre projects Malaysia', 'Data Centres and Digital Infrastructure, Malaysia | Skrine' ),
		'education'                                                  => array( 'education law Malaysia, private education institutions Malaysia', 'Education Sector Lawyers in Malaysia | Skrine' ),
		'fintech'                                                    => array( 'fintech lawyers Malaysia, fintech regulation Malaysia, digital banking Malaysia, e-money Malaysia', 'Fintech Lawyers in Malaysia | Skrine' ),
		'halal-industry'                                             => array( 'halal industry Malaysia, halal certification Malaysia, halal legal advice', 'Halal Industry Lawyers in Malaysia | Skrine' ),
		'hospitality-and-tourism'                                    => array( 'hospitality lawyers Malaysia, hotel and tourism law Malaysia', 'Hospitality and Tourism Lawyers in Malaysia | Skrine' ),
		'industrials-and-manufacturing'                              => array( 'manufacturing lawyers Malaysia, industrial sector legal advice Malaysia', 'Industrials and Manufacturing Lawyers, Malaysia | Skrine' ),
		'life-sciences-healthcare-biotechnology-and-pharmaceuticals' => array( 'healthcare lawyers Malaysia, pharmaceutical law Malaysia, life sciences Malaysia, medical device regulation Malaysia', 'Life Sciences and Healthcare Lawyers, Malaysia | Skrine' ),
		'maritime-and-shipping'                                      => array( 'shipping lawyers Malaysia, maritime law Malaysia, admiralty lawyers Malaysia, ship arrest Malaysia', 'Maritime and Shipping Lawyers in Malaysia | Skrine' ),
	);
}

/* the earlier, longer SEO titles (2.7 – 2.8): changed once to the short ones where they are still as filled in */
function skrine_seo_legacy_titles() {
	return array(
		'Skrine | Full-Service Law Firm in Kuala Lumpur, Malaysia',
		'Our Story | Malaysian Law Firm Since 1963 | Skrine',
		'Practice Areas | Legal Services in Malaysia | Skrine',
		'Sectors | Industry Legal Expertise in Malaysia | Skrine',
		'Our People | Partners and Lawyers | Skrine Malaysia',
		'China Desk 中国服务组 | Chinese Investment in Malaysia | Skrine',
		'India Desk | Malaysia–India Trade and Investment | Skrine',
		'Legal Alerts | Malaysian Law Updates | Skrine',
		'Publications | Malaysia Legal Guides | Skrine',
		'News & Events | Skrine Malaysia',
		'Careers | Legal Jobs and Chambering in Malaysia | Skrine',
		'Professional Development | CPD Legal Talks | Skrine',
		'Skrine Dragons | Dragon Boat Team | Skrine',
		'Sports & Social | Life at Skrine',
		'Social Responsibility | Skrine for the Greater Good',
		'Skrine Awards | Recognising Our People | Skrine',
		'Contact Us | Skrine, Kuala Lumpur',
		'Archive | Legal Insights and COVID-19 Updates | Skrine',
		'Subscribe to Legal Updates | Skrine',
		'Arbitration and ADR Lawyers in Malaysia | Skrine',
		'Banking and Finance Lawyers in Malaysia | Skrine',
		'Competition and Antitrust Lawyers in Malaysia | Skrine',
		'Constitutional and Administrative Law, Malaysia | Skrine',
		'Construction and Infrastructure Lawyers, Malaysia | Skrine',
		'Corporate and Commercial Lawyers in Malaysia | Skrine',
		'Employment Lawyers in Malaysia | Skrine',
		'ESG Lawyers in Malaysia | Skrine',
		'Family Lawyers in Malaysia | Skrine',
		'Foreign Investment and Business Set-Up in Malaysia | Skrine',
		'Fraud and Asset Recovery Lawyers, Malaysia | Skrine',
		'Insurance and Reinsurance Lawyers, Malaysia | Skrine',
		'International Trade Lawyers in Malaysia | Skrine',
		'Intellectual Property Lawyers in Malaysia | Skrine',
		'Investigations Lawyers in Malaysia | Skrine',
		'Mergers and Acquisitions Lawyers in Malaysia | Skrine',
		'Oil, Gas and Energy Lawyers in Malaysia | Skrine',
		'Privacy and Data Protection Lawyers, Malaysia | Skrine',
		'Professional Liability and Indemnity, Malaysia | Skrine',
		'Real Estate Lawyers in Malaysia | Skrine',
		'White-Collar Defence and Regulatory Compliance | Skrine',
		'Restructuring and Insolvency Lawyers, Malaysia | Skrine',
		'Tax Lawyers in Malaysia | Skrine',
		'Technology, Media and Telecoms Lawyers, Malaysia | Skrine',
		'Dispute Resolution and Litigation Lawyers, Malaysia | Skrine',
		'Civil Litigation Lawyers in Malaysia | Skrine',
		'Commercial Litigation Lawyers in Malaysia | Skrine',
		'Automotive Sector Lawyers in Malaysia | Skrine',
		'Aviation Lawyers in Malaysia | Skrine',
		'Consumer Products Lawyers in Malaysia | Skrine',
		'Data Centres and Digital Infrastructure, Malaysia | Skrine',
		'Education Sector Lawyers in Malaysia | Skrine',
		'Fintech Lawyers in Malaysia | Skrine',
		'Halal Industry Lawyers in Malaysia | Skrine',
		'Hospitality and Tourism Lawyers in Malaysia | Skrine',
		'Industrials and Manufacturing Lawyers, Malaysia | Skrine',
		'Life Sciences and Healthcare Lawyers, Malaysia | Skrine',
		'Maritime and Shipping Lawyers in Malaysia | Skrine',
	);
}

/* ---------- helpers ---------- */

// a description of at most $max characters, cut at a word
function skrine_seo_trim( $s, $max = 160 ) {
	$s = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) ) );
	if ( mb_strlen( $s ) <= $max ) {
		return $s;
	}
	$cut = mb_substr( $s, 0, $max - 1 );
	$sp  = mb_strrpos( $cut, ' ' );
	return rtrim( $sp > $max * 0.6 ? mb_substr( $cut, 0, $sp ) : $cut, " ,;:.-–—" ) . '…';
}

// "<title> Lawyers in Malaysia | Skrine" when it fits in 60 characters, else "<title> | Skrine"
// function skrine_seo_auto_title( $title, $what = 'Lawyers in Malaysia' ) {
// 	$t = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
// 	$long = $t . ' ' . $what . ' | Skrine';
// 	return mb_strlen( $long ) <= 60 ? $long : $t . ' | Skrine';
// }
// (kept short: "<title> | Skrine"; the keywords stay in the description and the focus keywords)
function skrine_seo_auto_title( $title, $what = '' ) {
	return html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) . ' | Skrine';
}

// the topic keyword for a practice area / disputes page / sector key ("area:employment" → "employment law Malaysia")
function skrine_seo_topic( $key ) {
	$parts = explode( ':', $key, 2 );
	$slug  = isset( $parts[1] ) ? $parts[1] : '';
	$map   = skrine_seo_practices();
	if ( 'area' === $parts[0] && isset( $map[ $slug ] ) ) {
		return $map[ $slug ][2];
	}
	$refs = function_exists( 'skrine_area_refs' ) ? skrine_area_refs() : array();
	return isset( $refs[ $key ] ) ? html_entity_decode( $refs[ $key ][0], ENT_QUOTES, 'UTF-8' ) . ' Malaysia' : '';
}

/* what the Rank Math boxes should say for one post: [ keywords, title, description ] ('' = leave as it is) */
/* ---------- Rank Math's tests (2.8.5) ----------
   Rank Math checks the MAIN focus keyword (the first one) against the SEO title (at its start), the description,
   the address and the start of the text. With short titles ("Employment | Skrine") the main keyword is the page's
   own name; the search phrases ("employment lawyers Malaysia" …) follow it as extra keywords (5 at most). */

/* page => its main focus keyword */
function skrine_seo_primary_pages() {
	return array(
		'home' => 'Skrine', 'our-story' => 'our story', 'awards' => 'awards', 'capabilities-v2' => 'practice areas', 'sectors-v2' => 'sectors',
		'people' => 'people', 'china-desk' => 'China Desk', 'india-desk' => 'India Desk', 'alerts' => 'alerts',
		'publications' => 'publications', 'news-events' => 'news & events', 'careers' => 'careers',
		'professional-development' => 'professional development', 'skrine-dragons' => 'Skrine Dragons',
		'sports-social' => 'sports & social', 'social-responsibility' => 'social responsibility',
		'skrine-awards' => 'Skrine Awards', 'contact' => 'contact', 'archive' => 'archive', 'subscribe' => 'subscribe',
	);
}

/* page => description with its main keyword in it (where the first plan's did not have it, or had none) */
function skrine_seo_page_descriptions() {
	return array(
		'our-story'      => 'Our story: founded on 1 May 1963, Skrine is a Malaysian law firm guided by one belief, that integrity is the cornerstone of the practice of law.',
		'awards'         => 'Skrine\'s awards and rankings, from Chambers Asia-Pacific and Legal 500 Asia Pacific to IFLR1000, asialaw, Benchmark Litigation, Who\'s Who Legal and GAR 100.',
		'sectors-v2'     => 'The sectors Skrine advises in Malaysia, from aviation, automotive and fintech to data centres, healthcare, the halal industry and maritime and shipping.',
		'people'         => 'Skrine\'s people: meet our partners, consultants and associates, Malaysian lawyers in Kuala Lumpur advising on corporate, disputes and regulatory matters.',
		'news-events'    => 'News & events from Skrine, a Malaysian law firm in Kuala Lumpur: the latest news, and the upcoming events and seminars our lawyers are speaking at.',
		'careers'        => 'Careers at Skrine in Kuala Lumpur: open roles for lawyers, pupils in chambers, attachment students and our office team, and a look at life at the firm.',
		'sports-social'  => 'Sports & social at Skrine: company trips, family days, lawyers\' socials, sport and the Annual Dinner, life outside the office.',
		'skrine-awards'  => 'The Skrine Awards: long-service awards at every five-year milestone, academic and sporting awards for our staff\'s children, and the Staff Provident Fund.',
	);
}

/* a practice area's or sector's main keyword: its name. Rank Math splits keywords at commas, so a name with commas
   ("Oil, Gas and Energy") gives its first part, or the word chosen here (still near the start of the title). */
function skrine_seo_primary_of( $post ) {
	$pick = array( 'oil-gas-and-energy' => 'energy' );
	if ( isset( $pick[ $post->post_name ] ) ) {
		return $pick[ $post->post_name ];
	}
	$t = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
	return trim( strtok( $t, ',' ) );
}

// "main, a, b, c" with the main keyword first, 5 at most (Rank Math's limit), no repeats
function skrine_seo_kw( $primary, $rest ) {
	$out = array();
	foreach ( array_merge( array( $primary ), array_map( 'trim', explode( ',', (string) $rest ) ) ) as $k ) {
		if ( '' !== $k && ! in_array( mb_strtolower( $k ), array_map( 'mb_strtolower', $out ), true ) ) {
			$out[] = $k;
		}
	}
	return implode( ', ', array_slice( $out, 0, 5 ) );
}

// a description that has the keyword in it: the text's first paragraph, else "<keyword>: <first paragraph>"
function skrine_seo_desc_with( $keyword, $text ) {
	$text = trim( (string) $text );
	if ( '' === $text ) {
		return '';
	}
	// if ( false === mb_stripos( $text, $keyword ) ) {
	// (the keyword must be in what is kept: a keyword after the cut at 160 characters doesn't count)
	$at = mb_stripos( skrine_seo_trim( $text, 400 ), $keyword );
	if ( false === $at || $at + mb_strlen( $keyword ) > 150 ) {
		$text = $keyword . ': ' . $text;
	}
	return skrine_seo_trim( $text, 160 );
}

/* ---------- alerts and news (2.9.1): a main keyword from the item's own words ----------
   Rank Math scores the MAIN keyword: in the first half of the SEO title, in the description, in the address, in the
   first 10% of the text, and often enough in the text (about 0.5 – 2.5 % of the words). A practice area as the main
   keyword ("employment law Malaysia") is rarely in an alert's title or text, so these failed. The main keyword is
   now the phrase of 1 – 4 words from the title that does best on those tests; the practice areas follow it. */

// plain words of some HTML: lower case, straight apostrophes
function skrine_seo_plain( $html ) {
	$t = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $html ) ), ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( '/\s+/u', ' ', str_replace( array( '’', '‘' ), "'", $t ) ) );
}

// how often a phrase is in a text, as whole words
function skrine_seo_count( $phrase, $text ) {
	return (int) preg_match_all( '/(?<![\p{L}\p{N}])' . preg_quote( mb_strtolower( $phrase ), '/' ) . '(?![\p{L}\p{N}])/u', mb_strtolower( $text ) );
}

// the main keywords already used by other posts (Rank Math's "Focus Keyword Uniqueness" test), lower case
function skrine_seo_used( $add = null, $except = 0 ) {
	static $used = null;
	if ( null === $used ) {
		global $wpdb;
		$used = array();
		foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'rank_math_focus_keyword' AND meta_value <> ''" ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$used[ mb_strtolower( trim( strtok( $r->meta_value, ',' ) ) ) ] = (int) $r->post_id;
		}
	}
	if ( null !== $add ) {
		$used[ mb_strtolower( $add ) ] = (int) $except;
	}
	return array_keys( array_filter( $used, function ( $id ) use ( $except ) {
		return $id !== (int) $except;
	} ) );
}

// the phrase from the title to use as main keyword ('' = none found)
function skrine_seo_pick_phrase( $title, $html, $post_id = 0 ) {
	$title = skrine_seo_plain( $title );
	$text  = skrine_seo_plain( $html );
	// $words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	// (text with a broken character makes preg_split() return false, and count( false ) is a fatal error)
	$text  = (string) ( function_exists( 'mb_convert_encoding' ) ? mb_convert_encoding( $text, 'UTF-8', 'UTF-8' ) : $text );
	$words = (array) preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	$total = count( $words );
	if ( '' === $title || $total < 20 ) {
		return '';
	}
	// "the beginning": the first 10% of the text (all of it when it is under 300 words)
	$begin = $total < 300 ? $text : implode( ' ', array_slice( $words, 0, (int) ceil( $total / 10 ) ) );
	$half  = (int) floor( ( mb_strlen( $title ) + 9 ) / 2 ); // the SEO title is "<title> | Skrine"
	$stop  = array_flip( explode( ' ', 'a an the of and or for to in on at by with from as is are was be been its it this that these those new under into over vs v via between after before amid against than not no update updates alert part re what how why when who which our your their his her s' ) );
	// words too general to be a keyword on their own
	$vague = array_flip( explode( ' ', "malaysia malaysian malaysia's skrine court courts decision decisions starting different proposed revised revises issues issued amended amendment amendments public service function grant transfer expenses policy practice guidelines commission companies federal securities foreign significant reforms absence first final same local national key law laws rules act bill government" ) );
	preg_match_all( '/[\p{L}\p{N}]+(?:[\'\-\.][\p{L}\p{N}]+)*/u', $title, $m );
	$tok  = $m[0];
	$used = array_flip( skrine_seo_used( null, $post_id ) );
	$best = array( '', -1 );
	for ( $i = 0; $i < count( $tok ); $i++ ) {
		for ( $n = 1; $n <= 4 && $i + $n <= count( $tok ); $n++ ) {
			$set   = array_slice( $tok, $i, $n );
			$low   = array_map( 'mb_strtolower', $set );
			$first = $low[0];
			$last  = $low[ $n - 1 ];
			if ( isset( $stop[ $first ] ) || isset( $stop[ $last ] ) || ( 1 === $n && ( mb_strlen( $set[0] ) < 5 || ctype_digit( $set[0] ) || isset( $vague[ $first ] ) ) ) ) {
				continue;
			}
			// not two small words in a row ("2026 and the Competition"), nor a number and a small word
			$glue = false;
			for ( $j = 1; $j < $n; $j++ ) {
				if ( isset( $stop[ $low[ $j ] ] ) && ( isset( $stop[ $low[ $j - 1 ] ] ) || ctype_digit( $low[ $j - 1 ] ) ) ) {
					$glue = true;
				}
			}
			if ( $glue ) {
				continue;
			}
			$phrase = implode( ' ', $set );
			$at     = mb_stripos( $title, $phrase );   // (words with a comma etc. between them are not one phrase)
			if ( false === $at || $at >= $half || isset( $used[ mb_strtolower( $phrase ) ] ) ) {
				continue;
			}
			$c = skrine_seo_count( $phrase, $text );
			if ( ! $c ) {
				continue;
			}
			// a phrase with a small word inside, used only once, is usually a name cut short ("Policy Document for Proper")
			if ( 1 === $c && $n > 2 && count( array_intersect_key( array_flip( $low ), $stop ) ) ) {
				continue;
			}
			$d     = $c / $total * 100;
			// $score = ( skrine_seo_count( $phrase, $begin ) ? 100 : 0 )
			// 	+ ( $d >= 0.5 && $d <= 2.5 ? 50 : ( $d > 2.5 ? -40 : 0 ) )
			// 	+ min( $c, 10 ) * 2 + $n * 3 - $at / 10;
			// (a phrase of 2 – 4 words, used more than once, beats a single word: single words picked were vague)
			$score = ( skrine_seo_count( $phrase, $begin ) ? 100 : 0 )
				+ ( $d >= 0.5 && $d <= 2.5 ? 50 : ( $d > 2.5 ? -40 : 0 ) )
				+ min( $c, 10 ) * 2 - $at / 10
				+ ( $n > 1 ? ( $c > 1 ? 60 : 20 ) + $n * 4 : 0 );
			if ( $score > $best[1] ) {
				$best = array( $phrase, $score );
			}
		}
	}
	return $best[0];
}

// the first paragraph of some HTML, as plain text
function skrine_seo_first_para( $html ) {
	if ( preg_match_all( '#<p[^>]*>(.*?)</p>#is', (string) $html, $m ) ) {
		foreach ( $m[1] as $p ) {
			$p = skrine_seo_plain( $p );
			if ( mb_strlen( $p ) > 40 ) {
				return $p;
			}
		}
	}
	return skrine_seo_plain( $html );
}

/* an alert's or story's boxes: [ keywords, '' (Rank Math's own "<title> | Skrine"), description ]; null = none */
function skrine_seo_item_plan( $post, $v1 ) {
	$primary = skrine_seo_pick_phrase( $post->post_title, $post->post_content, $post->ID );
	if ( '' === $primary ) {
		return $v1;
	}
	$desc = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : skrine_seo_first_para( $post->post_content );
	return array( skrine_seo_kw( $primary, $v1 ? $v1[0] : '' ), '', skrine_seo_desc_with( $primary, $desc ) );
}

function skrine_seo_plan_for( $post ) {
	$v1 = skrine_seo_plan_v1( $post );
	// alerts and news: a main keyword from their own words (2.9.1)
	if ( in_array( $post->post_type, array( 'skrine_alert', 'skrine_news' ), true ) ) {
		return skrine_seo_item_plan( $post, $v1 );
	}
	if ( ! $v1 ) {
		return null;
	}
	$title = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
	switch ( $post->post_type ) {
		case 'page':
			$slug    = (int) get_option( 'page_on_front' ) === (int) $post->ID ? 'home' : $post->post_name;
			$primary = skrine_seo_primary_pages();
			$descs   = skrine_seo_page_descriptions();
			$meta    = skrine_page_meta();
			$desc    = isset( $descs[ $slug ] ) ? $descs[ $slug ] : ( '' !== $v1[2] ? $v1[2] : ( isset( $meta[ $slug ] ) ? $meta[ $slug ][1] : '' ) );
			return array( skrine_seo_kw( isset( $primary[ $slug ] ) ? $primary[ $slug ] : $title, $v1[0] ), $v1[1], $desc );

		case 'skrine_practice':
		case 'skrine_sector':
			$intro   = skrine_lines( skrine_meta( $post->ID, 'intro' ) );
			$primary = skrine_seo_primary_of( $post );
			return array( skrine_seo_kw( $primary, $v1[0] ), $v1[1], skrine_seo_desc_with( $primary, $intro ? $intro[0] : '' ) );

		case 'skrine_person':
			return array( $v1[0], $v1[1], skrine_seo_desc_with( $title, skrine_summary( $post, 30 ) ) );

		case 'skrine_job':
			return array( skrine_seo_kw( $title, $v1[0] ), $v1[1], $v1[2] );
	}
	return $v1;
}

/* the first plan (2.7 – 2.8.4); kept to tell its keywords from ones typed by hand */
function skrine_seo_plan_v1( $post ) {
	$slug = $post->post_name;
	switch ( $post->post_type ) {
		case 'page':
			if ( (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
				$slug = 'home';
			}
			$pages = skrine_seo_pages();
			return isset( $pages[ $slug ] ) ? $pages[ $slug ] : null;

		case 'skrine_practice':
			$map = skrine_seo_practices();
			if ( isset( $map[ $slug ] ) ) {
				// return array( $map[ $slug ][0], $map[ $slug ][1], '' );
				return array( $map[ $slug ][0], skrine_seo_auto_title( $post->post_title ), '' );
			}
			$t = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
			// return array( $t . ' lawyers Malaysia, ' . $t . ' Malaysia', skrine_seo_auto_title( $t ), '' );
			$k = trim( str_replace( ',', '', $t ) );   // (Rank Math splits keywords at commas)
			return array( $k . ' lawyers Malaysia, ' . $k . ' Malaysia', skrine_seo_auto_title( $t ), '' );

		case 'skrine_sector':
			$map = skrine_seo_sectors();
			if ( isset( $map[ $slug ] ) ) {
				// return array( $map[ $slug ][0], $map[ $slug ][1], '' );
				return array( $map[ $slug ][0], skrine_seo_auto_title( $post->post_title ), '' );
			}
			$t = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
			// return array( $t . ' lawyers Malaysia, ' . $t . ' legal advice Malaysia', skrine_seo_auto_title( $t ), '' );
			$k = trim( str_replace( ',', '', $t ) );   // (Rank Math splits keywords at commas)
			return array( $k . ' lawyers Malaysia, ' . $k . ' legal advice Malaysia', skrine_seo_auto_title( $t ), '' );

		case 'skrine_person':
			// only partners and consultants have a profile page
			$roles = array( 'partners' => 'Partner', 'consultants' => 'Consultant' );
			$group = skrine_meta( $post->ID, 'group' );
			if ( ! isset( $roles[ $group ] ) ) {
				return null;
			}
			$n = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
			return array( $n . ', ' . $n . ' Skrine, ' . $n . ' lawyer', $n . ' | Skrine', '' );   // was: $n . ' | ' . $roles[ $group ] . ' | Skrine'

		case 'skrine_alert':
			// the alert's practice areas, as topics ("employment law Malaysia"); none chosen: leave it to the writer
			$keys = preg_split( '/\r?\n/', (string) skrine_meta( $post->ID, 'areas' ) );
			$kw   = array();
			foreach ( array_filter( array_map( 'trim', $keys ) ) as $k ) {
				$t = skrine_seo_topic( $k );
				if ( $t && ! in_array( $t, $kw, true ) ) {
					$kw[] = $t;
				}
			}
			return $kw ? array( implode( ', ', array_slice( $kw, 0, 5 ) ), '', '' ) : null;

		case 'skrine_job':
			$t = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
			return array( $t . ' job Kuala Lumpur, law firm jobs Malaysia', '', '' );
	}
	return null;
}

/* fill one post's Rank Math boxes; $replace = also overwrite what is already there. Returns how many boxes changed. */
function skrine_seo_fill_post( $post, $replace = false ) {
	$plan = skrine_seo_plan_for( $post );
	if ( ! $plan ) {
		return 0;
	}
	$n = 0;
	foreach ( array( 'rank_math_focus_keyword' => $plan[0], 'rank_math_title' => $plan[1], 'rank_math_description' => $plan[2] ) as $key => $value ) {
		if ( '' === (string) $value ) {
			continue;
		}
		$now = (string) get_post_meta( $post->ID, $key, true );
		if ( ( '' === $now || $replace ) && $now !== $value ) {
			update_post_meta( $post->ID, $key, wp_slash( $value ) );
			$n++;
			if ( 'rank_math_focus_keyword' === $key ) {
				skrine_seo_used( trim( strtok( $value, ',' ) ), $post->ID ); // (no other post picks it after this)
			}
		}
	}
	return $n;
}

function skrine_seo_types() {
	// return array( 'page', 'skrine_practice', 'skrine_sector', 'skrine_person', 'skrine_alert', 'skrine_job' );
	return array( 'page', 'skrine_practice', 'skrine_sector', 'skrine_person', 'skrine_alert', 'skrine_job', 'skrine_news' );
}

function skrine_seo_fill_all( $replace = false ) {
	$n = 0;
	// foreach ( skrine_seo_types() as $type ) {
	// (alerts and news, over a thousand: their empty boxes are filled 150 at a time on the next wp-admin pages)
	update_option( 'skrine_seo_plan_ver', min( 2, (int) get_option( 'skrine_seo_plan_ver' ) ) );
	delete_option( 'skrine_seo_v3_done' );
	foreach ( array_diff( skrine_seo_types(), array( 'skrine_alert', 'skrine_news' ) ) as $type ) {
		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) ) as $p ) {
			$n += skrine_seo_fill_post( $p, $replace );
		}
	}
	return $n;
}

/* ---------- when it runs ---------- */

// at the end of Skrine → Import: see skrine_import_run() in inc/importer.php

// once (2.8.5): the main keyword first, and descriptions with it; boxes still as the first plan filled them are
// updated, ones typed by hand are kept
add_action( 'admin_init', function () {
	if ( (int) get_option( 'skrine_seo_plan_ver' ) >= 2 ) {
		return;
	}
	// foreach ( skrine_seo_types() as $type ) {
	// (alerts and news: the 2.9.1 step below, in batches)
	foreach ( array_diff( skrine_seo_types(), array( 'skrine_alert', 'skrine_news' ) ) as $type ) {
		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) ) as $p ) {
			$new = skrine_seo_plan_for( $p );
			$old = skrine_seo_plan_v1( $p );
			if ( ! $new ) {
				continue;
			}
			foreach ( array( 'rank_math_focus_keyword' => 0, 'rank_math_description' => 2 ) as $key => $i ) {
				$now = (string) get_post_meta( $p->ID, $key, true );
				if ( '' !== $new[ $i ] && ( '' === $now || ( $old && $now === $old[ $i ] ) ) && $now !== $new[ $i ] ) {
					update_post_meta( $p->ID, $key, wp_slash( $new[ $i ] ) );
				}
			}
		}
	}
	update_option( 'skrine_seo_plan_ver', 2 );
}, 20 );

// once: the long titles filled in earlier become the short ones (a title typed by hand is kept)
add_action( 'admin_init', function () {
	if ( get_option( 'skrine_seo_short_titles' ) ) {
		return;
	}
	$old = array_flip( skrine_seo_legacy_titles() );
	foreach ( skrine_seo_types() as $type ) {
		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) ) as $p ) {
			$now = (string) get_post_meta( $p->ID, 'rank_math_title', true );
			if ( '' === $now || ! ( isset( $old[ $now ] ) || preg_match( '/ (Lawyers in Malaysia|\| Partner|\| Consultant) \| Skrine$/u', $now ) ) ) {
				continue;
			}
			$plan = skrine_seo_plan_for( $p );
			if ( $plan && '' !== $plan[1] ) {
				update_post_meta( $p->ID, 'rank_math_title', wp_slash( $plan[1] ) );
			}
		}
	}
	update_option( 'skrine_seo_short_titles', 1 );
} );

// once (2.9.1): alerts and news get a main keyword from their own words. An alert whose keywords are still its
// practice areas (as filled in before) gets the new ones; keywords and descriptions typed by hand are kept.
add_action( 'admin_init', function () {
	if ( (int) get_option( 'skrine_seo_plan_ver' ) >= 3 ) {
		return;
	}
	skrine_seo_items_batch( 150 );
}, 21 );

/* one batch of the alerts and news run: true when all are done (also used by Skrine → SEO keywords' button) */
function skrine_seo_items_batch( $size = 150 ) {
	// 150 at a time (with the older alerts there are over a thousand): the rest on the next wp-admin page
	$ids  = get_posts( array( 'post_type' => array( 'skrine_alert', 'skrine_news' ), 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true ) );
	$from = (int) get_option( 'skrine_seo_v3_done', 0 );
	$next = array_slice( $ids, $from, $size );
	$posts = $next ? get_posts( array( 'post_type' => array( 'skrine_alert', 'skrine_news' ), 'post__in' => $next, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true ) ) : array();
	foreach ( $posts as $p ) {
		$old = skrine_seo_plan_v1( $p );
		$now = (string) get_post_meta( $p->ID, 'rank_math_focus_keyword', true );
		if ( '' !== $now && ! ( $old && $now === $old[0] ) ) {
			continue; // typed by hand
		}
		$new = skrine_seo_plan_for( $p );
		if ( ! $new ) {
			continue;
		}
		if ( '' !== $new[0] && $now !== $new[0] ) {
			update_post_meta( $p->ID, 'rank_math_focus_keyword', wp_slash( $new[0] ) );
			skrine_seo_used( trim( strtok( $new[0], ',' ) ), $p->ID );
		}
		if ( '' !== $new[2] && '' === (string) get_post_meta( $p->ID, 'rank_math_description', true ) ) {
			update_post_meta( $p->ID, 'rank_math_description', wp_slash( $new[2] ) );
		}
	}
	if ( $from + $size < count( $ids ) ) {
		update_option( 'skrine_seo_v3_done', $from + $size, false );
		return false;
	}
	delete_option( 'skrine_seo_v3_done' );
	update_option( 'skrine_seo_plan_ver', 3 );
	return true;
}

/* alerts and news: [ published, with a main keyword ] */
function skrine_seo_items_status() {
	global $wpdb;
	$total = 0;
	foreach ( array( 'skrine_alert', 'skrine_news' ) as $t ) {
		$total += (int) wp_count_posts( $t )->publish;
	}
	$with = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'rank_math_focus_keyword' AND m.meta_value <> '' WHERE p.post_status = 'publish' AND p.post_type IN ('skrine_alert','skrine_news')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return array( $total, $with );
}

// Skrine → SEO keywords: "Fill alerts and news now" (all of them, 150 at a time, for up to about 20 seconds)
add_action( 'admin_post_skrine_seo_items', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'skrine_seo_items' );
	if ( (int) get_option( 'skrine_seo_plan_ver' ) >= 3 ) {
		update_option( 'skrine_seo_plan_ver', 2 ); // run again: fills the boxes still empty
		delete_option( 'skrine_seo_v3_done' );
	}
	$start = microtime( true );
	do {
		$done = skrine_seo_items_batch( 150 );
	} while ( ! $done && microtime( true ) - $start < 20 );
	wp_safe_redirect( add_query_arg( array( 'page' => 'skrine-seo', 'items' => $done ? 'done' : 'more' ), admin_url( 'admin.php' ) ) );
	exit;
} );

// a new or edited practice area, sector, profile, alert or job: fill its empty boxes
// (after Rank Math has saved its own box, so anything typed there wins)
add_action( 'wp_after_insert_post', function ( $id, $post ) {
	if ( 'publish' !== $post->post_status || wp_is_post_revision( $id ) || ! in_array( $post->post_type, skrine_seo_types(), true ) ) {
		return;
	}
	skrine_seo_fill_post( $post, false );
}, 20, 2 );

/* ---------- Rank Math's score: the page's real text (admin/rankmath-content.js) ---------- */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! defined( 'RANK_MATH_VERSION' ) || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$post = get_post();
	// the pages drawn by the theme (not alerts, news or profiles: their text is in the editor)
	if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'page', 'skrine_practice', 'skrine_sector' ), true ) ) {
		return;
	}
	wp_enqueue_script( 'skrine-rankmath-content', get_template_directory_uri() . '/admin/rankmath-content.js', array( 'wp-hooks' ), SKRINE_VERSION, true );
	wp_localize_script( 'skrine-rankmath-content', 'SKRINE_RM', array( 'url' => get_permalink( $post ) ) );
} );

/* ---------- the disputes pages (practice-area-v2.html?disputes=…) ---------- */
function skrine_seo_disputes() {
	static $done = false, $found = null;
	if ( $done ) {
		return $found;
	}
	$done = true;
	if ( is_admin() || 'practice-area-v2' !== skrine_template_slug() || empty( $_GET['disputes'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	$want = sanitize_title( wp_unslash( $_GET['disputes'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	foreach ( get_posts( array( 'post_type' => 'skrine_practice', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) ) as $p ) {
		$kind  = skrine_meta( $p->ID, 'kind' ) ?: 'practice';
		$title = html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' );
		if ( 'dispute-area' === $kind && $p->post_name === $want ) {
			// a disputes-only area (e.g. Civil Disputes): its own Rank Math box, else the plan
			$plan  = skrine_seo_plan_for( $p );
			$intro = skrine_lines( skrine_meta( $p->ID, 'intro' ) );
			$t     = get_post_meta( $p->ID, 'rank_math_title', true ) ?: $plan[1];
			$d     = get_post_meta( $p->ID, 'rank_math_description', true ) ?: ( $intro ? $intro[0] : '' );
			return $found = array( $t, $d );
		}
		if ( 'practice' === $kind && skrine_meta( $p->ID, 'has_disputes' ) && sanitize_title( skrine_meta( $p->ID, 'd_slug' ) ?: $p->post_name . '-disputes' ) === $want ) {
			$dt    = skrine_meta( $p->ID, 'd_title' ) ?: $title . ' Disputes';
			$intro = skrine_lines( skrine_meta( $p->ID, 'd_intro' ) );
			return $found = array( skrine_seo_auto_title( $dt, 'in Malaysia' ), $intro ? $intro[0] : 'Skrine\'s ' . $dt . ' lawyers in Malaysia.' );
		}
	}
	return null;
}
add_filter( 'pre_get_document_title', function ( $title ) {
	$d = skrine_seo_disputes();
	return $d ? $d[0] : $title;
}, 20 );
add_filter( 'rank_math/frontend/title', function ( $title ) {
	$d = skrine_seo_disputes();
	return $d ? $d[0] : $title;
}, 20 );
add_filter( 'rank_math/frontend/description', function ( $desc ) {
	$d = skrine_seo_disputes();
	return $d ? skrine_seo_trim( $d[1] ) : $desc;
}, 20 );
add_filter( 'rank_math/opengraph/facebook/og_title', function ( $title ) {
	$d = skrine_seo_disputes();
	return $d ? $d[0] : $title;
}, 20 );

/* ---------- Skrine → SEO keywords ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'skrine', 'SEO keywords', 'SEO keywords', 'manage_options', 'skrine-seo', 'skrine_seo_page' );
}, 20 );

add_action( 'admin_post_skrine_seo_fill', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'skrine_seo_fill' );
	$n = skrine_seo_fill_all( ! empty( $_POST['replace'] ) );
	wp_safe_redirect( add_query_arg( array( 'page' => 'skrine-seo', 'filled' => $n ), admin_url( 'admin.php' ) ) );
	exit;
} );

function skrine_seo_page() {
	$rows = array();
	foreach ( array( 'page', 'skrine_practice', 'skrine_sector' ) as $type ) {
		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) ) as $p ) {
			$plan = skrine_seo_plan_for( $p );
			if ( $plan ) {
				$rows[] = array( $p, $plan );
			}
		}
	}
	$labels = array( 'page' => 'Page', 'skrine_practice' => 'Practice area', 'skrine_sector' => 'Sector' );
	?>
	<div class="wrap">
		<h1>SEO keywords</h1>
		<?php if ( isset( $_GET['filled'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success inline"><p><?php echo (int) $_GET['filled']; // phpcs:ignore WordPress.Security.NonceVerification ?> Rank Math boxes filled.</p></div>
		<?php endif; ?>
		<?php if ( ! defined( 'RANK_MATH_VERSION' ) ) : ?>
			<div class="notice notice-warning inline"><p>Rank Math is not active. The keywords can still be filled in; Rank Math shows them once it is installed.</p></div>
		<?php endif; ?>
		<p>The keyword plan below goes into each page's <strong>Rank Math</strong> box (Focus Keyword, Title, Description). It is filled in automatically after the import, and whenever a practice area, sector, partner or consultant profile, alert or job is published. <strong>Boxes you have typed in are kept.</strong></p>
		<?php /* <p>Alerts and news stories are not listed here: each gets a main keyword taken from its own title, filled in 150 at a time as wp-admin pages are opened.</p> */ ?>
		<?php list( $it_total, $it_with ) = skrine_seo_items_status(); $it_from = (int) get_option( 'skrine_seo_v3_done', 0 ); ?>
		<h2>Alerts and news</h2>
		<?php if ( isset( $_GET['items'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-<?php echo 'done' === $_GET['items'] ? 'success' : 'warning'; // phpcs:ignore WordPress.Security.NonceVerification ?> inline"><p><?php echo 'done' === $_GET['items'] ? 'All alerts and news stories done.' : 'Not finished in one go: press the button again to go on.'; // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
		<?php endif; ?>
		<p>Each alert and news story gets a main keyword taken from its own title (and its first paragraph as description), filled in 150 at a time as wp-admin pages are opened, or all at once with the button.
			Keywords typed by hand are kept. A few have none: Chinese titles, and titles with no phrase that is also in the text; they keep their practice areas.</p>
		<p><strong><?php echo (int) $it_with; ?> of <?php echo (int) $it_total; ?></strong> alerts and news stories have a main keyword.
			<?php echo (int) get_option( 'skrine_seo_plan_ver' ) >= 3 ? 'The automatic run has finished.' : 'The automatic run is going (' . (int) $it_from . ' done so far).'; ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="skrine_seo_items">
			<?php wp_nonce_field( 'skrine_seo_items' ); ?>
			<p><button class="button">Fill alerts and news now</button></p>
		</form>
		<h2>Pages, practice areas and sectors</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="skrine_seo_fill">
			<?php wp_nonce_field( 'skrine_seo_fill' ); ?>
			<p><label><input type="checkbox" name="replace" value="1"> Also replace boxes that were already filled in (puts the plan back)</label></p>
			<p><button class="button button-primary">Fill the Rank Math boxes</button></p>
		</form>
		<table class="widefat striped" style="margin-top:1em">
			<thead><tr><th>Type</th><th>Page</th><th>Focus keywords (first = main)</th><th>SEO title</th><th>In Rank Math now</th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $r ) : list( $p, $plan ) = $r; $now = get_post_meta( $p->ID, 'rank_math_focus_keyword', true ); ?>
				<tr>
					<td><?php echo esc_html( $labels[ $p->post_type ] ); ?></td>
					<td><a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) ); ?></a></td>
					<td><?php echo esc_html( $plan[0] ); ?></td>
					<td><?php echo esc_html( $plan[1] ); ?></td>
					<td><?php echo '' === (string) $now ? '<em>empty</em>' : ( $now === $plan[0] ? 'as planned' : 'edited: ' . esc_html( $now ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
