<?php
/**
 * POST /api/test_start.php — создать попытку (FR-TEST-11, 14).
 * Возвращает attempt_id и дедлайн. Блокирует тест при первой попытке (locked_at).
 * В P0 эндпоинт работает только с самоконтролем (см. attempt_start для контроля).
 */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_role(ROLE_STUDENT);
csrf_check();

$body = json_body();
$testId = (int) ($body['test_id'] ?? 0);

$test = test_view($testId);
if (!$test) {
    json_out(['ok' => false, 'error' => 'Тест не найден'], 404);
}

[$ok, $attemptOrError, $assignment] = attempt_start($testId, (int) $user['id']);
if (!$ok) {
    json_out(['ok' => false, 'error' => $attemptOrError], 403);
}

json_out([
    'ok' => true,
    'attempt_id' => (int) $attemptOrError['id'],
    'deadline_at' => $attemptOrError['deadline_at'],
    'started_at' => $attemptOrError['started_at'],
    // Секунды до дедлайна считает сервер: клиенту не нужно угадывать часовой пояс.
    'seconds_left' => $attemptOrError['deadline_at']
        ? max(0, strtotime($attemptOrError['deadline_at']) - time())
        : null,
]);
