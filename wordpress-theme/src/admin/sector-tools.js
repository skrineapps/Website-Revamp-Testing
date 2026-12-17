/* Sectors edit screen (2.23.0, inc/sector-tools.php), as Practice Areas (admin/practice-tools.js)
   - Tabs over the fields: "Sector page" and, while "Disputes side" is ticked, "Disputes".
   - The Disputes tab starts with a note: what shows in the Disputes box on the sector page (Our Work, Key Contacts)
     and what only on the separate disputes page; whether that page exists (it needs an Overview or Our Work) and
     whether Dispute Resolution → Areas of Dispute lists it (otherwise nothing links to it).
   - "Show advanced settings": fields needed rarely are hidden until it is ticked (they keep their values).
   - The preview shows the sector page or its disputes page: skrineSectorPreviewUrl(), read by admin/news-tools.js.
   - Related Practice Areas (tick lists) are copied into hidden boxes the preview reads (not saved from there). */
(function ($) {
  "use strict";
  var CFG = window.SKRINE_SECTOR_SCREEN || { urls: {} };
  var ADVANCED = ["d_slug", "d_img", "d_intro_note", "d_contacts_note", "d_matter_match", "d_insight_labels", "d_insight_topics"];

  var table = $("#skrine_fields table.skrine-fields");
  if (!table.length) return;
  var has = $("#skrine_f_has_disputes");

  function keyOf(tr) {
    var n = $(tr).find('[name^="skrine_f["]').first().attr("name") || "";
    var m = /^skrine_f\[([^\]]+)\]/.exec(n);
    return m ? m[1] : "";
  }
  var rows = table.find("> tbody > tr, > tr");
  rows.each(function () {
    var k = keyOf(this);
    $(this).addClass(this.hasAttribute("data-sk-disputes") ? "skpa-in-d" : "skpa-in-p");
    if (k && ADVANCED.indexOf(k) > -1) $(this).addClass("skpa-adv");
  });

  /* ---------- the tabs ---------- */
  var bar = $('<div class="skpa-bar"></div>');
  var tabs = $('<div class="skpa-tabs" role="tablist" aria-label="Page"></div>').appendTo(bar);
  var tP = $('<button type="button" role="tab" class="skpa-tab" aria-selected="true">Sector page</button>').appendTo(tabs);
  var tD = $('<button type="button" role="tab" class="skpa-tab" aria-selected="false">Disputes</button>').appendTo(tabs);
  var adv = $('<label class="skpa-adv-toggle"><input type="checkbox"> Show advanced settings</label>').appendTo(bar);
  table.before(bar);
  var tab = "p";

  function hasSide() { return has.is(":checked"); }
  // the separate disputes page exists once its Overview or Our Work has something in it (inc/sectors.php)
  function hasPage() { return $.trim($("#skrine_f_d_intro").val() || "") !== "" || $.trim($("#skrine_f_d_groups").val() || "") !== ""; }

  /* ---------- the note at the top of the Disputes tab ---------- */
  var first = rows.filter("[data-sk-disputes]").first();
  var noteRow = $('<tr class="skpa-in-d sksc-note-row"><td colspan="2"><div class="sksc-note"></div></td></tr>');
  if (first.length) noteRow.insertBefore(first);
  var note = noteRow.find(".sksc-note");
  function drawNote() {
    note.empty();
    note.append($("<p><strong>Where these show</strong></p>"));
    var ul = $("<ul></ul>").appendTo(note);
    ul.append($("<li></li>").html("<strong>Our Work</strong> and <strong>Key Contacts</strong>: in the red <em>Disputes</em> box on the sector page."));
    // ul.append($("<li></li>").html("<strong>Everything else</strong> (title, Accolades, Overview, Recognition, Selected Matters, Insights): only on the <em>separate disputes page</em>."));
    // (2.32.0: Recognition and Selected Matters also join the sector page's own sections)
    // ul.append($("<li></li>").html("<strong>Recognition</strong> and <strong>Selected Matters</strong>: on the separate disputes page, and also in the sector page's Recognition and Selected Matters sections (matters as red cards)."));
    // ul.append($("<li></li>").html("<strong>Everything else</strong> (title, Accolades, Overview, Insights): only on the <em>separate disputes page</em>."));
    // (2.34.0: Recognition and Selected Matters no longer join the sector page)
    ul.append($("<li></li>").html("<strong>Everything else</strong> (title, Accolades, Overview, Recognition, Selected Matters, Insights): only on the <em>separate disputes page</em>."));
    var st = $('<p class="sksc-note-status"></p>').appendTo(note);
    if (!hasPage()) {
      st.addClass("is-off").text("There is no separate disputes page: it is made once Overview or Our Work below has something in it. Until then only Key Contacts are used (in the Disputes box).");
    } else if (CFG.listed) {
      st.addClass("is-on").text("The separate disputes page is listed under Dispute Resolution → Areas of Dispute, so visitors can reach it. ");
      if (CFG.urls.disputes) st.append($('<a target="_blank" rel="noopener">View the page as published</a>').attr("href", CFG.urls.disputes));
    } else {
      st.addClass("is-warn").text("Nothing links to the separate disputes page yet. To let visitors reach it, open Practice Areas → Dispute Resolution and add a row to Areas of Dispute that opens “Sector disputes side: …”. ");
      if (CFG.drEdit) st.append($('<a target="_blank" rel="noopener">Open Practice Areas</a>').attr("href", CFG.drEdit));
    }
  }
  $(document).on("input change", "#skrine_f_d_intro, #skrine_f_d_groups", drawNote);

  function sync() {
    if (tab === "d" && !hasSide()) tab = "p";
    tD.toggle(hasSide());
    tabs.toggleClass("has-one", !hasSide());
    tP.attr("aria-selected", String(tab === "p")).toggleClass("is-on", tab === "p");
    tD.attr("aria-selected", String(tab === "d")).toggleClass("is-on", tab === "d");
    table.toggleClass("skpa-show-d", tab === "d").toggleClass("skpa-show-p", tab === "p");
    table.toggleClass("skpa-show-adv", adv.find("input").is(":checked"));
    noteRow.prop("hidden", !hasSide());
    // the preview: which page
    var seg = $(".skpa-pv-page");
    seg.toggle(hasSide());
    if (!hasSide()) seg.find("button").attr("aria-pressed", function () { return String($(this).data("view") === "practice"); });
  }
  function pick(which, quiet) {
    tab = which;
    sync();
    // the preview follows the tab
    var b = $('.skpa-pv-page button[data-view="' + (which === "d" ? "disputes" : "practice") + '"]');
    if (b.length && b.attr("aria-pressed") !== "true" && hasSide()) {
      b.siblings().attr("aria-pressed", "false");
      b.attr("aria-pressed", "true").trigger("click");
    }
    if (!quiet) $("html, body").animate({ scrollTop: bar.offset().top - 60 }, 150);
  }
  tP.on("click", function () { pick("p"); });
  tD.on("click", function () { pick("d"); });
  adv.find("input").on("change", sync);
  has.on("change", function () {
    sync();
    if (has.is(":checked")) tD.addClass("is-new");
  });

  // "Before you publish" → Show: a field on the other tab, or in Advanced settings, is brought into view
  $(document).on("skrine-show-field", function (e, el) {
    var tr = $(el).closest("tr");
    if (tr.hasClass("skpa-in-d") && tab !== "d" && hasSide()) pick("d", true);
    else if (tr.hasClass("skpa-in-p") && tab !== "p") pick("p", true);
    if (tr.hasClass("skpa-adv") && !adv.find("input").is(":checked")) adv.find("input").prop("checked", true).trigger("change");
  });

  /* ---------- Related Practice Areas, for the preview ---------- */
  ["related_add", "related_hide"].forEach(function (k) {
    var boxes = $('input[name="skrine_f[' + k + '][]"]');
    if (!boxes.length || document.getElementById("skrine_f_" + k)) return;
    // no name: read by the preview only, never saved from here
    var proxy = $('<input type="hidden">').attr("id", "skrine_f_" + k).insertAfter(boxes.last().closest(".skrine-choices"));
    function copy() { proxy.val(boxes.filter(":checked").map(function () { return this.value; }).get().join("\n")); }
    boxes.on("change", copy);
    copy();
  });

  /* ---------- the preview's page ---------- */
  var pvNote = $(".sksc-pv-note");
  window.skrineSectorPreviewUrl = function () {
    var v = $('.skpa-pv-page button[aria-pressed="true"]').data("view");
    var wantD = v === "disputes" && hasSide();
    pvNote.prop("hidden", !(wantD && !hasPage()))
      .text("There is no separate disputes page yet (it needs an Overview or Our Work on the Disputes tab), so the sector page is shown.");
    return wantD && hasPage() && CFG.urls.disputes ? CFG.urls.disputes : CFG.urls.sector;
  };

  drawNote();
  sync();
})(jQuery);
