// Practice areas for WordPress (used by build.js).
// Reads the design's practice data and returns
//   seeds: one Practice Area post per practice area (Skrine → Import), with every field filled in so the
//          pages look exactly as they do now: overview, Our Work, key contacts, accolades (the quotes band),
//          recognition, selected matters, the insight classification, and the disputes side
//   base:  what is not (yet) a Practice Area post: sectors, the disputes pages under sectors and under
//          Dispute Resolution, and the Dispute Resolution list -> content/practice-base.json
// The lookup tables inside js/capabilities-v2.js (REC_KEY, MATTER_AREAS, INSIGHT_KEYS) are read from it,
// so the seeds always match what the design shows.
"use strict";
const fs = require("fs");
const path = require("path");
const vm = require("vm");

module.exports = function practiceSeed(ND) {
  const W = {};
  vm.runInNewContext(fs.readFileSync(path.join(ND, "js/practice-data-v2.js"), "utf8") + fs.readFileSync(path.join(ND, "js/practice-recognition.js"), "utf8"), { window: W });
  const D = W.SKRINE_CAPABILITIES_V2, REC = W.SKRINE_PRACTICE_RECOGNITION || {};
  // (2.25.0) the Dec 2026 directory testimonials, by practice / sector slug (js/testimonials-data.js)
  vm.runInNewContext(fs.readFileSync(path.join(ND, "js/testimonials-data.js"), "utf8"), { window: W });
  const TP = (W.SKRINE_TESTIMONIALS || {}).practices || {};
  // (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
  // // Common questions: the drafts in js/practice-faq.js, imported switched off (faq_show) until a lawyer checks them
  // const FW = {};
  // vm.runInNewContext(fs.readFileSync(path.join(ND, "js/practice-faq.js"), "utf8"), { window: FW });
  // const FAQ = FW.SKRINE_PRACTICE_FAQ || {};
  // // "## Question" then the answer; a blank line between questions (inc/data.php skrine_sections)
  // const faqText = (list) => (list || []).map((x) => "## " + x.q + "\n" + x.a).join("\n\n");
  const js = fs.readFileSync(path.join(ND, "js/capabilities-v2.js"), "utf8").replace(/\r\n/g, "\n");
  const table = (name) => {
    const i = js.indexOf("var " + name + " = {");
    if (i < 0) throw new Error("capabilities-v2.js: " + name + " not found");
    const src = js.slice(js.indexOf("{", i), js.indexOf("\n  };", i) + 4);
    return vm.runInNewContext("(" + src + ")");
  };
  const REC_KEY = table("REC_KEY"), MATTER_AREAS = table("MATTER_AREAS"), INSIGHT_KEYS = table("INSIGHT_KEYS");

  // same rules as capabilities-v2.js
  const REC_GROUP = /^(recognition|rankings?|awards? (and|&) rankings?)$/i;
  const parseRanking = (t) => {
    const m = String(t).match(/^([^:]+):\s*(?:ranked,?\s*)?([^;]*?)(?:;\s*(.+))?\.?$/);
    return m ? { dir: m[1].trim(), area: m[2].trim(), tier: (m[3] || "").trim() } : { dir: String(t), area: "", tier: "" };
  };
  const recItems = (groups, key) => {
    const r = [];
    groups.forEach((g) => { if (g.title && REC_GROUP.test(g.title)) g.items.forEach((t) => r.push(parseRanking(t))); });
    if (r.length) return r;
    return (((key && REC[key]) || {}).directories || []).map((d) => ({ dir: d, area: "", tier: "" }));
  };
  // one ranking per line, read back by parseRanking
  const rankingLine = (r) => (r.area || r.tier ? `${r.dir}: ${r.area}${r.tier ? "; " + r.tier : ""}` : r.dir);
  const workGroups = (groups) => groups.filter((g) => !(g.title && REC_GROUP.test(g.title)));
  // "## Heading" then one item per line; a blank line between groups (inc/data.php skrine_sections)
  const sections = (groups) => groups.map((g) => (g.title ? "## " + g.title + (g.items.length ? "\n" : "") : "") + g.items.join("\n")).join("\n\n");
  const quotes = (list) => (list || []).map((q) => q.quote + "\n— " + q.source).join("\n\n");
  const lines = (a) => (a || []).join("\n");
  const reSrc = (re) => (re ? re.source : "");
  // const LIT_QUOTES = quotes((REC["litigation-and-arbitration"] || {}).quotes);
  const LIT_QUOTES = TP["dispute-resolution"] ? quotes(TP["dispute-resolution"]) : quotes((REC["litigation-and-arbitration"] || {}).quotes);

  const seeds = D.practices.map((p, i) => {
    const key = REC_KEY[p.slug];
    const ik = INSIGHT_KEYS[p.slug] || [[], []];
    const meta = {
      kind: p.kind || "practice",
      intro: lines(p.intro),
      intro_note: p.introNote || "",
      contacts: lines(p.contacts),
      contacts_note: p.contactsNote || "",
      groups: sections(workGroups(p.groups || [])),
      // quotes: quotes(key && REC[key] ? REC[key].quotes : []),
      // quotes: TP[p.slug] ? quotes(TP[p.slug]) : quotes(key && REC[key] ? REC[key].quotes : []),
      // (Dec 2026) a page listed in testimonials-data.js uses only its own list (an empty list: no quotes yet)
      quotes: p.slug in TP ? quotes(TP[p.slug]) : quotes(key && REC[key] ? REC[key].quotes : []),
      recognition: lines(recItems(p.groups || [], key).map(rankingLine)),
      matters: lines(p.matters),
      matters_mode: p.matters && p.matters.length ? "own" : "auto",
      matters_hide: "",
      matter_match: reSrc(MATTER_AREAS[p.slug]),
      insight_labels: lines(ik[0]),
      insight_topics: lines(ik[1]),
      insights_add: "",
      insights_hide: "",
      img: p.img || "",
      has_disputes: "",
      // (2.14.1: Common Questions taken out of the theme; they stay in the mock-up, js/practice-faq.js)
      // faq: faqText(FAQ[p.slug]),
      // faq_show: "",
    };
    const X = p.disputes && D.disputes[p.disputes];
    if (X) {
      const dk = INSIGHT_KEYS[X.slug] || [[], []];
      Object.assign(meta, {
        has_disputes: "1",
        d_slug: X.slug,
        d_title: X.title,
        d_intro: lines(X.intro),
        d_intro_note: X.introNote || "",
        d_contacts: lines(X.contacts),
        d_contacts_note: X.contactsNote || "",
        d_groups: sections(workGroups(X.groups || [])),
        d_recognition: lines(recItems(X.groups || [], "litigation-and-arbitration").map(rankingLine)),
        d_matters: lines(X.matters),
        d_matters_mode: X.matters && X.matters.length ? "own" : "auto",
        d_matters_hide: "",
        d_matter_match: reSrc(MATTER_AREAS[X.slug] || MATTER_AREAS[p.slug]),
        d_insight_labels: lines(dk[0]),
        d_insight_topics: lines(dk[1]),
        d_insights_add: "",
        d_insights_hide: "",
        d_img: X.img || "",
        // disputes pages show the dispute resolution quotes (capabilities-v2.js heroFor)
        // d_quotes: LIT_QUOTES,
        // (Dec 2026) the disputes side's own quotes when it has some (testimonials-data.js), never the advisory ones
        d_quotes: X.slug in TP ? quotes(TP[X.slug]) : LIT_QUOTES,
      });
    }
    // Dispute Resolution: its Areas of Dispute list, as rows ("Opens": disputes:<address> / area:<address> / pending)
    if (p.kind === "hub") {
      meta.dr_list = JSON.stringify(D.drList.map((r) => ({
        label: r.label, target: r.disputes ? "disputes:" + r.disputes : r.area ? "area:" + r.area : "pending", preview: "", tags: "",
      })));
    }
    return { key: p.slug, slug: p.slug, title: p.title, order: i, meta };
  });

  // // disputes pages that belong to a practice area now live in that Practice Area post
  // const practiceSlugs = new Set(D.practices.filter((p) => p.kind !== "hub").map((p) => p.slug));
  // const disputes = {};
  // for (const [k, x] of Object.entries(D.disputes)) if (!(x.parentType === "practice" && practiceSlugs.has(x.parent))) disputes[k] = x;
  // return { seeds, base: { sectors: D.sectors, disputes, drList: D.drList } };

  // the other disputes pages (under Dispute Resolution, e.g. Civil; under a sector, e.g. Aviation) become
  // Practice Area posts of the type "Area of dispute"
  const practiceSlugs = new Set(D.practices.filter((p) => p.kind !== "hub").map((p) => p.slug));
  // (the ones under a sector are now that sector's disputes side: sectorSeeds below)
  // Object.values(D.disputes).filter((x) => !(x.parentType === "practice" && practiceSlugs.has(x.parent))).forEach((X) => {
  Object.values(D.disputes).filter((x) => !(x.parentType === "practice" && practiceSlugs.has(x.parent)) && x.parentType !== "sector").forEach((X) => {
    const dk = INSIGHT_KEYS[X.slug] || [[], []];
    seeds.push({
      key: X.slug, slug: X.slug, title: X.title, order: seeds.length,
      meta: {
        kind: "dispute-area",
        belongs_to: X.parentType === "sector" ? "sector:" + X.parent : "dispute-resolution",
        img: X.img || "",
        quotes: LIT_QUOTES,
        intro: lines(X.intro), intro_note: X.introNote || "",
        contacts: lines(X.contacts), contacts_note: X.contactsNote || "",
        groups: sections(workGroups(X.groups || [])),
        recognition: lines(recItems(X.groups || [], "litigation-and-arbitration").map(rankingLine)),
        matters: lines(X.matters), matters_mode: X.matters && X.matters.length ? "own" : "auto", matters_hide: "",
        matter_match: reSrc(MATTER_AREAS[X.slug] || MATTER_AREAS[X.parent]),
        insight_labels: lines(dk[0]), insight_topics: lines(dk[1]), insights_add: "", insights_hide: "",
        has_disputes: "",
      },
    });
  });
  // sectors: one Sector post each (wp-admin → Sectors). A sector's disputes side: its own disputes page
  // (Aviation, Maritime: the full disputes fields), or only its disputes lawyers (Automotive)
  const sectorSeeds = D.sectors.map((S, i) => {
    const meta = {
      img: S.img || "", intro: lines(S.intro), contacts: lines(S.contacts), groups: sections(S.groups || []),
      related_add: "", related_hide: "", has_disputes: "",
      // (2.25.0) the sector's directory testimonials (the quotes band under its photo)
      quotes: quotes(TP[S.slug]),
    };
    const X = S.disputes && D.disputes[S.disputes];
    if (X) {
      const dk = INSIGHT_KEYS[X.slug] || [[], []];
      Object.assign(meta, {
        // has_disputes: "1", d_slug: X.slug, d_title: X.title, d_img: X.img || "", d_quotes: LIT_QUOTES,
        // (2.34.10) a sector disputes page with its own quotes (e.g. Maritime) keeps them; others: Dispute Resolution's
        has_disputes: "1", d_slug: X.slug, d_title: X.title, d_img: X.img || "", d_quotes: X.slug in TP ? quotes(TP[X.slug]) : LIT_QUOTES,
        d_intro: lines(X.intro), d_intro_note: X.introNote || "",
        d_contacts: lines(X.contacts), d_contacts_note: X.contactsNote || "",
        d_groups: sections(workGroups(X.groups || [])),
        d_recognition: lines(recItems(X.groups || [], "litigation-and-arbitration").map(rankingLine)),
        d_matters: lines(X.matters), d_matters_mode: X.matters && X.matters.length ? "own" : "auto", d_matters_hide: "",
        d_matter_match: reSrc(MATTER_AREAS[X.slug] || MATTER_AREAS[X.parent]),
        d_insight_labels: lines(dk[0]), d_insight_topics: lines(dk[1]), d_insights_add: "", d_insights_hide: "",
      });
    } else if (S.disputesContacts && S.disputesContacts.length) {
      Object.assign(meta, { has_disputes: "1", d_title: S.title + " Disputes", d_contacts: lines(S.disputesContacts) });
    }
    return { key: S.slug, slug: S.slug, title: S.title, order: i, meta };
  });

  // what is left as data, used only until the import has run: the sectors and their disputes pages,
  // and the design's Areas of Dispute list (used only if Dispute Resolution has none)
  // return { seeds, base: { sectors: D.sectors, disputes: {}, drList: D.drList } };
  const sectorDisputes = {};
  Object.values(D.disputes).filter((x) => x.parentType === "sector").forEach((x) => { sectorDisputes[x.slug] = x; });
  return { seeds, sectorSeeds, base: { sectors: D.sectors, disputes: sectorDisputes, drList: D.drList } };
};
