<?php
$title = 'Payments'; require __DIR__ . '/../includes/header.php'; need_role(['admin']); require_once __DIR__ . '/../includes/payment.php';
if (is_post()) { $id = (int)$_POST['id']; $a = $_POST['do'] ?? '';
  [$ok, $m] = $a === 'refund' ? process_refund($id) : review_payment($id, $a === 'verify', (int)me()['id']); flash($m, $ok ? 'success' : 'danger'); redirect('admin/payments.php'); }
$rows = q('SELECT p.*,b.booking_ref,b.total_amount,u.name FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN users u ON u.id=p.user_id ORDER BY p.status="pending" DESC, p.id DESC LIMIT 200')->fetchAll();
?>
<h2>Payments</h2><?= admin_nav() ?><div class="alert alert-light border small">Manual verification: confirm the cash/transfer was actually received before pressing Verify. Refunds are tracked here; the money itself is returned outside the system.</div>
<?php if (!$rows): ?><div class="alert alert-info">No payments recorded.</div><?php else: ?><div class="table-responsive"><table class="table bg-white align-middle"><tr><th>Reference</th><th>Booking</th><th>Customer</th><th>Method / note</th><th>Amount</th><th>Status</th><th>Refund</th><th></th></tr>
<?php foreach ($rows as $p): ?><tr><td><?= e($p['reference']) ?></td><td><?= e($p['booking_ref']) ?></td><td><?= e($p['name']) ?></td><td class="small"><?= e(str_replace('_', ' ', $p['method'])) ?><br><?= e($p['note']) ?></td><td><?= money($p['amount']) ?></td><td><?= badge_status($p['status']) ?></td><td><?= badge_status($p['refund_status']) ?> <?= $p['refund_amount'] > 0 ? money($p['refund_amount']) : '' ?></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><?php if ($p['status'] === 'pending'): ?><button class="btn btn-sm btn-success" name="do" value="verify">Verify</button> <button class="btn btn-sm btn-outline-danger" name="do" value="reject">Reject</button><?php endif; ?><?php if ($p['refund_status'] === 'requested'): ?><button class="btn btn-sm btn-dark" name="do" value="refund">Mark refund processed</button><?php endif; ?></form></td></tr><?php endforeach; ?></table></div><?php endif;
require __DIR__ . '/../includes/footer.php'; ?>
