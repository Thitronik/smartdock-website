const translations={
 de:['Downloads','Zurück zum Händlerbereich','Logopaket','SMARTDOCK Logos für Web und Druck als ZIP-Datei.','Logopaket herunterladen','Präsentationsvideo','SMARTDOCK Präsentationsvideo für Displays und Websites in Full HD.','Video herunterladen','SMARTDOCK auf der boot Düsseldorf 2027','Besuche uns vom 23. bis 31. Januar 2027 auf der boot Düsseldorf. Wir freuen uns auf den Austausch mit dir.','Halle 10 · Stand A 59','Offizielle Messeinformationen','News & Termine'],
 en:['Downloads','Back to the dealer area','Logo package','SMARTDOCK logos for web and print as a ZIP file.','Download logo package','Presentation video','SMARTDOCK presentation video for displays and websites in Full HD.','Download video','SMARTDOCK at boot Düsseldorf 2027','Visit us at boot Düsseldorf from 23 to 31 January 2027. We look forward to meeting you.','Hall 10 · Stand A 59','Official show information','News & events'],
 fr:['Téléchargements','Retour à l’espace revendeurs','Pack de logos','Logos SMARTDOCK pour le Web et l’impression au format ZIP.','Télécharger les logos','Vidéo de présentation','Vidéo de présentation SMARTDOCK pour écrans et sites Web en Full HD.','Télécharger la vidéo','SMARTDOCK au salon boot Düsseldorf 2027','Retrouvez-nous au salon boot Düsseldorf du 23 au 31 janvier 2027. Nous serons ravis d’échanger avec vous.','Hall 10 · Stand A 59','Informations officielles du salon','Actualités & événements'],
 nl:['Downloads','Terug naar het dealerportaal','Logopakket','SMARTDOCK-logo’s voor web en drukwerk als ZIP-bestand.','Logopakket downloaden','Presentatievideo','SMARTDOCK-presentatievideo voor displays en websites in Full HD.','Video downloaden','SMARTDOCK op boot Düsseldorf 2027','Bezoek ons van 23 tot en met 31 januari 2027 op boot Düsseldorf. We kijken ernaar uit u te ontmoeten.','Hal 10 · Stand A 59','Officiële beursinformatie','Nieuws & evenementen'],
 es:['Descargas','Volver al área de distribuidores','Paquete de logotipos','Logotipos SMARTDOCK para web e impresión en un archivo ZIP.','Descargar logotipos','Vídeo de presentación','Vídeo de presentación SMARTDOCK para pantallas y sitios web en Full HD.','Descargar vídeo','SMARTDOCK en boot Düsseldorf 2027','Visítenos en boot Düsseldorf del 23 al 31 de enero de 2027. Estaremos encantados de conversar con usted.','Pabellón 10 · Stand A 59','Información oficial de la feria','Noticias y eventos']
};
export function mountDealerResources(root,details,language){
 const t=translations[language]||translations.de;
 const base=(language==='de'?'':'/'+language)+'/haendlerbereich/';
 const url=path=>window.__sdPagesUrl?.(path)||path;
 const section=location.pathname.replace(/\/$/,'').split('/').at(-1);
 const grid=details.querySelector('.tile-grid');
 for(const [index,tile] of [...grid.querySelectorAll('.tile')].entries()){
  if(index===0){const link=document.createElement('a');link.className='dealer-tile-link';link.href=url(base+'news/');link.append(...tile.childNodes);tile.append(link);}
  else{tile.classList.add('under-development');const badge=document.createElement('span');badge.className='development-badge';badge.textContent='Under Development';tile.append(badge);}
 }
 const tile=document.createElement('article');tile.className='tile';
 tile.innerHTML=`<a class="dealer-tile-link" href="${url(base+'downloads/')}"><img src="${url('/media/dealer/documents.png')}" alt="" loading="lazy" width="1536" height="1024"><h3><span>${t[0]}</span></h3></a>`;
 grid.append(tile);
 if(!['news','downloads'].includes(section))return false;
 details.hidden=true;
 root.querySelector('.page-hero h1').textContent=section==='news'?t[12]:t[0];
 document.title='SMARTDOCK · '+(section==='news'?t[12]:t[0]);
 const content=document.createElement('section');content.className='dealer-resources';
 const back=document.createElement('a');back.className='dealer-back';back.href=url(base);back.textContent='← '+t[1];content.append(back);
 const article=document.createElement('article');article.className='card resource-card';
 if(section==='news'){
  article.innerHTML=`<p class="kicker">23.–31.01.2027</p><h2>${t[8]}</h2><p>${t[9]}</p><p class="event-stand">${t[10]}</p><a href="https://www.boot.com/en/Exhibit/Information/Data_Facts" target="_blank" rel="noopener noreferrer">${t[11]} ↗</a>`;
  content.append(article);
 }else{
  const cards=document.createElement('div');cards.className='download-grid';
  for(const [id,title,description,label,type] of [['logos',t[2],t[3],t[4],'ZIP'],['presentation',t[5],t[6],t[7],'MP4 · Full HD']]){
   const card=document.createElement('article');card.className='card resource-card';
   card.innerHTML=`<p class="kicker">${type}</p><h2>${title}</h2><p>${description}</p><a class="resource-download" href="/api/index.php?portal=dealer&amp;action=dealer-download&amp;file=${id}">${label} ↓</a>`;cards.append(card);
  }
  content.append(cards);
 }
 details.after(content);return true;
}
