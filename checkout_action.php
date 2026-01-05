<?php
require 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirect_with_error(string $message): void {
    header('Location: checkout.php?error=' . urlencode($message));
    exit;
}

$paymentMethodKey = 'bank_transfer';
$paymentMethodLabel = 'Manual Transfer Bank';

$shippingMethodKey = 'store_shipping';
$shippingMethodLabel = 'Store Shipping';
$storeShippingFee = 20000; // default flat fee

$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart) || count($cart) === 0) {
    redirect_with_error('Keranjang kosong.');
}

$normalizedCart = [];
foreach ($cart as $id => $entry) {
    $itemId = (int)$id;
    if ($itemId <= 0) continue;
    if (is_array($entry)) {
        $qty = (int)($entry['qty'] ?? 1);
        if ($qty <= 0) $qty = 1;
        $slotId = (int)($entry['slot_id'] ?? 0);
        $normalizedCart[$itemId] = ['qty' => $qty, 'slot_id' => $slotId];
    } else {
        $qty = (int)$entry;
        if ($qty <= 0) $qty = 1;
        $normalizedCart[$itemId] = ['qty' => $qty, 'slot_id' => 0];
    }
}

$user = $_SESSION['user'] ?? null;
if (!is_array($user) || (($user['role'] ?? '') !== 'customer')) {
    redirect_with_error('Silakan login sebagai customer untuk checkout.');
}

$userId = isset($user['id']) ? (int)$user['id'] : 0;
if ($userId <= 0) {
    redirect_with_error('Session user tidak valid. Silakan login ulang.');
}

$customerName = '';
$customerPhone = '';
$customerAddress = '';
$notes = trim((string)($_POST['notes'] ?? ''));

// Keep payment method structured; if schema doesn't support it, we will append into notes.
$notesWithPayment = $notes;
if ($notesWithPayment !== '') {
    $notesWithPayment .= "\n";
}
$notesWithPayment .= 'Payment Method: ' . $paymentMethodLabel;

// Always use data from logged-in user.
$uStmt = $conn->prepare('SELECT name, email, phone FROM users WHERE id = ? AND role = "customer" LIMIT 1');
$uStmt->execute([$userId]);
$uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
if (!$uRow) {
    redirect_with_error('User tidak ditemukan.');
}
$customerEmail = (string)($uRow['email'] ?? '');
if ($customerEmail === '') {
    redirect_with_error('Email user tidak valid.');
}

$customerName = (string)($uRow['name'] ?? '');
$userPhone = (string)($uRow['phone'] ?? '');

// Require selecting a saved address.
$addressId = (int)($_POST['address_id'] ?? 0);
if ($addressId <= 0) {
    redirect_with_error('Pilih alamat untuk checkout.');
}

try {
    $aStmt = $conn->prepare('SELECT recipient_name, phone, address FROM user_addresses WHERE id = ? AND user_id = ? AND is_active = 1 LIMIT 1');
    $aStmt->execute([$addressId, $userId]);
    $aRow = $aStmt->fetch(PDO::FETCH_ASSOC);
    if (!$aRow) {
        redirect_with_error('Alamat tidak ditemukan.');
    }
    $customerAddress = trim((string)($aRow['address'] ?? ''));
    if ($customerAddress === '') {
        redirect_with_error('Alamat tidak valid.');
    }

    $addrPhone = trim((string)($aRow['phone'] ?? ''));
    $customerPhone = $addrPhone !== '' ? $addrPhone : trim($userPhone);
    if ($customerPhone === '') {
        redirect_with_error('Nomor telepon belum tersedia. Tambahkan di alamat.');
    }

    $recipient = trim((string)($aRow['recipient_name'] ?? ''));
    if ($recipient !== '') {
        $customerName = $recipient;
    }
} catch (Throwable $e) {
    redirect_with_error('Alamat belum siap. Jalankan update database (user_addresses).');
}


$serviceSlotMap = [];

