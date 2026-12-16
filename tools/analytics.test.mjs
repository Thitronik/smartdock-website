import test from 'node:test';
import assert from 'node:assert/strict';
import {analyticsAllowed,publicAnalyticsPath} from '../src/analytics-tracker.js';
import {analyticsView,weeklyTotals,mountAnalytics} from '../src/analytics-admin.js';
test('Statistikerfassung verlangt ausdrückliche Zustimmung und respektiert DNT/GPC',()=>{
 const storage=value=>({getItem:()=>JSON.stringify(value)});
 assert.equal(analyticsAllowed(storage(null),{}),false);
 assert.equal(analyticsAllowed(storage({accepted:true,type:'necessary'}),{}),false);
 assert.equal(analyticsAllowed(storage({accepted:true,type:'all'}),{}),true);
 assert.equal(analyticsAllowed(storage({accepted:true,type:'all'}),{doNotTrack:'1'}),false);
 assert.equal(analyticsAllowed(storage({accepted:true,type:'all'}),{globalPrivacyControl:true}),false);
 assert.equal(publicAnalyticsPath('/en/haendlerbereich/downloads/'),false);
 assert.equal(publicAnalyticsPath('/admin/'),false);
 assert.equal(publicAnalyticsPath('/konfigurator/'),true);
});
test('Manuelle Aktualisierung fordert neue Serverdaten an und bestätigt das Ergebnis',async()=>{
 const handlers={},calls=[],status={textContent:''};
 const root={innerHTML:'',addEventListener:(name,fn)=>handlers[name]=fn,querySelector:()=>status};
 const data={currentWeek:'2026-12-14',report:{updated_at:'2026-12-16T12:00:00Z',weeks:{'2026-12-07':{visits:2}}},importStatus:{ok:true}};
 mountAnalytics(root,async(action,body)=>{calls.push([action,body]);return data;});
 await new Promise(resolve=>setImmediate(resolve));
 const button={disabled:false,isConnected:true,textContent:''};
 await handlers.click({target:{closest:()=>button}});
 assert.deepEqual(calls.at(-1),['analytics-refresh',{force:true}]);
 assert.match(status.textContent,/neu eingelesen/);assert.equal(button.disabled,false);
 assert.match(root.innerHTML,/Aktuelle Daten einholen/);
});
test('Serverstatistik steht nach den Ergebnissen; Konfigurator startet mit aktueller Woche',async()=>{
 const handlers={};const root={innerHTML:'',addEventListener:(name,fn)=>handlers[name]=fn};
 mountAnalytics(root,async()=>({currentWeek:'2026-12-14',report:{updated_at:'2026-12-16T12:00:00Z',weeks:{'2026-10-26':{},'2026-12-07':{}}}}));
 await new Promise(resolve=>setImmediate(resolve));
 assert.ok(root.innerHTML.indexOf('Serverstatistik:')>root.innerHTML.indexOf('Zugriffsquellen'));
 handlers.change({target:{value:'configurator',matches:s=>s==='[data-analytics-mode]'}});
 assert.match(root.innerHTML,/Kalenderwoche ab 14\.12\.2026/);
 assert.match(root.innerHTML,/seit dem 16\.12\.2026/);
});
test('Analytics unterscheidet fehlende Daten, Nullwerte und technische Quellen',()=>{
 const empty=analyticsView({currentWeek:'2026-12-14'},'2026-12-07');assert.match(empty,/Fehlende Daten sind keine Nullbesuche/);
 const d={currentWeek:'2026-12-14',report:{updated_at:'2026-12-14T14:00:00Z',weeks:{'2026-12-07':{visits:2,visitors:1,pages:3,seconds:120,sources:{'<img src=x>':2}}}}};
 const html=analyticsView(d,'2026-12-07');assert.match(html,/1,5/);assert.match(html,/60 s/);assert.match(html,/&lt;img/);assert.doesNotMatch(html,/<img/);
 assert.deepEqual(weeklyTotals([{visits:2,pages:3,seconds:120},{visits:1,pages:1,seconds:0}]),{visits:3,pages:4,seconds:120,configurator:0});
});
