<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin') {
    header("Location: dashboard.php");
    exit;
}

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['user'] = [
            'id'   => $admin['id'],
            'name' => $admin['name'],
            'role' => $admin['role']
        ];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Email atau password admin salah";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login | Petshop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f6fa;
        }
        .login-box {
            max-width: 420px;
            margin: 100px auto;
        }
    </style>
</head>
<body>

<div class="login-box">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h4 class="mb-1 text-center">🐾 Admin Petshop</h4>
            <p class="text-muted text-center mb-4">
                Silakan login untuk mengelola sistem
            </p>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label">Email Admin</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <button type="submit" name="login" class="btn btn-primary w-100">
                    Login
                </button>
            </form>
        </div>
    </div>

    <p class="text-center text-muted mt-3">
        © <?= date('Y') ?> Sistem Informasi Petshop
    </p>
</div>

</body>
</html>
