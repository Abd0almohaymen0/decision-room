<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('dashboard/index.php');
}

$redirectTarget = (string) ($_POST['redirect'] ?? 'dashboard/index.php');
$allowedRedirects = ['dashboard/index.php', 'dashboard/history.php'];
if (!in_array($redirectTarget, $allowedRedirects, true)) {
    $redirectTarget = 'dashboard/index.php';
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('danger', t('error.csrf'));
    redirect_to($redirectTarget);
}

$decisionId = filter_input(INPUT_POST, 'decision_id', FILTER_VALIDATE_INT) ?: 0;
if ($decisionId <= 0) {
    set_flash('danger', t('error.not_found'));
    redirect_to($redirectTarget);
}

$pdo      = get_db();
$userId   = (int) current_user_id();
$decision = fetch_owned_decision($pdo, $decisionId, $userId);

if (!$decision) {
    set_flash('danger', t('error.unauthorized'));
    redirect_to($redirectTarget);
}

try {
    $stmt = $pdo->prepare('DELETE FROM decisions WHERE id = :id AND user_id = :user_id');
    $stmt->execute([
        ':id'      => $decisionId,
        ':user_id' => $userId,
    ]);

    set_flash('success', tf('flash.decision_deleted', $decision['title']));
} catch (Throwable $e) {
    error_log('[DECISION ROOM] delete-decision failed: ' . $e->getMessage());
    set_flash('danger', t('flash.decision_delete_failed'));
}

redirect_to($redirectTarget);
