// The older alerts (Archive): fetched skrine.com pages → new design/js/alerts-archive/index.js + <year>.js
// Usage: node archive.js <work folder>
//   <work folder>/todo.json   [{ url, date, title }] from the listing pages (title as listed, date yyyy-mm-dd)
//   <work folder>/pages/      the raw alert pages, one file per address (see fetch-pages.sh in README.md)
//   <work folder>/node_modules/jsdom
// Writes the data files and <work folder>/report.json (failed pages, practices without a topic, links left on skrine.com).
// Same cleaning as the Jul–Dec 2026 alerts (parse.js; the body rules of finalize.js), plus the listing fields that
// alerts-data.js has by hand: label (series prefix), practice + authors (the credit line), topic, excerpt.
"use strict";
const fs = require("fs");
const path = require("path");
const WORK = path.resolve(process.argv[2] || ".");
// (Dec 2026) --merge: add these alerts to the ones already in alerts-archive/ (e.g. 2018–2023 next to 2024–2026)
// instead of replacing the list; a year file already there gets the new alerts added to it
const MERGE = process.argv.includes("--merge");
const { JSDOM } = require(path.join(WORK, "node_modules/jsdom"));
const parse = require("./parse.js");
const ND = path.resolve(__dirname, "../../new design/js") + "/";
const OUT = ND + "alerts-archive/";

global.window = {};
global.document = { createElement: () => ({}) };
["alerts-data.js", "people-data.js", "people-links.js", "profiles-data.js"].forEach((f) => require(ND + f));
const A = window.SKRINE_ALERTS, P = window.SkrinePeople;
// (--merge) the older alerts already kept, and their text by year
const OLD = { index: [], text: {} };
if (MERGE && fs.existsSync(ND + "alerts-archive/index.js")) {
  require(ND + "alerts-archive/index.js");
  OLD.index = window.SKRINE_ALERTS_ARCHIVE || [];
  for (const f of fs.readdirSync(ND + "alerts-archive").filter((x) => /^\d{4}\.js$/.test(x))) require(ND + "alerts-archive/" + f);
  OLD.text = window.SKRINE_ALERTS_ARCHIVE_TEXT || {};
}
const PROFILES = window.SKRINE_PROFILES || window.SKRINE_PROFILE_DATA || {};
if (!Object.keys(PROFILES).length) throw new Error("profiles data not found");

