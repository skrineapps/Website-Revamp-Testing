<?php
/**
 * Skrine theme
 *
 * inc/setup.php          pages on activation, ".html" links, design files, page templates
 * inc/content-types.php  People, Alerts, Publications, News, Upcoming Events, Deals, Jobs and Practice Areas in wp-admin
 * inc/practices.php      Practice Areas: their fields and the data for the practice area pages
 * inc/sectors.php        Sectors: their fields (the data joins the practice areas')
 * inc/archive.php        the Archive: its items, sections, types, settings and data
 * inc/data.php           hands that content to the design's JavaScript
 * inc/home.php           home page sections built from that content (shortcodes)
 * inc/home-settings.php  Appearance → Customize → Home page (live preview) and its shortcodes
 * inc/story-settings.php Appearance → Customize → Our Story: the "Our values" section
 * inc/china-desk-settings.php  Appearance → Customize → China Desk (English and Chinese)
 * inc/india-desk-settings.php  Appearance → Customize → India Desk
 * inc/contact-settings.php     Appearance → Customize → Contact Us (everything but the form's boxes and the map)
 * inc/announcement.php         Appearance → Customize → Home page announcement (pop-up, pop-up with a photo, or bar)
 * inc/life-pages.php    Appearance → Customize → Professional Development, Skrine Dragons, Sports & Social (every text and photo, with focal points)
 * inc/careers-settings.php  Appearance → Customize → Careers (texts, photos, carousel, chapters, ways in)
 * inc/life.php           Life at Skrine stories (the Professional Development talks …): fields, data for the pages
 * inc/page-content.php   editable page wording
 * inc/page-wording.php   "Page wording" box: a page's words edited in plain boxes, no HTML (2.17.0), with a live preview (2.17.1)
 * inc/layout.php         header and footer (Appearance → Menus, Appearance → Customize)
 * inc/jobs.php           Careers "Open roles" list, job applications (Jobs → Applications)
 * inc/forms.php          Contact enquiries and Subscribe (Forms menu), email sending / SMTP settings
 * inc/seo.php            titles, descriptions, canonical links, sitemaps (with or without an SEO plugin)
 * inc/seo-keywords.php   the keyword plan: fills the Rank Math boxes, Skrine → SEO keywords
 * inc/alert-seo.php      alerts for search engines: text without JavaScript, Article structured data
 * inc/news-seo.php       news stories for search engines: the same, with NewsArticle structured data
 * inc/pretty-urls.php   clean addresses (/insights/alerts instead of alerts.html), 301s from the .html ones
 * inc/redirects.php      redirects from the old site's addresses, Skrine → Settings
 * inc/search.php         site search: where the search page and the latest content are
 * inc/alert-tools.php    Alerts: Import from Word, live preview, HTML editor
 * inc/news-tools.php     News: one Tag per story (or a new one), live preview
 * inc/event-tools.php    Upcoming Events: live preview; Time chosen with start and end pickers (2.18.0)
 * inc/deal-tools.php     Deals: practice areas from a list, sector suggestions, live preview (2.18.0)
 * inc/practice-tools.php Practice Areas: boxes with examples, Practice / Disputes tabs, Advanced settings, live preview (2.19.0)
 * inc/term-tools.php     Tags, Topics, Archive lists: no Slug box (2.20.0)
 * inc/sector-tools.php   Sectors: boxes with examples, Sector page / Disputes tabs with a "where these show" note, Advanced settings, live preview (2.23.0)
 * inc/publication-tools.php Publications: live preview (card and pop-up), "Full publication" follows the PDF (2.18.0)
 * inc/person-tools.php   People: practice areas chosen from a list, Experience / Credentials / quotes … with boxes and
 *                        examples, live preview of the profile page
 * inc/publish-checks.php "Before you publish" checklist on the edit screens, and title / summary length guides
 * inc/job-tools.php      Jobs: role details part by part, Open / Closed and Shown / Hidden switches, live preview
 * inc/mail-settings.php  Skrine → Email & forms: where form emails go, the SMTP connection, test email
 * inc/subscribers.php    Alert emails to subscribers, welcome email, unsubscribing
 * inc/importer.php       Skrine → Import: design content and media into WordPress
 * inc/aeo.php            AI assistants (AEO): the firm and each practice area, sector and profile as structured data,
 *                        /llms.txt, AI crawlers in robots.txt (Skrine → Settings → AI crawlers)
 * inc/analytics.php      Google Analytics 4 with Consent Mode (CookieYes), Skrine → Settings → Google Analytics
 * inc/security.php       security headers (and the Content Security Policy, Skrine → Settings → Security), XML-RPC off,
 *                        usernames kept private, versions hidden, the file editors off
 * inc/cloudflare.php     Cloudflare in front of the site: visitors' own addresses (CF-Connecting-IP, trusted only from
 *                        Cloudflare's addresses) for the form limits and reCAPTCHA; status in Skrine → Settings → Security
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// define( 'SKRINE_VERSION', '2.3.0' ); // 2.3.0: Professional Development (Customizer), Life at Skrine stories, photo focal points in the Customizer
// define( 'SKRINE_VERSION', '2.4.0' ); // 2.4.0: Careers (Customizer), jobs can be hidden
// define( 'SKRINE_VERSION', '2.5.0' ); // 2.5.0: Skrine Dragons (Customizer); the Life at Skrine pages share one set of code
// // define( 'SKRINE_VERSION', '2.6.0' ); // 2.6.0: Sports & Social (Customizer); story videos from any YouTube link
// define( 'SKRINE_VERSION', '2.7.0' ); // 2.7.0: SEO keyword plan pre-filled into Rank Math (inc/seo-keywords.php)
// define( 'SKRINE_VERSION', '2.8.0' ); // 2.8.0: clean addresses (inc/pretty-urls.php); logo with Advocates & Solicitors; no Design pill
// define( 'SKRINE_VERSION', '2.8.1' ); // 2.8.1: pages left from the old Elementor site show the design; blocked design pages are published again
// define( 'SKRINE_VERSION', '2.8.2' ); // 2.8.2: CSS and scripts carry the version, so browsers fetch them again after an update
// define( 'SKRINE_VERSION', '2.8.3' ); // 2.8.3: short SEO titles ("Employment | Skrine")
// define( 'SKRINE_VERSION', '2.8.4' ); // 2.8.4: photos always with their full address (People photos were missing on hosts that shorten them)
// define( 'SKRINE_VERSION', '2.8.5' ); // 2.8.5: Rank Math tests: main keyword = page name, descriptions with it, the page's real text scored
// define( 'SKRINE_VERSION', '2.9.0' ); // 2.9.0: all 111 alerts have their full text (fetched from skrine.com); Chinese-language alerts and long titles get their own address
// (2.9.0 replaced by 2.10.0 for the older alerts)
// define( 'SKRINE_VERSION', '2.10.0' ); // 2.10.0: the older alerts (Jan 2024 – Jun 2026) with their full text, listed in the Archive; Skrine → Import step "Older alerts (Archive)"
// (2.10.0 replaced by 2.11.0 for the forms' spam protection)
// define( 'SKRINE_VERSION', '2.11.0' ); // 2.11.0: spam protection for the forms, Google reCAPTCHA v3 (inc/recaptcha.php; keys in Skrine → Email & forms)
// (2.11.0 replaced by 2.12.0 for the Rank Math keywords of alerts and news)
// define( 'SKRINE_VERSION', '2.12.0' ); // 2.12.0: Rank Math: alerts and news get a main keyword from their own title, which passes the Basic SEO tests (inc/seo-keywords.php)
// define( 'SKRINE_VERSION', '2.12.1' ); // 2.12.1: the Customizer opens again (a "%" in the lists' defaults made WordPress's sprintf() fail; inc/layout.php)
// define( 'SKRINE_VERSION', '2.12.2' ); // 2.12.2: the same fix for text and HTML fields too (2.12.1 covered only the lists); the theme reads its settings with skrine_get_mod()
// define( 'SKRINE_VERSION', '2.12.3' ); // 2.12.3: Skrine → SEO keywords shows how many alerts and news have a main keyword, and fills them all with one button
// (2.12.3 was also used for the Contact fix below in a parallel commit; merged as 2.12.4 so browsers fetch the fixed js/contact.js)
// define( 'SKRINE_VERSION', '2.12.4' ); // 2.12.4: the Contact form thank-you message shows (it showed "[skrine_contact_done]"; inc/page-content.php, js/contact.js)
// define( 'SKRINE_VERSION', '2.13.0' ); // 2.13.0: AEO for AI assistants: the firm and each practice area, sector and profile as structured data, /llms.txt, AI crawlers in robots.txt (inc/aeo.php; Skrine → Settings → AI crawlers)
// define( 'SKRINE_VERSION', '2.13.1' ); // 2.13.1: the announcement pop-up shows its "Close" button only beside a link button (the ✕ alone otherwise)
// (the reCAPTCHA notice was 2.12.5 in a parallel commit; merged as 2.13.2 after 2.13.1)
// define( 'SKRINE_VERSION', '2.13.2' ); // 2.13.2: no floating reCAPTCHA badge; Google's notice shows under each form's send button instead (js/forms.js, css/style.css)
// define( 'SKRINE_VERSION', '2.13.3' ); // 2.13.3: Google Analytics 4, with Consent Mode for the CookieYes banner (inc/analytics.php; Skrine → Settings → Google Analytics)
// define( 'SKRINE_VERSION', '2.13.4' ); // 2.13.4: site security: security headers and a Content Security Policy (report only to start), XML-RPC off, usernames and versions hidden, file editors off (inc/security.php; Skrine → Settings → Security)
// define( 'SKRINE_VERSION', '2.14.0' ); // 2.14.0: AEO: practice areas' Common Questions (drafts imported switched off) with FAQ data; rankings and directory profiles in the structured data; China and India Desk as services; llms.txt with rankings and questions (inc/practices.php, inc/aeo.php)
// define( 'SKRINE_VERSION', '2.14.1' ); // 2.14.1: Common Questions taken out of the theme (kept in the mock-up only); rankings, directory profiles and the China / India Desk data stay
// define( 'SKRINE_VERSION', '2.14.2' ); // 2.14.2: News and Events: the Visual tab of the text editor works again (a quote in its heading style broke it); leftover "mce_SELRES" markers removed on save (inc/news-tools.php)
// define( 'SKRINE_VERSION', '2.15.0' ); // 2.15.0: People: practice areas chosen from a list (typed when new, with a check for near-duplicates); Experience, Credentials, Publications and talks, Rankings and Client quotes filled in with boxes and "+ Add" buttons, each with an example; a live preview of the profile page (inc/person-tools.php, admin/person-fields.js)
// define( 'SKRINE_VERSION', '2.16.0' ); // 2.16.0: "Before you publish" on the edit screens (what would make an item not show or look wrong; Publish stops for what would certainly fail) and length guides under titles and summaries, measured on the cards (inc/publish-checks.php, admin/publish-checks.js)
// define( 'SKRINE_VERSION', '2.17.0' ); // 2.17.0: Pages: the wording of a design page (Alerts, Publications, Disclaimer, PDPA …) is edited in a "Page wording" box, one plain box per piece of text, instead of HTML blocks; administrators keep "Advanced: edit the HTML" (inc/page-wording.php)
// define( 'SKRINE_VERSION', '2.17.1' ); // 2.17.1: Pages: a live preview above the "Page wording" boxes (the real page with the unsaved words, desktop or phone; the text being edited is outlined), kept in view while the boxes scroll (inc/page-wording.php, admin/page-wording.js)
// define( 'SKRINE_VERSION', '2.18.0' ); // 2.18.0: easier Deals, Events, Alerts and Publications: deal practice areas from a list and a deal preview (inc/deal-tools.php); event Time from start / end pickers (admin/event-time.js); a "Footnote" button on alerts and the short practice label filled in by itself (admin/alert-footnotes.js, inc/data.php); a publication preview with its pop-up, and "Full publication" ticked by itself (inc/publication-tools.php)
// define( 'SKRINE_VERSION', '2.19.0' ); // 2.19.0: Practice Areas: boxes with examples instead of text formats (Our Work, Matters, Recognition, Accolades, Overview, hide / also-show lists), Practice page / Disputes page tabs, Advanced settings folded, Type as a short dropdown with its meaning underneath (Dispute Resolution only on its own entry), live preview, "Before you publish" checks (inc/practice-tools.php, admin/practice-tools.js, admin/person-fields.js, inc/practices.php)
// define( 'SKRINE_VERSION', '2.19.1' ); // 2.19.1: Practice Areas: the preview of a new practice area saved as a draft shows it (it said "Practice area not found": the page is built from published ones only) (inc/practices.php, inc/practice-tools.php)
// define( 'SKRINE_VERSION', '2.20.0' ); // 2.20.0: Alerts: footnotes numbered by themselves when saving (no Fix button), section headings for "On this page" (clear Paragraph menu, Section heading button, On this page box with hints, Heading 1 tidied when saving, publish check); Tags and Topics: no Slug box (admin/alert-sections.js, admin/alert-footnotes.js, inc/alert-tools.php, inc/term-tools.php)
// define( 'SKRINE_VERSION', '2.21.0' ); // 2.21.0: Cloudflare in front of the site: visitors' own addresses for the form limits, job applications and reCAPTCHA (CF-Connecting-IP, only from Cloudflare's addresses), Cloudflare's scripts allowed in the Content Security Policy, a Cloudflare status line in Skrine → Settings → Security (inc/cloudflare.php, inc/security.php)
// define( 'SKRINE_VERSION', '2.21.1' ); // 2.21.1: the home hero photo and smooth scrolling work with LiteSpeed Cache's CSS/JS Combine and Minify: scripts find the theme folder from window.SKRINE_THEME instead of their own address (inc/pretty-urls.php, build.js patches to design.js, hero-immersive.js, smooth-scroll.js)
// define( 'SKRINE_VERSION', '2.22.0' ); // 2.22.0: Alerts: "Related documents (PDF)" field (upload or choose PDFs; listed under the text, also in the live preview); Skrine → Import: "Old site files" copies the PDFs and pictures the content linked to on www.skrine.com into the Media Library and points the links at the copies (inc/importer.php, inc/data.php, inc/alert-tools.php, admin/rows.js, js/alert-page.js, css/article.css)
// define( 'SKRINE_VERSION', '2.23.0' ); // 2.23.0: Sectors: the same easier edit screen as Practice Areas: boxes with examples instead of text formats (Overview, Our Work, and on the disputes side Accolades, Recognition, Matters, hide / also-show lists), Sector page / Disputes tabs, a note on the Disputes tab saying what shows in the Disputes box and what only on the separate disputes page (and whether Dispute Resolution lists it), Advanced settings folded, live preview of the sector page or its disputes page (inc/sector-tools.php, admin/sector-tools.js, inc/sectors.php, admin/news-tools.js)
// define( 'SKRINE_VERSION', '2.23.1' ); // 2.23.1: profiles show the whole overview (bio), not just its opening paragraph
// define( 'SKRINE_VERSION', '2.24.0' ); // 2.24.0: the mock-up changes: hero value lines, Global Reach wording, Cases & Transactions showcase with practice/sector pills, Practice Areas → Sectors link, Careers and Contact wording
// define( 'SKRINE_VERSION', '2.24.1' ); // 2.24.1: the hero grey "Fortitude." survives LiteSpeed CSS Minify
// define( 'SKRINE_VERSION', '2.24.2' ); // 2.24.2: smooth scrolling no longer sticks with the pointer over a sideways carousel
// define( 'SKRINE_VERSION', '2.24.3' ); // 2.24.3: card carousels ignore the pointer while the page glides (no catch over Selected Matters / Insights)
// define( 'SKRINE_VERSION', '2.24.4' ); // 2.24.4: alerts: source links shown as links, not headings in On this page; Outlook safelinks point at the real page
// define( 'SKRINE_VERSION', '2.24.5' ); // 2.24.5: profiles: the bio justified
// define( 'SKRINE_VERSION', '2.24.6' ); // 2.24.6: practice areas: Recognition as dark honour cards instead of laurel badges
// define( 'SKRINE_VERSION', '2.24.7' ); // 2.24.7: deals highlight stays on its row; Recognition cards all one layout
// define( 'SKRINE_VERSION', '2.25.0' ); // 2.25.0: the Dec 2026 directory testimonials (lawyers, practice areas, sectors; Import → Testimonials)
// define( 'SKRINE_VERSION', '2.25.1' ); // 2.25.1: sector with testimonials: photo and quotes as one blended panel
// define( 'SKRINE_VERSION', '2.26.0' ); // 2.26.0: Google Analytics reads the cookie choice from Complianz as well as CookieYes
// define( 'SKRINE_VERSION', '2.26.1' ); // 2.26.1: a footer menu link to #cookie-settings reopens the cookie banner
// define( 'SKRINE_VERSION', '2.26.2' ); // 2.26.2: Complianz's floating Manage consent tab hidden (the footer Cookie settings link replaces it)
// define( 'SKRINE_VERSION', '2.26.3' ); // 2.26.3: Recognition cards re-ordered (directory first, practice area second, Band / Tier / Ranked as a small badge)
// define( 'SKRINE_VERSION', '2.26.4' ); // 2.26.4: Recognition result (Band / Tier / Ranked) as muted text, no pill
// define( 'SKRINE_VERSION', '2.27.0' ); // 2.27.0: new Awards page (/our-story/awards), linked from the home Awards section and Our Story; /profile/award redirects to it
// define( 'SKRINE_VERSION', '2.28.0' ); // 2.28.0: the Awards page from WordPress (Awards → Directories and their honours, editable in wp-admin; Skrine → Import → Awards), its final design (light glass board, honour pages at /our-story/awards/<directory>/<honour>), old skrine.com award addresses to the matching honour
// define( 'SKRINE_VERSION', '2.28.1' ); // 2.28.1: "View all awards" under the home page's Awards heading; Our Story's "See our awards" link added to its saved wording
// define( 'SKRINE_VERSION', '2.28.2' ); // 2.28.2: Awards board rows show only the directory name (accolade line removed)
// define( 'SKRINE_VERSION', '2.29.0' ); // 2.29.0: Social Responsibility as Life at Skrine chapter 04 (Customizer), Awards chapter 05; the home page announcement (pop-up, photo pop-up or bar); Contact: Legal Enquiries email only, payment line removed; new Skrine Dragons intro; award pictures without the tilt; award pages use the site's own header
// define( 'SKRINE_VERSION', '2.29.1' ); // 2.29.1: Global Network body paragraphs justified
// define( 'SKRINE_VERSION', '2.30.0' ); // 2.30.0: Careers: three small photos (editable) in Professional Development and Skrine Awards, one button at the top, wording; Professional Development page; China Desk opens in Mandarin; hero photos in a grid
// define( 'SKRINE_VERSION', '2.31.0' ); // 2.31.0: home page: Chambers 2027 card, 25 individually ranked (Chambers 2027, else Legal 500 2026), "View all awards" under the cards, rolling firm awards removed, loading screen when the page is slow; Life at Skrine: "Archive" on any story; Professional Development talks shown without pages of their own; Sports & Social list (Firm trips … Founders' Day)
// define( 'SKRINE_VERSION', '2.32.0' ); // 2.32.0: Selected Matters shows only the matters typed in (no lawyer profiles, Transaction News or example text; none = no section); Show / Matters to hide / Profile headings boxes removed; sectors get Recognition and Selected Matters
// define( 'SKRINE_VERSION', '2.32.1' ); // 2.32.1: home globe redesigned: a large globe behind the section that zooms in on KL, India and China as you scroll, an even network of routes, frosted veils behind the text; Cases & Transactions arrows clickable again (fix lost in a merge)
// define( 'SKRINE_VERSION', '2.33.0' ); // 2.33.0: Skrine → Partners' write-ups: one click puts the partners' Dec 2026 write-ups into the Practice Areas and Sectors (with Put back); no Insights on Dispute Resolution topics (Commercial, Civil …)
// define( 'SKRINE_VERSION', '2.33.1' ); // 2.33.1: home page: the Firm awards roll (Law Firms of the Year and others) is back, editable in Customize → Home page → Awards
// define( 'SKRINE_VERSION', '2.33.2' ); // 2.33.2: ordinary WordPress pages (e.g. Complianz's Cookie Policy) get their own layout instead of showing the home page
// define( 'SKRINE_VERSION', '2.33.3' ); // 2.33.3: cookie banner: the bottom "Cookie Policy" link hidden (Manage services opens the same page)
// define( 'SKRINE_VERSION', '2.34.0' ); // 2.34.0: practice area and sector pages show only their own Recognition and Selected Matters (the disputes side's only on its disputes page); practice area names with "&" ("Banking & Finance"); Our Work rows open and close smoothly
// define( 'SKRINE_VERSION', '2.34.1' ); // 2.34.1: Recognition on practice area and sector pages in the Firm awards layout (one dark panel, the ranking large on the left, an index on the right, rolling every 2 seconds)
// define( 'SKRINE_VERSION', '2.34.2' ); // 2.34.2: Legal Updates cards without the Alert tag; senior associate cards without the + icon
// define( 'SKRINE_VERSION', '2.34.3' ); // 2.34.3: sectors band on saved Practice Areas pages; Sports & Social stories plain, justified, no paragraph gaps; smooth Our Work opening
// define( 'SKRINE_VERSION', '2.34.4' ); // 2.34.4: Mergers and Acquisitions taken off the practice areas (saved page set to Draft; its address opens Corporate & Commercial)
// define( 'SKRINE_VERSION', '2.34.5' ); // 2.34.5: Professional Liability and Indemnity taken off the practice areas and the Areas of Dispute list (Draft; its address opens Dispute Resolution)
// define( 'SKRINE_VERSION', '2.34.6' ); // 2.34.6: Restructuring and Insolvency with an advisory page and its Disputes side (new write-up; saved page updated once); Overview lines starting with "•" show as a list
// define( 'SKRINE_VERSION', '2.34.7' ); // 2.34.7: Partners' write-ups, second batch for items (1)–(13): quotes and matters from the quotes document, disputes pages share quotes and rankings, Construction & Engineering Disputes and Projects, Infrastructure & Energy as new pages, Corporate / Mergers & Acquisitions as one page, Constitutional, Professional Liability and Corporate & Shareholder Disputes under Dispute Resolution only, old addresses redirected; no flicker when the mouse leaves the quotes
// define( 'SKRINE_VERSION', '2.34.8' ); // 2.34.8: advisory and disputes pages each keep their own quotes; Tax and Revenue new write-up (both sides, own quotes, Legal 500 2026 Tier 2)
// define( 'SKRINE_VERSION', '2.34.9' ); // 2.34.9: new practice area Wills, Probate and Estate Administration (made once on the site); the Probate row of Areas of Dispute opens it
// define( 'SKRINE_VERSION', '2.34.10' ); // 2.34.10: quote band: moving the mouse off it carries on from where it paused (the timer and the bar are not started again); Professional Liability and Indemnity taken out of the Partners' write-ups second batch (it stays removed, as in 2.34.5)
// define( 'SKRINE_VERSION', '2.34.11' ); // 2.34.11 (includes 2.34.10): Selected Matters "Read more" (long matters open in place; softer shadow), Maritime and Shipping Disputes from the (11) write-up (opening line, selected matter, own quotes), home Firm awards label without the years (index.html, js/capabilities-v2.js, css/capabilities-v2.css, tools/practice-seed.js, inc/setup.php)
// define( 'SKRINE_VERSION', '2.34.12' ); // 2.34.12: alert numbered lists: numbers follow the list's own start / item numbers (points saved one list at a time now read 1, 2, 3 instead of 1, 1, 1), and the unnumbered wrapper the editor's indent adds no longer shows an extra "1." (css/article.css)
// define( 'SKRINE_VERSION', '2.34.13' ); // 2.34.13: sector pages with a Disputes side: Our Work points without headings shown as numbered rows (01, 02 …) instead of bullet points
// define( 'SKRINE_VERSION', '2.35.0' ); // 2.35.0: alerts: "List settings" button in the Visual editor: numbering style (1. a. A. i. I. (1) (a) 1) a) or none), start number, a number for one point, indent, gap between number and text, space between points, justified or left-aligned, optionally for every list in the alert (admin/alert-lists-mce.js, inc/alert-tools.php, css/article.css)
// define( 'SKRINE_VERSION', '2.35.1' ); // 2.35.1: Disclaimer, PDPA Notice, Cookie Policy and other plain pages: title, language switch and text on one centred column, smaller title with a red mark and a divider, headings and text from Complianz the same size as the rest, left-aligned text on phones (css/legal.css)
// define( 'SKRINE_VERSION', '2.36.0' ); // 2.36.0: the Archive gets the older alerts of Nov 2018 – Dec 2023 from skrine.com with their full text (993; COVID-19 updates already in the COVID-19 collection left out), next to those of 2024 – 2026 (new design/js/alerts-archive/2018.js – 2023.js; import: Older alerts (Archive), then Old site files (PDFs))
// define( 'SKRINE_VERSION', '2.36.1' ); // 2.36.1: every 2026 alert on the Alerts page: the Jan–Jun 2026 alerts move from the Archive to the current alerts (js/alerts-data.js, js/alerts-full-data.js); the Archive keeps Nov 2018 – Dec 2025; on WordPress the theme's own Jan–Jun 2026 alert posts lose their Archive tick once (inc/setup.php)
// define( 'SKRINE_VERSION', '2.36.2' ); // 2.36.2: Alerts page: no "Archive" label above the months list (alerts.html)
// define( 'SKRINE_VERSION', '2.37.0' ); // 2.37.0: Alerts and Publications in wp-admin: "Archive" / "Restore from the Archive" under each title and as bulk actions (as Life at Skrine), and "Archived" beside archived titles (inc/archive.php)
// define( 'SKRINE_VERSION', '2.37.1' ); // 2.37.1: the "Archive" label above the Alerts months list also gone where the page's wording was saved in WordPress before (css/insights.css; inc/setup.php takes it out of the saved wording once)
// define( 'SKRINE_VERSION', '2.37.2' ); // Alerts page: Older alerts in the Archive button under the months list (above the list on phones)
// define( 'SKRINE_VERSION', '2.37.3' ); // China / India Desk: hero photo kept inside the hero on wide screens; China Desk language pill 中文 first
// define( 'SKRINE_VERSION', '2.37.4' ); // 2.37.4: Partners' write-ups, third batch: disputes pages of (14) Intellectual Property onwards and of the sectors share their Recognition; quotes per the documents (IP, Oil, Gas & Energy, TMT take the practice area's; Aviation disputes: general quotes removed)
// define( 'SKRINE_VERSION', '2.37.5' ); // Alerts page: the Archive button now just reads "Archive"
// define( 'SKRINE_VERSION', '2.37.6' ); // the old Construction, Engineering, Projects and Infrastructure page stays gone; same Key Contacts both sides for Consumer Products and Industrials & Manufacturing
// define( 'SKRINE_VERSION', '2.37.7' ); // sector Disputes button: Aviation and Maritime open their own disputes page, the others Dispute Resolution
// define( 'SKRINE_VERSION', '2.37.8' ); // sector disputes pages (Aviation, Maritime and Shipping): Our Work in the sector design
// define( 'SKRINE_VERSION', '2.37.9' ); // sectors whose Disputes Key Contacts are the same people as their own (Consumer Products, Industrials & Manufacturing): one Key Contacts box beside the overview, not repeated in Our Work
// define( 'SKRINE_VERSION', '2.37.10' ); // home page Individually ranked: Chambers 2027 only (21), its list shows in the Customizer (was empty: % in list defaults), Awards → Individually ranked (home page) link; loading screen kept out of LiteSpeed lazy-load and defer; theme screenshot
// define( 'SKRINE_VERSION', '2.37.11' ); // practice area Disputes button: opens its own disputes page when Dispute Resolution lists it, otherwise Dispute Resolution
// define( 'SKRINE_VERSION', '2.38.0' ); // Alerts > Card pictures: each subject's picture for alert cards set once, several per subject; carousels use an alert's featured image first
// define( 'SKRINE_VERSION', '2.38.1' ); // long Key Contacts lists under the overview; Co-Head on Dispute Resolution; quotes band keeps one height
// define( 'SKRINE_VERSION', '2.39.0' ); // China Desk in one language at a time: 简体 (default) / 繁體 / English; Chinese titles as the main titles; hero numbers line hidden
// define( 'SKRINE_VERSION', '2.39.1' ); // China Desk: 简体 / 繁體 in KaiTi (楷体); icons show again
// define( 'SKRINE_VERSION', '2.39.2' ); // Privacy and Data Protection: the "[To be added later]" line taken out of Our Work
// define( 'SKRINE_VERSION', '2.39.3' ); // China Desk: classic 楷体 webfont (AR PL UKai) for 简体/繁體; English stays in the theme fonts
// define( 'SKRINE_VERSION', '2.39.4' ); // People search: a name search shows only people with that name
// define( 'SKRINE_VERSION', '2.39.5' ); // China Desk: 繁體 converter found behind LiteSpeed; Chinese text 12% larger
// define( 'SKRINE_VERSION', '2.39.6' ); // China Desk: the computer's own KaiTi first (thicker), our Kai copy as fallback; larger section bar
// define( 'SKRINE_VERSION', '2.39.7' ); // China Desk: back to LXGW WenKai (the bolder Kai of 2.39.1), text a size up
// define( 'SKRINE_VERSION', '2.39.8' ); // China Desk: WenKai hosted with the theme (LiteSpeed made Google's copy 13 MB); Noto Serif dropped
// define( 'SKRINE_VERSION', '2.39.9' ); // China Desk: classic 楷体 (AR PL UKai) made heavier and 12% larger, hosted with the theme
// define( 'SKRINE_VERSION', '2.40.0' ); // China Desk: insights as photo cards (Publications look); page title in a heavier Kai
// define( 'SKRINE_VERSION', '2.40.1' ); // China Desk: title really in the +10 Kai (a heading rule outranked it); font files versioned so browsers drop the old thin ones
// define( 'SKRINE_VERSION', '2.40.2' ); // China Desk: more space between the language pill and the title
// define( 'SKRINE_VERSION', '2.40.3' ); // home page: "All Cases and Transactions News" button
// define( 'SKRINE_VERSION', '2.40.4' ); // menu: Alerts → Legal Updates
// define( 'SKRINE_VERSION', '2.40.5' ); // home: Spotlight label → Insights
// define( 'SKRINE_VERSION', '2.40.6' ); // Legal 500 ranked lawyers, footer, Preetha Pillai
// define( 'SKRINE_VERSION', '2.40.7' ); // Legal Updates page name, profiles show all publications and talks
// define( 'SKRINE_VERSION', '2.40.8' ); // profiles: the Memberships group is called Directorships
// define( 'SKRINE_VERSION', '2.40.17' ); // profiles: headings inside Selected experience ("### Compliance"), with "+ Add heading" in wp-admin
// define( 'SKRINE_VERSION', '2.40.18' ); // home announcement: pop-up once, then a corner card; pictures of any shape
// define( 'SKRINE_VERSION', '2.40.19' ); // announcement: Memo / Red panel / Side drawer designs, second button, corner options, delay, every page
// define( 'SKRINE_VERSION', '2.40.21' ); // profiles: sub-points under an item in Credentials (Qualifications, Directorships…)
// define( 'SKRINE_VERSION', '2.41.0' ); // Legal Updates → New pictures: Purchased Images for the sectors and the updates in Insights / the 4 latest (Apply / Put back)
// define( 'SKRINE_VERSION', '2.41.5' ); // China Desk insights: pictures chosen in wp-admin; India Desk: "Legal Updates" as the same photo cards
// define( 'SKRINE_VERSION', '2.41.20' ); // profiles: panel headings stay singular as typed ("Panel Arbitrator", not "Panel Arbitrators")
// define( 'SKRINE_VERSION', '2.41.21' ); // profiles: "Panel memberships" is its own switch and list on each person in wp-admin
// define( 'SKRINE_VERSION', '2.41.19' ); // practice / disputes pages list Legal Updates only by their tags; Dispute Resolution sub-pages show theirs
// define( 'SKRINE_VERSION', '2.41.22' ); // profiles: the Credentials section titled just "Credentials"
// define( 'SKRINE_VERSION', '2.41.23' ); // China Desk: the Chinese language button reads 中文
// define( 'SKRINE_VERSION', '2.41.24' ); // swipe/drag on carousels, bigger polaroids on phones, People tagline
// define( 'SKRINE_VERSION', '2.41.25' ); // China and India Desk: background photo set in the Customizer
// define( 'SKRINE_VERSION', '2.41.26' ); // saved addresses moved to https://www.skrine.com (photos with a stray space repaired)
// define( 'SKRINE_VERSION', '2.41.27' ); // addresses with a space after skrine.com repaired (Careers polaroids, China Desk insights)
// define( 'SKRINE_VERSION', '2.42.0' ); // Skrine → Email & forms: "Email isn't set up yet" tick box: the forms ask visitors to email instead
// define( 'SKRINE_VERSION', '2.42.1' ); // Subscribe and Unsubscribe: the title lines up with the intro text again
// define( 'SKRINE_VERSION', '2.42.2' ); // Legal Updates: of two with the same title, the last-edited copy is shown, and listed once
// define( 'SKRINE_VERSION', '2.43.0' ); // "Email isn't set up yet": the forms say so as soon as the page opens (notice + greyed-out form)
// define( 'SKRINE_VERSION', '2.43.1' ); // Settings → Security: Cloudflare shown as working when Hostinger already passes on the visitor's address
// define( 'SKRINE_VERSION', '2.44.0' ); // Pupil applications: emailed to Fadilah as a letter with the details in a table; test button in Skrine → Email & forms
// define( 'SKRINE_VERSION', '2.45.0' ); // Contact Us enquiry email: details in a table, extras left out; test button in Skrine → Email & forms
// define( 'SKRINE_VERSION', '2.46.0' ); // New subscriber email to BDC: details in a table with the total; returning subscribers too; test button
// define( 'SKRINE_VERSION', '2.47.0' ); // one-time setup tools (Import, Partners' write-ups, Legal Update tags, New pictures) hidden from the menu; Skrine → Settings can show them
// define( 'SKRINE_VERSION', '2.47.1' ); // Legal Update buttons read "Read Articles/Alerts" (list, related cards, home page)
// define( 'SKRINE_VERSION', '2.47.2' ); // Legal Update buttons read "Read Article/Alert" (singular)
// define( 'SKRINE_VERSION', '2.47.3' ); // profile bio: the first paragraph the same width as the rest
// define( 'SKRINE_VERSION', '2.47.4' ); // profile bio: the full width of its column, as the cards below
// define( 'SKRINE_VERSION', '2.48.0' ); // the old China Desk's Chinese alerts: Import / Put back; China Desk-only switch; old Chinese addresses redirect
// define( 'SKRINE_VERSION', '2.48.1' ); // Chinese Legal Updates: authors from the Chinese credit lines (writers and translators), filled in by Import
// define( 'SKRINE_VERSION', '2.48.2' ); // numbered lists as on the old site (a. b. c., starting numbers, indents) for the Chinese alerts and COVID-19 articles; List settings for Archive items
define( 'SKRINE_VERSION', '2.48.3' ); // China Desk cards: each Chinese insight its own picture from Purchased Images (Set / Put back)
// define( 'SKRINE_VERSION', '2.41.18' ); // "Alert(s)" → "Legal Update(s)" across the site and wp-admin (saved pages once, original wording only)
// define( 'SKRINE_VERSION', '2.41.17' ); // Legal Update page: the label at the top is its practice label (first tag); Apply also clears a label that only repeated the old tag
// define( 'SKRINE_VERSION', '2.41.16' ); // Legal Update tags: disputes sub-pages instead of "Dispute Resolution" (suggestions and the tag list)
// define( 'SKRINE_VERSION', '2.41.15' ); // Skrine → Legal Update tags: suggested practice areas, disputes pages and sectors for every Legal Update (Apply / Put back)
// define( 'SKRINE_VERSION', '2.41.14' ); // Deals: drag to reorder in the wp-admin list (Cases & Transactions order)
// define( 'SKRINE_VERSION', '2.41.13' ); // Practice area(s) list: disputes pages read "… Disputes", not "Disputes: …"
// define( 'SKRINE_VERSION', '2.41.12' ); // Legal Updates at /insights/legal-updates (301 from /insights/alerts); every disputes page in the Practice area(s) list
// define( 'SKRINE_VERSION', '2.41.11' ); // News & Events on phones: categories and search first, every story a full card; Related profiles: the role ("Partner") back, no division
// define( 'SKRINE_VERSION', '2.41.10' ); // Sectors page on phones: photo cards (dimmed, white names); Related profiles: name only, no "Partner · Corporate" line
// define( 'SKRINE_VERSION', '2.41.9' ); // home page on phones: no straight edges in the soft background; the two smaller publications as text rows
// define( 'SKRINE_VERSION', '2.41.8' ); // profile overviews: paragraphs split by an empty line in the visual editor show as separate paragraphs
// define( 'SKRINE_VERSION', '2.41.7' ); // the loading screen on every page, not just the home page
// define( 'SKRINE_VERSION', '2.41.6' ); // People page: no "Practice areas" heading on the cards' hover side, the list only
// define( 'SKRINE_VERSION', '2.41.4' ); // People: no previous / next ("2 / 19") in the senior associate pop-up
// define( 'SKRINE_VERSION', '2.41.3' ); // announcement: Memo without its red top edge; text formatting, picture place, width, button look, phones, chosen pages
// define( 'SKRINE_VERSION', '2.41.2' ); // People cards: practice areas on the back shown whole, no "…"
// define( 'SKRINE_VERSION', '2.41.1' ); // sectors with quotes: the whole photo on top (a little shorter), the quotes band underneath (no faded photo behind the quote)
// define( 'SKRINE_VERSION', '2.40.20' ); // profiles: sub-points under a matter in Selected experience ("-- "), + Sub-point / → / ← in wp-admin
// define( 'SKRINE_VERSION', '2.40.16' ); // EUROCHAM / AMCHAM in capitals + EUROCHAM partner line; India Desk Arbitration headings show; China Desk without 繁體
// define( 'SKRINE_VERSION', '2.40.15' ); // Contact: the full office address at the top, and the directions button to the full address
// define( 'SKRINE_VERSION', '2.40.14' ); // People: every practice area on the partner cards uses "&" (sectors too)
// define( 'SKRINE_VERSION', '2.40.13' ); // Our Story: John Skrine's letter, both paragraphs one size
// define( 'SKRINE_VERSION', '2.40.12' ); // the award cards' "lawyers individually ranked" number is counted from their list of people
// define( 'SKRINE_VERSION', '2.40.11' ); // INTA, AIPPI, APAA & LES in one Memberships tab; theme updates no longer undo edits made in WordPress
// define( 'SKRINE_VERSION', '2.40.10' ); // the header lines on inner pages resize and redraw at once, so they are never left cut off part-way across
// define( 'SKRINE_VERSION', '2.40.9' ); // new write-ups: Intellectual Property (Overview), Intellectual Property Disputes (Overview, IP Litigation and Enforcement list), TMT Disputes (Overview): mock-up data, and Skrine → Partners' write-ups (third batch) for WordPress

require get_template_directory() . '/inc/cloudflare.php';      // first: visitors' own addresses behind Cloudflare, before anything reads REMOTE_ADDR
require get_template_directory() . '/inc/pages.php';
require get_template_directory() . '/inc/page-meta.php';
require get_template_directory() . '/inc/menu-default.php';
require get_template_directory() . '/inc/redirect-data.php';
require get_template_directory() . '/inc/topic-map.php';
require get_template_directory() . '/inc/topic-pictures.php'; // 2.38.0: Alerts > Card pictures
require get_template_directory() . '/inc/new-pictures.php'; // 2.41.0: Legal Updates > New pictures (Purchased Images for the obvious spots; Put back)
require get_template_directory() . '/inc/people-list.php';
require get_template_directory() . '/inc/setup.php';
require get_template_directory() . '/inc/content-types.php';
require get_template_directory() . '/inc/data.php';
require get_template_directory() . '/inc/practices.php';
require get_template_directory() . '/inc/sectors.php';
require get_template_directory() . '/inc/archive.php';
require get_template_directory() . '/inc/awards.php';          // the Awards page: Directories and their honours (2.28.0)
require get_template_directory() . '/inc/life.php';
require get_template_directory() . '/inc/home.php';
require get_template_directory() . '/inc/home-settings.php';
require get_template_directory() . '/inc/story-settings.php';
require get_template_directory() . '/inc/china-desk-settings.php';
require get_template_directory() . '/inc/india-desk-settings.php';   // after china-desk-settings.php (shared helpers)
require get_template_directory() . '/inc/contact-settings.php';
require get_template_directory() . '/inc/announcement.php';
require get_template_directory() . '/inc/life-pages.php';
require get_template_directory() . '/inc/careers-settings.php';   // after life-pages.php (shared helpers)
require get_template_directory() . '/inc/page-content.php';
require get_template_directory() . '/inc/page-wording.php';     // after page-content.php: "Page wording" box instead of HTML blocks
require get_template_directory() . '/inc/layout.php';
require get_template_directory() . '/inc/jobs.php';
require get_template_directory() . '/inc/forms.php';
require get_template_directory() . '/inc/seo.php';
require get_template_directory() . '/inc/seo-keywords.php';   // after seo.php
require get_template_directory() . '/inc/alert-seo.php';      // after seo-keywords.php
require get_template_directory() . '/inc/news-seo.php';       // after seo-keywords.php
require get_template_directory() . '/inc/pretty-urls.php';     // clean addresses (/insights/alerts)
require get_template_directory() . '/inc/redirects.php';
require get_template_directory() . '/inc/search.php';
require get_template_directory() . '/inc/alert-tools.php';
require get_template_directory() . '/inc/news-tools.php';
require get_template_directory() . '/inc/event-tools.php';
require get_template_directory() . '/inc/deal-tools.php';        // Deals: practice areas from a list, live preview (2.18.0)
require get_template_directory() . '/inc/practice-tools.php';    // Practice Areas: boxes with examples, tabs, preview (2.19.0)
require get_template_directory() . '/inc/term-tools.php';        // Tags, Topics, Archive lists: no Slug box (2.20.0)
require get_template_directory() . '/inc/sector-tools.php';      // Sectors: boxes with examples, tabs, preview (2.23.0)
require get_template_directory() . '/inc/publication-tools.php'; // Publications: live preview, "Full publication" ticked by itself (2.18.0)
require get_template_directory() . '/inc/publish-checks.php';    // "Before you publish" checklist and length guides on the edit screens
require get_template_directory() . '/inc/person-tools.php';      // People: easier fields and a profile preview (after alert-tools.php: the preview address)
require get_template_directory() . '/inc/job-tools.php';
require get_template_directory() . '/inc/mail-settings.php';    // after forms.php and jobs.php
require get_template_directory() . '/inc/recaptcha.php';        // after mail-settings.php (spam protection for the forms)
require get_template_directory() . '/inc/subscribers.php';      // after mail-settings.php
require get_template_directory() . '/inc/importer.php';
require get_template_directory() . '/inc/partner-writeups.php'; // Skrine → Partners' write-ups: the Dec 2026 write-ups in one click, with Put back (2.33.0; after importer.php)
require get_template_directory() . '/inc/partner-writeups-2.php'; // its second batch: corrections for items (1)–(13), new and removed pages, old addresses (2.34.7; after partner-writeups.php)
require get_template_directory() . '/inc/partner-writeups-3.php'; // its third batch: disputes pages of (14) onwards and the sectors share Recognition, quotes per the documents (2.37.4; after partner-writeups-2.php)
require get_template_directory() . '/inc/china-alerts.php';       // Legal Updates → Chinese alerts (old site): Import / Put back; the China Desk-only switch (2.48.0; after importer.php)
require get_template_directory() . '/inc/legal-update-tags.php';  // Skrine → Legal Update tags: suggested practice areas, disputes pages and sectors for every Legal Update, Apply / Put back (2.41.15)
require get_template_directory() . '/inc/aeo.php';             // AI assistants: firm structured data, /llms.txt, AI crawlers in robots.txt
require get_template_directory() . '/inc/analytics.php';       // Google Analytics 4 (Skrine → Settings → Google Analytics)
require get_template_directory() . '/inc/security.php';        // security headers, XML-RPC off, usernames and versions hidden (Skrine → Settings → Security)
