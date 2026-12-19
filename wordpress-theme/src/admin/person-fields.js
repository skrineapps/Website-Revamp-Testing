/* People edit screen: friendlier fields (inc/person-tools.php, 2.15.0)
   - "areas": key practice areas / practice areas, chosen from a list (the practice areas, then the names already
     used on People) or typed when new; a name close to one already used asks first. Chips, drag to reorder.
   - "sections" (Experience, Credentials, Publications and talks): groups with a heading and their items.
   - "list" (Rankings, Qualifications, …): one box per item.
   - "quotes" (Client quotes): a quote and who said it.
   Each has "+ Add" buttons, an example ("See an example") and "Edit as plain text".
   The field's own text box (inc/content-types.php) stays what is saved, in the same text as before:
   "## Heading" then one item per line; quotes as the quote, then "— Source", a blank line between.
   (the same rules as skrine_sections() and skrine_quotes() in inc/data.php)
   2.19.0: also used on Practice Areas (inc/practice-tools.php), with two more kinds:
   - "matters" (Matters you add): cards, each an optional title and the matter; saved as before
     ("## Card title" then the matter; a blank line between), as skrine_practice_matters() reads it.
   - "ranks" (Recognition): one badge each, Directory, Year, Practice area and Band / Tier; saved as before,
     one per line "Directory Year: Area; Band" (or just the directory), as the page's parseRanking() reads it. */
