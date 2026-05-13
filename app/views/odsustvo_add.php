<?php
$title = "Novo odsustvo";
ob_start();
?>

<h2 class="mb-4">➕ Novo odsustvo</h2>

<form method="post"
      action="index.php?action=godišnji_add"
      class="card p-4 shadow-sm"
      style="max-width:520px;">

    <div class="mb-3">
        <label class="form-label">Tip odsustva</label>
        <select name="tip" class="form-select" required>
            <option value="godisnji">Godišnji odmor</option>
            <option value="bolovanje">Bolovanje</option>
            <option value="sluzbeni_put">Službeni put</option>
            <option value="ostalo">Ostalo</option>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Od datuma</label>
        <input type="date" name="datum_od" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Do datuma</label>
        <input type="date" name="datum_do" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Razlog odsustva</label>
        <textarea name="razlog"
                  class="form-control"
                  rows="3"
                  placeholder="Npr. godišnji odmor, privatne obveze..."></textarea>
    </div>

    <div class="d-flex justify-content-between">
        <a href="index.php?action=godišnji"
           class="btn btn-outline-secondary">
            ← Nazad
        </a>

        <button type="submit" class="btn btn-success">
            💾 Spremi
        </button>
    </div>

</form>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
