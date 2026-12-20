<?php
/**
 * Alerts, Publications, News, Upcoming Events and Deals: what editors add in wp-admin.
 * Fields are stored as post meta "_sk_<key>".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function skrine_content_types() {
	return array(
		'skrine_alert'       => array(
			// 'plural'   => 'Alerts',
			// 'singular' => 'Alert',
			'plural'   => 'Legal Updates',   // 2.41.18: Alerts are called Legal Updates everywhere
			'singular' => 'Legal Update',
			'icon'     => 'dashicons-megaphone',
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'notes'    => array(
				'editor'    => 'The full alert. Leave empty to list the alert without a full page.',
				'excerpt'   => 'Short summary shown on the Alerts page.',
				'thumbnail' => 'Optional. Without one, a photo is picked from the topic.',
			),
		),
		'skrine_publication' => array(
			'plural'   => 'Publications',
			'singular' => 'Publication',
			'icon'     => 'dashicons-book',
			// 'supports' => array( 'title', 'excerpt', 'thumbnail', 'revisions' ),
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'notes'    => array(
				'title'     => 'The publication\'s title.',
				'editor'    => 'The write-up, shown in full in the publication\'s pop-up on the Publications page (it scrolls when long). There is no separate page.',
				'excerpt'   => 'Optional short summary for the "latest publication" at the top of the page. Leave empty to use the start of the write-up.',
				'thumbnail' => 'The cover.',
			),
		),
		'skrine_news'        => array(
			'plural'   => 'News',
			'singular' => 'News Story',
			'icon'     => 'dashicons-format-image',
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'notes'    => array(
				'title'     => 'The story\'s title. The date is the "Published on" date in the Publish box (click Edit beside it to change it); News & Events always lists the newest first.',
				'editor'    => 'The write-up. For a section heading with the short red line above it (as before a Chinese version of the story), choose "Heading 2" in the Paragraph menu. Leave the write-up empty to list the story without a page of its own.',
				'excerpt'   => 'Optional summary for the News & Events cards. Leave empty to use the start of the write-up.',
				'thumbnail' => 'The main image: at the top of the story and on the News & Events cards. Landscape at least 1600 × 900 px (portrait at least 1200 px tall), JPG under 500 KB. It is shown whole (never cut) at the top and on the cards; set "Photo position" below for the cropped "More news" cards.',
			),
		),
		'skrine_event'       => array(
			'plural'   => 'Upcoming Events',
			'singular' => 'Event',
			'icon'     => 'dashicons-calendar-alt',
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'notes'    => array(
				'title'     => 'The event\'s name. Each event has its own page (event.html), linked from News & Events → Upcoming and the home page. After its last day it leaves the site by itself.',
				'editor'    => 'About the event: what it covers and who it is for. Optional; without it the summary (Excerpt) is shown. "Section heading (red line)" in the Paragraph menu adds a heading.',
				'excerpt'   => 'One or two sentences: under the title on the event\'s page and on News & Events → Upcoming and the home page.',
				'thumbnail' => 'Optional photo or event banner, shown whole under the heading. Landscape at least 1600 × 900 px, JPG under 500 KB. Leave it empty for no photo.',
			),
		),
		// the talks on Professional Development and the other Life at Skrine stories (inc/life.php)
		'skrine_life'        => array(
			'plural'   => 'Life at Skrine',
			'singular' => 'Story',
			'icon'     => 'dashicons-welcome-learn-more',
			'supports' => array( 'title', 'editor', 'thumbnail', 'revisions' ),
			'notes'    => array(
				'title'     => 'The talk\'s or story\'s title. The date is the "Published on" date in the Publish box (click Edit beside it to change it). Its page lists the newest first; the newest is featured at the top unless another story is ticked "Featured".',
				// 'editor'    => 'The write-up, on the story\'s own page (life-story.html). "Heading 2" in the Paragraph menu gives a section heading.',
				'editor'    => 'The write-up, on the story\'s own page (life-story.html). "Heading 2" in the Paragraph menu gives a section heading. Talks (Professional Development) have no page of their own: only the title, date and image show, so a talk\'s write-up is for your records.',
				'thumbnail' => 'The featured image: on the story\'s card and at the top of its page (shown whole there). Landscape, at least 1200 × 630 px (talk posters: 1200 × 627), JPG under 500 KB. Set "Photo position" below for the cards.',
			),
		),
		'skrine_person'      => array(
			'plural'   => 'People',
			'singular' => 'Person',
			'icon'     => 'dashicons-groups',
			'supports' => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'revisions' ),
			'notes'    => array(
				'title'     => 'Full name, as it should appear on the site.',
				'editor'    => 'Profile overview (partners and consultants). One paragraph per block.',
				'thumbnail' => 'Portrait photo. Partners and consultants show photos; other lawyers show initials.',
				'order'     => 'Position on the People page within their group (lower comes first).',
			),
		),
		'skrine_deal'        => array(
			'plural'   => 'Deals',
			'singular' => 'Deal',
			'icon'     => 'dashicons-portfolio',
			'supports' => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
			'notes'    => array(
				'title'     => 'The headline on the card, e.g. "Skrine leads Denmark\'s tax authority in civil suits to recover approximately RM1 billion".',
				'excerpt'   => 'The summary paragraph under the headline.',
				'thumbnail' => 'Background photo behind the card. At least 1600 × 1000 px, landscape, JPG under 400 KB. A dark overlay is added so the white text stays readable.',
				'order'     => 'Position in the list (lower comes first). The first deal is shown when the page opens.',
			),
		),
		'skrine_job'         => array(
			'plural'   => 'Jobs',
			'singular' => 'Job Opening',
			'icon'     => 'dashicons-id-alt',
			'supports' => array( 'title', 'page-attributes', 'revisions' ),
			'notes'    => array(
				'title' => 'The role, as shown on its own page, e.g. "Associate – Tax Practice Group".',
				'order' => 'Position in the Careers list (lower comes first).',
			),
		),
		'skrine_archive'     => array(
			'plural'   => 'Archive',
			'singular' => 'Archive Item',
			'icon'     => 'dashicons-archive',
			'supports' => array( 'title', 'editor', 'revisions' ),
			'notes'    => array(
				'title'  => 'The article\'s title. Put it in a Section (right) to list it on that section\'s page; or give it a Type instead to list it in the Archive\'s main list. To remove it from the Archive for good: Move to Trash, then Delete Permanently.',
				'editor' => 'The article\'s text, shown on its own page with an "Archived" note. The date (Publish box) is its publication date.',
			),
		),
		// 2.28.0: the Awards page (inc/awards.php): each honour's write-up, in a directory chosen on the right
		'skrine_award'       => array(
			'plural'   => 'Awards',
			'singular' => 'Honour',
			'icon'     => 'dashicons-awards',
			'supports' => array( 'title', 'editor', 'revisions' ),
			'notes'    => array(
				'title'  => 'The honour\'s title, e.g. "2027" for a year\'s rankings (shown as "Rankings 2027"), or "2026 - IFLR1000 Asia-Pacific Awards". Tick its directory under "Directories" on the right. The date under the title is the "Published on" date in the Publish box (click Edit beside it to change it).',
				'editor' => 'The write-up, on the honour\'s own page. Add pictures (e.g. the rankings graphic) with Add Media; lawyers\' names can link to their profiles.',
			),
		),
		'skrine_sector'      => array(
			'plural'   => 'Sectors',
			'singular' => 'Sector',
			'icon'     => 'dashicons-building',
			'supports' => array( 'title', 'page-attributes', 'revisions' ),
			'notes'    => array(
				'title' => 'The sector\'s name, as on the Sectors page and its own page. A new sector is added to the Sectors page automatically.',
				'order' => 'Not used: sectors are listed A–Z.',
			),
		),
		'skrine_practice'    => array(
			'plural'   => 'Practice Areas',
			'singular' => 'Practice Area',
			'icon'     => 'dashicons-portfolio',
			'supports' => array( 'title', 'page-attributes', 'revisions' ),
			'notes'    => array(
				'title' => 'The practice area\'s name, as on its tile and page. A new practice area gets its tile on the Practice Areas page automatically.',
				'order' => 'Not used: the tiles are in A–Z order.',
			),
		),
	);
}

/* field types: text, textarea, html (footnotes), lines (one per line), people (tag Skrine people; stored one name per line),
   sections ("## Heading" then one item per line), quotes (quote, then "— Source"; blank line between),
   date, url, file (media URL), gallery, select, checkbox.
   Optional 5th entry: the person roles a field applies to (People only). */
