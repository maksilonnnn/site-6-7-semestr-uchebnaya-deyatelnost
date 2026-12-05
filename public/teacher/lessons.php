<?php
/** Мои уроки: все уроки курса; свои — редактирование, чужие — чтение (раздел 3.3). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);

$lessons = db_all(
    'SELECT l.*, CONCAT(u.last_name, " ", u.first_name) AS author_name
     FROM lessons l JOIN users u ON u.id = l.created_by
     WHERE l.deleted_at IS NULL ORDER BY l.sort_order'
);

page('teacher/lessons.php', ['user' => $user, 'lessons' => $lessons],
    ['title' => 'Мои уроки', 'active' => 't-lessons', 'user' => $user]);
