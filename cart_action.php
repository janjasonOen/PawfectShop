<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'config/database.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function cart_redirect(string $to): void {
    header('Location: ' . $to);
    exit;
}

function get_cart_qty($entry): int {
    if (is_array($entry)) {
        $qty = (int)($entry['qty'] ?? 1);
        return $qty > 0 ? $qty : 1;
    }
    $qty = (int)$entry;
    return $qty > 0 ? $qty : 1;
}

function get_cart_slot_id($entry): int {
    if (!is_array($entry)) return 0;
    return (int)($entry['slot_id'] ?? 0);
}

switch ($action) {
    case 'add': {
        $itemId = (int)($_POST['item_id'] ?? $_GET['item_id'] ?? 0);
        if ($itemId <= 0) {
            cart_redirect('catalog.php');
        }

        try {
            $it = $conn->prepare('SELECT id, type, status FROM items WHERE id = ? LIMIT 1');
            $it->execute([$itemId]);
            $item = $it->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $item = false;
        }

        if (!$item || (($item['status'] ?? 'active') !== 'active')) {
            cart_redirect('catalog.php');
        }

        $type = (string)($item['type'] ?? 'product');
        if ($type === 'service') {
            $slotId = (int)($_POST['slot_id'] ?? 0);
            if ($slotId <= 0) {
                cart_redirect('item.php?id=' . $itemId . '&error=' . urlencode('Pilih jadwal terlebih dahulu.'));
            }

            try {
                $s = $conn->prepare('SELECT id FROM service_slots WHERE id = ? AND service_item_id = ? AND is_active = 1 AND starts_at >= NOW() LIMIT 1');
                $s->execute([$slotId, $itemId]);
                $ok = (bool)$s->fetchColumn();
            } catch (Throwable $e) {
                $ok = false;
            }

            if (!$ok) {
                cart_redirect('item.php?id=' . $itemId . '&error=' . urlencode('Slot jadwal tidak valid / sudah tidak tersedia.'));
            }

            $existing = $_SESSION['cart'][$itemId] ?? null;
            $existingSlot = get_cart_slot_id($existing);
            if ($existingSlot === $slotId) {
                // Keep qty at 1 for service bookings.
                $_SESSION['cart'][$itemId] = ['qty' => 1, 'slot_id' => $slotId];
            } else {
                // Overwrite with the newly selected slot.
                $_SESSION['cart'][$itemId] = ['qty' => 1, 'slot_id' => $slotId];
            }

            cart_redirect('cart.php');
        }

        $qty = (int)($_POST['qty'] ?? $_GET['qty'] ?? 1);
        if ($qty < 1) {
            $qty = 1;
        }
        $existing = $_SESSION['cart'][$itemId] ?? 0;
        $_SESSION['cart'][$itemId] = (int)(get_cart_qty($existing) + $qty);
        cart_redirect('cart.php');
    }

    case 'update': {
        $qtyById = $_POST['qty'] ?? [];
        if (is_array($qtyById)) {
            foreach ($qtyById as $id => $qty) {
                $itemId = (int)$id;
                $qty = (int)$qty;
                if ($itemId <= 0) {
                    continue;
                }

                $existing = $_SESSION['cart'][$itemId] ?? null;

                if ($qty <= 0) {
                    unset($_SESSION['cart'][$itemId]);
                } else {
                    if (is_array($existing)) {
                        // Service booking: keep qty fixed at 1.
                        $slotId = get_cart_slot_id($existing);
                        $_SESSION['cart'][$itemId] = ['qty' => 1, 'slot_id' => $slotId];
                    } else {
                        $_SESSION['cart'][$itemId] = $qty;
                    }
                }
            }
        }
        cart_redirect('cart.php');
    }

    case 'remove': {
        $itemId = (int)($_POST['item_id'] ?? $_GET['item_id'] ?? 0);
        if ($itemId > 0) {
            unset($_SESSION['cart'][$itemId]);
        }
        cart_redirect('cart.php');
    }

    case 'clear': {
        $_SESSION['cart'] = [];
        cart_redirect('cart.php');
    }

    default:
        cart_redirect('catalog.php');
}
