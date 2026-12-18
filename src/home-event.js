const copy={
 DE:['TRIFF UNS VOR ORT','SMARTDOCK auf der boot Düsseldorf','Erlebe SMARTDOCK und lerne unser Team persönlich kennen.','Halle 10 · Stand A 59','Messeinfos'],
 EN:['MEET US IN PERSON','SMARTDOCK at boot Düsseldorf','Discover SMARTDOCK and meet our team in person.','Hall 10 · Stand A 59','Show information'],
 FR:['RENCONTREZ-NOUS','SMARTDOCK au salon boot Düsseldorf','Découvrez SMARTDOCK et rencontrez notre équipe.','Hall 10 · Stand A 59','Informations du salon'],
 NL:['ONTMOET ONS','SMARTDOCK op boot Düsseldorf','Ontdek SMARTDOCK en ontmoet ons team persoonlijk.','Hal 10 · Stand A 59','Beursinformatie'],
 ES:['VEN A CONOCERNOS','SMARTDOCK en boot Düsseldorf','Descubre SMARTDOCK y conoce a nuestro equipo.','Pabellón 10 · Stand A 59','Información de la feria']
};
export function homeEvent(jsx,language='DE'){
 const c=copy[String(language).toUpperCase().split('-')[0]]||copy.DE;
 const asset=globalThis.__sdPagesUrl?.('/media/dealer/boot-duesseldorf-2027.jpg')||'/media/dealer/boot-duesseldorf-2027.jpg';
 return jsx.jsxs('aside',{className:'sd-home-event','aria-label':c[1],children:[
  jsx.jsx('style',{children:'.sd-home-event{display:grid;grid-template-columns:minmax(0,1fr) 150px;gap:28px;align-items:center;margin:0 0 64px;padding:24px 28px;border:1px solid #3c4630;border-radius:22px;background:linear-gradient(115deg,#242b22,#1c2025);text-align:left;color:#f5f6f7}.sd-home-event p{margin:0}.sd-home-event h2{margin:8px 0 10px;font-size:25px;line-height:1.2}.sd-home-event .sd-event-kicker{font-size:11px;letter-spacing:.13em;font-weight:700;color:#bceb02}.sd-home-event .sd-event-desc{font-size:15px;line-height:1.6;color:#b4bac4}.sd-home-event .sd-event-meta{display:flex;flex-wrap:wrap;gap:10px 24px;margin-top:16px;font-size:14px;font-weight:700}.sd-home-event a{display:inline-block;margin-top:16px;color:#bceb02;font-size:14px;text-decoration:none}.sd-home-event a:hover{text-decoration:underline}.sd-home-event img{display:block;width:150px;height:auto;border-radius:12px}@media(max-width:600px){.sd-home-event{grid-template-columns:minmax(0,1fr) 88px;padding:20px;gap:16px;margin-bottom:44px}.sd-home-event h2{font-size:21px}.sd-home-event img{width:88px}.sd-home-event .sd-event-desc{font-size:14px}.sd-home-event .sd-event-meta{font-size:13px}}'}),
  jsx.jsxs('div',{children:[jsx.jsx('p',{className:'sd-event-kicker',children:c[0]}),jsx.jsx('h2',{children:c[1]}),jsx.jsx('p',{className:'sd-event-desc',children:c[2]}),jsx.jsxs('div',{className:'sd-event-meta',children:[jsx.jsx('time',{dateTime:'2027-01-23',children:'23.–31.01.2027'}),jsx.jsx('span',{children:c[3]})]}),jsx.jsx('a',{href:'https://www.boot.de/',target:'_blank',rel:'noopener noreferrer',children:c[4]+' ↗'})]}),
  jsx.jsx('img',{src:asset,alt:'boot Düsseldorf · 23–31 JAN 2027',width:898,height:1181})
 ]});
}
