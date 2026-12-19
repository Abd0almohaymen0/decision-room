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
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
}

$pdo      = get_db();
$userId   = (int) current_user_id();
$decision = fetch_owned_decision($pdo, $decisionId, $userId);

if (!$decision) {
    set_flash('danger', t('error.unauthorized'));
    redirect_to('dashboard/index.php');
}

$rawIds     = $_POST['criterion_id'] ?? [];
$rawNames   = $_POST['criterion_name'] ?? [];
$rawDescs   = $_POST['criterion_description'] ?? [];
$rawWeights = $_POST['criterion_weight'] ?? [];

if (!is_array($rawNames) || !is_array($rawWeights)) {
    set_flash('danger', t('val.criteria_payload'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
}

$cleaned    = [];
$seenNames  = [];
$totalWeight = 0.0;

foreach ($rawNames as $idx => $rawName) {
    $name      = trim((string) $rawName);
    $desc      = trim((string) ($rawDescs[$idx] ?? ''));
    $weightStr = trim((string) ($rawWeights[$idx] ?? ''));
    $id        = isset($rawIds[$idx]) ? (int) $rawIds[$idx] : 0;

    if ($name === '' && $desc === '' && ($weightStr === '' || $weightStr === '0')) {
        continue;
    }

    if ($name === '' || mb_strlen($name) > 120) {
        set_flash('danger', t('val.criterion_name_length'));
        redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
    }

    if (!is_numeric($weightStr)) {
        set_flash('danger', tf('val.criterion_weight_numeric', $name));
        redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
    }

    $weight = round((float) $weightStr, 2);
    if ($weight < 0.0 || $weight > 100.0) {
        set_flash('danger', tf('val.criterion_weight_range', $name));
        redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
    }

    $lower = mb_strtolower($name);
    if (isset($seenNames[$lower])) {
        set_flash('danger', tf('val.criterion_duplicate', $name));
        redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
    }
    $seenNames[$lower] = true;

    $totalWeight += $weight;
    $cleaned[] = [
        'id'          => $id,
        'name'        => $name,
        'description' => $desc !== '' ? $desc : null,
        'weight'      => $weight,
    ];
}

$count = count($cleaned);
if ($count < MIN_CRITERIA || $count > MAX_CRITERIA) {
    set_flash('danger', tf('val.criteria_count', MIN_CRITERIA, MAX_CRITERIA, $count));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
}

$totalWeight = round($totalWeight, 2);
if (abs($totalWeight - REQUIRED_WEIGHT_TOTAL) > WEIGHT_TOLERANCE) {
    set_flash('danger', tf('val.weight_total_exact', $totalWeight));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
}

try {
    $pdo->beginTransaction();

    $existingCriteria = fetch_decision_criteria($pdo, $decisionId);
    $existingIds = array_map(static fn(array $row): int => (int) $row['id'], $existingCriteria);
    $existingLookup = array_flip($existingIds);

    $keptIds = [];
    $addedNewCriterion = false;

    $updateStmt = $pdo->prepare(
        'UPDATE criteria SET name = :name, description = :description, weight = :weight
         WHERE id = :id AND decision_id = :decision_id'
    );
    $insertStmt = $pdo->prepare(
        'INSERT INTO criteria (decision_id, name, description, weight)
         VALUES (:decision_id, :name, :description, :weight)'
    );

    foreach ($cleaned as $item) {
        if ($item['id'] > 0 && isset($existingLookup[$item['id']])) {
            $updateStmt->execute([
                ':name'        => $item['name'],
                ':description' => $item['description'],
                ':weight'      => number_format($item['weight'], 2, '.', ''),
                ':id'          => $item['id'],
                ':decision_id' => $decisionId,
            ]);
            $keptIds[] = $item['id'];
        } else {
            $insertStmt->execute([
                ':decision_id' => $decisionId,
                ':name'        => $item['name'],
                ':description' => $item['description'],
                ':weight'      => number_format($item['weight'], 2, '.', ''),
            ]);
            $keptIds[] = (int) $pdo->lastInsertId();
            $addedNewCriterion = true;
        }
    }

    $toDelete = array_diff($existingIds, $keptIds);
    if (!empty($toDelete)) {
        $delStmt = $pdo->prepare('DELETE FROM criteria WHERE id = :id AND decision_id = :decision_id');
        foreach ($toDelete as $delId) {
            $delStmt->execute([
                ':id'          => $delId,
                ':decision_id' => $decisionId,
            ]);
        }
    }

    $touchSql = $addedNewCriterion
        ? "UPDATE decisions SET status = 'draft', updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :user_id"
        : "UPDATE decisions SET updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :user_id";
    $touchStmt = $pdo->prepare($touchSql);
    $touchStmt->execute([':id' => $decisionId, ':user_id' => $userId]);

    $pdo->commit();

    set_flash('success', t('flash.criteria_saved'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=4');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[DECISION ROOM] save-criteria failed: ' . $e->getMessage());
    set_flash('danger', t('flash.criteria_save_failed'));
    redirect_to('dashboard/room.php?id=' . $decisionId . '&step=3');
}
