/* =========================================================
   SKRINE — immersive hero (home page only), on both designs (html.imm)

   One image per design (ART below): Design 1 images/d25/arches.jpg,
   Design 2 images/d9/heritage.jpg. Each value brings the camera closer.

   Laptop / desktop (wide screen with a mouse):
     the hero pins in place while the page scrolls through it.
     Scrolling moves Wisdom -> Fortitude -> Ingenuity while the photo
     zooms in smoothly; after the third the page carries on as normal.
     Clicking a word scrolls to it. A rail beside the words shows progress.
   Phone / tablet (touch, or narrow):
     no scroll-through (a phone can't pin the hero), so it opens straight
     on the finished look, with no animation to wait for.

   Value lines: each value's tagline (VALUES below), shown under its own word
   (a short red rule in front, no quotation marks) while that word is on.
   After the third value the hero settles into the finished look (all three
   words, "Ingenuity." on the red band, the original tagline) and "Our Story"
   pulses once. Scrolling back up (or tapping a word) returns to the values.
   Hover (laptop): a gentle zoom-in and a soft light follow the cursor; the
   photo never slides, so its edges are never shown.
   ========================================================= */
(function () {
  "use strict";
  var html = document.documentElement;
  if (!html.classList.contains("imm")) return;
  var hero = document.querySelector(".hero");
  if (!hero) return;

  var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var BASE = window.SKRINE_THEME ? window.SKRINE_THEME + "css/themes.css" : (document.querySelector('link[href*="themes.css"]') || {}).href;
  // every design's own painting: [file under images/, where it sits, where the camera moves in]
  var ART = {
    "1": ["d25/arches.jpg", "70% 50%", "78% 50%"],     // white arches, a red ribbon
    "2": ["d9/heritage.jpg", "0% 50%", "30% 52%"]      // clock tower, Twin Towers, Merdeka 118
  };
  var art = ART[window.SKRINE_DESIGN] || ART["1"];
  var IMG = BASE ? BASE.replace(/css\/themes\.css.*$/, "images/") : "new%20design/images/";
  var PHOTO = art[0];
  var ORIGIN = art[2];
  // each value's tagline (firm copy, Nov 2026); were quotes from skrine.com/profile/our-values:
  //   "We believe that wisdom comes from being open to learning."
  //   "Just ‘good’ is never good enough — we strive for excellence in all that we do."
  //   "We don’t believe in standing still."
  var VALUES = [
    { zoom: 1.0, line: "Insight, judgment and experience for the right result" },
    { zoom: 1.16, line: "Prepared for every challenge. Committed to every outcome." },
    { zoom: 1.34, line: "Solutions for a world that never stays still" }
  ];

  /* ---------- build: a stage that holds everything, photo layers, light ---------- */
  var stage = document.createElement("div");
  stage.className = "v9-stage";
  while (hero.firstChild) stage.appendChild(hero.firstChild);
  hero.appendChild(stage);
  hero.classList.add("v9-hero");

  var bg = stage.querySelector(".hero-bg");
  var photo = document.createElement("div");
  photo.className = "v9-layer is-on";
  photo.setAttribute("aria-hidden", "true");
  var HOME = window.SKRINE_HOME || {};
  (HOME.values || []).forEach(function (l, i) { if (l && VALUES[i]) VALUES[i].line = l; });
  photo.style.setProperty("--img", 'url("' + (HOME.heroImage || IMG + PHOTO) + '")');
  photo.style.setProperty("--pos", HOME.heroPos || art[1]);
  photo.style.setProperty("--origin", HOME.heroOrigin || ORIGIN);
  photo.style.setProperty("--zoom", VALUES[0].zoom);
  bg.insertAdjacentElement("afterend", photo);
  var layers = [photo];
  var light = document.createElement("div");
  light.className = "v9-light";
  light.setAttribute("aria-hidden", "true");
  layers[layers.length - 1].insertAdjacentElement("afterend", light);

  var panel = stage.querySelector(".hero-panel");
  var words = Array.prototype.slice.call(stage.querySelectorAll(".ht-word"));
  var sub = stage.querySelector(".hero-sub");
  var story = stage.querySelector(".hero-actions .btn--solid");

  // progress: a rail beside the words (desktop) / a three-step bar (phone)
  var steps = document.createElement("div");
  steps.className = "v9-steps";
  steps.setAttribute("aria-hidden", "true");
  VALUES.forEach(function () { steps.appendChild(document.createElement("span")); });
  panel.insertBefore(steps, panel.querySelector(".hero-tagline"));

  // each value's line sits under its own word (was one quoted line under all three, in .hero-sub);
  // it opens while its word is on, led by a short red rule instead of quotation marks
  var lines = words.map(function (w, i) {
    var ln = document.createElement("span");
    ln.className = "v9-line";
    var t = document.createElement("span");
    t.textContent = VALUES[i] ? VALUES[i].line : "";
    ln.appendChild(t);
    w.insertAdjacentElement("afterend", ln);
    return ln;
  });

  var subOriginal = sub ? sub.innerHTML : "";
  var current = -1, seen = {}, DONE = VALUES.length;

  // the finished look, shown once all three values have been seen
  function finish() {
    if (current === DONE) return;
    current = DONE;
    hero.classList.add("v9-done");
    hero.classList.remove("v9-intro");
    words.forEach(function (w) { w.classList.remove("is-on"); w.setAttribute("aria-pressed", "false"); });
    Array.prototype.forEach.call(steps.children, function (s) { s.classList.remove("is-on"); s.classList.add("is-done"); });
    lines.forEach(function (ln) { ln.classList.remove("is-on"); });
    // if (sub) {
    //   sub.classList.add("is-swapping");
    //   setTimeout(function () { sub.innerHTML = subOriginal; sub.classList.remove("is-swapping"); }, reduce ? 0 : 320);
    // }
    // (the original tagline comes back under the words; the value lines are under their own words)
    if (sub) { sub.innerHTML = subOriginal; sub.classList.remove("is-hidden"); }
    if (story && !story.classList.contains("v9-ready")) story.classList.add("v9-ready");
  }

  // landing (laptop, before any scroll): just the three words, clear; no value line yet
  var INTRO = -2;
  function intro() {
    if (current === INTRO) return;
    current = INTRO;
    hero.classList.remove("v9-done");
    hero.classList.add("v9-intro");
    words.forEach(function (w) { w.classList.remove("is-on"); w.setAttribute("aria-pressed", "false"); });
    lines.forEach(function (ln) { ln.classList.remove("is-on"); });
    if (sub) sub.classList.add("is-hidden");
  }

  function show(i) {
    if (i === current) return;
    current = i;
    hero.classList.remove("v9-done");
    hero.classList.remove("v9-intro");
    if (mode !== "scroll") photo.style.setProperty("--zoom", VALUES[i].zoom);   // phone: step to this value's zoom
    words.forEach(function (w, k) { w.classList.toggle("is-on", k === i); w.setAttribute("aria-pressed", String(k === i)); });
    Array.prototype.forEach.call(steps.children, function (s, k) { s.classList.toggle("is-on", k === i); s.classList.toggle("is-done", k < i); });
    // if (sub) {
    //   sub.classList.add("is-swapping");
    //   setTimeout(function () {
    //     sub.textContent = "“" + VALUES[i].line + "”";
    //     sub.classList.remove("is-swapping");
    //   }, reduce ? 0 : 320);
    // }
    // (the line opens under its own word; the tagline under the words steps aside meanwhile)
    lines.forEach(function (ln, k) { ln.classList.toggle("is-on", k === i); });
    if (sub) sub.classList.add("is-hidden");
    seen[i] = true;
    clearTimeout(settle);
    // phone: after resting on the last value, settle into the finished look
    if (mode === "swipe" && i === VALUES.length - 1 && Object.keys(seen).length === VALUES.length) settle = setTimeout(finish, reduce ? 0 : 3200);
  }
  var settle = null;

  words.forEach(function (w) { w.setAttribute("tabindex", "0"); w.setAttribute("role", "button"); });

  /* ---------- choose a mode; switch if the window changes ---------- */
  var desktopMQ = window.matchMedia("(min-width: 761px) and (hover: hover) and (pointer: fine)");
  var mode = null, cleanup = [];
  function on(el, ev, fn, opt) { el.addEventListener(ev, fn, opt); cleanup.push(function () { el.removeEventListener(ev, fn, opt); }); }

  function setMode() {
    var next = desktopMQ.matches && !reduce ? "scroll" : "swipe";
    if (next === mode) return;
    cleanup.forEach(function (f) { f(); });
    cleanup = [];
    mode = next;
    hero.classList.toggle("v9-scroll", mode === "scroll");
    hero.classList.toggle("v9-swipe", mode === "swipe");
    if (mode === "scroll") {
      hero.classList.remove("v9-static");
      words.forEach(function (w) { w.setAttribute("tabindex", "0"); w.setAttribute("role", "button"); });
    }
    if (mode === "scroll") startScroll(); else startSwipe();
  }

  /* ---------- laptop: scroll through the values ---------- */
  function startScroll() {
    var ticking = false;
    function progress() {
      var r = hero.getBoundingClientRect();
      var run = hero.offsetHeight - window.innerHeight;
      return run > 0 ? Math.min(1, Math.max(0, -r.top / run)) : 0;
    }
    function update() {
      ticking = false;
      var p = progress();
      // four bands of scroll: Wisdom, Fortitude, Ingenuity, then the finished look
      var band = Math.floor(p * (VALUES.length + 1) * 0.999);
      // if (band >= VALUES.length) finish(); else show(band);
      // before the visitor starts scrolling: the three words only; Wisdom's line opens on the first scroll
      if (-hero.getBoundingClientRect().top < 24) intro();
      else if (band >= VALUES.length) finish(); else show(band);
      hero.style.setProperty("--v9-p", p.toFixed(3));
      // zoom glides continuously with the scroll, from the first value's framing to the last
      var z = VALUES[0].zoom + (VALUES[VALUES.length - 1].zoom - VALUES[0].zoom) * p;
      photo.style.setProperty("--zoom", z.toFixed(3));
    }
    on(window, "scroll", function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    on(window, "resize", update);

    // clicking a word scrolls to its band
    words.forEach(function (w, i) {
      function go() {
        var top = hero.getBoundingClientRect().top + window.scrollY;
        var run = hero.offsetHeight - window.innerHeight;
        window.scrollTo({ top: top + run * ((i + 0.5) / (VALUES.length + 1)), behavior: "smooth" });
      }
      on(w, "click", go);
      on(w, "keydown", function (e) { if (e.key === "Enter" || e.key === " ") { e.preventDefault(); go(); } });
    });

    // hover: a gentle zoom-in (never a slide, so no edge shows) and a soft light under the cursor
    on(hero, "pointerenter", function () { photo.style.setProperty("--hz", "1.035"); });
    on(hero, "pointerleave", function () { photo.style.setProperty("--hz", "1"); });
    var raf = null, mx = 50, my = 50;
    on(hero, "pointermove", function (e) {
      var r = stage.getBoundingClientRect();
      mx = (e.clientX - r.left) / r.width * 100; my = (e.clientY - r.top) / r.height * 100;
      if (!raf) raf = requestAnimationFrame(function () {
        raf = null;
        light.style.setProperty("--mx", mx.toFixed(1) + "%");
        light.style.setProperty("--my", my.toFixed(1) + "%");
      });
    });
    update();
  }

  /* ---------- phone / tablet: the finished look straight away ---------- */
  function startSwipe() {
    clearTimeout(settle);
    photo.style.setProperty("--hz", "1");
    photo.style.setProperty("--zoom", VALUES[VALUES.length - 1].zoom);
    hero.classList.add("v9-static");
    hero.classList.remove("v9-intro");
    if (current === DONE) return;
    current = DONE;
    hero.classList.add("v9-done");
    words.forEach(function (w) { w.classList.remove("is-on"); w.setAttribute("aria-pressed", "false"); w.removeAttribute("tabindex"); w.removeAttribute("role"); });
    Array.prototype.forEach.call(steps.children, function (s) { s.classList.remove("is-on"); s.classList.add("is-done"); });
    lines.forEach(function (ln) { ln.classList.remove("is-on"); });
    // if (sub) sub.innerHTML = subOriginal;
    if (sub) { sub.innerHTML = subOriginal; sub.classList.remove("is-hidden"); }
  }

  setMode();
  // if (mode === "scroll" && current < 0) show(0);
  if (mode === "scroll" && current === -1) intro();
  if (desktopMQ.addEventListener) desktopMQ.addEventListener("change", setMode);
  else if (desktopMQ.addListener) desktopMQ.addListener(setMode);
})();
