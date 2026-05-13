<?php
$title = "Moj profil";
ob_start();
?>

<h2 class="mb-3">👤 Moj profil</h2>

<ul class="list-group" style="max-width:400px;">
    <li class="list-group-item"><b>Ime:</b> <?= $user['IME'] ?></li>
    <li class="list-group-item"><b>Prezime:</b> <?= $user['PREZIME'] ?></li>
    <li class="list-group-item"><b>Korisničko ime:</b> <?= $user['USERNAME'] ?></li>
    <li class="list-group-item"><b>Email:</b> <?= $user['EMAIL'] ?></li>
</ul>

<a href="index.php?action=user_edit_self" class="btn btn-primary mt-4">✏ Uredi profil</a>
<a href="index.php?action=user_qr" class="btn btn-secondary mt-4">📱 Moj QR kod</a>


<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
?>
