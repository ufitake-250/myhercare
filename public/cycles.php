<?php
require __DIR__ . '/../includes/auth.php'; require __DIR__ . '/../includes/queries.php';
$u = need_login(); $app = true; $title = 'My cycles'; $errors = []; $form = null;
function valid_day(string $d): bool { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = (string)($_POST['do'] ?? ''); $cid = (int)($_POST['cycle_id'] ?? 0);
    $s = trim((string)($_POST['start_date'] ?? '')); $en = trim((string)($_POST['end_date'] ?? '')); $n = trim((string)($_POST['notes'] ?? ''));
    $form = ['do' => $do === 'edit' ? 'edit' : 'add', 'id' => $cid, 's' => $s, 'en' => $en, 'n' => $n];
    try {
        if ($do === 'delete') {
            pdo()->prepare('DELETE FROM cycles WHERE cycle_id = ? AND user_id = ?')->execute([$cid, $u['id']]);
            $_SESSION['msg'] = 'Cycle deleted.';
            header('Location: ' . url('cycles.php')); exit;
        }
        if (!valid_day($s)) $errors[] = 'Enter a valid start date.';
        if ($en !== '' && (!valid_day($en) || $en < $s)) $errors[] = 'End date must be on or after the start date.';
        if (mb_strlen($n) > 500) $errors[] = 'Notes must be under 500 characters.';
        if (!$errors) {
            $end = $en !== '' ? $en : null; $notes = $n !== '' ? $n : null;
            if ($do === 'edit') {
                pdo()->prepare('UPDATE cycles SET period_start = ?, period_end = ?, notes = ? WHERE cycle_id = ? AND user_id = ?')
                    ->execute([$s, $end, $notes, $cid, $u['id']]);
                $_SESSION['msg'] = 'Cycle updated.';
            } else {
                pdo()->prepare('INSERT INTO cycles (user_id, period_start, period_end, notes) VALUES (?, ?, ?, ?)')
                    ->execute([$u['id'], $s, $end, $notes]);
                $_SESSION['msg'] = 'Cycle added.';
            }
            header('Location: ' . url('cycles.php')); exit;
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $errors[] = 'Database error: ' . $ex->getMessage();
    }
}
$rows = cycles_for($u['id']);
require __DIR__ . '/../includes/header.php';
if (!empty($_SESSION['msg'])) { echo '<p class="msg">' . e($_SESSION['msg']) . '</p>'; unset($_SESSION['msg']); }
?>
<style>.page-head{display:flex;justify-content:space-between;align-items:center;gap:12px}.row-actions{display:flex;gap:8px;align-items:center}.row-actions form{margin:0}</style>
<div class="page-head"><h1>My cycles</h1><button class="button" id="add-btn" type="button">+ Add cycle</button></div>

<table><tr><th>Start</th><th>End</th><th>Length</th><th>Notes</th><th>Actions</th></tr>
<?php if (!$rows) echo '<tr><td colspan="5">No cycles yet. Click “Add cycle” to log your last period.</td></tr>'; foreach ($rows as $c): ?>
<tr><td><?= e($c['period_start']) ?></td><td><?= e($c['period_end'] ?? 'Ongoing') ?></td>
<td><?= $c['period_end'] ? (new DateTime($c['period_start']))->diff(new DateTime($c['period_end']))->days + 1 . ' days' : '-' ?></td>
<td><?= e($c['notes']) ?></td>
<td class="row-actions">
  <button type="button" class="button button-small button-ghost" data-edit="<?= e(json_encode(['id' => (int)$c['cycle_id'], 's' => $c['period_start'], 'en' => (string)$c['period_end'], 'n' => (string)$c['notes']])) ?>">Edit</button>
  <form method="post" onsubmit="return confirm('Delete this cycle and its symptoms?')">
    <input type="hidden" name="do" value="delete"><input type="hidden" name="cycle_id" value="<?= (int)$c['cycle_id'] ?>">
    <button class="button button-small button-danger">Delete</button>
  </form>
</td></tr><?php endforeach ?></table>

<dialog id="modal">
  <h2 id="modal-title">Add cycle</h2>
  <form method="post" id="cycle-form">
    <input type="hidden" name="do" value="add"><input type="hidden" name="cycle_id" value="0">
    <label for="start_date">Period start</label><input type="date" id="start_date" name="start_date" required>
    <label for="end_date">Period end (optional)</label><input type="date" id="end_date" name="end_date">
    <label for="notes">Notes</label><textarea id="notes" name="notes" rows="3" maxlength="500"></textarea>
    <p class="card-actions"><button class="button" type="submit">Save</button><button class="button button-ghost" type="button" id="close-btn">Cancel</button></p>
  </form>
</dialog>

<script>
const dlg = document.getElementById('modal'), f = document.getElementById('cycle-form').elements;
function openForm(mode, d) {
  f.do.value = mode; f.cycle_id.value = d ? d.id : 0;
  f.start_date.value = d ? d.s : ''; f.end_date.value = d ? d.en : ''; f.notes.value = d ? d.n : '';
  document.getElementById('modal-title').textContent = mode === 'edit' ? 'Edit cycle' : 'Add cycle';
  f.end_date.min = f.start_date.value; dlg.showModal();
}
document.getElementById('add-btn').addEventListener('click', () => openForm('add', null));
document.getElementById('close-btn').addEventListener('click', () => dlg.close());
document.querySelectorAll('[data-edit]').forEach(b => b.addEventListener('click', () => openForm('edit', JSON.parse(b.dataset.edit))));
f.start_date.addEventListener('change', () => { f.end_date.min = f.start_date.value; });
<?php if ($errors && $form): ?>openForm(<?= json_encode($form['do']) ?>, <?= json_encode($form, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);<?php endif ?>
</script>
<?php require __DIR__ . '/../includes/footer.php';
