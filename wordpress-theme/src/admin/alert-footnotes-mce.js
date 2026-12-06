/* The "Footnote" button in the alert's Visual editor (2.18.0, inc/alert-tools.php); the work is in admin/alert-footnotes.js */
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
  });
})();
