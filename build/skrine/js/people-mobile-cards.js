/* =========================================================
   SKRINE — People: partner practice areas on phones
   On laptops the partner cards show their practice areas on hover
   (Layout 1 flips, Layout 2 fades). Phones have no hover, so on
   phone-sized screens (640 px and below) a tap on a partner card
   slides up a panel ("sheet") with every practice area and a link
   to the full profile.
   (Chosen after review from three options: Tap, List and Sheet.
   Tap and List, and the "Mobile cards" switch, have been removed.)
   Laptop and desktop are unchanged: the styles are scoped to
   phone widths in css/people-mobile-cards.css.

   Load after js/people.js (it uses the cards and practice areas
   people.js has already built: SKRINE_PEOPLE.partners[i]._el / ._areas).
   ========================================================= */
(function () {
  "use strict";

  var PEOPLE = window.SKRINE_PEOPLE;
  if (!PEOPLE || !PEOPLE.partners) return;
  var partners = PEOPLE.partners.filter(function (p) { return p._el; });
  if (!partners.length) return;

  var html = document.documentElement;
  var phone = window.matchMedia("(max-width: 640px)");
  // turns off the hover effects on phones (see the CSS)
  html.classList.add("mc-3");

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function icon(name) { var i = el("i", name); i.setAttribute("aria-hidden", "true"); return i; }
  function initials(name) {
    var skip = { to: 1, puan: 1, sri: 1, dato: 1, bin: 1, binti: 1 };
    var parts = name.replace(/[’'.]/g, "").split(/\s+/).filter(function (w) { return !skip[w.toLowerCase()]; });
    return (((parts[0] || "")[0] || "") + ((parts[1] || "")[0] || "")).toUpperCase();
  }
  function photoOf(card) {
    var img = card.querySelector(".photo-card-img");
    return img ? img.currentSrc || img.src : "";
  }
  function roleLine(p) { return "Partner" + (p.division ? " · " + p.division : ""); }

  /* ---------- the bottom sheet ---------- */
  var sheet = el("div", "mc-sheet");
  sheet.hidden = true;
  var backdrop = el("div", "mc-sheet-backdrop");
  var panel = el("div", "mc-sheet-panel");
  panel.setAttribute("role", "dialog");
  panel.setAttribute("aria-modal", "true");
  panel.setAttribute("aria-labelledby", "mcSheetName");
  panel.tabIndex = -1;
  sheet.appendChild(backdrop);
  sheet.appendChild(panel);
  document.body.appendChild(sheet);
  var lastFocus = null;

  function openSheet(p) {
    var card = p._el;
    var areas = p._areas || [];
    panel.textContent = "";
    panel.appendChild(el("span", "mc-sheet-handle"));
    var close = el("button", "mc-sheet-close");
    close.type = "button";
    close.setAttribute("aria-label", "Close");
    close.appendChild(icon("fa-solid fa-xmark"));
    close.addEventListener("click", closeSheet);
    panel.appendChild(close);

    var head = el("div", "mc-sheet-head");
    var ph = el("span", "mc-sheet-photo");
    var src = photoOf(card);
    if (src) { var img = el("img"); img.src = src; img.alt = ""; ph.appendChild(img); }
    else ph.appendChild(el("span", "mc-initials", initials(p.name)));
    head.appendChild(ph);
    var who = el("div");
    var name = el("h2", "mc-sheet-name", p.name);
    name.id = "mcSheetName";
    who.appendChild(name);
    who.appendChild(el("p", "mc-sheet-role", roleLine(p)));
    head.appendChild(who);
    panel.appendChild(head);

    if (areas.length) {
      panel.appendChild(el("p", "mc-sheet-label", "Practice areas"));
      var ul = el("ul", "mc-sheet-areas");
      areas.forEach(function (a) { ul.appendChild(el("li", null, a)); });
      panel.appendChild(ul);
    }
    if (card.tagName === "A") {
      var go = el("a", "btn btn--solid mc-sheet-go");
      go.href = card.href;
      go.appendChild(document.createTextNode("View full profile "));
      go.appendChild(icon("fa-solid fa-arrow-right"));
      panel.appendChild(go);
    }

    lastFocus = document.activeElement;
    sheet.hidden = false;
    html.classList.add("mc-sheet-open");
    requestAnimationFrame(function () { sheet.classList.add("is-open"); panel.focus(); });
  }
  function closeSheet() {
    if (sheet.hidden) return;
    sheet.classList.remove("is-open");
    html.classList.remove("mc-sheet-open");
    setTimeout(function () { sheet.hidden = true; }, 260);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  backdrop.addEventListener("click", closeSheet);
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") closeSheet(); });

  /* ---------- a tap on a partner card opens the sheet (phones only) ---------- */
  partners.forEach(function (p) {
    p._el.addEventListener("click", function (e) {
      if (!phone.matches) return;
      e.preventDefault();
      openSheet(p);
    });
  });
  // turning the phone / widening the window closes it
  var onWidth = function () { if (!phone.matches) closeSheet(); };
  if (phone.addEventListener) phone.addEventListener("change", onWidth);
})();
