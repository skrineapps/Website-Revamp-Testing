const fs=require('fs');global.window={};
const R='c:/Users/victoria.foo/GITHUB/Website-Revamp-Testing/new design/js/';
require(R+'alerts-data.js');require(R+'alerts-full-data.js');
const A=window.SKRINE_ALERTS,F=window.SKRINE_ALERTS_FULL;
const slugify=s=>String(s).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g,"").replace(/[’'.]/g,"").replace(/[^a-z0-9]+/g,"-").replace(/^-|-$/g,"").slice(0,80).replace(/-$/,"");
const dec=s=>s.replace(/&amp;/g,'&').replace(/&#39;|&rsquo;|&lsquo;/g,"'").replace(/&ldquo;|&rdquo;|&quot;/g,'"').replace(/&ndash;|&mdash;/g,'-').replace(/&nbsp;/g,' ');
const norm=s=>dec(s).toLowerCase().replace(/[’‘]/g,"'").replace(/[“”]/g,'"').replace(/[–—]/g,'-').replace(/[\s\p{P}\p{S}]+/gu,' ').trim();
const items=[];
for(const f of fs.readdirSync('.').filter(f=>/^list\d*\.html$/.test(f))){
 const h=fs.readFileSync(f,'utf8');
 const re=/href='(\/insights\/alerts\/[^']+)'[\s\S]*?<span class="day">(\d+)<\/span>\s*<span class="monthyear">([^<]+)<\/span>[\s\S]*?<h4 class="title">([\s\S]*?)<\/h4>/g;let m;
 while(m=re.exec(h)) items.push({url:m[1],day:m[2],my:m[3],title:m[4].trim()});
}
const byT={};items.forEach(i=>byT[norm(i.title)]=i);
const out=[],miss=[];
for(const a of A){const s=slugify(a.title);if(F[s])continue;
 let i=byT[norm(a.title)];
 if(!i){const n=norm(a.title);i=items.find(x=>{const t=norm(x.title);return t.length>15&&n.length>15&&(t.includes(n)||n.includes(t))})}
 if(i)out.push({slug:s,url:i.url,title:a.title,date:a.date});else miss.push(a.date+' '+a.title);}
console.log('listing items',items.length,'matched',out.length,'missing',miss.length);console.log(miss.join('\n'));
fs.writeFileSync('todo.json',JSON.stringify(out,null,1));
