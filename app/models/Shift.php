<?php

require_once __DIR__ . '/../config/Database.php';

class Shift
{
    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();
        $st = $pdo->prepare("SELECT * FROM smjene WHERE idp = :id");
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function create(array $d): int
    {
        $pdo = Database::getConnection();

        $st = $pdo->prepare("
            INSERT INTO smjene
            (sifrakor, datum, start_time, end_time, tip, status, napomena, created_by)
            VALUES (:sifrakor, :datum, :start_time, :end_time, :tip, :status, :napomena, :created_by)
        ");


        $st->execute([
            'sifrakor'   => $d['sifrakor'],
            'datum'      => $d['datum'],          // 'Y-m-d'
            'start_time' => $d['start_time'],     // 'H:i:s'
            'end_time'   => $d['end_time'],       // 'H:i:s'
            'tip'        => $d['tip'],           // oznaka iz smjene_tipovi (A,B,...)
            'status'     => $d['status'] ?? 'PLAN',
            'napomena'   => $d['napomena'] ?? null,
            'created_by' => $_SESSION['user_id'],

        ]);

        return (int)$pdo->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $pdo = Database::getConnection();

        $st = $pdo->prepare("
            UPDATE smjene SET
                sifrakor   = :sifrakor,
                datum      = :datum,
                start_time = :start_time,
                end_time   = :end_time,
                tip        = :tip,
                status     = :status,
                napomena   = :napomena
            WHERE idp = :id
        ");

        $st->execute([
            'sifrakor'   => $d['sifrakor'],
            'datum'      => $d['datum'],
            'start_time' => $d['start_time'],
            'end_time'   => $d['end_time'],
            'tip'        => $d['tip'],
            'status'     => $d['status'] ?? 'PLAN',
            'napomena'   => $d['napomena'] ?? null,
            'id'         => $id,
        ]);
    }

    public static function updateStatus(int $id, string $status): void
    {
        $pdo = Database::getConnection();
        $st = $pdo->prepare("UPDATE smjene SET status = :s WHERE idp = :id");
        $st->execute(['s' => $status, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $st = $pdo->prepare("DELETE FROM smjene WHERE idp = :id");
        $st->execute(['id' => $id]);
    }

    public static function cloneToDate(int $id, string $newDate): ?int
    {
        $shift = self::find($id);
        if (!$shift) return null;

        $data = [
            'sifrakor'   => $shift['sifrakor'],
            'datum'      => $newDate,
            'start_time' => $shift['start_time'],
            'end_time'   => $shift['end_time'],
            'tip'        => $shift['tip'],
            'status'     => 'PLAN',
            'napomena'   => $shift['napomena'],
        ];

        try {
            return self::create($data);
        } catch (PDOException $e) {
            // ako postoji već smjena taj dan za tog čovjeka (UNIQUE), preskoči
            return null;
        }
    }

    public static function createRange(array $d, string $fromDate, string $toDate): void
    {
        $start = new DateTime($fromDate);
        $end   = new DateTime($toDate);

        while ($start <= $end) {
            $d['datum'] = $start->format('Y-m-d');

            try {
                self::create($d);
            } catch (PDOException $e) {
                // duplikat – preskoči
            }

            $start->modify('+1 day');
        }
    }

    public static function getForPeriod(
        string $role,
        int $mySifraKor,
        array $teamSifraKor,
        string $fromDate,
        string $toDate,
        ?int $filterSifraKor
    ): array {
        $pdo = Database::getConnection();

        $where = [];
        $params = [];

        $where[] = "s.datum BETWEEN :dfrom AND :dto";
        $params['dfrom'] = $fromDate;
        $params['dto']   = $toDate;

        if ($role === 'ADMIN') {

            if (!empty($filterSifraKor)) {
                $where[] = "s.sifrakor = :fk";
                $params['fk'] = $filterSifraKor;
            }

        } elseif ($role === 'MANAGER') {

            $ids = array_unique(array_merge([$mySifraKor], $teamSifraKor));
            if (empty($ids)) {
                return [];
            }

            if (!empty($filterSifraKor) && in_array($filterSifraKor, $ids)) {
                $where[] = "s.sifrakor = :fk";
                $params['fk'] = $filterSifraKor;
            } else {
                $inParts = [];
                foreach ($ids as $idx => $val) {
                    $key = 'id' . $idx;
                    $inParts[] = ':' . $key;
                    $params[$key] = $val;
                }
                $where[] = "s.sifrakor IN (" . implode(',', $inParts) . ")";
            }

        } else {
            // RADNIK – samo svoje
            $where[] = "s.sifrakor = :me";
            $params['me'] = $mySifraKor;
        }

        $sql = "
            SELECT 
                s.*,
                k.IME,
                k.PREZIME,
                k.USERNAME,
                st.naziv      AS tip_naziv,
                st.boja       AS tip_boja,
                st.oznaka     AS tip_oznaka
            FROM smjene s
            LEFT JOIN korisnik k      ON k.SIFRAKOR = s.sifrakor
            LEFT JOIN smjene_tipovi st ON st.oznaka = s.tip
        ";

        if ($where) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " ORDER BY s.datum ASC, s.start_time ASC, k.PREZIME ASC, k.IME ASC";

        $st = $pdo->prepare($sql);
        $st->execute($params);

        return $st->fetchAll();
    }
}
