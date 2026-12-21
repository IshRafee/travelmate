<?php
$title = 'My bookings'; require __DIR__ . '/includes/header.php'; need_login(); require_once __DIR__ . '/includes/booking.php';
$u = me(); $id = (int)($_GET['id'] ?? 0);
if (is_post() && isset($_POST['cancel'])) { [$ok, $m] = cancel_booking((int)$_POST['cancel'], (int)$u['id']); flash($m, $ok ? 'success' : 'danger'); redirect('bookings.php?id=' . (int)$_POST['cancel']); }
if ($id):
 $b = q('SELECT * FROM bookings WHERE id=? AND user_id=?', [$id, $u['id']])->fetch(); if (!$b) { echo '<div class="alert alert-danger">Booking not found.</div>'; require __DIR__ . '/includes/footer.php'; exit; }
 $pays = q('SELECT * FROM payments WHERE booking_id=? ORDER BY id DESC', [$id])->fetchAll();
 $pct = refund_pct($b['travel_date']); $rt = ['hotel' => 'hotel', 'guide' => 'guide', 'package' => 'package'][$b['service_type']] ?? null;
 $reviewed = $rt ? q('SELECT 1 FROM reviews WHERE user_id=? AND target_type=? AND target_id=?', [$u['id'], $rt, $b['service_id']])->fetch() : true;
?>
<a href="<?= url('bookings.php') ?>">&larr; All bookings</a>
<div class="card shadow-sm mt-2"><div class="card-body"><div class="d-flex justify-content-between flex-wrap"><div><h3><?= e(service_name($b['service_type'], $b['service_id'])) ?></h3><div class="text-muted">Booking ID <strong><?= e($b['booking_ref']) ?></strong> · booked <?= e(substr($b['booking_date'], 0, 10)) ?></div></div><div><?= badge_status($b['status']) ?> <?= badge_status($b['payment_status']) ?></div></div>
<dl class="row mt-3"><dt class="col-sm-3">Travel dates</dt><dd class="col-sm-9"><?= e($b['travel_date']) ?><?= $b['end_date'] !== $b['travel_date'] ? ' → ' . e($b['end_date']) : '' ?></dd><dt class="col-sm-3">Travelers</dt><dd class="col-sm-9"><?= $b['travelers'] ?></dd><dt class="col-sm-3">Total</dt><dd class="col-sm-9 fw-bold"><?= money($b['total_amount']) ?></dd></dl>
<div class="d-flex gap-2 flex-wrap">
<?php if (in_array($b['status'], ['pending', 'confirmed'])): ?><a class="btn btn-primary" href="<?= url('payment.php?booking_id=' . $id) ?>"><i class="fa-solid fa-credit-card"></i> Pay / record payment</a>
 <form method="post" onsubmit="return confirm('Cancel this booking? Refund if eligible today: <?= $pct ?>%')"><?= csrf_field() ?><button class="btn btn-outline-danger" name="cancel" value="<?= $id ?>">Cancel booking (refund today: <?= $pct ?>%)</button></form><?php endif; ?>
<?php if ($b['status'] === 'completed' && !$reviewed): ?><a class="btn btn-warning" href="<?= url("view.php?type={$rt}s&id={$b['service_id']}#revForm") ?>">Write a review</a><?php endif; ?></div></div></div>
<h5 class="mt-4">Payments</h5><?php if (!$pays): ?><p class="text-muted">No payments recorded yet.</p><?php else: ?><table class="table table-sm"><tr><th>Reference</th><th>Method</th><th>Amount</th><th>Status</th><th>Refund</th></tr><?php foreach ($pays as $p): ?><tr><td><?= e($p['reference']) ?></td><td><?= e(str_replace('_', ' ', $p['method'])) ?></td><td><?= money($p['amount']) ?></td><td><?= badge_status($p['status']) ?></td><td><?= badge_status($p['refund_status']) ?> <?= $p['refund_amount'] > 0 ? money($p['refund_amount']) : '' ?></td></tr><?php endforeach; ?></table><?php endif; ?>
<?php else: $rows = q('SELECT * FROM bookings WHERE user_id=? ORDER BY id DESC', [$u['id']])->fetchAll(); ?>
<h2 class="mb-3">My bookings</h2><?php if (!$rows): ?><div class="alert alert-info">You have no bookings yet.</div><?php else: ?>
<div class="table-responsive"><table class="table table-hover bg-white"><tr><th>ID</th><th>Service</th><th>Travel date</th><th>Total</th><th>Status</th><th>Payment</th></tr>
<?php foreach ($rows as $b): ?><tr onclick="location='<?= url('bookings.php?id=' . $b['id']) ?>'" style="cursor:pointer"><td><?= e($b['booking_ref']) ?></td><td><?= e(ucfirst($b['service_type'])) ?>: <?= e(service_name($b['service_type'], $b['service_id'])) ?></td><td><?= e($b['travel_date']) ?></td><td><?= money($b['total_amount']) ?></td><td><?= badge_status($b['status']) ?></td><td><?= badge_status($b['payment_status']) ?></td></tr><?php endforeach; ?></table></div><?php endif; endif;
require __DIR__ . '/includes/footer.php'; ?>
