// Careers' editable spots (used by build.js).
// Takes careers.html's <main> (after build.js has turned the "Open roles" lists into [skrine_jobs]) and returns
//   html:     the same markup with each editable part replaced by a shortcode (inc/careers-settings.php)
//   defaults: the design's own content -> content/careers-defaults.json
// Editable: every heading, paragraph, button and photo (with captions and focal points), the carousel,
// the five Life at Skrine chapters and the four ways in under "Join us". Not editable: the layout itself
// (which chapter has a dragon-crew stack of photos, which the long-service years, …).
// Each chapter's "Recent moments" are the newest Life at Skrine stories of its section (inc/life.php);
// the design's lists are kept only for before the stories are imported.
// Inline styling is kept as simple marks: *word* = the red italic (<em>) or the brush stroke
// (<span class="brush">), whichever the heading uses; **words** = bold (<strong>).
// Every pattern must be found; the build stops otherwise, i.e. careers.html has changed shape.
"use strict";

const ENT = { amp: "&", lt: "<", gt: ">", quot: '"', "#39": "'", apos: "'", rsquo: "’", lsquo: "‘", rdquo: "”", ldquo: "“",
  nbsp: " ", ndash: "–", mdash: "—", times: "×", middot: "·", hellip: "…", rarr: "→" };
