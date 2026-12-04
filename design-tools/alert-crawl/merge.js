const fs = require('fs');
const R = 'c:/Users/victoria.foo/GITHUB/Website-Revamp-Testing/new design/js/';
global.window = {};
require(R + 'alerts-data.js'); require(R + 'alerts-full-data.js');
const A = window.SKRINE_ALERTS, OLD = window.SKRINE_ALERTS_FULL;
const slugify = (s) => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[’'.]/g, '')
  .replace(/[^a-z0-9\u3400-\u9fff]+/g, '-').replace(/^-|-$/g, '').slice(0, 140).replace(/-$/, '');
const NEW = require('./entries.json');
const byTitle = {};
// the 99 fetched now replace any earlier copy of themselves; the 12 hand-made ones are kept
Object.values(OLD).forEach((e) => { byTitle[e.title] = e; });
Object.values(NEW).forEach((e) => { byTitle[e.title] = e; });
const out = {};
let missing = [];
A.forEach((a) => {
  const e = byTitle[a.title];
  if (!e) { missing.push(a.title); return; }
  const s = slugify(a.title);
  if (out[s]) throw new Error('clash ' + s);
  out[s] = Object.assign({}, e, { slug: s });
});
// links between alerts written with the old 80-character keys
let txt = JSON.stringify(out, null, 1);
Object.keys(OLD).forEach((k) => {
  const e = OLD[k]; const s = slugify(e.title);
  if (k !== s) txt = txt.split('alert.html?a=' + encodeURIComponent(k) + '"').join('alert.html?a=' + encodeURIComponent(s) + '"');
});
const src = fs.readFileSync(R + 'alerts-full-data.js', 'utf8');
const head = src.slice(0, src.indexOf('window.SKRINE_ALERTS_FULL'))
  .replace('SKRINE — Alerts: full content for a few example pages', 'SKRINE — Alerts: full content')
  .replace('Source: skrine.com (fetched Nov 2026).', 'Source: skrine.com (12 fetched Nov 2026; the other 99 fetched 4 Dec 2026).');
fs.writeFileSync(R + 'alerts-full-data.js', head + 'window.SKRINE_ALERTS_FULL = ' + txt + ';\n');
console.log('entries', Object.keys(out).length, 'missing', missing);
