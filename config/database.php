<?php
// config/database.php
$host = 'localhost';
$dbname = 'banksampah';
$username = 'root';
$password = '200205';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// Start session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fungsi untuk mengecek role
function checkRole($role) {
    if (!isset($_SESSION['role'])) {
        header('Location: ../login.php');
        exit();
    }
    
    if ($_SESSION['role'] != $role && $_SESSION['role'] != 'admin') {
        header('Location: ../login.php?error=access_denied');
        exit();
    }
}

// Fungsi untuk mengecek akses (bisa multiple role)
function checkAccess($roles = []) {
    if (!isset($_SESSION['role'])) {
        header('Location: ../login.php');
        exit();
    }
    
    if (!in_array($_SESSION['role'], $roles) && $_SESSION['role'] != 'admin') {
        header('Location: ../dashboard.php?error=access_denied');
        exit();
    }
}

// Fungsi untuk generate no transaksi
function generateNoTransaksi($prefix) {
    return $prefix . date('Ymd') . rand(1000, 9999);
}

// Fungsi untuk format rupiah
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>