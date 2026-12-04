// raw.json (parsed skrine.com alerts) → entries for new design/js/alerts-full-data.js
const fs = require('fs');
const R = 'c:/Users/victoria.foo/GITHUB/Website-Revamp-Testing/new design/js/';
global.window = {};
global.document = { createElement: () => ({}) };
['alerts-data.js', 'alerts-full-data.js', 'people-data.js', 'people-links.js', 'profiles-data.js'].forEach((f) => require(R + f));
const A = window.SKRINE_ALERTS, F = window.SKRINE_ALERTS_FULL, P = window.SkrinePeople;
const PROFILES = window.SKRINE_PROFILES || window.SKRINE_PROFILE_DATA || {};
if (!Object.keys(PROFILES).length) throw new Error('profiles data not found: ' + Object.keys(window).join(','));
const slugify = (s) => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[’'.]/g, '')
  .replace(/[^a-z0-9\u3400-\u9fff]+/g, '-').replace(/^-|-$/g, '').slice(0, 140).replace(/-$/, '');

const raw = require('./raw.json');
// old skrine.com address → our alert slug (for links between alerts)
const urlToSlug = {};
raw.forEach((r) => { urlToSlug[decodeURI(r.url)] = slugify(r.title); });

const report = { people: {}, external: 0, images: [], skrineLinks: [] };

function fixLinks(html) {
  return html.replace(/<a href="([^"]*)"([^>]*)>([\s\S]*?)<\/a>/g, (all, href, rest, text) => {
    let h = href.replace(/&amp;/g, '&');
    const plain = text.replace(/<[^>]+>/g, '').trim();
    let m;
    if (/^(https?:)?\/\/(www\.)?skrine\.com/i.test(h)) h = h.replace(/^(https?:)?\/\/(www\.)?skrine\.com/i, '');
    if ((m = /^\/people\/[^/]+\/([^/?#]+)/i.exec(h))) {
      const s = m[1].toLowerCase();
      const to = PROFILES[s] ? 'profile.html?p=' + s : (P.href(plain) || 'people.html');
      report.people[plain] = to;
      return '<a href="' + to + '">' + text + '</a>';
    }
    if (/^\/people(\/[^/]*)?\/?$/i.test(h)) {
      const to = P.href(plain) || 'people.html';
      report.people[plain] = to;
      return '<a href="' + to + '">' + text + '</a>';
    }
    if ((m = /^\/insights\/alerts\/[^?#]+/i.exec(h))) {
      const key = decodeURI(m[0]);
      if (urlToSlug[key]) return '<a href="alert.html?a=' + encodeURIComponent(urlToSlug[key]) + '">' + text + '</a>';
    }
    if (/^\//.test(h)) {
      report.skrineLinks.push(h);
      return '<a href="https://www.skrine.com' + h.replace(/&/g, '&amp;') + '" target="_blank" rel="noopener">' + text + '</a>';
    }
    if (/^mailto:/i.test(h)) return '<a href="' + h.replace(/&/g, '&amp;') + '">' + text + '</a>';
    report.external++;
    return all;
  });
}

// html entities, as in the hand-made entries (they keep the text plain ASCII-safe)
const ENT = { '“': '&ldquo;', '”': '&rdquo;', '‘': '&lsquo;', '’': '&rsquo;', '–': '&ndash;', '—': '&mdash;', '…': '&hellip;', '\u00a0': ' ' };
const ent = (s) => s.replace(/[“”‘’–—…\u00a0]/g, (c) => ENT[c]);

const DISCLAIMER = /This article\/alert contains general information only/i;
function toBody(blocks) {
  const out = [];
  blocks.forEach((b) => {
    if (b.k === 'hr') return;
    let h = b.h;
    if (b.k === 'p' && DISCLAIMER.test(h)) return;
    // a line that is all underlined and short was the old site's subheading
    const um = /^<u>([^]*)<\/u>$/.exec(h || '');
    if (b.k === 'p' && um && !/<u>/.test(um[1]) && um[1].replace(/<[^>]+>/g, '').length < 160) { out.push('<h2>' + um[1].replace(/<\/?strong>/g, '').trim() + '</h2>'); return; }
    if (h) h = h.replace(/<\/?u>/g, ''); // underlining elsewhere: links are underlined by the design already
    if (b.k === 'h') { out.push('<h2>' + h.replace(/<\/?strong>/g, '').trim() + '</h2>'); return; }
    if (b.k === 'list') { out.push(h); return; }
    if (b.k === 'table') {
      // a header row only when the old table had one (many old tables are only for layout)
      const rows = h.replace(/^<table>|<\/table>$/g, '').match(/<tr>[\s\S]*?<\/tr>/g) || [];
      const head = /<th[ >]/.test(rows[0] || '') ? '<thead>' + rows.shift() + '</thead>' : '';
      out.push('<div class="ar-table"><table>' + head + '<tbody>' + rows.join('') + '</tbody></table></div>');
      return;
    }
    // a line that is all bold and short is a subheading
    const m = /^<strong>([^]*)<\/strong>$/.exec(h);
    if (m && !/<strong>/.test(m[1]) && m[1].replace(/<[^>]+>/g, '').length < 160) { out.push('<h2>' + m[1].trim() + '</h2>'); return; }
    if (/<img /.test(h)) report.images.push(h.match(/src="([^"]+)"/)[1]);
    out.push('<p>' + h + '</p>');
  });
  // a note cited twice: only the first citation carries the id the note's back link goes to
  const seenRef = new Set();
  return out.map((s) => ent(fixLinks(s)).replace(/ id="(ref-\d+)"/g, (all, id) => (seenRef.has(id) ? '' : (seenRef.add(id), all))));
}

const byTitle = {};
A.forEach((a) => { byTitle[a.title] = a; });
const entries = {};
raw.forEach((r) => {
  if (r.error) { console.log('SKIP', r.url, r.error); return; }
  const a = byTitle[r.title];
  const slug = slugify(r.title);
  const authors = P.names(a.authors).map((n) => { const f = P.find(n); return { name: n, role: f ? f.group : null }; });
  entries[slug] = {
    slug, title: a.title, label: a.label, date: a.date, topic: a.topic, practice: a.practice, authors,
    body: toBody(r.blocks),
    notes: r.notes.map((n) => ({ n: n.n, html: ent(fixLinks(n.html)) })),
  };
});
fs.writeFileSync('entries.json', JSON.stringify(entries, null, 1));
console.log('entries', Object.keys(entries).length, 'external links kept', report.external);
console.log('skrine.com links left pointing at the old site', report.skrineLinks.length, [...new Set(report.skrineLinks)].slice(0, 15));
console.log('images', report.images);
console.log('people links', Object.keys(report.people).length);
fs.writeFileSync('people-links.json', JSON.stringify(report.people, null, 1));
