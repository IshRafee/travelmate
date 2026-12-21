<?php
$title = 'Smart Trip Planner'; require __DIR__ . '/includes/header.php';
$dests = q('SELECT id,name FROM destinations ORDER BY name')->fetchAll();
$origins = q('SELECT DISTINCT from_place FROM transportation WHERE type IN ("bus","train","air") ORDER BY 1')->fetchAll(PDO::FETCH_COLUMN);
$sel = (int)($_GET['destination_id'] ?? 0); $today = date('Y-m-d');
?>
<h2><i class="fa-solid fa-route text-primary me-2"></i>Smart Trip Planner</h2>
<p class="text-muted">Recommendations are generated from the platform's database records (attractions, hotels, restaurants, transport, packages) and your preferences.</p>
<form id="pf" class="card card-body shadow-sm mb-4"><div class="row g-3">
 <div class="col-md-4"><label class="form-label">Destination</label><select name="destination_id" class="form-select" required><option value="">Choose…</option><?php foreach ($dests as $d): ?><option value="<?= $d['id'] ?>" <?= $sel === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-2"><label class="form-label">Departure</label><input type="date" name="start_date" class="form-control" min="<?= $today ?>" required></div>
 <div class="col-md-2"><label class="form-label">Return</label><input type="date" name="end_date" class="form-control" min="<?= $today ?>" required></div>
 <div class="col-md-2"><label class="form-label">Travelers</label><input type="number" name="travelers" class="form-control" value="2" min="1" max="50" required></div>
 <div class="col-md-2"><label class="form-label">Budget (৳)</label><input type="number" name="budget" class="form-control" min="0" step="500" placeholder="e.g. 25000" required></div>
 <div class="col-md-3"><label class="form-label">Travelling from</label><select name="origin" class="form-select"><?php foreach ($origins as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-3"><label class="form-label">Accommodation preference</label><select name="hotel_pref" class="form-select"><option value="budget">Budget</option><option value="mid" selected>Mid-range</option><option value="luxury">Luxury</option></select></div>
 <div class="col-md-6"><label class="form-label d-block">Travel preferences</label><?php foreach (INTERESTS as $i): ?><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="interests" value="<?= $i ?>" id="i<?= $i ?>"><label class="form-check-label" for="i<?= $i ?>"><?= ucfirst($i) ?></label></div><?php endforeach; ?>
  <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="guide" id="g"><label class="form-check-label" for="g">Include a guide</label></div></div>
 <div class="col-12"><button class="btn btn-primary" id="go"><i class="fa-solid fa-wand-magic-sparkles"></i> Generate trip plan</button> <span id="err" class="text-danger ms-2"></span></div></div></form>
<div id="out"></div>
<?php $extraJs = '<script>
const f=document.getElementById("pf");
f.addEventListener("submit",async e=>{e.preventDefault();const fd=new FormData(f),err=document.getElementById("err"),go=document.getElementById("go");err.textContent="";
 const params={destination_id:+fd.get("destination_id"),start_date:fd.get("start_date"),end_date:fd.get("end_date"),travelers:+fd.get("travelers"),budget:+fd.get("budget"),origin:fd.get("origin"),hotel_pref:fd.get("hotel_pref"),interests:fd.getAll("interests"),guide:!!fd.get("guide")};
 go.disabled=true;go.innerHTML="<span class=\"spinner-border spinner-border-sm\"></span> Planning…";
 const r=await api("plan.php",{action:"generate",params});go.disabled=false;go.innerHTML="<i class=\"fa-solid fa-wand-magic-sparkles\"></i> Generate trip plan";
 if(r.error){err.textContent=r.error;return}window.TMSOURCE="planner";window.TMTRIP=0;renderPlan(r,document.getElementById("out"));document.getElementById("out").scrollIntoView({behavior:"smooth"});});
f.start_date.addEventListener("change",()=>{f.end_date.min=f.start_date.value;if(f.end_date.value<f.start_date.value)f.end_date.value=f.start_date.value});
</script>'; require __DIR__ . '/includes/footer.php'; ?>
