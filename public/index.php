<?php $title = "Home"; ?>
<?php require __DIR__ . "/../includes/header.php"; ?>
<p class="eyebrow">Online Women's Health Tracker</p><h1>Know your cycle. Love your body.</h1>
<p class="lede">Track periods, log symptoms and get reminders in one private place.</p>
<?php if (me()): ?><a class="button" href="<?= url('dashboard.php') ?>">Open my dashboard</a><?php else: ?><a class="button" href="<?= url('register.php') ?>">Start tracking</a><?php endif ?>
<?php require __DIR__ . "/../includes/footer.php"; ?>
