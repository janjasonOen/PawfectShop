<?php
require 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isCustomerLoggedIn = isset($_SESSION['user'])
    && is_array($_SESSION['user'])
    && (($_SESSION['user']['role'] ?? '') === 'customer');

$prefillName = '';
$prefillEmail = '';
$prefillPhone = '';
$prefillAddress = '';
$addresses = [];
$defaultAddressId = 0;
$selectedAddress = null;

$paymentMethodKey = 'bank_transfer';
$paymentMethodLabel = 'Manual Transfer Bank';

if ($isCustomerLoggedIn) {
    $userId = (int)($_SESSION['user']['id'] ?? 0);
    if ($userId > 0) {
        try {
            $u = $conn->prepare('SELECT name, email, phone, address FROM users WHERE id = ? AND role = "customer" LIMIT 1');
            $u->execute([$userId]);
            $row = $u->fetch(PDO::FETCH_ASSOC) ?: [];
            $prefillName = (string)($row['name'] ?? '');
            $prefillEmail = (string)($row['email'] ?? '');
            $prefillPhone = (string)($row['phone'] ?? '');
            $prefillAddress = (string)($row['address'] ?? '');

            // Try pull default address from user_addresses (if table exists).
            try {
                $a = $conn->prepare('SELECT id, label, recipient_name, phone, address, is_default FROM user_addresses WHERE user_id = ? AND is_active = 1 ORDER BY is_default DESC, id DESC');
                $a->execute([$userId]);
                $addresses = $a->fetchAll(PDO::FETCH_ASSOC);
                if (count($addresses) > 0) {
                    $default = $addresses[0];
                    foreach ($addresses as $candidate) {
                        if ((int)($candidate['is_default'] ?? 0) === 1) {
                            $default = $candidate;
                            break;
                        }
                    }
                    $defaultAddressId = (int)($default['id'] ?? 0);
                    $selectedAddress = $default;
                    if (!empty($default['address'])) {
                        $prefillAddress = (string)$default['address'];
                    }
                    if (!empty($default['phone'])) {
                        $prefillPhone = (string)$default['phone'];
                    }
                    if (!empty($default['recipient_name'])) {
                        $prefillName = (string)$default['recipient_name'];
                    }
                }
            } catch (Throwable $e) {
                // Ignore if table doesn't exist yet.
            }
        } catch (Throwable $e) {
            // Fallback if users table hasn't been updated yet.
            $u = $conn->prepare('SELECT name, email FROM users WHERE id = ? AND role = "customer" LIMIT 1');
            $u->execute([$userId]);
            $row = $u->fetch(PDO::FETCH_ASSOC) ?: [];
            $prefillName = (string)($row['name'] ?? '');
            $prefillEmail = (string)($row['email'] ?? '');
        }
    }
}

$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart)) {
    $cart = [];
}

$normalizedCart = [];
foreach ($cart as $id => $entry) {
    $itemId = (int)$id;
    if ($itemId <= 0) continue;
    if (is_array($entry)) {
        $qty = (int)($entry['qty'] ?? 1);
        if ($qty <= 0) $qty = 1;
        $slotId = (int)($entry['slot_id'] ?? 0);
        $normalizedCart[$itemId] = ['qty' => $qty, 'slot_id' => $slotId];
    } else {
        $qty = (int)$entry;
        if ($qty <= 0) $qty = 1;
        $normalizedCart[$itemId] = ['qty' => $qty, 'slot_id' => 0];
    }
}

$itemIds = array_keys($normalizedCart);
$itemsById = [];

if (count($itemIds) > 0) {
    $placeholders = implode(',', array_fill(0, count($itemIds), '?'));
    $stmt = $conn->prepare("SELECT id, name, type, price, stock, status, image FROM items WHERE id IN ($placeholders)");
    $stmt->execute($itemIds);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $itemsById[(int)$row['id']] = $row;
    }

    // Remove invalid ids that no longer exist.
    foreach ($itemIds as $id) {
        if (!isset($itemsById[(int)$id])) {
            unset($_SESSION['cart'][(int)$id]);
            unset($cart[(int)$id]);
            unset($normalizedCart[(int)$id]);
        }
    }
}

