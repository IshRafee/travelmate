<?php
$title = 'Log in'; require __DIR__ . '/includes/header.php';
if (me()) redirect('dashboard.php');
$err = '';
if (is_post()) {
    $_SESSION['tries'] = $_SESSION['tries'] ?? 0;
    if ($_SESSION['tries'] >= 5 && time() < ($_SESSION['lock'] ?? 0)) $err = 'Too many attempts. Wait a minute and try again.';
    else {
        $u = q('SELECT * FROM users WHERE email=?', [trim($_POST['email'] ?? '')])->fetch();
        if ($u && $u['status'] === 'active' && password_verify($_POST['password'] ?? '', $u['password'])) {
            session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id']; $_SESSION['tries'] = 0;
            $next = $_SESSION['next'] ?? ''; unset($_SESSION['next']);
            if ($u['role'] === 'admin') redirect('admin/index.php');
            if ($u['role'] === 'guide') redirect('guide/dashboard.php');
            redirect(str_starts_with($next, BASE_URL) ? $next : 'dashboard.php');
        }
        $_SESSION['tries']++; if ($_SESSION['tries'] >= 5) $_SESSION['lock'] = time() + 60;
        $err = ($u && $u['status'] === 'blocked') ? 'This account is blocked. Contact support.' : 'Incorrect email or password.';
    }
}
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-4"><div class="card shadow-sm"><div class="card-body p-4"><h3 class="mb-3">Welcome back</h3>
<?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="mb-2"><label class="form-label">Email or ID</label><input type="text" name="email" class="form-control" autocomplete="username" required></div>
<div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div><button class="btn btn-primary w-100">Log in</button></form>
<p class="small mt-3 mb-0">New here? <a href="<?= url('register.php') ?>">Create an account</a></p></div></div></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
