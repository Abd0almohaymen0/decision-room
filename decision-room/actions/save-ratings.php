<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('dashboard/index.php');
}

$decisionId = filter_input(INPUT_POST, 'decision_id', FILTER_VALIDATE_INT) ?: 0;
if ($decisionId <= 0) {
    set_flash('danger', t('error.not_found'));
    redirect_to('dashboard/index.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('danger', t('error.csrf'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=4');
}

$pdo      = get_db();
$userId   = (int) current_user_id();
$decision = fetch_owned_decision($pdo, $decisionId, $userId);

if (!$decision) {
    set_flash('danger', t('error.unauthorized'));
    redirect_to('dashboard/index.php');
}

$options  = fetch_decision_options($pdo, $decisionId);
$criteria = fetch_decision_criteria($pdo, $decisionId);

if (count($options) < MIN_OPTIONS || count($criteria) < MIN_CRITERIA) {
    set_flash('danger', t('val.ratings_prereq'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=2');
}

$submittedRatings = $_POST['ratings'] ?? [];
if (!is_array($submittedRatings)) {
    set_flash('danger', t('val.ratings_payload'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=4');
}

// Strict integrity validation: ensure every option & criterion belongs to THIS decision
// and every required cell has an integer score between 1 and 10.
$validOptionIds    = array_map(static fn(array $o): int => (int) $o['id'], $options);
$validCriterionIds = array_map(static fn(array $c): int => (int) $c['id'], $criteria);

$validatedPairs = [];

foreach ($validCriterionIds as $criterionId) {
    foreach ($validOptionIds as $optionId) {
        if (!isset($submittedRatings[$criterionId][$optionId])) {
            set_flash('danger', t('val.ratings_missing_cell'));
            redirect_to('dashboard/room.php?id=' . $decisionId . '&step=4');
        }

        $rawScore = $submittedRatings[$criterionId][$optionId];
        $score = filter_var($rawScore, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => MIN_RATING,
                'max_range' => MAX_RATING,
            ],
        ]);

        if ($score === false) {
            set_flash('danger', tf('val.ratings_range', MIN_RATING, MAX_RATING));
            redirect_to('dashboard/room.php?id=' . $decisionId . '&step=4');
        }

        $validatedPairs[] = [
            'option_id'    => $optionId,
            'criterion_id' => $criterionId,
            'score'        => (int) $score,
        ];
    }
}

try {
    $pdo->beginTransaction();

    $upsert = $pdo->prepare(
        'INSERT INTO ratings (option_id, criterion_id, score)
         VALUES (:option_id, :criterion_id, :score)
         ON DUPLICATE KEY UPDATE score = VALUES(score)'
    );

    foreach ($validatedPairs as $pair) {
        $upsert->execute([
            ':option_id'    => $pair['option_id'],
            ':criterion_id' => $pair['criterion_id'],
            ':score'        => $pair['score'],
        ]);
    }

    $touch = $pdo->prepare(
        'UPDATE decisions SET updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :user_id'
    );
    $touch->execute([':id' => $decisionId, ':user_id' => $userId]);

    $pdo->commit();

    set_flash('success', t('flash.ratings_saved'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=5');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[DECISION ROOM] save-ratings failed: ' . $e->getMessage());
    set_flash('danger', t('flash.ratings_save_failed'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=4');
}
