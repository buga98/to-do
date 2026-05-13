<?php

require_once __DIR__ . '/../config/Database.php';

class Task
{
    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM zanapraviti WHERE idp = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $d): int
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            INSERT INTO zanapraviti
            (rb, datum, datum_unosa, partner, partner_naziv, opis, tekst, oznaka, korisnik, zahtjev, hitnost)
            VALUES (:rb, :datum, :du, :partner, :pn, :opis, :tekst, :oznaka, :korisnik, :zahtjev, :hitnost)
        ");

        $stmt->execute([
            'rb'        => $d['rb'],
            'datum'     => $d['datum'],
            'du'        => time(),
            'partner'   => $d['partner'],
            'pn'        => $d['partner_naziv'],
            'opis'      => $d['opis'],
            'tekst'     => $d['tekst'],
            'oznaka'    => $d['oznaka'],
            'korisnik'  => $d['korisnik'],
            'zahtjev'   => $d['zahtjev'],
            'hitnost'   => $d['hitnost'],

        ]);

        return (int)$pdo->lastInsertId();
    }

public static function delete(int $id): void
{
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare("
        DELETE FROM zanapraviti
        WHERE idp = :id
          AND oznaka = 0
    ");

    $stmt->execute([
        'id' => $id
    ]);
}

    public static function update(int $id, array $d)
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            UPDATE zanapraviti
            SET datum = :datum,
                partner_naziv = :pn,
                opis = :opis,
                tekst = :tekst,
                hitnost = :hitnost
            WHERE idp = :id
        ");

        $stmt->execute([
            'datum'   => $d['datum'],
            'pn'      => $d['partner_naziv'],
            'opis'    => $d['opis'],
            'tekst'   => $d['tekst'],
            'hitnost' => $d['hitnost'],
            'id'      => $id
        ]);
    }

    public static function markCompleted(int $id, string $izvrsenje, string $potroseno)
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            UPDATE zanapraviti
            SET 
                oznaka = 1,
                izvrsenje_tekst = :it,
                potroseno_vrijeme = :pv,
                datum_zavrsetka = :dz
            WHERE idp = :id
        ");

        $stmt->execute([
            'it' => $izvrsenje,
            'pv' => $potroseno,
            'dz' => date("Y-m-d H:i:s"),   // FIX → MySQL DATETIME
            'id' => $id
        ]);
    }

    public static function getForUser(string $role, int $sifraKor, array $team, string $status, ?int $filterUser)
{
    $pdo = Database::getConnection();
    $where = [];
    $params = [];

    // --- Status ---
    if ($status === 'open') {
        $where[] = "oznaka = 0";
    } elseif ($status === 'notes') {
        $where[] = "oznaka = 4";
    }

    // =====================================================
    // ADMIN
    // =====================================================
    if ($role === 'ADMIN') {

        if ($filterUser) {
            $where[] = "(korisnik = :f OR zahtjev = :f)";
            $params['f'] = $filterUser;
        }

        // admin NE koristi IN — završavamo pripremu SQL-a ispod
    }

    // =====================================================
    // MANAGER
    // =====================================================
    elseif ($role === 'MANAGER') {

        $ids = array_unique(array_merge([$sifraKor], $team));

        if (count($ids) === 0) {
            return [];
        }

        $in = implode(",", array_fill(0, count($ids), "?"));

        // 2 različita IN filtera → 2 seta placeholdera
        $where[] = "(korisnik IN ($in) OR zahtjev IN ($in))";

        // Prvi set placeholdera za korisnik IN (...)
        $params = array_merge($params, $ids);

        // Drugi set placeholdera za zahtjev IN (...)
        $params = array_merge($params, $ids);
    }

    // =====================================================
    // RADNIK
    // =====================================================
else {

    // Radnik vidi:
    // - sve bilješke (oznaka = 4)
    // - svoje zadatke
    $where[] = "(
        oznaka = 4
        OR korisnik = :me
        OR zahtjev = :me
    )";

    $params['me'] = $sifraKor;
}


    // =====================================================
    // BUILD SQL
    // =====================================================
    $sql = "
        SELECT z.*,
               k1.IME AS korisnik_ime, k1.PREZIME AS korisnik_prezime,
               k2.IME AS zahtjev_ime, k2.PREZIME AS zahtjev_prezime
        FROM zanapraviti z
        LEFT JOIN korisnik k1 ON k1.SIFRAKOR = z.korisnik
        LEFT JOIN korisnik k2 ON k2.SIFRAKOR = z.zahtjev
    ";

    if ($where) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }

    $sql .= " ORDER BY z.datum DESC, z.idp DESC";

    $stmt = $pdo->prepare($sql);

    // =====================================================
    // EXECUTE — bitno!!!
    // =====================================================
    // Ako koristimo IN → params su numerički → array_values OK
    // Ako smo radnik ili admin s :ime ili :f → NE SMIJEMO koristiti array_values
    if (array_keys($params) !== range(0, count($params) - 1)) {
        // associative array → named params → direct execute
        $stmt->execute($params);
    } else {
        // numeric array → IN placeholders → array_values
        $stmt->execute(array_values($params));
    }

    return $stmt->fetchAll();
}

}
