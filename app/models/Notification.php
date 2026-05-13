<?php

require_once __DIR__ . '/../config/Database.php';

class Notification
{
    public static function create(int $taskId, int $primateljId, string $tekst)
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            INSERT INTO obavijesti (task_id, primatelj_korisnik_id, tekst, is_read, datum)
            VALUES (:t, :p, :txt, 0, NOW())
        ");

        $stmt->execute([
            't'   => $taskId,
            'p'   => $primateljId,
            'txt' => $tekst
        ]);
    }

    public static function getUnread(int $primateljId): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            SELECT * FROM obavijesti 
            WHERE primatelj_korisnik_id = :p AND is_read = 0
            ORDER BY datum ASC
        ");

        $stmt->execute(['p' => $primateljId]);
        return $stmt->fetchAll();
    }

    public static function getFirstUnread(int $primateljId): ?array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            SELECT * FROM obavijesti 
            WHERE primatelj_korisnik_id = :p AND is_read = 0
            ORDER BY datum ASC
            LIMIT 1
        ");

        $stmt->execute(['p' => $primateljId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function countUnread(int $primateljId): int
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM obavijesti 
            WHERE primatelj_korisnik_id = :p AND is_read = 0
        ");

        $stmt->execute(['p' => $primateljId]);
        return (int)$stmt->fetchColumn();
    }

    public static function markRead(int $id)
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            UPDATE obavijesti 
            SET is_read = 1 
            WHERE idp = :id
        ");

        $stmt->execute(['id' => $id]);
    }
}
