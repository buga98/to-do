<?php
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>

<h2 class="mb-4">⏱ Evidencija rada</h2>

<!-- FILTERI (OSTAJU ISTI) -->
<form method="get" class="card p-3 mb-4">
    <input type="hidden" name="action" value="timesheet">

    <div class="row g-3">
        <div class="col-md-3">
            <label>Od</label>
            <input type="date" name="date_from" class="form-control"
                   value="<?= h($_GET['date_from'] ?? '') ?>">
        </div>

        <div class="col-md-3">
            <label>Do</label>
            <input type="date" name="date_to" class="form-control"
                   value="<?= h($_GET['date_to'] ?? '') ?>">
        </div>

        <?php if (in_array($role,['ADMIN','MANAGER'])): ?>
        <div class="col-md-4">
            <label>Korisnik</label>
            <select name="user" class="form-select">
                <option value="">-- svi --</option>
                <?php foreach($allUsers as $u): ?>
                    <option value="<?= $u['SIFRAKOR'] ?>"
                        <?= (($_GET['user'] ?? '') == $u['SIFRAKOR'])?'selected':'' ?>>
                        <?= h($u['IME'].' '.$u['PREZIME']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Primijeni</button>
        </div>
    </div>
</form>

<!-- =========================
     DNEVNI SAŽETAK
========================= -->
<div class="card p-3 mb-4">
    <h5 class="mb-3">📅 Dnevni sažetak</h5>

    <!-- DESKTOP (OSTAVLJENO) -->
    <div class="d-none d-md-block">
        <?php if (!$daily): ?>
            <p class="text-muted">Nema podataka.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                    <tr>
                        <th>Datum</th>
                        <th>Korisnik</th>
                        <th>Ulaz</th>
                        <th>Izlaz</th>
                        <th>Rad (h)</th>
                        <th>Pauza</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($daily as $d): ?>
                    <tr>
                        <td><?= h($d['datum']) ?></td>
                        <td><?= h($d['ime'].' '.$d['prezime']) ?></td>
                        <td><?= h($d['first_in'] ?? '-') ?></td>
                        <td><?= h($d['last_out'] ?? '-') ?></td>
                        <td><?= round($d['work_minutes']/60,2) ?></td>
                        <td><?= $d['pause_minutes'] ?> min</td>
                        <td>
                            <?= $d['open_blocks'] > 0
                                ? '<span class="badge bg-warning text-dark">OTVORENO</span>'
                                : '<span class="badge bg-success">ZAKLJUČENO</span>' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- MOBITEL (NOVO) -->
    <div class="d-block d-md-none">
        <?php if (!$daily): ?>
            <p class="text-muted">Nema podataka.</p>
        <?php else: ?>
            <?php foreach ($daily as $d): ?>
                <div class="card mb-3 shadow-sm">
                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong><?= h($d['ime'].' '.$d['prezime']) ?></strong>
                            <?= $d['open_blocks'] > 0
                                ? '<span class="badge bg-warning text-dark">OTVORENO</span>'
                                : '<span class="badge bg-success">ZAKLJUČENO</span>' ?>
                        </div>

                        <div class="text-muted small mb-2">
                            📅 <?= h($d['datum']) ?>
                        </div>

                        <div class="row text-center">
                            <div class="col-4">
                                <div class="small text-muted">Ulaz</div>
                                <strong><?= h($d['first_in'] ?? '-') ?></strong>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted">Izlaz</div>
                                <strong><?= h($d['last_out'] ?? '-') ?></strong>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted">Rad</div>
                                <strong><?= round($d['work_minutes']/60,2) ?> h</strong>
                            </div>
                        </div>

                        <div class="mt-2 small text-muted">
                            Pauza: <?= $d['pause_minutes'] ?> min
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- =========================
     SIROVI ZAPISI
========================= -->
<div class="card p-3">
    <h5 class="mb-3">📂 Sirovi zapisi (ulaz / izlaz)</h5>

    <!-- DESKTOP (OSTAVLJENO) -->
    <div class="d-none d-md-block">
        <?php if (!$rows): ?>
            <p class="text-muted">Nema zapisa.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                    <tr>
                        <th>Datum</th>
                        <th>Korisnik</th>
                        <th>Ulaz</th>
                        <th>Izlaz</th>
                        <th>Pauza</th>
                        <th>Status</th>
                        <th>Auto</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($rows as $r): ?>
                    <tr>
                        <td><?= h($r['datum']) ?></td>
                        <td><?= h($r['IME'].' '.$r['PREZIME']) ?></td>
                        <td><?= h($r['vrijeme_od']) ?></td>
                        <td><?= h($r['vrijeme_do'] ?: '-') ?></td>
                        <td><?= (int)$r['pauza_min'] ?> min</td>
                        <td><?= h($r['status']) ?></td>
                        <td>
                            <?= $r['automatski_unos']
                                ? '<span class="badge bg-info">AUTO</span>'
                                : '<span class="badge bg-secondary">RUČNO</span>' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- MOBITEL (NOVO) -->
    <div class="d-block d-md-none">
        <?php if (!$rows): ?>
            <p class="text-muted">Nema zapisa.</p>
        <?php else: ?>
            <?php foreach ($rows as $r): ?>
                <div class="card mb-2">
                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong><?= h($r['IME'].' '.$r['PREZIME']) ?></strong>
                            <?= $r['automatski_unos']
                                ? '<span class="badge bg-info">AUTO</span>'
                                : '<span class="badge bg-secondary">RUČNO</span>' ?>
                        </div>

                        <div class="text-muted small mb-2">
                            <?= h($r['datum']) ?>
                        </div>

                        <div class="row text-center">
                            <div class="col-6">
                                <div class="small text-muted">Ulaz</div>
                                <strong><?= h($r['vrijeme_od']) ?></strong>
                            </div>
                            <div class="col-6">
                                <div class="small text-muted">Izlaz</div>
                                <strong><?= h($r['vrijeme_do'] ?: '-') ?></strong>
                            </div>
                        </div>

                        <div class="mt-2 small">
                            Pauza: <?= (int)$r['pauza_min'] ?> min<br>
                            Status: <?= h($r['status']) ?>
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
