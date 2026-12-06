<?php
/** Мои тесты: семейства тестов курса со статусами и версиями (FR-TEST-13, 16).
 * Админ открывает список наравне с преподавателем и управляет всеми тестами (R3). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete_test') {
        $testId = (int) ($_POST['test_id'] ?? 0);
        // id может быть любой версией семейства — разрешаем в корень.
        $member = db_row('SELECT * FROM tests WHERE id = ? AND deleted_at IS NULL', [$testId]);
        $rootId = $member ? (int) ($member['family_id'] ?: $member['id']) : 0;
        $root = $rootId
            ? db_row('SELECT * FROM tests WHERE id = ? AND deleted_at IS NULL', [$rootId])
            : null;
        if (!$root) {
            flash_add('error', 'Тест не найден или уже удалён');
            redirect('teacher/tests.php');
        }
        if (!can_edit_material($user, (string) $root['created_by'])) {
            http_403('Удалять тест может только его автор или администратор.');
        }
        // Мягкое удаление всего семейства: корень + все версии (R6).
        // Попытки, оценки и прогресс не меняются — история сохраняется.
        dbq('UPDATE tests SET deleted_at = ?, is_published = 0, updated_at = ?
            WHERE (id = ? OR family_id = ?) AND deleted_at IS NULL',
            [now(), now(), $rootId, $rootId]);
        flash_add('success', 'Тест «' . $root['title'] . '» удалён. История попыток и оценок сохранена.');
        redirect('teacher/tests.php');
    }
    http_403('Неизвестное действие');
}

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
        // админ управляет любым тестом: can_edit_material true для ROLE_ADMIN
        'mine' => can_edit_material($user, (string) $root['created_by']),
    ];
}

page('teacher/tests.php', ['user' => $user, 'rows' => $rows],
    ['title' => 'Мои тесты', 'active' => $user['role_code'] === ROLE_ADMIN ? 'a-materials' : 't-tests', 'user' => $user]);
