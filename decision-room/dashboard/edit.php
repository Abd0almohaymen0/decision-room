<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

require_auth();

$decisionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($decisionId <= 0) {
    set_flash('danger', t('error.not_found'));
    redirect_to('dashboard/index.php');
}

$pdo      = get_db();
$userId   = (int) current_user_id();
$decision = fetch_owned_decision($pdo, $decisionId, $userId);

if (!$decision) {
    set_flash('danger', t('error.unauthorized'));
    redirect_to('dashboard/index.php');
}

// Route directly into Step 1 of the unified Decision Builder
redirect_to('dashboard/room.php?id=' . $decisionId . '&step=1');
