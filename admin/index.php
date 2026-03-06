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
      <h3>Pesanan Terbaru</h3>
      <table>
        <tr>
          <th>Nama Produk</th>
          <th>Order ID</th>
          <th>Tanggal Pesan</th>
          <th>Nama Pelanggan</th>
          <th>Status</th>
          <th>Total</th>
        </tr>
        <?php
        $recent_orders = $conn->prepare("
          SELECT o.id, o.created_at, o.status, u.first_name, u.last_name,
            (SELECT nama_produk FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = o.id AND p.owner = ? AND p.is_deleted = 0 LIMIT 1) AS produk_utama,
            (SELECT SUM(quantity * price) FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = o.id AND p.owner = ? AND p.is_deleted = 0) AS total
          FROM orders o
          JOIN users u ON o.user_id = u.id
          JOIN order_items oi ON o.id = oi.order_id
          JOIN products p ON oi.product_id = p.id
          WHERE p.owner = ? AND p.is_deleted = 0
          GROUP BY o.id
          ORDER BY o.created_at DESC
          LIMIT 5
        ");
        $recent_orders->bind_param("iii", $admin_id, $admin_id, $admin_id);
        $recent_orders->execute();
        $result = $recent_orders->get_result();
        while ($row = $result->fetch_assoc()):
        ?>
        <tr>
          <td><?= htmlspecialchars($row['produk_utama']) ?></td>
          <td>#<?= $row['id'] ?></td>
          <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
          <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
          <td><span class="status <?= strtolower($row['status']) ?>">● <?= ucfirst($row['status']) ?></span></td>
          <td>Rp<?= number_format($row['total'], 0, ',', '.') ?></td>
        </tr>
        <?php endwhile; ?>
      </table>
      <button class="add-product" onclick="window.location.href='order-list.php'">Kelola Pesanan</button>
    </div>

    <div class="section">
      <h3>Produk Terbaru</h3>
      <table>
        <tr>
          <th>Nama Produk</th>
          <th>Harga</th>
          <th>Stok</th>
          <th>Diskon %</th>
          <th>Detail</th>
        </tr>
        <?php
        $produk = $conn->prepare("SELECT * FROM products WHERE owner = ? AND is_deleted = 0 ORDER BY created_at DESC LIMIT 5");
        $produk->bind_param("i", $admin_id);
        $produk->execute();
        $result_produk = $produk->get_result();
        while ($row = $result_produk->fetch_assoc()):
        ?>
        <tr>
          <td><?= htmlspecialchars($row['nama_produk']) ?></td>
          <td>Rp<?= number_format($row['harga'], 0, ',', '.') ?></td>
          <td><?= $row['stok'] ?></td>
          <td><?= $row['diskon'] ?>%</td>
          <td><a class="btn-cancel" href="edit-product.php?id=<?= $row['id'] ?>" style="text-decoration: none;color:black;padding: 5px 20px;">Edit</a></td>
        </tr>
        <?php endwhile; ?>
      </table>
      <button class="add-product" onclick="window.location.href='add-product.php'">➕ ADD NEW PRODUCT</button>
    </div>
  </main>
</div>
