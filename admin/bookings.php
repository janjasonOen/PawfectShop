<?php
session_start();
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require '../config/database.php';

function redirect_self(string $msg = '', bool $isError = false): void {
    $url = 'bookings.php';
    if ($msg !== '') {
        $url .= ($isError ? '?error=' : '?success=') . urlencode($msg);
    }
    header('Location: ' . $url);
    exit;
}

$validStatuses = ['pending', 'processed', 'completed', 'cancelled'];

// Update status
if (isset($_POST['update_status'])) {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $status = strtolower(trim((string)($_POST['status'] ?? '')));

    if ($bookingId <= 0) {
        redirect_self('Booking ID tidak valid.', true);
    }
    if (!in_array($status, $validStatuses, true)) {
        redirect_self('Status tidak valid.', true);
    }

    try {
        $stmt = $conn->prepare('UPDATE bookings SET status = ? WHERE id = ?');
        $stmt->execute([$status, $bookingId]);
        redirect_self('Status booking #' . $bookingId . ' diperbarui.');
    } catch (Throwable $e) {
        redirect_self('Gagal update status: ' . $e->getMessage(), true);
    }
}

$bookings = [];
try {
    $sql =
        'SELECT b.id, b.user_id, b.customer_name, b.customer_email, b.customer_phone, b.total_amount, b.booking_date, b.status, '
        . 'b.payment_method, b.payment_proof, b.payment_proof_uploaded_at, '
        . '(SELECT MIN(s.starts_at) FROM booking_items bi JOIN service_slots s ON s.id = bi.service_slot_id WHERE bi.booking_id = b.id) AS first_service_at '
        . 'FROM bookings b '
        . 'ORDER BY b.booking_date DESC, b.id DESC';

    $stmt = $conn->query($sql);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $bookings = [];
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
            <h3 class="mb-1">Bookings</h3>
            <div class="text-muted">Cek pembayaran dan update status booking service.</div>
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
            <?php if (count($bookings) === 0): ?>
                <div class="text-muted">Belum ada booking.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th style="width:90px;">Booking</th>
                                <th>Customer</th>
                                <th style="width:170px;">Service</th>
                                <th style="width:150px;">Total</th>
                                <th style="width:220px;">Payment</th>
                                <th style="width:140px;">Status</th>
                                <th style="width:210px;">Update</th>
                                <th style="width:120px;">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $b): ?>
                                <?php
                                    $id = (int)($b['id'] ?? 0);
                                    $status = (string)($b['status'] ?? 'pending');
                                    [$badge, $label] = status_badge($status);

                                    $pm = trim((string)($b['payment_method'] ?? ''));
                                    $pmLabel = $pm !== '' && isset($paymentMethods[$pm]) ? $paymentMethods[$pm] : 'Manual Transfer Bank';

                                    $proof = trim((string)($b['payment_proof'] ?? ''));
                                    $proofAt = (string)($b['payment_proof_uploaded_at'] ?? '');
                                    $serviceAt = (string)($b['first_service_at'] ?? '');
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold">#<?= $id ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars((string)($b['booking_date'] ?? '')) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars((string)($b['customer_name'] ?? '')) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars((string)($b['customer_email'] ?? '')) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars((string)($b['customer_phone'] ?? '')) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($serviceAt !== ''): ?>
                                            <div class="small"><?= htmlspecialchars($serviceAt) ?></div>
                                        <?php else: ?>
                                            <div class="small text-muted">-</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= rupiah((float)($b['total_amount'] ?? 0)) ?></div>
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
                                            <input type="hidden" name="booking_id" value="<?= $id ?>">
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
                                        <a class="btn btn-sm btn-outline-secondary" href="booking_detail.php?id=<?= $id ?>">View</a>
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
