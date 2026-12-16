// A mobile map may be mounted inside display:none. Wait for a measurable
// container before Leaflet calculates its view; avoid flyTo's zero-distance math.
export function dealerPosition(dealer) {
  const number=value=>typeof value==='number'?value:typeof value==='string'&&value.trim()!==''?Number(value):NaN;
  const lat=number(dealer?.latitude),lng=number(dealer?.longitude);
  return Number.isFinite(lat)&&Math.abs(lat)<=90&&Number.isFinite(lng)&&Math.abs(lng)<=180?[lat,lng]:null;
}
export function attachDealerMapCamera(map,center,markers,bounds,env=globalThis) {
  const container=map.getContainer();let frame=null,disposed=false;
  const update=()=>{
    frame=null;if(disposed||!container.isConnected||container.clientWidth<=0||container.clientHeight<=0)return;
    map.stop();map.invalidateSize({animate:false,pan:false});
    const selected=dealerPosition(center);
    if(selected)map.setView(selected,12,{animate:false});
    else {
      const positions=markers.map(dealerPosition).filter(Boolean);
      if(positions.length)map.fitBounds(bounds(positions),{padding:[50,50],maxZoom:12,animate:false});
    }
  };
  const schedule=()=>{if(!disposed&&frame===null)frame=env.requestAnimationFrame(update);};
  const observer=env.ResizeObserver?new env.ResizeObserver(schedule):null;
  observer?.observe(container);env.addEventListener('resize',schedule);schedule();
  return ()=>{disposed=true;observer?.disconnect();env.removeEventListener('resize',schedule);if(frame!==null)env.cancelAnimationFrame(frame);};
}
