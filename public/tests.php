<?php
/** Список тестов курса и мои результаты (раздел 4.2, шаг 6). */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT);

$lessons = db_all(
    'SELECT l.id, l.title, l.sort_order FROM lessons l
     WHERE l.is_published = 1 AND l.deleted_at IS NULL ORDER BY l.sort_order'
);
$tests = [];
foreach ($lessons as $l) {
    $test = current_test_for_lesson((int) $l['id']);
    if (!$test) {
        continue;
    }
    $qCount = (int) db_val('SELECT COUNT(*) FROM questions WHERE test_id = ?', [$test['id']]);
    $attempt = attempt_for_student((int) $test['id'], (int) $user['id']);
    $tests[] = [
        'lesson' => $l,
        'test' => $test,
        'questions' => $qCount,
        'attempt' => $attempt,
        'best' => db_val(
            'SELECT MAX(score) FROM test_attempts WHERE test_id = ? AND student_id = ? AND status = "finished"',
            [$test['id'], $user['id']]
        ),
    ];
}
$control = current_control_test((int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1'));
$controlDone = $control ? has_finished_attempt_on_topic((int) $control['topic_id'], (int) $user['id']) : false;
$controlAssignment = ($control && $user['class_id']) ? db_row(
    'SELECT * FROM test_assignments WHERE test_id = ? AND class_id = ?',
    [$control['id'], (int) $user['class_id']]
) : null;

page('student/tests.php', [
    'user' => $user, 'tests' => $tests, 'control' => $control,
    'controlDone' => $controlDone, 'controlAssignment' => $controlAssignment,
], ['title' => 'Тесты', 'active' => 'tests', 'user' => $user]);
