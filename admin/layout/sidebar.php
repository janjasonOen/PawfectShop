<?php
$page = basename($_SERVER['PHP_SELF']);
function active($file) {
    global $page;
    if (is_array($file)) {
        return in_array($page, $file, true) ? 'bg-warning text-dark fw-bold' : 'text-white';
    }
    return $page === $file ? 'bg-warning text-dark fw-bold' : 'text-white';
}
?>

<div class="col-md-2 bg-dark sidebar p-3">
    <h5 class="mb-4 text-white">🐾 Petshop Admin</h5>

    <ul class="nav flex-column gap-1">
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link rounded <?= active('dashboard.php') ?>">
                Dashboard
            </a>
        </li>

        <li class="nav-item">
            <a href="categories.php" class="nav-link rounded <?= active('categories.php') ?>">
                Kategori
            </a>
        </li>

        <li class="nav-item">
            <a href="items.php" class="nav-link rounded <?= active('items.php') ?>">
                Produk & Jasa
            </a>
        </li>

        <li class="nav-item">
            <a href="schedules.php" class="nav-link rounded <?= active('schedules.php') ?>">
                Jadwal Service
            </a>
        </li>

        <li class="nav-item">
            <a href="users.php" class="nav-link rounded <?= active('users.php') ?>">
                Manajemen User
            </a>
        </li>

        <li class="nav-item">
            <a href="orders.php" class="nav-link rounded <?= active(['orders.php', 'order_detail.php']) ?>">
                Orders
            </a>
        </li>

        <li class="nav-item">
            <a href="bookings.php" class="nav-link rounded <?= active(['bookings.php', 'booking_detail.php']) ?>">
                Bookings
            </a>
        </li>

        <li class="nav-item mt-3">
            <a href="../auth/logout.php?to=admin" class="nav-link text-danger">
                Logout
            </a>
        </li>
    </ul>
</div>
