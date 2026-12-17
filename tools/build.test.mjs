import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import {readFile} from 'node:fs/promises';
import {createHash} from 'node:crypto';
import {legalText} from '../src/legal-pages.js';
import { createOutput, adaptForBase, validateBase, validateRoutes, PAGES_BASE } from './build.mjs';

test('URL-Basis und Routen lassen weder Pfadausbruch noch mehrdeutige Ziele zu', () => {
  for (const base of ['../dist', '/a/', '//host', '/a?b', '/a/../b', '/a"']) assert.throws(() => validateBase(base));
  const app = { main: {} };
  const route = { path: '/', application: 'main', htmlLang: 'de', lineEnding: 'lf' };
  validateRoutes([route], app);
  for (const path of ['/../', '/%2e%2e/', '/a\\b/', '/A/', '/no-slash']) assert.throws(() => validateRoutes([{ ...route, path }], app));
  assert.throws(() => validateRoutes([route, route], app), /Doppelter/);
  assert.throws(() => validateRoutes([{ ...route, application: 'unknown' }], app), /Unbekannte/);
});

test('Pages-Anpassung erhält React-Routen, externe URLs und Query/Hash', () => {
  const source = 'const x={path:"/faq",src:"/media/image.png",href:"/faq?q=1#answer",external:"https://example.com/media/image.png"};';
  const result = adaptForBase(source, 'assets/main.js', PAGES_BASE);
  assert.ok(result.includes('path:"/faq"'));
  assert.ok(result.includes('src:"/smartdock-website/media/image.png"'));
  assert.ok(result.includes('href:"/smartdock-website/faq?q=1#answer"'));
  assert.ok(result.includes('https://example.com/media/image.png'));
});

test('Navigation unter Pages verdoppelt den Präfix nicht und verändert keine fremden Ziele', () => {
  const html = adaptForBase('<html><head></head></html>', 'index.html', PAGES_BASE);
  const script = html.match(/<script>([\s\S]*?)<\/script>/)[1];
  const context = { URL, window: {}, location: { href: 'https://example.com/smartdock-website/', origin: 'https://example.com' }, document: { addEventListener() {} } };
  vm.runInNewContext(script, context, { timeout: 100 });
  const navigate = context.window.__sdPagesUrl;
  assert.equal(navigate('/faq?q=1#answer'), '/smartdock-website/faq?q=1#answer');
  for (const target of ['/smartdock-website/faq', 'https://other.example/faq', 'mailto:smartdock@thitronik.de']) assert.equal(navigate(target), target);
});

test('Der Build erzeugt beide Anwendungen, fünf Sprach-Einstiege und alle historischen Seiten', async () => {
  const root = await createOutput();
  const pages = await createOutput(PAGES_BASE);
  assert.equal([...root.keys()].filter(name => name.endsWith('.html')).length, 138);
  assert.equal(root.size, 265);
  assert.equal(pages.size, root.size + 1);
  for (const language of ['', 'en/', 'fr/', 'nl/', 'es/']) {
    assert.ok(root.has(language + 'index.html'));
    assert.ok(root.get(language + 'positionhold/index.html').toString().includes('/assets/positionhold.js'));
  }
  assert.ok(root.has('ch/positionhold/index.html'));
  assert.ok(pages.has('.nojekyll'));
  for (const [name, bytes] of root) {
    if (!/\.(html|js|css|json)$/.test(name)) assert.deepEqual(pages.get(name), bytes, name);
    assert.ok(!name.startsWith('src/') && !name.startsWith('tools/') && !name.startsWith('docs/'));
  }
});

test('Wiederholte Builds sind ohne Uhrzeit, Netzwerk oder Zufallswerte identisch', async () => {
  for (const base of ['', PAGES_BASE]) {
    const first = await createOutput(base), second = await createOutput(base);
    assert.deepEqual([...second.keys()], [...first.keys()]);
    for (const [name, bytes] of first) assert.deepEqual(second.get(name), bytes, name);
  }
});

test('Dynamische Pages-Links sind schon vor dem Klick für neue Tabs korrekt', () => {
  const html = adaptForBase('<html><head></head></html>', 'index.html', PAGES_BASE);
  let observer;
  const context = { URL, window: {}, location: { href: 'https://example.com/smartdock-website/', origin: 'https://example.com' },
    document: { addEventListener() {}, documentElement: {} },
    MutationObserver: class { constructor(callback) { observer = callback; } observe() {} },
  };
  for (const [, script] of html.matchAll(/<script>([\s\S]*?)<\/script>/g)) vm.runInNewContext(script, context);
  const anchor = href => ({ nodeType: 1, href, matches: () => true, querySelectorAll: () => [],
    getAttribute() { return this.href; }, setAttribute(_, value) { this.href = value; } });
  for (const [input, expected] of [
    ['/faq', '/smartdock-website/faq'], ['/positionhold', '/smartdock-website/positionhold'],
    ['https://example.com/en/faq?q=1#answer', '/smartdock-website/en/faq?q=1#answer'],
    ['/smartdock-website/faq', '/smartdock-website/faq'],
    ['https://other.example/faq', 'https://other.example/faq'], ['#download-app', '#download-app'],
  ]) {
    const element = anchor(input);
    observer([{ type: 'childList', addedNodes: [element] }]);
    assert.equal(element.href, expected);
    observer([{ type: 'attributes', target: element }]);
    assert.equal(element.href, expected);
  }
});

