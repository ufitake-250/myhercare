<?php
require __DIR__ . '/../includes/auth.php'; require __DIR__ . '/../includes/queries.php';
$u = need_login(); $app = true; $title = 'Symptoms'; $errors = []; $form = null;
$cycles = []; $rows = []; $levels = ['Mild', 'Moderate', 'Severe']; $mode = ''; $SEV = 'severity'; $WHEN = 'created_at'; $FK = $PK = null;

try {
    // Read the REAL column names of your tables (names come from MySQL, never from the user).
    $sc = []; foreach (pdo()->query('SHOW COLUMNS FROM symptoms') as $r) $sc[$r['Field']] = $r['Type'];
    $cc = array_column(pdo()->query('SHOW COLUMNS FROM cycles')->fetchAll(), 'Field'); $sk = array_keys($sc);
    $pick = function (array $names, array $have) { foreach ($names as $n) if (in_array($n, $have, true)) return $n; return null; };
    $SEV = $pick(['severity', 'serverity'], $sk); $WHEN = $pick(['created_at', 'logged_at'], $sk);
    $UK = $pick(['user_id'], $sk); $HN = in_array('notes', $sk, true); $CS = $pick(['period_start', 'start_date'], $cc);
    $FK = $pick(['cycle_id', 'cycles_id', 'cycleid'], $sk);
    if (!$FK) foreach ($sk as $n) if (stripos($n, 'cycle') !== false) { $FK = $n; break; }
    $PK = $pick(['cycle_id', 'cycles_id', 'cycleid', 'id'], $cc);
    $mode = ($FK && $PK && $CS) ? 'cycle' : ($UK ? 'user' : '');   // linked to a cycle, or straight to the user
    if (!$SEV || !$WHEN || !$mode) throw new RuntimeException('Your symptoms table is missing a column I need. symptoms columns: ' . implode(', ', $sk) . ' | cycles columns: ' . implode(', ', $cc));
    $t = $sc[$SEV];
    if (stripos($t, 'enum(') === 0) { preg_match_all("/'([^']*)'/", $t, $m); $levels = $m[1]; }
    elseif (stripos($t, 'int') !== false) $levels = ['1', '2', '3', '4', '5'];
    if ($mode === 'cycle') {
        $q = pdo()->prepare("SELECT $PK AS cid, $CS AS cstart FROM cycles WHERE user_id = ? ORDER BY $CS DESC");
        $q->execute([$u['id']]); $cycles = $q->fetchAll();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = (string)($_POST['do'] ?? ''); $sid = (int)($_POST['symptom_id'] ?? 0); $cid = (int)($_POST['cycle_id'] ?? 0);
        $name = trim((string)($_POST['symptom_name'] ?? '')); $sev = (string)($_POST['severity'] ?? '');
        $notes = trim((string)($_POST['notes'] ?? '')); $at = trim((string)($_POST['when'] ?? ''));
        $form = ['do' => $do === 'edit' ? 'edit' : 'add', 'id' => $sid, 'c' => $cid, 'name' => $name, 'sev' => $sev, 'notes' => $notes, 'at' => $at];
        $own = $mode === 'cycle'
            ? pdo()->prepare("SELECT 1 FROM symptoms s JOIN cycles c ON c.$PK = s.$FK WHERE s.symptom_id = ? AND c.user_id = ?")
            : pdo()->prepare('SELECT 1 FROM symptoms WHERE symptom_id = ? AND user_id = ?');
        if ($do === 'delete') {
            $own->execute([$sid, $u['id']]);
            if ($own->fetch()) pdo()->prepare('DELETE FROM symptoms WHERE symptom_id = ?')->execute([$sid]);
            $_SESSION['msg'] = 'Symptom deleted.';
            header('Location: ' . url('symptoms.php')); exit;
        }
        if ($mode === 'cycle') {
            $mine = pdo()->prepare("SELECT 1 FROM cycles WHERE $PK = ? AND user_id = ?"); $mine->execute([$cid, $u['id']]);
            if (!$mine->fetch()) $errors[] = 'Choose one of your cycles.';
        }
        if ($name === '' || mb_strlen($name) > 80) $errors[] = 'Enter a symptom name (up to 80 characters).';
        if (!in_array($sev, $levels, true)) $errors[] = 'Choose a severity.';
        if (mb_strlen($notes) > 500) $errors[] = 'Notes must be under 500 characters.';
        $when = DateTime::createFromFormat('Y-m-d\TH:i', $at);
        if (!$when) $errors[] = 'Enter a valid date and time.';
        if ($do === 'edit') { $own->execute([$sid, $u['id']]); if (!$own->fetch()) $errors[] = 'Symptom not found.'; }
        if (!$errors) {
            $nv = $notes !== '' ? $notes : null; $ts = $when->format('Y-m-d H:i:00');
            if ($do === 'edit') {
                $set = ['symptom_name = ?', "$SEV = ?", "$WHEN = ?"]; $v = [$name, $sev, $ts];
                if ($HN) { $set[] = 'notes = ?'; $v[] = $nv; }
                if ($mode === 'cycle') { $set[] = "$FK = ?"; $v[] = $cid; }
                $v[] = $sid;
                pdo()->prepare('UPDATE symptoms SET ' . implode(', ', $set) . ' WHERE symptom_id = ?')->execute($v);
                $_SESSION['msg'] = 'Symptom updated.';
            } else {
                $cols = ['symptom_name', $SEV, $WHEN]; $v = [$name, $sev, $ts];
                if ($HN) { $cols[] = 'notes'; $v[] = $nv; }
                if ($mode === 'cycle') { $cols[] = $FK; $v[] = $cid; }
                if ($UK) { $cols[] = $UK; $v[] = $u['id']; }
                pdo()->prepare('INSERT INTO symptoms (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')->execute($v);
                $_SESSION['msg'] = 'Symptom logged.';
            }
            header('Location: ' . url('symptoms.php')); exit;
        }
    }
    $q = $mode === 'cycle'
        ? pdo()->prepare("SELECT s.*, c.$CS AS cstart FROM symptoms s JOIN cycles c ON c.$PK = s.$FK WHERE c.user_id = ? ORDER BY s.$WHEN DESC")
        : pdo()->prepare("SELECT s.* FROM symptoms s WHERE s.user_id = ? ORDER BY s.$WHEN DESC");
    $q->execute([$u['id']]); $rows = $q->fetchAll();
} catch (PDOException | RuntimeException $ex) {
    error_log($ex->getMessage());
    $errors[] = 'Error: ' . $ex->getMessage();
}
$cyc = $mode === 'cycle';
require __DIR__ . '/../includes/header.php';
if (!empty($_SESSION['msg'])) { echo '<p class="msg">' . e($_SESSION['msg']) . '</p>'; unset($_SESSION['msg']); }
?>
<style>.page-head{display:flex;justify-content:space-between;align-items:center;gap:12px}.row-actions{display:flex;gap:8px;align-items:center}.row-actions form{margin:0}</style>
<div class="page-head"><h1>Symptoms</h1>
<?php if ($mode && (!$cyc || $cycles)): ?><button class="button" id="add-btn" type="button">+ Log symptom</button><?php endif ?></div>
<?php if ($cyc && !$cycles && !$errors): ?><p class="msg">Add a cycle first, then you can log symptoms for it. <a href="<?= url('cycles.php') ?>">Go to My cycles</a></p><?php endif ?>

