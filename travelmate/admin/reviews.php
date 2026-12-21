<?php
$title = 'Reviews'; require __DIR__ . '/../includes/header.php'; need_role(['admin']);
if (is_post()) { $id = (int)$_POST['id']; $a = $_POST['do'] ?? '';
  if ($a === 'delete') q('DELETE FROM reviews WHERE id=?', [$id]); else q('UPDATE reviews SET status=? WHERE id=?', [$a === 'hide' ? 'hidden' : 'visible', $id]);
  flash('Review updated.', 'success'); redirect('admin/reviews.php'); }
$rows = q('SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id ORDER BY r.id DESC LIMIT 200')->fetchAll();
?>
<h2>Review moderation</h2><?= admin_nav() ?><?php if (!$rows): ?><div class="alert alert-info">No reviews yet.</div><?php endif; foreach ($rows as $r): ?>
<div class="card mb-2 <?= $r['status'] === 'hidden' ? 'opacity-50' : '' ?>"><div class="card-body py-2 d-flex justify-content-between"><div><strong><?= e($r['name']) ?></strong> on <?= e($r['target_type']) ?> #<?= $r['target_id'] ?> <?= stars((float)$r['rating']) ?><div><?= e($r['comment']) ?></div></div>
<form method="post" class="text-nowrap"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-secondary" name="do" value="<?= $r['status'] === 'hidden' ? 'show' : 'hide' ?>"><?= $r['status'] === 'hidden' ? 'Show' : 'Hide' ?></button> <button class="btn btn-sm btn-outline-danger" name="do" value="delete" onclick="return confirm('Delete review?')">Delete</button></form></div></div><?php endforeach;
require __DIR__ . '/../includes/footer.php'; ?>
