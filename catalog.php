<?php
require 'config/database.php';

$type = $_GET['type'] ?? 'product';
if (!in_array($type, ['product', 'service'], true)) {
    $type = 'product';
}

$q = trim($_GET['q'] ?? '');
$categoryId = (int)($_GET['category_id'] ?? 0);
$sort = $_GET['sort'] ?? 'newest';

$allowedSort = [
    'newest' => 'items.id DESC',
    'price_asc' => 'items.price ASC',
    'price_desc' => 'items.price DESC',
    'name_asc' => 'items.name ASC',
];
$orderBy = $allowedSort[$sort] ?? $allowedSort['newest'];

// Categories for the selected type (for filter dropdown)
$catStmt = $conn->prepare("
    SELECT DISTINCT categories.id, categories.name
    FROM categories
    JOIN items ON items.category_id = categories.id
    WHERE items.type = ?
    ORDER BY categories.name ASC
");
$catStmt->execute([$type]);
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "
    SELECT items.*, categories.name AS category
    FROM items
    JOIN categories ON items.category_id = categories.id
    WHERE items.type = ?
";
$params = [$type];

if ($q !== '') {
    $sql .= " AND (items.name LIKE ? OR items.description LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}

if ($categoryId > 0) {
    $sql .= " AND items.category_id = ?";
    $params[] = $categoryId;
}

$sql .= " ORDER BY $orderBy";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

function excerpt_text($text, $limit = 90) {
    $text = trim(strip_tags((string)$text));
    if ($text === '') return '';
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text) <= $limit) return $text;
        return mb_substr($text, 0, $limit) . '…';
    }
    if (strlen($text) <= $limit) return $text;
    return substr($text, 0, $limit) . '…';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Katalog Produk & Jasa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include 'layouts/navbar.php'; ?>
<div class="container-fluid px-3 px-lg-5 mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h3 class="section-title mb-1">
                <?= $type === 'product' ? 'Products' : 'Services' ?>
            </h3>
            <div class="text-muted">
                <?= $type === 'product'
                    ? 'Pilih produk terbaik untuk hewan kesayanganmu.'
                    : 'Pilih layanan profesional untuk hewan kesayanganmu.'; ?>
            </div>
        </div>

        <ul class="nav nav-pills">
            <li class="nav-item">
                <a class="nav-link <?= $type === 'product' ? 'active' : '' ?>" href="catalog.php?type=product">Products</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $type === 'service' ? 'active' : '' ?>" href="catalog.php?type=service">Services</a>
            </li>
        </ul>
    </div>

    <div class="row g-4">
        <!-- FILTER SIDEBAR (LEFT ON DESKTOP) -->
        <div class="col-12 col-lg-3 col-xl-2">
            <div class="card shadow-sm sticky-top" style="top: 84px;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="fw-semibold">Filters</div>
                        <a class="small" href="catalog.php?type=<?= htmlspecialchars($type) ?>">Reset</a>
                    </div>

                    <form method="GET" class="vstack gap-3">
                        <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">

                        <div>
                            <label class="form-label small text-muted">Search</label>
                            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" class="form-control form-control-sm" placeholder="Cari nama / deskripsi...">
                        </div>

                        <div>
                            <label class="form-label small text-muted">Category</label>
                            <select name="category_id" class="form-select form-select-sm">
                                <option value="0">All categories</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" <?= ((int)$c['id'] === $categoryId) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="form-label small text-muted">Sort</label>
                            <select name="sort" class="form-select form-select-sm">
                                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low → High</option>
                                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High → Low</option>
                                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A → Z</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Apply</button>

                        <div class="text-muted small">
                            <span class="fw-semibold"><?= count($items) ?></span> results
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- RESULTS -->
        <div class="col-12 col-lg-9 col-xl-10">

    <?php if (count($items) === 0): ?>
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <div class="fw-semibold">Belum ada item</div>
                            <div class="text-muted small">Silakan tambah data melalui admin.</div>
                        </div>
                        <a class="btn btn-outline-secondary" href="index.php">Kembali</a>
                    </div>
                </div>
            </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($items as $item): ?>
                <?php
                    $isProduct = ($item['type'] ?? '') === 'product';
                    $stock = $isProduct ? (int)($item['stock'] ?? 0) : null;
                    $outOfStock = $isProduct && $stock <= 0;
                    $desc = excerpt_text($item['description'] ?? '', 100);
                ?>

                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                    <div class="card h-100 shadow-sm">
                        <div class="position-relative">
                            <?php if (!empty($item['image'])): ?>
                                <a href="item.php?id=<?= (int)$item['id'] ?>" class="d-block">
                                    <img src="uploads/items/<?= htmlspecialchars($item['image']) ?>" class="card-img-top" alt="">
                                </a>
                            <?php else: ?>
                                <a href="item.php?id=<?= (int)$item['id'] ?>" class="d-block">
                                    <div class="bg-light" style="height:180px;"></div>
                                </a>
                            <?php endif; ?>

                            <span class="badge text-bg-dark position-absolute top-0 start-0 m-2">
                                <?= $isProduct ? 'Product' : 'Service' ?>
                            </span>

                            <?php if ($outOfStock): ?>
                                <span class="badge text-bg-secondary position-absolute top-0 end-0 m-2">
                                    Out of stock
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <h6 class="mb-1">
                                    <a class="text-decoration-none" href="item.php?id=<?= (int)$item['id'] ?>">
                                        <?= htmlspecialchars($item['name']) ?>
                                    </a>
                                </h6>
                            </div>

                            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                <span class="badge text-bg-light"><?= htmlspecialchars($item['category']) ?></span>
                                <?php if ($isProduct): ?>
                                    <span class="text-muted small">Stok: <?= $stock ?></span>
                                <?php endif; ?>
                            </div>

                            <?php if ($desc !== ''): ?>
                                <div class="text-muted small mb-3"><?= htmlspecialchars($desc) ?></div>
                            <?php else: ?>
                                <div class="text-muted small mb-3">&nbsp;</div>
                            <?php endif; ?>

                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="fw-bold">Rp <?= number_format($item['price']) ?></div>
                                </div>

                                <div class="d-grid gap-2">
                                    <?php if ($isProduct): ?>
                                        <form method="POST" action="cart_action.php" class="m-0">
                                            <input type="hidden" name="action" value="add">
                                            <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                            <input type="hidden" name="qty" value="1">
                                            <button type="submit" class="btn btn-primary btn-sm" <?= $outOfStock ? 'disabled' : '' ?>>
                                                Add to Cart
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <a class="btn btn-primary btn-sm" href="item.php?id=<?= (int)$item['id'] ?>">Choose Schedule</a>
                                    <?php endif; ?>

                                    <?php if (!$isProduct): ?>
                                        <a class="btn btn-outline-secondary btn-sm" href="contact.php">Consult / Booking</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'layouts/footer.php'; ?>
</body>
</html>

