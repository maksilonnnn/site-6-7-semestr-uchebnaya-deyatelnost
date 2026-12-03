<?php
/** Прохождение теста (раздел 2.4, 5.4): попытка создаётся POST'ом через API,
 * правильные ответы не передаются в браузер (FR-TEST-4). */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT, ROLE_TEACHER, ROLE_ADMIN);
// Преподаватель и админ смотрят тест в режиме предпросмотра: без попытки и без таймера.
$preview = $user['role_code'] !== ROLE_STUDENT;

$id = (int) ($_GET['id'] ?? 0);
$test = test_view($id);
if (!$test || (!$test['is_published'] && !$preview)) {
    http_404();
}
if (!$preview && $test['kind'] === 'self_control' && !$test['is_current']) {
    // старую версию можно смотреть в истории результата, но не проходить
    http_403('Эта версия теста больше не актуальна. Откройте актуальную версию из списка тестов.');
}

// Существующая попытка (в т.ч. ленивая просрочка — правило 36)
$attempt = $preview ? null : attempt_for_student($id, (int) $user['id']);

// В предпросмотре преподаватель видит верные ответы и пояснения.
$questions = test_questions($id, $preview);
$saved = [];
if (!$preview && $attempt && $attempt['status'] === 'in_progress') {
    foreach (db_all('SELECT question_id, answer_option_id FROM attempt_answers WHERE attempt_id = ?', [$attempt['id']]) as $a) {
        $saved[(int) $a['question_id']] = (int) $a['answer_option_id'];
    }
}

// Для контрольного теста — проверка назначения и окна (P2-логика доступна уже в схеме)
$assignment = null;
if (!$preview && $test['kind'] === 'control' && $user['class_id']) {
    $assignment = db_row('SELECT * FROM test_assignments WHERE test_id = ? AND class_id = ?', [$id, (int) $user['class_id']]);
}
$blockers = [];
if (!$preview && $test['kind'] === 'control') {
    if (!$assignment) {
        $blockers[] = 'Контрольный тест ещё не назначен вашему классу.';
    } else {
        $now = time();
        if ($now < strtotime($assignment['scheduled_at'])) {
            $blockers[] = 'Тест откроется ' . fmt_datetime($assignment['scheduled_at']) . '.';
        }
        if ($assignment['deadline_at'] && $now > strtotime($assignment['deadline_at'])) {
            $blockers[] = 'Срок прохождения истёк (' . fmt_datetime($assignment['deadline_at']) . ').';
        }
    }
    if (has_finished_attempt_on_topic((int) $test['topic_id'], (int) $user['id'])) {
        $blockers[] = 'Контрольный тест можно пройти только один раз. Ваша попытка уже есть в профиле.';
    }
}

page('student/test.php', [
    'user' => $user, 'test' => $test, 'questions' => $questions,
    'attempt' => $attempt, 'saved' => $saved, 'blockers' => $blockers,
    'preview' => $preview,
], ['title' => $test['title'], 'active' => 'tests', 'user' => $user]);
