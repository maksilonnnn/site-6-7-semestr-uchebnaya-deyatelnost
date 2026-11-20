<?php
/** Мой класс (FR-CLASS-3, правило в 3.3): только ФИО, без оценок и email других. */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT);

if (!$user['class_id']) {
    http_403('Вы не привязаны к классу. Обратитесь к администратору.');
}
$class = db_row('SELECT * FROM classes WHERE id = ?', [(int) $user['class_id']]);
$classmates = db_all(
    "SELECT u.last_name, u.first_name, u.middle_name
     FROM users u JOIN roles r ON r.id = u.role_id
     WHERE u.class_id = ? AND r.code = 'student' AND u.deleted_at IS NULL
     ORDER BY u.last_name, u.first_name",
    [(int) $user['class_id']]
);
$teacher = db_row('SELECT last_name, first_name, middle_name FROM users WHERE id = ?', [$class['teacher_id']]);

page('student/class.php', ['user' => $user, 'class' => $class, 'classmates' => $classmates, 'teacher' => $teacher],
    ['title' => 'Мой класс', 'active' => 'class', 'user' => $user]);
