<?php
require __DIR__ . '/../includes/auth.php'; require __DIR__ . '/../includes/queries.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . url('register.php')); exit; }
$n = trim($_POST['username'] ?? ''); $em = trim($_POST['email'] ?? ''); $pw = (string)($_POST['password'] ?? ''); $errors = [];
if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $n)) $errors[] = 'Username: 3-40 letters, numbers, dot, dash or underscore.';
if (!filter_var($em, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
if (strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';
if (!$errors && user_exists($n, $em)) $errors[] = 'That username or email is already registered.';
if (!$errors) { $id = create_user($n, $em, $pw); session_regenerate_id(true); $_SESSION['user'] = ['id' => $id, 'name' => $n]; header('Location: ' . url('dashboard.php')); exit; }
$title = 'Register'; require __DIR__ . '/../includes/header.php'; ?>
<h1>Please fix this</h1><a class="button" href="<?= url('register.php') ?>">Back to the form</a>
<?php require __DIR__ . '/../includes/footer.php';
