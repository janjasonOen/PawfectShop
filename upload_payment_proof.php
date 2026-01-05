<?php
require 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirect_with_error(string $type, int $id, string $message): void {
    $base = get_return_to($type, $id);
    $sep = str_contains($base, '?') ? '&' : '?';
    $url = $base . $sep . 'error=' . urlencode($message);
    header('Location: ' . $url);
    exit;
}

function get_return_to(string $type, int $id): string {
    $raw = (string)($_POST['return_to'] ?? '');
    $raw = trim($raw);
    if ($raw === '') {
        return $type === 'booking'
            ? ('checkout_success.php?booking_id=' . $id)
            : ('checkout_success.php?order_id=' . $id);
    }

    // Only allow internal relative redirects.
    $parts = parse_url($raw);
    if ($parts === false) {
        return $type === 'booking'
            ? ('checkout_success.php?booking_id=' . $id)
            : ('checkout_success.php?order_id=' . $id);
    }
    if (!empty($parts['scheme']) || !empty($parts['host'])) {
        return $type === 'booking'
            ? ('checkout_success.php?booking_id=' . $id)
            : ('checkout_success.php?order_id=' . $id);
    }

    $path = (string)($parts['path'] ?? '');
    if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/')) {
        return $type === 'booking'
            ? ('checkout_success.php?booking_id=' . $id)
            : ('checkout_success.php?order_id=' . $id);
    }

    // Allow only these targets.
    $allowed = [
        'checkout_success.php',
        'customer/order_detail.php',
        'customer/booking_detail.php',
    ];
    if (!in_array($path, $allowed, true)) {
        return $type === 'booking'
            ? ('checkout_success.php?booking_id=' . $id)
            : ('checkout_success.php?order_id=' . $id);
    }

    // Ensure order_id is present on success page.
    if ($path === 'checkout_success.php') {
        return $type === 'booking'
            ? ('checkout_success.php?booking_id=' . $id)
            : ('checkout_success.php?order_id=' . $id);
    }

    // Keep original query for customer/order_detail.php?id=...
    $query = (string)($parts['query'] ?? '');
    $full = $path . ($query !== '' ? ('?' . $query) : '');
    return $full;
}

$user = $_SESSION['user'] ?? null;
if (!is_array($user) || (($user['role'] ?? '') !== 'customer')) {
    header('Location: checkout.php?error=' . urlencode('Silakan login sebagai customer.'));
    exit;
}

$userId = (int)($user['id'] ?? 0);
$type = strtolower(trim((string)($_POST['type'] ?? '')));
if ($type === '') {
    $type = 'order';
}
if ($type !== 'order' && $type !== 'booking') {
    $type = 'order';
}

$id = 0;
if ($type === 'booking') {
    $id = (int)($_POST['booking_id'] ?? 0);
} else {
    // Backward compatible
    $id = (int)($_POST['order_id'] ?? 0);
}

if ($userId <= 0 || $id <= 0) {
    header('Location: catalog.php');
    exit;
}

try {
    if ($type === 'booking') {
        $stmt = $conn->prepare('SELECT id, user_id FROM bookings WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || (int)($row['user_id'] ?? 0) !== $userId) {
            redirect_with_error($type, $id, 'Booking tidak ditemukan.');
        }
    } else {
        $stmt = $conn->prepare('SELECT id, user_id FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || (int)($row['user_id'] ?? 0) !== $userId) {
            redirect_with_error($type, $id, 'Order tidak ditemukan.');
        }
    }
} catch (Throwable $e) {
    redirect_with_error($type, $id, 'Gagal memuat data.');
}

if (!isset($_FILES['payment_proof']) || !is_array($_FILES['payment_proof'])) {
    redirect_with_error($type, $id, 'File bukti pembayaran wajib diupload.');
}

$f = $_FILES['payment_proof'];
if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    redirect_with_error($type, $id, 'Upload gagal.');
}

$maxBytes = 5 * 1024 * 1024; // 5MB
$size = (int)($f['size'] ?? 0);
if ($size <= 0 || $size > $maxBytes) {
    redirect_with_error($type, $id, 'Ukuran file maksimal 5MB.');
}

$tmp = (string)($f['tmp_name'] ?? '');
if ($tmp === '' || !is_uploaded_file($tmp)) {
    redirect_with_error($type, $id, 'File tidak valid.');
}

$ext = strtolower(pathinfo((string)($f['name'] ?? ''), PATHINFO_EXTENSION));
$allowedExt = ['jpg', 'jpeg', 'png', 'pdf'];
if (!in_array($ext, $allowedExt, true)) {
    redirect_with_error($type, $id, 'Format file harus JPG/PNG/PDF.');
}

// Extra safety: validate MIME for images.
$mime = '';
try {
    $fi = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$fi->file($tmp);
} catch (Throwable $e) {
    $mime = '';
}

$allowedMime = [
    'image/jpeg',
    'image/png',
    'application/pdf',
];
if ($mime !== '' && !in_array($mime, $allowedMime, true)) {
    redirect_with_error($type, $id, 'Tipe file tidak didukung.');
}

$targetDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'payment_proofs' . DIRECTORY_SEPARATOR;
if (!is_dir($targetDir)) {
    @mkdir($targetDir, 0777, true);
}

$filename = $type . '_' . $id . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
$targetPath = $targetDir . $filename;

if (!move_uploaded_file($tmp, $targetPath)) {
    redirect_with_error($type, $id, 'Gagal menyimpan file.');
}

$relativePath = 'uploads/payment_proofs/' . $filename;

try {
    // Best-effort: if column doesn't exist, fall back to notes.
    try {
        if ($type === 'booking') {
            $upd = $conn->prepare('UPDATE bookings SET payment_proof = ?, payment_proof_uploaded_at = NOW() WHERE id = ? AND user_id = ?');
            $upd->execute([$relativePath, $id, $userId]);
        } else {
            $upd = $conn->prepare('UPDATE orders SET payment_proof = ?, payment_proof_uploaded_at = NOW() WHERE id = ? AND user_id = ?');
            $upd->execute([$relativePath, $id, $userId]);
        }
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        $sqlState = (string)$e->getCode();
        $isUnknownColumn = str_contains($msg, 'Unknown column') || $sqlState === '42S22';
        if (!$isUnknownColumn) {
            throw $e;
        }

        $append = "\nPayment Proof: " . $relativePath;
        if ($type === 'booking') {
            $conn->prepare('UPDATE bookings SET notes = CONCAT(COALESCE(notes, \'\'), ?) WHERE id = ? AND user_id = ?')
                ->execute([$append, $id, $userId]);
        } else {
            $conn->prepare('UPDATE orders SET notes = CONCAT(COALESCE(notes, \'\'), ?) WHERE id = ? AND user_id = ?')
                ->execute([$append, $id, $userId]);
        }
    }
} catch (Throwable $e) {
    // If DB update fails, still keep the file but report error.
    redirect_with_error($type, $id, 'File tersimpan, tapi gagal menyimpan ke database.');
}

$base = get_return_to($type, $id);
$sep = str_contains($base, '?') ? '&' : '?';
header('Location: ' . $base . $sep . 'uploaded=1');
exit;
