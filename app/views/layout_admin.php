<?php
if (!isset($_SESSION)) session_start();
require_once __DIR__ . '/../models/Module.php';

if (!isset($_SESSION['modules'])) {
    $_SESSION['modules'] = Module::getActiveModules();
}
if (!function_exists('moduleEnabled')) {
    function moduleEnabled($name) {
        return in_array($name, $_SESSION['modules']);
    }
}



$config = require __DIR__ . '/../config/config.php';
$baseUrl = $config['base_url'];

$role = $_SESSION['user_role'] ?? null;

// Load Notification model
require_once __DIR__ . '/../models/Notification.php';

$unreadCount = 0;
if (isset($_SESSION['SIFRAKOR'])) {
    $unreadCount = Notification::countUnread($_SESSION['SIFRAKOR']);
}
?>
<!doctype html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <title><?= $title ?? 'Naziv firme' ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>/public/css/style.css">

    <style>
        body { background: #f1f5f9; }

        .sidebar {
            width: 260px;
            background: #0f172a;
            color: white;
            height: 100vh;
            position: fixed;
            left: 0; top: 0;
            padding-top: 60px;
            transform: translateX(-100%);
            transition: 0.3s;
            z-index: 1000;
        }

        .sidebar.show { transform: translateX(0); }

        .sidebar a {
            padding: 12px 20px;
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 1rem;
        }

        .sidebar a:hover {
            background: #1e293b;
            color: white;
        }

        .navbar {
            background: #1e293b !important;
        }

        .navbar-brand { color:white !important; }

        .content {
            margin-left: 0;
            padding: 20px;
            margin-top: 60px;
        }

        @media (min-width: 992px) {
            .sidebar { transform:none; }
            .content { margin-left:260px; }
        }

        #notifPopup {
            position: fixed;
            top: 85px;
            right: 20px;
            background: #0284c7;
            color: white;
            padding: 15px 20px;
            border-radius: 15px;
            max-width: 320px;
            display: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.28);
            z-index: 2000;
            cursor: pointer;
            font-size: 15px;
        }
    </style>
   <link rel="manifest" href="<?= $baseUrl ?>/manifest.json">
<meta name="theme-color" content="#0f172a">

<!-- iOS support -->
<link rel="apple-touch-icon" sizes="160x160" href="<?= $baseUrl ?>/icons/icon-180.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="red">

</head>

<body>

<nav class="navbar navbar-dark fixed-top shadow">
    <div class="container-fluid">
        <button class="navbar-toggler border-0" type="button" id="menuBtn">☰</button>
        <a class="navbar-brand ms-2">Šihterica</a>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="<?= $baseUrl ?>/index.php?action=logout" class="btn btn-danger btn-sm">
                Odjava
            </a>
        <?php endif; ?>
    </div>
</nav>

<div id="notifPopup"></div>

<!-- Sidebar -->
<div id="sidebar" class="sidebar">

<?php if (isset($_SESSION['user_id'])): ?>
    
    <?php if (moduleEnabled('dashboard')): ?>
    <a href="<?= $baseUrl ?>/index.php?action=dashboard">📊 Dashboard</a>
    <?php endif; ?>

    <?php if ($role === 'ADMIN' || $role === 'MANAGER'): ?>
        <a href="<?= $baseUrl ?>/index.php?action=users">👥 Korisnici</a>
        <?php else: ?>
        <a href="<?= $baseUrl ?>/index.php?action=users_self">👤 Moj profil</a>
    <?php endif; ?>

    <?php if (moduleEnabled('dokumenti')): ?>
    <?php if ($role === 'ADMIN' || $role === 'MANAGER'): ?>
        <a href="<?= $baseUrl ?>/index.php?action=dokumenti">📄 Dokumentacija</a>
    <?php else: ?>
        <a href="<?= $baseUrl ?>/index.php?action=dokumenti">📄 Moji dokumenti</a>
    <?php endif; ?>
    <?php endif; ?>
    <?php if (moduleEnabled('zadaci')): ?>
    <a href="<?= $baseUrl ?>/index.php?action=tasks">📌 Zadaci
        <?php if ($unreadCount > 0): ?>
            <span style="background:red;color:white;padding:2px 7px;border-radius:10px;font-size:12px;">
                <?= $unreadCount ?>
            </span>
        <?php endif; ?>
    </a>
    <?php endif; ?>

    <?php if (moduleEnabled('smjene')): ?>
    <a href="<?= $baseUrl ?>/index.php?action=shifts">🕒 Smjene</a>
    <?php endif; ?>
    <?php if (moduleEnabled('evidencija')): ?>
    <a href="<?= $baseUrl ?>/index.php?action=timesheet">🗂 Evidencija</a>
    <a href="<?= $baseUrl ?>/index.php?action=user_qr">📱 Moj QR kod</a>
    <?php endif; ?>
    <?php if (moduleEnabled('godisnji')): ?>
    <a href="<?= $baseUrl ?>/index.php?action=godišnji">🌴 Godišnji odmor</a>
    <?php endif; ?>
    <a href="<?= $baseUrl ?>/index.php?action=logout">🚪 Odjava</a>
    <a id="installPwaSidebar">📲 Instaliraj aplikaciju na mobitel</a>

<?php endif; ?>

</div>

<!-- Content -->
<div class="content">
    <?= $content ?? '' ?>
</div>
<?php $action = $_GET['action'] ?? ''; ?>


<?php if ($action === 'dokumenti'): ?>
<a href="<?= $baseUrl ?>/index.php?action=dokumenti_add"
   class="fab-doc d-lg-none"
   aria-label="Dodaj dokument"
   style="
        position: fixed;
        right: 30px;
        bottom: 30px;
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: #22c55e;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 45px;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(0,0,0,.35);
        z-index: 9999;
   ">
    +
