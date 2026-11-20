<?php
/** POST /api/progress.php — обновить прогресс урока (идемпотентно, без отката — FR-LESSON-8). */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_role(ROLE_STUDENT);
csrf_check();

$body = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
$lessonId = (int) ($body['lesson_id'] ?? 0);
$complete = !empty($body['complete']);

$lesson = lesson_view($lessonId);
if (!$lesson) {
    json_out(['ok' => false, 'error' => 'Урок не найден'], 404);
}

lesson_start((int) $user['id'], $lessonId);
if ($complete) {
    // завершение только после попытки теста (FR-LESSON-4) — здесь только вперёд
    lesson_complete((int) $user['id'], $lessonId);
}
json_out(['ok' => true]);
