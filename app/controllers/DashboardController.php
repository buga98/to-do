<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Module.php';

class DashboardController
{
    public function index()
    {
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?action=login");
            exit;
        }

        $db        = Database::getConnection();
        $role      = $_SESSION['user_role'] ?? 'RADNIK';
        $userId    = $_SESSION['user_id'];
        $sifraKor  = $_SESSION['SIFRAKOR']; // koristi se u većini tablica
        $ime       = $_SESSION['ime'] ?? '';
        $prezime   = $_SESSION['prezime'] ?? '';
        $fullName  = trim($ime . ' ' . $prezime);

        // aktivni moduli
        $modules = Module::getActiveModules(); // ['dokumenti','zadaci','smjene','evidencija','godisnji', ...]

        $today      = new DateTimeImmutable('today');
        $todaySql   = $today->format('Y-m-d');
        $todayInt   = (int)$today->format('Ymd'); // za tablice koje drže datum kao int
        $thisYear   = (int)$today->format('Y');

        // default vrijednosti
        $tasksOpen        = 0;
        $tasksToday       = 0;
        $shiftsToday      = 0;
        $myShiftLabel     = 'Nemate smjenu danas.';
        $activeWorkers    = 0;
        $vacationInfo     = null;
        $vacationRequests = 0;
        $hoursLabels      = [];
        $hoursValues      = [];
        $recentEvents     = [];

