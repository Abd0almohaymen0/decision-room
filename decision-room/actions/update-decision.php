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
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=1');
}

$pdo      = get_db();
$userId   = (int) current_user_id();
$decision = fetch_owned_decision($pdo, $decisionId, $userId);

if (!$decision) {
    set_flash('danger', t('error.unauthorized'));
    redirect_to('dashboard/index.php');
}

$title       = trim((string) ($_POST['title'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$category    = trim((string) ($_POST['category'] ?? ''));

if ($title === '' || mb_strlen($title) < 3 || mb_strlen($title) > 150) {
    set_flash('danger', t('val.title_length'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=1');
}

if (mb_strlen($category) > 80) {
    set_flash('danger', t('val.category_length'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=1');
}

try {
    $stmt = $pdo->prepare(
        'UPDATE decisions
         SET title = :title,
             description = :description,
             category = :category,
             updated_at = CURRENT_TIMESTAMP
         WHERE id = :id AND user_id = :user_id'
    );
    $stmt->execute([
        ':title'       => $title,
        ':description' => $description !== '' ? $description : null,
        ':category'    => $category !== '' ? $category : null,
        ':id'          => $decisionId,
        ':user_id'     => $userId,
    ]);

    set_flash('success', t('flash.decision_updated'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=2');
} catch (Throwable $e) {
    error_log('[DECISION ROOM] update-decision failed: ' . $e->getMessage());
    set_flash('danger', t('flash.decision_update_failed'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=1');
}
