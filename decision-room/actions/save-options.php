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
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=2');
}

$pdo      = get_db();
$userId   = (int) current_user_id();
$decision = fetch_owned_decision($pdo, $decisionId, $userId);

if (!$decision) {
    set_flash('danger', t('error.unauthorized'));
    redirect_to('dashboard/index.php');
}

$rawIds   = $_POST['option_id'] ?? [];
$rawNames = $_POST['option_name'] ?? [];
$rawDescs = $_POST['option_description'] ?? [];

if (!is_array($rawNames)) {
    set_flash('danger', t('val.options_payload'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=2');
}

$cleaned = [];
$seenNames = [];

foreach ($rawNames as $idx => $rawName) {
    $name = trim((string) $rawName);
    $desc = trim((string) ($rawDescs[$idx] ?? ''));
    $id   = isset($rawIds[$idx]) ? (int) $rawIds[$idx] : 0;

    if ($name === '' && $desc === '') {
        continue; // Ignore completely blank trailing rows
    }

    if ($name === '' || mb_strlen($name) > 120) {
        set_flash('danger', t('val.option_name_length'));
        redirect_to('dashboard/room.php?id=' . $decisionId . '&step=2');
    }

    $lower = mb_strtolower($name);
    if (isset($seenNames[$lower])) {
        set_flash('danger', tf('val.option_duplicate', $name));
        redirect_to('dashboard/room.php?id=' . $decisionId . '&step=2');
    }
    $seenNames[$lower] = true;

    $cleaned[] = [
        'id'          => $id,
        'name'        => $name,
        'description' => $desc !== '' ? $desc : null,
    ];
}

$count = count($cleaned);
if ($count < MIN_OPTIONS || $count > MAX_OPTIONS) {
    set_flash('danger', tf('val.options_count', MIN_OPTIONS, MAX_OPTIONS, $count));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=2');
}

try {
    $pdo->beginTransaction();

    $existingOptions = fetch_decision_options($pdo, $decisionId);
    $existingIds = array_map(static fn(array $row): int => (int) $row['id'], $existingOptions);
    $existingLookup = array_flip($existingIds);

    $keptIds = [];
    $addedNewOption = false;

    $updateStmt = $pdo->prepare(
        'UPDATE options SET name = :name, description = :description
         WHERE id = :id AND decision_id = :decision_id'
    );
    $insertStmt = $pdo->prepare(
        'INSERT INTO options (decision_id, name, description)
         VALUES (:decision_id, :name, :description)'
    );

    foreach ($cleaned as $item) {
        if ($item['id'] > 0 && isset($existingLookup[$item['id']])) {
            $updateStmt->execute([
                ':name'        => $item['name'],
                ':description' => $item['description'],
                ':id'          => $item['id'],
                ':decision_id' => $decisionId,
            ]);
            $keptIds[] = $item['id'];
        } else {
            $insertStmt->execute([
                ':decision_id' => $decisionId,
                ':name'        => $item['name'],
                ':description' => $item['description'],
            ]);
            $keptIds[] = (int) $pdo->lastInsertId();
            $addedNewOption = true;
        }
    }

    // Delete options that were removed by the user (ratings cascade automatically)
    $toDelete = array_diff($existingIds, $keptIds);
    if (!empty($toDelete)) {
        $delStmt = $pdo->prepare('DELETE FROM options WHERE id = :id AND decision_id = :decision_id');
        foreach ($toDelete as $delId) {
            $delStmt->execute([
                ':id'          => $delId,
                ':decision_id' => $decisionId,
            ]);
        }
    }

    // If a new alternative was added to a previously completed decision, mark as draft until rated
    $touchSql = $addedNewOption
        ? "UPDATE decisions SET status = 'draft', updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :user_id"
        : "UPDATE decisions SET updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :user_id";
    $touchStmt = $pdo->prepare($touchSql);
    $touchStmt->execute([':id' => $decisionId, ':user_id' => $userId]);

    $pdo->commit();

    set_flash('success', t('flash.options_saved'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[DECISION ROOM] save-options failed: ' . $e->getMessage());
    set_flash('danger', t('flash.options_save_failed'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=2');
}
