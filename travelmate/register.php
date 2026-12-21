<?php
$title = 'Register'; require __DIR__ . '/includes/header.php';
$err = []; $v = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'user', 'destination_id' => ''];
if (is_post()) {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $pw = $_POST['password'] ?? '';
    if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 100) $err[] = 'Enter your full name (2-100 characters).';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
    elseif (q('SELECT id FROM users WHERE email=?', [$v['email']])->fetch()) $err[] = 'This email is already registered.';
    if (!preg_match('/^\+?[0-9\- ]{7,16}$/', $v['phone'])) $err[] = 'Enter a valid phone number.';
    if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $err[] = 'Password needs 8+ characters with letters and digits.';
    if ($pw !== ($_POST['password2'] ?? '')) $err[] = 'Passwords do not match.';
    if (!in_array($v['role'], ['user', 'guide'], true)) $v['role'] = 'user';
    if ($v['role'] === 'guide' && !q('SELECT id FROM destinations WHERE id=?', [(int)$v['destination_id']])->fetch()) $err[] = 'Guides must choose the destination they cover.';
    $avatar = null; try { $avatar = save_upload('avatar'); } catch (RuntimeException $x) { $err[] = $x->getMessage(); }
    if (!$err) {
        $pdo = db(); $pdo->beginTransaction();
        q('INSERT INTO users(name,email,phone,password,role,avatar) VALUES(?,?,?,?,?,?)', [$v['name'], $v['email'], $v['phone'], password_hash($pw, PASSWORD_DEFAULT), $v['role'], $avatar]);
        $uid = (int)$pdo->lastInsertId();
        if ($v['role'] === 'guide') q('INSERT INTO tour_guides(user_id,destination_id,name,phone,email,available) VALUES(?,?,?,?,?,1)', [$uid, (int)$v['destination_id'], $v['name'], $v['phone'], $v['email']]);
        $pdo->commit();
        flash('Account created. Please log in.', 'success'); redirect('login.php');
    }
}
$dests = q('SELECT id,name FROM destinations ORDER BY name')->fetchAll();
?>
<div class="row justify-content-center"><div class="col-md-7 col-lg-5"><div class="card shadow-sm"><div class="card-body p-4"><h3 class="mb-3">Create your account</h3>
<?php foreach ($err as $x): ?><div class="alert alert-danger py-2"><?= e($x) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="needs-validation"><?= csrf_field() ?>
 <div class="mb-2"><label class="form-label">Full name</label><input name="name" class="form-control" required minlength="2" value="<?= e($v['name']) ?>"></div>
 <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required value="<?= e($v['email']) ?>"></div>
 <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control" required pattern="\+?[0-9\- ]{7,16}" placeholder="01XXXXXXXXX" value="<?= e($v['phone']) ?>"></div>
 <div class="row"><div class="col-6 mb-2"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required minlength="8"></div><div class="col-6 mb-2"><label class="form-label">Confirm</label><input type="password" name="password2" class="form-control" required></div></div>
 <div class="mb-2"><label class="form-label">Profile picture (optional)</label><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
 <div class="mb-2"><label class="form-label">I am a</label><select name="role" id="role" class="form-select"><option value="user" <?= $v['role'] === 'user' ? 'selected' : '' ?>>Traveler</option><option value="guide" <?= $v['role'] === 'guide' ? 'selected' : '' ?>>Tour guide</option></select></div>
 <div class="mb-3" id="gd" style="display:none"><label class="form-label">Destination you cover</label><select name="destination_id" class="form-select"><option value="">Choose…</option><?php foreach ($dests as $d): ?><option value="<?= $d['id'] ?>" <?= $v['destination_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
 <button class="btn btn-primary w-100">Register</button></form>
<p class="small mt-3 mb-0">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p></div></div></div></div>
<?php $extraJs = '<script>const r=document.getElementById("role"),g=document.getElementById("gd");const t=()=>g.style.display=r.value==="guide"?"block":"none";r.onchange=t;t();</script>'; require __DIR__ . '/includes/footer.php'; ?>
