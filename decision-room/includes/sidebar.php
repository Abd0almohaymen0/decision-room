<?php
declare(strict_types=1);

$user = current_user();
$initials = 'DR';
if ($user && !empty($user['name'])) {
    $parts = preg_split('/\s+/u', trim($user['name'])) ?: [];
    $first = isset($parts[0]) ? mb_substr($parts[0], 0, 1, 'UTF-8') : '';
    $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1, 'UTF-8') : '';
    $computed = mb_strtoupper($first . $second, 'UTF-8');
    if ($computed !== '') {
        $initials = $computed;
    }
}
?>
<aside class="app-sidebar" id="appSidebar" aria-label="<?= e(t('common.workspace_nav')) ?>">
    <div class="sidebar-header">
        <a href="<?= e(app_url('dashboard/index.php')) ?>" class="brand-lockup">
            <img src="<?= e(app_url('assets/images/logo-mark.svg')) ?>" alt="<?= e(t('app.name')) ?>" class="brand-mark">
            <div>
                <span class="brand-title"><?= e(t('app.name')) ?></span>
                <span class="brand-sub"><?= e(t('app.workspace_sub')) ?></span>
            </div>
        </a>
        <button type="button" class="btn-icon d-lg-none" id="sidebarClose" aria-label="<?= e(t('common.close_nav')) ?>">
            <i data-lucide="x"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <span class="sidebar-label"><?= e(t('sidebar.section_workspace')) ?></span>
        <a href="<?= e(app_url('dashboard/index.php')) ?>" class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
            <i data-lucide="layout-dashboard"></i>
            <span><?= e(t('nav.dashboard')) ?></span>
        </a>
        <a href="<?= e(app_url('dashboard/create.php')) ?>" class="sidebar-link <?= $activeNav === 'create' ? 'active' : '' ?>">
            <i data-lucide="plus-circle"></i>
            <span><?= e(t('nav.new_decision')) ?></span>
        </a>
        <a href="<?= e(app_url('dashboard/history.php')) ?>" class="sidebar-link <?= $activeNav === 'history' ? 'active' : '' ?>">
            <i data-lucide="history"></i>
            <span><?= e(t('nav.history')) ?></span>
        </a>

        <span class="sidebar-label mt-4"><?= e(t('sidebar.section_platform')) ?></span>
        <a href="<?= e(app_url('index.php')) ?>" class="sidebar-link">
            <i data-lucide="globe"></i>
            <span><?= e(t('nav.home')) ?></span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-chip">
            <div class="user-avatar"><?= e($initials) ?></div>
            <div class="user-meta">
                <div class="user-name"><?= e($user['name'] ?? t('common.user')) ?></div>
                <div class="user-email"><?= e($user['email'] ?? '') ?></div>
            </div>
        </div>
        <form action="<?= e(app_url('logout.php')) ?>" method="POST" class="mt-3">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-dr-ghost w-100 justify-content-center btn-sm">
                <i data-lucide="log-out" class="icon-xs"></i>
                <span><?= e(t('nav.sign_out')) ?></span>
            </button>
        </form>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
