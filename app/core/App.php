
<?php

class App {

    private $controller = null;
    private $method = 'index';
    private $params = [];

    // Daftar routing aplikasi PINJAMBU
    private $routes = [
        'auth' => 'AuthController',
        'dashboard' => 'DashboardController',
        'mahasiswa' => 'MahasiswaController',
        'buku' => 'BukuController',
        'anggota' => 'AnggotaController',
        'kategori' => 'KategoriController',
        'penerbit' => 'PenerbitController',
        'peminjaman' => 'PeminjamanController',
        'pengembalian' => 'PengembalianController',
        'riwayattransaksi' => 'RiwayatTransaksiController',
        'riwayat-transaksi' => 'RiwayatTransaksiController',
        'riwayat' => 'RiwayatTransaksiController'
    ];

    public function __construct() {

        $httpMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // Menangani preflight request
        if ($httpMethod === 'OPTIONS') {
            http_response_code(200);
            exit();
        }

        $url = $this->parseUrl();

        // Halaman utama API
        if (empty($url)) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'PINJAMBU REST API PHP',
                'application' => 'Sistem Peminjaman dan Pengembalian Buku',
                'endpoints' => [
                    'GET /anggota',
                    'GET /anggota/{id}',
                    'POST /anggota',
                    'PUT /anggota/{id}',
                    'DELETE /anggota/{id}',

                    'GET /buku',
                    'GET /buku/{id}',
                    'POST /buku',
                    'PUT /buku/{id}',
                    'DELETE /buku/{id}',

                    'GET /kategori',
                    'GET /penerbit',

                    'GET /peminjaman',
                    'GET /pengembalian',
                    'GET /riwayattransaksi'
                ]
            ]);

            return;
        }

        // Mengambil nama resource dari URL
        $resource = strtolower($url[0]);

        // Memeriksa apakah endpoint terdaftar
        if (!isset($this->routes[$resource])) {
            $this->notFound(
                'Endpoint tidak ditemukan: ' . $resource
            );
            return;
        }

        $controllerName = $this->routes[$resource];

        // Memeriksa ketersediaan controller
        if (!class_exists($controllerName)) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Modul belum tersedia: ' . $resource
            ], 503);
            return;
        }

        // Memeriksa format URL
        if (count($url) > 2) {
            $this->notFound('Format endpoint tidak valid');
            return;
        }

        // Mengambil ID jika tersedia
        $id = null;

        if (isset($url[1])) {
            $id = filter_var(
                $url[1],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($id === false) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'ID tidak valid'
                ], 400);
                return;
            }
        }

        // Menentukan method controller berdasarkan HTTP method
        switch ($httpMethod) {

            case 'GET':

                if ($id !== null) {
                    $this->method = 'show';
                    $this->params = [$id];
                } else {
                    $this->method = 'index';
                    $this->params = [];
                }

                break;

            case 'POST':

                if ($id !== null) {
                    $this->methodNotAllowed(
                        'POST tidak membutuhkan ID pada URL'
                    );
                    return;
                }

                $this->method = 'create';
                $this->params = [];

                break;

            case 'PUT':
            case 'PATCH':

                if ($id === null) {
                    $this->methodNotAllowed(
                        'ID diperlukan untuk UPDATE'
                    );
                    return;
                }

                $this->method = 'update';
                $this->params = [$id];

                break;

            case 'DELETE':

                if ($id === null) {
                    $this->methodNotAllowed(
                        'ID diperlukan untuk DELETE'
                    );
                    return;
                }

                $this->method = 'delete';
                $this->params = [$id];

                break;

            default:

                $this->methodNotAllowed(
                    'Method ' . $httpMethod . ' tidak didukung'
                );

                return;
        }

        // Membuat objek controller
        $this->controller = new $controllerName();

        // Menjalankan method controller
        if (is_callable([$this->controller, $this->method])) {

            call_user_func_array(
                [$this->controller, $this->method],
                $this->params
            );

        } else {

            $this->methodNotAllowed(
                'Method ' . $this->method .
                ' tidak tersedia pada controller'
            );
        }
    }

    // Mengambil URL endpoint
    private function parseUrl(): array {

        if (!isset($_GET['url']) || !is_string($_GET['url'])) {
            return [];
        }

        $url = trim($_GET['url'], '/');

        if ($url === '') {
            return [];
        }

        return explode('/', $url);
    }

    // Mengirim response JSON
    private function jsonResponse(
        array $data,
        int $statusCode = 200
    ): void {

        http_response_code($statusCode);

        header('Content-Type: application/json; charset=UTF-8');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        );

        exit();
    }

    // Response ketika endpoint tidak ditemukan
    private function notFound(
        string $message = 'Resource tidak ditemukan'
    ): void {

        $this->jsonResponse([
            'success' => false,
            'message' => $message
        ], 404);
    }

    // Response ketika HTTP method tidak diizinkan
    private function methodNotAllowed(
        string $message = 'Method tidak diizinkan'
    ): void {

        $this->jsonResponse([
            'success' => false,
            'message' => $message
        ], 405);
    }
}
