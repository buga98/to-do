<?php
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function tipNaziv($t){
    return match($t){
        'godisnji' => 'Godišnji odmor',
        'bolovanje' => 'Bolovanje',
        'sluzbeni_put' => 'Službeni put',
        default => 'Ostalo'
    };
}

function statusNaziv($s){
    return match($s){
        'ceka' => 'Zahtjev',
        'odobreno' => 'Odobreno',
        'odbijeno' => 'Odbijeno',
        default => $s
    };
}

function headerClass($s){
    return match($s){
        'odobreno' => 'bg-success',
        'odbijeno' => 'bg-danger',
        default => 'bg-warning text-dark'
    };
}

function statusBadge($s){
    return match($s){
        'ceka' => '<span class="badge text-bg-warning">Zahtjev</span>',
        'odobreno' => '<span class="badge text-bg-success">Odobreno</span>',
        'odbijeno' => '<span class="badge text-bg-danger">Odbijeno</span>',
        default => '<span class="badge text-bg-secondary">'.h($s).'</span>'
    };
}

$qStatus = $_GET['status'] ?? '';
$qFrom   = $_GET['from_date'] ?? '';
$qTo     = $_GET['to_date'] ?? '';
$qTip    = $_GET['tip_filter'] ?? '';
$qUser   = $_GET['filter'] ?? '';

$qs = $_SERVER['QUERY_STRING'] ?? '';
$qs = $qs ? '&'.$qs : '';
?>

<div class="container-fluid px-3 px-md-4">

<h2 class="mb-3">🌴 Odsustva</h2>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
<a href="index.php?action=godišnji_add"
   class="btn btn-primary d-none d-lg-inline-flex">
    ➕ Novo odsustvo
</a>


    <?php if($role !== 'RADNIK'): ?>
    <div class="d-flex gap-2">
        <a href="index.php?action=godišnji_exportExcel<?= $qs ?>" class="btn btn-outline-success btn-sm">📊 Excel</a>
        <a href="index.php?action=godišnji_exportPdf<?= $qs ?>" class="btn btn-outline-danger btn-sm">📄 PDF</a>
    </div>
    <?php endif; ?>
</div>

<?php if($role !== 'RADNIK'): ?>
<!-- FILTERI -->
<div class="card shadow-sm mb-4">
<div class="card-body">
<form method="get" action="index.php" class="row g-2">
<input type="hidden" name="action" value="godišnji">

<div class="col-6 col-md-2">
    <label>Status</label>
    <select name="status" class="form-select">
        <option value="">Svi</option>
        <option value="ceka" <?= $qStatus==='ceka'?'selected':'' ?>>Zahtjev</option>
        <option value="odobreno" <?= $qStatus==='odobreno'?'selected':'' ?>>Odobreno</option>
        <option value="odbijeno" <?= $qStatus==='odbijeno'?'selected':'' ?>>Odbijeno</option>
    </select>
</div>

<div class="col-6 col-md-2">
    <label>Od</label>
    <input type="date" name="from_date" class="form-control" value="<?= h($qFrom) ?>">
</div>

<div class="col-6 col-md-2">
    <label>Do</label>
    <input type="date" name="to_date" class="form-control" value="<?= h($qTo) ?>">
</div>

<div class="col-6 col-md-3">
    <label>Tip</label>
    <select name="tip_filter" class="form-select">
        <option value="">Svi</option>
        <option value="godisnji" <?= $qTip==='godisnji'?'selected':'' ?>>Godišnji</option>
        <option value="bolovanje" <?= $qTip==='bolovanje'?'selected':'' ?>>Bolovanje</option>
        <option value="sluzbeni_put" <?= $qTip==='sluzbeni_put'?'selected':'' ?>>Službeni</option>
        <option value="ostalo" <?= $qTip==='ostalo'?'selected':'' ?>>Ostalo</option>
    </select>
</div>

