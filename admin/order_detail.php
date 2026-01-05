<?php
session_start();
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require '../config/database.php';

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

function redirect_self(int $orderId, string $msg = '', bool $isError = false): void {
    $url = 'order_detail.php?id=' . $orderId;
    if ($msg !== '') {
        $url .= ($isError ? '&error=' : '&success=') . urlencode($msg);
    }
    header('Location: ' . $url);
    exit;
}

$validStatuses = ['pending', 'processed', 'completed', 'cancelled'];

// Status update
if (isset($_POST['update_status'])) {
    $status = strtolower(trim((string)($_POST['status'] ?? '')));
    if (!in_array($status, $validStatuses, true)) {
        redirect_self($orderId, 'Status tidak valid.', true);
    }

    try {
        $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);
        redirect_self($orderId, 'Status order #' . $orderId . ' diperbarui.');
    } catch (Throwable $e) {
        redirect_self($orderId, 'Gagal update status: ' . $e->getMessage(), true);
    }
}

$order = null;
try {
    $stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $e) {
    $order = null;
}

if (!$order) {
    header('Location: orders.php?error=' . urlencode('Order tidak ditemukan.'));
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

$subtotal = 0.0;
foreach ($items as $row) {
    $subtotal += ((float)($row['price'] ?? 0) * (int)($row['quantity'] ?? 0));
}

$orderTotal = $subtotal;
if (array_key_exists('total_amount', $order) && $order['total_amount'] !== null) {
    $orderTotal = (float)$order['total_amount'];
}

$shippingFee = 0.0;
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

include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="col-md-10 p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="mb-1">Order #<?= (int)$orderId ?></h3>
            <div class="text-muted">Detail order (produk) dan status.</div>
        </div>
        <a class="btn btn-outline-secondary" href="orders.php">Back</a>
    </div>

    <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars((string)$_GET['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($_GET['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars((string)$_GET['success']) ?></div>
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
                    <div class="small text-muted">
                        Proof:
                        <?php if ($paymentProofPath !== ''): ?>
                            <a href="../<?= htmlspecialchars($paymentProofPath) ?>" target="_blank" rel="noopener">View</a>
                            <?php if (!empty($order['payment_proof_uploaded_at'])): ?>
                                <span class="text-muted">(<?= htmlspecialchars((string)$order['payment_proof_uploaded_at']) ?>)</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-danger">Belum diupload</span>
                        <?php endif; ?>
                    </div>

                    <hr>

                    <div class="fw-semibold mb-2">Shipping</div>
                    <?php if ($shippingFee > 0): ?>
                        <div class="small text-muted">Courier: <?= htmlspecialchars($shippingLabel !== '' ? $shippingLabel : ($sm !== '' ? $sm : 'Store Shipping')) ?></div>
                        <div class="small text-muted">Fee: <?= rupiah($shippingFee) ?></div>
                    <?php else: ?>
                        <div class="small text-muted">Tidak ada pengiriman.</div>
                    <?php endif; ?>

                    <hr>

                    <div class="fw-semibold mb-2">Update Status</div>
                    <form method="POST" class="d-flex gap-2" style="max-width:420px;">
                        <select name="status" class="form-select" required>
                            <?php foreach ($validStatuses as $s): ?>
                                <option value="<?= htmlspecialchars($s) ?>" <?= $s === strtolower($status) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst($s)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-primary" type="submit" name="update_status">Save</button>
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
                                    <div class="fw-semibold"><?= htmlspecialchars((string)($it['name'] ?? '')) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars(ucfirst((string)($it['type'] ?? ''))) ?> · <?= $qty ?> × <?= rupiah($price) ?></div>
                                    <?php if ($isService): ?>
                                        <div class="small text-muted">Schedule: <?= htmlspecialchars($startsAt !== '' ? $startsAt : '-') ?></div>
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

<?php include 'layout/footer.php'; ?>
