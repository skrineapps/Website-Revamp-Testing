/* =========================================================
   SKRINE — PDPA Notice: English | Bahasa Malaysia switch
   Both versions are in the page (so both are found by search engines and work without
   JavaScript); the switch shows one at a time. #ms in the address opens Bahasa Malaysia.
   ========================================================= */
(function () {
  "use strict";
  var tabs = Array.prototype.slice.call(document.querySelectorAll("[data-lang-tab]"));
  if (!tabs.length) return;
  var panes = Array.prototype.slice.call(document.querySelectorAll("[data-lang-pane]"));
  function show(lang, push) {
    tabs.forEach(function (t) { t.setAttribute("aria-selected", String(t.getAttribute("data-lang-tab") === lang)); });
    panes.forEach(function (p) { p.hidden = p.getAttribute("data-lang-pane") !== lang; });
    if (push) history.replaceState(null, "", lang === "ms" ? "#ms" : location.pathname + location.search);
  }
  tabs.forEach(function (t) {
    t.addEventListener("click", function () { show(t.getAttribute("data-lang-tab"), true); });
  });
  show(location.hash === "#ms" ? "ms" : "en", false);
})();
