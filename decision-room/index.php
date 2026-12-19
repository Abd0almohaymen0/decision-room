<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('app.tagline');
$bodyClass = 'page-landing';
$loggedIn  = is_logged_in();

require __DIR__ . '/includes/header.php';
?>

<!-- Navigation Bar -->
<nav class="landing-nav">
    <div class="container d-flex align-items-center justify-content-between">
        <a href="<?= e(app_url('index.php')) ?>" class="brand-lockup">
            <img src="<?= e(app_url('assets/images/logo-mark.svg')) ?>" alt="<?= e(t('app.name')) ?>" class="brand-mark">
            <span class="brand-title"><?= e(t('app.name')) ?></span>
        </a>
        <div class="d-none d-md-flex align-items-center gap-4">
            <a href="#how-it-works" class="nav-link-dr"><?= e(t('nav.how_it_works')) ?></a>
            <a href="#features" class="nav-link-dr"><?= e(t('nav.features')) ?></a>
            <a href="#methodology" class="nav-link-dr"><?= e(t('nav.wsm_math')) ?></a>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?= render_lang_switcher() ?>
            <?php if ($loggedIn): ?>
                <a href="<?= e(app_url('dashboard/index.php')) ?>" class="btn btn-dr-primary btn-sm">
                    <i data-lucide="layout-dashboard" class="icon-xs"></i>
                    <?= e(t('nav.open_workspace')) ?>
                </a>
            <?php else: ?>
                <a href="<?= e(app_url('login.php')) ?>" class="btn btn-dr-ghost btn-sm"><?= e(t('nav.sign_in')) ?></a>
                <a href="<?= e(app_url('register.php')) ?>" class="btn btn-dr-primary btn-sm"><?= e(t('nav.get_started')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hero-pill">
                    <i data-lucide="sliders-horizontal" class="icon-xs"></i>
                    <span><?= e(t('landing.hero_pill')) ?></span>
                </div>
                <h1 class="hero-title">
                    <?= e(t('landing.hero_title_line1')) ?><br>
                    <span class="text-gradient"><?= e(t('landing.hero_title_line2')) ?></span>
                </h1>
                <p class="hero-lead">
                    <?= t('landing.hero_lead') ?>
                </p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <?php if ($loggedIn): ?>
                        <a href="<?= e(app_url('dashboard/create.php')) ?>" class="btn btn-dr-primary btn-lg">
                            <?= e(t('landing.cta_create')) ?>
                            <i data-lucide="arrow-right" class="icon-sm"></i>
                        </a>
                        <a href="<?= e(app_url('dashboard/index.php')) ?>" class="btn btn-dr-ghost btn-lg">
                            <?= e(t('landing.cta_dashboard')) ?>
                        </a>
                    <?php else: ?>
                        <a href="<?= e(app_url('register.php')) ?>" class="btn btn-dr-primary btn-lg">
                            <?= e(t('nav.get_started')) ?>
                            <i data-lucide="arrow-right" class="icon-sm"></i>
                        </a>
                        <a href="<?= e(app_url('login.php')) ?>" class="btn btn-dr-ghost btn-lg">
                            <?= e(t('nav.sign_in')) ?>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="hero-metrics mt-5">
                    <div class="hero-metric">
                        <span class="mono metric-val">2–5</span>
                        <span class="metric-lbl"><?= e(t('landing.metric_alternatives')) ?></span>
                    </div>
                    <div class="hero-metric">
                        <span class="mono metric-val">2–8</span>
                        <span class="metric-lbl"><?= e(t('landing.metric_criteria')) ?></span>
                    </div>
                    <div class="hero-metric">
                        <span class="mono metric-val">100%</span>
                        <span class="metric-lbl"><?= e(t('landing.metric_math')) ?></span>
                    </div>
                </div>
            </div>

            <!-- Cinematic Analytical Preview Card -->
            <div class="col-lg-6">
                <div class="glass-card preview-console">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="status-dot dot-success"></span>
                            <span class="small text-secondary-dr <?= is_rtl() ? '' : 'mono' ?>"><?= e(t('landing.preview_model')) ?></span>
                        </div>
                        <span class="badge-dr badge-accent mono"><?= e(t('landing.preview_version')) ?></span>
                    </div>

                    <div class="preview-winner mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="winner-tag"><?= e(t('landing.preview_winner_tag')) ?></span>
                                <h3 class="h5 mb-0 mt-1 text-white"><?= e(t('landing.preview_alt_a')) ?></h3>
                            </div>
                            <div class="text-end">
                                <div class="mono score-big text-gradient">8.10</div>
                                <div class="small text-secondary-dr"><?= e(t('common.out_of_10')) ?></div>
                            </div>
                        </div>
                        <div class="dr-progress mt-3">
                            <div class="dr-progress-bar" style="width: 81%;"></div>
                        </div>
                    </div>

                    <div class="preview-breakdown">
                        <div class="breakdown-row">
                            <span><?= e(t('landing.preview_price')) ?> <span class="text-secondary-dr mono">(40%)</span></span>
                            <span class="mono text-info-dr">9 × 0.40 = <strong>3.60</strong></span>
                        </div>
                        <div class="breakdown-row">
                            <span><?= e(t('landing.preview_quality')) ?> <span class="text-secondary-dr mono">(30%)</span></span>
                            <span class="mono text-info-dr">7 × 0.30 = <strong>2.10</strong></span>
                        </div>
                        <div class="breakdown-row">
                            <span><?= e(t('landing.preview_performance')) ?> <span class="text-secondary-dr mono">(20%)</span></span>
                            <span class="mono text-info-dr">8 × 0.20 = <strong>1.60</strong></span>
                        </div>
                        <div class="breakdown-row">
                            <span><?= e(t('landing.preview_maintenance')) ?> <span class="text-secondary-dr mono">(10%)</span></span>
                            <span class="mono text-info-dr">8 × 0.10 = <strong>0.80</strong></span>
                        </div>
                    </div>

                    <div class="preview-footer mt-3 pt-3 d-flex justify-content-between align-items-center">
                        <span class="small text-secondary-dr"><?= e(t('landing.preview_formula')) ?> <code class="mono">S(j) = Σ w(i) × r(i,j)</code></span>
                        <span class="small text-success-dr mono">Σw = 100%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="section-block" id="how-it-works">
    <div class="container">
        <div class="section-header text-center">
            <span class="section-kicker"><?= e(t('landing.how_kicker')) ?></span>
            <h2 class="section-title"><?= e(t('landing.how_title')) ?></h2>
            <p class="section-subtitle"><?= e(t('landing.how_subtitle')) ?></p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="glass-card step-card h-100">
                    <div class="step-num mono">01</div>
                    <h3 class="h5 mt-3"><?= e(t('landing.step1_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.step1_desc')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="glass-card step-card h-100">
                    <div class="step-num mono">02</div>
                    <h3 class="h5 mt-3"><?= e(t('landing.step2_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.step2_desc')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="glass-card step-card h-100">
                    <div class="step-num mono">03</div>
                    <h3 class="h5 mt-3"><?= e(t('landing.step3_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.step3_desc')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="glass-card step-card h-100">
                    <div class="step-num mono">04</div>
                    <h3 class="h5 mt-3"><?= e(t('landing.step4_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.step4_desc')) ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features -->
<section class="section-block" id="features">
    <div class="container">
        <div class="section-header text-center">
            <span class="section-kicker"><?= e(t('landing.features_kicker')) ?></span>
            <h2 class="section-title"><?= e(t('landing.features_title')) ?></h2>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="glass-card feature-card h-100">
                    <div class="feature-icon icon-purple"><i data-lucide="calculator"></i></div>
                    <h3 class="h5 mt-3"><?= e(t('landing.feat1_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.feat1_desc')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="glass-card feature-card h-100">
                    <div class="feature-icon icon-blue"><i data-lucide="sliders"></i></div>
                    <h3 class="h5 mt-3"><?= e(t('landing.feat2_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.feat2_desc')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="glass-card feature-card h-100">
                    <div class="feature-icon icon-green"><i data-lucide="bar-chart-3"></i></div>
                    <h3 class="h5 mt-3"><?= e(t('landing.feat3_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.feat3_desc')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="glass-card feature-card h-100">
                    <div class="feature-icon icon-amber"><i data-lucide="layers"></i></div>
                    <h3 class="h5 mt-3"><?= e(t('landing.feat4_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.feat4_desc')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="glass-card feature-card h-100">
                    <div class="feature-icon icon-purple"><i data-lucide="archive"></i></div>
                    <h3 class="h5 mt-3"><?= e(t('landing.feat5_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.feat5_desc')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="glass-card feature-card h-100">
                    <div class="feature-icon icon-blue"><i data-lucide="shield-check"></i></div>
                    <h3 class="h5 mt-3"><?= e(t('landing.feat6_title')) ?></h3>
                    <p class="text-secondary-dr mb-0"><?= e(t('landing.feat6_desc')) ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Methodology Callout -->
<section class="section-block" id="methodology">
    <div class="container">
        <div class="glass-card cta-panel text-center">
            <span class="section-kicker"><?= e(t('landing.cta_kicker')) ?></span>
            <h2 class="section-title mt-2"><?= e(t('landing.cta_title')) ?></h2>
            <p class="section-subtitle mx-auto">
                <?= e(t('landing.cta_subtitle')) ?>
            </p>
            <div class="d-flex justify-content-center flex-wrap gap-3 mt-4">
                <a href="<?= e(app_url($loggedIn ? 'dashboard/create.php' : 'register.php')) ?>" class="btn btn-dr-primary btn-lg">
                    <?= e($loggedIn ? t('landing.cta_new_decision') : t('landing.cta_free_account')) ?>
                    <i data-lucide="arrow-right" class="icon-sm"></i>
                </a>
                <?php if (!$loggedIn): ?>
                    <a href="<?= e(app_url('login.php')) ?>" class="btn btn-dr-ghost btn-lg"><?= e(t('nav.sign_in')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<footer class="landing-footer">
    <div class="container d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2">
            <img src="<?= e(app_url('assets/images/logo-mark.svg')) ?>" alt="<?= e(t('app.name')) ?>" width="24" height="24">
            <span class="fw-semibold"><?= e(t('app.name')) ?></span>
            <span class="text-secondary-dr">· <?= e(t('app.tagline')) ?></span>
        </div>
        <div class="small text-secondary-dr">
            <?= e(t('landing.footer_credit')) ?>
        </div>
    </div>
</footer>

<?php require __DIR__ . '/includes/footer.php'; ?>
