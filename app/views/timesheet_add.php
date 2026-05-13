<?php
$title = "Dodaj evidenciju";
ob_start();

$role = $_SESSION['user_role'];
?>

<div class="container mt-3">
    <h2>➕ Ručni unos evidencije</h2>

    <form method="post" action="index.php?action=timesheet_add" class="card p-3 shadow-sm">

        <?php if ($role !== 'RADNIK'): ?>
            <div class="mb-3">
                <label class="form-label">Korisnik</label>
                <select name="sifrakor" class="form-select" required>
                    <option value="">Odaberi...</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u['SIFRAKOR'] ?>">
                            <?= htmlspecialchars($u['IME'] . ' ' . $u['PREZIME']) ?>
                            (<?= htmlspecialchars($u['USERNAME']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php else: ?>
            <p>
                <strong>Korisnik:</strong>
                <?= htmlspecialchars($_SESSION['ime'].' '.$_SESSION['prezime']) ?>
            </p>
        <?php endif; ?>

        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">Datum</label>
                <input type="date" name="datum" class="form-control"
                       value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Vrijeme od (ulaz)</label>
                <input type="time" name="vrijeme_od" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Vrijeme do (izlaz)</label>
                <input type="time" name="vrijeme_do" class="form-control">
                <div class="form-text">
                    Može ostati prazno ako je radnik još uvijek na poslu.
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-3">
                <label class="form-label">Pauza (min)</label>
                <input type="number" name="pauza_min" class="form-control" value="0" min="0">
            </div>
            <div class="col-md-3">
                <label class="form-label">Tip dana</label>
                <select name="tip_dana" class="form-select">
                    <option value="radni">Radni</option>
                    <option value="nedjelja">Nedjelja</option>
                    <option value="praznik">Praznik</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Vrsta smjene</label>
                <select name="vrsta_smjene" class="form-select">
                    <option value="">-</option>
                    <option value="jutarnja">Jutarnja</option>
                    <option value="popodnevna">Popodnevna</option>
                    <option value="nocna">Noćna</option>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Bilješka</label>
            <textarea name="biljeska" rows="3" class="form-control"></textarea>
        </div>

        <button class="btn btn-success">Spremi</button>
    </form>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
