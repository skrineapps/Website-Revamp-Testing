// The Life at Skrine pages' editable spots (used by build.js): Professional Development, Skrine Dragons, …
// They share one layout: title and banner, a feature (photo, a person or small photos, write-up), a band,
// the stories list, "Explore more" cards and a "Join us" panel.
// Takes the page's <main> and returns
//   html:     the same markup with each editable part replaced by a shortcode (inc/life-pages.php)
//   defaults: the design's own content -> content/<slug>-defaults.json
// p is the page's short id in the shortcodes (inc/life-pages.php, skrine_life_pages()), section its stories' section.
// Not editable: the breadcrumb, the "02 / 05" chapter mark, a band that is a route of places (Skrine Dragons'
// "On the water") and the stories list itself (Life at Skrine stories in wp-admin, drawn by js/life.js).
// Inline styling is kept as simple marks: *word* = the red italic (<em>) or the brush stroke
// (<span class="brush">), whichever the heading uses; **words** = bold (<strong>) in paragraphs.
// Every pattern must be found; the build stops otherwise, i.e. the page has changed shape.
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
const focusOf = (tag) => ((attr(tag, "style").match(/object-position:\s*([\d.]+% [\d.]+%)/) || [])[1]) || "";

module.exports = function lifePageEditable(inner, p, section) {
  // let s = inner;
  // (Dec 2026) markup the design has commented out (old buttons, a removed card) is dropped first,
  // so it is never mistaken for the real thing; plain comments are kept
  let s = String(inner).replace(/<!--((?!-->)[\s\S])*?-->/g, (m) => (/<[a-z]/i.test(m) ? "" : m));
  const name = "life page " + p;
  const D = { texts: {}, images: {} };
  const P = ` p="${p}"`;

  // a text: (before)(value)(after) -> before[skrine_lp_text p k]after
  function spot(key, re, keepMarks) {
    const m = s.match(re);
    if (!m) throw new Error(name + ": not found: " + key);
    D.texts[key] = keepMarks ? marked(m[2]) : text(m[2]);
    s = s.replace(re, (x, a, b, c) => `${a}[skrine_lp_text${P} k="${key}"]${c}`);
  }
  // a region: (before)(inner)(after) -> before + code + after; returns the old inner
  function region(re, code, what) {
    const m = s.match(re);
    if (!m) throw new Error(name + ": not found: " + what);
    s = s.replace(re, (x, a, b, c) => a + code + c);
    return m[2];
  }
  // a photo: (before)(<img …>)(after) -> before[skrine_lp_img p k]after; keeps its src, alt and position
  function photo(key, re) {
    const m = s.match(re);
    if (!m) throw new Error(name + ": photo not found: " + key);
    D.images[key] = { src: path(attr(m[2], "src")), alt: attr(m[2], "alt"), focus: focusOf(m[2]) };
    s = s.replace(re, (x, a, b, c) => `${a}[skrine_lp_img${P} k="${key}"]${c}`);
  }

  /* ---------- top: title, line under it, banner photo, pinned polaroid ---------- */
  spot("title", /(<h1 class="page-title">)([\s\S]*?)(<\/h1>)/);
  spot("intro", /(<p class="page-intro">)([\s\S]*?)(<\/p>)/);
  photo("banner", /(<div class="pa-banner pa-hero">)(<img class="pa-banner-img"[^>]*>)(<\/div>)/);
  photo("pin", /(<figure class="kit-polaroid life-pin">)(<img[^>]*>)(<figcaption>)/);
  spot("pin_caption", new RegExp(`(<figure class="kit-polaroid life-pin">\\[skrine_lp_img${P} k="pin"\\]<figcaption>)([\\s\\S]*?)(</figcaption>)`));

  /* ---------- the feature: photo, then a person (Professional Development) or small photos, and the write-up ---------- */
  photo("photo", /(<div class="life-feature-media reveal">\s*<figure class="kit-frame">)(<img[^>]*>)(<\/figure>)/);
  if (/<figure class="life-lead">/.test(s)) {
    const lead = region(/(<figure class="life-lead">)([\s\S]*?)(<\/figure>)/, `[skrine_lp_lead${P}]`, "person");
    D.images.lead = { src: path(attr((lead.match(/<img[^>]*>/) || [""])[0], "src")), alt: "", focus: "" };
    D.texts.lead_label = text((lead.match(/<small>([\s\S]*?)<\/small>/) || [])[1]);
    D.texts.lead_name = text((lead.match(/<strong>([\s\S]*?)<\/strong>/) || [])[1]);
    D.texts.lead_line = text((lead.match(/<\/strong>([\s\S]*?)<\/figcaption>/) || [])[1]);
    if (!D.texts.lead_name) throw new Error(name + ": the person's name not found");
  }
  if (/<div class="life-feature-media reveal">[\s\S]*?<div class="kit-stack">/.test(s)) {
    const stack = region(/(<div class="kit-stack">)([\s\S]*?)(<\/div>\s*<\/div>\s*<div class="life-feature-copy)/, `[skrine_lp_stack${P}]`, "small photos");
    D.stack = all(stack, /<figure class="kit-polaroid">(<img[^>]*>)<figcaption>([\s\S]*?)<\/figcaption><\/figure>/g)
      .map((m) => ({ image: path(attr(m[1], "src")), caption: text(m[2]), focus: focusOf(m[1]) }));
    if (!D.stack.length) throw new Error(name + ": no small photos");
  }
  spot("programme_eyebrow", /(<div class="life-feature-copy reveal">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("programme_title", /(<div class="life-feature-copy reveal">[\s\S]*?<h2 class="kit-title">)([\s\S]*?)(<\/h2>)/, true);
  // the write-up: an optional quote, then paragraphs
  const prog = region(/(<div class="life-feature-copy reveal">[\s\S]*?<\/h2>)([\s\S]*?)(\s*<\/div>\s*<\/section>)/, `\n[skrine_lp_body${P}]`, "write-up");
  D.texts.programme_quote = text((prog.match(/<blockquote class="life-quote">([\s\S]*?)<\/blockquote>/) || [])[1]);
  D.texts.programme_text = all(prog, /<p>([\s\S]*?)<\/p>/g).map((m) => marked(m[1])).join("\n\n");

  /* ---------- the band: a list of points (editable) or a route of places (part of the design) ---------- */
  D.band = /<section class="life-band life-wrap">[\s\S]*?<ol class="kit-list"/.test(s) ? "pillars" : "fixed";
  if (D.band === "pillars") {
    spot("pillars_eyebrow", /(<section class="life-band life-wrap">\s*<header class="reveal">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
    spot("pillars_title", /(<section class="life-band life-wrap">[\s\S]*?<h2 class="kit-title">)([\s\S]*?)(<\/h2>)/, true);
    // (only the list of points: anything after it in the band stays as designed)
    const pil = region(/(<section class="life-band life-wrap">[\s\S]*?<\/header>\s*)(<ol class="kit-list"[^>]*>(?:(?!<\/ol>)[\s\S])*<\/ol>)([\s\S]*?<\/section>)/, `[skrine_lp_pillars${P}]`, "pillars");
    D.pillars = all(pil, /<li[^>]*><h3>([\s\S]*?)<\/h3><p>([\s\S]*?)<\/p><\/li>/g).map((m) => ({ title: text(m[1]), text: marked(m[2]) }));
    if (!D.pillars.length) throw new Error(name + ": no pillars");
  }

  /* ---------- the stories (the heading; the stories are Life at Skrine stories) ---------- */
  spot("talks_eyebrow", /(<header class="life-stories-head reveal">\s*<div>\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("talks_title", /(<h2 class="kit-title" id="storiesHead">)([\s\S]*?)(<\/h2>)/, true);
  // the stories as plain links for search engines (inc/life.php); js/life.js replaces them with the designed list
  region(/(<div id="lifeStories">)([\s\S]*?)(<\/div>)/, `[skrine_life_list section="${section}"]`, "stories list");

  /* ---------- explore more ---------- */
  spot("more_eyebrow", /(<section class="life-more life-wrap">\s*<header class="reveal">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("more_title", /(<section class="life-more life-wrap">[\s\S]*?<h2 class="kit-title">)([\s\S]*?)(<\/h2>)/, true);
  const more = region(/(<div class="life-more-grid">)([\s\S]*?)(\s*<\/div>\s*<div class="kit-painted)/, `\n[skrine_lp_more${P}]`, "explore more cards");
  D.more = all(more, /<a class="kit-polaroid life-more-card" href="([^"]*)"[^>]*>(<img[^>]*>)<span class="life-more-name">([\s\S]*?)<\/span><figcaption>([\s\S]*?)<\/figcaption><\/a>/g)
    .map((m) => ({ name: text(m[3]), caption: text(m[4]), link: unent(m[1]), image: path(attr(m[2], "src")), focus: "" }));
  // the cards' tilts, as designed (the theme repeats them in turn)
  D.tilts = all(more, /style="--r:\s*([-\d.]+deg)"/g).map((m) => m[1]);
  if (!D.more.length) throw new Error(name + ": no explore more cards");

  /* ---------- join us panel ---------- */
  spot("join_eyebrow", /(<div class="kit-panel">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("join_title", /(<div class="kit-panel">[\s\S]*?<h2>)([\s\S]*?)(<\/h2>)/, true);
  spot("join_text", /(<div class="kit-panel">[\s\S]*?<\/h2>\s*<p>)([\s\S]*?)(<\/p>)/);
  const btns = region(/(<div class="kit-actions">\s*)([\s\S]*?)(\s*<\/div>\s*<\/div>\s*<\/div>\s*<\/section>)/, `[skrine_lp_join_buttons${P}]`, "join buttons");
  const b = all(btns, /<a href="([^"]*)" class="btn ([^"]*)">([\s\S]*?)<\/a>/g);
  if (b.length < 2) throw new Error(name + ": join buttons not found");
  D.texts.join_btn1 = { label: text(b[0][3]), url: unent(b[0][1]) };
  D.texts.join_btn2 = { label: text(b[1][3]), url: unent(b[1][1]) };

  if (/<img\b/.test(s.replace(/<noscript>[\s\S]*?<\/noscript>/g, ""))) throw new Error(name + ": a photo was left uneditable");
  return { html: s, defaults: D };
};
