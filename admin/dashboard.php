<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

require '../config/database.php';

// Ambil data ringkasan
$totalKategori = $conn->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$totalProduk   = $conn->query("SELECT COUNT(*) FROM items WHERE type='product'")->fetchColumn();
$totalJasa     = $conn->query("SELECT COUNT(*) FROM items WHERE type='service'")->fetchColumn();
$totalUser     = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalOrder    = $conn->query("SELECT COUNT(*) FROM orders")->fetchColumn();

include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="col-md-10 p-4">
    <h3 class="mb-4">Dashboard Admin</h3>

    <div class="row g-3">
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Kategori</h6>
                    <h3><?= $totalKategori ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Produk</h6>
                    <h3><?= $totalProduk ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Jasa</h6>
                    <h3><?= $totalJasa ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>User</h6>
                    <h3><?= $totalUser ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6>Order</h6>
                    <h3><?= $totalOrder ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <p>
            Selamat datang, <strong><?= $_SESSION['user']['name']; ?></strong>.  
            Gunakan menu di samping untuk mengelola data sistem petshop.
        </p>
    </div>
</div>

<?php include 'layout/footer.php'; ?>
