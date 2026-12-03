// Professional Development's editable spots (used by build.js).
// Takes professional-development.html's <main> and returns
//   html:     the same markup with each editable part replaced by a shortcode (inc/pd-settings.php)
//   defaults: the design's own content -> content/professional-development-defaults.json
// Everything inside the page is editable except the breadcrumb, the "01 / 04" chapter mark and the
// "Recent talks" list itself (that list is Life at Skrine → Stories in wp-admin, drawn by js/life.js).
// Inline styling is kept as simple marks: *word* = the red italic (<em>) or the brush stroke
// (<span class="brush">), whichever the heading uses; **words** = bold (<strong>) in paragraphs.
// Every pattern must be found; the build stops otherwise, i.e. professional-development.html has changed shape.
"use strict";

const ENT = { amp: "&", lt: "<", gt: ">", quot: '"', "#39": "'", apos: "'", rsquo: "’", lsquo: "‘", rdquo: "”", ldquo: "“",
  nbsp: " ", ndash: "–", mdash: "—", times: "×", middot: "·", hellip: "…", rarr: "→" };
const unent = (s) => String(s).replace(/&(#?\w+);/g, (m, e) => (e in ENT ? ENT[e] : /^#\d+$/.test(e) ? String.fromCharCode(+e.slice(1)) : m));
const text = (s) => unent(String(s || "").replace(/<!--[\s\S]*?-->/g, "").replace(/<[^>]+>/g, "")).replace(/\s+/g, " ").trim();
// keep the inline marks: <em> / brush -> *x*, <strong> -> **x**
const marked = (s) => text(String(s || "")
  .replace(/<strong>([\s\S]*?)<\/strong>/g, "**$1**")
  .replace(/<em>([\s\S]*?)<\/em>/g, "*$1*")
  .replace(/<span class="brush">([\s\S]*?)<\/span>/g, "*$1*"));
const all = (src, re) => [...String(src).matchAll(re)];
const attr = (tag, name) => { const m = String(tag).match(new RegExp(`\\b${name}="([^"]*)"`)); return m ? unent(m[1]) : ""; };
// a design image path as the theme serves it ("images/…", or the people folder)
const path = (src) => decodeURIComponent(String(src)).replace(/^(\.\.\/)+/, "");

module.exports = function pdEditable(inner) {
  let s = inner;
  const D = { texts: {}, images: {} };

  // a text: (before)(value)(after) -> before[skrine_pd_text k]after
  function spot(key, re, keepMarks) {
    const m = s.match(re);
    if (!m) throw new Error("professional-development: not found: " + key);
    D.texts[key] = keepMarks ? marked(m[2]) : text(m[2]);
    s = s.replace(re, (x, a, b, c) => `${a}[skrine_pd_text k="${key}"]${c}`);
  }
  // a region: (before)(inner)(after) -> before + code + after; returns the old inner
  function region(re, code, what) {
    const m = s.match(re);
    if (!m) throw new Error("professional-development: not found: " + what);
    s = s.replace(re, (x, a, b, c) => a + code + c);
    return m[2];
  }
  // a photo: (before)(<img …>)(after) -> before[skrine_pd_img k]after; keeps its src, alt and position
  function photo(key, re) {
    const m = s.match(re);
    if (!m) throw new Error("professional-development: photo not found: " + key);
    const style = attr(m[2], "style");
    D.images[key] = {
      src: path(attr(m[2], "src")),
      alt: attr(m[2], "alt"),
      focus: ((style.match(/object-position:\s*([\d.]+% [\d.]+%)/) || [])[1]) || "",
    };
    s = s.replace(re, (x, a, b, c) => `${a}[skrine_pd_img k="${key}"]${c}`);
  }

  /* ---------- top: title, line under it, banner photo, pinned polaroid ---------- */
  spot("title", /(<h1 class="page-title">)([\s\S]*?)(<\/h1>)/);
  spot("intro", /(<p class="page-intro">)([\s\S]*?)(<\/p>)/);
  photo("banner", /(<div class="pa-banner pa-hero">)(<img class="pa-banner-img"[^>]*>)(<\/div>)/);
  photo("pin", /(<figure class="kit-polaroid life-pin">)(<img[^>]*>)(<figcaption>)/);
  spot("pin_caption", /(<figure class="kit-polaroid life-pin">\[skrine_pd_img k="pin"\]<figcaption>)([\s\S]*?)(<\/figcaption>)/);

  /* ---------- our programme ---------- */
  photo("photo", /(<div class="life-feature-media reveal">\s*<figure class="kit-frame">)(<img[^>]*>)(<\/figure>)/);
  const lead = region(/(<figure class="life-lead">)([\s\S]*?)(<\/figure>)/, "[skrine_pd_lead]", "committee lead");
  D.images.lead = { src: path(attr((lead.match(/<img[^>]*>/) || [""])[0], "src")), alt: "", focus: "" };
  D.texts.lead_label = text((lead.match(/<small>([\s\S]*?)<\/small>/) || [])[1]);
  D.texts.lead_name = text((lead.match(/<strong>([\s\S]*?)<\/strong>/) || [])[1]);
  D.texts.lead_line = text((lead.match(/<\/strong>([\s\S]*?)<\/figcaption>/) || [])[1]);
  if (!D.texts.lead_name) throw new Error("professional-development: committee lead's name not found");
  spot("programme_eyebrow", /(<div class="life-feature-copy reveal">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("programme_title", /(<div class="life-feature-copy reveal">[\s\S]*?<h2 class="kit-title">)([\s\S]*?)(<\/h2>)/, true);
  const prog = region(/(<div class="life-feature-copy reveal">[\s\S]*?<\/h2>)([\s\S]*?)(\s*<\/div>\s*<\/section>)/, "\n[skrine_pd_paras k=\"programme_text\"]", "programme paragraphs");
  D.texts.programme_text = all(prog, /<p>([\s\S]*?)<\/p>/g).map((m) => marked(m[1])).join("\n\n");

  /* ---------- three pillars ---------- */
  spot("pillars_eyebrow", /(<section class="life-band life-wrap">\s*<header class="reveal">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("pillars_title", /(<section class="life-band life-wrap">[\s\S]*?<h2 class="kit-title">)([\s\S]*?)(<\/h2>)/, true);
  const pil = region(/(<section class="life-band life-wrap">[\s\S]*?<\/header>\s*)(<ol class="kit-list"[^>]*>[\s\S]*?<\/ol>)(\s*<\/section>)/, "[skrine_pd_pillars]", "pillars");
  D.pillars = all(pil, /<li[^>]*><h3>([\s\S]*?)<\/h3><p>([\s\S]*?)<\/p><\/li>/g).map((m) => ({ title: text(m[1]), text: marked(m[2]) }));

  /* ---------- recent talks (the heading; the talks are Life at Skrine stories) ---------- */
  spot("talks_eyebrow", /(<header class="life-stories-head reveal">\s*<div>\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("talks_title", /(<h2 class="kit-title" id="storiesHead">)([\s\S]*?)(<\/h2>)/, true);
  // the talks as plain links for search engines (inc/life.php); js/life.js replaces them with the designed list
  region(/(<div id="lifeStories">)([\s\S]*?)(<\/div>)/, '[skrine_life_list section="development"]', "talks list");

  /* ---------- explore more ---------- */
  spot("more_eyebrow", /(<section class="life-more life-wrap">\s*<header class="reveal">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("more_title", /(<section class="life-more life-wrap">[\s\S]*?<h2 class="kit-title">)([\s\S]*?)(<\/h2>)/, true);
  const more = region(/(<div class="life-more-grid">)([\s\S]*?)(\s*<\/div>\s*<div class="kit-painted)/, "\n[skrine_pd_more]", "explore more cards");
  D.more = all(more, /<a class="kit-polaroid life-more-card" href="([^"]*)"[^>]*>(<img[^>]*>)<span class="life-more-name">([\s\S]*?)<\/span><figcaption>([\s\S]*?)<\/figcaption><\/a>/g)
    .map((m) => ({ name: text(m[3]), caption: text(m[4]), link: unent(m[1]), image: path(attr(m[2], "src")), focus: "" }));

  /* ---------- join us panel ---------- */
  spot("join_eyebrow", /(<div class="kit-panel">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("join_title", /(<div class="kit-panel">[\s\S]*?<h2>)([\s\S]*?)(<\/h2>)/, true);
  spot("join_text", /(<div class="kit-panel">[\s\S]*?<\/h2>\s*<p>)([\s\S]*?)(<\/p>)/);
  const btns = region(/(<div class="kit-actions">\s*)([\s\S]*?)(\s*<\/div>\s*<\/div>\s*<\/div>\s*<\/section>)/, "[skrine_pd_join_buttons]", "join buttons");
  const b = all(btns, /<a href="([^"]*)" class="btn ([^"]*)">([\s\S]*?)<\/a>/g);
  if (b.length < 2) throw new Error("professional-development: join buttons not found");
  D.texts.join_btn1 = { label: text(b[0][3]), url: unent(b[0][1]) };
  D.texts.join_btn2 = { label: text(b[1][3]), url: unent(b[1][1]) };

  for (const k of ["pillars", "more"]) if (!D[k].length) throw new Error("professional-development: no " + k);
  if (/<img\b/.test(s.replace(/<noscript>[\s\S]*?<\/noscript>/g, ""))) throw new Error("professional-development: a photo was left uneditable");
  return { html: s, defaults: D };
};
