<?php
/** Все уроки и тесты (FR-ADMIN-8): просмотр всего, вопросы заблокированного — только чтение. */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

$lessons = db_all(
    'SELECT l.*, CONCAT(u.last_name, " ", u.first_name) AS author_name FROM lessons l
     JOIN users u ON u.id = l.created_by WHERE l.deleted_at IS NULL ORDER BY l.sort_order'
);
$tests = db_all(
    "SELECT t.*, l.title AS lesson_title, CONCAT(u.last_name, ' ', u.first_name) AS author_name,
            (SELECT COUNT(*) FROM questions q WHERE q.test_id = t.id) AS questions
     FROM tests t LEFT JOIN lessons l ON l.id = t.lesson_id
     JOIN users u ON u.id = t.created_by
     WHERE t.deleted_at IS NULL ORDER BY t.id"
);

page('admin/materials.php', ['user' => $user, 'lessons' => $lessons, 'tests' => $tests],
    ['title' => 'Все материалы', 'active' => 'a-materials', 'user' => $user]);
