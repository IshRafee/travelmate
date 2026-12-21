<?php
$title = 'Book'; require __DIR__ . '/includes/header.php'; need_login(); require_once __DIR__ . '/includes/booking.php';
$type = $_GET['type'] ?? $_POST['type'] ?? ''; $sid = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if (!in_array($type, ['hotel', 'transport', 'guide', 'package'], true)) { http_response_code(404); exit('Unknown service'); }
$map = ['hotel' => 'hotels', 'transport' => 'transport', 'guide' => 'guides', 'package' => 'packages'];
$svc = q(base_select($map[$type]) . ' WHERE t.id=?', [$sid])->fetch(); if (!$svc) { http_response_code(404); exit('Service not found'); }
$cfg = ents()[$map[$type]]; $rooms = $type === 'hotel' ? q('SELECT * FROM hotel_rooms WHERE hotel_id=?', [$sid])->fetchAll() : [];
$err = '';
if (is_post()) {
    [$ok, $r] = create_booking((int)me()['id'], $type, $sid, $_POST);
    if ($ok) { flash('Booking created and waiting for confirmation. You can now record your payment.', 'success'); redirect('bookings.php?id=' . $r); }
    $err = $r;
}
$today = date('Y-m-d');
?>
<div class="row justify-content-center"><div class="col-lg-7"><div class="card shadow-sm"><div class="card-body p-4">
<h3>Book: <?= e($svc[$cfg['title']]) ?></h3><div class="text-muted mb-3"><?= e($svc['subtitle']) ?></div>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<form method="post" id="bf"><?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= $sid ?>">
<?php if ($type === 'hotel'): ?>
 <div class="mb-3"><label class="form-label">Room type</label><select name="room_id" id="room" class="form-select" required><option value="">Choose…</option><?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>" data-price="<?= $r['price'] ?>" data-cap="<?= $r['capacity'] ?>"><?= e($r['type']) ?> (sleeps <?= $r['capacity'] ?>) · <?= money($r['price']) ?>/night</option><?php endforeach; ?></select></div>
 <div class="row"><div class="col-6 mb-3"><label class="form-label">Check-in</label><input type="date" name="travel_date" id="d1" class="form-control" min="<?= $today ?>" required></div><div class="col-6 mb-3"><label class="form-label">Check-out</label><input type="date" name="end_date" id="d2" class="form-control" min="<?= $today ?>" required></div></div>
 <div class="mb-3"><label class="form-label">Guests</label><input type="number" name="travelers" id="n" class="form-control" value="2" min="1" max="50" required></div>
<?php elseif ($type === 'guide'): ?>
 <div class="row"><div class="col-6 mb-3"><label class="form-label">From</label><input type="date" name="travel_date" id="d1" class="form-control" min="<?= $today ?>" required></div><div class="col-6 mb-3"><label class="form-label">To</label><input type="date" name="end_date" id="d2" class="form-control" min="<?= $today ?>" required></div></div>
 <div class="mb-3"><label class="form-label">Group size</label><input type="number" name="travelers" id="n" class="form-control" value="2" min="1" max="50" required></div>
<?php else: ?>
 <div class="mb-3"><label class="form-label"><?= $type === 'package' ? 'Start date' : 'Travel date' ?></label><input type="date" name="travel_date" id="d1" class="form-control" min="<?= $today ?>" required></div>
 <div class="mb-3"><label class="form-label">Travelers<?= $type === 'transport' && $svc['seats_available'] !== null ? ' (' . (int)$svc['seats_available'] . ' seats left)' : '' ?></label><input type="number" name="travelers" id="n" class="form-control" value="1" min="1" max="50" required></div>
<?php endif; ?>
<div class="alert alert-light border">Estimated total: <strong id="tot"><?= money($svc['price']) ?></strong><div class="small text-muted">The final amount is recalculated by the server from database prices. Cancellation: full refund 7+ days before travel, 50% for 3-6 days, none within 3 days (packages may state their own policy on the package page). Booking stays <em>pending</em> until confirmed.</div></div>
<button class="btn btn-warning w-100">Submit booking</button></form></div></div></div></div>
<?php $extraJs = '<script>const T=' . json_encode($type) . ',P=' . (float)$svc['price'] . ',G=document.getElementById.bind(document);
function days(a,b){return Math.round((new Date(b)-new Date(a))/864e5)}
function upd(){const n=+G("n").value||1;let t=P*n;
 if(T==="hotel"){const o=G("room").selectedOptions[0];const d=days(G("d1").value,G("d2").value);t=(o&&o.dataset.price&&d>0)?o.dataset.price*d*Math.ceil(n/o.dataset.cap):0}
 if(T==="guide"){const d=days(G("d1").value,G("d2").value)+1;t=d>0?P*d:0}
 G("tot").textContent=money(t)}
document.querySelectorAll("#bf input,#bf select").forEach(e=>e.addEventListener("input",upd));upd();</script>'; require __DIR__ . '/includes/footer.php'; ?>
