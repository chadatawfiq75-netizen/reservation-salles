<?php
require __DIR__ . '/includes/init.php';
require_login();
header('Content-Type: application/json; charset=utf-8');

$roomId = (int)($_GET['room_id'] ?? 0);
$date = $_GET['date'] ?? '';
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) { echo json_encode(['slots' => []]); exit; }

$slots = [];
$q = $pdo->prepare("SELECT start_time, end_time FROM reservations
    WHERE room_id=? AND date=? AND status='confirmed' ORDER BY start_time");
$q->execute([$roomId, $date]);
foreach ($q->fetchAll() as $r) {
    $slots[] = ['start' => substr($r['start_time'], 0, 5), 'end' => substr($r['end_time'], 0, 5), 'type' => 'busy'];
}
$q = $pdo->prepare("SELECT start_time, end_time FROM blocks WHERE room_id=? AND date=? ORDER BY start_time");
$q->execute([$roomId, $date]);
foreach ($q->fetchAll() as $r) {
    $slots[] = ['start' => substr($r['start_time'], 0, 5), 'end' => substr($r['end_time'], 0, 5), 'type' => 'maint'];
}
echo json_encode(['slots' => $slots]);