/* =========================================================
   SKRINE — Subscribe page: sign-up for Skrine's legal updates by email
   Sent by js/forms.js. On WordPress it goes to the skrine_subscribe handler
   (wordpress-theme/src/inc/forms.php), which keeps the subscriber and emails the firm.
   Field names (name="") are what WordPress reads: first_name, last_name, company, email, pdpa.
   ========================================================= */
(function () {
  "use strict";
  var form = document.getElementById("subscribeForm");
  var done = document.getElementById("subscribeDone");
  var err = document.getElementById("subscribeError");
  if (!form || !done || !window.SkrineForms) return;
  window.SkrineForms.wire(form, {
    action: "skrine_subscribe",
    errorEl: err,
    // 2.42.0: while the website's email isn't set up (js/forms.js), Submit asks for an email instead
    paused: {
      lead: "Online sign-up is temporarily unavailable. To subscribe to our legal updates, please email",
      subject: "Subscribe to Skrine's legal updates",
      intro: "Please add me to Skrine's legal updates."
    },
    onDone: function () {
      form.hidden = true;
      done.hidden = false;
      done.focus();
    }
  });
})();
