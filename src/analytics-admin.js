const escape=value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const count=value=>new Intl.NumberFormat('de-DE',{maximumFractionDigits:0}).format(value||0);
const decimal=value=>new Intl.NumberFormat('de-DE',{maximumFractionDigits:1}).format(value||0);
const date=value=>value?new Date(value+'T12:00:00Z').toLocaleDateString('de-DE'):'–';
const steps=[['step1_country','Konfigurator geöffnet'],['step2_system','Systemauswahl erreicht'],['step3_manufacturer','Motorhersteller'],['step4_mer_joy','Mercury: Joystick'],['step5_mer_sys','Mercury: System'],['step6_yam_joy','Yamaha: Joystick'],['step8_yam_sys','Yamaha: System'],['step9_vol_joy','Volvo Penta: Joystick'],['step10_vol_joy_mod','Volvo Penta: Modell'],['step_vol_sys','Volvo Penta: System'],['step_thruster','Strahlruder'],['step_install','Einbauservice-Auswahl'],['step_unified','Übersicht und Anfrageformular'],['installation','Einbauservice gewählt'],['dealer','Händler ausgewählt'],['submitted','Anfrage erfolgreich versendet']];
export function weeklyTotals(rows){return rows.reduce((a,r)=>{for(const key of ['visits','pages','seconds','configurator'])a[key]+=(r[key]||0);return a;},{visits:0,pages:0,seconds:0,configurator:0});}
export function analyticsView(data,week,mode='website',limit=10){
 const weeks=data.report?.weeks||{},journeys=data.journeys||{},keys=Object.keys(weeks).sort();
 const record=weeks[week],journey=journeys[week],isConfig=mode==='configurator',value=isConfig?journey:record;
 const title=isConfig?'Konfigurator':'Website';
 let html=`<div class="analytics-heading"><div><p class="eyebrow">SMARTDOCK ANALYTICS</p><h2>${title}</h2><p>Kalenderwoche ab ${date(week)}. Zeitzone: Europe/Berlin.</p></div><div class="analytics-filters"><label>Ansicht<select data-analytics-mode><option value="website" ${!isConfig?'selected':''}>Website</option><option value="configurator" ${isConfig?'selected':''}>Konfigurator</option></select></label><label>Kalenderwoche<select data-analytics-week>${[...new Set([...keys,...Object.keys(journeys),data.currentWeek])].sort().reverse().map(w=>`<option value="${escape(w)}" ${w===week?'selected':''}>Ab ${date(w)}${w===data.currentWeek?' (laufend)':''}</option>`).join('')}</select></label></div></div>`;
 const updated=data.report?.updated_at;
 const serverStatus=`<div class="analytics-status"><p>Serverstatistik: ${updated?new Date(updated).toLocaleString('de-DE'):'Noch kein erfolgreicher Import'}. Automatische Wochenaktualisierung montags ab 14 Uhr. Die laufende Woche kann unvollständig sein.</p><button type="button" data-analytics-refresh>Aktuelle Daten einholen</button><p>Websitezahlen bis zum letzten verfügbaren Tagesprotokoll. Konfiguratorereignisse werden beim Aktualisieren neu geladen.</p><p data-analytics-refresh-status role="status" aria-live="polite"></p></div>`;
 if(data.importStatus?.ok===false)html+='<p class="analytics-status">Der letzte Serverlog-Import ist fehlgeschlagen. Vorhandene Zahlen bleiben mit ihrem ursprünglichen Datenstand sichtbar.</p>';
 if(!value)html+='<div class="analytics-empty">Für diesen Zeitraum liegen noch keine '+(isConfig?'zugestimmten Konfiguratorereignisse':'importierten Serverdaten')+' vor. Fehlende Daten sind keine Nullbesuche.</div>';
 if(isConfig){
  html+='<p>Die detaillierte Konfiguratorauswertung läuft seit dem 16.12.2026. Frühere Schritte können nicht rückwirkend ermittelt werden. Erfasst werden nur zugestimmte Besuche; angemeldete Admins und Händler sind ausgeschlossen.</p>';
  const reached=journey?.steps||{},opened=reached.config_open||0;
  html+='<p>Erfasst werden nur Besuche mit Zustimmung zu optionalen Diensten. Ein Besuch kann mehrere Schritte erreichen; Herstellerzweige sind alternative Wege. Die Werte sind keine vollständige Besucherzählung.</p>';
  html+=cards([['Erfasste Besuche',opened],['Systemauswahl',reached.step2_system||0],['Händler gewählt',reached.dealer||0],['Anfrage versendet',reached.submitted||0]],!value);
  html+='<h3>Erreichte Schritte pro Besuch</h3><div class="analytics-steps">'+steps.map(([key,label])=>{const n=reached[key]||0;return '<div><span>'+label+'</span><div class="analytics-track"><i style="width:'+Math.min(100,opened?n/opened*100:0)+'%"></i></div><strong>'+(!value?'–':count(n))+'</strong></div>';}).join('')+'</div><p>„Anfrage versendet“ zählt eine vom Server angenommene Anfrage. Es ist kein Zustellnachweis für E-Mails. Detaillierte Schritte stehen erst ab Einbau der Erfassung zur Verfügung.</p>';
  if(journey){html+='<h3>Letzter Schritt ohne versendete Anfrage</h3><p>Besuche mit mindestens 30 Minuten ohne erfasstes Ereignis. Ein späterer Wiedereinstieg ist möglich; dies ist eine Näherung für Abbrüche.</p><div class="table-scroll"><table><thead><tr><th>Letzter Schritt</th><th>Besuche</th></tr></thead><tbody>'+Object.entries(journey.exits||{}).sort((a,b)=>b[1]-a[1]).map(([key,n])=>'<tr><td>'+escape(steps.find(s=>s[0]===key)?.[1]||key)+'</td><td>'+count(n)+'</td></tr>').join('')+'</tbody></table></div>';}
 }else{
  html+=cards([['Besuche',record?.visits],['Geschätzte Besucher',record?.visitors],['Seiten pro Besuch',record?.visits?decimal(record.pages/record.visits):'–'],['Verweildauer je Besuch',record?.visits?decimal(record.seconds/record.visits)+' s':'–']],!value);
  html+='<p>Gezählt werden erfolgreiche Aufrufe bekannter Inhaltsseiten. Bekannte Bots, API, Dateien und geschützte Bereiche sind ausgeschlossen. Besucher werden anhand anonymisierter Netzwerkmerkmale geschätzt. Die Verweildauer endet beim letzten Seitenabruf; Einseitenbesuche werden mit 0 Sekunden erfasst. Daher weichen diese Werte von AWStats ab.</p>';
  if(record)html+='<p>Erfasste Inhaltsaufrufe: <strong>'+count(record.pages)+'</strong>. Besuche mit Konfiguratoraufruf: <strong>'+count(record.configurator)+'</strong>. Daten in dieser Woche: '+date(record.first)+' bis '+date(record.last)+'.</p>';
  const total=weeklyTotals(Object.values(weeks));html+='<h3>Seit Beginn der verfügbaren Aufzeichnung</h3><p><strong>'+count(total.visits)+' Besuche</strong> und '+count(total.pages)+' Inhaltsaufrufe. Wochenbesucher werden nicht zu einer eindeutigen Gesamtbesucherzahl addiert.</p>';
  const bars=keys.slice(-12).map(k=>({key:k,n:weeks[k].visits})),max=Math.max(1,...bars.map(x=>x.n));
  html+='<h3>Besuche nach Kalenderwoche</h3><div class="analytics-weeks">'+bars.map(x=>'<div><span>'+date(x.key)+'</span><div class="analytics-track"><i style="width:'+x.n/max*100+'%"></i></div><strong>'+count(x.n)+'</strong></div>').join('')+'</div>';
 }
 const sources=Object.entries((isConfig?journey:record)?.sources||{}).sort((a,b)=>b[1]-a[1]);
 html+='<div class="analytics-heading"><h3>Zugriffsquellen</h3><label>Einträge<select data-analytics-limit><option value="10" '+(limit===10?'selected':'')+'>Top 10</option><option value="100" '+(limit===100?'selected':'')+'>Top 100</option></select></label></div><p>Quelle des ersten erfassten Inhaltsaufrufs im Besuch. Ohne übermittelten Verweis bleibt die Herkunft unbekannt. Keine Liste einzelner Personen.</p><div class="table-scroll"><table><thead><tr><th>Quelle</th><th>Besuche</th></tr></thead><tbody>'+sources.slice(0,limit).map(([source,n])=>'<tr><td>'+escape(source)+'</td><td>'+count(n)+'</td></tr>').join('')+'</tbody></table></div>'+(sources.length?'':'<p>Für diesen Zeitraum keine Quellen verfügbar.</p>');
 return html+serverStatus;
}
function cards(values,empty){return '<div class="analytics-kpis">'+values.map(([label,n])=>'<article><span>'+label+'</span><strong>'+(empty?'–':typeof n==='number'?count(n):escape(n??'–'))+'</strong></article>').join('')+'</div>';}
export function mountAnalytics(root,api){let data=null,week='',mode='website',limit=10,disposed=false;
 let refreshing=false;
 const render=()=>{if(!disposed&&data)root.innerHTML=analyticsView(data,week,mode,limit);};
 root.innerHTML='<h2>Analytics</h2><p role="status">Statistik wird geladen …</p>';
 root.addEventListener('click',async event=>{
  const button=event.target.closest('[data-analytics-refresh]');if(!button||refreshing)return;
  refreshing=true;button.disabled=true;button.textContent='Daten werden aktualisiert …';
  try{const result=await api('analytics-refresh',{force:true});data=result;render();const status=root.querySelector('[data-analytics-refresh-status]');if(status)status.textContent=result.importStatus?.ok===false?'Aktualisierung fehlgeschlagen. Die bisherigen Daten bleiben erhalten.':'Die verfügbaren Daten wurden neu eingelesen.';}
  catch(error){const status=root.querySelector('[data-analytics-refresh-status]');if(status)status.textContent=error.message;}
  finally{refreshing=false;if(button.isConnected){button.disabled=false;button.textContent='Aktuelle Daten einholen';}}
 });
 root.addEventListener('change',event=>{const el=event.target;if(el.matches('[data-analytics-week]'))week=el.value;else if(el.matches('[data-analytics-mode]')){mode=el.value;if(mode==='configurator')week=data.currentWeek;}else if(el.matches('[data-analytics-limit]'))limit=Number(el.value);else return;render();});
 api('analytics').then(async result=>{data=result.report?result:await api('analytics-refresh',{});week=Object.keys(data.report?.weeks||{}).filter(w=>w<data.currentWeek).sort().at(-1)||data.currentWeek;render();}).catch(error=>{if(!disposed)root.innerHTML='<h2>Analytics</h2><p role="status">'+escape(error.message)+'</p>';});
 return()=>{disposed=true;};
}
