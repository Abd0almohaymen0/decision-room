<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/lang.php';

/**
 * Safely escapes output for HTML rendering (prevents XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formats a MySQL timestamp into a readable date string.
 */
function format_date(?string $timestamp, bool $includeTime = false): string
{
    if (!$timestamp) {
        return '—';
    }
    $ts = strtotime($timestamp);
    if ($ts === false) {
        return '—';
    }
    if (is_rtl()) {
        $arabicMonths = [
            1  => 'يناير',
            2  => 'فبراير',
            3  => 'مارس',
            4  => 'أبريل',
            5  => 'مايو',
            6  => 'يونيو',
            7  => 'يوليو',
            8  => 'أغسطس',
            9  => 'سبتمبر',
            10 => 'أكتوبر',
            11 => 'نوفمبر',
            12 => 'ديسمبر',
        ];
        $month = $arabicMonths[(int) date('n', $ts)] ?? date('M', $ts);
        $formatted = date('j', $ts) . ' ' . $month . ' ' . date('Y', $ts);
        return $includeTime ? $formatted . ' · ' . date('H:i', $ts) : $formatted;
    }
    return date($includeTime ? 'M j, Y · H:i' : 'M j, Y', $ts);
}

/**
 * Predefined decision categories for the creation form.
 * Keys remain canonical English strings for database compatibility; values are localized labels.
 */
function get_decision_categories(): array
{
    return [
        'Technology'          => t('category.technology'),
        'Career & Education'  => t('category.career_education'),
        'Finance & Purchases' => t('category.finance_purchases'),
        'Housing & Lifestyle' => t('category.housing_lifestyle'),
        'Travel & Leisure'    => t('category.travel_leisure'),
        'Personal Strategy'   => t('category.personal_strategy'),
        'Other'               => t('category.other'),
    ];
}

/**
 * Translates a stored decision category value into the active UI language.
 */
function localize_category(?string $category): string
{
    if ($category === null || $category === '') {
        return '';
    }
    $categories = get_decision_categories();
    return $categories[$category] ?? $category;
}

/**
 * Predefined quick example decision titles localized in the active language.
 */
function get_decision_examples(): array
{
    return [
        t('example.laptop'),
        t('example.car'),
        t('example.university'),
        t('example.career'),
        t('example.vacation'),
    ];
}

/**
 * Renders the reusable bilingual EN <-> AR language switcher button.
 */
function render_lang_switcher(string $extraClass = ''): string
{
    $targetLang = is_rtl() ? 'en' : 'ar';
    $url = e(app_url('actions/set-lang.php?lang=' . $targetLang));
    $label = e(t('lang.switch_to'));
    $aria = e(t('lang.switch_aria'));
    $cls = trim('btn btn-dr-ghost btn-sm btn-lang-switch ' . $extraClass);

    return '<a href="' . $url . '" class="' . e($cls) . '" aria-label="' . $aria . '" title="' . $aria . '">'
        . '<i data-lucide="languages" class="icon-xs"></i>'
        . '<span>' . $label . '</span>'
        . '</a>';
}

/**
 * Fetches a single decision strictly owned by the given user.
 */
function fetch_owned_decision(PDO $pdo, int $decisionId, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, user_id, title, description, category, status, created_at, updated_at
         FROM decisions
         WHERE id = :id AND user_id = :user_id
         LIMIT 1'
    );
    $stmt->execute([
        ':id'      => $decisionId,
        ':user_id' => $userId,
    ]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Fetches all alternatives (options) for a decision in creation order.
 */
function fetch_decision_options(PDO $pdo, int $decisionId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, decision_id, name, description, created_at
         FROM options
         WHERE decision_id = :decision_id
         ORDER BY id ASC'
    );
    $stmt->execute([':decision_id' => $decisionId]);
    return $stmt->fetchAll();
}

/**
 * Fetches all evaluation criteria for a decision in creation order.
 */
function fetch_decision_criteria(PDO $pdo, int $decisionId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, decision_id, name, description, weight
         FROM criteria
         WHERE decision_id = :decision_id
         ORDER BY id ASC'
    );
    $stmt->execute([':decision_id' => $decisionId]);
    return $stmt->fetchAll();
}

/**
 * Fetches all ratings for a decision indexed as $matrix[$criterionId][$optionId] = score.
 */
