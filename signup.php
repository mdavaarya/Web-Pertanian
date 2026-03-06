<?php
session_start();
include 'db/conn.php';

$status = null;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $first = trim($_POST['first_name']);
  $last = trim($_POST['last_name']);
  $username = trim($_POST['username']);
  $email = trim($_POST['email']);
  $address = trim($_POST['address']);
  $password = $_POST['password'];
  $confirm = $_POST['confirm_password'];

  if ($password !== $confirm) {
    $status = 'error';
    $message = 'Konfirmasi password tidak cocok.';
  } else {
    $cek = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $cek->bind_param("s", $email);
    $cek->execute();
    $cek_result = $cek->get_result();

    if ($cek_result->num_rows > 0) {
      $status = 'error';
      $message = 'Email sudah digunakan.';
    } else {
      $hashed = md5($password); // Ganti ke password_hash() di produksi
      $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, username, email, password, address) VALUES (?, ?, ?, ?, ?, ?)");
      $stmt->bind_param("ssssss", $first, $last, $username, $email, $hashed, $address);
      $stmt->execute();

      $_SESSION['user_id'] = $stmt->insert_id;
      $_SESSION['role'] = 'user';
      $status = 'success';
      $message = 'Registrasi berhasil!';
    }
  }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Sign Up - AggrySuplay</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="auth-page">

  <div class="auth-container">
    <a href="index.php"><img src="assets/images/logoo.png" alt="AggrySuplay" height="100"></a>

    <h2>Sign up</h2>

    <form method="POST">
      <input type="text" name="first_name" placeholder="Nama depan" required>
      <input type="text" name="last_name" placeholder="Nama belakang" required>
      <input type="text" name="username" placeholder="Username" required>
      <input type="email" name="email" placeholder="Email Address" required>
      <input type="text" name="address" placeholder="Alamat Lengkap" required>
      <input type="password" name="password" placeholder="Password" required>
      <input type="password" name="confirm_password" placeholder="Confirm password" required>

      <button type="submit" class="btn-green">LANJUTKAN</button>
      <a href="login.php" class="btn-black">BACK TO LOGIN</a>
    </form>

    <div class="terms">
      <a href="#">Terms and conditions</a> • <a href="#">Privacy policy</a>
    </div>
  </div>

<?php if ($status): ?>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
      icon: '<?= $status ?>',
      title: '<?= $status === "success" ? "Berhasil!" : "Gagal!" ?>',
      text: '<?= $message ?>',
      showConfirmButton: false,
      timer: 1800
    });

    <?php if ($status === 'success'): ?>
      setTimeout(() => {
        window.location.href = 'index.php';
      }, 400);
    <?php endif; ?>
  });
</script>
<?php endif; ?>

</body>
</html>
