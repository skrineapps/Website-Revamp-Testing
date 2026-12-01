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

   Use:  SkrineForms.wire(form, { action: "skrine_subscribe", onDone: fn, errorEl: el })
   ========================================================= */
(function () {
  "use strict";

  function trap(form) {
    if (form.querySelector('input[name="website"]')) return;
    var t = document.createElement("input");
    t.type = "text"; t.name = "website"; t.tabIndex = -1; t.autocomplete = "off";
    t.setAttribute("aria-hidden", "true");
    t.style.cssText = "position:absolute;left:-9999px;width:1px;height:1px;opacity:0";
    form.appendChild(t);
  }

  function wire(form, opts) {
    if (!form) return;
    var CFG = window.SKRINE_FORMS || null;
    var live = !!(CFG && CFG.ajax);
    var opened = Date.now();
    var err = opts.errorEl || null;
    if (live) trap(form);

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      // the browser's own checks (required fields, email format) first
      if (typeof form.reportValidity === "function" && !form.reportValidity()) return;
      if (!live) { opts.onDone && opts.onDone({ preview: true }); return; }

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
      fetch(CFG.ajax, { method: "POST", body: data, credentials: "same-origin" })
        .then(function (r) { return r.json().catch(function () { return null; }); })
        .then(function (res) {
          if (res && res.success) opts.onDone && opts.onDone(res.data || {});
          else fail(res && res.data && res.data.message);
        })
        .catch(function () { fail(); });
    });
  }

  window.SkrineForms = { wire: wire };
})();
