<?php
session_start();
include 'koneksi.php';
header('Content-Type: application/json');

$users_id = $_SESSION['user_id'] ?? null;
if (!$users_id) {
    echo json_encode(['orders' => [], 'debug' => 'no session']);
    exit;
}

// Cek kolom yang tersedia di tabel orders
$cols = [];
$r = $conn->query("SHOW COLUMNS FROM orders");
while ($row = $r->fetch_assoc()) $cols[] = $row['Field'];

$tglCol = in_array('created_at', $cols) ? 'created_at' 
        : (in_array('order_date', $cols) ? 'order_date' 
        : null);

$tglSelect = $tglCol ? "o.$tglCol as tanggal_raw" : "NULL as tanggal_raw";

$sql = "
    SELECT o.order_id, o.kode_order, o.status, o.total_price, o.shipping_cost,
           $tglSelect,
           COUNT(oi.id) as jumlah_item
    FROM orders o
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    WHERE o.users_id = ?
    GROUP BY o.order_id
    ORDER BY o.order_id DESC
    LIMIT 50
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['orders' => [], 'debug' => 'prepare error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $users_id);
$stmt->execute();
$res = $stmt->get_result();

$orders = [];
while ($row = $res->fetch_assoc()) {
    $tgl = !empty($row['tanggal_raw'])
        ? date('d M Y, H:i', strtotime($row['tanggal_raw'])) . ' WIB'
        : '-';

    $stmtItems = $conn->prepare("
        SELECT oi.quantity as qty, oi.price,
               p.product_name as name,
               p.image as img
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id_product
        WHERE oi.order_id = ?
    ");

    $items = [];
    if ($stmtItems) {
        $stmtItems->bind_param("i", $row['order_id']);
        $stmtItems->execute();
        $itemRes = $stmtItems->get_result();
        while ($item = $itemRes->fetch_assoc()) {
            $item['img'] = !empty($item['img'])
                ? 'http://localhost/beautify/uploads/' . $item['img']
                : 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?w=100';
            $items[] = $item;
        }
    }

    $orders[] = [
        'kode_order'    => $row['kode_order'],
        'status'        => $row['status'],
        'total_price'   => $row['total_price'],
        'shipping_cost' => $row['shipping_cost'],
        'jumlah_item'   => $row['jumlah_item'],
        'tanggal'       => $tgl,
        'items'         => $items,
    ];
}

echo json_encode(['orders' => $orders]);