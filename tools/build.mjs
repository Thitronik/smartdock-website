import { readFile, writeFile, readdir, mkdir, rm, lstat } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

export const ROOT = fileURLToPath(new URL('../', import.meta.url));
export const PAGES_BASE = '/smartdock-website';
const RELEASE = '20261217probe1';
const TEXT = /\.(html|js|css|json)$/;

export function validateBase(base) {
  if (base !== '' && !/^\/[a-zA-Z0-9_-]+(?:\/[a-zA-Z0-9_-]+)*$/.test(base)) {
    throw new Error('Basis muss leer oder ein absoluter URL-Pfad ohne abschließenden Schrägstrich sein.');
  }
  return base;
}

export function validateRoutes(routes, apps) {
  const seen = new Set();
  if (!Array.isArray(routes) || routes.length === 0) throw new Error('Routenliste fehlt.');
  for (const route of routes) {
    if (!/^\/(?:[a-z0-9-]+\/)*$/.test(route.path)) throw new Error('Ungültiger Seitenpfad: ' + route.path);
    if (seen.has(route.path)) throw new Error('Doppelter Seitenpfad: ' + route.path);
    seen.add(route.path);
    if (!Object.hasOwn(apps, route.application)) throw new Error('Unbekannte Anwendung: ' + route.application);
    if (!/^[a-z]{2}(?:-[A-Z]{2})?$/.test(route.htmlLang)) throw new Error('Ungültige HTML-Sprache.');
    if (!['lf', 'crlf'].includes(route.lineEnding)) throw new Error('Unbekanntes Zeilenformat.');
  }
  if (!seen.has('/')) throw new Error('Startseite fehlt.');
}

// Gleiche Anpassungen wie der bisherige Pages-Workflow. React-Routen selbst
// behalten ihre Pfade; nur Ressourcen, Router-Basis und Vollnavigation ändern sich.
export function adaptForBase(source, name, base) {
  validateBase(base);
  if (!base) return source;
  let text = source.replaceAll('\r\n', '\n');
  text = text.replace(/(?<![\w:/])\/(assets|media|hcgi|data)\//g, base + '/$1/');
  text = text.replaceAll('"/favicon.png"', '"' + base + '/favicon.png"');
  text = text.replaceAll('"/preview.js', '"' + base + '/preview.js');
  if (name.endsWith('.js')) {
    text = text.replace(/basename:([A-Za-z_$][\w$]*)="\/"/g, 'basename:$1="' + base + '"');
    text = text.replace(/window\.location\.href=([A-Za-z_$][\w$]*)(?=[,;}])/g, 'window.location.href=window.__sdPagesUrl($1)');
    text = text.replaceAll('window.location.href="/"', 'window.location.href="' + base + '/"');
  }
  if (name.endsWith('/positionhold.js')) text = text.replaceAll('vA=window.location.origin', 'vA=window.location.origin+"' + base + '"');
  if (name === 'preview.js') text = text.replace('const match = url.pathname.match(', 'const match = url.pathname.replace("' + base + '", "").match(');
  if (/\.(html|js)$/.test(name)) {
    const escaped = base.slice(1).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    text = text.replace(new RegExp('(href[=:]["\x27])/(?!/|' + escaped + '(?:/|["\x27]))', 'g'), '$1' + base + '/');
  }
  if (name.endsWith('.html')) {
    const helper = '<script>window.__sdPagesUrl=function(u){if(typeof u!=="string")return u;try{var v=new URL(u,location.href);if(v.origin===location.origin&&!v.pathname.startsWith("' + base + '/")&&v.pathname!=="' + base + '")return "' + base + '"+v.pathname+v.search+v.hash}catch(e){}return u};document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a[href]");if(a){var u=a.getAttribute("href");if(u&&u.startsWith("/")&&!u.startsWith("//"))a.setAttribute("href",window.__sdPagesUrl(u))}},true);</script>';
    // Auch kopierte Links und „in neuem Tab öffnen“ müssen stimmen. Der bisherige
    // Klick-Handler reparierte dynamisch erzeugte hrefs erst beim normalen Klick.
    const linkRepair = `<script>(()=>{
      const fix=a=>{const u=a.getAttribute('href');if(!u||!(u.startsWith('/')||u.startsWith(location.origin+'/')))return;const v=window.__sdPagesUrl(u);if(v!==u)a.setAttribute('href',v)};
      const scan=node=>{if(node.nodeType!==1)return;if(node.matches('a[href]'))fix(node);node.querySelectorAll('a[href]').forEach(fix)};
      new MutationObserver(records=>{for(const record of records){if(record.type==='attributes')fix(record.target);else record.addedNodes.forEach(scan)}}).observe(document.documentElement,{subtree:true,childList:true,attributes:true,attributeFilter:['href']});
      document.addEventListener('DOMContentLoaded',()=>scan(document.documentElement),{once:true});
    })();</script>`;
    text = text.replace('<head>', '<head>' + helper + linkRepair);
  }
  return text;
}

