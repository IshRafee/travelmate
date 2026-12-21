<?php
require __DIR__ . '/includes/bootstrap.php'; require __DIR__ . '/includes/ui.php';
$type = $_GET['type'] ?? ''; $cfg = ents()[$type] ?? null; $id = (int)($_GET['id'] ?? 0);
$row = $cfg ? q(base_select($type) . ' WHERE t.id=?', [$id])->fetch() : null;
if (!$row) { http_response_code(404); exit('Not found'); }
$title = $row[$cfg['title']]; $u = me(); $needMap = false;
$lat = $cfg['geo'][0] ?? null ? $row[$cfg['geo'][0]] : null; $lng = $cfg['geo'][1] ?? null ? $row[$cfg['geo'][1]] : null;
$needMap = $lat && $lng;
require __DIR__ . '/includes/header.php';
$im = entity_image($type, $row); $rt = $cfg['rtype'] ?? null;
$reviews = $rt ? q('SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.target_type=? AND r.target_id=? AND r.status="visible" ORDER BY r.created_at DESC', [$rt, $id])->fetchAll() : [];
$saved = $u && $rt ? q('SELECT 1 FROM wishlists WHERE user_id=? AND target_type=? AND target_id=?', [$u['id'], $rt, $id])->fetch() : false;
$destNames = q('SELECT id,name FROM destinations')->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<div class="row g-4"><div class="col-lg-8">
 <?php if ($im): ?><img src="<?= e($im) ?>" class="img-fluid rounded mb-3" alt=""><?php else: ?><div class="ph rounded mb-3" style="height:220px"><i class="fa-solid <?= $cfg['icon'] ?>"></i></div><?php endif; ?>
 <h1 class="h2"><?= e($row[$cfg['title']]) ?></h1>
 <div class="text-muted mb-2"><?= e($row['subtitle']) ?></div>
 <div class="mb-3"><?= stars($row['avg_rating'] !== null ? (float)$row['avg_rating'] : null) ?> <span class="text-muted small">(<?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?>)</span></div>
 <p><?= nl2br(e($row[$cfg['desc']] ?? '')) ?></p>
 <dl class="row">
 <?php foreach ($cfg['fields'] as $f) { [$n, $l, $t] = $f; if (in_array($n, [$cfg['title'], $cfg['desc'], 'latitude', 'longitude', 'from_lat', 'from_lng'], true) || $t === 'textarea' || $row[$n] === null || $row[$n] === '') continue;
   $v = $t === 'dest' ? ($destNames[$row[$n]] ?? '') : (preg_match('/price|cost|charge|fee/', $n) && is_numeric($row[$n]) ? money($row[$n]) : $row[$n]);
   if ($t === 'guide') continue; echo '<dt class="col-sm-4">' . e($l) . '</dt><dd class="col-sm-8">' . e(ucfirst((string)$v)) . '</dd>'; } ?>
 </dl>
 <?php foreach ($cfg['fields'] as $f) if ($f[2] === 'textarea' && $f[0] !== $cfg['desc'] && !empty($row[$f[0]])): ?><h6><?= e($f[1]) ?></h6><p><?= nl2br(e($row[$f[0]])) ?></p><?php endif; ?>

 <?php if ($type === 'hotels'): $rooms = q('SELECT * FROM hotel_rooms WHERE hotel_id=?', [$id])->fetchAll(); ?>
  <h5>Room types</h5><table class="table table-sm"><tr><th>Type</th><th>Guests</th><th>Price / night</th></tr><?php foreach ($rooms as $r): ?><tr><td><?= e($r['type']) ?></td><td><?= $r['capacity'] ?></td><td><?= money($r['price']) ?></td></tr><?php endforeach; ?></table>
 <?php elseif ($type === 'restaurants'): $menu = q('SELECT * FROM restaurant_menus WHERE restaurant_id=?', [$id])->fetchAll(); ?>
  <h5>Menu</h5><?php if (!$menu): ?><p class="text-muted">Menu not added yet.</p><?php else: ?><ul class="list-group mb-3"><?php foreach ($menu as $m): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($m['item']) ?><br><small class="text-muted"><?= e($m['description']) ?></small></span><strong><?= money($m['price']) ?></strong></li><?php endforeach; ?></ul><?php endif; ?>
 <?php elseif ($type === 'packages'): $dd = q('SELECT * FROM package_days WHERE package_id=? ORDER BY day_no', [$id])->fetchAll(); ?>
  <h5>Day-wise itinerary</h5><?php if (!$dd): ?><p class="text-muted">Itinerary not published yet.</p><?php endif; foreach ($dd as $d): ?><div class="card day-card mb-2"><div class="card-body py-2"><strong>Day <?= $d['day_no'] ?>: <?= e($d['title']) ?></strong><div class="small"><?= e($d['details']) ?></div></div></div><?php endforeach; ?>
 <?php elseif ($type === 'guides'): $av = q('SELECT * FROM guide_availability WHERE guide_id=? AND date_to>=CURDATE() ORDER BY date_from', [$id])->fetchAll(); if ($av): ?>
  <h5>Availability notes</h5><ul><?php foreach ($av as $a): ?><li><?= e($a['date_from']) ?> → <?= e($a['date_to']) ?>: <?= e($a['status']) ?></li><?php endforeach; ?></ul><?php endif; endif; ?>

 <?php foreach ($cfg['related'] ?? [] as $rtype => $fk): $rows = q(base_select($rtype) . " WHERE t.$fk=? ORDER BY avg_rating DESC LIMIT 3", [$id])->fetchAll(); if (!$rows) continue; ?>
  <div class="d-flex justify-content-between align-items-end mt-4 mb-2"><h5><?= e(ents()[$rtype]['label']) ?> here</h5><a href="<?= url("list.php?type=$rtype&$fk=$id") ?>">See all</a></div>
  <div class="row g-3"><?php foreach ($rows as $r) echo card($rtype, $r, 'col-md-6 col-xl-4'); ?></div>
 <?php endforeach; ?>

 <?php if ($rt): ?><h4 class="mt-5">Reviews</h4>
  <?php if ($u): ?><form id="revForm" class="card card-body mb-3"><div class="row g-2"><div class="col-md-3"><select name="rating" class="form-select" required><option value="">Rating</option><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select></div>
   <div class="col-md-9"><textarea name="comment" class="form-control" rows="2" minlength="5" maxlength="1000" placeholder="Share your experience…" required></textarea></div></div>
   <div class="d-flex justify-content-between mt-2"><small id="revMsg"></small><button class="btn btn-primary btn-sm">Submit review</button></div></form>
  <?php else: ?><div class="alert alert-light">Log in to write a review.</div><?php endif; ?>
  <?php if (!$reviews): ?><p class="text-muted">No reviews yet.</p><?php endif; foreach ($reviews as $r): ?><div class="border-bottom py-2"><strong><?= e($r['name']) ?></strong> <?= stars((float)$r['rating']) ?> <span class="small text-muted"><?= e(substr($r['created_at'], 0, 10)) ?></span><div><?= nl2br(e($r['comment'])) ?></div></div><?php endforeach; ?>
 <?php endif; ?>
