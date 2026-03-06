<?php
session_start();
include 'navbar.php';
include 'db/conn.php';

// Ambil 4 produk terbaru
$produk = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 5");
?>

<!-- Hero Section -->
<section class="hero">
  <div class="hero-text">
    <h4 style="width: 100%;line-height: 45px;">Tani Maju Bersama Teknologi -<br>Belanja Pupuk & Obat Kini Lebih Mudah.</h4>
  </div>
  <img src="assets/images/as.jpg" alt="Petani di sawah" class="hero-img">
</section>

<!-- Produk View -->
<section class="produk-view">
  <h2>PRODUK VIEW</h2>
  <div class="produk-grid">
    <?php while ($p = $produk->fetch_assoc()): 
      $harga = $p['harga'];
      $diskon = $p['diskon'];
      $harga_diskon = $harga * (1 - $diskon / 100);
    ?>
    <a href="product_detail.php?id=<?= $p['id'] ?>" style="text-decoration:none; color:inherit;">
      <div class="produk-item">
        <img src="<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
        <p><?= htmlspecialchars($p['nama_produk']) ?></p>
        <strong>
          Rp<?= number_format($harga_diskon, 0, ',', '.') ?>
          <?php if ($diskon > 0): ?>
            <del>Rp<?= number_format($harga, 0, ',', '.') ?></del>
            <span class="diskon">-<?= $diskon ?>%</span>
          <?php endif; ?>
        </strong>
      </div>
    </a>
    <?php endwhile; ?>
  </div>
  <button class="view-all" onclick="window.location.href='product.php'">View All</button>
</section>

<?php include 'footer.php'; ?>
