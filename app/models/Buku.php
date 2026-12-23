<?php
class Buku extends Model {

    public $id_buku;
    public $kode_buku;
    public $isbn;
    public $judul;
    public $penulis;
    public $id_penerbit;
    public $id_kategori;
    public $tahun_terbit;
    public $stok;
    public $stok_tersedia;
    public $lokasi_rak;
    public $deskripsi;

    public function __construct($db) {
        parent::__construct($db);
        $this->table = "buku";
    }

    public function getAll(string $q = '', ?int $idKategori = null, int $limit = 100): array {
        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = "(b.judul LIKE :q1 OR b.kode_buku LIKE :q2 OR b.isbn LIKE :q3 OR b.penulis LIKE :q4)";
            $like = "%{$q}%";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        if ($idKategori !== null && $idKategori > 0) {
            $where[] = "b.id_kategori = :id_kategori";
            $params[':id_kategori'] = $idKategori;
        }

        $whereSql = !empty($where) ? " WHERE " . implode(" AND ", $where) : "";

        $countSql = "SELECT COUNT(*) AS total FROM {$this->table} b{$whereSql}";
        $countStmt = $this->executeQuery($countSql, $params);
        $total = (int)$countStmt->fetchColumn();

        $limit = max(1, min($limit, 500));
        $params[':limit'] = $limit;

        $sql = "SELECT b.id_buku, b.kode_buku, b.isbn, b.judul, b.penulis,
                       b.id_penerbit, p.nama_penerbit,
                       b.id_kategori, k.nama_kategori,
                       b.tahun_terbit, b.stok, b.stok_tersedia,
                       b.lokasi_rak, b.deskripsi, b.created_at
                FROM {$this->table} b
                LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
                LEFT JOIN penerbit p ON b.id_penerbit = p.id_penerbit
                {$whereSql}
                ORDER BY b.id_buku DESC
                LIMIT :limit";

        $rows = $this->executeQuery($sql, $params)->fetchAll(PDO::FETCH_ASSOC);

        return ['rows' => $rows, 'total' => $total];
    }

    public function getById(int $id) {
        $sql = "SELECT b.id_buku, b.kode_buku, b.isbn, b.judul, b.penulis,
                       b.id_penerbit, p.nama_penerbit,
                       b.id_kategori, k.nama_kategori,
                       b.tahun_terbit, b.stok, b.stok_tersedia,
                       b.lokasi_rak, b.deskripsi, b.created_at
                FROM {$this->table} b
                LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
                LEFT JOIN penerbit p ON b.id_penerbit = p.id_penerbit
                WHERE b.id_buku = :id
                LIMIT 1";
        $stmt = $this->executeQuery($sql, [':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create(): bool {
        $sql = "INSERT INTO {$this->table}
                (kode_buku, isbn, judul, penulis, id_penerbit, id_kategori,
                 tahun_terbit, stok, stok_tersedia, lokasi_rak, deskripsi)
                VALUES (:kode_buku, :isbn, :judul, :penulis, :id_penerbit, :id_kategori,
                        :tahun_terbit, :stok, :stok_tersedia, :lokasi_rak, :deskripsi)";

        $params = [
            ':kode_buku' => $this->kode_buku,
            ':isbn' => $this->isbn,
            ':judul' => $this->judul,
            ':penulis' => $this->penulis,
            ':id_penerbit' => (int)$this->id_penerbit,
            ':id_kategori' => (int)$this->id_kategori,
            ':tahun_terbit' => (int)$this->tahun_terbit,
            ':stok' => (int)$this->stok,
            ':stok_tersedia' => (int)$this->stok_tersedia,
            ':lokasi_rak' => $this->lokasi_rak,
            ':deskripsi' => $this->deskripsi
        ];

        $stmt = $this->executeQuery($sql, $params);
        if ($stmt) {
            $this->id_buku = (int)$this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function update(): bool {
        $sql = "UPDATE {$this->table}
                SET kode_buku = :kode_buku,
                    isbn = :isbn,
                    judul = :judul,
                    penulis = :penulis,
                    id_penerbit = :id_penerbit,
                    id_kategori = :id_kategori,
                    tahun_terbit = :tahun_terbit,
                    stok = :stok,
                    stok_tersedia = :stok_tersedia,
                    lokasi_rak = :lokasi_rak,
                    deskripsi = :deskripsi
                WHERE id_buku = :id";

        $params = [
            ':id' => (int)$this->id_buku,
            ':kode_buku' => $this->kode_buku,
            ':isbn' => $this->isbn,
            ':judul' => $this->judul,
            ':penulis' => $this->penulis,
            ':id_penerbit' => (int)$this->id_penerbit,
            ':id_kategori' => (int)$this->id_kategori,
            ':tahun_terbit' => (int)$this->tahun_terbit,
            ':stok' => (int)$this->stok,
            ':stok_tersedia' => (int)$this->stok_tersedia,
            ':lokasi_rak' => $this->lokasi_rak,
            ':deskripsi' => $this->deskripsi
        ];

        $this->executeQuery($sql, $params);
        return true;
    }

    public function delete(): bool {
        $sql = "DELETE FROM {$this->table} WHERE id_buku = :id";
        $stmt = $this->executeQuery($sql, [':id' => (int)$this->id_buku]);
        return $stmt->rowCount() > 0;
    }
}
