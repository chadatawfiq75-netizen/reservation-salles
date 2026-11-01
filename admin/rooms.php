<?php
require __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo->prepare('UPDATE rooms SET active = 1 - active WHERE id=?')->execute([(int)$_POST['id']]);
    flash('success', 'Statut de la salle modifié.');
    header('Location: rooms.php'); exit;
}
$rooms = $pdo->query("SELECT r.*, GROUP_CONCAT(eq.name SEPARATOR ', ') AS equipments
    FROM rooms r LEFT JOIN room_equipments re ON re.room_id=r.id LEFT JOIN equipments eq ON eq.id=re.equipment_id
    GROUP BY r.id ORDER BY r.building, r.name")->fetchAll();

$title = 'Gestion des salles';
include __DIR__ . '/../includes/header.php';
?>
<h2>Gestion des salles <a class="btn" href="room_form.php">+ Ajouter</a></h2>
<div class="table-wrap"><table>
  <tr><th>Nom</th><th>Capacité</th><th>Lieu</th><th>Équipements</th><th>Statut</th><th>Actions</th></tr>
  <?php foreach ($rooms as $r): ?>
  <tr>
    <td><?= e($r['name']) ?></td>
    <td><?= (int)$r['capacity'] ?></td>
    <td><?= e($r['building']) ?> / étage <?= (int)$r['floor'] ?></td>
    <td><?= e($r['equipments']) ?></td>
    <td><?= $r['active'] ? 'Active' : 'Désactivée' ?></td>
    <td>
      <a class="btn gray" href="room_form.php?id=<?= $r['id'] ?>">Modifier</a>
      <form method="post" style="display:inline"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $r['id'] ?>">
        <button class="btn <?= $r['active'] ? 'danger' : 'green' ?>"><?= $r['active'] ? 'Désactiver' : 'Activer' ?></button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