function rupiah($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

$shippingMethodKey = 'store_shipping';
$shippingMethodLabel = 'Store Shipping';
$storeShippingFee = 20000; // default flat fee

$total = 0;
$hasService = false;
$hasProduct = false;
$lineItems = [];

$missingServiceSchedule = false;
$invalidServiceSchedule = false;

$slotIds = [];
foreach ($normalizedCart as $entry) {
    $sid = (int)($entry['slot_id'] ?? 0);
    if ($sid > 0) {
        $slotIds[$sid] = true;
    }
}

$slotsById = [];
if (count($slotIds) > 0) {
    try {
        $ph = implode(',', array_fill(0, count($slotIds), '?'));
        $stmtS = $conn->prepare('SELECT id, service_item_id, starts_at, is_active FROM service_slots WHERE id IN (' . $ph . ')');
        $stmtS->execute(array_keys($slotIds));
        foreach ($stmtS->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $slotsById[(int)$row['id']] = $row;
        }
    } catch (Throwable $e) {
        $slotsById = [];
    }
}

$hasActiveAddresses = $isCustomerLoggedIn && count($addresses) > 0;
$canCheckout = $isCustomerLoggedIn && $hasActiveAddresses;

foreach ($normalizedCart as $id => $entry) {
    $id = (int)$id;
    $qty = (int)($entry['qty'] ?? 1);
    if ($qty <= 0) continue;
    $slotId = (int)($entry['slot_id'] ?? 0);

    $item = $itemsById[$id] ?? null;
    if (!$item) continue;

    $type = (string)($item['type'] ?? 'product');
    if ($type === 'service') {
        $hasService = true;
        if ($slotId <= 0) {
            $missingServiceSchedule = true;
        } else {
            $slot = $slotsById[$slotId] ?? null;
            if (!$slot || (int)($slot['is_active'] ?? 0) !== 1 || (int)($slot['service_item_id'] ?? 0) !== $id) {
                $invalidServiceSchedule = true;
            }
        }
    } else {
        $hasProduct = true;
    }

    $price = (float)($item['price'] ?? 0);
    $subtotal = $price * $qty;
    $total += $subtotal;

    $lineItems[] = [
        'id' => $id,
        'name' => (string)($item['name'] ?? ''),
        'type' => $type,
        'price' => $price,
        'qty' => $qty,
        'subtotal' => $subtotal,
        'service_slot_id' => ($type === 'service' ? $slotId : 0),
    ];
}
$canCheckout = $canCheckout && !$missingServiceSchedule && !$invalidServiceSchedule;

$shippingFee = $hasProduct ? $storeShippingFee : 0;
$grandTotal = $total + $shippingFee;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Checkout</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'layouts/navbar.php'; ?>

<div class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="section-title mb-1">Checkout</h3>
            <div class="text-muted">Lengkapi data untuk memproses pesananmu.</div>
        </div>
        <a class="btn btn-outline-secondary" href="cart.php">Back to Cart</a>
    </div>

    <?php if (count($lineItems) === 0): ?>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-column align-items-center text-center gap-2">
                    <div class="fs-1">🧾</div>
                    <div class="fs-5 fw-semibold">Tidak ada item untuk checkout</div>
                    <div class="text-muted">Keranjang kosong atau item tidak valid.</div>
                    <a class="btn btn-accent mt-2" href="catalog.php">Kembali ke Katalog</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php if (!empty($_GET['error'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars((string)$_GET['error']) ?>
            </div>
        <?php endif; ?>

        <?php if (!$isCustomerLoggedIn): ?>
            <div class="alert alert-warning">
                Kamu harus login sebagai customer untuk checkout. Silakan login / daftar terlebih dahulu.
            </div>
        <?php endif; ?>

        <?php if ($isCustomerLoggedIn && !$hasActiveAddresses): ?>
            <div class="alert alert-warning">
                Kamu belum punya alamat tersimpan. Tambahkan alamat dulu di <a href="customer/addresses.php">Alamat</a>.
            </div>
        <?php endif; ?>

        <?php if ($isCustomerLoggedIn && $hasService && $missingServiceSchedule): ?>
            <div class="alert alert-warning">
                Ada service yang belum dipilih jadwalnya. Pilih jadwal di halaman detail service.
            </div>
        <?php endif; ?>

        <?php if ($isCustomerLoggedIn && $hasService && $invalidServiceSchedule): ?>
            <div class="alert alert-warning">
                Jadwal service tidak valid / sudah tidak aktif. Silakan pilih ulang di halaman detail service.
            </div>
        <?php endif; ?>

        <form method="POST" action="checkout_action.php">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <div class="fw-semibold mb-3">Customer Details</div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input class="form-control" value="<?= htmlspecialchars($prefillName) ?>" readonly <?= !$isCustomerLoggedIn ? 'disabled' : '' ?>>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" value="<?= htmlspecialchars($prefillEmail) ?>" readonly <?= !$isCustomerLoggedIn ? 'disabled' : '' ?>>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input class="form-control" value="<?= htmlspecialchars($prefillPhone) ?>" readonly <?= !$isCustomerLoggedIn ? 'disabled' : '' ?>>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Saved Address</label>
                                    <?php if ($isCustomerLoggedIn && count($addresses) > 0): ?>
                                        <select class="form-select" name="address_id" id="address_id" required <?= !$isCustomerLoggedIn ? 'disabled' : '' ?>>
                                            <?php foreach ($addresses as $a): ?>
                                                <?php
                                                    $label = trim((string)($a['label'] ?? ''));
                                                    $label = $label !== '' ? $label : 'Alamat';
                                                    $optText = $label;
                                                    if ((int)($a['is_default'] ?? 0) === 1) {
                                                        $optText .= ' (Main)';
                                                    }
                                                ?>
                                                <option
                                                    value="<?= (int)$a['id'] ?>"
                                                    data-address="<?= htmlspecialchars((string)$a['address'], ENT_QUOTES) ?>"
                                                    data-phone="<?= htmlspecialchars((string)($a['phone'] ?? ''), ENT_QUOTES) ?>"
                                                    data-recipient="<?= htmlspecialchars((string)($a['recipient_name'] ?? ''), ENT_QUOTES) ?>"
                                                    <?= ((int)$a['id'] === (int)$defaultAddressId) ? 'selected' : '' ?>
                                                >
                                                    <?= htmlspecialchars($optText) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="small text-muted mt-2">Kelola alamat di <a href="customer/addresses.php">Alamat</a>.</div>

                                        <div class="border rounded-4 p-3 mt-3" id="addressPreview" style="white-space:pre-line;">
                                            <?= htmlspecialchars($prefillAddress) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-muted">Tidak ada alamat tersimpan.</div>
                                    <?php endif; ?>
                                </div>



                                <div class="col-12">
                                    <label class="form-label">Payment Method</label>
                                    <input type="hidden" name="payment_method" value="<?= htmlspecialchars($paymentMethodKey) ?>">
                                    <div class="border rounded-4 p-3">
                                        <div class="fw-semibold"><?= htmlspecialchars($paymentMethodLabel) ?></div>
                                        <div class="small text-muted mt-1">Setelah order dibuat, upload bukti pembayaran untuk dicek admin.</div>
                                    </div>
                                    <div class="small text-muted mt-2">
                                        Pembayaran belum terhubung payment gateway.
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Shipping</label>
                                    <?php if ($hasProduct): ?>
                                        <select class="form-select" name="shipping_method" required <?= !$canCheckout ? 'disabled' : '' ?>>
                                            <option value="<?= htmlspecialchars($shippingMethodKey) ?>" selected>
                                                <?= htmlspecialchars($shippingMethodLabel) ?> (<?= rupiah($storeShippingFee) ?>)
                                            </option>
                                        </select>
                                        <input type="hidden" name="shipping_fee" value="<?= (int)$shippingFee ?>">
                                        <div class="small text-muted mt-2">Kurir default: Store Shipping.</div>
                                    <?php else: ?>
                                        <input type="hidden" name="shipping_method" value="">
                                        <input type="hidden" name="shipping_fee" value="0">
                                        <div class="border rounded-4 p-3 text-muted">Tidak ada pengiriman untuk pesanan service.</div>
                                    <?php endif; ?>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Notes (optional)</label>
                                    <textarea class="form-control" name="notes" rows="3" placeholder="Catatan untuk admin / kebutuhan hewan / dll" <?= !$isCustomerLoggedIn ? 'disabled' : '' ?>></textarea>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-primary" <?= !$canCheckout ? 'disabled' : '' ?>>Place Order</button>
                                <a class="btn btn-outline-secondary" href="catalog.php">Continue Shopping</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <div class="fw-semibold mb-3">Order Summary</div>

                            <?php foreach ($lineItems as $li): ?>
                                <div class="d-flex justify-content-between align-items-start gap-3 py-2 border-top">
                                    <div>
                                        <div class="fw-semibold">
                                            <a class="text-decoration-none" href="item.php?id=<?= (int)$li['id'] ?>">
                                                <?= htmlspecialchars($li['name']) ?>
                                            </a>
                                        </div>
                                        <div class="small text-muted">
                                            <?= htmlspecialchars(ucfirst($li['type'])) ?> · <?= (int)$li['qty'] ?> × <?= rupiah($li['price']) ?>
                                        </div>
                                        <?php if (($li['type'] ?? '') === 'service'): ?>
                                            <?php
                                                $sid = (int)($li['service_slot_id'] ?? 0);
                                                $slot = $sid > 0 ? ($slotsById[$sid] ?? null) : null;
                                            ?>
                                            <div class="small text-muted">Schedule: <?= htmlspecialchars((string)($slot['starts_at'] ?? 'Belum dipilih')) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="fw-semibold" style="white-space:nowrap;">
                                        <?= rupiah($li['subtotal']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <hr>

                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Subtotal</span>
                                <span class="fw-semibold"><?= rupiah($total) ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Shipping</span>
                                <span class="fw-semibold"><?= rupiah($shippingFee) ?></span>
                            </div>
                            <div class="d-flex justify-content-between mt-2">
                                <span class="text-muted">Total</span>
                                <span class="fw-bold fs-5"><?= rupiah($grandTotal) ?></span>
                            </div>

                            <div class="text-muted small mt-2">
                                Checkout ini menyimpan order ke database (belum terhubung payment gateway).
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include 'layouts/footer.php'; ?>

<?php if ($isCustomerLoggedIn && count($addresses) > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const select = document.getElementById('address_id');
    const preview = document.getElementById('addressPreview');
    if (!select || !preview) return;

    function updatePreview() {
        const opt = select.options[select.selectedIndex];
        const addr = opt?.dataset?.address || '';
        preview.textContent = addr;
    }

    select.addEventListener('change', updatePreview);
    updatePreview();
});
</script>
<?php endif; ?>



<?php if (!$isCustomerLoggedIn && count($lineItems) > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('authModal');
    if (!modalEl || !window.bootstrap) return;

    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();

    setTimeout(() => {
        const email = document.getElementById('email');
        if (email) email.focus();
    }, 300);
});
</script>
<?php endif; ?>
</body>
</html>
