<?php

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/config.php';

            $dsn = 'mysql:host=' . $config['db_host'] .
                   ';port=' . $config['db_port'] .
                   ';dbname=' . $config['db_name'] .
                   ';charset=cp1250';

            try {
                self::$instance = new PDO($dsn, $config['db_user'], $config['db_pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } catch (PDOException $e) {
                die('Greška spajanja na bazu: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }
}
