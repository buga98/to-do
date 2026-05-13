<?php

require_once __DIR__ . '/../models/User.php';

class AuthController
{
    public function showLogin()
    {
        $error = $_GET['error'] ?? null;
        require __DIR__ . '/../views/login.php';
    }

    public function login()
    {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            header('Location: index.php?action=login&error=Pogrešno korisničko ime ili lozinka');
            exit;
        }

        $user = User::findByUsername($username);

        if (!$user || !password_verify($password, $user['LOZINKA'])) {
            header('Location: index.php?action=login&error=Pogrešno korisničko ime ili lozinka');
            exit;
        }

        // SESSION VARIJABLE
        $_SESSION['user_id']     = $user['IDP'];      // IDP
        $_SESSION['SIFRAKOR']    = $user['SIFRAKOR']; // SIFRAKOR — KLJUČNO
        $_SESSION['username']    = $user['USERNAME'];
        $_SESSION['ime']         = $user['IME'];
        $_SESSION['prezime']     = $user['PREZIME'];
        $_SESSION['user_role']   = $user['ovlasti'];

        // Allowed_users (manager tim)
        if ($user['ovlasti'] === 'MANAGER') {
            $allowed = $user['pregled_korisnika'];
            $_SESSION['allowed_users'] =
                $allowed ? explode(",", $allowed) : [];

            // manager uvijek vidi sebe
            $_SESSION['allowed_users'][] = $user['IDP'];
        }

        // Radnik vidi samo sebe
        if ($user['ovlasti'] === 'RADNIK') {
            $_SESSION['allowed_users'] = [$user['IDP']];
        }

        // Admin ne treba allowed_users
        if ($user['ovlasti'] === 'ADMIN') {
            $_SESSION['allowed_users'] = [];
        }

        header("Location: index.php?action=dashboard");
        exit;
    }

    public function logout()
    {
        session_destroy();
        header("Location: index.php?action=login");
        exit;
    }
}
