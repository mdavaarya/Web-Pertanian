<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.php");
  exit;
}

include '../db/conn.php';

$admin_id = $_SESSION['user_id'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Validasi: pastikan produk milik admin
$get = $conn->prepare("SELECT gambar FROM products WHERE id = ? AND owner = ?");
$get->bind_param("ii", $id, $admin_id);
$get->execute();
$result = $get->get_result();

if ($result->num_rows === 0) {
  $_SESSION['delete_error'] = "Produk tidak ditemukan atau bukan milik Anda.";
  header("Location: index.php");
  exit;
}

$gambar = $result->fetch_assoc()['gambar'] ?? '';
if ($gambar && file_exists("../" . $gambar)) {
  unlink("../" . $gambar);
}

// Lakukan soft delete
$stmt = $conn->prepare("UPDATE products SET is_deleted = 1 WHERE id = ? AND owner = ?");
$stmt->bind_param("ii", $id, $admin_id);
$stmt->execute();

$_SESSION['delete_success'] = "Produk berhasil dihapus.";
header("Location: index.php");
exit;
