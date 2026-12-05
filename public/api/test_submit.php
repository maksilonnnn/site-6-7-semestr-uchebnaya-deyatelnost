<?php
/**
 * POST /api/test_submit.php — проверить ответы и завершить попытку (FR-TEST-5, 7).
 * Целостность: только вопросы этого теста и варианты этих вопросов (раздел 11.6).
 * Контрольный тест: подсветки нет, результаты сохраняются (FR-TEST-9, 10).
 */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_role(ROLE_STUDENT);
csrf_check();

$body = json_body();
$attemptId = (int) ($body['attempt_id'] ?? 0);
$answers = is_array($body['answers'] ?? null) ? $body['answers'] : [];

$attempt = db_row('SELECT * FROM test_attempts WHERE id = ?', [$attemptId]);
if (!$attempt || (int) $attempt['student_id'] !== (int) $user['id']) {
    json_out(['ok' => false, 'error' => 'Попытка не найдена'], 404);
}
if ($attempt['status'] !== 'in_progress') {
    json_out(['ok' => false, 'error' => 'Попытка уже завершена'], 409); // раздел 11.6/11.8
}

// Просрочка до приёма ответов: expired по сохранённым, новые ответы не принимаются (11.6).
// Допуск ATTEMPT_GRACE_SECONDS сглаживает задержку сети и часов клиента.
if ($attempt['deadline_at'] && strtotime($attempt['deadline_at']) + ATTEMPT_GRACE_SECONDS < time()) {
    attempt_finish($attempt, 'expired');
    json_out(['ok' => false, 'error' => 'Время вышло: попытка завершена по сохранённым ответам', 'expired' => true], 409);
}

// Контрольный тест: одно окно попытки (FR-TEST-11) — не проверяем окно здесь:
// старт уже прошёл проверку назначения; отправка после дедлайна запрещена выше.

$testId = (int) $attempt['test_id'];
$validQuestions = [];
foreach (db_all('SELECT id FROM questions WHERE test_id = ?', [$testId]) as $q) {
    $validQuestions[(int) $q['id']] = true;
}

$written = 0;
foreach ($answers as $questionId => $optionId) {
    $qid = (int) $questionId;
    if (!isset($validQuestions[$qid])) {
        continue; // чужие question_id отклоняются (раздел 11.6)
    }
    [$ok] = attempt_save_answer($attempt, $qid, $optionId !== null ? (int) $optionId : null);
    if ($ok) {
        $written++;
    }
}

$score = attempt_finish($attempt, 'finished');
json_out([
    'ok' => true,
    'attempt_id' => $attemptId,
    'score' => $score,
    'max_score' => attempt_max_score($attempt),
    'answers_saved' => $written,
]);
