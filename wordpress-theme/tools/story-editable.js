// Our Story's editable spots (used by build.js): only the "Our values" section.
// Takes our-story.html's <main> and returns
//   html:     the same markup with each editable spot replaced by [skrine_story_text k="…"] (inc/story-settings.php)
//   defaults: the design's own wording for those spots -> content/our-story-defaults.json
// Every pattern must be found once; the build stops otherwise, i.e. our-story.html has changed shape.
"use strict";

const ENT = { amp: "&", lt: "<", gt: ">", quot: '"', "#39": "'", apos: "'", rsquo: "’", lsquo: "‘", rdquo: "”", ldquo: "“",
  nbsp: " ", ndash: "–", mdash: "—", times: "×", middot: "·", hellip: "…" };
const text = (s) => String(s).replace(/<!--[\s\S]*?-->/g, "").replace(/<[^>]+>/g, "")
  .replace(/&(#?\w+);/g, (m, e) => (e in ENT ? ENT[e] : /^#\d+$/.test(e) ? String.fromCharCode(+e.slice(1)) : m))
  .replace(/\s+/g, " ").trim();

module.exports = function storyEditable(inner) {
  const texts = {};
  // the values section only; everything else on the page stays as designed
  const sec = inner.match(/<section class="st-values"[\s\S]*?<\/section>/);
  if (!sec) throw new Error("our-story: values section not found");
  let s = sec[0];

  // (before)(value)(after) -> before[skrine_story_text k]after
  function spot(key, re) {
    const m = s.match(re);
    if (!m) throw new Error("our-story: not found: " + key);
    texts[key] = text(m[2]);
    s = s.replace(re, `$1[skrine_story_text k="${key}"]$3`);
  }

  spot("values_eyebrow", /(<div class="st-values-head[^"]*">\s*<p class="eyebrow">)([^<]*)(<\/p>)/);
  spot("values_title", /(<h2 class="st-h2" id="stValuesTitle">)([^<]*)(<\/h2>)/);
  spot("values_line", /(<p class="st-values-line">)([\s\S]*?)(<\/p>)/);

  const cards = s.match(/<li class="st-vc[\s\S]*?<\/li>/g) || [];
  if (cards.length !== 3) throw new Error("our-story: expected 3 value cards, found " + cards.length);
  cards.forEach((card, i) => {
    const n = i + 1;
    let c = card;
    const one = (key, re) => {
      const m = c.match(re);
      if (!m) throw new Error("our-story: not found: " + key);
      texts[key] = text(m[2]);
      c = c.replace(re, `$1[skrine_story_text k="${key}"]$3`);
    };
    one(`v${n}_word`, /(<h3 class="st-vc-word">)([^<]*)(<\/h3>)/);
    one(`v${n}_lead`, /(<p class="st-vc-lead">)([\s\S]*?)(<\/p>)/);
    one(`v${n}_body`, /(<p class="st-vc-body">)([\s\S]*?)(<\/p>)/);
    one(`v${n}_promise`, /(<p class="st-vc-promise"><span>[^<]*<\/span>)([\s\S]*?)(<\/p>)/);
    s = s.replace(card, c);
  });

  return { html: inner.replace(sec[0], s), defaults: { texts } };
};
