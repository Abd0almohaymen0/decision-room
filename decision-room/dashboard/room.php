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
$readiness     = validate_decision_readiness($options, $criteria, $ratingsMatrix);
$categories    = get_decision_categories();

// Determine active step (1 to 5), auto-guiding if step param is omitted
$requestedStep = filter_input(INPUT_GET, 'step', FILTER_VALIDATE_INT);
if ($requestedStep === null || $requestedStep === false) {
    if (count($options) < MIN_OPTIONS) {
        $step = 2;
    } elseif (count($criteria) < MIN_CRITERIA || abs($readiness['weight_total'] - REQUIRED_WEIGHT_TOTAL) > WEIGHT_TOLERANCE) {
        $step = 3;
    } elseif ($readiness['ratings_count'] < $readiness['expected_ratings']) {
        $step = 4;
    } else {
        $step = 5;
    }
} else {
    $step = max(1, min(5, (int) $requestedStep));
}

$stepsMeta = [
    1 => ['label' => t('step.info'),     'done' => true],
    2 => ['label' => t('step.options'),  'done' => count($options) >= MIN_OPTIONS && count($options) <= MAX_OPTIONS],
    3 => ['label' => t('step.criteria'), 'done' => count($criteria) >= MIN_CRITERIA && abs($readiness['weight_total'] - REQUIRED_WEIGHT_TOTAL) <= WEIGHT_TOLERANCE],
    4 => ['label' => t('step.ratings'),  'done' => $readiness['expected_ratings'] > 0 && $readiness['ratings_count'] === $readiness['expected_ratings']],
    5 => ['label' => t('step.review'),   'done' => $decision['status'] === 'completed' && $readiness['valid']],
];

$pageTitle    = $decision['title'];
$pageSubtitle = tf('room.subtitle', $step, $stepsMeta[$step]['label']);
$isDashboard  = true;
$activeNav    = 'history';
$extraScripts = [app_url('assets/js/decision-builder.js')];

require __DIR__ . '/../includes/header.php';
?>

