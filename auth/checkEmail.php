<?php
require '../config/database.php';

$email = trim($_POST['email'] ?? '');

header('Content-Type: application/json; charset=utf-8');

if ($email === '') {
    echo json_encode(['exists' => false]);
    exit;
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?) AND role='customer'");
$stmt->execute([$email]);
$count = (int) $stmt->fetchColumn();

echo json_encode([
    'exists' => $count > 0
]);

exit;
