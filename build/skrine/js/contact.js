/* =========================================================
   SKRINE — Contact: the enquiry form
   Sent by js/forms.js. On WordPress it goes to the skrine_enquiry handler
   (wordpress-theme/src/inc/forms.php), which keeps a copy and emails the firm.
   On the static design nothing is sent and the thank-you message shows.
   Field names (name="") are what WordPress reads: name, email, phone, subject, message, pdpa.
   The thank-you message: the form's data-done (set in Appearance → Customize → Contact Us), else DONE.
   ========================================================= */
(function () {
  "use strict";
  var DONE = "Thank you. Your enquiry has been sent and we will be in touch.";
  var form = document.getElementById("enquiryForm");
  var done = document.getElementById("formPreview");
  if (!form || !done || !window.SkrineForms) return;
  var err = document.createElement("p");
  err.className = "ct-error";
  err.setAttribute("role", "alert");
  err.hidden = true;
  done.parentNode.insertBefore(err, done);
  window.SkrineForms.wire(form, {
    action: "skrine_enquiry",
    errorEl: err,
    onDone: function () {
      // done.textContent = (form.getAttribute("data-done") || "").trim() || DONE;
      // (a WordPress shortcode left unfilled, e.g. "[skrine_contact_done]", is never shown: DONE instead)
      var said = (form.getAttribute("data-done") || "").trim();
      done.textContent = said && !/^\[[a-z0-9_ ="]+\]$/i.test(said) ? said : DONE;
      done.hidden = false;
      form.reset();
    }
  });
})();
