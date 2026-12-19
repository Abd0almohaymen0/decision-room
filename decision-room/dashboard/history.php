<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_auth();

$pdo    = get_db();
$userId = (int) current_user_id();

$search = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'all');
$sort   = (string) ($_GET['sort'] ?? 'newest');

if (!in_array($status, ['all', 'completed', 'draft'], true)) {
    $status = 'all';
}
if (!in_array($sort, ['newest', 'oldest', 'updated', 'title'], true)) {
    $sort = 'newest';
}

$decisions = fetch_user_decisions($pdo, $userId, $search, $status, $sort);

$pageTitle    = t('history.title');
$pageSubtitle = t('history.subtitle');
$isDashboard  = true;
$activeNav    = 'history';

require __DIR__ . '/../includes/header.php';
?>

<!-- Filter & Search Bar -->
<div class="glass-card p-3 mb-4">
    <form method="GET" action="<?= e(app_url('dashboard/history.php')) ?>" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text dr-input-addon"><i data-lucide="search" class="icon-xs"></i></span>
                <input
                    type="text"
                    class="form-control dr-input"
                    name="q"
                    value="<?= e($search) ?>"
                    placeholder="<?= e(t('history.search_placeholder')) ?>"
                >
            </div>
        </div>
        <div class="col-6 col-md-3">
            <select class="form-select dr-input" name="status" aria-label="<?= e(t('history.filter_status_aria')) ?>">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>><?= e(t('status.all')) ?></option>
                <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>><?= e(t('status.completed')) ?></option>
                <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>><?= e(t('status.draft')) ?></option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select class="form-select dr-input" name="sort" aria-label="<?= e(t('history.sort_aria')) ?>">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= e(t('history.sort_newest')) ?></option>
                <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>><?= e(t('history.sort_oldest')) ?></option>
                <option value="updated" <?= $sort === 'updated' ? 'selected' : '' ?>><?= e(t('history.sort_updated')) ?></option>
                <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>><?= e(t('history.sort_title')) ?></option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-dr-primary w-100 btn-sm"><?= e(t('common.apply')) ?></button>
            <?php if ($search !== '' || $status !== 'all' || $sort !== 'newest'): ?>
                <a href="<?= e(app_url('dashboard/history.php')) ?>" class="btn btn-dr-ghost btn-sm" title="<?= e(t('history.reset_filters')) ?>">
                    <i data-lucide="x" class="icon-xs"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if (empty($decisions)): ?>
    <div class="glass-card empty-state text-center">
        <div class="empty-icon mx-auto mb-3">
            <i data-lucide="folder-search"></i>
        </div>
        <h3 class="h5 text-white mb-2"><?= e(t('history.empty_title')) ?></h3>
        <p class="small text-secondary-dr mb-4">
            <?= e(($search !== '' || $status !== 'all') ? t('history.empty_filtered') : t('history.empty_none')) ?>
        </p>
        <a href="<?= e(app_url('dashboard/create.php')) ?>" class="btn btn-dr-primary">
            <i data-lucide="plus" class="icon-xs"></i>
            <?= e(t('dash.create_new')) ?>
        </a>
    </div>
<?php else: ?>
    <div class="glass-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table dr-table align-middle mb-0">
                <thead>
                    <tr>
                        <th><?= e(t('history.col_decision')) ?></th>
                        <th><?= e(t('history.col_status')) ?></th>
                        <th class="text-center"><?= e(t('history.col_alternatives')) ?></th>
                        <th class="text-center"><?= e(t('history.col_criteria')) ?></th>
                        <th><?= e(t('history.col_created')) ?></th>
                        <th class="text-end"><?= e(t('history.col_actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($decisions as $dec): ?>
                        <?php
                        $isCompleted = ($dec['status'] === 'completed');
                        $decId = (int) $dec['id'];
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-white"><?= e($dec['title']) ?></div>
                                <div class="small text-secondary-dr">
                                    <?php if (!empty($dec['category'])): ?>
                                        <span class="text-accent-dr"><?= e(localize_category($dec['category'])) ?></span> ·
                                    <?php endif; ?>
                                    <?= e(tf('history.updated_prefix', format_date($dec['updated_at']))) ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge-dr <?= $isCompleted ? 'badge-success' : 'badge-warning' ?>">
                                    <span class="status-dot <?= $isCompleted ? 'dot-success' : 'dot-warning' ?>"></span>
                                    <?= e($isCompleted ? t('status.completed') : t('status.draft')) ?>
                                </span>
                            </td>
                            <td class="text-center mono"><?= e((string) $dec['options_count']) ?></td>
                            <td class="text-center mono"><?= e((string) $dec['criteria_count']) ?></td>
                            <td class="<?= is_rtl() ? '' : 'mono' ?> small text-secondary-dr"><?= e(format_date($dec['created_at'])) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <?php if ($isCompleted): ?>
                                        <a href="<?= e(app_url('dashboard/results.php?id=' . $decId)) ?>" class="btn btn-dr-primary btn-sm">
                                            <?= e(t('history.btn_results')) ?>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= e(app_url('dashboard/room.php?id=' . $decId)) ?>" class="btn btn-dr-accent-soft btn-sm">
                                            <?= e(t('dash.btn_continue')) ?>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e(app_url('dashboard/edit.php?id=' . $decId)) ?>" class="btn btn-dr-ghost btn-sm" title="<?= e(t('common.edit')) ?>">
                                        <i data-lucide="pencil" class="icon-xs"></i>
                                    </a>
                                    <button
                                        type="button"
                                        class="btn btn-dr-danger-ghost btn-sm js-delete-decision"
                                        data-decision-id="<?= e((string) $decId) ?>"
                                        data-decision-title="<?= e($dec['title']) ?>"
                                        data-redirect="dashboard/history.php"
                                        title="<?= e(t('common.delete')) ?>"
                                    >
                                        <i data-lucide="trash-2" class="icon-xs"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
