<?php
$title = "Zadaci";
ob_start();

$mySifraKor = $_SESSION['SIFRAKOR'];
$role       = $_SESSION['user_role'];
?>

<style>
/* ================= CARD BASE (MOBILE) ================= */
.task-card {
    border-radius: 14px;
    margin-bottom: 16px;
    background: #fff;
    box-shadow: 0 4px 14px rgba(0,0,0,0.12);
    overflow: hidden;
    cursor: pointer;
}

/* ================= HEADER ================= */
.task-header {
    padding: 12px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: bold;
    color: white;
}

.task-red    { background:#dc3545; }
.task-green  { background:#198754; }
.task-yellow { background:#ffc107; color:#000; }

.task-delete {
    background: rgba(255,255,255,0.9);
    border-radius: 6px;
    padding: 0 6px;
    font-size: 18px;
    text-decoration: none;
    color: #000;
}

/* ================= BODY ================= */
.task-body {
    padding: 14px 16px;
    font-size: 0.9rem;
}

.task-desc {
    margin-top: 8px;
    white-space: pre-line;
}

.badge-hitnost {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
    background: #000;
    color: #fff;
    margin-top: 6px;
}

.task-done-box {
    background: #f1f1f1;
    border-radius: 8px;
    padding: 10px;
    margin-top: 10px;
}
.table-actions .btn {
    border-radius: 8px;
}

</style>

<h2 class="mb-3">📌 Zadaci</h2>

<!-- ================= FILTERI (NE DIRANO) ================= -->
<div class="d-flex gap-2 mb-3">
    <a href="index.php?action=tasks&status=open"
       class="btn btn-sm <?= ($status == 'open' ? 'btn-dark' : 'btn-outline-dark') ?>">🔴 Neizvršeni</a>

    <a href="index.php?action=tasks&status=all"
       class="btn btn-sm <?= ($status == 'all' ? 'btn-dark' : 'btn-outline-dark') ?>">📋 Svi</a>

    <a href="index.php?action=tasks&status=notes"
       class="btn btn-sm <?= ($status == 'notes' ? 'btn-dark' : 'btn-outline-dark') ?>">🟡 Bilješke</a>

    <a href="index.php?action=task_add"
       class="btn btn-primary d-none d-lg-inline-flex">➕ Novi zadatak</a>
</div>

<!-- ================= MOBILE – KARTICE (NIŠTA NE DIRANO) ================= -->
<div class="d-lg-none">

<?php foreach ($tasks as $t): ?>
<?php
    $css = $t['oznaka']==1 ? 'task-green' : ($t['oznaka']==4 ? 'task-yellow' : 'task-red');
    $isAuthor = ($t['zahtjev'] == $mySifraKor);

    $canDelete = (
        ($t['oznaka']==0 || $t['oznaka']==4) &&
        ($isAuthor || $role==='ADMIN')
    );
?>

<div class="task-card"
     data-id="<?= $t['idp'] ?>"
     data-author="<?= $t['zahtjev'] ?>"
     data-oznaka="<?= $t['oznaka'] ?>">

    <div class="task-header <?= $css ?>">
        <div><?= htmlspecialchars($t['opis']) ?></div>

        <?php if ($canDelete): ?>
            <a href="index.php?action=task_delete&id=<?= $t['idp'] ?>"
               class="task-delete"
               onclick="return confirm('Obrisati zapis?')">✖</a>
        <?php endif; ?>
    </div>

    <div class="task-body">
        <div>Datum: <?= date("d.m.Y", $t['datum']) ?></div>
        <div>Od: <?= $t['zahtjev_ime']." ".$t['zahtjev_prezime'] ?></div>

        <?php if ($t['oznaka']==0): ?>
            <div class="task-desc"><?= nl2br(htmlspecialchars($t['tekst'])) ?></div>
            <?php if ($t['hitnost']): ?>
                <div class="badge-hitnost"><?= htmlspecialchars($t['hitnost']) ?></div>
            <?php endif; ?>

        <?php elseif ($t['oznaka']==1): ?>
            <div class="task-done-box">
                <b>Izvršenje:</b><br>
                <?= nl2br(htmlspecialchars($t['izvrsenje_tekst'])) ?><br>
                <b>Potrošeno:</b> <?= htmlspecialchars($t['potroseno_vrijeme']) ?>
            </div>

        <?php else: ?>
            <div class="task-desc"><?= nl2br(htmlspecialchars($t['tekst'])) ?></div>
        <?php endif; ?>
    </div>
</div>

<?php endforeach; ?>
</div>

<!-- ================= DESKTOP – TABLICA (NOVO) ================= -->
<div class="d-none d-lg-block card shadow-sm">
<div class="table-responsive">
<table class="table table-bordered table-hover align-middle mb-0">

<thead class="table-light center">
<tr>
    <th>Naslov</th>
    <th>Tip</th>
    <th>Datum</th>
    <th>Od</th>
    <th>Status</th>
    <th class="text-center">Akcije</th>
</tr>
</thead>
<tbody>

<?php foreach ($tasks as $t): ?>
<?php
    $isAuthor   = ($t['zahtjev'] == $mySifraKor);
    $isAssignee = ($t['korisnik'] == $mySifraKor);

    $canEdit   = ($isAuthor || $role==='ADMIN');
    $canDelete = ($canEdit && ($t['oznaka']==0 || $t['oznaka']==4));
    $canDone   = ($t['oznaka']==0 && $isAssignee);

    $status = match($t['oznaka']) {
        0 => '<span class="badge bg-danger">Otvoren</span>',
        1 => '<span class="badge bg-success">Izvršen</span>',
        4 => '<span class="badge bg-warning text-dark">Bilješka</span>',
    };
?>
<tr>
    <td><?= htmlspecialchars($t['opis']) ?></td>
    <td><?= $t['oznaka']==4 ? '🟡 Bilješka' : '📌 Zadatak' ?></td>
    <td><?= date('d.m.Y', $t['datum']) ?></td>
    <td><?= $t['zahtjev_ime'].' '.$t['zahtjev_prezime'] ?></td>
    <td><?= $status ?></td>

    <td class="text-center">
        <?php if ($canDone): ?>
            <button class="btn btn-success btn-sm me-1"
                    onclick="openCompleteModal(<?= $t['idp'] ?>)">✔</button>
        <?php endif; ?>

        <?php if ($canEdit): ?>
            <a href="index.php?action=task_edit&id=<?= $t['idp'] ?>"
               class="btn btn-primary btn-sm me-1">✏</a>
        <?php endif; ?>

        <?php if ($canDelete): ?>
            <a href="index.php?action=task_delete&id=<?= $t['idp'] ?>"
               class="btn btn-danger btn-sm"
               onclick="return confirm('Obrisati zapis?')">🗑</a>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>
</div>

<!-- ================= MODAL (POSTOJEĆI) ================= -->
<div class="modal fade" id="completeModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content p-3">

<form method="post" action="index.php?action=task_complete">
    <input type="hidden" name="idp" id="modalTaskId">

    <h5>✔️ Izvrši zadatak</h5>

    <div class="mb-2">
        <label class="form-label">Opis izvršenja</label>
        <textarea name="izvrsenje_tekst" class="form-control" required></textarea>
    </div>

    <div class="mb-3">
        <label class="form-label">Potrošeno vrijeme</label>
        <input type="text" name="potroseno_vrijeme" class="form-control" required>
    </div>

    <button class="btn btn-success w-100">Spremi</button>
</form>

</div>
</div>
</div>

<script>
document.querySelectorAll('.task-card').forEach(card => {
    card.addEventListener('click', e => {
        if (e.target.closest('.task-delete')) return;

        const taskId = card.dataset.id;
        const author = card.dataset.author;
        const oznaka = card.dataset.oznaka;

        if (author == <?= (int)$mySifraKor ?>) {
            window.location = 'index.php?action=task_edit&id=' + taskId;
            return;
        }

        // bilješka – nema modala
        if (oznaka == 4) return;

        // samo otvoreni zadatak ide u modal
        if (oznaka == 0) {
            document.getElementById('modalTaskId').value = taskId;
            new bootstrap.Modal(document.getElementById('completeModal')).show();
        }
    });
});
</script>

<?php if (!empty($_SESSION['view_done_task'])): ?>
<div class="modal fade" id="viewDoneModal" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">

    <div class="modal-header">
        <h5 class="modal-title">
            <?= htmlspecialchars($_SESSION['view_done_task']['opis']) ?>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>

    <div class="modal-body">
        <p style="white-space:pre-line">
            <?= htmlspecialchars($_SESSION['view_done_task']['tekst']) ?>
        </p>

        <div class="alert alert-info mt-3 mb-0">
            ℹ️ Ovaj zadatak je već izvršen i ne može se uređivati.
        </div>
    </div>

    <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Zatvori</button>
    </div>

</div>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    new bootstrap.Modal(document.getElementById('viewDoneModal')).show();
});
</script>

<?php unset($_SESSION['view_done_task']); ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
?>
