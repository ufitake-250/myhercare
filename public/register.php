<?php $title = "Register"; require __DIR__ . "/../includes/header.php"; ?>
<p class="eyebrow">Join Bloom</p><h1>Create your account</h1>
<form id="register-form" data-validate class="card form-card"
   method="post" action="<?= url('process-registration.php') ?>" novalidate>
<label for="username">Username</label><input id="username" name="username">
<label for="email">Email</label><input id="email" name="email" type="email">
<label for="password">Password</label><input id="password" name="password" type="password">
<p><button class="button" type="submit">Sign up</button></p></form>
<script src="<?= url('assets/js/validation.js') ?>" defer></script>
<?php require __DIR__ . "/../includes/footer.php";
