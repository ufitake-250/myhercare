<?php
require __DIR__ . '/../includes/auth.php'; require_once __DIR__ . '/../config/database.php';
$u = need_login(); $app = true; $title = 'Dashboard'; $errors = [];
$cy = []; $ns = null; $nr = 0; $up = []; $p = null;

try {
    // Real column names of YOUR cycles table (names come from MySQL, not from the user).
    $cc = array_column(pdo()->query('SHOW COLUMNS FROM cycles')->fetchAll(), 'Field');
    $pick = fn(array $n, array $have) => current(array_intersect($n, $have)) ?: null;
    $CS = $pick(['period_start', 'start_date'], $cc); $CE = $pick(['period_end', 'end_date'], $cc); $PK = $pick(['cycle_id', 'cycles_id', 'cycleid', 'id'], $cc);
    if (!$CS) throw new RuntimeException('Your cycles table has no start-date column. Columns: ' . implode(', ', $cc));
    $q = pdo()->prepare("SELECT $CS AS s, " . ($CE ? $CE : 'NULL') . " AS e FROM cycles WHERE user_id = ? ORDER BY $CS DESC");
    $q->execute([$u['id']]); $cy = $q->fetchAll();

    if ($cy) {
        $gaps = []; $lens = [];
        for ($i = 0; $i < count($cy) - 1; $i++) {
            $g = (new DateTime($cy[$i + 1]['s']))->diff(new DateTime($cy[$i]['s']))->days;
            if ($g >= 15 && $g <= 60) $gaps[] = $g;
        }
        foreach ($cy as $c) if ($c['e']) $lens[] = (new DateTime($c['s']))->diff(new DateTime($c['e']))->days + 1;
        $len = $gaps ? (int)round(array_sum($gaps) / count($gaps)) : 28;      // average cycle length
        $per = $lens ? (int)round(array_sum($lens) / count($lens)) : 5;       // average period length
        $today = new DateTime('today'); $s0 = new DateTime($cy[0]['s']);
        $day = max(1, $s0 > $today ? 1 : $s0->diff($today)->days + 1);        // today's day in the cycle
        $pd = $cy[0]['e'] ? (new DateTime($cy[0]['s']))->diff(new DateTime($cy[0]['e']))->days + 1 : $per;
        $ov = max($pd + 1, $len - 14); $fs = max($pd + 1, $ov - 5); $fe = $ov + 1;
        $dayOn = fn(int $d) => (clone $s0)->modify('+' . ($d - 1) . ' days');
        $next = (clone $s0)->modify("+$len days"); $left = (int)$today->diff($next)->format('%r%a');
        $kind = function (int $d) use ($pd, $fs, $ov, $fe) {
            if ($d <= $pd) return 'period'; if ($d == $ov) return 'ovulation';
            if ($d >= $fs && $d <= $fe) return 'fertile'; return $d < $fs ? 'follicular' : 'luteal';
        };
        $names = ['period' => 'Period', 'ovulation' => 'Ovulation day', 'fertile' => 'Fertile window', 'follicular' => 'Follicular phase', 'luteal' => 'Luteal phase'];
        $p = compact('len', 'per', 'day', 'pd', 'ov', 'fs', 'fe', 'next', 'left') + ['span' => max($len, $day), 'pct' => min(100, $day / $len * 100)];
    }
    // Symptom count: works whether symptoms are linked to the user or to a cycle.
    try {
        $sc = array_column(pdo()->query('SHOW COLUMNS FROM symptoms')->fetchAll(), 'Field');
        $FK = $pick(['cycle_id', 'cycles_id', 'cycleid'], $sc);
        if (in_array('user_id', $sc, true)) { $x = pdo()->prepare('SELECT COUNT(*) FROM symptoms WHERE user_id = ?'); }
        elseif ($FK && $PK) { $x = pdo()->prepare("SELECT COUNT(*) FROM symptoms s JOIN cycles c ON c.$PK = s.$FK WHERE c.user_id = ?"); }
        if (isset($x)) { $x->execute([$u['id']]); $ns = (int)$x->fetchColumn(); }
    } catch (PDOException $ex) { $ns = null; }
    // Upcoming reminders.
    try {
        $x = pdo()->prepare('SELECT title, reminder_date, reminder_time FROM reminders WHERE user_id = ? AND reminder_date >= CURDATE() ORDER BY reminder_date, reminder_time');
        $x->execute([$u['id']]); $all = $x->fetchAll(); $nr = count($all); $up = array_slice($all, 0, 3);
    } catch (PDOException $ex) { $nr = 0; }
} catch (PDOException | RuntimeException $ex) {
    error_log($ex->getMessage());
    $errors[] = 'Error: ' . $ex->getMessage();
}
require __DIR__ . '/../includes/header.php'; ?>
<style>
.ringbox{display:flex;gap:28px;align-items:center;flex-wrap:wrap}.ring{width:170px;height:170px}
.trk,.bar{fill:none;stroke-width:10}.trk{stroke:var(--lavender-soft)}.bar{stroke:var(--pink);stroke-linecap:round}
.big{font-size:20px;font-weight:800;fill:var(--pink-dark)}.sm{font-size:9px;fill:var(--ink)}
.dots{display:flex;flex-wrap:wrap;gap:6px;margin:14px 0}.dot{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;font-size:.75rem;font-weight:700;background:var(--lavender-soft);color:var(--ink)}
.dot.period{background:var(--pink);color:#fff}.dot.fertile{background:var(--lavender);color:#fff}.dot.ovulation{background:var(--pink-dark);color:#fff}.dot.follicular,.dot.luteal{background:#f5f3ff}
.dot.today{outline:3px solid var(--ink);outline-offset:2px}.legend{display:flex;gap:14px;flex-wrap:wrap;font-size:.85rem}.legend i{display:inline-block;width:12px;height:12px;border-radius:50%;margin-right:5px}
</style>
<h1>Hello, <?= e($u['name']) ?></h1>
<?php if ($p): ?>
<div class="card ringbox">
  <svg class="ring" viewBox="0 0 120 120" role="img" aria-label="Cycle day <?= $p['day'] ?> of <?= $p['len'] ?>"><circle cx="60" cy="60" r="54" class="trk"/>
    <circle cx="60" cy="60" r="54" class="bar" stroke-dasharray="<?= round($p['pct'] * 3.393, 1) ?> 340" transform="rotate(-90 60 60)"/>
    <text x="60" y="60" text-anchor="middle" class="big">Day <?= $p['day'] ?></text><text x="60" y="76" text-anchor="middle" class="sm">of about <?= $p['len'] ?></text></svg>
  <div>
    <span class="eyebrow"><?= e($names[$kind($p['day'])]) ?></span>
    <h2><?= $p['left'] > 0 ? 'Next period in ' . $p['left'] . ' day' . ($p['left'] == 1 ? '' : 's') : ($p['left'] == 0 ? 'Your period is expected today' : 'Period is ' . abs($p['left']) . ' day' . (abs($p['left']) == 1 ? '' : 's') . ' late') ?></h2>
    <p>Last period started <b><?= $s0->format('D, j M') ?></b> · Next expected <b><?= $p['next']->format('D, j M') ?></b></p>
    <p>Fertile window <b><?= $dayOn($p['fs'])->format('j M') ?> – <?= $dayOn($p['fe'])->format('j M') ?></b> · Ovulation about <b><?= $dayOn($p['ov'])->format('j M') ?></b></p>
    <a class="button" href="<?= url('cycles.php') ?>">Log a period</a>
  </div>
</div>
<div class="card" style="margin-top:16px"><h3>Your cycle, day by day</h3>
  <div class="dots"><?php for ($d = 1; $d <= $p['span']; $d++): ?><span class="dot <?= $kind($d) ?><?= $d == $p['day'] ? ' today' : '' ?>" title="Day <?= $d ?> · <?= e($dayOn($d)->format('j M')) ?> · <?= e($names[$kind($d)]) ?>"><?= $d ?></span><?php endfor ?></div>
  <div class="legend"><span><i style="background:var(--pink)"></i>Period</span><span><i style="background:var(--lavender)"></i>Fertile window</span><span><i style="background:var(--pink-dark)"></i>Ovulation</span><span><i style="background:#f5f3ff;border:1px solid var(--lavender-soft)"></i>Other days</span><span><i style="outline:2px solid var(--ink)"></i>Today</span></div>
</div>
<?php elseif (!$errors): ?>
<div class="card"><h2>Let's get started</h2><p>Add your last period and this page will count your cycle days and predict your next period.</p><a class="button" href="<?= url('cycles.php') ?>">Add a period</a></div>
<?php endif ?>

<div class="card-grid stats">
  <article class="card"><h3><?= $p['len'] ?? '–' ?><?= $p ? ' days' : '' ?></h3><p>Average cycle</p></article>
  <article class="card"><h3><?= $p['per'] ?? '–' ?><?= $p ? ' days' : '' ?></h3><p>Average period</p></article>
  <article class="card"><h3><?= count($cy) ?></h3><p>Cycles tracked</p></article>
  <article class="card"><h3><?= $ns === null ? '–' : $ns ?></h3><p>Symptoms logged</p></article>
  <article class="card"><h3><?= $nr ?></h3><p>Upcoming reminders</p></article>
</div>
<?php if ($up): ?><h2>Coming up</h2><?php foreach ($up as $r): ?>
<p><span class="tag"><?= e($r['reminder_date']) ?><?= $r['reminder_time'] ? ' ' . e(substr($r['reminder_time'], 0, 5)) : '' ?></span> <?= e($r['title']) ?></p><?php endforeach ?><?php endif ?>
<?php require __DIR__ . '/../includes/footer.php';
