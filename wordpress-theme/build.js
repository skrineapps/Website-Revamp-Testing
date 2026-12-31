// Build the "skrine" WordPress theme from the static design.
// usage: node wordpress-theme/build.js <output folder>      (run from the repo root)
//
// What comes out
// - page-<slug>.php / front-page.php: the design's header, footer and scripts, with the
//   wording inside <main> printed from the WordPress page (skrine_page_content)
// - content/<slug>.html: that wording, one Custom HTML block per section (imported into each page)
// - content/parts/*.html: sections that become live lists (home deals, careers open roles)
// - content/home-defaults.json: the home page's editable values as designed (Appearance → Customize → Home page)
// - content/our-story-defaults.json: Our Story's values section as designed (Appearance → Customize → Our Story)
// - content/china-desk-defaults.json: the China Desk's content as designed (Appearance → Customize → China Desk)
// - content/india-desk-defaults.json: the India Desk's content as designed (Appearance → Customize → India Desk)
// - content/careers-defaults.json: the Careers page as designed (Appearance → Customize → Careers)
// - content/professional-development-defaults.json, skrine-dragons-defaults.json, sports-social-defaults.json: those Life at Skrine pages as
//   designed (Appearance → Customize → each page); their stories are seed/life.json (Life at Skrine in wp-admin)
// - content/practice-base.json + seed/practices.json: practice areas (Practice Areas in wp-admin; tools/practice-seed.js)
// - seed/*.json: alerts, publications, news, deals and the images for Skrine → Import
// - inc/pages.php, inc/topic-map.php: generated lists; everything else is copied from src/
const fs = require("fs");
const path = require("path");
const vm = require("vm");
const homeEditable = require("./tools/home-editable.js");
const storyEditable = require("./tools/story-editable.js");
const chinaDeskEditable = require("./tools/china-desk-editable.js");
const indiaDeskEditable = require("./tools/india-desk-editable.js");
const contactEditable = require("./tools/contact-editable.js");
const lifePageEditable = require("./tools/life-page-editable.js");
const careersEditable = require("./tools/careers-editable.js");
const practiceSeed = require("./tools/practice-seed.js");

const ROOT = path.resolve(__dirname, "..");
const ND = path.join(ROOT, "new design");
const SRC = path.join(__dirname, "src");
const OUT = path.resolve(process.argv[2] || path.join(ROOT, "build", "skrine"));

const read = (p) => fs.readFileSync(p, "utf8").replace(/\r\n/g, "\n");
const write = (rel, s) => { const f = path.join(OUT, rel); fs.mkdirSync(path.dirname(f), { recursive: true }); fs.writeFileSync(f, s); };
function copyDir(src, dst, filter) {
  fs.mkdirSync(dst, { recursive: true });
  for (const e of fs.readdirSync(src, { withFileTypes: true })) {
    const s = path.join(src, e.name), d = path.join(dst, e.name);
    if (e.isDirectory()) copyDir(s, d, filter);
    else if (!filter || filter(s)) fs.copyFileSync(s, d);
  }
}

