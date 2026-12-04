/* Rank Math: score the page's real text.
   Pages, practice areas and sectors are drawn by the theme (Customizer fields, the practice area's fields …), so the
   editor holds little or no text and Rank Math scored them as empty. This reads the published page's main part and
   gives it to Rank Math's analysis instead (inc/seo-keywords.php). Nothing is saved; the page is not changed. */
(function () {
  "use strict";
  var C = window.SKRINE_RM;
  if (!C || !C.url || !window.wp || !wp.hooks) return;

  var text = null;
  wp.hooks.addFilter("rank_math_content", "skrine", function (content) {
    return text === null ? content : text;
  });

  fetch(C.url, { credentials: "same-origin" })
    .then(function (r) { return r.ok ? r.text() : ""; })
    .then(function (html) {
      if (!html) return;
      var doc = new DOMParser().parseFromString(html, "text/html");
      var main = doc.querySelector("main");
      if (!main) return;
      // only what a reader sees: no scripts, forms, decoration or hidden parts
      main.querySelectorAll("script, style, noscript, template, form, svg, [aria-hidden='true'], [hidden]").forEach(function (n) { n.remove(); });
      text = main.innerHTML;
      var tries = 0;
      (function refresh() {
        if (window.rankMathEditor && typeof window.rankMathEditor.refresh === "function") window.rankMathEditor.refresh("content");
        else if (tries++ < 40) setTimeout(refresh, 250);
      })();
    })
    .catch(function () { /* offline or not published: Rank Math keeps the editor's text */ });
})();
