<?php
require 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart)) {
    $cart = [];
}

$itemIds = array_keys($cart);
$itemsById = [];

if (count($itemIds) > 0) {
    $placeholders = implode(',', array_fill(0, count($itemIds), '?'));
    $stmt = $conn->prepare("SELECT id, name, type, price, image FROM items WHERE id IN ($placeholders)");
    $stmt->execute($itemIds);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $itemsById[(int)$row['id']] = $row;
    }

    // Remove invalid ids that no longer exist.
    foreach ($itemIds as $id) {
        if (!isset($itemsById[(int)$id])) {
            unset($_SESSION['cart'][(int)$id]);
            unset($cart[(int)$id]);
        }
    }
}

function rupiah($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

$total = 0;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Shopping Cart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'layouts/navbar.php'; ?>

<div class="container mt-4">
    <h3 class="section-title">Shopping Cart</h3>

    <?php if (count($cart) === 0): ?>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-column align-items-center text-center gap-2">
                    <div class="fs-1">🛒</div>
                    <div class="fs-5 fw-semibold">Keranjang masih kosong</div>
                    <div class="text-muted">Yuk pilih produk favoritmu dulu.</div>
                    <a class="btn btn-accent mt-2" href="catalog.php">Belanja Sekarang</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <form method="POST" action="cart_action.php">
            <input type="hidden" name="action" value="update">

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold">Items</div>
                                <div class="text-muted small"><?= count($cart) ?> item di keranjang</div>
                            </div>
                            <a class="btn btn-outline-danger btn-sm" href="cart_action.php?action=clear">Clear</a>
                        </div>

                        <div class="card-body pt-0">
                            <?php foreach ($cart as $id => $qty): ?>
                                <?php
                                    $id = (int)$id;
                                    $qty = (int)$qty;
                                    $item = $itemsById[$id] ?? null;
                                    if (!$item) continue;
                                    $price = (float)$item['price'];
                                    $subtotal = $price * $qty;
                                    $total += $subtotal;
                                ?>

                                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 py-3 border-top">
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if (!empty($item['image'])): ?>
                                            <img src="uploads/items/<?= htmlspecialchars($item['image']) ?>" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:14px;">
                                        <?php else: ?>
                                            <div style="width:72px;height:72px;border-radius:14px;" class="bg-light d-flex align-items-center justify-content-center">
                                                🐾
                                            </div>
                                        <?php endif; ?>

                                        <div>
                                            <div class="fw-semibold">
                                                <a class="text-decoration-none" href="item.php?id=<?= (int)$id ?>">
                                                    <?= htmlspecialchars($item['name']) ?>
                                                </a>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                                <span class="text-muted small"><?= rupiah($price) ?></span>
                                                <?php if (!empty($item['type'])): ?>
                                                    <span class="badge text-bg-light"><?= htmlspecialchars(ucfirst($item['type'])) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center justify-content-between gap-3">
                                        <div style="width:110px;">
                                            <label class="form-label small text-muted mb-1">Qty</label>
                                            <input type="number" class="form-control" min="0" name="qty[<?= $id ?>]" value="<?= $qty ?>">
                                        </div>

                                        <div class="text-end" style="min-width:140px;">
                                            <div class="small text-muted">Subtotal</div>
                                            <div class="fw-semibold"><?= rupiah($subtotal) ?></div>
                                        </div>

                                        <div>
                                            <a class="btn btn-outline-danger btn-sm" href="cart_action.php?action=remove&item_id=<?= $id ?>">Remove</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a class="btn btn-outline-secondary" href="catalog.php">Continue Shopping</a>
                        <button type="submit" class="btn btn-primary">Update Cart</button>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <div class="fw-semibold mb-2">Order Summary</div>

                            <div class="d-flex justify-content-between text-muted">
                                <span>Total</span>
                                <span class="fw-semibold text-dark"><?= rupiah($total) ?></span>
                            </div>

                            <hr>

                            <div class="d-grid gap-2">
                                <a class="btn btn-accent" href="contact.php">Checkout (Next)</a>
                                <small class="text-muted">
                                    Checkout belum dihubungkan ke pembayaran; ini placeholder.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include 'layouts/footer.php'; ?>
</body>
</html>
