<?php
/** Классы (FR-ADMIN-7, 8): создание, преподаватель, состав, коды. */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'regenerate_code') {
        // FR-CLASS-8: старый код перестаёт действовать
        $classId = (int) ($_POST['class_id'] ?? 0);
        dbq('UPDATE classes SET invite_code = ?, updated_at = ? WHERE id = ?',
            [generate_unique_invite_code($classId), now(), $classId]);
        flash_add('success', 'Код класса перегенерирован: старый код больше не действует');
        redirect('admin/classes.php');
    } elseif ($action === 'reassign') {
        // FR-ADMIN-10: при блокировке преподавателя назначить нового
        $classId = (int) ($_POST['class_id'] ?? 0);
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $t = db_row("SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?", [$teacherId]);
        if (!$t || $t['role_code'] !== 'teacher' || $t['deleted_at']) {
            $errors[] = 'Новый преподаватель должен быть действующим преподавателем';
        } else {
            dbq('UPDATE classes SET teacher_id = ?, updated_at = ? WHERE id = ?', [$teacherId, now(), $classId]);
            flash_add('success', 'Преподаватель класса назначен');
        }
    }
}

$classes = db_all(
    'SELECT c.*, CONCAT(u.last_name, " ", u.first_name) AS teacher_name,
            (SELECT COUNT(*) FROM users us WHERE us.class_id = c.id AND us.deleted_at IS NULL
               AND us.role_id = (SELECT id FROM roles WHERE code = "student")) AS students
     FROM classes c LEFT JOIN users u ON u.id = c.teacher_id
     ORDER BY c.name'
);
$teachers = db_all(
    "SELECT u.id, u.last_name, u.first_name, u.is_blocked FROM users u
     JOIN roles r ON r.id = u.role_id WHERE r.code = 'teacher' AND u.deleted_at IS NULL ORDER BY u.last_name"
);

page('admin/classes.php', ['user' => $user, 'classes' => $classes, 'teachers' => $teachers, 'errors' => $errors],
    ['title' => 'Классы', 'active' => 'a-classes', 'user' => $user]);
