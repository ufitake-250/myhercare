<?php
require_once __DIR__ . '/auth.php';
$u = me(); $app = $app ?? false; $here = basename($_SERVER['SCRIPT_NAME']);
$on = fn($f) => $here === $f ? ' class="on"' : '';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hercare · <?= e($title ?? '') ?></title><link rel="stylesheet" href="<?= url('assets/css/style.css') ?>"></head><body>
<header class="site-header"><a class="brand" href="<?= url('index.php') ?>">Hercare</a>
<nav aria-label="Primary"><a href="<?= url('index.php') ?>">Home</a><a href="<?= url('about.php') ?>">About</a><a href="<?= url('features.php') ?>">Features</a>
<?php if ($u): ?><a href="<?= url('dashboard.php') ?>">Dashboard</a><a href="<?= url('logout.php') ?>">Logout</a><span class="me"><b><?= e(strtoupper($u['name'][0])) ?></b><?= e($u['name']) ?></span>
<?php else: ?><a href="<?= url('login.php') ?>">Login</a><a href="<?= url('register.php') ?>">Register</a><?php endif ?></nav></header>
<?php if ($app): ?><div class="shell"><aside class="side">
<?php foreach (['dashboard.php' => 'Overview', 'cycles.php' => 'My cycles', 'symptoms.php' => 'Symptoms', 'reminders.php' => 'Reminders', 'logout.php' => 'Logout'] as $f => $l): ?>
<a href="<?= url($f) ?>"<?= $on($f) ?>><?= $l ?></a><?php endforeach ?></aside><main class="pane">
<?php else: ?><main class="container"><?php endif ?>
<?php foreach (($errors ?? []) as $x) echo '<p class="msg err">' . e($x) . '</p>'; ?>
