/* =========================================================
   SKRINE — home page loading screen (css/loader.css)
   A fast load (ready within 0.6s) shows nothing but a plain cover in the
   page's own colour, lifted the moment the page is ready. A slow one shows
   the logo: the red logo sweeps across at the pace the page really loads, and
   the screen lifts once the sweep reaches the end. What it waits for (and the
   share of the sweep each one fills):
     the page's style sheets and scripts, counted as each one finishes
       (how many: data-assets on #skLoader) ......................... 60%
     text fonts (the hero words) ......................................  10%
     hero photo (js/hero-immersive.js), counted as its bytes arrive ... 30%
   Loaded straight after #skLoader (not deferred), so it counts from the start.
   It doesn't wait for the rest of the page (images further down, analytics).
   If nothing new loads for 12s it lifts anyway, and it never stays longer than 25s
   (a slow connection keeps the sweep moving, so it isn't cut short). Coming back with the browser's
   Back button shows the page as it was left, with no loading screen.
   (2.41.7) On every page now, not just the home page. A page without the home hero photo
   (no data-hero on #skLoader) waits instead for the pictures in its first screen, and when it
   has no data-assets the number of style sheets and scripts is counted from the page itself:
     style sheets and scripts ... 70%    text fonts ... 10%    pictures in the first screen ... 20%
   ========================================================= */
