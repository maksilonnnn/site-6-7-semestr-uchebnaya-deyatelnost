<?php
/** Журнал класса (FR-CLASS-4, 5): преподаватель — свои классы, админ — все классы (R3).
 * Проверка прав на сервере: чужому классу преподавателя — 403, админу открыт любой. */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);

// Админ видит журнал любого класса (FR-ADMIN-6/8); преподаватель — только закреплённых.
if ($user['role_code'] === ROLE_ADMIN) {
    $classes = db_all('SELECT * FROM classes ORDER BY name');
} else {
    $classes = teacher_classes((int) $user['id']);
}
if (!$classes) {
    http_403('За вами не закреплён ни один класс. Обратитесь к администратору.');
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
], ['title' => 'Мой класс', 'active' => $user['role_code'] === ROLE_ADMIN ? 'a-grades' : 't-class', 'user' => $user]);
