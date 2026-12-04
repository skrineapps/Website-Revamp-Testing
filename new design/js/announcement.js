/* =========================================================
   SKRINE — Important announcement on the home page
   Data: window.SKRINE_ANNOUNCEMENT (in WordPress: set by the firm; nothing shows without it)
     id        changes when the announcement changes (a closed one stays closed for that visitor)
     layout    "popup" (middle of the screen) or "bar" (along the foot of the screen)
     eyebrow   small red line, e.g. "Important notice"; icon: a Font Awesome name, e.g. "fa-solid fa-bullhorn"
     title, text (one paragraph per line), date (optional line under the text)
     button    { label, url } (optional)
     image     a photo beside the text (pop-up only, optional); imageFocus: which part to keep, e.g. "80% center"
     every     true: show on every visit, even after it was closed
     from, until  optional start / end (milliseconds since 1970); delay: ms before it appears (default 900)
   Closes with the ✕, Esc, or a click outside the pop-up; with a button, a "Close" button sits beside it.
   ========================================================= */
(function () {
  "use strict";
  var N = window.SKRINE_ANNOUNCEMENT;

  /* sample: index.html?notice=popup | photo | bar (for reviewing the design; the WordPress theme leaves it out) */
  var demo = (location.search.match(/[?&]notice=(popup|photo|bar)/) || [])[1];
  if (!N && demo) {
    N = {
      id: "demo-" + Date.now(), every: true, delay: 300,
      layout: demo === "bar" ? "bar" : "popup",
      eyebrow: "Important notice",
      title: "Our offices will be closed for the Christmas holiday",
      text: "Our Kuala Lumpur office will be closed from 24 to 26 December 2026 and will reopen on Monday, 28 December 2026.\nFor urgent matters during this period, please contact your usual Skrine lawyer by email.",
      date: "Posted 3 December 2026",
      button: { label: "Contact us", url: "new%20design/contact.html" },
      image: demo === "photo" ? "new%20design/images/careers/cover-awards.jpg" : "",
      imageFocus: "88% 50%"
    };
  }
  /* /sample */
  if (!N || !N.title) return;
  // start and end dates (WordPress sends them as times), checked here too so a cached page stops on time
  var now = Date.now();
  if ((N.from && now < N.from) || (N.until && now > N.until)) return;

  var KEY = "skrine-notice-" + (N.id || N.title);
  function seen() { try { return localStorage.getItem(KEY) === "1"; } catch (e) { return false; } }
  function remember() { try { localStorage.setItem(KEY, "1"); } catch (e) { /* private window */ } }
  if (!N.every && seen()) return;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function icon(cls) { var i = el("i", cls); i.setAttribute("aria-hidden", "true"); return i; }
  function paragraphs(into) {
    String(N.text || "").split(/\n+/).filter(function (t) { return t.trim(); }).forEach(function (t) { into.appendChild(el("p", null, t)); });
  }
  function button(cls) {
    if (!N.button || !N.button.label || !N.button.url) return null;
    var a = el("a", "btn " + cls);
    a.href = N.button.url;
    if (/^(https?:)?\/\//.test(N.button.url) && N.button.url.indexOf(location.host) < 0) { a.target = "_blank"; a.rel = "noopener"; }
    a.appendChild(document.createTextNode(N.button.label + " "));
    a.appendChild(icon("fa-solid fa-arrow-right"));
    return a;
  }

  var lastFocus = document.activeElement;
  var box;

  function close() {
    remember();
    box.classList.remove("is-open");
    document.removeEventListener("keydown", onKey);
    document.documentElement.style.overflow = "";
    setTimeout(function () { box.remove(); }, 350);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  function onKey(e) {
    if (e.key === "Escape") { close(); return; }
    // keep the keyboard inside the pop-up while it is open
    if (e.key === "Tab" && N.layout !== "bar") {
      var f = box.querySelectorAll("a[href], button");
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  }

  if (N.layout === "bar") {
    /* ---------- bar along the foot of the screen ---------- */
    box = el("aside", "notice-bar");
    box.setAttribute("aria-label", N.eyebrow || "Announcement");
    var ic = el("span", "notice-bar-icon");
    ic.appendChild(icon(N.icon || "fa-solid fa-bullhorn"));
    box.appendChild(ic);
    var copy = el("div", "notice-bar-copy");
    copy.appendChild(el("p", "notice-bar-title", N.title));
    var first = String(N.text || "").split(/\n+/)[0];
    if (first) copy.appendChild(el("p", "notice-bar-text", first));
    box.appendChild(copy);
    var bb = button("btn--solid");
    if (bb) box.appendChild(bb);
    var x = el("button", "notice-bar-close");
    x.type = "button";
    x.setAttribute("aria-label", "Close the announcement");
    x.appendChild(icon("fa-solid fa-xmark"));
    x.addEventListener("click", close);
    box.appendChild(x);
    document.body.appendChild(box);
    document.addEventListener("keydown", function (e) { if (e.key === "Escape" && box.isConnected) close(); });
  } else {
    /* ---------- pop-up ---------- */
    box = el("div", "notice-pop");
    var card = el("div", "notice-card" + (N.image ? " has-photo" : ""));
    card.setAttribute("role", "dialog");
    card.setAttribute("aria-modal", "true");
    card.setAttribute("aria-labelledby", "noticeTitle");
    if (N.image) {
      var ph = el("div", "notice-photo");
      var img = el("img");
      img.src = N.image;
      img.alt = "";
      if (N.imageFocus) img.style.setProperty("--focus", N.imageFocus);
      ph.appendChild(img);
      card.appendChild(ph);
    }
    var body = el("div", "notice-body");
    var eb = el("p", "notice-eyebrow");
    eb.appendChild(icon(N.icon || "fa-solid fa-bullhorn"));
    eb.appendChild(document.createTextNode(N.eyebrow || "Announcement"));
    body.appendChild(eb);
    var h = el("h2", "notice-title", N.title);
    h.id = "noticeTitle";
    body.appendChild(h);
    var tx = el("div", "notice-text");
    paragraphs(tx);
    body.appendChild(tx);
    if (N.date) body.appendChild(el("p", "notice-date", N.date));
    // var acts = el("div", "notice-actions");
    // var pb = button("btn--solid");
    // if (pb) acts.appendChild(pb);
    // var later = el("button", "btn btn--outline", "Close");
    // later.type = "button";
    // later.addEventListener("click", close);
    // acts.appendChild(later);
    // body.appendChild(acts);
    // (a "Close" button only beside a link button: without one, the ✕ is enough; two close buttons looked doubled)
    var pb = button("btn--solid");
    var later = null;
    if (pb) {
      var acts = el("div", "notice-actions");
      acts.appendChild(pb);
      later = el("button", "btn btn--outline", "Close");
      later.type = "button";
      later.addEventListener("click", close);
      acts.appendChild(later);
      body.appendChild(acts);
    }
    card.appendChild(body);
    var cx = el("button", "notice-close");
    cx.type = "button";
    cx.setAttribute("aria-label", "Close the announcement");
    cx.appendChild(icon("fa-solid fa-xmark"));
    cx.addEventListener("click", close);
    card.appendChild(cx);
    box.appendChild(card);
    box.addEventListener("click", function (e) { if (e.target === box) close(); });
    document.body.appendChild(box);
    document.documentElement.style.overflow = "hidden";
    document.addEventListener("keydown", onKey);
    // setTimeout(function () { (pb || later).focus({ preventScroll: true }); }, 50);
    setTimeout(function () { (pb || cx).focus({ preventScroll: true }); }, 50);
  }

  // shown a moment after the page appears, so it doesn't cover the page as it loads
  setTimeout(function () { box.classList.add("is-open"); }, N.delay != null ? N.delay : 900);
})();
