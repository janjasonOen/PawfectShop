<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page = basename($_SERVER['PHP_SELF']);
function nav_active($file) {
    global $page;
    return $page === $file ? 'active' : '';
}

// Build app base path (e.g. /petshop). Ensures links work from /customer/* and /admin/* pages.
$basePath = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
$basePath = rtrim($basePath, '/');
$basePath = preg_replace('#/(customer|admin)$#', '', $basePath);
$basePath = rtrim((string)$basePath, '/');
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= htmlspecialchars($basePath) ?>/index.php">🐾 PawfectShop</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <!-- MAIN LINKS -->
            <ul class="navbar-nav me-auto ms-lg-4 mb-2 mb-lg-0 gap-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('index.php') ?>" href="<?= htmlspecialchars($basePath) ?>/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('catalog.php') ?>" href="<?= htmlspecialchars($basePath) ?>/catalog.php?type=product">Products</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('catalog.php') ?>" href="<?= htmlspecialchars($basePath) ?>/catalog.php?type=service">Services</a>
                </li>
            </ul>

            <!-- RIGHT ICONS -->
            <ul class="navbar-nav ms-auto flex-row align-items-center gap-3">
                <li class="nav-item">
                    <a class="nav-link" href="<?= htmlspecialchars($basePath) ?>/cart.php" aria-label="Cart" title="Cart">🛒</a>
                </li>

                <?php if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'customer'): ?>
                    <li class="nav-item">
                        <button class="btn btn-link nav-link p-0" type="button"
                                data-bs-toggle="modal" data-bs-target="#authModal"
                                aria-label="Account" title="Account">
                            👤
                        </button>
                    </li>
                <?php else: ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                           aria-expanded="false" title="Account">
                            👤
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li>
                                <span class="dropdown-item-text fw-semibold">
                                    Halo, <?= htmlspecialchars($_SESSION['user']['name']) ?>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= htmlspecialchars($basePath) ?>/customer/profile.php">Profil</a></li>
                            <li><a class="dropdown-item" href="<?= htmlspecialchars($basePath) ?>/customer/orders.php">Pesanan Saya</a></li>
                            <li><a class="dropdown-item" href="<?= htmlspecialchars($basePath) ?>/customer/bookings.php">Booking Saya</a></li>
                            <li><a class="dropdown-item" href="<?= htmlspecialchars($basePath) ?>/customer/addresses.php">Alamat</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= htmlspecialchars($basePath) ?>/auth/logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>


<!-- <div class="modal fade" id="loginModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="auth/customeLogin.php">
                <div class="modal-header">
                    <h5 class="modal-title">Login Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="login" class="btn btn-primary w-100">
                        Login
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="registerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="auth/customerRegister.php">
                <div class="modal-header">
                    <h5 class="modal-title">Register Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="text" name="name" class="form-control mb-3" placeholder="Nama" required>
                    <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="register" class="btn btn-primary w-100">
                        Register
                    </button>
                </div>
            </form>
        </div>
    </div>
</div> -->