        /* -------------------- ZADACI (modul: zadaci, tablica: zanapraviti) -------------------- */
        if (in_array('zadaci', $modules, true)) {
            if ($role === 'RADNIK') {
                // pretpostavka: zanapraviti.korisnik = SIFRAKOR; ako je to IDP, promijeni na $userId
                $stmt = $db->prepare("
                    SELECT COUNT(*) 
                    FROM zanapraviti 
                    WHERE korisnik = :kor 
                      AND (datum_zavrsetka IS NULL OR datum_zavrsetka = '0000-00-00 00:00:00')
                ");
                $stmt->execute([':kor' => $sifraKor]);
                $tasksOpen = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("
                    SELECT COUNT(*) 
                    FROM zanapraviti
                    WHERE korisnik = :kor
                      AND datum = :d
                ");
                $stmt->execute([
                    ':kor' => $sifraKor,
                    ':d'   => $todayInt
                ]);
                $tasksToday = (int)$stmt->fetchColumn();
            } else {
                // ADMIN / MANAGER – globalne brojke (sve zadatke)
                $stmt = $db->query("
                    SELECT COUNT(*) 
                    FROM zanapraviti 
                    WHERE datum_zavrsetka IS NULL OR datum_zavrsetka = '0000-00-00 00:00:00'
                ");
                $tasksOpen = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("
                    SELECT COUNT(*) 
                    FROM zanapraviti
                    WHERE datum = :d
                ");
                $stmt->execute([':d' => $todayInt]);
                $tasksToday = (int)$stmt->fetchColumn();
            }
        }

        /* -------------------- SMIJENE (modul: smjene, tablice: smjene_raspored + smjene) -------------------- */
        if (in_array('smjene', $modules, true)) {
            if ($role === 'RADNIK') {
                // prvo pokušaj novu strukturu smjene_raspored
                $stmt = $db->prepare("
                    SELECT sr.datum, sr.vrijeme_od, sr.vrijeme_do, st.oznaka, st.naziv
                    FROM smjene_raspored sr
                    JOIN smjene_tipovi st ON sr.tip_id = st.id
                    WHERE sr.sifra_kor = :kor AND sr.datum = :d
                    LIMIT 1
                ");
                $stmt->execute([
                    ':kor' => $sifraKor,
                    ':d'   => $todaySql,
                ]);

                $row = $stmt->fetch();
                if ($row) {
                    $shiftsToday  = 1;
                    $myShiftLabel = sprintf(
                        '%s %s–%s (%s)',
                        $row['oznaka'],
                        substr($row['vrijeme_od'], 0, 5),
                        substr($row['vrijeme_do'], 0, 5),
                        $row['naziv']
                    );
                } else {
                    // fallback na staru tablicu smjene
                    $stmt = $db->prepare("
                        SELECT start_time, end_time, tip 
                        FROM smjene
                        WHERE sifrakor = :kor AND datum = :d
                        LIMIT 1
                    ");
                    $stmt->execute([
                        ':kor' => $sifraKor,
                        ':d'   => $todaySql,
                    ]);
                    $row = $stmt->fetch();
                    if ($row) {
                        $shiftsToday  = 1;
                        $myShiftLabel = sprintf(
                            '%s %s–%s',
                            $row['tip'] ?: 'Smjena',
                            substr($row['start_time'], 0, 5),
                            substr($row['end_time'], 0, 5)
                        );
                    }
                }
            } else {
                // ADMIN / MANAGER: broj smjena danas
                $stmt = $db->prepare("
                    SELECT COUNT(*)
                    FROM smjene_raspored
                    WHERE datum = :d
                ");
                $stmt->execute([':d' => $todaySql]);
                $shiftsToday = (int)$stmt->fetchColumn();

                if ($shiftsToday === 0) {
                    // fallback na staru tablicu
                    $stmt = $db->prepare("
                        SELECT COUNT(*) 
                        FROM smjene
                        WHERE datum = :d
                    ");
                    $stmt->execute([':d' => $todaySql]);
                    $shiftsToday = (int)$stmt->fetchColumn();
                }

                $myShiftLabel = 'Broj planiranih smjena danas.';
            }
        }

        /* -------------------- EVIDENCIJA (modul: evidencija, tablica: evidencija) -------------------- */
        if (in_array('evidencija', $modules, true)) {
            // aktivni djelatnici
            if ($role === 'RADNIK') {
                $stmt = $db->prepare("
                    SELECT COUNT(*) 
                    FROM evidencija
                    WHERE sifrakor = :kor
                      AND datum = :d
                      AND status = 'otvoreno'
                ");
                $stmt->execute([
                    ':kor' => $sifraKor,
                    ':d'   => $todaySql,
                ]);
                $activeWorkers = ((int)$stmt->fetchColumn() > 0) ? 1 : 0;
            } else {
                $stmt = $db->prepare("
                    SELECT COUNT(DISTINCT sifrakor) 
                    FROM evidencija
                    WHERE datum = :d
                      AND status = 'otvoreno'
                ");
                $stmt->execute([':d' => $todaySql]);
                $activeWorkers = (int)$stmt->fetchColumn();
            }

            // graf sati zadnjih 7 dana
            $fromDate = (new DateTimeImmutable('-6 days'))->format('Y-m-d');
            $toDate   = $todaySql;

            $stmt = $db->prepare("
                SELECT datum,
                       SUM(
                           GREATEST(
                               0,
                               TIMESTAMPDIFF(
                                   MINUTE,
                                   vrijeme_od,
                                   COALESCE(vrijeme_do, NOW())
                               ) - pauza_min
                           )
                       ) AS total_minutes
                FROM evidencija
                WHERE sifrakor = :kor
                  AND datum BETWEEN :from AND :to
                GROUP BY datum
            ");
            $stmt->execute([
                ':kor'  => $sifraKor,
                ':from' => $fromDate,
                ':to'   => $toDate,
            ]);

            $minutesByDate = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $minutesByDate[$row['datum']] = (int)$row['total_minutes'];
            }

            $cursor = new DateTimeImmutable($fromDate);
            $end    = new DateTimeImmutable($toDate);

            while ($cursor <= $end) {
                $key           = $cursor->format('Y-m-d');
                $hoursLabels[] = $cursor->format('d.m.');
                $minutes       = $minutesByDate[$key] ?? 0;
                $hoursValues[] = round($minutes / 60, 1);
                $cursor        = $cursor->modify('+1 day');
            }
        }

        /* -------------------- GODIŠNJI / ODSUSTVA (modul: godisnji, tablica: odsustva) -------------------- */
        if (in_array('godisnji', $modules, true)) {
            if ($role === 'RADNIK') {
                // zahtjevi u tijeku
                $stmt = $db->prepare("
                    SELECT COUNT(*)
                    FROM odsustva
                    WHERE sifrakor = :kor
                      AND tip = 'godisnji'
                      AND status = 'ceka'
                ");
                $stmt->execute([':kor' => $sifraKor]);
                $vacationRequests = (int)$stmt->fetchColumn();

                // iskorišteni dani godišnjeg ove godine
                $stmt = $db->prepare("
                    SELECT SUM(DATEDIFF(datum_do, datum_od) + 1) AS dana
                    FROM odsustva
                    WHERE sifrakor = :kor
                      AND tip = 'godisnji'
                      AND status = 'odobreno'
                      AND YEAR(datum_od) = :god
                ");
                $stmt->execute([
                    ':kor' => $sifraKor,
                    ':god' => $thisYear,
                ]);
                $used = (int)($stmt->fetchColumn() ?: 0);

                // NEMAMO kvotu u bazi, pa prikazujemo iskorištene dane
                $vacationInfo = "Iskorišteno godišnjeg ove godine: {$used} dana";
            } else {
                // ADMIN / MANAGER – globalne brojke
                $stmt = $db->query("
                    SELECT COUNT(*)
                    FROM odsustva
                    WHERE tip = 'godisnji'
                      AND status = 'ceka'
                ");
                $vacationRequests = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("
                    SELECT SUM(DATEDIFF(datum_do, datum_od) + 1) AS dana
                    FROM odsustva
                    WHERE tip = 'godisnji'
                      AND status = 'odobreno'
                      AND YEAR(datum_od) = :god
                ");
                $stmt->execute([':god' => $thisYear]);
                $used = (int)($stmt->fetchColumn() ?: 0);

                $vacationInfo = "Odobreno godišnjeg ove godine (ukupno): {$used} dana";
            }
        }

        /* -------------------- ZADNJE AKTIVNOSTI (tasks + odsustva) -------------------- */
        // jednostavna verzija – dovoljno za dashboard
        $events = [];

        if (in_array('zadaci', $modules, true)) {
            if ($role === 'RADNIK') {
                $stmt = $db->prepare("
                    SELECT datum_unosa, opis
                    FROM zanapraviti
                    WHERE korisnik = :kor
                    ORDER BY datum_unosa DESC
                    LIMIT 5
                ");
                $stmt->execute([':kor' => $sifraKor]);
            } else {
                $stmt = $db->query("
                    SELECT datum_unosa, opis
                    FROM zanapraviti
                    ORDER BY datum_unosa DESC
                    LIMIT 5
                ");
            }

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['datum_unosa'])) {
                    $dt = DateTime::createFromFormat('Ymd', (string)$row['datum_unosa']) ?: null;
                    $timeStr = $dt ? $dt->format('d.m.Y.') : '';
                } else {
                    $timeStr = '';
                }

                $events[] = [
                    'time'        => $timeStr,
                    'timestamp'   => $dt ? $dt->getTimestamp() : 0,
                    'title'       => 'Zadatak',
                    'description' => $row['opis'] ?? '',
                ];
            }
        }

        if (in_array('godisnji', $modules, true)) {
            if ($role === 'RADNIK') {
                $stmt = $db->prepare("
                    SELECT created_at, status, datum_od, datum_do
                    FROM odsustva
                    WHERE sifrakor = :kor
                    ORDER BY created_at DESC
                    LIMIT 5
                ");
                $stmt->execute([':kor' => $sifraKor]);
            } else {
                $stmt = $db->query("
                    SELECT created_at, status, datum_od, datum_do
                    FROM odsustva
                    ORDER BY created_at DESC
                    LIMIT 5
                ");
            }

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $dt = !empty($row['created_at'])
                    ? new DateTime($row['created_at'])
                    : null;

                $period = '';
                if (!empty($row['datum_od']) && !empty($row['datum_do'])) {
                    $period = (new DateTime($row['datum_od']))->format('d.m.') .
                              ' - ' .
                              (new DateTime($row['datum_do']))->format('d.m.Y.');
                }

                $events[] = [
                    'time'        => $dt ? $dt->format('d.m.Y. H:i') : '',
                    'timestamp'   => $dt ? $dt->getTimestamp() : 0,
                    'title'       => 'Zahtjev za godišnji (' . $row['status'] . ')',
                    'description' => $period,
                ];
            }
        }

        // sortiraj po vremenu i uzmi max 7 evenata
        usort($events, function ($a, $b) {
            return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
        });

        $recentEvents = array_slice($events, 0, 7);

        // spremi sve u lokalne varijable i pozovi view
        require __DIR__ . '/../views/dashboard.php';
    }
}
