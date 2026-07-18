<?php
// admin/get_sampah.php
require_once '../config/database.php';
checkRole('admin');

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM sampah WHERE id_sampah = ?");
    $stmt->execute([$_GET['id']]);
    $data = $stmt->fetch();
    echo json_encode($data);
}
?>