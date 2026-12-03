// Contact Us's editable spots (used by build.js).
// Takes contact.html's <main> (and js/contact.js, for the thank-you message) and returns
//   html:     the same markup with each editable part replaced by a shortcode (inc/contact-settings.php)
//   defaults: the design's own content -> content/contact-defaults.json
// Everything inside the page is editable except the form's boxes (their name="" is what WordPress reads)
// and the Google map, which stays exactly as designed.
// Every pattern must be found; the build stops otherwise, i.e. contact.html has changed shape.
"use strict";

const ENT = { amp: "&", lt: "<", gt: ">", quot: '"', "#39": "'", apos: "'", rsquo: "’", lsquo: "‘", rdquo: "”", ldquo: "“",
  nbsp: " ", ndash: "–", mdash: "—", times: "×", middot: "·", hellip: "…", rarr: "→" };
const text = (s) => String(s || "").replace(/<!--[\s\S]*?-->/g, "").replace(/<[^>]+>/g, "")
  .replace(/&(#?\w+);/g, (m, e) => (e in ENT ? ENT[e] : /^#\d+$/.test(e) ? String.fromCharCode(+e.slice(1)) : m))
  .replace(/\s+/g, " ").trim();
const all = (src, re) => [...String(src).matchAll(re)];

module.exports = function contactEditable(inner, contactJs) {
  let s = inner;
  const D = { texts: {} };
  const map = (s.match(/<div class="ct-map-frame">[\s\S]*?<\/div>/) || [])[0];
  if (!map) throw new Error("contact: map not found");

  // a text: (before)(value)(after) -> before[skrine_contact_text k]after
  function spot(key, re) {
    const m = s.match(re);
    if (!m) throw new Error("contact: not found: " + key);
    D.texts[key] = text(m[2]);
    s = s.replace(re, (x, a, b, c) => `${a}[skrine_contact_text k="${key}"]${c}`);
  }
  // a region: (before)(inner)(after) -> before + code + after; returns the old inner
  function region(re, code, what) {
    const m = s.match(re);
    if (!m) throw new Error("contact: not found: " + what);
    s = s.replace(re, (x, a, b, c) => a + code + c);
    return m[2];
  }

  /* ---------- top ---------- */
  spot("eyebrow", /(<div class="ct-top">\s*<header class="page-head[^"]*">\s*<p class="eyebrow">)([^<]*)(<\/p>)/);
  spot("title", /(<h1 class="page-title">)([^<]*)(<\/h1>)/);
  spot("intro", /(<p class="page-intro">)([\s\S]*?)(<\/p>)/);
  const quick = region(/(<ul class="ct-quick[^"]*"[^>]*>)([\s\S]*?)(\s*<\/ul>)/, "\n[skrine_contact_quick]", "quick contact");
  D.quick = all(quick, /<li><span>([\s\S]*?)<\/span><a href="([^"]*)">([\s\S]*?)<\/a><\/li>/g)
    .map((m) => ({ label: text(m[1]), text: text(m[3]), link: text(m[2]) }));

  /* ---------- enquiry form (its boxes stay as designed) ---------- */
  spot("form_eyebrow", /(<div class="ct-form-wrap[^"]*">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("form_title", /(<div class="ct-form-wrap[\s\S]*?<h2 class="kit-title">)([^<]*)(<\/h2>)/);
  spot("form_note", /(<p class="ct-note">)([\s\S]*?)(<\/p>)/);
  const form = s.match(/<form class="ct-form" id="enquiryForm"[^>]*>/);
  if (!form || /data-done/.test(form[0])) throw new Error("contact: form tag not found");
  s = s.replace(form[0], form[0].replace(/>$/, ' data-done="[skrine_contact_done]">'));
  // the thank-you message shown after sending: js/contact.js's own (it reads data-done first)
  const done = String(contactJs || "").match(/var DONE = "([^"]+)";/);
  if (!done || !String(contactJs).includes('getAttribute("data-done")')) throw new Error("contact: js/contact.js thank-you message not found");
  D.texts.done = done[1];
  const consent = region(/(<span class="ct-check" aria-hidden="true"><\/span>\s*<span>)([\s\S]*?)(<\/span>\s*<\/label>)/, "[skrine_contact_consent]", "consent");
  if (!/<a href="pdpa-notice\.html">Personal Data Protection Notice<\/a>/.test(consent)) throw new Error("contact: consent link changed");
  D.texts.consent = text(consent);
  spot("submit", /(<button type="submit" class="btn btn--solid">)([^<]*?)( <i class="fa-solid fa-arrow-right" aria-hidden="true"><\/i><\/button>)/);

  /* ---------- who to contact ---------- */
  spot("dir_eyebrow", /(<aside class="ct-dir[^"]*"[^>]*>\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  const dir = region(/(\[skrine_contact_text k="dir_eyebrow"\]<\/p>)([\s\S]*?)(\s*(?:<!--[\s\S]*?-->\s*)?<p class="ct-pay">)/, "\n[skrine_contact_directory]", "directory");
  D.depts = all(dir, /<section class="ct-dept">([\s\S]*?)<\/section>/g).map((m) => ({
    title: text((m[1].match(/<h3>([\s\S]*?)<\/h3>/) || [])[1]),
    sub: text((m[1].match(/<p class="ct-dept-sub">([\s\S]*?)<\/p>/) || [])[1]),
    details: all(m[1], /<div><dt>([\s\S]*?)<\/dt><dd>([\s\S]*?)<\/dd><\/div>/g).map((r) => {
      const note = (r[2].match(/<small>([\s\S]*?)<\/small>/) || [])[1];
      const value = text(r[2].replace(/<small>[\s\S]*?<\/small>/, ""));
      return [text(r[1]), value].concat(note ? [text(note)] : []).join(" | ");
    }).join("\n"),
  }));
  const pay = region(/(<p class="ct-pay">)([\s\S]*?)(<\/p>)/, "[skrine_contact_pay]", "payment line");
  const pm = pay.match(/^([\s\S]*?)<a href="([^"]*)" target="_blank" rel="noopener" aria-label="([^"]*)">([\s\S]*?)<\/a>\s*$/);
  if (!pm) throw new Error("contact: payment link changed");
  Object.assign(D.texts, { pay_text: text(pm[1]), pay_link: text(pm[2]), pay_aria: text(pm[3]), pay_label: text(pm[4]) });

  /* ---------- visit our office (the map stays as designed) ---------- */
  spot("visit_eyebrow", /(<section class="ct-visit[\s\S]*?<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  spot("visit_title", /(<section class="ct-visit[\s\S]*?<h2 class="kit-title">)([^<]*)(<\/h2>)/);
  spot("address_name", /(<address class="ct-address">\s*<p class="kit-eyebrow">)([^<]*)(<\/p>)/);
  const addr = region(/(\[skrine_contact_text k="address_name"\]<\/p>\s*)(<strong>[\s\S]*?)(\s*<a class="btn)/, "[skrine_contact_address]", "address");
  D.texts.address = [text((addr.match(/<strong>([\s\S]*?)<\/strong>/) || [])[1])]
    .concat(addr.replace(/<strong>[\s\S]*?<\/strong>/, "").split(/<br\s*\/?>/).map(text)).filter(Boolean).join("\n");
  const dirs = region(/(\[skrine_contact_address\]\s*)(<a class="btn btn--solid" href="[^"]*"[^>]*>[\s\S]*?<\/a>)(\s*<\/address>)/, "[skrine_contact_directions]", "directions");
  D.texts.directions_label = text(dirs);
  D.texts.directions_link = text((dirs.match(/href="([^"]*)"/) || [])[1]);

  if (!s.includes(map)) throw new Error("contact: the map was changed");
  if (D.quick.length < 1 || D.depts.length < 1 || D.texts.address.split("\n").length < 2) throw new Error("contact: lists not read");
  return { html: s, defaults: D };
};
