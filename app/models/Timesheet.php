<?php

require_once __DIR__ . '/../config/Database.php';

class Timesheet
{

    public static function create(array $d): int
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            INSERT INTO evidencija
            (sifrakor, datum, vrijeme_od, vrijeme_do, pauza_min, biljeska,
             tip_dana, vrsta_smjene, status, automatski_unos)
            VALUES
            (:sifrakor, :datum, :vod, :vdo, :pauza, :biljeska,
             :tip_dana, :vrsta_smjene, :status, :automatski)
        ");

        $stmt->execute([
            'sifrakor'      => $d['sifrakor'],
            'datum'         => $d['datum'],
            'vod'           => $d['vrijeme_od'],
            'vdo'           => $d['vrijeme_do'],
            'pauza'         => $d['pauza_min'] ?? 0,
            'biljeska'      => $d['biljeska'] ?? null,
            'tip_dana'      => $d['tip_dana'] ?? 'radni',
            'vrsta_smjene'  => $d['vrsta_smjene'] ?? null,
            'status'        => $d['status'] ?? 'otvoreno',
            'automatski'    => $d['automatski_unos'] ?? 0,
        ]);

        return (int)$pdo->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            UPDATE evidencija SET
                sifrakor       = :sifrakor,
                datum          = :datum,
                vrijeme_od     = :vod,
                vrijeme_do     = :vdo,
                pauza_min      = :pauza,
                biljeska       = :biljeska,
                tip_dana       = :tip_dana,
                vrsta_smjene   = :vrsta_smjene,
                status         = :status,
                automatski_unos = :automatski
            WHERE idp = :id
        ");

