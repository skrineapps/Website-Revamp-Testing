/* =========================================================
   SKRINE — Important announcement on the home page
   Data: window.SKRINE_ANNOUNCEMENT (in WordPress: set by the firm; nothing shows without it)
     id        changes when the announcement changes (a visitor sees the full pop-up again for a new one)
     layout    "popup" (middle of the screen) or "bar" (along the foot of the screen)
     eyebrow   small red line, e.g. "Important notice"; icon: a Font Awesome name, e.g. "fa-solid fa-bullhorn"
     title, text (one paragraph per line), date (optional line under the text)
     button    { label, url } (optional); button2: a second one, shown as a plain link beside it (optional)
     image     a picture in the pop-up (optional), any shape: it is measured when it loads —
               wide pictures sit across the top of the card, tall and square ones down its side, never cropped
     imageFocus  which part of a wide picture to keep if it has to be trimmed, e.g. "80% center"
     every     true: open the full pop-up on every visit
     style     the look of the pop-up and its corner card: "memo" (default), "red" or "drawer"
     corner    false: no corner card after the first visit (the pop-up then shows once, like the bar);
     cornerSide "left" for the bottom-left corner; cornerText: shorter wording for the corner card (default: the title)
     from, until  optional start / end (milliseconds since 1970); delay: ms before it appears (default 900)
   (2.41.3, more choices in WordPress)
     rich      true: the text may hold <strong>, <em>, <a href> and <br> (cleaned by WordPress before it gets here)
     eyebrow   "" (empty): no small label at all
     place     where the picture goes: "" (by its shape), "top" or "side"
     size      the pop-up's width: "compact", "" (standard) or "wide"
     buttons   "links" (default for Memo: red text links) or "solid" (the site's red and outline buttons)
     phones    false: not shown on phones (screens under 760px wide)

   Pop-up (2.40.18): the full pop-up opens on a visitor's first visit only. Once it is closed — and on
   every later visit — the announcement waits as a small card in the bottom-right corner; clicking the
   card opens the pop-up again. The card's ✕ hides it until the visitor's next visit.
   The bar works as before: closed, it stays closed for that visitor.
   (The earlier version, which closed the pop-up for good, is in git history before 2.40.18.)
   ========================================================= */
