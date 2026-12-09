<?php
// Run once from the project folder:  php database/seed.php
// (PHP creates the password hash, so the demo password is stored safely.)
require __DIR__ . '/../config/database.php';
$db = pdo();
if ($db->query("SELECT COUNT(*) FROM users WHERE username = 'demo'")->fetchColumn()) exit("Demo data already exists.\n");
$db->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)')->execute(['demo', 'demo@bloom.test', password_hash('demo123', PASSWORD_DEFAULT)]);
$uid = (int)$db->lastInsertId();
$c = $db->prepare('INSERT INTO cycles (user_id, period_start, period_end, notes) VALUES (?, ?, ?, ?)'); $ids = [];
foreach ([['2026-09-02', '2026-09-06', 'Light cramps'], ['2026-10-01', '2026-10-05', null], ['2026-10-30', '2026-11-03', 'Headache day 1']] as $r) { $c->execute([$uid, $r[0], $r[1], $r[2]]); $ids[] = (int)$db->lastInsertId(); }
$s = $db->prepare('INSERT INTO symptoms (cycle_id, symptom_name, severity, logged_at) VALUES (?, ?, ?, ?)');
$s->execute([$ids[2], 'Cramps', 'Moderate', '2026-10-30 08:00:00']); $s->execute([$ids[2], 'Headache', 'Mild', '2026-10-31 10:30:00']);
$r = $db->prepare('INSERT INTO reminders (user_id, title, remind_at) VALUES (?, ?, ?)');
$r->execute([$uid, 'Take my vitamins', '2026-12-10 08:00:00']); $r->execute([$uid, 'Doctor appointment', '2026-12-15 14:00:00']);
echo "Demo user created: demo / demo123\n";
