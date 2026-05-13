<?php

require_once __DIR__ . '/../models/User.php';

class UserController
{
    public function index()
    {
        $search = $_GET['search'] ?? '';
        $role = $_SESSION['user_role'];
        $myId = $_SESSION['user_id'];

        // ADMIN vidi sve + pretraga
        if ($role === 'ADMIN') {
            $users = $search ? User::search($search) : User::all();
        }

        // MANAGER vidi samo svoje korisnike
        elseif ($role === 'MANAGER') {
            $allowed = $_SESSION['allowed_users'] ?? [$myId];

            if ($search) {
                // manager pretražuje SAMO allowed radnike
                $all = User::search($search);
                $users = array_filter($all, function($u) use ($allowed) {
                    return in_array($u['IDP'], $allowed);
                });
            } else {
                $users = User::getByIds($allowed);
            }
        }

        // RADNIK vidi samo sebe
        else {
            $users = User::getByIds([$myId]);
        }

        require __DIR__ . '/../views/users.php';
    }

    public function showAdd()
    {
        if ($_SESSION['user_role'] !== 'ADMIN') {
            die("<h3 style='color:red;'>⛔ Nemate ovlasti.</h3>");
        }

        require __DIR__ . '/../views/user_add.php';
    }

public function add()
{
    if ($_SESSION['user_role'] !== 'ADMIN') {
        die("⛔ Nemate ovlasti.");
    }

    // 1) AUTO QR TOKEN
    $qrToken = bin2hex(random_bytes(16)); // 32 hex = 128-bit

    $data = [
        'SIFRAKOR' => $_POST['SIFRAKOR'],
        'USERNAME' => trim($_POST['USERNAME']),
        'IME' => trim($_POST['IME']),
        'PREZIME' => trim($_POST['PREZIME']),
        'EMAIL' => trim($_POST['EMAIL']),
        'ovlasti' => $_POST['ovlasti'],
        'AKTIVAN' => $_POST['AKTIVAN'],
        'password' => $_POST['password'],
        'qr_token' => $qrToken
    ];

    if ($_POST['ovlasti'] === 'MANAGER') {
        $data['pregled_korisnika'] = !empty($_POST['pregled'])
            ? implode(",", $_POST['pregled'])
            : "";
    } else {
        $data['pregled_korisnika'] = "";
    }

    // 2) SPREMI KORISNIKA — dobij ID korisnika
    $userId = User::create($data);

    // 3) GENERIRAJ QR PNG
    $qrLib = __DIR__ . '/../../public/phpqrcode/qrlib.php';
    if (!file_exists($qrLib)) {
        die("QR library not found at: $qrLib");
    }
    require_once $qrLib;

    // BASE URL IZ CONFIGA
    $config = require __DIR__ . '/../config/config.php';
    $baseUrl = $config['base_url'];

    // URL koji će terminal skenirati:
    $url = $baseUrl . "/index.php?action=qr_scan&token=" . $qrToken;

    // Folder za QR kodove → PRAVILNA PUTANJA
    $dir = __DIR__ . '/../../public/assets/qrcodes/';
    if (!is_dir($dir)) mkdir($dir, 0777, true);

    $filename = $dir . "user_" . $userId . ".png";

    // GENERIRAJ QR KOD
    QRcode::png($url, $filename, 8, 4);


    header("Location: index.php?action=users");
    exit;
}




    public function showEdit()
    {
        $role = $_SESSION['user_role'];
        $myId = $_SESSION['user_id'];

        $id = $_GET['id'];
        $user = User::find($id);

        if (!$user) die("<h3 style='color:red;'>⛔ Korisnik ne postoji.</h3>");

        // ADMIN -> uvijek smije
        if ($role === 'ADMIN') {
            require __DIR__ . '/../views/user_edit.php';
            return;
        }

        // MANAGER -> sebe ili radnike pod sobom
        if ($role === 'MANAGER') {
            $allowed = $_SESSION['allowed_users'] ?? [$myId];

            if (in_array($id, $allowed)) {
                require __DIR__ . '/../views/user_edit.php';
                return;
            }

            die("<h3 style='color:red;'>⛔ Nemate ovlasti uređivati ovog korisnika.</h3>");
        }

        // RADNIK -> samo sebe
        if ($role === 'RADNIK') {
            if ($id == $myId) {
                require __DIR__ . '/../views/user_edit.php';
                return;
            }

            die("<h3 style='color:red;'>⛔ Možete urediti samo svoj profil.</h3>");
        }
    }
    public function selfView()
{
    $id = $_SESSION['user_id'];
    $user = User::find($id);

    $title = "Moj profil";
    ob_start();
    require __DIR__ . '/../views/user_self.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/layout_admin.php';
}


    public function update()
    {
        $id = $_POST['IDP'];
        $role = $_SESSION['user_role'];

        $data = [
            'USERNAME' => trim($_POST['USERNAME']),
            'IME' => trim($_POST['IME']),
            'PREZIME' => trim($_POST['PREZIME']),
            'EMAIL' => trim($_POST['EMAIL']),
            'ovlasti' => $_POST['ovlasti'],
            'AKTIVAN' => $_POST['AKTIVAN'],
        ];

        if (!empty($_POST['password'])) {
            $data['password'] = $_POST['password'];
        }

        // ADMIN -> može mijenjati managerove radnike
        if ($role === 'ADMIN') {
            if ($_POST['ovlasti'] === 'MANAGER') {
                $data['pregled_korisnika'] = !empty($_POST['pregled'])
                    ? implode(",", $_POST['pregled'])
                    : "";
            } else {
                $data['pregled_korisnika'] = "";
            }
        }

        // MANAGER -> NE smije mijenjati pregled_korisnika
        if ($role === 'MANAGER') {
            unset($data['pregled_korisnika']);
            unset($data['ovlasti']); // manager NE smije mijenjati role
        }

        // RADNIK -> NE smije mijenjati ovlasti ni aktivnost
        if ($role === 'RADNIK') {
            unset($data['pregled_korisnika']);
            unset($data['ovlasti']);
            unset($data['AKTIVAN']);
        }

        User::updateUser($id, $data);

        header("Location: index.php?action=users");
        exit;
    }
public function editSelf()
{
    $id = $_SESSION['user_id'];
    $user = User::find($id);

    $title = "Uredi moj profil";
    ob_start();
    require __DIR__ . '/../views/user_edit_self.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/layout_admin.php';
}
public function updateSelf()
{
    $id = $_SESSION['user_id'];

    $data = [
        'USERNAME' => trim($_POST['USERNAME']),
        'IME'      => trim($_POST['IME']),
        'PREZIME'  => trim($_POST['PREZIME']),
        'EMAIL'    => trim($_POST['EMAIL']),
    ];

    if (!empty($_POST['password'])) {
        $data['password'] = $_POST['password'];
    }

    User::updateUser($id, $data);

    header("Location: index.php?action=users_self");
    exit;
}

    public function delete()
    {
        if ($_SESSION['user_role'] !== 'ADMIN') {
            die("<h3 style='color:red;'>⛔ Nemate ovlasti.</h3>");
        }

        $id = $_GET['id'];
        User::delete($id);

        header('Location: index.php?action=users');
        exit;
    }
}
