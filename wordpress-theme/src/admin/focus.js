/* Skrine fields: "Photo position" on an alert or a news story.
   data-shapes on the box (inc/content-types.php skrine_focus_attrs) sets the previews for news:
   [[width, height, preview width, caption]…]; data-note adds a line under them; data-min ("1600x900")
   warns when the photo is smaller than that. Without them: the Alerts page's shapes.
   Shows the alert's featured image; a click sets the point to keep in view ("x% y%", saved in the hidden
   input). Two previews show it as on the Alerts page: the newest alert's large card, and the small photo
   beside the other recent alerts. Follows the Featured image box: choosing or removing a photo updates it. */
(function () {
  "use strict";
  document.querySelectorAll(".skrine-focus").forEach(function (box) {
    var input = document.getElementById(box.getAttribute("data-target"));
    var shapes = null;
    try { shapes = JSON.parse(box.getAttribute("data-shapes") || "null"); } catch (e) { shapes = null; }
    var esc = function (t) { return String(t).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; }); };
    var custom = shapes ? shapes.map(function (s) {
      return '    <figure><div class="skf-prev" style="aspect-ratio:' + s[0] + "/" + s[1] + ";width:" + s[2] + 'px"><img alt=""></div><figcaption>' + esc(s[3]) + "</figcaption></figure>";
    }).join("") : "";
    var note = box.getAttribute("data-note");
    box.innerHTML =
      '<div class="skf-wrap">' +
      '  <div class="skf-pick" title="Click the part to keep in view"><img alt=""><span class="skf-dot" aria-hidden="true"></span></div>' +
      // the shapes measured on the Alerts page (laptop 1360 px / phone 390 px wide)
      '  <div class="skf-previews">' + (custom ||
      '    <figure><div class="skf-prev" style="aspect-ratio:722/639;width:150px"><img alt=""></div><figcaption>Newest alert, laptop</figcaption></figure>' +
      '    <figure><div class="skf-prev" style="aspect-ratio:343/519;width:100px"><img alt=""></div><figcaption>Newest alert, phone</figcaption></figure>' +
      '    <figure><div class="skf-prev" style="aspect-ratio:163/213;width:70px"><img alt=""></div><figcaption>Other alerts, laptop</figcaption></figure>' +
      '    <figure><div class="skf-prev" style="aspect-ratio:103/219;width:48px"><img alt=""></div><figcaption>Other alerts, phone</figcaption></figure>') +
      '  </div>' +
      (note ? '  <p class="description skf-note">' + esc(note) + "</p>" : "") +
      '</div>' +
      '<p class="skf-none">Choose a Featured image (on the right) to position it here.</p>' +
      '<p><button type="button" class="button-link skf-reset">Centre</button> <span class="skf-value"></span></p>' +
      '<p class="skf-size" hidden></p>';
    var pick = box.querySelector(".skf-pick"), dot = box.querySelector(".skf-dot");
    var imgs = box.querySelectorAll("img"), none = box.querySelector(".skf-none"), wrap = box.querySelector(".skf-wrap");
    var label = box.querySelector(".skf-value");

    function get() {
      var m = /^(\d{1,3})% (\d{1,3})%$/.exec(input.value || "");
      return m ? [+m[1], +m[2]] : [50, 50];
    }
    function draw() {
      var p = get();
      dot.style.left = p[0] + "%";
      dot.style.top = p[1] + "%";
      box.querySelectorAll(".skf-prev img").forEach(function (im) { im.style.objectPosition = p[0] + "% " + p[1] + "%"; });
      label.textContent = input.value ? "Position: " + input.value : "Position: centre";
    }
    pick.addEventListener("click", function (e) {
      var r = pick.getBoundingClientRect();
      var x = Math.round(Math.min(100, Math.max(0, (e.clientX - r.left) / r.width * 100)));
      var y = Math.round(Math.min(100, Math.max(0, (e.clientY - r.top) / r.height * 100)));
      input.value = x + "% " + y + "%";
      draw();
    });
    box.querySelector(".skf-reset").addEventListener("click", function () { input.value = ""; draw(); });

    // the photo: whatever the Featured image box shows (full size when WordPress gives it)
    function photo() {
      var t = document.querySelector("#postimagediv img");
      if (!t) return "";
      var src = t.getAttribute("src") || "";
      // the box shows a resized copy ("-266x150.jpg"); the original shows the whole photo
      return src.replace(/-\d+x\d+(\.[a-z]+)(\?.*)?$/i, "$1$2");
    }
    // the photo's size, with a warning below the recommended minimum
    var min = (box.getAttribute("data-min") || "").split("x").map(Number);
    var sizeEl = box.querySelector(".skf-size");
    var big = box.querySelector(".skf-pick img");
    big.addEventListener("load", function () {
      // a tall photo: narrower picker, so it isn't taller than about 420 px
      if (big.naturalWidth) pick.style.width = Math.round(Math.min(360, 420 * big.naturalWidth / big.naturalHeight)) + "px";
      if (!min[0] || !big.naturalWidth) { sizeEl.hidden = true; return; }
      var w = big.naturalWidth, h = big.naturalHeight, portrait = h > w;
      // landscape: at least min[0] wide; portrait: at least min[0] * 0.75 tall
      var small = portrait ? h < min[0] * 0.75 : w < min[0];
      sizeEl.hidden = false;
      sizeEl.className = "skf-size" + (small ? " skf-size--warn" : "");
      sizeEl.textContent = "This photo: " + w + " × " + h + " px" + (portrait ? " (portrait)" : "") +
        (small ? ". Smaller than recommended (" + (portrait ? Math.round(min[0] * 0.75) + " px tall" : min[0] + " px wide") + "): it may look soft on large screens." : ".");
    });
    function sync() {
      var src = photo();
      wrap.hidden = !src;
      none.hidden = !!src;
      imgs.forEach(function (im) { if (src && im.getAttribute("src") !== src) im.src = src; });
      draw();
    }
    var target = document.getElementById("postimagediv");
    if (target && window.MutationObserver) new MutationObserver(sync).observe(target, { childList: true, subtree: true, attributes: true });
    sync();
  });
})();
