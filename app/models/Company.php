<?php

require_once __DIR__ . '/../config/Database.php';

class Company
{
    public static function getModules(int $companyId): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("
            SELECT modul 
            FROM company_modules 
            WHERE company_id = :cid AND aktivan = 1
        ");

        $stmt->execute(['cid' => $companyId]);

        return array_column($stmt->fetchAll(), 'modul');
    }
}
