<?php
session_start();
include 'koneksi.php';
header('Content-Type: application/json');

// Coba php://input dulu, fallback ke $_POST
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

// Fallback jika php://input kosong (XAMPP Mac issue)
if (empty($data) && !empty($_POST['payload'])) {
    $data = json_decode($_POST['payload'], true);
}

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Koneksi DB gagal']);
    exit;
}

if (!$data || empty($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

$items         = $data['items'];
$total_price   = intval($data['total']);
$shipping_cost = intval($data['ongkir']);
$pembayaran    = $data['pembayaran'] ?? '';
$users_id      = $_SESSION['user_id'] ?? NULL;
$kode_order    = 'BTF-' . strtoupper(substr(md5(uniqid()), 0, 8));

$stmtOrder = $conn->prepare("
    INSERT INTO orders (users_id, total_price, shipping_cost, status, kode_order)
    VALUES (?, ?, ?, 'Dibayar', ?)
");
if (!$stmtOrder) {
    echo json_encode(['success' => false, 'message' => 'Query error: ' . $conn->error]);
    exit;
}
$stmtOrder->bind_param("idds", $users_id, $total_price, $shipping_cost, $kode_order);
if (!$stmtOrder->execute()) {
    echo json_encode(['success' => false, 'message' => 'Gagal simpan order: ' . $stmtOrder->error]);
    exit;
}
$order_id = $conn->insert_id;
$stmtOrder->close();

$stmtItem = $conn->prepare("
    INSERT INTO order_items (order_id, product_id, quantity, price)
    VALUES (?, ?, ?, ?)
");
if (!$stmtItem) {
    echo json_encode(['success' => false, 'message' => 'Query item error: ' . $conn->error]);
    exit;
}

$stmtUpdate = $conn->prepare("
    UPDATE products 
    SET stock = stock - ?,
        sold_count = sold_count + ?
    WHERE id_product = ?
");

foreach ($items as $item) {
    $product_id = intval($item['id'] ?? $item['id_product'] ?? 0);
    $qty        = intval($item['qty']);
    $price      = intval($item['price']);
    if ($product_id === 0) continue;
    $stmtItem->bind_param("iiii", $order_id, $product_id, $qty, $price);
    $stmtItem->execute();
    $stmtUpdate->bind_param("iii", $qty, $qty, $product_id);
    $stmtUpdate->execute();
}
$stmtItem->close();
$stmtUpdate->close();

echo json_encode(['success' => true, 'kode' => $kode_order]);
?>