// the site's slug rule (js/article-common.js slugify, inc/data.php skrine_slugify)
const slugify = (s) => String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[’'.]/g, "")
  .replace(/[^a-z0-9㐀-鿿]+/g, "-").replace(/^-|-$/g, "").slice(0, 140).replace(/-$/, "");
const dec = (s) => String(s).replace(/&amp;/g, "&").replace(/&#0?39;|&rsquo;|&lsquo;|&#8217;|&#8216;/g, (m) => (/lsquo|8216/.test(m) ? "‘" : "’"))
  .replace(/&ldquo;|&#8220;/g, "“").replace(/&rdquo;|&#8221;/g, "”").replace(/&quot;/g, '"').replace(/&ndash;|&#8211;/g, "–")
  .replace(/&mdash;|&#8212;/g, "—").replace(/&nbsp;|&#160;/g, " ").replace(/&lt;/g, "<").replace(/&gt;/g, ">")
  .replace(/&#(\d+);/g, (m, n) => String.fromCharCode(+n)).replace(/\s+/g, " ").trim();
const plain = (h) => dec(String(h).replace(/<[^>]+>/g, ""));
const pageFile = (url) => "pages/" + url.replace(/^\/insights\/alerts\//, "").replace(/[^A-Za-z0-9._-]/g, "_") + ".html";

/* ---------- practice → topic (the pairs used in alerts-data.js, plus the older practice names) ---------- */
const TOPIC = {};
A.forEach((a) => { if (a.practice && a.topic) TOPIC[a.practice.toLowerCase()] = a.topic; });
Object.entries({
  "Corporate": "Corporate & M&A", "Corporate and Commercial": "Corporate & M&A", "Mergers and Acquisitions": "Corporate & M&A",
  "Capital Markets": "Corporate & M&A", "Energy": "Corporate & M&A", "Oil & Gas and Energy": "Corporate & M&A", "Oil and Gas and Energy": "Corporate & M&A",
  "Competition Law": "Competition & Trade", "Trade and Customs": "Competition & Trade", "Trade Remedies": "Competition & Trade", "Competition": "Competition & Trade",
  "Intellectual Property": "TMT & Intellectual Property", "Intellectual Property Litigation": "TMT & Intellectual Property",
  "Technology, Media and Telecommunications": "TMT & Intellectual Property", "Technology, Media & Telecommunications": "TMT & Intellectual Property",
  "Employment Law": "Employment", "Employment": "Employment", "Tax": "Tax", "Tax and Revenue": "Tax", "Revenue Law": "Tax",
  "Maritime and Shipping": "Maritime & Shipping", "Shipping and Maritime": "Maritime & Shipping",
  "Banking and Finance": "Banking & Finance", "Banking & Finance": "Banking & Finance", "Fintech": "Banking & Finance",
  "Banking and Finance (Litigation)": "Dispute Resolution", "Banking and Finance Litigation": "Dispute Resolution",
  "Restructuring and Insolvency": "Restructuring & Insolvency", "Insolvency and Restructuring (Disputes)": "Restructuring & Insolvency",
  "Insolvency and Restructuring": "Restructuring & Insolvency",
  "Product Law": "Regulatory & Compliance", "White Collar Crimes": "Regulatory & Compliance", "Compliance and Investigations": "Regulatory & Compliance",
  "Family Law": "Dispute Resolution", "Probate & Administration": "Dispute Resolution", "Probate and Administration": "Dispute Resolution",
  "Construction and Arbitration": "Dispute Resolution", "Dispute Resolution": "Dispute Resolution", "Real Estate": "Real Estate",
  "Transaction News": "Transaction News",
  // older practice names with no topic of their own: put with the nearest existing topic (no new filter chips)
  "ESG": "Corporate & M&A", "Construction and Engineering": "Dispute Resolution", "Construction Litigation and Arbitration": "Dispute Resolution",
  "Hire Purchase and Leasing": "Banking & Finance", "Insurance and Reinsurance": "Banking & Finance", "Occupational Safety and Health": "Employment",
  "Healthcare": "Regulatory & Compliance", "Anti-Dumping and Trade Remedies": "Competition & Trade",
  "Immigration": "Employment", "Employment and Immigration": "Employment",
  "Intellectual Property and Technology, Media and Telecommunications": "TMT & Intellectual Property",
  "Intellectual Property Law": "TMT & Intellectual Property", "Intellectual Property & Product Law": "TMT & Intellectual Property",
  "Privacy and Data Protection": "TMT & Intellectual Property", "Personal Data Protection": "TMT & Intellectual Property",
  "Dispute Resolution and Arbitration": "Dispute Resolution", "Construction Litigation, Arbitration and Adjudication": "Dispute Resolution",
  "Construction, Arbitration and Adjudication": "Dispute Resolution",
  "Environment, Social and Governance": "Corporate & M&A", "Environmental Law": "Regulatory & Compliance",
  "Healthcare, Biotechnology and Pharmaceuticals": "Regulatory & Compliance", "Aviation": "Regulatory & Compliance",
  "Product Regulatory and Compliance": "Regulatory & Compliance", "White-Collar Crimes": "Regulatory & Compliance",
  "Islamic Finance": "Banking & Finance", "Wealth Management": "Banking & Finance", "Private Wealth Management": "Banking & Finance",
  "Insolvency": "Restructuring & Insolvency", "Mergers & Acquisition": "Corporate & M&A",
}).forEach(([k, v]) => { if (!TOPIC[k.toLowerCase()]) TOPIC[k.toLowerCase()] = v; });
// const topicOf = (practice) => {
//   if (!practice) return null;
//   const k = practice.toLowerCase().replace(/\s+/g, " ");
//   return TOPIC[k] || TOPIC[k.replace(/ & /g, " and ")] || TOPIC[k.replace(/ and /g, " & ")] || null;
// };
// (names compared loosely: "&" = "and", punctuation ignored, so "Environmental. Social and Governance" and
// "Technology, Media, and Telecommunications" find their topic)
const loose = (s) => s.toLowerCase().replace(/&/g, " and ").replace(/environmental/g, "environment").replace(/[^a-z]+/g, " ").trim();
const LOOSE = {};
Object.keys(TOPIC).forEach((k) => { LOOSE[loose(k)] = TOPIC[k]; });
// const topicOf = (practice) => (practice ? LOOSE[loose(practice)] || null : null);
// (then without a bracketed sub-area, then by key words: "Dispute Resolution (Medical Negligence)", "Fraud Asset
// Recovery and Commercial Litigation Arbitration Groups", "Telecommunications, Media and Technology (TMT)")
const WORDS = [
  [/social and governance|social governance|\besg\b/, "Corporate & M&A"],
  [/litigation|arbitration|dispute|negligence|fraud|adjudication|construction/, "Dispute Resolution"],
  [/telecom|technology|intellectual|data protection|privacy/, "TMT & Intellectual Property"],
  [/compliance|regulatory|environment|health|aviation/, "Regulatory & Compliance"],
  [/anti dumping|trade|competition|customs/, "Competition & Trade"],
  [/banking|finance|islamic|wealth/, "Banking & Finance"],
  [/insolvency|restructuring/, "Restructuring & Insolvency"],
  [/employment|immigration/, "Employment"], [/tax|revenue/, "Tax"], [/maritime|shipping/, "Maritime & Shipping"],
  [/real estate|property/, "Real Estate"], [/corporate|merger|acquisition|energy|governance|esg/, "Corporate & M&A"],
];
const topicOf = (practice) => {
  if (!practice) return null;
  const l = loose(practice), b = loose(practice.replace(/\([^)]*\)/g, " "));
  return LOOSE[l] || LOOSE[b] || (WORDS.find((w) => w[0].test(b)) || [])[1] || null;
};

/* ---------- the credit line: "Alert by A (Partner) and B (Associate) of the X Practice of Skrine." ---------- */
const CREDIT = /\bby\s+([\s\S]+?)\s+of\s+(?:the\s+)?([^()]+?)\s+(?:Sub-)?Practices?(?:\s+Group)?\s+(?:of|at)\s+Skrine/i;
function credit(text) {
  // const m = CREDIT.exec(text);
  // if (!m) return null;
  // (also "Alert by … of the Corporate Division / … Group of Skrine", and "Article by A (Consultant) of Skrine":
  // authors, no practice. "Please contact … of the X Practice" names contacts, not authors: left uncredited,
  // as in alerts-data.js)
  let m = CREDIT.exec(text);
  if (!m) {
    // freer wording: "Alert prepared by …", "Case Note by …", "… from Skrine's X Practice", "… of the X (Sub-area) Practice",
    // "… of the X Division / Groups", "A, B and C, Partners of Skrine", or no practice at all
    const s = /\b(?:Alert|Article|Update|Case Note|Case Commentary|Commentary)(?:\s+prepared)?\s+by\s+/i.exec(text);
    if (!s) return null;
    const rest = text.slice(s.index + s[0].length);
    const ROLE = /partner|associate|consultant|counsel|paralegal|head|pupil|senior/i;
    const roled = [...rest.matchAll(/(?:^|,|\band\b|&)\s*([^,()&]+?)\s*\(([^)]*)\)/g)].filter((x) => ROLE.test(x[2]));
    let names = roled.map((x) => x[1].replace(/^(?:and|by)\s+/i, "").replace(/^.*\bPractice\s+and\s+/i, "").trim());
    let after = roled.length ? rest.slice(roled[roled.length - 1].index + roled[roled.length - 1][0].length) : rest;
    if (!names.length) {
      const cut = /,?\s+(?:Partners?|Associates?|Consultants?)\s+of\b|\s+of\s+/i.exec(rest);
      if (!cut) return null;
      names = P.names(rest.slice(0, cut.index));
      after = rest.slice(cut.index);
    }
    // the practice: from the text after the first person's role, so "X of the Corporate Practice and Y of …" gives Corporate
    const first = roled.length ? rest.slice(roled[0].index + roled[0][0].length) : after;
    const pm = /(?:of|from)\s+(?:the\s+|our\s+)?(?:Skrine\W*s\s+)?(.+?)\s+(?:Sub-)?(?:Practices?|Groups?|Division)\b/i.exec(first)
      || /of\s+(?:the\s+)?(.+?)\s+of\s+Skrine/i.exec(first);
    const practice = pm && !/^Skrine$/i.test(pm[1].trim()) ? pm[1].trim().replace(/^the\s+/i, "") : null;
    return { names: names.filter((n) => n && n.length < 60), practice };
  }
  // the names: each one before its "(role)"; a person named without a role is the part before " of the …"
  const who = text.slice(m.index + m[0].indexOf(m[1]), m.index + m[0].length);
  // let names = [...who.matchAll(/(?:^|,|\band\b|&)\s*([^,()&]+?)\s*\(([^)]*)\)/g)].map((x) => x[1].replace(/^(?:and|by)\s+/i, "").trim());
  // (a second person after a practice: "… of the Banking & Finance Practice and B (Partner)" → B)
  let names = [...who.matchAll(/(?:^|,|\band\b|&)\s*([^,()&]+?)\s*\(([^)]*)\)/g)].map((x) => x[1].replace(/^(?:and|by)\s+/i, "").replace(/^.*\b(?:Practice|Group|Division)\s+and\s+/i, "").trim());
  if (!names.length) names = P.names(m[1]);
  names = names.filter((n) => n && !/\bof the\b/i.test(n));
  // the practice: the first one named (an alert by two practices files under the first)
  const pm = /of\s+(?:the\s+)?([^()]+?)\s+(?:Sub-)?Practices?\b/i.exec(who);
  let practice = (pm ? pm[1] : m[2]).trim().replace(/^the\s+/i, "");
  return { names, practice };
}

/* ---------- body: finalize.js's rules ---------- */
const report = { failed: [], noCredit: [], unknownPractice: {}, skrineLinks: {}, images: [], people: {} };
const todo = JSON.parse(fs.readFileSync(path.join(WORK, "todo.json"), "utf8"));
// old address → slug, for links between alerts: the older ones and the current ones (by title on the listing)
const urlToSlug = {};
const norm = (s) => dec(s).toLowerCase().replace(/[^a-z0-9㐀-鿿]+/g, "");
const listing = fs.existsSync(path.join(WORK, "listing.json")) ? JSON.parse(fs.readFileSync(path.join(WORK, "listing.json"), "utf8")) : todo;
const curByTitle = {};
A.forEach((a) => { curByTitle[norm(a.title)] = a; curByTitle[norm((a.label ? a.label + ": " : "") + a.title)] = a; });
listing.forEach((i) => { const a = curByTitle[norm(i.title)]; if (a) urlToSlug[decodeURI(i.url)] = slugify(a.title); });
// (--merge) links to the older alerts already kept go to their pages too
const oldByTitle = {};
OLD.index.forEach((a) => { oldByTitle[norm(a.title)] = a.slug; oldByTitle[norm((a.label ? a.label + ": " : "") + a.title)] = a.slug; });
listing.forEach((i) => { const sl = oldByTitle[norm(i.title)]; if (sl && !urlToSlug[decodeURI(i.url)]) urlToSlug[decodeURI(i.url)] = sl; });
// the listing title → title and label ("Transaction News: …" → label Transaction News)
function titled(listed) {
  let title = dec(listed), label = null;
  const lm = /^(Transactions? News|Employment Law Update|Alert)\s*:\s*/i.exec(title);
  if (lm) {
    title = title.slice(lm[0].length).trim();
    label = /^trans/i.test(lm[1]) ? "Transaction News" : /^employ/i.test(lm[1]) ? "Employment Law Update" : null;
  }
  return { title, label };
}
todo.forEach((t) => { if (!urlToSlug[decodeURI(t.url)]) urlToSlug[decodeURI(t.url)] = slugify(titled(t.title).title); });

function fixLinks(html, from) {
  return html.replace(/<a href="([^"]*)"([^>]*)>([\s\S]*?)<\/a>/g, (all, href, rest, text) => {
    let h = href.replace(/&amp;/g, "&");
    const who = text.replace(/<[^>]+>/g, "").trim();
    let m;
    if (/^(https?:)?\/\/(www\.)?skrine\.com/i.test(h)) h = h.replace(/^(https?:)?\/\/(www\.)?skrine\.com/i, "") || "/";
    if ((m = /^\/people\/[^/]+\/([^/?#]+)/i.exec(h))) {
      const s = m[1].toLowerCase();
      const to = PROFILES[s] ? "profile.html?p=" + s : (P.href(who) || "people.html");
      report.people[who] = to;
      return '<a href="' + to.replace(/&/g, "&amp;") + '">' + text + "</a>";
    }
    if (/^\/people(\/[^/]*)?\/?$/i.test(h)) {
      const to = P.href(who) || "people.html";
      report.people[who] = to;
      return '<a href="' + to.replace(/&/g, "&amp;") + '">' + text + "</a>";
    }
    if ((m = /^\/insights\/alerts\/[^?#]+/i.exec(h))) {
      const key = decodeURI(m[0]).replace(/\/$/, "");
      if (urlToSlug[key]) return '<a href="alert.html?a=' + encodeURIComponent(urlToSlug[key]) + '">' + text + "</a>";
    }
    if (/^\//.test(h)) {
      (report.skrineLinks[h] = report.skrineLinks[h] || []).push(from);
      return '<a href="https://www.skrine.com' + h.replace(/&/g, "&amp;") + '" target="_blank" rel="noopener">' + text + "</a>";
    }
    if (/^mailto:/i.test(h)) return '<a href="' + h.replace(/&/g, "&amp;") + '">' + text + "</a>";
    return all;
  });
}
const ENT = { "“": "&ldquo;", "”": "&rdquo;", "‘": "&lsquo;", "’": "&rsquo;", "–": "&ndash;", "—": "&mdash;", "…": "&hellip;", " ": " " };
const ent = (s) => s.replace(/[“”‘’–—… ]/g, (c) => ENT[c]);
const DISCLAIMER = /(This (article|alert|article\/alert|update) contains general information only|does not constitute legal advice)/i;
function toBody(blocks, from) {
  const out = [];
  blocks.forEach((b) => {
    if (b.k === "hr") return;
    let h = b.h;
    if (b.k === "p" && DISCLAIMER.test(plain(h))) return;
    const um = /^<u>([^]*)<\/u>$/.exec(h || "");
    if (b.k === "p" && um && !/<u>/.test(um[1]) && plain(um[1]).length < 160) { out.push("<h2>" + um[1].replace(/<\/?(strong|em)>/g, "").trim() + "</h2>"); return; }
    if (h) h = h.replace(/<\/?u>/g, "");
    if (b.k === "h") { out.push("<h2>" + h.replace(/<\/?strong>/g, "").trim() + "</h2>"); return; }
    if (b.k === "list") { out.push(h); return; }
    if (b.k === "table") {
      const rows = h.replace(/^<table>|<\/table>$/g, "").match(/<tr>[\s\S]*?<\/tr>/g) || [];
      const head = /<th[ >]/.test(rows[0] || "") ? "<thead>" + rows.shift() + "</thead>" : "";
      out.push('<div class="ar-table"><table>' + head + "<tbody>" + rows.join("") + "</tbody></table></div>");
      return;
    }
    const m = /^<strong>([^]*)<\/strong>$/.exec(h);
    if (m && !/<strong>/.test(m[1]) && plain(m[1]).length < 160) { out.push("<h2>" + m[1].replace(/<\/?u>/g, "").trim() + "</h2>"); return; }
    if (/<img /.test(h)) report.images.push(from + " " + h.match(/src="([^"]+)"/)[1]);
    out.push("<p>" + h + "</p>");
  });
  const seenRef = new Set();
  return out.map((s) => ent(fixLinks(s, from)).replace(/ id="(ref-\d+)"/g, (all, id) => (seenRef.has(id) ? "" : (seenRef.add(id), all))));
}
// the listing excerpt: the opening paragraph, shortened like alerts-data.js (about 230 characters, cut at a word)
function excerptOf(body) {
  const first = body.find((h) => /^<p>/.test(h) && !/^<p><em>[\s\S]*<\/em><\/p>$/.test(h) && plain(h).length > 40) || body.find((h) => /^<p>/.test(h)) || "";
  // (without the note numbers)
  const t = plain(first.replace(/<sup>[\s\S]*?<\/sup>/g, ""));
  if (t.length <= 230) return t;
  return t.slice(0, 230).replace(/\s+\S*$/, "").replace(/[\s,;:.–—-]+$/, "") + "…";
}

/* ---------- each alert ---------- */
const index = [], text = {};
const slugs = new Set(A.map((a) => slugify(a.title)).concat(OLD.index.map((a) => a.slug)));
todo.forEach((t) => {
  const f = path.join(WORK, pageFile(t.url));
  if (!fs.existsSync(f)) { report.failed.push(t.url + " (not fetched)"); return; }
  const url = "https://www.skrine.com" + t.url;
  const doc = new JSDOM(fs.readFileSync(f, "utf8"), { url }).window.document;
  // an element holding several notes (one page wraps all eight in <div id="edn1">): read them as loose notes,
  // each from its back link to the next line break (parse.js)
  // doc.querySelectorAll('[id^="edn"], [id^="ftn"]').forEach((d) => {
  //   if (d.querySelectorAll('a[href*="ednref"], a[href*="ftnref"]').length > 1) {
  //     d.removeAttribute("id");
  //     d.querySelectorAll('[id^="edn"], [id^="ftn"]').forEach((x) => x.removeAttribute("id"));
  //   }
  // });
  // (Word exports also put the note ids on wrappers around body text and on ordinary paragraphs: a note is only the
  // innermost element with a note id holding exactly one back link; the others lose the id, so their text stays in
  // the body, or is read as loose notes)
  // a page whose note links all point to note 1 while showing 1, 2, 3 … (amendments-to-listing-requirements):
  // each link is numbered by the number it shows
  const refLinks = [...doc.querySelectorAll('a[href^="#_edn"], a[href^="#_ftn"]')];
  const hrefs = refLinks.map((a) => a.getAttribute("href"));
  if (new Set(hrefs).size < hrefs.length) {
    refLinks.forEach((a) => {
      const shown = a.textContent.replace(/[\s \[\]]/g, "");
      if (/^\d+$/.test(shown)) a.setAttribute("href", a.getAttribute("href").replace(/\d+$/, shown));
    });
  }
  const NOTE = '[id^="edn"], [id^="ftn"]', BACK = 'a[href*="ednref"], a[href*="ftnref"]';
  // const marks = [...doc.querySelectorAll(NOTE)].map((d) => [d,
  //   d.querySelectorAll(BACK).length !== 1 || [...d.querySelectorAll(NOTE)].some((x) => x.querySelector(BACK))]);
  // (a note without a back link is kept when it is the only element with its id, holds no other note and the text
  // links to it: note 4 of bank-negara-malaysia-issues-new-policy-document-on-transfers-of-business)
  const all = [...doc.querySelectorAll(NOTE)];
  // (and has text: an empty <div id="edn2">&nbsp;</div> after the real note 2 is dropped)
  const lone = (d) => !!d.textContent.trim() && all.filter((x) => x.id === d.id).length === 1 && !d.querySelector(NOTE) &&
    !!doc.querySelector('a[href="#_' + d.id + '"]');
  const marks = all.map((d) => {
    const backs = d.querySelectorAll(BACK).length;
    return [d, backs > 1 || (backs === 0 && !lone(d)) || [...d.querySelectorAll(NOTE)].some((x) => x.querySelector(BACK))];
  });
  marks.forEach(([d, drop]) => { if (drop) d.removeAttribute("id"); });
  const r = parse(doc, url);
  if (r.error) { report.failed.push(t.url + " (" + r.error + ")"); return; }
  const { title, label } = titled(t.title);
  const slug = slugify(title);
  if (!slug) { report.failed.push(t.url + " (empty slug)"); return; }
  if (slugs.has(slug)) { report.failed.push(t.url + " (slug clash: " + slug + ")"); return; }
  slugs.add(slug);
  const body = toBody(r.blocks, slug);
  // the credit: the last paragraph that names a practice of Skrine
  let c = null;
  for (let k = body.length - 1; k >= 0 && !c; k--) c = credit(plain(body[k]));
  let practice = c ? c.practice : null;
  if (!practice && label === "Transaction News") practice = "Transaction News";
  let topic = label === "Transaction News" ? "Transaction News" : topicOf(practice);
  if (practice && !topic) (report.unknownPractice[practice] = report.unknownPractice[practice] || []).push(slug);
  if (!c && label !== "Transaction News") report.noCredit.push(t.date + " " + title);
  const names = c ? c.names : [];
  const authors = names.map((n) => { const fd = P.find(n); return { name: n, role: fd ? fd.group : null }; });
  const notes = r.notes.map((n) => ({ n: n.n, html: ent(fixLinks(n.html, slug)).replace(/<u>(<a [^>]*>[\s\S]*?<\/a>)<\/u>/g, "$1") }));
  index.push({ slug, title, label, date: t.date, topic, practice, authors: names.join(", "), excerpt: excerptOf(body) });
  const y = t.date.slice(0, 4);
  (text[y] = text[y] || {})[slug] = { slug, title, label, date: t.date, topic, practice, authors, body, notes };
});
// (--merge) the alerts already kept come along
const added = index.length;
if (MERGE) {
  OLD.index.forEach((a) => index.push(a));
  Object.keys(OLD.text).forEach((y) => { text[y] = Object.assign({}, OLD.text[y], text[y] || {}); });
}
index.sort((a, b) => (a.date < b.date ? 1 : a.date > b.date ? -1 : 0));

/* ---------- write ---------- */
fs.mkdirSync(OUT, { recursive: true });
const today = new Date().toISOString().slice(0, 10);
const years = Object.keys(text).sort();
fs.writeFileSync(OUT + "index.js", `/* =========================================================
   SKRINE — Older alerts (Archive): the list
   Source: skrine.com/insights/alerts — ${index.length} alerts, ${index[index.length - 1].date.slice(0, 7)} to ${index[0].date.slice(0, 7)}
   (fetched ${today}; design-tools/alert-crawl/archive.js). Newer alerts are in alerts-data.js.
   Same fields as alerts-data.js, plus slug. They are listed in the Archive (archive.js) and found by
   search; the full text of each is in alerts-archive/<year>.js, loaded by alert-page.js when one is opened.
   ========================================================= */
window.SKRINE_ALERTS_ARCHIVE = ${JSON.stringify(index, null, 1)};
`);
years.forEach((y) => {
  fs.writeFileSync(OUT + y + ".js", `/* SKRINE — Older alerts (Archive): the full text of the ${Object.keys(text[y]).length} alerts of ${y}, keyed by slug
   (same shape as alerts-full-data.js). Loaded by alert-page.js only when one of them is opened. */
window.SKRINE_ALERTS_ARCHIVE_TEXT = window.SKRINE_ALERTS_ARCHIVE_TEXT || {};
window.SKRINE_ALERTS_ARCHIVE_TEXT["${y}"] = ${JSON.stringify(text[y], null, 1)};
`);
});
fs.writeFileSync(path.join(WORK, "report.json"), JSON.stringify(report, null, 1));
console.log("added", added, MERGE ? "(merged)" : "");
console.log("alerts", index.length, "by year", years.map((y) => y + ":" + Object.keys(text[y]).length).join(" "));
console.log("failed", report.failed.length, "no credit", report.noCredit.length, "unknown practices", Object.keys(report.unknownPractice));
console.log("skrine.com links left", Object.keys(report.skrineLinks).length, "images", report.images.length);
