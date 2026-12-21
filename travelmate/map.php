<?php $title = 'Interactive map'; $needMap = true; require __DIR__ . '/includes/header.php'; ?>
<h2><i class="fa-solid fa-map-location-dot text-primary me-2"></i>Interactive map</h2>
<div class="row g-2 mb-2" id="layers"></div>
<div class="d-flex flex-wrap gap-2 align-items-center mb-2"><span class="small">Nearby radius:</span><input type="range" id="rad" min="1" max="100" value="10"><span id="radv" class="small">10 km</span>
 <button class="btn btn-sm btn-outline-secondary" id="clear">Clear nearby/route</button><span id="info" class="small text-muted ms-2">Click a marker, then use “Nearby”, “Route from here” or “Route to here”.</span></div>
<div id="map" class="shadow-sm"></div>
<p class="small text-muted mt-2">Map tiles © OpenStreetMap contributors. Routes use the public OSRM demo server (external service, may be unavailable or rate-limited).</p>
<?php $extraJs = '<script>
const COL={destinations:"#d62828",hotels:"#078ba6",restaurants:"#f77f00",attractions:"#2a9d8f",transport:"#6a4c93",emergency:"#000"},LAB={destinations:"Destinations",hotels:"Hotels",restaurants:"Restaurants",attractions:"Attractions",transport:"Transport (departure points)",emergency:"Emergency facilities"};
const map=L.map("map").setView([23.7,90.4],7);L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png",{attribution:"© OpenStreetMap contributors"}).addTo(map);
const groups={},all=[];let from=null,to=null,routeLine=null,ring=null;
const hav=(a,b,c,d)=>{const r=x=>x*Math.PI/180,A=Math.sin(r(c-a)/2)**2+Math.cos(r(a))*Math.cos(r(c))*Math.sin(r(d-b)/2)**2;return 12742*Math.asin(Math.sqrt(A))};
function popup(p){const link=p.type==="emergency"?"":`<a href="${TM.base}/view.php?type=${p.type}&id=${p.id}">Details</a> · `;
 return `<strong>${esc(p.name)}</strong><br><small>${esc(p.sub||"")}</small>${p.price!=null?"<br>"+money(p.price):""}<br>${link}<a href="#" data-a="near">Nearby</a> · <a href="#" data-a="from">Route from here</a> · <a href="#" data-a="to">Route to here</a>`}
async function drawRoute(){if(!from||!to)return;if(routeLine)map.removeLayer(routeLine);
 try{const r=await fetch(`https://router.project-osrm.org/route/v1/driving/${from.lng},${from.lat};${to.lng},${to.lat}?overview=full&geometries=geojson`);const j=await r.json();
 if(!j.routes||!j.routes.length)throw 0;const rt=j.routes[0];routeLine=L.geoJSON(rt.geometry,{style:{color:"#078ba6",weight:5}}).addTo(map);map.fitBounds(routeLine.getBounds());
 document.getElementById("info").textContent=`${from.name} → ${to.name}: ${(rt.distance/1000).toFixed(1)} km, about ${Math.round(rt.duration/60)} min by road`}
 catch(e){document.getElementById("info").textContent="Routing data is not available for these two points right now."}}
fetch(TM.base+"/api/places.php").then(r=>r.json()).then(list=>{
 list.forEach(p=>{const g=groups[p.type]??=L.layerGroup().addTo(map);
  const m=L.circleMarker([p.lat,p.lng],{radius:p.type==="destinations"?9:6,color:COL[p.type],fillColor:COL[p.type],fillOpacity:.75}).bindPopup(popup(p));
  m.on("popupopen",ev=>{ev.popup.getElement().querySelectorAll("[data-a]").forEach(a=>a.onclick=e=>{e.preventDefault();const k=a.dataset.a;
   if(k==="near"){if(ring)map.removeLayer(ring);const R=+document.getElementById("rad").value;ring=L.circle([p.lat,p.lng],{radius:R*1000,color:"#078ba6",fillOpacity:.05}).addTo(map);map.fitBounds(ring.getBounds());
    const n=all.filter(q=>q!==p&&hav(p.lat,p.lng,q.lat,q.lng)<=R).sort((a,b)=>hav(p.lat,p.lng,a.lat,a.lng)-hav(p.lat,p.lng,b.lat,b.lng));
    document.getElementById("info").innerHTML=`<strong>${n.length}</strong> place(s) within ${R} km of ${esc(p.name)}: `+n.slice(0,8).map(q=>esc(q.name)+" ("+hav(p.lat,p.lng,q.lat,q.lng).toFixed(1)+" km)").join(", ")}
   if(k==="from"){from=p;document.getElementById("info").textContent="Route start: "+p.name+". Now choose “Route to here” on another place.";drawRoute()}
   if(k==="to"){to=p;document.getElementById("info").textContent="Route end: "+p.name;drawRoute()}})});
  m.addTo(g);p.marker=m;all.push(p)});
 document.getElementById("layers").innerHTML=Object.keys(groups).map(k=>`<div class="col-auto"><label class="form-check"><input class="form-check-input" type="checkbox" checked data-l="${k}"> <span style="color:${COL[k]}">●</span> ${LAB[k]||k}</label></div>`).join("");
 document.querySelectorAll("[data-l]").forEach(c=>c.onchange=()=>c.checked?groups[c.dataset.l].addTo(map):map.removeLayer(groups[c.dataset.l]));
 const f=new URLSearchParams(location.search).get("focus");if(f){const[t,i]=f.split(":");const p=all.find(x=>x.type===t&&x.id==i);if(p){map.setView([p.lat,p.lng],13);p.marker.openPopup()}}});
document.getElementById("rad").oninput=e=>document.getElementById("radv").textContent=e.target.value+" km";
document.getElementById("clear").onclick=()=>{[ring,routeLine].forEach(x=>x&&map.removeLayer(x));ring=routeLine=from=to=null;document.getElementById("info").textContent=""};
</script>'; require __DIR__ . '/includes/footer.php'; ?>
