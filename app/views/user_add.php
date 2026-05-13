<?php
$title = "Dodaj korisnika";
ob_start();
?>

<h2 class="mb-4">➕ Dodaj korisnika</h2>

<form method="post" action="index.php?action=user_add" class="card p-4 shadow-sm">

    <div class="row mb-3">
        <div class="col">
            <label class="form-label">Šifra korisnika</label>
            <input type="number" name="SIFRAKOR" class="form-control" required>
        </div>
        <div class="col">
            <label class="form-label">Korisničko ime</label>
            <input type="text" name="USERNAME" class="form-control" required>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col">
            <label class="form-label">Ime</label>
            <input type="text" name="IME" class="form-control" required>
        </div>
        <div class="col">
            <label class="form-label">Prezime</label>
            <input type="text" name="PREZIME" class="form-control" required>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="EMAIL" class="form-control">
    </div>

    <div class="mb-3">
        <label class="form-label">Lozinka</label>
        <input type="password" name="password" class="form-control" required>
    </div>

    <div class="row mb-3">
        <div class="col">
            <label class="form-label">Ovlasti</label>
            <select name="ovlasti" class="form-select" id="roleSelect" required>
                <option value="RADNIK">Radnik</option>
                <option value="MANAGER">Manager</option>
                <option value="ADMIN">Admin</option>
            </select>
        </div>

        <div class="col">
            <label class="form-label">Aktivan</label>
            <select name="AKTIVAN" class="form-select">
                <option value="1">DA</option>
                <option value="0">NE</option>
            </select>
        </div>
    </div>

    <!-- Lista radnika prikazuje se samo kad izaberemo MANAGER -->
    <div id="managerWorkersBox" style="display:none;">
        <hr class="my-4">
        <h5>Odaberi radnike koje manager može vidjeti:</h5>

        <?php foreach (User::all() as $w): ?>
            <?php if ($w['ovlasti'] === 'RADNIK'): ?>
                <div class="form-check">
                    <input class="form-check-input"
                           type="checkbox"
                           name="pregled[]"
                           value="<?= $w['IDP'] ?>">
                    <label class="form-check-label">
                        <?= htmlspecialchars($w['IME'] . " " . $w['PREZIME']) ?>
                        (<?= htmlspecialchars($w['USERNAME']) ?>)
                    </label>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <button class="btn btn-success mt-4">Spremi korisnika</button>

</form>

<script>
    const roleSelect = document.getElementById("roleSelect");
    const managerBox = document.getElementById("managerWorkersBox");

    roleSelect.addEventListener("change", () => {
        if (roleSelect.value === "MANAGER") {
            managerBox.style.display = "block";
        } else {
            managerBox.style.display = "none";
        }
    });
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
