<?php

// =========================================
// KONFIGURASI ERROR
// =========================================

error_reporting(E_ALL);

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);

date_default_timezone_set('Asia/Jakarta');

// =========================================
// HEADER REST API
// =========================================

header("Content-Type: application/json; charset=UTF-8");

header("Access-Control-Allow-Origin: *");

header(
    "Access-Control-Allow-Methods: "
    . "GET, POST, PUT, PATCH, DELETE, OPTIONS"
);

header(
    "Access-Control-Allow-Headers: "
    . "Content-Type, Authorization"
);

// =========================================
// MENANGANI REQUEST OPTIONS
// =========================================

if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET')
    === 'OPTIONS'
) {

    http_response_code(200);

    exit();
}

// =========================================
// LOKASI FOLDER APPLICATION-TIER
// =========================================

$appPath = dirname(__DIR__) . '/app';

try {

    // =====================================
    // LOAD CONFIG
    // =====================================

    require_once $appPath . '/config/Config.php';

    require_once $appPath . '/config/Database.php';

    // =====================================
    // LOAD CORE
    // =====================================

    require_once $appPath . '/core/Model.php';

    require_once $appPath . '/core/Controller.php';

    // =====================================
    // AUTOLOAD MODEL, SERVICE, CONTROLLER
    // =====================================

    spl_autoload_register(
        function ($className) use ($appPath) {

            $folders = [
                '/models/',
                '/services/',
                '/controllers/'
            ];

            foreach ($folders as $folder) {

                $file = $appPath
                    . $folder
                    . $className
                    . '.php';

                if (is_file($file)) {

                    require_once $file;

                    return;
                }
            }
        }
    );

    // =====================================
    // LOAD SERVICE TRANSAKSI
    // =====================================

    require_once $appPath
        . '/services/PeminjamanService.php';

    require_once $appPath
        . '/services/PengembalianService.php';

    require_once $appPath
        . '/services/RiwayatTransaksiService.php';

    // =====================================
    // LOAD CONTROLLER TRANSAKSI
    // =====================================

    require_once $appPath
        . '/controllers/PeminjamanController.php';

    require_once $appPath
        . '/controllers/PengembalianController.php';

    require_once $appPath
        . '/controllers/RiwayatTransaksiController.php';

    // =====================================
    // LOAD ROUTING
    // =====================================

    require_once $appPath . '/core/App.php';

    // =====================================
    // MENJALANKAN APLIKASI REST API
    // =====================================

    $app = new App();

} catch (Throwable $e) {

    // Mencatat kesalahan pada server
    error_log(
        $e->getMessage()
        . ' | File: '
        . $e->getFile()
        . ' | Line: '
        . $e->getLine()
    );

    // Mengirim response JSON
    http_response_code(500);

    echo json_encode(

        [

            'success' => false,

            'message' =>
                'Terjadi kesalahan pada server PINJAMBU'

        ],

        JSON_UNESCAPED_UNICODE
        | JSON_PRETTY_PRINT

    );
}