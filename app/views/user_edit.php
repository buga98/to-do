<?php
$title = "Uredi korisnika";
ob_start();
?>

<style>
.card-edit {
    background: white;
    padding: 20px;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.delete-btn {
    background: #ef4444;
    color: white;
    border: none;
    padding: 10px 14px;
    border-radius: 10px;
    margin-top: 25px;
}

.delete-btn:hover {
    background: #dc2626;
}
</style>

<h2 class="mb-4">✏️ Uredi korisnika</h2>

<form method="post" action="index.php?action=user_edit" class="card-edit">

    <input type="hidden" name="IDP" value="<?= $user['IDP'] ?>">

    <div class="row mb-3">
        <div class="col">
            <label class="form-label">Korisničko ime</label>
            <input type="text" name="USERNAME" class="form-control"
                   value="<?= htmlspecialchars($user['USERNAME']) ?>" required>
        </div>

        <div class="col">
            <label class="form-label">Email</label>
            <input type="email" name="EMAIL" class="form-control"
                   value="<?= htmlspecialchars($user['EMAIL']) ?>">
        </div>
    </div>

    <div class="row mb-3">
        <div class="col">
            <label class="form-label">Ime</label>
            <input type="text" name="IME" class="form-control"
                   value="<?= htmlspecialchars($user['IME']) ?>" required>
        </div>

        <div class="col">
            <label class="form-label">Prezime</label>
            <input type="text" name="PREZIME" class="form-control"
                   value="<?= htmlspecialchars($user['PREZIME']) ?>" required>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Nova lozinka (opcionalno)</label>
        <input type="password" name="password" class="form-control">
    </div>

    <!-- Role / Aktivnost -->
    <div class="row mb-3">
        <div class="col">

            <?php if ($role === 'ADMIN'): ?>
                <label class="form-label">Ovlasti</label>
                <select name="ovlasti" class="form-select">
                    <option value="ADMIN" <?= $user['ovlasti']=='ADMIN'?'selected':'' ?>>ADMIN</option>
                    <option value="MANAGER" <?= $user['ovlasti']=='MANAGER'?'selected':'' ?>>MANAGER</option>
                    <option value="RADNIK" <?= $user['ovlasti']=='RADNIK'?'selected':'' ?>>RADNIK</option>
                </select>
            <?php else: ?>
                <input type="hidden" name="ovlasti" value="<?= $user['ovlasti'] ?>">
            <?php endif; ?>

        </div>

        <div class="col">
            <label class="form-label">Aktivan</label>
            <select name="AKTIVAN" class="form-select">
                <option value="1" <?= $user['AKTIVAN']==1?'selected':'' ?>>DA</option>
                <option value="0" <?= $user['AKTIVAN']==0?'selected':'' ?>>NE</option>
            </select>
        </div>
    </div>

    <!-- Manager lista -->
    <?php if ($role === 'ADMIN' && $user['ovlasti'] === 'MANAGER'): ?>

        <hr class="my-4">

        <h5>Radnici ovog managera:</h5>

        <?php
        $allWorkers = User::all();
        $selected = explode(',', $user['pregled_korisnika']);
        ?>

        <?php foreach ($allWorkers as $w): ?>
            <?php if ($w['ovlasti'] === 'RADNIK'): ?>
                <div class="form-check">
                    <input class="form-check-input"
                        type="checkbox"
                        name="pregled[]"
                        value="<?= $w['IDP'] ?>"
                        <?= in_array($w['IDP'], $selected) ? "checked" : "" ?>>
                    <label class="form-check-label">
                        <?= htmlspecialchars($w['IME']." ".$w['PREZIME']) ?>
                        (<?= $w['USERNAME'] ?>)
                    </label>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

    <?php endif; ?>

    <button class="btn btn-primary mt-4">💾 Spremi</button>

    <?php if ($_SESSION['user_role'] === 'ADMIN'): ?>
        <a href="index.php?action=user_delete&id=<?= $user['IDP'] ?>"
           onclick="return confirm('Obrisati korisnika?')"
           class="btn btn-danger mt-4">
            ❌ Obriši korisnika
        </a>
    <?php endif; ?>

</form>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
?>