<table><tr><th>When</th><th>Symptom</th><th>Severity</th><th>Notes</th><?php if ($cyc) echo '<th>Cycle started</th>'; ?><th>Actions</th></tr>
<?php if (!$rows) echo '<tr><td colspan="' . ($cyc ? 6 : 5) . '">Nothing logged yet.</td></tr>'; foreach ($rows as $s): ?>
<tr><td><?= e($s[$WHEN]) ?></td><td><?= e($s['symptom_name']) ?></td><td><span class="tag"><?= e($s[$SEV] ?? '') ?></span></td><td><?= e($s['notes'] ?? '') ?></td>
<?php if ($cyc) echo '<td>' . e($s['cstart']) . '</td>'; ?>
<td class="row-actions">
  <button type="button" class="button button-small button-ghost" data-edit="<?= e(json_encode(['id' => (int)$s['symptom_id'], 'c' => $cyc ? (int)$s[$FK] : 0, 'name' => $s['symptom_name'], 'sev' => (string)($s[$SEV] ?? ''), 'notes' => (string)($s['notes'] ?? ''), 'at' => date('Y-m-d\TH:i', strtotime($s[$WHEN]))])) ?>">Edit</button>
  <form method="post" onsubmit="return confirm('Delete this symptom?')">
    <input type="hidden" name="do" value="delete"><input type="hidden" name="symptom_id" value="<?= (int)$s['symptom_id'] ?>">
    <button class="button button-small button-danger">Delete</button>
  </form>