function fetch_decision_ratings_matrix(PDO $pdo, int $decisionId): array
{
    $stmt = $pdo->prepare(
        'SELECT r.option_id, r.criterion_id, r.score
         FROM ratings r
         INNER JOIN options o ON o.id = r.option_id
         INNER JOIN criteria c ON c.id = r.criterion_id
         WHERE o.decision_id = :decision_id_opt
           AND c.decision_id = :decision_id_crit'
    );
    $stmt->execute([
        ':decision_id_opt'  => $decisionId,
        ':decision_id_crit' => $decisionId,
    ]);

    $matrix = [];
    foreach ($stmt->fetchAll() as $row) {
        $matrix[(int) $row['criterion_id']][(int) $row['option_id']] = (int) $row['score'];
    }
    return $matrix;
}

/**
 * Validates whether a decision has all required inputs for WSM calculation.
 *
 * Returns:
 * [
 *   'valid' => bool,
 *   'errors' => string[],
 *   'weight_total' => float,
 *   'options_count' => int,
 *   'criteria_count' => int,
 *   'ratings_count' => int,
 *   'expected_ratings' => int
 * ]
 */
function validate_decision_readiness(array $options, array $criteria, array $ratingsMatrix): array
{
    $errors = [];
    $optCount = count($options);
    $critCount = count($criteria);

    if ($optCount < MIN_OPTIONS || $optCount > MAX_OPTIONS) {
        $errors[] = tf('val.ready_options', MIN_OPTIONS, MAX_OPTIONS, $optCount);
    }

    if ($critCount < MIN_CRITERIA || $critCount > MAX_CRITERIA) {
        $errors[] = tf('val.ready_criteria', MIN_CRITERIA, MAX_CRITERIA, $critCount);
    }

    $weightTotal = 0.0;
    foreach ($criteria as $criterion) {
        $w = (float) $criterion['weight'];
        if ($w < 0.0 || $w > 100.0) {
            $errors[] = tf('val.ready_weight_invalid', $criterion['name'], $w);
        }
        $weightTotal += $w;
    }
    $weightTotal = round($weightTotal, 2);

    if ($critCount >= MIN_CRITERIA && abs($weightTotal - REQUIRED_WEIGHT_TOTAL) > WEIGHT_TOLERANCE) {
        $errors[] = tf('val.ready_weight_total', $weightTotal);
    }

    $expectedRatings = $optCount * $critCount;
    $validRatings = 0;
    $missingOrInvalid = 0;

    foreach ($criteria as $criterion) {
        $cId = (int) $criterion['id'];
        foreach ($options as $option) {
            $oId = (int) $option['id'];
            if (!isset($ratingsMatrix[$cId][$oId])) {
                $missingOrInvalid++;
                continue;
            }
            $score = (int) $ratingsMatrix[$cId][$oId];
            if ($score < MIN_RATING || $score > MAX_RATING) {
                $missingOrInvalid++;
                continue;
            }
            $validRatings++;
        }
    }

    if ($expectedRatings > 0 && $missingOrInvalid > 0) {
        $errors[] = tf('val.ready_ratings', $expectedRatings, MIN_RATING, MAX_RATING, $missingOrInvalid);
    }

    return [
        'valid'            => empty($errors),
        'errors'           => $errors,
        'weight_total'     => $weightTotal,
        'options_count'    => $optCount,
        'criteria_count'   => $critCount,
        'ratings_count'    => $validRatings,
        'expected_ratings' => $expectedRatings,
    ];
}

/**
 * Authoritative Weighted Sum Model (WSM) Decision Engine.
 *
 * Formula: S(j) = SUM( (weight(i) / 100) * rating(i, j) )
 *
 * Handles exact calculations, descending ranking, competition tie ranking (1, 1, 3),
 * per-criterion contribution breakdown, and winner/co-winner detection.
 */
