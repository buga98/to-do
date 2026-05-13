<?php

require_once __DIR__ . '/../config/Database.php';

class Dokument
{
    public static function create(array $data)
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            INSERT INTO dokumenti (sifrakor, kategorija, naziv, filename, created_at)
            VALUES (:sifrakor, :kategorija, :naziv, :filename, NOW())
        ");

        $stmt->execute([
            'sifrakor'   => $data['sifrakor'],
            'kategorija' => $data['kategorija'],
            'naziv'      => $data['naziv'],
            'filename'   => $data['filename']
        ]);
    }

    public static function getByUser(int $sifra): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            SELECT * FROM dokumenti
            WHERE sifrakor = :s
            ORDER BY id DESC
        ");
        $stmt->execute(['s' => $sifra]);

        return $stmt->fetchAll();
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query("SELECT * FROM dokumenti ORDER BY id DESC")->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("SELECT * FROM dokumenti WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function delete(int $id)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM dokumenti WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }
}
