/* =========================================================
   SKRINE — Archive collection page (archive-collection.html?c=covid | newsletter)
   A retired collection kept on our own site: its title and story, a search,
   a year rail and every article by year (as the Archive page), each opening
   archive-article.html. Data: js/archive-data/index.js
   ========================================================= */
(function () {
  "use strict";

  var COLLECTIONS = window.SKRINE_ARCHIVE_COLLECTIONS;
  var INDEX = window.SKRINE_ARCHIVE_INDEX || {};
  var key = new URLSearchParams(window.SKRINE_QS || location.search).get("c") || "";
  var C = COLLECTIONS[key];
  var items = INDEX[key];

  if (!C || !items) {
    document.querySelectorAll(".col-head, .col-note, .arc-tools, .arc-layout, .col-other").forEach(function (n) { n.hidden = true; });
    document.getElementById("colMissing").hidden = false;
    return;
  }

  document.title = C.title + " | Archive | Skrine";
  document.getElementById("colCrumb").textContent = C.short;
  document.getElementById("colTitle").textContent = C.title;
  document.getElementById("colIntro").textContent = C.intro;

  // facts: years, how many articles, how many authors
  var years = items.map(function (it) { return it.date.slice(0, 4); });
  var first = years.reduce(function (a, b) { return a < b ? a : b; }), last = years.reduce(function (a, b) { return a > b ? a : b; });
  var people = {};
  items.forEach(function (it) { it.authors.forEach(function (n) { people[n] = 1; }); });
  var facts = document.getElementById("colFacts");
  [[first + " – " + last, "years"], [String(items.length), "articles"], [String(Object.keys(people).length), "contributors"]].forEach(function (f) {
    var d = document.createElement("div");
    d.innerHTML = "<dt>" + f[1] + "</dt><dd>" + f[0] + "</dd>";
    facts.appendChild(d);
  });

  // the other collection, at the foot
  Object.keys(COLLECTIONS).forEach(function (k) {
    if (k === key) return;
    var o = document.getElementById("colOther");
    o.href = "archive-collection.html?c=" + k;
    o.querySelector("strong").textContent = COLLECTIONS[k].title;
    o.querySelector("span").textContent = COLLECTIONS[k].range;
  });

  function esc(v) { return String(v == null ? "" : v).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; }); }
  function norm(s) { return String(s || "").toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, ""); }
  var MONTHS = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
  function fmt(iso) { var p = iso.split("-"); return Number(p[2]) + " " + MONTHS[Number(p[1]) - 1] + " " + p[0]; }
  items.forEach(function (it) { it._hay = norm(it.title + " " + it.issue + " " + it.authors.join(" ")); });

  var listEl = document.getElementById("arcList"), railEl = document.getElementById("arcRail");
  var countEl = document.getElementById("arcCount"), emptyEl = document.getElementById("arcEmpty");
  var q = "";

  function render() {
    var nq = norm(q).trim();
    var rows = items.filter(function (it) { return !nq || it._hay.indexOf(nq) > -1; });
    var by = {};
    rows.forEach(function (it) { (by[it.date.slice(0, 4)] = by[it.date.slice(0, 4)] || []).push(it); });
    var ys = Object.keys(by).sort().reverse();
    listEl.innerHTML = ys.map(function (y) {
      return '<section class="arc-year" id="y' + y + '"><h2 class="arc-year-head">' + y + "<span>" + by[y].length + "</span></h2><ul>" +
        by[y].map(function (it) {
          var meta = [it.issue ? it.issue + " issue" : "", it.authors.length ? "By " + it.authors.join(", ") : ""].filter(Boolean).join(" · ");
          return '<li><a class="arc-row col-row" href="archive-article.html?c=' + key + "&amp;a=" + encodeURIComponent(it.slug) + '">' +
            '<time datetime="' + it.date + '">' + fmt(it.date) + "</time>" +
            '<span class="arc-title">' + esc(it.title) + (meta ? "<small>" + esc(meta) + "</small>" : "") + "</span>" +
            '<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>';
        }).join("") + "</ul></section>";
    }).join("");
    railEl.innerHTML = ys.map(function (y) { return '<li><a href="#y' + y + '">' + y + "<span>" + by[y].length + "</span></a></li>"; }).join("");
    countEl.textContent = rows.length + (rows.length === 1 ? " article" : " articles");
    emptyEl.hidden = rows.length > 0;
  }

  var search = document.getElementById("arcSearch");
  search.placeholder = "Search " + C.short.toLowerCase();
  var t = null;
  search.addEventListener("input", function () { clearTimeout(t); t = setTimeout(function () { q = search.value; render(); }, 150); });
  render();
})();
