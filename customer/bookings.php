<?php
require '../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = $_SESSION['user'] ?? null;
if (!is_array($user) || (($user['role'] ?? '') !== 'customer')) {
    header('Location: ../index.php');
    exit;
}

$userId = (int)($user['id'] ?? 0);
if ($userId <= 0) {
    header('Location: ../index.php');
    exit;
}

function rupiah($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function status_badge(string $status): array {
    $s = strtolower(trim($status));
    return match ($s) {
        'pending' => ['warning', 'Pending'],
        'processed' => ['info', 'Processed'],
        'completed' => ['success', 'Completed'],
        'cancelled' => ['secondary', 'Cancelled'],
        default => ['light', $status],
    };
}

$bookings = [];
try {
    $stmt = $conn->prepare(
        'SELECT b.*, '
        . '(SELECT MIN(s.starts_at) FROM booking_items bi '
        . '  JOIN service_slots s ON s.id = bi.service_slot_id '
        . '  WHERE bi.booking_id = b.id) AS first_service_at '
        . 'FROM bookings b '
        . 'WHERE b.user_id = ? '
        . 'ORDER BY b.booking_date DESC, b.id DESC'
    );
    $stmt->execute([$userId]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $bookings = [];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Booking Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include '../layouts/navbar.php'; ?>

<div class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="section-title mb-1">Booking Saya</h3>
            <div class="text-muted">Pantau status dan detail booking service.</div>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="orders.php">Lihat Orders</a>
            <a class="btn btn-outline-secondary" href="../catalog.php">Continue Shopping</a>
        </div>
    </div>

    <?php if (count($bookings) === 0): ?>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-column align-items-center text-center gap-2">
                    <div class="fs-1">📅</div>
                    <div class="fs-5 fw-semibold">Belum ada booking</div>
                    <div class="text-muted">Pilih service dan tentukan jadwal di halaman detail service.</div>
                    <a class="btn btn-accent mt-2" href="../catalog.php?type=service">Ke Services</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($bookings as $b): ?>
                <?php
                    $bookingId = (int)($b['id'] ?? 0);
                    $status = (string)($b['status'] ?? 'pending');
                    [$badge, $label] = status_badge($status);
                    $totalAmount = (float)($b['total_amount'] ?? 0);
                    $bookingDate = (string)($b['booking_date'] ?? '');
                    $firstServiceAt = (string)($b['first_service_at'] ?? '');
                    $paymentProof = trim((string)($b['payment_proof'] ?? ''));
                ?>

                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="fw-semibold">Booking #<?= $bookingId ?></div>
                                    <?php if ($bookingDate !== ''): ?>
                                        <div class="small text-muted">Tanggal: <?= htmlspecialchars($bookingDate) ?></div>
                                    <?php endif; ?>
                                    <?php if ($firstServiceAt !== ''): ?>
                                        <div class="small text-muted">Service: <?= htmlspecialchars($firstServiceAt) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="text-end">
                                    <div class="mb-2">
                                        <span class="badge text-bg-<?= htmlspecialchars($badge) ?>"><?= htmlspecialchars($label) ?></span>
                                    </div>
                                    <div class="fw-bold"><?= rupiah($totalAmount) ?></div>
                                    <div class="small text-muted">
                                        Bukti bayar: <?= $paymentProof !== '' ? 'Sudah diupload' : 'Belum diupload' ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <a class="btn btn-primary" href="booking_detail.php?id=<?= $bookingId ?>">View Details</a>
                                <?php if ($paymentProof === ''): ?>
                                    <a class="btn btn-outline-secondary" href="booking_detail.php?id=<?= $bookingId ?>#payment">Upload Proof</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../layouts/footer.php'; ?>
</body>
</html>
