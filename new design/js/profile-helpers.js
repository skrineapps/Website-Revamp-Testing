/* =========================================================
   SKRINE — rules for the profile page (profile.html)
   - SkrineProfile.givenName(name): the name a person goes by, for
     "About <given name>". Malaysian names vary (Western first name,
     Chinese surname-first, Malay/Indian), so it is listed per person;
     anyone not listed falls back to the first word.
   - SkrineProfile.shortOverview(paragraphs): the opening of the bio,
     enough paragraphs to reach ~40 words, at most two.
   - SkrineProfile.TOP_MATTERS: how many selected matters show before "Show more".
   ========================================================= */
window.SkrineProfile = (function () {
  "use strict";
  var GIVEN = {
    "Alyshea Low Khye Lyn": "Alyshea",
    "Ashok Kumar Mahadev Ranai": "Ashok",
    "Aufa Radzi": "Aufa",
    "Brenda Chan": "Brenda",
    "Charmayne Ong Poh Yin": "Charmayne",
    "Chen Kah Leng": "Kah Leng",
    "Chin Yoong Chong": "Yoong Chong",
    "Claudia Cheah Pek Yee": "Claudia",
    "Engy Tan": "Engy",
    "Fariz Abdul Aziz": "Fariz",
    "Foo Siew Li": "Siew Li",
    "Gooi Yang Shuh": "Yang Shuh",
    "Ivan Loo": "Ivan",
    "Jesy Ooi": "Jesy",
    "Jillian Chia Yan Ping": "Jillian",
    "Joshua Teoh Beni Chris": "Joshua",
    "Kailash Kalaiarasu": "Kailash",
    "Kok Chee Kheong": "Chee Kheong",
    "Kuek Pei Yee": "Pei Yee",
    "Lee Ai Hsian": "Ai Hsian",
    "Lee Tatt Boon": "Tatt Boon",
    "Leela Devi Baskaran": "Leela",
    "Lim Koon Huan": "Koon Huan",
    "Loo Peh Fern": "Peh Fern",
    "Loshini Ramarmuty": "Loshini",
    "Louise Jacqueline Azmi": "Louise",
    "Manshan Singh": "Manshan",
    "Melissa Long": "Melissa",
    "Mubashir Mansor": "Mubashir",
    "Muhammad Suhaib Ibrahim": "Suhaib",
    "Natalie Lim Yen Kuan": "Natalie",
    "Nimalan Devaraja": "Nimalan",
    "Phua Pao Yii": "Pao Yii",
    "Preetha Pillai": "Preetha",
    "Rachel Chiah": "Rachel",
    "Ratha Govindasamy": "Ratha",
    "Richard Khoo Boo Hin": "Richard",
    "Sara Lau": "Sara",
    "Selvamalar Alagaratnam": "Selvamalar",
    "Sharon Chong Tze Ying": "Sharon",
    "Sheba Gumis": "Sheba",
    "Tan Shi Wen": "Shi Wen",
    "Tan Sri Dato’ V.C. George": "Tan Sri V.C. George",
    "Tan Wei Liang": "Wei Liang",
    "Tan Wei Xian": "Wei Xian",
    "Tatvaruban Subramaniam": "Tatvaruban",
    "Teh Hong Koon": "Hong Koon",
    "To' Puan Janet Looi": "Janet",
    "Trevor Jason Mark Padasian": "Trevor",
    "Vijay Raj": "Vijay",
    "Wong Chee Lin": "Chee Lin"
  };
  function givenName(name) {
    if (GIVEN[name]) return GIVEN[name];
    var n = String(name || "").replace(/^(To'|Tan Sri|Dato'?|Datin|Datuk|Dr\.?)\s+/i, "");
    return n.split(/\s+/)[0] || name;
  }
  function shortOverview(paras) {
    var out = [], words = 0;
    for (var i = 0; i < paras.length && out.length < 2; i++) {
      if (words >= 40) break;
      out.push(paras[i]);
      words += paras[i].split(/\s+/).length;
    }
    return out;
  }
  /* ---------- panel memberships (2.41.21) ----------
     A Credentials line that mentions a "panel" (arbitration centres, disciplinary boards…) is a
     panel membership: parsePanel() reads it as { role, org, abbr, note }, e.g.
       "Panel Arbitrator, AIAC"                     → Panel Arbitrator · Asian International Arbitration Centre · AIAC
       "Member, Panel of Conciliators …, ICSID (1990-1996)" → Panel of Conciliators … · ICSID · note 1990-1996
     splitPanels() takes them out of the Credentials groups (a sub-point goes with its item).
     In WordPress the panels are their own list on the person (inc/content-types.php "panels"); the
     theme's build and update use these same rules once to move existing lines into that list. */
  var PANEL_ORGS = {
    AIAC: "Asian International Arbitration Centre",
    SIAC: "Singapore International Arbitration Centre",
    HKIAC: "Hong Kong International Arbitration Centre",
    ICC: "International Chamber of Commerce",
    ICSID: "International Centre for Settlement of Investment Disputes",
    THAC: "Thailand Arbitration Center",
    SIDREC: "Securities Industry Dispute Resolution Center",
    KCAB: "Korean Commercial Arbitration Board",
    LCIA: "London Court of International Arbitration"
  };
  function isPanel(item) { return /\bpanel\b/i.test(item) && !/^\s*--/.test(item); }
  function parsePanel(item) {
    var txt = String(item).trim().replace(/\.\s*$/, ""), note = "", abbr = "", role, org, m;
    // a closing "(1990-1996)" / "(Current)": a note
    m = txt.match(/^(.+?)\s*\(([^()]*(?:\d|[a-z])[^()]*)\)\s*$/);
    if (m) { txt = m[1]; note = m[2]; }
    if ((m = txt.match(/^(Panel\s+[A-Z][a-z]+)(?:\s*,\s*|\s+of\s+|\s+)(.+)$/))) { role = m[1]; org = m[2]; }
    else if ((m = txt.match(/^[^,]+,\s*([^,]*\bPanel\b[^,]*),\s*(.+)$/i))) { role = m[1]; org = m[2]; }
    else { role = "Panel Member"; org = txt; }
    role = role.charAt(0).toUpperCase() + role.slice(1);
    if (PANEL_ORGS[org]) { abbr = org; org = PANEL_ORGS[org]; }   // short form only: give the full name
    else if ((m = org.match(/^(.+?)\s*\(([A-Z]{2,})\)\s*$/))) { org = m[1]; abbr = m[2]; }
    return { role: role, org: org, abbr: abbr, note: note };
  }
  function splitPanels(credentials) {
    var panels = [], seen = {};
    var rest = (credentials || []).map(function (c) {
      var moved = false;
      var keep = (c.items || []).filter(function (it) {
        if (/^\s*--/.test(it)) return !moved;   // a sub-point goes where its item goes
        moved = isPanel(it);
        if (moved) {
          var p = parsePanel(it), k = [p.role, p.org, p.abbr, p.note].join("|");
          if (!seen[k]) { seen[k] = 1; panels.push(p); }
        }
        return !moved;
      });
      return { heading: c.heading, items: keep };
    }).filter(function (c) { return c.items.length; });
    return { credentials: rest, panels: panels };
  }

  // return { givenName: givenName, shortOverview: shortOverview, TOP_MATTERS: 3 };
  return { givenName: givenName, shortOverview: shortOverview, TOP_MATTERS: 3, PANEL_ORGS: PANEL_ORGS, isPanel: isPanel, parsePanel: parsePanel, splitPanels: splitPanels };
})();
