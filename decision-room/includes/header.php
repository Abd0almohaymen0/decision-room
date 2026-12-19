<?php
declare(strict_types=1);

$pageTitle    = $pageTitle ?? t('app.name');
$bodyClass    = $bodyClass ?? '';
$isDashboard  = $isDashboard ?? false;
$activeNav    = $activeNav ?? '';
$extraScripts = $extraScripts ?? [];
$flashes      = consume_flashes();
$lang         = current_lang();
$dir          = html_dir();
$rtl          = is_rtl();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(t('app.name')) ?></title>
    <meta name="description" content="<?= e(t('app.meta_description')) ?>">

    <!-- Typography: Cairo (Arabic) + Inter + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 (RTL for Arabic / Standard LTR for English) -->
    <?php if ($rtl): ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>

    <!-- DECISION ROOM Design System -->
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
    <?php if ($isDashboard): ?>
        <link rel="stylesheet" href="<?= e(app_url('assets/css/dashboard.css')) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/responsive.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="ambient-backdrop" aria-hidden="true">
    <div class="ambient-orb orb-purple"></div>
    <div class="ambient-orb orb-blue"></div>
</div>
<?php if ($isDashboard): ?>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="app-main">
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn-icon d-lg-none" id="sidebarToggle" aria-label="<?= e(t('common.toggle_nav')) ?>">
                    <i data-lucide="menu"></i>
                </button>
                <div>
                    <h1 class="topbar-title mb-0"><?= e($pageTitle) ?></h1>
                    <?php if (!empty($pageSubtitle)): ?>
                        <p class="topbar-subtitle mb-0"><?= e($pageSubtitle) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?= render_lang_switcher() ?>
                <a href="<?= e(app_url('dashboard/create.php')) ?>" class="btn btn-dr-primary btn-sm">
                    <i data-lucide="plus" class="icon-xs"></i>
                    <span class="d-none d-sm-inline"><?= e(t('nav.new_decision')) ?></span>
                </a>
            </div>
        </header>
        <main class="app-content">
            <?php if (!empty($flashes)): ?>
                <div class="flash-stack mb-4">
                    <?php foreach ($flashes as $flash): ?>
                        <?php
                        $type = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true)
                            ? $flash['type']
                            : 'info';
                        ?>
                        <div class="dr-alert dr-alert-<?= e($type) ?> alert-dismissible fade show" role="alert">
                            <i data-lucide="<?= $type === 'success' ? 'check-circle-2' : ($type === 'danger' ? 'alert-octagon' : 'alert-triangle') ?>" class="icon-sm"></i>
                            <span><?= e($flash['message']) ?></span>
                            <button type="button" class="dr-alert-close" data-bs-dismiss="alert" aria-label="<?= e(t('common.close')) ?>">
                                <i data-lucide="x" class="icon-xs"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
<?php else: ?>
    <?php if (!empty($flashes) && empty($hideGlobalFlashes)): ?>
        <div class="container pt-3">
            <div class="flash-stack">
                <?php foreach ($flashes as $flash): ?>
                    <?php
                    $type = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true)
                        ? $flash['type']
                        : 'info';
                    ?>
                    <div class="dr-alert dr-alert-<?= e($type) ?> alert-dismissible fade show" role="alert">
                        <i data-lucide="<?= $type === 'success' ? 'check-circle-2' : ($type === 'danger' ? 'alert-octagon' : 'alert-triangle') ?>" class="icon-sm"></i>
                        <span><?= e($flash['message']) ?></span>
                        <button type="button" class="dr-alert-close" data-bs-dismiss="alert" aria-label="<?= e(t('common.close')) ?>">
                            <i data-lucide="x" class="icon-xs"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
