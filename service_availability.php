<?php
require 'config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$slotId = (int)($_POST['slot_id'] ?? 0);
$requestedQty = (int)($_POST['qty'] ?? 1);
if ($requestedQty <= 0) {
    $requestedQty = 1;
}
if ($slotId <= 0) {
    echo json_encode(['ok' => true, 'available' => false, 'reason' => 'missing']);
    exit;
}

try {
    $slotStmt = $conn->prepare('SELECT capacity, is_active FROM service_slots WHERE id = ? LIMIT 1');
    $slotStmt->execute([$slotId]);
    $slot = $slotStmt->fetch(PDO::FETCH_ASSOC);
    if (!$slot || (int)($slot['is_active'] ?? 0) !== 1) {
        echo json_encode(['ok' => true, 'available' => false]);
        exit;
    }

    $cap = (int)($slot['capacity'] ?? 1);
    if ($cap <= 0) $cap = 1;

    $bookedStmt = $conn->prepare(
        'SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi '
        . 'JOIN orders o ON o.id = oi.order_id '
        . 'WHERE oi.service_slot_id = ? '
        . 'AND o.status IN ("pending","processed","completed")'
    );
    $bookedStmt->execute([$slotId]);
    $booked = (int)$bookedStmt->fetchColumn();

    echo json_encode([
        'ok' => true,
        'available' => (($booked + $requestedQty) <= $cap),
        'booked' => $booked,
        'capacity' => $cap,
        'requested' => $requestedQty,
    ]);
    exit;
} catch (Throwable $e) {
    // If tables/columns are missing, fail closed.
    echo json_encode(['ok' => false, 'available' => false, 'error' => 'server_error']);
    exit;
}
