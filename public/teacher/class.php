<?php
/** Мои классы и журнал оценок (FR-CLASS-4, 5): только свои классы. */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER);

$classes = teacher_classes((int) $user['id']);
if (!$classes) {
    http_403('За вами не закреплён ни один класс.');
}
$selected = $classes[0];
if (($_GET['class_id'] ?? '') !== '') {
    $requested = null;
    foreach ($classes as $c) {
        if ((int) $c['id'] === (int) $_GET['class_id']) {
            $selected = $c;
            $requested = true;
        }
    }
    // FR-CLASS-5: класс, где преподаватель не назначен, недоступен явно
    if ($requested === null) {
        http_403('Этот класс не закреплён за вами.');
    }
}
$topicId = (int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1');
$book = gradebook_for_class((int) $selected['id'], $topicId);

page('teacher/class.php', [
    'user' => $user, 'classes' => $classes, 'selected' => $selected,
    'book' => $book, 'topicId' => $topicId,
], ['title' => 'Мой класс', 'active' => 't-class', 'user' => $user]);
