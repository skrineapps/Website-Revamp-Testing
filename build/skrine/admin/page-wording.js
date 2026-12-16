/* Pages: the live preview above the "Page wording" box (2.17.1, inc/page-wording.php)
   - The real page, posted the words on the screen now (unsaved), at desktop or phone width (scaled to fit),
     refreshed shortly after you stop typing.
   - The text you are in is scrolled to and outlined in the preview; after a refresh the preview keeps its place. */
(function ($) {
  "use strict";
  var CFG = window.SKRINE_PAGE_WORDING;
  if (!CFG) return;

  var box = $("#skrine_pw_preview");
  var pvFrame = $("#skrine-pv-frame");
  var iframe = $("#skrine-pv-iframe");
  var stateEl = $("#skrine-pv-state");
  if (!box.length) return;

  /* ---------- the words on the screen ---------- */
  function richValue(id) {
    var ed = window.tinymce && window.tinymce.get(id);
    return ed && !ed.isHidden() ? ed.getContent() : $("#" + id).val() || "";
  }
  function fields() {
    var data = { skrine_pw_preview: CFG.postId, _skn: CFG.nonce, skrine_pw_base: $('input[name="skrine_pw_base"]').val() || "" };
    $('#skrine_page_wording [name^="skrine_pw["]').each(function () {
      data[this.name] = this.tagName === "TEXTAREA" && this.id && window.tinymce && window.tinymce.get(this.id) ? richValue(this.id) : this.value;
    });
    return data;
  }
  function postPreview() {
    var form = document.createElement("form");
    form.method = "post";
    form.action = CFG.previewUrl;
    form.target = "skrine-pv-iframe";
    form.hidden = true;
    var all = fields();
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

  /* ---------- device size: the page is drawn at full width and scaled down ---------- */
  var WIDTHS = { desktop: 1280, phone: 390 };
  function fit() {
    var w = WIDTHS[pvFrame.attr("data-device") || "desktop"];
    var scale = Math.min(1, pvFrame.innerWidth() / w);
    iframe.css({ width: w + "px", height: Math.round(pvFrame.innerHeight() / scale) + "px", transform: "scale(" + scale + ")" });
  }
  $(window).on("resize", fit);

  /* ---------- the text being edited, found in the preview ---------- */
  var current = "";   // the words of the box you are in
  var savedY = 0;     // where the preview was scrolled to before a refresh
  function norm(s) { return String(s || "").replace(/\s+/g, " ").trim(); }
  function plain(html) { var d = document.createElement("div"); d.innerHTML = html; return d.textContent || ""; }
  function pvDoc() { try { return iframe[0].contentDocument; } catch (e) { return null; } }
  function pvWin() { try { return iframe[0].contentWindow; } catch (e) { return null; } }
  // the page's own part first (<main>), so a word that is also in the menu ("Insights") is found on the page
  function findText(doc, text) {
    if (!doc || !doc.body || !text) return null;
    var main = doc.querySelector("main");
    return (main && findIn(doc, main, text)) || findIn(doc, doc.body, text);
  }
  function findIn(doc, root, text) {
    var want = norm(text).slice(0, 80);
    if (!want) return null;
    var walk = doc.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false), n;
    while ((n = walk.nextNode())) {
      var p = n.parentNode;
      if (!p || /^(SCRIPT|STYLE|NOSCRIPT|OPTION)$/.test(p.nodeName)) continue;
      if (norm(n.nodeValue).indexOf(want) !== -1 && p.getClientRects().length) return p; // (shown: not a hidden message)
    }
    // a piece split over several tags (a rich text, or a link inside a sentence): the smallest block holding it
    var els = root.querySelectorAll("p, li, h1, h2, h3, h4, h5, h6, dt, dd, td, th, label, legend, button, a, span, div, section, article");
    var best = null;
    for (var i = 0; i < els.length; i++) {
      // (innerText: only what shows, not a hidden message inside it)
      if (norm(els[i].textContent).indexOf(want) !== -1 && els[i].getClientRects().length && norm(els[i].innerText).indexOf(want) !== -1 && (!best || best.contains(els[i]))) best = els[i];
    }
    return best;
  }
  // the outline is put on with a mark, so it always comes off again (the old style is kept on the mark)
  function unmark(doc) {
    if (!doc) return;
    [].forEach.call(doc.querySelectorAll("[data-skpw-mark]"), function (el) {
      var old = JSON.parse(el.getAttribute("data-skpw-mark"));
      el.style.outline = old[0];
      el.style.outlineOffset = old[1];
      el.removeAttribute("data-skpw-mark");
    });
  }
  function show(scroll) {
    var doc = pvDoc(), win = pvWin();
    unmark(doc);
    var el = findText(doc, current);
    if (!el || !win) return false;
    el.setAttribute("data-skpw-mark", JSON.stringify([el.style.outline, el.style.outlineOffset]));
    el.style.outline = "3px solid #c32030";
    el.style.outlineOffset = "4px";
    if (scroll) {
      var r = el.getBoundingClientRect();
      var visible = r.top >= 60 && r.bottom <= win.innerHeight - 20;
      if (!visible) win.scrollTo(0, Math.max(0, r.top + win.pageYOffset - win.innerHeight / 3));
    }
    return true;
  }
  function focusOn(value) {
    current = value;
    var found = show(true);
    // a message that shows only now and then (a search with no results, an error): not on the page at the moment
    stateEl.text(found || !norm(value) || !pvDoc() ? "" : "This text is not on the page at the moment: it shows only in certain cases (for example a search with no results).");
  }

  /* ---------- refreshing ---------- */
  var timer = null;
  function refresh() {
    clearTimeout(timer);
    if (box.hasClass("closed")) return;
    var win = pvWin();
    try { if (win) savedY = win.pageYOffset; } catch (e) { /* not loaded yet */ }
    stateEl.text("Updating…");
    postPreview();
  }
  function schedule() { clearTimeout(timer); timer = setTimeout(refresh, 900); }
  iframe.on("load", function () {
    stateEl.text("");
    var win = pvWin();
    try { if (win) win.scrollTo(0, savedY); } catch (e) { /* other site */ }
    // lists (alerts, people …) are drawn by the page's scripts just after it loads
    setTimeout(function () { if (!show(false)) { try { win.scrollTo(0, savedY); } catch (e) { /* */ } } }, 500);
  });

  box.on("click", ".skrine-pv-seg button", function () {
    box.find(".skrine-pv-seg button").attr("aria-pressed", "false");
    $(this).attr("aria-pressed", "true");
    pvFrame.attr("data-device", $(this).data("device"));
    savedY = 0;
    fit();
    setTimeout(function () { show(true); }, 50);
  });
  $("#skrine-pv-refresh").on("click", refresh);
  box.on("click", ".handlediv, .hndle", function () { setTimeout(function () { fit(); refresh(); }, 50); });

  /* ---------- the boxes ---------- */
  $(document).on("focus", '#skrine_page_wording [name^="skrine_pw["]', function () { focusOn(this.value); });
  $(document).on("input", '#skrine_page_wording [name^="skrine_pw["]', function () { current = this.value; schedule(); });
  function watchEditor(ed) {
    if (!ed || !/^skpw_/.test(ed.id) || ed._skrineWatched) return;
    ed._skrineWatched = true;
    ed.on("focus", function () {
      // the paragraph the cursor is in
      var n = ed.selection && ed.selection.getNode();
      focusOn(n ? n.textContent : plain(ed.getContent()));
    });
    ed.on("NodeChange", function (e) { if (e.element) current = e.element.textContent || current; });
    ed.on("input change keyup undo redo", schedule);
  }
  $(document).on("tinymce-editor-init", function (e, ed) { watchEditor(ed); });
  if (window.tinymce) window.tinymce.editors.forEach ? window.tinymce.editors.forEach(watchEditor) : null;

  $(function () { fit(); refresh(); });
})(jQuery);
