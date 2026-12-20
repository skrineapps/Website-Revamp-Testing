/* =========================================================
   SKRINE — One upcoming event (event.html?e=<name>)
   - Date panel (day, month, weekday, countdown) beside the type and format,
     title, time and place, the short summary, Register and Add to calendar
   - Optional photo (shown whole over a blurred copy, never cropped)
   - About the event (the write-up), What you'll take away, Speakers
   - Side panel: the details again with the buttons, and Share
   - Also coming up: the next events
   Data: window.SKRINE_UPCOMING (js/news-data.js; in WordPress, Upcoming Events in wp-admin).
   An event's name in the address is its title as a slug (same rule as the news pages).
   ========================================================= */
(function () {
  "use strict";

  var A = window.SkrineArticle;
  var el = A.el;
  var MON = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
  var MON_LONG = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
  var WDAY = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];

  function pad(n) { return (n < 10 ? "0" : "") + n; }
  var now = new Date();
  var todayISO = now.getFullYear() + "-" + pad(now.getMonth() + 1) + "-" + pad(now.getDate());
  function day(iso) { return new Date(iso + "T00:00:00"); }
  function longDate(iso) { var d = day(iso); return d.getDate() + " " + MON_LONG[d.getMonth()] + " " + d.getFullYear(); }
  function dateRange(e) {
    if (!e.endDate || e.endDate === e.date) return longDate(e.date);
    var a = day(e.date), b = day(e.endDate);
    if (a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth()) return a.getDate() + " – " + longDate(e.endDate);
    return longDate(e.date) + " – " + longDate(e.endDate);
  }
  function until(e) {
    var n = Math.round((day(e.date) - day(todayISO)) / 86400000);
    if (n < 0) return (e.endDate || e.date) >= todayISO ? "On now" : "Has taken place";
    return n === 0 ? "Today" : n === 1 ? "Tomorrow" : n < 7 ? "In " + n + " days" : n < 14 ? "Next week" : "In " + Math.round(n / 7) + " weeks";
  }
  function slug(e) { return e.slug || A.slugify(e.title); }
  function eventUrl(e) { return "event.html?e=" + encodeURIComponent(slug(e)); }
  function isURL(v) { return /^(https?:)?\/\//.test(v || ""); }

  var ALL = (window.SKRINE_UPCOMING || []).slice().sort(function (a, b) { return a.date < b.date ? -1 : 1; });
  var want = new URLSearchParams(window.SKRINE_QS || location.search).get("e") || "";
  var E = ALL.filter(function (e) { return slug(e) === want; })[0];
  if (!E) {
    // (removed, not hidden: their grid layouts would override "hidden")
    document.querySelectorAll(".evp-head, .evp-hero, .evp-layout").forEach(function (n) { n.remove(); });
    document.getElementById("arMissing").hidden = false;
    moreEvents(null);
    return;
  }
  document.title = E.title + " | Skrine";

  /* ---------- buttons: Register, Add to calendar ---------- */
  function registerBtn(cls) {
    if (!E.register) return null;
    var a = el("a", "btn btn--solid " + (cls || ""));
    a.href = E.register;
    if (isURL(E.register)) { a.target = "_blank"; a.rel = "noopener"; }
    a.innerHTML = (E.registerLabel ? "" : "Register your place") + ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>';
    if (E.registerLabel) a.insertBefore(document.createTextNode(E.registerLabel), a.firstChild);
    return a;
  }

  // a calendar file: start and end from the time line when it reads like "9:00 am – 12:30 pm" (Malaysia time),
  // else the whole day(s)
  function icsHref() {
    var t = String(E.time || "").match(/(\d{1,2})(?:[:.](\d{2}))?\s*([ap])\.?m/gi) || [];
    function hm(s) {
      var m = /(\d{1,2})(?:[:.](\d{2}))?\s*([ap])/i.exec(s);
      var h = +m[1] % 12 + (m[3].toLowerCase() === "p" ? 12 : 0);
      return [h, +(m[2] || 0)];
    }
    function stamp(iso, h, mi) {
      // Malaysia is UTC+8 all year
      var d = new Date(Date.UTC(+iso.slice(0, 4), +iso.slice(5, 7) - 1, +iso.slice(8, 10), h - 8, mi));
      return d.toISOString().replace(/[-:]/g, "").replace(/\.\d{3}/, "");
    }
    var start, end;
    if (t.length) {
      var s = hm(t[0]), f = t[1] ? hm(t[1]) : [s[0] + 1, s[1]];
      start = "DTSTART:" + stamp(E.date, s[0], s[1]);
      end = "DTEND:" + stamp(E.endDate || E.date, f[0], f[1]);
    } else {
      var last = day(E.endDate || E.date);
      last.setDate(last.getDate() + 1);
      start = "DTSTART;VALUE=DATE:" + E.date.replace(/-/g, "");
      end = "DTEND;VALUE=DATE:" + last.getFullYear() + pad(last.getMonth() + 1) + pad(last.getDate());
    }
    var esc = function (v) { return String(v || "").replace(/([,;\\])/g, "\\$1").replace(/\n/g, "\\n"); };
    var ics = [
      "BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//Skrine//Events//EN", "BEGIN:VEVENT",
      "UID:" + slug(E) + "@skrine", "DTSTAMP:" + new Date().toISOString().replace(/[-:]/g, "").replace(/\.\d{3}/, ""),
      start, end, "SUMMARY:" + esc(E.title), "LOCATION:" + esc(E.location),
      "DESCRIPTION:" + esc((E.summary ? E.summary + "\n\n" : "") + location.href),
      "URL:" + location.href, "END:VEVENT", "END:VCALENDAR"
    ].join("\r\n");
    return "data:text/calendar;charset=utf-8," + encodeURIComponent(ics);
  }
  function calendarBtn(cls) {
    var a = el("a", "btn btn--outline " + (cls || ""));
    a.href = icsHref();
    a.download = slug(E).slice(0, 60) + ".ics";
    a.innerHTML = '<i class="fa-regular fa-calendar-plus" aria-hidden="true"></i> Add to calendar';
    return a;
  }

  /* ---------- head: date panel + headline details ---------- */
  var d0 = day(E.date);
  var when = document.getElementById("evpWhen");
  when.appendChild(el("span", "ev-next", E.endDate && E.endDate !== E.date ? "Upcoming · " + (Math.round((day(E.endDate) - d0) / 86400000) + 1) + " days" : "Upcoming event"));
  var dt = el("time", "ev-date");
  dt.dateTime = E.date;
  dt.appendChild(el("b", null, String(d0.getDate())));
  dt.appendChild(document.createTextNode(MON_LONG[d0.getMonth()] + " " + d0.getFullYear()));
  dt.appendChild(el("small", null, WDAY[d0.getDay()] + (E.endDate && E.endDate !== E.date ? " – " + WDAY[day(E.endDate).getDay()] + " " + day(E.endDate).getDate() + " " + MON[day(E.endDate).getMonth()] : "")));
  when.appendChild(dt);
  when.appendChild(el("span", "ev-count", until(E)));

  var tags = document.getElementById("evpTags");
  [E.type, E.format, E.cpd].filter(Boolean).forEach(function (t) { tags.appendChild(el("span", null, t)); });
  if (!tags.children.length) tags.remove();
  document.getElementById("evpTitle").textContent = E.title;

  var info = document.getElementById("evpInfo");
  [["fa-regular fa-clock", E.time], ["fa-solid fa-location-dot", E.location]].forEach(function (r) {
    if (!r[1]) return;
    var li = el("li");
    li.appendChild(A.icon(r[0]));
    li.appendChild(el("span", null, r[1]));
    info.appendChild(li);
  });
  if (!info.children.length) info.remove();

  var hasBody = E.body && E.body.length && String(E.body.join ? E.body.join("") : E.body).replace(/<[^>]+>/g, "").trim();
  var lede = document.getElementById("evpLede");
  // with a write-up, the summary leads the page; without one, the summary is the write-up
  if (hasBody && E.summary) lede.textContent = E.summary; else lede.remove();

  var acts = document.getElementById("evpActions");
  var reg = registerBtn();
  if (reg) acts.appendChild(reg);
  acts.appendChild(calendarBtn());

  /* ---------- photo (optional) ---------- */
  var hero = document.getElementById("evpHero");
  if (E.image) {
    var f = el("span", "pub-cover nw-hero-frame evp-hero-frame");
    f.style.setProperty("--cover", 'url("' + new URL(E.image, document.baseURI).href + '")');
    var img = el("img");
    img.src = E.image;
    img.alt = "";
    f.appendChild(img);
    hero.appendChild(f);
  } else hero.remove();

  /* ---------- about, take-aways, speakers ---------- */
  var body = document.getElementById("evpBody");
  if (hasBody) A.fillBody(body, [].concat(E.body));
  else if (E.summary) body.appendChild(el("p", null, E.summary));
  else document.getElementById("evpAbout").remove();

  if (E.takeaways && E.takeaways.length) {
    var tl = document.getElementById("evpTakeList");
    E.takeaways.forEach(function (t) { tl.appendChild(el("li", null, t)); });
    document.getElementById("evpTake").hidden = false;
  }

  if (E.people && E.people.length) {
    var sl = document.getElementById("evpSpeakerList");
    if (E.people.length === 1) document.getElementById("evpSpeakersHead").textContent = "Speaker";
    E.people.forEach(function (n) { sl.appendChild(A.personChip(n, "ar-person evp-speaker")); });
    document.getElementById("evpSpeakers").hidden = false;
  }

  /* ---------- side panel ---------- */
  var facts = document.getElementById("evpFacts");
  [["Date", dateRange(E)], ["Time", E.time], ["Venue", E.location], ["Format", E.format], ["CPD", E.cpd]]
    .filter(function (r) { return r[1]; })
    .forEach(function (r) {
      var row = el("div");
      row.appendChild(el("dt", null, r[0]));
      row.appendChild(el("dd", null, r[1]));
      facts.appendChild(row);
    });
  var side = document.getElementById("evpSideActions");
  var reg2 = registerBtn("evp-wide");
  if (reg2) side.appendChild(reg2);
  side.appendChild(calendarBtn("evp-wide"));

  A.share(E.title);

  /* ---------- also coming up ---------- */
  moreEvents(E);
  function moreEvents(current) {
    var next = ALL.filter(function (e) { return e !== current && (e.endDate || e.date) >= todayISO; }).slice(0, 3);
    if (!next.length) return;
    var list = document.getElementById("evpMoreList");
    next.forEach(function (e) {
      var d = day(e.date);
      var li = el("li", "reveal");
      var a = el("a", "evp-next-card");
      a.href = eventUrl(e);
      var chip = el("span", "ev-chip");
      chip.appendChild(el("b", null, String(d.getDate())));
      chip.appendChild(document.createTextNode(MON[d.getMonth()]));
      a.appendChild(chip);
      var tx = el("span", "evp-next-text");
      tx.appendChild(el("small", null, until(e) + (e.type ? " · " + e.type : "")));
      tx.appendChild(el("span", "evp-next-title", e.title));
      var where = [e.time, e.location].filter(Boolean).join(" · ");
      if (where) tx.appendChild(el("em", null, where));
      a.appendChild(tx);
      a.appendChild(A.icon("fa-solid fa-arrow-right evp-next-go"));
      li.appendChild(a);
      list.appendChild(li);
      if (window.SkrineFX) window.SkrineFX.observeReveal(li); else li.classList.add("is-visible");
    });
    document.getElementById("evpMore").hidden = false;
  }
})();
