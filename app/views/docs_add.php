<div class="container-fluid px-3 px-md-4">

    <h2 class="mb-4">➕ Dodaj dokument</h2>

    <form method="post"
          action="index.php?action=dokumenti_store"
          enctype="multipart/form-data"
          class="card shadow-sm p-3 p-md-4"
          style="max-width:520px;margin:auto;">

        <!-- KATEGORIJA -->
        <div class="mb-3">
            <label class="form-label">Kategorija</label>
            <select name="kategorija" class="form-select" required>
                <option value="osobni">Osobni dokumenti</option>
                <option value="ugovori">Ugovori</option>
                <option value="ostalo">Ostalo</option>
            </select>
        </div>

        <!-- NAZIV -->
        <div class="mb-3">
            <label class="form-label">Naziv dokumenta</label>
            <input type="text"
                   name="naziv"
                   class="form-control"
                   placeholder="Npr. Ugovor o radu"
                   required>
        </div>

        <!-- FILE -->
        <div class="mb-4">
            <label class="form-label">Datoteka</label>
            <input type="file"
                   name="file"
                   class="form-control"
                   required>
            <div class="form-text">
                Dozvoljeni formati: PDF, JPG, PNG
            </div>
        </div>

        <!-- ACTIONS -->
        <div class="d-flex justify-content-between align-items-center">
            <a href="index.php?action=dokumenti"
               class="btn btn-outline-secondary">
                ← Nazad
            </a>

            <button class="btn btn-success px-4">
                💾 Spremi
            </button>
        </div>

    </form>

</div>
