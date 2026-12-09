<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) session_start();
define('BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/'));
function url(string $p): string { return BASE . '/' . ltrim($p, '/'); }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function me(): ?array { return $_SESSION['user'] ?? null; }
function need_login(): array { if (!me()) { header('Location: ' . url('login.php')); exit; } return me(); }