<!-- Multi-Step Progress Navigation -->
<div class="glass-card p-3 mb-4">
    <div class="builder-stepper">
        <?php foreach ($stepsMeta as $num => $meta): ?>
            <?php
            $stateClass = '';
            if ($num === $step) {
                $stateClass = 'is-active';
            } elseif ($meta['done']) {
                $stateClass = 'is-complete';
            }
            ?>
            <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=' . $num)) ?>" class="stepper-item <?= e($stateClass) ?>">
                <span class="stepper-circle mono">
                    <?php if ($meta['done'] && $num !== $step): ?>
                        <i data-lucide="check" class="icon-xs"></i>
                    <?php else: ?>
                        <?= e((string) $num) ?>
                    <?php endif; ?>
                </span>
                <span class="stepper-text"><?= e($meta['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($step === 1): ?>
    <!-- ====================================================================
         STEP 1: DECISION INFORMATION
         ==================================================================== -->
    <div class="glass-card p-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="step-pill <?= is_rtl() ? '' : 'mono' ?>"><?= e(tf('step.pill', 1)) ?></span>
                <h2 class="h5 mb-0 text-white"><?= e(t('create.heading')) ?></h2>
            </div>
            <?php if ($decision['status'] === 'completed'): ?>
                <a href="<?= e(app_url('dashboard/results.php?id=' . $decisionId)) ?>" class="btn btn-dr-ghost btn-sm">
                    <i data-lucide="bar-chart-2" class="icon-xs"></i>
                    <?= e(t('room.view_current_results')) ?>
                </a>
            <?php endif; ?>
        </div>

        <form action="<?= e(app_url('actions/update-decision.php')) ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="decision_id" value="<?= e((string) $decisionId) ?>">

            <div class="mb-3">
                <label for="title" class="form-label dr-label"><?= e(t('create.field_title')) ?> <span class="text-danger-dr">*</span></label>
                <input
                    type="text"
                    class="form-control dr-input"
                    id="title"
                    name="title"
                    value="<?= e($decision['title']) ?>"
                    required
                    minlength="3"
                    maxlength="150"
                >
            </div>

            <div class="mb-3">
                <label for="category" class="form-label dr-label"><?= e(t('create.field_category')) ?></label>
                <select class="form-select dr-input" id="category" name="category">
                    <option value=""><?= e(t('create.field_category_placeholder')) ?></option>
                    <?php foreach ($categories as $catKey => $catLabel): ?>
                        <option value="<?= e($catKey) ?>" <?= ($decision['category'] === $catKey) ? 'selected' : '' ?>>
                            <?= e($catLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4">
                <label for="description" class="form-label dr-label"><?= e(t('create.field_desc_simple')) ?></label>
                <textarea class="form-control dr-input" id="description" name="description" rows="4"><?= e($decision['description'] ?? '') ?></textarea>
            </div>

            <div class="d-flex justify-content-between flex-wrap gap-2 pt-3 border-top border-dr">
                <a href="<?= e(app_url('dashboard/index.php')) ?>" class="btn btn-dr-ghost">
                    <i data-lucide="arrow-left" class="icon-xs"></i>
                    <?= e(t('nav.dashboard')) ?>
                </a>
                <button type="submit" class="btn btn-dr-primary">
                    <?= e(t('room.step1_submit')) ?>
                    <i data-lucide="arrow-right" class="icon-xs"></i>
                </button>
            </div>
        </form>
    </div>

<?php elseif ($step === 2): ?>
    <!-- ====================================================================
         STEP 2: ALTERNATIVES (2 to 5)
         ==================================================================== -->
    <?php
    $displayOptions = $options;
    while (count($displayOptions) < MIN_OPTIONS) {
        $displayOptions[] = ['id' => 0, 'name' => '', 'description' => ''];
    }
    ?>
    <div class="glass-card p-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
                <span class="step-pill <?= is_rtl() ? '' : 'mono' ?>"><?= e(tf('step.pill', 2)) ?></span>
                <h2 class="h5 mb-0 text-white"><?= e(t('room.step2_heading')) ?></h2>
            </div>
            <span class="badge-dr badge-neutral <?= is_rtl() ? '' : 'mono' ?>" id="optionsCountBadge">
                <?= e(tf('room.step2_count_badge', count($displayOptions), MAX_OPTIONS)) ?>
            </span>
        </div>
        <p class="small text-secondary-dr mb-4">
            <?= tf('room.step2_intro', MIN_OPTIONS, MAX_OPTIONS) ?>
        </p>

        <form action="<?= e(app_url('actions/save-options.php')) ?>" method="POST" id="optionsForm">
            <?= csrf_field() ?>
            <input type="hidden" name="decision_id" value="<?= e((string) $decisionId) ?>">

            <div id="optionsContainer" class="d-flex flex-column gap-3" data-min="<?= e((string) MIN_OPTIONS) ?>" data-max="<?= e((string) MAX_OPTIONS) ?>">
                <?php foreach ($displayOptions as $idx => $opt): ?>
                    <div class="builder-row option-row">
                        <input type="hidden" name="option_id[]" value="<?= e((string) ($opt['id'] ?? 0)) ?>">
                        <div class="row g-3 align-items-start">
                            <div class="col-md-5">
                                <label class="form-label dr-label"><?= e(t('room.alt_name_label')) ?> <span class="text-danger-dr">*</span></label>
                                <input
                                    type="text"
                                    class="form-control dr-input"
                                    name="option_name[]"
                                    value="<?= e($opt['name'] ?? '') ?>"
                                    placeholder="<?= e(tf('room.alt_name_placeholder', $idx + 1)) ?>"
                                    required
                                    maxlength="120"
                                >
                            </div>
                            <div class="col-md-6">
                                <label class="form-label dr-label"><?= e(t('room.alt_notes_label')) ?> <span class="text-secondary-dr fw-normal"><?= e(t('common.optional')) ?></span></label>
                                <input
                                    type="text"
                                    class="form-control dr-input"
                                    name="option_description[]"
                                    value="<?= e($opt['description'] ?? '') ?>"
                                    placeholder="<?= e(t('room.alt_notes_placeholder')) ?>"
                                >
                            </div>
                            <div class="col-md-1 d-flex align-items-end justify-content-end pt-md-4">
                                <button type="button" class="btn btn-dr-danger-ghost btn-sm js-remove-option" title="<?= e(t('room.alt_remove_title')) ?>">
                                    <i data-lucide="trash-2" class="icon-xs"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-3">
                <button type="button" class="btn btn-dr-accent-soft btn-sm" id="addOptionBtn">
                    <i data-lucide="plus" class="icon-xs"></i>
                    <?= e(t('room.alt_add_btn')) ?>
                </button>
            </div>

            <div class="d-flex justify-content-between flex-wrap gap-2 mt-4 pt-3 border-top border-dr">
                <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=1')) ?>" class="btn btn-dr-ghost">
                    <i data-lucide="arrow-left" class="icon-xs"></i>
                    <?= e(t('room.step2_back')) ?>
                </a>
                <button type="submit" class="btn btn-dr-primary">
                    <?= e(t('room.step2_submit')) ?>
                    <i data-lucide="arrow-right" class="icon-xs"></i>
                </button>
            </div>
        </form>
    </div>

<?php elseif ($step === 3): ?>
    <!-- ====================================================================
         STEP 3: EVALUATION CRITERIA & WEIGHTS (2 to 8, Total = 100%)
         ==================================================================== -->
    <?php
    $displayCriteria = $criteria;
    if (empty($displayCriteria)) {
        $displayCriteria = [
            ['id' => 0, 'name' => '', 'description' => '', 'weight' => '50.00'],
            ['id' => 0, 'name' => '', 'description' => '', 'weight' => '50.00'],
        ];
    }
    ?>
    <div class="glass-card p-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
                <span class="step-pill <?= is_rtl() ? '' : 'mono' ?>"><?= e(tf('step.pill', 3)) ?></span>
                <h2 class="h5 mb-0 text-white"><?= e(t('room.step3_heading')) ?></h2>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-dr-ghost btn-sm" id="distributeWeightsBtn">
                    <i data-lucide="scale" class="icon-xs"></i>
                    <?= e(t('room.step3_distribute')) ?>
                </button>
                <span class="badge-dr badge-neutral <?= is_rtl() ? '' : 'mono' ?>" id="criteriaCountBadge">
                    <?= e(tf('room.step3_count_badge', count($displayCriteria), MAX_CRITERIA)) ?>
                </span>
            </div>
        </div>
        <p class="small text-secondary-dr mb-4">
            <?= tf('room.step3_intro', MIN_CRITERIA, MAX_CRITERIA) ?>
        </p>

        <!-- Prominent Live Weight Total Indicator -->
        <div class="weight-meter-card mb-4" id="weightMeterCard">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                <div>
                    <span class="small text-secondary-dr text-uppercase fw-semibold"><?= e(t('room.weight_total_label')) ?></span>
                    <div class="small" id="weightStatusMessage"><?= e(t('room.weight_status_default')) ?></div>
                </div>
                <div class="mono weight-total-num" id="weightTotalValue">0.00%</div>
            </div>
            <div class="dr-progress">
                <div class="dr-progress-bar" id="weightProgressBar" style="width: 0%;"></div>
            </div>
        </div>

        <form action="<?= e(app_url('actions/save-criteria.php')) ?>" method="POST" id="criteriaForm">
            <?= csrf_field() ?>
            <input type="hidden" name="decision_id" value="<?= e((string) $decisionId) ?>">

            <div id="criteriaContainer" class="d-flex flex-column gap-3" data-min="<?= e((string) MIN_CRITERIA) ?>" data-max="<?= e((string) MAX_CRITERIA) ?>">
                <?php foreach ($displayCriteria as $idx => $crit): ?>
                    <div class="builder-row criterion-row">
                        <input type="hidden" name="criterion_id[]" value="<?= e((string) ($crit['id'] ?? 0)) ?>">
                        <div class="row g-3 align-items-start">
                            <div class="col-md-4">
                                <label class="form-label dr-label"><?= e(t('room.crit_name_label')) ?> <span class="text-danger-dr">*</span></label>
                                <input
                                    type="text"
                                    class="form-control dr-input"
                                    name="criterion_name[]"
                                    value="<?= e($crit['name'] ?? '') ?>"
                                    placeholder="<?= e(t('room.crit_name_placeholder')) ?>"
                                    required
                                    maxlength="120"
                                >
                            </div>
                            <div class="col-md-5">
                                <label class="form-label dr-label"><?= e(t('create.field_desc_simple')) ?> <span class="text-secondary-dr fw-normal"><?= e(t('common.optional')) ?></span></label>
                                <input
                                    type="text"
                                    class="form-control dr-input"
                                    name="criterion_description[]"
                                    value="<?= e($crit['description'] ?? '') ?>"
                                    placeholder="<?= e(t('room.crit_desc_placeholder')) ?>"
                                >
                            </div>
                            <div class="col-md-2">
                                <label class="form-label dr-label"><?= e(t('room.crit_weight_label')) ?> <span class="text-danger-dr">*</span></label>
                                <input
                                    type="number"
                                    class="form-control dr-input mono js-weight-input"
                                    name="criterion_weight[]"
                                    value="<?= e((string) ($crit['weight'] ?? '0')) ?>"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    required
                                >
                            </div>
                            <div class="col-md-1 d-flex align-items-end justify-content-end pt-md-4">
                                <button type="button" class="btn btn-dr-danger-ghost btn-sm js-remove-criterion" title="<?= e(t('room.crit_remove_title')) ?>">
                                    <i data-lucide="trash-2" class="icon-xs"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-3">
                <button type="button" class="btn btn-dr-accent-soft btn-sm" id="addCriterionBtn">
                    <i data-lucide="plus" class="icon-xs"></i>
                    <?= e(t('room.crit_add_btn')) ?>
                </button>
            </div>

            <div class="d-flex justify-content-between flex-wrap gap-2 mt-4 pt-3 border-top border-dr">
                <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=2')) ?>" class="btn btn-dr-ghost">
                    <i data-lucide="arrow-left" class="icon-xs"></i>
                    <?= e(t('room.step3_back')) ?>
                </a>
                <button type="submit" class="btn btn-dr-primary" id="saveCriteriaBtn">
                    <?= e(t('room.step3_submit')) ?>
                    <i data-lucide="arrow-right" class="icon-xs"></i>
                </button>
            </div>
        </form>
    </div>

<?php elseif ($step === 4): ?>
    <!-- ====================================================================
         STEP 4: NUMERICAL RATING MATRIX (1 to 10)
         ==================================================================== -->
    <div class="glass-card p-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
                <span class="step-pill <?= is_rtl() ? '' : 'mono' ?>"><?= e(tf('step.pill', 4)) ?></span>
                <h2 class="h5 mb-0 text-white"><?= e(t('room.step4_heading')) ?></h2>
            </div>
            <span class="badge-dr badge-accent <?= is_rtl() ? '' : 'mono' ?>"><?= e(t('room.step4_scale_badge')) ?></span>
        </div>

        <div class="dr-alert dr-alert-info mb-4">
            <i data-lucide="info" class="icon-sm flex-shrink-0"></i>
            <span class="small">
                <?= t('room.step4_rule') ?>
            </span>
        </div>

        <?php if (count($options) < MIN_OPTIONS || count($criteria) < MIN_CRITERIA): ?>
            <div class="dr-alert dr-alert-warning">
                <i data-lucide="alert-triangle" class="icon-sm"></i>
                <span><?= e(t('room.step4_prereq_warning')) ?></span>
            </div>
        <?php else: ?>
            <form action="<?= e(app_url('actions/save-ratings.php')) ?>" method="POST" id="ratingsForm">
                <?= csrf_field() ?>
                <input type="hidden" name="decision_id" value="<?= e((string) $decisionId) ?>">

                <div class="table-responsive">
                    <table class="table dr-table rating-matrix-table align-middle">
                        <thead>
                            <tr>
                                <th style="min-width: 200px;"><?= e(t('room.step4_col_criterion')) ?></th>
                                <?php foreach ($options as $opt): ?>
                                    <th class="text-center" style="min-width: 170px;">
                                        <div class="text-white fw-semibold"><?= e($opt['name']) ?></div>
                                        <div class="small text-info-dr mt-1">
                                            <?= e(t('room.step4_live_prefix')) ?> <span class="mono js-live-opt-score" data-option-id="<?= e((string) $opt['id']) ?>">—</span>
                                        </div>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($criteria as $crit): ?>
                                <?php $cId = (int) $crit['id']; ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-white"><?= e($crit['name']) ?></div>
                                        <div class="small text-secondary-dr">
                                            <?= e(t('room.step4_weight_prefix')) ?> <span class="mono text-accent-dr"><?= e(number_format((float) $crit['weight'], 2)) ?>%</span>
                                        </div>
                                        <?php if (!empty($crit['description'])): ?>
                                            <div class="small text-secondary-dr mt-1"><?= e($crit['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <?php foreach ($options as $opt): ?>
                                        <?php
                                        $oId = (int) $opt['id'];
                                        $val = $ratingsMatrix[$cId][$oId] ?? 5;
                                        ?>
                                        <td>
                                            <div class="rating-cell">
                                                <input
                                                    type="range"
                                                    class="form-range dr-range js-rating-slider"
                                                    min="<?= e((string) MIN_RATING) ?>"
                                                    max="<?= e((string) MAX_RATING) ?>"
                                                    step="1"
                                                    value="<?= e((string) $val) ?>"
                                                    data-target="rating_<?= e((string) $cId) ?>_<?= e((string) $oId) ?>"
                                                >
                                                <input
                                                    type="number"
                                                    class="form-control dr-input dr-input-compact mono text-center js-rating-number"
                                                    id="rating_<?= e((string) $cId) ?>_<?= e((string) $oId) ?>"
                                                    name="ratings[<?= e((string) $cId) ?>][<?= e((string) $oId) ?>]"
                                                    min="<?= e((string) MIN_RATING) ?>"
                                                    max="<?= e((string) MAX_RATING) ?>"
                                                    step="1"
                                                    value="<?= e((string) $val) ?>"
                                                    data-option-id="<?= e((string) $oId) ?>"
                                                    data-weight="<?= e((string) $crit['weight']) ?>"
                                                    required
                                                >
                                            </div>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between flex-wrap gap-2 mt-4 pt-3 border-top border-dr">
                    <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=3')) ?>" class="btn btn-dr-ghost">
                        <i data-lucide="arrow-left" class="icon-xs"></i>
                        <?= e(t('room.step4_back')) ?>
                    </a>
                    <button type="submit" class="btn btn-dr-primary">
                        <?= e(t('room.step4_submit')) ?>
                        <i data-lucide="arrow-right" class="icon-xs"></i>
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>

<?php else: ?>
    <!-- ====================================================================
         STEP 5: REVIEW & CALCULATE RESULTS
         ==================================================================== -->
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="glass-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="step-pill <?= is_rtl() ? '' : 'mono' ?>"><?= e(tf('step.pill', 5)) ?></span>
                        <h2 class="h5 mb-0 text-white"><?= e(t('room.step5_heading')) ?></h2>
                    </div>
                    <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=1')) ?>" class="btn btn-dr-ghost btn-sm">
                        <i data-lucide="pencil" class="icon-xs"></i>
                        <?= e(t('room.step5_edit_info')) ?>
                    </a>
                </div>

                <h3 class="h5 text-white mb-1"><?= e($decision['title']) ?></h3>
                <?php if (!empty($decision['category'])): ?>
                    <span class="badge-dr badge-neutral mb-2"><?= e(localize_category($decision['category'])) ?></span>
                <?php endif; ?>
                <p class="small text-secondary-dr mb-0">
                    <?= !empty($decision['description']) ? e($decision['description']) : e(t('common.no_context')) ?>
                </p>
            </div>

            <!-- Alternatives & Criteria Summary -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="glass-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h3 class="h6 text-white mb-0"><?= e(tf('room.step5_alts_title', count($options))) ?></h3>
                            <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=2')) ?>" class="small"><?= e(t('common.edit')) ?></a>
                        </div>
                        <?php if (empty($options)): ?>
                            <p class="small text-danger-dr mb-0"><?= e(t('room.step5_no_alts')) ?></p>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                                <?php foreach ($options as $opt): ?>
                                    <li class="review-chip">
                                        <div class="fw-medium text-white"><?= e($opt['name']) ?></div>
                                        <?php if (!empty($opt['description'])): ?>
                                            <div class="small text-secondary-dr"><?= e($opt['description']) ?></div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="glass-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h3 class="h6 text-white mb-0"><?= e(tf('room.step5_criteria_title', number_format($readiness['weight_total'], 2))) ?></h3>
                            <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=3')) ?>" class="small"><?= e(t('common.edit')) ?></a>
                        </div>
                        <?php if (empty($criteria)): ?>
                            <p class="small text-danger-dr mb-0"><?= e(t('room.step5_no_criteria')) ?></p>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                                <?php foreach ($criteria as $crit): ?>
                                    <li class="review-chip d-flex justify-content-between align-items-center">
                                        <span class="text-white"><?= e($crit['name']) ?></span>
                                        <span class="mono badge-dr badge-accent"><?= e(number_format((float) $crit['weight'], 2)) ?>%</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Ratings Matrix Summary -->
            <div class="glass-card p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h3 class="h6 text-white mb-0"><?= e(t('room.step5_matrix_title')) ?></h3>
                    <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=4')) ?>" class="small"><?= e(t('room.step5_edit_ratings')) ?></a>
                </div>
                <?php if (!empty($options) && !empty($criteria)): ?>
                    <div class="table-responsive">
                        <table class="table dr-table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th><?= e(t('room.step5_col_criterion')) ?></th>
                                    <th class="text-end"><?= e(t('room.step5_col_weight')) ?></th>
                                    <?php foreach ($options as $opt): ?>
                                        <th class="text-center"><?= e($opt['name']) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($criteria as $crit): ?>
                                    <?php $cId = (int) $crit['id']; ?>
                                    <tr>
                                        <td class="text-white"><?= e($crit['name']) ?></td>
                                        <td class="text-end mono text-accent-dr"><?= e(number_format((float) $crit['weight'], 2)) ?>%</td>
                                        <?php foreach ($options as $opt): ?>
                                            <?php
                                            $oId = (int) $opt['id'];
                                            $rVal = $ratingsMatrix[$cId][$oId] ?? null;
                                            ?>
                                            <td class="text-center">
                                                <?php if ($rVal !== null): ?>
                                                    <span class="mono"><?= e((string) $rVal) ?> / 10</span>
                                                <?php else: ?>
                                                    <span class="text-danger-dr"><?= e(t('room.step5_missing')) ?></span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="small text-secondary-dr mb-0"><?= e(t('room.step5_matrix_empty')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Validation & Finalize Panel -->
        <div class="col-lg-4">
            <div class="glass-card p-4 sticky-panel">
                <h3 class="h6 text-white mb-3"><?= e(t('room.step5_checklist_title')) ?></h3>
                <ul class="list-unstyled d-flex flex-column gap-2 small mb-4">
                    <li class="d-flex align-items-center gap-2">
                        <i data-lucide="<?= $stepsMeta[2]['done'] ? 'check-circle-2' : 'x-circle' ?>" class="icon-sm <?= $stepsMeta[2]['done'] ? 'text-success-dr' : 'text-danger-dr' ?>"></i>
                        <span><?= tf('room.step5_check_alts', $readiness['options_count']) ?></span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i data-lucide="<?= $stepsMeta[3]['done'] ? 'check-circle-2' : 'x-circle' ?>" class="icon-sm <?= $stepsMeta[3]['done'] ? 'text-success-dr' : 'text-danger-dr' ?>"></i>
                        <span><?= tf('room.step5_check_weights', e(number_format($readiness['weight_total'], 2))) ?></span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i data-lucide="<?= $stepsMeta[4]['done'] ? 'check-circle-2' : 'x-circle' ?>" class="icon-sm <?= $stepsMeta[4]['done'] ? 'text-success-dr' : 'text-danger-dr' ?>"></i>
                        <span><?= tf('room.step5_check_ratings', $readiness['ratings_count'], $readiness['expected_ratings']) ?></span>
                    </li>
                </ul>

                <?php if (!$readiness['valid']): ?>
                    <div class="dr-alert dr-alert-warning mb-3 small">
                        <i data-lucide="alert-triangle" class="icon-sm flex-shrink-0"></i>
                        <div>
                            <?php foreach ($readiness['errors'] as $err): ?>
                                <div><?= e($err) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form action="<?= e(app_url('actions/finalize-decision.php')) ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="decision_id" value="<?= e((string) $decisionId) ?>">
                    <button type="submit" class="btn btn-dr-primary w-100 py-2" <?= !$readiness['valid'] ? 'disabled' : '' ?>>
                        <i data-lucide="calculator" class="icon-sm"></i>
                        <?= e(t('room.step5_calculate_btn')) ?>
                    </button>
                </form>

                <a href="<?= e(app_url('dashboard/room.php?id=' . $decisionId . '&step=4')) ?>" class="btn btn-dr-ghost w-100 mt-2 btn-sm">
                    <i data-lucide="arrow-left" class="icon-xs"></i>
                    <?= e(t('room.step5_back')) ?>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
