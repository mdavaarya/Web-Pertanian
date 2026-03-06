<?php session_start();
include 'db/conn.php';

if (isset($_SESSION['user_id'])) {
  header("Location: index.php");
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email']);
  $password = trim($_POST['password']);

  $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($row = $result->fetch_assoc()) {
    if (md5($password) === $row['password']) {
      $_SESSION['user_id'] = $row['id'];
      $_SESSION['role'] = $row['role'];
      header("Location: index.php");
      exit;
    } else {
      $error = 'Password salah.';
    }
  } else {
    $error = 'Email tidak ditemukan.';
  }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Login - AggrySuplay</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">

  <div class="auth-container">
    <a href="index.php"><img src="assets/images/logoo.png" alt="AggrySuplay" height="100"></a>

    <h2>Login</h2>

    <?php if ($error): ?>
      <p style="color:red;"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST">
      <input type="email" name="email" placeholder="Email Address" required>
      <input type="password" name="password" placeholder="Password" required>

      <button type="submit" class="btn-green">LOGIN</button>
      <a href="signup.php" class="btn-black">SIGN UP</a>
    </form>

    <div class="terms">
      <a href="#">Terms and conditions</a> • <a href="#">Privacy policy</a>
    </div>
  </div>

</body>
</html>