</a>
<?php endif; ?>
<?php if ($action === 'godišnji'): ?>
<a href="<?= $baseUrl ?>/index.php?action=godišnji_add"
   class="fab-doc d-lg-none"
   aria-label="Novo odsustvo"
   style="
        position: fixed;
        right: 30px;
        bottom: 30px;
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: #22c55e; /* zeleno za odsustva */
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 45px;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(0,0,0,.35);
        z-index: 9999;
   ">
    +
</a>
<?php endif; ?>
<?php if ($action === 'users'): ?>
    <a href="<?= $baseUrl ?>/index.php?action=user_add"
       class="fab-doc d-lg-none"
       aria-label="Dodaj korisnika"
       style="
        position: fixed;
        right: 30px;
        bottom: 30px;
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: #22c55e; /* zeleno za odsustva */
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 45px;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(0,0,0,.35);
        z-index: 9999;
   ">
        +
    </a>
<?php endif; ?>
<?php if ($action === 'tasks'): ?>
    <a href="<?= $baseUrl ?>/index.php?action=task_add"
       class="fab-doc d-lg-none"
       aria-label="Dodaj zadatak"
       style="
        position: fixed;
        right: 30px;
        bottom: 30px;
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: #22c55e; /* zeleno za odsustva */
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 45px;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(0,0,0,.35);
        z-index: 9999;
   ">
        +
    </a>
<?php endif; ?>
<?php if (
    $action === 'shifts'
    && in_array($_SESSION['user_role'] ?? null, ['ADMIN','MANAGER'])
): ?>
    <a href="<?= $baseUrl ?>/index.php?action=shift_add"
       class="fab-doc d-lg-none"
       aria-label="Dodaj smjenu"
       style="
        position: fixed;
        right: 30px;
        bottom: 30px;
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: #22c55e;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 45px;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(0,0,0,.35);
        z-index: 9999;
       ">
        +
    </a>
<?php endif; ?>


<script src="bootstrap.bundle.min.js"></script>
<script>
// Sidebar toggle
document.getElementById("menuBtn").addEventListener("click", () => {
    document.getElementById("sidebar").classList.toggle("show");
});

// Autorefresh notifications
setInterval(checkNotifications, 8000);

function checkNotifications() {
    fetch("<?= $baseUrl ?>/index.php?action=notifications_check")
        .then(r => r.json())
        .then(d => {
            if (d.new) { showNotification(d.text, d.id); }
        });
}

function showNotification(text, id) {
    let pop = document.getElementById("notifPopup");
    pop.innerHTML = text;
    pop.style.display = "block";

    pop.onclick = () => markRead(id);

    setTimeout(() => pop.style.display = "none", 8000);
}

function markRead(id) {
    fetch("<?= $baseUrl ?>/index.php?action=notifications_read&id=" + id);
    document.getElementById("notifPopup").style.display = "none";
}

</script>
<script>
let deferredPrompt = null;
const installBtn = document.getElementById("installPwaSidebar");

function isIOS() {
  return /iphone|ipad|ipod/i.test(navigator.userAgent);
}

function isAndroid() {
  return /android/i.test(navigator.userAgent);
}

function isStandalone() {
  return window.matchMedia("(display-mode: standalone)").matches
      || window.navigator.standalone === true;
}

// Ako je već instalirano – sakrij
if (isStandalone() && installBtn) {
  installBtn.style.display = "none";
}

// ANDROID – browser javlja da je instalacija moguća
window.addEventListener("beforeinstallprompt", (e) => {
  e.preventDefault();
  deferredPrompt = e;

  if (installBtn && isAndroid()) {
    installBtn.textContent = "📲 Instaliraj aplikaciju";
    installBtn.style.display = "block";
  }
});

// Klik na sidebar gumb
if (installBtn) {
  installBtn.addEventListener("click", async () => {

    // iOS – pokaži upute
    if (isIOS()) {
      alert(
        "Instalacija na iOS:\n\n" +
        "1. Klikni na postavke (⚙️)\n" +
        "2. Klikni na 'Podijeli' (📤)\n" +
        "3. Klikni na 'Više' (• • •)\n" +
        "4. Odaberi 'Dodaj na početni zaslon (➕)'\n" +
        "5. Potvrdi instalaciju aplikacije (✔️)"
      );
      return;
    }

    // Android – pokreni prompt
    if (deferredPrompt) {
      deferredPrompt.prompt();
      await deferredPrompt.userChoice;
      deferredPrompt = null;
    }
  });
}

// Nakon instalacije (Android)
window.addEventListener("appinstalled", () => {
  if (installBtn) installBtn.style.display = "none";
});
</script>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.VAPID_PUBLIC_KEY = "BP4d9k6m0q1n0sQ5F2zY8u4bC6r1Yk7kQb9p0kGZQw5k8X7n2pYQZs0Y8Qb1r3u5G6m9pKx2cZJkA";
</script>

<script>
(async () => {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        console.log("Push nije podržan");
        return;
    }

    // registracija service workera (ako već nije)
    const reg = await navigator.serviceWorker.ready;

    // pitaj dozvolu
    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        console.log("Push dozvola odbijena");
        return;
    }

    // provjeri postoji li već subscription
    let sub = await reg.pushManager.getSubscription();

    if (!sub) {
        sub = await reg.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: 'TU_VAPID_PUBLIC_KEY'
        });
    }

    // pošalji serveru (VEŽE SE ZA USER_ID IZ SESSIONA)
    await fetch("<?= $baseUrl ?>/index.php?action=push_subscribe", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(sub)
    });

    console.log("Push subscription aktivan");
})();
</script>

</body>
</html>
