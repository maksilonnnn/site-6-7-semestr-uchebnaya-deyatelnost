<?php
/** Создание и редактирование класса (FR-CLASS-1, 8). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

$id = (int) ($_GET['id'] ?? 0);
$class = $id ? db_row('SELECT * FROM classes WHERE id = ?', [$id]) : null;
if ($id && !$class) {
    http_404();
}
$errors = [];
$old = [
    'name' => $class['name'] ?? '', 'academic_year' => $class['academic_year'] ?? setting('academic_year'),
    'teacher_id' => $class['teacher_id'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $year = trim($_POST['academic_year'] ?? '');
    $teacherId = ((int) ($_POST['teacher_id'] ?? 0)) ?: null;

    if (mb_strlen($name) < 1 || mb_strlen($name) > 50) {
        $errors[] = 'Название класса: 1–50 символов';
    }
    if (!valid_academic_year($year)) {
        $errors[] = 'Учебный год в формате 2026/2027';
    }
    if ($teacherId && !db_val(
        "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND r.code = 'teacher' AND u.deleted_at IS NULL",
        [$teacherId]
    )) {
        $errors[] = 'Преподаватель не найден';
    }

    if (!$errors) {
        if ($class) {
            dbq('UPDATE classes SET name = ?, academic_year = ?, teacher_id = ?, updated_at = ? WHERE id = ?',
                [$name, $year, $teacherId, now(), $id]);
            flash_add('success', 'Класс сохранён');
        } else {
            // Код класса администратор не вводит: генерируется автоматически по правилам раздела 10.1
            dbq('INSERT INTO classes (name, academic_year, teacher_id, invite_code, created_at) VALUES (?, ?, ?, ?, ?)',
                [$name, $year, $teacherId, generate_unique_invite_code(), now()]);
            flash_add('success', 'Класс создан');
        }
        redirect('admin/classes.php');
    }
    $old = ['name' => $name, 'academic_year' => $year, 'teacher_id' => $teacherId];
}

$teachers = db_all(
    "SELECT u.id, u.last_name, u.first_name FROM users u
     JOIN roles r ON r.id = u.role_id WHERE r.code = 'teacher' AND u.deleted_at IS NULL ORDER BY u.last_name"
);

page('admin/class_edit.php', ['user' => $user, 'class' => $class, 'errors' => $errors, 'old' => $old, 'teachers' => $teachers],
    ['title' => $class ? 'Класс: ' . $class['name'] : 'Новый класс', 'active' => 'a-classes', 'user' => $user]);
