<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

require '../config/database.php';

// ================== CREATE ==================
if (isset($_POST['add'])) {
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role  = $_POST['role'];
    $pass  = $_POST['password'];

    // Cek email unik
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);

    if ($check->rowCount() === 0) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$name, $email, $hash, $role]);
    }
    header("Location: users.php");
    exit;
}

// ================== DELETE ==================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Proteksi: admin tidak boleh hapus dirinya sendiri
    if ($id !== (int)$_SESSION['user']['id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
    }
    header("Location: users.php");
    exit;
}

// ================== UPDATE ==================
if (isset($_POST['update'])) {
    $id    = (int)$_POST['id'];
    $name  = trim($_POST['name']);
    $role  = $_POST['role'];
    $pass  = $_POST['password']; // opsional

    if ($pass !== '') {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "UPDATE users SET name=?, role=?, password=? WHERE id=?"
        );
        $stmt->execute([$name, $role, $hash, $id]);
    } else {
        $stmt = $conn->prepare(
            "UPDATE users SET name=?, role=? WHERE id=?"
        );
        $stmt->execute([$name, $role, $id]);
    }
    header("Location: users.php");
    exit;
}

// ================== READ ==================
$users = $conn->query(
    "SELECT id, name, email, role FROM users ORDER BY id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="col-md-10 p-4">
    <h3 class="mb-4">Manajemen User</h3>

    <!-- FORM TAMBAH USER -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="POST">
                <div class="row g-2">
                    <div class="col-md-3">
                        <input type="text" name="name" class="form-control" placeholder="Nama" required>
                    </div>
                    <div class="col-md-3">
                        <input type="email" name="email" class="form-control" placeholder="Email" required>
                    </div>
                    <div class="col-md-2">
                        <select name="role" class="form-control" required>
                            <option value="customer">Customer</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="add" class="btn btn-primary w-100">
                            Tambah User
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL USER -->
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th width="220">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) === 0): ?>
                        <tr>
                            <td colspan="5" class="text-center">Belum ada user</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($users as $i => $u): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($u['name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= ucfirst($u['role']) ?></td>
                            <td>
                                <!-- EDIT -->
                                <button class="btn btn-warning btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editModal<?= $u['id'] ?>">
                                    Edit
                                </button>

                                <!-- DELETE -->
                                <?php if ($u['id'] != $_SESSION['user']['id']): ?>
                                    <a href="users.php?delete=<?= $u['id'] ?>"
                                       onclick="return confirm('Hapus user ini?')"
                                       class="btn btn-danger btn-sm">
                                        Hapus
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Current</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <!-- MODAL EDIT -->
                        <div class="modal fade" id="editModal<?= $u['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit User</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            <div class="mb-2">
                                                <input type="text" name="name" class="form-control"
                                                       value="<?= htmlspecialchars($u['name']) ?>" required>
                                            </div>
                                            <div class="mb-2">
                                                <select name="role" class="form-control" required>
                                                    <option value="customer" <?= $u['role']=='customer'?'selected':'' ?>>Customer</option>
                                                    <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Admin</option>
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <input type="password" name="password" class="form-control"
                                                       placeholder="Password baru (kosongkan jika tidak ganti)">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" name="update" class="btn btn-primary">
                                                Simpan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'layout/footer.php'; ?>
