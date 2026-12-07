/* "Before you publish" and the length guides (inc/publish-checks.php, 2.16.0)
   - The box lists what would make the item not show, or look wrong, on the site; it updates as you type.
     "error": Publish / Update stops until it is fixed. "warn": Publish / Update asks once ("Publish anyway").
     Save Draft is never stopped.
   - Under the title (and summary) a character count says where the design would cut the text short.
   Each rule follows how the site uses the field (inc/data.php and the design's scripts). */
(function ($) {
  "use strict";

  var CFG = window.SKRINE_CHECKS;
  if (!CFG) return;
  var TYPE = CFG.type;

  /* ---------- what is on the screen ---------- */
  function one(s) { return String(s == null ? "" : s).replace(/\s+/g, " ").trim(); }
  function title() { return one($("#title").val()); }
  function editor() { return window.tinymce && window.tinymce.get("content"); }
  function content() { var ed = editor(); return ed && !ed.isHidden() ? ed.getContent() : ($("#content").val() || ""); }
  function plain(html) { return one(String(html || "").replace(/<[^>]*>/g, " ").replace(/&nbsp;/g, " ")); }
  function excerpt() { return one($("#excerpt").val()); }
  function hasPhoto() { return parseInt($("#_thumbnail_id").val(), 10) > 0; }
  function field(k) {
    var f = $("#skrine_f_" + k);
    if (!f.length) return "";
    return f.is(":checkbox") ? (f.prop("checked") ? "1" : "") : one(f.val());
  }
  function ticked(tax) { return $("#" + tax + "checklist input:checked, #" + tax + "-all input:checked").length > 0; }
  function newsTag() { return one($("#skrine-news-tag-new").val()) || $('.skrine-tag-list input[type="radio"]:checked').length > 0; }
  function pad(n) { return (n < 10 ? "0" : "") + n; }
  // the Publish box's date, as "YYYY-MM-DD HH:MM" (site time), or "" when not shown
  function pubDate() {
    var y = $("#aa").val(), m = $("#mm").val(), d = $("#jj").val(), h = $("#hh").val(), mn = $("#mn").val();
    if (!y || !m || !d) return "";
    return y + "-" + pad(+m) + "-" + pad(+d) + " " + pad(+h || 0) + ":" + pad(+mn || 0);
  }
  function fmt(iso) {
    var M = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"], p = iso.slice(0, 10).split("-");
    return +p[2] + " " + M[+p[1] - 1] + " " + p[0];
  }

  /* ---------- the rules ---------- */
  // each: [ "error" | "warn", message, the field to show (a selector) ]
  function checks() {
    var out = [];
    function err(t, at) { out.push(["error", t, at]); }
    function warn(t, at) { out.push(["warn", t, at]); }

    if (!title()) err(TYPE === "skrine_person" ? "Add the person's name (the title box)." : "Add a title.", "#title");

    // a date in the future: WordPress keeps the item hidden until then ("Schedule")
    var pd = pubDate();
    if (pd && pd > CFG.now && $("#original_post_status").val() !== "publish") {
      warn("The “Publish” date is in the future (" + fmt(pd) + "): it stays hidden until then. To show it now, set the date to today or earlier.", "#timestampdiv");
    }

    // title lengths (see the guides)
    var L = CFG.lengths || {};
    if (L.title && title().length > L.title.max) warn("The title is long (" + title().length + " characters): it will be cut short on " + L.title.where + " (it fits up to " + L.title.max + ").", "#title");

    if (TYPE === "skrine_event") {
      var date = field("date"), end = field("end_date");
      if (!date) err("Add the event's Date (under Event details): without it the event isn't listed anywhere.", "#skrine_f_date");
      if (date && end && end < date) err("The End date is before the Date.", "#skrine_f_end_date");
      if (date && (end || date) < CFG.today) warn("This event is over (" + fmt(end || date) + "), so it won't show on the site.", "#skrine_f_date");
      if (!excerpt()) warn("Add a short summary (Excerpt): it shows under the title on News & Events and the home page.", "#excerpt");
      var time = field("time");
      if (time && !/(\d{1,2})(?:[:.](\d{2}))?\s*([ap])\.?m/i.test(time)) warn("Write the Time like “9:00 am – 12:30 pm”, so “Add to calendar” gets the hours (now it adds an all-day event).", "#skrine_f_time");
      var reg = field("register");
      if (reg && (/\s/.test(reg) || !/^(https?:\/\/|\/|#|mailto:)|\.html?(\?|#|$)/i.test(reg))) warn("The Registration link doesn't look like a link: use a full address (https://…) or a page of this site (e.g. contact.html).", "#skrine_f_register");
    }

    if (TYPE === "skrine_news") {
      if (!hasPhoto()) warn("Add a Featured image: without one, the story's card on News & Events is an empty grey box.", "#postimagediv");
      if (!newsTag()) warn("Choose a Tag: without one the story isn't under any filter on News & Events.", "#skrine_news_catdiv");
      if (!plain(content())) warn("There is no write-up: the story is listed, but has no page of its own.", "#postdivrich");
    }

    if (TYPE === "skrine_alert") {
      var body = content();
      if (!plain(body)) warn("There is no alert text (or use Import from Word): the alert is listed, but has no page of its own.", "#postdivrich");
      if (!ticked("skrine_topic")) warn("Tick a Topic: it is the Alerts filter, and gives the alert a photo when it has none of its own.", "#skrine_topicdiv");
      if (!field("areas")) warn("Choose the Practice area(s): without one, the alert isn't listed on any practice area page.", "#skrine_f_areas");
      if (!field("authors")) warn("No Authors are chosen.", "#skrine_f_authors");
      // footnotes: each number in the text needs its note (and the other way round)
      var refs = {}, re = /#note-(\d+)/g, m, most = 0;
      while ((m = re.exec(body))) { refs[m[1]] = 1; most = Math.max(most, +m[1]); }
      var notes = String($("#skrine_f_notes").val() || "").split(/\r?\n/).filter(function (s) { return one(s); }).length;
      if (most > notes) warn("The text points to footnote " + most + ", but Footnotes has " + (notes || "no") + " note" + (notes === 1 ? "" : "s") + ".", "#skrine_f_notes");
      else if (notes && !most) warn("Footnotes has " + notes + " note" + (notes === 1 ? "" : "s") + ", but the text doesn't point to any.", "#skrine_f_notes");
      // (2.20.0) a long alert with no "On this page" list (it needs 2 section headings)
      var words = plain(body).split(" ").filter(Boolean).length;
      var heads = (body.match(/<h[12]\b[^>]*>[\s\S]*?<\/h[12]>/gi) || []).filter(function (h) { return plain(h); }).length;
      if (words >= 600 && heads < 2) warn("This alert is long (" + words + " words) but has " + (heads ? "only 1 section heading" : "no section headings") + ", so “On this page” won't show. Add section headings where the topic changes (Section heading button).", "#skrine_alert_outline");
    }

    if (TYPE === "skrine_publication") {
      if (!hasPhoto()) warn("Add the cover (Featured image): without one the Publications page shows a broken picture.", "#postimagediv");
      if (!ticked("skrine_topic")) warn("Tick a Topic: it is the Publications filter.", "#skrine_topicdiv");
      var full = field("has_full"), pdf = field("pdf");
      if (full && !pdf) err("“Full publication” is ticked, but there is no PDF or link: choose one, or untick it.", "#skrine_f_pdf");
      if (!full && pdf) warn("There is a PDF or link, but “Full publication” isn't ticked, so “Read the full publication” won't show.", "#skrine_f_has_full");
    }

    if (TYPE === "skrine_person") {
      var role = field("group");
      if (role === "partners" || role === "consultants") {
        if (!hasPhoto()) warn("Add a photo (Featured image): without one the profile shows initials.", "#postimagediv");
        if (!field("email")) warn("Add the Email: the profile's email button needs it.", "#skrine_f_email");
        if (!field("key_areas")) warn("Choose the Key practice areas: they show at the top of the profile.", "#skrine_f_key_areas");
        if (!plain(content())) warn("There is no overview (the main text box): the profile's Overview is empty.", "#postdivrich");
      } else if (!field("areas") && !field("key_areas")) {
        warn("Choose the Practice areas: without them the person isn't found by the People page's Practice Area filter.", "#skrine_f_areas");
      }
    }

    if (TYPE === "skrine_deal") {
      if (!hasPhoto()) warn("Add the background photo (Featured image) for the card.", "#postimagediv");
      if (!field("figure")) warn("Add the Figure (the big number on the card).", "#skrine_f_figure");
      if (!excerpt()) warn("Add the summary (Excerpt) shown under the headline.", "#postexcerpt");
    }

    if (TYPE === "skrine_life" && !hasPhoto()) warn("Add a Featured image: it is the story's card picture.", "#postimagediv");

    if (TYPE === "skrine_job" && !field("sections")) warn("Add the Role details (the job's parts and points).", "#skrine_f_sections");

    // (2.19.0) Practice Areas
    if (TYPE === "skrine_practice") {
      var kind = field("kind") || "practice";
      if (kind === "hub") {
        var rowsList = [];
        try { rowsList = JSON.parse($("#skrine_f_dr_list").val() || "[]"); } catch (e) { rowsList = []; }
        if (!rowsList.length) warn("The Areas of Dispute list is empty: the Dispute Resolution page would list nothing.", "#skrine_f_dr_list");
      } else {
        if (!field("intro")) warn("Add the Overview: the text at the top of the page.", "#skrine_f_intro");
        if (!field("contacts")) warn("Choose the Key Contacts: the people shown on the page.", "#skrine_f_contacts");
        if (!field("groups")) warn("Our Work is empty: add the kinds of work the team does.", "#skrine_f_groups");
        if (kind === "practice" && field("has_disputes") && !field("d_intro") && !field("d_groups")) {
          warn("“Disputes side” is ticked, but the disputes page has no Overview or Our Work (Disputes page tab).", "#skrine_f_d_intro");
        }
      }
    }

    // what must be fixed first
    return out.filter(function (c) { return c[0] === "error"; }).concat(out.filter(function (c) { return c[0] !== "error"; }));
  }

  /* ---------- the box ---------- */
  var list = $("#skrine_checks .skc-list");
  var last = [];
  function show(at) {
    var t = $(at).first();
    if (!t.length) return;
    // a folded box opens first
    var box = t.closest(".postbox");
    if (box.hasClass("closed")) box.removeClass("closed");
    // (2.19.0: a field on another tab, e.g. Practice Areas' Disputes page, is brought into view first)
    $(document).trigger("skrine-show-field", [t]);
    // a field kept hidden behind a picker: its row
    if (!t.is(":visible")) t = t.closest("tr").length ? t.closest("tr") : box;
    $("html, body").animate({ scrollTop: Math.max(0, t.offset().top - 120) }, 200);
    var f = t.is(":input") ? t : t.find(":input:visible").first();
    t.addClass("skc-flash");
    setTimeout(function () { t.removeClass("skc-flash"); }, 1600);
    if (f.length) setTimeout(function () { f.trigger("focus"); }, 220);
  }
  var drawn = null;
  function render() {
    last = checks();
    var key = JSON.stringify(last);
    if (key === drawn) return;   // unchanged: leave the box as it is
    drawn = key;
    list.empty();
    if (!last.length) { list.append($('<p class="skc-ok"></p>').text("✓ Ready: nothing missing.")); return; }
    var ul = $('<ul class="skc-items"></ul>').appendTo(list);
    last.forEach(function (c) {
      var li = $('<li></li>').addClass("skc-" + c[0]).appendTo(ul);
      li.append($('<span class="skc-icon" aria-hidden="true"></span>').text(c[0] === "error" ? "✖" : "!"));
      li.append($("<span></span>").text(c[1] + " "));
      if (c[2] && $(c[2]).length) $('<button type="button" class="button-link"></button>').text("Show").on("click", function () { show(c[2]); }).appendTo(li);
    });
    list.append($('<p class="skc-key"></p>').text(last.some(function (c) { return c[0] === "error"; })
      ? "✖ must be fixed before publishing; ! is worth checking."
      : "Worth checking before publishing (you can still publish)."));
  }
  var timer = null;
  function schedule() { clearTimeout(timer); timer = setTimeout(function () { render(); lengths(); }, 300); }

  /* ---------- Publish / Update ---------- */
  var asked = false;
  function notice(items, canGo) {
    $("#skc-notice").remove();
    var n = $('<div id="skc-notice" class="notice notice-' + (canGo ? "warning" : "error") + '"></div>');
    n.append($("<p></p>").append($("<strong></strong>").text(canGo ? "Before publishing, please check:" : "Not published yet. Please fix:")));
    var ul = $("<ul></ul>").appendTo(n);
    items.forEach(function (c) {
      var li = $("<li></li>").text((c[0] === "error" ? "✖ " : "! ") + c[1] + " ").appendTo(ul);
      if (c[2] && $(c[2]).length) $('<button type="button" class="button-link"></button>').text("Show").on("click", function () { show(c[2]); }).appendTo(li);
    });
    var p = $("<p></p>").appendTo(n);
    if (canGo) {
      $('<button type="button" class="button button-primary"></button>').text("Publish anyway").on("click", function () {
        asked = true; n.remove(); document.getElementById("publish").click();
      }).appendTo(p);
      p.append(" ");
    }
    $('<button type="button" class="button"></button>').text(canGo ? "Go back and fix" : "OK").on("click", function () { n.remove(); }).appendTo(p);
    var at = $(".wp-header-end").first();
    if (at.length) n.insertAfter(at); else n.prependTo("#post-body-content");
    $("html, body").animate({ scrollTop: 0 }, 200);
  }
  // (capture: before WordPress's own handlers start saving)
  document.addEventListener("click", function (e) {
    var b = e.target && e.target.closest && e.target.closest("#publish");
    if (!b) return;
    render();
    var errors = last.filter(function (c) { return c[0] === "error"; });
    if (errors.length) { e.preventDefault(); e.stopImmediatePropagation(); notice(last, false); return; }
    if (last.length && !asked) { e.preventDefault(); e.stopImmediatePropagation(); notice(last, true); return; }
    asked = false;
    $("#skc-notice").remove();
  }, true);

  /* ---------- the length guides ---------- */
  function guide(input, rule, id) {
    if (!input.length || !rule) return;
    var g = $("#" + id);
    if (!g.length) g = $('<p class="skc-len" aria-live="polite"></p>').attr("id", id).insertAfter(input.closest("#titlewrap").length ? input.closest("#titlewrap") : input);
    var n = one(input.val()).length;
    g.removeClass("is-ok is-warn is-over");
    if (!n) { g.text(""); return; }
    if (rule.info) { g.addClass("is-ok").text(n + " characters. " + rule.where); return; }
    if (n <= rule.ok) g.addClass("is-ok").text(n + " characters: fits in full on " + rule.where + ".");
    else if (n <= rule.max) g.addClass("is-warn").text(n + " characters: fits on a laptop, but is cut short on a phone on " + rule.where + " (fits up to " + rule.ok + "). Shorter reads better.");
    else g.addClass("is-over").text(n + " characters: cut short on " + rule.where + (rule.ok < rule.max ? " on every screen" : "") + " (fits up to " + rule.max + "). Try to shorten it.");
  }
  function lengths() {
    var L = CFG.lengths || {};
    guide($("#title"), L.title, "skc-len-title");
    guide($("#excerpt"), L.excerpt, "skc-len-excerpt");
  }

  /* ---------- keep it up to date ---------- */
  $(document).on("input change", "#post :input", schedule);
  // set by scripts, not typing: the photo, the text editor
  var thumbBox = document.getElementById("postimagediv");
  if (thumbBox && window.MutationObserver) new MutationObserver(schedule).observe(thumbBox, { childList: true, subtree: true });
  function watch(ed) {
    if (!ed || ed.id !== "content" || ed._skcWatched) return;
    ed._skcWatched = true;
    ed.on("input change keyup undo redo SetContent", schedule);
  }
  $(document).on("tinymce-editor-init", function (e, ed) { watch(ed); });
  // fields filled by other scripts (people pickers, practice areas, Import from Word): look again now and then
  setInterval(function () { if (!document.hidden) { render(); } }, 2500);
  $(function () { watch(editor()); render(); lengths(); });
})(jQuery);
