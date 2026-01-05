<?php
require '../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = $_SESSION['user'] ?? null;
if (!is_array($user) || (($user['role'] ?? '') !== 'customer')) {
    header('Location: ../index.php');
    exit;
}

$userId = (int)($user['id'] ?? 0);
if ($userId <= 0) {
    header('Location: ../index.php');
    exit;
}

function redirect_self(string $error = ''): void {
    $url = 'addresses.php';
    if ($error !== '') {
        $url .= '?error=' . urlencode($error);
    }
    header('Location: ' . $url);
    exit;
}

// Add new address
if (isset($_POST['add_address'])) {
    $label = trim((string)($_POST['label'] ?? ''));
    $recipientName = trim((string)($_POST['recipient_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $makeDefault = isset($_POST['is_default']) ? 1 : 0;

    if ($address === '') {
        redirect_self('Alamat wajib diisi.');
    }

    try {
        $conn->beginTransaction();

        if ($makeDefault) {
            $clear = $conn->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ?');
            $clear->execute([$userId]);
        }

        $ins = $conn->prepare(
            'INSERT INTO user_addresses (user_id, label, recipient_name, phone, address, is_default, is_active) '
            . 'VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        $ins->execute([
            $userId,
            ($label === '' ? null : $label),
            ($recipientName === '' ? null : $recipientName),
            ($phone === '' ? null : $phone),
            $address,
            $makeDefault,
        ]);

        // If it’s the first address, make it default.
        if (!$makeDefault) {
            $countStmt = $conn->prepare('SELECT COUNT(*) FROM user_addresses WHERE user_id = ? AND is_active = 1');
            $countStmt->execute([$userId]);
            $count = (int)$countStmt->fetchColumn();
            if ($count === 1) {
                $conn->prepare('UPDATE user_addresses SET is_default = 1 WHERE user_id = ?')->execute([$userId]);
            }
        }

        $conn->commit();
        redirect_self();
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        redirect_self('Gagal menyimpan alamat: ' . $e->getMessage());
    }
}

// Actions: set default / deactivate
if (isset($_GET['set_default'])) {
    $addressId = (int)$_GET['set_default'];
    if ($addressId > 0) {
        try {
            $conn->beginTransaction();
            $conn->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ?')->execute([$userId]);
            $conn->prepare('UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ? AND is_active = 1')->execute([$addressId, $userId]);
            $conn->commit();
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            redirect_self('Gagal set alamat utama: ' . $e->getMessage());
        }
    }
    redirect_self();
}

if (isset($_GET['deactivate'])) {
    $addressId = (int)$_GET['deactivate'];
    if ($addressId > 0) {
        try {
            $conn->beginTransaction();
            $conn->prepare('UPDATE user_addresses SET is_active = 0, is_default = 0 WHERE id = ? AND user_id = ?')->execute([$addressId, $userId]);

            // Ensure there is still a default address if any active remains.
            $hasDefault = $conn->prepare('SELECT COUNT(*) FROM user_addresses WHERE user_id = ? AND is_active = 1 AND is_default = 1');
            $hasDefault->execute([$userId]);
            if ((int)$hasDefault->fetchColumn() === 0) {
                $pick = $conn->prepare('SELECT id FROM user_addresses WHERE user_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1');
                $pick->execute([$userId]);
                $newDefaultId = (int)($pick->fetchColumn() ?: 0);
                if ($newDefaultId > 0) {
                    $conn->prepare('UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ?')->execute([$newDefaultId, $userId]);
                }
            }

            $conn->commit();
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            redirect_self('Gagal menghapus alamat: ' . $e->getMessage());
        }
    }
    redirect_self();
}

// Read addresses
$addresses = [];
try {
    $stmt = $conn->prepare('SELECT * FROM user_addresses WHERE user_id = ? AND is_active = 1 ORDER BY is_default DESC, id DESC');
    $stmt->execute([$userId]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // Table might not exist yet.
    $addresses = [];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Alamat Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php include '../layouts/navbar.php'; ?>

<div class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h3 class="section-title mb-1">Alamat Saya</h3>
            <div class="text-muted">Simpan beberapa alamat dan pilih alamat utama.</div>
        </div>
        <a class="btn btn-outline-secondary" href="../index.php">Back</a>
    </div>

    <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars((string)$_GET['error']) ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="fw-semibold mb-3">Saved Addresses</div>

                    <?php if (count($addresses) === 0): ?>
                        <div class="text-muted">Belum ada alamat. Tambahkan alamat baru.</div>
                    <?php else: ?>
                        <?php foreach ($addresses as $a): ?>
                            <div class="border rounded-4 p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <div class="fw-semibold">
                                            <?= htmlspecialchars(($a['label'] ?? '') !== '' ? (string)$a['label'] : 'Alamat') ?>
                                            <?php if ((int)($a['is_default'] ?? 0) === 1): ?>
                                                <span class="badge text-bg-dark ms-2">Main</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted">
                                            <?= htmlspecialchars((string)($a['recipient_name'] ?? '')) ?>
                                            <?= !empty($a['phone']) ? ' · ' . htmlspecialchars((string)$a['phone']) : '' ?>
                                        </div>
                                        <div class="mt-2" style="white-space:pre-line;">
                                            <?= htmlspecialchars((string)$a['address']) ?>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-column gap-2" style="min-width:160px;">
                                        <?php if ((int)($a['is_default'] ?? 0) !== 1): ?>
                                            <a class="btn btn-outline-primary btn-sm" href="addresses.php?set_default=<?= (int)$a['id'] ?>">Set Main</a>
                                        <?php endif; ?>
                                        <a class="btn btn-outline-danger btn-sm" href="addresses.php?deactivate=<?= (int)$a['id'] ?>" onclick="return confirm('Hapus alamat ini?')">Delete</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="fw-semibold mb-3">Add Address</div>
                    <form method="POST" class="vstack gap-3">
                        <div>
                            <label class="form-label">Label (optional)</label>
                            <input class="form-control" name="label" placeholder="Rumah / Kantor / dll">
                        </div>
                        <div>
                            <label class="form-label">Recipient Name (optional)</label>
                            <input class="form-control" name="recipient_name" placeholder="Nama penerima">
                        </div>
                        <div>
                            <label class="form-label">Phone (optional)</label>
                            <input class="form-control" name="phone" placeholder="08xxxxxxxxxx">
                        </div>
                        <div>
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="4" required placeholder="Alamat lengkap"></textarea>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="is_default" name="is_default">
                            <label class="form-check-label" for="is_default">Set as main address</label>
                        </div>
                        <button class="btn btn-primary" type="submit" name="add_address">Save Address</button>
                        <div class="small text-muted">Alamat utama akan dipakai otomatis saat checkout.</div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>
</body>
</html>
