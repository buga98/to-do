<?php
$title = 'Dashboard';
ob_start();
?>

<style>
    .dashboard-title {
        font-weight: 600;
        letter-spacing: .03em;
        color: #0f172a;
    }

    .dashboard-subtitle {
        color: #6b7280;
        font-size: 0.9rem;
    }

    .dashboard-card {
        border-radius: 1rem;
        border: 0;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
    }

    .dashboard-card .icon-badge {
        width: 42px;
        height: 42px;
        border-radius: 999px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #e0f2fe;
        font-size: 1.3rem;
    }

    .dashboard-chip {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .25rem .7rem;
        border-radius: 999px;
        background: #eff6ff;
        font-size: 0.8rem;
        color: #1d4ed8;
        font-weight: 500;
    }

    .quick-actions .btn {
        border-radius: 999px;
        font-size: 0.9rem;
    }

    @media (max-width: 576px) {
        .dashboard-title {
            font-size: 1.2rem;
        }
    }
</style>

<div class="container-fluid py-4">

    <!-- Naslov -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
        <div>
            <h1 class="dashboard-title mb-1">
                Dobrodošao, <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?> 👋
            </h1>
            <div class="dashboard-subtitle">
                Pregled tvojih modula i aktivnosti.
            </div>
        </div>
        <div class="mt-3 mt-md-0">
            <span class="dashboard-chip">
                📅 Danas je <?= date('d.m.Y.') ?>
            </span>
        </div>
    </div>

    <!-- Gornji red kartica -->
    <div class="row g-3 mb-4">

        <?php if (in_array('zadaci', $modules ?? [], true)): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small text-muted mb-1">
                                <?= ($role === 'RADNIK') ? 'Moji otvoreni zadaci' : 'Otvoreni zadaci' ?>
                            </div>
                            <div class="h3 mb-0">
                                <?= (int)$tasksOpen ?>
                            </div>
                        </div>
                        <div class="icon-badge">
                            📌
                        </div>
                    </div>
                    <div class="mt-3 small text-muted">
                        <?= (int)$tasksToday ?> zadatka danas
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (in_array('smjene', $modules ?? [], true)): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small text-muted mb-1">
                                <?= ($role === 'RADNIK') ? 'Moja smjena danas' : 'Smjene danas' ?>
                            </div>
                            <div class="h3 mb-0">
                                <?= (int)$shiftsToday ?>
                            </div>
                        </div>
                        <div class="icon-badge">
                            🕒
                        </div>
                    </div>
                    <div class="mt-3 small text-muted">
                        <?= htmlspecialchars($myShiftLabel ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (in_array('evidencija', $modules ?? [], true)): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small text-muted mb-1">
                                <?= ($role === 'RADNIK') ? 'Moj status rada' : 'Aktivni djelatnici' ?>
                            </div>
                            <div class="h3 mb-0">
                                <?= (int)$activeWorkers ?>
                            </div>
                        </div>
                        <div class="icon-badge">
                            👥
                        </div>
                    </div>
                    <div class="mt-3 small text-muted">
                        <?= ($role === 'RADNIK')
                            ? 'Prijavljen u evidenciju ako je broj 1.'
                            : 'Djelatnici prijavljeni u evidenciju rada.' ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (in_array('godisnji', $modules ?? [], true)): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small text-muted mb-1">
                                Godišnji odmor
                            </div>
                            <div class="h3 mb-0">
                                <?= (int)$vacationRequests ?> ⚖
                            </div>
                        </div>
                        <div class="icon-badge">
                            🌴
                        </div>
                    </div>
                    <div class="mt-3 small text-muted">
                        <?= htmlspecialchars($vacationInfo ?? 'Nema podataka o godišnjem.', ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- Graf + zadnje aktivnosti -->
    <div class="row g-3 mb-4">

        <?php if (in_array('evidencija', $modules ?? [], true)): ?>
        <div class="col-12 col-xl-8">
            <div class="card dashboard-card h-100">
                <div class="card-body" style="min-height: 260px;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="small text-muted">Radni sati</div>
                            <div class="fw-semibold">
                                Zadnjih 7 dana
                                <?php if ($role === 'RADNIK'): ?>
                                    (moji sati)
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div style="height: 210px;">
                        <canvas id="hoursChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-12 col-xl-4">
            <div class="card dashboard-card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="small text-muted">Aktivnosti</div>
                            <div class="fw-semibold">
                                Zadnje promjene
                            </div>
                        </div>
                    </div>

                    <div class="flex-grow-1">
                        <?php if (!empty($recentEvents)): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentEvents as $event): ?>
                                    <div class="list-group-item px-0">
                                        <div class="small fw-semibold mb-1">
                                            <?= htmlspecialchars($event['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <div class="small text-muted">
                                            <?= htmlspecialchars($event['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <?php if (!empty($event['time'])): ?>
                                            <div class="small text-muted mt-1">
                                                <?= htmlspecialchars($event['time'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-muted small">
                                Nema novih aktivnosti.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Brze akcije -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-body quick-actions d-flex flex-wrap gap-2 align-items-center">
                    <span class="small text-muted me-2 mb-1">Brze akcije:</span>

                    <?php if (in_array('zadaci', $modules ?? [], true)): ?>
                        <a href="index.php?action=task_add" class="btn btn-outline-primary btn-sm mb-1">
                            ➕ Novi zadatak
                        </a>
                    <?php endif; ?>

                    <?php if (in_array('dokumenti', $modules ?? [], true)): ?>
                        <a href="index.php?action=dokumenti_add" class="btn btn-outline-primary btn-sm mb-1">
                            📤 Upload dokumenta
                        </a>
                    <?php endif; ?>

                    <?php if (in_array('smjene', $modules ?? [], true)): ?>
                        <a href="index.php?action=shifts" class="btn btn-outline-primary btn-sm mb-1">
                            🕒 Pregled smjena
                        </a>
                    <?php endif; ?>

                    <?php if (in_array('evidencija', $modules ?? [], true)): ?>
                        <a href="index.php?action=timesheet" class="btn btn-outline-primary btn-sm mb-1">
                            🗂 Evidencija rada
                        </a>
                    <?php endif; ?>

                    <?php if (in_array('godisnji', $modules ?? [], true)): ?>
                        <a href="index.php?action=godišnji" class="btn btn-outline-primary btn-sm mb-1">
                            🌴 Godišnji odmor
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('hoursChart');
    if (!ctx) return;

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($hoursLabels ?? []) ?>,
            datasets: [{
                label: 'Sati rada',
                data: <?= json_encode($hoursValues ?? []) ?>,
                tension: 0.35,
                fill: true,
                borderWidth: 2,
                pointRadius: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 2 } }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
