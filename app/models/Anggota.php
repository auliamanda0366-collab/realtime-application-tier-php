<?php
class Anggota extends Model {

    public $id_anggota;
    public $nim;
    public $nama;
    public $email;
    public $program_studi;
    public $no_telepon;
    public $status;

    public function __construct($db) {
        parent::__construct($db);
        $this->table = "anggota";
    }

    public function getAll(string $q = '', string $prodi = '', int $limit = 100): array {
        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = "(nim LIKE :q1 OR nama LIKE :q2 OR email LIKE :q3)";
            $like = "%{$q}%";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        if ($prodi !== '' && strcasecmp($prodi, 'Semua prodi') !== 0) {
            $where[] = "program_studi = :prodi";
            $params[':prodi'] = $prodi;
        }

        $whereSql = !empty($where) ? " WHERE " . implode(" AND ", $where) : "";

        $countSql = "SELECT COUNT(*) AS total FROM {$this->table}{$whereSql}";
        $countStmt = $this->executeQuery($countSql, $params);
        $total = (int)$countStmt->fetchColumn();

        $limit = max(1, min($limit, 500));
        $params[':limit'] = $limit;

        $sql = "SELECT id_anggota, nim, nama, email, program_studi, no_telepon, status, created_at
                FROM {$this->table}{$whereSql}
                ORDER BY id_anggota DESC
                LIMIT :limit";
        $rows = $this->executeQuery($sql, $params)->fetchAll(PDO::FETCH_ASSOC);

        return ['rows' => $rows, 'total' => $total];
    }

    public function getById(int $id) {
        $sql = "SELECT id_anggota, nim, nama, email, program_studi, no_telepon, status, created_at
                FROM {$this->table}
                WHERE id_anggota = :id
                LIMIT 1";
        $stmt = $this->executeQuery($sql, [':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create(): bool {
        $sql = "INSERT INTO {$this->table}
                (nim, nama, email, program_studi, no_telepon, status)
                VALUES (:nim, :nama, :email, :program_studi, :no_telepon, :status)";

        $params = [
            ':nim' => $this->nim,
            ':nama' => $this->nama,
            ':email' => $this->email,
            ':program_studi' => $this->program_studi,
            ':no_telepon' => $this->no_telepon,
            ':status' => $this->status
        ];

        $stmt = $this->executeQuery($sql, $params);
        if ($stmt) {
            $this->id_anggota = (int)$this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function update(): bool {
        $existing = $this->getById((int)$this->id_anggota);
        if (!$existing) {
            return false;
        }

        $sql = "UPDATE {$this->table}
                SET nim = :nim,
                    nama = :nama,
                    email = :email,
                    program_studi = :program_studi,
                    no_telepon = :no_telepon,
                    status = :status
                WHERE id_anggota = :id";

        $params = [
            ':id' => (int)$this->id_anggota,
            ':nim' => $this->nim,
            ':nama' => $this->nama,
            ':email' => $this->email,
            ':program_studi' => $this->program_studi,
            ':no_telepon' => $this->no_telepon,
            ':status' => $this->status
        ];

        $this->executeQuery($sql, $params);
        return true;
    }

    public function delete(): bool {
        $sql = "DELETE FROM {$this->table} WHERE id_anggota = :id";
        $stmt = $this->executeQuery($sql, [':id' => (int)$this->id_anggota]);
        return $stmt->rowCount() > 0;
    }
}
