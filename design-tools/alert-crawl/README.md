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

## The older alerts (Archive)

Used on 4 Dec 2026 for the alerts of Jan 2024 – Jun 2026 (`new design/js/alerts-archive/`). These scripts take
the work folder as an argument (no fixed paths); the work folder needs `npm install jsdom`.

1. `bash archive-fetch.sh list <work> 140`: listing pages 1–140 (back to Oct 2023), 1 second apart.
2. `node archive-todo.js <work> 2024-01-01 2026-07-01`: the alerts in that range not already in `alerts-data.js`
   → `todo.json`, `urls.txt`.
3. `bash archive-fetch.sh pages <work>`: each alert page, 1 second apart; the raw HTML is kept, so running it again
   only fetches what failed (`failed.txt`).
4. `node archive.js <work>`: `parse.js` + the body rules of `finalize.js`, plus the list fields (series label from the
   title prefix, practice and authors from the credit line, topic from the practice, excerpt from the opening
   paragraph) → `alerts-archive/index.js` and `alerts-archive/<year>.js`; `<work>/report.json` lists pages that failed,
   practices with no topic, links left on www.skrine.com and pictures served from it.