<div class="modal fade" id="authModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="row g-0">
                <!-- LEFT INFO (DESKTOP) -->
                <div class="col-md-5 d-none d-md-block">
                    <div class="h-100 p-4 bg-light">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="fs-3">🐾</div>
                            <div>
                                <div class="fw-bold">PawfectShop</div>
                                <div class="text-muted small">Petshop Sehat & Ceria</div>
                            </div>
                        </div>

                        <div class="fw-semibold mb-2">Masuk untuk pengalaman lebih cepat</div>
                        <ul class="text-muted small mb-0 ps-3">
                            <li>Checkout lebih cepat & praktis</li>
                            <li>Lihat riwayat pesanan</li>
                            <li>Simpan alamat pengiriman</li>
                        </ul>

                        <hr>
                        <div class="small text-muted">
                            Kami akan cek email kamu. Jika sudah terdaftar, lanjutkan login. Jika belum, buat akun dalam 1 menit.
                        </div>
                    </div>
                </div>

                <!-- RIGHT FORM -->
                <div class="col-md-7">
                    <div class="modal-header border-0 pb-0">
                        <div>
                            <h5 class="modal-title" id="authTitle">Masuk / Daftar</h5>
                            <div class="text-muted small" id="authSubtitle">Gunakan email untuk melanjutkan.</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div id="authError" class="alert alert-danger d-none" role="alert"></div>

                        <form id="authForm" class="vstack gap-3">
                            <!-- EMAIL -->
                            <div class="form-floating">
                                <input type="email" id="email" class="form-control" placeholder="name@example.com" required>
                                <label for="email">Email</label>
                            </div>

                            <!-- NAMA (REGISTER) -->
                            <div class="form-floating d-none" id="nameField">
                                <input type="text" id="name" class="form-control" placeholder="Nama lengkap">
                                <label for="name">Nama</label>
                            </div>

                            <!-- PASSWORD -->
                            <div class="form-floating d-none" id="passwordField">
                                <input type="password" id="password" class="form-control" placeholder="Password">
                                <label for="password">Password</label>
                            </div>

                            <input type="hidden" id="mode">

                            <button type="submit" class="btn btn-primary w-100 py-2" id="submitBtn" disabled>
                                Lanjut
                            </button>

                            <div class="small text-muted">
                                Dengan melanjutkan, kamu setuju dengan kebijakan penggunaan dan privasi PawfectShop.
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
const emailInput = document.getElementById('email');
const nameField = document.getElementById('nameField');
const passField = document.getElementById('passwordField');
const submitBtn = document.getElementById('submitBtn');
const modeInput = document.getElementById('mode');
const authError = document.getElementById('authError');
const authSubtitle = document.getElementById('authSubtitle');

function showAuthError(message) {
    if (!authError) return;
    authError.textContent = message;
    authError.classList.remove('d-none');
}

function clearAuthError() {
    if (!authError) return;
    authError.textContent = '';
    authError.classList.add('d-none');
}

function resetAuthUi() {
    nameField.classList.add('d-none');
    passField.classList.add('d-none');
    modeInput.value = '';
    submitBtn.innerText = 'Lanjut';
    submitBtn.disabled = !emailInput.value.trim();
    clearAuthError();
    if (authSubtitle) authSubtitle.textContent = 'Gunakan email untuk melanjutkan.';
}

resetAuthUi();

emailInput.addEventListener('input', () => {
    resetAuthUi();
});

async function checkEmailAndUpdateUi() {
    const email = emailInput.value.trim();
    if (!email) {
        resetAuthUi();
        return;
    }

    try {
        const res = await fetch('<?= htmlspecialchars($basePath) ?>/auth/checkEmail.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'email=' + encodeURIComponent(email)
        });

        if (!res.ok) {
            throw new Error('Email check failed');
        }

        const data = await res.json();
        passField.classList.remove('d-none');
        submitBtn.disabled = false;

        if (data.exists) {
            // LOGIN
            nameField.classList.add('d-none');
            modeInput.value = 'login';
            submitBtn.innerText = 'Login';
            if (authSubtitle) authSubtitle.textContent = 'Email terdaftar. Masukkan password untuk login.';
        } else {
            // REGISTER
            nameField.classList.remove('d-none');
            modeInput.value = 'register';
            submitBtn.innerText = 'Daftar';
            if (authSubtitle) authSubtitle.textContent = 'Email belum terdaftar. Lengkapi nama & password untuk daftar.';
        }
    } catch (err) {
        console.error('Email check failed:', err);
        showAuthError('Gagal memeriksa email. Coba lagi.');
        // Keep the UI usable so user can retry.
        modeInput.value = '';
        submitBtn.disabled = false;
        submitBtn.innerText = 'Lanjut';
    }
}

document.getElementById('authForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    clearAuthError();

    // First submit: run email existence check and reveal needed fields.
    if (!modeInput.value) {
        await checkEmailAndUpdateUi();
        return;
    }

    try {
        const res = await fetch('<?= htmlspecialchars($basePath) ?>/auth/customerAuth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                email: emailInput.value,
                name: document.getElementById('name').value,
                password: document.getElementById('password').value,
                mode: modeInput.value
            })
        });

        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) {
            showAuthError(data.error || 'Gagal, coba lagi');
            return;
        }

        location.reload();
    } catch (err) {
        console.error('Auth request failed:', err);
    }
});
</script>
