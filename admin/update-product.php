<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.php");
  exit;
}

include '../db/conn.php';

$id = (int) $_POST['id'];
$nama = $_POST['nama_produk'];
$deskripsi = $_POST['deskripsi'];
$ukuran = $_POST['ukuran'];
$stok = (int) $_POST['stok'];
$harga = (int) $_POST['harga'];
$diskon = (int) $_POST['diskon'];
$alamat = $_POST['alamat_toko'];

// Upload gambar jika ada
if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
  $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
  $filename = 'uploads/' . 'produk_' . time() . '.' . $ext;
  if (!is_dir('uploads')) {
    mkdir('uploads', 0777, true);
  }
  move_uploaded_file($_FILES['gambar']['tmp_name'], '../' . $filename);
  $stmt = $conn->prepare("UPDATE products SET nama_produk=?, deskripsi=?, ukuran=?, stok=?, harga=?, diskon=?, alamat_toko=?, gambar=? WHERE id=?");
  $stmt->bind_param("sssiiissi", $nama, $deskripsi, $ukuran, $stok, $harga, $diskon, $alamat, $filename, $id);
} else {
  $stmt = $conn->prepare("UPDATE products SET nama_produk=?, deskripsi=?, ukuran=?, stok=?, harga=?, diskon=?, alamat_toko=? WHERE id=?");
  $stmt->bind_param("sssiiisi", $nama, $deskripsi, $ukuran, $stok, $harga, $diskon, $alamat, $id);
}

$stmt->execute();
header("Location: index.php");
exit;
