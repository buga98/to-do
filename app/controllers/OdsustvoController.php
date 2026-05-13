<?php

require_once __DIR__ . '/../models/Odsustvo.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Notification.php';

class OdsustvoController
{
public function index()
{
    $role     = $_SESSION['user_role'];
    $sifraKor = $_SESSION['SIFRAKOR'];

    // FILTERI
    $statusFilter = $_GET['status'] ?? '';
    $filterSifra  = $_GET['filter'] ?? '';

    // NOVO — filter datuma
    $fromDate = $_GET['from_date'] ?? '';
    $toDate   = $_GET['to_date'] ?? '';
    $tipFilter = $_GET['tip_filter'] ?? '';

    $filterUsers = [];
    $ods = [];

    if ($role === 'RADNIK') {

        // radnik vidi samo svoj godišnji
        $ods = Odsustvo::getByUser($sifraKor);
    }

    elseif ($role === 'MANAGER') {

        $allowedIds = $_SESSION['allowed_users'] ?? [];
        $filterUsers = User::getByIds($allowedIds);

        $all = Odsustvo::getAll();

        // filtriraj po podređenima
        $all = array_filter($all, function($o) use ($allowedIds) {
            $u = User::findBySifra((int)$o['sifrakor']);
            return $u && in_array($u['IDP'], $allowedIds);
        });

        // filtriraj po radniku
        if ($filterSifra !== '') {
            $ods = array_filter($all, fn($o) => $o['sifrakor'] == $filterSifra);
        } else {
            $ods = $all;
        }
    }

    else { // ADMIN

        $all = Odsustvo::getAll();

        if ($filterSifra !== '') {
            $ods = array_filter($all, fn($o) => $o['sifrakor'] == $filterSifra);
        } else {
            $ods = $all;
        }

        $svi = User::all();
        $filterUsers = array_filter($svi, fn($u) => $u['ovlasti'] === 'RADNIK');
    }

    // STATUS FILTER
    if ($statusFilter !== '') {
        $ods = array_filter($ods, function($o) use ($statusFilter) {
            return $o['status'] === $statusFilter;
        });
    }
    // =============================
// FILTER PO TIPU ODSUSTVA
// =============================
if ($tipFilter !== '') {
    $ods = array_filter($ods, function($o) use ($tipFilter) {
        return $o['tip'] === $tipFilter;
    });
}


    // =============================
    // NOVO: DATUM OD – DO FILTER
    // =============================
    if ($fromDate !== '' || $toDate !== '') {
        $ods = array_filter($ods, function($o) use ($fromDate, $toDate) {

            $od = $o['datum_od'];
            $do = $o['datum_do'];

            // svi dani su prije intervala
            if ($fromDate !== '' &&
                $od < $fromDate &&
                $do < $fromDate) {
                return false;
            }

            // svi dani su nakon intervala
            if ($toDate !== '' &&
                $od > $toDate &&
                $do > $toDate) {
                return false;
            }

            return true;
        });
    }


    // --- VIEW ---
    $title = "Odsustva";
    ob_start();
    require __DIR__ . '/../views/odsustvo_index.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/layout_admin.php';
}




    public function addForm()
    {
        $title = "Zatraži godišnji";

        ob_start();
        require __DIR__ . '/../views/odsustvo_add.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout_admin.php';
    }


public function store()
{
    $role     = $_SESSION['user_role'];
    $sifraKor = $_SESSION['SIFRAKOR'];

    $tip = $_POST['tip'];

    // AUTOMATSKA PRAVILA
    switch ($tip) {
        case 'bolovanje':
        case 'sluzbeni_put':
            $status = 'odobreno';
            break;

        case 'godisnji':
        default:
            $status = 'ceka';
            break;
    }

    $data = [
        'sifrakor' => $sifraKor,
        'datum_od' => $_POST['datum_od'],
        'datum_do' => $_POST['datum_do'],
        'razlog'   => $_POST['razlog'],
        'tip'      => $tip,
        'status'   => $status
    ];

    Odsustvo::create($data);

    // === NOTIFIKACIJE ===
    // šalju se samo za GODIŠNJI
    if ($tip === 'godisnji') {

        if ($role === 'RADNIK') {
            $managers = User::getManagersOfUser($sifraKor);
            foreach ($managers as $m) {
                Notification::create(
                    0,
                    $m['SIFRAKOR'],
                    "Novi zahtjev za godišnji odmor."
                );
            }
        }

        if ($role === 'MANAGER') {
            $admins = User::getAdmins();
            foreach ($admins as $a) {
                Notification::create(
                    0,
                    $a['SIFRAKOR'],
                    "Manager " . $_SESSION['user_name'] . " je zatražio godišnji."
                );
            }
        }
    }

    header("Location: index.php?action=godišnji");
    exit;
}



