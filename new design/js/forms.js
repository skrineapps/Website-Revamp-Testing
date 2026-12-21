/* =========================================================
   SKRINE — sending the site's forms (Contact enquiry, Subscribe; more can be added)

   One place for how a form is sent, so the WordPress side only has to receive it.
   - On WordPress the theme prints window.SKRINE_FORMS = { ajax, nonce } (inc/forms.php).
     The form is posted to admin-ajax.php with:
       action   the WordPress handler (e.g. skrine_enquiry, skrine_subscribe)
       nonce    the security token from the theme
       elapsed  how long the form was open (ms): very fast = a bot
       website  a hidden field people never see: filled in = a bot
     plus the form's own fields (their name="" attributes are the field names WordPress reads).
     The reply is WordPress's JSON: { success: true } or { success: false, data: { message } }.
   - On the static design (no SKRINE_FORMS) nothing is sent: the form shows its done state,
     so the pages can be reviewed as they will look.
   - Spam protection (reCAPTCHA v3): when Skrine → Email & forms has the keys, SKRINE_FORMS.recaptcha holds the
     site key. Google's script is then loaded on the pages with a form, and each sending carries a fresh token
     ("recaptcha") that WordPress checks with Google (inc/recaptcha.php). No keys: nothing is loaded.
     Google's floating badge is hidden and its notice ("This site is protected by reCAPTCHA…") shows under
     the form's send button instead (notice(); Google's rule for hiding the badge).

   Use:  SkrineForms.wire(form, { action: "skrine_subscribe", onDone: fn, errorEl: el })
         SkrineForms.token("skrine_apply", function (token) { … })   (job.js; "" when off or unavailable)
   ========================================================= */
