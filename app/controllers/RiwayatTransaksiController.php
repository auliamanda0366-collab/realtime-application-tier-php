<?php

class RiwayatTransaksiController extends Controller {

    private $service;

    public function __construct() {

        // Membuka koneksi database
        $database = new Database();

        $db = $database->getConnection();

        // Membuat Model/DAO riwayat transaksi
        $riwayat = new RiwayatTransaksi($db);

        // Menghubungkan Model dengan Service
        $this->service = new RiwayatTransaksiService(
            $riwayat
        );
    }

    // =========================================
    // GET: MENAMPILKAN RIWAYAT TRANSAKSI
    // =========================================

    public function index(): void {

        try {

            // Mengambil parameter pencarian
            // dan filter dari Client-Tier.
            $filter = [

                'keyword' => $_GET['keyword'] ?? '',

                'jenis' => $_GET['jenis'] ?? 'semua',

                'bulan' => $_GET['bulan'] ?? null,

                'tahun' => $_GET['tahun'] ?? null,

                'page' => $_GET['page'] ?? 1,

                'limit' => $_GET['limit'] ?? 100

            ];

            // Mengambil data melalui Service.
            $data = $this->service->getAll($filter);

            // Mengirim response JSON.
            $this->success(
                $data,
                'Riwayat transaksi berhasil ditampilkan'
            );

        } catch (InvalidArgumentException $e) {

            $this->error(
                $e->getMessage(),
                400
            );

        } catch (RuntimeException $e) {

            $this->handleRuntimeError($e);

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $this->error(
                'Terjadi kesalahan pada server',
                500
            );
        }
    }

    // =========================================
    // GET: DETAIL RIWAYAT BERDASARKAN ID
    // =========================================

    public function show($id): void {

        try {

            // Validasi ID riwayat.
            $id = filter_var(
                $id,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            );

            if ($id === false) {

                $this->error(
                    'ID riwayat transaksi tidak valid',
                    400
                );
            }

            // Mengambil detail riwayat.
            $data = $this->service->getById($id);

            if (!$data) {

                $this->error(
                    'Riwayat transaksi tidak ditemukan',
                    404
                );
            }

            $this->success(
                $data,
                'Detail riwayat berhasil ditampilkan'
            );

        } catch (InvalidArgumentException $e) {

            $this->error(
                $e->getMessage(),
                400
            );

        } catch (RuntimeException $e) {

            $this->handleRuntimeError($e);

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $this->error(
                'Terjadi kesalahan pada server',
                500
            );
        }
    }

    // =========================================
    // POST: PENAMBAHAN RIWAYAT MANUAL
    // TIDAK DIDUKUNG
    // =========================================

    public function create(): void {

        $this->error(
            'Riwayat transaksi dibuat secara otomatis '
            . 'melalui proses peminjaman dan pengembalian',
            405
        );
    }

    // =========================================
    // PUT / PATCH: UPDATE RIWAYAT
    // TIDAK DIDUKUNG
    // =========================================

    public function update($id): void {

        $this->error(
            'Riwayat transaksi tidak dapat '
            . 'diubah secara langsung',
            405
        );
    }

    // =========================================
    // DELETE: HAPUS RIWAYAT
    // TIDAK DIDUKUNG
    // =========================================

    public function delete($id): void {

        $this->error(
            'Riwayat transaksi tidak dapat '
            . 'dihapus secara langsung',
            405
        );
    }

    // =========================================
    // PENANGANAN KESALAHAN SERVICE
    // =========================================

    private function handleRuntimeError(
        RuntimeException $e
    ): void {

        if (
            $e->getMessage() ===
            'Penyimpanan database belum dihubungkan'
        ) {

            $this->error(
                'Penyimpanan database belum dihubungkan',
                503
            );
        }

        error_log($e->getMessage());

        $this->error(
            'Gagal mengambil riwayat transaksi',
            500
        );
    }
}