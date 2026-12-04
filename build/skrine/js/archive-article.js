/* =========================================================
   SKRINE — Archive article (archive-article.html?c=<collection>&a=<slug>)
   An article from a retired collection, on the alert page layout: archived
   note, title, date, authors, the text, previous / next in the collection.
   The text is in js/archive-data/<collection>-<year>.js, loaded here for
   the one year needed (the whole archive is several megabytes).
   Data: js/archive-collections.js, js/archive-data/index.js
   ========================================================= */
(function () {
  "use strict";

  var A = window.SkrineArticle;
  var el = A.el;
  var COLLECTIONS = window.SKRINE_ARCHIVE_COLLECTIONS;
  var INDEX = window.SKRINE_ARCHIVE_INDEX || {};
  var qs = new URLSearchParams(window.SKRINE_QS || location.search);
  var key = qs.get("c") || "", slug = qs.get("a") || "";
  var C = COLLECTIONS[key];
  var list = INDEX[key] || [];
  var at = -1;
  list.forEach(function (it, i) { if (it.slug === slug) at = i; });
  var D = list[at];

  function missing() {
    document.querySelectorAll(".ar-crumbs, .ar-head, .ar-layout").forEach(function (n) { n.hidden = true; });
    document.getElementById("arMissing").hidden = false;
  }
  if (!C || !D) { missing(); return; }

  document.title = D.title + " | " + C.short + " | Skrine";
  var crumb = document.getElementById("arCrumbCol");
  crumb.textContent = C.short;
  // crumb.href = "archive-collection.html?c=" + key;
  // (WordPress: an archive item outside the sections belongs to a hidden one; it leads back to the Archive)
  crumb.href = C.hidden ? "archive.html" : "archive-collection.html?c=" + key;
  var back = document.getElementById("arBackCol");
  back.href = crumb.href;
  back.firstChild.textContent = "All " + C.short + " ";
  document.getElementById("arRelatedTitle").textContent = "More from " + C.title;

  /* ---------- header ---------- */
  var tags = document.getElementById("arTags");
  tags.appendChild(el("span", "alert-tag alert-tag--label", C.label));
  if (D.issue) tags.appendChild(el("span", "alert-tag", D.issue + " issue"));

  var title = document.getElementById("arTitle");
  title.textContent = D.title;
  var note = el("p", "archive-note");
  note.innerHTML = '<i class="fa-solid fa-box-archive" aria-hidden="true"></i><span><strong>Archived</strong> · published ' + A.longDate(D.date) +
    '. This article reflects the law and circumstances at that time and is kept for reference.</span>';
  title.parentNode.insertBefore(note, title);

  var authorsEl = document.getElementById("arAuthors");
  if (D.authors.length) {
    authorsEl.appendChild(el("p", "ar-rail-label", D.authors.length > 1 ? "Authors" : "Author"));
    var row = el("div", "ar-people");
    D.authors.forEach(function (n) { row.appendChild(A.personChip(n)); });
    authorsEl.appendChild(row);
  } else authorsEl.remove();

  /* ---------- the text: load this year's file, then fill ---------- */
  var body = document.getElementById("arBody");
  var fileKey = key + "-" + D.date.slice(0, 4);
  var holder = el("p", "col-loading", "Loading the article…");
  body.appendChild(holder);
  var s = document.createElement("script");
  // s.src = "js/archive-data/" + fileKey + ".js";
  // (WordPress: window.SKRINE_ARCHIVE_TEXT_URL gives the address of that year's text)
  s.src = window.SKRINE_ARCHIVE_TEXT_URL ? window.SKRINE_ARCHIVE_TEXT_URL(key, D.date.slice(0, 4)) : "js/archive-data/" + fileKey + ".js";
  s.onload = function () { fill((window.SKRINE_ARCHIVE_TEXT || {})[fileKey] || {}); };
  s.onerror = function () { fill({}); };
  document.body.appendChild(s);

  function fill(TEXT) {
    holder.remove();
    var blocks = TEXT[D.slug] || [];
    if (blocks.length) A.fillBody(body, blocks);
    else body.appendChild(el("p", null, "The text of this article is not available."));

    var words = blocks.join(" ").replace(/<[^>]+>/g, " ").split(/\s+/).filter(Boolean).length;
    var meta = document.getElementById("arMeta");
    [["fa-regular fa-calendar", A.longDate(D.date)], words ? ["fa-regular fa-clock", Math.max(1, Math.round(words / 220)) + " min read"] : null]
      .filter(Boolean).forEach(function (m) {
        var sp = el("span", "ar-meta-item");
        sp.appendChild(A.icon(m[0]));
        sp.appendChild(document.createTextNode(" " + m[1]));
        meta.appendChild(sp);
      });

    var disc = el("aside", "ar-disclaimer");
    disc.appendChild(A.icon("fa-solid fa-circle-info"));
    var dt = el("p");
    dt.innerHTML = 'This article contains general information only. It does not constitute legal advice nor an expression of legal opinion and should not be relied upon as such. For further information, kindly contact <a href="mailto:skrine@skrine.com">skrine@skrine.com</a>.';
    disc.appendChild(dt);
    body.appendChild(disc);

    // previous / next in the collection (newest first, as the list)
    var pager = el("nav", "ar-pager");
    pager.setAttribute("aria-label", "More from " + C.short);
    [[list[at + 1], "Previous article", "prev"], [list[at - 1], "Next article", "next"]].forEach(function (x) {
      if (!x[0]) { pager.appendChild(el("span")); return; }
      var a = el("a", "ar-pager-link ar-pager-link--" + x[2]);
      a.href = "archive-article.html?c=" + key + "&a=" + encodeURIComponent(x[0].slug);
      var arrow = el("span", "ar-pager-arrow");
      arrow.setAttribute("aria-hidden", "true");
      arrow.appendChild(A.icon(x[2] === "prev" ? "fa-solid fa-chevron-left" : "fa-solid fa-chevron-right"));
      var text = el("span", "ar-pager-text");
      text.appendChild(el("span", "ar-pager-dir", x[1]));
      text.appendChild(el("span", "ar-pager-title", x[0].title));
      text.appendChild(el("span", "ar-pager-date", A.longDate(x[0].date)));
      if (x[2] === "prev") { a.appendChild(arrow); a.appendChild(text); } else { a.appendChild(text); a.appendChild(arrow); }
      pager.appendChild(a);
    });
    body.appendChild(pager);

    A.share(D.title);
    A.progress(body);
  }

  /* ---------- more from the collection: the same year, else the nearest ---------- */
  var near = list.filter(function (it) { return it !== D && it.date.slice(0, 4) === D.date.slice(0, 4); });
  if (near.length < 3) near = near.concat(list.filter(function (it) { return it !== D && near.indexOf(it) === -1; }).sort(function (x, y) {
    return Math.abs(Date.parse(x.date) - Date.parse(D.date)) - Math.abs(Date.parse(y.date) - Date.parse(D.date));
  }));
  near = near.slice(0, 3);
  if (near.length) {
    var grid = document.getElementById("arRelatedGrid");
    near.forEach(function (it) {
      grid.appendChild(A.relatedCard({ href: "archive-article.html?c=" + key + "&a=" + encodeURIComponent(it.slug), image: null,
        meta: (it.issue ? it.issue + " issue · " : "") + A.shortDate(it.date), title: it.title, full: false }));
    });
    document.getElementById("arRelated").hidden = false;
  }
})();
