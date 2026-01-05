<?php
session_start();
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require '../config/database.php';

$services = $conn->query(
    "SELECT id, name FROM items WHERE type = 'service' AND status = 'active' ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

function redirect_self(string $error = ''): void {
    $url = 'schedules.php';
    if ($error !== '') {
        $url .= '?error=' . urlencode($error);
    }
    header('Location: ' . $url);
    exit;
}

// CREATE
if (isset($_POST['add_slot'])) {
    $serviceItemId = (int)($_POST['service_item_id'] ?? 0);
    $date = trim((string)($_POST['date'] ?? ''));
    $time = trim((string)($_POST['time'] ?? ''));
    $capacity = (int)($_POST['capacity'] ?? 1);
    if ($capacity <= 0) $capacity = 1;

    if ($serviceItemId <= 0) {
        redirect_self('Pilih service terlebih dahulu.');
    }

    if ($date === '' || $time === '') {
        redirect_self('Tanggal dan jam wajib diisi.');
    }

    $startsAt = $date . ' ' . $time . ':00';
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $startsAt);
    if (!$dt) {
        redirect_self('Format tanggal/jam tidak valid.');
    }

    $startsAt = $dt->format('Y-m-d H:i:s');

    try {
        $stmt = $conn->prepare('INSERT INTO service_slots (service_item_id, starts_at, capacity, is_active) VALUES (?, ?, ?, 1)');
        $stmt->execute([$serviceItemId, $startsAt, $capacity]);
    } catch (Throwable $e) {
        redirect_self('Gagal menambah slot: ' . $e->getMessage());
    }

    redirect_self();
}

// BULK GENERATE
if (isset($_POST['generate_slots'])) {
    $serviceItemId = (int)($_POST['service_item_id'] ?? 0);
    $startDate = trim((string)($_POST['start_date'] ?? ''));
    $endDate = trim((string)($_POST['end_date'] ?? ''));
    $startTime = trim((string)($_POST['start_time'] ?? ''));
    $endTime = trim((string)($_POST['end_time'] ?? ''));
    $intervalMin = (int)($_POST['interval_min'] ?? 60);
    $capacity = (int)($_POST['capacity'] ?? 1);
    $weekdaysOnly = isset($_POST['weekdays_only']) && (string)$_POST['weekdays_only'] === '1';

    if ($serviceItemId <= 0) {
        redirect_self('Pilih service terlebih dahulu.');
    }
    if ($startDate === '' || $endDate === '' || $startTime === '' || $endTime === '') {
        redirect_self('Tanggal dan jam operasional wajib diisi.');
    }
    if ($intervalMin <= 0) {
        $intervalMin = 60;
    }
    if ($capacity <= 0) {
        $capacity = 1;
    }

    $rangeStart = DateTime::createFromFormat('Y-m-d', $startDate);
    $rangeEnd = DateTime::createFromFormat('Y-m-d', $endDate);
    if (!$rangeStart || !$rangeEnd) {
        redirect_self('Format tanggal tidak valid.');
    }
    $rangeStart->setTime(0, 0, 0);
    $rangeEnd->setTime(0, 0, 0);
    if ($rangeEnd < $rangeStart) {
        redirect_self('End date harus >= start date.');
    }

    $testStart = DateTime::createFromFormat('Y-m-d H:i', '2000-01-01 ' . $startTime);
    $testEnd = DateTime::createFromFormat('Y-m-d H:i', '2000-01-01 ' . $endTime);
    if (!$testStart || !$testEnd) {
        redirect_self('Format jam tidak valid.');
    }
    if ($testEnd <= $testStart) {
        redirect_self('Jam tutup harus lebih besar dari jam buka.');
    }

    try {
        $insert = $conn->prepare('INSERT INTO service_slots (service_item_id, starts_at, capacity, is_active) VALUES (?, ?, ?, 1)');

        $day = clone $rangeStart;
        while ($day <= $rangeEnd) {
            if ($weekdaysOnly) {
                $dow = (int)$day->format('N'); // 1..7 (Mon..Sun)
                if ($dow >= 6) {
                    $day->modify('+1 day');
                    continue;
                }
            }

            $dayStr = $day->format('Y-m-d');
            $slot = DateTime::createFromFormat('Y-m-d H:i', $dayStr . ' ' . $startTime);
            $end = DateTime::createFromFormat('Y-m-d H:i', $dayStr . ' ' . $endTime);

            if ($slot && $end) {
                while ($slot < $end) {
                    $startsAt = $slot->format('Y-m-d H:i:s');
                    try {
                        $insert->execute([$serviceItemId, $startsAt, $capacity]);
                    } catch (PDOException $e) {
                        // Ignore duplicates (unique service_item_id + starts_at).
                        if ((string)$e->getCode() !== '23000') {
                            throw $e;
                        }
                    }

                    $slot->modify('+' . $intervalMin . ' minutes');
                }
            }

            $day->modify('+1 day');
        }
    } catch (Throwable $e) {
        redirect_self('Gagal generate slot: ' . $e->getMessage());
    }

    redirect_self();
}

