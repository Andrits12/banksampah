<?php
// admin/get_nasabah.php
require_once '../config/database.php';
checkRole('admin');

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM nasabah WHERE id_nasabah = ?");
    $stmt->execute([$_GET['id']]);
    $data = $stmt->fetch();
    echo json_encode($data);
}
?>