<?php
declare(strict_types=1);

$drI18n = [
    'lang'               => current_lang(),
    'isRtl'              => is_rtl(),
    'deleteDefaultTitle' => t('modal.delete_default_item'),
    'optional'           => t('common.optional'),
    'andJoin'            => t('common.and_join'),
    'builder'            => [
        'altsBadge'            => t('js.builder_alts_badge'),
        'altNameLabel'         => t('room.alt_name_label'),
        'altNamePlaceholder'   => t('room.alt_name_placeholder'),
        'altNotesLabel'        => t('room.alt_notes_label'),
        'altNotesPlaceholder'  => t('room.alt_notes_placeholder'),
        'altRemoveTitle'       => t('room.alt_remove_title'),
        'critBadge'            => t('js.builder_crit_badge'),
        'critNameLabel'        => t('room.crit_name_label'),
        'critNamePlaceholder'  => t('room.crit_name_placeholder_new'),
        'critDescLabel'        => t('create.field_desc_simple'),
        'critDescPlaceholder'  => t('room.crit_desc_placeholder'),
        'critWeightLabel'      => t('room.crit_weight_label'),
        'critRemoveTitle'      => t('room.crit_remove_title'),
        'weightExact'          => t('js.weight_exact'),
        'weightOver'           => t('js.weight_over'),
        'weightRemaining'      => t('js.weight_remaining'),
    ],
    'whatIf'             => [
        'validDirty'          => t('js.whatif_valid_dirty'),
        'validOriginal'       => t('js.whatif_valid_original'),
        'over'                => t('js.whatif_over'),
        'remaining'           => t('js.whatif_remaining'),
        'badgeModified'       => t('js.whatif_badge_modified'),
        'badgeOriginal'       => t('js.whatif_badge_original'),
        'badgeAwaiting'       => t('js.whatif_badge_awaiting'),
        'winnerChangedTitle'  => t('js.whatif_winner_changed_title'),
        'winnerChangedBody'   => t('js.whatif_winner_changed_body'),
        'saving'              => t('js.whatif_saving'),
        'saveError'           => t('js.whatif_save_error'),
        'saveFailed'          => t('js.whatif_save_failed'),
        'refreshing'          => t('js.whatif_refreshing'),
    ],
    'charts'             => [
        'fontFamily'          => is_rtl() ? "'Cairo', 'Inter', sans-serif" : "'Inter', sans-serif",
        'barDatasetLabel'     => t('js.chart_bar_label'),
        'barScorePrefix'      => t('js.chart_score_prefix'),
    ],
];
?>
<?php if (!empty($isDashboard)): ?>
        </main>
    </div>
</div>

<!-- Shared Delete Confirmation Modal -->
<div class="modal fade" id="deleteDecisionModal" tabindex="-1" aria-labelledby="deleteDecisionLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content dr-modal">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <span class="modal-danger-icon"><i data-lucide="trash-2"></i></span>
                    <h5 class="modal-title" id="deleteDecisionLabel"><?= e(t('modal.delete_title')) ?></h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= e(t('common.close')) ?>"></button>
            </div>
            <div class="modal-body">
                <p class="text-secondary-dr mb-2">
                    <?= e(t('modal.delete_confirm_prefix')) ?> <strong id="deleteDecisionTitle" class="text-white"><?= e(t('modal.delete_default_item')) ?></strong><?= e(t('modal.delete_confirm_suffix')) ?>
                </p>
                <p class="small text-secondary-dr mb-0">
                    <?= e(t('modal.delete_warning')) ?>
                </p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-dr-ghost" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button>
                <form id="deleteDecisionForm" action="<?= e(app_url('actions/delete-decision.php')) ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="decision_id" id="deleteDecisionId" value="">
                    <input type="hidden" name="redirect" id="deleteDecisionRedirect" value="dashboard/index.php">
                    <button type="submit" class="btn btn-dr-danger">
                        <i data-lucide="trash-2" class="icon-xs"></i>
                        <?= e(t('modal.delete_submit')) ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Bilingual Client-Side I18N Payload -->
<script>
window.DR_I18N = <?= json_encode($drI18n, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Lucide Icons -->
<script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
<!-- Core App JS -->
<script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $scriptUrl): ?>
        <script src="<?= e($scriptUrl) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