export async function readTree(dir, prefix = '') {
  const files = new Map();
  for (const item of await readdir(dir, { withFileTypes: true })) {
    const name = prefix + item.name;
    if (item.isSymbolicLink()) throw new Error('Verknüpfungen werden nicht veröffentlicht: ' + name);
    if (item.isDirectory()) {
      for (const entry of await readTree(path.join(dir, item.name), name + '/')) files.set(...entry);
    } else if (item.isFile()) files.set(name, await readFile(path.join(dir, item.name)));
    else throw new Error('Unbekannter Dateityp: ' + name);
  }
  return files;
}

function safeOutputName(name) {
  if (name.includes('\\') || name.startsWith('/') || name.split('/').some(part => !part || part === '.' || part === '..')) {
    throw new Error('Unsicherer Ausgabepfad: ' + name);
  }
}

export function retiredShopRoute(route) {
  return /\/(?:agb(?:-en)?|terms|cgv|algemene-voorwaarden|terminos|widerrufsbelehrung(?:-en)?|right-of-withdrawal|droit-de-retractation|herroepingsrecht|desistimiento|versandbedingungen(?:-en)?|shipping|livraison|verzending|envios)\/$/.test(route);
}

export async function createOutput(base = '', {production=false} = {}) {
  validateBase(base);
  const files = new Map();
  function add(name, bytes) {
    safeOutputName(name);
    if (files.has(name)) throw new Error('Doppelte Ausgabedatei: ' + name);
    files.set(name, Buffer.isBuffer(bytes) ? bytes : Buffer.from(bytes));
  }
  for (const directory of ['public', 'vendor/website']) {
    for (const [name, bytes] of await readTree(path.join(ROOT, directory))) add(name, bytes);
  }
  for (const [name,bytes] of await readTree(path.join(ROOT,'vendor/pdfjs'))) add('assets/pdfjs/'+name,bytes);
  // Kleine lesbare Ergänzung zum übernommenen Position-Hold-Stylesheet.
  files.set('assets/positionhold.css', Buffer.concat([files.get('assets/positionhold.css'), Buffer.from('\n'), await readFile(path.join(ROOT, 'src/positionhold-motion.css'))]));
  const mobileConfiguratorCss=await readFile(path.join(ROOT,'src/configurator-mobile.css'));
  for(const name of ['assets/style.css','assets/positionhold.css'])files.set(name,Buffer.concat([files.get(name),Buffer.from('\n'),mobileConfiguratorCss]));
  for (const [name, bytes] of await readTree(path.join(ROOT, 'content'))) {
    if (!name.endsWith('.json')) throw new Error('In content sind nur JSON-Daten erlaubt.');
    const parsed = JSON.parse(bytes.toString('utf8'));
    if (!Array.isArray(parsed.items)) throw new Error('Datensatz ohne items: ' + name);
    add('data/' + name, bytes);
  }
  for (const name of ['home-event.js', 'site-video.js', 'product-press.js', 'product-press.css', 'legal-pages.js', 'dealer-link.js', 'dealer-portal.js', 'dealer-registration.js', 'dealer-server.js', 'dealer-resources.js', 'dealer-map.js', 'dealer-profile.js', 'dealer-portal.css', 'admin-model.js', 'admin-portal.js', 'admin-server.js', 'newsletter-admin.js', 'analytics-admin.js', 'analytics-tracker.js', 'admin-portal.css']) add('assets/' + name, await readFile(path.join(ROOT, 'src', name)));
  add('admin/index.html', await readFile(path.join(ROOT, 'src/admin-portal.html')));
  const dealerShell = await readFile(path.join(ROOT, 'src/dealer-portal.html'), 'utf8');
  for (const lang of ['de', 'en', 'fr', 'nl', 'es']) {
    for (const section of ['', 'news/', 'downloads/']) add((lang === 'de' ? '' : lang + '/') + 'haendlerbereich/' + section + 'index.html', dealerShell.replaceAll('%%LANG%%', lang));
  }
  // Subpages reuse the authenticated dealer portal and existing site header/footer.
  const portalApp = files.get('assets/index-RRVGC1mK.js').toString('utf8');
  files.set('assets/index-RRVGC1mK.js', Buffer.from(portalApp.replace(/path:"(\/(?:en\/|fr\/|nl\/|es\/)?haendlerbereich)"/g, 'path:"$1/*"')));
  const countryData = JSON.parse(await readFile(path.join(ROOT, 'backend/private/configuration-countries.json'), 'utf8'));
  add('data/profile-countries.json',JSON.stringify({items:JSON.parse(await readFile(path.join(ROOT,'backend/private/profile-countries.json'),'utf8'))}));
  add('data/dealer-countries.json', JSON.stringify({items:[...new Set(Object.values(countryData).map(country => country.code))].map(code => ({code}))}));
  const registration = JSON.parse(await readFile(path.join(ROOT, 'content/dealer-registration.json'), 'utf8'));
  const htmlEscape = value => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  for (const item of registration.items) {
    const prefix = item.language === 'de' ? '' : item.language + '/';
    const title = htmlEscape(item.labels[16]);
    const terms = item.terms.map(([heading,text]) => `<section><h2>${htmlEscape(heading)}</h2><p>${htmlEscape(text)}</p></section>`).join('');
    add(prefix + 'haendlerbereich/nutzungsbedingungen/index.html', `<!doctype html><html lang="${item.language}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>${title} · SMARTDOCK</title><style>body{background:#191c20;color:#f5f5f5;font:17px/1.7 system-ui;margin:0}main{max-width:850px;margin:50px auto;padding:24px}h1{color:#bceb02}h2{font-size:1.2em;margin-top:2em}a{color:#bceb02}img{max-width:280px;width:70%}</style></head><body><main><p>SMARTDOCK · Thitronik GmbH</p><h1>${title}</h1>${terms}<p><a href="/${prefix}haendlerbereich/">${htmlEscape(item.labels[0])}</a></p><aside id="preview-note">TESTVORSCHAU</aside></main></body></html>`);
  }
  add('preview.js', await readFile(path.join(ROOT, 'src/preview.js')));
  add('assets/module-allocation.js', await readFile(path.join(ROOT, 'src/module-allocation.js')));
  add('assets/pdf-pagination.js', await readFile(path.join(ROOT, 'src/pdf-pagination.js')));
  const apps = JSON.parse(await readFile(path.join(ROOT, 'src/apps.json'), 'utf8'));
  const routes = JSON.parse(await readFile(path.join(ROOT, 'src/routes.json'), 'utf8'));
  validateRoutes(routes, apps);
  const shell = await readFile(path.join(ROOT, 'src/page.html'), 'utf8');
  for (const route of routes) {
    const values = { htmlLang: route.htmlLang, ...apps[route.application] };
    for (const asset of [values.entry, values.stylesheet]) {
      if (!files.has(asset?.slice(1))) throw new Error('Seitenressource fehlt: ' + asset);
    }
    const html = shell.replace(/\{\{(\w+)\}\}/g, (_, key) => {
      if (!Object.hasOwn(values, key)) throw new Error('Unbekannter Platzhalter: ' + key);
      return String(values[key]).replaceAll('&', '&amp;').replaceAll('"', '&quot;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
    });
    add(route.path.slice(1) + 'index.html', html.replaceAll('\n', route.lineEnding === 'crlf' ? '\r\n' : '\n'));
  }
  // Keep the emitted page → app → portal → server-module chain on one release URL.
  // Updating only the server module leaves browsers free to reuse its old import URL.
  for (const [name,bytes] of files) {
    if (/\.(html|js)$/.test(name)) files.set(name,Buffer.from(bytes.toString('utf8').replaceAll('?v=20261201request1','?v='+RELEASE)));
  }
  if(production){
    if(base)throw new Error('Produktivbau benötigt die Root-Domain.');
    for(const [name,bytes] of files){
      if(!name.endsWith('.html'))continue;
      let html=bytes.toString('utf8').replace(/<aside id="preview-note"[\s\S]*?<\/aside>/g,'').replace('body{padding-bottom:48px}','body{padding-bottom:0}');
      if(retiredShopRoute('/'+name.replace(/index\.html$/, '')))html=html.replace('<meta name="robots" content="noindex,nofollow">','<meta name="robots" content="noindex,follow">');
      else if(!name.startsWith('admin/')&&!name.includes('haendlerbereich/'))html=html.replace('<meta name="robots" content="noindex,nofollow">','<meta name="robots" content="index,follow">');
      html=html.replace('SMARTDOCK · Verwaltungsvorschau','SMARTDOCK · Administration').replace('SMARTDOCK · Vorschau','SMARTDOCK');
      files.set(name,Buffer.from(html));
    }
    add('robots.txt','User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /api/\nDisallow: /haendlerbereich/\nSitemap: https://www.smartdock.de/sitemap.xml\n');
    add('sitemap.xml','<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'+routes.filter(r=>!r.path.includes('haendlerbereich')&&!retiredShopRoute(r.path)).map(r=>'<url><loc>https://www.smartdock.de'+r.path+'</loc></url>').join('')+'</urlset>');
  }
  // Intentionally absent from routes/navigation/sitemap; retain noindex in production.
  // Reuse the existing interactive header/footer and router in a page-specific bundle.
  // The main site bundle stays untouched; only this entry knows the hidden route.
  const wiproRouteAnchor='r.jsx(Ye,{path:"/admin",element:r.jsx(sdAdminPage,{})})';
  const siteApp=files.get('assets/index-RRVGC1mK.js').toString('utf8');
  if(siteApp.split(wiproRouteAnchor).length!==2)throw new Error('WiPro: Router-Einstieg nicht eindeutig.');
  const wiproRoute='r.jsx(Ye,{path:"/wipro-marine",element:r.jsx("section",{style:{minHeight:"65vh",display:"grid",placeItems:"center",padding:"160px 24px 80px",textAlign:"center"},children:r.jsx("h1",{style:{color:"#bceb02",fontSize:"clamp(2rem,7vw,5rem)",margin:0},children:"Coming soon"})})})';
  add('assets/wipro-marine-app.js',siteApp.replace(wiproRouteAnchor,wiproRoute+','+wiproRouteAnchor));
  const wiproMarine=(await readFile(path.join(ROOT,'src/wipro-marine.html'),'utf8')).replaceAll('?v=20261201request1','?v='+RELEASE);
  add('wipro-marine/index.html',production?wiproMarine:wiproMarine.replace('</body>','<aside id="preview-note" style="position:fixed;bottom:0;left:0;right:0;font:12px system-ui;padding:8px;background:#15251d;color:white">TESTVORSCHAU</aside></body>'));
  if (base) {
    for (const [name, bytes] of files) if (TEXT.test(name)) files.set(name, Buffer.from(adaptForBase(bytes.toString('utf8'), name, base)));
    add('.nojekyll', '');
  }
  return files;
}

export async function build({ pages = false, production = false } = {}) {
  // Erst alle Quellen prüfen. Bei einem Fehler bleibt der vorherige Bau bestehen.
  const files = await createOutput(pages ? PAGES_BASE : '', {production});
  const target = path.resolve(ROOT, pages ? '_site' : 'dist');
  if (path.dirname(target) !== path.resolve(ROOT)) throw new Error('Ausgabe liegt außerhalb des Repositorys.');
  const existing = await lstat(target).catch(error => { if (error.code !== 'ENOENT') throw error; });
  if (existing?.isSymbolicLink() || (existing && !existing.isDirectory())) throw new Error('Ausgabe muss ein echtes Verzeichnis sein.');
  await rm(target, { recursive: true, force: true });
  for (const [name, bytes] of files) {
    const dest = path.resolve(target, name);
    if (!dest.startsWith(target + path.sep)) throw new Error('Ausgabe verlässt Zielverzeichnis.');
    await mkdir(path.dirname(dest), { recursive: true });
    await writeFile(dest, bytes);
  }
  console.log(`Build: ${files.size} Dateien → ${pages ? '_site' : 'dist'}`);
  return files;
}

if (process.argv[1] && import.meta.url === pathToFileURL(path.resolve(process.argv[1])).href) {
  if (process.argv.slice(2).some(arg => arg !== '--pages' && arg !== '--production')) throw new Error('Aufruf: node tools/build.mjs [--pages | --production]');
  await build({ pages: process.argv.includes('--pages'), production: process.argv.includes('--production') });
}