function calculate_wsm(array $options, array $criteria, array $ratingsMatrix): array
{
    $validation = validate_decision_readiness($options, $criteria, $ratingsMatrix);
    if (!$validation['valid']) {
        return [
            'valid'      => false,
            'errors'     => $validation['errors'],
            'validation' => $validation,
            'ranked'     => [],
            'winners'    => [],
            'is_tie'     => false,
        ];
    }

    $results = [];

    foreach ($options as $option) {
        $oId = (int) $option['id'];
        $totalScore = 0.0;
        $breakdown = [];

        foreach ($criteria as $criterion) {
            $cId = (int) $criterion['id'];
            $weightPct = (float) $criterion['weight'];
            $weightDec = $weightPct / 100.0;
            $rating = (int) $ratingsMatrix[$cId][$oId];
            $contribution = $weightDec * $rating;

            $totalScore += $contribution;
            $breakdown[$cId] = [
                'criterion_id'   => $cId,
                'criterion_name' => (string) $criterion['name'],
                'weight'         => round($weightPct, 2),
                'rating'         => $rating,
                'contribution'   => round($contribution, 4),
                'contribution_fmt' => number_format($contribution, 2, '.', ''),
            ];
        }

        $results[] = [
            'option_id'       => $oId,
            'name'            => (string) $option['name'],
            'description'     => (string) ($option['description'] ?? ''),
            'score'           => round($totalScore, 4),
            'score_rounded'   => round($totalScore, 2),
            'score_fmt'       => number_format($totalScore, 2, '.', ''),
            'percentage'      => round(($totalScore / MAX_RATING) * 100, 1),
            'breakdown'       => $breakdown,
            'rank'            => 1,
        ];
    }

    // Sort descending by score (4-decimal precision), then alphabetically by name
    usort($results, static function (array $a, array $b): int {
        $diff = $b['score'] <=> $a['score'];
        if ($diff !== 0) {
            return $diff;
        }
        return strcasecmp($a['name'], $b['name']);
    });

    // Assign competition rankings (equal scores within 0.0001 receive identical rank)
    $count = count($results);
    for ($i = 0; $i < $count; $i++) {
        if ($i === 0) {
            $results[$i]['rank'] = 1;
        } else {
            $prevScore = $results[$i - 1]['score'];
            $currScore = $results[$i]['score'];
            if (abs($prevScore - $currScore) < 0.0001) {
                $results[$i]['rank'] = $results[$i - 1]['rank'];
            } else {
                $results[$i]['rank'] = $i + 1;
            }
        }
    }

    $winners = array_values(array_filter(
        $results,
        static fn(array $item): bool => $item['rank'] === 1
    ));

    $isTie = count($winners) > 1;
    $runnerUpMargin = null;
    if (!$isTie && $count >= 2) {
        $runnerUpMargin = round($results[0]['score'] - $results[1]['score'], 2);
    }

    return [
        'valid'            => true,
        'errors'           => [],
        'validation'       => $validation,
        'ranked'           => $results,
        'winners'          => $winners,
        'is_tie'           => $isTie,
        'runner_up_margin' => $runnerUpMargin,
    ];
}

/**
 * Fetches dashboard summary KPIs for a user.
 */
function fetch_user_dashboard_stats(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft
         FROM decisions
         WHERE user_id = :user_id"
    );
    $stmt->execute([':user_id' => $userId]);
    $row = $stmt->fetch() ?: [];

    return [
        'total'     => (int) ($row['total'] ?? 0),
        'completed' => (int) ($row['completed'] ?? 0),
        'draft'     => (int) ($row['draft'] ?? 0),
    ];
}

/**
 * Fetches decisions belonging to a user with option & criterion counts,
 * supporting search, status filter, sort, and optional limit.
 */
function fetch_user_decisions(
    PDO $pdo,
    int $userId,
    string $search = '',
    string $status = 'all',
    string $sort = 'newest',
    ?int $limit = null
): array {
    $sql = "SELECT
                d.id,
                d.title,
                d.description,
                d.category,
                d.status,
                d.created_at,
                d.updated_at,
                (SELECT COUNT(*) FROM options o WHERE o.decision_id = d.id) AS options_count,
                (SELECT COUNT(*) FROM criteria c WHERE c.decision_id = d.id) AS criteria_count
            FROM decisions d
            WHERE d.user_id = :user_id";

    $params = [':user_id' => $userId];

    if ($search !== '') {
        $sql .= ' AND (d.title LIKE :search_title OR d.category LIKE :search_cat)';
        $like = '%' . $search . '%';
        $params[':search_title'] = $like;
        $params[':search_cat']   = $like;
    }

    if ($status === 'draft' || $status === 'completed') {
        $sql .= ' AND d.status = :status';
        $params[':status'] = $status;
    }

    $orderMap = [
        'newest'  => 'd.created_at DESC, d.id DESC',
        'oldest'  => 'd.created_at ASC, d.id ASC',
        'updated' => 'd.updated_at DESC, d.id DESC',
        'title'   => 'd.title ASC',
    ];
    $orderBy = $orderMap[$sort] ?? $orderMap['newest'];
    $sql .= ' ORDER BY ' . $orderBy;

    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