$itemIds = array_keys($normalizedCart);
$placeholders = implode(',', array_fill(0, count($itemIds), '?'));
$stmt = $conn->prepare("SELECT id, name, type, price, stock, status FROM items WHERE id IN ($placeholders)");
$stmt->execute($itemIds);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$itemsById = [];
foreach ($rows as $row) {
    $itemsById[(int)$row['id']] = $row;
}

$hasService = false;
$hasProduct = false;
$total = 0.0;
$lineItems = [];

foreach ($normalizedCart as $id => $entry) {
    $id = (int)$id;
    $qty = (int)($entry['qty'] ?? 1);
    $slotId = (int)($entry['slot_id'] ?? 0);
    if ($qty <= 0) {
        continue;
    }

    $item = $itemsById[$id] ?? null;
    if (!$item) {
        redirect_with_error('Ada item di keranjang yang sudah tidak tersedia. Silakan update cart.');
    }

    if (($item['status'] ?? 'active') !== 'active') {
        redirect_with_error('Ada item di keranjang yang tidak aktif. Silakan update cart.');
    }

    $type = (string)($item['type'] ?? 'product');
    $price = (float)($item['price'] ?? 0);

    if ($type === 'service') {
        $hasService = true;
        if ($slotId <= 0) {
            redirect_with_error('Ada service yang belum dipilih jadwalnya. Pilih jadwal di halaman detail service.');
        }
        $serviceSlotMap[$id] = $slotId;
    } else {
        $hasProduct = true;
        $stock = (int)($item['stock'] ?? 0);
        if ($qty > $stock) {
            redirect_with_error('Stok tidak cukup untuk: ' . (string)($item['name'] ?? 'item') . '.');
        }
    }

    $total += ($price * $qty);
    $lineItems[] = [
        'item_id' => $id,
        'qty' => $qty,
        'price' => $price,
        'type' => $type,
        'service_slot_id' => ($type === 'service' ? $slotId : null),
    ];
}

// Shipping: only for product orders
$shippingMethod = null;
$shippingFee = 0;
if ($hasProduct) {
    $shippingMethod = $shippingMethodKey;
    $shippingFee = $storeShippingFee;

    $postedShippingMethod = trim((string)($_POST['shipping_method'] ?? ''));
    $postedShippingFee = (int)($_POST['shipping_fee'] ?? 0);

    // Accept only known method/fee (defense-in-depth)
    if ($postedShippingMethod !== '' && $postedShippingMethod !== $shippingMethodKey) {
        redirect_with_error('Shipping method tidak valid.');
    }
    if ($postedShippingFee !== 0 && $postedShippingFee !== $storeShippingFee) {
        redirect_with_error('Shipping fee tidak valid.');
    }
}

$itemsTotal = $total;
$total = $itemsTotal + $shippingFee;

// Keep a readable fallback in notes for older schemas
$notesWithPayment .= "\n" . 'Shipping: ' . ($shippingMethod ? $shippingMethodLabel : 'None') . ' (' . (string)$shippingFee . ')';

if ($total <= 0) {
    redirect_with_error('Total order tidak valid.');
}

$productLineItems = array_values(array_filter($lineItems, fn($li) => ($li['type'] ?? '') !== 'service'));
$serviceLineItems = array_values(array_filter($lineItems, fn($li) => ($li['type'] ?? '') === 'service'));

$productsTotal = 0.0;
foreach ($productLineItems as $li) {
    $productsTotal += ((float)($li['price'] ?? 0) * (int)($li['qty'] ?? 0));
}
$servicesTotal = 0.0;
foreach ($serviceLineItems as $li) {
    $servicesTotal += ((float)($li['price'] ?? 0) * (int)($li['qty'] ?? 0));
}

$serviceDatetime = null;
if ($hasService) {
    // Slots are chosen on the service detail page and stored in cart.
}

// For product orders, address should exist. For service-only orders, address is optional.
if (!$hasProduct) {
    // If the customer doesn't have a phone in users or address, require them to add one.
    if (trim($customerPhone) === '') {
        redirect_with_error('Nomor telepon belum tersedia. Tambahkan nomor telepon di alamat.');
    }
}


