<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => t('val.api_auth_required')], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => t('val.api_method_not_allowed')], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody ?: '', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

if (!verify_csrf(isset($payload['csrf_token']) ? (string) $payload['csrf_token'] : null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => t('error.csrf')], JSON_UNESCAPED_UNICODE);
    exit;
}

$decisionId = isset($payload['decision_id']) ? (int) $payload['decision_id'] : 0;
$weightsMap = $payload['weights'] ?? null;

if ($decisionId <= 0 || !is_array($weightsMap)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => t('val.api_invalid_payload')], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo      = get_db();
$userId   = (int) current_user_id();
$decision = fetch_owned_decision($pdo, $decisionId, $userId);

if (!$decision) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => t('error.unauthorized')], JSON_UNESCAPED_UNICODE);
    exit;
}

$criteria = fetch_decision_criteria($pdo, $decisionId);
if (count($criteria) < MIN_CRITERIA) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => t('val.api_invalid_criteria')], JSON_UNESCAPED_UNICODE);
    exit;
}

$validatedWeights = [];
$totalWeight = 0.0;

foreach ($criteria as $criterion) {
    $cId = (int) $criterion['id'];
    if (!array_key_exists($cId, $weightsMap) && !array_key_exists((string) $cId, $weightsMap)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => tf('val.api_missing_weight', $criterion['name'])], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rawVal = $weightsMap[$cId] ?? $weightsMap[(string) $cId];
    if (!is_numeric($rawVal)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => tf('val.api_invalid_weight', $criterion['name'])], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $w = round((float) $rawVal, 2);
    if ($w < 0.0 || $w > 100.0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => t('val.api_weight_range')], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $validatedWeights[$cId] = $w;
    $totalWeight += $w;
}

$totalWeight = round($totalWeight, 2);
if (abs($totalWeight - REQUIRED_WEIGHT_TOTAL) > WEIGHT_TOLERANCE) {
    http_response_code(422);
    echo json_encode([
        'ok'    => false,
        'error' => tf('val.api_weight_total', $totalWeight),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    $update = $pdo->prepare(
        'UPDATE criteria SET weight = :weight WHERE id = :id AND decision_id = :decision_id'
    );

    foreach ($validatedWeights as $cId => $weight) {
        $update->execute([
            ':weight'      => number_format($weight, 2, '.', ''),
            ':id'          => $cId,
            ':decision_id' => $decisionId,
        ]);
    }

    $touch = $pdo->prepare(
        'UPDATE decisions SET updated_at = CURRENT_TIMESTAMP WHERE id = :id AND user_id = :user_id'
    );
    $touch->execute([':id' => $decisionId, ':user_id' => $userId]);

    $pdo->commit();

    // Return fresh authoritative PHP recalculation
    $options  = fetch_decision_options($pdo, $decisionId);
    $freshCrit = fetch_decision_criteria($pdo, $decisionId);
    $ratings  = fetch_decision_ratings_matrix($pdo, $decisionId);
    $wsm      = calculate_wsm($options, $freshCrit, $ratings);

    echo json_encode([
        'ok'      => true,
        'message' => t('flash.whatif_saved'),
        'wsm'     => $wsm,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[DECISION ROOM] save-whatif-weights failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => t('flash.whatif_save_failed')], JSON_UNESCAPED_UNICODE);
}
