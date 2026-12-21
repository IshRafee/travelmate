<?php
/** Core helpers: config, DB (PDO), sessions, CSRF, auth, uploads, JSON API helpers. */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
ob_start(); // buffer output so pages can redirect after the header is included
const SITE_NAME = 'Travel Mate';
$baseUrl = getenv('TRAVELMATE_BASE_URL');
if ($baseUrl === false) {
    $appRoot = realpath(dirname(__DIR__));
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($appRoot && $docRoot) {
        $appRoot = rtrim(str_replace('\\', '/', $appRoot), '/');
        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        $insideDocumentRoot = strncasecmp($appRoot, $docRoot, strlen($docRoot)) === 0
            && ($appRoot === $docRoot || ($appRoot[strlen($docRoot)] ?? '') === '/');
        $baseUrl = $insideDocumentRoot ? substr($appRoot, strlen($docRoot)) : '/Travel Mate';
    } else {
        $baseUrl = '/Travel Mate'; // CLI fallback; set TRAVELMATE_BASE_URL when needed.
    }
}
$baseUrl = rtrim(str_replace('\\', '/', $baseUrl), '/');
if ($baseUrl !== '' && $baseUrl[0] !== '/') $baseUrl = '/' . $baseUrl;
define('BASE_URL', $baseUrl);
const DB_HOST = '127.0.0.1'; const DB_NAME = 'travelmate'; const DB_USER = 'root'; const DB_PASS = '';
const INTERESTS = ['adventure', 'nature', 'historical', 'beach', 'cultural'];
date_default_timezone_set('Asia/Dhaka');

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
/** Prepared-statement helper: every query in the app goes through here (parameter binding). */
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function ents(): array { static $e = null; return $e ??= require __DIR__ . '/entities.php'; }

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . ((str_starts_with($p, '/') || str_starts_with($p, 'http')) ? $p : url($p))); exit; }
function money($n): string { return '৳' . number_format((float)$n); }
function img(?string $u): ?string { if (!$u) return null; return preg_match('#^https?://#', $u) ? $u : url($u); }
function valid_date($d): bool { $x = DateTime::createFromFormat('Y-m-d', (string)$d); return $x && $x->format('Y-m-d') === $d; }
function days_between(string $a, string $b): int { return (int)(new DateTime($a))->diff(new DateTime($b))->format('%r%a'); }

// ---------- CSRF ----------
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf() . '">'; }
function csrf_ok(): bool { $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''; return hash_equals(csrf(), (string)$t); }
/** For HTML forms: true when the request is a valid POST. */
function is_post(): bool {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
    if (!csrf_ok()) { flash('Security token expired. Please try again.', 'danger'); return false; }
    return true;
}

// ---------- Auth ----------
function me(): ?array {
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid']) ? (q('SELECT * FROM users WHERE id=? AND status="active"', [$_SESSION['uid']])->fetch() ?: null) : null;
    }
    return $u;
}
function need_login(): void {
    if (!me()) { flash('Please log in to continue.', 'warning'); $_SESSION['next'] = $_SERVER['REQUEST_URI']; redirect('login.php'); }
}
function need_role(array $roles): void {
    need_login();
    if (!in_array(me()['role'], $roles, true)) { http_response_code(403); exit('403 Forbidden'); }
}
function flash(string $m, string $t = 'info'): void { $_SESSION['flash'][] = [$t, $m]; }
function notify(int $uid, string $msg): void { q('INSERT INTO notifications(user_id,message) VALUES(?,?)', [$uid, $msg]); }

// ---------- JSON API helpers ----------
function json_out($d, int $c = 200): void { http_response_code($c); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR); exit; }
function api_user(): array { $u = me(); if (!$u) json_out(['error' => 'Please log in first.'], 401); return $u; }
function api_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'POST required.'], 405);
    if (!csrf_ok()) json_out(['error' => 'Security token invalid. Reload the page.'], 419);
}
function body(): array {
    static $b = null;
    if ($b === null) { $j = json_decode((string)file_get_contents('php://input'), true); $b = is_array($j) ? $j : $_POST; }
    return $b;
}

// ---------- Misc ----------
function rating_of(string $type, int $id): array {
    $r = q('SELECT ROUND(AVG(rating),1) a, COUNT(*) c FROM reviews WHERE target_type=? AND target_id=? AND status="visible"', [$type, $id])->fetch();
    return [$r['a'] !== null ? (float)$r['a'] : null, (int)$r['c']];
}
/** Validates and stores an uploaded JPG/PNG/WEBP (max 2 MB). Returns relative path or null if none uploaded. */
function save_upload(string $f): ?string {
    if (empty($_FILES[$f]['tmp_name']) || $_FILES[$f]['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($_FILES[$f]['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed.');
    if ($_FILES[$f]['size'] > 2 * 1024 * 1024) throw new RuntimeException('Image must be under 2 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$f]['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
    $dir = dirname(__DIR__) . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    move_uploaded_file($_FILES[$f]['tmp_name'], "$dir/$name");
    return "uploads/$name";
}
