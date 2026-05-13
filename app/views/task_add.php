<?php
$title = "Novi zadatak";
ob_start();
?>

<h2 class="mb-4">➕ Novi zapis</h2>

<div class="card p-4 shadow-sm">

<form method="post" action="index.php?action=task_add">

    <!-- VRSTA -->
    <div class="mb-3">
        <label class="form-label">Vrsta zapisa</label>
        <div class="btn-group w-100" role="group">
            <input type="radio" class="btn-check" name="vrsta" id="vrsta_zadatak" value="task" checked>
            <label class="btn btn-outline-primary" for="vrsta_zadatak">📌 Zadatak</label>

            <input type="radio" class="btn-check" name="vrsta" id="vrsta_biljeska" value="note">
            <label class="btn btn-outline-warning" for="vrsta_biljeska">🟡 Bilješka</label>
        </div>
    </div>

    <!-- DATUM -->
    <div class="mb-3">
        <label class="form-label">Datum</label>
        <input type="date" name="datum" class="form-control" required>
    </div>

    <!-- PARTNER -->
    <div class="mb-3" id="partnerBox">
        <label class="form-label">Partner</label>
        <input type="text" name="partner_naziv" class="form-control">
    </div>

    <!-- NASLOV -->
    <div class="mb-3">
        <label class="form-label">Naslov</label>
        <input type="text" name="opis" class="form-control" required>
    </div>

    <!-- OPIS -->
    <div class="mb-3">
        <label class="form-label">Opis / tekst</label>
        <textarea name="tekst" class="form-control" rows="4"></textarea>
    </div>

    <!-- HITNOST -->
    <div class="mb-3" id="hitnostBox">
        <label class="form-label">Hitnost</label>
        <select name="hitnost" class="form-select">
            <option value="">Normalno</option>
            <option value="VAŽNO">VAŽNO</option>
            <option value="HITNO">HITNO</option>
        </select>
    </div>

    <!-- KORISNIK -->
    <div class="mb-3" id="korisnikBox">
        <label class="form-label">Zadaj korisniku</label>
        <select name="korisnik" class="form-select" required>
            <option value="">-- odaberi --</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= $u['SIFRAKOR'] ?>">
                    <?= $u['IME'] . " " . $u['PREZIME'] ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <button class="btn btn-success w-100">💾 Spremi</button>

</form>
</div>

<script>
const vrstaZadatak  = document.getElementById('vrsta_zadatak');
const vrstaBiljeska = document.getElementById('vrsta_biljeska');

const partnerBox   = document.getElementById('partnerBox');
const hitnostBox   = document.getElementById('hitnostBox');
const korisnikBox  = document.getElementById('korisnikBox');
const korisnikSel  = korisnikBox.querySelector('select');

function toggleVrsta() {
    if (vrstaBiljeska.checked) {
        partnerBox.style.display  = 'none';
        hitnostBox.style.display  = 'none';
        korisnikBox.style.display = 'none';

        korisnikSel.required = false;
        korisnikSel.value = '';
    } else {
        partnerBox.style.display  = '';
        hitnostBox.style.display  = '';
        korisnikBox.style.display = '';

        korisnikSel.required = true;
    }
}

vrstaZadatak.addEventListener('change', toggleVrsta);
vrstaBiljeska.addEventListener('change', toggleVrsta);
toggleVrsta();
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
?>
