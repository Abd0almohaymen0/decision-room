<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_auth();

$decisionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($decisionId <= 0) {
    set_flash('danger', t('error.not_found'));
    redirect_to('dashboard/index.php');
}

$pdo      = get_db();
$userId   = (int) current_user_id();
$decision = fetch_owned_decision($pdo, $decisionId, $userId);

if (!$decision) {
    set_flash('danger', t('error.unauthorized'));
    redirect_to('dashboard/index.php');
}

$options       = fetch_decision_options($pdo, $decisionId);
$criteria      = fetch_decision_criteria($pdo, $decisionId);
$ratingsMatrix = fetch_decision_ratings_matrix($pdo, $decisionId);
$wsm           = calculate_wsm($options, $criteria, $ratingsMatrix);

if (!$wsm['valid']) {
    set_flash('warning', t('flash.decision_incomplete'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=5');
}

// Ensure status reflects completed if user reached valid results
if ($decision['status'] !== 'completed') {
    $upd = $pdo->prepare("UPDATE decisions SET status = 'completed', updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :user_id");
    $upd->execute([':id' => $decisionId, ':user_id' => $userId]);
    $decision['status'] = 'completed';
}

$ranked  = $wsm['ranked'];
$winners = $wsm['winners'];
$isTie   = $wsm['is_tie'];
$top     = $ranked[0];

// Prepare JSON payload for Chart.js & Live What-If Engine (strictly escaped in data attribute)
$enginePayload = [
    'decisionId' => $decisionId,
    'saveUrl'    => app_url('actions/save-whatif-weights.php'),
    'csrfToken'  => csrf_token(),
    'options'    => array_map(static fn(array $o): array => [
        'id'   => (int) $o['id'],
        'name' => (string) $o['name'],
    ], $options),
    'criteria'   => array_map(static fn(array $c): array => [
        'id'     => (int) $c['id'],
        'name'   => (string) $c['name'],
        'weight' => round((float) $c['weight'], 2),
    ], $criteria),
    'ratings'    => $ratingsMatrix,
    'original'   => $ranked,
];

$pageTitle    = tf('results.title_prefix', $decision['title']);
$pageSubtitle = t('results.subtitle');
$isDashboard  = true;
$activeNav    = 'history';
$extraScripts = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js',
    app_url('assets/js/charts.js'),
    app_url('assets/js/decision-engine.js'),
];

require __DIR__ . '/../includes/header.php';
?>

<!-- Top Action Bar -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge-dr badge-success">
            <span class="status-dot dot-success"></span>
            <?= e(t('status.completed_analysis')) ?>
        </span>
        <?php if (!empty($decision['category'])): ?>
            <span class="badge-dr badge-neutral"><?= e(localize_category($decision['category'])) ?></span>
        <?php endif; ?>
        <span class="small text-secondary-dr"><?= e(tf('results.evaluated_at', format_date($decision['updated_at'], true))) ?></span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="#what-if-studio" class="btn btn-dr-accent-soft btn-sm">
            <i data-lucide="sliders" class="icon-xs"></i>
            <?= e(t('results.btn_whatif')) ?>
        </a>
        <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=1')) ?>" class="btn btn-dr-ghost btn-sm">
            <i data-lucide="pencil" class="icon-xs"></i>
            <?= e(t('results.btn_edit_inputs')) ?>
        </a>
        <a href="<?= e(app_url('dashboard/history.php')) ?>" class="btn btn-dr-ghost btn-sm">
            <i data-lucide="history" class="icon-xs"></i>
            <?= e(t('results.btn_history')) ?>
        </a>
    </div>
</div>

<!-- A. WINNING ALTERNATIVE HERO -->
<section class="glass-card winner-hero p-4 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="winner-pill">
                    <i data-lucide="trophy" class="icon-xs"></i>
                    <?= e($isTie ? t('results.winner_pill_tie') : t('results.winner_pill_single')) ?>
                </span>
            </div>
            <?php if ($isTie): ?>
                <h2 class="h2 text-white mb-2">
                    <?= e(implode(t('common.and_join'), array_column($winners, 'name'))) ?>
                </h2>
                <p class="text-secondary-dr mb-0">
                    <?= tf('results.tie_summary', count($winners), e($top['score_fmt'])) ?>
                </p>
            <?php else: ?>
                <h2 class="h2 text-white mb-2"><?= e($top['name']) ?></h2>
                <p class="text-secondary-dr mb-0">
                    <?= tf(
                        'results.single_summary',
                        count($criteria),
                        e($ranked[1]['name'] ?? t('results.runner_up_fallback')),
                        e(number_format((float) ($wsm['runner_up_margin'] ?? 0), 2))
                    ) ?>
                </p>
            <?php endif; ?>
        </div>
        <div class="col-lg-4 text-lg-end">
            <div class="winner-score-box d-inline-block text-center">
                <div class="small text-secondary-dr text-uppercase"><?= e(t('results.final_score_label')) ?></div>
                <div class="mono winner-score-num text-gradient"><?= e($top['score_fmt']) ?></div>
                <div class="small text-secondary-dr"><?= e(tf('results.out_of_10_pct', (string) $top['percentage'])) ?></div>
            </div>
        </div>
    </div>
</section>

<!-- Mathematical Transparency Notice -->
<div class="dr-alert dr-alert-info mb-4">
    <i data-lucide="scale" class="icon-sm flex-shrink-0"></i>
    <span class="small"><?= e(t('math.disclaimer')) ?></span>
</div>

<!-- B. ALTERNATIVES RANKING & F. DECISION SUMMARY -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="glass-card p-4 h-100">
            <h3 class="h5 text-white mb-3 d-flex align-items-center gap-2">
                <i data-lucide="award" class="icon-sm text-accent-dr"></i>
                <?= e(t('results.ranking_title')) ?>
            </h3>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($ranked as $item): ?>
                    <div class="rank-card <?= $item['rank'] === 1 ? 'is-winner' : '' ?>">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <div class="d-flex align-items-center gap-3">
                                <span class="rank-badge mono">#<?= e((string) $item['rank']) ?></span>
                                <div>
                                    <div class="fw-semibold text-white"><?= e($item['name']) ?></div>
                                    <?php if (!empty($item['description'])): ?>
                                        <div class="small text-secondary-dr"><?= e($item['description']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="mono fs-5 fw-bold text-white"><?= e($item['score_fmt']) ?></div>
                                <div class="small mono text-secondary-dr">/ 10.00</div>
                            </div>
                        </div>
                        <div class="dr-progress">
                            <div class="dr-progress-bar <?= $item['rank'] === 1 ? 'bar-winner' : '' ?>" style="width: <?= e((string) $item['percentage']) ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- F. Decision Summary -->
    <div class="col-lg-5">
        <div class="glass-card p-4 h-100">
            <h3 class="h5 text-white mb-3 d-flex align-items-center gap-2">
                <i data-lucide="file-text" class="icon-sm text-info-dr"></i>
                <?= e(t('results.summary_title')) ?>
            </h3>
            <dl class="summary-dl mb-3">
                <div class="summary-row">
                    <dt><?= e(t('results.summary_decision_title')) ?></dt>
                    <dd><?= e($decision['title']) ?></dd>
                </div>
                <div class="summary-row">
                    <dt><?= e(t('results.summary_alts_compared')) ?></dt>
                    <dd class="mono"><?= e((string) count($options)) ?></dd>
                </div>
                <div class="summary-row">
                    <dt><?= e(t('results.summary_criteria_count')) ?></dt>
                    <dd class="mono"><?= e((string) count($criteria)) ?></dd>
                </div>
                <div class="summary-row">
                    <dt><?= e(t('results.summary_eval_date')) ?></dt>
                    <dd class="<?= is_rtl() ? '' : 'mono' ?>"><?= e(format_date($decision['updated_at'], true)) ?></dd>
                </div>
            </dl>

            <h4 class="small text-uppercase text-secondary-dr fw-semibold mb-2"><?= e(t('results.weight_distribution')) ?></h4>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($criteria as $crit): ?>
                    <div class="d-flex align-items-center justify-content-between small">
                        <span class="text-white"><?= e($crit['name']) ?></span>
                        <span class="mono text-accent-dr"><?= e(number_format((float) $crit['weight'], 2)) ?>%</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- C. COMPARISON CHARTS (Chart.js) -->
<section class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="glass-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h3 class="h5 text-white mb-0"><?= e(t('results.bar_chart_title')) ?></h3>
                    <p class="small text-secondary-dr mb-0"><?= e(t('results.bar_chart_subtitle')) ?></p>
                </div>
                <span class="badge-dr badge-neutral <?= is_rtl() ? '' : 'mono' ?>"><?= e(t('results.bar_chart_badge')) ?></span>
            </div>
            <div class="chart-wrap">
                <canvas id="scoreBarChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="glass-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h3 class="h5 text-white mb-0"><?= e(t('results.radar_chart_title')) ?></h3>
                    <p class="small text-secondary-dr mb-0"><?= e(t('results.radar_chart_subtitle')) ?></p>
                </div>
                <span class="badge-dr badge-neutral <?= is_rtl() ? '' : 'mono' ?>"><?= e(t('results.radar_chart_badge')) ?></span>
            </div>
            <div class="chart-wrap">
                <canvas id="criteriaRadarChart"></canvas>
            </div>
        </div>
    </div>
</section>

<!-- D. CRITERIA CONTRIBUTION BREAKDOWN -->
<section class="glass-card p-4 mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h3 class="h5 text-white mb-0"><?= e(t('results.breakdown_title')) ?></h3>
            <p class="small text-secondary-dr mb-0"><?= t('results.breakdown_subtitle') ?></p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table dr-table align-middle mb-0">
            <thead>
                <tr>
                    <th><?= e(t('room.step5_col_criterion')) ?></th>
                    <th class="text-end"><?= e(t('room.step5_col_weight')) ?></th>
                    <?php foreach ($ranked as $opt): ?>
                        <th class="text-end">
                            <?= e($opt['name']) ?>
                            <span class="badge-dr badge-neutral mono ms-1">#<?= e((string) $opt['rank']) ?></span>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($criteria as $crit): ?>
                    <?php $cId = (int) $crit['id']; ?>
                    <tr>
                        <td class="text-white fw-medium"><?= e($crit['name']) ?></td>
                        <td class="text-end mono text-accent-dr"><?= e(number_format((float) $crit['weight'], 2)) ?>%</td>
                        <?php foreach ($ranked as $opt): ?>
                            <?php $cell = $opt['breakdown'][$cId]; ?>
                            <td class="text-end mono">
                                <span class="text-white fw-semibold">+<?= e($cell['contribution_fmt']) ?></span>
                                <span class="small text-secondary-dr d-block">(<?= e((string) $cell['rating']) ?> × <?= e(number_format($cell['weight'] / 100, 2)) ?>)</span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-total-row">
                    <td class="fw-bold text-white"><?= e(t('results.final_score_label')) ?></td>
                    <td class="text-end mono fw-bold text-success-dr">100.00%</td>
                    <?php foreach ($ranked as $opt): ?>
                        <td class="text-end mono fw-bold fs-6 text-gradient"><?= e($opt['score_fmt']) ?> / 10</td>
                    <?php endforeach; ?>
                </tr>
            </tfoot>
        </table>
    </div>
</section>

<!-- E. LIVE WHAT-IF ANALYSIS STUDIO -->
<section class="glass-card p-4 whatif-studio" id="what-if-studio" data-engine="<?= e(json_encode($enginePayload, JSON_UNESCAPED_UNICODE)) ?>">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
        <div>
            <span class="section-kicker"><?= e(t('results.whatif_kicker')) ?></span>
            <h3 class="h4 text-white mb-0"><?= e(t('results.whatif_title')) ?></h3>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-dr-ghost btn-sm" id="whatIfResetBtn">
                <i data-lucide="rotate-ccw" class="icon-xs"></i>
                <?= e(t('results.whatif_reset')) ?>
            </button>
            <button type="button" class="btn btn-dr-primary btn-sm" id="whatIfSaveBtn" disabled>
                <i data-lucide="save" class="icon-xs"></i>
                <?= e(t('results.whatif_save')) ?>
            </button>
        </div>
    </div>
    <p class="small text-secondary-dr mb-4">
        <?= t('results.whatif_desc') ?>
    </p>

    <!-- Winner Change Alert Banner (Hidden unless winner changes) -->
    <div class="dr-alert dr-alert-warning d-none mb-4" id="whatIfWinnerBanner" role="status">
        <i data-lucide="zap" class="icon-sm flex-shrink-0"></i>
        <div id="whatIfWinnerBannerText"></div>
    </div>

    <!-- Save Feedback Banner -->
    <div class="dr-alert d-none mb-4" id="whatIfSaveFeedback" role="status"></div>

    <div class="row g-4">
        <!-- Weight Sliders Column -->
        <div class="col-lg-5">
            <div class="weight-meter-card mb-3" id="whatIfWeightCard">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small text-secondary-dr text-uppercase fw-semibold"><?= e(t('results.whatif_total_label')) ?></span>
                    <span class="mono fw-bold fs-5" id="whatIfWeightTotal">100.00%</span>
                </div>
                <div class="small" id="whatIfWeightHint"><?= e(t('results.whatif_hint_default')) ?></div>
            </div>

            <div class="d-flex flex-column gap-3" id="whatIfControls">
                <?php foreach ($criteria as $crit): ?>
                    <?php
                    $cId = (int) $crit['id'];
                    $w   = round((float) $crit['weight'], 2);
                    ?>
                    <div class="whatif-control-row">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="small fw-medium text-white mb-0" for="whatif_num_<?= e((string) $cId) ?>">
                                <?= e($crit['name']) ?>
                            </label>
                            <span class="small text-secondary-dr"><?= e(tf('results.whatif_original_weight', number_format($w, 2))) ?></span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <input
                                type="range"
                                class="form-range dr-range flex-grow-1 js-whatif-slider"
                                min="0"
                                max="100"
                                step="1"
                                value="<?= e((string) $w) ?>"
                                data-criterion-id="<?= e((string) $cId) ?>"
                            >
                            <div class="input-group input-group-sm" style="width: 105px;">
                                <input
                                    type="number"
                                    class="form-control dr-input mono text-end js-whatif-number"
                                    id="whatif_num_<?= e((string) $cId) ?>"
                                    min="0"
                                    max="100"
                                    step="0.5"
                                    value="<?= e((string) $w) ?>"
                                    data-criterion-id="<?= e((string) $cId) ?>"
                                >
                                <span class="input-group-text dr-input-addon mono">%</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Original vs Modified Comparison Column -->
        <div class="col-lg-7">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="comparison-box h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h4 class="h6 text-secondary-dr text-uppercase mb-0"><?= e(t('results.whatif_orig_ranking')) ?></h4>
                            <span class="badge-dr badge-neutral <?= is_rtl() ? '' : 'mono' ?>"><?= e(t('results.whatif_saved_badge')) ?></span>
                        </div>
                        <div id="whatIfOriginalList" class="d-flex flex-column gap-2">
                            <?php foreach ($ranked as $item): ?>
                                <div class="mini-rank-row <?= $item['rank'] === 1 ? 'is-top' : '' ?>">
                                    <span class="mono fw-bold">#<?= e((string) $item['rank']) ?></span>
                                    <span class="flex-grow-1 text-truncate text-white"><?= e($item['name']) ?></span>
                                    <span class="mono fw-semibold text-info-dr"><?= e($item['score_fmt']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="comparison-box comparison-box-live h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h4 class="h6 text-white text-uppercase mb-0"><?= e(t('results.whatif_mod_ranking')) ?></h4>
                            <span class="badge-dr badge-accent <?= is_rtl() ? '' : 'mono' ?>" id="whatIfLiveBadge"><?= e(t('results.whatif_live_badge')) ?></span>
                        </div>
                        <div id="whatIfModifiedList" class="d-flex flex-column gap-2">
                            <?php foreach ($ranked as $item): ?>
                                <div class="mini-rank-row <?= $item['rank'] === 1 ? 'is-top' : '' ?>">
                                    <span class="mono fw-bold">#<?= e((string) $item['rank']) ?></span>
                                    <span class="flex-grow-1 text-truncate text-white"><?= e($item['name']) ?></span>
                                    <span class="mono fw-semibold text-accent-dr"><?= e($item['score_fmt']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
