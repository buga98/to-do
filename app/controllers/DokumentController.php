<?php

require_once __DIR__ . '/../models/Dokument.php';
require_once __DIR__ . '/../models/User.php';

class DokumentController
{
    public function index()
    {
        $role       = $_SESSION['user_role'];
        $sifraKor   = $_SESSION['SIFRAKOR'];

        // --- FILTERI ---
        $filterSifra      = $_GET['filter'] ?? '';   // radnik
        $filterKategorija = $_GET['kat'] ?? '';      // kategorija

        $filterUsers = [];
        $docs = [];

        // RADNIK -> vidi samo svoje dokumente
        if ($role === 'RADNIK') {
            $docs = Dokument::getByUser($sifraKor);

            // filter kategorije
            if ($filterKategorija !== '') {
                $docs = array_filter($docs, fn($d) => $d['kategorija'] === $filterKategorija);
            }
        }

        // MANAGER -> vidi svoje + radnike pod sobom
        elseif ($role === 'MANAGER') {

            $allowedIds = $_SESSION['allowed_users'] ?? [];
            $filterUsers = User::getByIds($allowedIds);

            $all = Dokument::getAll();

            // samo dokumenti radnika pod ovim managerom
            $all = array_filter($all, function($d) use ($allowedIds) {
                $u = User::findBySifra($d['sifrakor']);
                return $u && in_array($u['IDP'], $allowedIds);
            });

            // filter po radniku
            if ($filterSifra !== '') {
                $all = array_filter($all, fn($d) => $d['sifrakor'] == $filterSifra);
            }

            // filter po kategoriji
            if ($filterKategorija !== '') {
                $all = array_filter($all, fn($d) => $d['kategorija'] === $filterKategorija);
            }

            $docs = $all;
        }

        // ADMIN -> vidi sve
        else {

            $all = Dokument::getAll();

            if ($filterSifra !== '') {
                $all = array_filter($all, fn($d) => $d['sifrakor'] == $filterSifra);
            }

            if ($filterKategorija !== '') {
                $all = array_filter($all, fn($d) => $d['kategorija'] === $filterKategorija);
            }

            $docs = $all;

            // svi radnici za dropdown
            $svi = User::all();
            $filterUsers = array_filter($svi, fn($u) => $u['ovlasti'] === 'RADNIK');
        }

        $title = "Dokumentacija radnika";
        $KATEGORIJE = ['osobni', 'ugovori', 'ostalo'];

        ob_start();
        require __DIR__ . '/../views/docs_index.php';
        $content = ob_get_clean();

        require __DIR__ . '/../views/layout_admin.php';
    }


    public function uploadForm()
    {
        $title = "Dodaj dokument";

        $kategorije = [
            "osobni"  => "Osobni dokumenti",
            "ugovori" => "Ugovori",
            "ostalo"  => "Ostalo"
        ];

        ob_start();
        require __DIR__ . '/../views/docs_add.php';
        $content = ob_get_clean();

        require __DIR__ . '/../views/layout_admin.php';
    }


    public function store()
    {
        if (!isset($_FILES['file'])) {
            die("❌ Datoteka nije poslana.");
        }

        $file       = $_FILES['file'];
        $sifraKor   = $_SESSION['SIFRAKOR'];
        $kategorija = $_POST['kategorija'];
        $naziv      = trim($_POST['naziv']);

        // upload dir: public/uploads/{sifrakor}/
        $dir = __DIR__ . '/../../public/uploads/' . $sifraKor . '/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $newName = time() . "_" . basename($file['name']);
        $dest = $dir . $newName;

        move_uploaded_file($file['tmp_name'], $dest);

        Dokument::create([
            'sifrakor'  => $sifraKor,
            'kategorija'=> $kategorija,
            'naziv'     => $naziv,
            'filename'  => $newName
        ]);

        header("Location: index.php?action=dokumenti");
        exit;
    }


    public function delete()
    {
        $id = $_GET['id'] ?? 0;

        $doc = Dokument::find($id);
        if (!$doc) die("❌ Dokument ne postoji.");

        $role = $_SESSION['user_role'];
        $sifraKor = $_SESSION['SIFRAKOR'];

        // radnik ne smije brisati tuđe
        if ($role === 'RADNIK' && $doc['sifrakor'] != $sifraKor) {
            die("⛔ Ne možete brisati tuđe dokumente.");
        }

        // obriši datoteku
        $path = __DIR__ . '/../../public/uploads/' . $doc['sifrakor'] . '/' . $doc['filename'];
        if (file_exists($path)) unlink($path);

        Dokument::delete($id);

        header("Location: index.php?action=dokumenti");
        exit;
    }
}
