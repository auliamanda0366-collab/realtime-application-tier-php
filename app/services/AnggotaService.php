<?php

class AnggotaService {
    private $anggota;

    public function __construct(Anggota $anggota) {
        $this->anggota = $anggota;
    }

    public function getAll(string $q = '', string $prodi = '', int $limit = 100): array {
        return $this->anggota->getAll(trim($q), trim($prodi), $limit);
    }

    public function getById(int $id) {
        return $this->anggota->getById($id);
    }

    public function create(array $input): array {
        $this->validateRequired($input, ['nim', 'nama', 'email', 'program_studi']);
        $this->assignFields($input);

        if ($this->anggota->create()) {
            $created = $this->anggota->getById($this->anggota->id_anggota);
            $this->notifyRealTime('anggota_updated', ['action' => 'create', 'id' => $this->anggota->id_anggota]);
            return $created;
        }
        throw new Exception('Gagal menambahkan anggota', 500);
    }

    public function update(int $id, array $input): array {
        $this->validateRequired($input, ['nim', 'nama', 'email', 'program_studi']);
        $this->anggota->id_anggota = $id;
        $this->assignFields($input);

        if (!$this->anggota->update()) {
            throw new Exception('Data anggota tidak ditemukan', 404);
        }

        $updated = $this->anggota->getById($id);
        $this->notifyRealTime('anggota_updated', ['action' => 'update', 'id' => $id]);
        return $updated;
    }

    public function delete(int $id): void {
        $this->anggota->id_anggota = $id;
        if (!$this->anggota->delete()) {
            throw new Exception('Data anggota tidak ditemukan', 404);
        }
        $this->notifyRealTime('anggota_updated', ['action' => 'delete', 'id' => $id]);
    }

    private function assignFields(array $input): void {
        $email = trim((string)$input['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid', 400);
        }

        $status = isset($input['status']) ? trim((string)$input['status']) : 'Aktif';
        if (!in_array($status, ['Aktif', 'Nonaktif'], true)) {
            throw new Exception('Status harus Aktif atau Nonaktif', 400);
        }

        $noTelepon = isset($input['no_telepon']) ? trim((string)$input['no_telepon']) : null;

        $this->anggota->nim = trim((string)$input['nim']);
        $this->anggota->nama = trim((string)$input['nama']);
        $this->anggota->email = $email;
        $this->anggota->program_studi = trim((string)$input['program_studi']);
        $this->anggota->no_telepon = ($noTelepon === '') ? null : $noTelepon;
        $this->anggota->status = $status;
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