(function () {
  "use strict";
  var html = document.documentElement;
  var STALL = 12000;        // nothing new has loaded for this long: lift anyway
  var MAX = 25000;          // and never longer than this
  var moved = Date.now();
  var GLIDE = 450;          // the sweep's last glide to the end (css transition is 0.4s)
  var shown = 0;
  var parts = { files: 0, fonts: 0, photo: 0 };
  // var WEIGHT = { files: 60, fonts: 10, photo: 30 };
  // (2.41.7) the home page (data-hero) waits for its hero photo; other pages for the pictures in their first screen
  var HERO = !!(el() && el().hasAttribute("data-hero"));
  var WEIGHT = HERO ? { files: 60, fonts: 10, photo: 30 } : { files: 70, fonts: 10, photo: 20 };
  var SLOW = 600;            // still loading after this long: show the logo and the sweep
  var slow = false;
  var done = false;
  html.classList.add("sk-loading");
  setTimeout(function () {
    var l = el();
    if (done || !l) return;
    slow = true;
    l.classList.add("is-slow");
  }, SLOW);

  function el() { return document.getElementById("skLoader"); }
  function img() { var l = el(); return l && l.querySelector(".sk-loader-fill"); }

  // move the sweep forward (never back)
  function update() {
    var p = 0;
    for (var k in parts) p += parts[k] * WEIGHT[k];
    if (p <= shown) return;
    shown = p;
    moved = Date.now();
    var i = img();
    if (i) i.style.setProperty("--p", p.toFixed(1) + "%");
    if (p >= 99.9) finish();
  }
  function set(part, v) { parts[part] = Math.max(parts[part], Math.min(1, v)); update(); }

  function remove() {
    html.classList.remove("sk-loading");
    var l = el();
    if (!l) return;
    l.classList.add("is-done");
    setTimeout(function () { if (l.parentNode) l.parentNode.removeChild(l); }, 700);
  }
  function finish() {
    if (done) return;
    done = true;
    if (slow) setTimeout(remove, GLIDE);   // let the sweep reach the end, then fade
    else remove();                          // fast load: the logo never showed, just lift the cover
  }
  function giveUp() { parts = { files: 1, fonts: 1, photo: 1 }; update(); }
  setTimeout(giveUp, MAX);
  var watch = setInterval(function () {
    if (done) { clearInterval(watch); return; }
    if (Date.now() - moved > STALL) { clearInterval(watch); giveUp(); }
  }, 500);

  // style sheets and scripts: each one that finishes moves the sweep on
  // var expected = +((el() || {}).getAttribute ? el().getAttribute("data-assets") : 0) || 20;
  // (2.41.7) without data-assets, the page's own style sheets and scripts are counted as the page is read
  var given = +((el() || {}).getAttribute ? el().getAttribute("data-assets") : 0) || 0;
  var expected = given || 20;
  function recount() {
    if (given) return;
    var n = 0;
    document.querySelectorAll('link[rel="stylesheet"][href], script[src]').forEach(function (t) {
      if (!/loader\.(js|css)/.test(t.getAttribute("href") || t.getAttribute("src") || "")) n++;
    });
    expected = Math.max(n, 1);
  }
  var counted = {};
  var finished = 0;
  function countEntries(list) {
    list.forEach(function (e) {
      if (counted[e.name]) return;
      if (e.initiatorType !== "script" && e.initiatorType !== "link") return;   // not fonts or images pulled in by CSS
      if (/loader\.(js|css)/.test(e.name)) return;
      counted[e.name] = 1;
      finished++;
    });
    recount();
    // the last file only counts once the page is fully read (DOMContentLoaded)
    set("files", Math.min(finished / expected, 0.95));
  }
  if (window.PerformanceObserver) {
    try { new PerformanceObserver(function (l) { countEntries(l.getEntries()); }).observe({ type: "resource", buffered: true }); } catch (e) { /* older browser: the files part fills at DOMContentLoaded */ }
  }

  // the hero photo: read from the layer hero-immersive.js made
  function heroPhoto() {
    var layer = document.querySelector(".v9-layer");
    if (!layer) return null;
    var v = layer.style.getPropertyValue("--img") || getComputedStyle(layer).getPropertyValue("--img");
    var m = /url\(["']?([^"')]+)["']?\)/.exec(v || "");
    return m ? m[1] : null;
  }

  // the photo is ready to paint (decoded), then it counts as done
  function decoded(src) {
    var i = new Image();
    i.onload = i.onerror = function () {
      if (i.decode) i.decode().then(function () { set("photo", 1); }, function () { set("photo", 1); });
      else set("photo", 1);
    };
    i.src = src;
  }

  // download the photo, moving the sweep as its bytes arrive (the browser keeps it, so the hero reuses it)
  function loadPhoto(src) {
    if (!src) { set("photo", 1); return; }
    if (!window.fetch || !window.ReadableStream) { decoded(src); return; }
    fetch(src).then(function (res) {
      var total = +res.headers.get("Content-Length") || 0;
      if (!res.ok || !res.body || !total) return res.blob().then(function () { decoded(src); });
      var reader = res.body.getReader();
      var got = 0;
      function pump() {
        return reader.read().then(function (r) {
          if (r.done) { decoded(src); return; }
          got += r.value.length;
          set("photo", 0.9 * got / total);   // the last tenth once it's decoded
          return pump();
        });
      }
      return pump();
    }).catch(function () { decoded(src); });
  }

  // (2.41.7) other pages: the pictures in the first screen (their own photos, cards, banners)
  function firstScreen() {
    var imgs = Array.prototype.filter.call(document.images, function (i) {
      if (i.closest("#skLoader")) return false;
      var r = i.getBoundingClientRect();
      return r.width > 0 && r.height > 0 && r.top < window.innerHeight && r.bottom > 0;
    });
    var left = imgs.filter(function (i) { return !i.complete; });
    var total = imgs.length;
    if (!left.length) { set("photo", 1); return; }
    var got = total - left.length;
    set("photo", got / total);
    left.forEach(function (i) {
      function one() { got++; set("photo", got / total); }
      i.addEventListener("load", one, { once: true });
      i.addEventListener("error", one, { once: true });
    });
  }

  function ready() {
    set("files", 1);
    // loadPhoto(heroPhoto());
    if (HERO) loadPhoto(heroPhoto());
    else requestAnimationFrame(firstScreen);   // after the page's scripts have drawn it
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { set("fonts", 1); }, function () { set("fonts", 1); });
    else set("fonts", 1);
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", ready, { once: true });
  else ready();

  // back / forward from the cache: the page is already drawn, so no loading screen
  window.addEventListener("pageshow", function (e) {
    if (e.persisted) { done = true; html.classList.remove("sk-loading"); var l = el(); if (l && l.parentNode) l.parentNode.removeChild(l); }
  });
})();