(function () {
  "use strict";

  /* ---------- reCAPTCHA v3: Google's script, loaded once, only when the site has keys ---------- */
  var rcWaiting = null;
  function recaptchaLoad(cb) {
    var CFG = window.SKRINE_FORMS || {};
    if (!CFG.recaptcha) { cb(false); return; }
    if (window.grecaptcha && window.grecaptcha.execute) { cb(true); return; }
    if (rcWaiting) { rcWaiting.push(cb); return; }
    rcWaiting = [cb];
    var s = document.createElement("script");
    s.src = "https://www.google.com/recaptcha/api.js?render=" + encodeURIComponent(CFG.recaptcha);
    s.async = true;
    function done(ok) { var w = rcWaiting || []; rcWaiting = null; w.forEach(function (f) { f(ok); }); }
    s.onload = function () { done(!!window.grecaptcha); };
    s.onerror = function () { done(false); };
    document.head.appendChild(s);
  }
  // a token for one sending (they last two minutes, so one is asked for at the moment of sending);
  // "" when the site has no keys or Google can't be reached (WordPress then decides)
  function token(action, cb) {
    var CFG = window.SKRINE_FORMS || {};
    if (!CFG.recaptcha) { cb(""); return; }
    var called = false;
    function once(t) { if (!called) { called = true; cb(t || ""); } }
    setTimeout(function () { once(""); }, 10000);
    recaptchaLoad(function (ok) {
      if (!ok) { once(""); return; }
      window.grecaptcha.ready(function () {
        // (an action name may only use letters, "/" and "_")
        window.grecaptcha.execute(CFG.recaptcha, { action: String(action).replace(/[^A-Za-z_\/]/g, "_") })
          .then(once, function () { once(""); });
      });
    });
  }

  /* Google's notice under the form's send button, in place of its floating badge (bottom right).
     Google allows hiding the badge only when this text shows in the form, so both happen here together,
     and only when the site has keys (no keys: no reCAPTCHA, no badge, no notice).
     The badge is hidden by css/style.css (html.sk-rc-quiet .grecaptcha-badge). */
  function notice(form) {
    var CFG = window.SKRINE_FORMS || {};
    if (!form || !CFG.recaptcha || form.querySelector(".sk-rc-notice")) return;
    var btns = form.querySelectorAll('button[type="submit"]');
    var btn = btns[btns.length - 1];
    var row = btn ? btn.parentNode : null;
    var p = document.createElement("p");
    p.className = "sk-rc-notice";
    p.innerHTML = 'This site is protected by reCAPTCHA and the Google ' +
      '<a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Privacy Policy</a> and ' +
      '<a href="https://policies.google.com/terms" target="_blank" rel="noopener">Terms of Service</a> apply.';
    if (row && row !== form) row.parentNode.insertBefore(p, row.nextSibling);
    else form.appendChild(p);
    document.documentElement.classList.add("sk-rc-quiet");
  }

  function trap(form) {
    if (form.querySelector('input[name="website"]')) return;
    var t = document.createElement("input");
    t.type = "text"; t.name = "website"; t.tabIndex = -1; t.autocomplete = "off";
    t.setAttribute("aria-hidden", "true");
    t.style.cssText = "position:absolute;left:-9999px;width:1px;height:1px;opacity:0";
    form.appendChild(t);
  }

  /* ---------- 2.42.0: "email us instead" while the website's email isn't set up ----------
     Skrine → Email & forms → "Email isn't set up yet" (inc/mail-settings.php) prints
     SKRINE_FORMS.paused = { skrine_enquiry: "address", skrine_subscribe: …, skrine_unsubscribe: …, skrine_apply: … }.
     Then Submit sends nothing: the form says to email that address, and the link opens the visitor's
     email app with what they typed already in it (so nothing has to be typed twice). */
  function pausedTo(action) {
    var CFG = window.SKRINE_FORMS || {};
    return CFG.ajax && CFG.paused && CFG.paused[action] ? String(CFG.paused[action]) : "";
  }
  // what the visitor typed, as lines for the email ("Name: …"); hidden, file and tick-box fields left out
  function typed(form) {
    var lines = [];
    Array.prototype.forEach.call(form.elements, function (f) {
      if (!f.name || f.name === "website" || f.name === "key" || /^(hidden|file|checkbox|radio|submit|button)$/.test(f.type)) return;
      var v = String(f.value || "").trim();
      if (!v) return;
      var label = f.labels && f.labels[0] ? f.labels[0].textContent.replace(/\s*\*\s*$/, "").trim() : "";
      lines.push((label || f.name.replace(/_/g, " ").replace(/^./, function (c) { return c.toUpperCase(); })) + ": " + v);
    });
    return lines;
  }
  // the message, with the address as a link that opens an email already filled in
  function pausedNote(el, to, lead, subject, body) {
    if (!el) return;
    var href = "mailto:" + to + "?subject=" + encodeURIComponent(subject || "") +
      "&body=" + encodeURIComponent(String(body || "").slice(0, 1500));
    el.textContent = "";
    el.appendChild(document.createTextNode(lead + " "));
    var a = document.createElement("a");
    a.href = href;
    a.textContent = to;
    el.appendChild(a);
    el.appendChild(document.createTextNode("."));
    el.hidden = false;
  }

  /* 2.43.0: say so as soon as the page opens, not only after Submit: a notice at the top of the form
     (the address, and an "Email us" button that opens an email already addressed), and the form below
     greyed out and not typeable, so nobody fills it in for nothing (css/style.css .sk-paused) */
  function pausedForm(form, to, lead, subject, body, before) {
    if (!form || !to || form.querySelector(".sk-paused")) return;
    var href = "mailto:" + to + "?subject=" + encodeURIComponent(subject || "") +
      (body ? "&body=" + encodeURIComponent(body) : "");
    var box = document.createElement("div");
    box.className = "sk-paused";
    box.setAttribute("role", "status");
    var p = document.createElement("p");
    p.appendChild(document.createTextNode(lead + " "));
    var a = document.createElement("a");
    a.href = href;
    a.textContent = to;
    p.appendChild(a);
    p.appendChild(document.createTextNode("."));
    var btn = document.createElement("a");
    btn.className = "btn btn--solid sk-paused-btn";
    btn.href = href;
    btn.innerHTML = '<i class="fa-regular fa-envelope" aria-hidden="true"></i> Email us';
    box.appendChild(p);
    box.appendChild(btn);
    form.insertBefore(box, form.firstChild);
    form.classList.add("sk-paused-form");
    Array.prototype.forEach.call(form.elements, function (f) { f.disabled = true; });
    (before || []).forEach(function (el) { if (el) el.classList.add("sk-paused-dim"); });
  }

  function wire(form, opts) {
    if (!form) return;
    var CFG = window.SKRINE_FORMS || null;
    var live = !!(CFG && CFG.ajax);
    var opened = Date.now();
    var err = opts.errorEl || null;
    if (live) trap(form);
    // (Google's script loads with the page, so its badge shows and sending isn't held up)
    if (live) recaptchaLoad(function () {});
    // (and Google's notice under the send button, instead of the badge)
    if (live) notice(form);
    // 2.43.0: email not set up yet: the notice shows straight away and the form is greyed out
    var pto = live ? pausedTo(opts.action) : "";
    if (pto && !(opts.notPaused && opts.notPaused())) {
      var pp = opts.paused || {};
      pausedForm(form, pto,
        pp.lead || "Our online form is temporarily unavailable. Please email us at",
        (typeof pp.subject === "function" ? "" : pp.subject) || "Website enquiry",
        pp.intro || "");
    }

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      // the browser's own checks (required fields, email format) first
      if (typeof form.reportValidity === "function" && !form.reportValidity()) return;
      if (!live) { opts.onDone && opts.onDone({ preview: true }); return; }
      // 2.42.0: email not set up yet: nothing is sent, the visitor is asked to email instead
      var to = pausedTo(opts.action);
      if (to && !(opts.notPaused && opts.notPaused())) {
        var p = opts.paused || {};
        pausedNote(err, to,
          p.lead || "Our online form is temporarily unavailable. Please email us at",
          (typeof p.subject === "function" ? p.subject(form) : p.subject) || "Website enquiry",
          (p.intro ? p.intro + "\n\n" : "") + typed(form).join("\n"));
        return;
      }

      var btn = form.querySelector('button[type="submit"]');
      var label = btn ? btn.innerHTML : "";
      var data = new FormData(form);
      data.append("action", opts.action);
      if (CFG.nonce) data.append("nonce", CFG.nonce);
      data.append("elapsed", String(Date.now() - opened));
      if (btn) { btn.disabled = true; btn.textContent = "Sending…"; }
      if (err) err.hidden = true;

      function fail(msg) {
        if (btn) { btn.disabled = false; btn.innerHTML = label; }
        if (err) {
          err.textContent = msg || "Sorry, this could not be sent. Please check your connection and try again.";
          err.hidden = false;
        }
      }
      // fetch(CFG.ajax, { method: "POST", body: data, credentials: "same-origin" })
      //   .then(function (r) { return r.json().catch(function () { return null; }); })
      //   .then(function (res) {
      //     if (res && res.success) opts.onDone && opts.onDone(res.data || {});
      //     else fail(res && res.data && res.data.message);
      //   })
      //   .catch(function () { fail(); });
      // (with the reCAPTCHA token, when the site has keys)
      token(opts.action, function (t) {
        if (t) data.append("recaptcha", t);
        fetch(CFG.ajax, { method: "POST", body: data, credentials: "same-origin" })
          .then(function (r) { return r.json().catch(function () { return null; }); })
          .then(function (res) {
            if (res && res.success) opts.onDone && opts.onDone(res.data || {});
            else fail(res && res.data && res.data.message);
          })
          .catch(function () { fail(); });
      });
    });
  }

  // window.SkrineForms = { wire: wire };
  // window.SkrineForms = { wire: wire, token: token, recaptchaLoad: recaptchaLoad };
  // window.SkrineForms = { wire: wire, token: token, recaptchaLoad: recaptchaLoad, notice: notice };
  // window.SkrineForms = { wire: wire, token: token, recaptchaLoad: recaptchaLoad, notice: notice,
  //   pausedTo: pausedTo, pausedNote: pausedNote, typed: typed };
  window.SkrineForms = { wire: wire, token: token, recaptchaLoad: recaptchaLoad, notice: notice,
    pausedTo: pausedTo, pausedNote: pausedNote, typed: typed, pausedForm: pausedForm };
})();
