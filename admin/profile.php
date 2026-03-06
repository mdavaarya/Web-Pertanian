<?php
session_start();
include '../db/conn.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

$user_id = $_SESSION['user_id'];

// Handle update
$status = null;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $first = trim($_POST['first_name']);
  $last = trim($_POST['last_name']);
  $email = trim($_POST['email']);
  $address = trim($_POST['address']);

  // Ambil QR lama sebagai default
  $qrcode_path = null;
  $get_qr = $conn->prepare("SELECT qrcode FROM users WHERE id = ?");
  $get_qr->bind_param("i", $user_id);
  $get_qr->execute();
  $qrcode_path = $get_qr->get_result()->fetch_assoc()['qrcode'];

  // Cek apakah user upload file baru
  if (isset($_FILES['qrcode']) && $_FILES['qrcode']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../assets/qrcodes/';
    if (!is_dir($upload_dir)) {
      mkdir($upload_dir, 0777, true);
    }

    $filename = time() . '_' . basename($_FILES['qrcode']['name']);
    $target_path = $upload_dir . $filename;

    if (move_uploaded_file($_FILES['qrcode']['tmp_name'], $target_path)) {
      $qrcode_path = $target_path;
    }
  }

  // Cek password
  $current_pass = $_POST['current_password'];
  $new_pass = $_POST['new_password'];
  $confirm_pass = $_POST['confirm_new_password'];

  if (!empty($current_pass) || !empty($new_pass) || !empty($confirm_pass)) {
    $get = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $get->bind_param("i", $user_id);
    $get->execute();
    $old = $get->get_result()->fetch_assoc()['password'];

    if (md5($current_pass) !== $old) {
      $status = 'error';
      $message = 'Password saat ini salah.';
    } elseif ($new_pass !== $confirm_pass) {
      $status = 'error';
      $message = 'Konfirmasi password tidak cocok.';
    } else {
      $new_hashed = md5($new_pass);
      $conn->query("UPDATE users SET password = '$new_hashed' WHERE id = $user_id");
    }
  }

  if (!$status) {
    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, address = ?, qrcode = ? WHERE id = ?");
    $qr = str_replace("../", "", $qrcode_path);
    $stmt->bind_param("sssssi", $first, $last, $email, $address, $qr, $user_id);
    $stmt->execute();
    $status = 'success';
    $message = 'Profil berhasil diperbarui.';
  }
}

// Ambil data user terbaru
$query = $conn->prepare("SELECT * FROM users WHERE id = ?");
$query->bind_param("i", $user_id);
$query->execute();
$data = $query->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Profil Saya</title>
  <link rel="stylesheet" href="../css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<?php include 'navbar.php'; ?>

<section class="profile-page">
  <div class="breadcrumb">
    <a href="index.php">Home</a> / <span>My Account</span>
  </div>

  <h2>Profile</h2>

  <div class="profile-card">
    <form method="POST" enctype="multipart/form-data">
      <h3>Edit Your Profile</h3>

      <div class="form-grid">
        <div>
          <label>First Name</label>
          <input type="text" name="first_name" value="<?= htmlspecialchars($data['first_name']) ?>" required>
        </div>
        <div>
          <label>Last Name</label>
          <input type="text" name="last_name" value="<?= htmlspecialchars($data['last_name']) ?>" required>
        </div>
        <div>
          <label>Email</label>
          <input type="email" name="email" value="<?= htmlspecialchars($data['email']) ?>" required>
        </div>
        <div>
          <label>Address</label>
          <input type="text" name="address" value="<?= htmlspecialchars($data['address']) ?>">
        </div>
        <div>
          <label>Upload QR Code</label>
          <input type="file" name="qrcode" accept="image/*">
          <?php if (!empty($data['qrcode'])): ?>
            <p>QR Anda saat ini:</p>
            <img src="<?= '../'.$data['qrcode'] ?>" style="max-width:150px">
          <?php endif; ?>
        </div>
      </div>

      <h4>Password Changes</h4>
      <input type="password" name="current_password" placeholder="Current Password">
      <input type="password" name="new_password" placeholder="New Password">
      <input type="password" name="confirm_new_password" placeholder="Confirm New Password">

      <div class="profile-actions">
        <a href="#" class="cancel-btn">Cancel</a>
        <button type="submit" class="save-btn">Save Changes</button>
      </div>
    </form>
  </div>
</section>

<?php if ($status): ?>
<script>
Swal.fire({
  icon: '<?= $status ?>',
  title: '<?= $status === 'success' ? 'Berhasil' : 'Gagal' ?>',
  text: '<?= $message ?>',
  showConfirmButton: false,
  timer: 1800
});
</script>
<?php endif; ?>

<?php include '../footer.php'; ?>
</body>
</html>
