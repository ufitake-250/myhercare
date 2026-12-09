<?php
declare(strict_types=1);
session_start();
function db(): PDO {
    static $p = null;
    if ($p) return $p;
    $dsn = 'mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1') . ';dbname=' . (getenv('DB_NAME') ?: 'womens_health') . ';charset=utf8mb4';
    return $p = new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $to): void { header("Location: $to", true, 303); exit; }
function flash(?string $m = null, string $t = 'ok'): ?array {
    if ($m !== null) { $_SESSION['f'] = [$m, $t]; return null; }
    $f = $_SESSION['f'] ?? null; unset($_SESSION['f']); return $f;
}
function csrf(): string { return $_SESSION['c'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf() . '">'; }
function post(): bool {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
    if (!hash_equals(csrf(), (string)($_POST['_csrf'] ?? ''))) { http_response_code(419); exit('Invalid CSRF token'); }
    return true;
}
function inp(string $k): string { return trim((string)($_POST[$k] ?? '')); }
function me(): ?array { return $_SESSION['user'] ?? null; }
function need_login(): array {
    if (!me()) { flash('Please log in to continue.', 'err'); redirect('/login'); }
    return me();
}
function valid_date(string $d): bool {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