</div>
<div class="col-lg-4"><div class="card shadow-sm mb-3"><div class="card-body">
  <div class="fs-4 fw-bold text-primary mb-2"><?= price_text($cfg, $row['price']) ?></div>
  <?php if (!empty($cfg['book'])): ?><a class="btn btn-warning w-100 mb-2" href="<?= url("book.php?type={$cfg['book']}&id=$id") ?>"><i class="fa-solid fa-ticket"></i> <?= $type === 'guides' ? 'Request this guide' : 'Book now' ?></a><?php endif; ?>
  <?php if ($rt && $u): ?><button class="btn btn-sm w-100 <?= $saved ? 'btn-danger' : 'btn-outline-danger' ?>" data-wish="<?= $rt ?>:<?= $id ?>"><i class="fa-solid fa-heart"></i> <span><?= $saved ? 'Saved' : 'Save' ?></span></button><?php endif; ?>
  <?php if ($type === 'destinations'): ?><a class="btn btn-outline-primary w-100 mt-2" href="<?= url("planner.php?destination_id=$id") ?>">Plan a trip here</a><a class="btn btn-outline-primary w-100 mt-2" href="<?= url('ai.php?destination_id=' . $id) ?>">Ask Marlin AI</a><a class="btn btn-outline-danger w-100 mt-2" href="<?= url("emergency.php?destination_id=$id") ?>">Emergency info</a><?php endif; ?>
 </div></div>
 <?php if ($needMap): ?><div id="mini-map" class="shadow-sm"></div><a class="small" href="<?= url("map.php?focus=$type:$id") ?>">Open on the full map</a><?php endif; ?>
</div></div>
<?php
$extraJs = '';
if ($needMap) $extraJs .= '<script>const m=L.map("mini-map").setView([' . (float)$lat . ',' . (float)$lng . '],12);L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png",{attribution:"© OpenStreetMap contributors"}).addTo(m);L.marker([' . (float)$lat . ',' . (float)$lng . ']).addTo(m).bindPopup(' . json_encode($row[$cfg['title']]) . ').openPopup();</script>';
if ($rt && $u) $extraJs .= '<script>document.getElementById("revForm").addEventListener("submit",async e=>{e.preventDefault();const f=new FormData(e.target),m=document.getElementById("revMsg");const r=await api("review.php",{type:' . json_encode($rt) . ',id:' . $id . ',rating:+f.get("rating"),comment:f.get("comment")});m.className=r.error?"text-danger":"text-success";m.textContent=r.error||r.message;if(!r.error)setTimeout(()=>location.reload(),900);});</script>';
require __DIR__ . '/includes/footer.php'; ?>
