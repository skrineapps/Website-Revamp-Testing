/* =========================================================
   SKRINE — Smooth scrolling (every page)
   Loaded by js/design.js. Uses Lenis (js/vendor/lenis.min.js,
   v1.1.20, MIT licence): mouse-wheel and trackpad scrolling glide
   with momentum instead of jumping a step at a time.

   - The page still scrolls natively underneath, so sticky elements,
     scroll-driven effects and window.scrollTo() all keep working.
   - Touch screens keep their own native scrolling (Lenis default).
   - Off for people who prefer reduced motion.
   - Anything that scrolls on its own (menus, pop-ups, carousels,
     lists inside a panel) scrolls normally, not the page behind it.
   - Paused while a pop-up is open (body.modal-open or an open dialog).
   ========================================================= */
(function () {
  "use strict";
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

  // an element under the pointer that can scroll the way the wheel is going keeps the wheel
  // function scrollsItself(node) {
  //   for (var el = node; el && el !== document.body && el !== document.documentElement; el = el.parentElement) {
  //     if (el.hasAttribute && el.hasAttribute("data-lenis-prevent")) return true;
  //     if (el.tagName === "DIALOG" && el.open) return true;
  //     var cs = getComputedStyle(el);
  //     var y = cs.overflowY, x = cs.overflowX;
  //     if ((y === "auto" || y === "scroll") && el.scrollHeight > el.clientHeight + 1) return true;
  //     if ((x === "auto" || x === "scroll") && el.scrollWidth > el.clientWidth + 1) return true;
  //   }
  //   return false;
  // }
  // (that handed every wheel turn to a sideways carousel under the pointer, such as "Individually ranked" on the
  // home page: it can't scroll up or down, so the page jumped natively mid-glide and seemed to stick. Now an element
  // keeps the wheel only if it can still scroll the way the wheel is going, from where it is.)
  var wheelX = 0, wheelY = 0;
  window.addEventListener("wheel", function (e) {
    // shift + wheel scrolls sideways
    wheelX = e.shiftKey && !e.deltaX ? e.deltaY : e.deltaX;
    wheelY = e.shiftKey && !e.deltaX ? 0 : e.deltaY;
  }, { capture: true, passive: true });
  function canScroll(el, cs, vertical, d) {
    var ov = vertical ? cs.overflowY : cs.overflowX;
    if (ov !== "auto" && ov !== "scroll") return false;
    var pos = vertical ? el.scrollTop : Math.abs(el.scrollLeft);
    var max = vertical ? el.scrollHeight - el.clientHeight : el.scrollWidth - el.clientWidth;
    if (max <= 1) return false;
    return d > 0 ? pos < max - 1 : pos > 1;
  }
  function scrollsItself(node) {
    var vertical = Math.abs(wheelY) >= Math.abs(wheelX);
    var d = vertical ? wheelY : wheelX;
    for (var el = node; el && el !== document.body && el !== document.documentElement; el = el.parentElement) {
      if (el.hasAttribute && el.hasAttribute("data-lenis-prevent")) return true;
      if (el.tagName === "DIALOG" && el.open) return true;
      if (d && canScroll(el, getComputedStyle(el), vertical, d)) return true;
    }
    return false;
  }

  // a laptop that struggled once keeps native scrolling for the rest of the visit
  var OFF_KEY = "skrine-smooth-off";
  function offForVisit() { try { return sessionStorage.getItem(OFF_KEY) === "1"; } catch (e) { return false; } }

  function start() {
    if (!window.Lenis || offForVisit()) return;
    // very low-powered machines: keep the browser's own scrolling
    if (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2) return;
    // Lenis replaces the browser's own smooth scroll
    document.documentElement.style.scrollBehavior = "auto";

    var lenis = new window.Lenis({
      lerp: 0.14,                                       // each frame closes 14% of the gap: smooth, but stays close to the wheel
      wheelMultiplier: 1,
      smoothWheel: true,
      anchors: { offset: -90 },                         // in-page links (#section) glide too, clear of the header
      prevent: scrollsItself
    });
    window.SkrineLenis = lenis;

    // watchdog: if frames come too slowly while gliding, smooth scrolling is making it worse,
    // so hand scrolling back to the browser (here and on the next pages of this visit)
    var alive = true, last = 0, slow = 0, seen = 0;
    function raf(time) {
      if (!alive) return;
      lenis.raf(time);
      if (lenis.isScrolling && last) {
        var dt = time - last;
        seen++;
        if (dt > 28) slow++;                            // under ~35 frames a second
        if (seen >= 90) {
          if (slow / seen > 0.35) {
            alive = false;
            lenis.destroy();
            window.SkrineLenis = null;
            document.documentElement.style.scrollBehavior = "";
            try { sessionStorage.setItem(OFF_KEY, "1"); } catch (e) {}
            return;
          }
          seen = 0; slow = 0;
        }
      }
      last = time;
      requestAnimationFrame(raf);
    }
    requestAnimationFrame(raf);

    // pause while a pop-up is open
    function sync() {
      if (!alive) return;
      var open = document.body.classList.contains("modal-open") || !!document.querySelector("dialog[open]");
      if (open) lenis.stop(); else lenis.start();
    }
    new MutationObserver(sync).observe(document.body, { attributes: true, attributeFilter: ["class"], subtree: false });
    document.addEventListener("close", sync, true);
    document.addEventListener("toggle", sync, true);

    // content that grows or shrinks (filters, "Load more", accordions) keeps the scroll limits right
    // if (window.ResizeObserver) new ResizeObserver(function () { if (alive) lenis.resize(); }).observe(document.body);
    // (Dec 2026) measured once the page has stopped changing size, not on every frame: an
    // accordion sliding open (Our Work) grows the page each frame, and re-measuring the whole
    // page that often made the opening lag
    var resizeTimer = null;
    if (window.ResizeObserver) new ResizeObserver(function () {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(function () { if (alive) lenis.resize(); }, 120);
    }).observe(document.body);
  }

  var src = window.SKRINE_THEME ? window.SKRINE_THEME + "js/smooth-scroll.js" : (document.currentScript && document.currentScript.src) || "";
  var s = document.createElement("script");
  s.src = src ? new URL("vendor/lenis.min.js", src).href : "js/vendor/lenis.min.js";
  s.onload = function () {
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start); else start();
  };
  document.head.appendChild(s);
})();
