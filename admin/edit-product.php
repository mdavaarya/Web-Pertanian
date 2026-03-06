<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.php");
  exit;
}

include '../db/conn.php';
include 'navbar.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.php");
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id         = (int)$_POST['id'];
  $nama       = $_POST['nama_produk'];
  $deskripsi  = $_POST['deskripsi'];
  $ukuran     = $_POST['ukuran'];
  $harga      = $_POST['harga'];
  $diskon     = $_POST['diskon'];
  $stok       = $_POST['stok'];
  $alamat     = $_POST['alamat_toko'];

  // Ambil gambar lama
  $get = $conn->prepare("SELECT gambar FROM products WHERE id = ?");
  $get->bind_param("i", $id);
  $get->execute();
  $old = $get->get_result()->fetch_assoc();
  $gambar_path = $old['gambar'];

  // Jika admin upload gambar baru
  if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
    $filename = time() . '_' . basename($_FILES['gambar']['name']);
    $target_dir = '../assets/images/';
    $target_file = $target_dir . $filename;

    if (!is_dir($target_dir)) {
      mkdir($target_dir, 0777, true);
    }

    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
      $gambar_path = 'assets/images/' . $filename;
    }
  }

  // Update database
  $stmt = $conn->prepare("
    UPDATE products
    SET nama_produk = ?, deskripsi = ?, ukuran = ?, harga = ?, diskon = ?, stok = ?, gambar = ?, alamat_toko = ?
    WHERE id = ?
  ");
  $stmt->bind_param("sssdiissi", $nama, $deskripsi, $ukuran, $harga, $diskon, $stok, $gambar_path, $alamat, $id);

  if ($stmt->execute()) {
    header("Location: all-products.php?updated=1");
    exit;
  } else {
    echo "Gagal update produk: " . $conn->error;
  }
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
  echo "<p style='padding: 20px;'>Produk tidak ditemukan.</p>";
  exit;
}
?>

<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
.upload-box {
  border: 2px dashed #ccc;
  padding: 20px;
  text-align: center;
  border-radius: 10px;
  cursor: pointer;
  transition: 0.3s ease;
}
.upload-box.highlight {
  border-color: #00b894;
  background-color: #f0f9f6;
}
.upload-box p {
  margin: 10px 0;
  color: #666;
}
#preview-img {
  max-width: 100%;
  height: auto;
  border-radius: 10px;
  margin-top: 10px;
}
</style>

<div class="admin-container">
  <?php include 'sidebar.php'; ?>

  <main class="dashboard-content">
    <div class="topbar">
      <div>
        <h2>Edit Product</h2>
        <p class="breadcrumb">Home > All Products > Edit Product</p>
      </div>
    </div>

    <div class="form-box">
      <form action="update-product.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $product['id'] ?>">

        <div class="form-grid">
          <div class="form-left">
            <label>Nama Produk</label>
            <input type="text" name="nama_produk" value="<?= htmlspecialchars($product['nama_produk']) ?>">

            <label>Deskripsi</label>
            <textarea name="deskripsi" rows="4"><?= htmlspecialchars($product['deskripsi']) ?></textarea>

            <div class="row">
              <div>
                <label>Ukuran</label>
                <select name="ukuran">
                  <option value="">Pilih Ukuran</option>
                  <option value="250ml" <?= $product['ukuran'] === '250ml' ? 'selected' : '' ?>>250ml</option>
                  <option value="500ml" <?= $product['ukuran'] === '500ml' ? 'selected' : '' ?>>500ml</option>
                  <option value="1liter" <?= $product['ukuran'] === '1liter' ? 'selected' : '' ?>>1 Liter</option>
                </select>
              </div>
              <div>
                <label>Stok</label>
                <input type="number" name="stok" value="<?= $product['stok'] ?>">
              </div>
            </div>

            <div class="row">
              <div>
                <label>Harga</label>
                <input type="number" name="harga" value="<?= $product['harga'] ?>">
              </div>
              <div>
                <label>Diskon%</label>
                <input type="number" name="diskon" value="<?= $product['diskon'] ?>">
              </div>
            </div>

            <label>Alamat Toko</label>
            <input type="text" name="alamat_toko" value="<?= htmlspecialchars($product['alamat_toko']) ?>">
          </div>

          <div class="form-right">
            <label>Upload Gambar Baru</label>
            <div class="upload-box" id="drop-area">
              <input type="file" name="gambar" id="gambar" accept="image/png, image/jpeg" hidden>
              <div id="preview-box" onclick="document.getElementById('gambar').click()">
                <p id="drop-text">Drop your image here or click to browse<br><small>Jpeg, png allowed</small></p>
                <img id="preview-img" src="" alt="Preview" style="display:none;">
              </div>
            </div>

            <p><strong>Gambar Saat Ini:</strong></p>
            <img src="../<?= $product['gambar'] ?>" alt="gambar" style="max-width: 100px;">
          </div>
        </div>

        <div class="form-buttons">
          <button type="submit" class="btn-cancel">UPDATE</button>
          <a style="text-decoration: none;" href="delete-product.php?id=<?= $product['id'] ?>" class="btn-delete" onclick="return confirm('Yakin ingin hapus produk ini?')">DELETE</a>
          <button type="button" onclick="window.history.back();" class="btn-cancel">CANCEL</button>
        </div>
      </form>
    </div>
  </main>
</div>

<script>
const dropArea = document.getElementById("drop-area");
const inputFile = document.getElementById("gambar");
const previewImg = document.getElementById("preview-img");
const dropText = document.getElementById("drop-text");

dropArea.addEventListener("dragover", (e) => {
  e.preventDefault();
  dropArea.classList.add("highlight");
});

dropArea.addEventListener("dragleave", () => {
  dropArea.classList.remove("highlight");
});

dropArea.addEventListener("drop", (e) => {
  e.preventDefault();
  dropArea.classList.remove("highlight");
  const file = e.dataTransfer.files[0];
  if (file && file.type.startsWith("image/")) {
    inputFile.files = e.dataTransfer.files;
    showPreview(file);
  }
});

inputFile.addEventListener("change", () => {
  const file = inputFile.files[0];
  if (file && file.type.startsWith("image/")) {
    showPreview(file);
  }
});

function showPreview(file) {
  const reader = new FileReader();
  reader.onload = function(e) {
    previewImg.src = e.target.result;
    previewImg.style.display = "block";
    dropText.style.display = "none";
  }
  reader.readAsDataURL(file);
}
</script>

<?php include '../footer.php'; ?>
