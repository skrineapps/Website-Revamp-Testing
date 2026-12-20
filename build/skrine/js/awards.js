/* =========================================================
   Awards (awards.html) and its sub-pages (award.html):
   - awards.html: the hall of honours: counters, a medallion per directory, and every honour year by year,
     filterable by directory
   - award.html?d=<directory>: that directory's medallion and description, its honours as framed plaques
   - award.html?d=<directory>&e=<honour>: the write-up, set as a certificate, with the previous / next honour
   Data: js/awards-data.js (window.SKRINE_AWARDS)
   ========================================================= */
(function () {
  "use strict";
  var A = window.SKRINE_AWARDS || [];
  var Q = new URLSearchParams(window.SKRINE_QS || location.search);

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  // function dirHref(d) { return "award.html?d=" + encodeURIComponent(d.slug); }
  // (v2) a directory opens on the honours board, with it chosen
  function dirHref(d) { return "awards.html?d=" + encodeURIComponent(d.slug); }
  function entryHref(d, e) { return "award.html?d=" + encodeURIComponent(d.slug) + "&e=" + encodeURIComponent(e.slug); }
  // (WordPress) the badges, pictures and PDFs that ship with the design ("images/…", "files/…") are in the
  // theme folder (window.SKRINE_THEME); in the mock-up, and for anything from the Media Library, as they are
  function asset(u) {
    u = String(u || "");
    return window.SKRINE_THEME && /^(images|files)\//.test(u) ? window.SKRINE_THEME + u : u;
  }
  function assetsIn(html) {
    if (!window.SKRINE_THEME) return html;
    return String(html || "").replace(/(src|href)=(["'])((?:images|files)\/)/g, "$1=$2" + window.SKRINE_THEME + "$3");
  }
  function find(slug) { return A.filter(function (d) { return d.slug === slug; })[0]; }
  function total() { return A.reduce(function (n, d) { return n + d.entries.length; }, 0); }
  function firstYear() {
    var y = 9999;
    A.forEach(function (d) { d.entries.forEach(function (e) { if (e.year && +e.year < y) y = +e.year; }); });
    return y === 9999 ? "" : String(y);
  }
  // a medallion: the directory's badge in a white disc inside a metallic ring
  function medal(d, size) {
    var m = el("span", "awx-medal" + (size ? " awx-medal--" + size : ""));
    m.setAttribute("aria-hidden", "true");
    var img = el("img");
    img.src = asset(d.badge); img.alt = ""; img.loading = "lazy";
    m.appendChild(img);
    return m;
  }
  // the honour's title without the year when the year is the whole title ("2027" → shown as the big numeral)
  function label(e) {
    if (e.title === e.year) return "Rankings " + e.year;
    // "2025 - Benchmark Asia Pacific Awards 2025 (40 Under 40)" → drop the leading year; the year is shown beside it
    return e.title.replace(/^(19|20)\d\d\s*[-–]?\s*(?=[A-Za-z])/, "");
  }
  // beside a year that is already shown large: "Annual rankings" instead of repeating "Rankings 2027"
  function short(e) {
    return e.title === e.year ? "Annual rankings" : label(e);
  }
  function countUp(node, to) {
    if (!("IntersectionObserver" in window) || matchMedia("(prefers-reduced-motion: reduce)").matches) { node.textContent = to; return; }
    node.textContent = "0";
    var io = new IntersectionObserver(function (es) {
      if (!es[0].isIntersecting) return;
      io.disconnect();
      var t0 = performance.now(), n = +to;
      (function step(t) {
        var p = Math.min(1, (t - t0) / 1400), v = Math.round(n * (1 - Math.pow(1 - p, 3)));
        node.textContent = v;
        if (p < 1) requestAnimationFrame(step);
      })(t0);
    });
    io.observe(node);
  }

  /* ---------- awards.html ---------- */
  function renderIndex(root) {
    var stats = document.querySelector("[data-aw-stats]");
    if (stats) {
      [[A.length, "directories"], [total(), "honours recorded"], [firstYear(), "on record since", true]].forEach(function (s) {
        var li = el("li", "awx-stat");
        var n = el("span", "awx-stat-num foil");
        if (s[2]) n.textContent = s[0]; else countUp(n, s[0]);
        li.appendChild(n);
        li.appendChild(el("span", "awx-stat-label", s[1]));
        stats.appendChild(li);
      });
    }

    var wall = root.querySelector("[data-aw-medals]");
    A.forEach(function (d, i) {
      var li = el("li", "awx-dir reveal");
      li.style.setProperty("--i", i);
      var a = el("a", "awx-dir-link");
      a.href = dirHref(d);
      a.appendChild(medal(d));
      a.appendChild(el("span", "awx-dir-name", d.name));
      a.appendChild(el("span", "awx-dir-acc", d.accolade + (d.year ? " · " + d.year : "")));
      a.appendChild(el("span", "awx-dir-more", d.entries.length ? d.entries.length + (d.entries.length === 1 ? " honour" : " honours") : "About the listing"));
      li.appendChild(a);
      wall.appendChild(li);
    });

    // every honour, newest first, grouped by year; chips filter by directory
    var roll = root.querySelector("[data-aw-roll]");
    var chips = root.querySelector("[data-aw-chips]");
    var all = [];
    A.forEach(function (d) { d.entries.forEach(function (e) { all.push({ d: d, e: e }); }); });
    all.sort(function (x, y) { return (+y.e.year || 0) - (+x.e.year || 0) || (Date.parse(y.e.date) || 0) - (Date.parse(x.e.date) || 0); });

    var current = "all", showAll = false;
    var moreBtn = el("button", "btn btn--outline awx-more");
    moreBtn.type = "button";
    moreBtn.innerHTML = "Show earlier years <i class=\"fa-solid fa-chevron-down\" aria-hidden=\"true\"></i>";
    moreBtn.addEventListener("click", function () { showAll = true; drawRoll(); });
    roll.parentNode.appendChild(moreBtn);
    function chip(slug, text) {
      var b = el("button", "awx-chip", text);
      b.type = "button";
      b.setAttribute("aria-pressed", slug === current ? "true" : "false");
      b.addEventListener("click", function () { current = slug; showAll = slug !== "all"; drawChips(); drawRoll(); });
      return b;
    }
    function drawChips() {
      chips.innerHTML = "";
      chips.appendChild(chip("all", "All"));
      A.forEach(function (d) { if (d.entries.length) chips.appendChild(chip(d.slug, d.name)); });
    }
    function drawRoll() {
      roll.innerHTML = "";
      var byYear = {}, years = [];
      all.forEach(function (x) {
        if (current !== "all" && x.d.slug !== current) return;
        var y = x.e.year || "Earlier";
        if (!byYear[y]) { byYear[y] = []; years.push(y); }
        byYear[y].push(x);
      });
      var LIMIT = 3;
      years.forEach(function (y, yi) {
        var g = el("li", "awx-year");
        if (yi >= LIMIT && !showAll) g.hidden = true;
        g.appendChild(el("span", "awx-year-num", y));
        var ul = el("ul", "awx-year-list");
        byYear[y].forEach(function (x) {
          var li = el("li");
          var a = el("a", "awx-honour");
          a.href = entryHref(x.d, x.e);
          var logo = el("span", "awx-honour-logo");
          var img = el("img"); img.src = asset(x.d.badge); img.alt = ""; img.loading = "lazy";
          logo.appendChild(img);
          a.appendChild(logo);
          var t = el("span", "awx-honour-text");
          t.appendChild(el("span", "awx-honour-dir", x.d.name));
          t.appendChild(el("span", "awx-honour-title", short(x.e)));
          a.appendChild(t);
          a.appendChild(el("span", "awx-honour-date", x.e.date));
          var arrow = el("i", "fa-solid fa-arrow-right awx-honour-go"); arrow.setAttribute("aria-hidden", "true");
          a.appendChild(arrow);
          li.appendChild(a);
          ul.appendChild(li);
        });
        g.appendChild(ul);
        roll.appendChild(g);
      });
      moreBtn.hidden = showAll || years.length <= LIMIT;
    }
    drawChips();
    drawRoll();
  }

  /* ---------- award.html ---------- */
  function crumbs(parts) {
    var p = el("p", "aw-crumb");
    parts.forEach(function (c, i) {
      if (i) { var ch = el("i", "fa-solid fa-chevron-right"); ch.setAttribute("aria-hidden", "true"); p.appendChild(document.createTextNode(" ")); p.appendChild(ch); p.appendChild(document.createTextNode(" ")); }
      if (c[1]) { var a = el("a", "", c[0]); a.href = c[1]; p.appendChild(a); } else p.appendChild(el("span", "", c[0]));
    });
    return p;
  }

  function renderDirectory(root, d) {
    document.title = d.name + " | Awards | Skrine";
    root.appendChild(crumbs([["Our Story", "our-story.html"], ["Awards", "awards.html"], [d.name]]));
    var head = el("header", "awx-dhead reveal");
    head.appendChild(medal(d, "lg"));
    var txt = el("div", "awx-dhead-text");
    txt.appendChild(el("p", "awx-kicker", d.accolade + (d.year ? " · " + d.year : "")));
    txt.appendChild(el("h1", "awx-dtitle", d.name));
    txt.appendChild(el("p", "awx-dabout", d.about));
    head.appendChild(txt);
    root.appendChild(head);

    if (!d.entries.length) {
      var back = el("p", "awx-empty");
      var a0 = el("a", "btn btn--outline"); a0.href = "awards.html"; a0.innerHTML = 'All awards <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>';
      back.appendChild(a0);
      root.appendChild(back);
      return;
    }
    root.appendChild(el("h2", "awx-sec-title", "Honours"));
    var grid = el("ul", "awx-plaques");
    d.entries.forEach(function (e, i) {
      var li = el("li", "reveal");
      li.style.setProperty("--i", i % 6);
      var a = el("a", "awx-plaque");
      a.href = entryHref(d, e);
      a.appendChild(el("span", "awx-plaque-year", e.year || "—"));
      a.appendChild(el("span", "awx-plaque-title", short(e)));
      a.appendChild(el("span", "awx-plaque-date", e.date));
      var go = el("span", "awx-plaque-go"); go.innerHTML = 'Read <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>';
      a.appendChild(go);
      li.appendChild(a);
      grid.appendChild(li);
    });
    root.appendChild(grid);
  }

  function renderEntry(root, d, e) {
    document.title = label(e) + " | " + d.name + " | Skrine";
    root.appendChild(crumbs([["Our Story", "our-story.html"], ["Awards", "awards.html"], [d.name, dirHref(d)], [e.year || label(e)]]));
    var cert = el("article", "awx-cert");
    var frame = el("div", "awx-cert-frame");
    var top = el("header", "awx-cert-head");
    top.appendChild(medal(d, "md"));
    top.appendChild(el("p", "awx-kicker", d.name));
    top.appendChild(el("h1", "awx-cert-title", label(e)));
    if (e.date) top.appendChild(el("p", "awx-cert-date", e.date));
    frame.appendChild(top);
    var body = el("div", "awx-cert-body");
    // body.innerHTML = e.body;
    body.innerHTML = assetsIn(e.body);
    // the old pages often end on empty lines: drop trailing <br>s and empty paragraphs
    (function trim(n) {
      var last = n.lastChild;
      while (last && ((last.nodeType === 3 && !last.textContent.trim()) || (last.nodeType === 1 && /^(BR|P|DIV|STRONG)$/.test(last.nodeName) && !last.textContent.trim() && !last.querySelector("img")))) { n.removeChild(last); last = n.lastChild; }
      if (last && last.nodeType === 1 && /^(P|DIV)$/.test(last.nodeName)) trim(last);
    })(body);
    body.querySelectorAll("a[href^='http']").forEach(function (a) { a.target = "_blank"; a.rel = "noopener"; });
    frame.appendChild(body);
    cert.appendChild(frame);
    root.appendChild(cert);

    // previous / next honour from the same directory
    var i = d.entries.indexOf(e);
    var nav = el("nav", "awx-pager");
    nav.setAttribute("aria-label", "More from " + d.name);
    [[i + 1, "Earlier", "prev"], [i - 1, "Later", "next"]].forEach(function (p) {
      var x = d.entries[p[0]];
      if (!x) { nav.appendChild(el("span", "awx-pager-gap")); return; }
      var a = el("a", "awx-pager-link awx-pager-link--" + p[2]);
      a.href = entryHref(d, x);
      a.appendChild(el("span", "awx-pager-dir", p[1]));
      a.appendChild(el("span", "awx-pager-title", label(x)));
      nav.appendChild(a);
    });
    root.appendChild(nav);
    var all = el("p", "awx-back");
    // var b = el("a", "btn btn--outline"); b.href = dirHref(d);
    // (v2.6) a quiet text link, not a big button: the certificate is the main thing on the page
    var b = el("a", "awx-back-link"); b.href = dirHref(d);
    b.innerHTML = '<i class="fa-solid fa-arrow-left" aria-hidden="true"></i> All ' + d.name + ' honours';
    all.appendChild(b);
    root.appendChild(all);
  }

  function renderDetail(root) {
    var d = find(Q.get("d"));
    if (!d) { location.replace("awards.html"); return; }
    var e = Q.get("e") && d.entries.filter(function (x) { return x.slug === Q.get("e"); })[0];
    if (Q.get("e") && !e) { location.replace(dirHref(d)); return; }
    // if (e) renderEntry(root, d, e); else renderDirectory(root, d);
    if (e) renderEntry(root, d, e); else location.replace(dirHref(d));
  }

  /* ---------- awards.html (v2): the honours board ---------- */
  function renderBoard(board) {
    var list = board.querySelector(".awh-list");
    var panel = board.querySelector(".awh-panel");
    var small = matchMedia("(max-width: 900px)");
    var rows = [];
    function years(d) {
      var ys = d.entries.map(function (e) { return +e.year; }).filter(Boolean);
      if (!ys.length) return "Listed";
      var lo = Math.min.apply(null, ys), hi = Math.max.apply(null, ys);
      return (lo === hi ? hi : lo + "–" + hi) + " · " + d.entries.length + (d.entries.length === 1 ? " honour" : " honours");
    }
    function fill(d) {
      panel.innerHTML = "";
      var head = el("div", "awh-p-head");
      head.appendChild(medal(d, "md"));
      var t = el("div");
      t.appendChild(el("p", "awh-p-acc", d.accolade + (d.year ? " · " + d.year : "")));
      t.appendChild(el("h2", "awh-p-name", d.name));
      head.appendChild(t);
      panel.appendChild(head);
      panel.appendChild(el("p", "awh-p-about", d.about));
      if (!d.entries.length) return;
      var ul = el("ul", "awh-p-list");
      d.entries.forEach(function (e) {
        var li = el("li");
        var a = el("a", "awh-p-item");
        a.href = entryHref(d, e);
        a.appendChild(el("span", "awh-p-yr", e.year || "—"));
        var tx = el("span", "awh-p-tx");
        tx.appendChild(el("span", "awh-p-title", short(e)));
        tx.appendChild(el("span", "awh-p-date", e.date));
        a.appendChild(tx);
        var go = el("i", "fa-solid fa-arrow-right awh-p-go"); go.setAttribute("aria-hidden", "true");
        a.appendChild(go);
        li.appendChild(a);
        ul.appendChild(li);
      });
      panel.appendChild(ul);
    }
    function select(i, scroll) {
      rows.forEach(function (r, j) {
        r.btn.setAttribute("aria-selected", i === j ? "true" : "false");
        r.btn.tabIndex = i === j ? 0 : -1;
        r.li.classList.toggle("is-on", i === j);
      });
      fill(A[i]);
      // phones: the panel opens under the chosen row
      if (small.matches) rows[i].li.appendChild(panel); else board.appendChild(panel);
      panel.classList.remove("is-in"); void panel.offsetWidth; panel.classList.add("is-in");
      if (scroll && small.matches) rows[i].li.scrollIntoView({ behavior: "smooth", block: "start" });
      // history.replaceState(null, "", "?d=" + A[i].slug);
      // this page's own address (on WordPress a bare "?d=" would be read from the site root, the home page)
      history.replaceState(null, "", location.pathname + "?d=" + encodeURIComponent(A[i].slug));
    }
    A.forEach(function (d, i) {
      var li = el("li", "awh-row");
      var b = el("button", "awh-btn");
      b.type = "button";
      b.setAttribute("role", "tab");
      var logo = el("span", "awh-logo");
      var img = el("img"); img.src = asset(d.badge); img.alt = ""; img.loading = "lazy";
      logo.appendChild(img);
      b.appendChild(logo);
      var tx = el("span", "awh-tx");
      tx.appendChild(el("span", "awh-name", d.name));
      // tx.appendChild(el("span", "awh-acc", d.accolade + (d.year ? " · " + d.year : "")));  (Dec 2026: the accolade line removed from the rows)
      b.appendChild(tx);
      // b.appendChild(el("span", "awh-yrs", years(d)));  (Dec 2026: the years and honour count removed from the rows)
      var ch = el("i", "fa-solid fa-chevron-right awh-chev"); ch.setAttribute("aria-hidden", "true");
      b.appendChild(ch);
      b.addEventListener("click", function () { select(i, true); });
      b.addEventListener("keydown", function (ev) {
        var k = ev.key === "ArrowDown" ? 1 : ev.key === "ArrowUp" ? -1 : 0;
        if (!k) return;
        ev.preventDefault();
        var n = (i + k + A.length) % A.length;
        select(n); rows[n].btn.focus();
      });
      li.appendChild(b);
      list.appendChild(li);
      rows.push({ li: li, btn: b });
    });
    var start = 0;
    A.forEach(function (d, i) { if (d.slug === Q.get("d")) start = i; });
    select(start);
    small.addEventListener("change", function () { select(rows.findIndex(function (r) { return r.li.classList.contains("is-on"); })); });
  }

  var idx = document.querySelector("[data-aw-index]");
  if (idx) renderIndex(idx);
  var board = document.querySelector("[data-aw-board]");
  if (board) renderBoard(board);
  var det = document.querySelector("[data-aw-detail]");
  if (det) renderDetail(det);
})();
