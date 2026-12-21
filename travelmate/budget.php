<?php $title = 'Budget Calculator'; require __DIR__ . '/includes/header.php'; ?>
<h2><i class="fa-solid fa-calculator text-primary me-2"></i>Budget Calculator</h2>
<p class="text-muted">Totals update as you type. Open a plan from the Trip Planner or Marlin AI to pre-fill the categories.</p>
<div class="row g-4"><div class="col-lg-6"><div class="card card-body shadow-sm">
 <div class="row g-2 mb-3"><div class="col-6"><label class="form-label">Total budget (৳)</label><input type="number" id="budget" class="form-control" min="0" value="0"></div><div class="col-6"><label class="form-label">Travelers</label><input type="number" id="trav" class="form-control" min="1" value="1"></div></div>
 <?php foreach (['transport' => 'Transportation', 'accommodation' => 'Accommodation', 'food' => 'Food', 'attractions' => 'Attraction fees', 'guide' => 'Guide', 'other' => 'Other'] as $k => $l): ?>
 <div class="mb-2"><label class="form-label"><?= $l ?> (৳)</label><input type="number" min="0" step="50" class="form-control exp" id="<?= $k ?>" value="0"></div><?php endforeach; ?>
 <button class="btn btn-outline-secondary btn-sm mt-2" id="reset">Reset</button></div></div>
<div class="col-lg-6"><div class="card card-body shadow-sm"><div id="src" class="small text-muted mb-2"></div>
 <div class="row text-center mb-3"><div class="col-4"><div class="small text-muted">Total cost</div><div class="fs-4 fw-bold" id="t"></div></div><div class="col-4"><div class="small text-muted">Per person</div><div class="fs-4 fw-bold" id="pp"></div></div><div class="col-4"><div class="small text-muted">Remaining</div><div class="fs-4 fw-bold" id="rem"></div></div></div>
 <div id="warn"></div><div id="cats"></div></div></div></div>
<?php $extraJs = '<script>
const ks=["transport","accommodation","food","attractions","guide","other"],names={transport:"Transportation",accommodation:"Accommodation",food:"Food",attractions:"Attraction fees",guide:"Guide",other:"Other"},G=id=>document.getElementById(id);
function calc(){const v=k=>Math.max(0,+G(k).value||0);const tot=ks.reduce((s,k)=>s+v(k),0),n=Math.max(1,+G("trav").value||1),b=+G("budget").value||0;
 G("t").textContent=money(tot);G("pp").textContent=money(tot/n);const rem=b-tot;G("rem").textContent=b?money(rem):"–";G("rem").className="fs-4 fw-bold "+(b?(rem<0?"text-danger":"text-success"):"");
 G("warn").innerHTML=b&&rem<0?`<div class="alert alert-danger py-2">Over budget by ${money(-rem)}</div>`:"";
 G("cats").innerHTML=ks.map(k=>{const p=tot?Math.round(v(k)*100/tot):0;return `<div class="mb-2"><div class="d-flex justify-content-between small"><span>${names[k]}</span><span>${money(v(k))} · ${p}%</span></div><div class="bar"><span style="width:${p}%"></span></div></div>`}).join("")}
document.querySelectorAll("input").forEach(i=>i.addEventListener("input",calc));
G("reset").onclick=()=>{document.querySelectorAll(".exp").forEach(i=>i.value=0);G("budget").value=0;G("trav").value=1;localStorage.removeItem("tm_budget");G("src").textContent="";calc()};
try{const s=JSON.parse(localStorage.getItem("tm_budget")||"null");if(s){ks.forEach(k=>G(k).value=s.costs[k]||0);G("budget").value=s.budget||0;G("trav").value=s.travelers||1;G("src").textContent="Loaded from your trip plan: "+s.label+" (edit any value)."}}catch(e){}
calc();</script>'; require __DIR__ . '/includes/footer.php'; ?>
