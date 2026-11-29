<?php
require __DIR__ . '/includes/init.php';
require_login();

$roomId = (int)($_GET['room_id'] ?? $_POST['room_id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM rooms WHERE id=? AND active=1');
$s->execute([$roomId]);
$room = $s->fetch();
if (!$room) { http_response_code(404); exit('Salle introuvable.'); }
$eq = $pdo->prepare('SELECT e.name FROM equipments e JOIN room_equipments re ON re.equipment_id = e.id WHERE re.room_id = ?');
$eq->execute([$roomId]);
$equipments = $eq->fetchAll(PDO::FETCH_COLUMN);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $date = $_POST['date'] ?? ''; $start = $_POST['start'] ?? ''; $end = $_POST['end'] ?? '';
    $errors = validate_slot($date, $start, $end);
    if (!$errors) {
        try {
            // Transaction + verrou sur la salle : empêche deux réservations simultanées sur le même créneau
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM rooms WHERE id=? FOR UPDATE')->execute([$roomId]);
            $msg = is_available($pdo, $roomId, $date, $start, $end);
            if ($msg) {
                $pdo->rollBack();
                $errors[] = $msg;
            } else {
                $pdo->prepare('INSERT INTO reservations(user_id,room_id,date,start_time,end_time) VALUES(?,?,?,?,?)')
                    ->execute([$_SESSION['user']['id'], $roomId, $date, $start, $end]);
                $pdo->commit();
                send_confirmation($_SESSION['user']['email'], $room['name'], $date, $start, $end);
                flash('success', 'Réservation confirmée ! (e-mail de confirmation simulé)');
                header('Location: my_reservations.php'); exit;
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Erreur serveur, réessayez.';
        }
    }
}
$title = 'Réserver ' . $room['name'];
include __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:520px;margin:auto">
  <h2>Réserver : <?= e($room['name']) ?></h2>
  <p>📍 <?= e($room['building']) ?> — étage <?= (int)$room['floor'] ?> · 👥 <?= (int)$room['capacity'] ?> places</p>
  <p><?php foreach ($equipments as $n): ?><span class="tag"><?= e($n) ?></span><?php endforeach; ?></p>
  <form method="post" id="resForm">
    <?= csrf_field() ?>
    <input type="hidden" name="room_id" value="<?= $roomId ?>">
    <label>Date</label><input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['date'] ?? $_GET['date'] ??'') ?>" required>
    <label>Heure de début</label><input id="start" type="time" name="start" min="08:00" max="20:00" value="<?= e($_POST['start'] ?? '') ?>" required>
    <label>Durée</label>
<select id="duree">
  <option value="">-- Choisir --</option>
  <option value="30">30 min</option>
  <option value="60">1h</option>
  <option value="90">1h30</option>
  <option value="120">2h</option>
  <option value="180">3h</option>
  <option value="240">4h</option>
</select>
    <label>Heure de fin</label><input id="end" type="time" name="end" min="08:00" max="20:00" value="<?= e($_POST['end'] ?? '') ?>" required>
    <div id="availability"></div>
    <p><button class="btn green">Confirmer la réservation</button> <a class="btn gray" href="index.php">Retour</a></p>
  </form>
</div>
<h3>Disponibilités du jour</h3>
<div id="timeline"><p>Choisissez une date pour voir les créneaux.</p></div>
<p><span class="tag free">Libre</span> <span class="tag busy">Réservée</span> <span class="tag maint">Maintenance</span></p>
<script>
(function () {
  const start = document.getElementById('start');
  const end   = document.getElementById('end');
  const duree = document.getElementById('duree');

  function calcFin() {
    if (!start.value || !duree.value) return;
    const [h, m] = start.value.split(':').map(Number);
    const total = h * 60 + m + parseInt(duree.value, 10);
    if (total >= 24 * 60) {
      alert("La réservation dépasse minuit.");
      return;
    }
    end.value = String(Math.floor(total / 60)).padStart(2, '0') + ':' +
                String(total % 60).padStart(2, '0');
    // relance la vérification de disponibilité
    end.dispatchEvent(new Event('input',  { bubbles: true }));
    end.dispatchEvent(new Event('change', { bubbles: true }));
  }

  start.addEventListener('change', calcFin);
  duree.addEventListener('change', calcFin);
  end.addEventListener('change', () => { duree.value = ''; }); // fin modifiée à la main
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
