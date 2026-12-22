
<?php

class DashboardService {

    private $dashboard;

    public function __construct(Dashboard $dashboard) {
        $this->dashboard = $dashboard;
    }

    // Mengambil ringkasan statistik
    public function getSummary(): array {
        return $this->dashboard->getSummary();
    }

    // Mengambil transaksi terbaru
    public function getLatestTransactions(): array {
        return $this->dashboard->getLatestTransactions();
    }

}
