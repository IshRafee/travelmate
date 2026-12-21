<?php
$title = 'Marlin AI'; require __DIR__ . '/includes/header.php';
$dests = q('SELECT id,name FROM destinations ORDER BY name')->fetchAll(); $trip = null;
if (!empty($_GET['trip']) && me()) $trip = q('SELECT * FROM trips WHERE id=? AND user_id=?', [(int)$_GET['trip'], me()['id']])->fetch() ?: null;
$sel = (int)($_GET['destination_id'] ?? 0);
?>
<div class="p-4 mb-4 rounded text-white" style="background:linear-gradient(120deg,var(--tm-dark),#35bdb8)"><h2 class="mb-1"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Marlin AI</h2><div>Your personal AI travel companion: describe your trip and get an editable, database-backed itinerary.</div></div>
<div class="row g-4"><div class="col-lg-5">
 <div class="chat-box mb-2" id="chat"></div>
 <div class="d-flex flex-wrap gap-1 mb-2" id="chips"></div>
 <form id="cf" class="input-group mb-3"><input id="msg" class="form-control" placeholder="e.g. 4 days in Sylhet for 3 people, budget 25000 tk" autocomplete="off" maxlength="400" required><button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i></button></form>
 <div class="card"><div class="card-body"><h6>Travel preferences</h6><form id="pf" class="row g-2">
  <div class="col-12"><select name="destination_id" class="form-select form-select-sm" required><option value="">Destination…</option><?php foreach ($dests as $d): ?><option value="<?= $d['id'] ?>" <?= $sel === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-4"><input type="number" name="days" class="form-control form-control-sm" value="3" min="1" max="14" title="Days"></div>
  <div class="col-4"><input type="number" name="travelers" class="form-control form-control-sm" value="2" min="1" max="50" title="Travelers"></div>
  <div class="col-4"><input type="number" name="budget" class="form-control form-control-sm" placeholder="Budget ৳" min="0" step="500"></div>
  <div class="col-12"><?php foreach (INTERESTS as $i): ?><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="interests" value="<?= $i ?>" id="a<?= $i ?>"><label class="form-check-label small" for="a<?= $i ?>"><?= ucfirst($i) ?></label></div><?php endforeach; ?></div>
  <div class="col-8"><select name="hotel_pref" class="form-select form-select-sm"><option value="budget">Budget hotel</option><option value="mid" selected>Mid-range hotel</option><option value="luxury">Luxury hotel</option></select></div>
  <div class="col-4 d-grid"><button class="btn btn-sm btn-outline-primary">Generate</button></div></form></div></div>
</div>
<div class="col-lg-7"><div id="out"><div class="card card-body text-center text-muted py-5"><i class="fa-solid fa-map-location-dot fs-1 mb-2"></i>Your itinerary, budget breakdown and recommended packages appear here.</div></div></div></div>
<?php
$init = $trip ? json_encode(['plan' => json_decode($trip['plan_json'], true), 'id' => (int)$trip['id']]) : 'null';
$extraJs = '<script>
let params={},plan=null;window.TMSOURCE="ai";const chat=document.getElementById("chat"),out=document.getElementById("out"),chips=document.getElementById("chips");
const init=' . $init . ';
function say(t,who){const d=document.createElement("div");d.className="msg "+who;d.innerHTML=esc(t).replace(/\*\*(.+?)\*\*/g,"<strong>$1</strong>");chat.appendChild(d);chat.scrollTop=chat.scrollHeight;return d}
function setChips(a){chips.innerHTML="";(a||[]).forEach(t=>{const b=document.createElement("button");b.type="button";b.className="btn btn-sm btn-outline-secondary chip";b.textContent=t;b.onclick=()=>send(t);chips.appendChild(b)})}
async function send(t){say(t,"me");const w=say("Thinking…","bot");const r=await api("ai.php",{message:t,params,plan});
 if(r.error){w.textContent=r.error;return}w.innerHTML=esc(r.reply).replace(/\*\*(.+?)\*\*/g,"<strong>$1</strong>");params=r.params||params;setChips(r.chips);
 if(r.plan){plan=r.plan;renderPlan(plan,out)}chat.scrollTop=chat.scrollHeight}
document.getElementById("cf").addEventListener("submit",e=>{e.preventDefault();const i=document.getElementById("msg");const t=i.value.trim();if(t){i.value="";send(t)}});
document.getElementById("pf").addEventListener("submit",async e=>{e.preventDefault();const fd=new FormData(e.target);
 const p={destination_id:+fd.get("destination_id"),days:+fd.get("days"),travelers:+fd.get("travelers"),budget:+fd.get("budget")||0,hotel_pref:fd.get("hotel_pref"),interests:fd.getAll("interests"),origin:params.origin||"Dhaka"};
 say("Plan with my preferences: "+p.days+" days, "+p.travelers+" traveler(s)"+(p.budget?", budget "+money(p.budget):""),"me");const r=await api("plan.php",{action:"generate",params:p});
 if(r.error){say(r.error,"bot");return}params=r.params;plan=r;renderPlan(plan,out);say("Done. Edit any day, ask me to change something, or save the trip.","bot");setChips(["Make it cheaper","Add a guide","Regenerate day 2","Show packages"])});
say("Hi! I am Marlin AI. Tell me your destination, days, group size, budget and interests, and I will build a plan from the platform\'s hotels, attractions, restaurants, transport and packages. I mark anything that is only an estimate.","bot");
setChips(["Plan 3 days in Cox\'s Bazar for 2 people, budget 20000 tk","4 days in Sylhet for 3 people, nature and tea, budget 25000 tk","Weekend in Bandarban for 4 friends, adventure"]);
if(init){window.TMTRIP=init.id;plan=init.plan;params=plan.params;renderPlan(plan,out);say("Loaded your saved trip \\""+esc(plan.params.destination)+"\\". You can modify it here and save again.","bot")}
</script>'; require __DIR__ . '/includes/footer.php'; ?>
