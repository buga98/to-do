<?php

require_once __DIR__ . '/../models/Timesheet.php';
require_once __DIR__ . '/../models/User.php';

class TimesheetController
{
    public function index()
    {
        $role       = $_SESSION['user_role'];
        $mySifraKor = (int)$_SESSION['SIFRAKOR'];

        // period
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo   = $_GET['date_to']   ?? date('Y-m-d');

        $filterUser = isset($_GET['user']) && $_GET['user'] !== ''
            ? (int)$_GET['user']
            : null;

        // manager → tim
        $teamSifra = [];
        if ($role === 'MANAGER') {
            $allowed = $_SESSION['allowed_users'] ?? [];
            if ($allowed) {
                $team = User::getByIds($allowed);
                foreach ($team as $u) {
                    $teamSifra[] = (int)$u['SIFRAKOR'];
                }
            }
        }

        // DNEVNI SAŽETAK (računa sate)
        $daily = Timesheet::getDailySummaryForPeriod(
            $role,
            $mySifraKor,
            $teamSifra,
            $filterUser,
            $dateFrom,
            $dateTo
        );

        // SIROVI BLOKOVI (ULAZ / IZLAZ – uključuje automatske)
        $rows = Timesheet::getBlocksForPeriod(
            $role,
            $mySifraKor,
            $teamSifra,
            $filterUser,
            $dateFrom,
            $dateTo
        );

        // korisnici za filter
        $allUsers = [];
        if (in_array($role, ['ADMIN','MANAGER'])) {
            $allUsers = User::all();
        }

        $title = "Evidencija rada";
        ob_start();
        require __DIR__ . '/../views/timesheet.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout_admin.php';
    }
}
