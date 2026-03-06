<?php
include 'db/conn.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_id'])) {
  $cart_id = (int) $_POST['cart_id'];
  $conn->query("DELETE FROM cart_items WHERE id = $cart_id");
}
header("Location: cart.php");
?>
