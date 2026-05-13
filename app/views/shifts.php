<?php
// Ulazne varijable iz ShiftController::index():
// $view, $dateStr, $start, $end, $days, $shifts, $allUsers, $role

// grupiranje smjena po datumu
$byDate = [];
foreach ($shifts as $s) {
    $byDate[$s['datum']][] = $s;
}

function hrDayName(string $dateYmd): string {
    $dt = new DateTime($dateYmd);
    $d = (int)$dt->format('N'); // 1-7
    $map = [
        1 => 'Ponedjeljak',
        2 => 'Utorak',
        3 => 'Srijeda',
        4 => 'Četvrtak',
        5 => 'Petak',
        6 => 'Subota',
        7 => 'Nedjelja',
    ];
    return $map[$d] ?? $dt->format('D');
}

// boja po tipu smjene (A/B/C/D/SLOB...)
function shiftTypeColor(string $tip): string {
    $tip = strtoupper(trim($tip));
    return [
        'A'    => '#22c55e', // Jutarnja
        'B'    => '#3b82f6', // Popodnevna
        'C'    => '#6366f1', // Noćna
        'D'    => '#f97316', // Dnevna
        'SLOB' => '#9ca3af', // Slobodan
    ][$tip] ?? '#0ea5e9';
}

function statusLabel(string $status): string {
    $s = strtoupper(trim($status));
    if ($s === 'POTVRDJENO') return 'Potvrđeno';
    if ($s === 'ODRAĐENO' || $s === 'ODRADENO') return 'Odrađeno';
    if ($s === 'OTKAZANO') return 'Otkazano';
    return 'Plan';
}

$currentDate = $dateStr ?? date('Y-m-d');

// default za from/to = tekući mjesec po dateStr
$baseDate    = new DateTime($dateStr);
$defaultFrom = $baseDate->format('Y-m-01');
$defaultTo   = $baseDate->format('Y-m-t');
$fromVal     = $_GET['from_date'] ?? $defaultFrom;
$toVal       = $_GET['to_date'] ?? $defaultTo;
?>

<style>
    .page-wrapper {
        max-width: 1200px;
        margin: 0 auto;
    }

    .calendar-week-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(140px, 1fr));
        gap: 12px;
    }
    @media (max-width: 991.98px) {
        .calendar-week-grid {
            grid-template-columns: repeat(3, minmax(140px, 1fr));
        }
    }
    @media (max-width: 575.98px) {
        .calendar-week-grid {
            grid-template-columns: 1fr;
        }
    }

    .calendar-day-box {
        background: #ffffff;
        border-radius: 16px;
        padding: 10px 10px 8px 10px;
        box-shadow: 0 2px 6px rgba(15,23,42,0.07);
        min-height: 90px;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .calendar-day-header {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        margin-bottom: 2px;
    }

    .calendar-day-name {
        font-weight: 600;
        font-size: 0.9rem;
    }
    .calendar-day-date {
        font-size: 0.8rem;
        color: #6b7280;
    }

    .shift-pill {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-radius: 999px;
        padding: 4px 8px;
        margin-bottom: 4px;
        font-size: 0.78rem;
        background: #eff6ff;
    }

    .shift-pill-left {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .shift-type-dot {
        width: 14px;
        height: 14px;
        border-radius: 999px;
        flex-shrink: 0;
    }

    .shift-worker {
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 120px;
    }

    .shift-time {
        font-size: 0.75rem;
        color: #374151;
        white-space: nowrap;
    }

    .shift-status {
        font-size: 0.7rem;
        color: #6b7280;
    }

    /* DAY VIEW */
    .day-view-card {
        background: #ffffff;
        border-radius: 18px;
        padding: 16px;
        box-shadow: 0 3px 10px rgba(15,23,42,0.09);
    }

    /* MONTH VIEW */
    .month-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(90px, 1fr));
        gap: 7px;
        font-size: 0.8rem;
    }

    .month-cell {
        border-radius: 14px;
        padding: 10px;
        min-height: 105px;
        position: relative;
        cursor: pointer;
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(15,23,42,0.08);
    }
    .month-cell-other-month {
        background: #e5e7eb;
        opacity: 0.7;
    }
    .month-cell-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.7rem;
        color: #6b7280;
    }
    .month-cell-daynum {
        font-weight: 600;
        color: #111827;
    }
    .month-badge {
        margin-top: 3px;
        width: 100%;
        border-radius: 999px;
        height: 6px;
    }

    .shift-tooltip {
        position: absolute;
        background: #fff;
        border-radius: 10px;
        padding: 10px 14px;
        font-size: 0.85rem;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 9999;
        display: none;
        min-width: 180px;
    }
    .shift-tooltip strong {
        display: block;
        font-size: 0.95rem;
        margin-bottom: 4px;
    }
    .shift-tooltip .small {
        color: #64748b;
        font-size: 0.8rem;
    }
    @media (max-width: 768px) {
    .view-filter {
        display: none;
    }
}
@media (max-width: 768px) {
    .desktop-filters {
        display: none !important;
    }
}

