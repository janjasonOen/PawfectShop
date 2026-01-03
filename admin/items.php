<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

require '../config/database.php';

// ================== CREATE ==================
if (isset($_POST['add'])) {
    $category_id = $_POST['category_id'];
    $name        = trim($_POST['name']);
    $type        = $_POST['type'];
    $price       = $_POST['price'];
    $stock       = ($type == 'product') ? $_POST['stock'] : null;
    $description = $_POST['description'];
    $imageName = null;

    if (!empty($_FILES['image']['name'])) {
        $imageName = time() . '_' . $_FILES['image']['name'];
        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            '../uploads/items/' . $imageName
        );
    }
    $stmt = $conn->prepare(
    "INSERT INTO items (category_id, name, type, price, stock, description, image)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$category_id, $name, $type, $price, $stock, $description, $imageName]);


    header("Location: items.php");
    exit;
}

// ================== DELETE ==================
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM items WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: items.php");
    exit;
}

// ================== UPDATE ==================
if (isset($_POST['update'])) {
    $id          = $_POST['id'];
    $category_id = $_POST['category_id'];
    $name        = trim($_POST['name']);
    $type        = $_POST['type'];
    $price       = $_POST['price'];
    $stock       = ($type == 'product') ? $_POST['stock'] : null;
    $description = $_POST['description'];

    $stmt = $conn->prepare(
        "UPDATE items 
         SET category_id=?, name=?, type=?, price=?, stock=?, description=? 
         WHERE id=?"
    );
    $stmt->execute([$category_id, $name, $type, $price, $stock, $description, $id]);

    header("Location: items.php");
    exit;
}

// ================== READ ==================
$items = $conn->query("
    SELECT items.*, categories.name AS category_name
    FROM items
    JOIN categories ON items.category_id = categories.id
    ORDER BY items.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$categories = $conn->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="col-md-10 p-4">
    <h3 class="mb-4">Data Produk & Jasa</h3>

    <!-- FORM TAMBAH -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="name" class="form-control" placeholder="Nama item" required>
                    </div>
                    <div class="col-md-2">
                        <select name="type" class="form-control" required>
                            <option value="">Jenis</option>
                            <option value="product">Produk</option>
                            <option value="service">Jasa</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="price" class="form-control" placeholder="Harga" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="stock" class="form-control" placeholder="Stok (produk)">
                    </div>
                    <div class="col-md-2">
                        <select name="category_id" class="form-control" required>
                            <option value="">Kategori</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <textarea name="description" class="form-control" placeholder="Deskripsi"></textarea>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" name="add" class="btn btn-primary">
                            Tambah Item
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL -->
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Gambar</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th width="180">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($items) == 0): ?>
                        <tr>
                            <td colspan="7" class="text-center">Belum ada data</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($items as $i => $item): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($item['name']) ?></td>
                            <td>
                                <?php if ($item['image']): ?>
                                    <img src="../uploads/items/<?= $item['image'] ?>" width="60">
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?= ucfirst($item['type']) ?></td>
                            <td><?= htmlspecialchars($item['category_name']) ?></td>
                            <td><?= number_format($item['price']) ?></td>
                            <td><?= $item['stock'] ?? '-' ?></td>
                            <td>
                                <a href="items.php?delete=<?= $item['id'] ?>"
                                   onclick="return confirm('Hapus item ini?')"
                                   class="btn btn-danger btn-sm">
                                    Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'layout/footer.php'; ?>
