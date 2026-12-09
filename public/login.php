<?php
require __DIR__ . '/../includes/auth.php'; require __DIR__ . '/../includes/queries.php';
if (me()) { header('Location: ' . url('dashboard.php')); exit; }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['username'] ?? ''); $pw = (string)($_POST['password'] ?? '');
    $x = find_user($id);
    if ($x && password_verify($pw, $x['password_hash'])) {
        session_regenerate_id(true); $_SESSION['user'] = ['id' => (int)$x['user_id'], 'name' => $x['username']]; header('Location: ' . url('dashboard.php')); exit;
    }
    $errors[] = 'Wrong username, email or password.';
}
$title = 'Login'; require __DIR__ . '/../includes/header.php'; ?>
<p class="eyebrow">Welcome back</p><h1>Log in</h1>
<form id="login-form" data-validate class="card form-card" method="post" novalidate>
<label for="username">Username or email</label><input id="username" name="username" value="<?= e($_POST['username'] ?? '') ?>">
<label for="password">Password</label><input id="password" name="password" type="password">
<p><button class="button" type="submit">Log in</button></p><small>Demo account (after running php database/seed.php): demo / demo123</small></form>
<script src="<?= url('assets/js/validation.js') ?>" defer></script>
<?php require __DIR__ . '/../includes/footer.php';
