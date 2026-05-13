<?php
$title = "Tjedni raspored";
ob_start();
?>

<h2 class="mb-3">📅 Dodaj smjene za tjedan</h2>

<form method="post" action="index.php?action=shifts_add_week" class="card p-4 shadow-sm">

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
            <label class="form-label">Tjedan (ponedjeljak)</label>
            <input type="date" name="week_start" class="form-control" value="<?= date('Y-m-d') ?>" required>
            <div class="form-text">Odaberi datum ponedjeljka tjedna.</div>
        </div>

        <div class="col-md-4">
            <label class="form-label">Lokacija (opcionalno)</label>
            <input class="form-control" type="text" name="lokacija">
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Napomena (za cijeli tjedan)</label>
        <textarea name="napomena" class="form-control" rows="2"></textarea>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Dan</th>
                    <th>Tip smjene</th>
                    <th>Početak</th>
                    <th>Kraj</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $dni = [
                    'mon' => 'Ponedjeljak',
                    'tue' => 'Utorak',
                    'wed' => 'Srijeda',
                    'thu' => 'Četvrtak',
                    'fri' => 'Petak',
                    'sat' => 'Subota',
                    'sun' => 'Nedjelja',
                ];
                foreach ($dni as $k => $lbl): ?>
                    <tr>
                        <td><?= $lbl ?></td>
                        <td>
                            <select name="tip_<?= $k ?>" class="form-select">
                                <option value="">(nema smjene)</option>
                                <option value="JUTRO">Jutro</option>
                                <option value="POPODNE">Popodne</option>
                                <option value="NOC">Noć</option>
                                <option value="SLOBODAN">Slobodan</option>
                            </select>
                        </td>
                        <td><input type="time" name="start_<?= $k ?>" class="form-control" value="07:00"></td>
                        <td><input type="time" name="end_<?= $k ?>" class="form-control" value="15:00"></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <button class="btn btn-primary">Spremi tjedni raspored</button>
    <a href="index.php?action=shifts" class="btn btn-outline-secondary ms-2">Natrag</a>

</form>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
