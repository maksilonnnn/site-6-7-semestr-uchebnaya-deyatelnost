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
    'teacher_id' => $class['teacher_id'] ?? '', 'invite_code' => $class['invite_code'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $year = trim($_POST['academic_year'] ?? '');
    $teacherId = ((int) ($_POST['teacher_id'] ?? 0)) ?: null;
    $code = strtoupper(trim($_POST['invite_code'] ?? ''));

    if (mb_strlen($name) < 1 || mb_strlen($name) > 50) {
        $errors[] = 'Название класса: 1–50 символов';
    }
    if (!valid_academic_year($year)) {
        $errors[] = 'Учебный год в формате 2026/2027';
    }
    if (!preg_match('/^[A-HJ-NP-Z2-9]{8}$/', $code)) {
        $errors[] = 'Код класса: 8 символов, заглавная латиница и цифры, без 0/O/1/I';
    } elseif (db_val('SELECT id FROM classes WHERE invite_code = ?' . ($class ? ' AND id != ' . (int) $class['id'] : ''), [$code])) {
        $errors[] = 'Такой код уже используется другим классом';
    }
    if ($teacherId && !db_val(
        "SELECT id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND r.code = 'teacher' AND u.deleted_at IS NULL",
        [$teacherId]
    )) {
        $errors[] = 'Преподаватель не найден';
    }

    if (!$errors) {
        if ($class) {
            dbq('UPDATE classes SET name = ?, academic_year = ?, teacher_id = ?, invite_code = ?, updated_at = ? WHERE id = ?',
                [$name, $year, $teacherId, $code, now(), $id]);
            flash_add('success', 'Класс сохранён');
        } else {
            dbq('INSERT INTO classes (name, academic_year, teacher_id, invite_code, created_at) VALUES (?, ?, ?, ?, ?)',
                [$name, $year, $teacherId, $code, now()]);
            flash_add('success', 'Класс создан');
        }
        redirect('admin/classes.php');
    }
    $old = ['name' => $name, 'academic_year' => $year, 'teacher_id' => $teacherId, 'invite_code' => $code];
}

$teachers = db_all(
    "SELECT u.id, u.last_name, u.first_name FROM users u
     JOIN roles r ON r.id = u.role_id WHERE r.code = 'teacher' AND u.deleted_at IS NULL ORDER BY u.last_name"
);

page('admin/class_edit.php', ['user' => $user, 'class' => $class, 'errors' => $errors, 'old' => $old, 'teachers' => $teachers],
    ['title' => $class ? 'Класс: ' . $class['name'] : 'Новый класс', 'active' => 'a-classes', 'user' => $user]);
