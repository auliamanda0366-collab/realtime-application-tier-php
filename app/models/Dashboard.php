
<?php

class Dashboard extends Model {

    public function __construct($db) {
        parent::__construct($db);
    }

    // Mengambil ringkasan statistik Dashboard
    public function getSummary(): array {

        $query = "
            SELECT
                (SELECT COUNT(*) FROM buku) AS total_buku,

                (SELECT COUNT(*)
                 FROM anggota
                 WHERE status = 'Aktif') AS anggota_aktif,

                (SELECT COUNT(*)
                 FROM peminjaman
                 WHERE status = 'Dipinjam') AS sedang_dipinjam,

                (SELECT COUNT(*)
                 FROM peminjaman
                 WHERE status = 'Terlambat') AS terlambat
        ";

        $stmt = $this->executeQuery($query);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil lima transaksi terbaru
    public function getLatestTransactions(): array {

        $query = "
            SELECT
                p.kode_transaksi AS kode,
                a.nama AS anggota,
                p.tanggal_pinjam AS tanggal,
                p.status AS status
            FROM peminjaman p
            INNER JOIN anggota a
                ON p.id_anggota = a.id_anggota
            ORDER BY p.created_at DESC
            LIMIT 5
        ";

        $stmt = $this->executeQuery($query);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
