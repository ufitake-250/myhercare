<?php
require __DIR__ . '/../includes/auth.php'; require_once __DIR__ . '/../config/database.php';
$u = need_login(); $app = true; $title = 'Reminders'; $errors = []; $form = null; $rows = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = (string)($_POST['do'] ?? ''); $rid = (int)($_POST['reminder_id'] ?? 0);
        if ($do === 'delete') {
            pdo()->prepare('DELETE FROM reminders WHERE reminder_id = ? AND user_id = ?')->execute([$rid, $u['id']]);
            $_SESSION['msg'] = 'Reminder deleted.'; header('Location: ' . url('reminders.php')); exit;
        }
        $t = trim((string)($_POST['title'] ?? '')); $d = trim((string)($_POST['description'] ?? ''));
        $date = trim((string)($_POST['reminder_date'] ?? '')); $time = trim((string)($_POST['reminder_time'] ?? ''));
        $form = ['do' => $do === 'edit' ? 'edit' : 'add', 'id' => $rid, 't' => $t, 'd' => $d, 'date' => $date, 'time' => $time];
        if ($t === '' || mb_strlen($t) > 150) $errors[] = 'Enter a title (up to 150 characters).';
        if (mb_strlen($d) > 1000) $errors[] = 'Description must be under 1000 characters.';
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) $errors[] = 'Enter a valid date.';
        if ($time !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) $errors[] = 'Enter a valid time.';
        if (!$errors) {
            $tv = $time !== '' ? substr($time, 0, 5) . ':00' : null; $dv = $d !== '' ? $d : null;
            if ($do === 'edit') {
                pdo()->prepare('UPDATE reminders SET title = ?, description = ?, reminder_date = ?, reminder_time = ? WHERE reminder_id = ? AND user_id = ?')
                    ->execute([$t, $dv, $date, $tv, $rid, $u['id']]);
                $_SESSION['msg'] = 'Reminder updated.';
            } else {
                pdo()->prepare('INSERT INTO reminders (user_id, title, description, reminder_date, reminder_time) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$u['id'], $t, $dv, $date, $tv]);
                $_SESSION['msg'] = 'Reminder added.';
            }
            header('Location: ' . url('reminders.php')); exit;
        }
    }
    $q = pdo()->prepare('SELECT * FROM reminders WHERE user_id = ? ORDER BY reminder_date, reminder_time');
    $q->execute([$u['id']]); $rows = $q->fetchAll();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $errors[] = 'Database error: ' . $ex->getMessage();
}
require __DIR__ . '/../includes/header.php';
if (!empty($_SESSION['msg'])) { echo '<p class="msg">' . e($_SESSION['msg']) . '</p>'; unset($_SESSION['msg']); }
?>
<style>.page-head{display:flex;justify-content:space-between;align-items:center;gap:12px}.row-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.row-actions form{margin:0}</style>
<div class="page-head"><h1>Reminders</h1><button class="button" id="add-btn" type="button">+ Add reminder</button></div>

<table><tr><th>When</th><th>Reminder</th><th>Description</th><th>Actions</th></tr>
<?php if (!$rows) echo '<tr><td colspan="4">No reminders yet. Click “Add reminder”.</td></tr>'; foreach ($rows as $r): ?>
<tr><td><?= e($r['reminder_date']) ?><?= $r['reminder_time'] ? ' ' . e(substr($r['reminder_time'], 0, 5)) : '' ?></td>
<td><strong><?= e($r['title']) ?></strong></td>
<td><?= e($r['description'] ?? '') ?></td>
<td class="row-actions">
  <button type="button" class="button button-small button-ghost" data-edit="<?= e(json_encode(['id' => (int)$r['reminder_id'], 't' => $r['title'], 'd' => (string)$r['description'], 'date' => $r['reminder_date'], 'time' => $r['reminder_time'] ? substr($r['reminder_time'], 0, 5) : ''])) ?>">Edit</button>
  <form method="post" onsubmit="return confirm('Delete this reminder?')"><input type="hidden" name="do" value="delete"><input type="hidden" name="reminder_id" value="<?= (int)$r['reminder_id'] ?>">
    <button class="button button-small button-danger">Delete</button></form>
</td></tr><?php endforeach ?></table>

<dialog id="modal">
  <h2 id="modal-title">Add reminder</h2>
  <form method="post" id="reminder-form">
    <input type="hidden" name="do" value="add"><input type="hidden" name="reminder_id" value="0">
    <label for="title">Title</label><input id="title" name="title" maxlength="150" required placeholder="e.g. Take my pill">
    <label for="description">Description (optional)</label><textarea id="description" name="description" rows="2" maxlength="1000"></textarea>
    <label for="reminder_date">Date</label><input type="date" id="reminder_date" name="reminder_date" required>
    <label for="reminder_time">Time (optional)</label><input type="time" id="reminder_time" name="reminder_time">
    <p class="card-actions"><button class="button" type="submit">Save</button><button class="button button-ghost" type="button" id="close-btn">Cancel</button></p>
  </form>
</dialog>

<script>
const dlg = document.getElementById('modal'), f = document.getElementById('reminder-form').elements;
function openForm(mode, d) {
  f.do.value = mode; f.reminder_id.value = d ? d.id : 0;
  f.title.value = d ? d.t : ''; f.description.value = d ? d.d : '';
  f.reminder_date.value = d ? d.date : new Date().toISOString().slice(0, 10); f.reminder_time.value = d ? d.time : '';
  document.getElementById('modal-title').textContent = mode === 'edit' ? 'Edit reminder' : 'Add reminder';
  dlg.showModal();
}
document.getElementById('add-btn').addEventListener('click', () => openForm('add', null));
document.getElementById('close-btn').addEventListener('click', () => dlg.close());
document.querySelectorAll('[data-edit]').forEach(b => b.addEventListener('click', () => openForm('edit', JSON.parse(b.dataset.edit))));
<?php if ($errors && $form): ?>openForm(<?= json_encode($form['do']) ?>, <?= json_encode($form, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);<?php endif ?>
</script>
<?php require __DIR__ . '/../includes/footer.php';