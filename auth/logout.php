<?php
session_start();

$to = $_GET['to'] ?? null;
$role = $_SESSION['user']['role'] ?? null;

$redirect = '../index.php';
if ($to === 'admin' || $role === 'admin') {
	$redirect = '../admin/login.php';
}

// Hapus semua session
session_unset();
session_destroy();

header("Location: $redirect");
exit;