        $stmt->execute([
            'sifrakor'      => $d['sifrakor'],
            'datum'         => $d['datum'],
            'vod'           => $d['vrijeme_od'],
            'vdo'           => $d['vrijeme_do'],
            'pauza'         => $d['pauza_min'] ?? 0,
            'biljeska'      => $d['biljeska'] ?? null,
            'tip_dana'      => $d['tip_dana'] ?? 'radni',
            'vrsta_smjene'  => $d['vrsta_smjene'] ?? null,
            'status'        => $d['status'] ?? 'otvoreno',
            'automatski'    => $d['automatski_unos'] ?? 0,
            'id'            => $id,
        ]);
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $pdo->prepare("DELETE FROM evidencija WHERE idp = :id")
            ->execute(['id' => $id]);
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            SELECT e.*,
                   k.IME, k.PREZIME, k.USERNAME
            FROM evidencija e
            LEFT JOIN korisnik k ON k.SIFRAKOR = e.sifrakor
            WHERE e.idp = :id
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Posljednji zapis za korisnika na dan (za Android logiku).
     */
    public static function findLastForUserAndDate(int $sifrakor, string $datum): ?array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            SELECT *
            FROM evidencija
            WHERE sifrakor = :s AND datum = :d
            ORDER BY created_at DESC, idp DESC
            LIMIT 1
        ");
        $stmt->execute(['s' => $sifrakor, 'd' => $datum]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Dohvaća sve blokove (ulaz/izlaz) za zadani period i role/ovlasti.
     * Ovo je "sirova" evidencija.
     */
    public static function getBlocksForPeriod(
        string $role,
        int $mySifraKor,
        array $teamSifra,
        ?int $filterUser,
        ?string $dateFrom,
        ?string $dateTo
    ): array {
        $pdo = Database::getConnection();
        $where  = [];
        $params = [];

        if ($dateFrom) {
            $where[] = "e.datum >= :df";
            $params['df'] = $dateFrom;
        }
        if ($dateTo) {
            $where[] = "e.datum <= :dt";
            $params['dt'] = $dateTo;
        }

        if ($role === 'ADMIN') {
            if ($filterUser) {
                $where[] = "e.sifrakor = :fu";
                $params['fu'] = $filterUser;
            }
        } elseif ($role === 'MANAGER') {
            $ids = array_unique(array_merge([$mySifraKor], $teamSifra));
            if (count($ids) === 0) return [];

            if ($filterUser) {
                if (!in_array($filterUser, $ids)) {
                    return [];
                }
                $where[] = "e.sifrakor = :fu";
                $params['fu'] = $filterUser;
            } else {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $where[] = "e.sifrakor IN ($in)";
                $params = array_merge($params, $ids);
            }
        } else {
            // RADNIK
            $where[] = "e.sifrakor = :me";
            $params['me'] = $mySifraKor;
        }

        $sql = "
            SELECT e.*,
                   k.IME, k.PREZIME, k.USERNAME
            FROM evidencija e
            LEFT JOIN korisnik k ON k.SIFRAKOR = e.sifrakor
        ";

        if ($where) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " ORDER BY e.datum ASC, e.vrijeme_od ASC, e.idp ASC";

        $stmt = $pdo->prepare($sql);

        if (array_keys($params) !== range(0, count($params) - 1)) {
            $stmt->execute($params);
        } else {
            $stmt->execute(array_values($params));
        }

        return $stmt->fetchAll();
    }

    /**
     * Iz sirovih blokova radi DNEVNI SAŽETAK:
     *  - prvi ulaz
     *  - zadnji izlaz
     *  - ukupno radnih minuta
     *  - ukupno pauze
     *  - prekovremeni u minutama (preko standarda)
     *  - broj blokova
     */
    public static function getDailySummaryForPeriod(
        string $role,
        int $mySifraKor,
        array $teamSifra,
        ?int $filterUser,
        ?string $dateFrom,
        ?string $dateTo,
        int $standardMinutesPerDay = 8 * 60
    ): array {
        $blocks = self::getBlocksForPeriod(
            $role,
            $mySifraKor,
            $teamSifra,
            $filterUser,
            $dateFrom,
            $dateTo
        );

        $daily = [];

        foreach ($blocks as $b) {
            $key = $b['sifrakor'] . '|' . $b['datum'];

            if (!isset($daily[$key])) {
                $daily[$key] = [
                    'sifrakor'        => (int)$b['sifrakor'],
                    'datum'           => $b['datum'],
                    'ime'             => $b['IME'] ?? '',
                    'prezime'         => $b['PREZIME'] ?? '',
                    'username'        => $b['USERNAME'] ?? '',
                    'first_in'        => null,
                    'last_out'        => null,
                    'work_minutes'    => 0,
                    'pause_minutes'   => 0,
                    'overtime_minutes'=> 0,
                    'blocks'          => [],
                    'open_blocks'     => 0,
                ];
            }

            // dodaj blok u listu
            $daily[$key]['blocks'][] = $b;

            // evidentiraj prvi ulaz / zadnji izlaz
            if (!empty($b['vrijeme_od'])) {
                if ($daily[$key]['first_in'] === null ||
                    $b['vrijeme_od'] < $daily[$key]['first_in']) {
                    $daily[$key]['first_in'] = substr($b['vrijeme_od'], 0, 5);
                }
            }

            if (!empty($b['vrijeme_do'])) {
                if ($daily[$key]['last_out'] === null ||
                    $b['vrijeme_do'] > $daily[$key]['last_out']) {
                    $daily[$key]['last_out'] = substr($b['vrijeme_do'], 0, 5);
                }
            }

            // računaj trajanje BLOKA (samo ako postoji vrijeme_do)
            if (!empty($b['vrijeme_od']) && !empty($b['vrijeme_do'])) {
                try {
                    $start = new DateTime($b['datum'] . ' ' . $b['vrijeme_od']);
                    $end   = new DateTime($b['datum'] . ' ' . $b['vrijeme_do']);

                    // ako je izlaz "prešao" u sljedeći dan, možemo po potrebi dodati 1 dan
                    if ($end < $start) {
                        $end->modify('+1 day');
                    }

                    $diff = $end->getTimestamp() - $start->getTimestamp();
                    $minutes = (int)floor($diff / 60);

                    $pauza = (int)($b['pauza_min'] ?? 0);
                    $minutes = max(0, $minutes - $pauza);

                    $daily[$key]['work_minutes']  += $minutes;
                    $daily[$key]['pause_minutes'] += $pauza;

                } catch (Exception $e) {
                    // ignoriramo neispravan zapis
                }
            } else {
                // otvoreni blok
                $daily[$key]['open_blocks']++;
            }
        }

        // izračun prekovremenih
        foreach ($daily as &$d) {
            $d['overtime_minutes'] = max(0, $d['work_minutes'] - $standardMinutesPerDay);
        }
        unset($d);

        // sortiraj po datumu i korisniku
        usort($daily, function ($a, $b) {
            if ($a['datum'] === $b['datum']) {
                return strcmp($a['prezime'] . $a['ime'], $b['prezime'] . $b['ime']);
            }
            return strcmp($a['datum'], $b['datum']);
        });

        return $daily;
    }
}
