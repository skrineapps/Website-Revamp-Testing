/* Jobs in wp-admin (inc/job-tools.php)
   - Role details: the write-up as parts, each with its own name and points. Kept in the text box
     underneath as "## Name" then one point per line (blank line between parts), which is what is saved.
   - The Jobs list: the Applications and On the website switches save at a click. */
(function ($) {
  "use strict";

  /* ---------- the Jobs list switches ---------- */
  var LIST = window.SKRINE_JOB_LIST;
  if (LIST) {
    $(document).on("change", ".skrine-job-switch", function () {
      var box = this, label = $(box).closest(".skrine-toggle");
      label.addClass("is-saving");
      $.post(LIST.ajax, { action: "skrine_job_switch", nonce: LIST.nonce, id: box.dataset.id, key: box.dataset.key, on: box.checked ? 1 : "" })
        .done(function (r) { if (!r || !r.success) { box.checked = !box.checked; alert("Sorry, this could not be saved. Please reload the page and try again."); } })
        .fail(function () { box.checked = !box.checked; alert("Sorry, this could not be saved. Please check your connection and try again."); })
        .always(function () { label.removeClass("is-saving"); });
    });
  }

  /* ---------- Role details: parts with their own names ---------- */
  var NAMES = ["Role", "Responsibilities", "Requirements", "Essentials", "Qualifications", "Practice Areas", "Remuneration", "What we offer"];

  function parse(text) {
    var parts = [], cur = null;
    String(text || "").split(/\r\n|\r|\n/).forEach(function (raw) {
      var line = raw.trim();
      if (/^##/.test(line)) { cur = { name: line.replace(/^#+\s*/, ""), points: [] }; parts.push(cur); return; }
      if (!line) return;
      if (!cur) { cur = { name: "", points: [] }; parts.push(cur); }
      cur.points.push(line);
    });
    return parts;
  }
  function serialise(parts) {
    return parts.map(function (p) {
      return (p.name.trim() ? "## " + p.name.trim() + "\n" : "") + p.points.join("\n");
    }).filter(function (t) { return t.trim(); }).join("\n\n");
  }

  $(".skrine-jobsec").each(function () {
    var wrap = $(this);
    var src = $("#" + wrap.data("target"));
    if (!src.length) return;
    var listId = "skrine-jobsec-names";
    if (!document.getElementById(listId)) {
      $('<datalist id="' + listId + '">' + NAMES.map(function (n) { return '<option value="' + n + '">'; }).join("") + "</datalist>").appendTo(document.body);
    }
    var parts = parse(src.val());
    if (!parts.length) parts = [{ name: "Role", points: [] }, { name: "Requirements", points: [] }];

    function save() {
      src.val(serialise(parts)).trigger("change");
    }
    function draw(focus) {
      wrap.empty();
      parts.forEach(function (p, i) {
        var card = $('<div class="skrine-jobsec-part"></div>');
        var head = $('<div class="skrine-jobsec-head"></div>').appendTo(card);
        $('<span class="skrine-jobsec-num"></span>').text(i + 1).appendTo(head);
        var name = $('<input type="text" class="regular-text skrine-jobsec-name" autocomplete="off">')
          .attr({ list: listId, placeholder: "Part name, e.g. Requirements", "aria-label": "Name of part " + (i + 1) })
          .val(p.name).appendTo(head)
          .on("input", function () { p.name = this.value; save(); });
        var tools = $('<span class="skrine-jobsec-tools"></span>').appendTo(head);
        function btn(icon, label, fn, off) {
          $('<button type="button" class="button button-small"></button>')
            .attr({ title: label, "aria-label": label + " (part " + (i + 1) + ")" })
            .prop("disabled", !!off)
            .append('<span class="dashicons dashicons-' + icon + '" aria-hidden="true"></span>')
            .on("click", fn).appendTo(tools);
        }
        btn("arrow-up-alt2", "Move up", function () { parts.splice(i - 1, 0, parts.splice(i, 1)[0]); save(); draw(i - 1); }, i === 0);
        btn("arrow-down-alt2", "Move down", function () { parts.splice(i + 1, 0, parts.splice(i, 1)[0]); save(); draw(i + 1); }, i === parts.length - 1);
        btn("trash", "Remove", function () {
          if (p.points.length && !window.confirm('Remove the part "' + (p.name || "untitled") + '" and its ' + p.points.length + " point(s)?")) return;
          parts.splice(i, 1); save(); draw();
        });
        var ta = $('<textarea class="large-text skrine-jobsec-points"></textarea>')
          .attr({ rows: Math.max(4, p.points.length + 1), placeholder: "One point per line. Start a line with “- ” to make it a sub-point.", "aria-label": "Points of part " + (i + 1) })
          .val(p.points.join("\n")).appendTo(card)
          .on("input", function () {
            // (blank lines are dropped: on the site a blank line would start a new part)
            p.points = this.value.split(/\r\n|\r|\n/).map(function (l) { return l.trim(); }).filter(Boolean);
            save();
          });
        wrap.append(card);
        if (focus === i) name.trigger("focus");
      });
      $('<button type="button" class="button skrine-jobsec-add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> Add a part</button>')
        .on("click", function () { parts.push({ name: "", points: [] }); save(); draw(parts.length - 1); })
        .appendTo(wrap);
    }

    // the text box stays available for pasting a whole write-up at once
    src.addClass("hidden");
    var plain = $('<p class="skrine-jobsec-plain"><button type="button" class="button-link">Edit as plain text (to paste a whole write-up)</button></p>').insertAfter(src);
    plain.find("button").on("click", function () {
      var showing = !src.hasClass("hidden");
      if (showing) { parts = parse(src.val()); draw(); }
      src.toggleClass("hidden", showing);
      wrap.toggle(showing);
      $(this).text(showing ? "Edit as plain text (to paste a whole write-up)" : "Back to the parts");
    });
    draw();
  });
})(jQuery);