(function ($) {
  "use strict";

  var CFG = window.SKRINE_PERSON_FIELDS;
  if (!CFG || !CFG.fields) return;

  /* ---------- the saved text ---------- */
  function one(s) { return String(s == null ? "" : s).replace(/\s+/g, " ").trim(); }
  function lines(v) { return String(v || "").split(/\r\n|\r|\n/).map(function (s) { return s.trim(); }).filter(Boolean); }

  // sub (2.40.17, Experience): a "### Heading" line is a sub-heading inside the group, kept as the item "### Heading",
  // and blank lines don't start a new group (as skrine_experience() in inc/data.php reads it)
  // pts (2.40.21, Credentials): "-- text" sub-points only (no sub-headings); Experience gets them through sub
  function parseSections(v, sub, pts) {
    pts = pts || sub;
    var out = [], cur = null, blank = false;
    String(v || "").split(/\r\n|\r|\n/).forEach(function (line) {
      line = line.trim();
      if (!line) { blank = !sub; return; }
      if (sub && /^#{3,}/.test(line)) {
        if (!cur) cur = { heading: "", items: [] };
        cur.items.push("### " + line.replace(/^#+\s*/, ""));
        return;
      }
      // (2.40.20) "-- text": a sub-point of the matter above it
      if (pts && /^--/.test(line)) {
        if (!cur) cur = { heading: "", items: [] };
        cur.items.push("-- " + line.replace(/^-+\s*/, ""));
        return;
      }
      if (blank && cur && line.indexOf("##") !== 0) { out.push(cur); cur = { heading: "", items: [] }; }
      blank = false;
      if (line.indexOf("##") === 0) {
        if (cur) out.push(cur);
        cur = { heading: line.replace(/^#+/, "").trim(), items: [] };
        return;
      }
      if (!cur) cur = { heading: "", items: [] };
      cur.items.push(line.replace(/^[-•*]\s+/, ""));
    });
    if (cur) out.push(cur);
    return out;
  }
  function sectionsText(groups, sub, pts) {
    pts = pts || sub;
    return groups.map(function (g) {
      var h = one(g.heading);
      // var items = g.items.map(one).filter(Boolean).map(function (i) { return i.replace(/^#+\s*/, ""); });
      var items = g.items.map(one).filter(function (i) { return i && !((sub && /^#+\s*$/.test(i)) || (pts && /^--\s*$/.test(i))); }).map(function (i) {
        if (pts && /^--/.test(i)) return "-- " + i.replace(/^-+\s*/, "");
        return sub && /^#{3,}/.test(i) ? "### " + i.replace(/^#+\s*/, "") : i.replace(/^#+\s*/, "");
      });
      if (!h && !items.length) return "";
      return (h ? ["## " + h] : []).concat(items).join("\n");
    }).filter(Boolean).join("\n\n");
  }
  function parseQuotes(v) {
    var out = [];
    String(v || "").replace(/\r/g, "").split(/\n\s*\n/).forEach(function (block) {
      var ls = block.split("\n").map(function (s) { return s.trim(); }).filter(Boolean);
      var source = "", m;
      if (ls.length > 1 && (m = ls[ls.length - 1].match(/^(—|–|--|-)\s*(.+)$/))) { source = m[2]; ls.pop(); }
      var q = ls.join(" ").replace(/^[\s"“”]+|[\s"“”]+$/g, "");
      if (q) out.push({ quote: q, source: source });
    });
    return out;
  }
  function quotesText(qs) {
    return qs.map(function (q) {
      var t = one(q.quote), s = one(q.source).replace(/^(—|–|--|-)\s*/, "");
      return t ? t + (s ? "\n— " + s : "") : "";
    }).filter(Boolean).join("\n\n");
  }

  // matters: [{ title, text }] (each matter of a "## Title" group gets that title)
  function parseMatters(v) {
    var out = [];
    parseSections(v).forEach(function (g) { g.items.forEach(function (t) { out.push({ title: g.heading, text: t }); }); });
    return out;
  }
  function mattersText(ms) {
    return ms.map(function (m) {
      var t = one(m.title).replace(/^#+\s*/, ""), x = one(m.text).replace(/^#+\s*/, "");
      return x ? (t ? "## " + t + "\n" : "") + x : "";
    }).filter(Boolean).join("\n\n");
  }
  // rankings: "Chambers Asia-Pacific 2026: Real Estate (Malaysia); Band 3" ↔ { dir, year, area, tier }
  function parseRanks(v) {
    return lines(v).map(function (t) {
      var m = t.match(/^([^:]+):\s*(?:ranked,?\s*)?([^;]*?)(?:;\s*(.+?))?\.?$/);
      var dir = m ? m[1].trim() : t, y = dir.match(/^(.*?)\s+(\d{4})$/);
      return { dir: y ? y[1] : dir, year: y ? y[2] : "", area: m ? m[2].trim() : "", tier: m && m[3] ? m[3].trim() : "" };
    });
  }
  function ranksText(rs) {
    return rs.map(function (x) {
      var d = one(x.dir).replace(/[:;]/g, " ").trim(), y = one(x.year).replace(/[^0-9]/g, "").slice(0, 4);
      var a = one(x.area).replace(/;/g, ","), t = one(x.tier).replace(/;/g, ",");
      if (!d) return "";
      return d + (y ? " " + y : "") + (a || t ? ": " + a + (t ? "; " + t : "") : "");
    }).filter(Boolean).join("\n");
  }

  /* ---------- the list of practice area names ---------- */
  // a name's "shape": case, "&" / "and", plurals, punctuation and hidden characters don't count
  function shape(s) {
    return String(s || "").toLowerCase().replace(/[​-‍﻿]/g, "").replace(/&/g, " and ")
      .replace(/[^a-z0-9㐀-鿿]+/g, " ").replace(/\b([a-z]{3,})s\b/g, "$1").replace(/\s+/g, " ").trim();
  }
  function dist(a, b) {
    if (a === b) return 0;
    var prev = [], cur, i, j;
    for (j = 0; j <= b.length; j++) prev[j] = j;
    for (i = 1; i <= a.length; i++) {
      cur = [i];
      for (j = 1; j <= b.length; j++) cur[j] = Math.min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
      prev = cur;
    }
    return prev[b.length];
  }
  // the practice areas first; then the names used on People, each shape once (its most used spelling),
  // leaving out those that are a practice area's name spelt differently
  var PRACTICE = (CFG.practice || []).slice();
  var NAMES = (function () {
    var seen = {}, out = [];
    PRACTICE.forEach(function (n) { seen[shape(n)] = 1; out.push(n); });
    (CFG.used || []).slice().sort(function (a, b) { return b[1] - a[1] || a[0].localeCompare(b[0]); }).forEach(function (u) {
      var k = shape(u[0]);
      if (!k || seen[k]) return;
      seen[k] = 1;
      out.push(u[0]);
    });
    return out;
  })();
  var USED = NAMES.slice(PRACTICE.length).sort(function (a, b) { return a.localeCompare(b); });
  var BY_SHAPE = {};
  NAMES.forEach(function (n) { BY_SHAPE[shape(n)] = n; });
  function isPractice(n) { return PRACTICE.indexOf(n) > -1; }
  // the listed name a typed one is close to (a practice area first), or null
  function closest(v) {
    var k = shape(v);
    if (!k) return null;
    if (BY_SHAPE[k]) return BY_SHAPE[k];
    var best = null, bd = 99;
    [PRACTICE, USED].some(function (list) {
      list.forEach(function (n) { var d = dist(k, shape(n)); if (d < bd) { bd = d; best = n; } });
      return bd <= Math.max(1, Math.floor(k.length / 10));
    });
    return bd <= Math.max(1, Math.floor(k.length / 10)) ? best : null;
  }
  function datalist(id, groups) {
    if (document.getElementById(id)) return;
    var dl = $("<datalist></datalist>").attr("id", id);
    groups.forEach(function (g) { g.forEach(function (n) { dl.append($("<option></option>").attr("value", n)); }); });
    $("body").append(dl);
  }
  datalist("skp-areas-list", [PRACTICE, USED]);
  datalist("skp-news-list", [CFG.news || []]);

  /* ---------- small pieces ---------- */
  function btn(text, cls, label) {
    return $('<button type="button"></button>').addClass(cls || "button-link").text(text).attr("aria-label", label || text);
  }
  function grow(t) { t.style.height = "auto"; t.style.height = t.scrollHeight + 2 + "px"; }
  function box(ph, value, multi, list) {
    var f = multi ? $('<textarea rows="1" class="large-text skp-input"></textarea>') : $('<input type="text" class="large-text skp-input">');
    f.attr("placeholder", ph || "").val(value || "");
    if (list) f.attr({ list: list, autocomplete: "off" });
    if (multi) f.on("input", function () { grow(this); });
    return f;
  }
  // ↑ ↓ × for an item i of arr
  function moveTools(arr, i, redraw, what) {
    var t = $('<span class="skp-tools"></span>');
    btn("↑", "button-link skp-icon", "Move " + what + " up").prop("disabled", i === 0).on("click", function () { arr.splice(i - 1, 0, arr.splice(i, 1)[0]); redraw(i - 1); }).appendTo(t);
    btn("↓", "button-link skp-icon", "Move " + what + " down").prop("disabled", i === arr.length - 1).on("click", function () { arr.splice(i + 1, 0, arr.splice(i, 1)[0]); redraw(i + 1); }).appendTo(t);
    return t;
  }

  /* ---------- the examples ---------- */
  function example(f) {
    var ex = f.example, wrap = $('<div class="skp-example" hidden></div>');
    if (!ex) return null;
    wrap.append($('<p class="skp-example-title"></p>').text("Example (how a filled-in one looks)"));
    if (f.kind === "sections") {
      ex.forEach(function (g) {
        wrap.append($("<strong></strong>").text(g[0]));
        var ul = $("<ul></ul>");
        g[1].forEach(function (i) { ul.append($("<li></li>").text(i)); });
        wrap.append(ul);
      });
    } else if (f.kind === "quotes") {
      ex.forEach(function (q) { wrap.append($("<blockquote></blockquote>").text("“" + q[0] + "”").append($("<cite></cite>").text("— " + q[1]))); });
    } else if (f.kind === "matters") {
      ex.forEach(function (m) { wrap.append($("<strong></strong>").text(m[0] || "(no title: one is made from the text)"), $("<p></p>").text(m[1])); });
    } else if (f.kind === "ranks") {
      var ulr = $("<ul></ul>");
      ex.forEach(function (x) { ulr.append($("<li></li>").text([x[0] + (x[1] ? " " + x[1] : ""), x[2], x[3]].filter(Boolean).join(" · "))); });
      wrap.append(ulr);
    } else {
      var ul = $("<ul></ul>");
      ex.forEach(function (i) { ul.append($("<li></li>").text(i)); });
      wrap.append(ul);
    }
    return wrap;
  }

  /* ---------- one field ---------- */
  function enhance(key, f) {
    var area = document.getElementById("skrine_f_" + key);
    if (!area) return;
    var $area = $(area), td = $area.closest("td");
    var oldHelp = td.children("p.description");
    var ui = $('<div class="skp-ui"></div>');
    var wrap = $('<div class="skp"></div>').attr("data-kind", f.kind);
    if (f.help) wrap.append($('<p class="skp-help"></p>').text(f.help));
    wrap.append(ui);

    var state, draw;
    function save() { $area.val(toText()).trigger("change"); }
    function toText() {
      if (f.kind === "sections") return sectionsText(state, f.subheads, f.subpoints);
      if (f.kind === "quotes") return quotesText(state);
      if (f.kind === "matters") return mattersText(state);
      if (f.kind === "ranks") return ranksText(state);
      return state.map(one).filter(Boolean).join("\n");
    }
    function read() {
      if (f.kind === "sections") state = parseSections(area.value, f.subheads, f.subpoints);
      else if (f.kind === "quotes") state = parseQuotes(area.value);
      else if (f.kind === "matters") state = parseMatters(area.value);
      else if (f.kind === "ranks") state = parseRanks(area.value);
      else state = lines(area.value);
    }

    /* areas: chips + a search box */
    if (f.kind === "areas") {
      draw = function () {
        ui.empty();
        var chips = $('<ul class="skrine-people-chips skp-chips"></ul>').appendTo(ui);
        var dragFrom = null;
        state.forEach(function (n, i) {
          var li = $('<li class="skrine-chip" draggable="true"></li>');
          li.append($('<span class="skrine-chip-name"></span>').text(n));
          var near = isPractice(n) ? null : closest(n);
          var note = $('<span class="skrine-chip-note"></span>');
          if (isPractice(n)) note.text("Practice area");
          else if (near && near !== n) {
            // spelt differently from the usual name
            li.addClass("is-external");
            note.text(n.replace(/[​-‍﻿]/g, "") === near
              ? "Has a hidden character (copied from the old site) "
              : (isPractice(near) ? "The practice area is written “" : "Usually written “") + near + "” ");
            btn("Use that", "button-link").on("click", function () {
              if (state.indexOf(near) > -1) state.splice(i, 1); else state[i] = near;
              save(); draw();
            }).appendTo(note);
          } else if (!near) { li.addClass("is-external"); note.text("New name (not used on other profiles)"); }
          li.append(note);
          btn("×", "skrine-chip-remove", "Remove " + n).on("click", function () { state.splice(i, 1); save(); draw(); }).appendTo(li);
          li.on("dragstart", function () { dragFrom = i; li.addClass("is-dragging"); });
          li.on("dragend", function () { li.removeClass("is-dragging"); });
          li.on("dragover", function (e) { e.preventDefault(); });
          li.on("drop", function (e) {
            e.preventDefault();
            if (dragFrom === null || dragFrom === i) return;
            state.splice(i, 0, state.splice(dragFrom, 1)[0]);
            dragFrom = null; save(); draw();
          });
          chips.append(li);
        });
        var row = $('<div class="skp-add"></div>').appendTo(ui);
        var input = box(f.placeholder, "", false, "skp-areas-list").removeClass("large-text").addClass("regular-text").appendTo(row);
        var add = btn("Add", "button").appendTo(row);
        var ask = $('<p class="skp-ask" hidden></p>').appendTo(ui);
        function push(v) {
          if (!v) return;
          var dup = state.some(function (x) { return x.toLowerCase() === v.toLowerCase(); });
          if (!dup) state.push(v);
          save(); draw();
          ui.find(".skp-add input").trigger("focus");
        }
        function tryAdd() {
          var v = one(input.val());
          if (!v) return;
          var exact = NAMES.filter(function (n) { return n.toLowerCase() === v.toLowerCase(); })[0];
          if (exact) { push(exact); return; }
          var near = closest(v);
          if (!near) { push(v); return; }
          // close to a name already used: ask
          ask.empty().prop("hidden", false).append(document.createTextNode("Did you mean “" + near + "”? "));
          btn("Use “" + near + "”", "button button-small").on("click", function () { push(near); }).appendTo(ask);
          ask.append(" ");
          btn("Keep “" + v + "”", "button-link").on("click", function () { push(v); }).appendTo(ask);
        }
        add.on("click", tryAdd);
        input.on("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); tryAdd(); } });
        // choosing a name from the list adds it straight away
        // (picked from the list, not typed: typing "Tax" must not add it before "Tax Litigation" is finished)
        input.on("input", function (e) {
          ask.prop("hidden", true);
          var how = e.originalEvent && e.originalEvent.inputType;
          var v = input.val();
          if ((!how || how === "insertReplacementText") && NAMES.indexOf(v) > -1) push(v);
        });
      };
    }

    /* list: one box per item */
    if (f.kind === "list") {
      draw = function (focusAt) {
        ui.empty();
        var ol = $('<ol class="skp-items"></ol>').appendTo(ui);
        state.forEach(function (v, i) {
          var li = $('<li class="skp-item"></li>').appendTo(ol);
          var input = box(f.placeholder, v, !f.suggest, f.suggest ? "skp-news-list" : "").appendTo(li);
          input.on("input", function () { state[i] = input.val(); save(); });
          input.on("keydown", function (e) {
            // Enter: a new box under this one
            if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); state.splice(i + 1, 0, ""); draw(i + 1); }
          });
          if (f.suggest === "news" && one(v) && (CFG.news || []).length && CFG.news.indexOf(one(v)) < 0) {
            // li.append($('<span class="skp-warn"></span>').text("No story with exactly this title"));
            li.append($('<span class="skp-warn"></span>').text(f.warn || "No story with exactly this title"));
          }
          li.append(moveTools(state, i, function (at) { save(); draw(at); }, "item"));
          btn("×", "skrine-chip-remove", "Remove").on("click", function () { state.splice(i, 1); save(); draw(); }).appendTo(li);
        });
        btn("+ " + f.add, "button").on("click", function () { state.push(""); draw(state.length - 1); }).appendTo(ui);
        if (focusAt != null) ol.children().eq(focusAt).find(".skp-input").trigger("focus");
        ol.find("textarea").each(function () { grow(this); });
      };
    }

    /* sections: groups with a heading and their items */
    if (f.kind === "sections") {
      var headList = f.headList === "areas" ? "skp-areas-list" : "";
      if (f.headings) { headList = "skp-head-" + key; datalist(headList, [f.headings]); }
      var SUBP = !!(f.subheads || f.subpoints);   // (2.40.21) sub-points: Experience and Credentials
      draw = function (focusGroup, focusItem) {
        ui.empty();
        state.forEach(function (g, gi) {
          var card = $('<div class="skp-group"></div>').appendTo(ui);
          var head = $('<div class="skp-group-head"></div>').appendTo(card);
          var h = box(f.headPh, g.heading, false, headList).addClass("skp-heading").appendTo(head);
          h.on("input", function () { g.heading = h.val(); save(); });
          // a group with many items starts folded (a profile can have 20+ matters per area)
          if (g.open == null) g.open = g.items.length <= 3;
          // var n = g.items.filter(function (x) { return one(x); }).length;
          var n = g.items.filter(function (x) { return one(x) && !/^(#{3,}|--)/.test(one(x)); }).length;   // headings and sub-points not counted
          btn((g.open ? "▾ " : "▸ ") + n + " " + (n === 1 ? "item" : "items"), "button-link skp-fold", g.open ? "Fold" : "Open")
            .attr("aria-expanded", String(g.open)).on("click", function () { g.open = !g.open; draw(); }).appendTo(head);
          head.append(moveTools(state, gi, function (at) { save(); draw(at); }, "group"));
          btn("Remove group", "button-link button-link-delete").on("click", function () {
            if ((one(g.heading) || g.items.some(function (x) { return one(x); })) && !window.confirm("Remove “" + (one(g.heading) || "this group") + "” and its items?")) return;
            state.splice(gi, 1); save(); draw();
          }).appendTo(head);
          if (!g.open) return;
          var ol = $('<ol class="skp-items"></ol>').appendTo(card);
          g.items.forEach(function (v, i) {
            // a sub-heading row (Experience): its own bold one-line box, saved as "### Heading"
            if (f.subheads && /^#{3,}/.test(one(v))) {
              var hli = $('<li class="skp-item skp-subhead"></li>').appendTo(ol);
              var hb = box("Heading, e.g. Compliance", one(v).replace(/^#+\s*/, ""), false).addClass("skp-heading").appendTo(hli);
              hb.on("input", function () { g.items[i] = "### " + hb.val(); save(); });
              hli.append(moveTools(g.items, i, function (at) { save(); draw(gi, at); }, "heading"));
              btn("×", "skrine-chip-remove", "Remove heading").on("click", function () { g.items.splice(i, 1); save(); draw(); }).appendTo(hli);
              return;
            }
            // (2.40.20) a sub-point row: indented under its matter, saved as "-- text"; Enter adds another sub-point
            if (SUBP && /^--/.test(one(v))) {
              var sli = $('<li class="skp-item skp-subpoint"></li>').appendTo(ol);
              var sb = box(f.subPh || "Sub-point, e.g. Action brought by a Member of Parliament.", one(v).replace(/^-+\s*/, ""), true).appendTo(sli);
              sb.on("input", function () { g.items[i] = "-- " + sb.val(); save(); });
              sb.on("keydown", function (e) {
                if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); g.items.splice(i + 1, 0, "-- "); draw(gi, i + 1); }
              });
              sli.append(moveTools(g.items, i, function (at) { save(); draw(gi, at); }, "sub-point"));
              // ← back to a matter of its own (the sub-points after it then sit under it)
              btn("←", "button-link skp-icon", f.subpoints ? "Make this an item of its own" : "Make this a matter of its own").on("click", function () { g.items[i] = one(g.items[i]).replace(/^-+\s*/, ""); save(); draw(gi, i); }).appendTo(sli);
              btn("×", "skrine-chip-remove", "Remove sub-point").on("click", function () { g.items.splice(i, 1); save(); draw(); }).appendTo(sli);
              return;
            }
            var li = $('<li class="skp-item"></li>').appendTo(ol);
            var t = box(f.itemPh, v, true).appendTo(li);
            t.on("input", function () { g.items[i] = t.val(); save(); });
            t.on("keydown", function (e) {
              if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); g.items.splice(i + 1, 0, ""); draw(gi, i + 1); }
            });
            li.append(moveTools(g.items, i, function (at) { save(); draw(gi, at); }, "item"));
            // (2.40.20) → makes this matter a sub-point of the matter above (for lists typed as separate matters)
            if (SUBP) {
              var up = i - 1;
              while (up >= 0 && /^--/.test(one(g.items[up]))) up--;
              if (up >= 0 && !/^#{3,}/.test(one(g.items[up]))) {
                btn("→", "button-link skp-icon", f.subpoints ? "Make this a sub-point of the item above" : "Make this a sub-point of the matter above").on("click", function () { g.items[i] = "-- " + one(g.items[i]); save(); draw(gi, i); }).appendTo(li);
              }
            }
            // (2.40.20) "+ Sub-point": a bullet under this matter, after any it already has
            if (SUBP) btn("+ Sub-point", "button-link skp-add-point", f.subpoints ? "Add a sub-point under this item" : "Add a sub-point under this matter").on("click", function () {
              var at = i + 1;
              while (at < g.items.length && /^--/.test(one(g.items[at]))) at++;
              g.items.splice(at, 0, "-- ");
              draw(gi, at);
            }).appendTo(li);
            // btn("×", "skrine-chip-remove", "Remove").on("click", function () { g.items.splice(i, 1); save(); draw(); }).appendTo(li);
            // removing a matter also removes its sub-points (otherwise they would slip under the matter above)
            btn("×", "skrine-chip-remove", "Remove").on("click", function () {
              var k = 1;
              if (SUBP) while (i + k < g.items.length && /^--/.test(one(g.items[i + k]))) k++;
              g.items.splice(i, k); save(); draw();
            }).appendTo(li);
          });
          btn("+ " + f.addItem, "button button-small").on("click", function () { g.items.push(""); draw(gi, g.items.length - 1); }).appendTo(card);
          // (2.40.17) a heading to group the matters below it, e.g. "Compliance"
          if (f.subheads) btn("+ Add heading", "button button-small skp-add-sub").on("click", function () { g.items.push("### "); draw(gi, g.items.length - 1); }).appendTo(card);
        });
        btn("+ " + f.add, "button").on("click", function () { state.push({ heading: "", items: [""], open: true }); draw(state.length - 1, -1); }).appendTo(ui);
        if (focusGroup != null) {
          var card = ui.children(".skp-group").eq(focusGroup);
          (focusItem == null || focusItem < 0 ? card.find(".skp-heading") : card.find(".skp-item").eq(focusItem).find(".skp-input")).trigger("focus");
        }
        ui.find("textarea").each(function () { grow(this); });
      };
    }

    /* quotes: the quote and who said it */
    if (f.kind === "quotes") {
      draw = function (focusAt) {
        ui.empty();
        state.forEach(function (q, i) {
          var card = $('<div class="skp-group skp-quote"></div>').appendTo(ui);
          var t = box(f.quotePh, q.quote, true).appendTo(card);
          t.on("input", function () { q.quote = t.val(); save(); });
          var row = $('<div class="skp-group-head"></div>').appendTo(card);
          var s = box(f.sourcePh, q.source, false).appendTo(row);
          s.on("input", function () { q.source = s.val(); save(); });
          row.append(moveTools(state, i, function (at) { save(); draw(at); }, "quote"));
          btn("Remove", "button-link button-link-delete").on("click", function () { state.splice(i, 1); save(); draw(); }).appendTo(row);
        });
        btn("+ " + f.add, "button").on("click", function () { state.push({ quote: "", source: "" }); draw(state.length - 1); }).appendTo(ui);
        if (focusAt != null) ui.children(".skp-group").eq(focusAt).find("textarea").trigger("focus");
        ui.find("textarea").each(function () { grow(this); });
      };
    }
    /* matters: a card per matter, an optional title and the matter */
    if (f.kind === "matters") {
      draw = function (focusAt) {
        ui.empty();
        state.forEach(function (m, i) {
          var card = $('<div class="skp-group skp-matter"></div>').appendTo(ui);
          var row = $('<div class="skp-group-head"></div>').appendTo(card);
          var t = box(f.titlePh, m.title, false).addClass("skp-heading").appendTo(row);
          t.on("input", function () { m.title = t.val(); save(); });
          row.append(moveTools(state, i, function (at) { save(); draw(at); }, "matter"));
          btn("Remove", "button-link button-link-delete").on("click", function () { state.splice(i, 1); save(); draw(); }).appendTo(row);
          var x = box(f.itemPh, m.text, true).appendTo(card);
          x.on("input", function () { m.text = x.val(); save(); });
        });
        btn("+ " + f.add, "button").on("click", function () { state.push({ title: "", text: "" }); draw(state.length - 1); }).appendTo(ui);
        if (focusAt != null) ui.children(".skp-group").eq(focusAt).find("textarea").trigger("focus");
        ui.find("textarea").each(function () { grow(this); });
      };
    }

    /* ranks: one badge each */
    if (f.kind === "ranks") {
      if (f.directories) datalist("skp-dir-list", [f.directories]);
      if (f.tiers) datalist("skp-tier-list", [f.tiers]);
      draw = function (focusAt) {
        ui.empty();
        state.forEach(function (x, i) {
          var card = $('<div class="skp-group skp-rank"></div>').appendTo(ui);
          var row = $('<div class="skp-rank-row"></div>').appendTo(card);
          var d = box("Directory, e.g. Chambers Asia-Pacific", x.dir, false, "skp-dir-list").addClass("skp-rank-dir").appendTo($("<label>Directory </label>").appendTo(row));
          var y = box("2026", x.year, false).attr({ inputmode: "numeric", maxlength: 4 }).addClass("skp-rank-year").appendTo($("<label>Year </label>").appendTo(row));
          var a = box("e.g. Banking & Finance (Malaysia)", x.area, false).addClass("skp-rank-area").appendTo($("<label>Ranked for </label>").appendTo(row));
          var t = box("e.g. Band 1", x.tier, false, "skp-tier-list").addClass("skp-rank-tier").appendTo($("<label>Band / tier </label>").appendTo(row));
          d.on("input", function () { x.dir = d.val(); save(); });
          y.on("input", function () { x.year = y.val(); save(); });
          a.on("input", function () { x.area = a.val(); save(); });
          t.on("input", function () { x.tier = t.val(); save(); });
          var tools = $('<div class="skp-rank-tools"></div>').appendTo(card);
          tools.append(moveTools(state, i, function (at) { save(); draw(at); }, "ranking"));
          btn("Remove", "button-link button-link-delete").on("click", function () { state.splice(i, 1); save(); draw(); }).appendTo(tools);
        });
        btn("+ " + f.add, "button").on("click", function () { state.push({ dir: "", year: String(new Date().getFullYear()), area: "", tier: "" }); draw(state.length - 1); }).appendTo(ui);
        if (focusAt != null) ui.children(".skp-group").eq(focusAt).find("input").first().trigger("focus");
      };
    }
    if (!draw) return;

    /* See an example · Edit as plain text */
    var links = $('<p class="skp-links"></p>').appendTo(wrap);
    var ex = example(f);
    if (ex) {
      btn("See an example", "button-link").on("click", function () {
        ex.prop("hidden", !ex.prop("hidden"));
        $(this).text(ex.prop("hidden") ? "See an example" : "Hide the example");
      }).appendTo(links);
      links.append(" · ");
    }
    var plain = false;
    var toggle = btn("Edit as plain text", "button-link").appendTo(links);
    if (ex) wrap.append(ex);
    toggle.on("click", function () {
      plain = !plain;
      if (!plain) { read(); draw(); }  // back to the boxes: read what was typed
      ui.prop("hidden", plain);
      wrap.children(".skp-help").prop("hidden", plain);
      $area.prop("hidden", !plain);
      oldHelp.prop("hidden", !plain);
      toggle.text(plain ? "Back to the boxes" : "Edit as plain text");
    });

    // the text box (what is saved) and its help about "## " show only in plain text
    $area.prop("hidden", true).before(wrap);
    oldHelp.prop("hidden", true).insertAfter($area);
    read();
    draw();
  }

  $(function () {
    $.each(CFG.fields, function (key, f) { enhance(key, f); });

    /* the preview: only partners and consultants have a profile page */
    function syncPreview() {
      var role = $("#skrine_f_group").val();
      var has = role === "partners" || role === "consultants";
      $("#skrine_person_preview .skp-pv-none").prop("hidden", has);
      $("#skrine_person_preview .skp-pv-wrap").prop("hidden", !has);
    }
    $(document).on("change", "#skrine_f_group", syncPreview);
    syncPreview();
  });
})(jQuery);
