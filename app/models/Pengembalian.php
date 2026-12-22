<?php

require_once __DIR__ . '/../core/Model.php';

class Pengembalian extends Model {

    public function __construct($db) {
        parent::__construct($db);
        $this->table = "pengembalian";
    }

    // =========================================
    // QUERY DASAR PENGEMBALIAN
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
                pg.id_pengembalian,
                pg.kode_pengembalian,
                pg.tanggal_pengembalian AS tanggal_kembali,
                pg.total_denda AS denda,
                dp.kondisi_buku
            FROM peminjaman p
            INNER JOIN anggota a
                ON a.id_anggota = p.id_anggota
            INNER JOIN detail_peminjaman d
                ON d.id_peminjaman = p.id_peminjaman
            INNER JOIN buku b
                ON b.id_buku = d.id_buku
            LEFT JOIN pengembalian pg
                ON pg.id_peminjaman = p.id_peminjaman
            LEFT JOIN detail_pengembalian dp
                ON dp.id_pengembalian = pg.id_pengembalian
                AND dp.id_detail = d.id_detail
        ";
    }

    // =========================================
    // MENAMPILKAN PEMINJAMAN AKTIF
    // =========================================

    public function getActive(
        int $limit = 100,
        int $offset = 0
    ): array {

        $limit = max(1, min($limit, 1000));
        $offset = max(0, $offset);

        $query = $this->baseQuery() . "
            WHERE p.status IN ('Dipinjam', 'Terlambat')
            AND pg.id_pengembalian IS NULL
            ORDER BY p.id_peminjaman DESC
            LIMIT $limit OFFSET $offset
        ";

        $stmt = $this->executeQuery($query);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================
    // MENCARI TRANSAKSI BERDASARKAN ID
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
    // MENYIMPAN TRANSAKSI PENGEMBALIAN
    // =========================================

    public function create(array $data): array {

        try {

            $this->conn->beginTransaction();

            $idPeminjaman =
                (int) $data['id_peminjaman'];

            $idPetugas =
                (int) $data['id_petugas'];

            $tanggalKembali =
                $data['tanggal_kembali'];

            $kondisiBuku =
                $data['kondisi_buku'];

            // =================================
            // VALIDASI KONDISI BUKU
            // =================================

            if ($kondisiBuku !== 'Baik') {

                throw new InvalidArgumentException(
                    'Pengembalian kondisi selain Baik '
                    . 'belum didukung'
                );
            }

            // =================================
            // MEMERIKSA DAN MENGUNCI PEMINJAMAN
            // =================================

            $stmt = $this->executeQuery(

                "SELECT *
                 FROM peminjaman
                 WHERE id_peminjaman = :id
                 FOR UPDATE",

                [
                    ':id' => $idPeminjaman
                ]
            );

            $peminjaman =
                $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$peminjaman) {

                throw new RuntimeException(
                    'Transaksi peminjaman tidak ditemukan'
                );
            }

            // =================================
            // MENCEGAH PENGEMBALIAN GANDA
            // =================================

            if (
                $peminjaman['status'] === 'Dikembalikan'
            ) {

                throw new InvalidArgumentException(
                    'Buku sudah dikembalikan'
                );
            }

            $stmt = $this->executeQuery(

                "SELECT id_pengembalian
                 FROM pengembalian
                 WHERE id_peminjaman = :id
                 FOR UPDATE",

                [
                    ':id' => $idPeminjaman
                ]
            );

            if ($stmt->fetch()) {

                throw new InvalidArgumentException(
                    'Buku sudah dikembalikan'
                );
            }

            if (!in_array(
                $peminjaman['status'],
                ['Dipinjam', 'Terlambat'],
                true
            )) {

                throw new InvalidArgumentException(
                    'Status peminjaman tidak valid'
                );
            }

            // =================================
            // VALIDASI PETUGAS
            // =================================

            $stmt = $this->executeQuery(

                "SELECT id_petugas
                 FROM petugas
                 WHERE id_petugas = :id",

                [
                    ':id' => $idPetugas
                ]
            );

            if (!$stmt->fetch()) {

                throw new InvalidArgumentException(
                    'Petugas tidak ditemukan'
                );
            }

            // =================================
            // MENGAMBIL DETAIL PEMINJAMAN
            // =================================

            $stmt = $this->executeQuery(

                "SELECT
                    id_detail,
                    id_buku,
                    jumlah
                 FROM detail_peminjaman
                 WHERE id_peminjaman = :id
                 FOR UPDATE",

                [
                    ':id' => $idPeminjaman
                ]
            );

            $details =
                $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($details) !== 1) {

                throw new InvalidArgumentException(
                    'Pengembalian saat ini hanya mendukung '
                    . 'satu buku per transaksi'
                );
            }

            $detail = $details[0];

            $idDetail =
                (int) $detail['id_detail'];

            $idBuku =
                (int) $detail['id_buku'];

            $jumlah =
                (int) $detail['jumlah'];

            if ($jumlah !== 1) {

                throw new InvalidArgumentException(
                    'Jumlah buku harus satu'
                );
            }

            // =================================
            // VALIDASI TANGGAL DAN DENDA
            // =================================

            $pinjam = new DateTimeImmutable(
                $peminjaman['tanggal_pinjam']
            );

            $tempo = new DateTimeImmutable(
                $peminjaman['tanggal_jatuh_tempo']
            );

            $kembali = new DateTimeImmutable(
                $tanggalKembali
            );

            if ($kembali < $pinjam) {

                throw new InvalidArgumentException(
                    'Tanggal kembali tidak boleh sebelum '
                    . 'tanggal pinjam'
                );
            }

            $jumlahHariTerlambat = 0;

            if ($kembali > $tempo) {

                $jumlahHariTerlambat =
                    (int) $tempo->diff($kembali)->days;
            }

            // Tarif sementara mengikuti Service.

            $denda = $jumlahHariTerlambat * 1000;

            // =================================
            // MEMERIKSA DAN MENGUNCI STOK
            // =================================

            $stmt = $this->executeQuery(

                "SELECT stok, stok_tersedia
                 FROM buku
                 WHERE id_buku = :id
                 FOR UPDATE",

                [
                    ':id' => $idBuku
                ]
            );

            $buku =
                $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$buku) {

                throw new RuntimeException(
                    'Buku tidak ditemukan'
                );
            }

            if (
                (int) $buku['stok_tersedia'] + $jumlah
                > (int) $buku['stok']
            ) {

                throw new RuntimeException(
                    'Stok pengembalian melebihi stok total'
                );
            }

            // =================================
            // MEMBUAT KODE PENGEMBALIAN
            // =================================

            $kodePengembalian =
                'KMB-' .
                strtoupper(bin2hex(random_bytes(8)));

            // =================================
            // INSERT TABEL PENGEMBALIAN
            // =================================

            $this->executeQuery(

                "INSERT INTO pengembalian (
                    kode_pengembalian,
                    id_peminjaman,
                    id_petugas,
                    tanggal_pengembalian,
                    total_denda,
                    keterangan
                ) VALUES (
                    :kode,
                    :id_peminjaman,
                    :id_petugas,
                    :tanggal_pengembalian,
                    :total_denda,
                    :keterangan
                )",

                [
                    ':kode' =>
                        $kodePengembalian,

                    ':id_peminjaman' =>
                        $idPeminjaman,

                    ':id_petugas' =>
                        $idPetugas,

                    ':tanggal_pengembalian' =>
                        $tanggalKembali,

                    ':total_denda' =>
                        $denda,

                    ':keterangan' =>
                        'Pengembalian buku PINJAMBU'
                ]
            );

            $idPengembalian =
                (int) $this->conn->lastInsertId();

            // =================================
            // INSERT DETAIL PENGEMBALIAN
            // =================================

            $this->executeQuery(

                "INSERT INTO detail_pengembalian (
                    id_pengembalian,
                    id_detail,
                    jumlah_dikembalikan,
                    kondisi_buku,
                    denda,
                    keterangan
                ) VALUES (
                    :id_pengembalian,
                    :id_detail,
                    :jumlah,
                    :kondisi,
                    :denda,
                    :keterangan
                )",

                [
                    ':id_pengembalian' =>
                        $idPengembalian,

                    ':id_detail' =>
                        $idDetail,

                    ':jumlah' =>
                        $jumlah,

                    ':kondisi' =>
                        $kondisiBuku,

                    ':denda' =>
                        $denda,

                    ':keterangan' =>
                        'Buku dikembalikan'
                ]
            );

            // =================================
            // MENAMBAHKAN STOK BUKU
            // =================================

            $stmt = $this->executeQuery(

                "UPDATE buku
                 SET stok_tersedia =
                     stok_tersedia + :jumlah
                 WHERE id_buku = :id",

                [
                    ':jumlah' => $jumlah,
                    ':id' => $idBuku
                ]
            );

            if ($stmt->rowCount() !== 1) {

                throw new RuntimeException(
                    'Gagal memperbarui stok buku'
                );
            }

            // =================================
            // MEMPERBARUI STATUS PEMINJAMAN
            // =================================

            $stmt = $this->executeQuery(

                "UPDATE peminjaman
                 SET status = 'Dikembalikan'
                 WHERE id_peminjaman = :id
                 AND status IN ('Dipinjam', 'Terlambat')",

                [
                    ':id' => $idPeminjaman
                ]
            );

            if ($stmt->rowCount() !== 1) {

                throw new RuntimeException(
                    'Gagal memperbarui status peminjaman'
                );
            }

            // =================================
            // MENCATAT RIWAYAT TRANSAKSI
            // =================================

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
                    :id_pengembalian,
                    'Pengembalian',
                    :keterangan,
                    NOW()
                )",

                [
                    ':id_peminjaman' =>
                        $idPeminjaman,

                    ':id_pengembalian' =>
                        $idPengembalian,

                    ':keterangan' =>
                        'Pengembalian buku '
                        . $peminjaman['kode_transaksi']
                ]
            );

            // =================================
            // MENGAMBIL HASIL TRANSAKSI
            // =================================

            $result =
                $this->getById($idPeminjaman);

            if (!$result) {

                throw new RuntimeException(
                    'Gagal mengambil hasil pengembalian'
                );
            }

            $result['jumlah_hari_terlambat'] =
                $jumlahHariTerlambat;

            $result['denda'] = $denda;

            $result['total_denda'] = $denda;

            $result['stok_tersedia'] =
                (int) $buku['stok_tersedia']
                + $jumlah;

            // =================================
            // MENYELESAIKAN TRANSAKSI
            // =================================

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