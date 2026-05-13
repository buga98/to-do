<?php

require_once __DIR__ . '/../config/Database.php';

class User
{
    public static function findByUsername(string $username): ?array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("SELECT * FROM korisnik WHERE USERNAME = :username LIMIT 1");
        $stmt->execute(['username' => $username]);

        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function all(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query("SELECT * FROM korisnik ORDER BY IDP DESC")->fetchAll();
    }

    public static function search(string $term): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            SELECT * FROM korisnik
            WHERE USERNAME LIKE :t
            OR IME LIKE :t
            OR PREZIME LIKE :t
            ORDER BY IDP DESC
        ");

        $stmt->execute(['t' => "%$term%"]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM korisnik WHERE IDP = :id");
        $stmt->execute(['id' => $id]);
        $u = $stmt->fetch();
        return $u ?: null;
    }

    public static function create(array $data)
{
    $pdo = Database::getConnection();
    $hash = password_hash($data['password'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO korisnik
        (SIFRAKOR, USERNAME, LOZINKA, IME, PREZIME, EMAIL, ovlasti, AKTIVAN, pregled_korisnika, qr_token)
        VALUES
        (:SIFRAKOR, :USERNAME, :LOZINKA, :IME, :PREZIME, :EMAIL, :ovlasti, :AKTIVAN, :pregled_korisnika, :qr_token)
    ");

    $stmt->execute([
        'SIFRAKOR' => $data['SIFRAKOR'],
        'USERNAME' => $data['USERNAME'],
        'LOZINKA' => $hash,
        'IME' => $data['IME'],
        'PREZIME' => $data['PREZIME'],
        'EMAIL' => $data['EMAIL'],
        'ovlasti' => $data['ovlasti'],
        'AKTIVAN' => $data['AKTIVAN'],
        'pregled_korisnika' => $data['pregled_korisnika'] ?? "",
        'qr_token' => $data['qr_token'] ?? null
    ]);

    return $pdo->lastInsertId(); // ⬅️ VAŽNO
}


    public static function updateUser(int $id, array $data)
    {
        $pdo = Database::getConnection();

        // Ako ima nova lozinka
        if (!empty($data['password'])) {
            $hash = password_hash($data['password'], PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                UPDATE korisnik SET
                    USERNAME = :USERNAME,
                    IME = :IME,
                    PREZIME = :PREZIME,
                    EMAIL = :EMAIL,
                    ovlasti = :ovlasti,
                    AKTIVAN = :AKTIVAN,
                    pregled_korisnika = :pregled_korisnika,
                    LOZINKA = :LOZINKA
                WHERE IDP = :IDP
            ");

            $stmt->execute([
                'USERNAME' => $data['USERNAME'],
                'IME' => $data['IME'],
                'PREZIME' => $data['PREZIME'],
                'EMAIL' => $data['EMAIL'],
                'ovlasti' => $data['ovlasti'],
                'AKTIVAN' => $data['AKTIVAN'],
                'pregled_korisnika' => $data['pregled_korisnika'] ?? "",
                'LOZINKA' => $hash,
                'IDP' => $id
            ]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE korisnik SET
                    USERNAME = :USERNAME,
                    IME = :IME,
                    PREZIME = :PREZIME,
                    EMAIL = :EMAIL,
                    ovlasti = :ovlasti,
                    AKTIVAN = :AKTIVAN,
                    pregled_korisnika = :pregled_korisnika
                WHERE IDP = :IDP
            ");

            $stmt->execute([
                'USERNAME' => $data['USERNAME'],
                'IME' => $data['IME'],
                'PREZIME' => $data['PREZIME'],
                'EMAIL' => $data['EMAIL'],
                'ovlasti' => $data['ovlasti'],
                'AKTIVAN' => $data['AKTIVAN'],
                'pregled_korisnika' => $data['pregled_korisnika'] ?? "",
                'IDP' => $id
            ]);
        }
    }

    public static function delete(int $id)
    {
        $pdo = Database::getConnection();
        $pdo->prepare("DELETE FROM korisnik WHERE IDP = :id")->execute(['id' => $id]);
    }

public static function findBySifra(int $sifraKor): ?array
{
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT * FROM korisnik WHERE SIFRAKOR = :s LIMIT 1");
    $stmt->execute(['s' => $sifraKor]);
    $u = $stmt->fetch();
    return $u ?: null;
}


public static function getAdmins(): array
{
    $pdo = Database::getConnection();
    $stmt = $pdo->query("SELECT * FROM korisnik WHERE ovlasti = 'ADMIN'");
    return $stmt->fetchAll();
}

    public static function getByIds(array $ids): array
    {
        if (count($ids) === 0) return [];

        $pdo = Database::getConnection();
        $in = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $pdo->prepare("SELECT * FROM korisnik WHERE IDP IN ($in)");
        $stmt->execute($ids);

        return $stmt->fetchAll();
    }
        public static function getManagersOfUser(int $sifraKor): array
{
    $pdo = Database::getConnection();

    // pronađi IDP korisnika iz SIFRAKOR
    $stmt = $pdo->prepare("SELECT IDP FROM korisnik WHERE SIFRAKOR = :s");
    $stmt->execute(['s' => $sifraKor]);
    $row = $stmt->fetch();

    if (!$row) return [];
    $idp = (int)$row['IDP'];

    // manageri imaju u pregled_korisnika popis IDP vrijednosti
    $stmt = $pdo->prepare("
        SELECT * FROM korisnik
        WHERE ovlasti = 'MANAGER'
          AND FIND_IN_SET(:idp, pregled_korisnika)
    ");
    $stmt->execute(['idp' => $idp]);

    return $stmt->fetchAll();
}


}
