/* The "Footnote" button in the alert's Visual editor (2.18.0, inc/alert-tools.php); the work is in admin/alert-footnotes.js
   (2.20.0) and the "Section heading" button: makes the line a section heading (listed under "On this page" on the
   alert page), or back into a paragraph; admin/alert-sections.js */
(function () {
  "use strict";
  if (!window.tinymce) return;
  window.tinymce.PluginManager.add("skrine_footnote", function (editor) {
    editor.addButton("skrine_footnote", {
      text: "Footnote",
      icon: false,
      tooltip: "Add a footnote where the cursor is",
      onclick: function () { if (window.SkrineFootnotes) window.SkrineFootnotes.open(editor); }
    });
    // (2.20.0)
    editor.addButton("skrine_section", {
      text: "Section heading",
      icon: false,
      tooltip: "Make this line a section heading (listed under “On this page”); press again to make it a paragraph",
      stateSelector: "h2",
      onclick: function () {
        var on = editor.formatter.match("h2");
        editor.execCommand("FormatBlock", false, on ? "p" : "h2");
      }
    });
  });
})();
