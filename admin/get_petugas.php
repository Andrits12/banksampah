<?php
// admin/get_petugas.php
require_once '../config/database.php';
checkRole('admin');

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM petugas WHERE id_petugas = ?");
    $stmt->execute([$_GET['id']]);
    $data = $stmt->fetch();
    echo json_encode($data);
}
?>