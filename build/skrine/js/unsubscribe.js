/* =========================================================
   SKRINE — Unsubscribe page (unsubscribe.html)
   - From the link in an email (unsubscribe.html?u=<key>): WordPress prints window.SKRINE_UNSUB
     = { key, email (partly hidden), done } (wordpress-theme/src/inc/subscribers.php); the page shows
     the address and unsubscribes with one button.
   - Without a link: the person enters their address and is emailed a link to confirm.
   Sent by js/forms.js (action skrine_unsubscribe). On the static design nothing is sent.
   ========================================================= */
(function () {
  "use strict";
  var form = document.getElementById("unsubForm");
  if (!form || !window.SkrineForms) return;
  var U = window.SKRINE_UNSUB || null;
  var done = document.getElementById("unsubDone");
  var sent = document.getElementById("unsubSent");
  var btn = document.getElementById("unsubBtn");

  function show(panel) {
    form.hidden = true;
    panel.hidden = false;
    panel.focus();
  }

  if (U && U.key) {
    if (U.done) { show(done); return; }
    // the address is known from the link: no typing, one button
    form.elements.key.value = U.key;
    document.getElementById("unsubEmail").textContent = U.email || "";
    document.getElementById("unsubWho").hidden = false;
    var field = document.getElementById("unsubField");
    field.querySelector("input").required = false;
    field.hidden = true;
    document.getElementById("unsubHelp").textContent = "You will stop receiving Skrine's legal updates at this address.";
    btn.innerHTML = 'Unsubscribe <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>';
  }

  window.SkrineForms.wire(form, {
    action: "skrine_unsubscribe",
    errorEl: document.getElementById("unsubError"),
    onDone: function (res) {
      show(res && res.done === "unsubscribed" ? done : sent);
    }
  });
})();