@media (max-width: 768px) {

    .shift-card {
        cursor: pointer;
    }

    .shift-card:active {
        background: #f1f5f9;
    }

}


</style>

<div class="page-wrapper">

    <h2 class="mb-3">🕒 Smjene</h2>

    <!-- LEGENDA -->
    <div class="mb-3 p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0;">
        <strong>Legenda smjena:</strong>
        <div class="d-flex flex-wrap gap-3 mt-2">
            <?php
            $legend = [
                'A'    => ['Jutarnja', '#22c55e'],
                'B'    => ['Popodnevna', '#3b82f6'],
                'C'    => ['Noćna', '#6366f1'],
                'D'    => ['Dnevna', '#f97316'],
                'SLOB' => ['Slobodan dan', '#9ca3af'],
            ];
            foreach ($legend as $k => $v):
            ?>
                <div class="d-flex align-items-center gap-2" style="font-size:0.9rem;">
                    <div style="width:18px;height:18px;border-radius:4px;background:<?= $v[1] ?>;"></div>
                    <span><strong><?= $k ?></strong> – <?= $v[0] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- FILTERI -->
    <div class="filters desktop-filters">
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <input type="hidden" name="action" value="shifts">
            <input type="hidden" name="view" value="<?= $view ?>">

            <?php if (in_array($role, ['ADMIN','MANAGER'])): ?>
                <div class="col-md-3">
                    <label class="form-label">Korisnik</label>
                    <select name="sifrakor" class="form-select">
                        <option value="">-- svi --</option>
                        <?php foreach ($allUsers as $u): ?>
                            <option value="<?= $u['SIFRAKOR'] ?>"
                                <?= (($_GET['sifrakor'] ?? '') == $u['SIFRAKOR']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['IME'].' '.$u['PREZIME']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-3">
                <label class="form-label">Datum</label>
                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($dateStr) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">Od datuma</label>
                <input type="date" name="from_date" class="form-control" value="<?= htmlspecialchars($fromVal) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">Do datuma</label>
                <input type="date" name="to_date" class="form-control" value="<?= htmlspecialchars($toVal) ?>">
            </div>

            <div class="col-md-3 ms-auto text-end">
                <button class="btn btn-primary">🔍 Primijeni</button>
            </div>
        </form>
    </div>
</div>
</div>

    <?php
    // query string za export/print
    $qsSifrakor = isset($_GET['sifrakor']) && $_GET['sifrakor'] !== ''
        ? '&sifrakor=' . urlencode($_GET['sifrakor'])
        : '';
    $qsFromTo = '';
    if (!empty($fromVal)) $qsFromTo .= '&from_date=' . urlencode($fromVal);
    if (!empty($toVal))   $qsFromTo .= '&to_date=' . urlencode($toVal);
    ?>

    <!-- Gumbi gore desno -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <strong>Period prikaza:</strong>
            <?= $start->format('d.m.Y') ?> – <?= $end->format('d.m.Y') ?>
        </div>

        <?php if (in_array($role, ['ADMIN','MANAGER'])): ?>
            <div class="d-flex gap-2">
                <a href="index.php?action=shift_add" class="btn btn-primary d-none d-lg-inline-flex">
                    ➕ Dodaj smjene
                </a>

                <a href="index.php?action=shift_export_csv&date=<?= urlencode($dateStr) ?><?= $qsSifrakor . $qsFromTo ?>"
                   class="btn btn-outline-secondary">
                    📥 Excel ispis
                </a>

                <a href="index.php?action=shift_print&date=<?= urlencode($dateStr) ?><?= $qsSifrakor . $qsFromTo ?>"
                   class="btn btn-outline-secondary">
                    🖨 Ispis PDF
                </a>
            </div>
        <?php endif; ?>
    </div>

    <?php
    // =========================
    //   DAY VIEW
    // =========================
    if ($view === 'day'):
        $dayKey = $currentDate;
        $dayShifts = $byDate[$dayKey] ?? [];
        ?>
        <div class="day-view-card mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div style="font-size:0.85rem; color:#6b7280;"><?= hrDayName($dayKey) ?></div>
                    <div style="font-size:1.3rem; font-weight:600;">
                        <?= (new DateTime($dayKey))->format('d.m.Y') ?>
                    </div>
                </div>
            </div>

            <?php if (empty($dayShifts)): ?>
                <div class="text-muted">Nema smjena za odabrani dan.</div>
            <?php else: ?>
                <?php foreach ($dayShifts as $s): ?>
                    <?php
                    $color = shiftTypeColor($s['tip']);
                    $imePrezime = trim(($s['IME'] ?? '') . ' ' . ($s['PREZIME'] ?? ''));
                    ?>
                    <div class="d-flex align-items-center justify-content-between border-bottom py-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="shift-type-dot" style="background: <?= $color ?>"></div>
                            <div>
                                <div style="font-weight:600; font-size:0.95rem;">
                                    <?= htmlspecialchars($imePrezime) ?>
                                </div>
                                <div style="font-size:0.85rem;">
                                    <?= htmlspecialchars($s['tip']) ?>
                                    <?php if (!empty($s['start_time']) && !empty($s['end_time'])): ?>
                                        • <?= htmlspecialchars(substr($s['start_time'],0,5)) ?>–<?= htmlspecialchars(substr($s['end_time'],0,5)) ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($s['napomena'])): ?>
                                    <div style="font-size:0.8rem; color:#6b7280;">
                                        📝 <?= htmlspecialchars($s['napomena']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="text-end" style="font-size:0.78rem;">
                            <div class="shift-status mb-1"><?= statusLabel($s['status']) ?></div>
                            <?php if (in_array($role, ['ADMIN','MANAGER'])): ?>
                                <a href="index.php?action=shift_edit&id=<?= $s['idp'] ?>" class="btn btn-sm btn-outline-primary">Uredi</a>
                                <a href="index.php?action=shift_delete&id=<?= $s['idp'] ?>"
                                   onclick="return confirm('Obriši ovu smjenu?');"
                                   class="btn btn-sm btn-outline-danger">Obriši</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    <?php
    // =========================
    //   WEEK VIEW
    // =========================
    elseif ($view === 'week'): ?>

        <div class="calendar-week-grid mb-4">
            <?php foreach ($days as $d): ?>
                <div class="calendar-day-box">
                    <div class="calendar-day-header">
                        <div class="calendar-day-name"><?= hrDayName($d) ?></div>
                        <div class="calendar-day-date"><?= (new DateTime($d))->format('d.m.') ?></div>
                    </div>

                    <?php if (!empty($byDate[$d])): ?>
                        <?php foreach ($byDate[$d] as $s): ?>
                            <?php
                            $color = shiftTypeColor($s['tip']);
                            $imePrezime = trim(($s['IME'] ?? '') . ' ' . ($s['PREZIME'] ?? ''));
                            ?>
<div class="shift-pill shift-card"
     data-edit-url="index.php?action=shift_edit&id=<?= $s['idp'] ?>">

    <div class="shift-pill-left">
        <div class="shift-type-dot" style="background: <?= $color ?>"></div>
        <div>
            <div class="shift-worker">
                <?= htmlspecialchars($imePrezime) ?>
            </div>
            <div class="shift-time">
                <?= htmlspecialchars($s['tip']) ?>
                <?php if (!empty($s['start_time']) && !empty($s['end_time'])): ?>
                    • <?= htmlspecialchars(substr($s['start_time'],0,5)) ?>–<?= htmlspecialchars(substr($s['end_time'],0,5)) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (in_array($role, ['ADMIN','MANAGER'])): ?>
        <a href="index.php?action=shift_delete&id=<?= $s['idp'] ?>"
           class="btn btn-sm btn-outline-danger delete-btn"
           onclick="return confirm('Obriši ovu smjenu?')">
           ❌
        </a>
    <?php endif; ?>

</div>

                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="text-muted" style="font-size:0.78rem;">Nema smjena</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php
    // =========================
    //   MONTH VIEW
    // =========================
    else:

        // priprema raspona za "pravi" kalendar
        $firstOfMonth = new DateTime($start->format('Y-m-01'));
        $lastOfMonth  = new DateTime($start->format('Y-m-t'));

        $startCal = clone $firstOfMonth;
        $dow = (int)$startCal->format('N'); // 1-7
        if ($dow > 1) {
            $startCal->modify('-' . ($dow - 1) . ' days');
        }

        $endCal = clone $lastOfMonth;
        $dowEnd = (int)$endCal->format('N');
        if ($dowEnd < 7) {
            $endCal->modify('+' . (7 - $dowEnd) . ' days');
        }

        $monthNum = $firstOfMonth->format('m');
        ?>

        <div class="mb-2" style="font-size:1.2rem; font-weight:600;">
            <?= $firstOfMonth->format('m.Y') ?>
        </div>

        <!-- zaglavlje dani u tjednu -->
        <div class="month-grid mb-1" style="font-weight:600; color:#6b7280;">
            <div>Ponedjeljak</div><div>Utorak</div><div>Srijeda</div><div>Četvrtak</div><div>Petak</div><div>Subota</div><div>Nedjelja</div>
        </div>

<div class="month-grid mb-4">
<?php
$cursor = clone $startCal;

while ($cursor <= $endCal):
    $d = $cursor->format('Y-m-d');
    $isOtherMonth = ($cursor->format('m') !== $monthNum);
    $dayNum = (int)$cursor->format('d');
    $dayShifts = $byDate[$d] ?? [];

    $cellClasses = 'month-cell';
    if ($isOtherMonth) $cellClasses .= ' month-cell-other-month';
?>
    <?php
$cleanShifts = [];
foreach ($dayShifts as $s) {
    $cleanShifts[] = [
        'idp'        => $s['IDP'] ?? ($s['idp'] ?? ''), // podrži oba slučaja
        'IME'        => $s['IME'] ?? '',
        'PREZIME'    => $s['PREZIME'] ?? '',
        'tip'        => $s['tip'] ?? '',
        'start_time' => $s['start_time'] ?? '',
        'end_time'   => $s['end_time'] ?? '',
    ];
}

?>
<div class="<?= $cellClasses ?>"
     data-day="<?= $d ?>"
     data-shifts="<?= htmlspecialchars(
    json_encode($cleanShifts, JSON_UNESCAPED_UNICODE),
    ENT_QUOTES,
    'UTF-8'
) ?>"

     onclick="openDayModal(this)">
        <div class="month-cell-header">
            <span class="month-cell-daynum"><?= $dayNum ?></span>
        </div>

        <?php if (!empty($dayShifts)): ?>
