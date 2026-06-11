<?php
error_reporting(0);
ini_set('display_errors', 0);
include 'koneksi.php';
header('Content-Type: application/json');

$keyword = trim($_GET['q'] ?? '');
$keyword = substr($keyword, 0, 100);

if ($keyword === '') {
    $stmt = $conn->prepare("
        SELECT p.*, c.category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id_category
        ORDER BY RAND()
        LIMIT 20
    ");
    $stmt->execute();
} else {
    $like = '%' . $keyword . '%';
    $stmt = $conn->prepare("
        SELECT p.*, c.category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id_category
        WHERE p.product_name LIKE ?
           OR p.brand         LIKE ?
           OR c.category_name LIKE ?
        ORDER BY p.sold_count DESC
        LIMIT 20
    ");
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute();
}

$result   = $stmt->get_result();
$products = [];

while ($row = $result->fetch_assoc()) {
    $isFlashSale  = $row['stock'] < 10;
    $isStarSeller = $row['sold_count'] >= 20;
    $disc         = ($isFlashSale && $row['price'] >= 100000) ? 20 : 15;
    $hargaCoret   = $row['price'];
    $hargaJual    = $isFlashSale ? round($row['price'] * (1 - $disc / 100)) : $row['price'];

    // ✅ Pakai foto dari DB, fallback ke Unsplash kalau kosong
    $imgUrl = !empty($row['image'])
        ? 'http://localhost/beautify/uploads/' . $row['image']
        : 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=400&q=80';

    $products[] = [
        'id_product'   => $row['id_product'],
        'product_name' => $row['product_name'],
        'brand'        => $row['brand'],
        'category_name'=> $row['category_name'],
        'price'        => $hargaJual,
        'hargaCoret'   => $hargaCoret,
        'disc'         => $disc,
        'stock'        => $row['stock'],
        'sold'         => $row['sold_count'] ?? 0,
        'rating'       => !empty($row['avg_rating']) ? number_format($row['avg_rating'], 1) : number_format(rand(40, 50) / 10, 1),
        'isStarSeller' => $isStarSeller,
        'isFlash'      => $isFlashSale,
        'description'  => $row['description'] ?? '',
        'img'          => $imgUrl,  // ✅ foto dari DB
    ];
}

echo json_encode(['products' => $products]);
?>