// ACTIONS
if (isset($_GET['deactivate'])) {
    $id = (int)$_GET['deactivate'];
    if ($id > 0) {
        $conn->prepare('UPDATE service_slots SET is_active = 0 WHERE id = ?')->execute([$id]);
    }
    redirect_self();
}

if (isset($_GET['activate'])) {
    $id = (int)$_GET['activate'];
    if ($id > 0) {
        $conn->prepare('UPDATE service_slots SET is_active = 1 WHERE id = ?')->execute([$id]);
    }
    redirect_self();
}

// READ
$slots = [];
try {
    $stmt = $conn->query(
        'SELECT s.*, i.name AS service_name, '
        . '(SELECT COALESCE(SUM(oi.quantity),0) '
        . ' FROM order_items oi '
        . ' JOIN orders o ON o.id = oi.order_id '
        . ' WHERE oi.service_slot_id = s.id '
        . '   AND o.status IN ("pending","processed","completed")'
        . ') AS booked '
        . 'FROM service_slots s '
        . 'JOIN items i ON i.id = s.service_item_id '
        . 'ORDER BY s.starts_at DESC'
    );
    $slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $slots = [];
}

include 'layout/header.php';
include 'layout/sidebar.php';
?>

<div class="col-md-10 p-4">
    <h3 class="mb-4">Jadwal Service</h3>

    <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars((string)$_GET['error']) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-body">
            <form method="POST" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Service</label>
                    <select name="service_item_id" class="form-select" required>
                        <option value="">Pilih service</option>
                        <?php foreach ($services as $svc): ?>
                            <option value="<?= (int)$svc['id'] ?>"><?= htmlspecialchars((string)$svc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="date" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jam</label>
                    <input type="time" name="time" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Kapasitas</label>
                    <input type="number" name="capacity" class="form-control" min="1" value="1" required>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" name="add_slot" class="btn btn-primary">Tambah Slot</button>
                </div>
            </form>
            <div class="text-muted small mt-2">Customer hanya bisa memilih jadwal yang admin buat di sini.</div>

            <hr class="my-4">

            <div class="fw-semibold mb-2">Generate Slots (Bulk)</div>
            <div class="text-muted small mb-3">Buat jadwal otomatis berdasarkan rentang tanggal, jam operasional, interval, dan kapasitas.</div>

            <form method="POST" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Service</label>
                    <select name="service_item_id" class="form-select" required>
                        <option value="">Pilih service</option>
                        <?php foreach ($services as $svc): ?>
                            <option value="<?= (int)$svc['id'] ?>"><?= htmlspecialchars((string)$svc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Start date</label>
                    <input type="date" name="start_date" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">End date</label>
                    <input type="date" name="end_date" class="form-control" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Open</label>
                    <input type="time" name="start_time" class="form-control" value="09:00" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Close</label>
                    <input type="time" name="end_time" class="form-control" value="17:00" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Interval (min)</label>
                    <input type="number" name="interval_min" class="form-control" min="5" value="60" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Capacity</label>
                    <input type="number" name="capacity" class="form-control" min="1" value="1" required>
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="weekdays_only" id="weekdays_only" value="1" checked>
                        <label class="form-check-label" for="weekdays_only">Weekdays only (Mon–Fri)</label>
                    </div>
                </div>

                <div class="col-12 d-grid">
                    <button type="submit" name="generate_slots" class="btn btn-outline-primary">Generate Slots</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Service</th>
                            <th>Mulai</th>
                            <th>Kapasitas</th>
                            <th>Booked</th>
                            <th>Status</th>
                            <th width="220">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($slots) === 0): ?>
                            <tr><td colspan="7" class="text-center">Belum ada slot.</td></tr>
                        <?php endif; ?>

                        <?php foreach ($slots as $s): ?>
                            <?php
                                $active = (int)($s['is_active'] ?? 0) === 1;
                                $booked = (int)($s['booked'] ?? 0);
                                $cap = (int)($s['capacity'] ?? 1);
                            ?>
                            <tr>
                                <td><?= (int)$s['id'] ?></td>
                                <td><?= htmlspecialchars((string)($s['service_name'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string)$s['starts_at']) ?></td>
                                <td><?= $cap ?></td>
                                <td><?= $booked ?></td>
                                <td>
                                    <?php if ($active): ?>
                                        <span class="badge text-bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($active): ?>
                                        <a class="btn btn-outline-danger btn-sm" href="schedules.php?deactivate=<?= (int)$s['id'] ?>" onclick="return confirm('Nonaktifkan slot ini?')">Deactivate</a>
                                    <?php else: ?>
                                        <a class="btn btn-outline-primary btn-sm" href="schedules.php?activate=<?= (int)$s['id'] ?>">Activate</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'layout/footer.php'; ?>
