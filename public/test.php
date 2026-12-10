<?php
/** Прохождение теста (раздел 2.4, 5.4): попытка создаётся POST'ом через API,
 * правильные ответы не передаются в браузер (FR-TEST-4). */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT);

$id = (int) ($_GET['id'] ?? 0);
$test = test_view($id);
if (!$test || !$test['is_published']) {
    http_404();
}
if (!$test['is_current']) {
    // старую версию можно смотреть в истории результата, но не проходить
    http_403('Эта версия теста больше не актуальна. Откройте актуальную версию из списка тестов.');
}

// Существующая попытка (в т.ч. ленивая просрочка — правило 36)
$attempt = attempt_for_student($id, (int) $user['id']);

$questions = test_questions($id, false); // без правильных ответов (FR-TEST-4)
$saved = [];
if ($attempt && $attempt['status'] === 'in_progress') {
    foreach (db_all('SELECT question_id, answer_option_id FROM attempt_answers WHERE attempt_id = ?', [$attempt['id']]) as $a) {
        $saved[(int) $a['question_id']] = (int) $a['answer_option_id'];
    }
}

page('student/test.php', [
    'user' => $user, 'test' => $test, 'questions' => $questions,
    'attempt' => $attempt, 'saved' => $saved,
], ['title' => $test['title'], 'active' => 'tests', 'user' => $user]);
