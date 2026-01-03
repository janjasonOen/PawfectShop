<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function cart_redirect(string $to): void {
    header('Location: ' . $to);
    exit;
}

switch ($action) {
    case 'add': {
        $itemId = (int)($_POST['item_id'] ?? $_GET['item_id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? $_GET['qty'] ?? 1);
        if ($itemId <= 0) {
            cart_redirect('catalog.php');
        }
        if ($qty < 1) {
            $qty = 1;
        }
        $_SESSION['cart'][$itemId] = (int)(($_SESSION['cart'][$itemId] ?? 0) + $qty);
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
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$itemId]);
                } else {
                    $_SESSION['cart'][$itemId] = $qty;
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
