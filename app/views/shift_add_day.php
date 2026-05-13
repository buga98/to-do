<?php
$title = "Dnevna smjena";
ob_start();
?>

<h2 class="mb-3">➕ Dodaj dnevnu smjenu</h2>

<form method="post" action="index.php?action=shifts_add_day" class="card p-4 shadow-sm">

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
            <label class="form-label">Datum</label>
            <input type="date" name="datum" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="col-md-4">
            <label class="form-label">Tip smjene</label>
            <select name="tip" class="form-select" required>
                <option value="JUTRO">Jutro</option>
                <option value="POPODNE">Popodne</option>
                <option value="NOC">Noć</option>
                <option value="SLOBODAN">Slobodan dan</option>
            </select>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3">
            <label class="form-label">Početak</label>
            <input type="time" name="start_time" class="form-control" value="07:00" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Kraj</label>
            <input type="time" name="end_time" class="form-control" value="15:00" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Lokacija (opcionalno)</label>
            <input type="text" name="lokacija" class="form-control" placeholder="Npr. Ured, skladište...">
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Napomena</label>
        <textarea name="napomena" rows="2" class="form-control" placeholder="Dodatne informacije..."></textarea>
    </div>

    <button class="btn btn-primary">Spremi smjenu</button>
    <a href="index.php?action=shifts" class="btn btn-outline-secondary ms-2">Natrag</a>
</form>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
