<?php
$title = "Korisnici";
ob_start();
?>

<style>
/* LISTA KARTICA */
.user-card {
    background: white;
    padding: 18px 20px;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    margin-bottom: 14px;
    transition: 0.2s;
    cursor: pointer;
}

.user-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 14px rgba(0,0,0,0.15);
}

/* IME I PREZIME */
.user-name {
    font-size: 20px;
    font-weight: 600;
    margin: 0;
}

/* ROLE I USERNAME */
.user-sub {
    font-size: 14px;
    color: #64748b;
    margin-top: 2px;
}

.add-btn {
    border-radius: 10px;
    padding: 10px 16px;
}
</style>

<div class="container">

    <h2 class="mb-3">👥 Korisnici</h2>

    <?php if ($role === 'ADMIN' || $role === 'MANAGER'): ?>
        <a href="index.php?action=user_add" class="btn btn-success mb-3 d-none d-lg-inline-flex">
            ➕ Dodaj korisnika
        </a>
    <?php endif; ?>

    <?php foreach ($users as $u): ?>
        <div class="user-card"
             onclick="window.location='index.php?action=user_edit&id=<?= $u['IDP'] ?>'">

            <div class="user-name"><?= htmlspecialchars($u['IME'].' '.$u['PREZIME']) ?></div>

            <div class="user-sub">
                <?= htmlspecialchars($u['ovlasti']) ?> 
                • (<?= htmlspecialchars($u['USERNAME']) ?>)
            </div>

        </div>
    <?php endforeach; ?>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../views/layout_admin.php';
?>