fs.rmSync(OUT, { recursive: true, force: true });
copyDir(SRC, OUT);
copyDir(path.join(ND, "css"), path.join(OUT, "css"));
copyDir(path.join(ND, "js"), path.join(OUT, "js"));
// 2.24.1: ":nth-child(2 of .ht-word)" (the hero's words, counted without the value lines between them) is written
// with sibling selectors instead: LiteSpeed's CSS Minify turns "2 of" into "2of", the browser then drops the rule
// and "Fortitude." lost its grey. Same meaning, same (zero) weight inside :where().
{
  const OF = { 1: ".ht-word:not(.ht-word ~ .ht-word)", 2: ".ht-word ~ .ht-word:not(.ht-word ~ .ht-word ~ .ht-word)", 3: ".ht-word ~ .ht-word ~ .ht-word" };
  let n = 0;
  for (const f of fs.readdirSync(path.join(OUT, "css")).filter((x) => x.endsWith(".css"))) {
    const file = path.join(OUT, "css", f);
    const src = fs.readFileSync(file, "utf8");
    const out = src.replace(/:nth-child\(([123]) of \.ht-word\)/g, (m, k) => (n++, OF[k]));
    if (out !== src) fs.writeFileSync(file, out);
    if (/\bof \./.test(out.replace(/\/\*[\s\S]*?\*\//g, "").replace(/"[^"]*"|'[^']*'/g, ""))) throw new Error(f + ': an ":nth-child(… of …)" selector LiteSpeed Minify would break');
  }
  if (n < 6) throw new Error("hero word selectors: only " + n + " rewritten (expected 6)");
}
// the Common questions are in the mock-up only (2.14.1): the drafts file stays out of the theme
fs.rmSync(path.join(OUT, "js/practice-faq.js"), { force: true });
copyDir(path.join(ND, "images"), path.join(OUT, "images"));
copyDir(path.join(ROOT, "current design/images/people"), path.join(OUT, "people"), (f) => /\.(png|jpe?g|webp)$/i.test(f));
// home.js was written for index.html at the repo root
write("js/home.js", read(path.join(ND, "js/home.js"))
  .replace(/new%20design\/images\//g, "images/")
  .replace(/new%20design\/([a-z0-9-]+)\.html/g, "$1.html"));

// the theme's copies of two home scripts (the originals in "new design" are never changed)
function patch(file, pairs) {
  let src = read(path.join(ND, "js", file));
  for (const [find, repl] of pairs) {
    if (!src.includes(find)) throw new Error(file + " has changed: not found: " + find);
    src = src.split(find).join(repl);
  }
  write("js/" + file, src);
}
// the home page announcement: without the design's ?notice= sample (the theme's comes from inc/announcement.php)
{
  const f = "announcement.js";
  const src = read(path.join(ND, "js", f));
  const out = src.replace(/\n[ \t]*\/\* sample:[\s\S]*?\/\* \/sample \*\/\r?\n/, "\n");
  if (out === src) throw new Error(f + " has changed: sample not found");
  write("js/" + f, out);
}
// hero: the photo, its focus and the value lines from Appearance → Customize → Home page (window.SKRINE_HOME)
patch("hero-immersive.js", [
  ['photo.style.setProperty("--img", \'url("\' + IMG + PHOTO + \'")\');\n  photo.style.setProperty("--pos", art[1]);\n  photo.style.setProperty("--origin", ORIGIN);',
   'var HOME = window.SKRINE_HOME || {};\n' +
   '  (HOME.values || []).forEach(function (l, i) { if (l && VALUES[i]) VALUES[i].line = l; });\n' +
   '  photo.style.setProperty("--img", \'url("\' + (HOME.heroImage || IMG + PHOTO) + \'")\');\n' +
   '  photo.style.setProperty("--pos", HOME.heroPos || art[1]);\n' +
   '  photo.style.setProperty("--origin", HOME.heroOrigin || ORIGIN);'],
  // 2.21.1: the photo folder from the theme folder (window.SKRINE_THEME, inc/pretty-urls.php): LiteSpeed's
  // CSS Combine hides the themes.css link this looked for, and the photo went to /wp-content/litespeed/css/… (404)
  ["var BASE = (document.querySelector('link[href*=\"themes.css\"]') || {}).href;",
   "var BASE = window.SKRINE_THEME ? window.SKRINE_THEME + \"css/themes.css\" : (document.querySelector('link[href*=\"themes.css\"]') || {}).href;"],
]);
// spotlight: pages sit at the site root; photos and covers from WordPress are full addresses
patch("spotlight-options.js", [
  ['var ROOT = "new%20design/";', 'var ROOT = "";'],
  ["return window.SkrineTopicImage ? ROOT", "if (a.image) return a.image;\n    return window.SkrineTopicImage ? ROOT"],
  ['function pubCover(p) { return ROOT + "images/publications/"', 'function pubCover(p) { if (/^(https?:)?\\/\\//.test(p.cover)) return p.cover; return ROOT + "images/publications/"'],
]);

// the live site has one look (Design 1) and no "Design" pill: the pill is a review aid for the mock-up only
patch("design.js", [
  ['var skin = asked || recall() || "1";', '// var skin = asked || recall() || "1";\n  var skin = "1";'],
  ["    document.body.appendChild(nav);", "    // document.body.appendChild(nav);   (no Design pill on the live site)"],
  // clean addresses (/insights/alerts): the page's design file comes from WordPress (inc/pretty-urls.php)
  ['var hereFile = decodeURIComponent(location.pathname.split("/").pop() || "index.html") || "index.html";',
   'var hereFile = window.SKRINE_FILE || decodeURIComponent(location.pathname.split("/").pop() || "index.html") || "index.html";'],
  // 2.21.1: heading-fx.js and smooth-scroll.js from the theme folder (window.SKRINE_THEME, inc/pretty-urls.php),
  // not from this script's own address, which LiteSpeed's JS Combine/Minify moves to /wp-content/litespeed/js/
  ["(document.currentScript && document.currentScript.src) || location.href",
   '(window.SKRINE_THEME ? window.SKRINE_THEME + "js/" : (document.currentScript && document.currentScript.src) || location.href)'],
]);

// 2.21.1: the smooth-scroll library from the theme folder too (window.SKRINE_THEME)
patch("smooth-scroll.js", [
  ['var src = (document.currentScript && document.currentScript.src) || "";',
   'var src = window.SKRINE_THEME ? window.SKRINE_THEME + "js/smooth-scroll.js" : (document.currentScript && document.currentScript.src) || "";'],
]);

// 2.24.0: Cases & Transactions showcase: its pills link to pages at the site root (not next to the script, which
// sits in the theme folder or, with LiteSpeed's JS Combine, in /wp-content/litespeed/js/)
patch("deals-showcase.js", [
  ['var BASE = me ? me.replace(/js\\/[^\\/]*$/, "") : "new%20design/";', '// var BASE = me ? me.replace(/js\\/[^\\/]*$/, "") : "new%20design/";\n  var BASE = "";'],
  // a deal's pills from wp-admin (Deals → "Practice areas and sectors"): { type: "practice" | "disputes" | "sector", slug, title }
]);

// Life at Skrine section pages (Professional Development's "Recent talks" …): a story ticked "Featured" in wp-admin
// is featured instead of the newest, and each card keeps its photo position (inc/life.php)
patch("life.js", [
  ["  var first = items[0];",
   "  var first = items.filter(function (x) { return x.featured; })[0] || items[0];\n" +
   "  function pos(it) { return it.focus ? ' style=\"object-position: ' + esc(it.focus) + '\"' : \"\"; }"],
  ["'<img src=\"' + esc(first.image || fallback) + '\" alt=\"\">'", "'<img src=\"' + esc(first.image || fallback) + '\" alt=\"\"' + pos(first) + '>'"],
  ["items.slice(1).map(", "items.filter(function (x) { return x !== first; }).map("],
  ["'<img src=\"' + esc(it.image || fallback) + '\" alt=\"\" loading=\"lazy\">'", "'<img src=\"' + esc(it.image || fallback) + '\" alt=\"\" loading=\"lazy\"' + pos(it) + '>'"],
]);
// a story's page: the featured image at the top (hero), and photos from the Media Library (full addresses)
patch("life-story.js", [
  ['  var IMG = "images/life/";', '  var IMG = "images/life/";\n  function pic(g) { return /^(https?:)?\\/\\//.test(g) ? g : IMG + g; }'],
  ["var heroSrc = D.gallery.length ? IMG + D.gallery[0] : D.image;", "var heroSrc = D.hero || (D.gallery.length ? pic(D.gallery[0]) : D.image);"],
  ["img.src = IMG + g;", "img.src = pic(g);"],
  ["lbImg.src = IMG + D.gallery[cur];", "lbImg.src = pic(D.gallery[cur]);"],
]);

/* ---------- design data (for the seeds) ---------- */
const W = {};
for (const f of ["alerts-data", "alerts-full-data", "publications-data", "news-data", "news-full-data"]) {
  vm.runInNewContext(read(path.join(ND, "js", f + ".js")), { window: W });
}
// same rule as js/article-common.js
const slugify = (s) => String(s).toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "")
  // (Chinese titles gave an empty address) .replace(/[’'.]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "").slice(0, 80).replace(/-$/, "");
  // (cut at 80 before: long alert titles clashed) .replace(/[’'.]/g, "").replace(/[^a-z0-9\u3400-\u9fff]+/g, "-").replace(/^-|-$/g, "").slice(0, 80).replace(/-$/, "");
  .replace(/[’'.]/g, "").replace(/[^a-z0-9\u3400-\u9fff]+/g, "-").replace(/^-|-$/g, "").slice(0, 140).replace(/-$/, "");
// import keys keep the old rule (Latin only, 80 characters): a site that was already imported recognises its items
const importSlug = (s) => String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "")
  .replace(/[’'.]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "").slice(0, 80).replace(/-$/, "");

/* ---------- pages ---------- */
const NAMES = { alert: "Alert", news: "News Story", job: "Job Opening", profile: "Profile",
  "life-story": "Life at Skrine Story", capabilities: "Practice Areas", "practice-area": "Practice Area", sector: "Sector" };
const T = "<?php echo esc_url( get_template_directory_uri() ); ?>";
const HOME = "<?php echo esc_url( home_url( '/' ) ); ?>";

// split HTML into its top-level elements (one editable block each)
const VOID = new Set(["area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "source", "track", "wbr"]);
function topLevel(html) {
  const out = [];
  const re = /<(\/?)([a-zA-Z][a-zA-Z0-9-]*)\b(?:[^>"']|"[^"]*"|'[^']*')*?(\/?)>/g;
  let depth = 0, start = 0, m;
  while ((m = re.exec(html))) {
    const close = m[1] === "/", tag = m[2].toLowerCase(), self = m[3] === "/" || VOID.has(tag);
    if (!close && (tag === "script" || tag === "style")) {
      const end = html.indexOf("</" + tag, re.lastIndex);
      re.lastIndex = html.indexOf(">", end) + 1;
      if (depth === 0) out.push(html.slice(m.index, re.lastIndex));
      continue;
    }
    if (!close) {
      if (depth === 0) start = m.index;
      if (self) { if (depth === 0) out.push(html.slice(start, re.lastIndex)); }
      else depth++;
    } else if (--depth === 0) out.push(html.slice(start, re.lastIndex));
  }
  return out;
}
const squash = (s) => s.replace(/\s+/g, "");

function dedent(s) {
  const lines = s.split("\n");
  // the first line has already lost its indent; measure the rest
  const rest = lines.slice(1).filter((l) => l.trim() && !/^\[skrine_/.test(l)).map((l) => l.match(/^ */)[0].length);
  const ind = rest.length ? Math.min(...rest) : 0;
  return lines.map((l) => l.slice(Math.min(ind, l.match(/^ */)[0].length))).join("\n");
}

function toBlocks(inner) {
  const clean = inner.replace(/<!--[\s\S]*?-->/g, "");
  const parts = topLevel(clean);
  if (squash(parts.join("")) !== squash(clean)) { const a = squash(parts.join("")), b = squash(clean); let i = 0; while (a[i] === b[i]) i++; throw new Error("section split lost content near: " + b.slice(Math.max(0, i - 200), i + 120)); }
  return parts.map((p) => "<!-- wp:html -->\n" + dedent(p.replace(/^\s+/, (w) => w.replace(/\n/g, ""))) + "\n<!-- /wp:html -->").join("\n\n") + "\n";
}

const DATA_SETS = {
  alerts: ["alerts-data.js", "alerts-full-data.js"], publications: ["publications-data.js"], news: ["news-data.js", "news-full-data.js"],
  // the older alerts kept in the Archive: their list details (their text: inc/archive.php, by year)
  alertarchive: ["alerts-archive/index.js"],
  people: ["people-data.js"], profiles: ["profiles-data.js"], jobs: ["jobs-data.js"],
  practices: ["practice-data-v2.js"],
  // the Archive's sections and their articles (inc/archive.php)
  archive: ["archive-collections.js", "archive-data/index.js"],
  // Life at Skrine stories: the Professional Development talks and the other sections' stories (inc/life.php)
  life: ["life-data.js", "life-full-data.js"],
  // 2.28.0: the Awards page: its directories and every honour (inc/awards.php)
  awards: ["awards-data.js"],
};
const pageMeta = {};
function shellFor(html, slug) {
  let s = html;
  // title and description come from WordPress (an SEO plugin, or inc/seo.php with the design's wording as default)
  s = s.replace(/[ \t]*<title>[\s\S]*?<\/title>\n?/, "").replace(/[ \t]*<meta name="description"[^>]*>\n?/, "");
  // robots: WordPress / the SEO plugin decide (inc/search.php keeps the search page out of search engines)
  s = s.replace(/[ \t]*<meta name="robots"[^>]*>\n?/, "");
  // Life at Skrine: the photo for stories without one (js/life.js) is in the theme
  s = s.replace(/data-life-fallback="images\//, 'data-life-fallback="<?php echo esc_url( get_template_directory_uri() ); ?>/images/');
  // header and footer are drawn by inc/layout.php (Appearance → Menus and Appearance → Customize)
  let hf = 0;
  s = s.replace(/[ \t]*<!-- =+ HEADER =+ -->\n?/, "").replace(/[ \t]*<!-- =+ FOOTER =+ -->\n?/, "");
  s = s.replace(/<header class="site-header([^"]*)" id="siteHeader">[\s\S]*?<\/header>/, (m, c) => (hf++, `<?php skrine_header( '${c.trim()}' ); ?>`));
  s = s.replace(/<footer class="site-footer([^"]*)">[\s\S]*?<\/footer>/, (m, c) => (hf++, `<?php skrine_footer( '${c.trim()}' ); ?>`));
  if (hf !== 2) throw new Error("header or footer not found in " + slug);
  // home links -> site root
  s = s.replace(/href="(\.\.\/)?index\.html(#[^"]*)?"/g, (m, up, hash) => `href="${HOME}${hash || ""}"`);
  // (2.25.0) the testimonials file is the mock-up's stand-in for the Client quotes / Accolades fields: not on WordPress
  s = s.replace(/[ \t]*<script src="js\/testimonials-data\.js"><\/script>\r?\n?/g, "");
  // static assets -> theme folder
  s = s.replace(/(href|src|srcset)="(css|js|images)\//g, `$1="${T}/$2/`);
  s = s.replace(/url\((&quot;|'|")?(images\/)/g, (m, q) => `url(${q || ""}${T}/images/`);
  // data files -> content from WordPress
  for (const [set, files] of Object.entries(DATA_SETS)) {
    const present = files.filter((f) => s.includes(`${T}/js/${f}"`));
    if (!present.length) continue;
    let first = true;
    for (const f of present) {
      const tag = new RegExp(`[ \\t]*<script src="${T.replace(/[.*+?^${}()|[\]\\]/g, "\\$&")}/js/${f.replace(".", "\\.")}"></script>\\n?`);
      s = s.replace(tag, first ? `  <?php skrine_data( '${set}', array( ${present.map((x) => `'${x}'`).join(", ")} ) ); ?>\n` : "");
      first = false;
    }
  }
  // the Common questions: mock-up only (2.14.1)
  s = s.replace(/[ \t]*<script src="[^"]*\/js\/practice-faq\.js"><\/script>[^\n]*\n?/, "");
  if (slug === "home") s = s.replace(/([ \t]*)<script src="[^"]*\/js\/home\.js"><\/script>/, `$1<?php skrine_data( 'deals' ); ?>\n$&`);
  // the Archive page: its list, filter types and sections from WordPress (before js/archive.js; nothing until imported)
  if (slug === "archive") {
    const re = /([ \t]*)<script src="[^"]*\/js\/archive\.js"><\/script>/;
    if (!re.test(s)) throw new Error("archive.html: archive.js not found");
    s = s.replace(re, `$1<?php skrine_data( 'archive' ); ?>\n$&`);
  }
  // <base> first in <head>, so relative URLs built in JS resolve from the site root
  s = s.replace(/<head>/i, `<head>\n  <base href="${HOME}">\n  <script>
  /* With <base> at the site root, "#section" links would point at the home page. Keep them on this page. */
  document.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
    var a = e.target.closest && e.target.closest("a[href^='#']");
    if (!a) return;
    e.preventDefault();
    var id = a.getAttribute("href").slice(1);
    if (!id) return;
    var t = document.getElementById(decodeURIComponent(id));
    if (t) { t.scrollIntoView({ behavior: "smooth", block: "start" }); history.pushState(null, "", location.pathname + location.search + "#" + id); }
  });
  </script>
<?php skrine_pretty_head(); /* clean addresses: inc/pretty-urls.php */ ?>`);
  s = s.replace(/<\/head>/i, "  <?php wp_head(); ?>\n</head>");
  s = s.replace(/<\/body>/i, "  <?php wp_footer(); ?>\n</body>");
  // the theme's CSS and scripts carry its version (?v=2.8.2), so after an update browsers fetch the new files
  // instead of the copies they saved before (pages showed "Practice area not found" with an old script)
  s = s.replace(/(get_template_directory_uri\(\) \); \?>\/(?:css|js)\/[^"?]+\.(?:css|js))"/g, '$1?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"');
  // 2.30.0: the home page's loading screen counts the style sheets and scripts as they finish (js/loader.js);
  // in WordPress the data scripts depend on what's imported, so the number is worked out when the page is served
  if (/id="skLoader"[^>]*data-assets="\d+"/.test(s)) {
    const files = (s.match(/<link rel="stylesheet" href="[^"]*"|<script src="[^"]*"/g) || []).filter((t) => !/\/(?:css|js)\/loader\.(?:css|js)/.test(t)).length;
    const sets = [...s.matchAll(/skrine_data\( '([a-z]+)'(?:, array\( ([^)]*) \))? \)/g)].map((m) => `'${m[1]}' => ${m[2] ? m[2].split(",").length : 0}`);
    s = s.replace(/(id="skLoader"[^>]*data-assets=")\d+"/, `$1<?php echo (int) ( ${files} + skrine_data_count( array( ${sets.join(", ")} ) ) ); ?>"`);
  }
  return "<?php\n/**\n * Skrine: generated from the design by wordpress-theme/build.js. The wording inside <main> is the page's content in WordPress.\n */\n?>" + s;
}

const pages = [];
const contentImages = new Set();
function buildPage(file, slug, isHome) {
  let html = read(file);
  if (isHome) html = html.replace(/new%20design\//g, "");
  // 2.24.0: an old description kept as a comment (contact.html) is neither the page's description nor left in <head>
  html = html.replace(/[ \t]*<!--\s*<meta name="description"[^>]*>\s*-->\r?\n?/g, "");
  const decode = (t) => t.replace(/&amp;/g, "&").replace(/&rsquo;/g, "’").replace(/&#39;/g, "'").replace(/&quot;/g, '"').trim();
  pageMeta[slug] = [decode((html.match(/<title>([\s\S]*?)<\/title>/) || [, ""])[1]), decode((html.match(/<meta name="description" content="([^"]*)"/) || [, ""])[1])];
  const open = html.search(/<main\b/);
  const openEnd = html.indexOf(">", open) + 1;
  const close = html.lastIndexOf("</main>");
  let inner = html.slice(openEnd, close);
  inner = inner.replace(/(href|src)="\.\.\/index\.html/g, '$1="index.html');

  if (isHome) {
    // 2.24.0: the design keeps old wording as HTML comments; they never reach WordPress (toBlocks drops them too),
    // and the editable spots below must not find the commented-out copies
    inner = inner.replace(/<!--[\s\S]*?-->/g, "");
    // In the Spotlight is drawn by js/spotlight-options.js from the latest Alerts and Publications
    const live = [
      // ["deals", /(<div class="deals-board reveal" id="dealsBoard">)([\s\S]*?)(<\/div>\s*<div class="section-cta)/, "[skrine_deals]"],
      // 2.24.0: the redesigned showcase (the old board stays in index.html as a comment)
      ["deals", /(<div class="dx reveal" id="dealsX">)([\s\S]*?)(<\/div>\s*(?:<!--[\s\S]*?-->\s*)?<div class="section-cta)/, "[skrine_deals]"],
    ];
    for (const [name, re, code] of live) {
      const m = inner.match(re);
      if (!m) throw new Error("home section not found: " + name);
      write(`content/parts/${name}.html`, m[2].replace(/<!--[\s\S]*?-->/g, "").trim() + "\n");
      inner = inner.replace(re, `$1${code}$3`);
    }
    // every other editable spot: Appearance → Customize → Home page (inc/home-settings.php)
    const ed = homeEditable(inner, read(path.join(ND, "js/hero-immersive.js")));
    inner = ed.html;
    write("content/home-defaults.json", JSON.stringify(ed.defaults, null, 1) + "\n");
    for (const r of ed.defaults.rosettes.concat(ed.defaults.award_leads)) if (r.image) contentImages.add(decodeURIComponent(r.image));
  }
  if (slug === "our-story") {
    // Our Story: only the values section is edited (Appearance → Customize → Our Story, inc/story-settings.php)
    const ed = storyEditable(inner);
    inner = ed.html;
    write("content/our-story-defaults.json", JSON.stringify(ed.defaults, null, 1) + "\n");
  }
  if (slug === "china-desk") {
    // China Desk: Appearance → Customize → China Desk (inc/china-desk-settings.php), English and Chinese
    const ed = chinaDeskEditable(inner);
    inner = ed.html;
    write("content/china-desk-defaults.json", JSON.stringify(ed.defaults, null, 1) + "\n");
  }
  if (slug === "india-desk") {
    // India Desk: Appearance → Customize → India Desk (inc/india-desk-settings.php)
    const ed = indiaDeskEditable(inner);
    inner = ed.html;
    write("content/india-desk-defaults.json", JSON.stringify(ed.defaults, null, 1) + "\n");
  }
  if (slug === "contact") {
    // Contact Us: Appearance → Customize → Contact Us (inc/contact-settings.php); the form's boxes and the map stay as designed
    // 2.24.0: sections kept in the design as comments (Patent Enquiries) are not read as departments
    inner = inner.replace(/<!--[\s\S]*?-->/g, "");
    const ed = contactEditable(inner, read(path.join(ND, "js/contact.js")));
    inner = ed.html;
    write("content/contact-defaults.json", JSON.stringify(ed.defaults, null, 1) + "\n");
  }
  // the Life at Skrine pages: each in its own panel of Appearance → Customize (inc/life-pages.php, same short ids);
  // their stories are Life at Skrine stories (inc/life.php)
  const LIFE_PAGES = { "professional-development": ["pd", "development"], "skrine-dragons": ["dr", "dragons"], "sports-social": ["ss", "socials"], "social-responsibility": ["sr", "responsibility"], "skrine-awards": ["aw", "awards"] };
  if (LIFE_PAGES[slug]) {
    const ed = lifePageEditable(inner, ...LIFE_PAGES[slug]);
    inner = ed.html;
    write(`content/${slug}-defaults.json`, JSON.stringify(ed.defaults, null, 1) + "\n");
  }
  if (slug === "practice-area-v2") {
    // the page's text printed for search engines (inc/practices.php); the design's script replaces it
    const re = /<article class="pa-detail" id="paDetailV2"><\/article>/;
    if (!re.test(inner)) throw new Error("practice-area-v2: detail not found");
    inner = inner.replace(re, '<article class="pa-detail" id="paDetailV2">[skrine_practice_page]</article>');
  }
  if (slug === "sector-v2" || slug === "sectors-v2") {
    // the sector's text / the list of sectors, printed for search engines (inc/sectors.php); the design's script replaces it
    const re = slug === "sector-v2" ? /(<article class="pa-detail" id="sectorDetailV2">)(<\/article>)/ : /(<ol class="sector-list" id="sectorListV2">)(<\/ol>)/;
    if (!re.test(inner)) throw new Error(slug + ": container not found");
    inner = inner.replace(re, "$1" + (slug === "sector-v2" ? "[skrine_sector_page]" : "[skrine_sector_index]") + "$2");
  }
  if (slug === "alert") {
    // the alert's title and text printed for reading without JavaScript (inc/alert-seo.php); alert-page.js replaces them
    const t = /(<h1 class="ar-title" id="arTitle">)(<\/h1>)/, b = /(<article class="ar-body" id="arBody" aria-labelledby="arTitle">)(<\/article>)/;
    if (!t.test(inner) || !b.test(inner)) throw new Error("alert: title or body not found");
    inner = inner.replace(t, "$1[skrine_alert_title]$2").replace(b, "$1[skrine_alert_body]$2");
  }
  if (slug === "alerts") {
    // every alert as a plain dated list (inc/alert-seo.php); alerts.js replaces it with the cards
    const re = /(<div id="alertList">)(<\/div>)/;
    if (!re.test(inner)) throw new Error("alerts: list not found");
    inner = inner.replace(re, "$1[skrine_alert_index]$2");
  }
  if (slug === "news") {
    // the story's title and text printed for reading without JavaScript (inc/news-seo.php); news-page.js replaces them
    const t = /(<h1 class="ar-title" id="nwTitle">)(<\/h1>)/, b = /(<article class="ar-body nw-body" id="nwBody" aria-labelledby="nwTitle">)(<\/article>)/;
    if (!t.test(inner) || !b.test(inner)) throw new Error("news: title or body not found");
    inner = inner.replace(t, "$1[skrine_news_title]$2").replace(b, "$1[skrine_news_body]$2");
  }
  if (slug === "news-events") {
    // every story as a plain dated list (inc/news-seo.php); news-events.js replaces it with the cards
    const re = /(<div class="ne-grid" id="neGrid">)(<\/div>)/;
    if (!re.test(inner)) throw new Error("news-events: grid not found");
    inner = inner.replace(re, "$1[skrine_news_index]$2");
  }
  if (slug === "capabilities-v2") {
    // every practice area as a plain link list for search engines; the tiles replace it
    const re = /(<div class="pa-grid" id="paGridV2" role="list">)(<\/div>)/;
    if (!re.test(inner)) throw new Error("capabilities-v2: grid not found");
    inner = inner.replace(re, "$1[skrine_practice_index]$2");
  }
  if (slug === "careers") {
    // "Open roles" under Lawyer and Office Support: filled from Jobs in wp-admin
    for (const group of ["Lawyer", "Office Support"]) {
      const re = new RegExp(`(<h3>${group}</h3>[\\s\\S]*?<p class="cr-route-label">Open roles</p>\\s*<ul>)([\\s\\S]*?)(\\s*</ul>)`);
      const m = inner.match(re);
      if (!m) throw new Error("careers open roles not found: " + group);
      const name = "jobs-" + slugify(group);
      write(`content/parts/${name}.html`, m[2].trim() + "\n");
      inner = inner.replace(re, `$1\n[skrine_jobs group="${group}"]$3`);
    }
    // everything else: Appearance → Customize → Careers (inc/careers-settings.php); recent moments from Life at Skrine
    const ed = careersEditable(inner);
    inner = ed.html;
    write("content/careers-defaults.json", JSON.stringify(ed.defaults, null, 1) + "\n");
  }
  const blocks = toBlocks(inner);
  for (const m of blocks.matchAll(/(?<![\w./-])images\/[^"'\s)&<>?]+/g)) contentImages.add(decodeURIComponent(m[0]));
  write(`content/${slug}.html`, blocks);

  const shell = html.slice(0, openEnd) + `\n<?php skrine_page_content( '${slug}' ); ?>\n  ` + html.slice(close);
  write(isHome ? "front-page.php" : `page-${slug}.php`, shellFor(shell, slug));
  if (!isHome) {
    const raw = ((html.match(/<title>([^<|]*)/) || [])[1] || slug).trim().replace(/&amp;/g, "&");
    pages.push([slug, NAMES[slug] || raw]);
  }
}
buildPage(path.join(ROOT, "index.html"), "home", true);
for (const f of fs.readdirSync(ND).filter((x) => x.endsWith(".html"))) buildPage(path.join(ND, f), f.replace(/\.html$/, ""), false);

const phpStr = (s) => "'" + String(s).replace(/\\/g, "\\\\").replace(/'/g, "\\'") + "'";
write("inc/pages.php", "<?php\n// generated by wordpress-theme/build.js: slug => page title\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n\nfunction skrine_pages() {\n\treturn array(\n" +
  pages.map(([s, t]) => `\t\t${phpStr(s)} => ${phpStr(t)},`).join("\n") + "\n\t);\n}\n");

write("inc/page-meta.php", "<?php\n// generated by wordpress-theme/build.js: slug => [ design <title>, design meta description ]\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n\nfunction skrine_page_meta() {\n\treturn array(\n" +
  Object.entries(pageMeta).map(([s, [t, d]]) => `\t\t${phpStr(s)} => array( ${phpStr(t)}, ${phpStr(d)} ),`).join("\n") + "\n\t);\n}\n");

/* ---------- default menus (from the design's header and footer) ---------- */
{
  const page = read(path.join(ND, "people.html"));
  const navList = page.match(/<ul class="nav-list">([\s\S]*?)<\/ul>\s*<\/nav>/)[1];
  const unent = (t) => t.replace(/&amp;/g, "&").replace(/\s+/g, " ").trim();
  const items = topLevel(navList).map((li) => {
    const label = unent((li.match(/class="nav-link[^"]*"[^>]*>([^<]+)/) || [, ""])[1]);
    const href = (li.match(/<a href="([^"]+)" class="nav-link"/) || [, "#"])[1];
    const kids = [...li.matchAll(/<li><a href="([^"]+)">([^<]+)<\/a><\/li>/g)].map((m) => `array( ${phpStr(unent(m[2]))}, ${phpStr(m[1])} )`);
    return `\t\tarray( ${phpStr(label)}, ${phpStr(href)}, array( ${kids.join(", ")} ) ),`;
  });
  // const legal = page.match(/<p class="footer-legal">([\s\S]*?)<\/p>/)[1];
  // links commented out in the design (e.g. Archive, 2.40.6) are left out
  const legal = page.match(/<p class="footer-legal">([\s\S]*?)<\/p>/)[1].replace(/<!--[\s\S]*?-->/g, "");
  const links = [...legal.matchAll(/<a href="([^"]*)">([^<]+)<\/a>/g)].map((m) => `\t\tarray( ${phpStr(unent(m[2]))}, ${phpStr(m[1])}, array() ),`);
  if (items.length < 3 || !links.length) throw new Error("header/footer menu format changed");
  write("inc/menu-default.php", "<?php\n// generated by wordpress-theme/build.js from the design's header and footer: [ label, link, children ]\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n\nfunction skrine_default_menu() {\n\treturn array(\n" +
    items.join("\n") + "\n\t);\n}\n\nfunction skrine_default_footer_links() {\n\treturn array(\n" + links.join("\n") + "\n\t);\n}\n");
}

/* ---------- redirects from the old site: which practice areas and sectors have their own page ---------- */
{
  const R = {};
  vm.runInNewContext(read(path.join(ND, "js/practice-data.js")) + read(path.join(ND, "js/sector-data.js")), { window: R });
  const practices = (R.SKRINE_PRACTICES || []).map((p) => p.slug);
  const sectors = (R.SKRINE_SECTORS || []).map((s) => s.slug);
  if (practices.length < 5 || sectors.length < 5) throw new Error("practice/sector data format changed");
  write("inc/redirect-data.php", "<?php\n// generated by wordpress-theme/build.js: slugs with their own practice-area.html / sector.html page\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n\nfunction skrine_practice_slugs() {\n\treturn array( " +
    practices.map(phpStr).join(", ") + " );\n}\n\nfunction skrine_sector_slugs() {\n\treturn array( " + sectors.map(phpStr).join(", ") + " );\n}\n");
}

/* ---------- topic photos (from js/topic-images.js) ---------- */
const ti = read(path.join(ND, "js/topic-images.js"));
const DIR = { P: "images/practice/", S: "images/sectors/" };
const kw = [...ti.matchAll(/^\s*\[\/(.*)\/([a-z]*), ([PS]) \+ "([^"]+)"\],?$/gm)].map((m) => `\t\tarray( ${phpStr("/" + m[1] + "/" + m[2] + "u")}, ${phpStr(DIR[m[3]] + m[4])} ),`);
const tp = [...ti.slice(ti.indexOf("var TOPICS")).matchAll(/"([^"]+)": ([PS]) \+ "([^"]+)"/g)].map((m) => `\t\t${phpStr(m[1])} => ${phpStr(DIR[m[2]] + m[3])},`);
if (kw.length < 10 || tp.length < 10) throw new Error("topic-images.js format changed");
write("inc/topic-map.php", "<?php\n// generated by wordpress-theme/build.js from js/topic-images.js\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n\nfunction skrine_topic_keywords() {\n\treturn array(\n" + kw.join("\n") +
  "\n\t);\n}\n\nfunction skrine_topic_images() {\n\treturn array(\n" + tp.join("\n") + "\n\t);\n}\n");

/* ---------- people directory (for the people picker in wp-admin) ---------- */
const PW = {};
vm.runInNewContext(read(path.join(ND, "js/people-data.js")), { window: PW });
const GROUP_LABEL = { partners: "Partner", consultants: "Consultant", seniorAssociates: "Senior Associate", associates: "Associate" };
const directory = Object.keys(GROUP_LABEL).flatMap((g) => (PW.SKRINE_PEOPLE[g] || []).map((p) => `\t\tarray( ${phpStr(p.name)}, ${phpStr(GROUP_LABEL[g])} ),`));
write("inc/people-list.php", "<?php\n// generated by wordpress-theme/build.js from js/people-data.js: [ name, role ]\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n\nfunction skrine_people_directory() {\n\treturn array(\n" + directory.join("\n") + "\n\t);\n}\n");

/* ---------- seeds ---------- */
const media = new Set(contentImages);
const img = (rel) => { if (rel && fs.existsSync(path.join(OUT, rel))) { media.add(rel); return rel; } return ""; };
// import key: date + title, unique even for repeated titles or titles with no Latin letters (Chinese alerts)
function keyMaker() {
  const used = new Set();
  return (date, title) => {
    // let k = (date || "undated") + "-" + (slugify(title) || "item");
    let k = (date || "undated") + "-" + (importSlug(title) || "item");
    for (let n = 2; used.has(k); n++) k = k.replace(/(-dup\d+)?$/, "-dup" + n);
    used.add(k);
    return k;
  };
}
const splitNames =(s) => String(s || "").split(/\s*,\s*|\s+and\s+|\s*&\s*/).map((x) => x.trim()).filter(Boolean);

const alertKey = keyMaker(), pubKey = keyMaker(), newsKey = keyMaker();
// each alert's practice area, from its practice label (js/alert-practice-links.js): "area:" / "disputes:" / "sector:<slug>"
const PL = {};
vm.runInNewContext(read(path.join(ND, "js/alert-practice-links.js")), { window: PL });
const areaKey = (label) => {
  const m = label && PL.SKRINE_ALERT_PRACTICE[label];
  if (!m) return "";
  return (m.sector ? "sector:" : /disputes=/.test(m.href) ? "disputes:" : "area:") + m.slug;
};
const alerts = W.SKRINE_ALERTS.map((a) => {
  const F = W.SKRINE_ALERTS_FULL[slugify(a.title)];
  return {
    key: alertKey(a.date, a.title), title: a.title, date: a.date, excerpt: a.excerpt || "", topic: a.topic || "",
    body: F ? F.body.join("\n") : "",
    meta: {
      label: a.label || "", practice: a.practice || "", areas: areaKey(a.practice),
      authors: (F ? F.authors.map((x) => x.name) : splitNames(a.authors)).join("\n"),
      notes: F ? F.notes.map((n) => n.html).join("\n") : "",
    },
  };
});
// the older alerts from skrine.com, kept in the Archive (js/alerts-archive/: index.js lists them, <year>.js holds
// their text). Seeded ticked "Archive", after the current alerts with the same key maker, so no existing key changes.
const AW = {};
const arcDir = path.join(ND, "js/alerts-archive");
if (fs.existsSync(arcDir)) {
  vm.runInNewContext(read(path.join(arcDir, "index.js")), { window: AW });
  for (const f of fs.readdirSync(arcDir).filter((x) => /^\d{4}\.js$/.test(x))) vm.runInNewContext(read(path.join(arcDir, f)), { window: AW });
}
const alertsArchive = (AW.SKRINE_ALERTS_ARCHIVE || []).map((a) => {
  const F = ((AW.SKRINE_ALERTS_ARCHIVE_TEXT || {})[a.date.slice(0, 4)] || {})[a.slug];
  if (!F) throw new Error("archived alert without its text: " + a.slug);
  return {
    key: alertKey(a.date, a.title), title: a.title, date: a.date, excerpt: a.excerpt || "", topic: a.topic || "",
    body: F.body.join("\n"),
    meta: {
      label: a.label || "", practice: a.practice || "", areas: areaKey(a.practice),
      authors: F.authors.map((x) => x.name).join("\n"),
      notes: F.notes.map((n) => n.html).join("\n"),
      archived: "1",
    },
  };
});
// every alert's page address must be its own
{
  const seen = new Map();
  for (const a of [...W.SKRINE_ALERTS, ...(AW.SKRINE_ALERTS_ARCHIVE || [])]) {
    const s = slugify(a.title);
    if (seen.has(s) && seen.get(s) !== a.date) throw new Error("two alerts share the address " + s);
    seen.set(s, a.date);
  }
}
const publications = W.SKRINE_PUBLICATIONS.map((p) => ({
  key: pubKey(p.date, p.title), title: p.title, date: p.date, excerpt: p.summary || "", topic: p.topic || "",
  image: img("images/publications/" + p.cover),
  // meta: { publisher: p.publisher || "", authors: (p.authors || []).join("\n"), pdf: p.pdf || "" },
  // ("Full publication" ticked when there is a PDF or link)
  meta: { publisher: p.publisher || "", authors: (p.authors || []).join("\n"), has_full: p.pdf ? "1" : "", pdf: p.pdf || "" },
}));
const news = W.SKRINE_NEWS.map((n) => {
  const F = W.SKRINE_NEWS_FULL[slugify(n.title)];
  return {
    key: newsKey(n.date, n.title), title: n.title, date: n.date, excerpt: n.summary || "", category: n.category || "",
    // main image: the first gallery photo (the old site's list photo is the same picture at 600 px), else the list photo
    image: (F && F.gallery.length && img("images/news/" + F.gallery[0])) || (n.image ? img("images/news/" + n.image) : ""),
    gallery: F ? F.gallery.map((g) => img("images/news/" + g)).filter(Boolean) : [],
    body: F ? F.body.join("\n") : "",
    meta: { people: (n.people || []).join("\n") },
  };
});
// deals: the DEALS array in js/home.js plus the short list labels in index.html
const homeJs = read(path.join(ND, "js/home.js"));
const dealsSrc = homeJs.slice(homeJs.indexOf("[", homeJs.indexOf("var DEALS")), homeJs.indexOf("\n  ];", homeJs.indexOf("var DEALS")) + 4);
const DEALS = vm.runInNewContext("(" + dealsSrc + ")");
// const listRows = [...read(path.join(ROOT, "index.html")).matchAll(/<span class="dl-client">([^<]*)<\/span><span class="dl-sector">([^<]*)<\/span>/g)];
// 2.24.0: the showcase's list (number, figure, client); no sector label in it any more
const listRows = [...read(path.join(ROOT, "index.html")).replace(/<!--[\s\S]*?-->/g, "").matchAll(/<span class="dx-tab-client">([^<]*)<\/span>/g)].map((m) => [m[0], m[1], ""]);
// each deal's pills (practice areas, disputes pages, sectors), from the TAGS list in js/deals-showcase.js
const dsJs = read(path.join(ND, "js/deals-showcase.js"));
const DEAL_TAGS = vm.runInNewContext("(" + dsJs.slice(dsJs.indexOf("{", dsJs.indexOf("var TAGS")), dsJs.indexOf("};", dsJs.indexOf("var TAGS")) + 1) + ")");
const dealTags = (headline) => {
  const k = Object.keys(DEAL_TAGS).find((x) => String(headline).includes(x));
  return k ? DEAL_TAGS[k].map((t) => (t[0] === "practice" ? "area" : t[0]) + ":" + t[1]).join("\n") : "";
};
const ent = (s) => s.replace(/&amp;/g, "&");
const MON = { Jan: "01", Feb: "02", Mar: "03", Apr: "04", May: "05", Jun: "06", Jul: "07", Aug: "08", Sep: "09", Oct: "10", Nov: "11", Dec: "12" };
const deals = DEALS.map((d, i) => {
  const dm = String(d.date).match(/^(\d{1,2}) ([A-Z][a-z]{2}) (\d{4})$/);
  return {
    // key: slugify(d.headline), title: d.headline,
    key: importSlug(d.headline), title: d.headline, excerpt: d.summary, order: i,
    date: dm ? `${dm[3]}-${MON[dm[2]]}-${dm[1].padStart(2, "0")}` : undefined,
    image: img(d.img.replace(/^new%20design\//, "")),
    meta: {
      sector: d.sector, value_label: d.valueLabel || "", figure: d.num, unit: d.unit, figure_label: d.label,
      practice: d.practice || "", areas: dealTags(d.headline), team: String(d.team || "").split(/\s*·\s*/).filter(Boolean).join("\n"),
      date: dm ? `${dm[3]}-${MON[dm[2]]}-${dm[1].padStart(2, "0")}` : "", date_text: dm ? "" : d.date,
      client: listRows[i] ? ent(listRows[i][1]) : "", list_sector: listRows[i] ? ent(listRows[i][2]) : "",
    },
  };
});
// people: the directory (js/people-data.js) plus full profiles for partners and consultants (js/profiles-data.js)
vm.runInNewContext(read(path.join(ND, "js/profiles-data.js")), { window: W });
// (2.41.21) the panel rules: Credentials lines that mention a "panel" become the person's "Panel memberships" list
vm.runInNewContext(read(path.join(ND, "js/profile-helpers.js")), { window: W });
// (2.25.0) the Dec 2026 directory testimonials replace a lawyer's older quotes (js/testimonials-data.js)
vm.runInNewContext(read(path.join(ND, "js/testimonials-data.js")), { window: W });
const TESTI_PEOPLE = (W.SKRINE_TESTIMONIALS || {}).people || {};
const escHtml = (s) => String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
const profileSlug = (n) => String(n).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").replace(/[’'.]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
const sectionsText = (list, h, items) => (list || []).map((s) => (s[h] ? "## " + s[h] + "\n" : "") + (s[items] || []).join("\n")).join("\n\n");
const people = [];
for (const group of Object.keys(GROUP_LABEL)) {
  (PW.SKRINE_PEOPLE[group] || []).forEach((p, i) => {
    const pr = W.SKRINE_PROFILES[profileSlug(p.name)] || null;
    const meta = {
      group, division: p.division || "", areas: (p.areas || []).join("\n"),
      key_areas: ((pr && pr.keyAreas) || p.keyAreas || []).join("\n"),
      quals: (p.quals || []).join("\n"), affiliations: (p.affiliations || []).join("\n"),
    };
    if (pr) Object.assign(meta, {
      email: pr.email || "", phone: pr.phone || "",
      experience: sectionsText(pr.experience, "area", "matters"),
      // credentials: sectionsText(pr.credentials, "heading", "items"),
      credentials: sectionsText(W.SkrineProfile.splitPanels(pr.credentials).credentials, "heading", "items"),
      panels: (function (ps) { return ps.length ? JSON.stringify(ps.map((x) => ({ org: x.org, role: x.role, abbr: x.abbr, note: x.note }))) : ""; })(W.SkrineProfile.splitPanels(pr.credentials).panels),
      panels_on: W.SkrineProfile.splitPanels(pr.credentials).panels.length ? "1" : "",
      talks: sectionsText(pr.talks, "heading", "items"),
      pubs_hide: pr.pubsHide ? "1" : "",
      rankings: (pr.rankings || []).join("\n"),
      // quotes: (pr.quotes || []).map((q) => q.quote + (q.source ? "\n— " + q.source : "")).join("\n\n"),
      quotes: (TESTI_PEOPLE[profileSlug(p.name)] || pr.quotes || []).map((q) => q.quote + (q.source ? "\n— " + q.source : "")).join("\n\n"),
    });
    people.push({
      // (the profile's spelling of the name when there is one, e.g. "Dato’" with a curly apostrophe)
      // key: group + "-" + profileSlug(p.name), title: p.name, order: i,
      key: group + "-" + profileSlug(p.name), title: pr ? pr.name : p.name, order: i,
      body: pr ? (pr.overview || []).map((t) => `<!-- wp:paragraph -->\n<p>${escHtml(t)}</p>\n<!-- /wp:paragraph -->`).join("\n\n") : "",
      image: img("people/" + (p.photo || p.name + ".png")),
      meta,
    });
  });
}

// jobs: js/jobs-data.js, with the shorter names the Careers page lists them by
const JW = {};
vm.runInNewContext(read(path.join(ND, "js/jobs-data.js")), { window: JW });
const careersHtml = read(path.join(ND, "careers.html"));
const unbullet = (t) => String(t).replace(/^(&bull;|•)\s*/, "");
const jobs = JW.SKRINE_JOBS.map((j, i) => {
  const listed = careersHtml.match(new RegExp(`href="job\\.html\\?j=${j.slug}">([^<]+)</a>`));
  const short = listed ? listed[1].replace(/&amp;/g, "&").trim() : "";
  return {
    key: j.slug, slug: j.slug, title: j.title, order: i,
    meta: {
      group: j.group, short_title: short && short !== j.title ? short : "",
      intro: (j.intro || []).join("\n"),
      sections: (j.sections || []).map((s) => "## " + s.heading + "\n" + s.items.map(unbullet).join("\n")).join("\n\n"),
      location: j.location || "",
    },
  };
});

// Life at Skrine stories (Professional Development talks, Skrine Dragons, Sports & Social, Social Responsibility,
// Skrine Awards): js/life-full-data.js, one post each. Featured image: the first gallery photo (the list photo is
// the same picture, smaller), else the list photo. Stories with a page but not in their section's list stay
// unlisted ("Hide from the list"), so the pages look as before.
const LW = {};
vm.runInNewContext(read(path.join(ND, "js/life-data.js")) + read(path.join(ND, "js/life-full-data.js")), { window: LW });
const lifeListed = new Set(Object.values(LW.SKRINE_LIFE).flat().map((x) => x.slug));
const lifeArchived = new Set(Object.values(LW.SKRINE_LIFE).flat().filter((x) => x.archived).map((x) => x.slug));
const lifeCard = {};
for (const it of Object.values(LW.SKRINE_LIFE).flat()) lifeCard[it.slug] = it.image;
const life = Object.values(LW.SKRINE_LIFE_FULL).map((f) => ({
  key: f.slug, slug: f.slug, title: f.title, date: f.date,
  image: (f.gallery.length && img("images/life/" + f.gallery[0])) || img(lifeCard[f.slug] || f.image || ""),
  gallery: f.gallery.map((g) => img("images/life/" + g)).filter(Boolean),
  body: (f.body || []).join("\n"),
  // meta: { section: f.section, videos: (f.videos || []).join("\n"), unlisted: lifeListed.has(f.slug) ? "" : "1", featured: "" },
  // 2.30.0: stories marked "archived" in js/life-data.js come in ticked "Archive"
  meta: { section: f.section, videos: (f.videos || []).join("\n"), unlisted: lifeListed.has(f.slug) ? "" : "1", featured: "", archived: lifeArchived.has(f.slug) ? "1" : "" },
}));
if (life.length < 10) throw new Error("life data format changed");

// 2.28.0: the Awards page (js/awards-data.js): the directories (Awards → Directories, with their badges) and one post
// per honour (Awards → All Awards), ticked into its directory. Its date: "12 December 2026" → 2026-12-12.
const AWW = {};
vm.runInNewContext(read(path.join(ND, "js/awards-data.js")), { window: AWW });
const MONTHS = ["january", "february", "march", "april", "may", "june", "july", "august", "september", "october", "november", "december"];
const awardDate = (s, year) => {
  const m = String(s || "").trim().match(/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
  const mi = m ? MONTHS.indexOf(m[2].toLowerCase()) : -1;
  if (mi < 0) return (year || "2000") + "-01-01";
  return m[3] + "-" + String(mi + 1).padStart(2, "0") + "-" + String(+m[1]).padStart(2, "0");
};
const awardDirs = AWW.SKRINE_AWARDS.map((d) => ({ key: d.slug, name: d.name, about: d.about || "", badge: img(d.badge) || "", accolade: d.accolade || "", year: d.year || "" }));
const awards = [];
for (const d of AWW.SKRINE_AWARDS) d.entries.forEach((e, i) => awards.push({
  key: d.slug + ":" + e.slug, slug: e.slug, title: e.title, date: awardDate(e.date, e.year), order: i, award_dir: d.slug,
  body: e.body || "", meta: { year: e.year || "" },
}));
if (awardDirs.length < 5 || awards.length < 50) throw new Error("awards data format changed");
console.log("awards: " + awardDirs.length + " directories · " + awards.length + " honours");
// the design's PDFs linked from the write-ups ("files/awards/…") go into the theme, where js/awards.js finds them
if (fs.existsSync(path.join(ND, "files/awards"))) {
  fs.mkdirSync(path.join(OUT, "files/awards"), { recursive: true });
  for (const f of fs.readdirSync(path.join(ND, "files/awards"))) fs.copyFileSync(path.join(ND, "files/awards", f), path.join(OUT, "files/awards", f));
}

for (const r of [...alerts, ...news, ...life, ...awards]) for (const m of (r.body || "").matchAll(/(?<![\w./-])images\/[^"'\s)&<>?]+/g)) img(decodeURIComponent(m[0]));

write("seed/people.json", JSON.stringify(people));
write("seed/alerts.json", JSON.stringify(alerts));
write("seed/alerts_archive.json", JSON.stringify(alertsArchive));
write("seed/publications.json", JSON.stringify(publications));
write("seed/news.json", JSON.stringify(news));
write("seed/deals.json", JSON.stringify(deals));
write("seed/jobs.json", JSON.stringify(jobs));
write("seed/life.json", JSON.stringify(life));
write("seed/award-dirs.json", JSON.stringify(awardDirs));
write("seed/awards.json", JSON.stringify(awards));
// practice areas: one post each (Practice Areas in wp-admin); sectors and the other disputes pages stay as data for now
const PR = practiceSeed(ND);
write("seed/practices.json", JSON.stringify(PR.seeds));
write("seed/sectors.json", JSON.stringify(PR.sectorSeeds));   // Sectors in wp-admin (inc/sectors.php)
// (2.25.0) Skrine → Import → Testimonials: the Dec 2026 directory testimonials put into lawyers, practice
// areas (and their disputes pages) and sectors that were imported before, replacing their older quotes
{
  const TPR = (W.SKRINE_TESTIMONIALS || {}).practices || {};
  const pick = (type, r, keys) => {
    const meta = {};
    keys.forEach((k) => { if (r.meta && typeof r.meta[k] === "string") meta[k] = r.meta[k]; });
    return Object.keys(meta).length ? { type, key: r.key, meta } : null;
  };
  const testi = [].concat(
    people.filter((r) => TESTI_PEOPLE[r.key.replace(/^[a-z]+-/, "")] || Object.keys(TESTI_PEOPLE).some((k) => r.key.endsWith("-" + k))).map((r) => pick("skrine_person", r, ["quotes"])),
    PR.seeds.filter((r) => TPR[r.slug] || r.meta.kind === "dispute-area" || r.meta.d_quotes).map((r) => pick("skrine_practice", r, ["quotes", "d_quotes"])),
    PR.sectorSeeds.filter((r) => TPR[r.slug] || r.meta.d_quotes).map((r) => pick("skrine_sector", r, ["quotes", "d_quotes"]))
  ).filter(Boolean);
  write("seed/testimonials.json", JSON.stringify(testi));
  console.log("testimonials: " + testi.length + " posts to update");
}

// the Archive: its sections (COVID-19, Legal Insights) and every article with its text (inc/archive.php)
{
  const AW = {};
  vm.runInNewContext(read(path.join(ND, "js/archive-collections.js")) + read(path.join(ND, "js/archive-data/index.js")), { window: AW });
  const COLS = AW.SKRINE_ARCHIVE_COLLECTIONS, INDEX = AW.SKRINE_ARCHIVE_INDEX;
  const TEXT = {};
  for (const f of fs.readdirSync(path.join(ND, "js/archive-data")).filter((x) => x !== "index.js")) {
    vm.runInNewContext(read(path.join(ND, "js/archive-data", f)), { window: { SKRINE_ARCHIVE_TEXT: TEXT } });
  }
  const cols = Object.keys(COLS).map((key) => Object.assign({ key }, COLS[key]));
  const items = [];
  let missing = 0;
  for (const key of Object.keys(INDEX)) {
    INDEX[key].forEach((it, i) => {
      const blocks = (TEXT[key + "-" + it.date.slice(0, 4)] || {})[it.slug];
      if (!blocks) missing++;
      items.push({
        key: key + ":" + it.slug, slug: it.slug, title: it.title, date: it.date, order: i, collection: key,
        body: (blocks || []).join("\n"), meta: { issue: it.issue || "", authors: (it.authors || []).join("\n"), link: "" },
      });
    });
  }
  if (!items.length) throw new Error("archive data format changed");
  write("seed/archive-collections.json", JSON.stringify(cols));
  write("seed/archive.json", JSON.stringify(items));
  console.log(`archive: ${cols.length} sections · ${items.length} articles` + (missing ? ` (${missing} without text)` : ""));
}
write("content/practice-base.json", JSON.stringify(PR.base) + "\n");
// WordPress refuses SVG uploads; those stay theme files
const mediaList = [...media].filter((r) => fs.existsSync(path.join(OUT, r)) && !/\.svg$/i.test(r)).sort();
write("seed/media.json", JSON.stringify(mediaList, null, 1));

// 2.22.0: the files (PDFs, pictures) the content still links to on www.skrine.com. Skrine → Import downloads each
// into the Media Library from skrine.com and points every link at the copy (inc/importer.php, "Old site files"),
// so the theme zip does not carry them (a copy is kept as skrine-old-files.zip, outside the theme)
{
  const files = new Set();
  const seenLower = new Set(); // skrine.com's addresses ignore case ("/skrine/media/assets/x.pdf" = "/Skrine/media/Assets/x.pdf"): one copy
  const isFile = (u) => /\/media\/|\/getattachment\/|\.(pdf|docx?|xlsx?|pptx?|zip)([?#]|$)/i.test(u);
  for (const f of ["alerts", "alerts_archive", "publications", "news", "archive", "people", "practices", "life"]) {
    const p = path.join(OUT, "seed", f + ".json");
    if (!fs.existsSync(p)) continue;
    const s = read(p).replace(/\\\//g, "/");
    for (let u of s.match(/https?:\/\/(?:www\.)?skrine\.com[^"\s<>)\\]*/gi) || []) {
      u = u.replace(/[.,;]+$/, "").replace(/&amp;/g, "&");
      const low = u.toLowerCase().replace(/^https?:\/\/(www\.)?/, "");
      if (isFile(u) && !seenLower.has(low)) { seenLower.add(low); files.add(u); }
    }
  }
  write("seed/old_files.json", JSON.stringify([...files].sort(), null, 1));
  console.log(`old site files to copy: ${files.size}`);
}

/* ---------- clean addresses (inc/pretty-urls.php) ----------
   On /insights/alerts/<alert> the item is not in the address's ?query any more: the theme's copies of the
   scripts read the page's query from window.SKRINE_QS (set by WordPress) instead of location.search. */
{
  let n = 0;
  for (const f of fs.readdirSync(path.join(OUT, "js")).filter((x) => x.endsWith(".js"))) {
    const file = path.join(OUT, "js", f);
    const src = fs.readFileSync(file, "utf8");
    const out = src
      .split("new URLSearchParams(location.search)").join("new URLSearchParams(window.SKRINE_QS || location.search)")
      .split("location.search.match(").join("(window.SKRINE_QS || location.search).match(");
    if (out !== src) { fs.writeFileSync(file, out); n++; }
  }
  if (n < 15) throw new Error("clean addresses: only " + n + " scripts read location.search (expected 19)");
}

/* ---------- theme files ---------- */
write("index.php", "<?php\n// Fallback template: show the home page design.\nrequire get_template_directory() . '/front-page.php';\n");
// 2.33.2: a plain page template for pages the design doesn't have (e.g. Complianz's Cookie Policy). Before this, such
// pages fell through to index.php and showed the home page. It uses the PDPA Notice's look: the page's title, then its
// content as written in WordPress (blocks and shortcodes run as normal).
{
  const legal = fs.readFileSync(path.join(OUT, "page-pdpa-notice.php"), "utf8");
  const call = "<?php skrine_page_content( 'pdpa-notice' ); ?>";
  if (!legal.includes(call)) throw new Error("page.php: the PDPA Notice template changed shape");
  const body = "<?php while ( have_posts() ) : the_post(); ?>\n<header class=\"page-head reveal\">\n  <h1 class=\"page-title\"><?php the_title(); ?></h1>\n</header>\n<article class=\"legal-body reveal\">\n<?php the_content(); ?>\n</article>\n<?php endwhile; ?>";
  write("page.php", legal.replace("generated from the design by wordpress-theme/build.js. The wording inside <main> is the page's content in WordPress.", "any page the design has no template for (2.33.2): the page's own title and content, in the PDPA Notice's layout.").replace(call, body).replace(/\s*<script src="[^"]*\/js\/legal\.js[^"]*"><\/script>/, ""));
}
// Version: 2.9.0 → 2.10.0 (the older alerts in the Archive) → 2.11.0 (reCAPTCHA on the forms) → 2.12.0 (Rank Math keywords for alerts and news) → 2.12.1 (the Customizer opens again) → 2.12.2 (the same for text fields) → 2.12.3 (SEO keywords: alerts and news status and button) → 2.12.4 (the Contact thank-you message) → 2.13.0 (AEO: structured data, llms.txt, AI crawlers) → 2.13.1 (announcement: one close button) → 2.13.2 (reCAPTCHA notice instead of the badge) → 2.13.3 (Google Analytics with Consent Mode) → 2.13.4 (site security: headers, XML-RPC off, usernames and versions hidden) → 2.14.0 (AEO: common questions, rankings in the structured data, China and India Desk) → 2.14.1 (common questions in the mock-up only) → 2.14.2 (News and Events: the Visual editor tab works again) → 2.15.0 (People: practice area list, boxes with examples, profile preview) → 2.16.0 ("Before you publish" checks and length guides) → 2.17.0 (page wording in plain boxes) → 2.17.1 (page wording: live preview) → 2.18.0 (Deals, Events, Alerts footnotes, Publications: easier fields and previews) → 2.19.0 (Practice Areas: boxes, tabs, preview, checks) → 2.19.1 (Practice Areas: preview of a draft) → 2.20.0 (Alerts: automatic footnote numbers, section headings for On this page; no Slug box on Tags and Topics) → 2.21.0 (Cloudflare: visitors' own addresses, Cloudflare scripts in the CSP, status line) → 2.21.1 (hero photo and smooth scrolling with LiteSpeed Combine/Minify) → 2.22.0 (alerts: Related documents; import: old site files into the Media Library) → 2.23.0 (Sectors: boxes, tabs, disputes note, preview) → 2.23.1 (profiles: the whole bio) → 2.24.0 (the mock-up changes: hero, Global Reach, deals showcase and pills, sectors link, Careers and Contact wording) → 2.24.1 (hero word colours with LiteSpeed CSS Minify) → 2.24.2 (smooth scrolling over the ranked carousel) → 2.24.3 (carousels ignore the pointer while the page glides) → 2.24.4 (alerts: source links out of On this page, safelinks unwrapped) → 2.24.5 (profiles: the bio justified) → 2.24.6 (practice areas: Recognition cards) → 2.24.7 (deals: highlight stays on its row; Recognition cards all one layout) → 2.25.0 (the Dec 2026 directory testimonials: lawyers, practice areas, sectors; Import → Testimonials) → 2.25.1 (sector with testimonials: photo and quotes as one blended panel) → 2.26.0 (Analytics reads the cookie choice from Complianz as well as CookieYes) → 2.26.1 (a footer menu link to #cookie-settings reopens the cookie banner) → 2.26.2 (Complianz's floating Manage consent tab hidden) → 2.26.3 (Recognition cards re-ordered) → 2.26.4 (Recognition result muted, no pill) → 2.27.0 (Awards page) → 2.28.0 (Awards editable in wp-admin, final design) → 2.28.1 (Awards links on the home page and Our Story) → 2.28.2 (Awards rows: accolade line removed) → 2.29.0 (Social Responsibility chapter, home page announcement, Contact and Dragons wording, award tilt and header) → 2.29.1 (Global Network text justified) → 2.30.0 (Careers photos editable in every chapter, China Desk in Mandarin, mock-up wording) → 2.31.0 (home: Chambers 2027 and individually ranked, loading screen, firm awards roll removed; Life at Skrine: Archive; talks without pages; Sports & Social list) → 2.32.0 (Selected Matters: only typed matters, none = no section; sectors get Recognition and Selected Matters) → 2.32.1 (zooming globe; deals arrows clickable again) → 2.33.0 (Partners' write-ups import with Put back; no Insights on Dispute Resolution topics) → 2.33.1 (firm awards roll back on the home page) → 2.33.2 (page.php: plain pages such as the Cookie Policy) → 2.33.3 (banner: Cookie Policy link hidden) → 2.34.0 (own Recognition and Selected Matters only; "&" in practice area names; smooth Our Work rows) → 2.34.1 (Recognition as a rolling panel) → 2.34.2 (Alert tag and senior associate + icon removed) → 2.34.3 (sectors band; Sports & Social stories; smooth Our Work) → 2.34.4 (Mergers and Acquisitions removed) → 2.34.5 (Professional Liability and Indemnity removed) → 2.34.6 (Restructuring and Insolvency advisory + disputes) → 2.34.7 (Partners' write-ups second batch for items 1–13: new Construction and Projects pages, one Corporate / M&A page, Dispute Resolution sub-practices; quote band flicker fixed) → 2.34.8 (own quotes per side; Tax and Revenue) → 2.34.9 (Wills, Probate and Estate Administration) → 2.34.10 (quote band carries on after a pause) → 2.34.11 (Read more on Selected Matters; Maritime disputes write-up; Firm awards label without the years) → 2.34.12 (alert list numbering: 1, 2, 3 across separate lists; no extra 1. on indented lists) → 2.34.13 (sector Our Work points as numbered rows) → 2.35.0 (List settings for numbered lists in alerts) → 2.35.1 (legal pages on one centred column) → 2.36.0 (older alerts Nov 2018 – Dec 2023 with full text in the Archive) → 2.36.1 (all 2026 alerts on the Alerts page) → 2.36.2 (no Archive label above the alert months) → 2.37.0 (Archive link for alerts and publications in wp-admin) → 2.37.1 (Archive label also gone from the saved Alerts page) → 2.37.2 (Archive button under the Alerts months list) → 2.37.3 (desk hero photo on wide screens; 中文 pill first) → 2.37.4 (Partners' write-ups third batch: disputes pages share Recognition) → 2.37.5 (Archive button label shortened) → 2.37.6 (old Construction page stays gone; one contact list for Consumer Products and Industrials & Manufacturing) → 2.37.7 (sector Disputes button opens its own disputes page when Dispute Resolution lists it) → 2.37.8 (sector disputes pages: Our Work in the sector design) → 2.37.9 (one Key Contacts box when a sector's Disputes contacts are the same people) → 2.37.10 (Individually ranked: Chambers 2027 only, list shows in the Customizer, link under Awards; loading screen vs LiteSpeed; theme screenshot) → 2.37.11 (practice area Disputes button opens its own disputes page when Dispute Resolution lists it) → 2.38.0 (Alerts > Card pictures) → 2.38.0 (Alerts > Card pictures) → 2.38.1 (more than 12 Key Contacts: under the overview, full width; Co-Head on Dispute Resolution; quotes band at its longest quote height) → 2.39.0 (China Desk: 简体 / 繁體 / English) → 2.39.1 (China Desk in KaiTi; icons fixed) → 2.39.2 (Privacy and Data Protection: "[To be added later]" line out of Our Work) → 2.39.3 (China Desk: classic 楷体 webfont, theme fonts for English) → 2.39.4 (People search: name matches only) → 2.39.5 (China Desk: 繁體 works with LiteSpeed; Chinese text larger) → 2.39.6 (China Desk: installed KaiTi first; larger section bar) → 2.39.7 (China Desk: LXGW WenKai again, larger) → 2.39.8 (China Desk: self-hosted WenKai, fast; Noto Serif dropped) → 2.39.9 (China Desk: heavier classic 楷体) → 2.40.0 (China Desk: insights as photo cards; heavier title) → 2.40.1 (China Desk: +10 title applied; font files versioned) → 2.40.2 (China Desk: space under the language pill) → 2.40.3 (home: All Cases and Transactions News) → 2.40.4 (menu: Alerts → Legal Updates) → 2.40.5 (home: Spotlight label → Insights) → 2.40.6 (Legal 500 ranked lawyers, footer without Archive, Preetha Pillai: write-up and no Publications) → 2.40.7 (Alerts page named Legal Updates; profiles show all publications and talks) → 2.40.8 (Memberships → Directorships on profiles) → 2.40.9 (new IP, IP Disputes and TMT Disputes write-ups; third batch) → 2.41.23 (China Desk button 中文) → 2.41.24 (swipe or drag every carousel; bigger polaroids on phones; People tagline with Senior Associates) → 2.41.25 (desk background photos in the Customizer) → 2.41.26 (saved addresses moved to www.skrine.com, broken photo addresses repaired) → 2.41.27 (a space after skrine.com in saved lists repaired, plus a safety net on printed addresses) → 2.42.0 (forms: "Email isn't set up yet" asks visitors to email instead) → 2.42.1 (Subscribe title lined up) → 2.42.2 (duplicate Legal Updates: the last-edited copy wins) → 2.43.0 (forms: email-instead notice shows on page open, form greyed out) → 2.42.3 (Cloudflare status check) → 2.43.1 (Cloudflare status check) → 2.44.0 (Pupil application email: letter with a details table; test button) → 2.45.0 (enquiry email as a table; test button) → 2.46.0 (subscriber email as a table with the total; returning subscribers; test button) → 2.47.0 (one-time setup tools hidden from the menu) → 2.47.1 (Legal Update buttons read "Read Articles/Alerts") → 2.47.2 (… now "Read Article/Alert", singular) → 2.47.3 (profile bio: first paragraph the same width as the rest) → 2.47.4 (profile bio: full width, as the cards below) → 2.48.0 (the old China Desk's Chinese alerts: Legal Updates → Chinese alerts (old site), Import / Put back; China Desk lists only its alerts; switch for the main lists; old Chinese addresses redirect) → 2.48.1 (Chinese Legal Updates: authors from the Chinese credit lines, filled in by Import) → 2.48.2 (numbered lists as on the old site for the Chinese alerts and COVID-19 articles; List settings for Archive items) → 2.48.3 (China Desk cards: each Chinese insight its own picture from Purchased Images, Set / Put back); same as SKRINE_VERSION in src/functions.php → 2.40.10 (header lines redraw on resize) → 2.40.11 (IP associations tab; updates never undo WordPress edits) → 2.40.12 (ranked-lawyer counts follow the names list) → 2.40.13 (Our Story letter one size) → 2.40.14 (People cards: "&" everywhere) → 2.40.15 (Contact: full address) → 2.40.16 (EUROCHAM/AMCHAM, India Desk arbitration, China Desk 简体/English) → 2.40.17 (experience sub-headings) → 2.40.18 (announcement: pop-up once, then a corner card; pictures of any shape) → 2.40.19 (announcement: three designs, second button, corner options, delay, every page) → 2.40.20 (experience sub-points) → 2.40.21 (credentials sub-points) → 2.41.0 (Legal Updates → New pictures: Purchased Images for the sectors and the updates in Insights / the 4 latest, with Put back) → 2.41.1 (sectors with quotes: the whole photo on top, the quotes band underneath) → 2.41.2 (people card backs: no "…") → 2.41.3 (announcement: Memo without the red edge, more choices) → 2.41.4 (no previous / next in the senior associate pop-up) → 2.41.5 (desk insights: chosen pictures; India Desk Legal Updates as photo cards) → 2.41.6 (People cards: no "Practice areas" heading) → 2.41.7 (loading screen on every page) → 2.41.8 (profile overview paragraphs) → 2.41.9 (home on phones: smooth background, publications as text rows) → 2.41.10 (Sectors on phones: photo cards; Related profiles: name only) → 2.41.11 (News & Events on phones: filters first, full cards; Related profiles: role back) → 2.41.12 (Legal Updates address; all disputes pages as practice area tags) → 2.41.13 (disputes tags read "… Disputes") → 2.41.14 (Deals: drag to reorder) → 2.41.15 (Legal Update tags: suggested re-tagging with Apply / Put back) → 2.41.16 (no "Dispute Resolution" tag on Legal Updates) → 2.41.17 (update label follows its first tag) → 2.41.18 (Alerts → Legal Updates wording everywhere) → 2.41.19 (Insights by tags only) → 2.41.20 (panel headings singular) → 2.41.21 (Panel memberships: own switch and list per person) → 2.41.22 (profiles: "Credentials" title)
write("style.css", `/*
Theme Name: Skrine
Theme URI: https://www.skrine.com
Author: Skrine
Description: The Skrine website design. People, Alerts (with Import from Word and a live preview), Publications, News, Upcoming Events, Deals, Jobs (each can be hidden without deleting it) and Life at Skrine stories are edited in wp-admin; the home page, Careers, Professional Development, Skrine Dragons and Sports & Social in Appearance → Customize (live preview); the site search covers all of it; page wording is each page's content; the menu and footer are in Appearance. After activating, run Skrine → Import once.
Version: 2.48.3
Requires at least: 6.0
Requires PHP: 7.4
Text Domain: skrine
*/
/* All styling lives in /css; each page template loads what it needs. */
`);

console.log(`life at skrine: ${life.length} stories (${life.filter((x) => x.meta.section === "development").length} talks) · ${life.reduce((a, x) => a + x.gallery.length, 0)} gallery photos`);
console.log(`pages ${pages.length + 1} · alerts ${alerts.length} (${alerts.filter((a) => a.body).length} full) · older alerts (Archive) ${alertsArchive.length} · publications ${publications.length} · news ${news.length} (${news.filter((n) => n.body).length} full) · deals ${deals.length} · jobs ${jobs.length}`);
console.log(`media to import: ${mediaList.length} · missing images: ${[...media].length - mediaList.length}`);
