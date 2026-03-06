<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

include 'navbar.php';
include 'db/conn.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

if ($order_id <= 0) {
  header("Location: order.php");
  exit;
}

// Ambil data order (dan pastikan order milik user login)
$stmt = $conn->prepare("
  SELECT o.*, u.first_name, u.last_name, u.address, a.first_name AS admin_name
  FROM orders o
  JOIN users u ON o.user_id = u.id
  LEFT JOIN users a ON o.admin_id = a.id
  WHERE o.id = ? AND o.user_id = ?
");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
  header("Location: order.php");
  exit;
}

// Ambil item pesanan
$items = $conn->prepare("
  SELECT oi.*, p.nama_produk, p.gambar 
  FROM order_items oi
  JOIN products p ON oi.product_id = p.id
  WHERE oi.order_id = ?
");
$items->bind_param("i", $order_id);
$items->execute();
$items_result = $items->get_result();
?>

<style>
.order-detail-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 20px;
}
.order-detail-table th, .order-detail-table td {
  border: 1px solid #ccc;
  padding: 10px;
  text-align: left;
}
.order-detail-table th {
  background: #f5f5f5;
}
.order-info {
  margin: 20px 0;
}
.order-info p {
  margin: 6px 0;
}
</style>

<section class="order-detail-page" style="padding: 15px;">
  <h2>Detail Pesanan #<?= $order['id'] ?></h2>

  <div class="order-info">
    <p><strong>Tanggal:</strong> <?= date('d M Y H:i', strtotime($order['created_at'])) ?></p>
    <p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
    <p><strong>Metode Pembayaran:</strong> <?= strtoupper($order['payment_method']) ?></p>
    <p><strong>Alamat Pengiriman:</strong> <?= htmlspecialchars($order['address']) ?></p>
    <p><strong>Nama Pelanggan:</strong> <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></p>
    <?php if (!empty($order['admin_name'])): ?>
      <p><strong>Dikelola Oleh:</strong> <?= htmlspecialchars($order['admin_name']) ?></p>
    <?php endif; ?>
  </div>

  <h3>Produk Dipesan</h3>
  <table class="order-detail-table">
    <thead>
      <tr>
        <th>Gambar</th>
        <th>Produk</th>
        <th>Qty</th>
        <th>Harga Satuan</th>
        <th>Total</th>
      </tr>
    </thead>
    <tbody>
      <?php 
      $grand_total = 0;
      while ($row = $items_result->fetch_assoc()):
        $total = $row['price'] * $row['quantity'];
        $grand_total += $total;
      ?>
      <tr>
        <td><img src="<?= $row['gambar'] ?>" width="50"></td>
        <td><?= htmlspecialchars($row['nama_produk']) ?></td>
        <td><?= $row['quantity'] ?></td>
        <td>Rp<?= number_format($row['price'], 0, ',', '.') ?></td>
        <td>Rp<?= number_format($total, 0, ',', '.') ?></td>
      </tr>
      <?php endwhile; ?>
      <tr>
        <td colspan="4" style="text-align: right;"><strong>Total</strong></td>
        <td><strong>Rp<?= number_format($grand_total, 0, ',', '.') ?></strong></td>
      </tr>
    </tbody>
  </table>
</section>

<?php include 'footer.php'; ?>
