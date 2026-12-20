<?php

class PeminjamanController extends Controller {

    private $service;

    public function __construct() {

        // Membuka koneksi database
        $database = new Database();
        $db = $database->getConnection();

        // Membuat Model/DAO peminjaman
        $peminjaman = new Peminjaman($db);

        // Menghubungkan Model dengan Service
        $this->service = new PeminjamanService($peminjaman);
    }

    // =========================================
    // GET: MENAMPILKAN SEMUA PEMINJAMAN
    // =========================================

    public function index(): void {

        try {

            $data = $this->service->getAll();

            $this->success(
                $data,
                'Data peminjaman berhasil ditampilkan'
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
    // GET: DETAIL PEMINJAMAN BERDASARKAN ID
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
                    'Data peminjaman tidak ditemukan',
                    404
                );
            }

            $this->success(
                $data,
                'Detail peminjaman berhasil ditampilkan'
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
    // POST: MENAMBAHKAN PEMINJAMAN
    // =========================================

    public function create(): void {

        try {

            // Mengambil data JSON dari Client-Tier.
            $input = $this->getJsonInput();

            if ($input === null || empty($input)) {

                $this->error(
                    'Data peminjaman tidak boleh kosong',
                    400
                );
            }

            // Memproses transaksi melalui Service.
            $data = $this->service->create($input);

            // Response setelah penyimpanan berhasil.
            $this->success(
                $data,
                'Peminjaman buku berhasil disimpan',
                201
            );

        } catch (InvalidArgumentException $e) {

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
    // PUT / PATCH: UPDATE LANGSUNG TIDAK DIDUKUNG
    // =========================================

    public function update($id): void {

        $this->error(
            'Perubahan status peminjaman dilakukan '
            . 'melalui modul pengembalian',
            405
        );
    }

    // =========================================
    // DELETE: HAPUS TRANSAKSI TIDAK DIDUKUNG
    // =========================================

    public function delete($id): void {

        $this->error(
            'Penghapusan transaksi peminjaman '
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

        error_log($e->getMessage());

        $this->error(
            'Gagal memproses transaksi peminjaman',
            500
        );
    }
}