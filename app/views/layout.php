<?php
$config = require __DIR__ . '/../config/config.php';
$baseUrl = $config['base_url'];
?>
<!doctype html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <title><?= $title ?? 'Prijava' ?> - Šihterica</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 CDN -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">

    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
</head>
<body class="bg-body">

<?= $content ?? '' ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $baseUrl ?>/assets/js/app.js"></script>
</body>
</html>
