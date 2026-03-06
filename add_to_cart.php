<?php session_start();
include 'db/conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $product_id = (int) $_POST['product_id'];
  $quantity = max(1, (int) $_POST['quantity']);
  $user_id = $_SESSION['user_id'] ?? 1; // Sesuaikan login user, sementara hardcoded

  // Cek apakah item sudah ada
  $cek = $conn->prepare("SELECT id FROM cart_items WHERE user_id = ? AND product_id = ?");
  $cek->bind_param("ii", $user_id, $product_id);
  $cek->execute();
  $cek_result = $cek->get_result();

  if ($cek_result->num_rows > 0) {
    // Jika sudah ada, tambahkan quantity
    $conn->query("UPDATE cart_items SET quantity = quantity + $quantity WHERE user_id = $user_id AND product_id = $product_id");
  } else {
    $stmt = $conn->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $user_id, $product_id, $quantity);
    $stmt->execute();
  }

  header("Location: cart.php");
}
?>
