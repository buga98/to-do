<?php
$title = 'Prijava';
ob_start();
?>

<!-- VIDEO BACKGROUND -->
<video autoplay muted loop playsinline id="bgVideo">
    <source src="assets/video/login-bg.mp4" type="video/mp4">
</video>

<style>
    #bgVideo {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        object-fit: cover;
        z-index: -1;
        filter: blur(6px) brightness(0.6);
    }

    .card {
        backdrop-filter: blur(6px);
    }
</style>

<div class="min-vh-100 d-flex align-items-center justify-content-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-11 col-sm-8 col-md-6 col-lg-4">
                <div class="card shadow-lg border-0 rounded-4">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h4 mb-3 text-center fw-bold">Prijava u sustav</h1>
                        <p class="text-muted text-center mb-4">Evidencija radnog vremena i zadataka</p>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger py-2 small">
                                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="index.php?action=login" novalidate>
                            <div class="mb-3">
                                <label for="username" class="form-label">Korisničko ime</label>
                                <input
                                  type="text"
                                  class="form-control form-control-lg rounded-3"
                                  id="username"
                                  name="username"
                                  required
                                  autofocus>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Lozinka</label>
                                <input
                                  type="password"
                                  class="form-control form-control-lg rounded-3"
                                  id="password"
                                  name="password"
                                  required>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="" id="remember">
                                    <label class="form-check-label small" for="remember">
                                        Zapamti me
                                    </label>
                                </div>
                                <a href="#" class="small text-decoration-none">Zaboravili ste lozinku?</a>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 rounded-3 fw-semibold">
                                Prijavi se
                            </button>
                        </form>

                        <p class="text-center small text-muted mt-4 mb-0">
                            &copy; <?= date('Y') ?> Vaša firma – Šihterica
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
?>
