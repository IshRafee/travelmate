<?php
$title = 'Admin dashboard'; require __DIR__ . '/../includes/header.php'; need_role(['admin']);
$n = fn($sql) => (int)q($sql)->fetchColumn();
$st = ['Registered users' => $n('SELECT COUNT(*) FROM users'), 'Destinations' => $n('SELECT COUNT(*) FROM destinations'), 'Total bookings' => $n('SELECT COUNT(*) FROM bookings'), 'Pending bookings' => $n('SELECT COUNT(*) FROM bookings WHERE status="pending"'),
 'Revenue (verified payments)' => money(q('SELECT COALESCE(SUM(amount),0) FROM payments WHERE status="verified"')->fetchColumn()), 'Pending payments' => $n('SELECT COUNT(*) FROM payments WHERE status="pending"'), 'Reviews' => $n('SELECT COUNT(*) FROM reviews'), 'Saved trips' => $n('SELECT COUNT(*) FROM trips')];
$bs = q('SELECT status,COUNT(*) c FROM bookings GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$mon = q('SELECT DATE_FORMAT(created_at,"%Y-%m") m, SUM(amount) s FROM payments WHERE status="verified" GROUP BY m ORDER BY m DESC LIMIT 6')->fetchAll();
$top = q('SELECT service_type,service_id,COUNT(*) c,SUM(total_amount) s FROM bookings WHERE status<>"cancelled" GROUP BY service_type,service_id ORDER BY c DESC LIMIT 5')->fetchAll();
?>
<h2>Administrator panel</h2><?= admin_nav() ?>
<div class="row g-3 mb-4"><?php foreach ($st as $l => $v): ?><div class="col-6 col-md-3"><div class="stat"><div class="n"><?= $v ?></div><?= $l ?></div></div><?php endforeach; ?></div>
<div class="row g-4"><div class="col-md-4"><h5>Bookings by status</h5><?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $s): ?><div class="d-flex justify-content-between border-bottom py-1"><?= badge_status($s) ?><strong><?= $bs[$s] ?? 0 ?></strong></div><?php endforeach; ?></div>
<div class="col-md-4"><h5>Revenue by month</h5><?php if (!$mon): ?><p class="text-muted">No verified payments yet.</p><?php endif; foreach ($mon as $m): ?><div class="d-flex justify-content-between border-bottom py-1"><span><?= e($m['m']) ?></span><strong><?= money($m['s']) ?></strong></div><?php endforeach; ?></div>
<div class="col-md-4"><h5>Most booked services</h5><?php if (!$top): ?><p class="text-muted">No bookings yet.</p><?php endif; foreach ($top as $t): ?><div class="d-flex justify-content-between border-bottom py-1"><span><?= e(service_name($t['service_type'], $t['service_id'])) ?></span><strong><?= $t['c'] ?></strong></div><?php endforeach; ?></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
