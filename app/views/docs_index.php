<?php
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function docIcon($kat){
    return match($kat){
        'osobni'  => '🪪',
        'ugovori' => '📄',
        'ostalo'  => '📁',
        default   => '📁'
    };
}

function headerClass($kat){
    return match($kat){
        'osobni'  => 'bg-primary',
        'ugovori' => 'bg-secondary',
        'ostalo'  => 'bg-dark',
        default   => 'bg-dark'
    };
}

// filter values (da ostanu selected)
$qUser = $_GET['filter'] ?? '';
$qKat  = $_GET['kat'] ?? '';
?>

<div class="container-fluid px-3 px-md-4">

    <h2 class="mb-3">📄 Dokumentacija radnika</h2>

    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
<!-- DESKTOP ADD -->
<a href="index.php?action=dokumenti_add"
   class="btn btn-primary d-none d-lg-inline-flex align-items-center gap-2">
    ➕ Dodaj dokument
</a>

    </div>

    <!-- FILTERI (ISTI) -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <input type="hidden" name="action" value="dokumenti">

                <?php if (!empty($filterUsers)): ?>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Radnik</label>
                        <select name="filter" class="form-select" onchange="this.form.submit()">
                            <option value="" <?= $qUser===''?'selected':'' ?>>Svi</option>
                            <?php foreach ($filterUsers as $u): ?>
                                <option value="<?= h($u['SIFRAKOR']) ?>" <?= (string)$qUser===(string)$u['SIFRAKOR']?'selected':'' ?>>
                                    <?= h($u['IME'].' '.$u['PREZIME']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="col-12 col-md-4">
                    <label class="form-label">Kategorija</label>
                    <select name="kat" class="form-select" onchange="this.form.submit()">
                        <option value="" <?= $qKat===''?'selected':'' ?>>Sve kategorije</option>
                        <option value="osobni"  <?= $qKat==='osobni'?'selected':'' ?>>Osobni dokumenti</option>
                        <option value="ugovori" <?= $qKat==='ugovori'?'selected':'' ?>>Ugovori</option>
                        <option value="ostalo"  <?= $qKat==='ostalo'?'selected':'' ?>>Ostalo</option>
                    </select>
                </div>
            </form>
        </div>        
    </div>

    <!-- =========================
         MOBILE: KARTICE (< lg)
    ========================== -->
    <div class="d-block d-lg-none">
        <?php if (empty($docs)): ?>
            <div class="alert alert-secondary">Nema dokumenata za odabrane filtere.</div>
        <?php endif; ?>

        <?php foreach($docs as $d):
            $u = User::findBySifra($d['sifrakor']);
            $delId = 'doc_del_'.$d['id'];
        ?>
            <div class="card mb-3 shadow-sm"
                 role="button"
                 onclick="openDoc('<?= h($d['sifrakor']) ?>','<?= h($d['filename']) ?>')">

                <div class="card-header <?= headerClass($d['kategorija']) ?>">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-white">
                            <?= docIcon($d['kategorija']) ?>
                            <?= strtoupper(h($d['kategorija'])) ?>
                        </span>

                        <!-- DELETE X -->
                        <button type="button"
                                class="btn btn-sm btn-light"
                                onclick="event.stopPropagation()"
                                data-bs-toggle="modal"
                                data-bs-target="#<?= $delId ?>">
                            ✖
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <div class="fw-semibold mb-1"><?= h($d['naziv']) ?></div>

                    <?php if($role !== 'RADNIK'): ?>
                        <div class="text-muted small">Radnik: <?= h(($u['IME']??'').' '.($u['PREZIME']??'')) ?></div>
                    <?php endif; ?>

                    <div class="text-muted small">Kategorija: <?= h(ucfirst($d['kategorija'])) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- =========================
         DESKTOP: TABLICA (>= lg)
    ========================== -->
    <div class="d-none d-lg-block">
        <div class="card shadow-sm">
            <div class="card-body">
                <?php if (empty($docs)): ?>
                    <div class="alert alert-secondary mb-0">Nema dokumenata za odabrane filtere.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0 bg-white">
                            <thead class="table-light">
                                <tr>
                                    <?php if ($role !== 'RADNIK'): ?><th>Radnik</th><?php endif; ?>
                                    <th>Kategorija</th>
                                    <th>Naziv</th>
                                    <th>Datoteka</th>
                                    <th style="width:90px;">Brisanje</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach($docs as $d):
                                $u = User::findBySifra($d['sifrakor']);
                                $delId = 'doc_del_'.$d['id'];
                            ?>
                                <tr>
                                    <?php if ($role !== 'RADNIK'): ?>
                                        <td><?= h(($u['IME']??'').' '.($u['PREZIME']??'')) ?></td>
                                    <?php endif; ?>

                                    <td><?= docIcon($d['kategorija']) ?> <?= h(ucfirst($d['kategorija'])) ?></td>
                                    <td><?= h($d['naziv']) ?></td>

                                    <td>
                                        <a class="btn btn-success btn-sm"
                                           href="public/uploads/<?= h($d['sifrakor']) ?>/<?= h($d['filename']) ?>"
                                           target="_blank"
                                           rel="noopener">
                                            Otvori
                                        </a>
                                    </td>

                                    <td class="text-center">
                                        <button type="button"
                                                class="btn btn-danger btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#<?= $delId ?>"
                                                title="Obriši">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- =========================
         MODALI BRISANJA (ZA SVE)
         Izvan mobile/desktop blokova
    ========================== -->
    <?php foreach($docs as $d):
        $delId = 'doc_del_'.$d['id'];
    ?>
        <div class="modal fade" id="<?= $delId ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title">Obriši dokument</h5>
                        <button class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        Jeste li sigurni da želite obrisati:
                        <strong><?= h($d['naziv']) ?></strong>?
                    </div>

                    <div class="modal-footer">
                        <button class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                        <a class="btn btn-danger"
                           href="index.php?action=dokumenti_delete&id=<?= (int)$d['id'] ?>">
                            Obriši
                        </a>
                    </div>

                </div>
            </div>
        </div>
    <?php endforeach; ?>
<!-- FAB – samo mobile -->


</div>


<script>
function openDoc(sifra, file){
    window.open('public/uploads/' + sifra + '/' + file, '_blank');
}
</script>
