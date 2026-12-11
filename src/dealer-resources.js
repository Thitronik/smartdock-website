export const imagePackageCopy={
 de:['Bilderpaket','8 SMARTDOCK Produktfotos, Renderings und Smartphone-Motive in Originalauflösung als ZIP-Datei.','Bilderpaket herunterladen'],
 en:['Image package','8 SMARTDOCK product photos, renderings and smartphone images in original resolution as a ZIP file.','Download image package'],
 fr:['Pack d’images','8 photos de produits, rendus et visuels de smartphone SMARTDOCK en résolution d’origine, au format ZIP.','Télécharger les images'],
 nl:['Beeldpakket','8 SMARTDOCK-productfoto’s, renders en smartphonebeelden in originele resolutie als ZIP-bestand.','Beeldpakket downloaden'],
 es:['Paquete de imágenes','8 fotografías de productos, renders e imágenes de smartphone SMARTDOCK en resolución original, en un archivo ZIP.','Descargar imágenes']
};
const translations={
 de:['Serviceunterlagen & Downloads','Zurück zum Händlerbereich','Logopaket','SMARTDOCK Logos für Web und Druck als ZIP-Datei.','Logopaket herunterladen','Präsentationsvideo','SMARTDOCK Präsentationsvideo für Displays und Websites in Full HD.','Video herunterladen','SMARTDOCK auf der boot Düsseldorf 2027','Besuche uns vom 23. bis 31. Januar 2027 auf der boot Düsseldorf. Wir freuen uns auf den Austausch mit dir.','Halle 10 · Stand A 59','Offizielle Messeinformationen','News & Termine'],
 en:['Service documents & downloads','Back to the dealer area','Logo package','SMARTDOCK logos for web and print as a ZIP file.','Download logo package','Presentation video','SMARTDOCK presentation video for displays and websites in Full HD.','Download video','SMARTDOCK at boot Düsseldorf 2027','Visit us at boot Düsseldorf from 23 to 31 January 2027. We look forward to meeting you.','Hall 10 · Stand A 59','Official show information','News & events'],
 fr:['Documents de service & téléchargements','Retour à l’espace revendeurs','Pack de logos','Logos SMARTDOCK pour le Web et l’impression au format ZIP.','Télécharger les logos','Vidéo de présentation','Vidéo de présentation SMARTDOCK pour écrans et sites Web en Full HD.','Télécharger la vidéo','SMARTDOCK au salon boot Düsseldorf 2027','Retrouvez-nous au salon boot Düsseldorf du 23 au 31 janvier 2027. Nous serons ravis d’échanger avec vous.','Hall 10 · Stand A 59','Informations officielles du salon','Actualités & événements'],
 nl:['Servicedocumenten & downloads','Terug naar het dealerportaal','Logopakket','SMARTDOCK-logo’s voor web en drukwerk als ZIP-bestand.','Logopakket downloaden','Presentatievideo','SMARTDOCK-presentatievideo voor displays en websites in Full HD.','Video downloaden','SMARTDOCK op boot Düsseldorf 2027','Bezoek ons van 23 tot en met 31 januari 2027 op boot Düsseldorf. We kijken ernaar uit u te ontmoeten.','Hal 10 · Stand A 59','Officiële beursinformatie','Nieuws & evenementen'],
 es:['Documentación de servicio y descargas','Volver al área de distribuidores','Paquete de logotipos','Logotipos SMARTDOCK para web e impresión en un archivo ZIP.','Descargar logotipos','Vídeo de presentación','Vídeo de presentación SMARTDOCK para pantallas y sitios web en Full HD.','Descargar vídeo','SMARTDOCK en boot Düsseldorf 2027','Visítenos en boot Düsseldorf del 23 al 31 de enero de 2027. Estaremos encantados de conversar con usted.','Pabellón 10 · Stand A 59','Información oficial de la feria','Noticias y eventos']
};
export function mountDealerResources(root,details,language,api){
 const t=translations[language]||translations.de;
 const base=(language==='de'?'':'/'+language)+'/haendlerbereich/';
 const url=path=>window.__sdPagesUrl?.(path)||path;
 const section=location.pathname.replace(/\/$/,'').split('/').at(-1);
 const grid=details.querySelector('.tile-grid');
 for(const [index,tile] of [...grid.querySelectorAll('.tile')].entries()){
  if(index===0||index===1){
   if(index===1)tile.querySelector('h3 span').textContent=t[0];
   const link=document.createElement('a');link.className='dealer-tile-link';link.href=url(base+(index===0?'news/':'downloads/'));link.append(...tile.childNodes);tile.append(link);
  }else{
   tile.classList.add('under-development');const suffix=document.createElement('small');suffix.className='development-badge';suffix.textContent='(Under Development)';tile.querySelector('h3 span').append(document.createTextNode(' '),suffix);
  }
 }
 if(!['news','downloads'].includes(section))return false;
 details.hidden=true;
 root.querySelector('.page-hero h1').textContent=section==='news'?t[12]:t[0];
 document.title='SMARTDOCK · '+(section==='news'?t[12]:t[0]);
 const content=document.createElement('section');content.className='dealer-resources';
 const back=document.createElement('a');back.className='dealer-back';back.href=url(base);back.textContent='← '+t[1];content.append(back);
 const article=document.createElement('article');article.className='card resource-card';
 if(section==='news'){
  article.classList.add('event-news');
  article.innerHTML=`<div class="event-news-copy"><p class="kicker">23.–31.01.2027</p><h2>${t[8]}</h2><p>${t[9]}</p><p class="event-stand">${t[10]}</p><a href="https://www.boot.com/en/Exhibit/Information/Data_Facts" target="_blank" rel="noopener noreferrer">${t[11]} ↗</a></div><div class="event-news-media"><img src="${url('/media/dealer/boot-duesseldorf-2027.jpg')}" alt="boot Düsseldorf 2027 – We love water" width="898" height="1181" loading="lazy"></div>`;
  content.append(article);
  for(const event of additionalEvents){
   const card=document.createElement('article');card.className='card resource-card event-news';
   card.innerHTML=`<div class="event-news-copy"><p class="kicker">${event.date}</p><h2>SMARTDOCK · ${event.name} 2027</h2><p>${event.text[language]||event.text.de}</p><p class="event-stand">${event.venue}</p><a href="${event.url}" target="_blank" rel="noopener noreferrer">${t[11]} ↗</a></div><div class="event-news-media event-logo"><img src="${url('/media/dealer/'+event.logo)}" alt="${event.name}" width="1920" height="${event.height}" loading="lazy"></div>`;
   content.append(card);
  }
 }else{
  const terms=downloadTerms[language]||downloadTerms.de;
  const conditions=document.createElement('section');conditions.className='card download-terms';
  conditions.innerHTML=`<h2>${terms[0]}</h2><p>${terms[1]}</p><ul>${terms.slice(2,7).map(text=>`<li>${text}</li>`).join('')}</ul><p class="muted">${terms[7]}</p>`;
  const consent=document.createElement('label');consent.className='download-consent';
  const checkbox=document.createElement('input');checkbox.type='checkbox';checkbox.required=true;
  const consentText=document.createElement('span');consentText.textContent=terms[8];consent.append(checkbox,consentText);conditions.append(consent);content.append(conditions);
  const feedback=document.createElement('p');feedback.className='download-status';feedback.setAttribute('role','status');feedback.setAttribute('aria-live','polite');conditions.append(feedback);
  const cards=document.createElement('div');cards.className='download-grid';
  const images=imagePackageCopy[language]||imagePackageCopy.de;
  for(const [id,title,description,label,type] of [['logos',t[2],t[3],t[4],'ZIP'],['presentation',t[5],t[6],t[7],'MP4 · Full HD'],['images',...images,'ZIP · 8']]){
   const card=document.createElement('article');card.className='card resource-card';
   card.innerHTML=`<p class="kicker">${type}</p><h2>${title}</h2><p>${description}</p><button type="button" class="resource-download" data-download="${id}" disabled>${label} ↓</button>`;cards.append(card);
  }
  content.append(cards);
  const buttons=[...cards.querySelectorAll('[data-download]')];let busy=false;
  checkbox.addEventListener('change',()=>buttons.forEach(button=>button.disabled=busy||!checkbox.checked));
  cards.addEventListener('click',async event=>{
   const button=event.target.closest('[data-download]');if(!button||busy||!checkbox.checked)return;
   busy=true;buttons.forEach(button=>button.disabled=true);feedback.textContent=terms[9];
   try{
    await api('dealer-download-accept',{accepted:true,version:DOWNLOAD_TERMS_VERSION,language});
    const link=document.createElement('a');link.href='/api/index.php?portal=dealer&action=dealer-download&file='+encodeURIComponent(button.dataset.download);link.download='';document.body.append(link);link.click();link.remove();feedback.textContent=terms[10];
   }catch(error){feedback.textContent=error.message;}finally{busy=false;buttons.forEach(button=>button.disabled=!checkbox.checked);}
  });
 }
 details.after(content);return true;
}