const unent = (s) => String(s).replace(/&(#?\w+);/g, (m, e) => (e in ENT ? ENT[e] : /^#\d+$/.test(e) ? String.fromCharCode(+e.slice(1)) : m));
const text = (s) => unent(String(s || "").replace(/<!--[\s\S]*?-->/g, "").replace(/<[^>]+>/g, "")).replace(/\s+/g, " ").trim();
const marked = (s) => text(String(s || "")
  .replace(/<strong>([\s\S]*?)<\/strong>/g, "**$1**")
  .replace(/<em>([\s\S]*?)<\/em>/g, "*$1*")
  .replace(/<span class="brush">([\s\S]*?)<\/span>/g, "*$1*"));
const all = (src, re) => [...String(src).matchAll(re)];
const attr = (tag, name) => { const m = String(tag).match(new RegExp(`\\b${name}="([^"]*)"`)); return m ? unent(m[1]) : ""; };
const path = (src) => decodeURIComponent(String(src)).replace(/^(\.\.\/)+/, "");
const focusOf = (tag) => ((attr(tag, "style").match(/object-position:\s*([\d.]+% [\d.]+%)/) || [])[1]) || "";
const one = (src, re, what) => { const m = String(src).match(re); if (!m) throw new Error("careers: not found: " + what); return m; };

// the chapters, in the design's order, and the Life at Skrine section each lists its stories from
const CHAPTERS = ["development", "dragons", "socials", "responsibility", "awards"];
const ROUTES = { Lawyer: "lawyer", Pupil: "pupil", Attachment: "attachment", "Office Support": "support" };

module.exports = function careersEditable(inner) {
  // let s = inner;
  // (Dec 2026) markup the design has commented out (old buttons, a removed card) is dropped first,
  // so it is never mistaken for the real thing; plain comments are kept
  let s = String(inner).replace(/<!--((?!-->)[\s\S])*?-->/g, (m) => (/<[a-z]/i.test(m) ? "" : m));
  const D = { texts: {}, images: {}, lists: {}, moments: {} };

  function spot(key, re, keepMarks) {
    const m = one(s, re, key);
    D.texts[key] = keepMarks ? marked(m[2]) : text(m[2]);
    s = s.replace(re, (x, a, b, c) => `${a}[skrine_cr_text k="${key}"]${c}`);
  }
  function region(re, code, what) {
    const m = one(s, re, what);
    s = s.replace(re, (x, a, b, c) => a + code + c);
    return m[2];
  }
  const buttons = (html, what) => {
    const b = all(html, /<a href="([^"]*)" class="btn [^"]*"[^>]*>([\s\S]*?)<\/a>/g);
    // if (b.length < 2) throw new Error("careers: buttons not found: " + what);
    // (Dec 2026) the top of the page now has one button; a missing second one is left empty
    if (!b.length) throw new Error("careers: buttons not found: " + what);
    const out = b.slice(0, 2).map((m) => ({ label: text(m[2]), url: unent(m[1]) }));
    while (out.length < 2) out.push({ label: "", url: "" });
    return out;
  };
  const polaroids = (html) => all(html, /<figure class="kit-polaroid[^"]*"(?![^>]*aria-hidden)[^>]*>(<img[^>]*>)<figcaption>([\s\S]*?)<\/figcaption><\/figure>/g)
    .map((m) => ({ image: path(attr(m[1], "src")), caption: text(m[2]), focus: focusOf(m[1]) }));

  /* ---------- hero ---------- */
  spot("hero_eyebrow", /(<div class="cr-hero-copy reveal">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("hero_title", /(<h1 class="cr-hero-title">)([\s\S]*?)(<\/h1>)/, true);
  spot("hero_lead", /(<p class="cr-hero-lead">)([\s\S]*?)(<\/p>)/);
  spot("hero_motto", /(<p class="cr-hero-motto">)([\s\S]*?)(<\/p>)/);
  [D.texts.hero_btn1, D.texts.hero_btn2] = buttons(region(/(<div class="cr-hero-copy reveal">[\s\S]*?<div class="kit-actions">\s*)([\s\S]*?)(\s*<\/div>\s*<\/div>\s*<div class="cr-hero-fan)/, '[skrine_cr_buttons k="hero"]', "hero buttons"), "hero");
  D.lists.fan = polaroids(region(/(<div class="cr-hero-fan reveal" aria-hidden="true">)([\s\S]*?)(\s*<\/div>\s*<\/section>)/, "[skrine_cr_fan]", "hero photos"));
  if (D.lists.fan.length !== 4) throw new Error("careers: expected four hero photos");

  /* ---------- how we look after our people ---------- */
  spot("values_eyebrow", /(<section class="cr-values cr-wrap">\s*<header class="reveal">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("values_title", /(<section class="cr-values cr-wrap">[\s\S]*?<h2 class="kit-title">)([\s\S]*?)(<\/h2>)/, true);
  D.lists.values = all(region(/(<ol class="kit-list cr-values-list">)([\s\S]*?)(<\/ol>)/, "[skrine_cr_values]", "values"),
    /<li[^>]*><h3>([\s\S]*?)<\/h3><p>([\s\S]*?)<\/p><\/li>/g).map((m) => ({ title: text(m[1]), text: marked(m[2]) }));

  /* ---------- the carousel (the design repeats the photos once so the strip loops; the theme does that itself) ---------- */
  D.lists.marquee = polaroids(region(/(<div class="kit-marquee-track">)([\s\S]*?)(\s*<\/div>\s*<\/div>\s*<!-- =+ LIFE)/, "[skrine_cr_marquee]", "carousel"));

  /* ---------- the five chapters ---------- */
  const life = region(/(<div class="cr-life">)([\s\S]*?)(<\/div><!-- \/\.cr-life -->)/, "\n[skrine_cr_life]\n", "life chapters");
  const nav = one(life, /<nav class="cr-chapters"[^>]*>([\s\S]*?)<\/nav>/, "chapter bar")[1];
  for (const c of CHAPTERS) {
    const t = D.texts;
    t[c + "_nav"] = text(one(nav, new RegExp(`<a href="#${c}"[^>]*><span>\\d+</span>([\\s\\S]*?)</a>`), c + " in the chapter bar")[1]);
    const sec = one(life, new RegExp(`<section class="cr-chapter[^"]*" id="${c}">([\\s\\S]*?)</section>`), "chapter " + c)[1];
    t[c + "_wm"] = text(one(sec, /<span class="kit-wm[^"]*"[^>]*>([\s\S]*?)<\/span>/, c + " watermark")[1]);
    const frame = one(sec, /<figure class="kit-frame[^"]*">(<img[^>]*>)<\/figure>/, c + " photo")[1];
    D.images[c + "_photo"] = { src: path(attr(frame, "src")), alt: attr(frame, "alt"), focus: focusOf(frame) };
    const lead = sec.match(/<figure class="cr-lead">\s*(<img[^>]*>)\s*<figcaption><strong>([\s\S]*?)<\/strong>([\s\S]*?)<\/figcaption>\s*<\/figure>/);
    if (!lead && /cr-lead/.test(sec)) throw new Error("careers: person beside the photo not found: " + c);
    if (lead) {
      D.images[c + "_lead"] = { src: path(attr(lead[1], "src")), alt: "", focus: focusOf(lead[1]) };
      t[c + "_lead_name"] = text(lead[2]);
      t[c + "_lead_line"] = text(lead[3]);
    }
    const stack = sec.match(/<div class="kit-stack">([\s\S]*?)<\/div>/);
    if (stack) D.lists[c + "_stack"] = polaroids(stack[1]);
    const service = sec.match(/<ol class="cr-service"[^>]*>([\s\S]*?)<\/ol>/);
    if (service) t[c + "_service"] = all(service[1], /<b>([\s\S]*?)<\/b>/g).map((m) => text(m[1])).join("\n");

    const copy = one(sec, /<div class="cr-chapter-copy reveal">([\s\S]*?)<\/div>\s*$/, c + " write-up")[1];
    t[c + "_num"] = text(one(copy, /<p class="cr-num"><b>[^<]*<\/b>([\s\S]*?)<\/p>/, c + " label")[1]);
    t[c + "_title"] = marked(one(copy, /<h2 class="kit-title">([\s\S]*?)<\/h2>/, c + " heading")[1]);
    // the write-up between the heading and "Recent …": a quote, paragraphs, a row of tags, a dashed list, more paragraphs
    const body = one(copy, /<\/h2>([\s\S]*?)<h3 class="kit-moments-head">/, c + " write-up")[1];
    const parts = all(body, /<blockquote class="cr-quote">([\s\S]*?)<\/blockquote>|<p>([\s\S]*?)<\/p>|<ul class="kit-inline">([\s\S]*?)<\/ul>|<ul class="kit-dash">([\s\S]*?)<\/ul>/g);
    const before = [], after = [];
    t[c + "_quote"] = ""; t[c + "_tags"] = ""; t[c + "_bullets"] = "";
    for (const m of parts) {
      if (m[1] !== undefined) t[c + "_quote"] = text(m[1]);
      else if (m[2] !== undefined) (t[c + "_tags"] || t[c + "_bullets"] ? after : before).push(marked(m[2]));
      else if (m[3] !== undefined) t[c + "_tags"] = all(m[3], /<li>([\s\S]*?)<\/li>/g).map((x) => text(x[1])).join("\n");
      else t[c + "_bullets"] = all(m[4], /<li>([\s\S]*?)<\/li>/g).map((x) => marked(x[1])).join("\n");
    }
    t[c + "_text"] = before.join("\n\n");
    t[c + "_after"] = after.join("\n\n");
    t[c + "_moments"] = text(one(copy, /<h3 class="kit-moments-head">([\s\S]*?)<\/h3>/, c + " moments heading")[1]);
    D.moments[c] = all(one(copy, /<ul class="kit-moments">([\s\S]*?)<\/ul>/, c + " moments")[1], /<li>(?:<a href="([^"]*)">)?<time datetime="([^"]*)">([\s\S]*?)<\/time>([\s\S]*?)(?:<\/a>)?<\/li>/g)
      .map((m) => ({ link: unent(m[1] || ""), date: m[2], when: text(m[3]), title: text(m[4]) }));
    const cta = one(copy, /<a class="btn btn--solid cr-chapter-cta" href="([^"]*)">([\s\S]*?)<\/a>/, c + " button");
    // a button to the section's latest story is left empty, so it keeps following the latest story
    const url = unent(cta[1]);
    t[c + "_cta"] = { label: text(cta[2]), url: D.moments[c][0] && D.moments[c][0].link === url ? "" : url };
  }

  /* ---------- join us ---------- */
  spot("join_eyebrow", /(<header class="cr-join-head reveal">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("join_title", /(<header class="cr-join-head reveal">[\s\S]*?<h2 class="kit-title">)([\s\S]*?)(<\/h2>)/, true);
  spot("join_lead", /(<p class="cr-join-lead">)([\s\S]*?)(<\/p>)/);
  const routes = region(/(<ol class="cr-routes">)([\s\S]*?)(\s*<\/ol>)/, "\n[skrine_cr_routes]", "join routes");
  for (const m of all(routes, /<li class="cr-route[^"]*">([\s\S]*?)<\/li>\s*(?=<li class="cr-route|$)/g)) {
    const r = m[1];
    const name = text(one(r, /<h3>([\s\S]*?)<\/h3>/, "route name")[1]);
    const k = ROUTES[name];
    if (!k) throw new Error("careers: unknown route " + name);
    const main = one(r, /<div class="cr-route-main">([\s\S]*?)<\/div>\s*<div class="cr-route-roles">/, name)[1];
    const roles = one(r, /<div class="cr-route-roles">([\s\S]*?)<\/div>\s*$/, name + " list")[1];
    const t = D.texts;
    t[k + "_name"] = name;
    t[k + "_tag"] = text((main.match(/<span class="brush-tag">([\s\S]*?)<\/span>/) || [])[1]);
    // t[k + "_text"] = text((main.match(/<\/h3>\s*<p>([\s\S]*?)<\/p>/) || [])[1]);
    // 2.24.0: old wording may be kept as a comment between the heading and the paragraph
    t[k + "_text"] = text((main.match(/<\/h3>\s*(?:<!--[\s\S]*?-->\s*)*<p>([\s\S]*?)<\/p>/) || [])[1]);
    t[k + "_note"] = text((main.match(/<p class="cr-route-note">([\s\S]*?)<\/p>/) || [])[1]);
    const btn = main.match(/<a class="btn btn--solid" href="([^"]*)">([\s\S]*?)<\/a>/);
    t[k + "_btn"] = { label: btn ? text(btn[2]) : "", url: btn ? unent(btn[1]) : "" };
    t[k + "_label"] = text(one(roles, /<p class="cr-route-label">([\s\S]*?)<\/p>/, name + " list label")[1]);
    t[k + "_items"] = /\[skrine_jobs/.test(roles) ? "" : all(roles, /<li>([\s\S]*?)<\/li>/g).map((x) => text(x[1])).join("\n");
  }
  for (const k of Object.values(ROUTES)) if (!D.texts[k + "_name"]) throw new Error("careers: route not found: " + k);

  /* the panel at the foot */
  spot("panel_eyebrow", /(<div class="kit-panel">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("panel_title", /(<div class="kit-panel">[\s\S]*?<h2>)([\s\S]*?)(<\/h2>)/, true);
  spot("panel_text", /(<div class="kit-panel">[\s\S]*?<\/h2>\s*(?:<!--[\s\S]*?-->\s*)?<p>)([\s\S]*?)(<\/p>)/);
  [D.texts.panel_btn1, D.texts.panel_btn2] = buttons(region(/(<div class="kit-panel">[\s\S]*?<div class="kit-actions">\s*)([\s\S]*?)(\s*<\/div>\s*<\/div>\s*<\/div>\s*<\/div>\s*<\/section>)/, '[skrine_cr_buttons k="panel"]', "panel buttons"), "panel");

  for (const k of ["values", "marquee"]) if (!D.lists[k].length) throw new Error("careers: no " + k);
  if (/<img\b/.test(s)) throw new Error("careers: a photo was left uneditable");
  return { html: s, defaults: D };
};
