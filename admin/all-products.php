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
      <div>
        <a href="#">Dashboard</a>
      </div>
      <div class="admin-profile">
        <i class="fas fa-user-circle"></i> ADMIN
      </div>
    </div>

    <h2>Dashboard</h2>
    <p class="date-range">📅 <?= date('M j, Y') ?></p>

    <?php
      $total_produk = $conn->query("SELECT COUNT(*) AS total FROM products WHERE owner = $admin_id AND is_deleted = 0")->fetch_assoc()['total'];
      $pesanan_masuk = $conn->query("
        SELECT COUNT(DISTINCT o.id) AS total
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.owner = $admin_id AND p.is_deleted = 0 AND o.status = 'pending'
      ")->fetch_assoc()['total'];
      $pesanan_selesai = $conn->query("
        SELECT COUNT(DISTINCT o.id) AS total
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.owner = $admin_id AND p.is_deleted = 0 AND o.status = 'selesai'
      ")->fetch_assoc()['total'];
      $total_user = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];
    ?>

    <div class="stats-box">
      <div class="card">
        <i class="fas fa-box-open"></i>
        <p>Total Produk</p>
        <strong><?= $total_produk ?> Unit</strong>
      </div>
      <div class="card">
        <i class="fas fa-inbox"></i>
        <p>Pesanan Masuk</p>
        <strong><?= $pesanan_masuk ?></strong>
      </div>
      <div class="card">
        <i class="fas fa-clipboard-check"></i>
        <p>Completed Orders</p>
        <strong><?= $pesanan_selesai ?></strong>
      </div>
      <div class="card">
        <i class="fas fa-users"></i>
        <p>Total Pengguna</p>
        <strong><?= $total_user ?></strong>
      </div>
    </div>

    <div class="section">
      <h3>Semua Produk Anda</h3>
      <table>
        <tr>
          <th>Nama Produk</th>
          <th>Harga</th>
          <th>Stok</th>
          <th>Diskon %</th>
          <th>Detail</th>
        </tr>
        <?php
        $stmt = $conn->prepare("SELECT * FROM products WHERE owner = ? AND is_deleted = 0 ORDER BY created_at DESC");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $produk = $stmt->get_result();

        while ($row = $produk->fetch_assoc()):
        ?>
        <tr>
          <td><?= htmlspecialchars($row['nama_produk']) ?></td>
          <td>Rp<?= number_format($row['harga'], 0, ',', '.') ?></td>
          <td><?= $row['stok'] ?></td>
          <td><?= $row['diskon'] ?>%</td>
          <td>
            <a class="btn-cancel" href="edit-product.php?id=<?= $row['id'] ?>" style="text-decoration: none;color:black;padding: 5px 20px;">Edit</a>
          </td>
        </tr>
        <?php endwhile; ?>
      </table>
      <button class="add-product" onclick="window.location.href='add-product.php'">➕ ADD NEW PRODUCT</button>
    </div>
  </main>
</div>
