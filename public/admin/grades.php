<?php
/** Классы и оценки (FR-ADMIN-6 раздел 3.2): журнал любого класса. */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

$classes = db_all('SELECT * FROM classes ORDER BY name');
$selected = $classes[0] ?? null;
if (($_GET['class_id'] ?? '') !== '') {
    foreach ($classes as $c) {
        if ((int) $c['id'] === (int) $_GET['class_id']) {
            $selected = $c;
        }
    }
}
$topicId = (int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1');
$book = $selected ? gradebook_for_class((int) $selected['id'], $topicId) : ['columns' => [], 'rows' => []];

page('admin/grades.php', ['user' => $user, 'classes' => $classes, 'selected' => $selected, 'book' => $book],
    ['title' => 'Классы и оценки', 'active' => 'a-grades', 'user' => $user]);
