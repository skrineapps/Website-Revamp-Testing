/* Alerts: the "Footnote" button (2.18.0, inc/alert-tools.php)
   - Visual tab: a "Footnote" button in the toolbar (admin/alert-footnotes-mce.js); Text tab: a "footnote" button.
   - Put the cursor where the number goes, press it, type the footnote, press "Add footnote". The number goes into
     the text and the footnote into the Footnotes field; then every footnote is numbered again 1, 2, 3… in the order
     the numbers appear in the text (one added in the middle moves the later ones along, with their footnotes).
   // - "Fix footnote numbers" (under the Footnotes field) does the same after a number was deleted from the text.
   - (2.20.0) No "Fix footnote numbers" button to remember: Save Draft / Publish / Update number them again by
     themselves (admin/alert-sections.js), and so does the preview. Under the Footnotes field a note appears only
     when something is out of order or a footnote has lost its number, with "Fix now" for those who want to see it.
   - The format is the one Import from Word writes: <sup><a href="#note-1" id="ref-1">1</a></sup> in the text,
     one footnote per line in the Footnotes field, so the page and the import work as before. */
(function ($) {
  "use strict";

  var notesField = function () { return $("#skrine_f_notes"); };
  function lines(v) { return String(v || "").split(/\r?\n/).map(function (x) { return x.trim(); }).filter(Boolean); }
  function esc(s) { return String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;"); }

  /* the text's footnote numbers, in order, renumbered 1, 2, 3…, and the footnotes put in the same order.
     A footnote no number points to is kept, at the end (nothing typed is lost). key "new": the one being added. */
  var REF = /<a\b[^>]*\bhref=(["'])#note-([\w-]+)\1[^>]*>[\s\S]*?<\/a>/gi;
  function renumber(html, notes, newText) {
    var map = {}, out = [], used = {}, k = 0;
    html = String(html || "").replace(REF, function (m, q, key) {
      if (!(key in map)) {
        k++;
        map[key] = k;
        if (key === "new") out.push(newText);
        else { out.push(notes[+key - 1] !== undefined ? notes[+key - 1] : ""); used[+key - 1] = true; }
      }
      var n = map[key];
      return '<a href="#note-' + n + '" id="ref-' + n + '">' + n + "</a>";
    });
    notes.forEach(function (t, i) { if (!used[i]) out.push(t); });
    return { html: html, notes: out, refs: k, newNum: map["new"] || 0, moved: Object.keys(map).some(function (key) { return key !== "new" && +key !== map[key]; }) };
  }

  function visualEditor() {
    var ed = window.tinymce && window.tinymce.get("content");
    // return ed && !ed.isHidden() ? ed : null;
    // (2.20.0: only once it has loaded)
    return ed && ed.initialized && !ed.isHidden() ? ed : null;
  }
  function setNotes(list) { notesField().val(list.join("\n")).trigger("input").trigger("change"); }

  /* ---------- the small window to type the footnote ---------- */
  var dlg = null, pending = null;
  function build() {
    dlg = $(
      '<div class="skfn-back" hidden><div class="skfn-dialog" role="dialog" aria-modal="true" aria-labelledby="skfn-title">' +
        '<h2 id="skfn-title">Add a footnote</h2>' +
        '<p class="skfn-where"></p>' +
        '<label for="skfn-text">The footnote</label>' +
        '<textarea id="skfn-text" rows="4" placeholder="e.g. Section 3 of the Employment Act 1955."></textarea>' +
        '<p class="description">Plain words. To make part of it a link, add the link in the Footnotes field afterwards.</p>' +
        '<p class="skfn-actions"><button type="button" class="button button-primary skfn-ok">Add footnote</button> <button type="button" class="button skfn-cancel">Cancel</button></p>' +
      "</div></div>"
    ).appendTo(document.body);
    dlg.on("click", ".skfn-cancel", close);
    dlg.on("click", function (e) { if (e.target === dlg[0]) close(); });
    dlg.on("click", ".skfn-ok", confirm);
    dlg.on("keydown", function (e) {
      if (e.key === "Escape") { e.preventDefault(); close(); }
      if (e.key === "Enter" && (e.ctrlKey || e.metaKey)) { e.preventDefault(); confirm(); }
    });
  }
  function close() {
    dlg.prop("hidden", true);
    var p = pending;
    pending = null;
    if (p && p.ed) p.ed.focus();
    else $("#content").trigger("focus");
  }

  function open(ed) {
    if (!dlg) build();
    ed = ed || visualEditor();
    if (ed) {
      pending = { ed: ed, bm: ed.selection.getBookmark(2, true) };
    } else {
      var ta = document.getElementById("content");
      pending = { ta: ta, pos: ta ? ta.selectionEnd : 0 };
    }
    var count = renumber(currentHtml(), lines(notesField().val()), null).refs;
    dlg.find(".skfn-where").text("It goes where the cursor was" + (count ? " and is numbered in order with the " + count + " already in the text." : ", as footnote 1."));
    dlg.find("#skfn-text").val("");
    dlg.prop("hidden", false);
    setTimeout(function () { dlg.find("#skfn-text").trigger("focus"); }, 30);
  }

  function currentHtml() {
    var ed = visualEditor();
    return ed ? ed.getContent() : $("#content").val();
  }

  var MARK = '<sup><a href="#note-new" id="ref-new">*</a></sup>';

  function confirm() {
    var text = $.trim(dlg.find("#skfn-text").val()).replace(/\s*\n\s*/g, " ");
    if (!text) { dlg.find("#skfn-text").trigger("focus"); return; }
    var p = pending;
    dlg.prop("hidden", true);
    pending = null;
    if (!p) return;
    var notes = lines(notesField().val());
    if (p.ed) {
      var ed = p.ed;
      ed.focus();
      ed.selection.moveToBookmark(p.bm);
      ed.undoManager.transact(function () {
        ed.insertContent(MARK);
        var r = renumber(ed.getContent(), notes, esc(text));
        ed.setContent(r.html);
        setNotes(r.notes);
        // the cursor just after the new number
        var a = ed.dom.select('a[href="#note-' + r.newNum + '"]')[0];
        var sup = a && ed.dom.getParent(a, "sup");
        if (sup) {
          ed.selection.select(sup);
          ed.selection.collapse(false);
        }
        say(r);
      });
      ed.save();
      ed.fire("change");
    } else if (p.ta) {
      var v = p.ta.value;
      var html = v.slice(0, p.pos) + MARK + v.slice(p.pos);
      var r2 = renumber(html, notes, esc(text));
      p.ta.value = r2.html;
      var end = r2.html.indexOf('id="ref-' + r2.newNum + '">' + r2.newNum + "</a></sup>");
      if (end > -1) {
        end += ('id="ref-' + r2.newNum + '">' + r2.newNum + "</a></sup>").length;
        p.ta.focus();
        p.ta.setSelectionRange(end, end);
      }
      $(p.ta).trigger("input").trigger("change");
      setNotes(r2.notes);
      say(r2);
    }
  }

  // (2.20.0) the text and the Footnotes field (as text), numbered again; used when saving and by the preview
  function tidy(html, notesText) {
    var notes = lines(notesText);
    if (!notes.length && !REF.test(String(html || ""))) { REF.lastIndex = 0; return { html: html, notes: notesText }; }
    REF.lastIndex = 0;
    var r = renumber(html, notes, null);
    // nothing to change: leave the text exactly as it was
    var same = !r.moved && r.notes.join("\n") === notes.join("\n");
    return { html: same ? html : r.html, notes: same ? notesText : r.notes.join("\n") };
  }

  /* ---------- "Fix footnote numbers", and what happened ---------- */
  var msg = null;
  function say(r, fixed) {
    if (!msg) return;
    var t = fixed
      ? (r.moved || r.notes.length !== r.refs ? "Done: the footnotes are numbered 1 to " + r.refs + " in the order they appear in the text." : "The numbers were already in order.")
      : "Footnote " + r.newNum + " added." + (r.newNum < r.refs ? " The ones after it moved along by one." : "");
    if (r.notes.length > r.refs) t += " " + (r.notes.length - r.refs) + " footnote(s) at the end of the list have no number in the text: delete them from the list if they are not needed.";
    msg.text(t);
  }
  function fix() {
    var ed = visualEditor();
    var r = renumber(currentHtml(), lines(notesField().val()), null);
    if (ed) {
      ed.undoManager.transact(function () { ed.setContent(r.html); });
      ed.save();
      ed.fire("change");
    } else {
      $("#content").val(r.html).trigger("input").trigger("change");
    }
    setNotes(r.notes);
    say(r, true);
    check();
  }

  $(function () {
    var f = notesField();
    if (f.length) {
      // var row = $('<p class="skfn-tools"><button type="button" class="button">Fix footnote numbers</button> <span class="skfn-msg" aria-live="polite"></span></p>');
      // row.find("button").on("click", fix);
      // (2.20.0: no button; a note only when something is off, see check())
      var row = $('<div class="skfn-tools"><p class="skfn-msg" aria-live="polite"></p><p class="skfn-warn" hidden><span></span> <button type="button" class="button button-small">Fix now</button></p></div>');
      row.find(".skfn-warn button").on("click", fix);
      msg = row.find(".skfn-msg");
      warnEl = row.find(".skfn-warn");
      f.after(row);
      f.on("input change", checkSoon);
      $("#content").on("input change", checkSoon);
      $(document).on("tinymce-editor-init", function (e, ed) { watchEd(ed); });
      watchEd(window.tinymce && window.tinymce.get("content"));
      check();
    }
  });

  /* (2.20.0) the note under the Footnotes field: only when the numbers are out of order or a footnote lost its number */
  var warnEl = null, checkTimer = null;
  function check() {
    if (!warnEl) return;
    var notes = lines(notesField().val());
    var r = renumber(currentHtml(), notes, null);
    var bits = [];
    if (r.moved) bits.push("The footnote numbers in the text are out of order: they are numbered 1, 2, 3… again when you save.");
    if (notes.length > r.refs) bits.push((notes.length - r.refs === 1 ? "1 footnote has" : (notes.length - r.refs) + " footnotes have") + " no number in the text (it was deleted): " + (notes.length - r.refs === 1 ? "it moves" : "they move") + " to the end of the list when you save. Delete " + (notes.length - r.refs === 1 ? "it" : "them") + " from the list if no longer needed.");
    warnEl.find("span").text(bits.join(" "));
    warnEl.prop("hidden", !bits.length);
  }
  function checkSoon() { clearTimeout(checkTimer); checkTimer = setTimeout(check, 500); }
  function watchEd(ed) {
    if (!ed || ed.id !== "content" || ed._skfnWatched) return;
    ed._skfnWatched = true;
    checkSoon();
    ed.on("input change keyup undo redo SetContent", checkSoon);
  }

  // the Text tab's button
  if (window.QTags) {
    window.QTags.addButton("skrine_footnote", "footnote", function () { open(null); }, "", "", "Add a footnote where the cursor is", 300);
  }

  // window.SkrineFootnotes = { open: open, renumber: renumber };
  window.SkrineFootnotes = { open: open, renumber: renumber, tidy: tidy };
})(jQuery);
