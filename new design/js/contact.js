/* =========================================================
   SKRINE — Contact: the enquiry form
   Sent by js/forms.js. On WordPress it goes to the skrine_enquiry handler
   (wordpress-theme/src/inc/forms.php), which keeps a copy and emails the firm.
   On the static design nothing is sent and the thank-you message shows.
   Field names (name="") are what WordPress reads: name, email, phone, subject, message, pdpa.
   ========================================================= */
(function () {
  "use strict";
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
      done.textContent = "Thank you. Your enquiry has been sent and we will be in touch.";
      done.hidden = false;
      form.reset();
    }
  });
})();
