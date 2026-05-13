<?php

require_once __DIR__ . '/../config/Database.php';

class ShiftType
{
    public static function all(): array
    {
        $pdo = Database::getConnection();
        $st = $pdo->query("SELECT * FROM smjene_tipovi ORDER BY id ASC");
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();
        $st = $pdo->prepare("SELECT * FROM smjene_tipovi WHERE id = :id");
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function findByOznaka(string $oznaka): ?array
    {
        $pdo = Database::getConnection();
        $st = $pdo->prepare("SELECT * FROM smjene_tipovi WHERE oznaka = :o");
        $st->execute(['o' => $oznaka]);
        $row = $st->fetch();
        return $row ?: null;
    }
    public static function create(array $d): void
{
    $pdo = Database::getConnection();

    $st = $pdo->prepare("
        INSERT INTO smjene_tipovi (oznaka, naziv, vrijeme_od, vrijeme_do, boja)
        VALUES (:oznaka, :naziv, :od, :do, :boja)
    ");

    $st->execute([
        'oznaka' => $d['oznaka'],
        'naziv'  => $d['naziv'],
        'od'     => $d['vrijeme_od'],
        'do'     => $d['vrijeme_do'],
        'boja'   => $d['boja'] ?? '#0ea5e9',
    ]);
}

public static function delete(int $id): void
{
    $pdo = Database::getConnection();

    $st = $pdo->prepare("DELETE FROM smjene_tipovi WHERE id = :id");
    $st->execute(['id' => $id]);
}

}