<?php
$shown = 0;
foreach ($dayShifts as $s):
    $color = shiftTypeColor($s['tip']);
?>
    <div class="d-flex align-items-center gap-2"
         style="font-size:0.80rem; margin-top:6px; line-height:1.1;">
        <span style="
            width:10px;
            height:10px;
            border-radius:50%;
            background:<?= $color ?>;
            display:inline-block;
            flex-shrink:0;
        "></span>

        <span style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
            <?= htmlspecialchars(trim(($s['IME'] ?? '').' '.($s['PREZIME'] ?? ''))) ?>
        </span>
    </div>
<?php
    $shown++;
    if ($shown >= 2) break;
endforeach;
?>

<?php if (count($dayShifts) > 2): ?>
    <div style="font-size:0.75rem; margin-top:6px; color:#475569;">
        +<?= count($dayShifts) - 2 ?> smjene
    </div>
<?php endif; ?>

        <?php endif; ?>

    </div>
<?php
    $cursor->modify('+1 day');
endwhile;
?>
</div>


    <?php endif; ?>
<!-- DAY MODAL -->
<div class="modal fade" id="dayModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="dayModalTitle"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="dayModalBody">
        <div class="text-muted">Nema smjena.</div>
      </div>
    </div>
  </div>
</div>

</div>
<script>
    window.canEditShifts = <?= in_array($role, ['ADMIN','MANAGER']) ? 'true' : 'false' ?>;
