# Skrine WordPress theme — proof of concept

The new website as a WordPress theme. It loads the design's own CSS/JS, so it looks the same as
`index.html` and the pages in `new design/`, and the content is edited in wp-admin.

## The home page: Appearance > Customize > Home page

The whole home page is edited in the Customizer, with a **live preview** beside the fields; nothing is
public until **Publish** (you can also *Save draft* or *Schedule*). Shortcuts: **Skrine > Home page** in the
admin menu, or the button on the home page's own edit screen. Every field starts with the design's
wording (`content/home-defaults.json`, written by the build from `index.html`).

| Section | What can be edited |
|---|---|
| **Hero** | Background photo (empty = Design 1's painting), photo focus, the line above the headline, the tagline for each value (Wisdom / Fortitude / Ingenuity), the closing line, both buttons, and the award badges (add, remove, reorder, image, description, optional link) |
| **Global Network** | Small label, heading, the write-up beside the Lex Mundi logo, the paragraph under it, and **Memberships & Affiliations** (add, remove, reorder; short name, area, full name, what it is, what it means for clients). The globe and Regional Desks are part of the design. |
| **Cases & Transactions** | Heading, line under it and the button. The deals themselves are in the **Deals** menu: headline, summary, background photo, sector tag, date, value label, figure, unit, words under the figure, practice area(s), lawyers (picked from People), the client and tag in the list, and their order. Add or delete deals there. |
| **In the Spotlight** | Heading only. The cards are always the latest Alerts and the latest Publications (newest first); nothing to pick. |
| **Awards** | Heading and intro; the **lead cards** (badge, directory, big number, list, the optional note and the names that open under it, one per line as `Name \| profile link`); a **View all awards** link under the cards (to the Awards page); and the **individually ranked lawyers** (name, ranking, directory, practice area, cut-out photo, profile link). All add / remove / reorder. |

**Image requirements** (also shown beside each image field):

- Hero background: at least **2400 × 1350 px**, landscape (16:9 or wider), JPG under about 600 KB; the subject
  on the right half, as the headline sits on the left; no words in the picture; leave room round the subject, as
  it zooms in slowly.
- Deal background: at least **1600 × 1000 px**, landscape, JPG under 400 KB.
- Award badges: PNG with a transparent background, about 320 px tall, under 150 KB.
- Individually ranked photos: cut-out PNG (transparent background), at least 400 px tall.

**Loading screen** (2.31.0, `css/loader.css`, `js/loader.js`): while the home page loads, a plain cover in the
page's own colour hides it, so a half-loaded page never flashes. If the page is still loading after 0.6 s, the
Skrine logo shows and fills in red at the pace the page really loads. Nothing to set.

If the Awards lead cards or the individually ranked lawyers were ever changed and published in the Customizer,
that saved version stays after the 2.31.0 update: edit those two lists under **Awards** to show the Chambers 2027
card and the ranked lawyers. Lists never changed there follow the update on their own.

**Individually ranked** (Dec 2026): Chambers Asia-Pacific 2027 only, 21 lawyers (the Legal 500 2026 cards were taken
out). Edit them under Customize → Home page → Awards → *Individually ranked lawyers*, or **Awards → Individually ranked
(home page)** in wp-admin, which opens the same place. The list used to open empty in the Customizer (its photo paths
contain `%20`, and the theme's workaround for WordPress's `%` bug handed the editor a stand-in instead of the list);
list defaults now write `%` as `\u0025` (`inc/layout.php`), so the editor shows every lawyer.

## Home page announcement: Appearance > Customize > Home page announcement

For an important announcement on the home page, such as an office closure. Shortcut: **Skrine > Announcement**.
The preview shows it whenever it is switched on; the top of the section says whether it is showing now, scheduled or over,
and the Dashboard shows a reminder while one is up.

| Setting | What it does |
|---|---|
| **Show the announcement** | On / off |
| **Design** | **Memo** (the chosen design: a clean white sheet; since 2.41.3 without its red top edge), **Red panel** (the brand red, like the Awards band), **Side drawer** (slides in from the right; afterwards a slim red tab on that edge) or **Bar along the bottom of the screen** (quieter; shows the heading, the first line of text and the button). The earlier "Pop-up" and "Pop-up with a picture" read as Memo |
| **Small picture on the bar, small label, heading, text, small line under the text** | The wording. The heading is required; each line of text is a paragraph. An empty small label means no label (2.41.3). The text can use `<strong>bold</strong>`, `<em>italics</em>` and `<a href="contact.html">links</a>`; any other code is removed |
| **Button look (Memo)** | Red text links in capitals (default) or red buttons like the rest of the site (2.41.3) |
| **Where the picture goes** | By its shape (default), always across the top, or always down the left side. On phones it is always on top (2.41.3) |
| **Width of the pop-up** | Compact, Standard or Wide (2.41.3) |
| **Button**, **Second button** | Label and link (optional). A link to another site opens in a new tab. With one button a Close button sits beside it; with two there is no Close button (the ✕ stays) |
| **Picture** and the part to keep | For the picture design only. Any shape, measured when it loads: a wide picture sits across the top, a tall one (a poster) or a square one down the side, shown whole. The part to keep only matters for a very wide picture and the corner card's thumbnail |
| **Start date, End date** | Optional, in the site's time zone. Also checked in the visitor's browser, so a cached page starts and stops on time |
| **How often the full pop-up opens** | **First visit only** or **Every visit**. See below |
| **Corner card** | On or off, bottom right or bottom left, and optional shorter wording (empty: the heading) |
| **Seconds before it opens** | 0 to 10 |
| **Where it shows** | The home page only, every page of the site, or only the pages listed (one address per line, e.g. `careers.html`; `home` is the home page). **Show it on phones too** can be unticked (2.41.3) |

Visitors close it with the ✕, the Close button, Esc, or a click outside the pop-up.

**First visit, then the corner (2.40.18).** With **First visit only**, the full pop-up opens on a visitor's first visit
(and once more whenever the announcement is changed). When it is closed, and on every later visit, the announcement
waits as a small card in the bottom-right corner (label, heading, and the picture's thumbnail if there is one);
clicking the card opens the full pop-up again. The card's ✕ hides it until the visitor's next visit. The bar works as
before: once closed, it stays closed for that visitor until it is changed.

On the design files, `index.html?notice=popup`, `?notice=wide`, `?notice=tall` and `?notice=bar` show a sample, `&style=memo|red|drawer` picks the design (add
`&again` to see a returning visitor's corner card); `&place=top|side`, `&size=compact|wide` and `&buttons=solid` try the 2.41.3 choices. The theme leaves the sample out.

In the Customizer the settings are in short groups: Wording, Buttons, Picture, Size and look, When and how often, Where it shows.

## Our Story: Appearance > Customize > Our Story

Only the **Our values** section is editable; the rest of the page is part of the design (its page content in
Pages is not used). Shortcuts: **Skrine > Our Story**, or the button on the Our Story page's edit screen. The
preview switches to the Our Story page when the panel opens, and every field starts with the design's wording
(`content/our-story-defaults.json`, written by the build from `our-story.html` via `tools/story-editable.js`).

| Section | What can be edited |
|---|---|
| **Our values: heading** | Small label, heading and the line under it |
| **Value 1 / 2 / 3** | For each box: the value (e.g. Wisdom), its opening line, the write-up, and the "What it means for you" line. The box numbers (01–03) and the "What it means for you" label are part of the design. |

## China Desk: Appearance > Customize > China Desk

Every text has an **English** and a **Chinese 中文** field. Where the design shows both languages side by side
(the lines under the title, One-stop, the practice names, Setting up) both are shown; elsewhere the page's
**EN / 中文** switch (in Overview) chooses, and a text filled in only one language always shows. Shortcuts:
**Skrine > China Desk**, or the button on the China Desk page's edit screen. Fields start with the design's
content (`content/china-desk-defaults.json`, from `china-desk.html` via `tools/china-desk-editable.js`).

| Section | What can be edited |
|---|---|
| **Introduction** | The lines under the title. The numbers line above them counts team members, practice areas and insights by itself. |
| **Overview** | Opening line, the parts (heading + text), and the four facts (figure + words) |
| **One-stop legal services** | The services (add, remove, reorder; numbered automatically) |
| **What we do** | Each practice area: Chinese and English name, Chinese and English write-up, lawyers to show (`Name as in People \| 中文名 \| name to show`), the "See the full checklist below" link, the English practice page link |
| **Setting up in Malaysia** | Each card: tag, heading, icon, points (`中文 \| English`, one per line), the note at its foot |
| **Team members** | Name (as in People: links to the profile and uses its photo), Chinese name, role, optional photo |
| **Insights** | Every Alert with Chinese in its title is listed automatically, plus entries kept by hand (title, date, link). An entry with the same title as an Alert replaces it; "What to list" can switch either source off. Year buttons and counts update themselves. |

The section headings, the contact band and "Explore more" are part of the design. An Alert's page address is
made from the Latin letters in its title, so an Alert whose title is all Chinese has no page of its own yet:
on the China Desk it links to the Alerts list (or add a hand-kept entry with the same title and the right link).

## India Desk: Appearance > Customize > India Desk

Everything inside the page is editable (English only); the section bar and "Explore more" are part of the design.
Shortcuts: **Skrine > India Desk**, or the button on the India Desk page's edit screen. Fields start with the
design's content (`content/india-desk-defaults.json`, from `india-desk.html` via `tools/india-desk-editable.js`).

| Section | What can be edited |
|---|---|
| **Introduction** | The line under the title, the desk email (used by "Contact us" and the contact band) and the button label. "5 team members" is counted. |
| **Overview: Who we help** | Small label, heading, opening paragraph, the cards (tag, icon, heading, text), and the heading + paragraph under them |
| **What we advise on** | Small label, heading, the cards (icon, heading, points one per line) |
| **Arbitration in Malaysia** | Small label, heading, paragraph, the numbered points, the statement and the closing paragraph |
| **Team members** | Name (as in People: links to the profile and uses its photo), role, optional photo |
| **Legal & regulatory alerts** | Small label, heading, the alerts (title, date, link; sorted newest first) |
| **Contact band** | Small label and heading |

## Contact Us: Appearance > Customize > Contact Us

Everything inside the page is editable except the form's boxes (their names are what the enquiry handler reads)
and the Google map, which is fixed in the template. Shortcuts: **Skrine > Contact Us**, or the button on the
Contact Us page's edit screen. Fields start with the design's content (`content/contact-defaults.json`, from
`contact.html` and `js/contact.js` via `tools/contact-editable.js`). Where enquiries are emailed is set in
Skrine > Email & forms, not here.

| Section | What can be edited |
|---|---|
| **Top of the page** | Small label, title, paragraph, the quick contacts (small label, text, link; add, remove, reorder) |
| **Enquiry form** | Small label, heading, the note under it, the sentence beside the tick box (the words "Personal Data Protection Notice" become the link to `pdpa-notice.html`), the button label and the thank-you message shown after sending |
| **Who to contact** | Small label; the departments (heading, line under it, details one per line as `Label \| value \| small note`: email addresses and phone numbers are linked, fax numbers are not, words in (brackets) show lighter) |
| **Visit our office** | Small label, heading, the address (small label, first line in bold, the other lines) and the "Get directions" button (label, link). The map cannot be changed. |

## Careers: Appearance > Customize > Careers

Every heading, paragraph, button and photo on the page is editable. Shortcuts: **Skrine > Careers**, or the button on
the page's edit screen. Fields start with the design's content (`content/careers-defaults.json`, from `careers.html`
via `tools/careers-editable.js`), so the page looks exactly as designed until something is changed.

| Section | What can be edited |
|---|---|
| **Top of the page** | Small label, heading, the write-up about Life at Skrine, the line in italics, both buttons, and the **four photos** beside them with their captions |
| **How we look after our people** | Small label, heading, the list (heading + text; add, remove, reorder) |
| **Photo carousel** | The photos and their captions (add, remove, reorder; the strip loops by itself) |
| **01 Professional Development** … **05 Skrine Awards** | Name in the chapter bar, the **large photo** (and its description), the small photos under it (Dragons, Sports & Social, Social Responsibility), the person beside it (Professional Development, chosen from People), the long-service years (Awards), the faint word behind, heading, quote, write-up, row of tags, list, the heading above the recent moments, and the button |
| **Join us** | Small label, heading, write-up; for Lawyer, Pupil, Attachment and Office Support: name, tag, text, note, button, the label above the list, and the list (Pupil, Attachment) |
| **Join us panel** | Small label, heading, text, both buttons |

- **Recent moments** under each chapter are automatic: the **three newest** Life at Skrine stories of that section
  (below). A story ticked "Hide from the list" is left out. A chapter button with an empty link opens its newest story
  (as Skrine Awards does by default).
- **Open roles** under Lawyer and Office Support are the **Jobs** (wp-admin → Jobs, below).
- Photo positions and the `*stars*` marks work as on Professional Development (below).

## Professional Development: Appearance > Customize > Professional Development

Every text and photo on the page is editable; the breadcrumb and the "01 / 04" chapter mark are part of the design.
Shortcuts: **Skrine > Professional Development**, or the button on the page's edit screen. Fields start with the
design's content (`content/professional-development-defaults.json`, from `professional-development.html` via
`tools/life-page-editable.js`), so the page looks exactly as designed until something is changed.

| Section | What can be edited |
|---|---|
| **Top of the page** | Title, the line under it, the **banner photo**, the **pinned photo** and its caption |
| **Our programme** | The **photo** (and its description for screen readers), the **committee head** (chosen from People; their photo in People is used, or choose one), the small label and line beside them, small label, heading, write-up |
| **Three pillars** | Small label, heading, the pillars (heading + text; add, remove, reorder; four sit in one row) |
| **Recent talks** | Small label and heading. The talks themselves: **Life at Skrine** (below) |
| **Explore more** | Small label, heading, the cards (photo, page name, red line, link; they tilt by themselves) |
| **Join us panel** | Small label, heading, text, both buttons (label + link; an empty label hides the button) |

- **Photo position (focal point):** under every photo, click the part that must stay in view; small previews show
  how the page crops it (banner on laptop and phone, the 4:3 frames, the circle). An empty photo keeps the design's.
- **Headings** keep the design's styling: put `*stars*` round the word in red italics (e.g. `Recent *talks*`) or on
  the brush stroke (e.g. `How we keep *growing*`); each heading's help says which. In paragraphs, `**two stars**` is bold.

## Skrine Dragons: Appearance > Customize > Skrine Dragons

Built like Professional Development (the Life at Skrine pages share one set of code: `inc/life-pages.php`, with
`tools/life-page-editable.js`). Shortcut: **Skrine > Skrine Dragons**. Starting values: `content/skrine-dragons-defaults.json`.

| Section | What can be edited |
|---|---|
| **Top of the page** | Title, the line under it, the **banner photo**, the **pinned photo** and its caption |
| **Our crew** | The **photo** (and its description), the **small photos** under it with their captions (add, remove, reorder), small label, heading, the **quote** (empty: none), write-up |
| **On the water** | Not editable: the route of places is part of the design |
| **Race diary** | Small label and heading. The stories themselves: **Life at Skrine** (below), section Skrine Dragons |
| **Explore more**, **Join us panel** | As on Professional Development |

Every photo has its focal point. In the **Race diary** the newest story is featured at the top by default. A story
added from the Race diary section's "add a story" link, or with **Add New Skrine Dragons story** on Life at Skrine
filtered to Skrine Dragons, is filed under Skrine Dragons by itself, so its page carries the "Skrine Dragons" tag.

## Sports & Social: Appearance > Customize > Sports & Social

Built like Skrine Dragons. Shortcut: **Skrine > Sports & Social**. Starting values: `content/sports-social-defaults.json`.

| Section | What can be edited |
|---|---|
| **Top of the page** | Title, the line under it, the **banner photo**, the **pinned photo** and its caption |
| **Work hard, play together** | The **photo** (and its description), the **small photos** under it with their captions, small label, heading, quote (optional), write-up |
| **On the calendar** | Small label, heading, the list (heading + text each; add, remove, reorder; four sit in one row) |
| **Moments** | Small label and heading. The stories themselves: **Life at Skrine** (below), section Sports & Social |
| **Explore more**, **Join us panel** | As on Professional Development |

Every photo has its focal point. In **Moments** the newest story is featured at the top by default; a story added
from the section's "add a story" link (or **Add New Sports & Social story** on the filtered list) carries the
"Sports & Social" tag by itself.

## Social Responsibility: Appearance > Customize > Social Responsibility

Built like Sports & Social (`social-responsibility.html`, chapter 04 of Life at Skrine). Shortcut:
**Skrine > Social Responsibility**. Starting values: `content/social-responsibility-defaults.json`.

| Section | What can be edited |
|---|---|
| **Top of the page** | Title, the line under it, the **banner photo**, the **pinned photo** and its caption |
| **Skrine for the Greater Good** | The **photo** (and its description), the **small photos** under it with their captions, small label, heading, write-up |
| **Our initiatives** | Small label, heading, the list (heading + text each; add, remove, reorder; three sit in one row) |
| **Giving back** | Small label and heading. The stories themselves: **Life at Skrine**, section Social Responsibility |
| **Explore more**, **Join us panel** | As on Professional Development |

## Skrine Awards: Appearance > Customize > Skrine Awards

Built like Sports & Social (`skrine-awards.html`, chapter 05 of Life at Skrine). Shortcut: **Skrine > Skrine Awards**.
Starting values: `content/skrine-awards-defaults.json`.

| Section | What can be edited |
|---|---|
| **Top of the page** | Title, the line under it, the **banner photo**, the **pinned photo** and its caption |
| **Recognition** | The **photo** (and its description), the **small photos** under it with their captions, small label, heading, write-up |
| **How we say thank you** | Small label, heading, the list (heading + text each; add, remove, reorder) |
| **Award days** | Small label and heading. The stories themselves: **Life at Skrine**, section Skrine Awards |
| **Explore more**, **Join us panel** | As on Professional Development |

A story without a featured image shows the trophy photo in the list, so the list never has an empty frame.

## Life at Skrine (wp-admin → Life at Skrine)

The **Recent talks** on Professional Development, the **Recent moments** on Careers, and the stories on Skrine Dragons, Sports & Social, Social
Responsibility and the Skrine Awards. Each story has its own page (`life-story.html?n=<its address>`) with its own
SEO box, **except the talks**: Professional Development lists them as they are (title, date, poster), with no page
of their own and nothing to click; an old talk address opens Professional Development. **Skrine → Import** brings in the 65 stories (22 talks) with their write-ups, photos and galleries
(`seed/life.json`). The pages are drawn by the design's scripts (`js/life.js`, `js/life-story.js`), as before.

| On the site | Edit in the story |
|---|---|
| Title, date | Title, and "Published on" in the Publish box. Each page lists its stories newest first |
| Which page it is on | **Section** (Professional Development, Skrine Dragons, …). Life at Skrine lists can be filtered by section |
| The story at the top ("Latest") | Automatic: the **newest** story. Tick **Featured** to put another one there instead |
| Card photo, and the photo at the top of its page | **Featured image** (landscape, at least 1200 × 630 px; talk posters 1200 × 627) and **Photo position** for the cards (previews show the talk card, the other sections' cards and "More stories"). At the top of the page it is shown whole |
| Write-up | The text editor ("Heading 2" gives a section heading) |
| Photo gallery, videos | **Photo gallery** (shown with two or more photos) and **Videos**: one per line, the YouTube or Vimeo link as copied (watch, youtu.be, Shorts or the embed code all work), shown under the write-up |
| Not listed, page kept | **Hide from the list** (three older stories are imported this way, as on the design) |
| Moved to the Archive | **Archive**: as with alerts and news, it leaves its section page, Careers and search and is listed on the Archive page under **Life at Skrine**, where it still opens its own page (a talk is listed only, as it has no page). Also **Archive** / **Restore from the Archive** under its title in the list, or several at once with Bulk actions. Filter the list by "Archived". The 13 talks from 2024 and 2025 are imported archived |

Add a talk from the **Recent talks** section of the Customizer ("add a talk"), or a race-diary story from Skrine
Dragons' **Race diary** section; either starts in the right section. On Life at Skrine filtered by a section, the
Add New button becomes "Add New (section) story" and does the same. The **Photo gallery** takes the same photos as
News: 4 to 12 recommended (up to 20), each at least 1600 px on the long side (2000 px ideal), JPG under 500 KB. Until the import has run, the pages use the design's own `js/life-data.js` and
`js/life-full-data.js`.

## Practice Areas (wp-admin → Practice Areas)

One entry per practice area. **Add New** creates a practice area: its tile appears on the Practice Areas page
(A–Z) and it gets its own page, `practice-area-v2.html?area=<its address>`, with its own Rank Math box. The pages
are still drawn by the design's script (`js/capabilities-v2.js`), so they look exactly as before; WordPress hands
it the content in the same shape as `js/practice-data-v2.js` (`inc/practices.php`). **Skrine → Import** creates
the 25 practice areas with today's content (`seed/practices.json`, from `tools/practice-seed.js`).

| Field | What it does |
|---|---|
| **Type** | Practice area (advisory) / Disputes practice / Dispute Resolution (the hub) |
| **Accolades** | The quotes band at the top (quote, then "— Source"; up to two shown) |
| **Overview**, **Key Contacts** (people picker), **Our Work** (`## Heading` then one point per line) | As on the page |
| **Recognition** | One badge per line: `Directory Year: Area; Band`, or just the directory |
| **Selected Matters** | (2.32.0) **Only the matters typed in show**, in the order typed (`## Card title` above a matter gives its title; otherwise one is made from the text). Nothing typed: no Selected Matters section. Nothing is taken from lawyers' profiles, Transaction News or example text any more, and the **Show**, **Matters to hide** and **Profile headings that count** boxes are gone |
| **Insights** | Alerts with the listed practice labels and Publications with the listed topics, newest first (up to 10); **Also show** / **Hide** by exact title |
| **Disputes side** | Tick to give the practice area a disputes side: its own title, page address, Overview, Key Contacts, Our Work, Recognition, Selected Matters and Insights. On the practice area's page these appear in the Disputes box and join Recognition, Selected Matters (red cards) and Insights, as now; the disputes page is `practice-area-v2.html?disputes=<address>` |

### Dispute Resolution and the areas of dispute

- **Dispute Resolution** is the Practice Area of the type *Dispute Resolution*: accolades, overview, key contacts,
  recognition, and **Areas of Dispute**, the list on its page. Each row: the name in the list, the page it
  opens (a disputes side, an area of dispute, a practice area page, or *Coming soon*), and optionally its own
  preview text and "matters we handle" (empty: made from that page, as before). Add, delete, reorder.
- **Areas of dispute** that are not part of a practice area (Civil, Commercial; Aviation and Maritime under
  their sectors) are Practice Areas of the type *Area of dispute*, with **Part of** (Dispute Resolution or a
  sector). They have no tile; their page is `practice-area-v2.html?disputes=<address>`.
- Every disputes page (an area of dispute, or a practice area's disputes side) has its own **Accolades**,
  overview, key contacts, Our Work, recognition, selected matters and insights.

The edit screen shows only the fields that apply to the chosen type. Sectors are still data from the design
(`content/practice-base.json`, which also keeps the design's Areas of Dispute list as a fallback). For search
engines and AI crawlers each page also prints its text (overview, Our Work, Key Contacts) into the HTML; the
design's script replaces it.

## Alerts (wp-admin → Alerts)

The Alerts page lists the newest first, as designed. Each alert: title, date (the post date), topic (Alerts →
Topics), series label, short practice label (optional; shown as "<practice> Practice"), authors (chosen from
People), footnotes, and the text, written in the Visual tab, as HTML, or by **Import from Word** (headings,
bold / italic / underline, lists, tables with their colours, shaded boxes, footnotes and images are kept; Word's
own fonts and spacing give way to the site's design), with a live preview beside it. The read time is
estimated from the text (about 220 words a minute); the share buttons and "More alerts" fill themselves.

- **Photo:** the Featured image, shown on the alert's card. **Photo position**: click the part that must stay
  in view; previews show the newest-alert card and the small photo, on laptop and phone. Without a photo, one
  is picked from the topic.
- **Filter (Alerts → Topics):** each topic can be hidden from the Alerts filter or given a position (numbered
  topics first, in order; the rest by how many alerts they have). Renaming a topic renames it in the filter.
- **Practice area(s):** choose from the dropdown (practice areas, disputes pages, sectors), as many as apply; each shows as a chip (× removes it, drag to reorder). They show
  under the title, each linking to its page, and the alert is listed in that practice area's Insights. The import
  ticks them from the alerts' practice labels (`new design/js/alert-practice-links.js`).
- **Authors who leave:** an author who is no longer in People stops being shown, on the alert, in the Alerts list
  and everywhere else alerts appear; with none left, the Author box goes. The note at the end of every alert
  ("This alert contains general information only … kindly contact skrine@skrine.com") is always there.
- **Full text (2.9.0):** all 111 alerts in the design (Jul–Dec 2026) carry their full text, fetched from
  skrine.com (`new design/js/alerts-full-data.js`). An alert opens as a page only when it has text. Running
  **Import** again fills the text of alerts imported earlier with none; text already in WordPress is never replaced.
- **Addresses:** an alert's address is its title (letters, numbers and Chinese characters), cut at 140 characters,
  e.g. `/insights/alerts/2026年马来西亚政府采购法-概览`. Two alerts must not share the same title.
- **Older alerts (2.10.0):** the 661 alerts of Jan 2024 – Jun 2026, with their full text and footnotes, fetched from
  skrine.com on 4 Dec 2026 (`new design/js/alerts-archive/`: `index.js` lists them, `<year>.js` holds the text;
  `design-tools/alert-crawl/archive.js` made them). **Skrine → Import** creates them in the step "Older alerts
  (Archive)", 20 at a time, ticked **Archive**: they are listed in the Archive (filter **Alerts**) and found by
  the site search, not on the Alerts page; each opens as its own alert page. Their text is sent to the browser one
  year at a time, only when one of them is opened (`/skrine-data/alert-archive-text.js?y=<year>`). Untick
  **Archive** on one to move it back to the Alerts page. Topic, practice and authors come from each alert's credit
  line ("Alert by … of the X Practice of Skrine"); about 100 have none (Transaction News aside) and have no topic.
  Links between these alerts and to the current ones open their pages here; links to older alerts (before 2024),
  to PDFs on skrine.com and some pictures in the text still point to www.skrine.com.

## The Archive (wp-admin → Archive)

The Archive page, its sections and their articles, edited in wp-admin. **Skrine → Import** brings in the two
sections (COVID-19 Legal Updates & Guidance, Legal Insights newsletter) and all 640 articles with their text, at
their current addresses. The year rail builds itself.

| To | Do |
|---|---|
| Remove something from the Archive for good | Archive (for an article), or Alerts / Publications / News (for those): **Move to Trash**, then **Delete Permanently** under Trash |
| Add a section below COVID-19 and Legal Insights | Archive → **Sections** → Add: title, line under it, introduction, label on its articles, position. Then add Archive items and tick that section |
| Add a type (a filter button) | Archive → **Types** → Add, e.g. "Brochures"; add Archive items with that Type (no section): each is a row in the Archive's list, opening its text, or its link / PDF. Alerts, Publications and News & Events have their buttons already, shown when they have items |
| Move an alert, publication or news story into the Archive | Tick **Archive** on it: it leaves its page (and the rest of the site), and is listed in the Archive; an alert's or story's own page still opens, marked "Archived" |
| The date rule | Archive → **Settings**: publications and news before this date (1 Jan 2025, as now) are also listed in the Archive while staying on their pages. Clear it to list only what is ticked |

## Publications (wp-admin → Publications)

The Publications page lists the newest first, in year sections (a new year starts its own section with its
line, as designed); the topic, publisher and year filters build themselves from the publications. A
publication has no page of its own: it opens in the pop-up.

Each publication: **title**, **write-up** (the main text; shown in full in the pop-up, which scrolls when long),
optional **summary** (for the "latest publication" at the top; empty = the start of the write-up), **cover**
(Featured image), **date** (the post date), **topic** (Topics, shared with Alerts), **publisher** (type it or
pick one used before; a new one joins the publisher filter by itself), **contributors** (one or more, chosen
from People), and **Full publication**: tick it when there is a link or the original PDF, then choose the PDF
or paste the link; the pop-up shows "Read the full publication". Unticked, it says "The full text is
available from the publisher."

## Sectors (wp-admin → Sectors)

One entry per sector; **Add New** adds a sector to the Sectors page (A–Z) and gives it its own page,
`sector-v2.html?sector=<its address>`, with its own Rank Math box. **Skrine → Import** creates the 11 sectors
with today's content (`seed/sectors.json`). The pages are drawn by the design's script, as before.

| Field | What it does |
|---|---|
| **Header image** | The photo at the top of the sector's page and on the Sectors page |
| **Overview**, **Key Contacts**, **Our Work** | As on the page (Our Work: `## Heading` then one point per line, or one row per line) |
| **Recognition**, **Selected Matters** | (2.32.0) After Our Work, as on a practice area's page: the sector's rankings (one badge each) and its matters (only the ones typed in, in order). With a disputes side, its Recognition and Selected Matters join in (matters as red cards). Each section shows only when something is typed in |
| **Related Practice Areas** | Up to four, picked automatically (the ones sharing the most Key Contacts); tick practice areas to **always show** (they come first) or **never show** |
| **Disputes side** | Tick it and Our Work shows two boxes, **Advisory** (this sector's Our Work and Key Contacts) and **Disputes** (its own Our Work and Key Contacts), with no separate Key Contacts box. Without it, one Key Contacts box. With a disputes overview or Our Work, the disputes side is also its own page (as Aviation and Maritime), with the same fields as a practice area's disputes side, and can be listed under Dispute Resolution |

## People (wp-admin → People)

One entry per person; **Skrine → Import** brings in all 107 (46 partners, 5 consultants, 19 senior associates,
37 associates) with the 51 partner and consultant profiles. The People page and profiles are drawn by the
design's own scripts, from this content.

| For | Fields |
|---|---|
| Everyone | Photo (featured image), name (title), role (Partner / Consultant / Senior Associate / Associate), order, practice areas for search and filters |
| Partners and consultants | Division; overview (the text); email, phone; key practice areas; Experience, Credentials, Publications and talks (each a set of groups with "+ Add" buttons; as text: `## Heading` then one item per line, see below); rankings; client quotes (accolades); **Profile PDF** ("Download profile"; no PDF, no button); **Insights: also show / hide** (by story title; the rest are picked automatically from News & Events talks, speaking events and SkrineCast naming them); **Related profiles: always show / never show** (people pickers; the rest are picked automatically) |
| Senior associates | Key practice areas, qualifications and memberships, shown in their details pop-up |

**Easier fields and a live preview (2.15.0, `inc/person-tools.php`, `admin/person-fields.js`):**

- **Key practice areas** and **Practice areas (search and filters)** are chosen from a list: the practice areas
  first, then the names already used on other profiles. A new name can still be typed (lawyers list specialisms
  that aren't practice pages, e.g. "Medical Negligence"), but a name close to one already used asks first
  ("Employement Disputes" → "Employment Disputes"). A chip spelt differently from the usual name, or with a hidden
  character copied from the old site, says so, with **Use that** to fix it.
- **Experience, Credentials, Publications and talks** are groups (a heading, then its items) with
  **+ Add practice area / group** and **+ Add matter / item**, ↑ ↓ to reorder and × to remove; a group with more
  than 3 items starts folded. **Rankings**, qualifications, memberships and **Insights: also show / hide** (choose
  a story by title; a title with no story is flagged) have one box per item; **Client quotes** a box for the quote
  and one for who said it. Enter in a box adds the next one.
- Each has **See an example**, and **Edit as plain text** for pasting a whole list (the `## Heading` / `— Source`
  text as before). What is saved is that same text, so nothing already filled in needs changing.
- **Preview on the site** (under the details, for partners and consultants): the real profile page drawing the
  unsaved profile, at desktop or phone width, updating as you type. Senior associates and associates have no
  profile page, so there is no preview for them.

## People are chosen, not typed

Every field that names Skrine people is a dropdown of everyone in **People**: Key Contacts, deal lawyers,
alert / publication authors, news people, event speakers (wp-admin), and the home page's ranked lawyers and
award names, the China / India Desk teams and the Professional Development committee head on Professional Development and Careers (Customizer). Someone not in People can't be added: add them to
People first. Names saved earlier that aren't in People (e.g. from the import) stay, marked "Not in People",
until an editor removes them. A short form of a name ("Claudia Cheah") counts as the person it belongs to.

## News & Events

**News & Events** always lists the newest story first (by its "Published on" date). Each story (News → Add / Edit)
has, on one page with a **live preview** (desktop or phone):

| On the site | Edit in the story |
|---|---|
| Tag | **Tag** box: pick one, or type a new one (it joins News → Tags) |
| Date | Publish box > "Published on" > Edit |
| Title, write-up | Title and the text editor. "Section heading (red line)" in the Paragraph menu gives the heading with the short red line (as before a Chinese version) |
| Featuring | **Featuring**: pick people from People (drag to reorder) |
| Main image (top of the story, News & Events cards) | **Featured image**: landscape at least 1600 × 900 px, or portrait at least 1200 px tall; JPG under 500 KB |
| Photo position | **Photo position**: click the part to keep in view; previews show the cropped "More news" cards. The main image is shown whole at the top and on the cards, so portrait photos are never cut there |
| Gallery | **Photo gallery**: 4 to 12 photos recommended (up to 20 is fine), each at least 1600 px on the long side (2000 px ideal), JPG under 500 KB; portrait and landscape can be mixed |

The filter chips are the tags: **News → Tags** to add, rename, hide a tag from the filter, or give it a position
(numbered tags first, the rest by how many stories they have). A tag shows as a chip once a published story has it.

**Visual tab (fixed in 2.14.2):** before 2.14.2 the text editor's Visual tab did not load on News and Upcoming Events
(empty toolbar, the HTML still showing, and `<span data-mce-type="bookmark" … class="mce_SELRES_start">` appearing).
The cause was a double quote in the "Section heading (red line)" style, which WordPress writes into a script without
escaping (`inc/news-tools.php`; it now uses single quotes). Those leftover markers are removed when a story is saved,
so opening an affected story and pressing **Update** cleans it.

## Upcoming Events (wp-admin → Upcoming Events)

Each event gets its own page (`event.html?e=<title as a slug>`), linked from the home page's Upcoming Events and
the Upcoming tab on News & Events. Events list soonest first and drop off by themselves the day after they end;
with none coming up, both places show the "no upcoming events" message. Each event has, on one page with a
**live preview** (desktop or phone):

| On the site | Edit in the event |
|---|---|
| Date panel (day, month, weekday, "In 2 weeks") | **Date**, and **End date** for events longer than a day |
| Red tags | **Type** (e.g. Seminar, Webinar), **Format** (In person / Online / Hybrid), **CPD** |
| Title, time, venue | Title, **Time** (write it as "9:00 am – 12:30 pm" so "Add to calendar" gets the hours), **Venue** |
| Short summary under the title | **Excerpt** |
| About the event | The text editor ("Section heading (red line)" as for News). Left empty, the summary is used |
| What you'll take away | **What you'll take away**: one point per line (optional) |
| Speakers | **Speakers**: pick people from People |
| Photo (optional, shown whole) | **Featured image**: landscape, at least 1600 px wide |
| Register button | **Registration link** (a full address, or a page of this site) and **Registration button** wording. Empty: no button |
| Add to calendar, Share | Automatic |

The "Also coming up" cards under each event are the next three events.

## Before you publish, and length guides (2.16.0, `inc/publish-checks.php`, `admin/publish-checks.js`)

On Alerts, Publications, News, Upcoming Events, People, Deals, Life at Skrine and Jobs, a **Before you publish** box
(top of the right-hand column) lists, as you type, what would make the item not show or look wrong on the site.
Each line has **Show**, which jumps to the field.

- **✖ must be fixed:** Publish / Update stops until it is (no title; an event with no Date, or ending before it
  starts; "Full publication" ticked with no PDF or link).
- **! worth checking:** Publish / Update asks once, with **Publish anyway**. For example: an event that is already
  over (it won't show), no summary, or a Time not written like "9:00 am – 12:30 pm" (Add to calendar needs it); a news
  story with no photo (an empty grey card) or no Tag; an alert with no Topic or practice area, or whose text points
  to footnote 3 when Footnotes has two; a publication with no cover (a broken picture); a partner with no photo,
  email or key practice areas; a "Publish" date in the future (WordPress keeps it hidden until then).
- **Save Draft** is never stopped, and **Import from Word** on Alerts works as before.

**Length guides:** under the title (Alerts, News, Publications) a character count says whether it fits the cards.
The limits were measured on the site's cards at laptop (1280 px) and phone (390 px) width: an alert title fits the
"latest" cards up to 110 characters on a phone and 167 on a laptop; a news title the News & Events cards up to 100;
a publication title its cards up to 95. Under the summary (News, Publications) it says how much the cards show
(they trim the rest with "…" by design). If the card design changes, measure again and update
`skrine_check_lengths()`.

## Page wording in plain boxes (2.17.0, `inc/page-wording.php`)

The design pages that are not edited in Appearance → Customize (Alerts, Publications, News & Events, People,
Practice Areas, Jobs, Disclaimer, PDPA …) no longer open as HTML blocks. Pages → Edit shows a **Page wording** box
instead: one plain box per piece of text (page title, headings, introductions, button and link text …), each with
a "Part of: …" line showing the sentence it belongs to.

- Only the words change: tags, classes, links and pictures stay exactly as the design has them, so the layout
  can't be broken from here. A box left empty keeps its old words.
- Buttons, filter labels and messages (rarely changed) are folded under **Buttons, filters and messages**.
- The legal texts (Disclaimer, PDPA) get a small text editor (paragraphs, headings, bold, italic, lists, links);
  anything else (scripts, styles) is removed on save.
- If someone else saved the page while you had it open, your changes are not kept and a red notice says so
  (nothing is overwritten by mistake).
- **Preview (2.17.1, `admin/page-wording.js`):** above the boxes, the real page with the words on the screen (unsaved),
  at desktop or phone width, updated about a second after you stop typing. Click into a box and the preview scrolls
  to that text and outlines it in red; a message that only shows now and then ("No alerts match your search") is
  named as such. The preview stays at the top of the screen while the boxes scroll under it. Only someone who can
  edit the page sees it (the page is posted the words with the screen's nonce), marked "Preview · not published".
- Administrators keep **Advanced: edit the HTML** at the bottom of the box (the old block editor).
- An empty page starts from the design's wording (`content/<slug>.html`), as before.
- Home, Our Story, China / India Desk, Careers, Life at Skrine pages and Contact are unchanged (Appearance → Customize).

## Deals, Events, Alerts and Publications: fewer ways to get it wrong (2.18.0)

- **Deals** (`inc/deal-tools.php`, `admin/deal-tools.js`): **Practice area(s)** is picked from a list (the site's
  practice areas, then names used on deals before) and shown as chips you can reorder or remove, instead of typing
  names with " · " between them. A name written differently from a listed one ("intellectual property") becomes the
  listed one; a new name can still be added, with a "check the spelling" note. Still saved as "A · B".
  **Sector tag** and **Sector (list)** suggest the values used before. **Date line (old)** shows only on a deal
  that still has one. **Preview on the site**: the home page's Cases & Transactions box with the deal (unsaved)
  shown first and held still, desktop or phone.
- **Events** (`admin/event-time.js`): **Time** is set with a start and an end time picker; the box is filled in
  as "9:00 am – 12:30 pm", the way "Add to calendar" reads it, and an end before the start is flagged. A time typed
  by hand before (e.g. "Morning session") is kept as it is, with "Use the time pickers".
- **Alerts** (`admin/alert-footnotes.js`, `admin/alert-footnotes-mce.js`): a **Footnote** button in the text
  editor (Visual and Text tabs). Put the cursor where the number goes, press it, type the footnote: the number goes
  into the text, the footnote into the Footnotes field, and all footnotes are numbered again in the order they
  appear (one added in the middle moves the later ones along with their footnotes). **Fix footnote numbers** under
  the Footnotes field does the same after a number is deleted; a footnote no number points to is kept at the end
  of the list and named. The format is the one **Import from Word** writes, so the import and the page work as
  before. **Short practice label** left empty now uses the first practice area chosen (inc/data.php).
- **Publications** (`inc/publication-tools.php`, `admin/publication-tools.js`): choosing a PDF or pasting a link
  ticks **Full publication**, emptying it unticks it (it can still be unticked by hand). **Preview on the site**:
  the Publications page with the publication (unsaved) outlined, in date order; **Pop-up** shows the window
  visitors get when they click it.

## Partners' write-ups, second batch: items (1) to (13) (2.34.7)

On **Skrine → Partners' write-ups**, below the first batch. Only items (1) Arbitration to (13) Insurance of the documents and the Dispute Resolution sub-practices; (14) Intellectual Property onwards and the sectors are not touched (a colleague does those).

| Rule | |
|---|---|
| Write-up (overview, Our Work, Key Contacts) | From the main document, "Practice Area Selected Experience Quotes". |
| Quotes and Selected Matters | From "Practice areas quotes and selected matters". Where it says "From main practice area" or "See main practice area document", from the main document. |
| A practice area's disputes page | Shares the practice area's quotes and rankings (the documents list them once, for both sides). Its matters: its own Disputes Selected Experience if the document gives one (Banking), else the practice area's (Competition). |
| Dispute Resolution sub-practices that are not practice areas of their own | No quotes, no Recognition, no Insights (Commercial, Civil, Constitutional, Corporate & Shareholder Disputes, Professional Liability). |

What the batch does:

| Page | Change |
|---|---|
| Arbitration | Quotes as in the quotes document (the "fast, professional" quote is there twice: shown once). |
| Banking & Finance | Disputes page: the same 3 Chambers quotes and the same rankings as the main page. |
| Competition & Antitrust | All 5 matters on both pages; the disputes page gets the same quotes and rankings. |
| Construction & Engineering Disputes | **New page** (disputes-only: in Practice Areas and in Dispute Resolution): write-up, 4 contacts, 11 quotes, matters under their sub-headings (card titles), rankings with Band / Tier. |
| Projects, Infrastructure & Energy | **New page**: write-up, Richard Khoo and Rachel Chiah, 5 quotes, 5 matters. |
| Construction, Engineering, Projects and Infrastructure | Old page: **to the Bin**. Its address opens Construction & Engineering Disputes. |
| Corporate / Mergers & Acquisitions | One page (the Corporate & Commercial one, renamed): full write-up, 8 matters, 6 quotes, Band 2 / Tier 1, no Disputes side. Mergers & Acquisitions goes **to the Bin**; its address opens this page, and its Insights show here. |
| Corporate & Shareholder Disputes | **New** Dispute Resolution sub-page (write-up and 3 contacts). |
<!-- (2.34.10: Professional Liability taken out, see below) | Constitutional & Administrative Law, Professional Liability & Indemnity | Now Dispute Resolution sub-pages only (no tile on Practice Areas), no quotes; 5 matters each; Professional Liability's write-up from the document. | -->
| Constitutional & Administrative Law | Now a Dispute Resolution sub-page only (no tile on Practice Areas), no quotes; 5 matters. |
| Insurance & Reinsurance | No quote on the main page (the document has none yet); the Benchmark quote stays on its disputes page. |

**Put back the second batch** deletes the new pages, brings the removed ones back as they were, and restores every box, the Areas of Dispute list and the old addresses. Put back the second batch before the first. Pages in the Bin can be emptied later (Practice Areas → Bin) once everyone is happy.

Also: the quotes band no longer flickers when the mouse leaves it. The data is `src/seed/partner-writeups-2.json`.

## Partners' write-ups, third batch: disputes pages from (14) onwards and sectors (2.37.4)

Skrine → Partners' write-ups → **Third batch** (under the second). It makes the disputes pages of (14) Intellectual
Property onwards and of the sectors work the same way as items (1) to (13):

| Disputes page | Change |
|---|---|
| Intellectual Property, Oil, Gas & Energy, TMT | Quotes: the practice area's (the quotes document says "From main practice area"; the main document gives the Disputes part none of its own). Recognition: the practice area's. |
| Real Estate | Recognition: the practice area's. Its own Benchmark quote stays (the main document gives the Disputes part its own). |
| Maritime & Shipping (sector) | Recognition: the sector's. |
| Aviation (sector) | The 11 general Dispute Resolution quotes removed (the document: none for Aviation yet). |

Tax and Restructuring already matched. Only these boxes change (no pages are made or removed); **Put back the third
batch** restores them. Code: `src/inc/partner-writeups-3.php`; data: `src/seed/partner-writeups-3.json`.

## Sectors with quotes: the whole photo on top (2.41.1)

A sector with quotes in its **Accolades** box (today Maritime and Shipping, and Consumer Products) used to show one banner: the quote in front of a faded copy of the sector's photo. Now it looks like the other sectors: the **Header image** whole at the top (a little shorter, so the Overview is not pushed far down), and the quotes in their own band underneath. Sectors without quotes are unchanged. Adding or removing quotes in Accolades switches a sector between the two by itself.

## New pictures for the sectors and the Legal Updates people see first (2.41.0)

**Legal Updates → New pictures** puts pictures from "Purchased Images" in the places visitors see straight away, without going deep into the site:

- **Sectors (12):** the picture shown when you hover a sector on the Sectors page. It is the sector's **Header image**, so the photo at the top of the sector's own page changes too.
- **Legal Updates (107):** the updates shown in the **Insights** at the bottom of the practice area and disputes pages, and the **4 latest** at the top of the Legal Updates page (as on the live site in December 2026). Each gets its own picture as its **Featured image**, so it shows the same picture wherever it appears (home page and profiles too).

Each picture was chosen for the update's title and subject, and no picture is used twice. The publications in Insights keep their own book covers. An update that already has a Featured image chosen by an editor is left as it is ("Has its own picture: kept").

How to use it: upload the theme, open **Legal Updates → New pictures**, check the list (each row shows the new picture), and press **Apply the new pictures**. It adds the pictures to the Media Library and sets them a few at a time; keep the page open until it says Done (a few minutes). Then purge the cache (LiteSpeed Cache → Toolbox → Purge All).

**Undo:** the old pictures are saved before anything changes. **Put back the old pictures** restores them all (sectors' header images, updates' featured images and photo positions). The new pictures stay in the Media Library, so Apply again is quick.

Updates published later get the usual subject picture (or a Featured image you choose); they are not part of this list.

Files: `inc/new-pictures.php` (the screen), `seed/new-pictures.json` (which picture for which sector / update, with the original Adobe Stock file name), `new-pictures/` (the pictures, resized for the web: sectors 2000–2400 px wide, updates 1600 px, all under 480 KB).

## Privacy and Data Protection: a "to be added later" line taken out (2.39.2)

In the main document, Privacy and Data Protection's Our Work has a line marked **[To be added later]**: "HRD Corp claimable DPO and data protection training programmes offered through Skrine Services PLT." The Partners' write-ups (first batch) brought it in as written, so it showed on the site with the note. Now:

- once, when 2.39.2 is uploaded, that exact line is taken out of the page's Our Work box (`inc/setup.php`); nothing else in the box changes;
- the first batch's data no longer has it (`seed/partner-writeups.json`), so the batch does not offer to put it back.

When the programmes are ready, type the line (without the note) back into Practice Areas → Privacy and Data Protection → Our Work, under "Data Protection Officer (DPO) Advisory and Training".

## Key Contacts under the overview, Co-Head titles, quotes band height (2.38.1)

- **A long Key Contacts list goes under the overview.** On a page with more than 12 Key Contacts (today Dispute Resolution, 28, and Commercial Disputes, 16), the list no longer sits in the side box, which ran far below the overview and left a large gap. The overview takes the full width and Key Contacts follows it, the full width, four people per row (three, two, then one on smaller screens). Pages with 12 or fewer keep the side box. Nothing changes in wp-admin.
- **Co-Head on Dispute Resolution.** On the Dispute Resolution page only, Ivan Loo and Preetha Pillai show **Co-Head** instead of Partner; everywhere else (their profiles, other pages) they stay Partner. This is set in the code, not in wp-admin (the Key Contacts box is a people picker): `new design/js/capabilities-v2.js`, `PAGE_ROLES` (page address → name → title). To change it or add another page, edit that list.
- **The quotes band keeps one height.** The band at the top of a practice area, disputes or sector page now takes the height of that page's longest quote (at the current screen width), so it no longer grows and shrinks as the quotes change. Shorter quotes sit in the middle of the band. It is measured again when the window is resized.

Code: `new design/js/capabilities-v2.js` (`body()`, `teamList()`, `quoteBand()`), `new design/css/capabilities-v2.css` (`.cv2-team-wide`).

## Practice area Disputes button: own disputes page or Dispute Resolution (2.37.11)

The same as sectors (2.37.7), now on practice area pages: the button at the bottom of the **Disputes** box (Our Work) opens the practice area's own disputes page (e.g. "Explore our Banking & Finance Disputes practice") when that page is in the Dispute Resolution list, otherwise Dispute Resolution ("Explore our Dispute Resolution practice"). Today all nine practice areas with a Disputes side have their page in the list (Banking and Finance, Competition and Antitrust, Insurance and Reinsurance, Intellectual Property, Oil, Gas and Energy, Real Estate, Restructuring and Insolvency, Tax and Revenue, TMT). It follows the list by itself. Code: `new design/js/capabilities-v2.js` (practice area page, `ownDRp`).

## Sector disputes pages: Our Work in the sector design (2.37.8)

The disputes page of a sector (Aviation Disputes, Maritime and Shipping Disputes, opened from Dispute Resolution's list) now shows **Our Work** the same way as a sector without a Disputes side: the sector's layout (each heading with its points under it), not the practice area rows that open and close. Practice areas' disputes pages (e.g. Banking & Finance Disputes) are unchanged. Nothing changes in wp-admin: the same Our Work box is used. Code: `new design/js/capabilities-v2.js` (disputes page, `isSector`).

## Sector Disputes button: own disputes page or Dispute Resolution (2.37.7)

On a sector page, the button at the bottom of the **Disputes** box (Our Work) now goes:

| Sector | Button | Opens |
|---|---|---|
| Aviation, Maritime and Shipping | Explore our Aviation Disputes practice (etc.) | the sector's own disputes page (the one Dispute Resolution's list opens) |
| Automotive, Industrials & Manufacturing, Consumer Products | Explore our Dispute Resolution practice | Dispute Resolution (they have no disputes page there) |

It follows the Dispute Resolution list (Practice Areas → Dispute Resolution → list of areas): if a sector's disputes page is added to or taken off that list, its button changes by itself. Code: `new design/js/capabilities-v2.js` (sector page, `ownDR`).

## New write-ups: Intellectual Property, IP Disputes, TMT Disputes (2.40.9)

Added to the **third batch** (Skrine → Partners' write-ups): Intellectual Property's Overview; Intellectual Property
Disputes' Overview and its *IP Litigation and Enforcement* list (Brand Protection and Online Enforcement unchanged); TMT
Disputes' Overview. The button offers **Apply the third batch (2)**; each change shows Now / After first, and **Put back**
still undoes the whole batch. The mock-up has the same text (`new design/js/practice-data-v2.js`).

## The old Construction page stays gone; one contact list for two sectors (2.37.6)

- **Old "Construction, Engineering, Projects and Infrastructure" page.** It was replaced (second batch) by *Construction and Engineering Disputes* and *Projects, Infrastructure and Energy*, but it came back after an import: the import did not look in the Bin, so it made the page again. Now:
  - the page is switched off in the theme data (`new design/js/practice-data-v2.js`, entry kept and commented out, with its disputes side and its Dispute Resolution row);
  - the import also looks in the Bin (`inc/importer.php`, `skrine_seeded_post`), so **anything you move to the Bin stays deleted**;
  - once, when 2.37.6 is uploaded, the copy that came back goes to the Bin (`inc/setup.php`). Its old address still opens Construction and Engineering Disputes.
- **Consumer Products and Industrials & Manufacturing.** The document gives one contact list for each (not split into Advisory and Disputes), so the Disputes box shows the same people. Consumer Products' disputes page also gets the sector's Benchmark quote. These are in the **third batch** (Skrine → Partners' write-ups): the button offers **Apply the third batch (2)**; Put back still undoes the whole batch.
- (2.37.9) When a sector's Disputes Key Contacts are the same people as its own Key Contacts (as here), the sector page shows **one** Key Contacts box beside the Overview, as on Fintech, and Our Work's Advisory and Disputes boxes no longer repeat them (`js/capabilities-v2.js`). Different people on the Disputes side keep the two boxes.
- From the quotes document: Dispute Resolution lists Aviation and Maritime and Shipping, not Automotive, Industrials & Manufacturing or Consumer Products (those show their disputes work on the sector page only).

## Sector Our Work: numbered rows (2.34.13)

On a sector page with a Disputes side, Our Work has an Advisory box and a red Disputes box. Points typed without
`## ` headings used to show as plain bullet points. They now show as numbered rows: a large number (01, 02 …) and a
thin line between rows (red numbers in the grey box, white in the red one). The wording is not changed. Points under
`## ` headings keep the expandable rows, as on the practice area pages. Sectors without a Disputes side keep their
own layout. The styles are at the end of `new design/css/capabilities-v2.css`.

## Quotes band carries on after a pause (2.34.10)

Pointing at the quotes band pauses it (the quote stays, the red bar stops). Moving the mouse off now carries on from
where it stopped: the bar continues and the next quote comes when the bar is full. Before, the bar and the 7-second
timer started again from zero.

Also in 2.34.10: **Professional Liability and Indemnity is taken out of the second batch.** It stays removed, as in
2.34.5 (Draft; its address opens Dispute Resolution). The batch no longer changes it, its Areas of Dispute row, or its address.

## Each page shows its own matters, "&" in names, smooth Our Work (2.34.0)

| What | How it works now |
|---|---|
| Selected Matters and Recognition | A practice area page (e.g. Banking & Finance) shows only its own (advisory) matters and rankings. The Disputes tab's matters and rankings show only on the disputes page, the one opened from Dispute Resolution → Areas of Dispute. Sectors work the same way. |
| "&" in names | Practice area names, and their disputes pages, show "&" instead of "and" everywhere on the site: page titles, lists, Areas of Dispute, browser tab, Google, alert and deal tags, lawyer profiles and the People page. Nothing to retype: wp-admin keeps "and", and a new page typed with "and" shows "&" by itself. Sector names keep "and". |
| Our Work | The rows (and Expand all) open and close with a smooth slide instead of a jump. |

## Partners' write-ups: one click (2.33.0)

**Skrine → Partners' write-ups** puts the partners' December 2026 write-ups into the site in one click. The text comes from "Practice Area Selected Experience Quotes - 15122026" (the write-ups); the quotes and Selected Matters come from "Practice areas quotes and selected matters", which wins where the two differ.

| What | How |
|---|---|
| Before you click | The screen lists every page and the boxes that will change. Click a box name to see the wording now and after. Pages it cannot find are skipped and listed at the top. |
| Apply | Writes only the boxes listed (Overview, Our Work, Key Contacts, Selected Matters, Accolades, Recognition, and the same on the Disputes side). Everything else on the page stays. White-Collar is renamed "White-Collar Defence" (same address). |
| Recognition | Replaced where the document gives rankings. Otherwise emptied, so the section is hidden. Banking ("as per new website") keeps what it shows now. |
| Employment, International Trade | One page each (the Disputes side is switched off). Their rows in the Areas of Dispute list now open the practice area page. |
| Areas of Dispute list | Adds "Competition and Antitrust" after Commercial. |
| Put back | Undoes everything: the old wording, titles and list come back. Edits made to those boxes after Apply are lost, so use it soon or not at all. |
| After either button | Purge the cache: LiteSpeed Cache → Toolbox → Purge All. |

Not in this import (waiting for the partners): Corporate + M&A, Construction, Restructuring, Wills & Probate, Media and Entertainment, the "[BDCS Team to insert]" items.

The data is `src/seed/partner-writeups.json`. Dispute Resolution topics (Commercial Disputes, Civil Disputes …) no longer show an Insights section.

## Selected Matters and Recognition: only what is typed in (2.32.0)

- **Practice areas, Dispute Resolution topics and sectors** show under **Selected Matters** only the matters typed
  into that entry, in the order typed. The disputes side's typed matters join in turn as red cards. If none are
  typed, the page has **no Selected Matters section**. Nothing comes from lawyers' profiles, Transaction News or
  example text any more (`addMatters()` in `js/capabilities-v2.js`; the old code is kept, switched off).
- Card titles: typed with `## Card title` on the line above a matter, otherwise made from the matter's words.
- Removed from the edit screen, because they no longer do anything: **Show** ("Mine first…" / "Only mine"),
  **Matters to hide** and **Profile headings that count (advanced)**, for both sides. Values already saved stay in
  the database, unused.
- **Sectors** get **Recognition** and **Selected Matters** boxes on the "Sector page" tab. They show after Our
  Work, before Related Practice Areas, each only when filled in. Recognition already hid itself when empty on
  practice areas; sectors now do the same.
- Mock-up: the same script, so its pages show Selected Matters only where `js/practice-data-v2.js` has typed matters.

## Practice Areas: an easier edit screen (2.19.0)

`inc/practice-tools.php`, `admin/practice-tools.js` (and `admin/person-fields.js`, shared with People).

- **Type** is a short dropdown (Advisory practice, Disputes-only practice, Dispute topic); what the choice means is
  shown under it. **Dispute Resolution** is offered only on the entry that already is it, so a second one can't be
  made by mistake (saving accepts only the types offered).
- **Boxes instead of text formats**, each with **See an example** and **Edit as plain text**: Overview (a box per
  paragraph), Our Work (an area of work and its points), Matters you add (an optional card title and the matter),
  Recognition (Directory, Year, Ranked for, Band / tier, with suggestions), Accolades (quote and source), and the
  Matters to hide / Insights also show / hide lists (Insights: titles picked from the alerts and publications).
  What is saved is the same text as before; checked on all 27 practice areas (432 fields: the same, apart from
  double spaces made single).
- **Tabs:** "Practice page", and "Disputes page" once **Disputes side** is ticked. **Show advanced settings** opens
  the fields needed rarely: the disputes page address, profile-heading words, the "note when empty" lines and how
  Insights are picked (alert labels, publication topics).
- **Preview on the site:** the practice area's page (or its disputes page; a dispute topic's own page) with what is
  on the screen, unsaved, desktop or phone. It follows the tab. A new practice area needs saving as a draft once
  first (the page's address comes from its name); a draft is shown in its own preview (2.19.1: it said "Practice
  area not found", as the page is built from published practice areas only), and not on the site until published.
- **Before you publish:** no Overview, no Key Contacts, empty Our Work, a disputes side with nothing on it, or (on
  Dispute Resolution) an empty Areas of Dispute list. **Show** opens the right tab.

## Sectors: an easier edit screen (2.23.0, `inc/sector-tools.php`, `admin/sector-tools.js`)

The Sector screen now works like Practice Areas (2.19.0):

- **Boxes instead of text rules.** Overview has one box per paragraph; Our Work has a box for each area of work with "+ Add point" (no more `## ` lines). On the Disputes tab, Accolades, Recognition, Matters and the hide / also-show lists get boxes too. Each has "See an example" and "Edit as plain text". What is saved is the same text as before, so the pages read it the same way. An area of work with no points stays a label over the areas after it, as before.
- **Two tabs:** "Sector page" and, once "Disputes side" is ticked, "Disputes".
- **A note at the top of the Disputes tab** says what shows where: Our Work and Key Contacts go in the red Disputes box on the sector page; everything else (title, Accolades, Overview, Recognition, Selected Matters, Insights) only on the separate disputes page. It also says whether that page exists (it needs an Overview or Our Work) and whether Dispute Resolution → Areas of Dispute lists it (if not, nothing links to it, with a link to Practice Areas).
- **Advanced settings, folded:** page address, Disputes photo (not shown at the moment: the disputes pages use the quotes band), the "note when empty" lines, profile-heading words and how Insights are picked.
- **Preview on the site:** the sector page, or its disputes page, with what is on the screen (unsaved), desktop or phone. A draft sector can be previewed once saved.

## Alerts: "On this page" sections and automatic footnote numbers (2.20.0)

`admin/alert-sections.js`, `admin/alert-footnotes.js`, `admin/alert-footnotes-mce.js`, end of `inc/alert-tools.php`.

- **Section headings.** The alert page lists the alert's section headings (`<h2>`) under "On this page" when there
  are 2 or more. In the alert editor the Paragraph menu now has only *Paragraph*, *Section heading (listed in On this
  page)* and *Sub-heading*, and the toolbar has a **Section heading** button (Text tab: "section heading"). Section
  headings are drawn as on the site (short red line). Text already using Heading 4-6 is left as it is.
- **"On this page" box** (right-hand column): lists the sections as the site will, updated as you type; click one to
  jump to it. It says when the list won't show (fewer than 2), and points out lines that look like headings (a bold
  line on its own, an old "Heading 1"), with **Make section heading** / **Change now** buttons.
- **Tidy-up when saving** (Save Draft, Publish, Update, and the preview): "Heading 1" becomes a section heading, empty
  headings are removed, and footnotes are numbered 1, 2, 3… in the order they appear in the text. The "Fix footnote
  numbers" button is gone; a note appears under Footnotes only when numbers are out of order or a footnote lost its
  number ("Fix now" does it at once). Nothing changes when everything is already in order.
- **Before you publish:** a long alert (600+ words) with fewer than 2 section headings gets a warning.
- **Import from Word** is unchanged: Word's Heading 1 already becomes a section heading, and its footnotes are
  already in order, so saving leaves them as they are.

### Tags and Topics: no Slug box (2.20.0, `inc/term-tools.php`)

On Topics (Alerts, Publications), Tags (News & Events) and the Archive's Collections and Types, the Slug box, Quick
Edit's Slug and the Slug column are hidden. WordPress makes the slug from the Name when one is added; renaming keeps
the old slug, so nothing that relies on it (the Archive groups items by it) breaks.

## Other pages

| Page / content | Edit in |
|---|---|
| **Alerts** list page and each alert's page | **Alerts** menu: title, article (headings become "On this page"), summary, topic, series label, practice, authors, footnotes, optional photo |
| Publications, News, Upcoming Events, People, Jobs, Life at Skrine stories | Their own menus (News, Upcoming Events, Life at Skrine and hiding a job: see above) |
| Other pages' wording | Pages > (page) > Edit: one Custom HTML block per section |
| Menu | Appearance > Menus |
| Footer | Appearance > Customize |

Layout, colours, fonts and animations stay in the code, so edits can't break the design.

The Alerts pages are drawn by the design's own `alerts.js` and `alert-page.js`; WordPress hands them the
alerts in the same shape as `alerts-data.js` / `alerts-full-data.js` (see `inc/alerts.php`). The small
adjustments the build makes to the theme's copies of the scripts are in `build.js` (`patch(...)`, and the
home.js path fixes) and `tools/js-patches.json`; the build stops if a script has changed so a fix no longer fits.
The home page's editable spots are found in `index.html` by `tools/home-editable.js`.

## Clean addresses (`inc/pretty-urls.php`)

The site uses addresses like `/insights/alerts`, `/practice-areas/banking-and-finance` and
`/careers/life-at-skrine/skrine-awards`, not `alerts.html`. The design still links to `x.html?…`, and the theme turns
those links into clean addresses:

- in the page WordPress sends (what search engines read)
- in the browser, for links the scripts draw

An old `.html` address gets a permanent (301) redirect, and the old skrine.com addresses redirect straight to the
clean ones. On an item page (`/insights/alerts/<alert>`) the design's scripts get the item from
`window.SKRINE_QS` instead of the address's `?a=…`; `build.js` patches `location.search` in the theme's copies.
The design's earlier page versions (`capabilities.html`, `practice-area.html` …) lead to the latest one.

All addresses are in one list at the top of `inc/pretty-urls.php`. After changing it, save **Settings → Permalinks**
once. Permalinks must not be set to "Plain".

## AEO: AI assistants (2.13.0, `inc/aeo.php`)

Answer engine optimisation makes the site easy for AI assistants (ChatGPT, Perplexity, Google's AI Overviews,
Claude) to read, quote and cite.

- **Who Skrine is, on every page.** The structured data describes Skrine as a LegalService (a law firm):
  - founded 1 May 1963
  - address, phone and fax
  - email and LinkedIn, from Appearance → Customize → Skrine footer
  - member of Lex Mundi
  - each practice area, with its page

  With Rank Math this replaces Rank Math's own organisation or person (its "Local SEO" settings). The firm's facts are in `skrine_aeo_firm()`.
- **Each page's own subject:**
  - Practice area and sector pages are described as a Service provided by Skrine in Malaysia.
  - Partner and consultant profiles are described as a Person: role, division, key practice areas, email, photo, and works for Skrine.
  - Ordinary pages lose Rank Math's default Article, which named the WordPress user who posted the page as its author.
  - Alerts and news keep their own Article (`inc/alert-seo.php`, `inc/news-seo.php`).
- **`/llms.txt`.** A plain guide to the site for AI tools, made from WordPress and refreshed when content changes:
  - a short description of the firm and its office
  - key pages
  - practice areas and sectors, each with its first paragraph
  - partners and consultants, with their areas
  - the 60 latest alerts

  All entries link to their clean addresses.
- **AI crawlers in robots.txt.**
  - Answer bots (OAI-SearchBot, ChatGPT-User, PerplexityBot, Claude-SearchBot …) fetch a page to answer a question and cite it. They are always allowed.
  - Training bots (GPTBot, ClaudeBot, Google-Extended, CCBot …) copy pages for training future models. They follow **Skrine → Settings → AI crawlers**: allowed for now, and can be switched to blocked. Google Search is not affected either way.
  - While "Discourage search engines" is ticked (staging), robots.txt is left as WordPress has it.
  - If the host serves a `robots.txt` file of its own, WordPress's version (and this section) is not used.

### AEO additions (2.14.0)

From the AI Share of Voice report (`new design/files/Skrine_AI_Share_of_Voice_2026-09-24.pdf`): AI assistants name Skrine
on broad "best law firm" questions (89%) but rarely on specific ones (21%), and never for employment law; they quote
chambers.com and legal500.com most.
- **Common Questions: mock-up only (2.14.1).** The practice area pages of the design (`new design/`) show them, from
  `new design/js/practice-faq.js` (drafts for the lawyers to check). The theme has none: its code for them (fields,
  FAQPage data, llms.txt list, import) is commented out in `inc/practices.php`, `inc/aeo.php` and
  `tools/practice-seed.js`, and build.js leaves the drafts file out.
- **Rankings:** each practice area's Recognition lines become `award` on its Service; the directories named across
  them become `award` on the firm; llms.txt says "Ranked by …" per practice area.
- **Directory profiles:** Skrine → Settings → AI crawlers → "The firm's directory profiles" (Chambers, Legal 500 …
  addresses) → the firm's `sameAs`, with LinkedIn.
- **China Desk and India Desk:** a `Service` each, with its audience and languages.

## Google Analytics (2.13.3, `inc/analytics.php`)

**Skrine → Settings → Google Analytics**: paste the GA4 **Measurement ID** (`G-…`, from analytics.google.com → Admin →
Data streams → the web stream) and save. Empty = off. It can also be set in wp-config.php (`SKRINE_GA_ID`).

- **Staging, then go-live.** On the temporary address use the separate staging property ("Skrine website – staging"),
  so test visits stay out of the real statistics. At go-live, replace it with the main property's ID ("Skrine - GA4",
  the one the old www.skrine.com uses) so the history continues. Changing the domain itself needs nothing here: the ID
  counts visitors on whatever address the site has.
- **Cookie consent (Google Consent Mode v2).** "Wait for Accept" (the default): no Analytics cookies until the visitor
  accepts "Analytics" in the CookieYes banner; until then Google gets cookieless pings and estimates the visitors it
  can't count. The choice is read from CookieYes (`getCkyConsent()` and its `cookieyes_banner_load` /
  `cookieyes_consent_update` events), so CookieYes's own "Google Consent Mode" switch may be on or off. "Count every
  visitor" is only for a site without a consent banner, or with an opt-out one.
- **Your own visits** are not counted while logged in as an editor or administrator (can be unticked), nor are wp-admin
  and the Customizer/editor previews.
- **Checking it works:** a private window (not logged in) → accept cookies → Google Analytics → Reports → Realtime.
- WordPress only: the static design (`new design/`) sends nothing to Google.

## Security (2.13.4, `inc/security.php`)

**In the theme (always on):**
- **Security headers** on every page: `Strict-Transport-Security` (HTTPS only, one year, no `includeSubDomains`),
  `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`.
- **Content Security Policy**, in **Skrine → Settings → Security**: *Report only* (default), *Enforce* or *Off*. The
  allowed outside addresses are in `skrine_csp()` (Google Fonts, Font Awesome, Google Analytics, reCAPTCHA, CookieYes,
  YouTube/Vimeo/Spotify/Maps embeds); add one there, or with the `skrine_csp` filter. Not sent in the Customizer preview.
- **XML-RPC off** (`xmlrpc.php` answers 403). `define( 'SKRINE_ALLOW_XMLRPC', true );` in wp-config.php turns it back on.
- **Usernames private:** `?author=N` and `/author/…` redirect home, `/wp-json/wp/v2/users` is only for logged-in users,
  oEmbed carries no author, and the login page gives one message for any wrong username or password.
- **Versions hidden:** no generator tag, no `?ver=<WordPress version>`, no `X-Powered-By`. The theme's `?ver=` stays.
- **File editors off:** `DISALLOW_FILE_EDIT` (unless wp-config.php already sets it).

**Not in the theme** (they need the database, updates or the server): login attempt limits, two-factor login, the
firewall and malware scans (one security plugin, e.g. Wordfence), HTTPS, backups and the PHP version (Hostinger hPanel),
deleting `readme.html` (it comes back with WordPress updates), removing unused plugins and accounts.
The static design (`new design/`) has no server, so nothing there changes.

## Cloudflare and SQL injection (2.21.0, `inc/cloudflare.php`)

**In the theme:**
- **Visitors' own addresses.** Behind Cloudflare, `REMOTE_ADDR` is a Cloudflare server. `skrine_client_ip()` uses the
  `CF-Connecting-IP` header instead, but only when the request came from one of Cloudflare's published addresses
  (`skrine_cloudflare_ranges()`, from cloudflare.com/ips; anyone can send the header straight to the server, so it is
  never trusted otherwise). The Contact / Subscribe limit (5 an hour), the job application limit and reCAPTCHA use it.
  `REMOTE_ADDR` itself is also set to the visitor when the theme loads (the Cloudflare address is kept in
  `$_SERVER['SKRINE_PROXY_ADDR']`), for WordPress and plugins that read it later.
- **CSP:** Cloudflare Web Analytics (`static.cloudflareinsights.com`, `cloudflareinsights.com`) and challenge pages
  (`challenges.cloudflare.com`) are allowed; its `/cdn-cgi/` scripts are on the site's own address.
- **Skrine → Settings → Security** shows whether the page came through Cloudflare.

**SQL injection, checked in the theme (2.21.0):** every query the theme writes itself either uses `$wpdb->prepare()`
(content-types, deal-tools, person-tools, subscribers) or has no visitor input in it (practice-tools, seo-keywords).
Everything else goes through WordPress (`WP_Query`, `get_posts`, meta functions), which escapes for the database.
Visitor input (`$_GET`, `$_POST`) is cleaned before use: `absint`, `sanitize_*`, `skrine_item_key()` (letters, digits
and hyphens only), yes/no checks, and nonces on every wp-admin form. New code must keep to this: no visitor input
in SQL except through `$wpdb->prepare()`. The remaining risk is plugins, so Cloudflare's firewall goes in front.

**In Cloudflare (dashboard, at go-live on skrine.com):**
1. **Before you start:** Cloudflare needs the domain's nameservers. Moving them moves *all* of skrine.com's DNS:
   copy every record (MX, SPF/DKIM/DMARC TXT, Microsoft 365, other subdomains) and check them against the current
   DNS before switching, or email stops. Agree it with IT. The Hostinger staging address (`*.hostingersite.com`) can't be put
   behind Cloudflare, so to test early, point a test subdomain of skrine.com at Hostinger.
2. **Add the site** (Free plan to start) and change the nameservers at the registrar. Turn **Hostinger's CDN off** (hPanel →
   Performance → CDN), so there aren't two proxies.
3. **SSL/TLS → Full (strict)**, with Hostinger's free SSL installed first. **Always Use HTTPS** on.
4. **Security → WAF → Managed rules:** the *Cloudflare Free Managed Ruleset* is on automatically. The full *Cloudflare
   Managed Ruleset* (including WordPress rules) and the *OWASP Core Ruleset* (general SQL injection and cross-site
   scripting) need the **Pro** plan: switch both on there.
5. **Security → WAF → Custom rules** (5 on Free; the full step-by-step is in the "Cloudflare Setup Guide: skrine.com" doc):
   - *Block WordPress files nobody needs:* `http.request.uri.path in {"/xmlrpc.php" "/readme.html" "/license.txt" "/wp-config.php"}` → Block.
   - *Challenge the login page:* `http.request.uri.path eq "/wp-login.php"` → Managed Challenge. Not all of `/wp-admin/`:
     visitors' forms use admin-ajax.php and admin-post.php.
   - *SQL injection / XSS patterns (Free plan; Pro's OWASP rules do this better):* `(lower(url_decode(http.request.uri.query))
     contains "union select") or (… "information_schema") or (… "sleep(") or (… "benchmark(") or (… "<script")
     or (… "javascript:")` → Block, with `…` the same `lower(url_decode(http.request.uri.query)) contains`.
6. **Security → WAF → Rate limiting rules** (1 on Free): `http.request.uri.path eq "/wp-login.php" and
   http.request.method eq "POST"`, more than 5 requests in 10 seconds from one IP → Block.
7. **Security → Bots → Bot Fight Mode** on. Verified search engines are let through.
8. **AEO: keep AI crawlers allowed.** Cloudflare can block AI crawlers and replace robots.txt. Make sure **Block AI bots** is
   off and the **managed robots.txt** is off, or the theme's `robots.txt` and `/llms.txt` (`inc/aeo.php`) stop working.
9. **Speed → Optimization:** leave **Rocket Loader off** (it rewrites scripts and breaks the CSP and Consent Mode). Don't
   add a cache rule for HTML: Cloudflare caches files (CSS, JS, photos) only, which is right for a site with forms.
10. **Security plugin:** set its "how to get the visitor's IP" option to Cloudflare / `CF-Connecting-IP`, so login limits
    count each visitor.
11. **Check:** Skrine → Settings → Security shows "✓ This page came through Cloudflare"; the CSP report shows nothing new;
    a Contact form and a job application still send; `https://www.skrine.com/?id=1%20UNION%20SELECT%201` shows
    Cloudflare's block page.

## SEO keywords (Skrine → SEO keywords, with Rank Math)

`inc/seo-keywords.php` holds the keyword plan: focus keywords, SEO title and description for the main pages, the
27 practice areas (with Dispute Resolution and its areas) and the 11 sectors. It is put into each item's Rank Math
box at the end of **Skrine → Import**, and again whenever a practice area, sector, partner or consultant profile,
alert or job is published:

- **Only empty boxes are filled.** Anything typed in Rank Math is kept.
- New practice areas and sectors get the focus keyword "<title> lawyers Malaysia" and the title "<title> | Skrine".
- Partners and consultants get their name ("<name>", "<name> Skrine") and the title "<name> | Skrine".
- Alerts get their practice areas as topics, e.g. "employment law Malaysia". With no practice area chosen, the box is
  left for the writer.
- Jobs get "<title> job Kuala Lumpur".
- The disputes pages (`practice-area-v2.html?disputes=…`) have no Rank Math box: their title is the disputes title
  ("Banking and Finance Disputes | Skrine") and their description is the first paragraph of the
  disputes Overview.
- Descriptions that are left empty come from the item (the Overview's first paragraph, the alert's summary),
  cut to 160 characters at a word.

SEO titles are kept short: the page name and "| Skrine" (e.g. "Employment | Skrine", "Careers | Skrine"); the keywords are in the focus keywords and the descriptions. Titles filled in by 2.7–2.8 ("Employment Lawyers in Malaysia | Skrine") are changed to the short ones once; titles typed by hand are kept.

**Rank Math score (2.8.5).** The main (first) focus keyword is the page's own name ("Employment", "careers"), so it is at the start of the short title and in the address and the description; the search phrases follow it as extra keywords (5 at most; Rank Math splits keywords at commas, so names with commas use their first part). Pages, practice areas and sectors are drawn by the theme, so their editor holds little text: `admin/rankmath-content.js` gives Rank Math the published page's real text to score. Keywords and descriptions still as the first plan filled them are updated once; ones typed by hand are kept.

**Alerts and news (2.12.0).** An alert's main keyword used to be its practice area ("employment law Malaysia"), which is rarely in the alert's title, address or text, so Rank Math failed most of its Basic SEO tests. The main keyword is now a phrase of 1–4 words from the alert's or story's own title ("Court of Appeal", "Stamp Duty", "Employment Insurance System"), chosen to pass Rank Math's tests:
- it is in the first half of the title
- it is in the first 10% of the text, and used about 0.5–2.5% of the time
- no other post already has it as its main keyword

Phrases beat single words, and vague words ("Malaysia", "Court", "Revised") are never picked alone. The practice areas follow as extra keywords. The description is the first paragraph, starting with the keyword when the paragraph's first 150 characters don't have it.

On the 111 Jul–Dec 2026 alerts, 101 get a keyword. The other 10 keep their practice areas: the 6 Chinese alerts, 3 Companies Commission alerts whose shared phrase was already taken by another alert, and 1 more. News stories, which had no keywords, get them the same way.

Only empty boxes, and alert keywords still as the theme filled them, are changed. The update runs once, 150 posts per wp-admin page load, because there are over a thousand alerts. Skrine → Import and the "Fill" button queue the same batched run for alerts and news. Skrine → SEO keywords shows how many alerts and news stories have a main keyword, and has a **Fill alerts and news now** button that does them all at once (2.12.3).

**Not filled in by the theme**, because they need writing, not code:
- *Content length*: 100% needs over 2,500 words.
- *Number, power word and sentiment in the title*: power words such as "best" or "ultimate" would breach the Legal Profession (Publicity) Rules' limits on self-praise.
- *Keyword in a subheading and in an image's alt text*.
- *Table of contents*: Rank Math only counts TOC plugins.
- *4+ images or videos*.
- *URL length of 75 characters or less*: alert addresses follow their titles, and shortening them would change addresses already in use.

**Skrine → SEO keywords** lists the plan and what is in Rank Math now, and has a button to fill the empty boxes
again or to put the plan back. To change the plan for everyone, edit `inc/seo-keywords.php` and rebuild.

**Alerts** (`inc/alert-seo.php`): each alert with an article has its own page, title, description and Rank Math box.
Its title and text are also printed into the page, so it can be read without JavaScript (search engines, AI tools,
link previews), and the Alerts page prints every alert as a plain dated list. The design's scripts replace both, so
the pages look the same. Each alert also carries Article structured data: its dates, its authors (only people still
at Skrine, linked to their profiles), its practice areas and Skrine as publisher. With Rank Math this replaces Rank
Math's own Article, which would name the WordPress user who posted it.

**News** (`inc/news-seo.php`) works the same way. Each story's title, date, tag, featured people, photo and text are
printed into `news.html?n=…`, and News & Events prints every story as a plain dated list. Each story carries
NewsArticle structured data, with Skrine as author and the people it features who are still at Skrine.

The wording avoids "leading", "best", "top" and the like (the Legal Profession (Publicity) Rules 2001 limit
self-praise).

## PDFs in alerts, and the old site's files (2.22.0)

- **Related documents (PDF)** on an alert (wp-admin → Alerts → an alert, under the details): press **Add**, then
  **Choose from Media Library** to upload the PDF or pick one already there; the name fills in by itself and can be
  shortened. They are listed under the alert's text as "Related documents" (opening in a new tab), and in the live
  preview. To link a PDF inside a sentence instead, use **Add Media** above the text and insert it as a link.
- **Old site files**: the content still linked to 154 PDFs and pictures on www.skrine.com (104 from the older
  alerts, 46 from publications, 4 others). `build.js` lists them in `seed/old_files.json`; **Skrine → Import**
  (step "Old site files (PDFs) → Media Library", after the content) downloads each from skrine.com, points every
  link to it at the copy (post text and the theme's `_sk_` fields; any spelling: http/https, www, case, `&amp;`,
  `&ndash;`), and lists any that failed. Run it again to retry; files already copied are not downloaded twice.
  It must run **while www.skrine.com is still up**. The files are not in the theme zip: a copy of all 154 is kept
  in `skrine-old-files.zip` (not in git: too big), with `index.csv` (old address → file → the item linking to it).
- Not changed: links to other old alert *pages* on skrine.com (e.g. 2020–2023 alerts that were never brought over).

## Build

```powershell
powershell -ExecutionPolicy Bypass -File wordpress-theme\build-theme.ps1
```

Needs Node.js. Runs `build.js`, which builds the whole theme **from the latest design every time** (every page
in `new design/` and the home page `index.html`, their CSS / JS / images, the editable content and the import
data) into `wordpress-theme/build/skrine/`, then zips it as `wordpress-theme/skrine-theme.zip`. The design is
only read, never changed. If the design changes in a way the build can't follow, it stops with a message
saying what it couldn't find. There is nothing else to refresh by hand.

The zip is large (about 165 MB, mostly News and Life at Skrine photos, which the import puts in the Media
Library). If the host's upload limit is lower, copy the `build/skrine` folder to `wp-content/themes/skrine`
by the host's file manager or SFTP instead, or ask the host to raise the limit.

Not used any more (the November prototype, homepage only): the `skrine/` folder, `dist/skrine-theme-full.zip`
and `tools/extract-homepage-content.py`, `tools/js-patches.json`. The old steps are kept, commented, at the end
of `build-theme.ps1`.

<!-- (earlier)
Produces `wordpress-theme/skrine-theme.zip` (about 25 MB, of which 16 MB is lawyer photos for alert author chips). The build only **reads** from `new design/`
and `index.html`; it never changes them. It copies the files into `skrine/assets/` and adjusts the
copied `home.js` so its image paths, news and deals come from WordPress.

If `index.html` content changes, refresh the importer's data with:

    py -3 wordpress-theme\tools\extract-homepage-content.py
-->

<!-- the build used here: node wordpress-theme/build.js <output folder> (build-theme.ps1 runs it, then zips) -->

## Install and test (Local, or a staging copy — never the live site)

1. Appearance > Themes > Add New Theme > Upload Theme > `skrine-theme.zip` > Install
   (if the theme is already installed, choose **Replace current with uploaded**). Activate it.
2. **Skrine > Import** > Start the import. Fills People, Alerts, Publications, News, Deals, Jobs, Practice Areas,
   Sectors and the page wording with the design's current content, images included. Safe to run again; existing items are skipped.
3. View the site and compare with `index.html` and `alerts.html`.
   (Web addresses for new page types refresh automatically after a theme update; if a page ever shows
   "not found", Settings > Permalinks > Save Changes fixes it.)

## Known limits of the proof of concept

- Other menu links (People, Capabilities, ...) go to URLs like `/people/` that are not built yet.
- The `/news-events/` list and story pages are simple layouts, not the full `news-events.html` design.
- Alerts: the design has the full article for 5 of the 96 alerts; the other 91 show their summary until the
  full text is pasted in.
- A lawyer's name on an alert links to `/profile/?p=…`, which is not built yet.
- The three regional desks (China, India, MENA) are tied to fixed points on the globe; their text and links
  are editable, but adding a fourth desk needs a code change.
- If the vendor's own News post type already uses the `/news-events/` URL, the two will clash.
  Change the slug in `inc/content-types.php` (`'news-events'`) and re-save Permalinks.

## Jobs (wp-admin → Jobs)

Each open role has its own page (`job.html?j=<its address>`), linked from "Open roles" on the Careers page, and a
**live preview** (desktop or phone) on its edit screen.

| On the site | Edit in the role |
|---|---|
| Group tag, title | **Listed under** (Lawyer / Pupil / Office Support), Title; **Name in the Careers list** if shorter |
| Introduction | **Introduction**: one paragraph per line |
| The write-up, part by part | **Role details**: each part has its own name (type over it to rename: Role, Requirements, What we offer…) and its points, one per line ("- " for a sub-point). Add, move and remove parts with the buttons; "Edit as plain text" to paste a whole write-up |
| Location | **Location** |
| How to apply | **Candidates apply by**: *Online form* (three steps: data protection, details and CV, review) or *Email to HR* (the page's button opens an email to HR). Left on "Usual", Lawyer roles are by email and the rest by form |
| Where applications go | **Applications go to**: empty = Skrine → Email & forms (hr@skrine.com). By email, it is the address candidates see |

Two switches, on the role and in the Jobs list (a click there saves at once):

- **Applications: Open / Closed.** Closed: the role stays on the Careers page and its page still opens, marked
  "Applications closed", with **Message when closed** and a button to the other roles; the form is gone and the
  site refuses applications to it.
- **On the website: Shown / Hidden.** Hidden: off the Careers page, its own page and the sitemap. Nothing is deleted.

Applications sent by the form are kept under **Jobs → Applications** (the CV in a private folder) and emailed with the
CV attached.

## Email, forms and subscribers

**Skrine → Email & forms** is where everything about the website's emails is set:

- **Where form emails go:** job applications (default hr@skrine.com; a role can override it), Contact Us enquiries,
  new subscribers. Every submission is also kept in wp-admin, so nothing is lost if an email doesn't arrive.
- **Sending (SMTP):** the firm's mail server, so emails arrive and come from a Skrine address. One click fills in
  Microsoft 365 or Google Workspace; then the mailbox and its password (kept encrypted with the site's own keys from
  `wp-config.php`, never shown again). An SMTP plugin, or `SKRINE_SMTP_*` settings in `wp-config.php`, still work and
  take priority; the page says which is in use, and shows the last sending error.
- **Send a test email.**

| Form | Page | WordPress action | Kept in wp-admin |
|---|---|---|---|
| Enquiry | `contact.html` | `skrine_enquiry` | Forms → Enquiries |
| Subscribe | `subscribe.html` | `skrine_subscribe` | Forms → Subscribers |
| Unsubscribe | `unsubscribe.html` | `skrine_unsubscribe` | (marks the subscriber Unsubscribed) |
| Job application | `job.html` | `skrine_apply` | Jobs → Applications |

Every form has spam checks (security token, hidden trap field, minimum time on the form, 5 per hour per connection).
Code: `inc/forms.php`, `inc/jobs.php`, `inc/mail-settings.php`, `inc/subscribers.php`; the design's `js/forms.js`
sends them.

**Spam protection (reCAPTCHA v3, 2.11.0):** Skrine → Email & forms → *Spam protection*: paste the **site key** and
**secret key** from [google.com/recaptcha/admin](https://www.google.com/recaptcha/admin) (score based, v3; add the
website's domain there) and Save. Contact Us, Subscribe and job applications then each carry an invisible Google
check; a small reCAPTCHA badge shows on those pages only. A sending scoring below the **minimum score** (0.5
recommended) is refused with a message to try again or email skrine@skrine.com; each enquiry, subscriber and
application keeps its result ("Spam check: reCAPTCHA score 0.9 (passed)"). The secret key is kept encrypted and never
shown again. If Google can't be reached, or refuses the secret key, forms still go through (unchecked, and the entry
says so). Empty keys = off. The keys can also be set in wp-config.php (`SKRINE_RECAPTCHA_SITE_KEY`,
`SKRINE_RECAPTCHA_SECRET`). Code: `inc/recaptcha.php`, the design's `js/forms.js` (also loaded on `job.html`).

**No floating badge (2.12.5):** Google's reCAPTCHA badge (bottom right) is hidden. Instead, Google's notice — *This site
is protected by reCAPTCHA and the Google Privacy Policy and Terms of Service apply*, with both links — shows in small
text under the send button of each form (Contact Us, Subscribe, Unsubscribe, job application). Google allows hiding the
badge only when this notice shows in the form, so `js/forms.js` (`notice()`) adds the notice and hides the badge
together, and only when the keys are set. The badge is hidden with `visibility: hidden` (`css/style.css`,
`html.sk-rc-quiet .grecaptcha-badge`), not `display: none`, which can stop reCAPTCHA working. Worth mentioning
reCAPTCHA in the PDPA Notice too (it sends Google the visitor's IP address and how the page is used).

**Alert emails to subscribers** (`inc/subscribers.php`):

- A new subscriber gets a short welcome email.
- Each alert's edit screen has an **Email to subscribers** box: ticked for a new alert, so it is emailed when
  published (once). For an alert already published, **Send to … subscribers now**. **Preview the email** and **Send a
  test to me** work before publishing. The box then shows how many were sent. Imported alerts are never emailed.
- The email: the Skrine logo, the photo, the label or topic, title, date and authors, the alert's **Excerpt** and a
  "Read the alert" button; a footer with the address, the "not legal advice" line and **Unsubscribe**. One email per
  subscriber (nobody sees other addresses), a few dozen at a time in the background. On a quiet site, ask the host to
  run WordPress's scheduled tasks every minute (a real cron job).
- **Forms → Alert emails:** switch alert emails and the welcome email on or off, the subject line (`{title}`), the
  footer lines; the latest sends; how many subscribers; **download the list (CSV)**.
- **Unsubscribing:** every email's link opens `unsubscribe.html` showing the address, with one button. Mail apps also
  show their own one-click "Unsubscribe". Without the link, the page asks for the address and emails a confirmation
  link, so nobody can take someone else off the list. Unsubscribed people stay in the list marked "Unsubscribed" (delete
  them there if needed); signing up again brings them back.

**Before launch:** set the SMTP mailbox and send a test; check the recipient addresses; if a page cache is used,
exclude `contact.html`, `subscribe.html`, `unsubscribe.html` and `job.html` from it (the security token is per visit).

The Disclaimer, PDPA Notice, Subscribe and Unsubscribe pages are ordinary pages built from `new design/`
(`disclaimer.html`, `pdpa-notice.html`, `subscribe.html`, `unsubscribe.html`), so their wording is edited in WordPress
like any other page.

## Theme updates never undo WordPress edits (2.40.11)

Uploading a new version of the theme runs a short list of one-off fixes (`inc/setup.php`, on the first admin
page load after the update). Each fix now runs **once only** and is recorded in the option
`skrine_seed_refresh`, so anything changed in WordPress afterwards stays as it is. An update also no longer
publishes again a design page someone set to Draft or put in the Bin, and no longer changes which page is the
home page (a first activation still sets these up). Text and lists saved in the Customizer always win over the
theme's defaults; the Import only fills empty fields; Partners' write-ups are applied only from their button.

## Memberships & Affiliations: several associations in one tab (2.40.11)

Each association is its own item in **Customize → Home page → Memberships & Affiliations**. Give items next to
each other the same **Tab** name (e.g. "INTA, AIPPI, APAA & LES") and they share one tab, with a row of their
short names to switch between them; the home page steps through each before moving on. On a site whose saved
list still had INTA with the original wording, the update swaps it for INTA, AIPPI, APAA and LES once; an
edited INTA is left alone (add the other three by hand there).

## Headings inside a lawyer's Selected experience (2.40.17)

In **People → (a person) → Experience**, each practice area box now has **+ Add heading** next to **+ Add matter**.
A heading (e.g. "Compliance") sits over the matters below it on the profile, as a small red label with a line;
the matters stay numbered on their own. Move a heading with ↑ ↓ or remove it with ×. In plain text it is a line
starting `### ` inside the practice area (`## Employment Advisory and Compliance`, matters…, `### Compliance`, matters…).

## Sub-points under a matter in Selected experience (2.40.20)

For a matter that lists several items ("Acted for … in defamation actions including the following:"), each item can
be a **sub-point**: a small bullet under that matter on the profile, not a numbered matter of its own.

- **+ Sub-point** (on each matter row) adds a bullet under that matter; Enter in a sub-point adds the next one.
- **→** turns a matter into a sub-point of the matter above it (for lists that were typed as separate matters);
  **←** turns a sub-point back into a matter.
- Removing a matter with × also removes its sub-points. Sub-points are not counted in the matter numbers or tab counts.
- In plain text a sub-point is a line starting `-- ` right under its matter.

On update, Claudia Cheah's six defamation actions (imported as separate matters) become sub-points of "Acted for the
largest media company in Malaysia…", once, and only if those lines are still exactly as imported.

## Sub-points under a qualification (2.40.21)

The **Credentials** field (Qualifications, Directorships, Professional Affiliations) works the same way: **+ Sub-point**
on an item adds a small bullet under it on the profile (hollow red dot), **→** / **←** indent and outdent, and × on an
item also removes its sub-points. In plain text a sub-point is a line starting `-- ` right under its item. Existing
profiles are not changed. (Items that mention a "panel" move to their own Panels box, which has no sub-points; any sub-points under them are left out.)

## Desk insights: pictures (2.41.5)

- **China Desk → Insights:** a card shows the Legal Update's own **featured image** when it has one. An entry under
  "Entries kept by hand" can have its own **Picture**; an entry with the same title as a Legal Update replaces it, so
  that is also how to change a Legal Update's picture on this page only. Without either, a photo is picked from the title's topic.
- **India Desk → Legal Updates** (was "Legal & regulatory alerts"): the same photo cards as the China Desk, each entry
  with an optional **Picture**. On update, the heading changes to "Legal Updates" once, only if it still had the old wording.
## People cards: no "Practice areas" heading (2.41.6)

On the People page (desktop), hovering a partner's card shows their name and practice areas. The small "PRACTICE AREAS" heading above the list is gone; the list follows the name with the same space. The phone view's pop-up is unchanged.

## Loading screen on every page (2.41.7)

Every page now has the home page's loading screen (css/loader.css, js/loader.js): a plain cover in the page's own colour
while it loads, gone the moment the page is ready; on a slow connection (still loading after 0.6s) the red Skrine logo
sweeps in at the pace the page loads. The home page waits for its hero photo; other pages wait for their style sheets,
scripts, fonts and the pictures in their first screen. It lifts anyway if nothing new loads for 12s, and never stays over 25s.

## Profile overview paragraphs (2.41.8)

A person's overview (the main text box) is split into paragraphs at each new paragraph, and now also at an empty line typed in the visual editor (saved as two line breaks with a space between them). A single line break inside a paragraph shows as a space.

## Home page on phones: smooth background, publications as text rows (2.41.9)

On phones (up to 760px wide) the soft colour wash behind each home page section fills the whole section (css/home.css). It used to be sized by the width, so in the tall Legal Updates / Publications section it was only about 350px high and its top and bottom edges showed as straight lines across the page. On phones (up to 600px) the two smaller publications under the large one are text rows: publisher · date, the title and a red arrow, like the Legal Updates rows above, without their covers, which were too small to read (css/spotlight-options.css). Computers and tablets are unchanged.

## Sectors page on phones: photo cards; Related profiles: name only (2.41.10)

On phones (up to 560px wide) each sector on the Sectors page is a full-width photo card, 150px high: the sector photo, dimmed all over and darker at the bottom, with the name in white and a small white arrow (css/capabilities.css). It replaces the list with 80 × 40 thumbnails. The cards keep "Advisory & disputes" under the name where a sector has a disputes page; the "N key contacts" line is left out on phones (js/capabilities-v2.js marks it sr-meta--count). The Sectors intro is left-aligned on phones instead of justified, so words are no longer split. Computers and tablets are unchanged.

Related profiles at the bottom of a person's profile now show the photo and name only: the grey "Partner · Corporate" / "Partner · Dispute Resolution" line under the name is gone (js/profile.js). The China Desk and India Desk team cards are not affected.

## News & Events on phones; Related profiles: role back (2.41.11)

On phones (up to 640px wide) the News & Events page shows the category buttons and the search box first, then every story as the same full card: the three stories after the newest one, which had 112px pictures, now have their picture on top, their summary and their people like the rest (js/news-events.js gives them the summary and people marked ne-head-extra, hidden on computers; css/insights.css). The red "LATEST" badge and the "More news" label are left out on phones ("12 of 199 posts" still shows when filtering); the Latest / Upcoming bar is left out while there are no upcoming events and comes back by itself when one is added; category and date stay on one line; the category buttons fade out at the right edge so it is clear they scroll; the intro is left-aligned. Computers are unchanged.

Related profiles show the role again ("Partner"), without the division: "Partner", not "Partner · Corporate" (js/profile.js).

## Legal Updates address and disputes tags (2.41.12)

- The Legal Updates page is at /insights/legal-updates and each update at /insights/legal-updates/<update>. The earlier /insights/alerts addresses 301 to the new ones (with their ?query); the old site's /insights/alerts/<month>/<alert> addresses still find the update.
- A Legal Update's (and a deal's) "Practice area(s)" list now offers every disputes page: also the Dispute Resolution sub-pages that are not an entry of their own (e.g. Civil Disputes, Commercial Disputes) and the sectors' disputes pages (e.g. Aviation Disputes), under "Disputes pages".

(2.41.13: in that list a disputes page reads "Civil Disputes", not "Disputes: Civil Disputes"; a page whose name has no "Disputes" gets it added, e.g. "Constitutional and Administrative Law Disputes".)

## Deals: drag to reorder (2.41.14)

wp-admin → Deals lists every deal on one page in its Order, with a ⠿ handle at the start of each row. Drag a deal up or down and the new order is saved at once (Order becomes 10, 20, 30…); the home page's Cases & Transactions shows them in that order. Dragging is off while the list is searched, sorted by a column or filtered to drafts etc. The Order box on each deal still works.

## Legal Update tags (2.41.15)

Skrine → Legal Update tags lists suggested Practice area(s) for all 226 Legal Updates (seed/legal-update-tags.json): main practice areas, their disputes pages, the Dispute Resolution sub-pages and sectors, most relevant first. Each row shows Now and Suggested; untick a row to skip it, then Apply. An update whose tags were changed in wp-admin after the suggestions were made is left alone. Put back restores the old tags.

(2.41.16: no suggestion uses "Dispute Resolution" itself; a court case gets the disputes sub-page it is about. "Dispute Resolution" is also no longer offered in a Legal Update's Practice area(s) list.)

(2.41.17: a Legal Update's page shows its practice label at the top (the Short practice label, else its first practice area), instead of its Topic. Apply on Skrine → Legal Update tags also clears a Short practice label that only repeated the old first tag (e.g. "Dispute Resolution"); Put back restores it.)

## "Alerts" → "Legal Updates" (2.41.18)

The site says Legal Update(s) wherever it said Alert(s): breadcrumbs, buttons, search box, counts ("12 legal updates"), Read update links, the Archive filter, search results and the wp-admin menu (Legal Updates, Legal Update emails). The saved wording of the Legal Update, Legal Updates, Archive, Search, Subscribe and Unsubscribe pages is updated once, only where it still has the theme's original phrases. Publication titles in profiles (e.g. "Skrine Alerts (May 2024)") are left as published. Addresses such as alerts.html and alert.html are internal file names; visitors see /insights/legal-updates.

## Insights on practice and disputes pages: by tags only (2.41.19)

A practice area or disputes page lists a Legal Update only when the update is tagged with it (Practice area(s)) or added under "Insights: also show"; the update's practice label no longer pulls it in. A disputes page without Insights settings of its own no longer falls back to every Dispute Resolution / litigation item. The Dispute Resolution sub-pages (Civil, Commercial, Corporate and Shareholder Disputes…) list the updates tagged with them. Publications are still picked by the page's Insights topics.

## Profiles: panel headings singular (2.41.20)

In a profile's "Panel memberships" block (the Credentials lines that mention a panel), each heading now shows the role exactly as typed: "Panel Arbitrator", never "Panel Arbitrators", even when the person sits on two or more panels (js/profile.js). To change a heading, change the start of the Credentials lines in wp-admin, e.g. "Panel Member of …" to "Panel Arbitrator, …".

## Profiles: Panel memberships (2.41.21)
People → (a partner or consultant) → **Panel memberships**: tick it to show "Panel memberships" under the write-up, then
add a row per panel: Institution, Kind of panel (e.g. Panel Arbitrator), an optional Short form (shown in red, e.g. AIAC)
and an optional Note (a small line under the name, e.g. 1990–1996). Rows with the same kind of panel are grouped, in the
list's order. Untick it to hide the section; the rows are kept. Credentials lines are no longer picked out because they
mention a "panel". On update, once, each person whose list is still empty gets the panel lines from their Credentials
moved into it (switch on); their Credentials as they were are kept in `_sk_credentials_pre_panels`. The mock-up keeps
picking the lines out of Credentials (js/profile-helpers.js `splitPanels`, the same rules as `skrine_panels_split`).

## Profiles: "Credentials" title (2.41.22)
The Credentials section is titled just "Credentials" (large), with no small label above it: the groups differ from
person to person (not everyone has Directorships or Professional Affiliations), so the title names none of them.

## Forms: "Email isn't set up yet" (2.42.0)
Skrine → Email & forms → **Email isn't set up yet** (tick box at the top of "Where form emails go"). While ticked, the
Contact form, job applications, the Subscribe form and the Unsubscribe page (typing an address) send nothing and save
nothing: when a visitor presses Submit, the form says the online form is temporarily unavailable and gives the address to
email, as a link that opens their email app with what they typed already filled in. Contact → the first "Contact Us
enquiries" address; Subscribe and Unsubscribe → the first "New subscribers" address; a job → the role's own address, else
"Job applications" (with a reminder to attach the CV). The unsubscribe link inside an email still works at once. Empty
boxes fall back to the site admin's address. The form handlers refuse too while it is on (inc/forms.php, inc/jobs.php,
inc/subscribers.php), so a page still cached from before is covered. The pages get `SKRINE_FORMS.paused` (inc/mail-settings.php);
js/forms.js (`pausedTo`, `pausedNote`, `typed`) and js/job.js show the message. Untick it once the test email arrives, then
purge the cache (the pages carry the setting). The mock-up is unchanged (no `SKRINE_FORMS`: forms show their done state).

## Subscribe and Unsubscribe: title lined up (2.42.1)
The narrow centred reading column for the Disclaimer and PDPA Notice (2.35.1) also caught the Subscribe and Unsubscribe
pages, whose intro and form use the full page width, so their title sat indented. On those two pages the title is now the
same width as the columns, lined up with the intro text (css/legal.css, `.legal-page:has(.sub-layout) .page-head`).

## Forms: "Email isn't set up yet" shows straight away (2.43.0)
With the tick box on (Skrine → Email & forms), visitors used to find out only after filling in a form and
pressing Submit. Now the Contact, Subscribe, Unsubscribe and job application forms show the notice at the top as
soon as the page opens, with the address and an "Email us" button (opens an email already addressed), and the
fields below are greyed out and can't be typed in (job pages: the steps too). The Unsubscribe link from an email
still works as normal. Code: js/forms.js `pausedForm()`, js/job.js, css/style.css `.sk-paused`. The 2.42.0
message on Submit stays as a fallback.

## Pupil application email (2.44.0)
A Pupil application (a job whose group is Pupil) is now emailed as a short letter, "Dear Fadilah,", with the
details in a table: Role, Full Name, Email, Phone Number, Experience / current stage, Current or most recent position,
Cover note, CV and Received, and the CV attached. Subject: "Pupil Application – <name>". Replying still goes to the
candidate. Other roles keep the plain email. Code: inc/jobs.php `skrine_pupil_mail()`.

To try it safely: Skrine → Email & forms → "Send a test Pupil application email" sends the same email with made-up
details and a sample file, only to the address typed in. The real "Applications go to" address (Jobs → Pupil) is
not changed, so a real application sent meanwhile still reaches HR.

## Contact Us enquiry email as a table (2.45.0)
The enquiry email now reads "A new enquiry has been received through the Skrine website." with the details in a table:
Name, Email, Phone Number, Subject, Message and Received. Subject: "Website Enquiry – <subject typed>". PDPA consent,
page, spam check and the wp-admin link are no longer in the email (still kept under Forms → Enquiries). Replying still
goes to the visitor. The "New subscriber" email is unchanged. Code: inc/forms.php `skrine_enquiry_mail()`.
Skrine → Email & forms → "Send a test enquiry email" sends it with made-up details, only to the address typed in.

## New subscriber email as a table (2.46.0)
The email to the "New subscribers" addresses (Skrine → Email & forms) now reads "A new subscriber has signed up for
Skrine's legal updates through the website." with First Name, Last Name, Company, Email and Signed up in a table, then
"Total subscribers: N". Subject: "New Subscriber – <name>". Someone who had unsubscribed and signs up again now also
sends one ("Returning Subscriber – <name>"); before, nothing was sent. PDPA consent, page, spam check and the wp-admin
link are left out (still kept under Forms → Subscribers). Code: inc/forms.php `skrine_subscriber_mail()`.
Skrine → Email & forms → "Send a test subscriber email" sends it with made-up details, only to the address typed in.

## One-time setup tools hidden from the menu (2.47.0)
Skrine → Import, Skrine → Partners' write-ups, Skrine → Legal Update tags and Legal Updates → New pictures brought the
content into the new website once. They are now off the menu so nobody runs them, or their "Put back", by accident
(that could undo edits made since). Their code is unchanged. To bring them back: Skrine → Settings → One-time setup
tools → tick "Show the one-time setup tools in the menu" → Save (untick afterwards). With Import hidden, clicking
"Skrine" in the menu opens its next page (Home page). Code: inc/redirects.php.

## Legal Update buttons: "Read Articles/Alerts" (2.47.1)
The button on Legal Update cards now reads "Read Articles/Alerts" (was "Read update" / "Read full story"):
the Legal Updates list (js/alerts.js), the related cards under a Legal Update (js/alert-page.js passes the
wording to relatedCard in js/article-common.js), and the home page Spotlight (js/spotlight-options.js). News and
Life at Skrine related cards keep "Read full story". The wording is in the code, not in wp-admin.

## Legal Update buttons: "Read Article/Alert" (2.47.2)
The 2.47.1 wording is now singular, "Read Article/Alert" (each card opens one item), in the same places:
js/alerts.js, js/alert-page.js and js/spotlight-options.js. The 2.47.1 lines are kept as comments.

## Profile bio: first paragraph the same width (2.47.3)
On big screens the first (larger, serif) paragraph of a profile's Overview ran wider than the paragraphs
below it. The width limit "78ch" counts characters in each paragraph's own font, so the bigger font made a
wider line. The Overview column is now 78ch of the 17px body text and the first paragraph fills it, so the
whole bio (and the Panel memberships list) shares one right edge. Code: css/profile.css (.pf-overview).

## Profile bio: full width (2.47.4)
The Overview (bio) on a profile now uses the full width of its column, so it shares one right edge with
Selected matters, Recognition and the other sections below (before, it stopped at about 78 characters a line).
The Panel memberships list under it is full width too. Phones and small screens look the same as before.
The 2.47.3 widths are kept as comments in css/profile.css (.pf-overview, .pf-panels).

## Chinese alerts from the old China Desk (2.48.0)
The old China Desk listed 43 Chinese-language alerts. 16 were already here and 4 are in the Archive's COVID-19
collection; the other **23 had never been brought over** (the first fetch of the older alerts skipped any title without
Latin letters). They are now in the theme (js/alerts-archive, one picture in images/china-desk).

**Uploading the zip changes nothing you can see.** The China Desk keeps its current list (saved once from
seed/china-desk-insights-before.json) and the Chinese Legal Updates still show everywhere, until you press Import.

**Legal Updates → Chinese alerts (old site)**
- **Import**: adds the 23 as Legal Updates, dated as on the old site and ticked Archive like the other older alerts.
  Their pictures go into the Media Library. **Nobody is emailed** (an import never ticks "email to subscribers").
  The China Desk then lists every Chinese Legal Update (each opens its own page) plus the 4 COVID-19 articles, and the
  SkrineShot tips and the publication are no longer listed. The switch below is set to No. The settings as they were are kept.
- **Put back**: deletes exactly the Legal Updates and pictures Import added (and any edits made to them since),
  and puts the China Desk settings back as they were.
- Take a Hostinger backup first; after either button, LiteSpeed Cache → Purge All.

**The switch**: Appearance → Customize → China Desk → Insights → "Chinese Legal Updates in the main lists".
- Yes: they also show on the Legal Updates page, the home page Insights, the Archive, practice area, sector and profile
  pages, and under "More legal updates".
- No: only on the China Desk. Each still has its own page, and the site search finds it.
Pages read `window.SKRINE_ZH_IN_LISTS` (printed by inc/china-alerts.php); the mock-up has no value, so it shows the No view.

**Notes**
- Adding a Chinese Legal Update by hand: untick "Email to subscribers" if it should not be sent.
- The imported alerts have no authors or tags, like the other Chinese ones; add them later if wanted.
- Old addresses (www.skrine.com/insights/alerts/…/从授权到挑战应对…) now find the new page: redirects.php compares
  addresses without punctuation and dashes.
- Old lines kept as comments in china-desk.html (the 39 entries no longer listed) and in the changed js files.

## Chinese Legal Updates: authors (2.48.1)
The old site wrote the authors only in a sentence at the end of each article, and the first conversion read only the
English one ("Alert by …"). The authors of the 34 Chinese-language alerts in the Archive now come from the Chinese
credit lines ("本文由…撰写", "作者：…", "翻译：…"): the writers, then the translator (郑芳君 = Teh Hong Koon). An article
that only says "please contact …" (请联系) credits nobody, as for the English alerts; 7 have no authors that way.
Names are as in People; someone who has left is kept but not shown (as everywhere on the site).
Not matched to a People name, so left out: 伍优宪 / 吴友贤, 林文捷 and 谢家轩 (associates; add them in wp-admin if wanted).

**Legal Updates → Chinese alerts (old site)** shows "… already here, with the Authors box empty". **Import / Import
again** fills those in (the 11 that were already here, and the 23 if they were imported with 2.48.0). A box someone has
filled is left alone, and pressing it again no longer resets the China Desk switch or list. Put back empties only the
boxes it filled (if unchanged since). The 5 Chinese Legal Updates of 2026 were added in wp-admin: pick their authors there.

## Numbered lists as on the old site; List settings for Archive items (2.48.2)
The first copy of the old alerts kept every list's text but not how it was numbered, so "a. b. c." lists, lists that
carried on (2., 3. after a heading) and indented sub-lists all showed as 1. 2. 3.

- **Chinese alerts and the 4 Chinese COVID-19 articles**: their lists are as on the old site again (9 articles:
  js/alerts-archive 2020, 2022, 2024 and js/archive-data/covid-2020.js). Only list tags changed (start="…", value="…",
  classes sk-la / sk-ind-1, as List settings writes them); the text is the same.
- **WordPress**: Legal Updates → Chinese alerts (old site) shows "… with numbered lists to show as on the old site".
  **Import again** fixes them in the articles already in WordPress. Only a list tag that is still plain changes, and
  only when the article has exactly the same lists as the theme's text, so an article whose lists were edited is left
  alone. Put back returns the earlier text (if the article is unchanged since).
- **Archive → (an article) → List settings**: the button Legal Updates already have (since 2.35.0) is now in the
  Archive item editor too: put the cursor in a numbered list, press List settings, choose Numbering (a. b. c., i. ii. iii.,
  (a) …), "Starts at", the indent. The Legal Update editor is unchanged.
- The older **English** alerts in the Archive are not changed: their lists still show 1. 2. 3. where the old site had
  a. b. c. (fixing them needs every old page fetched again before the old server is shut down).

## China Desk cards: a picture each (2.48.3)
A China Desk insight with no picture of its own took one by the words in its title. Most Chinese titles match no
word, so nearly all got the same few pictures.

- **The pictures**: 43, one per Chinese insight (the 39 Chinese Legal Updates and the 4 Chinese COVID-19 articles),
  from the firm's Purchased Images. None is used twice, and none is one of the 119 used by New pictures (2.41.0).
  They are in `images/china-desk/cards/` (1200 px wide), listed in `seed/china-desk-pictures.json`.
- **WordPress**: Legal Updates → Chinese alerts (old site) → **Card pictures on the China Desk** → **Set the pictures**.
  A Legal Update gets its picture as its Featured image (added to the Media Library once; shown on cards, not on its
  own page). A COVID-19 article gets it in the China Desk list (Customizer → China Desk → Insights). Anything that
  already has a picture keeps it. It takes about a minute; the page carries on by itself. Then purge the cache.
- **Put back pictures** removes only the pictures set here (if not changed since) and the Media Library copies it added.
- Only these 43 China Desk items change. No other Legal Update, and no styling, is touched.
- The mock-up's china-desk.html still shows the pictures picked by subject.