(function () {
  "use strict";
  var N = window.SKRINE_ANNOUNCEMENT;

  /* sample: index.html?notice=popup | photo | wide | tall | bar, add &again to see a returning visit
     (for reviewing the design; the WordPress theme leaves it out) */
  var demo = (location.search.match(/[?&]notice=(popup|photo|wide|tall|bar)/) || [])[1];
  var demoStyle = (location.search.match(/[?&]style=(memo|red|drawer)/) || [])[1] || "";
  if (!N && demo) {
    N = {
      id: "demo-" + demo, delay: 300, style: demoStyle,
      layout: demo === "bar" ? "bar" : "popup",
      eyebrow: "Important notice",
      title: "Our offices will be closed for the Christmas holiday",
      text: "Our Kuala Lumpur office will be closed from 24 to 26 December 2026 and will reopen on Monday, 28 December 2026.\nFor urgent matters during this period, please contact your usual Skrine lawyer by email.",
      date: "Posted 3 December 2026",
      button: { label: "Contact us", url: "new%20design/contact.html" },
      image: demo === "photo" || demo === "wide" ? "new%20design/images/careers/cover-awards.jpg"
        : demo === "tall" ? "new%20design/images/life/responsibility/2025-09-skrine-x-project-id-cv-writing-and-interview-skills.jpg" : "",
      imageFocus: "88% 50%",
      place: (location.search.match(/[?&]place=(top|side)/) || [])[1] || "",
      size: (location.search.match(/[?&]size=(compact|wide)/) || [])[1] || "",
      buttons: (location.search.match(/[?&]buttons=(solid|links)/) || [])[1] || "",
      rich: true
    };
    N.text = N.text.replace("by email", "by <strong>email</strong>");
    // a first visit each time the sample opens, unless &again asks for a returning one
    try {
      if (/[?&]again/.test(location.search)) localStorage.setItem("skrine-notice-" + N.id, "1");
      else localStorage.removeItem("skrine-notice-" + N.id);
      sessionStorage.removeItem("skrine-notice-" + N.id);
    } catch (e) { /* private window */ }
  }
  /* /sample */
  if (!N || !N.title) return;
  // start and end dates (WordPress sends them as times), checked here too so a cached page stops on time
  var now = Date.now();
  if ((N.from && now < N.from) || (N.until && now > N.until)) return;
  // (2.41.3) WordPress can keep it off phones
  if (N.phones === false && window.matchMedia && window.matchMedia("(max-width: 760px)").matches) return;
  var LABEL = N.eyebrow == null ? "Announcement" : String(N.eyebrow);   // "" = no small label

  var KEY = "skrine-notice-" + (N.id || N.title);
  function seen() { try { return localStorage.getItem(KEY) === "1"; } catch (e) { return false; } }
  function remember() { try { localStorage.setItem(KEY, "1"); } catch (e) { /* private window */ } }
  // the corner card's ✕: hidden for the rest of this visit only
  function tucked() { try { return sessionStorage.getItem(KEY) === "1"; } catch (e) { return false; } }
  function tuck() { try { sessionStorage.setItem(KEY, "1"); } catch (e) { /* private window */ } }

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function icon(cls) { var i = el("i", cls); i.setAttribute("aria-hidden", "true"); return i; }
  // function paragraphs(into) {
  //   String(N.text || "").split(/\n+/).filter(function (t) { return t.trim(); }).forEach(function (t) { into.appendChild(el("p", null, t)); });
  // }
  // (2.41.3) with N.rich the lines may carry bold, italics and links (WordPress allows only those tags)
  function para(cls, t) {
    var p = el("p", cls);
    if (N.rich) p.innerHTML = t; else p.textContent = t;
    p.querySelectorAll("a[href]").forEach(function (a) {
      if (/^(https?:)?\/\//.test(a.getAttribute("href")) && a.href.indexOf(location.host) < 0) { a.target = "_blank"; a.rel = "noopener"; }
    });
    return p;
  }
  function paragraphs(into) {
    String(N.text || "").split(/\n+/).filter(function (t) { return t.trim(); }).forEach(function (t) { into.appendChild(para(null, t)); });
  }
  function button(cls, b) {
    if (arguments.length < 2) b = N.button;   // button2 is passed in; when it isn't set, nothing (not the first button again)
    if (!b || !b.label || !b.url) return null;
    var a = el("a", "btn " + cls);
    a.href = b.url;
    if (/^(https?:)?\/\//.test(b.url) && b.url.indexOf(location.host) < 0) { a.target = "_blank"; a.rel = "noopener"; }
    a.appendChild(document.createTextNode(b.label + " "));
    a.appendChild(icon("fa-solid fa-arrow-right"));
    return a;
  }
  // var STYLE = /^(memo|red|drawer)$/.test(N.style || "") ? N.style : "";
  var STYLE = /^(memo|red|drawer)$/.test(N.style || "") ? N.style : "memo";
  var CORNER = N.corner !== false;
  function styled(cls) { return STYLE ? cls + " " + cls.split(" ")[0] + "--" + STYLE : cls; }
  function later(fn) { setTimeout(fn, N.delay != null ? N.delay : 900); }

  /* ---------- bar along the foot of the screen (unchanged) ---------- */
  if (N.layout === "bar") {
    if (!N.every && seen()) return;
    var bar = el("aside", "notice-bar");
    bar.setAttribute("aria-label", LABEL || "Announcement");
    var ic = el("span", "notice-bar-icon");
    ic.appendChild(icon(N.icon || "fa-solid fa-bullhorn"));
    bar.appendChild(ic);
    var copy = el("div", "notice-bar-copy");
    copy.appendChild(el("p", "notice-bar-title", N.title));
    var first = String(N.text || "").split(/\n+/)[0];
    // if (first) copy.appendChild(el("p", "notice-bar-text", first));
    if (first) copy.appendChild(para("notice-bar-text", first));
    bar.appendChild(copy);
    var bb = button("btn--solid");
    if (bb) bar.appendChild(bb);
    var x = el("button", "notice-bar-close");
    x.type = "button";
    x.setAttribute("aria-label", "Close the announcement");
    x.appendChild(icon("fa-solid fa-xmark"));
    function closeBar() {
      remember();
      bar.classList.remove("is-open");
      document.removeEventListener("keydown", barKey);
      setTimeout(function () { bar.remove(); }, 400);
    }
    function barKey(e) { if (e.key === "Escape") closeBar(); }
    x.addEventListener("click", closeBar);
    bar.appendChild(x);
    document.body.appendChild(bar);
    document.addEventListener("keydown", barKey);
    later(function () { bar.classList.add("is-open"); });
    return;
  }

  /* ---------- the picture: measured once, then laid out by its shape ---------- */
  var shape = "";              // "wide", "tall" or "square" once known; "none" if it failed to load
  var shapeWaiters = [];
  function whenShaped(fn) { if (shape) fn(); else shapeWaiters.push(fn); }
  if (N.image) {
    var probe = new Image();
    probe.onload = function () {
      var r = probe.naturalWidth / (probe.naturalHeight || 1);
      shape = r >= 1.3 ? "wide" : r <= 0.85 ? "tall" : "square";
      shapeWaiters.splice(0).forEach(function (fn) { fn(); });
    };
    probe.onerror = function () { shape = "none"; shapeWaiters.splice(0).forEach(function (fn) { fn(); }); };
    probe.src = N.image;
    // a slow picture doesn't hold the announcement up for long
    setTimeout(function () { if (!shape) { shape = "none"; shapeWaiters.splice(0).forEach(function (fn) { fn(); }); } }, 4000);
  } else {
    shape = "none";
  }
  function picture(cls) {
    var ph = el("div", cls);
    var img = el("img");
    img.src = N.image;
    img.alt = "";
    img.decoding = "async";
    if (N.imageFocus) img.style.setProperty("--focus", N.imageFocus);
    ph.appendChild(img);
    return ph;
  }

  /* ---------- the full pop-up ---------- */
  var pop = null, lastFocus = null;

  function onKey(e) {
    if (!pop) return;
    if (e.key === "Escape") { closePop(); return; }
    // keep the keyboard inside the pop-up while it is open
    if (e.key === "Tab") {
      var f = pop.querySelectorAll("a[href], button");
      var a = f[0], z = f[f.length - 1];
      if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); }
      else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
    }
  }

  function buildPop() {
    var box = el("div", styled("notice-pop"));
    var photo = N.image && shape !== "none";
    // var card = el("div", styled("notice-card") + (photo ? " has-photo is-" + shape : ""));
    // (2.41.3) the admin can put the picture on top or at the side, pick a width and the button look
    var card = el("div", styled("notice-card") + (photo ? " has-photo is-" + shape : "")
      + (photo && /^(top|side)$/.test(N.place || "") ? " pic-" + N.place : "")
      + (/^(compact|wide)$/.test(N.size || "") ? " size-" + N.size : "")
      + (N.buttons === "solid" ? " btns-solid" : ""));
    card.setAttribute("role", "dialog");
    card.setAttribute("aria-modal", "true");
    card.setAttribute("aria-labelledby", "noticeTitle");
    if (photo) card.appendChild(picture("notice-photo"));
    var body = el("div", "notice-body");
    // var eb = el("p", "notice-eyebrow");
    // eb.appendChild(icon(N.icon || "fa-solid fa-bullhorn"));
    // eb.appendChild(document.createTextNode(N.eyebrow || "Announcement"));
    // (2.40.18: a thin red line before the label, like the hero's "Skrine · Since 1963", instead of the icon bubble)
    // var eb = el("p", "notice-eyebrow", N.eyebrow || "Announcement");
    // body.appendChild(eb);
    if (LABEL) body.appendChild(el("p", "notice-eyebrow", LABEL));
    else card.classList.add("no-label");
    var h = el("h2", "notice-title", N.title);
    h.id = "noticeTitle";
    body.appendChild(h);
    var tx = el("div", "notice-text");
    paragraphs(tx);
    body.appendChild(tx);
    if (N.date) body.appendChild(el("p", "notice-date", N.date));
    // a "Close" button only beside a link button: without one, the ✕ is enough
    var pb = button("btn--solid");
    if (pb) {
      var acts = el("div", "notice-actions");
      acts.appendChild(pb);
      var p2 = button("btn--outline notice-second", N.button2);
      if (p2) acts.appendChild(p2);
      // with two link buttons there is no "Close" button as well (the ✕ is still there)
      if (!p2) {
        var cl = el("button", "btn btn--outline", "Close");
        cl.type = "button";
        cl.addEventListener("click", closePop);
        acts.appendChild(cl);
      }
      body.appendChild(acts);
    }
    card.appendChild(body);
    var cx = el("button", "notice-close");
    cx.type = "button";
    cx.setAttribute("aria-label", "Close the announcement");
    cx.appendChild(icon("fa-solid fa-xmark"));
    cx.addEventListener("click", closePop);
    card.appendChild(cx);
    box.appendChild(card);
    box.addEventListener("click", function (e) { if (e.target === box) closePop(); });
    // box._focus = pb || cx;
    // the dialog itself takes the keyboard when it opens, so no button starts with a focus ring
    card.tabIndex = -1;
    box._focus = card;
    return box;
  }

  function openPop() {
    if (pop) return;
    hideMini();
    lastFocus = document.activeElement;
    pop = buildPop();
    document.body.appendChild(pop);
    document.documentElement.style.overflow = "hidden";
    document.addEventListener("keydown", onKey);
    requestAnimationFrame(function () { requestAnimationFrame(function () { if (pop) pop.classList.add("is-open"); }); });
    setTimeout(function () { if (pop) pop._focus.focus({ preventScroll: true }); }, 50);
  }

  function closePop() {
    if (!pop) return;
    remember();
    var box = pop;
    pop = null;
    box.classList.remove("is-open");
    document.removeEventListener("keydown", onKey);
    document.documentElement.style.overflow = "";
    setTimeout(function () { box.remove(); }, 350);
    showMini(true);
    // the keyboard goes to the corner card that replaces the pop-up (or back where it was)
    var to = mini ? mini.querySelector(".notice-mini-open") : lastFocus;
    if (to && to.focus) to.focus({ preventScroll: true });
  }

  /* ---------- the small card in the corner ---------- */
  var mini = null;

  function buildMini() {
    var wrap = el("aside", styled("notice-mini") + (N.cornerSide === "left" ? " is-left" : ""));
    wrap.setAttribute("aria-label", LABEL || "Announcement");
    var open = el("button", "notice-mini-open");
    open.type = "button";
    open.setAttribute("aria-haspopup", "dialog");
    if (N.image && shape !== "none") open.appendChild(picture("notice-mini-photo is-" + shape));
    // without a picture, the card is just its words (a red line down its left edge)
    else wrap.classList.add("no-photo");
    var copy = el("span", "notice-mini-copy");
    // copy.appendChild(el("span", "notice-mini-eyebrow", N.eyebrow || "Announcement"));
    if (LABEL) copy.appendChild(el("span", "notice-mini-eyebrow", LABEL));
    copy.appendChild(el("span", "notice-mini-title", N.cornerText || N.title));
    var more = el("span", "notice-mini-more", "Read more ");
    more.appendChild(icon("fa-solid fa-arrow-right"));
    copy.appendChild(more);
    open.appendChild(copy);
    open.addEventListener("click", openPop);
    wrap.appendChild(open);
    var x = el("button", "notice-mini-close");
    x.type = "button";
    x.setAttribute("aria-label", "Hide the announcement");
    x.appendChild(icon("fa-solid fa-xmark"));
    x.addEventListener("click", function () { tuck(); hideMini(); });
    wrap.appendChild(x);
    return wrap;
  }

  function showMini(soon) {
    if (!CORNER || tucked()) return;
    if (!mini) { mini = buildMini(); document.body.appendChild(mini); }
    mini.hidden = false;
    setTimeout(function () { if (mini && !mini.hidden) mini.classList.add("is-open"); }, soon ? 360 : 30);
  }
  function hideMini() {
    if (!mini) return;
    var m = mini;
    m.classList.remove("is-open");
    if (tucked()) { mini = null; setTimeout(function () { m.remove(); }, 350); }
    else setTimeout(function () { if (!m.classList.contains("is-open")) m.hidden = true; }, 350);
  }

  /* ---------- first visit: the full pop-up; afterwards: the corner card ---------- */
  var first = N.every || !seen();
  if (!first && (!CORNER || tucked())) return;
  later(function () { whenShaped(first ? openPop : function () { showMini(false); }); });
})();
