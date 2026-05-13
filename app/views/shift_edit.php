<?php
// očekuje: $shift, $users, $types
?>
<h2 class="mb-3">✏️ Uredi smjenu</h2>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" action="index.php?action=shift_edit" class="row g-3">

            <input type="hidden" name="idp" value="<?= $shift['idp'] ?>">

            <!-- KORISNIK -->
            <div class="col-md-4">
                <label class="form-label">Korisnik</label>
                <select name="sifrakor" class="form-select" required>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u['SIFRAKOR'] ?>"
                            <?= ((int)$u['SIFRAKOR'] === (int)$shift['sifrakor']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['IME'].' '.$u['PREZIME']) ?>
                            (<?= htmlspecialchars($u['USERNAME']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- DATUM -->
            <div class="col-md-4">
                <label class="form-label">Datum</label>
                <input type="date"
                       name="datum"
                       class="form-control"
                       value="<?= htmlspecialchars($shift['datum']) ?>"
                       required>
            </div>

            <!-- TIP SMJENE (IZ BAZE) -->
            <div class="col-md-4">
                <label class="form-label">Tip smjene</label>
                <select name="shift_type_id" class="form-select" required>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= $t['id'] ?>"
                            <?= ($t['oznaka'] === $shift['tip']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['oznaka']) ?> – <?= htmlspecialchars($t['naziv']) ?>
                            (<?= substr($t['vrijeme_od'],0,5) ?>–<?= substr($t['vrijeme_do'],0,5) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- STATUS -->
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="PLAN"       <?= $shift['status']==='PLAN'?'selected':'' ?>>Plan</option>
                    <option value="POTVRĐENO"  <?= $shift['status']==='POTVRĐENO'?'selected':'' ?>>Potvrđeno</option>
                    <option value="ODRAĐENO"   <?= $shift['status']==='ODRAĐENO'?'selected':'' ?>>Odrađeno</option>
                    <option value="OTKAZANO"   <?= $shift['status']==='OTKAZANO'?'selected':'' ?>>Otkazano</option>
                </select>
            </div>

            <!-- NAPOMENA -->
            <div class="col-md-8">
                <label class="form-label">Napomena</label>
                <input type="text"
                       name="napomena"
                       class="form-control"
                       value="<?= htmlspecialchars($shift['napomena'] ?? '') ?>"
                       placeholder="npr. slobodan dan, zamjena, teren…">
            </div>

            <!-- ACTIONS -->
            <div class="col-12 text-end mt-3">
                <button class="btn btn-primary">💾 Spremi</button>
                <a href="index.php?action=shifts"
                   class="btn btn-outline-secondary ms-2">Natrag</a>
            </div>

        </form>
    </div>
</div>
