<?php
/** Результат попытки с подсветкой и пояснениями (FR-TEST-7).
 * Для контрольного теста подсветки нет (FR-TEST-9). */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT);

$attemptId = (int) ($_GET['attempt_id'] ?? 0);
$attempt = db_row('SELECT * FROM test_attempts WHERE id = ?', [$attemptId]);
if (!$attempt || (int) $attempt['student_id'] !== (int) $user['id']) {
    http_404(); // чужие попытки по прямому URL не открываются (15.2)
}
$attempt = attempt_expire_lazy($attempt);
// FR-TEST-4: правильные ответы недоступны, пока попытка не завершена.
if ($attempt['status'] === 'in_progress') {
    redirect('test.php?id=' . (int) $attempt['test_id']);
}
$test = test_view((int) $attempt['test_id']);
if (!$test) {
    http_404();
}
$questions = attempt_review($attemptId);
$percent = $attempt['max_score'] ? round($attempt['score'] / $attempt['max_score'] * 100) : 0;
$showAnswers = $test['kind'] !== 'control'; // контрольный — без подсветки (FR-TEST-9)

page('student/result.php', [
    'user' => $user, 'attempt' => $attempt, 'test' => $test,
    'questions' => $questions, 'percent' => $percent, 'showAnswers' => $showAnswers,
], ['title' => 'Результат', 'active' => 'tests', 'user' => $user]);
