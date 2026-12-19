<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('dashboard/create.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('danger', t('error.csrf'));
    redirect_to('dashboard/create.php');
}

$title       = trim((string) ($_POST['title'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$category    = trim((string) ($_POST['category'] ?? ''));

if ($title === '' || mb_strlen($title) < 3 || mb_strlen($title) > 150) {
    set_flash('danger', t('val.title_length'));
    redirect_to('dashboard/create.php');
}

if (mb_strlen($category) > 80) {
    set_flash('danger', t('val.category_length'));
    redirect_to('dashboard/create.php');
}

$pdo    = get_db();
$userId = (int) current_user_id();

try {
    $stmt = $pdo->prepare(
        "INSERT INTO decisions (user_id, title, description, category, status)
         VALUES (:user_id, :title, :description, :category, 'draft')"
    );
    $stmt->execute([
        ':user_id'     => $userId,
        ':title'       => $title,
        ':description' => $description !== '' ? $description : null,
        ':category'    => $category !== '' ? $category : null,
    ]);

    $decisionId = (int) $pdo->lastInsertId();
    set_flash('success', t('flash.decision_created'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=2');
} catch (Throwable $e) {
    error_log('[DECISION ROOM] save-decision failed: ' . $e->getMessage());
    set_flash('danger', t('flash.decision_create_failed'));
    redirect_to('dashboard/create.php');
}
