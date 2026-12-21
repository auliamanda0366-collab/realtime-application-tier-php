<?php

require_once __DIR__ . '/../core/Model.php';

class Peminjaman extends Model {

    public function __construct($db) {
        parent::__construct($db);
        $this->table = "peminjaman";
    }

    // =========================================
    // QUERY DASAR PEMINJAMAN
    // =========================================

    private function baseQuery(): string {

        return "
            SELECT
                p.id_peminjaman,
                p.kode_transaksi,
                p.id_anggota,
                a.nim,
                a.nama AS nama_anggota,
                CONCAT(a.nama, ' - ', a.nim) AS anggota,
                d.id_detail,
                d.id_buku,
                b.kode_buku,
                b.judul AS judul_buku,
                CONCAT(b.kode_buku, ' - ', b.judul) AS buku,
                d.jumlah,
                p.id_petugas,
                p.tanggal_pinjam,
                p.tanggal_jatuh_tempo,
                p.status,
                p.keterangan AS catatan,
                p.created_at
            FROM peminjaman p
            INNER JOIN anggota a
                ON a.id_anggota = p.id_anggota
            INNER JOIN detail_peminjaman d
                ON d.id_peminjaman = p.id_peminjaman
            INNER JOIN buku b
                ON b.id_buku = d.id_buku
        ";
    }

    // =========================================
    // MENAMPILKAN DATA PEMINJAMAN
    // =========================================

    public function getAll(
        int $limit = 100,
        int $offset = 0
    ): array {

        $limit = max(1, min($limit, 1000));
        $offset = max(0, $offset);

        $query = $this->baseQuery() . "
            ORDER BY p.id_peminjaman DESC
            LIMIT $limit OFFSET $offset
        ";

        $stmt = $this->executeQuery($query);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================
    // MENCARI PEMINJAMAN BERDASARKAN ID
    // =========================================

    public function getById(int $id) {

        $query = $this->baseQuery() . "
            WHERE p.id_peminjaman = :id
            LIMIT 1
        ";

        $stmt = $this->executeQuery(
            $query,
            [':id' => $id]
        );

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // =========================================
    // MENAMBAHKAN TRANSAKSI PEMINJAMAN
    // =========================================

    public function create(array $data): array {

        try {

            $this->conn->beginTransaction();

            // Memeriksa anggota

            $stmt = $this->executeQuery(
                "SELECT id_anggota, status
                 FROM anggota
                 WHERE id_anggota = :id
                 FOR UPDATE",
                [':id' => $data['id_anggota']]
            );

            $anggota = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$anggota) {
                throw new RuntimeException(
                    "Anggota tidak ditemukan"
                );
            }

            if ($anggota['status'] !== 'Aktif') {
                throw new RuntimeException(
                    "Status anggota tidak aktif"
                );
            }

            // Memeriksa petugas

            $stmt = $this->executeQuery(
                "SELECT id_petugas
                 FROM petugas
                 WHERE id_petugas = :id",
                [':id' => $data['id_petugas']]
            );

            if (!$stmt->fetch()) {

                throw new RuntimeException(
                    "Petugas tidak ditemukan"
                );
            }

            // Memeriksa dan mengunci stok buku

            $stmt = $this->executeQuery(
                "SELECT id_buku, stok_tersedia
                 FROM buku
                 WHERE id_buku = :id
                 FOR UPDATE",
                [':id' => $data['id_buku']]
            );

            $buku = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$buku) {

                throw new RuntimeException(
                    "Buku tidak ditemukan"
                );
            }

            if ((int) $buku['stok_tersedia'] <= 0) {

                throw new RuntimeException(
                    "Stok buku tidak tersedia"
                );
            }

            // Membuat kode transaksi unik

            $kode = 'PJM-' .
                strtoupper(bin2hex(random_bytes(8)));

            // Menyimpan transaksi peminjaman

            $query = "
                INSERT INTO peminjaman (
                    kode_transaksi,
                    id_anggota,
                    id_petugas,
                    tanggal_pinjam,
                    tanggal_jatuh_tempo,
                    status,
                    keterangan
                ) VALUES (
                    :kode,
                    :id_anggota,
                    :id_petugas,
                    :tanggal_pinjam,
                    :tanggal_jatuh_tempo,
                    :status,
                    :keterangan
                )
            ";

            $this->executeQuery($query, [

                ':kode' => $kode,

                ':id_anggota' =>
                    $data['id_anggota'],

                ':id_petugas' =>
                    $data['id_petugas'],

                ':tanggal_pinjam' =>
                    $data['tanggal_pinjam'],

                ':tanggal_jatuh_tempo' =>
                    $data['tanggal_jatuh_tempo'],

                ':status' => 'Dipinjam',

                ':keterangan' =>
                    $data['catatan'] ?? ''
            ]);

            $idPeminjaman =
                (int) $this->conn->lastInsertId();

            // Menyimpan detail peminjaman

            $this->executeQuery(

                "INSERT INTO detail_peminjaman (
                    id_peminjaman,
                    id_buku,
                    jumlah
                ) VALUES (
                    :id_peminjaman,
                    :id_buku,
                    1
                )",

                [
                    ':id_peminjaman' =>
                        $idPeminjaman,

                    ':id_buku' =>
                        $data['id_buku']
                ]
            );

            // Mengurangi stok tersedia

            $stmt = $this->executeQuery(

                "UPDATE buku
                 SET stok_tersedia = stok_tersedia - 1
                 WHERE id_buku = :id
                 AND stok_tersedia > 0",

                [
                    ':id' => $data['id_buku']
                ]
            );

            if ($stmt->rowCount() !== 1) {

                throw new RuntimeException(
                    "Gagal memperbarui stok buku"
                );
            }

            // Mencatat riwayat transaksi

            $this->executeQuery(

                "INSERT INTO riwayat_transaksi (
                    id_user,
                    id_peminjaman,
                    id_pengembalian,
                    jenis_aktivitas,
                    keterangan,
                    waktu_aktivitas
                ) VALUES (
                    NULL,
                    :id_peminjaman,
                    NULL,
                    'Peminjaman',
                    :keterangan,
                    NOW()
                )",

                [
                    ':id_peminjaman' =>
                        $idPeminjaman,

                    ':keterangan' =>
                        'Peminjaman buku ' . $kode
                ]
            );

            // Mengambil hasil transaksi

            $result = $this->getById($idPeminjaman);

            if (!$result) {

                throw new RuntimeException(
                    "Gagal mengambil hasil peminjaman"
                );
            }

            // Menyelesaikan transaksi database

            $this->conn->commit();

            return $result;

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {

                $this->conn->rollBack();
            }

            throw $e;
        }
    }
}