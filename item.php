<?php
require 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: catalog.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT items.*, categories.name AS category
    FROM items
    JOIN categories ON items.category_id = categories.id
    WHERE items.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    http_response_code(404);
}

function rupiah($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

$isProduct = $item && ($item['type'] ?? '') === 'product';
$stock = $item && $isProduct ? (int)($item['stock'] ?? 0) : null;
$outOfStock = $item && $isProduct && $stock <= 0;
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= $item ? htmlspecialchars($item['name']) : 'Item not found' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'layouts/navbar.php'; ?>

<div class="container mt-4">
    <?php if (!$item): ?>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="fw-semibold">Item tidak ditemukan</div>
                        <div class="text-muted small">Mungkin item sudah dihapus atau link tidak valid.</div>
                    </div>
                    <a class="btn btn-outline-secondary" href="catalog.php">Kembali ke katalog</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="catalog.php?type=<?= htmlspecialchars($item['type']) ?>"><?= $isProduct ? 'Products' : 'Services' ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($item['name']) ?></li>
            </ol>
        </nav>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="row g-4 align-items-start">
                    <div class="col-12 col-md-5">
                        <div class="position-relative">
                            <?php if (!empty($item['image'])): ?>
                                <img src="uploads/items/<?= htmlspecialchars($item['image']) ?>" alt="" class="w-100" style="border-radius:16px;object-fit:cover;max-height:420px;">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center" style="height:340px;border-radius:16px;">
                                    <div class="text-muted">No image</div>
                                </div>
                            <?php endif; ?>

                            <span class="badge text-bg-dark position-absolute top-0 start-0 m-3">
                                <?= $isProduct ? 'Product' : 'Service' ?>
                            </span>
                            <?php if ($outOfStock): ?>
                                <span class="badge text-bg-secondary position-absolute top-0 end-0 m-3">
                                    Out of stock
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-12 col-md-7">
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge text-bg-light"><?= htmlspecialchars($item['category']) ?></span>
                            <?php if ($isProduct): ?>
                                <span class="badge text-bg-light">Stok: <?= $stock ?></span>
                            <?php endif; ?>
                        </div>

                        <h3 class="mb-2"><?= htmlspecialchars($item['name']) ?></h3>
                        <div class="fs-4 fw-bold mb-3"><?= rupiah($item['price']) ?></div>

                        <?php if (!empty($item['description'])): ?>
                            <div class="text-muted mb-4" style="white-space:pre-line;">
                                <?= htmlspecialchars($item['description']) ?>
                            </div>
                        <?php else: ?>
                            <div class="text-muted mb-4">Tidak ada deskripsi.</div>
                        <?php endif; ?>

                        <?php if ($isProduct): ?>
                            <form method="POST" action="cart_action.php" class="row g-2 align-items-end">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">

                                <div class="col-12 col-sm-4">
                                    <label class="form-label small text-muted">Qty</label>
                                    <input type="number" class="form-control" name="qty" min="1" value="1" <?= $outOfStock ? 'disabled' : '' ?>>
                                </div>

                                <div class="col-12 col-sm-8 d-grid">
                                    <button type="submit" class="btn btn-primary" <?= $outOfStock ? 'disabled' : '' ?>>
                                        Add to Cart
                                    </button>
                                </div>

                                <div class="col-12">
                                    <a class="btn btn-outline-secondary w-100" href="cart.php">View Cart</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="d-grid gap-2">
                                <form method="POST" action="cart_action.php" class="m-0">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <button type="submit" class="btn btn-primary">Add Service</button>
                                </form>

                                <a class="btn btn-outline-secondary" href="contact.php">Consult / Booking</a>
                            </div>
                            <div class="small text-muted mt-2">
                                Untuk booking jadwal, silakan hubungi kami via halaman Contact.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'layouts/footer.php'; ?>
</body>
</html>