</td></tr><?php endforeach ?></table>

<dialog id="modal">
  <h2 id="modal-title">Log symptom</h2>
  <form method="post" id="symptom-form">
    <input type="hidden" name="do" value="add"><input type="hidden" name="symptom_id" value="0">
    <?php if ($cyc): ?><label for="cycle_id">Cycle</label>
    <select id="cycle_id" name="cycle_id"><?php foreach ($cycles as $c) echo '<option value="' . (int)$c['cid'] . '">Started ' . e($c['cstart']) . '</option>'; ?></select><?php endif ?>
    <label for="symptom_name">Symptom</label>
    <input id="symptom_name" name="symptom_name" list="common" maxlength="80" required placeholder="e.g. Cramps">
    <datalist id="common"><option>Cramps</option><option>Headache</option><option>Bloating</option><option>Mood swings</option><option>Fatigue</option><option>Backache</option><option>Acne</option><option>Nausea</option></datalist>
    <label for="severity">Severity</label>
    <select id="severity" name="severity"><?php foreach ($levels as $l) echo '<option>' . e($l) . '</option>'; ?></select>
    <label for="notes">Notes (optional)</label><textarea id="notes" name="notes" rows="2" maxlength="500"></textarea>
    <label for="when">When</label><input type="datetime-local" id="when" name="when" required>
    <p class="card-actions"><button class="button" type="submit">Save</button><button class="button button-ghost" type="button" id="close-btn">Cancel</button></p>
  </form>
</dialog>

<script>
const dlg = document.getElementById('modal'), f = document.getElementById('symptom-form').elements;
const now = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 16);
function openForm(mode, d) {
  f.do.value = mode; f.symptom_id.value = d ? d.id : 0;
  if (f.cycle_id && d && d.c) f.cycle_id.value = d.c;
  f.symptom_name.value = d ? d.name : ''; f.severity.selectedIndex = 0; if (d && d.sev) f.severity.value = d.sev;
  f.notes.value = d ? d.notes : ''; f.when.value = d && d.at ? d.at : now();
  document.getElementById('modal-title').textContent = mode === 'edit' ? 'Edit symptom' : 'Log symptom';
  dlg.showModal();
}
const add = document.getElementById('add-btn');
if (add) add.addEventListener('click', () => openForm('add', null));
document.getElementById('close-btn').addEventListener('click', () => dlg.close());
document.querySelectorAll('[data-edit]').forEach(b => b.addEventListener('click', () => openForm('edit', JSON.parse(b.dataset.edit))));
<?php if ($errors && $form): ?>openForm(<?= json_encode($form['do']) ?>, <?= json_encode($form, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);<?php endif ?>
</script>
<?php require __DIR__ . '/../includes/footer.php';