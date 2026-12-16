/* Alerts: sections for "On this page", and the tidy-up when saving (2.20.0, inc/alert-tools.php)
   - The alert page lists the alert's section headings (<h2>) under "On this page" when there are 2 or more
     (new design/js/alert-page.js). The Paragraph menu calls them "Section heading", and the toolbar has a
     "Section heading" button (admin/alert-footnotes-mce.js).
   - The "On this page" box (right-hand column) lists the sections as the site will, updated as you type: click one
     to go to it. It says when the list won't show (fewer than 2), and points out lines that look like headings
     (a bold line on its own, an old "Heading 1"), with a button to make them section headings.
   - Save Draft / Publish / Update tidy the text first (and the preview shows it tidied):
     "Heading 1" becomes a section heading (the page title is the only Heading 1), empty headings go, and the
     footnotes are numbered 1, 2, 3… in the order they appear in the text (admin/alert-footnotes.js).
     The format stays the one Import from Word writes, so the import works as before. */
(function ($) {
  "use strict";

  function editor() { return window.tinymce && window.tinymce.get("content"); }
  // (only once it has loaded: until then the text is in the HTML box)
  function visualEditor() { var ed = editor(); return ed && ed.initialized && !ed.isHidden() ? ed : null; }
  function currentHtml() { var ed = visualEditor(); return ed ? ed.getContent() : ($("#content").val() || ""); }
  function one(s) { return String(s == null ? "" : s).replace(/ /g, " ").replace(/\s+/g, " ").trim(); }

  /* ---------- the tidy-up ---------- */
  // "Heading 1" → section heading; empty headings removed
  function tidyHeadings(html) {
    return String(html || "")
      .replace(/<h1(\s[^>]*)?>/gi, "<h2$1>").replace(/<\/h1>/gi, "</h2>")
      .replace(/<h([1-6])\b[^>]*>(\s|&nbsp;| |<br\s*\/?>)*<\/h\1>/gi, "");
  }
  // the text and the Footnotes field (as text), tidied
  function tidy(html, notesText) {
    var h = tidyHeadings(html), n = String(notesText || "");
    var F = window.SkrineFootnotes;
    if (F && F.tidy) { var r = F.tidy(h, n); h = r.html; n = r.notes; }
    return { html: h, notes: n };
  }
  window.SkrineAlertTidy = tidy;

  // Save Draft / Publish / Update (and WordPress's Preview, which saves first): tidy the text, only if it changes
  $(function () {
    $("#post").on("submit", function () {
      var notes = $("#skrine_f_notes");
      var before = currentHtml(), r = tidy(before, notes.val());
      var ed = visualEditor();
      if (r.html !== before) {
        if (ed) { ed.setContent(r.html); ed.save(); }
        else { $("#content").val(r.html); }
      }
      if (notes.length && r.notes !== notes.val()) notes.val(r.notes);
    });
  });

  /* ---------- what the text has ---------- */
  function parse(html) {
    // the Text tab has no <p> tags (WordPress adds them when showing the page): add them the same way first
    if (!visualEditor() && window.switchEditors && window.switchEditors.wpautop) html = window.switchEditors.wpautop(html);
    return new DOMParser().parseFromString("<body>" + html + "</body>", "text/html").body;
  }
  // a paragraph that is only bold words, short, not a sentence: probably meant as a heading
  function looksLikeHeading(p) {
    if (p.closest("table, li, blockquote")) return false;
    var t = one(p.textContent);
    if (t.length < 3 || t.length > 120 || /[.;,]$/.test(t)) return false;
    var bold = "";
    Array.prototype.forEach.call(p.querySelectorAll("strong, b"), function (b) { if (!b.parentNode.closest("strong, b")) bold += b.textContent; });
    return one(bold) === t;
  }
  function scan(root) {
    var heads = Array.prototype.filter.call(root.querySelectorAll("h2"), function (h) { return one(h.textContent); });
    return {
      heads: heads.map(function (h) { return one(h.textContent); }),
      h1: root.querySelectorAll("h1").length,
      bold: Array.prototype.filter.call(root.querySelectorAll("p"), looksLikeHeading)
    };
  }

  /* ---------- the "On this page" box ---------- */
  var box = null, timer = null;
  function render() {
    if (!box) return;
    var ed = visualEditor();
    var s = scan(ed ? ed.getBody() : parse(currentHtml()));
    box.empty();
    var n = s.heads.length;
    var state = $('<p class="ska-state"></p>').appendTo(box);
    if (!n) state.addClass("is-none").text("No section headings yet. The alert page shows “On this page” when there are 2 or more. A short alert doesn't need any.");
    else if (n === 1) state.addClass("is-warn").text("Only 1 section heading: add at least one more, or “On this page” won't appear.");
    else state.addClass("is-ok").text("✓ “On this page” will list these " + n + " sections:");
    if (n) {
      var ol = $('<ol class="ska-list"></ol>').appendTo(box);
      s.heads.forEach(function (t, i) {
        $("<li></li>").append($('<button type="button" class="button-link"></button>').text(t).attr("title", "Go to this heading in the text").on("click", function () { goTo(i); })).appendTo(ol);
      });
    }
    if (s.h1) {
      var h1 = $('<div class="ska-hint"></div>').appendTo(box);
      h1.append($("<p></p>").text(s.h1 + (s.h1 === 1 ? " heading uses" : " headings use") + " “Heading 1”: changed to section headings when you save."));
      $('<button type="button" class="button button-small"></button>').text("Change now").on("click", fixH1).appendTo(h1);
    }
    if (s.bold.length) {
      var hint = $('<div class="ska-hint"></div>').appendTo(box);
      hint.append($("<p></p>").text(s.bold.length === 1 ? "This bold line looks like a heading. Should it be a section heading?" : "These bold lines look like headings. Should they be section headings?"));
      var ul = $('<ul class="ska-bold"></ul>').appendTo(hint);
      s.bold.forEach(function (p, i) {
        var li = $("<li></li>").append($("<span></span>").text(one(p.textContent) + " ")).appendTo(ul);
        if (ed) $('<button type="button" class="button button-small"></button>').text("Make section heading").on("click", function () { makeHeading(i); }).appendTo(li);
      });
      if (!ed) hint.append($('<p class="description"></p>').text("Switch to the Visual tab to change them with one click."));
    }
  }
  function schedule() { clearTimeout(timer); timer = setTimeout(render, 400); }

  // go to the i-th section heading in the text
  function goTo(i) {
    var ed = visualEditor();
    if (ed) {
      var h = Array.prototype.filter.call(ed.getBody().querySelectorAll("h2"), function (x) { return one(x.textContent); })[i];
      if (!h) return;
      $("html, body").animate({ scrollTop: Math.max(0, $("#wp-content-wrap").offset().top - 40) }, 150);
      h.scrollIntoView({ block: "center" });
      ed.selection.select(h, true);
      ed.selection.collapse(true);
      ed.focus();
      var dom = ed.dom;
      dom.setStyle(h, "background-color", "#fff3c4");
      setTimeout(function () { dom.setStyle(h, "background-color", ""); }, 1400);
      return;
    }
    var ta = document.getElementById("content"), v = ta.value, re = /<h2\b[^>]*>([\s\S]*?)<\/h2>/gi, m, k = 0;
    while ((m = re.exec(v))) {
      if (!one(m[1].replace(/<[^>]*>/g, ""))) continue;
      if (k++ === i) { ta.focus(); ta.setSelectionRange(m.index, m.index + m[0].length); return; }
    }
  }
  function changed(ed) { ed.save(); ed.fire("change"); schedule(); }
  function fixH1() {
    var ed = visualEditor();
    if (ed) {
      ed.undoManager.transact(function () { ed.dom.select("h1").forEach(function (h) { ed.dom.rename(h, "h2"); }); });
      changed(ed);
    } else {
      $("#content").val(tidyHeadings($("#content").val())).trigger("input").trigger("change");
      schedule();
    }
  }
  function makeHeading(i) {
    var ed = visualEditor();
    if (!ed) return;
    var p = Array.prototype.filter.call(ed.getBody().querySelectorAll("p"), looksLikeHeading)[i];
    if (!p) return;
    ed.undoManager.transact(function () {
      var h = ed.dom.create("h2");
      h.textContent = one(p.textContent);
      p.parentNode.replaceChild(h, p);
    });
    changed(ed);
  }

  /* ---------- keep it up to date ---------- */
  function watch(ed) {
    if (!ed || ed.id !== "content" || ed._skaWatched) return;
    ed._skaWatched = true;
    schedule();
    ed.on("input change keyup undo redo SetContent ExecCommand", schedule);
  }
  $(document).on("tinymce-editor-init", function (e, ed) { watch(ed); });
  $(document).on("input change", "#content", schedule);
  $(document).on("click", "#content-tmce, #content-html", function () { setTimeout(render, 120); });
  $(function () {
    box = $("#skrine_alert_outline .ska-outline");
    if (!box.length) box = null;
    watch(editor());
    render();
  });
  // the Text tab: a "section heading" button
  if (window.QTags) window.QTags.addButton("skrine_section", "section heading", "<h2>", "</h2>", "", "Section heading (listed under “On this page”)", 299);

  window.SkrineAlertSections = { tidyHeadings: tidyHeadings, scan: scan, looksLikeHeading: looksLikeHeading };
})(jQuery);
