// India Desk's editable spots (used by build.js).
// Takes india-desk.html's <main> and returns
//   html:     the same markup with each editable part replaced by a shortcode (inc/india-desk-settings.php)
//   defaults: the design's own content -> content/india-desk-defaults.json
// Everything inside the page is editable (English only) except the section bar and "Explore more".
// Every pattern must be found; the build stops otherwise, i.e. india-desk.html has changed shape.
"use strict";

const ENT = { amp: "&", lt: "<", gt: ">", quot: '"', "#39": "'", apos: "'", rsquo: "’", lsquo: "‘", rdquo: "”", ldquo: "“",
  nbsp: " ", ndash: "–", mdash: "—", times: "×", middot: "·", hellip: "…", rarr: "→" };
const text = (s) => String(s || "").replace(/<!--[\s\S]*?-->/g, "").replace(/<[^>]+>/g, "")
  .replace(/&(#?\w+);/g, (m, e) => (e in ENT ? ENT[e] : /^#\d+$/.test(e) ? String.fromCharCode(+e.slice(1)) : m))
  .replace(/\s+/g, " ").trim();
const all = (src, re) => [...String(src).matchAll(re)];
const MON = { Jan: "01", Feb: "02", Mar: "03", Apr: "04", May: "05", Jun: "06", Jul: "07", Aug: "08", Sep: "09", Oct: "10", Nov: "11", Dec: "12" };

module.exports = function indiaDeskEditable(inner) {
  let s = inner;
  const D = { texts: {} };

  // a text: (before)(value)(after) -> before[skrine_india_text k]after
  function spot(key, re) {
    const m = s.match(re);
    if (!m) throw new Error("india-desk: not found: " + key);
    D.texts[key] = text(m[2]);
    s = s.replace(re, (x, a, b, c) => `${a}[skrine_india_text k="${key}"]${c}`);
  }
  // a region: (before)(inner)(after) -> before + code + after; returns the old inner
  function region(re, code, what) {
    const m = s.match(re);
    if (!m) throw new Error("india-desk: not found: " + what);
    s = s.replace(re, (x, a, b, c) => a + code + c);
    return m[2];
  }
  // a section's small label and heading
  const head = (id) => {
    spot(`${id}_eyebrow`, new RegExp(`(<section[^>]*id="${id}"[\\s\\S]*?<p class="eyebrow">)([^<]*)(<\\/p>)`));
    spot(`${id}_title`, new RegExp(`(<h2 class="pf-section-title" id="${id}-title">)([^<]*)(<\\/h2>)`));
  };

  /* ---------- hero ---------- */
  region(/(<p class="pa-hero-stats">)([\s\S]*?)(<\/p>)/, "[skrine_india_stats]", "hero stats");
  spot("lead", /(<p class="dk-lead">)([\s\S]*?)(<\/p>)/);
  const btn = region(/(<div class="dk-actions">\s*)(<a class="btn btn--solid" href="mailto:[^"]*">[\s\S]*?<\/a>)(\s*<a class="btn btn--outline")/, "[skrine_india_contact_button]", "contact button");
  D.texts.email = (btn.match(/mailto:([^"]*)/) || [])[1] || "";
  D.texts.contact_label = text(btn);

  /* ---------- overview ---------- */
  head("overview");
  spot("overview_lede", /(<section[^>]*id="overview"[\s\S]*?<p class="pf-lede">)([\s\S]*?)(<\/p>)/);
  const who = region(/(<div class="pf-cred-grid" style="margin-top:28px">)([\s\S]*?)(\s*<\/div>\s*<p class="pf-sub")/, "\n[skrine_india_who]", "who we help cards");
  D.who = all(who, /<article class="pf-cred">([\s\S]*?)<\/article>/g).map((m) => ({
    tag: text((m[1].match(/<span class="pf-cred-tag">([\s\S]*?)<\/span>/) || [])[1]),
    icon: (m[1].match(/<i class="fa-solid (fa-[a-z-]+)"/) || [, "fa-briefcase"])[1],
    title: text((m[1].match(/<h3 class="pf-cred-title">([\s\S]*?)<\/h3>/) || [])[1]),
    text: text((m[1].match(/<p>([\s\S]*?)<\/p>/) || [])[1]),
  }));
  spot("counsel_title", /(<p class="pf-sub" style="margin-top:32px">)([^<]*)(<\/p>)/);
  spot("counsel_text", /(<p class="pf-sub" style="margin-top:32px">\[skrine_india_text k="counsel_title"\]<\/p>\s*<p>)([\s\S]*?)(<\/p>)/);

  /* ---------- what we advise on ---------- */
  head("advice");
  const adv = region(/(<section[^>]*id="advice"[\s\S]*?<div class="pf-cred-grid">)([\s\S]*?)(\s*<\/div>\s*<\/div>\s*<\/section>)/, "\n[skrine_india_advice]", "advice cards");
  D.advice = all(adv, /<article class="pf-cred">([\s\S]*?)<\/article>/g).map((m) => ({
    icon: (m[1].match(/<i class="fa-solid (fa-[a-z-]+)"/) || [, "fa-briefcase"])[1],
    title: text((m[1].match(/<h3 class="pf-cred-title">([\s\S]*?)<\/h3>/) || [])[1]),
    items: all(m[1], /<li>([\s\S]*?)<\/li>/g).map((l) => text(l[1])).join("\n"),
  }));

  /* ---------- arbitration in malaysia ---------- */
  head("arbitration");
  spot("arbitration_intro", /(<section[^>]*id="arbitration"[\s\S]*?<div class="pf-section-body pf-overview">\s*<p>)([\s\S]*?)(<\/p>)/);
  const pts = region(/(<ol class="pf-matters dk-matters" style="margin-top:22px">)([\s\S]*?)(\s*<\/ol>)/, "\n[skrine_india_points]", "arbitration points");
  D.points = all(pts, /<p><strong>([\s\S]*?)<\/strong><\/p>/g).map((m) => ({ title: text(m[1]) }));
  spot("arbitration_statement", /(<p class="dk-statement">)([\s\S]*?)(<\/p>)/);
  spot("arbitration_close", /(<p style="margin-top:16px">)([\s\S]*?)(<\/p>)/);

  /* ---------- team members ---------- */
  head("team");
  const tm = region(/(<div class="pf-others-grid">)([\s\S]*?)(\s*<\/div>\s*<a class="pf-all-link")/, "\n[skrine_india_team]", "team");
  D.team = all(tm, /<a class="pf-other"[^>]*>[\s\S]*?<img src="([^"]*)"[\s\S]*?<span class="pf-other-name">([\s\S]*?)<\/span><span class="pf-other-role">([\s\S]*?)<\/span>/g)
    .map((m) => ({ name: text(m[2]), role: text(m[3]), photo: decodeURIComponent(m[1]).replace(/^(\.\.\/)+/, "") }));

  /* ---------- alerts ---------- */
  head("alerts");
  const al = region(/(<ul class="pf-talks dk-talks">)([\s\S]*?)(\s*<\/ul>)/, "\n[skrine_india_alerts]", "alerts");
  D.alerts = all(al, /<li><a href="([^"]*)"[^>]*><span class="dk-talk-date">([^<]*)<\/span><span class="dk-talk-title">([\s\S]*?)<\/span>/g).map((m) => {
    const d = m[2].trim().match(/^(\d{1,2}) ([A-Z][a-z]{2}) (\d{4})$/);
    if (!d) throw new Error("india-desk: alert date not understood: " + m[2]);
    return { title: text(m[3]), date: `${d[3]}-${MON[d[2]]}-${d[1].padStart(2, "0")}`, link: text(m[1]) };
  });

  /* ---------- contact band ---------- */
  spot("contact_eyebrow", /(<section class="pf-contact[\s\S]*?<p class="eyebrow">)([^<]*)(<\/p>)/);
  spot("contact_title", /(<section class="pf-contact[\s\S]*?<h2>)([^<]*)(<\/h2>)/);
  region(/(<div class="pf-contact-actions">\s*)(<a class="btn btn--light" href="mailto:[^"]*">[\s\S]*?<\/a>)(\s*<\/div>)/, "[skrine_india_contact_email]", "contact email");

  for (const k of ["who", "advice", "points", "team", "alerts"]) if (!D[k].length) throw new Error("india-desk: no " + k);
  return { html: s, defaults: D };
};
