<?php
class Controller {
    protected function jsonResponse(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }

    protected function getJsonInput(): ?array {
        $raw = file_get_contents('php://input');
        if (!$raw) return null;
        $input = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid JSON payload'], 400);
        }
        return $input;
    }

    protected function success($data = null, string $message = 'Success', int $code = 200, array $extra = []): void {
        $response = ['success' => true, 'message' => $message];
        if ($data !== null) {
            $response['data'] = $data;
        }
        foreach ($extra as $k => $v) {
            $response[$k] = $v;
        }
        $this->jsonResponse($response, $code);
    }

    protected function error(string $message = 'Error', int $code = 400): void {
        $this->jsonResponse(['success' => false, 'message' => $message], $code);
    }

    protected function handleException(Throwable $e): void {
        if ($e instanceof PDOException) {
            $sqlState = $e->getCode();
            $msg = $e->getMessage();
            if ($sqlState === '23000') {
                if (stripos($msg, 'Duplicate entry') !== false) {
                    $this->error('Data duplikat sudah terdaftar: ' . $msg, 409);
                }
                if (stripos($msg, 'foreign key constraint fails') !== false) {
                    $this->error('Data tidak dapat dihapus/diubah karena masih berelasi dengan transaksi atau tabel lain.', 409);
                }
            }
            $this->error('Kesalahan database: ' . $msg, 500);
        }

        $code = $e->getCode();
        if (!is_int($code) || $code < 400 || $code > 599) {
            $code = 400;
        }
        $this->error($e->getMessage(), $code);
    }
}
