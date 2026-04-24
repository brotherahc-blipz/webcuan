<?php
require_once 'config.php';

$hashed = password_hash('userx378', PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->execute(['userx', $hashed]);
    echo "User berhasil dibuat. Hapus file ini.";
} catch(PDOException $e) {
    echo "User sudah ada / error.";
}
?>