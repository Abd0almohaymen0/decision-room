/**
 * DECISION ROOM — Live What-If Analysis & Client-Side WSM Mirror
 *
 * Mirrors the authoritative PHP Weighted Sum Model:
 *   S(j) = SUM( (weight(i) / 100) * rating(i, j) )
 *
 * Runs completely without page reloads. Saved database weights remain unchanged
 * unless the user explicitly clicks "Save New Weights Permanently".
 */
(function () {
    'use strict';

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = String(str);
        return div.innerHTML;
    }

    /**
     * Computes WSM scores and competition rankings (handles equal-score ties).
     */
    function computeWSM(options, criteria, ratings, weightsByCritId) {
        const scored = options.map(function (opt) {
            let total = 0;
            criteria.forEach(function (crit) {
                const w = Number(weightsByCritId[crit.id] || 0);
                const row = ratings[crit.id] || ratings[String(crit.id)] || {};
                const r = Number(row[opt.id] || row[String(opt.id)] || 0);
                total += (w / 100) * r;
            });
            return {
                option_id: opt.id,
                name: opt.name,
                score: Math.round(total * 10000) / 10000,
                score_fmt: total.toFixed(2),
                rank: 1,
            };
        });

        scored.sort(function (a, b) {
            if (b.score !== a.score) return b.score - a.score;
            return a.name.localeCompare(b.name);
        });

        for (let i = 0; i < scored.length; i++) {
            if (i === 0) {
                scored[i].rank = 1;
            } else if (Math.abs(scored[i - 1].score - scored[i].score) < 0.0001) {
                scored[i].rank = scored[i - 1].rank;
            } else {
                scored[i].rank = i + 1;
            }
        }

        return scored;
    }

    document.addEventListener('DOMContentLoaded', function () {
        const studio = document.getElementById('what-if-studio');
        if (!studio) return;

        const i18n = window.DR_I18N || {};
        const wi = i18n.whatIf || {};
        const andJoin = i18n.andJoin || ' & ';

        let payload = null;
        try {
            payload = JSON.parse(studio.getAttribute('data-engine') || '{}');
        } catch (err) {
            console.error('Failed to parse decision engine payload:', err);
            return;
        }

        // Initialize Chart.js charts with authoritative DB data
        if (window.DecisionRoomCharts) {
            window.DecisionRoomCharts.init(payload);
        }

        const weightCard = document.getElementById('whatIfWeightCard');
        const weightTotalEl = document.getElementById('whatIfWeightTotal');
        const weightHintEl = document.getElementById('whatIfWeightHint');
        const modifiedListEl = document.getElementById('whatIfModifiedList');
        const winnerBanner = document.getElementById('whatIfWinnerBanner');
        const winnerBannerText = document.getElementById('whatIfWinnerBannerText');
        const liveBadge = document.getElementById('whatIfLiveBadge');
        const resetBtn = document.getElementById('whatIfResetBtn');
        const saveBtn = document.getElementById('whatIfSaveBtn');
        const saveFeedback = document.getElementById('whatIfSaveFeedback');

        const originalWeights = {};
        payload.criteria.forEach(function (c) {
            originalWeights[c.id] = Number(c.weight);
        });

        const originalRanksById = {};
        payload.original.forEach(function (item) {
            originalRanksById[item.option_id] = item.rank;
        });

        const originalWinners = payload.original
            .filter(function (i) { return i.rank === 1; })
            .map(function (i) { return i.name; });

        function readCurrentWeights() {
            const map = {};
            let total = 0;
            studio.querySelectorAll('.js-whatif-number').forEach(function (inp) {
                const cId = parseInt(inp.dataset.criterionId, 10);
                const val = parseFloat(inp.value);
                const safeVal = Number.isNaN(val) ? 0 : Math.max(0, Math.min(100, val));
                map[cId] = safeVal;
                total += safeVal;
            });
            return {
                map: map,
                total: Math.round(total * 100) / 100,
            };
        }

        function weightsChanged(currentMap) {
            return payload.criteria.some(function (c) {
                return Math.abs((currentMap[c.id] || 0) - (originalWeights[c.id] || 0)) > 0.009;
            });
        }

        function renderModifiedRanking(ranked) {
            if (!modifiedListEl) return;
            const html = ranked.map(function (item) {
                const origRank = originalRanksById[item.option_id] || item.rank;
                const diff = origRank - item.rank; // positive means moved UP in rank
                let deltaHtml = '<span class="delta-same mono">—</span>';
                if (diff > 0) {
                    deltaHtml = '<span class="delta-up mono">▲ +' + diff + '</span>';
                } else if (diff < 0) {
                    deltaHtml = '<span class="delta-down mono">▼ ' + diff + '</span>';
                }

                return (
                    '<div class="mini-rank-row ' + (item.rank === 1 ? 'is-top' : '') + '">' +
                        '<span class="mono fw-bold">#' + item.rank + '</span>' +
                        '<span class="flex-grow-1 text-truncate text-white">' + escapeHtml(item.name) + '</span>' +
                        deltaHtml +
                        '<span class="mono fw-semibold text-accent-dr">' + escapeHtml(item.score_fmt) + '</span>' +
                    '</div>'
                );
            }).join('');

            modifiedListEl.innerHTML = html;
        }

        function evaluateWhatIf() {
            const state = readCurrentWeights();
            const diff = Math.round((100 - state.total) * 100) / 100;
            const isValid = Math.abs(diff) <= 0.01;
            const isDirty = weightsChanged(state.map);

            if (weightTotalEl) {
                weightTotalEl.textContent = state.total.toFixed(2) + '%';
            }
            if (weightCard) {
                weightCard.classList.remove('is-valid', 'is-invalid', 'is-over');
                weightCard.classList.add(isValid ? 'is-valid' : (state.total > 100 ? 'is-over' : 'is-invalid'));
            }

            if (isValid) {
                if (weightHintEl) {
                    weightHintEl.textContent = isDirty
                        ? (wi.validDirty || 'Valid 100.00% scenario — showing live What-If ranking.')
                        : (wi.validOriginal || 'Matches original saved weights (100.00%).');
                    weightHintEl.className = 'small text-success-dr';
                }
                if (liveBadge) {
                    liveBadge.textContent = isDirty
                        ? (wi.badgeModified || 'Modified Live')
                        : (wi.badgeOriginal || 'Original');
                }

                const ranked = computeWSM(payload.options, payload.criteria, payload.ratings, state.map);
                renderModifiedRanking(ranked);

                if (window.DecisionRoomCharts) {
                    window.DecisionRoomCharts.updateBarChart(ranked);
                }

                // Check whether the winning alternative changed
                const newWinners = ranked
                    .filter(function (i) { return i.rank === 1; })
                    .map(function (i) { return i.name; });

                const winnerChanged =
                    newWinners.length !== originalWinners.length ||
                    newWinners.some(function (name, idx) { return name !== originalWinners[idx]; });

                if (winnerBanner && winnerBannerText) {
                    if (winnerChanged) {
                        winnerBanner.classList.remove('d-none');
                        const titleText = escapeHtml(wi.winnerChangedTitle || 'Winning Alternative Changed!');
                        const bodyTpl = wi.winnerChangedBody ||
                            'Under these What-If weights, <strong>{newWinners}</strong> takes Rank #1 (originally <strong>{origWinners}</strong>).';
                        const bodyHtml = bodyTpl
                            .replace('{newWinners}', escapeHtml(newWinners.join(andJoin)))
                            .replace('{origWinners}', escapeHtml(originalWinners.join(andJoin)));
                        winnerBannerText.innerHTML = '<strong>' + titleText + '</strong> ' + bodyHtml;
                    } else {
                        winnerBanner.classList.add('d-none');
                    }
                }
            } else {
                if (weightHintEl) {
                    if (state.total > 100) {
                        const overTpl = wi.over || 'Over by {diff}%. Adjust weights to 100.00% to recalculate.';
                        weightHintEl.textContent = overTpl.replace('{diff}', Math.abs(diff).toFixed(2));
                        weightHintEl.className = 'small text-danger-dr';
                    } else {
                        const remTpl = wi.remaining || 'Remaining {diff}%. Adjust weights to 100.00% to recalculate.';
                        weightHintEl.textContent = remTpl.replace('{diff}', diff.toFixed(2));
                        weightHintEl.className = 'small text-warning-dr';
                    }
                }
                if (liveBadge) liveBadge.textContent = wi.badgeAwaiting || 'Awaiting 100%';
                if (winnerBanner) winnerBanner.classList.add('d-none');
            }

            if (saveBtn) {
                saveBtn.disabled = !(isValid && isDirty);
            }
        }

        // Sync sliders and number inputs
        studio.querySelectorAll('.js-whatif-slider').forEach(function (slider) {
            slider.addEventListener('input', function () {
                const cId = slider.dataset.criterionId;
                const num = document.getElementById('whatif_num_' + cId);
                if (num) num.value = slider.value;
                evaluateWhatIf();
            });
        });

        studio.querySelectorAll('.js-whatif-number').forEach(function (num) {
            num.addEventListener('input', function () {
                const cId = num.dataset.criterionId;
                const slider = studio.querySelector('.js-whatif-slider[data-criterion-id="' + cId + '"]');
                if (slider && num.value !== '') slider.value = num.value;
                evaluateWhatIf();
            });
        });

        // Reset button
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                payload.criteria.forEach(function (c) {
                    const num = document.getElementById('whatif_num_' + c.id);
                    const slider = studio.querySelector('.js-whatif-slider[data-criterion-id="' + c.id + '"]');
                    if (num) num.value = String(originalWeights[c.id]);
                    if (slider) slider.value = String(originalWeights[c.id]);
                });
                if (saveFeedback) saveFeedback.classList.add('d-none');
                evaluateWhatIf();
            });
        }

        // Explicit Permanent Save button (calls authoritative PHP backend)
        if (saveBtn) {
            saveBtn.addEventListener('click', async function () {
                const state = readCurrentWeights();
                if (Math.abs(state.total - 100) > 0.01) return;

                saveBtn.disabled = true;
                const originalLabel = saveBtn.innerHTML;
                saveBtn.textContent = wi.saving || 'Saving...';

                try {
                    const response = await fetch(payload.saveUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            csrf_token: payload.csrfToken,
                            decision_id: payload.decisionId,
                            weights: state.map,
                        }),
                    });

                    const data = await response.json();
                    if (!response.ok || !data.ok) {
                        throw new Error(data.error || wi.saveError || 'Could not save weights.');
                    }

                    if (saveFeedback) {
                        saveFeedback.className = 'dr-alert dr-alert-success mb-4';
                        saveFeedback.textContent = data.message + ' ' + (wi.refreshing || 'Refreshing authoritative report...');
                    }
                    setTimeout(function () {
                        window.location.reload();
                    }, 650);
                } catch (err) {
                    if (saveFeedback) {
                        saveFeedback.className = 'dr-alert dr-alert-danger mb-4';
                        saveFeedback.textContent = err.message || wi.saveFailed || 'Failed to save new weights.';
                    }
                    saveBtn.innerHTML = originalLabel;
                    saveBtn.disabled = false;
                }
            });
        }

        evaluateWhatIf();
    });
})();
