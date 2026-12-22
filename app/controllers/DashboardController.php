
<?php

class DashboardController extends Controller {

    private $dashboardService;

    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();

        $dashboard = new Dashboard($db);
        $this->dashboardService = new DashboardService($dashboard);
    }

    public function index() {
        try {

            $summary = $this->dashboardService->getSummary();

            $transactions = $this->dashboardService->getLatestTransactions();

            $data = [
                'summary' => $summary,
                'latest_transactions' => $transactions
            ];

            $this->success(
                $data,
                'Data dashboard berhasil diambil.'
            );

        } catch (Exception $e) {

            $this->error(
                'Gagal mengambil data dashboard.',
                500
            );

        }
    }
}
