<?php
$title = 'Bookings'; require __DIR__ . '/../includes/header.php'; need_role(['admin']); require_once __DIR__ . '/../includes/booking.php';
if (is_post()) { [$ok, $m] = set_status((int)$_POST['id'], $_POST['status'] ?? ''); flash($m, $ok ? 'success' : 'danger'); redirect('admin/bookings.php?' . http_build_query(['status' => $_GET['status'] ?? ''])); }
$st = $_GET['status'] ?? ''; $w = in_array($st, ['pending', 'confirmed', 'cancelled', 'completed'], true) ? 'WHERE b.status=?' : ''; $p = $w ? [$st] : [];
$rows = q("SELECT b.*,u.name uname,u.phone FROM bookings b JOIN users u ON u.id=b.user_id $w ORDER BY b.id DESC LIMIT 200", $p)->fetchAll();
$next = ['pending' => ['confirmed', 'cancelled'], 'confirmed' => ['completed', 'cancelled']];
?>
<h2>Booking requests</h2><?= admin_nav() ?>
<div class="mb-3"><?php foreach (['' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $k => $l): ?><a class="btn btn-sm <?= $st === $k ? 'btn-dark' : 'btn-outline-dark' ?>" href="?status=<?= $k ?>"><?= $l ?></a> <?php endforeach; ?></div>
<?php if (!$rows): ?><div class="alert alert-info">No bookings.</div><?php else: ?><div class="table-responsive"><table class="table bg-white align-middle"><tr><th>ID</th><th>Customer</th><th>Service</th><th>Dates</th><th>Total</th><th>Status</th><th>Payment</th><th>Update</th></tr>
<?php foreach ($rows as $b): ?><tr><td><?= e($b['booking_ref']) ?></td><td><?= e($b['uname']) ?><div class="small text-muted"><?= e($b['phone']) ?></div></td><td><?= e(ucfirst($b['service_type'])) ?>: <?= e(service_name($b['service_type'], $b['service_id'])) ?> ×<?= $b['travelers'] ?></td><td class="small"><?= e($b['travel_date']) ?> → <?= e($b['end_date']) ?></td><td><?= money($b['total_amount']) ?></td><td><?= badge_status($b['status']) ?></td><td><?= badge_status($b['payment_status']) ?></td>
<td><?php foreach ($next[$b['status']] ?? [] as $s): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn btn-sm btn-outline-<?= $s === 'cancelled' ? 'danger' : 'primary' ?>" name="status" value="<?= $s ?>"><?= ucfirst($s) ?></button></form> <?php endforeach; ?></td></tr><?php endforeach; ?></table></div><?php endif;
require __DIR__ . '/../includes/footer.php'; ?>
