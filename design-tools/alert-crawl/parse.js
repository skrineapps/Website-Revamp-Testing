module.exports = function parse(doc, pageUrl) {
  const location = { href: pageUrl };
  const BLOCK = /^(P|DIV|H1|H2|H3|H4|H5|H6|UL|OL|TABLE|HR|BLOCKQUOTE|SECTION|ARTICLE|CENTER)$/;
  const KEEP = { STRONG: 1, B: 1, EM: 1, I: 1, SUP: 1, SUB: 1, A: 1, BR: 0, U: 1, IMG: 1 };
  const esc = (s) => s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
  const escA = (s) => esc(s).replace(/"/g, "&quot;");
  const noteNum = (h) => { const m = /#_?(?:edn|ftn|ednref|ftnref)(\d+)/i.exec(h || ""); return m ? +m[1] : 0; };

  // inline HTML of a node, with only simple tags kept
  function inl(n) {
    if (n.nodeType === 3) return esc(n.nodeValue.replace(/\s+/g, " "));
    if (n.nodeType !== 1) return "";
    const t = n.tagName;
    const kids = () => Array.from(n.childNodes).map(inl).join("");
    if (t === "BR") return "\n";
    if (t === "SCRIPT" || t === "STYLE") return "";
    if (t === "SUP") {
      const a = n.querySelector("a[href]");
      const k = a && noteNum(a.getAttribute("href"));
      if (k) return '<sup><a href="#note-' + k + '" id="ref-' + k + '">' + k + "</a></sup>";
      return "<sup>" + kids() + "</sup>";
    }
    if (t === "A") {
      const h = n.getAttribute("href") || "";
      const inner = kids().replace(/<\/?u>/g, "");
      // a note link written as <a>[5]</a>, <a><sup>1</sup>]</a> or <a>&sup1;</a>
      const nm = /^#_?(?:edn|ftn)(\d+)$/i.exec(h);
      if (nm) return '<sup><a href="#note-' + nm[1] + '" id="ref-' + nm[1] + '">' + nm[1] + "</a></sup>";
      if (!h || /^#/.test(h) || /^javascript/i.test(h)) return inner;
      const ext = /^https?:/i.test(h) && !/^https?:\/\/(www\.)?skrine\.com/i.test(h);
      return '<a href="' + escA(h) + '"' + (ext ? ' target="_blank" rel="noopener"' : "") + ">" + inner + "</a>";
    }
    if (t === "IMG") { const s = n.getAttribute("src"); return s ? '<img src="' + escA(new URL(s, location.href).href) + '" alt="' + escA(n.getAttribute("alt") || "") + '">' : ""; }
    if (t === "B") return "<strong>" + kids() + "</strong>";
    if (t === "I") return "<em>" + kids() + "</em>";
    if (KEEP[t]) { const k = kids(); return k.trim() ? "<" + t.toLowerCase() + ">" + k + "</" + t.toLowerCase() + ">" : k; }
    return kids(); // span, font, etc.
  }
  function listHtml(n) {
    const tag = n.tagName.toLowerCase();
    const items = Array.from(n.children).filter((c) => c.tagName === "LI").map((li) => {
      const parts = Array.from(li.childNodes).map((c) => (c.nodeType === 1 && /^(UL|OL)$/.test(c.tagName) ? listHtml(c) : inl(c))).join("");
      return "<li>" + tidy(parts.replace(/\n/g, " ")) + "</li>";
    });
    return "<" + tag + ">" + items.join("") + "</" + tag + ">";
  }
  function tableHtml(n) {
    const rows = Array.from(n.querySelectorAll("tr")).map((tr) => "<tr>" + Array.from(tr.children).map((c) => {
      const tg = c.tagName === "TH" ? "th" : "td";
      const sp = (c.colSpan > 1 ? ' colspan="' + c.colSpan + '"' : "") + (c.rowSpan > 1 ? ' rowspan="' + c.rowSpan + '"' : "");
      return "<" + tg + sp + ">" + tidy(inl(c).replace(/\n+/g, "<br>")) + "</" + tg + ">";
    }).join("") + "</tr>");
    return "<table>" + rows.join("") + "</table>";
  }
  function tidy(s) {
    return s.replace(/ /g, " ").replace(/ {2,}/g, " ").replace(/<(strong|em|u|sup|sub)>\s*<\/\1>/g, " ")
      .replace(/<\/(strong|em)>(\s*)<\1>/g, "$2").trim();
  }
  const textOf = (h) => h.replace(/<[^>]+>/g, "").replace(/&nbsp;/g, " ").trim();

  function blocks(root) {
    const out = [];
    let buf = "";
    const flush = () => {
      buf.split("\n").forEach((line) => {
        const t = tidy(line);
        if (!textOf(t) && !/<img/.test(t)) return;
        out.push({ k: "p", h: t });
      });
      buf = "";
    };
    (function walk(n) {
      Array.from(n.childNodes).forEach((c) => {
        if (c.nodeType === 1 && /^(UL|OL)$/.test(c.tagName)) { flush(); out.push({ k: "list", h: listHtml(c) }); return; }
        if (c.nodeType === 1 && c.tagName === "TABLE") { flush(); out.push({ k: "table", h: tableHtml(c) }); return; }
        if (c.nodeType === 1 && /^H[1-6]$/.test(c.tagName)) { flush(); const t = tidy(inl(c).replace(/\n/g, " ")); if (textOf(t)) out.push({ k: "h", h: t }); return; }
        if (c.nodeType === 1 && c.tagName === "HR") { flush(); out.push({ k: "hr" }); return; }
        if (c.nodeType === 1 && BLOCK.test(c.tagName)) { flush(); walk(c); flush(); return; }
        buf += inl(c);
      });
    })(root);
    flush();
    return out;
  }

  const box = doc.querySelector('.articleWriteup .col-md-10');
  if (!box) return { error: 'no article box' };
  const dateEl = doc.querySelector('.article-date');
  const date = dateEl ? dateEl.textContent.trim() : '';
  box.querySelectorAll('h1.leftTitle, .article-date, .spacer50, script, style').forEach((x) => x.remove());
  const notes = [];
  box.querySelectorAll('[id^="edn"], [id^="ftn"]').forEach((d) => {
    const a = d.querySelector('a[href]');
    const k = (a && noteNum(a.getAttribute('href'))) || +(/\d+/.exec(d.id) || [0])[0];
    if (!k) return;
    const c = d.cloneNode(true);
    // the back link ("1", "[1]", "¹"), with its <sup> when that holds nothing else
    const back = c.querySelector('a[href*="ednref"], a[href*="ftnref"]') || c.querySelector('a[href^="#_"]');
    if (back) {
      const sup = back.parentElement && back.parentElement.tagName === 'SUP' && back.parentElement.textContent.trim() === back.textContent.trim() ? back.parentElement : null;
      (sup || back).remove();
    }
    notes.push({ n: k, html: tidy(inl(c).replace(/\n+/g, ' ')).replace(/^\[?\]?\s*/, '') });
    d.remove();
  });
  // notes written loose after the line (no element of their own): from each back link to the next line break
  const seen = new Set(notes.map((n) => n.n));
  Array.from(box.querySelectorAll('a[href*="_ednref"], a[href*="_ftnref"]')).forEach((a) => {
    const k = noteNum(a.getAttribute('href'));
    if (!k || seen.has(k)) return;
    const start = a.parentElement && a.parentElement.tagName === 'SUP' ? a.parentElement : a;
    const parts = [];
    let n = start.nextSibling;
    while (n && !(n.nodeType === 1 && (n.tagName === 'BR' || BLOCK.test(n.tagName) || (n.querySelector && n.querySelector('a[href*="_ednref"], a[href*="_ftnref"]'))))) {
      const next = n.nextSibling;
      parts.push(inl(n));
      n.remove();
      n = next;
    }
    start.remove();
    seen.add(k);
    notes.push({ n: k, html: tidy(parts.join('').replace(/\n+/g, ' ')) });
  });
  notes.sort((x, y) => x.n - y.n);
  return { date, blocks: blocks(box), notes };
};