export const DOWNLOAD_TERMS_VERSION='media-20261210-v1';
export const downloadTerms={
 de:['Nutzungsbedingungen für SMARTDOCK Materialien','Die bereitgestellten Logos, Videos und Unterlagen sind ausschließlich für die Zusammenarbeit mit SMARTDOCK bestimmt. Rechteinhaber ist die Thitronik GmbH beziehungsweise der jeweils benannte Rechteinhaber.','Erlaubte Nutzung: Als freigeschalteter Händler darfst du die Materialien im Rahmen deiner SMARTDOCK-Partnerschaft zur Präsentation und Bewerbung von SMARTDOCK auf deinen eigenen Unternehmenswebsites, Social-Media-Kanälen, Displays sowie in deinen eigenen Verkaufs- und Serviceunterlagen verwenden. Das Nutzungsrecht ist einfach und nicht übertragbar.','Keine Weitergabe: Die Weitergabe der Originaldateien oder Downloadpakete an Dritte, der Weiterverkauf, die Unterlizenzierung und das Bereitstellen in öffentlich zugänglichen Downloadsammlungen sind ausdrücklich untersagt. Die oben erlaubte Veröffentlichung zur Präsentation von SMARTDOCK bleibt gestattet.','Marke und Inhalte: Logos, Markenhinweise und Aussagen dürfen nicht inhaltlich verändert, irreführend verwendet oder für fremde Produkte eingesetzt werden. Technische Größen- und Formatanpassungen sind erlaubt, sofern Darstellung, Proportionen und Inhalt erhalten bleiben.','Dauer: Die Nutzung ist an die bestehende SMARTDOCK-Zusammenarbeit gebunden. Endet diese, dürfen die Materialien nicht weiter eingesetzt werden; veröffentlichte Materialien und gespeicherte Originaldateien sind zu entfernen, soweit keine gesetzlichen Aufbewahrungspflichten entgegenstehen.','Weitere Nutzungen: Für andere Zwecke oder eine Weitergabe ist vorab eine ausdrückliche schriftliche Freigabe von SMARTDOCK erforderlich. Fragen bitte an smartdock@thitronik.de richten.','Stand: 10.12.2026','Ich habe die Nutzungsbedingungen gelesen und akzeptiere sie.','Download wird vorbereitet …','Der Download wurde angefordert.'],
 en:['Terms of use for SMARTDOCK materials','The logos, videos and documents provided are intended exclusively for cooperation with SMARTDOCK. Rights remain with Thitronik GmbH or the respective identified rights holder.','Permitted use: As an approved dealer, you may use these materials within your SMARTDOCK partnership to present and promote SMARTDOCK on your own business websites, social media channels and displays, and in your own sales and service documents. This licence is non-exclusive and non-transferable.','No redistribution: Giving original files or download packages to third parties, reselling, sublicensing or placing them in publicly accessible download libraries is expressly prohibited. Publication to present SMARTDOCK as permitted above remains allowed.','Brand and content: Logos, brand notices and statements must not be substantively altered, used misleadingly or used for unrelated products. Technical size and format adjustments are permitted if appearance, proportions and content are preserved.','Duration: Use is tied to your ongoing cooperation with SMARTDOCK. When that cooperation ends, use must stop and published materials and stored original files must be removed, except where statutory retention obligations apply.','Other uses: Other purposes or redistribution require prior express written permission from SMARTDOCK. Please send questions to smartdock@thitronik.de.','Version date: 10 December 2026','I have read and accept the terms of use.','Preparing download …','The download has been requested.'],
 fr:['Conditions d’utilisation des supports SMARTDOCK','Les logos, vidéos et documents fournis sont exclusivement destinés à la coopération avec SMARTDOCK. Les droits restent la propriété de Thitronik GmbH ou du titulaire des droits indiqué.','Utilisation autorisée : en tant que revendeur agréé, vous pouvez utiliser ces supports dans le cadre de votre partenariat SMARTDOCK pour présenter et promouvoir SMARTDOCK sur vos propres sites professionnels, réseaux sociaux et écrans, ainsi que dans vos propres documents de vente et de service. Ce droit d’utilisation est non exclusif et non transférable.','Redistribution interdite : la transmission des fichiers originaux ou des packs de téléchargement à des tiers, leur revente, la concession de sous-licences et leur mise à disposition dans des bibliothèques de téléchargement publiques sont expressément interdites. La publication pour présenter SMARTDOCK dans les conditions autorisées ci-dessus reste permise.','Marque et contenu : les logos, mentions de marque et déclarations ne doivent pas être modifiés sur le fond, utilisés de manière trompeuse ou pour des produits sans rapport. Les adaptations techniques de taille et de format sont autorisées si l’apparence, les proportions et le contenu sont préservés.','Durée : l’utilisation est liée à votre coopération avec SMARTDOCK. À la fin de celle-ci, vous devez cesser toute utilisation et supprimer les supports publiés ainsi que les fichiers originaux conservés, sauf obligation légale de conservation.','Autres utilisations : toute autre utilisation ou redistribution nécessite l’autorisation écrite expresse préalable de SMARTDOCK. Pour toute question, contactez smartdock@thitronik.de.','Version du 10 décembre 2026','J’ai lu et j’accepte les conditions d’utilisation.','Préparation du téléchargement…','Le téléchargement a été demandé.'],
 nl:['Gebruiksvoorwaarden voor SMARTDOCK-materialen','De aangeboden logo’s, video’s en documenten zijn uitsluitend bestemd voor de samenwerking met SMARTDOCK. De rechten blijven bij Thitronik GmbH of de vermelde rechthebbende.','Toegestaan gebruik: als goedgekeurde dealer mag u de materialen binnen uw SMARTDOCK-partnerschap gebruiken om SMARTDOCK te presenteren en te promoten op uw eigen bedrijfswebsites, sociale media en displays, en in uw eigen verkoop- en servicedocumenten. Het gebruiksrecht is niet-exclusief en niet-overdraagbaar.','Geen verspreiding: het doorgeven van originele bestanden of downloadpakketten aan derden, doorverkoop, sublicenties en plaatsing in openbare downloadverzamelingen zijn uitdrukkelijk verboden. Publicatie om SMARTDOCK te presenteren zoals hierboven toegestaan, blijft mogelijk.','Merk en inhoud: logo’s, merkaanduidingen en uitspraken mogen niet inhoudelijk worden gewijzigd, misleidend worden gebruikt of voor andere producten worden ingezet. Technische aanpassingen van formaat en bestandstype zijn toegestaan als weergave, verhoudingen en inhoud behouden blijven.','Duur: het gebruik is verbonden aan de bestaande samenwerking met SMARTDOCK. Bij beëindiging moet het gebruik stoppen en moeten gepubliceerde materialen en opgeslagen originele bestanden worden verwijderd, tenzij een wettelijke bewaarplicht geldt.','Ander gebruik: voor andere doeleinden of verspreiding is vooraf uitdrukkelijke schriftelijke toestemming van SMARTDOCK nodig. Vragen kunt u sturen naar smartdock@thitronik.de.','Versiedatum: 10 december 2026','Ik heb de gebruiksvoorwaarden gelezen en ga ermee akkoord.','Download wordt voorbereid …','De download is aangevraagd.'],
 es:['Condiciones de uso de los materiales SMARTDOCK','Los logotipos, vídeos y documentos facilitados están destinados exclusivamente a la colaboración con SMARTDOCK. Los derechos pertenecen a Thitronik GmbH o al titular de los derechos indicado.','Uso permitido: como distribuidor autorizado, puede utilizar los materiales en el marco de su colaboración con SMARTDOCK para presentar y promocionar SMARTDOCK en sus propios sitios web empresariales, redes sociales y pantallas, así como en sus propios documentos de venta y servicio. El derecho de uso es no exclusivo e intransferible.','Prohibición de redistribución: queda expresamente prohibido entregar los archivos originales o paquetes de descarga a terceros, revenderlos, sublicenciarlos o incluirlos en bibliotecas públicas de descargas. Se permite su publicación para presentar SMARTDOCK en los términos indicados anteriormente.','Marca y contenido: los logotipos, las menciones de marca y las declaraciones no deben modificarse en su contenido, utilizarse de forma engañosa ni emplearse para productos ajenos. Se permiten ajustes técnicos de tamaño y formato siempre que se conserven la apariencia, las proporciones y el contenido.','Duración: el uso está vinculado a la colaboración vigente con SMARTDOCK. Al finalizar esta, deberá cesar el uso y eliminarse el material publicado y los archivos originales guardados, salvo que exista una obligación legal de conservación.','Otros usos: cualquier otro fin o redistribución requiere autorización expresa y escrita previa de SMARTDOCK. Para consultas, contacte con smartdock@thitronik.de.','Versión: 10 de diciembre de 2026','He leído y acepto las condiciones de uso.','Preparando la descarga…','Se ha solicitado la descarga.']
};


