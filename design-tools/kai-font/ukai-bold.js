// A heavier AR PL UKai (Arphic Public License) for the China Desk: every outline is pushed out by a few font units,
// then the result is split into woff2 slices like ukai-make.js (page characters first, the rest of GB2312 / Big5 after).
// Usage: node ukai-bold.js <ukai.ttc> <out dir> <css out> <delta units of 1024> <size-adjust %> <opencc-cn2t.js> <page files...>
// Needs: fontkit, subset-font, opentype.js, clipper-lib (npm).
const fs = require("fs");
const path = require("path");
const fontkit = require("fontkit");
const subsetFont = require("subset-font");
const opentype = require("opentype.js");
const ClipperLib = require("clipper-lib");

const [ttcPath, outDir, cssOut, deltaArg, sizeAdj, openccPath, ...pages] = process.argv.slice(2);
const DELTA = Number(deltaArg);
fs.mkdirSync(outDir, { recursive: true });

function extractFace(buf, idx) {
  const off = buf.readUInt32BE(12 + idx * 4), n = buf.readUInt16BE(off + 4), recs = [];
  for (let i = 0; i < n; i++) { const r = off + 12 + i * 16; recs.push({ tag: buf.toString("ascii", r, r + 4), sum: buf.readUInt32BE(r + 4), o: buf.readUInt32BE(r + 8), len: buf.readUInt32BE(r + 12) }); }
  let pos = 12 + n * 16; const parts = [];
  recs.forEach((t) => { t.newO = pos; const pad = (4 - (t.len % 4)) % 4; parts.push(buf.slice(t.o, t.o + t.len), Buffer.alloc(pad)); pos += t.len + pad; });
  const head = Buffer.alloc(12 + n * 16); buf.copy(head, 0, off, off + 12);
  recs.forEach((t, i) => { const r = 12 + i * 16; head.write(t.tag, r, "ascii"); head.writeUInt32BE(t.sum, r + 4); head.writeUInt32BE(t.newO, r + 8); head.writeUInt32BE(t.len, r + 12); });
  return Buffer.concat([head, ...parts]);
}

// ---- characters
const isHan = (c) => /[　-〿㐀-䶿一-鿿＀-￯‘-”…·]/.test(c);
const OpenCC = require(path.resolve(openccPath));
const toTc = OpenCC.Converter({ from: "cn", to: "tw" });
const pageSc = [...new Set([...pages.map((f) => fs.readFileSync(f, "utf8")).join("")].filter(isHan))];
const pageTc = [...new Set([...toTc(pageSc.join(""))].filter(isHan))];
const dec = (enc, ranges) => { const d = new TextDecoder(enc), out = [];
  ranges.forEach(([h0, h1, l0, l1]) => { for (let h = h0; h <= h1; h++) for (let l = l0; l <= l1; l++) { const s = d.decode(Uint8Array.from([h, l])); if (s.length === 1 && s !== "�") out.push(s); } });
  return out.filter(isHan); };
const gb = dec("gbk", [[0xa1, 0xa9, 0xa1, 0xfe], [0xb0, 0xf7, 0xa1, 0xfe]]);
const big5 = [...new Set([...dec("big5", [[0xa1, 0xa3, 0x40, 0x7e], [0xa1, 0xa3, 0xa1, 0xfe], [0xa4, 0xc6, 0x40, 0x7e], [0xa4, 0xc6, 0xa1, 0xfe]]), ...toTc(gb.join("")).split("").filter(isHan)])];

