<?php
$title = "Uredi evidenciju";
ob_start();

$role = $_SESSION['user_role'];
?>

<div class="container mt-3">
    <h2>✏️ Uredi evidenciju</h2>

    <form method="post" action="index.php?action=timesheet_edit" class="card p-3 shadow-sm">
        <input type="hidden" name="idp" value="<?= (int)$row['idp'] ?>">

        <?php if ($role !== 'RADNIK'): ?>
            <div class="mb-3">
                <label class="form-label">Korisnik</label>
                <select name="sifrakor" class="form-select" required>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u['SIFRAKOR'] ?>"
                            <?= ($u['SIFRAKOR'] == $row['sifrakor']) ? 'selected' : '' ?>>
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
                       value="<?= htmlspecialchars($row['datum']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Vrijeme od (ulaz)</label>
                <input type="time" name="vrijeme_od" class="form-control"
                       value="<?= $row['vrijeme_od'] ? substr($row['vrijeme_od'],0,5) : '' ?>"
                       required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Vrijeme do (izlaz)</label>
                <input type="time" name="vrijeme_do" class="form-control"
                       value="<?= $row['vrijeme_do'] ? substr($row['vrijeme_do'],0,5) : '' ?>">
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-3">
                <label class="form-label">Pauza (min)</label>
                <input type="number" name="pauza_min" class="form-control"
                       value="<?= (int)$row['pauza_min'] ?>" min="0">
            </div>
            <div class="col-md-3">
                <label class="form-label">Tip dana</label>
                <select name="tip_dana" class="form-select">
                    <?php
                    $tip = $row['tip_dana'] ?? 'radni';
                    ?>
                    <option value="radni"    <?= $tip==='radni' ? 'selected' : '' ?>>Radni</option>
                    <option value="nedjelja" <?= $tip==='nedjelja' ? 'selected' : '' ?>>Nedjelja</option>
                    <option value="praznik"  <?= $tip==='praznik' ? 'selected' : '' ?>>Praznik</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Vrsta smjene</label>
                <?php $vs = $row['vrsta_smjene'] ?? ''; ?>
                <select name="vrsta_smjene" class="form-select">
                    <option value=""          <?= $vs==='' ? 'selected' : '' ?>>-</option>
                    <option value="jutarnja"  <?= $vs==='jutarnja' ? 'selected' : '' ?>>Jutarnja</option>
                    <option value="popodnevna"<?= $vs==='popodnevna' ? 'selected' : '' ?>>Popodnevna</option>
                    <option value="nocna"     <?= $vs==='nocna' ? 'selected' : '' ?>>Noćna</option>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Bilješka</label>
            <textarea name="biljeska" rows="3" class="form-control"><?= htmlspecialchars($row['biljeska'] ?? '') ?></textarea>
        </div>

        <button class="btn btn-primary">Spremi promjene</button>
    </form>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
