<?php

class BukuService {
    private $buku;

    public function __construct(Buku $buku) {
        $this->buku = $buku;
    }

    public function getAll(string $q = '', ?int $idKategori = null, int $limit = 100): array {
        return $this->buku->getAll(trim($q), $idKategori, $limit);
    }

    public function getById(int $id) {
        return $this->buku->getById($id);
    }

    public function create(array $input): array {
        $this->validateRequired($input, ['kode_buku', 'judul', 'penulis', 'id_penerbit', 'id_kategori', 'tahun_terbit', 'stok']);
        $this->assignFields($input, null);

        if ($this->buku->create()) {
            $created = $this->buku->getById($this->buku->id_buku);
            $this->notifyRealTime('buku_updated', ['action' => 'create', 'id' => $this->buku->id_buku]);
            return $created;
        }
        throw new Exception('Gagal menambahkan buku', 500);
    }

    public function update(int $id, array $input): array {
        $existing = $this->buku->getById($id);
        if (!$existing) {
            throw new Exception('Data buku tidak ditemukan', 404);
        }

        $this->validateRequired($input, ['kode_buku', 'judul', 'penulis', 'id_penerbit', 'id_kategori', 'tahun_terbit', 'stok']);
        $this->buku->id_buku = $id;
        $this->assignFields($input, $existing);

        $this->buku->update();
        $updated = $this->buku->getById($id);
        $this->notifyRealTime('buku_updated', ['action' => 'update', 'id' => $id]);
        return $updated;
    }

    public function delete(int $id): void {
        $this->buku->id_buku = $id;
        if (!$this->buku->delete()) {
            throw new Exception('Data buku tidak ditemukan', 404);
        }
        $this->notifyRealTime('buku_updated', ['action' => 'delete', 'id' => $id]);
    }

    private function assignFields(array $input, ?array $existing): void {
        $idPenerbit = filter_var($input['id_penerbit'], FILTER_VALIDATE_INT);
        $idKategori = filter_var($input['id_kategori'], FILTER_VALIDATE_INT);
        $tahunTerbit = filter_var($input['tahun_terbit'], FILTER_VALIDATE_INT);
        $stok = filter_var($input['stok'], FILTER_VALIDATE_INT);

        if ($idPenerbit === false || $idPenerbit <= 0) {
            throw new Exception('Penerbit tidak valid', 400);
        }
        if ($idKategori === false || $idKategori <= 0) {
            throw new Exception('Kategori tidak valid', 400);
        }
        if ($tahunTerbit === false || $tahunTerbit < 1901 || $tahunTerbit > 2155) {
            throw new Exception('Tahun terbit harus antara 1901 sampai 2155', 400);
        }
        if ($stok === false || $stok < 0) {
            throw new Exception('Stok harus berupa bilangan bulat 0 atau lebih', 400);
        }

        if (isset($input['stok_tersedia']) && $input['stok_tersedia'] !== '' && $input['stok_tersedia'] !== null) {
            $stokTersedia = filter_var($input['stok_tersedia'], FILTER_VALIDATE_INT);
            if ($stokTersedia === false || $stokTersedia < 0 || $stokTersedia > $stok) {
                throw new Exception('Stok tersedia harus antara 0 sampai jumlah stok', 400);
            }
        } elseif ($existing !== null) {
            $delta = $stok - (int)$existing['stok'];
            $stokTersedia = max(0, min($stok, (int)$existing['stok_tersedia'] + $delta));
        } else {
            $stokTersedia = $stok;
        }

        $isbn = isset($input['isbn']) ? trim((string)$input['isbn']) : null;
        $lokasiRak = isset($input['lokasi_rak']) ? trim((string)$input['lokasi_rak']) : null;
        $deskripsi = isset($input['deskripsi']) ? trim((string)$input['deskripsi']) : null;

        $this->buku->kode_buku = trim((string)$input['kode_buku']);
        $this->buku->isbn = ($isbn === '') ? null : $isbn;
        $this->buku->judul = trim((string)$input['judul']);
        $this->buku->penulis = trim((string)$input['penulis']);
        $this->buku->id_penerbit = $idPenerbit;
        $this->buku->id_kategori = $idKategori;
        $this->buku->tahun_terbit = $tahunTerbit;
        $this->buku->stok = $stok;
        $this->buku->stok_tersedia = $stokTersedia;
        $this->buku->lokasi_rak = ($lokasiRak === '') ? null : $lokasiRak;
        $this->buku->deskripsi = ($deskripsi === '') ? null : $deskripsi;
    }

    private function validateRequired(array $input, array $requiredFields): void {
        $missing = [];
        foreach ($requiredFields as $field) {
            if (!isset($input[$field]) || trim((string)$input[$field]) === '') {
                $missing[] = $field;
            }
        }
        if (!empty($missing)) {
            throw new Exception('Field wajib diisi: ' . implode(', ', $missing), 400);
        }
    }

    private function notifyRealTime(string $event, array $data): void {
        $payload = json_encode(['event' => $event, 'data' => $data]);
        $options = [
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n" .
                    "Content-Length: " . strlen($payload) . "\r\n",
                'content' => $payload,
                'timeout' => 0.5,
                'ignore_errors' => true,
            ]
        ];
        $context = stream_context_create($options);
        @file_get_contents('http://localhost:3000/notify', false, $context);
    }
}