// Dates verified against each organiser on 11 December 2026; no booth numbers supplied.
export const additionalEvents=[
 {name:'HISWA te Water',date:'01.–05.09.2027',venue:'Bataviahaven · Lelystad',url:'https://www.hiswatewater.nl/',logo:'hiswa-te-water-logo.png',height:386,text:{
  de:'Triff SMARTDOCK vom 1. bis 5. September 2027 auf der HISWA te Water in Lelystad. Wir freuen uns auf den Austausch mit dir.',
  en:'Meet SMARTDOCK at HISWA te Water in Lelystad from 1 to 5 September 2027. We look forward to seeing you.',
  fr:'Retrouvez SMARTDOCK au salon HISWA te Water à Lelystad du 1er au 5 septembre 2027. Nous serons ravis d’échanger avec vous.',
  nl:'Ontmoet SMARTDOCK op HISWA te Water in Lelystad van 1 tot en met 5 september 2027. We kijken ernaar uit u te ontmoeten.',
  es:'Conozca SMARTDOCK en HISWA te Water, en Lelystad, del 1 al 5 de septiembre de 2027. Estaremos encantados de conversar con usted.'}},
 {name:'METSTRADE',date:'16.–18.11.2027',venue:'RAI Amsterdam',url:'https://www.metstrade.com/registration',logo:'metstrade-logo.png',height:504,text:{
  de:'Triff SMARTDOCK vom 16. bis 18. November 2027 auf der METSTRADE in Amsterdam. Wir freuen uns auf den persönlichen Austausch mit unseren Handelspartnern.',
  en:'Meet SMARTDOCK at METSTRADE in Amsterdam from 16 to 18 November 2027. We look forward to meeting our dealer partners in person.',
  fr:'Retrouvez SMARTDOCK au salon METSTRADE à Amsterdam du 16 au 18 novembre 2027. Nous serons ravis d’échanger avec nos partenaires revendeurs.',
  nl:'Ontmoet SMARTDOCK op METSTRADE in Amsterdam van 16 tot en met 18 november 2027. We kijken uit naar een persoonlijk gesprek met onze dealerpartners.',
  es:'Conozca SMARTDOCK en METSTRADE, en Ámsterdam, del 16 al 18 de noviembre de 2027. Esperamos reunirnos con nuestros distribuidores.'}}
];
