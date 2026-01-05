<?php
session_start();
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require '../config/database.php';

$bookingId = (int)($_GET['id'] ?? 0);
if ($bookingId <= 0) {
    header('Location: bookings.php');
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

function redirect_self(int $bookingId, string $msg = '', bool $isError = false): void {
    $url = 'booking_detail.php?id=' . $bookingId;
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
        redirect_self($bookingId, 'Status tidak valid.', true);
    }

    try {
        $stmt = $conn->prepare('UPDATE bookings SET status = ? WHERE id = ?');
        $stmt->execute([$status, $bookingId]);
        redirect_self($bookingId, 'Status booking #' . $bookingId . ' diperbarui.');
    } catch (Throwable $e) {
        redirect_self($bookingId, 'Gagal update status: ' . $e->getMessage(), true);
    }
}

$booking = null;
try {
    $stmt = $conn->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $e) {
    $booking = null;
}

if (!$booking) {
    header('Location: bookings.php?error=' . urlencode('Booking tidak ditemukan.'));
    exit;
}

$items = [];
try {
    $itemsStmt = $conn->prepare(
        'SELECT bi.quantity, bi.price, bi.service_slot_id, i.id AS item_id, i.name, i.type, s.starts_at '
        . 'FROM booking_items bi '
        . 'JOIN items i ON i.id = bi.item_id '
        . 'LEFT JOIN service_slots s ON s.id = bi.service_slot_id '
        . 'WHERE bi.booking_id = ?'
    );
    $itemsStmt->execute([$bookingId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $items = [];
}

$subtotal = 0.0;
foreach ($items as $row) {
    $subtotal += ((float)($row['price'] ?? 0) * (int)($row['quantity'] ?? 0));
}

$total = $subtotal;
if (array_key_exists('total_amount', $booking) && $booking['total_amount'] !== null) {
    $total = (float)$booking['total_amount'];
}

$paymentMethods = [
    'bank_transfer' => 'Manual Transfer Bank',
];
$paymentMethodLabel = '';
$pm = trim((string)($booking['payment_method'] ?? ''));
if ($pm !== '' && isset($paymentMethods[$pm])) {
    $paymentMethodLabel = $paymentMethods[$pm];
}

$paymentProofPath = trim((string)($booking['payment_proof'] ?? ''));

$status = (string)($booking['status'] ?? 'pending');
[$badge, $label] = status_badge($status);

include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="col-md-10 p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="mb-1">Booking #<?= (int)$bookingId ?></h3>
            <div class="text-muted">Detail booking (service) dan status.</div>
        </div>
        <a class="btn btn-outline-secondary" href="bookings.php">Back</a>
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

                            <?php if (!empty($booking['booking_date'])): ?>
                                <div class="small text-muted mt-2">Tanggal: <?= htmlspecialchars((string)$booking['booking_date']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="text-end">
                            <div class="small text-muted">Total</div>
                            <div class="fw-bold fs-5"><?= rupiah($total) ?></div>
                        </div>
                    </div>

                    <hr>

                    <div class="fw-semibold mb-2">Customer</div>
                    <div class="small text-muted"><?= htmlspecialchars((string)($booking['customer_name'] ?? '')) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars((string)($booking['customer_email'] ?? '')) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars((string)($booking['customer_phone'] ?? '')) ?></div>
                    <div class="mt-2" style="white-space:pre-line;">
                        <?= htmlspecialchars((string)($booking['customer_address'] ?? '')) ?>
                    </div>

                    <hr>

                    <div class="fw-semibold mb-2">Payment</div>
                    <div class="small text-muted">Method: <?= htmlspecialchars($paymentMethodLabel !== '' ? $paymentMethodLabel : 'Manual Transfer Bank') ?></div>
                    <div class="small text-muted">
                        Proof:
                        <?php if ($paymentProofPath !== ''): ?>
                            <a href="../<?= htmlspecialchars($paymentProofPath) ?>" target="_blank" rel="noopener">View</a>
                            <?php if (!empty($booking['payment_proof_uploaded_at'])): ?>
                                <span class="text-muted">(<?= htmlspecialchars((string)$booking['payment_proof_uploaded_at']) ?>)</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-danger">Belum diupload</span>
                        <?php endif; ?>
                    </div>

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
                                $startsAt = (string)($it['starts_at'] ?? '');
                            ?>
                            <div class="d-flex justify-content-between align-items-start gap-3 py-2 border-top">
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars((string)($it['name'] ?? '')) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars(ucfirst((string)($it['type'] ?? 'service'))) ?> · <?= $qty ?> × <?= rupiah($price) ?></div>
                                    <?php if ($startsAt !== ''): ?>
                                        <div class="small text-muted">Schedule: <?= htmlspecialchars($startsAt) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="fw-semibold" style="white-space:nowrap;">
                                    <?= rupiah($sub) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <hr>

                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total</span>
                            <span class="fw-bold fs-5"><?= rupiah($total) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'layout/footer.php'; ?>
