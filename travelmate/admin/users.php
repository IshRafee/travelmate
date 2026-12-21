<?php
$title = 'Users'; require __DIR__ . '/../includes/header.php'; need_role(['admin']); $me = me();
if (is_post()) { $id = (int)$_POST['id'];
  if ($id === (int)$me['id']) flash('You cannot change your own account here.', 'danger');
  else { if (isset($_POST['status'])) q('UPDATE users SET status=? WHERE id=?', [$_POST['status'] === 'blocked' ? 'blocked' : 'active', $id]);
    if (isset($_POST['role']) && in_array($_POST['role'], ['user', 'guide', 'admin'], true)) q('UPDATE users SET role=? WHERE id=?', [$_POST['role'], $id]);
    flash('User updated.', 'success'); }
  redirect('admin/users.php'); }
$rows = q('SELECT * FROM users ORDER BY id DESC')->fetchAll();
?>
<h2>Users</h2><?= admin_nav() ?><div class="table-responsive"><table class="table bg-white align-middle"><tr><th>Name</th><th>Email / phone</th><th>Role</th><th>Status</th><th>Joined</th></tr>
<?php foreach ($rows as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?><div class="small text-muted"><?= e($u['phone']) ?></div></td>
<td><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><select name="role" class="form-select form-select-sm" onchange="this.form.submit()"><?php foreach (['user', 'guide', 'admin'] as $r): ?><option <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></form></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-outline-<?= $u['status'] === 'active' ? 'danger' : 'success' ?>" name="status" value="<?= $u['status'] === 'active' ? 'blocked' : 'active' ?>"><?= $u['status'] === 'active' ? 'Block' : 'Unblock' ?></button></form></td><td class="small"><?= e(substr($u['created_at'], 0, 10)) ?></td></tr><?php endforeach; ?></table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
