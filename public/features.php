<?php $title = "Features"; require __DIR__ . "/../includes/header.php"; ?>
<p class="eyebrow">Features</p><h1>Everything you need</h1><div class="card-grid">
<?php foreach (['Period tracking' => 'Save the start and end of every period.', 'Predictions' => 'Next period, fertile window and ovulation.', 'Symptom log' => 'Record symptoms with a severity.', 'Reminders' => 'Never miss a pill or appointment.', 'Private' => 'Login required on every visit.'] as $t => $d): ?>
<article class="card"><h2><?= $t ?></h2><p><?= $d ?></p></article><?php endforeach ?></div>
<?php require __DIR__ . "/../includes/footer.php";
