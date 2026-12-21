<?php

require_once __DIR__ . '/../core/Model.php';

class RiwayatTransaksi extends Model {

    public function __construct($db) {

        parent::__construct($db);

        $this->table = "riwayat_transaksi";
    }

    // =========================================
    // QUERY DASAR RIWAYAT TRANSAKSI
    // =========================================

    private function baseQuery(): string {

        return "
            SELECT

                r.id_riwayat,
                r.id_user,
                r.id_peminjaman,
                r.id_pengembalian,

                p.kode_transaksi,
                p.kode_transaksi AS kode,

                a.id_anggota,
                a.nim,
                a.nama AS nama_anggota,

                CONCAT(
                    a.nama, ' - ', a.nim
                ) AS anggota,

                d.id_detail,
                b.id_buku,
                b.kode_buku,
                b.judul AS judul_buku,

                CONCAT(
                    b.kode_buku, ' - ', b.judul
                ) AS buku,

                p.tanggal_pinjam,
                p.tanggal_jatuh_tempo,

                pg.kode_pengembalian,

                pg.tanggal_pengembalian
                    AS tanggal_kembali,

                CASE
                    WHEN r.jenis_aktivitas = 'Pengembalian'
                    THEN pg.tanggal_pengembalian
                    ELSE p.tanggal_pinjam
                END AS tanggal,

                r.jenis_aktivitas,

                r.jenis_aktivitas AS jenis,

                p.status AS status_peminjaman,

                CASE

                    WHEN p.status = 'Dikembalikan'
                    THEN 'Selesai'

                    WHEN r.jenis_aktivitas = 'Pengembalian'
                    THEN 'Selesai'

                    WHEN p.tanggal_jatuh_tempo < CURDATE()
                    THEN 'Terlambat'

                    WHEN p.status = 'Terlambat'
                    THEN 'Terlambat'

                    ELSE 'Aktif'

                END AS status,

                COALESCE(
                    pg.total_denda, 0
                ) AS denda,

                r.keterangan,
                r.waktu_aktivitas

            FROM riwayat_transaksi r

            INNER JOIN peminjaman p
                ON p.id_peminjaman = r.id_peminjaman

            INNER JOIN anggota a
                ON a.id_anggota = p.id_anggota

            INNER JOIN detail_peminjaman d
                ON d.id_peminjaman = p.id_peminjaman

            INNER JOIN buku b
                ON b.id_buku = d.id_buku

            LEFT JOIN pengembalian pg
                ON pg.id_pengembalian = r.id_pengembalian
        ";
    }

    // =========================================
    // MENAMPILKAN RIWAYAT TRANSAKSI
    // PENCARIAN, FILTER, DAN PAGINATION
    // =========================================

    public function getAll(array $filter = []): array {

        $keyword = trim(
            $filter['keyword'] ?? ''
        );

        $jenis =
            $filter['jenis'] ?? 'semua';

        $bulan =
            $filter['bulan'] ?? null;

        $tahun =
            $filter['tahun'] ?? null;

        $page = max(
            1,
            (int) ($filter['page'] ?? 1)
        );

        $limit = max(
            1,
            min(
                1000,
                (int) ($filter['limit'] ?? 100)
            )
        );

        if ($page - 1 > intdiv(PHP_INT_MAX, $limit)) {

            throw new InvalidArgumentException(
                'Nomor halaman terlalu besar'
            );
        }

        $offset = ($page - 1) * $limit;

        $conditions = [

            "r.jenis_aktivitas IN (
                'Peminjaman',
                'Pengembalian'
            )"

        ];

        $params = [];

        // =====================================
        // PENCARIAN BERDASARKAN KATA KUNCI
        // =====================================

        if ($keyword !== '') {

            $conditions[] = "
                (
                    p.kode_transaksi LIKE :keyword1

                    OR a.nama LIKE :keyword2

                    OR a.nim LIKE :keyword3

                    OR b.kode_buku LIKE :keyword4

                    OR b.judul LIKE :keyword5

                    OR pg.kode_pengembalian LIKE :keyword6
                )
            ";

            $nilaiKeyword = '%' . $keyword . '%';

            $params[':keyword1'] = $nilaiKeyword;
            $params[':keyword2'] = $nilaiKeyword;
            $params[':keyword3'] = $nilaiKeyword;
            $params[':keyword4'] = $nilaiKeyword;
            $params[':keyword5'] = $nilaiKeyword;
            $params[':keyword6'] = $nilaiKeyword;
        }

        // =====================================
        // FILTER JENIS TRANSAKSI
        // =====================================

        if ($jenis === 'peminjaman') {

            $conditions[] =
                "r.jenis_aktivitas = :jenis";

            $params[':jenis'] = 'Peminjaman';

        } elseif ($jenis === 'pengembalian') {

            $conditions[] =
                "r.jenis_aktivitas = :jenis";

            $params[':jenis'] = 'Pengembalian';
        }

        // =====================================
        // FILTER PERIODE TRANSAKSI
        // =====================================

        if ($tahun !== null) {

            if ($bulan !== null) {

                $awal = new DateTimeImmutable(
                    sprintf(
                        '%04d-%02d-01',
                        $tahun,
                        $bulan
                    )
                );

                $akhir = $awal->modify('+1 month');

            } else {

                $awal = new DateTimeImmutable(
                    sprintf('%04d-01-01', $tahun)
                );

                $akhir = $awal->modify('+1 year');
            }

            $conditions[] = "
                (
                    (
                        r.jenis_aktivitas = 'Peminjaman'

                        AND p.tanggal_pinjam >= :awal1

                        AND p.tanggal_pinjam < :akhir1
                    )

                    OR

                    (
                        r.jenis_aktivitas = 'Pengembalian'

                        AND pg.tanggal_pengembalian >= :awal2

                        AND pg.tanggal_pengembalian < :akhir2
                    )
                )
            ";

            $params[':awal1'] =
                $awal->format('Y-m-d');

            $params[':akhir1'] =
                $akhir->format('Y-m-d');

            $params[':awal2'] =
                $awal->format('Y-m-d');

            $params[':akhir2'] =
                $akhir->format('Y-m-d');
        }

        // =====================================
        // MENGGABUNGKAN QUERY DAN FILTER
        // =====================================

        $where = implode(
            ' AND ',
            $conditions
        );

        $query = $this->baseQuery() . "

            WHERE $where

            ORDER BY
                r.id_riwayat DESC,
                d.id_detail DESC

            LIMIT $limit

            OFFSET $offset
        ";

        $stmt = $this->executeQuery(
            $query,
            $params
        );

        return $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );
    }

    // =========================================
    // MENAMPILKAN DETAIL RIWAYAT TRANSAKSI
    // =========================================

    public function getById(int $id) {

        $query = $this->baseQuery() . "

            WHERE r.id_riwayat = :id

            ORDER BY d.id_detail ASC

            LIMIT 1
        ";

        $stmt = $this->executeQuery(

            $query,

            [
                ':id' => $id
            ]
        );

        return $stmt->fetch(
            PDO::FETCH_ASSOC
        );
    }
}