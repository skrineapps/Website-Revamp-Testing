/* =========================================================
   SKRINE — Home page only
   - Deals & Transactions: featured deal switcher
   - Global Network: rotating dotted globe (canvas)
   - Awards: engraved guilloché background + foil sheen
   - Count-up figures
   Sources: skrine.com > Insights > Latest, items titled "Transaction News: …"
   (detail pages under /insights/alerts/). Checked against the site Nov 2026.
   ========================================================= */
(function () {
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

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var finePointer = window.matchMedia("(hover: hover) and (pointer: fine)").matches;

  /* ---------- Deals & Transactions ----------
     WordPress supplies window.SKRINE_DEALS (Deals in wp-admin); the list below is the static fallback. */
  var DEALS = (window.SKRINE_DEALS && window.SKRINE_DEALS.length) ? window.SKRINE_DEALS : [
    {
      // sources: ITR World Tax, Skrine (Malaysia) firm review — https://www.internationaltaxreview.com/itrworldtax/firms/skrine-malaysia
      // and Nimalan Devaraja's skrine.com profile (reported case: The Customs and Tax Administration of The Kingdom of Denmark v Timothy Paul Murphy [2022] MLJU 2956)
      sector: "Tax · Dispute Resolution",
      practice: "Fraud and Asset Recovery",
      valueLabel: "Claim value",
      num: "RM1", unit: "bn",
      label: "sought in civil recovery suits in Malaysia",
      headline: "Skrine leads Denmark's tax authority in civil suits to recover approximately RM1 billion",
      summary: "Skrine acts for the Customs and Tax Administration of the Kingdom of Denmark in a fraud claim against multiple foreign and local defendants using Labuan entities. The fraud is part of a complex worldwide fraudulent scheme involving entities and persons in the UK, US and Dubai.",
      team: "Preetha Pillai · Vijay Raj · Kailash Kalaiarasu",
      date: "",
      img: "new%20design/images/practice/fraud-and-asset-recovery.jpg"
    },
    {
      // source: https://www.skrine.com/insights/alerts/june-2026/transaction-news-skrine-advises-enquest-plc-on-its
      sector: "Oil & Gas · Energy",
      practice: "Oil & Gas, and Energy · Mergers & Acquisitions",
      valueLabel: "Deal value",
      num: "US$833", unit: "m",
      label: "aggregate consideration (approximately RM3.38 billion)",
      headline: "EnQuest acquires interests in four offshore production sharing contracts from PETRONAS",
      summary: "Skrine acted as Malaysian legal counsel to London-listed EnQuest PLC on all Malaysian law aspects of the acquisition, including the upstream regulatory and PSC framework, operatorship and assignment arrangements, and completion mechanics.",
      team: "Fariz Abdul Aziz · Tan Wei Xian · Samson Kong · Siti Sarah Iskandar",
      date: "11 Jun 2026",
      img: "new%20design/images/sectors/oil-and-gas-and-energy.jpg"
    },
    {
      // source: https://www.skrine.com/insights/alerts/november-2026/transaction-news-ame-elite-enters-into-joint-ventu
      sector: "Real Estate · Industrial",
      practice: "Corporate Advisory and Transactions · Real Estate Transactions",
      valueLabel: "Gross development value",
      num: "RM4.0", unit: "bn",
      label: "estimated, across 402.1 acres of freehold industrial land",
      headline: "AME Elite and UEM Sunrise form a joint venture for an industrial development in the Johor-Singapore Special Economic Zone",
      summary: "Skrine acted as legal counsel to AME Development on the 50:50 joint venture to develop 402.1 acres of freehold industrial land in Gerbang Nusajaya, Iskandar Puteri.",
      team: "Sheba Gumis · Jesy Ooi · Engy Tan",
      date: "03 Nov 2026",
      img: "new%20design/images/sectors/real-estate.jpg"
    },
    {
      // source: https://www.skrine.com/insights/alerts/july-2026/transaction-news-airtrunk-secures-us2-325-billion
      sector: "Data Centres · Infrastructure",
      practice: "Loan Financing and Restructuring",
      valueLabel: "Financing value",
      num: "US$2.325", unit: "bn",
      label: "green financing from 30 financial institutions",
      headline: "AirTrunk secures the largest green project financing for a single data centre in Malaysia",
      summary: "Skrine acted as Malaysian counsel for AirTrunk on the financing for its JHB2 hyperscale data centre campus in Johor Bahru — AirTrunk's largest single-asset financing to date.",
      team: "Lee Ai Hsian · Javene Fan · Chong Zhi Shin",
      date: "31 Jul 2026",
      img: "new%20design/images/sectors/telecommunications-media-and-technology.jpg"
    },
    {
      // source: https://www.skrine.com/insights/alerts/august-2026/transaction-news-thermo-fisher-sells-microbiology
      sector: "Healthcare · Life Sciences",
      practice: "Mergers & Acquisitions",
      valueLabel: "Deal value",
      num: "US$1.08", unit: "bn",
      label: "sale of Thermo Fisher's microbiology business",
      headline: "Thermo Fisher sells its microbiology business to private equity firm Astorg",
      summary: "Skrine acted as Malaysian counsel for Thermo Fisher Scientific on the sale, which included its shareholding in its Malaysian subsidiary.",
      team: "Sheba Gumis · Joey Tiw · Faith Chan",
      date: "17 Aug 2026",
      img: "new%20design/images/sectors/healthcare-biotechnology-and-pharmaceuticals.jpg"
    },
    {
      // source: https://www.skrine.com/insights/alerts/july-2026/transaction-news-sitime-corporation-acquires-timin
      sector: "Technology · Semiconductors",
      practice: "Mergers & Acquisitions · Intellectual Property",
      valueLabel: "Deal value",
      num: "US$3.0", unit: "bn",
      label: "global acquisition of Renesas' timing business",
      headline: "NASDAQ-listed SiTime acquires the timing business assets of Renesas",
      summary: "Skrine acted as Malaysian local counsel, supporting Cooley LLP, for SiTime Corporation on its acquisition of certain assets of Renesas Electronics' timing business, with IP advice on the Malaysian assets.",
      team: "Sheba Gumis · Francine Ariel Paul · Alyshea Low Khye Lyn",
      date: "06 Jul 2026",
      img: "new%20design/images/practice/intellectual-property-and-tmt.jpg"
    },
    {
      // source: https://www.skrine.com/insights/alerts/july-2026/transaction-news-carlsberg-and-sapporo-to-form-str
      sector: "Consumer · Food & Beverage",
      practice: "Mergers & Acquisitions · Corporate Advisory and Transactions",
      valueLabel: "Deal value",
      num: "US$643", unit: "m",
      label: "for Sapporo's 25% stake in the regional joint venture",
      headline: "Carlsberg and Sapporo form a strategic partnership across Southeast Asia and Hong Kong",
      summary: "Skrine acted as Malaysian counsel for Carlsberg on the joint venture and the internal cross-border restructuring behind it.",
      team: "To' Puan Janet Looi · Tan Wei Xian · Kyra Iman Yaacob",
      date: "22 Jul 2026",
      img: "new%20design/images/sectors/industrial-and-manufacturing.jpg"
    }
  ];

  // shared with js/deals-showcase.js (the redesigned Cases & Transactions in the mock-up)
  window.SKRINE_DEALS_LIST = DEALS;

  var board = document.getElementById("dealsBoard");
  if (board) {
    var feature = document.getElementById("dealFeature");
    var content = feature.querySelector(".deal-feature-content");
    var art = feature.querySelector(".deal-feature-art");
    // warm the cache so the photo swap doesn't flash
    DEALS.forEach(function (d) { new Image().src = d.img; });
    var tabs = Array.prototype.slice.call(board.querySelectorAll(".deal-list button"));
    var current = 0;
    var rotate = null;
    var ROTATE_MS = 7000;

    function q(sel) { return content.querySelector(sel); }

    function show(i, fromUser) {
      if (i === current && fromUser) return;
      current = (i + DEALS.length) % DEALS.length;
      var d = DEALS[current];
      content.classList.add("is-leaving");
      art.classList.add("is-leaving");
      setTimeout(function () {
        art.style.backgroundImage = "url(\"" + d.img + "\")";
        art.classList.remove("is-leaving");
        q(".deal-sector").textContent = d.sector;
        q(".deal-figure-num").textContent = d.num;
        q(".deal-figure-unit").textContent = d.unit;
        q(".deal-figure-label").textContent = d.label;
        q(".deal-headline").textContent = d.headline;
        q(".deal-summary").textContent = d.summary;
        q(".deal-value-label").textContent = d.valueLabel || "Deal value";
        // q(".deal-practice").textContent = d.practice || d.sector;
        q(".deal-practice").textContent = ampName(d.practice) || d.sector;   // (2.34.0) "&"
        q(".deal-team").textContent = d.team;
        q("time").textContent = d.date || "";
        q("time").hidden = !d.date;
        content.classList.remove("is-leaving");
      }, reduceMotion ? 0 : 260);
      tabs.forEach(function (t, k) {
        t.setAttribute("aria-selected", String(k === current));
        t.tabIndex = k === current ? 0 : -1;
      });
      timeLine();
    }

    // the line along the foot of the chosen card fills over ROTATE_MS (css: dlTime)
    function timeLine() {
      tabs.forEach(function (t) { t.classList.remove("is-timing"); });
      if (reduceMotion) return;
      void tabs[current].offsetWidth; // restart the fill
      tabs[current].classList.add("is-timing");
    }

    function restartRotate() {
      if (reduceMotion) return;
      clearInterval(rotate);
      board.classList.remove("is-paused");
      timeLine();
      rotate = setInterval(function () { show(current + 1); }, ROTATE_MS);
    }

    tabs.forEach(function (t, k) {
      t.tabIndex = k === 0 ? 0 : -1;
      // each card carries its deal's photo (css: .deal-list button::after)
      if (DEALS[k]) t.style.setProperty("--dl-img", "url(\"" + new URL(DEALS[k].img, location.href).href + "\")");
      t.addEventListener("click", function () {
        show(k, true);
        restartRotate();
        // phones: the list sits under the main card, so bring the card into view to show the change
        if (window.matchMedia("(max-width: 760px)").matches) {
          var top = feature.getBoundingClientRect().top;
          if (top < 0 || top > window.innerHeight * 0.4) {
            var header = document.getElementById("siteHeader");
            var offset = (header ? header.offsetHeight : 70) + 12;
            window.scrollTo({ top: window.scrollY + top - offset, behavior: reduceMotion ? "auto" : "smooth" });
          }
        }
      });
      t.addEventListener("keydown", function (e) {
        var dir = e.key === "ArrowDown" || e.key === "ArrowRight" ? 1 : e.key === "ArrowUp" || e.key === "ArrowLeft" ? -1 : 0;
        if (!dir) return;
        e.preventDefault();
        show(current + dir, true);
        tabs[current].focus();
        restartRotate();
      });
    });

    board.addEventListener("mouseenter", function () { clearInterval(rotate); board.classList.add("is-paused"); });
    board.addEventListener("mouseleave", restartRotate);
    board.addEventListener("focusin", function () { clearInterval(rotate); board.classList.add("is-paused"); });
    restartRotate();
  }

  /* ---------- Individually ranked: portrait carousel ----------
     The cards drift left on their own and loop (the set is copied once so the
     join never shows). Hover, focus or a touch pauses it; the arrows jump a
     screenful; off screen or with "reduce motion" it stands still. */
  var strip = document.getElementById("rankedStrip");
  if (strip) {
    var originals = Array.prototype.slice.call(strip.children);
    originals.forEach(function (li) {
      var c = li.cloneNode(true);
      c.setAttribute("aria-hidden", "true");
      Array.prototype.forEach.call(c.querySelectorAll("a"), function (a) { a.tabIndex = -1; });
      strip.appendChild(c);
    });
    var SPEED = 28; // px per second
    var pos = 0, last = 0, held = false, hover = false, inView = true, waitUntil = 0;
    var loopWidth = function () { return strip.children[originals.length].offsetLeft - strip.children[0].offsetLeft; };
    var tick = function (t) {
      var dt = last ? Math.min(t - last, 64) / 1000 : 0;
      last = t;
      if (!reduceMotion && inView && !hover && !held && Date.now() > waitUntil) {
        pos += SPEED * dt;
        var w = loopWidth();
        if (pos >= w) pos -= w;
        strip.scrollLeft = pos;
      }
      requestAnimationFrame(tick);
    };
    // a swipe, wheel or arrow moved it: carry on from there
    strip.addEventListener("scroll", function () {
      if (Math.abs(strip.scrollLeft - pos) > 2) {
        pos = strip.scrollLeft;
        var w = loopWidth();
        if (pos >= w) { pos -= w; strip.scrollLeft = pos; }
      }
    }, { passive: true });
    strip.addEventListener("mouseenter", function () { hover = true; });
    strip.addEventListener("mouseleave", function () { hover = false; });
    strip.addEventListener("focusin", function () { held = true; });
    strip.addEventListener("focusout", function () { held = false; });
    strip.addEventListener("touchstart", function () { waitUntil = Date.now() + 4000; }, { passive: true });
    if ("IntersectionObserver" in window) {
      new IntersectionObserver(function (es) { inView = es[0].isIntersecting; }).observe(strip);
    }
    Array.prototype.slice.call(document.querySelectorAll("[data-rs]")).forEach(function (b) {
      b.addEventListener("click", function () {
        var step = strip.children[0].getBoundingClientRect().width + (parseFloat(getComputedStyle(strip).columnGap) || 0);
        var per = Math.max(1, Math.floor(strip.clientWidth / step));
        var dir = +b.getAttribute("data-rs");
        // going back from the start: hop to the same spot in the copy first
        if (dir < 0 && strip.scrollLeft < step * per) { pos = strip.scrollLeft + loopWidth(); strip.scrollLeft = pos; }
        waitUntil = Date.now() + 2500; // let the jump finish before drifting again
        strip.scrollBy({ left: dir * step * per, behavior: reduceMotion ? "auto" : "smooth" });
      });
    });
    requestAnimationFrame(tick);
  }

  /* ---------- Awards: "18 partners individually ranked" list ---------- */
  // (any lead card can have one; in WordPress the cards are edited in the Customizer)
  Array.prototype.forEach.call(document.querySelectorAll(".award-note-btn"), function (noteBtn) {
    var noteList = document.getElementById(noteBtn.getAttribute("aria-controls"));
    if (!noteList) return;
    noteBtn.addEventListener("click", function () {
      var open = noteBtn.getAttribute("aria-expanded") !== "true";
      noteBtn.setAttribute("aria-expanded", String(open));
      noteList.hidden = !open;
    });
  });

  /* ---------- Awards: firm awards rolodex ----------
     The current title rolls up and away, the next rolls in from below.
     Turns every 5 s; hover or focus holds it; the index picks one. */
  var roll = document.getElementById("awRoll");
  if (roll) {
    var awItems = Array.prototype.slice.call(roll.querySelectorAll(".aw-item"));
    var awTabs = Array.prototype.slice.call(roll.querySelectorAll(".aw-index button"));
    var awAt = 0, awTimer = null, awHeld = false;
    var awShow = function (i) {
      i = (i + awItems.length) % awItems.length;
      if (i === awAt) return;
      var out = awItems[awAt];
      out.classList.remove("is-current");
      out.classList.add("is-gone");
      setTimeout(function () { out.classList.remove("is-gone"); }, 800);
      awAt = i;
      awItems[i].classList.remove("is-gone");
      awItems[i].classList.add("is-current");
      awTabs.forEach(function (t, k) { t.setAttribute("aria-selected", String(k === i)); t.tabIndex = k === i ? 0 : -1; });
    };
    var awRun = function () {
      clearInterval(awTimer);
      if (reduceMotion || awHeld) return;
      awTimer = setInterval(function () { awShow(awAt + 1); }, 5000);
    };
    awTabs.forEach(function (t, k) {
      t.tabIndex = k === 0 ? 0 : -1;
      t.addEventListener("click", function () { awShow(k); awRun(); });
      t.addEventListener("keydown", function (e) {
        var d = e.key === "ArrowDown" || e.key === "ArrowRight" ? 1 : e.key === "ArrowUp" || e.key === "ArrowLeft" ? -1 : 0;
        if (!d) return;
        e.preventDefault();
        awShow(awAt + d);
        awTabs[awAt].focus();
      });
    });
    roll.addEventListener("mouseenter", function () { awHeld = true; awRun(); });
    roll.addEventListener("mouseleave", function () { awHeld = false; awRun(); });
    roll.addEventListener("focusin", function () { awHeld = true; awRun(); });
    roll.addEventListener("focusout", function () { awHeld = false; awRun(); });
    awRun();
  }

  /* ---------- Upcoming events ----------
     Only events still to come (js/news-data.js: SKRINE_UPCOMING). The next
     one is featured; up to two more sit beside it. With nothing scheduled
     the whole section stays hidden, so the landing page simply skips it. */
  var evSection = document.getElementById("events");
  var neBoard = document.getElementById("newsEvents");
  if (evSection && neBoard) {
    var MON = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    var MON_LONG = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
    var WDAY = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
    var LIST_URL = "new%20design/news-events.html#upcoming";
    var todayISO = new Date().toISOString().slice(0, 10);
    var UP = (window.SKRINE_UPCOMING || [])
      .filter(function (e) { return (e.endDate || e.date) >= todayISO; })
      .sort(function (x, y) { return x.date < y.date ? -1 : 1; })
      .slice(0, 3);

    if (UP.length) {
      var esc = function (v) {
        return String(v == null ? "" : v).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; });
      };
      var until = function (iso) {
        var n = Math.round((new Date(iso + "T00:00:00") - new Date(todayISO + "T00:00:00")) / 86400000);
        return n <= 0 ? "Today" : n === 1 ? "Tomorrow" : "In " + n + " days";
      };
      // each event has its own page (event.html?e=<title as a slug>, same rule as js/article-common.js);
      // registering is done from there
      var href = function (e) {
        var s = e.slug || String(e.title).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[’'.]/g, "")
          // (cut at 80 before: long alert titles clashed) .replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "").slice(0, 80).replace(/-$/, "");
          .replace(/[^a-z0-9\u3400-\u9fff]+/g, "-").replace(/^-|-$/g, "").slice(0, 140).replace(/-$/, "");
        return s ? "new%20design/event.html?e=" + encodeURIComponent(s) : LIST_URL;
      };

      var e0 = UP[0], d0 = e0.date.split("-"), wd = WDAY[new Date(e0.date + "T00:00:00").getDay()];
      var html = '<article class="ev-feature">' +
        '<div class="ev-when">' +
          '<span class="ev-next">Next event</span>' +
          '<time class="ev-date" datetime="' + esc(e0.date) + '"><b>' + Number(d0[2]) + "</b>" + MON_LONG[Number(d0[1]) - 1] + " " + d0[0] + "<small>" + wd + "</small></time>" +
          '<span class="ev-count">' + esc(until(e0.date)) + "</span>" +
        "</div>" +
        '<div class="ev-body">' +
          '<p class="ev-tags">' + [e0.type, e0.format, e0.cpd].filter(Boolean).map(function (t) { return "<span>" + esc(t) + "</span>"; }).join("") +
            "</p>" +
          '<h3 class="ev-title"><a href="' + esc(href(e0)) + '">' + esc(e0.title) + "</a></h3>" +
          '<p class="ev-info">' + [e0.time, e0.location].filter(Boolean).map(esc).join('<span aria-hidden="true"> · </span>') + "</p>" +
          (e0.summary ? '<p class="ev-summary">' + esc(e0.summary) + "</p>" : "") +
          (e0.takeaways && e0.takeaways.length ? '<ul class="ev-why">' + e0.takeaways.slice(0, 3).map(function (t) { return "<li>" + esc(t) + "</li>"; }).join("") + "</ul>" : "") +
          (e0.people && e0.people.length ? '<p class="ev-who">With <b>' + e0.people.map(esc).join("</b> &amp; <b>") + "</b></p>" : "") +
          '<a class="btn btn--solid ev-cta" href="' + esc(href(e0)) + '">' + (e0.register ? "Details and registration" : "See the event") + ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>' +
        "</div>" +
      "</article>";

      if (UP.length > 1) {
        html += '<div class="ev-more"><h3 class="ne-side-head">Also coming up</h3><ul>';
        UP.slice(1).forEach(function (e) {
          var d = e.date.split("-");
          html += '<li><a class="ev-row" href="' + esc(href(e)) + '">' +
            '<span class="ev-chip"><b>' + Number(d[2]) + "</b>" + MON[Number(d[1]) - 1] + "</span>" +
            '<span class="ev-row-text"><small>' + esc(until(e.date)) + (e.type ? " · " + esc(e.type) : "") + "</small>" +
            esc(e.title) + "<em>" + esc([e.time, e.location].filter(Boolean).join(" · ")) + "</em></span>" +
            '<i class="fa-solid fa-arrow-right ev-row-go" aria-hidden="true"></i>' +
          "</a></li>";
        });
        html += "</ul></div>";
      } else {
        neBoard.classList.add("ev-board--single");
      }

      neBoard.innerHTML = html;
      evSection.hidden = false;
    }
  }

  /* ---------- Count-up figures ---------- */
  function countUp(el) {
    var to = Number(el.dataset.to);
    if (!to || reduceMotion) return;
    var start = null;
    var DUR = 1400;
    function step(t) {
      if (start === null) start = t;
      var p = Math.min((t - start) / DUR, 1);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(to * eased).toLocaleString("en-US");
      if (p < 1) requestAnimationFrame(step);
    }
    el.textContent = "0";
    requestAnimationFrame(step);
  }

  var counters = document.querySelectorAll(".count-up");
  if ("IntersectionObserver" in window) {
    var cio = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { countUp(en.target); cio.unobserve(en.target); }
      });
    }, { threshold: 0.6 });
    counters.forEach(function (c) { cio.observe(c); });
  }

  /* ---------- Global Network: memberships & affiliations ----------
     Plays on its own: while the panel is on screen it moves to the next
     membership every 6s (the red marker glides to the name, the write-up
     fades in, the dotted corner art washes in again). Clicking a name jumps
     to it and the show carries on from there. */
  var assoc = document.getElementById("nwAssoc");
  if (assoc) {
    var aTabs = Array.prototype.slice.call(assoc.querySelectorAll(".nwa-tab"));
    var aPanels = aTabs.map(function (t) { return document.getElementById(t.getAttribute("aria-controls")); });
    var aCur = 0, aTimer = null, aSeen = false;
    var A_DUR = 6000;
    var aReduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var aList = assoc.querySelector(".nwa-tabs");
    var aMarker = assoc.querySelector(".nwa-marker");
    var aArt = assoc.querySelector(".nwa-dots");
    assoc.style.setProperty("--nwa-dur", A_DUR / 1000 + "s");

    // a tab can hold several associations (INTA, AIPPI, APAA & LES): a row of short
    // names switches between them, and the show steps through each before moving on
    var aSub = 0;
    function subsIn(p) { return p ? Array.prototype.slice.call(p.querySelectorAll(".nwa-sub")) : []; }
    function sShow(p, j, fade) {
      subsIn(p).forEach(function (b, k) {
        var on = k === j, sp = document.getElementById(b.getAttribute("aria-controls"));
        b.classList.toggle("is-on", on);
        b.setAttribute("aria-pressed", String(on));
        if (sp) { sp.hidden = !on; sp.classList.toggle("is-on", on); sp.classList.remove("is-in"); }
      });
      var cur = subsIn(p)[j], csp = cur && document.getElementById(cur.getAttribute("aria-controls"));
      if (fade && csp) { void csp.offsetWidth; csp.classList.add("is-in"); }
      aSub = j;
    }

    function aShow(i) {
      if (i === aCur) return;
      aTabs.forEach(function (t, k) {
        var on = k === i;
        t.classList.toggle("is-on", on);
        t.setAttribute("aria-selected", String(on));
        t.tabIndex = on ? 0 : -1;
        aPanels[k].hidden = !on;
        aPanels[k].classList.toggle("is-on", on);
        aPanels[k].classList.remove("is-in");
      });
      sShow(aPanels[i], 0, false);             // a grouped tab always opens on its first association
      void aPanels[i].offsetWidth;            // restart the fade-in
      aPanels[i].classList.add("is-in");
      if (aArt) { aArt.classList.remove("is-in"); void aArt.offsetWidth; aArt.classList.add("is-in"); }
      aCur = i;
      aMark();
    }
    // the red marker glides to the chosen name: down the side (laptop) or along the bottom (phone strip)
    function aMark() {
      if (!aMarker) return;
      var t = aTabs[aCur];
      var row = getComputedStyle(aList).flexDirection === "row";
      aList.setAttribute("aria-orientation", row ? "horizontal" : "vertical");
      if (row) {
        aMarker.style.transform = "translateX(" + t.offsetLeft + "px)";
        aMarker.style.width = t.offsetWidth + "px";
        aMarker.style.height = "";
        // keep the chosen name in view in the sideways strip
        var l = t.offsetLeft - (aList.clientWidth - t.offsetWidth) / 2;
        if (aList.scrollTo) aList.scrollTo({ left: l, behavior: aReduce ? "auto" : "smooth" });
      } else {
        aMarker.style.transform = "translateY(" + t.offsetTop + "px)";
        aMarker.style.height = t.offsetHeight + "px";
        aMarker.style.width = "";
      }
    }
    aMark();
    window.addEventListener("resize", aMark);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(aMark);

    function aSchedule() {
      clearTimeout(aTimer);
      assoc.classList.toggle("is-cycling", aSeen);
      if (!aSeen) return;
      aTimer = setTimeout(function () {
        var subs = subsIn(aPanels[aCur]);
        if (aSub < subs.length - 1) sShow(aPanels[aCur], aSub + 1, true);   // next association in the same tab
        else aShow((aCur + 1) % aTabs.length);
        aSchedule();
      }, A_DUR);
    }
    aPanels.forEach(function (p) {
      subsIn(p).forEach(function (b, j) {
        b.addEventListener("click", function () { if (j !== aSub) sShow(p, j, true); aSchedule(); });
      });
    });

    aTabs.forEach(function (t, i) {
      t.addEventListener("click", function () { aShow(i); aSchedule(); });
      t.addEventListener("keydown", function (e) {
        var n = aTabs.length, to = null;
        if (e.key === "ArrowRight" || e.key === "ArrowDown") to = (i + 1) % n;
        else if (e.key === "ArrowLeft" || e.key === "ArrowUp") to = (i - 1 + n) % n;
        if (to !== null) { e.preventDefault(); aShow(to); aTabs[to].focus(); aSchedule(); }
      });
    });

    if ("IntersectionObserver" in window) {
      new IntersectionObserver(function (entries) {
        aSeen = entries[0].isIntersecting; aSchedule();
      }, { threshold: 0.35 }).observe(assoc);
    } else { aSeen = true; aSchedule(); }
  }

  /* ---------- Global Network: dotted globe ---------- */
  var globe = document.getElementById("globe");
  if (globe && globe.getContext) {
    var gctx = globe.getContext("2d");
    var DOTS = [];
    var N = 900;
    // even spread of points over a sphere (Fibonacci lattice)
    for (var i = 0; i < N; i++) {
      var y = 1 - (i / (N - 1)) * 2;
      var r = Math.sqrt(1 - y * y);
      var th = i * Math.PI * (3 - Math.sqrt(5));
      DOTS.push([Math.cos(th) * r, y, Math.sin(th) * r]);
    }
    function fromLatLon(lat, lon) {
      var la = lat * Math.PI / 180, lo = lon * Math.PI / 180;
      return [Math.cos(la) * Math.cos(lo), Math.sin(la), -Math.cos(la) * Math.sin(lo)];
    }
    var HUB = fromLatLon(3.14, 101.69); // Kuala Lumpur
    // continents: land dots from js/globe-land.js
    var LAND = (window.SKRINE_LAND || []).map(function (p) { return fromLatLon(p[0], p[1]); });
    // illustrative partner nodes spread over the continents (not specific member cities)
    var NODES = [];
    var nodeSource = LAND.length ? LAND : DOTS;
    // partner nodes: spread over the land, but only within reach of KL
    // (routes to the far side of the world would just loop round the globe)
    for (var n = 0; NODES.length < 20 && n < 400; n++) {
      var cand = nodeSource[(n * 977 + 131) % nodeSource.length];
      var cd = cand[0] * HUB[0] + cand[1] * HUB[1] + cand[2] * HUB[2];
      if (cd > 0.05 && cd < 0.97) NODES.push(cand);
    }

    // Regional desks: each gets a marker, a bold route from KL and a label.
    // The globe turns to show KL and the active desk together.
    var DESKS = {
      china: { pos: fromLatLon(31.23, 121.47) },  // Shanghai
      india: { pos: fromLatLon(19.08, 72.88) }    // Mumbai
    };
    Object.keys(DESKS).forEach(function (k) {
      var d = DESKS[k], p = d.pos;
      var m = [p[0] + HUB[0], p[1] + HUB[1], p[2] + HUB[2]];
      d.focusY = Math.atan2(m[0], m[2]);                       // centre the KL–desk midpoint
      d.focusX = Math.asin(m[1] / Math.hypot(m[0], m[1], m[2])) * 0.9 + 0.05;
      d.pin = globe.parentElement.querySelector('.globe-pin--desk[data-desk="' + k + '"]');
    });
    var activeDesk = "china", lastUserSpin = -1e9;

    // start with Asia facing us, Kuala Lumpur just left of centre
    var rotY = DESKS.china.focusY, rotX = DESKS.china.focusX, targetX = rotX, dragV = 0;
    var size = 0, dpr = 1, pin = globe.parentElement.querySelector(".globe-pin:not(.globe-pin--desk)");

    function resize() {
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      size = globe.clientWidth;
      globe.width = size * dpr;
      globe.height = size * dpr;
    }

    // (17 Dec 2026) zoom: the sphere's radius and centre on the canvas (original: 0.44 of the canvas, centred)
    var GZ = 1, gOffY = 0;
    function gR() { return size * 0.44 * GZ; }
    function gCy() { return size / 2 + gOffY * size; }

    function project(p) {
      var cy = Math.cos(rotY), sy = Math.sin(rotY), cx = Math.cos(rotX), sx = Math.sin(rotX);
      var x = p[0] * cy - p[2] * sy;
      var z = p[0] * sy + p[2] * cy;
      var y2 = p[1] * cx - z * sx;
      var z2 = p[1] * sx + z * cx;
      // var R = size * 0.44;
      // return { x: size / 2 + x * R, y: size / 2 - y2 * R, z: z2 };
      var R = gR();
      return { x: size / 2 + x * R, y: gCy() - y2 * R, z: z2 };
    }

    // A route between two points on the globe: follows the great circle,
    // lifted off the surface towards the middle, and hidden where it passes
    // behind the sphere (so lines never cut across the globe).
    var ARC_STEPS = 40;
    function arcPoint(a, b, ang, u, h) {
      var s = Math.sin(ang) || 1;
      var wa = Math.sin((1 - u) * ang) / s, wb = Math.sin(u * ang) / s;
      var lift = 1 + h * Math.sin(Math.PI * u);
      return [(a[0] * wa + b[0] * wb) * lift, (a[1] * wa + b[1] * wb) * lift, (a[2] * wa + b[2] * wb) * lift];
    }
    function onShow(p) {
      // in front of the sphere, or outside its outline on screen
      if (p.z >= 0) return true;
      // var dx = p.x - size / 2, dy = p.y - size / 2, R = size * 0.44;
      var dx = p.x - size / 2, dy = p.y - gCy(), R = gR();
      return dx * dx + dy * dy > R * R;
    }
    function arc(a, b, t, strong) {
      var dot = Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2]));
      var ang = Math.acos(dot);
      if (ang < 0.01) return;
      var h = Math.min(0.16, 0.03 + ang * 0.09);          // longer routes arc a little higher
      var pts = [];
      for (var i = 0; i <= ARC_STEPS; i++) {
        var pr = project(arcPoint(a, b, ang, i / ARC_STEPS, h));
        pr.v = onShow(pr);
        pts.push(pr);
      }
      gctx.lineWidth = strong ? 2.6 : 1.1;
      gctx.lineCap = "round";
      gctx.beginPath();
      var drawing = false, depth = 0, n = 0;
      for (var k = 0; k < pts.length; k++) {
        var q = pts[k];
        if (!q.v) { drawing = false; continue; }
        if (drawing) gctx.lineTo(q.x, q.y); else { gctx.moveTo(q.x, q.y); drawing = true; }
        depth += q.z; n++;
      }
      if (!n) return;
      gctx.strokeStyle = strong
        ? "rgba(195, 32, 48, 0.95)"
        : "rgba(195, 32, 48, " + (0.12 + 0.18 * Math.max(0, depth / n)) + ")";
      gctx.stroke();
      // pulses travelling along the route (three on a desk route)
      var count = strong ? 3 : 1;
      for (var c = 0; c < count; c++) {
        var u = (t * (strong ? 1.6 : 1) + c / count) % 1;
        var pp = project(arcPoint(a, b, ang, u, h));
        if (!onShow(pp)) continue;
        gctx.beginPath();
        gctx.arc(pp.x, pp.y, strong ? 3.4 : 2.2, 0, Math.PI * 2);
        gctx.fillStyle = strong ? "#c32030" : "rgba(195, 32, 48, 0.7)";
        gctx.fill();
      }
    }

    function deskMarker(d, isActive, time) {
      var p = project(d.pos);
      if (d.pin) {
        d.pin.style.transform = "translate(" + p.x + "px," + p.y + "px)";
        d.pin.style.opacity = p.z > 0.12 ? (isActive ? 1 : 0.75) : 0;
      }
      if (p.z < 0) return;
      if (isActive) {
        var pl = (time % 1500) / 1500;
        gctx.beginPath();
        gctx.arc(p.x, p.y, 6 + pl * 18, 0, Math.PI * 2);
        gctx.strokeStyle = "rgba(195, 32, 48, " + (0.7 * (1 - pl)) + ")";
        gctx.lineWidth = 2;
        gctx.stroke();
      }
      gctx.beginPath();
      gctx.arc(p.x, p.y, isActive ? 6 : 4.5, 0, Math.PI * 2);
      gctx.fillStyle = "#fff";
      gctx.fill();
      gctx.lineWidth = isActive ? 3 : 2;
      gctx.strokeStyle = isActive ? "#c32030" : "#757575";
      gctx.stroke();
    }

    var visible = true;
    if ("IntersectionObserver" in window) {
      new IntersectionObserver(function (en) { visible = en[0].isIntersecting; }, { threshold: 0 }).observe(globe);
    }

    function frame(time) {
      requestAnimationFrame(frame);
      if (!visible || !size) return;
      if (activeDesk && time - lastUserSpin > 4000) {
        // glide to the active desk (shortest way round)
        var goal = DESKS[activeDesk].focusY;
        var diff = Math.atan2(Math.sin(goal - rotY), Math.cos(goal - rotY));
        rotY += reduceMotion ? diff : diff * 0.045;
        targetX = DESKS[activeDesk].focusX;
      } else {
        rotY -= (reduceMotion ? 0 : 0.0016) + dragV;
      }
      dragV *= 0.94;
      rotX += (targetX - rotX) * 0.05;

      gctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      gctx.clearRect(0, 0, size, size);

      // solid, lit sphere with a soft drop shadow and a fine rim, so it stands off the pale background
      var g = gctx.createRadialGradient(size * 0.4, size * 0.36, size * 0.04, size / 2, size / 2, size * 0.45);
      g.addColorStop(0, "#ffffff");
      g.addColorStop(0.55, "#f0f0f2");
      g.addColorStop(1, "#cfd1d6");
      gctx.save();
      gctx.shadowColor = "rgba(29, 31, 35, 0.22)";
      gctx.shadowBlur = size * 0.07;
      gctx.shadowOffsetY = size * 0.03;
      gctx.beginPath();
      gctx.arc(size / 2, size / 2, size * 0.44, 0, Math.PI * 2);
      gctx.fillStyle = g;
      gctx.fill();
      gctx.restore();
      gctx.beginPath();
      gctx.arc(size / 2, size / 2, size * 0.44, 0, Math.PI * 2);
      gctx.strokeStyle = "rgba(117, 117, 117, 0.35)";
      gctx.lineWidth = 1.2;
      gctx.stroke();

      // faint lattice gives the sphere its shape
      for (var k = 0; k < DOTS.length; k++) {
        var p = project(DOTS[k]);
        if (p.z < 0) continue;
        gctx.beginPath();
        gctx.arc(p.x, p.y, 0.8 + p.z * 0.5, 0, Math.PI * 2);
        gctx.fillStyle = "rgba(117,120,126," + (0.1 + p.z * 0.2) + ")";
        gctx.fill();
      }

      // continents
      gctx.fillStyle = "#55585e";
      for (var l = 0; l < LAND.length; l++) {
        var q = project(LAND[l]);
        if (q.z < 0.02) continue;
        gctx.globalAlpha = 0.35 + q.z * 0.65;
        gctx.beginPath();
        gctx.arc(q.x, q.y, 1.1 + q.z * 1.1, 0, Math.PI * 2);
        gctx.fill();
      }
      gctx.globalAlpha = 1;

      var t = time / 2600;
      for (var a = 0; a < NODES.length; a++) arc(HUB, NODES[a], t + a * 0.137);
      Object.keys(DESKS).forEach(function (k) {
        if (k === activeDesk) arc(HUB, DESKS[k].pos, t, true);
      });

      NODES.forEach(function (nd) {
        var p = project(nd);
        if (p.z < 0) return;
        gctx.beginPath();
        gctx.arc(p.x, p.y, 2.6, 0, Math.PI * 2);
        gctx.fillStyle = "rgba(149,152,151,0.95)";
        gctx.fill();
      });

      var h = project(HUB);
      var pulse = (time % 1800) / 1800;
      gctx.beginPath();
      gctx.arc(h.x, h.y, 5 + pulse * 16, 0, Math.PI * 2);
      gctx.strokeStyle = "rgba(195, 32, 48, " + (0.6 * (1 - pulse)) + ")";
      gctx.lineWidth = 2;
      gctx.stroke();
      gctx.beginPath();
      gctx.arc(h.x, h.y, 5, 0, Math.PI * 2);
      gctx.fillStyle = "#c32030";
      gctx.fill();

      Object.keys(DESKS).forEach(function (k) { deskMarker(DESKS[k], k === activeDesk, time); });

      if (pin) {
        pin.style.transform = "translate(" + h.x + "px," + h.y + "px)";
        pin.style.opacity = h.z > 0.1 ? 1 : 0;
      }
    }

    /* (Dec 2026) a calmer, engraved-map globe: no shaded ball or drop shadow,
       no spray of partner routes. A hairline outline and grid, the continents
       in even grey dots, and only the KL–desk routes (the active one in red). */
    function route2(a, b, t, active) {
      var dot = Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2]));
      var ang = Math.acos(dot);
      if (ang < 0.01) return;
      // var h = Math.min(0.12, 0.02 + ang * 0.07);
      var h = Math.min(0.4, 0.08 + ang * 0.28);   // (Dec 2026) same lift as the network routes
      gctx.save();
      gctx.lineCap = "round";
      gctx.lineWidth = active ? 1.6 : 1;
      gctx.strokeStyle = active ? "rgba(195, 32, 48, 0.9)" : "rgba(85, 88, 94, 0.45)";
      if (!active) gctx.setLineDash([3, 4]);
      gctx.beginPath();
      var drawing = false;
      for (var i = 0; i <= ARC_STEPS; i++) {
        var q = project(arcPoint(a, b, ang, i / ARC_STEPS, h));
        if (!onShow(q)) { drawing = false; continue; }
        if (drawing) gctx.lineTo(q.x, q.y); else { gctx.moveTo(q.x, q.y); drawing = true; }
      }
      gctx.stroke();
      gctx.restore();
      if (!active || reduceMotion) return;
      var pp = project(arcPoint(a, b, ang, (t * 0.9) % 1, h));
      if (!onShow(pp)) return;
      gctx.beginPath();
      gctx.arc(pp.x, pp.y, 2.4, 0, Math.PI * 2);
      gctx.fillStyle = "#c32030";
      gctx.fill();
    }
    // illustrative cities the firm works with (not a list of member firms)
    // (Dec 2026) spread round KL in every direction, so the grey routes fan out
    // instead of bunching up along the India and China Desk routes
    var CITIES_V2 = [
      [-6.2, 106.85], [14.6, 120.98], [13.44, 144.79], [35.68, 139.69], [-9.44, 147.18],
      [-18.14, 178.44], [-27.47, 153.03], [-33.87, 151.21], [-36.85, 174.76], [-37.81, 144.96],
      [-34.93, 138.6], [-31.95, 115.86], [-12.46, 130.84], [-20.16, 57.5], [-26.2, 28.05],
      [-1.29, 36.82], [4.18, 73.51], [25.2, 55.27], [24.71, 46.68], [41.01, 28.98],
      [51.51, -0.13], [43.24, 76.95], [55.76, 37.62]
    ];
    var CITIES = [
      [1.35, 103.82], [-6.2, 106.85], [13.75, 100.5], [22.32, 114.17], [35.68, 139.69],
      [37.57, 126.98], [-33.87, 151.21], [28.61, 77.21], [25.2, 55.27], [14.6, 120.98],
      [10.82, 106.63], [25.03, 121.57], [-31.95, 115.86], [6.93, 79.85], [23.81, 90.41],
      [-37.81, 144.96], [51.51, -0.13], [39.9, 116.4], [24.71, 46.68], [-36.85, 174.76]
    ].map(function (c) { return fromLatLon(c[0], c[1]); });
    CITIES = CITIES_V2.map(function (c) { return fromLatLon(c[0], c[1]); });  // the earlier list above is kept but no longer used
    function netRoute(a, b, t) {
      var dot = Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2]));
      var ang = Math.acos(dot);
      if (ang < 0.01) return;
      // var h = Math.min(0.14, 0.02 + ang * 0.08);
      var h = Math.min(0.4, 0.08 + ang * 0.28);   // (Dec 2026) higher arcs, so the routes lift off the globe
      gctx.lineWidth = 0.9;
      gctx.lineCap = "round";
      gctx.strokeStyle = "rgba(85, 88, 94, 0.32)";
      gctx.beginPath();
      var drawing = false;
      for (var i = 0; i <= ARC_STEPS; i++) {
        var q = project(arcPoint(a, b, ang, i / ARC_STEPS, h));
        if (!onShow(q)) { drawing = false; continue; }
        if (drawing) gctx.lineTo(q.x, q.y); else { gctx.moveTo(q.x, q.y); drawing = true; }
      }
      gctx.stroke();
      if (reduceMotion) return;
      var pp = project(arcPoint(a, b, ang, (t * 0.5) % 1, h));
      if (!onShow(pp)) return;
      gctx.beginPath();
      gctx.arc(pp.x, pp.y, 1.6, 0, Math.PI * 2);
      gctx.fillStyle = "rgba(195, 32, 48, 0.65)";
      gctx.fill();
    }
    /* (Dec 2026, v3) Seen face-on, routes lifted off the sphere still look
       straight. So each route is drawn as a clear bow on screen, bending away
       from the middle of the globe, like a flight path on a printed map. */
    function bow(a, b) {
      var pa = project(a), pb = project(b);
      if (pa.z < 0.03 || pb.z < 0.03) return null;
      var mx = (pa.x + pb.x) / 2, my = (pa.y + pb.y) / 2;
      var dx = pb.x - pa.x, dy = pb.y - pa.y, len = Math.hypot(dx, dy);
      if (len < 2) return null;
      var nx = -dy / len, ny = dx / len;
      // bend outwards, away from the globe's centre
      if ((mx - size / 2) * nx + (my - size / 2) * ny < 0) { nx = -nx; ny = -ny; }
      var k = len * 0.3;
      return { a: pa, b: pb, c: { x: mx + nx * k, y: my + ny * k } };
    }
    function bowAt(w, u) {
      var v = 1 - u;
      return { x: v * v * w.a.x + 2 * v * u * w.c.x + u * u * w.b.x, y: v * v * w.a.y + 2 * v * u * w.c.y + u * u * w.b.y };
    }
    function bowRoute(a, b, t, style) {
      var w = bow(a, b);
      if (!w) return;
      gctx.save();
      gctx.lineCap = "round";
      if (style === "net") { gctx.lineWidth = 0.9; gctx.strokeStyle = "rgba(85, 88, 94, 0.34)"; }
      else if (style === "desk") { gctx.lineWidth = 1.7; gctx.strokeStyle = "rgba(195, 32, 48, 0.9)"; }
      else { gctx.lineWidth = 1; gctx.strokeStyle = "rgba(85, 88, 94, 0.5)"; gctx.setLineDash([3, 4]); }
      gctx.beginPath();
      gctx.moveTo(w.a.x, w.a.y);
      gctx.quadraticCurveTo(w.c.x, w.c.y, w.b.x, w.b.y);
      gctx.stroke();
      gctx.restore();
      if (reduceMotion || style === "idle") return;
      var p = bowAt(w, (t * (style === "desk" ? 0.9 : 0.5)) % 1);
      gctx.beginPath();
      gctx.arc(p.x, p.y, style === "desk" ? 2.4 : 1.6, 0, Math.PI * 2);
      gctx.fillStyle = style === "desk" ? "#c32030" : "rgba(195, 32, 48, 0.65)";
      gctx.fill();
    }
    /* (Dec 2026, v4) Routes as real 3D arcs fixed to the globe: they turn
       with it instead of reshaping. Each one rises well off the surface,
       gets thicker and darker as it climbs, and leaves a faint track on the
       ground below, so the height (and the 3D) reads clearly. */
    function route3(a, b, t, style) {
      var dot = Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2]));
      var ang = Math.acos(dot);
      if (ang < 0.01) return;
      var h = Math.min(0.26, 0.09 + ang * 0.3);   // high enough to read as 3D, low enough that far routes don't loop off the globe
      var i, pts = [], gr = [];
      for (i = 0; i <= ARC_STEPS; i++) {
        var u = i / ARC_STEPS;
        var q = project(arcPoint(a, b, ang, u, h)); q.v = onShow(q); q.u = Math.sin(Math.PI * u); pts.push(q);
        var g = project(arcPoint(a, b, ang, u, 0)); gr.push(g);
      }
      var desk = style === "desk", idle = style === "idle";
      // the ground track: where the route runs over the map
      gctx.save();
      gctx.lineWidth = 0.8;
      gctx.setLineDash([2, 3]);
      gctx.strokeStyle = desk ? "rgba(195, 32, 48, 0.28)" : "rgba(85, 88, 94, 0.16)";
      gctx.beginPath();
      var on = false;
      for (i = 0; i < gr.length; i++) {
        if (gr[i].z < 0) { on = false; continue; }
        if (on) gctx.lineTo(gr[i].x, gr[i].y); else { gctx.moveTo(gr[i].x, gr[i].y); on = true; }
      }
      gctx.stroke();
      gctx.restore();
      // the arc itself, segment by segment: thicker and stronger at its peak
      gctx.lineCap = "round";
      for (i = 1; i < pts.length; i++) {
        var p0 = pts[i - 1], p1 = pts[i];
        if (!p0.v || !p1.v) continue;
        var lift = (p0.u + p1.u) / 2, front = Math.max(0, Math.min(1, (p0.z + p1.z) / 2 + 0.4));
        gctx.beginPath();
        gctx.moveTo(p0.x, p0.y);
        gctx.lineTo(p1.x, p1.y);
        if (desk) {
          gctx.lineWidth = 1.2 + lift * 1.4;
          gctx.strokeStyle = "rgba(195, 32, 48, " + (0.55 + 0.4 * front) + ")";
        } else if (idle) {
          gctx.lineWidth = 0.8 + lift * 0.6;
          gctx.strokeStyle = "rgba(85, 88, 94, " + (0.25 + 0.3 * front) + ")";
        } else {
          gctx.lineWidth = 0.6 + lift * 0.9;
          gctx.strokeStyle = "rgba(85, 88, 94, " + (0.12 + 0.3 * front * (0.4 + lift)) + ")";
        }
        gctx.stroke();
      }
      if (reduceMotion || idle) return;
      var pp = project(arcPoint(a, b, ang, (t * (desk ? 0.9 : 0.5)) % 1, h));
      if (!onShow(pp)) return;
      gctx.beginPath();
      gctx.arc(pp.x, pp.y, desk ? 2.6 : 1.7, 0, Math.PI * 2);
      gctx.fillStyle = desk ? "#c32030" : "rgba(195, 32, 48, 0.7)";
      gctx.fill();
    }
    function graticule() {
      gctx.strokeStyle = "rgba(85, 88, 94, 0.13)";
      gctx.lineWidth = 0.8;
      var lines = [], la, lo, s;
      for (la = -60; la <= 60; la += 30) { s = []; for (lo = -180; lo <= 180; lo += 4) s.push([la, lo]); lines.push(s); }
      for (lo = -180; lo < 180; lo += 30) { s = []; for (la = -88; la <= 88; la += 4) s.push([la, lo]); lines.push(s); }
      lines.forEach(function (seg) {
        gctx.beginPath();
        var drawing = false;
        seg.forEach(function (ll) {
          var q = project(fromLatLon(ll[0], ll[1]));
          if (q.z < 0) { drawing = false; return; }
          if (drawing) gctx.lineTo(q.x, q.y); else { gctx.moveTo(q.x, q.y); drawing = true; }
        });
        gctx.stroke();
      });
    }
    function frame2(time) {
      requestAnimationFrame(frame2);
      if (!visible || !size) return;
      if (activeDesk && time - lastUserSpin > 4000) {
        var goal = DESKS[activeDesk].focusY;
        var diff = Math.atan2(Math.sin(goal - rotY), Math.cos(goal - rotY));
        rotY += reduceMotion ? diff : diff * 0.04;
        targetX = DESKS[activeDesk].focusX;
      } else {
        rotY -= (reduceMotion ? 0 : 0.0012) + dragV;
      }
      dragV *= 0.94;
      rotX += (targetX - rotX) * 0.05;

      gctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      gctx.clearRect(0, 0, size, size);
      var R = size * 0.44;

      // the disc: barely there, a hairline edge
      gctx.beginPath();
      gctx.arc(size / 2, size / 2, R, 0, Math.PI * 2);
      gctx.fillStyle = "rgba(255, 255, 255, 0.55)";
      gctx.fill();
      gctx.strokeStyle = "rgba(85, 88, 94, 0.32)";
      gctx.lineWidth = 1;
      gctx.stroke();

      graticule();

      // continents, even grey dots that fade only at the edge
      gctx.fillStyle = "#6b6e74";
      for (var l = 0; l < LAND.length; l++) {
        var q = project(LAND[l]);
        if (q.z < 0.02) continue;
        gctx.globalAlpha = Math.min(1, q.z * 3) * 0.8;
        gctx.beginPath();
        gctx.arc(q.x, q.y, 1.25, 0, Math.PI * 2);
        gctx.fill();
      }
      gctx.globalAlpha = 1;

      var t = time / 2600;
      // the wider network: fine grey routes to cities across the region
      // for (var c2 = 0; c2 < CITIES.length; c2++) netRoute(HUB, CITIES[c2], t + c2 * 0.173);
      // for (var c2 = 0; c2 < CITIES.length; c2++) bowRoute(HUB, CITIES[c2], t + c2 * 0.173, "net");
      for (var c2 = 0; c2 < CITIES.length; c2++) route3(HUB, CITIES[c2], t + c2 * 0.173, "net");
      CITIES.forEach(function (cp) {
        var p = project(cp);
        if (p.z < 0.05) return;
        gctx.beginPath();
        gctx.arc(p.x, p.y, 2.2, 0, Math.PI * 2);
        gctx.fillStyle = "#fff";
        gctx.fill();
        gctx.lineWidth = 1.2;
        gctx.strokeStyle = "rgba(85, 88, 94, 0.8)";
        gctx.stroke();
      });
      // Object.keys(DESKS).forEach(function (k) { if (k !== activeDesk) route2(HUB, DESKS[k].pos, t, false); });
      // if (activeDesk) route2(HUB, DESKS[activeDesk].pos, t, true);
      // Object.keys(DESKS).forEach(function (k) { if (k !== activeDesk) bowRoute(HUB, DESKS[k].pos, t, "idle"); });
      // if (activeDesk) bowRoute(HUB, DESKS[activeDesk].pos, t, "desk");
      Object.keys(DESKS).forEach(function (k) { if (k !== activeDesk) route3(HUB, DESKS[k].pos, t, "idle"); });
      if (activeDesk) route3(HUB, DESKS[activeDesk].pos, t, "desk");

      // desk markers: small rings, the active one red
      Object.keys(DESKS).forEach(function (k) {
        var d = DESKS[k], p = project(d.pos), on = k === activeDesk;
        if (d.pin) {
          d.pin.style.transform = "translate(" + p.x + "px," + p.y + "px)";
          d.pin.style.opacity = p.z > 0.12 ? (on ? 1 : 0.85) : 0;
          d.pin.classList.toggle("is-on", on);
        }
        if (p.z < 0) return;
        gctx.beginPath();
        gctx.arc(p.x, p.y, on ? 4 : 3, 0, Math.PI * 2);
        gctx.fillStyle = "#fff";
        gctx.fill();
        gctx.lineWidth = 1.6;
        gctx.strokeStyle = on ? "#c32030" : "#6b6e74";
        gctx.stroke();
      });

      // Kuala Lumpur: a solid red point with a white edge
      var hb = project(HUB);
      gctx.beginPath();
      gctx.arc(hb.x, hb.y, 5, 0, Math.PI * 2);
      gctx.fillStyle = "#c32030";
      gctx.fill();
      gctx.lineWidth = 2;
      gctx.strokeStyle = "#fff";
      gctx.stroke();
      if (pin) {
        pin.style.transform = "translate(" + hb.x + "px," + hb.y + "px)";
        pin.style.opacity = hb.z > 0.1 ? 1 : 0;
      }
    }

    /* ---------- (Dec 2026) Globe v5: premium, minimal ----------
       Palette only: #c32030, #ecedec, #cecbcc, #959897, #757575, #ffffff.
       A softly lit sphere with a fine grid, lighter land, seven quiet grey
       routes, the two desk routes in red, and labels tied to their points
       by a thin leader line. */
    var NET5 = [
      [51.51, -0.13],   // London
      [25.2, 55.27],    // Dubai
      [-26.2, 28.05],   // Johannesburg
      [-31.95, 115.86], // Perth
      [-33.87, 151.21], // Sydney
      [-36.85, 174.76], // Auckland
      [35.68, 139.69]   // Tokyo
    ].map(function (c) { return fromLatLon(c[0], c[1]); });
    // where each label sits from its point (px), and which corner meets the leader
    var LABEL5 = {
      kl:    { dx: -22, dy: 22,  ax: "-100%", ay: "0" },
      india: { dx: -20, dy: -20, ax: "-100%", ay: "-100%" },
      china: { dx: 20,  dy: -20, ax: "0",     ay: "-100%" }
    };
    function arc5(a, b, t, kind) {
      var dot = Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2]));
      var ang = Math.acos(dot);
      if (ang < 0.01) return;
      var h = Math.min(0.13, 0.04 + ang * 0.12);   // a gentle rise that still hugs the globe
      var red = kind !== "net", strong = kind === "active";
      gctx.lineCap = "round";
      var prev = null;
      for (var i = 0; i <= 48; i++) {
        var u = i / 48;
        var q = project(arcPoint(a, b, ang, u, h));
        q.v = onShow(q);
        if (prev && prev.v && q.v) {
          var fade = Math.max(0.15, Math.min(1, (prev.z + q.z) / 2 + 0.5));
          gctx.beginPath();
          gctx.moveTo(prev.x, prev.y);
          gctx.lineTo(q.x, q.y);
          gctx.lineWidth = strong ? 1.8 : red ? 1.2 : 0.9;
          gctx.strokeStyle = strong ? "rgba(195, 32, 48, " + (0.9 * fade) + ")"
            : red ? "rgba(195, 32, 48, " + (0.4 * fade) + ")"
            : "rgba(149, 152, 151, " + (0.55 * fade) + ")";
          gctx.stroke();
        }
        prev = q;
      }
      if (!strong || reduceMotion) return;
      var pp = project(arcPoint(a, b, ang, (t * 0.8) % 1, h));
      if (!onShow(pp)) return;
      gctx.beginPath();
      gctx.arc(pp.x, pp.y, 2.4, 0, Math.PI * 2);
      gctx.fillStyle = "#c32030";
      gctx.fill();
    }
    function grid5() {
      gctx.lineWidth = 0.7;
      var la, lo, s, lines = [];
      for (la = -60; la <= 60; la += 30) { s = []; for (lo = -180; lo <= 180; lo += 3) s.push([la, lo]); lines.push(s); }
      for (lo = -180; lo < 180; lo += 30) { s = []; for (la = -90; la <= 90; la += 3) s.push([la, lo]); lines.push(s); }
      lines.forEach(function (seg) {
        var prev = null;
        seg.forEach(function (ll) {
          var q = project(fromLatLon(ll[0], ll[1]));
          if (prev && prev.z > 0 && q.z > 0) {
            gctx.beginPath();
            gctx.moveTo(prev.x, prev.y);
            gctx.lineTo(q.x, q.y);
            gctx.strokeStyle = "rgba(206, 203, 204, " + (0.25 + 0.45 * Math.min(prev.z, q.z)) + ")";
            gctx.stroke();
          }
          prev = q;
        });
      });
    }
    function placeLabel(el, p, key, show) {
      if (!el) return;
      var L = LABEL5[key];
      // el.style.transform = "translate(" + (p.x + L.dx) + "px," + (p.y + L.dy) + "px) translate(" + L.ax + "," + L.ay + ")";
      // kept inside the globe's box, so labels are never cut off on phones
      var w = el.offsetWidth, hgt = el.offsetHeight;
      var left = p.x + L.dx - (L.ax === "-100%" ? w : 0), top = p.y + L.dy - (L.ay === "-100%" ? hgt : 0);
      left = Math.max(2, Math.min(size - w - 2, left));
      el.style.transform = "translate(" + left + "px," + top + "px)";
      el.style.opacity = show ? 1 : 0;
      if (!show) return;
      // the leader: from the edge of the point to the label's corner
      var len = Math.hypot(L.dx, L.dy), ux = L.dx / len, uy = L.dy / len;
      gctx.beginPath();
      gctx.moveTo(p.x + ux * 7, p.y + uy * 7);
      // end the leader at the label's nearest corner (it may have been nudged inwards)
      var ex = Math.max(left, Math.min(left + w, p.x + L.dx)), ey = p.y + L.dy;
      gctx.lineTo(ex, ey);
      gctx.lineWidth = 1;
      gctx.strokeStyle = key === "kl" ? "rgba(195, 32, 48, 0.75)" : "rgba(117, 117, 117, 0.7)";
      gctx.stroke();
    }
    function frame5(time) {
      requestAnimationFrame(frame5);
      if (!visible || !size) return;
      if (activeDesk && time - lastUserSpin > 4000) {
        var goal = DESKS[activeDesk].focusY;
        var diff = Math.atan2(Math.sin(goal - rotY), Math.cos(goal - rotY));
        rotY += reduceMotion ? diff : diff * 0.035;
        targetX = DESKS[activeDesk].focusX;
      } else {
        rotY -= (reduceMotion ? 0 : 0.001) + dragV;
      }
      dragV *= 0.94;
      rotX += (targetX - rotX) * 0.05;

      gctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      gctx.clearRect(0, 0, size, size);
      var R = size * 0.44, cx0 = size / 2, cy0 = size / 2;

      // the sphere: lit from the upper left, a soft shadow below
      gctx.save();
      gctx.shadowColor = "rgba(117, 117, 117, 0.22)";
      gctx.shadowBlur = size * 0.06;
      gctx.shadowOffsetY = size * 0.025;
      var lg = gctx.createRadialGradient(cx0 - R * 0.35, cy0 - R * 0.4, R * 0.05, cx0, cy0, R);
      lg.addColorStop(0, "#ffffff");
      lg.addColorStop(0.6, "#ecedec");
      lg.addColorStop(1, "#cecbcc");
      gctx.beginPath();
      gctx.arc(cx0, cy0, R, 0, Math.PI * 2);
      gctx.fillStyle = lg;
      gctx.fill();
      gctx.restore();

      grid5();

      // land: every other point, small and light, fading towards the edge
      gctx.fillStyle = "#959897";
      for (var l = 0; l < LAND.length; l++) {
        var q = project(LAND[l]);
        if (q.z < 0.04) continue;
        gctx.globalAlpha = Math.min(1, q.z * 2.2) * 0.55;
        gctx.beginPath();
        gctx.arc(q.x, q.y, 1, 0, Math.PI * 2);
        gctx.fill();
      }
      gctx.globalAlpha = 1;

      // a fine rim and a soft highlight keep the edge crisp
      gctx.beginPath();
      gctx.arc(cx0, cy0, R, 0, Math.PI * 2);
      gctx.lineWidth = 1;
      gctx.strokeStyle = "rgba(149, 152, 151, 0.55)";
      gctx.stroke();

      var t = time / 2600;
      NET5.forEach(function (c) { arc5(HUB, c, t, "net"); });
      Object.keys(DESKS).forEach(function (k) { if (k !== activeDesk) arc5(HUB, DESKS[k].pos, t, "desk"); });
      if (activeDesk) arc5(HUB, DESKS[activeDesk].pos, t, "active");

      // secondary cities: small grey points sitting on the surface
      NET5.forEach(function (c) {
        var p = project(c);
        if (p.z < 0.05) return;
        gctx.beginPath();
        gctx.arc(p.x, p.y, 2.2, 0, Math.PI * 2);
        gctx.fillStyle = "#757575";
        gctx.globalAlpha = Math.min(1, p.z * 2);
        gctx.fill();
        gctx.globalAlpha = 1;
      });

      // desk markers: white with a red ring, a touch smaller than KL
      Object.keys(DESKS).forEach(function (k) {
        var d = DESKS[k], p = project(d.pos), on = k === activeDesk;
        if (p.z > 0) {
          gctx.beginPath();
          gctx.arc(p.x, p.y, on ? 4 : 3.4, 0, Math.PI * 2);
          gctx.fillStyle = "#ffffff";
          gctx.fill();
          gctx.lineWidth = 1.6;
          gctx.strokeStyle = on ? "#c32030" : "rgba(195, 32, 48, 0.6)";
          gctx.stroke();
        }
        if (d.pin) d.pin.classList.toggle("is-on", on);
        placeLabel(d.pin, p, k, p.z > 0.15);
      });

      // Kuala Lumpur: the focal point, with a quiet halo
      var hb = project(HUB);
      if (hb.z > 0) {
        gctx.beginPath();
        gctx.arc(hb.x, hb.y, 11, 0, Math.PI * 2);
        gctx.fillStyle = "rgba(195, 32, 48, 0.12)";
        gctx.fill();
        gctx.beginPath();
        gctx.arc(hb.x, hb.y, 5.5, 0, Math.PI * 2);
        gctx.fillStyle = "#c32030";
        gctx.fill();
        gctx.lineWidth = 2;
        gctx.strokeStyle = "#ffffff";
        gctx.stroke();
      }
      placeLabel(pin, hb, "kl", hb.z > 0.1);
    }

    /* ---------- (Dec 2026) Globe v6: an extensive network ----------
       Same globe, labels and palette as v5, with the network filled out:
       about 40 cities on every continent, a fine grey route from KL to
       each, lighter links between cities, and small nodes everywhere. */
    var CITY6 = [
      // Asia-Pacific
      [1.35, 103.82], [-6.2, 106.85], [13.75, 100.5], [10.82, 106.63], [14.6, 120.98],
      [22.32, 114.17], [25.03, 121.57], [37.57, 126.98], [35.68, 139.69], [34.69, 135.5],
      [-33.87, 151.21], [-37.81, 144.96], [-31.95, 115.86], [-27.47, 153.03], [-36.85, 174.76],
      // South Asia and Central Asia
      [6.93, 79.85], [23.81, 90.41], [24.86, 67.0], [12.97, 77.59], [43.24, 76.95],
      // Middle East and Africa
      [25.2, 55.27], [25.29, 51.53], [24.71, 46.68], [41.01, 28.98], [30.04, 31.24],
      [-1.29, 36.82], [-26.2, 28.05], [6.52, 3.38],
      // Europe
      [51.51, -0.13], [48.86, 2.35], [50.11, 8.68], [52.37, 4.9], [47.37, 8.54],
      [40.42, -3.7], [45.46, 9.19], [59.33, 18.07],
      // the Americas
      [40.71, -74.0], [43.65, -79.38], [41.88, -87.63], [37.77, -122.42], [-23.55, -46.63]
    ].map(function (c) { return fromLatLon(c[0], c[1]); });
    // links between cities (by index above), suggesting the wider network
    var LINK6 = [
      [28, 36], [28, 20], [29, 30], [30, 31], [28, 33], [36, 39], [36, 37], [36, 40],
      [8, 39], [8, 5], [5, 6], [0, 10], [0, 1], [20, 21], [20, 23], [23, 28],
      [26, 25], [25, 20], [10, 14], [11, 13], [17, 20], [32, 34], [2, 3], [7, 8]
    ];
    function arc6(a, b, t, kind, seed) {
      var dot = Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2]));
      var ang = Math.acos(dot);
      if (ang < 0.01) return;
      var link = kind === "link", red = kind === "desk" || kind === "active", strong = kind === "active";
      // longer routes climb higher; a little variety so they don't stack up
      var h = link ? Math.min(0.12, 0.03 + ang * 0.08)
        : red ? Math.min(0.13, 0.04 + ang * 0.12)
        : Math.min(0.2, 0.05 + ang * (0.11 + 0.03 * ((seed * 7) % 3)));
      var steps = ang > 1.2 ? 64 : 44;
      gctx.lineCap = "round";
      var prev = null;
      for (var i = 0; i <= steps; i++) {
        var q = project(arcPoint(a, b, ang, i / steps, h));
        q.v = onShow(q);
        if (prev && prev.v && q.v) {
          var fade = Math.max(0.08, Math.min(1, (prev.z + q.z) / 2 + 0.55));
          // routes heading round the back fade out just past the rim instead of trailing off the globe
          var off = Math.hypot(q.x - size / 2, q.y - size / 2) / (size * 0.44);
          if (off > 1) fade *= Math.max(0, 1 - (off - 1) / 0.1);
          if (fade <= 0.01) { prev = q; continue; }
          gctx.beginPath();
          gctx.moveTo(prev.x, prev.y);
          gctx.lineTo(q.x, q.y);
          if (strong) { gctx.lineWidth = 1.7; gctx.strokeStyle = "rgba(195, 32, 48, " + (0.92 * fade) + ")"; }
          else if (red) { gctx.lineWidth = 1.2; gctx.strokeStyle = "rgba(195, 32, 48, " + (0.5 * fade) + ")"; }
          else if (link) { gctx.lineWidth = 0.6; gctx.strokeStyle = "rgba(206, 203, 204, " + (0.85 * fade) + ")"; }
          else { gctx.lineWidth = 0.75; gctx.strokeStyle = "rgba(149, 152, 151, " + (0.5 * fade) + ")"; }
          gctx.stroke();
        }
        prev = q;
      }
      // a few light pulses travel the network; the active desk route carries a red one
      if (reduceMotion || link || kind === "desk") return;
      if (!strong && seed % 4) return;
      var pp = project(arcPoint(a, b, ang, (t * (strong ? 0.8 : 0.35) + seed * 0.21) % 1, h));
      if (!onShow(pp)) return;
      if (Math.hypot(pp.x - size / 2, pp.y - size / 2) > size * 0.44) return;  // no pulses floating off the globe
      gctx.beginPath();
      gctx.arc(pp.x, pp.y, strong ? 2.4 : 1.5, 0, Math.PI * 2);
      gctx.fillStyle = strong ? "#c32030" : "rgba(195, 32, 48, 0.55)";
      gctx.fill();
    }
    function grid6() {
      var la, lo, s, lines = [];
      for (la = -75; la <= 75; la += 15) { s = []; for (lo = -180; lo <= 180; lo += 3) s.push([la, lo]); lines.push([s, la % 30 === 0]); }
      for (lo = -180; lo < 180; lo += 15) { s = []; for (la = -90; la <= 90; la += 3) s.push([la, lo]); lines.push([s, lo % 30 === 0]); }
      lines.forEach(function (it) {
        var prev = null, major = it[1];
        gctx.lineWidth = major ? 0.75 : 0.5;
        it[0].forEach(function (ll) {
          var q = project(fromLatLon(ll[0], ll[1]));
          if (prev && prev.z > 0 && q.z > 0) {
            gctx.beginPath();
            gctx.moveTo(prev.x, prev.y);
            gctx.lineTo(q.x, q.y);
            gctx.strokeStyle = "rgba(149, 152, 151, " + ((major ? 0.16 : 0.08) + (major ? 0.22 : 0.1) * Math.min(prev.z, q.z)) + ")";
            gctx.stroke();
          }
          prev = q;
        });
      });
    }
    function frame6(time) {
      requestAnimationFrame(frame6);
      if (!visible || !size) return;
      if (activeDesk && time - lastUserSpin > 4000) {
        var goal = DESKS[activeDesk].focusY;
        var diff = Math.atan2(Math.sin(goal - rotY), Math.cos(goal - rotY));
        rotY += reduceMotion ? diff : diff * 0.035;
        targetX = DESKS[activeDesk].focusX;
      } else {
        rotY -= (reduceMotion ? 0 : 0.001) + dragV;
      }
      dragV *= 0.94;
      rotX += (targetX - rotX) * 0.05;

      gctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      gctx.clearRect(0, 0, size, size);
      var R = size * 0.44, cx0 = size / 2, cy0 = size / 2;

      // the sphere: lit from the upper left, deeper grey at the edge, soft shadow below
      gctx.save();
      gctx.shadowColor = "rgba(117, 117, 117, 0.28)";
      gctx.shadowBlur = size * 0.07;
      gctx.shadowOffsetY = size * 0.03;
      var lg = gctx.createRadialGradient(cx0 - R * 0.38, cy0 - R * 0.42, R * 0.04, cx0, cy0, R);
      lg.addColorStop(0, "#ffffff");
      lg.addColorStop(0.5, "#ecedec");
      lg.addColorStop(0.85, "#d9d8d8");
      lg.addColorStop(1, "#cecbcc");
      gctx.beginPath();
      gctx.arc(cx0, cy0, R, 0, Math.PI * 2);
      gctx.fillStyle = lg;
      gctx.fill();
      gctx.restore();

      grid6();

      // land: fine dots in dark grey that fade towards the edge
      gctx.fillStyle = "#757575";
      for (var l = 0; l < LAND.length; l++) {
        var q = project(LAND[l]);
        if (q.z < 0.03) continue;
        gctx.globalAlpha = Math.min(1, q.z * 2.4) * 0.6;
        gctx.beginPath();
        gctx.arc(q.x, q.y, 1.05, 0, Math.PI * 2);
        gctx.fill();
      }
      gctx.globalAlpha = 1;

      gctx.beginPath();
      gctx.arc(cx0, cy0, R, 0, Math.PI * 2);
      gctx.lineWidth = 1;
      gctx.strokeStyle = "rgba(117, 117, 117, 0.45)";
      gctx.stroke();

      var t = time / 2600;
      // background layer: links between cities, then KL's routes to every city
      LINK6.forEach(function (pr, i) { arc6(CITY6[pr[0]], CITY6[pr[1]], t, "link", i); });
      CITY6.forEach(function (c, i) { arc6(HUB, c, t, "net", i); });
      Object.keys(DESKS).forEach(function (k) { if (k !== activeDesk) arc6(HUB, DESKS[k].pos, t, "desk", 0); });
      if (activeDesk) arc6(HUB, DESKS[activeDesk].pos, t, "active", 0);

      // city nodes: small grey points with a fine white edge, sitting on the surface
      CITY6.forEach(function (c) {
        var p = project(c);
        if (p.z < 0.04) return;
        gctx.globalAlpha = Math.min(1, p.z * 2.2);
        gctx.beginPath();
        gctx.arc(p.x, p.y, 2.1, 0, Math.PI * 2);
        gctx.fillStyle = "#757575";
        gctx.fill();
        gctx.lineWidth = 1;
        gctx.strokeStyle = "#ffffff";
        gctx.stroke();
      });
      gctx.globalAlpha = 1;

      // desks: small red markers
      Object.keys(DESKS).forEach(function (k) {
        var d = DESKS[k], p = project(d.pos), on = k === activeDesk;
        if (p.z > 0) {
          gctx.beginPath();
          gctx.arc(p.x, p.y, on ? 4.2 : 3.6, 0, Math.PI * 2);
          gctx.fillStyle = on ? "#c32030" : "#ffffff";
          gctx.fill();
          gctx.lineWidth = 1.6;
          gctx.strokeStyle = on ? "#ffffff" : "#c32030";
          gctx.stroke();
        }
        if (d.pin) d.pin.classList.toggle("is-on", on);
        placeLabel(d.pin, p, k, p.z > 0.15);
      });

      // Kuala Lumpur: the focal point
      var hb = project(HUB);
      if (hb.z > 0) {
        gctx.beginPath();
        gctx.arc(hb.x, hb.y, 12, 0, Math.PI * 2);
        gctx.fillStyle = "rgba(195, 32, 48, 0.14)";
        gctx.fill();
        gctx.beginPath();
        gctx.arc(hb.x, hb.y, 6, 0, Math.PI * 2);
        gctx.fillStyle = "#c32030";
        gctx.fill();
        gctx.lineWidth = 2;
        gctx.strokeStyle = "#ffffff";
        gctx.stroke();
      }
      placeLabel(pin, hb, "kl", hb.z > 0.1);
    }

    // gentle drag to spin
    var lastX = null;
    globe.addEventListener("pointerdown", function (e) { lastX = e.clientX; lastUserSpin = performance.now(); globe.setPointerCapture(e.pointerId); });
    globe.addEventListener("pointermove", function (e) {
      if (lastX !== null) { dragV = (e.clientX - lastX) * 0.0012; lastX = e.clientX; lastUserSpin = performance.now(); }
    });
    globe.addEventListener("pointerup", function () { lastX = null; });

    // desk cards: cycle on their own; hover, focus or tap picks one
    var deskCards = Array.prototype.slice.call(document.querySelectorAll(".nd-card"));
    var deskOrder = deskCards.map(function (c) { return c.dataset.desk; });
    var deskTimer = null, deskHold = false;
    function setDesk(k) {
      activeDesk = k;
      lastUserSpin = -1e9;
      deskCards.forEach(function (c) { c.classList.toggle("is-active", c.dataset.desk === k); });
    }
    function cycleDesks() {
      clearInterval(deskTimer);
      if (reduceMotion) return;
      deskTimer = setInterval(function () {
        if (deskHold || !visible) return;
        setDesk(deskOrder[(deskOrder.indexOf(activeDesk) + 1) % deskOrder.length]);
      }, 4500);
    }
    deskCards.forEach(function (c) {
      c.addEventListener("pointerenter", function () { deskHold = true; setDesk(c.dataset.desk); });
      c.addEventListener("pointerleave", function () { deskHold = false; cycleDesks(); });
      c.addEventListener("focus", function () { deskHold = true; setDesk(c.dataset.desk); });
      c.addEventListener("blur", function () { deskHold = false; cycleDesks(); });
    });
    cycleDesks();

    /* (17 Dec 2026) cleaner, corporate takes on the ORIGINAL globe, for comparison.
       Same shaded sphere, dotted continents and red routes from KL, but tidier:
       no ocean dot lattice, even land dots, fewer routes chosen so they fan out
       evenly, no pulsing ripples. Pick one with ?globe=a, ?globe=b or ?globe=c;
       without it the page shows the original globe. */
    // var GV = (location.search.match(/[?&]globe=([abc])/) || [])[1];
    // ?globe=z is the zoomed-in view (option C styling); &zoom=1 zooms option a, b or c
    // var GV = (location.search.match(/[?&]globe=([abcz])/) || [])[1];
    // (17 Dec 2026) the zoomed globe is now the default; ?globe=a/b/c shows the other options,
    // ?globe=orig the original globe
    var GVq = (location.search.match(/[?&]globe=(orig|[abcz])/) || [])[1];
    var GV = GVq === "orig" ? undefined : (GVq || "z");
    var GZOOM = GV === "z" || /[?&]zoom=1/.test(location.search);
    if (GV === "z") GV = "c";
    var GCFG = {
      a: { routes: 10, routeCol: "195,32,48", routeA: 0.22, routeW: 0.9, land: "#5f6267", landR: 1.9, grid: false, nodeRing: false, inactiveDesk: "dash", lowArc: false },
      b: { routes: 12, routeCol: "117,117,117", routeA: 0.30, routeW: 0.8, land: "#74777c", landR: 1.75, grid: true, nodeRing: false, inactiveDesk: "soft", lowArc: false },
      c: { routes: 14, routeCol: "149,152,151", routeA: 0.42, routeW: 0.75, land: "#6b6e73", landR: 1.6, grid: false, nodeRing: true, inactiveDesk: "dash", lowArc: true }
    }[GV];
    function latLonOf(p) { return [Math.asin(p[1]), Math.atan2(-p[2], p[0])]; }
    function angBetween(a, b) { return Math.acos(Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2]))); }
    var VNODES = [];
    if (GCFG) {
      // one partner node per compass sector round KL, alternating near / far, so routes fan out evenly
      var hl = latLonOf(HUB), sectors = GCFG.routes;
      for (var sct = 0; sct < sectors; sct++) {
        var want = sct % 2 ? 0.95 : 0.55, best = null, bestErr = 9;
        for (var li = 0; li < LAND.length; li += 3) {
          var cand2 = LAND[li], ll = latLonOf(cand2), d2 = angBetween(HUB, cand2);
          if (d2 < 0.3 || d2 > 1.25) continue;
          var dl = ll[1] - hl[1];
          var brg = Math.atan2(Math.sin(dl) * Math.cos(ll[0]), Math.cos(hl[0]) * Math.sin(ll[0]) - Math.sin(hl[0]) * Math.cos(ll[0]) * Math.cos(dl));
          var sec = Math.floor(((brg + Math.PI * 2) % (Math.PI * 2)) / (Math.PI * 2) * sectors);
          if (sec !== sct) continue;
          var tooClose = Object.keys(DESKS).some(function (k) { return angBetween(DESKS[k].pos, cand2) < 0.18; });
          if (tooClose) continue;
          var err = Math.abs(d2 - want);
          if (err < bestErr) { bestErr = err; best = cand2; }
        }
        if (best) VNODES.push(best);
      }
      globe.parentElement.classList.add("globe-v", "globe-v-" + GV);
      if (GZOOM) {
        // a much bigger sphere whose top edge curves across the top of the frame; it turns to hold
        // the KL / India / China triangle in the middle, the rest of the world runs off and fades
        // GZ = 2.1; gOffY = 0.5;  (v1: cropped and faded, dropped)
        GZ = 0.78; gOffY = 0;   // the whole globe, large and behind the section; it zooms in on scroll (see frameV)
        globe.parentElement.classList.add("globe-z");
        var fv = [HUB[0] + DESKS.india.pos[0] + DESKS.china.pos[0], HUB[1] + DESKS.india.pos[1] + DESKS.china.pos[1], HUB[2] + DESKS.india.pos[2] + DESKS.china.pos[2]];
        var fl = Math.hypot(fv[0], fv[1], fv[2]); fv = [fv[0] / fl, fv[1] / fl, fv[2] / fl];
        var zFocusY = Math.atan2(fv[0], fv[2]);
        var zz = fv[0] * Math.sin(zFocusY) + fv[2] * Math.cos(zFocusY);
        var want = (gOffY) / (0.44 * GZ) * 0.92;   // how far above the sphere's centre the triangle sits
        var M = Math.hypot(fv[1], zz), phi = Math.atan2(zz, fv[1]);
        var rxA = Math.acos(Math.min(1, want / M)) - phi, rxB = -Math.acos(Math.min(1, want / M)) - phi;
        var zFocusX = (fv[1] * Math.sin(rxA) + zz * Math.cos(rxA)) > 0 ? rxA : rxB;
        Object.keys(DESKS).forEach(function (k) { DESKS[k].focusY = zFocusY; DESKS[k].focusX = zFocusX; });
        rotY = zFocusY; rotX = targetX = zFocusX;
      }
    }
    function vArc(a, b, style, t) {
      var ang = angBetween(a, b);
      if (ang < 0.01) return;
      var h = GCFG.lowArc ? Math.min(0.09, 0.02 + ang * 0.05) : Math.min(0.14, 0.03 + ang * 0.08);
      var pts = [];
      for (var i = 0; i <= ARC_STEPS; i++) { var pr = project(arcPoint(a, b, ang, i / ARC_STEPS, h)); pr.v = onShow(pr); pts.push(pr); }
      gctx.save();
      gctx.lineCap = "round";
      // (17 Dec 2026) thicker lines on the zoomed globe
      if (style === "active") { gctx.lineWidth = GZOOM ? 3 : 2; gctx.strokeStyle = "#c32030"; }
      else if (style === "dash") { gctx.lineWidth = GZOOM ? 1.8 : 1.2; gctx.strokeStyle = "rgba(117,117,117,0.55)"; gctx.setLineDash([3, 4]); }
      else if (style === "soft") { gctx.lineWidth = 1.3; gctx.strokeStyle = "rgba(195,32,48,0.4)"; }
      else { gctx.lineWidth = GCFG.routeW; gctx.strokeStyle = "rgba(" + GCFG.routeCol + "," + GCFG.routeA + ")"; }
      gctx.beginPath();
      var drawing = false;
      for (var k = 0; k < pts.length; k++) {
        var q = pts[k];
        if (!q.v) { drawing = false; continue; }
        if (drawing) gctx.lineTo(q.x, q.y); else { gctx.moveTo(q.x, q.y); drawing = true; }
      }
      gctx.stroke();
      gctx.restore();
      if (style === "active" && !reduceMotion) {
        // one small dot travelling KL → desk
        // var pp = project(arcPoint(a, b, ang, (t * 0.9) % 1, h));
        var pp = project(arcPoint(a, b, ang, GZOOM ? (t * 0.6) % 1 : (t * 0.9) % 1, h));
        if (onShow(pp)) { gctx.beginPath(); gctx.arc(pp.x, pp.y, GZOOM ? 3.6 : 3, 0, Math.PI * 2); gctx.fillStyle = "#c32030"; gctx.fill(); }
      }
    }
    function vGrid() {
      gctx.save();
      gctx.strokeStyle = "rgba(117,120,126,0.13)";
      gctx.lineWidth = 0.7;
      function line(ptsFn) {
        gctx.beginPath(); var on = false;
        for (var s = 0; s <= 72; s++) { var q = project(ptsFn(s / 72)); if (q.z < 0) { on = false; continue; } if (on) gctx.lineTo(q.x, q.y); else { gctx.moveTo(q.x, q.y); on = true; } }
        gctx.stroke();
      }
      for (var lat = -60; lat <= 60; lat += 30) line(function (u) { return fromLatLon(lat, u * 360 - 180); });
      for (var lon = -180; lon < 180; lon += 30) line(function (u) { return fromLatLon(u * 180 - 90, lon); });
      gctx.restore();
    }
    var zP = 0;
    /* (17 Dec 2026) the zoomed globe's network: routes from KL to cities on every continent
       (illustrative, not a list of member firms). Long routes rise high off the surface, so the
       ones to Europe, Africa and the Americas arch out past the globe's edge, showing reach
       beyond what faces you. Each route fades from Skrine red at KL to grey at the far end;
       a few city-to-city links suggest the wider web; small lights travel outwards from KL. */
