<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Belum login']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$nama    = $data['nama']     ?? '';
$email   = $data['email']    ?? '';
$telepon = $data['telepon']  ?? '';
$jk      = $data['jk']       ?? '';
$tgl     = $data['tglLahir'] ?? null;
$kota    = $data['kota']     ?? '';
$alamat  = $data['alamat']   ?? '';
$id      = $_SESSION['user_id'];

$stmt = $conn->prepare("UPDATE users SET username=?, email=?, telepon=?, jenis_kelamin=?, tgl_lahir=?, kota=?, alamat=? WHERE users_id=?");
$stmt->bind_param('sssssssi', $nama, $email, $telepon, $jk, $tgl, $kota, $alamat, $id);

if ($stmt->execute()) {
    $_SESSION['user_nama']  = $nama;
    $_SESSION['user_email'] = $email;
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}