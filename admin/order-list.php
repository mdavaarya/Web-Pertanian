<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.php");
  exit;
}

include '../db/conn.php';
include 'navbar.php';

$admin_id = $_SESSION['user_id'];
?>

<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/admin.css">

<div class="admin-container">
  <?php include 'sidebar.php'; ?>

  <main class="dashboard-content">
    <div class="topbar">
      <div><a href="#">Dashboard</a></div>
      <div class="admin-profile"><i class="fas fa-user-circle"></i> ADMIN</div>
    </div>

    <h2>Daftar Pesanan Masuk</h2>
    <p class="date-range">📅 <?= date('M j, Y') ?></p>

    <div class="section">
      <h3>Pesanan untuk Produk Anda</h3>
      <table>
        <tr>
          <th>ID Pesanan</th>
          <th>Nama Pelanggan</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th>Total Produk Anda</th>
          <th>Detail</th>
        </tr>
        <?php
        $stmt = $conn->prepare("
          SELECT DISTINCT o.id, o.created_at, o.status, u.first_name, u.last_name,
            (SELECT SUM(oi.quantity * oi.price)
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = o.id AND p.owner = ?) AS total
          FROM orders o
          JOIN users u ON o.user_id = u.id
          JOIN order_items oi ON o.id = oi.order_id
          JOIN products p ON oi.product_id = p.id
          WHERE p.owner = ?
          ORDER BY o.created_at DESC
        ");
        $stmt->bind_param("ii", $admin_id, $admin_id);
        $stmt->execute();
        $orders = $stmt->get_result();

        while ($row = $orders->fetch_assoc()):
        ?>
        <tr>
          <td>#<?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
          <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
          <td><span class="status <?= strtolower($row['status']) ?>">● <?= ucfirst($row['status']) ?></span></td>
          <td>Rp<?= number_format($row['total'], 0, ',', '.') ?></td>
          <td><a href="order-detail.php?id=<?= $row['id'] ?>" class="btn-cancel">Lihat</a></td>
        </tr>
        <?php endwhile; ?>
      </table>
    </div>
  </main>
</div>
