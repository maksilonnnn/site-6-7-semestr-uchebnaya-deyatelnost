<?php
/** Результат попытки с подсветкой и пояснениями (FR-TEST-7).
 * Для контрольного теста подсветки нет (FR-TEST-9).
 * Доступ (R3): ученик — только свои попытки; преподаватель — попытки учеников
 * своих классов; администратор — любые попытки (полный контроль, FR-ADMIN-8). */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT, ROLE_TEACHER, ROLE_ADMIN);

$attemptId = (int) ($_GET['attempt_id'] ?? 0);
$attempt = db_row('SELECT * FROM test_attempts WHERE id = ?', [$attemptId]);
if (!$attempt) {
    http_404();
}
$canView = (int) $attempt['student_id'] === (int) $user['id']
    || $user['role_code'] === ROLE_ADMIN
    || ($user['role_code'] === ROLE_TEACHER
        && teacher_owns_student((int) $user['id'], (int) $attempt['student_id']));
if (!$canView) {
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

// Для сотрудника (преподавателя/админа) показываем, чья это попытка.
$studentName = null;
if ((int) $attempt['student_id'] !== (int) $user['id']) {
    $st = db_row('SELECT last_name, first_name FROM users WHERE id = ?', [(int) $attempt['student_id']]);
    $studentName = $st ? $st['last_name'] . ' ' . $st['first_name'] : null;
}

page('student/result.php', [
    'user' => $user, 'attempt' => $attempt, 'test' => $test,
    'questions' => $questions, 'percent' => $percent, 'showAnswers' => $showAnswers,
    'studentName' => $studentName,
], ['title' => 'Результат', 'active' => 'tests', 'user' => $user]);
