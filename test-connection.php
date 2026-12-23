<?php

require_once __DIR__ . '/app/config/Config.php';
require_once __DIR__ . '/app/config/Database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $database = new Database();
    $conn = $database->getConnection();

    // Memeriksa database yang sedang digunakan
    $db = $conn->query("SELECT DATABASE()")->fetchColumn();

    // Menghitung jumlah tabel
    $stmt = $conn->query("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
    ");

    $jumlahTabel = $stmt->fetchColumn();

    // Memeriksa tabel anggota dan buku
    $anggota = $conn->query("SHOW TABLES LIKE 'anggota'")->fetch();
    $buku = $conn->query("SHOW TABLES LIKE 'buku'")->fetch();

    echo json_encode([
        "success" => true,
        "message" => "Koneksi Data-Tier berhasil!",
        "database" => $db,
        "jumlah_tabel" => (int) $jumlahTabel,
        "tabel_anggota" => $anggota ? "Tersedia" : "Tidak ditemukan",
        "tabel_buku" => $buku ? "Tersedia" : "Tidak ditemukan"
    ], JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
