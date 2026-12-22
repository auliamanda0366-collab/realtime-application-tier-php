<?php

class PengembalianService {

    // Tarif sementara untuk pengujian.
    // Nantinya diambil dari tabel pengaturan.
    private const DENDA_PER_HARI = 1000;

    // Model/DAO akan dihubungkan setelah
    // database revisi tersedia.
    private $pengembalian;

    public function __construct($pengembalian = null) {
        $this->pengembalian = $pengembalian;
    }

    // =========================================
    // MENAMPILKAN PEMINJAMAN AKTIF
    // =========================================

    public function getAll() {

        $this->checkRepository();

        return $this->pengembalian->getActive();
    }

    // =========================================
    // MENCARI TRANSAKSI
    // =========================================

    public function getById(int $id) {

        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID peminjaman tidak valid'
            );
        }

        $this->checkRepository();

        return $this->pengembalian->getById($id);
    }

    // =========================================
    // PROSES PENGEMBALIAN
    // =========================================

    public function create(array $input) {

        $data = $this->validatePengembalian($input);

        $this->checkRepository();

        // Mengambil data peminjaman asli.
        $peminjaman = $this->pengembalian->getById(
            $data['id_peminjaman']
        );

        if (!$peminjaman) {

            throw new RuntimeException(
                'Transaksi peminjaman tidak ditemukan'
            );
        }

        // Mencegah pengembalian dua kali.
        if (
            $peminjaman['status'] === 'Dikembalikan'
            || !empty($peminjaman['tanggal_kembali'])
        ) {

            throw new InvalidArgumentException(
                'Buku sudah dikembalikan'
            );
        }

        $tanggalPinjam = $this->validateDate(
            $peminjaman['tanggal_pinjam'],
            'Tanggal pinjam'
        );

        $tanggalKembali = $this->validateDate(
            $data['tanggal_kembali'],
            'Tanggal kembali'
        );

        // Validasi tanggal pengembalian.
        if ($tanggalKembali < $tanggalPinjam) {

            throw new InvalidArgumentException(
                'Tanggal kembali tidak boleh sebelum '
                . 'tanggal pinjam'
            );
        }

        // Menghitung keterlambatan dan denda.
        $estimasi = $this->hitungDenda(
            $peminjaman['tanggal_jatuh_tempo'],
            $data['tanggal_kembali']
        );

        $data['jumlah_hari_terlambat'] =
            $estimasi['jumlah_hari_terlambat'];

        $data['denda'] = $estimasi['denda'];

        $data['status'] = 'Dikembalikan';

        // Penyimpanan melalui Model/DAO.
        $createdData = $this->pengembalian->create(
            $data
        );

        if (!$createdData) {

            throw new RuntimeException(
                'Gagal menyimpan pengembalian buku'
            );
        }

        // Mengirim notifikasi setelah
        // penyimpanan transaksi berhasil.
        $this->notifyRealTime(
            'pengembalian_updated',
            [
                'action' => 'create',
                'id_peminjaman' =>
                    $data['id_peminjaman'],
                'data' => $createdData
            ]
        );

        return $createdData;
    }

    // =========================================
    // VALIDASI PENGEMBALIAN
    // =========================================

    public function validatePengembalian(
        array $input
    ): array {

        $this->validateRequired(
            $input,
            [
                'id_peminjaman',
                'id_petugas',
                'tanggal_kembali',
                'kondisi_buku'
            ]
        );

        $idPeminjaman = $this->validateId(
            $input['id_peminjaman'],
            'ID peminjaman'
        );

        $idPetugas = $this->validateId(
            $input['id_petugas'],
            'ID petugas'
        );

        $tanggalKembali = $this->validateDate(
            $input['tanggal_kembali'],
            'Tanggal kembali'
        );

        if (!is_string($input['kondisi_buku'])) {

            throw new InvalidArgumentException(
                'Kondisi buku harus berupa teks'
            );
        }

        $kondisiBuku = trim(
            $input['kondisi_buku']
        );

        if ($kondisiBuku === '') {

            throw new InvalidArgumentException(
                'Kondisi buku wajib diisi'
            );
        }

        return [
            'id_peminjaman' => $idPeminjaman,
            'id_petugas' => $idPetugas,
            'tanggal_kembali' =>
                $tanggalKembali->format('Y-m-d'),
            'kondisi_buku' => $kondisiBuku
        ];
    }

    // =========================================
    // PERHITUNGAN DENDA
    // =========================================

    public function hitungDenda(
        string $tanggalTempo,
        string $tanggalKembali
    ): array {

        $tempo = $this->validateDate(
            $tanggalTempo,
            'Tanggal jatuh tempo'
        );

        $kembali = $this->validateDate(
            $tanggalKembali,
            'Tanggal kembali'
        );

        $jumlahHari = 0;

        if ($kembali > $tempo) {

            $jumlahHari = (int) $tempo
                ->diff($kembali)
                ->days;
        }

        $denda = $jumlahHari
            * self::DENDA_PER_HARI;

        return [
            'jumlah_hari_terlambat' => $jumlahHari,
            'tarif_per_hari' => self::DENDA_PER_HARI,
            'denda' => $denda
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
                'Field wajib: '
                . implode(', ', $missing)
            );
        }
    }

    // =========================================
    // VALIDASI ID
    // =========================================

    private function validateId(
        $value,
        string $label
    ): int {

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
    // MEMERIKSA MODEL/DAO
    // =========================================

    private function checkRepository(): void {

        if ($this->pengembalian === null) {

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

        $context = stream_context_create(
            $options
        );

        $result = @file_get_contents(
            'http://localhost:3000/notify',
            false,
            $context
        );

        if ($result === false) {

            error_log(
                'Notifikasi WebSocket pengembalian gagal'
            );
        }
    }
}