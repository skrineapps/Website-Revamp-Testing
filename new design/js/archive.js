/* =========================================================
   SKRINE — Archive (archive.html)
   Everything published before ARCHIVE_BEFORE, gathered from the
   existing data files, plus collections retired on skrine.com.
   Kept out of the main navigation: linked from the footer and from
   the end of the Alerts, Publications and News & Events listings.
   - year rail (left) jumps to a year; search and type filters on top
   - compact ruled rows: date · type · title
   ========================================================= */
// window.SKRINE_ARCHIVE_BEFORE = "2025-01-01";
// (WordPress sets its own, Archive → Settings; empty there = no date rule)
if (window.SKRINE_ARCHIVE_BEFORE === undefined) window.SKRINE_ARCHIVE_BEFORE = "2025-01-01";
(function () {
  "use strict";
  var BEFORE = window.SKRINE_ARCHIVE_BEFORE;
  var listEl = document.getElementById("arcList");
  if (!listEl) return;

  var MON = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
  function fmt(iso) { var p = iso.split("-"); return p[2] + " " + MON[Number(p[1]) - 1] + " " + p[0]; }
  function esc(s) { return String(s == null ? "" : s).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; }); }
  function norm(s) { return String(s || "").toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, ""); }
  // same slug rule as js/news-events.js / js/article-common.js
  function slugify(s) {
    // (Chinese titles gave an empty address) return String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[’'.]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "").slice(0, 80).replace(/-$/, "");
    return String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[’'.]/g, "").replace(/[^a-z0-9\u3400-\u9fff]+/g, "-").replace(/^-|-$/g, "").slice(0, 80).replace(/-$/, "");
  }

  var NEWS_FULL = window.SKRINE_NEWS_FULL || {};
  var ITEMS = [];
  (window.SKRINE_PUBLICATIONS || []).forEach(function (p) {
    if (!p.date || p.date >= BEFORE) return;
    ITEMS.push({ type: "pub", label: "Publication", date: p.date, title: p.title, meta: p.publisher || "",
      href: p.pdf || "publications.html", ext: !!p.pdf });
  });
  (window.SKRINE_NEWS || []).forEach(function (n) {
    if (!n.date || n.date >= BEFORE) return;
    var s = slugify(n.title);
    ITEMS.push({ type: "news", label: "News & Events", date: n.date, title: n.title, meta: n.category || "",
      href: "news.html?n=" + encodeURIComponent(s), ext: false });
  });
  // the older alerts from skrine.com, kept in the Archive (js/alerts-archive/index.js); each opens its own page
  (window.SKRINE_ALERTS_ARCHIVE || []).forEach(function (a) {
    // 2.48.0: a Chinese-language Legal Update (the China Desk's) only while "Chinese Legal Updates in the main lists"
    // is Yes (window.SKRINE_ZH_IN_LISTS, inc/china-alerts.php; the mock-up shows the "No" view); its page still opens
    if (window.SKRINE_ZH_IN_LISTS !== true && /[\u3400-\u9fff]/.test(a.title || "")) return;
    ITEMS.push({ type: "alert", label: "Legal Update", date: a.date, title: a.title, meta: a.topic || a.label || "",
      href: "alert.html?a=" + encodeURIComponent(a.slug), ext: false });
  });
  // Life at Skrine stories marked archived (js/life-data.js): each opens its own page, except the
  // Professional Development talks, which have no page of their own
  var LIFE_NAMES = { development: "Professional Development", dragons: "Skrine Dragons", socials: "Sports & Social",
    responsibility: "Social Responsibility", awards: "Skrine Awards" };
  Object.keys(window.SKRINE_LIFE || {}).forEach(function (k) {
    (window.SKRINE_LIFE[k] || []).forEach(function (it) {
      if (!it.archived || !it.date) return;
      ITEMS.push({ type: "life", label: "Life at Skrine", date: it.date, title: it.title, meta: LIFE_NAMES[k] || "",
        href: k === "development" ? "" : "life-story.html?n=" + encodeURIComponent(it.slug), ext: false });
    });
  });
  /* WordPress hands the whole list over (window.SKRINE_ARCHIVE_LIST): items ticked "Archive" in Alerts,
     Publications and News, those before the date in Archive → Settings, and the Archive's own items,
     each { type, label, date, title, meta, href, ext }. Also its types (filter buttons) and sections. */
  if (window.SKRINE_ARCHIVE_LIST) ITEMS = window.SKRINE_ARCHIVE_LIST.slice();
  ITEMS.sort(function (a, b) { return a.date < b.date ? 1 : -1; });
  ITEMS.forEach(function (it) { it._hay = norm(it.title + " " + it.meta + " " + it.label); });

  // the filter buttons: All, then each type that has items
  var TYPES = window.SKRINE_ARCHIVE_TYPES;
  var typesEl = document.querySelector(".arc-types");
  if (TYPES && typesEl) {
    var has = {};
    ITEMS.forEach(function (it) { has[it.type] = 1; });
    typesEl.innerHTML = '<button type="button" data-type="all" aria-pressed="true">All</button>' +
      TYPES.filter(function (t) { return has[t.key]; }).map(function (t) {
        return '<button type="button" data-type="' + esc(t.key) + '" aria-pressed="false">' + esc(t.label) + "</button>";
      }).join("");
  }
  // the sections (COVID-19, Legal Insights and any added): one card each, in order
  var COLS = window.SKRINE_ARCHIVE_COLLECTIONS;
  var colsEl = document.querySelector(".arc-collections");
  if (COLS && colsEl) {
    colsEl.innerHTML = Object.keys(COLS).filter(function (k) { return !COLS[k].hidden; }).map(function (k) {
      return '<a class="arc-collection" href="archive-collection.html?c=' + encodeURIComponent(k) + '"><strong>' + esc(COLS[k].title) + "</strong>" +
        (COLS[k].range ? "<span>" + esc(COLS[k].range) + "</span>" : "") + '<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>';
    }).join("");
    colsEl.closest("section").hidden = !colsEl.children.length;
  }

  var state = { q: "", type: "all" };
  var railEl = document.getElementById("arcRail");
  var countEl = document.getElementById("arcCount");
  var emptyEl = document.getElementById("arcEmpty");

  function render() {
    var q = norm(state.q).trim();
    var rows = ITEMS.filter(function (it) {
      return (state.type === "all" || it.type === state.type) && (!q || it._hay.indexOf(q) > -1);
    });
    var years = {};
    rows.forEach(function (it) { (years[it.date.slice(0, 4)] = years[it.date.slice(0, 4)] || []).push(it); });
    var ys = Object.keys(years).sort().reverse();

    listEl.innerHTML = ys.map(function (y) {
      return '<section class="arc-year" id="y' + y + '"><h2 class="arc-year-head">' + y + '<span>' + years[y].length + "</span></h2><ul>" +
        years[y].map(function (it) {
          // (WordPress: an item with nothing to open, e.g. a publication without its PDF, is a plain row)
          var tag = it.href ? "a" : "span";
          return '<li><' + tag + ' class="arc-row"' + (it.href ? ' href="' + esc(it.href) + '"' : "") + (it.ext ? ' target="_blank" rel="noopener"' : "") + ">" +
            '<time datetime="' + it.date + '">' + fmt(it.date) + "</time>" +
            '<span class="arc-type arc-type--' + esc(it.type) + '">' + esc(it.label) + "</span>" +
            '<span class="arc-title">' + esc(it.title) + (it.meta ? "<small>" + esc(it.meta) + "</small>" : "") + "</span>" +
            (it.href ? '<i class="fa-solid ' + (it.ext ? "fa-arrow-up-right-from-square" : "fa-arrow-right") + '" aria-hidden="true"></i>' : "") +
            "</" + tag + "></li>";
        }).join("") + "</ul></section>";
    }).join("");

    railEl.innerHTML = ys.map(function (y) {
      return '<li><a href="#y' + y + '">' + y + "<span>" + years[y].length + "</span></a></li>";
    }).join("");
    countEl.textContent = rows.length + (rows.length === 1 ? " item" : " items");
    emptyEl.hidden = rows.length > 0;
  }

  var search = document.getElementById("arcSearch");
  var t = null;
  search.addEventListener("input", function () { clearTimeout(t); t = setTimeout(function () { state.q = search.value; render(); }, 150); });
  Array.prototype.forEach.call(document.querySelectorAll(".arc-types button"), function (b) {
    b.addEventListener("click", function () {
      state.type = b.dataset.type;
      document.querySelectorAll(".arc-types button").forEach(function (o) { o.setAttribute("aria-pressed", String(o === b)); });
      render();
    });
  });
  // ?type=pub|news from the "browse the archive" links
  var asked = new URLSearchParams(location.search).get("type");
  var btn = asked && document.querySelector('.arc-types button[data-type="' + asked + '"]');
  if (btn) btn.click(); else render();
})();