// ---- embolden: flatten each outline, offset it with Clipper (round joins), write it back
const S = 8; // fixed-point scale for Clipper
function flatten(cmds) {
  const polys = []; let cur = [], x = 0, y = 0;
  const push = (px, py) => cur.push({ X: Math.round(px * S), Y: Math.round(py * S) });
  for (const c of cmds) {
    if (c.type === "M") { if (cur.length > 2) polys.push(cur); cur = []; x = c.x; y = c.y; push(x, y); }
    else if (c.type === "L") { x = c.x; y = c.y; push(x, y); }
    else if (c.type === "Q") { for (let i = 1; i <= 6; i++) { const t = i / 6, u = 1 - t; push(u * u * x + 2 * u * t * c.x1 + t * t * c.x, u * u * y + 2 * u * t * c.y1 + t * t * c.y); } x = c.x; y = c.y; }
    else if (c.type === "C") { for (let i = 1; i <= 8; i++) { const t = i / 8, u = 1 - t; push(u*u*u*x + 3*u*u*t*c.x1 + 3*u*t*t*c.x2 + t*t*t*c.x, u*u*u*y + 3*u*u*t*c.y1 + 3*u*t*t*c.y2 + t*t*t*c.y); } x = c.x; y = c.y; }
    else if (c.type === "Z") { if (cur.length > 2) polys.push(cur); cur = []; }
  }
  if (cur.length > 2) polys.push(cur);
  return polys;
}
function embolden(glyph) {
  const polys = flatten(glyph.path.commands);
  if (!polys.length) return glyph.path;
  // union first so overlapping strokes don't leave seams, then grow
  const c = new ClipperLib.Clipper(); c.AddPaths(polys, ClipperLib.PolyType.ptSubject, true);
  const united = new ClipperLib.Paths(); c.Execute(ClipperLib.ClipType.ctUnion, united, ClipperLib.PolyFillType.pftNonZero, ClipperLib.PolyFillType.pftNonZero);
  const co = new ClipperLib.ClipperOffset(2, 0.25 * S); co.AddPaths(united, ClipperLib.JoinType.jtRound, ClipperLib.EndType.etClosedPolygon);
  let grown = new ClipperLib.Paths(); co.Execute(grown, DELTA * S);
  grown = ClipperLib.Clipper.CleanPolygons(grown, 0.6 * S);
  const p = new opentype.Path();
  for (const poly of grown) { if (poly.length < 3) continue; p.moveTo(poly[0].X / S, poly[0].Y / S); for (let i = 1; i < poly.length; i++) p.lineTo(poly[i].X / S, poly[i].Y / S); p.close(); }
  return p;
}

const range = (chars) => { const cps = [...new Set(chars.map((c) => c.codePointAt(0)))].sort((a, b) => a - b), out = [];
  for (let i = 0; i < cps.length; i++) { let j = i; while (j + 1 < cps.length && cps[j + 1] === cps[j] + 1) j++; const h = (n) => n.toString(16).toUpperCase(); out.push(i === j ? "U+" + h(cps[i]) : "U+" + h(cps[i]) + "-" + h(cps[j])); i = j; }
  return out.join(", "); };

async function build(face, tag, family, pageChars, common) {
  const all = [...new Set([...pageChars, ...common])];
  const sub = await subsetFont(face, all.join(""), { targetFormat: "truetype" });
  const src = opentype.parse(sub.buffer.slice(sub.byteOffset, sub.byteOffset + sub.byteLength));
  const glyphs = [];
  for (let i = 0; i < src.glyphs.length; i++) {
    const g = src.glyphs.get(i);
    glyphs.push(new opentype.Glyph({ name: g.name || "g" + i, unicode: g.unicode, unicodes: g.unicodes, advanceWidth: g.advanceWidth, path: i === 0 ? g.path : embolden(g) }));
  }
  const bold = new opentype.Font({ familyName: family, styleName: "Regular", unitsPerEm: src.unitsPerEm, ascender: src.ascender, descender: src.descender, glyphs });
  const otf = Buffer.from(bold.toArrayBuffer());
  const rest = common.filter((c) => !pageChars.includes(c)).sort((a, b) => a.codePointAt(0) - b.codePointAt(0));
  const groups = [pageChars]; for (let i = 0; i < rest.length; i += 500) groups.push(rest.slice(i, i + 500));
  let css = "", total = 0;
  for (let g = 0; g < groups.length; g++) {
    const file = `${tag}-${g}.woff2`;
    const data = await subsetFont(otf, groups[g].join(""), { targetFormat: "woff2" });
    fs.writeFileSync(path.join(outDir, file), data); total += data.length;
    css += `@font-face { font-family: "${family}"; src: url("fonts/kai/${file}") format("woff2"); font-display: swap; size-adjust: ${sizeAdj}%; unicode-range: ${range(groups[g])}; }\n`;
  }
  console.log(tag, "glyphs", glyphs.length, "first file", fs.statSync(path.join(outDir, `${tag}-0.woff2`)).size, "files", groups.length, "total", total);
  return css;
}
(async () => {
  const ttc = fs.readFileSync(ttcPath), faces = {};
  for (let i = 0; i < ttc.readUInt32BE(8); i++) { const b = extractFace(ttc, i); faces[fontkit.create(b).familyName] = b; }
  let css = `/* generated by design-tools/kai-font/ukai-bold.js: AR PL UKai (Arphic Public License, see css/fonts/kai/LICENSE.txt),\n   outlines thickened by ${DELTA}/1024 em on each side, split so a page downloads only the characters it shows */\n`;
  css += await build(faces["AR PL UKai CN"], "kai-sc", "Skrine Kai SC", pageSc, gb);
  css += await build(faces["AR PL UKai TW"], "kai-tc", "Skrine Kai TC", pageTc, big5);
  fs.writeFileSync(cssOut, css);
})();
