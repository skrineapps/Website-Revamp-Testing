// The older alerts (Archive), step 2: listing pages → <work folder>/listing.json, todo.json, urls.txt
// Usage: node archive-todo.js <work folder> [from yyyy-mm-dd] [before yyyy-mm-dd]
//   <work folder>/list/<page>.html: https://www.skrine.com/insights/alerts?page=<page> (archive-fetch.sh list)
// The to-do list: alerts dated from … before … that are not already in new design/js/alerts-data.js.
"use strict";
const fs = require("fs"), vm = require("vm"), path = require("path");
const WORK = path.resolve(process.argv[2] || ".");
const FROM = process.argv[3] || "2024-01-01", BEFORE = process.argv[4] || "2026-07-01";
const ND = path.resolve(__dirname, "../../new design/js") + "/";
const MON = { jan: 1, feb: 2, mar: 3, apr: 4, may: 5, jun: 6, jul: 7, aug: 8, sep: 9, oct: 10, nov: 11, dec: 12 };

const items = [];
const LIST = path.join(WORK, "list");
for (const f of fs.readdirSync(LIST).filter((x) => /^\d+\.html$/.test(x)).sort((a, b) => parseInt(a) - parseInt(b))) {
  const h = fs.readFileSync(path.join(LIST, f), "utf8");
  // links are single-quoted: href='/insights/alerts/<month-year>/<address>'
  const re = /href='(\/insights\/alerts\/[^']+)'[\s\S]*?<span class="day">(\d+)<\/span>\s*<span class="monthyear">([^<]+)<\/span>[\s\S]*?<h4 class="title">([\s\S]*?)<\/h4>/g;
  let m, n = 0;
  while ((m = re.exec(h))) {
    const [mon, yr] = m[3].trim().split(/\s+/);
    const mm = MON[mon.toLowerCase().slice(0, 3)];
    items.push({ page: parseInt(f), url: m[1], date: `${yr}-${String(mm).padStart(2, "0")}-${String(m[2]).padStart(2, "0")}`, title: m[4].replace(/<[^>]+>/g, "").trim() });
    n++;
  }
  if (n !== 6) console.log("page", f, "has", n, "alerts");
}
fs.writeFileSync(path.join(WORK, "listing.json"), JSON.stringify(items, null, 1));

const W = {};
vm.runInNewContext(fs.readFileSync(ND + "alerts-data.js", "utf8"), { window: W });
const norm = (s) => String(s).toLowerCase().replace(/&amp;/g, "&").replace(/[^a-z0-9]+/g, "");
const have = new Set(W.SKRINE_ALERTS.map((a) => norm(a.title)));
const seen = new Set();
const todo = items.filter((i) => i.date >= FROM && i.date < BEFORE && !have.has(norm(i.title)) && !seen.has(i.url) && seen.add(i.url));
fs.writeFileSync(path.join(WORK, "todo.json"), JSON.stringify(todo, null, 1));
fs.writeFileSync(path.join(WORK, "urls.txt"), todo.map((i) => i.url).join("\n") + "\n");
console.log("listed", items.length, "(" + items[items.length - 1].date + " to " + items[0].date + ")", "to fetch", todo.length);
