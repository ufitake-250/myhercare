<?php
require_once __DIR__ . '/../config/database.php';
function find_user(string $id): ?array {
    $s = pdo()->prepare('SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1'); $s->execute([$id, $id]); return $s->fetch() ?: null;
}
function create_user(string $n, string $em, string $pw): int {
    pdo()->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)')->execute([$n, $em, password_hash($pw, PASSWORD_DEFAULT)]);
    return (int)pdo()->lastInsertId();
}
function user_exists(string $n, string $em): bool {
    $s = pdo()->prepare('SELECT 1 FROM users WHERE username = ? OR email = ?'); $s->execute([$n, $em]); return (bool)$s->fetch();
}
function cycles_for(int $uid): array {
    $s = pdo()->prepare('SELECT * FROM cycles WHERE user_id = ? ORDER BY period_start DESC'); $s->execute([$uid]); return $s->fetchAll();
}

function symptoms_for(int $uid): array {
    $s = pdo()->prepare(
        'SELECT s.*
         FROM symptoms s
         WHERE s.user_id = ?
         ORDER BY s.created_at DESC'
    );

    $s->execute([$uid]);

    return $s->fetchAll();
}
function reminders_for(int $uid): array {
    $s = pdo()->prepare('SELECT * FROM reminders WHERE user_id = ? ORDER BY is_completed, reminder_date'); $s->execute([$uid]); return $s->fetchAll();
}
function prediction(array $cycles): ?array {   // $cycles newest first
    if (!$cycles) return null;
    $gaps = []; $lens = [];
    for ($i = 0; $i < count($cycles) - 1; $i++) {
        $g = (new DateTime($cycles[$i + 1]['period_start']))->diff(new DateTime($cycles[$i]['period_start']))->days;
        if ($g >= 15 && $g <= 60) $gaps[] = $g;
    }
    foreach ($cycles as $c) if ($c['period_end']) $lens[] = (new DateTime($c['period_start']))->diff(new DateTime($c['period_end']))->days + 1;
    $len = $gaps ? (int)round(array_sum($gaps) / count($gaps)) : 28;
    $today = new DateTime('today'); $s = new DateTime($cycles[0]['period_start']);
    $next = (clone $s)->modify("+$len days"); $ov = (clone $next)->modify('-14 days');
    return ['len' => $len, 'per' => $lens ? (int)round(array_sum($lens) / count($lens)) : 5, 'day' => $s->diff($today)->days + 1,
        'next' => $next, 'ov' => $ov, 'fs' => (clone $ov)->modify('-5 days'), 'fe' => (clone $ov)->modify('+1 day'),
        'left' => (int)$today->diff($next)->format('%r%a')];
}
