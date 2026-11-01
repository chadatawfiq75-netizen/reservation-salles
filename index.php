<?php
require __DIR__ . '/includes/init.php';
require_login();

// ---- Traitement : construction de la requête filtrée ----
$where = ['r.active = 1'];
$params = [];
$cap = (int)($_GET['capacity'] ?? 0);
if ($cap > 0) { $where[] = 'r.capacity >= ?'; $params[] = $cap; }
if (($_GET['building'] ?? '') !== '') { $where[] = 'r.building = ?'; $params[] = $_GET['building']; }
if (($_GET['floor'] ?? '') !== '') { $where[] = 'r.floor = ?'; $params[] = (int)$_GET['floor']; }
$selEq = array_map('intval', $_GET['eq'] ?? []);
foreach ($selEq as $eqId) {
    $where[] = 'EXISTS (SELECT 1 FROM room_equipments re WHERE re.room_id = r.id AND re.equipment_id = ?)';
    $params[] = $eqId;
}
$sql = "SELECT r.*, GROUP_CONCAT(eq.name SEPARATOR ',') AS equipments
        FROM rooms r
        LEFT JOIN room_equipments re ON re.room_id = r.id
        LEFT JOIN equipments eq ON eq.id = re.equipment_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY r.id ORDER BY r.building, r.floor, r.name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

$buildings = $pdo->query('SELECT DISTINCT building FROM rooms ORDER BY building')->fetchAll(PDO::FETCH_COLUMN);
$allEq = $pdo->query('SELECT * FROM equipments ORDER BY name')->fetchAll();

// ---- Affichage ----
$title = 'Catalogue des salles';
include __DIR__ . '/includes/header.php';
?>
<h2>Catalogue des salles</h2>
<form class="card filters" method="get">
  <div><label>Capacité min.</label><input type="number" min="1" name="capacity" value="<?= $cap ?: '' ?>"></div>
  <div><label>Bâtiment</label>
    <select name="building"><option value="">Tous</option>
      <?php foreach ($buildings as $b): ?>
        <option <?= ($_GET['building'] ?? '') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
      <?php endforeach; ?>
    </select></div>
  <div><label>Étage</label><input type="number" name="floor" value="<?= e($_GET['floor'] ?? '') ?>"></div>
  <div><label>Équipements</label>
    <?php foreach ($allEq as $eq): ?>
      <label style="font-weight:400;margin:2px 0"><input type="checkbox" name="eq[]" value="<?= $eq['id'] ?>"
        <?= in_array((int)$eq['id'], $selEq) ? 'checked' : '' ?>> <?= e($eq['name']) ?></label>
    <?php endforeach; ?></div>
  <div><button class="btn">Filtrer</button> <a class="btn gray" href="index.php">Réinitialiser</a></div>
</form>

<div class="grid">
<?php foreach ($rooms as $r): ?>
  <div class="card">
    <h3><?= e($r['name']) ?></h3>
    <p>👥 <?= (int)$r['capacity'] ?> places<br>📍 <?= e($r['building']) ?> — étage <?= (int)$r['floor'] ?></p>
    <p><?= e($r['description']) ?></p>
    <p><?php foreach (array_filter(explode(',', (string)$r['equipments'])) as $eqName): ?>
      <span class="tag"><?= e($eqName) ?></span><?php endforeach; ?></p>
    <a class="btn" href="reserve.php?room_id=<?= $r['id'] ?>">Réserver</a>
  </div>
<?php endforeach; ?>
<?php if (!$rooms): ?><p>Aucune salle ne correspond à vos critères.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
