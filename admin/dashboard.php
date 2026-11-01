<?php
require __DIR__ . '/../includes/init.php';
require_admin();

// ---------- Statistiques (30 derniers jours) ----------
$from = date('Y-m-d', strtotime('-29 days'));
$to = date('Y-m-d');
$st = $pdo->prepare("SELECT COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(end_time,start_time)))/3600,0)
    FROM reservations WHERE status='confirmed' AND date BETWEEN ? AND ?");
$st->execute([$from, $to]);
$bookedHours = (float)$st->fetchColumn();
$activeRooms = (int)$pdo->query('SELECT COUNT(*) FROM rooms WHERE active=1')->fetchColumn();
$availableHours = $activeRooms * 12 * 30;   // créneau 08h-20h = 12h/jour
$rate = $availableHours ? round($bookedHours / $availableHours * 100, 1) : 0;
$top = $pdo->query("SELECT r.name, COUNT(*) AS n FROM reservations x JOIN rooms r ON r.id=x.room_id
    WHERE x.status='confirmed' GROUP BY r.id ORDER BY n DESC LIMIT 5")->fetchAll();

// ---------- Calendrier ----------
$view = ($_GET['view'] ?? 'day') === 'week' ? 'week' : 'day';
$date = $_GET['date'] ?? date('Y-m-d');
$dt = DateTime::createFromFormat('Y-m-d', $date) ?: new DateTime();
$date = $dt->format('Y-m-d');

if ($view === 'week') {
    $monday = (clone $dt)->modify('monday this week');
    $days = [];
    for ($i = 0; $i < 7; $i++) $days[] = (clone $monday)->modify("+$i day")->format('Y-m-d');
    $rangeFrom = $days[0]; $rangeTo = $days[6];
    $prev = (clone $dt)->modify('-7 day')->format('Y-m-d');
    $next = (clone $dt)->modify('+7 day')->format('Y-m-d');
} else {
    $rangeFrom = $rangeTo = $date;
    $prev = (clone $dt)->modify('-1 day')->format('Y-m-d');
    $next = (clone $dt)->modify('+1 day')->format('Y-m-d');
}
$rooms = $pdo->query('SELECT id,name FROM rooms WHERE active=1 ORDER BY name')->fetchAll();

$q = $pdo->prepare("SELECT x.*, u.name AS user_name FROM reservations x JOIN users u ON u.id=x.user_id
    WHERE x.status='confirmed' AND x.date BETWEEN ? AND ? ORDER BY x.start_time");
$q->execute([$rangeFrom, $rangeTo]);
$res = [];
foreach ($q->fetchAll() as $r) $res[$r['room_id']][$r['date']][] = $r;

$q = $pdo->prepare('SELECT * FROM blocks WHERE date BETWEEN ? AND ? ORDER BY start_time');
$q->execute([$rangeFrom, $rangeTo]);
$blk = [];
foreach ($q->fetchAll() as $b) $blk[$b['room_id']][$b['date']][] = $b;

$title = 'Dashboard admin';
include __DIR__ . '/../includes/header.php';
?>
<h2>Tableau de bord</h2>
<div class="grid">
  <div class="card"><div>Taux d'occupation (30 j)</div><div class="stat"><?= $rate ?> %</div></div>
  <div class="card"><div>Heures réservées (30 j)</div><div class="stat"><?= round($bookedHours, 1) ?> h</div></div>
  <div class="card"><div>Salles les plus demandées</div>
    <ol><?php foreach ($top as $t): ?><li><?= e($t['name']) ?> (<?= (int)$t['n'] ?>)</li><?php endforeach; ?>
    <?php if (!$top): ?><li>—</li><?php endif; ?></ol></div>
</div>

<h2>Calendrier d'occupation</h2>
<p>
  <a class="btn <?= $view === 'day' ? '' : 'gray' ?>" href="?view=day&date=<?= $date ?>">Jour</a>
  <a class="btn <?= $view === 'week' ? '' : 'gray' ?>" href="?view=week&date=<?= $date ?>">Semaine</a>
  &nbsp;<a class="btn gray" href="?view=<?= $view ?>&date=<?= $prev ?>">◀</a>
  <strong><?= $view === 'week' ? e($rangeFrom . ' → ' . $rangeTo) : e($date) ?></strong>
  <a class="btn gray" href="?view=<?= $view ?>&date=<?= $next ?>">▶</a>
</p>

<div class="table-wrap">
<?php if ($view === 'day'): ?>
<table>
  <tr><th>Salle</th><?php for ($h = 8; $h < 20; $h++): ?><th><?= sprintf('%02d', $h) ?>h</th><?php endfor; ?></tr>
  <?php foreach ($rooms as $r): ?>
  <tr><td><?= e($r['name']) ?></td>
    <?php for ($h = 8; $h < 20; $h++):
        $s = sprintf('%02d:00:00', $h); $e = sprintf('%02d:00:00', $h + 1);
        $class = 'free'; $tip = '';
        foreach ($blk[$r['id']][$date] ?? [] as $b) if ($b['start_time'] < $e && $b['end_time'] > $s) { $class = 'maint'; $tip = $b['reason']; }
        foreach ($res[$r['id']][$date] ?? [] as $x) if ($x['start_time'] < $e && $x['end_time'] > $s) { $class = 'busy'; $tip = $x['user_name']; }
    ?><td class="<?= $class ?>" title="<?= e($tip) ?>"></td><?php endfor; ?>
  </tr>
  <?php endforeach; ?>
</table>
<p><span class="tag free">Libre</span> <span class="tag busy">Réservée</span> <span class="tag maint">Maintenance</span></p>
<?php else: ?>
<table>
  <tr><th>Salle</th><?php foreach ($days as $d): ?><th><?= e(date('D d/m', strtotime($d))) ?></th><?php endforeach; ?></tr>
  <?php foreach ($rooms as $r): ?>
  <tr><td><?= e($r['name']) ?></td>
    <?php foreach ($days as $d): ?><td>
      <?php foreach ($res[$r['id']][$d] ?? [] as $x): ?>
        <div class="busy tag"><?= substr($x['start_time'], 0, 5) ?>-<?= substr($x['end_time'], 0, 5) ?> <?= e($x['user_name']) ?></div>
      <?php endforeach; ?>
      <?php foreach ($blk[$r['id']][$d] ?? [] as $b): ?>
        <div class="maint tag">🔧 <?= substr($b['start_time'], 0, 5) ?>-<?= substr($b['end_time'], 0, 5) ?></div>
      <?php endforeach; ?>
    </td><?php endforeach; ?>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
