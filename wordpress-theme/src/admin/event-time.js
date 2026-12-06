/* Upcoming Events: Time chosen with a start and an end (2.18.0, inc/event-tools.php)
   The Time text box (what is saved, and what "Add to calendar" reads) is filled in as "9:00 am – 12:30 pm" from
   two time pickers, so it is always written the way the site understands. A time written by hand that isn't like
   that (e.g. "Morning") is shown as it is, with a button to switch to the pickers. */
(function ($) {
  "use strict";
  var field = document.getElementById("skrine_f_time");
  if (!field) return;

  // "9:00 am" ↔ "09:00"
  function to24(h, m, ap) {
    h = +h % 12;
    if (/p/i.test(ap)) h += 12;
    return (h < 10 ? "0" : "") + h + ":" + (m || "00");
  }
  function to12(v) {
    var p = /^(\d{1,2}):(\d{2})/.exec(v || "");
    if (!p) return "";
    var h = +p[1], ap = h >= 12 ? "pm" : "am";
    h = h % 12 || 12;
    return h + ":" + p[2] + " " + ap;
  }
  // the times in the text: [start, end] as "HH:MM", or null when it isn't written like a time
  function parse(s) {
    s = String(s || "").trim();
    if (!s) return ["", ""];
    var re = /(\d{1,2})(?:[:.](\d{2}))?\s*([ap])\.?\s*m\.?/gi, m, out = [];
    while ((m = re.exec(s))) out.push(to24(m[1], m[2], m[3]));
    if (!out.length) return null;
    // anything other than the times and a dash between them: written by hand, keep it as it is
    var rest = s.replace(re, "").replace(/[–—-]|to|\s/gi, "");
    if (rest) return null;
    return [out[0], out[1] || ""];
  }

  var row = $('<div class="ske-time"></div>');
  var start = $('<input type="time" step="900" aria-label="Starts">');
  var end = $('<input type="time" step="900" aria-label="Ends">');
  var clear = $('<button type="button" class="button-link">No time</button>');
  var msg = $('<p class="ske-time-msg" aria-live="polite"></p>');
  row.append($("<label>Starts </label>").append(start), " ", $("<label>Ends </label>").append(end), " ", clear);

  function write() {
    var a = to12(start.val()), b = to12(end.val());
    if (a && b && end.val() <= start.val()) {
      msg.text("The end is before the start: check the times.").addClass("is-warn");
    } else {
      msg.text(a ? "On the site: " + (b ? a + " – " + b : a) : "No time shown (\"Add to calendar\" adds an all-day event).").removeClass("is-warn");
    }
    field.value = a ? (b ? a + " – " + b : a) : "";
    $(field).trigger("change");
  }
  start.on("change input", write);
  end.on("change input", write);
  clear.on("click", function () { start.val(""); end.val(""); write(); });

  var useP = $('<button type="button" class="button">Use the time pickers</button>');
  var handNote = $('<p class="description ske-time-hand"></p>');

  function pickers(on) {
    row.toggle(on);
    msg.toggle(on);
    $(field).toggle(!on);
    useP.toggle(!on);
    handNote.toggle(!on);
  }
  useP.on("click", function () {
    var t = parse(field.value) || ["", ""];
    start.val(t[0]);
    end.val(t[1]);
    pickers(true);
    write();
  });

  $(field).after(row, msg, handNote, useP);
  var t = parse(field.value);
  if (t) {
    start.val(t[0]);
    end.val(t[1]);
    pickers(true);
    write();
  } else {
    handNote.text("This time was typed by hand, so “Add to calendar” can't read it (it adds an all-day event). Use the pickers to set the hours.");
    pickers(false);
  }
})(jQuery);
