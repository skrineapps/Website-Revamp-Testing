/* Skrine fields: "Photo position" on an alert.
   Shows the alert's featured image; a click sets the point to keep in view ("x% y%", saved in the hidden
   input). Two previews show it as on the Alerts page: the newest alert's large card, and the small photo
   beside the other recent alerts. Follows the Featured image box: choosing or removing a photo updates it. */
(function () {
  "use strict";
  document.querySelectorAll(".skrine-focus").forEach(function (box) {
    var input = document.getElementById(box.getAttribute("data-target"));
    box.innerHTML =
      '<div class="skf-wrap">' +
      '  <div class="skf-pick" title="Click the part to keep in view"><img alt=""><span class="skf-dot" aria-hidden="true"></span></div>' +
      // the shapes measured on the Alerts page (laptop 1360 px / phone 390 px wide)
      '  <div class="skf-previews">' +
      '    <figure><div class="skf-prev" style="aspect-ratio:722/639;width:150px"><img alt=""></div><figcaption>Newest alert, laptop</figcaption></figure>' +
      '    <figure><div class="skf-prev" style="aspect-ratio:343/519;width:100px"><img alt=""></div><figcaption>Newest alert, phone</figcaption></figure>' +
      '    <figure><div class="skf-prev" style="aspect-ratio:163/213;width:70px"><img alt=""></div><figcaption>Other alerts, laptop</figcaption></figure>' +
      '    <figure><div class="skf-prev" style="aspect-ratio:103/219;width:48px"><img alt=""></div><figcaption>Other alerts, phone</figcaption></figure>' +
      '  </div>' +
      '</div>' +
      '<p class="skf-none">Choose a Featured image (on the right) to position it here.</p>' +
      '<p><button type="button" class="button-link skf-reset">Centre</button> <span class="skf-value"></span></p>';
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
