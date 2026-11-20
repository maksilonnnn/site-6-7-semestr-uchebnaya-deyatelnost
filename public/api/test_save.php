<?php
/** POST /api/test_save.php — автосохранение ответов (FR-TEST-18, P2; upsert по attempt+question). */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_role(ROLE_STUDENT);
csrf_check();

$body = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
$attemptId = (int) ($body['attempt_id'] ?? 0);
$answers = $body['answers'] ?? [];

$attempt = db_row('SELECT * FROM test_attempts WHERE id = ?', [$attemptId]);
if (!$attempt || (int) $attempt['student_id'] !== (int) $user['id']) {
    json_out(['ok' => false, 'error' => 'Попытка не найдена'], 404); // только владелец (раздел 11.6)
}

$saved = 0;
$lastError = null;
foreach ($answers as $questionId => $optionId) {
    [$ok, $err] = attempt_save_answer($attempt, (int) $questionId, $optionId !== null ? (int) $optionId : null);
    if ($ok) {
        $saved++;
    } else {
        $lastError = $err;
    }
}
json_out(['ok' => $saved > 0 || $lastError === null, 'saved' => $saved, 'error' => $lastError]);
