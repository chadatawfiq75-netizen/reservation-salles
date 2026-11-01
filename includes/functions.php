<?php
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function is_logged() { return isset($_SESSION['user']); }
function is_admin()  { return is_logged() && $_SESSION['user']['role'] === 'admin'; }

function require_login() {
    if (!is_logged()) { header('Location: ' . BASE . 'login.php'); exit; }
}
function require_admin() {
    require_login();
    if (!is_admin()) { http_response_code(403); exit('Accès réservé aux administrateurs.'); }
}

function flash($type, $msg) { $_SESSION['flash'][] = [$type, $msg]; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); exit('Jeton CSRF invalide.');
    }
}

/**
 * Retourne null si la salle est libre, sinon un message d'erreur.
 * Deux créneaux se chevauchent si : début_existant < fin_demandée ET fin_existante > début_demandé.
 */
function is_available(PDO $pdo, int $roomId, string $date, string $start, string $end): ?string {
    $q = $pdo->prepare("SELECT COUNT(*) FROM reservations
        WHERE room_id=? AND date=? AND status='confirmed' AND start_time < ? AND end_time > ?");
    $q->execute([$roomId, $date, $end, $start]);
    if ($q->fetchColumn() > 0) return 'Cette salle est déjà réservée sur ce créneau.';

    $q = $pdo->prepare("SELECT reason FROM blocks
        WHERE room_id=? AND date=? AND start_time < ? AND end_time > ? LIMIT 1");
    $q->execute([$roomId, $date, $end, $start]);
    if ($r = $q->fetch()) return 'Salle indisponible (' . $r['reason'] . ').';
    return null;
}

/** Valide date / heures. Retourne la liste des erreurs. */
function validate_slot(string $date, string $start, string $end): array {
    $errors = [];
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) { $errors[] = 'Date invalide.'; return $errors; }
    if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) {
        $errors[] = 'Heures invalides.'; return $errors;
    }
    if ($date < date('Y-m-d')) $errors[] = 'La date ne peut pas être dans le passé.';
    if ($start >= $end) $errors[] = "L'heure de fin doit être après l'heure de début.";
    if ($date === date('Y-m-d') && $start <= date('H:i')) $errors[] = 'Le créneau est déjà commencé.';
    if ($start < '08:00' || $end > '20:00') $errors[] = 'Réservations possibles entre 08:00 et 20:00.';
    return $errors;
}

/** Simulation d'e-mail de confirmation (bonus) : écrit dans logs/mails.log */
function send_confirmation(string $to, string $room, string $date, string $start, string $end) {
    $line = sprintf("[%s] À: %s | Réservation confirmée : %s le %s de %s à %s\n",
        date('Y-m-d H:i:s'), $to, $room, $date, $start, $end);
    file_put_contents(__DIR__ . '/../logs/mails.log', $line, FILE_APPEND);
}
