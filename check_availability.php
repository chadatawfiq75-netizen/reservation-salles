<?php
require __DIR__ . '/includes/init.php';
require_login();
header('Content-Type: application/json; charset=utf-8');
$date = $_GET['date'] ?? ''; $start = $_GET['start'] ?? ''; $end = $_GET['end'] ?? '';
$errs = validate_slot($date, $start, $end);
if ($errs) { echo json_encode(['available' => false, 'message' => $errs[0]]); exit; }
$msg = is_available($pdo, (int)($_GET['room_id'] ?? 0), $date, $start, $end);
echo json_encode(['available' => $msg === null, 'message' => $msg ?? '✅ Créneau disponible']);
