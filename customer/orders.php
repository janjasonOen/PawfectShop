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

$orders = [];
try {
    $stmt = $conn->prepare(
        'SELECT o.*, '
        . '(SELECT MIN(s.starts_at) FROM order_items oi '
        . '  JOIN service_slots s ON s.id = oi.service_slot_id '
        . '  WHERE oi.order_id = o.id) AS first_service_at '
        . 'FROM orders o '
        . 'WHERE o.user_id = ? '
        . 'ORDER BY o.order_date DESC, o.id DESC'
    );
    $stmt->execute([$userId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $orders = [];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Pesanan Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include '../layouts/navbar.php'; ?>

<div class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="section-title mb-1">Pesanan Saya</h3>
            <div class="text-muted">Pantau status dan detail pesananmu.</div>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="bookings.php">Lihat Bookings</a>
            <a class="btn btn-outline-secondary" href="../catalog.php">Continue Shopping</a>
        </div>
    </div>

    <?php if (count($orders) === 0): ?>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-column align-items-center text-center gap-2">
                    <div class="fs-1">🧾</div>
                    <div class="fs-5 fw-semibold">Belum ada pesanan</div>
                    <div class="text-muted">Ayo mulai belanja atau booking service.</div>
                    <a class="btn btn-accent mt-2" href="../catalog.php">Ke Katalog</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($orders as $o): ?>
                <?php
                    $orderId = (int)($o['id'] ?? 0);
                    $status = (string)($o['status'] ?? 'pending');
                    [$badge, $label] = status_badge($status);
                    $totalAmount = (float)($o['total_amount'] ?? 0);
                    $orderDate = (string)($o['order_date'] ?? '');
                    $firstServiceAt = (string)($o['first_service_at'] ?? '');
                    $paymentProof = trim((string)($o['payment_proof'] ?? ''));
                ?>

                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="fw-semibold">Order #<?= $orderId ?></div>
                                    <?php if ($orderDate !== ''): ?>
                                        <div class="small text-muted">Tanggal: <?= htmlspecialchars($orderDate) ?></div>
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
                                <a class="btn btn-primary" href="order_detail.php?id=<?= $orderId ?>">View Details</a>
                                <?php if ($paymentProof === ''): ?>
                                    <a class="btn btn-outline-secondary" href="order_detail.php?id=<?= $orderId ?>#payment">Upload Proof</a>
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
