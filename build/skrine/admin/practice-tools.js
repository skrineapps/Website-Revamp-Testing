/* Practice Areas edit screen (2.19.0, inc/practice-tools.php)
   - Tabs over the fields: "Practice page" and, while "Disputes side" is ticked (an advisory practice), "Disputes page".
   - "Show advanced settings": the fields needed rarely (page address, profile-heading words, "note when empty"
     lines, how Insights are picked) are hidden until it is ticked. Hidden fields keep their values and are saved
     as they are.
   - Type: the explanation under the dropdown follows the choice.
   - The preview shows the practice page, its disputes page, or (a dispute topic) its own page: skrinePracticePreviewUrl(),
     read by admin/news-tools.js. */
(function ($) {
  "use strict";
  var CFG = window.SKRINE_PRACTICE_SCREEN || { kindHelp: {}, urls: {} };
  var ADVANCED = ["intro_note", "contacts_note", "matter_match", "insight_labels", "insight_topics", "d_slug"];

  var table = $("#skrine_fields table.skrine-fields");
  if (!table.length) return;
  var kind = $("#skrine_f_kind"), has = $("#skrine_f_has_disputes");

  function keyOf(tr) {
    var n = $(tr).find('[name^="skrine_f["]').first().attr("name") || "";
    var m = /^skrine_f\[([^\]]+)\]/.exec(n);
    return m ? m[1] : "";
  }
  var rows = table.find("> tbody > tr, > tr");
  rows.each(function () {
    var k = keyOf(this);
    var d = this.hasAttribute("data-sk-disputes");
    $(this).addClass(d ? "skpa-in-d" : "skpa-in-p");
    if (k && (ADVANCED.indexOf(k) > -1 || ADVANCED.indexOf(k.replace(/^d_/, "")) > -1)) $(this).addClass("skpa-adv");
  });

  /* ---------- the tabs ---------- */
  var bar = $('<div class="skpa-bar"></div>');
  var tabs = $('<div class="skpa-tabs" role="tablist" aria-label="Page"></div>').appendTo(bar);
  var tP = $('<button type="button" role="tab" class="skpa-tab" aria-selected="true">Practice page</button>').appendTo(tabs);
  var tD = $('<button type="button" role="tab" class="skpa-tab" aria-selected="false">Disputes page</button>').appendTo(tabs);
  var adv = $('<label class="skpa-adv-toggle"><input type="checkbox"> Show advanced settings</label>').appendTo(bar);
  table.before(bar);
  var tab = "p";

  function hasSide() { return (kind.val() || "practice") === "practice" && has.is(":checked"); }
  function sync() {
    if (tab === "d" && !hasSide()) tab = "p";
    tD.toggle(hasSide());
    tabs.toggleClass("has-one", !hasSide());
    tP.attr("aria-selected", String(tab === "p")).toggleClass("is-on", tab === "p");
    tD.attr("aria-selected", String(tab === "d")).toggleClass("is-on", tab === "d");
    table.toggleClass("skpa-show-d", tab === "d").toggleClass("skpa-show-p", tab === "p");
    table.toggleClass("skpa-show-adv", adv.find("input").is(":checked"));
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
  kind.on("change", sync);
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

  /* ---------- Type: what the choice means ---------- */
  var help = $('<p class="description skpa-kind-help"></p>').insertAfter(kind);
  function kindHelp() { help.text(CFG.kindHelp[kind.val() || "practice"] || ""); }
  kind.on("change", kindHelp);
  kindHelp();

  /* ---------- the preview's page ---------- */
  window.skrinePracticePreviewUrl = function () {
    var k = kind.val() || "practice";
    if (k === "dispute-area") return CFG.urls.topic;
    var v = $('.skpa-pv-page button[aria-pressed="true"]').data("view");
    return v === "disputes" && hasSide() ? CFG.urls.disputes : CFG.urls.practice;
  };

  sync();
})(jQuery);
