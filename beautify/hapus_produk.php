<?php
session_start();
include 'koneksi.php';

if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // Hapus order_items dulu supaya tidak error foreign key
    $stmt1 = $conn->prepare("DELETE FROM order_items WHERE product_id = ?");
    if ($stmt1) {
        $stmt1->bind_param("i", $id);
        $stmt1->execute();
        $stmt1->close();
    }

    // Baru hapus produknya
    $stmt2 = $conn->prepare("DELETE FROM products WHERE id_product = ?");
    if ($stmt2) {
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $stmt2->close();
    }
}

header("Location: index.php");
exit;
?>