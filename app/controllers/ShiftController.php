<?php

require_once __DIR__ . '/../models/Shift.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/ShiftType.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class ShiftController
{
    // KALENDAR
    public function index()
    {
        $role       = $_SESSION['user_role'];
        $mySifraKor = (int)($_SESSION['SIFRAKOR'] ?? 0);

       $isMobile = preg_match('/Mobile|Android|iPhone|iPad/i', $_SERVER['HTTP_USER_AGENT']);

if (isset($_GET['view'])) {
    $view = $_GET['view'];
} else {
    $view = $isMobile ? 'week' : 'month';
}
;          // day / week / month
        $dateStr = $_GET['date'] ?? date('Y-m-d');
        $filterSifraKor = isset($_GET['sifrakor']) && $_GET['sifrakor'] !== ''
            ? (int)$_GET['sifrakor']
            : null;

        $base = new DateTime($dateStr);

        if ($view === 'day') {
            $start = clone $base;
            $end   = clone $base;
        } elseif ($view === 'month') {
            $start = (clone $base)->modify('first day of this month');
            $end   = (clone $base)->modify('last day of this month');
        } else {
            // week: pon - ned
            $start = (clone $base)->modify('monday this week');
            $end   = (clone $base)->modify('sunday this week');
        }

        $fromDate = $start->format('Y-m-d');
        $toDate   = $end->format('Y-m-d');

        // team za managera (SIFRAKOR)
        $teamSifraKor = [];
        if ($role === 'MANAGER') {
            $allowedIdp = $_SESSION['allowed_users'] ?? [];
            if (!empty($allowedIdp)) {
                $radnici = User::getByIds($allowedIdp);
                foreach ($radnici as $r) {
                    if (!empty($r['SIFRAKOR'])) {
                        $teamSifraKor[] = (int)$r['SIFRAKOR'];
                    }
                }
            }
        }

        $shifts = Shift::getForPeriod(
            $role,
            $mySifraKor,
            $teamSifraKor,
            $fromDate,
            $toDate,
            $filterSifraKor
        );

        $allUsers = [];
        if (in_array($role, ['ADMIN','MANAGER'])) {
            $allUsers = User::all();
        }

        $days = [];
        $cursor = clone $start;
        while ($cursor <= $end) {
            $days[] = $cursor->format('Y-m-d');
            $cursor->modify('+1 day');
        }

        $title = "Smjene";
        ob_start();
        require __DIR__ . '/../views/shifts.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout_admin.php';
    }

    // FORMA ZA DODAVANJE (jedan dan / raspon)
    public function showAdd()
    {
        $role = $_SESSION['user_role'] ?? null;

        if (!in_array($role, ['ADMIN','MANAGER'])) {
            exit("<h3 style='color:red; padding:20px;'>⛔ Nemaš ovlasti za dodavanje smjena.</h3>");
        }

        // Korisnici
        if ($role === 'ADMIN') {
            $users = User::all();
        } else { // MANAGER – samo tim + on sam
            $allowedIdp = $_SESSION['allowed_users'] ?? [];
            $users = [];
            if (!empty($allowedIdp)) {
                $users = User::getByIds($allowedIdp);
            }
            $me = User::find((int)$_SESSION['user_id']);
            if ($me) {
                $users[] = $me;
            }
        }

        // Tipovi smjena
        $types = ShiftType::all();

        $title = "Dodaj smjene";
        ob_start();
        require __DIR__ . '/../views/shift_add.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout_admin.php';
    }

    // SPREMANJE SMJENA (single ili raspon)
    public function add()
    {
        $role = $_SESSION['user_role'];
        if (!in_array($role, ['ADMIN','MANAGER'])) {
            exit("⛔ Nemaš ovlasti.");
        }

        $mode = $_POST['mode'] ?? 'single';

        $shiftTypeId = (int)($_POST['shift_type_id'] ?? 0);
        $shiftType   = ShiftType::find($shiftTypeId);

        if (!$shiftType) {
            exit("Nepostojeći tip smjene.");
        }

        $baseData = [
            'sifrakor'   => (int)$_POST['sifrakor'],
            'start_time' => $shiftType['vrijeme_od'],
            'end_time'   => $shiftType['vrijeme_do'],
            'tip'        => $shiftType['oznaka'],
            'status'     => $_POST['status'] ?? 'PLAN',
            'napomena'   => trim($_POST['napomena'] ?? ''),
        ];

        if ($mode === 'single') {
            $baseData['datum'] = $_POST['datum'];
            Shift::create($baseData);

        } elseif ($mode === 'range') {
            $from = $_POST['date_from'];
            $to   = $_POST['date_to'];
            Shift::createRange($baseData, $from, $to);
        }

        header("Location: index.php?action=shifts");
        exit;
    }

    public function showEdit()
    {
        $id = (int)($_GET['id'] ?? 0);
        $shift = Shift::find($id);
        if (!$shift) {
            exit("Smjena ne postoji.");
        }

        $role = $_SESSION['user_role'];
        if (!in_array($role, ['ADMIN','MANAGER'])) {
            exit("⛔ Nemaš ovlasti.");
        }

        $users = User::all();
        $types = ShiftType::all();

        $title = "Uredi smjenu";
        ob_start();
        require __DIR__ . '/../views/shift_edit.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout_admin.php';
    }

    public function update()
    {
        $role = $_SESSION['user_role'];
        if (!in_array($role, ['ADMIN','MANAGER'])) {
            exit("⛔ Nemaš ovlasti.");
        }

        $id = (int)$_POST['idp'];

        $shiftTypeId = (int)($_POST['shift_type_id'] ?? 0);
        $shiftType   = ShiftType::find($shiftTypeId);
        if (!$shiftType) {
            exit("Nepostojeći tip smjene.");
        }

        $data = [
            'sifrakor'   => (int)$_POST['sifrakor'],
            'datum'      => $_POST['datum'],
            'start_time' => $shiftType['vrijeme_od'],
            'end_time'   => $shiftType['vrijeme_do'],
            'tip'        => $shiftType['oznaka'],
            'status'     => $_POST['status'],
            'napomena'   => trim($_POST['napomena'] ?? ''),
        ];

        Shift::update($id, $data);

        header("Location: index.php?action=shifts");
        exit;
    }

    public function delete()
    {
        $role = $_SESSION['user_role'];
        if (!in_array($role, ['ADMIN','MANAGER'])) {
            exit("⛔ Nemaš ovlasti.");
        }

        $id = (int)($_GET['id'] ?? 0);
        Shift::delete($id);
        header("Location: index.php?action=shifts");
        exit;
    }
    // ShiftController.php
public function dayJson()
{
    $date = $_GET['date'] ?? null;
    if (!$date) {
        echo json_encode([]);
        exit;
    }

    $rows = Shift::getByDate($date); // filtriraj i po role ako treba

    $out = [];
    foreach ($rows as $s) {
        $out[] = [
            'ime'     => trim($s['IME'].' '.$s['PREZIME']),
            'tip'     => $s['tip'],
            'vrijeme' => substr($s['start_time'],0,5).'–'.substr($s['end_time'],0,5),
        ];
    }

    header('Content-Type: application/json');
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}


    public function cloneShift()
    {
        $role = $_SESSION['user_role'];
        if (!in_array($role, ['ADMIN','MANAGER'])) {
            exit("⛔ Nemaš ovlasti.");
        }

        $id   = (int)($_GET['id'] ?? 0);
        $date = $_GET['date'] ?? null;

        if (!$id || !$date) {
            exit("Nedostaju parametri.");
        }

        Shift::cloneToDate($id, $date);
        header("Location: index.php?action=shifts&date=" . urlencode($date));
        exit;
    }

    /**
     * EXPORT U EXCEL (XLSX) – KALENDAR: Radnici × Dani
     * - ako nema from_date / to_date → tekući mjesec
     * - koristi PhpSpreadsheet
     */
    public function exportCsv()
    {
        $role       = $_SESSION['user_role'];
        $mySifraKor = (int)($_SESSION['SIFRAKOR'] ?? 0);

        // Baza za mjesec
        $baseDateStr = $_GET['date'] ?? date('Y-m-d');
        $base        = new DateTime($baseDateStr);

        // Ako su zadani from/to – koristi njih, inače cijeli mjesec
        $fromDate = $_GET['from_date'] ?? $base->format('Y-m-01');
        $toDate   = $_GET['to_date']   ?? $base->format('Y-m-t');

        // Filter po korisniku
        $filterSifraKor = isset($_GET['sifrakor']) && $_GET['sifrakor'] !== ''
            ? (int)$_GET['sifrakor']
            : null;

        // Tim managera
        $teamSifraKor = [];
        if ($role === 'MANAGER') {
            $allowedIdp = $_SESSION['allowed_users'] ?? [];
            if (!empty($allowedIdp)) {
                $radnici = User::getByIds($allowedIdp);
                foreach ($radnici as $r) {
                    if (!empty($r['SIFRAKOR'])) {
                        $teamSifraKor[] = (int)$r['SIFRAKOR'];
                    }
                }
            }
        }

        // Sve smjene u periodu
        $rows = Shift::getForPeriod(
            $role,
            $mySifraKor,
            $teamSifraKor,
            $fromDate,
            $toDate,
            $filterSifraKor
        );

        // --- Priprema datuma ---
        $dates = [];
        $cursor = new DateTime($fromDate);
        $end    = new DateTime($toDate);
        while ($cursor <= $end) {
            $dates[] = $cursor->format('Y-m-d');
            $cursor->modify('+1 day');
        }

        // --- Grupiranje: radnik × datum = oznaka smjene ---
        $workers = [];   // sifrakor => "Ime Prezime"
        $matrix  = [];   // [sifrakor][datum] = "A" / "B" / "A/B"...
        $legend  = [];   // oznaka => naziv

        foreach ($rows as $r) {
            $id   = (int)$r['sifrakor'];
            $date = $r['datum'];

            $name = trim(($r['IME'] ?? '') . ' ' . ($r['PREZIME'] ?? ''));
            if (!isset($workers[$id])) {
                $workers[$id] = $name;
            }

            if (!isset($matrix[$id])) {
                $matrix[$id] = [];
            }

            $oznaka = $r['tip_oznaka'] ?: $r['tip'];
            if (!isset($matrix[$id][$date])) {
                $matrix[$id][$date] = $oznaka;
            } else {
                if (strpos($matrix[$id][$date], $oznaka) === false) {
                    $matrix[$id][$date] .= '/' . $oznaka;
                }
            }

            if (!empty($oznaka)) {
                $legend[$oznaka] = $r['tip_naziv'] ?? '';
            }
        }

        // --- GENERIRANJE EXCEL-A (XLSX) ---
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Smjene');

        // HEADER – A1 = "Radnik", B1.. = datumi
        $sheet->setCellValue('A1', 'Radnik');

        $colIndex = 2; // B
        foreach ($dates as $d) {
            $dt = new DateTime($d);
            $colLetter = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter . '1', $dt->format('d.m.'));
            $colIndex++;
        }

        // Boje za tipove smjena
        $colors = [
            'A'    => '22c55e',
            'B'    => '3b82f6',
            'C'    => '6366f1',
            'D'    => 'f97316',
            'SLOB' => '9ca3af',
        ];

        // PODACI – svaki radnik u svom redu
        $rowIndex = 2;
        foreach ($workers as $id => $name) {

            // Ime radnika u stupcu A, rotirano koso (45°)
            $sheet->setCellValue('A' . $rowIndex, $name);
            $sheet->getStyle('A' . $rowIndex)->getAlignment()->setTextRotation(45);
            $sheet->getStyle('A' . $rowIndex)->getAlignment()->setHorizontal(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
            );
            $sheet->getStyle('A' . $rowIndex)->getAlignment()->setVertical(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            );
            $sheet->getStyle('A' . $rowIndex)->getAlignment()->setWrapText(true);

            $colIndex = 2;
            foreach ($dates as $d) {
                $colLetter = Coordinate::stringFromColumnIndex($colIndex);

                $val  = $matrix[$id][$d] ?? '';
                $cell = $sheet->getCell($colLetter . $rowIndex);
                $cell->setValue($val);

                // BOJANJE ćelije prema tipu
                if ($val !== '') {
                    // Ako ima više smjena (npr A/B) uzmi prvu
                    $first = explode('/', $val)[0];

                    if (isset($colors[$first])) {
                        $sheet->getStyle($colLetter . $rowIndex)->applyFromArray([
                            'fill' => [
                                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                                'color'    => ['rgb' => strtoupper($colors[$first])]
                            ],
                            'alignment' => [
                                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                            ],
                        ]);
                    } else {
                        // Ako je neki drugi tip, bar centriraj
                        $sheet->getStyle($colLetter . $rowIndex)->getAlignment()
                              ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                    }
                }

                $colIndex++;
            }

            $rowIndex++;
        }

        // Ako nema radnika, dodaj info
        if (empty($workers)) {
            $sheet->setCellValue('A2', '(Nema smjena u odabranom periodu)');
        }

        // HEADER stil
        $lastColLetter = Coordinate::stringFromColumnIndex(1 + count($dates));
        $sheet->getStyle('A1:' . $lastColLetter . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $lastColLetter . '1')->getAlignment()->setHorizontal(
            \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
        );

        // Auto width svih stupaca
        foreach (range('A', $lastColLetter) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Auto height redova + wrap za imena
        $sheet->getDefaultRowDimension()->setRowHeight(-1);

        // LEGENDA SMJENA ispod tablice
        if (!empty($legend)) {
            $legendStartRow = $rowIndex + 2;
            $sheet->setCellValue('A' . $legendStartRow, 'Legenda smjena:');
            $sheet->getStyle('A' . $legendStartRow)->getFont()->setBold(true);

            $r = $legendStartRow + 1;
            foreach ($legend as $ozn => $naziv) {
                $sheet->setCellValue('A' . $r, $ozn);
                if ($naziv) {
                    $sheet->setCellValue('B' . $r, $naziv);
                }
                $r++;
            }
        }

        // SLANJE KAO DOWNLOAD
        $filename = 'smjene_kalendar_' . $fromDate . '_' . $toDate . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function printView()
    {
        $role       = $_SESSION['user_role'];
        $mySifraKor = (int)($_SESSION['SIFRAKOR'] ?? 0);

        $isMobile = preg_match('/Mobile|Android|iPhone|iPad/i', $_SERVER['HTTP_USER_AGENT']);

if (isset($_GET['view'])) {
    $view = $_GET['view'];
} else {
    $view = $isMobile ? 'week' : 'month';
}

        $dateStr = $_GET['date'] ?? date('Y-m-d');
        $filterSifraKor = isset($_GET['sifrakor']) && $_GET['sifrakor'] !== ''
            ? (int)$_GET['sifrakor']
            : null;

        $base = new DateTime($dateStr);
        if ($view === 'month') {
            $start = (clone $base)->modify('first day of this month');
            $end   = (clone $base)->modify('last day of this month');
        } else {
            $start = (clone $base)->modify('monday this week');
            $end   = (clone $base)->modify('sunday this week');
        }

        $fromDate = $start->format('Y-m-d');
        $toDate   = $end->format('Y-m-d');

        $teamSifraKor = [];
        if ($role === 'MANAGER') {
            $allowedIdp = $_SESSION['allowed_users'] ?? [];
            if (!empty($allowedIdp)) {
                $radnici = User::getByIds($allowedIdp);
                foreach ($radnici as $r) {
                    if (!empty($r['SIFRAKOR'])) {
                        $teamSifraKor[] = (int)$r['SIFRAKOR'];
                    }
                }
            }
        }

        $rows = Shift::getForPeriod($role, $mySifraKor, $teamSifraKor, $fromDate, $toDate, $filterSifraKor);

        $title = "Ispis smjena";
        ob_start();
        ?>
        <div class="container mt-4">
            <h3><?= htmlspecialchars($title) ?></h3>
            <p>Period: <?= $fromDate ?> - <?= $toDate ?></p>
            <table class="table table-bordered table-sm">
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Korisnik</th>
                        <th>Smjena</th>
                        <th>Od</th>
                        <th>Do</th>
                        <th>Status</th>
                        <th>Napomena</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['datum']) ?></td>
                        <td><?= htmlspecialchars(trim(($r['IME'] ?? '') . ' ' . ($r['PREZIME'] ?? ''))) ?></td>
                        <td><?= htmlspecialchars(($r['tip_oznaka'] ?? '') . ' - ' . ($r['tip_naziv'] ?? '')) ?></td>
                        <td><?= htmlspecialchars(substr($r['start_time'],0,5)) ?></td>
                        <td><?= htmlspecialchars(substr($r['end_time'],0,5)) ?></td>
                        <td><?= htmlspecialchars($r['status']) ?></td>
                        <td><?= htmlspecialchars($r['napomena']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <script>
            window.print();
        </script>
        <?php
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout_admin.php';
    }
/**
 * ADMIN – dodavanje tipa smjene
 */
public function addType()
{
    if (($_SESSION['user_role'] ?? null) !== 'ADMIN') {
        exit('⛔ Samo admin.');
    }

    $oznaka    = trim($_POST['oznaka'] ?? '');
    $naziv     = trim($_POST['naziv'] ?? '');
    $od        = $_POST['vrijeme_od'] ?? null;
    $do        = $_POST['vrijeme_do'] ?? null;
    $boja      = $_POST['boja'] ?? '#0ea5e9';

    if (!$oznaka || !$naziv || !$od || !$do) {
        exit('❌ Neispravni podaci.');
    }

    ShiftType::create([
        'oznaka'     => $oznaka,
        'naziv'      => $naziv,
        'vrijeme_od' => $od,
        'vrijeme_do' => $do,
        'boja'       => $boja,
    ]);

    header('Location: index.php?action=shift_add');
    exit;
}

/**
 * ADMIN – brisanje tipa smjene
 */
public function deleteType()
{
    if (($_SESSION['user_role'] ?? null) !== 'ADMIN') {
        exit('⛔ Samo admin.');
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        exit('❌ Neispravan ID.');
    }

    ShiftType::delete($id);

    header('Location: index.php?action=shift_add');
    exit;
}

    // Radnik može promijeniti status svoje smjene (npr. POTVRĐENO / ODRADENO)
    public function updateStatus()
    {
        $id     = (int)($_POST['idp'] ?? 0);
        $status = $_POST['status'] ?? 'PLAN';

        $shift = Shift::find($id);
        if (!$shift) exit("Smjena ne postoji.");

        $role       = $_SESSION['user_role'];
        $mySifraKor = (int)($_SESSION['SIFRAKOR'] ?? 0);

        // RADNIK može mijenjati samo svoje smjene
        if ($role === 'RADNIK' && (int)$shift['sifrakor'] !== $mySifraKor) {
            exit("⛔ Nemaš ovlasti za ovu smjenu.");
        }

        Shift::updateStatus($id, $status);

        header("Location: index.php?action=shifts");
        exit;
    }
}
