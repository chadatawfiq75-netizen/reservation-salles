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
<div class="hero"><h1>Trouvez et réservez votre espace</h1><p>Salles de réunion, open spaces, bureaux partagés et plus encore.</p></div>

<form class="filter-bar" method="get">
  <div class="filter-row">
    <div><label>👥 Capacité min.</label><input type="number" min="1" name="capacity" value="<?= $cap ?: '' ?>" placeholder="Ex : 10"></div>
    <div><label>🏢 Bâtiment</label>
      <select name="building"><option value="">Tous</option>
        <?php foreach ($buildings as $b): ?>
          <option <?= ($_GET['building'] ?? '') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label>⬆️ Étage</label><input type="number" name="floor" value="<?= e($_GET['floor'] ?? '') ?>" placeholder="Tous"></div>
  </div>
  <label>🛠️ Équipements</label>
  <div class="chips">
    <?php foreach ($allEq as $eq): ?>
      <label class="chip"><input type="checkbox" name="eq[]" value="<?= $eq['id'] ?>" <?= in_array((int)$eq['id'], $selEq) ? 'checked' : '' ?>><span><?= e($eq['name']) ?></span></label>
    <?php endforeach; ?>
  </div>
  <div class="filter-actions"><button class="btn">🔍 Filtrer</button> <a class="btn gray" href="index.php">Réinitialiser</a></div>
</form>

<p class="count"><?= count($rooms) ?> salle(s) trouvée(s)</p>
<div class="grid">
<?php foreach ($rooms as $r): ?>
  <div class="card room-card">
    <div class="room-top"><h3><?= e($r['name']) ?></h3><span class="cap">👥 <?= (int)$r['capacity'] ?></span></div>
    <p class="room-loc">📍 <?= e($r['building']) ?> · étage <?= (int)$r['floor'] ?></p>
    <p class="room-desc"><?= e($r['description']) ?></p>
    <p><?php foreach (array_filter(explode(',', (string)$r['equipments'])) as $eqName): ?><span class="tag"><?= e($eqName) ?></span><?php endforeach; ?></p>
    <a class="btn" href="reserve.php?room_id=<?= $r['id'] ?>">Réserver</a>
  </div>
<?php endforeach; ?>
<?php if (!$rooms): ?><p>Aucune salle ne correspond à vos critères.</p><?php endif; ?>
</div>