</script>

<script>
function openDayModal(cell) {

    const dateStr = cell.dataset.day;
    const shifts  = JSON.parse(cell.dataset.shifts || '[]');

   const parts = dateStr.split('-');
const d = new Date(parts[0], parts[1] - 1, parts[2]);

    document.getElementById('dayModalTitle').textContent =
        d.toLocaleDateString('hr-HR', {
            weekday: 'long',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });

    const body = document.getElementById('dayModalBody');

    if (!shifts.length) {
        body.innerHTML = '<div class="text-muted">Nema smjena.</div>';
    } else {
        let html = '';
shifts.forEach(s => {
    html += `
      <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">

        <div>
          <strong>${s.IME} ${s.PREZIME}</strong><br>
          <small>
            ${s.tip}
            ${s.start_time ? ' • ' + s.start_time.substring(0,5) + '–' + s.end_time.substring(0,5) : ''}
          </small>
        </div>

        ${window.canEditShifts ? `
          <div class="d-flex gap-1">
            <a href="index.php?action=shift_edit&id=${encodeURIComponent(s.idp)}"
   class="btn btn-sm btn-outline-primary"
   title="Uredi smjenu">✏️</a>

<a href="index.php?action=shift_delete&id=${encodeURIComponent(s.idp)}"
   class="btn btn-sm btn-outline-danger"
   title="Obriši smjenu"
   onclick="return confirm('Obrisati ovu smjenu?')">🗑</a>

          </div>
        ` : ``}

      </div>
    `;
});

        body.innerHTML = html;
    }

    new bootstrap.Modal(document.getElementById('dayModal')).show();
}
</script>
<script>
document.querySelectorAll('.shift-card').forEach(card => {
    card.addEventListener('click', e => {

        // ako je kliknut delete → ne editaj
        if (e.target.closest('.delete-btn')) return;

        // samo mobitel
        if (window.innerWidth <= 768) {
            const url = card.dataset.editUrl;
            if (url) {
                window.location.href = url;
            }
        }
    });
});
</script>
