<?php
session_start();
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require '../config/database.php';

function redirect_self(string $msg = '', bool $isError = false): void {
    $url = 'orders.php';
    if ($msg !== '') {
        $url .= ($isError ? '?error=' : '?success=') . urlencode($msg);
    }
    header('Location: ' . $url);
    exit;
}

$validStatuses = ['pending', 'processed', 'completed', 'cancelled'];

$hasShippingColumns = false;
try {
    $cols = $conn->query('SHOW COLUMNS FROM orders')->fetchAll(PDO::FETCH_COLUMN);
    $hasShippingColumns = in_array('shipping_method', $cols, true) && in_array('shipping_fee', $cols, true);
} catch (Throwable $e) {
    $hasShippingColumns = false;
}

// Update status
if (isset($_POST['update_status'])) {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $status = strtolower(trim((string)($_POST['status'] ?? '')));

    if ($orderId <= 0) {
        redirect_self('Order ID tidak valid.', true);
    }
    if (!in_array($status, $validStatuses, true)) {
        redirect_self('Status tidak valid.', true);
    }

    try {
        $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);
        redirect_self('Status order #' . $orderId . ' diperbarui.');
    } catch (Throwable $e) {
        redirect_self('Gagal update status: ' . $e->getMessage(), true);
    }
}

$orders = [];
try {
    $sql =
        'SELECT o.id, o.user_id, o.customer_name, o.customer_email, o.customer_phone, o.total_amount, o.order_date, o.status, '
        . 'o.payment_method, o.payment_proof, o.payment_proof_uploaded_at, '
        . ($hasShippingColumns ? 'o.shipping_method, o.shipping_fee, ' : '')
        . '(SELECT MIN(s.starts_at) FROM order_items oi JOIN service_slots s ON s.id = oi.service_slot_id WHERE oi.order_id = o.id) AS first_service_at '
        . 'FROM orders o '
        . 'ORDER BY o.order_date DESC, o.id DESC';

    $stmt = $conn->query($sql);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $orders = [];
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

$paymentMethods = [
    'bank_transfer' => 'Manual Transfer Bank',
];

include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="col-md-10 p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="mb-1">Orders</h3>
            <div class="text-muted">Cek pembayaran dan update status order.</div>
        </div>
    </div>

    <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars((string)$_GET['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($_GET['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars((string)$_GET['success']) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (count($orders) === 0): ?>
                <div class="text-muted">Belum ada order.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th style="width:90px;">Order</th>
                                <th>Customer</th>
                                <th style="width:170px;">Service</th>
                                <th style="width:150px;">Total</th>
                                <th style="width:220px;">Payment</th>
                                <th style="width:140px;">Status</th>
                                <th style="width:220px;">Update</th>
                                <th style="width:120px;">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <?php
                                    $id = (int)($o['id'] ?? 0);
                                    $status = (string)($o['status'] ?? 'pending');
                                    [$badge, $label] = status_badge($status);

                                    $pm = trim((string)($o['payment_method'] ?? ''));
                                    $pmLabel = $pm !== '' && isset($paymentMethods[$pm]) ? $paymentMethods[$pm] : 'Manual Transfer Bank';

                                    $proof = trim((string)($o['payment_proof'] ?? ''));
                                    $proofAt = (string)($o['payment_proof_uploaded_at'] ?? '');
                                    $serviceAt = (string)($o['first_service_at'] ?? '');

                                    $shipFee = $hasShippingColumns ? (float)($o['shipping_fee'] ?? 0) : 0.0;
                                    $shipMethod = $hasShippingColumns ? trim((string)($o['shipping_method'] ?? '')) : '';
                                    $shipLabel = ($shipMethod === 'store_shipping') ? 'Store Shipping' : '';
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold">#<?= $id ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars((string)($o['order_date'] ?? '')) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars((string)($o['customer_name'] ?? '')) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars((string)($o['customer_email'] ?? '')) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars((string)($o['customer_phone'] ?? '')) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($serviceAt !== ''): ?>
                                            <div class="small"><?= htmlspecialchars($serviceAt) ?></div>
                                        <?php else: ?>
                                            <div class="small text-muted">-</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= rupiah((float)($o['total_amount'] ?? 0)) ?></div>
                                        <?php if ($hasShippingColumns && $shipFee > 0): ?>
                                            <div class="small text-muted">Shipping: <?= htmlspecialchars($shipLabel !== '' ? $shipLabel : $shipMethod) ?> (<?= rupiah($shipFee) ?>)</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small"><span class="text-muted">Method:</span> <?= htmlspecialchars($pmLabel) ?></div>
                                        <div class="small">
                                            <span class="text-muted">Proof:</span>
                                            <?php if ($proof !== ''): ?>
                                                <a href="../<?= htmlspecialchars($proof) ?>" target="_blank" rel="noopener">View</a>
                                                <?php if ($proofAt !== ''): ?>
                                                    <span class="text-muted">(<?= htmlspecialchars($proofAt) ?>)</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-danger">Belum diupload</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge text-bg-<?= htmlspecialchars($badge) ?>"><?= htmlspecialchars($label) ?></span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-flex gap-2">
                                            <input type="hidden" name="order_id" value="<?= $id ?>">
                                            <select name="status" class="form-select form-select-sm" required>
                                                <?php foreach ($validStatuses as $s): ?>
                                                    <option value="<?= htmlspecialchars($s) ?>" <?= $s === strtolower($status) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars(ucfirst($s)) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-sm btn-primary" type="submit" name="update_status">Save</button>
                                        </form>
                                    </td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-secondary" href="order_detail.php?id=<?= $id ?>">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'layout/footer.php'; ?>
