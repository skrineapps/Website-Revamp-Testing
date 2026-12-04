/* =========================================================
   SKRINE — Our Story
   - Opening: the year rewinds from today to 1963
   - Chapters: the chapter in view lights up; the big year beside it
     changes with an animation; a rail shows progress and jumps to a chapter
   - Values: choose a word to read what it means (accordion on phones)
   ========================================================= */
(function () {
  "use strict";

  var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  /* ---------- Opening: rewind the year ---------- */
  var rewind = document.getElementById("stRewind");
  if (rewind && !reduce) {
    var from = new Date().getFullYear(), to = 1963, dur = 1800, start = null;
    rewind.textContent = from;
    var go = function (t) {
      if (start === null) start = t;
      var k = Math.min(1, (t - start) / dur);
      var e = 1 - Math.pow(1 - k, 3); // ease out: fast at first, settling on 1963
      rewind.textContent = Math.round(from - (from - to) * e);
      if (k < 1) requestAnimationFrame(go);
      else rewind.parentNode.classList.add("is-done");
    };
    setTimeout(function () { requestAnimationFrame(go); }, 450);
  } else if (rewind) {
    rewind.parentNode.classList.add("is-done");
  }

  /* ---------- Chapters ---------- */
  var steps = Array.prototype.slice.call(document.querySelectorAll("#stSteps .st-step"));
  var rail = document.getElementById("stRail");
  var big = document.getElementById("stBigYear");
  var list = document.getElementById("stSteps");
  if (steps.length && rail) {
    var railBtns = steps.map(function (s, i) {
      var li = el("li");
      var b = el("button", "st-rail-btn");
      b.type = "button";
      b.appendChild(el("span", "st-rail-dot"));
      b.appendChild(el("span", "st-rail-label", s.dataset.label));
      b.addEventListener("click", function () {
        if (goTo(i)) return;
        var top = s.getBoundingClientRect().top + window.scrollY - window.innerHeight * 0.3;
        window.scrollTo({ top: top, behavior: reduce ? "auto" : "smooth" });
      });
      li.appendChild(b);
      rail.appendChild(li);
      return b;
    });

    var current = -1;
    var setActive = function (i) {
      if (i === current) return;
      current = i;
      steps.forEach(function (s, k) {
        s.classList.toggle("is-active", k === i);
        s.classList.toggle("is-past", k < i);
      });
      railBtns.forEach(function (b, k) {
        b.classList.toggle("is-active", k === i);
        b.classList.toggle("is-past", k < i);
        if (k === i) b.setAttribute("aria-current", "step"); else b.removeAttribute("aria-current");
      });
      if (big) {
        var word = steps[i].dataset.year;
        big.parentNode.classList.toggle("is-word", !/^\d+$/.test(word));
        if (reduce) { big.textContent = word; return; }
        big.classList.remove("is-in");
        big.classList.add("is-out");
        setTimeout(function () {
          big.textContent = word;
          big.classList.remove("is-out");
          void big.offsetWidth;
          big.classList.add("is-in");
        }, 180);
      }
    };

    /* Word-by-word reveal: every word in the chapter headings and paragraphs is wrapped in a span.
       As a word passes the reading line (72% down the screen) it fades from faint to full,
       left to right along each line, so the text "writes in" at the pace of the scroll. */
    var words = [];
    var stepWords = steps.map(function () { return []; });
    var curStep = 0;
    if (!reduce) {
      var wrapWords = function (node) {
        Array.prototype.slice.call(node.childNodes).forEach(function (c) {
          if (c.nodeType === 1) { wrapWords(c); return; }
          if (c.nodeType !== 3 || !c.nodeValue.trim()) return;
          var frag = document.createDocumentFragment();
          c.nodeValue.split(/(\s+)/).forEach(function (t) {
            if (!t) return;
            if (/^\s+$/.test(t)) { frag.appendChild(document.createTextNode(t)); return; }
            var w = el("span", "st-w", t);
            frag.appendChild(w);
            var rec = { n: w, pos: 0, o: -1 };
            words.push(rec);
            stepWords[curStep].push(rec);
          });
          c.parentNode.replaceChild(frag, c);
        });
      };
      steps.forEach(function (s, k) {
        curStep = k;
        Array.prototype.forEach.call(s.querySelectorAll("h3, p"), wrapWords);
      });
      list.classList.add("is-words");
    }
    // each word's place down the list, nudged by how far along its line it sits
    var measure = function () {
      var lr = list.getBoundingClientRect();
      words.forEach(function (w) {
        var r = w.n.getBoundingClientRect();
        var par = w.n.parentNode.getBoundingClientRect();
        var along = par.width ? (r.left - par.left) / par.width : 0;
        w.pos = (r.top - lr.top) + along * r.height * 1.4;
      });
    };
    var FADE = 70;
    var paintWords = function () {
      if (!words.length) return;
      var read = window.innerHeight * 0.72 - list.getBoundingClientRect().top;
      for (var i = 0; i < words.length; i++) {
        var w = words[i];
        var o = Math.min(1, Math.max(0, (read - w.pos) / FADE));
        o = Math.round((0.14 + 0.86 * o) * 50) / 50;
        if (o !== w.o) { w.o = o; w.n.style.opacity = o; }
      }
    };
    var setWord = function (w, o) {
      o = Math.round((0.14 + 0.86 * o) * 50) / 50;
      if (o !== w.o) { w.o = o; w.n.style.opacity = o; }
    };

    // dots are not evenly spaced (labels differ in width), so use each dot's real spot on the line
    var dotSpots = function () {
      var rr = rail.getBoundingClientRect(), x0 = rr.left + 8, w = Math.max(1, rr.width - 16);
      return railBtns.map(function (b) {
        var d = b.firstChild.getBoundingClientRect();
        return Math.min(1, Math.max(0, (d.left + d.width / 2 - x0) / w));
      });
    };

    /* ---------- Pinned mode (wider screens) ----------
       When the chapters reach the top of the screen the section pins in place and the scroll
       drives the story instead of moving the page:
         read  - the current chapter stays still and writes in word by word
         slide - once written, it glides up and the next chapter comes in; the big year and the
                 rail dot only change halfway through this glide
       After "Today" is written the page lets go and scrolls on normally. */
    var section = document.getElementById("stChapters");
    var pin = null, view = null, plan = null, pinned = false;
    var LEAD = 80, TAIL = 220;
    var buildPin = function () {
      if (pin) return;
      pin = el("div", "st-pin");
      view = el("div", "st-view");
      var side = section.querySelector(".st-chapters-side");
      section.insertBefore(pin, side);
      pin.appendChild(side);
      view.appendChild(list);
      pin.appendChild(view);
    };
    var planPin = function () {
      var vh = window.innerHeight, viewH = view.clientHeight, t = LEAD;
      var gap = parseFloat(getComputedStyle(steps[0]).getPropertyValue("--st-gap")) || 60;
      plan = steps.map(function (s, i) {
        var n = stepWords[i].length;
        var read = Math.max(360, Math.min(820, n * 9));
        var slide = i < steps.length - 1 ? Math.round(vh * 0.55) : 0;
        var top = s.offsetTop, h = s.offsetHeight;
        var p = {
          start: t, read: read, slide: slide,
          shift: top + h / 2 - viewH / 2,
          dot: top + (i ? gap : 0) + 10
        };
        t += read + slide;
        return p;
      });
      plan.total = t + TAIL;
      plan.listH = list.offsetHeight;
      section.style.height = (vh + plan.total) + "px";
    };
    var ease = function (x) { return x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2; };
    var updatePinned = function () {
      var s = -section.getBoundingClientRect().top;
      var n = steps.length, i = n - 1, f = 1, g = 0, phase = "read";
      for (var k = 0; k < n; k++) {
        var p = plan[k];
        if (s < p.start + p.read + p.slide || k === n - 1) {
          i = k;
          var into = s - p.start;
          if (into < p.read) { phase = "read"; f = Math.max(0, into / p.read); g = 0; }
          else { phase = "slide"; f = 1; g = Math.min(1, (into - p.read) / Math.max(1, p.slide)); }
          break;
        }
      }
      if (s < plan[0].start) { i = 0; f = 0; }
      f = Math.min(1, f);

      // words: earlier chapters written, the current one writing (about four words fading at once), later ones faint
      stepWords.forEach(function (ws, k) {
        var N = ws.length;
        ws.forEach(function (w, j) {
          var o = k < i ? 1 : k > i ? 0 : Math.min(1, Math.max(0, (f * (N + 4) - j) / 4));
          setWord(w, o);
        });
      });

      var e = ease(g);
      var shift = phase === "slide" && i < n - 1 ? plan[i].shift + (plan[i + 1].shift - plan[i].shift) * e : plan[i].shift;
      list.style.setProperty("--shift", Math.round(-shift) + "px");

      setActive(phase === "slide" && g >= 0.5 && i < n - 1 ? i + 1 : i);

      // red line beside the chapters follows the writing, then runs on to the next dot during the glide
      var y;
      if (i < n - 1) {
        var mid = plan[i].dot + (plan[i + 1].dot - plan[i].dot) * 0.7;
        y = phase === "read" ? plan[i].dot + (mid - plan[i].dot) * f : mid + (plan[i + 1].dot - mid) * e;
      } else {
        y = plan[i].dot + (plan.listH - plan[i].dot) * f;
      }
      list.style.setProperty("--progress", Math.min(1, Math.max(0, y / plan.listH)).toFixed(3));

      // rail: fills from dot i to dot i+1 across chapter i's writing and glide
      var at = dotSpots(), rp = 1;
      if (i < n - 1) {
        var done = (phase === "read" ? f * plan[i].read : plan[i].read + e * plan[i].slide) / (plan[i].read + plan[i].slide);
        rp = at[i] + (at[i + 1] - at[i]) * done;
      }
      if (s < plan[0].start) rp = at[0];
      rail.style.setProperty("--progress", rp.toFixed(3));
    };
    var goTo = function (i) {
      if (!pinned) return false;
      var top = section.getBoundingClientRect().top + window.scrollY + plan[i].start + plan[i].read - 2;
      window.scrollTo({ top: top, behavior: "smooth" });
      return true;
    };

    var ticking = false;
    var update = function () {
      ticking = false;
      if (pinned) { updatePinned(); return; }
      paintWords();
      var line = window.innerHeight * 0.45;
      var idx = 0;
      steps.forEach(function (s, k) { if (s.getBoundingClientRect().top < line) idx = k; });
      setActive(idx);
      // red fill along the steps list
      var r = list.getBoundingClientRect();
      var p = Math.min(1, Math.max(0, (line - r.top) / r.height));
      list.style.setProperty("--progress", p.toFixed(3));
      // rail fills continuously too: between dot k and k+1 it follows how far the reading line
      // has travelled from chapter k's top to chapter k+1's top, so it reaches each dot as that chapter lights up
      var tops = steps.map(function (s) { return s.getBoundingClientRect().top; });
      var seg = 0;
      if (idx < steps.length - 1) {
        seg = Math.min(1, Math.max(0, (line - tops[idx]) / (tops[idx + 1] - tops[idx])));
      }
      if (line < tops[0]) seg = 0;
      // dots are not evenly spaced (labels differ in width), so use each dot's real spot on the line
      var rr = rail.getBoundingClientRect(), x0 = rr.left + 8, w = Math.max(1, rr.width - 16);
      var at = railBtns.map(function (b) {
        var d = b.firstChild.getBoundingClientRect();
        return Math.min(1, Math.max(0, (d.left + d.width / 2 - x0) / w));
      });
      var rp = idx < at.length - 1 ? at[idx] + (at[idx + 1] - at[idx]) * seg : 1;
      if (line < tops[0]) rp = 0;
      rail.style.setProperty("--progress", rp.toFixed(3));
    };
    window.addEventListener("scroll", function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    // pin on wider screens (where the big year and rail are shown); phones keep the normal scroll
    var wide = window.matchMedia("(min-width: 901px)");
    var layout = function () {
      var want = !reduce && wide.matches && !!section;
      if (want) {
        buildPin();
        section.classList.add("is-pinned");
        pinned = true;
        planPin();
      } else if (pinned) {
        pinned = false;
        section.classList.remove("is-pinned");
        section.style.height = "";
        list.style.removeProperty("--shift");
      }
      if (!pinned) measure();
      update();
    };
    window.addEventListener("resize", layout);
    layout();
    // web fonts change line breaks once they load, so measure again
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(layout);
    window.addEventListener("load", layout);
  }

  /* Values: all three are shown side by side (no script needed) */
})();
