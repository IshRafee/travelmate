<?php
/** One-time installer: creates the database, tables, sample data and the first admin. DELETE THIS FILE after use. */
require __DIR__ . '/includes/bootstrap.php';
$msg = ''; $done = false;
try { $installed = (bool)q('SELECT 1 FROM users WHERE role="admin" LIMIT 1')->fetch(); } catch (Throwable $e) { $installed = false; }
if ($installed) { exit('Already installed. Delete setup.php from the server.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? ''); $pw = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) $msg = 'Enter a valid email and a password of 8+ characters.';
    else try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec(file_get_contents(__DIR__ . '/database.sql'));
        $pdo->exec('USE ' . DB_NAME);
        $pdo->prepare('INSERT INTO users(name,email,phone,password,role) VALUES(?,?,?,?,"admin")')->execute(['Administrator', $email, '01000000000', password_hash($pw, PASSWORD_DEFAULT)]);
        $done = true;
    } catch (Throwable $e) { $msg = 'Install failed: ' . $e->getMessage() . ' (is MySQL running in XAMPP?)'; }
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><title>Setup</title></head><body class="bg-light"><div class="container py-5" style="max-width:480px">
<h3>Travel Mate setup</h3><?php if ($done): ?><div class="alert alert-success">Installed. <strong>Now delete setup.php</strong>, then <a href="<?= BASE_URL ?>/login.php">log in</a>.</div><?php else: ?>
<?php if ($msg): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?><p class="text-muted">This creates database “<?= DB_NAME ?>” (existing tables with the same names are replaced) and your admin account.</p>
<form method="post"><div class="mb-2"><label class="form-label">Admin email</label><input type="email" name="email" class="form-control" required></div><div class="mb-3"><label class="form-label">Admin password (8+ chars)</label><input type="password" name="password" class="form-control" minlength="8" required></div><button class="btn btn-primary w-100">Install</button></form><?php endif; ?></div></body></html>
