<?php
$title = 'Guide dashboard'; require __DIR__ . '/../includes/header.php'; need_role(['guide']); require_once __DIR__ . '/../includes/booking.php';
$u = me(); $g = q('SELECT * FROM tour_guides WHERE user_id=?', [$u['id']])->fetch();
if (!$g) { echo '<div class="alert alert-warning">No guide profile is linked to your account. Ask an admin.</div>'; require __DIR__ . '/../includes/footer.php'; exit; }
if (is_post()) {
  if (isset($_POST['profile'])) {
    $ch = (float)($_POST['daily_charge'] ?? 0); $ex = (int)($_POST['experience_years'] ?? 0);
    if ($ch < 0 || $ex < 0) flash('Values cannot be negative.', 'danger');
    else { q('UPDATE tour_guides SET languages=?,experience_years=?,daily_charge=?,bio=?,phone=?,available=? WHERE id=?', [trim($_POST['languages']), $ex, $ch, trim($_POST['bio']), trim($_POST['phone']), isset($_POST['available']) ? 1 : 0, $g['id']]); flash('Profile saved.', 'success'); }
  } elseif (isset($_POST['block'])) {
    $a = $_POST['date_from'] ?? ''; $b = $_POST['date_to'] ?? '';
    if (!valid_date($a) || !valid_date($b) || $b < $a) flash('Choose a valid date range.', 'danger'); else { q('INSERT INTO guide_availability(guide_id,date_from,date_to,status) VALUES(?,?,?,?)', [$g['id'], $a, $b, $_POST['status'] === 'available' ? 'available' : 'unavailable']); flash('Availability saved.', 'success'); }
  } elseif (isset($_POST['rm'])) q('DELETE FROM guide_availability WHERE id=? AND guide_id=?', [(int)$_POST['rm'], $g['id']]);
  elseif (isset($_POST['req'])) { $b = q('SELECT id FROM bookings WHERE id=? AND service_type="guide" AND service_id=?', [(int)$_POST['req'], $g['id']])->fetch();
    if ($b) { [$ok, $m] = set_status((int)$b['id'], $_POST['status'] === 'confirmed' ? 'confirmed' : 'cancelled'); flash($m, $ok ? 'success' : 'danger'); } }
  redirect('guide/dashboard.php');
}
$reqs = q('SELECT b.*,u.name uname,u.phone FROM bookings b JOIN users u ON u.id=b.user_id WHERE b.service_type="guide" AND b.service_id=? ORDER BY b.id DESC', [$g['id']])->fetchAll();
$av = q('SELECT * FROM guide_availability WHERE guide_id=? ORDER BY date_from DESC', [$g['id']])->fetchAll();
?>
<h2>Guide dashboard</h2><div class="row g-4"><div class="col-lg-6"><div class="card card-body shadow-sm"><h5>My profile</h5><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="profile" value="1">
<div class="mb-2"><label class="form-label small">Languages</label><input name="languages" class="form-control" value="<?= e($g['languages']) ?>" placeholder="Bangla, English"></div>
<div class="row"><div class="col-6 mb-2"><label class="form-label small">Experience (years)</label><input type="number" min="0" name="experience_years" class="form-control" value="<?= (int)$g['experience_years'] ?>"></div><div class="col-6 mb-2"><label class="form-label small">Daily charge (৳)</label><input type="number" min="0" name="daily_charge" class="form-control" value="<?= e($g['daily_charge']) ?>"></div></div>
<div class="mb-2"><label class="form-label small">Phone</label><input name="phone" class="form-control" value="<?= e($g['phone']) ?>"></div><div class="mb-2"><label class="form-label small">Bio</label><textarea name="bio" class="form-control" rows="3"><?= e($g['bio']) ?></textarea></div>
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="available" id="av" <?= $g['available'] ? 'checked' : '' ?>><label class="form-check-label" for="av">Accepting requests</label></div><button class="btn btn-primary">Save profile</button></form></div>
<div class="card card-body shadow-sm mt-3"><h5>Availability</h5><form method="post" class="row g-2 mb-2"><?= csrf_field() ?><input type="hidden" name="block" value="1"><div class="col-4"><input type="date" name="date_from" class="form-control form-control-sm" required></div><div class="col-4"><input type="date" name="date_to" class="form-control form-control-sm" required></div><div class="col-2"><select name="status" class="form-select form-select-sm"><option value="unavailable">Busy</option><option value="available">Free</option></select></div><div class="col-2 d-grid"><button class="btn btn-sm btn-outline-primary">Add</button></div></form>
<?php foreach ($av as $a): ?><form method="post" class="d-flex justify-content-between border-bottom py-1 small"><?= csrf_field() ?><span><?= e($a['date_from']) ?> → <?= e($a['date_to']) ?> (<?= e($a['status']) ?>)</span><button class="btn btn-sm text-danger p-0" name="rm" value="<?= $a['id'] ?>">Remove</button></form><?php endforeach; ?></div></div>
<div class="col-lg-6"><h5>Service requests</h5><?php if (!$reqs): ?><div class="alert alert-light">No requests yet.</div><?php endif; foreach ($reqs as $r): ?><div class="card mb-2"><div class="card-body py-2"><div class="d-flex justify-content-between"><div><strong><?= e($r['uname']) ?></strong> <span class="small text-muted"><?= e($r['phone']) ?></span><div class="small"><?= e($r['travel_date']) ?> → <?= e($r['end_date']) ?> · <?= $r['travelers'] ?> people · <?= money($r['total_amount']) ?></div></div><?= badge_status($r['status']) ?></div>
<?php if ($r['status'] === 'pending'): ?><form method="post" class="mt-1"><?= csrf_field() ?><input type="hidden" name="req" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-success" name="status" value="confirmed">Accept</button> <button class="btn btn-sm btn-outline-danger" name="status" value="cancelled">Decline</button></form><?php endif; ?></div></div><?php endforeach; ?></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
