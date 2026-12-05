<?php
/** Назначение контрольного теста классу: дата и дедлайн (FR-TEST-20, P2).
 * Админ назначает тест любому классу и видит все назначения (R3). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);

$isAdmin = $user['role_code'] === ROLE_ADMIN;
$control = db_row("SELECT * FROM tests WHERE kind = 'control' AND is_current = 1 AND is_published = 1 AND deleted_at IS NULL ORDER BY id DESC LIMIT 1");
$classes = $isAdmin
    ? db_all('SELECT * FROM classes ORDER BY name')
    : teacher_classes((int) $user['id']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $control) {
    csrf_check();
    $classId = (int) ($_POST['class_id'] ?? 0);
    $scheduled = trim($_POST['scheduled_at'] ?? '');
    $deadline = trim($_POST['deadline_at'] ?? '');

    if (!$isAdmin && !teacher_owns_class((int) $user['id'], $classId)) {
        $errors[] = 'Можно назначать только своему классу';
    }
    if (!strtotime($scheduled)) {
        $errors[] = 'Укажите дату и время теста';
    }
    if ($deadline && strtotime($deadline) < strtotime($scheduled)) {
        $errors[] = 'Дедлайн не может быть раньше даты теста';
    }
    if (!$errors) {
        dbq(
            'INSERT INTO test_assignments (test_id, class_id, scheduled_at, deadline_at, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE scheduled_at = VALUES(scheduled_at), deadline_at = VALUES(deadline_at), updated_at = NOW()',
            [(int) $control['id'], $classId, date('Y-m-d H:i:s', strtotime($scheduled)),
             $deadline ? date('Y-m-d H:i:s', strtotime($deadline)) : null, (int) $user['id'], now()]
        );
        flash_add('success', 'Контрольный тест назначен классу');
        redirect('teacher/assignments.php');
    }
}

$assignments = $control ? db_all(
    'SELECT ta.*, c.name AS class_name FROM test_assignments ta
     JOIN classes c ON c.id = ta.class_id
     WHERE ta.test_id = ?' . ($isAdmin ? '' : ' AND c.teacher_id = ?') . '
     ORDER BY ta.scheduled_at',
    $isAdmin ? [(int) $control['id']] : [(int) $control['id'], (int) $user['id']]
) : [];

page('teacher/assignments.php', [
    'user' => $user, 'control' => $control, 'classes' => $classes,
    'assignments' => $assignments, 'errors' => $errors,
], ['title' => 'Назначение теста', 'active' => $isAdmin ? 'a-materials' : 't-tests', 'user' => $user]);
