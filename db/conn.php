<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "aggrysuplay"; // Sesuain sama db
$port = 3307; // Sesuain sama port mysql, biasanya 3306

$conn = new mysqli($host, $user, $pass, $db, $port);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>
