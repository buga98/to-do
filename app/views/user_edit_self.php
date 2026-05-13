<div class="container" style="max-width:500px;">
    <h2>✏ Uredi moj profil</h2>

    <form method="post" action="index.php?action=user_update_self">
        <input type="hidden" name="IDP" value="<?= $user['IDP'] ?>">

        <label class="form-label">Ime</label>
        <input name="IME" class="form-control" value="<?= htmlspecialchars($user['IME']) ?>" required>

        <label class="form-label mt-2">Prezime</label>
        <input name="PREZIME" class="form-control" value="<?= htmlspecialchars($user['PREZIME']) ?>" required>

        <label class="form-label mt-2">Korisničko ime</label>
        <input name="USERNAME" class="form-control" value="<?= htmlspecialchars($user['USERNAME']) ?>" required>

        <label class="form-label mt-2">Email</label>
        <input name="EMAIL" type="email" class="form-control" value="<?= htmlspecialchars($user['EMAIL']) ?>">

        <label class="form-label mt-2">Nova lozinka (opcionalno)</label>
        <input name="password" type="password" class="form-control">

        <button class="btn btn-primary mt-3">💾 Spremi</button>
        <a class="btn btn-secondary mt-3" href="index.php?action=users_self">Odustani</a>
    </form>
</div>
