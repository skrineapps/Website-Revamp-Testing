/* (2.35.0) "List settings" in the alert's Visual editor (inc/alert-tools.php): with the cursor in a numbered list, choose
   how it is numbered (1. a. A. i. I. (1) (a) 1) a) … or no numbers), the number it starts at, a number for the point
   the cursor is on, how far the list sits in from the left, the gap between number and text, the space between points
   and whether the text is justified. All of it is saved as plain HTML the alert page already understands (start="…",
   value="…" and sk-… classes; css/article.css). "Apply to every numbered list in this alert" copies the look (not the
   numbers) to the other lists, for alerts whose points were saved one list at a time. */
(function () {
  "use strict";
  if (!window.tinymce) return;

  var STYLES = [
    ["1.  2.  3.", ""], ["a.  b.  c.", "sk-la"], ["A.  B.  C.", "sk-ua"], ["i.  ii.  iii.", "sk-lr"], ["I.  II.  III.", "sk-ur"],
    ["(1)  (2)  (3)", "sk-paren"], ["(a)  (b)  (c)", "sk-paren sk-la"], ["(A)  (B)  (C)", "sk-paren sk-ua"],
    ["(i)  (ii)  (iii)", "sk-paren sk-lr"], ["(I)  (II)  (III)", "sk-paren sk-ur"],
    ["1)  2)  3)", "sk-close"], ["a)  b)  c)", "sk-close sk-la"], ["A)  B)  C)", "sk-close sk-ua"], ["i)  ii)  iii)", "sk-close sk-lr"],
    ["No numbers", "sk-none"]
  ];
  var INDENT = [["At the margin", ""], ["Indented 1 step", "sk-ind-1"], ["Indented 2 steps", "sk-ind-2"], ["Indented 3 steps", "sk-ind-3"]];
  var GAP = [["Normal", ""], ["Narrow", "sk-narrow"], ["Wide", "sk-wide"]];
  var SPACE = [["Normal", ""], ["Tight", "sk-tight"], ["Roomy", "sk-roomy"]];
  var ALIGN = [["Justified (as the rest of the alert)", ""], ["Left-aligned", "sk-left"]];
  var GROUPS = [STYLES, INDENT, GAP, SPACE, ALIGN];
  var NAMES = ["style", "indent", "gap", "space", "align"];

  function classesOf(group) {
    var all = [];
    group.forEach(function (o) { o[1].split(" ").forEach(function (c) { if (c && all.indexOf(c) < 0) all.push(c); }); });
    return all;
  }
  // the option of a group that matches the list's classes (the longest match, so "sk-paren sk-la" beats "sk-la")
  function current(el, group) {
    var best = "", n = -1;
    group.forEach(function (o) {
      var cs = o[1] ? o[1].split(" ") : [];
      var ok = cs.every(function (c) { return el.classList.contains(c); });
      if (ok && cs.length > n) { best = o[1]; n = cs.length; }
    });
    return best;
  }
  function setGroup(el, group, val) {
    classesOf(group).forEach(function (c) { el.classList.remove(c); });
    (val || "").split(" ").forEach(function (c) { if (c) el.classList.add(c); });
  }
  function values(group) { return group.map(function (o) { return { text: o[0], value: o[1] }; }); }
  function whole(v) { v = String(v || "").trim(); return /^-?\d{1,4}$/.test(v) ? v : ""; }

  window.tinymce.PluginManager.add("skrine_lists", function (editor) {
    function open() {
      var node = editor.selection.getNode();
      var li = editor.dom.getParent(node, "li");
      var ol = li && li.parentNode && li.parentNode.nodeName === "OL" ? li.parentNode : editor.dom.getParent(node, "ol");
      if (!ol) {
        editor.windowManager.alert("Put the cursor in a numbered list first (or make one with the numbered list button), then press List settings.");
        return;
      }
      if (li && li.parentNode !== ol) li = null;
      var body = NAMES.map(function (name, i) {
        var labels = ["Numbering", "Indent from the left", "Gap between number and text", "Space between points", "Text"];
        return { type: "listbox", name: name, label: labels[i], values: values(GROUPS[i]), value: current(ol, GROUPS[i]) };
      });
      body.splice(1, 0,
        { type: "textbox", name: "start", label: "Start the list at", value: ol.getAttribute("start") || "", tooltip: "A whole number, e.g. 4. Leave empty to start at 1 (or a / i …)." },
        { type: "textbox", name: "value", label: "Number for this point", value: li ? (li.getAttribute("value") || "") : "", disabled: !li, tooltip: "Gives the point the cursor is on its own number (the points after it carry on from there). Leave empty to number it in order." }
      );
      body.push({ type: "checkbox", name: "all", text: "Apply the look to every numbered list in this alert (numbers stay as they are)" });
      body.push({ type: "label", text: "Numbers count 1, 2, 3 even when written as a, b, c or i, ii, iii: to start at \"d\", start at 4." });

      editor.windowManager.open({
        title: "List settings",
        body: body,
        onsubmit: function (e) {
          var d = e.data;
          editor.undoManager.transact(function () {
            var s = whole(d.start);
            if (s) ol.setAttribute("start", s); else ol.removeAttribute("start");
            if (li) {
              var v = whole(d.value);
              if (v) li.setAttribute("value", v); else li.removeAttribute("value");
            }
            var lists = d.all ? editor.dom.select("ol", editor.getBody()) : [ol];
            lists.forEach(function (el) {
              NAMES.forEach(function (name, i) { setGroup(el, GROUPS[i], d[name]); });
              if (!el.className) el.removeAttribute("class");
            });
          });
          editor.nodeChanged();
          editor.fire("change");
        }
      });
    }

    editor.addButton("skrine_lists", {
      text: "List settings",
      icon: false,
      tooltip: "Numbering, starting number, indent and spacing of the numbered list the cursor is in",
      onclick: open
    });
    editor.addMenuItem && editor.addMenuItem("skrine_lists", { text: "List settings…", context: "format", onclick: open });
  });
})();
