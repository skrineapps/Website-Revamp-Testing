const fs=require('fs');const {JSDOM}=require('../tools/node_modules/jsdom');const parse=require('./parse.js');
const todo=require('./todo.json');const out=[];
todo.forEach((t,i)=>{const html=fs.readFileSync('pages/'+i+'.html','utf8');
 const doc=new JSDOM(html,{url:'https://www.skrine.com'+t.url}).window.document;
 const r=parse(doc,'https://www.skrine.com'+t.url);out.push(Object.assign({i,slug:t.slug,url:t.url,title:t.title,ddate:t.date},r));});
fs.writeFileSync('raw.json',JSON.stringify(out,null,1));
out.forEach(r=>console.log(r.i,r.error||'',(r.blocks||[]).length,(r.notes||[]).length,r.date,'|',r.ddate));
