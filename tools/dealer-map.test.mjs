import {test} from 'node:test';
import assert from 'node:assert/strict';
import {dealerPosition,attachDealerMapCamera} from '../src/dealer-map.js';
test('Dealer coordinates reject missing, nonfinite and out-of-range values',()=>{
 for(const value of [null,undefined,'',' ',NaN,Infinity,'54x'])assert.equal(dealerPosition({latitude:value,longitude:10}),null);
 assert.equal(dealerPosition({latitude:91,longitude:10}),null);
 assert.equal(dealerPosition({latitude:54,longitude:181}),null);
 assert.deepEqual(dealerPosition({latitude:'54.4903310',longitude:'9.8029340'}),[54.490331,9.802934]);
 assert.deepEqual(dealerPosition({latitude:0,longitude:0}),[0,0]);
});
test('Hidden mobile map waits for visibility and selects the same dealer repeatedly without flyTo',()=>{
 const container={clientWidth:0,clientHeight:0,isConnected:true},calls=[];let frame,resize,disconnected=false;
 const env={requestAnimationFrame:cb=>(frame=cb,1),cancelAnimationFrame:()=>frame=null,addEventListener:()=>{},removeEventListener:()=>{},ResizeObserver:class{constructor(cb){resize=cb;}observe(){}disconnect(){disconnected=true;}}};
 const map={getContainer:()=>container,stop:()=>calls.push('stop'),invalidateSize:()=>calls.push('size'),setView:(p,z,o)=>calls.push({p,z,o}),fitBounds:()=>assert.fail('selected dealer should center'),flyTo:()=>assert.fail('must not animate a zero-distance flight')};
 const dealer={latitude:54,longitude:10};
 const cleanup=attachDealerMapCamera(map,dealer,[dealer],x=>x,env);
 frame();assert.deepEqual(calls,[]);
 container.clientWidth=342;container.clientHeight=500;resize();frame();
 assert.deepEqual(calls,['stop','size',{p:[54,10],z:12,o:{animate:false}}]);
 resize();frame();assert.equal(calls.length,6);
 resize();cleanup();assert.equal(frame,null);assert.equal(disconnected,true);
});
test('Bounds exclude invalid dealers and skip an empty set',()=>{
 const calls=[];let frame;
 const env={requestAnimationFrame:cb=>(frame=cb,1),cancelAnimationFrame:()=>{},addEventListener:()=>{},removeEventListener:()=>{}};
 const map={getContainer:()=>({clientWidth:390,clientHeight:500,isConnected:true}),stop(){},invalidateSize(){},setView(){assert.fail()},fitBounds:p=>calls.push(p)};
 attachDealerMapCamera(map,null,[{latitude:'',longitude:10},{latitude:43,longitude:16}],x=>x,env);frame();assert.deepEqual(calls,[[[43,16]]]);
 attachDealerMapCamera(map,null,[{latitude:null,longitude:null}],x=>x,env);frame();assert.equal(calls.length,1);
});