function skrine_person_roles() {
	return array( 'partners' => 'Partner', 'consultants' => 'Consultant', 'seniorAssociates' => 'Senior Associate', 'associates' => 'Associate' );
}

function skrine_fields( $type ) {
	$profile = array( 'partners', 'consultants' );
	$f       = array(
		'skrine_person'      => array(
			'group'        => array( 'Role', 'select', '', skrine_person_roles() ),
			'division'     => array( 'Division', 'text', 'Shown under the name on the People page, e.g. "Corporate" or "Dispute Resolution".', null, $profile ),
			'areas'        => array( 'Practice areas (search and filters)', 'lines', 'One per line. Used by the People page search and filters.', null, array( 'partners', 'consultants', 'seniorAssociates', 'associates' ) ),
			'email'        => array( 'Email', 'text', '', null, $profile ),
			'phone'        => array( 'Phone', 'text', 'e.g. +603 2081 3999 ext 906', null, $profile ),
			'key_areas'    => array( 'Key practice areas', 'lines', 'One per line. Shown on the profile (and on the senior associate details card).', null, array( 'partners', 'consultants', 'seniorAssociates' ) ),
			'quals'        => array( 'Qualifications', 'lines', 'One per line.', null, array( 'seniorAssociates' ) ),
			'affiliations' => array( 'Professional affiliations', 'lines', 'One per line.', null, array( 'seniorAssociates' ) ),
			// 'experience'   => array( 'Experience', 'sections', 'Start each practice area with "## " (e.g. "## Mergers & Acquisitions"), then one matter per line.', null, $profile ),
			'experience'   => array( 'Experience', 'sections', 'Start each practice area with "## " (e.g. "## Mergers & Acquisitions"), then one matter per line. To group matters under a heading inside a practice area, put "### " and the heading on its own line above them (e.g. "### Compliance"); add, rename or remove these headings at any time. For a sub-point under a matter, start its line with "-- " right under that matter.', null, $profile ),
			'credentials'  => array( 'Credentials', 'sections', 'e.g. "## Qualifications" then one per line, "## Professional Affiliations" then one per line. For a sub-point under an item, start its line with "-- " right under that item.', null, $profile ),
			// 2.41.21: "Panel memberships" under the write-up, its own list (it used to be picked out of the Credentials lines that mention a "panel")
			'panels_on'    => array( 'Panel memberships', 'checkbox', 'Show "Panel memberships" on this profile (under the write-up)', null, $profile ),
			'panels'       => array( 'Panel memberships: list', 'rows', 'One row per panel. Rows with the same "Kind of panel" are grouped together, in this order. Press "Add" for a new one; open a row to change it.', array(
				'org'  => array( 'Institution', 'text', null, 'The full name, e.g. Asian International Arbitration Centre.' ),
				'role' => array( 'Kind of panel', 'text', null, 'e.g. Panel Arbitrator, Panel Adjudicator, Panel Mediator, Panel Member.' ),
				'abbr' => array( 'Short form (optional)', 'text', null, 'Shown in red on the right, e.g. AIAC.' ),
				'note' => array( 'Note (optional)', 'text', null, 'A small line under the name, e.g. 1990–1996 or Current.' ),
			), $profile ),
			'talks'        => array( 'Publications and talks', 'sections', 'Optional headings with "## ", then one item per line.', null, $profile ),
			// 2.40.6: switch the Publications section off for one profile
			'pubs_hide'    => array( 'Publications & Talks: hide', 'checkbox', 'Leave the Publications & Talks section off this profile (the list above is kept, just not shown).', null, $profile ),
			'rankings'     => array( 'Rankings and recognition', 'lines', 'One per line.', null, $profile ),
			'quotes'       => array( 'Client quotes', 'quotes', 'The quote, then the source on its own line starting with "—" (e.g. "— Chambers Asia-Pacific 2026"). Leave a blank line between quotes.', null, $profile ),
			'pdf'          => array( 'Profile PDF ("Download profile")', 'file', 'Upload the profile as a PDF to the Media Library, then choose it here. Without one, the "Download profile" button is not shown.', null, $profile ),
			'insights_add' => array( 'Insights: also show', 'lines', '"Insights from …" lists the talks, speaking events and SkrineCast episodes (News & Events) that name this person, automatically. One per line: the exact title of a story to add.', null, $profile ),
			'insights_hide' => array( 'Insights: hide', 'lines', 'One per line: the exact title of a story to leave out.', null, $profile ),
			'related_add'  => array( 'Related profiles: always show', 'people', 'Shown first under "Related profiles"; the rest are picked automatically (shared practice areas, then the same division). Only partners and consultants have profiles.', null, $profile ),
			'related_hide' => array( 'Related profiles: never show', 'people', '', null, $profile ),
		),
		'skrine_alert'       => array(
			'label'     => array( 'Label', 'select', '', array( '' => '(none)', 'Transaction News' => 'Transaction News', 'Employment Law Update' => 'Employment Law Update' ) ),
			// 'practice'  => array( 'Short practice label', 'text', 'Shown on the home page cards, e.g. "Tax" or "Corporate".' ),
			// 'areas'     => array( 'Practice area(s)', 'choices', 'Tick the practice area(s) this alert belongs to. They show under the title, each linking to its page, and the alert is listed in their Insights.', skrine_area_choices() ),
			// 'areas'     => array( 'Practice area(s)', 'picks', 'Choose from the list; choose again to add more. They show under the title in this order, each linking to its page, and the alert is listed in their Insights.', skrine_area_choices(), null, null, array( 'area' => 'Practice areas', 'disputes' => 'Disputes pages', 'sector' => 'Sectors' ) ),
			// 2.41.16: not "Dispute Resolution" itself: an update is tagged with the disputes page it is about (e.g. Civil Disputes)
			'areas'     => array( 'Practice area(s)', 'picks', 'Choose from the list; choose again to add more. They show under the title in this order, each linking to its page, and the update is listed in their Insights. For a court case, choose the disputes page it is about (e.g. Civil Disputes, Intellectual Property Disputes).', array_diff_key( skrine_area_choices(), array( 'area:dispute-resolution' => 1 ) ), null, null, array( 'area' => 'Practice areas', 'disputes' => 'Disputes pages', 'sector' => 'Sectors' ) ),
			// 'practice'  => array( 'Short practice label', 'text', 'Optional. Shown on the home page cards, e.g. "Tax" or "Corporate".' ),
			// (2.18.0: filled in by itself from the first practice area when left empty, inc/data.php)
			'practice'  => array( 'Short practice label', 'text', 'Optional: leave it empty and the first practice area above is used. Only needed for a shorter name, e.g. "Tax" or "Corporate".' ),
			'authors'   => array( 'Authors', 'people', 'Someone who later leaves Skrine (is removed from People) stops being shown as an author by itself; the note at the end of every alert points readers to skrine@skrine.com.' ),
			// 'notes'     => array( 'Footnotes', 'html', 'One footnote per line, in order (1, 2, 3…). Link to them in the text with <sup><a href="#note-1" id="ref-1">1</a></sup>.' ),
			// (2.18.0: the "Footnote" button in the text editor adds them, admin/alert-footnotes.js)
			'notes'     => array( 'Footnotes', 'html', 'To add one: put the cursor in the text where its number goes and press the "Footnote" button in the editor\'s toolbar. Its text lands here, one footnote per line, numbered 1, 2, 3… in the order they appear. You can change a footnote\'s words here; to remove one, delete its number in the text, then press "Fix footnote numbers".' ),
			// (2.22.0: PDFs to download, listed under the alert's text as "Related documents")
			'docs'      => array( 'Related documents (PDF)', 'rows', 'Optional. Each one is listed under the alert\'s text as "Related documents", opening in a new tab. Press "Add", then "Choose from Media Library" to upload the PDF (or pick one already there); its name fills in by itself and can be shortened, e.g. "Employment Insurance System (Amendment) Bill 2026". To link a PDF inside a sentence instead, use the "Add Media" button above the text.', array(
				'title' => array( 'Name shown', 'text', null, 'What readers see, e.g. "Practice Note 1/2026".' ),
				'url'   => array( 'File', 'file', null, '' ),
			) ),
			'image_focus' => array( 'Photo position', 'focus', 'Click the part of the photo that must stay in view; the previews show how it sits on the Alerts page. Set the photo itself under "Featured image" (on the right): at least 1600 px wide, JPG under 400 KB. The cards are taller than wide, so keep the subject away from the edges. Without one, a photo is picked from the topic.' ),
			'archived'    => array( 'Archive', 'checkbox', 'Move to the Archive: no longer on the Alerts page (or elsewhere on the site), kept in the Archive\'s list; its page still opens' ),
		),
		'skrine_publication' => array(
			// 'publisher' => array( 'Publisher', 'text', 'e.g. Lexology, Chambers and Partners.' ),
			// 'authors'   => array( 'Authors', 'people', '' ),
			// 'pdf'       => array( 'PDF or link', 'file', 'Upload a PDF to the Media Library or paste a link.' ),
			'publisher' => array( 'Publisher', 'suggest', 'Type it, or pick one used before. A new publisher is added to the Publications page\'s publisher filter by itself.' ),
			'authors'   => array( 'Contributors', 'people', '' ),
			'has_full'  => array( 'Full publication', 'checkbox', 'There is a link or the original PDF (shows "Read the full publication"; without it the pop-up says "The full text is available from the publisher.")' ),
			'pdf'       => array( 'PDF or link', 'file', 'Upload the PDF to the Media Library and choose it, or paste the link to the publication.' ),
			'archived'  => array( 'Archive', 'checkbox', 'Move to the Archive: no longer on the Publications page (or elsewhere on the site), kept in the Archive\'s list' ),
		),
		'skrine_news'        => array(
			'people'      => array( 'Featuring', 'people', '' ),
			'image_focus' => array( 'Photo position', 'focus', 'Click the part of the main image that must stay in view. It is shown whole at the top of the story and on the News & Events cards; the previews show where it is cropped (the "More news" cards under other stories). For a portrait photo, click the faces. Set the photo itself under "Featured image" (on the right).' ),
			'gallery'     => array( 'Photo gallery', 'gallery', 'Shown under the write-up, with a full-screen viewer. Recommended: 4 to 12 photos (up to 20 is fine; most stories have 1 to 6). Each at least 1600 px on the long side (2000 px is ideal), JPG under 500 KB; portrait and landscape can be mixed. Leave out near-duplicates and blurred shots. Drag to change the order; the main image needn\'t be repeated here.' ),
			'archived'    => array( 'Archive', 'checkbox', 'Move to the Archive: no longer on News & Events (or elsewhere on the site), kept in the Archive\'s list; its page still opens, marked "Archived"' ),
		),
		'skrine_event'       => array(
			'date'           => array( 'Date', 'date', 'The (first) day of the event.' ),
			'end_date'       => array( 'End date', 'date', 'Only for events longer than a day.' ),
			// 'time'           => array( 'Time', 'text', 'e.g. "9:00 am – 12:30 pm" (Malaysia time). Written like this, "Add to calendar" puts the right hours in visitors\' calendars.' ),
			// (2.18.0: chosen with a start and an end time, admin/event-time.js; still saved as "9:00 am – 12:30 pm")
			'time'           => array( 'Time', 'text', 'Malaysia time. Choose when it starts and ends; "Add to calendar" puts these hours in visitors\' calendars.' ),
			'type'           => array( 'Type', 'suggest', 'The red tag, e.g. Seminar, Webinar, Conference, Breakfast briefing. Type it, or pick one used before.' ),
			'format'         => array( 'Format', 'select', '', array( '' => '(not shown)', 'In person' => 'In person', 'Online' => 'Online', 'Hybrid' => 'Hybrid (in person and online)' ) ),
			'location'       => array( 'Venue', 'text', 'e.g. "Skrine, Wisma UOA Damansara, Kuala Lumpur", or "Online".' ),
			'cpd'            => array( 'CPD', 'text', 'Optional, e.g. "CPD points apply" or "2 CPD points".' ),
			'takeaways'      => array( 'What you\'ll take away', 'lines', 'Optional. One point per line (three or four read best).' ),
			'people'         => array( 'Speakers', 'people', '' ),
			'register'       => array( 'Registration link', 'text', 'The registration form or page: a full address (https://…), or a page of this site such as contact.html. Leave empty when there is no registration.' ),
			'register_label' => array( 'Registration button', 'text', 'Optional. Leave empty for "Register your place"; e.g. "Join the webinar" or "Request an invitation".' ),
		),
		'skrine_deal'        => array(
			// 'sector'       => array( 'Sector tag', 'text', 'The tag at the top of the card, e.g. "Oil & Gas · Energy".' ),
			// (2.18.0: with suggestions from the deals before)
			'sector'       => array( 'Sector tag', 'suggest', 'The tag at the top of the card, e.g. "Oil & Gas · Energy". Type it, or pick one used before.' ),
			'date'         => array( 'Date', 'date', 'Shown at the top right of the card, e.g. 06 Nov 2026. Leave empty to show no date.' ),
			'value_label'  => array( 'Value label', 'text', 'The small line above the figure, e.g. "Deal value" or "Claim value". Leave empty for "Deal value".' ),
			'figure'       => array( 'Figure', 'text', 'The big number, e.g. "RM1", "6.5" or "US$2.325".' ),
			'unit'         => array( 'Figure unit', 'text', 'e.g. "bn", "m", "tcf", "jurisdictions".' ),
			'figure_label' => array( 'Figure caption', 'text', 'The line under the figure, e.g. "sought in civil recovery suits in Malaysia".' ),
			'practice'     => array( 'Practice area(s)', 'text', 'Under "Practice area" on the card. Several: separate with " · ", e.g. "Mergers & Acquisitions · Intellectual Property".' ),
			// 2.24.0: the pills at the top of the card, each linking to its page
			'areas'        => array( 'Practice areas and sectors (pills)', 'picks', 'Choose from the list; choose again to add more. They show as pills at the top of the card (practice areas in red, sectors in grey), each linking to its page. Leave empty to use the ones the design gives this deal, if any.', skrine_area_choices(), null, null, array( 'area' => 'Practice areas', 'disputes' => 'Disputes pages', 'sector' => 'Sectors' ) ),
			'team'         => array( 'Lawyers', 'people', 'The Skrine lawyers on the matter, in the order to show them.' ),
			'client'       => array( 'Client (list)', 'text', 'Short name in the list beside the card, e.g. "TotalEnergies" or "AME Elite × UEM Sunrise".' ),
			// 'list_sector'  => array( 'Sector (list)', 'text', 'Short label in the list, e.g. "Oil & Gas".' ),
			'list_sector'  => array( 'Sector (list)', 'suggest', 'Short label in the list, e.g. "Oil & Gas". Type it, or pick one used before.' ),
			'date_text'    => array( 'Date line (old)', 'text', 'Only used when "Date" above is empty (kept for deals entered before the date picker).' ),
		),
		'skrine_job'         => array(
			'group'       => array( 'Listed under', 'select', '', array( 'Lawyer' => 'Lawyer', 'Office Support' => 'Office Support', 'Pupil' => 'Pupil' ) ),
			'short_title' => array( 'Name in the Careers list', 'text', 'Optional shorter name for the "Open roles" list on the Careers page, e.g. "Paralegal (Dispute Resolution)". Leave empty to use the title.' ),
			'intro'       => array( 'Introduction', 'lines', 'Optional. One paragraph per line, shown under the title.' ),
			// the write-up, part by part: each part's name and its points (inc/job-tools.php draws the editor;
			// kept as "## Name" then one point per line, which inc/data.php reads)
			'sections'    => array( 'Role details', 'jobsections', 'Each part is a heading on the role page with its points under it. Rename a part by typing over its name; add, remove or move parts with the buttons. One point per line; start a line with "- " to make it a sub-point of the line above.' ),
			'location'    => array( 'Location', 'text', 'e.g. "Damansara Heights, Kuala Lumpur".' ),
			'apply_head'  => array( 'How to apply', 'heading', '' ),
			'apply_by'    => array( 'Candidates apply by', 'select', 'Online form: a three-step form on the role page (data protection consent, details and CV, review); each application is kept under Jobs → Applications and emailed with the CV attached. Email: the role page asks candidates to email their CV.', array(
				''      => 'Usual for its group (Lawyer roles: email; Pupil and Office Support: online form)',
				'form'  => 'Online form on the role page',
				'email' => 'Email to HR',
			) ),
			'apply_to'    => array( 'Applications go to', 'text', 'Email: the address candidates write to. Online form: where each application is emailed. Leave empty for the address in Skrine → Email & forms (hr@skrine.com). Several addresses for the form: separate with commas.' ),
			'closed'      => array( 'Applications', 'toggle', 'Closed: the role stays on the website, marked "Applications closed", and can\'t be applied for.', array( 'Open', 'Closed' ) ),
			'closed_note' => array( 'Message when closed', 'text', 'Optional. Shown on the role page while applications are closed. Leave empty for "Applications for this role are now closed."' ),
			// take a role down without deleting it (inc/data.php leaves it out of everything visitors see)
			'hidden'      => array( 'On the website', 'toggle', 'Hidden: not listed on the Careers page, and its page no longer opens. Nothing is deleted: switch it back to show it again.', array( 'Shown', 'Hidden' ) ),
		),
		// practice areas: inc/practices.php hands these to the design's script (same shape as js/practice-data-v2.js)
		'skrine_practice'    => skrine_practice_fields(),
		// the Archive's items: inc/archive.php
		'skrine_archive'     => skrine_archive_fields(),
		// sectors: inc/sectors.php
		'skrine_sector'      => skrine_sector_fields(),
		// 2.28.0: the Awards page's honours: inc/awards.php
		'skrine_award'       => skrine_award_fields(),
		// Life at Skrine stories (Professional Development talks …): inc/life.php
		'skrine_life'        => skrine_life_fields(),
	);
	return isset( $f[ $type ] ) ? $f[ $type ] : array();
}

