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
        q(".deal-practice").textContent = d.practice || d.sector;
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
      aTimer = setTimeout(function () { aShow((aCur + 1) % aTabs.length); aSchedule(); }, A_DUR);
    }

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

    function project(p) {
      var cy = Math.cos(rotY), sy = Math.sin(rotY), cx = Math.cos(rotX), sx = Math.sin(rotX);
      var x = p[0] * cy - p[2] * sy;
      var z = p[0] * sy + p[2] * cy;
      var y2 = p[1] * cx - z * sx;
      var z2 = p[1] * sx + z * cx;
      var R = size * 0.44;
      return { x: size / 2 + x * R, y: size / 2 - y2 * R, z: z2 };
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
      var dx = p.x - size / 2, dy = p.y - size / 2, R = size * 0.44;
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

    resize();
    window.addEventListener("resize", resize);
    requestAnimationFrame(frame);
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
