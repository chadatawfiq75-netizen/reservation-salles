<?php
require __DIR__ . '/includes/init.php';
require_login();

$date = $_GET['date'] ?? date('Y-m-d');
$dt = DateTime::createFromFormat('Y-m-d', $date) ?: new DateTime();
$date = $dt->format('Y-m-d');
$prev = (clone $dt)->modify('-1 day')->format('Y-m-d');
$next = (clone $dt)->modify('+1 day')->format('Y-m-d');

$rooms = $pdo->query('SELECT id, name, capacity, building FROM rooms WHERE active=1 ORDER BY building, name')->fetchAll();

$q = $pdo->prepare("SELECT room_id, start_time, end_time FROM reservations WHERE date=? AND status='confirmed'");
$q->execute([$date]);
$busy = [];
foreach ($q->fetchAll() as $r) $busy[$r['room_id']][] = $r;

$q = $pdo->prepare('SELECT room_id, start_time, end_time FROM blocks WHERE date=?');
$q->execute([$date]);
$maint = [];
foreach ($q->fetchAll() as $b) $maint[$b['room_id']][] = $b;

$title = 'Calendrier des salles';
include __DIR__ . '/includes/header.php';
?>
<h2>Calendrier des salles</h2>
<form method="get" class="cal-nav">
  <a class="btn gray" href="?date=<?= $prev ?>">◀</a>
  <input type="date" name="date" value="<?= e($date) ?>" onchange="this.form.submit()">
  <a class="btn gray" href="?date=<?= $next ?>">▶</a>
  <a class="btn gray" href="?date=<?= date('Y-m-d') ?>">Aujourd'hui</a>
</form>

<div class="table-wrap">
<table class="cal">
  <tr><th>Salle</th><?php for ($h = 8; $h < 20; $h++): ?><th><?= sprintf('%02d', $h) ?>h</th><?php endfor; ?></tr>
  <?php foreach ($rooms as $r): ?>
  <tr>
    <td><strong><?= e($r['name']) ?></strong><br><small><?= e($r['building']) ?> · <?= (int)$r['capacity'] ?> places</small></td>
    <?php for ($h = 8; $h < 20; $h++):
        $s = sprintf('%02d:00:00', $h);
        $e = sprintf('%02d:00:00', $h + 1);
        $class = 'free';
        foreach ($maint[$r['id']] ?? [] as $b) if ($b['start_time'] < $e && $b['end_time'] > $s) $class = 'maint';
        foreach ($busy[$r['id']] ?? [] as $x) if ($x['start_time'] < $e && $x['end_time'] > $s) $class = 'busy';
        $past = $date < date('Y-m-d') || ($date === date('Y-m-d') && $h <= (int)date('G'));
        if ($class === 'free' && $past) $class = 'past';
    ?>
      <td class="<?= $class ?>">
        <?php if ($class === 'free'): ?>
          <a class="slot" href="reserve.php?room_id=<?= $r['id'] ?>&date=<?= $date ?>">✓</a>
        <?php endif; ?>
      </td>
    <?php endfor; ?>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<p><span class="tag free">Libre</span> <span class="tag busy">Réservée</span> <span class="tag maint">Maintenance</span> <span class="tag past">Passé</span></p>
<?php include __DIR__ . '/includes/footer.php'; ?>