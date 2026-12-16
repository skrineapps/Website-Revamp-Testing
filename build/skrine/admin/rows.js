/* Skrine fields: a list of rows (e.g. Dispute Resolution's Areas of Dispute).
   Each row folds open with its own fields (text, long text, choice); add, delete, move up / down.
   The list is kept as JSON in the hidden textarea, which is what is saved. */
(function ($) {
  "use strict";

  function init(box) {
    var schema = box.data("schema") || {};
    var titleKey = box.data("title");
    var area = box.find("textarea")[0];
    var list = box.find(".skrine-rows-list");
    var rows;
    try { rows = JSON.parse(area.value || "[]"); } catch (e) { rows = []; }
    if (!Array.isArray(rows)) rows = [];

    function save() { area.value = JSON.stringify(rows); }
    function title(r, i) {
      var t = r[titleKey] || "";
      if (!t && schema[titleKey] && schema[titleKey][1] === "select") t = (schema[titleKey][2] || {})[r[titleKey]] || "";
      return t || "Row " + (i + 1);
    }
    function render(openAt) {
      list.empty();
      rows.forEach(function (r, i) {
        var li = $('<li class="skrine-row"></li>');
        var head = $('<button type="button" class="skrine-row-head" aria-expanded="false"></button>')
          .append($('<span class="skrine-row-no"></span>').text(i + 1 + "."))
          .append($('<span class="skrine-row-title"></span>').text(title(r, i)));
        var body = $('<div class="skrine-row-body" hidden></div>');
        head.on("click", function () {
          var open = body.prop("hidden");
          body.prop("hidden", !open);
          head.attr("aria-expanded", String(open));
        });
        $.each(schema, function (k, f) {
          var id = "skrine-row-" + Math.random().toString(36).slice(2, 8);
          var p = $('<p class="skrine-row-field"></p>').append($("<label></label>").attr("for", id).text(f[0]));
          var input;
          if (f[1] === "textarea") input = $('<textarea class="large-text" rows="3"></textarea>');
          else if (f[1] === "select") {
            input = $("<select></select>");
            $.each(f[2] || {}, function (v, t) { input.append($("<option></option>").attr("value", v).text(t)); });
          } else input = $('<input type="text" class="large-text">');
          input.attr("id", id).val(r[k] == null ? "" : r[k]);
          input.on(f[1] === "select" ? "change" : "input", function () {
            r[k] = input.val();
            if (k === titleKey) head.find(".skrine-row-title").text(title(r, i));
            save();
          });
          p.append(input);
          // a file (2.22.0, an alert's Related documents): upload or choose it in the Media Library;
          // an empty title takes the file's own name
          if (f[1] === "file" && window.wp && wp.media) {
            input.attr("placeholder", "https://…  (press the button to upload or choose)");
            $('<button type="button" class="button" style="margin-top:6px">Choose from Media Library</button>').on("click", function (e) {
              e.preventDefault();
              var frame = wp.media({ title: "Choose a document", button: { text: "Use this document" }, multiple: false, library: { type: "application" } });
              frame.on("select", function () {
                var a = frame.state().get("selection").first().toJSON();
                r[k] = a.url;
                input.val(a.url);
                if (!r[titleKey] && titleKey !== k) {
                  r[titleKey] = a.title || a.filename || "";
                  body.find(".skrine-row-field").first().find("input,textarea").val(r[titleKey]);
                  head.find(".skrine-row-title").text(title(r, i));
                }
                save();
              });
              frame.open();
            }).appendTo(p);
          }
          if (f[3]) p.append($('<span class="description"></span>').text(f[3]));
          body.append(p);
        });
        var tools = $('<p class="skrine-row-tools"></p>');
        $('<button type="button" class="button-link">Move up</button>').prop("disabled", i === 0)
          .on("click", function () { rows.splice(i - 1, 0, rows.splice(i, 1)[0]); save(); render(i - 1); }).appendTo(tools);
        tools.append(" · ");
        $('<button type="button" class="button-link">Move down</button>').prop("disabled", i === rows.length - 1)
          .on("click", function () { rows.splice(i + 1, 0, rows.splice(i, 1)[0]); save(); render(i + 1); }).appendTo(tools);
        tools.append(" · ");
        $('<button type="button" class="button-link button-link-delete">Delete</button>').on("click", function () {
          if (!window.confirm('Delete "' + title(r, i) + '"?')) return;
          rows.splice(i, 1); save(); render();
        }).appendTo(tools);
        body.append(tools);
        list.append(li.append(head, body));
        if (i === openAt) head.trigger("click");
      });
    }
    box.find(".skrine-rows-add").on("click", function () {
      var r = {};
      $.each(schema, function (k, f) { r[k] = f[1] === "select" ? Object.keys(f[2] || {})[0] || "" : ""; });
      rows.push(r); save(); render(rows.length - 1);
    });
    render();
  }
  $(function () { $(".skrine-rows").each(function () { init($(this)); }); });
})(jQuery);
