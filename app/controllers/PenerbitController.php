<?php
class PenerbitController extends Controller {
    private $db;

    public function __construct() {
        $this->db = (new Database())->getConnection();
    }

    public function index() {
        try {
            $stmt = $this->db->query("SELECT id_penerbit, nama_penerbit FROM penerbit ORDER BY nama_penerbit ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $this->success($rows, 'Data penerbit berhasil diambil');
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }
}
