/* =========================================================
   SKRINE — Careers: highlight the chapter in view in the sticky chapter nav
   ========================================================= */
(function () {
  "use strict";
  var links = Array.prototype.slice.call(document.querySelectorAll(".cr-chapters a[href^='#']:not(.cr-chapters-join)"));
  var sections = links.map(function (a) { return document.querySelector(a.getAttribute("href")); }).filter(Boolean);
  if (!sections.length || !("IntersectionObserver" in window)) return;

  var nav = document.querySelector(".cr-chapters");
  var join = nav && nav.querySelector(".cr-chapters-join");
  function setActive(id) {
    var on = null;
    links.forEach(function (a) {
      var hit = a.getAttribute("href") === "#" + id;
      a.classList.toggle("is-active", hit);
      if (hit) on = a;
    });
    // on phones the bar scrolls sideways: slide the active chapter into view
    // (scroll the bar only, never the page), clear of the pinned "Join us"
    if (on && nav && nav.scrollWidth > nav.clientWidth) {
      var room = nav.clientWidth - (join ? join.offsetWidth : 0);
      var left = on.offsetLeft - Math.max(16, (room - on.offsetWidth) / 2);
      nav.scrollTo({ left: Math.max(0, left), behavior: "smooth" });
    }
  }
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { if (en.isIntersecting) setActive(en.target.id); });
  }, { rootMargin: "-45% 0px -50% 0px" });
  sections.forEach(function (s) { io.observe(s); });
})();
