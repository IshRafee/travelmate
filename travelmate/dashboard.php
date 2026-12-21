<?php
$title = 'My dashboard'; require __DIR__ . '/includes/header.php'; need_login(); require_once __DIR__ . '/includes/booking.php';
$u = me();
if (is_post() && isset($_POST['del_trip'])) { q('DELETE FROM trips WHERE id=? AND user_id=?', [(int)$_POST['del_trip'], $u['id']]); flash('Trip deleted.', 'success'); redirect('dashboard.php'); }
if (is_post() && isset($_POST['read'])) { q('UPDATE notifications SET is_read=1 WHERE user_id=?', [$u['id']]); redirect('dashboard.php'); }
$up = q('SELECT * FROM bookings WHERE user_id=? AND status IN ("pending","confirmed") ORDER BY travel_date LIMIT 5', [$u['id']])->fetchAll();
$trips = q('SELECT * FROM trips WHERE user_id=? ORDER BY updated_at DESC', [$u['id']])->fetchAll();
$wish = q('SELECT * FROM wishlists WHERE user_id=? ORDER BY id DESC LIMIT 12', [$u['id']])->fetchAll();
$notes = q('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 6', [$u['id']])->fetchAll();
$cnt = q('SELECT COUNT(*) c, COALESCE(SUM(total_amount),0) s FROM bookings WHERE user_id=? AND status<>"cancelled"', [$u['id']])->fetch();
$wmap = ['destination' => 'destinations', 'hotel' => 'hotels', 'restaurant' => 'restaurants', 'attraction' => 'attractions', 'guide' => 'guides', 'package' => 'packages'];
?>
<h2>Hello, <?= e(explode(' ', $u['name'])[0]) ?> 👋</h2>
<div class="row g-3 my-2"><div class="col-6 col-md-3"><div class="stat"><div class="n"><?= $cnt['c'] ?></div>Active bookings</div></div><div class="col-6 col-md-3"><div class="stat"><div class="n"><?= money($cnt['s']) ?></div>Booked value</div></div><div class="col-6 col-md-3"><div class="stat"><div class="n"><?= count($trips) ?></div>Saved trips</div></div><div class="col-6 col-md-3"><div class="stat"><div class="n"><?= count($wish) ?></div>Favourites</div></div></div>
<div class="row g-4 mt-1"><div class="col-lg-7">
 <h5>Upcoming bookings</h5>
 <?php if (!$up): ?><div class="alert alert-light">No upcoming bookings yet. <a href="<?= url('list.php?type=packages') ?>">Browse packages</a> or <a href="<?= url('ai.php') ?>">ask Marlin AI</a>.</div><?php endif; foreach ($up as $b): ?>
  <a class="card mb-2 text-decoration-none text-body shadow-sm" href="<?= url('bookings.php?id=' . $b['id']) ?>"><div class="card-body py-2 d-flex justify-content-between"><div><strong><?= e(service_name($b['service_type'], $b['service_id'])) ?></strong><div class="small text-muted"><?= e($b['booking_ref']) ?> · <?= e($b['travel_date']) ?></div></div><div class="text-end"><?= badge_status($b['status']) ?> <?= badge_status($b['payment_status']) ?><div class="small"><?= money($b['total_amount']) ?></div></div></div></a>
 <?php endforeach; ?>
 <h5 class="mt-4">Saved trips</h5>
 <?php if (!$trips): ?><div class="alert alert-light">Generate a plan with the <a href="<?= url('planner.php') ?>">Trip Planner</a> or <a href="<?= url('ai.php') ?>">Marlin AI</a> and save it here.</div><?php endif; foreach ($trips as $t): ?>
  <div class="card mb-2 shadow-sm"><div class="card-body py-2 d-flex justify-content-between align-items-center"><div><strong><?= e($t['title']) ?></strong> <span class="badge text-bg-light"><?= e($t['source']) ?></span> <?= badge_status($t['status'] === 'booked' ? 'confirmed' : 'pending') ?><div class="small text-muted"><?= $t['travelers'] ?> traveler(s) · <?= $t['budget'] > 0 ? 'budget ' . money($t['budget']) : 'no budget' ?></div></div>
  <div class="d-flex gap-1"><a class="btn btn-sm btn-primary" href="<?= url('ai.php?trip=' . $t['id']) ?>">Open / edit</a><form method="post" onsubmit="return confirm('Delete this trip?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" name="del_trip" value="<?= $t['id'] ?>"><i class="fa-solid fa-trash"></i></button></form></div></div></div>
 <?php endforeach; ?></div>
<div class="col-lg-5"><div class="d-flex justify-content-between"><h5>Notifications</h5><form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-link" name="read" value="1">Mark all read</button></form></div>
 <?php if (!$notes): ?><p class="text-muted">Nothing yet.</p><?php endif; foreach ($notes as $n): ?><div class="small border-bottom py-1 <?= $n['is_read'] ? 'text-muted' : 'fw-semibold' ?>"><?= e($n['message']) ?> <span class="text-muted"><?= e(substr($n['created_at'], 0, 10)) ?></span></div><?php endforeach; ?>
 <h5 class="mt-4">Favourites</h5><?php if (!$wish): ?><p class="text-muted">Tap “Save” on any destination, hotel, restaurant, attraction, guide or package.</p><?php endif; foreach ($wish as $w) { $et = $wmap[$w['target_type']] ?? null; if (!$et) continue; $r = q(base_select($et) . ' WHERE t.id=?', [$w['target_id']])->fetch(); if ($r) echo '<div><a href="' . url("view.php?type=$et&id={$r['id']}") . '"><i class="fa-solid ' . ents()[$et]['icon'] . ' me-1"></i>' . e($r[ents()[$et]['title']]) . '</a></div>'; } ?>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
