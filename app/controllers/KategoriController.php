<?php
class KategoriController extends Controller {
    private $db;

    public function __construct() {
        $this->db = (new Database())->getConnection();
    }

    public function index() {
        try {
            $stmt = $this->db->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $this->success($rows, 'Data kategori berhasil diambil');
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }
}
