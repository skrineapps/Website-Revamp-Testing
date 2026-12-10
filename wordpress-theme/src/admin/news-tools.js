/* News story, Upcoming Event, Job and (2.15.0) People edit screens (inc/news-tools.php, inc/event-tools.php,
   inc/job-tools.php, inc/person-tools.php)
   - Preview on the site: the real page drawing the unsaved story or event, posted to
     news.html?n=skrine-preview or event.html?e=skrine-preview, at desktop or phone width
     (scaled to fit), refreshed as it changes.
   - News Tag box: typing a new tag clears the chosen one, choosing one clears the typed tag. */
(function ($) {
  "use strict";

  // news: SKRINE_NEWS_TOOLS; events and jobs: SKRINE_EVENT_TOOLS, SKRINE_JOB_TOOLS (with meta: their field names)
  // var CFG = window.SKRINE_NEWS_TOOLS || window.SKRINE_EVENT_TOOLS || window.SKRINE_JOB_TOOLS;
  // (2.15.0: and People, SKRINE_PERSON_TOOLS: the profile page, inc/person-tools.php)
  // var CFG = window.SKRINE_NEWS_TOOLS || window.SKRINE_EVENT_TOOLS || window.SKRINE_JOB_TOOLS || window.SKRINE_PERSON_TOOLS;
  // (2.18.0: and Deals, SKRINE_DEAL_TOOLS (inc/deal-tools.php), and Publications, SKRINE_PUB_TOOLS (inc/publication-tools.php))
  // var CFG = window.SKRINE_NEWS_TOOLS || window.SKRINE_EVENT_TOOLS || window.SKRINE_JOB_TOOLS || window.SKRINE_PERSON_TOOLS || window.SKRINE_DEAL_TOOLS || window.SKRINE_PUB_TOOLS;
  // (2.19.0: and Practice Areas, SKRINE_PRACTICE_TOOLS (inc/practice-tools.php))
  // var CFG = window.SKRINE_NEWS_TOOLS || window.SKRINE_EVENT_TOOLS || window.SKRINE_JOB_TOOLS || window.SKRINE_PERSON_TOOLS || window.SKRINE_DEAL_TOOLS || window.SKRINE_PUB_TOOLS || window.SKRINE_PRACTICE_TOOLS;
  // (2.23.0: and Sectors, SKRINE_SECTOR_TOOLS (inc/sector-tools.php))
  var CFG = window.SKRINE_NEWS_TOOLS || window.SKRINE_EVENT_TOOLS || window.SKRINE_JOB_TOOLS || window.SKRINE_PERSON_TOOLS || window.SKRINE_DEAL_TOOLS || window.SKRINE_PUB_TOOLS || window.SKRINE_PRACTICE_TOOLS || window.SKRINE_SECTOR_TOOLS;
  if (!CFG) return;

  /* ---------- the story on the edit screen ---------- */
  function editor() { return window.tinymce && window.tinymce.get("content"); }
  function getContent() { var ed = editor(); return ed && !ed.isHidden() ? ed.getContent() : $("#content").val(); }
  function pad(n) { return (n < 10 ? "0" : "") + n; }
  function getDate() {
    var y = +$("#aa").val(), m = +$("#mm").val(), d = +$("#jj").val();
    if (!y || !m || !d) { var t = new Date(); return t.getFullYear() + "-" + pad(t.getMonth() + 1) + "-" + pad(t.getDate()); }
    return y + "-" + pad(m) + "-" + pad(d);
  }
  function getTag() {
    var typed = $.trim($("#skrine-news-tag-new").val() || "");
    if (typed) return typed;
    var r = $('.skrine-tag-list input[type="radio"]:checked');
    return r.length ? $.trim(r.parent().text()) : "";
  }
  // the Topic ticked (Publications), as in admin/alert-tools.js
  function getTopic() {
    var c = $("#skrine_topicchecklist input:checked").first();
    return c.length ? $.trim(c.parent().text()) : "";
  }
  function fields() {
    var thumb = parseInt($("#_thumbnail_id").val(), 10);
    if (CFG.meta) {
      // an event: title, write-up, summary, photo and each of its fields
      var ev = {
        sk_title: $("#title").val() || "",
        sk_content: getContent() || "",
        sk_excerpt: $("#excerpt").val() || "",
        sk_thumb: thumb > 0 ? String(thumb) : "",
        // (2.18.0: the Publish date, the Topic ticked and, on Publications, Card or Pop-up)
        sk_date: getDate(),
        sk_topic: getTopic(),
        sk_view: $(".skrine-pv-view button[aria-pressed=\"true\"]").data("view") || ""
      };
      CFG.meta.forEach(function (k) {
        var f = $("#skrine_f_" + k);
        ev["sk_meta[" + k + "]"] = f.is(":checkbox") ? (f.prop("checked") ? "1" : "") : f.val() || "";
      });
      return ev;
    }
    return {
      sk_title: $("#title").val() || "",
      sk_content: getContent() || "",
      sk_date: getDate(),
      sk_tag: getTag(),
      sk_people: $("#skrine_f_people").val() || "",
      sk_thumb: thumb > 0 ? String(thumb) : "",
      sk_gallery: $("#skrine_f_gallery").val() || "",
      sk_focus: $("#skrine_f_image_focus").val() || ""
    };
  }

  // post the fields to the story page, shown in the frame
  function postPreview(data) {
    var form = document.createElement("form");
    form.method = "post";
    // form.action = CFG.previewUrl;
    // (2.19.0: a screen can choose the page each time, e.g. a practice area's disputes page)
    form.action = (CFG.actionFor && typeof window[CFG.actionFor] === "function" && window[CFG.actionFor]()) || CFG.previewUrl;
    form.target = "skrine-pv-iframe";
    form.hidden = true;
    var all = $.extend({ skrine_preview: CFG.postId, _skn: CFG.nonce }, data);
    Object.keys(all).forEach(function (k) {
      var i = document.createElement("textarea");
      i.name = k;
      i.value = all[k];
      form.appendChild(i);
    });
    document.body.appendChild(form);
    form.submit();
    form.remove();
  }

  /* ---------- device size: the page is drawn at full width and scaled to fit ---------- */
  var WIDTHS = { desktop: 1280, phone: 390 };
  var box = $("#" + (CFG.box || "skrine_news_preview"));
  var pvFrame = $("#skrine-pv-frame");
  var stateEl = $("#skrine-pv-state");
  function fit() {
    var iframe = pvFrame.find("iframe");
    var w = WIDTHS[pvFrame.attr("data-device") || "desktop"];
    var scale = Math.min(1, pvFrame.innerWidth() / w);
    iframe.css({ width: w + "px", height: Math.round(pvFrame.innerHeight() / scale) + "px", transform: "scale(" + scale + ")" });
  }
  $(window).on("resize", fit);

  var timer = null;
  function refresh() {
    clearTimeout(timer);
    if (!box.length || box.hasClass("closed")) return;
    stateEl.text("Updating…");
    postPreview(fields());
  }
  function schedule() { clearTimeout(timer); timer = setTimeout(refresh, 900); }
  $("#skrine-pv-iframe").on("load", function () { stateEl.text(""); });

  // (2.18.0) Publications: Card or Pop-up, drawn again
  box.on("click", ".skrine-pv-view button", function () {
    box.find(".skrine-pv-view button").attr("aria-pressed", "false");
    $(this).attr("aria-pressed", "true");
    refresh();
  });
  // box.on("click", ".skrine-pv-seg button", function () {
  //   box.find(".skrine-pv-seg button").attr("aria-pressed", "false");
  box.on("click", ".skrine-pv-seg:not(.skrine-pv-view) button", function () {
    box.find(".skrine-pv-seg:not(.skrine-pv-view) button").attr("aria-pressed", "false");
    $(this).attr("aria-pressed", "true");
    pvFrame.attr("data-device", $(this).data("device"));
    fit();
  });
  $("#skrine-pv-refresh").on("click", refresh);
  $("#skrine-pv-open").attr("href", CFG.openUrl).on("click", function (e) {
    // WordPress's own Preview saves the draft first, then opens the story page
    var wp = $("#post-preview");
    if (wp.length) { e.preventDefault(); wp.trigger("click"); }
  });
  box.on("click", ".handlediv, .hndle", function () { setTimeout(function () { fit(); refresh(); }, 50); });

  /* ---------- Tag box: one tag ---------- */
  $(document).on("input", "#skrine-news-tag-new", function () {
    if ($.trim(this.value)) $('.skrine-tag-list input[type="radio"]').prop("checked", false);
  });
  $(document).on("change", '.skrine-tag-list input[type="radio"]', function () { $("#skrine-news-tag-new").val(""); });

  /* ---------- anything that changes the story refreshes the preview ---------- */
  // $(document).on("input change", "#title, #excerpt, #content, #skrine_fields :input, #skrine_news_catdiv :input, #aa, #mm, #jj", schedule);
  // (2.18.0: and the Topic box, Publications)
  $(document).on("input change", "#title, #excerpt, #content, #skrine_fields :input, #skrine_news_catdiv :input, #skrine_topicchecklist :input, #aa, #mm, #jj", schedule);
  // hidden fields set by scripts (people picker, gallery, photo position) and the Featured image box
  // ["skrine_f_people", "skrine_f_gallery", "skrine_f_image_focus", "skrine_f_date", "skrine_f_end_date"].forEach(
  // (2.18.0: + Deals lawyers and practice areas, Publications contributors and PDF, the event Time)
  ["skrine_f_people", "skrine_f_gallery", "skrine_f_image_focus", "skrine_f_date", "skrine_f_end_date", "skrine_f_team", "skrine_f_practice", "skrine_f_authors", "skrine_f_pdf", "skrine_f_time"].forEach(function (id) {
    var n = document.getElementById(id);
    if (!n) return;
    var last = n.value;
    setInterval(function () { if (n.value !== last) { last = n.value; schedule(); } }, 600);
  });
  var thumbBox = document.getElementById("postimagediv");
  if (thumbBox && window.MutationObserver) new MutationObserver(schedule).observe(thumbBox, { childList: true, subtree: true });
  function watchEditor(ed) {
    if (!ed || ed.id !== "content" || ed._skrineWatched) return;
    ed._skrineWatched = true;
    ed.on("input change keyup undo redo SetContent", schedule);
  }
  $(document).on("tinymce-editor-init", function (e, ed) { watchEditor(ed); });
  watchEditor(editor());

  $(function () { fit(); refresh(); });
})(jQuery);
