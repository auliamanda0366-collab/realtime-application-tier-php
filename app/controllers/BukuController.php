<?php
class BukuController extends Controller {
    private $service;

    public function __construct() {
        $db = (new Database())->getConnection();
        $model = new Buku($db);
        $this->service = new BukuService($model);
    }

    public function index() {
        try {
            $q = $_GET['q'] ?? '';
            $idKategori = isset($_GET['id_kategori']) && $_GET['id_kategori'] !== ''
                ? (int)$_GET['id_kategori']
                : null;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

            $result = $this->service->getAll($q, $idKategori, $limit);
            $this->success($result['rows'], 'Data buku berhasil diambil', 200, ['total' => $result['total']]);
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }

    public function show($id) {
        try {
            $result = $this->service->getById((int)$id);
            if ($result) {
                $this->success($result, 'Data buku ditemukan');
            } else {
                $this->error('Data buku tidak ditemukan', 404);
            }
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }

    public function create() {
        $input = $this->getJsonInput();
        if (!$input) {
            $this->error('Data JSON tidak valid', 400);
        }
        try {
            $created = $this->service->create($input);
            $this->success($created, 'Buku berhasil ditambahkan', 201);
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }

    public function update($id) {
        if (!$id || !is_numeric($id)) {
            $this->error('ID tidak valid', 400);
        }
        $input = $this->getJsonInput();
        if (!$input) {
            $this->error('Data JSON tidak valid', 400);
        }
        try {
            $updated = $this->service->update((int)$id, $input);
            $this->success($updated, 'Data buku berhasil diperbarui');
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }

    public function delete($id) {
        if (!$id || !is_numeric($id)) {
            $this->error('ID tidak valid', 400);
        }
        try {
            $this->service->delete((int)$id);
            $this->success(null, 'Buku berhasil dihapus');
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }
}
