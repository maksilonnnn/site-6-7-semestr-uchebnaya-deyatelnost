<?php
/** Мои тесты: семейства тестов курса со статусами блокировки и версиями (FR-TEST-13, 16). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER);

$families = db_all(
    "SELECT COALESCE(family_id, id) AS root_id, MAX(version) AS versions, MIN(id) AS min_id
     FROM tests WHERE deleted_at IS NULL
     GROUP BY COALESCE(family_id, id)
     ORDER BY MIN(id)"
);
$rows = [];
foreach ($families as $f) {
    $root = db_row(
        'SELECT t.*, l.title AS lesson_title, (SELECT COUNT(*) FROM questions q WHERE q.test_id = t.id) AS questions,
                (SELECT COUNT(*) FROM test_attempts ta WHERE COALESCE(t.family_id, t.id) = COALESCE(ta.test_id, ta.test_id)
                  AND EXISTS (SELECT 1 FROM tests tv WHERE tv.id = ta.test_id AND (tv.id = t.id OR tv.family_id = t.id))) AS attempts
         FROM tests t LEFT JOIN lessons l ON l.id = t.lesson_id WHERE t.id = ?',
        [(int) $f['root_id']]
    );
    if (!$root) continue;
    $latest = db_row('SELECT * FROM tests WHERE id = ?', [(int) $f['root_id']]);
    if ((int) $f['versions'] > 1) {
        $latest = db_row(
            'SELECT * FROM tests WHERE (id = ? OR family_id = ?) AND deleted_at IS NULL ORDER BY version DESC LIMIT 1',
            [(int) $f['root_id'], (int) $f['root_id']]
        );
    }
    // попытки по всему семейству
    $attemptCount = (int) db_val(
        'SELECT COUNT(*) FROM test_attempts ta JOIN tests t ON t.id = ta.test_id
         WHERE t.deleted_at IS NULL AND (t.id = ? OR t.family_id = ?)',
        [(int) $f['root_id'], (int) $f['root_id']]
    );
    $rows[] = [
        'root' => $root,
        'latest' => $latest,
        'versions' => (int) $f['versions'],
        'questions' => (int) db_val('SELECT COUNT(*) FROM questions WHERE test_id = ?', [(int) $latest['id']]),
        'attempts' => $attemptCount,
        'mine' => (int) $root['created_by'] === (int) $user['id'],
    ];
}

page('teacher/tests.php', ['user' => $user, 'rows' => $rows],
    ['title' => 'Мои тесты', 'active' => 't-tests', 'user' => $user]);