test('Lokale Konfigurationsvorschau speichert wie Pages nur im aktuellen Tab', async () => {
  const { readFile } = await import('node:fs/promises');
  const source = await readFile(new URL('../src/preview.js', import.meta.url), 'utf8');
  for (const hostname of ['127.0.0.1', 'localhost', 'thitronik.github.io']) {
    let saved; let network = 0;
    const context = { URL, Request, Response, crypto: { randomUUID: () => 'test-id' },
      location: { hostname, href: 'http://' + hostname + '/' },
      sessionStorage: { setItem: (key, value) => { saved = { key, value: JSON.parse(value) }; } },
      window: { fetch: async () => { network++; throw Error('Unerwarteter Netzwerkzugriff'); } },
    };
    vm.runInNewContext(source, context);
    const response = await context.window.fetch('/hcgi/platform/api/collections/configuration_requests/records',
      { method: 'POST', body: JSON.stringify({ firstName: 'Test', email: 'test@example.invalid' }) });
    assert.equal(response.status, 200);
    assert.equal(network, 0);
    assert.equal(saved.value.preview, true);
    assert.equal(saved.key, 'smartdock-last-test-configuration');
  }
});

test('Hetzner-Bestätigung zeigt die Serverreferenz statt der lokalen Formularnummer', async () => {
  const { readFile } = await import('node:fs/promises');
  const source = await readFile(new URL('../src/preview.js', import.meta.url), 'utf8');
  const form={querySelector:selector=>selector==='[data-sd-privacy]'?{}:null};
  const context={URL,Request,Response,location:{hostname:'test.smartdock.de',href:'https://test.smartdock.de/',pathname:'/'},
    document:{addEventListener(){},activeElement:{closest:()=>form}},
    window:{fetch:async url=>new Response(JSON.stringify(url.includes('action=session')?{csrf:'test'}:{ok:true,id:'SD-0000-0123'}),{status:200})}};
  vm.runInNewContext(source,context);
  const response=await context.window.fetch('/hcgi/platform/api/collections/configuration_requests/records',{method:'POST',body:JSON.stringify({referenceNumber:'LOCAL-123456'})});
  const data=await response.json();
  assert.equal(data.id,'SD-0000-0123');assert.equal(data.referenceNumber,data.id);assert.equal(data.preview,false);
});

 test('Händlerseiten bleiben ohne Backend und enthalten keine geschützten Inhalte', async () => {
 const files = await createOutput(PAGES_BASE);
 for (const lang of ['', 'en/', 'fr/', 'nl/', 'es/']) {
 const html = files.get(lang+'haendlerbereich/index.html').toString();
 assert.ok(html.includes('/smartdock-website/assets/index-RRVGC1mK.js'));
 assert.ok(html.includes('noindex,nofollow'));
 }
 const js = files.get('assets/dealer-portal.js').toString();
 assert.ok(!/fetch\(|localStorage|sessionStorage/.test(js));
 const {dealerLink} = await import('../src/dealer-link.js');
 for (const lang of ['DE','EN','FR','NL','ES']) {
 const link = dealerLink(lang);
 assert.ok(files.has(link.href.slice(1)+'index.html'));
 assert.ok(link.children);
 }
 });

test('Händler-Sprachwechsel erhält die Seite und nutzt dieselbe Anwendung wie die Startseite', async () => {
  for (const base of ['', PAGES_BASE]) {
    const files = await createOutput(base);
    const bundle = files.get('assets/index-RRVGC1mK.js').toString();
    const source = bundle.match(/function JQ\(e,t\)\{[\s\S]*?(?=function Ek\()/)?.[0];
    assert.ok(source, 'Sprachrouting fehlt');
    const { dealerLink } = await import('../src/dealer-link.js');
    const translate = vm.runInNewContext('(' + source + ')', {sdDealerLink:dealerLink});
    for (const lang of ['DE', 'EN', 'FR', 'NL', 'ES']) {
      for (const current of ['/haendlerbereich', '/en/haendlerbereich/']) {
        assert.equal(translate(current, lang), dealerLink(lang).href);
      }
      const page = files.get((lang === 'DE' ? '' : lang.toLowerCase() + '/') + 'haendlerbereich/index.html').toString();
      const entry=page.match(/<script type="module" src="([^"]+)"/)[1];
      assert.equal(new URL(entry,'https://example.invalid').pathname,base+'/assets/index-RRVGC1mK.js');
      assert.equal(entry,files.get('index.html').toString().match(/<script type="module" src="([^"]+)"/)[1]);
      assert.ok(page.includes('id="root"'));
      assert.ok(!page.includes('<header'), 'Keine zweite Headerimplementierung');
    }
  }
});

test('Cookie-Auswahl zeigt gleichwertige Buttons mit getrennten Einwilligungsaktionen', async () => {
 const files = await createOutput();
 for (const name of ['index-RRVGC1mK.js','positionhold.js']) {
  const source=files.get('assets/'+name).toString();
  const at=source.lastIndexOf('children:e("cookie_accept_necessary")');
  const start=source.lastIndexOf('children:[',at)+'children:'.length;
  const end=source.indexOf(']})',at)+1;
  const jsx=(_type,props)=>props;
  const all=Object.assign(()=> 'all',{jsx});
  const buttons=vm.runInNewContext(source.slice(start,end),{r:{jsx},s:all,o:()=> 'necessary',i:()=> 'all',vt:null,Tt:null,e:key=>key});
  assert.equal(buttons.length,2);
  const visual=button=>JSON.stringify({variant:button.variant,className:button.className,style:button.style});
  assert.equal(visual(buttons[0]),visual(buttons[1]),name);
  assert.equal(buttons[0].style.background,'transparent');
  assert.equal(buttons[0].style.color,'hsl(var(--foreground))');
  assert.equal(buttons[0].style.boxShadow,'none');
  assert.equal(buttons[0].onClick(),'necessary');
  assert.equal(buttons[1].onClick(),'all');
 }
});

// #9: Die Wörterbücher liegen als Objektliterale im übernommenen Paket.
function dictionary(source, name) {
  const start = source.indexOf(name + '={nav_home:') + name.length + 1;
  assert.ok(start > name.length, 'Wörterbuch fehlt: ' + name);
  let depth = 0, quote = null, i = start;
  for (; i < source.length; i++) {
    const c = source[i];
    if (quote) { if (c === '\\') i++; else if (c === quote) quote = null; continue; }
    if (c === '"' || c === "'" || c === '`') quote = c;
    else if (c === '{') depth++;
    else if (c === '}' && --depth === 0) break;
  }
  return vm.runInNewContext('(' + source.slice(start, i + 1) + ')');
}

test('Newsletter, Seitentitel und Brotkrumen fallen in NL und ES nicht auf Deutsch zurück', async () => {
  const bundle = (await createOutput()).get('assets/index-RRVGC1mK.js').toString();
  const de = dictionary(bundle, 'YQ');
  const newsletter = Object.keys(de).filter(key => key.startsWith('newsletter_'));
  assert.equal(newsletter.length, 11);
  for (const name of ['kk', 'Sk']) {
    const dict = dictionary(bundle, name);
    for (const key of newsletter) {
      assert.ok(dict[key]?.trim(), name + ' fehlt ' + key);
      if (key !== 'newsletter_label') assert.notEqual(dict[key], de[key], name + ' ist deutsch: ' + key);
    }
  }
  for (const text of ['s?"Functies - SMARTDOCK":o?"Funciones - SMARTDOCK"', 's?"Startpagina":o?"Inicio":"Startseite"', 's?"Functies":o?"Funciones":"Funktionen"',
    'o("Installation - SMARTDOCK","Installation - SMARTDOCK","Installation - SMARTDOCK","Installatie - SMARTDOCK","Instalación - SMARTDOCK")'])
    assert.ok(bundle.includes(text), 'Fehlt: ' + text);
});

test('Alte Features-Seiten leiten mit Query und Hash auf die aktuelle Funktionsseite derselben Sprache', async () => {
  const bundle = (await createOutput()).get('assets/index-RRVGC1mK.js').toString();
  const mapping = JSON.parse(bundle.match(/sdLF=(\{[^}]*\})/)[1]);
  const redirect = bundle.match(/sdLFR=(\(\)=>\{[\s\S]*?\}),fo=/)[1];
  const normalize = bundle.match(/x0=(e=>[^;]*);function b0/)[1];
  const expected = { '/features': '/funktionen', '/en/features-legacy': '/en/features', '/fr/fonctionnalites': '/fr/fonctions',
    '/nl/functionaliteiten': '/nl/functies', '/es/funciones-legado': '/es/funciones' };
  assert.deepEqual(mapping, expected);
  for (const [path, target] of Object.entries(expected)) {
    assert.ok(bundle.includes(`r.jsx(Ye,{path:"${path}",element:r.jsx(sdLFR,{})})`), 'Route leitet nicht weiter: ' + path);
    assert.ok(bundle.includes(`r.jsx(Ye,{path:"${target}",element:r.jsx(tf,{})})`), 'Ziel ist keine Funktionsseite: ' + target);
    for (const suffix of ['', '/']) {
      const input = { pathname: path + suffix, search: '?a=1', hash: '#x' };
      const result = vm.runInNewContext('const x0 = ' + normalize + ';(' + redirect + ')()', {
        ai: () => input, sdLF: mapping, Yg: null, r: { jsx: (_component, props) => props } }, { timeout: 100 });
      assert.deepEqual({ ...result }, { to: target + '?a=1#x', replace: true });
    }
  }
});

test('Verwaltungsvorschau veröffentlicht keine Backend- oder Importdateien',async()=>{
 for(const base of ['',PAGES_BASE]){const files=await createOutput(base);const html=files.get('admin/index.html').toString();assert.ok(html.includes('noindex,nofollow'));assert.ok(html.includes(base+'/assets/admin-portal.css'));assert.ok(html.includes('id="root"'));assert.ok(files.has('assets/admin-model.js'));for(const name of files.keys())assert.ok(!name.startsWith('database/')&&!name.startsWith('backend/')&&!name.endsWith('.sql')&&!name.includes('9_dealers_records'));}
});

 test("Öffentlicher Admineinstieg bietet weder Beispieldaten noch Anmeldeformular",async()=>{
 const {readFile}=await import("node:fs/promises");
 const source=(await readFile(new URL("../src/admin-portal.js",import.meta.url),"utf8")).replace(/^import .*;\n/,"").replace("export function mountAdminPortal","function mountAdminPortal").replaceAll("import.meta.url",JSON.stringify("https://thitronik.github.io/smartdock-website/assets/admin-portal.js"));
 for(const hostname of ["thitronik.github.io","example.invalid"]){
 const root={innerHTML:""},styles=[];const context={URL,location:{hostname},document:{getElementById:()=>root,querySelector:()=>null,createElement:()=>({dataset:{}}),head:{append:link=>styles.push(link)}}};
 vm.runInNewContext(source+";mountAdminPortal();",context);
 assert.equal(styles[0].href,"https://thitronik.github.io/smartdock-website/assets/admin-portal.css?v=20261217reopen1");assert.match(root.innerHTML,/Zugang geschlossen/);assert.doesNotMatch(root.innerHTML,/<button|<form|<input|Beispieldaten öffnen/);
 }
 const files=await createOutput();assert.ok(files.has("admin/index.html"));assert.ok(!files.has("verwaltung/index.html"));
 });

test('Händlerkarten verwenden die schlüsselfreie OSM-Quelle mit sichtbarer Quellenangabe',async()=>{
 const files=await createOutput();const entry=files.get('assets/index-RRVGC1mK.js').toString();
 assert.doesNotMatch(entry,/basemaps\.cartocdn\.com|\{s\}\.tile\.openstreetmap\.org/);
 assert.equal((entry.match(/url:"https:\/\/tile\.openstreetmap\.org\/\{z\}\/\{x\}\/\{y\}\.png"[^}]*attribution:/g)||[]).length,2);
});


