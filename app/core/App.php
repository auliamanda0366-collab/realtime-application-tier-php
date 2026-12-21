<?php

class App {

    private $controller = null;
    private $method = 'index';
    private $params = [];

    // Daftar routing aplikasi PINJAMBU
    private $routes = [

        'mahasiswa' => 'MahasiswaController',

        'buku' => 'BukuController',

        'anggota' => 'AnggotaController',

        'peminjaman' => 'PeminjamanController',

        'pengembalian' => 'PengembalianController',

        'riwayattransaksi' => 'RiwayatTransaksiController',

        'riwayat-transaksi' => 'RiwayatTransaksiController',

        'riwayat' => 'RiwayatTransaksiController'

    ];

    public function __construct() {

        $httpMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // Menangani request OPTIONS
        if ($httpMethod === 'OPTIONS') {

            http_response_code(200);

            exit();
        }

        // Mengambil URL
        $url = $this->parseUrl();

        // Halaman utama API
        if (empty($url)) {

            $this->jsonResponse([

                'success' => true,

                'message' => 'REST API PINJAMBU',

                'application' => 'Sistem Peminjaman dan Pengembalian Buku',

                'endpoints' => [

                    'GET /peminjaman',

                    'GET /peminjaman/{id}',

                    'POST /peminjaman',

                    'GET /pengembalian',

                    'GET /pengembalian/{id}',

                    'POST /pengembalian',

                    'GET /riwayattransaksi',

                    'GET /riwayattransaksi/{id}'

                ]

            ]);

            return;
        }

        // =========================================
        // MENENTUKAN CONTROLLER
        // =========================================

        $resource = strtolower($url[0]);

        if (!isset($this->routes[$resource])) {

            $this->notFound(
                'Endpoint tidak ditemukan: ' . $resource
            );

            return;
        }

        $controllerName = $this->routes[$resource];

        // Memeriksa apakah controller tersedia
        if (!class_exists($controllerName)) {

            $this->jsonResponse([

                'success' => false,

                'message' => 'Modul belum tersedia: '
                    . $resource

            ], 503);

            return;
        }

        // Memastikan struktur URL valid
        if (count($url) > 2) {

            $this->notFound(
                'Format endpoint tidak valid'
            );

            return;
        }

        $id = null;

        // Validasi ID jika tersedia
        if (isset($url[1])) {

            $id = filter_var(

                $url[1],

                FILTER_VALIDATE_INT,

                [

                    'options' => [

                        'min_range' => 1

                    ]

                ]

            );

            if ($id === false) {

                $this->jsonResponse([

                    'success' => false,

                    'message' => 'ID transaksi tidak valid'

                ], 400);

                return;
            }
        }

        // =========================================
        // MENENTUKAN HTTP METHOD
        // =========================================

        switch ($httpMethod) {

            // =====================================
            // GET
            // =====================================

            case 'GET':

                if ($id !== null) {

                    $this->method = 'show';

                    $this->params = [$id];

                } else {

                    $this->method = 'index';

                    $this->params = [];
                }

                break;

            // =====================================
            // POST
            // =====================================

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

            // =====================================
            // PUT DAN PATCH
            // =====================================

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

            // =====================================
            // DELETE
            // =====================================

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

            // =====================================
            // METHOD TIDAK DIDUKUNG
            // =====================================

            default:

                $this->methodNotAllowed(

                    'Method ' . $httpMethod
                    . ' tidak didukung'

                );

                return;
        }

        // =========================================
        // MENJALANKAN CONTROLLER
        // =========================================

        $this->controller = new $controllerName();

        if (
            is_callable([
                $this->controller,
                $this->method
            ])
        ) {

            call_user_func_array(

                [

                    $this->controller,

                    $this->method

                ],

                $this->params

            );

        } else {

            $this->methodNotAllowed(

                'Method ' . $this->method
                . ' tidak tersedia pada controller'

            );
        }
    }

    // =========================================
    // MEMBACA URL
    // =========================================

    private function parseUrl(): array {

        if (
            !isset($_GET['url'])
            || !is_string($_GET['url'])
        ) {

            return [];
        }

        $url = trim($_GET['url'], '/');

        if ($url === '') {

            return [];
        }

        return explode('/', $url);
    }

    // =========================================
    // RESPONSE JSON
    // =========================================

    private function jsonResponse(

        array $data,

        int $statusCode = 200

    ): void {

        http_response_code($statusCode);

        header(
            'Content-Type: application/json; charset=UTF-8'
        );

        echo json_encode(

            $data,

            JSON_UNESCAPED_UNICODE
            | JSON_PRETTY_PRINT

        );

        exit();
    }

    // =========================================
    // ERROR 404
    // =========================================

    private function notFound(

        string $message = 'Resource tidak ditemukan'

    ): void {

        $this->jsonResponse([

            'success' => false,

            'message' => $message

        ], 404);
    }

    // =========================================
    // ERROR 405
    // =========================================

    private function methodNotAllowed(

        string $message = 'Method tidak diizinkan'

    ): void {

        $this->jsonResponse([

            'success' => false,

            'message' => $message

        ], 405);
    }
}