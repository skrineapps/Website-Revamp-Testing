// China Desk's editable spots (used by build.js).
// Takes china-desk.html's <main> and returns
//   html:     the same markup with each editable part replaced by a shortcode (inc/china-desk-settings.php)
//   defaults: the design's own content for those parts -> content/china-desk-defaults.json
// Editable: the line(s) under the title, Overview, One-stop legal services, What we do, Setting up in
// Malaysia, Team members and Insights. Every field has an English and a Chinese version.
// Every pattern must be found; the build stops otherwise, i.e. china-desk.html has changed shape.
"use strict";

const ENT = { amp: "&", lt: "<", gt: ">", quot: '"', "#39": "'", apos: "'", rsquo: "’", lsquo: "‘", rdquo: "”", ldquo: "“",
  nbsp: " ", ndash: "–", mdash: "—", times: "×", middot: "·", hellip: "…" };
const text = (s) => String(s || "").replace(/<!--[\s\S]*?-->/g, "").replace(/<br\s*\/?>/g, "\n").replace(/<[^>]+>/g, "")
  .replace(/&(#?\w+);/g, (m, e) => (e in ENT ? ENT[e] : /^#\d+$/.test(e) ? String.fromCharCode(+e.slice(1)) : m))
  .replace(/[ \t]+/g, " ").replace(/ *\n */g, "\n").trim();
const all = (src, re) => [...String(src).matchAll(re)];
const MON = { Jan: "01", Feb: "02", Mar: "03", Apr: "04", May: "05", Jun: "06", Jul: "07", Aug: "08", Sep: "09", Oct: "10", Nov: "11", Dec: "12" };

module.exports = function chinaDeskEditable(inner) {
  let s = inner;
  const D = { texts: {} };

  // (before)(inner)(after) -> before + code + after; returns the old inner
  function region(re, code, what) {
    const m = s.match(re);
    if (!m) throw new Error("china-desk: not found: " + what);
    s = s.replace(re, (x, a, b, c) => a + code + c);
    return m[2];
  }
  const strip = (h) => h.replace(/<!--[\s\S]*?-->/g, "");

  /* ---------- hero: the numbers line and the lines under the title ---------- */
  region(/(<p class="pa-hero-stats">)([\s\S]*?)(<\/p>)/, "[skrine_china_stats]", "hero stats");
  const lead = region(/(<\/p>\s*)(<p class="dk-lead">[\s\S]*?<\/p>\s*<p class="dk-lead-zh"[^>]*>[\s\S]*?<\/p>)(\s*<div class="dk-actions">)/, "[skrine_china_lead]", "hero lead");
  D.texts.lead_en = text((lead.match(/<p class="dk-lead">([\s\S]*?)<\/p>/) || [])[1]);
  D.texts.lead_zh = text((lead.match(/<p class="dk-lead-zh"[^>]*>([\s\S]*?)<\/p>/) || [])[1]);

  /* ---------- overview: both languages and the four facts ---------- */
  const ov = strip(region(/(<div class="dk-lang"[\s\S]*?<\/div>\s*)([\s\S]*?<div class="dk-facts">[\s\S]*?<\/div>\s*<\/div>)(\s*<\/div>\s*<\/section>)/, "\n[skrine_china_overview]", "overview"));
  const block = (lang) => {
    const b = ov.match(new RegExp(`<div data-lang="${lang}"[^>]*>([\\s\\S]*?)<\\/div>`));
    if (!b) throw new Error("china-desk: overview " + lang + " not found");
    const lede = text((b[1].match(/<p class="pf-lede">([\s\S]*?)<\/p>/) || [])[1]);
    const parts = all(b[1], /<p class="pf-sub">([\s\S]*?)<\/p>\s*((?:<p>[\s\S]*?<\/p>\s*)+)/g)
      .map((m) => ({ heading: text(m[1]), text: all(m[2], /<p>([\s\S]*?)<\/p>/g).map((p) => text(p[1])).join("\n\n") }));
    return { lede, parts };
  };
  const en = block("en"), zh = block("zh");
  D.texts.overview_lede_en = en.lede;
  D.texts.overview_lede_zh = zh.lede;
  D.overview = Array.from({ length: Math.max(en.parts.length, zh.parts.length) }, (x, i) => ({
    heading_en: (en.parts[i] || {}).heading || "", text_en: (en.parts[i] || {}).text || "",
    heading_zh: (zh.parts[i] || {}).heading || "", text_zh: (zh.parts[i] || {}).text || "",
  }));
  D.facts = all(ov, /<div class="dk-fact"><b[^>]*>([\s\S]*?)<\/b><span>([\s\S]*?)<\/span><\/div>/g)
    .map((m) => ({ number: text(m[1]), text_en: text(m[2]), text_zh: "" }));
  if (!D.overview.length || !D.facts.length) throw new Error("china-desk: overview has changed shape");

  /* ---------- one-stop legal services ---------- */
  const os = region(/(<ol class="pf-matters dk-matters">)([\s\S]*?)(\s*<\/ol>)/, "\n[skrine_china_onestop]", "one-stop list");
  D.onestop = all(os, /<li class="pf-matter">[\s\S]*?<p><strong>([\s\S]*?)<\/strong><span lang="zh">([\s\S]*?)<\/span><\/p><\/li>/g)
    .map((m) => ({ en: text(m[1]), zh: text(m[2]) }));
  if (!D.onestop.length) throw new Error("china-desk: no one-stop items");

  /* ---------- what we do (practice areas) ---------- */
  const pr = strip(region(/(<div class="pa-related-list" id="deskPractices">)([\s\S]*?)(\s*<\/div>\s*<\/div>\s*<\/section>)/, "\n[skrine_china_practices]", "practice list"));
  D.practices = all(pr, /<details class="pa-rel[^"]*"[^>]*>([\s\S]*?)<\/details>/g).map((m) => {
    const c = m[1];
    const body = (c.match(/<div class="pa-rel-body"[^>]*>([\s\S]*?)<div class="dk-rel-foot"/) || [, ""])[1];
    const foot = (c.match(/<div class="dk-rel-foot"[^>]*>([\s\S]*)<\/div>\s*<\/div>/) || [, ""])[1];
    return {
      name_zh: text((c.match(/<span class="pa-rel-name"><span lang="zh">([\s\S]*?)<\/span>/) || [])[1]),
      name_en: text((c.match(/<span class="dk-rel-en">([\s\S]*?)<\/span>/) || [])[1]),
      body_zh: all(body, /<p>([\s\S]*?)<\/p>/g).map((p) => text(p[1])).join("\n\n"),
      body_en: "",
      // // one per line: name as in People | Chinese name | shorter name to show (both optional)
      // people: all(foot, /<a class="dk-chip" data-person="([^"]*)">([^<]*)(?:<span lang="zh">([^<]*)<\/span>)?<\/a>/g)
      //   .map((p) => {
      //     const full = text(p[1]), shown = text(p[2]);
      //     return [full, text(p[3]), shown && shown !== full ? shown : ""].join(" | ").replace(/( \| )+$/, "");
      //   }).join("\n"),
      // the lawyer chip: chosen from People, with an optional Chinese name and a shorter name to show
      ...(() => {
        const p = (foot.match(/<a class="dk-chip" data-person="([^"]*)">([^<]*)(?:<span lang="zh">([^<]*)<\/span>)?<\/a>/) || []);
        const full = text(p[1]), shown = text(p[2]);
        return { person: full, person_zh: text(p[3]), person_shown: shown && shown !== full ? shown : "" };
      })(),
      checklist: /href="#setting-up"/.test(foot) ? "yes" : "no",
      link: text((foot.match(/<a class="dk-rel-link" href="([^"]*)"/) || [])[1]),
    };
  });
  if (D.practices.length < 2 || D.practices.some((p) => !p.name_zh || !p.body_zh)) throw new Error("china-desk: practice list has changed shape");

  /* ---------- setting up in malaysia ---------- */
  const su = region(/(<div class="pf-cred-grid">)([\s\S]*?)(\s*<\/div>\s*<\/div>\s*<\/section>)/, "\n[skrine_china_setup]", "setting up");
  D.setup = all(su, /<article class="pf-cred">([\s\S]*?)<\/article>/g).map((m) => {
    const c = m[1];
    const note = c.match(/<p class="dk-note"><strong lang="zh">([\s\S]*?)<\/strong>\s*<span lang="zh">([\s\S]*?)<\/span><br>([\s\S]*?)<\/p>/) || [];
    return {
      tag_en: text((c.match(/<span class="pf-cred-tag">([\s\S]*?)<\/span>/) || [])[1]),
      title_zh: text((c.match(/<h3 class="pf-cred-title">[\s\S]*?<span lang="zh">([\s\S]*?)<\/span>/) || [])[1]),
      icon: (c.match(/<i class="fa-solid (fa-[a-z-]+)"/) || [, "fa-briefcase"])[1],
      items: all(c, /<li><span lang="zh">([\s\S]*?)<\/span><small>([\s\S]*?)<\/small><\/li>/g).map((l) => text(l[1]) + " | " + text(l[2])).join("\n"),
      note_title_zh: text(note[1]), note_zh: text(note[2]), note_en: text(note[3]),
    };
  });
  if (!D.setup.length) throw new Error("china-desk: no setting-up cards");

  /* ---------- team members ---------- */
  const tm = region(/(<div class="pf-others-grid">)([\s\S]*?)(\s*<\/div>\s*<a class="pf-all-link")/, "\n[skrine_china_team]", "team");
  D.team = all(tm, /<a class="pf-other"[^>]*>[\s\S]*?<img src="([^"]*)"[\s\S]*?<span class="pf-other-name">([\s\S]*?)<\/span><span class="pf-other-role">([\s\S]*?)<\/span>/g)
    .map((m) => ({
      name: text(m[2]), name_zh: "", role_en: text(m[3]), role_zh: "",
      // "../current%20design/images/people/X.png" -> "current design/images/people/X.png" (served from the theme)
      photo: decodeURIComponent(m[1]).replace(/^(\.\.\/)+/, ""),
    }));
  if (!D.team.length) throw new Error("china-desk: no team members");

  /* ---------- insights: year tabs + list are drawn from the alerts and the list below ---------- */
  const ins = region(/(<section class="pf-section reveal" id="insights"[\s\S]*?<div class="pf-section-body">)([\s\S]*?)(\s*<\/div>\s*<\/section>)/, "\n[skrine_china_insights]", "insights");
  D.insights = all(ins, /<li data-year="\d+"><a href="([^"]*)"[^>]*><span class="dk-talk-date">([^<]*)<\/span><span class="dk-talk-title"[^>]*>([\s\S]*?)<\/span>/g).map((m) => {
    const d = m[2].trim().match(/^(\d{1,2}) ([A-Z][a-z]{2}) (\d{4})$/);
    if (!d) throw new Error("china-desk: insight date not understood: " + m[2]);
    return { title: text(m[3]), date: `${d[3]}-${MON[d[2]]}-${d[1].padStart(2, "0")}`, link: text(m[1]) };
  });
  if (!D.insights.length) throw new Error("china-desk: no insights");
  D.texts.insights_mode = "both";
  D.texts.insights_heading = text((ins.match(/<p class="pf-sub">([^<]*)/) || [, "Legal updates in Chinese"])[1]);

  return { html: s, defaults: D };
};
