<div class="container text-center">

    <h2 class="mb-4">📱 Moj QR kod</h2>

    <div style="background:white; padding:20px; border-radius:12px; display:inline-block;">
        <img src="<?= $baseUrl ?>/assets/qrcodes/user_<?= $_SESSION['user_id'] ?>.png"
             alt="QR kod"
             style="width:90%; max-width:350px;">
    </div>

    <div class="mt-4">
        <a class="btn btn-primary"
           download="qr_kod_<?= $_SESSION['user_id'] ?>.png"
           href="<?= $baseUrl ?>/assets/qrcodes/user_<?= $_SESSION['user_id'] ?>.png">
           💾 Preuzmi sliku
        </a>

        <a class="btn btn-secondary"
           href="index.php?action=user_qr_pdf">
           📄 Preuzmi PDF karticu
        </a>
    </div>

</div>
