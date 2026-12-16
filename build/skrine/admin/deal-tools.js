/* Deals edit screen (2.18.0, inc/deal-tools.php)
   - Practice area(s): chips chosen from a list (the site's practice areas, then names used on deals before);
     a new name can be typed, and one written differently from a listed name ("Mergers and Acquisitions") becomes
     the listed one ("Mergers & Acquisitions"). The text box underneath keeps "A · B", as before, and is what is saved.
   - "Date line (old)" shows only while it has something in it. */
(function ($) {
  "use strict";
  var CFG = window.SKRINE_DEAL_FIELDS || { practice: [], used: [] };

  /* ---------- practice areas ---------- */
  var field = document.getElementById("skrine_f_practice");
  // the same name however it is written: case, "&" / "and", spaces and punctuation
  function shape(s) { return String(s || "").toLowerCase().replace(/&/g, " and ").replace(/[^a-z0-9]+/g, ""); }
  function known(name) {
    var s = shape(name), all = CFG.practice.concat(CFG.used);
    for (var i = 0; i < all.length; i++) if (shape(all[i]) === s) return all[i];
    return "";
  }
  function read() { return String(field.value || "").split(/\s*·\s*/).map(function (x) { return x.trim(); }).filter(Boolean); }

  if (field) {
    var names = read();
    var wrap = $('<div class="skd-areas"></div>');
    var chips = $('<ul class="skrine-people-chips skd-chips" aria-label="Chosen practice areas"></ul>');
    var input = $('<input type="text" class="regular-text skd-input" list="skd-areas-list" autocomplete="off" placeholder="Start typing, then pick from the list">');
    var add = $('<button type="button" class="button">Add</button>');
    var note = $('<p class="skd-note" aria-live="polite"></p>');
    var list = $('<datalist id="skd-areas-list"></datalist>');
    CFG.practice.concat(CFG.used).forEach(function (n) { list.append($("<option>").attr("value", n)); });

    var save = function () {
      field.value = names.join(" · ");
      $(field).trigger("change");
      draw();
    };
    var draw = function () {
      chips.empty();
      names.forEach(function (n, i) {
        var li = $('<li class="skrine-chip"></li>').append($('<span class="skrine-chip-name"></span>').text(n));
        li.append($('<span class="skrine-chip-note"></span>').text(CFG.practice.indexOf(n) > -1 ? "Practice area" : CFG.used.indexOf(n) > -1 ? "Used on other deals" : "New name: check the spelling"));
        if (i) li.append($('<button type="button" class="button-link" aria-label="Move up">↑</button>').on("click", function () { names.splice(i - 1, 0, names.splice(i, 1)[0]); save(); }));
        li.append($('<button type="button" class="skrine-chip-remove" aria-label="Remove">×</button>').on("click", function () { names.splice(i, 1); save(); }));
        chips.append(li);
      });
    };
    var take = function () {
      var v = $.trim(input.val());
      if (!v) return;
      var k = known(v);
      if (k && k !== v) note.text("Added as “" + k + "”, the way it is written on the site.");
      else if (!k) note.text("“" + v + "” isn't one of the practice areas: check the spelling. It is added as written.");
      else note.text("");
      v = k || v;
      if (names.indexOf(v) === -1) names.push(v);
      input.val("");
      save();
    };
    add.on("click", take);
    input.on("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); take(); } });
    // picked from the list: added straight away (not while typing)
    input.on("input", function (e) {
      var oe = e.originalEvent;
      if ((!oe || oe.inputType === "insertReplacementText" || oe.inputType === undefined) && known(input.val()) === $.trim(input.val()) && input.val()) take();
    });

    wrap.append(chips, $('<div class="skd-row"></div>').append(input, " ", add), note, list);
    $(field).hide().before(wrap);
    var help = $(field).closest("td").find("p.description");
    help.text("Choose from the list (start typing to find one); add more one by one. They show under “Practice area” on the card in this order.");
    draw();
  }

  /* ---------- the old date line: only on a deal that still has one ---------- */
  var old = $("#skrine_f_date_text");
  if (old.length && !$.trim(old.val())) old.closest("tr").hide();
})(jQuery);
