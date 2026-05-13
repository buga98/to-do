<?php
$title = "Uredi zapis";
ob_start();

$isNote = ($task['oznaka'] == 4);
?>

<h2 class="mb-4">✏️ Uredi <?= $isNote ? 'bilješku' : 'zadatak' ?></h2>

<div class="card p-4 shadow-sm">

<form method="post" action="index.php?action=task_edit">
    <input type="hidden" name="idp" value="<?= $task['idp'] ?>">

    <!-- DATUM -->
    <div class="mb-3">
        <label class="form-label">Datum</label>
        <input type="date"
               name="datum"
               value="<?= date('Y-m-d', $task['datum']) ?>"
               class="form-control">
    </div>

    <?php if (!$isNote): ?>
    <!-- PARTNER (SAMO ZADATAK) -->
    <div class="mb-3">
        <label class="form-label">Partner</label>
        <input type="text"
               name="partner_naziv"
               value="<?= htmlspecialchars($task['partner_naziv']) ?>"
               class="form-control">
    </div>
    <?php endif; ?>

    <!-- NASLOV -->
    <div class="mb-3">
        <label class="form-label">Naslov</label>
        <input type="text"
               name="opis"
               value="<?= htmlspecialchars($task['opis']) ?>"
               class="form-control">
    </div>

    <!-- OPIS -->
    <div class="mb-3">
        <label class="form-label">Opis</label>
        <textarea name="tekst"
                  rows="4"
                  class="form-control"><?= htmlspecialchars($task['tekst']) ?></textarea>
    </div>

    <?php if (!$isNote): ?>
    <!-- HITNOST (SAMO ZADATAK) -->
    <div class="mb-3">
        <label class="form-label">Hitnost</label>
        <select name="hitnost" class="form-select">
            <option value="">Normalno</option>
            <option value="VAŽNO" <?= $task['hitnost']=='VAŽNO'?'selected':'' ?>>VAŽNO</option>
            <option value="HITNO" <?= $task['hitnost']=='HITNO'?'selected':'' ?>>HITNO</option>
        </select>
    </div>
    <?php endif; ?>

    <button class="btn btn-primary w-100">💾 Spremi promjene</button>
</form>

</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
?>
