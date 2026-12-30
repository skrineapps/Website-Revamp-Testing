/* =========================================================
   SKRINE — Capabilities, new structure
   (Practice Areas layout 3 / Sectors layout 2)
   - capabilities-v2.html: practice area tiles (Dispute Resolution is one of them)
   - sectors-v2.html: sector tiles
   - practice-area-v2.html?area=<slug>     practice area page
   - practice-area-v2.html?disputes=<slug> a "Disputes" page: the green part of
     a practice area (or sector), linked from that parent AND from the
     Dispute Resolution list, so the disputes team stays separate
   - sector-v2.html?sector=<slug>          sector page
   Data: js/practice-data-v2.js; photos from js/people-data.js.
   Uses the same classes as the other practice area pages (css/capabilities.css),
   so every site design restyles it.
   ========================================================= */
(function () {
  "use strict";
  var D = window.SKRINE_CAPABILITIES_V2;
  if (!D) return;
  // (2.34.0) practice area names, and their disputes pages, show "&" instead of "and" ("Banking & Finance",
  // "Banking & Finance Disputes", also in the Areas of Dispute list), however they are typed in wp-admin.
  // Sector names (and sectors' disputes pages) keep "and". Pages are matched by address, never by name.
  (function () {
    var amp = function (s) { return typeof s === "string" ? s.replace(/ and /g, " & ") : s; };
    var SECTOR_SIDE = {};
    (D.sectors || []).forEach(function (s) { if (s.disputes) SECTOR_SIDE[s.disputes] = 1; });
    var sectorSide = function (k, d) { return !!SECTOR_SIDE[k] || (d && d.parentType === "sector"); };
    (D.practices || []).forEach(function (p) { p.title = amp(p.title); });
    Object.keys(D.disputes || {}).forEach(function (k) { var d = D.disputes[k]; if (d && !sectorSide(k, d)) d.title = amp(d.title); });
    (D.drList || []).forEach(function (r) { if (!(r.disputes && sectorSide(r.disputes, D.disputes && D.disputes[r.disputes]))) r.label = amp(r.label); });
  })();
  var PEOPLE = window.SKRINE_PEOPLE || {};
  var FX = window.SkrineFX || { observeReveal: function (n) { n.classList.add("is-visible"); }, attachTilt: function () {} };
  var PHOTO_DIR = "../current design/images/people/";
  var byTitle = function (a, b) { return a.title.localeCompare(b.title, "en", { sensitivity: "base" }); };
  var PRACTICES = D.practices.slice().sort(byTitle);
  var SECTORS = D.sectors.slice().sort(byTitle);
  var AREA = {}, SECTOR = {};
  PRACTICES.forEach(function (p) { AREA[p.slug] = p; });
  SECTORS.forEach(function (s) { SECTOR[s.slug] = s; });
  // the Dispute Resolution entry that opens each page
  var DR_LABEL = {};
  D.drList.forEach(function (r) { DR_LABEL[r.disputes || r.area || ""] = r.label; });

  var areaUrl = function (slug) { return "practice-area-v2.html?area=" + encodeURIComponent(slug); };
  // var disputesUrl = function (slug) { return "practice-area-v2.html?disputes=" + encodeURIComponent(slug); };
  // a practice area's or sector's disputes no longer have a page of their own: they sit on the
  // practice area / sector page (Our Work, Disputes box), so links go there. Areas only under
  // Dispute Resolution (e.g. Civil Disputes) keep their page.
  var sectorUrl = function (slug) { return "sector-v2.html?sector=" + encodeURIComponent(slug); };
  function disputesHome(x) {
    if (!x) return null;
    if (x.parentType === "sector" && SECTOR[x.parent]) return sectorUrl(x.parent) + "#our-work";
    if (x.parentType === "practice" && AREA[x.parent] && AREA[x.parent].kind !== "hub") return areaUrl(x.parent) + "#our-work";
    return null;
  }
  var disputesUrl = function (slug) {
    return disputesHome(D.disputes[slug]) || "practice-area-v2.html?disputes=" + encodeURIComponent(slug);
  };
  // from the Dispute Resolution side (its list, tiles, "Other Areas of Dispute") an area of dispute
  // opens its own disputes-only page, with no advisory work on it; from the practice area / sector
  // itself the combined page (disputesUrl above) stays
  var disputesPageUrl = function (slug) { return "practice-area-v2.html?disputes=" + encodeURIComponent(slug); };
  var parentOf = function (x) { return x.parentType === "sector" ? SECTOR[x.parent] : AREA[x.parent]; };
  var parentUrl = function (x) { return x.parentType === "sector" ? sectorUrl(x.parent) : areaUrl(x.parent); };

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function slugify(t) { return String(t).toLowerCase().replace(/&/g, "and").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, ""); }
  function icon(cls) { var i = el("i", cls); i.setAttribute("aria-hidden", "true"); return i; }
  function show(n) { FX.observeReveal(n); return n; }

  /* ---------- people: match document names to the People data (photo, role) ---------- */
  var ROLE = { partners: "Partner", consultants: "Consultant", seniorAssociates: "Senior Associate", associates: "Associate" };
  var STOP = { bin: 1, binti: 1, to: 1, puan: 1, tan: 0, sri: 1, dato: 1 };
  function tokens(n) { return String(n).toLowerCase().replace(/[’'.]/g, "").split(/[^a-z]+/).filter(function (t) { return t && !STOP[t]; }); }
  var DIRECTORY = [];
  Object.keys(ROLE).forEach(function (r) {
    (PEOPLE[r] || []).forEach(function (p) { DIRECTORY.push({ name: p.name, photo: p.photo || p.name + ".png", role: ROLE[r], t: tokens(p.name) }); });
  });
  // every part of the name in the document appears in the People entry (handles "Louise Azmi", "Aufa binti Radzi")
  function person(name) {
    var t = tokens(name);
    var hit = DIRECTORY.find(function (p) { return t.length && t.every(function (x) { return p.t.indexOf(x) > -1; }); });
    return hit || { name: name, role: "", photo: name + ".png" };
  }
  function initials(n) { var t = tokens(n); return ((t[0] || "")[0] || "").toUpperCase() + ((t[1] || "")[0] || "").toUpperCase(); }
  // (2.37.12) a title shown on one page only, instead of the person's title from People (e.g. the heads of
  // Dispute Resolution). Page address → name → title. Other pages show the title from People as before.
  var PAGE_ROLES = {
    "dispute-resolution": { "Ivan Loo": "Co-Head", "Preetha Pillai": "Co-Head" }
  };
  // function teamList(names) {
  function teamList(names, pageSlug) {
    var roles = (pageSlug && PAGE_ROLES[pageSlug]) || {};
    var ul = el("ul", "pa-team");
    names.forEach(function (n) {
      var p = person(n);
      if (roles.hasOwnProperty(p.name)) p = { name: p.name, role: roles[p.name], photo: p.photo };   // (2.37.12) not changing People's copy
      var li = el("li", "pa-team-item");
      // linked to the person's profile (js/people-links.js) when they have one
      var to = window.SkrinePeople && window.SkrinePeople.href(p.name);
      var box = li;
      if (to) { box = el("a", "pa-team-link"); box.href = to; li.appendChild(box); }
      var av = el("span", "pa-avatar");
      av.setAttribute("aria-hidden", "true");
      var img = el("img");
      img.src = /^(https?:)?\/\//.test(p.photo) ? p.photo : PHOTO_DIR + encodeURIComponent(p.photo);
      img.alt = "";
      img.loading = "lazy";
      img.addEventListener("error", function () { img.replaceWith(el("span", "pa-avatar-initials", initials(p.name))); });
      av.appendChild(img);
      box.appendChild(av);
      var txt = el("span", "pa-team-text");
      txt.appendChild(el("span", "pa-team-name", p.name));
      if (p.role) txt.appendChild(el("span", "pa-team-role", p.role));
      box.appendChild(txt);
      ul.appendChild(li);
    });
    return ul;
  }

  /* ---------- shared page parts ---------- */
  function heading(root, crumbs, title, note) {
    var head = el("header", "page-head reveal");
    var nav = el("nav", "pa-crumbs");
    nav.setAttribute("aria-label", "Breadcrumb");
    crumbs.forEach(function (c, i) {
      if (i) nav.appendChild(icon("fa-solid fa-chevron-right"));
      var a = el("a", null, c[0]);
      a.href = c[1];
      nav.appendChild(a);
    });
    head.appendChild(nav);
    head.appendChild(el("h1", "page-title", title));
    if (note) head.appendChild(note);
    root.appendChild(show(head));
  }
  // a page's photo: the design's short name ("practice/banking" → images/practice/banking.jpg),
  // or (WordPress) a full address from the Media Library
  function imgSrc(img) {
    if (!img) return "images/hero-palette.jpg";
    return /^(https?:)?\/\/|\.(jpe?g|png|webp|gif)(\?|$)/i.test(img) ? img : "images/" + img + ".jpg";
  }
  function bannerFor(img) {
    var b = el("div", "pa-banner pa-hero reveal");
    var im = el("img", "pa-banner-img");
    // im.src = img ? "images/" + img + ".jpg" : "images/hero-palette.jpg";
    im.src = imgSrc(img);
    im.alt = "";
    im.setAttribute("aria-hidden", "true");
    b.appendChild(im);
    return show(b);
  }

  /* Directory recognition for each page (js/practice-recognition.js), keyed by the
     recognition entry that covers it; shown in the Recognition section below. */
  var REC = window.SKRINE_PRACTICE_RECOGNITION || {};
  var REC_KEY = {
    "banking-and-finance": "banking-and-finance",
    "corporate-and-commercial": "corporate",
    "mergers-and-acquisitions": "corporate",
    "intellectual-property": "intellectual-property-and-tmt",
    "technology-media-and-telecommunications-tmt": "intellectual-property-and-tmt",
    "construction-engineering-projects-and-infrastructure": "construction-and-engineering",
    "employment": "employment",
    "arbitration-and-alternative-dispute-resolution": "litigation-and-arbitration",
    "dispute-resolution": "litigation-and-arbitration",
    "real-estate": "real-estate",
    "tax-and-revenue": "tax-and-revenue",
    "restructuring-and-insolvency": "restructuring-and-insolvency",
    "fraud-and-asset-recovery": "fraud-and-asset-recovery",
    "regulatory-compliance-and-white-collar-defence": "regulatory-compliance"
  };
  var NO_PHOTO = document.documentElement.classList.contains("pa-nophoto");
  function quoteBand(quotes) {
    // quotes = quotes.slice(0, 2);   // at most two quotes
    // (Dec 2026: every testimonial in the compilation shows; the band steps through them)
    var hero = el("section", "pa-qband cv2-qband reveal");
    hero.setAttribute("aria-label", "What the directories say");
    var inner = el("div", "pa-qband-inner");
    var mark = el("span", "pa-qband-mark", "“");
    mark.setAttribute("aria-hidden", "true");
    inner.appendChild(mark);
    var stage = el("div", "pa-qband-stage");
    stage.setAttribute("aria-live", "polite");
    inner.appendChild(stage);
    var foot = el("div", "pa-qband-foot");
    var count = el("span", "pa-qband-count");
    foot.appendChild(count);
    var bar = el("span", "pa-qband-bar");
    var fill = el("span", "pa-qband-fill");
    bar.appendChild(fill);
    foot.appendChild(bar);
    var many = quotes.length > 1, qi = 0, timer = null;
    var prev = el("button", "pa-qband-btn"); prev.type = "button"; prev.setAttribute("aria-label", "Previous quote"); prev.appendChild(icon("fa-solid fa-arrow-left"));
    var next = el("button", "pa-qband-btn"); next.type = "button"; next.setAttribute("aria-label", "Next quote"); next.appendChild(icon("fa-solid fa-arrow-right"));
    if (many) { foot.appendChild(prev); foot.appendChild(next); } else { bar.hidden = true; }
    inner.appendChild(foot);
    hero.appendChild(inner);
    // (2.37.12) one quote as shown (also used to measure them all, below)
    function quoteEl(q) {
      var bq = el("blockquote", "pa-qband-quote" + (q.quote.length > 110 ? " is-long" : ""));
      bq.appendChild(el("p", null, q.quote));
      bq.appendChild(el("cite", null, String(q.source).replace(/\s+\d{4}(\s*[\/–-]\s*\d{2,4})?$/, "")));   // no year
      return bq;
    }
    // (2.37.12) the band keeps one height: that of the page's longest quote at the current width, so it no
    // longer grows and shrinks as the quotes change. Measured off-screen once it is on the page, and again
    // when the window is resized or the web fonts arrive.
    function fitHeight() {
      if (!stage.isConnected || !stage.clientWidth) return;
      var probe = el("div");
      probe.setAttribute("aria-hidden", "true");
      probe.style.cssText = "position:absolute;left:0;top:0;visibility:hidden;pointer-events:none;width:" + stage.clientWidth + "px";
      stage.style.position = "relative";
      var tall = 0;
      quotes.forEach(function (q) {
        var bq = quoteEl(q);
        bq.style.animation = "none";
        probe.appendChild(bq);
      });
      stage.appendChild(probe);
      Array.prototype.forEach.call(probe.children, function (bq) { tall = Math.max(tall, bq.offsetHeight); });
      stage.removeChild(probe);
      stage.style.minHeight = tall ? Math.ceil(tall) + "px" : "";
    }
    if (many) {
      var fitLater = function () { clearTimeout(fitLater.t); fitLater.t = setTimeout(fitHeight, 120); };
      window.addEventListener("resize", fitLater);
      if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitLater);
      requestAnimationFrame(function () { requestAnimationFrame(fitHeight); });
      window.addEventListener("load", fitLater);
    }
    function go(i) {
      qi = (i + quotes.length) % quotes.length;
      var q = quotes[qi];
      stage.textContent = "";
      // var bq = el("blockquote", "pa-qband-quote" + (q.quote.length > 110 ? " is-long" : ""));
      // bq.appendChild(el("p", null, q.quote));
      // bq.appendChild(el("cite", null, String(q.source).replace(/\s+\d{4}(\s*[\/–-]\s*\d{2,4})?$/, "")));   // no year
      var bq = quoteEl(q);
      stage.appendChild(bq);
      count.textContent = many ? String(qi + 1).padStart(2, "0") + " / " + String(quotes.length).padStart(2, "0") : "";
      fill.style.animation = "none"; void fill.offsetWidth; fill.style.animation = "";
    }
    var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    // function restart() { clearInterval(timer); if (many && !reduce) timer = setInterval(function () { go(qi + 1); }, 7000); }
    // (2.34.7) the timer can pause and carry on: "left" is what remains of the 7 seconds, "t0" when it last started
    var left = 7000, t0 = 0, paused = false;
    function tick(ms) {
      clearTimeout(timer);
      if (!many || reduce) return;
      left = ms; t0 = Date.now();
      timer = setTimeout(function () { go(qi + 1); tick(7000); }, ms);
    }
    function restart() { tick(7000); }
    prev.addEventListener("click", function () { go(qi - 1); restart(); });
    next.addEventListener("click", function () { go(qi + 1); restart(); });
    // hero.addEventListener("mouseenter", function () { clearInterval(timer); hero.classList.add("is-paused"); });
    hero.addEventListener("mouseenter", function () {
      if (paused) return;
      paused = true;
      clearTimeout(timer);
      left = Math.max(0, left - (Date.now() - t0));   // what was still to run
      hero.classList.add("is-paused");                // (CSS pauses the progress bar where it is)
    });
    // hero.addEventListener("mouseleave", function () { hero.classList.remove("is-paused"); go(qi); restart(); });
    // (2.34.7) leaving the band no longer redraws the same quote (that replayed its fade-in: a flicker);
    // only the progress bar starts again, with the timer
    // hero.addEventListener("mouseleave", function () {
    //   hero.classList.remove("is-paused");
    //   fill.style.animation = "none"; void fill.offsetWidth; fill.style.animation = "";
    //   restart();
    // });
    // (2.34.7) leaving the band carries on from where it paused: the bar and the timer are not started again
    hero.addEventListener("mouseleave", function () {
      if (!paused) return;
      paused = false;
      hero.classList.remove("is-paused");
      if (many && !reduce) tick(left);
    });
    go(0);
    restart();
    return show(hero);
  }
  // banner photo, or (photos off) the quotes band; disputes pages use the dispute resolution quotes
  function heroFor(page, isDisputes) {
    if (!NO_PHOTO) return bannerFor(page.img);
    // WordPress: the page's own accolades (Practice Areas → Accolades, or a disputes page's); none = no band
    // if (!isDisputes && Array.isArray(page.quotes)) return page.quotes.length ? quoteBand(page.quotes) : null;
    if (Array.isArray(page.quotes)) return page.quotes.length ? quoteBand(page.quotes) : null;
    // the Dec 2026 directory testimonials (js/testimonials-data.js, mock-up only)
    var TP = window.SKRINE_TESTIMONIALS && window.SKRINE_TESTIMONIALS.practices;
    // var tq = TP && TP[isDisputes ? "dispute-resolution" : page.slug];
    // if (tq && tq.length) return quoteBand(tq);
    // (Dec 2026) each side has its own quotes: a disputes page uses its own list when it has one (else the
    // dispute resolution quotes), an advisory page only its own; a page listed with none shows no band
    var tq = TP && (TP.hasOwnProperty(page.slug) ? TP[page.slug] : isDisputes ? TP["dispute-resolution"] : null);
    if (tq) return tq.length ? quoteBand(tq) : null;
    var key = isDisputes ? "litigation-and-arbitration" : REC_KEY[page.slug];
    var rec = key && REC[key];
    return rec && rec.quotes && rec.quotes.length ? quoteBand(rec.quotes) : null;
  }
  function addHero(root, page, isDisputes) { var h = heroFor(page, isDisputes); if (h) root.appendChild(h); }

  /* ---------- Recognition: the rankings, as award badges ----------
     Below Our Work, a section like the others: each ranking as a laurel badge (from a
     "Recognition" group in the write-up, which is then left out of Our Work; otherwise
     the directories that rank the practice). The directory quotes stay in their own
     band at the top of the page (quoteBand). Only what the practice's own content
     states: no individual rankings, which the write-ups do not give per practice.
     Data: js/practice-recognition.js + the write-up. Disputes pages use the dispute
     resolution entry. Nothing to show: no section. */
  var REC_GROUP = /^(recognition|rankings?|awards? (and|&) rankings?)$/i;
  function workGroups(groups) { return groups.filter(function (g) { return !(g.title && REC_GROUP.test(g.title)); }); }
  // "Chambers Asia-Pacific 2026: ranked, Real Estate (Malaysia); Band 3" → { dir, area, tier }
  function parseRanking(t) {
    var m = String(t).match(/^([^:]+):\s*(?:ranked,?\s*)?([^;]*?)(?:;\s*(.+))?\.?$/);
    return m ? { dir: m[1].trim(), area: m[2].trim(), tier: (m[3] || "").trim() } : { dir: String(t), area: "", tier: "" };
  }
  function rankingsOf(groups) {
    var out = [];
    groups.forEach(function (g) { if (g.title && REC_GROUP.test(g.title)) out = out.concat(g.items); });
    return out.map(parseRanking);
  }
  // one side's rankings: from its write-up, otherwise the directories that rank it
  // (WordPress: the practice area's own Recognition list, one ranking per line, used as it is)
  function recItems(groups, key, own) {
    if (Array.isArray(own)) return own.map(parseRanking);
    var r = rankingsOf(groups);
    if (r.length) return r;
    return (((key && REC[key]) || {}).directories || []).map(function (d) { return { dir: d, area: "", tier: "" }; });
  }
  // other: the page's disputes side, combined into the one Recognition (no repeats)
  function recognitionSection(page, isDisputes, other) {
    var key = isDisputes ? "litigation-and-arbitration" : REC_KEY[page.slug];
    var items = recItems(page.groups, key, page.recognition);
    if (other) {
      var base = function (d) { return String(d).replace(/\s+\d{4}$/, "").toLowerCase(); };
      recItems(other.groups, "litigation-and-arbitration", other.recognition).forEach(function (r) {
        var dup = items.some(function (x) { return base(x.dir) === base(r.dir) && (!r.tier || (x.area === r.area && x.tier === r.tier)); });
        if (!dup) items.push(r);
      });
    }
    if (!items.length) return null;

    // a section like the others on the page (Our Work, Selected Matters): same heading, same width
    var sec = el("section", "pa-related cv2-rec reveal");
    sec.setAttribute("aria-labelledby", "recTitle");
    var head = el("div", "pa-related-head");
    var h = el("h2", "pa-section-title", "Recognition");
    h.id = "recTitle";
    head.appendChild(h);
    sec.appendChild(head);

    // each ranking as a dark "honour" card, in the look of the home page's Awards: the band / tier large in a
    // metallic finish (or the directory, when no band is given), the directory and year above, the area below
    /* (17 Dec 2026) the layout of the home page's Firm awards: one dark panel (the cards' charcoal, red edge and
       red glow), the ranking on show large on the left (directory, then the practice area, then the result and
       year), and an index of every ranking on the right. It rolls on by itself every 5 seconds and pauses
       while the pointer is over it; click a ranking in the index to show it. (?rk=cards: the cards before.) */
    var rkPick = (/[?&]rk=(cards|light|stats|ribbon|red)\b/.exec(location.search) || [])[1];
    if (items.length && !rkPick) {
      var parts = items.map(function (r) {
        var ym = r.dir.match(/^(.*?)\s+(\d{4})$/);
        return { dir: ym ? ym[1] : r.dir, year: ym ? ym[2] : "", area: r.area || (page.title || page.name || ""), result: r.tier || "Ranked" };
      });
      var roll = el("div", "cv2-rr" + (parts.length > 1 ? "" : " is-single"));
      var glow = el("span", "cv2-rk-glow"); glow.setAttribute("aria-hidden", "true"); roll.appendChild(glow);
      var stage = el("div", "cv2-rr-stage");
      var uid = "rr" + Math.random().toString(36).slice(2, 7);
      parts.forEach(function (p, i) {
        var fig = el("figure", "cv2-rr-item" + (i === 0 ? " is-current" : ""));
        fig.id = uid + "-" + i;
        if (parts.length > 1) { fig.setAttribute("role", "tabpanel"); fig.setAttribute("aria-labelledby", uid + "-t" + i); }
        fig.appendChild(el("strong", "cv2-rr-dir", p.dir.replace(/-/g, "‑")));
        if (p.area) fig.appendChild(el("span", "cv2-rr-area", p.area));
        var foot = el("p", "cv2-rr-foot");
        foot.appendChild(el("span", "cv2-rr-result", p.result));
        if (p.year) foot.appendChild(el("span", "cv2-rr-year", p.year));
        fig.appendChild(foot);
        stage.appendChild(fig);
      });
      roll.appendChild(stage);
      if (parts.length > 1) {
        var side = el("div", "cv2-rr-side");
        // side.appendChild(el("p", "cv2-rr-label", "Rankings · " + parts.length));
        side.appendChild(el("p", "cv2-rr-label", "Rankings"));   // (the count removed)
        var ol = el("ol", "cv2-rr-index");
        ol.setAttribute("role", "tablist");
        ol.setAttribute("aria-label", "Choose a ranking");
        var tabs = [];
        parts.forEach(function (p, i) {
          var li2 = el("li");
          var b = el("button", "");
          b.type = "button"; b.id = uid + "-t" + i;
          b.setAttribute("role", "tab"); b.setAttribute("aria-controls", uid + "-" + i);
          b.setAttribute("aria-selected", String(i === 0)); b.tabIndex = i === 0 ? 0 : -1;
          b.appendChild(el("span", "cv2-rr-yr", p.result));
          b.appendChild(el("span", "cv2-rr-src", p.dir));
          li2.appendChild(b); ol.appendChild(li2); tabs.push(b);
        });
        side.appendChild(ol);
        roll.appendChild(side);
        var figs = stage.children, at = 0, timer = null, held = false;
        var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        var showAt = function (i) {
          i = (i + parts.length) % parts.length;
          if (i === at) return;
          var out = figs[at];
          out.classList.remove("is-current"); out.classList.add("is-gone");
          setTimeout(function () { out.classList.remove("is-gone"); }, 800);
          at = i;
          figs[i].classList.remove("is-gone"); figs[i].classList.add("is-current");
          tabs.forEach(function (t, k) { t.setAttribute("aria-selected", String(k === i)); t.tabIndex = k === i ? 0 : -1; });
        };
        var run = function () { clearInterval(timer); if (reduce || held) return; timer = setInterval(function () { showAt(at + 1); }, 2000); };   // (was 5000, then 3500: now every 2 seconds)
        tabs.forEach(function (t, k) {
          t.addEventListener("click", function () { showAt(k); run(); });
          t.addEventListener("keydown", function (e) {
            var d = e.key === "ArrowDown" || e.key === "ArrowRight" ? 1 : e.key === "ArrowUp" || e.key === "ArrowLeft" ? -1 : 0;
            if (!d) return;
            e.preventDefault(); showAt(at + d); tabs[at].focus();
          });
        });
        roll.addEventListener("mouseenter", function () { held = true; run(); });
        roll.addEventListener("mouseleave", function () { held = false; run(); });
        roll.addEventListener("focusin", function () { held = true; run(); });
        roll.addEventListener("focusout", function () { held = false; run(); });
        run();
      }
      sec.appendChild(roll);
      return show(sec);
    }

    if (items.length) {
      var cards = el("ul", "cv2-rk-grid");
      // design options for review (mock-up): ?rk=light | stats | ribbon | red  (no ?rk: the dark cards)
      // var rkStyle = (/[?&]rk=(light|stats|ribbon|red)\b/.exec(location.search) || [])[1];
      var rkStyle = rkPick === "cards" ? "" : rkPick;
      if (rkStyle) cards.classList.add("cv2-rk-grid--" + rkStyle);
      items.forEach(function (r) {
        var ym = r.dir.match(/^(.*?)\s+(\d{4})$/);
        var dir = ym ? ym[1] : r.dir, year = ym ? ym[2] : "";
        var li = el("li", "cv2-rk" + (r.tier ? "" : " is-plain"));
        li.appendChild(el("span", "cv2-rk-glow"));
        li.lastChild.setAttribute("aria-hidden", "true");
        // var top = el("p", "cv2-rk-top");
        // // top.appendChild(el("span", "cv2-rk-label", r.tier ? dir : "Ranked in"));
        // // every card the same: the directory small at the top, the band / tier (or "Ranked") large, the area under
        // top.appendChild(el("span", "cv2-rk-label", dir));
        // if (year) top.appendChild(el("span", "cv2-rk-year", year));
        // li.appendChild(top);
        // // (a non-breaking hyphen: "Chambers Asia-Pacific" doesn't split at "Asia-")
        // // li.appendChild(el("strong", "cv2-rk-big", (r.tier || dir).replace(/-/g, "‑")));
        // li.appendChild(el("strong", "cv2-rk-big", (r.tier || "Ranked").replace(/-/g, "‑")));
        // // if (r.area) li.appendChild(el("span", "cv2-rk-area", r.area));
        // // no area given (directory-only rankings): the practice's own name, so every card has the same three lines
        // var area = r.area || (page.title || page.name || "");
        // if (area) li.appendChild(el("span", "cv2-rk-area", area));

        // (Dec 2026) new order of emphasis: 1) the directory, large; 2) the practice area; 3) the result
        // (Band 3 / Tier 2 / Ranked) as a small red badge at the foot, with the year beside it
        // (a non-breaking hyphen: "Chambers Asia-Pacific" doesn't split at "Asia-")
        li.appendChild(el("strong", "cv2-rk-dir", dir.replace(/-/g, "‑")));
        var area = r.area || (page.title || page.name || "");
        if (area) li.appendChild(el("span", "cv2-rk-area", area));
        var foot = el("p", "cv2-rk-foot");
        foot.appendChild(el("span", "cv2-rk-result", r.tier || "Ranked"));
        if (year) foot.appendChild(el("span", "cv2-rk-year", year));
        li.appendChild(foot);
        cards.appendChild(li);
      });
      sec.appendChild(cards);
      return show(sec);
    }
    // (before: each ranking as an award badge, a laurel wreath round the band / tier, the directory below)
    if (items.length) {
      var badges = el("ul", "cv2-rec-badges");
      items.forEach(function (r) {
        var li = el("li", "cv2-rec-badge" + (r.tier ? "" : " is-plain"));
        var ym = r.dir.match(/^(.*?)\s+(\d{4})$/);
        var medal = el("span", "cv2-rec-medal");
        medal.innerHTML = LAUREL;
        var mid = el("span", "cv2-rec-mid");
        if (ym) mid.appendChild(el("span", "cv2-rec-year", ym[2]));
        mid.appendChild(el("strong", "cv2-rec-tier", r.tier || "Ranked"));
        medal.appendChild(mid);
        li.appendChild(medal);
        li.appendChild(el("span", "cv2-rec-dir", ym ? ym[1] : r.dir));
        if (r.area) li.appendChild(el("span", "cv2-rec-area", r.area));
        badges.appendChild(li);
      });
      sec.appendChild(badges);
    }
    return show(sec);
  }
  /* the laurel wreath: two branches of leaves round a circle, drawn once (an SVG string);
     it takes the text colour, so the CSS sets it (red) */
  var LAUREL = (function () {
    var cx = 60, cy = 60, r = 47, out = [];
    // slim leaves, alternately just outside and just inside the stem, leaning up the branch
    function leaf(a, side, outer) {
      var rad = a * Math.PI / 180, rr = r + (outer ? 3.2 : -3.2);
      var x = cx + rr * Math.cos(rad), y = cy + rr * Math.sin(rad);
      var rot = a + (side < 0 ? 1 : -1) * (outer ? 62 : 118);
      return '<ellipse cx="' + x.toFixed(1) + '" cy="' + y.toFixed(1) + '" rx="7" ry="2.4" transform="rotate(' + rot.toFixed(1) + " " + x.toFixed(1) + " " + y.toFixed(1) + ')"/>';
    }
    for (var i = 0; i < 9; i++) {
      var a = 126 + i * 13.5;                        // left branch: from the foot up to near the top
      out.push(leaf(a, -1, i % 2 === 0));
      out.push(leaf(180 - a, 1, i % 2 === 0));       // the right branch, mirrored
    }
    var stem = function (a0, a1) {
      var p = function (a) { var rad = a * Math.PI / 180; return (cx + r * Math.cos(rad)).toFixed(1) + " " + (cy + r * Math.sin(rad)).toFixed(1); };
      return '<path d="M' + p(a0) + " A" + r + " " + r + " 0 0 1 " + p(a1) + '" fill="none" stroke="currentColor" stroke-width="1.4"/>';
    };
    return '<svg class="cv2-rec-laurel" viewBox="0 0 120 120" aria-hidden="true" focusable="false">' +
      stem(122, 242) + stem(-62, 58).replace("0 0 1", "0 0 1") +
      '<g fill="currentColor">' + out.join("") + "</g></svg>";
  })();
  function addRecognition(root, page, isDisputes, other) { var s = recognitionSection(page, isDisputes, other); if (s) root.appendChild(s); }

  /* ---------- Common questions: a question with a direct answer, as expandable rows ----------
     For visitors, and for AI assistants and search engines, which quote pages that answer the exact
     question asked ("Which KL firm handles …?"). Mock-up only: js/practice-faq.js (drafts);
     the WordPress theme has none (2.14.1), so nothing shows there. */
  var FAQ = window.SKRINE_PRACTICE_FAQ || {};
  function faqFor(page) { return page.faq !== undefined ? page.faq : (FAQ[page.slug] || []); }
  function addFaq(root, page) {
    var list = faqFor(page).filter(function (x) { return x && x.q && x.a; });
    if (!list.length) return;
    var sec = el("section", "pa-related cv2-faq reveal");
    sec.setAttribute("aria-labelledby", "faqTitle");
    var head = el("div", "pa-related-head");
    var h = el("h2", "pa-section-title", "Common Questions");
    h.id = "faqTitle";
    head.appendChild(h);
    sec.appendChild(head);
    var wrap = el("div", "cv2-faq-list");
    list.forEach(function (x, i) {
      var d = el("details", "cv2-faq-item");
      if (i === 0) d.open = true;
      var s = el("summary", "cv2-faq-q");
      s.appendChild(el("span", null, x.q));
      s.appendChild(icon("fa-solid fa-plus cv2-faq-icon"));
      d.appendChild(s);
      String(x.a).split(/\n+/).filter(function (t) { return t.trim(); }).forEach(function (t) { d.appendChild(el("p", "cv2-faq-a", t)); });
      wrap.appendChild(d);
    });
    sec.appendChild(wrap);
    root.appendChild(show(sec));
  }
  // the write-up's sub-headings with their bullet points, as the site's expandable rows
  /* "Our Work" on a sector page: an editorial list (no numbers). A plain list gives one
     row per piece of work; a titled group gives a row headed by its title with its
     work underneath; a group with a title but no work is an umbrella label. */
  function sectorWork(groups) {
    var sec = el("section", "sw reveal");
    var side = el("div", "sw-side");
    side.appendChild(el("h2", "pa-section-title", "Our Work"));
    // (the "N areas of work" count under the heading was removed after partner feedback)
    sec.appendChild(side);
    var list = el("ol", "sw-list");
    var n = 0;
    groups.forEach(function (g) {
      if (!g.title) {
        g.items.forEach(function (t) { list.appendChild(row(++n, null, [t])); });
      } else if (!g.items.length) {
        list.appendChild(el("li", "sw-label", g.title));
      } else {
        list.appendChild(row(++n, g.title, g.items));
      }
    });
    sec.appendChild(list);
    function row(i, title, items) {
      var li = el("li", "sw-row");
      li.style.setProperty("--i", i);
      var mk = el("span", "sw-mark");
      mk.setAttribute("aria-hidden", "true");
      li.appendChild(mk);
      var body = el("div", "sw-body");
      if (title) {
        body.appendChild(el("h3", "sw-title", title));
        var ul = el("ul", "sw-points");
        items.forEach(function (t) { ul.appendChild(el("li", null, t)); });
        body.appendChild(ul);
      } else {
        body.appendChild(el("p", "sw-text", items[0]));
      }
      li.appendChild(body);
      return li;
    }
    return show(sec);
  }

  /* (2.34.0) an Our Work row opens and closes smoothly: its text slides down / up and fades
     (Web Animations API), instead of appearing in one jump. A second click mid-way turns it
     round from where it is. People who ask for reduced motion get the plain open / close. */
  var REDUCED_MOTION = !!(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
  function slideRow(item, open) {
    var body = item.querySelector(".pa-rel-body");
    if (!body || REDUCED_MOTION || !body.animate) { item.open = open; return; }
    var from = item.open ? body.getBoundingClientRect().height : 0;
    if (item._slide) { item._slide.onfinish = null; item._slide.cancel(); }
    if (open) item.open = true;
    item.classList.toggle("is-closing", !open);
    var to = open ? body.scrollHeight : 0;
    body.style.overflow = "hidden";
    item.classList.add("is-animating");   // (Dec 2026) css: will-change while it slides
    var a = item._slide = body.animate(
      [{ height: from + "px", opacity: open ? 0.2 : 1 }, { height: to + "px", opacity: open ? 1 : 0 }],
      { duration: open ? 420 : 320, easing: "cubic-bezier(0.22, 0.61, 0.36, 1)" });
    a.onfinish = function () {
      item._slide = null;
      body.style.overflow = "";
      item.classList.remove("is-closing", "is-animating");
      if (!open) item.open = false;
    };
  }

  function groupsSection(groups, title) {
    var sec = el("section", "pa-related");
    var head = el("div", "pa-related-head");
    head.appendChild(el("h2", "pa-section-title", title));
    var all = el("button", "pa-expand-all", "Expand all");
    all.type = "button";
    head.appendChild(all);
    sec.appendChild(head);
    var list = el("div", "pa-related-list");
    var loose = [];
    groups.forEach(function (g) {
      if (!g.title) { loose = loose.concat(g.items); return; }
      var item = el("details", "pa-rel reveal");
      item.id = "rel-" + slugify(g.title);
      if (location.hash === "#" + item.id) {
        item.open = true;
        setTimeout(function () { item.scrollIntoView({ behavior: "smooth", block: "center" }); }, 300);
      }
      var sum = el("summary", "pa-rel-summary");
      sum.appendChild(el("span", "pa-rel-name", g.title));
      sum.appendChild(icon("fa-solid fa-plus pa-rel-icon"));
      item.appendChild(sum);
      // (2.34.0) smooth open / close (slideRow)
      item.classList.add("is-sliding");
      sum.addEventListener("click", function (e) {
        e.preventDefault();
        slideRow(item, !item.open || item.classList.contains("is-closing"));
      });
      if (g.items.length) {
        var body = el("div", "pa-rel-body");
        var ul = el("ul", "pa-rel-points");
        g.items.forEach(function (t) { ul.appendChild(el("li", null, t)); });
        body.appendChild(ul);
        item.appendChild(body);
      }
      list.appendChild(show(item));
    });
    if (loose.length) {
      var lu = el("ul", "pa-rel-points cv2-points");
      loose.forEach(function (t) { lu.appendChild(el("li", null, t)); });
      sec.insertBefore(lu, null);
    }
    if (list.children.length) sec.appendChild(list); else all.remove();
    all.addEventListener("click", function () {
      var items = list.querySelectorAll("details");
      // var open = Array.prototype.some.call(items, function (x) { return !x.open; });
      // items.forEach(function (x) { x.open = open; });
      // (2.34.0) all rows slide open / closed together (slideRow)
      var open = Array.prototype.some.call(items, function (x) { return !x.open || x.classList.contains("is-closing"); });
      items.forEach(function (x) { if (open !== (x.open && !x.classList.contains("is-closing"))) slideRow(x, open); });
      all.textContent = open ? "Collapse all" : "Expand all";
    });
    return sec;
  }
  /* "Our Work" split 70 / 30 (css/capabilities-v2.css .cv2-split): this page's own work keeps
     the wide column in the usual design; the narrow column carries the other side of the
     practice, i.e. on an advisory page its Disputes work, on a disputes page its Advisory
     work, with that side's Key Contacts and a link to its page. Replaces the red Disputes card. */
  // opts.ownContacts: this page's Key Contacts go in its own (wide) box, not beside the overview
  // opts.goText: the button at the foot of the narrow box
  function teamBlock(page, cls) {
    if (!page.contacts.length && !page.contactsNote) return null;
    var box = el("div", "cv2-split-team" + (cls ? " " + cls : ""));
    box.appendChild(el("p", "cv2-team-for", page.title));
    box.appendChild(el("h3", "pa-section-title", "Key Contacts"));
    box.appendChild(page.contacts.length ? teamList(page.contacts) : el("p", "cv2-intro-note", page.contactsNote));
    return box;
  }
  function addWork(root, page, label, other, otherLabel, otherHref, opts) {
    opts = opts || {};
    // a heading with nothing under it (a sector's umbrella label, e.g. "Aviation Corporate,
    // Finance and Regulatory") is left out: the box heading says it
    var filled = function (g) { return !g.title || g.items.length; };
    var mine = workGroups(page.groups || []).filter(filled);
    var theirs = other ? workGroups(other.groups || []).filter(filled) : [];
    var people = other ? (other.contacts || []) : [];
    if (!other || (!theirs.length && !people.length)) {
      if (mine.length) root.appendChild(groupsSection(mine, "Our Work"));
      return;
    }
    // "Our Work" is the section heading above both boxes (like Recognition, Selected Matters);
    // each box is headed by its side: "Advisory" / "Disputes"
    var wrap = el("section", "cv2-work");
    wrap.id = "our-work";
    wrap.appendChild(show(el("h2", "pa-section-title reveal", "Our Work")));
    var split = el("div", "cv2-split");
    wrap.appendChild(split);
    var myTeam = opts.ownContacts ? teamBlock(page) : null;
    if (mine.length || myTeam) {
      var main = el("div", "cv2-split-main");
      // main.appendChild(el("p", "cv2-split-kind", label));   (small label: now the box heading)
      if (mine.length) main.appendChild(groupsSection(mine, label));
      else main.appendChild(el("h3", "pa-section-title cv2-split-head", label));
      if (myTeam) main.appendChild(myTeam);
      split.appendChild(main);
    } else {
      split.classList.add("cv2-split--solo");
    }
    var side = el("aside", "cv2-split-side reveal");
    side.setAttribute("aria-label", other.title);
    // side.appendChild(el("p", "cv2-split-kind", otherLabel));
    if (theirs.length) side.appendChild(groupsSection(theirs, otherLabel));
    else side.appendChild(el("h3", "pa-section-title cv2-split-head", otherLabel));
    // if (people.length) side.appendChild(teamBlock(other));
    // opts.otherTeam false: the other side's Key Contacts are already shown (the same people, beside the overview)
    if (people.length && opts.otherTeam !== false) side.appendChild(teamBlock(other));
    var go = el("a", "cv2-split-go", (opts.goText || "Visit " + other.title) + " ");
    go.href = otherHref;
    go.appendChild(icon("fa-solid fa-arrow-right"));
    side.appendChild(go);
    split.appendChild(show(side));
    root.appendChild(wrap);
    // arriving from an old disputes link (…#our-work): the section is built after load, so scroll to it
    if (location.hash === "#our-work") setTimeout(function () { wrap.scrollIntoView({ behavior: "smooth", block: "start" }); }, 300);
  }

  // "Banking and Finance Disputes →": the way from a practice area / sector to its disputes page
  function disputesLink(x) {
    var a = el("a", "cv2-dlink");
    a.href = disputesUrl(x.slug);
    a.appendChild(el("span", "cv2-dlink-label", "Disputes"));
    var t = el("span", "cv2-dlink-title", x.title + " ");
    t.appendChild(icon("fa-solid fa-arrow-right"));
    a.appendChild(t);
    // the disputes partners' own faces on the card: different people from the Key Contacts,
    // so it reads as another team without saying so
    var team = el("span", "cv2-dlink-team");
    var faces = el("span", "cv2-dlink-faces");
    var people = (x.contacts || []).map(person);
    people.slice(0, 4).forEach(function (p) {
      var f = el("span", "cv2-dlink-face");
      var img = el("img");
      img.src = /^(https?:)?\/\//.test(p.photo) ? p.photo : PHOTO_DIR + encodeURIComponent(p.photo);
      img.alt = "";
      img.loading = "lazy";
      img.addEventListener("error", function () { img.replaceWith(el("span", "cv2-dlink-initials", initials(p.name))); });
      f.appendChild(img);
      faces.appendChild(f);
    });
    if (people.length > 4) faces.appendChild(el("span", "cv2-dlink-face cv2-dlink-more", "+" + (people.length - 4)));
    if (people.length) team.appendChild(faces);
    var names = people.slice(0, 2).map(function (p) { return p.name; }).join(", ");
    team.appendChild(el("span", "cv2-dlink-names", people.length > 2 ? names + " and " + (people.length - 2) + " more" : people.length ? names : "Our disputes practice"));
    a.appendChild(team);
    a.setAttribute("aria-label", x.title + (people.length ? ", with " + people.map(function (p) { return p.name; }).join(", ") : ""));
    return a;
  }
  function others(root, label, items, current, url) {
    var nav = el("nav", "pa-others reveal");
    nav.setAttribute("aria-label", label);
    nav.appendChild(el("h2", "pa-section-title", label));
    var chips = el("div", "pa-other-chips");
    items.forEach(function (x) {
      if (x.slug === current) return;
      var c = el("a", "pa-other-chip", x.title);
      c.href = url(x.slug);
      chips.appendChild(c);
    });
    nav.appendChild(chips);
    root.appendChild(show(nav));
  }
  // overview text + side column (disputes link, contacts)
  // noSide: overview full width, Key Contacts shown elsewhere (the Advisory box in Our Work)
  function body(root, page, side, overviewTitle, noSide) {
    var cols = el("div", "pa-detail-cols");
    var ov = el("section", "pa-overview reveal");
    if (page.intro.length) {
      ov.appendChild(el("h2", "pa-section-title", overviewTitle || "Overview"));
      // page.intro.forEach(function (p) { ov.appendChild(el("p", "pa-overview-text", p)); });
      // (Dec 2026) a line starting with "•" (or "- ") is a bullet; bullets in a row make one list
      // (wp-admin: Overview, one paragraph per line)
      var ovList = null;
      page.intro.forEach(function (p) {
        var b = /^\s*(?:[•·▪●◦]|-)\s+/.exec(p);
        if (b) {
          if (!ovList) ovList = ov.appendChild(el("ul", "pa-rel-points pa-overview-list"));
          ovList.appendChild(el("li", null, p.slice(b[0].length)));
        } else {
          ovList = null;
          ov.appendChild(el("p", "pa-overview-text", p));
        }
      });
    } else if (page.introNote) {
      // no write-up yet: a small note in its place (data: "introNote" in js/practice-data-v2.js)
      ov.appendChild(el("h2", "pa-section-title", overviewTitle || "Overview"));
      ov.appendChild(el("p", "cv2-intro-note", page.introNote));
    }
    // the Disputes link sits under the overview, away from the Key Contacts, so it reads as
    // a separate team (its own partners are on its own page)
    side.forEach(function (n) { if (n) { n.classList.add("cv2-dlink--card"); ov.appendChild(n); } });
    cols.appendChild(show(ov));
    // the side column: this page's own Key Contacts, named after the page
    var aside = el("aside", "cv2-side reveal");
    var wide = null;   // (2.37.12) a long list goes under the overview instead
    if (noSide) {
      // nothing beside the overview
    } else if (page.contacts.length) {
      // a long list (more than 6) goes two per row, so the box doesn't run far below a short overview
      var box = el("div", "pa-team-box" + (page.contacts.length > 6 ? " cv2-team--two" : ""));
      box.appendChild(el("p", "cv2-team-for", page.title));
      box.appendChild(el("h2", "pa-section-title", "Key Contacts"));
      // box.appendChild(teamList(page.contacts));
      box.appendChild(teamList(page.contacts, page.slug));   // (2.37.12) with the page's own titles (PAGE_ROLES)
      // (2.37.12) a very long list (more than 12, e.g. Dispute Resolution): not beside the overview (it ran far below
      // it, leaving a large gap) but under it, the full width, four per row; the overview takes the full width too
      if (page.contacts.length > 12) {
        box.classList.add("cv2-team--wide");
        wide = el("section", "cv2-team-wide reveal");
        wide.appendChild(box);
      } else
      aside.appendChild(box);
    } else if (page.contactsNote) {
      // no contacts named yet: the box with a small note (data: "contactsNote" in js/practice-data-v2.js)
      var nbox = el("div", "pa-team-box");
      nbox.appendChild(el("p", "cv2-team-for", page.title));
      nbox.appendChild(el("h2", "pa-section-title", "Key Contacts"));
      nbox.appendChild(el("p", "cv2-intro-note", page.contactsNote));
      aside.appendChild(nbox);
    }
    if (aside.children.length) cols.appendChild(show(aside));
    else cols.classList.add("cv2-cols--single");
    root.appendChild(cols);
    if (wide) root.appendChild(show(wide));   // (2.37.12) the long Key Contacts list, under the overview
  }

  /* ---------- Layout 5: the Dispute Resolution container (css/capabilities-v2.css .cv2-drf)
     a light panel: the practice on the left, its areas of dispute as small tiles on the right ---------- */
  function drFeature(H) {
    var SHOW = 9;
    var box = el("section", "cv2-drf reveal");
    box.setAttribute("aria-labelledby", "drfTitle");
    var art = el("div", "cv2-drf-art");
    art.setAttribute("aria-hidden", "true");
    art.innerHTML = '<svg viewBox="0 0 240 240" fill="none"><circle cx="120" cy="120" r="112" stroke="currentColor"/><circle cx="120" cy="120" r="86" stroke="currentColor"/><circle cx="120" cy="120" r="60" stroke="currentColor"/><circle cx="120" cy="120" r="34" stroke="currentColor"/><circle cx="120" cy="8" r="5" class="cv2-pv-dot"/><circle cx="206" cy="120" r="3.5" class="cv2-pv-dot cv2-pv-dot--soft"/></svg>';
    box.appendChild(art);

    var lead = el("div", "cv2-drf-lead");
    lead.appendChild(el("p", "cv2-drf-eyebrow", D.drList.length + " areas of dispute"));
    var h = el("h2", "cv2-drf-title", H.title);
    h.id = "drfTitle";
    lead.appendChild(h);
    var first = String((H.intro || [])[0] || "").match(/^.+?[.!?](?=\s|$)/);
    if (first) lead.appendChild(el("p", "cv2-drf-text", first[0]));
    var go = el("a", "cv2-drf-go", "Explore Dispute Resolution");
    go.href = areaUrl(H.slug);
    go.appendChild(icon("fa-solid fa-arrow-right"));
    lead.appendChild(go);
    box.appendChild(lead);

    var side = el("div", "cv2-drf-side");
    var ul = el("ul", "cv2-drf-list");
    D.drList.forEach(function (r, i) {
      var li = el("li");
      if (i >= SHOW) li.className = "is-extra";
      var t;
      if (r.pending) {
        t = el("span", "cv2-drf-tile is-pending");
        t.appendChild(el("span", "cv2-drf-name", r.label));
        t.appendChild(el("span", "cv2-drf-soon", "Coming soon"));
      } else {
        t = el("a", "cv2-drf-tile");
        // t.href = r.disputes ? disputesUrl(r.disputes) : areaUrl(r.area);
        t.href = r.disputes ? disputesPageUrl(r.disputes) : areaUrl(r.area);
        t.appendChild(el("span", "cv2-drf-name", r.label));
        t.appendChild(icon("fa-solid fa-arrow-right cv2-drf-arrow"));
      }
      li.appendChild(t);
      ul.appendChild(li);
    });
    side.appendChild(ul);
    if (D.drList.length > SHOW) {
      var more = el("button", "cv2-drf-more");
      more.type = "button";
      more.setAttribute("aria-expanded", "false");
      var label = function (open) { more.textContent = open ? "Show fewer" : "Show all " + D.drList.length + " areas "; if (!open) more.appendChild(icon("fa-solid fa-chevron-down")); };
      label(false);
      more.addEventListener("click", function () {
        var open = !box.classList.contains("is-open");
        box.classList.toggle("is-open", open);
        more.setAttribute("aria-expanded", String(open));
        label(open);
      });
      side.appendChild(more);
    }
    box.appendChild(side);
    return box;
  }

  /* ---------- Practice areas index: tiles that open a preview panel in place
     (as Layout 1, capabilities.html); the panel links on to the full page ---------- */
  var PREVIEW_ROWS = 6, PREVIEW_TEAM = 6;
  var paGrid = document.getElementById("paGridV2");
  if (paGrid) {
    // WordPress prints a plain list of the practice areas here for search engines; the tiles replace it
    paGrid.textContent = "";
    var pTiles = [], openAt = -1;
    var panel = el("section", "pa-panel");
    panel.id = "paPanel";
    panel.setAttribute("role", "region");
    panel.hidden = true;

    // Layout 5 (capabilities-tiles.html, data-dr-split): Dispute Resolution gets its own container above the tiles
    var drSplit = paGrid.hasAttribute("data-dr-split");
    var TILES = drSplit ? PRACTICES.filter(function (p) { return p.kind !== "hub"; }) : PRACTICES;
    if (drSplit) {
      var HUB = PRACTICES.filter(function (p) { return p.kind === "hub"; })[0];
      if (HUB) paGrid.before(show(drFeature(HUB)));
    }

    // Layout 3 (capabilities-v2.html): no preview panel, a tile opens its page straight away
    var direct = !drSplit;

    TILES.forEach(function (x, i) {
      var wrap = el("div", "pa-tile-wrap reveal");
      wrap.setAttribute("role", "listitem");
      wrap.style.setProperty("--delay", (i % 4) * 0.06 + "s");
      if (direct) {
        var link = el("a", "pa-tile cv2-tile cv2-tile--link");
        link.href = areaUrl(x.slug);
        link.appendChild(el("span", "cv2-tile-name", x.title));
        if (x.kind === "hub") link.appendChild(el("span", "cv2-tile-tag", D.drList.length + " areas of dispute"));
        link.appendChild(icon("fa-solid fa-arrow-right pa-tile-chev"));
        wrap.appendChild(link);
        paGrid.appendChild(show(wrap));
        return;
      }
      var btn = el("button", "pa-tile cv2-tile");
      btn.type = "button";
      btn.id = "tile-" + x.slug;
      btn.setAttribute("aria-expanded", "false");
      btn.setAttribute("aria-controls", "paPanel");
      btn.appendChild(el("span", "cv2-tile-name", x.title));
      var tag = x.kind === "hub" ? D.drList.length + " areas of dispute" : x.disputes ? "Advisory & disputes" : "";
      if (tag) btn.appendChild(el("span", "cv2-tile-tag", tag));
      btn.appendChild(icon("fa-solid fa-chevron-down pa-tile-chev"));
      btn.addEventListener("click", function () { toggleP(i, true); });
      wrap.appendChild(btn);
      paGrid.appendChild(show(wrap));
      pTiles.push({ wrap: wrap, btn: btn, x: x });
    });

    if (direct) {
      // old links like capabilities-v2.html#banking-and-finance now go to the page itself
      var hashed = AREA[location.hash.slice(1)];
      if (hashed) location.replace(areaUrl(hashed.slug));
    }
    var colsOf = function () { return getComputedStyle(paGrid).gridTemplateColumns.split(" ").filter(Boolean).length || 1; };
    // the panel sits after the last tile of the clicked tile's row
    var placeP = function (i) {
      var c = colsOf();
      pTiles[Math.min(Math.ceil((i + 1) / c) * c, pTiles.length) - 1].wrap.after(panel);
    };
    var linkRow = function (text, href) {
      var li = el("li");
      var a = el("a", null, text + " ");
      a.href = href;
      a.appendChild(icon("fa-solid fa-chevron-right"));
      li.appendChild(a);
      return li;
    };

    var fillP = function (x) {
      panel.textContent = "";
      panel.setAttribute("aria-labelledby", "panelTitle");
      var card = el("div", "pa-panel-card");
      var ban = el("div", "pa-banner");
      var im = el("img", "pa-banner-img");
      // im.src = x.img ? "images/" + x.img + ".jpg" : "images/hero-palette.jpg";
      im.src = imgSrc(x.img);
      im.alt = "";
      im.setAttribute("aria-hidden", "true");
      ban.appendChild(im);
      card.appendChild(ban);
      var close = el("button", "pa-panel-close");
      close.type = "button";
      close.setAttribute("aria-label", "Close " + x.title);
      close.appendChild(icon("fa-solid fa-xmark"));
      close.addEventListener("click", function () { toggleP(openAt, true); });
      card.appendChild(close);

      var body = el("div", "pa-panel-body");
      var left = el("div", "pa-panel-overview");
      var h = el("h2", "pa-panel-title", x.title);
      h.id = "panelTitle";
      left.appendChild(h);
      x.intro.slice(0, 2).forEach(function (t) { left.appendChild(el("p", "pa-panel-text", t)); });
      var go = el("a", "btn btn--solid pa-panel-cta", "Explore " + x.title + " ");
      go.href = areaUrl(x.slug);
      go.appendChild(icon("fa-solid fa-arrow-right"));
      left.appendChild(go);
      if (x.disputes && D.disputes[x.disputes]) {
        var dl = disputesLink(D.disputes[x.disputes]);
        dl.classList.add("cv2-dlink--panel");
        left.appendChild(dl);
      }
      body.appendChild(left);

      var right = el("div", "pa-panel-side");
      var ul = el("ul", "pa-related-preview");
      var all = el("a", "pa-view-all");
      if (x.kind === "hub") {
        right.appendChild(el("h3", "pa-side-title", "Areas of Dispute"));
        D.drList.filter(function (r) { return !r.pending; }).slice(0, PREVIEW_ROWS).forEach(function (r) {
          // ul.appendChild(linkRow(r.label, r.disputes ? disputesUrl(r.disputes) : areaUrl(r.area)));
          ul.appendChild(linkRow(r.label, r.disputes ? disputesPageUrl(r.disputes) : areaUrl(r.area)));
        });
        all.textContent = "View all " + D.drList.length + " areas of dispute ";
        all.href = areaUrl(x.slug);
      } else {
        var named = x.groups.filter(function (g) { return g.title; });
        if (named.length) {
          right.appendChild(el("h3", "pa-side-title", "What We Do"));
          named.slice(0, PREVIEW_ROWS).forEach(function (g) {
            ul.appendChild(linkRow(g.title, areaUrl(x.slug) + "#rel-" + slugify(g.title)));
          });
          all.textContent = (named.length > PREVIEW_ROWS ? "View all " + named.length + " areas" : "View the full practice") + " ";
          all.href = areaUrl(x.slug);
        }
      }
      if (ul.children.length) {
        right.appendChild(ul);
        all.appendChild(icon("fa-solid fa-arrow-right"));
        right.appendChild(all);
      }
      if (x.contacts.length) {
        right.appendChild(el("h3", "pa-side-title", "Key Contacts"));
        right.appendChild(teamList(x.contacts.slice(0, PREVIEW_TEAM)));
      }
      body.appendChild(right);
      card.appendChild(body);
      panel.appendChild(card);
    };

    var toggleP = function (i, fromUser) {
      var closing = i === openAt;
      if (openAt > -1) {
        pTiles[openAt].btn.setAttribute("aria-expanded", "false");
        pTiles[openAt].btn.classList.remove("is-active");
      }
      if (closing) {
        panel.classList.remove("is-open");
        panel.hidden = true;
        openAt = -1;
        history.replaceState(null, "", location.pathname + location.search);
        if (fromUser) pTiles[i].btn.focus();
        return;
      }
      openAt = i;
      var t = pTiles[i];
      t.btn.setAttribute("aria-expanded", "true");
      t.btn.classList.add("is-active");
      fillP(t.x);
      placeP(i);
      panel.hidden = false;
      panel.classList.remove("is-open");
      void panel.offsetWidth; // restart the open animation
      panel.classList.add("is-open");
      history.replaceState(null, "", "#" + t.x.slug);
      if (fromUser) {
        var top = t.btn.getBoundingClientRect().top + window.scrollY - 110;
        var bottom = panel.getBoundingClientRect().bottom + window.scrollY;
        if (bottom > window.scrollY + window.innerHeight || top < window.scrollY) window.scrollTo({ top: top, behavior: "smooth" });
      }
    };
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && openAt > -1 && !document.querySelector(".nav-item.is-open")) toggleP(openAt, true);
    });
    var lastC = colsOf();
    window.addEventListener("resize", function () {
      var c = colsOf();
      if (c !== lastC && openAt > -1) placeP(openAt);
      lastC = c;
    });
    // open from a link like capabilities-v2.html#banking-and-finance
    var hashAt = pTiles.findIndex(function (t) { return t.x.slug === location.hash.slice(1); });
    if (hashAt > -1) toggleP(hashAt, false);
  }

  /* ---------- Sectors index: same list + live preview as Layout 1 (sectors.html) ---------- */
  var sectorList = document.getElementById("sectorListV2");
  if (sectorList) {
    // WordPress prints a plain list of the sectors here for search engines; the rows replace it
    sectorList.textContent = "";
    var preview = document.getElementById("sectorPreviewV2");
    var imgs = preview.querySelectorAll(".sp-img");
    var pIndex = preview.querySelector(".sp-index"), pTitle = preview.querySelector(".sp-title");
    var pSummary = preview.querySelector(".sp-summary"), pCta = preview.querySelector(".sp-cta");
    var rows = [], shown = -1;
    var pad = function (n) { return String(n).padStart(2, "0"); };
    // var imgOf = function (x) { return x.img ? "images/" + x.img + ".jpg" : "images/hero-palette.jpg"; };
    var imgOf = function (x) { return imgSrc(x.img); };
    // first one or two sentences of the write-up
    var summary = function (x) {
      var text = x.intro[0] || "";
      var sentences = text.match(/[^.!?]+[.!?]+(\s|$)/g) || [text];
      var out = sentences[0];
      if (out.length < 140 && sentences[1]) out += sentences[1];
      return out.trim();
    };
    var showSector = function (i) {
      if (i === shown) return;
      shown = i;
      var x = SECTORS[i];
      var cur = preview.querySelector(".sp-img.is-current");
      var nxt = cur === imgs[0] ? imgs[1] : imgs[0];
      nxt.src = imgOf(x);
      nxt.classList.add("is-current");
      cur.classList.remove("is-current");
      preview.classList.remove("is-swapping");
      void preview.offsetWidth;
      preview.classList.add("is-swapping");
      pIndex.textContent = pad(i + 1) + " / " + pad(SECTORS.length);
      pTitle.textContent = x.title;
      pSummary.textContent = summary(x);
      pCta.href = sectorUrl(x.slug);
      pCta.setAttribute("aria-label", "Explore " + x.title);
      rows.forEach(function (r, k) { r.classList.toggle("is-active", k === i); });
    };
    SECTORS.forEach(function (x, i) {
      var li = el("li", "reveal");
      li.style.setProperty("--delay", (i * 0.04) + "s");
      var a = el("a", "sector-row");
      a.href = sectorUrl(x.slug);
      var thumb = el("img", "sr-thumb");
      thumb.src = imgOf(x);
      thumb.alt = "";
      thumb.loading = "lazy";
      a.appendChild(thumb);
      a.appendChild(el("span", "sr-num", pad(i + 1)));
      var txt = el("span", "sr-text");
      txt.appendChild(el("span", "sr-name", x.title));
      // txt.appendChild(el("span", "sr-meta", x.disputes ? "Advisory & disputes" : (x.contacts.length ? x.contacts.length + (x.contacts.length === 1 ? " key contact" : " key contacts") : "")));
      // 2.41.10: the "N key contacts" line is marked so phones can leave it out (css/capabilities.css)
      txt.appendChild(el("span", "sr-meta" + (x.disputes ? "" : " sr-meta--count"), x.disputes ? "Advisory & disputes" : (x.contacts.length ? x.contacts.length + (x.contacts.length === 1 ? " key contact" : " key contacts") : "")));
      a.appendChild(txt);
      a.appendChild(icon("fa-solid fa-arrow-right sr-arrow"));
      a.addEventListener("mouseenter", function () { showSector(i); });
      a.addEventListener("focus", function () { showSector(i); });
      li.appendChild(a);
      sectorList.appendChild(show(li));
      rows.push(a);
    });
    showSector(0);
  }

  /* ---------- practice area / disputes page ---------- */
  /* ---------- Selected Matters + Insights (practice area / disputes pages, after "Our Work")
     Both are carousels (carousel() below), each with a small note saying where the content is from.
     Matters:  the "Selected matters" on the page's Key Contacts' profiles (js/profiles-data.js,
               from skrine.com), kept to the profile headings that fit this page (MATTER_AREAS);
               no deal values. Falls back to Transaction News titles, then to example text.
     Insights: js/alerts-data.js + js/publications-data.js, by practice / topic names (INSIGHT_KEYS).
     Styles:   css/capabilities-v2.css (.cv2-car, .cv2-mt, .cv2-ins). ---------- */
  var PROFILES = window.SKRINE_PROFILES || {};
  var DEALS = window.SKRINE_PRACTICE_DEALS || [];
  // var ALERTS = window.SKRINE_ALERTS || [];
  // 2.48.0: Chinese-language Legal Updates (the China Desk's) only while "Chinese Legal Updates in the main lists" is
  // Yes (window.SKRINE_ZH_IN_LISTS, inc/china-alerts.php; the mock-up shows the "No" view)
  var ALERTS = (window.SKRINE_ALERTS || []).filter(function (a) {
    return window.SKRINE_ZH_IN_LISTS === true || !/[\u3400-\u9fff]/.test((a && a.title) || "");
  });
  var PUBS = window.SKRINE_PUBLICATIONS || [];
  var FULL = window.SKRINE_ALERTS_FULL || {};
  var MONTHS_S = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
  function shortDate(iso) { var p = String(iso).split("-"); return Number(p[2]) + " " + MONTHS_S[Number(p[1]) - 1] + " " + p[0]; }
  // same rule as js/alerts.js, for the alert.html?a= links
  function alertSlug(s) {
    // (cut at 80 before: long alert titles clashed) return String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[’'.]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "").slice(0, 80).replace(/-$/, "");
    return String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[’'.]/g, "").replace(/[^a-z0-9\u3400-\u9fff]+/g, "-").replace(/^-|-$/g, "").slice(0, 140).replace(/-$/, "");
  }

  /* a carousel section: heading + arrows, a scroll-snapped track, page dots, a source note */
  function carousel(cls, title, cards, note, opts) {
    var sec = el("section", "cv2-car " + cls + " reveal");
    sec.setAttribute("aria-roledescription", "carousel");
    sec.setAttribute("aria-label", title);
    var head = el("div", "pa-related-head cv2-car-head");
    head.appendChild(el("h2", "pa-section-title", title));
    var ctr = el("div", "cv2-car-controls");
    var prev = el("button", "cv2-car-btn"); prev.type = "button"; prev.setAttribute("aria-label", "Previous"); prev.appendChild(icon("fa-solid fa-arrow-left"));
    var next = el("button", "cv2-car-btn"); next.type = "button"; next.setAttribute("aria-label", "Next"); next.appendChild(icon("fa-solid fa-arrow-right"));
    ctr.appendChild(prev);
    ctr.appendChild(next);
    head.appendChild(ctr);
    sec.appendChild(head);
    var track = el("div", "cv2-car-track");
    cards.forEach(function (c) { track.appendChild(c); });
    sec.appendChild(track);
    var foot = el("div", "cv2-car-foot");
    var dots = el("div", "cv2-car-dots");
    foot.appendChild(dots);
    // (the small "where this content is from" note was removed: no review notes on the site)
    sec.appendChild(foot);

    /* one "page" = as many cards as fit; the arrows and dots move a page at a time.
       It never ends: the cards are copied twice after the real ones, so after the last
       card the first comes round again, and once the strip is into the copies it hops
       back by one set (no visible jump) instead of running back to the start. */
    var n = cards.length, looping = false;
    function step() {
      var c = track.firstElementChild;
      return c ? c.getBoundingClientRect().width + (parseFloat(getComputedStyle(track).columnGap) || 0) : track.clientWidth;
    }
    function perPage() { return Math.max(1, Math.floor((track.clientWidth + 2) / step())); }
    function dropClones() {
      Array.prototype.slice.call(track.querySelectorAll(".is-clone")).forEach(function (c) { c.remove(); });
      looping = false;
    }
    function buildClones() {
      dropClones();
      if (n * step() <= track.clientWidth + 4) return;   // everything fits: nothing to loop
      for (var r = 0; r < 2; r++) cards.forEach(function (c) {
        var k = c.cloneNode(true);
        k.classList.add("is-clone");
        k.setAttribute("aria-hidden", "true");
        k.tabIndex = -1;
        Array.prototype.forEach.call(k.querySelectorAll("a, button"), function (x) { x.tabIndex = -1; });
        track.appendChild(k);
      });
      looping = true;
    }
    function loopW() { return n * step(); }
    function wrap() {
      if (!looping) return;
      if (track.scrollLeft >= loopW() - 2) {
        track.style.scrollSnapType = "none";
        track.scrollLeft -= loopW();
        requestAnimationFrame(function () { track.style.scrollSnapType = ""; });
      }
    }
    function cardAt() { return ((Math.round(track.scrollLeft / step()) % n) + n) % n; }
    function pages() {
      if (looping) return Math.ceil(n / perPage());
      return Math.max(1, Math.ceil((n - perPage()) / perPage()) + 1);
    }
    function current() {
      if (looping) return Math.min(pages() - 1, Math.floor(cardAt() / perPage()));
      if (track.scrollLeft + track.clientWidth > track.scrollWidth - 4) return pages() - 1;
      return Math.min(pages() - 1, Math.round(track.scrollLeft / (step() * perPage())));
    }
    // an eased glide (smoother than the browser's own smooth scroll); snapping is off while it runs
    var anim = 0;
    function glide(left, dur) {
      cancelAnimationFrame(anim);
      var from = track.scrollLeft, to = Math.max(0, Math.min(left, track.scrollWidth - track.clientWidth));
      if (Math.abs(to - from) < 2) { anim = 0; return; }
      var t0 = performance.now(), d = dur || 900;
      var ease = function (t) { return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; };
      track.style.scrollSnapType = "none";
      (function frame(now) {
        var t = Math.min(1, (now - t0) / d);
        track.scrollLeft = from + (to - from) * ease(t);
        if (t < 1) anim = requestAnimationFrame(frame);
        else { anim = 0; track.style.scrollSnapType = ""; wrap(); }
      })(t0);
    }
    function stopGlide() { cancelAnimationFrame(anim); anim = 0; track.style.scrollSnapType = ""; }
    function by(cardsToMove, dur) {
      wrap();
      // going back from the very start: hop onto the copy first
      if (looping && cardsToMove < 0 && track.scrollLeft < step() * -cardsToMove - 2) {
        track.style.scrollSnapType = "none";
        track.scrollLeft += loopW();
      }
      var base = Math.round(track.scrollLeft / step());
      if (!looping) base = Math.max(0, Math.min(base, n - 1));
      glide((base + cardsToMove) * step(), dur);
    }
    function goTo(p) { wrap(); glide(p * perPage() * step()); }
    function sync() {
      var np = pages(), c = current();
      if (dots.children.length !== np) {
        dots.textContent = "";
        for (var i = 0; i < np; i++) (function (i) {
          var b = el("button", "cv2-car-dot");
          b.type = "button";
          b.setAttribute("aria-label", "Go to page " + (i + 1));
          b.addEventListener("click", function () { goTo(i); });
          dots.appendChild(b);
        })(i);
      }
      Array.prototype.forEach.call(dots.children, function (b, i) { b.classList.toggle("is-current", i === c); });
      var atStart = track.scrollLeft < 4, atEnd = track.scrollLeft + track.clientWidth > track.scrollWidth - 4;
      prev.disabled = !looping && atStart;
      next.disabled = !looping && atEnd;
      sec.classList.toggle("is-static", !looping && atStart && atEnd);
    }
    prev.addEventListener("click", function () { by(-perPage()); });
    next.addEventListener("click", function () { by(perPage()); });
    var raf = 0;
    track.addEventListener("scroll", function () {
      cancelAnimationFrame(raf);
      raf = requestAnimationFrame(function () { if (!anim) wrap(); sync(); });
    }, { passive: true });
    var lastW = 0;
    window.addEventListener("resize", function () {
      if (track.clientWidth === lastW) return;
      lastW = track.clientWidth;
      buildClones();
      sync();
    });
    requestAnimationFrame(function () { lastW = track.clientWidth; buildClones(); sync(); });

    /* autoplay (opts.autoplay = ms between moves): one card at a time, round and round;
       pauses on hover, keyboard focus, touch, while off screen or the tab is hidden,
       and never runs for people who ask for reduced motion */
    var every = opts && opts.autoplay;
    var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (every && !reduce) {
      var hold = { hover: false, focus: false, touch: false, away: true }, timer = 0, touchTimer = 0;
      // var held = function () { return hold.hover || hold.focus || hold.touch || hold.away || document.hidden; };
      // (Dec 2026) also held while a matter card is open (readMore)
      var held = function () { return hold.hover || hold.focus || hold.touch || hold.away || document.hidden || sec.classList.contains("has-open-card"); };
      var tick = function () {
        if (held() || !looping) return;
        by(1, 800);
      };
      var restart = function () { clearInterval(timer); timer = setInterval(tick, every); };
      sec.addEventListener("mouseenter", function () { hold.hover = true; sec.classList.add("is-paused"); });
      sec.addEventListener("mouseleave", function () { hold.hover = false; sec.classList.remove("is-paused"); restart(); });
      sec.addEventListener("focusin", function () { hold.focus = true; });
      sec.addEventListener("focusout", function () { hold.focus = false; restart(); });
      // a swipe or wheel takes over; autoplay comes back a few seconds later
      ["touchstart", "wheel", "pointerdown"].forEach(function (ev) {
        track.addEventListener(ev, function () {
          stopGlide();
          hold.touch = true;
          clearTimeout(touchTimer);
          touchTimer = setTimeout(function () { hold.touch = false; restart(); }, 6000);
        }, { passive: true });
      });
      if ("IntersectionObserver" in window) {
        new IntersectionObserver(function (en) { hold.away = !en[0].isIntersecting; if (!hold.away) restart(); }, { threshold: 0.4 }).observe(track);
      } else hold.away = false;
      prev.addEventListener("click", restart);
      next.addEventListener("click", restart);
      restart();
    }
    return show(sec);
  }

  /* ---------- Selected Matters ---------- */
  // which profile "Selected matters" headings belong on each page (matched against the heading)
  var MATTER_AREAS = {
    "arbitration-and-alternative-dispute-resolution": /arbitrat|adjudicat|mediat/i,
    "banking-and-finance": /banking|finance/i,
    "competition-and-antitrust": /competition/i,
    "constitutional-and-administrative-law": /public law|administrative|constitution/i,
    "construction-engineering-projects-and-infrastructure": /construction|projects|infrastructure|government contracts/i,
    "corporate-and-commercial": /corporate (advisory|and commercial$)|company law|corporate restructuring/i,
    "employment": /employ|workplace|occupational|immigration/i,
    "environmental-social-and-governance-esg": /environment/i,
    "family-law": /family|probate/i,
    "fraud-and-asset-recovery": /fraud|asset recovery/i,
    "insurance-and-reinsurance": /insurance/i,
    "intellectual-property": /\bip\b|intellectual|brand|trade ?mark|patent/i,
    "international-trade": /trade remed|anti-dumping|customs/i,
    "investigations": /investigat|bribery|corruption/i,
    "mergers-and-acquisitions": /merger|acquisitions(?! and disposal)/i,
    "oil-gas-and-energy": /energy|oil/i,
    "privacy-and-data-protection": /privacy|data/i,
    "professional-liability-and-indemnity": /negligence|professional/i,
    "real-estate": /real estate|land|strata|tenancy|rates/i,
    "regulatory-compliance-and-white-collar-defence": /white collar|bribery|corruption|money laundering|sanction|regulatory (enforcement|defence)/i,
    "restructuring-and-insolvency": /restructur|insolven/i,
    "tax-and-revenue": /\btax/i,
    "technology-media-and-telecommunications-tmt": /technology|telecom|media|entertainment/i
  };
  var CONTENTIOUS = /litigation|disput|arbitrat|adjudicat|cases|enforcement|defence|negligence/i;
  // a pattern typed in WordPress; one that doesn't work matches nothing instead of breaking the page
  function safeRe(src) { try { return new RegExp(src, "i"); } catch (e) { return /$^/; } }
  // WordPress: matters typed for a practice area (strings, or { title, text }), and the ones to hide
  function ownMatters(x) {
    return (x.matters || []).map(function (m) {
      return typeof m === "string" ? { text: m, area: x.title } : { text: m.text, area: x.title, title: m.title || "" };
    });
  }
  var norm = function (s) { return String(s || "").toLowerCase().replace(/[^a-z0-9]+/g, " ").trim(); };
  function notHidden(x) {
    var hide = (x && x.mattersHide || []).map(norm).filter(Boolean);
    return function (m) {
      var t = norm(m.title), s = norm(m.text);
      return !hide.some(function (h) { return h === t || s.indexOf(h) === 0; });
    };
  }
  // some profile text still carries HTML entities (e.g. "&pound;")
  var decoder = document.createElement("textarea");
  function decode(s) { if (String(s).indexOf("&") < 0) return s; decoder.innerHTML = s; return decoder.value; }
  var PROFILE_LIST = Object.keys(PROFILES).map(function (k) { return PROFILES[k]; });
  // the page's matters, from the "Selected matters" headings on lawyer profiles that fit this page
  function mattersFor(page, isDisputes, parentSlug) {
    // var re = MATTER_AREAS[page.slug] || MATTER_AREAS[parentSlug];
    // WordPress: the practice area's own "profile headings to match" (empty = none)
    var re = typeof page.matterMatch === "string"
      ? (page.matterMatch ? safeRe(page.matterMatch) : null)
      : MATTER_AREAS[page.slug] || MATTER_AREAS[parentSlug];
    var anyKind = page.kind === "disputes-only" || page.slug === "arbitration-and-alternative-dispute-resolution";
    function fits(area) {
      if (!re) return isDisputes && CONTENTIOUS.test(area);
      if (!re.test(area)) return false;
      if (isDisputes) return CONTENTIOUS.test(area);     // a disputes page: the contentious headings
      return anyKind || !CONTENTIOUS.test(area);          // an advisory page: the non-contentious ones
    }
    var out = [], seen = {};
    function take(p) {
      if (!p) return;
      (p.experience || []).forEach(function (e) {
        if (!fits(e.area)) return;
        e.matters.forEach(function (m) {
          var key = m.slice(0, 80);
          if (seen[key]) return;
          seen[key] = 1;
          out.push({ text: decode(m), area: decode(e.area), who: p.name, slug: p.slug });
        });
      });
    }
    // every lawyer's profile, not the page's contacts first
    PROFILE_LIST.forEach(take);
    // mix the sources so one profile's matters do not fill the carousel
    var byWho = {};
    out.forEach(function (m) { (byWho[m.who] = byWho[m.who] || []).push(m); });
    var mixed = [], lists = Object.keys(byWho).map(function (k) { return byWho[k]; });
    for (var i = 0; mixed.length < out.length; i++) lists.forEach(function (l) { if (l[i]) mixed.push(l[i]); });
    return mixed.slice(0, 12);
  }
  var EXAMPLE_MATTERS = [
    "Advised a regional client on a cross-border matter in this practice area, from structuring through to completion.",
    "Acted for a listed company on a significant transaction, including regulatory approvals and documentation.",
    "Represented a multinational group in proceedings arising from this practice area, at first instance and on appeal.",
    "Advised a financial institution on its obligations and risk under new legislation affecting this practice area."
  ];

  // a short title for a matter, from what it is about (first rule that matches)
  var MATTER_TITLES = [
    [/syndicated/i, "Syndicated Loan Facility"],
    [/sukuk/i, "Sukuk Issuance"],
    [/\bbonds?\b|medium term notes|notes programme/i, "Bond Issuance"],
    [/initial public offering|\bIPO\b|listing on the main market/i, "IPO and Listing"],
    [/refinanc/i, "Refinancing"],
    [/islamic (bank|financ)|shariah|syariah|murabahah|ijarah|tawarruq|musharakah/i, "Islamic Financing"],
    [/revolving credit|borrowing base/i, "Revolving Credit Facility"],
    [/term loan/i, "Term Loan Facility"],
    [/rights issue|placement of|new ordinary shares/i, "Equity Fundraising"],
    [/private equity/i, "Private Equity Investment"],
    [/joint venture/i, "Joint Venture"],
    [/share subscription|subscription (of|for) (new )?shares/i, "Share Subscription"],
    [/take-?over|general offer/i, "Takeover Offer"],
    [/merger/i, "Merger"],
    [/land acquisition|acquisitions? of (approximately )?[\d,]+ acres|compulsory acquisition/i, "Land Acquisition"],
    [/acquisition of (a |an )?[\d.]+\s?(%|percent|per cent)|stake in/i, "Stake Acquisition"],
    [/acquisition|acquire/i, "Acquisition"],
    [/disposal|divest/i, "Disposal"],
    [/anti-dumping|countervailing|safeguard/i, "Trade Remedies Investigation"],
    [/judicial review/i, "Judicial Review"],
    [/adjudicat|cipaa/i, "Construction Adjudication"],
    [/uncitral|\bicc\b|\bsiac\b|\baiac\b|international arbitration/i, "International Arbitration"],
    [/arbitrat/i, "Arbitration"],
    [/restraining order|scheme of arrangement|debt restructur/i, "Debt Restructuring"],
    [/restructur/i, "Restructuring"],
    [/winding[- ]up|liquidat|insolven|receiver/i, "Insolvency Proceedings"],
    [/trade ?mark|passing off/i, "Trademark Dispute"],
    [/copyright/i, "Copyright Infringement"],
    [/industrial design/i, "Industrial Design"],
    [/patent/i, "Patent Matter"],
    [/franchis/i, "Franchising"],
    [/licen[cs]e agreement|licensing/i, "Licensing Arrangement"],
    [/personal data|data protection|privacy/i, "Data Protection"],
    [/telecommunication|spectrum|communications and multimedia/i, "Telecoms Regulation"],
    [/competition|cartel|mycc/i, "Competition Law"],
    [/trade union|collective agreement/i, "Industrial Relations"],
    [/dismiss|employ|industrial court/i, "Employment Matter"],
    [/negligen/i, "Negligence Claim"],
    [/defamat|libel/i, "Defamation"],
    [/fraud|misappropriat|asset recovery|tracing/i, "Fraud and Asset Recovery"],
    [/corrupt|bribe|macc/i, "Anti-Corruption"],
    [/insur|takaful/i, "Insurance and Takaful"],
    [/\btax|stamp duty/i, "Tax Matter"],
    [/tenan|lease/i, "Lease and Tenancy"],
    [/strata|management corporation/i, "Strata Management"],
    [/solar|renewable|power plant|hydro/i, "Renewable Energy Project"],
    [/\boil\b|\bgas\b|petroleum|energy/i, "Oil, Gas and Energy"],
    [/construction|contractor|infrastructure|highway|railway/i, "Construction Project"],
    [/financ|loan|facilit(y|ies)|lender/i, "Financing"],
    [/development of|developer/i, "Property Development"],
    [/environment/i, "Environmental Matter"],
    [/aircraft|aviation|air carrier|airline/i, "Aviation"],
    [/\bipp\b|\d\s?mw\b|power station/i, "Power Project"],
    [/concession/i, "Concession"],
    [/due diligence/i, "Due Diligence"],
    [/hotel|hospitality|resort/i, "Hospitality"],
    [/shareholder/i, "Shareholder Dispute"],
    [/acquitt|charge[ds]? (under|on|for)|prosecut/i, "Regulatory Defence"],
    [/investigat|inquiry/i, "Investigation"],
    [/sale of|purchase price/i, "Sale and Purchase"],
    [/investment/i, "Investment"],
    [/breach of contract/i, "Contract Dispute"],
    [/agreement/i, "Commercial Agreements"],
    [/setting aside|enforcement proceedings|enforce/i, "Enforcement Proceedings"],
    [/debt recovery|recover/i, "Debt Recovery"],
    [/regulat|licen[cs]/i, "Regulatory Advice"],
    [/court|appeal|suit|proceedings|dispute|claim/i, "Litigation"]
  ];
  // rules for matters under a given profile heading, tried before the general ones,
  // so (say) an employment matter on a takeover reads as employment work
  var AREA_TITLES = [
    [/(banking|finance).*(litigation|disput)/i, [
      [/guarant/i, "Guarantee Claim"],
      [/winding[- ]up|insolven|liquidat|receiver|restraining order/i, "Insolvency Proceedings"],
      [/islamic|syariah|shariah|\bbba\b|bai bithaman/i, "Islamic Finance Dispute"],
      [/foreclos|auction|charge|security|debenture/i, "Enforcement of Security"],
      [/fraud|forg|misappropriat/i, "Banking Fraud Claim"],
      [/recover|default|repay|outstanding/i, "Debt Recovery Action"],
      [/./, "Banking Litigation"]
    ]],
    [/employ|workplace|industrial relations|occupational|immigration/i, [
      [/retrench|redundan|voluntary separation|\bvss\b|mutual separation/i, "Retrenchment Exercise"],
      [/trade union|collective agreement|union/i, "Industrial Relations"],
      [/harass/i, "Workplace Harassment"],
      [/misconduct|domestic inquiry|investigat/i, "Workplace Investigation"],
      [/dismiss|termination|industrial court/i, "Dismissal Claim"],
      [/work pass|work permit|expatriate|immigration|foreign worker/i, "Work Passes"],
      [/bonus|remuneration|salary|wage|benefit|pension|retirement/i, "Pay and Benefits"],
      [/non-?compet|restraint|restrictive covenant|confidential/i, "Restrictive Covenants"],
      [/handbook|polic(y|ies)|contracts? of employment|employment contract/i, "Employment Policies"],
      [/acquisition|merger|takeover|transfer of (business|employees)|due diligence|listing|bond/i, "Employment Aspects of a Transaction"],
      [/./, "Employment Advisory"]
    ]],
    [/\bip\b|intellectual|trade ?mark|patent|brand|copyright|franchis/i, [
      [/trade ?mark|passing off/i, "Trademark Protection"],
      [/patent/i, "Patent Matter"],
      [/copyright/i, "Copyright"],
      [/franchis/i, "Franchising"],
      [/licen[cs]/i, "IP Licensing"],
      [/counterfeit|raid|trade description/i, "Anti-Counterfeiting"],
      [/./, "Intellectual Property"]
    ]],
    [/real estate|land|strata|tenan|rates|valuation/i, [
      [/data cent/i, "Data Centre Acquisitions"],
      [/\breit\b|\bmall\b/i, "REIT Acquisition"],
      [/joint venture/i, "Joint Venture"],
      [/redevelop/i, "Redevelopment"],
      [/manufacturing facility|factory/i, "Manufacturing Facility"],
      [/entry and expansion|industrial sector/i, "Industrial Expansion"],
      [/disposal of .*land/i, "Land Disposal"],
      [/rates|assessment|valuation/i, "Rates and Valuation"],
      [/strata|management corporation/i, "Strata Management"],
      [/tenan|lease/i, "Lease and Tenancy"],
      [/acquisition of .*land|land acquisition|acres/i, "Land Acquisition"],
      [/joint venture|development/i, "Property Development"],
      [/sale|purchase|dispos|acquisition/i, "Property Transaction"],
      [/./, "Real Estate Advisory"]
    ]]
  ];
  function matterTitle(text, area, fallback) {
    // a reported case ("A v B [2015] 1 LNS 1140"): "Reported Case, 2015"
    var c = String(text).match(/\s(?:v|lwn)\.?\s.+?\[(\d{4})\]/i);
    if (c) return "Reported Case, " + c[1];
    var i, set = AREA_TITLES.filter(function (a) { return a[0].test(area || ""); })[0];
    if (set) for (i = 0; i < set[1].length; i++) if (set[1][i][0].test(text)) return set[1][i][1];
    for (i = 0; i < MATTER_TITLES.length; i++) if (MATTER_TITLES[i][0].test(text)) return MATTER_TITLES[i][1];
    return fallback || "Advisory Mandate";
  }
  // order the cards so the same title does not show twice in a row where it can be avoided
  // matters with a typed title first, in their order; the rest spread out by title
  function keepOwn(list) {
    var own = list.filter(function (m) { return m.own; });
    return own.concat(spreadTitles(list.filter(function (m) { return !m.own; })));
  }
  function spreadTitles(list) {
    var groups = {}, order = [];
    list.forEach(function (m) { if (!groups[m.title]) { groups[m.title] = []; order.push(m.title); } groups[m.title].push(m); });
    var out = [], last = null;
    while (out.length < list.length) {
      // the largest group that is not the last one used
      var pick = order.filter(function (t) { return groups[t].length && t !== last; })
        .sort(function (a, b) { return groups[b].length - groups[a].length; })[0]
        || order.filter(function (t) { return groups[t].length; })[0];
      out.push(groups[pick].shift());
      last = pick;
    }
    return out;
  }

  /* other: the page's disputes side. Its matters (write-up, else lawyer profiles; no stand-in
     content) join the same carousel, alternating with the page's own, as red cards (.cv2-mt--disputes). */
  function addMatters(root, page, isDisputes, parentSlug, other) {
    // (2.32.0: the old way, switched off)
    // var list, note;
    // var theirs = [];
    // if (other) {
      // // theirs = other.matters && other.matters.length
      // //   ? other.matters.map(function (t) { return { text: t, area: other.title } ; })
      // //   : mattersFor(other, true, page.slug);
      // // (WordPress: "mattersAuto" adds the matching ones from lawyer profiles after the typed ones)
      // theirs = other.matters && other.matters.length
        // ? (other.mattersAuto ? ownMatters(other).concat(mattersFor(other, true, page.slug)) : ownMatters(other))
        // : mattersFor(other, true, page.slug);
      // theirs.forEach(function (m) { m.disputes = true; });
    // }
    // if (page.matters && page.matters.length) {
      // // the write-up's own "Selected Experience" (data: "matters" in js/practice-data-v2.js) comes first
      // // list = page.matters.map(function (t) { return { text: t, area: page.title }; });
      // list = page.mattersAuto ? ownMatters(page).concat(mattersFor(page, isDisputes, parentSlug)) : ownMatters(page);
      // note = "Matters from the practice area write-up; card titles generated. Shown for design review.";
    // } else {
      // list = mattersFor(page, isDisputes, parentSlug);
      // note = "Matters from lawyer profiles on skrine.com; card titles generated. Shown for design review.";
    // }
    // if (!list.length) {
      // // the Transaction News titles for this area (no values), else example text
      // var key = { "corporate-and-commercial": "corporate", "mergers-and-acquisitions": "corporate", "real-estate": "real-estate", "construction-engineering-projects-and-infrastructure": "construction-and-engineering", "employment": "employment", "banking-and-finance": "banking-and-finance" }[page.slug];
      // list = key ? DEALS.filter(function (d) { return d.areas.indexOf(key) > -1; }).slice(0, 8).map(function (d) { return { text: d.title, area: "Transaction News", href: d.url }; }) : [];
      // note = "Matters from Transaction News on skrine.com; card titles generated. Shown for design review.";
    // }
    // if (!list.length && !theirs.length) {
      // list = EXAMPLE_MATTERS.map(function (t) { return { text: t, area: page.title }; });
      // note = "Example content for design review only.";
    // }
    // // list.forEach(function (m) { m.title = matterTitle(m.text, m.area); });
    // // list = spreadTitles(list);
    // // WordPress: a card title typed for a matter is kept, typed matters keep their order, and hidden ones are left out
    // list.forEach(function (m) { m.own = !!m.title; m.title = m.title || matterTitle(m.text, m.area); });
    // list = keepOwn(list).filter(notHidden(page));
    // if (theirs.length) {
      // // theirs.forEach(function (m) { m.title = matterTitle(m.text, m.area, "Dispute"); });
      // // theirs = spreadTitles(theirs);
      // theirs.forEach(function (m) { m.own = !!m.title; m.title = m.title || matterTitle(m.text, m.area, "Dispute"); });
      // theirs = keepOwn(theirs).filter(notHidden(other));
      // // advisory and disputes in turn, up to 16 cards
      // var both = [];
      // for (var k = 0; k < Math.max(list.length, theirs.length); k++) {
        // if (list[k]) both.push(list[k]);
        // if (theirs[k]) both.push(theirs[k]);
      // }
      // list = both.slice(0, 16);
      // note = (list.some(function (m) { return !m.disputes; }) ? (note || "") + " " : "") + "Disputes matters in red.";
    // }
    // (2.32.0) only the matters typed for the page (Selected Matters), in the order typed, with the typed
    // matters of its disputes side in turn as red cards: never the lawyer profiles, Transaction News or
    // example text. Nothing typed: no Selected Matters section. (The old way is kept above, switched off.)
    var list = ownMatters(page), note = null;
    var theirs = other ? ownMatters(other) : [];
    if (!list.length && !theirs.length) return;
    list.forEach(function (m) { m.title = m.title || matterTitle(m.text, m.area); });
    theirs.forEach(function (m) { m.disputes = true; m.title = m.title || matterTitle(m.text, m.area, "Dispute"); });
    if (theirs.length) {
      // advisory and disputes in turn, every one of them
      var both = [];
      for (var k = 0; k < Math.max(list.length, theirs.length); k++) {
        if (list[k]) both.push(list[k]);
        if (theirs[k]) both.push(theirs[k]);
      }
      list = both;
    }
    var cards = list.map(function (m, i) {
      var card = el("article", "cv2-mt" + (m.disputes ? " cv2-mt--disputes" : ""));
      var top = el("div", "cv2-mt-top");
      top.appendChild(el("span", "cv2-mt-no", String(i + 1).padStart(2, "0")));
      top.appendChild(el("h3", "cv2-mt-title", m.title));
      card.appendChild(top);
      card.appendChild(el("p", "cv2-mt-text", m.text));
      if (m.disputes) card.appendChild(el("span", "cv2-mt-tag", "Disputes"));
      if (m.href) {
        var src = el("a", "cv2-mt-by cv2-mt-by--plain", "Read on skrine.com ");
        src.href = m.href;
        src.target = "_blank";
        src.rel = "noopener";
        src.appendChild(icon("fa-solid fa-arrow-right"));
        card.appendChild(src);
      }
      return card;
    });
    // root.appendChild(carousel("cv2-matters", "Selected Matters", cards, note, { autoplay: 2500 }));
    var mSec = carousel("cv2-matters", "Selected Matters", cards, note, { autoplay: 2500 });
    root.appendChild(mSec);
    readMore(mSec);
  }

  /* (Dec 2026) a long matter: "Read more" under its cut-off text opens the card downwards to the full
     text (the other cards keep their size). Hovering another card, leaving the carousel, or a tap
     anywhere else closes it again. Works on the carousel's copies too (one listener on the strip). */
  function readMore(sec) {
    var track = sec.querySelector(".cv2-car-track");
    if (!track) return;
    var open = null;
    function mark() {
      Array.prototype.forEach.call(track.querySelectorAll(".cv2-mt"), function (c) {
        var p = c.querySelector(".cv2-mt-text");
        if (!p || c.classList.contains("is-open")) return;
        var long = p.scrollHeight > p.clientHeight + 2;
        c.classList.toggle("has-more", long);
        if (long && !c.querySelector(".cv2-mt-more")) {
          var b = el("button", "cv2-mt-more", "Read more");
          b.type = "button";
          b.setAttribute("aria-expanded", "false");
          b.appendChild(icon("fa-solid fa-chevron-down"));
          p.insertAdjacentElement("afterend", b);
        }
      });
    }
    function lock() {
      Array.prototype.forEach.call(track.querySelectorAll(".cv2-mt"), function (c) { c.style.height = c.offsetHeight + "px"; });
      track.classList.add("has-open");
    }
    function unlock() {
      track.classList.remove("has-open");
      Array.prototype.forEach.call(track.querySelectorAll(".cv2-mt"), function (c) { c.style.height = ""; });
    }
    function setLabel(c, isOpen) {
      var b = c.querySelector(".cv2-mt-more");
      if (!b) return;
      b.firstChild.nodeValue = isOpen ? "Show less" : "Read more";
      b.setAttribute("aria-expanded", isOpen ? "true" : "false");
    }
    function close(now) {
      var c = open;
      if (!c) return;
      open = null;
      sec.classList.remove("has-open-card");
      setLabel(c, false);
      var shut = function () {
        c.classList.remove("is-open");
        if (!open) unlock();
      };
      if (now) { shut(); return; }
      c.style.height = c.offsetHeight + "px";
      void c.offsetHeight;
      c.style.height = (c._h || 0) + "px";
      setTimeout(shut, 380);
    }
    function openCard(c) {
      if (open === c) return;
      if (open) close(true);
      if (!track.classList.contains("has-open")) lock();
      c._h = parseFloat(c.style.height) || c.offsetHeight;
      c.classList.add("is-open");
      c.style.height = "auto";
      var full = c.offsetHeight;
      c.style.height = c._h + "px";
      void c.offsetHeight;
      c.style.height = full + "px";
      open = c;
      sec.classList.add("has-open-card");
      setLabel(c, true);
    }
    track.addEventListener("click", function (e) {
      var b = e.target.closest(".cv2-mt-more");
      if (!b) return;
      e.preventDefault();
      var c = b.closest(".cv2-mt");
      if (open === c) close(); else openCard(c);
    });
    // another card under the pointer, or the pointer leaves the carousel: back to size
    track.addEventListener("mouseover", function (e) {
      var c = e.target.closest(".cv2-mt");
      if (open && c && c !== open) close();
    });
    sec.addEventListener("mouseleave", function () { if (open) close(); });
    // a tap or click anywhere outside the open card
    document.addEventListener("pointerdown", function (e) {
      if (open && !open.contains(e.target)) close();
    });
    // the strip moved on (arrows, dots, swipe): close, so nothing stays open out of view
    track.addEventListener("scroll", function () {
      if (open && !open.contains(document.activeElement)) {
        var r = open.getBoundingClientRect(), t = track.getBoundingClientRect();
        if (r.right < t.left + 20 || r.left > t.right - 20) close(true);
      }
    }, { passive: true });
    requestAnimationFrame(function () { requestAnimationFrame(mark); });
    setTimeout(mark, 600);
    var rw = 0;
    window.addEventListener("resize", function () {
      clearTimeout(rw);
      rw = setTimeout(function () { close(true); mark(); }, 150);
    });
  }

  /* ---------- Insights ---------- */
  // [alert practices, publication topics]
  var INSIGHT_KEYS = {
    "arbitration-and-alternative-dispute-resolution": [["Dispute Resolution", "Construction and Arbitration"], ["Litigation and Arbitration"]],
    "banking-and-finance": [["Banking and Finance", "Fintech"], []],
    "competition-and-antitrust": [["Competition Law"], []],
    "construction-engineering-projects-and-infrastructure": [["Construction and Arbitration"], []],
    "corporate-and-commercial": [["Corporate"], ["Corporate"]],
    "employment": [["Employment Law"], ["Employment"]],
    "family-law": [["Family Law"], []],
    "intellectual-property": [["Intellectual Property"], ["Intellectual Property and TMT"]],
    "international-trade": [["Trade Remedies", "Trade and Customs"], []],
    "investigations": [["Compliance and Investigations", "White Collar Crimes"], []],
    "mergers-and-acquisitions": [["Corporate"], ["Corporate"]],
    "oil-gas-and-energy": [["Energy"], []],
    "real-estate": [["Real Estate"], []],
    "regulatory-compliance-and-white-collar-defence": [["White Collar Crimes", "Compliance and Investigations"], []],
    "restructuring-and-insolvency": [["Restructuring and Insolvency"], []],
    "tax-and-revenue": [["Tax"], []],
    "technology-media-and-telecommunications-tmt": [["Technology, Media and Telecommunications"], ["Intellectual Property and TMT"]],
    // disputes pages
    "banking-and-finance-disputes": [["Banking and Finance Litigation"], ["Litigation and Arbitration"]],
    "construction-engineering-projects-and-infrastructure-disputes": [["Construction and Arbitration"], ["Litigation and Arbitration"]],
    "_disputes": [["Dispute Resolution", "Banking and Finance Litigation", "Construction and Arbitration"], ["Litigation and Arbitration"]]
  };
  var INSIGHTS_MAX = 10;

  // otherSlug: the page's disputes side; its own keys (not the general disputes ones) are added
  /* WordPress: each practice area (and its disputes side) carries its own
       insightKeys:  [ alert practice labels, publication topics ] it is classified by
       insightsAdd:  titles of alerts / publications to add (wrongly classified ones)
       insightsHide: titles to leave out
     Without them (the static site) the INSIGHT_KEYS above are used. */
  function addInsights(root, slug, isDisputes, otherSlug) {
    var page = AREA[slug] || D.disputes[slug] || {};
    var other = (otherSlug && D.disputes[otherSlug]) || null;
    var keysOf = function (x, s) { return x && Array.isArray(x.insightKeys) ? x.insightKeys : INSIGHT_KEYS[s]; };
    // var keys = INSIGHT_KEYS[slug] || (isDisputes ? INSIGHT_KEYS._disputes : null);
    // var extra = otherSlug && INSIGHT_KEYS[otherSlug];
    var keys = keysOf(page, slug);
    if (keys && !keys[0].length && !keys[1].length) keys = null;
    // keys = keys || (isDisputes ? INSIGHT_KEYS._disputes : null);
    // (2.41.19) no general "any dispute" list for a disputes page without its own: it showed every Dispute Resolution /
    // litigation item on every disputes page (e.g. IP Disputes listing banking cases)
    var extra = otherSlug && keysOf(other, otherSlug);
    if (extra) {
      var mix = function (a, b) { return a.concat(b.filter(function (x) { return a.indexOf(x) < 0; })); };
      keys = keys ? [mix(keys[0], extra[0]), mix(keys[1], extra[1])] : extra;
    }
    var key = function (t) { return String(t || "").toLowerCase().replace(/[^a-z0-9一-鿿]+/g, " ").trim(); };
    var add = [].concat(page.insightsAdd || [], (other && other.insightsAdd) || []).map(key);
    var hide = [].concat(page.insightsHide || [], (other && other.insightsHide) || []).map(key);
    // if (!keys) return;
    // if (!keys && !add.length) return;
    // an alert that belongs to this page: chosen on the alert (WordPress, a.areas: "area:<slug>" /
    // "disputes:<slug>"), or its practice label points here (js/alert-practice-links.js)
    var MAP = window.SKRINE_ALERT_PRACTICE || {};
    var mine = [slug].concat(otherSlug ? [otherSlug] : []);
    // (2.34.7) a page that replaced others (e.g. Corporate / M&A for Mergers & Acquisitions) also lists what
    // was tagged with them (D.moved: "area:old" → "area:new")
    Object.keys(D.moved || {}).forEach(function (k) {
      var to = String(D.moved[k]).replace(/^(area|disputes):/, "");
      if (mine.indexOf(to) > -1) mine.push(k.replace(/^(area|disputes):/, ""));
    });
    var linked = function (a) {
      if (a.areas) return mine.some(function (s) { return a.areas.indexOf("area:" + s) > -1 || a.areas.indexOf("disputes:" + s) > -1; });
      var m = a.practice && MAP[a.practice];
      return !!m && !m.sector && mine.indexOf(m.slug) > -1;
    };
    // (2.33.0) a Dispute Resolution topic (e.g. Civil Disputes, Commercial Disputes): no Insights picked by
    // practice label, topic or alert link (the partners asked for none on these pages), only the alerts and
    // publications chosen for it by hand ("Also show")
    // if (page.parent === "dispute-resolution" && page.parentType !== "sector" && !otherSlug) {
    //   keys = null;
    //   linked = function () { return false; };
    // }
    // (2.41.19) these pages now list the updates tagged with them (Skrine → Legal Update tags), but still nothing picked
    // by practice label or topic
    if (page.parent === "dispute-resolution" && page.parentType !== "sector" && !otherSlug) keys = null;
    // (2.41.19) once the Legal Updates carry tags (WordPress), an update is listed only where it is tagged (or added by
    // hand): never by its practice label, which named the broad practice (e.g. "Dispute Resolution")
    var TAGGED = ALERTS.some(function (a) { return Array.isArray(a.areas); });
    if (!keys && !add.length && !ALERTS.some(linked)) return;
    var items = [];
    var alertItem = function (a) {
      var s = alertSlug(a.title);
      return {
        type: a.label || "Legal Update", date: a.date, title: a.title, by: a.authors || "",
        // img: window.SkrineTopicImage ? window.SkrineTopicImage(a.topic, a.title, a.practice) : "images/hero-palette.jpg",
        // (2.38.0) the alert's own picture (featured image) first, as on the Alerts page
        img: a.image || (window.SkrineTopicImage ? window.SkrineTopicImage(a.topic, a.title, a.practice) : "images/hero-palette.jpg"),
        href: FULL[s] ? "alert.html?a=" + encodeURIComponent(s) : "alerts.html?q=" + encodeURIComponent(a.title)
      };
    };
    var pubItem = function (p) {
      return {
        type: "Publication", date: p.date, title: p.title, by: (p.authors || []).join(", "),
        // img: p.cover ? "images/publications/" + p.cover : "images/hero-palette.jpg", cover: !!p.cover,
        img: p.cover ? (/^(https?:)?\/\//.test(p.cover) ? p.cover : "images/publications/" + p.cover) : "images/hero-palette.jpg", cover: !!p.cover,
        href: p.pdf || "publications.html?q=" + encodeURIComponent(p.title), ext: !!p.pdf
      };
    };
    ALERTS.forEach(function (a) {
      // var picked = add.indexOf(key(a.title)) > -1;
      var picked = add.indexOf(key(a.title)) > -1 || linked(a);
      // if (!picked && (!keys || keys[0].indexOf(a.practice) < 0)) return;
      if (!picked && (TAGGED || !keys || keys[0].indexOf(a.practice) < 0)) return;
      items.push(alertItem(a));
    });
    PUBS.forEach(function (p) {
      var picked = add.indexOf(key(p.title)) > -1;
      if (!picked && (!keys || keys[1].indexOf(p.topic) < 0)) return;
      items.push(pubItem(p));
    });
    if (hide.length) items = items.filter(function (it) { return hide.indexOf(key(it.title)) < 0; });
    if (!items.length) return;
    items.sort(function (a, b) { return a.date < b.date ? 1 : -1; });
    items = items.slice(0, INSIGHTS_MAX);
    var cards = items.map(function (it, i) {
      var card = el("a", "cv2-ins-card");
      card.href = it.href;
      if (it.ext) { card.target = "_blank"; card.rel = "noopener"; }
      card.setAttribute("aria-label", it.title + " (" + (i + 1) + " of " + items.length + ")");
      var fig = el("span", "cv2-ins-img" + (it.cover ? " is-cover" : ""));
      var im = el("img");
      im.src = it.img;
      im.alt = "";
      im.loading = "lazy";
      im.addEventListener("error", function () { im.src = "images/hero-palette.jpg"; fig.classList.remove("is-cover"); });
      fig.appendChild(im);
      card.appendChild(fig);
      var bodyEl = el("span", "cv2-ins-body");
      // type pill + date on one line, as on the profile pages' Insights cards
      var meta = el("span", "cv2-ins-meta");
      meta.appendChild(el("span", "cv2-ins-type cv2-ins-type--" + String(it.type).toLowerCase(), it.type));
      meta.appendChild(el("span", "cv2-ins-date", shortDate(it.date)));
      bodyEl.appendChild(meta);
      bodyEl.appendChild(el("span", "cv2-ins-title", it.title));
      if (it.by) bodyEl.appendChild(el("span", "cv2-ins-by", it.by));
      var more = el("span", "cv2-ins-more", "Read more ");
      more.appendChild(icon("fa-solid fa-arrow-right"));
      bodyEl.appendChild(more);
      card.appendChild(bodyEl);
      return card;
    });
    root.appendChild(carousel("cv2-ins", "Insights", cards, "Content from Legal Updates and Publications on skrine.com, shown for design review."));
  }

  var detail = document.getElementById("paDetailV2");
  if (detail) {
    // WordPress prints the page's text here for search engines; the designed page replaces it
    detail.textContent = "";
    var q = new URLSearchParams(location.search);
    var dSlug = q.get("disputes"), aSlug = q.get("area");
    // old addresses: the Regulatory Compliance and White-Collar Defence Disputes page is now part of the one page
    var MOVED = { "white-collar-defence": "regulatory-compliance-and-white-collar-defence", "regulatory-compliance-and-white-collar-defence-disputes": "regulatory-compliance-and-white-collar-defence" };
    if (MOVED[aSlug] || MOVED[dSlug]) { location.replace(areaUrl(MOVED[aSlug] || MOVED[dSlug])); return; }
    var X = dSlug ? D.disputes[dSlug] : null;
    // a practice area's disputes page is now part of the practice area page: go there (Our Work)
    // and a sector's disputes page part of the sector page
    // (not the areas that sit only under Dispute Resolution, e.g. Civil Disputes: no advisory side, own page)
    // if (disputesHome(X)) { location.replace(disputesHome(X)); return; }
    // (switched off: Dispute Resolution now links here, to a disputes-only page)
    var A = aSlug ? AREA[aSlug] : null;
    var capCrumbs = [["Services", "capabilities-v2.html"], ["Practice Areas", "capabilities-v2.html"]];

    if (X) {
      var parent = parentOf(X);
      document.title = X.title + " | Skrine";
      var isSector = X.parentType === "sector";
      // var crumbs = isSector ? [["Services", "capabilities-v2.html"], ["Sectors", "sectors-v2.html"], [parent.title, parentUrl(X)]]
      //                       : capCrumbs.concat([[parent.title, parentUrl(X)]]);
      // a disputes-only page, reached from Dispute Resolution: the crumbs lead back there
      var crumbs = capCrumbs.concat([["Dispute Resolution", areaUrl("dispute-resolution")]]);
      // the two ways in to this page
      var ways = el("p", "cv2-ways");
      ways.appendChild(document.createTextNode("Also under "));
      // (the link to the advisory practice / sector is left off: this page is disputes only)
      // if (X.parent !== "dispute-resolution") {
      //   var p1 = el("a", null, parent.title);
      //   p1.href = parentUrl(X);
      //   ways.appendChild(p1);
      //   ways.appendChild(document.createTextNode("  ·  "));
      // }
      var p2 = el("a", null, "Dispute Resolution");
      p2.href = areaUrl("dispute-resolution");
      ways.appendChild(p2);
      heading(detail, crumbs, X.title, ways);
      addHero(detail, X, true);
      body(detail, X, [], "Overview");
      // if (workGroups(X.groups).length) detail.appendChild(groupsSection(workGroups(X.groups), "Our Work"));
      // Our Work split: Disputes wide, its Advisory side narrow (not for areas sitting only under Dispute Resolution)
      // addWork(detail, X, "Disputes", X.parent !== "dispute-resolution" ? parent : null, "Advisory", parentUrl(X));
      // disputes only: no Advisory box
      // addWork(detail, X, "Disputes", null);
      // (2.37.8) a sector's disputes page (Aviation, Maritime and Shipping): Our Work in the sector design
      // (numbered rows, as on a sector without a Disputes side); practice areas' disputes pages as before
      if (isSector) {
        var xw = workGroups(X.groups || []).filter(function (g) { return !g.title || g.items.length; });
        if (xw.length) detail.appendChild(sectorWork(xw));
      } else {
        addWork(detail, X, "Disputes", null);
      }
      addRecognition(detail, X, true);
      addMatters(detail, X, true, X.parent);
      addInsights(detail, X.slug, true);
      addFaq(detail, X);
      // other disputes areas
      var all = D.drList.filter(function (r) { return !r.pending; }).map(function (r) {
        // return { slug: r.disputes || r.area, title: r.label, url: r.disputes ? disputesUrl(r.disputes) : areaUrl(r.area) };
        return { slug: r.disputes || r.area, title: r.label, url: r.disputes ? disputesPageUrl(r.disputes) : areaUrl(r.area) };
      });
      var nav = el("nav", "pa-others reveal");
      nav.setAttribute("aria-label", "Other areas of dispute");
      nav.appendChild(el("h2", "pa-section-title", "Other Areas of Dispute"));
      var chips = el("div", "pa-other-chips");
      all.forEach(function (r) {
        if (r.slug === X.slug) return;
        var c = el("a", "pa-other-chip", r.title);
        c.href = r.url;
        chips.appendChild(c);
      });
      nav.appendChild(chips);
      detail.appendChild(show(nav));
    } else if (A && A.kind === "hub") {
      // Dispute Resolution: every area of dispute, each opening its own page
      document.title = A.title + " | Skrine";
      heading(detail, capCrumbs, A.title, el("p", "cv2-ways", D.drList.length + " areas of dispute"));
      addHero(detail, A, false);
      body(detail, A, []);
      // a lighter hub layout (css/capabilities-v2.css .cv2-hub); the overview is plain paragraphs
      // (its first sentence used to be set large as a lead; dropped after review)
      detail.classList.add("cv2-hub");
      // Areas of Dispute: an index of names beside a preview that follows the pointer / focus (laptop);
      // phones get the plain list (the preview is hidden in css)
      var sec = el("section", "cv2-dr reveal");
      var drHead = el("div", "cv2-dr-head");
      drHead.appendChild(el("h2", "pa-section-title", "Areas of Dispute"));
      drHead.appendChild(el("p", "cv2-dr-hint", "Point at an area to preview it"));
      sec.appendChild(drHead);
      var drWrap = el("div", "cv2-dr-wrap");
      var ul = el("ul", "cv2-dr-list");
      var pv = el("aside", "cv2-dr-preview");
      pv.setAttribute("aria-live", "polite");
      var pvInner = el("div", "cv2-dr-pv");
      // decoration: soft ripples in brand red and grey that turn a little with each area
      var art = el("div", "cv2-pv-art");
      art.setAttribute("aria-hidden", "true");
      art.innerHTML = '<svg viewBox="0 0 240 240" fill="none">' +
        '<circle cx="120" cy="120" r="112" stroke="currentColor" stroke-width="1"/>' +
        '<circle cx="120" cy="120" r="86" stroke="currentColor" stroke-width="1"/>' +
        '<circle cx="120" cy="120" r="60" stroke="currentColor" stroke-width="1"/>' +
        '<circle cx="120" cy="120" r="34" stroke="currentColor" stroke-width="1"/>' +
        '<circle class="cv2-pv-dot" cx="120" cy="8" r="5"/>' +
        '<circle class="cv2-pv-dot cv2-pv-dot--soft" cx="206" cy="120" r="3.5"/>' +
        '<circle class="cv2-pv-dot cv2-pv-dot--soft" cx="120" cy="180" r="3"/></svg>';
      pv.appendChild(art);
      pv.appendChild(pvInner);
      var turn = 0;
      function firstSentence(t) { var m = String(t || "").match(/^.+?[.!?](?=\s|$)/); return m ? m[0] : String(t || ""); }
      function preview(r, target, where, href) {
        pvInner.classList.remove("is-in");
        void pvInner.offsetWidth;   // restart the fade
        pvInner.textContent = "";
        pvInner.appendChild(el("p", "cv2-pv-eyebrow", where || "Dispute Resolution"));
        pvInner.appendChild(el("h3", "cv2-pv-title", r.label));
        if (!target) {
          pvInner.appendChild(el("p", "cv2-pv-text", "A page for this area is being prepared. Please contact us to discuss a matter."));
        } else {
          // areas without their own write-up borrow the opening line of the practice / sector they belong to
          var intro = (target.intro || [])[0];
          if (!intro && target.parent) { var par = parentOf(target); intro = par && (par.intro || [])[0]; }
          // if (intro) pvInner.appendChild(el("p", "cv2-pv-text", firstSentence(intro)));
          // var gs = (target.groups || []).map(function (g) { return g.title; }).filter(Boolean).slice(0, 4);
          // WordPress: the Areas of Dispute row's own preview text and "matters we handle", when written
          if (r.preview) pvInner.appendChild(el("p", "cv2-pv-text", r.preview));
          else if (intro) pvInner.appendChild(el("p", "cv2-pv-text", firstSentence(intro)));
          var gs = r.tags && r.tags.length ? r.tags.slice(0, 4) : (target.groups || []).map(function (g) { return g.title; }).filter(Boolean).slice(0, 4);
          if (gs.length) {
            pvInner.appendChild(el("p", "cv2-pv-label", "Matters we handle"));
            var tags = el("ul", "cv2-pv-tags");
            gs.forEach(function (g) { tags.appendChild(el("li", null, g)); });
            pvInner.appendChild(tags);
          }
          var go = el("a", "cv2-pv-go", "Explore " + r.label);
          go.href = href;
          go.appendChild(icon("fa-solid fa-arrow-right"));
          pvInner.appendChild(go);
        }
        pvInner.classList.add("is-in");
        turn += 40;
        art.style.setProperty("--turn", turn + "deg");
      }
      var rows = [];
      D.drList.forEach(function (r) {
        var li = el("li");
        var row, target = null, where = "", href = "";
        if (r.pending) {
          row = el("span", "cv2-dr-row is-pending");
          row.setAttribute("tabindex", "0");
          row.appendChild(el("span", "cv2-dr-name", r.label));
          row.appendChild(el("span", "cv2-dr-where", "Coming soon"));
          where = "Coming soon";
        } else {
          row = el("a", "cv2-dr-row");
          // href = row.href = r.disputes ? disputesUrl(r.disputes) : areaUrl(r.area);
          href = row.href = r.disputes ? disputesPageUrl(r.disputes) : areaUrl(r.area);
          row.appendChild(el("span", "cv2-dr-name", r.label));
          target = r.disputes ? D.disputes[r.disputes] : AREA[r.area];
          where = r.disputes && target.parent !== "dispute-resolution" ? "Part of " + parentOf(target).title : (r.area ? "Practice area" : "");
          row.appendChild(el("span", "cv2-dr-where", where));
          row.appendChild(icon("fa-solid fa-arrow-right cv2-dr-arrow"));
        }
        function pick() {
          rows.forEach(function (x) { x.classList.toggle("is-current", x === row); });
          preview(r, target, where, href);
        }
        row.addEventListener("pointerenter", pick);
        row.addEventListener("focus", pick);
        rows.push(row);
        li.appendChild(row);
        ul.appendChild(li);
        if (rows.length === 1) pick();
      });
      drWrap.appendChild(ul);
      drWrap.appendChild(pv);
      sec.appendChild(drWrap);
      detail.appendChild(show(sec));
      addRecognition(detail, A, false);
      others(detail, "Other Practice Areas", PRACTICES, A.slug, areaUrl);
    } else if (A) {
      document.title = A.title + " | Skrine";
      var note = null;
      if (A.kind === "disputes-only" && DR_LABEL[A.slug]) {
        note = el("p", "cv2-ways");
        note.appendChild(document.createTextNode("Also under "));
        var dl = el("a", null, "Dispute Resolution");
        dl.href = areaUrl("dispute-resolution");
        note.appendChild(dl);
      }
      heading(detail, capCrumbs, A.title, note);
      addHero(detail, A, false);
      // red Disputes card switched off (its work and contacts now sit in the Our Work split below)
      // body(detail, A, [A.disputes ? disputesLink(D.disputes[A.disputes]) : null]);
      // if (workGroups(A.groups).length) detail.appendChild(groupsSection(workGroups(A.groups), "Our Work"));
      // One page for advisory and disputes: overview full width; Our Work split, Advisory wide
      // (with this page's Key Contacts) and Disputes narrow (its contacts, a way to Dispute Resolution);
      // Recognition, Selected Matters and Insights cover both
      // (2.34.0: Recognition and Selected Matters now only this page's own; Insights still cover both)
      var AX = A.disputes ? D.disputes[A.disputes] : null;
      body(detail, A, [], null, !!AX);
      // addWork(detail, A, "Advisory", AX, "Disputes", areaUrl("dispute-resolution"),
      //   { ownContacts: true, goText: "Explore our Dispute Resolution practice" });
      // (2.37.11) as on sector pages (2.37.7): a practice area whose disputes page is listed under Dispute
      // Resolution opens that page; otherwise Dispute Resolution
      var ownDRp = AX && A.disputes && DR_LABEL.hasOwnProperty(A.disputes);
      addWork(detail, A, "Advisory", AX, "Disputes", ownDRp ? disputesPageUrl(A.disputes) : areaUrl("dispute-resolution"),
        { ownContacts: true, goText: ownDRp ? "Explore our " + AX.title + " practice" : "Explore our Dispute Resolution practice" });
      // addRecognition(detail, A, false, AX);
      // addMatters(detail, A, false, undefined, AX);
      // (2.34.0) this page: only its own (advisory) Recognition and Selected Matters; the disputes side's
      // show only on its own disputes page (opened from Dispute Resolution)
      addRecognition(detail, A, false);
      addMatters(detail, A, false);
      addInsights(detail, A.slug, A.kind === "disputes-only", AX ? AX.slug : null);
      addFaq(detail, A);
      others(detail, "Other Practice Areas", PRACTICES, A.slug, areaUrl);
    } else {
      detail.appendChild(el("h1", "page-title", "Practice area not found"));
      var back = el("a", "btn btn--outline", "See all practice areas");
      back.href = "capabilities-v2.html";
      detail.appendChild(back);
    }
  }

  /* ---------- sector page ---------- */
  var sdetail = document.getElementById("sectorDetailV2");
  if (sdetail) {
    // WordPress prints the sector's text here for search engines; the designed page replaces it
    sdetail.textContent = "";
    var S = SECTOR[new URLSearchParams(location.search).get("sector")];
    if (!S) {
      sdetail.appendChild(el("h1", "page-title", "Sector not found"));
      var sb = el("a", "btn btn--outline", "See all sectors");
      sb.href = "sectors-v2.html";
      sdetail.appendChild(sb);
    } else {
      document.title = S.title + " | Skrine";
      heading(sdetail, [["Services", "capabilities-v2.html"], ["Sectors", "sectors-v2.html"]], S.title);
      // sdetail.appendChild(bannerFor(S.img));
      // (Dec 2026) the sector's directory testimonials, when it has any, in the quotes band under the photo
      // (WordPress: the sector's Accolades field; mock-up: js/testimonials-data.js)
      var SQ = Array.isArray(S.quotes) ? S.quotes
        : (window.SKRINE_TESTIMONIALS && window.SKRINE_TESTIMONIALS.practices[S.slug]) || [];
      // if (SQ.length) sdetail.appendChild(quoteBand(SQ));
      // with quotes: one panel, the photo a faded backdrop behind the quote (no separate photo block)
      // if (SQ.length) {
      //   var SB = quoteBand(SQ);
      //   SB.classList.add("pa-qband--photo");
      //   var sph = el("div", "pa-qband-photo");
      //   sph.setAttribute("aria-hidden", "true");
      //   var spi = el("img");
      //   spi.src = imgSrc(S.img);
      //   spi.alt = "";
      //   sph.appendChild(spi);
      //   SB.insertBefore(sph, SB.firstChild);
      //   sdetail.appendChild(SB);
      // } else {
      //   sdetail.appendChild(bannerFor(S.img));
      // }
      // (2.41.1) every sector shows its whole photo at the top, as the sectors without quotes do; with quotes, the photo
      // is a little shorter and the quotes follow in their own band (easier to read, the photo not faded)
      var SBN = bannerFor(S.img);
      if (SQ.length) {
        SBN.classList.add("pa-hero--short");
        sdetail.appendChild(SBN);
        sdetail.appendChild(quoteBand(SQ));
      } else {
        sdetail.appendChild(SBN);
      }
      // a sector with a disputes side (its own disputes write-up, or only separate disputes
      // lawyers: "disputesContacts"): the practice area template, overview full width, Our Work
      // split into Advisory (with this sector's Key Contacts) and Disputes (its contacts, a way
      // to Dispute Resolution). Otherwise the sector layout as before.
      var SX = S.disputes ? D.disputes[S.disputes]
        : (S.disputesContacts && S.disputesContacts.length ? { slug: "", title: S.title + " Disputes", groups: [], contacts: S.disputesContacts } : null);
      // (Dec 2026) the same people on both sides (Consumer Products, Industrials & Manufacturing: one contact list
      // in the document): one Key Contacts box beside the overview, as on a sector without a disputes side,
      // and neither box in Our Work repeats them
      var sameTeam = !!(SX && S.contacts.length && (SX.contacts || []).length === S.contacts.length &&
        SX.contacts.every(function (n) { var a = person(n).name; return S.contacts.some(function (m) { return person(m).name === a; }); }));
      if (SX) {
        // body(sdetail, S, [S.disputes ? disputesLink(D.disputes[S.disputes]) : null]);   (red Disputes card)
        // body(sdetail, S, [], null, true);
        body(sdetail, S, [], null, !sameTeam);
        // addWork(sdetail, S, "Advisory", SX, "Disputes", areaUrl("dispute-resolution"),
        //   { ownContacts: true, goText: "Explore our Dispute Resolution practice" });
        // (2.37.7) a sector whose disputes page is listed under Dispute Resolution (Aviation, Maritime and
        // Shipping) opens that page; the others (no page of their own there) open Dispute Resolution
        var ownDR = S.disputes && SX.slug && DR_LABEL.hasOwnProperty(S.disputes);
        addWork(sdetail, S, "Advisory", SX, "Disputes", ownDR ? disputesPageUrl(S.disputes) : areaUrl("dispute-resolution"),
          { ownContacts: !sameTeam, otherTeam: !sameTeam, goText: ownDR ? "Explore our " + SX.title + " practice" : "Explore our Dispute Resolution practice" });
      } else {
        body(sdetail, S, []);
        if (S.groups.length) sdetail.appendChild(sectorWork(S.groups));
      }
      // (2.32.0) Recognition and Selected Matters, as on a practice area's page: the sector's own rankings and
      // matters, joined by its disputes side's (its matters as red cards). Each section only when something is
      // typed (no directories or matters filled in from elsewhere).
      // addRecognition(sdetail, S, false, SX && Array.isArray(SX.recognition) ? SX : null);
      // addMatters(sdetail, S, false, undefined, SX);
      // (2.34.0) only the sector's own; its disputes side's show on the sector's disputes page
      addRecognition(sdetail, S, false);
      addMatters(sdetail, S, false);
      // related practice areas (as Layout 1): the ones sharing the most key contacts
      var mine = {};
      S.contacts.concat(SX ? SX.contacts : []).forEach(function (n) { mine[person(n).name] = 1; });
      var rel = PRACTICES.filter(function (p) { return p.kind !== "hub"; }).map(function (p) {
        // var all = p.contacts.concat(p.disputes ? D.disputes[p.disputes].contacts : []);
        var all = p.contacts.concat(p.disputes && D.disputes[p.disputes] ? D.disputes[p.disputes].contacts : []);
        return { p: p, n: all.filter(function (n) { return mine[person(n).name]; }).length };
      }).filter(function (r) { return r.n > 0; }).sort(function (a, b) { return b.n - a.n; }).slice(0, 4);
      // WordPress: practice areas chosen to always show come first, those to never show are left out,
      // and the automatic ones (sharing the most key contacts) fill up to four
      if (S.related || S.relatedHide) {
        var hideRel = S.relatedHide || [];
        var picked = (S.related || []).filter(function (k) { return AREA[k] && hideRel.indexOf(k) < 0; }).map(function (k) { return { p: AREA[k] }; });
        var autoRel = rel.filter(function (r) { return hideRel.indexOf(r.p.slug) < 0 && !picked.some(function (x) { return x.p === r.p; }); });
        rel = picked.concat(autoRel).slice(0, Math.max(4, picked.length));
      }
      if (rel.length) {
        var rp = el("section", "sector-related reveal");
        rp.appendChild(el("h2", "pa-section-title", "Related Practice Areas"));
        var rg = el("div", "sector-related-grid");
        rel.forEach(function (r) {
          var card = el("a", "sector-related-card");
          card.href = areaUrl(r.p.slug);
          card.setAttribute("data-tilt", "");
          var im = el("img");
          // im.src = r.p.img ? "images/" + r.p.img + ".jpg" : "images/hero-palette.jpg";
          im.src = imgSrc(r.p.img);
          im.alt = "";
          im.loading = "lazy";
          card.appendChild(im);
          var nm = el("span", "sector-related-name", r.p.title + " ");
          nm.appendChild(icon("fa-solid fa-arrow-right"));
          card.appendChild(nm);
          rg.appendChild(card);
          FX.attachTilt(card);
        });
        rp.appendChild(rg);
        sdetail.appendChild(show(rp));
      }
      others(sdetail, "Other Sectors", SECTORS, S.slug, sectorUrl);
    }
  }
})();
