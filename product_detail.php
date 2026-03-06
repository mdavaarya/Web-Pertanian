<?php session_start();
include 'navbar.php';
include 'db/conn.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
  header("Location: product.php");
  exit;
}

$query = $conn->prepare("SELECT * FROM products WHERE id = ?");
$query->bind_param("i", $id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows === 0) {
  header("Location: product.php");
  exit;
}

$product = $result->fetch_assoc();
$harga_asli = $product['harga'];
$diskon = $product['diskon'];
$harga_diskon = $harga_asli * (1 - $diskon / 100);
?>

<style>
  .product-detail a {
    text-decoration: none;
    color: inherit;
  }
</style>

<section class="product-detail">
  <div class="product-container">

    <!-- Gambar Produk -->
    <div class="product-image">
      <img src="<?= $product['gambar'] ?>" alt="<?= htmlspecialchars($product['nama_produk']) ?>">
    </div>

    <!-- Info Produk -->
    <div class="product-info">
      <h2><?= htmlspecialchars($product['nama_produk']) ?></h2>
      <div class="price">
        <span class="current">Rp<?= number_format($harga_diskon, 0, ',', '.') ?></span><br>
        <del>Rp<?= number_format($harga_asli, 0, ',', '.') ?></del>
        <span class="discount">-<?= $diskon ?>%</span>
      </div>

      <div class="desc">
        <h4>Deskripsi Produk</h4>
        <p><?= nl2br(htmlspecialchars($product['deskripsi'])) ?></p>
        <p><strong>Ukuran:</strong> <?= htmlspecialchars($product['ukuran']) ?></p>
        <p><strong>Stok:</strong> <?= $product['stok'] ?></p>
        <p><strong>Alamat Toko:</strong> <?= htmlspecialchars($product['alamat_toko']) ?></p>
      </div>

      <form action="add_to_cart.php" method="POST" class="quantity-cart" onsubmit="return validateQty()">
      <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

      <div class="quantity">
        <button type="button" onclick="decreaseQty()" id="btn-minus">-</button>
        <input type="text" name="quantity" id="qty" value="1" readonly style="width: 40px; text-align:center;border: 0px;background-color: #eeeeee;">
        <button type="button" onclick="increaseQty()">+</button>
      </div>

      <button type="submit" class="add-to-cart">Add to Cart</button>
    </form>


    </div>
  </div>
</section>
<script>
  function decreaseQty() {
    const qtyInput = document.getElementById('qty');
    let qty = parseInt(qtyInput.value);
    if (qty > 1) {
      qtyInput.value = qty - 1;
    }
    toggleMinusButton();
  }

  function increaseQty() {
    const qtyInput = document.getElementById('qty');
    qtyInput.value = parseInt(qtyInput.value) + 1;
    toggleMinusButton();
  }

  function toggleMinusButton() {
    const qty = parseInt(document.getElementById('qty').value);
    document.getElementById('btn-minus').disabled = qty <= 1;
  }

  function validateQty() {
    const qty = parseInt(document.getElementById('qty').value);
    return qty >= 1;
  }

  document.addEventListener('DOMContentLoaded', toggleMinusButton);
</script>
<?php include 'footer.php'; ?>
