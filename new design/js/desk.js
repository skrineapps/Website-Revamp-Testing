/* =========================================================
   SKRINE — Regional desk pages (china-desk.html, india-desk.html)
   - EN / 中文 switch for the overview (remembered per browser)
   - section bar follows the scroll (same behaviour as profiles)
   - "Expand all" for the practice list
   - people chips link to their profile (js/people-links.js)
   - insights: filter by year + show more
   ========================================================= */
(function () {
  "use strict";

  var page = document.querySelector(".dk-page");
  if (!page) return;

  /* (Dec 2026) the EN / 中文 switch, replaced by the three-language one below */
  // /* ---------- language switch ---------- */
  // // var LANG_KEY = "skrine-desk-lang";
  // // (Dec 2026) a new key, so an English choice saved before Mandarin became the default doesn't stick
  // var LANG_KEY = "skrine-desk-lang-2";
  // var langBtns = Array.prototype.slice.call(document.querySelectorAll(".dk-lang button"));
  // function setLang(l) {
  //   page.setAttribute("data-lang-mode", l);
  //   langBtns.forEach(function (b) { b.setAttribute("aria-pressed", String(b.dataset.setLang === l)); });
  //   try { localStorage.setItem(LANG_KEY, l); } catch (e) { /* storage blocked: fine */ }
  // }
  // if (langBtns.length) {
  //   var saved = null;
  //   try { saved = localStorage.getItem(LANG_KEY); } catch (e) { /* ignore */ }
  //   setLang(saved === "zh" || saved === "en" ? saved : page.getAttribute("data-lang-mode") || "en");
  //   langBtns.forEach(function (b) { b.addEventListener("click", function () { setLang(b.dataset.setLang); }); });
  // }

  /* ---------- language: 简体 / 繁體 / English (China Desk) ----------
     (Dec 2026) The whole page follows one language, chosen at the top (default 简体中文):
     - text already in both languages (title + Chinese title, lead, overview, one-stop list, practice names,
       setting-up checklist, chips) shows only the chosen side;
     - the page's own English labels (tabs, eyebrows, buttons, facts, roles, dates…) are translated below;
     - the practice write-ups, Chinese only, get their English from js/desk-china-en.js;
     - 繁體 is converted from the 简体 text in the browser (js/vendor/opencc-cn2t.js, loaded only when chosen). */
  var LANG_KEY = "skrine-desk-lang-3";
  var langBox = document.querySelector(".dk-lang");
  var langHooks = [];
  var curLang = "sc";
  var isZh = function () { return curLang !== "en"; };
  var deskScriptSrc = (document.currentScript && document.currentScript.src) || "";

  if (langBox) {
    var ZH = {
      "Services": "服务", "Regional Desks": "区域服务组", "Meet the team": "认识我们的团队",
      "Overview": "概览", "One-stop service": "一站式服务", "Practice areas": "执业领域", "Setting up": "开展业务",
      "Team": "团队", "Insights": "法律资讯", "On this page": "本页内容",
      "How we help": "我们如何协助您", "One-stop legal services": "一站式法律服务", "Getting started": "起步",
      "Our people": "我们的团队", "Thought leadership": "专业见解", "About the China Desk": "关于中国服务组",
      "English practice page": "英文执业领域页面", "See the full checklist below": "查看下方完整清单",
      "Corporate advisory": "企业咨询", "Setting up the business": "设立业务",
      "See everyone at Skrine": "查看思纪龄全体成员", "All": "全部", "Legal updates in Chinese": "中文法律资讯",
      "Speak with the China Desk": "联系中国服务组", "Explore more": "更多内容", "Regional desk": "区域服务组",
      "India Desk": "印度服务组", "Visit the India Desk": "浏览印度服务组",
      "Cross-border trade, investment and disputes between Malaysia and India.": "马来西亚与印度之间的跨境贸易、投资及争议解决。",
      "All practice areas": "全部执业领域", "View practice areas": "查看执业领域",
      "See the full range of work across Skrine's practice groups.": "了解思纪龄各执业团队的全部业务。",
      "Founded on 1 May, now one of Malaysia's largest integrated law firms": "于5月1日成立，现为马来西亚规模最大的综合性律师事务所之一",
      "Regions in the Lex Mundi network. Skrine is its only Malaysian member": "Lex Mundi 网络覆盖的区域，思纪龄是其在马来西亚的唯一成员",
      "Practice groups behind Skrine's one-stop legal services": "支持思纪龄一站式法律服务的执业团队",
      "Lawyers fluent in Mandarin and English": "律师精通中英文"
    };
    // team roles: "Partner · Restructuring and Insolvency"
    var ROLE = {
      "Partner": "合伙人", "Senior Partner": "资深合伙人", "Managing Partner": "管理合伙人", "Consultant": "顾问",
      "Senior Associate": "资深律师", "Associate": "律师", "Restructuring and Insolvency": "企业重组与破产",
      "IP Litigation and Enforcement": "知识产权诉讼与执法", "IP Advisory and Life Science": "知识产权咨询与生命科学",
      "Mergers & Acquisitions": "兼并与收购", "Mergers and Acquisitions": "兼并与收购", "Corporate and Commercial": "企业与商业",
      "Intellectual Property": "知识产权", "Dispute Resolution": "争议解决", "Banking and Finance": "银行与金融",
      "Employment": "雇佣与劳资关系", "Real Estate": "房地产", "Tax and Revenue": "税务"
    };
    // Chinese-only text that needs English in English mode
    var EN = { "企业咨询服务": "Corporate advisory services", "公司设立以及业务的开展": "Setting up and running the business" };
    var MON = { Jan: 1, Feb: 2, Mar: 3, Apr: 4, May: 5, Jun: 6, Jul: 7, Aug: 8, Sep: 9, Oct: 10, Nov: 11, Dec: 12 };
    var norm = function (s) { return String(s).replace(/[’‘]/g, "'").replace(/\s+/g, " ").trim(); };

    // 1. the switch: three buttons, moved to the top of the page under the breadcrumb
    // langBox.innerHTML = '<button type="button" data-set-lang="sc" lang="zh-Hans">简体</button>' +
    //   '<button type="button" data-set-lang="tc" lang="zh-Hant">繁體</button>' +
    //   '<button type="button" data-set-lang="en" lang="en">English</button>';
    // (2.40.16) no 繁體 (Traditional Chinese): 简体 and English only
    // langBox.innerHTML = '<button type="button" data-set-lang="sc" lang="zh-Hans">简体</button>' +
    // (Dec 2026) the Chinese button reads 中文
    langBox.innerHTML = '<button type="button" data-set-lang="sc" lang="zh-Hans">中文</button>' +
      '<button type="button" data-set-lang="en" lang="en">English</button>';
    langBox.setAttribute("aria-label", "Language / 语言");
    langBox.classList.add("dk-lang--top");
    var head = document.querySelector(".dk-head");
    var crumbs = head && head.querySelector(".pa-crumbs");
    if (head) head.insertBefore(langBox, crumbs ? crumbs.nextSibling : head.firstChild);
    var langBtns = Array.prototype.slice.call(langBox.querySelectorAll("button"));

    // 2. English write-ups for the practices (unless the page already has them)
    var ENB = window.SKRINE_CHINA_EN || {};
    document.querySelectorAll(".dk-practice .pa-rel").forEach(function (d) {
      var body = d.querySelector(".pa-rel-body");
      var nameEl = d.querySelector(".dk-rel-en");
      if (!body) return;
      Array.prototype.forEach.call(body.children, function (c) { if (c.tagName === "P" && !c.hasAttribute("data-lang")) c.setAttribute("data-lang", "zh"); });
      if (body.querySelector('[data-lang="en"]')) return;
      var paras = nameEl && ENB[norm(nameEl.textContent)];
      if (!paras) return;
      var box = document.createElement("div");
      box.setAttribute("data-lang", "en");
      box.setAttribute("lang", "en");
      paras.forEach(function (t) { var p = document.createElement("p"); p.textContent = t; box.appendChild(p); });
      body.insertBefore(box, body.querySelector(".dk-rel-foot"));
    });

    // 3. English + Chinese side by side in one element: wrap the English text so either side can be hidden
    page.querySelectorAll("*").forEach(function (el) {
      if (el.closest("[data-lang], .dk-talk-title, .dk-lang")) return;
      var zhKids = Array.prototype.filter.call(el.children, function (c) { return /^zh/.test(c.getAttribute("lang") || "") || c.classList.contains("dk-cn"); });
      if (!zhKids.length) return;
      var enNodes = Array.prototype.filter.call(el.childNodes, function (n) { return n.nodeType === 3 && /[A-Za-z]/.test(n.nodeValue); });
      if (!enNodes.length) return;
      enNodes.forEach(function (n) {
        var s = document.createElement("span");
        s.className = "dk-en-part";
        s.textContent = n.nodeValue.replace(/\s*\/\s*$/, " ");   // "Connect with us / 联系我们"
        n.replaceWith(s);
      });
      zhKids.forEach(function (c) { c.classList.add("dk-zh-part"); });
    });

    // 4. translate text nodes; originals kept so the switch can go back
    var orig = new Map();
    var textNodes = function () {
      var out = [];
      var w = document.createTreeWalker(page, NodeFilter.SHOW_TEXT, {
        acceptNode: function (n) {
          var p = n.parentElement;
          if (!p || !n.nodeValue.trim() || p.closest("script, style, .dk-lang")) return NodeFilter.FILTER_REJECT;
          return NodeFilter.FILTER_ACCEPT;
        }
      });
      while (w.nextNode()) out.push(w.currentNode);
      return out;
    };
    var put = function (n, v) {
      if (!orig.has(n)) orig.set(n, n.nodeValue);
      var o = orig.get(n);
      n.nodeValue = o.replace(/^(\s*)[\s\S]*?(\s*)$/, function (m, a, b) { return a + v + b; });
    };
    var translate = function () {
      textNodes().forEach(function (n) {
        var o = orig.has(n) ? orig.get(n) : n.nodeValue;
        if (orig.has(n)) n.nodeValue = o;             // back to the page's own text first
        if (n.parentElement.closest("[data-lang], .dk-talk-title")) return;
        var v = norm(o);
        if (isZh()) {
          var d = v.match(/^(\d{1,2}) ([A-Z][a-z]{2}) (\d{4})$/);
          if (ZH[v]) put(n, ZH[v]);
          else if (d && MON[d[2]]) put(n, d[3] + "年" + MON[d[2]] + "月" + (+d[1]) + "日");
          else if (n.parentElement.classList.contains("pf-other-role")) put(n, v.split(" · ").map(function (x) { return ROLE[x] || x; }).join(" · "));
        } else if (EN[v]) put(n, EN[v]);
      });
    };

    // 5. 繁體: convert everything shown from 简体, after the 简体 text is in place
    var tcOrig = new Map(), conv = null, convLoading = null;
    var loadConv = function () {
      if (conv) return Promise.resolve(conv);
      if (convLoading) return convLoading;
      convLoading = new Promise(function (ok, fail) {
        var s = document.createElement("script");
        // s.src = deskScriptSrc ? deskScriptSrc.replace(/[^\/]*(\?.*)?$/, "vendor/opencc-cn2t.js") : "js/vendor/opencc-cn2t.js";
        // (2.39.4) on WordPress, LiteSpeed merges this file into its own folder, so the address is built from the
        // theme folder instead (window.SKRINE_THEME); the mock-up keeps the relative path
        s.src = window.SKRINE_THEME ? window.SKRINE_THEME + "js/vendor/opencc-cn2t.js"
          : (deskScriptSrc && !/\/litespeed\//.test(deskScriptSrc)) ? deskScriptSrc.replace(/[^\/]*(\?.*)?$/, "vendor/opencc-cn2t.js") : "js/vendor/opencc-cn2t.js";
        s.onload = function () { conv = window.OpenCC.Converter({ from: "cn", to: "tw" }); ok(conv); };
        s.onerror = fail;
        document.head.appendChild(s);
      });
      return convLoading;
    };
    var undoTc = function () { tcOrig.forEach(function (v, n) { n.nodeValue = v; }); tcOrig.clear(); };
    var doTc = function () {
      textNodes().forEach(function (n) {
        if (!/[㐀-鿿]/.test(n.nodeValue)) return;
        tcOrig.set(n, n.nodeValue);
        n.nodeValue = conv(n.nodeValue);
      });
    };

    var titleOrig = document.title;
    var setLang = function (l) {
      // if (["sc", "tc", "en"].indexOf(l) < 0) l = "sc";
      if (["sc", "en"].indexOf(l) < 0) l = "sc";   // (2.40.16) a saved 繁體 choice opens in 简体
      undoTc();
      curLang = l;
      page.setAttribute("data-lang-mode", l);
      page.setAttribute("lang", l === "en" ? "en" : l === "tc" ? "zh-Hant" : "zh-Hans");
      langBtns.forEach(function (b) { b.setAttribute("aria-pressed", String(b.dataset.setLang === l)); });
      try { localStorage.setItem(LANG_KEY, l); } catch (e) { /* storage blocked: fine */ }
      langHooks.forEach(function (f) { f(); });
      translate();
      // document.title = l === "en" ? titleOrig : titleOrig.replace(/^China Desk/, "中国服务组");
      document.title = l === "en" ? titleOrig.replace(/\s*中国服务组\s*/, " ").replace(/\s+\|/, " |") : titleOrig.replace(/^China Desk\s*(中国服务组)?\s*/, "中国服务组 ");
      if (l === "tc") {
        loadConv().then(function () {
          if (curLang !== "tc") return;
          doTc();
          document.title = conv(document.title);
        }, function () { /* converter didn't load: the 简体 text stays */ });
      }
    };
    window.SkrineDeskLang = { set: setLang, get: function () { return curLang; } };
    // run after the rest of this file has set up the lists, so their labels are translated too
    setTimeout(function () {
      var saved = null;
      try { saved = localStorage.getItem(LANG_KEY); } catch (e) { /* ignore */ }
      var start = page.getAttribute("data-lang-mode");
      setLang(saved || (start === "en" ? "en" : "sc"));
    }, 0);
    langBtns.forEach(function (b) { b.addEventListener("click", function () { setLang(b.dataset.setLang); }); });
  }

  /* ---------- section bar: the last section whose top has passed 40% of the screen ---------- */
  var links = Array.prototype.slice.call(document.querySelectorAll(".pf-nav-link"));
  var targets = links.map(function (a) { return document.querySelector(a.getAttribute("href")); });
  var current = -1;

  // phones: the section bar becomes a compact "On this page" menu (css/desk.css shows it under 760px)
  var navEl = document.querySelector(".dk-page .pf-nav");
  var jump = null, jumpLabel = null;
  if (navEl && links.length) {
    jump = document.createElement("div");
    jump.className = "dk-jump";
    var jb = document.createElement("button");
    jb.type = "button";
    jb.className = "dk-jump-btn";
    jb.setAttribute("aria-expanded", "false");
    jb.innerHTML = '<span class="dk-jump-kicker">On this page</span><span class="dk-jump-label"></span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i>';
    jumpLabel = jb.querySelector(".dk-jump-label");
    jumpLabel.textContent = links[0].textContent;
    var menu = document.createElement("ul");
    menu.className = "dk-jump-menu";
    menu.hidden = true;
    links.forEach(function (a) {
      var li = document.createElement("li");
      var m = document.createElement("a");
      m.href = a.getAttribute("href");
      m.textContent = a.textContent;
      m.addEventListener("click", function () { close(); });
      li.appendChild(m);
      menu.appendChild(li);
    });
    function close() { menu.hidden = true; jb.setAttribute("aria-expanded", "false"); jump.classList.remove("is-open"); }
    jb.addEventListener("click", function () {
      var open = menu.hidden;
      menu.hidden = !open;
      jb.setAttribute("aria-expanded", String(open));
      jump.classList.toggle("is-open", open);
    });
    document.addEventListener("click", function (e) { if (!jump.contains(e.target)) close(); });
    jump.appendChild(jb);
    jump.appendChild(menu);
    navEl.appendChild(jump);
  }

  function spy() {
    var line = window.innerHeight * 0.4, idx = -1;
    targets.forEach(function (t, i) { if (t && t.getBoundingClientRect().top <= line) idx = i; });
    if (idx === current) return;
    current = idx;
    if (jumpLabel) {
      jumpLabel.textContent = links[Math.max(0, idx)].textContent;
      Array.prototype.forEach.call(jump.querySelectorAll(".dk-jump-menu a"), function (m, i) { m.classList.toggle("is-active", i === idx); });
    }
    links.forEach(function (a, i) {
      var on = i === idx;
      a.classList.toggle("is-active", on);
      if (on) {
        a.setAttribute("aria-current", "true");
        var bar = a.parentElement;
        if (bar.scrollWidth > bar.clientWidth) bar.scrollTo({ left: a.offsetLeft - 16, behavior: "smooth" });
      } else a.removeAttribute("aria-current");
    });
  }
  if (links.length) {
    langHooks.push(function () { current = -1; setTimeout(spy, 0); });
    window.addEventListener("scroll", spy, { passive: true });
    window.addEventListener("resize", spy);
    spy();
    // the page grows as images, fonts and the insight lists load; re-check then so the
    // label isn't left on a section measured before the layout settled
    window.addEventListener("load", spy);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(spy);
    if ("ResizeObserver" in window) new ResizeObserver(spy).observe(document.body);
  }

  /* ---------- practice list: expand / collapse all ---------- */
  document.querySelectorAll("[data-expand-all]").forEach(function (btn) {
    var list = document.getElementById(btn.getAttribute("data-expand-all"));
    if (!list) return;
    var items = Array.prototype.slice.call(list.querySelectorAll("details"));
    function sync() {
      // btn.textContent = items.every(function (d) { return d.open; }) ? btn.dataset.collapse : btn.dataset.expand;
      var all = items.every(function (d) { return d.open; });
      btn.textContent = isZh() && langBox ? (all ? "全部收起" : "全部展开") : (all ? btn.dataset.collapse : btn.dataset.expand);
    }
    btn.addEventListener("click", function () {
      var open = !items.every(function (d) { return d.open; });
      items.forEach(function (d) { d.open = open; });
      sync();
    });
    items.forEach(function (d) { d.addEventListener("toggle", sync); });
    sync();
    langHooks.push(sync);
  });

  /* ---------- people chips → profile ---------- */
  var SP = window.SkrinePeople;
  document.querySelectorAll("[data-person]").forEach(function (chip) {
    var href = SP && SP.href(chip.getAttribute("data-person"));
    if (href) chip.setAttribute("href", href);
    else {
      var span = document.createElement("span");
      span.className = chip.className;
      span.textContent = chip.textContent;
      chip.replaceWith(span);
    }
  });

  /* ---------- team photos: initials if the file is missing ---------- */
  function initials(name) {
    var parts = String(name).replace(/[’'.]/g, "").split(/\s+/);
    return (((parts[0] || "")[0] || "") + ((parts[1] || "")[0] || "")).toUpperCase();
  }
  document.querySelectorAll(".pf-other-photo img").forEach(function (img) {
    function fallback() {
      var s = document.createElement("span");
      s.className = "pf-monogram";
      s.textContent = initials(img.getAttribute("data-name") || "");
      img.replaceWith(s);
    }
    if (img.complete && img.naturalWidth === 0) fallback();
    else img.addEventListener("error", fallback);
  });

  /* ---------- (2.40.0) insights as photo cards, like Publications: the same list items (so the year filter,
     show more and the language switch still work), each given a topic photo (js/topic-images.js) ---------- */
  document.querySelectorAll(".dk-talks").forEach(function (list) {
    list.classList.add("dk-ins-grid");
    Array.prototype.forEach.call(list.children, function (li) {
      var a = li.querySelector("a");
      var title = li.querySelector(".dk-talk-title");
      var date = li.querySelector(".dk-talk-date");
      if (!a || !title || a.querySelector(".dk-ins-media")) return;
      // var src = window.SkrineTopicImage ? window.SkrineTopicImage("", title.textContent) : "";
      // (2.41.5) a picture chosen in WordPress (data-img) comes first; otherwise one picked from the title's topic
      var src = li.getAttribute("data-img") || (window.SkrineTopicImage ? window.SkrineTopicImage("", title.textContent) : "");
      // in WordPress the page lives at /china-desk, so the theme's own photos need the theme folder in front
      if (src && window.SKRINE_THEME && !/^(https?:)?\/\//.test(src) && src.charAt(0) !== "/") src = window.SKRINE_THEME + src;
      var media = document.createElement("span");
      media.className = "dk-ins-media";
      if (src) {
        var img = document.createElement("img");
        img.src = src; img.alt = ""; img.loading = "lazy"; img.decoding = "async";
        img.addEventListener("error", function () { img.remove(); });
        media.appendChild(img);
      }
      var body = document.createElement("span");
      body.className = "dk-ins-body";
      if (date) body.appendChild(date);
      body.appendChild(title);
      a.classList.add("dk-ins-card");
      a.insertBefore(body, a.firstChild);
      a.insertBefore(media, body);
    });
  });

  /* ---------- insights: year filter + show more ---------- */
  document.querySelectorAll("[data-insights]").forEach(function (box) {
    var list = box.querySelector(".dk-talks");
    var items = Array.prototype.slice.call(list.children);
    // var step = +box.getAttribute("data-insights") || 10;
    // (2.40.0) photo cards sit three to a row: show them in full rows of 9
    var step = list.classList.contains("dk-ins-grid") ? 9 : (+box.getAttribute("data-insights") || 10);
    var yearBtns = Array.prototype.slice.call(box.querySelectorAll(".dk-years button"));
    var more = box.querySelector("[data-more]");
    var count = box.querySelector(".dk-count");
    var year = "all", shown = step;

    function render() {
      var match = items.filter(function (li) { return year === "all" || li.dataset.year === year; });
      items.forEach(function (li) { li.hidden = true; });
      match.slice(0, shown).forEach(function (li) { li.hidden = false; });
      var left = match.length - Math.min(shown, match.length);
      if (more) {
        more.hidden = left <= 0;
        // more.querySelector("span").textContent = "Show more (" + left + ")";
        more.querySelector("span").textContent = isZh() && langBox ? "显示更多（" + left + "）" : "Show more (" + left + ")";
      }
      // if (count) count.textContent = "· showing " + Math.min(shown, match.length) + " of " + match.length;
      if (count) count.textContent = isZh() && langBox ? "· 显示 " + Math.min(shown, match.length) + " / " + match.length : "· showing " + Math.min(shown, match.length) + " of " + match.length;
    }
    yearBtns.forEach(function (b) {
      b.addEventListener("click", function () {
        year = b.dataset.year;
        shown = step;
        yearBtns.forEach(function (x) { x.setAttribute("aria-pressed", String(x === b)); });
        render();
      });
    });
    if (more) more.addEventListener("click", function () { shown += step * 2; render(); });
    render();
    langHooks.push(render);
  });
})();
