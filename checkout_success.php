<?php
require 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$orderId = (int)($_GET['order_id'] ?? 0);

$bookingId = (int)($_GET['booking_id'] ?? 0);

if ($orderId <= 0 && $bookingId <= 0) {
    header('Location: catalog.php');
    exit;
}

$order = null;
if ($orderId > 0) {
    $orderStmt = $conn->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $orderStmt->execute([$orderId]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$booking = null;
if ($bookingId > 0) {
    try {
        $bookingStmt = $conn->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
        $bookingStmt->execute([$bookingId]);
        $booking = $bookingStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        $booking = null;
    }
}

$paymentMethods = [
    'bank_transfer' => 'Manual Transfer Bank',
];

function payment_method_label(?array $row, array $paymentMethods): string {
    if (!$row) return '';
    $pm = trim((string)($row['payment_method'] ?? ''));
    if ($pm !== '' && isset($paymentMethods[$pm])) {
        return $paymentMethods[$pm];
    }
    $notes = (string)($row['notes'] ?? '');
    if ($notes !== '') {
        foreach ($paymentMethods as $k => $label) {
            if (stripos($notes, 'Payment Method: ' . $label) !== false) {
                return $label;
            }
        }
    }
    return '';
}

$orderPaymentMethodLabel = payment_method_label($order, $paymentMethods);
$bookingPaymentMethodLabel = payment_method_label($booking, $paymentMethods);

$orderItems = [];
if ($orderId > 0) {
    $itemsStmt = $conn->prepare(
        'SELECT oi.quantity, oi.price, i.name, i.type '
        . 'FROM order_items oi '
        . 'JOIN items i ON i.id = oi.item_id '
        . 'WHERE oi.order_id = ?'
    );
    $itemsStmt->execute([$orderId]);
    $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
}

$bookingItems = [];
if ($bookingId > 0) {
    try {
        $bItemsStmt = $conn->prepare(
            'SELECT bi.quantity, bi.price, bi.service_slot_id, i.id AS item_id, i.name, i.type, s.starts_at '
            . 'FROM booking_items bi '
            . 'JOIN items i ON i.id = bi.item_id '
            . 'LEFT JOIN service_slots s ON s.id = bi.service_slot_id '
            . 'WHERE bi.booking_id = ?'
        );
        $bItemsStmt->execute([$bookingId]);
        $bookingItems = $bItemsStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $bookingItems = [];
    }
}

function rupiah($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

$orderSubtotal = 0.0;
foreach ($orderItems as $row) {
    $orderSubtotal += ((float)$row['price'] * (int)$row['quantity']);
}

$orderTotal = $orderSubtotal;
$shippingFee = 0.0;
if ($order) {
    if (array_key_exists('total_amount', $order) && $order['total_amount'] !== null) {
        $orderTotal = (float)$order['total_amount'];
    }
    if (array_key_exists('shipping_fee', $order) && $order['shipping_fee'] !== null) {
        $shippingFee = (float)$order['shipping_fee'];
    } else {
        $shippingFee = max(0.0, $orderTotal - $orderSubtotal);
    }
}

$shippingLabel = '';
if ($order) {
    $sm = trim((string)($order['shipping_method'] ?? ''));
    if ($sm === 'store_shipping') {
        $shippingLabel = 'Store Shipping';
    }
}

$bookingTotal = 0.0;
foreach ($bookingItems as $row) {
    $bookingTotal += ((float)$row['price'] * (int)$row['quantity']);
}
if ($booking && array_key_exists('total_amount', $booking) && $booking['total_amount'] !== null) {
    $bookingTotal = (float)$booking['total_amount'];
}

$grandTotal = $orderTotal + $bookingTotal;

$orderPaymentProofPath = $order ? trim((string)($order['payment_proof'] ?? '')) : '';
$bookingPaymentProofPath = $booking ? trim((string)($booking['payment_proof'] ?? '')) : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Checkout Success</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'layouts/navbar.php'; ?>

<div class="container mt-4">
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

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <div class="fs-4 fw-semibold">Order berhasil dibuat</div>
                    <?php if ($orderId > 0): ?>
                        <div class="text-muted">Order ID: <span class="fw-semibold">#<?= (int)$orderId ?></span></div>
                    <?php endif; ?>
                    <?php if ($bookingId > 0): ?>
                        <div class="text-muted">Booking ID: <span class="fw-semibold">#<?= (int)$bookingId ?></span></div>
                    <?php endif; ?>
                    <?php if ($order && !empty($order['order_date'])): ?>
                        <div class="text-muted small">Tanggal order: <?= htmlspecialchars((string)$order['order_date']) ?></div>
                    <?php endif; ?>
                    <?php if ($booking && !empty($booking['booking_date'])): ?>
                        <div class="text-muted small">Tanggal booking: <?= htmlspecialchars((string)$booking['booking_date']) ?></div>
                    <?php endif; ?>
                    <?php if ($orderPaymentMethodLabel !== '' || $bookingPaymentMethodLabel !== ''): ?>
                        <div class="text-muted small">Payment Method: <?= htmlspecialchars($orderPaymentMethodLabel !== '' ? $orderPaymentMethodLabel : $bookingPaymentMethodLabel) ?></div>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-secondary" href="catalog.php">Back to Catalog</a>
                    <a class="btn btn-primary" href="cart.php">View Cart</a>
                </div>
            </div>

            <hr>

            <?php if ($orderId > 0): ?>
                <div class="fw-semibold mb-2">Order Items (Products)</div>
                <?php if (count($orderItems) === 0): ?>
                    <div class="text-muted">Tidak ada item order.</div>
                <?php else: ?>
                    <?php foreach ($orderItems as $it): ?>
                        <div class="d-flex justify-content-between align-items-start gap-3 py-2 border-top">
                            <div>
                                <div class="fw-semibold"><?= htmlspecialchars((string)$it['name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars(ucfirst((string)$it['type'])) ?> · <?= (int)$it['quantity'] ?> × <?= rupiah((float)$it['price']) ?></div>
                            </div>
                            <div class="fw-semibold" style="white-space:nowrap;">
                                <?= rupiah((float)$it['price'] * (int)$it['quantity']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <hr>

                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Order Subtotal</span>
                        <span class="fw-semibold"><?= rupiah($orderSubtotal) ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Shipping<?= $shippingLabel !== '' ? ' (' . htmlspecialchars($shippingLabel) . ')' : '' ?></span>
                        <span class="fw-semibold"><?= rupiah($shippingFee) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <span class="text-muted">Order Total</span>
                        <span class="fw-bold"><?= rupiah($orderTotal) ?></span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($bookingId > 0): ?>
                <div class="fw-semibold mb-2 mt-4">Booking Items (Services)</div>
                <?php if (count($bookingItems) === 0): ?>
                    <div class="text-muted">Tidak ada item booking.</div>
                <?php else: ?>
                    <?php foreach ($bookingItems as $it): ?>
                        <?php $startsAt = (string)($it['starts_at'] ?? ''); ?>
                        <div class="d-flex justify-content-between align-items-start gap-3 py-2 border-top">
                            <div>
                                <div class="fw-semibold"><?= htmlspecialchars((string)$it['name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars(ucfirst((string)$it['type'])) ?> · <?= (int)$it['quantity'] ?> × <?= rupiah((float)$it['price']) ?></div>
                                <?php if ($startsAt !== ''): ?>
                                    <div class="small text-muted">Schedule: <?= htmlspecialchars($startsAt) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="fw-semibold" style="white-space:nowrap;">
                                <?= rupiah((float)$it['price'] * (int)$it['quantity']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <hr>

                    <div class="d-flex justify-content-between mt-2">
                        <span class="text-muted">Booking Total</span>
                        <span class="fw-bold"><?= rupiah($bookingTotal) ?></span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <hr>

            <div class="d-flex justify-content-between">
                <span class="text-muted">Grand Total</span>
                <span class="fw-bold fs-5"><?= rupiah($grandTotal) ?></span>
            </div>

            <div class="text-muted small mt-3">
                Pembayaran manual via transfer bank. Setelah transfer, upload bukti pembayaran supaya admin bisa verifikasi.
            </div>

            <?php if ($orderId > 0): ?>
                <div class="card mt-3">
                    <div class="card-body">
                        <div class="fw-semibold mb-2">Upload Bukti Pembayaran (Order)</div>

                        <?php if ($orderPaymentProofPath !== ''): ?>
                            <div class="small text-muted mb-2">
                                Bukti sudah diupload: <a href="<?= htmlspecialchars($orderPaymentProofPath) ?>" target="_blank" rel="noopener">Lihat file</a>
                            </div>
                            <div class="small text-muted">Kamu bisa upload ulang jika salah.</div>
                        <?php else: ?>
                            <div class="small text-muted mb-2">Format: JPG/PNG/PDF (maks 5MB)</div>
                        <?php endif; ?>

                        <form method="POST" action="upload_payment_proof.php" enctype="multipart/form-data" class="d-flex flex-column gap-2">
                            <input type="hidden" name="type" value="order">
                            <input type="hidden" name="order_id" value="<?= (int)$orderId ?>">
                            <input class="form-control" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                            <button class="btn btn-primary" type="submit">Upload Proof</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($bookingId > 0): ?>
                <div class="card mt-3">
                    <div class="card-body">
                        <div class="fw-semibold mb-2">Upload Bukti Pembayaran (Booking)</div>

                        <?php if ($bookingPaymentProofPath !== ''): ?>
                            <div class="small text-muted mb-2">
                                Bukti sudah diupload: <a href="<?= htmlspecialchars($bookingPaymentProofPath) ?>" target="_blank" rel="noopener">Lihat file</a>
                            </div>
                            <div class="small text-muted">Kamu bisa upload ulang jika salah.</div>
                        <?php else: ?>
                            <div class="small text-muted mb-2">Format: JPG/PNG/PDF (maks 5MB)</div>
                        <?php endif; ?>

                        <form method="POST" action="upload_payment_proof.php" enctype="multipart/form-data" class="d-flex flex-column gap-2">
                            <input type="hidden" name="type" value="booking">
                            <input type="hidden" name="booking_id" value="<?= (int)$bookingId ?>">
                            <input class="form-control" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                            <button class="btn btn-primary" type="submit">Upload Proof</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <a class="btn btn-outline-secondary mt-3" href="contact.php">Contact</a>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
</body>
</html>
