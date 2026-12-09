<?php
$u = me(); $app = $app ?? false; $err = $err ?? [];
$on = fn($p) => $path === $p ? ' class="on"' : '';
$m = ''; if ($f = flash()) $m .= '<p class="msg ' . e($f[1]) . '">' . e($f[0]) . '</p>';
foreach ($err as $x) $m .= '<p class="msg err">' . e($x) . '</p>';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Bloom') ?> · Bloom</title><link rel="stylesheet" href="/assets/css/style.css"></head><body>
<header class="top"><a class="brand" href="/"><i></i>Bloom</a>
<nav><a href="/"<?= $on('/') ?>>Home</a><a href="/about"<?= $on('/about') ?>>About</a><a href="/features"<?= $on('/features') ?>>Features</a>
<?php if ($u): ?><a href="/dashboard"<?= $on('/dashboard') ?>>Dashboard</a><a href="/logout">Logout</a>
<?php else: ?><a href="/login"<?= $on('/login') ?>>Login</a><?php endif ?></nav>
<?php if ($u): ?><span class="me"><b><?= e(strtoupper($u['name'][0])) ?></b><?= e($u['name']) ?></span>
<?php else: ?><a class="btn" href="/register">Get started</a><?php endif ?></header>
<?php if ($app): ?><div class="shell"><aside class="side">
<?php foreach (['/dashboard' => 'Overview', '/cycles' => 'My cycles', '/symptoms' => 'Symptoms', '/reminders' => 'Reminders', '/logout' => 'Logout'] as $h => $l): ?>
<a href="<?= $h ?>"<?= $on($h) ?>><?= $l ?></a><?php endforeach ?></aside><main class="pane"><?= $m ?>
<?php else: if ($m) echo '<div class="wrap" style="padding-bottom:0">' . $m . '</div>'; endif ?>
