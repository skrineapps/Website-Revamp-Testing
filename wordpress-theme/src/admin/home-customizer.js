/* Appearance → Customize → Home page
 * - opening the Home page panel shows the home page in the preview
 * - the list control: each item folds open, with its own fields; add, remove, drag to reorder,
 *   pick images from the Media Library. Every change is saved into the hidden JSON field, which
 *   refreshes the preview. */
(function ($, api) {
  "use strict";
  var CFG = window.SKRINE_HOME_CUSTOMIZER || {};

  // show the home page while the Home page panel is open
  api.bind("ready", function () {
    api.panel("skrine_home", function (panel) {
      panel.expanded.bind(function (open) {
        if (open && CFG.home && api.previewer.previewUrl() !== CFG.home) api.previewer.previewUrl.set(CFG.home);
      });
    });
  });

  function src(v, base) {
    if (!v) return "";
    return /^(https?:)?\/\//.test(v) ? v : base + String(v).replace(/^\//, "");
  }

  /* a photo's focal point: click the photo to set the point to keep in view ("x% y%"; "" = the middle).
     getSrc() gives the photo, get() / set() the value; shapes: [[w, h, preview width, caption]…]. */
  function focusPicker($box, getSrc, get, set, shapes) {
    $box.addClass("sk-focus").empty();
    var $pick = $('<div class="sk-focus-pick" title="Click the part to keep in view"><img alt=""><span class="sk-focus-dot" aria-hidden="true"></span></div>');
    var $prev = $('<div class="sk-focus-previews"></div>');
    (shapes || []).forEach(function (s) {
      $prev.append($("<figure></figure>")
        .append($('<div class="sk-focus-prev"><img alt=""></div>').css({ aspectRatio: s[0] + " / " + s[1], width: s[2] + "px" }))
        .append($("<figcaption></figcaption>").text(s[3])));
    });
    var $none = $('<p class="sk-focus-none">Choose the photo first.</p>');
    var $label = $('<span class="sk-focus-label"></span>');
    var $reset = $('<button type="button" class="button-link">Centre</button>');
    $box.append($pick, $prev, $none, $("<p></p>").append($reset, " ", $label));

    function point() {
      var m = /^(\d{1,3})% (\d{1,3})%$/.exec(get() || "");
      return m ? [+m[1], +m[2]] : [50, 50];
    }
    function draw() {
      var url = getSrc();
      $pick.toggle(!!url); $prev.toggle(!!url && !!(shapes || []).length); $none.toggle(!url);
      $box.find("img").each(function () { if (url && this.getAttribute("src") !== url) this.src = url; });
      var p = point();
      $pick.find(".sk-focus-dot").css({ left: p[0] + "%", top: p[1] + "%" });
      $prev.find("img").css("object-position", p[0] + "% " + p[1] + "%");
      $label.text(get() ? "Position: " + get() : "Position: centre");
    }
    $pick.on("click", function (e) {
      var r = this.getBoundingClientRect();
      var x = Math.round(Math.min(100, Math.max(0, (e.clientX - r.left) / r.width * 100)));
      var y = Math.round(Math.min(100, Math.max(0, (e.clientY - r.top) / r.height * 100)));
      set(x + "% " + y + "%");
      draw();
    });
    $reset.on("click", function () { set(""); draw(); });
    draw();
    return draw;
  }

  // a single photo's focal point, following the image setting it belongs to (inc/home-customizer-controls.php)
  api.controlConstructor.skrine_focus = api.Control.extend({
    ready: function () {
      var control = this, p = control.params;
      var base = p.base || "/";
      var image = function () {
        var s = p.imageSetting && api(p.imageSetting);
        var v = s ? s.get() : "";
        return src(v || p.fallback || "", base);
      };
      var redraw = focusPicker(control.container.find(".sk-focus"), image,
        function () { return control.setting.get() || ""; },
        function (v) { control.setting.set(v); },
        p.shapes);
      if (p.imageSetting) api(p.imageSetting, function (s) { s.bind(redraw); });
    }
  });

  api.controlConstructor.skrine_list = api.Control.extend({
    ready: function () {
      var control = this;
      var schema = control.params.schema || {};
      var titleKey = control.params.titleField;
      var base = control.params.base || "/";
      var $list = control.container.find(".sk-list");
      var items;
      try { items = JSON.parse(control.setting.get() || "[]"); } catch (e) { items = []; }
      if (!Array.isArray(items)) items = [];

      function save() { control.setting.set(JSON.stringify(items)); }

      function heading(item, i) {
        var t = (titleKey && item[titleKey]) || "";
        return t ? t : "Item " + (i + 1);
      }

      function field(item, key, def, $row) {
        var label = def[0], type = def[1];
        var $f = $('<p class="sk-field"></p>');
        var id = control.id + "-" + key + "-" + Math.random().toString(36).slice(2, 8);
        $f.append($('<label class="sk-label"></label>').attr("for", id).text(label));
        var val = item[key] == null ? "" : item[key];

        if (type === "image") {
          var $prev = $('<span class="sk-img"></span>');
          var draw = function () {
            $prev.empty();
            if (item[key]) $prev.append($("<img alt=\"\">").attr("src", src(item[key], base)));
            else $prev.append('<span class="sk-img-none">No image</span>');
          };
          draw();
          var $pick = $('<button type="button" class="button"></button>').text(val ? "Change" : "Choose image").attr("id", id);
          var $clear = $('<button type="button" class="button-link sk-clear">Remove</button>');
          $pick.on("click", function () {
            var frame = wp.media({ title: label, library: { type: "image" }, multiple: false, button: { text: "Use this image" } });
            frame.on("select", function () {
              var a = frame.state().get("selection").first().toJSON();
              item[key] = a.url;
              if (a.width) { item.width = a.width; item.height = a.height; }
              if (!item.alt && schema.alt && a.alt) { item.alt = a.alt; $row.find("[data-key=alt]").val(a.alt); }
              draw(); $pick.text("Change"); save();
              $row.trigger("sk:image"); // a "focus" field on this item follows the new photo
            });
            frame.open();
          });
          $clear.on("click", function () { item[key] = ""; delete item.width; delete item.height; draw(); $pick.text("Choose image"); save(); $row.trigger("sk:image"); });
          $f.append($prev, $('<span class="sk-img-btns"></span>').append($pick, " ", $clear));
          return $f;
        }

        // the focal point of this item's photo (def[2]: the image field it follows; def[3]: preview shapes)
        if (type === "focus") {
          var $box = $("<div></div>");
          var redraw = focusPicker($box,
            function () { return src(item[def[2] || "image"], base); },
            function () { return item[key] || ""; },
            function (v) { item[key] = v; save(); },
            def[3]);
          $row.on("sk:image", redraw);
          return $f.append($box);
        }

        // one person / several people: chosen from everyone in People (no typing)
        if (type === "person" || type === "people") {
          var people = CFG.people || [];
          var $sel = $("<select></select>").attr("id", id).addClass("widefat").append('<option value="">Choose a person…</option>');
          var groups = {};
          people.forEach(function (p) { (groups[p[1] || "Other"] = groups[p[1] || "Other"] || []).push(p[0]); });
          $.each(groups, function (role, list) {
            var $g = $("<optgroup></optgroup>").attr("label", role);
            list.forEach(function (n) { $g.append($("<option></option>").attr("value", n).text(n)); });
            $sel.append($g);
          });
          var known = function (n) { return people.some(function (p) { return p[0] === n; }); };
          if (type === "person") {
            // a name saved before that is written differently (e.g. a short form) stays selectable
            if (val && !known(val)) $sel.append($("<option></option>").attr("value", val).text(val + " (as saved)"));
            $sel.val(val).on("change", function () {
              item[key] = $sel.val();
              if (key === titleKey) $row.find(".sk-row-title").first().text(heading(item, $row.index()));
              save();
            });
            return $f.append($sel);
          }
          // several: chips in order, one name per line ("Name | link" saved earlier keeps its name)
          var names = String(val).split(/\r?\n/).map(function (l) { return l.split("|")[0].trim(); }).filter(Boolean);
          var $chips = $('<ul class="sk-chips"></ul>');
          var draw = function () {
            $chips.empty();
            names.forEach(function (n, i) {
              var $c = $('<li class="sk-chip"></li>').text(n + (known(n) ? "" : " (as saved)") + " ");
              $('<button type="button" class="button-link" aria-label="Remove">×</button>').on("click", function () {
                names.splice(i, 1); item[key] = names.join("\n"); draw(); save();
              }).appendTo($c);
              $chips.append($c);
            });
          };
          draw();
          $sel.on("change", function () {
            var n = $sel.val();
            if (n && names.indexOf(n) < 0) { names.push(n); item[key] = names.join("\n"); draw(); save(); }
            $sel.val("");
          });
          return $f.append($chips, $sel);
        }

        var $in;
        if (type === "textarea") $in = $('<textarea rows="4"></textarea>');
        else if (type === "select") {
          $in = $("<select></select>");
          $.each(def[2] || {}, function (k, v) { $in.append($("<option></option>").attr("value", k).text(v)); });
          if (!val) val = Object.keys(def[2] || {})[0] || "";
        } else $in = $('<input type="text">');
        $in.attr({ id: id, "data-key": key }).addClass("widefat").val(val);
        $in.on(type === "select" ? "change" : "input", function () {
          item[key] = $in.val();
          if (key === titleKey) $row.find(".sk-row-title").first().text(heading(item, $row.index()));
          save();
        });
        // if (key === "names") $f.append('<span class="sk-hint">One per line: Name | profile link (the link is optional).</span>');
        if (type === "url") $f.append('<span class="sk-hint">A page of this site (e.g. people.html) or a full address.</span>');
        return $f.append($in);
      }

      function render() {
        $list.empty();
        items.forEach(function (item, i) {
          var $row = $('<li class="sk-row"></li>');
          var $head = $('<div class="sk-row-head"></div>');
          var $toggle = $('<button type="button" class="sk-row-toggle" aria-expanded="false"></button>')
            .append('<span class="dashicons dashicons-menu sk-grip" aria-hidden="true" title="Drag to reorder"></span>')
            .append($('<span class="sk-row-title"></span>').text(heading(item, i)))
            .append('<span class="dashicons dashicons-arrow-down-alt2 sk-caret" aria-hidden="true"></span>');
          var $body = $('<div class="sk-row-body" hidden></div>');
          $toggle.on("click", function () {
            var open = $body.prop("hidden");
            $body.prop("hidden", !open); $toggle.attr("aria-expanded", open ? "true" : "false"); $row.toggleClass("is-open", open);
          });
          $.each(schema, function (key, def) { $body.append(field(item, key, def, $row)); });
          var $tools = $('<p class="sk-row-tools"></p>');
          $('<button type="button" class="button-link">Move up</button>').prop("disabled", i === 0)
            .on("click", function () { move(i, i - 1); }).appendTo($tools);
          $tools.append(" · ");
          $('<button type="button" class="button-link">Move down</button>').prop("disabled", i === items.length - 1)
            .on("click", function () { move(i, i + 1); }).appendTo($tools);
          $tools.append(" · ");
          $('<button type="button" class="button-link button-link-delete">Delete</button>').on("click", function () {
            if (!window.confirm('Delete "' + heading(item, i) + '"?')) return;
            items.splice(i, 1); save(); render();
          }).appendTo($tools);
          $body.append($tools);
          $list.append($row.append($head.append($toggle), $body));
        });
      }

      function move(from, to) {
        if (to < 0 || to >= items.length) return;
        items.splice(to, 0, items.splice(from, 1)[0]); save(); render();
        $list.children().eq(to).find(".sk-row-toggle").trigger("click");
      }

      $list.sortable({
        handle: ".sk-grip", axis: "y",
        update: function () {
          var order = $list.children().map(function () { return $(this).data("i"); }).get();
          items = order.map(function (i) { return items[i]; }); save(); render();
        },
        start: function () { $list.children().each(function (i) { $(this).data("i", i); }); }
      });

      control.container.find(".sk-list-add").on("click", function () {
        var item = {};
        $.each(schema, function (k, def) { item[k] = def[1] === "select" ? Object.keys(def[2] || {})[0] || "" : ""; });
        items.push(item); save(); render();
        $list.children().last().find(".sk-row-toggle").trigger("click").focus();
      });

      render();
    }
  });
})(jQuery, wp.customize);
