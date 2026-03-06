<?php
session_start();
require_once 'db/conn.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

$user_id = $_SESSION['user_id'];
$payment_method = $_POST['payment_method'] ?? '';

if (!$payment_method) {
  $_SESSION['checkout_error'] = "Metode pembayaran wajib dipilih.";
  header("Location: cart.php");
  exit;
}

// Upload bukti pembayaran (jika QRIS)
$bukti_path = '';
if ($payment_method === 'qris') {
  if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_OK) {
    $filename = time() . '_' . basename($_FILES['bukti_pembayaran']['name']);
    $target_dir = 'uploads/';
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
    $target_file = $target_dir . $filename;

    if (move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $target_file)) {
      $bukti_path = $target_file;
    } else {
      $_SESSION['checkout_error'] = "Gagal upload bukti pembayaran.";
      header("Location: cart.php");
      exit;
    }
  } else {
    $_SESSION['checkout_error'] = "Bukti pembayaran diperlukan untuk QRIS.";
    header("Location: cart.php");
    exit;
  }
}

// Ambil item di keranjang
$stmt = $conn->prepare("
  SELECT c.id as cart_id, c.product_id, c.quantity, 
         p.harga, p.diskon, p.stok, p.owner, p.nama_produk
  FROM cart_items c
  JOIN products p ON c.product_id = p.id
  WHERE c.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
while ($row = $result->fetch_assoc()) {
  $items[] = $row;
}

if (empty($items)) {
  $_SESSION['checkout_error'] = "Keranjang kosong.";
  header("Location: cart.php");
  exit;
}

// Validasi stok cukup
foreach ($items as $item) {
  if ($item['stok'] < $item['quantity']) {
    $_SESSION['checkout_error'] = "Stok tidak mencukupi untuk: " . $item['nama_produk'];
    header("Location: cart.php");
    exit;
  }
}

// Kelompokkan item berdasarkan admin
$grouped = [];
foreach ($items as $item) {
  $grouped[$item['owner']][] = $item;
}

// Proses checkout per admin
foreach ($grouped as $owner_id => $list_produk) {
  // Simpan order
  $stmt = $conn->prepare("
    INSERT INTO orders (user_id, admin_id, status, payment_method, bukti_pembayaran, address, created_at)
    VALUES (?, ?, 'pending', ?, ?, (SELECT address FROM users WHERE id = ?), NOW())
  ");
  $stmt->bind_param("iisss", $user_id, $owner_id, $payment_method, $bukti_path, $user_id);
  $stmt->execute();
  $order_id = $conn->insert_id;

  // Simpan item
  $stmt_item = $conn->prepare("
    INSERT INTO order_items (order_id, product_id, quantity, price)
    VALUES (?, ?, ?, ?)
  ");

  foreach ($list_produk as $item) {
    // 💰 Hitung harga diskon
    $harga_diskon = $item['harga'] * (1 - $item['diskon'] / 100);
    $stmt_item->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $harga_diskon);
    $stmt_item->execute();

    // Kurangi stok
    $conn->query("UPDATE products SET stok = GREATEST(0, stok - {$item['quantity']}) WHERE id = {$item['product_id']}");

    // Hapus dari keranjang
    $conn->query("DELETE FROM cart_items WHERE id = {$item['cart_id']}");
  }
}

$_SESSION['checkout_success'] = true;
header("Location: order.php");
exit;
?>
