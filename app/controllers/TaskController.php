<?php

require_once __DIR__ . '/../models/Task.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Notification.php';

class TaskController
{
    public function index()
    {
        $role = $_SESSION['user_role'];
        $mySifraKor = $_SESSION['SIFRAKOR'];
        $myIdp = $_SESSION['user_id'];

        $status = $_GET['status'] ?? 'open';
        $filterUserId = isset($_GET['user']) ? (int)$_GET['user'] : null;

        // --- TEAM ID - Manager
        $teamSifraKor = [];

        if ($role === 'MANAGER') {

            $allowedIdp = $_SESSION['allowed_users'] ?? [];

            if (!empty($allowedIdp)) {
                $radnici = User::getByIds($allowedIdp);

                foreach ($radnici as $r) {
                    if (!empty($r['SIFRAKOR'])) {
                        $teamSifraKor[] = (int)$r['SIFRAKOR'];
                    }
                }
            }
        }

        $tasks = Task::getForUser(
            $role,
            $mySifraKor,
            $teamSifraKor,
            $status,
            $filterUserId
        );

        // admin i manager mogu filtrirati po korisniku
        $allUsers = [];
        if ($role === 'ADMIN' || $role === 'MANAGER') {
            $allUsers = User::all();
        }

        require __DIR__ . '/../views/tasks.php';
    }

    public function showAdd()
    {
        $users = User::all();
        require __DIR__ . '/../views/task_add.php';
    }

public function add()
{
    $mySifraKor = $_SESSION['SIFRAKOR'];

    // novi RB = max + 1
    $pdo = Database::getConnection();
    $rb = (int)$pdo->query("SELECT IFNULL(MAX(rb),0) FROM zanapraviti")->fetchColumn() + 1;

    $datumPlan = strtotime($_POST['datum']) ?: time();

    $vrsta = $_POST['vrsta'] ?? 'task';
    $isNote = ($vrsta === 'note');

    $data = [
        'rb'            => $rb,
        'datum'         => $datumPlan,
        'partner'       => 0,
        'partner_naziv' => trim($_POST['partner_naziv']),
        'opis'          => trim($_POST['opis']),
        'tekst'         => trim($_POST['tekst']),
        'korisnik'      => $isNote ? $mySifraKor : (int)$_POST['korisnik'],
        'zahtjev'       => $mySifraKor,
        'hitnost'       => $isNote ? '' : trim($_POST['hitnost']),
        'oznaka'        => $isNote ? 4 : 0,
    ];

    // ********** SPREMI **********
    $taskId = Task::create($data);

    // ========== NOTIFIKACIJE (SAMO ZA ZADATAK) ==========
    if (!$isNote) {

        $primatelj  = (int)$data['korisnik'];
        $zadavatelj = (int)$data['zahtjev'];
        $opis       = $data['opis'];

        Notification::create($taskId, $primatelj, "Novi zadatak: \"$opis\".");

        $managers = User::getManagersOfUser($primatelj);

        foreach ($managers as $m) {
            if (!empty($m['SIFRAKOR']) && $m['SIFRAKOR'] != $zadavatelj) {
                Notification::create(
                    $taskId,
                    $m['SIFRAKOR'],
                    "Novi zadatak za vaš tim: \"$opis\"."
                );
            }
        }
    }

    header("Location: index.php?action=tasks");
    exit;
}


public function delete()
{
    if (!isset($_SESSION['SIFRAKOR'], $_SESSION['user_role'])) {
        header("Location: index.php?action=login");
        exit;
    }

    $id = (int)($_GET['id'] ?? 0);
    if (!$id) {
        header("Location: index.php?action=tasks");
        exit;
    }

    $task = Task::find($id);
    if (!$task) {
        header("Location: index.php?action=tasks");
        exit;
    }

    $mySifraKor = $_SESSION['SIFRAKOR'];
    $role = $_SESSION['user_role'];

    // PRAVA:
    // - samo autor zadatka
    // - ili ADMIN
    // - i samo ako NIJE izvršen
    $canDelete =
        $task['oznaka'] == 0 &&
        (
            $task['zahtjev'] == $mySifraKor ||
            $role === 'ADMIN'
        );

    if (!$canDelete) {
        header("Location: index.php?action=tasks");
        exit;
    }

    Task::delete($id);

    header("Location: index.php?action=tasks");
    exit;
}


public function showEdit()
{
    $id = (int)$_GET['id'];
    $task = Task::find($id);

    if (!$task) {
        die("Zadatak ne postoji.");
    }

    // ✅ izvršen zadatak se NE SMIJE uređivati
if ((int)$task['oznaka'] === 1) {

    $_SESSION['view_done_task'] = [
        'opis'  => $task['opis'],
        'tekst' => $task['tekst']
    ];

    // 🔥 vrati korisnika tamo odakle je došao
    $back = $_SERVER['HTTP_REFERER'] ?? 'index.php?action=tasks';

    header("Location: " . $back);
    exit;
}



    require __DIR__ . '/../views/task_edit.php';
}


    public function update()
    {
        $id = (int)$_POST['idp'];
        $task = Task::find($id);

        if (!$task) {
            die("Zadatak ne postoji.");
        }

        $datumPlan = strtotime($_POST['datum']) ?: $task['datum'];

        $data = [
            'datum'         => $datumPlan,
            'partner_naziv' => trim($_POST['partner_naziv']),
            'opis'          => trim($_POST['opis']),
            'tekst'         => trim($_POST['tekst']),
            'hitnost'       => trim($_POST['hitnost']),
        ];

        Task::update($id, $data);

        header("Location: index.php?action=tasks");
        exit;
    }

    public function complete()
{
    $id = (int)$_POST['idp'];
    $task = Task::find($id);

    if (!$task) die("Zadatak ne postoji.");

    $izvrsenje = trim($_POST['izvrsenje_tekst']);
    $potroseno = trim($_POST['potroseno_vrijeme']);

    $finisher = $_SESSION['SIFRAKOR'];
    $finisherIme = $_SESSION['ime'] . ' ' . $_SESSION['prezime'];

    Task::markCompleted($id, $izvrsenje, $potroseno);

    // ==== NOTIFIKACIJE ====
    $recipients = [];

    // 1) zadavatelj
    if ($task['zahtjev'] != $finisher) {
        $recipients[] = (int)$task['zahtjev'];
    }

    // 2) manageri izvršitelja
    $managers = User::getManagersOfUser($finisher);

    foreach ($managers as $m) {
        if (!empty($m['SIFRAKOR'])) {
            $recipients[] = (int)$m['SIFRAKOR'];
        }
    }

    // makni duplikate + null
    $recipients = array_filter(array_unique($recipients));

    $tekst = "Zadatak \"{$task['opis']}\" izvršio je {$finisherIme}. Potrošeno: {$potroseno}.";

    foreach ($recipients as $r) {
        Notification::create($id, $r, $tekst);
    }

    header("Location: index.php?action=tasks");
    exit;
}

}
