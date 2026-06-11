<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$id   = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username, email, telepon, jenis_kelamin, tgl_lahir, kota, alamat FROM users WHERE users_id=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if ($row) {
    echo json_encode([
        'success' => true,
        'profil'  => [
            'nama'     => $row['username'],
            'email'    => $row['email'],
            'telepon'  => $row['telepon']  ?? '',
            'jk'       => $row['jenis_kelamin'] ?? '',
            'tglLahir' => $row['tgl_lahir'] ?? '',
            'kota'     => $row['kota']    ?? '',
            'alamat'   => $row['alamat']  ?? '',
        ]
    ]);
} else {
    echo json_encode(['success' => false]);
}