<div class="col-12 col-md-3">
    <label>Radnik</label>
    <select name="filter" class="form-select">
        <option value="">Svi</option>
        <?php foreach($filterUsers as $fu): ?>
            <option value="<?= $fu['SIFRAKOR'] ?>" <?= (string)$qUser===(string)$fu['SIFRAKOR']?'selected':'' ?>>
                <?= h($fu['IME'].' '.$fu['PREZIME']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<div class="col-12 d-flex justify-content-end gap-2 mt-2">
    <button class="btn btn-primary">Primijeni</button>
    <a href="index.php?action=godišnji" class="btn btn-outline-secondary">Reset</a>
</div>

</form>
</div>
</div>
<?php endif; ?>

<!-- =======================
     MOBILE – KARTICE
======================= -->
<div class="d-lg-none">
<?php foreach($ods as $o):
    $u = User::findBySifra($o['sifrakor']);
    $viewId = 'view_'.$o['id'];
    $rejId  = 'rej_'.$o['id'];
?>
<div class="card mb-3 shadow-sm"
     role="button"
     data-bs-toggle="modal"
     data-bs-target="#<?= $viewId ?>">

    <div class="card-header <?= headerClass($o['status']) ?>">
        <div class="d-flex justify-content-between">
            <span class="fw-bold text-white"><?= strtoupper(statusNaziv($o['status'])) ?></span>
            <span class="badge bg-light text-dark">
                <?= h($o['datum_od']) ?> – <?= h($o['datum_do']) ?>
            </span>
        </div>
    </div>

    <div class="card-body">
        <div class="fw-semibold"><?= h(tipNaziv($o['tip'])) ?></div>
        <div class="text-muted small"><?= h($u['IME'].' '.$u['PREZIME']) ?></div>

        <?php if(!empty($o['razlog'])): ?>
            <div class="small mt-2"><strong>Razlog:</strong> <?= h($o['razlog']) ?></div>
        <?php endif; ?>

        <?php if(!empty($o['komentar_managera'])): ?>
            <div class="small text-danger mt-1">
                <strong>Odbijeno:</strong> <?= h($o['komentar_managera']) ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- =======================
     DESKTOP – TABLICA
======================= -->
<div class="d-none d-lg-block">
<div class="card shadow-sm">
<div class="card-body">
<table class="table table-bordered align-middle">
<thead class="table-light">
<tr>
    <th>Radnik</th>
    <th>Tip</th>
    <th>Od</th>
    <th>Do</th>
    <th>Status</th>
    <th>Razlog</th>
    <th>Komentar</th>
    <th>Akcije</th>
</tr>
</thead>
<tbody>
<?php foreach($ods as $o):
    $u = User::findBySifra($o['sifrakor']);
    $rejId = 'rej_'.$o['id'];
?>
<tr>
<td><?= h($u['IME'].' '.$u['PREZIME']) ?></td>
<td><?= h(tipNaziv($o['tip'])) ?></td>
<td><?= h($o['datum_od']) ?></td>
<td><?= h($o['datum_do']) ?></td>
<td><?= statusBadge($o['status']) ?></td>
<td><?= h($o['razlog']) ?></td>
<td><?= h($o['komentar_managera']) ?></td>
<td class="text-center">
    <a href="index.php?action=godišnji_approve&id=<?= $o['id'] ?>&sifra=<?= $o['sifrakor'] ?>"
       class="btn btn-success btn-sm">✔</a>

 <button class="btn btn-danger btn-sm"
        data-bs-toggle="modal"
        data-bs-target="#<?= $rejId ?>">
    <i class="bi bi-x-lg"></i>
</button>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</div>

<!-- =======================
     MODALI (VIEW + REJECT)
======================= -->
<?php foreach($ods as $o):
    $u = User::findBySifra($o['sifrakor']);
    $viewId = 'view_'.$o['id'];
    $rejId  = 'rej_'.$o['id'];
?>
<div class="modal fade" id="<?= $viewId ?>" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-header">
    <h5 class="modal-title">Detalji odsustva</h5>
    <button class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <p><strong><?= h($u['IME'].' '.$u['PREZIME']) ?></strong></p>
    <p><?= h(tipNaziv($o['tip'])) ?></p>
    <p><?= h($o['datum_od']) ?> – <?= h($o['datum_do']) ?></p>
    <p><?= nl2br(h($o['razlog'])) ?></p>

    <?php if($role !== 'RADNIK'): ?>
    <div class="d-flex gap-2 mt-3">
        <a class="btn btn-success w-50"
           href="index.php?action=godišnji_approve&id=<?= $o['id'] ?>&sifra=<?= $o['sifrakor'] ?>">
           ✔ Odobri
        </a>

        <button class="btn btn-danger w-50"
                onclick="openRejectModal('<?= $viewId ?>','<?= $rejId ?>')">
            ✖ Odbij
        </button>
    </div>
    <?php endif; ?>
</div>
</div>
</div>
</div>

<div class="modal fade" id="<?= $rejId ?>" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<form method="post"
      action="index.php?action=godišnji_reject&id=<?= $o['id'] ?>&sifra=<?= $o['sifrakor'] ?>">
<div class="modal-header">
    <h5 class="modal-title">Razlog odbijanja</h5>
    <button class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <textarea name="razlog" class="form-control" rows="4" required></textarea>
</div>
<div class="modal-footer">
    <button class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
    <button class="btn btn-danger">Odbij</button>
</div>
</form>
</div>
</div>
</div>
<?php endforeach; ?>

</div>

<script>
function openRejectModal(viewId, rejectId){
    const viewModal = bootstrap.Modal.getInstance(document.getElementById(viewId));
    if(viewModal) viewModal.hide();

    setTimeout(() => {
        new bootstrap.Modal(document.getElementById(rejectId)).show();
    }, 300);
}
</script>
