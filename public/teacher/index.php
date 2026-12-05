<?php
/** Обзор преподавателя (FR-HOME-3): выбор класса, статистика, последние изменения.
 * Админ видит обзор любого класса (R3): классы — все, последние оценки — все. */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);

$isAdmin = $user['role_code'] === ROLE_ADMIN;

if ($isAdmin) {
    $classes = db_all('SELECT * FROM classes ORDER BY name');
} else {
    $classes = teacher_classes((int) $user['id']);
}
if (!$classes) {
    http_403('За вами не закреплён ни один класс. Обратитесь к администратору.');
}
$selected = $classes[0];
if (($_GET['class_id'] ?? '') !== '') {
    foreach ($classes as $c) {
        if ((int) $c['id'] === (int) $_GET['class_id']) {
            $selected = $c;
        }
    }
}

$topicId = (int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1');
$students = db_all(
    "SELECT id, last_name, first_name, is_blocked FROM users
     WHERE class_id = ? AND role_id = (SELECT id FROM roles WHERE code = 'student') AND deleted_at IS NULL
     ORDER BY last_name",
    [(int) $selected['id']]
);
$avg = 0;
$n = 0;
foreach ($students as $s) {
    $a = topic_average($topicId, (int) $s['id']);
    if ($a !== null) {
        $avg += $a;
        $n++;
    }
}
$avg = $n ? round($avg / $n, 1) : null;

// Прошли последний опубликованный тест
$lastTest = db_val(
    'SELECT id FROM tests WHERE topic_id = ? AND kind = "self_control" AND is_current = 1 AND is_published = 1
     ORDER BY id DESC LIMIT 1',
    [$topicId]
);
$passed = 0;
if ($lastTest) {
    foreach ($students as $s) {
        $passed += (int) db_val(
            'SELECT COUNT(*) FROM test_attempts WHERE test_id = ? AND student_id = ? AND status IN ("finished","expired")',
            [$lastTest, (int) $s['id']]
        ) > 0;
    }
}

// Последние оценки: админ видит все, преподаватель — свои
$recent = $isAdmin
    ? db_all(
        'SELECT g.value, g.graded_at, CONCAT(u.last_name, " ", u.first_name) AS student, t.title AS test_title
         FROM grades g JOIN users u ON u.id = g.student_id LEFT JOIN tests t ON t.id = g.test_id
         ORDER BY g.graded_at DESC LIMIT 5'
    )
    : db_all(
        'SELECT g.value, g.graded_at, CONCAT(u.last_name, " ", u.first_name) AS student, t.title AS test_title
         FROM grades g JOIN users u ON u.id = g.student_id LEFT JOIN tests t ON t.id = g.test_id
         WHERE g.teacher_id = ? ORDER BY g.graded_at DESC LIMIT 5',
        [(int) $user['id']]
    );

page('teacher/index.php', [
    'user' => $user, 'classes' => $classes, 'selected' => $selected,
    'students' => $students, 'avg' => $avg, 'passed' => $passed, 'lastTest' => $lastTest,
    'recent' => $recent, 'topicId' => $topicId,
], ['title' => 'Обзор', 'active' => 't-home', 'user' => $user]);