// Best-effort: persist profile fields for next checkout.
try {
    $upd = $conn->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ? AND role = "customer"');
    $upd->execute([
        $customerName,
        ($customerPhone === '' ? null : $customerPhone),
        ($customerAddress === '' ? null : $customerAddress),
        $userId,
    ]);
    $_SESSION['user']['name'] = $customerName;
    $_SESSION['user']['email'] = $customerEmail;
    $_SESSION['user']['phone'] = $customerPhone;
    $_SESSION['user']['address'] = $customerAddress;
} catch (Throwable $e) {
    // ignore
}

try {
    $conn->beginTransaction();

    $createdOrderId = null;
    $createdBookingId = null;

    // Create ORDER (products only)
    if (count($productLineItems) > 0) {
        $orderId = null;
        try {
            $insertOrder = $conn->prepare(
                'INSERT INTO orders (user_id, customer_name, customer_email, customer_phone, customer_address, notes, payment_method, shipping_method, shipping_fee, service_datetime, total_amount, status) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
            );
            $insertOrder->execute([
                $userId,
                $customerName,
                $customerEmail,
                $customerPhone,
                $customerAddress,
                ($notes === '' ? null : $notes),
                $paymentMethodKey,
                $shippingMethod,
                $shippingFee,
                null,
                ($productsTotal + $shippingFee),
            ]);
            $orderId = (int)$conn->lastInsertId();
        } catch (PDOException $e) {
            $msg = $e->getMessage();
            $sqlState = (string)$e->getCode();
            $isUnknownColumn = str_contains($msg, 'Unknown column') || $sqlState === '42S22';
            if (!$isUnknownColumn) {
                throw $e;
            }

            // Old schema: store extra info inside notes.
            try {
                $insertOrder = $conn->prepare(
                    'INSERT INTO orders (user_id, customer_name, customer_email, customer_phone, customer_address, notes, service_datetime, total_amount, status) '
                    . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, "pending")'
                );
                $insertOrder->execute([
                    $userId,
                    $customerName,
                    $customerEmail,
                    $customerPhone,
                    $customerAddress,
                    ($notesWithPayment === '' ? null : $notesWithPayment),
                    null,
                    ($productsTotal + $shippingFee),
                ]);
            } catch (Throwable $e2) {
                $insertOrder = $conn->prepare('INSERT INTO orders (user_id, status) VALUES (?, "pending")');
                $insertOrder->execute([$userId]);
            }
            $orderId = (int)$conn->lastInsertId();
        }

        $insertOrderItem = $conn->prepare('INSERT INTO order_items (order_id, item_id, service_slot_id, quantity, price) VALUES (?, ?, ?, ?, ?)');
        $dec = $conn->prepare('UPDATE items SET stock = stock - ? WHERE id = ? AND stock IS NOT NULL AND stock >= ?');

        foreach ($productLineItems as $li) {
            $qty = (int)($li['qty'] ?? 0);
            $itemId = (int)($li['item_id'] ?? 0);
            if ($qty <= 0 || $itemId <= 0) {
                continue;
            }

            $insertOrderItem->execute([$orderId, $itemId, null, $qty, $li['price']]);

            // Atomic stock decrement.
            $dec->execute([$qty, $itemId, $qty]);
            if ($dec->rowCount() === 0) {
                throw new RuntimeException('Stok berubah. Silakan ulangi checkout.');
            }
        }

        $createdOrderId = $orderId;
    }

    // Create BOOKING (services only)
    if (count($serviceLineItems) > 0) {
        // Ensure bookings table exists
        try {
            $conn->query('SELECT 1 FROM bookings LIMIT 1');
        } catch (Throwable $e) {
            throw new RuntimeException('Table bookings belum ada. Import/update database untuk fitur booking.');
        }

        $bookingServiceDatetime = null;
        $insertBooking = $conn->prepare(
            'INSERT INTO bookings (user_id, customer_name, customer_email, customer_phone, customer_address, notes, payment_method, service_datetime, total_amount, status) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
        );
        $insertBooking->execute([
            $userId,
            $customerName,
            $customerEmail,
            $customerPhone,
            $customerAddress,
            ($notes === '' ? null : $notes),
            $paymentMethodKey,
            null,
            $servicesTotal,
        ]);
        $bookingId = (int)$conn->lastInsertId();

        $insertBookingItem = $conn->prepare('INSERT INTO booking_items (booking_id, item_id, service_slot_id, quantity, price) VALUES (?, ?, ?, ?, ?)');

        foreach ($serviceLineItems as $li) {
            $svcItemId = (int)($li['item_id'] ?? 0);
            $serviceSlotId = (int)($li['service_slot_id'] ?? 0);
            $requestedQty = (int)($li['qty'] ?? 1);
            if ($requestedQty <= 0) $requestedQty = 1;
            if ($svcItemId <= 0 || $serviceSlotId <= 0) {
                throw new RuntimeException('Slot jadwal tidak valid.');
            }

            // Lock slot and enforce capacity + ownership.
            $slotRowStmt = $conn->prepare('SELECT id, service_item_id, starts_at, capacity, is_active FROM service_slots WHERE id = ? FOR UPDATE');
            $slotRowStmt->execute([$serviceSlotId]);
            $slot = $slotRowStmt->fetch(PDO::FETCH_ASSOC);
            if (!$slot || (int)($slot['is_active'] ?? 0) !== 1) {
                throw new RuntimeException('Slot jadwal tidak valid.');
            }
            if ((int)($slot['service_item_id'] ?? 0) !== $svcItemId) {
                throw new RuntimeException('Slot tidak sesuai dengan service yang dipilih.');
            }

            $cap = (int)($slot['capacity'] ?? 1);
            if ($cap <= 0) $cap = 1;

            // Count booked qty from BOTH orders + bookings
            $bookedStmt = $conn->prepare(
                'SELECT '
                . '  (SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi '
                . '   JOIN orders o ON o.id = oi.order_id '
                . '   WHERE oi.service_slot_id = ? '
                . '   AND o.status IN ("pending","processed","completed")) '
                . ' +'
                . '  (SELECT COALESCE(SUM(bi.quantity),0) FROM booking_items bi '
                . '   JOIN bookings b ON b.id = bi.booking_id '
                . '   WHERE bi.service_slot_id = ? '
                . '   AND b.status IN ("pending","processed","completed"))'
            );
            $bookedStmt->execute([$serviceSlotId, $serviceSlotId]);
            $booked = (int)$bookedStmt->fetchColumn();
            if (($booked + $requestedQty) > $cap) {
                throw new RuntimeException('Jadwal sudah penuh. Silakan pilih slot lain.');
            }

            if ($bookingServiceDatetime === null) {
                $bookingServiceDatetime = (string)($slot['starts_at'] ?? null);
            }

            $insertBookingItem->execute([$bookingId, $svcItemId, $serviceSlotId, $requestedQty, $li['price']]);
        }

        if ($bookingServiceDatetime !== null) {
            $conn->prepare('UPDATE bookings SET service_datetime = ? WHERE id = ?')->execute([$bookingServiceDatetime, $bookingId]);
        }

        $createdBookingId = $bookingId;
    }

    $conn->commit();
    unset($_SESSION['cart']);

    $qs = [];
    if ($createdOrderId !== null) $qs[] = 'order_id=' . (int)$createdOrderId;
    if ($createdBookingId !== null) $qs[] = 'booking_id=' . (int)$createdBookingId;
    $target = 'checkout_success.php' . (count($qs) ? ('?' . implode('&', $qs)) : '');
    header('Location: ' . $target);
    exit;
} catch (Throwable $e) {
    if ($conn instanceof PDO && $conn->inTransaction()) {
        $conn->rollBack();
    }
    redirect_with_error('Gagal membuat order: ' . $e->getMessage());
}