function skrine_meta( $post_id, $key ) {
	return get_post_meta( $post_id, '_sk_' . $key, true );
}

function skrine_register_content_types() {
	foreach ( skrine_content_types() as $type => $c ) {
		register_post_type( $type, array(
			'labels'       => array(
				'name'          => $c['plural'],
				'singular_name' => $c['singular'],
				'add_new_item'  => 'Add ' . $c['singular'],
				'edit_item'     => 'Edit ' . $c['singular'],
				'new_item'      => 'New ' . $c['singular'],
				'view_item'     => 'View ' . $c['singular'],
				'search_items'  => 'Search ' . $c['plural'],
				'all_items'     => 'All ' . $c['plural'],
			),
			'public'       => true,
			'rewrite'      => false,
			'has_archive'  => false,
			'show_in_rest' => true,
			'menu_icon'    => $c['icon'],
			'supports'     => $c['supports'],
			'hierarchical' => false,
		) );
	}

	// topics have no pages of their own (they are filters on the listing pages), so they stay out of search and sitemaps
	register_taxonomy( 'skrine_topic', array( 'skrine_alert', 'skrine_publication' ), array(
		'labels'            => array( 'name' => 'Topics', 'singular_name' => 'Topic', 'add_new_item' => 'Add Topic' ),
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => false,
	) );
	// the tags on News & Events (Speaking Events, Awards & Rankings…): one per story, chosen in the story's "Tag" box
	register_taxonomy( 'skrine_news_cat', array( 'skrine_news' ), array(
		'labels'            => array( 'name' => 'Tags', 'singular_name' => 'Tag', 'add_new_item' => 'Add Tag', 'edit_item' => 'Edit Tag', 'search_items' => 'Search Tags', 'menu_name' => 'Tags', 'back_to_items' => '← Back to Tags' ),
		'meta_box_cb'       => 'skrine_news_tag_box',
		'description'       => 'The tags on News & Events. Each story has one; each tag with stories is a filter on the page.',
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => false,
	) );
}
add_action( 'init', 'skrine_register_content_types' );

