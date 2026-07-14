<?php
include 'includes/db.php';
session_start();

header('Content-Type: application/json');

// Giriş kontrolü
if (!isset($_SESSION['kullanici_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Lütfen önce giriş yapın!']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['oyun_id'])) {
    $uid = (int)$_SESSION['kullanici_id'];
    $oid = (int)$_POST['oyun_id'];

    // Favoride mi?
    $check = $conn->query("SELECT id FROM favoriler WHERE kullanici_id=$uid AND oyun_id=$oid");

    if ($check->num_rows > 0) {
        // Varsa SİL
        $conn->query("DELETE FROM favoriler WHERE kullanici_id=$uid AND oyun_id=$oid");
        echo json_encode(['status' => 'removed']);
    } else {
        // Yoksa EKLE
        $conn->query("INSERT INTO favoriler (kullanici_id, oyun_id) VALUES ($uid, $oid)");
        echo json_encode(['status' => 'added']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Geçersiz istek.']);
}
?>