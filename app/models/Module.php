<?php

class Module {
    public static function getActiveModules() {
        $db = Database::getConnection(); // <-- OVO JE ISPRAVNO

        $stmt = $db->query("SELECT modul FROM moduli WHERE aktivan = 1");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
