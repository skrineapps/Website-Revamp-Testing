/* =========================================================
   SKRINE — Alert, full content (alert.html?a=<slug>)
   - Title, tags, date, reading time, authors
   - Left rail: "On this page" (from the subheadings) + share
   - Body with numbered notes that link both ways
   - Disclaimer, previous / next full alerts, related alerts
   Data: js/alerts-full-data.js (+ alerts-data.js for related)
   Archived alerts (the older ones, listed in the Archive): js/alerts-archive/index.js lists them,
   and their text is in js/alerts-archive/<year>.js, loaded here only for the alert being read
   (WordPress: window.SKRINE_ALERTS_ARCHIVE_TEXT_URL gives the address of that year's text).
   ========================================================= */
// (function () {
// (named, so it can run again once an archived alert's year has loaded)
(function run() {
  "use strict";

  // (2.34.0) practice area names show "&" instead of "and", as on the practice area pages ("Banking & Finance");
  // sector names keep "and" (the site's sector list when this page has it, else the sectors named here)
  var SECTOR_AND = /^(Maritime and Shipping|Life Sciences, Healthcare, Biotechnology and Pharmaceuticals|Life Sciences and Healthcare|Industrials and Manufacturing|Hospitality and Tourism|Data Centres and Digital Infrastructure|Media and Entertainment)( Disputes)?$/i;
  function ampName(s) {
    if (typeof s !== "string" || s.indexOf(" and ") < 0) return s;
    var base = s.replace(/ Disputes$/, "");
    var cap = window.SKRINE_CAPABILITIES_V2;
    if (SECTOR_AND.test(s) || (cap && (cap.sectors || []).some(function (x) { return x.title === base; }))) return s;
    return s.replace(/ and /g, " & ");
  }

  var A = window.SkrineArticle;
  var FULL = window.SKRINE_ALERTS_FULL || {};
  // var ALL = (window.SKRINE_ALERTS || []).slice().sort(function (a, b) { return a.date < b.date ? 1 : -1; });
  // 2.48.0: "More legal updates" leaves out Chinese-language Legal Updates (the China Desk's) while "Chinese Legal
  // Updates in the main lists" is not Yes (window.SKRINE_ZH_IN_LISTS, inc/china-alerts.php; the mock-up shows "No")
  var ZH = /[\u3400-\u9fff]/;
  var ALL = (window.SKRINE_ALERTS || []).filter(function (a) {
    return window.SKRINE_ZH_IN_LISTS === true || !ZH.test(a.title || "");
  }).sort(function (a, b) { return a.date < b.date ? 1 : -1; });
  var FX = window.SkrineFX || { observeReveal: function (n) { n.classList.add("is-visible"); } };
  var MONTHS = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
  var el = A.el;

  var slug = new URLSearchParams(location.search).get("a") || "";
  var D = FULL[slug];
  // an archived alert: its year's text is loaded the first time, then the page is drawn
  var ARCHIVE = window.SKRINE_ALERTS_ARCHIVE || [];
  var ARC = null;
  if (!D) {
    ARC = ARCHIVE.filter(function (x) { return x.slug === slug; })[0] || null;
    if (ARC) {
      var year = ARC.date.slice(0, 4);
      var TEXT = window.SKRINE_ALERTS_ARCHIVE_TEXT || {};
      if (!TEXT[year] && !run.loading) {
        run.loading = true;
        var src = document.createElement("script");
        src.src = window.SKRINE_ALERTS_ARCHIVE_TEXT_URL ? window.SKRINE_ALERTS_ARCHIVE_TEXT_URL(year) : "js/alerts-archive/" + year + ".js";
        src.onload = src.onerror = function () { run(); };
        document.body.appendChild(src);
        return;
      }
      D = (TEXT[year] || {})[slug];
    }
  }
  if (!D) {
    document.querySelectorAll(".ar-crumbs, .ar-head, .ar-layout").forEach(function (n) { n.hidden = true; });
    document.getElementById("arMissing").hidden = false;
    return;
  }

  document.title = D.title + " | Skrine";

  /* ---------- header ---------- */
  var p = D.date.split("-");
  var crumb = document.getElementById("arCrumbMonth");
  crumb.textContent = MONTHS[Number(p[1]) - 1] + " " + p[0];

  var tags = document.getElementById("arTags");
  if (D.label) tags.appendChild(el("span", "alert-tag alert-tag--label", D.label));
  // if (D.topic && D.topic !== D.label) tags.appendChild(el("span", "alert-tag", D.topic));
  // 2.41.17: the update's own practice label (its first practice area, e.g. "Commercial Disputes"), else its topic
  var tagName = D.practice || D.topic;
  if (tagName && tagName !== D.label) tags.appendChild(el("span", "alert-tag", tagName));
  if (!tags.children.length) tags.remove();

  document.getElementById("arTitle").textContent = D.title;

  var words = D.body.join(" ").replace(/<[^>]+>/g, " ").split(/\s+/).filter(Boolean).length;
  var meta = document.getElementById("arMeta");
  // [["fa-regular fa-calendar", A.longDate(D.date)], ["fa-regular fa-clock", Math.max(1, Math.round(words / 220)) + " min read"], D.practice ? ["fa-solid fa-scale-balanced", D.practice + " Practice"] : null]
  [["fa-regular fa-calendar", A.longDate(D.date)], ["fa-regular fa-clock", Math.max(1, Math.round(words / 220)) + " min read"]]
    .filter(Boolean)
    .forEach(function (m) {
      var s = el("span", "ar-meta-item");
      s.appendChild(A.icon(m[0]));
      s.appendChild(document.createTextNode(" " + m[1]));
      meta.appendChild(s);
    });
  // the practice area(s) the alert belongs to, each linking to its page (WordPress: chosen on the alert,
  // D.areas = [{ title, href }]; here: from its practice label, js/alert-practice-links.js)
  var MAP = window.SKRINE_ALERT_PRACTICE || {};
  // (the practice label: the full alert's, else the one in the Alerts list)
  var listed = (window.SKRINE_ALERTS || []).filter(function (x) { return x.title === D.title; })[0] || {};
  var label = D.practice || listed.practice;
  var areas = D.areas || (label && MAP[label] ? [MAP[label]] : []);
  if (areas.length) {
    var pa = el("span", "ar-meta-item ar-meta-practice");
    pa.appendChild(A.icon("fa-solid fa-scale-balanced"));
    pa.appendChild(document.createTextNode(" "));
    areas.forEach(function (x, k) {
      if (k) pa.appendChild(document.createTextNode(" · "));
      // var a = el("a", null, x.title);
      var a = el("a", null, /sector-v2/.test(x.href || "") ? x.title : ampName(x.title));   // (2.34.0) "&"
      a.href = x.href;
      pa.appendChild(a);
    });
    meta.appendChild(pa);
  }

  // authors: only people still at Skrine (in People); someone who has left is no longer shown.
  // With none left, the Author box goes and the note at the end ("kindly contact skrine@skrine.com") stands.
  var current = D.authors.filter(function (a) { return !window.SkrinePeople || window.SkrinePeople.find(a.name); });
  var authorsEl = document.getElementById("arAuthors");
  // if (D.authors.length) {
  if (current.length) {
    authorsEl.appendChild(el("p", "ar-rail-label", current.length > 1 ? "Authors" : "Author"));
    var row = el("div", "ar-people");
    current.forEach(function (a) { row.appendChild(A.personChip(a.name)); });
    authorsEl.appendChild(row);
  } else {
    authorsEl.remove();
  }

  /* ---------- body ---------- */
  var body = document.getElementById("arBody");
  A.fillBody(body, D.body);

  // subheadings get ids for the "On this page" list
  var heads = body.querySelectorAll("h2");
  if (heads.length >= 2) {
    var toc = document.getElementById("arToc");
    var list = document.getElementById("arTocList");
    heads.forEach(function (h, i) {
      h.id = "s-" + (i + 1);
      var li = el("li");
      var a = el("a", null, h.textContent);
      a.href = "#" + h.id;
      li.appendChild(a);
      list.appendChild(li);
    });
    toc.hidden = false;
    var links = list.querySelectorAll("a");
    var current = -1;
    function spy() {
      var idx = -1;
      heads.forEach(function (h, i) { if (h.getBoundingClientRect().top < window.innerHeight * 0.35) idx = i; });
      if (idx === current) return;
      current = idx;
      links.forEach(function (a, i) { a.classList.toggle("is-active", i === idx); if (i === idx) a.setAttribute("aria-current", "true"); else a.removeAttribute("aria-current"); });
    }
    window.addEventListener("scroll", function () { requestAnimationFrame(spy); }, { passive: true });
    spy();
  }

  // notes, linked both ways
  if (D.notes.length) {
    var notes = el("section", "ar-notes");
    notes.setAttribute("aria-label", "Notes");
    notes.appendChild(el("h2", "ar-notes-title", "Notes"));
    var ol = el("ol");
    D.notes.forEach(function (n) {
      var li = el("li");
      li.id = "note-" + n.n;
      li.value = n.n;
      var span = el("span");
      span.innerHTML = n.html;
      li.appendChild(span);
      if (document.getElementById("ref-" + n.n)) {
        var back = el("a", "ar-note-back");
        back.href = "#ref-" + n.n;
        back.setAttribute("aria-label", "Back to text");
        back.appendChild(A.icon("fa-solid fa-arrow-turn-up"));
        li.appendChild(back);
      }
      ol.appendChild(li);
    });
    notes.appendChild(ol);
    body.appendChild(notes);
  }

  // related documents (PDFs to download; "Related documents" on the alert in wp-admin)
  if (D.docs && D.docs.length) {
    var docs = el("section", "ar-docs");
    docs.setAttribute("aria-label", "Related documents");
    docs.appendChild(el("h2", "ar-notes-title", "Related documents"));
    var ul = el("ul");
    D.docs.forEach(function (d) {
      if (!d || !d.url) return;
      var ext = (String(d.url).split("?")[0].split("#")[0].match(/\.([a-z0-9]{2,4})$/i) || [])[1] || "";
      ext = ext.toUpperCase();
      var li = el("li");
      var a = el("a");
      a.href = d.url;
      a.target = "_blank";
      a.rel = "noopener";
      a.appendChild(A.icon(ext === "PDF" ? "fa-regular fa-file-pdf" : /^DOCX?$/.test(ext) ? "fa-regular fa-file-word" : "fa-regular fa-file-lines"));
      a.appendChild(el("span", "ar-doc-name", d.title || decodeURIComponent(String(d.url).split("?")[0].split("/").pop())));
      if (ext) a.appendChild(el("span", "ar-doc-type", ext));
      li.appendChild(a);
      ul.appendChild(li);
    });
    docs.appendChild(ul);
    body.appendChild(docs);
  }

  var disc = el("aside", "ar-disclaimer");
  disc.appendChild(A.icon("fa-solid fa-circle-info"));
  var dt = el("p");
  dt.innerHTML = 'This legal update contains general information only. It does not constitute legal advice nor an expression of legal opinion and should not be relied upon as such. For further information, kindly contact <a href="mailto:skrine@skrine.com">skrine@skrine.com</a>.';
  disc.appendChild(dt);
  body.appendChild(disc);

  // previous / next among the full alerts (newest first)
  // var keys = Object.keys(FULL).sort(function (a, b) { return FULL[a].date < FULL[b].date ? 1 : -1; });
  // (an archived alert: among the archived alerts)
  var POOL = FULL;
  if (ARC) {
    POOL = {};
    ARCHIVE.forEach(function (x) { POOL[x.slug] = x; });
  }
  // var keys = Object.keys(POOL).sort(function (a, b) { return POOL[a].date < POOL[b].date ? 1 : -1; });
  // 2.48.0: while Chinese-language Legal Updates (the China Desk's) are kept out of the main lists
  // (window.SKRINE_ZH_IN_LISTS not true, inc/china-alerts.php), previous / next stays in this update's language
  var keys = Object.keys(POOL).filter(function (k) {
    return window.SKRINE_ZH_IN_LISTS === true || ZH.test(POOL[k].title || "") === ZH.test(D.title || "");
  }).sort(function (a, b) { return POOL[a].date < POOL[b].date ? 1 : -1; });
  var i = keys.indexOf(slug);
  var pager = el("nav", "ar-pager");
  pager.setAttribute("aria-label", "More legal updates");
  [[keys[i + 1], "Previous legal update", "prev"], [keys[i - 1], "Next legal update", "next"]].forEach(function (x) {
    if (!x[0]) { pager.appendChild(el("span")); return; }
    var a = el("a", "ar-pager-link ar-pager-link--" + x[2]);
    a.href = "alert.html?a=" + encodeURIComponent(x[0]);
    // a round arrow on the side it leads to (left = previous, right = next)
    var arrow = el("span", "ar-pager-arrow");
    arrow.setAttribute("aria-hidden", "true");
    arrow.appendChild(A.icon(x[2] === "prev" ? "fa-solid fa-chevron-left" : "fa-solid fa-chevron-right"));
    var text = el("span", "ar-pager-text");
    var dir = el("span", "ar-pager-dir", x[1]);
    text.appendChild(dir);
    // text.appendChild(el("span", "ar-pager-title", FULL[x[0]].title));
    // if (FULL[x[0]].date) text.appendChild(el("span", "ar-pager-date", A.longDate(FULL[x[0]].date)));
    text.appendChild(el("span", "ar-pager-title", POOL[x[0]].title));
    if (POOL[x[0]].date) text.appendChild(el("span", "ar-pager-date", A.longDate(POOL[x[0]].date)));
    if (x[2] === "prev") { a.appendChild(arrow); a.appendChild(text); }
    else { a.appendChild(text); a.appendChild(arrow); }
    pager.appendChild(a);
  });
  body.appendChild(pager);

  A.share(D.title);
  A.progress(body);

  /* ---------- related ---------- */
  var related = ALL.filter(function (a) { return A.slugify(a.title) !== slug && a.topic === D.topic; });
  if (related.length < 3) related = related.concat(ALL.filter(function (a) { return A.slugify(a.title) !== slug && related.indexOf(a) === -1; }));
  related = related.slice(0, 3);
  if (related.length) {
    var grid = document.getElementById("arRelatedGrid");
    related.forEach(function (a) {
      var s = A.slugify(a.title);
      // var c = A.relatedCard({ href: FULL[s] ? "alert.html?a=" + encodeURIComponent(s) : "alerts.html", meta: (a.label || a.topic || "Legal Update") + " · " + A.shortDate(a.date), title: a.title, full: !!FULL[s] });
      // var c = A.relatedCard({ href: FULL[s] ? "alert.html?a=" + encodeURIComponent(s) : "alerts.html", meta: (a.label || a.topic || "Legal Update") + " · " + A.shortDate(a.date), title: a.title, full: !!FULL[s], cta: "Read Articles/Alerts" });
      var c = A.relatedCard({ href: FULL[s] ? "alert.html?a=" + encodeURIComponent(s) : "alerts.html", meta: (a.label || a.topic || "Legal Update") + " · " + A.shortDate(a.date), title: a.title, full: !!FULL[s], cta: "Read Article/Alert" });
      grid.appendChild(c);
      FX.observeReveal(c);
    });
    document.getElementById("arRelated").hidden = false;
  }
})();
