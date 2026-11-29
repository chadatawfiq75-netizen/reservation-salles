<?php
require __DIR__ . '/../includes/init.php';
require_admin();

function res_status(array $x): string {
    if ($x['status'] === 'cancelled') return 'Annulée';
    return strtotime($x['date'] . ' ' . $x['end_time']) > time() ? 'À venir' : 'Passée';
}

$rows = $pdo->query("SELECT x.id, x.date, x.start_time, x.end_time, x.status,
        TIME_FORMAT(TIMEDIFF(x.end_time, x.start_time), '%H:%i') AS duree,
        u.name AS user_name, u.email, r.name AS room_name
    FROM reservations x
    JOIN users u ON u.id = x.user_id
    JOIN rooms r ON r.id = x.room_id
    ORDER BY x.date DESC, x.start_time DESC")->fetchAll();

$f = $_GET['f'] ?? 'all';
$map = ['avenir' => 'À venir', 'passee' => 'Passée', 'annulee' => 'Annulée'];

$title = 'Toutes les réservations';
include __DIR__ . '/../includes/header.php';
?>
<h2>Toutes les réservations (<?= count($rows) ?>)</h2>
<p>
  <a class="btn <?= $f === 'all' ? '' : 'gray' ?>" href="?f=all">Toutes</a>
  <a class="btn <?= $f === 'avenir' ? '' : 'gray' ?>" href="?f=avenir">À venir</a>
  <a class="btn <?= $f === 'passee' ? '' : 'gray' ?>" href="?f=passee">Passées</a>
  <a class="btn <?= $f === 'annulee' ? '' : 'gray' ?>" href="?f=annulee">Annulées</a>
</p>
<div class="table-wrap"><table>
  <tr><th>#</th><th>Utilisateur</th><th>Salle</th><th>Date</th><th>Horaire</th><th>Durée</th><th>Statut</th></tr>
  <?php foreach ($rows as $x):
      $st = res_status($x);
      if (isset($map[$f]) && $map[$f] !== $st) continue; ?>
  <tr>
    <td><?= (int)$x['id'] ?></td>
    <td><?= e($x['user_name']) ?><br><small><?= e($x['email']) ?></small></td>
    <td><?= e($x['room_name']) ?></td>
    <td><?= e($x['date']) ?></td>
    <td><?= substr($x['start_time'], 0, 5) ?> – <?= substr($x['end_time'], 0, 5) ?></td>
    <td><?= e($x['duree']) ?></td>
    <td><?= e($st) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>