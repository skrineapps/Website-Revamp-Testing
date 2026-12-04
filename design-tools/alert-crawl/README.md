# Alert crawl (skrine.com → new design)

Scripts used on 4 Dec 2026 to fetch the full text of the 99 Jul–Dec 2026 alerts into
`new design/js/alerts-full-data.js`. Kept as a reference for fetching the older alerts.
They were run from a temporary folder: paths inside them are absolute to the first laptop
(`c:/Users/victoria.foo/...`) and must be adjusted before reuse.

Order:
1. Listing pages: `curl https://www.skrine.com/insights/alerts?page=N` → `list*.html` (6 alerts a page; links are
   single-quoted `href='/insights/alerts/<month-year>/<slug>'`).
2. `match.js`: matches design alerts (`alerts-data.js`) to old addresses → `todo.json`.
3. Download each alert page with curl, ~0.8 s apart → `pages/<i>.html`.
4. `run.js` + `parse.js` (needs `jsdom`): cleans each page into blocks and notes → `raw.json`.
5. `finalize.js`: blocks → body HTML in the site's shape (h2 subheadings, `.ar-table` tables, `#note-N`/`ref-N`
   footnotes, people links → `profile.html?p=` / `people.html`, links between alerts → `alert.html?a=`) → `entries.json`.
6. `merge.js`: writes `alerts-full-data.js`, keyed by the 140-character slug rule.
