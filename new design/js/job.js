/* =========================================================
   SKRINE — Open role (job.html?j=<slug>)
   - Role header, sections, sticky "Apply" card
   - Three-step application form: data protection consent,
     your details + CV upload, review & submit.
     On WordPress (window.SKRINE_FORMS set by the theme) the application and CV are sent
     to the site, saved and emailed; on the static site it only shows the confirmation.
   - Each role is applied for by the online form or by email (applyBy; without it, as usual for
     the group: Lawyer roles by email), and can be closed (closed: shown, marked "Applications
     closed", nothing to apply with)
   - Other open roles
   Data: js/jobs-data.js (in WordPress: Jobs in wp-admin)
   ========================================================= */
(function () {
  "use strict";

  var A = window.SkrineArticle;
  var JOBS = window.SKRINE_JOBS || [];
  var el = A.el;

  var slug = new URLSearchParams(location.search).get("j") || "";
  var J = JOBS.filter(function (j) { return j.slug === slug; })[0];
  if (!J) {
    document.querySelectorAll(".ar-crumbs, .jb-head, .jb-layout, .jb-apply").forEach(function (n) { n.hidden = true; });
    document.getElementById("arMissing").hidden = false;
    return;
  }
  document.title = J.title + " | Careers | Skrine";

  /* ---------- header ---------- */
  var place = /damansara/i.test(J.location) ? "Damansara Heights, Kuala Lumpur" : J.location;
  var type = J.group === "Pupil" ? "Pupillage" : "Full-time";
  document.getElementById("jbCrumb").textContent = J.title;
  document.getElementById("jbGroup").textContent = J.group;
  if (J.closed) {
    var shut = el("span", "alert-tag jb-closed-tag", "Applications closed");
    document.getElementById("jbGroup").parentNode.appendChild(shut);
  }
  document.getElementById("jbTitle").textContent = J.title;
  var meta = document.getElementById("jbMeta");
  [["fa-solid fa-location-dot", place], ["fa-regular fa-clock", type], ["fa-solid fa-briefcase", J.group === "Office Support" ? "Office Support" : "Legal"]].forEach(function (m) {
    var li = el("li");
    li.appendChild(A.icon(m[0]));
    li.appendChild(document.createTextNode(" " + m[1]));
    meta.appendChild(li);
  });
  var intro = document.getElementById("jbIntro");
  J.intro.forEach(function (t) { intro.appendChild(el("p", null, t)); });

  /* ---------- sections ---------- */
  var ICON = [
    [/role|description|practice/i, "fa-solid fa-scale-balanced"],
    [/qualif/i, "fa-solid fa-graduation-cap"],
    [/essential|requirement/i, "fa-solid fa-list-check"],
    [/remuneration|salary/i, "fa-solid fa-sack-dollar"],
    [/get|offer|benefit/i, "fa-solid fa-gift"],
  ];
  var body = document.getElementById("jbBody");
  J.sections.forEach(function (s) {
    var sec = el("section", "jb-section reveal");
    var h = el("h2", "jb-section-title");
    var ic = (ICON.filter(function (x) { return x[0].test(s.heading); })[0] || [0, "fa-solid fa-circle-info"])[1];
    h.appendChild(el("span", "jb-section-icon")).appendChild(A.icon(ic));
    h.appendChild(document.createTextNode(s.heading));
    sec.appendChild(h);
    var ul = el("ul", "jb-list");
    s.items.forEach(function (t) {
      // "- Debt Recovery" style lines are sub-points of the line before
      var sub = /^[-–]\s*/.test(t);
      ul.appendChild(el("li", sub ? "jb-sub" : null, t.replace(/^[-–]\s*/, "")));
    });
    sec.appendChild(ul);
    body.appendChild(sec);
    window.SkrineFX && window.SkrineFX.observeReveal(sec);
  });

  /* ---------- side card ---------- */
  document.getElementById("jbCardTitle").textContent = J.title;
  var facts = document.getElementById("jbCardFacts");
  // by email (candidates write to HR) or by the online form below; Lawyer roles by email unless set
  var byEmail = J.applyBy ? J.applyBy === "email" : J.group === "Lawyer";
  var hrEmail = J.applyEmail || "hr@skrine.com";
  var how = J.closed ? "Applications closed" : byEmail ? "Email " + hrEmail : "Online form below";
  [["Location", place], ["Type", type], [J.closed ? "Status" : "Apply by", how]].forEach(function (f) {
    var d = el("div");
    d.appendChild(el("dt", null, f[0]));
    d.appendChild(el("dd", null, f[1]));
    facts.appendChild(d);
  });
  A.share(J.title + " — Skrine");

  /* ---------- application form ---------- */
  document.getElementById("jbApplyRole").textContent = J.title;
  if (J.closed) {
    // closed: the card says so, points to the other roles, and there is nothing to apply with
    var card = document.querySelector(".jb-card");
    card.classList.add("is-closed");
    card.querySelector(".jb-card-eyebrow").textContent = "Applications closed";
    var shutBtn = card.querySelector(".jb-card-btn");
    shutBtn.href = "careers.html#join";
    shutBtn.className = "btn btn--outline jb-card-btn";
    shutBtn.textContent = "See open roles ";
    shutBtn.appendChild(A.icon("fa-solid fa-arrow-right"));
    var shutNote = card.querySelector(".jb-card-note");
    shutNote.textContent = J.closedNote || "Applications for this role are now closed.";
    card.insertBefore(shutNote, shutBtn);
    document.getElementById("apply").hidden = true;
  } else if (byEmail) {
    // the side card is the only apply point: its button emails HR, and the
    // Apply section below (form or email panel) is not shown at all
    var mail = "mailto:" + hrEmail + "?subject=" + encodeURIComponent("Application: " + J.title);
    var cardBtn = document.querySelector(".jb-card-btn");
    cardBtn.href = mail;
    cardBtn.textContent = "Email your application ";
    cardBtn.appendChild(A.icon("fa-regular fa-envelope"));
    document.getElementById("apply").hidden = true;
    // (earlier version: an email panel inside the Apply section)
    // document.getElementById("jbEmailAddr").href = mail;
    // document.getElementById("jbEmailBtn").href = mail;
    // document.querySelector(".jb-steps").hidden = true;
    // document.getElementById("jbForm").hidden = true;
    // document.getElementById("jbEmail").hidden = false;
  }
  if (J.group === "Pupil") document.getElementById("jbExpLabel").textContent = "Current stage";
  var form = document.getElementById("jbForm");
  var panes = form.querySelectorAll(".jb-pane");
  var pills = document.querySelectorAll(".jb-step-pill");
  var applyTop = document.getElementById("apply");

  function go(n) {
    panes.forEach(function (p) { p.classList.toggle("is-current", +p.dataset.pane === n); });
    pills.forEach(function (p) {
      var k = +p.dataset.step;
      p.classList.toggle("is-current", k === n);
      p.classList.toggle("is-done", k < n);
    });
    var r = applyTop.getBoundingClientRect();
    if (r.top < 0) window.scrollTo({ top: r.top + window.scrollY - 100, behavior: "smooth" });
    var first = form.querySelector('.jb-pane[data-pane="' + n + '"] input, .jb-pane[data-pane="' + n + '"] button');
    if (first) setTimeout(function () { first.focus({ preventScroll: true }); }, 300);
  }

  // step checks
  function okConsent() {
    var ok = document.getElementById("jbConsent").checked;
    document.getElementById("jbConsentErr").hidden = ok;
    return ok;
  }
  function okDetails() {
    var bad = 0;
    ["name", "email", "phone"].forEach(function (n) {
      var f = form.elements[n];
      var v = f.value.trim();
      var good = v && (n !== "email" || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v));
      f.closest(".jb-field").classList.toggle("is-invalid", !good);
      if (!good) bad++;
    });
    var hasCv = !!(cv.files && cv.files.length);
    drop.classList.toggle("is-invalid", !hasCv);
    if (!hasCv) bad++;
    document.getElementById("jbDetailsErr").hidden = !bad;
    return !bad;
  }

  form.addEventListener("click", function (e) {
    var next = e.target.closest("[data-next]");
    var back = e.target.closest("[data-back]");
    if (back) go(+back.dataset.back);
    if (!next) return;
    var to = +next.dataset.next;
    if (to === 2 && !okConsent()) return;
    if (to === 3) { if (!okDetails()) return; fillReview(); }
    go(to);
  });
  document.getElementById("jbConsent").addEventListener("change", okConsent);
  // clear a field's error as soon as it is filled in
  form.addEventListener("input", function (e) {
    var f = e.target.closest(".jb-field");
    if (f && e.target.value.trim()) f.classList.remove("is-invalid");
  });

  // CV: click or drag and drop; show the chosen file
  var drop = document.getElementById("jbDrop");
  var cv = document.getElementById("jbCv");
  var cvName = document.getElementById("jbCvName");
  function showFile() {
    var f = cv.files && cv.files[0];
    cvName.hidden = !f;
    drop.classList.toggle("has-file", !!f);
    if (f) {
      cvName.textContent = "";
      cvName.appendChild(A.icon("fa-regular fa-file-lines"));
      cvName.appendChild(document.createTextNode(" " + f.name + " · " + Math.max(1, Math.round(f.size / 1024)) + " KB"));
      drop.classList.remove("is-invalid");
    }
  }
  cv.addEventListener("change", showFile);
  ["dragenter", "dragover"].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add("is-over"); }); });
  ["dragleave", "drop"].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.remove("is-over"); }); });
  drop.addEventListener("drop", function (e) {
    e.preventDefault();
    if (e.dataTransfer.files.length) { cv.files = e.dataTransfer.files; showFile(); }
  });

  function fillReview() {
    var rv = document.getElementById("jbReview");
    rv.textContent = "";
    [["Role", J.title], ["Full name", form.elements.name.value], ["Email", form.elements.email.value], ["Phone", form.elements.phone.value],
      [document.getElementById("jbExpLabel").textContent, form.elements.experience.value || "—"], ["Current position", form.elements.current.value || "—"],
      ["CV", cv.files[0] ? cv.files[0].name : "—"], ["Cover note", form.elements.note.value || "—"]]
      .forEach(function (r) {
        var d = el("div");
        d.appendChild(el("dt", null, r[0]));
        d.appendChild(el("dd", null, r[1]));
        rv.appendChild(d);
      });
  }

  function showDone() {
    document.getElementById("jbDoneName").textContent = form.elements.name.value.trim().split(/\s+/)[0];
    document.getElementById("jbDoneRole").textContent = J.title;
    form.hidden = true;
    document.querySelector(".jb-steps").hidden = true;
    var done = document.getElementById("jbDone");
    done.hidden = false;
    done.focus();
  }

  // sending (WordPress): a hidden field people never fill in, and how long the form was open, keep spam out
  var CFG = window.SKRINE_FORMS;
  var opened = Date.now();
  var sendErr = null;
  if (CFG && CFG.apply) {
    var trap = el("input");
    trap.type = "text"; trap.name = "website"; trap.tabIndex = -1; trap.autocomplete = "off";
    trap.setAttribute("aria-hidden", "true");
    trap.style.cssText = "position:absolute;left:-9999px;width:1px;height:1px;opacity:0";
    form.appendChild(trap);
    sendErr = el("p", "jb-error");
    sendErr.hidden = true;
    sendErr.setAttribute("role", "alert");
    var lastActions = form.querySelector('.jb-pane[data-pane="3"] .jb-actions');
    lastActions.parentNode.insertBefore(sendErr, lastActions);
    // spam protection (reCAPTCHA v3, js/forms.js): Google's script with the page, when the site has keys
    // if (window.SkrineForms) window.SkrineForms.recaptchaLoad(function () {});
    // (and Google's notice under "Submit application", instead of its floating badge)
    if (window.SkrineForms) {
      window.SkrineForms.recaptchaLoad(function () {});
      if (window.SkrineForms.notice) window.SkrineForms.notice(form);
    }
  }
  // 2.43.0: while the website's email isn't set up, say so as soon as the page opens (not only at Submit):
  // a notice at the top of the form with the role's address, the steps and form greyed out (js/forms.js)
  if (CFG && CFG.apply && !J.closed && !byEmail && window.SkrineForms && window.SkrineForms.pausedForm &&
      window.SkrineForms.pausedTo("skrine_apply")) {
    window.SkrineForms.pausedForm(form, J.applyEmail || window.SkrineForms.pausedTo("skrine_apply"),
      "Online applications are temporarily unavailable. Please email your application, with your CV attached, to",
      "Job application: " + J.title,
      "Role: " + J.title + "\n\n(Please attach your CV to this email.)",
      [document.querySelector(".jb-steps")]);
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    if (!CFG || !CFG.apply) { showDone(); return; }
    // 2.42.0: while the website's email isn't set up (Skrine → Email & forms), nothing is sent: the candidate
    // is asked to email this role's address (J.applyEmail, as for roles applied for by email) with the CV
    var SF = window.SkrineForms;
    if (SF && SF.pausedTo && SF.pausedTo("skrine_apply")) {
      var who = form.elements.name ? String(form.elements.name.value || "").trim() : "";
      SF.pausedNote(sendErr, J.applyEmail || SF.pausedTo("skrine_apply"),
        "Online applications are temporarily unavailable. Please email your application, with your CV attached, to",
        "Job application: " + J.title + (who ? " — " + who : ""),
        "Role: " + J.title + "\n" + SF.typed(form).join("\n") + "\n\n(Please attach your CV to this email.)");
      return;
    }
    var btn = form.querySelector('button[type="submit"]');
    var label = btn.innerHTML;
    var data = new FormData(form);
    data.append("action", "skrine_apply");
    data.append("job", J.slug);
    data.append("role", J.title);
    data.append("consent", document.getElementById("jbConsent").checked ? "1" : "");
    data.append("elapsed", String(Date.now() - opened));
    btn.disabled = true;
    btn.textContent = "Sending…";
    sendErr.hidden = true;
    function fail(msg) {
      btn.disabled = false;
      btn.innerHTML = label;
      sendErr.textContent = msg || "Sorry, your application could not be sent. Please check your connection and try again.";
      sendErr.hidden = false;
    }
    // fetch(CFG.apply, { method: "POST", body: data, credentials: "same-origin" })
    //   .then(function (r) { return r.json().catch(function () { return null; }); })
    //   .then(function (res) {
    //     if (res && res.success) showDone();
    //     else fail(res && res.data && res.data.message);
    //   })
    //   .catch(function () { fail(); });
    // (with the reCAPTCHA token, when the site has keys: js/forms.js, inc/recaptcha.php)
    function send(t) {
      if (t) data.append("recaptcha", t);
      fetch(CFG.apply, { method: "POST", body: data, credentials: "same-origin" })
        .then(function (r) { return r.json().catch(function () { return null; }); })
        .then(function (res) {
          if (res && res.success) showDone();
          else fail(res && res.data && res.data.message);
        })
        .catch(function () { fail(); });
    }
    if (window.SkrineForms) window.SkrineForms.token("skrine_apply", send);
    else send("");
  });

  /* ---------- other roles ---------- */
  var others = JOBS.filter(function (j) { return j.slug !== slug; });
  var list = document.getElementById("jbMoreList");
  others.forEach(function (j) {
    var li = el("li");
    var a = el("a", "jb-more-item");
    a.href = "job.html?j=" + encodeURIComponent(j.slug);
    a.appendChild(el("span", "jb-more-group", j.group + (j.closed ? " · Applications closed" : "")));
    a.appendChild(el("span", "jb-more-title", j.title));
    a.appendChild(A.icon("fa-solid fa-arrow-right jb-more-go"));
    li.appendChild(a);
    list.appendChild(li);
  });
  if (others.length) document.getElementById("jbMore").hidden = false;
})();