test('Produktivbau entfernt Vorschauhinweise und öffnet nur öffentliche Seiten für Suchmaschinen',async()=>{
 const files=await createOutput('',{production:true});
 for(const [name,bytes] of files)if(name.endsWith('.html'))assert.doesNotMatch(bytes.toString(),/id="preview-note"|TESTVORSCHAU/);
 assert.match(files.get('index.html').toString(),/content="index,follow"/);
 assert.match(files.get('admin/index.html').toString(),/content="noindex,nofollow"/);
 assert.match(files.get('haendlerbereich/index.html').toString(),/content="noindex,nofollow"/);
 assert.ok(files.has('robots.txt'));assert.match(files.get('sitemap.xml').toString(),/https:\/\/www\.smartdock\.de\//);
 await assert.rejects(createOutput(PAGES_BASE,{production:true}));
});

test('Französische Ansprache und Typografie bleiben in beiden Anwendungen formell', async () => {
 const output=await createOutput();
 for(const [file,name] of [['assets/index-RRVGC1mK.js','jk'],['assets/positionhold.js','PE']]) {
  const fr=dictionary(output.get(file).toString(),name);
  for(const [key,value] of Object.entries(fr)) {
   assert.doesNotMatch(value,/(?<!\p{L})(?:tu|ton|ta|tes|toi)(?!\p{L})/iu,file+': '+key);
   assert.doesNotMatch(value,/(?<!\u202f)[?!]/u,file+': französisches Satzzeichen '+key);
  }
  assert.doesNotMatch(fr.sd_adv_5_desc,/plus élevées/);
  assert.equal(fr.sd_intro_title,'L’équipage dans la paume de votre main');
 }
 const faqs=JSON.parse(output.get('data/faqs.json')).items;
 for(const faq of faqs)for(const key of ['question_fr','answer_fr']) {
  assert.doesNotMatch(faq[key],/(?<!\p{L})(?:tu|ton|ta|tes|toi)(?!\p{L})/iu,key);
  assert.doesNotMatch(faq[key],/(?<!\u202f)[?!]/u,key);
 }
});

test('Händlerbund-Rechtsseiten enthalten fünf vollständige Sprachfassungen ohne Shopbedingungen', async () => {
 const output=await createOutput(),main=output.get('assets/index-RRVGC1mK.js').toString();
 const data=JSON.parse(output.get('data/legal-pages.json')).items;
 assert.deepEqual(data.map(d=>d.language),['de','en','fr','nl','es']);
 for(const copy of data) {
  const text=JSON.stringify(copy);
  assert.match(text,/Finkenweg 9–15/);
  assert.doesNotMatch(text,/Finkenweg 11|PayPal|Cookiebot|CloudFront|Hostinger|Usercentrics|Brevo/i);
  assert.match(text,/OpenStreetmap/i);
  assert.match(text,/Vimeo/);
  assert.ok(copy.imprintBlocks.length>=5);assert.ok(copy.privacyBlocks.length>=40);
 }
 for(const [name,lang] of [['NY','de'],['UY','fr'],['WY','es']])assert.ok(main.includes(name+'=()=>r.jsx(Yg,{to:"'+({de:'/datenschutz',fr:'/fr/confidentialite',es:'/es/privacidad'})[lang]+'",replace:!0})'));
 for(const file of ['assets/index-RRVGC1mK.js','assets/positionhold.js']) {
  const source=output.get(file).toString();
  assert.doesNotMatch(source,/children:\w+\("legal_(?:agb|shipping|revocation)"\)/);
 }
});


test('Veröffentlichter Händlerbund-Wortlaut ist vollständig; Original-PDFs bleiben unverändert', async () => {
 const manifest=JSON.parse(await readFile(new URL('../docs/rechtstexte/2026-11-10/manifest.json',import.meta.url),'utf8'));
 const data=JSON.parse(await readFile(new URL('../content/legal-pages.json',import.meta.url),'utf8')).items;
 assert.equal(manifest.length,10);
 for(const record of manifest){
  const pdf=await readFile(new URL('../'+record.source,import.meta.url));
  assert.equal(createHash('sha256').update(pdf).digest('hex'),record.sha256);
  const entry=data.find(e=>e.language===record.language);
  const blocks=entry[record.kind+'Blocks'];
  assert.equal(blocks.length,record.blocks);
  const oldText=entry[record.kind+'Sections'].flat().join('').replace(/\s/g,'');
  assert.equal(createHash('sha256').update(oldText).digest('hex'),record.publishedTextSha256,'cached renderer');
  const text=blocks.flatMap(b=>b.runs.map(r=>r.text)).join('').replace(/\s/g,'');
  assert.equal(createHash('sha256').update(text).digest('hex'),record.publishedTextSha256,record.language+'/'+record.kind);
 }
});

test('Rechtstexte zeigen Links sicher und mit unverändertem sichtbaren Wortlaut', () => {
 const jsx={jsx:(type,props)=>({type,props})};
 const text='Kontakt: smartdock@thitronik.de. https://vimeo.com/privacy (https://example.org/?x=1&y=2). <script>alert(1)</script>';
 const nodes=legalText(jsx,text),links=nodes.filter(n=>typeof n==='object');
 assert.equal(nodes.map(n=>typeof n==='string'?n:n.props.children).join(''),text);
 assert.deepEqual(links.map(n=>n.props.href),['mailto:smartdock@thitronik.de','https://vimeo.com/privacy','https://example.org/?x=1&y=2']);
 assert.equal(links[1].props.rel,'noopener noreferrer');
 assert.ok(nodes.some(n=>typeof n==='string'&&n.includes('<script>')));
});

test('Shop-Altadressen verschwinden aus der produktiven Sitemap und bleiben noindex', async () => {
 const files=await createOutput('',{production:true}),sitemap=files.get('sitemap.xml').toString();
 for(const route of ['agb/','fr/cgv/','en/shipping/','es/desistimiento/']) {
  assert.ok(!sitemap.includes('https://www.smartdock.de/'+route+'<'));
  assert.match(files.get(route+'index.html').toString(),/content="noindex,follow"/);
 }
 assert.match(sitemap,/https:\/\/www.smartdock.de\/fr\/confidentialite\//);
});


test('Eigene Rechtsseiten laden Daten mit korrektem Root- und Pages-Präfix', async () => {
 for(const base of ['',PAGES_BASE]) {
  const files=await createOutput(base);
  assert.ok(files.get('assets/legal-pages.js').toString().includes("fetch('"+base+"/data/legal-pages.json?v=20261110legal1')"));
 }
});

test('Desktop-Navigation führt zu Produkt, Funktionen und Installation; mobile Aktionen bleiben erreichbar', async () => {
 const files=await createOutput();
 for(const [file,jsx,links,handler,pathname]of [['assets/index-RRVGC1mK.js','r','x','b','d'],['assets/positionhold.js','s','Z','ne','u']]) {
  const source=files.get(file).toString(),start=source.indexOf(jsx+'.jsx("nav",{"aria-label":A("nav_product")');
  assert.ok(start>0,file+' Desktopnavigation');
  const end=source.indexOf('`desktop-nav-${N.href}`))})',start);
  assert.ok(end>start);
  const expression=source.slice(start,end+'`desktop-nav-${N.href}`))})'.length);
  const clicked=[],items=[{name:'Produkt',href:'/produkt'},{name:'Funktionen',href:'/funktionen'},{name:'Installation',href:'/installation'},{name:'FAQ',href:'/faq'}];
  const node=vm.runInNewContext(expression,{[jsx]:{jsx:(type,props)=>({type,props})},[links]:items,[handler]:(event,url)=>clicked.push(url),[pathname]:{pathname:'/produkt'},A:key=>key});
  assert.equal(node.type,'nav');assert.equal(node.props.children.length,3);
  assert.deepEqual(Array.from(node.props.children,item=>item.props.href),['/produkt','/funktionen','/installation']);
  for(const item of node.props.children){assert.equal(item.type,'a');item.props.onClick({});}
  assert.deepEqual(clicked,['/produkt','/funktionen','/installation']);
  assert.ok(source.includes('`mobile-nav-${'),file+' mobile Links');
  assert.ok(source.includes('className:"w-full rounded-full transition-all duration-300 active:scale-[0.98]",children:A("nav_configurator")'),file+' mobiler Konfigurator');
 }
});

test('Desktop-Dropdown zeigt kompakte Aktionen; mobile Reihenfolge folgt Hauptlinks und Händlerbereich', async () => {
 const files=await createOutput();
 for(const [file,jsx,links,handler,pathname,route]of [['assets/index-RRVGC1mK.js','r','x','b','d','fn'],['assets/positionhold.js','s','Z','ne','u','ws']]){
  const source=files.get(file).toString(),start=source.indexOf(jsx+'.jsxs("nav",{className:"flex items-center justify-center gap-6"');
  assert.ok(start>0);const end=source.indexOf('children:A("nav_dealer_finder")})]})',start);
  assert.ok(end>start);const expression=source.slice(start,end+'children:A("nav_dealer_finder")})]})'.length);
  const clicked=[],items=['Produkt','Funktionen','Installation','FAQ','Kontakt'].map((name,i)=>({name,href:'/link-'+i}));
  for(const lang of ['DE','EN','FR','NL','ES']){
   const node=vm.runInNewContext(expression,{[jsx]:{jsx:(type,props)=>({type,props}),jsxs:(type,props)=>({type,props})},[links]:items,[handler]:(e,url)=>clicked.push(url),[pathname]:{pathname:'/'},[route]:(key,language)=>'/'+language+'/'+key,g:lang,A:key=>key,sdDealerLink:language=>({href:'/'+language+'/portal',children:'Portal'})});
   assert.equal(node.props.className,'flex items-center justify-center gap-6');
   assert.deepEqual(Array.from(node.props.children,item=>item.props.children),['FAQ','Kontakt','Portal','nav_configurator','nav_dealer_finder']);
   assert.deepEqual(Array.from(node.props.children,item=>item.props.href),['/link-3','/link-4','/'+lang+'/portal','/'+lang+'/configurator','/'+lang+'/dealer']);
   node.props.children[3].props.onClick({});node.props.children[4].props.onClick({});
  }
  assert.equal(clicked.length,10);
  assert.ok(source.includes(links+'.map('));assert.ok(source.includes('`mobile-nav-${'));
  const mobileStart=source.indexOf('className:"flex flex-col space-y-4 pt-6 border-t border-border",children:[');
  const mobileEnd=source.indexOf('children:A("nav_dealer_finder")',mobileStart);
  assert.ok(source.indexOf('sdDealerLink(g)',mobileStart)<source.indexOf('children:A("nav_configurator")',mobileStart));
  assert.ok(mobileEnd>mobileStart);
 }
});

test('Produktseite behält nach BOOTE vor float das wechselnde Desktop-Raster', async () => {
 const files=await createOutput(),source=files.get('assets/index-RRVGC1mK.js').toString();
 const start=source.indexOf('ef=()=>{')+3;assert.ok(start>3);
 let depth=0,quote=null,end=start+4;
 for(;end<source.length;end++){
  const char=source[end];
  if(quote){if(char==='\\')end++;else if(char===quote)quote=null;continue;}
  if(['"',"'",'`'].includes(char))quote=char;
  else if(char==='{')depth++;
  else if(char==='}'&&--depth===0){end++;break;}
 }
 const jsx=(type,props)=>({type,props});
 const product=vm.runInNewContext('('+source.slice(start,end)+')',{
  r:{jsx,jsxs:jsx},Le:{div:'motion'},vn:()=>({t:key=>key,currentLanguage:'DE'}),fn:()=> '/',Fn:()=>{},pn:'head',En:'breadcrumb',fh:'hero',OP:'icon',Gr:'link',vt:'button',sdBooteArticle:'boote'
 })();
 const rows=[];
 const containsImage=node=>node?.type==='img'||[].concat(node?.props?.children||[]).some(containsImage);
 function visit(node){
  if(!node||typeof node!=='object')return;
  if(node.type==='boote'){rows.push(false);return;}
  if(node.props?.className==='grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20 items-center'){
   const children=Array.from(node.props.children);
   const order=item=>Number(item.props.className.match(/lg:order-(\d)/)?.[1]||item.props.className.match(/order-(\d)/)?.[1]||0);
   rows.push(containsImage(children.sort((a,b)=>order(a)-order(b))[0]));return;
  }
  [].concat(node.props?.children||[]).forEach(visit);
 }
 visit(product);assert.deepEqual(rows,[true,false,true,false,true,false]);
 for(const name of ['assets/product-press.js','assets/product-press.css','assets/pdfjs/pdf.min.js','assets/pdfjs/pdf.worker.min.js','assets/pdfjs/LICENSE.txt','assets/pdfjs/wasm/openjpeg.wasm','media/press/boote-smartdock-preview.jpg','media/press/boote-smartdock-11-2026.pdf'])assert.ok(files.has(name),name);
 assert.match(files.get('media/press/boote-smartdock-11-2026.pdf').toString('ascii',0,8),/^%PDF-/);
});

test('BOOTE-Vorschau öffnet einen beschrifteten Dialog und lädt den PDF-Betrachter erst beim Öffnen', async () => {
 const {createBooteArticle}=await import('../src/product-press.js');
 const previousWindow=global.window;
 try{
  for(const base of ['',PAGES_BASE]){
   global.window={__sdPagesUrl:path=>base+path};let open=false;
   const jsx=(type,props)=>({type,props});
   const React={useState:()=>[open,value=>{open=value;}],useRef:()=>({current:null}),useId:()=> 'press-title',useEffect:()=>{}};
   const Article=createBooteArticle(React,{jsx,jsxs:jsx},{div:'motion'});
   let result=Article({language:'FR'}),dialog=result.props.children[2];
   assert.equal(dialog.type,'dialog');assert.equal(dialog.props['aria-labelledby'],'press-title');
   assert.equal(dialog.props.children[1],false);
   assert.equal(result.props.children[1].props.children[0].props.src,base+'/media/press/boote-smartdock-preview.jpg');
   result.props.children[1].props.onClick();assert.equal(open,true);
   result=Article({language:'FR'});dialog=result.props.children[2];
   const viewer=dialog.props.children[1];assert.equal(typeof viewer.type,'function');
   assert.equal(viewer.props.pdfUrl,base+'/media/press/boote-smartdock-11-2026.pdf');
   let cancelled=false;dialog.props.onCancel({preventDefault:()=>{cancelled=true;}});assert.ok(cancelled);assert.equal(open,false);
  }
 }finally{if(previousWindow===undefined)delete global.window;else global.window=previousWindow;}
});


test('Händleranfrage enthält fünf Sprachfassungen und ausschließlich indirekt verlinkte Nutzungsbedingungen', async () => {
  const files=await createOutput();
  const copy=JSON.parse(files.get('data/dealer-registration.json')).items;
  assert.deepEqual(copy.map(item=>item.language),['de','en','fr','nl','es']);
  for(const item of copy){
    assert.equal(item.labels.length,27);
    assert.equal(item.terms.length,6);
    assert.ok(item.labels.every(label=>label.trim()));
    const name=(item.language==='de'?'':item.language+'/')+'haendlerbereich/nutzungsbedingungen/index.html';
    const html=files.get(name).toString();
    assert.match(html,/noindex,nofollow/);
    assert.ok(html.includes(item.labels[16]));
    for(const [path,bytes] of files)if(path.endsWith('.html')&&path!==name)assert.ok(!bytes.toString().includes('/haendlerbereich/nutzungsbedingungen/'),path);
  }
  const countries=JSON.parse(files.get('data/dealer-countries.json')).items;
  assert.equal(new Set(countries.map(country=>country.code)).size,countries.length);
  assert.ok(countries.some(country=>country.code==='NONEU'));
});


test('Admin-Release aktualisiert die gesamte Modul-Ladekette', async () => {
 const files=await createOutput();
 for(const name of ['admin/index.html','assets/index-RRVGC1mK.js','assets/admin-portal.js']) {
  const text=files.get(name).toString();
  assert.ok(text.includes('?v=20261217reopen1'),name+' verwendet die neue Release-Adresse');
  assert.ok(!text.includes('?v=20261201request1'),name+' enthält keine alte Moduladresse');
 }
 assert.match(files.get('assets/admin-server.js').toString(),/Für den Händlerbereich freischalten/);
});

test('Händlerprofil ist fünfsprachig und Händlernummer bleibt außerhalb der Profilformulare',async()=>{
 const files=await createOutput();const profile=files.get('assets/dealer-profile.js').toString();
 assert.ok(files.has('data/profile-countries.json'));for(const lang of ['de','en','fr','nl','es'])assert.ok(profile.includes(lang+':['));
 assert.doesNotMatch(profile,/name="dealer_number"/);assert.match(profile,/dealer-company-save/);assert.match(profile,/dealer-profile-save/);
 const registration=files.get('assets/dealer-registration.js').toString();assert.ok(registration.includes("!['first_name','last_name','email','password','repeat'].includes(name)"));
});


test('Händlerfinder-Freigabe bleibt eigenständig und wird hervorgehoben',async()=>{
 const files=await createOutput();const ui=files.get('assets/admin-server.js').toString();
 assert.match(ui,/Händlerfinder-Freigabe ausstehend/);assert.match(ui,/finder-approval-needed/);assert.match(ui,/data-geocode=/);
 assert.match(files.get('assets/admin-portal.css').toString(),/finder-approval-needed:disabled/);
});

test('WiPro Marine existiert unverlinkt und bleibt auch produktiv noindex',async()=>{
 const files=await createOutput('',{production:true});
 const name='wipro-marine/index.html',html=files.get(name).toString();
 assert.match(html,/<h1>Coming soon<\/h1>/);assert.match(html,/noindex,nofollow/);
 assert.match(html,/wipro-marine-app\.js/);
 const app=files.get('assets/wipro-marine-app.js').toString();
 assert.match(app,/path:"\/wipro-marine"/);assert.match(app,/children:"Coming soon"/);
 assert.match(app,/r\.jsx\(gH,\{\}\)/);assert.match(app,/r\.jsx\(vH,\{\}\)/);
 assert.doesNotMatch(html,/<(?:nav|a)\b/);
 for(const [path,bytes] of files)if(path!==name&&path!=='assets/wipro-marine-app.js'&&/\.(?:html|js|xml)$/.test(path))assert.ok(!bytes.toString().includes('/wipro-marine'),path+' verlinkt die Unterseite nicht');
});


test('Produktive HTML-Einstiege enthalten keine Testumgebungs-Hinweise',async()=>{
 const files=await createOutput('',{production:true});
 for(const [name,bytes] of files)if(name.endsWith('.html'))assert.doesNotMatch(bytes.toString(),/TESTVORSCHAU|TESTUMGEBUNG|Testdatenbank|Testseite/,name);
 const admin=files.get('assets/admin-server.js').toString();assert.doesNotMatch(admin,/Änderung in der Testdatenbank gespeichert/);
 assert.match(files.get('assets/newsletter-admin.js').toString(),/Probenewsletter an alle aktiven Admins/);
});


test('Manuelle Koordinaten stehen bei der Abfrage statt im Firmeneditor',async()=>{
 const files=await createOutput();const ui=files.get('assets/admin-server.js').toString();
 assert.match(ui,/coordinate-manual/);assert.match(ui,/Koordinaten manuell eingeben/);assert.match(ui,/api\('dealer-coordinates'/);
 const editor=ui.slice(ui.indexOf('function companyEditor'),ui.indexOf('function companyEditor')+2200);
 assert.doesNotMatch(editor,/latitude:|longitude:/);
 assert.match(files.get('assets/admin-portal.css').toString(),/coordinate-grid\{grid-template-columns:1fr/);
});


test('Koordinatenabfrage öffnet einen ungespeicherten Entwurf ohne Dashboard-Neuladen',async()=>{
 const files=await createOutput();const ui=files.get('assets/admin-server.js').toString();
 const action=ui.slice(ui.indexOf('if(button.dataset.geocode)'),ui.indexOf('if(button.dataset.dealerDelete'));
 assert.doesNotMatch(action,/await load\(/);assert.match(action,/details\.open=true/);
 assert.match(action,/form\.elements\.latitude\.value=result\.geocoding\.latitude/);
 assert.match(action,/form\.elements\.longitude\.value=result\.geocoding\.longitude/);
 assert.match(action,/Noch nicht gespeichert/);assert.match(action,/finally\{details\.open=true/);
});


test('Abgeglichene Anschrift hat eine eigene bestätigte Übernahme im offenen Eintrag',async()=>{
 const files=await createOutput();const ui=files.get('assets/admin-server.js').toString();
 assert.match(ui,/data-address-apply=/);assert.match(ui,/Geprüfte Anschrift übernehmen/);assert.match(ui,/address_token/);assert.match(ui,/Anschrift prüfen/);
 const action=ui.slice(ui.indexOf('if(button.dataset.addressApply)'),ui.indexOf('if(button.dataset.geocode)'));
 assert.doesNotMatch(action,/await load\(/);assert.match(action,/textContent=result\.address\.original_address/);
 assert.match(files.get('assets/admin-portal.css').toString(),/dealer-table\{min-width:0;table-layout:fixed;width:100%/);
});


test('Geschützte Händler-Unterseiten und verfügbare Ressourcen bleiben in allen Sprachen erreichbar', async()=>{
 const files=await createOutput();
 for(const prefix of ['', 'en/', 'fr/', 'nl/', 'es/']){
  for(const section of ['news','downloads'])assert.ok(files.has(prefix+'haendlerbereich/'+section+'/index.html'));
  assert.ok(files.get('assets/index-RRVGC1mK.js').toString().includes('path:"/'+prefix+'haendlerbereich/*"'));
 }
 const module=files.get('assets/dealer-resources.js').toString();
 assert.match(module,/Under Development/);assert.match(module,/23.–31.01.2027/);assert.match(module,/A 59/);
 assert.match(module,/action=dealer-download/);
 assert.ok(![...files.keys()].some(path=>path.endsWith('.zip')||path.endsWith('.mp4')),'Originaldownloads gehören nicht in die öffentliche Vorschau');
});


test('Downloads bündeln Serviceunterlagen und verlangen eine ausdrückliche Zustimmung',async()=>{
 const files=await createOutput();const ui=files.get('assets/dealer-resources.js').toString();
 assert.match(ui,/index===0\|\|index===1/);assert.doesNotMatch(ui,/grid\.append\(tile\)/);
 assert.match(ui,/\(Under Development\)/);assert.match(ui,/data-download=\"\$\{id\}\" disabled/);
 assert.match(ui,/dealer-download-accept/);assert.match(files.get('assets/dealer-portal.css').toString(),/grayscale\(1\)/);
 const {downloadTerms,DOWNLOAD_TERMS_VERSION}=await import('../src/dealer-resources.js');
 assert.equal(DOWNLOAD_TERMS_VERSION,'media-20261210-v1');for(const lang of ['de','en','fr','nl','es'])assert.equal(downloadTerms[lang].length,11);
});

test('Präsentation kommt aus dem Videoarchiv und Header behält den Hafenclip', async () => {
  const {siteVideoProps,heroVideoProps}=await import('../src/site-video.js');
  for(const language of ['de','en','fr','nl','es',undefined]){
    const props=siteVideoProps(language);
    assert.match(props.src,/smartdock-presentation-20261112-web\.mp4$/);
    for(const flag of ['autoPlay','muted','loop','playsInline','disablePictureInPicture','disableRemotePlayback'])assert.equal(props[flag],true,flag);
    assert.equal(props.controls,false);
    assert.equal(props.tabIndex,-1);
    let prevented=false;props.onContextMenu({preventDefault:()=>{prevented=true;}});assert.equal(prevented,true);
    assert.notEqual(props.src,heroVideoProps().src);
    assert.match(heroVideoProps().src,/smartdock-home-720p-web\.mp4$/);
  }
  const files=await createOutput('/smartdock-website');
  assert.ok(files.get('assets/site-video.js').toString().includes('https://thitronik-videoarchiv.nbg1.your-objectstorage.com/SMARTDOCK/website/'));
  assert.ok(files.get('assets/site-video.js').toString().includes('/smartdock-website/media/videos/smartdock-home-720p-web.mp4'));
  assert.ok(files.has('media/videos/.htaccess'));
  for(const name of ['assets/index-RRVGC1mK.js','assets/wipro-marine-app.js']){
    const app=files.get(name).toString();
    assert.ok(!app.includes('player.vimeo.com'));
    assert.ok(app.includes('...sdHeroVideoProps()'));
    assert.ok(app.includes('key:sdVideoLanguage,controls:!1'));
    assert.ok(app.includes('background:"#191c20",pointerEvents:"none"'));
    assert.ok(app.includes('onLoadedData:()=>t(!0)'));
  }
});

test('Anfragelöschung sendet nur ausgewählte IDs und Referenzen nach Bestätigung',async()=>{
 const source=await readFile(new URL('../src/admin-server.js',import.meta.url),'utf8');
 const handler=source.slice(source.indexOf(' async function click(event)'),source.indexOf(' async function init()'));
 async function run(selected,confirm){
  const calls=[],notices=[];const button={dataset:{},disabled:false,hasAttribute:name=>name==='data-configuration-delete'};
  const context={busy:false,disposed:false,event:{target:{closest:()=>button}},root:{querySelectorAll:()=>selected},window:{confirm:()=>confirm},api:async(action,data)=>{calls.push({action,data:JSON.parse(JSON.stringify(data))});return {deleted:selected.length};},load:async()=>{},notice:text=>notices.push(text),Number};
  await vm.runInNewContext(handler+'\nclick(event)',context);return {calls,notices,busy:context.busy};
 }
 assert.equal((await run([],true)).calls.length,0);
 const selected=[{dataset:{configurationSelect:'7',reference:'SD-1111-1111'}},{dataset:{configurationSelect:'9',reference:'SD-2222-2222'}}];
 assert.equal((await run(selected,false)).calls.length,0);
 const result=await run(selected,true);
 assert.deepEqual(result.calls,[{action:'configuration-delete',data:{requests:[{id:7,reference:'SD-1111-1111'},{id:9,reference:'SD-2222-2222'}]}}]);
 assert.equal(result.busy,false);assert.match(result.notices[0],/2 Konfigurationsanfragen gelöscht/);
});

test('Newsletter speichert Alle direkt und stellt den Button auch bei Fehlern wieder her',async()=>{
 const source=await readFile(new URL('../src/newsletter-admin.js',import.meta.url),'utf8');
 assert.match(source,/type="button" data-save/);
 const start=source.indexOf(' async function save(form){');const end=source.indexOf(" node.addEventListener('click'",start);
 async function run({valid=true,fail=false}={}){
  const button={disabled:false,isConnected:true,textContent:'Entwurf speichern und Vorschau'},messages=[],calls=[];
  const context={busy:false,group:'all',current:null,state:null,form:{reportValidity:()=>valid,querySelector:()=>button},FormData:class{*[Symbol.iterator](){yield ['subject','Newsletter'];}},api:async(action,data)=>{calls.push({action,data});if(fail)throw Error('Speichern fehlgeschlagen');return action==='newsletter-save'?{id:7}:{campaigns:[{id:7,audience:'all',revision:1}]};},message:text=>messages.push(text),review:async()=>calls.push({action:'preview'}),node:{querySelector:()=>({scrollIntoView:()=>{}})},newsletterCampaignRows:()=>'',Object,Number,Error};
  await vm.runInNewContext(source.slice(start,end)+'\nsave(form)',context);
  return {button,messages,calls,busy:context.busy};
 }
 const success=await run();assert.equal(success.calls[0].action,'newsletter-save');assert.equal(success.calls[0].data.audience,'all');assert.equal(success.calls[1].action,'newsletter-admin');assert.equal(success.calls[2].action,'preview');assert.equal(success.busy,false);assert.equal(success.button.disabled,false);assert.match(success.messages.at(-1),/Entwurf gespeichert/);
 const invalid=await run({valid:false});assert.equal(invalid.calls.length,0);assert.match(invalid.messages[0],/Pflichtfelder/);
 const failed=await run({fail:true});assert.equal(failed.button.disabled,false);assert.equal(failed.button.textContent,'Entwurf speichern und Vorschau');assert.equal(failed.messages.at(-1),'Speichern fehlgeschlagen');
});

test('Gespeicherten Newsletter öffnen lädt aktuellen Stand und Vorschau ohne Speichern oder Versand',async()=>{
 const source=await readFile(new URL('../src/newsletter-admin.js',import.meta.url),'utf8');const start=source.indexOf('  if(b.dataset.campaign){');const end=source.indexOf("  if(b.hasAttribute('data-close'))",start);
 const calls=[],messages=[],campaign={id:19,audience:'all',status:'draft',revision:4};
 const context={b:{dataset:{campaign:'19'},disabled:false,isConnected:true},busy:false,group:'all',state:null,api:async action=>{calls.push(action);return {campaigns:[campaign]};},message:text=>messages.push(text),editor:c=>calls.push({opened:c.id,audience:c.audience,revision:c.revision}),review:async()=>calls.push('preview'),label:g=>g==='all'?'Alle':g,Number,Error};
 await vm.runInNewContext('(async()=>{'+source.slice(start,end)+'})()',context);
 assert.deepEqual(calls,['newsletter-admin',{opened:19,audience:'all',revision:4},'preview']);assert.equal(context.busy,false);assert.equal(context.b.disabled,false);assert.match(messages.at(-1),/Zielgruppe: Alle/);
});