    public function approve()
    {
        $id    = (int)($_GET['id'] ?? 0);
        $sifra = (int)($_GET['sifra'] ?? 0);
        $kom   = $_POST['razlog'] ?? "";

        // manager NE smije odobriti sam sebi
        if ($_SESSION['user_role'] === 'MANAGER' &&
            $_SESSION['SIFRAKOR'] == $sifra) {
            die("⛔ Manager ne može odobriti sam sebi.");
        }

        Odsustvo::approve($id, $kom);

        // obavijest radniku
        Notification::create(
            0,
            $sifra,
            "Vaš zahtjev za godišnji je odobren."
        );

        header("Location: index.php?action=godišnji");
        exit;
    }


    public function reject()
    {
        $id    = (int)($_GET['id'] ?? 0);
        $sifra = (int)($_GET['sifra'] ?? 0);
        $kom   = $_POST['razlog'] ?? "";

        // manager NE smije odbiti sam sebi
        if ($_SESSION['user_role'] === 'MANAGER' &&
            $_SESSION['SIFRAKOR'] == $sifra) {
            die("⛔ Manager ne može odbiti sam sebi.");
        }

        if (trim($kom) === '') {
            die("⛔ Morate navesti razlog odbijanja.");
        }

        Odsustvo::reject($id, $kom);

        Notification::create(
            0,
            $sifra,
            "Vaš zahtjev za godišnji je odbijen. Razlog: " . $kom
        );

        header("Location: index.php?action=godišnji");
        exit;
    }

 public function exportExcel()
{
    $statusFilter = $_GET['status'] ?? '';
    $ods = Odsustvo::getAll();

    // APPLY STATUS FILTER
    if ($statusFilter !== '') {
        $ods = array_filter($ods, fn($o) => $o['status'] === $statusFilter);
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="godišnji_export.csv"');

    $output = fopen('php://output', 'w');

    // UTF-8 BOM (vanilla Excel fix)
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // HEADER
    fputcsv($output, [
        'Ime', 'Prezime', 'Šifra', 'Datum od', 'Datum do',
        'Status', 'Razlog radnika', 'Komentar managera'
    ]);

    foreach ($ods as $o) {
        $u = User::findBySifra($o['sifrakor']);

        fputcsv($output, [
            $u['IME'] ?? '',
            $u['PREZIME'] ?? '',
            $o['sifrakor'],
            $o['datum_od'],
            $o['datum_do'],
            $o['status'],
            $o['razlog'],
            $o['komentar_managera']
        ]);
    }

    fclose($output);
    exit;
}
   public function exportPdf()
{
    $statusFilter = $_GET['status'] ?? '';
    $ods = Odsustvo::getAll();

    // APPLY STATUS FILTER
    if ($statusFilter !== '') {
        $ods = array_filter($ods, fn($o) => $o['status'] === $statusFilter);
    }

    // GENERATE HTML FOR PDF
    $html = "
    <h2>Godišnji – PDF export</h2>
    <table border='1' cellpadding='6' cellspacing='0' width='100%'>
        <tr>
            <th>Ime</th>
            <th>Prezime</th>
            <th>Šifra</th>
            <th>Od</th>
            <th>Do</th>
            <th>Status</th>
            <th>Razlog</th>
            <th>Komentar</th>
        </tr>
    ";

    foreach ($ods as $o) {
        $u = User::findBySifra($o['sifrakor']);

        $html .= "<tr>
            <td>".($u['IME'] ?? '')."</td>
            <td>".($u['PREZIME'] ?? '')."</td>
            <td>{$o['sifrakor']}</td>
            <td>{$o['datum_od']}</td>
            <td>{$o['datum_do']}</td>
            <td>{$o['status']}</td>
            <td>{$o['razlog']}</td>
            <td>{$o['komentar_managera']}</td>
        </tr>";
    }

    $html .= "</table>";

    // SEND TO BROWSER
    header("Content-Type: application/pdf");
    header("Content-Disposition: attachment; filename=godisnji_export.pdf");

    echo "<html><body>{$html}</body></html>";
    exit;
}

}
