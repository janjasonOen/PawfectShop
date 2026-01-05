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

$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    header('Location: orders.php');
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

$order = null;
try {
    $stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $e) {
    $order = null;
}

if (!$order) {
    header('Location: orders.php');
    exit;
}

$items = [];
try {
    $itemsStmt = $conn->prepare(
        'SELECT oi.quantity, oi.price, oi.service_slot_id, i.id AS item_id, i.name, i.type, s.starts_at '
        . 'FROM order_items oi '
        . 'JOIN items i ON i.id = oi.item_id '
        . 'LEFT JOIN service_slots s ON s.id = oi.service_slot_id '
        . 'WHERE oi.order_id = ?'
    );
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $items = [];
}

$total = 0.0;
foreach ($items as $row) {
    $total += ((float)($row['price'] ?? 0) * (int)($row['quantity'] ?? 0));
}

$subtotal = $total;
$orderTotal = $subtotal;
$shippingFee = 0.0;
if (array_key_exists('total_amount', $order) && $order['total_amount'] !== null) {
    $orderTotal = (float)$order['total_amount'];
}
if (array_key_exists('shipping_fee', $order) && $order['shipping_fee'] !== null) {
    $shippingFee = (float)$order['shipping_fee'];
} else {
    $shippingFee = max(0.0, $orderTotal - $subtotal);
}

$shippingLabel = '';
$sm = trim((string)($order['shipping_method'] ?? ''));
if ($sm === 'store_shipping') {
    $shippingLabel = 'Store Shipping';
}

$paymentMethods = [
    'bank_transfer' => 'Manual Transfer Bank',
];
$paymentMethodLabel = '';
$pm = trim((string)($order['payment_method'] ?? ''));
if ($pm !== '' && isset($paymentMethods[$pm])) {
    $paymentMethodLabel = $paymentMethods[$pm];
}

$paymentProofPath = trim((string)($order['payment_proof'] ?? ''));

$status = (string)($order['status'] ?? 'pending');
[$badge, $label] = status_badge($status);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order #<?= (int)$orderId ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include '../layouts/navbar.php'; ?>

<div class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="section-title mb-1">Order #<?= (int)$orderId ?></h3>
            <div class="text-muted">Cek detail dan status pesanan.</div>
        </div>
        <a class="btn btn-outline-secondary" href="orders.php">Back</a>
    </div>

    <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars((string)$_GET['error']) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($_GET['uploaded'])): ?>
        <div class="alert alert-success">
            Bukti pembayaran berhasil diupload.
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="fw-semibold">Status</div>
                            <span class="badge text-bg-<?= htmlspecialchars($badge) ?>"><?= htmlspecialchars($label) ?></span>

                            <?php if (!empty($order['order_date'])): ?>
                                <div class="small text-muted mt-2">Tanggal: <?= htmlspecialchars((string)$order['order_date']) ?></div>
                            <?php endif; ?>

                            <?php if (!empty($order['service_datetime'])): ?>
                                <div class="small text-muted">Service datetime: <?= htmlspecialchars((string)$order['service_datetime']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="text-end">
                            <div class="small text-muted">Total</div>
                            <div class="fw-bold fs-5"><?= rupiah($orderTotal) ?></div>
                        </div>
                    </div>

                    <hr>

                    <div class="fw-semibold mb-2">Customer</div>
                    <div class="small text-muted"><?= htmlspecialchars((string)($order['customer_name'] ?? '')) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars((string)($order['customer_email'] ?? '')) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars((string)($order['customer_phone'] ?? '')) ?></div>
                    <div class="mt-2" style="white-space:pre-line;">
                        <?= htmlspecialchars((string)($order['customer_address'] ?? '')) ?>
                    </div>

                    <hr>

                    <div class="fw-semibold mb-2">Payment</div>
                    <div class="small text-muted">Method: <?= htmlspecialchars($paymentMethodLabel !== '' ? $paymentMethodLabel : 'Manual Transfer Bank') ?></div>
                    <div class="small text-muted">Proof: <?= $paymentProofPath !== '' ? 'Sudah diupload' : 'Belum diupload' ?></div>

                    <hr>

                    <div class="fw-semibold mb-2">Shipping</div>
                    <?php if ($shippingFee > 0): ?>
                        <div class="small text-muted">Courier: <?= htmlspecialchars($shippingLabel !== '' ? $shippingLabel : 'Store Shipping') ?></div>
                        <div class="small text-muted">Fee: <?= rupiah($shippingFee) ?></div>
                    <?php else: ?>
                        <div class="small text-muted">Tidak ada pengiriman (service only).</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm mt-4" id="payment">
                <div class="card-body p-4">
                    <div class="fw-semibold mb-2">Upload Bukti Pembayaran</div>

                    <?php if ($paymentProofPath !== ''): ?>
                        <div class="small text-muted mb-2">
                            Bukti sudah diupload: <a href="../<?= htmlspecialchars($paymentProofPath) ?>" target="_blank" rel="noopener">Lihat file</a>
                        </div>
                        <div class="small text-muted">Kamu bisa upload ulang jika salah.</div>
                    <?php else: ?>
                        <div class="small text-muted mb-2">Format: JPG/PNG/PDF (maks 5MB)</div>
                    <?php endif; ?>

                    <form method="POST" action="../upload_payment_proof.php" enctype="multipart/form-data" class="d-flex flex-column gap-2">
                        <input type="hidden" name="order_id" value="<?= (int)$orderId ?>">
                        <input type="hidden" name="return_to" value="customer/order_detail.php?id=<?= (int)$orderId ?>">
                        <input class="form-control" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                        <button class="btn btn-primary" type="submit">Upload Proof</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="fw-semibold mb-3">Items</div>

                    <?php if (count($items) === 0): ?>
                        <div class="text-muted">Tidak ada item.</div>
                    <?php else: ?>
                        <?php foreach ($items as $it): ?>
                            <?php
                                $qty = (int)($it['quantity'] ?? 0);
                                $price = (float)($it['price'] ?? 0);
                                $sub = $qty * $price;
                                $isService = ((string)($it['type'] ?? '') === 'service');
                                $startsAt = (string)($it['starts_at'] ?? '');
                            ?>
                            <div class="d-flex justify-content-between align-items-start gap-3 py-2 border-top">
                                <div>
                                    <div class="fw-semibold">
                                        <a class="text-decoration-none" href="../item.php?id=<?= (int)($it['item_id'] ?? 0) ?>">
                                            <?= htmlspecialchars((string)($it['name'] ?? '')) ?>
                                        </a>
                                    </div>
                                    <div class="small text-muted">
                                        <?= htmlspecialchars(ucfirst((string)($it['type'] ?? ''))) ?> · <?= $qty ?> × <?= rupiah($price) ?>
                                    </div>
                                    <?php if ($isService): ?>
                                        <div class="small text-muted">Schedule: <?= htmlspecialchars($startsAt !== '' ? $startsAt : 'Belum ada') ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="fw-semibold" style="white-space:nowrap;">
                                    <?= rupiah($sub) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <hr>

                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold"><?= rupiah($subtotal) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Shipping<?= $shippingLabel !== '' ? ' (' . htmlspecialchars($shippingLabel) . ')' : '' ?></span>
                            <span class="fw-semibold"><?= rupiah($shippingFee) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <span class="text-muted">Total</span>
                            <span class="fw-bold fs-5"><?= rupiah($orderTotal) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>
</body>
</html>
