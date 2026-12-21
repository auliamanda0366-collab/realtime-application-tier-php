<?php

class PeminjamanService {

    // DAO/Repository akan dihubungkan setelah
    // database revisi tersedia.
    private $peminjaman;

    public function __construct($peminjaman = null) {
        $this->peminjaman = $peminjaman;
    }

    // =========================================
    // MENAMPILKAN SEMUA PEMINJAMAN
    // =========================================

    public function getAll() {

        $this->checkRepository();

        return $this->peminjaman->getAll();
    }

    // =========================================
    // MENAMPILKAN DETAIL PEMINJAMAN
    // =========================================

    public function getById(int $id) {

        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID peminjaman tidak valid'
            );
        }

        $this->checkRepository();

        return $this->peminjaman->getById($id);
    }

    // =========================================
    // MENAMBAHKAN PEMINJAMAN
    // =========================================

    public function create(array $input) {

        $data = $this->validatePeminjaman($input);

        // Penyimpanan database akan dilakukan
        // melalui Model/DAO.
        $this->checkRepository();

        $createdData = $this->peminjaman->create($data);

        if (!$createdData) {

            throw new RuntimeException(
                'Gagal menyimpan transaksi peminjaman'
            );
        }

        // Notifikasi setelah penyimpanan berhasil.
        $this->notifyRealTime(
            'peminjaman_updated',
            [
                'action' => 'create',
                'data' => $createdData
            ]
        );

        return $createdData;
    }

    // =========================================
    // VALIDASI DATA PEMINJAMAN
    // =========================================

    public function validatePeminjaman(array $input): array {

        $this->validateRequired(
            $input,
            [
                'id_anggota',
                'id_buku',
                'id_petugas',
                'tanggal_pinjam',
                'tanggal_jatuh_tempo'
            ]
        );

        $idAnggota = $this->validateId(
            $input['id_anggota'],
            'ID anggota'
        );

        $idBuku = $this->validateId(
            $input['id_buku'],
            'ID buku'
        );

        $idPetugas = $this->validateId(
            $input['id_petugas'],
            'ID petugas'
        );

        $tanggalPinjam = $this->validateDate(
            $input['tanggal_pinjam'],
            'Tanggal pinjam'
        );

        $tanggalTempo = $this->validateDate(
            $input['tanggal_jatuh_tempo'],
            'Tanggal jatuh tempo'
        );

        if ($tanggalTempo < $tanggalPinjam) {

            throw new InvalidArgumentException(
                'Tanggal jatuh tempo tidak boleh '
                . 'sebelum tanggal pinjam'
            );
        }

        // Catatan bersifat opsional
        $catatan = $input['catatan'] ?? '';

        if (!is_string($catatan)) {
            throw new InvalidArgumentException(
                'Catatan harus berupa teks'
            );
        }

        $catatan = trim($catatan);

        return [
            'id_anggota' => $idAnggota,
            'id_buku' => $idBuku,
            'id_petugas' => $idPetugas,
            'tanggal_pinjam' =>
                $tanggalPinjam->format('Y-m-d'),
            'tanggal_jatuh_tempo' =>
                $tanggalTempo->format('Y-m-d'),
            'catatan' => $catatan,
            'status' => 'Dipinjam'
        ];
    }

    // =========================================
    // VALIDASI FIELD WAJIB
    // =========================================

    private function validateRequired(
        array $input,
        array $requiredFields
    ): void {

        $missing = [];

        foreach ($requiredFields as $field) {

            if (
                !isset($input[$field])
                || !is_scalar($input[$field])
                || trim((string) $input[$field]) === ''
            ) {

                $missing[] = $field;
            }
        }

        if (!empty($missing)) {

            throw new InvalidArgumentException(
                'Field wajib: ' . implode(', ', $missing)
            );
        }
    }

    // =========================================
    // VALIDASI ID
    // =========================================

    private function validateId($value, string $label): int {

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1
                ]
            ]
        );

        if ($id === false) {

            throw new InvalidArgumentException(
                $label . ' tidak valid'
            );
        }

        return $id;
    }

    // =========================================
    // VALIDASI FORMAT TANGGAL
    // =========================================

    private function validateDate(
        $value,
        string $label
    ): DateTimeImmutable {

        if (!is_string($value)) {

            throw new InvalidArgumentException(
                $label . ' tidak valid'
            );
        }

        $value = trim($value);

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $value
        );

        if (
            $date === false
            || $date->format('Y-m-d') !== $value
        ) {

            throw new InvalidArgumentException(
                $label . ' harus berformat YYYY-MM-DD'
            );
        }

        return $date;
    }

    // =========================================
    // MEMERIKSA KETERSEDIAAN MODEL/DAO
    // =========================================

    private function checkRepository(): void {

        if ($this->peminjaman === null) {

            throw new RuntimeException(
                'Penyimpanan database belum dihubungkan'
            );
        }
    }

    // =========================================
    // NOTIFIKASI REAL-TIME
    // =========================================

    private function notifyRealTime(
        string $event,
        array $data
    ): void {

        $payload = json_encode([
            'event' => $event,
            'data' => $data
        ]);

        if ($payload === false) {
            return;
        }

        $options = [
            'http' => [
                'method' => 'POST',

                'header' =>
                    "Content-Type: application/json\r\n"
                    . "Content-Length: "
                    . strlen($payload)
                    . "\r\n",

                'content' => $payload,

                'timeout' => 3.0,

                'ignore_errors' => true
            ]
        ];

        $context = stream_context_create($options);

        $result = @file_get_contents(
            'http://localhost:3000/notify',
            false,
            $context
        );

        if ($result === false) {

            error_log(
                'Notifikasi WebSocket peminjaman gagal'
            );
        }
    }
}