/* (v2, replaced by the even fan below)
    // (v2) fewer cities, spread round the compass so routes don't bunch towards Europe
    var ZCITY = [[51.51,-0.13],[25.2,55.27],[-1.29,36.82],[-26.2,28.05],[40.71,-74.01],[37.77,-122.42],[-23.55,-46.63],
      [35.68,139.69],[37.57,126.98],[22.32,114.17],[1.35,103.82],[-6.21,106.85],[14.6,120.98],[13.76,100.5],
      [23.81,90.41],[6.93,79.86],[-33.87,151.21],[-36.85,174.76],[-31.95,115.86],[43.24,76.89]].map(function (c) { return fromLatLon(c[0], c[1]); });
    var ZLINK = [[0,4],[0,1],[1,2],[2,3],[7,5],[9,7],[8,9],[16,17],[18,16],[12,9],[14,15],[19,0]];
*/
    // (v3) routes spaced evenly round KL: one per 20° of compass bearing, ending on land, with
    // reach alternating short / middle / long so neither the near nor the far ring is crowded.
    var ZCITY = [], ZLINK = [];
    (function () {
      var hl = latLonOf(HUB), SECT = 18, reach = [0.55, 1.05, 1.7];
      for (var sc = 0; sc < SECT; sc++) {
        var want = reach[sc % 3], best = null, bestErr = 9;
        // first look near the middle of the sector; over open ocean, accept any land in the sector
        for (var pass = 0; pass < 2 && !best; pass++)
        for (var li = 0; li < LAND.length; li += 2) {
          var c = LAND[li], d = angBetween(HUB, c);
          if (d < 0.35 || d > 2.3) continue;
          if (angBetween(DESKS.india.pos, c) < 0.3 || angBetween(DESKS.china.pos, c) < 0.3) continue;
          var ll = latLonOf(c), dl = ll[1] - hl[1];
          var brg = Math.atan2(Math.sin(dl) * Math.cos(ll[0]), Math.cos(hl[0]) * Math.sin(ll[0]) - Math.sin(hl[0]) * Math.cos(ll[0]) * Math.cos(dl));
          var b = ((brg + Math.PI * 2) % (Math.PI * 2)) / (Math.PI * 2) * SECT;
          if (Math.abs(b - (sc + 0.5)) > (pass ? 0.5 : 0.35)) continue;   // keep to the middle of its sector, so gaps stay even
          var err = Math.abs(d - want);
          if (err < bestErr) { bestErr = err; best = c; }
        }
        if (best) ZCITY.push(best);
      }
      // a few faint city-to-city links between the outer ends, away from the desks
      for (var i = 0; i < ZCITY.length; i += 3) {
        var j = (i + 2) % ZCITY.length;
        if (angBetween(HUB, ZCITY[i]) > 0.9 && angBetween(HUB, ZCITY[j]) > 0.9) ZLINK.push([i, j]);
      }
    })();
    function zPath(a, b, h) {
      var ang = angBetween(a, b), pts = [];
      for (var i = 0; i <= 48; i++) { var pr = project(arcPoint(a, b, ang, i / 48, h)); pr.v = onShow(pr); pr.u = i / 48; pts.push(pr); }
      return pts;
    }
    function zNetwork(t) {
      gctx.save(); gctx.lineCap = "round";
      // faint city-to-city links first
      ZLINK.forEach(function (l) {
        var a = ZCITY[l[0]], b = ZCITY[l[1]], ang = angBetween(a, b), pts = zPath(a, b, Math.min(0.3, 0.05 + ang * 0.12));
        for (var i = 1; i < pts.length; i++) {
          var p0 = pts[i - 1], p1 = pts[i]; if (!p0.v || !p1.v) continue;
          gctx.strokeStyle = "rgba(117, 117, 117, " + (p1.z >= 0 ? 0.14 + p1.z * 0.16 : 0.12) + ")"; gctx.lineWidth = 1.3;
          gctx.beginPath(); gctx.moveTo(p0.x, p0.y); gctx.lineTo(p1.x, p1.y); gctx.stroke();
        }
      });
      // routes from KL: red at KL, easing to grey, nearer = stronger
      ZCITY.forEach(function (c, idx) {
        var ang = angBetween(HUB, c), h = Math.min(0.3, 0.05 + ang * 0.12), pts = zPath(HUB, c, h);
        for (var i = 1; i < pts.length; i++) {
          var p0 = pts[i - 1], p1 = pts[i]; if (!p0.v || !p1.v) continue;
          var u = p1.u, depth = p1.z >= 0 ? 0.55 + p1.z * 0.45 : 0.45;
          // red only for the first stretch out of KL, then a quiet grey
          var m = Math.min(1, u / 0.22);
          var r = Math.round(195 + (149 - 195) * m), g2 = Math.round(32 + (152 - 32) * m), b2 = Math.round(48 + (151 - 48) * m);
          gctx.strokeStyle = "rgba(" + r + "," + g2 + "," + b2 + "," + ((0.5 - 0.22 * u) * depth) + ")";
          // gctx.lineWidth = 1.1 - 0.45 * u;
          gctx.lineWidth = 2 - 0.7 * u;
          gctx.beginPath(); gctx.moveTo(p0.x, p0.y); gctx.lineTo(p1.x, p1.y); gctx.stroke();
        }
        // a light travelling out from KL, with a short tail
        if (!reduceMotion && idx % 3 === 0) {   // lights on every third route only
          // var u0 = (t * 0.32 + idx * 0.173) % 1;
          // one steady rhythm: the lights leave KL together, in a wave, and a little faster
          var u0 = (t * 0.6) % 1;   // (v3) a little faster again
          for (var k = 0; k < 4; k++) {
            var uk = u0 - k * 0.018; if (uk < 0) break;
            var pp = project(arcPoint(HUB, c, ang, uk, h)); if (!onShow(pp)) continue;
            gctx.beginPath(); gctx.arc(pp.x, pp.y, 3 - k * 0.5, 0, Math.PI * 2);
            gctx.fillStyle = "rgba(195, 32, 48, " + (0.85 - k * 0.22) * (1 - uk * 0.5) + ")"; gctx.fill();
          }
        }
        // the city: a small white node with a grey ring, only where it faces us
        var e = project(c);
        if (e.z > 0.05) {
          gctx.beginPath(); gctx.arc(e.x, e.y, 6, 0, Math.PI * 2); gctx.fillStyle = "rgba(149, 152, 151, 0.14)"; gctx.fill();
          gctx.beginPath(); gctx.arc(e.x, e.y, 2.6, 0, Math.PI * 2); gctx.fillStyle = "#fff"; gctx.fill();
          gctx.lineWidth = 1.2; gctx.strokeStyle = "#959897"; gctx.stroke();
        }
      });
      gctx.restore();
    }
    function frameV(time) {
      requestAnimationFrame(frameV);
      if (!visible || !size) return;
      if (activeDesk && time - lastUserSpin > 4000) {
        var goal = DESKS[activeDesk].focusY;
        if (GZOOM) goal += 0.7 * (1 - zP);   // before the zoom, the globe is turned a little west; it turns to the triangle as you scroll
        var diff = Math.atan2(Math.sin(goal - rotY), Math.cos(goal - rotY));
        rotY += reduceMotion ? diff : diff * 0.045;
        targetX = DESKS[activeDesk].focusX;
      } else {
        rotY -= (reduceMotion ? 0 : 0.0016) + dragV;
      }
      dragV *= 0.94;
      rotX += (targetX - rotX) * 0.05;
      if (GZOOM) {
        // scroll-driven zoom: 0 as the section comes into view, 1 once the globe is mid-screen
        var gr = globe.getBoundingClientRect(), vh = window.innerHeight || 800;
        var want2 = Math.max(0, Math.min(1, (vh - (gr.top + gr.height * 0.5)) / (vh * 0.6)));
        zP += reduceMotion ? (want2 - zP) : (want2 - zP) * 0.08;
        GZ = 0.78 + 0.32 * zP;            // the sphere always stays inside the canvas, so its round edge shows
      }

      gctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      gctx.clearRect(0, 0, size, size);
      // var R = size * 0.44;
      var R = gR(), cy0 = gCy();

      // the same lit sphere, with a softer shadow
      // var g = gctx.createRadialGradient(size * 0.4, size * 0.36, size * 0.04, size / 2, size / 2, R * 1.02);
      var g = gctx.createRadialGradient(size / 2 - R * 0.23, cy0 - R * 0.32, R * 0.09, size / 2, cy0, R * 1.02);
      g.addColorStop(0, "#ffffff");
      g.addColorStop(0.6, "#f2f2f3");
      g.addColorStop(1, "#d9dadd");
      gctx.save();
      gctx.shadowColor = GZOOM ? "rgba(29, 31, 35, 0.22)" : "rgba(29, 31, 35, 0.14)";
      gctx.shadowBlur = size * (GZOOM ? 0.07 : 0.06);
      gctx.shadowOffsetY = size * 0.025;
      gctx.beginPath(); gctx.arc(size / 2, cy0, R, 0, Math.PI * 2); gctx.fillStyle = g; gctx.fill();
      gctx.restore();
      gctx.beginPath(); gctx.arc(size / 2, cy0, R, 0, Math.PI * 2);
      gctx.strokeStyle = "rgba(117, 117, 117, 0.28)"; gctx.lineWidth = 1; gctx.stroke();
      if (GZOOM) {
        // (17 Dec 2026) a soft shadow round the inside of the edge, so the sphere turns away from you
        var rim = gctx.createRadialGradient(size / 2, cy0, R * 0.78, size / 2, cy0, R);
        rim.addColorStop(0, "rgba(40, 42, 48, 0)");
        rim.addColorStop(0.75, "rgba(40, 42, 48, 0.06)");
        rim.addColorStop(1, "rgba(40, 42, 48, 0.2)");
        gctx.beginPath(); gctx.arc(size / 2, cy0, R, 0, Math.PI * 2); gctx.fillStyle = rim; gctx.fill();
      }

      if (GCFG.grid) vGrid();

      // continents: one dot size, fading only towards the edge
      gctx.fillStyle = GCFG.land;
      for (var l = 0; l < LAND.length; l++) {
        var q = project(LAND[l]);
        if (q.z < 0.04) continue;
        gctx.globalAlpha = Math.min(1, 0.25 + q.z * 0.9);
        gctx.beginPath(); gctx.arc(q.x, q.y, GCFG.landR * (GZOOM ? GZ * 1.15 : 1), 0, Math.PI * 2); gctx.fill();
      }
      gctx.globalAlpha = 1;

      var t = time / 2600;
      // VNODES.forEach(function (nd) { vArc(HUB, nd, "net", t); });
      if (GZOOM) zNetwork(t); else VNODES.forEach(function (nd) { vArc(HUB, nd, "net", t); });
      Object.keys(DESKS).forEach(function (k) { if (k !== activeDesk) vArc(HUB, DESKS[k].pos, GCFG.inactiveDesk, t); });
      if (activeDesk) vArc(HUB, DESKS[activeDesk].pos, "active", t);

      // partner nodes: small and quiet
      (GZOOM ? [] : VNODES).forEach(function (nd) {
        var p = project(nd);
        if (p.z < 0.05) return;
        gctx.beginPath(); gctx.arc(p.x, p.y, GCFG.nodeRing ? 2.6 : 2.1, 0, Math.PI * 2);
        if (GCFG.nodeRing) { gctx.fillStyle = "#fff"; gctx.fill(); gctx.lineWidth = 1.2; gctx.strokeStyle = "#959897"; gctx.stroke(); }
        else { gctx.fillStyle = "#959897"; gctx.fill(); }
      });

      // desks: white ring markers, the active one red
      Object.keys(DESKS).forEach(function (k) {
        var d = DESKS[k], p = project(d.pos), on = k === activeDesk;
        if (d.pin) {
          d.pin.style.transform = "translate(" + p.x + "px," + p.y + "px)";
          d.pin.style.opacity = p.z > 0.12 ? (on ? 1 : 0.8) : 0;
          d.pin.classList.toggle("is-on", on);
        }
        if (p.z < 0) return;
        gctx.beginPath(); gctx.arc(p.x, p.y, on ? 5 : 4, 0, Math.PI * 2);
        gctx.fillStyle = on ? "#c32030" : "#fff"; gctx.fill();
        gctx.lineWidth = 2; gctx.strokeStyle = on ? "#fff" : "#959897"; gctx.stroke();
        if (on) { gctx.beginPath(); gctx.arc(p.x, p.y, 9, 0, Math.PI * 2); gctx.lineWidth = 1; gctx.strokeStyle = "rgba(195,32,48,0.35)"; gctx.stroke(); }
      });

      // Kuala Lumpur: a still red point with a white edge and a soft halo (no ripples)
      var hp = project(HUB);
      gctx.beginPath(); gctx.arc(hp.x, hp.y, 13, 0, Math.PI * 2); gctx.fillStyle = "rgba(195,32,48,0.1)"; gctx.fill();
      gctx.beginPath(); gctx.arc(hp.x, hp.y, 6, 0, Math.PI * 2); gctx.fillStyle = "#c32030"; gctx.fill();
      gctx.lineWidth = 2; gctx.strokeStyle = "#fff"; gctx.stroke();
      if (pin) {
        pin.style.transform = "translate(" + hp.x + "px," + hp.y + "px)";
        pin.style.opacity = hp.z > 0.1 ? 1 : 0;
      }
    }

    resize();
    window.addEventListener("resize", resize);
    // requestAnimationFrame(frame);  (Dec 2026: the calmer frame2 below replaces it)
    // requestAnimationFrame(frame2);  (Dec 2026: frame5, the premium version, replaces it)
    // requestAnimationFrame(frame5);  (Dec 2026: frame6, the fuller network, replaces it)
    // requestAnimationFrame(frame6);  (Dec 2026: set aside for now, back to the original globe)
    // requestAnimationFrame(frame);  (17 Dec 2026: the original stays the default; ?globe=a/b/c shows a cleaner option)
    requestAnimationFrame(GCFG ? frameV : frame);
  }

  /* ---------- Awards: guilloché + foil ---------- */
  var gcan = document.getElementById("guilloche");
  if (gcan && gcan.getContext) {
    var section = gcan.closest(".awards");

    function drawGuilloche() {
      var dpr2 = Math.min(window.devicePixelRatio || 1, 2);
      var w = gcan.clientWidth, h = gcan.clientHeight;
      gcan.width = w * dpr2;
      gcan.height = h * dpr2;
      var c = gcan.getContext("2d");
      c.setTransform(dpr2, 0, 0, dpr2, 0, 0);
      c.lineWidth = 0.6;

      // engraved rosette: rings of phase-shifted waves, like a banknote
      function rosette(cx, cy, R, rings, alpha) {
        c.strokeStyle = "rgba(236, 237, 236, " + alpha + ")";
        rings.forEach(function (ring) {
          var base = ring[0], amp = ring[1], lobes = ring[2], copies = ring[3];
          for (var k = 0; k < copies; k++) {
            var phase = (k / copies) * (Math.PI * 2 / lobes);
            c.beginPath();
            var steps = Math.max(720, lobes * 36);
            for (var s = 0; s <= steps; s++) {
              var a = (s / steps) * Math.PI * 2;
              var rr = R * (base + amp * Math.sin(lobes * (a + phase)));
              var x = cx + Math.cos(a) * rr, y = cy + Math.sin(a) * rr;
              if (s) c.lineTo(x, y); else c.moveTo(x, y);
            }
            c.stroke();
          }
        });
      }

      var R = Math.min(w * 0.4, h * 0.45, 620);
      rosette(w * 0.92, h * 0.38, R, [[0.96, 0.025, 54, 3], [0.8, 0.04, 40, 4], [0.64, 0.05, 30, 4], [0.48, 0.06, 22, 5], [0.32, 0.07, 14, 5]], 0.24);
      rosette(w * 0.04, h * 0.96, R * 0.55, [[0.95, 0.03, 36, 3], [0.66, 0.06, 22, 4]], 0.17);

      // certificate-style wave border along the foot
      c.strokeStyle = "rgba(236, 237, 236, 0.14)";
      for (var k = 0; k < 6; k++) {
        c.beginPath();
        for (var x = 0; x <= w; x += 3) {
          var y = h - 50 + Math.sin(x * 0.028 + k * 0.7) * 12 + Math.sin(x * 0.01 + k) * 5;
          if (x) c.lineTo(x, y); else c.moveTo(x, y);
        }
        c.stroke();
      }
    }

    drawGuilloche();
    var rt;
    window.addEventListener("resize", function () { clearTimeout(rt); rt = setTimeout(drawGuilloche, 200); });

    // spotlight on the engraving + foil sheen follow the pointer
    var foils = section.querySelectorAll(".foil");
    if (finePointer && !reduceMotion) {
      section.addEventListener("pointermove", function (e) {
        var r = section.getBoundingClientRect();
        var px = (e.clientX - r.left) / r.width;
        section.style.setProperty("--gx", (px * 100).toFixed(1) + "%");
        section.style.setProperty("--gy", ((e.clientY - r.top) / r.height * 100).toFixed(1) + "%");
        foils.forEach(function (f) { f.style.setProperty("--fx", (20 + px * 60).toFixed(1) + "%"); });
      });
    }
  }
})();

/* ---------- Background art drift ----------
   The decorative layers behind each section move a little slower
   than the page as you scroll (a soft depth effect). */
(function () {
  "use strict";
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  var secs = Array.prototype.slice.call(document.querySelectorAll(".section--art"));
  if (!secs.length) return;
  var ticking = false;
  function update() {
    var vh = window.innerHeight;
    secs.forEach(function (s) {
      var r = s.getBoundingClientRect();
      if (r.bottom < -200 || r.top > vh + 200) return;
      // 0 when the section is centred in the viewport
      var off = (r.top + r.height / 2 - vh / 2) * -0.08;
      s.style.setProperty("--drift", off.toFixed(1) + "px");
    });
    ticking = false;
  }
  window.addEventListener("scroll", function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  window.addEventListener("resize", update);
  update();
})();
