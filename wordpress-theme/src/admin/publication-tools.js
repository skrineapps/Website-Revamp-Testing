/* Publications edit screen (2.18.0, inc/publication-tools.php)
   "Full publication" follows the PDF or link: choosing one ticks it, emptying it unticks it, with a short note.
   It can still be unticked by hand (a PDF kept on file without offering it). The Media Library button fills the
   box by script, so the box is also watched for changes. */
(function ($) {
  "use strict";
  var pdf = document.getElementById("skrine_f_pdf");
  var full = document.getElementById("skrine_f_has_full");
  if (!pdf || !full) return;
  var note = $('<p class="description skpub-note" aria-live="polite"></p>');
  $(pdf).closest("td").append(note);
  var last = $.trim(pdf.value);
  function sync() {
    var now = $.trim(pdf.value);
    if (now === last) return;
    if (now && !last && !full.checked) {
      full.checked = true;
      $(full).trigger("change");
      note.text("“Full publication” is now ticked, so visitors get “Read the full publication”.");
    } else if (!now && last && full.checked) {
      full.checked = false;
      $(full).trigger("change");
      note.text("“Full publication” is now unticked (there is no PDF or link).");
    }
    last = now;
  }
  $(pdf).on("input change", sync);
  setInterval(sync, 700);
})(jQuery);
