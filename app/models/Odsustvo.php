<?php
require_once __DIR__ . '/../config/Database.php';

class Odsustvo
{
    public static function create($data)
{
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare("
        INSERT INTO odsustva (sifrakor, datum_od, datum_do, razlog, tip, status)
        VALUES (:sifrakor, :datum_od, :datum_do, :razlog, :tip, :status)
    ");

    $stmt->execute([
        'sifrakor' => $data['sifrakor'],
        'datum_od' => $data['datum_od'],
        'datum_do' => $data['datum_do'],
        'razlog'   => $data['razlog'],
        'tip'      => $data['tip'],
        'status'   => $data['status']
    ]);
}


    public static function getByUser($sifra)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM odsustva WHERE sifrakor = :s ORDER BY id DESC");
        $stmt->execute(['s' => $sifra]);
        return $stmt->fetchAll();
    }

    public static function getAll()
    {
        $pdo = Database::getConnection();
        return $pdo->query("SELECT * FROM odsustva ORDER BY id DESC")->fetchAll();
    }

    public static function approve($id, $komentar)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE odsustva SET status='odobreno', komentar_managera=:k WHERE id=:id");
        $stmt->execute(['k'=>$komentar, 'id'=>$id]);
    }

    public static function reject($id, $komentar)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE odsustva SET status='odbijeno', komentar_managera=:k WHERE id=:id");
        $stmt->execute(['k'=>$komentar, 'id'=>$id]);
    }
}
