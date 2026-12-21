<?php
$title = 'My profile'; require __DIR__ . '/includes/header.php'; need_login();
$u = me(); $err = [];
if (is_post()) {
    $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? ''); $pw = $_POST['password'] ?? '';
    if (mb_strlen($name) < 2) $err[] = 'Enter your full name.';
    if (!preg_match('/^\+?[0-9\- ]{7,16}$/', $phone)) $err[] = 'Enter a valid phone number.';
    if ($pw !== '' && (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw))) $err[] = 'New password needs 8+ characters with letters and digits.';
    $av = null; try { $av = save_upload('avatar'); } catch (RuntimeException $x) { $err[] = $x->getMessage(); }
    if (!$err) {
        q('UPDATE users SET name=?,phone=?,avatar=COALESCE(?,avatar) WHERE id=?', [$name, $phone, $av, $u['id']]);
        if ($pw !== '') q('UPDATE users SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        flash('Profile updated.', 'success'); redirect('profile.php');
    }
}
?>
<div class="row justify-content-center"><div class="col-md-7 col-lg-5"><div class="card shadow-sm"><div class="card-body p-4"><h3>My profile</h3>
<?php foreach ($err as $x): ?><div class="alert alert-danger py-2"><?= e($x) ?></div><?php endforeach; ?>
<?php if ($im = img($u['avatar'])): ?><img src="<?= e($im) ?>" class="avatar mb-3" alt=""><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="mb-2"><label class="form-label">Email (cannot be changed)</label><input class="form-control" value="<?= e($u['email']) ?>" disabled></div>
<div class="mb-2"><label class="form-label">Full name</label><input name="name" class="form-control" required value="<?= e($u['name']) ?>"></div>
<div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control" required value="<?= e($u['phone']) ?>"></div>
<div class="mb-2"><label class="form-label">New profile picture</label><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
<div class="mb-3"><label class="form-label">New password (leave blank to keep)</label><input type="password" name="password" class="form-control" minlength="8"></div>
<button class="btn btn-primary w-100">Save changes</button></form></div></div></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
