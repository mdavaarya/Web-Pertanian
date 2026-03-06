<?php session_start(); include 'navbar.php'; ?>
<?php include 'db/conn.php'; ?>
<style type="text/css">
  a.produk-item{
    text-decoration: none;
    color:black;
  }
</style>

<section class="product-page">
  <div class="product-header">
    <h2>Produk</h2>
  </div>

  <?php
    $max_per_grid = 5;
    $max_grids_per_page = 3;
    $max_items_per_page = $max_per_grid * $max_grids_per_page;

    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $max_items_per_page;

    // Hitung total hanya dari produk yang belum dihapus
    $total = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_deleted = 0")->fetch_assoc()['total'];
    $pages = ceil($total / $max_items_per_page);

    // Ambil data produk yang aktif
    $result = $conn->query("SELECT * FROM products WHERE is_deleted = 0 ORDER BY created_at DESC LIMIT $max_items_per_page OFFSET $offset");

    $counter = 0;
    while ($row = $result->fetch_assoc()):
      $harga_asli = $row['harga'];
      $diskon = $row['diskon'];
      $harga_diskon = $harga_asli * (1 - $diskon / 100);

      if ($counter % $max_per_grid == 0): ?>
        <div class="produk-grid">
      <?php endif; ?>

      <a href="product_detail.php?id=<?= $row['id'] ?>" class="produk-item">
        <img src="<?= $row['gambar'] ?>" alt="<?= htmlspecialchars($row['nama_produk']) ?>">
        <p><?= htmlspecialchars($row['nama_produk']) ?></p>
        <strong>
          Rp<?= number_format($harga_diskon, 0, ',', '.') ?><br>
          <del>Rp<?= number_format($harga_asli, 0, ',', '.') ?></del>
          <span class="diskon">-<?= $diskon ?>%</span>
        </strong>
      </a>

      <?php $counter++;
      if ($counter % $max_per_grid == 0): ?>
        </div>
      <?php endif;
    endwhile;
    if ($counter % $max_per_grid != 0): ?>
      </div>
  <?php endif; ?>

  <div class="pagination">
    <button class="prev" <?= $page <= 1 ? 'disabled' : '' ?> onclick="window.location.href='?page=<?= max(1, $page - 1) ?>'">
      <i class="fas fa-arrow-left"></i> Previous
    </button>
    <div class="pages">
      <?php
        if ($pages <= 6) {
          for ($i = 1; $i <= $pages; $i++) {
            echo "<span class='" . ($i == $page ? "active" : "") . "' onclick=\"window.location.href='?page=$i'\">$i</span>";
          }
        } else {
          echo "<span class='" . ($page == 1 ? "active" : "") . "' onclick=\"window.location.href='?page=1'\">1</span>";
          if ($page > 3) echo "<span>...</span>";
          for ($i = max(2, $page - 1); $i <= min($pages - 1, $page + 1); $i++) {
            echo "<span class='" . ($i == $page ? "active" : "") . "' onclick=\"window.location.href='?page=$i'\">$i</span>";
          }
          if ($page < $pages - 2) echo "<span>...</span>";
          echo "<span class='" . ($page == $pages ? "active" : "") . "' onclick=\"window.location.href='?page=$pages'\">$pages</span>";
        }
      ?>
    </div>
    <button class="next" <?= $page >= $pages ? 'disabled' : '' ?> onclick="window.location.href='?page=<?= min($pages, $page + 1) ?>'">
      Next <i class="fas fa-arrow-right"></i>
    </button>
  </div>
</section>

<?php include 'footer.php'; ?>
