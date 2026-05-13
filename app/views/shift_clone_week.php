<?php
$title = "Kloniraj tjedan smjena";
ob_start();
?>

<h2 class="mb-3">🔁 Kloniraj tjedan</h2>

<form method="post" action="index.php?action=shifts_clone_week" class="card p-4 shadow-sm">

    <div class="row mb-3">
        <div class="col-md-4">
            <label class="form-label">Radnik</label>
            <select name="korisnik" class="form-select" required>
                <?php foreach ($users as $u): ?>
                    <option value="<?= $u['SIFRAKOR'] ?>">
                        <?= htmlspecialchars($u['IME'] . ' ' . $u['PREZIME']) ?> (<?= htmlspecialchars($u['USERNAME']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Iz tjedna (ponedjeljak)</label>
            <input type="date" name="week_source" class="form-control" required>
        </div>

        <div class="col-md-4">
            <label class="form-label">U tjedan (ponedjeljak)</label>
            <input type="date" name="week_target" class="form-control" required>
        </div>
    </div>

    <p class="text-muted">
        Sve smjene odabranog radnika iz izvornog tjedna bit će kopirane u ciljni tjedan.
        Ako već postoji smjena za isti dan, bit će zamijenjena.
    </p>

    <button class="btn btn-primary">Kloniraj</button>
    <a href="index.php?action=shifts" class="btn btn-outline-secondary ms-2">Natrag</a>

</form>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
