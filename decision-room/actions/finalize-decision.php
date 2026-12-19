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
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=5');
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
$ratings  = fetch_decision_ratings_matrix($pdo, $decisionId);

// Authoritative server-side WSM validation
$wsm = calculate_wsm($options, $criteria, $ratings);
if (!$wsm['valid']) {
    foreach ($wsm['errors'] as $err) {
        set_flash('danger', $err);
    }
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=5');
}

try {
    $stmt = $pdo->prepare(
        "UPDATE decisions
         SET status = 'completed', updated_at = CURRENT_TIMESTAMP
         WHERE id = :id AND user_id = :user_id"
    );
    $stmt->execute([
        ':id'      => $decisionId,
        ':user_id' => $userId,
    ]);

    set_flash('success', t('flash.decision_finalized'));
    redirect_to('dashboard/results.php?id=' . $decisionId);
} catch (Throwable $e) {
    error_log('[DECISION ROOM] finalize-decision failed: ' . $e->getMessage());
    set_flash('danger', t('flash.decision_finalize_failed'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=5');
}
