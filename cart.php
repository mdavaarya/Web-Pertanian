<?php
session_start();
include 'navbar.php';
include 'db/conn.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

$user_id = $_SESSION['user_id'];

// Opsional: hapus cart item jika produknya sudah dihapus
$conn->query("
  DELETE c FROM cart_items c
  JOIN products p ON c.product_id = p.id
  WHERE c.user_id = $user_id AND p.is_deleted = 1
");

// Ambil item yang masih valid
$query = $conn->prepare("
  SELECT c.id as cart_id, p.id as product_id, p.nama_produk, p.gambar, p.harga, p.diskon, c.quantity,
         u.qrcode as admin_qrcode, u.first_name as admin_name
  FROM cart_items c
  JOIN products p ON c.product_id = p.id
  JOIN users u ON p.owner = u.id
  WHERE c.user_id = ? AND p.is_deleted = 0
");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();
$subtotal = 0;
$total_diskon = 0;
?>
<?php if (isset($_SESSION['checkout_error'])): ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    Swal.fire({
      icon: 'error',
      title: 'Gagal Checkout',
      text: '<?= $_SESSION['checkout_error'] ?>',
      timer: 2000,
      showConfirmButton: false
    });
  </script>
<?php unset($_SESSION['checkout_error']); endif; ?>

<section class="cart-page">
  <h2>Keranjang</h2>

  <div class="cart-container">
    <div class="cart-items">
      <?php $qr_admins = [];while ($item = $result->fetch_assoc()):
        $harga_asli = $item['harga'];
        $diskon = $item['diskon'];
        $harga_diskon = $harga_asli * (1 - $diskon / 100);
        $total_item = $harga_diskon * $item['quantity'];
        $subtotal += $total_item;
        $total_diskon += ($harga_asli - $harga_diskon) * $item['quantity'];
        $admin_key = md5($item['admin_name'] . $item['admin_qrcode']);
        if (!isset($qr_admins[$admin_key]) && !empty($item['admin_qrcode'])) {
          $qr_admins[$admin_key] = [
            'name' => $item['admin_name'],
            'qr' => $item['admin_qrcode']
          ];
        }
      ?>
        <div class="cart-item">
          <img src="<?= $item['gambar'] ?>" alt="<?= htmlspecialchars($item['nama_produk']) ?>">
          <div class="item-details">
            <h4><?= htmlspecialchars($item['nama_produk']) ?></h4>
            <p>Harga: Rp<?= number_format($harga_asli, 0, ',', '.') ?> / diskon <?= $diskon ?>%</p>
            <p>Qty: <?= $item['quantity'] ?></p>
            <strong>Total: Rp<?= number_format($total_item, 0, ',', '.') ?></strong>
          </div>
          <?php if (!empty($item['admin_qrcode'])): ?>
            <div class="admin-qrcode" style="display: none;">
              <p>QR Admin: <?= htmlspecialchars($item['admin_name']) ?></p>
              <img src="<?= $item['admin_qrcode'] ?>" alt="QR Code" style="max-width:300px; border:1px solid #ccc; border-radius:5px;">
            </div>
          <?php endif; ?>
          <form action="remove_cart.php" method="POST">
            <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
            <button class="delete-btn"><i class="fas fa-trash-alt"></i></button>
          </form>
        </div>
      <?php endwhile; ?>
    </div>

    <div class="cart-summary">
      <form action="checkout.php" method="POST" enctype="multipart/form-data">
        <div class="summary-details">
          <p>Subtotal <span>Rp<?= number_format($subtotal + $total_diskon, 0, ',', '.') ?></span></p>
          <p>Diskon <span class="discount">- Rp<?= number_format($total_diskon, 0, ',', '.') ?></span></p>
          <hr>
          <p class="total">Total <span>Rp<?= number_format($subtotal, 0, ',', '.') ?></span></p>
        </div>

        <label for="payment">Metode Pembayaran</label>
        <select id="payment" name="payment_method" required onchange="handlePaymentChange()">
          <option value="">-- Pilih Metode --</option>
          <option value="qris">QRIS</option>
          <option value="cod">COD</option>
          <option value="transfer">Bayar Dulu Ambil Nanti</option>
        </select>

        <div id="qris-box" style="display:none; margin-top:15px;">
          <p>Upload Bukti Pembayaran</p>
          <input type="file" name="bukti_pembayaran" accept="image/*" required id="bukti-input">

          <div id="admin-qr-wrapper" style="margin-top:20px;">
            <p><strong>QR Admin per Produk:</strong></p>
            <div class="admin-qr-dinamis"></div>
          </div>
        </div>

        <div id="va-box" style="display:none; margin-top:15px;">
          <p><strong>Virtual Account BCA:</strong></p>
          <div style="font-size: 1.3em; font-weight: bold; background: #f5f5f5; padding: 10px; border-radius: 5px;">1234567890</div>
        </div>

        <button type="submit" class="checkout-btn" style="margin-top: 20px;">
          Checkout <i class="fas fa-arrow-right"></i>
        </button>
      </form>
    </div>
  </div>
</section>

<script>
function handlePaymentChange() {
  const method = document.getElementById('payment').value;
  const qrisBox = document.getElementById('qris-box');
  const vaBox = document.getElementById('va-box');
  const buktiInput = document.getElementById('bukti-input');
  const adminQR = document.querySelectorAll('.admin-qrcode');
  const qrDynamicTarget = document.querySelector('.admin-qr-dinamis');

  qrisBox.style.display = method === 'qris' ? 'block' : 'none';
  vaBox.style.display = method === 'transfer' ? 'block' : 'none';

  if (method === 'qris') {
    buktiInput.setAttribute('required', 'required');
    qrDynamicTarget.innerHTML = '';
    const qrAdmins = <?= json_encode(array_values($qr_admins)) ?>;
    qrAdmins.forEach(admin => {
      const wrapper = document.createElement('div');
      wrapper.innerHTML = `
        <p>QR Admin: <strong>${admin.name}</strong></p>
        <img src="${admin.qr}" alt="QR Code" style="max-width:300px; border:1px solid #ccc; border-radius:5px;">
      `;
      qrDynamicTarget.appendChild(wrapper);
    });
  } else {
    buktiInput.removeAttribute('required');
    qrDynamicTarget.innerHTML = '';
  }
}
</script>

<?php include 'footer.php'; ?>
