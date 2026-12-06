<?php
/** Результаты тестов (FR-TEST-13): ученик, тест и версия, баллы, дата, статус.
 * Преподаватель видит попытки своих классов, администратор — всех классов (R3). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);

$isAdmin = $user['role_code'] === ROLE_ADMIN;

$testId = (int) ($_GET['test_id'] ?? 0);
// Приводим id конкретной версии к корню семейства (в т.ч. для уже сохранённых уведомлений).
if ($testId) {
    $testId = (int) db_val(
        'SELECT COALESCE(family_id, id) FROM tests WHERE id = ? AND deleted_at IS NULL',
        [$testId]
    );
}
$tests = db_all(
    "SELECT DISTINCT COALESCE(family_id, id) AS root_id FROM tests WHERE deleted_at IS NULL ORDER BY root_id"
);
$selectedTest = null;
foreach ($tests as $t) {
    if ((int) $t['root_id'] === $testId) {
        $selectedTest = $testId;
    }
}
if (!$selectedTest && $tests) {
    $selectedTest = (int) $tests[0]['root_id'];
}

$results = [];
$testTitles = [];
foreach ($tests as $t) {
    $root = db_row('SELECT * FROM tests WHERE id = ?', [(int) $t['root_id']]);
    // Админ видит попытки всех классов; преподаватель — только своих (FR-TEST-13).
    $sql = 'SELECT ta.*, u.last_name, u.first_name, tv.version
         FROM test_attempts ta
         JOIN tests tv ON tv.id = ta.test_id
         JOIN users u ON u.id = ta.student_id
         JOIN classes c ON c.id = u.class_id
         WHERE ta.test_id IN (
             SELECT id FROM tests WHERE (id = ? OR family_id = ?) AND deleted_at IS NULL
         )' . ($isAdmin ? '' : ' AND c.teacher_id = ?') . '
         ORDER BY ta.started_at DESC';
    $attemptRows = $isAdmin
        ? db_all($sql, [(int) $t['root_id'], (int) $t['root_id']])
        : db_all($sql, [(int) $t['root_id'], (int) $t['root_id'], (int) $user['id']]);
    if ($root) {
        $testTitles[(int) $t['root_id']] = $root['title'];
    }
    if ($selectedTest === (int) $t['root_id']) {
        $results = $attemptRows;
    }
}

page('teacher/results.php', [
    'user' => $user, 'tests' => $tests, 'testTitles' => $testTitles,
    'selectedTest' => $selectedTest, 'results' => $results, 'isAdmin' => $isAdmin,
], ['title' => 'Результаты', 'active' => $isAdmin ? 'a-materials' : 't-tests', 'user' => $user]);
