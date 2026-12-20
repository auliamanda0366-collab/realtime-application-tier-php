<?php

class RiwayatTransaksiService {

    // Model/DAO akan dihubungkan setelah
    // database revisi tersedia.
    private $riwayat;

    public function __construct($riwayat = null) {

        $this->riwayat = $riwayat;
    }

    // =========================================
    // MENAMPILKAN RIWAYAT TRANSAKSI
    // =========================================

    public function getAll(array $input = []): array {

        $filter = $this->validateFilter($input);

        $this->checkRepository();

        return $this->riwayat->getAll($filter);
    }

    // =========================================
    // MENAMPILKAN DETAIL RIWAYAT
    // =========================================

    public function getById(int $id) {

        if ($id <= 0) {

            throw new InvalidArgumentException(
                'ID riwayat transaksi tidak valid'
            );
        }

        $this->checkRepository();

        return $this->riwayat->getById($id);
    }

    // =========================================
    // PENCARIAN TRANSAKSI
    // =========================================

    public function search(string $keyword): array {

        return $this->getAll([
            'keyword' => $keyword
        ]);
    }

    // =========================================
    // FILTER JENIS TRANSAKSI
    // =========================================

    public function filterJenis(string $jenis): array {

        return $this->getAll([
            'jenis' => $jenis
        ]);
    }

    // =========================================
    // FILTER PERIODE TRANSAKSI
    // =========================================

    public function filterPeriode(
        int $bulan,
        int $tahun
    ): array {

        return $this->getAll([
            'bulan' => $bulan,
            'tahun' => $tahun
        ]);
    }

    // =========================================
    // VALIDASI FILTER
    // =========================================

    public function validateFilter(array $input): array {

        // Kata kunci pencarian
        $keyword = $input['keyword'] ?? '';

        if (!is_string($keyword)) {

            throw new InvalidArgumentException(
                'Kata kunci harus berupa teks'
            );
        }

        $keyword = trim($keyword);

        // Jenis transaksi
        $jenis = $input['jenis'] ?? 'semua';

        if (!is_string($jenis)) {

            throw new InvalidArgumentException(
                'Jenis transaksi tidak valid'
            );
        }

        $jenis = strtolower(trim($jenis));

        if ($jenis === 'semua transaksi') {
            $jenis = 'semua';
        }

        $jenisDiizinkan = [
            'semua',
            'peminjaman',
            'pengembalian'
        ];

        if (!in_array(
            $jenis,
            $jenisDiizinkan,
            true
        )) {

            throw new InvalidArgumentException(
                'Jenis transaksi tidak valid'
            );
        }

        // Filter bulan dan tahun
        $bulan = null;
        $tahun = null;

        if (
            isset($input['bulan'])
            && $input['bulan'] !== ''
        ) {

            $bulan = filter_var(
                $input['bulan'],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 12
                    ]
                ]
            );

            if ($bulan === false) {

                throw new InvalidArgumentException(
                    'Bulan harus antara 1 sampai 12'
                );
            }
        }

        if (
            isset($input['tahun'])
            && $input['tahun'] !== ''
        ) {

            $tahun = filter_var(
                $input['tahun'],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1900,
                        'max_range' => 2100
                    ]
                ]
            );

            if ($tahun === false) {

                throw new InvalidArgumentException(
                    'Tahun tidak valid'
                );
            }
        }

        if ($bulan !== null && $tahun === null) {

            throw new InvalidArgumentException(
                'Tahun diperlukan jika bulan diisi'
            );
        }

        // Pagination untuk data transaksi besar
        $page = filter_var(
            $input['page'] ?? 1,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1
                ]
            ]
        );

        $limit = filter_var(
            $input['limit'] ?? 100,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 1000
                ]
            ]
        );

        if ($page === false || $limit === false) {

            throw new InvalidArgumentException(
                'Pagination tidak valid'
            );
        }

        return [
            'keyword' => $keyword,
            'jenis' => $jenis,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'page' => $page,
            'limit' => $limit
        ];
    }

    // =========================================
    // MEMERIKSA MODEL/DAO
    // =========================================

    private function checkRepository(): void {

        if ($this->riwayat === null) {

            throw new RuntimeException(
                'Penyimpanan database belum dihubungkan'
            );
        }
    }
}