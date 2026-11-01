<?php
require __DIR__ . '/includes/init.php';
require_login();
$uid = $_SESSION['user']['id'];
const CANCEL_LIMIT_HOURS = 2; // règle d'entreprise : annulation jusqu'à 2h avant le début

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare("SELECT * FROM reservations WHERE id=? AND user_id=? AND status='confirmed'");
    $s->execute([(int)$_POST['id'], $uid]);
    $r = $s->fetch();
    if (!$r) {
        flash('error', 'Réservation introuvable.');
    } elseif (strtotime($r['date'] . ' ' . $r['start_time']) - time() < CANCEL_LIMIT_HOURS * 3600) {
        flash('error', 'Annulation impossible moins de ' . CANCEL_LIMIT_HOURS . 'h avant le début.');
    } else {
        $pdo->prepare("UPDATE reservations SET status='cancelled' WHERE id=?")->execute([$r['id']]);
        flash('success', 'Réservation annulée.');
    }
    header('Location: my_reservations.php'); exit;
}

$q = $pdo->prepare("SELECT x.*, r.name AS room_name, r.building FROM reservations x
    JOIN rooms r ON r.id = x.room_id WHERE x.user_id=? ORDER BY x.date DESC, x.start_time DESC");
$q->execute([$uid]);
$upcoming = []; $past = [];
foreach ($q->fetchAll() as $row) {
    $isFuture = $row['status'] === 'confirmed' && strtotime($row['date'] . ' ' . $row['end_time']) > time();
    if ($isFuture) $upcoming[] = $row; else $past[] = $row;
}
$upcoming = array_reverse($upcoming);

$title = 'Mes réservations';
include __DIR__ . '/includes/header.php';

function render_table(array $rows, bool $cancellable) { ?>
  <div class="table-wrap"><table>
    <tr><th>Salle</th><th>Date</th><th>Horaire</th><th>Statut</th><?= $cancellable ? '<th></th>' : '' ?></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['room_name']) ?> <small>(<?= e($r['building']) ?>)</small></td>
      <td><?= e($r['date']) ?></td>
      <td><?= substr($r['start_time'], 0, 5) ?> – <?= substr($r['end_time'], 0, 5) ?></td>
      <td><?= $r['status'] === 'cancelled' ? 'Annulée' : 'Confirmée' ?></td>
      <?php if ($cancellable): ?>
      <td><form method="post" onsubmit="return confirm('Annuler cette réservation ?')">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
        <button class="btn danger">Annuler</button></form></td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5">Aucune réservation.</td></tr><?php endif; ?>
  </table></div>
<?php } ?>

<h2>À venir</h2>
<?php render_table($upcoming, true); ?>
<h2 style="margin-top:28px">Passées / annulées</h2>
<?php render_table($past, false); ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
