/* Cases & Transactions: the showcase (mock-up redesign; css/deals-showcase.css)
   - Uses the same deal list as before (window.SKRINE_DEALS from WordPress, else the list in home.js).
   - Moves on by itself every 7s; the chosen deal's red line on the ribbon fills meanwhile.
     Pointer over it or keyboard focus in it pauses.
   - Arrows on the photo, the ribbon, the arrow keys, or a swipe on the photo (phones) change deal.
   - The figure counts up to its value when a deal comes in. */
(function () {
  var root = document.getElementById("dealsX");
  if (!root) return;
  var DEALS = (window.SKRINE_DEALS && window.SKRINE_DEALS.length) ? window.SKRINE_DEALS : window.SKRINE_DEALS_LIST;
  if (!DEALS || !DEALS.length) return;

  // the practice areas and sectors each deal involves, linked to their pages.
  // A deal may carry its own d.tags ([{ type: "practice" | "disputes" | "sector", slug, title }]);
  // otherwise it is matched here by a name in its headline.
  var TAGS = {
    "Denmark": [["practice", "fraud-and-asset-recovery", "Fraud and Asset Recovery"], ["disputes", "tax-and-revenue-disputes", "Tax and Revenue Disputes"]],
    // "EnQuest": [["practice", "oil-gas-and-energy", "Oil, Gas and Energy"], ["practice", "mergers-and-acquisitions", "Mergers and Acquisitions"]],   (Dec 2026: Mergers and Acquisitions page removed)
    "EnQuest": [["practice", "oil-gas-and-energy", "Oil, Gas and Energy"], ["practice", "corporate-and-commercial", "Corporate & Commercial"]],
    "AME Elite": [["practice", "real-estate", "Real Estate"], ["practice", "corporate-and-commercial", "Corporate & Commercial"], ["sector", "industrials-and-manufacturing", "Industrials and Manufacturing"]],
    "AirTrunk": [["practice", "banking-and-finance", "Banking and Finance"], ["sector", "data-centres-and-digital-infrastructure", "Data Centres and Digital Infrastructure"]],
    // "Thermo Fisher": [["practice", "mergers-and-acquisitions", "Mergers and Acquisitions"], ["sector", "life-sciences-healthcare-biotechnology-and-pharmaceuticals", "Life Sciences and Healthcare"]],   (Dec 2026: Mergers and Acquisitions page removed)
    "Thermo Fisher": [["practice", "corporate-and-commercial", "Corporate & Commercial"], ["sector", "life-sciences-healthcare-biotechnology-and-pharmaceuticals", "Life Sciences and Healthcare"]],
    // "SiTime": [["practice", "mergers-and-acquisitions", "Mergers and Acquisitions"], ["practice", "intellectual-property", "Intellectual Property"], ["practice", "technology-media-and-telecommunications-tmt", "Technology, Media and Telecommunications"]],   (Dec 2026: Mergers and Acquisitions page removed)
    "SiTime": [["practice", "corporate-and-commercial", "Corporate & Commercial"], ["practice", "intellectual-property", "Intellectual Property"], ["practice", "technology-media-and-telecommunications-tmt", "Technology, Media and Telecommunications"]],
    // "Carlsberg": [["practice", "mergers-and-acquisitions", "Mergers and Acquisitions"], ["practice", "corporate-and-commercial", "Corporate & Commercial"], ["sector", "consumer-products", "Consumer Products"]]   (Dec 2026: Mergers and Acquisitions page removed)
    "Carlsberg": [["practice", "corporate-and-commercial", "Corporate & Commercial"], ["sector", "consumer-products", "Consumer Products"]]
  };
  // pages sit next to this script's folder (new design/), wherever the home page is
  var me = document.currentScript && document.currentScript.src;
  // var BASE = me ? me.replace(/js\/[^\/]*$/, "") : "new%20design/";
  var BASE = "";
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
  function tagsFor(d) {
    if (d.tags && d.tags.length) return d.tags.map(function (t) { return [t.type, t.slug, t.title]; });
    for (var k in TAGS) if ((d.headline || "").indexOf(k) > -1) return TAGS[k];
    return [];
  }
  function tagHref(t) {
    if (t[0] === "sector") return BASE + "sector-v2.html?sector=" + encodeURIComponent(t[1]);
    if (t[0] === "disputes") return BASE + "practice-area-v2.html?disputes=" + encodeURIComponent(t[1]);
    return BASE + "practice-area-v2.html?area=" + encodeURIComponent(t[1]);
  }
  // fill a .dx-tags list: practice areas first (red), then sectors (grey)
  function fillTags(el, d) {
    var list = tagsFor(d).slice().sort(function (a, b) { return (a[0] === "sector") - (b[0] === "sector"); });
    el.innerHTML = "";
    list.forEach(function (t) {
      var a = document.createElement("a");
      a.className = "dx-tag dx-tag--" + (t[0] === "sector" ? "sector" : "practice");
      a.href = tagHref(t);
      a.innerHTML = '<span class="dx-tag-kind"></span><span class="dx-tag-name"></span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i>';
      a.querySelector(".dx-tag-kind").textContent = t[0] === "sector" ? "Sector" : "Practice";
      // a.querySelector(".dx-tag-name").textContent = t[2];
      // a.setAttribute("aria-label", (t[0] === "sector" ? "Sector: " : "Practice area: ") + t[2]);
      var nm = t[0] === "sector" ? t[2] : ampName(t[2]);   // (2.34.0) "&" in practice area names
      a.querySelector(".dx-tag-name").textContent = nm;
      a.setAttribute("aria-label", (t[0] === "sector" ? "Sector: " : "Practice area: ") + nm);
      el.appendChild(a);
    });
    el.hidden = !list.length;
  }

  var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var MS = 7000;
  var card = root.querySelector(".dx-card");
  var photo = root.querySelector(".dx-photo");
  var body = root.querySelector(".dx-body");
  var list = root.querySelector(".dx-tabs");
  function q(s) { return body.querySelector(s); }
  function pad(n) { return (n < 10 ? "0" : "") + n; }

  // the ribbon: keep the written-out names, add any extra deals from WordPress
  var tabs = Array.prototype.slice.call(list.querySelectorAll("button"));
  DEALS.forEach(function (d, k) {
    if (tabs[k]) return;
    var li = document.createElement("li");
    li.innerHTML = '<button type="button" role="tab" aria-selected="false"><span class="dx-tab-num"></span><span class="dx-tab-fig"></span><span class="dx-tab-client"></span></button>';
    list.appendChild(li);
    var b = li.firstChild;
    b.querySelector(".dx-tab-num").textContent = pad(k + 1);
    b.querySelector(".dx-tab-fig").textContent = (d.num || "") + (d.unit || "");
    b.querySelector(".dx-tab-client").textContent = d.client || d.headline || "";
    tabs.push(b);
  });
  tabs = tabs.slice(0, DEALS.length);
  tabs.slice(DEALS.length).forEach(function (b) { b.parentNode.remove(); });
  if (tabs.length > 7) list.style.gridTemplateColumns = "repeat(" + tabs.length + ", minmax(0, 1fr))";
  root.querySelector(".dx-count-all").textContent = " / " + pad(DEALS.length);
  root.style.setProperty("--dx-ms", MS + "ms");
  DEALS.forEach(function (d) { if (d.img) new Image().src = d.img; });

  // count the figure up: "US$2.325" -> "US$" + 0 ... 2.325
  var countRaf = null;
  function countUp(el, text) {
    cancelAnimationFrame(countRaf);
    var m = /^(\D*)([\d.,]+)(.*)$/.exec(text || "");
    if (reduce || !m) { el.textContent = text; return; }
    var target = parseFloat(m[2].replace(/,/g, ""));
    var dec = (m[2].split(".")[1] || "").length;
    var t0 = null, DUR = 900;
    function step(t) {
      if (!t0) t0 = t;
      var p = Math.min(1, (t - t0) / DUR);
      var e = 1 - Math.pow(1 - p, 3);
      el.textContent = m[1] + (target * e).toFixed(dec) + m[3];
      if (p < 1) countRaf = requestAnimationFrame(step); else el.textContent = text;
    }
    countRaf = requestAnimationFrame(step);
  }

  var current = 0, timer = null;
  fillTags(q(".dx-tags"), DEALS[0]);
  function show(i, fromUser) {
    i = (i + DEALS.length) % DEALS.length;
    if (i === current && fromUser) return;
    current = i;
    var d = DEALS[i];
    body.classList.add("is-leaving");
    photo.classList.add("is-leaving");
    card.classList.remove("is-playing");
    setTimeout(function () {
      if (d.img) photo.style.backgroundImage = 'url("' + d.img + '")';
      photo.classList.remove("is-leaving");
      q(".dx-sector").textContent = d.sector || "";
      fillTags(q(".dx-tags"), d);
      q(".dx-date").textContent = d.date || "";
      q(".dx-date").hidden = !d.date;
      q(".dx-value-label").textContent = d.valueLabel || "Deal value";
      q(".dx-unit").textContent = d.unit || "";
      q(".dx-figure-label").textContent = d.label || "";
      q(".dx-headline").textContent = d.headline || "";
      q(".dx-summary").textContent = d.summary || "";
      // q(".dx-practice").textContent = d.practice || d.sector || "";
      q(".dx-practice").textContent = ampName(d.practice) || d.sector || "";   // (2.34.0) "&"
      q(".dx-team").textContent = d.team || "";
      root.querySelector(".dx-count-now").textContent = pad(i + 1);
      body.classList.remove("is-leaving");
      countUp(q(".dx-num"), d.num);
      requestAnimationFrame(function () { card.classList.add("is-playing"); });
      // the new story may change the rows' height: put the lid on its row again once it has settled
      if (window.SkrineDealsPlaceLid) { requestAnimationFrame(window.SkrineDealsPlaceLid); setTimeout(window.SkrineDealsPlaceLid, 450); }
    }, reduce ? 0 : 280);
    tabs.forEach(function (t, k) {
      t.setAttribute("aria-selected", String(k === i));
      t.tabIndex = k === i ? 0 : -1;
    });
    keepTabInView(tabs[i]);
    moveLid(true);
    timeLine();
  }

  // laptop: the glass lid that slides to the chosen deal (css: .dx-lid)
  var lid = document.createElement("span");
  lid.className = "dx-lid no-anim";
  lid.setAttribute("aria-hidden", "true");
  lid.appendChild(document.createElement("i"));
  list.appendChild(lid);
  function moveLid(animate) {
    var li = tabs[current].parentNode;
    lid.classList.toggle("no-anim", !animate);
    lid.style.setProperty("--lid-y", li.offsetTop + "px");
    lid.style.setProperty("--lid-h", li.offsetHeight + "px");
    if (animate && !reduce) {
      lid.classList.remove("is-moving");
      void lid.offsetWidth;
      lid.classList.add("is-moving");
    }
  }
  moveLid(false);
  window.addEventListener("resize", function () { moveLid(false); });
  // the rows share the card's height, so they grow or shrink when the next deal's story is longer or shorter
  // (it comes in a moment after the lid set off): the lid follows its row whenever the rows change size,
  // gliding there, instead of stopping halfway between two rows
  function placeLid() {
    var li = tabs[current].parentNode;
    lid.style.setProperty("--lid-y", li.offsetTop + "px");
    lid.style.setProperty("--lid-h", li.offsetHeight + "px");
  }
  window.SkrineDealsPlaceLid = placeLid;
  if (window.ResizeObserver) new ResizeObserver(placeLid).observe(list);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { moveLid(false); });

  // tablet / phone: the ribbon scrolls; keep the chosen deal in sight (sideways only)
  function keepTabInView(t) {
    if (list.scrollWidth <= list.clientWidth) return;
    var li = t.parentNode;
    var left = li.offsetLeft - list.offsetLeft;
    if (left < list.scrollLeft || left + li.offsetWidth > list.scrollLeft + list.clientWidth) {
      list.scrollTo({ left: left, behavior: reduce ? "auto" : "smooth" });
    }
  }

  function timeLine() {
    tabs.forEach(function (t) { t.classList.remove("is-timing"); });
    if (lid) lid.classList.remove("is-timing");
    if (reduce) return;
    void tabs[current].offsetWidth;
    tabs[current].classList.add("is-timing");
    if (lid) lid.classList.add("is-timing");   // the red line on the glass lid (laptop)
  }
  function play() {
    if (reduce || (wide && !wide.matches)) return;
    clearInterval(timer);
    root.classList.remove("is-paused");
    timeLine();
    timer = setInterval(function () { show(current + 1); }, MS);
  }
  function pause() { clearInterval(timer); root.classList.add("is-paused"); }

  tabs.forEach(function (t, k) {
    t.tabIndex = k === 0 ? 0 : -1;
    t.addEventListener("click", function () { show(k, true); play(); });
    t.addEventListener("keydown", function (e) {
      var dir = e.key === "ArrowRight" || e.key === "ArrowDown" ? 1 : e.key === "ArrowLeft" || e.key === "ArrowUp" ? -1 : 0;
      if (!dir) return;
      e.preventDefault();
      show(current + dir, true);
      tabs[current].focus();
    });
  });
  root.querySelector(".dx-prev").addEventListener("click", function () { show(current - 1, true); play(); });
  root.querySelector(".dx-next").addEventListener("click", function () { show(current + 1, true); play(); });

  // phones: swipe the photo
  var media = root.querySelector(".dx-media"), sx = null, sy = null;
  media.addEventListener("touchstart", function (e) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
  media.addEventListener("touchend", function (e) {
    if (sx === null) return;
    var dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
    sx = null;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) { show(current + (dx < 0 ? 1 : -1), true); play(); }
  }, { passive: true });

  // pause while someone is reading it
  var canHover = window.matchMedia("(hover: hover)").matches;
  if (canHover) {
    root.addEventListener("mouseenter", pause);
    root.addEventListener("mouseleave", function () { if (!root.contains(document.activeElement)) play(); });
  }
  root.addEventListener("focusin", pause);
  root.addEventListener("focusout", function (e) { if (!root.contains(e.relatedTarget) && !(canHover && root.matches(":hover"))) play(); });

  // only run while the section is on screen
  // if ("IntersectionObserver" in window) {
  //   new IntersectionObserver(function (es) {
  //     es.forEach(function (en) {
  //       if (en.isIntersecting) { if (!root.classList.contains("is-paused") || !timer) play(); card.classList.add("is-playing"); }
  //       else clearInterval(timer);
  //     });
  //   }, { threshold: 0.25 }).observe(root);
  // } else {
  //   play();
  // }
  // only on the laptop layout (the card + list), and only while the section is on screen
  var wide = window.matchMedia("(min-width: 1025px)");
  var onScreen = !("IntersectionObserver" in window);
  function sync() {
    if (wide.matches && onScreen) { play(); card.classList.add("is-playing"); }
    else clearInterval(timer);
  }
  if ("IntersectionObserver" in window) {
    new IntersectionObserver(function (es) { onScreen = es[0].isIntersecting; sync(); }, { threshold: 0.25 }).observe(root);
  }
  if (wide.addEventListener) wide.addEventListener("change", sync); else if (wide.addListener) wide.addListener(sync);
  sync();

  /* ---------- tablet / phone: a list to tap open (css: .dx-acc) ----------
     Each deal is a row (number, figure, client); tapping opens its photo and story
     under it and closes the one that was open. The first deal starts open. */
  var acc = document.createElement("div");
  acc.className = "dx-acc";
  var items = DEALS.map(function (d, k) {
    var client = tabs[k] ? tabs[k].querySelector(".dx-tab-client").textContent : (d.client || "");
    var item = document.createElement("div");
    item.className = "dxa-item";
    var id = "dxa-p" + k;
    item.innerHTML =
      '<button type="button" class="dxa-head" aria-expanded="false" aria-controls="' + id + '">' +
        '<span class="dxa-num"></span><span class="dxa-main"><span class="dxa-fig"></span><span class="dxa-client"></span></span>' +
        '<span class="dxa-chev" aria-hidden="true"><i class="fa-solid fa-chevron-down"></i></span>' +
      '</button>' +
      '<div class="dxa-panel" id="' + id + '" role="region"><div class="dxa-inner">' +
        '<div class="dxa-photo" aria-hidden="true"></div>' +
        '<div class="dxa-body">' +
          '<div class="dx-tags"></div>' +
          '<p class="dx-meta"><span class="dx-sector"></span><time class="dx-date"></time></p>' +
          '<p class="dx-value-label"></p>' +
          '<p class="dx-figure"><span class="dx-num"></span><span class="dx-unit"></span></p>' +
          '<p class="dx-figure-label"></p>' +
          '<h3 class="dx-headline"></h3>' +
          '<p class="dx-summary"></p>' +
          '<dl class="dx-facts"><div class="dx-fact-practice"><dt>Practice area</dt><dd class="dx-practice"></dd></div><div><dt>Lawyers</dt><dd class="dx-team"></dd></div></dl>' +
        '</div>' +
      '</div></div>';
    function set(s, t) { item.querySelector(s).textContent = t || ""; }
    set(".dxa-num", pad(k + 1));
    set(".dxa-fig", (d.num || "") + (d.unit || ""));
    set(".dxa-client", client || d.headline);
    set(".dx-sector", d.sector);
    set(".dx-date", d.date);
    item.querySelector(".dx-date").hidden = !d.date;
    set(".dx-value-label", d.valueLabel || "Deal value");
    set(".dx-num", d.num);
    set(".dx-unit", d.unit);
    set(".dx-figure-label", d.label);
    set(".dx-headline", d.headline);
    set(".dx-summary", d.summary);
    // set(".dx-practice", d.practice || d.sector);
    set(".dx-practice", ampName(d.practice) || d.sector);   // (2.34.0) "&"
    set(".dx-team", d.team);
    fillTags(item.querySelector(".dx-tags"), d);
    if (d.img) item.querySelector(".dxa-photo").style.backgroundImage = 'url("' + d.img + '")';
    acc.appendChild(item);
    return item;
  });
  function openItem(k, scroll) {
    items.forEach(function (it, j) {
      var open = j === k && !it.classList.contains("is-open");
      if (j === k && !open) { it.classList.remove("is-open"); it.querySelector(".dxa-head").setAttribute("aria-expanded", "false"); return; }
      it.classList.toggle("is-open", open);
      it.querySelector(".dxa-head").setAttribute("aria-expanded", String(open));
    });
    var it = items[k];
    if (scroll && it.classList.contains("is-open")) {
      // once the panels have finished folding / opening, bring the opened row's head into view
      var panel = it.querySelector(".dxa-panel"), done = false;
      var bring = function () {
        if (done) return;
        done = true;
        panel.removeEventListener("transitionend", onEnd);
        var header = document.getElementById("siteHeader");
        var offset = (header ? header.offsetHeight : 70) + 12;
        var top = it.getBoundingClientRect().top;
        if (top < offset || top > window.innerHeight * 0.5) {
          window.scrollTo({ top: window.scrollY + top - offset, behavior: reduce ? "auto" : "smooth" });
        }
      };
      var onEnd = function (e) { if (e.target === panel) bring(); };
      if (reduce) bring();
      else { panel.addEventListener("transitionend", onEnd); setTimeout(bring, 900); }
    }
    if (it.classList.contains("is-open")) countUp(it.querySelector(".dx-num"), DEALS[k].num);
  }
  items.forEach(function (it, k) {
    it.querySelector(".dxa-head").addEventListener("click", function () { openItem(k, true); });
  });
  items[0].classList.add("is-open");
  items[0].querySelector(".dxa-head").setAttribute("aria-expanded", "true");
  root.appendChild(acc);
})();
