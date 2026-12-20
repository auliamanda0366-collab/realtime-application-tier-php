<?php

class PengembalianController extends Controller {

    private $service;

    public function __construct() {

        // Membuka koneksi database
        $database = new Database();
        $db = $database->getConnection();

        // Membuat Model/DAO pengembalian
        $pengembalian = new Pengembalian($db);

        // Menghubungkan Model dengan Service
        $this->service = new PengembalianService(
            $pengembalian
        );
    }

    // =========================================
    // GET: MENAMPILKAN PEMINJAMAN AKTIF
    // =========================================

    public function index(): void {

        try {

            $data = $this->service->getAll();

            $this->success(
                $data,
                'Data peminjaman aktif berhasil ditampilkan'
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
    // GET: DETAIL TRANSAKSI PEMINJAMAN
    // =========================================

    public function show($id): void {

        try {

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
                    'ID peminjaman tidak valid',
                    400
                );
            }

            $data = $this->service->getById($id);

            if (!$data) {

                $this->error(
                    'Transaksi peminjaman tidak ditemukan',
                    404
                );
            }

            $this->success(
                $data,
                'Detail transaksi berhasil ditampilkan'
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
    // POST: KONFIRMASI PENGEMBALIAN BUKU
    // =========================================

    public function create(): void {

        try {

            // Mengambil JSON dari Client-Tier.
            $input = $this->getJsonInput();

            if ($input === null || empty($input)) {

                $this->error(
                    'Data pengembalian tidak boleh kosong',
                    400
                );
            }

            // Memproses pengembalian melalui Service.
            $data = $this->service->create($input);

            // Mengirim response jika berhasil.
            $this->success(
                $data,
                'Pengembalian buku berhasil dikonfirmasi',
                201
            );

        } catch (InvalidArgumentException $e) {

            if ($e->getMessage() === 'Buku sudah dikembalikan') {

                $this->error(
                    $e->getMessage(),
                    409
                );
            }

            $this->error(
                $e->getMessage(),
                400
            );

        } catch (TypeError $e) {

            $this->error(
                'Format data JSON tidak valid',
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
    // PUT / PATCH: UPDATE TIDAK DIDUKUNG
    // =========================================

    public function update($id): void {

        $this->error(
            'Perubahan transaksi pengembalian '
            . 'belum didukung',
            405
        );
    }

    // =========================================
    // DELETE: HAPUS TRANSAKSI TIDAK DIDUKUNG
    // =========================================

    public function delete($id): void {

        $this->error(
            'Penghapusan transaksi pengembalian '
            . 'belum didukung',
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

        if (
            $e->getMessage() ===
            'Transaksi peminjaman tidak ditemukan'
        ) {

            $this->error(
                'Transaksi peminjaman tidak ditemukan',
                404
            );
        }

        error_log($e->getMessage());

        $this->error(
            'Gagal memproses pengembalian buku',
            500
        );
    }
}