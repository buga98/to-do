<?php
require_once __DIR__ . '/../models/User.php';

class QrController
{
    public function showUserQr()
    {
        if (!isset($_SESSION['user_id'])) {
            die("⛔ Morate biti prijavljeni.");
        }

        $id = $_SESSION['user_id'];

        $user = User::find($id);
        if (!$user) {
            die("⛔ Korisnik ne postoji.");
        }

        // PRAVI WEB PATH (za <img>)
        $qrFile = "assets/qrcodes/user_" . $id . ".png";

        // PRAVA SERVER PATH (za provjeru)
        $absolute = __DIR__ . "/../../public/" . $qrFile;

        if (!file_exists($absolute)) {
            die("⚠️ QR kod nije generiran.");
        }

        // ❗ OVDJE JE PROBLEM — sada ga dodajemo
        $config = require __DIR__ . '/../config/config.php';
        $baseUrl = $config['base_url'];

        $title = "Moj QR kod";

        ob_start();
        require __DIR__ . '/../views/user_qr.php';
        $content = ob_get_clean();

        require __DIR__ . '/../views/layout_admin.php';
    }
}
