<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

include 'navbar.php';
include 'db/conn.php';

$user_id = $_SESSION['user_id'];

// Ambil semua pesanan milik user
$stmt = $conn->prepare("
  SELECT o.*, a.first_name AS admin_name
  FROM orders o
  LEFT JOIN users a ON o.admin_id = a.id
  WHERE o.user_id = ?
  ORDER BY o.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$order_result = $stmt->get_result();
?>

<style>
.order-page {
  padding: 20px;
}
.order-table {
  overflow-x: auto;
  margin-top: 20px;
}
.order-table table {
  width: 100%;
  border-collapse: collapse;
}
.order-table th, .order-table td {
  border: 1px solid #ccc;
  padding: 10px;
  text-align: left;
}
.order-table th {
  background-color: #f5f5f5;
  font-weight: bold;
}
.order-table a {
  text-decoration: none;
  font-weight: bold;
  color: #2c3e50;
}
.status {
  padding: 4px 8px;
  border-radius: 5px;
  background: #eee;
  display: inline-block;
}
.status.pending { background: #f8c291; }
.status.diproses { background: #f6e58d; }
.status.selesai { background: #7bed9f; }
.status.dibatalkan { background: #ff6b81; }
</style>

<section class="order-page">
  <?php if (isset($_SESSION['checkout_success'])): unset($_SESSION['checkout_success']); ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
  Swal.fire({
    icon: 'success',
    title: 'Berhasil!',
    text: 'Pesanan kamu telah dibuat.',
    timer: 1800,
    showConfirmButton: false
  });
  </script>
  <?php endif; ?>

  <h2>Riwayat Pesanan</h2>

  <div class="order-table">
    <?php if ($order_result->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>ID Pesanan</th>
          <th>Tanggal</th>
          <th>Total Harga</th>
          <th>Status</th>
          <th>Admin</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($order = $order_result->fetch_assoc()):
          $order_id = $order['id'];
          $total = $conn->query("SELECT SUM(quantity * price) AS total FROM order_items WHERE order_id = $order_id")
                        ->fetch_assoc()['total'] ?? 0;
        ?>
        <tr>
          <td>#<?= $order_id ?></td>
          <td><?= date('d M Y H:i', strtotime($order['created_at'])) ?></td>
          <td>Rp<?= number_format($total, 0, ',', '.') ?></td>
          <td><span class="status <?= strtolower($order['status']) ?>"><?= ucfirst($order['status']) ?></span></td>
          <td><?= htmlspecialchars($order['admin_name'] ?? 'Tidak diketahui') ?></td>
          <td><a href="order_detail.php?id=<?= $order_id ?>">Lihat Detail</a></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p>Belum ada pesanan.</p>
    <?php endif; ?>
  </div>
</section>

<?php include 'footer.php'; ?>
