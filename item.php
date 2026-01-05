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

$serviceSlots = [];
$serviceSlotsByDate = [];
if ($item && !$isProduct) {
    try {
        try {
            $slotStmt = $conn->prepare(
                'SELECT s.id, s.starts_at, s.capacity, '
                . '((SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi '
                . ' JOIN orders o ON o.id = oi.order_id '
                . ' WHERE oi.service_slot_id = s.id '
                . ' AND o.status IN ("pending","processed","completed")) '
                . ' + '
                . '(SELECT COALESCE(SUM(bi.quantity),0) FROM booking_items bi '
                . ' JOIN bookings b ON b.id = bi.booking_id '
                . ' WHERE bi.service_slot_id = s.id '
                . ' AND b.status IN ("pending","processed","completed"))) AS booked '
                . 'FROM service_slots s '
                . 'WHERE s.service_item_id = ? AND s.is_active = 1 AND s.starts_at >= NOW() '
                . 'ORDER BY s.starts_at ASC'
            );
            $slotStmt->execute([(int)$item['id']]);
        } catch (PDOException $e) {
            $msg = $e->getMessage();
            $sqlState = (string)$e->getCode();
            $isMissingTable = str_contains($msg, 'doesn\'t exist') || $sqlState === '42S02';
            if (!$isMissingTable) {
                throw $e;
            }

            // Backward-compatible fallback if bookings tables aren't present yet.
            $slotStmt = $conn->prepare(
                'SELECT s.id, s.starts_at, s.capacity, '
                . '(SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi '
                . ' JOIN orders o ON o.id = oi.order_id '
                . ' WHERE oi.service_slot_id = s.id '
                . ' AND o.status IN ("pending","processed","completed")) AS booked '
                . 'FROM service_slots s '
                . 'WHERE s.service_item_id = ? AND s.is_active = 1 AND s.starts_at >= NOW() '
                . 'ORDER BY s.starts_at ASC'
            );
            $slotStmt->execute([(int)$item['id']]);
        }

        $serviceSlots = $slotStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($serviceSlots as $s) {
            $startsAt = (string)($s['starts_at'] ?? '');
            if ($startsAt === '') continue;
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $startsAt);
            if (!$dt) continue;
            $dateKey = $dt->format('Y-m-d');
            if (!isset($serviceSlotsByDate[$dateKey])) {
                $serviceSlotsByDate[$dateKey] = [];
            }
            $serviceSlotsByDate[$dateKey][] = $s;
        }
    } catch (Throwable $e) {
        $serviceSlots = [];
        $serviceSlotsByDate = [];
    }
}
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
    <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-warning">
            <?= htmlspecialchars((string)$_GET['error']) ?>
        </div>
    <?php endif; ?>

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

                                    <label class="form-label small text-muted">Schedule</label>
                                    <?php if (count($serviceSlotsByDate) > 0): ?>

                                        <div class="row g-2">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label small text-muted">Date</label>
                                                <select id="slot_date" class="form-select" required>
                                                    <?php
                                                    $dateKeys = array_keys($serviceSlotsByDate);
                                                    sort($dateKeys);
                                                    foreach ($dateKeys as $dk):
                                                    ?>
                                                        <option value="<?= htmlspecialchars($dk) ?>"><?= htmlspecialchars($dk) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label small text-muted">Slots</label>
                                                <div id="slot_summary" class="small text-muted mb-2"></div>
                                                <div id="slot_buttons" class="d-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px;"></div>
                                                <div id="slot_empty" class="small text-muted d-none mt-2"></div>
                                                <div id="slot_error" class="small text-danger d-none mt-2">Pilih jam terlebih dahulu.</div>
                                                <input type="hidden" name="slot_id" id="slot_id" value="">
                                            </div>
                                        </div>

                                        <script>
                                        document.addEventListener('DOMContentLoaded', () => {
                                            const slotIdEl = document.getElementById('slot_id');
                                            const slotButtonsEl = document.getElementById('slot_buttons');
                                            const slotSummaryEl = document.getElementById('slot_summary');
                                            const slotEmptyEl = document.getElementById('slot_empty');
                                            const slotErrorEl = document.getElementById('slot_error');
                                            const dateEl = document.getElementById('slot_date');
                                            const formEl = document.querySelector('form[action="cart_action.php"]');
                                            if (!slotIdEl || !slotButtonsEl || !slotSummaryEl || !slotEmptyEl || !slotErrorEl) return;
                                            if (!dateEl) return;

                                            const slotsByDate = <?= json_encode($serviceSlotsByDate, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                                            const availableDates = Object.keys(slotsByDate).sort();
                                            if (availableDates.length === 0) {
                                                slotSummaryEl.textContent = 'Tidak ada slot';
                                                slotButtonsEl.innerHTML = '';
                                                slotEmptyEl.classList.remove('d-none');
                                                slotEmptyEl.textContent = 'Tidak ada slot tersedia.';
                                                return;
                                            }

                                            function ymd(d) {
                                                const y = d.getFullYear();
                                                const m = String(d.getMonth() + 1).padStart(2, '0');
                                                const day = String(d.getDate()).padStart(2, '0');
                                                return `${y}-${m}-${day}`;
                                            }

                                            function parseYmd(s) {
                                                // s: YYYY-MM-DD
                                                const parts = s.split('-').map(n => parseInt(n, 10));
                                                return new Date(parts[0], (parts[1] || 1) - 1, parts[2] || 1);
                                            }

                                            function monthKey(d) {
                                                return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
                                            }

                                            let selectedSlotId = '';

                                            function clearSelection() {
                                                selectedSlotId = '';
                                                slotIdEl.value = '';
                                            }

                                            function formatTime(startsAt) {
                                                const s = String(startsAt || '');
                                                if (s.length >= 19) return s.substring(11, 16);
                                                return s;
                                            }

                                            function renderSlots(dateKey) {
                                                const list = slotsByDate[dateKey] || [];
                                                slotButtonsEl.innerHTML = '';
                                                slotErrorEl.classList.add('d-none');

                                                let fullCount = 0;
                                                let availableSlotsCount = 0;
                                                let remainingTotal = 0;

                                                for (const s of list) {
                                                    const cap = parseInt(s.capacity ?? 1, 10) || 1;
                                                    const booked = parseInt(s.booked ?? 0, 10) || 0;
                                                    const full = booked >= cap;
                                                    const remaining = Math.max(cap - booked, 0);
                                                    remainingTotal += remaining;
                                                    if (full) fullCount++;
                                                    else availableSlotsCount++;

                                                    const btn = document.createElement('button');
                                                    btn.type = 'button';
                                                    btn.dataset.slotId = String(s.id);
                                                    btn.className = 'btn btn-sm ' + (full ? 'btn-outline-secondary' : 'btn-outline-primary');
                                                    btn.disabled = full;
                                                    btn.style.textAlign = 'left';

                                                    const timeLabel = formatTime(s.starts_at);
                                                    btn.textContent = `${timeLabel} · ${booked}/${cap}` + (full ? ' (Full)' : '');

                                                    btn.addEventListener('click', () => {
                                                        selectedSlotId = String(s.id);
                                                        slotIdEl.value = selectedSlotId;
                                                        slotErrorEl.classList.add('d-none');

                                                        // Update selected state
                                                        for (const el of slotButtonsEl.querySelectorAll('button[data-slot-id]')) {
                                                            const isSelected = el.dataset.slotId === selectedSlotId;
                                                            el.classList.toggle('btn-primary', isSelected);
                                                            el.classList.toggle('btn-outline-primary', !isSelected);
                                                            el.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                                                        }
                                                    });

                                                    slotButtonsEl.appendChild(btn);
                                                }

                                                slotSummaryEl.textContent = `Slot tersedia: ${availableSlotsCount} · Kuota tersisa: ${remainingTotal} · Slot penuh: ${fullCount}`;

                                                if (list.length === 0) {
                                                    slotEmptyEl.classList.remove('d-none');
                                                    slotEmptyEl.textContent = 'Tidak ada slot pada tanggal ini.';
                                                } else if (availableSlotsCount === 0) {
                                                    slotEmptyEl.classList.remove('d-none');
                                                    slotEmptyEl.textContent = 'Semua slot pada tanggal ini penuh.';
                                                } else {
                                                    slotEmptyEl.classList.add('d-none');
                                                    slotEmptyEl.textContent = '';
                                                }
                                            }

                                            // Initial render based on dropdown
                                            clearSelection();
                                            renderSlots(dateEl.value);

                                            dateEl.addEventListener('change', () => {
                                                clearSelection();
                                                renderSlots(dateEl.value);
                                            });

                                            if (formEl) {
                                                formEl.addEventListener('submit', (e) => {
                                                    if (!slotIdEl.value) {
                                                        e.preventDefault();
                                                        slotErrorEl.classList.remove('d-none');
                                                        slotButtonsEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                                    }
                                                });
                                            }
                                        });
                                        </script>

                                        <button type="submit" class="btn btn-primary mt-2">Add Service</button>
                                    <?php else: ?>
                                        <div class="alert alert-warning mb-0">
                                            Jadwal belum tersedia. Admin perlu menambahkan slot jadwal untuk service ini.
                                        </div>
                                        <button type="button" class="btn btn-primary mt-2" disabled>Add Service</button>
                                    <?php endif; ?>
                                </form>

                                <a class="btn btn-outline-secondary" href="contact.php">Consult / Booking</a>
                            </div>
                            <div class="small text-muted mt-2">
                                Jadwal dipilih di halaman detail service, lalu dikonfirmasi saat checkout.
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
