const escape=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
export function newsletterCsv(rows){
 const cell=v=>'"'+String(v??'').replace(/^[\s]*[=+@-]/,m=>"'"+m).replace(/"/g,'""')+'"';
 return '\ufeff'+[['E-Mail-Adresse','Gruppe','Sprache','Anmeldedatum'],...rows.filter(r=>r.status==='confirmed').map(r=>[r.email,r.group==='dealer'?'Händler':'Endkunden',r.language,r.created_at])].map(r=>r.map(cell).join(';')).join('\r\n');
}
export function newsletterEligible(rows,group){
 return [...new Map(rows.filter(s=>s.status==='confirmed'&&(group==='all'||s.group===group)).map(s=>[s.email.trim().toLowerCase(),s])).values()];
}
export function newsletterBold(text,start,end){
 if(start>=2&&text.slice(start-2,start)==='**'&&text.slice(end,end+2)==='**')return {text:text.slice(0,start-2)+text.slice(start,end)+text.slice(end+2),start:start-2,end:end-2};
 const raw=text.slice(start,end);
 if(!raw.trim())return {text:text.slice(0,start)+'**Text**'+text.slice(end),start:start+2,end:start+6};
 const leading=raw.match(/^\s*/)[0],trailing=raw.match(/\s*$/)[0],core=raw.trim();
 const lines=core.split(/(\r?\n)/);const filled=lines.filter(line=>line.trim()&&!/^\r?\n$/.test(line));
 const remove=filled.every(line=>/^\s*\*\*.+\*\*\s*$/.test(line));
 const formatted=lines.map(line=>{
  if(!line.trim()||/^\r?\n$/.test(line))return line;
  const prefix=line.match(/^\s*/)[0],suffix=line.match(/\s*$/)[0],value=line.trim();
  return prefix+(remove?value.slice(2,-2):'**'+value+'**')+suffix;
 }).join('');
 const replacement=leading+formatted+trailing;
 const innerStart=start+leading.length+(lines.length===1&&!remove?2:0);
 const innerEnd=start+leading.length+formatted.length-(lines.length===1&&!remove?2:0);
 return {text:text.slice(0,start)+replacement+text.slice(end),start:innerStart,end:innerEnd};
}
const newsletterAudienceLabel=group=>group==='all'?'Alle':group==='dealer'?'Händler':'Endkunden';
export function newsletterCampaignRows(campaigns){
 return campaigns.map(c=>{const content=JSON.parse(c.content_json),draft=c.status==='draft';return '<tr><td>'+escape(content.subject)+'</td><td>'+newsletterAudienceLabel(c.audience)+'</td><td>'+(draft?'Entwurf':'Zum Versand übergeben')+'</td><td>'+Number(c.sent||0)+' / '+Number(c.recipient_count)+' versendet · '+Number(c.failed||0)+' Fehler · '+Number(c.cancelled||0)+' ausgelassen</td><td><button type="button" data-campaign="'+Number(c.id)+'">'+(draft?'Öffnen &amp; bearbeiten':'Ansehen')+'</button></td></tr>';}).join('');
}
export function newsletterTestRows(rows){
 const labels={queued:'Wartet auf Versand',processing:'Wird versendet',sent:'An E-Mail-Server übergeben',failed:'Übergabe fehlgeschlagen',cancelled:'Abgebrochen'};
 return rows.map(row=>'<tr><td>'+escape(row.recipient_email)+'</td><td>'+escape(labels[row.status]||row.status)+'</td><td>'+Number(row.attempts||0)+'</td><td>'+escape(row.created_at)+'</td></tr>').join('')||'<tr><td colspan="4">Noch keine Probenachrichten angelegt.</td></tr>';
}
export function mountNewsletter(node,api){
 let state=null,group='dealer',current=null,preview=null,busy=false;
 const label=newsletterAudienceLabel;
 const message=text=>{node.querySelectorAll('[data-newsletter-status]').forEach(status=>status.textContent=text);};
 const eligible=()=>newsletterEligible(state.subscribers,group);
 async function refresh(){state=await api('newsletter-admin');render();}
 function render(){
  node.innerHTML='<h2>Newsletterstudio</h2><p>Absender: newsletter@smartdock.de</p><div class="newsletter-actions">'+['dealer','customer','all'].map(g=>'<button type="button" data-group="'+g+'" class="primary-button">'+label(g)+' ('+newsletterEligible(state.subscribers,g).length+')</button>').join('')+'</div><p>Alle umfasst sämtliche aktiven Newsletterempfänger aus beiden Gruppen. Händlerzuordnung über die E-Mail-Domain der aktiven Händlerdaten. Bei allgemeinen Mailanbietern zählt nur eine exakt hinterlegte Händleradresse. Abgemeldete, gesperrte und ältere unbestätigte Einträge sind vom Export und Versand ausgeschlossen.</p>'+(!state.ready?'<p>Editor und Export sind vorbereitet. Speichern und Versand benötigen noch die Datenbankerweiterung.</p>':'')+(!state.sendEnabled?'<p>Der Versand ist noch gesperrt, bis Absender und Zustellung geprüft sind.</p>':'')+`<details class="newsletter-import"><summary>Bestehende Kontakte importieren</summary><p>Vorhandene Newsletterkontakte übernehmen. Dubletten werden übersprungen; abgemeldete und gesperrte Kontakte bleiben ausgeschlossen. Es werden keine E-Mails versendet.</p><form id="newsletter-import"><label>Quelle<select name="source"><option value="brevo">Brevo</option><option value="hostinger">Hostinger</option><option value="dealer">Händlerbestand</option></select></label><label>Vorbereitete JSON-Kontaktdatei<input type="file" name="contacts" accept="application/json,.json" required></label><button class="primary-button">Kontakte übernehmen</button></form></details>`+'<div class="newsletter-editor" hidden></div><h3>Gespeicherte Newsletter</h3><div class="table-scroll newsletter-saved-table"><table><thead><tr><th>Betreff</th><th>Gruppe</th><th>Status</th><th>Versand</th><th>Aktion</th></tr></thead><tbody data-saved-campaigns>'+newsletterCampaignRows(state.campaigns)+'</tbody></table></div><details><summary>Status der letzten Probenewsletter</summary><p>„An E-Mail-Server übergeben“ bestätigt die Übergabe, nicht den Eingang im Postfach. Zeiten in UTC.</p><button type="button" data-test-status>Status aktualisieren</button><div class="table-scroll"><table><thead><tr><th>Admin-Adresse</th><th>Status</th><th>Versuche</th><th>Erstellt</th></tr></thead><tbody data-test-deliveries>'+newsletterTestRows(state.testDeliveries||[])+'</tbody></table></div></details><p data-newsletter-status role="status" aria-live="polite"></p>';
 }
 function editor(c=null){
  current=c;preview=null;if(c)group=c.audience;
  const v=c?JSON.parse(c.content_json):{subject:'Neuigkeiten von SMARTDOCK',title:'Neues für dich und dein Boot',text:'Hallo,\n\nhier findest du unsere aktuellen Neuigkeiten rund um SMARTDOCK.\n\nDein SMARTDOCK Team',button_label:'Mehr erfahren',button_url:'https://www.smartdock.de',image_url:''};
  const box=node.querySelector('.newsletter-editor');box.hidden=false;
  box.innerHTML='<h3>Newsletter an '+label(group)+'</h3><p>'+eligible().length+' aktive Empfänger</p><button type="button" data-export>Gruppe als CSV exportieren</button><form id="newsletter-form"><div class="newsletter-actions"><button type="button" data-bold aria-label="Markierten Text fett hervorheben"><strong>Fett</strong></button></div><p>Text in der Nachricht markieren und „Fett“ wählen. Im Editor wird Fettdruck als **Text** angezeigt; die Vorschau zeigt die Formatierung.</p>'+[['subject','Betreff'],['title','Überschrift'],['text','Nachricht'],['button_label','Buttontext (optional)'],['button_url','Buttonziel (HTTPS, optional)']].map(([k,l])=>'<label>'+l+(k==='text'?'<textarea name="text" rows="10" maxlength="8000" required>':'<input name="'+k+'" '+(['subject','title'].includes(k)?'required maxlength="160"':k==='button_label'?'maxlength="160"':'maxlength="1000"')+' value="')+escape(v[k])+(k==='text'?'</textarea>':'">')+'</label>').join('')+'<label>Bild vom PC hochladen (optional)<input type="file" data-image-upload accept="image/jpeg,image/png,image/webp"></label><p>Empfohlen: 1.200 × 675 Pixel im Querformat (16:9). Bilder werden proportional auf maximal 1.200 Pixel Breite und 800 Pixel Höhe verkleinert, ohne Zuschnitt. JPG, PNG oder WebP · bis 5 MB. Das Bild ist nach dem Upload öffentlich abrufbar.</p><input type="hidden" name="image_url" value="'+escape(v.image_url)+'"><div data-image-preview></div><button type="button" data-remove-image>Bild entfernen</button><div class="newsletter-actions"><button type="button" data-save class="primary-button" '+(!state.ready||c?.status==='queued'?'disabled':'')+'>Entwurf speichern und Vorschau</button><button type="button" data-close>Schließen</button></div><p data-newsletter-status role="status" aria-live="polite"></p></form><div class="newsletter-review"></div>';
  showImage(v.image_url);
  if(c?.status==='queued'){box.querySelectorAll('input,textarea,[data-bold]').forEach(el=>el.disabled=true);message('Dieser Newsletter wurde bereits zum Versand übergeben und kann nicht mehr geändert oder erneut versendet werden.');}
  box.scrollIntoView({behavior:'smooth',block:'start'});
 }
 function showImage(url){const box=node.querySelector('[data-image-preview]');box.replaceChildren();if(url){const img=document.createElement('img');img.src=url;img.alt='Ausgewähltes Newsletterbild';img.style.cssText='max-width:100%;max-height:260px;object-fit:contain';box.append(img);}node.querySelector('[data-remove-image]').disabled=!url||current?.status==='queued';}
 node.addEventListener('change',async e=>{if(!e.target.matches('[data-image-upload]'))return;const file=e.target.files[0];if(!file)return;if(busy){e.target.value='';return;}if(file.size>5*1024*1024){message('Das Bild darf höchstens 5 MB groß sein.');e.target.value='';return;}busy=true;const field=e.target;field.disabled=true;message('Bild wird hochgeladen …');try{const data=new FormData();data.append('image',file);const result=await api('newsletter-upload',data);node.querySelector('[name="image_url"]').value=result.url;showImage(result.url);message('Bild hochgeladen. Speichere den Entwurf, um die Newsletter-Vorschau zu aktualisieren.');}catch(err){message(err.message);}finally{busy=false;field.disabled=false;field.value='';}});
 async function review(){
  preview=await api('newsletter-preview',{id:current.id});const box=node.querySelector('.newsletter-review');
  box.innerHTML='<h3>Vorschau · '+label(group)+'</h3><p>'+preview.count+' Empfänger · newsletter@smartdock.de</p><iframe title="Newsletter-Vorschau" sandbox=""></iframe><div class="newsletter-actions"><button type="button" data-test '+(!state.testEnabled||current?.status!=='draft'?'disabled':'')+'>Probenewsletter an alle aktiven Admins</button><button type="button" data-send class="primary-button" '+(!state.sendEnabled||!preview.count||current?.status!=='draft'?'disabled':'')+'>An '+preview.count+' '+(group==='all'?'Empfänger':label(group))+' senden</button></div>'+(!state.sendEnabled?'<p>Der Gruppenversand ist derzeit zentral gesperrt. Der Entwurf und die Vorschau können weiter bearbeitet werden.</p>':'');
  box.insertAdjacentHTML('beforeend','<p data-newsletter-status role="status" aria-live="polite"></p>');box.querySelector('iframe').srcdoc=preview.html;
 }
 node.addEventListener('input',()=>{preview=null;const box=node.querySelector('.newsletter-review');if(box)box.replaceChildren();});
 node.addEventListener('submit',async e=>{
  if(e.target.id==='newsletter-import'){
   e.preventDefault();if(busy)return;busy=true;
   try{const file=e.target.elements.contacts.files[0];if(!file||file.size>60000)throw Error('Bitte eine JSON-Datei bis 60 KB wählen.');const entries=JSON.parse(await file.text());if(!Array.isArray(entries)||!entries.length||entries.length>500)throw Error('Bitte 1 bis 500 Kontakte importieren.');const source=e.target.elements.source.value;const result=await api('newsletter-import',{entries,source});await refresh();const c=result.counts;message(`${c.inserted} neu · ${c.activated} aktiviert · ${c.existing} bereits vorhanden · ${c.suppressed} abgemeldet/gesperrt übersprungen. Keine E-Mails versendet.`);}catch(err){message(err.message);}finally{busy=false;}return;
  }
  if(e.target.id!=='newsletter-form')return;e.preventDefault();e.stopPropagation();await save(e.target);
 });
 async function save(form){
  if(busy)return;
  if(!form.reportValidity()){message('Bitte die markierten Pflichtfelder prüfen.');return;}
  busy=true;const button=form.querySelector('[data-save]');button.disabled=true;button.textContent='Wird gespeichert …';message('Entwurf wird gespeichert und Vorschau wird geladen …');
  try{const result=await api('newsletter-save',{...Object.fromEntries(new FormData(form)),audience:group,id:current?.id||0,revision:current?.revision||0});state=await api('newsletter-admin');node.querySelector('[data-saved-campaigns]').innerHTML=newsletterCampaignRows(state.campaigns);current=state.campaigns.find(c=>Number(c.id)===Number(result.id));if(!current)throw Error('Der Entwurf wurde gespeichert, konnte aber nicht neu geladen werden. Bitte die Seite erneut öffnen.');await review();message('Entwurf gespeichert. Prüfe Inhalt und Empfänger vor dem Versand.');node.querySelector('.newsletter-review').scrollIntoView({behavior:'smooth',block:'start'});}catch(err){message(err.message);}finally{busy=false;if(button.isConnected){button.disabled=false;button.textContent='Entwurf speichern und Vorschau';}}
 }
 node.addEventListener('click',async e=>{
  const b=e.target.closest('button');if(!b||busy)return;
  if(b.hasAttribute('data-test-status')){busy=true;b.disabled=true;try{state=await api('newsletter-admin');node.querySelector('[data-test-deliveries]').innerHTML=newsletterTestRows(state.testDeliveries||[]);message('Probeversand-Status aktualisiert.');}catch(err){message(err.message);}finally{busy=false;b.disabled=false;}return;}
  if(b.hasAttribute('data-save')){e.preventDefault();e.stopPropagation();await save(b.closest('form'));return;}
  if(b.hasAttribute('data-bold')){const field=node.querySelector('[name="text"]');if(field.disabled)return;const result=newsletterBold(field.value,field.selectionStart,field.selectionEnd);if(result.text.length>8000){message('Die Nachricht darf höchstens 8.000 Zeichen lang sein.');return;}field.value=result.text;field.focus();field.setSelectionRange(result.start,result.end);preview=null;node.querySelector('.newsletter-review').replaceChildren();return;}
  if(b.hasAttribute('data-remove-image')){node.querySelector('[name="image_url"]').value='';showImage('');preview=null;node.querySelector('.newsletter-review').replaceChildren();return;}
  if(b.dataset.group){group=b.dataset.group;editor();return;}
  if(b.dataset.campaign){
   busy=true;b.disabled=true;message('Gespeicherter Newsletter wird geladen …');
   try{state=await api('newsletter-admin');const campaign=state.campaigns.find(c=>Number(c.id)===Number(b.dataset.campaign));if(!campaign)throw Error('Dieser Newsletter ist nicht mehr in der Liste. Bitte die Seite neu laden.');editor(campaign);await review();message(campaign.status==='draft'?'Gespeicherten Entwurf geöffnet. Zielgruppe: '+label(group)+'. Änderungen vor dem Versand speichern und prüfen.':'Dieser Newsletter wurde bereits zum Versand übergeben und kann nur angesehen werden.');}catch(err){message(err.message);}finally{busy=false;if(b.isConnected)b.disabled=false;}return;
  }
  if(b.hasAttribute('data-close')){node.querySelector('.newsletter-editor').hidden=true;return;}
  if(b.hasAttribute('data-export')){const blob=new Blob([newsletterCsv(eligible())],{type:'text/csv;charset=utf-8'});const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download='SMARTDOCK-Newsletter-'+label(group)+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);return;}
  if(!b.hasAttribute('data-test')&&!b.hasAttribute('data-send'))return;
  if(!preview){message('Bitte zuerst den Entwurf speichern und die Vorschau laden.');return;}
  const send=b.hasAttribute('data-send');
  if(send&&!window.confirm('Newsletter „'+JSON.parse(current.content_json).subject+'“ jetzt an '+preview.count+' '+label(group)+' senden?'))return;
  busy=true;b.disabled=true;const originalLabel=b.textContent;b.textContent=send?'Versand wird vorbereitet …':'Probenewsletter wird vorbereitet …';message(send?'Newsletter wird zum Versand vorbereitet …':'Probenewsletter an die aktiven Admins wird vorbereitet …');
  try{const result=await api(send?'newsletter-send':'newsletter-test',{id:current.id,fingerprint:preview.fingerprint});if(send){await refresh();message('Newsletter wurde einmalig in die Versandwarteschlange übernommen.');}else{message('Probe-Mail zum Versand an '+result.recipient+' übergeben.');state=await api('newsletter-admin');node.querySelector('[data-test-deliveries]').innerHTML=newsletterTestRows(state.testDeliveries||[]);}}catch(err){message(err.status===429?'Zu viele Versandversuche: höchstens 3 innerhalb von 15 Minuten. Bitte warten und den Probeversand-Status unten prüfen.':err.message);}finally{busy=false;if(b.isConnected){b.disabled=false;b.textContent=originalLabel;}}
 });
 node.innerHTML='<h2>Newsletterstudio</h2><p data-newsletter-status role="status">Wird geladen …</p>';
 refresh().catch(e=>message(e.message));
}
