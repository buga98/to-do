<?php
// očekuje: $users, $types, $role
?>

<h2 class="mb-3">➕ Dodaj smjene</h2>

<div class="card shadow-sm">
    <div class="card-body">

        <form method="post" action="index.php?action=shift_add" class="row g-3">

            <!-- KORISNIK -->
            <div class="col-md-4">
                <label class="form-label">Korisnik</label>
                <select name="sifrakor" class="form-select" required>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u['SIFRAKOR'] ?>">
                            <?= htmlspecialchars($u['IME'].' '.$u['PREZIME']) ?>
                            (<?= htmlspecialchars($u['USERNAME']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- TIP SMJENE -->
            <div class="col-md-4">
                <label class="form-label d-flex justify-content-between align-items-center">
                    <span>Tip smjene</span>

                    <?php if ($role === 'ADMIN'): ?>
                        <button type="button"
                                class="btn btn-sm btn-outline-secondary"
                                data-bs-toggle="modal"
                                data-bs-target="#shiftTypesModal"
                                title="Upravljanje tipovima">
                            ⚙️
                        </button>
                    <?php endif; ?>
                </label>

                <select name="shift_type_id" class="form-select" required>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= $t['id'] ?>">
                            <?= htmlspecialchars($t['oznaka']) ?> –
                            <?= htmlspecialchars($t['naziv']) ?>
                            (<?= substr($t['vrijeme_od'],0,5) ?>–<?= substr($t['vrijeme_do'],0,5) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- STATUS -->
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="PLAN">Plan</option>
                    <option value="POTVRDJENO">Potvrđeno</option>
                    <option value="ODRAĐENO">Odrađeno</option>
                    <option value="OTKAZANO">Otkazano</option>
                </select>
            </div>

            <!-- VRIJEME -->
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
                <input type="text" name="napomena" class="form-control"
                       placeholder="npr. teren, zamjena, ...">
            </div>

            <hr class="mt-3">

            <!-- NAČIN DODAVANJA -->
            <div class="col-12">
                <label class="form-label">Način dodavanja</label>
            </div>

            <div class="col-md-4">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="mode" id="mode1" value="single" checked>
                    <label class="form-check-label" for="mode1">Samo jedan dan</label>
                </div>
                <input type="date" name="datum" class="form-control mt-2" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="col-md-8">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="mode" id="mode2" value="range">
                    <label class="form-check-label" for="mode2">
                        Raspon datuma (tjedan / mjesec / custom)
                    </label>
                </div>

                <div class="row mt-2">
                    <div class="col-md-4">
                        <label class="form-label">Od</label>
                        <input type="date" name="date_from" id="date_from" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Do</label>
                        <input type="date" name="date_to" id="date_to" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                    onclick="setWeekRange()">Ovaj tjedan</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                    onclick="setMonthRange()">Ovaj mjesec</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SUBMIT -->
            <div class="col-12 text-end mt-3">
                <button class="btn btn-primary">Spremi smjene</button>
            </div>

        </form>
    </div>
</div>

<?php if ($role === 'ADMIN'): ?>
<!-- =========================
     MODAL: TIPOVI SMJENA
========================= -->
<div class="modal fade" id="shiftTypesModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title">⚙️ Tipovi smjena</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">

        <!-- LISTA -->
        <table class="table table-sm align-middle">
            <thead>
            <tr>
                <th>Oznaka</th>
                <th>Naziv</th>
                <th>Vrijeme</th>
                <th>Boja</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($types as $t): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($t['oznaka']) ?></strong></td>
                    <td><?= htmlspecialchars($t['naziv']) ?></td>
                    <td><?= substr($t['vrijeme_od'],0,5) ?>–<?= substr($t['vrijeme_do'],0,5) ?></td>
                    <td>
                        <span style="display:inline-block;width:18px;height:18px;
                                     border-radius:4px;background:<?= $t['boja'] ?>"></span>
                    </td>
                    <td class="text-end">
                        <form method="post"
                              action="index.php?action=shift_type_delete"
                              onsubmit="return confirm('Obrisati tip smjene?')">
                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger">🗑</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <hr>

        <!-- DODAVANJE -->
        <h6 class="mt-3">➕ Novi tip smjene</h6>

        <form method="post" action="index.php?action=shift_type_add" class="row g-2 mt-2">
            <div class="col-md-2">
                <input type="text" name="oznaka" class="form-control" placeholder="A" required>
            </div>
            <div class="col-md-4">
                <input type="text" name="naziv" class="form-control" placeholder="Jutarnja" required>
            </div>
            <div class="col-md-2">
                <input type="time" name="vrijeme_od" class="form-control" required>
            </div>
            <div class="col-md-2">
                <input type="time" name="vrijeme_do" class="form-control" required>
            </div>
            <div class="col-md-2">
                <input type="color" name="boja" class="form-control form-control-color">
            </div>
            <div class="col-12 text-end">
                <button class="btn btn-primary btn-sm">Spremi</button>
            </div>
        </form>

      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
function setWeekRange() {
    const d = new Date();
    const day = d.getDay();
    const diff = (day === 0 ? -6 : 1 - day);
    const monday = new Date(d);
    monday.setDate(d.getDate() + diff);
    const sunday = new Date(monday);
    sunday.setDate(monday.getDate() + 6);

    date_from.value = monday.toISOString().substring(0,10);
    date_to.value   = sunday.toISOString().substring(0,10);
}

function setMonthRange() {
    const d = new Date();
    date_from.value = new Date(d.getFullYear(), d.getMonth(), 1).toISOString().substring(0,10);
    date_to.value   = new Date(d.getFullYear(), d.getMonth()+1, 0).toISOString().substring(0,10);
}
</script>