/* ---------- "View" links go to the design pages ---------- */
add_filter( 'post_type_link', function ( $link, $post ) {
	switch ( $post->post_type ) {
		case 'skrine_alert':
			return trim( $post->post_content ) !== '' ? home_url( 'alert.html?a=' . rawurlencode( skrine_slugify( $post->post_title ) ) ) : home_url( 'alerts.html' );
		case 'skrine_news':
			return trim( $post->post_content ) !== '' ? home_url( 'news.html?n=' . rawurlencode( skrine_slugify( $post->post_title ) ) ) : home_url( 'news-events.html' );
		case 'skrine_publication':
			return home_url( 'publications.html' );
		case 'skrine_event':
			// its own page (event.html?e=…, js/event-page.js)
			return home_url( 'event.html?e=' . rawurlencode( skrine_slugify( $post->post_title ) ) );
		case 'skrine_life':
			// its own page (life-story.html?n=…, js/life-story.js)
			// 2.30.0: a talk has no page of its own; it is listed on Professional Development
			if ( 'development' === skrine_meta( $post->ID, 'section' ) ) {
				return home_url( 'professional-development.html#storiesHead' );
			}
			return home_url( 'life-story.html?n=' . rawurlencode( skrine_life_slug( $post ) ) );
		case 'skrine_deal':
			return home_url( '/#deals' );
		case 'skrine_job':
			return $post->post_name ? home_url( 'job.html?j=' . rawurlencode( $post->post_name ) ) : home_url( 'careers.html#join' );
		case 'skrine_sector':
			return $post->post_name ? home_url( 'sector-v2.html?sector=' . rawurlencode( $post->post_name ) ) : home_url( 'sectors-v2.html' );
		case 'skrine_archive':
			// its own page, in its section (or among the items outside the sections)
			$col = get_the_terms( $post->ID, 'skrine_collection' );
			$key = ( $col && ! is_wp_error( $col ) ) ? $col[0]->slug : '_items';
			return $post->post_name ? home_url( 'archive-article.html?c=' . rawurlencode( $key ) . '&a=' . rawurlencode( $post->post_name ) ) : home_url( 'archive.html' );
		case 'skrine_award':
			// 2.28.0: its own page, under its directory
			$dir = get_the_terms( $post->ID, 'skrine_award_dir' );
			return ( $post->post_name && $dir && ! is_wp_error( $dir ) ) ? home_url( 'award.html?d=' . rawurlencode( $dir[0]->slug ) . '&e=' . rawurlencode( $post->post_name ) ) : home_url( 'awards.html' );
		case 'skrine_practice':
			// an area of dispute is a disputes page
			if ( $post->post_name && 'dispute-area' === skrine_meta( $post->ID, 'kind' ) ) {
				return home_url( 'practice-area-v2.html?disputes=' . rawurlencode( $post->post_name ) );
			}
			return $post->post_name ? home_url( 'practice-area-v2.html?area=' . rawurlencode( $post->post_name ) ) : home_url( 'capabilities-v2.html' );
		case 'skrine_person':
			$role = skrine_meta( $post->ID, 'group' );
			return in_array( $role, array( 'partners', 'consultants' ), true )
				? home_url( 'profile.html?p=' . rawurlencode( skrine_person_slug( $post->post_title ) ) )
				: home_url( 'people.html?q=' . rawurlencode( $post->post_title ) );
	}
	return $link;
}, 10, 2 );

/* ---------- People, Jobs and Alerts use the classic edit screen ----------
 * Everything about a person (overview, role, contact details, experience, quotes) sits on
 * one page; the block editor would tuck the fields away in a panel under the text.
 * Alerts: Visual / HTML tabs, Import from Word and the live preview (inc/alert-tools.php). */
