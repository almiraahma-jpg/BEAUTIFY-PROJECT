<?php
session_start();
include 'koneksi.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Login dulu']);
    exit;
}

// Baca dari FormData atau JSON
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (empty($data) && !empty($_POST['payload'])) {
    $data = json_decode($_POST['payload'], true);
}

// Juga cek $_POST langsung
if (empty($data)) {
    $data = $_POST;
}

$product_id = intval($data['product_id'] ?? 0);
$rating     = intval($data['rating']     ?? 0);
$text       = trim($data['text']         ?? '');

if (!$product_id || $rating < 1 || $rating > 5 || !$text) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid', 'debug' => $data]);
    exit;
}

// Cek sudah pernah review belum
$cek = $conn->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
$cek->bind_param("ii", $product_id, $_SESSION['user_id']);
$cek->execute();
if ($cek->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Kamu sudah mengulas produk ini']);
    exit;
}

// Insert review
$stmt = $conn->prepare("INSERT INTO reviews (product_id, user_id, rating, review_text) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $product_id, $_SESSION['user_id'], $rating, $text);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Gagal insert: ' . $stmt->error]);
    exit;
}

// Update avg_rating di products
$upd = $conn->prepare("UPDATE products SET avg_rating = (SELECT AVG(rating) FROM reviews WHERE product_id = ?) WHERE id_product = ?");
$upd->bind_param("ii", $product_id, $product_id);
$upd->execute();

// Ambil avg terbaru
$avg = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM reviews WHERE product_id = ?");
$avg->bind_param("i", $product_id);
$avg->execute();
$row = $avg->get_result()->fetch_assoc();

echo json_encode([
    'success'      => true,
    'avg_rating'   => round($row['avg_rating'], 1),
    'total_review' => intval($row['total'])
]);
?>