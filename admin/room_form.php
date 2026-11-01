<?php
require __DIR__ . '/../includes/init.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$room = ['name' => '', 'capacity' => '', 'building' => '', 'floor' => 0, 'description' => '', 'active' => 1];
$selected = [];
if ($id) {
    $s = $pdo->prepare('SELECT * FROM rooms WHERE id=?');
    $s->execute([$id]);
    $room = $s->fetch() ?: exit('Salle introuvable.');
    $s = $pdo->prepare('SELECT equipment_id FROM room_equipments WHERE room_id=?');
    $s->execute([$id]);
    $selected = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 0);
    $building = trim($_POST['building'] ?? '');
    $floor = (int)($_POST['floor'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    if ($name === '') $errors[] = 'Nom requis.';
    if ($capacity < 1) $errors[] = 'Capacité invalide.';
    if ($building === '') $errors[] = 'Bâtiment requis.';

    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE rooms SET name=?,capacity=?,building=?,floor=?,description=? WHERE id=?')
                ->execute([$name, $capacity, $building, $floor, $desc, $id]);
        } else {
            $pdo->prepare('INSERT INTO rooms(name,capacity,building,floor,description) VALUES(?,?,?,?,?)')
                ->execute([$name, $capacity, $building, $floor, $desc]);
            $id = (int)$pdo->lastInsertId();
        }
        // Nouveaux équipements saisis (séparés par des virgules)
        $ids = array_map('intval', $_POST['eq'] ?? []);
        foreach (explode(',', $_POST['new_eq'] ?? '') as $n) {
            $n = trim($n);
            if ($n === '') continue;
            $pdo->prepare('INSERT IGNORE INTO equipments(name) VALUES(?)')->execute([$n]);
            $g = $pdo->prepare('SELECT id FROM equipments WHERE name=?');
            $g->execute([$n]);
            $ids[] = (int)$g->fetchColumn();
        }
        $pdo->prepare('DELETE FROM room_equipments WHERE room_id=?')->execute([$id]);
        $ins = $pdo->prepare('INSERT IGNORE INTO room_equipments(room_id,equipment_id) VALUES(?,?)');
        foreach (array_unique($ids) as $eid) $ins->execute([$id, $eid]);

        flash('success', 'Salle enregistrée.');
        header('Location: rooms.php'); exit;
    }
    $room = array_merge($room, ['name' => $name, 'capacity' => $capacity, 'building' => $building, 'floor' => $floor, 'description' => $desc]);
    $selected = array_map('intval', $_POST['eq'] ?? []);
}
$allEq = $pdo->query('SELECT * FROM equipments ORDER BY name')->fetchAll();

$title = $id ? 'Modifier une salle' : 'Ajouter une salle';
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:560px;margin:auto">
  <h2><?= e($title) ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <label>Nom</label><input name="name" value="<?= e($room['name']) ?>" required>
    <label>Capacité</label><input type="number" min="1" name="capacity" value="<?= e($room['capacity']) ?>" required>
    <label>Bâtiment</label><input name="building" value="<?= e($room['building']) ?>" required>
    <label>Étage</label><input type="number" name="floor" value="<?= e($room['floor']) ?>">
    <label>Description</label><textarea name="description" rows="3"><?= e($room['description']) ?></textarea>
    <label>Équipements</label>
    <?php foreach ($allEq as $eq): ?>
      <label style="font-weight:400;margin:2px 0"><input type="checkbox" name="eq[]" value="<?= $eq['id'] ?>"
        <?= in_array((int)$eq['id'], $selected) ? 'checked' : '' ?>> <?= e($eq['name']) ?></label>
    <?php endforeach; ?>
    <label>Nouveaux équipements (séparés par des virgules)</label><input name="new_eq" placeholder="Écran 4K, Micro">
    <p><button class="btn">Enregistrer</button> <a class="btn gray" href="rooms.php">Annuler</a></p>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
