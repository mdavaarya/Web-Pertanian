<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.php");
  exit;
}

include '../db/conn.php';
include 'navbar.php';

function getfullurl($order){
  $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
  $host = $_SERVER['HTTP_HOST'];
  $current_path = dirname($_SERVER['SCRIPT_NAME']);
  $project_root = str_replace('/admin', '', $current_path);
  $base_url = $protocol . $host . $project_root . '/';
  return $base_url . ltrim($order['bukti_pembayaran'], '/');
}

$admin_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Validasi: apakah admin punya produk di order ini
$cek = $conn->prepare("
  SELECT COUNT(*) as found
  FROM order_items oi
  JOIN products p ON oi.product_id = p.id
  WHERE oi.order_id = ? AND p.owner = ?
");
$cek->bind_param("ii", $order_id, $admin_id);
$cek->execute();
$valid = $cek->get_result()->fetch_assoc();

if ($valid['found'] == 0) {
  header("Location: order-list.php");
  exit;
}

// Update status jika dikirim POST
if (isset($_POST['status'])) {
  $status = $_POST['status'];
  $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
  $stmt->bind_param("si", $status, $order_id);
  $stmt->execute();
  header("Location: order-detail.php?id=$order_id");
  exit;
}

// Ambil data order & user
$stmt = $conn->prepare("
  SELECT o.*, u.first_name, u.last_name, u.email
  FROM orders o 
  JOIN users u ON o.user_id = u.id 
  WHERE o.id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

// Ambil produk milik admin di order ini
$stmt_items = $conn->prepare("
  SELECT oi.*, p.nama_produk 
  FROM order_items oi
  JOIN products p ON oi.product_id = p.id
  WHERE oi.order_id = ? AND p.owner = ?
");
$stmt_items->bind_param("ii", $order_id, $admin_id);
$stmt_items->execute();
$items = $stmt_items->get_result();

// Hitung total
$total = 0;
$items_data = [];
while ($item = $items->fetch_assoc()) {
  $items_data[] = $item;
  $total += $item['quantity'] * $item['price'];
}
?>

<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div class="admin-container">
  <?php include 'sidebar.php'; ?>
  <main class="dashboard-content">
    <div class="topbar">
      <div>
        <h2>Orders Details</h2>
        <p class="breadcrumb">Home > Order List > Order Details</p>
      </div>
    </div>

    <!-- Order Header -->
    <div class="order-header">
      <div>
        <h3>Orders ID: #<?= $order['id'] ?> 
          <span class="badge <?= strtolower($order['status']) ?>"><?= ucfirst($order['status']) ?></span>
        </h3>
        <p><i class="fas fa-calendar-alt"></i> <?= date('M d, Y', strtotime($order['created_at'])) ?></p>
      </div>
      <div class="order-status-control">
        <form action="order-detail.php?id=<?= $order['id']; ?>" method="POST">
          <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
          <select name="status">
            <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="diproses" <?= $order['status'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
            <option value="selesai" <?= $order['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
            <option value="dibatalkan" <?= $order['status'] === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
          </select>
          <button type="submit">Save</button>
        </form>
      </div>
    </div>

    <!-- Customer & Order Info -->
    <div class="order-info-grid">
      <div class="info-card">
        <h4>Customer</h4>
        <p><strong>Full Name:</strong> <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
      </div>
      <div class="info-card">
        <h4>Order Info</h4>
        <p><strong>Payment Method:</strong> <?= strtoupper($order['payment_method']) ?></p>
        <p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
      </div>
    </div>

    <!-- Alamat -->
    <div class="alamat-box">
      <h4>Alamat</h4>
      <p><?= htmlspecialchars($order['address']) ?></p>
    </div>

    <!-- Produk -->
    <div class="section">
      <h3>Products (Milik Anda)</h3>
      <table>
        <thead>
          <tr>
            <th></th>
            <th>Product Name</th>
            <th>Order ID</th>
            <th>Quantity</th>
            <th>Total</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($items_data as $item): ?>
          <tr>
            <td><input type="checkbox" disabled></td>
            <td><?= htmlspecialchars($item['nama_produk']) ?></td>
            <td>#<?= $order['id'] ?></td>
            <td><?= $item['quantity'] ?></td>
            <td>Rp<?= number_format($item['quantity'] * $item['price'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <div class="summary-box">
        <p>Subtotal <span>Rp<?= number_format($total, 0, ',', '.') ?></span></p>
        <p class="total">Total <span>Rp<?= number_format($total, 0, ',', '.') ?></span></p>
      </div>
    </div>

    <?php if ($order['payment_method'] === 'qris' && $order['bukti_pembayaran']): ?>
    <div class="section">
      <h3>Bukti Pembayaran</h3>
      <img src="../<?= $order['bukti_pembayaran'] ?>" alt="Bukti Pembayaran" style="max-width: 300px; border:1px solid #ccc;">
    </div>
    <?php endif; ?>
  </main>
</div>

<?php include '../footer.php'; ?>
