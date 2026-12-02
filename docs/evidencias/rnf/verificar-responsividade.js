const { chromium } = require('playwright');
const BASE='http://127.0.0.1:8080', OUT='/tmp/claude-0/resp/';
const larg=[[360,740,'celular'],[768,1024,'tablet'],[1366,768,'notebook'],[1920,1080,'monitor']];
const telas=[['login','/login',false],['catalogo','/catalogo',true],['emprestimo','/emprestimos/novo',true],['painel','/admin/painel',true]];
(async()=>{
 const b=await chromium.launch(); const res=[];
 console.log('Chromium', b.version());
 for (const [w,h,nome] of larg){
  const c=await b.newContext({viewport:{width:w,height:h},deviceScaleFactor:1}); const p=await c.newPage();
  await p.goto(BASE+'/login'); await p.fill('#email','admin@empresa.com.br'); await p.fill('#senha','Admin@123');
  for (const [t,url,auth] of telas){
   if(t==='login'){ const c2=await b.newContext({viewport:{width:w,height:h}}); const p2=await c2.newPage(); await p2.goto(BASE+url);
     const o=await p2.evaluate(()=>document.documentElement.scrollWidth-window.innerWidth); await p2.screenshot({path:`${OUT}${t}-${w}.png`}); res.push([t,w,o]); await c2.close(); continue; }
   if(!p.url().includes('painel')&&!p.url().includes('catalogo')&&!p.url().includes('emprestimos')&&p.url().includes('login')){ await Promise.all([p.waitForNavigation(),p.click('button[type=submit]')]); }
   await p.goto(BASE+url); await p.waitForTimeout(200);
   const o=await p.evaluate(()=>document.documentElement.scrollWidth-window.innerWidth);
   await p.screenshot({path:`${OUT}${t}-${w}.png`}); res.push([t,w,o]);
  }
  await c.close();
 }
 for (const r of res) console.log(r.join('\t'));
 await b.close();
})();
