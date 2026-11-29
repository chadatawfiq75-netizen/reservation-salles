<?php
require __DIR__ . '/../includes/init.php';
require_admin();

$users = $pdo->query("SELECT u.id, u.name, u.email, u.role, u.created_at,
        COUNT(x.id) AS nb_reservations
    FROM users u
    LEFT JOIN reservations x ON x.user_id = u.id AND x.status='confirmed'
    GROUP BY u.id
    ORDER BY u.created_at DESC")->fetchAll();

$title = 'Utilisateurs';
include __DIR__ . '/../includes/header.php';
?>
<h2>Utilisateurs inscrits (<?= count($users) ?>)</h2>
<div class="table-wrap"><table>
  <tr><th>#</th><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Inscrit le</th><th>Réservations</th></tr>
  <?php foreach ($users as $u): ?>
  <tr>
    <td><?= (int)$u['id'] ?></td>
    <td><?= e($u['name']) ?></td>
    <td><?= e($u['email']) ?></td>
    <td><?= e($u['role']) ?></td>
    <td><?= e($u['created_at']) ?></td>
    <td><?= (int)$u['nb_reservations'] ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>