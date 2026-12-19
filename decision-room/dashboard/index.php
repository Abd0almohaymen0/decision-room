<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_auth();

$pdo    = get_db();
$user   = current_user();
$userId = (int) $user['id'];

$stats           = fetch_user_dashboard_stats($pdo, $userId);
$recentDecisions = fetch_user_decisions($pdo, $userId, '', 'all', 'updated', 6);

$pageTitle    = t('dash.title');
$pageSubtitle = tf('dash.subtitle', $user['name']);
$isDashboard  = true;
$activeNav    = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<!-- KPI Summary Row -->
<section class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="glass-card kpi-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="kpi-label"><?= e(t('dash.kpi_total')) ?></span>
                    <div class="kpi-value mono"><?= e((string) $stats['total']) ?></div>
                </div>
                <div class="kpi-icon icon-purple">
                    <i data-lucide="layers"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card kpi-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="kpi-label"><?= e(t('dash.kpi_completed')) ?></span>
                    <div class="kpi-value mono text-success-dr"><?= e((string) $stats['completed']) ?></div>
                </div>
                <div class="kpi-icon icon-green">
                    <i data-lucide="check-circle-2"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card kpi-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="kpi-label"><?= e(t('dash.kpi_drafts')) ?></span>
                    <div class="kpi-value mono text-warning-dr"><?= e((string) $stats['draft']) ?></div>
                </div>
                <div class="kpi-icon icon-amber">
                    <i data-lucide="file-edit"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Recent Decisions Header -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h5 mb-0 text-white"><?= e(t('dash.recent_title')) ?></h2>
        <p class="small text-secondary-dr mb-0"><?= e(t('dash.recent_subtitle')) ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php if ($stats['total'] > 0): ?>
            <a href="<?= e(app_url('dashboard/history.php')) ?>" class="btn btn-dr-ghost btn-sm">
                <?= e(t('dash.view_all_history')) ?>
                <i data-lucide="arrow-right" class="icon-xs"></i>
            </a>
        <?php endif; ?>
        <a href="<?= e(app_url('dashboard/create.php')) ?>" class="btn btn-dr-primary btn-sm">
            <i data-lucide="plus" class="icon-xs"></i>
            <?= e(t('dash.create_new')) ?>
        </a>
    </div>
</div>

<?php if (empty($recentDecisions)): ?>
    <!-- Polished Empty State -->
    <div class="glass-card empty-state text-center">
        <div class="empty-icon mx-auto mb-3">
            <i data-lucide="compass"></i>
        </div>
        <h3 class="h4 text-white mb-2"><?= e(t('dash.empty_title')) ?></h3>
        <p class="text-secondary-dr mx-auto mb-4" style="max-width: 480px;">
            <?= e(t('dash.empty_body')) ?>
        </p>
        <a href="<?= e(app_url('dashboard/create.php')) ?>" class="btn btn-dr-primary btn-lg">
            <i data-lucide="plus-circle" class="icon-sm"></i>
            <?= e(t('dash.empty_cta')) ?>
        </a>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($recentDecisions as $dec): ?>
            <?php
            $isCompleted = ($dec['status'] === 'completed');
            $decId = (int) $dec['id'];
            ?>
            <div class="col-md-6 col-xl-4">
                <article class="glass-card decision-card h-100 d-flex flex-column">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <span class="badge-dr <?= $isCompleted ? 'badge-success' : 'badge-warning' ?>">
                            <span class="status-dot <?= $isCompleted ? 'dot-success' : 'dot-warning' ?>"></span>
                            <?= e($isCompleted ? t('status.completed') : t('status.draft')) ?>
                        </span>
                        <?php if (!empty($dec['category'])): ?>
                            <span class="badge-dr badge-neutral"><?= e(localize_category($dec['category'])) ?></span>
                        <?php endif; ?>
                    </div>

                    <h3 class="h5 text-white mb-2"><?= e($dec['title']) ?></h3>
                    <p class="small text-secondary-dr mb-3 flex-grow-1 decision-excerpt">
                        <?= !empty($dec['description']) ? e($dec['description']) : e(t('common.no_description')) ?>
                    </p>

                    <div class="decision-meta mb-3">
                        <span class="meta-item">
                            <i data-lucide="calendar" class="icon-xs"></i>
                            <?= e(format_date($dec['created_at'])) ?>
                        </span>
                        <span class="meta-item">
                            <i data-lucide="git-branch" class="icon-xs"></i>
                            <span class="mono"><?= e((string) $dec['options_count']) ?></span>
                            <?= e(((int) $dec['options_count'] === 1) ? t('dash.meta_alt_one') : t('dash.meta_alt_many')) ?>
                        </span>
                        <span class="meta-item">
                            <i data-lucide="sliders-horizontal" class="icon-xs"></i>
                            <span class="mono"><?= e((string) $dec['criteria_count']) ?></span>
                            <?= e(t('dash.meta_criteria')) ?>
                        </span>
                    </div>

                    <div class="d-flex align-items-center gap-2 pt-3 border-top border-dr">
                        <?php if ($isCompleted): ?>
                            <a href="<?= e(app_url('dashboard/results.php?id=' . $decId)) ?>" class="btn btn-dr-primary btn-sm flex-grow-1">
                                <i data-lucide="bar-chart-2" class="icon-xs"></i>
                                <?= e(t('dash.btn_view_results')) ?>
                            </a>
                        <?php else: ?>
                            <a href="<?= e(app_url('dashboard/room.php?id=' . $decId)) ?>" class="btn btn-dr-accent-soft btn-sm flex-grow-1">
                                <i data-lucide="play" class="icon-xs"></i>
                                <?= e(t('dash.btn_continue')) ?>
                            </a>
                        <?php endif; ?>
                        <a href="<?= e(app_url('dashboard/edit.php?id=' . $decId)) ?>" class="btn btn-dr-ghost btn-sm" title="<?= e(t('dash.title_edit')) ?>">
                            <i data-lucide="pencil" class="icon-xs"></i>
                        </a>
                        <button
                            type="button"
                            class="btn btn-dr-danger-ghost btn-sm js-delete-decision"
                            data-decision-id="<?= e((string) $decId) ?>"
                            data-decision-title="<?= e($dec['title']) ?>"
                            data-redirect="dashboard/index.php"
                            title="<?= e(t('dash.title_delete')) ?>"
                        >
                            <i data-lucide="trash-2" class="icon-xs"></i>
                        </button>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