add_filter( 'use_block_editor_for_post_type', function ( $use, $type ) {
	// return in_array( $type, array( 'skrine_person', 'skrine_job', 'skrine_alert' ), true ) ? false : $use;
	// return in_array( $type, array( 'skrine_person', 'skrine_job', 'skrine_alert', 'skrine_practice', 'skrine_sector' ), true ) ? false : $use;
	// (publications too: the write-up, then its fields, on one page)
	// (news too: the write-up, its tag, photos and preview on one page, inc/news-tools.php)
	// return in_array( $type, array( 'skrine_person', 'skrine_job', 'skrine_alert', 'skrine_practice', 'skrine_sector', 'skrine_publication', 'skrine_news', 'skrine_event' ), true ) ? false : $use;
	// (archive items too: the text, then its details, on one page)
	// return in_array( $type, array( 'skrine_person', 'skrine_job', 'skrine_alert', 'skrine_practice', 'skrine_sector', 'skrine_publication', 'skrine_news', 'skrine_event', 'skrine_archive' ), true ) ? false : $use;
	// (Life at Skrine stories too: the write-up, then section, photo position and gallery, on one page)
	// return in_array( $type, array( 'skrine_person', 'skrine_job', 'skrine_alert', 'skrine_practice', 'skrine_sector', 'skrine_publication', 'skrine_news', 'skrine_event', 'skrine_archive', 'skrine_life' ), true ) ? false : $use;
	// (2.28.0: the Awards' honours too: the write-up, then its year, on one page)
	return in_array( $type, array( 'skrine_person', 'skrine_job', 'skrine_alert', 'skrine_practice', 'skrine_sector', 'skrine_publication', 'skrine_news', 'skrine_event', 'skrine_archive', 'skrine_life', 'skrine_award' ), true ) ? false : $use;
}, 10, 2 );

/* ---------- People: list columns, role filter, title placeholder ---------- */
add_filter( 'enter_title_here', function ( $text, $post ) {
	return $post->post_type === 'skrine_person' ? 'Full name' : $text;
}, 10, 2 );

