<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_auth();

$categories = get_decision_categories();
$examples   = get_decision_examples();

$pageTitle    = t('create.title');
$pageSubtitle = t('create.subtitle');
$isDashboard  = true;
$activeNav    = 'create';

require __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="glass-card p-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="step-pill <?= is_rtl() ? '' : 'mono' ?>"><?= e(tf('step.pill', 1)) ?></span>
                <h2 class="h5 mb-0 text-white"><?= e(t('create.heading')) ?></h2>
            </div>
            <p class="small text-secondary-dr mb-4">
                <?= e(t('create.intro')) ?>
            </p>

            <form action="<?= e(app_url('actions/save-decision.php')) ?>" method="POST">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="title" class="form-label dr-label"><?= e(t('create.field_title')) ?> <span class="text-danger-dr">*</span></label>
                    <input
                        type="text"
                        class="form-control dr-input"
                        id="title"
                        name="title"
                        placeholder="<?= e(t('create.field_title_placeholder')) ?>"
                        required
                        minlength="3"
                        maxlength="150"
                    >
                    <div class="form-text text-secondary-dr"><?= e(t('create.field_title_hint')) ?></div>
                </div>

                <div class="mb-3">
                    <label for="category" class="form-label dr-label"><?= e(t('create.field_category')) ?> <span class="text-secondary-dr fw-normal"><?= e(t('common.optional')) ?></span></label>
                    <select class="form-select dr-input" id="category" name="category">
                        <option value=""><?= e(t('create.field_category_placeholder')) ?></option>
                        <?php foreach ($categories as $catKey => $catLabel): ?>
                            <option value="<?= e($catKey) ?>"><?= e($catLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="description" class="form-label dr-label"><?= e(t('create.field_desc')) ?> <span class="text-secondary-dr fw-normal"><?= e(t('common.optional')) ?></span></label>
                    <textarea
                        class="form-control dr-input"
                        id="description"
                        name="description"
                        rows="4"
                        placeholder="<?= e(t('create.field_desc_placeholder')) ?>"
                    ></textarea>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top border-dr">
                    <a href="<?= e(app_url('dashboard/index.php')) ?>" class="btn btn-dr-ghost">
                        <i data-lucide="arrow-left" class="icon-xs"></i>
                        <?= e(t('create.btn_back')) ?>
                    </a>
                    <button type="submit" class="btn btn-dr-primary">
                        <?= e(t('create.btn_submit')) ?>
                        <i data-lucide="arrow-right" class="icon-xs"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="glass-card p-4 mb-3">
            <h3 class="h6 text-white mb-3 d-flex align-items-center gap-2">
                <i data-lucide="sparkles" class="icon-sm text-accent-dr"></i>
                <?= e(t('create.examples_title')) ?>
            </h3>
            <p class="small text-secondary-dr mb-3"><?= e(t('create.examples_hint')) ?></p>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($examples as $ex): ?>
                    <button type="button" class="btn btn-dr-chip btn-sm js-fill-title" data-title="<?= e($ex) ?>">
                        <?= e($ex) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="glass-card p-4">
            <h3 class="h6 text-white mb-3 d-flex align-items-center gap-2">
                <i data-lucide="list-checks" class="icon-sm text-info-dr"></i>
                <?= e(t('create.workflow_title')) ?>
            </h3>
            <ol class="workflow-guide small text-secondary-dr ps-3 mb-0">
                <li class="text-white fw-medium"><?= e(t('create.workflow_step1')) ?></li>
                <li><?= e(t('create.workflow_step2')) ?></li>
                <li><?= e(t('create.workflow_step3')) ?></li>
                <li><?= e(t('create.workflow_step4')) ?></li>
                <li><?= e(t('create.workflow_step5')) ?></li>
            </ol>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
