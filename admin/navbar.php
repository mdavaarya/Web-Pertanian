<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>AggrySuplay</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<header>
  <div class="logo">
    <a href="index.php"><img src="../assets/images/logoo.png" alt="AggrySuplay" height="25"></a>
    <!-- AggrySuplay -->
  </div>
  <nav>
    <!-- <a href="#"><i class="fas fa-store"></i> Belanja</a> -->
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
      <a href="index.php"><i class="fas fa-tools"></i> Dashboard Admin</a>
    <?php endif; ?>
    <a href="../product.php"><i class="fas fa-box"></i> Produk</a>
    <a href="../order.php"><i class="fas fa-clipboard-list"></i> Pesanan</a>
    <a href="../cart.php"><i class="fas fa-shopping-cart"></i></a>

    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="profile.php"><i class="fas fa-user-circle"></i> Profil</a>
      <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    <?php else: ?>
      <a href="../login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
    <?php endif; ?>
  </nav>
</header>