/**
 * DECISION ROOM — Multi-Step Decision Builder Interactions
 * Handles Step 2 (2–5 Alternatives), Step 3 (2–8 Criteria + live 100% weight meter),
 * and Step 4 (Rating Matrix sliders + live WSM preview).
 */
(function () {
    'use strict';

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = String(str);
        return div.innerHTML;
    }

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const i18n = window.DR_I18N || {};
        const b = i18n.builder || {};
        const optionalText = i18n.optional || '(Optional)';

        // ====================================================================
        // STEP 2: ALTERNATIVES (2 to 5)
        // ====================================================================
        const optionsContainer = document.getElementById('optionsContainer');
        const addOptionBtn = document.getElementById('addOptionBtn');
        const optionsCountBadge = document.getElementById('optionsCountBadge');

        if (optionsContainer) {
            const minOpts = parseInt(optionsContainer.dataset.min || '2', 10);
            const maxOpts = parseInt(optionsContainer.dataset.max || '5', 10);

            function updateOptionControls() {
                const rows = optionsContainer.querySelectorAll('.option-row');
                const count = rows.length;
                if (optionsCountBadge) {
                    const tpl = b.altsBadge || '{count} / {max} Alternatives';
                    optionsCountBadge.textContent = tpl
                        .replace('{count}', String(count))
                        .replace('{max}', String(maxOpts));
                }
                if (addOptionBtn) {
                    addOptionBtn.disabled = count >= maxOpts;
                }
                rows.forEach(function (row) {
                    const rmBtn = row.querySelector('.js-remove-option');
                    if (rmBtn) rmBtn.disabled = count <= minOpts;
                });
            }

            if (addOptionBtn) {
                addOptionBtn.addEventListener('click', function () {
                    const count = optionsContainer.querySelectorAll('.option-row').length;
                    if (count >= maxOpts) return;

                    const namePlaceholder = (b.altNamePlaceholder || 'e.g. Option %d').replace('%d', String(count + 1));
                    const row = document.createElement('div');
                    row.className = 'builder-row option-row';
                    row.innerHTML =
                        '<input type="hidden" name="option_id[]" value="0">' +
                        '<div class="row g-3 align-items-start">' +
                            '<div class="col-md-5">' +
                                '<label class="form-label dr-label">' + escapeHtml(b.altNameLabel || 'Alternative Name') + ' <span class="text-danger-dr">*</span></label>' +
                                '<input type="text" class="form-control dr-input" name="option_name[]" placeholder="' + escapeHtml(namePlaceholder) + '" required maxlength="120">' +
                            '</div>' +
                            '<div class="col-md-6">' +
                                '<label class="form-label dr-label">' + escapeHtml(b.altNotesLabel || 'Notes / Description') + ' <span class="text-secondary-dr fw-normal">' + escapeHtml(optionalText) + '</span></label>' +
                                '<input type="text" class="form-control dr-input" name="option_description[]" placeholder="' + escapeHtml(b.altNotesPlaceholder || 'Key specs, price, or highlights...') + '">' +
                            '</div>' +
                            '<div class="col-md-1 d-flex align-items-end justify-content-end pt-md-4">' +
                                '<button type="button" class="btn btn-dr-danger-ghost btn-sm js-remove-option" title="' + escapeHtml(b.altRemoveTitle || 'Remove Alternative') + '">' +
                                    '<i data-lucide="trash-2" class="icon-xs"></i>' +
                                '</button>' +
                            '</div>' +
                        '</div>';

                    optionsContainer.appendChild(row);
                    refreshIcons();
                    updateOptionControls();
                    const input = row.querySelector('input[name="option_name[]"]');
                    if (input) input.focus();
                });
            }

            optionsContainer.addEventListener('click', function (e) {
                const btn = e.target.closest('.js-remove-option');
                if (!btn) return;
                const rows = optionsContainer.querySelectorAll('.option-row');
                if (rows.length <= minOpts) return;
                const row = btn.closest('.option-row');
                if (row) row.remove();
                updateOptionControls();
            });

            updateOptionControls();
        }

        // ====================================================================
        // STEP 3: CRITERIA & WEIGHTS (2 to 8, Total = 100%)
        // ====================================================================
        const criteriaContainer = document.getElementById('criteriaContainer');
        const addCriterionBtn = document.getElementById('addCriterionBtn');
        const distributeBtn = document.getElementById('distributeWeightsBtn');
        const criteriaCountBadge = document.getElementById('criteriaCountBadge');
        const weightMeterCard = document.getElementById('weightMeterCard');
        const weightTotalValue = document.getElementById('weightTotalValue');
        const weightStatusMessage = document.getElementById('weightStatusMessage');
        const weightProgressBar = document.getElementById('weightProgressBar');
        const saveCriteriaBtn = document.getElementById('saveCriteriaBtn');

        if (criteriaContainer) {
            const minCrit = parseInt(criteriaContainer.dataset.min || '2', 10);
            const maxCrit = parseInt(criteriaContainer.dataset.max || '8', 10);

            function updateWeightsUI() {
                const rows = criteriaContainer.querySelectorAll('.criterion-row');
                const count = rows.length;
                let total = 0;

                rows.forEach(function (row) {
                    const input = row.querySelector('.js-weight-input');
                    const val = parseFloat(input ? input.value : '0');
                    if (!Number.isNaN(val) && val >= 0) {
                        total += val;
                    }
                    const rmBtn = row.querySelector('.js-remove-criterion');
                    if (rmBtn) rmBtn.disabled = count <= minCrit;
                });

                total = Math.round(total * 100) / 100;

                if (criteriaCountBadge) {
                    const tpl = b.critBadge || '{count} / {max} Criteria';
                    criteriaCountBadge.textContent = tpl
                        .replace('{count}', String(count))
                        .replace('{max}', String(maxCrit));
                }
                if (addCriterionBtn) {
                    addCriterionBtn.disabled = count >= maxCrit;
                }
                if (weightTotalValue) {
                    weightTotalValue.textContent = total.toFixed(2) + '%';
                }
                if (weightProgressBar) {
                    weightProgressBar.style.width = Math.min(total, 100) + '%';
                    weightProgressBar.classList.remove('bar-winner', 'bar-warning', 'bar-danger');
                }
                if (weightMeterCard) {
                    weightMeterCard.classList.remove('is-valid', 'is-invalid', 'is-over');
                }

                const diff = Math.round((100 - total) * 100) / 100;
                const isExact = Math.abs(diff) <= 0.01;

                if (isExact) {
                    if (weightMeterCard) weightMeterCard.classList.add('is-valid');
                    if (weightProgressBar) weightProgressBar.classList.add('bar-winner');
                    if (weightStatusMessage) {
                        weightStatusMessage.textContent = b.weightExact || 'Exact 100.00% allocation reached. Ready to save.';
                        weightStatusMessage.className = 'small text-success-dr';
                    }
                } else if (total > 100) {
                    if (weightMeterCard) weightMeterCard.classList.add('is-over');
                    if (weightProgressBar) weightProgressBar.classList.add('bar-danger');
                    if (weightStatusMessage) {
                        const overTpl = b.weightOver || 'Over by {diff}%. Reduce weights to equal exactly 100.00%.';
                        weightStatusMessage.textContent = overTpl.replace('{diff}', Math.abs(diff).toFixed(2));
                        weightStatusMessage.className = 'small text-danger-dr';
                    }
                } else {
                    if (weightMeterCard) weightMeterCard.classList.add('is-invalid');
                    if (weightProgressBar) weightProgressBar.classList.add('bar-warning');
                    if (weightStatusMessage) {
                        const remTpl = b.weightRemaining || 'Remaining to allocate: {diff}% (must total 100.00%).';
                        weightStatusMessage.textContent = remTpl.replace('{diff}', diff.toFixed(2));
                        weightStatusMessage.className = 'small text-warning-dr';
                    }
                }

                if (saveCriteriaBtn) {
                    saveCriteriaBtn.disabled = !isExact || count < minCrit || count > maxCrit;
                }
            }

            if (addCriterionBtn) {
                addCriterionBtn.addEventListener('click', function () {
                    const count = criteriaContainer.querySelectorAll('.criterion-row').length;
                    if (count >= maxCrit) return;

                    const row = document.createElement('div');
                    row.className = 'builder-row criterion-row';
                    row.innerHTML =
                        '<input type="hidden" name="criterion_id[]" value="0">' +
                        '<div class="row g-3 align-items-start">' +
                            '<div class="col-md-4">' +
                                '<label class="form-label dr-label">' + escapeHtml(b.critNameLabel || 'Criterion Name') + ' <span class="text-danger-dr">*</span></label>' +
                                '<input type="text" class="form-control dr-input" name="criterion_name[]" placeholder="' + escapeHtml(b.critNamePlaceholder || 'e.g. Reliability, Comfort') + '" required maxlength="120">' +
                            '</div>' +
                            '<div class="col-md-5">' +
                                '<label class="form-label dr-label">' + escapeHtml(b.critDescLabel || 'Description') + ' <span class="text-secondary-dr fw-normal">' + escapeHtml(optionalText) + '</span></label>' +
                                '<input type="text" class="form-control dr-input" name="criterion_description[]" placeholder="' + escapeHtml(b.critDescPlaceholder || 'What does a 10/10 score mean here?') + '">' +
                            '</div>' +
                            '<div class="col-md-2">' +
                                '<label class="form-label dr-label">' + escapeHtml(b.critWeightLabel || 'Weight (%)') + ' <span class="text-danger-dr">*</span></label>' +
                                '<input type="number" class="form-control dr-input mono js-weight-input" name="criterion_weight[]" value="0" min="0" max="100" step="0.01" required>' +
                            '</div>' +
                            '<div class="col-md-1 d-flex align-items-end justify-content-end pt-md-4">' +
                                '<button type="button" class="btn btn-dr-danger-ghost btn-sm js-remove-criterion" title="' + escapeHtml(b.critRemoveTitle || 'Remove Criterion') + '">' +
                                    '<i data-lucide="trash-2" class="icon-xs"></i>' +
                                '</button>' +
                            '</div>' +
                        '</div>';

                    criteriaContainer.appendChild(row);
                    refreshIcons();
                    updateWeightsUI();
                    const input = row.querySelector('input[name="criterion_name[]"]');
                    if (input) input.focus();
                });
            }

            if (distributeBtn) {
                distributeBtn.addEventListener('click', function () {
                    const inputs = Array.from(criteriaContainer.querySelectorAll('.js-weight-input'));
                    if (inputs.length === 0) return;
                    const base = Math.floor((10000 / inputs.length)) / 100;
                    let assigned = 0;

                    inputs.forEach(function (inp, idx) {
                        if (idx === inputs.length - 1) {
                            const rem = Math.round((100 - assigned) * 100) / 100;
                            inp.value = rem.toFixed(2);
                        } else {
                            inp.value = base.toFixed(2);
                            assigned = Math.round((assigned + base) * 100) / 100;
                        }
                    });
                    updateWeightsUI();
                });
            }

            criteriaContainer.addEventListener('input', function (e) {
                if (e.target.classList.contains('js-weight-input')) {
                    updateWeightsUI();
                }
            });

            criteriaContainer.addEventListener('click', function (e) {
                const btn = e.target.closest('.js-remove-criterion');
                if (!btn) return;
                const rows = criteriaContainer.querySelectorAll('.criterion-row');
                if (rows.length <= minCrit) return;
                const row = btn.closest('.criterion-row');
                if (row) row.remove();
                updateWeightsUI();
            });

            updateWeightsUI();
        }

        // ====================================================================
        // STEP 4: RATING MATRIX SLIDERS & LIVE WSM PREVIEW
        // ====================================================================
        const ratingsForm = document.getElementById('ratingsForm');
        if (ratingsForm) {
            function updateLiveMatrixScores() {
                const totals = {};
                ratingsForm.querySelectorAll('.js-rating-number').forEach(function (inp) {
                    const optId = inp.dataset.optionId;
                    const weight = parseFloat(inp.dataset.weight || '0');
                    const score = parseFloat(inp.value || '0');
                    if (!totals[optId]) totals[optId] = 0;
                    if (!Number.isNaN(weight) && !Number.isNaN(score)) {
                        totals[optId] += (weight / 100) * score;
                    }
                });

                Object.keys(totals).forEach(function (optId) {
                    const el = ratingsForm.querySelector('.js-live-opt-score[data-option-id="' + optId + '"]');
                    if (el) {
                        el.textContent = totals[optId].toFixed(2) + ' / 10';
                    }
                });
            }

            ratingsForm.querySelectorAll('.js-rating-slider').forEach(function (slider) {
                slider.addEventListener('input', function () {
                    const target = document.getElementById(slider.dataset.target);
                    if (target) {
                        target.value = slider.value;
                        updateLiveMatrixScores();
                    }
                });
            });

            ratingsForm.querySelectorAll('.js-rating-number').forEach(function (num) {
                num.addEventListener('input', function () {
                    let v = parseInt(num.value, 10);
                    if (!Number.isNaN(v)) {
                        if (v < 1) v = 1;
                        if (v > 10) v = 10;
                        const slider = ratingsForm.querySelector('.js-rating-slider[data-target="' + num.id + '"]');
                        if (slider) slider.value = String(v);
                    }
                    updateLiveMatrixScores();
                });
            });

            updateLiveMatrixScores();
        }
    });
})();
