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
    // Завершение только после попытки теста урока (FR-LESSON-4).
    if (current_test_for_lesson($lessonId) !== null) {
        $hasAttempt = (bool) db_val(
            'SELECT COUNT(*) FROM test_attempts ta JOIN tests t ON t.id = ta.test_id
             WHERE ta.student_id = ? AND t.lesson_id = ? AND ta.status IN ("finished","expired")',
            [(int) $user['id'], $lessonId]
        );
        if (!$hasAttempt) {
            json_out(['ok' => false, 'error' => 'Сначала завершите тест урока'], 409);
        }
    }
    lesson_complete((int) $user['id'], $lessonId);
}
json_out(['ok' => true]);