add_filter( 'manage_skrine_person_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		$out[ $k ] = $v;
		if ( $k === 'title' ) {
			$out['skrine_photo'] = 'Photo';
			$out['skrine_role']  = 'Role';
			$out['skrine_order'] = 'Order';
		}
	}
	unset( $out['date'] );
	return $out;
} );
add_action( 'manage_skrine_person_posts_custom_column', function ( $col, $id ) {
	if ( $col === 'skrine_photo' ) {
		echo get_the_post_thumbnail( $id, array( 44, 44 ), array( 'style' => 'width:44px;height:44px;object-fit:cover;border-radius:50%' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( $col === 'skrine_role' ) {
		$roles = skrine_person_roles();
		$r     = skrine_meta( $id, 'group' );
		echo esc_html( isset( $roles[ $r ] ) ? $roles[ $r ] : '—' );
	} elseif ( $col === 'skrine_order' ) {
		echo (int) get_post_field( 'menu_order', $id );
	}
}, 10, 2 );
add_action( 'restrict_manage_posts', function ( $type ) {
	if ( $type !== 'skrine_person' ) {
		return;
	}
	$cur = isset( $_GET['skrine_role'] ) ? sanitize_key( $_GET['skrine_role'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<select name="skrine_role"><option value="">All roles</option>';
	foreach ( skrine_person_roles() as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, strtolower( $k ), false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select>';
} );
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || $q->get( 'post_type' ) !== 'skrine_person' ) {
		return;
	}
	if ( ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
	}
	$role = isset( $_GET['skrine_role'] ) ? sanitize_key( $_GET['skrine_role'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	foreach ( array_keys( skrine_person_roles() ) as $k ) {
		if ( strtolower( $k ) === $role ) {
			$q->set( 'meta_key', '_sk_group' );
			$q->set( 'meta_value', $k );
		}
	}
} );

/* ---------- field boxes ---------- */
add_action( 'add_meta_boxes', function () {
	foreach ( skrine_content_types() as $type => $c ) {
		if ( skrine_fields( $type ) ) {
			add_meta_box( 'skrine_fields', $c['singular'] . ' details', 'skrine_fields_box', $type, 'normal', 'high' );
		}
		if ( ! empty( $c['notes'] ) ) {
			add_meta_box( 'skrine_help', 'Where this appears', 'skrine_help_box', $type, 'side', 'low' );
		}
	}
} );

function skrine_help_box( $post ) {
	$c     = skrine_content_types()[ $post->post_type ];
	$names = array( 'title' => 'Title', 'editor' => 'Main text', 'excerpt' => 'Excerpt', 'thumbnail' => 'Featured image', 'order' => 'Order' );
	echo '<ul style="margin:0">';
	foreach ( $c['notes'] as $k => $text ) {
		echo '<li><strong>' . esc_html( $names[ $k ] ) . ':</strong> ' . esc_html( $text ) . '</li>';
	}
	echo '</ul>';
}

function skrine_fields_box( $post ) {
	wp_nonce_field( 'skrine_fields', 'skrine_fields_nonce' );
	echo '<table class="form-table skrine-fields" role="presentation">';
	foreach ( skrine_fields( $post->post_type ) as $key => $def ) {
		list( $label, $kind ) = $def;
		$help  = isset( $def[2] ) ? $def[2] : '';
		$value = skrine_meta( $post->ID, $key );
		$name  = 'skrine_f[' . $key . ']';
		$id    = 'skrine_f_' . $key;
		$roles = ! empty( $def[4] ) ? ' data-roles="' . esc_attr( implode( ' ', $def[4] ) ) . '"' : '';
		// practice areas: the disputes fields show only while "has a disputes side" is ticked (inc/practices.php)
		// if ( 'skrine_practice' === $post->post_type && 0 === strpos( $key, 'd_' ) ) {
		if ( in_array( $post->post_type, array( 'skrine_practice', 'skrine_sector' ), true ) && 0 === strpos( $key, 'd_' ) ) {
			$roles .= ' data-sk-disputes';
		}
		// practice areas: a field that applies only to some types (shown for those types only)
		if ( ! empty( $def[5] ) ) {
			$roles .= ' data-sk-kinds="' . esc_attr( implode( ' ', $def[5] ) ) . '"';
		}
		if ( 'heading' === $kind ) {
			// a heading between groups of fields
			echo '<tr class="skrine-field-heading"' . $roles . '><th colspan="2"><h3 style="margin:1.2em 0 0">' . esc_html( $label ) . '</h3>' // phpcs:ignore WordPress.Security.EscapeOutput
				. ( $help ? '<p class="description" style="font-weight:normal">' . esc_html( $help ) . '</p>' : '' ) . '</th></tr>';
			continue;
		}
		echo '<tr' . $roles . '><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>'; // phpcs:ignore WordPress.Security.EscapeOutput
		switch ( $kind ) {
			case 'textarea':
			case 'lines':
			case 'html':
				echo '<textarea class="large-text" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'sections':
			case 'quotes':
				echo '<textarea class="large-text skrine-long" rows="10" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'jobsections':
				// parts with their own names (admin/job-tools.js); the text box underneath is what is saved
				echo '<div class="skrine-jobsec" data-target="' . esc_attr( $id ) . '"></div>';
				echo '<textarea class="large-text skrine-long skrine-jobsec-src" rows="10" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'toggle':
				// a switch; $def[3] = the words for off / on
				$words = isset( $def[3] ) ? $def[3] : array( 'Off', 'On' );
				echo '<label class="skrine-toggle"><input type="checkbox" role="switch" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( $value, '1', false ) . '>'
					. '<span class="skrine-toggle-track" aria-hidden="true"></span>'
					. '<span class="skrine-toggle-off">' . esc_html( $words[0] ) . '</span><span class="skrine-toggle-on">' . esc_html( $words[1] ) . '</span></label>';
				break;
			case 'people':
				// chips + search; the names live in the hidden textarea (one per line)
				echo '<div class="skrine-people" data-target="' . esc_attr( $id ) . '">';
				echo '<ul class="skrine-people-chips" aria-label="Tagged people"></ul>';
				// echo '<input type="text" class="regular-text skrine-people-search" list="skrine-people-list" placeholder="Type a name, then pick it from the list" autocomplete="off"> ';
				// echo '<button type="button" class="button skrine-people-add">Add</button>';
				// only people in People can be chosen (a dropdown, no typing)
				echo skrine_people_select( 'skrine-people-select' ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<textarea hidden id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				echo '</div>';
				// $help = 'Pick Skrine people from the list: their names link to their profile (partners and consultants) or to the People page. '
				// 	. 'Someone outside Skrine can be typed in and added too; their name shows without a link. Drag to change the order.';
				$help = 'Choose people from the list (everyone in People): their names link to their profile (partners and consultants) or to the People page. '
					. 'Someone not in People can\'t be added; add them to People first. Drag to change the order.';
				// skrine_people_datalist();
				break;
			case 'suggest':
				// free text with suggestions: the values already used in this field (e.g. publishers)
				global $wpdb;
				$used = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_type = %s AND pm.meta_value <> '' ORDER BY meta_value", '_sk_' . $key, $post->post_type ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				echo '<input type="text" class="large-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" list="' . esc_attr( $id ) . '_list" autocomplete="off">';
				echo '<datalist id="' . esc_attr( $id ) . '_list">';
				foreach ( (array) $used as $u ) {
					echo '<option value="' . esc_attr( $u ) . '">';
				}
				echo '</datalist>';
				break;
			case 'focus':
				// the photo's point to keep in view, "x% y%" (admin/focus.js draws the picker and previews)
				echo '<div class="skrine-focus" data-target="' . esc_attr( $id ) . '"' . skrine_focus_attrs( $post->post_type ) . '></div>';
				echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;
			case 'choices':
				// several of a fixed list (e.g. practice areas), ticked; saved one per line
				$on = skrine_lines( $value );
				echo '<div class="skrine-choices" style="max-height:220px;overflow:auto;border:1px solid #dcdcde;padding:6px 10px;background:#fff">';
				foreach ( $def[3] as $opt => $text ) {
					echo '<label style="display:block"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $opt ) . '"' . checked( in_array( (string) $opt, $on, true ), true, false ) . '> ' . esc_html( $text ) . '</label>';
				}
				echo '</div>';
				break;
			case 'picks':
				// several of a fixed list, chosen from a dropdown (admin/fields.js); saved one per line.
				// Choices "group:key" are grouped in the dropdown by $def[6] labels (e.g. area → Practice areas)
				$groups = array();
				$labels = isset( $def[6] ) && is_array( $def[6] ) ? $def[6] : array();
				foreach ( $def[3] as $opt => $text ) {
					$g              = strtok( (string) $opt, ':' );
					$groups[ $g ][] = array( $opt, $text );
				}
				echo '<div class="skrine-picks" data-target="' . esc_attr( $id ) . '"><ul class="skrine-people-chips" aria-label="Chosen"></ul>';
				echo '<select class="skrine-picks-select"><option value="">Choose…</option>';
				foreach ( $groups as $g => $opts ) {
					echo '<optgroup label="' . esc_attr( isset( $labels[ $g ] ) ? $labels[ $g ] : ucfirst( $g ) ) . '">';
					foreach ( $opts as $o ) {
						echo '<option value="' . esc_attr( $o[0] ) . '">' . esc_html( $o[1] ) . '</option>';
					}
					echo '</optgroup>';
				}
				echo '</select>';
				echo '<textarea hidden id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				echo '<script type="application/json" class="skrine-picks-names">' . wp_json_encode( $def[3] ) . '</script></div>';
				break;
			case 'rows':
				// a list of rows, each with the fields in $def[3]; saved as JSON (admin/rows.js draws it)
				echo '<div class="skrine-rows" data-schema="' . esc_attr( wp_json_encode( $def[3] ) ) . '" data-title="' . esc_attr( key( $def[3] ) ) . '">';
				echo '<ol class="skrine-rows-list"></ol><button type="button" class="button skrine-rows-add">Add</button>';
				echo '<textarea hidden id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea></div>';
				break;
			case 'date':
				echo '<input type="date" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;
			case 'url':
				echo '<input type="url" class="large-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;
			case 'file':
				echo '<input type="text" class="large-text skrine-file-url" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"> ';
				echo '<button type="button" class="button skrine-pick-file" data-target="' . esc_attr( $id ) . '">Choose from Media Library</button>';
				break;
			case 'gallery':
				$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
				echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ',', $ids ) ) . '">';
				echo '<div class="skrine-gallery-preview" data-target="' . esc_attr( $id ) . '">';
				foreach ( $ids as $aid ) {
					echo wp_get_attachment_image( $aid, 'thumbnail' );
				}
				echo '</div><button type="button" class="button skrine-pick-gallery" data-target="' . esc_attr( $id ) . '">' . ( $ids ? 'Edit gallery' : 'Add photos' ) . '</button> ';
				echo '<button type="button" class="button-link skrine-clear-gallery" data-target="' . esc_attr( $id ) . '">Remove all</button>';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $def[3] as $opt => $text ) {
					echo '<option value="' . esc_attr( $opt ) . '"' . selected( $value, $opt, false ) . '>' . esc_html( $text ) . '</option>';
				}
				echo '</select>';
				$help = '';
				break;
			case 'checkbox':
				echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( $value, '1', false ) . '> ' . esc_html( $help ) . '</label>';
				$help = '';
				break;
			default:
				echo '<input type="text" class="large-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

/* the photo-position picker per type: where the photo is cropped on the site, and the smallest good size
   (admin/focus.js; without these it shows the Alerts page's shapes) */
function skrine_focus_attrs( $type ) {
	$set = array(
		'skrine_news' => array(
			// measured on a story page: the "More news" cards (laptop 1360 px / phone 390 px wide)
			'shapes' => array(
				array( 411, 213, 150, '"More news" card, laptop' ),
				array( 353, 183, 120, '"More news" card, phone' ),
			),
			'note'   => 'At the top of the story and on the News & Events cards the photo is shown whole, so nothing is cut there.',
			'min'    => array( 1600, 900 ),
		),
		// measured on the section pages: Professional Development's cards are poster-shaped (1200 × 627), the others 16:10
		'skrine_life' => array(
			'shapes' => array(
				array( 1200, 627, 160, 'Talk card (Professional Development)' ),
				array( 16, 10, 130, 'Story card (other sections)' ),
				array( 411, 213, 120, '"More stories" card' ),
			),
			'note'   => 'At the top of the story\'s own page the photo is shown whole, so nothing is cut there.',
			'min'    => array( 1200, 630 ),
		),
	);
	if ( ! isset( $set[ $type ] ) ) {
		return '';
	}
	return ' data-shapes="' . esc_attr( wp_json_encode( $set[ $type ]['shapes'] ) ) . '" data-note="' . esc_attr( $set[ $type ]['note'] ) . '" data-min="' . esc_attr( implode( 'x', $set[ $type ]['min'] ) ) . '"';
}

/* [ name, role ] for everyone: from People in wp-admin, or the design's list before the import */
function skrine_people_list() {
	if ( ! skrine_type_ready( 'skrine_person' ) ) {
		return skrine_people_directory();
	}
	$roles = skrine_person_roles();
	$out   = array();
	foreach ( skrine_query( 'skrine_person' ) as $p ) {
		$r     = skrine_meta( $p->ID, 'group' );
		$out[] = array( $p->post_title, isset( $roles[ $r ] ) ? $roles[ $r ] : '' );
	}
	return $out;
}

/* a dropdown of everyone in People, grouped by role (the people pickers) */
function skrine_people_select( $class, $selected = '' ) {
	$groups = array();
	foreach ( skrine_people_list() as $p ) {
		$groups[ $p[1] ? $p[1] : 'Other' ][] = $p[0];
	}
	$out = '<select class="' . esc_attr( $class ) . '"><option value="">Choose a person…</option>';
	foreach ( $groups as $role => $names ) {
		$out .= '<optgroup label="' . esc_attr( $role ) . '">';
		foreach ( $names as $n ) {
			$out .= '<option value="' . esc_attr( $n ) . '"' . selected( $selected, $n, false ) . '>' . esc_html( $n ) . '</option>';
		}
		$out .= '</optgroup>';
	}
	return $out . '</select>';
}

/* is this name someone in People? The same rules, in the same order, as js/people-links.js (which links
   names on the site): exact; one name the start of the other; every word of the People name in it
   ("Nurul Syafinas binti Ibrahim" → "Syafinas Ibrahim"); every word of it in the People name
   ("Claudia Cheah" → "Claudia Cheah Pek Yee"); one letter out in one word ("Yaakob" → "Yaacob").
   Partners first, then consultants, senior associates, associates. Returns the name as in People, or "". */
function skrine_person_known( $name ) {
	static $list = null, $cache = array();
	if ( null === $list ) {
		$order = array( 'Partner' => 0, 'Consultant' => 1, 'Senior Associate' => 2, 'Associate' => 3 );
		$list  = skrine_people_list();
		usort( $list, function ( $a, $b ) use ( $order ) {
			return ( isset( $order[ $a[1] ] ) ? $order[ $a[1] ] : 9 ) - ( isset( $order[ $b[1] ] ) ? $order[ $b[1] ] : 9 );
		} );
		foreach ( $list as $i => $p ) {
			$list[ $i ][2] = skrine_person_slug( $p[0] );
		}
	}
	$key = skrine_person_slug( $name );
	if ( '' === $key ) {
		return '';
	}
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$words = explode( '-', $key );
	$tests = array(
		function ( $k ) use ( $key ) { return $k === $key; },
		function ( $k ) use ( $key ) { return 0 === strpos( $k, $key . '-' ) || 0 === strpos( $key, $k . '-' ); },
		function ( $k ) use ( $words ) { $ks = explode( '-', $k ); return count( $ks ) > 1 && ! array_diff( $ks, $words ); },
		function ( $k ) use ( $words ) { return count( $words ) > 1 && ! array_diff( $words, explode( '-', $k ) ); },
		function ( $k ) use ( $words ) {
			$ks = explode( '-', $k );
			if ( count( $words ) < 2 || count( $ks ) !== count( $words ) ) {
				return false;
			}
			$off = 0;
			foreach ( $ks as $i => $w ) {
				if ( $w === $words[ $i ] ) {
					continue;
				}
				if ( ++$off > 1 || strlen( $w ) < 4 || ! skrine_one_edit( $w, $words[ $i ] ) ) {
					return false;
				}
			}
			return true;
		},
	);
	foreach ( $tests as $test ) {
		foreach ( $list as $p ) {
			if ( $test( $p[2] ) ) {
				return $cache[ $key ] = $p[0];
			}
		}
	}
	return $cache[ $key ] = '';
}
/* a and b differ by one letter (changed, added or missing) */
function skrine_one_edit( $a, $b ) {
	$la = strlen( $a );
	$lb = strlen( $b );
	if ( abs( $la - $lb ) > 1 ) {
		return false;
	}
	$i = 0;
	$j = 0;
	$e = 0;
	while ( $i < $la && $j < $lb ) {
		if ( $a[ $i ] === $b[ $j ] ) {
			$i++;
			$j++;
			continue;
		}
		if ( ++$e > 1 ) {
			return false;
		}
		if ( $la > $lb ) {
			$i++;
		} elseif ( $la < $lb ) {
			$j++;
		} else {
			$i++;
			$j++;
		}
	}
	return $e + ( $la - $i ) + ( $lb - $j ) <= 1;
}

/* (earlier version: exact, or every word of it in exactly one person's name) */
function skrine_person_known_v1( $name ) {
	static $all = null;
	if ( null === $all ) {
		$all = array();
		foreach ( skrine_people_list() as $p ) {
			$all[ $p[0] ] = skrine_name_words( $p[0] );
		}
	}
	$name = trim( (string) $name );
	if ( '' === $name ) {
		return '';
	}
	if ( isset( $all[ $name ] ) ) {
		return $name;
	}
	$w     = skrine_name_words( $name );
	$found = array();
	foreach ( $all as $full => $words ) {
		if ( $w && ! array_diff( $w, $words ) ) {
			$found[] = $full;
		}
	}
	return 1 === count( $found ) ? $found[0] : '';
}
function skrine_name_words( $s ) {
	$s = strtolower( remove_accents( html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) );
	// return array_values( array_filter( preg_split( '/[^a-z]+/', $s ) ) );
	// "bin", "binti" and titles don't count ("Aufa binti Radzi" is "Aufa Radzi"), as in js/profile.js
	$stop = array( 'bin', 'binti', 'to', 'puan', 'dato', 'sri' );
	return array_values( array_filter( preg_split( '/[^a-z]+/', $s ), function ( $w ) use ( $stop ) {
		return '' !== $w && ! in_array( $w, $stop, true );
	} ) );
}

/* where a person's name links: the profile (partners, consultants) or the People page */
function skrine_person_link( $name ) {
	$full = skrine_person_known( $name );
	foreach ( skrine_people_list() as $p ) {
		if ( $p[0] === $full ) {
			return in_array( $p[1], array( 'Partner', 'Consultant' ), true )
				? 'profile.html?p=' . skrine_person_slug( $full )
				: 'people.html?q=' . rawurlencode( $full );
		}
	}
	return '';
}

/* the Skrine directory, once per screen, for the people pickers */
function skrine_people_datalist() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	echo '<datalist id="skrine-people-list">';
	foreach ( skrine_people_list() as $p ) {
		echo '<option value="' . esc_attr( $p[0] ) . '">' . esc_html( $p[1] ) . '</option>';
	}
	echo '</datalist>';
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( ! isset( $_POST['skrine_fields_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['skrine_fields_nonce'] ), 'skrine_fields' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$in = isset( $_POST['skrine_f'] ) ? wp_unslash( (array) $_POST['skrine_f'] ) : array();
	foreach ( skrine_fields( $post->post_type ) as $key => $def ) {
		if ( 'heading' === $def[1] ) {
			continue;
		}
		$v = isset( $in[ $key ] ) ? $in[ $key ] : '';
		switch ( $def[1] ) {
			case 'people':
				// only people in People; a name saved earlier (e.g. imported) stays until it is removed
				$before = skrine_lines( get_post_meta( $post_id, '_sk_' . $key, true ) );
				$v      = implode( "\n", array_filter( skrine_lines( sanitize_textarea_field( $v ) ), function ( $n ) use ( $before ) {
					return '' !== skrine_person_known( $n ) || in_array( $n, $before, true );
				} ) );
				break;
			case 'focus':
				$v = preg_match( '/^\d{1,3}% \d{1,3}%$/', trim( (string) $v ) ) ? trim( $v ) : '';
				break;
			case 'choices':
				$v = implode( "\n", array_values( array_filter( (array) $v, function ( $x ) use ( $def ) {
					return isset( $def[3][ $x ] );
				} ) ) );
				break;
			case 'picks':
				// only choices from the list, in the order chosen
				$v = implode( "\n", array_values( array_unique( array_filter( skrine_lines( sanitize_textarea_field( $v ) ), function ( $x ) use ( $def ) {
					return isset( $def[3][ $x ] );
				} ) ) ) );
				break;
			case 'rows':
				// only the fields of the schema, each cleaned (selects: one of their choices)
				$rows = json_decode( (string) $v, true );
				$out  = array();
				foreach ( is_array( $rows ) ? $rows : array() as $r ) {
					if ( ! is_array( $r ) ) {
						continue;
					}
					$row = array();
					foreach ( $def[3] as $k => $f ) {
						$x         = isset( $r[ $k ] ) ? (string) $r[ $k ] : '';
						// $row[ $k ] = 'textarea' === $f[1] ? sanitize_textarea_field( $x ) : ( 'select' === $f[1] ? ( isset( $f[2][ $x ] ) ? $x : '' ) : sanitize_text_field( $x ) );
						// (2.22.0: a file, e.g. an alert's Related documents: a web address only)
						if ( 'file' === $f[1] ) {
							$row[ $k ] = preg_match( '#^https?://#i', trim( $x ) ) ? esc_url_raw( trim( $x ), array( 'http', 'https' ) ) : '';
							continue;
						}
						$row[ $k ] = 'textarea' === $f[1] ? sanitize_textarea_field( $x ) : ( 'select' === $f[1] ? ( isset( $f[2][ $x ] ) ? $x : '' ) : sanitize_text_field( $x ) );
					}
					$out[] = $row;
				}
				$v = wp_json_encode( $out, JSON_UNESCAPED_UNICODE );
				break;
			case 'lines':
			case 'sections':
			case 'quotes':
			case 'textarea':
				$v = sanitize_textarea_field( $v );
				break;
			case 'html':
				$v = wp_kses_post( $v );
				break;
			case 'url':
				$v = esc_url_raw( trim( $v ) );
				break;
			case 'file':
				// $v = esc_url_raw( trim( $v ) );
				// a full address (Media Library), or a design image name such as "practice/banking", kept as it is
				$v = preg_match( '#^([a-z][a-z0-9+.-]*:|//)#i', trim( $v ) ) ? esc_url_raw( trim( $v ) ) : sanitize_text_field( $v );
				break;
			case 'date':
				$v = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
				break;
			case 'gallery':
				$v = implode( ',', array_filter( array_map( 'absint', explode( ',', $v ) ) ) );
				break;
			case 'checkbox':
			case 'toggle':
				$v = $v ? '1' : '';
				break;
			case 'jobsections':
				$v = sanitize_textarea_field( $v );
				break;
			case 'select':
				$v = array_key_exists( $v, $def[3] ) ? $v : '';
				break;
			default:
				$v = sanitize_text_field( $v );
		}
		// update_post_meta( $post_id, '_sk_' . $key, $v );
		// (update_post_meta removes one level of backslashes: add it back, so "\b" in a pattern survives)
		update_post_meta( $post_id, '_sk_' . $key, wp_slash( $v ) );
	}
}, 10, 2 );

/* ---------- admin scripts: media pickers ---------- */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( $screen && isset( skrine_content_types()[ $screen->post_type ] ) && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
		// the site's own name matching, so the picker shows exactly what each name will link to
		wp_enqueue_script( 'skrine-people-data', skrine_data_url( 'people', 'people-data.js' ), array(), null, true );
		wp_enqueue_script( 'skrine-people-links', get_template_directory_uri() . '/js/people-links.js', array( 'skrine-people-data' ), SKRINE_VERSION, true );
		wp_enqueue_script( 'skrine-admin-fields', get_template_directory_uri() . '/admin/fields.js', array( 'jquery', 'skrine-people-links' ), SKRINE_VERSION, true );
		wp_enqueue_style( 'skrine-admin', get_template_directory_uri() . '/admin/admin.css', array(), SKRINE_VERSION );
		// lists of rows (Dispute Resolution's Areas of Dispute)
		wp_enqueue_script( 'skrine-admin-rows', get_template_directory_uri() . '/admin/rows.js', array( 'jquery' ), SKRINE_VERSION, true );
		// an alert photo's position (click to choose the point to keep in view, with previews)
		wp_enqueue_script( 'skrine-admin-focus', get_template_directory_uri() . '/admin/focus.js', array(), SKRINE_VERSION, true );
	}
} );

/* ---------- order: newest first (Deals and Jobs: by "Order", then newest) ---------- */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && in_array( $q->get( 'post_type' ), array( 'skrine_deal', 'skrine_job' ), true ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
	}
} );

/* ---------- Alerts → Topics: how each topic appears in the Alerts page's filter ----------
 * "Show in the Alerts filter" (on unless unticked) and "Position in the filter" (numbered topics come
 * first, in that order; the rest follow by how many alerts they have). Read by js/alerts.js
 * (window.SKRINE_ALERT_TOPICS, inc/data.php). Rename or merge topics here as usual. */
function skrine_topic_filter_fields( $term = null, $page = 'Alerts' ) {
	$hide  = $term ? (bool) get_term_meta( $term->term_id, 'skrine_filter_hide', true ) : false;
	$order = $term ? get_term_meta( $term->term_id, 'skrine_filter_order', true ) : '';
	wp_nonce_field( 'skrine_topic_filter', 'skrine_topic_filter_nonce' );
	$show = '<label><input type="checkbox" name="skrine_filter_show" value="1"' . checked( ! $hide, true, false ) . '> Show in the ' . esc_html( $page ) . ' filter</label>';
	$pos  = '<input type="number" min="1" step="1" name="skrine_filter_order" value="' . esc_attr( $order ) . '" style="width:6em">';
	$help = 'Alerts' === $page
		? 'Optional. Numbered topics come first in the filter, in this order; the rest follow by how many alerts they have.'
		: 'Optional. Numbered tags come first in the filter, in this order; the rest follow by how many stories they have. A tag shows in the filter once a published story has it.';
	if ( $term ) {
		echo '<tr class="form-field"><th scope="row">' . esc_html( $page ) . ' filter</th><td>' . $show . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<tr class="form-field"><th scope="row">Position in the filter</th><td>' . $pos . '<p class="description">' . esc_html( $help ) . '</p></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo '<div class="form-field">' . $show . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="form-field"><label>Position in the filter</label>' . $pos . '<p>' . esc_html( $help ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
add_action( 'skrine_topic_add_form_fields', function () { skrine_topic_filter_fields(); } );
add_action( 'skrine_topic_edit_form_fields', function ( $term ) { skrine_topic_filter_fields( $term ); } );
function skrine_topic_filter_save( $term_id ) {
	if ( ! isset( $_POST['skrine_topic_filter_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['skrine_topic_filter_nonce'] ), 'skrine_topic_filter' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	update_term_meta( $term_id, 'skrine_filter_hide', empty( $_POST['skrine_filter_show'] ) ? '1' : '' );
	$order = isset( $_POST['skrine_filter_order'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['skrine_filter_order'] ) ) ) : '';
	update_term_meta( $term_id, 'skrine_filter_order', ctype_digit( $order ) ? (string) (int) $order : '' );
	skrine_bump_data();
}
add_action( 'created_skrine_topic', 'skrine_topic_filter_save' );
add_action( 'edited_skrine_topic', 'skrine_topic_filter_save' );
// the same for News → Tags (the chips on News & Events)
add_action( 'skrine_news_cat_add_form_fields', function () { skrine_topic_filter_fields( null, 'News & Events' ); } );
add_action( 'skrine_news_cat_edit_form_fields', function ( $term ) { skrine_topic_filter_fields( $term, 'News & Events' ); } );
add_action( 'created_skrine_news_cat', 'skrine_topic_filter_save' );
add_action( 'edited_skrine_news_cat', 'skrine_topic_filter_save' );
// the list of topics: whether each is in the filter, and its position
add_filter( 'manage_edit-skrine_topic_columns', function ( $cols ) {
	$cols['skrine_filter'] = 'Alerts filter';
	return $cols;
} );
add_filter( 'manage_edit-skrine_news_cat_columns', function ( $cols ) {
	$cols['skrine_filter'] = 'News & Events filter';
	return $cols;
} );
add_filter( 'manage_skrine_news_cat_custom_column', 'skrine_filter_column', 10, 3 );
add_filter( 'manage_skrine_topic_custom_column', 'skrine_filter_column', 10, 3 );
function skrine_filter_column( $out, $col, $term_id ) {
	if ( 'skrine_filter' !== $col ) {
		return $out;
	}
	if ( get_term_meta( $term_id, 'skrine_filter_hide', true ) ) {
		return 'Hidden';
	}
	$o = get_term_meta( $term_id, 'skrine_filter_order', true );
	return '' !== (string) $o ? 'Shown · position ' . (int) $o : 'Shown';
}

/* ---------- Publications: "PDF or link" shows only while "Full publication" is ticked ---------- */
add_action( 'admin_footer-post.php', 'skrine_publication_admin_js' );
add_action( 'admin_footer-post-new.php', 'skrine_publication_admin_js' );
function skrine_publication_admin_js() {
	$screen = get_current_screen();
	if ( ! $screen || 'skrine_publication' !== $screen->post_type ) {
		return;
	}
	?>
	<script>
	(function () {
		var box = document.getElementById("skrine_f_has_full"), pdf = document.getElementById("skrine_f_pdf");
		if (!box || !pdf) return;
		var row = pdf.closest("tr");
		function sync() { row.hidden = !box.checked; }
		box.addEventListener("change", sync);
		sync();
	})();
	</script>
	<?php
}

/* has this publication a link or PDF to show? The "Full publication" tick; for publications saved before
   the tick existed, having a PDF or link counts */
function skrine_publication_full( $id ) {
	$pdf = (string) skrine_meta( $id, 'pdf' );
	if ( ! metadata_exists( 'post', $id, '_sk_has_full' ) ) {
		return $pdf;
	}
	return skrine_meta( $id, 'has_full' ) ? $pdf : '';
}
