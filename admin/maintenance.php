<?php
require __DIR__ . '/../includes/init.php';
require_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['delete'])) {
        $pdo->prepare('DELETE FROM blocks WHERE id=?')->execute([(int)$_POST['delete']]);
        flash('success', 'Blocage supprimé.');
        header('Location: maintenance.php'); exit;
    }
    $roomId = (int)$_POST['room_id'];
    $date = $_POST['date'] ?? ''; $start = $_POST['start'] ?? ''; $end = $_POST['end'] ?? '';
    $reason = trim($_POST['reason'] ?? '') ?: 'Maintenance';
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) $errors[] = 'Date invalide.';
    if ($start === '' || $end === '' || $start >= $end) $errors[] = 'Plage horaire invalide.';
    if (!$errors) {
        $pdo->prepare('INSERT INTO blocks(room_id,date,start_time,end_time,reason) VALUES(?,?,?,?,?)')
            ->execute([$roomId, $date, $start, $end, $reason]);
        $n = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE room_id=? AND date=? AND status='confirmed' AND start_time<? AND end_time>?");
        $n->execute([$roomId, $date, $end, $start]);
        flash('success', 'Créneau bloqué.' . ($n->fetchColumn() > 0 ? ' ⚠ Des réservations existantes chevauchent cette plage.' : ''));
        header('Location: maintenance.php'); exit;
    }
}
$rooms = $pdo->query('SELECT id,name FROM rooms ORDER BY name')->fetchAll();
$blocks = $pdo->query("SELECT b.*, r.name AS room_name FROM blocks b JOIN rooms r ON r.id=b.room_id
    ORDER BY b.date DESC, b.start_time")->fetchAll();

$title = 'Maintenance';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <h2>Bloquer une salle (maintenance)</h2>
  <form method="post" class="filters">
    <?= csrf_field() ?>
    <div><label>Salle</label><select name="room_id">
      <?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label>Date</label><input type="date" name="date" required></div>
    <div><label>Début</label><input type="time" name="start" required></div>
    <div><label>Fin</label><input type="time" name="end" required></div>
    <div><label>Motif</label><input name="reason" placeholder="Maintenance technique"></div>
    <div><button class="btn">Bloquer</button></div>
  </form>
</div>
<div class="table-wrap"><table>
  <tr><th>Salle</th><th>Date</th><th>Horaire</th><th>Motif</th><th></th></tr>
  <?php foreach ($blocks as $b): ?>
  <tr>
    <td><?= e($b['room_name']) ?></td><td><?= e($b['date']) ?></td>
    <td><?= substr($b['start_time'], 0, 5) ?> – <?= substr($b['end_time'], 0, 5) ?></td>
    <td><?= e($b['reason']) ?></td>
    <td><form method="post"><?= csrf_field() ?><button class="btn danger" name="delete" value="<?= $b['id'] ?>">Supprimer</button></form></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$blocks): ?><tr><td colspan="5">Aucun blocage.</td></tr><?php endif; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
