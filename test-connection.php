<?php

require_once __DIR__ . '/app/config/Config.php';
require_once __DIR__ . '/app/config/Database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Koneksi database berhasil!" . PHP_EOL;

echo "Nama database: " .
    $conn->query("SELECT DATABASE()")->fetchColumn()
    . PHP_EOL;

echo "Jumlah peminjaman: " .
    $conn->query("SELECT COUNT(*) FROM peminjaman")->fetchColumn()
    . PHP_EOL;