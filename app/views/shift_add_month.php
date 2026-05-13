<?php
$title = "Mjesečni uzorak smjena";
ob_start();
?>

<h2 class="mb-3">🗓 Dodaj smjene za cijeli mjesec</h2>

<form method="post" action="index.php?action=shifts_add_month" class="card p-4 shadow-sm">

    <div class="row mb-4">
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
            <label class="form-label">Mjesec</label>
            <input type="month" name="month" class="form-control" value="<?= date('Y-m') ?>" required>
        </div>

        <div class="col-md-4">
            <label class="form-label">Lokacija (opcionalno)</label>
            <input type="text" name="lokacija" class="form-control">
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Tip smjene</label>
        <select name="tip" class="form-select" required>
            <option value="JUTRO">Jutro</option>
            <option value="POPODNE">Popodne</option>
            <option value="NOC">Noć</option>
            <option value="SLOBODAN">Slobodan</option>
        </select>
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
            <label class="form-label">Napomena</label>
            <input type="text" name="napomena" class="form-control">
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label d-block">Dani u tjednu na koje se primjenjuje smjena:</label>
        <?php
        $wd = [
            1 => 'Ponedjeljak',
            2 => 'Utorak',
            3 => 'Srijeda',
            4 => 'Četvrtak',
            5 => 'Petak',
            6 => 'Subota',
            7 => 'Nedjelja'
        ];
        ?>
        <div class="row">
            <?php foreach ($wd as $num => $lbl): ?>
                <div class="col-md-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="weekday[]" value="<?= $num ?>" <?= $num <=5 ? 'checked' : '' ?>>
                        <label class="form-check-label"><?= $lbl ?></label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="form-text">Npr. označi samo 1-5 za radne dane.</div>
    </div>

    <button class="btn btn-primary">Spremi mjesečni raspored</button>
    <a href="index.php?action=shifts" class="btn btn-outline-secondary ms-2">Natrag</a>

</form>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
