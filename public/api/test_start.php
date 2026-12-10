<?php
/**
 * POST /api/test_start.php — создать попытку (FR-TEST-11, 14).
 * Возвращает attempt_id и дедлайн. Блокирует тест при первой попытке (locked_at).
 */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_role(ROLE_STUDENT);
csrf_check();

$body = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
$testId = (int) ($body['test_id'] ?? 0);

$test = test_view($testId);
if (!$test) {
    json_out(['ok' => false, 'error' => 'Тест не найден'], 404);
}

[$ok, $attemptOrError] = attempt_start($testId, (int) $user['id']);
if (!$ok) {
    json_out(['ok' => false, 'error' => $attemptOrError], 403);
}

json_out([
    'ok' => true,
    'attempt_id' => (int) $attemptOrError['id'],
    'deadline_at' => $attemptOrError['deadline_at'],
    'started_at' => $attemptOrError['started_at'],
]);
