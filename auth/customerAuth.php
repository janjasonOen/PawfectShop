<?php
session_start();
require '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$email = trim($_POST['email'] ?? '');
$pass  = (string)($_POST['password'] ?? '');
$mode  = trim($_POST['mode'] ?? '');

if ($email === '' || ($mode !== 'login' && $mode !== 'register')) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid request']);
    exit;
}

try {
    if ($mode === 'login') {
        if (trim($pass) === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Password is required']);
            exit;
        }

        $stmt = $conn->prepare("SELECT * FROM users WHERE LOWER(email)=LOWER(?) AND role='customer' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'] ?? null,
                'address' => $user['address'] ?? null,
                'role' => 'customer'
            ];
            echo json_encode(['ok' => true, 'mode' => 'login']);
            exit;
        }

        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Email / password salah']);
        exit;
    }

    // REGISTER
    $name = trim($_POST['name'] ?? '');
    if ($name === '' || trim($pass) === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Nama dan password wajib diisi']);
        exit;
    }

    // Prevent duplicate emails (any role).
    $check = $conn->prepare("SELECT id, role FROM users WHERE LOWER(email)=LOWER(?) LIMIT 1");
    $check->execute([$email]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'Email sudah terdaftar']);
        exit;
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $conn->prepare(
        "INSERT INTO users (name, email, password, role)
         VALUES (?, ?, ?, 'customer')"
    );
    $stmt->execute([$name, $email, $hash]);

    $newId = (int)$conn->lastInsertId();

    $_SESSION['user'] = [
        'id' => $newId,
        'name' => $name,
        'email' => $email,
        'phone' => null,
        'address' => null,
        'role' => 'customer'
    ];

    echo json_encode(['ok' => true, 'mode' => 'register']);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error', 'detail' => $e->getMessage()]);
    exit;
}
