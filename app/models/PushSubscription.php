<?php
require_once __DIR__ . '/../config/Database.php';

class PushSubscription
{
    public static function upsert(int $userId, string $endpoint, string $p256dh, string $auth): void
    {
        $pdo = Database::getConnection();

        $st = $pdo->prepare("
            INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth)
            VALUES (:u, :e, :p, :a)
            ON DUPLICATE KEY UPDATE p256dh = VALUES(p256dh), auth = VALUES(auth)
        ");

        $st->execute([
            'u' => $userId,
            'e' => $endpoint,
            'p' => $p256dh,
            'a' => $auth,
        ]);
    }

    public static function getByUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $st = $pdo->prepare("SELECT * FROM push_subscriptions WHERE user_id = :u ORDER BY id DESC");
        $st->execute(['u' => $userId]);
        return $st->fetchAll();
    }
}
