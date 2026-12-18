// The home page's editable spots (used by build.js).
// Takes the home page's <main> (with "new%20design/" already removed) and the design's hero script,
// and returns
//   html:     the same markup with each editable spot replaced by its shortcode (inc/home-settings.php)
//   defaults: the design's own values for those spots -> content/home-defaults.json
// Every pattern must be found once; the build stops otherwise, i.e. index.html has changed shape.
"use strict";

const ENT = { amp: "&", lt: "<", gt: ">", quot: '"', "#39": "'", apos: "'", rsquo: "’", lsquo: "‘", rdquo: "”", ldquo: "“",
  nbsp: " ", ndash: "–", mdash: "—", times: "×", middot: "·", hellip: "…" };
const text = (s) => String(s).replace(/<!--[\s\S]*?-->/g, "").replace(/<[^>]+>/g, "")
  .replace(/&(#?\w+);/g, (m, e) => (e in ENT ? ENT[e] : /^#\d+$/.test(e) ? String.fromCharCode(+e.slice(1)) : m))
  .replace(/\s+/g, " ").trim();
const html = (s) => String(s).replace(/<!--[\s\S]*?-->/g, "").replace(/\s+/g, " ").trim();
const url = (s) => text(s);

function one(src, re, what) {
  const m = src.match(re);
  if (!m) throw new Error("home: not found: " + what);
  return m;
}
function all(src, re) { return [...src.matchAll(re)]; }

module.exports = function homeEditable(inner, heroJs) {
  const texts = {};
  let s = inner;

  // a text spot: (before)(value)(after) -> before[skrine_home_text k]after
  function spot(key, re, isHtml) {
    const m = one(s, re, key);
    texts[key] = isHtml ? html(m[2]) : text(m[2]);
    s = s.replace(re, `$1[skrine_home_text k="${key}"]$3`);
  }
  // a button: (before)<a href class>label <i></a>
  function link(key, re, cls) {
    const m = one(s, re, key);
    texts[key] = { label: text(m[3]), url: url(m[2]) };
    s = s.replace(re, `$1[skrine_home_link k="${key}"${cls ? ` class="${cls}"` : ""}]`);
  }
  // a region: (before)(inner)(after) -> before + code + after; returns the old inner
  function region(re, code, what) {
    const m = one(s, re, what);
    s = s.replace(re, `$1${code}$3`);
    return m[2];
  }

  /* ---------- hero ---------- */
  spot("hero_eyebrow", /(<p class="hero-eyebrow"><span><\/span>)([^<]*)(<\/p>)/);
  spot("hero_sub", /(<p class="hero-sub">)([^<]*)(<\/p>)/);
  link("hero_btn1", /(<div class="hero-actions">\s*)<a href="([^"]*)" class="btn btn--solid">([^<]*?)\s*<i class="fa-solid fa-arrow-right"><\/i><\/a>/);
  link("hero_btn2", /(\[skrine_home_link k="hero_btn1"\]\s*)<a href="([^"]*)" class="btn btn--outline">([^<]*?)\s*<i class="fa-solid fa-arrow-right"><\/i><\/a>/, "btn btn--outline");
  const ros = region(/(<ul class="hero-rosettes"[^>]*>)([\s\S]*?)(\s*<\/ul>)/, "[skrine_home_rosettes]", "hero rosettes");
  const rosettes = all(ros, /<li>(?:<a href="([^"]*)">)?<img src="([^"]*)" alt="([^"]*)"(?: width="(\d+)" height="(\d+)")?[^>]*>/g).map((m) => {
    const r = { image: url(m[2]), alt: text(m[3]), link: m[1] ? url(m[1]) : "" };
    if (m[4]) { r.width = +m[4]; r.height = +m[5]; }
    return r;
  });
  if (!rosettes.length) throw new Error("home: no hero rosettes");
  const values = all(heroJs, /\{ zoom: [\d.]+, line: "([^"]*)" \}/g).map((m) => m[1]);
  if (values.length !== 3) throw new Error("home: hero-immersive.js VALUES changed");
  values.forEach((v, i) => { texts["value_" + (i + 1)] = v; });
  texts.hero_image = "";
  texts.hero_focus = "right";

  /* ---------- global network ---------- */
  spot("network_eyebrow", /(<div class="network-copy reveal">\s*<p class="eyebrow">)([^<]*)(<\/p>)/);
  spot("network_title", /(<h2 class="section-title section-title--left">)([^<]*)(<\/h2>)/);
  // 2.24.0: the paragraph under the heading ("For six decades…"), before the Lex Mundi logo (the first network-body)
  spot("network_intro", /(<p class="network-body">)([\s\S]*?)(<\/p>)/, true);
  spot("network_lead", /(<p class="network-lead">)([\s\S]*?)(<\/p>)/, true);
  // spot("network_body", /(<p class="network-body">)([\s\S]*?)(<\/p>)/, true);
  // (2.24.0: the second network-body, under the Lex Mundi logo; the first is network_intro by now)
  spot("network_body", /(<p class="network-body">)(?!\[skrine_home_text)([\s\S]*?)(<\/p>)/, true);
  spot("assoc_eyebrow", /(<p class="nwa-eyebrow">)([^<]*)(<\/p>)/);
  // spot("assoc_intro", /(<p class="nwa-intro">)([\s\S]*?)(<\/p>)/, true);   (2.24.0: removed from the design)
  const card = region(/(<div class="nwa-card">)([\s\S]*?<span class="nwa-bar" aria-hidden="true"><\/span>)(\s*<\/div>)/, "\n[skrine_home_memberships]", "memberships").replace(/<!--[\s\S]*?-->/g, "");
  // const tabs = all(card, /<span class="nwa-abbr">([^<]*)<\/span><span class="nwa-cat">([^<]*)<\/span>/g);
  // const panels = all(card, /<h3 class="nwa-name">([^<]*)<\/h3>\s*(?:<p class="nwa-what">([\s\S]*?)<\/p>)?\s*(?:<p class="nwa-why">([\s\S]*?)<\/p>)?/g);
  // (2.40.10) a tab can hold several associations (INTA, AIPPI, APAA & LES): each is its own item in the
  // Customizer list, and items with the same "group" share one tab (its label is the group)
  const tabs = all(card, /<button[^>]*aria-controls="([^"]+)"[^>]*><span class="nwa-abbr">([^<]*)<\/span><span class="nwa-cat">([^<]*)<\/span>/g);
  const oneAssoc = (html) => {
    const m = html.match(/<h3 class="nwa-name">([^<]*)<\/h3>\s*(?:<p class="nwa-what">([\s\S]*?)<\/p>)?\s*(?:<p class="nwa-why">([\s\S]*?)<\/p>)?/);
    if (!m) throw new Error("home: a membership without its name");
    return { name: text(m[1]), what: text(m[2] || ""), why: text(m[3] || "") };
  };
  const block = (id, cls) => {
    const at = card.search(new RegExp('<div class="' + cls + '[^"]*"[^>]*id="' + id + '"'));
    if (at < 0) throw new Error("home: no panel " + id);
    let depth = 0, re = /<\/?div\b/g; re.lastIndex = at;
    for (let m; (m = re.exec(card)); ) { depth += m[0] === "<div" ? 1 : -1; if (!depth) return card.slice(at, m.index); }
    throw new Error("home: panel " + id + " not closed");
  };
  if (!tabs.length) throw new Error("home: no memberships");
  const memberships = [];
  for (const t of tabs) {
    const panel = block(t[1], "nwa-panel");
    const subs = all(panel, /<button[^>]*class="nwa-sub[^"]*"[^>]*aria-controls="([^"]+)"[^>]*>([^<]*)<\/button>/g);
    if (!subs.length) { memberships.push({ abbr: text(t[2]), category: text(t[3]), group: "", ...oneAssoc(panel) }); continue; }
    for (const sb of subs) memberships.push({ abbr: text(sb[2]), category: text(t[3]), group: text(t[2]), ...oneAssoc(block(sb[1], "nwa-subpanel")) });
  }

  /* ---------- cases & transactions (the deals list itself is [skrine_deals], set up by build.js) ---------- */
  spot("deals_eyebrow", /(id="deals"[\s\S]*?<p class="eyebrow">)([^<]*)(<\/p>)/);
  spot("deals_title", /(id="deals"[\s\S]*?<h2 class="section-title">)([^<]*)(<\/h2>)/);
  // spot("deals_deck", /(id="deals"[\s\S]*?<p class="section-deck">)([^<]*)(<\/p>)/);   (2.24.0: removed from the design)
  link("deals_cta", /(\[skrine_deals\][\s\S]*?<div class="section-cta reveal">\s*)<a href="([^"]*)" class="btn btn--outline">([^<]*?)\s*<i class="fa-solid fa-arrow-right"><\/i><\/a>/, "btn btn--outline");

  /* ---------- in the spotlight (its cards come from the latest Alerts and Publications) ---------- */
  spot("spotlight_eyebrow", /(id="spotlight"[\s\S]*?<p class="eyebrow">)([^<]*)(<\/p>)/);
  spot("spotlight_title", /(id="spotlight"[\s\S]*?<h2 class="section-title">)([^<]*)(<\/h2>)/);

  /* ---------- awards: the whole inside of the section ---------- */
  const aw = region(/(<div class="awards-inner">)([\s\S]*)(<\/div>\s*<\/section>\s*)$/, "\n[skrine_home_awards]\n", "awards");
  texts.awards_eyebrow = text(one(aw, /<header class="awards-head[\s\S]*?<p class="eyebrow eyebrow--foil">([^<]*)<\/p>/, "awards eyebrow")[1]);
  texts.awards_title = text(one(aw, /<h2 class="awards-title[^"]*">([^<]*)<\/h2>/, "awards title")[1]);
  texts.awards_deck = text(one(aw, /<p class="awards-deck">([^<]*)<\/p>/, "awards deck")[1]);

  const award_leads = all(aw, /<article class="award-lead[^"]*">([\s\S]*?)<\/article>/g).map((a) => {
    const c = a[1];
    const img = c.match(/<span class="award-rosette([^"]*)"><img src="([^"]*)" alt="([^"]*)"/) || [];
    const big = c.match(/<p class="award-big"><span class="foil[^"]*"[^>]*>([^<]*)<\/span><span class="award-big-label">([\s\S]*?)<\/span><\/p>/) || [];
    const note = c.match(/<button type="button" class="award-note-btn"[^>]*>(?:<span class="foil">([^<]*)<\/span>)?([\s\S]*?)<i /) ||
      c.match(/<p class="award-note">(?:<span class="foil">([^<]*)<\/span>)?([\s\S]*?)<\/p>/) || [];
    const list = c.match(/<p class="award-list">([\s\S]*?)<\/p>/);
    return {
      image: img[2] ? url(img[2]) : "", shape: /--badge/.test(img[1] || "") ? "badge" : "rosette", alt: text(img[3] || ""),
      source: text((c.match(/<p class="award-src">([\s\S]*?)<\/p>/) || [, ""])[1]),
      number: text(big[1] || ""), label: text(big[2] || ""), list: list ? text(list[1]) : "",
      note_number: text(note[1] || ""), note_text: text(note[2] || ""),
      names: all(c, /<li>(?:<a href="([^"]*)">)?([^<]+)(?:<\/a>)?<\/li>/g).map((n) => text(n[2]) + (n[1] ? " | " + url(n[1]) : "")).join("\n"),
    };
  });
  if (!award_leads.length) throw new Error("home: no award lead cards");

  // 2.30.0: the rolling "Firm awards" list was taken off the home page
  // const awards_roll = [];
  // 2.32.2: back on the home page
  texts.roll_label = text(one(aw, /<p class="aw-side-label">([^<]*)<\/p>/, "awards roll label")[1]);
  const figs = all(aw, /<figure class="aw-item[^"]*"[^>]*>\s*<blockquote>([\s\S]*?)<\/blockquote>\s*<figcaption>([\s\S]*?)<\/figcaption>/g);
  const idx = all(aw, /<span class="aw-yr">([^<]*)<\/span><span class="aw-src">([^<]*)<\/span>/g);
  if (!figs.length || figs.length !== idx.length) throw new Error("home: firm awards and their index don't pair up");
  const awards_roll = figs.map((f, i) => ({ title: text(f[1]), caption: text(f[2]), year: text(idx[i][1]), source: text(idx[i][2]) }));

  const rk = one(aw, /<section class="ranked[\s\S]*?<\/section>/, "individually ranked")[0];
  texts.ranked_eyebrow = text(one(rk, /<p class="eyebrow eyebrow--foil">([^<]*)<\/p>/, "ranked eyebrow")[1]);
  texts.ranked_title = text(one(rk, /<h3 class="ranked-title"[^>]*>([^<]*)<\/h3>/, "ranked title")[1]);
  const ranked = all(rk, /<a class="rs-card" href="([^"]*)">([\s\S]*?)<\/a><\/li>/g).map((m) => {
    const c = m[2];
    const g = (cls) => text((c.match(new RegExp(`<span class="${cls}">([\\s\\S]*?)</span>`)) || [, ""])[1]);
    return { name: g("rs-name"), tier: g("rs-tier"), directory: g("rs-dir"), area: g("rs-meta"),
      photo: url((c.match(/<img src="([^"]*)"/) || [, ""])[1]), link: url(m[1]) };
  });
  if (!ranked.length) throw new Error("home: no individually ranked lawyers");

  if (/\[skrine_home_text k="[^"]*"\][^<]*\[skrine_home_text/.test(s)) throw new Error("home: two spots ran together");
  return { html: s, defaults: { texts, rosettes, memberships, award_leads, awards_roll, ranked } };
};
