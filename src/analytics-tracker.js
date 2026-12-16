// First-party, opt-in measurement. No form values, full URLs, account IDs or third-party requests.
export function analyticsAllowed(storage,navigator){try{const c=JSON.parse(storage.getItem('cookieConsent')||'null');return c?.accepted===true&&c.type==='all'&&navigator.doNotTrack!=='1'&&navigator.globalPrivacyControl!==true;}catch{return false;}}
export function publicAnalyticsPath(path){return !/\/(admin|haendlerbereich|api)(\/|$)/.test(path);}
export function startAnalytics(win=window){
 if(!['smartdock.de','www.smartdock.de','test.smartdock.de'].includes(win.location.hostname))return;
 let queue=[],sending=false,csrf='',currentStep=null,lastPath='',enabled=false;
 const sessionKey='smartdock-analytics-visit';let visit=null,lastActivity=Date.now();
 function allowed(){return publicAnalyticsPath(win.location.pathname)&&analyticsAllowed(win.localStorage,win.navigator);}
 function identity(){let value;try{value=JSON.parse(win.sessionStorage.getItem(sessionKey)||'null');}catch{}
  if(!value||Date.now()-value.at>1800000){const bytes=new Uint8Array(16);win.crypto.getRandomValues(bytes);value={id:Array.from(bytes,x=>x.toString(16).padStart(2,'0')).join(''),at:Date.now()};}
  value.at=Date.now();try{win.sessionStorage.setItem(sessionKey,JSON.stringify(value));}catch{}return value.id;
 }
 function event(name,extra={}){if(!allowed())return;queue.push({event:name,page:win.location.pathname,visit:identity(),consent:true,source:(()=>{try{return new URL(win.document.referrer).origin;}catch{return '';}})(),...extra});void flush();}
 async function flush(){if(sending||!queue.length)return;sending=true;try{
  if(!csrf){const r=await win.fetch('/api/index.php?action=session',{credentials:'same-origin',cache:'no-store'});if(!r.ok)return;const s=await r.json();if(s.user){queue=[];return;}csrf=s.csrf;}
  while(queue.length&&allowed()){const data=queue.shift();await win.fetch('/api/index.php?action=analytics-event',{method:'POST',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(data)});}
 }catch{queue=[];}finally{sending=false;}}
 function step(){if(!currentStep)return;event('config_open');event(currentStep.step);if(currentStep.installation)event('installation');if(currentStep.dealer)event('dealer');}
 function pulse(){const ok=allowed();if(!ok){if(enabled){queue=[];try{win.sessionStorage.removeItem(sessionKey);}catch{}}enabled=false;lastPath='';return;}
  if(!enabled){enabled=true;event('page');lastPath=win.location.pathname;step();}
  else if(lastPath!==win.location.pathname){event('page');lastPath=win.location.pathname;}
 }
 win.addEventListener('sd-config-step',e=>{currentStep=e.detail;if(enabled&&allowed())step();});
 win.addEventListener('sd-config-submitted',()=>event('submitted'));
 for(const name of ['pointerdown','keydown','scroll'])win.addEventListener(name,()=>{lastActivity=Date.now();},{passive:true});
 const timer=win.setInterval(()=>{pulse();if(enabled&&win.document.visibilityState==='visible'&&Date.now()-lastActivity<60000)event('active',{seconds:15});},15000);
 const consentTimer=win.setInterval(pulse,1500);pulse();
 return()=>{win.clearInterval(timer);win.clearInterval(consentTimer);queue=[];};
}
if(typeof window!=='undefined')startAnalytics();
